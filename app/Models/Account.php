<?php

namespace App\Models;

class Account extends SmsModel
{
    protected $table = 'account';

    protected $primaryKey = 'account_id';

    protected $hidden = ['credential_reference'];

    public function person()
    {
        return $this->belongsTo(Person::class, 'person_id', 'person_id');
    }

    public function profiles()
    {
        return $this->hasMany(UserProfile::class, 'account_id', 'account_id');
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_role', 'account_id', 'role_id', 'account_id', 'role_id')->wherePivotNull('revoked_at');
    }
}
