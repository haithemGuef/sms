<?php

namespace App\Models;

class Assignment extends SmsModel
{
    protected $table = 'assignment';

    protected $primaryKey = 'assignment_id';

    public function submissions()
    {
        return $this->hasMany(StudentSubmission::class, 'assignment_id', 'assignment_id');
    }
}
