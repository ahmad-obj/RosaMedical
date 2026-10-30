<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
$canonical = json_decode((string) file_get_contents($root . '/wordpress/data/canonical-catalogue.json'), true);
$inventory = json_decode((string) file_get_contents($root . '/wordpress/data/catalogue-audit/inventory.json'), true);
if (! is_array($canonical) || ! is_array($inventory)) {
    fwrite(STDERR, "FAIL: canonical catalogue or source inventory is unreadable.\n");
    exit(1);
}

$productId = 'product-punches-caspar-serrated-fenestrated';
$productName = 'CASPAR Serrated and Fenestrated Jaws';
$parentAsset = 'punches-caspar-profile-1-size-2x12';
$groups = [
    ['profile' => 'Illustrated profile 1', 'size' => '2x12 mm', 'asset' => 'punches-caspar-profile-1-size-2x12', 'references' => ['38-4501' => '14.0 cm', '38-4502' => '16.0 cm', '38-4503' => '18.5 cm']],
    ['profile' => 'Illustrated profile 1', 'size' => '3x12 mm', 'asset' => 'punches-caspar-profile-1-size-3x12', 'references' => ['38-4601' => '14.0 cm', '38-4602' => '16.0 cm', '38-4603' => '18.5 cm']],
    ['profile' => 'Illustrated profile 1', 'size' => '4x14 mm', 'asset' => 'punches-caspar-profile-1-size-4x14', 'references' => ['38-4701' => '14.0 cm', '38-4702' => '16.0 cm', '38-4703' => '18.5 cm']],
    ['profile' => 'Illustrated profile 1', 'size' => '5x14 mm', 'asset' => 'punches-caspar-profile-1-size-5x14', 'references' => ['38-4801' => '14.0 cm', '38-4802' => '16.0 cm', '38-4803' => '18.5 cm']],
    ['profile' => 'Illustrated profile 1', 'size' => '6x16 mm', 'asset' => 'punches-caspar-profile-1-size-6x16', 'references' => ['38-4901' => '14.0 cm', '38-4902' => '16.0 cm', '38-4903' => '18.5 cm']],
    ['profile' => 'Illustrated profile 2', 'size' => '2x12 mm', 'asset' => 'punches-caspar-profile-2-size-2x12', 'references' => ['38-4511' => '14.0 cm', '38-4512' => '16.0 cm', '38-4513' => '18.5 cm']],
    ['profile' => 'Illustrated profile 2', 'size' => '3x12 mm', 'asset' => 'punches-caspar-profile-2-size-3x12', 'references' => ['38-4611' => '14.0 cm', '38-4612' => '16.0 cm', '38-4613' => '18.5 cm']],
    ['profile' => 'Illustrated profile 2', 'size' => '4x14 mm', 'asset' => 'punches-caspar-profile-2-size-4x14', 'references' => ['38-4711' => '14.0 cm', '38-4712' => '16.0 cm', '38-4713' => '18.5 cm']],
    ['profile' => 'Illustrated profile 2', 'size' => '5x14 mm', 'asset' => 'punches-caspar-profile-2-size-5x14', 'references' => ['38-4811' => '14.0 cm', '38-4812' => '16.0 cm', '38-4813' => '18.5 cm']],
    ['profile' => 'Illustrated profile 2', 'size' => '6x16 mm', 'asset' => 'punches-caspar-profile-2-size-6x16', 'references' => ['38-4911' => '14.0 cm', '38-4912' => '16.0 cm', '38-4913' => '18.5 cm']],
];
$expectedCodes = [];
foreach ($groups as $group) $expectedCodes = [...$expectedCodes, ...array_keys($group['references'])];
$products = array_values(array_filter(
    $canonical['products'] ?? [],
    static fn (array $candidate): bool => ($candidate['id'] ?? '') === $productId
));
$page = null;
foreach (($inventory['sources'] ?? []) as $source) {
    if (($source['family'] ?? '') !== 'punches') continue;
    foreach (($source['pages'] ?? []) as $candidate) {
        if ((int) ($candidate['physicalPage'] ?? 0) === 14) {
            $page = $candidate;
            break 2;
        }
    }
}

$issues = [];
if (count($products) !== 1) $issues[] = 'Printed page 13 must map its CASPAR group to exactly one canonical variable product.';
if (($canonical['productCount'] ?? null) !== count($canonical['products'] ?? [])) $issues[] = 'The canonical productCount must match its product records.';
if (! is_array($page)
    || ($page['printedPage'] ?? '') !== '13'
    || ($page['disposition'] ?? '') !== 'product-page'
    || ($page['reviewStatus'] ?? '') !== 'transcribed'
    || (int) ($page['mediaSourcePhysicalPage'] ?? 0) !== 14) {
    $issues[] = 'Punches physical page 14 must be transcribed as printed page 13 with reviewed source illustrations.';
}

