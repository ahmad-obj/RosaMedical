<?php
if (! defined('ABSPATH') && PHP_SAPI !== 'cli') { exit; }
function rosa_preview_nav_items(?string $locale = null): array {
    $locale = $locale === 'ar' ? 'ar' : ($locale === 'en' ? 'en' : rosa_preview_locale());
    $defaults = $locale === 'ar'
        ? ['الرئيسية', 'من نحن', 'المنتجات', 'اتصل بنا', 'الأخبار']
        : ['Home', 'About us', 'Products', 'Contact us', 'News'];
    $keys = ['nav_home', 'nav_about', 'nav_shop', 'nav_contact', 'nav_news'];
    $labels = array_map(
        static fn(string $key, string $fallback): string => rosa_preview_content('site', $key, $locale, $fallback),
        $keys,
        $defaults
    );
    $paths = $locale === 'ar'
        ? ['/ar/', '/ar/about/', '/ar/shop/', '/ar/contact/', '/ar/news/']
        : ['/', '/about/', '/shop/', '/contact/', '/news/'];
    $active = rosa_preview_active_nav_key();
    $items = array_map(
        static fn(string $label, string $path, string $key): array => [
            'label' => $label,
            'url' => home_url($path),
            'key' => $key,
            'current' => $key === $active,
            'children' => [],
        ],
        $labels,
        $paths,
        ['home', 'about', 'shop', 'contact', 'news']
    );

    return $items;
}

function rosa_preview_active_nav_key(): string {
    if (function_exists('rosa_is_quote_request_route') && rosa_is_quote_request_route()) {
        // The quotation workflow remains available from the header and cards,
        // but it is no longer a primary navigation destination.
        return '';
    }
    if (function_exists('is_product') && (is_product() || is_shop() || is_product_category() || is_product_tag())) {
        return 'shop';
    }
    if (function_exists('is_singular') && is_singular('rosa_announcement')) {
        return 'news';
    }
    if (function_exists('is_front_page') && is_front_page()) {
        return 'home';
    }
    $path = isset($_SERVER['REQUEST_URI']) ? (string) parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH) : '';
    $path = trim($path, '/');
    $path = preg_replace('#^ar/?#', '', $path) ?? '';
    return match (true) {
        str_starts_with($path, 'news/') => 'news',
        str_starts_with($path, 'ar/news/') => 'news',
        '' => 'home',
        $path === 'about' => 'about',
        $path === 'shop' => 'shop',
        $path === 'news' => 'news',
        default => 'contact',
    };
}

require_once __DIR__ . '/quote-request.php';
