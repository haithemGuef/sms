<?php

namespace App\Models;

class UserProfile extends SmsModel
{
    protected $table = 'user_profile';

    protected $primaryKey = 'profile_id';

    public function person()
    {
        return $this->belongsTo(Person::class, 'person_id', 'person_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id', 'account_id');
    }

    public function student()
    {
        return $this->hasOne(Student::class, 'profile_id', 'profile_id');
    }

    public function teacher()
    {
        return $this->hasOne(Teacher::class, 'profile_id', 'profile_id');
    }

    public function guardian()
    {
        return $this->hasOne(ParentGuardian::class, 'profile_id', 'profile_id');
    }
}
