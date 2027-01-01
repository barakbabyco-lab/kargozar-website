<?php
/**
 * Plugin Name: Exir Homepage White Background Continuity
 * Description: Keeps the ProWash ending and following laboratory section uniformly white on the Exir homepage.
 * Version: 1.2.5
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
        /* Give the laboratory content a wider canvas while retaining safe side gutters. */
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
    </style>
    <?php
}, 99);

add_action('wp_footer', function () {
    if (!is_front_page() && !is_page(51)) {
        return;
    }
    ?>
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
    <?php
}, 99);
