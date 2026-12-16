<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TreasuryAllocation extends Model
{
    protected $fillable = ['business_id', 'treasury_document_id', 'invoice_type', 'invoice_id', 'amount', 'foreign_amount'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'foreign_amount' => 'decimal:2'];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(TreasuryDocument::class, 'treasury_document_id');
    }
}
