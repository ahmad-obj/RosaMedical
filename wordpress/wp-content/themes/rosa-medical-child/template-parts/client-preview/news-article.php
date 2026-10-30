<?php
if (! defined('ABSPATH')) { exit; }

$articleArgs = isset($args) && is_array($args) ? $args : [];
$announcementPost = $articleArgs['post'] ?? null;
if (! $announcementPost instanceof WP_Post || $announcementPost->post_type !== 'rosa_announcement') { return; }
$locale = ($articleArgs['locale'] ?? rosa_preview_locale()) === 'ar' ? 'ar' : 'en';
$featured = ! empty($articleArgs['featured']);
$isDetail = ! empty($articleArgs['detail']);
$showBack = ! empty($articleArgs['show_back']);
$isArabic = $locale === 'ar';
$variant = $isDetail ? 'detail' : ($featured ? 'feature' : 'card');
$newsClass = [
    'detail' => 'rosa-news-detail',
    'feature' => 'rosa-news-feature',
    'card' => 'rosa-news-card',
][$variant];
$url = class_exists(\RosaMedical\Core\News\AnnouncementPostType::class)
    ? \RosaMedical\Core\News\AnnouncementPostType::localizedUrl($announcementPost, $locale)
    : get_permalink($announcementPost);
$title = class_exists(\RosaMedical\Core\News\AnnouncementPostType::class)
    ? \RosaMedical\Core\News\AnnouncementPostType::title($announcementPost, $locale)
    : get_the_title($announcementPost);
$excerpt = class_exists(\RosaMedical\Core\News\AnnouncementPostType::class)
    ? \RosaMedical\Core\News\AnnouncementPostType::excerpt($announcementPost, $locale)
    : wp_trim_words(wp_strip_all_tags($announcementPost->post_content), 36, '…');
$body = class_exists(\RosaMedical\Core\News\AnnouncementPostType::class)
    ? \RosaMedical\Core\News\AnnouncementPostType::body($announcementPost, $locale)
    : $announcementPost->post_content;
$downloads = class_exists(\RosaMedical\Core\News\AnnouncementPostType::class)
    ? \RosaMedical\Core\News\AnnouncementPostType::downloads($announcementPost, $locale)
    : [];
$date = get_the_date('j F Y', $announcementPost);
if ($isArabic) {
    $date = strtr($date, [
        'January' => 'يناير', 'February' => 'فبراير', 'March' => 'مارس', 'April' => 'أبريل',
        'May' => 'مايو', 'June' => 'يونيو', 'July' => 'يوليو', 'August' => 'أغسطس',
        'September' => 'سبتمبر', 'October' => 'أكتوبر', 'November' => 'نوفمبر', 'December' => 'ديسمبر',
    ]);
}
$title = rosa_preview_normalize_brand_copy((string) $title, $locale);
$excerpt = rosa_preview_normalize_brand_copy((string) $excerpt, $locale);
$body = rosa_preview_normalize_brand_copy((string) $body, $locale);
$excerpt = wp_trim_words(wp_strip_all_tags($excerpt), $isDetail ? 48 : ($featured ? 42 : 34), '…');
$downloads = array_map(static function (array $download) use ($locale): array {
    $download['label'] = rosa_preview_normalize_brand_copy((string) ($download['label'] ?? ''), $locale);
    return $download;
}, $downloads);

