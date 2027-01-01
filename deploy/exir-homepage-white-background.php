<?php
/**
 * Plugin Name: Exir Homepage White Background Continuity
 * Description: Exir brand, editorial and standalone laboratory page layout.
 * Version: 2.1.2
 */
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Retire the old homepage-preview page (ID 36) without deleting its content.
 * A permanent redirect consolidates search signals on the current homepage.
 */
add_action('template_redirect', function () {
    if (is_page(36)) {
        wp_safe_redirect(home_url('/'), 301, 'Exir retired homepage preview');
        exit;
    }
}, 1);

/* Keep the retired page out of WordPress core and common SEO-plugin sitemaps. */
add_filter('wp_sitemaps_posts_query_args', function ($args, $post_type) {
    if ($post_type === 'page') {
        $excluded = isset($args['post__not_in']) ? (array) $args['post__not_in'] : array();
        $excluded[] = 36;
        $args['post__not_in'] = array_values(array_unique(array_map('intval', $excluded)));
    }
    return $args;
}, 10, 2);

add_filter('rank_math/sitemap/exclude_post_ids', function ($excluded) {
    $excluded = is_array($excluded) ? $excluded : array();
    $excluded[] = 36;
    return array_values(array_unique(array_map('intval', $excluded)));
});

add_filter('wpseo_exclude_from_sitemap_by_post_ids', function ($excluded) {
    $excluded = is_array($excluded) ? $excluded : array();
    $excluded[] = 36;
    return array_values(array_unique(array_map('intval', $excluded)));
});


