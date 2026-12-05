<?php

namespace App\Models;

class GuardianLink extends SmsModel
{
    protected $table = 'guardian_link';

    protected $primaryKey = 'link_id';

    public function guardian()
    {
        return $this->belongsTo(ParentGuardian::class, 'guardian_profile_id', 'profile_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_profile_id', 'profile_id');
    }
}
