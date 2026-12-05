<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceCategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'parent_id' => $this->parent_id === null ? null : (string) $this->parent_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'seo_content' => $this->seo_content,
            'is_indexable' => (bool) $this->is_indexable,
            'is_active' => (bool) $this->is_active,
            'sort_order' => (int) $this->sort_order,
            'has_children' => $this->children_count > 0,
        ];
    }
}
