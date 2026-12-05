<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Announcement;
use App\School\AttendanceDay;
use App\School\Averages;
use App\School\Forms;
use App\Models\Assessment;
use App\Models\AttendanceRecord;
use App\Models\BiometricAdapterConfig;
use App\Models\DataRetentionRule;
use App\Models\DigitalResource;
use App\Models\Enrollment;
use App\Models\FinancialCorrectionRequest;
use App\Models\Grade;
use App\Models\GuardianLink;
use App\Models\LessonContent;
use App\Models\Notification;
use App\Models\PayrollRecord;
use App\Models\Person;
use App\Models\Quiz;
use App\Models\ScheduledLesson;
use App\Models\SchoolClass;
use App\Models\SchoolEntryEvent;
use App\Models\SchoolStaff;
use App\Models\StudentPayment;
use App\Models\StudentSubmission;
use App\Models\TeachingAssignment;
use App\Models\UserProfile;
use Illuminate\View\View;

class SchoolController extends Controller
{
    public function home(): View
    {
        return view('pages.show', [
            'role' => 'Signed in',
            'title' => $this->account()->person->preferred_name,
            'lead' => 'Choose a workspace for one of your roles.',
            'workspaces' => $this->workspaces(),
        ]);
    }

    public function superAdministrator(): View
    {
        return $this->menu('Super Administrator', 'Super Administrator dashboard', 'Select an authorized workspace.', [
            ['Accounts and permissions', route('super.accounts')],
            ['Data retention', route('retention')],
            ['Go-live gates', route('super.gates')],
        ]);
    }

    public function accounts(): View
    {
        $query = Person::query()->with(['account.roles'])->orderBy('preferred_name');
        if ($search = request('q')) {
            $query->where(function ($inner) use ($search) {
                $inner->where('preferred_name', 'like', '%'.$search.'%')
                    ->orWhereHas('account', fn ($account) => $account->where('login_name', 'like', '%'.$search.'%'));
            });
        }
        $rows = $query->get()->map(fn (Person $person) => [
            $person->preferred_name,
            $person->account->account_status ?? 'No account',
            $person->account?->roles->pluck('role_name')->join(', ') ?: '—',
        ]);

        return $this->table('Super Administrator', 'Accounts and permissions', 'Manage account status and role assignments.', ['Name', 'Account status', 'Roles'], $rows);
    }

    public function principal(): View
    {
        return $this->menu('School Principal', 'School Principal dashboard', 'Select an authorized workspace.', [
            ['Principal approvals', route('principal.approvals')],
            ['School announcements', route('principal.announcements')],
            ['Reports and exports', route('reports')],
        ]);
    }

    public function approvals(): View
    {
        $corrections = FinancialCorrectionRequest::query()->orderBy('requested_at')->get()->map(fn ($row) => [
            'Transaction correction', 'Financial Staff', $row->reason, ucfirst($row->approval_state),
        ]);
        $payroll = PayrollRecord::query()->with('approval')->orderBy('period')->get()->map(fn (PayrollRecord $row) => [
            'Prepared payroll', 'Financial Staff', $row->period, str_replace('_', ' ', $row->approval->status ?? $row->state),
        ]);

        return $this->table('School Principal', 'Principal approvals', 'Review transaction corrections and prepared payroll.', ['Request', 'Requested by', 'Reason / period', 'Status'], $corrections->concat($payroll));
    }

    public function announcements(): View
    {
        $rows = Announcement::query()->orderByDesc('published_at')->get()->map(fn (Announcement $row) => [
            $row->title, $row->audience, $row->published ? 'Published' : 'Draft',
        ]);

        return $this->table('School Principal', 'School announcements', 'Draft and publish school announcements.', ['Title', 'Audience', 'Status'], $rows);
    }

