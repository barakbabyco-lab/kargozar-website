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
  <div class="account-welcome hidden" id="accountWelcome">
   <div class="account-welcome-user"><span>نام کاربری:</span> <strong id="accountUsername"></strong></div>
   <p>به سامانه کارگزار خوش آمدید.</p>
  </div>
  <div class="account-sections hidden" id="customerAccountSections">
   <section class="account-menu-card icon-row account-section" id="accountUserInfo">
    <div class="icon-main account-card-main"><span class="simple-ico" aria-hidden="true">▣</span><span class="copy"><strong>اطلاعات کاربری</strong></span></div><span class="icon-expand account-card-arrow" aria-hidden="true">‹</span>
    <div class="account-card-details"><p>اطلاعات حساب کاربری.</p></div>
   </section>
   <a class="account-menu-card icon-row account-section" id="accountDocuments" href="<?php echo esc_url(home_url('/?pagename=documents')); ?>" aria-label="ورود به صفحه مدارک و مستندات">
    <div class="icon-main account-card-main"><span class="simple-ico" aria-hidden="true">▤</span><span class="copy"><strong>مدارک و مستندات</strong></span></div><span class="icon-expand account-card-arrow" aria-hidden="true">‹</span>
   </a>
   <section class="account-menu-card icon-row account-section" id="accountVerification">
    <div class="icon-main account-card-main"><span class="simple-ico" aria-hidden="true">✓</span><span class="copy"><strong>سطح کاربری و احراز هویت</strong></span></div><span class="icon-expand account-card-arrow" aria-hidden="true">‹</span>
    <div class="account-card-details"><p>وضعیت احراز هویت شما و سطح دسترسی حساب در این بخش نمایش داده می‌شود.</p><div class="verification-list"><div class="verification-item"><strong>احراز کد ملی با شماره موبایل</strong><span class="verification-status">در انتظار اتصال سرویس زحل</span></div><div class="verification-item"><strong>احراز کد پستی و نشانی</strong><span class="verification-status">در انتظار اتصال سرویس زحل</span></div><div class="verification-item"><strong>سطح کاربری</strong><span id="customerLevel" class="verification-status">پایه – شماره موبایل تأییدشده</span></div></div></div>
   </section>
   <section class="account-menu-card icon-row account-section" id="accountRequests">
    <div class="icon-main account-card-main"><span class="simple-ico" aria-hidden="true">▧</span><span class="copy"><strong>درخواست‌های کاربر</strong></span></div><span class="icon-expand account-card-arrow" aria-hidden="true">‹</span><div class="account-card-details"><div id="myServicesList" class="request-list"><div class="muted">هنوز خدمتی برای این حساب ثبت نشده است.</div></div></div>
   </section>
   <section class="account-menu-card icon-row account-section" id="accountSupport">
    <div class="icon-main account-card-main"><span class="simple-ico" aria-hidden="true">☎</span><span class="copy"><strong>تماس با پشتیبانی</strong></span></div><span class="icon-expand account-card-arrow" aria-hidden="true">‹</span>
   </section>
   <section class="account-menu-card icon-row account-section" id="accountTicket">
    <div class="icon-main account-card-main"><span class="simple-ico" aria-hidden="true">✉</span><span class="copy"><strong>ثبت تیکت</strong></span></div><span class="icon-expand account-card-arrow" aria-hidden="true">‹</span>
   </section>
   <section class="account-menu-card icon-row account-section" id="accountInbox">
    <div class="icon-main account-card-main"><span class="simple-ico" aria-hidden="true">▥</span><span class="copy"><strong>صندوق پیام‌ها</strong></span></div><span class="icon-expand account-card-arrow" aria-hidden="true">‹</span>
   </section>
   <section class="account-menu-card icon-row account-section account-logout-card" id="accountLogout">
    <div class="icon-main account-card-main"><span class="simple-ico" aria-hidden="true">↪</span><span class="copy"><strong>خروج از حساب کاربری</strong></span></div><span class="icon-expand account-card-arrow" aria-hidden="true">‹</span>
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
  <div class="page-intro"><div><div class="eyebrow">پاسخ‌گویی و راهنمایی</div><h1>دانش و رسانه</h1><p>برای دریافت راهنمایی درباره خدمات، سفارش‌ها و محصولات کارگزار با ما در ارتباط باشید.</p></div></div>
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
  $kg_sections['documents'] = '<section class="kg-documents-page" id="page-documents">
  <div class="kg-documents-heading"><h1>مدارک و مستندات</h1><p>مدارک موردنیاز را در بخش مربوط بارگذاری کنید. برای تصاویر، امکان اصلاح و برش پیش از ثبت فراهم است.</p></div>
  <div class="kg-documents-grid">
   <article class="kg-document-card" data-doc-type="national_id_front">
    <h2>کارت ملی <span>(تصویر روی کارت ملی)</span></h2><button type="button" class="kg-document-preview" data-preview="national_id_front" disabled><span class="kg-document-empty">هنوز مدرکی ثبت نشده است</span></button>
    <div class="kg-document-file-name" data-file-name="national_id_front">فایلی انتخاب نشده است</div><input class="kg-document-input" data-input="national_id_front" type="file" accept="image/jpeg,image/png,image/webp,application/pdf,.jpg,.jpeg,.png,.webp,.pdf" hidden>
    <button type="button" class="kg-document-upload" data-upload="national_id_front">بارگذاری مدرک</button><small>PDF یا تصویر JPG، PNG و WebP؛ حداکثر ۱۰ مگابایت</small>
   </article>
   <article class="kg-document-card" data-doc-type="national_id_back">
    <h2>کارت ملی <span>(تصویر پشت کارت ملی)</span></h2><button type="button" class="kg-document-preview" data-preview="national_id_back" disabled><span class="kg-document-empty">هنوز مدرکی ثبت نشده است</span></button>
    <div class="kg-document-file-name" data-file-name="national_id_back">فایلی انتخاب نشده است</div><input class="kg-document-input" data-input="national_id_back" type="file" accept="image/jpeg,image/png,image/webp,application/pdf,.jpg,.jpeg,.png,.webp,.pdf" hidden>
    <button type="button" class="kg-document-upload" data-upload="national_id_back">بارگذاری مدرک</button><small>PDF یا تصویر JPG، PNG و WebP؛ حداکثر ۱۰ مگابایت</small>
   </article>
   <article class="kg-document-card" data-doc-type="birth_certificate">
    <h2>شناسنامه</h2><button type="button" class="kg-document-preview" data-preview="birth_certificate" disabled><span class="kg-document-empty">هنوز مدرکی ثبت نشده است</span></button>
    <div class="kg-document-file-name" data-file-name="birth_certificate">فایلی انتخاب نشده است</div><input class="kg-document-input" data-input="birth_certificate" type="file" accept="image/jpeg,image/png,image/webp,application/pdf,.jpg,.jpeg,.png,.webp,.pdf" hidden>
    <button type="button" class="kg-document-upload" data-upload="birth_certificate">بارگذاری مدرک</button><small>PDF یا تصویر JPG، PNG و WebP؛ حداکثر ۱۰ مگابایت</small>
   </article>
   <article class="kg-document-card" data-doc-type="ownership">
    <h2>مستندات مالکیت</h2><button type="button" class="kg-document-preview" data-preview="ownership" disabled><span class="kg-document-empty">هنوز مدرکی ثبت نشده است</span></button>
    <div class="kg-document-file-name" data-file-name="ownership">فایلی انتخاب نشده است</div><input class="kg-document-input" data-input="ownership" type="file" accept="image/jpeg,image/png,image/webp,application/pdf,.jpg,.jpeg,.png,.webp,.pdf" hidden>
    <button type="button" class="kg-document-upload" data-upload="ownership">بارگذاری مدرک</button><small>PDF یا تصویر JPG، PNG و WebP؛ حداکثر ۱۰ مگابایت</small>
   </article>
   <article class="kg-document-card" data-doc-type="other_1">
    <h2>مدارک دیگر</h2><button type="button" class="kg-document-preview" data-preview="other_1" disabled><span class="kg-document-empty">هنوز مدرکی ثبت نشده است</span></button>
    <div class="kg-document-file-name" data-file-name="other_1">فایلی انتخاب نشده است</div><input class="kg-document-input" data-input="other_1" type="file" accept="image/jpeg,image/png,image/webp,application/pdf,.jpg,.jpeg,.png,.webp,.pdf" hidden>
    <button type="button" class="kg-document-upload" data-upload="other_1">بارگذاری مدرک</button><small>PDF یا تصویر JPG، PNG و WebP؛ حداکثر ۱۰ مگابایت</small>
   </article>
   <article class="kg-document-card" data-doc-type="other_2">
    <h2>مدارک دیگر</h2><button type="button" class="kg-document-preview" data-preview="other_2" disabled><span class="kg-document-empty">هنوز مدرکی ثبت نشده است</span></button>
    <div class="kg-document-file-name" data-file-name="other_2">فایلی انتخاب نشده است</div><input class="kg-document-input" data-input="other_2" type="file" accept="image/jpeg,image/png,image/webp,application/pdf,.jpg,.jpeg,.png,.webp,.pdf" hidden>
    <button type="button" class="kg-document-upload" data-upload="other_2">بارگذاری مدرک</button><small>PDF یا تصویر JPG، PNG و WebP؛ حداکثر ۱۰ مگابایت</small>
   </article>
  </div>
  <p class="kg-documents-note">در صورت نیاز به ارائه مدارک یا مستندات تکمیلی، لطفاً از طریق بخش «ثبت تیکت» در حساب کاربری خود با پشتیبانی کارگزار در ارتباط باشید.</p>
  <div class="kg-document-editor" id="kgDocumentEditor" hidden role="dialog" aria-modal="true" aria-labelledby="kgDocumentEditorTitle">
   <div class="kg-document-editor-panel"><div class="kg-document-editor-head"><h2 id="kgDocumentEditorTitle">اصلاح و آماده‌سازی تصویر</h2><button type="button" data-editor-close aria-label="بستن">×</button></div>
    <p>کادر برش را جابه‌جا یا کوچک و بزرگ کنید. در صورت کج بودن تصویر، زاویه آن را تنظیم کنید.</p>
    <div class="kg-document-crop-area"><img id="kgDocumentCropImage" alt="پیش‌نمایش تصویر برای برش"></div>
    <div class="kg-document-editor-tools"><button type="button" id="kgRotateLeft">چرخش چپ</button><button type="button" id="kgRotateRight">چرخش راست</button><label for="kgStraighten">صاف‌کردن تصویر</label><input id="kgStraighten" type="range" min="-15" max="15" step="0.5" value="0"></div>
    <div class="kg-document-editor-actions"><button type="button" data-editor-close class="kg-document-cancel">انصراف</button><button type="button" id="kgApplyCrop" class="kg-document-confirm">تأیید و آماده‌سازی</button></div>
   </div>
  </div>
  <div class="kg-document-viewer" id="kgDocumentViewer" hidden role="dialog" aria-modal="true" aria-label="نمایش مدرک"><div class="kg-document-viewer-panel"><button type="button" id="kgCloseViewer" aria-label="بستن">×</button><div id="kgDocumentViewerContent"></div></div></div>
  <div class="kg-documents-login" id="kgDocumentsLogin" hidden role="dialog" aria-modal="true" aria-labelledby="kgDocumentsLoginTitle">
   <div class="kg-documents-login-panel"><button type="button" class="kg-documents-login-close" data-login-close aria-label="بستن">×</button><h2 id="kgDocumentsLoginTitle">ورود برای بارگذاری مدرک</h2><p>برای ثبت و مشاهده امن مدارک، ابتدا شماره همراه حساب کاربری خود را تأیید کنید.</p>
    <label for="kgDocsMobile">شماره تلفن همراه</label><input id="kgDocsMobile" inputmode="numeric" autocomplete="tel" maxlength="11" placeholder="09xxxxxxxxx">
    <button type="button" id="kgDocsRequestOtp">دریافت کد تأیید</button>
    <div id="kgDocsOtpWrap" hidden><label for="kgDocsOtp">کد یک‌بارمصرف</label><input id="kgDocsOtp" inputmode="numeric" autocomplete="one-time-code" maxlength="5" placeholder="کد پیامک‌شده"><button type="button" id="kgDocsVerifyOtp">تأیید و ادامه</button></div>
    <div id="kgDocsLoginMessage" role="status"></div>
   </div>
  </div>
 </section>';

