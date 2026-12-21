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
      <div class="kg-account-card">اطلاعات کاربری</div>
      <div class="kg-account-card">مدارک و مستندات</div>
      <div class="kg-account-card">مستندات</div>
      <div class="kg-account-card">سطح کاربری</div>
      <div class="kg-account-card">درخواست‌ها</div>
      <div class="kg-account-card">تماس و پشتیبانی</div>
      <div class="kg-account-card">ثبت تیکت</div>
      <div class="kg-account-card">صندوق پیام</div>
      <div class="kg-account-card">قوانین کارگزار</div>
      <div class="kg-account-card">حریم خصوصی</div>
      <div class="kg-account-card kg-account-logout-card">خروج از حساب کاربری</div>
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
