<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessCheque extends Model
{
    protected $fillable = [
        'business_id', 'number', 'type', 'instrument_type', 'purpose', 'party_id', 'cash_account_id',
        'treasury_document_id', 'cheque_number', 'bank_name', 'branch',
        'account_number', 'amount', 'issue_date', 'due_date', 'status',
        'deposited_at', 'cleared_at', 'returned_at', 'description',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'issue_date' => 'date',
            'due_date' => 'date',
            'deposited_at' => 'datetime',
            'cleared_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(BusinessParty::class, 'party_id');
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(BusinessCashAccount::class, 'cash_account_id');
    }

    public function treasuryDocument(): BelongsTo
    {
        return $this->belongsTo(TreasuryDocument::class, 'treasury_document_id');
    }

    public function statusHistory()
    {
        return $this->hasMany(BusinessChequeStatusHistory::class, 'cheque_id')->orderBy('created_at');
    }
}
