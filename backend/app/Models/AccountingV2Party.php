<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountingV2Party extends Model
{
    protected $table = 'accounting_v2_parties';

    protected $fillable = [
        'business_id', 'code', 'type', 'display_name', 'national_id',
        'mobile', 'phone', 'email', 'address', 'opening_balance',
        'opening_balance_side', 'is_active',
    ];

    protected function casts(): array
    {
        return ['opening_balance' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function salesInvoices(): HasMany
    {
        return $this->hasMany(AccountingV2SalesInvoice::class, 'party_id');
    }
}
