<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollAttendanceRecord extends Model
{
    protected $fillable = [
        'business_id', 'employee_id', 'work_date', 'scheduled_minutes', 'worked_minutes',
        'overtime_minutes', 'late_minutes', 'early_leave_minutes', 'absence_minutes',
        'paid_leave_minutes', 'unpaid_leave_minutes', 'arduous_minutes', 'day_type',
        'source', 'source_reference', 'status', 'override_reason', 'notes',
        'created_by_customer_id', 'approved_by_customer_id', 'approved_at',
    ];

    protected function casts(): array
    {
        return ['work_date' => 'date:Y-m-d', 'approved_at' => 'datetime'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(PayrollEmployee::class, 'employee_id');
    }
}