<?php

namespace App\School;

use App\Models\Assessment;
use App\Models\Assignment;
use App\Models\AttendanceRecord;
use App\Models\DigitalResource;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\GuardianLink;
use App\Models\LessonContent;
use App\Models\ParentGuardian;
use App\Models\PayrollRecord;
use App\Models\ResourceCategory;
use App\Models\Role;
use App\Models\ScheduledLesson;
use App\Models\SchoolClass;
use App\Models\SchoolStaff;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentPayment;
use App\Models\StudentSubmission;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\AcademicYear;
use Illuminate\Support\Facades\DB;

class Forms
{
    public static function for(?string $route): array
    {
        return match ($route) {
            'super.accounts' => self::accounts(),
            'retention' => self::retention(),
            'principal.approvals' => self::approvals(),
            'principal.announcements', 'admin.announcements' => self::announcements(),
            'admin.students' => self::students(),
            'admin.staff' => self::staff(),
            'admin.structure.years' => self::structureYears(),
            'admin.structure.classes' => self::structureClasses(),
            'admin.structure.subjects' => self::structureSubjects(),
            'admin.structure.assignments' => self::structureAssignments(),
            'admin.enrollment' => self::enrollment(),
            'admin.timetable' => self::timetable(),
            'guardian.notifications' => self::notices(),
            'admin.entry' => self::entry(),
            'admin.results' => self::results(),
            'finance.payroll' => self::finance(),
            'reports' => self::reports(),
            'teacher.grades' => self::teacherGrades(),
            'teacher.grades.show' => self::teacherAssessment(request()->route('assessment')),
            'teacher.attendance' => self::teacherAttendance(),
            'teacher.attendance.show' => self::teacherLessonAttendance(request()->route('lesson')),
            'teacher.learning' => self::teacherLearning(),
            'teacher.learning.show' => self::teacherAssignment(request()->route('assignment')),
            'teacher.quizzes' => self::teacherQuizCreate(),
            'student.learning.activities' => self::studentLearning(),
            'library.resources' => self::library(),
            'teacher.library', 'student.library' => self::librarySearch(),
            default => [],
        };
    }

    private static function accounts(): array
    {
        $roles = Role::query()->orderBy('role_name')->pluck('role_name', 'role_id');

        $search = [self::field('q', 'Name or email', 'text', false)];
        if (request()->filled('role')) {
            $search[] = self::field('role', 'Role', 'hidden', false, request('role'));
        }

        return [
            self::form('Search', route('super.accounts'), 'Search', $search, 'get'),
            self::form('Create account', route('super.accounts.store'), 'Create account', [
                self::field('preferred_name', 'Name'),
                self::field('login_name', 'Email', 'email'),
                self::field('password', 'Password', 'password'),
                self::select('account_status', 'Status', ['pending' => 'Pending', 'active' => 'Active', 'disabled' => 'Disabled']),
                self::select('role_id', 'Role', $roles, false),
            ]),
            self::bound(self::form('Activate or deactivate', route('super.accounts.status'), 'Save status', [
                self::field('account_id', 'Account', 'hidden'),
                self::select('account_status', 'Status', ['pending' => 'Pending', 'active' => 'Active', 'disabled' => 'Disabled']),
            ]), 'account_id', 'Status'),
            self::bound(self::form('Assign role', route('super.accounts.assign'), 'Assign role', [
                self::field('account_id', 'Account', 'hidden'),
                self::select('role_id', 'Role', $roles, true, 'assignable_roles'),
            ]), 'account_id', 'Assign role'),
            self::bound(self::form('Remove role', route('super.accounts.remove'), 'Remove role', [
                self::field('account_id', 'Account', 'hidden'),
                self::select('role_id', 'Role', $roles, true, 'removable_roles'),
            ]), 'account_id', 'Remove role'),
        ];
    }

    private static function retention(): array
    {
        return [
            self::bound(self::form('Retention rule', route('retention.store'), 'Save rule', [
                self::field('rule_id', 'Category', 'hidden'),
                self::field('retention_period', 'Period', 'text', false),
                self::field('policy_reference', 'Policy reference', 'text', false),
                self::field('effective_from', 'Effective date', 'date', false),
                self::select('expiry_action', 'Archive or delete', ['' => '—', 'archive' => 'Archive', 'delete' => 'Delete'], false),
                self::select('status', 'Status', ['draft' => 'Draft', 'active' => 'Active']),
                self::field('legal_hold', 'Legal hold', 'checkbox', false),
            ]), 'rule_id', 'Edit'),
        ];
    }

    private static function approvals(): array
    {
        return [
            self::bound(self::form('Transaction correction', route('principal.corrections'), 'Save decision', [
                self::field('request_id', 'Request', 'hidden'),
                self::field('summary', 'Request', 'static', false),
                self::select('decision', 'Decision', ['approved' => 'Approve', 'rejected' => 'Reject']),
            ]), 'request_id', 'Decide'),
            self::bound(self::form('Prepared payroll', route('principal.payroll'), 'Save decision', [
                self::field('payroll_id', 'Payroll', 'hidden'),
                self::field('summary', 'Payroll', 'static', false),
                self::select('decision', 'Decision', ['approved' => 'Approve', 'rejected' => 'Reject']),
            ]), 'payroll_id', 'Decide'),
        ];
    }

