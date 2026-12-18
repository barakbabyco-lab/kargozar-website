<?php

namespace App\Models\AccountingV2;

use Illuminate\Database\Eloquent\Model;

class AccountingPeriod extends Model
{
    protected $table = 'accounting_v2_periods';

    protected $fillable = [
        'business_id', 'name', 'starts_on', 'ends_on', 'status',
        'closed_at', 'closed_by_membership_id',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'closed_at' => 'datetime',
        ];
    }
}
