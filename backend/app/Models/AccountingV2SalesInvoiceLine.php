<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountingV2SalesInvoiceLine extends Model
{
    protected $table = 'accounting_v2_sales_invoice_lines';

    protected $fillable = [
        'sales_invoice_id', 'item_id', 'line_number', 'item_code',
        'description', 'unit', 'quantity', 'unit_price', 'discount_amount',
        'tax_rate', 'tax_amount', 'line_total',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_rate' => 'decimal:3',
            'tax_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(AccountingV2SalesInvoice::class, 'sales_invoice_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(AccountingV2Item::class, 'item_id');
    }
}
