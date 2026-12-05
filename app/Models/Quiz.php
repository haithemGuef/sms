<?php

namespace App\Models;

class Quiz extends SmsModel
{
    protected $table = 'quiz';

    protected $primaryKey = 'quiz_id';

    public function assignment()
    {
        return $this->belongsTo(TeachingAssignment::class, 'teaching_assignment_id', 'assignment_id');
    }

    public function questions()
    {
        return $this->hasMany(QuizQuestion::class, 'quiz_id', 'quiz_id')->orderBy('question_no');
    }
}