    public function administrative(): View
    {
        return $this->menu('Administrative Staff', 'Administrative Staff dashboard', 'Select an authorized workspace.', [
            ['Student records', route('admin.students')],
            ['Staff records', route('admin.staff')],
            ['Academic structure', route('admin.structure')],
            ['Enrollment', route('admin.enrollment')],
            ['Timetable', route('admin.timetable')],
            ['School entry', route('admin.entry')],
            ['Verify and release results', route('admin.results')],
            ['Reports and exports', route('reports')],
            ['School announcements', route('admin.announcements')],
        ]);
    }

    public function students(): View
    {
        $rows = Enrollment::query()->with(['student.profile.person', 'schoolClass'])->where('status', 'active')
            ->when(request('q'), function ($query, $search) {
                $query->whereHas('student', function ($student) use ($search) {
                    $student->where('student_number', 'like', '%'.$search.'%')
                        ->orWhereHas('profile.person', fn ($person) => $person->where('preferred_name', 'like', '%'.$search.'%'));
                });
            })
            ->get()
            ->map(fn (Enrollment $row) => [
                $row->student->profile->person->preferred_name,
                $row->student->student_number,
                $row->schoolClass->class_name,
                ucfirst($row->student->student_status),
            ]);

        return $this->table('Administrative Staff', 'Student records', 'Search and open the school register.', ['Name', 'Student ID', 'Class', 'Status'], $rows);
    }

    public function staff(): View
    {
        $rows = SchoolStaff::query()->with('profile.person')->orderBy('staff_number')
            ->when(request('q'), function ($query, $search) {
                $query->where('staff_number', 'like', '%'.$search.'%')
                    ->orWhereHas('profile.person', fn ($person) => $person->where('preferred_name', 'like', '%'.$search.'%'));
            })
            ->get()->map(fn (SchoolStaff $row) => [
            $row->profile->person->preferred_name,
            $row->staff_number,
            $row->profile->profile_kind,
            ucfirst($row->employment_status),
        ]);

        return $this->table('Administrative Staff', 'Staff records', 'Teaching staff are marked on the teacher profile.', ['Name', 'Staff ID', 'Profile', 'Employment'], $rows);
    }

    public function structure(): View
    {
        $rows = TeachingAssignment::query()->with(['schoolClass.year', 'subject', 'teacher.staff.profile.person'])->get()
            ->map(fn (TeachingAssignment $row) => [
                $row->schoolClass->class_name,
                ucfirst($row->schoolClass->education_level).' school',
                $row->subject->name,
                $row->teacher->staff->profile->person->preferred_name,
                $row->schoolClass->year->label,
            ]);

        return $this->table('Administrative Staff', 'Academic structure', 'Years, classes, subjects, and teaching assignments.', ['Class', 'Level', 'Subject', 'Teacher', 'Year'], $rows);
    }

    public function enrollment(): View
    {
        $rows = Enrollment::query()->with(['student.profile.person', 'schoolClass', 'year'])->orderBy('start_date')->get()
            ->map(fn (Enrollment $row) => [
                $row->student->profile->person->preferred_name,
                $row->year->label,
                $row->schoolClass->class_name,
                ucfirst($row->status),
                $row->start_date,
                $row->end_date ?? '—',
            ]);

        $sections = [];
        if (request('class_id') && request('on')) {
            $roster = Enrollment::query()->with('student.profile.person')
                ->where('class_id', request('class_id'))
                ->where('start_date', '<=', request('on'))
                ->where(fn ($query) => $query->whereNull('end_date')->orWhere('end_date', '>=', request('on')))
                ->get()->map(fn (Enrollment $row) => [
                    $row->student->student_number,
                    $row->student->profile->person->preferred_name,
                    ucfirst($row->status),
                ]);
            $sections[] = [
                'title' => 'Roster on '.request('on'),
                'note' => 'The roster follows the enrollment that is effective on that date.',
                'headers' => ['Student ID', 'Name', 'Enrollment'],
                'rows' => $roster,
            ];
        }

        return view('pages.show', [
            'role' => 'Administrative Staff',
            'title' => 'Enrollment and transfers',
            'lead' => 'One active class enrollment per student per year.',
            'note' => 'A second active class in the same year is rejected.',
            'headers' => ['Student', 'Year', 'Class', 'Status', 'Start', 'End'],
            'rows' => $rows,
            'sections' => $sections,
            'forms' => Forms::for('admin.enrollment'),
        ]);
    }

