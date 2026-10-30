<?php

use RosaMedical\Core\Catalogue\CatalogueImporter;
use RosaMedical\Core\Catalogue\FamilyService;

if (! defined('ABSPATH')) {
    fwrite(STDERR, "Run this test through an isolated WordPress WP-CLI runtime.\n");
    exit(2);
}

/** @return never */
function rosa_idempotency_runtime_fail(string $message): void
{
    fwrite(STDERR, "FAIL: {$message}\n");
    exit(1);
}

/** @return array<string, mixed> */
function rosa_idempotency_snapshot(): array
{
    $parents = get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'post_parent' => 0,
        'posts_per_page' => -1,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::PRODUCT_ID_META,
    ]);

    $parentIds = array_map('intval', $parents);
    sort($parentIds);
    $canonicalParentIds = [];
    $legacyAliases = [];
    $variationIds = [];
    foreach ($parentIds as $parentId) {
        $aliasTarget = (int) get_post_meta($parentId, '_rosa_legacy_alias_to_product_id', true);
        if ($aliasTarget > 0) {
            $legacyAliases[$parentId] = [
                'target' => $aliasTarget,
                'reference' => (string) get_post_meta($parentId, '_rosa_legacy_alias_reference', true),
                'status' => (string) get_post_status($parentId),
            ];
            continue;
        }
        $canonicalId = (string) get_post_meta($parentId, CatalogueImporter::PRODUCT_ID_META, true);
        if ($canonicalId === '') {
            continue;
        }
        $canonicalParentIds[$canonicalId] = $parentId;
        $product = wc_get_product($parentId);
        if (! $product instanceof WC_Product || $product instanceof WC_Product_Variation) {
            rosa_idempotency_runtime_fail("Canonical product {$canonicalId} is not a top-level Woo product.");
        }
        foreach ($product->get_children() as $variationId) {
            $variationIds[] = (int) $variationId;
        }
    }
    ksort($canonicalParentIds);
    sort($variationIds);

    $attachmentIds = get_posts([
        'post_type' => 'attachment',
        'post_status' => 'inherit',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::SOURCE_PATH_META,
    ]);
    $attachmentIds = array_map('intval', $attachmentIds);
    sort($attachmentIds);

    $families = get_terms([
        'taxonomy' => 'product_cat',
        'hide_empty' => false,
        'fields' => 'ids',
        'slug' => ['scissors', 'cutters', 'punches', 'chisels', 'knives'],
    ]);
    $families = is_array($families) ? array_map('intval', $families) : [];
    sort($families);

    return [
        'families' => $families,
        'canonicalParents' => $canonicalParentIds,
        'legacyAliases' => $legacyAliases,
        'variationIds' => $variationIds,
        'attachmentIds' => $attachmentIds,
    ];
}

$mediaRoot = is_dir('/rosa-reference-media') ? '/rosa-reference-media' : ABSPATH . '../apps/web/public/media';
$families = CatalogueImporter::ensureFamilies(new FamilyService(), $mediaRoot);
CatalogueImporter::ensureProducts($families, $mediaRoot);
$first = rosa_idempotency_snapshot();

$families = CatalogueImporter::ensureFamilies(new FamilyService(), $mediaRoot);
CatalogueImporter::ensureProducts($families, $mediaRoot);
$second = rosa_idempotency_snapshot();

if ($first !== $second) {
    rosa_idempotency_runtime_fail('Second import changed canonical family, parent-product, variation or attachment identities.');
}
if (count($first['families']) !== 5) {
    rosa_idempotency_runtime_fail('Exactly five canonical families must exist after the import.');
}
$canonicalPath = ABSPATH . 'wp-content/plugins/rosa-medical-core/data/canonical-catalogue.json';
$canonicalManifest = is_file($canonicalPath) ? json_decode((string) file_get_contents($canonicalPath), true) : null;
$expectedCanonicalParents = is_array($canonicalManifest) && is_array($canonicalManifest['products'] ?? null)
    ? count($canonicalManifest['products'])
    : 0;
if ($expectedCanonicalParents === 0 || count($first['canonicalParents']) !== $expectedCanonicalParents) {
    rosa_idempotency_runtime_fail(sprintf(
        'The clean import must seed all %d canonical parent products from the active manifest; found %d.',
        $expectedCanonicalParents,
        count($first['canonicalParents'])
    ));
}

$pageFourPunches = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => str_contains((string) ($entry['mediaSourceUrl'] ?? ''), 'rosa-punches-catalogue.pdf#page=5')
));
if (count($pageFourPunches) !== 3) {
    rosa_idempotency_runtime_fail('Punches printed page 4 must import as three direction-specific products.');
}

$verifiedPageFourPunchReferences = 0;
foreach ($pageFourPunches as $entry) {
    $canonicalId = (string) ($entry['id'] ?? '');
    $parentIds = get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'post_parent' => 0,
        'posts_per_page' => 2,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::PRODUCT_ID_META,
        'meta_value' => $canonicalId,
    ]);
    if (count($parentIds) !== 1) {
        rosa_idempotency_runtime_fail("Punches page-4 product {$canonicalId} must import to one canonical parent.");
    }

    $parentId = (int) $parentIds[0];
    $parent = wc_get_product($parentId);
    $references = is_array($entry['catalogueCodes'] ?? null) ? $entry['catalogueCodes'] : [];
    $expectedImagePath = (string) ($entry['mediaFallbackPath'] ?? $entry['mediaPath'] ?? '');
    $parentImageId = $parent instanceof WC_Product ? (int) $parent->get_image_id() : 0;
    $parentImageSource = $parentImageId > 0
        ? (string) get_post_meta($parentImageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    if (! $parent instanceof WC_Product_Variable
        || $parent->get_name() !== (string) ($entry['name'] ?? '')
        || $parent->get_short_description() !== (string) ($entry['shortDescription'] ?? '')
        || $parent->get_description() !== (string) ($entry['description'] ?? '')
        || count($references) !== (str_contains($canonicalId, 'kerrison') ? 4 : 2)
        || $parentImageId <= 0
        || ! str_ends_with($parentImageSource, basename($expectedImagePath))) {
        rosa_idempotency_runtime_fail("Punches page-4 parent {$canonicalId} must expose its source name/summary and exact source-cropped image.");
    }

    $variationsBySku = [];
    foreach ($parent->get_children() as $variationId) {
        $variation = wc_get_product((int) $variationId);
        if ($variation instanceof WC_Product_Variation) {
            $variationsBySku[(string) $variation->get_sku()] = $variation;
        }
    }
    if (count($variationsBySku) !== count($references)) {
        rosa_idempotency_runtime_fail("Punches page-4 parent {$canonicalId} must retain only its printed reference variations.");
    }
    foreach ($references as $reference) {
        $code = (string) ($reference['code'] ?? '');
        $variation = $variationsBySku[$code] ?? null;
        if (! $variation instanceof WC_Product_Variation) {
            rosa_idempotency_runtime_fail("Punches page-4 reference {$code} must import as a real variation.");
        }
        $attributes = $variation->get_attributes();
        if ((string) ($attributes['size'] ?? $attributes['pa_size'] ?? '') !== (string) ($reference['size'] ?? '')
            || (int) $variation->get_image_id() !== $parentImageId) {
            rosa_idempotency_runtime_fail("Punches page-4 variation {$code} must retain its exact opening size and parent-matched image.");
        }
        $verifiedPageFourPunchReferences++;
    }
}
if ($verifiedPageFourPunchReferences !== 8) {
    rosa_idempotency_runtime_fail(sprintf('Expected eight Punches printed page-4 variations, found %d.', $verifiedPageFourPunchReferences));
}

$pageFivePunches = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => str_contains((string) ($entry['mediaSourceUrl'] ?? ''), 'rosa-punches-catalogue.pdf#page=6')
));
if (count($pageFivePunches) !== 1) {
    rosa_idempotency_runtime_fail('Punches printed page 5 must import as one Ferris-Smith-Kerrison product with a single three-axis selector.');
}
$entry = $pageFivePunches[0];
$canonicalId = (string) ($entry['id'] ?? '');
$parentIds = get_posts([
    'post_type' => 'product',
    'post_status' => 'any',
    'post_parent' => 0,
    'posts_per_page' => 2,
    'fields' => 'ids',
    'meta_key' => CatalogueImporter::PRODUCT_ID_META,
    'meta_value' => $canonicalId,
]);
if (count($parentIds) !== 1) {
    rosa_idempotency_runtime_fail('Ferris-Smith-Kerrison must import to exactly one canonical WooCommerce parent.');
}
$parentId = (int) $parentIds[0];
$parent = wc_get_product($parentId);
$references = is_array($entry['catalogueCodes'] ?? null) ? $entry['catalogueCodes'] : [];
$parentImageId = $parent instanceof WC_Product ? (int) $parent->get_image_id() : 0;
$parentImageSource = $parentImageId > 0
    ? (string) get_post_meta($parentImageId, CatalogueImporter::SOURCE_PATH_META, true)
    : '';
if (! $parent instanceof WC_Product_Variable
    || $parent->get_name() !== 'Ferris-Smith-Kerrison Punch'
    || $parent->get_short_description() !== (string) ($entry['shortDescription'] ?? '')
    || $parent->get_description() !== (string) ($entry['description'] ?? '')
    || count($references) !== 132
    || $parentImageId <= 0
    || ! str_ends_with($parentImageSource, 'punches-ferris-smith-kerrison.webp')) {
    rosa_idempotency_runtime_fail('Ferris-Smith-Kerrison must retain its source name, both-direction description, optional ring-handle note, all references, and exact source image.');
}
$axes = $parent->get_variation_attributes();
$actualDirections = array_values(array_map('strval', $axes['Direction'] ?? []));
$actualSizes = array_values(array_map('strval', $axes['Size'] ?? []));
$actualShaftLengths = array_values(array_map('strval', $axes['Shaft Length'] ?? []));
foreach ([
    'directions' => [$actualDirections, ['Downwards cutting 40°', 'Downwards cutting 90°', 'Upwards cutting 40°', 'Upwards cutting 90°']],
    'jaw widths' => [$actualSizes, ['1 mm', '2 mm', '3 mm', '4 mm', '5 mm', '6 mm']],
    'shaft lengths' => [$actualShaftLengths, ['15.2 cm (6 in)', '18.0 cm (7 in)', '20.3 cm (8 in)', '27.9 cm (11 in)', '30.5 cm (12 in)', '33.0 cm (13 in)']],
] as $axis => [$actual, $expected]) {
    sort($actual, SORT_STRING);
    sort($expected, SORT_STRING);
    if ($actual !== $expected) {
        rosa_idempotency_runtime_fail("Ferris-Smith-Kerrison must expose exactly the printed {$axis} as a selectable WooCommerce axis.");
    }
}
$variationsBySku = [];
foreach ($parent->get_children() as $variationId) {
    $variation = wc_get_product((int) $variationId);
    if ($variation instanceof WC_Product_Variation) {
        $variationsBySku[(string) $variation->get_sku()] = $variation;
    }
}
if (count($variationsBySku) !== 132) {
    rosa_idempotency_runtime_fail('Ferris-Smith-Kerrison must retain exactly its 132 printed reference variations across pages 5–8.');
}
foreach ($references as $reference) {
    $code = (string) ($reference['code'] ?? '');
    $variation = $variationsBySku[$code] ?? null;
    if (! $variation instanceof WC_Product_Variation) {
        rosa_idempotency_runtime_fail("Ferris-Smith-Kerrison printed reference {$code} must import as a real variation.");
    }
    $attributes = $variation->get_attributes();
    $expectedImagePath = (string) ($reference['mediaFallbackPath'] ?? $reference['mediaPath'] ?? '');
    $variationImageId = (int) $variation->get_image_id();
    $variationImageSource = $variationImageId > 0
        ? (string) get_post_meta($variationImageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    if ((string) ($attributes['direction'] ?? $attributes['pa_direction'] ?? '') !== (string) ($reference['direction'] ?? '')
        || (string) ($attributes['size'] ?? $attributes['pa_size'] ?? '') !== (string) ($reference['size'] ?? '')
        || (string) ($attributes['shaft-length'] ?? $attributes['pa_shaft-length'] ?? '') !== (string) ($reference['shaftLength'] ?? '')
        || ($expectedImagePath !== '' && $variationImageSource !== $expectedImagePath)
        || ($expectedImagePath === '' && $variationImageId !== $parentImageId)) {
        rosa_idempotency_runtime_fail("Ferris-Smith-Kerrison variation {$code} must keep its exact angle, jaw width, shaft length, and source-verified image.");
    }
}

$loveProducts = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => ($entry['id'] ?? '') === 'product-punches-love-kerrison'
));
if (count($loveProducts) !== 1) {
    rosa_idempotency_runtime_fail('Punches printed page 9 must import one canonical Love-Kerrison parent.');
}
$love = $loveProducts[0];
$loveParentIds = get_posts([
    'post_type' => 'product',
    'post_status' => 'any',
    'post_parent' => 0,
    'posts_per_page' => 2,
    'fields' => 'ids',
    'meta_key' => CatalogueImporter::PRODUCT_ID_META,
    'meta_value' => 'product-punches-love-kerrison',
]);
if (count($loveParentIds) !== 1) {
    rosa_idempotency_runtime_fail('Love-Kerrison must import to exactly one canonical WooCommerce parent.');
}
$loveParentId = (int) $loveParentIds[0];
$loveParent = wc_get_product($loveParentId);
$loveImageId = $loveParent instanceof WC_Product ? (int) $loveParent->get_image_id() : 0;
$loveImageSource = $loveImageId > 0
    ? (string) get_post_meta($loveImageId, CatalogueImporter::SOURCE_PATH_META, true)
    : '';
