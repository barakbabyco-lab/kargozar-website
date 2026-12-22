<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php /* The platform's branded header is rendered by reference-layout.php. Suppress the legacy WordPress header on all pages to prevent the duplicate purple test-environment bar. */ ?>
    </a>
  </div>
</header>
<?php endif; ?>
