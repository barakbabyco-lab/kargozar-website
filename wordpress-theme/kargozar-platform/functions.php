<?php
if (!defined('ABSPATH')) { exit; }

function kargozar_platform_setup() {
    load_theme_textdomain('kargozar-platform', get_template_directory() . '/languages');
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo', array('height' => 80, 'width' => 220, 'flex-height' => true, 'flex-width' => true));
    add_theme_support('html5', array('search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script'));
    add_theme_support('responsive-embeds');
    register_nav_menus(array(
        'primary' => __('منوی اصلی', 'kargozar-platform'),
        'footer' => __('منوی پایین صفحه', 'kargozar-platform'),
    ));
}
add_action('after_setup_theme', 'kargozar_platform_setup');

function kargozar_platform_assets() {
    wp_enqueue_style('kargozar-platform-style', get_stylesheet_uri(), array(), '1.2.5');
    wp_enqueue_script('kargozar-platform-script', get_template_directory_uri() . '/assets/js/theme.js', array(), '1.0.7', true);
}
add_action('wp_enqueue_scripts', 'kargozar_platform_assets');

function kargozar_platform_excerpt_length($length) {
    return 24;
}
add_filter('excerpt_length', 'kargozar_platform_excerpt_length', 999);

function kargozar_platform_excerpt_more($more) {
    return '…';
}
add_filter('excerpt_more', 'kargozar_platform_excerpt_more');

function kargozar_platform_body_classes($classes) {
    $classes[] = 'kg-theme';
    return $classes;
}
add_filter('body_class', 'kargozar_platform_body_classes');

/**
 * Ensure the four primary navigation destinations exist as clean, published pages.
 * Existing pages are preserved; only missing slugs are created.
 */
function kargozar_platform_ensure_primary_pages() {
    $pages = array(
        'account' => 'حساب کاربری',
        'services' => 'خدمات',
        'business-companion' => 'همراه کسب‌وکار',
        'knowledge-media' => 'دانش و رسانه',
        'login' => 'ورود به حساب کاربری',
    );

    foreach ($pages as $slug => $title) {
        $existing = get_page_by_path($slug, OBJECT, 'page');
        if (!$existing) {
            wp_insert_post(array(
                'post_type' => 'page',
                'post_status' => 'publish',
                'post_title' => $title,
                'post_name' => $slug,
                'post_content' => '',
                'comment_status' => 'closed',
                'ping_status' => 'closed',
            ));
        }
    }
}
add_action('init', 'kargozar_platform_ensure_primary_pages', 20);
