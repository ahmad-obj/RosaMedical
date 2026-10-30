<?php
if (! defined('ABSPATH')) { exit; }
$sectionArgs = isset($args) && is_array($args) ? $args : [];
$locale = (string) ($sectionArgs['locale'] ?? rosa_preview_locale());
$section = (string) ($sectionArgs['section'] ?? 'about');
$isContact = $section === 'contact';
$eyebrowFallback = $locale === 'ar' ? 'روسا' : 'ROSA';
$eyebrow = rosa_preview_section_value($sectionArgs, $section, 'page_eyebrow', $locale, $eyebrowFallback);
$showEyebrow = ! rosa_preview_is_brand_label($eyebrow, $locale);
$titleFallback = $isContact ? ($locale === 'ar' ? 'اتصل بنا' : 'Contact us') : ($locale === 'ar' ? 'من نحن' : 'About us');
$bodyFallback = $isContact
    ? ($locale === 'ar' ? 'تواصل معنا وأخبرنا كيف يمكننا مساعدتك.' : 'Get in touch and let us know how we can help.')
    : ($locale === 'ar' ? 'تعرف على نهج روسا في دعم اكتشاف الأدوات الطبية والتوريد.' : 'Learn about Rosa’s approach to medical-instrument discovery and procurement support.');
$classes = 'rosa-preview-page-hero' . ($isContact ? ' rosa-preview-page-hero--contact' : '');
$heroSlide = 2;
$contactUrl = trailingslashit(get_stylesheet_directory_uri()) . 'assets/media/curated/about-catalogue-reference-generated.webp';
$desktopUrl = $isContact ? $contactUrl : rosa_preview_reference_hero_url($heroSlide, 'desktop', 'webp');
$desktopAvifUrl = $isContact ? '' : rosa_preview_reference_hero_url($heroSlide, 'desktop', 'avif');
$mobileUrl = $isContact ? $contactUrl : rosa_preview_reference_hero_url($heroSlide, 'mobile', 'webp');
$desktopFocal = $isContact ? '50% 52%' : '63% 49%';
$mobileFocal = $isContact ? '50% 52%' : '50% 48%';
?>
<section class="<?php echo esc_attr($classes); ?>" data-preview-page-hero style="--page-hero-desktop-focal:<?php echo esc_attr($desktopFocal); ?>;--page-hero-mobile-focal:<?php echo esc_attr($mobileFocal); ?>;">
    <picture class="rosa-preview-page-hero__media" aria-hidden="true">
        <source media="(max-width: 40rem)" srcset="<?php echo esc_url($desktopUrl); ?>" type="image/webp">
        <?php if ($desktopAvifUrl !== '') : ?><source srcset="<?php echo esc_url($desktopAvifUrl); ?>" type="image/avif"><?php endif; ?>
        <img src="<?php echo esc_url($desktopUrl); ?>" alt="" decoding="async" fetchpriority="high">
    </picture>
    <div class="rosa-preview-rail">
        <?php if ($showEyebrow) : ?><p class="rosa-preview-eyebrow"><?php echo esc_html($eyebrow); ?></p><?php endif; ?>
        <h1><?php echo esc_html(rosa_preview_section_value($sectionArgs, $section, 'page_title', $locale, $titleFallback)); ?></h1>
        <p><?php echo esc_html(rosa_preview_section_value($sectionArgs, $section, 'page_body', $locale, $bodyFallback)); ?></p>
    </div>
</section>