    private static function announcements(): array
    {
        $forms = [
            self::form('Announcement', route('announcements.store'), 'Save announcement', [
                self::field('title', 'Title'),
                self::select('audience', 'Audience', self::audiences()),
                self::field('body', 'Body', 'textarea'),
                self::field('publish', 'Publish now', 'checkbox', false),
            ]),
        ];
        if (\App\Models\Announcement::query()->where('published', 0)->exists()) {
            $forms[] = self::bound(self::form('Publish announcement', route('announcements.publish'), 'Publish', [
                self::field('announcement_id', 'Announcement', 'hidden'),
                self::field('title', 'Title', 'static', false),
            ], 'post', false, 'Publishing sends this announcement to the people in its audience.'), 'announcement_id', 'Publish');
        }

        return $forms;
    }

    private static function students(): array
    {
        $guardians = ParentGuardian::query()->with('profile.person')->get()
            ->mapWithKeys(fn ($row) => [$row->profile_id => $row->profile->person->preferred_name]);
        $students = self::studentsList();

        return [
            self::form('Search', route('admin.students'), 'Search', [self::field('q', 'Name or student ID', 'text', false)], 'get'),
            self::form('Register student', route('admin.students.store'), 'Register', [
                self::field('preferred_name', 'Name'),
                self::field('student_number', 'Student ID'),
                self::field('login_name', 'Email', 'email'),
                self::field('password', 'Password', 'password'),
                self::select('student_status', 'Status', ['active' => 'Active', 'inactive' => 'Inactive']),
            ]),
            self::form('Link guardian', route('admin.guardians.link'), 'Link guardian', [
                self::select('guardian_profile_id', 'Guardian', $guardians),
                self::select('student_profile_id', 'Student', $students),
                self::field('verification_evidence_ref', 'Identity and relationship evidence'),
            ]),
            self::bound(self::form('Revoke link', route('admin.guardians.revoke'), 'Revoke link', [
                self::field('guardian_profile_id', 'Guardian', 'hidden'),
                self::select('student_profile_ids', 'Students', [], true, 'students', true),
            ]), 'guardian_profile_id', 'Revoke'),
        ];
    }

    private static function staff(): array
    {
        $staff = SchoolStaff::query()->with('profile.person')->orderBy('staff_number')->get()
            ->mapWithKeys(fn (SchoolStaff $row) => [$row->profile_id => $row->staff_number.' · '.$row->profile->person->preferred_name]);

        return [
            self::form('Search', route('admin.staff'), 'Search', [self::field('q', 'Name or staff ID', 'text', false)], 'get'),
            self::form('Register staff', route('admin.staff.store'), 'Register', [
                self::field('preferred_name', 'Name'),
                self::field('staff_number', 'Staff ID'),
                self::field('login_name', 'Email', 'email'),
                self::field('password', 'Password', 'password'),
                self::select('profile_kind', 'Profile', [
                    'teacher' => 'Teacher',
                    'principal' => 'Principal',
                    'administrative_staff' => 'Administrative staff',
                    'financial_staff' => 'Financial staff',
                    'library_manager' => 'Library manager',
                ]),
                self::select('employment_status', 'Employment status', ['active' => 'Active', 'inactive' => 'Inactive']),
                self::field('teaching', 'Teaching staff', 'checkbox', false),
            ]),
            self::bound(self::form('Edit staff', route('admin.staff.update'), 'Save', [
                self::select('profile_id', 'Staff', $staff),
                self::field('preferred_name', 'Name'),
                self::select('employment_status', 'Employment status', ['active' => 'Active', 'inactive' => 'Inactive']),
                self::select('teaching_status', 'Teaching status', ['' => 'Unchanged', 'active' => 'Active', 'inactive' => 'Inactive'], false),
            ]), 'profile_id', 'Edit'),
        ];
    }

    private static function structureYears(): array
    {
        $statuses = ['planned' => 'Planned', 'current' => 'Current', 'historical' => 'Historical'];

        return [
            self::form('Academic year', route('admin.years.store'), 'Save year', [
                self::field('label', 'Label'),
                self::select('status', 'Status', $statuses),
            ]),
            self::bound(self::form('Edit academic year', route('admin.years.update'), 'Save year', [
                self::field('year_id', 'Year', 'hidden'),
                self::field('label', 'Label'),
                self::select('status', 'Status', $statuses, true, 'statuses'),
            ], 'post', false, 'A year label is unique. A historical year stays historical.'), 'year_id', 'Edit'),
            self::bound(self::form('Remove academic year', route('admin.years.remove'), 'Remove year', [
                self::field('year_id', 'Year', 'hidden'),
                self::field('label', 'Year', 'static', false),
            ], 'post', false, 'A year that still has classes, enrollments, or teaching assignments cannot be removed.'), 'year_id', 'Remove'),
        ];
    }

