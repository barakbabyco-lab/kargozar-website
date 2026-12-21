<?php
if (!defined('ABSPATH')) { exit; }
$kg_requested_slug = (isset($_GET['pagename']) && is_string($_GET['pagename'])) ? sanitize_title(wp_unslash($_GET['pagename'])) : get_query_var('pagename');
$kg_page_id_slug = (isset($_GET['page_id']) && is_scalar($_GET['page_id'])) ? get_post_field('post_name', absint($_GET['page_id'])) : '';
$kg_current_slug = get_post_field('post_name', get_queried_object_id());
$kg_slug = sanitize_title($kg_requested_slug ?: ($kg_page_id_slug ?: $kg_current_slug));
if (!$kg_slug) { $kg_slug = 'services'; }
$kg_sections = array(
  'services' => '<section class="page active" id="page-services"><span id="services"></span>
  <div class="page-intro"><div><div class="eyebrow">خدمات اداری و تجاری</div><h1>خدمات ما</h1><p>خدمت موردنیازتان را انتخاب کنید؛ هر خدمت به‌صورت مستقل قابل سفارش است.</p><p><a href="/service-categories/licenses" style="color:#4B0082;text-decoration:underline;font-weight:700">راهنمای کامل مجوزهای کسب‌وکار</a></p></div><span class="intro-note">انتخاب آزادانه خدمات</span></div>
  <div class="icon-list" id="serviceCards">
   <div class="icon-row"><button class="icon-main" type="button"><span class="simple-ico" aria-hidden="true">▣</span><span class="copy"><strong>مجوزهای کسب‌وکار</strong><small>جواز کسب، مجوزهای صنفی و کارت بازرگانی</small></span></button><button class="icon-expand" type="button" aria-label="نمایش زیرشاخه‌های مجوزهای کسب‌وکار">‹</button></div>
   <div class="icon-row"><button class="icon-main" type="button"><span class="simple-ico" aria-hidden="true">✓</span><span class="copy"><strong>ثبت برند و مالکیت فکری</strong><small>ثبت علامت تجاری، طرح صنعتی و اختراع</small></span></button><button class="icon-expand" type="button" aria-label="نمایش زیرشاخه‌های ثبت برند و مالکیت فکری">‹</button></div>
   <div class="icon-row"><button class="icon-main" type="button"><span class="simple-ico" aria-hidden="true">▤</span><span class="copy"><strong>ثبت شرکت</strong><small>تأسیس، تغییرات، شعبه و امور ثبتی</small></span></button><button class="icon-expand" type="button" aria-label="نمایش زیرشاخه‌های ثبت شرکت">‹</button></div>
   <div class="icon-row"><button class="icon-main" type="button"><span class="simple-ico" aria-hidden="true">▧</span><span class="copy"><strong>مدارک و تأییدیه‌ها</strong><small>بهداشت، استاندارد و تأییدیه‌های تخصصی</small></span></button><button class="icon-expand" type="button" aria-label="نمایش زیرشاخه‌های مدارک و تأییدیه‌ها">‹</button></div>
   <div class="icon-row"><button class="icon-main" type="button"><span class="simple-ico" aria-hidden="true">▥</span><span class="copy"><strong>خدمات بانکی</strong><small>افتتاح حساب، تسهیلات و تجهیزات پرداخت</small></span></button><button class="icon-expand" type="button" aria-label="نمایش زیرشاخه‌های خدمات بانکی">‹</button></div>
   <div class="icon-row"><button class="icon-main" type="button"><span class="simple-ico" aria-hidden="true">§</span><span class="copy"><strong>خدمات حقوقی و قراردادی</strong><small>تنظیم قراردادها و امور حقوقی کسب‌وکار</small></span></button><button class="icon-expand" type="button" aria-label="نمایش زیرشاخه‌های خدمات حقوقی و قراردادی">‹</button></div>
   <div class="icon-row"><button class="icon-main" type="button"><span class="simple-ico" aria-hidden="true">⌘</span><span class="copy"><strong>خدمات اینترنتی و تجاری</strong><small>وب‌سایت، دامنه، پیامک و تجارت الکترونیک</small></span></button><button class="icon-expand" type="button" aria-label="نمایش زیرشاخه‌های خدمات اینترنتی و تجاری">‹</button></div>
   <div class="icon-row"><button class="icon-main" type="button"><span class="simple-ico" aria-hidden="true">⌂</span><span class="copy"><strong>خدمات ملکی و قراردادها</strong><small>اجاره‌نامه، مبایعه‌نامه و قراردادهای ملکی</small></span></button><button class="icon-expand" type="button" aria-label="نمایش زیرشاخه‌های خدمات ملکی و قراردادها">‹</button></div>
   <div class="icon-row"><button class="icon-main" type="button"><span class="simple-ico" aria-hidden="true">↗</span><span class="copy"><strong>توسعه کسب‌وکار</strong><small>راهکارهای مدیریتی و ابزارهای رشد کسب‌وکار</small></span></button><button class="icon-expand" type="button" aria-label="نمایش زیرشاخه‌های توسعه کسب‌وکار">‹</button></div>
   <div class="icon-row"><button class="icon-main" type="button"><span class="simple-ico" aria-hidden="true">✧</span><span class="copy"><strong>سایر خدمات تخصصی</strong><small>مشاوره، طرح توجیهی و خدمات تخصصی</small></span></button><button class="icon-expand" type="button" aria-label="نمایش زیرشاخه‌های سایر خدمات تخصصی">‹</button></div>
  </div>
 </section>',
  'business-companion' => '<section class="page active" id="page-companion">
  <div class="page-intro"><div><div class="eyebrow">راهکارهای رشد و مدیریت</div><h1>همراه کسب‌وکار</h1><p>ابزارها و راهکارهایی که در مسیر راه‌اندازی، مدیریت و توسعه کسب‌وکار کنار شما هستند.</p></div><span class="intro-note">همراه مسیر رشد شما</span></div>
  <div class="icon-list" id="companionCards">
   <div class="icon-row"><button class="icon-main" type="button"><span class="simple-ico" aria-hidden="true">✎</span><span class="copy"><strong>استودیو طراحی کارگزار</strong><small>طراحی و ساخت لوگو، سربرگ و پک سازمانی برند شما</small></span></button><button class="icon-expand" type="button" aria-label="توضیحات استودیو طراحی کارگزار">‹</button></div>
   <div class="icon-row"><button class="icon-main" type="button"><span class="simple-ico" aria-hidden="true">▤</span><span class="copy"><strong>نرم‌افزار حسابداری</strong><small>ورود به محیط مستقل حسابداری کارگزار؛ فروش، خرید، انبار و گزارش‌های مالی</small></span></button><button class="icon-expand" type="button" aria-label="ورود به نرم‌افزار حسابداری">‹</button></div>
   <div class="icon-row"><button class="icon-main" type="button"><span class="simple-ico" aria-hidden="true">♙</span><span class="copy"><strong>نرم‌افزار حقوق و دستمزد</strong><small>محاسبه حقوق ومزایا-فیش حقوقی-حضور و غیاب هوشمند</small></span></button><button class="icon-expand" type="button" aria-label="توضیحات نرم‌افزار حقوق و دستمزد">‹</button></div>
   <div class="icon-row"><button class="icon-main" type="button"><span class="simple-ico" aria-hidden="true">§</span><span class="copy"><strong>مدیریت قراردادها</strong><small>تنظیم قراردادهای تجاری-پیمانکاری-پرسنل-امور شخصی و املاک توسط هوش مصنوعی</small></span></button><button class="icon-expand" type="button" aria-label="توضیحات مدیریت قراردادها">‹</button></div>
   <div class="icon-row"><button class="icon-main" type="button"><span class="simple-ico" aria-hidden="true">▥</span><span class="copy"><strong>شناسنامه محصول</strong><small>ایجاد فایلهای متد تولید-جدول هزینه ها-لیست متریال و مواد اولیه-راندمان خطوط تولید</small></span></button><button class="icon-expand" type="button" aria-label="توضیحات شناسنامه محصول">‹</button></div>
   <div class="icon-row"><button class="icon-main" type="button"><span class="simple-ico" aria-hidden="true">◎</span><span class="copy"><strong>بازاریابی و تبلیغات</strong><small>بازاریابی تخصصی متناسب با حوزه فعالیت و بودجه مدنظر و طبق مدیریت هوشمند</small></span></button><button class="icon-expand" type="button" aria-label="توضیحات بازاریابی و تبلیغات">‹</button></div>
   <div class="icon-row"><button class="icon-main" type="button"><span class="simple-ico" aria-hidden="true">▦</span><span class="copy"><strong>پکیج‌های کارگزار</strong><small>بسته های متنوع توسعه کسب و کار-ایده های تخصصی مختص کسب و کار شما</small></span></button><button class="icon-expand" type="button" aria-label="توضیحات پکیج‌های کارگزار">‹</button></div>
  </div>
 </section>',
  'account' => '<section class="page active" id="page-account">
  <div class="page-intro"><div><h1 id="accountHeading">حساب کاربری من</h1></div></div>
  <div class="account-grid">
   <div class="panel" id="accountPanel">
    <h2 id="accountTitle">ورود به حساب کاربری</h2><p id="accountDescription">شماره موبایل خود را وارد کنید تا کد یک‌بارمصرف برای ورود ارسال شود.</p>
    <div class="field"><label for="accountMobile">شماره موبایل</label><input id="accountMobile" inputmode="numeric" autocomplete="tel" placeholder="09xxxxxxxxx" maxlength="11"></div>
    <div class="field hidden" id="otpField"><label for="accountOtp">کد یک‌بارمصرف</label><input id="accountOtp" inputmode="numeric" autocomplete="one-time-code" placeholder="کد پیامک‌شده"></div>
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
   <section class="panel account-section"><h2>احراز هویت و سطح کاربری</h2><p>وضعیت احراز هویت شما و سطح دسترسی حساب در این بخش نمایش داده می‌شود.</p>
    <div class="verification-list">
     <div class="verification-item"><strong>احراز کد ملی با شماره موبایل</strong><span class="verification-status">در انتظار اتصال سرویس زحل</span></div>
     <div class="verification-item"><strong>احراز کد پستی و نشانی</strong><span class="verification-status">در انتظار اتصال سرویس زحل</span></div>
     <div class="verification-item"><strong>سطح کاربری</strong><span id="customerLevel" class="verification-status">پایه – شماره موبایل تأییدشده</span></div>
    </div>
   </section>
  </div>
 </section>',
  'login' => '<section class="page active" id="page-account">
  <div class="page-intro"><div><h1 id="accountHeading">حساب کاربری من</h1></div></div>
  <div class="account-grid">
   <div class="panel" id="accountPanel">
    <h2 id="accountTitle">ورود به حساب کاربری</h2><p id="accountDescription">شماره موبایل خود را وارد کنید تا کد یک‌بارمصرف برای ورود ارسال شود.</p>
    <div class="field"><label for="accountMobile">شماره موبایل</label><input id="accountMobile" inputmode="numeric" autocomplete="tel" placeholder="09xxxxxxxxx" maxlength="11"></div>
    <div class="field hidden" id="otpField"><label for="accountOtp">کد یک‌بارمصرف</label><input id="accountOtp" inputmode="numeric" autocomplete="one-time-code" placeholder="کد پیامک‌شده"></div>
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
   <section class="panel account-section"><h2>احراز هویت و سطح کاربری</h2><p>وضعیت احراز هویت شما و سطح دسترسی حساب در این بخش نمایش داده می‌شود.</p>
    <div class="verification-list">
     <div class="verification-item"><strong>احراز کد ملی با شماره موبایل</strong><span class="verification-status">در انتظار اتصال سرویس زحل</span></div>
     <div class="verification-item"><strong>احراز کد پستی و نشانی</strong><span class="verification-status">در انتظار اتصال سرویس زحل</span></div>
     <div class="verification-item"><strong>سطح کاربری</strong><span id="customerLevel" class="verification-status">پایه – شماره موبایل تأییدشده</span></div>
    </div>
   </section>
  </div>
 </section>',
  'knowledge-media' => '<section class="page active" id="page-support">
  <div class="page-intro"><div><div class="eyebrow">پاسخ‌گویی و راهنمایی</div><h1>تماس و پشتیبانی</h1><p>برای دریافت راهنمایی درباره خدمات، سفارش‌ها و محصولات کارگزار با ما در ارتباط باشید.</p></div></div>
  <div class="contact-grid">
   <div class="panel"><h2>راه‌های ارتباطی</h2><p>برای پیگیری سریع‌تر، موضوع درخواست خود را در گفت‌وگوی آنلاین بنویسید.</p>
    <a class="contact-link" href="tel:09360952800"><span class="contact-icon">☎</span><span><strong>تماس تلفنی</strong><small>۰۹۳۶۰۹۵۲۸۰۰</small></span></a>
    <a class="contact-link" href="https://wa.me/989360952800" target="_blank" rel="noopener"><span class="contact-icon">◉</span><span><strong>واتساپ</strong><small>گفت‌وگو با پشتیبانی</small></span></a>
    <a class="contact-link" href="mailto:info@kargozarr.ir"><span class="contact-icon">✉</span><span><strong>ایمیل</strong><small>info@kargozarr.ir</small></span></a>
   </div>
   <div class="panel chat" id="floatingChatPanel"><div class="chat-head">دستیار هوشمند و گفت‌وگوی آنلاین <button type="button" class="chat-close">×</button></div><div class="chat-messages" id="chatMessages"><div class="bubble">سلام. سؤال یا موضوعی را که درباره خدمات کارگزار دارید بنویسید تا راهنمایی‌تان کنیم.</div></div><div id="chatError" class="muted" style="font-size:10px"></div><form class="chat-compose" onsubmit="sendChat(event)"><input id="chatInput" placeholder="پیام خود را بنویسید..." autocomplete="off"><button class="primary" type="submit">ارسال</button></form></div>
  </div>
 </section>',
);
if (!isset($kg_sections[$kg_slug])) { $kg_slug = 'services'; }
?>
<main class="wrap kg-reference-page kg-reference-page-<?php echo esc_attr($kg_slug); ?>" data-kargozar-page="<?php echo esc_attr($kg_slug); ?>" style="display:block!important;visibility:visible!important;opacity:1!important;min-height:320px!important;background:#f7f7fa!important;color:#252333!important;">
<header class="site-head">
 <a class="brand" href="<?php echo esc_url(home_url('/?pagename=services#services')); ?>"><img class="brand-mark" src="https://raw.githubusercontent.com/barakbabyco-lab/kargozar-website/main/backend/public/kargozar-pwa.svg" alt="لوگوی کارگزار"><span><span class="brand-name">کارگزار</span><span class="brand-tag">کارگزار؛ همراه مطمئن کسب‌وکار شما</span></span></a>
 <div class="head-actions"><button id="installAppBtn" class="install-action" type="button">نصب اپلیکیشن</button></div>
