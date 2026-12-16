<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseInvoice extends Model
{
    protected $fillable = [
        'business_id', 'party_id', 'number', 'invoice_date', 'due_date', 'status',
        'currency_code', 'exchange_rate', 'subtotal', 'discount_total', 'tax_total', 'grand_total',
        'foreign_subtotal', 'foreign_discount_total', 'foreign_tax_total', 'foreign_grand_total',
        'description', 'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date', 'due_date' => 'date',
            'exchange_rate' => 'decimal:10',
            'subtotal' => 'decimal:2', 'discount_total' => 'decimal:2', 'tax_total' => 'decimal:2', 'grand_total' => 'decimal:2',
            'foreign_subtotal' => 'decimal:2', 'foreign_discount_total' => 'decimal:2', 'foreign_tax_total' => 'decimal:2', 'foreign_grand_total' => 'decimal:2',
            'posted_at' => 'datetime',
        ];
    }

    public function party(): BelongsTo { return $this->belongsTo(BusinessParty::class, 'party_id'); }
    public function lines(): HasMany { return $this->hasMany(PurchaseInvoiceLine::class, 'invoice_id'); }
}
