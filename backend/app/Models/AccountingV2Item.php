<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountingV2Item extends Model
{
    protected $table = 'accounting_v2_items';

    protected $fillable = [
        'business_id', 'code', 'barcode', 'item_type', 'name', 'unit',
        'default_sales_price', 'default_purchase_price', 'tax_rate', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_sales_price' => 'decimal:2',
            'default_purchase_price' => 'decimal:2',
            'tax_rate' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function invoiceLines(): HasMany
    {
        return $this->hasMany(AccountingV2SalesInvoiceLine::class, 'item_id');
    }
}
