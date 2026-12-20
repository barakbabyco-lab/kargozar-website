<?php
if (!defined('ABSPATH')) exit;

define('KARGOZAR_VERSION', '1.0.2');
define('KARGOZAR_DIR', get_template_directory());
define('KARGOZAR_URI', get_template_directory_uri());

function kargozar_setup() {
    load_theme_textdomain('kargozar', KARGOZAR_DIR . '/languages');
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form','comment-form','comment-list','gallery','caption','style','script']);
    add_theme_support('custom-logo', ['height'=>100,'width'=>320,'flex-height'=>true,'flex-width'=>true]);
    register_nav_menus(['primary'=>__('منوی اصلی','kargozar')]);
}
add_action('after_setup_theme','kargozar_setup');

function kargozar_assets() {
    wp_enqueue_style('kargozar-style', get_stylesheet_uri(), [], KARGOZAR_VERSION);
    wp_enqueue_style('kargozar-app', KARGOZAR_URI.'/assets/css/app.css', ['kargozar-style'], KARGOZAR_VERSION);
    wp_enqueue_script('kargozar-app', KARGOZAR_URI.'/assets/js/app.js', [], KARGOZAR_VERSION, true);
    wp_localize_script('kargozar-app','KargozarData',[
        'home'=>home_url('/'),
        'phone'=>'09360952800',
        'labels'=>['back'=>'بازگشت','loading'=>'در حال بارگذاری']
    ]);
}
add_action('wp_enqueue_scripts','kargozar_assets');

function kargozar_register_service_node() {
    register_post_type('kg_service_node',[
        'labels'=>['name'=>'درخت خدمات','singular_name'=>'گره خدمت','add_new_item'=>'افزودن گزینه خدمات','edit_item'=>'ویرایش گزینه خدمات'],
        'public'=>true,'show_in_rest'=>true,'hierarchical'=>true,
        'has_archive'=>false,'rewrite'=>['slug'=>'service-item','with_front'=>false],
        'supports'=>['title','editor','page-attributes','thumbnail'],
        'menu_icon'=>'dashicons-networking'
    ]);
}
add_action('init','kargozar_register_service_node');

