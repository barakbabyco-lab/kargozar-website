<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessProject extends Model
{
    protected $fillable = ['business_id', 'code', 'name', 'status', 'start_date', 'end_date'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }
}
