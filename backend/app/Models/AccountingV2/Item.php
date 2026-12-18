<?php

namespace App\Models\AccountingV2;

use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    protected $table = 'accounting_v2_items';

    protected $fillable = [
        'business_id', 'code', 'sku', 'barcode', 'name', 'kind', 'unit',
        'sale_price', 'purchase_price', 'tax_rate', 'tracks_inventory', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sale_price' => 'decimal:2',
            'purchase_price' => 'decimal:2',
            'tax_rate' => 'decimal:4',
            'tracks_inventory' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
