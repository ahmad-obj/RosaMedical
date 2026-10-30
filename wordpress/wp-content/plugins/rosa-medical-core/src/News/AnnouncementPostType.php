<?php

declare(strict_types=1);

namespace RosaMedical\Core\News;

/**
 * Lightweight bilingual announcement content type for the owner-managed News
 * page. English uses the native WordPress title/editor/excerpt; Arabic copy
 * and up to three optional download resources live in a protected metabox.
 */
final class AnnouncementPostType
{
    public const POST_TYPE = 'rosa_announcement';
    public const LOCALE_QUERY = 'rosa_news_locale';
    private const REWRITE_VERSION = '1';
    private const META_NONCE = 'rosa_announcement_meta_nonce';
    private const META_ACTION = 'rosa_save_announcement_meta';

    public static function register(): void
    {
        add_action('init', [self::class, 'registerPostType'], 5);
        add_action('init', [self::class, 'registerRoutes'], 6);
        add_filter('query_vars', [self::class, 'queryVars']);
        add_filter('post_type_link', [self::class, 'postTypeLink'], 10, 2);
        add_filter('document_title_parts', [self::class, 'documentTitle']);
        add_filter('template_include', [self::class, 'templateInclude'], 99);
        add_filter('redirect_canonical', [self::class, 'disableArabicCanonical'], 10, 2);
        add_action('add_meta_boxes', [self::class, 'addMetaBox']);
        add_action('save_post_' . self::POST_TYPE, [self::class, 'saveMeta'], 10, 2);
    }

    public static function registerPostType(): void
    {
        register_post_type(self::POST_TYPE, [
            'labels' => [
                'name' => __('News', 'rosa-medical'),
                'singular_name' => __('Announcement', 'rosa-medical'),
                'add_new' => __('Add announcement', 'rosa-medical'),
                'add_new_item' => __('Add announcement', 'rosa-medical'),
                'edit_item' => __('Edit announcement', 'rosa-medical'),
                'new_item' => __('New announcement', 'rosa-medical'),
                'view_item' => __('View announcement', 'rosa-medical'),
                'search_items' => __('Search announcements', 'rosa-medical'),
                'not_found' => __('No announcements found.', 'rosa-medical'),
                'menu_name' => __('News', 'rosa-medical'),
            ],
            'public' => true,
            'publicly_queryable' => true,
            'show_ui' => true,
            'show_in_menu' => 'rosa-medical',
            'show_in_rest' => true,
            'menu_icon' => 'dashicons-megaphone',
            'capability_type' => 'post',
            'map_meta_cap' => true,
            'supports' => ['title', 'editor', 'excerpt', 'thumbnail', 'revisions'],
            'has_archive' => false,
            'rewrite' => ['slug' => 'news', 'with_front' => false],
            'query_var' => true,
        ]);
    }

    public static function registerRoutes(): void
    {
        add_rewrite_rule(
            '^ar/news/([^/]+)/?$',
            'index.php?post_type=' . self::POST_TYPE . '&name=$matches[1]&' . self::LOCALE_QUERY . '=ar',
            'top'
        );
        add_rewrite_rule(
            '^news/([^/]+)/?$',
            'index.php?post_type=' . self::POST_TYPE . '&name=$matches[1]',
            'top'
        );

        if ((string) get_option('rosa_news_rewrite_version', '') !== self::REWRITE_VERSION) {
            flush_rewrite_rules(false);
            update_option('rosa_news_rewrite_version', self::REWRITE_VERSION, false);
        }
    }

    /** @param list<string> $vars */
    public static function queryVars(array $vars): array
    {
        if (! in_array(self::LOCALE_QUERY, $vars, true)) {
            $vars[] = self::LOCALE_QUERY;
        }
        return $vars;
    }

    public static function postTypeLink(string $url, \WP_Post $post): string
    {
        if ($post->post_type !== self::POST_TYPE) {
            return $url;
        }
        return home_url('/news/' . rawurlencode((string) $post->post_name) . '/');
    }

    public static function templateInclude(string $template): string
    {
        if (! function_exists('is_singular') || ! is_singular(self::POST_TYPE)) {
            return $template;
        }
        $candidate = get_stylesheet_directory() . '/single-rosa_announcement.php';
        return is_readable($candidate) ? $candidate : $template;
    }