</header>
<section class="banner-box" aria-label="بنرهای کارگزار">
  <a class="banner-slide active" href="#support" data-go="support"><img src="https://raw.githubusercontent.com/barakbabyco-lab/kargozar-website/main/mobile/assets/kargozar/banner-01-support.webp" alt="پشتیبانی کارگزار"></a>
  <a class="banner-slide" href="#companion" data-go="companion"><img src="https://raw.githubusercontent.com/barakbabyco-lab/kargozar-website/main/mobile/assets/kargozar/banner-02-business-solutions.webp" alt="راهکارهای کسب‌وکار"></a>
  <a class="banner-slide" href="#packages" data-go="companion"><img src="https://raw.githubusercontent.com/barakbabyco-lab/kargozar-website/main/mobile/assets/kargozar/banner-03-packages.webp" alt="خدمات و راهکارهای کارگزار"></a>
  <a class="banner-slide" href="#support" data-go="support"><img src="https://raw.githubusercontent.com/barakbabyco-lab/kargozar-website/main/mobile/assets/kargozar/banner-04-free-consultation.webp" alt="مشاوره رایگان"></a>
  <a class="banner-slide" href="#services" data-go="services"><img src="https://raw.githubusercontent.com/barakbabyco-lab/kargozar-website/main/mobile/assets/kargozar/banner-05-services.webp" alt="خدمات کارگزار"></a>
  <div class="banner-dots" id="bannerDots"><button class="active" aria-label="بنر ۱"></button><button aria-label="بنر ۲"></button><button aria-label="بنر ۳"></button><button aria-label="بنر ۴"></button><button aria-label="بنر ۵"></button></div>
 </section>
