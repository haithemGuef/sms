<?php

namespace App\Models;

class Person extends SmsModel
{
    protected $table = 'person';

    protected $primaryKey = 'person_id';

    public function account()
    {
        return $this->hasOne(Account::class, 'person_id', 'person_id');
    }

    public function profiles()
    {
        return $this->hasMany(UserProfile::class, 'person_id', 'person_id');
    }
}
