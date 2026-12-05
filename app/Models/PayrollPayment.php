<?php

namespace App\Models;

class PayrollPayment extends SmsModel
{
    protected $table = 'payroll_payment';

    protected $primaryKey = 'payment_id';
}
