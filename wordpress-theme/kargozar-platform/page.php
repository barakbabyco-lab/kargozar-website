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
      
    </div>
  </section>
  <section class="kg-account-dashboard" aria-labelledby="kg-account-dashboard-title">
    <div class="kg-account-dashboard-heading">

      <h1 id="kg-account-dashboard-title">حساب کاربری من</h1>

    </div>
    <div class="kg-account-card-grid">
      <section class="kg-account-card"><h2><span class="kg-account-card-number">۰۱</span> اطلاعات کاربری</h2><div class="kg-account-subgrid">
        <article class="kg-account-subcard"><h3>مشخصات فردی</h3></article>
        <article class="kg-account-subcard"><h3>اطلاعات تماس و نشانی</h3></article>
      </div></section>
      <section class="kg-account-card"><h2><span class="kg-account-card-number">۰۲</span> مدارک و مستندات</h2><div class="kg-account-subgrid">
        <article class="kg-account-subcard"><h3>کارت ملی</h3></article>
        <article class="kg-account-subcard"><h3>شناسنامه</h3></article>
        <article class="kg-account-subcard"><h3>رسید کارت ملی</h3></article>
        <article class="kg-account-subcard"><h3>مدارک مالکیت</h3></article>
        <article class="kg-account-subcard"><h3>سایر مدارک</h3></article>
      </div></section>
      <section class="kg-account-card"><h2><span class="kg-account-card-number">۰۳</span> مستندات</h2><div class="kg-account-subgrid">
        <article class="kg-account-subcard"><h3>مدارک ثبتی</h3></article>
        <article class="kg-account-subcard"><h3>مجوزهای دریافتی</h3></article>
        <article class="kg-account-subcard"><h3>گواهی‌ها و مستندات</h3></article>
        <article class="kg-account-subcard"><h3>فایل‌های من</h3></article>
      </div></section>
      <section class="kg-account-card"><h2><span class="kg-account-card-number">۰۴</span> سطح کاربری</h2><div class="kg-account-subgrid">
        <article class="kg-account-subcard"><h3>تأیید شماره موبایل</h3></article>
        <article class="kg-account-subcard"><h3>احراز کد ملی</h3></article>
        <article class="kg-account-subcard"><h3>احراز کدپستی</h3></article>
        <article class="kg-account-subcard"><h3>احراز هویت تصویری</h3></article>
      </div></section>
      <section class="kg-account-card"><h2><span class="kg-account-card-number">۰۵</span> درخواست‌ها</h2><div class="kg-account-subgrid">
        <article class="kg-account-subcard"><h3>درخواست‌های من</h3></article>
        <article class="kg-account-subcard"><h3>سرویس‌های فعال</h3></article>
        <article class="kg-account-subcard"><h3>پیگیری درخواست</h3></article>
      </div></section>
      <section class="kg-account-card"><h2><span class="kg-account-card-number">۰۶</span> تماس و پشتیبانی</h2><div class="kg-account-subgrid">
        <article class="kg-account-subcard"><h3>تماس با کارگزار</h3></article>
        <article class="kg-account-subcard"><h3>ایمیل</h3></article>
        <article class="kg-account-subcard"><h3>ارتباط در بله</h3></article>
      </div></section>
      <section class="kg-account-card"><h2><span class="kg-account-card-number">۰۷</span> ثبت تیکت</h2><div class="kg-account-subgrid">
        <article class="kg-account-subcard"><h3>ثبت درخواست پشتیبانی</h3></article>
        <article class="kg-account-subcard"><h3>پیگیری تیکت</h3></article>
      </div></section>
      <section class="kg-account-card"><h2><span class="kg-account-card-number">۰۸</span> صندوق پیام</h2><div class="kg-account-subgrid">
        <article class="kg-account-subcard"><h3>پیام‌های خصوصی</h3></article>
        <article class="kg-account-subcard"><h3>اطلاعیه‌ها</h3></article>
        <article class="kg-account-subcard"><h3>پیام‌های سیستمی</h3></article>
      </div></section>
      <section class="kg-account-card"><h2><span class="kg-account-card-number">۰۹</span> قوانین کارگزار</h2><div class="kg-account-subgrid">
        <article class="kg-account-subcard"><h3>شرایط و ضوابط استفاده</h3></article>
        <article class="kg-account-subcard"><h3>تعهدات کاربران</h3></article>
      </div></section>
      <section class="kg-account-card"><h2><span class="kg-account-card-number">۱۰</span> حریم خصوصی</h2><div class="kg-account-subgrid">
        <article class="kg-account-subcard"><h3>سیاست حفظ حریم خصوصی</h3></article>
      </div></section>
      <section class="kg-account-card kg-account-logout-card"><h2><span class="kg-account-card-number">۱۱</span> خروج از حساب کاربری</h2><div class="kg-account-subgrid">
        <article class="kg-account-subcard"><h3>خروج امن از حساب</h3></article>
      </div></section>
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
