<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessCostCenter extends Model
{
    protected $fillable = ['business_id', 'code', 'name', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
