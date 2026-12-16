<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessCashAccount extends Model
{
    protected $fillable = ['business_id', 'business_account_id', 'name', 'type', 'account_number', 'bank_name', 'branch_name', 'branch_code', 'iban', 'card_number', 'account_holder', 'pos_terminal_id', 'signatories', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(BusinessAccount::class, 'business_account_id');
    }
}
