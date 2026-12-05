<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;

class ServiceCatalogSeeder extends Seeder
{
    public function run(): void
    {
        // Existing root slugs are intentionally reused where possible so
        // category IDs referenced by existing records remain stable.
        $tree = [
            [
                'slug' => 'licenses',
                'name' => 'مجوزهای کسب‌وکار',
                'description' => 'راهنمای انتخاب و پیگیری مجوزهای مشاغل خانگی، جواز کسب صنفی، کارت بازرگانی و مجوزهای صنعتی. مسیر هر درخواست بر اساس نوع فعالیت و شخصیت متقاضی مشخص می‌شود.',
                'seo_title' => 'مجوزهای کسب‌وکار | مشاغل خانگی، صنفی و صنعتی',
                'seo_description' => 'راهنمای دسته‌بندی مجوزهای کسب‌وکار، انتخاب عنوان فعالیت، آشنایی با مدارک و شرایط و ثبت درخواست پیگیری در کارگزار.',
                'seo_content' => 'برای انتخاب مجوز مناسب، ابتدا نوع فعالیت و محل اجرای آن را مشخص کنید. سپس دسته مرتبط را انتخاب کنید تا عنوان‌های شغلی و خدمات قابل پیگیری را ببینید. شرایط، مدارک و مرجع صدور هر مجوز ممکن است با توجه به عنوان فعالیت و ضوابط روز تغییر کند؛ اطلاعات هر عنوان باید با مرجع رسمی همان مجوز تطبیق داده شود.',
                'is_indexable' => true,
                'children' => [
                    [
                        'slug' => 'home-business-permits',
                        'name' => 'جواز کسب‌وکار مشاغل خانگی',
                        'description' => 'دسته‌بندی فعالیت‌هایی که امکان درخواست مجوز آن‌ها در قالب مشاغل خانگی بررسی می‌شود. عنوان دقیق فعالیت را انتخاب کنید تا شرایط و مدارک همان مجوز نمایش داده شود.',
                        'seo_title' => 'مجوز مشاغل خانگی | فهرست و شرایط دریافت',
                        'seo_description' => 'جست‌وجو و انتخاب عنوان شغلی مشاغل خانگی، بررسی پیش‌نیازها و مدارک و ثبت درخواست پیگیری مجوز در کارگزار.',
                        'seo_content' => 'در این بخش، فعالیت‌های خانگی بر اساس گروه موضوعی مرتب می‌شوند. برای هر عنوان شغلی، اطلاعات اختصاصی شامل شرح فعالیت، شرایط متقاضی، پیش‌نیازها، مدارک، مراحل درخواست و مرجع رسمی بررسی خواهد شد. فهرست و شرایط باید مطابق آخرین اطلاعات درگاه ملی مجوزها نگهداری شود.',
                        'is_indexable' => true,
                        'children' => [
                            ['slug' => 'home-production', 'name' => 'تولیدی و صنعتی'],
                            ['slug' => 'home-food-processing', 'name' => 'غذایی و فرآوری محصولات'],
                            ['slug' => 'home-arts-crafts', 'name' => 'هنری و صنایع دستی'],
                            ['slug' => 'home-traditional-weaving', 'name' => 'فرش و بافته‌های سنتی'],
                            ['slug' => 'home-agriculture', 'name' => 'کشاورزی، دامپروری و شیلات'],
                            ['slug' => 'home-digital', 'name' => 'اداری، رایانه‌ای و دیجیتال'],
                            ['slug' => 'home-technical', 'name' => 'فنی و تخصصی'],
                            ['slug' => 'home-education', 'name' => 'آموزشی و پژوهشی'],
                            ['slug' => 'home-services', 'name' => 'خدماتی و خانگی'],
                        ],
                    ],
                    [
                        'slug' => 'trade-business-license',
                        'name' => 'جواز کسب‌وکار صنفی',
                        'description' => 'مسیر انتخاب رسته و عنوان فعالیت صنفی برای بررسی جواز کسب مرتبط. گروه‌بندی‌ها برای یافتن سریع‌تر رسته مناسب استفاده می‌شوند و عنوان نهایی باید با اطلاعات مرجع رسمی تطبیق داده شود.',
                        'seo_title' => 'جواز کسب صنفی | جست‌وجوی رسته‌ها و مشاغل',
                        'seo_description' => 'دسته‌بندی مشاغل صنفی و انتخاب رسته شغلی برای بررسی شرایط، مدارک و مراحل دریافت جواز کسب.',
                        'seo_content' => 'در جواز کسب صنفی، عنوان دقیق فعالیت و رسته مربوط اهمیت دارد. ابتدا گروه شغلی را انتخاب کنید و سپس عنوان فعالیت را بیابید. شرایط صدور، اتحادیه یا مرجع صادرکننده، مدارک و الزامات محل فعالیت ممکن است برای هر رسته متفاوت باشد؛ اطلاعات هر رسته باید از مرجع رسمی مربوط بررسی شود.',
                        'is_indexable' => true,
                        'children' => [
                            ['slug' => 'trade-food-hospitality', 'name' => 'خوراک، مواد غذایی و پذیرایی'],
                            ['slug' => 'trade-retail-distribution', 'name' => 'فروشگاهی، خرده‌فروشی و توزیع'],
                            ['slug' => 'trade-production-workshops', 'name' => 'تولیدی، کارگاهی و ساخت'],
                            ['slug' => 'trade-technical-repair', 'name' => 'فنی، تعمیراتی و خدمات تخصصی'],
                            ['slug' => 'trade-personal-services', 'name' => 'خدمات عمومی و شخصی'],
                            ['slug' => 'trade-transport-logistics', 'name' => 'حمل‌ونقل و خدمات وابسته'],
                        ],
                    ],
                    [
                        'slug' => 'commercial-card',
                        'name' => 'کارت بازرگانی و عضویت اتاق بازرگانی',
                        'description' => 'خدمات مرتبط با صدور کارت بازرگانی برای اشخاص حقیقی و حقوقی، تمدید کارت و پیگیری عضویت در اتاق بازرگانی.',
                        'seo_title' => 'کارت بازرگانی | صدور، تمدید و عضویت اتاق بازرگانی',
                        'seo_description' => 'انتخاب خدمات کارت بازرگانی اشخاص حقیقی و حقوقی، تمدید کارت و عضویت در اتاق بازرگانی.',
                        'seo_content' => 'خدمات این بخش بر اساس نوع متقاضی و نوع درخواست تفکیک شده‌اند. پیش از ثبت درخواست، مشخص کنید متقاضی شخص حقیقی است یا حقوقی و درخواست شما صدور، تمدید یا عضویت است. شرایط و مدارک باید با ضوابط روز اتاق بازرگانی و مراجع رسمی تطبیق داده شوند.',
                        'is_indexable' => true,
                        'children' => [
                            ['slug' => 'commercial-card-natural-person', 'name' => 'صدور کارت بازرگانی اشخاص حقیقی'],
                            ['slug' => 'commercial-card-legal-person', 'name' => 'صدور کارت بازرگانی اشخاص حقوقی'],
                            ['slug' => 'commercial-card-renewal', 'name' => 'تمدید کارت بازرگانی'],
                            ['slug' => 'chamber-of-commerce-membership', 'name' => 'عضویت در اتاق بازرگانی'],
                        ],
                    ],
                    [
                        'slug' => 'industrial-permits',
                        'name' => 'مجوزهای صنعتی و تأسیس واحد تولیدی',
                        'description' => 'خدمات مربوط به اخذ مجوزهای لازم برای ایجاد، راه‌اندازی، توسعه یا بهره‌برداری از واحدهای صنعتی و تولیدی.',
                        'seo_title' => 'مجوزهای صنعتی | جواز تأسیس و پروانه بهره‌برداری',
                        'seo_description' => 'راهنمای جواز تأسیس، پروانه بهره‌برداری و مجوزهای توسعه یا انتقال واحدهای صنعتی.',
                        'seo_content' => 'در این بخش، خدمات مجوزهای صنعتی بر اساس مرحله فعالیت واحد تولیدی تفکیک می‌شوند؛ از برنامه‌ریزی برای تأسیس تا بهره‌برداری و توسعه. نوع محصول، ظرفیت، محل استقرار و مرجع تخصصی صادرکننده در تعیین شرایط و مدارک مؤثر است. اطلاعات هر خدمت باید با ضوابط رسمی و به‌روز تطبیق داده شود.',
                        'is_indexable' => true,
                        'children' => [
                            ['slug' => 'industrial-establishment-license', 'name' => 'جواز تأسیس واحد صنعتی'],
                            ['slug' => 'industrial-operation-license', 'name' => 'پروانه بهره‌برداری واحد صنعتی'],
                            ['slug' => 'industrial-expansion-license', 'name' => 'مجوز توسعه و تکمیل واحد صنعتی'],
                            ['slug' => 'industrial-location-change', 'name' => 'مجوز تغییر محل یا انتقال واحد صنعتی'],
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'company-registration',
                'name' => 'ثبت شرکت',
                'children' => [
                    ['slug' => 'company-incorporation', 'name' => 'ثبت و تأسیس شرکت'],
                    ['slug' => 'noncommercial-institutions', 'name' => 'ثبت مؤسسات غیرتجاری'],
                    ['slug' => 'company-amendments', 'name' => 'تغییرات شرکت‌ها و مؤسسات'],
                    ['slug' => 'company-dissolution', 'name' => 'انحلال و تصفیه شرکت'],
                    ['slug' => 'company-branches', 'name' => 'ثبت شعبه و نمایندگی'],
                    ['slug' => 'legal-ledgers', 'name' => 'دریافت دفاتر قانونی و پلمپ دفاتر'],
                    ['slug' => 'other-company-registration', 'name' => 'سایر امور ثبتی شرکت‌ها'],
                ],
            ],
            [
                'slug' => 'registration',
                'name' => 'ثبت برند و مالکیت فکری',
                'children' => [
                    ['slug' => 'trademark', 'name' => 'ثبت علامت تجاری (برند)'],
                    ['slug' => 'trademark-renewal', 'name' => 'تمدید و تجدید ثبت برند'],
                    ['slug' => 'trademark-transfer', 'name' => 'انتقال و تغییرات برند'],
                    ['slug' => 'industrial-design', 'name' => 'ثبت طرح صنعتی'],
                    ['slug' => 'patent-registration', 'name' => 'ثبت اختراع'],
                    ['slug' => 'copyright-registration', 'name' => 'ثبت آثار ادبی و هنری'],
                    ['slug' => 'ip-search', 'name' => 'جست‌وجو و استعلام مالکیت فکری'],
                    ['slug' => 'ip-legal-services', 'name' => 'خدمات حقوقی و پیگیری مالکیت فکری'],
                    ['slug' => 'other-ip-services', 'name' => 'سایر خدمات مالکیت فکری'],
                ],
            ],
            [
                'slug' => 'finance-admin',
                'name' => 'مدارک و تأییدیه‌های مکمل',
                'children' => [
                    ['slug' => 'health-card', 'name' => 'کارت بهداشت'],
                    ['slug' => 'environment-health-approval', 'name' => 'تأییدیه بهداشت محیط'],
                    ['slug' => 'police-places-approval', 'name' => 'تأییدیه پلیس اماکن'],
                    ['slug' => 'trade-rules-certificate', 'name' => 'گواهی احکام تجارت'],
                    ['slug' => 'technical-vocational-certificate', 'name' => 'گواهینامه فنی و حرفه‌ای'],
                    ['slug' => 'standard-mark', 'name' => 'نشان استاندارد'],
                    ['slug' => 'sib-salamat', 'name' => 'سیب سلامت'],
                    ['slug' => 'tax-tracking-code', 'name' => 'تشکیل پرونده و دریافت کد رهگیری مالیاتی'],
                ],
            ],
            [
                'slug' => 'banking-services',
                'name' => 'خدمات بانکی',
                'children' => [
                    ['slug' => 'current-account', 'name' => 'افتتاح حساب جاری و دریافت دسته‌چک'],
                    ['slug' => 'bank-loans', 'name' => 'دریافت تسهیلات بانکی'],
                    ['slug' => 'pos-terminal', 'name' => 'دریافت دستگاه کارت‌خوان (POS)'],
                    ['slug' => 'cashless-terminal', 'name' => 'دریافت دستگاه کش‌لس (Cashless)'],
                ],
            ],
            [
                'slug' => 'contracts',
                'name' => 'خدمات حقوقی و قراردادی',
                'children' => [
                    ['slug' => 'employment-contract', 'name' => 'تنظیم قراردادهای کاری'],
                    ['slug' => 'contractor-contract', 'name' => 'تنظیم قراردادهای پیمانکاری'],
                    ['slug' => 'commercial-contracts', 'name' => 'قراردادهای تجاری و بازرگانی'],
                    ['slug' => 'partnership-contracts', 'name' => 'قراردادهای مشارکت'],
                    ['slug' => 'legal-consulting', 'name' => 'امور حقوقی و مشاوره'],
                    ['slug' => 'tax-insurance-legal', 'name' => 'امور مالیاتی و بیمه‌ای مرتبط'],
                    ['slug' => 'documents-agreements', 'name' => 'تنظیم اسناد و توافق‌نامه‌ها'],
                    ['slug' => 'other-legal-contractual', 'name' => 'سایر خدمات حقوقی و قراردادی'],
                ],
            ],
            [
                'slug' => 'digital-services',
                'name' => 'خدمات اینترنتی و تجاری',
                'children' => [
                    ['slug' => 'internet-business-setup', 'name' => 'ثبت و راه‌اندازی کسب‌وکار اینترنتی'],
                    ['slug' => 'website-design', 'name' => 'طراحی و راه‌اندازی وب‌سایت'],
                    ['slug' => 'domain-hosting', 'name' => 'خدمات دامنه و میزبانی'],
                    ['slug' => 'internet-telephony', 'name' => 'خدمات تلفن و ارتباطات اینترنتی'],
                    ['slug' => 'sms-services', 'name' => 'خدمات پیامکی'],
                    ['slug' => 'ecommerce-sales', 'name' => 'خدمات فروش و تجارت الکترونیک'],
                    ['slug' => 'other-internet-commercial', 'name' => 'سایر خدمات اینترنتی و تجاری'],
                ],
            ],
            [
                'slug' => 'real-estate-services',
                'name' => 'خدمات ملکی و قراردادها',
                'children' => [
                    ['slug' => 'lease-tracking', 'name' => 'تنظیم اجاره‌نامه دارای کد رهگیری'],
                    ['slug' => 'property-sale-agreement', 'name' => 'تنظیم مبایعه‌نامه املاک'],
                    ['slug' => 'lease-renewal-tracking', 'name' => 'تمدید اجاره‌نامه و دریافت کد رهگیری جدید'],
                    ['slug' => 'construction-partnership', 'name' => 'تنظیم قرارداد مشارکت در ساخت'],
                    ['slug' => 'pre-sale-property', 'name' => 'تنظیم قرارداد پیش‌فروش ملک'],
                    ['slug' => 'property-contract-amendment', 'name' => 'تنظیم الحاقیه و اصلاح قراردادهای ملکی'],
                    ['slug' => 'property-contract-termination', 'name' => 'فسخ و اقاله قراردادهای ملکی'],
                    ['slug' => 'property-legal-review', 'name' => 'بررسی و مشاوره حقوقی قراردادهای ملکی'],
                ],
            ],
            [
                'slug' => 'business-development',
                'name' => 'خدمات توسعه کسب‌وکار',
                'children' => [
                    ['slug' => 'accounting-software', 'name' => 'نرم‌افزار حسابداری و مالی'],
                    ['slug' => 'invoicing-sales-management', 'name' => 'صدور فاکتور و مدیریت فروش'],
                    ['slug' => 'payroll-management', 'name' => 'حقوق و دستمزد و مدیریت پرسنل'],
                    ['slug' => 'human-resources', 'name' => 'مدیریت منابع انسانی'],
                    ['slug' => 'contract-management', 'name' => 'مدیریت قراردادها'],
                    ['slug' => 'crm', 'name' => 'مدیریت ارتباط با مشتریان (CRM)'],
                    ['slug' => 'inventory-management', 'name' => 'مدیریت انبار و موجودی کالا'],
                    ['slug' => 'order-purchasing-management', 'name' => 'مدیریت سفارش‌ها و خرید'],
                    ['slug' => 'business-management-reporting', 'name' => 'سیستم مدیریت کسب‌وکار و گزارش‌گیری'],
                    ['slug' => 'other-management-tools', 'name' => 'سایر ابزارها و نرم‌افزارهای مدیریتی'],
                ],
            ],
            [
                'slug' => 'advertising',
                'name' => 'سایر خدمات تخصصی',
                'children' => [
                    ['slug' => 'business-consulting', 'name' => 'مشاوره تخصصی کسب‌وکار'],
                    ['slug' => 'feasibility-study', 'name' => 'تدوین طرح توجیهی و امکان‌سنجی'],
                    ['slug' => 'business-plan', 'name' => 'تهیه طرح کسب‌وکار (Business Plan)'],
                    ['slug' => 'business-valuation', 'name' => 'ارزش‌گذاری کسب‌وکار'],
                    ['slug' => 'investment-services', 'name' => 'خدمات تأمین سرمایه و جذب سرمایه‌گذار'],
                    ['slug' => 'import-export-consulting', 'name' => 'خدمات صادرات و واردات تخصصی'],
                    ['slug' => 'vocational-training', 'name' => 'آموزش و مشاوره تخصصی مشاغل'],
                    ['slug' => 'other-specialized-services', 'name' => 'سایر خدمات قابل ارائه توسط کارگزار'],
                ],
            ],
        ];

        foreach ($tree as $position => $node) {
            $this->storeNode($node, null, $position + 1);
        }

        // Hide provisional home-business and صنفی groupings until each group
        // is reconciled against the official Mojavez catalog. Never expose
        // guessed occupational classifications as official permit data.
        $homeRoot = ServiceCategory::query()->where('slug', 'home-business-permits')->first();
        $tradeRoot = ServiceCategory::query()->where('slug', 'trade-business-license')->first();
        foreach ([$homeRoot, $tradeRoot] as $provisionalRoot) {
            if ($provisionalRoot !== null) {
                ServiceCategory::query()
                    ->where('parent_id', $provisionalRoot->id)
                    ->update(['is_active' => false, 'is_indexable' => false]);
            }
        }

        // Keep the original seeded service offerings and their stable slugs.
        // Existing rows are updated in place, never deleted or recreated.
        $serviceDefinitions = [
            ['جواز کسب صنفی', 'business-license', 'بررسی شرایط و پیگیری فرایند دریافت جواز کسب صنفی برای فعالیت انتخاب‌شده.', 'trade-business-license'],
            ['کارت بازرگانی اشخاص حقیقی', 'commercial-card-natural-person', 'بررسی شرایط و پیگیری تشکیل پرونده صدور کارت بازرگانی برای شخص حقیقی.', 'commercial-card-natural-person'],
            ['کارت بازرگانی اشخاص حقوقی', 'commercial-card-legal-person', 'بررسی شرایط و پیگیری تشکیل پرونده صدور کارت بازرگانی برای شخص حقوقی.', 'commercial-card-legal-person'],
            ['تمدید کارت بازرگانی', 'commercial-card-renewal', 'بررسی شرایط و پیگیری تمدید کارت بازرگانی.', 'commercial-card-renewal'],
            ['عضویت در اتاق بازرگانی', 'chamber-of-commerce-membership', 'راهنمایی و پیگیری فرایند عضویت در اتاق بازرگانی.', 'chamber-of-commerce-membership'],
            ['جواز تأسیس واحد صنعتی', 'industrial-establishment-license', 'بررسی شرایط و پیگیری درخواست جواز تأسیس واحد صنعتی.', 'industrial-establishment-license'],
            ['پروانه بهره‌برداری واحد صنعتی', 'industrial-operation-license', 'بررسی شرایط و پیگیری پروانه بهره‌برداری واحد صنعتی.', 'industrial-operation-license'],
            ['مجوز توسعه و تکمیل واحد صنعتی', 'industrial-expansion-license', 'بررسی شرایط و پیگیری مجوز توسعه یا تکمیل واحد صنعتی.', 'industrial-expansion-license'],
            ['مجوز تغییر محل یا انتقال واحد صنعتی', 'industrial-location-change', 'بررسی شرایط و پیگیری مجوز تغییر محل یا انتقال واحد صنعتی.', 'industrial-location-change'],
            ['کارت بهداشت', 'health-card', 'راهنمایی درباره مدارک و مراحل دریافت کارت بهداشت.', 'health-card'],
            ['نشان استاندارد', 'standard-mark', 'راهنمایی و پیگیری درخواست نشان استاندارد.', 'standard-mark'],
            ['سیب سلامت', 'sib-salamat', 'راهنمایی و پیگیری فرایندهای مرتبط با سیب سلامت.', 'sib-salamat'],
            ['ثبت برند و علامت تجاری', 'trademark-registration', 'بررسی اولیه و پیگیری مراحل ثبت علامت تجاری.', 'trademark'],
            ['ثبت طرح صنعتی', 'industrial-design-registration', 'راهنمایی درباره ثبت طرح صنعتی و مدارک موردنیاز.', 'industrial-design'],
            ['اینماد و راه‌اندازی فروشگاه اینترنتی', 'enamad-online-store', 'راهنمایی برای اینماد، وب‌سایت و آماده‌سازی فروشگاه اینترنتی.', 'internet-business-setup'],
            ['راه‌اندازی درگاه پرداخت', 'payment-gateway', 'پیگیری مراحل آماده‌سازی درگاه پرداخت متناسب با شرایط کسب‌وکار.', 'ecommerce-sales'],
            ['تلفن اینترنتی', 'internet-phone', 'راهنمایی و پیگیری راه‌اندازی خط تلفن اینترنتی.', 'internet-telephony'],
            ['پنل پیامک انبوه', 'bulk-sms-panel', 'راهنمایی برای تهیه و راه‌اندازی پنل پیامک کسب‌وکار.', 'sms-services'],
            ['تشکیل پرونده مالیاتی', 'tax-file', 'راهنمایی و پیگیری تشکیل پرونده و دریافت کدهای مالیاتی.', 'tax-tracking-code'],
            ['کد رهگیری اجاره‌نامه', 'lease-tracking-code', 'راهنمایی درباره ثبت قرارداد اجاره و دریافت کد رهگیری.', 'lease-tracking'],
            ['افتتاح حساب جاری', 'current-account-opening', 'بررسی شرایط و مدارک افتتاح حساب جاری کسب‌وکار.', 'current-account'],
            ['قرارداد استخدام', 'employment-contract', 'تهیه پیش‌نویس قرارداد استخدام متناسب با اطلاعات طرفین.', 'employment-contract'],
            ['قرارداد پیمانکاری', 'contractor-agreement', 'تهیه پیش‌نویس قرارداد پیمانکاری بر اساس شرح کار و توافق طرفین.', 'contractor-contract'],
            ['ساخت تیزر تبلیغاتی', 'advertising-video', 'طراحی و تولید تیزر معرفی محصول یا کسب‌وکار.', 'other-specialized-services'],
        ];

        foreach ($serviceDefinitions as $position => [$title, $slug, $description, $categorySlug]) {
            $category = ServiceCategory::query()->where('slug', $categorySlug)->firstOrFail();
            $cursor = $category;
            $belongsToPermitCatalog = false;
            while ($cursor !== null) {
                if ($cursor->slug === 'licenses') {
                    $belongsToPermitCatalog = true;
                    break;
                }
                $cursor = $cursor->parent;
            }

            Service::updateOrCreate(
                ['slug' => $slug],
                [
                    'category_id' => $category->id,
                    'title' => $title,
                    'description' => $description,
                    'requirements' => [],
                    'estimated_days' => null,
                    'base_price' => null,
                    'is_active' => ! $belongsToPermitCatalog,
                    'sort_order' => $position + 1,
                ],
            );
        }

    }


    /**
     * @param array<string, mixed> $node
     * @return array<string, ServiceCategory>
     */
    private function storeNode(array $node, ?int $parentId, int $sortOrder): array
    {
        $category = ServiceCategory::updateOrCreate(
            ['slug' => $node['slug']],
            [
                'parent_id' => $parentId,
                'name' => $node['name'],
                'description' => $node['description'] ?? null,
                'seo_title' => $node['seo_title'] ?? null,
                'seo_description' => $node['seo_description'] ?? null,
                'seo_content' => $node['seo_content'] ?? null,
                'is_indexable' => $node['is_indexable'] ?? false,
                'is_active' => true,
                'sort_order' => $sortOrder,
            ],
        );

        $stored = [$category->slug => $category];
        foreach (($node['children'] ?? []) as $position => $child) {
            $stored += $this->storeNode($child, (int) $category->id, $position + 1);
        }

        return $stored;
    }
}
