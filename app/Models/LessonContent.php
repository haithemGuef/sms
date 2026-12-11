<?php

namespace App\Models;

class LessonContent extends SmsModel
{
    protected $table = 'lesson_content';

    protected $primaryKey = 'content_id';

    public function teachingAssignment()
    {
        return $this->belongsTo(TeachingAssignment::class, 'teaching_assignment_id', 'assignment_id');
    }
}
