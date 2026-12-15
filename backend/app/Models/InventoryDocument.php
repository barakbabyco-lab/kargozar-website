<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryDocument extends Model
{
    protected $fillable = [
        'business_id', 'number', 'type', 'warehouse_id',
        'destination_warehouse_id', 'document_date', 'status',
        'description', 'posted_at', 'source_type', 'source_id',
    ];

    protected function casts(): array
    {
        return ['document_date' => 'date', 'posted_at' => 'datetime'];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(BusinessWarehouse::class, 'warehouse_id');
    }

    public function destinationWarehouse(): BelongsTo
    {
        return $this->belongsTo(BusinessWarehouse::class, 'destination_warehouse_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InventoryDocumentLine::class);
    }
}