    public function timetable(): View
    {
        return $this->table('Administrative Staff', 'Timetable', 'Draft lessons stay hidden from students and guardians.', ['When', 'Class', 'Subject', 'Teacher', 'State'], $this->lessonRows(false));
    }

    public function schoolEntry(): View
    {
        $clearance = BiometricAdapterConfig::query()->where('operational_clearance', 1)->exists();
        $rows = SchoolEntryEvent::query()->with('student.profile.person')->orderBy('occurred_at')->get()->map(fn (SchoolEntryEvent $row) => [
            $row->student->profile->person->preferred_name,
            $row->occurred_at,
            ucfirst($row->source),
            $row->matching_outcome,
        ]);

        return $this->table('Administrative Staff', 'School entry', 'School entry is preliminary and does not set lesson attendance.', ['Student', 'Time', 'Source', 'Outcome'], $rows, $clearance ? 'Fingerprint adapter is cleared.' : 'Fingerprint adapter is unavailable. Manual entry is available.');
    }

    public function results(): View
    {
        $rows = Grade::query()->with(['student.profile.person', 'assessment', 'release'])->orderBy('assessment_id')->get()
            ->map(fn (Grade $row) => [
                $row->assessment->name,
                $row->student->profile->person->preferred_name,
                $row->value,
                $row->release?->status === 'released' ? 'Released' : 'Pending verification',
            ]);

        return $this->table('Administrative Staff', 'Verify and release results', 'Students and linked guardians see released results only.', ['Assessment', 'Student', 'Grade / 20', 'State'], $rows);
    }

    public function financial(): View
    {
        return $this->menu('Financial Staff', 'Financial Staff dashboard', 'Select an authorized workspace.', [
            ['Finance and payroll', route('finance.payroll')],
            ['Reports and exports', route('reports')],
        ]);
    }

    public function payroll(): View
    {
        $payments = StudentPayment::query()->with(['student.profile.person', 'fee'])->get()->map(fn (StudentPayment $row) => [
            $row->fee->name, $row->student->profile->person->preferred_name, $row->amount, ucfirst($row->method), 'Recorded',
        ]);
        $payroll = PayrollRecord::query()->with('approval')->get()->map(fn (PayrollRecord $row) => [
            'November payroll' === $row->period ? $row->period : $row->period,
            'Payroll',
            $row->net_pay,
            '—',
            str_replace('_', ' ', $row->approval->status ?? $row->state),
        ]);

        return $this->table('Financial Staff', 'Finance and payroll', 'Salary payment becomes available after Principal approval.', ['Item', 'Who', 'Amount', 'Method', 'State'], $payments->concat($payroll), 'No salary payment is recorded while payroll is waiting for approval.');
    }

    public function teacher(): View
    {
        return $this->menu('Teacher', 'Teacher dashboard', 'Select an authorized workspace.', [
            ['Timetable', route('teacher.timetable')],
            ['Assessments and grades', route('teacher.grades')],
            ['Lesson attendance', route('teacher.attendance')],
            ['E-learning and assignments', route('teacher.learning')],
            ['Review AI quiz', route('teacher.quizzes')],
            ['Digital library', route('teacher.library')],
        ]);
    }

    public function teacherTimetable(): View
    {
        return $this->table('Teacher', 'My timetable', 'Lessons assigned to you.', ['When', 'Class', 'Subject', 'State'], $this->lessonRows(true, true));
    }

