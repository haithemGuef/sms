<?php

namespace App\Models;

class Grade extends SmsModel
{
    protected $table = 'grade';

    protected $primaryKey = 'grade_id';

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id', 'profile_id');
    }

    public function assessment()
    {
        return $this->belongsTo(Assessment::class, 'assessment_id', 'assessment_id');
    }

    public function release()
    {
        return $this->belongsTo(AcademicResultRelease::class, 'release_id', 'release_id');
    }
}
