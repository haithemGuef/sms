<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_year', function (Blueprint $table) {
            $table->char('year_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->string('label', 64);
            $table->enum('status', ['planned', 'current', 'historical']);
            $table->char('current_year_key', 1)->nullable()->storedAs(
                "CASE WHEN status = 'current' THEN 'Y' ELSE NULL END"
            );
            $table->unique('current_year_key', 'academic_year_one_current');
        });

        Schema::create('school_class', function (Blueprint $table) {
            $table->char('class_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('academic_year_id', 36);
            $table->enum('education_level', ['primary', 'middle', 'secondary', '1AM', '2AM', '3AM', '4AM']);
            $table->string('class_name', 64);
            $table->unique(['academic_year_id', 'class_name'], 'school_class_year_name');
            $table->foreign('academic_year_id', 'school_class_year_fk')->references('year_id')->on('academic_year');
        });

        Schema::create('subject', function (Blueprint $table) {
            $table->char('subject_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->string('name', 128);
            $table->unique('name', 'subject_name_key');
        });

        Schema::create('subject_coefficient', function (Blueprint $table) {
            $table->char('coefficient_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->enum('education_level', ['primary', 'middle', 'secondary', '1AM', '2AM', '3AM', '4AM']);
            $table->char('subject_id', 36);
            $table->decimal('weight', 8, 3);
            $table->date('effective_from');
            $table->index(['subject_id', 'education_level', 'effective_from'], 'subject_coefficient_lookup_idx');
            $table->foreign('subject_id', 'subject_coefficient_subject_fk')->references('subject_id')->on('subject');
        });
        $this->check('subject_coefficient', 'subject_coefficient_weight_positive', 'weight > 0');

        Schema::create('assessment_weight_rule', function (Blueprint $table) {
            $table->char('rule_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->enum('education_level', ['primary', 'middle', 'secondary', '1AM', '2AM', '3AM', '4AM']);
            $table->char('subject_id', 36);
            $table->enum('assessment_type', ['exam', 'test', 'continuous']);
            $table->decimal('weight', 8, 3);
            $table->date('effective_from');
            $table->index(['subject_id', 'education_level', 'assessment_type', 'effective_from'], 'assessment_weight_lookup_idx');
            $table->foreign('subject_id', 'assessment_weight_subject_fk')->references('subject_id')->on('subject');
        });
        $this->check('assessment_weight_rule', 'assessment_weight_positive', 'weight > 0');

        Schema::create('classroom', function (Blueprint $table) {
            $table->char('room_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->string('room_code', 64);
            $table->unique('room_code', 'classroom_code_key');
        });

        Schema::create('enrollment', function (Blueprint $table) {
            $table->char('enrollment_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('student_id', 36);
            $table->char('class_id', 36);
            $table->char('academic_year_id', 36);
            $table->enum('status', ['active', 'transferred', 'withdrawn', 'completed']);
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('active_enrollment_key', 72)->nullable()->storedAs(
                "CASE WHEN status = 'active' THEN CONCAT(student_id, academic_year_id) ELSE NULL END"
            );
            $table->unique('active_enrollment_key', 'enrollment_one_active_class');
            $table->index(['student_id', 'academic_year_id'], 'enrollment_student_idx');
            $table->index(['class_id', 'status'], 'enrollment_class_idx');
            $table->index('academic_year_id', 'enrollment_year_idx');
            $table->foreign('student_id', 'enrollment_student_fk')->references('profile_id')->on('student');
            $table->foreign('class_id', 'enrollment_class_fk')->references('class_id')->on('school_class');
            $table->foreign('academic_year_id', 'enrollment_year_fk')->references('year_id')->on('academic_year');
        });
        $this->check('enrollment', 'enrollment_end_after_start', 'end_date IS NULL OR end_date >= start_date');
        $this->check('enrollment', 'enrollment_closed_has_end', "status = 'active' OR end_date IS NOT NULL");

        Schema::create('teaching_assignment', function (Blueprint $table) {
            $table->char('assignment_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('teacher_id', 36);
            $table->char('subject_id', 36);
            $table->char('class_id', 36);
            $table->char('academic_year_id', 36);
            $table->unique(['teacher_id', 'subject_id', 'class_id', 'academic_year_id'], 'teaching_assignment_natural');
            $table->index('class_id', 'teaching_assignment_class_idx');
            $table->index('subject_id', 'teaching_assignment_subject_idx');
            $table->index('academic_year_id', 'teaching_assignment_year_idx');
            $table->foreign('teacher_id', 'teaching_assignment_teacher_fk')->references('profile_id')->on('teacher');
            $table->foreign('subject_id', 'teaching_assignment_subject_fk')->references('subject_id')->on('subject');
            $table->foreign('class_id', 'teaching_assignment_class_fk')->references('class_id')->on('school_class');
            $table->foreign('academic_year_id', 'teaching_assignment_year_fk')->references('year_id')->on('academic_year');
        });

        Schema::create('scheduled_lesson', function (Blueprint $table) {
            $table->char('lesson_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('assignment_id', 36);
            $table->char('classroom_id', 36)->nullable();
            $table->dateTime('starts_at', 6);
            $table->dateTime('ends_at', 6);
            $table->boolean('published')->default(false)->comment('Drafts stay hidden from students and guardians.');
            $table->integer('revision');
            $table->index(['assignment_id', 'starts_at', 'ends_at'], 'scheduled_lesson_assignment_time_idx');
            $table->index(['published', 'starts_at'], 'scheduled_lesson_published_idx');
            $table->index('classroom_id', 'scheduled_lesson_room_idx');
            $table->foreign('assignment_id', 'scheduled_lesson_assignment_fk')->references('assignment_id')->on('teaching_assignment');
            $table->foreign('classroom_id', 'scheduled_lesson_room_fk')->references('room_id')->on('classroom');
        });
        $this->check('scheduled_lesson', 'scheduled_lesson_time_order', 'ends_at > starts_at');
        $this->check('scheduled_lesson', 'scheduled_lesson_revision_positive', 'revision > 0');
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach ([
            'scheduled_lesson', 'teaching_assignment', 'enrollment', 'classroom',
            'assessment_weight_rule', 'subject_coefficient', 'subject', 'school_class', 'academic_year',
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