/* Shared Exir brand-page cleanup and homepage-matched footer. */
add_action('wp_head', function () {
    if (is_front_page() || is_page(51)) {
        return;
    }
    ?>
    <style id="exir-shared-page-footer-and-brand-cleanup">
        body:not(.page-id-51) footer.footer.footer-black.footer-big { display: none !important; }
        body:not(.page-id-51) .exir-shared-footer-wrap { width: 100vw; position: relative; left: 50%; right: 50%; margin-left: -50vw; margin-right: -50vw; }
        .exir-shared-page-menu {
            box-sizing: border-box; width: 100%; margin: 0; padding: 14px 20px;
            display: flex; align-items: center; justify-content: center; flex-wrap: wrap; gap: 0;
            direction: rtl; background: #29163c; color: #fff;
            border-top: 1px solid rgba(255,255,255,.15); border-bottom: 1px solid rgba(255,255,255,.15);
            font-family: Tahoma, Vazirmatn, sans-serif;
        }
        body.page .exir-shared-page-menu a {
            display: inline-flex; align-items: center; justify-content: center; padding: 7px 20px;
            color: #fff !important; font-family: inherit; font-size: 14px; font-weight: 600;
            line-height: 1.6; text-decoration: none !important; white-space: nowrap;
        }
        body.page .exir-shared-page-menu a + a { border-right: 1px solid rgba(255,255,255,.35); }
        body.page .exir-shared-page-menu a:hover { color: #ddd5e8 !important; text-decoration: underline !important; text-underline-offset: 4px; }
        body.page .exir-shared-contact-card {
            box-sizing: border-box; width: min(1120px, 100% - 38px); margin: 0 auto 22px;
            padding: 20px; display: flex; flex-direction: column; gap: 14px;
            direction: rtl; background: #f0f1f3; color: #29252c;
            border: 1px solid #dedfe3; border-radius: 18px;
            font-family: Tahoma, Vazirmatn, sans-serif;
        }
        body.page .exir-shared-contact-title {
            margin: 0; padding: 0 0 10px; color: #29163c;
            border-bottom: 1px solid rgba(41,22,60,.15);
            font-size: 19px; font-weight: 800; line-height: 1.7; text-align: right;
        }
        body.page .exir-shared-contact-row {
            display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 12px;
        }
        body.page .exir-shared-contact-action {
            box-sizing: border-box; min-width: 0; min-height: 56px; padding: 12px 10px;
            display: flex; align-items: center; justify-content: center; text-align: center;
            direction: rtl; background: #1d102b; color: #fff !important;
            border: 1px solid rgba(255,255,255,.34); border-radius: 12px;
            font-size: 15px; font-weight: 700; line-height: 1.8;
            text-decoration: none !important; overflow-wrap: anywhere;
        }
        body.page .exir-shared-contact-address {
            width: calc(100% - 24px); align-self: center; min-height: 62px; padding: 12px 18px;
        }
        body.page .exir-shared-contact-static { cursor: default; }
        body.page .exir-shared-footer {
            padding: 35px 0 24px; background: #f4f4f6 !important; background-image: none !important;
            color: #29252c !important; border-top: 1px solid #e2e0e5;
            font-family: Tahoma, Vazirmatn, sans-serif; line-height: 2;
        }
        body.page .exir-shared-footer .exir-shared-footer-inner { width: min(1120px, 100% - 38px); margin: 0 auto; }
        body.page .exir-shared-footer .exir-footer-logos {
            display: flex; justify-content: center; align-items: center; gap: 22px; flex-wrap: wrap; padding: 6px 0 26px;
        }
        body.page .exir-shared-footer .exir-footer-logos img {
            width: 76px; height: 64px; object-fit: contain; background: #fff; border-radius: 10px; padding: 6px;
        }
        body.page .exir-shared-footer .exir-legal {
            text-align: center; border-top: 1px solid rgba(41,37,44,.15); padding-top: 20px;
            font-size: 13px; color: #29252c !important;
        }
        body.page .exir-shared-footer .exir-credit { margin: 8px 0 16px; }
        body.page .exir-shared-footer .exir-credit a { color: #4b0082; text-decoration: none; }
        body.page .exir-shared-footer .exir-domain {
            text-align: center; color: #29252c !important; letter-spacing: .13em;
            font-weight: 900; font-size: 13px; direction: ltr;
        }
        body.page-id-116 article#post-116 figure figcaption,
        body.page-id-117 article#post-117 figure figcaption,
        body.page-id-118 article#post-118 figure figcaption { display: none !important; }
        @media (max-width: 600px) {
            body.page .exir-shared-page-menu { padding: 10px 8px; row-gap: 2px; }
            body.page .exir-shared-page-menu a { padding: 7px 12px; font-size: 13px; }
            body.page .exir-shared-contact-card { width: calc(100% - 24px); margin-bottom: 16px; padding: 14px; gap: 12px; border-radius: 14px; }
            body.page .exir-shared-contact-title { font-size: 17px; }
            body.page .exir-shared-contact-row { gap: 9px; }
            body.page .exir-shared-contact-action { min-height: 54px; padding: 10px 7px; font-size: 13px; border-radius: 10px; }
            body.page .exir-shared-contact-address { width: calc(100% - 14px); min-height: 60px; }
            body.page .exir-shared-footer { padding: 28px 0 20px; }
            body.page .exir-shared-footer .exir-footer-logos { gap: 12px; padding-bottom: 20px; }
        }

        /* Blog archive uses body.blog rather than body.page: restore the shared footer layout there only. */
        body.blog .exir-shared-page-menu {
            box-sizing: border-box !important; width: 100% !important; margin: 0 !important;
            padding: 14px 20px !important; display: flex !important; flex-direction: row !important;
            align-items: center !important; justify-content: center !important; flex-wrap: wrap !important;
            gap: 0 !important; direction: rtl !important; background: #29163c !important; color: #fff !important;
            border-top: 1px solid rgba(255,255,255,.15) !important;
            border-bottom: 1px solid rgba(255,255,255,.15) !important;
            font-family: Tahoma, Vazirmatn, sans-serif !important;
        }
        body.blog .exir-shared-page-menu a {
            box-sizing: border-box !important; display: inline-flex !important; flex: 0 0 auto !important;
            width: auto !important; min-height: 0 !important; align-items: center !important; justify-content: center !important;
            padding: 7px 20px !important; margin: 0 !important; color: #fff !important;
            font-family: inherit !important; font-size: 14px !important; font-weight: 600 !important;
            line-height: 1.6 !important; text-decoration: none !important; white-space: nowrap !important;
            background: transparent !important; border: 0 !important; box-shadow: none !important;
        }
        body.blog .exir-shared-page-menu a + a { border-right: 1px solid rgba(255,255,255,.35) !important; }
        body.blog .exir-shared-footer-wrap {
            display: block !important; box-sizing: border-box !important; width: 100vw !important;
            max-width: 100vw !important; position: relative !important; left: 50% !important; right: 50% !important;
            margin-left: -50vw !important; margin-right: -50vw !important; clear: both !important;
        }
        body.blog .exir-shared-contact-card {
            box-sizing: border-box !important; width: min(1120px, calc(100% - 38px)) !important;
            margin: 0 auto 22px !important; padding: 20px !important; display: flex !important;
            flex-direction: column !important; gap: 14px !important; direction: rtl !important;
            background: #f0f1f3 !important; color: #29252c !important;
            border: 1px solid #dedfe3 !important; border-radius: 18px !important;
            font-family: Tahoma, Vazirmatn, sans-serif !important;
        }
        body.blog .exir-shared-contact-title {
            display: block !important; width: 100% !important; margin: 0 !important; padding: 0 0 10px !important;
            color: #29163c !important; border-bottom: 1px solid rgba(41,22,60,.15) !important;
            font-size: 19px !important; font-weight: 800 !important; line-height: 1.7 !important; text-align: right !important;
        }
        body.blog .exir-shared-contact-row {
            display: grid !important; grid-template-columns: repeat(2,minmax(0,1fr)) !important; gap: 12px !important;
        }
        body.blog .exir-shared-contact-action {
            box-sizing: border-box !important; min-width: 0 !important; min-height: 56px !important;
            width: auto !important; margin: 0 !important; padding: 12px 10px !important;
            display: flex !important; align-items: center !important; justify-content: center !important;
            text-align: center !important; direction: rtl !important; background: #1d102b !important;
            color: #fff !important; border: 1px solid rgba(255,255,255,.34) !important;
            border-radius: 12px !important; font-size: 15px !important; font-weight: 700 !important;
            line-height: 1.8 !important; text-decoration: none !important; overflow-wrap: anywhere !important;
            box-shadow: none !important;
        }
        body.blog .exir-shared-contact-address { width: calc(100% - 24px) !important; align-self: center !important; min-height: 62px !important; }
        body.blog .exir-shared-footer {
            display: block !important; box-sizing: border-box !important; width: 100% !important;
            margin: 0 !important; padding: 35px 0 24px !important; background: #f4f4f6 !important;
            background-image: none !important; color: #29252c !important; border-top: 1px solid #e2e0e5 !important;
            font-family: Tahoma, Vazirmatn, sans-serif !important; line-height: 2 !important;
        }
        body.blog .exir-shared-footer .exir-shared-footer-inner {
            box-sizing: border-box !important; display: block !important; width: min(1120px, calc(100% - 38px)) !important;
            max-width: 1120px !important; margin: 0 auto !important; padding: 0 !important;
        }
        body.blog .exir-shared-footer .exir-footer-logos {
            box-sizing: border-box !important; width: 100% !important; margin: 0 auto !important;
            padding: 6px 0 26px !important; display: flex !important; flex-direction: row !important;
            align-items: center !important; justify-content: center !important; flex-wrap: wrap !important; gap: 22px !important;
        }
        body.blog .exir-shared-footer .exir-footer-logos img {
            box-sizing: border-box !important; display: block !important; flex: 0 0 76px !important;
            width: 76px !important; min-width: 76px !important; max-width: 76px !important;
            height: 64px !important; min-height: 64px !important; max-height: 64px !important;
            object-fit: contain !important; background: #fff !important; border-radius: 10px !important;
            padding: 6px !important; margin: 0 !important;
        }
        body.blog .exir-shared-footer .exir-legal {
            display: block !important; width: 100% !important; box-sizing: border-box !important;
            text-align: center !important; border-top: 1px solid rgba(41,37,44,.15) !important;
            padding-top: 20px !important; font-size: 13px !important; color: #29252c !important;
        }
        body.blog .exir-shared-footer .exir-credit { margin: 8px 0 16px !important; }
        body.blog .exir-shared-footer .exir-credit a { color: #4b0082 !important; text-decoration: none !important; }
        body.blog .exir-shared-footer .exir-domain {
            display: block !important; width: 100% !important; text-align: center !important;
            color: #29252c !important; letter-spacing: .13em !important; font-weight: 900 !important;
            font-size: 13px !important; direction: ltr !important;
        }
        @media (max-width: 600px) {
            body.blog .exir-shared-page-menu { padding: 10px 8px !important; row-gap: 2px !important; }
            body.blog .exir-shared-page-menu a { padding: 7px 12px !important; font-size: 13px !important; }
            body.blog .exir-shared-contact-card { width: calc(100% - 24px) !important; margin-bottom: 16px !important; padding: 14px !important; gap: 12px !important; border-radius: 14px !important; }
            body.blog .exir-shared-contact-title { font-size: 17px !important; }
            body.blog .exir-shared-contact-row { gap: 9px !important; }
            body.blog .exir-shared-contact-action { min-height: 54px !important; padding: 10px 7px !important; font-size: 13px !important; border-radius: 10px !important; }
            body.blog .exir-shared-contact-address { width: calc(100% - 14px) !important; min-height: 60px !important; }
            body.blog .exir-shared-footer { padding: 28px 0 20px !important; }
            body.blog .exir-shared-footer .exir-footer-logos { gap: 12px !important; padding-bottom: 20px !important; }
        }
    

        /* Individual article pages use the same contact and footer presentation as the blog archive. */
        body.single-post .exir-shared-page-menu {
            box-sizing: border-box !important; width: 100% !important; margin: 0 !important;
            padding: 14px 20px !important; display: flex !important; flex-direction: row !important;
            align-items: center !important; justify-content: center !important; flex-wrap: wrap !important;
            gap: 0 !important; direction: rtl !important; background: #29163c !important; color: #fff !important;
            border-top: 1px solid rgba(255,255,255,.15) !important;
            border-bottom: 1px solid rgba(255,255,255,.15) !important;
            font-family: Tahoma, Vazirmatn, sans-serif !important;
        }
        body.single-post .exir-shared-page-menu a {
            box-sizing: border-box !important; display: inline-flex !important; flex: 0 0 auto !important;
            width: auto !important; min-height: 0 !important; align-items: center !important; justify-content: center !important;
            padding: 7px 20px !important; margin: 0 !important; color: #fff !important;
            font-family: inherit !important; font-size: 14px !important; font-weight: 600 !important;
            line-height: 1.6 !important; text-decoration: none !important; white-space: nowrap !important;
            background: transparent !important; border: 0 !important; box-shadow: none !important;
        }
        body.single-post .exir-shared-page-menu a + a { border-right: 1px solid rgba(255,255,255,.35) !important; }
        body.single-post .exir-shared-footer-wrap {
            display: block !important; box-sizing: border-box !important; width: 100vw !important;
            max-width: 100vw !important; position: relative !important; left: 50% !important; right: 50% !important;
            margin-left: -50vw !important; margin-right: -50vw !important; clear: both !important;
        }
        body.single-post .exir-shared-contact-card {
            box-sizing: border-box !important; width: min(1120px, calc(100% - 38px)) !important;
            margin: 0 auto 22px !important; padding: 20px !important; display: flex !important;
            flex-direction: column !important; gap: 14px !important; direction: rtl !important;
            background: #f0f1f3 !important; color: #29252c !important;
            border: 1px solid #dedfe3 !important; border-radius: 18px !important;
            font-family: Tahoma, Vazirmatn, sans-serif !important;
        }
        body.single-post .exir-shared-contact-title {
            display: block !important; width: 100% !important; margin: 0 !important; padding: 0 0 10px !important;
            color: #29163c !important; border-bottom: 1px solid rgba(41,22,60,.15) !important;
            font-size: 19px !important; font-weight: 800 !important; line-height: 1.7 !important; text-align: right !important;
        }
        body.single-post .exir-shared-contact-row {
            display: grid !important; grid-template-columns: repeat(2,minmax(0,1fr)) !important; gap: 12px !important;
        }
        body.single-post .exir-shared-contact-action {
            box-sizing: border-box !important; min-width: 0 !important; min-height: 56px !important;
            width: auto !important; margin: 0 !important; padding: 12px 10px !important;
            display: flex !important; align-items: center !important; justify-content: center !important;
            text-align: center !important; direction: rtl !important; background: #1d102b !important;
            color: #fff !important; border: 1px solid rgba(255,255,255,.34) !important;
            border-radius: 12px !important; font-size: 15px !important; font-weight: 700 !important;
            line-height: 1.8 !important; text-decoration: none !important; overflow-wrap: anywhere !important;
            box-shadow: none !important;
        }
        body.single-post .exir-shared-contact-address { width: calc(100% - 24px) !important; align-self: center !important; min-height: 62px !important; }
        body.single-post .exir-shared-footer {
            display: block !important; box-sizing: border-box !important; width: 100% !important;
            margin: 0 !important; padding: 35px 0 24px !important; background: #f4f4f6 !important;
            background-image: none !important; color: #29252c !important; border-top: 1px solid #e2e0e5 !important;
            font-family: Tahoma, Vazirmatn, sans-serif !important; line-height: 2 !important;
        }
        body.single-post .exir-shared-footer .exir-shared-footer-inner {
            box-sizing: border-box !important; display: block !important; width: min(1120px, calc(100% - 38px)) !important;
            max-width: 1120px !important; margin: 0 auto !important; padding: 0 !important;
        }
        body.single-post .exir-shared-footer .exir-footer-logos {
            box-sizing: border-box !important; width: 100% !important; margin: 0 auto !important;
            padding: 6px 0 26px !important; display: flex !important; flex-direction: row !important;
            align-items: center !important; justify-content: center !important; flex-wrap: wrap !important; gap: 22px !important;
        }
        body.single-post .exir-shared-footer .exir-footer-logos img {
            box-sizing: border-box !important; display: block !important; flex: 0 0 76px !important;
            width: 76px !important; min-width: 76px !important; max-width: 76px !important;
            height: 64px !important; min-height: 64px !important; max-height: 64px !important;
            object-fit: contain !important; background: #fff !important; border-radius: 10px !important;
            padding: 6px !important; margin: 0 !important;
        }
        body.single-post .exir-shared-footer .exir-legal {
            display: block !important; width: 100% !important; box-sizing: border-box !important;
            text-align: center !important; border-top: 1px solid rgba(41,37,44,.15) !important;
            padding-top: 20px !important; font-size: 13px !important; color: #29252c !important;
        }
        body.single-post .exir-shared-footer .exir-credit { margin: 8px 0 16px !important; }
        body.single-post .exir-shared-footer .exir-credit a { color: #4b0082 !important; text-decoration: none !important; }
        body.single-post .exir-shared-footer .exir-domain {
            display: block !important; width: 100% !important; text-align: center !important;
            color: #29252c !important; letter-spacing: .13em !important; font-weight: 900 !important;
            font-size: 13px !important; direction: ltr !important;
        }
        @media (max-width: 600px) {
            body.single-post .exir-shared-page-menu { padding: 10px 8px !important; row-gap: 2px !important; }
            body.single-post .exir-shared-page-menu a { padding: 7px 12px !important; font-size: 13px !important; }
            body.single-post .exir-shared-contact-card { width: calc(100% - 24px) !important; margin-bottom: 16px !important; padding: 14px !important; gap: 12px !important; border-radius: 14px !important; }
            body.single-post .exir-shared-contact-title { font-size: 17px !important; }
            body.single-post .exir-shared-contact-row { gap: 9px !important; }
            body.single-post .exir-shared-contact-action { min-height: 54px !important; padding: 10px 7px !important; font-size: 13px !important; border-radius: 10px !important; }
            body.single-post .exir-shared-contact-address { width: calc(100% - 14px) !important; min-height: 60px !important; }
            body.single-post .exir-shared-footer { padding: 28px 0 20px !important; }
            body.single-post .exir-shared-footer .exir-footer-logos { gap: 12px !important; padding-bottom: 20px !important; }
        }
    
    </style>
    <?php
}, 100);

add_action('wp_head', function () {
    if (!is_front_page() && !is_page(51)) {
        return;
    }
    ?>
    <style id="exir-homepage-continuous-white-background">

        /* Glass identification strip over the top edge of the homepage hero image. */
        body.page-id-51 .exir-wide.exir-hero {
            position: relative !important;
        }
        body.page-id-51 .exir-hero-glass-title {
            box-sizing: border-box;
            position: absolute;
            z-index: 5;
            top: 0;
            right: 0;
            left: 0;
            width: 100%;
            height: 30px;
            min-height: 30px;
            padding: 0 18px;
            display: flex;
            align-items: center;
            justify-content: flex-start;
            direction: rtl;
            background: rgba(255,255,255,.58);
            -webkit-backdrop-filter: blur(9px);
            backdrop-filter: blur(9px);
            border-bottom: 1px solid rgba(255,255,255,.38);
            color: #29163c;
            font-family: inherit;
            font-size: 14px;
            font-weight: 700;
            line-height: 30px;
            text-align: right;
            pointer-events: none;
        }
        @media (max-width: 600px) {
            body.page-id-51 .exir-hero-glass-title {
                padding: 0 12px;
                font-size: 12px;
            }
        }

        /* The live homepage has no .exir-site wrapper; target its actual section classes. */
        /* Match the approved 90px spacing used between the brand sections. */
        body.page-id-51 .exir-wide.exir-lab {
            padding-top: 90px !important;
        }
        /* Laboratory and blog use the same content canvas and image width. */
        body.page-id-51 .exir-wide.exir-lab .exir-wrap {
            box-sizing: border-box !important;
            width: min(96%, 1600px) !important;
            max-width: 1600px !important;
            margin-left: auto !important;
            margin-right: auto !important;
        }
        body.page-id-51 .exir-wide.exir-lab .exir-feature-photo {
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            height: auto !important;
            margin-top: 0 !important;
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
        body.page-id-51 .exir-lab-heading-bar {
            box-sizing: border-box;
            width: 100%;
            min-height: 50px;
            margin: 0 0 10px !important;
            padding: 0 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            direction: rtl;
            background: #29163c;
            color: #fff;
            border-radius: 0;
            font-family: inherit;
            font-size: 18px;
            font-weight: 700;
            line-height: 1.2;
        }
        body.page-id-51 .exir-lab-heading-bar .exir-lab-heading-fa,
        body.page-id-51 .exir-lab-heading-bar .exir-lab-heading-en {
            display: block;
            color: #fff !important;
            white-space: nowrap;
        }
        body.page-id-51 .exir-lab-heading-bar .exir-lab-heading-en {
            direction: ltr;
            text-align: left;
            letter-spacing: .5px;
            font-size: 16px;
            font-weight: 600;
        }
        /* Contact panel: align its canvas with the laboratory heading bar. */
        body.page-id-51 .exir-wide.exir-contact .exir-wrap {
            box-sizing: border-box !important;
            width: min(96%, 1600px) !important;
            max-width: 1600px !important;
            margin-left: auto !important;
            margin-right: auto !important;
        }
        body.page-id-51 .exir-wide.exir-contact .exir-contact-grid {
            display: flex !important;
            flex-direction: column !important;
            align-items: stretch !important;
            gap: 90px !important;
        }
        body.page-id-51 .exir-office-heading-bar {
            box-sizing: border-box;
            width: 100% !important;
            max-width: 100% !important;
            min-height: 50px;
            margin: 0 0 10px !important;
            padding: 0 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            direction: rtl;
            background: #29163c;
            color: #fff;
            border-radius: 20px;
            font-family: inherit;
            font-size: 18px;
            font-weight: 700;
            line-height: 1.2;
        }
        body.page-id-51 .exir-office-heading-bar {
            margin-bottom: -80px !important;
        }
        body.page-id-51 .exir-wide.exir-contact .exir-section-click-caption {
            margin-top: -80px !important;
            position: relative;
            z-index: 1;
        }
        body.page-id-51 .exir-office-heading-bar span { color: #fff !important; white-space: nowrap; }
        body.page-id-51 .exir-office-heading-bar .exir-office-heading-en { direction: ltr; text-align: left; font-size: 16px; font-weight: 600; letter-spacing: .5px; }
        body.page-id-51 .exir-wide.exir-contact .exir-contact-photo {
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            height: auto !important;
            margin-top: 0 !important;
        }
        /* Remove the former Blog heading/photo/caption from the contact section. */
        body.page-id-51 .exir-wide.exir-contact .exir-office-heading-bar,
        body.page-id-51 .exir-wide.exir-contact .exir-contact-photo,
        body.page-id-51 .exir-wide.exir-contact .exir-section-click-caption {
            display: none !important;
        }
        /* Restore the original dark knowledge-and-awareness Blog callout. */
        body.page-id-51 .exir-wide.exir-blog-cta {
            display: block !important;
            position: relative !important;
            overflow: hidden !important;
            background-color: #29163c !important;
            background-image:
                linear-gradient(rgba(22, 12, 32, .54), rgba(22, 12, 32, .54)),
                url("https://exir.kargozarr.ir/wp-content/uploads/2026/12/file_00000000e9b09210b65161b33be80812.png") !important;
            background-position: center center !important;
            background-size: cover !important;
            background-repeat: no-repeat !important;
            color: #fff !important;
        }
        body.page-id-51 .exir-wide.exir-blog-cta > .exir-wrap {
            position: relative !important;
            z-index: 1 !important;
        }
        body.page-id-51 .exir-wide.exir-blog-cta h1,
        body.page-id-51 .exir-wide.exir-blog-cta h2,
        body.page-id-51 .exir-wide.exir-blog-cta h3,
        body.page-id-51 .exir-wide.exir-blog-cta p {
            color: #fff !important;
        }

        /* Frosted-glass treatment for the Blog call-to-action button. */
        body.page-id-51 .exir-wide.exir-blog-cta .exir-blog-btn {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            padding: 13px 26px !important;
            background: rgba(255, 255, 255, .17) !important;
            color: #fff !important;
            border: 1px solid rgba(255, 255, 255, .62) !important;
            border-radius: 14px !important;
            -webkit-backdrop-filter: blur(12px) saturate(145%) !important;
            backdrop-filter: blur(12px) saturate(145%) !important;
            box-shadow: 0 8px 24px rgba(12, 7, 20, .16), inset 0 1px 0 rgba(255, 255, 255, .28) !important;
            text-decoration: none !important;
            transition: background .2s ease, border-color .2s ease, transform .2s ease !important;
        }
        body.page-id-51 .exir-wide.exir-blog-cta .exir-blog-btn:hover {
            background: rgba(255, 255, 255, .27) !important;
            border-color: rgba(255, 255, 255, .82) !important;
            transform: translateY(-1px);
        }
        @media (max-width: 600px) {
            body.page-id-51 .exir-wide.exir-blog-cta .exir-blog-btn {
                padding: 11px 18px !important;
            }
        }
        body.page-id-51 .exir-contact-actions-card {
            box-sizing: border-box;
            width: 100%;
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 14px;
            background: #F0F1F3;
            color: #29252c;
            border: 1px solid #dedfe3;
            border-radius: 18px;
        }
        body.page-id-51 .exir-contact-card-title {
            margin: 0 0 2px !important; padding: 0 0 10px;
            color: #29163c !important; border-bottom: 1px solid rgba(41,22,60,.15);
            font-size: 19px; font-weight: 800; line-height: 1.7; text-align: right;
        }
        body.page-id-51 .exir-contact-action-row {
            width: 100%;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }
        body.page-id-51 .exir-contact-action {
            box-sizing: border-box;
            min-width: 0;
            min-height: 56px;
            padding: 12px 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            direction: rtl;
            background: #1d102b;
            color: #fff !important;
            border: 1px solid rgba(255,255,255,.34);
            border-radius: 12px;
            font-family: inherit;
            font-size: 16px;
            font-weight: 700;
            line-height: 1.5;
            text-decoration: none !important;
            overflow-wrap: anywhere;
        }
        body.page-id-51 .exir-contact-action-address {
            width: calc(100% - 24px);
            align-self: center;
            min-height: 62px;
            padding-left: 18px;
            padding-right: 18px;
        }
        body.page-id-51 .exir-contact-action-static {
            cursor: default;
        }
        body.page-id-51 .exir-wide.exir-contact .exir-contact-photo {
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            height: auto !important;
            margin: 0 !important;
            border-radius: 18px;
        }
        body.page-id-51 .exir-wide.exir-contact .exir-section-click-caption {
            width: 100% !important;
            max-width: 100% !important;
            margin: 10px auto 0 !important;
            text-align: center !important;
        }
        @media (max-width: 600px) {
            body.page-id-51 .exir-contact-actions-card {
                padding: 14px;
                gap: 12px;
                border-radius: 14px;
            }
            body.page-id-51 .exir-office-heading-bar { min-height: 50px; padding: 0 14px; font-size: 16px; }
            body.page-id-51 .exir-office-heading-bar .exir-office-heading-en { font-size: 14px; }
            body.page-id-51 .exir-contact-card-title { font-size: 17px; }
            body.page-id-51 .exir-contact-action-row {
                gap: 9px;
            }
            body.page-id-51 .exir-contact-action {
                min-height: 54px;
                padding: 10px 7px;
                font-size: 14px;
                border-radius: 10px;
            }
            body.page-id-51 .exir-contact-action-address {
                width: calc(100% - 14px);
                min-height: 60px;
            }
        }
        @media (max-width: 600px) {
            body.page-id-51 .exir-lab-heading-bar {
                min-height: 50px;
                padding: 0 14px;
                margin-bottom: 10px !important;
                font-size: 16px;
            }
            body.page-id-51 .exir-lab-heading-bar .exir-lab-heading-en {
                font-size: 14px;
            }
        }
    
        /* Factory gallery: keep images unobstructed by captions layered over them. */
        body.page-id-51 .exir-wide.exir-gallery .exir-gallery-grid figure figcaption {
            display: none !important;
        }

        /* Factory gallery lightbox: every gallery image opens large on click. */
        body.page-id-51 .exir-wide.exir-gallery .exir-gallery-grid figure img {
            cursor: zoom-in !important;
        }
        body.page-id-51 .exir-gallery-lightbox {
            position: fixed;
            inset: 0;
            z-index: 999999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 56px 18px 24px;
            background: rgba(8, 6, 12, .94);
            -webkit-backdrop-filter: blur(5px);
            backdrop-filter: blur(5px);
        }
        body.page-id-51 .exir-gallery-lightbox.is-open { display: flex; }
        body.page-id-51 .exir-gallery-lightbox img {
            display: block;
            max-width: 96vw;
            max-height: calc(100vh - 88px);
            width: auto;
            height: auto;
            object-fit: contain;
            border-radius: 8px;
            box-shadow: 0 18px 60px rgba(0,0,0,.45);
            cursor: zoom-out;
        }
        body.page-id-51 .exir-gallery-lightbox-close {
            position: absolute;
            top: 12px;
            right: 16px;
            width: 44px;
            height: 44px;
            border: 1px solid rgba(255,255,255,.55);
            border-radius: 50%;
            background: rgba(255,255,255,.12);
            color: #fff;
            font: 32px/1 Arial, sans-serif;
            cursor: pointer;
        }
        @media (max-width: 600px) {
            body.page-id-51 .exir-gallery-lightbox { padding: 58px 8px 18px; }
            body.page-id-51 .exir-gallery-lightbox img { max-width: 98vw; max-height: calc(100vh - 82px); }
        }
        /* Light footer with page-access buttons below the logos. */
        body.page-id-51 .exir-wide.exir-footer {
            background: #f4f4f6 !important;
            background-image: none !important;
            color: #29252c !important;
            border-top: 1px solid #e2e0e5;
        }
        body.page-id-51 .exir-wide.exir-footer .exir-legal,
        body.page-id-51 .exir-wide.exir-footer .exir-domain {
            color: #29252c !important;
        }
        /* Remove footer quick-access buttons; use a conventional page menu above the footer. */
        body.page-id-51 .exir-footer-quick-title,
        body.page-id-51 .exir-footer-page-links {
            display: none !important;
        }
        body.page-id-51 .exir-bottom-page-menu {
            box-sizing: border-box;
            width: 100%;
            margin: 0;
            padding: 14px 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
            gap: 0;
            direction: rtl;
            background: #29163c;
            color: #fff;
            border-top: 1px solid rgba(255,255,255,.15);
            border-bottom: 1px solid rgba(255,255,255,.15);
        }
        body.page-id-51 .exir-bottom-page-menu a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 7px 20px;
            color: #fff !important;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.6;
            text-decoration: none !important;
            white-space: nowrap;
        }
        body.page-id-51 .exir-bottom-page-menu a + a {
            border-right: 1px solid rgba(255,255,255,.35);
        }
        body.page-id-51 .exir-bottom-page-menu a:hover {
            color: #ddd5e8 !important;
            text-decoration: underline !important;
            text-underline-offset: 4px;
        }
        @media (max-width: 600px) {
            body.page-id-51 .exir-bottom-page-menu {
                padding: 10px 8px;
                row-gap: 2px;
            }
            body.page-id-51 .exir-bottom-page-menu a {
                padding: 7px 12px;
                font-size: 13px;
            }
        }
</style>
    <?php
}, 99);


add_action('wp_footer', function () {
    if ((!is_page() && !is_home() && !is_single()) || is_page(51)) {
        return;
    }
    ?>
    <div class="exir-shared-footer-wrap">
        <section class="exir-shared-contact-card" aria-label="راه‌های ارتباط با شرکت">
            <h2 class="exir-shared-contact-title">راه‌های ارتباطی</h2>
            <div class="exir-shared-contact-row">
                <a class="exir-shared-contact-action" href="tel:09921531631">۰۹۹۲۱۵۳۱۶۳۱</a>
                <a class="exir-shared-contact-action" href="tel:09388693669">۰۹۳۸۸۶۹۳۶۶۹</a>
            </div>
            <div class="exir-shared-contact-action exir-shared-contact-address">آدرس کارخانه: استان تهران شهرستان شهریار بلوار شهیدان مداحی بلوار آیت الله خامنه ای ابتدای بلوار پلاک ۳</div>
            <div class="exir-shared-contact-row">
                <a class="exir-shared-contact-action" href="mailto:info@exir.kargozarr.ir">info@exir.kargozarr.ir</a>
                <span class="exir-shared-contact-action exir-shared-contact-static">تماس تصویری</span>
            </div>
        </section>
        <nav class="exir-shared-page-menu" aria-label="منوی صفحات سایت">
            <a href="https://exir.kargozarr.ir/">صفحه اصلی</a>
            <a href="https://exir.kargozarr.ir/?page_id=118">آلبینو</a>
            <a href="https://exir.kargozarr.ir/?page_id=117">پریما</a>
            <a href="https://exir.kargozarr.ir/?page_id=116">پروواش</a>
            <a href="https://exir.kargozarr.ir/?page_id=172">آزمایشگاه</a>
            <a href="https://exir.kargozarr.ir/?page_id=56">وبلاگ</a>
        </nav>
        <footer class="exir-shared-footer">
            <div class="exir-shared-footer-inner">
                <div class="exir-footer-logos">
                    <img decoding="async" src="https://exir.kargozarr.ir/wp-content/uploads/2026/12/Screenshot_%DB%B2%DB%B0%DB%B2%DB%B6%DB%B1%DB%B2%DB%B2%DB%B9-%DB%B1%DB%B3%DB%B0%DB%B7%DB%B5%DB%B9_Gallery-e1798538453555.jpg" alt="اکسیر">
                    <img decoding="async" src="https://exir.kargozarr.ir/wp-content/uploads/2026/12/file_00000000b990921099268bd93528d88e.png" alt="آلبینو">
                    <img decoding="async" src="https://exir.kargozarr.ir/wp-content/uploads/2026/12/file_00000000d99c9210a959c4467c19de8b.png" alt="پریما">
                    <img decoding="async" src="https://exir.kargozarr.ir/wp-content/uploads/2026/12/Prowash.jpg" alt="پروواش">
                </div>
                <div class="exir-legal">تمامی حقوق مادی و معنوی این وب‌سایت متعلق به شرکت یگانه اکسیر کهن است.</div>
                <div class="exir-legal exir-credit">ساخته‌شده توسط تیم فنی <a href="https://kargozarr.ir/" target="_blank" rel="noopener">کارگزار</a> | سرپرست تیم: <a href="https://ho3in.barakmod.ir/" target="_blank" rel="noopener">حسین کشوری</a></div>
                <div class="exir-domain">www.EXIR.KARGOZARR.IR</div>
            </div>
        </footer>
    </div>
    <script id="exir-clean-brand-page-extra-captions">
    (function () {
        function cleanBrandPageExtras() {
            var body = document.body;
            if (!body || !(/page-id-(116|117|118)/.test(body.className))) return;
            var article = document.querySelector('article#post-116, article#post-117, article#post-118');
            if (!article) return;
            article.querySelectorAll('figure figcaption').forEach(function (caption) { caption.remove(); });
            article.querySelectorAll('p').forEach(function (paragraph) {
                var value = (paragraph.textContent || '').replace(/\s+/g, ' ').trim();
                if (value === 'برند محصولات شوینده شرکت یگانه اکسیر کهن' ||
                    value.indexOf('در این بخش تصاویر رسمی برند و محصولات') === 0 ||
                    value.indexOf('آلبینو؛ از برندهای شرکت یگانه اکسیر کهن') === 0 ||
                    value.indexOf('پریما؛ از برندهای شرکت یگانه اکسیر کهن') === 0 ||
                    value.indexOf('پروواش؛ از برندهای شرکت یگانه اکسیر کهن') === 0) {
                    paragraph.remove();
                }
            });
        }
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', cleanBrandPageExtras);
        else cleanBrandPageExtras();
    }());
    </script>
    <?php
}, 100);

add_action('wp_footer', function () {
    if (!is_front_page() && !is_page(51)) {
        return;
    }
    ?>

    <script id="exir-hero-glass-title">
    (function () {
        function addHeroGlassTitle() {
            var hero = document.querySelector('body.page-id-51 .exir-wide.exir-hero');
            if (!hero || hero.querySelector('.exir-hero-glass-title')) return;
            var bar = document.createElement('div');
            bar.className = 'exir-hero-glass-title';
            bar.textContent = 'وبسایت رسمی شرکت یگانه اکسیر کهن';
            bar.setAttribute('aria-label', 'وبسایت رسمی شرکت یگانه اکسیر کهن');
            hero.insertBefore(bar, hero.firstChild);
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', addHeroGlassTitle);
        } else {
            addHeroGlassTitle();
        }
    }());
    </script>

    <script id="exir-laboratory-heading-bar">
    (function () {
        function addLaboratoryHeading() {
            var section = document.querySelector('body.page-id-51 .exir-wide.exir-lab');
            if (!section) return;
            var wrap = section.querySelector('.exir-wrap');
            var photo = section.querySelector('.exir-feature-photo');
            if (!wrap || !photo) return;
            var oldCard = section.querySelector('.exir-lab-card');
            if (oldCard) oldCard.remove();
            if (wrap.querySelector('.exir-lab-heading-bar')) return;
            var bar = document.createElement('div');
            bar.className = 'exir-lab-heading-bar';
            bar.style.borderRadius = window.getComputedStyle(photo).borderRadius;
            bar.setAttribute('aria-label', 'آزمایشگاه - Laboratory');
            var fa = document.createElement('span');
            fa.className = 'exir-lab-heading-fa';
            fa.textContent = 'آزمایشگاه';
            var en = document.createElement('span');
            en.className = 'exir-lab-heading-en';
            en.textContent = 'LABORATORY';
            bar.appendChild(fa);
            bar.appendChild(en);
            wrap.insertBefore(bar, photo);
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', addLaboratoryHeading);
        } else {
            addLaboratoryHeading();
        }
    }());
    </script>

    <style id="exir-section-clickable-links">
        body.page-id-51 .exir-section-heading-link,
        body.page-id-51 .exir-section-image-link {
            display: block !important;
            color: inherit !important;
            text-decoration: none !important;
        }
        body.page-id-51 .exir-section-heading-link:hover,
        body.page-id-51 .exir-section-image-link:hover { text-decoration: none !important; }
        body.page-id-51 .exir-section-click-caption {
            display: block;
            width: 100%;
            margin: 10px auto 0 !important;
            padding: 0 10px;
            box-sizing: border-box;
            color: #29163c !important;
            text-align: center !important;
            font-family: inherit;
            font-size: 14px;
            font-weight: 500;
            line-height: 1.8;
        }
    </style>
    <script id="exir-section-clickable-links-script">
    (function () {
        var destinations = [
            { id: 'albino', url: 'https://exir.kargozarr.ir/?page_id=118', name: 'آلبینو' },
            { id: 'prima', url: 'https://exir.kargozarr.ir/?page_id=117', name: 'پریما' },
            { id: 'prowash', url: 'https://exir.kargozarr.ir/?page_id=116', name: 'پروواش' }
        ];
        function linkElement(parent, selector, url, className) {
            var el = parent.querySelector(selector);
            if (!el) return null;
            if (el.parentElement && el.parentElement.tagName === 'A') {
                el.parentElement.href = url;
                el.parentElement.classList.add(className);
                return el.parentElement;
            }
            var a = document.createElement('a');
            a.href = url;
            a.className = className;
            a.setAttribute('aria-label', 'مشاهده صفحه ' + parent.id);
            el.parentNode.insertBefore(a, el);
            a.appendChild(el);
            return a;
        }
        function applySectionLinks() {
            destinations.forEach(function (item) {
                var section = document.querySelector('body.page-id-51 .exir-brand-section#' + item.id);
                if (!section) return;
                linkElement(section, '.exir-brand-namebar', item.url, 'exir-section-heading-link');
                var imageLink = linkElement(section, '.exir-poster', item.url, 'exir-section-image-link');
                if (imageLink && !section.querySelector('.exir-section-click-caption')) {
                    var caption = document.createElement('p');
                    caption.className = 'exir-section-click-caption';
                    caption.textContent = 'برای تماشای محتوای مربوط به ' + item.name + ' روی عکس کلیک نمایید .';
                    imageLink.insertAdjacentElement('afterend', caption);
                }
            });
            var lab = document.querySelector('body.page-id-51 .exir-wide.exir-lab');
            if (lab) {
                var labPhoto = lab.querySelector('.exir-feature-photo');
                var labUrl = 'https://exir.kargozarr.ir/?page_id=172';
                if (labPhoto) {
                    linkElement(lab, '.exir-feature-photo', labUrl, 'exir-section-image-link');
                    if (!lab.querySelector('.exir-section-click-caption')) {
                        var labCaption = document.createElement('p');
                        labCaption.className = 'exir-section-click-caption';
                        labCaption.textContent = 'برای تماشای محتوای مربوط به آزمایشگاه روی عکس کلیک نمایید .';
                        var labLink = lab.querySelector('.exir-feature-photo');
                        (labLink && labLink.parentElement && labLink.parentElement.tagName === 'A' ? labLink.parentElement : labPhoto).insertAdjacentElement('afterend', labCaption);
                    }
                }
            }
            var blog = document.querySelector('body.page-id-51 .exir-wide.exir-contact#contact');
            if (blog) {
                var blogUrl = 'https://exir.kargozarr.ir/?page_id=56';
                var blogPhoto = blog.querySelector('.exir-contact-photo');
                if (blogPhoto) {
                    linkElement(blog, '.exir-contact-photo', blogUrl, 'exir-section-image-link');
                    if (!blog.querySelector('.exir-section-click-caption')) {
                        var blogCaption = document.createElement('p');
                        blogCaption.className = 'exir-section-click-caption';
                        blogCaption.textContent = 'برای تماشای محتوای مربوط به وبلاگ روی عکس کلیک نمایید .';
                        var blogLink = blog.querySelector('.exir-contact-photo');
                        (blogLink && blogLink.parentElement && blogLink.parentElement.tagName === 'A' ? blogLink.parentElement : blogPhoto).insertAdjacentElement('afterend', blogCaption);
                    }
                }
                var blogHeading = blog.querySelector('.exir-office-heading-bar');
                if (blogHeading && !(blogHeading.parentElement && blogHeading.parentElement.tagName === 'A')) {
                    var blogHeadingLink = document.createElement('a');
                    blogHeadingLink.href = blogUrl;
                    blogHeadingLink.className = 'exir-section-heading-link';
                    blogHeadingLink.setAttribute('aria-label', 'مشاهده صفحه وبلاگ');
                    blogHeading.parentNode.insertBefore(blogHeadingLink, blogHeading);
                    blogHeadingLink.appendChild(blogHeading);
                }
            }
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', applySectionLinks);
        } else {
            applySectionLinks();
        }
    }());
    </script>
    <script id="exir-company-contact-actions">
    (function () {
        function buildContactCard() {
            var section = document.querySelector('body.page-id-51 .exir-wide.exir-contact#contact');
            if (!section) return;
            var grid = section.querySelector('.exir-contact-grid');
            if (!grid || grid.querySelector('.exir-contact-actions-card')) return;

            var oldContent = grid.querySelector(':scope > div');
            if (oldContent) oldContent.remove();

            var card = document.createElement('div');
            card.className = 'exir-contact-actions-card';
            card.setAttribute('aria-label', 'راه‌های ارتباط با شرکت');
            var title = document.createElement('h2');
            title.className = 'exir-contact-card-title';
            title.textContent = 'راه‌های ارتباطی';
            card.appendChild(title);

            function makeAction(label, href, extraClass) {
                var el = href ? document.createElement('a') : document.createElement('span');
                el.className = 'exir-contact-action' + (extraClass ? ' ' + extraClass : '');
                el.textContent = label;
                if (href) {
                    el.href = href;
                    if (href.indexOf('https://www.google.com/maps/') === 0) {
                        el.target = '_blank';
                        el.rel = 'noopener';
                    }
                } else {
                    el.classList.add('exir-contact-action-static');
                }
                return el;
            }

            var phones = document.createElement('div');
            phones.className = 'exir-contact-action-row';
            phones.appendChild(makeAction('۰۹۹۲۱۵۳۱۶۳۱', 'tel:09921531631'));
            phones.appendChild(makeAction('۰۹۳۸۸۶۹۳۶۶۹', 'tel:09388693669'));

            var address = 'آدرس کارخانه: استان تهران شهرستان شهریار بلوار شهیدان مداحی بلوار آیت الله خامنه ای ابتدای بلوار پلاک ۳';
            var map = makeAction(address, null, 'exir-contact-action-address');

            var lower = document.createElement('div');
            lower.className = 'exir-contact-action-row';
            lower.appendChild(makeAction('info@exir.kargozarr.ir', 'mailto:info@exir.kargozarr.ir'));
            lower.appendChild(makeAction('تماس تصویری', null));

            card.appendChild(phones);
            card.appendChild(map);
            card.appendChild(lower);

            var photo = grid.querySelector('.exir-contact-photo');
            if (photo) {
                grid.insertBefore(card, photo.parentElement && photo.parentElement.tagName === 'A' ? photo.parentElement : photo);
            } else {
                grid.appendChild(card);
            }
            if (photo) {
                var officeHeading = grid.querySelector('.exir-office-heading-bar');
                if (!officeHeading) {
                    officeHeading = document.createElement('div');
                    officeHeading.className = 'exir-office-heading-bar';
                    officeHeading.setAttribute('aria-label', 'وبلاگ - Blog');
                    var fa = document.createElement('span');
                    fa.textContent = 'وبلاگ';
                    var en = document.createElement('span');
                    en.className = 'exir-office-heading-en';
                    en.textContent = 'BLOG';
                    officeHeading.appendChild(fa);
                    officeHeading.appendChild(en);
                }
                var photoNode = photo.parentElement && photo.parentElement.tagName === 'A' ? photo.parentElement : photo;
                var headingParent = officeHeading.parentElement;
                if (headingParent && headingParent.tagName === 'A') {
                    headingParent.href = 'https://exir.kargozarr.ir/?page_id=56';
                    headingParent.classList.add('exir-section-heading-link');
                    if (headingParent.parentElement !== grid || headingParent.nextElementSibling !== photoNode) {
                        grid.insertBefore(headingParent, photoNode);
                    }
                } else {
                    var officeHeadingLink = document.createElement('a');
                    officeHeadingLink.href = 'https://exir.kargozarr.ir/?page_id=56';
                    officeHeadingLink.className = 'exir-section-heading-link';
                    officeHeadingLink.setAttribute('aria-label', 'مشاهده صفحه وبلاگ');
                    officeHeadingLink.appendChild(officeHeading);
                    grid.insertBefore(officeHeadingLink, photoNode);
                }
            }
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', buildContactCard);
        } else {
            buildContactCard();
        }
    }());
    </script>
    <script id="exir-restore-original-blog-cta">
    (function () {
        function restoreBlogCallout() {
            var contact = document.querySelector('body.page-id-51 .exir-wide.exir-contact#contact');
            if (contact) {
                var heading = contact.querySelector('.exir-office-heading-bar');
                if (heading) {
                    var headingNode = heading.parentElement && heading.parentElement.tagName === 'A' ? heading.parentElement : heading;
                    headingNode.remove();
                }
                var photo = contact.querySelector('.exir-contact-photo');
                if (photo) {
                    var photoNode = photo.parentElement && photo.parentElement.tagName === 'A' ? photo.parentElement : photo;
                    photoNode.remove();
                }
                contact.querySelectorAll('.exir-section-click-caption').forEach(function (caption) {
                    caption.remove();
                });
            }
            var callout = document.querySelector('body.page-id-51 .exir-wide.exir-blog-cta');
            if (callout) callout.style.setProperty('display', 'block', 'important');
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', restoreBlogCallout);
        } else {
            restoreBlogCallout();
        }
    }());
    </script>


    <script id="exir-factory-gallery-lightbox">
    (function () {
        function initFactoryGalleryLightbox() {
            var gallery = document.querySelector('body.page-id-51 .exir-wide.exir-gallery .exir-gallery-grid');
            if (!gallery || document.querySelector('.exir-gallery-lightbox')) return;
            var overlay = document.createElement('div');
            overlay.className = 'exir-gallery-lightbox';
            overlay.setAttribute('role', 'dialog');
            overlay.setAttribute('aria-modal', 'true');
            overlay.setAttribute('aria-label', 'نمایش بزرگ تصویر کارخانه');
            var close = document.createElement('button');
            close.className = 'exir-gallery-lightbox-close';
            close.type = 'button';
            close.setAttribute('aria-label', 'بستن تصویر');
            close.textContent = '×';
            var large = document.createElement('img');
            large.alt = '';
            overlay.appendChild(close);
            overlay.appendChild(large);
            document.body.appendChild(overlay);
            var previousFocus = null;
            function closeLightbox() {
                overlay.classList.remove('is-open');
                large.removeAttribute('src');
                document.body.style.removeProperty('overflow');
                if (previousFocus && previousFocus.focus) previousFocus.focus();
            }
            function openLightbox(img) {
                var source = img.currentSrc || img.src;
                if (!source) return;
                previousFocus = img;
                large.src = source;
                large.alt = img.alt || 'تصویر بزرگ کارخانه';
                overlay.classList.add('is-open');
                document.body.style.overflow = 'hidden';
                close.focus();
            }
            gallery.addEventListener('click', function (event) {
                var img = event.target.closest('figure img');
                if (!img) return;
                event.preventDefault();
                openLightbox(img);
            });
            gallery.querySelectorAll('figure img').forEach(function (img) {
                img.setAttribute('tabindex', '0');
                img.setAttribute('role', 'button');
                img.setAttribute('aria-label', (img.alt || 'تصویر کارخانه') + '؛ برای مشاهده بزرگ کلیک کنید');
                img.addEventListener('keydown', function (event) {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        openLightbox(img);
                    }
                });
            });
            close.addEventListener('click', closeLightbox);
            overlay.addEventListener('click', function (event) {
                if (event.target === overlay || event.target === large) closeLightbox();
            });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && overlay.classList.contains('is-open')) closeLightbox();
            });
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initFactoryGalleryLightbox);
        } else {
            initFactoryGalleryLightbox();
        }
    }());
    </script>
    <script id="exir-footer-www-domain">
    (function () {
        function addWwwToFooterDomain() {
            var domain = document.querySelector('body.page-id-51 .exir-wide.exir-footer .exir-domain');
            if (!domain) return;
            var value = (domain.textContent || '').trim();
            value = value.replace('https://', '').replace('http://', '');
            if (value.slice(0, 4).toLowerCase() !== 'www.') {
                domain.textContent = 'www.' + value;
            } else {
                domain.textContent = value;
            }
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', addWwwToFooterDomain);
        } else {
            addWwwToFooterDomain();
        }
    }());
    </script>

    <script id="exir-bottom-page-menu">
    (function () {
        function addBottomPageMenu() {
            var footer = document.querySelector('body.page-id-51 .exir-wide.exir-footer');
            if (!footer || document.querySelector('body.page-id-51 .exir-bottom-page-menu')) return;
            var nav = document.createElement('nav');
            nav.className = 'exir-bottom-page-menu';
            nav.setAttribute('aria-label', 'منوی صفحات سایت');
            var pages = [
                { label: 'صفحه اصلی', url: 'https://exir.kargozarr.ir/' },
                { label: 'آلبینو', url: 'https://exir.kargozarr.ir/?page_id=118' },
                { label: 'پریما', url: 'https://exir.kargozarr.ir/?page_id=117' },
                { label: 'پروواش', url: 'https://exir.kargozarr.ir/?page_id=116' },
                { label: 'آزمایشگاه', url: 'https://exir.kargozarr.ir/#laboratory' },
                { label: 'وبلاگ', url: 'https://exir.kargozarr.ir/?page_id=56' }
            ];
            pages.forEach(function (page) {
                var link = document.createElement('a');
                link.href = page.url;
                link.textContent = page.label;
                nav.appendChild(link);
            });
            footer.parentNode.insertBefore(nav, footer);
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', addBottomPageMenu);
        } else {
            addBottomPageMenu();
        }
    }());
    </script>
    <script id="exir-move-contact-card-above-footer">
    (function () {
        function moveContactCard() {
            var card = document.querySelector('body.page-id-51 .exir-contact-actions-card');
            var nav = document.querySelector('body.page-id-51 .exir-bottom-page-menu');
            if (!card || !nav || card.dataset.exirMoved === '1') return;
            card.dataset.exirMoved = '1';
            nav.parentNode.insertBefore(card, nav);
            var section = card.closest('.exir-wide.exir-contact');
            if (section) section.style.setProperty('display', 'none', 'important');
        }
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', moveContactCard);
        else moveContactCard();
    }());
    </script>
    <?php
}, 99);