    public function teacherGrades(): View
    {
        $ids = $this->assignmentIds();
        $rows = Grade::query()->with(['student.profile.person', 'assessment', 'release'])
            ->whereHas('assessment', fn ($query) => $query->whereIn('teaching_assignment_id', $ids))
            ->get()->map(fn (Grade $row) => [
                $row->assessment->name,
                $row->student->profile->person->preferred_name,
                $row->value,
                $row->release?->status === 'released' ? 'Released' : 'Draft',
            ]);

        $notes = ['Grades use the 0–20 scale. Results are released by administrative staff. The teacher cannot release them.'];
        foreach ($this->assignmentIds() as $assignmentId) {
            $assignment = TeachingAssignment::query()->find($assignmentId);
            if ($assignment === null) {
                continue;
            }
            $studentIds = Enrollment::query()->where('class_id', $assignment->class_id)->where('status', 'active')->pluck('student_id');
            foreach ($studentIds as $studentId) {
                $average = Averages::forStudent($studentId, false);
                $notes[] = $average['note'];
                break 2;
            }
        }

        return $this->table('Teacher', 'Assessments and grades', 'Save a grade as a draft. Administrative staff verify and release it.', ['Assessment', 'Student', 'Grade / 20', 'State'], $rows, $notes[0]);
    }

    public function teacherAttendance(): View
    {
        $ids = $this->assignmentIds();
        $rows = AttendanceRecord::query()->with(['student.profile.person', 'lesson.assignment.subject', 'corrections'])
            ->whereHas('lesson', fn ($query) => $query->whereIn('assignment_id', $ids))
            ->orderBy('lesson_start_snapshot')
            ->get()->map(fn (AttendanceRecord $row) => [
                $row->student->profile->person->preferred_name,
                $row->lesson->assignment->subject->name,
                $row->classroom_arrival,
                ucfirst($row->status),
                ucfirst($row->validation_state),
                $row->corrections->isEmpty() ? '—' : 'Correction not re-finalized',
            ]);

        return $this->table('Teacher', 'Lesson attendance', 'School entry is preliminary. The saved lesson start decides lateness.', ['Student', 'Lesson', 'Classroom arrival', 'Status', 'State', 'Correction'], $rows);
    }

    public function teacherLearning(): View
    {
        $ids = $this->assignmentIds();
        $lessons = LessonContent::query()->whereIn('teaching_assignment_id', $ids)->get()->map(fn (LessonContent $row) => [
            $row->title, 'Lesson', $row->published ? 'Published' : 'Draft',
        ]);
        $assignments = \App\Models\Assignment::query()->whereIn('teaching_assignment_id', $ids)->get()->map(fn ($row) => [
            $row->title, 'Assignment', $row->published ? 'Published' : 'Draft',
        ]);

        return $this->table('Teacher', 'E-learning and assignments', 'Students see published activities only.', ['Activity', 'Type', 'Status'], $lessons->concat($assignments));
    }

    public function teacherQuizzes(): View
    {
        $links = Quiz::query()->whereIn('teaching_assignment_id', $this->assignmentIds())->orderBy('title')->get()
            ->map(fn (Quiz $quiz) => [$quiz->title.' · '.str_replace('_', ' ', $quiz->lifecycle_state), route('teacher.quiz', $quiz)])
            ->all();

        return $this->menu('Teacher', 'Quizzes', 'AI output stays unpublished until you approve it.', $links);
    }

    public function teacherQuiz(Quiz $quiz): View
    {
        $this->ownsQuiz($quiz);

        return view('pages.quiz', [
            'role' => 'Teacher',
            'title' => $quiz->title,
            'lead' => ucfirst(str_replace('_', ' ', $quiz->lifecycle_state)).' · '.str_replace('_', ' ', $quiz->origin),
            'quiz' => $quiz->load('questions.options'),
            'showKey' => true,
            'forms' => Forms::quiz($quiz->quiz_id),
        ]);
    }

    public function teacherLibrary(): View
    {
        return $this->libraryTable('Teacher');
    }

    public function student(): View
    {
        return $this->menu('Student', 'Student dashboard', 'Select an authorized workspace.', [
            ['Timetable', route('student.timetable')],
            ['Published results', route('student.results')],
            ['Own attendance', route('student.attendance')],
            ['Student learning', route('student.learning')],
            ['Quizzes', route('student.quizzes')],
            ['Digital library', route('student.library')],
        ]);
    }

