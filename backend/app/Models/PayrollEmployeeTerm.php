<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollEmployeeTerm extends Model
{
    protected $fillable = [
        'business_id', 'employee_id', 'personnel_order_id', 'contract_type',
        'wage_basis', 'base_salary', 'daily_wage', 'hourly_wage',
        'standard_minutes_monthly', 'overtime_multiplier', 'effective_from',
        'effective_until', 'status', 'notes', 'created_by_customer_id',
        'approved_by_customer_id', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date:Y-m-d',
            'effective_until' => 'date:Y-m-d',
            'base_salary' => 'integer',
            'daily_wage' => 'integer',
            'hourly_wage' => 'integer',
            'overtime_multiplier' => 'decimal:4',
            'approved_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(PayrollEmployee::class, 'employee_id');
    }

    public function personnelOrder(): BelongsTo
    {
        return $this->belongsTo(PayrollPersonnelOrder::class, 'personnel_order_id');
    }
}
