<?php

namespace App\Models;

class SchoolStaff extends SmsModel
{
    protected $table = 'school_staff';

    protected $primaryKey = 'profile_id';

    public function profile()
    {
        return $this->belongsTo(UserProfile::class, 'profile_id', 'profile_id');
    }
}
