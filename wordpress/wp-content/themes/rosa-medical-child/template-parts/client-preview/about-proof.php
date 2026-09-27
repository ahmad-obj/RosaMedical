<?php
if (! defined('ABSPATH')) { exit; }
$sectionArgs = isset($args) && is_array($args) ? $args : [];
$locale = (string) ($sectionArgs['locale'] ?? rosa_preview_locale());
$c = static fn(string $key, string $en, string $ar): string => rosa_preview_section_value($sectionArgs, 'about', $key, $locale, $locale === 'ar' ? $ar : $en);
$imageId = rosa_preview_section_media_id($sectionArgs, 'image', 'about_international');
$proof = [
    [$c('proof_1_title','Attention to Detail','اهتمام بالتفاصيل'), $c('proof_1_body','We take the small differences in instruments and specifications seriously.','نأخذ الفروقات الصغيرة في الأدوات والمواصفات على محمل الجد.')],
    [$c('proof_2_title','Straightforward Process','عملية واضحة'), $c('proof_2_body','Clear information and direct communication without unnecessary complexity.','معلومات واضحة وتواصل مباشر بلا تعقيد غير ضروري.')],
    [$c('proof_3_title','Long-Term Thinking','تفكير طويل الأمد'), $c('proof_3_body','We aim to build dependable working relationships rather than treat every enquiry as a one-off transaction.','نسعى لبناء علاقات عمل موثوقة بدلاً من التعامل مع كل استفسار كمعاملة لمرة واحدة.')],
];
?>
<section class="rosa-preview-about-proof-shell" data-preview-family-strip data-preview-proof-role>
  <div class="rosa-preview-about-evidence" data-preview-about-evidence>
    <div class="rosa-preview-about-evidence__media" aria-hidden="true">
      <?php get_template_part('template-parts/client-preview/media-slot', null, [
        'slot' => 'about-proof-instruments',
        'label' => $locale === 'ar' ? 'دعم التوريد من روزا' : 'Rosa procurement support',
        'image_id' => $imageId,
      ]); ?>
    </div>
    <div class="rosa-preview-rail rosa-preview-about-evidence__content">
      <p class="rosa-preview-eyebrow rosa-preview-eyebrow--light"><?php echo esc_html($c('proof_eyebrow','Careful where it matters.','العناية حيثما تهم التفاصيل')); ?></p>
      <h2><?php echo esc_html($c('proof_title','Careful where it matters.','العناية حيثما تهم التفاصيل.')); ?></h2>
      <p><?php echo esc_html($c('proof_body','Surgical instruments are defined by small details. We pay attention to those details while keeping the way we work straightforward and dependable.','تُعرَّف الأدوات الجراحية بتفاصيل صغيرة. ننتبه إلى هذه التفاصيل مع الحفاظ على أسلوب عمل واضح ويمكن الاعتماد عليه.')); ?></p>
      <div class="rosa-preview-about-evidence__cards">
        <?php foreach ($proof as $index => [$title, $body]) : ?>
          <article>
            <span><?php echo esc_html('0' . ($index + 1)); ?></span>
            <h3><?php echo esc_html($title); ?></h3>
            <p><?php echo esc_html($body); ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="rosa-preview-about-family-band">
    <div class="rosa-preview-rail rosa-preview-about-family-band__items">
      <?php foreach(range(1, 5) as $index): ?>
        <div class="rosa-preview-logo-placeholder" data-rosa-logo-placeholder="<?php echo esc_attr((string) $index); ?>"><span><?php echo esc_html($locale === 'ar' ? 'الشعار ' . $index : 'Logo ' . $index); ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
