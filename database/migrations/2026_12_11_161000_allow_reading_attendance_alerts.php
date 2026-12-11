<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS notification_attendance_update');
        DB::unprepared(<<<'SQL'
CREATE TRIGGER notification_attendance_update
BEFORE UPDATE ON notification
FOR EACH ROW
BEGIN
    IF NOT (NEW.notification_type <=> OLD.notification_type AND NEW.attendance_record_id <=> OLD.attendance_record_id) THEN
        IF NEW.notification_type = 'absence' AND NOT EXISTS (
            SELECT 1 FROM attendance_record
            WHERE record_id = NEW.attendance_record_id
              AND validation_state = 'finalized'
              AND status = 'absent'
        ) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'an absence alert requires a finalized absence';
        END IF;
        IF NEW.notification_type = 'lateness' AND NOT EXISTS (
            SELECT 1 FROM attendance_record
            WHERE record_id = NEW.attendance_record_id
              AND validation_state = 'finalized'
              AND status = 'late'
        ) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'a lateness alert requires a finalized lateness';
        END IF;
    END IF;
END
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS notification_attendance_update');
        DB::unprepared(<<<'SQL'
CREATE TRIGGER notification_attendance_update
BEFORE UPDATE ON notification
FOR EACH ROW
BEGIN
    IF NEW.notification_type = 'absence' AND NOT EXISTS (
        SELECT 1 FROM attendance_record
        WHERE record_id = NEW.attendance_record_id
          AND validation_state = 'finalized'
          AND status = 'absent'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'an absence alert requires a finalized absence';
    END IF;
    IF NEW.notification_type = 'lateness' AND NOT EXISTS (
        SELECT 1 FROM attendance_record
        WHERE record_id = NEW.attendance_record_id
          AND validation_state = 'finalized'
          AND status = 'late'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'a lateness alert requires a finalized lateness';
    END IF;
END
SQL);
    }
};