    private static function structureClasses(): array
    {
        $years = AcademicYear::query()->orderBy('label')->pluck('label', 'year_id');
        $levels = [
            '1AM' => '1AM',
            '2AM' => '2AM',
            '3AM' => '3AM',
            '4AM' => '4AM',
            'primary' => 'Primary',
            'middle' => 'Middle',
            'secondary' => 'Secondary',
        ];

        return [
            self::form('Class', route('admin.classes.store'), 'Save class', [
                self::select('academic_year_id', 'Year', $years),
                self::select('education_level', 'Level', $levels),
                self::field('class_name', 'Class name'),
            ]),
            self::bound(self::form('Edit class', route('admin.classes.update'), 'Save class', [
                self::field('class_id', 'Class', 'hidden'),
                self::field('class_name', 'Class name'),
                self::select('education_level', 'Level', $levels),
                self::select('academic_year_id', 'Year', [], true, 'years'),
            ], 'post', false, 'A class name is unique inside its year. A historical class cannot move to the current year, and a class with students or teachers keeps its year.'), 'class_id', 'Edit'),
            self::bound(self::form('Remove class', route('admin.classes.remove'), 'Remove class', [
                self::field('class_id', 'Class', 'hidden'),
                self::field('class_name', 'Class', 'static', false),
            ], 'post', false, 'A class that still has enrollments or teaching assignments cannot be removed.'), 'class_id', 'Remove'),
        ];
    }

    private static function structureSubjects(): array
    {
        return [
            self::form('Subject', route('admin.subjects.store'), 'Save subject', [
                self::field('name', 'Name'),
            ]),
            self::bound(self::form('Edit subject', route('admin.subjects.update'), 'Save subject', [
                self::field('subject_id', 'Subject', 'hidden'),
                self::field('name', 'Name'),
            ], 'post', false, 'A subject name is unique.'), 'subject_id', 'Edit'),
            self::bound(self::form('Remove subject', route('admin.subjects.remove'), 'Remove subject', [
                self::field('subject_id', 'Subject', 'hidden'),
                self::field('name', 'Subject', 'static', false),
            ], 'post', false, 'A subject that is used by a coefficient, a weight rule, or a teaching assignment cannot be removed.'), 'subject_id', 'Remove'),
        ];
    }

    private static function structureAssignments(): array
    {
        $teachers = Teacher::query()->with('staff.profile.person')->where('teaching_status', 'active')->get()
            ->filter(fn (Teacher $row) => $row->staff->employment_status === 'active')
            ->mapWithKeys(fn (Teacher $row) => [$row->profile_id => $row->staff->profile->person->preferred_name]);
        $subjects = Subject::query()->orderBy('name')->pluck('name', 'subject_id');
        $classes = SchoolClass::query()->with('year')->orderBy('class_name')->get()
            ->filter(fn (SchoolClass $row) => $row->year->status !== 'historical')
            ->mapWithKeys(fn (SchoolClass $row) => [$row->class_id => $row->class_name.' · '.$row->year->label]);

        return [
            self::form('Assign teacher', route('admin.assignments.store'), 'Assign teacher', [
                self::select('teacher_id', 'Teacher', $teachers),
                self::select('subject_id', 'Subject', $subjects),
                self::select('class_id', 'Class', $classes),
            ]),
            self::bound(self::form('Edit teaching assignment', route('admin.assignments.update'), 'Save assignment', [
                self::field('assignment_id', 'Assignment', 'hidden'),
                self::select('teacher_id', 'Teacher', [], true, 'teachers'),
                self::select('subject_id', 'Subject', [], true, 'subjects'),
                self::select('class_id', 'Class', [], true, 'classes'),
            ], 'post', false, 'One teacher per subject in a class. A historical class stays out of an open year. Lessons, grades, or work keep the subject and class.'), 'assignment_id', 'Edit'),
            self::bound(self::form('Remove teaching assignment', route('admin.assignments.remove'), 'Remove assignment', [
                self::field('assignment_id', 'Assignment', 'hidden'),
                self::field('summary', 'Assignment', 'static', false),
            ], 'post', false, 'An assignment that already has lessons, grades, or work cannot be removed.'), 'assignment_id', 'Remove'),
        ];
    }

    private static function enrollment(): array
    {
        return [
            self::form('Class roster on a date', route('admin.enrollment'), 'Show roster', [
                self::select('class_id', 'Class', self::classes()),
                self::field('on', 'Date', 'date'),
            ], 'get'),
            self::form('New enrollment', route('admin.enrollment.store'), 'Enroll', [
                self::select('student_id', 'Student', self::studentsList()),
                self::select('class_id', 'Class', self::classes()),
                self::field('start_date', 'Start', 'date'),
            ]),
            self::bound(self::form('Transfer', route('admin.enrollment.transfer'), 'Transfer', [
                self::field('enrollment_id', 'Enrollment', 'hidden'),
                self::field('student', 'Student', 'static', false),
                self::field('current_class', 'Current class', 'static', false),
                self::select('class_id', 'New class', [], true, 'classes'),
                self::field('effective_date', 'Effective date', 'date'),
            ], 'post', false, 'The student comes from this row. The current class is not offered.'), 'enrollment_id', 'Transfer'),
        ];
    }

