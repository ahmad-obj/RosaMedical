<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
$canonical = json_decode((string) file_get_contents($root . '/wordpress/data/canonical-catalogue.json'), true);
$inventory = json_decode((string) file_get_contents($root . '/wordpress/data/catalogue-audit/inventory.json'), true);
if (! is_array($canonical) || ! is_array($inventory)) {
    fwrite(STDERR, "FAIL: canonical catalogue or source inventory is unreadable.\n");
    exit(1);
}

$products = [
    [
        'id' => 'product-punches-cushing',
        'name' => 'Cushing Punch',
        'code' => '38-4201',
        'opening' => '2x10 mm',
        'asset' => 'punches-page12-tool',
        'references' => [
            '38-4201' => ['Illustrated profile 1', '12.0 cm'], '38-4202' => ['Illustrated profile 1', '15.0 cm'], '38-4203' => ['Illustrated profile 1', '18.0 cm'],
            '38-4211' => ['Illustrated profile 2', '12.0 cm'], '38-4212' => ['Illustrated profile 2', '15.0 cm'], '38-4213' => ['Illustrated profile 2', '18.0 cm'],
            '38-4221' => ['Illustrated profile 3', '12.0 cm'], '38-4222' => ['Illustrated profile 3', '15.0 cm'], '38-4223' => ['Illustrated profile 3', '18.0 cm'],
        ],
    ],
    [
        'id' => 'product-punches-love-gruenwald',
        'name' => 'Love-Gruenwald Punch',
        'code' => '38-4301',
        'opening' => '3x10 mm',
        'asset' => 'punches-page12-tool',
        'references' => [
            '38-4301' => ['Illustrated profile 1', '12.0 cm'], '38-4302' => ['Illustrated profile 1', '15.0 cm'], '38-4303' => ['Illustrated profile 1', '18.0 cm'],
            '38-4311' => ['Illustrated profile 2', '12.0 cm'], '38-4312' => ['Illustrated profile 2', '15.0 cm'], '38-4313' => ['Illustrated profile 2', '18.0 cm'],
            '38-4321' => ['Illustrated profile 3', '12.0 cm'], '38-4322' => ['Illustrated profile 3', '15.0 cm'], '38-4323' => ['Illustrated profile 3', '18.0 cm'],
        ],
    ],
    [
        'id' => 'product-punches-spurling',
        'name' => 'Spurling Punch',
        'code' => '38-4401',
        'opening' => '4x10 mm',
        'asset' => 'punches-page12-tool',
        'references' => [
            '38-4401' => ['Illustrated profile 1', '12.0 cm'], '38-4402' => ['Illustrated profile 1', '15.0 cm'], '38-4403' => ['Illustrated profile 1', '18.0 cm'],
            '38-4411' => ['Illustrated profile 2', '12.0 cm'], '38-4412' => ['Illustrated profile 2', '15.0 cm'], '38-4413' => ['Illustrated profile 2', '18.0 cm'],
            '38-4421' => ['Illustrated profile 3', '12.0 cm'], '38-4422' => ['Illustrated profile 3', '15.0 cm'], '38-4423' => ['Illustrated profile 3', '18.0 cm'],
        ],
    ],
];
$expectedCodes = array_merge(...array_map(static fn (array $product): array => array_keys($product['references']), $products));
$sourceProducts = array_values(array_filter(
    $canonical['products'] ?? [],
    static fn (array $candidate): bool => in_array(($candidate['id'] ?? ''), array_column($products, 'id'), true)
));
$page = null;
foreach (($inventory['sources'] ?? []) as $source) {
    if (($source['family'] ?? '') !== 'punches') continue;
    foreach (($source['pages'] ?? []) as $candidate) {
        if ((int) ($candidate['physicalPage'] ?? 0) === 13) {
            $page = $candidate;
            break 2;
        }
    }
}

$issues = [];
if (count($sourceProducts) !== 3) $issues[] = 'Printed page 12 must add exactly the three named instrument groups.';
if (($canonical['productCount'] ?? null) !== count($canonical['products'] ?? [])) $issues[] = 'The canonical productCount must match its product records.';
if (! is_array($page)
    || ($page['printedPage'] ?? '') !== '12'
    || ($page['disposition'] ?? '') !== 'product-page'
    || ($page['reviewStatus'] ?? '') !== 'transcribed'
    || (int) ($page['mediaSourcePhysicalPage'] ?? 0) !== 13) {
    $issues[] = 'Punches physical page 13 must be transcribed as printed page 12 with reviewed source illustrations.';
}