/* Brand-specific introduction cards for Albino, Prima and ProWash. */
add_action('wp_head', function () {
    if (!is_page(array(116, 117, 118))) {
        return;
    }
    ?>
    <style id="exir-brand-introduction-cards">
        body.page-id-116 article#post-116 .exir-brand-intro-card,
        body.page-id-117 article#post-117 .exir-brand-intro-card,
        body.page-id-118 article#post-118 .exir-brand-intro-card {
            box-sizing: border-box;
            position: relative;
            width: 100%;
            margin: 30px auto 42px;
            padding: 25px 28px 26px;
            direction: rtl;
            text-align: right;
            color: #29252c;
            background: #f0f1f3;
            border: 1px solid #dedfe3;
            border-right: 5px solid #29163c;
            border-radius: 18px;
            box-shadow: 0 10px 28px rgba(41, 22, 60, .08);
            font-family: Tahoma, Vazirmatn, sans-serif;
        }
        body.page-id-116 article#post-116 .exir-brand-intro-card h2,
        body.page-id-117 article#post-117 .exir-brand-intro-card h2,
        body.page-id-118 article#post-118 .exir-brand-intro-card h2 {
            margin: 0 0 15px !important;
            padding: 0 0 13px;
            color: #29163c !important;
            border-bottom: 1px solid rgba(41, 22, 60, .16);
            font-size: 22px;
            font-weight: 800;
            line-height: 1.7;
        }
        body.page-id-116 article#post-116 .exir-brand-intro-card p,
        body.page-id-117 article#post-117 .exir-brand-intro-card p,
        body.page-id-118 article#post-118 .exir-brand-intro-card p {
            margin: 0 0 12px !important;
            color: #39343e !important;
            font-size: 13.5px;
            font-weight: 400;
            line-height: 2.05;
        }
        body.page-id-116 article#post-116 .exir-brand-intro-card p:last-child,
        body.page-id-117 article#post-117 .exir-brand-intro-card p:last-child,
        body.page-id-118 article#post-118 .exir-brand-intro-card p:last-child {
            margin-bottom: 0 !important;
        }
        @media (max-width: 600px) {
            body.page-id-116 article#post-116 .exir-brand-intro-card,
            body.page-id-117 article#post-117 .exir-brand-intro-card,
            body.page-id-118 article#post-118 .exir-brand-intro-card {
                margin: 22px auto 32px;
                padding: 19px 17px 20px;
                border-radius: 14px;
                border-right-width: 4px;
            }
            body.page-id-116 article#post-116 .exir-brand-intro-card h2,
            body.page-id-117 article#post-117 .exir-brand-intro-card h2,
            body.page-id-118 article#post-118 .exir-brand-intro-card h2 {
                margin-bottom: 12px !important;
                padding-bottom: 10px;
                font-size: 19px;
            }
            body.page-id-116 article#post-116 .exir-brand-intro-card p,
            body.page-id-117 article#post-117 .exir-brand-intro-card p,
            body.page-id-118 article#post-118 .exir-brand-intro-card p {
                font-size: 12.5px;
                line-height: 2;
            }
        }
    </style>
    <?php
}, 100);

