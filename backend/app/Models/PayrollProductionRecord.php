<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollProductionRecord extends Model
{
    protected $fillable = [
        'business_id', 'employee_id', 'work_date', 'product_code', 'product_title',
        'operation_code', 'operation_title', 'work_order_reference', 'accepted_quantity',
        'rejected_quantity', 'unit_rate', 'calculated_amount', 'source', 'source_reference',
        'status', 'notes', 'created_by_customer_id', 'approved_by_customer_id', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date:Y-m-d',
            'accepted_quantity' => 'decimal:3',
            'rejected_quantity' => 'decimal:3',
            'unit_rate' => 'integer',
            'calculated_amount' => 'integer',
            'approved_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(PayrollEmployee::class, 'employee_id');
    }
}