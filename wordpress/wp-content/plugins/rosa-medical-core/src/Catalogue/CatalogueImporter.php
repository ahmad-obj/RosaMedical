<?php

declare(strict_types=1);

namespace RosaMedical\Core\Catalogue;

final class CatalogueImporter
{
    public const SOURCE_PATH_META = '_rosa_catalogue_source_path';
    public const PREVIEW_PATH_META = '_rosa_preview_source_path';
    public const PRODUCT_ID_META = '_rosa_product_id';
    public const PRIMARY_CODE_META = '_rosa_primary_code';
    private const PRODUCT_IMAGE_ATTACHMENT_META = '_rosa_catalogue_product_image_attachment_id';

    /**
     * Exact previous importer-generated copy that can be safely refreshed.
     * Any text outside these known values remains client-owned.
     *
     * @var array<string, array{description?: list<string>, shortDescription?: list<string>}>
     */
    private const LEGACY_SOURCE_COPY = [
        'product-punches-ferris-smith-kerrison' => [
            'description' => [
                'The catalogue lists Ferris-Smith-Kerrison Punches for upwards cutting at 90° or 40°, with six jaw widths (1–6 mm) and three shaft lengths (15.2 cm/6 in, 18.0 cm/7 in, and 20.3 cm/8 in). An optional ring handle is ordered by appending +R to the reference.',
                'The catalogue lists Ferris-Smith-Kerrison Punches for upward and downward cutting at 90° or 40°, with six jaw widths (1–6 mm). Upward-cutting options are available in 15.2 cm/6 in, 18.0 cm/7 in, and 20.3 cm/8 in shaft lengths; downward-cutting options are 18.0 cm/7 in and 20.3 cm/8 in. An optional ring handle is ordered by appending +R to the reference.',
                'The catalogue lists Ferris-Smith-Kerrison Punches for upward and downward cutting at 90° or 40°, with six jaw widths (1–6 mm). Upward-cutting options are listed in 15.2 cm/6 in, 18.0 cm/7 in, 20.3 cm/8 in, 27.9 cm/11 in, 30.5 cm/12 in, and 33.0 cm/13 in shaft lengths; downward-cutting options are 18.0 cm/7 in and 20.3 cm/8 in. An optional ring handle is ordered by appending +R to the reference.',
            ],
            'shortDescription' => [
                'Upwards cutting: 90°/40° · 1–6 mm · 15.2–20.3 cm. Ring handle: append +R.',
                'Upward and downward cutting: 90°/40° · 1–6 mm · 15.2–20.3 cm. Ring handle: append +R.',
            ],
        ],
    ];

    /**
     * Return the supplier's public catalogue reference for a product.
     *
     * WooCommerce requires a globally unique SKU, while Rosa's supplied
     * catalogues deliberately reuse a small number of references across
     * distinct instruments. The importer stores that source truth separately
     * and every public surface must prefer it over Woo's storage constraint.
     */
    public static function publicReference(\WC_Product $product): string
    {
        $reference = trim((string) get_post_meta($product->get_id(), self::PRIMARY_CODE_META, true));
        return $reference !== '' ? $reference : trim((string) $product->get_sku());
    }

