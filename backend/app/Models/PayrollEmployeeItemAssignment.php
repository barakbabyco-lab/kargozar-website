<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollEmployeeItemAssignment extends Model
{
    protected $fillable = [
        'business_id', 'employee_id', 'payroll_item_id', 'employee_term_id',
        'formula_version_id', 'calculation_source', 'amount', 'unit_rate',
        'default_quantity', 'frequency', 'effective_from', 'effective_until',
        'status', 'notes', 'created_by_customer_id', 'approved_by_customer_id',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'unit_rate' => 'integer',
            'default_quantity' => 'decimal:4',
            'effective_from' => 'date:Y-m-d',
            'effective_until' => 'date:Y-m-d',
            'approved_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(PayrollEmployee::class, 'employee_id');
    }

    public function payrollItem(): BelongsTo
    {
        return $this->belongsTo(PayrollItem::class, 'payroll_item_id');
    }

    public function employeeTerm(): BelongsTo
    {
        return $this->belongsTo(PayrollEmployeeTerm::class, 'employee_term_id');
    }

    public function formulaVersion(): BelongsTo
    {
        return $this->belongsTo(PayrollItemFormulaVersion::class, 'formula_version_id');
    }
}