function kargozar_seed_service_tree() {
    if (get_option('kargozar_service_tree_seeded')) return;
    $tree = [
      'مجوزهای کسب‌وکار'=>[
        'جواز کسب‌وکار مشاغل خانگی'=>[],
        'جواز کسب‌وکار صنفی'=>['تولیدی و کارگاهی','تولید محصولات هنری','تولید و عرضه صنایع‌دستی','خدماتی','توزیعی و پخش','فروشگاهی'],
        'جواز کسب‌وکار دستگاهی'=>[],
        'کارت بازرگانی'=>['صدور کارت بازرگانی اشخاص حقیقی','صدور کارت بازرگانی اشخاص حقوقی','تمدید کارت بازرگانی','عضویت در اتاق بازرگانی']
      ],
      'ثبت برند و مالکیت فکری'=>['ثبت علامت تجاری (برند)','تمدید و تجدید ثبت برند','انتقال و تغییرات برند','ثبت طرح صنعتی','ثبت اختراع','ثبت آثار ادبی و هنری','جست‌وجو و استعلام مالکیت فکری','خدمات حقوقی و پیگیری مالکیت فکری','سایر خدمات مالکیت فکری'],
      'ثبت شرکت'=>['ثبت و تأسیس شرکت','ثبت مؤسسات غیرتجاری','تغییرات شرکت‌ها و مؤسسات','انحلال و تصفیه شرکت','ثبت شعبه و نمایندگی','دریافت دفاتر قانونی و پلمپ دفاتر','سایر امور ثبتی شرکت‌ها'],
      'مدارک و تأییدیه‌ها'=>['کارت بهداشت','تأییدیه بهداشت محیط','تأییدیه پلیس اماکن','گواهی احکام تجارت','گواهینامه فنی و حرفه‌ای','نشان استاندارد','سیب سلامت','تشکیل پرونده و دریافت کد رهگیری مالیاتی'],
      'خدمات بانکی'=>['افتتاح حساب جاری و دریافت دسته‌چک','دریافت تسهیلات بانکی','دریافت دستگاه کارت‌خوان (POS)','دریافت دستگاه کش‌لس (Cashless)'],
      'خدمات حقوقی و قراردادی'=>['تنظیم قراردادهای کاری','تنظیم قراردادهای پیمانکاری','قراردادهای تجاری و بازرگانی','قراردادهای مشارکت','امور حقوقی و مشاوره','امور مالیاتی و بیمه‌ای مرتبط','تنظیم اسناد و توافق‌نامه‌ها','سایر خدمات حقوقی و قراردادی'],
      'خدمات اینترنتی و تجاری'=>['ثبت و راه‌اندازی کسب‌وکار اینترنتی','طراحی و راه‌اندازی وب‌سایت','خدمات دامنه و میزبانی','خدمات تلفن و ارتباطات اینترنتی','خدمات پیامکی','خدمات فروش و تجارت الکترونیک','سایر خدمات اینترنتی و تجاری'],
      'خدمات ملکی و قراردادها'=>['تنظیم اجاره‌نامه دارای کد رهگیری','تنظیم مبایعه‌نامه املاک','تمدید اجاره‌نامه و دریافت کد رهگیری جدید','تنظیم قرارداد مشارکت در ساخت','تنظیم قرارداد پیش‌فروش ملک','تنظیم الحاقیه و اصلاح قراردادهای ملکی','فسخ و اقاله قراردادهای ملکی','بررسی و مشاوره حقوقی قراردادهای ملکی'],
      'خدمات توسعه کسب‌وکار'=>['نرم‌افزار حسابداری و مالی','صدور فاکتور و مدیریت فروش','حقوق و دستمزد و مدیریت پرسنل','مدیریت منابع انسانی','مدیریت قراردادها','مدیریت ارتباط با مشتریان (CRM)','مدیریت انبار و موجودی کالا','مدیریت سفارش‌ها و خرید','سیستم مدیریت کسب‌وکار و گزارش‌گیری','سایر ابزارها و نرم‌افزارهای مدیریتی'],
      'سایر خدمات تخصصی'=>['مشاوره تخصصی کسب‌وکار','تدوین طرح توجیهی و امکان‌سنجی','تهیه طرح کسب‌وکار (Business Plan)','ارزش‌گذاری کسب‌وکار','خدمات تأمین سرمایه و جذب سرمایه‌گذار','خدمات صادرات و واردات تخصصی','آموزش و مشاوره تخصصی مشاغل','سایر خدمات قابل ارائه توسط کارگزار']
    ];
    $root_order = 0;
    foreach ($tree as $root=>$children) {
        $root_order++;
        $root_id = wp_insert_post(['post_type'=>'kg_service_node','post_status'=>'publish','post_title'=>$root,'menu_order'=>$root_order]);
        if (is_wp_error($root_id) || !$root_id) continue;
        if ($root === 'مجوزهای کسب‌وکار') update_post_meta($root_id,'kg_official_source_url','https://mojavez.ir');
        $child_order = 0;
        foreach ($children as $child=>$grandchildren) {
            $child_order++;
            if (is_int($child)) { $child=$grandchildren; $grandchildren=[]; }
            $child_id = wp_insert_post(['post_type'=>'kg_service_node','post_status'=>'publish','post_title'=>$child,'post_parent'=>$root_id,'menu_order'=>$child_order]);
            if (is_wp_error($child_id) || !$child_id) continue;
            $leaf_order = 0;
            foreach ((array)$grandchildren as $leaf) {
                $leaf_order++;
                wp_insert_post(['post_type'=>'kg_service_node','post_status'=>'publish','post_title'=>$leaf,'post_parent'=>$child_id,'menu_order'=>$leaf_order]);
            }
        }
    }
    update_option('kargozar_service_tree_seeded',1);
}
function kargozar_create_core_pages() {
    $pages = [
        'account' => 'حساب کاربری من',
        'services' => 'خدمات',
        'business-companion' => 'همراه کسب‌وکار',
        'knowledge-media' => 'دانش، آموزش و رسانه کارگزار'
    ];
    $page_ids = [];
    foreach ($pages as $slug=>$title) {
        $page = get_page_by_path($slug);
        if (!$page) {
            $page_id = wp_insert_post([
                'post_type'=>'page',
                'post_status'=>'publish',
                'post_title'=>$title,
                'post_name'=>$slug,
                'post_content'=>''
            ]);
            if (!is_wp_error($page_id) && $page_id) $page_ids[$slug] = $page_id;
        } else {
            $page_ids[$slug] = $page->ID;
        }
    }

    $child_pages = [
        'knowledge-media' => [
            'articles' => [
                'مقالات و مطالب تخصصی',
                '<p>مقالات تخصصی کارگزار در موضوعات مدیریت کسب‌وکار، قوانین و مقررات، مجوزها، امور مالی و تحولات اقتصادی و تجاری در این بخش منتشر می‌شوند.</p><p>مطالب این بخش به‌صورت موضوعی دسته‌بندی می‌شوند و برای هر مطلب، تاریخ انتشار و منابع مرتبط درج خواهد شد.</p>'
            ],
            'academy' => [
                'آکادمی آموزشی کارگزار',
                '<p>آکادمی کارگزار محل ارائه آموزش‌های متنی، فایل‌های PDF، محتوای صوتی، تصویری و ویدئویی درباره خدمات و ابزارهای مدیریت کسب‌وکار است.</p><p>دوره‌ها و راهنماها بر اساس موضوع و سطح مخاطب دسته‌بندی می‌شوند.</p>'
            ],
            'media' => [
                'رسانه و محتوای کسب‌وکار',
                '<p>پادکست‌ها، کتاب‌های صوتی، کلیپ‌های آموزشی، انیمیشن‌ها و محتوای ویدئویی مرتبط با کسب‌وکار در این بخش قرار می‌گیرند.</p>'
            ],
            'showcase' => [
                'ویترین و تجربه‌های کسب‌وکار',
                '<p>نمونه‌کارها، پروژه‌ها، تجربه‌های اجرایی و ایده‌های توسعه کسب‌وکار در این بخش معرفی می‌شوند.</p>'
            ]
        ],
        'business-companion' => [
            'design-studio' => [
                'استودیو طراحی کارگزار',
                '<p>خدمات طراحی هویت بصری، اقلام تبلیغاتی، بسته‌بندی، لیبل، کاتالوگ و محتوای گرافیکی کسب‌وکار در استودیو طراحی ارائه می‌شود.</p>'
            ],
            'accounting' => [
                'نرم‌افزار حسابداری جامع کارگزار',
                '<p>سامانه حسابداری کارگزار برای ثبت اسناد مالی، مدیریت اشخاص و کالاها، صدور فاکتور، دریافت و پرداخت و گزارش‌گیری مالی طراحی می‌شود.</p>'
            ],
            'crm' => [
                'نرم‌افزار مدیریت مشتریان (CRM)',
                '<p>ابزار مدیریت ارتباط با مشتریان برای نگهداری اطلاعات مخاطبان، سوابق ارتباط، فرصت‌های فروش و پیگیری تعاملات کسب‌وکار در نظر گرفته شده است.</p>'
            ],
            'payroll' => [
                'نرم‌افزار حقوق و دستمزد',
                '<p>ماژول حقوق و دستمزد برای مدیریت اطلاعات پرسنل، محاسبه حقوق و مزایا و تهیه فیش حقوقی و حکم کارگزینی توسعه می‌یابد.</p>'
            ],
            'contracts' => [
                'نرم‌افزار مدیریت قراردادها',
                '<p>این بخش برای سامان‌دهی اطلاعات قراردادها، طرفین، تاریخ‌ها، تعهدات و پیگیری وضعیت قراردادهای کسب‌وکار در نظر گرفته شده است.</p>'
            ],
            'product-profile' => [
                'شناسنامه محصول',
                '<p>شناسنامه محصول برای ثبت و نمایش مشخصات، ویژگی‌ها، اطلاعات تولید و سایر داده‌های موردنیاز معرفی و مدیریت محصولات طراحی می‌شود.</p>'
            ],
            'pos' => [
                'صندوق فروشگاهی',
                '<p>ماژول صندوق فروشگاهی به‌عنوان بخش مستقل توسعه آتی، برای ثبت فروش حضوری و ارتباط با سایر بخش‌های مالی و انبار در نظر گرفته شده است.</p>'
            ],
            'marketing' => [
                'بازاریابی و تبلیغات',
                '<p>این بخش به معرفی راهکارهای بازاریابی، برنامه‌ریزی تبلیغات و تولید محتوای معرفی محصولات و خدمات کسب‌وکار اختصاص دارد.</p>'
            ],
            'specialized-packages' => [
                'پکیج‌های تخصصی کارگزار',
                '<p>راهکارهای تخصصی کارگزار برای نیازهای مشخص کسب‌وکارها در این بخش معرفی می‌شوند. جزئیات و شرایط هر خدمت پیش از ارائه نهایی اعلام خواهد شد.</p>'
            ]
        ]
    ];

    foreach ($child_pages as $parent_slug=>$children) {
        $parent = get_page_by_path($parent_slug);
        if (!$parent) continue;
        foreach ($children as $slug=>$definition) {
            $path = $parent_slug.'/'.$slug;
            if (get_page_by_path($path)) continue;
            wp_insert_post([
                'post_type'=>'page',
                'post_status'=>'publish',
                'post_title'=>$definition[0],
                'post_name'=>$slug,
                'post_parent'=>$parent->ID,
                'post_content'=>$definition[1]
            ]);
        }
    }
}
function kargozar_activate_theme() {
    kargozar_seed_service_tree();
    kargozar_create_core_pages();
    flush_rewrite_rules();
}
add_action('after_switch_theme','kargozar_activate_theme');

