<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Account;
use App\Models\AttendanceRecord;
use App\Models\Enrollment;
use App\Models\GuardianLink;
use App\Models\ParentGuardian;
use App\Models\Person;
use App\Models\SchoolClass;
use App\Models\SchoolEntryEvent;
use App\Models\SchoolStaff;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\UserProfile;
use App\School\Auditor;
use App\School\Save;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RegistrarController extends Controller
{
    public function storeStudent(Request $request)
    {
        $data = $request->validate([
            'preferred_name' => ['required', 'string', 'max:255'],
            'student_number' => ['required', 'string', 'max:64'],
            'login_name' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
            'student_status' => ['required', 'in:active,inactive'],
        ]);

        Save::run(function () use ($data) {
            [$person, $account] = $this->personAndAccount($data, 'active');
            $profile = $this->profile($person, $account, 'student');
            Student::query()->create([
                'profile_id' => $profile->profile_id,
                'student_number' => $data['student_number'],
                'student_status' => $data['student_status'],
            ]);
            $role = \App\Models\Role::query()->where('role_name', 'Student')->first();
            if ($role !== null) {
                \App\Models\UserRole::query()->create([
                    'user_role_id' => (string) Str::uuid(),
                    'account_id' => $account->account_id,
                    'role_id' => $role->role_id,
                    'assigned_at' => now(),
                ]);
            }
        });

        return back()->with('status', 'Student registered. The same student id is used for enrollment, attendance, and results.');
    }

    public function linkGuardian(Request $request)
    {
        $data = $request->validate([
            'guardian_profile_id' => ['required', 'exists:parent_guardian,profile_id'],
            'student_profile_id' => ['required', 'exists:student,profile_id'],
            'verification_evidence_ref' => ['required', 'string', 'max:255'],
        ]);

        Save::run(function () use ($data) {
            GuardianLink::query()->create([
                'link_id' => (string) Str::uuid(),
                'guardian_profile_id' => $data['guardian_profile_id'],
                'student_profile_id' => $data['student_profile_id'],
                'verification_evidence_ref' => $data['verification_evidence_ref'],
                'verified_by_account_id' => Auditor::account()->account_id,
                'verified_at' => now(),
                'active' => 1,
            ]);
        });

        return back()->with('status', 'Guardian linked after the evidence reference was stored.');
    }

    public function revokeGuardian(Request $request)
    {
        $data = $request->validate([
            'guardian_profile_id' => ['required', 'exists:parent_guardian,profile_id'],
            'student_profile_ids' => ['required', 'array', 'min:1'],
            'student_profile_ids.*' => ['required', 'exists:student,profile_id'],
        ]);

        $updated = GuardianLink::query()
            ->where('guardian_profile_id', $data['guardian_profile_id'])
            ->where('active', 1)
            ->whereIn('student_profile_id', $data['student_profile_ids'])
            ->update([
                'active' => 0,
                'revoked_at' => now(),
            ]);

        if ($updated === 0) {
            throw ValidationException::withMessages(['form' => 'Those students are not linked to this guardian.']);
        }

        return back()->with('status', 'Link revoked. The selected students are hidden from this guardian.');
    }

    public function storeStaff(Request $request)
    {
        $data = $request->validate([
            'preferred_name' => ['required', 'string', 'max:255'],
            'staff_number' => ['required', 'string', 'max:64'],
            'login_name' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
            'profile_kind' => ['required', 'in:teacher,principal,administrative_staff,financial_staff,library_manager'],
            'employment_status' => ['required', Rule::in(['active', 'inactive'])],
            'teaching' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('teaching') && $data['profile_kind'] !== 'teacher') {
            throw ValidationException::withMessages(['form' => 'Only a teacher profile can be marked as teaching staff.']);
        }

        Save::run(function () use ($data, $request) {
            [$person, $account] = $this->personAndAccount($data, 'active');
            $profile = $this->profile($person, $account, $data['profile_kind']);
            SchoolStaff::query()->create([
                'profile_id' => $profile->profile_id,
                'staff_number' => $data['staff_number'],
                'employment_status' => $data['employment_status'],
            ]);
            $this->roleRow($profile->profile_id, $data['profile_kind'], $request->boolean('teaching') ? 'active' : 'inactive');
            $this->grantRole($account, $data['profile_kind']);
        });

        return back()->with('status', 'Staff registered.');
    }

    public function updateStaff(Request $request)
    {
        $data = $request->validate([
            'profile_id' => ['required', 'exists:school_staff,profile_id'],
            'preferred_name' => ['required', 'string', 'max:255'],
            'employment_status' => ['required', Rule::in(['active', 'inactive'])],
            'teaching_status' => ['nullable', 'in:active,inactive'],
        ]);

        $staff = SchoolStaff::query()->with('profile.person')->findOrFail($data['profile_id']);
        $staff->profile->person->update(['preferred_name' => $data['preferred_name']]);
        $staff->update(['employment_status' => $data['employment_status']]);

        if ($staff->profile->profile_kind === 'teacher' && ! empty($data['teaching_status'])) {
            Teacher::query()->updateOrCreate(
                ['profile_id' => $staff->profile_id],
                ['teaching_status' => $data['teaching_status']]
            );
        }

        return back()->with('status', 'Staff record saved.');
    }

    public function storeYear(Request $request)
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:64'],
            'status' => ['required', 'in:planned,current,historical'],
        ]);
        $data['label'] = trim($data['label']);
        if ($this->yearLabelTaken($data['label'])) {
            throw ValidationException::withMessages(['form' => 'That year label is already used.']);
        }

        Save::run(function () use ($data) {
            if ($data['status'] === 'current') {
                AcademicYear::query()->where('status', 'current')->update(['status' => 'historical']);
            }
            AcademicYear::query()->create([
                'year_id' => (string) Str::uuid(),
                'label' => $data['label'],
                'status' => $data['status'],
            ]);
        });

        return back()->with('status', 'Academic year saved.');
    }

    public function updateYear(Request $request)
    {
        $data = $request->validate([
            'year_id' => ['required', 'exists:academic_year,year_id'],
            'label' => ['required', 'string', 'max:64'],
            'status' => ['required', 'in:planned,current,historical'],
        ]);
        $data['label'] = trim($data['label']);
        $year = AcademicYear::query()->findOrFail($data['year_id']);
        if ($year->status === 'historical' && $data['status'] !== 'historical') {
            throw ValidationException::withMessages(['form' => 'A historical year stays historical.']);
        }
        if ($this->yearLabelTaken($data['label'], $year->year_id)) {
            throw ValidationException::withMessages(['form' => 'That year label is already used.']);
        }

        Save::run(function () use ($data) {
            if ($data['status'] === 'current') {
                AcademicYear::query()
                    ->where('status', 'current')
                    ->where('year_id', '!=', $data['year_id'])
                    ->update(['status' => 'historical']);
            }
            AcademicYear::query()->where('year_id', $data['year_id'])->update([
                'label' => $data['label'],
                'status' => $data['status'],
            ]);
        });

        return back()->with('status', 'Academic year updated.');
    }

    public function removeYear(Request $request)
    {
        $data = $request->validate([
            'year_id' => ['required', 'exists:academic_year,year_id'],
        ]);

        $used = SchoolClass::query()->where('academic_year_id', $data['year_id'])->exists()
            || Enrollment::query()->where('academic_year_id', $data['year_id'])->exists()
            || TeachingAssignment::query()->where('academic_year_id', $data['year_id'])->exists();
        if ($used) {
            throw ValidationException::withMessages([
                'form' => 'This year still has classes, enrollments, or teaching assignments.',
            ]);
        }

        AcademicYear::query()->where('year_id', $data['year_id'])->delete();

        return back()->with('status', 'Academic year removed.');
    }

    public function storeClass(Request $request)
    {
        $data = $this->classInput($request);
        if ($this->classNameTaken($data['class_name'], $data['academic_year_id'])) {
            throw ValidationException::withMessages(['form' => 'That class name is already used in this year.']);
        }

        Save::run(fn () => SchoolClass::query()->create([
            'class_id' => (string) Str::uuid(),
            'academic_year_id' => $data['academic_year_id'],
            'education_level' => $data['education_level'],
            'class_name' => $data['class_name'],
        ]));

        return back()->with('status', 'Class saved.');
    }

    public function updateClass(Request $request)
    {
        $data = $this->classInput($request);
        $data['class_id'] = $request->validate([
            'class_id' => ['required', 'exists:school_class,class_id'],
        ])['class_id'];
        $class = SchoolClass::query()->with('year')->findOrFail($data['class_id']);
        $target = AcademicYear::query()->findOrFail($data['academic_year_id']);
        if ($class->year->status === 'historical' && $target->status === 'current') {
            throw ValidationException::withMessages(['form' => 'A historical class cannot be moved to the current year.']);
        }
        if ($class->year->status === 'historical' && $target->status !== 'historical') {
            throw ValidationException::withMessages(['form' => 'A historical class stays in a historical year.']);
        }
        if ($class->academic_year_id !== $target->year_id && $this->classInUse($class->class_id)) {
            throw ValidationException::withMessages(['form' => 'A class that has enrollments or teaching assignments keeps its year.']);
        }
        if ($target->status === 'historical' && $class->year->status !== 'historical') {
            throw ValidationException::withMessages(['form' => 'An open class cannot move to a historical year.']);
        }
        if ($this->classNameTaken($data['class_name'], $target->year_id, $class->class_id)) {
            throw ValidationException::withMessages(['form' => 'That class name is already used in this year.']);
        }

        $class->update([
            'class_name' => $data['class_name'],
            'education_level' => $data['education_level'],
            'academic_year_id' => $target->year_id,
        ]);

        return back()->with('status', 'Class updated.');
    }

    public function removeClass(Request $request)
    {
        $data = $request->validate([
            'class_id' => ['required', 'exists:school_class,class_id'],
        ]);
        if ($this->classInUse($data['class_id'])) {
            throw ValidationException::withMessages(['form' => 'This class still has enrollments or teaching assignments.']);
        }

        SchoolClass::query()->where('class_id', $data['class_id'])->delete();

        return back()->with('status', 'Class removed.');
    }

    public function storeSubject(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:128'],
        ]);
        $data['name'] = trim($data['name']);
        if ($this->subjectNameTaken($data['name'])) {
            throw ValidationException::withMessages(['form' => 'That subject name is already used.']);
        }

        Save::run(fn () => Subject::query()->create([
            'subject_id' => (string) Str::uuid(),
            'name' => $data['name'],
        ]));

        return back()->with('status', 'Subject saved.');
    }

    public function updateSubject(Request $request)
    {
        $data = $request->validate([
            'subject_id' => ['required', 'exists:subject,subject_id'],
            'name' => ['required', 'string', 'max:128'],
        ]);
        $data['name'] = trim($data['name']);
        if ($this->subjectNameTaken($data['name'], $data['subject_id'])) {
            throw ValidationException::withMessages(['form' => 'That subject name is already used.']);
        }

        Subject::query()->where('subject_id', $data['subject_id'])->update(['name' => $data['name']]);

        return back()->with('status', 'Subject updated.');
    }

    public function removeSubject(Request $request)
    {
        $data = $request->validate([
            'subject_id' => ['required', 'exists:subject,subject_id'],
        ]);
        $used = DB::selectOne('
            SELECT
                EXISTS(SELECT 1 FROM subject_coefficient WHERE subject_id = ?)
                OR EXISTS(SELECT 1 FROM assessment_weight_rule WHERE subject_id = ?)
                OR EXISTS(SELECT 1 FROM teaching_assignment WHERE subject_id = ?)
                AS used
        ', [$data['subject_id'], $data['subject_id'], $data['subject_id']]);
        if ((int) $used->used === 1) {
            throw ValidationException::withMessages(['form' => 'This subject is used by a coefficient, a weight rule, or a teaching assignment.']);
        }

        Subject::query()->where('subject_id', $data['subject_id'])->delete();

        return back()->with('status', 'Subject removed.');
    }

    public function storeAssignment(Request $request)
    {
        $data = $this->assignmentInput($request);
        $this->guardAssignment($data);

        Save::run(fn () => TeachingAssignment::query()->create([
            'assignment_id' => (string) Str::uuid(),
            'teacher_id' => $data['teacher_id'],
            'subject_id' => $data['subject_id'],
            'class_id' => $data['class']->class_id,
            'academic_year_id' => $data['class']->academic_year_id,
        ]));

        return back()->with('status', 'Teaching assignment saved.');
    }

    public function updateAssignment(Request $request)
    {
        $data = $this->assignmentInput($request);
        $data['assignment_id'] = $request->validate([
            'assignment_id' => ['required', 'exists:teaching_assignment,assignment_id'],
        ])['assignment_id'];
        $assignment = TeachingAssignment::query()->with('schoolClass.year')->findOrFail($data['assignment_id']);
        $oldHistorical = $assignment->schoolClass->year->status === 'historical';
        $newHistorical = $data['class']->year->status === 'historical';
        if ($oldHistorical && ! $newHistorical) {
            throw ValidationException::withMessages(['form' => 'A historical class cannot be moved to the current year.']);
        }
        if (! $oldHistorical && $newHistorical) {
            throw ValidationException::withMessages(['form' => 'An open assignment cannot move to a historical year.']);
        }
        $moved = $assignment->subject_id !== $data['subject_id'] || $assignment->class_id !== $data['class']->class_id;
        if ($moved && $this->assignmentInUse($assignment->assignment_id)) {
            throw ValidationException::withMessages(['form' => 'Lessons, grades, or work keep this subject and class. You can still change the teacher.']);
        }
        $this->guardAssignment($data, $assignment->assignment_id, $assignment->teacher_id);

        $assignment->update([
            'teacher_id' => $data['teacher_id'],
            'subject_id' => $data['subject_id'],
            'class_id' => $data['class']->class_id,
            'academic_year_id' => $data['class']->academic_year_id,
        ]);

        return back()->with('status', 'Teaching assignment updated.');
    }

    public function removeAssignment(Request $request)
    {
        $data = $request->validate([
            'assignment_id' => ['required', 'exists:teaching_assignment,assignment_id'],
        ]);
        if ($this->assignmentInUse($data['assignment_id'])) {
            throw ValidationException::withMessages(['form' => 'This assignment still has lessons, grades, or work.']);
        }

        TeachingAssignment::query()->where('assignment_id', $data['assignment_id'])->delete();

        return back()->with('status', 'Teaching assignment removed.');
    }

    public function storeEnrollment(Request $request)
    {
        $data = $request->validate([
            'student_id' => ['required', 'exists:student,profile_id'],
            'class_id' => ['required', 'exists:school_class,class_id'],
            'start_date' => ['required', 'date'],
        ]);

        $class = SchoolClass::query()->findOrFail($data['class_id']);

        Save::run(fn () => Enrollment::query()->create([
            'enrollment_id' => (string) Str::uuid(),
            'student_id' => $data['student_id'],
            'class_id' => $class->class_id,
            'academic_year_id' => $class->academic_year_id,
            'status' => 'active',
            'start_date' => $data['start_date'],
        ]));

        return back()->with('status', 'Student enrolled in one class for that year.');
    }

    public function transfer(Request $request)
    {
        $data = $request->validate([
            'enrollment_id' => ['required', 'exists:enrollment,enrollment_id'],
            'class_id' => ['required', 'exists:school_class,class_id'],
            'effective_date' => ['required', 'date'],
        ]);

        $current = Enrollment::query()->findOrFail($data['enrollment_id']);
        $class = SchoolClass::query()->with('year')->findOrFail($data['class_id']);

        if ($current->status !== 'active') {
            throw ValidationException::withMessages(['form' => 'Only an active enrollment can be transferred.']);
        }
        if ($class->class_id === $current->class_id) {
            throw ValidationException::withMessages(['form' => 'Choose a different class. The current class is not offered.']);
        }
        if ($class->academic_year_id !== $current->academic_year_id) {
            throw ValidationException::withMessages(['form' => 'A transfer stays inside the same academic year.']);
        }
        if ($data['effective_date'] < $current->start_date) {
            throw ValidationException::withMessages(['form' => 'The effective date cannot be before the enrollment start.']);
        }

        Save::run(function () use ($current, $class, $data) {
            $current->update([
                'status' => 'transferred',
                'end_date' => $data['effective_date'],
            ]);
            Enrollment::query()->create([
                'enrollment_id' => (string) Str::uuid(),
                'student_id' => $current->student_id,
                'class_id' => $class->class_id,
                'academic_year_id' => $class->academic_year_id,
                'status' => 'active',
                'start_date' => $data['effective_date'],
            ]);
        });

        return back()->with('status', 'Transfer saved. The previous enrollment stays in the history.');
    }

    public function schoolEntry(Request $request)
    {
        $data = $request->validate([
            'student_id' => ['required', 'exists:student,profile_id'],
            'occurred_at' => ['required', 'string'],
            'source' => ['required', Rule::in(['manual', 'fingerprint'])],
            'matching_outcome' => ['required', Rule::in(['manual', 'matched', 'unmatched'])],
        ]);

        if ($data['source'] === 'fingerprint') {
            $cleared = \App\Models\BiometricAdapterConfig::query()->where('operational_clearance', 1)->exists();
            if (! config('sms.fingerprint_authorized') || ! $cleared) {
                throw ValidationException::withMessages([
                    'form' => 'Fingerprint capture stays off until legal authorization is recorded and the adapter is cleared. Manual entry remains available.',
                ]);
            }
        }

        $occurred = $this->stamp($data['occurred_at']);
        $message = Save::run(function () use ($data, $occurred) {
            SchoolEntryEvent::query()->create([
                'event_id' => (string) Str::uuid(),
                'student_id' => $data['student_id'],
                'occurred_at' => $occurred,
                'source' => $data['source'],
                'matching_outcome' => $data['matching_outcome'],
                'manual_recorder_id' => $data['source'] === 'manual' ? Auditor::account()->account_id : null,
            ]);

            return $this->markPresent($data['student_id'], $occurred);
        });

        return back()->with('status', $message);
    }

    private function markPresent(string $studentId, string $occurred): string
    {
        $day = substr($occurred, 0, 10);
        $lessons = DB::table('scheduled_lesson as sl')
            ->join('teaching_assignment as ta', 'ta.assignment_id', '=', 'sl.assignment_id')
            ->join('enrollment as e', 'e.class_id', '=', 'ta.class_id')
            ->where('e.student_id', $studentId)
            ->where('e.status', 'active')
            ->where('e.start_date', '<=', $day)
            ->where(fn ($query) => $query->whereNull('e.end_date')->orWhere('e.end_date', '>=', $day))
            ->where('sl.starts_at', '>=', $day.' 00:00:00')
            ->where('sl.starts_at', '<', date('Y-m-d', strtotime($day.' +1 day')).' 00:00:00')
            ->where('sl.ends_at', '>', $occurred)
            ->orderBy('sl.starts_at')
            ->get(['ta.class_id', 'sl.lesson_id', 'sl.starts_at']);

        $matched = $lessons->unique('class_id')->values();
        if ($matched->isEmpty()) {
            return 'School entry saved. No lesson matches that date and time.';
        }

        $records = AttendanceRecord::query()
            ->where('student_id', $studentId)
            ->whereIn('scheduled_lesson_id', $matched->pluck('lesson_id'))
            ->get()
            ->keyBy('scheduled_lesson_id');

        $updated = 0;
        foreach ($matched as $lesson) {
            $record = $records->get($lesson->lesson_id);
            if ($record !== null && $record->validation_state === 'finalized') {
                continue;
            }
            $start = substr((string) $lesson->starts_at, 0, 19);
            $payload = [
                'status' => 'present',
                'classroom_arrival' => substr($occurred, 0, 19) <= $start ? substr($occurred, 0, 19) : null,
            ];
            if ($record === null) {
                AttendanceRecord::query()->create($payload + [
                    'record_id' => (string) Str::uuid(),
                    'student_id' => $studentId,
                    'scheduled_lesson_id' => $lesson->lesson_id,
                    'validation_state' => 'draft',
                    'lesson_start_snapshot' => $start,
                ]);
            } else {
                $record->update($payload);
            }
            $updated++;
        }

        if ($updated === 0) {
            return 'School entry saved. That lesson attendance is already published.';
        }

        return 'School entry saved. The student is present for the matching lesson.';
    }

    private function personAndAccount(array $data, string $status): array
    {
        $person = Person::query()->create([
            'person_id' => (string) Str::uuid(),
            'preferred_name' => $data['preferred_name'],
        ]);
        $account = Account::query()->create([
            'account_id' => (string) Str::uuid(),
            'person_id' => $person->person_id,
            'login_name' => strtolower($data['login_name']),
            'credential_reference' => Hash::make($data['password']),
            'account_status' => $status,
        ]);

        return [$person, $account];
    }

    private function profile(Person $person, Account $account, string $kind): UserProfile
    {
        return UserProfile::query()->create([
            'profile_id' => (string) Str::uuid(),
            'person_id' => $person->person_id,
            'account_id' => $account->account_id,
            'profile_kind' => $kind,
            'profile_status' => 'active',
        ]);
    }

    private function roleRow(string $profileId, string $kind, string $teachingStatus): void
    {
        match ($kind) {
            'teacher' => Teacher::query()->create(['profile_id' => $profileId, 'teaching_status' => $teachingStatus]),
            'principal' => \App\Models\Principal::query()->create(['profile_id' => $profileId]),
            'administrative_staff' => \App\Models\AdministrativeStaff::query()->create(['profile_id' => $profileId]),
            'financial_staff' => \App\Models\FinancialStaff::query()->create(['profile_id' => $profileId]),
            'library_manager' => \App\Models\LibraryManager::query()->create(['profile_id' => $profileId]),
        };
    }

    private function grantRole(Account $account, string $kind): void
    {
        $names = [
            'teacher' => 'Teacher',
            'principal' => 'School Principal',
            'administrative_staff' => 'Administrative Staff',
            'financial_staff' => 'Financial Staff',
            'library_manager' => 'Digital Library Manager',
        ];
        $role = \App\Models\Role::query()->where('role_name', $names[$kind])->first();
        if ($role === null) {
            return;
        }
        \App\Models\UserRole::query()->create([
            'user_role_id' => (string) Str::uuid(),
            'account_id' => $account->account_id,
            'role_id' => $role->role_id,
            'assigned_at' => now(),
        ]);
    }

    private function yearLabelTaken(string $label, ?string $except = null): bool
    {
        return AcademicYear::query()
            ->where('label', $label)
            ->when($except, fn ($query) => $query->where('year_id', '!=', $except))
            ->exists();
    }

    private function classInput(Request $request): array
    {
        $data = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_year,year_id'],
            'education_level' => ['required', 'in:primary,middle,secondary,1AM,2AM,3AM,4AM'],
            'class_name' => ['required', 'string', 'max:64'],
        ]);
        $data['class_name'] = trim($data['class_name']);

        return $data;
    }

    private function classNameTaken(string $name, string $yearId, ?string $except = null): bool
    {
        return SchoolClass::query()
            ->where('academic_year_id', $yearId)
            ->where('class_name', $name)
            ->when($except, fn ($query) => $query->where('class_id', '!=', $except))
            ->exists();
    }

    private function classInUse(string $classId): bool
    {
        $used = DB::selectOne('
            SELECT
                EXISTS(SELECT 1 FROM enrollment WHERE class_id = ?)
                OR EXISTS(SELECT 1 FROM teaching_assignment WHERE class_id = ?)
                AS used
        ', [$classId, $classId]);

        return (int) $used->used === 1;
    }

    private function subjectNameTaken(string $name, ?string $except = null): bool
    {
        return Subject::query()
            ->where('name', $name)
            ->when($except, fn ($query) => $query->where('subject_id', '!=', $except))
            ->exists();
    }

    private function assignmentInput(Request $request): array
    {
        $data = $request->validate([
            'teacher_id' => ['required', 'exists:teacher,profile_id'],
            'subject_id' => ['required', 'exists:subject,subject_id'],
            'class_id' => ['required', 'exists:school_class,class_id'],
        ]);
        $data['class'] = SchoolClass::query()->with('year')->findOrFail($data['class_id']);

        return $data;
    }

    private function guardAssignment(array $data, ?string $except = null, ?string $currentTeacher = null): void
    {
        if ($currentTeacher !== $data['teacher_id']) {
            $teacher = Teacher::query()->with('staff')->findOrFail($data['teacher_id']);
            if ($teacher->teaching_status !== 'active' || $teacher->staff->employment_status !== 'active') {
                throw ValidationException::withMessages(['form' => 'Inactive staff cannot receive a new teaching assignment.']);
            }
        }
        if ($data['class']->year->status === 'historical' && $except === null) {
            throw ValidationException::withMessages(['form' => 'A historical class cannot receive a new teaching assignment.']);
        }
        $taken = TeachingAssignment::query()
            ->where('class_id', $data['class']->class_id)
            ->where('subject_id', $data['subject_id'])
            ->when($except, fn ($query) => $query->where('assignment_id', '!=', $except))
            ->exists();
        if ($taken) {
            throw ValidationException::withMessages(['form' => 'That subject already has a teacher in this class.']);
        }
    }

    private function assignmentInUse(string $assignmentId): bool
    {
        $used = DB::selectOne('
            SELECT
                EXISTS(SELECT 1 FROM scheduled_lesson WHERE assignment_id = ?)
                OR EXISTS(SELECT 1 FROM lesson_content WHERE teaching_assignment_id = ?)
                OR EXISTS(SELECT 1 FROM assignment WHERE teaching_assignment_id = ?)
                OR EXISTS(SELECT 1 FROM quiz WHERE teaching_assignment_id = ?)
                OR EXISTS(SELECT 1 FROM assessment WHERE teaching_assignment_id = ?)
                AS used
        ', array_fill(0, 5, $assignmentId));

        return (int) $used->used === 1;
    }

    private function stamp(string $value): string
    {
        $value = str_replace('T', ' ', $value);

        return strlen($value) === 16 ? $value.':00' : $value;
    }
}
