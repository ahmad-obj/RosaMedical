<?php
if (! defined('ABSPATH') && PHP_SAPI !== 'cli') { exit; }
const ROSA_PREVIEW_LOCALE_META = '_rosa_preview_locale';
const ROSA_PREVIEW_PAIR_META = '_rosa_preview_pair_id';
const ROSA_PREVIEW_MEDIA_OPTION = 'rosa_preview_media';
const ROSA_PREVIEW_ROUTE_LOCALE_QUERY = 'rosa_preview_route_locale';
const ROSA_NEWS_LOCALE_QUERY = 'rosa_news_locale';

add_filter('query_vars', static function (array $vars): array {
    if (! in_array(ROSA_PREVIEW_ROUTE_LOCALE_QUERY, $vars, true)) {
        $vars[] = ROSA_PREVIEW_ROUTE_LOCALE_QUERY;
    }
    if (! in_array(ROSA_NEWS_LOCALE_QUERY, $vars, true)) {
        $vars[] = ROSA_NEWS_LOCALE_QUERY;
    }
    return $vars;
});

add_action('init', static function (): void {
    add_rewrite_rule(
        '^ar/product/([^/]+)/?$',
        'index.php?product=$matches[1]&' . ROSA_PREVIEW_ROUTE_LOCALE_QUERY . '=ar',
        'top'
    );
}, 20);

add_filter('redirect_canonical', static function ($redirect, $requested) {
    if ((string) get_query_var(ROSA_PREVIEW_ROUTE_LOCALE_QUERY) === 'ar'
        && function_exists('is_product')
        && is_product()) {
        return false;
    }
    return $redirect;
}, 10, 2);

function rosa_preview_request_locale(): string {
    if (! function_exists('get_query_var')) {
        return '';
    }
    if ((string) get_query_var(ROSA_PREVIEW_ROUTE_LOCALE_QUERY) === 'ar') {
        return 'ar';
    }
    return (string) get_query_var(ROSA_NEWS_LOCALE_QUERY) === 'ar' ? 'ar' : '';
}
function rosa_preview_locale(?int $postId = null): string {
    $id = $postId ?? get_the_ID();
    $queriedId = function_exists('get_queried_object_id') ? (int) get_queried_object_id() : 0;
    if (($postId === null || $id === $queriedId) && rosa_preview_request_locale() === 'ar') {
        return 'ar';
    }
    $locale = (string) get_post_meta($id, ROSA_PREVIEW_LOCALE_META, true);
    return $locale === 'ar' ? 'ar' : 'en';
}
function rosa_preview_product_url(int $productId, string $locale = 'en'): string {
    $canonical = get_permalink($productId);
    $canonical = is_string($canonical) && $canonical !== '' ? $canonical : home_url('/shop/');
    if ($locale !== 'ar' || get_post_type($productId) !== 'product') {
        return $canonical;
    }
    $slug = (string) get_post_field('post_name', $productId);
    if ($slug === '') {
        return $canonical;
    }
    return home_url('/ar/product/' . rawurlencode($slug) . '/');
}

/**
 * Return the customer-facing catalogue reference. Rosa's source catalogues can
 * intentionally reuse a reference for distinct instruments, so this must not
 * rely exclusively on WooCommerce's globally unique SKU field.
 */
