<?php
/**
 * Native WooCommerce template for the shop, product archives and product pages.
 * Cart, checkout and My Account pages are rendered by page.php so their
 * assigned WordPress page content (shortcodes or blocks) remains intact.
 */
if (!defined('ABSPATH')) { exit; }
get_header();
?>
<main id="kg-main" class="kg-content kg-woocommerce-content">
  <div class="kg-container">
    <?php if (function_exists('woocommerce_content')) : ?>
      <?php woocommerce_content(); ?>
    <?php else : ?>
      <div class="kg-content-card kg-empty">
        <h1>فروشگاه</h1>
        <p>برای نمایش فروشگاه، افزونه ووکامرس باید فعال باشد.</p>
      </div>
    <?php endif; ?>
  </div>
</main>
<?php get_footer(); ?>
