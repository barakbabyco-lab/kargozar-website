<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessCashTransfer extends Model
{
    protected $fillable = [
        'business_id', 'number', 'from_cash_account_id', 'to_cash_account_id',
        'transfer_date', 'amount', 'reference', 'description', 'status', 'posted_at', 'reversed_at', 'reversal_journal_entry_id',
    ];

    protected function casts(): array
    {
        return ['transfer_date' => 'date', 'amount' => 'decimal:2', 'posted_at' => 'datetime', 'reversed_at' => 'datetime'];
    }

    public function fromCashAccount(): BelongsTo
    {
        return $this->belongsTo(BusinessCashAccount::class, 'from_cash_account_id');
    }

    public function toCashAccount(): BelongsTo
    {
        return $this->belongsTo(BusinessCashAccount::class, 'to_cash_account_id');
    }
}