    public static function disableArabicCanonical($redirect, $requested)
    {
        if ((string) get_query_var(self::LOCALE_QUERY) === 'ar' && is_singular(self::POST_TYPE)) {
            return false;
        }
        return $redirect;
    }

    /** @param array<string,string> $parts */
    public static function documentTitle(array $parts): array
    {
        if (! is_singular(self::POST_TYPE)) {
            return $parts;
        }
        $post = get_queried_object();
        if (! $post instanceof \WP_Post) {
            return $parts;
        }
        $locale = (string) get_query_var(self::LOCALE_QUERY) === 'ar' ? 'ar' : 'en';
        $parts['title'] = self::title($post, $locale);
        return $parts;
    }

    public static function addMetaBox(): void
    {
        add_meta_box(
            'rosa-announcement-localization',
            __('Arabic copy & downloadable resources', 'rosa-medical'),
            [self::class, 'renderMetaBox'],
            self::POST_TYPE,
            'normal',
            'high'
        );
    }

    public static function renderMetaBox(\WP_Post $post): void
    {
        wp_nonce_field(self::META_ACTION, self::META_NONCE);
        $title = (string) get_post_meta($post->ID, '_rosa_news_title_ar', true);
        $excerpt = (string) get_post_meta($post->ID, '_rosa_news_excerpt_ar', true);
        $body = (string) get_post_meta($post->ID, '_rosa_news_body_ar', true);
        ?>
        <p class="description"><?php esc_html_e('Write the English announcement in the standard fields above. Add Arabic copy here; if Arabic fields are empty, the English content is used as a safe fallback.', 'rosa-medical'); ?></p>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="rosa-news-title-ar"><?php esc_html_e('Arabic title', 'rosa-medical'); ?></label></th>
                <td><input class="large-text" id="rosa-news-title-ar" name="rosa_news_title_ar" dir="rtl" type="text" value="<?php echo esc_attr($title); ?>"></td>
            </tr>
            <tr>
                <th scope="row"><label for="rosa-news-excerpt-ar"><?php esc_html_e('Arabic summary', 'rosa-medical'); ?></label></th>
                <td><textarea class="large-text" id="rosa-news-excerpt-ar" name="rosa_news_excerpt_ar" dir="rtl" rows="3"><?php echo esc_textarea($excerpt); ?></textarea></td>
            </tr>
            <tr>
                <th scope="row"><label for="rosa-news-body-ar"><?php esc_html_e('Arabic announcement body', 'rosa-medical'); ?></label></th>
                <td><textarea class="large-text" id="rosa-news-body-ar" name="rosa_news_body_ar" dir="rtl" rows="8"><?php echo esc_textarea($body); ?></textarea></td>
            </tr>
        </table>
        <h3><?php esc_html_e('Optional downloads', 'rosa-medical'); ?></h3>
        <p class="description"><?php esc_html_e('Add up to three PDF or resource links. Use the Featured Image panel for the announcement image.', 'rosa-medical'); ?></p>
        <table class="widefat striped" role="presentation">
            <thead><tr><th><?php esc_html_e('URL', 'rosa-medical'); ?></th><th><?php esc_html_e('English label', 'rosa-medical'); ?></th><th><?php esc_html_e('Arabic label', 'rosa-medical'); ?></th></tr></thead>
            <tbody>
            <?php for ($index = 1; $index <= 3; $index++) :
                $url = (string) get_post_meta($post->ID, '_rosa_news_download_url_' . $index, true);
                $labelEn = (string) get_post_meta($post->ID, '_rosa_news_download_label_en_' . $index, true);
                $labelAr = (string) get_post_meta($post->ID, '_rosa_news_download_label_ar_' . $index, true);
            ?>
                <tr>
                    <td><input class="widefat" name="rosa_news_download_url_<?php echo esc_attr((string) $index); ?>" type="url" value="<?php echo esc_attr($url); ?>" placeholder="https://..."></td>
                    <td><input class="widefat" name="rosa_news_download_label_en_<?php echo esc_attr((string) $index); ?>" type="text" value="<?php echo esc_attr($labelEn); ?>" placeholder="Download PDF"></td>
                    <td><input class="widefat" name="rosa_news_download_label_ar_<?php echo esc_attr((string) $index); ?>" dir="rtl" type="text" value="<?php echo esc_attr($labelAr); ?>" placeholder="تنزيل الملف"></td>
                </tr>
            <?php endfor; ?>
            </tbody>
        </table>
        <?php
    }

