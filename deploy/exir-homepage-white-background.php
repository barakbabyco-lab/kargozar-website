<?php
/**
 * Plugin Name: Exir Homepage White Background Continuity
 * Description: Keeps the ProWash ending and following laboratory section uniformly white on the Exir homepage.
 * Version: 1.0.0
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
        body.page-id-51 .exir-site,
        body.page-id-51 .exir-site #prowash,
        body.page-id-51 .exir-site #prowash + .exir-lab,
        body.page-id-51 .exir-site .exir-lab {
            background-color: #fff !important;
            background-image: none !important;
        }
        body.page-id-51 .exir-site #prowash::before,
        body.page-id-51 .exir-site #prowash::after,
        body.page-id-51 .exir-site .exir-lab::before,
        body.page-id-51 .exir-site .exir-lab::after {
            background-color: #fff !important;
            background-image: none !important;
        }
        body.page-id-51 .exir-site .exir-lab,
        body.page-id-51 .exir-site .exir-lab .exir-wrap {
            color: #29252c !important;
        }
    </style>
    <?php
}, 99);
