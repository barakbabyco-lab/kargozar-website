<?php

namespace App\Models\AccountingV2;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChequeEvent extends Model
{
    protected $table = 'accounting_v2_cheque_events';

    protected $fillable = [
        'business_id', 'cheque_id', 'journal_entry_id', 'cash_account_id',
        'event_type', 'event_date', 'amount', 'description',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function cheque(): BelongsTo
    {
        return $this->belongsTo(Cheque::class, 'cheque_id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class, 'cash_account_id');
    }
}
