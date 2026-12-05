<?php

namespace App\Models;

class DigitalResource extends SmsModel
{
    protected $table = 'digital_resource';

    protected $primaryKey = 'resource_id';

    public function categories()
    {
        return $this->belongsToMany(ResourceCategory::class, 'digital_resource_category', 'resource_id', 'category_id');
    }
}
