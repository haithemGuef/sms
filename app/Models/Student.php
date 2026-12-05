<?php

namespace App\Models;

class Student extends SmsModel
{
    protected $table = 'student';

    protected $primaryKey = 'profile_id';

    public function profile()
    {
        return $this->belongsTo(UserProfile::class, 'profile_id', 'profile_id');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class, 'student_id', 'profile_id');
    }
}