$loveReferences = is_array($love['catalogueCodes'] ?? null) ? $love['catalogueCodes'] : [];
if (! $loveParent instanceof WC_Product_Variable
    || $loveParent->get_name() !== 'Love-Kerrison Punch'
    || count($loveReferences) !== 45
    || ! str_ends_with($loveImageSource, 'punches-love-kerrison.webp')) {
    rosa_idempotency_runtime_fail('Love-Kerrison must retain its source name, 45 configurations, and exact physical-page-10 instrument image.');
}
$loveDirections = array_values(array_map('strval', $loveParent->get_variation_attributes()['Direction'] ?? []));
$loveSizes = array_values(array_map('strval', $loveParent->get_variation_attributes()['Size'] ?? []));
$loveShaftLengths = array_values(array_map('strval', $loveParent->get_variation_attributes()['Shaft Length'] ?? []));
foreach ([
    'directions' => [$loveDirections, ['Downwards cutting 90°', 'Upwards cutting 40°', 'Upwards cutting 90°']],
    'jaw widths' => [$loveSizes, ['2 mm', '3 mm', '4 mm', '5 mm', '6 mm']],
    'shaft lengths' => [$loveShaftLengths, ['15.0 cm (6 in)', '18.0 cm (7 in)', '20.0 cm (8 in)']],
] as $axis => [$actual, $expected]) {
    sort($actual, SORT_STRING);
    sort($expected, SORT_STRING);
    if ($actual !== $expected) {
        rosa_idempotency_runtime_fail("Love-Kerrison must expose exactly the printed {$axis} as selectable options.");
    }
}
$loveVariationsBySku = [];
foreach ($loveParent->get_children() as $variationId) {
    $variation = wc_get_product((int) $variationId);
    if ($variation instanceof WC_Product_Variation) {
        $loveVariationsBySku[(string) $variation->get_sku()] = $variation;
    }
}
if (count($loveVariationsBySku) !== 45) {
    rosa_idempotency_runtime_fail('Love-Kerrison must retain all 45 exact source-reference variations.');
}
foreach ($loveReferences as $reference) {
    $code = (string) ($reference['code'] ?? '');
    $variation = $loveVariationsBySku[$code] ?? null;
    if (! $variation instanceof WC_Product_Variation) {
        rosa_idempotency_runtime_fail("Love-Kerrison printed reference {$code} must import as a real variation.");
    }
    $attributes = $variation->get_attributes();
    if ((string) ($attributes['direction'] ?? $attributes['pa_direction'] ?? '') !== (string) ($reference['direction'] ?? '')
        || (string) ($attributes['size'] ?? $attributes['pa_size'] ?? '') !== (string) ($reference['size'] ?? '')
        || (string) ($attributes['shaft-length'] ?? $attributes['pa_shaft-length'] ?? '') !== (string) ($reference['shaftLength'] ?? '')
        || (int) $variation->get_image_id() !== $loveImageId) {
        rosa_idempotency_runtime_fail("Love-Kerrison variation {$code} must retain exact dimensions, direction, and approved source image.");
    }
}
echo "PASS: Punches printed page 9 contains one Love-Kerrison parent with 45 exact references, three axes, and its source illustration.\n";

$cushingProducts = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => ($entry['id'] ?? '') === 'product-punches-ferris-smith-cushing'
));
if (count($cushingProducts) !== 1) {
    rosa_idempotency_runtime_fail('Punches printed page 10 must import one canonical Ferris-Smith-Cushing parent.');
}
$cushing = $cushingProducts[0];
$cushingParentIds = get_posts([
    'post_type' => 'product',
    'post_status' => 'any',
    'post_parent' => 0,
    'posts_per_page' => 2,
    'fields' => 'ids',
    'meta_key' => CatalogueImporter::PRODUCT_ID_META,
    'meta_value' => 'product-punches-ferris-smith-cushing',
]);
if (count($cushingParentIds) !== 1) {
    rosa_idempotency_runtime_fail('Ferris-Smith-Cushing must import to exactly one canonical WooCommerce parent.');
}
$cushingParent = wc_get_product((int) $cushingParentIds[0]);
$cushingImageId = $cushingParent instanceof WC_Product ? (int) $cushingParent->get_image_id() : 0;
$cushingImageSource = $cushingImageId > 0
    ? (string) get_post_meta($cushingImageId, CatalogueImporter::SOURCE_PATH_META, true)
    : '';
$cushingReferences = is_array($cushing['catalogueCodes'] ?? null) ? $cushing['catalogueCodes'] : [];
if (! $cushingParent instanceof WC_Product_Variable
    || $cushingParent->get_name() !== 'Ferris-Smith-Cushing Punch'
    || count($cushingReferences) !== 12
    || ! str_ends_with($cushingImageSource, 'punches-ferris-smith-cushing.webp')) {
    rosa_idempotency_runtime_fail('Ferris-Smith-Cushing must retain its 12 configurations and full source instrument image.');
}
$cushingProfiles = array_values(array_map('strval', $cushingParent->get_variation_attributes()['Catalogue Option'] ?? []));
$cushingSizes = array_values(array_map('strval', $cushingParent->get_variation_attributes()['Size'] ?? []));
foreach ([
    'illustrated profiles' => [$cushingProfiles, ['Illustrated profile 1', 'Illustrated profile 2', 'Illustrated profile 3']],
    'opening sizes' => [$cushingSizes, ['2x10 mm', '3x10 mm', '4x10 mm', '6x10 mm']],
] as $axis => [$actual, $expected]) {
    sort($actual, SORT_STRING);
    sort($expected, SORT_STRING);
    if ($actual !== $expected) {
        rosa_idempotency_runtime_fail("Ferris-Smith-Cushing must expose exactly the printed {$axis}.");
    }
}
$cushingVariationsBySku = [];
foreach ($cushingParent->get_children() as $variationId) {
    $variation = wc_get_product((int) $variationId);
    if ($variation instanceof WC_Product_Variation) {
        $cushingVariationsBySku[(string) $variation->get_sku()] = $variation;
    }
}
if (count($cushingVariationsBySku) !== 12) {
    rosa_idempotency_runtime_fail('Ferris-Smith-Cushing must retain all 12 exact source-reference variations.');
}
foreach ($cushingReferences as $reference) {
    $code = (string) ($reference['code'] ?? '');
    $variation = $cushingVariationsBySku[$code] ?? null;
    if (! $variation instanceof WC_Product_Variation) {
        rosa_idempotency_runtime_fail("Ferris-Smith-Cushing printed reference {$code} must import as a real variation.");
    }
    $attributes = $variation->get_attributes();
    $expectedImagePath = (string) ($reference['mediaFallbackPath'] ?? $reference['mediaPath'] ?? '');
    $variationImageId = (int) $variation->get_image_id();
    $variationImageSource = $variationImageId > 0
        ? (string) get_post_meta($variationImageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    if ((string) ($attributes['catalogue-option'] ?? $attributes['pa_catalogue-option'] ?? '') !== (string) ($reference['catalogueOption'] ?? '')
        || (string) ($attributes['size'] ?? $attributes['pa_size'] ?? '') !== (string) ($reference['size'] ?? '')
        || ($expectedImagePath !== '' && $variationImageSource !== $expectedImagePath)) {
        rosa_idempotency_runtime_fail("Ferris-Smith-Cushing variation {$code} must retain its exact illustrated profile, size, and matching source image.");
    }
}
echo "PASS: Punches printed page 10 contains one Ferris-Smith-Cushing parent with 12 exact references, two axes, and profile-specific source illustrations.\n";

$pageElevenExpected = [
    'product-punches-weil-blakesley-straight' => ['name' => 'Weil-Blakesley, Straight (12 cm)', 'asset' => 'punches-weil-blakesley-straight', 'references' => 5, 'type' => WC_Product_Variable::class],
    'product-punches-weil-blakesley-curved-up' => ['name' => 'Weil-Blakesley, Curved Up (11 cm)', 'asset' => 'punches-weil-blakesley-curved-up', 'references' => 3, 'type' => WC_Product_Variable::class],
    'product-punches-takahashi-straight' => ['name' => 'Takahashi, Straight (12 cm)', 'asset' => 'punches-takahashi-straight', 'references' => 1, 'type' => WC_Product_Simple::class],
    'product-punches-takahashi-curved-up' => ['name' => 'Takahashi, Curved Up (12 cm)', 'asset' => 'punches-takahashi-curved-up', 'references' => 1, 'type' => WC_Product_Simple::class],
];
$pageElevenProducts = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => isset($pageElevenExpected[(string) ($entry['id'] ?? '')])
));
if (count($pageElevenProducts) !== 4) {
    rosa_idempotency_runtime_fail('Punches printed page 11 must import exactly four source-labelled parent products.');
}
foreach ($pageElevenProducts as $entry) {
    $canonicalId = (string) ($entry['id'] ?? '');
    $expected = $pageElevenExpected[$canonicalId] ?? null;
    $parentIds = get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'post_parent' => 0,
        'posts_per_page' => 2,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::PRODUCT_ID_META,
        'meta_value' => $canonicalId,
    ]);
    if (! is_array($expected) || count($parentIds) !== 1) {
        rosa_idempotency_runtime_fail("Punches printed-page-11 product {$canonicalId} must import as one canonical parent.");
    }
    $parent = wc_get_product((int) $parentIds[0]);
    $imageId = $parent instanceof WC_Product ? (int) $parent->get_image_id() : 0;
    $imageSource = $imageId > 0
        ? (string) get_post_meta($imageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    $references = is_array($entry['catalogueCodes'] ?? null) ? $entry['catalogueCodes'] : [];
    $expectedType = $expected['type'];
    if (! $parent instanceof $expectedType
        || $parent->get_name() !== $expected['name']
        || count($references) !== $expected['references']
        || ! str_ends_with($imageSource, $expected['asset'] . '.webp')) {
        rosa_idempotency_runtime_fail("{$expected['name']} must preserve the exact simple/variable product shape and source image.");
    }
    foreach ($references as $reference) {
        $code = (string) ($reference['code'] ?? '');
        $matchedId = (int) wc_get_product_id_by_sku($code);
        $matchedProduct = $matchedId > 0 ? wc_get_product($matchedId) : null;
        $expectedImagePath = (string) ($reference['mediaFallbackPath'] ?? $reference['mediaPath'] ?? '');
        if ($parent instanceof WC_Product_Variable) {
            $attributes = $matchedProduct instanceof WC_Product_Variation ? $matchedProduct->get_attributes() : [];
            $variationImageId = $matchedProduct instanceof WC_Product_Variation ? (int) $matchedProduct->get_image_id() : 0;
            $variationImageSource = $variationImageId > 0
                ? (string) get_post_meta($variationImageId, CatalogueImporter::SOURCE_PATH_META, true)
                : '';
            if (! $matchedProduct instanceof WC_Product_Variation
                || (int) $matchedProduct->get_parent_id() !== (int) $parentIds[0]
                || (string) ($attributes['direction'] ?? $attributes['pa_direction'] ?? '') !== (string) ($reference['direction'] ?? '')
                || (string) ($attributes['size'] ?? $attributes['pa_size'] ?? '') !== (string) ($reference['size'] ?? '')
                || $variationImageSource !== $expectedImagePath) {
                rosa_idempotency_runtime_fail("Printed page-11 reference {$code} must retain its exact parent, direction, size, and source image.");
            }
        } elseif (! $matchedProduct instanceof WC_Product_Simple
            || (int) $matchedProduct->get_id() !== (int) $parentIds[0]
            || (string) $matchedProduct->get_sku() !== $code
            || $imageSource !== $expectedImagePath) {
            rosa_idempotency_runtime_fail("Printed page-11 single reference {$code} must remain a simple product with its correct image.");
        }
    }
}
echo "PASS: Punches printed page 11 contains four source-labelled parents, 10 exact references, and verified simple/variable shapes and images.\n";

