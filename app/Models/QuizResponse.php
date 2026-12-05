<?php

namespace App\Models;

class QuizResponse extends SmsModel
{
    protected $table = 'quiz_response';

    protected $primaryKey = 'attempt_id';
}
