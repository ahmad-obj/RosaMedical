<?php
if (! defined('ABSPATH')) { exit; }
$sectionArgs = isset($args) && is_array($args) ? $args : [];
$locale = (string) ($sectionArgs['locale'] ?? rosa_preview_locale());
$c = static fn(string $key, string $en, string $ar): string => rosa_preview_section_value($sectionArgs, 'home', $key, $locale, $locale === 'ar' ? $ar : $en);
$labels = [
    $c('proof_1', 'Logo 1', 'الشعار 1'),
    $c('proof_2', 'Logo 2', 'الشعار 2'),
    $c('proof_3', 'Logo 3', 'الشعار 3'),
    $c('proof_4', 'Logo 4', 'الشعار 4'),
    $c('proof_5', 'Logo 5', 'الشعار 5'),
];
?>
<section class="rosa-preview-proof" data-home-section="proof" aria-label="<?php echo esc_attr($locale === 'ar' ? 'مساحة شعارات الشركاء' : 'Partner logo placeholders'); ?>"><div class="rosa-preview-rail rosa-preview-proof__track"><?php foreach ($labels as $index => $label) : ?><div class="rosa-preview-logo-placeholder" data-rosa-logo-placeholder="<?php echo esc_attr((string) ($index + 1)); ?>"><span><?php echo esc_html($label); ?></span></div><?php endforeach; ?></div></section>
