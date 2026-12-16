<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountingV2SalesInvoice extends Model
{
    protected $table = 'accounting_v2_sales_invoices';

    protected $fillable = [
        'business_id', 'party_id', 'document_number', 'invoice_date', 'status',
        'settlement_type', 'warehouse_code', 'currency_code', 'exchange_rate',
        'subtotal', 'discount_total', 'tax_total', 'grand_total',
        'description', 'created_by_customer_id',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'exchange_rate' => 'decimal:6',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(AccountingV2Party::class, 'party_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(AccountingV2SalesInvoiceLine::class, 'sales_invoice_id');
    }
}
