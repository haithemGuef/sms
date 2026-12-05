<?php

namespace App\Models;

class Expense extends SmsModel
{
    protected $table = 'expense';

    protected $primaryKey = 'expense_id';
}