    public function studentTimetable(): View
    {
        $classIds = $this->activeClassIds();
        $rows = ScheduledLesson::query()->with('assignment.subject')
            ->where('published', 1)
            ->whereHas('assignment', fn ($query) => $query->whereIn('class_id', $classIds))
            ->orderBy('starts_at')->get()->map(fn (ScheduledLesson $row) => [
                $row->starts_at, $row->assignment->subject->name,
            ]);

        return $this->table('Student', 'My timetable', 'Published lessons for your class. Drafts are hidden.', ['When', 'Subject'], $rows);
    }

    public function studentResults(): View
    {
        $studentId = $this->profile('student')->profile_id;
        $rows = Grade::query()->with('assessment.assignment.subject')
            ->where('student_id', $studentId)
            ->whereHas('release', fn ($query) => $query->where('status', 'released'))
            ->get()->map(fn (Grade $row) => [
                $row->assessment->assignment->subject->name, $row->value, 'Published',
            ]);

        $averages = Averages::forStudent($studentId, true);

        return view('pages.show', [
            'role' => 'Student',
            'title' => 'Published academic results',
            'lead' => 'Released results only.',
            'note' => $averages['note'],
            'headers' => ['Subject', 'Grade / 20', 'State'],
            'rows' => $rows,
            'sections' => [[
                'title' => 'Averages',
                'headers' => ['Subject', 'Average', 'Value'],
                'rows' => $averages['rows'],
            ]],
            'forms' => [],
        ]);
    }

    public function studentAttendance(): View
    {
        $studentId = $this->profile('student')->profile_id;
        $rows = AttendanceRecord::query()->with('lesson.assignment.subject')
            ->where('student_id', $studentId)
            ->where('validation_state', 'finalized')
            ->orderBy('lesson_start_snapshot')
            ->get()->map(fn (AttendanceRecord $row) => [
                $row->lesson_start_snapshot, $row->lesson->assignment->subject->name, ucfirst($row->status).' - Finalized',
            ]);

        $day = AttendanceDay::summary($studentId, now()->toDateString());
        $note = $day['finalized'].' of '.$day['lessons'].' published lessons are finalized today.'.($day['partial'] ? ' This is a partial day.' : '');

        return $this->table('Student', 'My attendance', 'Finalized lesson attendance. School entry does not set this status.', ['When', 'Lesson', 'Status'], $rows, $note);
    }

    public function studentLearning(): View
    {
        $classIds = $this->activeClassIds();
        $quizzes = Quiz::query()->where('lifecycle_state', 'published')
            ->whereHas('assignment', fn ($query) => $query->whereIn('class_id', $classIds))
            ->get()->map(fn (Quiz $row) => [
                $row->title, 'Quiz', 'Open',
            ]);
        $submissions = StudentSubmission::query()->with('assignment')
            ->where('student_id', $this->profile('student')->profile_id)
            ->get()->map(fn (StudentSubmission $row) => [
                $row->assignment->title, 'Assignment', $row->feedback ? 'Feedback released' : 'Submitted', $row->feedback ?? '—',
            ]);

        return $this->table('Student', 'Student learning', 'Open published activities, submit homework, and read released feedback.', ['Activity', 'Type', 'Status', 'Feedback'], $quizzes->map(fn ($row) => [$row[0], $row[1], $row[2], '—'])->concat($submissions));
    }

    public function studentQuizzes(): View
    {
        $links = Quiz::query()->where('lifecycle_state', 'published')
            ->whereHas('assignment', fn ($query) => $query->whereIn('class_id', $this->activeClassIds()))
            ->orderBy('title')->get()
            ->map(fn (Quiz $quiz) => [$quiz->title, route('student.quiz', $quiz)])
            ->all();

        return $this->menu('Student', 'Quizzes', 'Published quizzes for your class.', $links);
    }

