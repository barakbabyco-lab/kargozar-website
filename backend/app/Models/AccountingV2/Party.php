<?php

namespace App\Models\AccountingV2;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Party extends Model
{
    protected $table = 'accounting_v2_parties';

    protected $fillable = [
        'business_id', 'code', 'name', 'kind', 'national_id',
        'mobile', 'phone', 'email', 'address',
        'opening_debit', 'opening_credit', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'opening_debit' => 'decimal:2',
            'opening_credit' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function salesInvoices(): HasMany
    {
        return $this->hasMany(SalesInvoice::class, 'party_id');
    }
}
