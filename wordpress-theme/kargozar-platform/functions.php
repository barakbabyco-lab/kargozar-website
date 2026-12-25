<?php
if (!defined('ABSPATH')) { exit; }

function kargozar_platform_setup() {
    load_theme_textdomain('kargozar-platform', get_template_directory() . '/languages');
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo', array('height' => 80, 'width' => 220, 'flex-height' => true, 'flex-width' => true));
    add_theme_support('html5', array('search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script'));
    add_theme_support('responsive-embeds');
    add_theme_support('woocommerce');
    add_theme_support('wc-product-gallery-zoom');
    add_theme_support('wc-product-gallery-lightbox');
    add_theme_support('wc-product-gallery-slider');
    register_nav_menus(array(
        'primary' => __('منوی اصلی', 'kargozar-platform'),
        'footer' => __('منوی پایین صفحه', 'kargozar-platform'),
    ));
}
add_action('after_setup_theme', 'kargozar_platform_setup');

function kargozar_platform_assets() {
    $style_file = get_stylesheet_directory() . '/style.css';
    $style_version = file_exists($style_file) ? (string) filemtime($style_file) : (string) wp_get_theme()->get('Version');
    wp_enqueue_style('kargozar-platform-style', get_stylesheet_uri(), array(), $style_version);
    $kg_page_slug = isset($_GET['pagename']) && is_string($_GET['pagename']) ? sanitize_title(wp_unslash($_GET['pagename'])) : '';
    $kg_is_documents_page = is_page('documents') || $kg_page_slug === 'documents';
    $kg_is_customer_info_page = is_page('customer-info') || $kg_page_slug === 'customer-info';
    $kg_is_identity_verification_page = is_page('identity-verification') || $kg_page_slug === 'identity-verification';
    $kg_script_dependencies = array();
    if ($kg_is_documents_page) {
        wp_enqueue_style('kg-cropperjs', 'https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css', array(), '1.6.2');
        wp_enqueue_script('kg-cropperjs', 'https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js', array(), '1.6.2', true);
        $kg_script_dependencies[] = 'kg-cropperjs';
    }
    $kg_script_file = get_template_directory() . '/assets/js/theme.js';
    $kg_script_version = file_exists($kg_script_file) ? (string) filemtime($kg_script_file) : (string) wp_get_theme()->get('Version');
    wp_enqueue_script('kargozar-platform-script', get_template_directory_uri() . '/assets/js/theme.js', $kg_script_dependencies, $kg_script_version, true);
    if (is_front_page() || is_home() || $kg_page_slug === 'account' || is_page('account') || $kg_is_customer_info_page || $kg_is_documents_page || $kg_is_identity_verification_page) {
        wp_localize_script('kargozar-platform-script', 'KG_ACCOUNT_CONFIG', array(
            'apiBase' => 'https://api.barakmod.ir/api/v1',
            'tokenKey' => 'kg_customer_access_token',
        ));
    }
}
add_action('wp_enqueue_scripts', 'kargozar_platform_assets');

/**
 * Redirect retired card-detail pages to their corresponding sections on the
 * current homepage. The cards are now informational tiles, not child pages.
 */
function kargozar_platform_redirect_legacy_pages() {
    $slug = '';
    if (isset($_GET['pagename']) && is_string($_GET['pagename'])) {
        $slug = sanitize_title(wp_unslash($_GET['pagename']));
    }
    if (!$slug) {
        $slug = sanitize_title((string) get_query_var('pagename'));
    }
    if (!$slug && is_page()) {
        $slug = sanitize_title((string) get_post_field('post_name', get_queried_object_id()));
    }
    if (!$slug && !empty($_SERVER['REQUEST_URI'])) {
        $request_path = (string) wp_parse_url(wp_unslash($_SERVER['REQUEST_URI']), PHP_URL_PATH);
        $segments = array_values(array_filter(explode('/', trim($request_path, '/'))));
        if ($segments) { $slug = sanitize_title((string) end($segments)); }
    }

    $destinations = array(
        'identity-verification' => '/#kg-identity-gateways',
        'identity-verification-2' => '/#kg-identity-gateways',
        'website-app-management' => '/#kg-modules-title',
        'marketing-advertising' => '/#kg-design-studio-title',
        'kargozar-packages' => '/#kg-design-studio-title',
        'design-studio' => '/#kg-design-studio-title',
        'business-companion' => '/#kg-modules-title',
        'services' => '/#kg-services-title',
        'business-permits' => '/#kg-services-title',
        'trade-license' => '/#kg-services-title',
        'home-business-license' => '/#kg-services-title',
        'establishment-license' => '/#kg-services-title',
        'commercial-card' => '/#kg-services-title',
        'brand-ip' => '/#kg-services-title',
        'company-registration' => '/#kg-services-title',
        'documents-certifications' => '/#kg-services-title',
        'banking-services' => '/#kg-services-title',
        'legal-contractual' => '/#kg-services-title',
        'internet-commercial' => '/#kg-services-title',
        'property-contracts' => '/#kg-services-title',
        'business-development' => '/#kg-services-title',
        'other-specialized-services' => '/#kg-services-title',
        'specialized-articles' => '/#kg-knowledge-media',
        'kargozar-academy' => '/#kg-knowledge-media',
        'business-media' => '/#kg-knowledge-media',
        'business-showcase' => '/#kg-knowledge-media',
    );
    if (isset($destinations[$slug])) {
        wp_safe_redirect(home_url($destinations[$slug]), 301);
        exit;
    }
}
add_action('template_redirect', 'kargozar_platform_redirect_legacy_pages', 1);

