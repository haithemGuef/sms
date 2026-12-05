<?php

namespace App\School;

use App\Models\AcademicResultRelease;
use App\Models\Account;
use App\Models\Assessment;
use App\Models\Assignment;
use App\Models\DataRetentionRule;
use App\Models\DigitalResource;
use App\Models\Enrollment;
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
            'admin.structure' => self::structure(),
            'admin.enrollment' => self::enrollment(),
            'admin.timetable' => self::timetable(),
            'admin.entry' => self::entry(),
            'admin.results' => self::results(),
            'finance.payroll' => self::finance(),
            'reports' => self::reports(),
            'teacher.grades' => self::teacherGrades(),
            'teacher.attendance' => self::teacherAttendance(),
            'teacher.learning' => self::teacherLearning(),
            'teacher.quizzes' => self::teacherQuizCreate(),
            'student.learning' => self::studentLearning(),
            'library.resources' => self::library(),
            'teacher.library', 'student.library' => self::librarySearch(),
            default => [],
        };
    }

    private static function accounts(): array
    {
        $roles = Role::query()->orderBy('role_name')->pluck('role_name', 'role_id');
        $accounts = Account::query()->with('person')->orderBy('login_name')->get()
            ->mapWithKeys(fn (Account $account) => [$account->account_id => $account->person->preferred_name.' · '.$account->login_name]);

        return [
            self::form('Search', route('super.accounts'), 'Search', [
                self::field('q', 'Name or email', 'text', false),
            ], 'get'),
            self::form('Create account', route('super.accounts.store'), 'Create account', [
                self::field('preferred_name', 'Name'),
                self::field('login_name', 'Email', 'email'),
                self::field('password', 'Password', 'password'),
                self::select('account_status', 'Status', ['pending' => 'Pending', 'active' => 'Active', 'disabled' => 'Disabled']),
                self::select('role_id', 'Role', $roles, false),
            ]),
            self::bound(self::form('Activate or deactivate', route('super.accounts.status'), 'Save status', [
                self::select('account_id', 'Account', $accounts),
                self::select('account_status', 'Status', ['pending' => 'Pending', 'active' => 'Active', 'disabled' => 'Disabled']),
            ]), 'account_id', 'Status'),
            self::bound(self::form('Assign role', route('super.accounts.assign'), 'Assign role', [
                self::select('account_id', 'Account', $accounts),
                self::select('role_id', 'Role', $roles),
            ]), 'account_id', 'Assign role'),
            self::bound(self::form('Remove role', route('super.accounts.remove'), 'Remove role', [
                self::select('account_id', 'Account', $accounts),
                self::select('role_id', 'Role', $roles),
            ]), 'account_id', 'Remove role'),
        ];
    }

    private static function retention(): array
    {
        $rules = DataRetentionRule::query()->orderBy('category')->pluck('category', 'rule_id');

        return [
            self::bound(self::form('Retention rule', route('retention.store'), 'Save rule', [
                self::select('rule_id', 'Category', $rules),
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
        $corrections = \App\Models\FinancialCorrectionRequest::query()->where('approval_state', 'pending')->orderBy('requested_at')->get()
            ->mapWithKeys(fn ($row) => [$row->request_id => $row->reason]);
        $payroll = PayrollRecord::query()->where('state', 'pending_approval')->get()
            ->mapWithKeys(fn (PayrollRecord $row) => [$row->payroll_id => $row->period]);

        return [
            self::bound(self::form('Transaction correction', route('principal.corrections'), 'Save decision', [
                self::select('request_id', 'Request', $corrections),
                self::select('decision', 'Decision', ['approved' => 'Approve', 'rejected' => 'Reject']),
            ]), 'request_id', 'Decide'),
            self::bound(self::form('Prepared payroll', route('principal.payroll'), 'Save decision', [
                self::select('payroll_id', 'Payroll', $payroll),
                self::select('decision', 'Decision', ['approved' => 'Approve', 'rejected' => 'Reject']),
            ]), 'payroll_id', 'Decide'),
        ];
    }

    private static function announcements(): array
    {
        return [
            self::form('Announcement', route('announcements.store'), 'Save announcement', [
                self::field('title', 'Title'),
                self::select('audience', 'Audience', self::audiences()),
                self::field('body', 'Body', 'textarea'),
                self::field('publish', 'Publish now', 'checkbox', false),
            ]),
        ];
    }

    private static function students(): array
    {
        $guardians = ParentGuardian::query()->with('profile.person')->get()
            ->mapWithKeys(fn ($row) => [$row->profile_id => $row->profile->person->preferred_name]);
        $students = self::studentsList();
        $links = GuardianLink::query()->with(['guardian.profile.person', 'student.profile.person'])->where('active', 1)->get()
            ->mapWithKeys(fn (GuardianLink $row) => [$row->link_id => $row->guardian->profile->person->preferred_name.' → '.$row->student->profile->person->preferred_name]);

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
                self::select('link_id', 'Active link', $links),
            ]), 'link_id', 'Revoke'),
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

    private static function structure(): array
    {
        $years = AcademicYear::query()->orderBy('label')->pluck('label', 'year_id');
        $teachers = Teacher::query()->with('staff.profile.person')->where('teaching_status', 'active')->get()
            ->mapWithKeys(fn (Teacher $row) => [$row->profile_id => $row->staff->profile->person->preferred_name]);
        $subjects = Subject::query()->orderBy('name')->pluck('name', 'subject_id');
        $classes = self::classes();

        return [
            self::form('Academic year', route('admin.years.store'), 'Save year', [
                self::field('label', 'Label'),
                self::select('status', 'Status', ['planned' => 'Planned', 'current' => 'Current', 'historical' => 'Historical']),
            ]),
            self::form('Class', route('admin.classes.store'), 'Save class', [
                self::select('academic_year_id', 'Year', $years),
                self::select('education_level', 'Level', ['primary' => 'Primary', 'middle' => 'Middle', 'secondary' => 'Secondary']),
                self::field('class_name', 'Class name'),
            ]),
            self::form('Subject', route('admin.subjects.store'), 'Save subject', [
                self::field('name', 'Name'),
            ]),
            self::form('Assign teacher', route('admin.assignments.store'), 'Assign teacher', [
                self::select('teacher_id', 'Teacher', $teachers),
                self::select('subject_id', 'Subject', $subjects),
                self::select('class_id', 'Class', $classes),
            ]),
        ];
    }

    private static function enrollment(): array
    {
        $active = Enrollment::query()->with(['student.profile.person', 'schoolClass'])->where('status', 'active')->get()
            ->mapWithKeys(fn (Enrollment $row) => [$row->enrollment_id => $row->student->profile->person->preferred_name.' · '.$row->schoolClass->class_name]);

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
                self::select('enrollment_id', 'Current enrollment', $active),
                self::select('class_id', 'New class', self::classes()),
                self::field('effective_date', 'Effective date', 'date'),
            ]), 'enrollment_id', 'Transfer'),
        ];
    }

    private static function timetable(): array
    {
        $assignments = TeachingAssignment::query()->with(['teacher.staff.profile.person', 'subject', 'schoolClass'])->get()
            ->mapWithKeys(fn (TeachingAssignment $row) => [$row->assignment_id => $row->schoolClass->class_name.' · '.$row->subject->name.' · '.$row->teacher->staff->profile->person->preferred_name]);
        $lessons = ScheduledLesson::query()->with('assignment.subject')->orderBy('starts_at')->get()
            ->mapWithKeys(fn (ScheduledLesson $row) => [$row->lesson_id => $row->starts_at.' · '.$row->assignment->subject->name.($row->published ? '' : ' · draft')]);

        return [
            self::form('Add lesson', route('admin.timetable.store'), 'Save draft', [
                self::select('assignment_id', 'Class, subject, and teacher', $assignments),
                self::field('starts_at', 'Start', 'datetime-local'),
                self::field('ends_at', 'End', 'datetime-local'),
            ]),
            self::bound(self::form('Edit lesson time', route('admin.timetable.update'), 'Save time', [
                self::select('lesson_id', 'Lesson', $lessons),
                self::field('starts_at', 'Start', 'datetime-local'),
                self::field('ends_at', 'End', 'datetime-local'),
            ]), 'lesson_id', 'Edit'),
            self::bound(self::form('Publish lesson', route('admin.timetable.publish'), 'Publish', [
                self::select('lesson_id', 'Draft or lesson', $lessons),
            ]), 'lesson_id', 'Publish'),
        ];
    }

    private static function entry(): array
    {
        $fingerprint = config('sms.fingerprint_authorized')
            && \App\Models\BiometricAdapterConfig::query()->where('operational_clearance', 1)->exists();

        return [
            self::form('School entry', route('admin.entry.store'), 'Save entry', [
                self::select('student_id', 'Student', self::studentsList()),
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
        $assessments = Assessment::query()->orderBy('name')->pluck('name', 'assessment_id');
        $releases = AcademicResultRelease::query()->where('status', 'verified')->pluck('release_id', 'release_id');

        return [
            self::bound(self::form('Verify results', route('admin.results.verify'), 'Verify', [
                self::select('assessment_id', 'Assessment', $assessments),
            ]), 'assessment_id', 'Verify'),
            self::bound(self::form('Release results', route('admin.results.release'), 'Release', [
                self::select('release_id', 'Verified release', $releases),
            ]), 'release_id', 'Release'),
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
            self::form('Generate report', route('reports'), 'Generate', [
                self::select('type', 'Type', [
                    'academic' => 'Academic',
                    'attendance' => 'Attendance',
                    'finance' => 'Finance',
                    'enrollment' => 'Enrollment',
                    'staff' => 'Staff',
                ]),
                self::select('class_id', 'Scope', collect(['' => 'Whole school'])->union(self::classes()), false),
                self::field('from', 'From', 'date'),
                self::field('to', 'To', 'date'),
            ], 'get'),
        ];
    }

    private static function teacherGrades(): array
    {
        $ids = self::assignmentIds();
        $assignments = TeachingAssignment::query()->with(['subject', 'schoolClass'])->whereIn('assignment_id', $ids)->get()
            ->mapWithKeys(fn (TeachingAssignment $row) => [$row->assignment_id => $row->schoolClass->class_name.' · '.$row->subject->name]);
        $assessments = Assessment::query()->whereIn('teaching_assignment_id', $ids)->pluck('name', 'assessment_id');
        $classIds = TeachingAssignment::query()->whereIn('assignment_id', $ids)->pluck('class_id');
        $students = Student::query()->with('profile.person')
            ->whereIn('profile_id', Enrollment::query()->where('status', 'active')->whereIn('class_id', $classIds)->pluck('student_id'))
            ->get()->mapWithKeys(fn (Student $row) => [$row->profile_id => $row->student_number.' · '.$row->profile->person->preferred_name]);

        return [
            self::form('New assessment', route('teacher.assessments.store'), 'Save assessment', [
                self::select('teaching_assignment_id', 'Class and subject', $assignments),
                self::select('assessment_type', 'Type', ['exam' => 'Exam', 'test' => 'Test', 'continuous' => 'Continuous assessment']),
                self::field('name', 'Name'),
            ]),
            self::bound(self::form('Save grade', route('teacher.grades.store'), 'Save draft', [
                self::select('assessment_id', 'Assessment', $assessments),
                self::select('student_id', 'Student', $students),
                self::field('value', 'Grade / 20', 'number'),
            ]), 'student_id', 'Edit grade'),
        ];
    }

    private static function teacherAttendance(): array
    {
        $ids = self::assignmentIds();
        $lessons = ScheduledLesson::query()->with('assignment.subject', 'assignment.schoolClass')->whereIn('assignment_id', $ids)->orderBy('starts_at')->get()
            ->mapWithKeys(fn (ScheduledLesson $row) => [$row->lesson_id => substr((string) $row->starts_at, 0, 16).' · '.$row->assignment->subject->name.' · '.$row->assignment->schoolClass->class_name]);
        $classIds = TeachingAssignment::query()->whereIn('assignment_id', $ids)->pluck('class_id');
        $students = Student::query()->with('profile.person')
            ->whereIn('profile_id', Enrollment::query()->where('status', 'active')->whereIn('class_id', $classIds)->pluck('student_id'))
            ->get()->mapWithKeys(fn (Student $row) => [$row->profile_id => $row->profile->person->preferred_name]);

        $statuses = ['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late'];

        return [
            self::form('Record lesson attendance', route('teacher.attendance.store'), 'Save draft', [
                self::select('scheduled_lesson_id', 'Lesson', $lessons),
                self::select('student_id', 'Student', $students),
                self::select('status', 'Status', $statuses),
                self::field('classroom_arrival', 'Classroom arrival', 'datetime-local', false),
            ]),
            self::bound(self::form('Edit draft', route('teacher.attendance.store'), 'Save draft', [
                self::field('summary', 'Record', 'summary', false),
                self::field('scheduled_lesson_id', 'Lesson', 'hidden'),
                self::field('student_id', 'Student', 'hidden'),
                self::select('status', 'Status', $statuses),
                self::field('classroom_arrival', 'Classroom arrival', 'datetime-local', false),
            ]), 'draft_id', 'Edit draft'),
            self::bound(self::form('Validate and finalize', route('teacher.attendance.validate'), 'Validate', [
                self::field('summary', 'Record', 'summary', false),
                self::field('record_id', 'Record', 'hidden'),
            ], 'post', false, 'Validation makes this the official lesson attendance.'), 'draft_id', 'Validate'),
            self::bound(self::form('Correction', route('teacher.attendance.correct'), 'Save correction', [
                self::field('summary', 'Record', 'summary', false),
                self::field('record_id', 'Record', 'hidden'),
                self::select('revised_status', 'Revised status', $statuses),
                self::field('reason', 'Reason'),
            ], 'post', false, 'The official status stays unchanged until this correction is validated.'), 'finalized_id', 'Correct'),
            self::bound(self::form('Validate the correction', route('teacher.attendance.apply'), 'Validate again', [
                self::field('summary', 'Record', 'summary', false),
                self::field('record_id', 'Record', 'hidden'),
                self::field('classroom_arrival', 'Classroom arrival', 'datetime-local', false),
            ], 'post', false, 'Present cannot be after the saved lesson start. Late must be strictly after it.'), 'pending_id', 'Apply correction'),
        ];
    }

    private static function teacherLearning(): array
    {
        $ids = self::assignmentIds();
        $assignments = TeachingAssignment::query()->with(['subject', 'schoolClass'])->whereIn('assignment_id', $ids)->get()
            ->mapWithKeys(fn (TeachingAssignment $row) => [$row->assignment_id => $row->schoolClass->class_name.' · '.$row->subject->name]);
        $lessons = LessonContent::query()->whereIn('teaching_assignment_id', $ids)->pluck('title', 'content_id');
        $resources = DigitalResource::query()->where('status', 'published')->pluck('title', 'resource_id');
        $submissions = StudentSubmission::query()->with(['student.profile.person', 'assignment'])
            ->whereHas('assignment', fn ($query) => $query->whereIn('teaching_assignment_id', $ids))
            ->get()->mapWithKeys(fn (StudentSubmission $row) => [$row->submission_id => $row->student->profile->person->preferred_name.' · '.$row->assignment->title]);

        return [
            self::form('Lesson', route('teacher.lessons.store'), 'Save lesson', [
                self::select('teaching_assignment_id', 'Class and subject', $assignments),
                self::field('title', 'Title'),
                self::field('published', 'Publish to the class', 'checkbox', false),
            ]),
            self::bound(self::form('Link a library resource', route('teacher.lessons.link'), 'Link', [
                self::select('content_id', 'Lesson', $lessons),
                self::select('resource_id', 'Published resource', $resources),
            ]), 'content_id', 'Link'),
            self::form('Assignment', route('teacher.assignments.store'), 'Save assignment', [
                self::select('teaching_assignment_id', 'Class and subject', $assignments),
                self::field('title', 'Title'),
                self::field('deadline', 'Deadline', 'datetime-local'),
                self::field('published', 'Publish to the class', 'checkbox', false),
            ]),
            self::bound(self::form('Release feedback', route('teacher.feedback'), 'Release feedback', [
                self::select('submission_id', 'Submission', $submissions),
                self::field('feedback', 'Feedback', 'textarea'),
            ]), 'submission_id', 'Feedback'),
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
        $assignments = Assignment::query()->where('published', 1)
            ->whereHas('teachingAssignment', fn ($query) => $query->whereIn('class_id', $classIds))
            ->pluck('title', 'assignment_id');

        return [
            self::bound(self::form('Submit homework', route('student.submissions.store'), 'Submit', [
                self::select('assignment_id', 'Published assignment', $assignments),
            ]), 'assignment_id', 'Submit'),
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

    private static function audiences(): array
    {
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

        return $groups;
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

    private static function field(string $name, string $label, string $type = 'text', bool $required = true): array
    {
        return compact('name', 'label', 'type', 'required');
    }

    private static function select(string $name, string $label, $options, bool $required = true): array
    {
        return ['name' => $name, 'label' => $label, 'type' => 'select', 'required' => $required, 'options' => $options];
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