$pageTwelveExpected = [
    'product-punches-cushing' => ['name' => 'Cushing Punch', 'opening' => '2x10 mm'],
    'product-punches-love-gruenwald' => ['name' => 'Love-Gruenwald Punch', 'opening' => '3x10 mm'],
    'product-punches-spurling' => ['name' => 'Spurling Punch', 'opening' => '4x10 mm'],
];
$pageTwelveProducts = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => isset($pageTwelveExpected[(string) ($entry['id'] ?? '')])
));
if (count($pageTwelveProducts) !== 3) {
    rosa_idempotency_runtime_fail('Punches printed page 12 must import exactly three source-labelled parent products.');
}
foreach ($pageTwelveProducts as $entry) {
    $canonicalId = (string) ($entry['id'] ?? '');
    $expected = $pageTwelveExpected[$canonicalId] ?? null;
    $parentIds = get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'post_parent' => 0,
        'posts_per_page' => 2,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::PRODUCT_ID_META,
        'meta_value' => $canonicalId,
    ]);
    if (! is_array($expected) || count($parentIds) !== 1) {
        rosa_idempotency_runtime_fail("Punches printed-page-12 product {$canonicalId} must import as one canonical parent.");
    }
    $parentId = (int) $parentIds[0];
    $parent = wc_get_product($parentId);
    $imageId = $parent instanceof WC_Product ? (int) $parent->get_image_id() : 0;
    $imageSource = $imageId > 0
        ? (string) get_post_meta($imageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    $references = is_array($entry['catalogueCodes'] ?? null) ? $entry['catalogueCodes'] : [];
    if (! $parent instanceof WC_Product_Variable
        || $parent->get_name() !== $expected['name']
        || count($references) !== 9
        || ! str_ends_with($imageSource, 'punches-page12-tool.webp')) {
        rosa_idempotency_runtime_fail("{$expected['name']} must import as one variable product with nine references and the shared source illustration.");
    }
    $profiles = array_values(array_map('strval', $parent->get_variation_attributes()['Catalogue Option'] ?? []));
    $openings = array_values(array_map('strval', $parent->get_variation_attributes()['Size'] ?? []));
    $shaftLengths = array_values(array_map('strval', $parent->get_variation_attributes()['Shaft Length'] ?? []));
    foreach (['profiles' => [$profiles, ['Illustrated profile 1', 'Illustrated profile 2', 'Illustrated profile 3']],
        'opening' => [$openings, [$expected['opening']]],
        'shaft lengths' => [$shaftLengths, ['12.0 cm', '15.0 cm', '18.0 cm']]] as $axis => [$actual, $wanted]) {
        sort($actual, SORT_STRING);
        sort($wanted, SORT_STRING);
        if ($actual !== $wanted) {
            rosa_idempotency_runtime_fail("{$expected['name']} must preserve its exact printed {$axis}.");
        }
    }
    foreach ($references as $reference) {
        $code = (string) ($reference['code'] ?? '');
        $variationId = (int) wc_get_product_id_by_sku($code);
        $variation = $variationId > 0 ? wc_get_product($variationId) : null;
        $attributes = $variation instanceof WC_Product_Variation ? $variation->get_attributes() : [];
        $variationImageId = $variation instanceof WC_Product_Variation ? (int) $variation->get_image_id() : 0;
        $variationImageSource = $variationImageId > 0
            ? (string) get_post_meta($variationImageId, CatalogueImporter::SOURCE_PATH_META, true)
            : '';
        if (! $variation instanceof WC_Product_Variation
            || (int) $variation->get_parent_id() !== $parentId
            || (string) ($attributes['catalogue-option'] ?? $attributes['pa_catalogue-option'] ?? '') !== (string) ($reference['catalogueOption'] ?? '')
            || (string) ($attributes['size'] ?? $attributes['pa_size'] ?? '') !== (string) ($reference['size'] ?? '')
            || (string) ($attributes['shaft-length'] ?? $attributes['pa_shaft-length'] ?? '') !== (string) ($reference['shaftLength'] ?? '')
            || $variationImageSource !== (string) ($reference['mediaFallbackPath'] ?? '')) {
            rosa_idempotency_runtime_fail("Punches printed page-12 reference {$code} must retain its exact parent, profile, opening, shaft length, and matching image.");
        }
    }
}
echo "PASS: Punches printed page 12 contains three variable parents with 27 exact profile/opening/shaft references and their source illustrations.\n";

$casparExpected = [
    'id' => 'product-punches-caspar-serrated-fenestrated',
    'name' => 'CASPAR Serrated and Fenestrated Jaws',
    'sizes' => ['2x12 mm', '3x12 mm', '4x14 mm', '5x14 mm', '6x16 mm'],
    'profiles' => ['Illustrated profile 1', 'Illustrated profile 2', 'Illustrated profile 3'],
    'shaftLengths' => ['14.0 cm', '16.0 cm', '18.5 cm'],
];
$casparEntries = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => ($entry['id'] ?? '') === $casparExpected['id']
));
if (count($casparEntries) !== 1) {
    rosa_idempotency_runtime_fail('Punches printed page 13 must import exactly one CASPAR variable parent.');
}
$caspar = $casparEntries[0];
$casparParentIds = get_posts([
    'post_type' => 'product',
    'post_status' => 'any',
    'post_parent' => 0,
    'posts_per_page' => 2,
    'fields' => 'ids',
    'meta_key' => CatalogueImporter::PRODUCT_ID_META,
    'meta_value' => $casparExpected['id'],
]);
if (count($casparParentIds) !== 1) {
    rosa_idempotency_runtime_fail('CASPAR must exist as one canonical parent in the live database.');
}
$casparParentId = (int) $casparParentIds[0];
$casparParent = wc_get_product($casparParentId);
$casparImageId = $casparParent instanceof WC_Product ? (int) $casparParent->get_image_id() : 0;
$casparImageSource = $casparImageId > 0
    ? (string) get_post_meta($casparImageId, CatalogueImporter::SOURCE_PATH_META, true)
    : '';
$casparReferences = is_array($caspar['catalogueCodes'] ?? null) ? $caspar['catalogueCodes'] : [];
if (! $casparParent instanceof WC_Product_Variable
    || $casparParent->get_name() !== $casparExpected['name']
    || count($casparReferences) !== 45
    || ! str_ends_with($casparImageSource, 'punches-caspar-profile-1-size-2x12.webp')) {
    rosa_idempotency_runtime_fail('CASPAR must preserve its canonical name, 45 references, variable shape, and parent source image.');
}
$casparAttributes = $casparParent->get_variation_attributes();
$casparProfiles = array_values(array_map('strval', $casparAttributes['Catalogue Option'] ?? []));
$casparSizes = array_values(array_map('strval', $casparAttributes['Size'] ?? []));
$casparShaftLengths = array_values(array_map('strval', $casparAttributes['Shaft Length'] ?? []));
foreach ([
    'illustrated forms' => [$casparProfiles, $casparExpected['profiles']],
    'jaw sizes' => [$casparSizes, $casparExpected['sizes']],
    'shaft lengths' => [$casparShaftLengths, $casparExpected['shaftLengths']],
] as $axis => [$actual, $wanted]) {
    sort($actual, SORT_STRING);
    sort($wanted, SORT_STRING);
    if ($actual !== $wanted) {
        rosa_idempotency_runtime_fail("CASPAR must expose its exact printed {$axis}.");
    }
}
foreach ($casparReferences as $reference) {
    $code = (string) ($reference['code'] ?? '');
    $variationId = (int) wc_get_product_id_by_sku($code);
    $variation = $variationId > 0 ? wc_get_product($variationId) : null;
    $attributes = $variation instanceof WC_Product_Variation ? $variation->get_attributes() : [];
    $variationImageId = $variation instanceof WC_Product_Variation ? (int) $variation->get_image_id() : 0;
    $variationImageSource = $variationImageId > 0
        ? (string) get_post_meta($variationImageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    if (! $variation instanceof WC_Product_Variation
        || (int) $variation->get_parent_id() !== $casparParentId
        || (string) ($attributes['catalogue-option'] ?? $attributes['pa_catalogue-option'] ?? '') !== (string) ($reference['catalogueOption'] ?? '')
        || (string) ($attributes['size'] ?? $attributes['pa_size'] ?? '') !== (string) ($reference['size'] ?? '')
        || (string) ($attributes['shaft-length'] ?? $attributes['pa_shaft-length'] ?? '') !== (string) ($reference['shaftLength'] ?? '')
        || $variationImageSource !== (string) ($reference['mediaFallbackPath'] ?? '')) {
        rosa_idempotency_runtime_fail("CASPAR reference {$code} must retain its exact parent, profile, jaw size, length, and matching image.");
    }
}
echo "PASS: Punches printed pages 13–14 contain one CASPAR variable parent with 45 exact form/size/length references and source-matched images.\n";

$pageFourteenSimpleProducts = [
    'product-punches-oldberg-sharp-pituitary-rongeur' => [
        'name' => 'Oldberg Sharp Pituitary Rongeur',
        'code' => '38-5000',
        'size' => '7.0 mm',
        'length' => '18.0 cm',
        'image' => 'punches-oldberg-sharp-pituitary-rongeur.webp',
    ],
    'product-punches-landolt-sharp-pituitary-rongeur' => [
        'name' => 'Landolt Sharp Pituitary Rongeur',
        'code' => '38-5101',
        'size' => '2.2 mm',
        'length' => '19.0 cm',
        'image' => 'punches-landolt-sharp-pituitary-rongeur-diameter-2-2.webp',
    ],
    'product-punches-yasargil-sharp-pituitary-rongeur' => [
        'name' => 'Yasargil Sharp Pituitary Rongeur',
        'code' => '38-5100',
        'size' => '3.5 mm',
        'length' => '19.0 cm',
        'image' => 'punches-yasargil-sharp-pituitary-rongeur-diameter-3-5.webp',
    ],
    'product-punches-landolt-tumor-grasping-forceps' => [
        'name' => 'Landolt Tumor Grasping Forceps',
        'code' => '38-5102',
        'size' => '9.0 mm',
        'length' => '20.0 cm',
        'image' => 'punches-landolt-tumor-grasping-forceps-diameter-9.webp',
    ],
];
foreach ($pageFourteenSimpleProducts as $canonicalId => $expected) {
    $matches = array_values(array_filter(
        $canonicalManifest['products'],
        static fn (array $candidate): bool => ($candidate['id'] ?? '') === $canonicalId
    ));
    $entry = $matches[0] ?? null;
    $parentIds = get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'post_parent' => 0,
        'posts_per_page' => 2,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::PRODUCT_ID_META,
        'meta_value' => $canonicalId,
    ]);
    if (count($matches) !== 1 || count($parentIds) !== 1) {
        rosa_idempotency_runtime_fail("Punches printed-page-14 product {$canonicalId} must resolve to one canonical parent.");
    }
    $parentId = (int) $parentIds[0];
    $parent = wc_get_product($parentId);
    $imageId = $parent instanceof WC_Product ? (int) $parent->get_image_id() : 0;
    $imageSource = $imageId > 0
        ? (string) get_post_meta($imageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    $references = is_array($entry['catalogueCodes'] ?? null) ? $entry['catalogueCodes'] : [];
    $reference = $references[0] ?? [];
    if (! $parent instanceof WC_Product_Simple
        || $parent->get_name() !== $expected['name']
        || $parent->get_sku() !== $expected['code']
        || (string) get_post_meta($parentId, CatalogueImporter::PRIMARY_CODE_META, true) !== $expected['code']
        || count($references) !== 1
        || (string) ($reference['code'] ?? '') !== $expected['code']
        || (string) ($reference['size'] ?? '') !== $expected['size']
        || (string) ($reference['shaftLength'] ?? '') !== $expected['length']
        || ! str_contains($parent->get_short_description(), $expected['size'])
        || ! str_contains($parent->get_short_description(), $expected['length'])
        || $imageId <= 0
        || ! str_ends_with($imageSource, $expected['image'])
        || ! has_term('punches', 'product_cat', $parentId)) {
        rosa_idempotency_runtime_fail("Punches printed-page-14 product {$expected['code']} must retain its exact simple-product identity, dimensions, family, and page-specific image.");
    }
}
echo "PASS: Punches printed page 14 contains four canonical simple products with exact public SKUs, dimensions, and source-backed images.\n";

$pageTwoProducts = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => str_contains((string) ($entry['mediaSourceUrl'] ?? ''), 'rosa-scissors-catalogue.pdf#page=3')
));
if (count($pageTwoProducts) !== 6) {
    rosa_idempotency_runtime_fail('Scissors printed page 2 must import as six source-grouped OP and Mayo products.');
}

$verifiedPageTwoReferences = 0;
foreach ($pageTwoProducts as $entry) {
    $parentIds = get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'post_parent' => 0,
        'posts_per_page' => 2,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::PRODUCT_ID_META,
        'meta_value' => (string) ($entry['id'] ?? ''),
    ]);
    if (count($parentIds) !== 1) {
        rosa_idempotency_runtime_fail('Each reviewed page-2 product must import to exactly one canonical WooCommerce parent.');
    }

    $parentId = (int) $parentIds[0];
    $parent = wc_get_product($parentId);
    $references = is_array($entry['catalogueCodes'] ?? null) ? $entry['catalogueCodes'] : [];
    $expectedParentImagePath = (string) ($entry['mediaFallbackPath'] ?? $entry['mediaPath'] ?? '');
    $parentImageId = $parent instanceof WC_Product ? (int) $parent->get_image_id() : 0;
    $parentImageSource = $parentImageId > 0
        ? (string) get_post_meta($parentImageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    if (! $parent instanceof WC_Product_Variable
        || $parent->get_name() !== (string) ($entry['name'] ?? '')
        || get_post_field('post_name', $parentId) !== (string) ($entry['slug'] ?? '')
        || count($references) !== (str_starts_with((string) ($entry['id'] ?? ''), 'product-scissors-operating-') ? 18 : 8)
        || $parentImageId <= 0
        || ! str_ends_with($parentImageSource, basename($expectedParentImagePath))) {
        rosa_idempotency_runtime_fail('A page-2 parent must retain its exact source heading, family group, references, and page-matched image.');
    }

    $variationsBySku = [];
    foreach ($parent->get_children() as $variationId) {
        $variation = wc_get_product((int) $variationId);
        if ($variation instanceof WC_Product_Variation) {
            $variationsBySku[(string) $variation->get_sku()] = $variation;
        }
    }
    foreach ($references as $reference) {
        $code = (string) ($reference['code'] ?? '');
        $variation = $variationsBySku[$code] ?? null;
        if (! $variation instanceof WC_Product_Variation) {
            rosa_idempotency_runtime_fail("Reviewed page-2 reference {$code} must import as a real WooCommerce variation.");
        }
        $attributes = $variation->get_attributes();
        if ((string) ($attributes['size'] ?? $attributes['pa_size'] ?? '') !== (string) ($reference['size'] ?? '')
            || (string) ($attributes['direction'] ?? $attributes['pa_direction'] ?? '') !== (string) ($reference['direction'] ?? '')
            || (string) ($attributes['blade-configuration'] ?? $attributes['pa_blade-configuration'] ?? '') !== (string) ($reference['bladeConfiguration'] ?? '')
            || (int) $variation->get_image_id() !== $parentImageId) {
            rosa_idempotency_runtime_fail("Page-2 variation {$code} must retain its exact size, direction, blade configuration, and source image.");
        }
        $verifiedPageTwoReferences++;
    }
}
if ($verifiedPageTwoReferences !== 78) {
    rosa_idempotency_runtime_fail(sprintf('Expected 78 reviewed page-2 configurations, found %d.', $verifiedPageTwoReferences));
}

