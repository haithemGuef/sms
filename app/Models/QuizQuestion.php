<?php

namespace App\Models;

class QuizQuestion extends SmsModel
{
    protected $table = 'quiz_question';

    protected $primaryKey = 'question_id';

    public function options()
    {
        return $this->hasMany(QuizOption::class, 'question_id', 'question_id');
    }
}