add_action('wp_footer', function () {
    if (!is_page(array(116, 117, 118))) {
        return;
    }
    ?>
    <script id="exir-brand-introduction-card-content">
    (function () {
        var brands = {
            116: {
                name: 'پروواش',
                paragraphs: [
                    'پروواش یکی از برندهای اقتصادی و کاربردی شرکت یگانه اکسیر کهن در حوزه محصولات شوینده و بهداشتی است؛ برندی که با شناخت نیازهای روزمره خانه، محل کار و فضاهای عمومی شکل گرفته و می‌کوشد نظافت و شست‌وشو را به تجربه‌ای ساده، قابل‌اعتماد و مقرون‌به‌صرفه تبدیل کند. در نگاه پروواش، پاکیزگی مطلوب باید در کنار دسترس‌پذیری و ارزش خرید قرار بگیرد تا مصرف‌کننده بتواند با اطمینان، محصولات موردنیاز خود را برای استفاده مداوم انتخاب کند.',
                    'رویکرد این برند بر ایجاد تعادل میان کارایی، کیفیت متناسب با مصرف روزانه و قیمت اقتصادی استوار است. پروواش برای خانواده‌ها و مصرف‌کنندگانی در نظر گرفته شده که ضمن اهمیت‌دادن به نتیجه مطلوب شست‌وشو و پاکیزگی، به هزینه‌های جاری و مدیریت هوشمندانه خرید نیز توجه دارند. به همین دلیل، کاربرد آسان، تناسب محصول با نیاز مصرف‌کننده و فراهم‌کردن انتخابی اقتصادی، از محورهای اصلی هویت این برند به شمار می‌آیند.',
                    'توسعه محصولات پروواش با توجه به موقعیت‌های متنوع مصرف و نیازهای واقعی مشتریان دنبال می‌شود؛ از نظافت روزمره محیط زندگی تا رسیدگی به فضاهای کاری. این نگاه کاربردمحور کمک می‌کند محصولات، بخشی مفید از برنامه همیشگی نظافت باشند و مصرف‌کننده برای نیازهای متداول خود انتخابی روشن و در دسترس داشته باشد.',
                    'پروواش در کنار دیگر برندهای شرکت یگانه اکسیر کهن، بخشی از خانواده محصولات این مجموعه را تشکیل می‌دهد. هدف آن ارائه راهکارهایی اقتصادی و قابل اتکا برای مصرف روزانه است؛ راهکارهایی که میان کیفیت مورد انتظار، سهولت استفاده و هزینه مناسب تعادل برقرار می‌کنند و همراه نیازهای روزمره مصرف‌کنندگان باقی می‌مانند.'
                ]
            },
            117: {
                name: 'پریما',
                paragraphs: [
                    'پریما از برندهای شناخته‌شده و پرفروش سبد محصولات شرکت یگانه اکسیر کهن است؛ برندی که با حضور مستمر در بازار محصولات شوینده و بهداشتی و همراهی با سلیقه مصرف‌کنندگان، جایگاه قابل‌توجهی در میان محصولات این مجموعه پیدا کرده است. آشنایی مشتریان با این نام و تنوع گروه‌های محصول، پریما را به یکی از انتخاب‌های آشنای خانواده‌ها برای تأمین بخشی از نیازهای روزمره تبدیل کرده است.',
                    'تمرکز پریما بر پاسخ‌گویی به نیازهای همیشگی و تکرارشونده خانواده‌هاست؛ نیازهایی که در زندگی روزانه بارها مطرح می‌شوند و به محصولاتی کاربردی و قابل اتکا احتیاج دارند. ازاین‌رو، کاربردپذیری، تنوع انتخاب، سهولت استفاده و کیفیت متناسب با انتظار مصرف‌کننده، در مسیر توسعه و عرضه محصولات این برند مورد توجه قرار می‌گیرند.',
                    'پریما تلاش می‌کند با درنظرگرفتن موقعیت‌های مختلف مصرف و سلیقه‌های گوناگون، انتخاب‌های متنوعی را در اختیار مشتریان قرار دهد. استمرار در عرضه و توجه به تجربه مصرف‌کننده، از عواملی هستند که به حفظ ارتباط این برند با بازار کمک می‌کنند؛ ارتباطی که بر شناخت نیازهای واقعی و پاسخ‌گویی به آن‌ها در زندگی روزمره تکیه دارد.',
                    'این برند در کنار آلبینو و پروواش، بخش مهمی از خانواده محصولات یگانه اکسیر کهن را تشکیل می‌دهد. مسیر توسعه پریما با هدف حفظ رضایت مشتریان، تقویت تنوع محصولات و همراهی با تغییر نیازهای بازار دنبال می‌شود تا همچنان گزینه‌ای آشنا و قابل اعتماد برای مصرف‌کنندگان محصولات شوینده و بهداشتی باشد.'
                ]
            },
            118: {
                name: 'آلبینو',
                paragraphs: [
                    'آلبینو برند ممتاز و لوکس شرکت یگانه اکسیر کهن در گروه محصولات شوینده و بهداشتی است؛ برندی با هویتی متمایز که برای مخاطبان علاقه‌مند به کیفیت بالاتر، تجربه مصرف دلپذیر و توجه به جزئیات طراحی شده است. در نگاه آلبینو، محصولات نظافتی تنها ابزاری برای پاکیزگی نیستند، بلکه بخشی از تجربه مراقبت از محیط زندگی و ایجاد حس رضایت و آرامش در فضای روزمره به شمار می‌آیند.',
                    'هویت این برند بر ارائه تجربه‌ای ممتاز در نظافت و بهداشت روزانه استوار است. تناسب کاربرد هر محصول با نیاز مصرف‌کننده، توجه به کیفیت و جزئیات تولید، و هماهنگی میان کارایی و تجربه استفاده، از موضوعاتی هستند که در مسیر توسعه آلبینو اهمیت دارند. هدف، ارائه محصولاتی است که در کنار انجام وظیفه اصلی خود، حس انتخابی سنجیده و متمایز را نیز منتقل کنند.',
                    'آلبینو مخاطبانی را در نظر دارد که هنگام انتخاب محصولات شوینده و بهداشتی، علاوه بر عملکرد و کارایی، به کیفیت کلی تجربه مصرف و هویت محصول نیز توجه می‌کنند. چنین نگاهی، این برند را در جایگاهی ممتاز در سبد محصولات شرکت قرار می‌دهد و مسیر طراحی و عرضه محصولات آن را با تأکید بر ظرافت، دقت و رضایت مصرف‌کننده هدایت می‌کند.',
                    'آلبینو نماینده رویکرد لوکس‌تر در خانواده برندهای یگانه اکسیر کهن است و در کنار پریما و پروواش، تنوع این مجموعه را کامل می‌کند. این برند با تکیه بر توان تولیدی شرکت و توجه به نیازهای رو‌به‌رشد بازار، مسیر توسعه خود را دنبال می‌کند تا برای مشتریانی که به‌دنبال تجربه‌ای متمایزتر هستند، انتخابی شایسته و قابل توجه باشد.'
                ]
            }
        };
        function createBrandCard() {
            var match = document.body && document.body.className.match(/page-id-(116|117|118)/);
            if (!match) return;
            var article = document.querySelector('article#post-' + match[1]);
            var data = brands[match[1]];
            if (!article || !data || article.querySelector('.exir-brand-intro-card')) return;
            var headings = Array.prototype.slice.call(article.querySelectorAll('h2'));
            var introHeading = headings.find(function (heading) {
                return (heading.textContent || '').replace(/\s+/g, ' ').trim() === 'معرفی برند ' + data.name;
            });
            if (!introHeading) return;
            var productHeading = headings.find(function (heading) {
                return heading.compareDocumentPosition(introHeading) & Node.DOCUMENT_POSITION_PRECEDING;
            });
            var card = document.createElement('section');
            card.className = 'exir-brand-intro-card';
            card.setAttribute('aria-label', 'معرفی برند ' + data.name);
            card.appendChild(introHeading);
            data.paragraphs.forEach(function (copy) {
                var paragraph = document.createElement('p');
                paragraph.textContent = copy;
                card.appendChild(paragraph);
            });
            introHeading.parentNode.insertBefore(card, introHeading);
            var node = card.nextElementSibling;
            while (node && node !== productHeading) {
                var next = node.nextElementSibling;
                node.remove();
                node = next;
            }
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', createBrandCard);
        } else {
            createBrandCard();
        }
    }());
    </script>
    <?php
}, 100);



/* Unified glass navigation for homepage, brand pages and the blog. */
add_action('wp_head', function () {
    if (!is_front_page() && !is_page(51) && !is_page(array(116, 117, 118, 172)) && !is_home()) {
        return;
    }
    ?>
    <style id="exir-global-glass-navigation-v1">
        body.page-id-116 header.header,
        body.page-id-117 header.header,
        body.page-id-172 header.header,
        body.page-id-118 header.header,
        body.blog header.header {
            display: none !important;
        }
        .exir-global-glass-nav {
            box-sizing: border-box !important;
            z-index: 99999 !important;
            width: 100% !important;
            min-height: 40px !important;
            height: 40px !important;
            padding: 0 16px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            gap: 12px !important;
            direction: rtl !important;
            background: rgba(255,255,255,.62) !important;
            -webkit-backdrop-filter: blur(11px) saturate(135%) !important;
            backdrop-filter: blur(11px) saturate(135%) !important;
            border-bottom: 1px solid rgba(255,255,255,.5) !important;
            box-shadow: 0 3px 16px rgba(25,18,35,.07) !important;
            color: #29163c !important;
            font-family: Tahoma, Vazirmatn, sans-serif !important;
            line-height: 1.4 !important;
        }
        body.page-id-116 .exir-global-glass-nav,
        body.page-id-117 .exir-global-glass-nav,
        body.page-id-172 .exir-global-glass-nav,
        body.page-id-118 .exir-global-glass-nav,
        body.blog .exir-global-glass-nav {
            position: fixed !important;
            top: 0 !important;
            right: 0 !important;
            left: 0 !important;
        }
        body.page-id-51 .exir-hero-glass-title.exir-global-glass-nav {
            height: 40px !important;
            min-height: 40px !important;
            padding: 0 16px !important;
            pointer-events: auto !important;
        }
        .exir-global-glass-nav-title {
            min-width: 0;
            overflow: hidden;
            color: #29163c !important;
            font-size: 13px;
            font-weight: 800;
            line-height: 1.4;
            text-align: right;
            text-overflow: ellipsis;
            white-space: nowrap;
            pointer-events: none;
        }
        .exir-global-menu-toggle {
            flex: 0 0 34px;
            width: 34px;
            height: 32px;
            padding: 6px 7px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            background: rgba(41,22,60,.08);
            border: 1px solid rgba(41,22,60,.16);
            border-radius: 9px;
            color: #29163c;
            cursor: pointer;
        }
        .exir-global-menu-toggle span {
            display: block;
            width: 17px;
            height: 2px;
            border-radius: 2px;
            background: #29163c;
        }
        .exir-global-menu-panel {
            position: absolute;
            top: calc(100% + 8px);
            left: 12px;
            z-index: 100000;
            box-sizing: border-box;
            width: min(245px, calc(100vw - 24px));
            padding: 8px;
            display: flex;
            flex-direction: column;
            gap: 2px;
            direction: rtl;
            background: rgba(255,255,255,.96);
            -webkit-backdrop-filter: blur(16px);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(41,22,60,.12);
            border-radius: 13px;
            box-shadow: 0 12px 32px rgba(25,18,35,.18);
        }
        .exir-global-menu-panel[hidden] { display: none !important; }
        .exir-global-menu-panel a {
            display: flex;
            align-items: center;
            min-height: 40px;
            padding: 7px 12px;
            color: #29163c !important;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 700;
            line-height: 1.6;
            text-decoration: none !important;
        }
        .exir-global-menu-panel a:hover,
        .exir-global-menu-panel a:focus {
            background: rgba(41,22,60,.09);
            outline: none;
        }
        body.page-id-116 #primary.page-header.header-small .container,
        body.page-id-117 #primary.page-header.header-small .container,
        body.page-id-172 #primary.page-header.header-small .container,
        body.page-id-118 #primary.page-header.header-small .container,
        body.blog #primary.page-header.header-small .container {
            padding-top: 84px !important;
            padding-bottom: 18px !important;
        }
        body.page-id-116 #primary.page-header.header-small,
        body.page-id-117 #primary.page-header.header-small,
        body.page-id-172 #primary.page-header.header-small,
        body.page-id-118 #primary.page-header.header-small,
        body.blog #primary.page-header.header-small {
            min-height: 0 !important;
            height: auto !important;
            padding-bottom: 0 !important;
        }
        article#post-116 figure.exir-brand-logo-frame,
        article#post-117 figure.exir-brand-logo-frame,
        article#post-118 figure.exir-brand-logo-frame {
            box-sizing: border-box !important;
            width: min(50%, 250px) !important;
            max-width: 250px !important;
            margin: 20px auto 30px !important;
            padding: 12px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            background: #f4f4f6 !important;
            border: 1px solid #e3e0e8 !important;
            border-radius: 16px !important;
            box-shadow: 0 7px 22px rgba(41,22,60,.08) !important;
        }
        article#post-116 figure.exir-brand-logo-frame img,
        article#post-117 figure.exir-brand-logo-frame img,
        article#post-118 figure.exir-brand-logo-frame img {
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            height: auto !important;
            max-height: 190px !important;
            margin: 0 auto !important;
            object-fit: contain !important;
        }
        @media (max-width: 600px) {
            .exir-global-glass-nav { padding: 0 11px !important; }
            .exir-global-glass-nav-title { font-size: 12px; }
            body.page-id-116 #primary.page-header.header-small .container,
            body.page-id-117 #primary.page-header.header-small .container,
            body.page-id-118 #primary.page-header.header-small .container,
            body.blog #primary.page-header.header-small .container {
                padding-top: 76px !important;
                padding-bottom: 14px !important;
            }
            article#post-116 figure.exir-brand-logo-frame,
            article#post-117 figure.exir-brand-logo-frame,
            article#post-118 figure.exir-brand-logo-frame {
                width: min(52%, 205px) !important;
                margin: 16px auto 24px !important;
                padding: 10px !important;
                border-radius: 13px !important;
            }
        }
    </style>
    <?php
}, 110);

