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
      <section class="kg-account-card"><h2>اطلاعات کاربری</h2><div class="kg-account-subgrid"><div class="kg-account-subcard">مشخصات فردی</div><div class="kg-account-subcard">اطلاعات تماس و نشانی</div></div></section>
      <section class="kg-account-card"><h2>مدارک و مستندات</h2><div class="kg-account-subgrid"><div class="kg-account-subcard">کارت ملی</div><div class="kg-account-subcard">شناسنامه</div><div class="kg-account-subcard">رسید کارت ملی</div><div class="kg-account-subcard">مدارک مالکیت</div><div class="kg-account-subcard">سایر مدارک</div></div></section>
      <section class="kg-account-card"><h2>مستندات</h2><div class="kg-account-subgrid"><div class="kg-account-subcard">مدارک ثبتی</div><div class="kg-account-subcard">مجوزهای دریافتی</div><div class="kg-account-subcard">گواهی‌ها و مستندات</div><div class="kg-account-subcard">فایل‌های من</div></div></section>
      <section class="kg-account-card"><h2>سطح کاربری</h2><div class="kg-account-subgrid"><div class="kg-account-subcard">تأیید شماره موبایل</div><div class="kg-account-subcard">احراز کد ملی</div><div class="kg-account-subcard">احراز کدپستی</div><div class="kg-account-subcard">احراز هویت تصویری</div></div></section>
      <section class="kg-account-card"><h2>درخواست‌ها</h2><div class="kg-account-subgrid"><div class="kg-account-subcard">درخواست‌های من</div><div class="kg-account-subcard">سرویس‌های فعال</div><div class="kg-account-subcard">پیگیری درخواست</div></div></section>
      <section class="kg-account-card"><h2>تماس و پشتیبانی</h2><div class="kg-account-subgrid"><div class="kg-account-subcard">تماس با کارگزار</div><div class="kg-account-subcard">ایمیل</div><div class="kg-account-subcard">ارتباط در بله</div></div></section>
      <section class="kg-account-card"><h2>ثبت تیکت</h2><div class="kg-account-subgrid"><div class="kg-account-subcard">ثبت درخواست پشتیبانی</div><div class="kg-account-subcard">پیگیری تیکت</div></div></section>
      <section class="kg-account-card"><h2>صندوق پیام</h2><div class="kg-account-subgrid"><div class="kg-account-subcard">پیام‌های خصوصی</div><div class="kg-account-subcard">اطلاعیه‌ها</div><div class="kg-account-subcard">پیام‌های سیستمی</div></div></section>
      <section class="kg-account-card"><h2>قوانین کارگزار</h2><div class="kg-account-subgrid"><div class="kg-account-subcard">شرایط و ضوابط استفاده</div><div class="kg-account-subcard">تعهدات کاربران</div></div></section>
      <section class="kg-account-card"><h2>حریم خصوصی</h2><div class="kg-account-subgrid"><div class="kg-account-subcard">سیاست حفظ حریم خصوصی</div></div></section>
      <section class="kg-account-card kg-account-logout-card"><h2>خروج از حساب کاربری</h2><div class="kg-account-subgrid"><div class="kg-account-subcard">خروج امن از حساب</div></div></section>
    </div>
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
