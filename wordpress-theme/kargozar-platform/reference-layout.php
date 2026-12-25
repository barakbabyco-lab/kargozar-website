<?php
if (!defined('ABSPATH')) { exit; }

// WooCommerce's shop page is a product archive, not one of the custom
// slug-driven Kargozar content pages. Render the native WooCommerce loop
// before the legacy slug fallback can incorrectly default to "services".
if (function_exists('is_shop') && is_shop() && function_exists('wc_get_products')) {
    echo '<main id="kg-main" class="kg-content kg-woocommerce-shop"><div class="kg-container">';
    echo '<header class="kg-shop-heading"><h1>فروشگاه خدمات کارگزار</h1><p>خدمات قابل سفارش کارگزار</p></header>';
    $kg_shop_products = wc_get_products(array(
        'status'  => 'publish',
        'limit'   => 24,
        'orderby' => 'date',
        'order'   => 'DESC',
    ));
    if (!empty($kg_shop_products)) {
        echo '<ul class="products columns-3 kg-shop-products">';
        foreach ($kg_shop_products as $kg_shop_product) {
            if (!$kg_shop_product instanceof WC_Product) { continue; }
            $kg_shop_url = $kg_shop_product->get_permalink();
            echo '<li class="product kg-shop-product">';
            echo '<a class="woocommerce-LoopProduct-link woocommerce-loop-product__link" href="' . esc_url($kg_shop_url) . '">';
            echo $kg_shop_product->get_image('woocommerce_thumbnail');
            echo '<h2 class="woocommerce-loop-product__title">' . esc_html($kg_shop_product->get_name()) . '</h2>';
            echo '</a>';
            echo '<span class="price">' . wp_kses_post($kg_shop_product->get_price_html()) . '</span>';
            echo '<a class="button kg-shop-view-product" href="' . esc_url($kg_shop_url) . '">مشاهده و سفارش</a>';
            echo '</li>';
        }
        echo '</ul>';
    } else {
        echo '<p class="woocommerce-info">در حال حاضر محصول منتشرشده‌ای برای نمایش وجود ندارد.</p>';
    }
    echo '</div></main>';
    return;
}
$kg_account_panel_mode = isset($_GET['kg_account_panel']) && (string) $_GET['kg_account_panel'] === '1';
$kg_account_subpage_mode = isset($_GET['kg_account_subpage']) && (string) $_GET['kg_account_subpage'] === '1';
$kg_requested_slug = (isset($_GET['pagename']) && is_string($_GET['pagename'])) ? sanitize_title(wp_unslash($_GET['pagename'])) : get_query_var('pagename');
$kg_page_id_slug = (isset($_GET['page_id']) && is_scalar($_GET['page_id'])) ? get_post_field('post_name', absint($_GET['page_id'])) : '';
$kg_current_slug = get_post_field('post_name', get_queried_object_id());
$kg_slug = sanitize_title($kg_requested_slug ?: ($kg_page_id_slug ?: $kg_current_slug));
if ($kg_slug === 'account-ticket') { $kg_ticket_redirect = home_url('/?pagename=account-inbox'); if ($kg_account_panel_mode) { $kg_ticket_redirect = add_query_arg(array('kg_account_panel'=>'1','kg_account_subpage'=>'1'), $kg_ticket_redirect); } wp_safe_redirect($kg_ticket_redirect, 302); exit; }
if ($kg_slug === 'identity-verification' || $kg_slug === 'identity-verification-2') { wp_safe_redirect(home_url('/#kg-identity-gateways'), 301); exit; }
if (!$kg_slug) { $kg_slug = 'services'; }
$kg_sections = array(
  'services' => '<section class="page active" id="page-services"><span id="services"></span>
  <div class="page-intro kg-services-page-heading"><h1>خدمات</h1></div>
  <div class="icon-list" id="serviceCards">
   <div class="icon-row"><a class="icon-main" href="/?pagename=business-permits"><span class="simple-ico" aria-hidden="true">▣</span><span class="copy"><strong>مجوزهای کسب‌وکار</strong><small>جواز کسب‌وکار صنفی، خانگی و جواز تأسیس و پروانه بهره‌برداری</small></span></a><a class="icon-expand" href="/?pagename=business-permits" aria-label="ورود به مجوزهای کسب‌وکار">‹</a></div>
   <div class="icon-row"><a class="icon-main" href="/?pagename=brand-ip"><span class="simple-ico" aria-hidden="true">✓</span><span class="copy"><strong>ثبت برند و مالکیت فکری</strong><small>ثبت علامت تجاری، اختراع، طرح صنعتی و حقوق آثار</small></span></a><a class="icon-expand" href="/?pagename=brand-ip" aria-label="ورود به ثبت برند و مالکیت فکری">‹</a></div>
   <div class="icon-row"><a class="icon-main" href="/?pagename=company-registration"><span class="simple-ico" aria-hidden="true">▤</span><span class="copy"><strong>ثبت شرکت</strong><small>تأسیس، تغییرات، انحلال و ثبت شعبه</small></span></a><a class="icon-expand" href="/?pagename=company-registration" aria-label="ورود به ثبت شرکت">‹</a></div>
   <div class="icon-row"><a class="icon-main" href="/?pagename=documents-certifications"><span class="simple-ico" aria-hidden="true">▧</span><span class="copy"><strong>مدارک و تأییدیه‌ها</strong><small>بهداشت، استاندارد و تأییدیه‌های تخصصی</small></span></a><a class="icon-expand" href="/?pagename=documents-certifications" aria-label="ورود به مدارک و تأییدیه‌ها">‹</a></div>
   <div class="icon-row"><a class="icon-main" href="/?pagename=banking-services"><span class="simple-ico" aria-hidden="true">▥</span><span class="copy"><strong>خدمات بانکی</strong><small>افتتاح حساب، تسهیلات و تجهیزات پرداخت</small></span></a><a class="icon-expand" href="/?pagename=banking-services" aria-label="ورود به خدمات بانکی">‹</a></div>
   <div class="icon-row"><a class="icon-main" href="/?pagename=legal-contractual"><span class="simple-ico" aria-hidden="true">§</span><span class="copy"><strong>خدمات حقوقی و قراردادی</strong><small>تنظیم قراردادها و امور حقوقی کسب‌وکار</small></span></a><a class="icon-expand" href="/?pagename=legal-contractual" aria-label="ورود به خدمات حقوقی و قراردادی">‹</a></div>
   <div class="icon-row"><a class="icon-main" href="/?pagename=internet-commercial"><span class="simple-ico" aria-hidden="true">⌘</span><span class="copy"><strong>خدمات اینترنتی و تجاری</strong><small>وب‌سایت، دامنه، پیامک و تجارت الکترونیک</small></span></a><a class="icon-expand" href="/?pagename=internet-commercial" aria-label="ورود به خدمات اینترنتی و تجاری">‹</a></div>
   <div class="icon-row"><a class="icon-main" href="/?pagename=property-contracts"><span class="simple-ico" aria-hidden="true">⌂</span><span class="copy"><strong>خدمات ملکی</strong><small>تنظیم قراردادهای خرید و فروش و اجاره، کد رهگیری و خدمات املاک تجاری</small></span></a><a class="icon-expand" href="/?pagename=property-contracts" aria-label="ورود به خدمات ملکی">‹</a></div>
   <div class="icon-row"><a class="icon-main" href="/?pagename=business-development"><span class="simple-ico" aria-hidden="true">↗</span><span class="copy"><strong>توسعه کسب‌وکار</strong><small>راهکارهای مدیریتی و ابزارهای رشد کسب‌وکار</small></span></a><a class="icon-expand" href="/?pagename=business-development" aria-label="ورود به توسعه کسب‌وکار">‹</a></div>
   <div class="icon-row"><a class="icon-main" href="/?pagename=other-specialized-services"><span class="simple-ico" aria-hidden="true">✧</span><span class="copy"><strong>سایر خدمات تخصصی</strong><small>مشاوره، طرح توجیهی و خدمات تخصصی</small></span></a><a class="icon-expand" href="/?pagename=other-specialized-services" aria-label="ورود به سایر خدمات تخصصی">‹</a></div>
  </div>
 </section>',
  'business-permits' => '<section class="page active kg-service-explorer" id="page-business-permits" data-service-explorer="business-permits" aria-label="مجوزهای کسب‌وکار">
   <nav class="kg-explorer-breadcrumb" id="kgExplorerBreadcrumb" aria-label="مسیر انتخاب" hidden></nav>
   <div class="kg-explorer-stage" id="kgExplorerStage" aria-live="polite"></div>
   <div class="kg-explorer-footer"><button type="button" id="kgExplorerBack" disabled>مرحله قبل</button><button type="button" id="kgExplorerReset" hidden>شروع مجدد</button></div>
  </section>',
  'business-companion' => '<section class="page active" id="page-companion">
  <div class="page-intro kg-companion-page-intro"><h1>همراه کسب‌وکار</h1></div>
  <div class="icon-list" id="companionCards">
   <div class="icon-row" id="kg-design-studio"><a class="icon-main" href="/?pagename=design-studio"><span class="simple-ico" aria-hidden="true">✎</span><span class="copy"><strong>استودیو طراحی کارگزار</strong><small>طراحی لوگو، هویت بصری و اقلام سازمانی برند</small></span></button><a class="icon-expand" href="/?pagename=design-studio" aria-label="توضیحات استودیو طراحی کارگزار">‹</a></div>

   <div class="icon-row"><a class="icon-main" href="/?pagename=accounting-software"><span class="simple-ico" aria-hidden="true">▤</span><span class="copy"><strong>نرم‌افزار حسابداری</strong><small>مدیریت مالی، خرید، فروش، انبار و گزارش‌های حسابداری</small></span></button><a class="icon-expand" href="/?pagename=accounting-software" aria-label="ورود به نرم‌افزار حسابداری">‹</a></div>
   <div class="icon-row"><a class="icon-main" href="/?pagename=payroll-software"><span class="simple-ico" aria-hidden="true">♙</span><span class="copy"><strong>نرم‌افزار حقوق و دستمزد</strong><small>محاسبه حقوق و مزایا، فیش حقوقی و حضور و غیاب</small></span></button><a class="icon-expand" href="/?pagename=payroll-software" aria-label="توضیحات نرم‌افزار حقوق و دستمزد">‹</a></div>
   <div class="icon-row" id="kg-crm"><a class="icon-main" href="/?pagename=customer-relationship-management"><span class="simple-ico" aria-hidden="true">◎</span><span class="copy"><strong>مدیریت ارتباط با مشتری (CRM)</strong><small>مدیریت مشتریان، پیگیری فروش و سوابق ارتباط با مشتری</small></span></button><a class="icon-expand" href="/?pagename=customer-relationship-management" aria-label="توضیحات مدیریت ارتباط با مشتری">‹</a></div>
   <div class="icon-row" id="kg-contract-management"><a class="icon-main" href="/?pagename=contract-management"><span class="simple-ico" aria-hidden="true">§</span><span class="copy"><strong>مدیریت قراردادها</strong><small>تنظیم و مدیریت قراردادهای تجاری، پیمانکاری و پرسنلی با کمک هوش مصنوعی</small></span></button><a class="icon-expand" href="/?pagename=contract-management" aria-label="توضیحات مدیریت قراردادها">‹</a></div>
   <div class="icon-row"><a class="icon-main" href="/?pagename=product-passport"><span class="simple-ico" aria-hidden="true">▥</span><span class="copy"><strong>شناسنامه محصول</strong><small>مدیریت روش تولید، مواد اولیه، هزینه‌ها و راندمان خطوط تولید</small></span></button><a class="icon-expand" href="/?pagename=product-passport" aria-label="توضیحات شناسنامه محصول">‹</a></div>
   <div class="icon-row" id="kg-pos"><a class="icon-main" href="/?pagename=point-of-sale"><span class="simple-ico" aria-hidden="true">▣</span><span class="copy"><strong>صندوق فروشگاهی (POS)</strong><small>ثبت فروش، صدور فاکتور و مدیریت عملیات صندوق فروشگاه</small></span></button><a class="icon-expand" href="/?pagename=point-of-sale" aria-label="توضیحات صندوق فروشگاهی">‹</a></div>
   <div class="icon-row" id="kg-web-app-management"><a class="icon-main" href="/?pagename=website-app-management"><span class="simple-ico" aria-hidden="true">⌘</span><span class="copy"><strong>مدیریت وب‌سایت و اپلیکیشن</strong><small>مدیریت محتوا، محصولات، سفارش‌ها و به‌روزرسانی‌های روزمره</small></span></button><a class="icon-expand" href="/?pagename=website-app-management" aria-label="توضیحات مدیریت وب‌سایت و اپلیکیشن">‹</a></div>
   <div class="icon-row"><a class="icon-main" href="/?pagename=marketing-advertising"><span class="simple-ico" aria-hidden="true">◉</span><span class="copy"><strong>بازاریابی و تبلیغات</strong><small>راهکارهای بازاریابی و تبلیغات متناسب با حوزه فعالیت و بودجه کسب‌وکار</small></span></button><a class="icon-expand" href="/?pagename=marketing-advertising" aria-label="توضیحات بازاریابی و تبلیغات">‹</a></div>
   <div class="icon-row"><a class="icon-main" href="/?pagename=kargozar-packages"><span class="simple-ico" aria-hidden="true">▦</span><span class="copy"><strong>پکیج‌های کارگزار</strong><small>بسته‌های پیشنهادی خدمات و راهکارهای توسعه کسب‌وکار</small></span></button><a class="icon-expand" href="/?pagename=kargozar-packages" aria-label="توضیحات پکیج‌های کارگزار">‹</a></div>
  </div>
 </section>',
  'account' => '<section class="page active" id="page-account">
  <div class="page-intro account-page-intro">
   <div class="kg-account-userbar"><h1 id="accountHeading">حساب کاربری من</h1><button id="installAppBtn" type="button" class="kg-install-page-action" hidden>نصب اپلیکیشن</button></div>
   <div class="account-welcome hidden" id="accountWelcome"><p>به سامانه کارگزار خوش آمدید.</p></div>
  </div>
  <div class="account-grid">
   <div class="panel" id="accountPanel">
    <h2 id="accountTitle">ورود به حساب کاربری</h2><p id="accountDescription">شماره موبایل خود را وارد کنید تا کد یک‌بارمصرف برای ورود ارسال شود.</p>
    <div class="field"><label for="accountMobile">شماره موبایل</label><input id="accountMobile" inputmode="tel" autocomplete="tel" placeholder="09xxxxxxxxx" maxlength="11"></div>
    <div class="field hidden" id="otpField"><label for="accountOtp">کد یک‌بارمصرف</label><input id="accountOtp" inputmode="numeric" autocomplete="one-time-code" placeholder="کد پیامک‌شده" maxlength="5" pattern="[0-9۰-۹٠-٩]{5}"></div>
    <button class="primary" id="accountSubmit">دریافت کد ورود</button><div id="accountMessage" class="muted" style="font-size:11px;margin-top:12px"></div>
   </div>
   <div class="panel hidden" id="nameSetupPanel">
    <h2>تعیین نام کاربری</h2>
    <p>برای تکمیل ورود و ساخت فضای اختصاصی خود، یک نام کاربری یکتا انتخاب کنید. ثبت نام کاربری الزامی است.</p>
    <div class="field"><label for="customerUsername">نام کاربری</label><input id="customerUsername" autocomplete="username" maxlength="30" dir="ltr" placeholder="نام کاربری دلخواه"></div>
    <button class="primary" id="usernameSubmit" type="button">ثبت نام کاربری و ورود</button>
    <div id="usernameSetupMessage" class="muted" style="font-size:11px;margin-top:12px"></div>
   </div>
  </div>
  <nav class="account-sections hidden kg-account-menu" id="customerAccountSections" aria-label="منوی حساب کاربری">
   <a class="account-menu-item" id="accountUserInfo" href="/?pagename=customer-info">اطلاعات کاربری</a>
   <a class="account-menu-item" id="accountDocuments" href="/?pagename=documents">مدارک و مستندات</a>
   <a class="account-menu-item" id="accountRequests" href="/?pagename=account-requests">درخواست‌های کاربر</a>
   <a class="account-menu-item" id="accountSupport" href="/?pagename=account-support">تماس و پشتیبانی</a>
   <a class="account-menu-item" id="accountInbox" href="/?pagename=account-inbox">صندوق پیام‌ها</a>
   <a class="account-menu-item" id="accountTerms" href="/?pagename=terms">قوانین کارگزار</a>
   <a class="account-menu-item" id="accountPrivacy" href="/?pagename=privacy-policy">حریم خصوصی</a>
   <div class="account-menu-actions"><button type="button" id="kgAccountDrawerInstall" hidden>نصب اپلیکیشن</button><button type="button" class="account-logout-menu" id="accountLogout" aria-label="خروج از حساب کاربری">خروج از حساب کاربری</button></div>
  </nav>
 </section>',
  'login' => '<section class="page active" id="page-account">
  <div class="page-intro"><div><h1 id="accountHeading">حساب کاربری من</h1></div></div>
  <div class="account-grid">
   <div class="panel" id="accountPanel">
    <h2 id="accountTitle">ورود به حساب کاربری</h2><p id="accountDescription">شماره موبایل خود را وارد کنید تا کد یک‌بارمصرف برای ورود ارسال شود.</p>
    <div class="field"><label for="accountMobile">شماره موبایل</label><input id="accountMobile" inputmode="tel" autocomplete="tel" placeholder="09xxxxxxxxx" maxlength="11"></div>
    <div class="field hidden" id="otpField"><label for="accountOtp">کد یک‌بارمصرف</label><input id="accountOtp" inputmode="numeric" autocomplete="one-time-code" placeholder="کد پیامک‌شده" maxlength="5" pattern="[0-9۰-۹٠-٩]{5}"></div>
    <button class="primary" id="accountSubmit">دریافت کد ورود</button><div id="accountMessage" class="muted" style="font-size:11px;margin-top:12px"></div>
   </div>
   <div class="panel hidden" id="nameSetupPanel">
    <h2>تکمیل نام مشتری</h2><p>برای نمایش نام شما در حساب کاربری، نام و نام خانوادگی را وارد کنید. تکمیل این بخش اختیاری است.</p>
    <div class="field"><label for="customerFirstName">نام</label><input id="customerFirstName" autocomplete="given-name" maxlength="80"></div>
    <div class="field"><label for="customerLastName">نام خانوادگی</label><input id="customerLastName" autocomplete="family-name" maxlength="80"></div>
    <button class="primary" type="button">ثبت نام</button>
    <button class="secondary" type="button">بعداً</button>
    <div id="nameSetupMessage" class="muted" style="font-size:11px;margin-top:12px"></div>
   </div>
  </div>
  <div class="account-sections hidden" id="customerAccountSections">
   <section class="panel account-section"><h2>سرویس‌های من</h2><p>خدمات، مجوزها و پرونده‌هایی که کارگزار برای شما پیگیری می‌کند.</p><div id="myServicesList" class="request-list"><div class="muted">هنوز خدمتی برای این حساب ثبت نشده است.</div></div></section>
   <section class="panel account-section"><h2>مدارک من</h2><p>مدارک شخصی و کاری بارگذاری‌شده برای کارگزار. امکان افزودن تعداد نامحدود فایل وجود دارد؛ حداکثر حجم هر فایل ۲۰ مگابایت است.</p>
    <div class="document-upload"><input id="customerDocumentInput" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" multiple><button class="primary" type="button">بارگذاری مدارک انتخاب‌شده</button><div id="documentUploadMessage" class="muted"></div></div>
    <div id="myDocumentsList" class="request-list"><div class="muted">هنوز مدرکی بارگذاری نشده است.</div></div>
   </section>

  </div>
 </section>',
  'knowledge-media' => '<section class="page active kg-knowledge-media-page" id="page-support">
  <div class="page-intro kg-knowledge-media-heading"><h1>دانش، آموزش و رسانه</h1></div>
  <div class="kg-knowledge-media-grid" aria-label="بخش‌های دانش، آموزش و رسانه">
   <a href="/?pagename=specialized-articles" class="kg-knowledge-media-card kg-km-articles">
    <div class="kg-km-art" aria-hidden="true">
     <svg viewBox="0 0 300 400" role="presentation"><defs><linearGradient id="kmArticleBg" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#111522"/><stop offset="1" stop-color="#382344"/></linearGradient><linearGradient id="kmPaper" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#fff5df"/><stop offset="1" stop-color="#d9c9ae"/></linearGradient></defs><rect width="300" height="400" fill="url(#kmArticleBg)"/><circle cx="238" cy="70" r="95" fill="#b28a5a" opacity=".14"/><path d="M0 300L300 210V400H0Z" fill="#090d18" opacity=".65"/><g transform="translate(48 85) rotate(-8 105 130)"><rect x="15" y="12" width="175" height="230" rx="5" fill="#080b12" opacity=".55"/><rect x="0" y="0" width="175" height="230" rx="4" fill="url(#kmPaper)"/><rect x="18" y="20" width="138" height="7" rx="3" fill="#5b3b4b"/><rect x="18" y="43" width="105" height="4" rx="2" fill="#9a8877"/><rect x="18" y="56" width="138" height="3" rx="2" fill="#b5a693"/><rect x="18" y="68" width="132" height="3" rx="2" fill="#b5a693"/><rect x="18" y="80" width="120" height="3" rx="2" fill="#b5a693"/><rect x="18" y="105" width="138" height="62" rx="2" fill="#c6b7a4"/><path d="M18 154L55 120L82 143L111 112L156 155Z" fill="#75616b"/><rect x="18" y="181" width="138" height="3" rx="2" fill="#b5a693"/><rect x="18" y="193" width="115" height="3" rx="2" fill="#b5a693"/></g><path d="M190 255l45-17 20 57-45 17z" fill="#a87a4d" opacity=".9"/></svg>
    </div>
    <div class="kg-km-card-copy"><h2>مقالات و مطالب تخصصی</h2><p>دانش مدیریت، راه‌اندازی و توسعه کسب‌وکار</p></div>
   </a>
   <a href="/?pagename=kargozar-academy" class="kg-knowledge-media-card kg-km-academy">
    <div class="kg-km-art" aria-hidden="true">
     <svg viewBox="0 0 300 400" role="presentation"><defs><linearGradient id="kmAcademyBg" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#087e83"/><stop offset=".52" stop-color="#16a6a0"/><stop offset="1" stop-color="#f1b34d"/></linearGradient></defs><rect width="300" height="400" fill="url(#kmAcademyBg)"/><circle cx="235" cy="88" r="78" fill="#ffda86" opacity=".55"/><path d="M0 270Q95 215 174 275T300 250V400H0Z" fill="#083c50" opacity=".65"/><path d="M40 175L150 112L260 175L150 238Z" fill="#fff1d2"/><path d="M72 194V250Q150 305 228 250V194L150 239Z" fill="#f6c66b"/><path d="M260 175V244" stroke="#fff1d2" stroke-width="5"/><circle cx="260" cy="251" r="9" fill="#fff1d2"/><rect x="105" y="151" width="90" height="58" rx="8" fill="#fff" opacity=".92"/><path d="M139 164l27 16-27 16z" fill="#e45f4d"/><path d="M38 85l18-24 18 24-18 24zM222 300l14-18 14 18-14 18z" fill="#fff3d4" opacity=".8"/></svg>
    </div>
    <div class="kg-km-card-copy"><h2>آکادمی آموزشی کارگزار</h2><p>دوره‌ها، فایل‌ها و آموزش‌های کاربردی</p></div>
   </a>
   <a href="/?pagename=business-media" class="kg-knowledge-media-card kg-km-media">
    <div class="kg-km-art" aria-hidden="true">
     <svg viewBox="0 0 300 400" role="presentation"><defs><linearGradient id="kmMediaBg" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#130d28"/><stop offset=".55" stop-color="#54235e"/><stop offset="1" stop-color="#d24b47"/></linearGradient></defs><rect width="300" height="400" fill="url(#kmMediaBg)"/><circle cx="155" cy="160" r="105" fill="#f1a75a" opacity=".2"/><path d="M0 275L300 205V400H0Z" fill="#090b1c" opacity=".8"/><rect x="63" y="86" width="174" height="142" rx="12" fill="#0b1020" stroke="#f4d5a4" stroke-width="3"/><rect x="76" y="99" width="148" height="116" rx="5" fill="#30203f"/><path d="M76 190L125 143L155 171L185 130L224 180V215H76Z" fill="#d77b61"/><circle cx="177" cy="130" r="15" fill="#f5c27b"/><path d="M150 228v28m-32 0h64" stroke="#f4d5a4" stroke-width="6" stroke-linecap="round"/><circle cx="150" cy="157" r="22" fill="none" stroke="#fff" stroke-width="3" opacity=".8"/><path d="M143 144l21 13-21 13z" fill="#fff"/><path d="M25 295h250" stroke="#f4d5a4" stroke-width="1" opacity=".5"/></svg>
    </div>
    <div class="kg-km-card-copy"><h2>رسانه و محتوای کسب‌وکار</h2><p>ویدئو، پادکست و روایت‌های شنیدنی و دیدنی</p></div>
   </a>
   <a href="/?pagename=business-showcase" class="kg-knowledge-media-card kg-km-experience">
    <div class="kg-km-art" aria-hidden="true">
     <svg viewBox="0 0 300 400" role="presentation"><defs><linearGradient id="kmExperienceBg" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#152e35"/><stop offset=".55" stop-color="#277c75"/><stop offset="1" stop-color="#d9a64c"/></linearGradient></defs><rect width="300" height="400" fill="url(#kmExperienceBg)"/><circle cx="235" cy="76" r="88" fill="#ffe1a0" opacity=".45"/><path d="M0 278Q90 225 160 273T300 255V400H0Z" fill="#102c35" opacity=".75"/><rect x="38" y="116" width="224" height="142" rx="8" fill="#f7edda"/><rect x="52" y="130" width="196" height="114" rx="3" fill="#d9e2d5"/><path d="M52 218l54-51 39 31 39-42 64 58v30H52Z" fill="#47877c"/><path d="M84 160h50m-50 13h34" stroke="#fff" stroke-width="5" stroke-linecap="round" opacity=".8"/><path d="M150 105l8-18 8 18 19 2-14 13 4 19-17-10-17 10 4-19-14-13z" fill="#f8d58a"/><path d="M38 274h224" stroke="#f9e8c9" stroke-width="2" opacity=".65"/></svg>
    </div>
    <div class="kg-km-card-copy"><h2>ویترین و تجربه‌های کسب‌وکار</h2><p>نمونه‌کارها، پروژه‌ها و تجربه‌های واقعی</p></div>
   </a>
  </div>
 </section>',
);
  $kg_sections['documents'] = '<section class="kg-documents-page" id="page-documents">
  <div class="kg-documents-heading">
   <div class="kg-customer-identity" id="kgCustomerIdentity"><strong id="kgCustomerGreeting">نام کاربری عزیز:</strong></div>
   <p>در این بخش می‌توانید مدارک هویتی و مستندات موردنیاز برای ارائه به مراجع و سامانه‌های مرتبط با خدمات کارگزار را بارگذاری، مشاهده و به‌روزرسانی کنید.</p>
  </div>
  <div class="kg-documents-grid">
   <article class="kg-document-card" data-doc-type="national_id_front" data-crop-ratio="1.586" data-doc-shape="ID-1">
    <h2>کارت ملی <span>(تصویر روی کارت ملی)</span></h2>
    <button type="button" class="kg-document-preview kg-ratio-id-1" data-preview="national_id_front" disabled><span class="kg-document-empty">هنوز مدرکی ثبت نشده است</span></button>
    <div class="kg-document-file-name" data-file-name="national_id_front">فایلی انتخاب نشده است</div>
    <div class="kg-document-actions">
     <label class="kg-document-upload kg-document-camera" for="camera-national_id_front" aria-label="عکس‌گرفتن با دوربین" title="عکس‌گرفتن با دوربین"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h3l1.5-2h7L17 7h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><circle cx="12" cy="13" r="3.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></label>
     <input class="kg-document-input kg-camera-input" id="camera-national_id_front" data-input="national_id_front" type="file" accept="image/*" capture="environment" hidden>
     <label class="kg-document-upload kg-document-choose" for="file-national_id_front" aria-label="انتخاب فایل از دستگاه" title="انتخاب فایل از دستگاه"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h8l4 4v14H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M14 3v5h5M8 13h8M8 17h8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></label>
     <input class="kg-document-input kg-file-input" id="file-national_id_front" data-input="national_id_front" type="file" accept="image/jpeg,image/png,image/webp,application/pdf,.jpg,.jpeg,.png,.webp,.pdf" hidden>
    </div>
    <p class="kg-document-guidance">نسبت قاب ۱٫۵۹:۱؛ تصویر کامل روی کارت، بدون حاشیه و بازتاب نور.</p>
    <small>فرمت مجاز: JPG، PNG، WebP یا PDF؛ حداکثر حجم هر فایل ۱۰ مگابایت. تصویر باید واضح، کامل و بدون برش ناقص باشد.</small>
    <div class="kg-document-history" data-history="national_id_front" aria-live="polite"></div>
   </article>
   <article class="kg-document-card" data-doc-type="national_id_back" data-crop-ratio="1.586" data-doc-shape="ID-1">
    <h2>کارت ملی <span>(تصویر پشت کارت ملی)</span></h2>
    <button type="button" class="kg-document-preview kg-ratio-id-1" data-preview="national_id_back" disabled><span class="kg-document-empty">هنوز مدرکی ثبت نشده است</span></button>
    <div class="kg-document-file-name" data-file-name="national_id_back">فایلی انتخاب نشده است</div>
    <div class="kg-document-actions">
     <label class="kg-document-upload kg-document-camera" for="camera-national_id_back" aria-label="عکس‌گرفتن با دوربین" title="عکس‌گرفتن با دوربین"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h3l1.5-2h7L17 7h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><circle cx="12" cy="13" r="3.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></label>
     <input class="kg-document-input kg-camera-input" id="camera-national_id_back" data-input="national_id_back" type="file" accept="image/*" capture="environment" hidden>
     <label class="kg-document-upload kg-document-choose" for="file-national_id_back" aria-label="انتخاب فایل از دستگاه" title="انتخاب فایل از دستگاه"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h8l4 4v14H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M14 3v5h5M8 13h8M8 17h8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></label>
     <input class="kg-document-input kg-file-input" id="file-national_id_back" data-input="national_id_back" type="file" accept="image/jpeg,image/png,image/webp,application/pdf,.jpg,.jpeg,.png,.webp,.pdf" hidden>
    </div>
    <p class="kg-document-guidance">فقط تصویر پشت کارت ملی؛ شماره‌ها و نوشته‌ها باید واضح و خوانا باشند.</p>
    <small>فرمت مجاز: JPG، PNG، WebP یا PDF؛ حداکثر حجم هر فایل ۱۰ مگابایت. تصویر باید واضح، کامل و بدون برش ناقص باشد.</small>
    <div class="kg-document-history" data-history="national_id_back" aria-live="polite"></div>
   </article>
   <article class="kg-document-card" data-doc-type="birth_certificate" data-crop-ratio="0.707" data-doc-shape="A5">
    <h2>شناسنامه <span>(صفحه اول شناسنامه)</span></h2>
    <button type="button" class="kg-document-preview kg-ratio-a5" data-preview="birth_certificate" disabled><span class="kg-document-empty">هنوز مدرکی ثبت نشده است</span></button>
    <div class="kg-document-file-name" data-file-name="birth_certificate">فایلی انتخاب نشده است</div>
    <div class="kg-document-actions">
     <label class="kg-document-upload kg-document-camera" for="camera-birth_certificate" aria-label="عکس‌گرفتن با دوربین" title="عکس‌گرفتن با دوربین"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h3l1.5-2h7L17 7h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><circle cx="12" cy="13" r="3.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></label>
     <input class="kg-document-input kg-camera-input" id="camera-birth_certificate" data-input="birth_certificate" type="file" accept="image/*" capture="environment" hidden>
     <label class="kg-document-upload kg-document-choose" for="file-birth_certificate" aria-label="انتخاب فایل از دستگاه" title="انتخاب فایل از دستگاه"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h8l4 4v14H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M14 3v5h5M8 13h8M8 17h8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></label>
     <input class="kg-document-input kg-file-input" id="file-birth_certificate" data-input="birth_certificate" type="file" accept="image/jpeg,image/png,image/webp,application/pdf,.jpg,.jpeg,.png,.webp,.pdf" hidden>
    </div>
    <p class="kg-document-guidance">فقط صفحه مشخصات و عکس صاحب شناسنامه را ثبت کنید؛ از ارسال هم‌زمان چند صفحه خودداری کنید.</p>
    <small>فرمت مجاز: JPG، PNG، WebP یا PDF؛ حداکثر حجم هر فایل ۱۰ مگابایت. تصویر باید واضح، کامل و بدون برش ناقص باشد.</small>
    <div class="kg-document-history" data-history="birth_certificate" aria-live="polite"></div>
   </article>
   <article class="kg-document-card" data-doc-type="national_id_receipt" data-crop-ratio="2.6" data-doc-shape="RECEIPT">
    <h2>رسید کارت ملی</h2>
    <button type="button" class="kg-document-preview kg-ratio-receipt" data-preview="national_id_receipt" disabled><span class="kg-document-empty">هنوز مدرکی ثبت نشده است</span></button>
    <div class="kg-document-file-name" data-file-name="national_id_receipt">فایلی انتخاب نشده است</div>
    <div class="kg-document-actions">
     <label class="kg-document-upload kg-document-camera" for="camera-national_id_receipt" aria-label="عکس‌گرفتن با دوربین" title="عکس‌گرفتن با دوربین"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h3l1.5-2h7L17 7h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><circle cx="12" cy="13" r="3.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></label>
     <input class="kg-document-input kg-camera-input" id="camera-national_id_receipt" data-input="national_id_receipt" type="file" accept="image/*" capture="environment" hidden>
     <label class="kg-document-upload kg-document-choose" for="file-national_id_receipt" aria-label="انتخاب فایل از دستگاه" title="انتخاب فایل از دستگاه"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h8l4 4v14H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M14 3v5h5M8 13h8M8 17h8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></label>
     <input class="kg-document-input kg-file-input" id="file-national_id_receipt" data-input="national_id_receipt" type="file" accept="image/jpeg,image/png,image/webp,application/pdf,.jpg,.jpeg,.png,.webp,.pdf" hidden>
    </div>
    <p class="kg-document-guidance">ویژه افرادی که کارت ملی هوشمند را هنوز دریافت نکرده‌اند؛ تصویر رسید ثبت‌نام یا پیگیری را بارگذاری کنید.</p>
    <small>فرمت مجاز: JPG، PNG، WebP یا PDF؛ حداکثر حجم هر فایل ۱۰ مگابایت. تصویر باید واضح، کامل و بدون برش ناقص باشد.</small>
    <div class="kg-document-history" data-history="national_id_receipt" aria-live="polite"></div>
   </article>
   <article class="kg-document-card" data-doc-type="ownership" data-crop-ratio="0.707" data-doc-shape="A4">
    <h2>مستندات مالکیت</h2>
    <button type="button" class="kg-document-preview kg-ratio-a4" data-preview="ownership" disabled><span class="kg-document-empty">هنوز مدرکی ثبت نشده است</span></button>
    <div class="kg-document-file-name" data-file-name="ownership">فایلی انتخاب نشده است</div>
    <div class="kg-document-actions">
     <label class="kg-document-upload kg-document-camera" for="camera-ownership" aria-label="عکس‌گرفتن با دوربین" title="عکس‌گرفتن با دوربین"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h3l1.5-2h7L17 7h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><circle cx="12" cy="13" r="3.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></label>
     <input class="kg-document-input kg-camera-input" id="camera-ownership" data-input="ownership" type="file" accept="image/*" capture="environment" hidden>
     <label class="kg-document-upload kg-document-choose" for="file-ownership" aria-label="انتخاب فایل از دستگاه" title="انتخاب فایل از دستگاه"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h8l4 4v14H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M14 3v5h5M8 13h8M8 17h8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></label>
     <input class="kg-document-input kg-file-input" id="file-ownership" data-input="ownership" type="file" accept="image/jpeg,image/png,image/webp,application/pdf,.jpg,.jpeg,.png,.webp,.pdf" hidden>
    </div>
    <p class="kg-document-guidance">تصویر یا فایل کامل سند و صفحات مرتبط را با کیفیت خوانا بارگذاری کنید.</p>
    <small>فرمت مجاز: JPG، PNG، WebP یا PDF؛ حداکثر حجم هر فایل ۱۰ مگابایت. تصویر باید واضح، کامل و بدون برش ناقص باشد.</small>
    <div class="kg-document-history" data-history="ownership" aria-live="polite"></div>
   </article>
   <article class="kg-document-card" data-doc-type="other_1" data-crop-ratio="0.707" data-doc-shape="A4">
    <h2>مدارک دیگر <span>(مدرک تکمیلی ۱)</span></h2>
    <button type="button" class="kg-document-preview kg-ratio-a4" data-preview="other_1" disabled><span class="kg-document-empty">هنوز مدرکی ثبت نشده است</span></button>
    <div class="kg-document-file-name" data-file-name="other_1">فایلی انتخاب نشده است</div>
    <div class="kg-document-actions">
     <label class="kg-document-upload kg-document-camera" for="camera-other_1" aria-label="عکس‌گرفتن با دوربین" title="عکس‌گرفتن با دوربین"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h3l1.5-2h7L17 7h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><circle cx="12" cy="13" r="3.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></label>
     <input class="kg-document-input kg-camera-input" id="camera-other_1" data-input="other_1" type="file" accept="image/*" capture="environment" hidden>
     <label class="kg-document-upload kg-document-choose" for="file-other_1" aria-label="انتخاب فایل از دستگاه" title="انتخاب فایل از دستگاه"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h8l4 4v14H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M14 3v5h5M8 13h8M8 17h8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></label>
     <input class="kg-document-input kg-file-input" id="file-other_1" data-input="other_1" type="file" accept="image/jpeg,image/png,image/webp,application/pdf,.jpg,.jpeg,.png,.webp,.pdf" hidden>
    </div>
    <p class="kg-document-guidance">برای قرارداد، مجوز، گواهی یا سایر مدارک؛ فایل کامل و خوانا در قالب A4.</p>
    <small>فرمت مجاز: JPG، PNG، WebP یا PDF؛ حداکثر حجم هر فایل ۱۰ مگابایت. تصویر باید واضح، کامل و بدون برش ناقص باشد.</small>
    <div class="kg-document-history" data-history="other_1" aria-live="polite"></div>
   </article>
   <article class="kg-document-card" data-doc-type="other_2" data-crop-ratio="0.707" data-doc-shape="A4">
    <h2>مدارک دیگر <span>(مدرک تکمیلی ۲)</span></h2>
    <button type="button" class="kg-document-preview kg-ratio-a4" data-preview="other_2" disabled><span class="kg-document-empty">هنوز مدرکی ثبت نشده است</span></button>
    <div class="kg-document-file-name" data-file-name="other_2">فایلی انتخاب نشده است</div>
    <div class="kg-document-actions">
     <label class="kg-document-upload kg-document-camera" for="camera-other_2" aria-label="عکس‌گرفتن با دوربین" title="عکس‌گرفتن با دوربین"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h3l1.5-2h7L17 7h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><circle cx="12" cy="13" r="3.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></label>
     <input class="kg-document-input kg-camera-input" id="camera-other_2" data-input="other_2" type="file" accept="image/*" capture="environment" hidden>
     <label class="kg-document-upload kg-document-choose" for="file-other_2" aria-label="انتخاب فایل از دستگاه" title="انتخاب فایل از دستگاه"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h8l4 4v14H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M14 3v5h5M8 13h8M8 17h8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></label>
     <input class="kg-document-input kg-file-input" id="file-other_2" data-input="other_2" type="file" accept="image/jpeg,image/png,image/webp,application/pdf,.jpg,.jpeg,.png,.webp,.pdf" hidden>
    </div>
    <p class="kg-document-guidance">برای قرارداد، مجوز، گواهی یا سایر مدارک؛ فایل کامل و خوانا در قالب A4.</p>
    <small>فرمت مجاز: JPG، PNG، WebP یا PDF؛ حداکثر حجم هر فایل ۱۰ مگابایت. تصویر باید واضح، کامل و بدون برش ناقص باشد.</small>
    <div class="kg-document-history" data-history="other_2" aria-live="polite"></div>
   </article>
   <article class="kg-document-card" data-doc-type="other_3" data-crop-ratio="0.707" data-doc-shape="A4">
    <h2>مدارک دیگر <span>(مدرک تکمیلی ۳)</span></h2>
    <button type="button" class="kg-document-preview kg-ratio-a4" data-preview="other_3" disabled><span class="kg-document-empty">هنوز مدرکی ثبت نشده است</span></button>
    <div class="kg-document-file-name" data-file-name="other_3">فایلی انتخاب نشده است</div>
    <div class="kg-document-actions">
     <label class="kg-document-upload kg-document-camera" for="camera-other_3" aria-label="عکس‌گرفتن با دوربین" title="عکس‌گرفتن با دوربین"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h3l1.5-2h7L17 7h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><circle cx="12" cy="13" r="3.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></label>
     <input class="kg-document-input kg-camera-input" id="camera-other_3" data-input="other_3" type="file" accept="image/*" capture="environment" hidden>
     <label class="kg-document-upload kg-document-choose" for="file-other_3" aria-label="انتخاب فایل از دستگاه" title="انتخاب فایل از دستگاه"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h8l4 4v14H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M14 3v5h5M8 13h8M8 17h8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></label>
     <input class="kg-document-input kg-file-input" id="file-other_3" data-input="other_3" type="file" accept="image/jpeg,image/png,image/webp,application/pdf,.jpg,.jpeg,.png,.webp,.pdf" hidden>
    </div>
    <p class="kg-document-guidance">برای قرارداد، مجوز، گواهی یا سایر مدارک؛ فایل کامل و خوانا در قالب A4.</p>
    <small>فرمت مجاز: JPG، PNG، WebP یا PDF؛ حداکثر حجم هر فایل ۱۰ مگابایت. تصویر باید واضح، کامل و بدون برش ناقص باشد.</small>
    <div class="kg-document-history" data-history="other_3" aria-live="polite"></div>
   </article>
  </div>
  <p class="kg-documents-note">در صورت نیاز به ارسال مدارک یا مستندات تکمیلی، می‌توانید از صندوق پیام‌ها یا گفت‌وگوی چت‌بات استفاده کنید و فایل یا تصویر موردنظر را برای پشتیبانی کارگزار بفرستید.</p>
  <div class="kg-document-editor" id="kgDocumentEditor" hidden role="dialog" aria-modal="true" aria-labelledby="kgDocumentEditorTitle">
   <div class="kg-document-editor-panel"><div class="kg-document-editor-head"><h2 id="kgDocumentEditorTitle">اصلاح و آماده‌سازی تصویر</h2><button type="button" data-editor-close aria-label="بستن">×</button></div>
    <p>کادر را روی مدرک تنظیم کنید. در صورت کج بودن تصویر، چرخش یا صاف‌کردن را انجام دهید. برای شناسنامه، فقط صفحه اول دارای مشخصات و عکس را داخل کادر قرار دهید.</p>
    <div class="kg-document-crop-area"><img id="kgDocumentCropImage" alt="پیش‌نمایش تصویر برای برش"></div>
    <div class="kg-document-editor-tools"><button type="button" id="kgRotateLeft">چرخش چپ</button><button type="button" id="kgRotateRight">چرخش راست</button><label for="kgStraighten">تنظیم زاویه تصویر</label><input id="kgStraighten" type="range" min="-15" max="15" step="0.5" value="0"></div>
    <div class="kg-document-editor-actions"><button type="button" data-editor-close class="kg-document-cancel">انصراف</button><button type="button" id="kgApplyCrop" class="kg-document-confirm">تأیید و آماده‌سازی</button></div>
   </div>
  </div>
  <div class="kg-document-viewer" id="kgDocumentViewer" hidden role="dialog" aria-modal="true" aria-label="نمایش مدرک"><div class="kg-document-viewer-panel"><button type="button" id="kgCloseViewer" aria-label="بستن">×</button><div id="kgDocumentViewerContent"></div></div></div>
  <div class="kg-documents-login" id="kgDocumentsLogin" hidden role="dialog" aria-modal="true" aria-labelledby="kgDocumentsLoginTitle">
   <div class="kg-documents-login-panel"><button type="button" class="kg-documents-login-close" data-login-close aria-label="بستن">×</button><h2 id="kgDocumentsLoginTitle">ورود برای مدیریت مدارک</h2><p>برای مشاهده و بارگذاری امن مدارک، ابتدا شماره همراه حساب کاربری خود را تأیید کنید.</p>
    <label for="kgDocsMobile">شماره تلفن همراه</label><input id="kgDocsMobile" inputmode="numeric" autocomplete="tel" maxlength="11" placeholder="09xxxxxxxxx">
    <button type="button" id="kgDocsRequestOtp">دریافت کد تأیید</button>
    <div id="kgDocsOtpWrap" hidden><label for="kgDocsOtp">کد یک‌بارمصرف</label><input id="kgDocsOtp" inputmode="numeric" autocomplete="one-time-code" maxlength="5" placeholder="کد پیامک‌شده"><button type="button" id="kgDocsVerifyOtp">تأیید و ادامه</button></div>
    <div id="kgDocsLoginMessage" role="status"></div>
   </div>
  </div>
 </section>';
  $kg_sections['trade-license'] = '<section class="page active kg-service-detail-page kg-trade-license-page" id="page-trade-license" aria-label="جواز کسب‌وکار صنفی"></section>';
  $kg_sections['home-business-license'] = '<section class="page active kg-service-detail-page kg-home-business-license-page" id="page-home-business-license" aria-label="جواز کسب‌وکار خانگی"></section>';
  $kg_sections['brand-ip'] = '<section class="page active kg-service-explorer" id="page-brand-ip" data-service-explorer="brand-ip" aria-label="ثبت برند و مالکیت فکری"><nav class="kg-explorer-breadcrumb" id="kgExplorerBreadcrumb" aria-label="مسیر انتخاب" hidden></nav><div class="kg-explorer-stage" id="kgExplorerStage" aria-live="polite"></div><div class="kg-explorer-footer"><button type="button" id="kgExplorerBack" disabled>مرحله قبل</button><button type="button" id="kgExplorerReset" hidden>شروع مجدد</button></div></section>';
  $kg_sections['company-registration'] = '<section class="page active kg-service-explorer" id="page-company-registration" data-service-explorer="company-registration" aria-label="ثبت شرکت"><nav class="kg-explorer-breadcrumb" id="kgExplorerBreadcrumb" aria-label="مسیر انتخاب" hidden></nav><div class="kg-explorer-stage" id="kgExplorerStage" aria-live="polite"></div><div class="kg-explorer-footer"><button type="button" id="kgExplorerBack" disabled>مرحله قبل</button><button type="button" id="kgExplorerReset" hidden>شروع مجدد</button></div></section>';
  $kg_sections['establishment-license'] = '<section class="page active kg-service-detail-page kg-establishment-license-page" id="page-establishment-license" aria-label="جوازهای تأسیس"></section>';