    private static function timetable(): array
    {
        $assignments = TeachingAssignment::query()->with(['teacher.staff.profile.person', 'subject', 'schoolClass'])->get()
            ->mapWithKeys(fn (TeachingAssignment $row) => [$row->assignment_id => $row->schoolClass->class_name.' · '.$row->subject->name.' · '.$row->teacher->staff->profile->person->preferred_name]);

        $forms = [
            self::form('Add lesson', route('admin.timetable.store'), 'Save draft', [
                self::select('assignment_id', 'Class, subject, and teacher', $assignments),
                self::field('starts_at', 'Start', 'datetime-local'),
                self::field('ends_at', 'End', 'datetime-local'),
            ]),
            self::bound(self::form('Edit lesson time', route('admin.timetable.update'), 'Save time', [
                self::field('lesson_id', 'Lesson', 'hidden'),
                self::field('summary', 'Lesson', 'static', false),
                self::field('starts_at', 'Start', 'datetime-local'),
                self::field('ends_at', 'End', 'datetime-local'),
            ]), 'lesson_id', 'Edit'),
        ];
        if (ScheduledLesson::query()->where('published', 0)->exists()) {
            $forms[] = self::bound(self::form('Publish lesson', route('admin.timetable.publish'), 'Publish', [
                self::field('lesson_id', 'Lesson', 'hidden'),
                self::field('summary', 'Lesson', 'static', false),
            ], 'post', false, 'Publishing shows this lesson to students and guardians. A published lesson is not published again.'), 'draft_lesson_id', 'Publish');
        }

        return $forms;
    }

    private static function entry(): array
    {
        $fingerprint = config('sms.fingerprint_authorized')
            && \App\Models\BiometricAdapterConfig::query()->where('operational_clearance', 1)->exists();

        $student = self::select('student_id', 'Student', self::studentsList());
        $student['search'] = true;

        return [
            self::form('School entry', route('admin.entry.store'), 'Save entry', [
                $student,
                self::field('occurred_at', 'Time', 'datetime-local'),
                self::select('source', 'Source', $fingerprint ? ['manual' => 'Manual', 'fingerprint' => 'Fingerprint'] : ['manual' => 'Manual']),
                self::select('matching_outcome', 'Outcome', [
                    'manual' => 'Manual identification',
                    'matched' => 'Identified',
                    'unmatched' => 'Not identified',
                ]),
            ]),
        ];
    }

    private static function results(): array
    {
        $forms = [];
        if (\App\Models\Grade::query()->whereNull('release_id')->exists()) {
            $forms[] = self::bound(self::form('Verify results', route('admin.results.verify'), 'Verify', [
                self::field('assessment_id', 'Assessment', 'hidden'),
                self::field('summary', 'Assessment', 'static', false),
            ], 'post', false, 'This verifies every unverified grade on this assessment.'), 'assessment_id', 'Verify');
        }
        if (\App\Models\AcademicResultRelease::query()->where('status', 'verified')->exists()) {
            $forms[] = self::bound(self::form('Release results', route('admin.results.release'), 'Release', [
                self::field('release_id', 'Release', 'hidden'),
                self::field('summary', 'Assessment', 'static', false),
            ], 'post', false, 'Students and linked guardians can see these results after release.'), 'release_id', 'Release');
        }

        return $forms;
    }

    private static function notices(): array
    {
        $unread = \App\Models\Notification::query()
            ->where('account_id', Auditor::account()->account_id)
            ->where('superseded', 0)
            ->whereNull('read_at')
            ->exists();
        if (! $unread) {
            return [];
        }

        return [
            self::form('Read all', route('notifications.read-all'), 'Read all', [], 'post', false, 'Marks every unread notification as read.'),
            self::bound(self::form('Read notification', route('notifications.read'), 'Read', [
                self::field('kind', 'Kind', 'hidden'),
                self::field('id', 'Notification', 'hidden'),
                self::field('summary', 'Notification', 'static', false),
            ]), 'notification_id', 'Read'),
        ];
    }

