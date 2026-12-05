<?php

namespace App\Models;

class StudentSubmission extends SmsModel
{
    protected $table = 'student_submission';

    protected $primaryKey = 'submission_id';

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id', 'profile_id');
    }

    public function assignment()
    {
        return $this->belongsTo(Assignment::class, 'assignment_id', 'assignment_id');
    }
}
