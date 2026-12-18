<?php

namespace App\Models\AccountingV2;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cheque extends Model
{
    protected $table = 'accounting_v2_cheques';

    protected $fillable = [
        'business_id', 'party_id', 'number', 'cheque_number', 'bank_name',
        'branch_name', 'account_number', 'direction', 'issue_date',
        'due_date', 'amount', 'status', 'description',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'party_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(ChequeEvent::class, 'cheque_id')->orderBy('event_date')->orderBy('id');
    }
}