    private static function finance(): array
    {
        $approved = PayrollRecord::query()->with('approval')->get()
            ->filter(fn (PayrollRecord $row) => $row->approval?->status === 'approved')
            ->mapWithKeys(fn (PayrollRecord $row) => [$row->payroll_id => $row->period]);
        $blocked = $approved->isEmpty();

        return [
            self::form('Budget', route('finance.budget'), 'Record budget', [
                self::field('period', 'Period'),
                self::field('amount', 'Amount', 'number'),
            ]),
            self::form('Revenue', route('finance.revenue'), 'Record revenue', [
                self::field('amount', 'Amount', 'number'),
                self::field('occurred_at', 'Date', 'date'),
                self::field('category', 'Category', 'text', false),
            ]),
            self::form('Expense', route('finance.expense'), 'Record expense', [
                self::field('amount', 'Amount', 'number'),
                self::field('occurred_at', 'Date', 'date'),
                self::field('category', 'Category', 'text', false),
            ]),
            self::form('Configure a fee', route('finance.fees'), 'Save fee', [
                self::field('name', 'Name'),
                self::field('amount', 'Amount', 'number'),
            ]),
            self::form('Student payment', route('finance.payments'), 'Record payment', [
                self::select('student_id', 'Student', self::studentsList()),
                self::select('fee_id', 'Configured fee', StudentFee::query()->pluck('name', 'fee_id')),
                self::field('amount', 'Amount', 'number'),
                self::select('method', 'Method', ['cash' => 'Cash', 'bank_transfer' => 'Bank transfer']),
                self::field('bank_reference', 'Bank reference', 'text', false),
                self::field('occurred_at', 'Date', 'date'),
            ]),
            self::bound(self::form('Request a correction', route('finance.corrections'), 'Request correction', [
                self::select('student_payment_id', 'Payment', StudentPayment::query()->with('student.profile.person')->get()->mapWithKeys(fn (StudentPayment $row) => [$row->payment_id => $row->student->profile->person->preferred_name.' · '.$row->amount])),
                self::field('proposed_value', 'Proposed amount', 'number'),
                self::field('reason', 'Reason'),
            ]), 'student_payment_id', 'Correct'),
            self::form('Prepare payroll', route('finance.payroll.store'), 'Prepare payroll', [
                self::select('staff_profile_id', 'Staff', SchoolStaff::query()->with('profile.person')->get()->mapWithKeys(fn (SchoolStaff $row) => [$row->profile_id => $row->profile->person->preferred_name])),
                self::field('period', 'Period'),
                self::field('base_salary', 'Base salary', 'number'),
                self::field('bonus_total', 'Allowances', 'number'),
                self::field('deduction_total', 'Deductions', 'number'),
            ]),
            self::bound(self::form('Salary payment', route('finance.salary'), 'Record salary payment', [
                self::select('payroll_id', 'Approved payroll', $approved),
                self::field('amount', 'Amount', 'number'),
            ], 'post', $blocked, 'Salary payment stays blocked until the principal approves payroll.'), 'payroll_id', 'Pay'),
        ];
    }

    private static function reports(): array
    {
        return [
            self::form('Choose a report', route('reports'), 'Show report', [
                self::select('type', 'Report', \App\Http\Controllers\ReportController::allowedReportTypes(), false),
                self::select('class_id', 'Class', collect(['' => 'Whole school'])->union(self::classes()), false),
                self::field('from', 'From', 'date', false),
                self::field('to', 'To', 'date', false),
            ], 'get'),
        ];
    }

    private static function teacherGrades(): array
    {
        $ids = self::assignmentIds();
        $assignments = TeachingAssignment::query()->with(['subject', 'schoolClass'])->whereIn('assignment_id', $ids)->get()
            ->mapWithKeys(fn (TeachingAssignment $row) => [$row->assignment_id => $row->schoolClass->class_name.' · '.$row->subject->name]);

        return [
            self::form('New assessment', route('teacher.assessments.store'), 'Save assessment', [
                self::select('teaching_assignment_id', 'Class and subject', $assignments),
                self::select('assessment_type', 'Type', ['exam' => 'Exam', 'test' => 'Test', 'continuous' => 'Continuous assessment']),
                self::field('name', 'Name'),
            ]),
        ];
    }

    private static function teacherAssessment(Assessment $assessment): array
    {
        $assessment->loadMissing('assignment');
        $classId = $assessment->assignment->class_id;
        $students = Student::query()->with('profile.person')
            ->whereIn('profile_id', Enrollment::query()->where('class_id', $classId)->where('status', 'active')->select('student_id'))
            ->whereNotExists(function ($query) use ($assessment) {
                $query->selectRaw('1')
                    ->from('grade')
                    ->whereColumn('grade.student_id', 'student.profile_id')
                    ->where('grade.assessment_id', $assessment->assessment_id);
            })
            ->get()
            ->mapWithKeys(fn (Student $row) => [$row->profile_id => $row->student_number.' · '.$row->profile->person->preferred_name]);

        $forms = [];
        if ($students->isNotEmpty()) {
            $forms[] = self::form('Add student', route('teacher.grades.store'), 'Save draft', [
                self::field('assessment_id', 'Assessment', 'hidden', true, $assessment->assessment_id),
                self::select('student_id', 'Student', $students),
                self::field('value', 'Grade / 20', 'number'),
            ]);
        }
        if (Grade::query()->where('assessment_id', $assessment->assessment_id)->exists()) {
            $forms[] = self::bound(self::form('Edit grade', route('teacher.grades.store'), 'Save draft', [
                self::field('assessment_id', 'Assessment', 'hidden'),
                self::field('student_id', 'Student', 'hidden'),
                self::field('student', 'Student', 'static', false),
                self::field('value', 'Grade / 20', 'number'),
            ], 'post', false, 'The student comes from this row.'), 'grade_id', 'Edit grade');
        }

        return $forms;
    }

