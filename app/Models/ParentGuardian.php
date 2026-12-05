<?php

namespace App\Models;

class ParentGuardian extends SmsModel
{
    protected $table = 'parent_guardian';

    protected $primaryKey = 'profile_id';

    public function profile()
    {
        return $this->belongsTo(UserProfile::class, 'profile_id', 'profile_id');
    }

    public function links()
    {
        return $this->hasMany(GuardianLink::class, 'guardian_profile_id', 'profile_id');
    }
}
