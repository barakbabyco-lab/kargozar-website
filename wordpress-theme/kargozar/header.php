<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header class="kg-header">
  <a class="kg-brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="صفحه اصلی کارگزار">
    <img src="<?php echo esc_url(KARGOZAR_URI.'/assets/brand/kargozar-logo.svg'); ?>" alt="لوگوی کارگزار">
    <span class="kg-brand-copy"><strong>کارگزار</strong><small>همراه مطمئن کسب‌وکار شما</small></span>
  </a>
</header>
<main class="kg-main">