    private static function teacherAttendance(): array
    {
        return [];
    }

    private static function teacherLessonAttendance(ScheduledLesson $lesson): array
    {
        $statuses = ['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late'];
        $open = AttendanceRecord::query()
            ->where('scheduled_lesson_id', $lesson->lesson_id)
            ->where('validation_state', '!=', 'finalized')
            ->exists();
        $forms = [];
        if ($open) {
            $forms[] = self::form('Validate and publish', route('teacher.attendance.validate'), 'Validate and publish', [
                self::field('scheduled_lesson_id', 'Lesson', 'hidden', true, $lesson->lesson_id),
            ], 'post', false, 'This publishes every attendance row for this lesson. They cannot be edited after that.');
            $forms[] = self::bound(self::form('Edit draft', route('teacher.attendance.store'), 'Save draft', [
                self::field('record_id', 'Record', 'hidden'),
                self::field('student', 'Student', 'static', false),
                self::select('status', 'Status', $statuses),
                self::field('classroom_arrival', 'Classroom arrival', 'datetime-local', false),
            ], 'post', false, 'The student comes from this row.'), 'draft_id', 'Edit draft');
        }
        $finalized = AttendanceRecord::query()
            ->where('scheduled_lesson_id', $lesson->lesson_id)
            ->where('validation_state', 'finalized')
            ->exists();
        if ($finalized) {
            $forms[] = self::bound(self::form('Request a correction', route('teacher.attendance.correct'), 'Request correction', [
                self::field('record_id', 'Record', 'hidden'),
                self::field('student', 'Student', 'static', false),
                self::field('current_status', 'Status', 'static', false),
                self::select('status', 'Proposed status', $statuses),
                self::field('classroom_arrival', 'Classroom arrival', 'datetime-local', false),
                self::field('reason', 'Reason'),
            ], 'post', false, 'The published attendance stays unchanged until this correction is finalized.'), 'finalized_id', 'Request correction');
            $pending = AttendanceRecord::query()
                ->where('scheduled_lesson_id', $lesson->lesson_id)
                ->where('validation_state', 'finalized')
                ->whereExists(function ($query) {
                    $query->selectRaw('1')
                        ->from('attendance_correction')
                        ->whereColumn('attendance_correction.record_id', 'attendance_record.record_id')
                        ->whereColumn('attendance_correction.changed_at', '>', 'attendance_record.finalized_at');
                })
                ->exists();
            if ($pending) {
                $forms[] = self::bound(self::form('Finalize correction', route('teacher.attendance.apply'), 'Finalize correction', [
                    self::field('record_id', 'Record', 'hidden'),
                    self::field('student', 'Student', 'static', false),
                    self::field('proposed', 'Proposed status', 'static', false),
                ], 'post', false, 'Finalizing applies the proposed status and updates guardian alerts.'), 'pending_id', 'Finalize correction');
            }
        }

        return $forms;
    }

    private static function teacherLearning(): array
    {
        $ids = self::assignmentIds();
        $classes = TeachingAssignment::query()->with(['subject', 'schoolClass'])->whereIn('assignment_id', $ids)->get()
            ->mapWithKeys(fn (TeachingAssignment $row) => [$row->assignment_id => $row->schoolClass->class_name.' · '.$row->subject->name]);
        $resources = DigitalResource::query()->where('status', 'published')->orderBy('title')->pluck('title', 'resource_id');
        $forms = [
            self::form('Add lesson', route('teacher.lessons.store'), 'Save lesson', [
                self::select('teaching_assignment_id', 'Class and subject', $classes),
                self::field('title', 'Title'),
                self::select('resource_id', 'Resource', $resources, false),
            ]),
            self::form('Add assignment', route('teacher.assignments.store'), 'Save assignment', [
                self::select('teaching_assignment_id', 'Class and subject', $classes),
                self::field('title', 'Title'),
                self::field('deadline', 'Deadline', 'datetime-local'),
                self::select('resource_id', 'Resource', $resources, false),
            ]),
        ];
        if (LessonContent::query()->whereIn('teaching_assignment_id', $ids)->where('published', 0)->exists()) {
            $forms[] = self::bound(self::form('Publish lesson', route('teacher.lessons.publish'), 'Publish', [
                self::field('content_id', 'Lesson', 'hidden'),
            ], 'post', false, 'Students can open a published lesson.'), 'draft_content_id', 'Publish');
        }
        if (self::activityCanLink('lesson_content', 'lesson_resource', 'content_id', $ids)) {
            $forms[] = self::bound(self::form('Link a library resource', route('teacher.lessons.link'), 'Link', [
                self::field('content_id', 'Lesson', 'hidden'),
                self::select('resource_id', 'Resource', [], true, 'available_resources'),
            ]), 'link_content_id', 'Link');
        }
        if (Assignment::query()->whereIn('teaching_assignment_id', $ids)->where('published', 0)->exists()) {
            $forms[] = self::bound(self::form('Publish assignment', route('teacher.assignments.publish'), 'Publish', [
                self::field('assignment_id', 'Assignment', 'hidden'),
            ], 'post', false, 'Students can open a published assignment and submit homework.'), 'draft_assignment_id', 'Publish');
        }
        if (self::activityCanLink('assignment', 'assignment_resource', 'assignment_id', $ids)) {
            $forms[] = self::bound(self::form('Link an assignment resource', route('teacher.assignments.link'), 'Link', [
                self::field('assignment_id', 'Assignment', 'hidden'),
                self::select('resource_id', 'Resource', [], true, 'available_resources'),
            ]), 'link_assignment_id', 'Link');
        }

        return $forms;
    }

