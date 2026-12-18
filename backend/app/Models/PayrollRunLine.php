<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollRunLine extends Model
{
    protected $fillable = ['business_id', 'payroll_run_id', 'employee_id', 'line_type', 'item_code', 'description', 'quantity_milli', 'unit_amount', 'line_amount', 'source_snapshot'];

    protected function casts(): array { return ['source_snapshot' => 'array']; }
    public function run(): BelongsTo { return $this->belongsTo(PayrollRun::class, 'payroll_run_id'); }
    public function employee(): BelongsTo { return $this->belongsTo(PayrollEmployee::class, 'employee_id'); }
}