function rosa_preview_product_reference($product): string {
    if (! $product instanceof WC_Product) {
        return '';
    }

    $reference = trim((string) get_post_meta($product->get_id(), '_rosa_primary_code', true));
    if ($reference !== '') {
        return $reference;
    }

    return trim((string) $product->get_sku());
}
function rosa_preview_pair_url(?int $postId = null): string {
    $id = $postId ?? get_the_ID();
    if ($id > 0 && get_post_type($id) === 'rosa_announcement') {
        $slug = (string) get_post_field('post_name', $id);
        $targetLocale = rosa_preview_locale($id) === 'ar' ? 'en' : 'ar';
        return home_url(($targetLocale === 'ar' ? '/ar/news/' : '/news/') . rawurlencode($slug) . '/');
    }
    if ($id > 0 && get_post_type($id) === 'product') {
        return rosa_preview_product_url($id, rosa_preview_locale($id) === 'ar' ? 'en' : 'ar');
    }
    $pair = (int) get_post_meta($id, ROSA_PREVIEW_PAIR_META, true);
    return $pair > 0 ? get_permalink($pair) : home_url(rosa_preview_locale($id) === 'ar' ? '/' : '/ar/');
}
function rosa_preview_media_id(string $key): int {
    $media = get_option(ROSA_PREVIEW_MEDIA_OPTION, []);
    return is_array($media) && isset($media[$key]) ? max(0, (int) $media[$key]) : 0;
}
function rosa_preview_is_safe_media_id(int $imageId): bool {
    if ($imageId <= 0) {
        return false;
    }
    if (! function_exists('get_post_meta')) {
        return true;
    }

    $source = (string) get_post_meta($imageId, '_rosa_preview_source_path', true);
    $source = ltrim(str_replace('\\', '/', trim($source)), '/');
    if ($source === '') {
        return true;
    }

    $blocked = [
        'apps/web/public/media/editorial/home-hero-surgical-instruments.jpg',
        'apps/web/public/media/editorial/about-procurement.jpg',
        'apps/web/public/media/editorial/about-hospitals.jpg',
        'apps/web/public/media/editorial/about-international-buyers.webp',
        'apps/web/public/media/editorial/procurement-support.jpg',
        'apps/web/public/media/editorial/home-hero/client-v5/hero-03-mobile.webp',
        'apps/web/public/media/editorial/home-hero/client-v5/hero-04-desktop.webp',
        'apps/web/public/media/editorial/home-hero/client-v5/hero-04-mobile.webp',
    ];
    if (in_array($source, $blocked, true)) {
        return false;
    }

    return ! str_starts_with($source, 'apps/web/public/media/editorial/home-specialties/');
}
/**
 * @return array{url:string,srcset:string,width:int,height:int}
 */
function rosa_preview_attachment_image_data(int $imageId, string $size = 'full'): array {
    $empty = ['url' => '', 'srcset' => '', 'width' => 0, 'height' => 0];
    if ($imageId <= 0 || ! rosa_preview_is_safe_media_id($imageId)
        || ! function_exists('wp_get_attachment_image_src')) {
        return $empty;
    }

    $image = wp_get_attachment_image_src($imageId, $size);
    if (! is_array($image) || ! isset($image[0])) {
        return $empty;
    }

    return [
        'url' => (string) $image[0],
        'srcset' => function_exists('wp_get_attachment_image_srcset')
            ? (string) (wp_get_attachment_image_srcset($imageId, $size) ?: '')
            : '',
        'width' => max(0, (int) ($image[1] ?? 0)),
        'height' => max(0, (int) ($image[2] ?? 0)),
    ];
}

