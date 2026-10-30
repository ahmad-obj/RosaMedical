<?php
declare(strict_types=1);

namespace {
    define('OBJECT', 'OBJECT');

    final class WP_Post
    {
        public function __construct(
            public int $ID,
            public string $post_type = 'page',
            public string $post_name = '',
            public string $post_content = ''
        ) {
        }
    }

    $GLOBALS['news_page_test_options'] = ['rosa_news_page_version' => '1'];
    $GLOBALS['news_page_test_posts'] = [
        5 => new WP_Post(5, 'page', 'news', 'Owner-written English page content'),
        6 => new WP_Post(6, 'page', 'ar', 'Arabic parent content'),
        7 => new WP_Post(7, 'page', 'news', 'محتوى الصفحة العربية الذي كتبه المالك'),
    ];
    $GLOBALS['news_page_test_paths'] = ['news' => 5, 'ar' => 6, 'ar/news' => 7];
    $GLOBALS['news_page_test_meta'] = [];

    function get_option(string $key, mixed $default = false): mixed
    {
        return $GLOBALS['news_page_test_options'][$key] ?? $default;
    }

    function update_option(string $key, mixed $value, mixed $autoload = null): bool
    {
        $GLOBALS['news_page_test_options'][$key] = $value;
        return true;
    }

    function get_page_by_path(string $path, mixed $output = OBJECT, string $postType = 'page'): ?WP_Post
    {
        $id = $GLOBALS['news_page_test_paths'][$path] ?? 0;
        $post = $GLOBALS['news_page_test_posts'][$id] ?? null;
        return $post instanceof WP_Post && $post->post_type === $postType ? $post : null;
    }

    function get_page_uri(int $postId): string
    {
        return $postId === 6 ? 'ar' : '';
    }

    function update_post_meta(int $postId, string $key, mixed $value): bool
    {
        $GLOBALS['news_page_test_meta'][$postId][$key] = $value;
        return true;
    }

    function wp_insert_post(array $postarr, bool $wpError = false): int
    {
        throw new \RuntimeException('The migration should reuse the existing bilingual News pages.');
    }

    function is_wp_error(mixed $value): bool
    {
        return false;
    }
}

namespace {
    require_once __DIR__ . '/../../wp-content/plugins/rosa-medical-core/src/Migration/NewsPage.php';
    \RosaMedical\Core\Migration\NewsPage::migrate();

    $meta = $GLOBALS['news_page_test_meta'];
    if (($meta[5]['_wp_page_template'] ?? '') !== 'page-templates/client-preview-news.php'
        || ($meta[7]['_wp_page_template'] ?? '') !== 'page-templates/client-preview-news.php') {
        throw new \RuntimeException('Existing English and Arabic News pages must use the announcement template.');
    }
    if (($meta[5]['_rosa_preview_locale'] ?? '') !== 'en' || ($meta[7]['_rosa_preview_locale'] ?? '') !== 'ar') {
        throw new \RuntimeException('Existing News pages must retain their correct locale metadata.');
    }
    if (($meta[5]['_rosa_preview_pair_id'] ?? 0) !== 7 || ($meta[7]['_rosa_preview_pair_id'] ?? 0) !== 5) {
        throw new \RuntimeException('Existing English and Arabic News pages must remain paired.');
    }
    if ($GLOBALS['news_page_test_posts'][5]->post_content !== 'Owner-written English page content'
        || $GLOBALS['news_page_test_posts'][7]->post_content !== 'محتوى الصفحة العربية الذي كتبه المالك') {
        throw new \RuntimeException('The migration must preserve authored page content.');
    }
    if (($GLOBALS['news_page_test_options']['rosa_news_page_version'] ?? '') !== '2') {
        throw new \RuntimeException('The News page migration version should be advanced.');
    }

    echo "PASS: existing bilingual News pages are templated and paired without replacing their content\n";
}