add_action('wp_footer', function () {
    if (!is_front_page() && !is_page(51) && !is_page(array(116, 117, 118)) && !is_home()) {
        return;
    }
    ?>
    <script id="exir-global-glass-navigation-v1-script">
    (function () {
        function initExirGlobalNavigation() {
            var isHome = document.body.classList.contains('page-id-51') || document.body.classList.contains('home');
            var bar = isHome ? document.querySelector('.exir-hero-glass-title') : null;
            if (!bar) {
                bar = document.createElement('div');
                bar.className = 'exir-global-glass-nav';
                bar.setAttribute('role', 'navigation');
                bar.setAttribute('aria-label', 'ناوبری اصلی سایت');
                bar.style.position = 'fixed';
                bar.style.top = '0';
                bar.style.right = '0';
                bar.style.left = '0';
                document.body.insertBefore(bar, document.body.firstChild);
            } else {
                bar.classList.add('exir-global-glass-nav');
                bar.setAttribute('role', 'navigation');
                bar.setAttribute('aria-label', 'ناوبری اصلی سایت');
            }
            if (bar.querySelector('.exir-global-menu-toggle')) return;

            var title = document.createElement('span');
            title.className = 'exir-global-glass-nav-title';
            title.textContent = 'وبسایت رسمی شرکت یگانه اکسیر کهن';

            var toggle = document.createElement('button');
            toggle.type = 'button';
            toggle.className = 'exir-global-menu-toggle';
            toggle.setAttribute('aria-label', 'باز کردن منوی صفحات');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-controls', 'exir-global-menu-panel');
            for (var i = 0; i < 3; i++) toggle.appendChild(document.createElement('span'));

            var menu = document.createElement('nav');
            menu.className = 'exir-global-menu-panel';
            menu.id = 'exir-global-menu-panel';
            menu.setAttribute('aria-label', 'صفحات وب‌سایت');
            menu.hidden = true;

            var links = [
                ['صفحه اصلی', 'https://exir.kargozarr.ir/'],
                ['آلبینو', 'https://exir.kargozarr.ir/?page_id=118'],
                ['پریما', 'https://exir.kargozarr.ir/?page_id=117'],
                ['پروواش', 'https://exir.kargozarr.ir/?page_id=116'],
                ['آزمایشگاه', 'https://exir.kargozarr.ir/?page_id=172'],
                ['وبلاگ', 'https://exir.kargozarr.ir/?page_id=56']
            ];
            links.forEach(function (item) {
                var link = document.createElement('a');
                link.href = item[1];
                link.textContent = item[0];
                menu.appendChild(link);
            });

            toggle.addEventListener('click', function () {
                var open = toggle.getAttribute('aria-expanded') !== 'true';
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                toggle.setAttribute('aria-label', open ? 'بستن منوی صفحات' : 'باز کردن منوی صفحات');
                menu.hidden = !open;
            });
            document.addEventListener('click', function (event) {
                if (!bar.contains(event.target)) {
                    menu.hidden = true;
                    toggle.setAttribute('aria-expanded', 'false');
                    toggle.setAttribute('aria-label', 'باز کردن منوی صفحات');
                }
            });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    menu.hidden = true;
                    toggle.setAttribute('aria-expanded', 'false');
                    toggle.setAttribute('aria-label', 'باز کردن منوی صفحات');
                }
            });

            bar.textContent = '';
            bar.appendChild(title);
            bar.appendChild(toggle);
            bar.appendChild(menu);

            var laboratory = document.querySelector('.exir-wide.exir-lab');
            if (laboratory) laboratory.id = 'laboratory';

            [116, 117, 118].forEach(function (id) {
                var article = document.querySelector('#post-' + id);
                if (!article) return;
                article.querySelectorAll('img[alt*="لوگو"]').forEach(function (img) {
                    var figure = img.closest('figure');
                    if (figure) figure.classList.add('exir-brand-logo-frame');
                });
            });
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initExirGlobalNavigation);
        } else {
            initExirGlobalNavigation();
        }
    }());
    </script>
    <?php
}, 110);


/* Unified content layout for the three brand pages, laboratory section and blog archive. */
add_action('wp_head', function () {
    if (!is_front_page() && !is_page(51) && !is_page(array(116, 117, 118)) && !is_home()) {
        return;
    }
    ?>
    <style id="exir-five-page-content-layout-v1">
        body.page-id-116 article#post-116 .exir-brand-logo-pair,
        body.page-id-117 article#post-117 .exir-brand-logo-pair,
        body.page-id-118 article#post-118 .exir-brand-logo-pair {
            box-sizing: border-box;
            width: 100%;
            margin: 22px auto 34px;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            align-items: center;
            gap: 18px;
            direction: ltr;
        }
        .exir-brand-logo-pair .exir-brand-logo-cell {
            box-sizing: border-box;
            min-width: 0;
            min-height: 170px;
            padding: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f4f4f6;
            border: 1px solid #e3e0e8;
            border-radius: 16px;
            box-shadow: 0 7px 22px rgba(41,22,60,.07);
        }
        .exir-brand-logo-pair .exir-brand-logo-cell img {
            display: block;
            width: 100%;
            max-width: 100%;
            height: auto;
            max-height: 150px;
            object-fit: contain;
            margin: 0 auto;
        }
        .exir-brand-layout-intro {
            box-sizing: border-box;
            width: 100%;
            margin: 0 auto;
            padding: 0;
            direction: rtl;
            color: #29252c;
            text-align: justify;
            font-family: Tahoma, Vazirmatn, sans-serif;
        }
        .exir-brand-layout-intro p {
            margin: 0 0 14px !important;
            color: #29252c !important;
            font-size: 14px !important;
            line-height: 2.15 !important;
        }
        body.page-id-116 article#post-116 .page-content-wrap,
        body.page-id-117 article#post-117 .page-content-wrap,
        body.page-id-118 article#post-118 .page-content-wrap {
            box-sizing: border-box;
            float: none !important;
            width: 100% !important;
            max-width: 100% !important;
            margin-left: 0 !important;
            margin-right: 0 !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
        }
        .exir-brand-hero {
            box-sizing: border-box;
            width: 100%;
            margin: 22px auto 30px;
            padding: 0;
        }
        .exir-brand-hero img {
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            height: auto !important;
            max-height: none !important;
            object-fit: contain !important;
            margin: 0 auto !important;
            border-radius: 14px;
            cursor: zoom-in !important;
        }
        .exir-brand-layout-gallery {
            box-sizing: border-box;
            width: 100%;
            margin: 38px auto 30px;
            display: flex;
            flex-direction: column;
            gap: 24px;
        }
        .exir-brand-layout-gallery figure {
            box-sizing: border-box;
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            display: block !important;
        }
        .exir-brand-layout-gallery figure img {
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            height: auto !important;
            max-height: none !important;
            object-fit: contain !important;
            margin: 0 auto !important;
            border-radius: 14px;
            cursor: zoom-in !important;
        }
        .exir-brand-layout-gallery figcaption { display: none !important; }

        .exir-content-lightbox {
            position: fixed;
            inset: 0;
            z-index: 1000000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 58px 18px 24px;
            background: rgba(8,6,12,.95);
            -webkit-backdrop-filter: blur(6px);
            backdrop-filter: blur(6px);
        }
        .exir-content-lightbox.is-open { display: flex; }
        .exir-content-lightbox img {
            display: block;
            max-width: 96vw;
            max-height: calc(100vh - 94px);
            width: auto;
            height: auto;
            object-fit: contain;
            border-radius: 8px;
            box-shadow: 0 18px 60px rgba(0,0,0,.45);
        }
        .exir-content-lightbox-close {
            position: absolute;
            top: 12px;
            right: 16px;
            width: 44px;
            height: 44px;
            border: 1px solid rgba(255,255,255,.62);
            border-radius: 50%;
            background: rgba(255,255,255,.14);
            color: #fff;
            font: 32px/1 Arial, sans-serif;
            cursor: pointer;
        }

        body.page-id-51 .exir-lab-description {
            box-sizing: border-box;
            width: 100%;
            margin: 30px auto 0;
            padding: 24px 26px;
            direction: rtl;
            text-align: justify;
            background: #f4f4f6;
            border: 1px solid #e5e2e9;
            border-radius: 16px;
            color: #29252c;
            font-family: Tahoma, Vazirmatn, sans-serif;
        }
        body.page-id-51 .exir-lab-description p {
            margin: 0 0 14px !important;
            color: #29252c !important;
            font-size: 14px !important;
            line-height: 2.15 !important;
        }
        body.page-id-51 .exir-lab-description p:last-child { margin-bottom: 0 !important; }

        body.blog .exir-blog-office-hero {
            box-sizing: border-box;
            width: min(1120px, calc(100% - 38px));
            margin: 18px auto 36px;
        }
        body.blog .exir-blog-office-hero img {
            display: block;
            width: 100%;
            max-width: 100%;
            height: auto;
            object-fit: cover;
            border-radius: 16px;
        }
        @media (max-width: 600px) {
            body.page-id-116 article#post-116 .exir-brand-logo-pair,
            body.page-id-117 article#post-117 .exir-brand-logo-pair,
            body.page-id-118 article#post-118 .exir-brand-logo-pair {
                gap: 10px;
                margin: 16px auto 26px;
            }
            .exir-brand-logo-pair .exir-brand-logo-cell {
                min-height: 118px;
                padding: 8px;
                border-radius: 12px;
            }
            .exir-brand-logo-pair .exir-brand-logo-cell img { max-height: 105px; }
            .exir-brand-layout-intro p,
            body.page-id-51 .exir-lab-description p {
                font-size: 12.5px !important;
                line-height: 2.05 !important;
            }
            .exir-brand-hero { margin: 16px auto 24px; }\n            .exir-brand-hero img { border-radius: 10px; }\n            .exir-brand-layout-gallery { margin-top: 32px; gap: 18px; }
            .exir-brand-layout-gallery figure img { border-radius: 10px; }
            body.page-id-51 .exir-lab-description {
                margin-top: 22px;
                padding: 17px 14px;
                border-radius: 13px;
            }
            body.blog .exir-blog-office-hero {
                width: calc(100% - 24px);
                margin: 14px auto 26px;
            }
            body.blog .exir-blog-office-hero img { border-radius: 12px; }
            .exir-content-lightbox { padding: 58px 8px 18px; }
            .exir-content-lightbox img { max-width: 98vw; max-height: calc(100vh - 82px); }
        }
    </style>
    <?php
}, 120);

add_action('wp_footer', function () {
    if (!is_front_page() && !is_page(51) && !is_page(array(116, 117, 118)) && !is_home()) {
        return;
    }
    ?>
    <script id="exir-five-page-content-layout-v1-script">
    (function () {
        var companyLogo = 'https://exir.kargozarr.ir/wp-content/uploads/2026/12/Screenshot_%DB%B2%DB%B0%DB%B2%DB%B6%DB%B1%DB%B2%DB%B2%DB%B9-%DB%B1%DB%B3%DB%B0%DB%B7%DB%B5%DB%B9_Gallery-e1798538453555.jpg';
        var officePhoto = 'https://exir.kargozarr.ir/wp-content/uploads/2026/12/file_00000000e9b09210b65161b33be80812.png';
        var brands = {
            116: {
                paragraphs: [
                    'پروواش یکی از برندهای اقتصادی و کاربردی شرکت یگانه اکسیر کهن در حوزه محصولات شوینده و بهداشتی است؛ برندی که با شناخت نیازهای روزمره خانه، محل کار و فضاهای عمومی شکل گرفته و می‌کوشد نظافت و شست‌وشو را به تجربه‌ای ساده، قابل‌اعتماد و مقرون‌به‌صرفه تبدیل کند. در نگاه پروواش، پاکیزگی مطلوب باید در کنار دسترس‌پذیری و ارزش خرید قرار بگیرد تا مصرف‌کننده بتواند با اطمینان، محصولات موردنیاز خود را برای استفاده مداوم انتخاب کند.',
                    'رویکرد این برند بر ایجاد تعادل میان کارایی، کیفیت متناسب با مصرف روزانه و قیمت اقتصادی استوار است. پروواش برای خانواده‌ها و مصرف‌کنندگانی در نظر گرفته شده که ضمن اهمیت‌دادن به نتیجه مطلوب شست‌وشو و پاکیزگی، به هزینه‌های جاری و مدیریت هوشمندانه خرید نیز توجه دارند. به همین دلیل، کاربرد آسان، تناسب محصول با نیاز مصرف‌کننده و فراهم‌کردن انتخابی اقتصادی، از محورهای اصلی هویت این برند به شمار می‌آیند.',
                    'توسعه محصولات پروواش با توجه به موقعیت‌های متنوع مصرف و نیازهای واقعی مشتریان دنبال می‌شود؛ از نظافت روزمره محیط زندگی تا رسیدگی به فضاهای کاری. این نگاه کاربردمحور کمک می‌کند محصولات، بخشی مفید از برنامه همیشگی نظافت باشند و مصرف‌کننده برای نیازهای متداول خود انتخابی روشن و در دسترس داشته باشد.',
                    'پروواش در کنار دیگر برندهای شرکت یگانه اکسیر کهن، بخشی از خانواده محصولات این مجموعه را تشکیل می‌دهد. هدف آن ارائه راهکارهایی اقتصادی و قابل اتکا برای مصرف روزانه است؛ راهکارهایی که میان کیفیت مورد انتظار، سهولت استفاده و هزینه مناسب تعادل برقرار می‌کنند و همراه نیازهای روزمره مصرف‌کنندگان باقی می‌مانند.'
                ]
            },
            117: {
                paragraphs: [
                    'پریما از برندهای شناخته‌شده و پرفروش سبد محصولات شرکت یگانه اکسیر کهن است؛ برندی که با حضور مستمر در بازار محصولات شوینده و بهداشتی و همراهی با سلیقه مصرف‌کنندگان، جایگاه قابل‌توجهی در میان محصولات این مجموعه پیدا کرده است. آشنایی مشتریان با این نام و تنوع گروه‌های محصول، پریما را به یکی از انتخاب‌های آشنای خانواده‌ها برای تأمین بخشی از نیازهای روزمره تبدیل کرده است.',
                    'تمرکز پریما بر پاسخ‌گویی به نیازهای همیشگی و تکرارشونده خانواده‌هاست؛ نیازهایی که در زندگی روزانه بارها مطرح می‌شوند و به محصولاتی کاربردی و قابل اتکا احتیاج دارند. ازاین‌رو، کاربردپذیری، تنوع انتخاب، سهولت استفاده و کیفیت متناسب با انتظار مصرف‌کننده، در مسیر توسعه و عرضه محصولات این برند مورد توجه قرار می‌گیرند.',
                    'پریما تلاش می‌کند با درنظرگرفتن موقعیت‌های مختلف مصرف و سلیقه‌های گوناگون، انتخاب‌های متنوعی را در اختیار مشتریان قرار دهد. استمرار در عرضه و توجه به تجربه مصرف‌کننده، از عواملی هستند که به حفظ ارتباط این برند با بازار کمک می‌کنند؛ ارتباطی که بر شناخت نیازهای واقعی و پاسخ‌گویی به آن‌ها در زندگی روزمره تکیه دارد.',
                    'این برند در کنار آلبینو و پروواش، بخش مهمی از خانواده محصولات یگانه اکسیر کهن را تشکیل می‌دهد. مسیر توسعه پریما با هدف حفظ رضایت مشتریان، تقویت تنوع محصولات و همراهی با تغییر نیازهای بازار دنبال می‌شود تا همچنان گزینه‌ای آشنا و قابل اعتماد برای مصرف‌کنندگان محصولات شوینده و بهداشتی باشد.'
                ]
            },
            118: {
                paragraphs: [
                    'آلبینو برند ممتاز و لوکس شرکت یگانه اکسیر کهن در گروه محصولات شوینده و بهداشتی است؛ برندی با هویتی متمایز که برای مخاطبان علاقه‌مند به کیفیت بالاتر، تجربه مصرف دلپذیر و توجه به جزئیات طراحی شده است. در نگاه آلبینو، محصولات نظافتی تنها ابزاری برای پاکیزگی نیستند، بلکه بخشی از تجربه مراقبت از محیط زندگی و ایجاد حس رضایت و آرامش در فضای روزمره به شمار می‌آیند.',
                    'هویت این برند بر ارائه تجربه‌ای ممتاز در نظافت و بهداشت روزانه استوار است. تناسب کاربرد هر محصول با نیاز مصرف‌کننده، توجه به کیفیت و جزئیات تولید، و هماهنگی میان کارایی و تجربه استفاده، از موضوعاتی هستند که در مسیر توسعه آلبینو اهمیت دارند. هدف، ارائه محصولاتی است که در کنار انجام وظیفه اصلی خود، حس انتخابی سنجیده و متمایز را نیز منتقل کنند.',
                    'آلبینو مخاطبانی را در نظر دارد که هنگام انتخاب محصولات شوینده و بهداشتی، علاوه بر عملکرد و کارایی، به کیفیت کلی تجربه مصرف و هویت محصول نیز توجه می‌کنند. چنین نگاهی، این برند را در جایگاهی ممتاز در سبد محصولات شرکت قرار می‌دهد و مسیر طراحی و عرضه محصولات آن را با تأکید بر ظرافت، دقت و رضایت مصرف‌کننده هدایت می‌کند.',
                    'آلبینو نماینده رویکرد لوکس‌تر در خانواده برندهای یگانه اکسیر کهن است و در کنار پریما و پروواش، تنوع این مجموعه را کامل می‌کند. این برند با تکیه بر توان تولیدی شرکت و توجه به نیازهای رو‌به‌رشد بازار، مسیر توسعه خود را دنبال می‌کند تا برای مشتریانی که به‌دنبال تجربه‌ای متمایزتر هستند، انتخابی شایسته و قابل توجه باشد.'
                ]
            }
        };

        function makeBrandLayout() {
            var match = document.body.className.match(/page-id-(116|117|118)/);
            if (!match) return;
            var article = document.querySelector('#post-' + match[1]);
            var data = brands[match[1]];
            if (!article || !data || article.querySelector('.exir-brand-hero')) return;

            var figures = Array.prototype.slice.call(article.querySelectorAll('figure'));
            if (figures.length < 3) return;

            /* Retain the original logo figure, promote the first product image to the hero. */
            figures[0].remove();
            var brandLogoFigure = figures[1];
            if (!brandLogoFigure || !brandLogoFigure.querySelector('img')) return;
            var brandLogo = brandLogoFigure.querySelector('img');
            var remainingFigures = Array.prototype.slice.call(article.querySelectorAll('figure'))
                .filter(function (figure) { return figure !== brandLogoFigure && figure.querySelector('img'); });
            if (!remainingFigures.length) return;

            var brandName = ({116:'پروواش',117:'پریما',118:'آلبینو'})[match[1]];
            var heroFigure = remainingFigures.shift();
            var heroSource = heroFigure.querySelector('img');
            var hero = document.createElement('div');
            hero.className = 'exir-brand-hero';
            hero.setAttribute('aria-label', 'تصویر معرفی برند ' + brandName);
            var heroImage = heroSource.cloneNode(true);
            heroImage.alt = 'تصویر محصولات برند ' + brandName;
            heroImage.loading = 'eager';
            heroImage.setAttribute('tabindex', '0');
            heroImage.setAttribute('role', 'button');
            heroImage.setAttribute('aria-label', 'برای مشاهده بزرگ تصویر کلیک کنید');
            hero.appendChild(heroImage);

            var pair = document.createElement('div');
            pair.className = 'exir-brand-logo-pair';
            pair.setAttribute('aria-label', 'نشان شرکت و برند');

            function logoCell(src, alt) {
                var cell = document.createElement('div');
                cell.className = 'exir-brand-logo-cell';
                var img = document.createElement('img');
                img.src = src;
                img.alt = alt;
                img.loading = 'eager';
                cell.appendChild(img);
                return cell;
            }
            pair.appendChild(logoCell(companyLogo, 'لوگوی شرکت یگانه اکسیر کهن'));
            pair.appendChild(logoCell(brandLogo.currentSrc || brandLogo.src, brandLogo.alt || 'لوگوی برند ' + brandName));

            function makeIntro(paragraphs, label) {
                var intro = document.createElement('section');
                intro.className = 'exir-brand-layout-intro';
                intro.setAttribute('aria-label', label);
                paragraphs.forEach(function (copy) {
                    var p = document.createElement('p');
                    p.textContent = copy;
                    intro.appendChild(p);
                });
                return intro;
            }
            var introTop = makeIntro(data.paragraphs.slice(0, 2), 'معرفی برند');
            var introBottom = makeIntro(data.paragraphs.slice(2), 'ادامه معرفی برند');

            var gallery = document.createElement('div');
            gallery.className = 'exir-brand-layout-gallery';
            gallery.setAttribute('aria-label', 'تصاویر برند');
            remainingFigures.forEach(function (figure) { gallery.appendChild(figure); });

            var contentWrap = article.querySelector('.page-content-wrap') || article;
            contentWrap.querySelectorAll('h1,h2,h3,h4,h5,h6,p,figure').forEach(function (node) { node.remove(); });
            while (contentWrap.firstChild) contentWrap.removeChild(contentWrap.firstChild);
            contentWrap.appendChild(hero);
            contentWrap.appendChild(introTop);
            contentWrap.appendChild(pair);
            contentWrap.appendChild(introBottom);
            if (gallery.children.length) contentWrap.appendChild(gallery);
        }

        function makeLaboratoryLayout() {
            var lab = document.querySelector('body.page-id-51 .exir-wide.exir-lab');
            if (!lab) return;
            /* Keep the homepage title card and photo; link the photo to the dedicated laboratory page. */
            var photo = lab.querySelector('img.exir-feature-photo');
            if (!photo) return;
            var labUrl = 'https://exir.kargozarr.ir/?page_id=172';
            var imageLink = photo.closest('a.exir-section-image-link');
            if (!imageLink) {
                imageLink = document.createElement('a');
                imageLink.href = labUrl;
                imageLink.className = 'exir-section-image-link';
                imageLink.setAttribute('aria-label', 'مشاهده صفحه آزمایشگاه');
                photo.parentNode.insertBefore(imageLink, photo);
                imageLink.appendChild(photo);
            } else {
                imageLink.href = labUrl;
            }
            var caption = lab.querySelector('.exir-section-click-caption');
            if (!caption) {
                caption = document.createElement('p');
                caption.className = 'exir-section-click-caption';
                imageLink.insertAdjacentElement('afterend', caption);
            }
            caption.textContent = 'برای تماشای محتوای مربوط به آزمایشگاه روی عکس کلیک نمایید .';
            var description = lab.querySelector('.exir-lab-description');
            if (description) description.remove();
        }

        function makeBlogOfficePhoto() {
            if (!document.body.classList.contains('blog') || document.querySelector('.exir-blog-office-hero')) return;
            var posts = document.querySelector('.blog-posts-wrap');
            if (!posts) return;
            var hero = document.createElement('div');
            hero.className = 'exir-blog-office-hero';
            var img = document.createElement('img');
            img.src = officePhoto;
            img.alt = 'دفتر کارخانه شرکت یگانه اکسیر کهن';
            img.loading = 'eager';
            hero.appendChild(img);
            posts.parentNode.insertBefore(hero, posts);
        }

        function initBrandLightbox() {
            if (!document.querySelector('.exir-brand-layout-gallery, .exir-brand-hero')) return;
            var overlay = document.createElement('div');
            overlay.className = 'exir-content-lightbox';
            overlay.setAttribute('role', 'dialog');
            overlay.setAttribute('aria-modal', 'true');
            overlay.setAttribute('aria-label', 'نمایش بزرگ تصویر');
            var close = document.createElement('button');
            close.type = 'button';
            close.className = 'exir-content-lightbox-close';
            close.setAttribute('aria-label', 'بستن تصویر');
            close.textContent = '×';
            var large = document.createElement('img');
            large.alt = '';
            overlay.appendChild(large);
            overlay.appendChild(close);
            document.body.appendChild(overlay);

            function hide() {
                overlay.classList.remove('is-open');
                large.removeAttribute('src');
                document.body.style.overflow = '';
            }
            function show(src, alt) {
                large.src = src;
                large.alt = alt || '';
                overlay.classList.add('is-open');
                document.body.style.overflow = 'hidden';
            }
            document.querySelectorAll('.exir-brand-hero img, .exir-brand-layout-gallery img').forEach(function (img) {
                img.setAttribute('tabindex', '0');
                img.setAttribute('role', 'button');
                img.setAttribute('aria-label', 'برای مشاهده بزرگ تصویر کلیک کنید');
                img.addEventListener('click', function () { show(img.currentSrc || img.src, img.alt); });
                img.addEventListener('keydown', function (event) {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        show(img.currentSrc || img.src, img.alt);
                    }
                });
            });
            close.addEventListener('click', hide);
            overlay.addEventListener('click', function (event) { if (event.target === overlay) hide(); });
            large.addEventListener('click', hide);
            document.addEventListener('keydown', function (event) { if (event.key === 'Escape') hide(); });
        }

        function init() {
            makeBrandLayout();
            makeLaboratoryLayout();
            makeBlogOfficePhoto();
            initBrandLightbox();
        }
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
        else init();
    }());
    </script>
    <?php
}, 120);


