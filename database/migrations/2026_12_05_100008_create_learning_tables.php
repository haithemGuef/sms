<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lesson_content', function (Blueprint $table) {
            $table->char('content_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('teaching_assignment_id', 36);
            $table->string('title');
            $table->boolean('published')->default(false);
            $table->index(['teaching_assignment_id', 'published'], 'lesson_content_assignment_idx');
            $table->foreign('teaching_assignment_id', 'lesson_content_assignment_fk')->references('assignment_id')->on('teaching_assignment');
        });

        Schema::create('lesson_resource', function (Blueprint $table) {
            $table->char('content_id', 36);
            $table->char('resource_id', 36);
            $table->primary(['content_id', 'resource_id']);
            $table->index('resource_id', 'lesson_resource_resource_idx');
            $table->foreign('content_id', 'lesson_resource_content_fk')->references('content_id')->on('lesson_content');
            $table->foreign('resource_id', 'lesson_resource_resource_fk')->references('resource_id')->on('digital_resource');
        });

        Schema::create('assignment', function (Blueprint $table) {
            $table->char('assignment_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('teaching_assignment_id', 36);
            $table->string('title');
            $table->dateTime('deadline', 6);
            $table->boolean('published')->default(false);
            $table->index(['teaching_assignment_id', 'published'], 'assignment_teaching_idx');
            $table->foreign('teaching_assignment_id', 'assignment_teaching_fk')->references('assignment_id')->on('teaching_assignment');
        });

        Schema::create('student_submission', function (Blueprint $table) {
            $table->char('submission_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('assignment_id', 36);
            $table->char('student_id', 36);
            $table->dateTime('submitted_at', 6);
            $table->text('feedback')->nullable();
            $table->index(['assignment_id', 'student_id'], 'student_submission_assignment_idx');
            $table->index('student_id', 'student_submission_student_idx');
            $table->foreign('assignment_id', 'student_submission_assignment_fk')->references('assignment_id')->on('assignment');
            $table->foreign('student_id', 'student_submission_student_fk')->references('profile_id')->on('student');
        });

        Schema::create('quiz', function (Blueprint $table) {
            $table->char('quiz_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('teaching_assignment_id', 36);
            $table->string('title');
            $table->enum('origin', ['manual', 'ai_draft']);
            $table->enum('lifecycle_state', ['draft', 'unreviewed', 'under_review', 'approved', 'rejected', 'published']);
            $table->char('approved_by_account_id', 36)->nullable();
            $table->dateTime('approved_at', 6)->nullable();
            $table->integer('question_count')->default(0);
            $table->index(['teaching_assignment_id', 'lifecycle_state'], 'quiz_assignment_idx');
            $table->index('approved_by_account_id', 'quiz_approver_idx');
            $table->foreign('teaching_assignment_id', 'quiz_assignment_fk')->references('assignment_id')->on('teaching_assignment');
            $table->foreign('approved_by_account_id', 'quiz_approver_fk')->references('account_id')->on('account');
        });
        $this->check('quiz', 'quiz_question_count_nonnegative', 'question_count >= 0');
        $this->check('quiz', 'quiz_published_has_question', "lifecycle_state <> 'published' OR question_count >= 1");
        $this->check('quiz', 'quiz_ai_publication_is_explicit', "lifecycle_state <> 'published' OR origin = 'manual' OR (approved_by_account_id IS NOT NULL AND approved_at IS NOT NULL)");

        Schema::create('quiz_question', function (Blueprint $table) {
            $table->char('question_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('quiz_id', 36);
            $table->integer('question_no');
            $table->text('prompt');
            $table->unique(['quiz_id', 'question_no'], 'quiz_question_order');
            $table->foreign('quiz_id', 'quiz_question_quiz_fk')->references('quiz_id')->on('quiz');
        });

        Schema::create('quiz_option', function (Blueprint $table) {
            $table->char('option_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('question_id', 36);
            $table->string('label', 500);
            $table->boolean('is_correct')->default(false);
            $table->index('question_id', 'quiz_option_question_idx');
            $table->foreign('question_id', 'quiz_option_question_fk')->references('question_id')->on('quiz_question');
        });

        Schema::create('quiz_attempt', function (Blueprint $table) {
            $table->char('attempt_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('quiz_id', 36);
            $table->char('student_id', 36);
            $table->dateTime('submitted_at', 6);
            $table->index(['quiz_id', 'student_id'], 'quiz_attempt_quiz_student_idx');
            $table->index('student_id', 'quiz_attempt_student_idx');
            $table->foreign('quiz_id', 'quiz_attempt_quiz_fk')->references('quiz_id')->on('quiz');
            $table->foreign('student_id', 'quiz_attempt_student_fk')->references('profile_id')->on('student');
        });

        Schema::create('quiz_response', function (Blueprint $table) {
            $table->char('attempt_id', 36);
            $table->char('question_id', 36);
            $table->char('option_id', 36)->nullable();
            $table->primary(['attempt_id', 'question_id']);
            $table->index('question_id', 'quiz_response_question_idx');
            $table->index('option_id', 'quiz_response_option_idx');
            $table->foreign('attempt_id', 'quiz_response_attempt_fk')->references('attempt_id')->on('quiz_attempt');
            $table->foreign('question_id', 'quiz_response_question_fk')->references('question_id')->on('quiz_question');
            $table->foreign('option_id', 'quiz_response_option_fk')->references('option_id')->on('quiz_option');
        });

        Schema::create('quiz_result', function (Blueprint $table) {
            $table->char('result_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('attempt_id', 36);
            $table->decimal('score', 8, 2);
            $table->boolean('released')->default(false);
            $table->unique('attempt_id', 'quiz_result_one_attempt');
            $table->foreign('attempt_id', 'quiz_result_attempt_fk')->references('attempt_id')->on('quiz_attempt');
        });
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach ([
            'quiz_result', 'quiz_response', 'quiz_attempt', 'quiz_option', 'quiz_question', 'quiz',
            'student_submission', 'assignment', 'lesson_resource', 'lesson_content',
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
