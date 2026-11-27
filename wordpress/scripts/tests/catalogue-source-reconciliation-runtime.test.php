<?php

use RosaMedical\Core\Catalogue\CatalogueImporter;
use RosaMedical\Core\Catalogue\CatalogueSourceReconciler;
use RosaMedical\Core\Catalogue\FamilyService;

if (! defined('ABSPATH')) {
    fwrite(STDERR, "Run this test through the explicitly isolated WordPress runtime.\n");
    exit(2);
}

function rosa_source_reconciliation_fail(string $message): never
{
    fwrite(STDERR, "FAIL: {$message}\n");
    exit(1);
}

function rosa_source_reconciliation_parent(string $canonicalId): ?int
{
    $ids = get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'post_parent' => 0,
        'posts_per_page' => 2,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::PRODUCT_ID_META,
        'meta_value' => $canonicalId,
    ]);

    return count($ids) === 1 ? (int) $ids[0] : null;
}

function rosa_source_reconciliation_codes(WC_Product $product): array
{
    $codes = [];
    if ($product instanceof WC_Product_Variable) {
        foreach ($product->get_children() as $variationId) {
            $variation = wc_get_product((int) $variationId);
            if ($variation instanceof WC_Product_Variation && $variation->get_sku() !== '') {
                $codes[] = (string) $variation->get_sku();
            }
        }
    } elseif ($product->get_sku() !== '') {
        $codes[] = (string) $product->get_sku();
    } else {
        $reference = CatalogueImporter::publicReference($product);
        if ($reference !== '') {
            $codes[] = $reference;
        }
    }
    $codes = array_values(array_unique($codes));
    sort($codes, SORT_STRING);
    return $codes;
}

$titleGuardMatches = get_posts([
    'post_type' => 'product',
    'post_status' => 'any',
    'post_parent' => 0,
    'posts_per_page' => 2,
    'fields' => 'ids',
    'meta_key' => CatalogueImporter::PRODUCT_ID_META,
    'meta_value' => 'product-scissors-sims-regular',
]);
if (count($titleGuardMatches) === 1) {
    $guardedProduct = wc_get_product((int) $titleGuardMatches[0]);
    if (! $guardedProduct instanceof WC_Product) {
        rosa_source_reconciliation_fail('The source-title safety probe could not load its page-4 product.');
    }
    $originalTitle = $guardedProduct->get_name();
    $guardedProduct->set_name('QA client-edited title — must be preserved');
    $guardedProduct->save();
    $guardedPreview = CatalogueSourceReconciler::preview();
    $guardedProduct->set_name($originalTitle);
    $guardedProduct->save();
    $blockedTitle = array_filter(
        $guardedPreview['blocked'] ?? [],
        static fn (string $message): bool => str_contains($message, 'product-scissors-sims-regular')
    );
    $scheduledTitle = array_filter(
        $guardedPreview['actions'] ?? [],
        static fn (array $action): bool => ($action['canonicalId'] ?? '') === 'product-scissors-sims-regular'
    );
    if ($blockedTitle === [] || $scheduledTitle !== []) {
        rosa_source_reconciliation_fail('The source-title migration must block rather than overwrite a client-edited product title.');
    }
}

$fergusonId = rosa_source_reconciliation_parent('product-scissors-ferguson');
if ($fergusonId !== null) {
    $ferguson = wc_get_product($fergusonId);
    $variationId = (int) wc_get_product_id_by_sku('04-2201');
    $variation = $variationId > 0 ? wc_get_product($variationId) : null;
    if (! $ferguson instanceof WC_Product_Variable
        || ! $variation instanceof WC_Product_Variation
        || (int) $variation->get_parent_id() !== $fergusonId) {
        rosa_source_reconciliation_fail('The source-owned Ferguson image safety probe could not resolve its reviewed parent/configuration.');
    }
    $originalImageId = (int) $variation->get_image_id();
    $unrelatedImageId = CatalogueImporter::ensureMediaFile(
        '/media/catalogue-preview/scissors/scissors-sims-regular.webp',
        is_dir('/rosa-reference-media') ? '/rosa-reference-media' : ABSPATH . '../apps/web/public/media'
    );
    if ($unrelatedImageId <= 0 || $originalImageId <= 0) {
        rosa_source_reconciliation_fail('The Ferguson variation image guard fixture could not load both source images.');
    }
    $variation->set_image_id($unrelatedImageId);
    $variation->save();
    $guardedPreview = CatalogueSourceReconciler::preview();
    $variation->set_image_id($originalImageId);
    $variation->save();
    $blockedFerguson = array_filter(
        $guardedPreview['blocked'] ?? [],
        static fn (string $message): bool => str_contains($message, 'product-scissors-ferguson')
    );
    $scheduledFerguson = array_filter(
        $guardedPreview['actions'] ?? [],
        static fn (array $action): bool => ($action['canonicalId'] ?? '') === 'product-scissors-ferguson'
    );
    if ($blockedFerguson === [] || $scheduledFerguson !== []) {
        rosa_source_reconciliation_fail('The Ferguson source-image migration must block rather than overwrite a manually changed configuration image.');
    }

    $fergusonMediaRoot = is_dir('/rosa-reference-media') ? '/rosa-reference-media' : ABSPATH . '../apps/web/public/media';
    $legacyFergusonImages = [
        '04-2201' => CatalogueImporter::ensureMediaFile('/media/catalogue-preview/scissors/scissors-ferguson-right-cvd.webp', $fergusonMediaRoot),
        '04-2202' => CatalogueImporter::ensureMediaFile('/media/catalogue-preview/scissors/scissors-ferguson-front-cvd.webp', $fergusonMediaRoot),
    ];
    if (in_array(0, $legacyFergusonImages, true)) {
        rosa_source_reconciliation_fail('The legacy Ferguson source-image fixtures could not be loaded for migration coverage.');
    }
    foreach ($ferguson->get_children() as $childId) {
        $child = wc_get_product((int) $childId);
        if ($child instanceof WC_Product_Variation && isset($legacyFergusonImages[(string) $child->get_sku()])) {
            $child->set_image_id($legacyFergusonImages[(string) $child->get_sku()]);
            $child->save();
        }
    }
}