function kargozar_service_meta_boxes() {
    add_meta_box('kg_service_source','منبع رسمی و اطلاعات خدمت',function($post){
        wp_nonce_field('kg_service_meta','kg_service_nonce');
        $source=get_post_meta($post->ID,'kg_official_source_url',true);
        $source_name=get_post_meta($post->ID,'kg_official_source_name',true);
        $symbol=get_post_meta($post->ID,'kg_symbol_image',true);
        echo '<p><label>نام مرجع رسمی</label><input class="widefat" name="kg_official_source_name" value="'.esc_attr($source_name).'"></p>';
        echo '<p><label>نشانی صفحه رسمی همان خدمت</label><input class="widefat" type="url" name="kg_official_source_url" value="'.esc_attr($source).'"></p>';
        echo '<p><label>نشانی تصویر نمادین خدمت (در صورت نیاز)</label><input class="widefat" type="url" name="kg_symbol_image" value="'.esc_attr($symbol).'"></p>';
        foreach (['شرایط و پیش‌نیازها'=>'kg_conditions','مدارک موردنیاز'=>'kg_documents','مراحل دریافت'=>'kg_steps','هزینه و زمان'=>'kg_cost_time','مرجع صادرکننده'=>'kg_issuer','توضیحات تکمیلی'=>'kg_extra'] as $label=>$key) {
            $value=get_post_meta($post->ID,$key,true);
            echo '<p><label>'.esc_html($label).'</label><textarea class="widefat" rows="3" name="'.esc_attr($key).'">'.esc_textarea($value).'</textarea></p>';
        }
        echo '<p class="description">اطلاعات باید از مرجع رسمی تعیین‌شده برای همین خدمت وارد شود. فیلد خالی به‌معنی اطلاعات تأییدنشده است.</p>';
    },'kg_service_node','normal','high');
}
add_action('add_meta_boxes','kargozar_service_meta_boxes');

function kargozar_save_service_meta($post_id) {
    if (!isset($_POST['kg_service_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['kg_service_nonce'])),'kg_service_meta')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post',$post_id)) return;
    $fields=['kg_official_source_name'=>'text','kg_official_source_url'=>'url','kg_symbol_image'=>'url','kg_conditions'=>'textarea','kg_documents'=>'textarea','kg_steps'=>'textarea','kg_cost_time'=>'textarea','kg_issuer'=>'textarea','kg_extra'=>'textarea'];
    foreach($fields as $key=>$type) {
        if (!isset($_POST[$key])) continue;
        $raw=wp_unslash($_POST[$key]);
        $value=$type==='url'?esc_url_raw($raw):($type==='textarea'?sanitize_textarea_field($raw):sanitize_text_field($raw));
        update_post_meta($post_id,$key,$value);
    }
}
add_action('save_post_kg_service_node','kargozar_save_service_meta');

function kargozar_page_link($slug) {
    $page=get_page_by_path($slug);
    return $page ? get_permalink($page) : home_url('/'.$slug.'/');
}
