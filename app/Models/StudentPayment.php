<?php

namespace App\Models;

class StudentPayment extends SmsModel
{
    protected $table = 'student_payment';

    protected $primaryKey = 'payment_id';

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id', 'profile_id');
    }

    public function fee()
    {
        return $this->belongsTo(StudentFee::class, 'fee_id', 'fee_id');
    }
}