$pageThreeProducts = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => str_contains((string) ($entry['mediaSourceUrl'] ?? ''), 'rosa-scissors-catalogue.pdf#page=4')
));
if (count($pageThreeProducts) !== 3) {
    rosa_idempotency_runtime_fail('Scissors printed page 3 must import as three finish-specific Metzenbaum products.');
}

$verifiedPageThreeReferences = 0;
foreach ($pageThreeProducts as $entry) {
    $parentIds = get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'post_parent' => 0,
        'posts_per_page' => 2,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::PRODUCT_ID_META,
        'meta_value' => (string) ($entry['id'] ?? ''),
    ]);
    if (count($parentIds) !== 1) {
        rosa_idempotency_runtime_fail('Each reviewed page-3 product must import to exactly one canonical WooCommerce parent.');
    }

    $parentId = (int) $parentIds[0];
    $parent = wc_get_product($parentId);
    $references = is_array($entry['catalogueCodes'] ?? null) ? $entry['catalogueCodes'] : [];
    $parentImageId = $parent instanceof WC_Product ? (int) $parent->get_image_id() : 0;
    $parentImageSource = $parentImageId > 0
        ? (string) get_post_meta($parentImageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    if (! $parent instanceof WC_Product_Variable
        || $parent->get_name() !== (string) ($entry['name'] ?? '')
        || get_post_field('post_name', $parentId) !== (string) ($entry['slug'] ?? '')
        || count($references) !== 12
        || count($parent->get_children()) !== 12
        || $parentImageId <= 0
        || ! str_ends_with($parentImageSource, basename((string) ($entry['mediaFallbackPath'] ?? '')))) {
        rosa_idempotency_runtime_fail('A page-3 parent must retain its finish-specific identity, 12 exact references, and short-form source image.');
    }

    $availableAttributes = $parent->get_variation_attributes();
    if (! in_array('Blunt', array_values($availableAttributes['Point Style'] ?? []), true)) {
        rosa_idempotency_runtime_fail('Point Style must be an explicit selectable WooCommerce configuration with the source value Blunt.');
    }

    $variationsBySku = [];
    foreach ($parent->get_children() as $variationId) {
        $variation = wc_get_product((int) $variationId);
        if ($variation instanceof WC_Product_Variation) {
            $variationsBySku[(string) $variation->get_sku()] = $variation;
        }
    }
    foreach ($references as $reference) {
        $code = (string) ($reference['code'] ?? '');
        $variation = $variationsBySku[$code] ?? null;
        if (! $variation instanceof WC_Product_Variation) {
            rosa_idempotency_runtime_fail("Reviewed page-3 reference {$code} must import as a real WooCommerce variation.");
        }
        $attributes = $variation->get_attributes();
        $imageId = (int) $variation->get_image_id();
        $imageSource = $imageId > 0 ? (string) get_post_meta($imageId, CatalogueImporter::SOURCE_PATH_META, true) : '';
        $expectedImage = basename((string) ($reference['mediaFallbackPath'] ?? ''));
        if ((string) ($attributes['size'] ?? $attributes['pa_size'] ?? '') !== (string) ($reference['size'] ?? '')
            || (string) ($attributes['direction'] ?? $attributes['pa_direction'] ?? '') !== (string) ($reference['direction'] ?? '')
            || (string) ($attributes['point-style'] ?? $attributes['pa_point-style'] ?? '') !== (string) ($reference['pointStyle'] ?? '')
            || $imageId <= 0
            || ! str_ends_with($imageSource, $expectedImage)) {
            rosa_idempotency_runtime_fail("Page-3 variation {$code} must retain its exact size, direction, blunt-point attribute, and size-matched source image.");
        }
        $verifiedPageThreeReferences++;
    }
}
if ($verifiedPageThreeReferences !== 36) {
    rosa_idempotency_runtime_fail(sprintf('Expected 36 reviewed page-3 configurations, found %d.', $verifiedPageThreeReferences));
}
fwrite(STDOUT, "PASS: all three page-3 Metzenbaum finishes, 36 source references, Point Style values, and short/long configuration images are verified\n");

$pageFourProducts = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => str_contains((string) ($entry['mediaSourceUrl'] ?? ''), 'rosa-scissors-catalogue.pdf#page=5')
));
if (count($pageFourProducts) !== 8) {
    rosa_idempotency_runtime_fail('Scissors printed page 4 must map exactly eight reviewed canonical product groups.');
}

$verifiedPageFourVariations = 0;
foreach ($pageFourProducts as $entry) {
    $parentIds = get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'post_parent' => 0,
        'posts_per_page' => 2,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::PRODUCT_ID_META,
        'meta_value' => (string) ($entry['id'] ?? ''),
    ]);
    if (count($parentIds) !== 1) {
        rosa_idempotency_runtime_fail('Each reviewed page-4 product must import to exactly one canonical WooCommerce parent.');
    }

    $parentId = (int) $parentIds[0];
    $parent = wc_get_product($parentId);
    if (! $parent instanceof WC_Product_Variable
        || $parent->get_name() !== (string) ($entry['name'] ?? '')
        || get_post_field('post_name', $parentId) !== (string) ($entry['slug'] ?? '')) {
        rosa_idempotency_runtime_fail('A reviewed page-4 WooCommerce parent has the wrong product identity or type.');
    }

    $parentImageId = (int) $parent->get_image_id();
    $expectedImagePath = (string) ($entry['mediaFallbackPath'] ?? $entry['mediaPath'] ?? '');
    $parentImageSource = $parentImageId > 0
        ? (string) get_post_meta($parentImageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    if ($parentImageId <= 0 || ! str_ends_with($parentImageSource, basename($expectedImagePath))) {
        rosa_idempotency_runtime_fail('Each reviewed page-4 WooCommerce parent must use its exact PDF-mapped product image.');
    }

    $variationsBySku = [];
    foreach ($parent->get_children() as $variationId) {
        $variation = wc_get_product((int) $variationId);
        if ($variation instanceof WC_Product_Variation) {
            $variationsBySku[(string) $variation->get_sku()] = $variation;
        }
    }
    foreach (($entry['catalogueCodes'] ?? []) as $reference) {
        $code = (string) ($reference['code'] ?? '');
        $variation = $variationsBySku[$code] ?? null;
        if (! $variation instanceof WC_Product_Variation) {
            rosa_idempotency_runtime_fail("Reviewed page-4 reference {$code} must import as a real WooCommerce variation.");
        }
        $attributes = $variation->get_attributes();
        if ((string) ($attributes['size'] ?? $attributes['pa_size'] ?? '') !== (string) ($reference['size'] ?? '')
            || (string) ($attributes['direction'] ?? $attributes['pa_direction'] ?? '') !== (string) ($reference['direction'] ?? '')
            || (int) $variation->get_image_id() !== $parentImageId) {
            rosa_idempotency_runtime_fail("Reviewed page-4 variation {$code} must retain its exact size, direction, and source-matched image.");
        }
        $verifiedPageFourVariations++;
    }
}
if ($verifiedPageFourVariations !== 22) {
    rosa_idempotency_runtime_fail(sprintf('Expected 22 reviewed page-4 variations, found %d.', $verifiedPageFourVariations));
}

$pageFiveProducts = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => str_contains((string) ($entry['mediaSourceUrl'] ?? ''), 'rosa-scissors-catalogue.pdf#page=6')
));
if (count($pageFiveProducts) !== 9) {
    rosa_idempotency_runtime_fail('Scissors printed page 5 must map exactly nine reviewed canonical product groups.');
}

$verifiedPageFiveVariations = 0;
foreach ($pageFiveProducts as $entry) {
    $parentIds = get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'post_parent' => 0,
        'posts_per_page' => 2,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::PRODUCT_ID_META,
        'meta_value' => (string) ($entry['id'] ?? ''),
    ]);
    if (count($parentIds) !== 1) {
        rosa_idempotency_runtime_fail('Each reviewed page-5 product must import to exactly one canonical WooCommerce parent.');
    }

    $parentId = (int) $parentIds[0];
    $parent = wc_get_product($parentId);
    if (! $parent instanceof WC_Product_Variable
        || $parent->get_name() !== (string) ($entry['name'] ?? '')
        || get_post_field('post_name', $parentId) !== (string) ($entry['slug'] ?? '')) {
        rosa_idempotency_runtime_fail('A reviewed page-5 WooCommerce parent has the wrong product identity or type.');
    }

    $parentImageId = (int) $parent->get_image_id();
    $expectedImagePath = (string) ($entry['mediaFallbackPath'] ?? $entry['mediaPath'] ?? '');
    $parentImageSource = $parentImageId > 0
        ? (string) get_post_meta($parentImageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    if ($parentImageId <= 0 || ! str_ends_with($parentImageSource, basename($expectedImagePath))) {
        rosa_idempotency_runtime_fail('Each reviewed page-5 WooCommerce parent must use its exact PDF-mapped product image.');
    }

    $variationsBySku = [];
    foreach ($parent->get_children() as $variationId) {
        $variation = wc_get_product((int) $variationId);
        if ($variation instanceof WC_Product_Variation) {
            $variationsBySku[(string) $variation->get_sku()] = $variation;
        }
    }
    foreach (($entry['catalogueCodes'] ?? []) as $reference) {
        $code = (string) ($reference['code'] ?? '');
        $variation = $variationsBySku[$code] ?? null;
        if (! $variation instanceof WC_Product_Variation) {
            rosa_idempotency_runtime_fail("Reviewed page-5 reference {$code} must import as a real WooCommerce variation.");
        }
        $attributes = $variation->get_attributes();
        if ((string) ($attributes['size'] ?? $attributes['pa_size'] ?? '') !== (string) ($reference['size'] ?? '')
            || (string) ($attributes['direction'] ?? $attributes['pa_direction'] ?? '') !== (string) ($reference['direction'] ?? '')
            || (int) $variation->get_image_id() !== $parentImageId) {
            rosa_idempotency_runtime_fail("Reviewed page-5 variation {$code} must retain its exact size, direction, and source-matched image.");
        }
        $verifiedPageFiveVariations++;
    }
}
if ($verifiedPageFiveVariations !== 42) {
    rosa_idempotency_runtime_fail(sprintf('Expected 42 reviewed page-5 variations, found %d.', $verifiedPageFiveVariations));
}

$pageSixProducts = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => str_contains((string) ($entry['mediaSourceUrl'] ?? ''), 'rosa-scissors-catalogue.pdf#page=7')
));
if (count($pageSixProducts) !== 7) {
    rosa_idempotency_runtime_fail('Scissors printed page 6 must map exactly seven reviewed canonical product groups.');
}

$verifiedPageSixConfigurations = 0;
$pageSixSimpleProducts = 0;
foreach ($pageSixProducts as $entry) {
    $parentIds = get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'post_parent' => 0,
        'posts_per_page' => 2,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::PRODUCT_ID_META,
        'meta_value' => (string) ($entry['id'] ?? ''),
    ]);
    if (count($parentIds) !== 1) {
        rosa_idempotency_runtime_fail('Each reviewed page-6 product must import to exactly one canonical WooCommerce parent.');
    }

    $parentId = (int) $parentIds[0];
    $parent = wc_get_product($parentId);
    $references = is_array($entry['catalogueCodes'] ?? null) ? $entry['catalogueCodes'] : [];
    $isVariable = count($references) > 1;
    if (($isVariable && ! $parent instanceof WC_Product_Variable)
        || (! $isVariable && ! $parent instanceof WC_Product_Simple)
        || ! $parent instanceof WC_Product
        || $parent->get_name() !== (string) ($entry['name'] ?? '')
        || get_post_field('post_name', $parentId) !== (string) ($entry['slug'] ?? '')) {
        rosa_idempotency_runtime_fail('A reviewed page-6 WooCommerce parent has the wrong product identity or simple/variable type.');
    }

    $parentImageId = (int) $parent->get_image_id();
    $expectedParentImagePath = (string) ($entry['mediaFallbackPath'] ?? $entry['mediaPath'] ?? '');
    $parentImageSource = $parentImageId > 0
        ? (string) get_post_meta($parentImageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    if ($parentImageId <= 0 || ! str_ends_with($parentImageSource, basename($expectedParentImagePath))) {
        rosa_idempotency_runtime_fail('Each reviewed page-6 parent must use its exact PDF-mapped product image.');
    }

    if (! $isVariable) {
        $pageSixSimpleProducts++;
        if ((string) $parent->get_sku() !== (string) ($references[0]['code'] ?? '')) {
            rosa_idempotency_runtime_fail('A simple page-6 product must retain its exact unique catalogue SKU.');
        }
        $verifiedPageSixConfigurations++;
        continue;
    }

    $variationsBySku = [];
    foreach ($parent->get_children() as $variationId) {
        $variation = wc_get_product((int) $variationId);
        if ($variation instanceof WC_Product_Variation) {
            $variationsBySku[(string) $variation->get_sku()] = $variation;
        }
    }
    foreach ($references as $reference) {
        $code = (string) ($reference['code'] ?? '');
        $variation = $variationsBySku[$code] ?? null;
        if (! $variation instanceof WC_Product_Variation) {
            rosa_idempotency_runtime_fail("Reviewed page-6 reference {$code} must import as a real WooCommerce variation.");
        }
        $attributes = $variation->get_attributes();
        if ((string) ($attributes['size'] ?? $attributes['pa_size'] ?? '') !== (string) ($reference['size'] ?? '')
            || (string) ($attributes['direction'] ?? $attributes['pa_direction'] ?? '') !== (string) ($reference['direction'] ?? '')) {
            rosa_idempotency_runtime_fail("Reviewed page-6 variation {$code} must retain its exact size/direction configuration.");
        }
        $expectedVariationImagePath = (string) ($reference['mediaFallbackPath'] ?? $reference['mediaPath'] ?? $expectedParentImagePath);
        $variationImageId = (int) $variation->get_image_id();
        $variationImageSource = $variationImageId > 0
            ? (string) get_post_meta($variationImageId, CatalogueImporter::SOURCE_PATH_META, true)
            : '';
        if ($variationImageId <= 0 || ! str_ends_with($variationImageSource, basename($expectedVariationImagePath))) {
            rosa_idempotency_runtime_fail("Reviewed page-6 variation {$code} must use its exact source-mapped configuration image.");
        }
        $verifiedPageSixConfigurations++;
    }
}
if ($verifiedPageSixConfigurations !== 15 || $pageSixSimpleProducts !== 2) {
    rosa_idempotency_runtime_fail(sprintf(
        'Expected 15 page-6 configurations including two simple products; found %d configurations and %d simple products.',
        $verifiedPageSixConfigurations,
        $pageSixSimpleProducts
    ));
}

