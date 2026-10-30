<?php
if (! defined('ABSPATH')) { exit; }
$locale = function_exists('rosa_preview_locale') ? rosa_preview_locale() : 'en';
get_header();
?>
<section class="rosa-news-single" data-rosa-news-single aria-label="<?php echo esc_attr($locale === 'ar' ? 'الإعلانات' : 'Announcements'); ?>">
    <div class="rosa-preview-rail rosa-news-single__inner">
        <?php while (have_posts()) : the_post(); ?>
            <?php get_template_part('template-parts/client-preview/news-sidebar', null, [
                'current_post' => get_post(),
                'locale' => $locale,
            ]); ?>
            <?php get_template_part('template-parts/client-preview/news-article', null, [
                'post' => get_post(),
                'locale' => $locale,
                'detail' => true,
                'show_back' => true,
            ]); ?>
        <?php endwhile; ?>
    </div>
</section>
<?php get_footer(); ?>
