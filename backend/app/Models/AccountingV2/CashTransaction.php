<?php

namespace App\Models\AccountingV2;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashTransaction extends Model
{
    protected $table = 'accounting_v2_cash_transactions';

    protected $fillable = [
        'business_id', 'cash_account_id', 'related_cash_account_id', 'party_id',
        'number', 'transaction_date', 'type', 'amount', 'reference_number',
        'status', 'journal_entry_id', 'description',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class, 'cash_account_id');
    }

    public function relatedCashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class, 'related_cash_account_id');
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'party_id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }
}
