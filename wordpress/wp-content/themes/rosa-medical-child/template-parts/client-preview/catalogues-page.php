<?php
if (! defined('ABSPATH')) { exit; }

$sectionArgs = isset($args) && is_array($args) ? $args : [];
$locale = ($sectionArgs['locale'] ?? rosa_preview_locale()) === 'ar' ? 'ar' : 'en';
$isArabic = $locale === 'ar';
$records = class_exists(\RosaMedical\Core\Catalogue\CatalogueDownloads::class)
    ? \RosaMedical\Core\Catalogue\CatalogueDownloads::records($locale)
    : [];
$zipUrl = admin_url('admin-post.php?action=rosa_download_catalogues_zip');
$copy = $isArabic
    ? [
        'eyebrow' => 'كتالوجات روسا',
        'title' => 'راجع مجموعة الأدوات كاملة',
        'body' => 'نزّل كتالوج العائلة التي تحتاجها أو احصل على المجموعة كاملة في ملف واحد قبل إرسال طلب عرض السعر.',
        'download_all' => 'تنزيل جميع الكتالوجات',
        'download_pdf' => 'تنزيل كتالوج PDF',
        'shop_family' => 'استكشف هذه الفئة',
        'download_label' => 'تنزيل كتالوج %s بصيغة PDF',
        'zip_label' => 'تنزيل جميع كتالوجات روسا في ملف ZIP واحد',
    ]
    : [
        'eyebrow' => 'ROSA catalogues',
        'title' => 'Review the complete instrument range',
        'body' => 'Download the family catalogue you need, or collect the complete set in one file before sending a quotation request.',
        'download_all' => 'Download all catalogues',
        'download_pdf' => 'Download PDF catalogue',
        'shop_family' => 'Explore this family',
        'download_label' => 'Download the %s catalogue as a PDF',
        'zip_label' => 'Download all Rosa catalogues as one ZIP file',
    ];
?>
<section class="rosa-catalogues-hero" data-rosa-catalogues-hero>
    <div class="rosa-preview-rail rosa-catalogues-hero__inner">
        <p class="rosa-preview-eyebrow"><?php echo esc_html($copy['eyebrow']); ?></p>
        <h1><?php echo esc_html($copy['title']); ?></h1>
        <p><?php echo esc_html($copy['body']); ?></p>
        <a class="rosa-preview-button rosa-catalogues-hero__download" href="<?php echo esc_url($zipUrl); ?>" download="rosa-medical-catalogues.zip" aria-label="<?php echo esc_attr($copy['zip_label']); ?>">
            <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="M12 3v11m0 0 4-4m-4 4-4-4M5 18.5h14"/></svg>
            <span><?php echo esc_html($copy['download_all']); ?></span>
        </a>
    </div>
</section>

<section class="rosa-catalogues-page" data-rosa-catalogues-page>
    <div class="rosa-preview-rail">
        <div class="rosa-catalogues-list" data-rosa-catalogues-list>
            <?php foreach ($records as $record) :
                $attachment = class_exists(\RosaMedical\Core\Catalogue\CatalogueDownloads::class)
                    ? \RosaMedical\Core\Catalogue\CatalogueDownloads::resolveAttachment((string) $record['pdf_filename'])
                    : null;
                $pdfUrl = is_array($attachment) ? (string) ($attachment['url'] ?? '') : '';
                if ($pdfUrl === '') {
                    continue;
                }
                $label = (string) $record['label'];
                $pdfName = sanitize_file_name((string) $record['pdf_filename']);
            ?>
                <article class="rosa-catalogue-card" data-rosa-catalogue-card data-family="<?php echo esc_attr((string) $record['slug']); ?>">
                    <div class="rosa-catalogue-card__media">
                        <?php get_template_part('template-parts/client-preview/media-slot', null, [
                            'slot' => (string) $record['cover_slot'],
                            'label' => $label,
                            'class' => 'rosa-catalogue-card__media-slot',
                            'image_id' => (int) ($record['cover_id'] ?? 0),
                        ]); ?>
                    </div>
                    <div class="rosa-catalogue-card__content">
                        <p class="rosa-preview-eyebrow"><?php echo esc_html($isArabic ? 'كتالوج العائلة' : 'Family catalogue'); ?></p>
                        <h2><?php echo esc_html($label); ?></h2>
                        <p><?php echo esc_html((string) $record['description']); ?></p>
                        <div class="rosa-catalogue-card__actions">
                            <a class="rosa-preview-button rosa-catalogue-card__pdf" data-rosa-catalogue-pdf href="<?php echo esc_url($pdfUrl); ?>" download="<?php echo esc_attr($pdfName); ?>" aria-label="<?php echo esc_attr(sprintf($copy['download_label'], $label)); ?>">
                                <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="M12 3v11m0 0 4-4m-4 4-4-4M5 18.5h14"/></svg>
                                <span><?php echo esc_html($copy['download_pdf']); ?></span>
                            </a>
                            <a class="rosa-catalogue-card__shop" data-rosa-catalogue-shop href="<?php echo esc_url((string) $record['shop_url']); ?>">
                                <span><?php echo esc_html($copy['shop_family']); ?></span>
                                <span aria-hidden="true">→</span>
                            </a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
