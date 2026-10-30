<?php

declare(strict_types=1);

namespace RosaMedical\Core\Catalogue;

/**
 * Trusted catalogue document registry and public download handlers.
 *
 * The registry keeps the reviewed families stable while the public list also
 * discovers any visible family that has a valid PDF assigned in the editor.
 * Unassigned families never become public download cards.
 */
final class CatalogueDownloads
{
    private const ZIP_ACTION = 'rosa_download_catalogues_zip';
    private const ZIP_FILENAME = 'rosa-medical-catalogues.zip';

    /** @var list<array{slug:string,label:string,label_ar:string,description:string,description_ar:string,cover_slot:string,pdf_filename:string}> */
    private const REGISTRY = [
        [
            'slug' => 'knives',
            'label' => 'Knives',
            'label_ar' => 'السكاكين',
            'description' => 'Explore the Rosa knives family and its catalogue references.',
            'description_ar' => 'استكشف فئة السكاكين ومراجع كتالوج روسا.',
            'cover_slot' => 'catalogue-family-knives',
            'pdf_filename' => 'rosa-knives-catalogue.pdf',
        ],
        [
            'slug' => 'scissors',
            'label' => 'Scissors',
            'label_ar' => 'المقصات',
            'description' => 'Review the Rosa scissors range and available references.',
            'description_ar' => 'راجع مجموعة المقصات ومراجعها المتاحة.',
            'cover_slot' => 'catalogue-family-scissors',
            'pdf_filename' => 'rosa-scissors-catalogue.pdf',
        ],
        [
            'slug' => 'punches',
            'label' => 'Punches',
            'label_ar' => 'المثاقب',
            'description' => 'Find the right Rosa punch family reference for your request.',
            'description_ar' => 'اعثر على مرجع فئة المثاقب المناسب لطلبك.',
            'cover_slot' => 'catalogue-family-punches',
            'pdf_filename' => 'rosa-punches-catalogue.pdf',
        ],
        [
            'slug' => 'chisels',
            'label' => 'Chisels',
            'label_ar' => 'الأزاميل',
            'description' => 'Browse the Rosa chisels family and its catalogue details.',
            'description_ar' => 'تصفح فئة الأزاميل وتفاصيل الكتالوج الخاصة بها.',
            'cover_slot' => 'catalogue-family-chisels',
            'pdf_filename' => 'rosa-chisels-catalogue.pdf',
        ],
        [
            'slug' => 'cutters',
            'label' => 'Cutters',
            'label_ar' => 'القواطع',
            'description' => 'Compare the Rosa cutters family before requesting a quotation.',
            'description_ar' => 'قارن فئة القواطع قبل طلب عرض السعر.',
            'cover_slot' => 'catalogue-family-cutters',
            'pdf_filename' => 'rosa-cutters-catalogue.pdf',
        ],
    ];

    public static function register(): void
    {
        add_action('admin_post_' . self::ZIP_ACTION, [self::class, 'zipDownload']);
        add_action('admin_post_nopriv_' . self::ZIP_ACTION, [self::class, 'zipDownload']);
    }

    /** @return list<array<string, mixed>> */
    public static function records(string $locale = 'en'): array
    {
        $locale = $locale === 'ar' ? 'ar' : 'en';
        $records = [];
        $recordIndexes = [];
        foreach (self::REGISTRY as $record) {
            $recordIndexes[$record['slug']] = count($records);
            $records[] = [
                'slug' => $record['slug'],
                'label' => $locale === 'ar' ? $record['label_ar'] : $record['label'],
                'description' => $locale === 'ar' ? $record['description_ar'] : $record['description'],
                'cover_slot' => $record['cover_slot'],
                'pdf_filename' => $record['pdf_filename'],
                'pdf_id' => 0,
                'cover_id' => 0,
                'shop_url' => home_url(($locale === 'ar' ? '/ar/shop/?family=' : '/shop/?family=') . rawurlencode($record['slug'])),
            ];
        }

        // Family editors can attach a new PDF after the seeded catalogue is
        // installed. Discover only visible families with a valid assigned PDF;
        // a family without an assignment never becomes a public download card.
        if (class_exists(FamilyService::class)) {
            $families = (new FamilyService())->getFamilies(false, $locale);
            foreach ($families as $family) {
                if (! $family instanceof FamilyModel) {
                    continue;
                }
                $resolved = self::resolveAttachmentId($family->pdfId);
                if (! is_array($resolved)) {
                    continue;
                }

                $slug = sanitize_title($family->slug);
                if ($slug === '') {
                    continue;
                }
                $index = $recordIndexes[$slug] ?? null;
                if ($index === null) {
                    $label = $family->getDisplayName($locale);
                    $description = $family->getDescription($locale);
                    $records[] = [
                        'slug' => $slug,
                        'label' => $label !== '' ? $label : ucfirst($slug),
                        'description' => $description !== ''
                            ? $description
                            : ($locale === 'ar' ? 'تنزيل كتالوج هذه الفئة.' : 'Download the catalogue for this family.'),
                        'cover_slot' => 'catalogue-family-' . $slug,
                        'pdf_filename' => $resolved['filename'],
                        'pdf_id' => $resolved['id'],
                        'cover_id' => self::imageAttachmentId($family->coverId),
                        'shop_url' => home_url(($locale === 'ar' ? '/ar/shop/?family=' : '/shop/?family=') . rawurlencode($slug)),
                    ];
                    $recordIndexes[$slug] = count($records) - 1;
                    continue;
                }

                $records[$index]['pdf_filename'] = $resolved['filename'];
                $records[$index]['pdf_id'] = $resolved['id'];
                $records[$index]['cover_id'] = self::imageAttachmentId($family->coverId);
            }
        }

        return $records;
    }

