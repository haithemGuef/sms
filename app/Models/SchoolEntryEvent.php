<?php

namespace App\Models;

class SchoolEntryEvent extends SmsModel
{
    protected $table = 'school_entry_event';

    protected $primaryKey = 'event_id';

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id', 'profile_id');
    }
}