    /**
     * Return canonical dataset definition containing the 5 families and their
     * source-backed logical products.
     *
     * @return array{families: array<string, array<string, mixed>>, products: list<array<string, mixed>>}
     */
    public static function getCanonicalDataset(): array
    {
        $families = [
            'scissors' => [
                'name' => 'Scissors',
                'name_ar' => 'المقصات',
                'slug' => 'scissors',
                'order' => 1,
                'description' => 'Surgical scissors organised by product code, length, direction and listed variant.',
                'description_ar' => 'مقصات جراحية مصنفة حسب رمز المنتج، الطول، الاتجاه، والشكل.',
                'cover_file' => 'apps/web/public/media/families/homepage-covers/scissors-family-cover-full.svg',
                'pdf_file' => 'apps/web/public/media/catalogues/pdf/rosa-scissors-catalogue.pdf',
            ],
            'cutters' => [
                'name' => 'Cutters',
                'name_ar' => 'القواطع',
                'slug' => 'cutters',
                'order' => 2,
                'description' => 'Cutting instruments organised by named pattern, length and listed direction or profile.',
                'description_ar' => 'أدوات قطع جراحية مصنفة حسب النمط، الطول، والاتجاه.',
                'cover_file' => 'apps/web/public/media/families/homepage-covers/cutters-family-cover-full.svg',
                'pdf_file' => 'apps/web/public/media/catalogues/pdf/rosa-cutters-catalogue.pdf',
            ],
            'punches' => [
                'name' => 'Punches',
                'name_ar' => 'المثاقب',
                'slug' => 'punches',
                'order' => 3,
                'description' => 'Punch instruments organised by jaw pattern, shaft length and catalogue reference.',
                'description_ar' => 'أدوات ثقب جراحية مصنفة حسب نمط الفك، طول الساق، ومرجع الكتالوج.',
                'cover_file' => 'apps/web/public/media/families/homepage-covers/punches-family-cover.webp',
                'pdf_file' => 'apps/web/public/media/catalogues/pdf/rosa-punches-catalogue.pdf',
            ],
            'chisels' => [
                'name' => 'Chisels & Osteotomes',
                'name_ar' => 'الأزاميل ومناشير العظام',
                'slug' => 'chisels',
                'order' => 4,
                'description' => 'Chisels and osteotomes organised by pattern, width, length and listed direction.',
                'description_ar' => 'أزاميل ومناشير عظام مصنفة حسب النمط، العرض، الطول، والاتجاه.',
                'cover_file' => 'apps/web/public/media/families/homepage-covers/chisels-family-cover-full.svg',
                'pdf_file' => 'apps/web/public/media/catalogues/pdf/rosa-chisels-catalogue.pdf',
            ],
            'knives' => [
                'name' => 'Knives',
                'name_ar' => 'السكاكين الجراحية',
                'slug' => 'knives',
                'order' => 5,
                'description' => 'Precision cutting instruments presented with clear product codes, stated sizes and available variants for quotation preparation.',
                'description_ar' => 'أدوات قطع دقيقة بمقابض وشفرات جراحية جاهزة لطلب عروض الأسعار.',
                'cover_file' => 'apps/web/public/media/families/homepage-covers/knives-family-cover-full.svg',
                'pdf_file' => 'apps/web/public/media/catalogues/pdf/rosa-knives-catalogue.pdf',
            ],
        ];

        $jsonPaths = [
            __DIR__ . '/../../data/canonical-catalogue.json',
            dirname(__DIR__, 4) . '/data/canonical-catalogue.json',
            dirname(__DIR__, 5) . '/wordpress/data/canonical-catalogue.json',
        ];

        $products = [];
        foreach ($jsonPaths as $path) {
            if (file_exists($path)) {
                $decoded = json_decode((string) file_get_contents($path), true);
                if (is_array($decoded) && isset($decoded['products']) && is_array($decoded['products'])) {
                    $products = $decoded['products'];
                    break;
                }
            }
        }

        return [
            'families' => $families,
            'products' => $products,
        ];
    }

