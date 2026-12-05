<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $category->seo_title ?: $category->name.' | خدمات کارگزار' }}</title>
<meta name="description" content="{{ $category->seo_description ?: \Illuminate\Support\Str::limit(strip_tags($category->description ?? $category->name), 155) }}">
<link rel="canonical" href="{{ route('seo.category', $category->slug) }}">
<meta property="og:type" content="website"><meta property="og:title" content="{{ $category->seo_title ?: $category->name }}">
<meta property="og:description" content="{{ $category->seo_description ?: \Illuminate\Support\Str::limit(strip_tags($category->description ?? $category->name), 155) }}">
<meta name="robots" content="{{ $category->is_indexable ? 'index,follow' : 'noindex,follow' }}">
@php
$structuredData = [
    '@context' => 'https://schema.org',
    '@graph' => [
        ['@type' => 'Organization', '@id' => url('/') . '#organization', 'name' => 'کارگزار', 'url' => url('/')],
        ['@type' => 'CollectionPage', 'name' => $category->name, 'description' => $category->seo_description ?: strip_tags($category->description ?? $category->name), 'url' => route('seo.category', $category->slug)],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'صفحه اصلی', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'مجوزهای کسب‌وکار', 'item' => route('seo.category', 'licenses')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $category->name, 'item' => route('seo.category', $category->slug)],
        ]],
    ],
];
@endphp
<script type="application/ld+json">{{ json_encode($structuredData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</script>
<style>body{font-family:Tahoma,Arial,sans-serif;background:#f7f7fa;color:#252333;margin:0;line-height:2}main{max-width:920px;margin:36px auto;padding:24px;background:#fff;border-radius:16px}a{color:#4B0082;text-decoration:none}h1{font-size:26px}h2{font-size:18px;margin-top:28px}.crumb{font-size:13px;color:#777}.intro{font-size:16px}.items{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:12px}.item{border:1px solid #eee;border-radius:12px;padding:14px}.item strong{display:block}.item small{color:#777}.catalog-search{margin:18px 0}.catalog-search input{width:100%;box-sizing:border-box;padding:12px;border:1px solid #ddd;border-radius:10px;font:inherit}.catalog-empty{color:#777}@media(max-width:600px){main{margin:12px;padding:17px}h1{font-size:21px}}</style>
</head>
<body><main>
<nav class="crumb"><a href="/">کارگزار</a> / <a href="/#services">خدمات</a> / {{ $category->name }}</nav>
<h1>{{ $category->name }}</h1>
@if($category->description)<p class="intro">{{ $category->description }}</p>@endif
@if($category->seo_content)<section>{!! nl2br(e($category->seo_content)) !!}</section>@endif
@if($children->isNotEmpty() || $services->isNotEmpty())
<div class="catalog-search"><label for="catalogSearch">جستجو در عنوان شغلی یا زیرگروه</label><input id="catalogSearch" type="search" placeholder="نام شغل یا فعالیت را بنویسید..." autocomplete="off"></div>
@endif
@if($children->isNotEmpty())<h2>دسته‌بندی‌های زیرمجموعه</h2><div class="items">@foreach($children as $child)<a class="item" data-catalog-item href="{{ route('seo.category', $child->slug) }}"><strong>{{ $child->name }}</strong><small>مشاهده جزئیات و خدمات</small></a>@endforeach</div>@endif
@if($services->isNotEmpty())<h2>خدمات قابل درخواست</h2><div class="items">@foreach($services as $service)<a class="item" data-catalog-item href="{{ route('seo.service', $service->slug) }}"><strong>{{ $service->title }}</strong><small>{{ $service->summary ?: \Illuminate\Support\Str::limit(strip_tags($service->description), 110) }}</small></a>@endforeach</div>@endif
@if($children->isNotEmpty() || $services->isNotEmpty())<p id="catalogSearchEmpty" class="catalog-empty" hidden>عنوانی با این عبارت پیدا نشد.</p>@endif
@if($children->isEmpty() && $services->isEmpty())<p>اطلاعات این بخش در حال تکمیل است. برای راهنمایی و ثبت درخواست با کارگزار در ارتباط باشید.</p>@endif
<p><a href="/#services">بازگشت به فهرست خدمات کارگزار</a></p>
</main>
<script>
const catalogSearch=document.getElementById('catalogSearch');
if(catalogSearch){
 const entries=[...document.querySelectorAll('[data-catalog-item]')];
 const emptyState=document.getElementById('catalogSearchEmpty');
 const normalize=value=>String(value||'').replace(/[يى]/g,'ی').replace(/ك/g,'ک').toLocaleLowerCase('fa').trim();
 catalogSearch.addEventListener('input',()=>{
  const query=normalize(catalogSearch.value);
  let visible=0;
  entries.forEach(entry=>{
   const match=!query||normalize(entry.textContent).includes(query);
   entry.hidden=!match;
   if(match)visible++;
  });
  if(emptyState)emptyState.hidden=visible!==0;
 });
}
</script>
</body></html>
