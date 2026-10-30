<?php
if (! defined('ABSPATH')) { exit; }

$sectionArgs = isset($args) && is_array($args) ? $args : [];
$locale = ($sectionArgs['locale'] ?? rosa_preview_locale()) === 'ar' ? 'ar' : 'en';
$isArabic = $locale === 'ar';
$copy = static fn(string $key, string $en, string $ar): string => rosa_preview_content('news', $key, $locale, $isArabic ? $ar : $en);
$pageTitle = $copy('page_title', 'Announcements', 'الإعلانات');
if (in_array(trim($pageTitle), ['News', 'الأخبار'], true)) {
    $pageTitle = $isArabic ? 'الإعلانات' : 'Announcements';
}
$pageBody = $copy(
    'page_body',
    'Product and company updates, shared clearly for our customers and partners.',
    'آخر تحديثات المنتجات وأعمال روسا الطبية لعملائنا وشركائنا.'
);
$announcements = get_posts([
    'post_type' => 'rosa_announcement',
    'post_status' => 'publish',
    'posts_per_page' => 7,
    'orderby' => 'date',
    'order' => 'DESC',
    'no_found_rows' => true,
]);
?>
<section class="rosa-news-page" data-rosa-news-page aria-labelledby="rosa-news-page-title">
    <div class="rosa-preview-rail rosa-news-page__inner">
        <header class="rosa-news-page__intro">
            <h1 id="rosa-news-page-title"><?php echo esc_html($pageTitle); ?></h1>
            <p><?php echo esc_html($pageBody); ?></p>
        </header>
        <?php if ($announcements === []) : ?>
            <div class="rosa-news-page__empty">
                <span class="rosa-news-page__mark" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M5 5.5h14v13H5zM8 9h8M8 12h8M8 15h5"/></svg></span>
                <h2><?php echo esc_html($copy('empty_title', 'No announcements yet', 'لا توجد إعلانات بعد')); ?></h2>
                <p><?php echo esc_html($copy('empty_body', 'We will share new Rosa Medical announcements on this page.', 'سنشارك إعلانات روسا الطبية الجديدة في هذه الصفحة.')); ?></p>
            </div>
        <?php else :
            $featured = array_shift($announcements);
            get_template_part('template-parts/client-preview/news-article', null, [
                'post' => $featured,
                'locale' => $locale,
                'featured' => true,
            ]);
            if ($announcements !== []) : ?>
                <div class="rosa-news-page__archive" aria-labelledby="rosa-news-archive-title">
                    <div class="rosa-news-page__section-heading">
                        <h2 id="rosa-news-archive-title"><?php echo esc_html($copy('archive_title', 'Earlier announcements', 'إعلانات سابقة')); ?></h2>
                    </div>
                    <div class="rosa-news-page__grid">
                        <?php foreach ($announcements as $announcement) :
                            get_template_part('template-parts/client-preview/news-article', null, [
                                'post' => $announcement,
                                'locale' => $locale,
                                'featured' => false,
                            ]);
                        endforeach; ?>
                    </div>
                </div>
            <?php endif;
        endif; ?>
    </div>
</section>
