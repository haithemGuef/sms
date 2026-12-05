<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_budget', function (Blueprint $table) {
            $table->char('budget_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->string('period', 64);
            $table->decimal('amount', 14, 2);
        });
        $this->check('school_budget', 'school_budget_amount_nonnegative', 'amount >= 0');

        Schema::create('school_budget_revision', function (Blueprint $table) {
            $table->char('revision_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('budget_id', 36);
            $table->decimal('previous_amount', 14, 2);
            $table->decimal('revised_amount', 14, 2);
            $table->char('revised_by_account_id', 36);
            $table->dateTime('revised_at', 6);
            $table->index(['budget_id', 'revised_at'], 'school_budget_revision_budget_idx');
            $table->index('revised_by_account_id', 'school_budget_revision_actor_idx');
            $table->foreign('budget_id', 'school_budget_revision_budget_fk')->references('budget_id')->on('school_budget');
            $table->foreign('revised_by_account_id', 'school_budget_revision_actor_fk')->references('account_id')->on('account');
        });

        Schema::create('revenue', function (Blueprint $table) {
            $table->char('revenue_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->decimal('amount', 14, 2);
            $table->date('occurred_at');
            $table->string('category', 128)->nullable();
            $table->index('occurred_at', 'revenue_occurred_idx');
        });
        $this->check('revenue', 'revenue_amount_nonnegative', 'amount >= 0');

        Schema::create('expense', function (Blueprint $table) {
            $table->char('expense_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->decimal('amount', 14, 2);
            $table->date('occurred_at');
            $table->string('category', 128)->nullable();
            $table->index('occurred_at', 'expense_occurred_idx');
        });
        $this->check('expense', 'expense_amount_nonnegative', 'amount >= 0');

        Schema::create('student_fee', function (Blueprint $table) {
            $table->char('fee_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->string('name');
            $table->decimal('amount', 14, 2);
            $table->unique('name', 'student_fee_name_key');
        });
        $this->check('student_fee', 'student_fee_amount_positive', 'amount > 0');

        Schema::create('student_payment', function (Blueprint $table) {
            $table->char('payment_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('student_id', 36);
            $table->char('fee_id', 36);
            $table->decimal('amount', 14, 2);
            $table->enum('method', ['cash', 'bank_transfer']);
            $table->string('bank_reference', 128)->nullable();
            $table->date('occurred_at');
            $table->char('recorded_by_account_id', 36);
            $table->index(['student_id', 'occurred_at'], 'student_payment_student_idx');
            $table->index('fee_id', 'student_payment_fee_idx');
            $table->index('recorded_by_account_id', 'student_payment_recorder_idx');
            $table->foreign('student_id', 'student_payment_student_fk')->references('profile_id')->on('student');
            $table->foreign('fee_id', 'student_payment_fee_fk')->references('fee_id')->on('student_fee');
            $table->foreign('recorded_by_account_id', 'student_payment_recorder_fk')->references('account_id')->on('account');
        });
        $this->check('student_payment', 'student_payment_amount_positive', 'amount > 0');
        $this->check('student_payment', 'student_payment_bank_reference', "method <> 'bank_transfer' OR bank_reference IS NOT NULL");

        Schema::create('financial_correction_request', function (Blueprint $table) {
            $table->char('request_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('revenue_id', 36)->nullable();
            $table->char('expense_id', 36)->nullable();
            $table->char('student_payment_id', 36)->nullable();
            $table->decimal('old_value', 14, 2)->comment('Immutable original amount.');
            $table->decimal('proposed_value', 14, 2);
            $table->string('reason', 500);
            $table->char('requested_by_account_id', 36);
            $table->dateTime('requested_at', 6);
            $table->char('approved_by_account_id', 36)->nullable();
            $table->dateTime('approved_at', 6)->nullable();
            $table->enum('approval_state', ['pending', 'approved', 'rejected']);
            $table->index(['approval_state', 'requested_at'], 'financial_correction_state_idx');
            $table->index('revenue_id', 'financial_correction_revenue_idx');
            $table->index('expense_id', 'financial_correction_expense_idx');
            $table->index('student_payment_id', 'financial_correction_payment_idx');
            $table->index('requested_by_account_id', 'financial_correction_requester_idx');
            $table->index('approved_by_account_id', 'financial_correction_approver_idx');
            $table->foreign('revenue_id', 'correction_revenue_fk')->references('revenue_id')->on('revenue');
            $table->foreign('expense_id', 'correction_expense_fk')->references('expense_id')->on('expense');
            $table->foreign('student_payment_id', 'correction_payment_fk')->references('payment_id')->on('student_payment');
            $table->foreign('requested_by_account_id', 'correction_requester_fk')->references('account_id')->on('account');
            $table->foreign('approved_by_account_id', 'correction_approver_fk')->references('account_id')->on('account');
        });
        $this->check('financial_correction_request', 'correction_one_target', '(revenue_id IS NOT NULL) + (expense_id IS NOT NULL) + (student_payment_id IS NOT NULL) = 1');
        $this->check('financial_correction_request', 'correction_approval_is_complete', "approval_state <> 'approved' OR (approved_by_account_id IS NOT NULL AND approved_at IS NOT NULL)");

        Schema::create('payroll_record', function (Blueprint $table) {
            $table->char('payroll_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('staff_profile_id', 36);
            $table->string('period', 64);
            $table->decimal('base_salary', 14, 2);
            $table->decimal('bonus_total', 14, 2)->default(0);
            $table->decimal('deduction_total', 14, 2)->default(0);
            $table->decimal('net_pay', 14, 2)->storedAs('base_salary + bonus_total - deduction_total');
            $table->enum('state', ['draft', 'pending_approval', 'approved', 'rejected']);
            $table->index(['staff_profile_id', 'period'], 'payroll_record_staff_idx');
            $table->foreign('staff_profile_id', 'payroll_staff_fk')->references('profile_id')->on('school_staff');
        });
        $this->check('payroll_record', 'payroll_components_nonnegative', 'base_salary >= 0 AND bonus_total >= 0 AND deduction_total >= 0');

        Schema::create('payroll_approval', function (Blueprint $table) {
            $table->char('approval_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('payroll_id', 36);
            $table->char('approved_by_account_id', 36)->nullable();
            $table->dateTime('approved_at', 6)->nullable();
            $table->enum('status', ['draft', 'pending_approval', 'approved', 'rejected']);
            $table->unique('payroll_id', 'payroll_approval_one');
            $table->index('approved_by_account_id', 'payroll_approval_actor_idx');
            $table->foreign('payroll_id', 'payroll_approval_payroll_fk')->references('payroll_id')->on('payroll_record');
            $table->foreign('approved_by_account_id', 'payroll_approval_actor_fk')->references('account_id')->on('account');
        });
        $this->check('payroll_approval', 'payroll_approval_is_complete', "status <> 'approved' OR (approved_by_account_id IS NOT NULL AND approved_at IS NOT NULL)");

        Schema::create('payroll_payment', function (Blueprint $table) {
            $table->char('payment_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('payroll_id', 36);
            $table->char('approval_id', 36);
            $table->decimal('amount', 14, 2);
            $table->dateTime('recorded_at', 6);
            $table->char('recorded_by_account_id', 36);
            $table->index('payroll_id', 'payroll_payment_payroll_idx');
            $table->index('approval_id', 'payroll_payment_approval_idx');
            $table->index('recorded_by_account_id', 'payroll_payment_recorder_idx');
            $table->foreign('payroll_id', 'payroll_payment_payroll_fk')->references('payroll_id')->on('payroll_record');
            $table->foreign('approval_id', 'payroll_payment_approval_fk')->references('approval_id')->on('payroll_approval');
            $table->foreign('recorded_by_account_id', 'payroll_payment_recorder_fk')->references('account_id')->on('account');
        });
        $this->check('payroll_payment', 'payroll_payment_amount_positive', 'amount > 0');

        Schema::create('financial_report', function (Blueprint $table) {
            $table->char('report_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->string('period', 64);
            $table->dateTime('generated_at', 6);
        });
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach ([
            'financial_report', 'payroll_payment', 'payroll_approval', 'payroll_record',
            'financial_correction_request', 'student_payment', 'student_fee', 'expense', 'revenue',
            'school_budget_revision', 'school_budget',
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
