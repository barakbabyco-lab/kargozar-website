<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollPersonnelOrder extends Model
{
    protected $fillable = [
        'business_id', 'employee_id', 'order_number', 'order_type', 'issue_date',
        'effective_date', 'status', 'changes', 'description',
        'created_by_customer_id', 'approved_by_customer_id', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date:Y-m-d',
            'effective_date' => 'date:Y-m-d',
            'changes' => 'array',
            'approved_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(PayrollEmployee::class, 'employee_id');
    }
}
