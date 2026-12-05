<?php

namespace App\Models;

class ScheduledLesson extends SmsModel
{
    protected $table = 'scheduled_lesson';

    protected $primaryKey = 'lesson_id';

    public function assignment()
    {
        return $this->belongsTo(TeachingAssignment::class, 'assignment_id', 'assignment_id');
    }

    public function attendance()
    {
        return $this->hasMany(AttendanceRecord::class, 'scheduled_lesson_id', 'lesson_id');
    }
}