$baseline = CatalogueSourceReconciler::preview();
if (($baseline['blocked'] ?? []) !== []) {
    rosa_source_reconciliation_fail('The reviewed pre-migration records are blocked: ' . implode(' | ', $baseline['blocked']));
}

$pageTwoMergeActions = array_values(array_filter(
    $baseline['actions'] ?? [],
    static fn (array $action): bool => ($action['type'] ?? '') === 'merge-scissors-page-two-group'
));
$expectedPageTwoIds = [
    'product-scissors-operating-regular-straight-sharp-sharp',
    'product-scissors-operating-super-cut-straight-sharp-sharp',
    'product-scissors-operating-tungsten-carbide-straight-sharp-sharp',
    'product-scissors-mayo-regular-straight',
    'product-scissors-mayo-super-cut-straight',
    'product-scissors-mayo-tungsten-carbide-straight',
];
$actualPageTwoIds = array_values(array_map(static fn (array $action): string => (string) ($action['canonicalId'] ?? ''), $pageTwoMergeActions));
sort($actualPageTwoIds, SORT_STRING);
sort($expectedPageTwoIds, SORT_STRING);
if ($pageTwoMergeActions !== [] && $actualPageTwoIds !== $expectedPageTwoIds) {
    rosa_source_reconciliation_fail('The non-mutating source plan must merge exactly the six reviewed Scissors page-2 configuration groups.');
}
$pageTwoLegacyParentCount = array_sum(array_map(
    static fn (array $action): int => count(is_array($action['sourceParents'] ?? null) ? $action['sourceParents'] : []),
    $pageTwoMergeActions
));
$pageTwoVariationCount = array_sum(array_map(
    static fn (array $action): int => count(is_array($action['variations'] ?? null) ? $action['variations'] : []),
    $pageTwoMergeActions
));
if (($pageTwoMergeActions !== [] && ($pageTwoLegacyParentCount !== 24 || $pageTwoVariationCount !== 78))
    || ($pageTwoMergeActions === [] && ($pageTwoLegacyParentCount !== 0 || $pageTwoVariationCount !== 0))) {
    rosa_source_reconciliation_fail(sprintf(
        'The page-2 merge plan must account for all 24 existing parents and all 78 variation identities; found %d parents and %d variations.',
        $pageTwoLegacyParentCount,
        $pageTwoVariationCount
    ));
}

$pageThreeMergeActions = array_values(array_filter(
    $baseline['actions'] ?? [],
    static fn (array $action): bool => ($action['type'] ?? '') === 'merge-scissors-page-three-group'
));
$expectedPageThreeIds = [
    'product-scissors-metzenbaum-regular',
    'product-scissors-metzenbaum-super-cut',
    'product-scissors-metzenbaum-tungsten-carbide',
];
$actualPageThreeIds = array_values(array_map(static fn (array $action): string => (string) ($action['canonicalId'] ?? ''), $pageThreeMergeActions));
sort($actualPageThreeIds, SORT_STRING);
sort($expectedPageThreeIds, SORT_STRING);
if ($pageThreeMergeActions !== [] && $actualPageThreeIds !== $expectedPageThreeIds) {
    rosa_source_reconciliation_fail('The source plan must merge exactly the three reviewed Scissors page-3 finish groups.');
}
$pageThreeLegacyParentCount = array_sum(array_map(
    static fn (array $action): int => count(is_array($action['sourceParents'] ?? null) ? $action['sourceParents'] : []),
    $pageThreeMergeActions
));
$pageThreeVariationCount = array_sum(array_map(
    static fn (array $action): int => count(is_array($action['variations'] ?? null) ? $action['variations'] : []),
    $pageThreeMergeActions
));
if (($pageThreeMergeActions !== [] && ($pageThreeLegacyParentCount !== 6 || $pageThreeVariationCount !== 36))
    || ($pageThreeMergeActions === [] && ($pageThreeLegacyParentCount !== 0 || $pageThreeVariationCount !== 0))) {
    rosa_source_reconciliation_fail(sprintf(
        'The page-3 merge plan must preserve six source parents and all 36 variation identities; found %d parents and %d variations.',
        $pageThreeLegacyParentCount,
        $pageThreeVariationCount
    ));
}

$editedPageThreeParent = $pageThreeMergeActions[0]['sourceParents'][0] ?? null;
$editedPageThreeId = is_array($editedPageThreeParent)
    ? (int) ($editedPageThreeParent['productId'] ?? 0)
    : (int) (rosa_source_reconciliation_parent($expectedPageThreeIds[0]) ?? 0);
$editedPageThreeProduct = $editedPageThreeId > 0 ? wc_get_product($editedPageThreeId) : null;
if (! $editedPageThreeProduct instanceof WC_Product) {
    rosa_source_reconciliation_fail('The page-3 guard fixture must resolve one source parent without changing product data.');
}
$pageThreeOriginalTitle = $editedPageThreeProduct->get_name();
$editedPageThreeProduct->set_name('QA client-edited Metzenbaum parent — preserve');
$editedPageThreeProduct->save();
$guardedPageThreePreview = CatalogueSourceReconciler::preview();
$editedPageThreeProduct->set_name($pageThreeOriginalTitle);
$editedPageThreeProduct->save();
$guardedPageThree = array_filter(
    $guardedPageThreePreview['blocked'] ?? [],
    static fn (string $message): bool => str_contains($message, 'product-scissors-metzenbaum-')
        || str_contains($message, 'Scissors page 3')
);
$scheduledPageThree = array_filter(
    $guardedPageThreePreview['actions'] ?? [],
    static fn (array $action): bool => ($action['type'] ?? '') === 'merge-scissors-page-three-group'
);
if ($guardedPageThree === [] || $scheduledPageThree !== []) {
    rosa_source_reconciliation_fail('A client-edited Metzenbaum source parent must stop every page-3 merge until reviewed.');
}
$pageThreeVariationIdsBefore = [];
foreach ($pageThreeMergeActions as $action) {
    foreach (($action['variations'] ?? []) as $variationAction) {
        $sku = (string) ($variationAction['codeEntry']['code'] ?? '');
        $pageThreeVariationIdsBefore[$sku] = (int) ($variationAction['variationId'] ?? 0);
    }
}