    /**
     * Ensure a media file is imported as an attachment idempotently.
     */
    public static function ensureMediaFile(string $relativeSourcePath, string $mediaRoot, ?string $fallbackRelativePath = null): int
    {
        if (! function_exists('get_posts') || ! function_exists('wp_insert_attachment')) {
            return 0;
        }

        // 1. Check if already imported
        $existing = get_posts([
            'post_type' => 'attachment',
            'post_status' => 'inherit',
            'posts_per_page' => 1,
            'meta_query' => [
                [
                    'key' => self::SOURCE_PATH_META,
                    'value' => $relativeSourcePath,
                ],
            ],
            'fields' => 'ids',
        ]);

        if (! empty($existing)) {
            return (int) $existing[0];
        }

        // Try matching fallback path if provided
        if ($fallbackRelativePath !== null) {
            $existingFallback = get_posts([
                'post_type' => 'attachment',
                'post_status' => 'inherit',
                'posts_per_page' => 1,
                'meta_query' => [
                    [
                        'key' => self::SOURCE_PATH_META,
                        'value' => $fallbackRelativePath,
                    ],
                ],
                'fields' => 'ids',
            ]);
            if (! empty($existingFallback)) {
                return (int) $existingFallback[0];
            }
        }

        // 2. Resolve host or container physical path
        $cleanRel = ltrim($relativeSourcePath, '/');
        // If path starts with apps/web/public/media/, strip it relative to mediaRoot
        $mediaSubPath = preg_replace('#^apps/web/public/media/#', '', $cleanRel);
        $mediaSubPath = preg_replace('#^media/#', '', $mediaSubPath);

        $physicalCandidates = [
            rtrim($mediaRoot, '/') . '/' . $mediaSubPath,
            ABSPATH . 'wp-content/themes/rosa-medical-child/' . $cleanRel,
            ABSPATH . '../' . $cleanRel,
        ];

        $sourceFile = '';
        foreach ($physicalCandidates as $candidate) {
            if (file_exists($candidate) && ! is_dir($candidate)) {
                $sourceFile = $candidate;
                break;
            }
        }

        // If not found and fallback exists, check fallback
        if ($sourceFile === '' && $fallbackRelativePath !== null) {
            $cleanFallbackRel = ltrim($fallbackRelativePath, '/');
            $fallbackSubPath = preg_replace('#^apps/web/public/media/#', '', $cleanFallbackRel);
            $fallbackSubPath = preg_replace('#^media/#', '', $fallbackSubPath);

            $fallbackCandidates = [
                rtrim($mediaRoot, '/') . '/' . $fallbackSubPath,
                ABSPATH . 'wp-content/themes/rosa-medical-child/' . $cleanFallbackRel,
                ABSPATH . '../' . $cleanFallbackRel,
            ];

            foreach ($fallbackCandidates as $candidate) {
                if (file_exists($candidate) && ! is_dir($candidate)) {
                    $sourceFile = $candidate;
                    break;
                }
            }
        }

        if ($sourceFile === '' || ! file_exists($sourceFile)) {
            return 0;
        }

        // Copy file to WordPress uploads directory
        $wpUploads = wp_upload_dir();
        $filename = wp_basename($sourceFile);
        $targetFile = $wpUploads['path'] . '/' . wp_unique_filename($wpUploads['path'], $filename);

        if (! copy($sourceFile, $targetFile)) {
            return 0;
        }

        $filetype = wp_check_filetype($filename, null);
        $attachment = [
            'post_mime_type' => $filetype['type'] ?? 'application/octet-stream',
            'post_title' => sanitize_file_name(pathinfo($filename, PATHINFO_FILENAME)),
            'post_content' => '',
            'post_status' => 'inherit',
        ];

        $attachId = wp_insert_attachment($attachment, $targetFile);
        if ($attachId > 0) {
            require_once ABSPATH . 'wp-admin/includes/image.php';
            $attachData = wp_generate_attachment_metadata($attachId, $targetFile);
            wp_update_attachment_metadata($attachId, $attachData);

            update_post_meta($attachId, self::SOURCE_PATH_META, $relativeSourcePath);
            update_post_meta($attachId, self::PREVIEW_PATH_META, $relativeSourcePath);
        }

        return (int) $attachId;
    }

    /**
     * Refresh a product image only while the current thumbnail is still the
     * media owned by this canonical product. A client-selected image must not
     * be overwritten just because it happens to be another imported asset.
     *
     * @param array<string, mixed> $productData
     */
    private static function canRefreshProductImage(int $productId, array $productData): bool
    {
        $currentImageId = (int) get_post_thumbnail_id($productId);
        if ($currentImageId <= 0) {
            return true;
        }

        $recordedImageId = (int) get_post_meta($productId, self::PRODUCT_IMAGE_ATTACHMENT_META, true);
        if ($recordedImageId > 0) {
            return $currentImageId === $recordedImageId;
        }

        // Backfill ownership for products created before this marker existed,
        // but only when their attachment name identifies the same canonical
        // media asset. An unrelated client-selected image remains untouched.
        $sourcePath = (string) get_post_meta($currentImageId, self::SOURCE_PATH_META, true);
        $assetId = trim((string) ($productData['mediaAssetId'] ?? ''));
        if ($sourcePath === '' || $assetId === '') {
            return false;
        }

        $sourceFilename = function_exists('wp_basename') ? wp_basename($sourcePath) : basename($sourcePath);
        return str_starts_with($sourceFilename, $assetId . '.')
            || str_starts_with($sourceFilename, $assetId . '-');
    }

