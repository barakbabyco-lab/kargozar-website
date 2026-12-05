<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ServiceSeoController extends Controller
{
    public function category(string $slug): View
    {
        $category = ServiceCategory::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->where('is_indexable', true)
            ->firstOrFail();

        $activeIds = ServiceCategory::activeHierarchyIds();
        abort_unless(in_array((int) $category->id, $activeIds, true), 404);

        $children = ServiceCategory::query()
            ->where('parent_id', $category->id)
            ->where('is_active', true)
            ->where('is_indexable', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $services = Service::query()
            ->where('category_id', $category->id)
            ->where('is_active', true)
            ->where('is_indexable', true)
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        return view('seo.service-category', compact('category', 'children', 'services'));
    }

    public function service(string $slug): View
    {
        $service = Service::query()
            ->with('category')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->where('is_indexable', true)
            ->firstOrFail();

        abort_unless(
            $service->category
            && $service->category->is_active
            && in_array((int) $service->category_id, ServiceCategory::activeHierarchyIds(), true),
            404,
        );

        return view('seo.service', compact('service'));
    }

    public function sitemap(): Response
    {
        $activeCategoryIds = ServiceCategory::activeHierarchyIds();

        $categories = ServiceCategory::query()
            ->whereIn('id', $activeCategoryIds)
            ->where('is_indexable', true)
            ->orderBy('updated_at')
            ->get(['slug', 'updated_at']);

        $services = Service::query()
            ->with('category:id,is_active')
            ->where('is_active', true)
            ->where('is_indexable', true)
            ->whereIn('category_id', $activeCategoryIds)
            ->orderBy('updated_at')
            ->get(['slug', 'category_id', 'updated_at']);

        return response()
            ->view('seo.sitemap', compact('categories', 'services'))
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
