<?php

namespace App\Models;

class AttendanceCorrection extends SmsModel
{
    protected $table = 'attendance_correction';

    protected $primaryKey = 'correction_id';
}
