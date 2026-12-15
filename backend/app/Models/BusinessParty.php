<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessParty extends Model
{
    protected $fillable = [
        'business_id', 'code', 'name', 'type', 'mobile', 'phone',
        'email', 'address', 'opening_balance', 'opening_balance_side',
    ];

    protected function casts(): array
    {
        return ['opening_balance' => 'decimal:2'];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
