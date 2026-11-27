<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
$canonical = json_decode((string) file_get_contents($root . '/wordpress/data/canonical-catalogue.json'), true);
$inventory = json_decode((string) file_get_contents($root . '/wordpress/data/catalogue-audit/inventory.json'), true);
if (! is_array($canonical) || ! is_array($inventory)) {
    fwrite(STDERR, "FAIL: canonical catalogue or source inventory is unreadable.\n");
    exit(1);
}

$productId = 'product-punches-love-kerrison';
$productName = 'Love-Kerrison Punch';
$imageAsset = 'punches-love-kerrison';
$expected = [];
foreach ([
    'Upwards cutting 90°' => '36',
    'Downwards cutting 90°' => '37',
    'Upwards cutting 40°' => '38',
] as $direction => $prefix) {
    foreach ([2, 3, 4, 5, 6] as $width) {
        foreach ([0 => '15.0 cm (6 in)', 1 => '18.0 cm (7 in)', 2 => '20.0 cm (8 in)'] as $lengthIndex => $shaftLength) {
            $code = '38-' . $prefix . $lengthIndex . $width;
            $expected[$code] = ['direction' => $direction, 'size' => $width . ' mm', 'shaftLength' => $shaftLength];
        }
    }
}

$products = array_values(array_filter(
    $canonical['products'] ?? [],
    static fn (array $candidate): bool => ($candidate['id'] ?? '') === $productId
));
$product = $products[0] ?? null;
$pages = [];
foreach (($inventory['sources'] ?? []) as $source) {
    if (($source['family'] ?? '') !== 'punches') continue;
    foreach (($source['pages'] ?? []) as $candidate) {
        if ((int) ($candidate['physicalPage'] ?? 0) === 10) $pages[] = $candidate;
    }
}
$page = $pages[0] ?? null;
$issues = [];
if (count($products) !== 1) $issues[] = 'Printed page 9 must add exactly one Love-Kerrison parent.';
if (($canonical['productCount'] ?? null) !== count($canonical['products'] ?? [])) $issues[] = 'The canonical productCount must match its product records.';
if (! is_array($page)
    || ($page['printedPage'] ?? '') !== '9'
    || ($page['disposition'] ?? '') !== 'product-page'
    || ($page['reviewStatus'] ?? '') !== 'transcribed'
    || (int) ($page['mediaSourcePhysicalPage'] ?? 0) !== 10) {
    $issues[] = 'Punches physical page 10 must be transcribed as printed page 9 with its own reviewed image source.';
}

if (is_array($product)) {
    $references = $product['catalogueCodes'] ?? [];
    $codes = array_values(array_map(static fn (array $row): string => (string) ($row['code'] ?? ''), $references));
    if (count($codes) !== 45 || count(array_unique($codes)) !== 45 || $codes !== array_keys($expected)) {
        $issues[] = 'Love-Kerrison must have all 45 printed configurations in exact table order.';
    }
    foreach ($expected as $code => $configuration) {
        $matches = array_values(array_filter($references, static fn (array $row): bool => (string) ($row['code'] ?? '') === $code));
        if (count($matches) !== 1
            || ($matches[0]['direction'] ?? '') !== $configuration['direction']
            || ($matches[0]['size'] ?? '') !== $configuration['size']
            || ($matches[0]['shaftLength'] ?? '') !== $configuration['shaftLength']) {
            $issues[] = "{$code} must preserve the exact source direction, width, and shaft length.";
        }
    }
    if (($product['familySlug'] ?? '') !== 'punches'
        || ($product['name'] ?? '') !== $productName
        || ($product['code'] ?? '') !== '38-3602'
        || ($product['catalogueReference']['page'] ?? '') !== '9'
        || ($product['mediaAssetId'] ?? '') !== $imageAsset
        || ! str_contains((string) ($product['description'] ?? ''), '15.0 cm/6 in, 18.0 cm/7 in, and 20.0 cm/8 in')
        || ! str_contains((string) ($product['mediaSourceUrl'] ?? ''), 'rosa-punches-catalogue.pdf#page=10')
        || ! str_contains((string) ($product['mediaReviewNote'] ?? ''), 'visually matched to physical page 10')) {
        $issues[] = 'Love-Kerrison identity, three verified direction groups, exact sizes/lengths, and physical-page-10 image provenance must be retained.';
    }
    foreach (['mediaPath', 'mediaFallbackPath'] as $field) {
        $path = (string) ($product[$field] ?? '');
        if ($path === '' || ! is_file($root . '/apps/web/public' . $path)) $issues[] = "Love-Kerrison is missing {$field}.";
    }
}

if (is_array($page)) {
    $entries = $page['entries'] ?? [];
    $pageCodes = array_values(array_map(static fn (array $row): string => (string) ($row['code'] ?? ''), $entries));
    if (count($pageCodes) !== 45 || $pageCodes !== array_keys($expected)) {
        $issues[] = 'The printed page-9 inventory must contain every exact code in source table order.';
    }
    foreach ($entries as $entry) {
        $code = (string) ($entry['code'] ?? '');
        $configuration = $expected[$code] ?? null;
        if (! is_array($configuration)
            || ($entry['expectedName'] ?? '') !== $productName
            || ($entry['expectedCanonicalId'] ?? '') !== $productId
            || ($entry['expectedDirection'] ?? '') !== $configuration['direction']
            || ($entry['expectedSize'] ?? '') !== $configuration['size']
            || ($entry['expectedShaftLength'] ?? '') !== $configuration['shaftLength']
            || ($entry['expectedMediaAssetId'] ?? '') !== $imageAsset
            || (int) ($entry['expectedMediaSourcePhysicalPage'] ?? 0) !== 10) {
            $issues[] = "Inventory mapping for {$code} must retain exact product, axes, and illustration provenance.";
        }
    }
}

foreach (['avif', 'webp'] as $extension) {
    $path = "/media/catalogue-preview/punches/{$imageAsset}.{$extension}";
    if (! is_file($root . '/apps/web/public' . $path)) $issues[] = "The reviewed source image is missing its {$extension} asset.";
}

if ($issues !== []) {
    fwrite(STDERR, "FAIL: Punches printed page 9 mapping is incomplete:\n- " . implode("\n- ", $issues) . "\n");
    exit(1);
}

echo "PASS: Punches printed page 9 maps all 45 Love-Kerrison configurations to exact axes and the reviewed instrument image.\n";
