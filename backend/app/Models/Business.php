<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;
use Illuminate\\Database\\Eloquent\\Relations\\HasMany;

class Business extends Model
{
    protected $fillable = [
        'owner_customer_id',
        'display_name',
        'legal_name',
        'status',
        'timezone',
        'base_currency',
        'settings',
    ];

    protected function casts(): array
    {
        return ['settings' => 'array'];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'owner_customer_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(BusinessMembership::class);
    }

    public function entitlements(): HasMany
    {
        return $this->hasMany(BusinessModuleEntitlement::class);
    }
}
