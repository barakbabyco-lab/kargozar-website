<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PayrollPeriod extends Model
{
    protected $fillable = ['business_id', 'year', 'month', 'starts_on', 'ends_on', 'status', 'created_by_customer_id'];

    protected function casts(): array
    {
        return ['starts_on' => 'date:Y-m-d', 'ends_on' => 'date:Y-m-d'];
    }

    public function business(): BelongsTo { return $this->belongsTo(Business::class); }
    public function run(): HasOne { return $this->hasOne(PayrollRun::class); }
}