    /**
     * Ensure the 5 canonical families exist, with Arabic meta, covers, and PDFs.
     *
     * @return array<string, int> Mapping of familySlug => term_id
     */
    public static function ensureFamilies(FamilyService $familyService, string $mediaRoot, ?callable $logger = null, bool $syncCanonical = false): array
    {
        $dataset = self::getCanonicalDataset();
        $slugToId = [];

        foreach ($dataset['families'] as $slug => $data) {
            $existing = get_term_by('slug', $slug, 'product_cat');
            $termId = $existing ? (int) $existing->term_id : 0;

            // Import cover image
            $coverId = self::ensureMediaFile($data['cover_file'], $mediaRoot);

            // Import PDF
            $pdfId = self::ensureMediaFile($data['pdf_file'], $mediaRoot);

            // Routine imports only establish missing canonical families. Once a
            // family exists, labels, copy, ordering, visibility and selected
            // media are client-managed. Explicit migrations may opt into sync.
            if ($termId > 0 && ! $syncCanonical) {
                $slugToId[$slug] = $termId;
                if ($logger) {
                    $logger("Preserved existing family '{$data['name']}' (term_id: {$termId})");
                }
                continue;
            }

            $saveData = [
                'id' => $termId,
                'name' => $data['name'],
                'name_ar' => $data['name_ar'],
                'slug' => $slug,
                'order' => (int) $data['order'],
                'visible' => 1,
                'description' => $data['description'] ?? '',
                'description_ar' => $data['description_ar'] ?? '',
                'cover_id' => $coverId,
                'pdf_id' => $pdfId,
            ];

            $result = $familyService->saveFamily($saveData);
            if (is_int($result)) {
                $slugToId[$slug] = $result;
                if ($logger) {
                    $logger("Ensured family '{$data['name']}' (term_id: {$result}, cover: {$coverId}, pdf: {$pdfId})");
                }
            } elseif ($existing) {
                $slugToId[$slug] = (int) $existing->term_id;
            }
        }

        return $slugToId;
    }

    /**
     * Ensure global WooCommerce attribute taxonomies exist.
     */
    public static function ensureAttributeTaxonomies(): void
    {
        if (! function_exists('wc_create_attribute')) {
            return;
        }

        $attributes = [
            'direction' => 'Direction',
            'size' => 'Size',
            'point_style' => 'Point Style',
            'figure' => 'Figure',
            'tip-diameter' => 'Tip Diameter',
            'catalogue-option' => 'Catalogue Option',
            'finish' => 'Finish',
            'variant' => 'Variant',
            'blade-configuration' => 'Blade Configuration',
            'shaft-length' => 'Shaft Length',
        ];

        foreach ($attributes as $slug => $label) {
            $taxName = wc_attribute_taxonomy_name($slug);
            $attrId = wc_attribute_taxonomy_id_by_name($taxName);
            if (! $attrId) {
                wc_create_attribute([
                    'name' => $label,
                    'slug' => $slug,
                    'type' => 'select',
                    'order_by' => 'menu_order',
                    'has_archives' => false,
                ]);
            }
            if (! taxonomy_exists($taxName)) {
                register_taxonomy($taxName, ['product'], [
                    'hierarchical' => false,
                    'show_ui' => false,
                    'query_var' => true,
                    'rewrite' => false,
                    'public' => false,
                ]);
            }
        }
        delete_transient('wc_attribute_taxonomies');
    }

