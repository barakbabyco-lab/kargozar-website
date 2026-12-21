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
  <section class="kg-account-entry">
    <div class="kg-account-entry-card">
      <span class="kg-account-kicker">فضای اختصاصی مشتریان</span>
      <h1>صفحه کاربری</h1>
      <p>برای دسترسی به خدمات و فضای اختصاصی خود وارد حساب کاربری شوید.</p>
      <a class="kg-account-login-button" href="<?php echo esc_url(home_url('/?pagename=login')); ?>">ورود به حساب کاربری <span aria-hidden="true">←</span></a>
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
