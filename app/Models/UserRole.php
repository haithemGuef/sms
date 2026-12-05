<?php

namespace App\Models;

class UserRole extends SmsModel
{
    protected $table = 'user_role';

    protected $primaryKey = 'user_role_id';

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id', 'role_id');
    }
}
