<?php

namespace App\Models;

class QuizAttempt extends SmsModel
{
    protected $table = 'quiz_attempt';

    protected $primaryKey = 'attempt_id';
}