$pageSevenProducts = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => str_contains((string) ($entry['mediaSourceUrl'] ?? ''), 'rosa-scissors-catalogue.pdf#page=8')
));
if (count($pageSevenProducts) !== 12) {
    rosa_idempotency_runtime_fail('Scissors printed page 7 must map to 12 distinct finish/shape product identities.');
}

$verifiedPageSevenReferences = 0;
$pageSevenSimpleProducts = 0;
foreach ($pageSevenProducts as $entry) {
    $parentIds = get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'post_parent' => 0,
        'posts_per_page' => 2,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::PRODUCT_ID_META,
        'meta_value' => (string) ($entry['id'] ?? ''),
    ]);
    if (count($parentIds) !== 1) {
        rosa_idempotency_runtime_fail('Each reviewed page-7 identity must import to exactly one canonical WooCommerce parent.');
    }

    $parentId = (int) $parentIds[0];
    $parent = wc_get_product($parentId);
    $references = is_array($entry['catalogueCodes'] ?? null) ? $entry['catalogueCodes'] : [];
    $isVariable = count($references) > 1;
    if (($isVariable && ! $parent instanceof WC_Product_Variable)
        || (! $isVariable && ! $parent instanceof WC_Product_Simple)
        || ! $parent instanceof WC_Product
        || $parent->get_name() !== (string) ($entry['name'] ?? '')
        || get_post_field('post_name', $parentId) !== (string) ($entry['slug'] ?? '')) {
        rosa_idempotency_runtime_fail('A reviewed page-7 WooCommerce parent has the wrong name, identity, or simple/variable type.');
    }

    $parentImageId = (int) $parent->get_image_id();
    $expectedParentImagePath = (string) ($entry['mediaFallbackPath'] ?? $entry['mediaPath'] ?? '');
    $parentImageSource = $parentImageId > 0
        ? (string) get_post_meta($parentImageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    if ($parentImageId <= 0 || ! str_ends_with($parentImageSource, basename($expectedParentImagePath))) {
        rosa_idempotency_runtime_fail('Each reviewed page-7 parent must use the exact source-mapped product image.');
    }

    if (! $isVariable) {
        if ((string) $parent->get_sku() !== (string) ($entry['code'] ?? '')) {
            rosa_idempotency_runtime_fail('A single-reference page-7 product must retain its exact public catalogue SKU.');
        }
        $pageSevenSimpleProducts++;
        $verifiedPageSevenReferences++;
        continue;
    }

    $variationsBySku = [];
    foreach ($parent->get_children() as $variationId) {
        $variation = wc_get_product((int) $variationId);
        if ($variation instanceof WC_Product_Variation) {
            $variationsBySku[(string) $variation->get_sku()] = $variation;
        }
    }
    foreach ($references as $reference) {
        $code = (string) ($reference['code'] ?? '');
        $variation = $variationsBySku[$code] ?? null;
        if (! $variation instanceof WC_Product_Variation) {
            rosa_idempotency_runtime_fail("Reviewed page-7 reference {$code} must import as a real WooCommerce variation.");
        }
        $attributes = $variation->get_attributes();
        if ((string) ($attributes['size'] ?? $attributes['pa_size'] ?? '') !== (string) ($reference['size'] ?? '')
            || (int) $variation->get_image_id() !== $parentImageId) {
            rosa_idempotency_runtime_fail("Reviewed page-7 variation {$code} must retain its exact size and source-matched image.");
        }
        $verifiedPageSevenReferences++;
    }
}
if ($verifiedPageSevenReferences !== 14 || $pageSevenSimpleProducts !== 10) {
    rosa_idempotency_runtime_fail(sprintf(
        'Expected 14 page-7 references including ten simple products; found %d references and %d simple products.',
        $verifiedPageSevenReferences,
        $pageSevenSimpleProducts
    ));
}

$pageEightProducts = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => str_contains((string) ($entry['mediaSourceUrl'] ?? ''), 'rosa-scissors-catalogue.pdf#page=9')
));
if (count($pageEightProducts) !== 6) {
    rosa_idempotency_runtime_fail('Scissors printed page 8 must map to three Heyman and three Fomon finish products.');
}

$verifiedPageEightReferences = 0;
$pageEightSimpleProducts = 0;
foreach ($pageEightProducts as $entry) {
    $parentIds = get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'post_parent' => 0,
        'posts_per_page' => 2,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::PRODUCT_ID_META,
        'meta_value' => (string) ($entry['id'] ?? ''),
    ]);
    if (count($parentIds) !== 1) {
        rosa_idempotency_runtime_fail('Each reviewed page-8 finish must import to exactly one canonical WooCommerce parent.');
    }

    $parentId = (int) $parentIds[0];
    $parent = wc_get_product($parentId);
    $references = is_array($entry['catalogueCodes'] ?? null) ? $entry['catalogueCodes'] : [];
    $isVariable = count($references) > 1;
    if (($isVariable && ! $parent instanceof WC_Product_Variable)
        || (! $isVariable && ! $parent instanceof WC_Product_Simple)
        || ! $parent instanceof WC_Product
        || $parent->get_name() !== (string) ($entry['name'] ?? '')
        || get_post_field('post_name', $parentId) !== (string) ($entry['slug'] ?? '')) {
        rosa_idempotency_runtime_fail('A reviewed page-8 WooCommerce parent has the wrong name, identity, or simple/variable type.');
    }

    $parentImageId = (int) $parent->get_image_id();
    $expectedParentImagePath = (string) ($entry['mediaFallbackPath'] ?? $entry['mediaPath'] ?? '');
    $parentImageSource = $parentImageId > 0
        ? (string) get_post_meta($parentImageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    if ($parentImageId <= 0 || ! str_ends_with($parentImageSource, basename($expectedParentImagePath))) {
        rosa_idempotency_runtime_fail('Each reviewed page-8 product must use its exact PDF-mapped instrument image.');
    }

    if (! $isVariable) {
        if ((string) $parent->get_sku() !== (string) ($entry['code'] ?? '')) {
            rosa_idempotency_runtime_fail('Each single-reference page-8 instrument must retain its exact public catalogue SKU.');
        }
        $pageEightSimpleProducts++;
        $verifiedPageEightReferences++;
        continue;
    }

    $variationsBySku = [];
    foreach ($parent->get_children() as $variationId) {
        $variation = wc_get_product((int) $variationId);
        if ($variation instanceof WC_Product_Variation) {
            $variationsBySku[(string) $variation->get_sku()] = $variation;
        }
    }
    foreach ($references as $reference) {
        $code = (string) ($reference['code'] ?? '');
        $variation = $variationsBySku[$code] ?? null;
        if (! $variation instanceof WC_Product_Variation) {
            rosa_idempotency_runtime_fail("Reviewed page-8 reference {$code} must import as a real WooCommerce variation.");
        }
        $attributes = $variation->get_attributes();
        if ((string) ($attributes['size'] ?? $attributes['pa_size'] ?? '') !== (string) ($reference['size'] ?? '')
            || (int) $variation->get_image_id() !== $parentImageId) {
            rosa_idempotency_runtime_fail("Reviewed page-8 variation {$code} must retain its exact size and source-matched image.");
        }
        $verifiedPageEightReferences++;
    }
}
if ($verifiedPageEightReferences !== 9 || $pageEightSimpleProducts !== 3) {
    rosa_idempotency_runtime_fail(sprintf(
        'Expected nine page-8 references including three simple products; found %d references and %d simple products.',
        $verifiedPageEightReferences,
        $pageEightSimpleProducts
    ));
}

$pageNineProducts = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => str_contains((string) ($entry['mediaSourceUrl'] ?? ''), 'rosa-scissors-catalogue.pdf#page=10')
));
if (count($pageNineProducts) !== 6) {
    rosa_idempotency_runtime_fail('Scissors printed page 9 must map to four ribbon-scissor finishes and two Micro Scissors finish products.');
}

$verifiedPageNineReferences = 0;
foreach ($pageNineProducts as $entry) {
    $parentIds = get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'post_parent' => 0,
        'posts_per_page' => 2,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::PRODUCT_ID_META,
        'meta_value' => (string) ($entry['id'] ?? ''),
    ]);
    if (count($parentIds) !== 1) {
        rosa_idempotency_runtime_fail('Each reviewed page-9 product must import to exactly one canonical WooCommerce parent.');
    }

    $parentId = (int) $parentIds[0];
    $parent = wc_get_product($parentId);
    $references = is_array($entry['catalogueCodes'] ?? null) ? $entry['catalogueCodes'] : [];
    $expectedParentImagePath = (string) ($entry['mediaFallbackPath'] ?? $entry['mediaPath'] ?? '');
    $parentImageId = $parent instanceof WC_Product ? (int) $parent->get_image_id() : 0;
    $parentImageSource = $parentImageId > 0
        ? (string) get_post_meta($parentImageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    if (! $parent instanceof WC_Product_Variable
        || $parent->get_name() !== (string) ($entry['name'] ?? '')
        || get_post_field('post_name', $parentId) !== (string) ($entry['slug'] ?? '')
        || $parentImageId <= 0
        || ! str_ends_with($parentImageSource, basename($expectedParentImagePath))) {
        rosa_idempotency_runtime_fail('A page-9 variable parent must keep its exact name, slug, and page-matched default image.');
    }

    $variationsBySku = [];
    foreach ($parent->get_children() as $variationId) {
        $variation = wc_get_product((int) $variationId);
        if ($variation instanceof WC_Product_Variation) {
            $variationsBySku[(string) $variation->get_sku()] = $variation;
        }
    }
    foreach ($references as $reference) {
        $code = (string) ($reference['code'] ?? '');
        $variation = $variationsBySku[$code] ?? null;
        if (! $variation instanceof WC_Product_Variation) {
            rosa_idempotency_runtime_fail("Reviewed page-9 reference {$code} must import as a real WooCommerce variation.");
        }
        $attributes = $variation->get_attributes();
        $expectedImagePath = (string) ($reference['mediaFallbackPath'] ?? $reference['mediaPath'] ?? $expectedParentImagePath);
        $variationImageId = (int) $variation->get_image_id();
        $variationImageSource = $variationImageId > 0
            ? (string) get_post_meta($variationImageId, CatalogueImporter::SOURCE_PATH_META, true)
            : '';
        if ((string) ($attributes['size'] ?? $attributes['pa_size'] ?? '') !== (string) ($reference['size'] ?? '')
            || (string) ($attributes['direction'] ?? $attributes['pa_direction'] ?? '') !== (string) ($reference['direction'] ?? '')
            || $variationImageId <= 0
            || ! str_ends_with($variationImageSource, basename($expectedImagePath))) {
            rosa_idempotency_runtime_fail("Page-9 variation {$code} must retain its exact size, direction, and mapped source image.");
        }
        $verifiedPageNineReferences++;
    }
}
if ($verifiedPageNineReferences !== 28) {
    rosa_idempotency_runtime_fail(sprintf('Expected 28 page-9 size/direction variations, found %d.', $verifiedPageNineReferences));
}

$pageTenProducts = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => str_contains((string) ($entry['mediaSourceUrl'] ?? ''), 'rosa-scissors-catalogue.pdf#page=11')
));
if (count($pageTenProducts) !== 2) {
    rosa_idempotency_runtime_fail('Scissors printed page 10 must map to Regular and TC Pottsmith Scissors.');
}

