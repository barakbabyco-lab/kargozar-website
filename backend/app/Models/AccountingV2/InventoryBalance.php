<?php

namespace App\Models\AccountingV2;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryBalance extends Model
{
    protected $table = 'accounting_v2_inventory_balances';

    protected $fillable = [
        'business_id', 'warehouse_id', 'item_id', 'quantity',
        'average_unit_cost', 'total_value',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'average_unit_cost' => 'decimal:2',
            'total_value' => 'decimal:2',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id');
    }
}
