<?php

namespace App\Models;

class Notification extends SmsModel
{
    protected $table = 'notification';

    protected $primaryKey = 'notification_id';

    public function attendance()
    {
        return $this->belongsTo(AttendanceRecord::class, 'attendance_record_id', 'record_id');
    }
}
