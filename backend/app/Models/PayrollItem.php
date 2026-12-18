<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollItem extends Model
{
    protected $fillable = [
        'business_id', 'item_code', 'title', 'item_type', 'calculation_method',
        'unit', 'is_taxable', 'is_insurable', 'is_fixed', 'is_active',
        'sort_order', 'description',
    ];

    protected function casts(): array
    {
        return [
            'is_taxable' => 'boolean',
            'is_insurable' => 'boolean',
            'is_fixed' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function formulaVersions(): HasMany
    {
        return $this->hasMany(PayrollItemFormulaVersion::class);
    }
}
