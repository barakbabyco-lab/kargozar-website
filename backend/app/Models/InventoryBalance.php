<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryBalance extends Model
{
    protected $fillable = ['business_id', 'warehouse_id', 'item_id', 'quantity', 'average_unit_cost'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'average_unit_cost' => 'decimal:2'];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(BusinessWarehouse::class, 'warehouse_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(BusinessItem::class, 'item_id');
    }
}
