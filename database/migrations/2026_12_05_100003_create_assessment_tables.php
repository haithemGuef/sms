<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment', function (Blueprint $table) {
            $table->char('assessment_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('teaching_assignment_id', 36);
            $table->enum('assessment_type', ['exam', 'test', 'continuous']);
            $table->string('name');
            $table->index('teaching_assignment_id', 'assessment_assignment_idx');
            $table->foreign('teaching_assignment_id', 'assessment_assignment_fk')->references('assignment_id')->on('teaching_assignment');
        });

        Schema::create('academic_result_release', function (Blueprint $table) {
            $table->char('release_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('verified_by_account_id', 36);
            $table->dateTime('verified_at', 6);
            $table->char('released_by_account_id', 36)->nullable();
            $table->dateTime('released_at', 6)->nullable();
            $table->enum('status', ['draft', 'verified', 'released']);
            $table->index('status', 'academic_result_release_status_idx');
            $table->index('verified_by_account_id', 'academic_result_release_verifier_idx');
            $table->index('released_by_account_id', 'academic_result_release_releaser_idx');
            $table->foreign('verified_by_account_id', 'release_verifier_fk')->references('account_id')->on('account');
            $table->foreign('released_by_account_id', 'release_releaser_fk')->references('account_id')->on('account');
        });
        $this->check('academic_result_release', 'release_time_when_released', "status <> 'released' OR (released_at IS NOT NULL AND released_by_account_id IS NOT NULL)");

        Schema::create('grade', function (Blueprint $table) {
            $table->char('grade_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('student_id', 36);
            $table->char('assessment_id', 36);
            $table->decimal('value', 4, 2);
            $table->char('recorded_by_account_id', 36);
            $table->char('release_id', 36)->nullable();
            $table->unique(['student_id', 'assessment_id'], 'grade_one_per_assessment');
            $table->index('assessment_id', 'grade_assessment_idx');
            $table->index('release_id', 'grade_release_idx');
            $table->index('recorded_by_account_id', 'grade_recorder_idx');
            $table->foreign('student_id', 'grade_student_fk')->references('profile_id')->on('student');
            $table->foreign('assessment_id', 'grade_assessment_fk')->references('assessment_id')->on('assessment');
            $table->foreign('recorded_by_account_id', 'grade_recorder_fk')->references('account_id')->on('account');
            $table->foreign('release_id', 'grade_release_fk')->references('release_id')->on('academic_result_release');
        });
        $this->check('grade', 'grade_scale_0_20', 'value >= 0 AND value <= 20');
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach (['grade', 'academic_result_release', 'assessment'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();
    }

    private function check(string $table, string $name, string $expression): void
    {
        DB::statement("alter table `{$table}` add constraint `{$name}` check ({$expression})");
    }
};