    /**
     * Seed all products and variations idempotently.
     */
    public static function ensureProducts(array $familyTermIds, string $mediaRoot, ?callable $logger = null): array
    {
        $dataset = self::getCanonicalDataset();
        $products = $dataset['products'];
        $createdCount = 0;
        $updatedCount = 0;

        foreach ($products as $pData) {
            $familySlug = $pData['familySlug'] ?? '';
            $catId = $familyTermIds[$familySlug] ?? 0;
            if ($catId === 0) {
                continue;
            }

            $primaryCode = (string) ($pData['code'] ?? '');
            $productSlug = (string) ($pData['slug'] ?? '');
            $productName = (string) ($pData['name'] ?? '');
            $productDesc = (string) ($pData['description'] ?? '');
            $productShortDesc = trim((string) ($pData['shortDescription'] ?? ''));
            $catalogueCodes = is_array($pData['catalogueCodes'] ?? null) ? $pData['catalogueCodes'] : [];
            $mediaPath = (string) ($pData['mediaPath'] ?? '');
            $mediaFallback = (string) ($pData['mediaFallbackPath'] ?? '');

            // Import featured image
            $featuredImageId = 0;
            if ($mediaFallback !== '' || $mediaPath !== '') {
                $featuredImageId = self::ensureMediaFile($mediaFallback !== '' ? $mediaFallback : $mediaPath, $mediaRoot, $mediaPath);
            }
            if ($featuredImageId > 0 && array_key_exists('mediaReferenceOnly', $pData)) {
                update_post_meta($featuredImageId, '_rosa_catalogue_reference_image', ! empty($pData['mediaReferenceOnly']) ? 1 : 0);
            }

            // The primary reference of a variable product belongs to one of its
            // variations. A SKU lookup can therefore return a child variation;
            // stable canonical parent identity is the authoritative lookup.
            $existingId = self::findExistingParentProductId((string) ($pData['id'] ?? ''), $productSlug);

            $isVariable = count($catalogueCodes) > 1;

            $isExisting = $existingId > 0 && function_exists('wc_get_product');
            if ($isExisting) {
                $wcProduct = wc_get_product($existingId);
                $updatedCount++;
            } else {
                $wcProduct = $isVariable ? new \WC_Product_Variable() : new \WC_Product_Simple();
                $createdCount++;
            }

            if (! $wcProduct) {
                continue;
            }

            if (! $isExisting) {
                $wcProduct->set_name($productName);
                $wcProduct->set_slug($productSlug);
                $wcProduct->set_status('publish');
                $wcProduct->set_catalog_visibility('visible');
                $wcProduct->set_category_ids([$catId]);
                $wcProduct->set_description($productDesc);
                $wcProduct->set_short_description($productShortDesc !== '' ? $productShortDesc : "Catalogue code: {$primaryCode}");

                if ($featuredImageId > 0) {
                    $wcProduct->set_image_id($featuredImageId);
                }

                // WooCommerce requires globally unique SKUs. A small number of
                // supplier catalogue references are intentionally shared by
                // distinct instruments, so `_rosa_primary_code` is the public
                // reference authority and `_sku` is used only when unique.
                if (! $isVariable && $primaryCode !== '' && self::canAssignWooSku($primaryCode)) {
                    $wcProduct->set_sku($primaryCode);
                } elseif (! $isVariable && $primaryCode !== '' && $logger) {
                    $logger("Stored shared public reference {$primaryCode} outside Woo SKU for {$productSlug}");
                }
            } else {
                self::refreshKnownLegacySourceCopy($wcProduct, (string) ($pData['id'] ?? ''), $productDesc, $productShortDesc);

                if ($featuredImageId > 0 && self::canRefreshProductImage($existingId, $pData)) {
                    // Refresh source-owned media when its canonical crop changes,
                    // while preserving an image a client selected in WordPress.
                    $wcProduct->set_image_id($featuredImageId);
                }
            }

            $productId = $wcProduct->save();

            // Set custom Rosa meta
            update_post_meta($productId, self::PRODUCT_ID_META, $pData['id'] ?? '');
            update_post_meta($productId, self::PRIMARY_CODE_META, $primaryCode);
            if ($featuredImageId > 0 && (int) $wcProduct->get_image_id() === $featuredImageId) {
                update_post_meta($productId, self::PRODUCT_IMAGE_ATTACHMENT_META, $featuredImageId);
            }

            // Handle variations if variable
            if ($isVariable && $wcProduct instanceof \WC_Product_Variable) {
                // Only add configuration attributes that are explicitly
                // transcribed from the source catalogue. A code can represent
                // a direction/shape choice even when every option has the
                // same physical length.
                $attributeLabels = [
                    'size' => 'Size',
                    'direction' => 'Direction',
                    'bladeConfiguration' => 'Blade Configuration',
                    'pointStyle' => 'Point Style',
                    'figure' => 'Figure',
                    'tipDiameter' => 'Tip Diameter',
                    'catalogueOption' => 'Catalogue Option',
                    'shaftLength' => 'Shaft Length',
                ];
                $attributeOptions = [];
                foreach ($catalogueCodes as $codeEntry) {
                    foreach ($attributeLabels as $key => $label) {
                        $value = trim((string) ($codeEntry[$key] ?? ''));
                        if ($value !== '') {
                            $attributeOptions[$key][$value] = $value;
                        }
                    }
                }

                if (self::mergeCanonicalVariationAttributes($wcProduct, $attributeOptions, $attributeLabels)) {
                    // Existing parents may gain newly transcribed source options
                    // over time. Merge those options without dropping other
                    // attributes or replacing client-managed visibility/order.
                    $attributes = $wcProduct->get_attributes();
                    $wcProduct->set_attributes($attributes);
                    $wcProduct->save();
                }

                foreach ($catalogueCodes as $codeEntry) {
                    $vSku = (string) ($codeEntry['code'] ?? '');
                    $vSize = (string) ($codeEntry['size'] ?? '');
                    if ($vSku === '') {
                        continue;
                    }

                    $existingVarId = function_exists('wc_get_product_id_by_sku') ? (int) wc_get_product_id_by_sku($vSku) : 0;
                    $existingVariation = $existingVarId > 0 ? wc_get_product($existingVarId) : null;
                    if ($existingVariation instanceof \WC_Product_Variation) {
                        if ((int) $existingVariation->get_parent_id() !== $productId && $logger) {
                            $logger("Skipped variation {$vSku}: already belongs to parent " . $existingVariation->get_parent_id());
                        }
                        // Existing variation fields are client-managed. Do not
                        // overwrite them, and never move a child across parents.
                        continue;
                    }

                    $wcVariation = new \WC_Product_Variation();
                    $wcVariation->set_parent_id($productId);

                    $wcVariation->set_status('publish');
                    $wcVariation->set_sku($vSku);
                    $variationAttributes = [];
                    if ($vSize !== '') {
                        $variationAttributes['size'] = $vSize;
                    }
                    $direction = trim((string) ($codeEntry['direction'] ?? ''));
                    if ($direction !== '') {
                        $variationAttributes['direction'] = $direction;
                    }
                    $bladeConfiguration = trim((string) ($codeEntry['bladeConfiguration'] ?? ''));
                    if ($bladeConfiguration !== '') {
                        $variationAttributes['blade-configuration'] = $bladeConfiguration;
                    }
                    $pointStyle = trim((string) ($codeEntry['pointStyle'] ?? ''));
                    if ($pointStyle !== '') {
                        $variationAttributes['point-style'] = $pointStyle;
                    }
                    $figure = trim((string) ($codeEntry['figure'] ?? ''));
                    if ($figure !== '') {
                        $variationAttributes['figure'] = $figure;
                    }
                    $tipDiameter = trim((string) ($codeEntry['tipDiameter'] ?? ''));
                    if ($tipDiameter !== '') {
                        $variationAttributes['tip-diameter'] = $tipDiameter;
                    }
                    $catalogueOption = trim((string) ($codeEntry['catalogueOption'] ?? ''));
                    if ($catalogueOption !== '') {
                        $variationAttributes['catalogue-option'] = $catalogueOption;
                    }
                    $shaftLength = trim((string) ($codeEntry['shaftLength'] ?? ''));
                    if ($shaftLength !== '') {
                        $variationAttributes['shaft-length'] = $shaftLength;
                    }
                    if ($variationAttributes !== []) {
                        $wcVariation->set_attributes($variationAttributes);
                    }
                    $wcVariation->set_manage_stock(false);
                    $variationImageId = $featuredImageId;
                    $variationMediaPath = (string) ($codeEntry['mediaPath'] ?? '');
                    if ($variationMediaPath !== '') {
                        $variationMediaFallback = (string) ($codeEntry['mediaFallbackPath'] ?? '');
                        $variationImageId = self::ensureMediaFile(
                            $variationMediaFallback !== '' ? $variationMediaFallback : $variationMediaPath,
                            $mediaRoot,
                            $variationMediaPath
                        );
                    }
                    if ($variationImageId > 0) {
                        $wcVariation->set_image_id($variationImageId);
                    }
                    $wcVariation->save();
                }

                \WC_Product_Variable::sync($productId);
            }

            if (function_exists('wc_delete_product_transients')) {
                wc_delete_product_transients($productId);
            }
            if (function_exists('clean_post_cache')) {
                clean_post_cache($productId);
            }

            if ($logger && ($createdCount + $updatedCount) % 20 === 0) {
                $logger(sprintf('Processed %d/%d catalogue products...', $createdCount + $updatedCount, count($products)));
            }
        }

        return [
            'created' => $createdCount,
            'updated' => $updatedCount,
            'total' => count($products),
        ];
    }

