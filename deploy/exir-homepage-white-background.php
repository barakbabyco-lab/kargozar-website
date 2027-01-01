<?php
/**
 * Plugin Name: Exir Homepage White Background Continuity
 * Description: Keeps the ProWash ending and following laboratory section uniformly white on the Exir homepage.
 * Version: 1.9.0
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
    if ((!is_page() && !is_home()) || is_page(51)) {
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
            <a href="https://exir.kargozarr.ir/#laboratory">آزمایشگاه</a>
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
                <div class="exir-legal exir-credit">ساخته‌شده توسط تیم فنی <a href="https://kargozarr.ir/" target="_blank" rel="noopener">کارگزار</a> | سرپرست تیم: حسین کشوری</div>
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
                var labUrl = 'https://exir.kargozarr.ir/?page_id=56';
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
    if (!is_front_page() && !is_page(51) && !is_page(array(116, 117, 118)) && !is_home()) {
        return;
    }
    ?>
    <style id="exir-global-glass-navigation-v1">
        body.page-id-116 header.header,
        body.page-id-117 header.header,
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
        body.page-id-118 #primary.page-header.header-small .container,
        body.blog #primary.page-header.header-small .container {
            padding-top: 84px !important;
            padding-bottom: 18px !important;
        }
        body.page-id-116 #primary.page-header.header-small,
        body.page-id-117 #primary.page-header.header-small,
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
                ['آزمایشگاه', 'https://exir.kargozarr.ir/#laboratory'],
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
            if (!lab || lab.querySelector('.exir-lab-description')) return;
            var imageLink = lab.querySelector('a.exir-section-image-link');
            var photo = lab.querySelector('img.exir-feature-photo');
            if (imageLink && photo) imageLink.replaceWith(photo);
            var caption = lab.querySelector('.exir-section-click-caption');
            if (caption) caption.remove();
            var copy = document.createElement('div');
            copy.className = 'exir-lab-description';
            copy.setAttribute('aria-label', 'معرفی آزمایشگاه');
            [
                'آزمایشگاه شرکت یگانه اکسیر کهن یکی از بخش‌های مهم در پشتیبانی از فرآیند تولید و توسعه محصولات شوینده و بهداشتی این مجموعه است. توجه به بررسی مواد اولیه، انتخاب ترکیبات متناسب و ارزیابی ویژگی‌های محصول، بخشی از رویکرد شرکت برای حفظ کیفیت و پاسخ‌گویی به نیاز مصرف‌کنندگان به شمار می‌رود.',
                'در این مجموعه، تدوین و بهبود فرمولاسیون تنها بر پایه ویژگی‌های ظاهری محصول انجام نمی‌شود. کارایی محصول، تناسب آن با نوع مصرف و توجه به تجربه مصرف‌کننده نیز در تصمیم‌گیری‌ها اهمیت دارد. به همین دلیل، انتخاب مواد اولیه و بررسی ترکیبات با دقت و نگاه تخصصی دنبال می‌شود.',
                'توجه به سازگاری مواد مورد استفاده با شرایط مصرف، از ملاحظات مهم مجموعه است. برای نمونه، در انتخاب مواد اولیه صرفاً افزایش کف یا جلوه ظاهری محصول ملاک نیست؛ چنانچه ماده‌ای با ملاحظات مربوط به پوست دست مصرف‌کننده سازگار نباشد، استفاده از آن صرفاً برای ایجاد ظاهر یا کف بیشتر در اولویت قرار نمی‌گیرد.',
                'آزمایشگاه در کنار تجربه تولیدی کارخانه و دانش تخصصی کارشناسان مجموعه، به بررسی و بهبود مستمر محصولات کمک می‌کند. این رویکرد، از انتخاب مواد اولیه و طراحی فرمولاسیون تا نظارت بر کیفیت محصول نهایی، در مسیر فعالیت شرکت یگانه اکسیر کهن دنبال می‌شود.'
            ].forEach(function (copyText) {
                var p = document.createElement('p');
                p.textContent = copyText;
                copy.appendChild(p);
            });
            var wrap = lab.querySelector('.exir-wrap') || lab;
            var currentPhoto = wrap.querySelector('img.exir-feature-photo');
            if (currentPhoto) currentPhoto.insertAdjacentElement('afterend', copy);
            else wrap.appendChild(copy);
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
