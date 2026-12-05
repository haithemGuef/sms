<?php

namespace App\Models;

class AssessmentWeightRule extends SmsModel
{
    protected $table = 'assessment_weight_rule';

    protected $primaryKey = 'rule_id';

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id', 'subject_id');
    }
}
