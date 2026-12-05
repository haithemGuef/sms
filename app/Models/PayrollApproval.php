<?php

namespace App\Models;

class PayrollApproval extends SmsModel
{
    protected $table = 'payroll_approval';

    protected $primaryKey = 'approval_id';
}
