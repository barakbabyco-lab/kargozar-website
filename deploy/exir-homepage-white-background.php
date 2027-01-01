<?php
/**
 * Plugin Name: Exir Homepage White Background Continuity
 * Description: Keeps the ProWash ending and following laboratory section uniformly white on the Exir homepage.
 * Version: 1.1.0
 */
if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_head', function () {
    if (!is_front_page() && !is_page(51)) {
        return;
    }
    ?>
    <style id="exir-homepage-continuous-white-background">
        /* The live homepage has no .exir-site wrapper; target its actual section classes. */
        /* Match the approved 90px spacing used between the brand sections. */
        body.page-id-51 .exir-wide.exir-lab {
            padding-top: 90px !important;
        }
        body.page-id-51 .exir-wide.exir-brand-section#prowash,
        body.page-id-51 .exir-wide.exir-lab {
            background: #fff !important;
            background-image: none !important;
            color: #29252c !important;
        }
        body.page-id-51 .exir-wide.exir-lab h1,
        body.page-id-51 .exir-wide.exir-lab h2,
        body.page-id-51 .exir-wide.exir-lab h3,
        body.page-id-51 .exir-wide.exir-lab p,
        body.page-id-51 .exir-wide.exir-lab .exir-preview,
        body.page-id-51 .exir-wide.exir-lab .exir-rest {
            color: #29252c !important;
        }
        body.page-id-51 .exir-wide.exir-lab::before,
        body.page-id-51 .exir-wide.exir-lab::after {
            background: #fff !important;
            background-image: none !important;
        }
    </style>
    <?php
}, 99);