    /**
     * Repair one pre-dynamic-catalogue relationship that was verified against
     * the supplied source: the Liston Knife references were attached to the
     * similarly named Liston Cutter parent. This is intentionally opt-in and
     * only moves variations when both canonical parent identities match.
     *
     * @return array{movedVariations: int, skippedVariations: int}
     */
    public static function repairKnownLegacyIdentities(?callable $logger = null): array
    {
        if (! function_exists('get_posts') || ! function_exists('wc_get_product') || ! function_exists('wc_get_product_id_by_sku')) {
            return ['movedVariations' => 0, 'skippedVariations' => 4];
        }

        $targetCanonicalId = 'product-knives-liston';
        $legacyCanonicalId = 'product-cutters-liston-straight';
        $skus = ['18-0401', '18-0402', '18-0403', '18-0404'];
        $targetMatches = get_posts([
            'post_type' => 'product',
            'post_status' => 'any',
            'post_parent' => 0,
            'posts_per_page' => 2,
            'fields' => 'ids',
            'meta_key' => self::PRODUCT_ID_META,
            'meta_value' => $targetCanonicalId,
        ]);

        if (count($targetMatches) !== 1) {
            throw new \RuntimeException('Known legacy repair requires exactly one Liston Knife canonical parent.');
        }

        $targetId = (int) $targetMatches[0];
        $target = wc_get_product($targetId);
        if (! $target instanceof \WC_Product_Variable) {
            throw new \RuntimeException('Known legacy repair target must be a variable Liston Knife product.');
        }

        $moved = 0;
        $skipped = 0;
        $legacyParents = [];
        foreach ($skus as $sku) {
            $variationId = (int) wc_get_product_id_by_sku($sku);
            $variation = $variationId > 0 ? wc_get_product($variationId) : null;
            if (! $variation instanceof \WC_Product_Variation) {
                throw new \RuntimeException("Known legacy repair expected variation {$sku}.");
            }

            $currentParentId = (int) $variation->get_parent_id();
            if ($currentParentId === $targetId) {
                $skipped++;
                continue;
            }

            $currentCanonicalId = (string) get_post_meta($currentParentId, self::PRODUCT_ID_META, true);
            if ($currentCanonicalId !== $legacyCanonicalId) {
                throw new \RuntimeException("Known legacy repair refused {$sku}: unexpected current parent identity.");
            }

            $variation->set_parent_id($targetId);
            $variation->save();
            $legacyParents[$currentParentId] = true;
            $moved++;
            if ($logger) {
                $logger("Moved verified Liston Knife variation {$sku} to product {$targetId}");
            }
        }

        \WC_Product_Variable::sync($targetId);
        wc_delete_product_transients($targetId);
        foreach (array_keys($legacyParents) as $legacyParentId) {
            \WC_Product_Variable::sync((int) $legacyParentId);
            wc_delete_product_transients((int) $legacyParentId);
        }

        return ['movedVariations' => $moved, 'skippedVariations' => $skipped];
    }

