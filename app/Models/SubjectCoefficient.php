<?php

namespace App\Models;

class SubjectCoefficient extends SmsModel
{
    protected $table = 'subject_coefficient';

    protected $primaryKey = 'coefficient_id';

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id', 'subject_id');
    }
}