$product = $products[0] ?? null;
if (! is_array($product)) {
    $issues[] = 'CASPAR must have one canonical product record.';
} else {
    $references = $product['catalogueCodes'] ?? [];
    $codes = array_values(array_map(static fn (array $row): string => (string) ($row['code'] ?? ''), $references));
    if (array_slice($codes, 0, count($expectedCodes)) !== $expectedCodes) $issues[] = 'CASPAR must retain the first 30 page-13 references in source order before later-page additions.';
    if (($product['familySlug'] ?? '') !== 'punches'
        || ($product['name'] ?? '') !== $productName
        || ($product['code'] ?? '') !== '38-4501'
        || ($product['sizes'] ?? []) !== ['2x12 mm', '3x12 mm', '4x14 mm', '5x14 mm', '6x16 mm']
        || ($product['variants'] ?? []) !== ['Illustrated profile 1', 'Illustrated profile 2', 'Illustrated profile 3']
        || ($product['catalogueReference']['page'] ?? '') !== '13–14'
        || ($product['mediaAssetId'] ?? '') !== $parentAsset
        || ! str_contains((string) ($product['mediaSourceUrl'] ?? ''), 'rosa-punches-catalogue.pdf#page=14')
        || ! str_contains((string) ($product['mediaReviewNote'] ?? ''), 'visually matched to physical page 14')) {
        $issues[] = 'CASPAR must preserve its source name, five jaw sizes, two neutral illustrated profiles, and physical-page-14 image provenance.';
    }
    foreach ($groups as $group) {
        foreach ($group['references'] as $code => $shaftLength) {
            $matches = array_values(array_filter($references, static fn (array $row): bool => (string) ($row['code'] ?? '') === $code));
            if (count($matches) !== 1
                || ($matches[0]['catalogueOption'] ?? '') !== $group['profile']
                || ($matches[0]['size'] ?? '') !== $group['size']
                || ($matches[0]['shaftLength'] ?? '') !== $shaftLength
                || ($matches[0]['mediaAssetId'] ?? '') !== $group['asset']
                || ($matches[0]['mediaPath'] ?? '') !== "/media/catalogue-preview/punches/{$group['asset']}.avif"
                || ($matches[0]['mediaFallbackPath'] ?? '') !== "/media/catalogue-preview/punches/{$group['asset']}.webp"
                || ! str_contains((string) ($matches[0]['mediaSourceUrl'] ?? ''), 'rosa-punches-catalogue.pdf#page=14')
                || ! str_contains((string) ($matches[0]['mediaReviewNote'] ?? ''), 'visually matched to physical page 14')) {
                $issues[] = "{$code} must retain its exact profile, jaw size, shaft length, and matching source image.";
            }
        }
    }
}

if (is_array($page)) {
    $entries = $page['entries'] ?? [];
    $pageCodes = array_values(array_map(static fn (array $row): string => (string) ($row['code'] ?? ''), $entries));
    if (count($pageCodes) !== 30 || $pageCodes !== $expectedCodes) {
        $issues[] = 'The printed page-13 inventory must contain all 30 exact references in source order.';
    }
    foreach ($groups as $group) {
        foreach ($group['references'] as $code => $shaftLength) {
            $entryMatches = array_values(array_filter($entries, static fn (array $row): bool => (string) ($row['code'] ?? '') === $code));
            if (count($entryMatches) !== 1
                || ($entryMatches[0]['expectedName'] ?? '') !== $productName
                || ($entryMatches[0]['expectedCanonicalId'] ?? '') !== $productId
                || ($entryMatches[0]['expectedCatalogueOption'] ?? '') !== $group['profile']
                || ($entryMatches[0]['expectedSize'] ?? '') !== $group['size']
                || ($entryMatches[0]['expectedShaftLength'] ?? '') !== $shaftLength
                || ($entryMatches[0]['expectedMediaAssetId'] ?? '') !== $parentAsset
                || ($entryMatches[0]['expectedConfigurationMediaAssetId'] ?? '') !== $group['asset']) {
                $issues[] = "Inventory mapping for {$code} must preserve its exact product, profile, jaw size, shaft length, and image.";
            }
        }
    }
}

foreach (array_unique([$parentAsset, ...array_column($groups, 'asset')]) as $asset) {
    foreach (['avif', 'webp'] as $extension) {
        $path = "/media/catalogue-preview/punches/{$asset}.{$extension}";
        if (! is_file($root . '/apps/web/public' . $path)) $issues[] = "{$asset}.{$extension} is missing.";
    }
}

if ($issues !== []) {
    fwrite(STDERR, "FAIL: Punches printed page 13 mapping is incomplete:\n- " . implode("\n- ", $issues) . "\n");
    exit(1);
}

echo "PASS: Punches printed page 13 maps all 30 CASPAR references to exact neutral profile, jaw size, shaft length, and source artwork.\n";