    /**
     * Find only a top-level WooCommerce product. A product variation is never
     * a valid canonical parent identity.
     */
    private static function findExistingParentProductId(string $canonicalId, string $slug): int
    {
        if ($canonicalId !== '' && function_exists('get_posts')) {
            $matches = get_posts([
                'post_type' => 'product',
                'post_status' => 'any',
                'post_parent' => 0,
                'posts_per_page' => 1,
                'fields' => 'ids',
                'meta_key' => self::PRODUCT_ID_META,
                'meta_value' => $canonicalId,
            ]);
            if (is_array($matches) && isset($matches[0])) {
                return (int) $matches[0];
            }
        }

        if ($slug !== '' && function_exists('get_page_by_path')) {
            $post = get_page_by_path($slug, OBJECT, 'product');
            if ($post && (int) ($post->post_parent ?? 0) === 0) {
                return (int) $post->ID;
            }
        }

        return 0;
    }

    /**
     * Refresh a generated description only when it still exactly matches a
     * known previous Rosa-imported value. This keeps subsequent client edits
     * authoritative while allowing verified catalogue corrections through.
     */
    private static function refreshKnownLegacySourceCopy(
        \WC_Product $product,
        string $canonicalId,
        string $description,
        string $shortDescription
    ): void {
        $legacyCopy = self::LEGACY_SOURCE_COPY[$canonicalId] ?? [];
        $legacyDescriptions = $legacyCopy['description'] ?? [];
        $legacyShortDescriptions = $legacyCopy['shortDescription'] ?? [];

        if ($description !== ''
            && in_array($product->get_description(), $legacyDescriptions, true)) {
            $product->set_description($description);
        }

        if ($shortDescription !== ''
            && in_array($product->get_short_description(), $legacyShortDescriptions, true)) {
            $product->set_short_description($shortDescription);
        }
    }

