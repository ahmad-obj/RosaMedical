<?php
if (! defined('ABSPATH')) { exit; }
$sectionArgs = isset($args) && is_array($args) ? $args : [];
$locale = (string) ($sectionArgs['locale'] ?? rosa_preview_locale());
$c = static fn(string $key, string $en, string $ar): string => rosa_preview_section_value($sectionArgs, 'home', $key, $locale, $locale === 'ar' ? $ar : $en);
$items = [
    [$c('why_1_title', 'Clear references', 'مراجع واضحة'), $c('why_1_body', 'Work with family names and product references.', 'استخدم أسماء الفئات ومراجع المنتجات.'), '<svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="M5 3.75 12 6.7l7-2.95v15.1L12 22l-7-3.15V3.75Zm7 2.95V22M5 3.75v15.1l7 3.15m0-15.3 7-2.95"/></svg>'],
    [$c('why_2_title', 'Exact configurations', 'تكوينات دقيقة'), $c('why_2_body', 'Review the real options available for each instrument.', 'راجع الخيارات الفعلية لكل أداة.'), '<svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="M6 3v18m0-16h5m-5 3h4m-4 3h5m-5 3h4m-4 3h5M16 4v16m3-13v10m-6-10v10"/></svg>'],
    [$c('why_3_title', 'Direct support', 'تواصل مباشر'), $c('why_3_body', 'Share requirements for quotation support.', 'شارك متطلباتك لطلب عرض سعر.'), '<svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="M5 3h11l3 3v15H5V3Zm3 5h7m-7 4h5m-5 4h4m5-4 1.4 1.4L17 17l-1.4-1.4L14 17l-1.6-1.6L14 14l-1.6-1.6 1.6-1.6L15.6 12l1.6-1.6L19 12Z"/></svg>'],
];
$imageId = rosa_preview_section_media_id($sectionArgs, 'image', 'home-why-01');
?>
<section class="rosa-preview-why" data-home-section="why"><div class="rosa-preview-rail rosa-preview-why__layout"><div class="rosa-preview-why__intro"><p class="rosa-preview-eyebrow"><?php echo esc_html($c('why_eyebrow', 'ROSA', 'ROSA')); ?></p><h2><?php echo esc_html($c('why_title', 'Support built around instrument procurement', 'دعم يركز على احتياجات توريد الأدوات')); ?></h2><?php get_template_part('template-parts/client-preview/media-slot', null, ['slot' => 'home-why-01', 'label' => 'Rosa instrument procurement', 'image_id' => $imageId]); ?></div><div class="rosa-preview-why__cards"><?php foreach ($items as [$title, $body, $icon]) : ?><article><span class="rosa-preview-why__icon"><?php echo $icon; // trusted inline SVG icon asset ?></span><div><h3><?php echo esc_html($title); ?></h3><p><?php echo esc_html($body); ?></p></div></article><?php endforeach; ?></div></div></section>