$verifiedPageTenReferences = 0;
foreach ($pageTenProducts as $entry) {
    $parentIds = get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'post_parent' => 0,
        'posts_per_page' => 2,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::PRODUCT_ID_META,
        'meta_value' => (string) ($entry['id'] ?? ''),
    ]);
    if (count($parentIds) !== 1) {
        rosa_idempotency_runtime_fail('Each reviewed page-10 finish must import to exactly one canonical WooCommerce parent.');
    }

    $parentId = (int) $parentIds[0];
    $parent = wc_get_product($parentId);
    $references = is_array($entry['catalogueCodes'] ?? null) ? $entry['catalogueCodes'] : [];
    $expectedParentImagePath = (string) ($entry['mediaFallbackPath'] ?? $entry['mediaPath'] ?? '');
    $parentImageId = $parent instanceof WC_Product ? (int) $parent->get_image_id() : 0;
    $parentImageSource = $parentImageId > 0
        ? (string) get_post_meta($parentImageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    if (! $parent instanceof WC_Product_Variable
        || $parent->get_name() !== (string) ($entry['name'] ?? '')
        || get_post_field('post_name', $parentId) !== (string) ($entry['slug'] ?? '')
        || count($references) !== 6
        || $parentImageId <= 0
        || ! str_ends_with($parentImageSource, basename($expectedParentImagePath))) {
        rosa_idempotency_runtime_fail('A page-10 Pottsmith parent must retain its exact name, slug, six configurations, and mapped image.');
    }

    $variationsBySku = [];
    foreach ($parent->get_children() as $variationId) {
        $variation = wc_get_product((int) $variationId);
        if ($variation instanceof WC_Product_Variation) {
            $variationsBySku[(string) $variation->get_sku()] = $variation;
        }
    }
    foreach ($references as $reference) {
        $code = (string) ($reference['code'] ?? '');
        $variation = $variationsBySku[$code] ?? null;
        if (! $variation instanceof WC_Product_Variation) {
            rosa_idempotency_runtime_fail("Reviewed page-10 reference {$code} must import as a real WooCommerce variation.");
        }
        $attributes = $variation->get_attributes();
        $expectedImagePath = (string) ($reference['mediaFallbackPath'] ?? $reference['mediaPath'] ?? $expectedParentImagePath);
        $variationImageId = (int) $variation->get_image_id();
        $variationImageSource = $variationImageId > 0
            ? (string) get_post_meta($variationImageId, CatalogueImporter::SOURCE_PATH_META, true)
            : '';
        if ((string) ($attributes['direction'] ?? $attributes['pa_direction'] ?? '') !== (string) ($reference['direction'] ?? '')
            || $variationImageId <= 0
            || ! str_ends_with($variationImageSource, basename($expectedImagePath))) {
            rosa_idempotency_runtime_fail("Page-10 Pottsmith variation {$code} must keep the exact angle and source-matched image.");
        }
        $verifiedPageTenReferences++;
    }
}
if ($verifiedPageTenReferences !== 12) {
    rosa_idempotency_runtime_fail(sprintf('Expected 12 page-10 Pottsmith angle variations, found %d.', $verifiedPageTenReferences));
}

$knivesPageFourProducts = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => str_contains((string) ($entry['mediaSourceUrl'] ?? ''), 'rosa-knives-catalogue.pdf#page=5')
));
if (count($knivesPageFourProducts) !== 5) {
    rosa_idempotency_runtime_fail('Knives printed page 4 must import as exactly five reviewed canonical product groups.');
}

$verifiedKnivesPageFourReferences = 0;
$knivesPageFourSimpleProducts = 0;
foreach ($knivesPageFourProducts as $entry) {
    $parentIds = get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'post_parent' => 0,
        'posts_per_page' => 2,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::PRODUCT_ID_META,
        'meta_value' => (string) ($entry['id'] ?? ''),
    ]);
    if (count($parentIds) !== 1) {
        rosa_idempotency_runtime_fail('Each Knives printed-page-4 group must import to exactly one canonical WooCommerce parent.');
    }

    $parentId = (int) $parentIds[0];
    $parent = wc_get_product($parentId);
    $references = is_array($entry['catalogueCodes'] ?? null) ? $entry['catalogueCodes'] : [];
    $isVariable = count($references) > 1;
    if (! $parent instanceof WC_Product
        || ($isVariable && ! $parent instanceof WC_Product_Variable)
        || (! $isVariable && ! $parent instanceof WC_Product_Simple)
        || $parent->get_name() !== (string) ($entry['name'] ?? '')
        || get_post_field('post_name', $parentId) !== (string) ($entry['slug'] ?? '')
        || ! has_term('knives', 'product_cat', $parentId)) {
        rosa_idempotency_runtime_fail('A Knives printed-page-4 product must retain its canonical name, slug, family and simple/variable type.');
    }

    $parentImageId = (int) $parent->get_image_id();
    $parentImagePath = (string) ($entry['mediaFallbackPath'] ?? $entry['mediaPath'] ?? '');
    $parentImageSource = $parentImageId > 0
        ? (string) get_post_meta($parentImageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    if ($parentImageId <= 0 || ! str_ends_with($parentImageSource, basename($parentImagePath))) {
        rosa_idempotency_runtime_fail('Each Knives printed-page-4 parent must use its source-matched product image.');
    }

    if (! $isVariable) {
        $knivesPageFourSimpleProducts++;
        if ((string) $parent->get_sku() !== (string) ($references[0]['code'] ?? '')) {
            rosa_idempotency_runtime_fail('A simple Knives printed-page-4 product must retain its exact catalogue reference.');
        }
        $verifiedKnivesPageFourReferences++;
        continue;
    }

    $attributeOptions = $parent->get_variation_attributes();
    $axis = match ((string) ($entry['id'] ?? '')) {
        'product-knives-kuhnt-corneal-scarifier' => ['Figure' => ['Fig.1', 'Fig.2', 'Fig.3', 'Fig.4']],
        'product-knives-foreign-body-needle' => ['Direction' => ['Straight', 'Curved']],
        'product-knives-meyhoefer' => ['Tip Diameter' => ['0.5 mm', '1.0 mm', '1.5 mm', '1.8 mm', '2.0 mm', '2.5 mm', '3.0 mm', '3.5 mm', '4.0 mm', '4.5 mm']],
        default => [],
    };
    foreach ($axis as $label => $expectedOptions) {
        $actualOptions = array_values(array_map('strval', $attributeOptions[$label] ?? []));
        sort($actualOptions, SORT_STRING);
        sort($expectedOptions, SORT_STRING);
        if ($actualOptions !== $expectedOptions) {
            rosa_idempotency_runtime_fail("{$entry['name']} must expose the exact {$label} options in the WooCommerce configuration selector.");
        }
    }

    $variationsBySku = [];
    foreach ($parent->get_children() as $variationId) {
        $variation = wc_get_product((int) $variationId);
        if ($variation instanceof WC_Product_Variation) {
            $variationsBySku[(string) $variation->get_sku()] = $variation;
        }
    }
    foreach ($references as $reference) {
        $code = (string) ($reference['code'] ?? '');
        $variation = $variationsBySku[$code] ?? null;
        if (! $variation instanceof WC_Product_Variation) {
            rosa_idempotency_runtime_fail("Knives printed-page-4 reference {$code} must import as a real WooCommerce variation.");
        }
        $attributes = $variation->get_attributes();
        $expectedImagePath = (string) ($reference['mediaFallbackPath'] ?? $reference['mediaPath'] ?? $parentImagePath);
        $variationImageId = (int) $variation->get_image_id();
        $variationImageSource = $variationImageId > 0
            ? (string) get_post_meta($variationImageId, CatalogueImporter::SOURCE_PATH_META, true)
            : '';
        foreach ([
            'direction' => 'direction',
            'figure' => 'figure',
            'tipDiameter' => 'tip-diameter',
        ] as $sourceKey => $attributeKey) {
            $expectedValue = (string) ($reference[$sourceKey] ?? '');
            if ($expectedValue !== '' && (string) ($attributes[$attributeKey] ?? $attributes['pa_' . $attributeKey] ?? '') !== $expectedValue) {
                rosa_idempotency_runtime_fail("Knives printed-page-4 reference {$code} must retain its exact {$sourceKey} configuration.");
            }
        }
        if ($variationImageId <= 0 || ! str_ends_with($variationImageSource, basename($expectedImagePath))) {
            rosa_idempotency_runtime_fail("Knives printed-page-4 variation {$code} must use its exact assigned source image.");
        }
        $verifiedKnivesPageFourReferences++;
    }
}
if ($verifiedKnivesPageFourReferences !== 18 || $knivesPageFourSimpleProducts !== 2) {
    rosa_idempotency_runtime_fail(sprintf(
        'Expected 18 reviewed Knives page-4 references including two simple products; found %d references and %d simple products.',
        $verifiedKnivesPageFourReferences,
        $knivesPageFourSimpleProducts
    ));
}

$knivesPageFiveProducts = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => str_contains((string) ($entry['mediaSourceUrl'] ?? ''), 'rosa-knives-catalogue.pdf#page=6')
));
if (count($knivesPageFiveProducts) !== 8) {
    rosa_idempotency_runtime_fail('Knives printed page 5 must import as eight exact source groupings.');
}

$verifiedKnivesPageFiveReferences = 0;
$knivesPageFiveSimpleProducts = 0;
foreach ($knivesPageFiveProducts as $entry) {
    $parentIds = get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'post_parent' => 0,
        'posts_per_page' => 2,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::PRODUCT_ID_META,
        'meta_value' => (string) ($entry['id'] ?? ''),
    ]);
    if (count($parentIds) !== 1) {
        rosa_idempotency_runtime_fail('Each Knives printed-page-5 group must import to exactly one canonical WooCommerce parent.');
    }

    $parentId = (int) $parentIds[0];
    $parent = wc_get_product($parentId);
    $references = is_array($entry['catalogueCodes'] ?? null) ? $entry['catalogueCodes'] : [];
    $isVariable = count($references) > 1;
    if (! $parent instanceof WC_Product
        || ($isVariable && ! $parent instanceof WC_Product_Variable)
        || (! $isVariable && ! $parent instanceof WC_Product_Simple)
        || $parent->get_name() !== (string) ($entry['name'] ?? '')
        || get_post_field('post_name', $parentId) !== (string) ($entry['slug'] ?? '')
        || ! has_term('knives', 'product_cat', $parentId)) {
        rosa_idempotency_runtime_fail('A Knives printed-page-5 product must retain its source name, family, identity and correct simple/variable type.');
    }

    $parentImageId = (int) $parent->get_image_id();
    $parentImagePath = (string) ($entry['mediaFallbackPath'] ?? $entry['mediaPath'] ?? '');
    $parentImageSource = $parentImageId > 0
        ? (string) get_post_meta($parentImageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    if ($parentImageId <= 0 || ! str_ends_with($parentImageSource, basename($parentImagePath))) {
        rosa_idempotency_runtime_fail('Each Knives printed-page-5 parent must use its page-matched product image.');
    }

    if (! $isVariable) {
        $knivesPageFiveSimpleProducts++;
        if ((string) $parent->get_sku() !== (string) ($references[0]['code'] ?? '')) {
            rosa_idempotency_runtime_fail('A simple Knives printed-page-5 product must retain its exact public reference, including leading zeroes.');
        }
        $verifiedKnivesPageFiveReferences++;
        continue;
    }

    $expectedOptions = array_values(array_filter(array_map(
        static fn (array $reference): string => (string) ($reference['catalogueOption'] ?? ''),
        $references
    )));
    $attributeOptions = $parent->get_variation_attributes();
    if ($expectedOptions !== []) {
        $actualOptions = array_values(array_map('strval', $attributeOptions['Catalogue Option'] ?? []));
        sort($actualOptions, SORT_STRING);
        $sortedExpectedOptions = $expectedOptions;
        sort($sortedExpectedOptions, SORT_STRING);
        if ($actualOptions !== $sortedExpectedOptions) {
            rosa_idempotency_runtime_fail("{$entry['name']} must expose the distinct, neutral Catalogue Option values in its selector.");
        }
    }

    $variationsBySku = [];
    foreach ($parent->get_children() as $variationId) {
        $variation = wc_get_product((int) $variationId);
        if ($variation instanceof WC_Product_Variation) {
            $variationsBySku[(string) $variation->get_sku()] = $variation;
        }
    }
    foreach ($references as $reference) {
        $code = (string) ($reference['code'] ?? '');
        $variation = $variationsBySku[$code] ?? null;
        if (! $variation instanceof WC_Product_Variation) {
            rosa_idempotency_runtime_fail("Knives printed-page-5 reference {$code} must import as a real WooCommerce variation.");
        }
        $attributes = $variation->get_attributes();
        foreach ([
            'size' => 'size',
            'direction' => 'direction',
            'catalogueOption' => 'catalogue-option',
        ] as $sourceKey => $attributeKey) {
            $expectedValue = (string) ($reference[$sourceKey] ?? '');
            if ($expectedValue !== '' && (string) ($attributes[$attributeKey] ?? $attributes['pa_' . $attributeKey] ?? '') !== $expectedValue) {
                rosa_idempotency_runtime_fail("Knives printed-page-5 reference {$code} must retain its exact {$sourceKey} configuration.");
            }
        }
        $expectedImagePath = (string) ($reference['mediaFallbackPath'] ?? $reference['mediaPath'] ?? $parentImagePath);
        $variationImageId = (int) $variation->get_image_id();
        $variationImageSource = $variationImageId > 0
            ? (string) get_post_meta($variationImageId, CatalogueImporter::SOURCE_PATH_META, true)
            : '';
        if ($variationImageId <= 0 || ! str_ends_with($variationImageSource, basename($expectedImagePath))) {
            rosa_idempotency_runtime_fail("Knives printed-page-5 variation {$code} must use its exact selected source illustration.");
        }
        $verifiedKnivesPageFiveReferences++;
    }
}
if ($verifiedKnivesPageFiveReferences !== 13 || $knivesPageFiveSimpleProducts !== 5) {
    rosa_idempotency_runtime_fail(sprintf(
        'Expected 13 reviewed Knives page-5 references including five simple products; found %d references and %d simple products.',
        $verifiedKnivesPageFiveReferences,
        $knivesPageFiveSimpleProducts
    ));
}

