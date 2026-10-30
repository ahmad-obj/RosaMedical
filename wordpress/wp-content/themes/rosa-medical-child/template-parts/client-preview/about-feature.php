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
    <p><?php echo esc_html($c('feature_body','Small differences in curve or edge can change an instrument. Precision guides every product we present and supply.','قد تغيّر الفروق البسيطة في الانحناء أو الحافة الأداة. وتوجّه الدقة كل منتج نعرضه ونورّده.')); ?></p>
  </div>
</section>
