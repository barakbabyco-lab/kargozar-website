<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountingV2Account extends Model
{
    protected $table = 'accounting_v2_accounts';

    protected $fillable = [
        'business_id', 'parent_id', 'code', 'name', 'account_level',
        'category', 'normal_balance', 'allow_posting', 'is_system', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'allow_posting' => 'boolean',
            'is_system' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('code');
    }

    public function journalLines(): HasMany
    {
        return $this->hasMany(AccountingV2JournalLine::class, 'account_id');
    }
}