/* Exir editorial library v2.0.0 */
function exir_install_editorial_library_v2() {
    if (get_option('exir_editorial_library_v2_complete')) return;
    $names=array('formulation'=>'فرمولاسیون و مواد اولیه','quality'=>'تولید و کنترل کیفیت','guides'=>'راهنمای انتخاب و مصرف','safety'=>'ایمنی و نگهداری');
    $cats=array();
    foreach($names as $key=>$name){$term=term_exists($name,'category');if(!$term)$term=wp_insert_term($name,'category',array('slug'=>'exir-'.$key));if(!is_wp_error($term))$cats[$key]=(int)(is_array($term)?$term['term_id']:$term);}
    $items=array(
      array('id'=>52,'slug'=>'detergent-formulation-guide','cat'=>'formulation','title'=>'فرمولاسیون مواد شوینده؛ از انتخاب مواد اولیه تا عملکرد محصول','excerpt'=>'فرمولاسیون موفق، طراحی هماهنگ سورفکتانت‌ها، کمک‌فرمول‌ها، pH، پایداری و آزمون عملکرد برای کاربرد مشخص است.','intro'=>'فرمولاسیون مواد شوینده فرآیندی مهندسی است که در آن مواد اولیه بر اساس کاربرد نهایی انتخاب و تنظیم می‌شوند. هدف فقط ایجاد کف یا ظاهر مطلوب نیست؛ محصول باید آلودگی هدف را جدا کند، در شرایط مصرف عملکرد قابل‌قبولی داشته باشد، در طول زمان پایدار بماند و از نظر بسته‌بندی و روش مصرف مناسب باشد. به همین دلیل یک نسخه واحد برای همه شوینده‌ها وجود ندارد.','sections'=>array(
       array('گروه‌های اصلی مواد اولیه','مواد فعال سطحی یا سورفکتانت‌ها با کاهش کشش سطحی آب به خیس‌شوندگی، جداشدن چربی و معلق‌ماندن آلودگی کمک می‌کنند. سازنده‌ها و عوامل کنترل سختی آب اثر یون‌هایی مانند کلسیم و منیزیم را کاهش می‌دهند. حلال‌ها در برخی فرمول‌ها به حل یا جداشدن آلودگی چرب کمک می‌کنند. بسته به کاربرد ممکن است از آنزیم‌ها، عوامل ضدبازنشستگی چرک، کنترل‌کننده‌های کف، غلظت‌دهنده‌ها، پایدارکننده‌ها، نگهدارنده‌های مجاز، رایحه و رنگ نیز استفاده شود.','انتخاب هر گروه باید با سایر اجزا هماهنگ باشد. ماده‌ای که به‌تنهایی عملکرد مناسبی دارد، ممکن است در کنار جزء دیگر باعث کدورت، افت پایداری یا تغییر ویسکوزیته شود. بنابراین ارزیابی سازگاری اجزا بخش جدایی‌ناپذیر طراحی فرمول است.'),
       array('انتخاب مواد بر اساس کاربرد','مایع ظرفشویی دستی، شوینده لباس، پاک‌کننده سطوح و شوینده سرویس بهداشتی از نظر نوع آلودگی، سطح تماس، میزان کف مطلوب و شرایط آب تفاوت دارند. کف زیاد در یک محصول ممکن است تجربه مصرف را تغییر دهد، اما به‌تنهایی معیار قدرت پاک‌کنندگی نیست.','غلظت‌دهنده نیز باید با سامانه سورفکتانت و سایر اجزا سازگار باشد. افزایش غلظت ظاهری بدون توجه به پایداری می‌تواند نتیجه معکوس ایجاد کند. انتخاب مواد باید بر پایه عملکرد، ایمنی مصرف، سازگاری با سطح و هزینه کل انجام شود.'),
       array('آزمون و اصلاح فرمول','پس از ساخت نمونه آزمایشگاهی، ویژگی‌هایی مانند ظاهر، بو، pH، ویسکوزیته، یکنواختی، پایداری و عملکرد در آزمون متناسب با کاربرد بررسی می‌شوند. روش اندازه‌گیری و معیار پذیرش باید مشخص باشد و نتایج ثبت شوند تا تغییر مواد اولیه یا شرایط تولید قابل ردیابی بماند.','آزمون پایداری شامل نگهداری نمونه در شرایط تعریف‌شده و بررسی تغییرات در زمان است. یک مشاهده ظاهری یا اندازه‌گیری منفرد برای اثبات کیفیت کافی نیست؛ داده‌های تکرارپذیر مبنای اصلاح کنترل‌شده فرمول هستند.')
      )),
      array('id'=>53,'slug'=>'detergent-quality-control','cat'=>'quality','title'=>'کنترل کیفیت در تولید شوینده‌ها؛ از مواد اولیه تا محصول نهایی','excerpt'=>'کنترل کیفیت زنجیره‌ای از کنترل ورودی، پایش حین تولید، آزمون محصول نهایی، ثبت نتایج و رسیدگی به انحراف‌هاست.','intro'=>'در تولید شوینده، کیفیت مفهومی چندبعدی است. محصول باید با مشخصات تعریف‌شده خود مطابقت داشته باشد، در بسته‌بندی مناسب عرضه شود و در شرایط مصرف مورد انتظار عملکرد قابل‌قبولی نشان دهد. بنابراین کنترل کیفیت نباید به مشاهده رنگ یا غلظت محصول در پایان تولید محدود شود؛ برنامه مؤثر از دریافت مواد اولیه آغاز می‌شود و تا آزادسازی محصول نهایی ادامه دارد.','sections'=>array(
       array('کنترل مواد اولیه ورودی','برای هر ماده اولیه باید مشخصات فنی، شرایط نگهداری، شماره بچ و اطلاعات تأمین‌کننده ثبت شود. بررسی ظاهری و آزمون‌های مرتبط بر اساس ماهیت ماده و برنامه کنترل انجام می‌شود. مواد خارج از مشخصات باید تا زمان تعیین تکلیف از مواد قابل‌مصرف جدا بمانند.','ردیابی دقیق کمک می‌کند در صورت مشاهده انحراف، منشأ احتمالی آن سریع‌تر بررسی شود. تغییر تأمین‌کننده، گرید یا مشخصات ماده نیز باید ارزیابی و مستند شود؛ نام عمومی یکسان الزاماً به معنای عملکرد یکسان نیست.'),
       array('پایش حین ساخت و محصول نهایی','ترتیب افزودن مواد، زمان و شدت اختلاط، دما، کیفیت آب و زمان استراحت می‌توانند بر نتیجه اثر بگذارند. ثبت پارامترهای کلیدی هر بچ امکان مقایسه تولیدهای مختلف را فراهم می‌کند.','بسته به نوع محصول، آزمون‌هایی مانند pH، ویسکوزیته، ظاهر، بو، چگالی، پایداری، یکنواختی و عملکرد پاک‌کنندگی در مشخصات تعریف می‌شوند. روش آزمون، دمای نمونه، ابزار و معیار پذیرش باید از پیش مشخص باشند.'),
       array('پایداری و ردیابی','نمونه‌های نگهداری‌شده از هر بچ و بررسی دوره‌ای محصول در بسته‌بندی نهایی به شناسایی مشکلات کمک می‌کند. تغییر بو، جدایش فاز، تغییر غیرعادی ویسکوزیته، نشتی یا تغییر شکل ظرف باید بررسی شود.','شماره بچ باید امکان پیگیری سوابق تولید و مواد مصرفی را فراهم کند. رسیدگی به شکایت‌ها نیز باید به بررسی مستند و اقدام اصلاحی منتهی شود، نه صرفاً پاسخ مقطعی.')
      )),
      array('id'=>54,'slug'=>'choosing-cleaning-products','cat'=>'guides','title'=>'انتخاب شوینده مناسب؛ توجه به نوع آلودگی، سطح و شیوه مصرف','excerpt'=>'برای انتخاب شوینده، ابتدا نوع آلودگی و جنس سطح را بشناسید؛ سپس برچسب، روش مصرف، زمان تماس و محدودیت‌های محصول را بررسی کنید.','intro'=>'محصولات شوینده برای کاربردهای متفاوت طراحی می‌شوند. آلودگی چرب آشپزخانه، لکه پروتئینی روی پارچه، رسوب معدنی و گردوغبار رفتار یکسانی ندارند. جنس سطح نیز مهم است؛ ماده‌ای که برای یک سطح سخت مناسب است ممکن است به پارچه، سنگ طبیعی یا پوشش رنگ‌شده آسیب بزند. انتخاب محصول باید از شناخت مسئله شروع شود، نه صرفاً از رایحه یا میزان کف.','sections'=>array(
       array('نوع آلودگی و سطح را مشخص کنید','آلودگی چرب معمولاً به سامانه‌ای نیاز دارد که بتواند چربی را خیس کرده و در محلول پخش کند. ذرات خاک به خیس‌شوندگی و جداشدن مکانیکی نیاز دارند. برخی لکه‌های آلی ممکن است با شوینده‌های دارای آنزیم بهتر پاک شوند و رسوبات معدنی نیز راهکار متفاوتی می‌طلبند.','پیش از مصرف مشخص کنید محصول برای چه سطحی معرفی شده است. روی سطوح حساس، دستور سازنده سطح و شوینده را بررسی کنید و در صورت مجاز بودن، ابتدا در بخش کوچک و کم‌دید آزمایش کنید.'),
       array('برچسب را مبنا قرار دهید','کاربردهای مجاز، مقدار مصرف، نیاز به رقیق‌سازی، زمان تماس، روش آبکشی و هشدارهای ایمنی باید از روی برچسب بررسی شوند. استفاده بیشتر از مقدار توصیه‌شده الزاماً پاک‌کنندگی را افزایش نمی‌دهد و ممکن است آبکشی را دشوارتر کند.','شوینده دست، مایع ظرفشویی، شوینده لباس و پاک‌کننده سطوح جایگزین یکدیگر نیستند. محصولات را با هم مخلوط نکنید مگر آنکه سازنده صراحتاً چنین روشی را تأیید کرده باشد.'),
       array('انتخاب آگاهانه در میان برندها','شرکت یگانه اکسیر کهن برندهای <a href="/?page_id=116">پروواش</a>، <a href="/?page_id=117">پریما</a> و <a href="/?page_id=118">آلبینو</a> را معرفی می‌کند. برای شناخت بهتر هر برند و اطلاعات مرتبط، به صفحه اختصاصی همان برند مراجعه کنید.','انتخاب نهایی را بر اساس کاربرد درج‌شده روی بسته‌بندی انجام دهید. نام برند به‌تنهایی مشخص نمی‌کند یک محصول برای همه سطوح یا همه نوع آلودگی مناسب است.')
      )),
      array('id'=>55,'slug'=>'detergent-packaging-storage','cat'=>'safety','title'=>'بسته‌بندی و نگهداری محصولات شوینده؛ نکاتی برای مصرف‌کننده و فروشنده','excerpt'=>'ظرف مناسب، درپوش سالم، برچسب خوانا و شرایط نگهداری درست به حفظ کیفیت محصول و کاهش خطاهای مصرف کمک می‌کنند.','intro'=>'بسته‌بندی فقط وسیله حمل یا ظاهر بازاریابی نیست. ظرف باید با ویژگی‌های فیزیکی و شیمیایی محتویات سازگار باشد، در برابر شرایط معمول حمل‌ونقل مقاومت کند و امکان استفاده ایمن و کنترل‌شده را فراهم سازد. جنس ظرف، نوع درپوش، دهانه و حجم باید با گرانروی، حساسیت محصول و شیوه مصرف هماهنگ باشد.','sections'=>array(
       array('سازگاری ظرف و محتوا','تماس طولانی‌مدت فرمول با بسته‌بندی ممکن است در برخی شرایط بر ظاهر ظرف یا محصول اثر بگذارد. تغییر شکل، نشتی، تغییر رنگ، ترک‌خوردگی یا دشوارشدن خروج محصول باید در ارزیابی سازگاری بررسی شوند.','انتخاب ظرف صرفاً بر اساس قیمت یا زیبایی کافی نیست؛ آزمون سازگاری و نگهداری نمونه در شرایط تعریف‌شده اهمیت دارد. سلامت درپوش و آب‌بندی نیز بخشی از حفاظت محصول است.'),
       array('برچسب خوانا و کاربردی','نام محصول، کاربرد، روش و مقدار مصرف، هشدارها، شرایط نگهداری و اطلاعات تولیدکننده باید مطابق الزامات مربوط درج شوند. نوشته ناخوانا، برچسب جداشده یا اطلاعات ناقص می‌تواند باعث انتخاب اشتباه شود.','فروشنده باید از قرار دادن کالا در معرض نور و گرمای نامناسب یا آسیب مکانیکی جلوگیری کند. چیدمان انبار نیز باید به گونه‌ای باشد که ظرف‌ها واژگون یا فشرده نشوند.'),
       array('اصول نگهداری در خانه','محصول را در ظرف اصلی و با درپوش بسته نگهداری کنید و از انتقال شوینده به بطری آب یا ظروف خوراکی خودداری کنید. شوینده‌ها باید دور از دسترس کودکان و حیوانات خانگی باشند.','از نور مستقیم، گرمای شدید و یخ‌زدگی دوری کنید؛ دستور روی برچسب اولویت دارد. محصول بدون برچسب یا ظرف آسیب‌دیده را مصرف نکنید و محتویات ظرف‌ها را با هم ترکیب نکنید.')
      )),
      array('slug'=>'surfactant-types-and-functions','cat'=>'formulation','title'=>'سورفکتانت چیست؟ آشنایی با چهار خانواده اصلی مواد فعال سطحی','excerpt'=>'سورفکتانت‌ها با کاهش کشش سطحی و کمک به خیس‌شوندگی، امولسیون‌سازی و پراکنده‌ماندن آلودگی، نقش محوری در بسیاری از شوینده‌ها دارند.','intro'=>'سورفکتانت یا ماده فعال سطحی مولکولی با بخش آب‌دوست و آب‌گریز است. این ساختار به آن امکان می‌دهد در مرز آب و چربی یا آب و سطح قرار گیرد و کشش سطحی را تغییر دهد. نتیجه می‌تواند خیس‌شدن بهتر سطح، نفوذ محلول به آلودگی، جداشدن چربی و معلق‌ماندن ذرات در محلول باشد.','sections'=>array(
       array('چهار خانواده بر اساس بار الکتریکی','آنیونی‌ها در محلول بار منفی دارند و در بسیاری از شوینده‌های لباس و محصولات شست‌وشوی دستی کاربرد دارند. غیریونی‌ها به یون‌های باردار تفکیک نمی‌شوند و بسته به ساختار می‌توانند برای آلودگی چرب یا فرمول‌های کم‌کف مناسب باشند.','آمفوتری‌ها رفتار بار الکتریکی وابسته به ساختار و شرایط محیط، از جمله pH، دارند. کاتیونی‌ها بار مثبت دارند و در کاربردهایی مانند نرم‌کنندگی یا برخی سامانه‌های تخصصی دیده می‌شوند.'),
       array('نقش سورفکتانت در پاک‌کنندگی','سورفکتانت‌ها می‌توانند خیس‌شوندگی را بهبود دهند، چربی را امولسیون کنند و ذرات جداشده را در محلول پراکنده نگه دارند. نوع آلودگی، جنس سطح، سختی آب و دما بر انتخاب آن‌ها اثر می‌گذارد.','در بسیاری از فرمول‌ها بیش از یک سورفکتانت به کار می‌رود تا تعادلی میان پاک‌کنندگی، کف، آبکشی و پایداری ایجاد شود. این ترکیب باید از نظر سازگاری و عملکرد آزمایش شود.'),
       array('از دانش مواد تا محصول','مخلوط‌کردن چند ماده صرفاً به معنای بهترشدن نیست؛ ناسازگاری، کدورت، افت پایداری یا تغییر ویسکوزیته ممکن است رخ دهد. محصول شست‌وشوی دستی و شوینده ماشین ظرفشویی نیز الزاماً سامانه یکسانی ندارند.','برای آشنایی با برندهای <a href="/?page_id=116">پروواش</a>، <a href="/?page_id=117">پریما</a> و <a href="/?page_id=118">آلبینو</a> و بخش <a href="/#laboratory">آزمایشگاه</a>، صفحه‌های مجموعه را ببینید.')
      ),'source'=>'<p class="exir-article-source">منابع: <a href="https://www.ncbi.nlm.nih.gov/books/NBK561655/" target="_blank" rel="noopener">NCBI</a> و <a href="https://www.cleaninginstitute.org/understanding-products/about-cleaning-product-ingredients" target="_blank" rel="noopener">American Cleaning Institute</a>.</p>'),
      array('slug'=>'water-hardness-and-detergents','cat'=>'formulation','title'=>'سختی آب چیست و چه تأثیری بر عملکرد مواد شوینده دارد؟','excerpt'=>'یون‌های کلسیم و منیزیم موجود در آب سخت می‌توانند کارایی برخی سورفکتانت‌ها را کاهش دهند؛ سازنده‌ها برای مدیریت این اثر به کار می‌روند.','intro'=>'آب مصرفی ممکن است حاوی مقادیر متفاوتی از یون‌های معدنی باشد. حضور یون‌های کلسیم و منیزیم عامل اصلی سختی آب است. این یون‌ها در برخی سامانه‌های شوینده با اجزا برهم‌کنش می‌کنند و می‌توانند رسوب، لکه یا افت عملکرد ایجاد کنند.','sections'=>array(
       array('سختی آب چگونه اثر می‌گذارد؟','در آب سخت، برخی ترکیبات شوینده ممکن است با یون‌های کلسیم و منیزیم واکنش دهند یا کارایی خود را از دست بدهند. در نتیجه ممکن است شرایط شست‌وشو دشوارتر شود یا رسوب و لکه روی سطح باقی بماند.','میزان اثر به نوع سورفکتانت، ترکیب فرمول، غلظت، دما و نوع آلودگی وابسته است؛ بنابراین نمی‌توان یک حکم یکسان برای همه محصولات صادر کرد.'),
       array('سازنده‌ها و عوامل کی‌لیت‌کننده','سازنده‌ها یا Builderها به عملکرد سامانه شوینده کمک می‌کنند؛ یکی از نقش‌های مهم آن‌ها مدیریت یون‌های سختی آب است. برخی مواد این یون‌ها را در محلول نگه می‌دارند یا اثرشان را کاهش می‌دهند تا سورفکتانت فرصت بیشتری برای پاک‌کنندگی داشته باشد.','عوامل کی‌لیت‌کننده نیز می‌توانند یون‌های فلزی را درگیر کنند. انتخاب ماده مناسب باید با pH، سایر اجزای فرمول، کاربرد محصول و ملاحظات محیط‌زیستی هماهنگ باشد.'),
       array('آزمون در شرایط واقعی','مقدار و نوع سازنده باید بر اساس کیفیت آب، سطح مصرف، نوع آلودگی و سازگاری با سورفکتانت تعیین شود. مصرف بیش از نیاز ممکن است هزینه را افزایش دهد یا بر ویژگی‌های دیگر فرمول اثر بگذارد.','فرمولاتور باید عملکرد را در آب با سختی‌های متفاوت بررسی و نتایج را مستند کند. برای آشنایی با رویکرد شرکت در بررسی مواد اولیه، صفحه <a href="/#laboratory">آزمایشگاه</a> را ببینید.')
      ),'source'=>'<p class="exir-article-source">منبع: <a href="https://www.cleaninginstitute.org/understanding-products/ingredients/glossary-cleaning-product-terminology" target="_blank" rel="noopener">واژه‌نامه مواد و اصطلاحات شوینده در ACI</a>.</p>'),
      array('slug'=>'enzymes-in-laundry-detergents','cat'=>'formulation','title'=>'آنزیم‌ها در شوینده لباس؛ هر آنزیم با چه نوع لکه‌ای مقابله می‌کند؟','excerpt'=>'آنزیم‌ها با تجزیه انتخابی برخی لکه‌های آلی به پاک‌کنندگی کمک می‌کنند؛ نوع آنزیم، دما، زمان و دستور مصرف در نتیجه مؤثرند.','intro'=>'آنزیم‌ها مولکول‌های زیستی هستند که واکنش‌های مشخصی را سرعت می‌دهند. در برخی شوینده‌های لباس از آن‌ها برای شکستن ساختار لکه‌های آلی استفاده می‌شود تا جداکردن آلودگی در فرآیند شست‌وشو آسان‌تر شود. آنزیم‌ها بخشی از یک فرمول چندجزئی‌اند و عملکردشان به شرایط محیطی وابسته است.','sections'=>array(
       array('انواع رایج آنزیم و لکه هدف','پروتئاز برای تجزیه لکه‌های پروتئینی مانند برخی آثار غذا و تخم‌مرغ به کار می‌رود. آمیلاز به لکه‌های نشاسته‌ای مانند باقی‌مانده برخی مواد غذایی کمک می‌کند و لیپاز برای تجزیه برخی چربی‌ها و روغن‌ها استفاده می‌شود.','سلولاز در برخی فرمول‌ها برای مراقبت از ظاهر پارچه و جداکردن ذرات سطحی به کار می‌رود. هر آنزیم هدف مشخصی دارد و نمی‌توان انتظار داشت یک نوع آنزیم همه لکه‌ها را پاک کند.'),
       array('شرایط مؤثر بر فعالیت آنزیم','فعالیت آنزیم‌ها به دما، pH، زمان تماس، غلظت، نوع لکه و ترکیب کلی فرمول وابسته است. دمای بیش از محدوده مناسب یا شرایط شیمیایی نامتناسب می‌تواند فعالیت آنزیم را کاهش دهد.','انتخاب آنزیم باید با پایداری در محصول و شرایط نگهداری هماهنگ باشد. حضور نام یک آنزیم به‌تنهایی تضمین‌کننده پاک‌شدن هر لکه‌ای نیست و عملکرد باید در شرایط مصرف واقعی آزمون شود.'),
       array('نکته‌های مصرف‌کننده','اگر شوینده‌ای برای لکه‌های آنزیمی طراحی شده، دستور روی برچسب را رعایت کنید و از دما و زمان توصیه‌شده فراتر نروید. برای پارچه‌های حساس، برچسب مراقبت لباس را بررسی کنید.','لکه‌های قدیمی یا تثبیت‌شده ممکن است به پیش‌تیمار مناسب نیاز داشته باشند و نتیجه به جنس پارچه و نوع آلودگی وابسته است. برای شناخت برندهای مجموعه، صفحه‌های <a href="/?page_id=116">پروواش</a>، <a href="/?page_id=117">پریما</a> و <a href="/?page_id=118">آلبینو</a> را ببینید.')
      ),'source'=>'<p class="exir-article-source">منبع: <a href="https://www.cleaninginstitute.org/cleaning-tips/clean-home/ask-aci/ask-aci-enzymes-cleaners" target="_blank" rel="noopener">راهنمای ACI درباره آنزیم‌ها در پاک‌کننده‌ها</a>.</p>'),
      array('slug'=>'foam-and-cleaning-performance','cat'=>'guides','title'=>'آیا کف بیشتر یعنی پاک‌کنندگی بهتر؟ تفاوت کف و قدرت شویندگی','excerpt'=>'کف می‌تواند بر حس مصرف‌کننده اثر بگذارد، اما مقدار کف به‌تنهایی شاخص علمی قدرت پاک‌کنندگی نیست و باید در کنار آزمون عملکرد سنجیده شود.','intro'=>'کف از حباب‌هایی تشکیل می‌شود که با حضور گاز در لایه نازک مایع پایدار می‌مانند. مقدار و دوام کف به نوع سورفکتانت، غلظت، کیفیت آب، دما، نوع آلودگی و روش هم‌زدن وابسته است. بنابراین ظاهر کف فقط یکی از ویژگی‌های قابل مشاهده محصول است و نباید آن را با قدرت پاک‌کنندگی یکسان دانست.','sections'=>array(
       array('پاک‌کنندگی چگونه اتفاق می‌افتد؟','پاک‌شدن آلودگی نتیجه چند سازوکار است: خیس‌شدن سطح، نفوذ محلول به آلودگی، جداشدن ذرات یا چربی، امولسیون یا پراکنده‌شدن آن‌ها و جلوگیری از نشستن مجدد روی سطح.','سورفکتانت‌ها در بسیاری از این مراحل نقش دارند، اما سایر اجزای فرمول و عوامل فیزیکی مانند زمان، دما و حرکت مکانیکی نیز مهم‌اند.'),
       array('چرا بعضی محصولات کم‌کف هستند؟','در برخی کاربردها کف زیاد مطلوب نیست؛ برای نمونه در دستگاه‌هایی که گردش محلول یا مرحله آبکشی به کنترل کف نیاز دارد، کف بالا می‌تواند کارکرد دستگاه را مختل کند.','در شست‌وشوی دستی کف ممکن است برای مصرف‌کننده نشانه دیداری حضور شوینده باشد. هدف طراحی باید با کاربرد محصول هماهنگ باشد، نه اینکه همیشه بیشترین کف ممکن ایجاد شود.'),
       array('عملکرد را چگونه مقایسه کنیم؟','مقایسه دو شوینده باید در شرایط کنترل‌شده انجام شود: نوع و مقدار آلودگی، جنس سطح، سختی آب، دما، مقدار مصرف، زمان تماس و روش شست‌وشو تا حد امکان یکسان باشند.','سپس میزان باقی‌ماندن آلودگی، آبکشی و اثر روی سطح بررسی شود. مشاهده کف به‌تنهایی آزمون پاک‌کنندگی نیست. برای شناخت برندهای <a href="/?page_id=116">پروواش</a>، <a href="/?page_id=117">پریما</a> و <a href="/?page_id=118">آلبینو</a> صفحه‌های معرفی را ببینید.')
      )),
      array('slug'=>'ph-in-cleaning-products','cat'=>'formulation','title'=>'pH در مواد شوینده؛ چرا یک عدد برای همه محصولات مناسب نیست؟','excerpt'=>'pH بر رفتار مواد، سازگاری فرمول و نوع آلودگی قابل هدف‌گیری اثر می‌گذارد؛ مقدار مناسب آن باید بر اساس کاربرد و آزمون تعیین شود.','intro'=>'pH معیاری برای بیان اسیدی یا قلیایی بودن محلول آبی است. این شاخص بر رفتار برخی مواد اولیه، پایداری ترکیبات، سازگاری با سطح و شرایط استفاده اثر می‌گذارد. در فرمولاسیون شوینده، pH یک عدد تزئینی یا معیار مستقل کیفیت نیست؛ باید در ارتباط با کاربرد محصول و سایر اجزای فرمول تفسیر شود.','sections'=>array(
       array('محصولات مختلف، نیازهای متفاوت','برخی پاک‌کننده‌ها برای کمک به جداکردن آلودگی‌های چرب در محیط قلیایی طراحی می‌شوند؛ برخی محصولات برای رسوبات معدنی به شرایط اسیدی نیاز دارند؛ شوینده‌های مصرفی روزمره نیز باید با توجه به سطح تماس و دستور مصرف طراحی شوند.','این مثال‌ها به معنای مناسب‌بودن هر محصول اسیدی یا قلیایی برای همه سطوح نیست. سازگاری سطح، غلظت و زمان تماس اهمیت تعیین‌کننده دارند.'),
       array('ارتباط pH با مواد اولیه','رفتار سورفکتانت‌ها، غلظت‌دهنده‌ها، نگهدارنده‌ها و برخی افزودنی‌ها می‌تواند به pH وابسته باشد. تغییر pH ممکن است باعث تغییر ویسکوزیته، کدورت، پایداری یا کارایی یک جزء شود.','فرمولاتور باید محدوده مناسب را با بررسی سازگاری همه اجزا تعیین کند و تغییرات مواد اولیه یا شرایط تولید را نیز در نظر بگیرد. یک عدد ثابت برای همه گروه‌های شوینده منطقی نیست.'),
       array('اندازه‌گیری و تفسیر درست','اندازه‌گیری pH باید با ابزار کالیبره و روش نمونه‌برداری مشخص انجام شود. برای محصولات غلیظ یا نمونه‌هایی که باید رقیق شوند، روش آماده‌سازی باید در دستورالعمل آزمون ذکر شود.','مقایسه اعداد حاصل از روش‌های متفاوت ممکن است گمراه‌کننده باشد. یک نتیجه منفرد جایگزین ارزیابی پایداری و عملکرد محصول نیست؛ روند نتایج و معیار پذیرش اهمیت دارد.')
      )),
      array('slug'=>'safe-use-and-storage-of-cleaners','cat'=>'safety','title'=>'ایمنی مصرف و نگهداری شوینده‌ها؛ چند اصل ساده اما ضروری','excerpt'=>'مطالعه برچسب، تهویه مناسب، نگهداری در ظرف اصلی و مخلوط‌نکردن محصولات از مهم‌ترین اصول استفاده ایمن از شوینده‌هاست.','intro'=>'شوینده‌ها برای کاربردهای مشخص طراحی می‌شوند و استفاده درست از آن‌ها به رعایت دستور مصرف وابسته است. خواندن برچسب، نگهداری مناسب و پرهیز از ترکیب محصولات، احتمال خطا و تماس ناخواسته را کاهش می‌دهد.','sections'=>array(
       array('مطابق برچسب مصرف کنید','پیش از مصرف، کاربرد مجاز، مقدار مصرف، نیاز به رقیق‌سازی، زمان تماس، روش آبکشی و هشدارهای روی برچسب را بخوانید. استفاده بیشتر از مقدار توصیه‌شده یا طولانی‌ترکردن زمان تماس لزوماً نتیجه بهتری ایجاد نمی‌کند و ممکن است به سطح یا مصرف‌کننده آسیب برساند.','اگر محصول برای سطح خاصی طراحی نشده است، از مصرف آن روی آن سطح خودداری کنید. برای سطوح حساس، دستور سازنده سطح را نیز بررسی کنید.'),
       array('هرگز شوینده‌ها را با هم مخلوط نکنید','مخلوط‌کردن شوینده‌ها می‌تواند واکنش‌های ناخواسته و گازهای خطرناک ایجاد کند. به‌ویژه سفیدکننده‌های حاوی هیپوکلریت را با پاک‌کننده‌های اسیدی مانند سرکه یا جرم‌گیرها و نیز محصولات حاوی آمونیاک ترکیب نکنید.','این کار می‌تواند موجب آزادشدن گازهای سمی و آسیب تنفسی شود. حتی اگر دو محصول به‌تنهایی برای کاربرد مشخصی عرضه شده‌اند، ترکیب آن‌ها بدون دستور صریح سازنده ایمن نیست.'),
       array('تهویه، محافظت و نگهداری','در زمان مصرف تهویه مناسب فراهم کنید و از پاشش محصول به چشم و پوست جلوگیری کنید. اگر برچسب استفاده از دستکش یا محافظ چشم را توصیه کرده است، آن را رعایت کنید.','شوینده را در ظرف اصلی، دربسته و دارای برچسب نگه دارید؛ آن را به بطری آب یا ظرف خوراکی منتقل نکنید. محصول را دور از دسترس کودکان و حیوانات خانگی و دور از گرمای شدید قرار دهید.')
      ),'source'=>'<p class="exir-article-source">منابع ایمنی: <a href="https://www.canada.ca/en/health-canada/services/home-safety/household-chemical-safety.html" target="_blank" rel="noopener">Health Canada</a> و <a href="https://www.ccohs.ca/oshanswers/chemicals/cleaning-products-working-safely.html" target="_blank" rel="noopener">CCOHS</a>.</p>')
    );
    $author=get_user_by('login','exir');$author_id=$author?(int)$author->ID:1;$done=0;
    foreach($items as $item){
        $id=isset($item['id'])?(int)$item['id']:0;
        if(!$id){$found=get_page_by_path($item['slug'],OBJECT,'post');if($found)$id=(int)$found->ID;}
        if($id&&get_post_meta($id,'_exir_editorial_v2',true)){$done++;continue;}
        $content='<p>'.$item['intro'].'</p>';
        foreach($item['sections'] as $section)$content.='<h2>'.$section[0].'</h2><p>'.$section[1].'</p><p>'.$section[2].'</p>';
        $content.=$brand;if(!empty($item['source']))$content.=$item['source'];
        $data=array('post_type'=>'post','post_status'=>'publish','post_author'=>$author_id,'post_title'=>$item['title'],'post_name'=>$item['slug'],'post_excerpt'=>$item['excerpt'],'post_content'=>$content,'comment_status'=>'closed');
        if($id)$data['ID']=$id;
        $saved=wp_insert_post($data,true);if(is_wp_error($saved)||!$saved)continue;
        if(!empty($cats[$item['cat']]))wp_set_post_categories($saved,array($cats[$item['cat']]),false);
        update_post_meta($saved,'_exir_editorial_v2','1');update_post_meta($saved,'_exir_editorial_author_label','اکسیر');$done++;
    }
    $hello=get_post(1);if($hello&&$hello->post_type==='post'&&$hello->post_status==='publish'&&strpos($hello->post_title,'سلام دنیا')!==false)wp_update_post(array('ID'=>1,'post_status'=>'draft'));
    if($done>=10)update_option('exir_editorial_library_v2_complete',1,false);
}
add_action('init','exir_install_editorial_library_v2',30);


