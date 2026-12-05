<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'summary' => $this->summary,
            'activity_description' => $this->activity_description,
            'requirements' => $this->requirements ?? [],
            'prerequisites' => $this->prerequisites ?? [],
            'required_documents' => $this->required_documents ?? [],
            'process_steps' => $this->process_steps ?? [],
            'official_source_name' => $this->official_source_name,
            'official_source_url' => $this->official_source_url,
            'source_checked_at' => $this->source_checked_at,
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'is_indexable' => (bool) $this->is_indexable,
            'estimated_days' => $this->estimated_days,
            'base_price' => $this->base_price,
            'is_active' => (bool) $this->is_active,
            'sort_order' => (int) $this->sort_order,
            'category' => $this->whenLoaded('category', fn () => [
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ]),
        ];
    }
}