function kargozar_platform_excerpt_length($length) {
    return 24;
}
add_filter('excerpt_length', 'kargozar_platform_excerpt_length', 999);

function kargozar_platform_excerpt_more($more) {
    return '…';
}
add_filter('excerpt_more', 'kargozar_platform_excerpt_more');

function kargozar_platform_body_classes($classes) {
    $classes[] = 'kg-theme';
    return $classes;
}
add_filter('body_class', 'kargozar_platform_body_classes');

/**
 * Ensure the four primary navigation destinations exist as clean, published pages.
 * Existing pages are preserved; only missing slugs are created.
 */
function kargozar_platform_ensure_primary_pages() {
    $pages = array(
        'account' => 'حساب کاربری',
        'customer-info' => 'اطلاعات کاربری',
        'documents' => 'مدارک و مستندات',
        'knowledge-media' => 'آموزش و دانش کسب‌وکار',
        'login' => 'ورود به حساب کاربری',
        'account-requests' => 'درخواست‌های کاربر',
        'account-support' => 'تماس با پشتیبانی',
        'account-ticket' => 'ثبت تیکت',
        'account-inbox' => 'صندوق پیام‌ها',
        'account-logout' => 'خروج از حساب کاربری',
    );

    foreach ($pages as $slug => $title) {
        $existing = get_page_by_path($slug, OBJECT, 'page');
        if (!$existing) {
            wp_insert_post(array(
                'post_type' => 'page',
                'post_status' => 'publish',
                'post_title' => $title,
                'post_name' => $slug,
                'post_content' => '',
                'comment_status' => 'closed',
                'ping_status' => 'closed',
            ));
        } elseif ($existing->post_status !== 'publish') {
            // Existing draft/private placeholders otherwise cause valid platform
            // destinations to return 404 even though the theme can render them.
            wp_update_post(array('ID' => (int) $existing->ID, 'post_status' => 'publish'));
        }
    }
}
add_action('init', 'kargozar_platform_ensure_primary_pages', 20);

/**
 * Create the dedicated WordPress destinations used by the six module cards.
 * Existing pages are preserved; only missing module routes are created.
 */
function kargozar_platform_ensure_module_pages() {
    $pages = array(
        'accounting-software' => 'نرم‌افزار حسابداری جامع',
        'customer-relationship-management' => 'مدیریت ارتباط با مشتری (CRM)',
        'contract-management' => 'مدیریت قراردادها',
        'point-of-sale' => 'صندوق فروشگاهی (POS)',
        'payroll-software' => 'مدیریت حقوق و دستمزد',
        'product-passport' => 'شناسنامه تولید محصول',
    );

    foreach ($pages as $slug => $title) {
        $existing = get_page_by_path($slug, OBJECT, 'page');
        if (!$existing) {
            wp_insert_post(array(
                'post_type' => 'page',
                'post_status' => 'publish',
                'post_title' => $title,
                'post_name' => $slug,
                'post_content' => '',
                'comment_status' => 'closed',
                'ping_status' => 'closed',
            ));
        } elseif ($existing->post_status !== 'publish') {
            wp_update_post(array('ID' => (int) $existing->ID, 'post_status' => 'publish'));
        }
    }
}
add_action('init', 'kargozar_platform_ensure_module_pages', 21);

/**
 * Keep WooCommerce system pages mapped to dedicated WordPress pages.
 * This prevents the cart/checkout links from resolving to the legacy services
 * layout when WooCommerce page IDs are missing or incorrectly assigned.
 */
function kargozar_platform_ensure_woocommerce_pages() {
    if (!class_exists('WooCommerce')) { return; }

    $pages = array(
        'cart' => array('title' => 'سبد خرید', 'option' => 'woocommerce_cart_page_id', 'shortcode' => '[woocommerce_cart]'),
        'checkout' => array('title' => 'تسویه حساب', 'option' => 'woocommerce_checkout_page_id', 'shortcode' => '[woocommerce_checkout]'),
        'my-account' => array('title' => 'حساب کاربری فروشگاه', 'option' => 'woocommerce_myaccount_page_id', 'shortcode' => '[woocommerce_my_account]'),
    );

    foreach ($pages as $slug => $config) {
        $page = get_page_by_path($slug, OBJECT, 'page');
        if (!$page) {
            $page_id = wp_insert_post(array(
                'post_type' => 'page',
                'post_status' => 'publish',
                'post_title' => $config['title'],
                'post_name' => $slug,
                'post_content' => $config['shortcode'],
                'comment_status' => 'closed',
                'ping_status' => 'closed',
            ), true);
            if (is_wp_error($page_id) || !$page_id) { continue; }
        } else {
            $page_id = (int) $page->ID;
            if (trim((string) $page->post_content) === '') {
                wp_update_post(array('ID' => $page_id, 'post_content' => $config['shortcode']));
            }
        }

        if ((int) get_option($config['option']) !== (int) $page_id) {
            update_option($config['option'], (int) $page_id);
        }
    }
}
add_action('init', 'kargozar_platform_ensure_woocommerce_pages', 30);