    public function studentQuiz(Quiz $quiz): View
    {
        abort_unless($quiz->lifecycle_state === 'published', 403);
        $studentId = $this->profile('student')->profile_id;
        $score = \App\Models\QuizResult::query()
            ->where('released', 1)
            ->whereHas('attempt', fn ($query) => $query->where('quiz_id', $quiz->quiz_id)->where('student_id', $studentId))
            ->value('score');

        return view('pages.quiz', [
            'role' => 'Student',
            'title' => $quiz->title,
            'lead' => 'Answer the published quiz.',
            'quiz' => $quiz->load('questions.options'),
            'showKey' => false,
            'score' => $score,
        ]);
    }

    public function studentLibrary(): View
    {
        return $this->libraryTable('Student', true);
    }

    public function guardian(): View
    {
        return $this->menu('Parent / Guardian', 'Parent / Guardian dashboard', 'Select an authorized workspace.', [
            ['Family portal', route('guardian.family')],
            ['Notifications', route('guardian.notifications')],
        ]);
    }

    public function family(): View
    {
        $studentIds = $this->linkedStudentIds();
        $child = request('child');
        if ($child !== null && $studentIds->contains($child)) {
            $studentIds = collect([$child]);
        }
        $children = \App\Models\Student::query()->with('profile.person')->whereIn('profile_id', $this->linkedStudentIds())->get();
        $date = request('on', now()->toDateString());
        $summary = $studentIds->map(function ($studentId) use ($date) {
            $day = AttendanceDay::summary($studentId, $date);
            $name = \App\Models\Student::query()->with('profile.person')->find($studentId)?->profile->person->preferred_name;

            return [$name, $date, $day['finalized'].' / '.$day['lessons'], $day['partial'] ? 'Partial day' : 'Complete or no lessons'];
        });
        $attendance = AttendanceRecord::query()->with(['student.profile.person', 'lesson.assignment.subject'])
            ->whereIn('student_id', $studentIds)
            ->where('validation_state', 'finalized')
            ->orderBy('lesson_start_snapshot')
            ->get()->map(fn (AttendanceRecord $row) => [
                $row->student->profile->person->preferred_name,
                $row->lesson->assignment->subject->name,
                $row->lesson_start_snapshot,
                ucfirst($row->status),
            ]);
        $results = Grade::query()->with(['student.profile.person', 'assessment.assignment.subject'])
            ->whereIn('student_id', $studentIds)
            ->whereHas('release', fn ($query) => $query->where('status', 'released'))
            ->get()->map(fn (Grade $row) => [
                $row->student->profile->person->preferred_name,
                $row->assessment->assignment->subject->name,
                $row->value,
            ]);
        $classIds = Enrollment::query()->whereIn('student_id', $studentIds)->where('status', 'active')->pluck('class_id');
        $timetable = ScheduledLesson::query()->with('assignment.subject')->where('published', 1)
            ->whereHas('assignment', fn ($query) => $query->whereIn('class_id', $classIds))
            ->orderBy('starts_at')->get()->map(fn (ScheduledLesson $row) => [$row->starts_at, $row->assignment->subject->name]);
        $announcements = Announcement::query()->where('published', 1)->orderByDesc('published_at')->get()
            ->map(fn (Announcement $row) => [$row->title, $row->audience, $row->published_at]);
        return view('pages.show', [
            'role' => 'Parent / Guardian',
            'title' => 'Family portal',
            'lead' => 'Linked children only. Revoked links are hidden.',
            'note' => 'Daily summary counts finalized lessons and marks a partial day when a published lesson is still open.',
            'sections' => [
                ['title' => 'Daily summary', 'headers' => ['Child', 'Date', 'Finalized lessons', 'Day'], 'rows' => $summary],
                ['title' => 'Finalized attendance', 'headers' => ['Child', 'Lesson', 'When', 'Attendance'], 'rows' => $attendance],
                ['title' => 'Released results', 'headers' => ['Child', 'Subject', 'Grade / 20'], 'rows' => $results],
                ['title' => 'Published timetable', 'headers' => ['When', 'Subject'], 'rows' => $timetable],
                ['title' => 'Announcements', 'headers' => ['Title', 'Audience', 'Published'], 'rows' => $announcements],
            ],
            'forms' => [[
                'title' => 'Choose a linked child',
                'action' => route('guardian.family'),
                'method' => 'get',
                'submit' => 'Show child',
                'disabled' => false,
                'reason' => null,
                'fields' => [
                    ['name' => 'child', 'label' => 'Child', 'type' => 'select', 'required' => false, 'options' => $children->mapWithKeys(fn ($row) => [$row->profile_id => $row->profile->person->preferred_name])->all()],
                    ['name' => 'on', 'label' => 'Summary date', 'type' => 'date', 'required' => false],
                ],
            ]],
        ]);
    }

