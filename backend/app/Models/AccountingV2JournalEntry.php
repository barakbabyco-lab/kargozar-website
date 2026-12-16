<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountingV2JournalEntry extends Model
{
    protected $table = 'accounting_v2_journal_entries';

    protected $fillable = [
        'business_id', 'document_number', 'entry_date', 'status',
        'origin_type', 'origin_id', 'description', 'total_debit',
        'total_credit', 'created_by_customer_id',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'total_debit' => 'decimal:2',
            'total_credit' => 'decimal:2',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(AccountingV2JournalLine::class, 'journal_entry_id')->orderBy('line_number');
    }
}
