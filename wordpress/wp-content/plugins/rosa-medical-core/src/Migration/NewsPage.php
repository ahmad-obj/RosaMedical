<?php

declare(strict_types=1);

namespace RosaMedical\Core\Migration;

/**
 * Provides the public bilingual News destination used by the primary nav.
 *
 * Only pages that do not already exist are created. This keeps the route
 * available for the owner while leaving an authored News page untouched.
 */
final class NewsPage
{
    public const OPTION = 'rosa_news_page_version';
    public const VERSION = '1';
    private const TEMPLATE = 'page-templates/client-preview-news.php';
    private const LOCALE_META = '_rosa_preview_locale';
    private const PAIR_META = '_rosa_preview_pair_id';

    public static function register(): void
    {
        add_action('init', [self::class, 'migrate'], 27);
    }

    public static function migrate(): void
    {
        if ((string) get_option(self::OPTION, '') === self::VERSION) {
            return;
        }

        $english = self::ensurePage('news', 0, 'en', 'News');
        $arabicParent = get_page_by_path('ar', OBJECT, 'page');
        $arabic = self::ensurePage(
            'news',
            $arabicParent instanceof \WP_Post ? (int) $arabicParent->ID : 0,
            'ar',
            'الأخبار'
        );

        if ($english instanceof \WP_Post && $arabic instanceof \WP_Post) {
            update_post_meta((int) $english->ID, self::PAIR_META, (int) $arabic->ID);
            update_post_meta((int) $arabic->ID, self::PAIR_META, (int) $english->ID);
        }

        update_option(self::OPTION, self::VERSION, false);
    }

    private static function ensurePage(string $slug, int $parentId, string $locale, string $title): ?\WP_Post
    {
        if ($locale === 'ar' && $parentId <= 0) {
            return null;
        }
        $existing = $parentId > 0
            ? get_page_by_path(trim((string) get_page_uri($parentId), '/') . '/' . $slug, OBJECT, 'page')
            : get_page_by_path($slug, OBJECT, 'page');

        if ($existing instanceof \WP_Post) {
            return $existing;
        }

        $postId = wp_insert_post([
            'post_type' => 'page',
            'post_status' => 'publish',
            'post_title' => $title,
            'post_name' => $slug,
            'post_parent' => $parentId,
            'post_content' => '',
        ], true);
        if (is_wp_error($postId) || (int) $postId <= 0) {
            return null;
        }

        update_post_meta((int) $postId, '_wp_page_template', self::TEMPLATE);
        update_post_meta((int) $postId, self::LOCALE_META, $locale);
        return get_post((int) $postId) instanceof \WP_Post ? get_post((int) $postId) : null;
    }
}
