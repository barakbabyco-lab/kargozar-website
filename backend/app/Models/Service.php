<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    protected $fillable = [
        'category_id', 'title', 'slug', 'description', 'requirements',
        'estimated_days', 'base_price', 'is_active', 'sort_order',
        'seo_title', 'seo_description', 'summary', 'activity_description',
        'prerequisites', 'required_documents', 'process_steps',
        'official_source_name', 'official_source_url', 'source_checked_at', 'is_indexable',
    ];

    protected function casts(): array
    {
        return [
            'requirements' => 'array',
            'prerequisites' => 'array',
            'required_documents' => 'array',
            'process_steps' => 'array',
            'source_checked_at' => 'datetime',
            'estimated_days' => 'integer',
            'base_price' => 'decimal:2',
            'is_active' => 'boolean',
            'is_indexable' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class);
    }
}