    private static function activityCanLink(string $activity, string $pivot, string $key, $ids): bool
    {
        return DB::table($activity)
            ->whereIn($activity.'.teaching_assignment_id', $ids)
            ->whereExists(function ($query) use ($activity, $pivot, $key) {
                $query->selectRaw('1')
                    ->from('digital_resource')
                    ->where('digital_resource.status', 'published')
                    ->whereNotExists(function ($linked) use ($activity, $pivot, $key) {
                        $linked->selectRaw('1')
                            ->from($pivot)
                            ->whereColumn($pivot.'.resource_id', 'digital_resource.resource_id')
                            ->whereColumn($pivot.'.'.$key, $activity.'.'.$key);
                    });
            })
            ->exists();
    }

    private static function teacherAssignment(Assignment $assignment): array
    {
        if (! StudentSubmission::query()->where('assignment_id', $assignment->assignment_id)->exists()) {
            return [];
        }

        return [
            self::bound(self::form('Release feedback', route('teacher.feedback'), 'Release feedback', [
                self::field('submission_id', 'Submission', 'hidden'),
                self::field('student', 'Student', 'static', false),
                self::field('feedback', 'Feedback', 'textarea'),
            ], 'post', false, 'The student comes from this row.'), 'submission_id', 'Feedback'),
        ];
    }

    private static function teacherQuizCreate(): array
    {
        $ids = self::assignmentIds();
        $assignments = TeachingAssignment::query()->with(['subject', 'schoolClass'])->whereIn('assignment_id', $ids)->get()
            ->mapWithKeys(fn (TeachingAssignment $row) => [$row->assignment_id => $row->schoolClass->class_name.' · '.$row->subject->name]);

        return [
            self::form('Create quiz', route('teacher.quizzes.store'), 'Create', [
                self::select('teaching_assignment_id', 'Class and subject', $assignments),
                self::field('title', 'Title'),
                self::select('origin', 'Origin', ['manual' => 'Manual', 'ai_draft' => 'AI draft']),
            ]),
        ];
    }

    public static function quiz(string $quizId): array
    {
        $questions = \App\Models\QuizQuestion::query()->where('quiz_id', $quizId)->orderBy('question_no')->pluck('prompt', 'question_id');
        $results = \App\Models\QuizResult::query()
            ->whereIn('attempt_id', \App\Models\QuizAttempt::query()->where('quiz_id', $quizId)->pluck('attempt_id'))
            ->pluck('result_id', 'result_id');

        return [
            self::form('Add or edit a question', route('teacher.quiz.question', $quizId), 'Save question', [
                self::field('prompt', 'Prompt', 'textarea'),
                self::field('option_a', 'Option A'),
                self::field('option_b', 'Option B'),
                self::select('correct', 'Correct option', ['a' => 'Option A', 'b' => 'Option B']),
            ]),
            self::bound(self::form('Edit an existing prompt', route('teacher.quiz.edit', $quizId), 'Update prompt', [
                self::select('question_id', 'Question', $questions),
                self::field('prompt', 'Prompt', 'textarea'),
            ]), 'question_id', 'Edit'),
            self::form('AI review', route('teacher.quiz.decide', $quizId), 'Save review', [
                self::select('decision', 'Decision', ['approved' => 'Approve', 'rejected' => 'Reject']),
            ]),
            self::form('Publish', route('teacher.quiz.publish', $quizId), 'Publish', []),
            self::form('Release a quiz score', route('teacher.quiz.release', $quizId), 'Release score', [
                self::select('result_id', 'Result', $results),
            ]),
        ];
    }

    private static function studentLearning(): array
    {
        $student = Auditor::account()->profiles->firstWhere('profile_kind', 'student');
        if ($student === null) {
            return [];
        }
        $classIds = Enrollment::query()->where('student_id', $student->profile_id)->where('status', 'active')->pluck('class_id');
        $ready = Assignment::query()->where('published', 1)
            ->whereHas('teachingAssignment', fn ($query) => $query->whereIn('class_id', $classIds))
            ->exists();
        if (! $ready) {
            return [];
        }

        return [
            self::bound(self::form('Submit answer', route('student.submissions.store'), 'Submit', [
                self::field('assignment_id', 'Assignment', 'hidden'),
                self::field('summary', 'Assignment', 'static', false),
                self::field('answer', 'Answer file', 'file'),
            ]), 'assignment_id', 'Submit answer'),
        ];
    }