$kg_sections['customer-info'] = '<section class="kg-profile-page" id="page-customer-info">
  <div class="kg-profile-page-heading">
   <div class="kg-customer-identity" id="kgCustomerIdentity"><strong id="kgCustomerGreeting">نام کاربری عزیز:</strong></div>
   <p>اطلاعات هویتی و تماس خود را در این بخش تکمیل و به‌روزرسانی کنید. اطلاعات ثبت‌شده در حساب مرکزی شما نگهداری می‌شود و در بخش‌های مختلف سامانه کارگزار، از جمله قراردادها و خدمات، قابل استفاده خواهد بود.</p>
  </div>
  <form id="kgCustomerProfileForm" class="kg-customer-profile-form" novalidate>
   <div class="kg-profile-grid">
    <label>نام<input name="first_name" type="text" autocomplete="given-name" maxlength="80" required></label>
    <label>نام خانوادگی<input name="last_name" type="text" autocomplete="family-name" maxlength="80" required></label>
    <label>نام پدر<input name="father_name" type="text" maxlength="100"></label>
    <label>تاریخ تولد (شمسی)<input name="birth_date" type="text" inputmode="numeric" placeholder="۱۳۶۲/۱۱/۲۰" maxlength="10"></label>
    <label>محل صدور شناسنامه<input name="place_of_issue" type="text" maxlength="100"></label>
    <label>شماره شناسنامه<input name="identity_number" type="text" inputmode="numeric" pattern="[0-9۰-۹٠-٩]*" autocomplete="off" maxlength="20"></label>
    <label>کد ملی<input name="national_code" type="text" inputmode="numeric" autocomplete="off" maxlength="10"></label>
    <label>پست الکترونیکی<input name="email" type="email" autocomplete="email" maxlength="190"></label>
    <label>شماره موبایل اصلی<input name="mobile" type="text" readonly aria-readonly="true" class="kg-profile-readonly"></label>
    <label>کد پستی<input name="postal_code" type="text" inputmode="numeric" autocomplete="postal-code" maxlength="10"></label>
    <label class="kg-profile-wide">نشانی کامل پستی<textarea name="postal_address" rows="3" maxlength="2000" autocomplete="street-address"></textarea></label>
    <label>شماره تماس دوم<input name="secondary_phone_1" type="tel" inputmode="tel" maxlength="15"></label>
    <label>شماره تماس سوم<input name="secondary_phone_2" type="tel" inputmode="tel" maxlength="15"></label>
   </div>
   <div class="kg-profile-form-footer"><button type="submit" class="kg-profile-save" id="kgProfileSave">ذخیره اطلاعات</button><span id="kgProfileMessage" role="status" aria-live="polite">برای مشاهده اطلاعات، ابتدا از صفحه حساب کاربری وارد شوید.</span></div>
  </form>
 </section>';


