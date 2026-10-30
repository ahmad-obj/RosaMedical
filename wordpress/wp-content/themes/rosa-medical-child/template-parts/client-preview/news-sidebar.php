<?php
if (! defined('ABSPATH')) { exit; }

$sidebarArgs = isset($args) && is_array($args) ? $args : [];
$currentPost = $sidebarArgs['current_post'] ?? null;
if (! $currentPost instanceof WP_Post || $currentPost->post_type !== 'rosa_announcement') { return; }
$locale = ($sidebarArgs['locale'] ?? rosa_preview_locale()) === 'ar' ? 'ar' : 'en';
$isArabic = $locale === 'ar';
$heading = $isArabic ? 'تصفح الإعلانات' : 'Browse announcements';
$announcements = get_posts([
    'post_type' => 'rosa_announcement',
    'post_status' => 'publish',
    'posts_per_page' => 10,
    'orderby' => 'date',
    'order' => 'DESC',
    'no_found_rows' => true,
]);
if (! array_filter($announcements, static fn(WP_Post $post): bool => (int) $post->ID === (int) $currentPost->ID)) {
    $announcements[] = $currentPost;
}
$countLabel = $isArabic ? 'إعلانات' : (count($announcements) === 1 ? 'announcement' : 'announcements');
?>
<aside class="rosa-news-sidebar" aria-label="<?php echo esc_attr($heading); ?>">
    <details class="rosa-news-sidebar__disclosure" open>
        <summary class="rosa-news-sidebar__summary">
            <span class="rosa-news-sidebar__heading"><?php echo esc_html($heading); ?></span>
            <span class="rosa-news-sidebar__count"><?php echo esc_html(number_format_i18n(count($announcements)) . ' ' . $countLabel); ?></span>
        </summary>
        <nav class="rosa-news-sidebar__nav" aria-label="<?php echo esc_attr($heading); ?>">
            <ul class="rosa-news-sidebar__list">
                <?php foreach ($announcements as $announcement) :
                    $isCurrent = (int) $announcement->ID === (int) $currentPost->ID;
                    $url = class_exists(\RosaMedical\Core\News\AnnouncementPostType::class)
                        ? \RosaMedical\Core\News\AnnouncementPostType::localizedUrl($announcement, $locale)
                        : get_permalink($announcement);
                    $title = class_exists(\RosaMedical\Core\News\AnnouncementPostType::class)
                        ? \RosaMedical\Core\News\AnnouncementPostType::title($announcement, $locale)
                        : get_the_title($announcement);
                    $title = rosa_preview_normalize_brand_copy((string) $title, $locale);
                    $date = get_the_date('j F Y', $announcement);
                    if ($isArabic) {
                        $date = strtr($date, [
                            'January' => 'يناير', 'February' => 'فبراير', 'March' => 'مارس', 'April' => 'أبريل',
                            'May' => 'مايو', 'June' => 'يونيو', 'July' => 'يوليو', 'August' => 'أغسطس',
                            'September' => 'سبتمبر', 'October' => 'أكتوبر', 'November' => 'نوفمبر', 'December' => 'ديسمبر',
                        ]);
                    }
                ?>
                    <li class="rosa-news-sidebar__item<?php echo $isCurrent ? ' is-current' : ''; ?>">
                        <a class="rosa-news-sidebar__link" href="<?php echo esc_url($url); ?>"<?php echo $isCurrent ? ' aria-current="page"' : ''; ?>>
                            <span class="rosa-news-sidebar__date"><time dir="<?php echo esc_attr($isArabic ? 'rtl' : 'ltr'); ?>" datetime="<?php echo esc_attr(get_the_date('c', $announcement)); ?>"><?php echo esc_html($date); ?></time></span>
                            <span class="rosa-news-sidebar__title"><?php echo esc_html($title); ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </details>
</aside>
