<?php

namespace App\Models;

class Role extends SmsModel
{
    protected $table = 'role';

    protected $primaryKey = 'role_id';

    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'role_permission', 'role_id', 'permission_id');
    }
}
