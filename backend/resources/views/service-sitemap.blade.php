<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<url><loc>{{ url('/') }}</loc></url>
@foreach($categories as $category)
<url><loc>{{ route('seo.category', $category->slug) }}</loc>@if($category->updated_at)<lastmod>{{ $category->updated_at->toAtomString() }}</lastmod>@endif</url>
@endforeach
@foreach($services as $service)
<url><loc>{{ route('seo.service', $service->slug) }}</loc>@if($service->updated_at)<lastmod>{{ $service->updated_at->toAtomString() }}</lastmod>@endif</url>
@endforeach
</urlset>
