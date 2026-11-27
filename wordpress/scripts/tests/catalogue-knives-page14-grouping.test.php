<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
$canonicalPath = $root . '/wordpress/data/canonical-catalogue.json';
$pluginCanonicalPath = $root . '/wordpress/wp-content/plugins/rosa-medical-core/data/canonical-catalogue.json';
$canonical = json_decode((string) file_get_contents($canonicalPath), true);
$inventory = json_decode((string) file_get_contents($root . '/wordpress/data/catalogue-audit/inventory.json'), true);
if (! is_array($canonical) || ! is_array($inventory)) {
    fwrite(STDERR, "FAIL: canonical catalogue or source inventory is unreadable.\n");
    exit(1);
}

$definitions = [
    'product-knives-fahnenstock' => [
        'name' => 'Fahnenstock', 'slug' => 'fahnenstock', 'code' => '700/601',
        'references' => ['700/601' => '125 mm', '700/602' => '175 mm'],
        'images' => ['700/601' => 'knives-fahnenstock-700-601', '700/602' => 'knives-fahnenstock-700-602'],
    ],
    'product-knives-lessmann' => [
        'name' => 'Lessmann', 'slug' => 'lessmann', 'code' => '700/605',
        'references' => ['700/605' => '125 mm', '700/606' => '175 mm'],
        'images' => ['700/605' => 'knives-lessmann-700-605', '700/606' => 'knives-lessmann-700-606'],
    ],
    'product-knives-with-bowl' => [
        'name' => 'With bowl', 'slug' => 'with-bowl', 'code' => '700/603',
        'references' => ['700/603' => '125 mm', '700/604' => '170 mm'],
        'images' => ['700/603' => 'knives-with-bowl-700-603', '700/604' => 'knives-with-bowl-700-604'],
    ],
    'product-knives-gritmann-700-614' => [
        'name' => 'Gritmann, 170 mm', 'slug' => 'gritmann-700-614', 'code' => '700/614',
        'references' => ['700/614' => '170 mm'],
        'images' => ['700/614' => 'knives-gritmann-700-614'],
    ],
];

$page = null;
foreach (($inventory['sources'] ?? []) as $source) {
    if (($source['family'] ?? '') !== 'knives') {
        continue;
    }
    foreach (($source['pages'] ?? []) as $candidate) {
        if ((int) ($candidate['physicalPage'] ?? 0) === 15) {
            $page = $candidate;
            break 2;
        }
    }
}

$issues = [];
if (! is_array($page)
    || ($page['printedPage'] ?? '') !== '14'
    || ($page['reviewStatus'] ?? '') !== 'transcribed') {
    $issues[] = 'Knives physical page 15 must be recorded as a transcribed printed page 14.';
}

$canonicalById = [];
foreach (($canonical['products'] ?? []) as $product) {
    $canonicalById[(string) ($product['id'] ?? '')] = $product;
}
$inventoryByCode = [];
foreach (($page['entries'] ?? []) as $row) {
    $inventoryByCode[(string) ($row['code'] ?? '')] = $row;
}
$expectedCodes = [];

foreach ($definitions as $id => $definition) {
    $product = $canonicalById[$id] ?? null;
    if (! is_array($product)) {
        $issues[] = "Missing canonical source group {$id}.";
        continue;
    }
    if (($product['name'] ?? '') !== $definition['name']
        || ($product['slug'] ?? '') !== $definition['slug']
        || ($product['familySlug'] ?? '') !== 'knives'
        || ($product['catalogueReference']['family'] ?? '') !== 'Knives'
        || ($product['catalogueReference']['page'] ?? '') !== '14'
        || ($product['code'] ?? '') !== $definition['code']) {
        $issues[] = "{$id} must retain its source-backed identity and printed-page-14 provenance.";
    }
    if (count($product['catalogueCodes'] ?? []) !== count($definition['references'])) {
        $issues[] = "{$id} must contain every source configuration exactly once.";
    }

    foreach ($definition['references'] as $code => $size) {
        $expectedCodes[$code] = true;
        $referenceRows = array_values(array_filter(
            $product['catalogueCodes'] ?? [],
            static fn (array $reference): bool => (string) ($reference['code'] ?? '') === $code
        ));
        if (count($referenceRows) !== 1
            || (string) ($referenceRows[0]['size'] ?? '') !== $size
            || (string) ($referenceRows[0]['mediaAssetId'] ?? '') !== $definition['images'][$code]) {
            $issues[] = "{$code} must retain its exact printed size and configuration-specific image.";
            continue;
        }
        foreach (['mediaPath', 'mediaFallbackPath'] as $field) {
            $path = (string) ($referenceRows[0][$field] ?? '');
            if ($path === '' || ! is_file($root . '/apps/web/public' . $path)) {
                $issues[] = "{$code} is missing its usable {$field} asset.";
            }
        }

        $row = $inventoryByCode[$code] ?? null;
        $expectedInventoryMedia = $row['expectedConfigurationMediaAssetId'] ?? $row['expectedMediaAssetId'] ?? '';
        if (! is_array($row)
            || ($row['expectedCanonicalId'] ?? '') !== $id
            || ($row['expectedName'] ?? '') !== $definition['name']
            || ($row['expectedSize'] ?? '') !== $size
            || $expectedInventoryMedia !== $definition['images'][$code]) {
            $issues[] = "{$code} must map from the printed label to its source-backed canonical configuration.";
        }
    }
}

$actualCodes = array_fill_keys(array_keys($inventoryByCode), true);
ksort($actualCodes);
ksort($expectedCodes);
if ($actualCodes !== $expectedCodes || count($expectedCodes) !== 7) {
    $issues[] = 'Knives physical page 15 must map exactly seven printed references to four logical source products.';
}

if ($issues !== []) {
    fwrite(STDERR, "FAIL: Knives printed page 14 catalogue mapping is incomplete:\n- " . implode("\n- ", $issues) . "\n");
    exit(1);
}

echo "PASS: Knives printed page 14 maps seven exact references to four source-backed products and size-specific image configurations.\n";