$kg_card_detail_pages = array(
 'account-requests' => array('title'=>'درخواست‌های کاربر','parent'=>'account','parent_title'=>'حساب کاربری من','description'=>'','items'=>array()),
 'account-support' => array('title'=>'تماس و پشتیبانی','parent'=>'account','parent_title'=>'حساب کاربری من','description'=>'راه‌های ارتباط مستقیم با کارگزار.','items'=>array()),
 'account-inbox' => array('title'=>'صندوق پیام‌ها','parent'=>'account','parent_title'=>'حساب کاربری من','description'=>'','items'=>array()),
  'design-studio' => array('title'=>'استودیو طراحی کارگزار','parent'=>'business-companion','parent_title'=>'همراه کسب‌وکار','description'=>'خدمات طراحی لوگو، هویت بصری و اقلام سازمانی برای ایجاد تصویری منسجم و حرفه‌ای از برند.','items'=>array('طراحی لوگو و نشانه تجاری','تدوین هویت بصری و پالت رنگ','طراحی ست اداری و اقلام سازمانی','طراحی بسته‌بندی و محتوای تبلیغاتی')),
 'accounting-software' => array('title'=>'نرم‌افزار حسابداری','parent'=>'business-companion','parent_title'=>'همراه کسب‌وکار','description'=>'راهکار حسابداری کارگزار برای مدیریت عملیات مالی، خرید و فروش، انبار و گزارش‌های مدیریتی کسب‌وکار.','items'=>array('ثبت اسناد و عملیات مالی','مدیریت خرید، فروش و دریافت‌وپرداخت','مدیریت کالا و موجودی انبار','گزارش‌ها و خلاصه‌های مالی')),
 'payroll-software' => array('title'=>'نرم‌افزار حقوق و دستمزد','parent'=>'business-companion','parent_title'=>'همراه کسب‌وکار','description'=>'سامانه مدیریت اطلاعات پرسنلی، محاسبه حقوق و مزایا و تهیه خروجی‌های حقوقی کارکنان.','items'=>array('پرونده و اطلاعات کارکنان','محاسبه حقوق، مزایا و کسورات','فیش حقوقی و احکام پرسنلی','گزارش‌های حقوق و دستمزد')),
 'customer-relationship-management' => array('title'=>'مدیریت ارتباط با مشتری (CRM)','parent'=>'business-companion','parent_title'=>'همراه کسب‌وکار','description'=>'سامان‌دهی اطلاعات مشتریان، فرصت‌های فروش و سوابق ارتباط برای بهبود پیگیری و حفظ مشتری.','items'=>array('پرونده و دسته‌بندی مشتریان','ثبت تماس‌ها و سوابق ارتباط','پیگیری سرنخ‌ها و فرصت‌های فروش','گزارش عملکرد ارتباط با مشتری')),
 'contract-management' => array('title'=>'مدیریت قراردادها','parent'=>'business-companion','parent_title'=>'همراه کسب‌وکار','description'=>'مدیریت چرخه قراردادهای تجاری، پیمانکاری و پرسنلی؛ از آماده‌سازی متن تا ثبت و پیگیری تعهدات.','items'=>array('دسته‌بندی و نگهداری قراردادها','مدیریت طرفین و تعهدات','یادآوری تاریخ‌ها و سررسیدها','کمک هوش مصنوعی در تنظیم پیش‌نویس قرارداد')),
 'product-passport' => array('title'=>'شناسنامه محصول','parent'=>'business-companion','parent_title'=>'همراه کسب‌وکار','description'=>'ثبت مشخصات فنی و عملیاتی محصول و مستندسازی مراحل تولید و منابع مصرفی.','items'=>array('مشخصات و ویژگی‌های محصول','روش و مراحل تولید','مواد اولیه و نهاده‌ها','هزینه‌ها و راندمان تولید')),
 'point-of-sale' => array('title'=>'صندوق فروشگاهی (POS)','parent'=>'business-companion','parent_title'=>'همراه کسب‌وکار','description'=>'راهکار ثبت فروش حضوری و صدور فاکتور برای فروشگاه‌ها، با قابلیت توسعه و اتصال به سامانه حسابداری.','items'=>array('ثبت سریع اقلام و فروش','صدور فاکتور و رسید','مدیریت شیفت و عملیات صندوق','ارتباط با موجودی و حسابداری')),
 'website-app-management' => array('title'=>'مدیریت وب‌سایت و اپلیکیشن','parent'=>'business-companion','parent_title'=>'همراه کسب‌وکار','description'=>'خدمات مدیریت و نگهداری محتوای وب‌سایت و اپلیکیشن و رسیدگی به امور روزمره کانال‌های دیجیتال کسب‌وکار.','items'=>array('مدیریت محتوا و صفحات','مدیریت محصولات و سفارش‌ها','به‌روزرسانی و نگهداری فنی','پایش و رسیدگی به درخواست‌ها')),
 'marketing-advertising' => array('title'=>'بازاریابی و تبلیغات','parent'=>'business-companion','parent_title'=>'همراه کسب‌وکار','description'=>'طراحی مسیر بازاریابی و برنامه‌های تبلیغاتی متناسب با بازار هدف، نوع فعالیت و بودجه کسب‌وکار.','items'=>array('شناخت بازار و مخاطب هدف','برنامه‌ریزی بازاریابی','طراحی و اجرای کمپین تبلیغاتی','ارزیابی نتایج و عملکرد کمپین')),
 'kargozar-packages' => array('title'=>'پکیج‌های کارگزار','parent'=>'business-companion','parent_title'=>'همراه کسب‌وکار','description'=>'بسته‌های ترکیبی خدمات و راهکارهای کارگزار برای پاسخ به نیازهای رایج راه‌اندازی، اداره و توسعه کسب‌وکار.','items'=>array('بسته خدمات شروع کسب‌وکار','بسته سامان‌دهی و مدیریت کسب‌وکار','بسته توسعه فروش و بازاریابی','بسته خدمات دیجیتال و فناوری')),
 'specialized-articles' => array('title'=>'مقالات و مطالب تخصصی','parent'=>'knowledge-media','parent_title'=>'دانش، آموزش و رسانه کارگزار','description'=>'مجموعه مطالب و مقالات تخصصی برای افزایش آگاهی در زمینه مدیریت، راه‌اندازی و توسعه کسب‌وکار.','items'=>array('مقالات مدیریت و راهبری کسب‌وکار','مطالب راه‌اندازی و امور اجرایی','دانش مالی، حقوقی و اداری','مطالعه و منابع تخصصی')),
 'kargozar-academy' => array('title'=>'آکادمی آموزشی کارگزار','parent'=>'knowledge-media','parent_title'=>'دانش، آموزش و رسانه کارگزار','description'=>'محیط آموزش کاربردی کارگزار برای دسترسی به محتوای آموزشی در قالب‌های متنی، فایل و رسانه.','items'=>array('آموزش‌های متنی','دوره‌ها و جزوه‌های PDF','آموزش‌های صوتی و تصویری','دوره‌ها و آموزش‌های ویدئویی')),
 'business-media' => array('title'=>'رسانه و محتوای کسب‌وکار','parent'=>'knowledge-media','parent_title'=>'دانش، آموزش و رسانه کارگزار','description'=>'محتوای شنیداری و دیداری با موضوع کسب‌وکار، تجربه‌های اجرایی و موضوعات تخصصی.','items'=>array('پادکست‌های تخصصی','کتاب‌های صوتی','فیلم‌ها و ویدئوهای آموزشی','کلیپ‌ها و محتوای کوتاه')),
 'business-showcase' => array('title'=>'ویترین و تجربه‌های کسب‌وکار','parent'=>'knowledge-media','parent_title'=>'دانش، آموزش و رسانه کارگزار','description'=>'نمایش نمونه‌کارها، پروژه‌ها و تجربه‌های واقعی برای آشنایی با شیوه اجرا و دستاوردهای کسب‌وکارها.','items'=>array('نمونه‌کارها و پروژه‌های انجام‌شده','مطالعات موردی و تجربه‌های اجرایی','تجربه مشتریان','دستاوردها و روایت‌های کسب‌وکار'))
);