<div class="brand-marquee" role="region" aria-label="شعارهای کارگزار">
  <div class="brand-marquee-track">
   <div class="brand-marquee-unit"><img class="brand-marquee-logo" src="https://raw.githubusercontent.com/barakbabyco-lab/kargozar-website/main/backend/public/kargozar-logo-transparent.svg" alt=""><span class="brand-marquee-slogan">کارگزار؛ همراه مطمئن کسب‌وکار شما</span></div>
   <div class="brand-marquee-unit"><img class="brand-marquee-logo" src="https://raw.githubusercontent.com/barakbabyco-lab/kargozar-website/main/backend/public/kargozar-logo-transparent.svg" alt=""><span class="brand-marquee-slogan">با کارگزار، از ایده تا توسعه</span></div>
   <div class="brand-marquee-unit" aria-hidden="true"><img class="brand-marquee-logo" src="https://raw.githubusercontent.com/barakbabyco-lab/kargozar-website/main/backend/public/kargozar-logo-transparent.svg" alt=""><span class="brand-marquee-slogan">کارگزار؛ همراه مطمئن کسب‌وکار شما</span></div>
   <div class="brand-marquee-unit" aria-hidden="true"><img class="brand-marquee-logo" src="https://raw.githubusercontent.com/barakbabyco-lab/kargozar-website/main/backend/public/kargozar-logo-transparent.svg" alt=""><span class="brand-marquee-slogan">با کارگزار، از ایده تا توسعه</span></div>
  </div>
</div>
<?php echo str_replace('class="page active"', 'class="page active" style="display:block!important;visibility:visible!important;opacity:1!important;min-height:280px!important;background:#f7f7fa!important;color:#252333!important;"', $kg_sections[$kg_slug]); ?>
</main>
