<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollWorkSchedule extends Model
{
    protected $fillable = [
        'business_id', 'employee_id', 'title', 'effective_from', 'effective_until',
        'weekly_rules', 'daily_minutes', 'status', 'notes',
        'created_by_customer_id', 'approved_by_customer_id', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date:Y-m-d',
            'effective_until' => 'date:Y-m-d',
            'weekly_rules' => 'array',
            'approved_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(PayrollEmployee::class, 'employee_id');
    }
}