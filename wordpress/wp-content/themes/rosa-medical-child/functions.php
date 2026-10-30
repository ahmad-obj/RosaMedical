<?php
/**
 * Rosa Medical child-theme setup.
 */

if (! defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/inc/client-preview.php';
require_once __DIR__ . '/inc/social-links.php';
require_once __DIR__ . '/inc/mail-config.php';
require_once __DIR__ . '/inc/client-preview-navigation.php';

add_filter('wp_get_attachment_image_attributes', static function (array $attributes): array {
    if (! is_admin() && isset($attributes['alt']) && function_exists('rosa_preview_locale')) {
        $attributes['alt'] = rosa_preview_normalize_brand_copy((string) $attributes['alt'], rosa_preview_locale());
    }
    return $attributes;
});

/*
 * Rosa public pages must not depend on third-party Google Font requests.
 * Elementor can otherwise enqueue Roboto/Roboto Slab from fonts.googleapis.com,
 * which adds a render-time network/privacy dependency and breaks deterministic
 * offline/local acceptance. The theme already provides explicit system fallbacks.
 */
add_filter('elementor/frontend/print_google_fonts', '__return_false');

function rosa_is_latest_home_page(?int $postId = null): bool
{
    $postId = $postId ?? (int) get_queried_object_id();
    if ($postId <= 0 || get_post_type($postId) !== 'page') {
        return false;
    }

    if ((string) get_page_template_slug($postId) !== 'page-templates/rosa-elementor-authoring.php') {
        return false;
    }

    if ((string) get_post_meta($postId, '_rosa_elementor_home_parity_version', true) !== '1') {
        return false;
    }

    $frontId = (int) get_option('page_on_front', 0);
    $pageUri = function_exists('get_page_uri') ? trim((string) get_page_uri($postId), '/') : '';

    return $postId === $frontId || ($pageUri === 'ar' && rosa_preview_locale($postId) === 'ar');
}

add_action('after_setup_theme', static function (): void {
    add_theme_support('title-tag');
    add_theme_support('custom-logo');

    register_nav_menus([
        'primary' => __('Primary Navigation', 'rosa-medical'),
    ]);
});

add_action('wp_enqueue_scripts', static function (): void {
    $theme = wp_get_theme();
    $version = (string) $theme->get('Version');
    $pageTemplate = is_page() ? (string) get_page_template_slug() : '';
    $queriedId = function_exists('get_queried_object_id') ? (int) get_queried_object_id() : 0;
    $pageUri = is_page() && function_exists('get_page_uri')
        ? trim((string) get_page_uri($queriedId), '/')
        : '';
    $isProductTemplatePreview = $queriedId > 0
        && get_post_type($queriedId) === 'elementor_library'
        && (string) get_post_meta($queriedId, '_rosa_product_template', true) === '1';

    wp_enqueue_style(
        'rosa-medical-tokens',
        get_stylesheet_directory_uri() . '/assets/css/tokens.css',
        [],
        $version
    );

    wp_enqueue_style(
        'rosa-medical-base',
        get_stylesheet_directory_uri() . '/assets/css/base.css',
        ['rosa-medical-tokens'],
        $version
    );

    $previewTemplates = [
        'page-templates/client-preview-home.php',
        'page-templates/client-preview-about.php',
        'page-templates/client-preview-contact.php',
        'page-templates/client-preview-shop.php',
        'page-templates/client-preview-catalogues.php',
        'page-templates/client-preview-news.php',
        'page-templates/rosa-elementor-authoring.php',
    ];
    $isNewsAnnouncement = function_exists('is_singular') && is_singular('rosa_announcement');
    $isPreviewPage = ($isNewsAnnouncement || (is_page() && (in_array($pageTemplate, $previewTemplates, true) || rosa_preview_locale() === 'ar')));
    $isPreviewCatalogue = $isProductTemplatePreview || (function_exists('is_shop') && (
        is_shop()
        || is_product_category()
        || is_product_tag()
        || (function_exists('is_product') && is_product())
    ));
    if ($isPreviewPage || $isPreviewCatalogue) {
        wp_enqueue_style('rosa-client-preview', get_stylesheet_directory_uri() . '/assets/css/client-preview.css', ['rosa-medical-base'], $version);
        wp_enqueue_style('rosa-live-visual-recovery', get_stylesheet_directory_uri() . '/assets/css/live-visual-recovery.css', ['rosa-client-preview'], $version);
        wp_enqueue_style(
            'rosa-home-visual-restoration',
            get_stylesheet_directory_uri() . '/assets/css/home-visual-restoration.css',
            ['rosa-live-visual-recovery'],
            (string) filemtime(get_stylesheet_directory() . '/assets/css/home-visual-restoration.css')
        );
        wp_add_inline_style(
            'rosa-live-visual-recovery',
            '.rosa-preview-contact__message-card .rosa-preview-contact-form input:focus-visible,'
            . '.rosa-preview-contact__message-card .rosa-preview-contact-form textarea:focus-visible'
            . '{outline:3px solid var(--preview-focus);outline-offset:3px;}'
        );
        wp_add_inline_style(
            'rosa-live-visual-recovery',
            'body[data-rosa-preview-shell] .rosa-preview-button--accent,'
            . 'body[data-rosa-preview-shell] .rosa-preview-button--accent:hover,'
            . 'body[data-rosa-preview-shell] .rosa-preview-button--accent:active,'
            . 'body[data-rosa-preview-shell] .rosa-preview-button--accent:focus-visible,'
            . 'body[data-rosa-preview-shell] .rosa-preview-product__action,'
            . 'body[data-rosa-preview-shell] .rosa-preview-product__action:hover,'
            . 'body[data-rosa-preview-shell] .rosa-preview-product__action:active,'
            . 'body[data-rosa-preview-shell] .rosa-preview-product__action:focus-visible'
            . '{color:#fff;}'
        );
        wp_add_inline_style(
            'rosa-live-visual-recovery',
            'body[data-rosa-preview-shell] .rosa-preview-hero > [data-media-slot="home-hero-01"],'
            . 'body[data-rosa-preview-shell] .rosa-preview-page-hero'
            . '{background-color:var(--preview-accent);background-image:none;}'
            . 'body[data-rosa-preview-shell] .rosa-preview-hero > [data-media-slot="home-hero-01"]'
            . '{color:rgb(255 255 255 / .18);}'
            . 'body[data-rosa-preview-shell] .rosa-preview-hero > [data-media-slot="home-hero-01"]::after,'
            . 'body[data-rosa-preview-shell] .rosa-preview-page-hero::after'
            . '{background:none;}'
        );

        $isContactSurface = is_page() && in_array($pageUri, ['contact', 'ar/contact'], true);
        if ($isContactSurface) {
            wp_enqueue_style(
                'rosa-contact-live-visual-recovery',
                get_stylesheet_directory_uri() . '/assets/css/contact-live-visual-recovery.css',
                ['rosa-live-visual-recovery'],
                $version
            );
        }

        $isAboutSurface = is_page() && in_array($pageUri, ['about', 'ar/about'], true);
        if ($isAboutSurface) {
            wp_enqueue_style(
                'rosa-about-live-visual-recovery',
                get_stylesheet_directory_uri() . '/assets/css/about-live-visual-recovery.css',
                ['rosa-live-visual-recovery'],
                $version
            );
        }

        $isShopSurface = $pageTemplate === 'page-templates/client-preview-shop.php'
            || (function_exists('is_shop') && (is_shop() || is_product_category() || is_product_tag()));
        if ($isShopSurface) {
            wp_enqueue_style(
                'rosa-shop-live-visual-recovery',
                get_stylesheet_directory_uri() . '/assets/css/shop-live-visual-recovery.css',
                ['rosa-live-visual-recovery'],
                $version
            );
            wp_add_inline_style(
                'rosa-shop-live-visual-recovery',
                '.rosa-live-shop-search input[type="search"]{min-height:44px;}'
                . '.rosa-live-shop-search input[type="search"]:focus-visible{outline:2px solid var(--preview-focus);outline-offset:2px;}'
                . '.rosa-live-shop-search .rosa-preview-button{min-height:44px;}'
            );
        }

        if ($pageTemplate === 'page-templates/client-preview-catalogues.php') {
            wp_enqueue_style(
                'rosa-catalogues-live-visual-recovery',
                get_stylesheet_directory_uri() . '/assets/css/catalogues-live-visual-recovery.css',
                ['rosa-live-visual-recovery'],
                $version
            );
        }

        if ($pageTemplate === 'page-templates/client-preview-news.php' || $isNewsAnnouncement) {
            wp_enqueue_style(
                'rosa-news-live-visual-recovery',
                get_stylesheet_directory_uri() . '/assets/css/news-live-visual-recovery.css',
                ['rosa-live-visual-recovery'],
                $version
            );
        }

        $isProductSurface = $isProductTemplatePreview || (function_exists('is_product') && is_product());
        if ($isProductSurface) {
            wp_enqueue_style(
                'rosa-product-detail-live-visual-recovery',
                get_stylesheet_directory_uri() . '/assets/css/product-detail-live-visual-recovery.css',
                ['rosa-live-visual-recovery'],
                $version
            );
            wp_enqueue_script(
                'rosa-product-detail',
                get_stylesheet_directory_uri() . '/assets/js/product-detail.js',
                [],
                $version,
                true
            );
        }

        $media = get_option(ROSA_PREVIEW_MEDIA_OPTION, []);
        $editableMediaKeys = [
            'home-hero-01', 'home-who-01', 'home-feature-01',
            'home-promo-01', 'home-promo-02', 'home-promo-03', 'home-promo-04',
            'home-why-01', 'prefooter-person-01',
        ];
        $hasEditableMedia = is_array($media) && array_reduce(
            $editableMediaKeys,
            static fn(bool $found, string $key): bool => $found || (isset($media[$key]) && (int) $media[$key] > 0),
            false
        );
        if ($hasEditableMedia) {
            wp_enqueue_style('rosa-client-preview-media', get_stylesheet_directory_uri() . '/assets/css/client-preview-media.css', ['rosa-client-preview'], $version);
        }

        if ($pageTemplate === 'page-templates/rosa-elementor-authoring.php') {
            wp_enqueue_style(
                'rosa-elementor-authoring',
                get_stylesheet_directory_uri() . '/assets/css/elementor-authoring.css',
                ['rosa-client-preview'],
                $version
            );
        }

        if (rosa_preview_locale() === 'ar' && file_exists(get_stylesheet_directory() . '/assets/css/client-preview-rtl.css')) {
            wp_enqueue_style('rosa-client-preview-rtl', get_stylesheet_directory_uri() . '/assets/css/client-preview-rtl.css', ['rosa-client-preview'], $version);
        }

        wp_enqueue_style(
            'rosa-quote-selection',
            get_stylesheet_directory_uri() . '/assets/css/quote-selection.css',
            ['rosa-live-visual-recovery'],
            $version
        );
        wp_enqueue_style(
            'rosa-finalization-batch-one',
            get_stylesheet_directory_uri() . '/assets/css/finalization-batch-one.css',
            ['rosa-quote-selection'],
            $version
        );
        wp_enqueue_script('rosa-quote-basket', get_stylesheet_directory_uri() . '/assets/js/quote-basket.js', [], $version, true);
        if (function_exists('rosa_quote_request_legacy_alias_payload')) {
            wp_add_inline_script(
                'rosa-quote-basket',
                'window.RosaQuoteBasketConfig = ' . wp_json_encode(
                    ['legacyAliases' => rosa_quote_request_legacy_alias_payload()],
                    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
                ) . ';',
                'before'
            );
        }
        wp_enqueue_script('rosa-quote-selection', get_stylesheet_directory_uri() . '/assets/js/quote-selection.js', ['rosa-quote-basket'], $version, true);
        wp_enqueue_style(
            'rosa-shop-amazon-layout',
            get_stylesheet_directory_uri() . '/assets/css/shop-amazon-layout.css',
            ['rosa-live-visual-recovery'],
            $version
        );
        wp_enqueue_script(
            'rosa-shop-filters-autocomplete',
            get_stylesheet_directory_uri() . '/assets/js/shop-filters-autocomplete.js',
            ['rosa-quote-selection'],
            $version,
            true
        );
        wp_enqueue_script(
            'rosa-catalogue-downloads',
            get_stylesheet_directory_uri() . '/assets/js/catalogue-downloads.js',
            [],
            $version,
            true
        );
        wp_enqueue_script('rosa-client-preview', get_stylesheet_directory_uri() . '/assets/js/client-preview.js', [], $version, true);
        wp_enqueue_script(
            'rosa-home-visual-restoration-js',
            get_stylesheet_directory_uri() . '/assets/js/home-visual-restoration.js',
            ['rosa-client-preview'],
            $version,
            true
        );
    }
});

add_action('wp_enqueue_scripts', static function (): void {
    $directory = get_stylesheet_directory();
    $uri = get_stylesheet_directory_uri();
    wp_enqueue_style('rosa-mobile-refinements', $uri . '/assets/css/mobile-refinements.css', ['rosa-medical-base'], (string) filemtime($directory . '/assets/css/mobile-refinements.css'));
    wp_enqueue_script('rosa-mobile-refinements', $uri . '/assets/js/mobile-refinements.js', [], (string) filemtime($directory . '/assets/js/mobile-refinements.js'), true);
    if (! wp_script_is('rosa-client-preview', 'enqueued')) {
        wp_enqueue_script('rosa-client-preview', $uri . '/assets/js/client-preview.js', [], (string) filemtime($directory . '/assets/js/client-preview.js'), true);
    }
    foreach (['rosa-client-preview' => 'client-preview.js', 'rosa-quote-basket' => 'quote-basket.js', 'rosa-quote-selection' => 'quote-selection.js', 'rosa-shop-filters-autocomplete' => 'shop-filters-autocomplete.js', 'rosa-catalogue-downloads' => 'catalogue-downloads.js', 'rosa-quote-request' => 'quote-request.js'] as $handle => $asset) {
        $script = wp_scripts()->registered[$handle] ?? null;
        if ($script && is_file($directory . '/assets/js/' . $asset)) {
            $script->ver = (string) filemtime($directory . '/assets/js/' . $asset);
        }
    }
    $quoteStyle = wp_styles()->registered['rosa-quote-selection'] ?? null;
    if ($quoteStyle) $quoteStyle->ver = (string) filemtime($directory . '/assets/css/quote-selection.css');
    $hero = wp_scripts()->registered['rosa-home-visual-restoration-js'] ?? null;
    if ($hero) {
        $hero->ver = (string) filemtime($directory . '/assets/js/home-visual-restoration.js');
    }
}, 100);

function rosa_theme_business_value(string $key, string $default = ''): string
{
    if (function_exists('rosa_business_value')) {
        return rosa_business_value($key, $default);
    }

    return $default;
}