    public static function saveMeta(int $postId, \WP_Post $post): void
    {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (wp_is_post_revision($postId)) return;
        if (! isset($_POST[self::META_NONCE]) || ! wp_verify_nonce((string) $_POST[self::META_NONCE], self::META_ACTION)) return;
        if (! current_user_can('edit_post', $postId)) return;

        $fields = [
            '_rosa_news_title_ar' => ['rosa_news_title_ar', 'text'],
            '_rosa_news_excerpt_ar' => ['rosa_news_excerpt_ar', 'textarea'],
            '_rosa_news_body_ar' => ['rosa_news_body_ar', 'html'],
        ];
        foreach ($fields as $metaKey => [$inputKey, $type]) {
            $raw = isset($_POST[$inputKey]) ? (string) wp_unslash($_POST[$inputKey]) : '';
            $value = $type === 'html' ? wp_kses_post($raw) : ($type === 'textarea' ? sanitize_textarea_field($raw) : sanitize_text_field($raw));
            self::updateMeta($postId, $metaKey, $value);
        }

        for ($index = 1; $index <= 3; $index++) {
            $url = isset($_POST['rosa_news_download_url_' . $index]) ? esc_url_raw((string) wp_unslash($_POST['rosa_news_download_url_' . $index])) : '';
            $labelEn = isset($_POST['rosa_news_download_label_en_' . $index]) ? sanitize_text_field((string) wp_unslash($_POST['rosa_news_download_label_en_' . $index])) : '';
            $labelAr = isset($_POST['rosa_news_download_label_ar_' . $index]) ? sanitize_text_field((string) wp_unslash($_POST['rosa_news_download_label_ar_' . $index])) : '';
            self::updateMeta($postId, '_rosa_news_download_url_' . $index, $url);
            self::updateMeta($postId, '_rosa_news_download_label_en_' . $index, $labelEn);
            self::updateMeta($postId, '_rosa_news_download_label_ar_' . $index, $labelAr);
        }
    }

    public static function title(\WP_Post $post, string $locale): string
    {
        if ($locale === 'ar') {
            $arabic = trim((string) get_post_meta($post->ID, '_rosa_news_title_ar', true));
            if ($arabic !== '') return $arabic;
        }
        return get_the_title($post) ?: __('Announcement', 'rosa-medical');
    }

    public static function excerpt(\WP_Post $post, string $locale): string
    {
        if ($locale === 'ar') {
            $arabic = trim((string) get_post_meta($post->ID, '_rosa_news_excerpt_ar', true));
            if ($arabic !== '') return $arabic;
        }
        $excerpt = trim((string) $post->post_excerpt);
        if ($excerpt !== '') return wp_strip_all_tags($excerpt);
        return wp_trim_words(wp_strip_all_tags((string) $post->post_content), 34, '…');
    }

    public static function body(\WP_Post $post, string $locale): string
    {
        if ($locale === 'ar') {
            $arabic = trim((string) get_post_meta($post->ID, '_rosa_news_body_ar', true));
            if ($arabic !== '') return $arabic;
        }
        return (string) $post->post_content;
    }

    /** @return list<array{url:string,label:string}> */
    public static function downloads(\WP_Post $post, string $locale): array
    {
        $downloads = [];
        for ($index = 1; $index <= 3; $index++) {
            $url = trim((string) get_post_meta($post->ID, '_rosa_news_download_url_' . $index, true));
            if ($url === '' || ! wp_http_validate_url($url)) continue;
            $label = $locale === 'ar'
                ? trim((string) get_post_meta($post->ID, '_rosa_news_download_label_ar_' . $index, true))
                : trim((string) get_post_meta($post->ID, '_rosa_news_download_label_en_' . $index, true));
            if ($label === '') $label = $locale === 'ar' ? 'تنزيل الملف' : 'Download resource';
            $downloads[] = ['url' => $url, 'label' => $label];
        }
        return $downloads;
    }

    public static function localizedUrl(\WP_Post $post, string $locale): string
    {
        $prefix = $locale === 'ar' ? '/ar/news/' : '/news/';
        return home_url($prefix . rawurlencode((string) $post->post_name) . '/');
    }

    private static function updateMeta(int $postId, string $key, string $value): void
    {
        if ($value === '') {
            delete_post_meta($postId, $key);
            return;
        }
        update_post_meta($postId, $key, $value);
    }
}