    public function notifications(): View
    {
        $rows = Notification::query()->with('attendance.lesson.assignment.subject', 'attendance.lesson.assignment.schoolClass')
            ->where('account_id', $this->account()->account_id)
            ->where('superseded', 0)
            ->orderByDesc('created_at')
            ->get()->map(fn (Notification $row) => [
                ucfirst($row->notification_type),
                $row->attendance?->lesson->assignment->subject->name.' · '.$row->attendance?->lesson->assignment->schoolClass->class_name,
                $row->created_at,
            ]);

        return $this->table('Parent / Guardian', 'Notifications', 'Current alerts for your linked child. Superseded alerts stay in the audit history.', ['Notification', 'Class', 'Created'], $rows);
    }

    public function libraryManager(): View
    {
        return $this->menu('Digital Library Manager', 'Digital Library Manager dashboard', 'Select an authorized workspace.', [
            ['Digital library', route('library.resources')],
        ]);
    }

    public function libraryResources(): View
    {
        $rows = DigitalResource::query()->with('categories')->orderBy('title')
            ->when(request('q'), fn ($query, $search) => $query->where('title', 'like', '%'.$search.'%'))
            ->get()->map(fn (DigitalResource $row) => [
            ['label' => $row->title, 'url' => route('library.open', $row)],
            $row->categories->pluck('name')->join(', ') ?: '—',
            ucfirst($row->status),
        ]);

        return $this->table('Digital Library Manager', 'Digital library', 'Publication requires a passed ministry check and a passed rights check.', ['Resource', 'Category', 'Verification status'], $rows);
    }

    public function gates(): View
    {
        return $this->table('Super Administrator', 'Go-live gates', 'These gates stay closed until the school records them. The rest of the system stays available.', ['Gate', 'State'], collect([
            ['Load test: 2,000 sessions, ordinary pages and attendance validation within 2 seconds, alerts within 15 seconds', 'Not run'],
            ['Availability '.config('sms.availability_target').', recovery point '.config('sms.recovery_point').', recovery time '.config('sms.recovery_time'), 'Target recorded, not measured'],
            ['Live fingerprint capture', config('sms.fingerprint_authorized') ? 'Authorized' : 'Off until legal authorization, privacy safeguards, and consent are recorded'],
            ['Official coefficients, payroll, and retention', (config('sms.official_coefficients') && config('sms.official_payroll') && config('sms.official_retention')) ? 'Loaded' : 'Sample tables are not accepted as school policy'],
            ['AI provider', config('sms.ai_provider') ? 'Connected' : 'Not connected. Manual quizzes still work'],
        ]));
    }

    public function retention(): View
    {
        $rows = DataRetentionRule::query()->orderBy('category')->get()->map(fn (DataRetentionRule $row) => [
            $row->category,
            $row->retention_period ?? '—',
            $row->legal_hold ? 'Hold' : '—',
            ucfirst($row->status),
        ]);

        return $this->table('Authorized Data Administrator', 'Data retention settings', 'Periods are samples. A legal hold prevents deletion.', ['Category', 'Period', 'Legal hold', 'Status'], $rows);
    }

    private function account(): Account
    {
        return request()->attributes->get('smsAccount');
    }

    private function profile(string $kind): UserProfile
    {
        $profile = $this->account()->profiles->firstWhere('profile_kind', $kind);
        abort_if($profile === null, 403, 'This account has no '.$kind.' profile.');

        return $profile;
    }