$knivesPageSixProducts = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => str_contains((string) ($entry['mediaSourceUrl'] ?? ''), 'rosa-knives-catalogue.pdf#page=7')
));
if (count($knivesPageSixProducts) !== 5) {
    rosa_idempotency_runtime_fail('Knives printed page 6 must import as four simple models and one exact Rosen configuration group.');
}

$verifiedKnivesPageSixReferences = 0;
$knivesPageSixSimpleProducts = 0;
foreach ($knivesPageSixProducts as $entry) {
    $parentIds = get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'post_parent' => 0,
        'posts_per_page' => 2,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::PRODUCT_ID_META,
        'meta_value' => (string) ($entry['id'] ?? ''),
    ]);
    if (count($parentIds) !== 1) {
        rosa_idempotency_runtime_fail('Each Knives printed-page-6 group must import to exactly one canonical WooCommerce parent.');
    }

    $parentId = (int) $parentIds[0];
    $parent = wc_get_product($parentId);
    $references = is_array($entry['catalogueCodes'] ?? null) ? $entry['catalogueCodes'] : [];
    $isVariable = count($references) > 1;
    if (! $parent instanceof WC_Product
        || ($isVariable && ! $parent instanceof WC_Product_Variable)
        || (! $isVariable && ! $parent instanceof WC_Product_Simple)
        || $parent->get_name() !== (string) ($entry['name'] ?? '')
        || get_post_field('post_name', $parentId) !== (string) ($entry['slug'] ?? '')
        || ! has_term('knives', 'product_cat', $parentId)) {
        rosa_idempotency_runtime_fail('A Knives printed-page-6 product must retain its exact name, family, identity, and simple/variable type.');
    }

    $parentImageId = (int) $parent->get_image_id();
    $parentImagePath = (string) ($entry['mediaFallbackPath'] ?? $entry['mediaPath'] ?? '');
    $parentImageSource = $parentImageId > 0
        ? (string) get_post_meta($parentImageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    if ($parentImageId <= 0 || ! str_ends_with($parentImageSource, basename($parentImagePath))) {
        rosa_idempotency_runtime_fail('Each Knives printed-page-6 parent must use its exact source-page product image.');
    }

    if (! $isVariable) {
        $knivesPageSixSimpleProducts++;
        if ((string) $parent->get_sku() !== (string) ($references[0]['code'] ?? '')) {
            rosa_idempotency_runtime_fail('Each simple Knives printed-page-6 product must keep its exact public reference.');
        }
        $verifiedKnivesPageSixReferences++;
        continue;
    }

    $expectedTipDiameters = array_values(array_map(
        static fn (array $reference): string => (string) ($reference['tipDiameter'] ?? ''),
        $references
    ));
    $actualTipDiameters = array_values(array_map('strval', $parent->get_variation_attributes()['Tip Diameter'] ?? []));
    sort($expectedTipDiameters, SORT_STRING);
    sort($actualTipDiameters, SORT_STRING);
    if ($actualTipDiameters !== $expectedTipDiameters) {
        rosa_idempotency_runtime_fail('Rosen must expose exactly the seven source-printed tip diameters as a selectable WooCommerce axis.');
    }

    $variationsBySku = [];
    foreach ($parent->get_children() as $variationId) {
        $variation = wc_get_product((int) $variationId);
        if ($variation instanceof WC_Product_Variation) {
            $variationsBySku[(string) $variation->get_sku()] = $variation;
        }
    }
    foreach ($references as $reference) {
        $code = (string) ($reference['code'] ?? '');
        $variation = $variationsBySku[$code] ?? null;
        if (! $variation instanceof WC_Product_Variation) {
            rosa_idempotency_runtime_fail("Rosen reference {$code} must import as a real WooCommerce variation.");
        }
        $attributes = $variation->get_attributes();
        $expectedImagePath = (string) ($reference['mediaFallbackPath'] ?? $reference['mediaPath'] ?? $parentImagePath);
        $variationImageId = (int) $variation->get_image_id();
        $variationImageSource = $variationImageId > 0
            ? (string) get_post_meta($variationImageId, CatalogueImporter::SOURCE_PATH_META, true)
            : '';
        if ((string) ($attributes['tip-diameter'] ?? $attributes['pa_tip-diameter'] ?? '') !== (string) ($reference['tipDiameter'] ?? '')
            || (string) ($attributes['size'] ?? $attributes['pa_size'] ?? '') !== '16 cm'
            || $variationImageId <= 0
            || ! str_ends_with($variationImageSource, basename($expectedImagePath))) {
            rosa_idempotency_runtime_fail("Rosen variation {$code} must retain the exact length, tip diameter, and source-matched image.");
        }
        $verifiedKnivesPageSixReferences++;
    }
}
if ($verifiedKnivesPageSixReferences !== 11 || $knivesPageSixSimpleProducts !== 4) {
    rosa_idempotency_runtime_fail(sprintf(
        'Expected 11 reviewed Knives page-6 references including four simple products; found %d references and %d simple products.',
        $verifiedKnivesPageSixReferences,
        $knivesPageSixSimpleProducts
    ));
}

$knivesPageSevenProducts = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => str_contains((string) ($entry['mediaSourceUrl'] ?? ''), 'rosa-knives-catalogue.pdf#page=8')
));
if (count($knivesPageSevenProducts) !== 2) {
    rosa_idempotency_runtime_fail('Knives printed page 7 must import as the Buck and Ballenger source groupings.');
}

$verifiedKnivesPageSevenReferences = 0;
foreach ($knivesPageSevenProducts as $entry) {
    $parentIds = get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'post_parent' => 0,
        'posts_per_page' => 2,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::PRODUCT_ID_META,
        'meta_value' => (string) ($entry['id'] ?? ''),
    ]);
    if (count($parentIds) !== 1) {
        rosa_idempotency_runtime_fail('Each Knives printed-page-7 group must import to exactly one canonical WooCommerce parent.');
    }

    $parentId = (int) $parentIds[0];
    $parent = wc_get_product($parentId);
    $references = is_array($entry['catalogueCodes'] ?? null) ? $entry['catalogueCodes'] : [];
    $expectedReferenceCount = ($entry['id'] ?? '') === 'product-knives-buck-knife-head-options-16cm' ? 28 : 6;
    $parentImagePath = (string) ($entry['mediaFallbackPath'] ?? $entry['mediaPath'] ?? '');
    $parentImageId = $parent instanceof WC_Product ? (int) $parent->get_image_id() : 0;
    $parentImageSource = $parentImageId > 0
        ? (string) get_post_meta($parentImageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    if (! $parent instanceof WC_Product_Variable
        || $parent->get_name() !== (string) ($entry['name'] ?? '')
        || get_post_field('post_name', $parentId) !== (string) ($entry['slug'] ?? '')
        || ! has_term('knives', 'product_cat', $parentId)
        || count($references) !== $expectedReferenceCount
        || $parentImageId <= 0
        || ! str_ends_with($parentImageSource, basename($parentImagePath))) {
        rosa_idempotency_runtime_fail('A Knives printed-page-7 parent must keep its exact name, family, reference group, and source-matched image.');
    }

    $expectedSizes = ($entry['id'] ?? '') === 'product-knives-buck-knife-head-options-16cm'
        ? ['#000', '#00', '#0', '#1', '#2', '#3', '#4']
        : ['3 mm', '4 mm', '5 mm'];
    $expectedOptions = ($entry['id'] ?? '') === 'product-knives-buck-knife-head-options-16cm'
        ? ['Option 1', 'Sharp', 'Option 2', 'Blunt']
        : ['Option 1', 'Option 2'];
    $variationAxes = $parent->get_variation_attributes();
    $actualSizes = array_values(array_map('strval', $variationAxes['Size'] ?? []));
    $actualOptions = array_values(array_map('strval', $variationAxes['Catalogue Option'] ?? []));
    sort($expectedSizes, SORT_STRING);
    sort($actualSizes, SORT_STRING);
    sort($expectedOptions, SORT_STRING);
    sort($actualOptions, SORT_STRING);
    if ($actualSizes !== $expectedSizes || $actualOptions !== $expectedOptions) {
        rosa_idempotency_runtime_fail('Buck and Ballenger must expose only their exact printed size and option selector values.');
    }

    $variationsBySku = [];
    foreach ($parent->get_children() as $variationId) {
        $variation = wc_get_product((int) $variationId);
        if ($variation instanceof WC_Product_Variation) {
            $variationsBySku[(string) $variation->get_sku()] = $variation;
        }
    }
    foreach ($references as $reference) {
        $code = (string) ($reference['code'] ?? '');
        $variation = $variationsBySku[$code] ?? null;
        if (! $variation instanceof WC_Product_Variation) {
            rosa_idempotency_runtime_fail("Knives printed-page-7 reference {$code} must import as a real WooCommerce variation.");
        }
        $attributes = $variation->get_attributes();
        $expectedImagePath = (string) ($reference['mediaFallbackPath'] ?? $reference['mediaPath'] ?? $parentImagePath);
        $variationImageId = (int) $variation->get_image_id();
        $variationImageSource = $variationImageId > 0
            ? (string) get_post_meta($variationImageId, CatalogueImporter::SOURCE_PATH_META, true)
            : '';
        if ((string) ($attributes['size'] ?? $attributes['pa_size'] ?? '') !== (string) ($reference['size'] ?? '')
            || (string) ($attributes['catalogue-option'] ?? $attributes['pa_catalogue-option'] ?? '') !== (string) ($reference['catalogueOption'] ?? '')
            || $variationImageId <= 0
            || ! str_ends_with($variationImageSource, basename($expectedImagePath))) {
            rosa_idempotency_runtime_fail("Knives printed-page-7 variation {$code} must preserve its exact size, source option, and image.");
        }
        $verifiedKnivesPageSevenReferences++;
    }
}
if ($verifiedKnivesPageSevenReferences !== 34) {
    rosa_idempotency_runtime_fail(sprintf('Expected 34 reviewed Knives page-7 configurations, found %d.', $verifiedKnivesPageSevenReferences));
}

$knivesPageEightProducts = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => str_contains((string) ($entry['mediaSourceUrl'] ?? ''), 'rosa-knives-catalogue.pdf#page=9')
));
if (count($knivesPageEightProducts) !== 5) {
    rosa_idempotency_runtime_fail('Knives printed page 8 must import exactly five reviewed canonical product groups.');
}

$verifiedKnivesPageEightReferences = 0;
foreach ($knivesPageEightProducts as $entry) {
    $references = is_array($entry['catalogueCodes'] ?? null) ? $entry['catalogueCodes'] : [];
    $parentIds = get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'post_parent' => 0,
        'posts_per_page' => 2,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::PRODUCT_ID_META,
        'meta_value' => (string) ($entry['id'] ?? ''),
    ]);
    if (count($parentIds) !== 1) {
        rosa_idempotency_runtime_fail('Each Knives printed-page-8 group must import to exactly one canonical WooCommerce parent.');
    }

    $parentId = (int) $parentIds[0];
    $parent = wc_get_product($parentId);
    $parentImagePath = (string) ($entry['mediaFallbackPath'] ?? $entry['mediaPath'] ?? '');
    $parentImageId = $parent instanceof WC_Product ? (int) $parent->get_image_id() : 0;
    $parentImageSource = $parentImageId > 0
        ? (string) get_post_meta($parentImageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    $isVariable = count($references) > 1;
    if (! $parent instanceof WC_Product
        || ($isVariable && ! $parent instanceof WC_Product_Variable)
        || (! $isVariable && ! $parent instanceof WC_Product_Simple)
        || $parent->get_name() !== (string) ($entry['name'] ?? '')
        || get_post_field('post_name', $parentId) !== (string) ($entry['slug'] ?? '')
        || ! has_term('knives', 'product_cat', $parentId)
        || $parentImageId <= 0
        || ! str_ends_with($parentImageSource, basename($parentImagePath))) {
        rosa_idempotency_runtime_fail('A Knives printed-page-8 parent must retain its exact identity, type, family, and source-matched image.');
    }

    $variationsBySku = [];
    if ($parent instanceof WC_Product_Variable) {
        foreach ($parent->get_children() as $variationId) {
            $variation = wc_get_product((int) $variationId);
            if ($variation instanceof WC_Product_Variation) {
                $variationsBySku[(string) $variation->get_sku()] = $variation;
            }
        }
        if (count($variationsBySku) !== count($references)) {
            rosa_idempotency_runtime_fail('Joseph and Cottle must import only the configurations recorded for printed page 8.');
        }
    }

    foreach ($references as $reference) {
        $code = (string) ($reference['code'] ?? '');
        if ($parent instanceof WC_Product_Simple) {
            if ($parent->get_sku() !== $code) {
                rosa_idempotency_runtime_fail("Simple Knives printed-page-8 product {$code} must keep its exact source SKU.");
            }
            $verifiedKnivesPageEightReferences++;
            continue;
        }

        $variation = $variationsBySku[$code] ?? null;
        if (! $variation instanceof WC_Product_Variation) {
            rosa_idempotency_runtime_fail("Knives printed-page-8 reference {$code} must import as a real WooCommerce variation.");
        }
        $attributes = $variation->get_attributes();
        $expectedImagePath = (string) ($reference['mediaFallbackPath'] ?? $reference['mediaPath'] ?? $parentImagePath);
        $variationImageId = (int) $variation->get_image_id();
        $variationImageSource = $variationImageId > 0
            ? (string) get_post_meta($variationImageId, CatalogueImporter::SOURCE_PATH_META, true)
            : '';
        if ((string) ($attributes['size'] ?? $attributes['pa_size'] ?? '') !== (string) ($reference['size'] ?? '')
            || (string) ($attributes['direction'] ?? $attributes['pa_direction'] ?? '') !== (string) ($reference['direction'] ?? '')
            || (string) ($attributes['catalogue-option'] ?? $attributes['pa_catalogue-option'] ?? '') !== (string) ($reference['catalogueOption'] ?? '')
            || $variationImageId <= 0
            || ! str_ends_with($variationImageSource, basename($expectedImagePath))) {
            rosa_idempotency_runtime_fail("Knives printed-page-8 variation {$code} must retain exact selectors and source-matched imagery.");
        }
        $verifiedKnivesPageEightReferences++;
    }
}
if ($verifiedKnivesPageEightReferences !== 9) {
    rosa_idempotency_runtime_fail(sprintf('Expected nine reviewed Knives page-8 references, found %d.', $verifiedKnivesPageEightReferences));
}

