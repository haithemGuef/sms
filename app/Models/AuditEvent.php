<?php

namespace App\Models;

class AuditEvent extends SmsModel
{
    protected $table = 'audit_event';

    protected $primaryKey = 'event_id';
}
