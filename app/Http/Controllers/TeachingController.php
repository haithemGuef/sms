<?php

namespace App\Http\Controllers;

use App\Models\AcademicResultRelease;
use App\Models\Assessment;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\Grade;
use App\Models\GuardianLink;
use App\Models\Notification;
use App\Models\ScheduledLesson;
use App\Models\TeachingAssignment;
use App\Models\UserProfile;
use App\School\Auditor;
use App\School\Save;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TeachingController extends Controller
{
    public function storeLesson(Request $request)
    {
        $data = $request->validate([
            'assignment_id' => ['required', 'exists:teaching_assignment,assignment_id'],
            'starts_at' => ['required', 'string'],
            'ends_at' => ['required', 'string'],
        ]);

        Save::run(fn () => ScheduledLesson::query()->create([
            'lesson_id' => (string) Str::uuid(),
            'assignment_id' => $data['assignment_id'],
            'starts_at' => $this->stamp($data['starts_at']),
            'ends_at' => $this->stamp($data['ends_at']),
            'published' => 0,
            'revision' => 1,
        ]));

        return back()->with('status', 'Draft lesson saved. It stays hidden from students and guardians.');
    }

    public function updateLesson(Request $request)
    {
        $data = $request->validate([
            'lesson_id' => ['required', 'exists:scheduled_lesson,lesson_id'],
            'starts_at' => ['required', 'string'],
            'ends_at' => ['required', 'string'],
        ]);

        $lesson = ScheduledLesson::query()->findOrFail($data['lesson_id']);
        Save::run(fn () => $lesson->update([
            'starts_at' => $this->stamp($data['starts_at']),
            'ends_at' => $this->stamp($data['ends_at']),
            'revision' => $lesson->revision + 1,
        ]));

        return back()->with('status', 'Lesson time saved. Existing attendance keeps its original lesson start.');
    }

    public function publishLesson(Request $request)
    {
        $data = $request->validate([
            'lesson_id' => ['required', 'exists:scheduled_lesson,lesson_id'],
        ]);

        $lesson = ScheduledLesson::query()->findOrFail($data['lesson_id']);
        if ($lesson->published) {
            throw ValidationException::withMessages(['form' => 'This lesson is already published.']);
        }
        $lesson->update(['published' => 1]);

        return back()->with('status', 'Lesson published.');
    }

    public function storeAssessment(Request $request)
    {
        $data = $request->validate([
            'teaching_assignment_id' => ['required', 'exists:teaching_assignment,assignment_id'],
            'assessment_type' => ['required', 'in:exam,test,continuous'],
            'name' => ['required', 'string', 'max:255'],
        ]);
        $this->ownAssignment($data['teaching_assignment_id']);

        Assessment::query()->create([
            'assessment_id' => (string) Str::uuid(),
            'teaching_assignment_id' => $data['teaching_assignment_id'],
            'assessment_type' => $data['assessment_type'],
            'name' => $data['name'],
        ]);

        return back()->with('status', 'Assessment saved. Administrative staff release the results.');
    }

    public function storeGrade(Request $request)
    {
        $data = $request->validate([
            'assessment_id' => ['required', 'exists:assessment,assessment_id'],
            'student_id' => ['required', 'exists:student,profile_id'],
            'value' => ['required', 'numeric'],
        ]);

        if ($data['value'] < 0 || $data['value'] > 20) {
            throw ValidationException::withMessages(['form' => 'Grades must be from 0 to 20.']);
        }

        $assessment = Assessment::query()->findOrFail($data['assessment_id']);
        $this->ownAssignment($assessment->teaching_assignment_id);

        $existing = Grade::query()
            ->where('student_id', $data['student_id'])
            ->where('assessment_id', $assessment->assessment_id)
            ->first();

        Save::run(function () use ($data, $assessment, $existing) {
            if ($existing === null) {
                Grade::query()->create([
                    'grade_id' => (string) Str::uuid(),
                    'student_id' => $data['student_id'],
                    'assessment_id' => $assessment->assessment_id,
                    'value' => $data['value'],
                    'recorded_by_account_id' => Auditor::account()->account_id,
                ]);

                return;
            }

            $previous = (string) $existing->value;
            $existing->update([
                'value' => $data['value'],
                'recorded_by_account_id' => Auditor::account()->account_id,
            ]);
            if ($previous !== (string) $existing->value) {
                Auditor::write('grade.record', 'grade', $existing->grade_id, 'corrected '.$previous.' to '.$data['value']);
            }
        });

        return back()->with('status', 'Grade saved as a draft until administrative staff release it.');
    }

    public function verifyResults(Request $request)
    {
        $data = $request->validate([
            'assessment_id' => ['required', 'exists:assessment,assessment_id'],
        ]);

        $grades = Grade::query()->where('assessment_id', $data['assessment_id'])->whereNull('release_id')->get();
        if ($grades->isEmpty()) {
            throw ValidationException::withMessages(['form' => 'There is no unverified grade on that assessment.']);
        }

        Save::run(function () use ($grades) {
            $release = AcademicResultRelease::query()->create([
                'release_id' => (string) Str::uuid(),
                'verified_by_account_id' => Auditor::account()->account_id,
                'verified_at' => now(),
                'status' => 'verified',
            ]);
            Grade::query()->whereIn('grade_id', $grades->pluck('grade_id'))->update([
                'release_id' => $release->release_id,
            ]);
        });

        return back()->with('status', 'Results verified. Release them when they are ready for students and guardians.');
    }

    public function releaseResults(Request $request)
    {
        $data = $request->validate([
            'release_id' => ['required', 'exists:academic_result_release,release_id'],
        ]);

        $release = AcademicResultRelease::query()->findOrFail($data['release_id']);
        if ($release->status === 'released') {
            throw ValidationException::withMessages(['form' => 'Those results are already released.']);
        }

        $release->update([
            'status' => 'released',
            'released_by_account_id' => Auditor::account()->account_id,
            'released_at' => now(),
        ]);

        return back()->with('status', 'Results released. Students and linked guardians can see them.');
    }

    public function saveAttendance(Request $request)
    {
        $data = $this->attendanceInput($request);
        $lesson = $this->ownLesson($data['scheduled_lesson_id']);
        $record = AttendanceRecord::query()
            ->where('student_id', $data['student_id'])
            ->where('scheduled_lesson_id', $lesson->lesson_id)
            ->first();

        if ($record !== null && $record->validation_state === 'finalized') {
            throw ValidationException::withMessages(['form' => 'This finalized record stays as it is until a correction is validated again.']);
        }

        $this->guardStatus($data['status'], $data['classroom_arrival'], $record->lesson_start_snapshot ?? $lesson->starts_at);

        Save::run(function () use ($data, $lesson, $record) {
            $payload = [
                'status' => $data['status'],
                'classroom_arrival' => $data['classroom_arrival'] ? $this->stamp($data['classroom_arrival']) : null,
                'validation_state' => 'draft',
            ];
            if ($record === null) {
                AttendanceRecord::query()->create($payload + [
                    'record_id' => (string) Str::uuid(),
                    'student_id' => $data['student_id'],
                    'scheduled_lesson_id' => $lesson->lesson_id,
                    'lesson_start_snapshot' => $lesson->starts_at,
                ]);

                return;
            }
            $record->update($payload);
        });

        return back()->with('status', 'Attendance draft saved. School entry is still preliminary.');
    }

    public function validateAttendance(Request $request)
    {
        $data = $request->validate([
            'record_id' => ['required', 'exists:attendance_record,record_id'],
        ]);

        $record = AttendanceRecord::query()->with('lesson')->findOrFail($data['record_id']);
        $this->ownLesson($record->scheduled_lesson_id);
        if ($record->validation_state === 'finalized') {
            throw ValidationException::withMessages(['form' => 'This record is already finalized. Record a correction to change it.']);
        }
        $this->guardStatus($record->status, $record->classroom_arrival, $record->lesson_start_snapshot);

        Save::run(function () use ($record) {
            $record->update([
                'validation_state' => 'finalized',
                'validated_by_account_id' => Auditor::account()->account_id,
                'validated_at' => now(),
                'finalized_at' => now(),
            ]);
            $this->refreshAlerts($record->fresh());
            Auditor::write('attendance.record', 'attendance_record', $record->record_id, 'finalized '.$record->status);
        });

        return back()->with('status', 'Attendance validated and finalized.');
    }

    public function correctAttendance(Request $request)
    {
        $data = $request->validate([
            'record_id' => ['required', 'exists:attendance_record,record_id'],
            'revised_status' => ['required', 'in:present,absent,late'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $record = AttendanceRecord::query()->findOrFail($data['record_id']);
        $this->ownLesson($record->scheduled_lesson_id);
        if ($record->validation_state !== 'finalized') {
            throw ValidationException::withMessages(['form' => 'A correction applies to a finalized record.']);
        }

        AttendanceCorrection::query()->create([
            'correction_id' => (string) Str::uuid(),
            'record_id' => $record->record_id,
            'actor_account_id' => Auditor::account()->account_id,
            'previous_status' => $record->status,
            'revised_status' => $data['revised_status'],
            'reason' => $data['reason'],
            'changed_at' => now(),
        ]);

        return back()->with('status', 'Correction saved. The previous status stays authoritative until you validate it again.');
    }

    public function applyCorrection(Request $request)
    {
        $data = $request->validate([
            'record_id' => ['required', 'exists:attendance_record,record_id'],
            'classroom_arrival' => ['nullable', 'string'],
        ]);

        $record = AttendanceRecord::query()->findOrFail($data['record_id']);
        $this->ownLesson($record->scheduled_lesson_id);
        $correction = AttendanceCorrection::query()->where('record_id', $record->record_id)->orderByDesc('changed_at')->first();
        if ($correction === null) {
            throw ValidationException::withMessages(['form' => 'Record a correction reason before validating again.']);
        }
        if ($record->finalized_at !== null && strtotime((string) $correction->changed_at) <= strtotime((string) $record->finalized_at)) {
            throw ValidationException::withMessages(['form' => 'That correction is already part of the finalized record.']);
        }

        $arrival = $data['classroom_arrival'] ?: $record->classroom_arrival;
        $this->guardStatus($correction->revised_status, $arrival, $record->lesson_start_snapshot);

        Save::run(function () use ($record, $correction, $arrival) {
            $record->update([
                'status' => $correction->revised_status,
                'classroom_arrival' => $arrival ? $this->stamp((string) $arrival) : null,
                'validation_state' => 'finalized',
                'validated_by_account_id' => Auditor::account()->account_id,
                'validated_at' => now(),
                'finalized_at' => now(),
            ]);
            $this->refreshAlerts($record->fresh());
            Auditor::write('attendance.record', 'attendance_record', $record->record_id, 're-finalized '.$correction->revised_status);
        });

        return back()->with('status', 'Corrected attendance validated and finalized.');
    }

    private function refreshAlerts(AttendanceRecord $record): void
    {
        Notification::query()
            ->where('attendance_record_id', $record->record_id)
            ->where('superseded', 0)
            ->update(['superseded' => 1]);

        if (! in_array($record->status, ['absent', 'late'], true)) {
            return;
        }

        $guardianIds = GuardianLink::query()
            ->where('student_profile_id', $record->student_id)
            ->where('active', 1)
            ->pluck('guardian_profile_id');

        $accounts = UserProfile::query()
            ->whereIn('profile_id', $guardianIds)
            ->whereNotNull('account_id')
            ->pluck('account_id');

        foreach ($accounts as $accountId) {
            Notification::query()->create([
                'notification_id' => (string) Str::uuid(),
                'account_id' => $accountId,
                'notification_type' => $record->status === 'absent' ? 'absence' : 'lateness',
                'attendance_record_id' => $record->record_id,
                'created_at' => now(),
                'superseded' => 0,
            ]);
        }
    }

    private function attendanceInput(Request $request): array
    {
        return $request->validate([
            'scheduled_lesson_id' => ['required', 'exists:scheduled_lesson,lesson_id'],
            'student_id' => ['required', 'exists:student,profile_id'],
            'status' => ['required', 'in:present,absent,late'],
            'classroom_arrival' => ['nullable', 'string'],
        ]);
    }

    private function guardStatus(string $status, mixed $arrival, mixed $snapshot): void
    {
        $arrival = $arrival ? $this->stamp((string) $arrival) : null;
        $snapshot = (string) $snapshot;
        if ($status === 'late' && ($arrival === null || $arrival <= $snapshot)) {
            throw ValidationException::withMessages([
                'form' => 'Late means classroom arrival strictly after the saved lesson start.',
            ]);
        }
        if ($status === 'present' && $arrival !== null && $arrival > $snapshot) {
            throw ValidationException::withMessages([
                'form' => 'Present cannot be recorded after the saved lesson start.',
            ]);
        }
    }

    private function ownAssignment(string $assignmentId): TeachingAssignment
    {
        $teacherId = Auditor::account()->profiles->firstWhere('profile_kind', 'teacher')?->profile_id;
        $assignment = TeachingAssignment::query()->findOrFail($assignmentId);
        abort_unless($teacherId !== null && $assignment->teacher_id === $teacherId, 403, 'A teacher can record grades only for an assigned class.');

        return $assignment;
    }

    private function ownLesson(string $lessonId): ScheduledLesson
    {
        $lesson = ScheduledLesson::query()->findOrFail($lessonId);
        $this->ownAssignment($lesson->assignment_id);

        return $lesson;
    }

    private function stamp(string $value): string
    {
        $value = str_replace('T', ' ', trim($value));

        return strlen($value) === 16 ? $value.':00' : $value;
    }
}
