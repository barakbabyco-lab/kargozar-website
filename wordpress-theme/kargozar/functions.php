<?php
if (!defined('ABSPATH')) exit;

define('KARGOZAR_VERSION', '1.0.4');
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
    $tree = [
      'مجوزهای کسب‌وکار'=>[
        'جواز کسب‌وکار مشاغل خانگی'=>['تولیدی و صنعتی','غذایی و فرآوری محصولات','هنری و صنایع دستی','فرش و بافته‌های سنتی','کشاورزی، دامپروری و شیلات','اداری، رایانه‌ای و دیجیتال','فنی و تخصصی','آموزشی و پژوهشی','خدماتی و خانگی'],
        'جواز کسب‌وکار صنفی'=>['خوراک، مواد غذایی و پذیرایی','فروشگاهی، خرده‌فروشی و توزیع','تولیدی، کارگاهی و ساخت','فنی، تعمیراتی و خدمات تخصصی','خدمات عمومی و شخصی','حمل‌ونقل و خدمات وابسته'],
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
        $found_root=get_posts(['post_type'=>'kg_service_node','post_status'=>['publish','draft'],'post_parent'=>0,'title'=>$root,'numberposts'=>1]);
        $root_id=$found_root?(int)$found_root[0]->ID:0;
        if ($root_id) wp_update_post(['ID'=>$root_id,'post_status'=>'publish','menu_order'=>$root_order]);
        else $root_id=wp_insert_post(['post_type'=>'kg_service_node','post_status'=>'publish','post_title'=>$root,'menu_order'=>$root_order]);
        if (is_wp_error($root_id) || !$root_id) continue;
        if ($root === 'مجوزهای کسب‌وکار') update_post_meta($root_id,'kg_official_source_url','https://mojavez.ir');
        $child_order = 0;
        foreach ($children as $child=>$grandchildren) {
            $child_order++;
            if (is_int($child)) { $child=$grandchildren; $grandchildren=[]; }
            $found_child=get_posts(['post_type'=>'kg_service_node','post_status'=>['publish','draft'],'post_parent'=>$root_id,'title'=>$child,'numberposts'=>1]);
            $child_id=$found_child?(int)$found_child[0]->ID:0;
            if ($child_id) wp_update_post(['ID'=>$child_id,'post_status'=>'publish','menu_order'=>$child_order]);
            else $child_id=wp_insert_post(['post_type'=>'kg_service_node','post_status'=>'publish','post_title'=>$child,'post_parent'=>$root_id,'menu_order'=>$child_order]);
            if (is_wp_error($child_id) || !$child_id) continue;
            $leaf_order = 0;
            foreach ((array)$grandchildren as $leaf) {
                $leaf_order++;
                $found_leaf=get_posts(['post_type'=>'kg_service_node','post_status'=>['publish','draft'],'post_parent'=>$child_id,'title'=>$leaf,'numberposts'=>1]);
                if ($found_leaf) wp_update_post(['ID'=>(int)$found_leaf[0]->ID,'post_status'=>'publish','menu_order'=>$leaf_order]);
                else wp_insert_post(['post_type'=>'kg_service_node','post_status'=>'publish','post_title'=>$leaf,'post_parent'=>$child_id,'menu_order'=>$leaf_order]);
            }
        }
    }
    update_option('kargozar_service_tree_seeded',1);
    update_option('kargozar_service_tree_version','1.0.3');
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
add_action('init',function(){
    if (get_option('kargozar_service_tree_version')!=='1.0.3') kargozar_seed_service_tree();
},30);

function kargozar_service_meta_boxes() {
    add_meta_box('kg_service_source','منبع رسمی و اطلاعات خدمت',function($post){
        wp_nonce_field('kg_service_meta','kg_service_nonce');
        $source=get_post_meta($post->ID,'kg_official_source_url',true);
        $source_name=get_post_meta($post->ID,'kg_official_source_name',true);
        $symbol=get_post_meta($post->ID,'kg_symbol_image',true);
        echo '<p><label>نام مرجع رسمی</label><input class="widefat" name="kg_official_source_name" value="'.esc_attr($source_name).'"></p>';
        echo '<p><label>نشانی صفحه رسمی همان خدمت</label><input class="widefat" type="url" name="kg_official_source_url" value="'.esc_attr($source).'"></p>';
        echo '<p><label>نشانی تصویر نمادین خدمت (در صورت نیاز)</label><input class="widefat" type="url" name="kg_symbol_image" value="'.esc_attr($symbol).'"></p>';
        $license_id=get_post_meta($post->ID,'kg_official_license_id',true);
        $checked_at=get_post_meta($post->ID,'kg_official_checked_at',true);
        $verified=get_post_meta($post->ID,'kg_official_verified',true);
        echo '<p><label>شناسه رسمی مجوز در درگاه</label><input class="widefat" name="kg_official_license_id" value="'.esc_attr($license_id).'"></p>';
        echo '<p><label>تاریخ آخرین بررسی منبع رسمی</label><input class="widefat" type="date" name="kg_official_checked_at" value="'.esc_attr($checked_at).'"></p>';
        echo '<p><label><input type="checkbox" name="kg_official_verified" value="1" '.checked($verified,'1',false).'> اطلاعات این خدمت با صفحه رسمی مرجع تطبیق داده شده است</label></p>
        <p class="description">برای شاخه مجوزهای کسب‌وکار، فقط نشانی صفحه همان مجوز در mojavez.ir قابل تأیید است؛ لینک صفحه اصلی درگاه به‌تنهایی کافی نیست.</p>';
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
    $fields=['kg_official_source_name'=>'text','kg_official_source_url'=>'url','kg_symbol_image'=>'url','kg_official_license_id'=>'text','kg_official_checked_at'=>'text','kg_conditions'=>'textarea','kg_documents'=>'textarea','kg_steps'=>'textarea','kg_cost_time'=>'textarea','kg_issuer'=>'textarea','kg_extra'=>'textarea'];
    foreach($fields as $key=>$type) {
        if (!isset($_POST[$key])) continue;
        $raw=wp_unslash($_POST[$key]);
        $value=$type==='url'?esc_url_raw($raw):($type==='textarea'?sanitize_textarea_field($raw):sanitize_text_field($raw));
        update_post_meta($post_id,$key,$value);
    }
    $verified=isset($_POST['kg_official_verified']) && $_POST['kg_official_verified']==='1';
    $source=get_post_meta($post_id,'kg_official_source_url',true);
    $host=strtolower((string)parse_url($source,PHP_URL_HOST));
    if (kargozar_is_permit_node($post_id) && !in_array($host,['mojavez.ir','www.mojavez.ir'],true)) $verified=false;
    if ($verified && $source!=='') update_post_meta($post_id,'kg_official_verified','1');
    else delete_post_meta($post_id,'kg_official_verified');
}
add_action('save_post_kg_service_node','kargozar_save_service_meta');

function kargozar_page_link($slug) {
    $page=get_page_by_path($slug);
    return $page ? get_permalink($page) : home_url('/'.$slug.'/');
}


/* Customer workspace: requests, profile and private admin-to-customer messages. */
function kargozar_register_customer_content() {
    register_post_type('kg_customer_request', [
        'labels'=>['name'=>'درخواست‌های مشتریان','singular_name'=>'درخواست مشتری','add_new_item'=>'ثبت درخواست مشتری','edit_item'=>'بررسی درخواست مشتری'],
        'public'=>false,'show_ui'=>true,'show_in_menu'=>true,'show_in_rest'=>false,
        'exclude_from_search'=>true,'publicly_queryable'=>false,
        'supports'=>['title','editor','author'],
        'capability_type'=>'post','map_meta_cap'=>true,
        'menu_icon'=>'dashicons-clipboard'
    ]);
    register_post_type('kg_customer_message', [
        'labels'=>['name'=>'پیام‌های مشتریان','singular_name'=>'پیام مشتری','add_new_item'=>'ارسال پیام به مشتری','edit_item'=>'ویرایش پیام مشتری'],
        'public'=>false,'show_ui'=>true,'show_in_menu'=>true,'show_in_rest'=>false,
        'exclude_from_search'=>true,'publicly_queryable'=>false,
        'supports'=>['title','editor'],
        'capability_type'=>'post','map_meta_cap'=>true,
        'menu_icon'=>'dashicons-email-alt'
    ]);
}
add_action('init','kargozar_register_customer_content',20);

function kargozar_customer_message_box() {
    add_meta_box('kg_customer_message_recipient','دریافت‌کننده پیام',function($post){
        wp_nonce_field('kg_customer_message_recipient','kg_customer_message_nonce');
        $email=get_post_meta($post->ID,'kg_recipient_email',true);
        echo '<p><label for="kg_recipient_email">ایمیل حساب مشتری</label></p>';
        echo '<input class="widefat" type="email" id="kg_recipient_email" name="kg_recipient_email" value="'.esc_attr($email).'" required>';
        echo '<p class="description">پیام فقط در فضای اختصاصی همان حساب کاربری نمایش داده می‌شود. برای نمایش پیام، وضعیت نوشته را روی «منتشرشده» قرار دهید.</p>';
    },'kg_customer_message','side','high');
}
add_action('add_meta_boxes_kg_customer_message','kargozar_customer_message_box');

function kargozar_save_customer_message($post_id) {
    if (!isset($_POST['kg_customer_message_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['kg_customer_message_nonce'])),'kg_customer_message_recipient')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post',$post_id)) return;
    $email=isset($_POST['kg_recipient_email'])?sanitize_email(wp_unslash($_POST['kg_recipient_email'])):'';
    $user=$email?get_user_by('email',$email):false;
    if ($user) {
        update_post_meta($post_id,'kg_recipient_user_id',(int)$user->ID);
        update_post_meta($post_id,'kg_recipient_email',$email);
    } else {
        delete_post_meta($post_id,'kg_recipient_user_id');
        update_post_meta($post_id,'kg_recipient_email',$email);
    }
}

add_action('save_post_kg_customer_message','kargozar_save_customer_message');

function kargozar_customer_request_box() {
    add_meta_box('kg_customer_request_info','اطلاعات درخواست و پاسخ کارگزار',function($post){
        wp_nonce_field('kg_customer_request_response','kg_customer_request_response_nonce');
        $service=get_post_meta($post->ID,'kg_requested_service_title',true);
        $response=get_post_meta($post->ID,'kg_admin_response',true);
        $author=get_userdata((int)$post->post_author);
        echo '<p><strong>خدمت انتخاب‌شده:</strong> '.esc_html($service?:'درخواست عمومی').'</p>';
        if($author) {
            echo '<p><strong>مشتری:</strong> '.esc_html($author->display_name).' · '.esc_html($author->user_email).'</p>';
            echo '<p><strong>شماره تماس:</strong> '.esc_html(get_user_meta($author->ID,'kg_phone',true)).'</p>';
        }
        echo '<p><label for="kg_admin_response"><strong>پاسخ کارگزار به مشتری</strong></label></p>';
        echo '<textarea class="widefat" rows="6" id="kg_admin_response" name="kg_admin_response">'.esc_textarea($response).'</textarea>';
        echo '<p class="description">پس از ثبت پاسخ، وضعیت درخواست را «منتشرشده» کنید تا پاسخ در فضای اختصاصی مشتری نمایش داده شود.</p>';
    },'kg_customer_request','normal','high');
}
add_action('add_meta_boxes_kg_customer_request','kargozar_customer_request_box');

function kargozar_save_customer_request_response($post_id) {
    if (!isset($_POST['kg_customer_request_response_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['kg_customer_request_response_nonce'])),'kg_customer_request_response')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post',$post_id)) return;
    $response=isset($_POST['kg_admin_response'])?sanitize_textarea_field(wp_unslash($_POST['kg_admin_response'])):'';
    update_post_meta($post_id,'kg_admin_response',$response);
}
add_action('save_post_kg_customer_request','kargozar_save_customer_request_response');

function kargozar_account_redirect($notice) {
    wp_safe_redirect(add_query_arg('kg_notice',sanitize_key($notice),kargozar_page_link('account')));
    exit;
}

function kargozar_handle_profile_update() {
    if (!is_user_logged_in()) wp_die('برای انجام این عملیات ابتدا وارد حساب شوید.',403);
    check_admin_referer('kg_profile_update');
    $user=wp_get_current_user();
    $first=isset($_POST['first_name'])?sanitize_text_field(wp_unslash($_POST['first_name'])):'';
    $last=isset($_POST['last_name'])?sanitize_text_field(wp_unslash($_POST['last_name'])):'';
    $phone=isset($_POST['kg_phone'])?sanitize_text_field(wp_unslash($_POST['kg_phone'])):'';
    if ($phone!=='' && !preg_match('/^[0-9۰-۹+() -]{8,20}$/u',$phone)) kargozar_account_redirect('invalid-phone');
    update_user_meta($user->ID,'first_name',$first);
    update_user_meta($user->ID,'last_name',$last);
    update_user_meta($user->ID,'kg_phone',$phone);
    $display=trim($first.' '.$last);
    if ($display!=='') wp_update_user(['ID'=>$user->ID,'display_name'=>$display]);
    kargozar_account_redirect('profile-saved');
}
add_action('admin_post_kg_profile_update','kargozar_handle_profile_update');

function kargozar_handle_request_submit() {
    if (!is_user_logged_in()) wp_die('برای ثبت درخواست ابتدا وارد حساب شوید.',403);
    check_admin_referer('kg_customer_request');
    $service_id=isset($_POST['kg_service_id'])?absint($_POST['kg_service_id']):0;
    $service=$service_id?get_post($service_id):null;
    if (!$service || $service->post_type!=='kg_service_node' || $service->post_status!=='publish') kargozar_account_redirect('invalid-service');
    $subject=isset($_POST['kg_request_subject'])?sanitize_text_field(wp_unslash($_POST['kg_request_subject'])):'';
    $details=isset($_POST['kg_request_details'])?sanitize_textarea_field(wp_unslash($_POST['kg_request_details'])):'';
    $subject_length=preg_match_all('/./us',$subject);
    $details_length=preg_match_all('/./us',$details);
    if ($subject_length<3 || $details_length<10) kargozar_account_redirect('incomplete-request');
    $request_id=wp_insert_post([
        'post_type'=>'kg_customer_request','post_status'=>'pending',
        'post_title'=>$subject,'post_content'=>$details,
        'post_author'=>get_current_user_id()
    ],true);
    if (is_wp_error($request_id)) kargozar_account_redirect('request-error');
    update_post_meta($request_id,'kg_requested_service_id',$service_id);
    update_post_meta($request_id,'kg_requested_service_title',get_the_title($service_id));
    update_post_meta($request_id,'kg_request_status_label','در انتظار بررسی');
    kargozar_account_redirect('request-sent');
}
add_action('admin_post_kg_customer_request','kargozar_handle_request_submit');

function kargozar_handle_customer_logout() {
    if (!is_user_logged_in()) kargozar_account_redirect('logged-out');
    check_admin_referer('kg_customer_logout');
    wp_logout();
    kargozar_account_redirect('logged-out');
}
add_action('admin_post_kg_customer_logout','kargozar_handle_customer_logout');

function kargozar_is_permit_node($post_id) {
    $ids=array_merge([(int)$post_id],get_post_ancestors($post_id));
    foreach($ids as $id) {
        $title=get_the_title($id);
        if ($title==='مجوزهای کسب‌وکار') return true;
    }
    return false;
}
