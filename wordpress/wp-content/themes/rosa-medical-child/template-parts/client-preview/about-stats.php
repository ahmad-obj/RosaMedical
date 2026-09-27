<?php
if (! defined('ABSPATH')) { exit; }
$sectionArgs = isset($args) && is_array($args) ? $args : [];
$locale = (string) ($sectionArgs['locale'] ?? rosa_preview_locale());
$c = static fn(string $key, string $en, string $ar): string => rosa_preview_section_value($sectionArgs, 'about', $key, $locale, $locale === 'ar' ? $ar : $en);
$stats = [
    [$c('stat_1_value','1000+','1000+'),$c('stat_1_label','Happy Customers','عملاء سعداء')],
    [$c('stat_2_value','10K+','10K+'),$c('stat_2_label','Products Sold','منتجات مباعة')],
    [$c('stat_3_value','8+','8+'),$c('stat_3_label','Years Experience','سنوات من الخبرة')],
];
?>
<section class="rosa-preview-stats" data-preview-stats><div class="rosa-preview-rail rosa-preview-stats__grid"><?php foreach($stats as [$n,$label]): ?><div><strong><?php echo esc_html($n); ?></strong><span><?php echo esc_html($label); ?></span></div><?php endforeach; ?></div></section>