$kg_sections['modules'] = '<section class="kg-modules-page" aria-label="ماژول‌های کارگزار">
<style>
.kg-modules-page{--kg-tool-ink:#f2f0f5;--kg-tool-tile:#24242b;background:#0b0b0e;color:var(--kg-tool-ink);padding:10px 0 64px;min-height:60vh}
.kg-tool-section{margin:0 0 48px}.kg-tool-section[aria-labelledby="kg-services-title"]{margin-bottom:0;padding-bottom:18px}.kg-tool-section[aria-labelledby="kg-services-title"] .kg-tool-section-title{position:relative;top:-12px;margin-bottom:22px}
.kg-tool-section-title{font-size:clamp(19px,2vw,24px);font-weight:700;line-height:1.6;text-align:right;margin:0 0 10px;padding:0}
.kg-tools-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:20px 18px;width:100%;max-width:none;margin:0;justify-items:stretch}
.kg-tool-card{display:flex;flex-direction:column;align-items:center;justify-content:flex-start;gap:10px;min-width:0;text-align:center;text-decoration:none;color:inherit;padding:0 2px}
.kg-tool-icon-box{width:100%;max-width:220px;aspect-ratio:1.18/1;display:flex;align-items:center;justify-content:center;background:transparent!important;border:1px solid #FF9412!important;border-radius:13px;color:#FFFFFF;position:relative;overflow:hidden}
.kg-tool-icon{display:flex;align-items:center;justify-content:center;width:32px;height:32px;font-size:28px;line-height:1;font-weight:400}
.kg-tool-icon svg{display:block;width:29px;height:29px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.kg-tool-name{font-size:13px;font-weight:500;line-height:1.55;color:var(--kg-tool-ink);overflow-wrap:anywhere}
 .kg-tool-card-planned .kg-tool-icon-box{border-style:dashed!important;opacity:.72}.kg-tool-card-planned .kg-tool-name{color:#c7c2cc}
.kg-services-tools-grid{grid-template-columns:repeat(4,minmax(0,1fr));gap:18px 14px;width:100%;max-width:none;justify-items:stretch}.kg-services-tools-grid .kg-tool-icon-box{background:#ededf1;border:1px solid #dedee5;color:#4b0082}.kg-services-tools-grid .kg-tool-icon{width:34px;height:34px;font-size:30px}
.kg-reference-page{background:#0b0b0e!important}
.kg-reference-page-documents{background:#0b0b0e!important}
.kg-tool-section{container-type:inline-size}
.kg-modules-poster{display:block;width:100%;height:auto;aspect-ratio:2172/446;object-fit:contain;margin:0 0 8px;border-radius:8px}.kg-services-bottom-poster{display:block;width:100%;max-width:100%;height:auto;object-fit:contain;margin:14px 0 18px;border-radius:8px}
.kg-design-studio-section{margin:28px 0 0;padding:0 0 8px}
.kg-design-studio-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;align-items:stretch}
.kg-design-service-card{min-width:0;min-height:0;background:#0C0C0C;border:1px solid #FF9412;border-radius:15px;padding:17px;display:flex;flex-direction:column;gap:14px;text-align:right}.kg-design-service-large-panel{display:flex;align-items:center;justify-content:center;flex:0 0 83px;height:83px;min-height:83px;width:100%;box-sizing:border-box;padding:12px;border:0.75px solid #FF9412;border-radius:11px;background:#0C0C0C;text-align:center}.kg-design-service-large-panel .kg-design-service-title{width:100%;margin:0;text-align:center}.kg-design-service-subgrid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));grid-template-rows:repeat(4,auto);gap:9px;width:100%}.kg-design-service-subtile{width:100%;aspect-ratio:4/3;min-width:0;min-height:0;box-sizing:border-box;display:flex;align-items:center;justify-content:center;padding:4px;border:0.75px solid #FF9412;border-radius:8px;background:#0C0C0C;color:#fff;font-size:clamp(8px,0.85vw,12px);font-weight:600;line-height:1.35;text-align:center;overflow-wrap:anywhere;word-break:normal;overflow:hidden}
.kg-design-service-title{font-size:17px;font-weight:700;line-height:1.6;color:#f5f3f8;margin:0}
.kg-design-service-description{font-size:12px;line-height:1.8;color:#c9c6d0;margin:0}
.kg-design-service-features{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.kg-design-service-feature{display:flex;align-items:center;justify-content:center;min-height:38px;padding:7px 5px;border:1px solid rgba(255,148,18,.72);border-radius:9px;background:#111111;color:#FFFFFF;font-size:10.5px;line-height:1.5;text-align:center}
@media(max-width:640px){.kg-design-studio-section{margin-top:22px}.kg-design-studio-grid{gap:10px}.kg-design-service-card{min-height:0;padding:11px 9px;border-radius:12px;gap:10px}.kg-design-service-large-panel{flex-basis:102px;height:102px;min-height:102px;padding:10px;border-radius:9px}.kg-design-service-subgrid{gap:5px}.kg-design-service-subtile{border-radius:5px;padding:2px;font-size:clamp(7px,2.1vw,9px);line-height:1.25}.kg-design-service-title{font-size:14px}.kg-design-service-description{font-size:10px;line-height:1.65}.kg-design-service-features{grid-template-columns:1fr;gap:6px}.kg-design-service-feature{min-height:31px;font-size:9.5px;padding:5px 3px}}
@media(min-width:900px){.kg-tools-grid{gap:24px 26px}.kg-tool-icon-box{max-width:220px}}
@media(max-width:640px){.kg-modules-page{padding:8px 0 48px}.kg-tool-section{margin-bottom:38px}.kg-tool-section-title{font-size:19px;margin-bottom:8px}.kg-tool-section[aria-labelledby="kg-services-title"] .kg-tool-section-title{margin-bottom:20px}.kg-tools-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:18px 12px;max-width:none}.kg-services-tools-grid{grid-template-columns:repeat(12,minmax(0,1fr));gap:18px 9px;max-width:none}.kg-services-tools-grid>.kg-tool-card:nth-child(-n+8){grid-column:span 3}.kg-services-tools-grid>.kg-tool-card:nth-child(n+9){grid-column:span 2}.kg-tool-icon-box{max-width:none;aspect-ratio:1.18/1;border-radius:11px}.kg-tool-icon{width:27px;height:27px;font-size:25px}.kg-tool-icon svg{width:25px;height:25px}.kg-tool-name{font-size:11.5px;line-height:1.45}.kg-services-tools-grid .kg-tool-icon{width:25px;height:25px;font-size:23px}.kg-services-tools-grid>.kg-tool-card:nth-child(n+9) .kg-tool-icon{width:19px;height:19px;font-size:18px}.kg-services-tools-grid>.kg-tool-card:nth-child(n+9) .kg-tool-icon svg{width:18px;height:18px}.kg-services-tools-grid>.kg-tool-card:nth-child(n+9) .kg-tool-name{font-size:9px;line-height:1.35}}

 .kg-home-anchor-nav{display:flex;align-items:stretch;justify-content:center;gap:5px;width:100%;max-width:100%;box-sizing:border-box;padding:6px 6px 10px;margin:0 auto;direction:rtl;overflow:hidden}.kg-home-anchor-nav a{display:flex;flex:1 1 0;min-width:0;align-items:center;justify-content:center;min-height:28px;padding:4px 5px;border:1px solid #ded9e5;border-radius:18px;background:#fff;color:#4b0082;font-size:clamp(8px,.72vw,9px);line-height:1.35;font-weight:800;text-align:center;text-decoration:none;white-space:normal;overflow-wrap:anywhere}.kg-home-anchor-nav a:active{background:#f2eaf8}
.kg-knowledge-section{margin:34px 0 42px;padding:0 0 8px}
 .kg-knowledge-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;align-items:stretch}
 .kg-knowledge-card{display:flex;flex-direction:column;justify-content:space-between;gap:10px;min-width:0;min-height:132px;padding:16px;background:#202027;border:1px solid #41414b;border-radius:14px;color:#f5f3f8;text-decoration:none;text-align:right}
 .kg-knowledge-card-title{margin:0;font-size:15px;line-height:1.6;font-weight:800;color:#f5f3f8}
 .kg-knowledge-card-copy{margin:0;font-size:11px;line-height:1.8;color:#c9c6d0}
 .kg-knowledge-card-link{font-size:10px;font-weight:800;color:#d9c7f2}
 .kg-knowledge-card:focus-visible{outline:2px solid #b68ce8;outline-offset:3px}
 .kg-wiki-card{border-style:dashed;background:#1a1820}
 .kg-wiki-card .kg-knowledge-card-link{color:#c6a5e8}
 .kg-trust-logos{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;align-items:center;justify-items:center;margin:26px 0 0;padding:16px 10px 0;border-top:1px solid #34313b}
 .kg-trust-logo a{display:flex;align-items:center;justify-content:center;max-width:100%;max-height:100%}.kg-trust-logo{display:flex;align-items:center;justify-content:center;width:100%;height:64px;min-width:0}
 .kg-trust-logo img{display:block;max-width:76px;max-height:58px;width:auto;height:auto;object-fit:contain;border-radius:4px}
 .kg-trust-logo.kg-trust-logo-kargozar img{max-width:62px;max-height:62px}
 .kg-trust-logo.kg-trust-logo-enamad img{max-width:54px;max-height:60px}
 .kg-trust-logo.kg-trust-logo-mojavez img{max-width:78px;max-height:58px}
 @media(max-width:640px){.kg-knowledge-section{margin:26px 0 32px}.kg-knowledge-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.kg-knowledge-card{min-height:118px;padding:11px 9px;border-radius:11px;gap:8px}.kg-knowledge-card-title{font-size:12px}.kg-knowledge-card-copy{font-size:9.5px;line-height:1.7}.kg-knowledge-card-link{font-size:9px}.kg-trust-logos{gap:6px;margin-top:20px;padding:12px 4px 0}.kg-trust-logo{height:52px}.kg-trust-logo img{max-width:58px;max-height:46px}.kg-trust-logo.kg-trust-logo-kargozar img{max-width:48px;max-height:48px}.kg-trust-logo.kg-trust-logo-enamad img{max-width:42px;max-height:48px}.kg-trust-logo.kg- /* Site-wide spacing and responsive layout standards: 10px before each section heading, 5px between heading and its content. */
 .kg-modules-page{box-sizing:border-box;width:100%;max-width:100%;padding:10px 0 32px!important}
 .kg-modules-poster{margin:0 0 10px!important}
 .kg-tool-section{box-sizing:border-box;width:100%;max-width:100%;margin:10px 0 0!important;padding:0!important}
 .kg-tool-section-title{box-sizing:border-box;display:flex;align-items:center;position:static!important;top:auto!important;min-height:0;margin:0 0 5px!important;padding:7px 12px!important;border:1px solid rgba(75,0,130,.18);border-radius:10px;background:#fff;color:#30213f;font-weight:900;line-height:1.35!important;text-align:right}
 .kg-tool-section[aria-labelledby="kg-services-title"]{margin:10px 0 0!important;padding:0!important}
 .kg-tool-section[aria-labelledby="kg-services-title"] .kg-tool-section-title{position:static!important;top:auto!important;margin:0 0 5px!important}
 .kg-tools-grid,.kg-services-tools-grid{width:100%;max-width:none;margin:0;box-sizing:border-box}
 .kg-tools-grid{grid-template-columns:repeat(3,minmax(0,1fr));justify-items:stretch;gap:18px 20px}
 .kg-services-tools-grid{grid-template-columns:repeat(4,minmax(0,1fr));justify-items:stretch;gap:16px 14px}
 .kg-tool-card{min-width:0}
 .kg-tool-icon-box{max-width:220px;width:100%;margin-inline:auto}
 .kg-services-bottom-poster{margin:10px 0 0!important}
 .kg-design-studio-section{margin:10px 0 0!important;padding:0!important}
 .kg-design-studio-section .kg-tool-section-title{margin-bottom:5px!important}
 .kg-knowledge-section{margin:10px 0 0!important;padding:0!important}
 .kg-inline-identity-section{margin-top:10px!important;padding-top:0!important}
 .kg-inline-identity-heading{margin:0 0 5px!important}
 @media(max-width:900px){
  .kg-modules-page{padding-top:10px!important}
  .kg-tools-grid{gap:16px 14px}
  .kg-services-tools-grid{gap:14px 10px}
 }
 @media(max-width:640px){
  .kg-modules-page{padding-top:8px!important;padding-bottom:28px!important}
  .kg-tool-section,.kg-tool-section[aria-labelledby="kg-services-title"]{margin-top:10px!important;margin-bottom:0!important}
  .kg-tool-section-title,.kg-tool-section[aria-labelledby="kg-services-title"] .kg-tool-section-title{margin:0 0 5px!important}
  .kg-tools-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:14px 9px;max-width:none}
  .kg-services-tools-grid{grid-template-columns:repeat(12,minmax(0,1fr));gap:14px 7px;max-width:none}
  .kg-services-tools-grid>.kg-tool-card:nth-child(-n+8){grid-column:span 3}
  .kg-services-tools-grid>.kg-tool-card:nth-child(n+9){grid-column:span 2}
  .kg-tool-icon-box{max-width:none;aspect-ratio:1.18/1;border-radius:11px}
  .kg-tool-icon{width:27px;height:27px;font-size:25px}
  .kg-tool-icon svg{width:25px;height:25px}
  .kg-tool-name{font-size:11.5px;line-height:1.45}
  .kg-services-tools-grid .kg-tool-icon{width:25px;height:25px;font-size:23px}
  .kg-services-tools-grid>.kg-tool-card:nth-child(n+9) .kg-tool-icon{width:19px;height:19px;font-size:18px}
  .kg-services-tools-grid>.kg-tool-card:nth-child(n+9) .kg-tool-icon svg{width:18px;height:18px}
  .kg-services-tools-grid>.kg-tool-card:nth-child(n+9) .kg-tool-name{font-size:9px;line-height:1.35}
  .kg-services-bottom-poster{margin-top:10px!important}
  .kg-design-studio-section,.kg-knowledge-section{margin:10px 0 0!important}
  .kg-inline-identity-section{margin-top:10px!important}
 }
 .kg-knowledge-section{margin-bottom:28px!important}
 }


/* Gateway titles: keep labels, remove decorative title boxes only. */
#kg-identity-gateways .kg-inline-identity-grid .kg-identity-card-title{
 display:block!important;
 min-height:0!important;
 margin:0 0 2px!important;
 padding:0!important;
 border:0!important;
 border-radius:0!important;
 outline:0!important;
 background:transparent!important;
 box-shadow:none!important;
 color:#FFFFFF!important;
 text-align:right!important;
}

/* Module area: six gateway-style cards without individual title labels. */
.kg-module-card-demo{margin:0!important;padding:0!important}
.kg-module-card-demo .kg-inline-identity-grid{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:14px!important}
.kg-module-card-demo .kg-identity-item{min-width:0!important;gap:0!important}
.kg-module-card-demo .kg-identity-card{width:100%!important;min-height:220px!important;aspect-ratio:3/4!important}
@media(max-width:640px){.kg-module-card-demo .kg-inline-identity-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:10px!important}.kg-module-card-demo .kg-identity-card{min-height:210px!important}}
</style>
<img class="kg-modules-poster" src="https://kargozarr.ir/wp-content/uploads/2026/12/Poster.png" alt="" loading="eager" decoding="async" width="2172" height="446">
<div class="kg-tool-section" aria-labelledby="kg-modules-title">
 <h1 class="kg-tool-section-title" id="kg-modules-title">ماژول‌ها</h1>
 <div class="kg-inline-identity-section kg-module-card-demo" aria-label="ماژول‌های کارگزار">
  <div class="kg-inline-identity-grid" aria-label="شش کارت ماژول">
  <section class="kg-identity-item">
   <article class="kg-identity-card" data-unconnected-gateway>
        <form class="kg-identity-gateway-form">
         <div class="kg-identity-fields">
          <label class="kg-identity-field"><input type="text" name="national_code" inputmode="numeric" maxlength="10" data-numeric-width="10" dir="ltr" placeholder="اپلیکیشن اندروید"></label>
          <label class="kg-identity-field"><input type="text" name="birth_date" maxlength="10" dir="ltr" placeholder="iOS اپلیکیشن"></label>
          <label class="kg-identity-field kg-field-wide"><input type="text" name="card_number" inputmode="numeric" maxlength="16" data-numeric-width="16" dir="ltr" placeholder="نسخهٔ تحت وب"></label>
         </div>
         <button class="kg-identity-submit" type="submit">همینجا امتحان کن</button>
        </form>
        <div class="kg-identity-result" role="status" aria-live="polite"></div>
       </article>
  </section>
  <section class="kg-identity-item">
   <article class="kg-identity-card" data-unconnected-gateway>
        <form class="kg-identity-gateway-form">
         <div class="kg-identity-fields">
          <label class="kg-identity-field"><input type="text" name="national_code" inputmode="numeric" maxlength="10" data-numeric-width="10" dir="ltr" placeholder="اپلیکیشن اندروید"></label>
          <label class="kg-identity-field"><input type="text" name="birth_date" maxlength="10" dir="ltr" placeholder="iOS اپلیکیشن"></label>
          <label class="kg-identity-field kg-field-wide"><input type="text" name="card_number" inputmode="numeric" maxlength="16" data-numeric-width="16" dir="ltr" placeholder="نسخهٔ تحت وب"></label>
         </div>
         <button class="kg-identity-submit" type="submit">همینجا امتحان کن</button>
        </form>
        <div class="kg-identity-result" role="status" aria-live="polite"></div>
       </article>
  </section>
  <section class="kg-identity-item">
   <article class="kg-identity-card" data-unconnected-gateway>
        <form class="kg-identity-gateway-form">
         <div class="kg-identity-fields">
          <label class="kg-identity-field"><input type="text" name="national_code" inputmode="numeric" maxlength="10" data-numeric-width="10" dir="ltr" placeholder="اپلیکیشن اندروید"></label>
          <label class="kg-identity-field"><input type="text" name="birth_date" maxlength="10" dir="ltr" placeholder="iOS اپلیکیشن"></label>
          <label class="kg-identity-field kg-field-wide"><input type="text" name="card_number" inputmode="numeric" maxlength="16" data-numeric-width="16" dir="ltr" placeholder="نسخهٔ تحت وب"></label>
         </div>
         <button class="kg-identity-submit" type="submit">همینجا امتحان کن</button>
        </form>
        <div class="kg-identity-result" role="status" aria-live="polite"></div>
       </article>
  </section>
  <section class="kg-identity-item">
   <article class="kg-identity-card" data-unconnected-gateway>
        <form class="kg-identity-gateway-form">
         <div class="kg-identity-fields">
          <label class="kg-identity-field"><input type="text" name="national_code" inputmode="numeric" maxlength="10" data-numeric-width="10" dir="ltr" placeholder="اپلیکیشن اندروید"></label>
          <label class="kg-identity-field"><input type="text" name="birth_date" maxlength="10" dir="ltr" placeholder="iOS اپلیکیشن"></label>
          <label class="kg-identity-field kg-field-wide"><input type="text" name="card_number" inputmode="numeric" maxlength="16" data-numeric-width="16" dir="ltr" placeholder="نسخهٔ تحت وب"></label>
         </div>
         <button class="kg-identity-submit" type="submit">همینجا امتحان کن</button>
        </form>
        <div class="kg-identity-result" role="status" aria-live="polite"></div>
       </article>
  </section>
  <section class="kg-identity-item">
   <article class="kg-identity-card" data-unconnected-gateway>
        <form class="kg-identity-gateway-form">
         <div class="kg-identity-fields">
          <label class="kg-identity-field"><input type="text" name="national_code" inputmode="numeric" maxlength="10" data-numeric-width="10" dir="ltr" placeholder="اپلیکیشن اندروید"></label>
          <label class="kg-identity-field"><input type="text" name="birth_date" maxlength="10" dir="ltr" placeholder="iOS اپلیکیشن"></label>
          <label class="kg-identity-field kg-field-wide"><input type="text" name="card_number" inputmode="numeric" maxlength="16" data-numeric-width="16" dir="ltr" placeholder="نسخهٔ تحت وب"></label>
         </div>
         <button class="kg-identity-submit" type="submit">همینجا امتحان کن</button>
        </form>
        <div class="kg-identity-result" role="status" aria-live="polite"></div>
       </article>
  </section>
  <section class="kg-identity-item">
   <article class="kg-identity-card" data-unconnected-gateway>
        <form class="kg-identity-gateway-form">
         <div class="kg-identity-fields">
          <label class="kg-identity-field"><input type="text" name="national_code" inputmode="numeric" maxlength="10" data-numeric-width="10" dir="ltr" placeholder="اپلیکیشن اندروید"></label>
          <label class="kg-identity-field"><input type="text" name="birth_date" maxlength="10" dir="ltr" placeholder="iOS اپلیکیشن"></label>
          <label class="kg-identity-field kg-field-wide"><input type="text" name="card_number" inputmode="numeric" maxlength="16" data-numeric-width="16" dir="ltr" placeholder="نسخهٔ تحت وب"></label>
         </div>
         <button class="kg-identity-submit" type="submit">همینجا امتحان کن</button>
        </form>
        <div class="kg-identity-result" role="status" aria-live="polite"></div>
       </article>
  </section>
  </div>
 </div>

</div>

/* Module card labels and CTA: centered, white typography. */
.kg-module-card-demo .kg-identity-field input{
 text-align:center!important;
 color:#FFFFFF!important;
}
.kg-module-card-demo .kg-identity-field input::placeholder{
 color:#FFFFFF!important;
 opacity:1!important;
 text-align:center!important;
}
.kg-module-card-demo .kg-identity-submit,
.kg-module-card-demo .kg-identity-submit:visited{
 color:#FFFFFF!important;
 text-align:center!important;
}
</style>
<img class="kg-modules-poster" src="https://kargozarr.ir/wp-content/uploads/2026/12/Poster.png" alt="" loading="eager" decoding="async" width="2172" height="446">
<div class="kg-tool-section" aria-labelledby="kg-modules-title">
 <h1 class="kg-tool-section-title" id="kg-modules-title">ماژول‌ها</h1>
 <div class="kg-inline-identity-section kg-module-card-demo" aria-label="ماژول‌های کارگزار">
  <div class="kg-inline-identity-grid" aria-label="شش کارت ماژول">
  <section class="kg-identity-item">
   <article class="kg-identity-card" data-unconnected-gateway>
        <form class="kg-identity-gateway-form">
         <div class="kg-identity-fields">
          <label class="kg-identity-field"><input type="text" name="national_code" inputmode="numeric" maxlength="10" data-numeric-width="10" dir="ltr" placeholder="اپلیکیشن اندروید"></label>
          <label class="kg-identity-field"><input type="text" name="birth_date" maxlength="10" dir="ltr" placeholder="اپلیکیشن iOS"></label>
          <label class="kg-identity-field kg-field-wide"><input type="text" name="card_number" inputmode="numeric" maxlength="16" data-numeric-width="16" dir="ltr" placeholder="نسخهٔ تحت وب"></label>
         </div>
         <button class="kg-identity-submit" type="submit">همینجا امتحان کن</button>
        </form>
        <div class="kg-identity-result" role="status" aria-live="polite"></div>
       </article>
  </section>
  <section class="kg-identity-item">
   <article class="kg-identity-card" data-unconnected-gateway>
        <form class="kg-identity-gateway-form">
         <div class="kg-identity-fields">
          <label class="kg-identity-field"><input type="text" name="national_code" inputmode="numeric" maxlength="10" data-numeric-width="10" dir="ltr" placeholder="اپلیکیشن اندروید"></label>
          <label class="kg-identity-field"><input type="text" name="birth_date" maxlength="10" dir="ltr" placeholder="اپلیکیشن iOS"></label>
          <label class="kg-identity-field kg-field-wide"><input type="text" name="card_number" inputmode="numeric" maxlength="16" data-numeric-width="16" dir="ltr" placeholder="نسخهٔ تحت وب"></label>
         </div>
         <button class="kg-identity-submit" type="submit">همینجا امتحان کن</button>
        </form>
        <div class="kg-identity-result" role="status" aria-live="polite"></div>
       </article>
  </section>
  <section class="kg-identity-item">
   <article class="kg-identity-card" data-unconnected-gateway>
        <form class="kg-identity-gateway-form">
         <div class="kg-identity-fields">
          <label class="kg-identity-field"><input type="text" name="national_code" inputmode="numeric" maxlength="10" data-numeric-width="10" dir="ltr" placeholder="اپلیکیشن اندروید"></label>
          <label class="kg-identity-field"><input type="text" name="birth_date" maxlength="10" dir="ltr" placeholder="اپلیکیشن iOS"></label>
          <label class="kg-identity-field kg-field-wide"><input type="text" name="card_number" inputmode="numeric" maxlength="16" data-numeric-width="16" dir="ltr" placeholder="نسخهٔ تحت وب"></label>
         </div>
         <button class="kg-identity-submit" type="submit">همینجا امتحان کن</button>
        </form>
        <div class="kg-identity-result" role="status" aria-live="polite"></div>
       </article>
  </section>
  <section class="kg-identity-item">
   <article class="kg-identity-card" data-unconnected-gateway>
        <form class="kg-identity-gateway-form">
         <div class="kg-identity-fields">
          <label class="kg-identity-field"><input type="text" name="national_code" inputmode="numeric" maxlength="10" data-numeric-width="10" dir="ltr" placeholder="اپلیکیشن اندروید"></label>
          <label class="kg-identity-field"><input type="text" name="birth_date" maxlength="10" dir="ltr" placeholder="اپلیکیشن iOS"></label>
          <label class="kg-identity-field kg-field-wide"><input type="text" name="card_number" inputmode="numeric" maxlength="16" data-numeric-width="16" dir="ltr" placeholder="نسخهٔ تحت وب"></label>
         </div>
         <button class="kg-identity-submit" type="submit">همینجا امتحان کن</button>
        </form>
        <div class="kg-identity-result" role="status" aria-live="polite"></div>
       </article>
  </section>
  <section class="kg-identity-item">
   <article class="kg-identity-card" data-unconnected-gateway>
        <form class="kg-identity-gateway-form">
         <div class="kg-identity-fields">
          <label class="kg-identity-field"><input type="text" name="national_code" inputmode="numeric" maxlength="10" data-numeric-width="10" dir="ltr" placeholder="اپلیکیشن اندروید"></label>
          <label class="kg-identity-field"><input type="text" name="birth_date" maxlength="10" dir="ltr" placeholder="اپلیکیشن iOS"></label>
          <label class="kg-identity-field kg-field-wide"><input type="text" name="card_number" inputmode="numeric" maxlength="16" data-numeric-width="16" dir="ltr" placeholder="نسخهٔ تحت وب"></label>
         </div>
         <button class="kg-identity-submit" type="submit">همینجا امتحان کن</button>
        </form>
        <div class="kg-identity-result" role="status" aria-live="polite"></div>
       </article>
  </section>
  <section class="kg-identity-item">
   <article class="kg-identity-card" data-unconnected-gateway>
        <form class="kg-identity-gateway-form">
         <div class="kg-identity-fields">
          <label class="kg-identity-field"><input type="text" name="national_code" inputmode="numeric" maxlength="10" data-numeric-width="10" dir="ltr" placeholder="اپلیکیشن اندروید"></label>
          <label class="kg-identity-field"><input type="text" name="birth_date" maxlength="10" dir="ltr" placeholder="اپلیکیشن iOS"></label>
          <label class="kg-identity-field kg-field-wide"><input type="text" name="card_number" inputmode="numeric" maxlength="16" data-numeric-width="16" dir="ltr" placeholder="نسخهٔ تحت وب"></label>
         </div>
         <button class="kg-identity-submit" type="submit">همینجا امتحان کن</button>
        </form>
        <div class="kg-identity-result" role="status" aria-live="polite"></div>
       </article>
  </section>
  </div>
 </div>

</div>
<div class="kg-tool-section" aria-labelledby="kg-services-title">
 <h2 class="kg-tool-section-title" id="kg-services-title">فروشگاه خدمات</h2>
 <div class="kg-tools-grid kg-services-tools-grid" aria-label="فهرست خدمات کارگزار">
  <div class="kg-tool-card"><span class="kg-tool-name">جواز کسب صنفی</span></div>
  <div class="kg-tool-card"><span class="kg-tool-name">جواز کسب خانگی</span></div>
  <div class="kg-tool-card"><span class="kg-tool-name">جواز تأسیس</span></div>
  <div class="kg-tool-card"><span class="kg-tool-name">پروانه بهره‌برداری</span></div>
  <div class="kg-tool-card"><span class="kg-tool-name">ثبت شرکت</span></div>
  <div class="kg-tool-card"><span class="kg-tool-name">ثبت برند</span></div>
  <div class="kg-tool-card"><span class="kg-tool-name">ثبت طرح صنعتی</span></div>
  <div class="kg-tool-card"><span class="kg-tool-name">ثبت اختراع</span></div>
  <div class="kg-tool-card"><span class="kg-tool-name">کارت بازرگانی</span></div>
  <div class="kg-tool-card"><span class="kg-tool-name">کارت بهداشت</span></div>
  <div class="kg-tool-card"><span class="kg-tool-name">گواهی احکام تجارت</span></div>
  <div class="kg-tool-card"><span class="kg-tool-name">تأییدیه پلیس اماکن</span></div>
  <div class="kg-tool-card"><span class="kg-tool-name">گواهینامه فنی و حرفه‌ای</span></div>
  <div class="kg-tool-card"><span class="kg-tool-name">علامت استاندارد</span></div>
  <div class="kg-tool-card"><span class="kg-tool-name">سیب سلامت</span></div>
  <div class="kg-tool-card"><span class="kg-tool-name">پرونده مالیاتی</span></div>
  <div class="kg-tool-card"><span class="kg-tool-name">کد رهگیری</span></div>
  <div class="kg-tool-card"><span class="kg-tool-name">افتتاح حساب جاری</span></div>
  <div class="kg-tool-card"><span class="kg-tool-name">رفع سوءاثر چک</span></div>
  <div class="kg-tool-card"><span class="kg-tool-name">دستگاه کارت‌خوان</span></div>
 </div>
 <img class="kg-services-bottom-poster" src="https://kargozarr.ir/wp-content/uploads/2026/12/Poster3.png" alt="پوستر معرفی خدمات کارگزار" loading="lazy" decoding="async" width="400" height="75">
</div>
<div class="kg-tool-section kg-design-studio-section" aria-labelledby="kg-design-studio-title">
 <h2 class="kg-tool-section-title" id="kg-design-studio-title">استودیو طراحی</h2>
 <div class="kg-design-studio-grid" aria-label="خدمات استودیو طراحی">
  <article class="kg-design-service-card"><div class="kg-design-service-large-panel"><h3 class="kg-design-service-title">طراحی وب‌سایت</h3></div><div class="kg-design-service-subgrid" aria-label="زیرمجموعه‌های این خدمت"><div class="kg-design-service-subtile" aria-label="خانه 1">فروشگاه‌ساز</div><div class="kg-design-service-subtile" aria-label="خانه 2">درگاه پرداخت آنلاین</div><div class="kg-design-service-subtile" aria-label="خانه 3">پرداخت اقساطی</div><div class="kg-design-service-subtile" aria-label="خانه 4">پنل پیامکی</div><div class="kg-design-service-subtile" aria-label="خانه 5">چت‌بات هوش مصنوعی</div><div class="kg-design-service-subtile" aria-label="خانه 6">سئو و بهینه‌سازی گوگل</div><div class="kg-design-service-subtile" aria-label="خانه 7">اتصال به اینستاگرام</div><div class="kg-design-service-subtile" aria-label="خانه 8">گالری تصاویر و ویدئو</div><div class="kg-design-service-subtile" aria-label="خانه 9">سیستم نوبت‌دهی آنلاین</div><div class="kg-design-service-subtile" aria-label="خانه 10">پنل کاربری اختصاصی</div><div class="kg-design-service-subtile" aria-label="خانه 11">باشگاه مشتریان</div><div class="kg-design-service-subtile" aria-label="خانه 12">اتصال به ترب و ایمالز</div></div></article>
  <article class="kg-design-service-card"><div class="kg-design-service-large-panel"><h3 class="kg-design-service-title">طراحی اپلیکیشن</h3></div><div class="kg-design-service-subgrid" aria-label="زیرمجموعه‌های این خدمت"><div class="kg-design-service-subtile" aria-label="خانه 1">انتشار در اپ‌مارکت‌ها</div><div class="kg-design-service-subtile" aria-label="خانه 2">اعلان هوشمند</div><div class="kg-design-service-subtile" aria-label="خانه 3">ورود با رمز یک‌بارمصرف</div><div class="kg-design-service-subtile" aria-label="خانه 4">پرداخت درون‌برنامه‌ای</div><div class="kg-design-service-subtile" aria-label="خانه 5">کیف پول الکترونیکی</div><div class="kg-design-service-subtile" aria-label="خانه 6">چت‌بات هوش مصنوعی</div><div class="kg-design-service-subtile" aria-label="خانه 7">نقشه و موقعیت‌یاب GPS</div><div class="kg-design-service-subtile" aria-label="خانه 8">اسکن QR Code و بارکد</div><div class="kg-design-service-subtile" aria-label="خانه 9">دوربین و بارگذاری تصاویر</div><div class="kg-design-service-subtile" aria-label="خانه 10">همگام‌سازی اطلاعات ابری</div><div class="kg-design-service-subtile" aria-label="خانه 11">خرید اشتراک و تمدید خودکار</div><div class="kg-design-service-subtile" aria-label="خانه 12">آمار و تحلیل عملکرد</div></div></article><article class="kg-design-service-card"><div class="kg-design-service-large-panel"><h3 class="kg-design-service-title">ساخت نرم‌افزارهای تخصصی</h3></div><div class="kg-design-service-subgrid" aria-label="زیرمجموعه‌های این خدمت"><div class="kg-design-service-subtile" aria-label="خانه 1"></div><div class="kg-design-service-subtile" aria-label="خانه 2"></div><div class="kg-design-service-subtile" aria-label="خانه 3"></div><div class="kg-design-service-subtile" aria-label="خانه 4"></div><div class="kg-design-service-subtile" aria-label="خانه 5"></div><div class="kg-design-service-subtile" aria-label="خانه 6"></div><div class="kg-design-service-subtile" aria-label="خانه 7"></div><div class="kg-design-service-subtile" aria-label="خانه 8"></div><div class="kg-design-service-subtile" aria-label="خانه 9"></div><div class="kg-design-service-subtile" aria-label="خانه 10"></div><div class="kg-design-service-subtile" aria-label="خانه 11"></div><div class="kg-design-service-subtile" aria-label="خانه 12"></div></div></article>
   <article class="kg-design-service-card"><div class="kg-design-service-large-panel"><h3 class="kg-design-service-title">بازاریابی و تبلیغات</h3></div><div class="kg-design-service-subgrid" aria-label="زیرمجموعه‌های این خدمت"><div class="kg-design-service-subtile" aria-label="خانه 1"></div><div class="kg-design-service-subtile" aria-label="خانه 2"></div><div class="kg-design-service-subtile" aria-label="خانه 3"></div><div class="kg-design-service-subtile" aria-label="خانه 4"></div><div class="kg-design-service-subtile" aria-label="خانه 5"></div><div class="kg-design-service-subtile" aria-label="خانه 6"></div><div class="kg-design-service-subtile" aria-label="خانه 7"></div><div class="kg-design-service-subtile" aria-label="خانه 8"></div><div class="kg-design-service-subtile" aria-label="خانه 9"></div><div class="kg-design-service-subtile" aria-label="خانه 10"></div><div class="kg-design-service-subtile" aria-label="خانه 11"></div><div class="kg-design-service-subtile" aria-label="خانه 12"></div></div></article>
  <article class="kg-design-service-card"><div class="kg-design-service-large-panel"><h3 class="kg-design-service-title">پکیج‌های تخصصی کارگزار</h3></div><div class="kg-design-service-subgrid" aria-label="زیرمجموعه‌های پکیج‌های تخصصی کارگزار"><div class="kg-design-service-subtile" aria-label="خانه 1"></div><div class="kg-design-service-subtile" aria-label="خانه 2"></div><div class="kg-design-service-subtile" aria-label="خانه 3"></div><div class="kg-design-service-subtile" aria-label="خانه 4"></div><div class="kg-design-service-subtile" aria-label="خانه 5"></div><div class="kg-design-service-subtile" aria-label="خانه 6"></div><div class="kg-design-service-subtile" aria-label="خانه 7"></div><div class="kg-design-service-subtile" aria-label="خانه 8"></div><div class="kg-design-service-subtile" aria-label="خانه 9"></div><div class="kg-design-service-subtile" aria-label="خانه 10"></div><div class="kg-design-service-subtile" aria-label="خانه 11"></div><div class="kg-design-service-subtile" aria-label="خانه 12"></div></div></article>
 </div>
</div>
<section class="kg-inline-identity-section" id="kg-identity-gateways" aria-labelledby="kg-identity-gateways-title">
  <h2 class="kg-inline-identity-heading" id="kg-identity-gateways-title">درگاه‌های استعلام</h2>
  <div class="kg-identity-grid kg-inline-identity-grid" aria-label="هشت درگاه استعلام">
   <section class="kg-identity-item">
    <h2 class="kg-identity-card-title">درگاه استعلام کدپستی</h2>
    <article class="kg-identity-card kg-identity-postal-card" data-postal-gateway>
     <form class="kg-postal-form" novalidate>
      <label class="kg-identity-field"><span>کدپستی ۱۰ رقمی</span><input id="kgPostalCode" class="kg-postal-input" name="postal_code" type="text" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" autocomplete="off" dir="ltr" data-numeric-width="10" placeholder="کدپستی را وارد کنید"></label>
      <button class="kg-postal-submit" type="submit">استعلام</button>
     </form>
     <div class="kg-postal-result" role="status" aria-live="polite"></div>
    </article>
   </section>
   <section class="kg-identity-item">
    <h2 class="kg-identity-card-title">درگاه احراز شماره موبایل از طریق شاهکار</h2>
    <article class="kg-identity-card" data-unconnected-gateway>
     <form class="kg-identity-gateway-form">
      <div class="kg-identity-fields">
       <label class="kg-identity-field"><span>شماره تلفن همراه</span><input type="text" name="mobile" inputmode="numeric" maxlength="11" data-numeric-width="11" placeholder="09xxxxxxxxx" dir="ltr"></label>
       <label class="kg-identity-field"><span>کد ملی صاحب سیم‌کارت</span><input type="text" name="national_code" inputmode="numeric" maxlength="10" data-numeric-width="10" placeholder="کد ملی ۱۰ رقمی" dir="ltr"></label>
      </div>
      <button class="kg-identity-submit" type="submit">استعلام</button>
     </form>
     <div class="kg-identity-result" role="status" aria-live="polite"></div>
    </article>
   </section>
   <section class="kg-identity-item">
    <h2 class="kg-identity-card-title">درگاه استعلام کارت بانکی</h2>
    <article class="kg-identity-card" data-unconnected-gateway>
     <form class="kg-identity-gateway-form">
      <div class="kg-identity-fields">
       <label class="kg-identity-field kg-field-wide"><span>شماره ۱۶ رقمی کارت بانکی</span><input type="text" name="card_number" inputmode="numeric" maxlength="16" data-numeric-width="16" placeholder="شماره کارت بانکی" dir="ltr"></label>
      </div>
      <button class="kg-identity-submit" type="submit">استعلام</button>
     </form>
     <div class="kg-identity-result" role="status" aria-live="polite"></div>
    </article>
   </section>
   <section class="kg-identity-item">
    <h2 class="kg-identity-card-title">درگاه استعلام اطلاعات هویتی اشخاص حقیقی</h2>
    <article class="kg-identity-card" data-unconnected-gateway>
     <form class="kg-identity-gateway-form">
      <div class="kg-identity-fields">
       <label class="kg-identity-field"><span>کد ملی</span><input type="text" name="national_code" inputmode="numeric" maxlength="10" data-numeric-width="10" placeholder="کد ملی ۱۰ رقمی" dir="ltr"></label>
       <label class="kg-identity-field"><span>تاریخ تولد</span><input type="text" name="birth_date" maxlength="10" placeholder="YYYY/MM/DD" dir="ltr"></label>
      </div>
      <button class="kg-identity-submit" type="submit">استعلام</button>
     </form>
     <div class="kg-identity-result" role="status" aria-live="polite"></div>
    </article>
   </section>
   <section class="kg-identity-item">
    <h2 class="kg-identity-card-title">درگاه استعلام اطلاعات ثبتی شرکت</h2>
    <article class="kg-identity-card" data-unconnected-gateway>
     <form class="kg-identity-gateway-form">
      <div class="kg-identity-fields">
       <label class="kg-identity-field kg-field-wide"><span>شناسه ملی شرکت (۱۱ رقم)</span><input type="text" name="national_id" inputmode="numeric" maxlength="11" data-numeric-width="11" placeholder="شناسه ملی شرکت" dir="ltr"></label>
      </div>
      <button class="kg-identity-submit" type="submit">استعلام</button>
     </form>
     <div class="kg-identity-result" role="status" aria-live="polite"></div>
    </article>
   </section>
   <section class="kg-identity-item">
    <h2 class="kg-identity-card-title">درگاه احراز هویت ویدیویی و زنده‌بودن</h2>
    <article class="kg-identity-card" data-unconnected-gateway>
     <form class="kg-identity-gateway-form">
      <div class="kg-identity-fields">
       <label class="kg-identity-field"><span>نوع رسانه</span><input type="text" name="type" dir="ltr"></label>
       <label class="kg-identity-field"><span>نشانی فایل رسانه</span><input type="url" name="file" placeholder="https://..." dir="ltr"></label>
       <label class="kg-identity-field"><span>کد ملی</span><input type="text" name="national_code" inputmode="numeric" maxlength="10" data-numeric-width="10" placeholder="کد ملی ۱۰ رقمی" dir="ltr"></label>
       <label class="kg-identity-field"><span>تاریخ تولد</span><input type="text" name="birth_date" maxlength="10" placeholder="YYYY/MM/DD" dir="ltr"></label>
       <label class="kg-identity-field"><span>سریال کارت ملی</span><input type="text" name="national_card_serial" inputmode="numeric" maxlength="10" data-numeric-width="10" dir="ltr"></label>
       <label class="kg-identity-field"><span>جنسیت</span><input type="text" name="gender" dir="ltr"></label>
      </div>
      <button class="kg-identity-submit" type="submit">استعلام</button>
     </form>
     <div class="kg-identity-result" role="status" aria-live="polite"></div>
    </article>
   </section>
   <section class="kg-identity-item">
    <h2 class="kg-identity-card-title">درگاه استعلام اعتبارسنجی بانکی</h2>
    <article class="kg-identity-card" data-unconnected-gateway>
     <form class="kg-identity-gateway-form">
      <div class="kg-identity-fields">
       <label class="kg-identity-field"><span>کد ملی</span><input type="text" name="national_code" inputmode="numeric" maxlength="10" data-numeric-width="10" dir="ltr"></label>
       <label class="kg-identity-field"><span>شماره تلفن همراه</span><input type="text" name="mobile" inputmode="numeric" maxlength="11" data-numeric-width="11" dir="ltr"></label>
      </div>
      <button class="kg-identity-submit" type="submit">استعلام</button>
     </form>
     <div class="kg-identity-result" role="status" aria-live="polite"></div>
    </article>
   </section>
   <section class="kg-identity-item">
    <h2 class="kg-identity-card-title">درگاه تطبیق شماره ملی با کارت بانکی</h2>
    <article class="kg-identity-card" data-unconnected-gateway>
     <form class="kg-identity-gateway-form">
      <div class="kg-identity-fields">
       <label class="kg-identity-field"><span>کد ملی</span><input type="text" name="national_code" inputmode="numeric" maxlength="10" data-numeric-width="10" dir="ltr"></label>
       <label class="kg-identity-field"><span>تاریخ تولد</span><input type="text" name="birth_date" maxlength="10" placeholder="YYYY/MM/DD" dir="ltr"></label>
       <label class="kg-identity-field kg-field-wide"><span>شماره ۱۶ رقمی کارت بانکی</span><input type="text" name="card_number" inputmode="numeric" maxlength="16" data-numeric-width="16" dir="ltr"></label>
      </div>
      <button class="kg-identity-submit" type="submit">استعلام</button>
     </form>
     <div class="kg-identity-result" role="status" aria-live="polite"></div>
    </article>
   </section>
  </div>
 </section>

 <div class="kg-tool-section kg-knowledge-section" id="kg-knowledge-media" aria-labelledby="kg-knowledge-title">
  <h2 class="kg-tool-section-title" id="kg-knowledge-title">دانش، آموزش و رسانه</h2>
  <div class="kg-knowledge-grid" aria-label="بخش‌های دانش و رسانه کارگزار">
   <article class="kg-knowledge-card"><div><strong class="kg-knowledge-card-title">مقالات و وبلاگ</strong><p class="kg-knowledge-card-copy">مقالات تخصصی، راهنماها و مطالب کاربردی مدیریت و توسعه کسب‌وکار</p></div><span class="kg-knowledge-card-link">مطالعه مقالات ←</span></article>
   <article class="kg-knowledge-card"><span><strong class="kg-knowledge-card-title">نمونه‌کارها و ویترین</strong><p class="kg-knowledge-card-copy">نمایش پروژه‌ها، نمونه‌کارها و تجربه‌های اجرایی کسب‌وکارها</p></span><span class="kg-knowledge-card-link">مشاهده نمونه‌کارها ←</span></article>
   <article class="kg-knowledge-card"><span><strong class="kg-knowledge-card-title">آموزش و دانلود</strong><p class="kg-knowledge-card-copy">دسترسی به آموزش‌های متنی، فایل‌ها، جزوه‌ها و ویدئوهای آموزشی</p></span><span class="kg-knowledge-card-link">ورود به آموزش ←</span></article>
   <article class="kg-knowledge-card"><span><strong class="kg-knowledge-card-title">رسانه و ویدئو</strong><p class="kg-knowledge-card-copy">محتوای دیداری و شنیداری، ویدئوها و پادکست‌های کسب‌وکار</p></span><span class="kg-knowledge-card-link">مشاهده رسانه ←</span></article>
   <article class="kg-knowledge-card kg-wiki-card" id="kg-wiki-knowledge"><span><strong class="kg-knowledge-card-title">دانش‌نامه ویکی کارگزار</strong><p class="kg-knowledge-card-copy">مرجع موضوعی و قابل جست‌وجوی مفاهیم، اصطلاحات و راهنماهای کسب‌وکار</p></span><span class="kg-knowledge-card-link">بخش دانش‌نامه در حال آماده‌سازی</span></article>
  </div>
 </div>
      
</section>';

$kg_account_legal_pages = array(
  'privacy-policy' => 'حریم خصوصی',
  'terms' => 'قوانین کارگزار',
);
if (!$kg_account_subpage_mode && !isset($kg_sections[$kg_slug]) && !isset($kg_card_detail_pages[$kg_slug]) && !in_array($kg_slug, array('identity-verification','documents-certifications','banking-services','legal-contractual','internet-commercial','property-contracts','business-development','other-specialized-services'), true) && !isset($kg_account_legal_pages[$kg_slug])) { $kg_slug = 'services'; }
$kg_service_blank_pages = array(
  'business-permits' => 'مجوزهای کسب‌وکار',
  'brand-ip' => 'ثبت برند و مالکیت فکری',
  'company-registration' => 'ثبت شرکت',
  'documents-certifications' => 'مدارک و تأییدیه‌ها',
  'banking-services' => 'خدمات بانکی',
  'legal-contractual' => 'خدمات حقوقی و قراردادی',
  'internet-commercial' => 'خدمات اینترنتی و تجاری',
  'property-contracts' => 'خدمات ملکی',
  'business-development' => 'توسعه کسب‌وکار',
  'other-specialized-services' => 'سایر خدمات تخصصی',
);
$kg_is_service_blank_page = isset($kg_service_blank_pages[$kg_slug]);
?>
<main class="wrap kg-reference-page kg-reference-page-<?php echo esc_attr($kg_slug); ?><?php echo $kg_account_subpage_mode ? ' kg-account-subpage-mode' : ''; ?>" data-kargozar-page="<?php echo esc_attr($kg_slug); ?>" style="display:block!important;visibility:visible!important;opacity:1!important;min-height:<?php echo $kg_is_service_blank_page ? '0' : '320px'; ?>!important;background:<?php echo (($kg_account_panel_mode && $kg_slug === 'account') || $kg_account_subpage_mode) ? '#0C0C0C' : ($kg_account_panel_mode ? '#fff' : '#0C0C0C'); ?>!important;color:<?php echo (($kg_account_panel_mode && $kg_slug === 'account') || $kg_account_subpage_mode) ? '#FFFFFF' : ($kg_account_panel_mode ? '#24202b' : '#FFFFFF'); ?>!important;">
<?php if (!$kg_account_panel_mode) : ?>
<header class="site-head">
 <a class="brand" href="<?php echo esc_url(home_url('/#kg-modules-title')); ?>" aria-label="صفحه اصلی کارگزار"><img class="brand-mark" src="https://raw.githubusercontent.com/barakbabyco-lab/kargozar-website/main/backend/public/kargozar-logo-transparent.svg" alt="لوگوی کارگزار"></a>
 <button type="button" class="kg-account-trigger" id="kgAccountTrigger" aria-label="حساب کاربری" aria-expanded="false" aria-controls="kgAccountDrawer">
  <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="8" r="3.6"></circle><path d="M4.5 20c.5-3.8 3.4-6 7.5-6s7 2.2 7.5 6"></path></svg>
 </button>
</header>
<?php if ($kg_slug === 'modules') : ?>
<nav class="kg-home-anchor-nav" aria-label="دسترسی به بخش‌های صفحه اصلی">
 <a href="#kg-modules-title">ماژول‌ها</a>
 <a href="#kg-services-title">فروشگاه خدمات</a>
 <a href="#kg-design-studio-title">استودیو طراحی</a>
 <a href="#kg-identity-gateways">درگاه‌های استعلام</a>
 <a href="#kg-knowledge-media">دانش و رسانه</a>
</nav>
<?php endif; ?>
<div class="kg-account-drawer" id="kgAccountDrawer" hidden>
 <button type="button" class="kg-account-drawer-backdrop" data-kg-account-close aria-label="بستن پنل حساب کاربری"></button>
 <section class="kg-account-drawer-panel" role="dialog" aria-modal="true" aria-label="حساب کاربری">
  <div class="kg-account-drawer-heading"><div class="kg-account-drawer-identity"><strong id="kgAccountDrawerUsername">حساب کاربری</strong><small id="kgAccountDrawerWelcome" hidden>به سامانه کارگزار خوش آمدید.</small></div><button type="button" data-kg-account-close aria-label="بستن">×</button></div>
  <iframe title="پنل حساب کاربری کارگزار" src="<?php echo esc_url(home_url('/?pagename=account&kg_account_panel=1')); ?>" loading="lazy"></iframe>
 </section>
</div>
<script>
(function(){
 const trigger=document.getElementById('kgAccountTrigger');
 const drawer=document.getElementById('kgAccountDrawer');
 if(!trigger||!drawer||drawer.dataset.bound==='1') return;
 drawer.dataset.bound='1';
 const panel=drawer.querySelector('.kg-account-drawer-panel');
 const accountFrame=panel?panel.querySelector('iframe'):null;
 const drawerUsername=drawer.querySelector('#kgAccountDrawerUsername');
 if(accountFrame){
  window.addEventListener('message',event=>{
   if(event.source!==accountFrame.contentWindow||event.origin!==window.location.origin)return;
   const data=event.data||{};
   if(data.type==='kg-account-auth'&&typeof data.username==='string'){
    drawer.classList.add('kg-account-drawer-authenticated');
    if(drawerUsername)drawerUsername.textContent=data.username;
    const welcome=drawer.querySelector('#kgAccountDrawerWelcome');
    const install=drawer.querySelector('#kgAccountDrawerInstall');
    if(welcome)welcome.hidden=false;
    if(install)install.hidden=false;
   }else if(data.type==='kg-account-guest'){
    drawer.classList.remove('kg-account-drawer-authenticated');
    if(drawerUsername)drawerUsername.textContent='حساب کاربری';
    const welcome=drawer.querySelector('#kgAccountDrawerWelcome');
    const install=drawer.querySelector('#kgAccountDrawerInstall');
    if(welcome)welcome.hidden=true;
    if(install)install.hidden=true;
   }
  });
  const installProxy=drawer.querySelector('#kgAccountDrawerInstall');
  if(installProxy)installProxy.addEventListener('click',()=>{
   try{accountFrame.contentDocument.getElementById('installAppBtn')?.click();}catch(_){}
  });
 }
 let subpage=null;
 const closeSubpage=()=>{if(subpage){subpage.remove();subpage=null;}};
 const close=()=>{closeSubpage();if(panel)panel.classList.remove('is-open');trigger.setAttribute('aria-expanded','false');document.body.classList.remove('kg-account-drawer-open');window.setTimeout(()=>{drawer.hidden=true;trigger.focus();},290);};
 const openSubpage=(href,title)=>{
  try{
   const url=new URL(href,window.location.href);
   if(url.origin!==window.location.origin)return;
   url.searchParams.set('kg_account_panel','1');
   url.searchParams.set('kg_account_subpage','1');
   closeSubpage();
   subpage=document.createElement('section');
   subpage.className='kg-account-subpage-overlay';
   subpage.setAttribute('role','dialog');
   subpage.setAttribute('aria-modal','true');
   subpage.setAttribute('aria-label',title||'صفحه حساب کاربری');
   const bar=document.createElement('div');
   bar.className='kg-account-subpage-bar';
   const back=document.createElement('button');
   back.type='button';back.className='kg-account-subpage-back';back.textContent='بازگشت';
   back.addEventListener('click',closeSubpage);
   const heading=document.createElement('strong');
   heading.textContent=title||'حساب کاربری';
   bar.append(back,heading);
   const frame=document.createElement('iframe');
   frame.className='kg-account-subpage-frame';
   frame.title=title||'صفحه حساب کاربری';
   frame.src=url.href;
   subpage.append(bar,frame);
   document.body.appendChild(subpage);
   back.focus();
  }catch(_){}
 };
 const bindAccountFrame=()=>{
  if(!accountFrame)return;
  try{
   const doc=accountFrame.contentDocument;
   if(!doc||doc.documentElement.dataset.kgSubpageBound==='1')return;
   doc.documentElement.dataset.kgSubpageBound='1';
   doc.addEventListener('click',event=>{
    const link=event.target&&event.target.closest?event.target.closest('a.account-menu-item[href]'):null;
    if(!link)return;
    event.preventDefault();event.stopPropagation();
    openSubpage(link.href,link.textContent.trim());
   },true);
  }catch(_){}
 };
 if(accountFrame)accountFrame.addEventListener('load',bindAccountFrame);
 trigger.addEventListener('click',()=>{drawer.hidden=false;trigger.setAttribute('aria-expanded','true');document.body.classList.add('kg-account-drawer-open');window.requestAnimationFrame(()=>{if(panel)panel.classList.add('is-open');});});
 drawer.querySelectorAll('[data-kg-account-close]').forEach(el=>el.addEventListener('click',close));
 document.addEventListener('keydown',e=>{if(e.key==='Escape'&&subpage)closeSubpage();else if(e.key==='Escape'&&!drawer.hidden)close();});
})();
</script>
<?php else : ?>
<style>
html,body{height:auto!important;min-height:0!important;overflow-x:hidden!important}
body{padding:0!important;margin:0!important}
main.wrap.kg-reference-page{width:100%!important;max-width:none!important;margin:0!important;padding:8px 10px 18px!important;min-height:0!important}
.site-head,.banner-box,.brand-marquee,.kg-trust-strip,.kg-site-footer,footer{display:none!important}
main.wrap.kg-reference-page #page-account .account-page-intro{margin:8px 2px 12px!important}
main.wrap.kg-reference-page #page-account .account-grid{grid-template-columns:minmax(0,1fr)!important;gap:10px!important}
main.wrap.kg-reference-page #page-account .account-sections{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:9px!important;margin-top:8px!important}
main.wrap.kg-reference-page #page-account .account-menu-card{height:82px!important;min-height:82px!important;border-radius:11px!important}
main.wrap.kg-reference-page #page-account .account-card-main{padding:0 9px!important;gap:7px!important}
main.wrap.kg-reference-page #page-account .account-card-main .simple-ico{width:25px!important;flex:0 0 25px!important;font-size:21px!important}
main.wrap.kg-reference-page #page-account .account-card-main strong{font-size:11.5px!important;line-height:1.5!important}
main.wrap.kg-reference-page #page-account .account-card-arrow{width:24px!important;font-size:20px!important}
main.wrap.kg-reference-page #page-account .account-grid .panel{padding:15px!important}
@media(max-width:360px){main.wrap.kg-reference-page #page-account .account-sections{grid-template-columns:minmax(0,1fr)!important}}
main.wrap.kg-account-subpage-mode .kg-card-detail-back,main.wrap.kg-account-subpage-mode .kg-documents-back{display:none!important}
</style>
<script>
(function(){
 const keepPanelMode=()=>{
  document.querySelectorAll('a[href]').forEach(link=>{
   try{
    const url=new URL(link.href,window.location.href);
    if(url.origin!==window.location.origin)return;
    url.searchParams.set('kg_account_panel','1');
    link.href=url.pathname+url.search+url.hash;
   }catch(_){}
  });
  document.querySelectorAll('form').forEach(form=>{
   try{
    const raw=form.getAttribute('action')||window.location.href;
    const url=new URL(raw,window.location.href);
    if(url.origin!==window.location.origin)return;
    url.searchParams.set('kg_account_panel','1');
    form.setAttribute('action',url.pathname+url.search+url.hash);
   }catch(_){}
  });
 };
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',keepPanelMode,{once:true});else keepPanelMode();
 const observer=new MutationObserver(keepPanelMode);
 observer.observe(document.documentElement,{childList:true,subtree:true});
 document.addEventListener('click',event=>{
  const target=event.target;
  const link=target&&target.closest?target.closest('a[href]'):null;
  if(!link)return;
  try{
   const url=new URL(link.href,window.location.href);
   if(url.origin===window.location.origin){url.searchParams.set('kg_account_panel','1');link.href=url.href;}
  }catch(_){}
 },true);
})();
</script>
<?php endif; ?>
<?php if ($kg_slug === 'business-permits') : ?>
<section class="kg-reference-service-blank kg-permit-search-page" aria-labelledby="kg-service-page-title">
 <h1 id="kg-service-page-title">مجوزهای کسب‌وکار</h1>
 <div class="kg-permit-search">
  <label for="kgPermitSearchInput">جستجوی عنوان شغلی</label>
  <input id="kgPermitSearchInput" type="search" autocomplete="off" placeholder="نام شغل یا بخشی از عنوان آن را بنویسید" aria-describedby="kgPermitSearchStatus">
 </div>
 <div id="kgPermitSearchStatus" class="kg-permit-search-status" role="status" aria-live="polite">برای جست‌وجو، عنوان شغل را وارد کنید.</div>
 <div id="kgPermitSearchResults" class="kg-permit-search-results"></div>
</section>
<?php elseif (in_array($kg_slug, array('brand-ip','company-registration'), true)) : ?>
<section class="kg-reference-service-blank kg-service-catalog-page" aria-labelledby="kg-service-page-title" data-kg-catalog="<?php echo esc_attr($kg_slug); ?>">
 <h1 id="kg-service-page-title"><?php echo $kg_slug === 'brand-ip' ? 'ثبت برند و مالکیت فکری' : 'ثبت شرکت'; ?></h1>
 <?php if ($kg_slug === 'company-registration') : ?>
 <div class="kg-service-catalog-grid" aria-label="خدمات ثبت شرکت">
  <button type="button" class="kg-service-catalog-card"><strong>ثبت شرکت با مسئولیت محدود</strong><small>تأسیس شرکت با مسئولیت محدود</small></button>
  <button type="button" class="kg-service-catalog-card"><strong>ثبت شرکت سهامی خاص</strong><small>تأسیس شرکت سهامی خاص</small></button>
  <button type="button" class="kg-service-catalog-card"><strong>ثبت شرکت سهامی عام</strong><small>تأسیس شرکت سهامی عام</small></button>
  <button type="button" class="kg-service-catalog-card"><strong>ثبت شرکت تضامنی</strong><small>تأسیس شرکت تضامنی</small></button>
  <button type="button" class="kg-service-catalog-card"><strong>ثبت شرکت نسبی</strong><small>تأسیس شرکت نسبی</small></button>
  <button type="button" class="kg-service-catalog-card"><strong>ثبت شرکت مختلط</strong><small>سهامی یا غیرسهامی</small></button>
  <button type="button" class="kg-service-catalog-card"><strong>ثبت شرکت تعاونی</strong><small>تأسیس شرکت تعاونی</small></button>
  <button type="button" class="kg-service-catalog-card"><strong>ثبت مؤسسه غیرتجاری</strong><small>انتفاعی یا غیرانتفاعی</small></button>
  <button type="button" class="kg-service-catalog-card"><strong>ثبت تغییرات شرکت</strong><small>تغییر نام، موضوع، نشانی، سرمایه، مدیران، شرکا و اساسنامه</small></button>
  <button type="button" class="kg-service-catalog-card"><strong>انحلال شرکت</strong><small>انحلال و ثبت صورت‌جلسات مربوط</small></button>
  <button type="button" class="kg-service-catalog-card"><strong>ثبت شعبه یا نمایندگی شرکت خارجی</strong><small>ثبت شعبه و نمایندگی در ایران</small></button>
 </div>
 <?php else : ?>
 <div class="kg-service-catalog-grid" aria-label="خدمات ثبت برند و مالکیت فکری">
  <button type="button" class="kg-service-catalog-card"><strong>ثبت نام و علامت تجاری فارسی</strong><small>ثبت علامت نوشتاری فارسی</small></button>
  <button type="button" class="kg-service-catalog-card"><strong>ثبت نام و علامت تجاری لاتین</strong><small>ثبت علامت نوشتاری لاتین</small></button>
  <button type="button" class="kg-service-catalog-card"><strong>ثبت لوگو و علامت تصویری</strong><small>ثبت نشان و نماد تصویری</small></button>
  <button type="button" class="kg-service-catalog-card"><strong>ثبت علامت ترکیبی</strong><small>ترکیب نوشته و تصویر؛ فارسی، لاتین یا هر دو</small></button>
  <button type="button" class="kg-service-catalog-card"><strong>تمدید علامت تجاری</strong><small>تمدید اعتبار علامت ثبت‌شده</small></button>
  <button type="button" class="kg-service-catalog-card"><strong>انتقال مالکیت علامت تجاری</strong><small>انتقال تمام یا بخشی از حقوق مالکیت</small></button>
  <button type="button" class="kg-service-catalog-card"><strong>اصلاح و ثبت تغییرات علامت</strong><small>اصلاح مشخصات و تغییرات پرونده</small></button>
  <button type="button" class="kg-service-catalog-card"><strong>اعتراض و پیگیری پرونده علامت</strong><small>اعتراض، پاسخ به اخطار و پیگیری</small></button>
  <button type="button" class="kg-service-catalog-card"><strong>ثبت اختراع</strong><small>ثبت و پیگیری اظهارنامه اختراع</small></button>
  <button type="button" class="kg-service-catalog-card"><strong>ثبت طرح صنعتی</strong><small>ثبت شکل و ظاهر جدید محصول</small></button>
  <button type="button" class="kg-service-catalog-card"><strong>حقوق مؤلف و آثار ادبی و هنری</strong><small>ثبت و پیگیری حقوق آثار و پدیدآورندگان</small></button>
 </div>
 <?php endif; ?>
 <div class="kg-service-catalog-status" role="status" aria-live="polite">خدمت موردنظر را انتخاب کنید.</div>
</section>
<?php elseif ($kg_slug === 'internet-commercial') : ?>
<?php
$kg_internet_categories = array(
  'website' => array('title' => 'طراحی و ساخت وب‌سایت', 'description' => 'طراحی و پیاده‌سازی انواع وب‌سایت', 'items' => array('وب‌سایت شخصی', 'وب‌سایت شرکتی و سازمانی', 'وب‌سایت فروشگاهی', 'وب‌سایت آموزشی و دوره‌های آنلاین', 'وب‌سایت خبری و مجله‌ای', 'وب‌سایت خدماتی و معرفی خدمات', 'وب‌سایت رزومه و نمونه‌کار', 'وب‌سایت عضویت و اشتراک', 'وب‌سایت رزرو و نوبت‌دهی', 'وب‌سایت آگهی و نیازمندی‌ها', 'وب‌سایت چندفروشندگی و مارکت‌پلیس', 'بازطراحی و نوسازی وب‌سایت', 'تبدیل وب‌سایت به نسخه واکنش‌گرا')),
  'app' => array('title' => 'طراحی و ساخت اپلیکیشن', 'description' => 'طراحی و توسعه اپلیکیشن‌های موبایل و وب', 'items' => array('اپلیکیشن اندروید', 'اپلیکیشن iOS', 'اپلیکیشن چندسکویی', 'اپلیکیشن اختصاصی سازمانی', 'اپلیکیشن فروشگاهی', 'اپلیکیشن خدمات و سفارش‌گیری', 'اپلیکیشن رزرو و نوبت‌دهی', 'اپلیکیشن آموزشی', 'اپلیکیشن مشتریان و باشگاه مشتریان', 'توسعه PWA و وب‌اپلیکیشن', 'انتشار و به‌روزرسانی اپلیکیشن')),
  'uiux' => array('title' => 'طراحی رابط کاربری و تجربه کاربری (UI/UX)', 'description' => 'طراحی ظاهر و مسیر استفاده آسان از محصولات دیجیتال', 'items' => array('تحقیق کاربر و نیازسنجی', 'طراحی مسیر و سفر مشتری', 'معماری اطلاعات و ساختار صفحات', 'وایرفریم و نمونه اولیه', 'طراحی رابط کاربری وب‌سایت', 'طراحی رابط کاربری اپلیکیشن', 'طراحی سیستم طراحی و کتابخانه اجزا', 'آزمون کاربردپذیری و بهبود تجربه')),
  'software' => array('title' => 'طراحی و توسعه نرم‌افزارهای تجاری', 'description' => 'ساخت ابزارهای اختصاصی مدیریت کسب‌وکار', 'items' => array('نرم‌افزار مدیریت فروش و سفارش', 'CRM و مدیریت ارتباط با مشتری', 'نرم‌افزار حسابداری و مالی اختصاصی', 'مدیریت انبار و موجودی', 'صندوق فروشگاهی و POS نرم‌افزاری', 'اتوماسیون اداری و گردش کار', 'مدیریت منابع انسانی', 'داشبورد مدیریتی و گزارش‌گیری', 'سامانه‌های رزرو و نوبت‌دهی', 'نرم‌افزارهای تحت وب اختصاصی')),
  'modules' => array('title' => 'طراحی افزونه و ماژول نرم‌افزاری', 'description' => 'توسعه قابلیت‌های جدید برای سامانه‌ها', 'items' => array('افزونه وردپرس', 'افزونه ووکامرس', 'ماژول اختصاصی وب‌سایت', 'ماژول اختصاصی اپلیکیشن', 'اتصال و توسعه API', 'اتوماسیون و گردش‌کار', 'سفارشی‌سازی قالب و افزونه', 'رفع تداخل و توسعه افزونه‌های موجود')),
  'graphic' => array('title' => 'طراحی گرافیک و محتوای تبلیغاتی', 'description' => 'طراحی هویت بصری، اقلام چاپی و محتوای تبلیغاتی', 'items' => array('طراحی رابط کاربری UI', 'طراحی بنر و پوستر', 'طراحی کاتالوگ و بروشور', 'طراحی پست و استوری شبکه‌های اجتماعی', 'طراحی بسته‌بندی و لیبل', 'طراحی قالب و اجزای گرافیکی'), 'subcategories' => array('branding' => array('title' => 'هویت بصری و برندینگ', 'description' => 'طراحی پایه‌های دیداری و یکپارچه برند', 'items' => array('طراحی لوگو و نشانه تجاری', 'طراحی لوگوتایپ و لوگوی نوشتاری', 'تدوین رنگ‌بندی و پالت رنگ سازمانی', 'انتخاب و تدوین تایپوگرافی سازمانی', 'طراحی راهنمای هویت بصری و کتابچه برند', 'طراحی پک کامل برندینگ')), 'stationery' => array('title' => 'ست اداری و اقلام سازمانی', 'description' => 'طراحی اقلام رسمی و مکاتبات سازمانی', 'items' => array('طراحی سربرگ اداری', 'طراحی کارت ویزیت', 'طراحی پاکت نامه در ابعاد مختلف', 'طراحی فاکتور و فرم‌های اداری', 'طراحی پوشه و فولدر سازمانی', 'طراحی مهر و اقلام هویتی', 'طراحی ست اداری کامل')), 'print' => array('title' => 'طراحی اقلام چاپی و تبلیغاتی', 'description' => 'آماده‌سازی طرح‌های چاپی و تبلیغاتی', 'items' => array('طراحی تراکت و فلایر', 'طراحی بروشور و کاتالوگ', 'طراحی پوستر و استند', 'طراحی بنر محیطی و نمایشگاهی', 'طراحی لیبل و بسته‌بندی محصول', 'آماده‌سازی فایل چاپ و خروجی استاندارد')), 'social' => array('title' => 'محتوای بصری و شبکه‌های اجتماعی', 'description' => 'طراحی قالب‌های منسجم برای انتشار دیجیتال', 'items' => array('طراحی پست شبکه‌های اجتماعی', 'طراحی استوری و کاور', 'طراحی کاور ویدیو و هایلایت', 'طراحی قالب ثابت محتوایی', 'طراحی بنر تبلیغات دیجیتال')), 'gifts' => array('title' => 'هدایای تبلیغاتی', 'description' => 'طراحی و آماده‌سازی اقلام هدیه با هویت برند', 'items' => array('طراحی سررسید و دفتر یادداشت تبلیغاتی', 'طراحی خودکار و نوشت‌افزار تبلیغاتی', 'طراحی لیوان و ماگ تبلیغاتی', 'طراحی ساک دستی و بگ تبلیغاتی', 'طراحی پوشاک و هدایای پوشیدنی تبلیغاتی', 'طراحی بسته و پک هدیه سازمانی', 'طراحی اقلام نمایشگاهی و هدایای مناسبتی')))),
  'video' => array('title' => 'تولید و تدوین محتوای ویدیویی', 'description' => 'ساخت محتوای ویدیویی معرفی و تبلیغات', 'items' => array('تیزر تبلیغاتی', 'ویدیوی معرفی محصول', 'ویدیوی معرفی شرکت و خدمات', 'موشن‌گرافیک و انیمیشن', 'تدوین و اصلاح ویدیو', 'زیرنویس و آماده‌سازی نسخه شبکه اجتماعی', 'فیلم‌برداری و عکاسی محصول')),
  'hosting' => array('title' => 'دامنه و زیرساخت میزبانی', 'description' => 'ثبت، انتقال و راه‌اندازی زیرساخت آنلاین', 'items' => array('ثبت و انتقال دامنه', 'هاست اشتراکی', 'هاست وردپرس', 'سرور مجازی VPS', 'سرور اختصاصی و ابری', 'راه‌اندازی DNS و تنظیمات دامنه', 'انتقال سایت و سرویس بین میزبان‌ها', 'راه‌اندازی ایمیل سازمانی')),
  'security' => array('title' => 'امنیت و پشتیبانی زیرساخت وب', 'description' => 'حفاظت، نگهداری و رفع اشکال', 'items' => array('راه‌اندازی و تمدید SSL', 'افزایش امنیت وب‌سایت و سرور', 'پشتیبان‌گیری و بازیابی اطلاعات', 'به‌روزرسانی هسته و افزونه‌ها', 'رفع خطا و مشکلات فنی', 'پایش دسترس‌پذیری و عملکرد', 'پاک‌سازی بدافزار و آلودگی', 'نگهداری دوره‌ای و پشتیبانی فنی')),
  'payment' => array('title' => 'درگاه‌های پرداخت اینترنتی', 'description' => 'اتصال روش‌های دریافت وجه به وب‌سایت و اپلیکیشن', 'items' => array('درگاه پرداخت مستقیم بانکی', 'درگاه پرداخت واسط', 'درگاه پرداخت اقساطی و اعتباری', 'پرداخت با لینک و فاکتور', 'پرداخت اشتراکی و تمدید خودکار', 'اتصال درگاه به ووکامرس', 'اتصال درگاه به اپلیکیشن', 'مدیریت بازگشت وجه و وضعیت تراکنش')),
  'installments' => array('title' => 'درگاه‌های اعتباری و خرید اقساطی', 'description' => 'اتصال سرویس‌های پرداخت اعتباری و چندمرحله‌ای', 'items' => array('اتصال سرویس‌های خرید اعتباری', 'اتصال سرویس‌های پرداخت چهارقسطی', 'اتصال سرویس‌های BNPL', 'نمایش اعتبار و شرایط اقساط', 'اتصال به ووکامرس و فروشگاه', 'اتصال به اپلیکیشن و سامانه اختصاصی')),
  'identity' => array('title' => 'درگاه‌ها و سرویس‌های احراز هویت', 'description' => 'درگاه‌های استعلام هویت و تطبیق اطلاعات از سرویس‌دهنده‌های معتبر از جمله زحل', 'items' => array('درگاه احراز کد ملی و شماره همراه از طریق سامانه شاهکار', 'درگاه استعلام اطلاعات هویتی اشخاص حقیقی از ثبت احوال', 'درگاه تطبیق کد ملی با شماره شبا', 'درگاه تطبیق کد ملی با شماره کارت بانکی', 'درگاه استعلام نشانی و کد پستی', 'درگاه خواندن و تطبیق کد ملی از تصویر کارت ملی')),
  'marketplaces' => array('title' => 'اتصال به سامانه‌های فروش و مقایسه قیمت', 'description' => 'اتصال فروشگاه به کانال‌های فروش آنلاین', 'items' => array('اتصال به ترب', 'اتصال به ایمالز و موتورهای مقایسه', 'اتصال به مارکت‌پلیس‌ها', 'مدیریت فید محصولات', 'همگام‌سازی قیمت و موجودی', 'مدیریت سفارش‌های چندکاناله')),
  'api' => array('title' => 'اتصال به سامانه‌ها و خدمات آنلاین', 'description' => 'یکپارچه‌سازی سرویس‌های بیرونی با کسب‌وکار', 'items' => array('API سامانه‌های مالی و مالیاتی', 'API خدمات پستی و حمل‌ونقل', 'اتصال به سامانه‌های دولتی دارای دسترسی', 'اتصال به CRM و ERP', 'اتصال به سرویس‌های نقشه و موقعیت', 'اتصال به سرویس‌های آب‌وهوا و داده', 'طراحی وب‌سرویس و API اختصاصی', 'یکپارچه‌سازی و همگام‌سازی اطلاعات')),
  'messaging' => array('title' => 'پیامک و اطلاع‌رسانی هوشمند', 'description' => 'ارسال پیام‌های تراکنشی و ارتباطی', 'items' => array('پنل پیامک تبلیغاتی و خدماتی', 'پیامک OTP و رمز یک‌بارمصرف', 'پیامک ثبت‌نام و ورود', 'پیامک وضعیت سفارش و پرداخت', 'پیامک یادآوری و سررسید', 'ارسال پیامک گروهی و زمان‌بندی‌شده', 'اتصال پیامک به سایت و اپلیکیشن', 'پیام‌رسانی خودکار و اعلان‌ها')),
  'seo' => array('title' => 'سئو و بهینه‌سازی وب‌سایت', 'description' => 'بهبود ساختار فنی و دیده‌شدن در جست‌وجو', 'items' => array('سئوی فنی', 'تحقیق کلمات کلیدی', 'بهینه‌سازی صفحات و محتوا', 'ساختار لینک‌سازی داخلی', 'سئوی محلی و کسب‌وکار', 'بهینه‌سازی سرعت و Core Web Vitals', 'رفع خطاهای ایندکس و سرچ کنسول', 'سئوی فروشگاه و صفحات محصول')),
  'marketing' => array('title' => 'بازاریابی و تبلیغات دیجیتال', 'description' => 'جذب مخاطب و افزایش فروش آنلاین', 'items' => array('برنامه‌ریزی بازاریابی دیجیتال', 'مدیریت شبکه‌های اجتماعی', 'طراحی و اجرای کمپین تبلیغاتی', 'تبلیغات کلیکی و نمایشی', 'بازاریابی محتوایی', 'ایمیل مارکتینگ و پیامک مارکتینگ', 'قیف فروش و بهینه‌سازی نرخ تبدیل', 'تحلیل عملکرد کمپین‌ها')),
  'store' => array('title' => 'مدیریت و پشتیبانی فروشگاه اینترنتی', 'description' => 'خدمات اجرایی برای فروشگاه‌های راه‌اندازی‌شده', 'items' => array('ثبت و ورود محصولات و تنوع کالا', 'مدیریت دسته‌بندی و ویژگی محصولات', 'مدیریت سفارش‌ها و وضعیت ارسال', 'مدیریت موجودی و قیمت‌ها', 'تنظیم تخفیف و جشنواره فروش', 'اتصال پست، پیک و شرکت‌های حمل‌ونقل', 'پشتیبانی مشتریان و پیگیری سفارش', 'نگهداری فنی و رفع خطاهای فروشگاه', 'مدیریت مرجوعی و درخواست‌های مشتری', 'آموزش مدیریت فروشگاه')),
  'analytics' => array('title' => 'تحلیل داده و گزارش‌گیری تجاری', 'description' => 'تبدیل داده‌های فروش و مشتری به گزارش مدیریتی', 'items' => array('داشبورد مدیریتی و KPI', 'تحلیل فروش و سودآوری', 'تحلیل رفتار مشتری', 'تحلیل قیف خرید و نرخ تبدیل', 'گزارش موجودی و عملکرد محصولات', 'اتصال منابع داده و یکپارچه‌سازی', 'گزارش‌های دوره‌ای و سفارشی')),
);
$kg_internet_category = isset($_GET['kg_category']) && is_string($_GET['kg_category']) ? sanitize_key(wp_unslash($_GET['kg_category'])) : '';
$kg_internet_selected = isset($kg_internet_categories[$kg_internet_category]) ? $kg_internet_categories[$kg_internet_category] : null;
$kg_internet_subcategory = isset($_GET['kg_subcategory']) && is_string($_GET['kg_subcategory']) ? sanitize_key(wp_unslash($_GET['kg_subcategory'])) : '';
$kg_internet_nested = ($kg_internet_category === 'graphic' && $kg_internet_selected && isset($kg_internet_selected['subcategories'][$kg_internet_subcategory])) ? $kg_internet_selected['subcategories'][$kg_internet_subcategory] : null;
?>
<section class="kg-reference-service-blank kg-service-catalog-page kg-internet-commercial-page" aria-labelledby="kg-service-page-title">
 <a class="kg-internet-back" href="/?pagename=internet-commercial" <?php echo $kg_internet_selected ? '' : 'hidden'; ?>>‹ بازگشت به دسته‌بندی‌ها</a>
 <h1 id="kg-service-page-title"><?php echo $kg_internet_nested ? esc_html($kg_internet_nested['title']) : ($kg_internet_selected ? esc_html($kg_internet_selected['title']) : 'خدمات اینترنتی و تجاری'); ?></h1>
 <?php if ($kg_internet_selected) : ?>
 <?php if ($kg_internet_nested) : ?>
 <a class="kg-internet-back" href="/?pagename=internet-commercial&amp;kg_category=graphic">‹ بازگشت به طراحی گرافیک و محتوای تبلیغاتی</a>
 <p class="kg-internet-description"><?php echo esc_html($kg_internet_nested['description']); ?></p>
 <div class="kg-service-catalog-grid" aria-label="<?php echo esc_attr($kg_internet_nested['title']); ?>">
 <?php foreach ($kg_internet_nested['items'] as $kg_item) : ?><div class="kg-service-catalog-card kg-internet-leaf-card"><strong><?php echo esc_html($kg_item); ?></strong></div><?php endforeach; ?>
 </div>
 <?php elseif (!empty($kg_internet_selected['subcategories'])) : ?>
 <p class="kg-internet-description"><?php echo esc_html($kg_internet_selected['description']); ?></p>
 <div class="kg-service-catalog-grid" aria-label="زیرشاخه‌های طراحی گرافیک">
 <?php foreach ($kg_internet_selected['subcategories'] as $kg_sub_key => $kg_sub) : ?>
 <a class="kg-service-catalog-card" href="/?pagename=internet-commercial&amp;kg_category=graphic&amp;kg_subcategory=<?php echo esc_attr($kg_sub_key); ?>"><strong><?php echo esc_html($kg_sub['title']); ?></strong><small><?php echo esc_html($kg_sub['description']); ?></small></a>
 <?php endforeach; ?>
 </div>
 <h2 class="kg-internet-shared-title">سایر خدمات گرافیکی</h2>
 <div class="kg-service-catalog-grid"><?php foreach ($kg_internet_selected['items'] as $kg_item) : ?><div class="kg-service-catalog-card kg-internet-leaf-card"><strong><?php echo esc_html($kg_item); ?></strong></div><?php endforeach; ?></div>
 <?php else : ?>
 <p class="kg-internet-description"><?php echo esc_html($kg_internet_selected['description']); ?></p>
 <div class="kg-service-catalog-grid" aria-label="<?php echo esc_attr($kg_internet_selected['title']); ?>">
 <?php foreach ($kg_internet_selected['items'] as $kg_item) : ?>
  <div class="kg-service-catalog-card kg-internet-leaf-card"><strong><?php echo esc_html($kg_item); ?></strong></div>
 <?php endforeach; ?>
 </div>
 <?php endif; ?>
 <?php if (in_array($kg_internet_category, array('website','app'), true)) : ?>
 <h2 class="kg-internet-shared-title">امکانات و خدمات قابل اتصال</h2>
 <div class="kg-service-catalog-grid">
 <?php foreach (array('درگاه پرداخت اینترنتی و اقساطی','سرویس‌های احراز هویت و تطبیق اطلاعات','پنل پیامکی، OTP و اعلان هوشمند','اتصال به سامانه‌های فروش و مقایسه قیمت','اتصال API به سامانه‌های مالی، پستی و حمل‌ونقل','چت آنلاین و پشتیبانی مشتریان','افزونه‌ها و ماژول‌های اختصاصی','تحلیل داده و گزارش‌گیری') as $kg_shared_item) : ?>
  <div class="kg-service-catalog-card kg-internet-leaf-card"><strong><?php echo esc_html($kg_shared_item); ?></strong></div>
 <?php endforeach; ?>
 <?php endif; ?>
 </div>
 <?php else : ?>
 <div class="kg-service-catalog-grid" aria-label="دسته‌بندی خدمات اینترنتی و تجاری">
<a class="kg-service-catalog-card" href="/?pagename=internet-commercial&amp;kg_category=website"><strong>طراحی و ساخت وب‌سایت</strong><small>طراحی و پیاده‌سازی انواع وب‌سایت</small></a>
<a class="kg-service-catalog-card" href="/?pagename=internet-commercial&amp;kg_category=app"><strong>طراحی و ساخت اپلیکیشن</strong><small>طراحی و توسعه اپلیکیشن‌های موبایل و وب</small></a>
<a class="kg-service-catalog-card" href="/?pagename=internet-commercial&amp;kg_category=uiux"><strong>طراحی رابط کاربری و تجربه کاربری (UI/UX)</strong><small>طراحی ظاهر و مسیر استفاده آسان از محصولات دیجیتال</small></a>
<a class="kg-service-catalog-card" href="/?pagename=internet-commercial&amp;kg_category=software"><strong>طراحی و توسعه نرم‌افزارهای تجاری</strong><small>ساخت ابزارهای اختصاصی مدیریت کسب‌وکار</small></a>
<a class="kg-service-catalog-card" href="/?pagename=internet-commercial&amp;kg_category=modules"><strong>طراحی افزونه و ماژول نرم‌افزاری</strong><small>توسعه قابلیت‌های جدید برای سامانه‌ها</small></a>
<a class="kg-service-catalog-card" href="/?pagename=internet-commercial&amp;kg_category=graphic"><strong>طراحی گرافیک و محتوای تبلیغاتی</strong><small>تولید اقلام بصری برند و تبلیغات</small></a>
<a class="kg-service-catalog-card" href="/?pagename=internet-commercial&amp;kg_category=video"><strong>تولید و تدوین محتوای ویدیویی</strong><small>ساخت محتوای ویدیویی معرفی و تبلیغات</small></a>
<a class="kg-service-catalog-card" href="/?pagename=internet-commercial&amp;kg_category=hosting"><strong>دامنه و زیرساخت میزبانی</strong><small>ثبت، انتقال و راه‌اندازی زیرساخت آنلاین</small></a>
<a class="kg-service-catalog-card" href="/?pagename=internet-commercial&amp;kg_category=security"><strong>امنیت و پشتیبانی زیرساخت وب</strong><small>حفاظت، نگهداری و رفع اشکال</small></a>
<a class="kg-service-catalog-card" href="/?pagename=internet-commercial&amp;kg_category=payment"><strong>درگاه‌های پرداخت اینترنتی</strong><small>اتصال روش‌های دریافت وجه به وب‌سایت و اپلیکیشن</small></a>
<a class="kg-service-catalog-card" href="/?pagename=internet-commercial&amp;kg_category=installments"><strong>درگاه‌های اعتباری و خرید اقساطی</strong><small>اتصال سرویس‌های پرداخت اعتباری و چندمرحله‌ای</small></a>
<a class="kg-service-catalog-card" href="/?pagename=internet-commercial&amp;kg_category=identity"><strong>درگاه‌ها و سرویس‌های احراز هویت</strong><small>اتصال فنی به سرویس‌های شناسایی و اعتبارسنجی</small></a>
<a class="kg-service-catalog-card" href="/?pagename=internet-commercial&amp;kg_category=marketplaces"><strong>اتصال به سامانه‌های فروش و مقایسه قیمت</strong><small>اتصال فروشگاه به کانال‌های فروش آنلاین</small></a>
<a class="kg-service-catalog-card" href="/?pagename=internet-commercial&amp;kg_category=api"><strong>اتصال به سامانه‌ها و خدمات آنلاین</strong><small>یکپارچه‌سازی سرویس‌های بیرونی با کسب‌وکار</small></a>
<a class="kg-service-catalog-card" href="/?pagename=internet-commercial&amp;kg_category=messaging"><strong>پیامک و اطلاع‌رسانی هوشمند</strong><small>ارسال پیام‌های تراکنشی و ارتباطی</small></a>
<a class="kg-service-catalog-card" href="/?pagename=internet-commercial&amp;kg_category=seo"><strong>سئو و بهینه‌سازی وب‌سایت</strong><small>بهبود ساختار فنی و دیده‌شدن در جست‌وجو</small></a>
<a class="kg-service-catalog-card" href="/?pagename=internet-commercial&amp;kg_category=marketing"><strong>بازاریابی و تبلیغات دیجیتال</strong><small>جذب مخاطب و افزایش فروش آنلاین</small></a>
<a class="kg-service-catalog-card" href="/?pagename=internet-commercial&amp;kg_category=store"><strong>مدیریت و پشتیبانی فروشگاه اینترنتی</strong><small>خدمات اجرایی برای فروشگاه‌های راه‌اندازی‌شده</small></a>
<a class="kg-service-catalog-card" href="/?pagename=internet-commercial&amp;kg_category=analytics"><strong>تحلیل داده و گزارش‌گیری تجاری</strong><small>تبدیل داده‌های فروش و مشتری به گزارش مدیریتی</small></a>
 </div>
 <a class="kg-studio-feature-card" href="/#kg-design-studio-title">
  <span class="kg-studio-feature-mark" aria-hidden="true">✦</span>
  <span><strong>استودیو طراحی کارگزار</strong><small>ورود به ماژول طراحی لوگو، هویت بصری و اقلام سازمانی برند</small></span>
  <b aria-hidden="true">‹</b>
 </a>
 <?php endif; ?>
</section>
<?php elseif ($kg_slug === 'documents-certifications') : ?>
<section class="kg-reference-service-blank kg-service-catalog-page kg-doc-cert-page" aria-labelledby="kg-service-page-title" data-kg-catalog="documents-certifications">
 <h1 id="kg-service-page-title">مدارک و تأییدیه‌ها</h1>
 <div class="kg-service-catalog-grid kg-doc-cert-grid" aria-label="فهرست مدارک و تأییدیه‌ها">
  <div class="kg-service-catalog-card kg-commercial-card" aria-label="انتخاب نوع کارت بازرگانی">
   <div class="kg-commercial-card-options">
    <button type="button" aria-pressed="false">کارت بازرگانی اشخاص حقیقی</button>
    <button type="button" aria-pressed="false">کارت بازرگانی اشخاص حقوقی</button>
   </div>
  </div>
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>کارت بهداشت</strong></button>
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>گواهینامه فنی و حرفه‌ای</strong><small>انواع گواهینامه‌های فنی و حرفه‌ای کشور</small></button>
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>گواهی احکام تجارت و کسب‌وکار</strong></button>
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>گواهی عدم اعتیاد</strong></button>
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>تأییدیه پلیس اماکن عمومی</strong></button>
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>تأییدیه بهداشت محیط</strong></button>
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>علامت استاندارد</strong></button>
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>سیب سلامت</strong></button>
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>پرونده مالیاتی</strong></button>
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>کد رهگیری</strong></button>
 </div>
</section>
<?php elseif ($kg_slug === 'banking-services') : ?>
<section class="kg-reference-service-blank kg-service-catalog-page kg-banking-service-page" aria-labelledby="kg-service-page-title" data-kg-catalog="banking-services">
 <h1 id="kg-service-page-title">خدمات بانکی</h1>
 <div class="kg-service-catalog-grid kg-banking-service-grid" aria-label="فهرست خدمات بانکی">
  <div class="kg-service-catalog-card"><strong>افتتاح حساب جاری</strong><small>افتتاح حساب جاری اشخاص حقیقی و حقوقی</small></div>
  <div class="kg-service-catalog-card"><strong>رفع سوءاثر چک</strong><small>پیگیری فرایند رفع سوءاثر چک و محدودیت‌های بانکی مرتبط</small></div>
  <div class="kg-service-catalog-card"><strong>دستگاه کارت‌خوان</strong><small>درخواست و پیگیری دریافت و راه‌اندازی دستگاه کارت‌خوان فروشگاهی</small></div>
 </div>
</section>
<?php elseif ($kg_slug === 'property-contracts') : ?>
<section class="kg-reference-service-blank kg-service-catalog-page kg-property-service-page" aria-labelledby="kg-service-page-title" data-kg-catalog="property-contracts">
 <h1 id="kg-service-page-title">خدمات ملکی</h1>
 <div class="kg-service-catalog-grid" aria-label="خدمات ملکی">
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>تنظیم و ثبت قرارداد خرید و فروش املاک</strong></button>
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>تنظیم و ثبت قرارداد اجاره املاک</strong></button>
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>کد رهگیری</strong></button>
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>معرفی و تأمین املاک تجاری و اداری برای کسب‌وکارها</strong></button>
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>اجاره دفاتر کاری ساعتی</strong><small>فضای کاری و دفتر مجهز برای استفاده کوتاه‌مدت و ساعتی</small></button>
 </div>
</section>
<?php elseif ($kg_slug === 'legal-contractual') : ?>
<section class="kg-reference-service-blank kg-service-catalog-page kg-legal-contract-page" aria-labelledby="kg-service-page-title" data-kg-catalog="legal-contractual">
 <h1 id="kg-service-page-title">خدمات حقوقی و قراردادی</h1>
 <div class="kg-service-catalog-grid" aria-label="دسته‌بندی انواع قراردادها">
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>قراردادهای کاری و استخدامی</strong><small>استخدام، همکاری، کار موقت و دائم و توافق‌های پرسنلی</small></button>
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>قراردادهای پیمانکاری و اجرای پروژه</strong><small>پیمانکاری عمومی، اجرای پروژه، ساخت و نصب</small></button>
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>قراردادهای ارائه خدمات و مشاوره</strong><small>خدمات تخصصی، مشاوره، پشتیبانی و برون‌سپاری</small></button>
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>قراردادهای خرید و فروش</strong><small>خرید و فروش کالا، تجهیزات و محصولات</small></button>
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>قراردادهای مشارکت و سرمایه‌گذاری</strong><small>مشارکت مدنی، همکاری تجاری و سرمایه‌گذاری</small></button>
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>قراردادهای محرمانگی و عدم افشا</strong><small>حفظ اطلاعات محرمانه و تعهد عدم افشای اطلاعات</small></button>
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>قراردادهای نمایندگی و عاملیت</strong><small>نمایندگی فروش، توزیع، بازاریابی و عاملیت</small></button>
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>قراردادهای مالی و تسویه‌حساب</strong><small>قرض، بدهی، بازپرداخت، تسویه و تعهدات مالی</small></button>
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>توافق‌نامه‌ها و تعهدنامه‌های عمومی</strong><small>توافق‌نامه همکاری، اقرارنامه و تعهدنامه‌های متداول</small></button>
  <button type="button" class="kg-service-catalog-card" aria-pressed="false"><strong>قراردادهای آماده</strong><small>دسترسی به نمونه قراردادهای آماده برای مطالعه، چاپ و دانلود نسخه‌های قابل ویرایش</small></button>
  <a class="kg-service-catalog-card kg-contract-ai-link" href="/?pagename=business-companion#kg-contract-management"><strong>تنظیم قرارداد با هوش مصنوعی</strong><small>ورود مستقیم به ماژول مدیریت قراردادها در صفحه همراه کسب‌وکار کارگزار</small></a>
 </div>
</section>
<?php elseif (isset($kg_card_detail_pages[$kg_slug])) : ?>
<?php $kg_detail = $kg_card_detail_pages[$kg_slug]; ?>
<section class="kg-reference-service-blank kg-service-catalog-page kg-card-detail-page" aria-labelledby="kg-service-page-title">
 <?php if ($kg_slug === 'account-support') : ?>
 <h1 id="kg-service-page-title"><?php echo esc_html($kg_detail['title']); ?></h1>
 <div class="kg-support-contact-grid" aria-label="راه‌های تماس و پشتیبانی">
  <div class="kg-support-contact-card is-pending"><span class="simple-ico" aria-hidden="true">☎</span><strong>تماس تلفنی</strong></div>
  <div class="kg-support-contact-card is-pending"><span class="simple-ico" aria-hidden="true">◉</span><strong>تماس واتساپ</strong></div>
  <a class="kg-support-contact-card" href="https://mail.google.com/mail/?view=cm&amp;fs=1&amp;to=info%40kargozarr.ir" target="_blank" rel="noopener"><span class="simple-ico" aria-hidden="true">✉</span><strong>ارسال ایمیل</strong></a>
  <div class="kg-support-contact-card is-pending"><span class="simple-ico" aria-hidden="true">☏</span><strong>چت‌بات بله</strong></div>
 </div>
 <?php elseif ($kg_slug === 'account-requests') : ?>
 <h1 id="kg-service-page-title"><?php echo esc_html($kg_detail['title']); ?></h1>
 <div id="kg-account-requests-list" class="kg-account-requests-list" aria-live="polite"></div>
 <?php elseif ($kg_slug === 'account-ticket' || $kg_slug === 'account-inbox') : ?>
 <h1 id="kg-service-page-title"><?php echo esc_html($kg_detail['title']); ?></h1>
 <div id="<?php echo $kg_slug === 'account-ticket' ? 'kg-account-ticket-root' : 'kg-account-inbox-root'; ?>" class="kg-account-plugin-root"></div>
 <?php else : ?>
 <h1 id="kg-service-page-title"><?php echo esc_html($kg_detail['title']); ?></h1>
 <div class="kg-service-catalog-grid" aria-label="<?php echo esc_attr($kg_detail['title']); ?>">
 <?php foreach ($kg_detail['items'] as $kg_detail_item) : ?><div class="kg-service-catalog-card kg-internet-leaf-card"><strong><?php echo esc_html($kg_detail_item); ?></strong></div><?php endforeach; ?>
 </div>
 <?php endif; ?>
 <a class="kg-internet-back kg-card-detail-back" href="<?php echo esc_url(home_url('/?pagename=' . $kg_detail['parent'])); ?>">‹ بازگشت به <?php echo esc_html($kg_detail['parent_title']); ?></a>
</section>
<?php elseif (isset($kg_account_legal_pages[$kg_slug])) : ?>
<?php
$kg_legal_content = array(
 'terms' => array(
  array('title'=>'۱. معرفی و پذیرش شرایط','paragraphs'=>array('این وب‌سایت با نام و نشان کارگزار، بستری برای معرفی، ارائه و پیگیری خدمات اداری، تجاری و توسعه کسب‌وکار است. استفاده از وب‌سایت، ایجاد حساب کاربری یا ثبت درخواست به‌منزله مطالعه و پذیرش مفاد این صفحه در حدود قوانین لازم‌الاجراست. در صورت عدم موافقت با شرایط، از ثبت درخواست یا استفاده از خدمات خودداری کنید.')),
  array('title'=>'۲. حساب کاربری و صحت اطلاعات','paragraphs'=>array('کاربر متعهد است اطلاعات هویتی، شماره همراه، اطلاعات تماس و مدارک ارسالی را صحیح، کامل و به‌روز وارد کند. مسئولیت استفاده از حساب و حفاظت از کدهای یک‌بارمصرف و اطلاعات ورود بر عهده کاربر است. هرگونه استفاده از حساب با اطلاع یا قصور کاربر، تا زمان اعلام و بررسی موضوع، به حساب همان کاربر منتسب خواهد بود.','در صورت مشاهده دسترسی غیرمجاز، اشتباه در اطلاعات یا احتمال سوءاستفاده، کاربر باید در اسرع وقت از طریق راه‌های ارتباطی اعلام‌شده اطلاع دهد.')),
  array('title'=>'۳. ثبت درخواست و ارائه خدمات','paragraphs'=>array('ثبت درخواست در وب‌سایت به‌تنهایی به معنی پذیرش نهایی، انعقاد قرارداد یا تضمین صدور مجوز و تأییدیه از سوی مراجع ثالث نیست. شروع کار، دامنه تعهدات، زمان‌بندی، مدارک لازم، هزینه‌ها و شیوه پرداخت حسب مورد در توضیحات خدمت، پیش‌فاکتور، توافق یا قرارداد مربوط مشخص می‌شود.','کارگزار خدمات را در حدود موضوع توافق‌شده و با اتکا به اطلاعات و مدارک ارائه‌شده از سوی کاربر پیگیری می‌کند. ارائه نتیجه نهایی در موارد وابسته به تصمیم مراجع دولتی، عمومی، بانکی یا سایر اشخاص ثالث، تابع ضوابط و تصمیم همان مراجع است.')),
  array('title'=>'۴. هزینه‌ها، پرداخت و انصراف','paragraphs'=>array('مبالغ و شرایط پرداخت هر خدمت پیش از سفارش یا در پیشنهاد مالی مربوط اعلام می‌شود. هزینه‌های دولتی، عوارض، حق‌الثبت، هزینه اشخاص ثالث و سایر مخارج، مگر آنکه صریحاً در پیشنهاد خدمت درج شده باشد، جداگانه محاسبه می‌شود.','شرایط لغو، انصراف، استرداد وجه و تسویه کار انجام‌شده تابع توافق اختصاصی همان خدمت و قوانین لازم‌الاجراست. در صورت شروع عملیات یا پرداخت هزینه به مراجع و تأمین‌کنندگان ثالث، امکان استرداد تمام مبلغ لزوماً وجود ندارد و وضعیت بر اساس مستندات بررسی می‌شود.')),
  array('title'=>'۵. مدارک، محتوا و حقوق مالکیت','paragraphs'=>array('کاربر تضمین می‌کند حق قانونی ارسال و استفاده از مدارک، تصاویر، اسناد و اطلاعاتی را که در سامانه بارگذاری می‌کند دارد و محتوای ارسالی ناقض حقوق اشخاص دیگر یا قوانین نیست. مسئولیت اصالت و صحت مدارک و مجوز استفاده از آن‌ها بر عهده ارسال‌کننده است.','محتوا، طراحی، نشان‌ها، متن‌ها و اجزای اختصاصی وب‌سایت متعلق به صاحبان حقوق مربوط است. بازنشر یا بهره‌برداری تجاری از آن‌ها بدون مجوز کتبی صاحب حق مجاز نیست؛ مگر در مواردی که قانون اجازه داده باشد.')),
  array('title'=>'۶. استفاده مجاز و رفتار کاربران','paragraphs'=>array('استفاده از وب‌سایت برای ارسال اطلاعات خلاف واقع، جعل یا دست‌کاری اسناد، نقض حقوق دیگران، اخلال در سامانه، دسترسی غیرمجاز، انتشار بدافزار، ارسال پیام ناخواسته یا هر فعالیت مغایر قانون ممنوع است. کارگزار می‌تواند در صورت مشاهده قرائن تخلف، دسترسی یا رسیدگی به درخواست را تا بررسی موضوع محدود کند و در موارد لازم موضوع را از مسیر قانونی پیگیری نماید.')),
  array('title'=>'۷. حدود مسئولیت و خدمات اشخاص ثالث','paragraphs'=>array('کارگزار برای ارائه برخی خدمات ممکن است از درگاه‌های پرداخت، سامانه‌های دولتی، شرکت‌های حمل‌ونقل، پیام‌رسان‌ها یا سایر ارائه‌دهندگان مستقل استفاده کند. عملکرد، دسترس‌پذیری، سیاست‌ها و تصمیم‌های این اشخاص خارج از کنترل مستقیم کارگزار است و تابع شرایط و مقررات خود آن‌ها خواهد بود.','کارگزار در حدود قوانین مسئول خسارت مستقیم ناشی از قصور اثبات‌شده خود در اجرای تعهدات قراردادی است. اختلال اینترنت، قطعی زیرساخت، حوادث خارج از کنترل متعارف و تصمیم مراجع ذی‌صلاح، حسب مورد در ارزیابی مسئولیت و زمان انجام خدمت لحاظ می‌شود. هیچ‌یک از مفاد این صفحه حقوقی را که به موجب قانون قابل اسقاط نیست محدود نمی‌کند.')),
  array('title'=>'۸. تغییر شرایط و حل اختلاف','paragraphs'=>array('کارگزار می‌تواند برای انطباق با تغییر خدمات یا قوانین، این شرایط را اصلاح کند. نسخه به‌روز از همین صفحه منتشر می‌شود و تاریخ آخرین به‌روزرسانی در صفحه درج خواهد شد. ادامه استفاده پس از انتشار تغییرات، به معنی پذیرش شرایط جدید در حدود قانون است.','در صورت بروز اختلاف، طرفین ابتدا برای حل‌وفصل موضوع از طریق مذاکره و بررسی مستندات تلاش می‌کنند؛ در صورت عدم حصول توافق، مراجع صالح قانونی محل رسیدگی خواهند بود.')),
  array('title'=>'۹. ارتباط با کارگزار','paragraphs'=>array('برای پرسش درباره شرایط استفاده یا اعلام تخلف و مغایرت، از بخش تماس و پشتیبانی وب‌سایت یا نشانی ایمیل info@kargozarr.ir استفاده کنید.'))
 ),
 'privacy-policy' => array(
  array('title'=>'۱. دامنه و هدف این سیاست','paragraphs'=>array('این سیاست توضیح می‌دهد کارگزار در زمان بازدید از وب‌سایت، ایجاد حساب، ثبت درخواست و استفاده از خدمات، چه داده‌هایی را ممکن است دریافت و چگونه از آن‌ها استفاده کند. استفاده از وب‌سایت به معنی آگاهی از مفاد این سیاست است. پردازش اطلاعات در چارچوب قوانین و مقررات لازم‌الاجرا انجام می‌شود.')),
  array('title'=>'۲. اطلاعاتی که ممکن است دریافت شود','paragraphs'=>array('بسته به نوع خدمت، داده‌های زیر ممکن است دریافت شود:','• اطلاعات هویتی و تماس مانند نام و نام خانوادگی، شماره همراه، نشانی و ایمیل؛ • اطلاعات حساب مانند شناسه کاربری و سوابق ورود؛ • اطلاعات درخواست‌ها، مکاتبات پشتیبانی و پیام‌ها؛ • مدارک و مستنداتی که کاربر برای انجام خدمت بارگذاری می‌کند؛ • اطلاعات تراکنش و پرداخت که حسب مورد از طریق ارائه‌دهنده درگاه دریافت یا تأیید می‌شود؛ • داده‌های فنی مانند نشانی IP، نوع مرورگر، دستگاه، گزارش خطا و داده‌های ضروری کوکی‌ها.')),
  array('title'=>'۳. هدف از استفاده از اطلاعات','paragraphs'=>array('اطلاعات برای ایجاد و مدیریت حساب، احراز هویت در حد نیاز خدمت، بررسی و پیگیری درخواست‌ها، ارائه پشتیبانی، تهیه اسناد و مکاتبات، اطلاع‌رسانی وضعیت خدمت، ثبت و پیگیری پرداخت‌ها، ارتقای امنیت و کیفیت سامانه، رسیدگی به شکایت‌ها و انجام تکالیف قانونی استفاده می‌شود. استفاده از داده برای هدفی ناسازگار با این موارد، جز با رضایت یا مجوز قانونی مقتضی انجام نخواهد شد.')),
  array('title'=>'۴. دسترسی و اشتراک‌گذاری اطلاعات','paragraphs'=>array('دسترسی به اطلاعات در داخل مجموعه به افرادی محدود می‌شود که برای انجام وظایف خود به آن نیاز دارند. در صورت ضرورت ارائه خدمت، ممکن است بخش مرتبطی از اطلاعات با رضایت یا مجوز قانونی و در حد ضرورت در اختیار مراجع صادرکننده مجوز، سازمان‌های ذی‌صلاح، مشاوران یا تأمین‌کنندگان فنی و پرداخت قرار گیرد.','اطلاعات در پاسخ به دستور معتبر مراجع قانونی یا برای دفاع و پیگیری حقوق مشروع، در حدود الزام قانونی قابل ارائه است. اطلاعات شخصی کاربران برای فروش یا بازاریابی مستقل در اختیار اشخاص ثالث قرار داده نمی‌شود؛ مگر با رضایت کاربر یا مجوز قانونی.')),
  array('title'=>'۵. نگهداری و امنیت اطلاعات','paragraphs'=>array('کارگزار از تدابیر فنی و سازمانی متناسب با ماهیت اطلاعات برای کاهش خطر دسترسی، افشا، تغییر یا تخریب غیرمجاز استفاده می‌کند. با این حال، انتقال داده در اینترنت و نگهداری الکترونیکی بدون ریسک مطلق نیست و امنیت صددرصدی قابل تضمین نیست.','اطلاعات تا زمانی نگهداری می‌شود که برای ارائه خدمت، پاسخ‌گویی، پیگیری اختلاف یا انجام تکالیف قانونی ضرورت داشته باشد؛ سپس حسب مورد حذف، ناشناس‌سازی یا مطابق الزامات قانونی بایگانی می‌شود.')),
  array('title'=>'۶. کوکی‌ها و داده‌های فنی','paragraphs'=>array('وب‌سایت ممکن است از کوکی‌ها یا فناوری‌های مشابه برای حفظ نشست ورود، عملکردهای ضروری، امنیت و بهبود تجربه کاربری استفاده کند. کاربر می‌تواند از تنظیمات مرورگر، ذخیره کوکی‌ها را محدود یا پاک کند؛ اما این کار ممکن است موجب اختلال در ورود یا برخی امکانات شود.')),
  array('title'=>'۷. حقوق و درخواست‌های کاربران','paragraphs'=>array('کاربر می‌تواند برای مشاهده، اصلاح یا به‌روزرسانی اطلاعات حساب و اعلام مغایرت، از امکانات حساب کاربری یا پشتیبانی استفاده کند. درخواست حذف یا محدودسازی نگهداری اطلاعات با توجه به تعهدات قراردادی، سوابق مالی و الزامات قانونی بررسی می‌شود و ممکن است حذف برخی سوابق در دوره نگهداری الزامی ممکن نباشد.')),
  array('title'=>'۸. اطلاعات اشخاص دیگر و کاربران کم‌سن','paragraphs'=>array('کاربر نباید بدون مجوز قانونی، اطلاعات یا مدارک متعلق به اشخاص دیگر را ارسال کند. اگر ارائه خدمت مستلزم اطلاعات شخص ثالث باشد، ارسال‌کننده باید مبنای قانونی و مجوز لازم را داشته باشد. استفاده افراد فاقد اهلیت قانونی باید با رعایت مقررات و از طریق ولی یا نماینده قانونی انجام شود.')),
  array('title'=>'۹. تغییرات سیاست و تماس','paragraphs'=>array('این سیاست ممکن است متناسب با تغییر خدمات یا قوانین اصلاح شود. نسخه جاری در همین صفحه منتشر خواهد شد. برای درخواست‌های مرتبط با داده‌های شخصی و حریم خصوصی، از بخش پشتیبانی یا ایمیل info@kargozarr.ir استفاده کنید.'))
 )
);
?>
<section class="kg-reference-service-blank kg-account-legal-placeholder" aria-labelledby="kg-service-page-title">
 <h1 id="kg-service-page-title"><?php echo esc_html($kg_account_legal_pages[$kg_slug]); ?></h1>
 <p class="kg-account-legal-updated">آخرین به‌روزرسانی: ۴ دی ۱۴۰۵</p>
 <?php foreach ($kg_legal_content[$kg_slug] as $kg_legal_section) : ?>
 <article class="kg-account-legal-section">
  <h2><?php echo esc_html($kg_legal_section['title']); ?></h2>
  <?php foreach ($kg_legal_section['paragraphs'] as $kg_legal_paragraph) : ?><p><?php echo esc_html($kg_legal_paragraph); ?></p><?php endforeach; ?>
 </article>
 <?php endforeach; ?>
</section>
<?php elseif ($kg_account_subpage_mode && !isset($kg_sections[$kg_slug]) && !isset($kg_card_detail_pages[$kg_slug]) && !$kg_is_service_blank_page && !in_array($kg_slug, array('documents','customer-info','identity-verification','trade-license','home-business-license','commercial-card','establishment-license'), true)) : ?>
<section class="kg-reference-service-blank kg-account-legal-placeholder" aria-labelledby="kg-service-page-title">
 <h1 id="kg-service-page-title">این بخش</h1>
</section>
<?php elseif ($kg_is_service_blank_page) : ?>
<section class="kg-reference-service-blank" aria-labelledby="kg-service-page-title"><h1 id="kg-service-page-title"><?php echo esc_html($kg_service_blank_pages[$kg_slug]); ?></h1></section>
<?php elseif (in_array($kg_slug, array('documents','customer-info','identity-verification','trade-license','home-business-license','commercial-card','establishment-license'), true)) : ?>
<header class="kg-documents-topbar"><a href="<?php echo esc_url(home_url('/?pagename=account')); ?>" class="kg-documents-back">‹ <span>بازگشت</span></a><h1><?php echo esc_html(array('documents'=>'مدارک و مستندات','customer-info'=>'اطلاعات کاربری','identity-verification'=>'احراز هویت','business-permits'=>'مجوزهای کسب‌وکار','trade-license'=>'جواز کسب‌وکار صنفی','home-business-license'=>'جواز کسب‌وکار خانگی','commercial-card'=>'کارت بازرگانی','establishment-license'=>'جوازهای تأسیس','brand-ip'=>'ثبت برند و مالکیت فکری','company-registration'=>'ثبت شرکت')[$kg_slug] ?? ''); ?></h1><span class="kg-documents-topbar-spacer"></span></header>
<?php else : ?>
<?php if (!$kg_account_panel_mode && $kg_slug !== 'modules') { kg_slider_render_shared_banner(); do_action('kg_kargozar_marquee_render'); } ?>
<?php endif; ?>
<?php if (!$kg_is_service_blank_page && !isset($kg_card_detail_pages[$kg_slug]) && isset($kg_sections[$kg_slug])) { $kg_section_inline_style = ($kg_account_panel_mode && $kg_slug === 'account') ? 'class="page active" style="display:block!important;visibility:visible!important;opacity:1!important;min-height:280px!important;background:#0C0C0C!important;color:#FFFFFF!important;"' : 'class="page active" style="display:block!important;visibility:visible!important;opacity:1!important;min-height:280px!important;background:#f7f7fa!important;color:#252333!important;"'; echo str_replace('class="page active"', $kg_section_inline_style, $kg_sections[$kg_slug]); } ?>
</main>

<style>
/* Service-store: enforce four equal columns on every viewport and keep cards black. */
.kg-modules-page .kg-tool-section[aria-labelledby="kg-services-title"] .kg-services-tools-grid{
 display:grid!important;
 grid-template-columns:repeat(4,minmax(0,1fr))!important;
 grid-auto-flow:row!important;
 grid-auto-rows:minmax(76px,auto)!important;
 gap:12px 14px!important;
 width:100%!important;
 max-width:none!important;
 align-items:stretch!important;
 justify-items:stretch!important;
}
.kg-modules-page .kg-tool-section[aria-labelledby="kg-services-title"] .kg-services-tools-grid > .kg-tool-card{
 grid-column:span 1!important;
 grid-row:auto!important;
 width:100%!important;
 min-width:0!important;
 max-width:none!important;
 min-height:76px!important;
 height:auto!important;
 box-sizing:border-box!important;
 display:flex!important;
 flex-direction:row!important;
 align-items:center!important;
 justify-content:center!important;
 margin:0!important;
 padding:10px 8px!important;
 background:#0C0C0C!important;
 border:1px solid #FF9412!important;
 border-radius:10px!important;
 color:#FFFFFF!important;
 text-align:center!important;
}
.kg-modules-page .kg-tool-section[aria-labelledby="kg-services-title"] .kg-services-tools-grid > .kg-tool-card .kg-tool-name{
 display:block!important;
 width:100%!important;
 margin:0!important;
 padding:0!important;
 color:#FFFFFF!important;
 font-size:14px!important;
 font-weight:700!important;
 line-height:1.45!important;
 text-align:center!important;
}
.kg-modules-page .kg-tool-section[aria-labelledby="kg-services-title"] .kg-services-tools-grid > .kg-tool-card.kg-service-light-active{
 background:#0C0C0C!important;
 border-color:#FF9412!important;
 box-shadow:0 0 9px rgba(255,148,18,.95),0 0 20px rgba(255,148,18,.7),inset 0 0 14px rgba(255,148,18,.16)!important;
}
.kg-modules-page .kg-tool-section[aria-labelledby="kg-services-title"] .kg-services-tools-grid > .kg-tool-card:hover{
 background:#0C0C0C!important;
 border-color:#FF9412!important;
}
@media(max-width:640px){
 .kg-modules-page .kg-tool-section[aria-labelledby="kg-services-title"] .kg-services-tools-grid{
  grid-template-columns:repeat(4,minmax(0,1fr))!important;
  gap:9px 8px!important;
 }
 .kg-modules-page .kg-tool-section[aria-labelledby="kg-services-title"] .kg-services-tools-grid > .kg-tool-card{
  grid-column:span 1!important;
  min-height:64px!important;
  padding:7px 4px!important;
 }
 .kg-modules-page .kg-tool-section[aria-labelledby="kg-services-title"] .kg-services-tools-grid > .kg-tool-card .kg-tool-name{
  font-size:11px!important;
  line-height:1.35!important;
 }
}
</style>
<script>
(function(){
 const grid=document.querySelector('.kg-modules-page .kg-services-tools-grid[aria-label="فهرست خدمات کارگزار"]');
 if(!grid || grid.dataset.serviceLight==='running') return;
 const cards=Array.from(grid.querySelectorAll(':scope > .kg-tool-card'));
 if(cards.length!==20) return;
 grid.dataset.serviceLight='running';
 let previous=-1;
 let active=null;
 const choose=()=>{
  const pool=cards.map((card,index)=>index).filter(index=>index!==previous);
  return pool[Math.floor(Math.random()*pool.length)];
 };
 const cycle=()=>{
  if(active!==null){
   cards[active].classList.remove('kg-service-light-active');
   previous=active;
   active=null;
   window.setTimeout(cycle,450+Math.floor(Math.random()*950));
   return;
  }
  active=choose();
  cards[active].classList.add('kg-service-light-active');
  window.setTimeout(cycle,650+Math.floor(Math.random()*850));
 };
 cycle();
})();</script>

<?php /* Footer visual refinements are defined in style.css. */ ?>
