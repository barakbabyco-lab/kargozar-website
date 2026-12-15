<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryDocumentLine extends Model
{
    protected $fillable = [
        'inventory_document_id', 'item_id', 'item_name', 'quantity', 'unit_cost',
    ];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'unit_cost' => 'decimal:2'];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(InventoryDocument::class, 'inventory_document_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(BusinessItem::class, 'item_id');
    }
}
