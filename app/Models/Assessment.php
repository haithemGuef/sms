<?php

namespace App\Models;

class Assessment extends SmsModel
{
    protected $table = 'assessment';

    protected $primaryKey = 'assessment_id';

    public function assignment()
    {
        return $this->belongsTo(TeachingAssignment::class, 'teaching_assignment_id', 'assignment_id');
    }

    public function grades()
    {
        return $this->hasMany(Grade::class, 'assessment_id', 'assessment_id');
    }
}
