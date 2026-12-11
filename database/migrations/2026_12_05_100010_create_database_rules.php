<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TRIGGER user_profile_person_insert
BEFORE INSERT ON user_profile
FOR EACH ROW
BEGIN
    IF NEW.account_id IS NOT NULL AND NOT EXISTS (
        SELECT 1 FROM account
        WHERE account_id = NEW.account_id AND person_id = NEW.person_id
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'profile person must match the account person';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER user_profile_person_update
BEFORE UPDATE ON user_profile
FOR EACH ROW
BEGIN
    IF NEW.account_id IS NOT NULL AND NOT EXISTS (
        SELECT 1 FROM account
        WHERE account_id = NEW.account_id AND person_id = NEW.person_id
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'profile person must match the account person';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER account_person_profiles
BEFORE UPDATE ON account
FOR EACH ROW
BEGIN
    IF NEW.person_id <> OLD.person_id AND EXISTS (
        SELECT 1 FROM user_profile
        WHERE account_id = NEW.account_id AND person_id <> NEW.person_id
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'account person must match every linked profile';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER student_matches_profile
BEFORE INSERT ON student
FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM user_profile
        WHERE profile_id = NEW.profile_id AND profile_kind = 'student'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'student row requires a student profile';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER guardian_matches_profile
BEFORE INSERT ON parent_guardian
FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM user_profile
        WHERE profile_id = NEW.profile_id AND profile_kind = 'parent_guardian'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'guardian row requires a guardian profile';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER staff_matches_profile
BEFORE INSERT ON school_staff
FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM user_profile
        WHERE profile_id = NEW.profile_id
          AND profile_kind IN (
              'teacher', 'principal', 'administrative_staff', 'financial_staff', 'library_manager'
          )
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'staff row requires a staff profile';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER teacher_matches_profile
BEFORE INSERT ON teacher
FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM user_profile
        WHERE profile_id = NEW.profile_id AND profile_kind = 'teacher'
    ) OR NOT EXISTS (
        SELECT 1 FROM school_staff WHERE profile_id = NEW.profile_id
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'teacher row requires a teacher staff profile';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER principal_matches_profile
BEFORE INSERT ON principal
FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM user_profile
        WHERE profile_id = NEW.profile_id AND profile_kind = 'principal'
    ) OR NOT EXISTS (
        SELECT 1 FROM school_staff WHERE profile_id = NEW.profile_id
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'principal row requires a principal staff profile';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER administrative_staff_matches_profile
BEFORE INSERT ON administrative_staff
FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM user_profile
        WHERE profile_id = NEW.profile_id AND profile_kind = 'administrative_staff'
    ) OR NOT EXISTS (
        SELECT 1 FROM school_staff WHERE profile_id = NEW.profile_id
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'administrative row requires that staff profile';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER financial_staff_matches_profile
BEFORE INSERT ON financial_staff
FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM user_profile
        WHERE profile_id = NEW.profile_id AND profile_kind = 'financial_staff'
    ) OR NOT EXISTS (
        SELECT 1 FROM school_staff WHERE profile_id = NEW.profile_id
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'financial row requires that staff profile';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER library_manager_matches_profile
BEFORE INSERT ON library_manager
FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM user_profile
        WHERE profile_id = NEW.profile_id AND profile_kind = 'library_manager'
    ) OR NOT EXISTS (
        SELECT 1 FROM school_staff WHERE profile_id = NEW.profile_id
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'library row requires that staff profile';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER teaching_assignment_rules_insert
BEFORE INSERT ON teaching_assignment
FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM teacher
        WHERE profile_id = NEW.teacher_id AND teaching_status = 'active'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'only an active teacher can receive a teaching assignment';
    END IF;
    IF NOT EXISTS (
        SELECT 1 FROM school_class
        WHERE class_id = NEW.class_id AND academic_year_id = NEW.academic_year_id
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'academic year must match the class year';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER teaching_assignment_rules_update
BEFORE UPDATE ON teaching_assignment
FOR EACH ROW
BEGIN
    IF NEW.teacher_id <> OLD.teacher_id AND NOT EXISTS (
        SELECT 1 FROM teacher
        WHERE profile_id = NEW.teacher_id AND teaching_status = 'active'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'only an active teacher can receive a teaching assignment';
    END IF;
    IF NOT EXISTS (
        SELECT 1 FROM school_class
        WHERE class_id = NEW.class_id AND academic_year_id = NEW.academic_year_id
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'academic year must match the class year';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER enrollment_class_year_insert
BEFORE INSERT ON enrollment
FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM school_class
        WHERE class_id = NEW.class_id AND academic_year_id = NEW.academic_year_id
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'academic year must match the class year';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER enrollment_class_year_update
BEFORE UPDATE ON enrollment
FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM school_class
        WHERE class_id = NEW.class_id AND academic_year_id = NEW.academic_year_id
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'academic year must match the class year';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER scheduled_lesson_no_conflict_insert
BEFORE INSERT ON scheduled_lesson
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1
        FROM scheduled_lesson AS sl
        JOIN teaching_assignment AS ta ON ta.assignment_id = sl.assignment_id
        JOIN teaching_assignment AS new_ta ON new_ta.assignment_id = NEW.assignment_id
        WHERE sl.lesson_id <> NEW.lesson_id
          AND ta.teacher_id = new_ta.teacher_id
          AND sl.starts_at < NEW.ends_at
          AND NEW.starts_at < sl.ends_at
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'teacher schedule conflict';
    END IF;
    IF EXISTS (
        SELECT 1
        FROM scheduled_lesson AS sl
        JOIN teaching_assignment AS ta ON ta.assignment_id = sl.assignment_id
        JOIN teaching_assignment AS new_ta ON new_ta.assignment_id = NEW.assignment_id
        WHERE sl.lesson_id <> NEW.lesson_id
          AND ta.class_id = new_ta.class_id
          AND sl.starts_at < NEW.ends_at
          AND NEW.starts_at < sl.ends_at
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'class schedule conflict';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER scheduled_lesson_no_conflict_update
BEFORE UPDATE ON scheduled_lesson
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1
        FROM scheduled_lesson AS sl
        JOIN teaching_assignment AS ta ON ta.assignment_id = sl.assignment_id
        JOIN teaching_assignment AS new_ta ON new_ta.assignment_id = NEW.assignment_id
        WHERE sl.lesson_id <> NEW.lesson_id
          AND ta.teacher_id = new_ta.teacher_id
          AND sl.starts_at < NEW.ends_at
          AND NEW.starts_at < sl.ends_at
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'teacher schedule conflict';
    END IF;
    IF EXISTS (
        SELECT 1
        FROM scheduled_lesson AS sl
        JOIN teaching_assignment AS ta ON ta.assignment_id = sl.assignment_id
        JOIN teaching_assignment AS new_ta ON new_ta.assignment_id = NEW.assignment_id
        WHERE sl.lesson_id <> NEW.lesson_id
          AND ta.class_id = new_ta.class_id
          AND sl.starts_at < NEW.ends_at
          AND NEW.starts_at < sl.ends_at
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'class schedule conflict';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER attendance_record_immutable_start
BEFORE UPDATE ON attendance_record
FOR EACH ROW
BEGIN
    IF NEW.student_id <> OLD.student_id
       OR NEW.scheduled_lesson_id <> OLD.scheduled_lesson_id
       OR NEW.lesson_start_snapshot <> OLD.lesson_start_snapshot THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'attendance identity and lesson start snapshot cannot change';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER notification_attendance_insert
BEFORE INSERT ON notification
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

        DB::unprepared(<<<'SQL'
CREATE TRIGGER financial_correction_original_locked
BEFORE UPDATE ON financial_correction_request
FOR EACH ROW
BEGIN
    IF NEW.old_value <> OLD.old_value
       OR NOT (NEW.revenue_id <=> OLD.revenue_id)
       OR NOT (NEW.expense_id <=> OLD.expense_id)
       OR NOT (NEW.student_payment_id <=> OLD.student_payment_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'the original financial correction values cannot change';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER payroll_payment_prior_approval_insert
BEFORE INSERT ON payroll_payment
FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM payroll_approval
        WHERE approval_id = NEW.approval_id
          AND payroll_id = NEW.payroll_id
          AND status = 'approved'
          AND approved_at IS NOT NULL
          AND approved_at < NEW.recorded_at
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'a salary payment requires an earlier principal approval';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER payroll_payment_prior_approval_update
BEFORE UPDATE ON payroll_payment
FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM payroll_approval
        WHERE approval_id = NEW.approval_id
          AND payroll_id = NEW.payroll_id
          AND status = 'approved'
          AND approved_at IS NOT NULL
          AND approved_at < NEW.recorded_at
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'a salary payment requires an earlier principal approval';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER digital_resource_publication_insert
BEFORE INSERT ON digital_resource
FOR EACH ROW
BEGIN
    IF NEW.status = 'published' AND (
        NEW.published_at IS NULL
        OR NOT EXISTS (
            SELECT 1 FROM ministry_resource_check
            WHERE resource_id = NEW.resource_id AND check_status = 'passed'
        )
        OR NOT EXISTS (
            SELECT 1 FROM resource_rights_check
            WHERE resource_id = NEW.resource_id AND check_status = 'passed'
        )
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'publication requires both checks and published_at';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER digital_resource_publication_update
BEFORE UPDATE ON digital_resource
FOR EACH ROW
BEGIN
    IF NEW.status = 'published' AND (
        NEW.published_at IS NULL
        OR NOT EXISTS (
            SELECT 1 FROM ministry_resource_check
            WHERE resource_id = NEW.resource_id AND check_status = 'passed'
        )
        OR NOT EXISTS (
            SELECT 1 FROM resource_rights_check
            WHERE resource_id = NEW.resource_id AND check_status = 'passed'
        )
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'publication requires both checks and published_at';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER school_entry_fingerprint_insert
BEFORE INSERT ON school_entry_event
FOR EACH ROW
BEGIN
    IF NEW.source = 'fingerprint' AND NOT EXISTS (
        SELECT 1 FROM biometric_adapter_config WHERE operational_clearance = 1
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'fingerprint capture is not cleared';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER school_entry_fingerprint_update
BEFORE UPDATE ON school_entry_event
FOR EACH ROW
BEGIN
    IF NEW.source = 'fingerprint' AND NOT EXISTS (
        SELECT 1 FROM biometric_adapter_config WHERE operational_clearance = 1
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'fingerprint capture is not cleared';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER quiz_count_on_insert
BEFORE INSERT ON quiz
FOR EACH ROW
SET NEW.question_count = 0
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER quiz_count_on_update
BEFORE UPDATE ON quiz
FOR EACH ROW
BEGIN
    DECLARE n INT;
    SELECT COUNT(*) INTO n FROM quiz_question WHERE quiz_id = NEW.quiz_id;
    SET NEW.question_count = n;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER quiz_question_after_insert
AFTER INSERT ON quiz_question
FOR EACH ROW
UPDATE quiz SET question_count = -1 WHERE quiz_id = NEW.quiz_id
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER quiz_question_after_delete
AFTER DELETE ON quiz_question
FOR EACH ROW
UPDATE quiz SET question_count = -1 WHERE quiz_id = OLD.quiz_id
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER student_submission_enrolled_insert
BEFORE INSERT ON student_submission
FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM assignment AS a
        JOIN teaching_assignment AS ta ON ta.assignment_id = a.teaching_assignment_id
        JOIN enrollment AS e
          ON e.class_id = ta.class_id
         AND e.academic_year_id = ta.academic_year_id
         AND e.student_id = NEW.student_id
        WHERE a.assignment_id = NEW.assignment_id
          AND e.status = 'active'
          AND e.start_date <= DATE(NEW.submitted_at)
          AND (e.end_date IS NULL OR e.end_date >= DATE(NEW.submitted_at))
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'the student has no active enrollment for this assignment';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER student_submission_enrolled_update
BEFORE UPDATE ON student_submission
FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM assignment AS a
        JOIN teaching_assignment AS ta ON ta.assignment_id = a.teaching_assignment_id
        JOIN enrollment AS e
          ON e.class_id = ta.class_id
         AND e.academic_year_id = ta.academic_year_id
         AND e.student_id = NEW.student_id
        WHERE a.assignment_id = NEW.assignment_id
          AND e.status = 'active'
          AND e.start_date <= DATE(NEW.submitted_at)
          AND (e.end_date IS NULL OR e.end_date >= DATE(NEW.submitted_at))
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'the student has no active enrollment for this assignment';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER quiz_attempt_allowed_insert
BEFORE INSERT ON quiz_attempt
FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM quiz
        WHERE quiz_id = NEW.quiz_id AND lifecycle_state = 'published'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'a student can attempt a published quiz only';
    END IF;
    IF NOT EXISTS (
        SELECT 1
        FROM quiz AS q
        JOIN teaching_assignment AS ta ON ta.assignment_id = q.teaching_assignment_id
        JOIN enrollment AS e
          ON e.class_id = ta.class_id
         AND e.academic_year_id = ta.academic_year_id
         AND e.student_id = NEW.student_id
        WHERE q.quiz_id = NEW.quiz_id
          AND e.status = 'active'
          AND e.start_date <= DATE(NEW.submitted_at)
          AND (e.end_date IS NULL OR e.end_date >= DATE(NEW.submitted_at))
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'the student has no active enrollment for this quiz';
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER quiz_attempt_allowed_update
BEFORE UPDATE ON quiz_attempt
FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM quiz
        WHERE quiz_id = NEW.quiz_id AND lifecycle_state = 'published'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'a student can attempt a published quiz only';
    END IF;
    IF NOT EXISTS (
        SELECT 1
        FROM quiz AS q
        JOIN teaching_assignment AS ta ON ta.assignment_id = q.teaching_assignment_id
        JOIN enrollment AS e
          ON e.class_id = ta.class_id
         AND e.academic_year_id = ta.academic_year_id
         AND e.student_id = NEW.student_id
        WHERE q.quiz_id = NEW.quiz_id
          AND e.status = 'active'
          AND e.start_date <= DATE(NEW.submitted_at)
          AND (e.end_date IS NULL OR e.end_date >= DATE(NEW.submitted_at))
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'the student has no active enrollment for this quiz';
    END IF;
END
SQL);

        DB::unprepared('DROP VIEW IF EXISTS grade_release');
        DB::unprepared(<<<'SQL'
CREATE VIEW grade_release AS
SELECT
    g.grade_id,
    g.student_id,
    g.assessment_id,
    g.value,
    g.recorded_by_account_id,
    g.release_id,
    (r.status = 'released') AS released
FROM grade AS g
LEFT JOIN academic_result_release AS r ON r.release_id = g.release_id
SQL);

        DB::unprepared('DROP VIEW IF EXISTS quiz_question_count');
        DB::unprepared(<<<'SQL'
CREATE VIEW quiz_question_count AS
SELECT q.quiz_id, COUNT(qq.question_id) AS question_count
FROM quiz AS q
LEFT JOIN quiz_question AS qq ON qq.quiz_id = q.quiz_id
GROUP BY q.quiz_id
SQL);

        DB::unprepared('DROP VIEW IF EXISTS profile_missing_role');
        DB::unprepared(<<<'SQL'
CREATE VIEW profile_missing_role AS
SELECT p.profile_id, p.profile_kind
FROM user_profile AS p
LEFT JOIN student AS s ON s.profile_id = p.profile_id
LEFT JOIN parent_guardian AS g ON g.profile_id = p.profile_id
LEFT JOIN teacher AS t ON t.profile_id = p.profile_id
LEFT JOIN principal AS pr ON pr.profile_id = p.profile_id
LEFT JOIN administrative_staff AS a ON a.profile_id = p.profile_id
LEFT JOIN financial_staff AS f ON f.profile_id = p.profile_id
LEFT JOIN library_manager AS l ON l.profile_id = p.profile_id
LEFT JOIN school_staff AS st ON st.profile_id = p.profile_id
WHERE (p.profile_kind = 'student' AND s.profile_id IS NULL)
   OR (p.profile_kind = 'parent_guardian' AND g.profile_id IS NULL)
   OR (p.profile_kind = 'teacher' AND (t.profile_id IS NULL OR st.profile_id IS NULL))
   OR (p.profile_kind = 'principal' AND (pr.profile_id IS NULL OR st.profile_id IS NULL))
   OR (p.profile_kind = 'administrative_staff' AND (a.profile_id IS NULL OR st.profile_id IS NULL))
   OR (p.profile_kind = 'financial_staff' AND (f.profile_id IS NULL OR st.profile_id IS NULL))
   OR (p.profile_kind = 'library_manager' AND (l.profile_id IS NULL OR st.profile_id IS NULL))
SQL);

    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS profile_missing_role');
        DB::statement('DROP VIEW IF EXISTS quiz_question_count');
        DB::statement('DROP VIEW IF EXISTS grade_release');

        $triggers = DB::select('SELECT TRIGGER_NAME AS name FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE()');
        foreach ($triggers as $trigger) {
            DB::unprepared('DROP TRIGGER IF EXISTS `'.$trigger->name.'`');
        }
    }
};