    private static function library(): array
    {
        $resources = DigitalResource::query()->orderBy('title')->pluck('title', 'resource_id');
        $ready = DigitalResource::query()->orderBy('title')->get()->filter(function (DigitalResource $resource) {
            $ministry = DB::table('ministry_resource_check')->where('resource_id', $resource->resource_id)->where('check_status', 'passed')->exists();
            $rights = DB::table('resource_rights_check')->where('resource_id', $resource->resource_id)->where('check_status', 'passed')->exists();

            return $ministry && $rights && $resource->status !== 'published';
        })->pluck('title', 'resource_id');

        return [
            self::form('Search', route('library.resources'), 'Search', [self::field('q', 'Title', 'text', false)], 'get'),
            self::form('Category', route('library.categories'), 'Save category', [self::field('name', 'Name')]),
            self::form('Upload draft', route('library.resources.store'), 'Upload', [
                self::field('title', 'Title'),
                self::field('file', 'File', 'file'),
                self::select('visibility', 'Visibility', self::audiences()),
                self::field('rights_metadata', 'Rights metadata', 'textarea', false),
                self::select('category_id', 'Category', ResourceCategory::query()->pluck('name', 'category_id'), false),
            ]),
            self::bound(self::form('Ministry check', route('library.ministry'), 'Save ministry check', [
                self::select('resource_id', 'Resource', $resources),
                self::field('official_reference', 'Official reference'),
                self::select('check_status', 'Result', ['pending' => 'Pending', 'passed' => 'Passed', 'failed' => 'Failed']),
            ]), 'resource_id', 'Ministry'),
            self::bound(self::form('Distribution-rights check', route('library.rights'), 'Save rights check', [
                self::select('resource_id', 'Resource', $resources),
                self::select('check_status', 'Result', ['pending' => 'Pending', 'passed' => 'Passed', 'failed' => 'Failed']),
            ]), 'resource_id', 'Rights'),
            self::bound(self::form('Publish', route('library.publish'), 'Publish', [
                self::select('resource_id', 'Ready resource', $ready),
            ], 'post', $ready->isEmpty(), 'Publish stays disabled until both checks are marked passed.'), 'resource_id', 'Publish'),
        ];
    }

    private static function librarySearch(): array
    {
        $route = request()->route()?->getName() === 'teacher.library' ? 'teacher.library' : 'student.library';

        return [
            self::form('Search', route($route), 'Search', [self::field('q', 'Title', 'text', false)], 'get'),
        ];
    }

    public static function allowedAudience(string $value): bool
    {
        return array_key_exists($value, self::audiences());
    }

    public static function audienceLabel(string $value): string
    {
        return self::audiences()[$value] ?? $value;
    }

    private static ?array $audiences = null;

    private static function audiences(): array
    {
        if (self::$audiences !== null) {
            return self::$audiences;
        }

        $groups = [
            'school' => 'Whole school',
            'teachers' => 'Teachers',
            'students' => 'Students',
            'guardians' => 'Parents and guardians',
            'staff' => 'Staff',
        ];
        foreach (self::classes() as $id => $label) {
            $groups['class:'.$id] = $label;
        }

        return self::$audiences = $groups;
    }

    private static function studentsList()
    {
        return Student::query()->with('profile.person')->orderBy('student_number')->get()
            ->mapWithKeys(fn (Student $row) => [$row->profile_id => $row->student_number.' · '.$row->profile->person->preferred_name]);
    }

    private static function classes()
    {
        return SchoolClass::query()->with('year')->orderBy('class_name')->get()
            ->mapWithKeys(fn (SchoolClass $row) => [$row->class_id => $row->class_name.' · '.$row->year->label]);
    }

    private static function assignmentIds()
    {
        $teacher = Auditor::account()->profiles->firstWhere('profile_kind', 'teacher');

        return TeachingAssignment::query()->where('teacher_id', $teacher?->profile_id)->pluck('assignment_id');
    }

    private static function field(string $name, string $label, string $type = 'text', bool $required = true, mixed $value = null): array
    {
        return compact('name', 'label', 'type', 'required', 'value');
    }

    private static function select(string $name, string $label, $options, bool $required = true, ?string $choices = null, bool $multiple = false): array
    {
        $field = ['name' => $name, 'label' => $label, 'type' => 'select', 'required' => $required, 'options' => $options, 'multiple' => $multiple];
        if ($choices !== null) {
            $field['choices'] = $choices;
        }

        return $field;
    }

    private static function form(string $title, string $action, string $submit, array $fields, string $method = 'post', bool $disabled = false, ?string $reason = null): array
    {
        return compact('title', 'action', 'submit', 'fields', 'method', 'disabled', 'reason');
    }

    private static function bound(array $form, string $bind, string $label): array
    {
        $form['bind'] = $bind;
        $form['label'] = $label;

        return $form;
    }
}