foreach ($products as $expected) {
    $matches = array_values(array_filter(
        $sourceProducts,
        static fn (array $candidate): bool => ($candidate['id'] ?? '') === $expected['id']
    ));
    $product = $matches[0] ?? null;
    if (count($matches) !== 1 || ! is_array($product)) {
        $issues[] = "{$expected['name']} must map to exactly one canonical product.";
        continue;
    }
    $references = $product['catalogueCodes'] ?? [];
    $codes = array_values(array_map(static fn (array $row): string => (string) ($row['code'] ?? ''), $references));
    if ($codes !== array_keys($expected['references'])) {
        $issues[] = "{$expected['name']} must retain its exact references in source order.";
    }
    if (($product['familySlug'] ?? '') !== 'punches'
        || ($product['name'] ?? '') !== $expected['name']
        || ($product['code'] ?? '') !== $expected['code']
        || ($product['sizes'] ?? []) !== [$expected['opening']]
        || ($product['variants'] ?? []) !== ['Illustrated profile 1', 'Illustrated profile 2', 'Illustrated profile 3']
        || ($product['catalogueReference']['page'] ?? '') !== '12'
        || ($product['mediaAssetId'] ?? '') !== $expected['asset']
        || ! str_contains((string) ($product['mediaSourceUrl'] ?? ''), 'rosa-punches-catalogue.pdf#page=13')
        || ! str_contains((string) ($product['mediaReviewNote'] ?? ''), 'visually matched to physical page 13')) {
        $issues[] = "{$expected['name']} must preserve its printed name and physical-page-13 source image provenance.";
    }
    foreach ($expected['references'] as $code => [$profile, $shaftLength]) {
        $codeMatches = array_values(array_filter($references, static fn (array $row): bool => (string) ($row['code'] ?? '') === $code));
        $asset = 'punches-page12-profile-' . ((int) substr($code, 5, 1) + 1);
        if (count($codeMatches) !== 1
            || ($codeMatches[0]['catalogueOption'] ?? '') !== $profile
            || ($codeMatches[0]['size'] ?? '') !== $expected['opening']
            || ($codeMatches[0]['shaftLength'] ?? '') !== $shaftLength
            || ($codeMatches[0]['mediaAssetId'] ?? '') !== $asset
            || ($codeMatches[0]['mediaPath'] ?? '') !== "/media/catalogue-preview/punches/{$asset}.avif"
            || ($codeMatches[0]['mediaFallbackPath'] ?? '') !== "/media/catalogue-preview/punches/{$asset}.webp"
            || ! str_contains((string) ($codeMatches[0]['mediaSourceUrl'] ?? ''), 'rosa-punches-catalogue.pdf#page=13')
            || ! str_contains((string) ($codeMatches[0]['mediaReviewNote'] ?? ''), 'visually matched to physical page 13')) {
            $issues[] = "{$code} must retain the exact profile, printed opening, shaft length, and matching source image.";
        }
    }
}

if (is_array($page)) {
    $entries = $page['entries'] ?? [];
    $pageCodes = array_values(array_map(static fn (array $row): string => (string) ($row['code'] ?? ''), $entries));
    if (count($pageCodes) !== 27 || $pageCodes !== $expectedCodes) {
        $issues[] = 'The printed page-12 inventory must contain all 27 exact references in source order.';
    }
    foreach ($products as $expected) {
        foreach ($expected['references'] as $code => [$profile, $shaftLength]) {
            $entryMatches = array_values(array_filter($entries, static fn (array $row): bool => (string) ($row['code'] ?? '') === $code));
            $asset = 'punches-page12-profile-' . ((int) substr($code, 5, 1) + 1);
            if (count($entryMatches) !== 1
                || ($entryMatches[0]['expectedName'] ?? '') !== $expected['name']
                || ($entryMatches[0]['expectedCanonicalId'] ?? '') !== $expected['id']
                || ($entryMatches[0]['expectedCatalogueOption'] ?? '') !== $profile
                || ($entryMatches[0]['expectedSize'] ?? '') !== $expected['opening']
                || ($entryMatches[0]['expectedShaftLength'] ?? '') !== $shaftLength
                || ($entryMatches[0]['expectedMediaAssetId'] ?? '') !== 'punches-page12-tool'
                || ($entryMatches[0]['expectedConfigurationMediaAssetId'] ?? '') !== $asset) {
                $issues[] = "Inventory mapping for {$code} must preserve its exact product, profile, opening, length, and image.";
            }
        }
    }
}

foreach (['punches-page12-tool', 'punches-page12-profile-1', 'punches-page12-profile-2', 'punches-page12-profile-3'] as $asset) {
    foreach (['avif', 'webp'] as $extension) {
        $path = "/media/catalogue-preview/punches/{$asset}.{$extension}";
        if (! is_file($root . '/apps/web/public' . $path)) $issues[] = "{$asset}.{$extension} is missing.";
    }
}

if ($issues !== []) {
    fwrite(STDERR, "FAIL: Punches printed page 12 mapping is incomplete:\n- " . implode("\n- ", $issues) . "\n");
    exit(1);
}

echo "PASS: Punches printed page 12 maps all 27 Cushing, Love-Gruenwald, and Spurling references to exact profile, opening, shaft length, and source artwork.\n";
