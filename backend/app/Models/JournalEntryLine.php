<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalEntryLine extends Model
{
    protected $fillable = [
        'journal_entry_id', 'business_account_id', 'party_id', 'cost_center_id', 'project_id', 'currency_code', 'exchange_rate', 'foreign_debit', 'foreign_credit', 'description', 'debit', 'credit',
    ];

    protected function casts(): array
    {
        return ['debit' => 'decimal:2', 'credit' => 'decimal:2', 'exchange_rate' => 'decimal:10', 'foreign_debit' => 'decimal:2', 'foreign_credit' => 'decimal:2'];
    }

    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(BusinessCostCenter::class, 'cost_center_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(BusinessProject::class, 'project_id');
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(BusinessParty::class, 'party_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(BusinessAccount::class, 'business_account_id');
    }
}
