<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $service->seo_title ?: $service->title.' | کارگزار' }}</title>
<meta name="description" content="{{ $service->seo_description ?: \Illuminate\Support\Str::limit(strip_tags($service->summary ?: $service->description), 155) }}">
<link rel="canonical" href="{{ route('seo.service', $service->slug) }}">
<meta property="og:type" content="article"><meta property="og:title" content="{{ $service->seo_title ?: $service->title }}">
<meta property="og:description" content="{{ $service->seo_description ?: \Illuminate\Support\Str::limit(strip_tags($service->summary ?: $service->description), 155) }}">
<meta name="robots" content="{{ $service->is_indexable ? 'index,follow' : 'noindex,follow' }}">
@php
$structuredData = [
    '@context' => 'https://schema.org',
    '@graph' => [
        ['@type' => 'Organization', '@id' => url('/') . '#organization', 'name' => 'کارگزار', 'url' => url('/')],
        ['@type' => 'Service', 'name' => $service->title, 'description' => $service->seo_description ?: strip_tags($service->summary ?: $service->description), 'provider' => ['@id' => url('/') . '#organization'], 'url' => route('seo.service', $service->slug)],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'صفحه اصلی', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $service->category->name, 'item' => route('seo.category', $service->category->slug)],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $service->title, 'item' => route('seo.service', $service->slug)],
        ]],
    ],
];
@endphp
<script type="application/ld+json">{{ json_encode($structuredData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</script>
<style>body{font-family:Tahoma,Arial,sans-serif;background:#f7f7fa;color:#252333;margin:0;line-height:2}main{max-width:920px;margin:36px auto;padding:24px;background:#fff;border-radius:16px}a{color:#4B0082;text-decoration:none}h1{font-size:26px}h2{font-size:18px;margin-top:26px}.crumb{font-size:13px;color:#777}.summary{font-size:16px}.panel{background:#faf9fc;border:1px solid #eee;border-radius:12px;padding:15px;margin:12px 0}.cta{display:inline-block;background:#E30613;color:#fff;padding:10px 18px;border-radius:9px}@media(max-width:600px){main{margin:12px;padding:17px}h1{font-size:21px}}</style>
</head>
<body><main>
<nav class="crumb"><a href="/">کارگزار</a> / <a href="{{ route('seo.category',$service->category->slug) }}">{{ $service->category->name }}</a> / {{ $service->title }}</nav>
<h1>{{ $service->title }}</h1>
@if($service->summary)<p class="summary">{{ $service->summary }}</p>@endif
@if($service->activity_description)<section><h2>معرفی و شرح فعالیت</h2><p>{{ $service->activity_description }}</p></section>@elseif($service->description)<p>{{ $service->description }}</p>@endif
@if($service->prerequisites)<section><h2>پیش‌نیازها و شرایط</h2><ul>@foreach($service->prerequisites as $item)<li>{{ $item }}</li>@endforeach</ul></section>@endif
@if($service->required_documents)<section><h2>مدارک موردنیاز</h2><ul>@foreach($service->required_documents as $item)<li>{{ $item }}</li>@endforeach</ul></section>@endif
@if($service->process_steps)<section><h2>مراحل و نحوه انجام کار</h2><ol>@foreach($service->process_steps as $item)<li>{{ $item }}</li>@endforeach</ol></section>@endif
@if($service->requirements)<section class="panel"><h2>اطلاعات تکمیلی</h2><ul>@foreach($service->requirements as $item)<li>{{ is_string($item) ? $item : json_encode($item, JSON_UNESCAPED_UNICODE) }}</li>@endforeach</ul></section>@endif
@if($service->official_source_url)<p>منبع اطلاعات: <a href="{{ $service->official_source_url }}" rel="nofollow noopener" target="_blank">{{ $service->official_source_name ?: 'منبع رسمی' }}</a>@if($service->source_checked_at) — آخرین بررسی: {{ $service->source_checked_at->format('Y/m/d') }}@endif</p>@endif
<p><a class="cta" href="/#services">ثبت درخواست این خدمت در کارگزار</a></p>
</main></body></html>
