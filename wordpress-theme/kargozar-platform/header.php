<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php if (!is_front_page() && !is_page(array('account', 'documents', 'services', 'business-companion', 'knowledge-media', 'login'))) : ?>
<a class="kg-screen-reader" href="#kg-main">پرش به محتوای اصلی</a>
<header class="kg-site-header">
  <div class="kg-container kg-header-inner">
    <a class="kg-brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(get_bloginfo('name')); ?>">
      <?php if (has_custom_logo()) : the_custom_logo(); else : ?>
        <span class="kg-brand-mark" aria-hidden="true">ک</span>
        <span><?php echo esc_html(get_bloginfo('name') ?: 'کارگزار'); ?></span>
      <?php endif; ?>
    </a>
  </div>
</header>
<?php endif; ?>
