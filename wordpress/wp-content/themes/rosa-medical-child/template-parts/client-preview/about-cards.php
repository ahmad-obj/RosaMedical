<?php
if (! defined('ABSPATH')) { exit; }
$sectionArgs = isset($args) && is_array($args) ? $args : [];
$locale = (string) ($sectionArgs['locale'] ?? rosa_preview_locale());
$c = static fn(string $key, string $en, string $ar): string => rosa_preview_section_value($sectionArgs, 'about', $key, $locale, $locale === 'ar' ? $ar : $en);
$cards = [
    [
        $c('card_1_title','Focused Expertise','خبرة متخصصة'),
        $c('card_1_body','Our work centers on surgical and dental instrumentation, with careful attention to product type, specification, and intended use.','يركز عملنا على الأدوات الجراحية وأدوات طب الأسنان، مع اهتمام دقيق بنوع المنتج ومواصفاته والاستخدام المقصود منه.'),
        rosa_preview_media_id('about_hospitals'),
        'about-product-families',
    ],
    [
        $c('card_2_title','Trusted Quality','جودة موثوقة'),
        $c('card_2_body','We value consistency, precision, and dependable product standards across the Rosa Medical range.','نقدّر الثبات والدقة ومعايير المنتج الموثوقة في مجموعة روزا ميديكال.'),
        rosa_preview_media_id('about_international'),
        'about-catalogue-support',
    ],
    [
        $c('card_3_title','Client Commitment','التزام تجاه العملاء'),
        $c('card_3_body','We believe in clear communication, responsive service, and building dependable long-term relationships with our customers.','نؤمن بالتواصل الواضح والخدمة المتجاوبة وبناء علاقات موثوقة وطويلة الأمد مع عملائنا.'),
        rosa_preview_media_id('about_procurement'),
        'about-client-commitment',
    ],
];
?>
<section class="rosa-preview-about-cards" data-preview-about-cards>
  <div class="rosa-preview-rail rosa-preview-about-cards__grid">
    <?php foreach($cards as [$title,$body,$imageId,$mediaSlot]): ?>
      <article class="rosa-preview-about-cards__card">
        <div class="rosa-preview-about-cards__media" aria-hidden="true">
          <?php get_template_part('template-parts/client-preview/media-slot', null, ['slot' => $mediaSlot, 'label' => $title, 'image_id' => $imageId]); ?>
        </div>
        <div class="rosa-preview-about-cards__body">
          <h2><?php echo esc_html($title); ?></h2>
          <p><?php echo esc_html($body); ?></p>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>
