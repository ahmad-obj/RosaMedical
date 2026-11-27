<?php
if (! defined('ABSPATH')) { exit; }
$sectionArgs = isset($args) && is_array($args) ? $args : [];
$locale = (string) ($sectionArgs['locale'] ?? rosa_preview_locale());
$c = static fn(string $key, string $en, string $ar): string => rosa_preview_section_value($sectionArgs, 'about', $key, $locale, $locale === 'ar' ? $ar : $en);
$imageId = rosa_preview_section_media_id($sectionArgs, 'image', 'about_hospitals');
$eyebrow = $c('feature_eyebrow','ROSA','روسا');
?>
<section class="rosa-preview-about-feature" data-preview-feature-banner>
  <div class="rosa-preview-about-feature__media">
    <?php if ($imageId > 0) : ?>
      <?php echo wp_get_attachment_image($imageId, 'large'); ?>
    <?php else : ?>
      <?php get_template_part('template-parts/client-preview/media-slot', null, ['slot' => 'about-feature-instruments', 'label' => 'Rosa surgical instrument context', 'image_id' => 0]); ?>
    <?php endif; ?>
  </div>
  <div class="rosa-preview-rail rosa-preview-about-feature__content">
    <?php if (! rosa_preview_is_brand_label($eyebrow, $locale)) : ?><p class="rosa-preview-eyebrow rosa-preview-eyebrow--light"><?php echo esc_html($eyebrow); ?></p><?php endif; ?>
    <h2><?php echo esc_html($c('feature_title','Details matter here','التفاصيل مهمة هنا')); ?></h2>
    <p><?php echo esc_html($c('feature_body','A few millimetres, a different curve, or a different edge can completely change an instrument. That is why precision sits at the centre of how Rosa Medical presents and supplies its range.','بضعة مليمترات أو انحناءة مختلفة أو حافة مختلفة يمكن أن تغيّر الأداة تمامًا. لذلك تحتل الدقة مكانًا أساسيًا في طريقة عرض روسا الطبية لمجموعتها وتوريدها.')); ?></p>
  </div>
</section>