/**
 * Shared site-wide banner slider management.
 */
function kg_slider_default_slides() {
    $base = 'https://raw.githubusercontent.com/barakbabyco-lab/kargozar-website/main/mobile/assets/kargozar/';
    $support = home_url('/?pagename=knowledge-media');
    $companion = home_url('/#kg-modules-title');
    $services = home_url('/#kg-services-title');
    return array(
        array('image_id'=>0,'image_url'=>$base.'banner-01-support.webp','url'=>$support,'alt'=>'پشتیبانی کارگزار','new_tab'=>0),
        array('image_id'=>0,'image_url'=>$base.'banner-02-business-solutions.webp','url'=>$companion,'alt'=>'راهکارهای کسب‌وکار','new_tab'=>0),
        array('image_id'=>0,'image_url'=>$base.'banner-03-packages.webp','url'=>$companion.'#packages','alt'=>'خدمات و راهکارهای کارگزار','new_tab'=>0),
        array('image_id'=>0,'image_url'=>$base.'banner-04-free-consultation.webp','url'=>$support,'alt'=>'مشاوره رایگان','new_tab'=>0),
        array('image_id'=>0,'image_url'=>$base.'banner-05-services.webp','url'=>$services,'alt'=>'خدمات کارگزار','new_tab'=>0),
    );
}

function kg_slider_get_settings() {
    $saved = get_option('kg_shared_banner_slider', array());
    if (!is_array($saved) || !array_key_exists('slides',$saved) || !is_array($saved['slides'])) {
        return array('slides'=>kg_slider_default_slides(),'autoplay'=>1,'interval'=>5);
    }
    return array(
        'slides'=>$saved['slides'],
        'autoplay'=>!empty($saved['autoplay']) ? 1 : 0,
        'interval'=>isset($saved['interval']) ? max(2,min(20,absint($saved['interval']))) : 5,
    );
}

function kg_slider_admin_menu() {
    add_menu_page('مدیریت اسلایدر تصاویر','اسلایدر تصاویر','manage_options','kg-shared-slider','kg_slider_admin_page','dashicons-images-alt2',58);
}
add_action('admin_menu','kg_slider_admin_menu');

function kg_slider_admin_assets($hook) {
    if ($hook !== 'toplevel_page_kg-shared-slider') { return; }
    wp_enqueue_media();
    wp_enqueue_script('jquery-ui-sortable');
}
add_action('admin_enqueue_scripts','kg_slider_admin_assets');

function kg_slider_page_visibility_settings() {
    $saved = get_option('kg_shared_slider_page_visibility', array());
    if (!is_array($saved)) { $saved = array(); }
    return array(
        'pages' => isset($saved['pages']) && is_array($saved['pages']) ? $saved['pages'] : array(),
        'default_new' => array_key_exists('default_new', $saved) ? !empty($saved['default_new']) : 1,
    );
}

function kg_slider_is_enabled_on_current_page() {
    $page_id = absint(get_queried_object_id());
    if (!$page_id) { return !is_page() ? true : (bool) kg_slider_page_visibility_settings()['default_new']; }
    $visibility = kg_slider_page_visibility_settings();
    if (array_key_exists((string)$page_id, $visibility['pages'])) {
        return !empty($visibility['pages'][(string)$page_id]);
    }
    return !empty($visibility['default_new']);
}

