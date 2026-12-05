<?php

namespace App\Models;

class AcademicYear extends SmsModel
{
    protected $table = 'academic_year';

    protected $primaryKey = 'year_id';

    public function classes()
    {
        return $this->hasMany(SchoolClass::class, 'academic_year_id', 'year_id');
    }
}