    /**
     * Merge canonical configuration options into the WooCommerce parent axes.
     * Existing values, custom attributes, visibility, and position are kept.
     *
     * @param array<string, array<string, string>> $attributeOptions
     * @param array<string, string> $attributeLabels
     */
    private static function mergeCanonicalVariationAttributes(
        \WC_Product_Variable $product,
        array $attributeOptions,
        array $attributeLabels
    ): bool {
        if ($attributeOptions === []) {
            return false;
        }

        $attributes = $product->get_attributes();
        $changed = false;

        foreach ($attributeOptions as $key => $canonicalOptions) {
            $label = (string) ($attributeLabels[$key] ?? '');
            if ($label === '') {
                continue;
            }

            $normalizedLabel = self::normalizeAttributeName($label);
            $existingKey = null;
            foreach ($attributes as $attributeKey => $attribute) {
                if ($attribute instanceof \WC_Product_Attribute
                    && self::normalizeAttributeName($attribute->get_name()) === $normalizedLabel) {
                    $existingKey = $attributeKey;
                    break;
                }
            }

            if ($existingKey === null) {
                $attribute = new \WC_Product_Attribute();
                $attribute->set_name($label);
                $attribute->set_options(array_values($canonicalOptions));
                $attribute->set_position(count($attributes));
                $attribute->set_visible(true);
                $attribute->set_variation(true);
                $attributes[] = $attribute;
                $changed = true;
                continue;
            }

            // WC_Product_Attribute is mutable but does not track its own
            // changes. Clone it so WC_Product::set_attributes() sees a real
            // property change and persists the merged options on save.
            $attribute = clone $attributes[$existingKey];
            $currentOptions = $attribute->get_options();
            if ($attribute->is_taxonomy()) {
                $mergedOptions = array_values(array_filter(array_map('intval', $currentOptions)));
                foreach ($canonicalOptions as $option) {
                    $termId = self::ensureAttributeTermId($attribute->get_name(), (string) $option);
                    if ($termId > 0 && ! in_array($termId, $mergedOptions, true)) {
                        $mergedOptions[] = $termId;
                    }
                }
            } else {
                $mergedOptions = array_values(array_map('strval', $currentOptions));
                foreach ($canonicalOptions as $option) {
                    $option = (string) $option;
                    if ($option !== '' && ! in_array($option, $mergedOptions, true)) {
                        $mergedOptions[] = $option;
                    }
                }
            }

            if ($mergedOptions !== $currentOptions) {
                $attribute->set_options($mergedOptions);
                $changed = true;
            }

            // These axes are present in the source variation records and need
            // to remain selectable even if an earlier partial import left the
            // parent attribute marked as informational-only.
            if (! $attribute->get_variation()) {
                $attribute->set_variation(true);
                $changed = true;
            }

            $attributes[$existingKey] = $attribute;
        }

        if ($changed) {
            $product->set_attributes($attributes);
        }

        return $changed;
    }

    private static function normalizeAttributeName(string $name): string
    {
        $name = preg_replace('/^pa_/i', '', trim($name)) ?? trim($name);
        return function_exists('sanitize_title') ? sanitize_title($name) : strtolower(str_replace(' ', '-', $name));
    }

    private static function ensureAttributeTermId(string $taxonomy, string $name): int
    {
        if (! function_exists('taxonomy_exists') || ! taxonomy_exists($taxonomy)) {
            return 0;
        }

        $term = get_term_by('name', $name, $taxonomy);
        if ($term instanceof \WP_Term) {
            return (int) $term->term_id;
        }

        $created = wp_insert_term($name, $taxonomy);
        if (is_wp_error($created)) {
            $existingTermId = (int) $created->get_error_data('term_exists');
            return $existingTermId > 0 ? $existingTermId : 0;
        }

        return (int) ($created['term_id'] ?? 0);
    }

    /**
     * WooCommerce enforces global SKU uniqueness, while Rosa's source material
     * can legitimately reuse a public catalogue reference for distinct products.
     */
    private static function canAssignWooSku(string $sku): bool
    {
        if ($sku === '' || ! function_exists('wc_get_product_id_by_sku')) {
            return false;
        }

        return (int) wc_get_product_id_by_sku($sku) === 0;
    }
}
