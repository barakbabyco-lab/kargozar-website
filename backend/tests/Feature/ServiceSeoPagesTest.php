<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\ServiceCategory;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceSeoPagesTest extends TestCase
{
    use RefreshDatabase;


    public function test_unverified_permit_groups_and_services_are_not_exposed(): void
    {
        $this->seed(ServiceCatalogSeeder::class);

        $home = ServiceCategory::query()->where('slug', 'home-business-permits')->firstOrFail();
        $trade = ServiceCategory::query()->where('slug', 'trade-business-license')->firstOrFail();

        $this->assertFalse($home->children()->firstOrFail()->is_active);
        $this->assertFalse($trade->children()->firstOrFail()->is_active);
        $this->assertFalse(Service::query()->where('slug', 'business-license')->firstOrFail()->is_active);
        $this->assertFalse(Service::query()->where('slug', 'commercial-card-natural-person')->firstOrFail()->is_active);
    }

    public function test_indexable_category_page_is_server_rendered_with_crawlable_child_links(): void
    {
        $root = ServiceCategory::create([
            'name' => 'مجوزهای کسب‌وکار',
            'slug' => 'licenses',
            'description' => 'راهنمای مجوزها',
            'is_active' => true,
            'is_indexable' => true,
        ]);

        $child = ServiceCategory::create([
            'parent_id' => $root->id,
            'name' => 'مجوز مشاغل خانگی',
            'slug' => 'home-business-permits',
            'description' => 'مجوز فعالیت خانگی',
            'is_active' => true,
            'is_indexable' => true,
        ]);

        $this->get('/service-categories/licenses')
            ->assertOk()
            ->assertSee('مجوزهای کسب‌وکار')
            ->assertSee('/service-categories/home-business-permits', false)
            ->assertSee('name="robots" content="index,follow"', false);
    }

    public function test_non_indexable_or_inactive_category_is_not_exposed_as_an_seo_page(): void
    {
        ServiceCategory::create([
            'name' => 'دسته پیش‌نویس',
            'slug' => 'draft-category',
            'is_active' => true,
            'is_indexable' => false,
        ]);

        $this->get('/service-categories/draft-category')
            ->assertOk()
            ->assertSee('name="robots" content="noindex,follow"', false);

        ServiceCategory::create([
            'name' => 'دسته غیرفعال',
            'slug' => 'inactive-category',
            'is_active' => false,
            'is_indexable' => true,
        ]);

        $this->get('/service-categories/inactive-category')->assertNotFound();
    }

    public function test_draft_service_page_remains_available_but_is_not_indexable(): void
    {
        $category = ServiceCategory::create([
            'name' => 'مجوزهای نمونه',
            'slug' => 'sample-permits',
            'is_active' => true,
            'is_indexable' => true,
        ]);

        Service::create([
            'category_id' => $category->id,
            'title' => 'خدمت در حال تکمیل',
            'slug' => 'draft-service-page',
            'description' => 'اطلاعات اولیه',
            'is_active' => true,
            'is_indexable' => false,
        ]);

        $this->get('/services/draft-service-page')
            ->assertOk()
            ->assertSee('name="robots" content="noindex,follow"', false);

        $this->get('/sitemap.xml')->assertDontSee('/services/draft-service-page', false);
    }

    public function test_service_page_is_server_rendered_and_sitemap_lists_only_indexable_records(): void
    {
        $category = ServiceCategory::create([
            'name' => 'مجوزهای صنعتی',
            'slug' => 'industrial-permits',
            'description' => 'مجوزهای صنعتی',
            'is_active' => true,
            'is_indexable' => true,
        ]);

        $service = Service::create([
            'category_id' => $category->id,
            'title' => 'جواز تأسیس واحد صنعتی',
            'slug' => 'industrial-establishment-license',
            'description' => 'بررسی و پیگیری جواز تأسیس',
            'summary' => 'راهنمای جواز تأسیس واحد صنعتی',
            'activity_description' => 'شرح فعالیت نمونه',
            'prerequisites' => ['تعیین نوع فعالیت'],
            'required_documents' => ['مدارک هویتی متقاضی'],
            'process_steps' => ['بررسی اولیه', 'تشکیل پرونده'],
            'is_active' => true,
            'is_indexable' => true,
        ]);

        $this->get('/services/industrial-establishment-license')
            ->assertOk()
            ->assertSee('جواز تأسیس واحد صنعتی')
            ->assertSee('مدارک موردنیاز')
            ->assertSee('application/ld+json', false);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('/services/industrial-establishment-license', false)
            ->assertSee('/service-categories/industrial-permits', false);
    }
}