if (!isset($kg_sections[$kg_slug])) { $kg_slug = 'services'; }
?>
<main class="wrap kg-reference-page kg-reference-page-<?php echo esc_attr($kg_slug); ?>" data-kargozar-page="<?php echo esc_attr($kg_slug); ?>" style="display:block!important;visibility:visible!important;opacity:1!important;min-height:320px!important;background:#f7f7fa!important;color:#252333!important;">
<?php if ($kg_slug === 'documents') : ?>
<header class="kg-documents-topbar"><a href="<?php echo esc_url(home_url('/?pagename=account')); ?>" class="kg-documents-back">‹ <span>بازگشت</span></a><h1>مدارک و مستندات</h1><span class="kg-documents-topbar-spacer"></span></header>
<?php else : ?>
<header class="site-head">
 <div class="header-brand-copy"><span class="brand-name">سامانه کارگزار</span></div>
 <a class="brand" href="<?php echo esc_url(home_url('/?pagename=services#services')); ?>" aria-label="صفحه اصلی کارگزار"><img class="brand-mark" src="https://raw.githubusercontent.com/barakbabyco-lab/kargozar-website/main/backend/public/kargozar-pwa.svg" alt="لوگوی کارگزار"><span class="brand-tag">همراه مطمئن کسب‌وکار شما</span></a>
 <div class="head-actions"><button id="installAppBtn" class="install-action" type="button" aria-label="نصب وب‌اپلیکیشن کارگزار">نصب اپلیکیشن</button></div>
</header>
<?php kg_slider_render_shared_banner(); ?>
<?php do_action('kg_kargozar_marquee_render'); ?>
<?php endif; ?>
<?php echo str_replace('class="page active"', 'class="page active" style="display:block!important;visibility:visible!important;opacity:1!important;min-height:280px!important;background:#f7f7fa!important;color:#252333!important;"', $kg_sections[$kg_slug]); ?>
</main>
