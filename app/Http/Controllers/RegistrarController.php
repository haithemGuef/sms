<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Account;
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
            'link_id' => ['required', 'exists:guardian_link,link_id'],
        ]);

        GuardianLink::query()->findOrFail($data['link_id'])->update([
            'active' => 0,
            'revoked_at' => now(),
        ]);

        return back()->with('status', 'Link revoked. That child is hidden from the guardian immediately.');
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

        Save::run(fn () => AcademicYear::query()->create([
            'year_id' => (string) Str::uuid(),
            'label' => $data['label'],
            'status' => $data['status'],
        ]));

        return back()->with('status', 'Academic year saved.');
    }

    public function storeClass(Request $request)
    {
        $data = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_year,year_id'],
            'education_level' => ['required', 'in:primary,middle,secondary'],
            'class_name' => ['required', 'string', 'max:64'],
        ]);

        Save::run(fn () => SchoolClass::query()->create([
            'class_id' => (string) Str::uuid(),
            'academic_year_id' => $data['academic_year_id'],
            'education_level' => $data['education_level'],
            'class_name' => $data['class_name'],
        ]));

        return back()->with('status', 'Class saved.');
    }

    public function storeSubject(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:128'],
        ]);

        Save::run(fn () => Subject::query()->create([
            'subject_id' => (string) Str::uuid(),
            'name' => $data['name'],
        ]));

        return back()->with('status', 'Subject saved.');
    }

    public function storeAssignment(Request $request)
    {
        $data = $request->validate([
            'teacher_id' => ['required', 'exists:teacher,profile_id'],
            'subject_id' => ['required', 'exists:subject,subject_id'],
            'class_id' => ['required', 'exists:school_class,class_id'],
        ]);

        $teacher = Teacher::query()->with('staff')->findOrFail($data['teacher_id']);
        if ($teacher->teaching_status !== 'active' || $teacher->staff->employment_status !== 'active') {
            throw ValidationException::withMessages(['form' => 'Inactive staff cannot receive a new teaching assignment.']);
        }

        $class = SchoolClass::query()->findOrFail($data['class_id']);

        Save::run(fn () => TeachingAssignment::query()->create([
            'assignment_id' => (string) Str::uuid(),
            'teacher_id' => $teacher->profile_id,
            'subject_id' => $data['subject_id'],
            'class_id' => $class->class_id,
            'academic_year_id' => $class->academic_year_id,
        ]));

        return back()->with('status', 'Teaching assignment saved.');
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
        $class = SchoolClass::query()->findOrFail($data['class_id']);

        if ($current->status !== 'active') {
            throw ValidationException::withMessages(['form' => 'Only an active enrollment can be transferred.']);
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

        Save::run(fn () => SchoolEntryEvent::query()->create([
            'event_id' => (string) Str::uuid(),
            'student_id' => $data['student_id'],
            'occurred_at' => $this->stamp($data['occurred_at']),
            'source' => $data['source'],
            'matching_outcome' => $data['matching_outcome'],
            'manual_recorder_id' => $data['source'] === 'manual' ? Auditor::account()->account_id : null,
        ]));

        return back()->with('status', 'School entry saved as '.ucfirst($data['source']).'. It does not set lesson attendance.');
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

    private function stamp(string $value): string
    {
        $value = str_replace('T', ' ', $value);

        return strlen($value) === 16 ? $value.':00' : $value;
    }
}
