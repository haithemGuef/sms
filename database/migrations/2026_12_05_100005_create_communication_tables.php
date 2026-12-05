<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcement', function (Blueprint $table) {
            $table->char('announcement_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->string('title');
            $table->string('audience');
            $table->text('body');
            $table->boolean('published')->default(false);
            $table->char('publisher_account_id', 36)->nullable();
            $table->dateTime('published_at', 6)->nullable();
            $table->index(['published', 'published_at'], 'announcement_published_idx');
            $table->index('publisher_account_id', 'announcement_publisher_idx');
            $table->foreign('publisher_account_id', 'announcement_publisher_fk')->references('account_id')->on('account');
        });
        $this->check('announcement', 'announcement_publisher_when_published', 'published = 0 OR (publisher_account_id IS NOT NULL AND published_at IS NOT NULL)');

        Schema::create('notification', function (Blueprint $table) {
            $table->char('notification_id', 36)->default(DB::raw('(UUID())'))->primary();
            $table->char('account_id', 36);
            $table->enum('notification_type', ['absence', 'lateness', 'general']);
            $table->char('attendance_record_id', 36)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('read_at', 6)->nullable();
            $table->boolean('superseded')->default(false);
            $table->string('current_alert_key', 96)->nullable()->storedAs(
                "CASE WHEN superseded = 0 AND attendance_record_id IS NOT NULL THEN CONCAT(attendance_record_id, account_id, notification_type) ELSE NULL END"
            );
            $table->unique('current_alert_key', 'notification_one_current_alert');
            $table->index(['account_id', 'superseded', 'created_at'], 'notification_inbox_idx');
            $table->index('attendance_record_id', 'notification_attendance_idx');
            $table->foreign('account_id', 'notification_account_fk')->references('account_id')->on('account');
            $table->foreign('attendance_record_id', 'notification_attendance_fk')->references('record_id')->on('attendance_record');
        });
        $this->check('notification', 'notification_attendance_link', "notification_type = 'general' OR attendance_record_id IS NOT NULL");
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('notification');
        Schema::dropIfExists('announcement');
        Schema::enableForeignKeyConstraints();
    }

    private function check(string $table, string $name, string $expression): void
    {
        DB::statement("alter table `{$table}` add constraint `{$name}` check ({$expression})");
    }
};