function kg_slider_admin_page() {
    if (!current_user_can('manage_options')) { return; }
    $settings = kg_slider_get_settings();
    $visibility = kg_slider_page_visibility_settings();
    $managed_pages = get_pages(array('sort_column'=>'menu_order,post_title','sort_order'=>'ASC','post_status'=>array('publish','draft','private','pending')));

    ?>
    <div class="wrap kg-slider-admin" dir="rtl">
      <h1>مدیریت اسلایدر تصاویر</h1>
      <?php if (isset($_GET['updated']) && $_GET['updated'] === '1') : ?><div class="notice notice-success is-dismissible"><p>تنظیمات اسلایدر ذخیره شد.</p></div><?php endif; ?>
      <p>این اسلایدر در بالای تمام صفحات اصلی سایت نمایش داده می‌شود. ترتیب کارت‌ها را با کشیدن و رهاکردن تغییر دهید.</p>
      <form id="kg-slider-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php wp_nonce_field('kg_save_shared_slider','kg_slider_nonce'); ?>
        <input type="hidden" name="action" value="kg_save_shared_slider">
        <section class="kg-page-visibility">
          <h2>نمایش اسلایدر در صفحات</h2>
          <p>برای هر صفحه جداگانه تعیین کنید اسلایدر نمایش داده شود یا نه. صفحات جدید از تنظیم پیش‌فرض زیر پیروی می‌کنند.</p>
          <label class="kg-new-page-default"><input type="checkbox" name="default_new_pages" value="1" <?php checked($visibility['default_new'],1); ?>> اسلایدر به‌صورت پیش‌فرض در صفحات جدید فعال باشد</label>
          <div class="kg-page-visibility-grid">
          <?php foreach ($managed_pages as $managed_page) :
            $managed_id = (string)$managed_page->ID;
            $page_enabled = array_key_exists($managed_id,$visibility['pages']) ? !empty($visibility['pages'][$managed_id]) : !empty($visibility['default_new']);
          ?>
            <label><input type="checkbox" name="enabled_pages[]" value="<?php echo esc_attr($managed_id); ?>" <?php checked($page_enabled); ?>> <span><?php echo esc_html($managed_page->post_title ?: 'بدون عنوان'); ?></span> <small><?php echo esc_html($managed_page->post_name); ?></small></label>
          <?php endforeach; ?>
          </div>
        </section>
        <div class="kg-slider-toolbar">
          <label><input type="checkbox" name="autoplay" value="1" <?php checked($settings['autoplay'],1); ?>> پخش خودکار اسلایدها</label>
          <label>مدت نمایش هر تصویر (ثانیه)
            <input type="number" name="interval" min="2" max="20" value="<?php echo esc_attr($settings['interval']); ?>" style="width:78px">
          </label>
          <button type="button" class="button button-secondary" id="kg-add-slide">افزودن تصویر</button>
        </div>
        <div id="kg-slide-list">
          <?php foreach ($settings['slides'] as $slide_index => $slide) :
            $image_id = isset($slide['image_id']) ? absint($slide['image_id']) : 0;
            $image_url = $image_id ? wp_get_attachment_image_url($image_id,'large') : (isset($slide['image_url']) ? esc_url($slide['image_url']) : '');
            if (!$image_url && $image_id) { $image_url = wp_get_attachment_url($image_id); }
            $link = isset($slide['url']) ? $slide['url'] : '';
            $alt = isset($slide['alt']) ? $slide['alt'] : '';
            $new_tab = !empty($slide['new_tab']);
          ?>
          <div class="kg-slide-card">
            <div class="kg-slide-top"><strong class="kg-slide-drag">⠿ جابه‌جایی</strong><button type="button" class="button-link-delete kg-remove-slide">حذف تصویر</button></div>
            <div class="kg-slide-fields">
              <div class="kg-slide-image">
                <img class="kg-slide-preview" src="<?php echo esc_url($image_url); ?>" alt="">
                <input type="hidden" class="kg-image-id" name="slides[<?php echo esc_attr($slide_index); ?>][image_id]" value="<?php echo esc_attr($image_id); ?>">
                <input type="hidden" class="kg-image-url" name="slides[<?php echo esc_attr($slide_index); ?>][image_url]" value="<?php echo esc_attr(!$image_id ? $image_url : ''); ?>">
                <button type="button" class="button kg-select-image">انتخاب یا تغییر تصویر</button>
              </div>
              <div class="kg-slide-meta">
                <label>لینک مقصد تصویر
                  <input type="text" name="slides[<?php echo esc_attr($slide_index); ?>][url]" class="large-text kg-slide-url" value="<?php echo esc_attr($link); ?>" placeholder="https://example.com یا #services">
                </label>
                <label>متن جایگزین تصویر (برای دسترس‌پذیری و سئو)
                  <input type="text" name="slides[<?php echo esc_attr($slide_index); ?>][alt]" class="large-text kg-slide-alt" value="<?php echo esc_attr($alt); ?>">
                </label>
                <label><input type="checkbox" class="kg-slide-newtab" name="slides[<?php echo esc_attr($slide_index); ?>][new_tab]" value="1" <?php checked($new_tab); ?>> باز شدن لینک در زبانه جدید</label>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <p class="submit"><button type="submit" class="button button-primary button-large">ذخیره تغییرات اسلایدر</button></p>
      </form>
      <p class="description">تصویر بدون لینک نیز قابل نمایش است. برای لینک داخلی می‌توانید از نشانی‌هایی مانند #services یا #support استفاده کنید.</p>
    </div>
    <style>
      .kg-slider-admin{max-width:1050px}.kg-slider-admin>p{font-size:13px}.kg-page-visibility{background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:16px;margin:18px 0}.kg-page-visibility h2{margin-top:0}.kg-new-page-default{display:block;padding:10px;background:#f6f1fa;border-radius:8px;margin:12px 0}.kg-page-visibility-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:8px}.kg-page-visibility-grid label{display:flex;align-items:center;gap:7px;padding:9px;border:1px solid #eee;border-radius:7px}.kg-page-visibility-grid small{margin-right:auto;color:#777;direction:ltr}.kg-slider-toolbar{display:flex;align-items:center;gap:22px;flex-wrap:wrap;background:#fff;border:1px solid #ddd;border-radius:10px;padding:15px;margin:20px 0}.kg-slider-toolbar label{display:flex;align-items:center;gap:8px}.kg-slide-card{background:#fff;border:1px solid #dcdcde;border-radius:12px;padding:14px;margin:12px 0}.kg-slide-top{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}.kg-slide-drag{cursor:move;color:#655b70}.kg-slide-fields{display:grid;grid-template-columns:220px 1fr;gap:18px}.kg-slide-image{display:grid;gap:9px;align-content:start}.kg-slide-preview{width:100%;height:105px;object-fit:cover;border-radius:8px;background:#f1eef4}.kg-slide-meta{display:grid;gap:12px}.kg-slide-meta label{display:grid;gap:5px;font-weight:600}.kg-slide-meta label:last-child{display:block;font-weight:400}.kg-slide-meta input[type=text]{width:100%;max-width:100%}#kg-slide-list .ui-sortable-placeholder{height:160px;border:2px dashed #8c72a8;background:#f7f2fa;visibility:visible!important;border-radius:12px}@media(max-width:650px){.kg-slide-fields{grid-template-columns:1fr}.kg-slide-image{max-width:100%}.kg-slide-preview{height:150px}}
    </style>
    <script>
    jQuery(function($){
      var frame;
      function bindCard(card){
        card.find('.kg-select-image').on('click',function(e){
          e.preventDefault();
          var current=card;
          frame=wp.media({title:'انتخاب تصویر اسلایدر',button:{text:'استفاده از این تصویر'},multiple:false,library:{type:'image'}});
          frame.on('select',function(){
            var item=frame.state().get('selection').first().toJSON();
            var src=(item.sizes&&item.sizes.large)?item.sizes.large.url:item.url;
            current.find('.kg-image-id').val(item.id);
            current.find('.kg-image-url').val('');
            current.find('.kg-slide-preview').attr('src',src);
            if(!current.find('.kg-slide-alt').val()){current.find('.kg-slide-alt').val(item.alt||item.title||'');}
          });
          frame.open();
        });
        card.find('.kg-remove-slide').on('click',function(){card.remove();});
      }
      $('#kg-slide-list .kg-slide-card').each(function(){bindCard($(this));});
      $('#kg-slide-list').sortable({handle:'.kg-slide-drag',placeholder:'ui-sortable-placeholder',forcePlaceholderSize:true});
      $('#kg-slider-form').on('submit',function(){ $('#kg-slide-list .kg-slide-card').each(function(i){ var card=$(this); card.find('.kg-image-id').attr('name','slides['+i+'][image_id]'); card.find('.kg-image-url').attr('name','slides['+i+'][image_url]'); card.find('.kg-slide-url').attr('name','slides['+i+'][url]'); card.find('.kg-slide-alt').attr('name','slides['+i+'][alt]'); card.find('.kg-slide-newtab').attr('name','slides['+i+'][new_tab]'); }); });
      $('#kg-add-slide').on('click',function(){
        var card=$('<div class="kg-slide-card"><div class="kg-slide-top"><strong class="kg-slide-drag">⠿ جابه‌جایی</strong><button type="button" class="button-link-delete kg-remove-slide">حذف تصویر</button></div><div class="kg-slide-fields"><div class="kg-slide-image"><img class="kg-slide-preview" src="" alt=""><input type="hidden" class="kg-image-id" name="slides[][image_id]" value="0"><input type="hidden" class="kg-image-url" name="slides[][image_url]" value=""><button type="button" class="button kg-select-image">انتخاب تصویر</button></div><div class="kg-slide-meta"><label>لینک مقصد تصویر<input type="text" name="slides[][url]" class="large-text kg-slide-url" placeholder="https://example.com یا #services"></label><label>متن جایگزین تصویر<input type="text" name="slides[][alt]" class="large-text kg-slide-alt"></label><label><input type="checkbox" class="kg-slide-newtab" name="slides[][new_tab]" value="1"> باز شدن لینک در زبانه جدید</label></div></div></div>');
        $('#kg-slide-list').append(card);bindCard(card);card.find('.kg-select-image').trigger('click');
      });
    });
    </script>
    <?php
}

function kg_slider_save() {
    if (!current_user_can('manage_options')) { wp_die('دسترسی غیرمجاز'); }
    check_admin_referer('kg_save_shared_slider','kg_slider_nonce');
    $slides = array();
    $incoming = isset($_POST['slides']) && is_array($_POST['slides']) ? wp_unslash($_POST['slides']) : array();
    foreach ($incoming as $slide) {
        if (!is_array($slide)) { continue; }
        $image_id = isset($slide['image_id']) ? absint($slide['image_id']) : 0;
        $image_url = isset($slide['image_url']) ? esc_url_raw($slide['image_url']) : '';
        if ($image_id && get_post_mime_type($image_id) && strpos((string)get_post_mime_type($image_id),'image/') !== 0) { $image_id = 0; }
        if (!$image_id && !$image_url) { continue; }
        $slides[] = array(
            'image_id'=>$image_id,
            'image_url'=>$image_id ? '' : $image_url,
            'url'=>isset($slide['url']) ? esc_url_raw($slide['url']) : '',
            'alt'=>isset($slide['alt']) ? sanitize_text_field($slide['alt']) : '',
            'new_tab'=>!empty($slide['new_tab']) ? 1 : 0,
        );
    }
    $interval = isset($_POST['interval']) ? max(2,min(20,absint($_POST['interval']))) : 5;
    $enabled_pages = isset($_POST['enabled_pages']) && is_array($_POST['enabled_pages']) ? array_map('absint',wp_unslash($_POST['enabled_pages'])) : array();
    $page_visibility = array();
    $all_pages = get_pages(array('sort_column'=>'menu_order,post_title','sort_order'=>'ASC','post_status'=>array('publish','draft','private','pending')));
    foreach ($all_pages as $managed_page) {
        $page_visibility[(string)$managed_page->ID] = in_array((int)$managed_page->ID,$enabled_pages,true) ? 1 : 0;
    }
    update_option('kg_shared_slider_page_visibility',array(
        'pages'=>$page_visibility,
        'default_new'=>!empty($_POST['default_new_pages']) ? 1 : 0,
    ),false);
    update_option('kg_shared_banner_slider',array(
        'slides'=>$slides,
        'autoplay'=>!empty($_POST['autoplay']) ? 1 : 0,
        'interval'=>$interval,
    ),false);
    wp_safe_redirect(add_query_arg(array('page'=>'kg-shared-slider','updated'=>'1'),admin_url('admin.php')));
    exit;
}
add_action('admin_post_kg_save_shared_slider','kg_slider_save');

function kg_slider_render_shared_banner() {
    if (!kg_slider_is_enabled_on_current_page()) { return; }
    $settings = kg_slider_get_settings();
    $slides = is_array($settings['slides']) ? $settings['slides'] : array();
    $slides = array_values(array_filter($slides,function($slide){
        if (!is_array($slide)) { return false; }
        $id = isset($slide['image_id']) ? absint($slide['image_id']) : 0;
        return ($id && wp_get_attachment_url($id)) || !empty($slide['image_url']);
    }));
    if (!$slides) { return; }
    echo '<section class="banner-box" aria-label="بنرهای کارگزار" data-autoplay="'.esc_attr($settings['autoplay']).'" data-interval="'.esc_attr($settings['interval']).'">';
    foreach ($slides as $index=>$slide) {
        $image_id = isset($slide['image_id']) ? absint($slide['image_id']) : 0;
        $image_url = $image_id ? wp_get_attachment_image_url($image_id,'full') : (isset($slide['image_url']) ? $slide['image_url'] : '');
        if (!$image_url && $image_id) { $image_url = wp_get_attachment_url($image_id); }
        if (!$image_url) { continue; }
        $alt = isset($slide['alt']) ? $slide['alt'] : '';
        $url = isset($slide['url']) ? trim($slide['url']) : '';
        $target = !empty($slide['new_tab']) ? ' target="_blank" rel="noopener noreferrer"' : '';
        $safe_href = preg_match('/^#[A-Za-z0-9_-]+$/', $url) ? $url : esc_url($url);
        echo '<div class="banner-slide'.($index===0?' active':'').'">';
        if ($url) { echo '<a class="banner-slide-link" href="'.esc_attr($safe_href).'"'.$target.'>'; }
        echo '<img src="'.esc_url($image_url).'" alt="'.esc_attr($alt).'" loading="'.($index===0?'eager':'lazy').'"'.($index===0?' fetchpriority="high"':'').'>';
        if ($url) { echo '</a>'; }
        echo '</div>';
    }
    if (count($slides)>1) {
        echo '<div class="banner-dots" aria-label="انتخاب اسلاید">';
        foreach ($slides as $index=>$slide) { echo '<button type="button" class="'.($index===0?'active':'').'" aria-label="نمایش اسلاید '.esc_attr($index+1).'"></button>'; }
        echo '</div>';
    }
    echo '</section>';
}


/**
 * Editable animated text strip shown below the shared banner.
 */
function kg_marquee_default_settings() {
    return array(
        'enabled' => 1,
        'messages' => array('کارگزار؛ همراه مطمئن کسب‌وکار شما', 'با کارگزار، از ایده تا توسعه'),
        'duration' => 23,
    );
}

function kg_marquee_get_settings() {
    $saved = get_option('kg_animated_marquee', array());
    $defaults = kg_marquee_default_settings();
    if (!is_array($saved)) { $saved = array(); }
    $messages = isset($saved['messages']) && is_array($saved['messages']) ? $saved['messages'] : $defaults['messages'];
    $messages = array_values(array_filter(array_map('sanitize_text_field', $messages), function($message) {
        return trim($message) !== '';
    }));
    return array(
        'enabled' => array_key_exists('enabled', $saved) ? !empty($saved['enabled']) : 1,
        'messages' => $messages,
        'duration' => isset($saved['duration']) ? max(10, min(60, absint($saved['duration']))) : $defaults['duration'],
    );
}

function kg_marquee_admin_menu() {
    add_menu_page('مدیریت نوار متحرک', 'نوار متحرک', 'manage_options', 'kg-animated-marquee', 'kg_marquee_admin_page', 'dashicons-format-status', 59);
}
add_action('admin_menu', 'kg_marquee_admin_menu');

function kg_marquee_admin_page() {
    if (!current_user_can('manage_options')) { return; }
    $settings = kg_marquee_get_settings();
    ?>
    <div class="wrap" dir="rtl" style="max-width:900px">
      <h1>مدیریت نوار متنی متحرک</h1>
      <?php if (isset($_GET['updated']) && $_GET['updated'] === '1') : ?><div class="notice notice-success is-dismissible"><p>تنظیمات نوار متحرک ذخیره شد.</p></div><?php endif; ?>
      <p>هر پیام را در یک خط جداگانه بنویسید. ترتیب خط‌ها همان ترتیب نمایش پیام‌ها در نوار است.</p>
      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="background:#fff;border:1px solid #ddd;border-radius:12px;padding:20px">
        <?php wp_nonce_field('kg_save_animated_marquee', 'kg_marquee_nonce'); ?>
        <input type="hidden" name="action" value="kg_save_animated_marquee">
        <p><label><input type="checkbox" name="enabled" value="1" <?php checked($settings['enabled']); ?>> نمایش نوار متحرک در سایت فعال باشد</label></p>
        <p><label for="kg-marquee-messages"><strong>متن‌های نوار</strong></label></p>
        <textarea id="kg-marquee-messages" name="messages" rows="8" class="large-text" style="max-width:100%;direction:rtl" placeholder="هر پیام در یک خط"><?php echo esc_textarea(implode("\n", $settings['messages'])); ?></textarea>
        <p class="description">برای حذف یک پیام، همان خط را پاک کنید. برای افزودن پیام، یک خط جدید بنویسید.</p>
        <p><label for="kg-marquee-duration"><strong>مدت زمان یک دور حرکت (ثانیه)</strong></label><br>
          <input id="kg-marquee-duration" type="number" name="duration" min="10" max="60" value="<?php echo esc_attr($settings['duration']); ?>" style="width:100px">
          <span class="description">عدد کمتر = حرکت سریع‌تر؛ عدد بیشتر = حرکت آهسته‌تر. بازه مجاز: ۱۰ تا ۶۰ ثانیه.</span>
        </p>
        <p class="submit"><button type="submit" class="button button-primary button-large">ذخیره تنظیمات نوار</button></p>
      </form>
    </div>
    <?php
}

function kg_marquee_save() {
    if (!current_user_can('manage_options')) { wp_die('دسترسی غیرمجاز'); }
    check_admin_referer('kg_save_animated_marquee', 'kg_marquee_nonce');
    $raw = isset($_POST['messages']) ? wp_unslash($_POST['messages']) : '';
    $lines = preg_split('/\r\n|\r|\n/', (string) $raw);
    $messages = array();
    foreach ($lines as $line) {
        $line = sanitize_text_field($line);
        if (trim($line) !== '') { $messages[] = $line; }
        if (count($messages) >= 12) { break; }
    }
    $duration = isset($_POST['duration']) ? max(10, min(60, absint($_POST['duration']))) : 23;
    update_option('kg_animated_marquee', array(
        'enabled' => !empty($_POST['enabled']) ? 1 : 0,
        'messages' => $messages,
        'duration' => $duration,
    ), false);
    wp_safe_redirect(add_query_arg(array('page' => 'kg-animated-marquee', 'updated' => '1'), admin_url('admin.php')));
    exit;
}
add_action('admin_post_kg_save_animated_marquee', 'kg_marquee_save');

function kg_marquee_render() {
    $settings = kg_marquee_get_settings();
    if (empty($settings['enabled']) || empty($settings['messages'])) { return; }
    $logo = 'https://raw.githubusercontent.com/barakbabyco-lab/kargozar-website/main/backend/public/kargozar-logo-transparent.svg';
    echo '<div class="brand-marquee" role="region" aria-label="پیام‌های کارگزار">';
    echo '<div class="brand-marquee-track" style="--kg-marquee-duration:' . esc_attr($settings['duration']) . 's">';
    for ($copy = 0; $copy < 2; $copy++) {
        foreach ($settings['messages'] as $message) {
            echo '<div class="brand-marquee-unit"' . ($copy ? ' aria-hidden="true"' : '') . '><img class="brand-marquee-logo" src="' . esc_url($logo) . '" alt=""><span class="brand-marquee-slogan">' . esc_html($message) . '</span></div>';
        }
    }
    echo '</div></div>';
}


/**
 * Official permit catalogue schema and search API.
 * The catalogue is populated only from verified official source records.
 */
function kg_permit_catalog_tables() {
    global $wpdb;
    return array(
        'permits' => $wpdb->prefix . 'kg_permits',
        'terms'   => $wpdb->prefix . 'kg_permit_terms',
    );
}

function kg_permit_catalog_install() {
    $installed = get_option('kg_permit_catalog_schema_version', '');
    if ($installed === '1.0.0') { return; }
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $tables = kg_permit_catalog_tables();
    $charset = $wpdb->get_charset_collate();
    $sql_permits = "CREATE TABLE {$tables['permits']} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        source_id varchar(190) NOT NULL,
        official_title text NOT NULL,
        normalized_title text NOT NULL,
        official_group varchar(190) NOT NULL DEFAULT '',
        display_group varchar(40) NOT NULL DEFAULT '',
        activity_type varchar(100) NOT NULL DEFAULT '',
        activity_scope text NULL,
        sub_activity text NULL,
        issuing_authority varchar(255) NOT NULL DEFAULT '',
        source_url text NULL,
        source_updated_at datetime NULL,
        source_payload longtext NULL,
        is_active tinyint(1) NOT NULL DEFAULT 1,
        imported_at datetime NOT NULL,
        updated_at datetime NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY source_id (source_id),
        KEY display_group (display_group),
        KEY is_active (is_active)
    ) $charset;";
    $sql_terms = "CREATE TABLE {$tables['terms']} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        permit_id bigint(20) unsigned NOT NULL,
        term varchar(255) NOT NULL,
        normalized_term varchar(255) NOT NULL,
        term_type varchar(40) NOT NULL DEFAULT 'synonym',
        locale varchar(12) NOT NULL DEFAULT 'fa',
        PRIMARY KEY  (id),
        KEY permit_id (permit_id),
        KEY normalized_term (normalized_term(191)),
        KEY term_type (term_type)
    ) $charset;";
    dbDelta($sql_permits);
    dbDelta($sql_terms);
    update_option('kg_permit_catalog_schema_version', '1.0.0', false);
}
add_action('admin_init', 'kg_permit_catalog_install');
add_action('rest_api_init', 'kg_permit_catalog_install', 1);