$thumbnailId = (int) get_post_thumbnail_id($announcementPost);
$image = '';
$imageCaption = '';
if ($thumbnailId > 0) {
    $imageAlt = trim((string) get_post_meta($thumbnailId, '_wp_attachment_image_alt', true));
    $imageAlt = $isArabic || $imageAlt === '' ? $title : $imageAlt;
    $image = wp_get_attachment_image($thumbnailId, $isDetail || $featured ? 'large' : 'medium_large', false, [
        'alt' => $imageAlt,
        'loading' => $featured || $isDetail ? 'eager' : 'lazy',
        'decoding' => 'async',
        'fetchpriority' => $featured || $isDetail ? 'high' : 'auto',
    ]);
    $imageCaption = trim((string) wp_get_attachment_caption($thumbnailId));
}
?>
<article class="<?php echo esc_attr($newsClass . ($image !== '' ? ' has-media' : '')); ?>" data-rosa-news-item data-rosa-news-mode="<?php echo esc_attr($variant); ?>">
    <?php if ($isDetail) : ?>
        <div class="rosa-news-detail__content">
            <p class="rosa-news-item__date"><time dir="<?php echo esc_attr($isArabic ? 'rtl' : 'ltr'); ?>" datetime="<?php echo esc_attr(get_the_date('c', $announcementPost)); ?>"><?php echo esc_html($date); ?></time></p>
            <h1><?php echo esc_html($title); ?></h1>
            <?php if ($excerpt !== '') : ?><p class="rosa-news-item__excerpt"><?php echo esc_html($excerpt); ?></p><?php endif; ?>
            <?php if ($image !== '') : ?>
                <figure class="rosa-news-detail__media">
                    <?php echo $image; ?>
                    <?php if ($imageCaption !== '') : ?><figcaption><?php echo esc_html($imageCaption); ?></figcaption><?php endif; ?>
                </figure>
            <?php endif; ?>
            <div class="rosa-news-item__body"><?php echo wp_kses_post(wpautop($body)); ?></div>
            <?php if ($downloads !== []) : ?>
                <div class="rosa-news-item__downloads" aria-label="<?php echo esc_attr($isArabic ? 'روابط التنزيل' : 'Download links'); ?>">
                    <?php foreach ($downloads as $download) : ?><a class="rosa-news-item__download" href="<?php echo esc_url($download['url']); ?>" target="_blank" rel="noopener noreferrer"><span><?php echo esc_html($download['label']); ?></span><span aria-hidden="true">↓</span></a><?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if ($showBack) : ?><a class="rosa-news-item__back" href="<?php echo esc_url(home_url($isArabic ? '/ar/news/' : '/news/')); ?>"><span aria-hidden="true"><?php echo esc_html($isArabic ? '→' : '←'); ?></span> <?php echo esc_html($isArabic ? 'العودة إلى الإعلانات' : 'Back to announcements'); ?></a><?php endif; ?>
        </div>
    <?php else : ?>
        <div class="<?php echo esc_attr($featured ? 'rosa-news-feature__content' : 'rosa-news-card__content'); ?>">
            <p class="rosa-news-item__date"><time dir="<?php echo esc_attr($isArabic ? 'rtl' : 'ltr'); ?>" datetime="<?php echo esc_attr(get_the_date('c', $announcementPost)); ?>"><?php echo esc_html($date); ?></time></p>
            <h2><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($title); ?></a></h2>
            <?php if ($excerpt !== '') : ?><p class="rosa-news-item__excerpt"><?php echo esc_html($excerpt); ?></p><?php endif; ?>
            <a class="<?php echo esc_attr($featured ? 'rosa-news-item__read rosa-news-item__read--feature' : 'rosa-news-item__read'); ?>" href="<?php echo esc_url($url); ?>">
                <?php echo esc_html($isArabic ? 'اقرأ الإعلان' : 'Read announcement'); ?>
                <span aria-hidden="true"><?php echo esc_html($isArabic ? '←' : '→'); ?></span>
            </a>
        </div>
        <?php if ($image !== '') : ?>
            <a class="<?php echo esc_attr($featured ? 'rosa-news-feature__media' : 'rosa-news-card__media'); ?>" href="<?php echo esc_url($url); ?>" aria-label="<?php echo esc_attr(($isArabic ? 'اقرأ الإعلان: ' : 'Read announcement: ') . $title); ?>">
                <?php echo $image; ?>
            </a>
        <?php endif; ?>
    <?php endif; ?>
</article>
