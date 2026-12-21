<?php get_header(); ?>
<?php if (is_page('account')) : ?>
<main id="kg-main" class="kg-account-page">
  <section class="kg-account-hero" aria-label="معرفی کارگزار">
    <div class="kg-account-art">
      <?php
      if (has_post_thumbnail()) {
          the_post_thumbnail('full', array(
              'class' => 'kg-account-image',
              'alt' => 'تصویر سربرگ صفحه حساب کاربری',
              'loading' => 'eager',
              'decoding' => 'async',
          ));
      }
      ?>
    </div>
    <div class="kg-account-intro">
      <p>در <strong>کارگزار</strong>، با راهکارهای تخصصی و ابزارهای هوشمند، مسیر پیشرفت کسب‌وکار شما را هموار می‌کنیم.</p>
    </div>
  </section>
  <section class="kg-account-dashboard" aria-labelledby="kg-account-dashboard-title">
    <div class="kg-account-dashboard-heading">
      <span class="kg-account-kicker">فضای اختصاصی مشتریان</span>
      <h1 id="kg-account-dashboard-title">حساب کاربری من</h1>
      <p class="kg-account-phone">شماره تلفن همراه ثبت‌شده</p>
    </div>
    <div class="kg-account-card-grid">
      <section class="kg-account-card"><h2><span class="kg-account-card-number">۰۱</span> اطلاعات کاربری</h2><div class="kg-account-subgrid">
        <article class="kg-account-subcard"><h3>مشخصات فردی</h3><p>مشاهده و تکمیل اطلاعات هویتی و مشخصات شخصی حساب.</p></article>
        <article class="kg-account-subcard"><h3>اطلاعات تماس و نشانی</h3><p>ثبت و به‌روزرسانی شماره تماس، ایمیل و نشانی محل سکونت یا فعالیت.</p></article>
      </div></section>
      <section class="kg-account-card"><h2><span class="kg-account-card-number">۰۲</span> مدارک و مستندات</h2><div class="kg-account-subgrid">
        <article class="kg-account-subcard"><h3>کارت ملی</h3><p>بارگذاری یا مشاهده تصویر کارت ملی برای تکمیل پرونده.</p></article>
        <article class="kg-account-subcard"><h3>شناسنامه</h3><p>ثبت تصویر صفحات موردنیاز شناسنامه و اطلاعات هویتی.</p></article>
        <article class="kg-account-subcard"><h3>رسید کارت ملی</h3><p>ارائه رسید ثبت‌نام یا تعویض کارت ملی در صورت نیاز.</p></article>
        <article class="kg-account-subcard"><h3>مدارک مالکیت</h3><p>بارگذاری اسناد مالکیت یا مدارک مرتبط با محل فعالیت.</p></article>
        <article class="kg-account-subcard"><h3>سایر مدارک</h3><p>افزودن فایل‌ها و مدارک تکمیلی موردنیاز پرونده.</p></article>
      </div></section>
      <section class="kg-account-card"><h2><span class="kg-account-card-number">۰۳</span> مستندات</h2><div class="kg-account-subgrid">
        <article class="kg-account-subcard"><h3>مدارک ثبتی</h3><p>دسترسی به اسناد و مدارک ثبت‌شده کسب‌وکار.</p></article>
        <article class="kg-account-subcard"><h3>مجوزهای دریافتی</h3><p>مشاهده و دریافت نسخه مجوزهای صادرشده از طریق کارگزار.</p></article>
        <article class="kg-account-subcard"><h3>گواهی‌ها و مستندات</h3><p>نگهداری گواهی‌ها، تأییدیه‌ها و مستندات تکمیلی.</p></article>
        <article class="kg-account-subcard"><h3>فایل‌های من</h3><p>دسترسی یکپارچه به فایل‌های بارگذاری‌شده و خروجی‌های شما.</p></article>
      </div></section>
      <section class="kg-account-card"><h2><span class="kg-account-card-number">۰۴</span> سطح کاربری</h2><div class="kg-account-subgrid">
        <article class="kg-account-subcard"><h3>تأیید شماره موبایل</h3><p>بررسی وضعیت تأیید شماره همراه ثبت‌شده در حساب.</p></article>
        <article class="kg-account-subcard"><h3>احراز کد ملی</h3><p>تکمیل و بررسی تطبیق کد ملی با اطلاعات هویتی.</p></article>
        <article class="kg-account-subcard"><h3>احراز کدپستی</h3><p>ثبت و اعتبارسنجی کدپستی نشانی اعلام‌شده.</p></article>
        <article class="kg-account-subcard"><h3>احراز هویت تصویری</h3><p>مشاهده وضعیت و انجام مراحل احراز هویت تصویری.</p></article>
      </div></section>
      <section class="kg-account-card"><h2><span class="kg-account-card-number">۰۵</span> درخواست‌ها</h2><div class="kg-account-subgrid">
        <article class="kg-account-subcard"><h3>درخواست‌های من</h3><p>مشاهده فهرست درخواست‌های ثبت‌شده و وضعیت هرکدام.</p></article>
        <article class="kg-account-subcard"><h3>سرویس‌های فعال</h3><p>دسترسی به خدماتی که در حال حاضر برای شما فعال هستند.</p></article>
        <article class="kg-account-subcard"><h3>پیگیری درخواست</h3><p>بررسی آخرین وضعیت و مراحل انجام درخواست‌ها.</p></article>
      </div></section>
      <section class="kg-account-card"><h2><span class="kg-account-card-number">۰۶</span> تماس و پشتیبانی</h2><div class="kg-account-subgrid">
        <article class="kg-account-subcard"><h3>تماس با کارگزار</h3><p>مشاهده راه‌های ارتباط مستقیم با مجموعه کارگزار.</p></article>
        <article class="kg-account-subcard"><h3>ایمیل</h3><p>ارسال و دریافت مکاتبات از طریق نشانی ایمیل پشتیبانی.</p></article>
        <article class="kg-account-subcard"><h3>ارتباط در بله</h3><p>دسترسی به مسیر ارتباطی کارگزار در پیام‌رسان بله.</p></article>
      </div></section>
      <section class="kg-account-card"><h2><span class="kg-account-card-number">۰۷</span> ثبت تیکت</h2><div class="kg-account-subgrid">
        <article class="kg-account-subcard"><h3>ثبت درخواست پشتیبانی</h3><p>ارسال پرسش یا گزارش مشکل برای بررسی کارشناسان.</p></article>
        <article class="kg-account-subcard"><h3>پیگیری تیکت</h3><p>مشاهده پاسخ‌ها و وضعیت تیکت‌های ثبت‌شده.</p></article>
      </div></section>
      <section class="kg-account-card"><h2><span class="kg-account-card-number">۰۸</span> صندوق پیام</h2><div class="kg-account-subgrid">
        <article class="kg-account-subcard"><h3>پیام‌های خصوصی</h3><p>مشاهده پیام‌های مستقیم و مکاتبات اختصاصی حساب.</p></article>
        <article class="kg-account-subcard"><h3>اطلاعیه‌ها</h3><p>دریافت اطلاعیه‌ها و خبرهای مرتبط با خدمات کارگزار.</p></article>
        <article class="kg-account-subcard"><h3>پیام‌های سیستمی</h3><p>مشاهده پیام‌های خودکار درباره وضعیت حساب و درخواست‌ها.</p></article>
      </div></section>
      <section class="kg-account-card"><h2><span class="kg-account-card-number">۰۹</span> قوانین کارگزار</h2><div class="kg-account-subgrid">
        <article class="kg-account-subcard"><h3>شرایط و ضوابط استفاده</h3><p>مطالعه ضوابط استفاده از وب‌سایت و خدمات کارگزار.</p></article>
        <article class="kg-account-subcard"><h3>تعهدات کاربران</h3><p>آشنایی با مسئولیت‌ها و تعهدات کاربران در استفاده از خدمات.</p></article>
      </div></section>
      <section class="kg-account-card"><h2><span class="kg-account-card-number">۱۰</span> حریم خصوصی</h2><div class="kg-account-subgrid">
        <article class="kg-account-subcard"><h3>سیاست حفظ حریم خصوصی</h3><p>مطالعه نحوه نگهداری، استفاده و حفاظت از اطلاعات کاربران.</p></article>
      </div></section>
      <section class="kg-account-card kg-account-logout-card"><h2><span class="kg-account-card-number">۱۱</span> خروج از حساب کاربری</h2><div class="kg-account-subgrid">
        <article class="kg-account-subcard"><h3>خروج امن از حساب</h3><p>پایان‌دادن به نشست کاربری و خروج از حساب.</p></article>
      </div></section>
    </div>div>
  </section>
</main>
<?php elseif (!is_page(array('services', 'business-companion', 'knowledge-media', 'login'))) : ?>
<main id="kg-main" class="kg-content">
  <div class="kg-container">
    <?php while (have_posts()) : the_post(); ?>
      <article <?php post_class('kg-content-card'); ?>>
        <h1 class="kg-entry-title"><?php the_title(); ?></h1>
        <div class="kg-entry-content"><?php the_content(); ?></div>
      </article>
    <?php endwhile; ?>
  </div>
</main>
<?php endif; ?>
<?php get_footer(); ?>
