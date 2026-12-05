<?php

namespace App\Models;

class DataRetentionRule extends SmsModel
{
    protected $table = 'data_retention_rule';

    protected $primaryKey = 'rule_id';
}
