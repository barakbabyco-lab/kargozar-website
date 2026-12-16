<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessJournalTemplateLine extends Model
{
    protected $fillable = [
        'template_id', 'business_account_id', 'party_id', 'description', 'debit', 'credit', 'position',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(BusinessJournalTemplate::class, 'template_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(BusinessAccount::class, 'business_account_id');
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(BusinessParty::class, 'party_id');
    }
}
