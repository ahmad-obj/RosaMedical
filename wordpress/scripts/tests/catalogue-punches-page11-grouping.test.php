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
        'id' => 'product-punches-weil-blakesley-straight',
        'name' => 'Weil-Blakesley, Straight (12 cm)',
        'code' => '38-4001',
        'direction' => 'Straight',
        'asset' => 'punches-weil-blakesley-straight',
        'references' => ['38-4001' => '3.0 mm', '38-4002' => '3.6 mm', '38-4003' => '4.2 mm', '38-4004' => '4.8 mm', '38-4005' => '5.8 mm'],
    ],
    [
        'id' => 'product-punches-weil-blakesley-curved-up',
        'name' => 'Weil-Blakesley, Curved Up (11 cm)',
        'code' => '38-4012',
        'direction' => 'Curved up',
        'asset' => 'punches-weil-blakesley-curved-up',
        'references' => ['38-4012' => '3.6 mm', '38-4013' => '4.2 mm', '38-4014' => '4.8 mm'],
    ],
    [
        'id' => 'product-punches-takahashi-straight',
        'name' => 'Takahashi, Straight (12 cm)',
        'code' => '38-4101',
        'direction' => 'Straight',
        'asset' => 'punches-takahashi-straight',
        'references' => ['38-4101' => '3.0 mm'],
    ],
    [
        'id' => 'product-punches-takahashi-curved-up',
        'name' => 'Takahashi, Curved Up (12 cm)',
        'code' => '38-4111',
        'direction' => 'Curved up',
        'asset' => 'punches-takahashi-curved-up',
        'references' => ['38-4111' => '3.0 mm'],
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
        if ((int) ($candidate['physicalPage'] ?? 0) === 12) {
            $page = $candidate;
            break 2;
        }
    }
}

$issues = [];
if (count($sourceProducts) !== 4) $issues[] = 'Printed page 11 must add exactly four source-labelled product groups.';
if (($canonical['productCount'] ?? null) !== count($canonical['products'] ?? [])) $issues[] = 'The canonical productCount must match its product records.';
if (! is_array($page)
    || ($page['printedPage'] ?? '') !== '11'
    || ($page['disposition'] ?? '') !== 'product-page'
    || ($page['reviewStatus'] ?? '') !== 'transcribed'
    || (int) ($page['mediaSourcePhysicalPage'] ?? 0) !== 12) {
    $issues[] = 'Punches physical page 12 must be transcribed as printed page 11 with reviewed source illustrations.';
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
        || ($product['directions'] ?? []) !== [$expected['direction']]
        || ($product['catalogueReference']['page'] ?? '') !== '11'
        || ($product['mediaAssetId'] ?? '') !== $expected['asset']
        || ! str_contains((string) ($product['mediaSourceUrl'] ?? ''), 'rosa-punches-catalogue.pdf#page=12')
        || ! str_contains((string) ($product['mediaReviewNote'] ?? ''), 'visually matched to physical page 12')) {
        $issues[] = "{$expected['name']} must preserve its printed name, length/direction identity, and physical-page-12 image provenance.";
    }
    foreach ($expected['references'] as $code => $size) {
        $codeMatches = array_values(array_filter($references, static fn (array $row): bool => (string) ($row['code'] ?? '') === $code));
        if (count($codeMatches) !== 1
            || ($codeMatches[0]['direction'] ?? '') !== $expected['direction']
            || ($codeMatches[0]['size'] ?? '') !== $size
            || ($codeMatches[0]['mediaAssetId'] ?? '') !== $expected['asset']
            || ($codeMatches[0]['mediaPath'] ?? '') !== "/media/catalogue-preview/punches/{$expected['asset']}.avif"
            || ($codeMatches[0]['mediaFallbackPath'] ?? '') !== "/media/catalogue-preview/punches/{$expected['asset']}.webp"
            || ! str_contains((string) ($codeMatches[0]['mediaSourceUrl'] ?? ''), 'rosa-punches-catalogue.pdf#page=12')
            || ! str_contains((string) ($codeMatches[0]['mediaReviewNote'] ?? ''), 'visually matched to physical page 12')) {
            $issues[] = "{$code} must retain its exact direction, millimetre size, and reviewed source image.";
        }
    }
    foreach (['avif', 'webp'] as $extension) {
        $path = "/media/catalogue-preview/punches/{$expected['asset']}.{$extension}";
        if (! is_file($root . '/apps/web/public' . $path)) $issues[] = "{$expected['asset']}.{$extension} is missing.";
    }
}

if (is_array($page)) {
    $entries = $page['entries'] ?? [];
    $pageCodes = array_values(array_map(static fn (array $row): string => (string) ($row['code'] ?? ''), $entries));
    if (count($pageCodes) !== 10 || $pageCodes !== $expectedCodes) {
        $issues[] = 'The printed page-11 inventory must contain all 10 exact references in source order.';
    }
    foreach ($products as $expected) {
        foreach ($expected['references'] as $code => $size) {
            $entryMatches = array_values(array_filter($entries, static fn (array $row): bool => (string) ($row['code'] ?? '') === $code));
            if (count($entryMatches) !== 1
                || ($entryMatches[0]['expectedName'] ?? '') !== $expected['name']
                || ($entryMatches[0]['expectedCanonicalId'] ?? '') !== $expected['id']
                || ($entryMatches[0]['expectedDirection'] ?? '') !== $expected['direction']
                || ($entryMatches[0]['expectedSize'] ?? '') !== $size
                || ($entryMatches[0]['expectedMediaAssetId'] ?? '') !== $expected['asset']) {
                $issues[] = "Inventory mapping for {$code} must preserve its exact product, direction, size, and image.";
            }
        }
    }
}

if ($issues !== []) {
    fwrite(STDERR, "FAIL: Punches printed page 11 mapping is incomplete:\n- " . implode("\n- ", $issues) . "\n");
    exit(1);
}

echo "PASS: Punches printed page 11 maps all 10 Weil-Blakesley and Takahashi references to exact products, sizes, and source illustrations.\n";