function kg_permit_normalize_query($value) {
    $value = (string) $value;
    $value = str_replace(array('ي','ى','ك','ۀ','ة','ؤ','إ','أ'), array('ی','ی','ک','ه','ه','و','ا','ا'), $value);
    $value = str_replace(array("‌", "‏", "‎", "ـ"), ' ', $value);
    $value = preg_replace('/[\\x{200B}-\\x{200F}\\x{FEFF}]/u', ' ', $value);
    $value = preg_replace('/[\\s\\p{P}]+/u', ' ', $value);
    return trim(mb_strtolower($value, 'UTF-8'));
}

function kg_register_permit_catalog_search() {
    register_rest_route('kg/v1', '/permits', array(
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'args' => array('q' => array('required' => true, 'sanitize_callback' => 'sanitize_text_field')),
        'callback' => function ($request) {
            global $wpdb;
            $query = kg_permit_normalize_query($request->get_param('q'));
            $tables = kg_permit_catalog_tables();
            $groups = array('صنفی' => array(), 'خانگی' => array(), 'دستگاهی و صنعتی' => array());
            $total = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$tables['permits']} WHERE is_active = 1");
            $base = array('count'=>0, 'groups'=>$groups, 'catalog_ready'=>$total > 0, 'structure_ready'=>true);
            if (mb_strlen($query, 'UTF-8') < 2) { return rest_ensure_response($base); }

            $tokens = array_values(array_unique(array_filter(explode(' ', $query), function($token) {
                return mb_strlen($token, 'UTF-8') >= 2;
            })));
            if (!$tokens) { return rest_ensure_response($base); }

            $where = array();
            $params = array();
            foreach ($tokens as $token) {
                $like = '%' . $wpdb->esc_like($token) . '%';
                $where[] = "(p.normalized_title LIKE %s OR p.activity_scope LIKE %s OR p.sub_activity LIKE %s OR EXISTS (
                    SELECT 1 FROM {$tables['terms']} t
                    WHERE t.permit_id = p.id AND t.normalized_term LIKE %s
                ))";
                array_push($params, $like, $like, $like, $like);
            }
            $sql = "SELECT p.id,p.official_title,p.official_group,p.display_group,p.activity_type,p.activity_scope,p.sub_activity,p.issuing_authority,p.source_url
                FROM {$tables['permits']} p
                WHERE p.is_active = 1 AND " . implode(' AND ', $where) . "
                ORDER BY CASE WHEN p.normalized_title = %s THEN 0 WHEN p.normalized_title LIKE %s THEN 1 ELSE 2 END,
                p.official_title ASC";
            $params[] = $query;
            $params[] = '%' . $wpdb->esc_like($query) . '%';
            $prepared = $wpdb->prepare($sql, $params);
            $records = $wpdb->get_results($prepared, ARRAY_A);
            foreach ((array) $records as $record) {
                $group = (string) $record['display_group'];
                if (!isset($groups[$group])) { continue; }
                $groups[$group][] = array(
                    'id'=>(string)$record['id'],
                    'title'=>(string)$record['official_title'],
                    'official_group'=>(string)$record['official_group'],
                    'activity_type'=>(string)$record['activity_type'],
                    'activity_scope'=>(string)$record['activity_scope'],
                    'sub_activity'=>(string)$record['sub_activity'],
                    'issuing_authority'=>(string)$record['issuing_authority'],
                    'source_url'=>(string)$record['source_url'],
                );
            }
            $count = 0;
            foreach ($groups as $items) { $count += count($items); }
            return rest_ensure_response(array(
                'count'=>$count, 'groups'=>$groups, 'catalog_ready'=>$total > 0,
                'structure_ready'=>true, 'search_mode'=>'all_terms_synonym_aware'
            ));
        }
    ));
}
add_action('rest_api_init', 'kg_register_permit_catalog_search');
