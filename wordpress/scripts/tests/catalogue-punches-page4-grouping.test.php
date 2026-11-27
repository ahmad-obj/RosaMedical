<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
$canonical = json_decode((string) file_get_contents($root . '/wordpress/data/canonical-catalogue.json'), true);
$inventory = json_decode((string) file_get_contents($root . '/wordpress/data/catalogue-audit/inventory.json'), true);
if (! is_array($canonical) || ! is_array($inventory)) {
    fwrite(STDERR, "FAIL: canonical catalogue or source inventory is unreadable.\n");
    exit(1);
}

$definitions = [
    'product-punches-kerrison-upward-90' => [
        'name' => 'Kerrison Punch, Upwards cutting 90°',
        'variant' => 'Upwards cutting 90°',
        'direction' => 'Upwards cutting 90°',
        'dimension' => '9.0 cm',
        'shortDescription' => '9.0 cm · Upwards cutting 90° · 3–6 mm',
        'asset' => 'punches-kerrison-upward-90',
        'codes' => ['38-2601' => '3.0 mm', '38-2602' => '4.0 mm', '38-2603' => '5.0 mm', '38-2604' => '6.0 mm'],
    ],
    'product-punches-hajek-kofler-upward-90' => [
        'name' => 'Hajek-Kofler Punch, Upwards cutting 90°',
        'variant' => 'Upwards cutting 90°',
        'direction' => 'Upwards cutting 90°',
        'dimension' => '14.0 cm',
        'shortDescription' => '14.0 cm · Upwards cutting 90° · 3.5/4.0 mm',
        'asset' => 'punches-hajek-kofler-upward-90',
        'codes' => ['38-2701' => '3.5 mm', '38-2702' => '4.0 mm'],
    ],
    'product-punches-hajek-kofler-downward-90' => [
        'name' => 'Hajek-Kofler Punch, Downwards cutting 90°',
        'variant' => 'Downwards cutting 90°',
        'direction' => 'Downwards cutting 90°',
        'dimension' => '14.0 cm',
        'shortDescription' => '14.0 cm · Downwards cutting 90° · 3.5/4.0 mm',
        'asset' => 'punches-hajek-kofler-downward-90',
        'codes' => ['38-2711' => '3.5 mm', '38-2712' => '4.0 mm'],
    ],
];

$page = null;
foreach (($inventory['sources'] ?? []) as $source) {
    if (($source['family'] ?? '') !== 'punches') continue;
    foreach (($source['pages'] ?? []) as $candidate) {
        if ((int) ($candidate['physicalPage'] ?? 0) === 5) {
            $page = $candidate;
            break 2;
        }
    }
}

$issues = [];
if (! is_array($page)
    || ($page['printedPage'] ?? '') !== '4'
    || ($page['disposition'] ?? '') !== 'product-page'
    || ($page['reviewStatus'] ?? '') !== 'transcribed') {
    $issues[] = 'Punches physical page 5 must be recorded as the transcribed printed page 4.';
}

$productsById = [];
foreach (($canonical['products'] ?? []) as $product) $productsById[(string) ($product['id'] ?? '')] = $product;
$inventoryByCode = [];
foreach (($page['entries'] ?? []) as $entry) $inventoryByCode[(string) ($entry['code'] ?? '')] = $entry;
$expectedCodes = [];

foreach ($definitions as $id => $definition) {
    $product = $productsById[$id] ?? null;
    if (! is_array($product)) {
        $issues[] = "Missing source-backed Punches product {$id}.";
        continue;
    }
    if (($product['familySlug'] ?? '') !== 'punches'
        || ($product['name'] ?? '') !== $definition['name']
        || ! in_array($definition['variant'], $product['variants'] ?? [], true)
        || ! in_array($definition['direction'], $product['directions'] ?? [], true)
        || ($product['catalogueReference']['page'] ?? '') !== '4'
        || ($product['mediaAssetId'] ?? '') !== $definition['asset']
        || ! str_contains((string) ($product['mediaSourceUrl'] ?? ''), 'rosa-punches-catalogue.pdf#page=5')
        || ! str_contains((string) ($product['mediaReviewNote'] ?? ''), 'visually matched to physical page 5')
        || ! str_contains((string) ($product['mediaReviewNote'] ?? ''), 'approved')
        || ! str_contains((string) ($product['description'] ?? ''), $definition['dimension'])
        || ($product['shortDescription'] ?? '') !== $definition['shortDescription']) {
        $issues[] = "{$id} must preserve its exact printed pattern, dimension, approved image and physical-page-5 provenance.";
    }
    $references = [];
    foreach (($product['catalogueCodes'] ?? []) as $reference) $references[(string) ($reference['code'] ?? '')] = $reference;
    if (array_keys($references) !== array_keys($definition['codes'])) $issues[] = "{$id} must contain exactly its printed page-4 references in catalogue order.";
    foreach ($definition['codes'] as $code => $size) {
        $expectedCodes[$code] = true;
        $reference = $references[$code] ?? null;
        $entry = $inventoryByCode[$code] ?? null;
        if (! is_array($reference) || ($reference['size'] ?? '') !== $size) $issues[] = "{$code} must retain its exact printed opening size {$size}.";
        if (! is_array($entry)
            || ($entry['expectedName'] ?? '') !== $definition['name']
            || ($entry['expectedCanonicalId'] ?? '') !== $id
            || ($entry['expectedVariant'] ?? '') !== $definition['variant']
            || ($entry['expectedDirection'] ?? '') !== $definition['direction']
            || ($entry['expectedDimension'] ?? '') !== $definition['dimension']
            || ($entry['expectedSize'] ?? '') !== $size
            || ($entry['expectedMediaAssetId'] ?? '') !== $definition['asset']) {
            $issues[] = "{$code} must map to the visually reviewed pattern, opening size and exact product image.";
        }
    }
    foreach (['mediaPath', 'mediaFallbackPath'] as $field) {
        $path = (string) ($product[$field] ?? '');
        if ($path === '' || ! is_file($root . '/apps/web/public' . $path)) $issues[] = "{$id} is missing {$field}.";
    }
}

$actualCodes = array_fill_keys(array_keys($inventoryByCode), true);
ksort($actualCodes);
ksort($expectedCodes);
if ($actualCodes !== $expectedCodes || count($expectedCodes) !== 8) $issues[] = 'Printed page 4 must map exactly eight references across three source-backed Punches products.';
if ($issues !== []) {
    fwrite(STDERR, "FAIL: Punches printed page 4 mapping is incomplete:\n- " . implode("\n- ", $issues) . "\n");
    exit(1);
}
echo "PASS: Punches printed page 4 maps all eight references, opening sizes, directions and approved source images.\n";
