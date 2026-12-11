<?php

namespace App\School;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Save
{
    public static function run(callable $callback): mixed
    {
        try {
            return DB::transaction($callback);
        } catch (QueryException $exception) {
            throw ValidationException::withMessages([
                'form' => self::readable($exception),
            ]);
        }
    }

    public static function readable(QueryException $exception): string
    {
        $detail = (string) ($exception->errorInfo[2] ?? $exception->getMessage());

        $known = [
            'enrollment_one_active' => 'This student already has an active class for that year.',
            'teacher schedule conflict' => 'That lesson overlaps another lesson for the same teacher.',
            'class schedule conflict' => 'That lesson overlaps another lesson for the same class.',
            'only an active teacher' => 'Inactive staff cannot receive a new teaching assignment.',
            'academic year must match' => 'The academic year must match the class year.',
            'fingerprint capture is not cleared' => 'Fingerprint capture is not cleared.',
            'publication requires both checks' => 'Publish stays unavailable until both checks have passed.',
            'a salary payment requires' => 'Salary payment stays blocked until the principal has approved payroll.',
            'attendance identity and lesson start' => 'The saved lesson start on an attendance record cannot change.',
            'the student has no active enrollment' => 'The student has no active enrollment for this work.',
            'a student can attempt a published quiz only' => 'Only a published quiz can be attempted.',
            'an absence alert requires' => 'An absence alert requires a finalized absence.',
            'a lateness alert requires' => 'A lateness alert requires a finalized lateness.',
            'the original financial correction' => 'The original amount cannot be changed.',
            'grade_scale_0_20' => 'Grades must be from 0 to 20.',
            'attendance_late_uses_arrival' => 'Late means classroom arrival strictly after the saved lesson start.',
            'attendance_present_is_not_after_start' => 'Present cannot be recorded after the saved lesson start.',
            'student_payment_bank_reference' => 'A bank transfer needs a bank reference. No payment gateway is used.',
            'quiz_published_has_question' => 'A published quiz needs at least one question.',
            'quiz_ai_publication' => 'An AI quiz can be published only after it is approved.',
            'academic_year_one_current' => 'Only one academic year can be current.',
            'user_role_one_current' => 'That role is already assigned to this account.',
            'guardian_link_one_active' => 'That guardian is already linked to this student.',
            'correction_one_target' => 'A correction must name exactly one original record.',
            'payroll_payment_one' => 'Salary payment is already recorded for this payroll.',
        ];

        foreach ($known as $needle => $message) {
            if (str_contains($detail, $needle)) {
                return $message;
            }
        }

        if (str_contains($detail, 'Duplicate entry')) {
            return 'That record already exists.';
        }

        if (str_contains($detail, 'Check constraint')) {
            return 'Those values were rejected. Check the dates, amounts, and required references.';
        }

        return 'The database rejected that change.';
    }
}
