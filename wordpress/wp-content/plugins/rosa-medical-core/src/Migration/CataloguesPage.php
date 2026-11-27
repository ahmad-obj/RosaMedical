<?php

declare(strict_types=1);

namespace RosaMedical\Core\Migration;

/**
 * Provisions the public EN/AR Catalogues destinations without taking
 * ownership of pages a client may already have authored.
 */
final class CataloguesPage
{
    public const OPTION = 'rosa_catalogues_page_version';
    public const VERSION = '2';
    private const TEMPLATE = 'page-templates/client-preview-catalogues.php';
    private const LOCALE_META = '_rosa_preview_locale';

    public static function register(): void
    {
        add_action('init', [self::class, 'migrate'], 26);
        add_action('template_redirect', [self::class, 'redirectRetiredRoute'], 1);
    }

    public static function migrate(): void
    {
        if ((string) get_option(self::OPTION, '') === self::VERSION) {
            return;
        }

        $arabicParent = get_page_by_path('ar', OBJECT, 'page');
        self::retireGeneratedPage('catalogues', 0, 'en');
        self::retireGeneratedPage(
            'catalogues',
            $arabicParent instanceof \WP_Post ? (int) $arabicParent->ID : 0,
            'ar'
        );

        update_option(self::OPTION, self::VERSION, false);
    }

    public static function redirectRetiredRoute(): void
    {
        if (is_admin() || (function_exists('wp_doing_ajax') && wp_doing_ajax())) {
            return;
        }

        $requestPath = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        $homePath = rtrim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
        if ($homePath !== '' && $homePath !== '/' && strncmp($requestPath, $homePath . '/', strlen($homePath) + 1) === 0) {
            $requestPath = substr($requestPath, strlen($homePath));
        }

        $path = trim($requestPath, '/');
        if ($path === 'catalogues') {
            wp_safe_redirect(home_url('/shop/'), 301);
            exit;
        }
        if ($path === 'ar/catalogues') {
            wp_safe_redirect(home_url('/ar/shop/'), 301);
            exit;
        }
    }

    private static function retireGeneratedPage(string $slug, int $parentId, string $locale): void
    {
        $existing = $parentId > 0
            ? get_page_by_path(trim((string) get_page_uri($parentId), '/') . '/' . $slug, OBJECT, 'page')
            : get_page_by_path($slug, OBJECT, 'page');
        if (! $existing instanceof \WP_Post) {
            return;
        }

        $isOwnedTemplate = (string) get_page_template_slug((int) $existing->ID) === self::TEMPLATE;
        $isEmpty = trim((string) $existing->post_content) === '';
        $isOwnedLocale = (string) get_post_meta((int) $existing->ID, self::LOCALE_META, true) === $locale;
        if (! $isOwnedTemplate || ! $isEmpty || ! $isOwnedLocale) {
            return;
        }

        wp_update_post([
            'ID' => (int) $existing->ID,
            'post_status' => 'draft',
        ]);
    }
}
