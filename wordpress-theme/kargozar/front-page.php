<?php get_header(); ?>
<section class="kg-hero kg-hero-home">
  <div class="kg-hero-copy"><span class="kg-eyebrow">مجموعه خدمات اداری، تجاری و توسعه کسب‌وکار</span><h1>همراه مطمئن کسب‌وکار شما</h1><p>مسیر دریافت خدمات و مدیریت کسب‌وکار، یکپارچه و قابل پیگیری.</p><div class="kg-hero-actions"><a class="kg-button kg-button-primary" href="<?php echo esc_url(kargozar_page_link('services')); ?>">مشاهده خدمات</a><a class="kg-button kg-button-ghost" href="<?php echo esc_url(kargozar_page_link('business-companion')); ?>">همراه کسب‌وکار</a></div></div>
  <div class="kg-hero-orbit" aria-hidden="true"><span>کارگزار</span><i></i><b></b></div>
</section>
<section class="kg-section"><div class="kg-section-heading"><div><span class="kg-eyebrow">خدمات کارگزار</span><h2>خدمات اداری و تجاری</h2></div><a class="kg-text-link" href="<?php echo esc_url(kargozar_page_link('services')); ?>">همه خدمات ←</a></div>
<div class="kg-card-grid kg-card-grid-services">
<?php
$services=['مجوزهای کسب‌وکار','ثبت برند و مالکیت فکری','ثبت شرکت','مدارک و تأییدیه‌های مکمل','خدمات بانکی','خدمات حقوقی و قراردادی','خدمات اینترنتی و تجاری','خدمات ملکی و قراردادها','خدمات توسعه کسب‌وکار','سایر خدمات تخصصی'];
foreach($services as $i=>$name): ?>
<a class="kg-service-card" href="<?php echo esc_url(kargozar_page_link('services')); ?>#service-<?php echo esc_attr($i+1); ?>"><span class="kg-card-number"><?php echo esc_html(sprintf('%02d',$i+1)); ?></span><strong><?php echo esc_html($name); ?></strong><span class="kg-card-arrow">←</span></a>
<?php endforeach; ?>
</div></section>
<section class="kg-companion-band"><div><span class="kg-eyebrow">راهکارهای رشد و مدیریت کسب‌وکار</span><h2>همراه کسب‌وکار</h2><p>ابزارهای یکپارچه برای مدیریت مالی، مشتریان، قراردادها و عملیات.</p></div><a class="kg-button kg-button-light" href="<?php echo esc_url(kargozar_page_link('business-companion')); ?>">ورود به همراه کسب‌وکار</a></section>
<?php get_footer(); ?>
