<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountingV2DocumentSequence extends Model
{
    protected $table = 'accounting_v2_document_sequences';

    protected $fillable = ['business_id', 'document_type', 'next_number'];

    protected function casts(): array
    {
        return ['next_number' => 'integer'];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
