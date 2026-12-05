<?php

namespace App\Models;

class QuizResult extends SmsModel
{
    protected $table = 'quiz_result';

    protected $primaryKey = 'result_id';

    public function attempt()
    {
        return $this->belongsTo(QuizAttempt::class, 'attempt_id', 'attempt_id');
    }
}
