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
        'button' => 'تنزيل كتالوجات PDF',
        'dialogTitle' => 'كتالوجات روسا',
        'dialogIntro' => 'نزّل جميع الكتالوجات في ملف واحد أو اختر كتالوج الفئة التي تحتاجها.',
        'downloadAll' => 'تنزيل جميع الكتالوجات كملف ZIP',
        'familyEyebrow' => 'كتالوج الفئة',
        'download' => 'تنزيل PDF',
        'downloadLabel' => 'تنزيل كتالوج %s بصيغة PDF',
        'allLabel' => 'تنزيل جميع كتالوجات روسا في ملف ZIP واحد',
        'close' => 'إغلاق كتالوجات PDF',
        'empty' => 'لا توجد كتالوجات PDF منشورة حالياً.',
    ]
    : [
        'button' => 'Download catalogue PDFs',
        'dialogTitle' => 'Rosa catalogues',
        'dialogIntro' => 'Download every catalogue as one file, or choose the family catalogue you need.',
        'downloadAll' => 'Download all catalogues as ZIP',
        'familyEyebrow' => 'Family catalogue',
        'download' => 'Download PDF',
        'downloadLabel' => 'Download the %s catalogue as a PDF',
        'allLabel' => 'Download all Rosa catalogues as one ZIP file',
        'close' => 'Close catalogue PDF downloads',
        'empty' => 'No published PDF catalogues are available yet.',
    ];

$downloadableRecords = [];
foreach ($records as $record) {
    $attachment = class_exists(\RosaMedical\Core\Catalogue\CatalogueDownloads::class)
        ? \RosaMedical\Core\Catalogue\CatalogueDownloads::resolveAttachment((string) ($record['pdf_filename'] ?? ''))
        : null;
    if (! is_array($attachment) || trim((string) ($attachment['url'] ?? '')) === '') {
        continue;
    }
    $record['pdf_url'] = (string) $attachment['url'];
    $record['pdf_download'] = sanitize_file_name((string) ($attachment['filename'] ?? $record['pdf_filename'] ?? 'catalogue.pdf'));
    $downloadableRecords[] = $record;
}
?>
<div class="rosa-catalogue-downloads" data-rosa-catalogue-downloads>
    <button
        type="button"
        class="rosa-catalogue-downloads__trigger"
        data-rosa-catalogue-downloads-open
        aria-haspopup="dialog"
        aria-controls="rosa-catalogue-downloads-dialog"
    >
        <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="M12 3v11m0 0 4-4m-4 4-4-4M5 18.5h14"/></svg>
        <span><?php echo esc_html($copy['button']); ?></span>
    </button>

    <div class="rosa-catalogue-downloads__dialog" data-rosa-catalogue-downloads-dialog hidden>
        <div class="rosa-catalogue-downloads__backdrop" data-rosa-catalogue-downloads-close></div>
        <section
            id="rosa-catalogue-downloads-dialog"
            class="rosa-catalogue-downloads__panel"
            role="dialog"
            aria-modal="true"
            tabindex="-1"
            aria-labelledby="rosa-catalogue-downloads-title"
            aria-describedby="rosa-catalogue-downloads-intro"
        >
            <header class="rosa-catalogue-downloads__header">
                <div>
                    <p class="rosa-preview-eyebrow"><?php echo esc_html($isArabic ? 'روسا' : 'ROSA'); ?></p>
                    <h2 id="rosa-catalogue-downloads-title"><?php echo esc_html($copy['dialogTitle']); ?></h2>
                    <p id="rosa-catalogue-downloads-intro"><?php echo esc_html($copy['dialogIntro']); ?></p>
                </div>
                <button type="button" class="rosa-catalogue-downloads__close" data-rosa-catalogue-downloads-close aria-label="<?php echo esc_attr($copy['close']); ?>"><span aria-hidden="true">×</span></button>
            </header>
            <div class="rosa-catalogue-downloads__body">
                <?php if ($downloadableRecords === []) : ?>
                    <p class="rosa-catalogue-downloads__empty"><?php echo esc_html($copy['empty']); ?></p>
                <?php else : ?>
                    <a class="rosa-catalogue-downloads__all" href="<?php echo esc_url($zipUrl); ?>" download="rosa-medical-catalogues.zip" aria-label="<?php echo esc_attr($copy['allLabel']); ?>">
                        <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="M12 3v11m0 0 4-4m-4 4-4-4M5 18.5h14"/></svg>
                        <span><?php echo esc_html($copy['downloadAll']); ?></span>
                    </a>
                    <div class="rosa-catalogue-downloads__list">
                        <?php foreach ($downloadableRecords as $record) :
                            $label = (string) ($record['label'] ?? '');
                            $slot = (string) ($record['cover_slot'] ?? 'catalogue-product');
                        ?>
                            <article class="rosa-catalogue-downloads__item">
                                <div class="rosa-catalogue-downloads__media">
                                    <?php get_template_part('template-parts/client-preview/media-slot', null, [
                                        'slot' => $slot,
                                        'label' => $label,
                                        'class' => 'rosa-catalogue-downloads__media-slot',
                                        'image_id' => (int) ($record['cover_id'] ?? 0),
                                    ]); ?>
                                </div>
                                <div class="rosa-catalogue-downloads__copy">
                                    <p class="rosa-preview-eyebrow"><?php echo esc_html($copy['familyEyebrow']); ?></p>
                                    <h3><?php echo esc_html($label); ?></h3>
                                    <?php if (trim((string) ($record['description'] ?? '')) !== '') : ?><p><?php echo esc_html((string) $record['description']); ?></p><?php endif; ?>
                                </div>
                                <a class="rosa-catalogue-downloads__item-button" href="<?php echo esc_url((string) $record['pdf_url']); ?>" download="<?php echo esc_attr((string) $record['pdf_download']); ?>" aria-label="<?php echo esc_attr(sprintf($copy['downloadLabel'], $label)); ?>">
                                    <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="M12 3v11m0 0 4-4m-4 4-4-4M5 18.5h14"/></svg>
                                    <span><?php echo esc_html($copy['download']); ?></span>
                                </a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>