function rosa_preview_reference_hero_url(int $slide, string $kind = 'desktop', string $format = 'webp'): string {
    $slide = min(4, max(1, $slide));
    $kind = $kind === 'mobile' ? 'mobile' : 'desktop';
    $format = in_array($format, ['webp', 'avif'], true) ? $format : 'webp';
    if ($kind === 'mobile') {
        $format = 'webp';
    }
    if (! function_exists('get_stylesheet_directory_uri')) {
        return '';
    }
    if ($slide === 3 && $kind === 'mobile') {
        return trailingslashit(get_stylesheet_directory_uri()) . 'assets/media/curated/about-instrument-still-life-generated.webp';
    }
    if ($slide === 4) {
        return $format === 'avif'
            ? ''
            : trailingslashit(get_stylesheet_directory_uri()) . 'assets/media/curated/about-catalogue-reference-generated.webp';
    }
    $file = sprintf(
        'assets/media/home-hero/client-v5/hero-%02d-%s.%s',
        $slide,
        $kind,
        $format
    );
    return trailingslashit(get_stylesheet_directory_uri()) . $file;
}
function rosa_preview_curated_media_candidates(string $slot): array {
    $media = [
        'home-hero-01-desktop' => ['assets/media/curated/home-hero-01.webp'],
        'home-hero-01-mobile' => ['assets/media/curated/home-hero-01.webp'],
        'home-hero-02-desktop' => ['assets/media/curated/home-who-01.webp'],
        'home-hero-02-mobile' => ['assets/media/curated/home-who-01.webp'],
        'home-hero-03-desktop' => ['assets/media/curated/home-feature-01.webp'],
        'home-hero-03-mobile' => ['assets/media/curated/home-feature-01.webp'],
        'home-hero-04-desktop' => ['assets/media/curated/home-why-01.webp'],
        'home-hero-04-mobile' => ['assets/media/curated/home-why-01.webp'],
        'home-specialty-plastic-surgery' => ['assets/media/home-hero/v1/home-hero-01-desktop.webp'],
        'home-specialty-orthopedics' => ['assets/media/curated/home-evidence-01.jpg'],
        'home-specialty-maxillofacial' => ['assets/media/curated/home-evidence-01.jpg'],
        'home-specialty-orthodontics' => ['assets/media/curated/home-promo-04.jpg'],
        'home-specialty-spine' => ['assets/media/home-hero/v1/home-hero-04-desktop.webp'],
        'home-securing-confidence' => ['assets/media/curated/prefooter-person-01.webp'],
    ];

    return $media[$slot] ?? [];
}

