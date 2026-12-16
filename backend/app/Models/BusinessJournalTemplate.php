<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusinessJournalTemplate extends Model
{
    protected $fillable = ['business_id', 'name', 'description', 'created_by_customer_id'];

    public function lines(): HasMany
    {
        return $this->hasMany(BusinessJournalTemplateLine::class, 'template_id')->orderBy('position');
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
