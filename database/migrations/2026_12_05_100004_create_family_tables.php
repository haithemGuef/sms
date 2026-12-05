<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guardian_link', function (Blueprint $table) {
            $table->char('link_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('guardian_profile_id', 36);
            $table->char('student_profile_id', 36);
            $table->string('verification_evidence_ref')->nullable();
            $table->char('verified_by_account_id', 36)->nullable();
            $table->dateTime('verified_at', 6)->nullable();
            $table->boolean('active')->default(false);
            $table->dateTime('revoked_at', 6)->nullable();
            $table->string('active_link_key', 72)->nullable()->storedAs(
                'CASE WHEN active = 1 THEN CONCAT(guardian_profile_id, student_profile_id) ELSE NULL END'
            );
            $table->unique('active_link_key', 'guardian_link_one_active');
            $table->index('student_profile_id', 'guardian_link_student_idx');
            $table->index('guardian_profile_id', 'guardian_link_guardian_idx');
            $table->index('verified_by_account_id', 'guardian_link_verifier_idx');
            $table->foreign('guardian_profile_id', 'guardian_link_guardian_fk')->references('profile_id')->on('parent_guardian');
            $table->foreign('student_profile_id', 'guardian_link_student_fk')->references('profile_id')->on('student');
            $table->foreign('verified_by_account_id', 'guardian_link_verifier_fk')->references('account_id')->on('account');
        });
        $this->check('guardian_link', 'guardian_revoked_is_inactive', 'revoked_at IS NULL OR active = 0');
        $this->check('guardian_link', 'guardian_active_is_verified', 'active = 0 OR (verified_at IS NOT NULL AND revoked_at IS NULL AND verification_evidence_ref IS NOT NULL AND verified_by_account_id IS NOT NULL)');
    }

    public function down(): void
    {
        Schema::dropIfExists('guardian_link');
    }

    private function check(string $table, string $name, string $expression): void
    {
        DB::statement("alter table `{$table}` add constraint `{$name}` check ({$expression})");
    }
};
