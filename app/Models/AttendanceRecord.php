<?php

namespace App\Models;

class AttendanceRecord extends SmsModel
{
    protected $table = 'attendance_record';

    protected $primaryKey = 'record_id';

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id', 'profile_id');
    }

    public function lesson()
    {
        return $this->belongsTo(ScheduledLesson::class, 'scheduled_lesson_id', 'lesson_id');
    }

    public function corrections()
    {
        return $this->hasMany(AttendanceCorrection::class, 'record_id', 'record_id');
    }
}
