<?php

namespace App\Models;

class PayrollRecord extends SmsModel
{
    protected $table = 'payroll_record';

    protected $primaryKey = 'payroll_id';

    public function staff()
    {
        return $this->belongsTo(SchoolStaff::class, 'staff_profile_id', 'profile_id');
    }

    public function approval()
    {
        return $this->hasOne(PayrollApproval::class, 'payroll_id', 'payroll_id');
    }
}
