<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('biometric_adapter_config', function (Blueprint $table) {
            $table->char('adapter_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->string('device_type', 128)->nullable();
            $table->boolean('operational_clearance')->default(false);
        });

        Schema::create('school_entry_event', function (Blueprint $table) {
            $table->char('event_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('student_id', 36);
            $table->dateTime('occurred_at', 6);
            $table->enum('source', ['fingerprint', 'manual']);
            $table->string('matching_outcome', 128);
            $table->char('manual_recorder_id', 36)->nullable();
            $table->index(['student_id', 'occurred_at'], 'school_entry_student_time_idx');
            $table->index('manual_recorder_id', 'school_entry_recorder_idx');
            $table->foreign('student_id', 'school_entry_student_fk')->references('profile_id')->on('student');
            $table->foreign('manual_recorder_id', 'school_entry_recorder_fk')->references('account_id')->on('account');
        });
        $this->check('school_entry_event', 'school_entry_manual_has_recorder', "source <> 'manual' OR manual_recorder_id IS NOT NULL");

        Schema::create('attendance_record', function (Blueprint $table) {
            $table->char('record_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('student_id', 36);
            $table->char('scheduled_lesson_id', 36);
            $table->enum('status', ['present', 'absent', 'late']);
            $table->enum('validation_state', ['draft', 'reviewed', 'validated', 'finalized']);
            $table->dateTime('classroom_arrival', 6)->nullable();
            $table->dateTime('lesson_start_snapshot', 6)->comment('Immutable lesson start used for lateness.');
            $table->char('validated_by_account_id', 36)->nullable();
            $table->dateTime('validated_at', 6)->nullable();
            $table->dateTime('finalized_at', 6)->nullable();
            $table->unique(['student_id', 'scheduled_lesson_id'], 'attendance_one_row');
            $table->index('scheduled_lesson_id', 'attendance_lesson_idx');
            $table->index(['student_id', 'validation_state', 'finalized_at'], 'attendance_finalized_student_idx');
            $table->index('validated_by_account_id', 'attendance_validator_idx');
            $table->foreign('student_id', 'attendance_student_fk')->references('profile_id')->on('student');
            $table->foreign('scheduled_lesson_id', 'attendance_lesson_fk')->references('lesson_id')->on('scheduled_lesson');
            $table->foreign('validated_by_account_id', 'attendance_validator_fk')->references('account_id')->on('account');
        });
        $this->check('attendance_record', 'attendance_late_uses_arrival', "status <> 'late' OR (classroom_arrival IS NOT NULL AND classroom_arrival > lesson_start_snapshot)");
        $this->check('attendance_record', 'attendance_present_is_not_after_start', "status <> 'present' OR classroom_arrival IS NULL OR classroom_arrival <= lesson_start_snapshot");
        $this->check('attendance_record', 'attendance_finalized_is_complete', "validation_state <> 'finalized' OR (validated_by_account_id IS NOT NULL AND validated_at IS NOT NULL AND finalized_at IS NOT NULL)");

        Schema::create('attendance_correction', function (Blueprint $table) {
            $table->char('correction_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('record_id', 36);
            $table->char('actor_account_id', 36);
            $table->enum('previous_status', ['present', 'absent', 'late']);
            $table->enum('revised_status', ['present', 'absent', 'late']);
            $table->string('reason', 500);
            $table->dateTime('changed_at', 6);
            $table->index(['record_id', 'changed_at'], 'attendance_correction_record_idx');
            $table->index('actor_account_id', 'attendance_correction_actor_idx');
            $table->foreign('record_id', 'attendance_correction_record_fk')->references('record_id')->on('attendance_record');
            $table->foreign('actor_account_id', 'attendance_correction_actor_fk')->references('account_id')->on('account');
        });
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach ([
            'attendance_correction', 'attendance_record', 'school_entry_event', 'biometric_adapter_config',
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
