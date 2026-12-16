<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusinessCurrency extends Model
{
    protected $fillable = ['business_id', 'code', 'name', 'symbol', 'decimal_places', 'is_base', 'is_active'];

    protected function casts(): array
    {
        return ['is_base' => 'boolean', 'is_active' => 'boolean', 'decimal_places' => 'integer'];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function exchangeRates(): HasMany
    {
        return $this->hasMany(BusinessExchangeRate::class, 'currency_code', 'code')
            ->whereColumn('business_exchange_rates.business_id', 'business_currencies.business_id');
    }
}
