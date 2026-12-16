<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessExchangeRate extends Model
{
    protected $fillable = ['business_id', 'currency_code', 'rate_date', 'rate', 'source', 'created_by'];

    protected function casts(): array
    {
        return ['rate_date' => 'date', 'rate' => 'decimal:10'];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