function rosa_preview_curated_media_url(string $slot): string {
    if (! function_exists('get_stylesheet_directory') || ! function_exists('get_stylesheet_directory_uri')) {
        return '';
    }

    $themeDir = trailingslashit(get_stylesheet_directory());
    $themeUri = trailingslashit(get_stylesheet_directory_uri());

    foreach (rosa_preview_curated_media_candidates($slot) as $path) {
        $relative = ltrim((string) $path, '/');
        if ($relative !== '' && is_file($themeDir . $relative)) {
            return $themeUri . $relative;
        }
    }

    return '';
}
function rosa_preview_normalize_brand_copy(string $copy, string $locale): string {
    if ($locale !== 'ar' || $copy === '') {
        return $copy;
    }

    $copy = str_replace('روزا', 'روسا', $copy);
    $normalized = preg_replace_callback(
        '/(?<![\p{L}\p{N}_@.\/+\-])rosa(?:\s+medical)?(?![\p{L}\p{N}_@.\/-])/iu',
        static function (array $matches): string {
            return preg_match('/\s+medical$/iu', $matches[0]) === 1 ? 'روسا الطبية' : 'روسا';
        },
        $copy
    );

    return is_string($normalized) ? $normalized : $copy;
}
function rosa_preview_is_brand_label(string $copy, string $locale): bool {
    $copy = $locale === 'ar' ? rosa_preview_normalize_brand_copy($copy, 'ar') : $copy;
    $normalized = preg_replace('/[\p{Z}\s]+/u', ' ', trim($copy));
    $normalized = is_string($normalized) ? $normalized : trim($copy);

    if ($locale === 'ar') {
        return in_array($normalized, ['روسا', 'روسا الطبية', 'روسا ميديكال'], true);
    }

    return in_array(strtolower($normalized), ['rosa', 'rosa medical'], true);
}
function rosa_preview_copy(string $key, ?string $locale = null): string {
    $locale = $locale === 'ar' ? 'ar' : ($locale === 'en' ? 'en' : rosa_preview_locale());
    $copy = [
        'en' => [
            'request_quote' => 'Request a quote',
            'hero_eyebrow' => 'Rosa Medical',
            'hero_title' => 'Surgical instruments for professional procurement.',
            'hero_body' => 'Explore Rosa instrument families and contact our team for catalogue and quotation support.',
            'who_eyebrow' => 'Who we are',
            'who_title' => 'A focused medical-instrument supply partner.',
            'why_title' => 'Support built around instrument procurement',
            'contact_title' => 'Get in touch and let us know how we can help.',
            'price_request' => 'Price on request',
            'view_details' => 'View details',
            'browse_products' => 'Browse products',
            'contact_us' => 'Contact us',
            'catalogue_support' => 'Catalogue support',
            'quotation_support' => 'Quotation support',
        ],
        'ar' => [
            'request_quote' => 'اطلب عرض سعر',
            'hero_eyebrow' => 'روسا الطبية',
            'hero_title' => 'أدوات جراحية مخصصة لاحتياجات التوريد المهني.',
            'hero_body' => 'استكشف فئات أدوات روسا وتواصل مع فريقنا للحصول على الكتالوج ودعم عروض الأسعار.',
            'who_eyebrow' => 'من نحن',
            'who_title' => 'شريك متخصص في توريد الأدوات الطبية.',
            'why_title' => 'دعم يركز على احتياجات توريد الأدوات',
            'contact_title' => 'تواصل معنا وأخبرنا كيف يمكننا مساعدتك.',
            'price_request' => 'السعر عند الطلب',
            'view_details' => 'عرض التفاصيل',
            'browse_products' => 'تصفح المنتجات',
            'contact_us' => 'اتصل بنا',
            'catalogue_support' => 'دعم الكتالوج',
            'quotation_support' => 'دعم عروض الأسعار',
        ],
    ];
    return rosa_preview_normalize_brand_copy($copy[$locale][$key] ?? '', $locale);
}
function rosa_preview_content(string $section, string $key, ?string $locale = null, string $legacyDefault = ''): string {
    $resolved = $locale === 'ar' ? 'ar' : ($locale === 'en' ? 'en' : rosa_preview_locale());
    $copy = function_exists('rosa_content_value')
        ? rosa_content_value($section, $key, $resolved, $legacyDefault)
        : $legacyDefault;
    return rosa_preview_normalize_brand_copy((string) $copy, $resolved);
}
function rosa_preview_section_value(array $args, string $section, string $key, string $locale, string $fallback): string {
    $content = isset($args['content']) && is_array($args['content']) ? $args['content'] : [];
    if (array_key_exists($key, $content) && is_scalar($content[$key])) {
        return rosa_preview_normalize_brand_copy((string) $content[$key], $locale);
    }
    return rosa_preview_content($section, $key, $locale, $fallback);
}
function rosa_preview_section_media_id(array $args, string $settingKey, string $legacySlot): int {
    $media = isset($args['media']) && is_array($args['media']) ? $args['media'] : [];
    $value = $media[$settingKey] ?? null;
    $imageId = 0;
    if (is_array($value) && isset($value['id'])) {
        $imageId = max(0, (int) $value['id']);
    } elseif (is_scalar($value)) {
        $imageId = max(0, (int) $value);
    } else {
        $imageId = rosa_preview_media_id($legacySlot);
    }
    return rosa_preview_is_safe_media_id($imageId) ? $imageId : 0;
}
function rosa_preview_price_label(?string $locale = null): string {
    $resolved = $locale === 'ar' ? 'ar' : ($locale === 'en' ? 'en' : rosa_preview_locale());
    return rosa_preview_content('site', 'price_request', $resolved, rosa_preview_copy('price_request', $resolved));
}
function rosa_preview_business_value(string $key, ?string $locale = null): string {
    $locale = $locale === 'ar' ? 'ar' : ($locale === 'en' ? 'en' : rosa_preview_locale());
    if ($key === 'address' && $locale === 'ar') {
        $localized = rosa_theme_business_value('address_ar');
        if ($localized !== '') {
            return $localized;
        }
    }
    return rosa_theme_business_value($key);
}
function rosa_preview_family_label(string $label, ?string $locale = null): string {
    $locale = $locale === 'ar' ? 'ar' : ($locale === 'en' ? 'en' : rosa_preview_locale());
    if ($locale !== 'ar') {
        return $label;
    }
    $labels = [
        'Knives' => 'السكاكين',
        'Scissors' => 'المقصات',
        'Punches' => 'المثاقب',
        'Chisels' => 'الأزاميل',
        'Cutters' => 'القواطع',
    ];
    return $labels[$label] ?? $label;
}