// A single client-edited source parent must block the complete merge plan;
// the preview must never silently absorb a non-source-owned record.
$editedSourceParent = $pageTwoMergeActions[0]['sourceParents'][0] ?? null;
$editedSourceId = is_array($editedSourceParent)
    ? (int) ($editedSourceParent['productId'] ?? 0)
    : (int) (rosa_source_reconciliation_parent($expectedPageTwoIds[0]) ?? 0);
$editedSourceProduct = $editedSourceId > 0 ? wc_get_product($editedSourceId) : null;
if (! $editedSourceProduct instanceof WC_Product) {
    rosa_source_reconciliation_fail('The page-2 guard fixture must resolve a source parent without changing product data.');
}
$sourceParentOriginalTitle = $editedSourceProduct->get_name();
$editedSourceProduct->set_name('QA client-edited scissors parent — preserve');
$editedSourceProduct->save();
$guardedPageTwoPreview = CatalogueSourceReconciler::preview();
$editedSourceProduct->set_name($sourceParentOriginalTitle);
$editedSourceProduct->save();
$guardedPageTwo = array_filter(
    $guardedPageTwoPreview['blocked'] ?? [],
    static fn (string $message): bool => str_contains($message, 'product-scissors-')
        || str_contains($message, 'Scissors')
);
$scheduledPageTwo = array_filter(
    $guardedPageTwoPreview['actions'] ?? [],
    static fn (array $action): bool => in_array(
        ($action['type'] ?? ''),
        ['merge-scissors-page-two-group', 'repair-scissors-page-two-variation-attributes'],
        true
    )
);
if ($guardedPageTwo === [] || $scheduledPageTwo !== []) {
    rosa_source_reconciliation_fail('A client-edited Scissors page-2 parent must stop all page-2 merging until reviewed.');
}

$fergusonRepairActions = array_values(array_filter(
    $baseline['actions'] ?? [],
    static fn (array $action): bool => ($action['type'] ?? '') === 'repair-variation-media'
        && ($action['canonicalId'] ?? '') === 'product-scissors-ferguson'
));
$fergusonNeedsRepair = false;
if ($fergusonId !== null) {
    $ferguson = wc_get_product($fergusonId);
    if ($ferguson instanceof WC_Product_Variable) {
        foreach ($ferguson->get_children() as $childId) {
            $child = wc_get_product((int) $childId);
            if (! $child instanceof WC_Product_Variation) {
                continue;
            }
            $imageId = (int) $child->get_image_id();
            $sourcePath = $imageId > 0 ? (string) get_post_meta($imageId, CatalogueImporter::SOURCE_PATH_META, true) : '';
            if (str_ends_with($sourcePath, 'scissors-ferguson-right-cvd.webp')
                || str_ends_with($sourcePath, 'scissors-ferguson-right-cvd.avif')
                || str_ends_with($sourcePath, 'scissors-ferguson-front-cvd.webp')
                || str_ends_with($sourcePath, 'scissors-ferguson-front-cvd.avif')) {
                $fergusonNeedsRepair = true;
            }
        }
    }
}
if (count($fergusonRepairActions) !== ($fergusonNeedsRepair ? 1 : 0)) {
    rosa_source_reconciliation_fail('The dry run must schedule the Ferguson image migration only for the reviewed previous image assignment.');
}

$preApplyParentCount = (int) wp_count_posts('product')->publish;
$previewAgain = CatalogueSourceReconciler::preview();
if ($baseline !== $previewAgain || (int) wp_count_posts('product')->publish !== $preApplyParentCount) {
    rosa_source_reconciliation_fail('The dry-run preview changed state or produced a non-deterministic plan.');
}

