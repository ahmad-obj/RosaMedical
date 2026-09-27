<?php
if (! defined('ABSPATH')) { exit; }
$sectionArgs = isset($args) && is_array($args) ? $args : [];
$locale = (string) ($sectionArgs['locale'] ?? rosa_preview_locale());
$c = static fn(string $key, string $en, string $ar): string => rosa_preview_section_value($sectionArgs, 'home', $key, $locale, $locale === 'ar' ? $ar : $en);
$benefits = [
    [$c('benefit_1_title', 'Catalogue references', 'مراجع الكتالوج'), $c('benefit_1_body', 'Find the right family and reference.', 'اعثر على الفئة والمرجع المناسبين.')],
    [$c('benefit_2_title', 'Configuration clarity', 'وضوح التكوينات'), $c('benefit_2_body', 'Review available instrument options before you request a quote.', 'راجع خيارات الأداة المتاحة قبل طلب عرض السعر.')],
    [$c('benefit_3_title', 'Quotation support', 'دعم عروض الأسعار'), $c('benefit_3_body', 'Share your requirement for a clear procurement conversation.', 'شارك متطلباتك لتبدأ محادثة توريد واضحة.')],
];
$benefitIcons = [
    '<svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="M5 3.75 12 6.7l7-2.95v15.1L12 22l-7-3.15V3.75Zm7 2.95V22M5 3.75v15.1l7 3.15m0-15.3 7-2.95"/></svg>',
    '<svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="M6 3v18m0-16h5m-5 3h4m-4 3h5m-5 3h4m-4 3h5M16 4v16m3-13v10m-6-10v10"/></svg>',
    '<svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="M5 3h11l3 3v15H5V3Zm3 5h7m-7 4h5m-5 4h4m5-4 1.4 1.4L17 17l-1.4-1.4L14 17l-1.6-1.6L14 14l-1.6-1.6 1.6-1.6L15.6 12l1.6-1.6L19 12Z"/></svg>',
];
?>
<section class="rosa-preview-featured" data-home-section="featured"><div class="rosa-preview-rail rosa-preview-featured__layout"><div class="rosa-preview-featured__products"><?php get_template_part('template-parts/client-preview/product-grid', null, ['title' => $c('featured_title', 'Featured Products', 'منتجات مختارة'), 'limit' => 4, 'context' => 'featured', 'locale' => $locale]); ?></div><aside class="rosa-preview-benefits" aria-label="<?php echo esc_attr($locale === 'ar' ? 'مزايا التوريد' : 'Procurement support'); ?>"><?php foreach ($benefits as $index => [$title, $body]) : ?><article><span class="rosa-preview-benefit-icon"><?php echo $benefitIcons[$index]; // trusted inline SVG icon asset ?></span><div><h3><?php echo esc_html($title); ?></h3><p><?php echo esc_html($body); ?></p></div></article><?php endforeach; ?></aside></div></section>
