<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TreasuryDocument extends Model
{
    protected $fillable = [
        'business_id', 'number', 'type', 'cash_account_id', 'party_id',
        'document_date', 'amount', 'status', 'reference', 'description', 'posted_at', 'reversed_at', 'reversal_journal_entry_id',
    ];

    protected function casts(): array
    {
        return ['document_date' => 'date', 'amount' => 'decimal:2', 'posted_at' => 'datetime', 'reversed_at' => 'datetime'];
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(BusinessCashAccount::class, 'cash_account_id');
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(BusinessParty::class, 'party_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(TreasuryAllocation::class);
    }
}