    /** @return array{id:int,url:string,path:string,filename:string}|null */
    public static function resolveAttachment(string $filename): ?array
    {
        $filename = basename(trim($filename));
        if ($filename === '' || ! str_ends_with(strtolower($filename), '.pdf')) {
            return null;
        }

        $attachments = get_posts([
            'post_type' => 'attachment',
            'post_status' => 'inherit',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'meta_key' => '_wp_attached_file',
        ]);
        foreach ((array) $attachments as $attachmentId) {
            $attachmentId = (int) $attachmentId;
            if ($attachmentId <= 0 || get_post_mime_type($attachmentId) !== 'application/pdf') {
                continue;
            }
            $attachedFile = (string) get_post_meta($attachmentId, '_wp_attached_file', true);
            if ($attachedFile === '' || strcasecmp(basename($attachedFile), $filename) !== 0) {
                continue;
            }

            return self::resolveAttachmentId($attachmentId, $filename);
        }

        return null;
    }

    public static function zipDownload(): void
    {
        if (! class_exists('ZipArchive')) {
            self::failDownload('ZIP downloads are temporarily unavailable.');
        }

        $archivePath = tempnam(sys_get_temp_dir(), 'rosa-catalogues-');
        if (! is_string($archivePath) || $archivePath === '') {
            self::failDownload('ZIP downloads are temporarily unavailable.');
        }

        $archive = new \ZipArchive();
        $opened = $archive->open($archivePath, \ZipArchive::OVERWRITE);
        if ($opened !== true) {
            @unlink($archivePath);
            self::failDownload('ZIP downloads are temporarily unavailable.');
        }

        foreach (self::records('en') as $record) {
            $resolved = self::resolveAttachment($record['pdf_filename']);
            if (! is_array($resolved) || ! $archive->addFile($resolved['path'], $record['pdf_filename'])) {
                $archive->close();
                @unlink($archivePath);
                self::failDownload('One or more catalogue PDFs are temporarily unavailable.');
            }
        }
        $archive->close();

        if (! is_readable($archivePath)) {
            @unlink($archivePath);
            self::failDownload('ZIP downloads are temporarily unavailable.');
        }

        nocache_headers();
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . self::ZIP_FILENAME . '"');
        header('Content-Length: ' . (string) filesize($archivePath));
        readfile($archivePath);
        @unlink($archivePath);
        exit;
    }

    private static function failDownload(string $message): void
    {
        status_header(503);
        wp_die(esc_html($message), esc_html__('Catalogue download unavailable', 'rosa-medical'), ['response' => 503]);
    }

    /** @return array{id:int,url:string,path:string,filename:string}|null */
    private static function resolveAttachmentId(int $attachmentId, ?string $filename = null): ?array
    {
        if ($attachmentId <= 0 || get_post_mime_type($attachmentId) !== 'application/pdf') {
            return null;
        }

        $path = (string) get_attached_file($attachmentId);
        $url = (string) wp_get_attachment_url($attachmentId);
        $resolvedFilename = basename((string) ($filename ?: get_post_meta($attachmentId, '_wp_attached_file', true)));
        if ($path === '' || $url === '' || $resolvedFilename === '' || ! is_readable($path)) {
            return null;
        }

        return [
            'id' => $attachmentId,
            'url' => $url,
            'path' => $path,
            'filename' => $resolvedFilename,
        ];
    }

    private static function imageAttachmentId(int $attachmentId): int
    {
        return $attachmentId > 0 && str_starts_with((string) get_post_mime_type($attachmentId), 'image/')
            ? $attachmentId
            : 0;
    }
}
