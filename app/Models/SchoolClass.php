<?php

namespace App\Models;

class SchoolClass extends SmsModel
{
    protected $table = 'school_class';

    protected $primaryKey = 'class_id';

    public function year()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id', 'year_id');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class, 'class_id', 'class_id');
    }
}