$planned = [
    'renamed' => 0,
    'linkedLegacy' => 0,
    'repairedVariationMedia' => 0,
    'repairedVariationAttributes' => 0,
    'archivedDuplicates' => 0,
    'mergedParents' => 0,
];
foreach ($baseline['actions'] as $action) {
    if (in_array(($action['type'] ?? ''), ['merge-scissors-page-two-group', 'merge-scissors-page-three-group'], true)) {
        $planned['renamed']++;
        $planned['mergedParents'] += max(0, count($action['sourceParents'] ?? []) - 1);
    } elseif (in_array(($action['type'] ?? ''), ['correct-parent', 'finalize-parent-slug', 'correct-title'], true)) {
        $planned['renamed']++;
    } elseif (($action['type'] ?? '') === 'link-legacy-parent') {
        $planned['linkedLegacy']++;
    } elseif (($action['type'] ?? '') === 'repair-variation-media') {
        $repairProduct = wc_get_product((int) ($action['productId'] ?? 0));
        $variationsBySku = [];
        if ($repairProduct instanceof WC_Product_Variable) {
            foreach ($repairProduct->get_children() as $childId) {
                $child = wc_get_product((int) $childId);
                if ($child instanceof WC_Product_Variation) {
                    $variationsBySku[(string) $child->get_sku()] = $child;
                }
            }
        }
        foreach (($action['target']['catalogueCodes'] ?? []) as $codeEntry) {
            if (empty($codeEntry['mediaPath'])) {
                continue;
            }
            $child = $variationsBySku[(string) ($codeEntry['code'] ?? '')] ?? null;
            if (! $child instanceof WC_Product_Variation) {
                continue;
            }
            $currentImageId = (int) $child->get_image_id();
            $currentSource = $currentImageId > 0
                ? (string) get_post_meta($currentImageId, CatalogueImporter::SOURCE_PATH_META, true)
                : '';
            $targetPaths = array_filter([
                (string) ($codeEntry['mediaFallbackPath'] ?? ''),
                (string) ($codeEntry['mediaPath'] ?? ''),
            ]);
            $targetImageIds = [];
            foreach ($targetPaths as $targetPath) {
                $ids = get_posts([
                    'post_type' => 'attachment',
                    'post_status' => 'inherit',
                    'posts_per_page' => 1,
                    'fields' => 'ids',
                    'meta_key' => CatalogueImporter::SOURCE_PATH_META,
                    'meta_value' => $targetPath,
                ]);
                if ($ids !== []) {
                    $targetImageIds[] = (int) $ids[0];
                }
            }
            $expectedImageId = $targetImageIds[0] ?? 0;
            if (($expectedImageId > 0 && $currentImageId !== $expectedImageId)
                || ($expectedImageId === 0 && ($currentImageId === 0 || str_starts_with($currentSource, '/media/catalogue-preview/')))) {
                $planned['repairedVariationMedia']++;
            }
        }
    } elseif (($action['type'] ?? '') === 'repair-scissors-page-two-variation-attributes') {
        $planned['repairedVariationAttributes'] += count($action['variations'] ?? []);
    } elseif (($action['type'] ?? '') === 'archive-duplicate') {
        $planned['archivedDuplicates']++;
    }
}

$mediaRoot = is_dir('/rosa-reference-media') ? '/rosa-reference-media' : ABSPATH . '../apps/web/public/media';
$result = CatalogueSourceReconciler::apply($mediaRoot);
if (($result['renamed'] ?? -1) !== $planned['renamed']
    || ($result['linkedLegacy'] ?? -1) !== $planned['linkedLegacy']
    || ($result['repairedVariationMedia'] ?? -1) !== $planned['repairedVariationMedia']
    || ($result['repairedVariationAttributes'] ?? -1) !== $planned['repairedVariationAttributes']
    || ($result['archivedDuplicates'] ?? -1) !== $planned['archivedDuplicates']
    || ($result['mergedParents'] ?? -1) !== $planned['mergedParents']) {
    rosa_source_reconciliation_fail('The migration result must match the exact operations shown by its non-mutating preview.');
}

$dataset = CatalogueImporter::getCanonicalDataset();
$families = CatalogueImporter::ensureFamilies(new FamilyService(), $mediaRoot);
CatalogueImporter::ensureProducts($families, $mediaRoot);

foreach (($dataset['products'] ?? []) as $entry) {
    $id = (string) ($entry['id'] ?? '');
    if (! str_starts_with($id, 'product-scissors-')) {
        continue;
    }
    $productId = rosa_source_reconciliation_parent($id);
    $product = $productId ? wc_get_product($productId) : null;
    if (! $product instanceof WC_Product || $product instanceof WC_Product_Variation) {
        rosa_source_reconciliation_fail("Corrected Scissors identity {$id} must resolve to one preserved parent.");
    }
    if ($product->get_name() !== ($entry['name'] ?? '') || get_post_field('post_name', $productId) !== ($entry['slug'] ?? '')) {
        rosa_source_reconciliation_fail("Corrected Scissors title/URL was not applied for {$id}.");
    }
    $expectedCodes = array_values(array_unique(array_map(static fn (array $row): string => (string) ($row['code'] ?? ''), $entry['catalogueCodes'] ?? [])));
    sort($expectedCodes, SORT_STRING);
    if (rosa_source_reconciliation_codes($product) !== $expectedCodes) {
        rosa_source_reconciliation_fail("The source correction changed or lost variation IDs/SKUs for {$id}.");
    }
}

$mergedPageTwoVariations = 0;
foreach ($expectedPageTwoIds as $canonicalId) {
    $entry = null;
    foreach (($dataset['products'] ?? []) as $candidate) {
        if ((string) ($candidate['id'] ?? '') === $canonicalId) {
            $entry = $candidate;
            break;
        }
    }
    $parentId = rosa_source_reconciliation_parent($canonicalId);
    $parent = $parentId ? wc_get_product($parentId) : null;
    if (! is_array($entry) || ! $parent instanceof WC_Product_Variable
        || count($parent->get_children()) !== count($entry['catalogueCodes'] ?? [])) {
        rosa_source_reconciliation_fail("Merged page-2 canonical parent {$canonicalId} must own every reviewed configuration exactly once.");
    }

    $variationsBySku = [];
    foreach ($parent->get_children() as $childId) {
        $child = wc_get_product((int) $childId);
        if ($child instanceof WC_Product_Variation) {
            $variationsBySku[(string) $child->get_sku()] = $child;
        }
    }
    foreach (($entry['catalogueCodes'] ?? []) as $codeEntry) {
        $sku = (string) ($codeEntry['code'] ?? '');
        $variation = $variationsBySku[$sku] ?? null;
        $attributes = $variation instanceof WC_Product_Variation ? $variation->get_attributes() : [];
        if (! $variation instanceof WC_Product_Variation
            || (int) $variation->get_parent_id() !== $parentId
            || (string) ($attributes['size'] ?? $attributes['pa_size'] ?? '') !== (string) ($codeEntry['size'] ?? '')
            || (string) ($attributes['direction'] ?? $attributes['pa_direction'] ?? '') !== (string) ($codeEntry['direction'] ?? '')
            || (string) ($attributes['blade-configuration'] ?? $attributes['pa_blade-configuration'] ?? '') !== (string) ($codeEntry['bladeConfiguration'] ?? '')
            || (int) $variation->get_image_id() !== (int) $parent->get_image_id()) {
            rosa_source_reconciliation_fail("Merged page-2 reference {$sku} must retain its variation ID, exact attributes, and approved image.");
        }
        $mergedPageTwoVariations++;
    }

    foreach (($entry['legacyParents'] ?? []) as $legacyParent) {
        if ((string) ($legacyParent['id'] ?? '') === $canonicalId) {
            continue;
        }
        $legacyMatches = get_posts([
            'post_type' => 'product',
            'post_status' => 'any',
            'post_parent' => 0,
            'posts_per_page' => 2,
            'fields' => 'ids',
            'meta_key' => CatalogueImporter::PRODUCT_ID_META,
            'meta_value' => (string) ($legacyParent['id'] ?? ''),
        ]);
        if (count($legacyMatches) !== 1) {
            rosa_source_reconciliation_fail('A merged page-2 source parent must remain as exactly one archived legacy alias.');
        }
        $legacyId = (int) $legacyMatches[0];
        if (get_post_status($legacyId) !== 'draft'
            || (int) get_post_meta($legacyId, CatalogueSourceReconciler::LEGACY_ALIAS_TARGET_META, true) !== $parentId
            || ! is_array(get_post_meta($legacyId, CatalogueSourceReconciler::LEGACY_ALIAS_VARIATIONS_META, true))) {
            rosa_source_reconciliation_fail('Archived page-2 parents must preserve a variation-aware quote alias to the canonical target.');
        }
    }
}
if ($mergedPageTwoVariations !== 78) {
    rosa_source_reconciliation_fail(sprintf('Expected all 78 page-2 variations after merge, found %d.', $mergedPageTwoVariations));
}