/* Responsive editorial cards for the Exir blog archive. */
add_action('wp_head',function(){if(!is_home()&&!is_page(56))return;?>
<style id="exir-editorial-cards-v2">
body.blog .hestia-blogs>.container>.row{display:flex;flex-wrap:wrap;align-items:flex-start}
body.blog .exir-blog-office-hero{order:0;flex:0 0 100%}
body.blog .blog-posts-wrap{order:1;float:none!important;width:100%!important;max-width:100%!important;margin:0!important;padding:0 12px!important}
body.blog .blog-posts-wrap .flex-row{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr));gap:22px;align-items:stretch}
body.blog .blog-posts-wrap article.card-blog{box-sizing:border-box;float:none!important;width:100%!important;max-width:none!important;min-width:0;height:100%;margin:0!important;padding:24px 24px 20px!important;background:#fff!important;border:1px solid #e7e3eb!important;border-top:4px solid #29163c!important;border-radius:16px!important;box-shadow:0 8px 26px rgba(41,22,60,.08)!important;text-align:right!important;direction:rtl;transition:transform .2s ease,box-shadow .2s ease}
body.blog .blog-posts-wrap article.card-blog:hover{transform:translateY(-3px);box-shadow:0 14px 32px rgba(41,22,60,.13)!important}
body.blog .blog-posts-wrap article.card-blog>.row,body.blog .blog-posts-wrap article.card-blog .col-sm-12{margin:0!important;padding:0!important;width:100%!important}
body.blog .blog-posts-wrap article.card-blog .category{display:inline-flex;margin:0 0 14px}
body.blog .blog-posts-wrap article.card-blog .category a{display:inline-block;padding:5px 11px;color:#4b315f!important;background:#f0edf4;border-radius:20px;font-size:11px;font-weight:700;text-decoration:none!important}
body.blog .blog-posts-wrap article.card-blog .card-title{margin:0 0 12px!important;min-height:58px;font-size:18px!important;line-height:1.9!important;font-weight:800!important;text-align:right!important}
body.blog .blog-posts-wrap article.card-blog .card-title a{color:#24152f!important;text-decoration:none!important}
body.blog .blog-posts-wrap article.card-blog .card-description{margin:0 0 18px!important;padding:0!important;color:#57515d!important;font-size:13px!important;line-height:2.1!important;text-align:justify!important}
body.blog .blog-posts-wrap article.card-blog .card-description p{margin:0!important;color:inherit!important}
body.blog .blog-posts-wrap article.card-blog .moretag{display:inline-flex;margin-right:5px;padding:3px 9px;color:#fff!important;background:#29163c;border-radius:7px;font-size:11px;font-weight:700;text-decoration:none!important;white-space:nowrap}
body.blog .blog-posts-wrap article.card-blog .posted-by{display:flex;flex-wrap:wrap;gap:7px;align-items:center;margin:0!important;padding-top:13px;border-top:1px solid #eeeaf1;color:#77717e!important;font-size:11px!important;line-height:1.8}
body.blog .blog-posts-wrap article.card-blog .posted-by a{color:#4b315f!important;text-decoration:none!important}
body.blog .blog-sidebar-wrapper{display:none!important}
body.blog .blog-posts-wrap .pagination{margin:28px 0;text-align:center}
body.single-post .single-post-container{width:100%!important;max-width:100%!important}
body.single-post .single-post-wrap.entry-content{direction:rtl;text-align:justify;color:#302b35;font-family:Tahoma,Vazirmatn,sans-serif;font-size:15px;line-height:2.15}
body.single-post .single-post-wrap.entry-content h2{margin:30px 0 12px;padding:0 13px 8px 0;border-right:4px solid #29163c;color:#29163c;font-size:21px;font-weight:800;line-height:1.8}
body.single-post .single-post-wrap.entry-content p{margin:0 0 17px}
body.single-post .single-post-wrap.entry-content ul{padding-right:24px;margin:8px 0 22px}
body.single-post .single-post-wrap.entry-content li{margin-bottom:9px}
body.single-post .single-post-wrap.entry-content a{color:#573777;font-weight:700;text-decoration:underline;text-underline-offset:3px}
body.single-post .single-post-wrap.entry-content .exir-article-source{margin-top:26px;padding:16px 18px;background:#f4f1f7;border:1px solid #e6dfed;border-radius:12px;font-size:13px}
@media(max-width:700px){body.blog .blog-posts-wrap{padding:0 6px!important}body.blog .blog-posts-wrap .flex-row{grid-template-columns:1fr;gap:15px}body.blog .blog-posts-wrap article.card-blog{padding:19px 17px 16px!important;border-radius:13px!important}body.blog .blog-posts-wrap article.card-blog .card-title{min-height:0;font-size:16px!important}body.single-post .single-post-wrap.entry-content{font-size:13px;line-height:2.05}body.single-post .single-post-wrap.entry-content h2{font-size:18px;margin-top:25px}}
</style>
<?php },130);


/**
 * Move the complete laboratory section out of the homepage into its own page.
 * Preserve the existing image and full Persian description verbatim.
 */
function exir_migrate_laboratory_to_standalone_page() {
    if (get_option('exir_laboratory_page_migration_v1')) {
        $existing_lab = get_page_by_path('laboratory', OBJECT, 'page');
        if ($existing_lab && trim((string) $existing_lab->post_content) === '') {
            $repair_markup = '<section class="exir-wide exir-lab" id="laboratory"><div class="exir-wrap"><div class="exir-lab-heading-bar" aria-label="آزمایشگاه - Laboratory" style="border-radius: 20px;"><span class="exir-lab-heading-fa">آزمایشگاه</span><span class="exir-lab-heading-en">LABORATORY</span></div><img decoding="async" class="exir-feature-photo" src="https://exir.kargozarr.ir/wp-content/uploads/2026/12/file_000000002c2492108c1f822346ed8b64.png" alt="آزمایشگاه کارخانه یگانه اکسیر کهن"><div class="exir-lab-description" aria-label="معرفی آزمایشگاه"><p>آزمایشگاه شرکت یگانه اکسیر کهن یکی از بخش‌های مهم در پشتیبانی از فرآیند تولید و توسعه محصولات شوینده و بهداشتی این مجموعه است. توجه به بررسی مواد اولیه، انتخاب ترکیبات متناسب و ارزیابی ویژگی‌های محصول، بخشی از رویکرد شرکت برای حفظ کیفیت و پاسخ‌گویی به نیاز مصرف‌کنندگان به شمار می‌رود.</p><p>در این مجموعه، تدوین و بهبود فرمولاسیون تنها بر پایه ویژگی‌های ظاهری محصول انجام نمی‌شود. کارایی محصول، تناسب آن با نوع مصرف و توجه به تجربه مصرف‌کننده نیز در تصمیم‌گیری‌ها اهمیت دارد. به همین دلیل، انتخاب مواد اولیه و بررسی ترکیبات با دقت و نگاه تخصصی دنبال می‌شود.</p><p>توجه به سازگاری مواد مورد استفاده با شرایط مصرف، از ملاحظات مهم مجموعه است. برای نمونه، در انتخاب مواد اولیه صرفاً افزایش کف یا جلوه ظاهری محصول ملاک نیست؛ چنانچه ماده‌ای با ملاحظات مربوط به پوست دست مصرف‌کننده سازگار نباشد، استفاده از آن صرفاً برای ایجاد ظاهر یا کف بیشتر در اولویت قرار نمی‌گیرد.</p><p>آزمایشگاه در کنار تجربه تولیدی کارخانه و دانش تخصصی کارشناسان مجموعه، به بررسی و بهبود مستمر محصولات کمک می‌کند. این رویکرد، از انتخاب مواد اولیه و طراحی فرمولاسیون تا نظارت بر کیفیت محصول نهایی، در مسیر فعالیت شرکت یگانه اکسیر کهن دنبال می‌شود.</p></div></div></section>';
            wp_update_post(array('ID' => (int) $existing_lab->ID, 'post_content' => $repair_markup));
        }
        return;
    }
    $home = get_post(51);
    if (!$home || $home->post_type !== 'page') return;
    $content = (string) $home->post_content;
    $pattern = "~<section\\s+class=[\"']exir-wide\\s+exir-lab[\"']\\s+id=[\"']laboratory[\"']>.*?</section>~s";
    $has_embedded_section = preg_match($pattern, $content, $match);
    if ($has_embedded_section) {
        $lab_markup = $match[0];
    } else {
        /* The live homepage section is assembled by the page builder on some installs. */
        $lab_markup = '<section class="exir-wide exir-lab" id="laboratory"><div class="exir-wrap"><div class="exir-lab-heading-bar" aria-label="آزمایشگاه - Laboratory" style="border-radius: 20px;"><span class="exir-lab-heading-fa">آزمایشگاه</span><span class="exir-lab-heading-en">LABORATORY</span></div><img decoding="async" class="exir-feature-photo" src="https://exir.kargozarr.ir/wp-content/uploads/2026/12/file_000000002c2492108c1f822346ed8b64.png" alt="آزمایشگاه کارخانه یگانه اکسیر کهن"><div class="exir-lab-description" aria-label="معرفی آزمایشگاه"><p>آزمایشگاه شرکت یگانه اکسیر کهن یکی از بخش‌های مهم در پشتیبانی از فرآیند تولید و توسعه محصولات شوینده و بهداشتی این مجموعه است. توجه به بررسی مواد اولیه، انتخاب ترکیبات متناسب و ارزیابی ویژگی‌های محصول، بخشی از رویکرد شرکت برای حفظ کیفیت و پاسخ‌گویی به نیاز مصرف‌کنندگان به شمار می‌رود.</p><p>در این مجموعه، تدوین و بهبود فرمولاسیون تنها بر پایه ویژگی‌های ظاهری محصول انجام نمی‌شود. کارایی محصول، تناسب آن با نوع مصرف و توجه به تجربه مصرف‌کننده نیز در تصمیم‌گیری‌ها اهمیت دارد. به همین دلیل، انتخاب مواد اولیه و بررسی ترکیبات با دقت و نگاه تخصصی دنبال می‌شود.</p><p>توجه به سازگاری مواد مورد استفاده با شرایط مصرف، از ملاحظات مهم مجموعه است. برای نمونه، در انتخاب مواد اولیه صرفاً افزایش کف یا جلوه ظاهری محصول ملاک نیست؛ چنانچه ماده‌ای با ملاحظات مربوط به پوست دست مصرف‌کننده سازگار نباشد، استفاده از آن صرفاً برای ایجاد ظاهر یا کف بیشتر در اولویت قرار نمی‌گیرد.</p><p>آزمایشگاه در کنار تجربه تولیدی کارخانه و دانش تخصصی کارشناسان مجموعه، به بررسی و بهبود مستمر محصولات کمک می‌کند. این رویکرد، از انتخاب مواد اولیه و طراحی فرمولاسیون تا نظارت بر کیفیت محصول نهایی، در مسیر فعالیت شرکت یگانه اکسیر کهن دنبال می‌شود.</p></div></div></section>';
    }
    $page = get_page_by_path('laboratory', OBJECT, 'page');
    $data = array(
        'post_type' => 'page',
        'post_status' => 'publish',
        'post_title' => 'آزمایشگاه',
        'post_name' => 'laboratory',
        'post_content' => $lab_markup,
        'comment_status' => 'closed',
    );
    if ($page) $data['ID'] = (int) $page->ID;
    $page_id = wp_insert_post($data, true);
    if (is_wp_error($page_id) || !$page_id) return;
    if ($has_embedded_section) {
        $home_content = preg_replace($pattern, '', $content, 1, $removed);
        if ($removed !== 1) return;
        $saved = wp_update_post(array('ID' => 51, 'post_content' => $home_content), true);
        if (is_wp_error($saved) || !$saved) return;
    }
    update_option('exir_laboratory_page_migration_v1', (int) $page_id, false);
}
add_action('init', 'exir_migrate_laboratory_to_standalone_page', 35);

/* Standalone laboratory page: same bilingual title bar, full-width photo and readable copy. */
add_action('wp_head', function () {
    $lab = get_page_by_path('laboratory', OBJECT, 'page');
    if (!$lab || !is_page((int) $lab->ID)) return;
    $id = (int) $lab->ID;
    ?>
    <style id="exir-standalone-laboratory-page-v1">
        body.page-id-<?php echo $id; ?> .page-header,
        body.page-id-<?php echo $id; ?> header.header { display:none !important; }
        body.page-id-<?php echo $id; ?> .main-raised { margin-top:0 !important; background:#fff !important; }
        body.page-id-<?php echo $id; ?> article.page { margin:0 !important; padding:0 !important; }
        body.page-id-<?php echo $id; ?> .entry-content { margin:0 !important; padding:0 !important; }
        body.page-id-<?php echo $id; ?> .exir-wide.exir-lab {
            display:block !important; width:100% !important; margin:0 !important;
            padding:90px 0 55px !important; background:#fff !important; background-image:none !important; color:#29252c !important;
        }
        body.page-id-<?php echo $id; ?> .exir-wide.exir-lab .exir-wrap {
            box-sizing:border-box !important; width:min(96%,1600px) !important; max-width:1600px !important;
            margin-left:auto !important; margin-right:auto !important;
        }
        body.page-id-<?php echo $id; ?> .exir-wide.exir-lab .exir-feature-photo {
            display:block !important; width:100% !important; max-width:100% !important;
            height:auto !important; margin:0 !important; object-fit:contain !important;
        }
        body.page-id-<?php echo $id; ?> .exir-lab-heading-bar {
            box-sizing:border-box; width:100%; min-height:50px; margin:0 0 10px !important; padding:0 22px;
            display:flex; align-items:center; justify-content:space-between; direction:rtl;
            background:#29163c; color:#fff; border-radius:20px; font-size:18px; font-weight:700; line-height:1.2;
        }
        body.page-id-<?php echo $id; ?> .exir-lab-heading-bar span { color:#fff !important; white-space:nowrap; }
        body.page-id-<?php echo $id; ?> .exir-lab-heading-en { direction:ltr; text-align:left; letter-spacing:.5px; font-size:16px; }
        body.page-id-<?php echo $id; ?> .exir-lab-description {
            margin:26px auto 0; direction:rtl; text-align:justify; color:#29252c;
            font-family:Tahoma,Vazirmatn,sans-serif; font-size:15px; line-height:2.2;
        }
        body.page-id-<?php echo $id; ?> .exir-lab-description p { margin:0 0 18px; color:#29252c !important; }
        @media(max-width:600px) {
            body.page-id-<?php echo $id; ?> .exir-wide.exir-lab { padding-top:75px !important; }
            body.page-id-<?php echo $id; ?> .exir-lab-heading-bar { min-height:50px; padding:0 14px; font-size:16px; }
            body.page-id-<?php echo $id; ?> .exir-lab-heading-en { font-size:14px; }
            body.page-id-<?php echo $id; ?> .exir-lab-description { margin-top:20px; font-size:13px; line-height:2.05; }
        }
    </style>
    <?php
}, 125);

/* Redirect every existing laboratory menu/article anchor to the dedicated page. */
add_action('wp_footer', function () {
    $lab = get_page_by_path('laboratory', OBJECT, 'page');
    if (!$lab) return;
    ?>
    <script id="exir-standalone-laboratory-links-v1">
    (function () {
        var target = <?php echo wp_json_encode(esc_url(get_permalink((int) $lab->ID))); ?>;
        document.querySelectorAll('a[href*="#laboratory"]').forEach(function (link) { link.href = target; });
    }());
    </script>
    <?php
}, 120);

/* Ensure both footer credit names link correctly on the homepage, archives, pages and every article. */
add_action('wp_footer', function () {
    if (!is_front_page() && !is_page() && !is_home() && !is_single()) return;
    ?>
    <script id="exir-footer-credit-links-v1">
    (function () {
        function linkFooterCredits() {
            document.querySelectorAll('.exir-credit').forEach(function (credit) {
                var text = (credit.textContent || '').replace(/\\s+/g, ' ').trim();
                if (text.indexOf('کارگزار') === -1 || text.indexOf('حسین کشوری') === -1) return;
                credit.innerHTML = 'ساخته‌شده توسط تیم فنی <a href="https://kargozarr.ir/" target="_blank" rel="noopener">کارگزار</a> | سرپرست تیم: <a href="https://ho3in.barakmod.ir/" target="_blank" rel="noopener">حسین کشوری</a>';
            });
        }
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', linkFooterCredits);
        else linkFooterCredits();
    }());
    </script>
    <?php
}, 999);
