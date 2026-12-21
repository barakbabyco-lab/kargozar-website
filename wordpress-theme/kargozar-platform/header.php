<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="kg-screen-reader" href="#kg-main">پرش به محتوای اصلی</a>
<header class="kg-site-header">
  <div class="kg-container kg-header-inner">
    <a class="kg-brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(get_bloginfo('name')); ?>">
      <?php if (has_custom_logo()) : the_custom_logo(); else : ?>
        <span class="kg-brand-mark" aria-hidden="true">ک</span>
        <span><?php echo esc_html(get_bloginfo('name') ?: 'کارگزار'); ?></span>
      <?php endif; ?>
    </a>
    <nav class="kg-nav" id="kg-primary-nav" aria-label="منوی اصلی">
      <?php
      if (has_nav_menu('primary')) {
          wp_nav_menu(array('theme_location' => 'primary', 'container' => false, 'menu_class' => '', 'fallback_cb' => false));
      } else {
          echo '<ul><li><a href="' . esc_url(home_url('/#home')) . '">خانه</a></li><li><a href="' . esc_url(home_url('/#services')) . '">خدمات</a></li><li><a href="' . esc_url(home_url('/#modules')) . '">ماژول‌ها</a></li><li><a href="' . esc_url(home_url('/#growth')) . '">توسعه کسب‌وکار</a></li><li><a href="' . esc_url(home_url('/#contact')) . '">پشتیبانی و تماس</a></li></ul>';
      }
      ?>
    </nav>
    <div class="kg-header-actions">
      <a class="kg-btn kg-btn-primary" href="<?php echo esc_url(home_url('/#contact')); ?>">درخواست مشاوره</a>
      <button class="kg-menu-toggle" type="button" aria-controls="kg-primary-nav" aria-expanded="false">منو</button>
    </div>
  </div>
</header>
