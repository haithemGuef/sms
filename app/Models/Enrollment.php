<?php

namespace App\Models;

class Enrollment extends SmsModel
{
    protected $table = 'enrollment';

    protected $primaryKey = 'enrollment_id';

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id', 'profile_id');
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'class_id', 'class_id');
    }

    public function year()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id', 'year_id');
    }
}
