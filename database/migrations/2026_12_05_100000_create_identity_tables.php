<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('person', function (Blueprint $table) {
            $table->char('person_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->string('preferred_name');
        });

        Schema::create('account', function (Blueprint $table) {
            $table->char('account_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('person_id', 36);
            $table->string('login_name');
            $table->string('credential_reference')->comment('Secret reference only. Never a plaintext password.');
            $table->enum('account_status', ['pending', 'active', 'disabled']);
            $table->unique('person_id', 'account_one_person');
            $table->unique('login_name', 'account_login_name_key');
            $table->foreign('person_id', 'account_person_fk')->references('person_id')->on('person');
        });
        $this->check('account', 'account_login_normalized', "login_name = LOWER(login_name) AND login_name <> ''");

        Schema::create('user_profile', function (Blueprint $table) {
            $table->char('profile_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('person_id', 36);
            $table->char('account_id', 36)->nullable();
            $table->enum('profile_kind', [
                'student',
                'parent_guardian',
                'teacher',
                'principal',
                'administrative_staff',
                'financial_staff',
                'library_manager',
            ]);
            $table->string('profile_status', 32);
            $table->index('person_id', 'user_profile_person_idx');
            $table->index('account_id', 'user_profile_account_idx');
            $table->foreign('person_id', 'user_profile_person_fk')->references('person_id')->on('person');
            $table->foreign('account_id', 'user_profile_account_fk')->references('account_id')->on('account');
        });

        Schema::create('school_staff', function (Blueprint $table) {
            $table->char('profile_id', 36)->primary();
            $table->string('staff_number', 64);
            $table->string('employment_status', 32);
            $table->unique('staff_number', 'school_staff_number_key');
            $table->foreign('profile_id', 'school_staff_profile_fk')->references('profile_id')->on('user_profile');
        });

        Schema::create('student', function (Blueprint $table) {
            $table->char('profile_id', 36)->primary();
            $table->string('student_number', 64);
            $table->string('student_status', 32);
            $table->unique('student_number', 'student_number_key');
            $table->foreign('profile_id', 'student_profile_fk')->references('profile_id')->on('user_profile');
        });
        $this->check('student', 'student_status_known', "student_status IN ('active', 'inactive')");

        Schema::create('parent_guardian', function (Blueprint $table) {
            $table->char('profile_id', 36)->primary();
            $table->foreign('profile_id', 'parent_guardian_profile_fk')->references('profile_id')->on('user_profile');
        });

        Schema::create('teacher', function (Blueprint $table) {
            $table->char('profile_id', 36)->primary();
            $table->string('teaching_status', 32);
            $table->foreign('profile_id', 'teacher_staff_fk')->references('profile_id')->on('school_staff');
        });
        $this->check('teacher', 'teaching_status_known', "teaching_status IN ('active', 'inactive')");

        Schema::create('principal', function (Blueprint $table) {
            $table->char('profile_id', 36)->primary();
            $table->foreign('profile_id', 'principal_staff_fk')->references('profile_id')->on('school_staff');
        });

        Schema::create('administrative_staff', function (Blueprint $table) {
            $table->char('profile_id', 36)->primary();
            $table->foreign('profile_id', 'administrative_staff_fk')->references('profile_id')->on('school_staff');
        });

        Schema::create('financial_staff', function (Blueprint $table) {
            $table->char('profile_id', 36)->primary();
            $table->foreign('profile_id', 'financial_staff_fk')->references('profile_id')->on('school_staff');
        });

        Schema::create('library_manager', function (Blueprint $table) {
            $table->char('profile_id', 36)->primary();
            $table->foreign('profile_id', 'library_manager_fk')->references('profile_id')->on('school_staff');
        });

        Schema::create('role', function (Blueprint $table) {
            $table->char('role_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->string('role_name', 128);
            $table->unique('role_name', 'role_name_key');
        });

        Schema::create('permission', function (Blueprint $table) {
            $table->char('permission_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->string('action_code', 128);
            $table->unique('action_code', 'permission_action_key');
        });

        Schema::create('role_permission', function (Blueprint $table) {
            $table->char('role_id', 36);
            $table->char('permission_id', 36);
            $table->primary(['role_id', 'permission_id']);
            $table->index('permission_id', 'role_permission_permission_idx');
            $table->foreign('role_id', 'role_permission_role_fk')->references('role_id')->on('role');
            $table->foreign('permission_id', 'role_permission_permission_fk')->references('permission_id')->on('permission');
        });

        Schema::create('user_role', function (Blueprint $table) {
            $table->char('user_role_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('account_id', 36);
            $table->char('role_id', 36);
            $table->dateTime('assigned_at', 6);
            $table->dateTime('revoked_at', 6)->nullable();
            $table->string('current_assignment_key', 72)->nullable()->storedAs(
                'CASE WHEN revoked_at IS NULL THEN CONCAT(account_id, role_id) ELSE NULL END'
            );
            $table->unique('current_assignment_key', 'user_role_one_current');
            $table->index('account_id', 'user_role_account_idx');
            $table->index('role_id', 'user_role_role_idx');
            $table->foreign('account_id', 'user_role_account_fk')->references('account_id')->on('account');
            $table->foreign('role_id', 'user_role_role_fk')->references('role_id')->on('role');
        });

        Schema::create('audit_event', function (Blueprint $table) {
            $table->char('event_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->dateTime('occurred_at', 6);
            $table->char('actor_account_id', 36)->nullable();
            $table->string('action_code', 128);
            $table->string('target_type', 64)->nullable();
            $table->char('target_id', 36)->nullable();
            $table->string('outcome', 32);
            $table->index(['actor_account_id', 'occurred_at'], 'audit_event_actor_idx');
            $table->index(['target_type', 'target_id'], 'audit_event_target_idx');
            $table->foreign('actor_account_id', 'audit_event_actor_fk')->references('account_id')->on('account');
        });
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach ([
            'audit_event', 'user_role', 'role_permission', 'permission', 'role',
            'library_manager', 'financial_staff', 'administrative_staff', 'principal', 'teacher',
            'parent_guardian', 'student', 'school_staff', 'user_profile', 'account', 'person',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();
    }

    private function check(string $table, string $name, string $expression): void
    {
        DB::statement("alter table `{$table}` add constraint `{$name}` check ({$expression})");
    }
};
