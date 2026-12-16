<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountingV2JournalLine extends Model
{
    protected $table = 'accounting_v2_journal_lines';

    protected $fillable = [
        'journal_entry_id', 'account_id', 'party_id', 'line_number',
        'description', 'debit', 'credit',
    ];

    protected function casts(): array
    {
        return ['debit' => 'decimal:2', 'credit' => 'decimal:2'];
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(AccountingV2JournalEntry::class, 'journal_entry_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(AccountingV2Account::class, 'account_id');
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(AccountingV2Party::class, 'party_id');
    }
}