    private function assignmentIds()
    {
        return TeachingAssignment::query()->where('teacher_id', $this->profile('teacher')->profile_id)->pluck('assignment_id');
    }

    private function activeClassIds()
    {
        return Enrollment::query()
            ->where('student_id', $this->profile('student')->profile_id)
            ->where('status', 'active')
            ->pluck('class_id');
    }

    private function linkedStudentIds()
    {
        return GuardianLink::query()
            ->where('guardian_profile_id', $this->profile('parent_guardian')->profile_id)
            ->where('active', 1)
            ->pluck('student_profile_id');
    }

    private function ownsQuiz(Quiz $quiz): void
    {
        abort_unless($this->assignmentIds()->contains($quiz->teaching_assignment_id), 403);
    }

    private function lessonRows(bool $mine, bool $hideTeacher = false)
    {
        $query = ScheduledLesson::query()->with(['assignment.subject', 'assignment.schoolClass', 'assignment.teacher.staff.profile.person'])->orderBy('starts_at');
        if ($mine) {
            $query->whereIn('assignment_id', $this->assignmentIds());
        }

        return $query->get()->map(function (ScheduledLesson $row) use ($hideTeacher) {
            $cells = [
                $row->starts_at,
                $row->assignment->schoolClass->class_name,
                $row->assignment->subject->name,
            ];
            if (! $hideTeacher) {
                $cells[] = $row->assignment->teacher->staff->profile->person->preferred_name;
            }
            $cells[] = $row->published ? 'Published' : 'Draft';

            return $cells;
        });
    }

    private function libraryTable(string $role, bool $publishedOnly = false): View
    {
        $query = DigitalResource::query()->with('categories')->orderBy('title');
        if ($publishedOnly) {
            $query->where('status', 'published');
        }
        if ($search = request('q')) {
            $query->where('title', 'like', '%'.$search.'%');
        }
        $rows = $query->get()->map(fn (DigitalResource $row) => [
            ($publishedOnly || $row->status === 'published' || $role === 'Digital Library Manager')
                ? ['label' => $row->title, 'url' => route('library.open', $row)]
                : $row->title,
            $row->categories->pluck('name')->join(', ') ?: '—',
            $row->status === 'published' ? 'Available' : ucfirst($row->status),
        ]);

        return $this->table($role, 'Digital library', 'Published resources are available to the school.', ['Resource', 'Subject', 'Availability'], $rows);
    }

    private function workspaces(): array
    {
        $map = [
            'Super Administrator' => ['Super Administrator', route('super.home')],
            'School Principal' => ['School Principal', route('principal.home')],
            'Administrative Staff' => ['Administrative Staff', route('admin.home')],
            'Financial Staff' => ['Financial Staff', route('finance.home')],
            'Teacher' => ['Teacher', route('teacher.home')],
            'Student' => ['Student', route('student.home')],
            'Parent/Guardian' => ['Parent / Guardian', route('guardian.home')],
            'Digital Library Manager' => ['Digital Library Manager', route('library.home')],
        ];

        return $this->account()->roles->map(function ($role) use ($map) {
            if (! isset($map[$role->role_name])) {
                return null;
            }

            return ['label' => $map[$role->role_name][0], 'url' => $map[$role->role_name][1]];
        })->filter()->values()->all();
    }

    private function menu(string $role, string $title, string $lead, array $links): View
    {
        return view('pages.show', [
            'role' => $role,
            'title' => $title,
            'lead' => $lead,
            'workspaces' => array_map(fn ($link) => ['label' => $link[0], 'url' => $link[1]], $links),
        ]);
    }

    private function table(string $role, string $title, string $lead, array $headers, $rows, ?string $note = null): View
    {
        return view('pages.show', [
            'role' => $role,
            'title' => $title,
            'lead' => $lead,
            'headers' => $headers,
            'rows' => $rows,
            'note' => $note,
            'forms' => Forms::for(request()->route()?->getName()),
        ]);
    }
}
