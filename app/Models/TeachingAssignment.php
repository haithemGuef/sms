<?php

namespace App\Models;

class TeachingAssignment extends SmsModel
{
    protected $table = 'teaching_assignment';

    protected $primaryKey = 'assignment_id';

    public function teacher()
    {
        return $this->belongsTo(Teacher::class, 'teacher_id', 'profile_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id', 'subject_id');
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'class_id', 'class_id');
    }

    public function lessons()
    {
        return $this->hasMany(ScheduledLesson::class, 'assignment_id', 'assignment_id');
    }
}
