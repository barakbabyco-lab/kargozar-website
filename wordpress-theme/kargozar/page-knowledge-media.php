<?php get_header(); ?>
<section class="kg-page-heading">
  <span class="kg-eyebrow">مرجع یادگیری، آگاهی و توسعه کسب‌وکار</span>
  <h1>دانش، آموزش و رسانه کارگزار</h1>
  <p>محتوای تخصصی برای آگاهی، یادگیری و رشد پایدار کسب‌وکار</p>
</section>
<section class="kg-knowledge-grid" aria-label="بخش‌های دانش و رسانه کارگزار">
  <a class="kg-knowledge-card kg-knowledge-articles" href="<?php echo esc_url(kargozar_page_link('knowledge-media/articles')); ?>">
    <span class="kg-knowledge-art"><img src="<?php echo esc_url(KARGOZAR_URI.'/assets/images/knowledge-articles.svg'); ?>" alt="" loading="lazy"></span>
    <h2>مقالات و مطالب تخصصی</h2>
    <p>مقالات کسب‌وکار، قوانین، مجوزها و تحولات اقتصادی و تجاری.</p>
  </a>
  <a class="kg-knowledge-card kg-knowledge-academy" href="<?php echo esc_url(kargozar_page_link('knowledge-media/academy')); ?>">
    <span class="kg-knowledge-art"><img src="<?php echo esc_url(KARGOZAR_URI.'/assets/images/knowledge-academy.svg'); ?>" alt="" loading="lazy"></span>
    <h2>آکادمی آموزشی کارگزار</h2>
    <p>آموزش متنی، PDF، صوتی، تصویری و ویدئویی برای خدمات و ماژول‌های کارگزار.</p>
  </a>
  <a class="kg-knowledge-card kg-knowledge-showcase" href="<?php echo esc_url(kargozar_page_link('knowledge-media/showcase')); ?>">
    <span class="kg-knowledge-art"><img src="<?php echo esc_url(KARGOZAR_URI.'/assets/images/knowledge-showcase.svg'); ?>" alt="" loading="lazy"></span>
    <h2>ویترین و تجربه‌های کسب‌وکار</h2>
    <p>نمونه‌کارها، پروژه‌ها، تجربه مشتریان و ایده‌های توسعه.</p>
  </a>
  <a class="kg-knowledge-card kg-knowledge-media" href="<?php echo esc_url(kargozar_page_link('knowledge-media/media')); ?>">
    <span class="kg-knowledge-art"><img src="<?php echo esc_url(KARGOZAR_URI.'/assets/images/knowledge-media.svg'); ?>" alt="" loading="lazy"></span>
    <h2>رسانه و محتوای کسب‌وکار</h2>
    <p>پادکست، کتاب صوتی، کلیپ آموزشی، انیمیشن و محتوای ویدئویی مرتبط با کسب‌وکار.</p>
  </a>
</section>
<?php get_footer(); ?>