<?php

namespace App\Models;

class Teacher extends SmsModel
{
    protected $table = 'teacher';

    protected $primaryKey = 'profile_id';

    public function staff()
    {
        return $this->belongsTo(SchoolStaff::class, 'profile_id', 'profile_id');
    }

    public function assignments()
    {
        return $this->hasMany(TeachingAssignment::class, 'teacher_id', 'profile_id');
    }
}
