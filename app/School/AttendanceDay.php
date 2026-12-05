<?php

namespace App\School;

use App\Models\AttendanceRecord;
use App\Models\Enrollment;
use App\Models\ScheduledLesson;

class AttendanceDay
{
    /**
     * @return array{lessons: int, finalized: int, partial: bool}
     */
    public static function summary(string $studentId, string $date): array
    {
        $classIds = Enrollment::query()
            ->where('student_id', $studentId)
            ->where('start_date', '<=', $date)
            ->where(function ($query) use ($date) {
                $query->whereNull('end_date')->orWhere('end_date', '>=', $date);
            })
            ->pluck('class_id');

        $lessons = ScheduledLesson::query()
            ->where('published', 1)
            ->whereDate('starts_at', $date)
            ->whereHas('assignment', fn ($query) => $query->whereIn('class_id', $classIds))
            ->count();

        $finalized = AttendanceRecord::query()
            ->where('student_id', $studentId)
            ->where('validation_state', 'finalized')
            ->whereDate('lesson_start_snapshot', $date)
            ->count();

        return [
            'lessons' => $lessons,
            'finalized' => $finalized,
            'partial' => $lessons > 0 && $finalized < $lessons,
        ];
    }
}
