<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseInvoiceLine extends Model
{
    protected $fillable = [
        'invoice_id', 'item_id', 'item_name', 'quantity', 'unit',
        'unit_price', 'discount_amount', 'tax_rate', 'line_total',
        'foreign_unit_price', 'foreign_discount_amount', 'foreign_line_total',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3', 'unit_price' => 'decimal:2', 'discount_amount' => 'decimal:2',
            'tax_rate' => 'decimal:4', 'line_total' => 'decimal:2',
            'foreign_unit_price' => 'decimal:2', 'foreign_discount_amount' => 'decimal:2', 'foreign_line_total' => 'decimal:2',
        ];
    }

    public function invoice(): BelongsTo { return $this->belongsTo(PurchaseInvoice::class, 'invoice_id'); }
    public function item(): BelongsTo { return $this->belongsTo(BusinessItem::class, 'item_id'); }
}