$mergedPageThreeVariations = 0;
foreach ($expectedPageThreeIds as $canonicalId) {
    $entry = null;
    foreach (($dataset['products'] ?? []) as $candidate) {
        if ((string) ($candidate['id'] ?? '') === $canonicalId) {
            $entry = $candidate;
            break;
        }
    }
    $parentId = rosa_source_reconciliation_parent($canonicalId);
    $parent = $parentId ? wc_get_product($parentId) : null;
    if (! is_array($entry) || ! $parent instanceof WC_Product_Variable
        || count($parent->get_children()) !== count($entry['catalogueCodes'] ?? [])) {
        rosa_source_reconciliation_fail("Merged page-3 canonical parent {$canonicalId} must own every reviewed configuration exactly once.");
    }

    $parentImageId = (int) $parent->get_image_id();
    $parentImageSource = $parentImageId > 0
        ? (string) get_post_meta($parentImageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    if ($parentImageId <= 0 || ! str_ends_with($parentImageSource, basename((string) ($entry['mediaFallbackPath'] ?? '')))) {
        rosa_source_reconciliation_fail("Merged page-3 parent {$canonicalId} must use its exact short-instrument source image.");
    }

    $availableAttributes = $parent->get_variation_attributes();
    if (! in_array('Blunt', array_values($availableAttributes['Point Style'] ?? []), true)) {
        rosa_source_reconciliation_fail("Merged page-3 parent {$canonicalId} must expose the source-listed Point Style selector.");
    }

    $variationsBySku = [];
    foreach ($parent->get_children() as $childId) {
        $child = wc_get_product((int) $childId);
        if ($child instanceof WC_Product_Variation) {
            $variationsBySku[(string) $child->get_sku()] = $child;
        }
    }
    foreach (($entry['catalogueCodes'] ?? []) as $codeEntry) {
        $sku = (string) ($codeEntry['code'] ?? '');
        $variation = $variationsBySku[$sku] ?? null;
        $attributes = $variation instanceof WC_Product_Variation ? $variation->get_attributes() : [];
        $imageId = $variation instanceof WC_Product_Variation ? (int) $variation->get_image_id() : 0;
        $imageSource = $imageId > 0 ? (string) get_post_meta($imageId, CatalogueImporter::SOURCE_PATH_META, true) : '';
        if (! $variation instanceof WC_Product_Variation
            || (int) $variation->get_parent_id() !== $parentId
            || (isset($pageThreeVariationIdsBefore[$sku]) && (int) $pageThreeVariationIdsBefore[$sku] !== (int) $variation->get_id())
            || (string) ($attributes['size'] ?? $attributes['pa_size'] ?? '') !== (string) ($codeEntry['size'] ?? '')
            || (string) ($attributes['direction'] ?? $attributes['pa_direction'] ?? '') !== (string) ($codeEntry['direction'] ?? '')
            || (string) ($attributes['point-style'] ?? $attributes['pa_point-style'] ?? '') !== (string) ($codeEntry['pointStyle'] ?? '')
            || ! str_ends_with($imageSource, basename((string) ($codeEntry['mediaFallbackPath'] ?? '')))) {
            rosa_source_reconciliation_fail("Merged page-3 reference {$sku} must retain its variation identity, exact attributes, and size-matched image.");
        }
        $mergedPageThreeVariations++;
    }

    $archivedAliases = 0;
    $keptSourceIds = array_map('strval', (array) get_post_meta($parentId, '_rosa_legacy_source_parent_ids', true));
    foreach (($entry['legacyParents'] ?? []) as $legacyParent) {
        $legacyCanonicalId = (string) ($legacyParent['id'] ?? '');
        $legacyMatches = get_posts([
            'post_type' => 'product',
            'post_status' => 'any',
            'post_parent' => 0,
            'posts_per_page' => 2,
            'fields' => 'ids',
            'meta_key' => CatalogueImporter::PRODUCT_ID_META,
            'meta_value' => $legacyCanonicalId,
        ]);
        if ($legacyMatches === [] && in_array($legacyCanonicalId, $keptSourceIds, true)) {
            continue;
        }
        if (count($legacyMatches) !== 1) {
            rosa_source_reconciliation_fail('A page-3 source identity must either be preserved as the canonical keeper or remain as one draft alias.');
        }
        $legacyProductId = (int) $legacyMatches[0];
        $aliasVariations = (array) get_post_meta($legacyProductId, CatalogueSourceReconciler::LEGACY_ALIAS_VARIATIONS_META, true);
        if (get_post_status($legacyProductId) !== 'draft'
            || (int) get_post_meta($legacyProductId, CatalogueSourceReconciler::LEGACY_ALIAS_TARGET_META, true) !== $parentId
            || count($aliasVariations) !== 6) {
            rosa_source_reconciliation_fail('Archived page-3 source parents must preserve exact variation-aware quote aliases.');
        }
        $archivedAliases++;
    }
    if ($archivedAliases !== 1) {
        rosa_source_reconciliation_fail('Each page-3 finish group must preserve its curved legacy parent as exactly one hidden alias.');
    }
}
if ($mergedPageThreeVariations !== 36) {
    rosa_source_reconciliation_fail(sprintf('Expected all 36 page-3 variations after merge, found %d.', $mergedPageThreeVariations));
}

$pageTwoLegacyAliasRows = array_values(array_filter(
    rosa_quote_request_legacy_alias_payload(),
    static fn (array $row): bool => (int) ($row['source']['variationId'] ?? 0) > 0
        && in_array((string) ($row['source']['sku'] ?? ''), array_column(array_merge(...array_map(
            static fn (array $entry): array => $entry['catalogueCodes'] ?? [],
            array_filter($dataset['products'] ?? [], static fn (array $entry): bool => in_array((string) ($entry['id'] ?? ''), $expectedPageTwoIds, true))
        )), 'code'), true)
));
if (count($pageTwoLegacyAliasRows) !== 57) {
    rosa_source_reconciliation_fail(sprintf('Persisted page-2 lines from archived parents must expose 57 exact variation aliases; found %d.', count($pageTwoLegacyAliasRows)));
}
$pageThreeCodes = [];
foreach (($dataset['products'] ?? []) as $entry) {
    if (in_array((string) ($entry['id'] ?? ''), $expectedPageThreeIds, true)) {
        foreach (($entry['catalogueCodes'] ?? []) as $codeEntry) {
            $pageThreeCodes[] = (string) ($codeEntry['code'] ?? '');
        }
    }
}
$pageThreeLegacyAliasRows = array_values(array_filter(
    rosa_quote_request_legacy_alias_payload(),
    static fn (array $row): bool => (int) ($row['source']['variationId'] ?? 0) > 0
        && in_array((string) ($row['source']['sku'] ?? ''), $pageThreeCodes, true)
));
if (count($pageThreeLegacyAliasRows) !== 18) {
    rosa_source_reconciliation_fail(sprintf('Persisted page-3 quote lines from archived parents must expose 18 exact variation aliases; found %d.', count($pageThreeLegacyAliasRows)));
}
$pageThreeQuoteAlias = $pageThreeLegacyAliasRows[0] ?? null;
$pageThreeSource = is_array($pageThreeQuoteAlias) ? ($pageThreeQuoteAlias['source'] ?? []) : [];
$pageThreeTarget = is_array($pageThreeQuoteAlias) ? ($pageThreeQuoteAlias['target'] ?? []) : [];
$pageThreeCanonicalLine = is_array($pageThreeQuoteAlias)
    ? rosa_quote_submission_canonical_item([
        'productId' => (int) ($pageThreeSource['productId'] ?? 0),
        'variationId' => (int) ($pageThreeSource['variationId'] ?? 0),
        'sku' => (string) ($pageThreeSource['sku'] ?? ''),
        'quantity' => 3,
    ])
    : null;
if (! is_array($pageThreeQuoteAlias)
    || (int) ($pageThreeSource['variationId'] ?? 0) !== (int) ($pageThreeTarget['variationId'] ?? 0)
    || (int) ($pageThreeCanonicalLine['variationId'] ?? 0) !== (int) ($pageThreeTarget['variationId'] ?? 0)
    || (int) ($pageThreeCanonicalLine['quantity'] ?? 0) !== 3
    || ! in_array((string) ($pageThreeCanonicalLine['title'] ?? ''), ['Metzenbaum Scissors, Regular', 'Metzenbaum Scissors, Super Cut', 'TC Metzenbaum Scissors'], true)
    || ! str_contains((string) ($pageThreeCanonicalLine['configuration'] ?? ''), 'Blunt')
    || (string) ($pageThreeCanonicalLine['configuration'] ?? '') === (string) ($pageThreeSource['sku'] ?? '')) {
    rosa_source_reconciliation_fail('A persisted page-3 quote line must recover canonical product name, readable blunt-point configuration, exact variation identity, and quantity.');
}
$tamperedPageThreeAlias = rosa_quote_submission_canonical_item([
    'productId' => (int) ($pageThreeSource['productId'] ?? 0),
    'variationId' => (int) ($pageThreeSource['variationId'] ?? 0),
    'sku' => '99-TAMPERED',
    'quantity' => 3,
]);
if ($tamperedPageThreeAlias !== null) {
    rosa_source_reconciliation_fail('Page-3 display aliases must not allow a tampered variation SKU through quote submission validation.');
}
$quoteAlias = $pageTwoLegacyAliasRows[0] ?? null;
$quoteAliasSource = is_array($quoteAlias) ? ($quoteAlias['source'] ?? []) : [];
$quoteAliasTarget = is_array($quoteAlias) ? ($quoteAlias['target'] ?? []) : [];
$quoteAliasCanonical = is_array($quoteAlias)
    ? rosa_quote_submission_canonical_item([
        'productId' => (int) ($quoteAliasSource['productId'] ?? 0),
        'variationId' => (int) ($quoteAliasSource['variationId'] ?? 0),
        'sku' => (string) ($quoteAliasSource['sku'] ?? ''),
        'quantity' => 4,
    ])
    : null;
if (! is_array($quoteAlias)
    || (int) ($quoteAliasSource['variationId'] ?? 0) !== (int) ($quoteAliasTarget['variationId'] ?? 0)
    || (int) ($quoteAliasCanonical['productId'] ?? 0) !== (int) ($quoteAliasTarget['productId'] ?? 0)
    || (int) ($quoteAliasCanonical['variationId'] ?? 0) !== (int) ($quoteAliasTarget['variationId'] ?? 0)
    || (int) ($quoteAliasCanonical['quantity'] ?? 0) !== 4
    || trim((string) ($quoteAliasCanonical['title'] ?? '')) === ''
    || trim((string) ($quoteAliasCanonical['configuration'] ?? '')) === (string) ($quoteAliasSource['sku'] ?? '')) {
    rosa_source_reconciliation_fail('A persisted variable quote line from an archived page-2 parent must hydrate its product name/configuration and canonicalize server-side without losing identity or quantity.');
}
$tamperedAliasCanonical = rosa_quote_submission_canonical_item([
    'productId' => (int) ($quoteAliasSource['productId'] ?? 0),
    'variationId' => (int) ($quoteAliasSource['variationId'] ?? 0),
    'sku' => '99-TAMPERED',
    'quantity' => 4,
]);
if ($tamperedAliasCanonical !== null) {
    rosa_source_reconciliation_fail('A variation-aware legacy display alias must not make a tampered SKU pass server-side quote validation.');
}

$repairSku = '04-0121';
$repairVariationId = (int) wc_get_product_id_by_sku($repairSku);
$repairVariation = $repairVariationId > 0 ? wc_get_product($repairVariationId) : null;
$repairCodeEntry = null;
foreach (($dataset['products'] ?? []) as $entry) {
    if (! in_array((string) ($entry['id'] ?? ''), $expectedPageTwoIds, true)) {
        continue;
    }
    foreach (($entry['catalogueCodes'] ?? []) as $codeEntry) {
        if ((string) ($codeEntry['code'] ?? '') === $repairSku) {
            $repairCodeEntry = $codeEntry;
            break 2;
        }
    }
}
if (! $repairVariation instanceof WC_Product_Variation || ! is_array($repairCodeEntry)) {
    rosa_source_reconciliation_fail('The page-2 attribute-key repair fixture could not resolve its exact source variation.');
}
$repairVariation->set_attributes([
    'size' => (string) ($repairCodeEntry['size'] ?? ''),
    'direction' => (string) ($repairCodeEntry['direction'] ?? ''),
    'blade_configuration' => (string) ($repairCodeEntry['bladeConfiguration'] ?? ''),
]);
$repairVariation->save();
$attributePreview = CatalogueSourceReconciler::preview();
$attributeRepairActions = array_values(array_filter(
    $attributePreview['actions'] ?? [],
    static fn (array $action): bool => ($action['type'] ?? '') === 'repair-scissors-page-two-variation-attributes'
        && (int) ($action['productId'] ?? 0) === (int) $repairVariation->get_parent_id()
));
if (($attributePreview['blocked'] ?? []) !== [] || count($attributeRepairActions) !== 1
    || count($attributeRepairActions[0]['variations'] ?? []) !== 1
    || (int) ($attributeRepairActions[0]['variations'][0]['variationId'] ?? 0) !== $repairVariationId) {
    rosa_source_reconciliation_fail('The dry run must isolate and identify only the exact generated blade-attribute key mismatch.');
}
$attributeRepair = CatalogueSourceReconciler::apply($mediaRoot);
$fixedVariation = wc_get_product($repairVariationId);
$fixedAttributes = $fixedVariation instanceof WC_Product_Variation ? $fixedVariation->get_attributes() : [];
if (($attributeRepair['repairedVariationAttributes'] ?? 0) !== 1
    || (string) ($fixedAttributes['blade-configuration'] ?? '') !== (string) ($repairCodeEntry['bladeConfiguration'] ?? '')
    || metadata_exists('post', $repairVariationId, 'attribute_blade_configuration')) {
    rosa_source_reconciliation_fail('The approved blade-attribute repair must store the sanitized WooCommerce key and remove only the known broken meta key.');
}

$fergusonId = rosa_source_reconciliation_parent('product-scissors-ferguson');
$ferguson = $fergusonId ? wc_get_product($fergusonId) : null;
if ($ferguson instanceof WC_Product_Variable) {
    $expectedFergusonImages = [
        '04-2201' => 'scissors-ferguson-right-cvd-detail.webp',
        '04-2202' => 'scissors-ferguson-front-cvd-detail.webp',
    ];
    foreach ($ferguson->get_children() as $childId) {
        $child = wc_get_product((int) $childId);
        if (! $child instanceof WC_Product_Variation) {
            continue;
        }
        $sku = (string) $child->get_sku();
        $imageId = (int) $child->get_image_id();
        $sourcePath = $imageId > 0 ? (string) get_post_meta($imageId, CatalogueImporter::SOURCE_PATH_META, true) : '';
        if (! str_ends_with($sourcePath, $expectedFergusonImages[$sku] ?? '__not-a-valid-code__')) {
            rosa_source_reconciliation_fail("Ferguson variation {$sku} must retain its exact full-instrument/source-detail composite after migration.");
        }
    }
}

$stevensId = rosa_source_reconciliation_parent('product-scissors-stevens-regular');
$stevens = $stevensId ? wc_get_product($stevensId) : null;
if (! $stevens instanceof WC_Product_Variable || rosa_source_reconciliation_codes($stevens) !== ['04-0901', '04-0911']) {
    rosa_source_reconciliation_fail('Stevens Regular must be a single variable product with both source-verified references.');
}
$directionBySku = [];
$expectedImageBySku = [
    '04-0901' => 'scissors-stevens-regular-straight.webp',
    '04-0911' => 'scissors-stevens-regular-curved.webp',
];
foreach ($stevens->get_children() as $variationId) {
    $variation = wc_get_product((int) $variationId);
    if (! $variation instanceof WC_Product_Variation) {
        continue;
    }
    $sku = (string) $variation->get_sku();
    $attributes = $variation->get_attributes();
    $direction = (string) ($attributes['direction'] ?? $attributes['pa_direction'] ?? '');
    $directionBySku[$sku] = strtolower($direction);
    $imageId = (int) $variation->get_image_id();
    $sourcePath = $imageId > 0 ? (string) get_post_meta($imageId, CatalogueImporter::SOURCE_PATH_META, true) : '';
    if ($sourcePath === '' || ! str_ends_with($sourcePath, $expectedImageBySku[$sku] ?? '__not-a-valid-code__')) {
        rosa_source_reconciliation_fail("Stevens variation {$sku} must retain its own source-verified image.");
    }
}
if (($directionBySku['04-0901'] ?? '') !== 'straight' || ($directionBySku['04-0911'] ?? '') !== 'curved') {
    rosa_source_reconciliation_fail('Stevens Regular straight/curved variation attributes must remain distinct and selectable.');
}

$duplicateId = rosa_source_reconciliation_parent('product_scalpel_handle_3');
$duplicate = $duplicateId ? wc_get_product($duplicateId) : null;
$roundId = rosa_source_reconciliation_parent('product-knives-round-straight');
if (! $duplicate instanceof WC_Product
    || $duplicate->get_status() !== 'draft'
    || $duplicate->get_catalog_visibility() !== 'hidden'
    || $duplicate->get_sku() !== ''
    || (int) get_post_meta($duplicateId, CatalogueSourceReconciler::LEGACY_ALIAS_TARGET_META, true) !== (int) $roundId
    || ! $roundId) {
    rosa_source_reconciliation_fail('The erroneous 18-0644 Knife parent must be retained as a hidden, non-public legacy alias to Round Scalpel Handle — Straight.');
}

$wrongStraightImage = CatalogueImporter::ensureMediaFile(
    '/media/catalogue-preview/scissors/scissors-iris-regular-straight.webp',
    $mediaRoot
);
$wrongCurvedImage = CatalogueImporter::ensureMediaFile(
    '/media/catalogue-preview/scissors/scissors-iris-regular-curved.webp',
    $mediaRoot
);
if ($wrongStraightImage <= 0 || $wrongCurvedImage <= 0) {
    rosa_source_reconciliation_fail('The isolated regression fixture must load the audited stale source-owned Scissors images.');
}
foreach ($stevens->get_children() as $variationId) {
    $variation = wc_get_product((int) $variationId);
    if (! $variation instanceof WC_Product_Variation) {
        continue;
    }
    $variation->set_image_id((string) $variation->get_sku() === '04-0911' ? $wrongCurvedImage : $wrongStraightImage);
    $variation->save();
}

$mediaPreview = CatalogueSourceReconciler::preview();
$mediaActions = array_values(array_filter(
    $mediaPreview['actions'] ?? [],
    static fn (array $action): bool => ($action['type'] ?? '') === 'repair-variation-media'
        && (int) ($action['productId'] ?? 0) === (int) $stevensId
));
if (($mediaPreview['blocked'] ?? []) !== [] || count($mediaActions) !== 1) {
    rosa_source_reconciliation_fail('The dry run must identify exactly one safe repair for source-owned stale Stevens variation images.');
}
foreach ($stevens->get_children() as $variationId) {
    $variation = wc_get_product((int) $variationId);
    $imageId = $variation instanceof WC_Product_Variation ? (int) $variation->get_image_id() : 0;
    $path = $imageId > 0 ? (string) get_post_meta($imageId, CatalogueImporter::SOURCE_PATH_META, true) : '';
    if (! str_contains($path, 'scissors-iris-regular-')) {
        rosa_source_reconciliation_fail('Dry-run variation-media repair must not mutate either persisted source image.');
    }
}
$mediaRepair = CatalogueSourceReconciler::apply($mediaRoot);
if (($mediaRepair['repairedVariationMedia'] ?? 0) !== 2) {
    rosa_source_reconciliation_fail('The approved source-owned image repair must correct both straight and curved Stevens variation images.');
}
foreach ($stevens->get_children() as $variationId) {
    $variation = wc_get_product((int) $variationId);
    if (! $variation instanceof WC_Product_Variation) {
        continue;
    }
    $sku = (string) $variation->get_sku();
    $imageId = (int) $variation->get_image_id();
    $path = $imageId > 0 ? (string) get_post_meta($imageId, CatalogueImporter::SOURCE_PATH_META, true) : '';
    if ($path === '' || ! str_ends_with($path, $expectedImageBySku[$sku] ?? '__not-a-valid-code__')) {
        rosa_source_reconciliation_fail("Safe source-owned media repair did not restore the exact image for {$sku}.");
    }
}

$secondPreview = CatalogueSourceReconciler::preview();
if (($secondPreview['actions'] ?? []) !== [] || ($secondPreview['blocked'] ?? []) !== []) {
    rosa_source_reconciliation_fail('The source correction must be idempotent and produce no further actions on the second pass.');
}
$secondApply = CatalogueSourceReconciler::apply($mediaRoot);
if (($secondApply['renamed'] ?? -1) !== 0 || ($secondApply['linkedLegacy'] ?? -1) !== 0
    || ($secondApply['repairedVariationMedia'] ?? -1) !== 0 || ($secondApply['archivedDuplicates'] ?? -1) !== 0
    || ($secondApply['mergedParents'] ?? -1) !== 0) {
    rosa_source_reconciliation_fail('A second source migration pass must make no additional changes.');
}

echo "PASS: source-verified Scissors mappings and Knife duplicate reconciliation preserve parent/variation IDs and are idempotent\n";
