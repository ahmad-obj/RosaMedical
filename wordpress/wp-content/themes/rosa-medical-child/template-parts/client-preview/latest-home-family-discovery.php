<?php
if (! defined('ABSPATH')) { exit; }

$sectionArgs = isset($args) && is_array($args) ? $args : [];
$locale = (string) ($sectionArgs['locale'] ?? rosa_preview_locale());
$title = rosa_preview_section_value($sectionArgs, 'home', 'family_title', $locale, $locale === 'ar' ? 'مجموعة منتجاتنا' : 'Our range of products');
$coverBase = function_exists('get_stylesheet_directory_uri')
    ? trailingslashit(get_stylesheet_directory_uri()) . 'assets/media/homepage-covers/'
    : '';

$familyService = class_exists(\RosaMedical\Core\Catalogue\FamilyService::class)
    ? new \RosaMedical\Core\Catalogue\FamilyService()
    : null;

$families = $familyService ? $familyService->getFamilies(false, $locale) : [];

$fallbackFamilies = [
    ['slug' => 'scissors', 'name' => $locale === 'ar' ? 'المقصات' : 'Scissors', 'cover' => 'scissors-family-cover-full.svg', 'pdf' => 'catalogue-pdf-scissors'],
    ['slug' => 'cutters', 'name' => $locale === 'ar' ? 'القواطع' : 'Cutters', 'cover' => 'cutters-family-cover-full.svg', 'pdf' => 'catalogue-pdf-cutters'],
    ['slug' => 'punches', 'name' => $locale === 'ar' ? 'المثاقب' : 'Punches', 'cover' => 'punches-family-cover.webp', 'pdf' => 'catalogue-pdf-punches'],
    ['slug' => 'chisels', 'name' => $locale === 'ar' ? 'الأزاميل' : 'Chisels', 'cover' => 'chisels-family-cover-full.svg', 'pdf' => 'catalogue-pdf-chisels'],
    ['slug' => 'knives', 'name' => $locale === 'ar' ? 'السكاكين' : 'Knives', 'cover' => 'knives-family-cover-full.svg', 'pdf' => 'catalogue-pdf-knives'],
];

if (empty($families)) {
    $families = array_map(static fn($f) => (object) [
        'id' => 0,
        'name' => $f['name'],
        'slug' => $f['slug'],
        'coverUrl' => $coverBase . $f['cover'],
        'pdfUrl' => '',
    ], $fallbackFamilies);
}
$isScrollable = count($families) > 5;
$shellClasses = 'home-family-gallery-shell' . ($isScrollable ? ' home-family-gallery-shell--scrollable' : '');
$galleryClasses = 'home-family-gallery' . ($isScrollable ? ' home-family-gallery--scrollable' : '');
$controlsClasses = 'home-family-gallery__controls home-family-gallery__mobile-controls' . ($isScrollable ? ' home-family-gallery__controls--visible' : '');
?>
<section class="section home-product-range" data-section="family-discovery" data-home-section="promos" aria-labelledby="family-discovery-title">
    <div class="rosa-preview-rail home-product-range__rail">
        <h2 id="family-discovery-title" class="home-compact-section-title home-compact-section-title--center"><?php echo esc_html($title); ?></h2>
        <div class="<?php echo esc_attr($shellClasses); ?>">
            <div class="<?php echo esc_attr($controlsClasses); ?>" aria-label="<?php echo esc_attr($locale === 'ar' ? 'التنقل بين عائلات المنتجات' : 'Product family navigation'); ?>">
                <button type="button" class="home-family-gallery__arrow" data-family-gallery-prev aria-label="<?php echo esc_attr($locale === 'ar' ? 'العائلة السابقة' : 'Previous family'); ?>"><span aria-hidden="true">←</span></button>
                <button type="button" class="home-family-gallery__arrow" data-family-gallery-next aria-label="<?php echo esc_attr($locale === 'ar' ? 'العائلة التالية' : 'Next family'); ?>"><span aria-hidden="true">→</span></button>
            </div>
            <ul class="<?php echo esc_attr($galleryClasses); ?>" data-home-family-gallery aria-label="<?php echo esc_attr($locale === 'ar' ? 'منتجات روسا' : 'ROSA products'); ?>">
                <?php foreach ($families as $family) :
                    $slug = (string) $family->slug;
                    $name = $family instanceof \RosaMedical\Core\Catalogue\FamilyModel ? $family->getDisplayName($locale) : (string) $family->name;

                    $pdfUrl = ! empty($family->pdfUrl) ? $family->pdfUrl : '';
                    if ($pdfUrl === '' && function_exists('rosa_preview_media_id')) {
                        $pdfId = rosa_preview_media_id('catalogue-pdf-' . $slug);
                        if ($pdfId > 0) {
                            $pdfUrl = wp_get_attachment_url($pdfId) ?: '';
                        }
                    }
                    if (! is_string($pdfUrl) || $pdfUrl === '') {
                        $pdfUrl = home_url('/shop/#family-' . $slug);
                    }

                    $coverUrl = ! empty($family->coverUrl) ? $family->coverUrl : '';
                    if ($coverUrl === '' && $coverBase !== '') {
                        $coverFilename = $slug === 'punches' ? 'punches-family-cover.webp' : "{$slug}-family-cover-full.svg";
                        $coverUrl = $coverBase . $coverFilename;
                    }
                ?>
                <li class="home-family-gallery__panel" data-family-panel data-family="<?php echo esc_attr($slug); ?>">
                    <a class="home-family-gallery__link" href="<?php echo esc_url($pdfUrl); ?>" target="_blank" rel="noreferrer" aria-label="<?php echo esc_attr($locale === 'ar' ? 'فتح كتالوج ' . $name : 'Open ' . $name . ' catalogue'); ?>">
                        <div class="home-family-gallery__media home-family-gallery__media--catalogue-cover">
                            <?php if ($coverUrl !== '') : ?><img class="home-family-gallery__image" src="<?php echo esc_url($coverUrl); ?>" alt="<?php echo esc_attr($name); ?>" width="560" height="786" loading="lazy" decoding="async"><?php endif; ?>
                        </div>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</section>
