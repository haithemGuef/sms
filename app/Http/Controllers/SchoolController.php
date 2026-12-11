<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Account;
use App\Models\Assignment;
use App\Models\Student;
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
use App\Models\Role;
use App\Models\ScheduledLesson;
use App\Models\SchoolClass;
use App\Models\SchoolEntryEvent;
use App\Models\SchoolStaff;
use App\Models\StudentPayment;
use App\Models\StudentSubmission;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\UserProfile;
use App\School\Inbox;
use App\School\TimetablePdf;
use App\School\WeekTimetable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SchoolController extends Controller
{
    public function home(): View
    {
        $roles = $this->orderedRoles();
        $take = $roles->count() <= 1 ? 4 : max(1, intdiv(4, $roles->count()));
        $stats = [];
        foreach ($roles as $role) {
            foreach (array_slice($this->roleStats($role), 0, $take) as $stat) {
                $stats[] = $stat;
            }
        }

        return view('pages.show', [
            'title' => 'Home',
            'role' => $roles->count() === 1 ? str_replace('Parent/Guardian', 'Parent / Guardian', $roles->first()) : null,
            'lead' => $this->account()->person->preferred_name,
            'stats' => array_slice($stats, 0, 4),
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
        $role = request()->filled('role') ? Role::query()->find(request('role')) : null;
        abort_if(request()->filled('role') && $role === null, 404);
        $catalog = Role::query()->orderBy('role_name')->get();

        $query = Person::query()->with(['account.roles'])->orderBy('preferred_name');
        if ($role) {
            $query->whereHas('account.roles', fn ($roles) => $roles->where('role.role_id', $role->role_id));
        }
        if ($search = request('q')) {
            $query->where(function ($inner) use ($search) {
                $inner->where('preferred_name', 'like', '%'.$search.'%')
                    ->orWhereHas('account', fn ($account) => $account->where('login_name', 'like', '%'.$search.'%'));
            });
        }
        $rows = $query->get()->map(function (Person $person) use ($catalog) {
            $assigned = ($person->account?->roles ?? collect())->unique('role_id')->sortBy('role_name')->values();
            $assignedIds = array_flip($assigned->pluck('role_id')->all());

            return $this->line([
                $person->preferred_name,
                $person->account->account_status ?? 'No account',
                $assigned->pluck('role_name')->join(', ') ?: '—',
            ], [
                'account_id' => $person->account?->account_id,
                'account_status' => $person->account?->account_status,
                'assignable_roles' => $catalog
                    ->reject(fn (Role $item) => isset($assignedIds[$item->role_id]))
                    ->mapWithKeys(fn (Role $item) => [$item->role_id => __($item->role_name)])
                    ->all(),
                'removable_roles' => $assigned
                    ->mapWithKeys(fn (Role $item) => [$item->role_id => __($item->role_name)])
                    ->all(),
            ]);
        });

        return $this->table(
            'Super Administrator',
            'Accounts and permissions',
            $role ? $role->role_name : 'Manage account status and role assignments.',
            ['Name', 'Account status', 'Roles'],
            $rows
        );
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
        $corrections = FinancialCorrectionRequest::query()->orderBy('requested_at')->get()->map(fn ($row) => $this->line([
            'Transaction correction', 'Financial Staff', $row->reason, ucfirst($row->approval_state),
        ], [
            'request_id' => $row->request_id,
            'summary' => $row->reason,
        ]));
        $payroll = PayrollRecord::query()->with('approval')->orderBy('period')->get()->map(fn (PayrollRecord $row) => $this->line([
            'Prepared payroll', 'Financial Staff', $row->period, str_replace('_', ' ', $row->approval->status ?? $row->state),
        ], [
            'payroll_id' => $row->payroll_id,
            'summary' => $row->period,
        ]));

        return $this->table('School Principal', 'Principal approvals', 'Review transaction corrections and prepared payroll.', ['Request', 'Requested by', 'Reason / period', 'Status'], $corrections->concat($payroll));
    }

    public function announcements(): View
    {
        $rows = Announcement::query()->orderBy('published')->orderByDesc('published_at')->get()->map(fn (Announcement $row) => $this->line([
            $row->title,
            __(Forms::audienceLabel($row->audience)),
            $row->published ? 'Published' : 'Draft',
        ], $row->published ? [] : [
            'announcement_id' => $row->announcement_id,
            'title' => $row->title,
        ]));

        $role = request()->routeIs('admin.announcements') ? 'Administrative Staff' : 'School Principal';

        return $this->table($role, 'School announcements', 'Draft and publish school announcements.', ['Title', 'Audience', 'Status'], $rows);
    }

    public function administrative(): View
    {
        return $this->menu('Administrative Staff', 'Administrative Staff dashboard', 'Select an authorized workspace.', [
            ['Student records', route('admin.students')],
            ['Academic years', route('admin.structure.years')],
            ['Classes', route('admin.structure.classes')],
            ['Subjects', route('admin.structure.subjects')],
            ['Teaching assignments', route('admin.structure.assignments')],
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
        $links = GuardianLink::query()->with(['guardian.profile.person', 'student.profile.person'])->where('active', 1)
            ->when(request('q'), function ($query, $search) {
                $query->where(function ($inner) use ($search) {
                    $inner->whereHas('guardian.profile.person', fn ($person) => $person->where('preferred_name', 'like', '%'.$search.'%'))
                        ->orWhereHas('student', function ($student) use ($search) {
                            $student->where('student_number', 'like', '%'.$search.'%')
                                ->orWhereHas('profile.person', fn ($person) => $person->where('preferred_name', 'like', '%'.$search.'%'));
                        });
                });
            })
            ->get()
            ->groupBy('guardian_profile_id')
            ->map(function ($group) {
                $students = $group->sortBy(fn (GuardianLink $row) => $row->student->profile->person->preferred_name);

                return $this->line([
                    $group->first()->guardian->profile->person->preferred_name,
                    $students->map(fn (GuardianLink $row) => $row->student->profile->person->preferred_name)->join(', '),
                ], [
                    'guardian_profile_id' => $group->first()->guardian_profile_id,
                    'students' => $students->mapWithKeys(fn (GuardianLink $row) => [
                        $row->student_profile_id => $row->student->profile->person->preferred_name,
                    ])->all(),
                ]);
            })
            ->sortBy(fn (array $row) => $row['cells'][0])
            ->values();

        return $this->table('Administrative Staff', 'Student records', 'Search and open the school register.', ['Name', 'Student ID', 'Class', 'Status'], $rows, null, [[
            'title' => 'Guardians',
            'headers' => ['Guardian', 'Students'],
            'rows' => $links,
        ]]);
    }

    public function staff(): View
    {
        $rows = SchoolStaff::query()->with('profile.person')->orderBy('staff_number')
            ->when(request('q'), function ($query, $search) {
                $query->where('staff_number', 'like', '%'.$search.'%')
                    ->orWhereHas('profile.person', fn ($person) => $person->where('preferred_name', 'like', '%'.$search.'%'));
            })
            ->get()->map(fn (SchoolStaff $row) => $this->line([
            $row->profile->person->preferred_name,
            $row->staff_number,
            ucfirst(str_replace('_', ' ', $row->profile->profile_kind)),
            ucfirst($row->employment_status),
        ], [
            'profile_id' => $row->profile_id,
            'preferred_name' => $row->profile->person->preferred_name,
            'employment_status' => $row->employment_status,
        ]));

        return $this->table('Administrative Staff', 'Staff records', 'Teaching staff are marked on the teacher profile.', ['Name', 'Staff ID', 'Profile', 'Employment'], $rows);
    }

    public function structure(): RedirectResponse
    {
        return redirect()->route('admin.structure.years');
    }

    public function years(): View
    {
        $labels = ['planned' => __('Planned'), 'current' => __('Current'), 'historical' => __('Historical')];
        $rows = AcademicYear::query()->orderBy('label')->get()->map(function (AcademicYear $year) use ($labels) {
            $allowed = $year->status === 'historical'
                ? ['historical' => $labels['historical']]
                : $labels;

            return $this->line([
                $year->label,
                ucfirst($year->status),
            ], [
                'year_id' => $year->year_id,
                'label' => $year->label,
                'status' => $year->status,
                'statuses' => $allowed,
            ]);
        });

        return $this->table('Administrative Staff', 'Academic years', 'A year label is unique. A historical year stays historical.', ['Year', 'Status'], $rows);
    }

    public function classes(): View
    {
        $years = AcademicYear::query()->orderBy('label')->get();
        $used = array_fill_keys(Enrollment::query()->distinct()->pluck('class_id')->all(), true);
        foreach (TeachingAssignment::query()->distinct()->pluck('class_id') as $classId) {
            $used[$classId] = true;
        }
        $rows = SchoolClass::query()->with('year')->orderBy('class_name')->get()
            ->sortBy(fn (SchoolClass $row) => $row->year->label.' '.$row->class_name)
            ->values()
            ->map(function (SchoolClass $class) use ($years, $used) {
                $choices = $years->filter(function (AcademicYear $year) use ($class, $used) {
                    if (isset($used[$class->class_id])) {
                        return $year->year_id === $class->academic_year_id;
                    }
                    if ($class->year->status === 'historical') {
                        return $year->status === 'historical';
                    }

                    return $year->status !== 'historical';
                })->mapWithKeys(fn (AcademicYear $year) => [$year->year_id => $year->label]);

                return $this->line([
                    $class->class_name,
                    ucfirst($class->education_level),
                    $class->year->label,
                    ucfirst($class->year->status),
                ], [
                    'class_id' => $class->class_id,
                    'class_name' => $class->class_name,
                    'education_level' => $class->education_level,
                    'academic_year_id' => $class->academic_year_id,
                    'years' => $choices->all(),
                ]);
            });

        return $this->table('Administrative Staff', 'Classes', 'A class name is unique inside its year. A historical class cannot move to the current year.', ['Class', 'Level', 'Year', 'Year status'], $rows);
    }

    public function subjects(): View
    {
        $rows = Subject::query()->orderBy('name')->get()->map(fn (Subject $subject) => $this->line([
            $subject->name,
        ], [
            'subject_id' => $subject->subject_id,
            'name' => $subject->name,
        ]));

        return $this->table('Administrative Staff', 'Subjects', 'A subject name is unique.', ['Subject'], $rows);
    }

    public function assignments(): View
    {
        $teachers = \App\Models\Teacher::query()->with('staff.profile.person')->get();
        $activeTeachers = $teachers
            ->filter(fn ($row) => $row->teaching_status === 'active' && $row->staff->employment_status === 'active')
            ->mapWithKeys(fn ($row) => [$row->profile_id => $row->staff->profile->person->preferred_name]);
        $subjects = Subject::query()->orderBy('name')->pluck('name', 'subject_id');
        $classes = SchoolClass::query()->with('year')->orderBy('class_name')->get();
        $used = collect(DB::select('
            SELECT assignment_id AS id FROM scheduled_lesson
            UNION SELECT teaching_assignment_id FROM lesson_content
            UNION SELECT teaching_assignment_id FROM assignment
            UNION SELECT teaching_assignment_id FROM quiz
            UNION SELECT teaching_assignment_id FROM assessment
        '))->pluck('id')->flip();
        $rows = TeachingAssignment::query()->with(['schoolClass.year', 'subject', 'teacher.staff.profile.person'])->get()
            ->sortBy(fn (TeachingAssignment $row) => $row->schoolClass->year->label.' '.$row->schoolClass->class_name.' '.$row->subject->name)
            ->values()
            ->map(function (TeachingAssignment $row) use ($activeTeachers, $teachers, $subjects, $classes, $used) {
                $locked = $used->has($row->assignment_id);
                $historical = $row->schoolClass->year->status === 'historical';
                $teacherChoices = $activeTeachers->all();
                if (! isset($teacherChoices[$row->teacher_id])) {
                    $current = $teachers->firstWhere('profile_id', $row->teacher_id);
                    if ($current) {
                        $teacherChoices[$row->teacher_id] = $current->staff->profile->person->preferred_name;
                    }
                }
                $subjectChoices = $locked
                    ? [$row->subject_id => $row->subject->name]
                    : $subjects->all();
                $classChoices = $classes->filter(function (SchoolClass $class) use ($row, $locked, $historical) {
                    if ($locked) {
                        return $class->class_id === $row->class_id;
                    }
                    if ($historical) {
                        return $class->year->status === 'historical';
                    }

                    return $class->year->status !== 'historical';
                })->mapWithKeys(fn (SchoolClass $class) => [$class->class_id => $class->class_name.' · '.$class->year->label]);

                return $this->line([
                    $row->schoolClass->class_name,
                    $row->subject->name,
                    $row->teacher->staff->profile->person->preferred_name,
                    $row->schoolClass->year->label,
                    ucfirst($row->schoolClass->year->status),
                ], [
                    'assignment_id' => $row->assignment_id,
                    'teacher_id' => $row->teacher_id,
                    'subject_id' => $row->subject_id,
                    'class_id' => $row->class_id,
                    'summary' => $row->teacher->staff->profile->person->preferred_name.' · '.$row->subject->name.' · '.$row->schoolClass->class_name,
                    'teachers' => $teacherChoices,
                    'subjects' => $subjectChoices,
                    'classes' => $classChoices->all(),
                ]);
            });

        return $this->table('Administrative Staff', 'Teaching assignments', 'One teacher per subject in a class. A historical class stays out of an open year.', ['Class', 'Subject', 'Teacher', 'Year', 'Year status'], $rows);
    }

    public function enrollment(): View
    {
        $classesByYear = SchoolClass::query()->orderBy('class_name')->get()->groupBy('academic_year_id');
        $rows = Enrollment::query()->with(['student.profile.person', 'schoolClass', 'year'])->orderBy('start_date')->get()
            ->map(function (Enrollment $row) use ($classesByYear) {
                $bind = [];
                if ($row->status === 'active') {
                    $others = ($classesByYear->get($row->academic_year_id) ?? collect())
                        ->where('class_id', '!=', $row->class_id);
                    $bind = [
                        'enrollment_id' => $row->enrollment_id,
                        'student' => $row->student->profile->person->preferred_name,
                        'current_class' => $row->schoolClass->class_name,
                        'classes' => $others->mapWithKeys(fn (SchoolClass $class) => [$class->class_id => $class->class_name])->all(),
                    ];
                }

                return $this->line([
                    $row->student->profile->person->preferred_name,
                    $row->year->label,
                    $row->schoolClass->class_name,
                    ucfirst($row->status),
                    $row->start_date,
                    $row->end_date ?? '—',
                ], $bind);
            });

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
        return $this->weekView('Administrative Staff', 'Timetable', 'Draft lessons stay hidden from students and guardians.', $this->lessonsForWeek(false, false, null, true), true, true, true);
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

        return $this->table('Administrative Staff', 'School entry', 'A school entry marks the student present for the lesson at that date and time.', ['Student', 'Time', 'Source', 'Outcome'], $rows, $clearance ? 'Fingerprint adapter is cleared.' : 'Fingerprint adapter is unavailable. Manual entry is available.');
    }

    public function results(): View
    {
        $rows = Grade::query()->with(['student.profile.person', 'assessment', 'release'])->orderBy('assessment_id')->get()
            ->map(function (Grade $row) {
                $state = match ($row->release?->status) {
                    'released' => 'Released',
                    'verified' => 'Verified',
                    default => 'Pending verification',
                };
                $bind = ['summary' => $row->assessment->name];
                if ($row->release === null) {
                    $bind['assessment_id'] = $row->assessment_id;
                } elseif ($row->release->status === 'verified') {
                    $bind['release_id'] = $row->release_id;
                }

                return $this->line([
                    $row->assessment->name,
                    $row->student->profile->person->preferred_name,
                    $row->value,
                    $state,
                ], $bind);
            });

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
        $payments = StudentPayment::query()->with(['student.profile.person', 'fee'])->get()->map(fn (StudentPayment $row) => $this->line([
            $row->fee->name, $row->student->profile->person->preferred_name, $row->amount, ucfirst(str_replace('_', ' ', $row->method)), 'Recorded',
        ], ['student_payment_id' => $row->payment_id]));
        $payroll = PayrollRecord::query()->with('approval')->get()->map(fn (PayrollRecord $row) => $this->line([
            $row->period,
            'Payroll',
            $row->net_pay,
            '—',
            str_replace('_', ' ', $row->approval->status ?? $row->state),
        ], $row->approval?->status === 'approved' ? ['payroll_id' => $row->payroll_id] : []));

        return $this->table('Financial Staff', 'Finance and payroll', 'Salary payment becomes available after Principal approval.', ['Item', 'Who', 'Amount', 'Method', 'State'], $payments->concat($payroll), 'No salary payment is recorded while payroll is waiting for approval.');
    }

    public function teacher(): View
    {
        return $this->menu('Teacher', 'Teacher dashboard', 'Select an authorized workspace.', [
            ['Timetable', route('teacher.timetable')],
            ['Assessments and grades', route('teacher.grades')],
            ['Lesson attendance', route('teacher.attendance')],
            ['E-learning and assignments', route('teacher.learning')],
            ['Digital library', route('teacher.library')],
        ]);
    }

    public function teacherTimetable(): View
    {
        return $this->weekView('Teacher', 'My timetable', 'Lessons assigned to you.', $this->lessonsForWeek(true), true, false, true);
    }

    public function teacherGrades(): View
    {
        $rows = Assessment::query()
            ->with(['assignment.subject', 'assignment.schoolClass'])
            ->whereIn('teaching_assignment_id', $this->assignmentIds())
            ->orderBy('name')
            ->get()
            ->map(fn (Assessment $row) => $this->line([
                $row->name,
                $row->assignment->schoolClass->class_name.' · '.$row->assignment->subject->name,
                $this->assessmentType($row->assessment_type),
            ], [], [
                ['label' => 'Show grades', 'url' => route('teacher.grades.show', $row)],
            ]));

        return $this->table('Teacher', 'Assessments and grades', 'Open an assessment to add a student or edit a grade.', ['Assessment', 'Class and subject', 'Type'], $rows, 'Grades use the 0–20 scale. Results are released by administrative staff. The teacher cannot release them.');
    }

    public function teacherAssessment(Assessment $assessment): View
    {
        abort_unless($this->assignmentIds()->contains($assessment->teaching_assignment_id), 403, 'A teacher can record grades only for an assigned class.');
        $assessment->loadMissing('assignment.subject', 'assignment.schoolClass');

        $rows = Grade::query()
            ->select('grade.*')
            ->join('user_profile', 'user_profile.profile_id', '=', 'grade.student_id')
            ->join('person', 'person.person_id', '=', 'user_profile.person_id')
            ->with(['student.profile.person', 'release'])
            ->where('grade.assessment_id', $assessment->assessment_id)
            ->orderBy('person.preferred_name')
            ->get()
            ->map(fn (Grade $row) => $this->line([
                $row->student->profile->person->preferred_name,
                $row->value,
                $row->release?->status === 'released' ? 'Released' : 'Draft',
            ], [
                'grade_id' => $row->grade_id,
                'assessment_id' => $row->assessment_id,
                'student_id' => $row->student_id,
                'student' => $row->student->profile->person->preferred_name,
                'value' => $row->value,
            ]));

        $lead = $assessment->assignment->schoolClass->class_name.' · '.$assessment->assignment->subject->name.' · '.$this->assessmentType($assessment->assessment_type);

        return $this->table('Teacher', $assessment->name, $lead, ['Student', 'Grade / 20', 'State'], $rows, 'Grades use the 0–20 scale. Results are released by administrative staff. The teacher cannot release them.');
    }

    public function teacherAttendance(): View
    {
        $rows = ScheduledLesson::query()
            ->with(['assignment.subject', 'assignment.schoolClass'])
            ->whereIn('assignment_id', $this->assignmentIds())
            ->orderBy('starts_at')
            ->get()
            ->map(fn (ScheduledLesson $row) => $this->line([
                substr((string) $row->starts_at, 0, 16),
                $row->assignment->schoolClass->class_name.' · '.$row->assignment->subject->name,
                $row->published ? 'Published' : 'Draft',
            ], [], [
                ['label' => 'Show attendances', 'url' => route('teacher.attendance.show', $row)],
            ]));

        return $this->table('Teacher', 'Lesson attendance', 'Open a lesson to record attendance for its students.', ['When', 'Class and subject', 'State'], $rows, 'Change a draft, then validate and publish the whole lesson. Published attendance cannot be edited.');
    }

    public function teacherLessonAttendance(ScheduledLesson $lesson): View
    {
        abort_unless($this->assignmentIds()->contains($lesson->assignment_id), 403, 'A teacher can record grades only for an assigned class.');
        $lesson->loadMissing('assignment.subject', 'assignment.schoolClass');

        $rows = AttendanceRecord::query()
            ->select('attendance_record.*')
            ->join('user_profile', 'user_profile.profile_id', '=', 'attendance_record.student_id')
            ->join('person', 'person.person_id', '=', 'user_profile.person_id')
            ->with(['student.profile.person', 'corrections'])
            ->where('attendance_record.scheduled_lesson_id', $lesson->lesson_id)
            ->orderBy('person.preferred_name')
            ->get()
            ->map(function (AttendanceRecord $row) {
                $latest = $row->corrections->sortByDesc('changed_at')->first();
                $pending = $latest !== null && ($row->finalized_at === null || strtotime((string) $latest->changed_at) > strtotime((string) $row->finalized_at));
                $bind = [
                    'record_id' => $row->record_id,
                    'student' => $row->student->profile->person->preferred_name,
                    'status' => $row->status,
                    'current_status' => ucfirst($row->status),
                    'classroom_arrival' => $row->classroom_arrival ? str_replace(' ', 'T', substr((string) $row->classroom_arrival, 0, 16)) : null,
                    'proposed' => $pending ? ucfirst($latest->revised_status) : null,
                ];
                if ($row->validation_state !== 'finalized') {
                    $bind['draft_id'] = $row->record_id;
                } else {
                    $bind['finalized_id'] = $row->record_id;
                    if ($pending) {
                        $bind['pending_id'] = $row->record_id;
                    }
                }

                return $this->line([
                    $row->student->profile->person->preferred_name,
                    $row->classroom_arrival ? substr((string) $row->classroom_arrival, 0, 16) : '—',
                    ucfirst($row->status),
                    ucfirst($row->validation_state),
                    $pending ? 'Proposed '.ucfirst($latest->revised_status) : '—',
                ], $bind);
            });

        $lead = substr((string) $lesson->starts_at, 0, 16).' · '.$lesson->assignment->schoolClass->class_name.' · '.$lesson->assignment->subject->name;

        return $this->table('Teacher', 'Lesson attendance', $lead, ['Student', 'Classroom arrival', 'Status', 'State', 'Open correction'], $rows, 'Change a draft, then validate and publish the whole lesson. Published attendance cannot be edited.');
    }

    public function teacherLearning(): View
    {
        $ids = $this->assignmentIds();
        $resources = DigitalResource::query()->where('status', 'published')->orderBy('title')->pluck('title', 'resource_id');
        $lessons = LessonContent::query()
            ->with(['teachingAssignment.schoolClass', 'teachingAssignment.subject'])
            ->whereIn('teaching_assignment_id', $ids)
            ->orderBy('title')
            ->get();
        $assignments = Assignment::query()
            ->with(['teachingAssignment.schoolClass', 'teachingAssignment.subject'])
            ->whereIn('teaching_assignment_id', $ids)
            ->orderBy('title')
            ->get();
        $lessonLinks = $lessons->isEmpty() ? collect() : DB::table('lesson_resource')
            ->whereIn('content_id', $lessons->pluck('content_id'))
            ->get(['content_id', 'resource_id'])
            ->groupBy('content_id');
        $assignmentLinks = $assignments->isEmpty() ? collect() : DB::table('assignment_resource')
            ->whereIn('assignment_id', $assignments->pluck('assignment_id'))
            ->get(['assignment_id', 'resource_id'])
            ->groupBy('assignment_id');

        return $this->table('Teacher', 'E-learning and assignments', 'Students see published activities only.', [], [], null, [
            [
                'title' => 'Lessons',
                'headers' => ['Lesson', 'Class and subject', 'Status'],
                'rows' => $lessons->map(fn (LessonContent $row) => $this->activityLine(
                    $row->title,
                    $row->teachingAssignment->schoolClass->class_name.' · '.$row->teachingAssignment->subject->name,
                    (bool) $row->published,
                    'content_id',
                    $row->content_id,
                    'draft_content_id',
                    'link_content_id',
                    $resources,
                    $lessonLinks->get($row->content_id, collect())->pluck('resource_id'),
                )),
            ],
            [
                'title' => 'Assignments',
                'headers' => ['Assignment', 'Class and subject', 'Deadline', 'Status'],
                'rows' => $assignments->map(function (Assignment $row) use ($resources, $assignmentLinks) {
                    $line = $this->activityLine(
                        $row->title,
                        $row->teachingAssignment->schoolClass->class_name.' · '.$row->teachingAssignment->subject->name,
                        (bool) $row->published,
                        'assignment_id',
                        $row->assignment_id,
                        'draft_assignment_id',
                        'link_assignment_id',
                        $resources,
                        $assignmentLinks->get($row->assignment_id, collect())->pluck('resource_id'),
                        substr((string) $row->deadline, 0, 16),
                    );
                    $line['links'] = [[
                        'label' => 'Show submissions',
                        'url' => route('teacher.learning.show', $row),
                    ]];

                    return $line;
                }),
            ],
        ]);
    }

    public function teacherAssignment(Assignment $assignment): View
    {
        abort_unless($this->assignmentIds()->contains($assignment->teaching_assignment_id), 403, 'A teacher can open learning only for an assigned class.');
        $assignment->loadMissing('teachingAssignment.subject', 'teachingAssignment.schoolClass');

        $rows = StudentSubmission::query()
            ->select('student_submission.*')
            ->join('user_profile', 'user_profile.profile_id', '=', 'student_submission.student_id')
            ->join('person', 'person.person_id', '=', 'user_profile.person_id')
            ->with('student.profile.person')
            ->where('student_submission.assignment_id', $assignment->assignment_id)
            ->orderBy('person.preferred_name')
            ->get()
            ->map(fn (StudentSubmission $row) => $this->line([
                $row->student->profile->person->preferred_name,
                substr((string) $row->submitted_at, 0, 16),
                $row->feedback ? 'Feedback released' : 'Submitted',
            ], [
                'submission_id' => $row->submission_id,
                'student' => $row->student->profile->person->preferred_name,
                'feedback' => $row->feedback,
            ], $row->answer_file ? [[
                'label' => 'View answer',
                'url' => route('submission.open', $row),
                'target' => '_blank',
            ]] : []));

        $lead = $assignment->teachingAssignment->schoolClass->class_name.' · '.$assignment->teachingAssignment->subject->name.' · '.substr((string) $assignment->deadline, 0, 16);

        return $this->table('Teacher', $assignment->title, $lead, ['Student', 'Submitted', 'Feedback'], $rows, 'Release feedback from the submission row.');
    }

    public function teacherQuizzes(): View
    {
        $rows = Quiz::query()->whereIn('teaching_assignment_id', $this->assignmentIds())->orderBy('title')->get()
            ->map(fn (Quiz $quiz) => $this->line([
                ['label' => $quiz->title, 'url' => route('teacher.quiz', $quiz)],
                ucfirst(str_replace('_', ' ', $quiz->origin)),
                ucfirst(str_replace('_', ' ', $quiz->lifecycle_state)),
            ]));

        return $this->table('Teacher', 'Quizzes', 'AI output stays unpublished until you approve it. Open a quiz to add questions.', ['Quiz', 'Origin', 'State'], $rows);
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
        return $this->libraryTable('Teacher', true);
    }

    public function student(): View
    {
        return $this->menu('Student', 'Student dashboard', 'Select an authorized workspace.', [
            ['Timetable', route('student.timetable')],
            ['Published results', route('student.results')],
            ['Student learning', route('student.learning')],
            ['Digital library', route('student.library')],
        ]);
    }

    public function studentTimetable(): View
    {
        return $this->weekView('Student', 'My timetable', 'Published lessons for your class. Drafts are hidden.', $this->lessonsForWeek(false, true, $this->activeClassIds()), false, false, false);
    }

    public function studentResults(): View
    {
        $studentId = $this->profile('student')->profile_id;
        $grades = $this->releasedGrades($studentId);
        $rows = $grades->sortBy(fn (Grade $row) => ($row->assessment->assignment->schoolClass->year->label ?? '').' '.$row->assessment->assignment->subject->name)
            ->map(fn (Grade $row) => [
                $row->assessment->assignment->subject->name,
                $row->assessment->assignment->schoolClass->year->label ?? '—',
                $row->value,
            ])->values();

        return view('pages.show', [
            'role' => 'Student',
            'title' => 'Published academic results',
            'headers' => ['Subject', 'Year', 'Grade / 20'],
            'rows' => $rows,
            'report' => $this->reportFor($studentId, $this->account()->person->preferred_name, $grades),
            'forms' => [],
        ]);
    }

    public function studentReport()
    {
        $studentId = $this->profile('student')->profile_id;
        $card = $this->reportFor($studentId, $this->account()->person->preferred_name, $this->releasedGrades($studentId));

        return response(\App\School\ReportCardPdf::make($card), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="report-card.pdf"',
        ]);
    }

    private function releasedGrades(string $studentId)
    {
        return Grade::query()
            ->with(['assessment.assignment.subject', 'assessment.assignment.schoolClass.year'])
            ->where('student_id', $studentId)
            ->whereHas('release', fn ($query) => $query->where('status', 'released'))
            ->get();
    }

    private function reportFor(string $studentId, string $name, $grades): array
    {
        $blocks = [];
        foreach ($grades as $grade) {
            $class = $grade->assessment?->assignment?->schoolClass;
            if ($class === null) {
                continue;
            }
            $blocks[$class->academic_year_id]['year'] = $class->year->label ?? '—';
            $blocks[$class->academic_year_id]['class'][$class->class_name] = $class->class_name;
        }

        $years = [];
        foreach ($blocks as $yearId => $block) {
            $years[] = [
                'year' => $block['year'],
                'class' => implode(', ', $block['class']),
                'rows' => Averages::forStudent($studentId, true, $yearId)['rows'],
            ];
        }
        usort($years, fn (array $left, array $right) => strcmp($left['year'], $right['year']));

        return [
            'name' => $name,
            'download' => route('student.results.pdf'),
            'years' => $years,
        ];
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
        $lessons = LessonContent::query()
            ->with(['teachingAssignment.schoolClass', 'teachingAssignment.subject'])
            ->where('published', 1)
            ->whereIn('teaching_assignment_id', TeachingAssignment::query()->whereIn('class_id', $classIds)->select('assignment_id'))
            ->orderBy('title')
            ->get();
        $files = $this->linkedFiles('lesson_resource', 'content_id', $lessons->pluck('content_id'));
        $rows = $lessons->map(fn (LessonContent $row) => $this->line([
            $row->title,
            $row->teachingAssignment->schoolClass->class_name.' · '.$row->teachingAssignment->subject->name,
        ], [], $this->viewLinks($files->get($row->content_id, collect()))));

        return $this->table('Student', 'Lessons', '', ['Lesson', 'Class and subject'], $rows);
    }

    public function studentActivities(): View
    {
        $studentId = $this->profile('student')->profile_id;
        $classIds = $this->activeClassIds();
        $teachingIds = fn () => TeachingAssignment::query()->whereIn('class_id', $classIds)->select('assignment_id');
        $assignments = Assignment::query()
            ->with(['teachingAssignment.schoolClass', 'teachingAssignment.subject'])
            ->where('published', 1)
            ->whereIn('teaching_assignment_id', $teachingIds())
            ->orderBy('deadline')
            ->get();
        $files = $this->linkedFiles('assignment_resource', 'assignment_id', $assignments->pluck('assignment_id'));
        $submissions = StudentSubmission::query()
            ->where('student_id', $studentId)
            ->whereIn('assignment_id', $assignments->pluck('assignment_id'))
            ->orderBy('submitted_at')
            ->get()
            ->keyBy('assignment_id');
        $assignmentRows = $assignments->map(function (Assignment $row) use ($files, $submissions) {
            $submission = $submissions->get($row->assignment_id);
            $links = $this->viewLinks($files->get($row->assignment_id, collect()));
            if ($submission?->answer_file) {
                $links[] = [
                    'label' => 'Your answer',
                    'url' => route('submission.open', $submission),
                    'target' => '_blank',
                ];
            }

            return $this->line([
                $row->title,
                $row->teachingAssignment->schoolClass->class_name.' · '.$row->teachingAssignment->subject->name,
                $row->deadline,
                $submission?->feedback ?: ($submission ? 'Submitted' : 'Open'),
            ], [
                'assignment_id' => $row->assignment_id,
                'summary' => $row->title,
            ], $links);
        });
        $quizzes = Quiz::query()
            ->with(['assignment.schoolClass', 'assignment.subject'])
            ->where('lifecycle_state', 'published')
            ->whereIn('teaching_assignment_id', $teachingIds())
            ->orderBy('title')
            ->get()
            ->map(fn (Quiz $quiz) => $this->line([
                $quiz->title,
                $quiz->assignment->schoolClass->class_name.' · '.$quiz->assignment->subject->name,
            ], [], [[
                'label' => 'Answer',
                'url' => route('student.quiz', $quiz),
            ]]));

        return $this->table('Student', 'Activities', '', [], [], null, [
            ['title' => 'Assignments', 'headers' => ['Assignment', 'Class and subject', 'Deadline', 'Status'], 'rows' => $assignmentRows],
            ['title' => 'Quizzes', 'headers' => ['Quiz', 'Class and subject'], 'rows' => $quizzes],
        ]);
    }

    public function studentQuizzes(): View
    {
        $rows = Quiz::query()->where('lifecycle_state', 'published')
            ->whereHas('assignment', fn ($query) => $query->whereIn('class_id', $this->activeClassIds()))
            ->orderBy('title')->get()
            ->map(fn (Quiz $quiz) => [
                ['label' => $quiz->title, 'url' => route('student.quiz', $quiz)],
                ucfirst(str_replace('_', ' ', $quiz->origin)),
            ]);

        return $this->table('Student', 'Quizzes', 'Published quizzes for your class.', ['Quiz', 'Origin'], $rows);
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
        $results = Grade::query()->with(['student.profile.person', 'assessment.assignment.subject', 'assessment.assignment.schoolClass.year'])
            ->whereIn('student_id', $studentIds)
            ->whereHas('release', fn ($query) => $query->where('status', 'released'))
            ->get()->map(fn (Grade $row) => [
                $row->student->profile->person->preferred_name,
                $row->assessment->assignment->schoolClass->year->label ?? '—',
                $row->assessment->assignment->schoolClass->class_name,
                $row->assessment->assignment->subject->name,
                $row->assessment->name,
                $this->assessmentType($row->assessment->assessment_type),
                $row->value,
            ]);
        $classIds = Enrollment::query()->whereIn('student_id', $studentIds)->where('status', 'active')->pluck('class_id');
        $timetable = WeekTimetable::make($this->lessonsForWeek(false, true, $classIds), true, false, false);
        $timetable['download'] = route('guardian.timetable.pdf', array_filter(['child' => request('child')]));
        $announcements = Announcement::query()->where('published', 1)->orderByDesc('published_at')->get()
            ->map(fn (Announcement $row) => [$row->title, $row->audience, $row->published_at]);
        return view('pages.show', [
            'role' => 'Parent / Guardian',
            'title' => 'Family portal',
            'lead' => 'Linked children only. Revoked links are hidden.',
            'note' => 'Daily summary counts finalized lessons and marks a partial day when a published lesson is still open.',
            'sections' => [
                ['title' => 'Daily summary', 'headers' => ['Child', 'Date', 'Finalized lessons', 'Day'], 'rows' => $summary],
                ['title' => 'Released results', 'headers' => ['Child', 'Year', 'Class', 'Subject', 'Assessment', 'Type', 'Grade / 20'], 'rows' => $results],
                ['title' => 'Published timetable', 'note' => 'Sunday to Thursday, 08:00 to 17:00, with a break at 12:00.', 'timetable' => $timetable],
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
        $rows = Notification::query()->with([
            'attendance.student.profile.person',
            'attendance.lesson.assignment.subject',
            'attendance.lesson.assignment.schoolClass',
        ])
            ->where('account_id', $this->account()->account_id)
            ->where('superseded', 0)
            ->orderByDesc('created_at')
            ->get()->map(function (Notification $row) {
                $lesson = $row->attendance?->lesson;
                $assignment = $lesson?->assignment;
                $child = $row->attendance?->student?->profile?->person?->preferred_name ?? '—';
                $subject = $assignment?->subject?->name ?? '—';
                $class = $assignment?->schoolClass?->class_name ?? '—';
                $type = match ($row->notification_type) {
                    'absence' => 'Absent',
                    'lateness' => 'Late',
                    default => 'Notice',
                };
                $summary = collect([$child, $subject, $class, $type])->reject(fn (string $part) => $part === '—')->implode(' · ');

                return $this->line([
                    $child,
                    $subject,
                    $class,
                    $lesson?->starts_at ?? '—',
                    $type,
                    $row->read_at ? 'Read' : 'Unread',
                    $row->created_at,
                ], $row->read_at ? [] : [
                    'notification_id' => $row->notification_id,
                    'id' => $row->notification_id,
                    'kind' => 'notification',
                    'summary' => $summary !== '' ? $summary : $type,
                ]);
            });

        return $this->table('Parent / Guardian', 'Notifications', 'Current alerts for your linked child. Superseded alerts stay in the audit history.', ['Child', 'Subject', 'Class', 'When', 'Notification', 'State', 'Created'], $rows);
    }

    public function readNotice(Request $request)
    {
        $data = $request->validate([
            'kind' => ['required', 'in:announcement,notification'],
            'id' => ['required', 'uuid'],
        ]);
        if (! Inbox::read($this->account(), $data['kind'], $data['id'])) {
            throw ValidationException::withMessages(['form' => 'That notification is not in your list.']);
        }

        return back()->with('status', 'Notification read.');
    }

    public function readAllNotices()
    {
        Inbox::readAll($this->account());

        return back()->with('status', 'Notifications read.');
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
            ->get()->map(fn (DigitalResource $row) => $this->line([
            ['label' => $row->title, 'url' => route('library.open', $row), 'target' => '_blank'],
            $row->categories->pluck('name')->join(', ') ?: '—',
            ucfirst($row->status),
        ], ['resource_id' => $row->resource_id]));

        return $this->table('Digital Library Manager', 'Digital library', 'Publication requires a passed ministry check and a passed rights check.', ['Resource', 'Category', 'Verification status'], $rows);
    }

    public function gates(): View
    {
        return $this->table('Super Administrator', 'Go-live gates', 'These gates stay closed until the school records them. The rest of the system stays available.', ['Gate', 'State'], collect([
            ['Load test: 2,000 sessions, ordinary pages and attendance validation within 2 seconds, alerts within 15 seconds', 'Not run'],
            ['Availability '.config('sms.availability_target').', recovery point '.config('sms.recovery_point').', recovery time '.config('sms.recovery_time'), 'Target recorded, not measured'],
            ['Live fingerprint capture', config('sms.fingerprint_authorized') ? 'Authorized' : 'Off until legal authorization, privacy safeguards, and consent are recorded'],
            ['Official coefficients, payroll, and retention', (config('sms.official_coefficients') && config('sms.official_payroll') && config('sms.official_retention')) ? 'Loaded' : 'Sample tables are not accepted as school policy'],
            ['AI provider', (config('sms.ai_provider') && config('sms.ai_key')) ? 'Connected' : 'Not connected. Manual quizzes still work'],
        ]));
    }

    public function retention(): View
    {
        $rows = DataRetentionRule::query()->orderBy('category')->get()->map(function (DataRetentionRule $row) {
            $effective = $row->effective_from ? substr((string) $row->effective_from, 0, 10) : null;

            return $this->line([
                $row->category,
                $row->retention_period ?? '—',
                $row->legal_hold ? 'Hold' : '—',
                ucfirst($row->status),
            ], [
                'rule_id' => $row->rule_id,
                'retention_period' => $row->retention_period,
                'policy_reference' => $row->policy_reference,
                'effective_from' => $effective,
                'expiry_action' => $row->expiry_action,
                'status' => $row->status,
                'legal_hold' => $row->legal_hold ? '1' : '0',
            ]);
        });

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

    private function linkedFiles(string $table, string $key, $ids)
    {
        if ($ids->isEmpty()) {
            return collect();
        }

        return DB::table($table)
            ->join('digital_resource', 'digital_resource.resource_id', '=', $table.'.resource_id')
            ->where('digital_resource.status', 'published')
            ->whereIn($table.'.'.$key, $ids)
            ->orderBy('digital_resource.title')
            ->get([$table.'.'.$key.' as owner_id', 'digital_resource.resource_id', 'digital_resource.title'])
            ->groupBy('owner_id');
    }

    private function viewLinks($files): array
    {
        return $files->map(fn ($file) => [
            'label' => $files->count() === 1 ? 'View' : $file->title,
            'url' => route('library.open', $file->resource_id),
            'target' => '_blank',
        ])->all();
    }

    private function lessonsForWeek(bool $mine = false, bool $publishedOnly = false, $classIds = null, bool $withTeacher = false)
    {
        $with = ['assignment.subject', 'assignment.schoolClass'];
        if ($withTeacher) {
            $with[] = 'assignment.teacher.staff.profile.person';
        }
        $query = ScheduledLesson::query()->with($with)->orderBy('starts_at');
        if ($mine) {
            $query->whereIn('assignment_id', $this->assignmentIds());
        }
        if ($publishedOnly) {
            $query->where('published', 1);
        }
        if ($classIds !== null) {
            $query->whereIn('assignment_id', TeachingAssignment::query()->whereIn('class_id', $classIds)->select('assignment_id'));
        }

        return $query->get();
    }

    public function timetablePdf()
    {
        return $this->timetableFile(WeekTimetable::make($this->lessonsForWeek(false, false, null, true), true, true, true));
    }

    public function teacherTimetablePdf()
    {
        return $this->timetableFile(WeekTimetable::make($this->lessonsForWeek(true), true, false, true));
    }

    public function studentTimetablePdf()
    {
        return $this->timetableFile(WeekTimetable::make($this->lessonsForWeek(false, true, $this->activeClassIds()), false, false, false));
    }

    public function guardianTimetablePdf()
    {
        $studentIds = $this->linkedStudentIds();
        $child = request('child');
        if ($child !== null && $studentIds->contains($child)) {
            $studentIds = collect([$child]);
        }
        $classIds = Enrollment::query()->whereIn('student_id', $studentIds)->where('status', 'active')->pluck('class_id');

        return $this->timetableFile(WeekTimetable::make($this->lessonsForWeek(false, true, $classIds), true, false, false));
    }

    private function weekView(string $role, string $title, string $lead, $lessons, bool $withClass, bool $withTeacher, bool $withState): View
    {
        $grid = WeekTimetable::make($lessons, $withClass, $withTeacher, $withState);
        $downloads = [
            'admin.timetable' => 'admin.timetable.pdf',
            'teacher.timetable' => 'teacher.timetable.pdf',
            'student.timetable' => 'student.timetable.pdf',
        ];
        $current = request()->route()?->getName();
        if (isset($downloads[$current])) {
            $grid['download'] = route($downloads[$current]);
        }

        return view('pages.show', [
            'role' => $role,
            'title' => $title,
            'lead' => $lead,
            'note' => 'Sunday to Thursday, 08:00 to 17:00, with a break at 12:00.',
            'timetable' => $grid,
            'forms' => Forms::for(request()->route()?->getName()),
        ]);
    }

    private function timetableFile(array $grid)
    {
        return response(TimetablePdf::make($grid), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="timetable.pdf"',
        ]);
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
                ? ['label' => $row->title, 'url' => route('library.open', $row), 'target' => '_blank']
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
        $key = $role === 'Parent / Guardian' ? 'Parent/Guardian' : $role;

        return view('pages.show', [
            'role' => $role,
            'title' => $title,
            'lead' => $lead,
            'stats' => $this->roleStats($key),
            'workspaces' => array_map(fn ($link) => ['label' => $link[0], 'url' => $link[1]], $links),
        ]);
    }

    private function orderedRoles()
    {
        $order = [
            'Super Administrator',
            'School Principal',
            'Administrative Staff',
            'Financial Staff',
            'Digital Library Manager',
            'Teacher',
            'Student',
            'Parent/Guardian',
        ];
        $names = $this->account()->roles->pluck('role_name');

        return collect($order)->filter(fn (string $role) => $names->contains($role))->values();
    }

    /**
     * @return list<array{label: string, value: int|string, icon: string, tone: string}>
     */
    private function roleStats(string $role): array
    {
        $card = fn (string $label, int|string $value, string $icon, string $tone) => [
            'label' => $label, 'value' => $value, 'icon' => $icon, 'tone' => $tone,
        ];

        return match ($role) {
            'Super Administrator' => $this->accountStats($card),
            'School Principal' => [
                $card('Corrections waiting', FinancialCorrectionRequest::query()->where('approval_state', 'pending')->count(), 'bx-task', 'warning'),
                $card('Payroll waiting', PayrollRecord::query()->where('state', 'pending_approval')->count(), 'bx-money', 'primary'),
                $card('Announcements', Announcement::query()->where('published', 1)->count(), 'bxs-megaphone', 'info'),
                $card('Classes', SchoolClass::query()->count(), 'bx-buildings', 'secondary'),
            ],
            'Administrative Staff' => $this->registrarStats($card),
            'Financial Staff' => [
                $card('Fees', StudentFee::query()->count(), 'bx-receipt', 'primary'),
                $card('Payments', StudentPayment::query()->count(), 'bx-wallet', 'success'),
                $card('Payroll waiting', PayrollRecord::query()->where('state', 'pending_approval')->count(), 'bx-money', 'warning'),
                $card('Corrections waiting', FinancialCorrectionRequest::query()->where('approval_state', 'pending')->count(), 'bx-task', 'info'),
            ],
            'Digital Library Manager' => $this->libraryStats($card),
            'Teacher' => $this->teacherStats($card),
            'Student' => $this->studentStats($card),
            'Parent/Guardian' => $this->guardianStats($card),
            default => [],
        };
    }

    private function accountStats(\Closure $card): array
    {
        $row = Account::query()
            ->selectRaw("count(*) as total, sum(account_status = 'active') as active, sum(account_status = 'pending') as pending")
            ->first();

        return [
            $card('Accounts', (int) $row->total, 'bx-user', 'primary'),
            $card('Active accounts', (int) $row->active, 'bx-user-check', 'success'),
            $card('Pending accounts', (int) $row->pending, 'bx-user-x', 'warning'),
            $card('Retention rules', DataRetentionRule::query()->count(), 'bx-archive', 'info'),
        ];
    }

    private function registrarStats(\Closure $card): array
    {
        $start = now()->startOfDay();

        return [
            $card('Students', Student::query()->where('student_status', 'active')->count(), 'bx-group', 'primary'),
            $card('Classes', SchoolClass::query()->count(), 'bx-buildings', 'info'),
            $card('Draft lessons', ScheduledLesson::query()->where('published', 0)->count(), 'bx-calendar', 'warning'),
            $card('Entries today', SchoolEntryEvent::query()->where('occurred_at', '>=', $start)->where('occurred_at', '<', $start->copy()->addDay())->count(), 'bx-door-open', 'secondary'),
        ];
    }

    private function libraryStats(\Closure $card): array
    {
        $row = DigitalResource::query()
            ->selectRaw("sum(status = 'published') as published, sum(status = 'draft') as draft, sum(status = 'verified') as verified, count(*) as total")
            ->first();

        return [
            $card('Published resources', (int) $row->published, 'bx-book-open', 'success'),
            $card('Draft resources', (int) $row->draft, 'bx-edit', 'warning'),
            $card('Verified resources', (int) $row->verified, 'bx-check-shield', 'info'),
            $card('Resources', (int) $row->total, 'bx-library', 'primary'),
        ];
    }

    private function teacherStats(\Closure $card): array
    {
        $teacherId = $this->profile('teacher')->profile_id;
        $assignments = fn () => TeachingAssignment::query()->where('teacher_id', $teacherId)->select('assignment_id');

        return [
            $card('My classes', TeachingAssignment::query()->where('teacher_id', $teacherId)->distinct()->count('class_id'), 'bx-buildings', 'primary'),
            $card('My lessons', ScheduledLesson::query()->whereIn('assignment_id', $assignments())->count(), 'bx-calendar', 'info'),
            $card('Open attendance', AttendanceRecord::query()->where('validation_state', 'draft')->whereIn('scheduled_lesson_id', ScheduledLesson::query()->whereIn('assignment_id', $assignments())->select('lesson_id'))->count(), 'bx-time-five', 'warning'),
        ];
    }

    private function studentStats(\Closure $card): array
    {
        $studentId = $this->profile('student')->profile_id;
        $classIds = Enrollment::query()->where('student_id', $studentId)->where('status', 'active')->pluck('class_id');
        $className = SchoolClass::query()->whereIn('class_id', $classIds)->orderBy('class_name')->pluck('class_name')->join(', ');

        return [
            $card('My class', $className !== '' ? $className : '—', 'bx-buildings', 'primary'),
            $card('Released grades', Grade::query()->where('student_id', $studentId)->whereHas('release', fn ($query) => $query->where('status', 'released'))->count(), 'bx-spreadsheet', 'success'),
            $card('My attendance', AttendanceRecord::query()->where('student_id', $studentId)->where('validation_state', 'finalized')->count(), 'bx-check-circle', 'info'),
        ];
    }

    private function guardianStats(\Closure $card): array
    {
        $studentIds = GuardianLink::query()
            ->where('guardian_profile_id', $this->profile('parent_guardian')->profile_id)
            ->where('active', 1)
            ->pluck('student_profile_id');

        return [
            $card('Children', $studentIds->count(), 'bx-group', 'primary'),
            $card('Unread alerts', count(Inbox::for($this->account())), 'bx-bell', 'warning'),
            $card('Released grades', Grade::query()->whereIn('student_id', $studentIds)->whereHas('release', fn ($query) => $query->where('status', 'released'))->count(), 'bx-spreadsheet', 'success'),
            $card('Absences', AttendanceRecord::query()->whereIn('student_id', $studentIds)->where('validation_state', 'finalized')->where('status', 'absent')->count(), 'bx-user-x', 'info'),
        ];
    }

    private function activityLine(string $title, string $classSubject, bool $published, string $idKey, string $id, string $draftKey, string $linkKey, $resources, $linkedIds, ?string $deadline = null): array
    {
        $available = $resources->except(collect($linkedIds)->all());
        $bind = [$idKey => $id];
        if (! $published) {
            $bind[$draftKey] = $id;
        }
        if ($available->isNotEmpty()) {
            $bind[$linkKey] = $id;
            $bind['available_resources'] = $available->all();
        }
        $cells = [$title, $classSubject];
        if ($deadline !== null) {
            $cells[] = $deadline;
        }
        $cells[] = $published ? 'Published' : 'Draft';

        return $this->line($cells, $bind);
    }

    private function line(array $cells, array $bind = [], array $links = []): array
    {
        $bind = array_filter($bind, fn ($value) => $value !== null && $value !== '');
        $row = ['cells' => array_values($cells), 'bind' => $bind];
        if ($links !== []) {
            $row['links'] = $links;
        }

        return $row;
    }

    private function assessmentType(string $type): string
    {
        return match ($type) {
            'exam' => 'Exam',
            'test' => 'Test',
            'continuous' => 'Continuous assessment',
            default => $type,
        };
    }

    private function table(string $role, string $title, string $lead, array $headers, $rows, ?string $note = null, array $sections = []): View
    {
        return view('pages.show', [
            'role' => $role,
            'title' => $title,
            'lead' => $lead,
            'headers' => $headers,
            'rows' => $rows,
            'note' => $note,
            'sections' => $sections,
            'forms' => Forms::for(request()->route()?->getName()),
        ]);
    }
}
