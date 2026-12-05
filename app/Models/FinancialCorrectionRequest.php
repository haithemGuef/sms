<?php

namespace App\Models;

class FinancialCorrectionRequest extends SmsModel
{
    protected $table = 'financial_correction_request';

    protected $primaryKey = 'request_id';

    public function payment()
    {
        return $this->belongsTo(StudentPayment::class, 'student_payment_id', 'payment_id');
    }
}
