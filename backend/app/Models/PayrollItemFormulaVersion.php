<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollItemFormulaVersion extends Model
{
    protected $fillable = [
        'business_id', 'payroll_item_id', 'version', 'effective_from',
        'effective_until', 'expression', 'variables', 'status',
        'created_by_customer_id',
    ];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date:Y-m-d',
            'effective_until' => 'date:Y-m-d',
            'variables' => 'array',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(PayrollItem::class, 'payroll_item_id');
    }
}