$knivesPageElevenProducts = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => str_contains((string) ($entry['mediaSourceUrl'] ?? ''), 'rosa-knives-catalogue.pdf#page=12')
));
if (count($knivesPageElevenProducts) !== 8) {
    rosa_idempotency_runtime_fail('Knives printed page 11 must contain eight individually sourced simple products.');
}
$verifiedKnivesPageElevenReferences = 0;
foreach ($knivesPageElevenProducts as $entry) {
    $canonicalId = (string) ($entry['id'] ?? '');
    $parentIds = get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'post_parent' => 0,
        'posts_per_page' => 2,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::PRODUCT_ID_META,
        'meta_value' => $canonicalId,
    ]);
    if (count($parentIds) !== 1) {
        rosa_idempotency_runtime_fail("Knives printed-page-11 product {$canonicalId} must import to exactly one canonical parent.");
    }
    $parentId = (int) $parentIds[0];
    $parent = wc_get_product($parentId);
    $references = is_array($entry['catalogueCodes'] ?? null) ? $entry['catalogueCodes'] : [];
    $reference = $references[0] ?? [];
    $code = (string) ($reference['code'] ?? '');
    $imagePath = (string) ($entry['mediaFallbackPath'] ?? $entry['mediaPath'] ?? '');
    $imageId = (int) get_post_thumbnail_id($parentId);
    $imageSource = $imageId > 0
        ? (string) get_post_meta($imageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    if (count($references) !== 1
        || ! $parent instanceof WC_Product_Simple
        || $parent->get_name() !== (string) ($entry['name'] ?? '')
        || $parent->get_sku() !== $code
        || (int) wc_get_product_id_by_sku($code) !== $parentId
        || ! has_term('knives', 'product_cat', $parentId)
        || $imageId <= 0
        || ! str_ends_with($imageSource, basename($imagePath))) {
        rosa_idempotency_runtime_fail("Knives printed-page-11 product {$code} must preserve its simple type, exact identity, family, SKU, and source-matched image.");
    }
    if ($code === '45-6009' && ! str_contains((string) $parent->get_description(), 'three blades: 4 mm, 6 mm, and 8 mm')) {
        rosa_idempotency_runtime_fail('Bier 45-6009 must retain its source-listed three-blade sizes.');
    }
    if ($code === '45-6011' && ! str_contains((string) $parent->get_description(), 'three blades')) {
        rosa_idempotency_runtime_fail('Goulian 45-6011 must retain the source-listed three-blade note.');
    }
    $verifiedKnivesPageElevenReferences++;
}
if ($verifiedKnivesPageElevenReferences !== 8) {
    rosa_idempotency_runtime_fail(sprintf('Expected eight reviewed Knives page-11 references, found %d.', $verifiedKnivesPageElevenReferences));
}

$knivesPageTwelveProducts = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => str_contains((string) ($entry['mediaSourceUrl'] ?? ''), 'rosa-knives-catalogue.pdf#page=13')
));
if (count($knivesPageTwelveProducts) !== 13) {
    rosa_idempotency_runtime_fail('Knives printed page 12 must contain thirteen individually sourced simple products.');
}
$verifiedKnivesPageTwelveReferences = 0;
foreach ($knivesPageTwelveProducts as $entry) {
    $canonicalId = (string) ($entry['id'] ?? '');
    $parentIds = get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'post_parent' => 0,
        'posts_per_page' => 2,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::PRODUCT_ID_META,
        'meta_value' => $canonicalId,
    ]);
    if (count($parentIds) !== 1) {
        rosa_idempotency_runtime_fail("Knives printed-page-12 product {$canonicalId} must import to exactly one canonical parent.");
    }
    $parentId = (int) $parentIds[0];
    $parent = wc_get_product($parentId);
    $references = is_array($entry['catalogueCodes'] ?? null) ? $entry['catalogueCodes'] : [];
    $reference = $references[0] ?? [];
    $code = (string) ($reference['code'] ?? '');
    $imagePath = (string) ($entry['mediaFallbackPath'] ?? $entry['mediaPath'] ?? '');
    $imageId = (int) get_post_thumbnail_id($parentId);
    $imageSource = $imageId > 0
        ? (string) get_post_meta($imageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    if (count($references) !== 1
        || ! $parent instanceof WC_Product_Simple
        || $parent->get_name() !== (string) ($entry['name'] ?? '')
        || $parent->get_sku() !== $code
        || (int) wc_get_product_id_by_sku($code) !== $parentId
        || ! has_term('knives', 'product_cat', $parentId)
        || $imageId <= 0
        || ! str_ends_with($imageSource, basename($imagePath))) {
        rosa_idempotency_runtime_fail("Knives printed-page-12 product {$code} must preserve its slash SKU, simple identity, family, and source crop.");
    }
    $verifiedKnivesPageTwelveReferences++;
}
if ($verifiedKnivesPageTwelveReferences !== 13) {
    rosa_idempotency_runtime_fail(sprintf('Expected thirteen reviewed Knives page-12 references, found %d.', $verifiedKnivesPageTwelveReferences));
}

$knivesPageThirteenProducts = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => str_contains((string) ($entry['mediaSourceUrl'] ?? ''), 'rosa-knives-catalogue.pdf#page=14')
));
if (count($knivesPageThirteenProducts) !== 4) {
    rosa_idempotency_runtime_fail('Knives printed-page-13 must publish only its four fully named, source-backed products.');
}
$verifiedKnivesPageThirteenReferences = 0;
foreach ($knivesPageThirteenProducts as $entry) {
    $canonicalId = (string) ($entry['id'] ?? '');
    $parentIds = get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'post_parent' => 0,
        'posts_per_page' => 2,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::PRODUCT_ID_META,
        'meta_value' => $canonicalId,
    ]);
    if (count($parentIds) !== 1) {
        rosa_idempotency_runtime_fail("Knives printed-page-13 product {$canonicalId} must import to exactly one canonical parent.");
    }

    $parentId = (int) $parentIds[0];
    $parent = wc_get_product($parentId);
    $references = is_array($entry['catalogueCodes'] ?? null) ? $entry['catalogueCodes'] : [];
    $reference = $references[0] ?? [];
    $code = (string) ($reference['code'] ?? '');
    $imageId = (int) get_post_thumbnail_id($parentId);
    $imageSource = $imageId > 0
        ? (string) get_post_meta($imageId, CatalogueImporter::SOURCE_PATH_META, true)
        : '';
    $imagePath = (string) ($entry['mediaFallbackPath'] ?? $entry['mediaPath'] ?? '');
    if (count($references) !== 1
        || ! $parent instanceof WC_Product_Simple
        || $parent->get_name() !== (string) ($entry['name'] ?? '')
        || $parent->get_sku() !== $code
        || (int) wc_get_product_id_by_sku($code) !== $parentId
        || ! has_term('knives', 'product_cat', $parentId)
        || $imageId <= 0
        || ! str_ends_with($imageSource, basename($imagePath))) {
        rosa_idempotency_runtime_fail("Knives printed-page-13 product {$code} must retain its exact named simple identity and source image.");
    }
    $verifiedKnivesPageThirteenReferences++;
}
if ($verifiedKnivesPageThirteenReferences !== 4) {
    rosa_idempotency_runtime_fail(sprintf('Expected four published Knives page-13 references, found %d.', $verifiedKnivesPageThirteenReferences));
}

$knivesPageFourteenProducts = array_values(array_filter(
    $canonicalManifest['products'],
    static fn (array $entry): bool => str_contains((string) ($entry['mediaSourceUrl'] ?? ''), 'rosa-knives-catalogue.pdf#page=15')
));
if (count($knivesPageFourteenProducts) !== 4) {
    rosa_idempotency_runtime_fail('Knives printed-page-14 must contain four source-backed products with seven exact references.');
}
$verifiedKnivesPageFourteenReferences = 0;
foreach ($knivesPageFourteenProducts as $entry) {
    $canonicalId = (string) ($entry['id'] ?? '');
    $parentIds = get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'post_parent' => 0,
        'posts_per_page' => 2,
        'fields' => 'ids',
        'meta_key' => CatalogueImporter::PRODUCT_ID_META,
        'meta_value' => $canonicalId,
    ]);
    if (count($parentIds) !== 1) {
        rosa_idempotency_runtime_fail("Knives printed-page-14 product {$canonicalId} must import to exactly one canonical parent.");
    }

    $parentId = (int) $parentIds[0];
    $parent = wc_get_product($parentId);
    $references = is_array($entry['catalogueCodes'] ?? null) ? $entry['catalogueCodes'] : [];
    $isVariable = count($references) > 1;
    if (($isVariable && ! $parent instanceof WC_Product_Variable)
        || (! $isVariable && ! $parent instanceof WC_Product_Simple)
        || $parent->get_name() !== (string) ($entry['name'] ?? '')
        || ! has_term('knives', 'product_cat', $parentId)) {
        rosa_idempotency_runtime_fail("Knives printed-page-14 product {$canonicalId} must preserve its source identity, Woo type, and family.");
    }

    foreach ($references as $reference) {
        $code = (string) ($reference['code'] ?? '');
        $variationId = (int) wc_get_product_id_by_sku($code);
        $variation = $variationId > 0 ? wc_get_product($variationId) : null;
        $imageId = $variation instanceof WC_Product_Variation
            ? (int) $variation->get_image_id()
            : (int) get_post_thumbnail_id($parentId);
        $imageSource = $imageId > 0
            ? (string) get_post_meta($imageId, CatalogueImporter::SOURCE_PATH_META, true)
            : '';
        $imagePath = (string) ($reference['mediaFallbackPath'] ?? $reference['mediaPath'] ?? '');
        if ($code === '' || $variationId <= 0 || $imageId <= 0 || ! str_ends_with($imageSource, basename($imagePath))) {
            rosa_idempotency_runtime_fail("Knives printed-page-14 reference {$code} must resolve to its exact imported source image.");
        }
        if ($isVariable && (! $variation instanceof WC_Product_Variation
            || (int) $variation->get_parent_id() !== $parentId
            || $variation->get_attribute('size') !== (string) ($reference['size'] ?? ''))) {
            rosa_idempotency_runtime_fail("Knives printed-page-14 reference {$code} must retain its source size and canonical parent.");
        }
        if (! $isVariable && (! $parent instanceof WC_Product_Simple
            || $parent->get_sku() !== $code
            || $variationId !== $parentId)) {
            rosa_idempotency_runtime_fail("Knives printed-page-14 simple reference {$code} must retain its exact public SKU.");
        }
        $verifiedKnivesPageFourteenReferences++;
    }
}
if ($verifiedKnivesPageFourteenReferences !== 7) {
    rosa_idempotency_runtime_fail(sprintf('Expected seven reviewed Knives page-14 references, found %d.', $verifiedKnivesPageFourteenReferences));
}

echo "PASS: clean catalogue import is runtime-idempotent for families, parents, variations and attachments\n";
echo "PASS: Punches printed pages 5–8 contain one canonical product with 132 references, exact axes, and source-correct upward/downward imagery\n";
echo "PASS: all thirteen Knives page-12 products, exact slash references, and source crops are verified\n";
echo "PASS: all four Knives page-13 products, printed names, exact SKUs, and source images are verified\n";
echo "PASS: all four Knives page-14 products, seven exact references, selectable sizes, and source crops are verified\n";
echo "PASS: all six page-2 Scissors products, 78 references, three selectable blade-edge configurations, and exact source images are verified\n";
echo "PASS: all eight page-4 Scissors products, 22 references, WooCommerce attributes, and exact source images are verified\n";
echo "PASS: all nine page-5 Scissors products, 42 references, WooCommerce attributes, and exact source images are verified\n";
echo "PASS: all seven page-6 Scissors products, 15 configurations, two simple products, and Ferguson per-configuration images are verified\n";
echo "PASS: all 12 page-7 Scissors products, 14 references, ten simple products, sizes, and exact source images are verified\n";
echo "PASS: all six page-8 Scissors products, nine references, three simple products, finish names, size variations, and exact source images are verified\n";
echo "PASS: all six page-9 Scissors products, 28 references, ribbon directions, micro-scissor sizes, and exact variation images are verified\n";
echo "PASS: both page-10 Pottsmith finishes, 12 angle variations, and exact configuration-specific images are verified\n";
echo "PASS: all five Knives page-4 products, 18 references, Figure/Direction/Tip Diameter selectors, and source images are verified\n";
echo "PASS: all eight Knives page-5 products, 13 references, Catalogue Option selections, leading-zero references, and exact source images are verified\n";
echo "PASS: all five Knives page-6 products, 11 references, seven Rosen tip diameters, and exact source images are verified\n";
echo "PASS: both Knives page-7 products, 34 exact Buck and Ballenger variations, selector axes, and source images are verified\n";
echo "PASS: all five Knives page-8 products, nine references, Joseph size/direction and Cottle option variations, and exact source images are verified\n";
echo "PASS: all eight Knives page-11 products, references, source images, and printed three-blade notes are verified\n";
