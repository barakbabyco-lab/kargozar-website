<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollEmployee extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'business_id', 'employee_code', 'first_name', 'last_name', 'national_id',
        'birth_date', 'mobile', 'email', 'employment_type', 'employment_status',
        'hire_date', 'termination_date', 'job_title', 'department', 'workshop',
        'project_code', 'cost_center_code', 'bank_name', 'account_number',
        'sheba', 'address', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date:Y-m-d',
            'hire_date' => 'date:Y-m-d',
            'termination_date' => 'date:Y-m-d',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
