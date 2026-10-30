<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
$canonical = json_decode((string) file_get_contents($root . '/wordpress/data/canonical-catalogue.json'), true);
$inventory = json_decode((string) file_get_contents($root . '/wordpress/data/catalogue-audit/inventory.json'), true);
if (! is_array($canonical) || ! is_array($inventory)) {
    fwrite(STDERR, "FAIL: canonical catalogue or source inventory is unreadable.\n");
    exit(1);
}

$productId = 'product-punches-ferris-smith-cushing';
$productName = 'Ferris-Smith-Cushing Punch';
$profiles = [
    'Illustrated profile 1' => [
        'asset' => 'punches-ferris-smith-cushing-profile-1',
        'sizes' => ['38-3902' => '2x10 mm', '38-3903' => '3x10 mm', '38-3904' => '4x10 mm', '38-3906' => '6x10 mm'],
    ],
    'Illustrated profile 2' => [
        'asset' => 'punches-ferris-smith-cushing-profile-2',
        'sizes' => ['38-3912' => '2x10 mm', '38-3913' => '3x10 mm', '38-3914' => '4x10 mm', '38-3916' => '6x10 mm'],
    ],
    'Illustrated profile 3' => [
        'asset' => 'punches-ferris-smith-cushing-profile-3',
        'sizes' => ['38-3922' => '2x10 mm', '38-3923' => '3x10 mm', '38-3924' => '4x10 mm', '38-3926' => '6x10 mm'],
    ],
];
$expectedCodes = array_merge(...array_map(static fn (array $profile): array => array_keys($profile['sizes']), array_values($profiles)));
$products = array_values(array_filter(
    $canonical['products'] ?? [],
    static fn (array $candidate): bool => ($candidate['id'] ?? '') === $productId
));
$product = $products[0] ?? null;
$page = null;
foreach (($inventory['sources'] ?? []) as $source) {
    if (($source['family'] ?? '') !== 'punches') continue;
    foreach (($source['pages'] ?? []) as $candidate) {
        if ((int) ($candidate['physicalPage'] ?? 0) === 11) {
            $page = $candidate;
            break 2;
        }
    }
}

$issues = [];
if (count($products) !== 1) $issues[] = 'Printed page 10 must add exactly one Ferris-Smith-Cushing parent.';
if (($canonical['productCount'] ?? null) !== count($canonical['products'] ?? [])) $issues[] = 'The canonical productCount must match its product records.';
if (! is_array($page)
    || ($page['printedPage'] ?? '') !== '10'
    || ($page['disposition'] ?? '') !== 'product-page'
    || ($page['reviewStatus'] ?? '') !== 'transcribed'
    || (int) ($page['mediaSourcePhysicalPage'] ?? 0) !== 11) {
    $issues[] = 'Punches physical page 11 must be transcribed as printed page 10 with its own reviewed source artwork.';
}

if (is_array($product)) {
    $references = $product['catalogueCodes'] ?? [];
    $codes = array_values(array_map(static fn (array $row): string => (string) ($row['code'] ?? ''), $references));
    if (count($codes) !== 12 || count(array_unique($codes)) !== 12 || $codes !== $expectedCodes) {
        $issues[] = 'Ferris-Smith-Cushing must have all 12 printed references in exact table order.';
    }
    foreach ($profiles as $option => $profile) {
        foreach ($profile['sizes'] as $code => $size) {
            $matches = array_values(array_filter($references, static fn (array $row): bool => (string) ($row['code'] ?? '') === $code));
            $asset = $profile['asset'];
            if (count($matches) !== 1
                || ($matches[0]['catalogueOption'] ?? '') !== $option
                || ($matches[0]['size'] ?? '') !== $size
                || ($matches[0]['mediaAssetId'] ?? '') !== $asset
                || ($matches[0]['mediaPath'] ?? '') !== "/media/catalogue-preview/punches/reviewed-20261021/{$asset}.avif"
                || ($matches[0]['mediaFallbackPath'] ?? '') !== "/media/catalogue-preview/punches/reviewed-20261021/{$asset}.webp"
                || ! str_contains((string) ($matches[0]['mediaSourceUrl'] ?? ''), 'rosa-punches-catalogue.pdf#page=11')
                || ! str_contains((string) ($matches[0]['mediaReviewNote'] ?? ''), 'visually matched to physical page 11')) {
                $issues[] = "{$code} must retain its exact illustrated profile, opening size, and source-matched profile image.";
            }
        }
    }
    if (($product['familySlug'] ?? '') !== 'punches'
        || ($product['name'] ?? '') !== $productName
        || ($product['code'] ?? '') !== '38-3902'
        || ($product['catalogueReference']['page'] ?? '') !== '10'
        || ($product['mediaAssetId'] ?? '') !== 'punches-ferris-smith-cushing'
        || ! str_contains((string) ($product['description'] ?? ''), '18.0 cm (7 in)')
        || ! str_contains((string) ($product['mediaSourceUrl'] ?? ''), 'rosa-punches-catalogue.pdf#page=11')
        || ! str_contains((string) ($product['mediaReviewNote'] ?? ''), 'visually matched to physical page 11')) {
        $issues[] = 'Product identity, printed page, stated length, and full-instrument provenance must be retained.';
    }
}

if (is_array($page)) {
    $entries = $page['entries'] ?? [];
    $pageCodes = array_values(array_map(static fn (array $row): string => (string) ($row['code'] ?? ''), $entries));
    if (count($pageCodes) !== 12 || $pageCodes !== $expectedCodes) {
        $issues[] = 'The printed page-10 inventory must contain every exact code in source table order.';
    }
    foreach ($profiles as $option => $profile) {
        foreach ($profile['sizes'] as $code => $size) {
            $matches = array_values(array_filter($entries, static fn (array $row): bool => (string) ($row['code'] ?? '') === $code));
            if (count($matches) !== 1
                || ($matches[0]['expectedName'] ?? '') !== $productName
                || ($matches[0]['expectedCanonicalId'] ?? '') !== $productId
                || ($matches[0]['expectedCatalogueOption'] ?? '') !== $option
                || ($matches[0]['expectedSize'] ?? '') !== $size
                || ($matches[0]['expectedMediaAssetId'] ?? '') !== 'punches-ferris-smith-cushing'
                || ($matches[0]['expectedConfigurationMediaAssetId'] ?? '') !== $profile['asset']
                || (int) ($matches[0]['expectedMediaSourcePhysicalPage'] ?? 0) !== 11) {
                $issues[] = "Inventory mapping for {$code} must retain its exact product, illustrated profile, size, and image provenance.";
            }
        }
    }
}

foreach (['punches-ferris-smith-cushing', ...array_column(array_values($profiles), 'asset')] as $asset) {
    foreach (['avif', 'webp'] as $extension) {
        $path = "/media/catalogue-preview/punches/{$asset}.{$extension}";
        if (! is_file($root . '/apps/web/public' . $path)) $issues[] = "The reviewed source image {$asset}.{$extension} is missing.";
    }
}

if ($issues !== []) {
    fwrite(STDERR, "FAIL: Punches printed page 10 mapping is incomplete:\n- " . implode("\n- ", $issues) . "\n");
    exit(1);
}

echo "PASS: Punches printed page 10 maps all 12 Ferris-Smith-Cushing references to exact illustrated profiles, sizes, and reviewed images.\n";
