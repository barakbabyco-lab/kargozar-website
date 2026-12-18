<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollRun extends Model
{
    protected $fillable = ['business_id', 'payroll_period_id', 'run_number', 'status', 'employee_count', 'total_earnings', 'total_deductions', 'total_net', 'calculation_warnings', 'created_by_customer_id', 'calculated_at'];

    protected function casts(): array
    {
        return ['calculation_warnings' => 'array', 'calculated_at' => 'datetime'];
    }

    public function period(): BelongsTo { return $this->belongsTo(PayrollPeriod::class, 'payroll_period_id'); }
    public function lines(): HasMany { return $this->hasMany(PayrollRunLine::class); }
}