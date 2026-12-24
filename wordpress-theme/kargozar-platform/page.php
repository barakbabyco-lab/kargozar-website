<?php
// WooCommerce cart, checkout and account pages must render their own page
// content (shortcodes or blocks), not the legacy slug-based Kargozar layout.
$kg_wc_content_page = (
    (function_exists('is_cart') && is_cart()) ||
    (function_exists('is_checkout') && is_checkout()) ||
    (function_exists('is_account_page') && is_account_page()) ||
    is_page(array('cart', 'checkout', 'my-account'))
);

if ($kg_wc_content_page) :
    get_header();
    ?>
    <main id="kg-main" class="kg-content kg-woocommerce-content">
      <div class="kg-container">
        <?php while (have_posts()) : the_post(); ?>
          <div class="kg-content-card kg-woocommerce-page-content">
            <?php the_content(); ?>
          </div>
        <?php endwhile; ?>
      </div>
    </main>
    <?php
    get_footer();
else :
    get_header();
    require get_template_directory() . '/reference-layout.php';
    get_footer();
endif;
