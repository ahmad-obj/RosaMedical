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
    'product-knives-joseph-knife' => [
        'name' => 'Joseph Knife, 14.5–16 cm', 'media' => 'knives-joseph-knife',
        'codes' => [
            '42-2101' => ['size' => '14.5 cm', 'direction' => 'Straight', 'image' => 'knives-joseph-knife-42-2101'],
            '42-2102' => ['size' => '16 cm', 'direction' => 'Straight', 'image' => 'knives-joseph-knife-42-2102'],
            '42-2111' => ['size' => '14.5 cm', 'direction' => 'Curved', 'image' => 'knives-joseph-knife-42-2111'],
            '42-2112' => ['size' => '16 cm', 'direction' => 'Curved', 'image' => 'knives-joseph-knife-42-2112'],
        ],
    ],
    'product-knives-joseph-knife-15cm' => ['name' => 'Joseph Knife, 15 cm', 'media' => 'knives-joseph-knife-15cm', 'codes' => ['42-2201' => ['size' => '15 cm']]],
    'product-knives-convers-knife-16cm' => ['name' => 'Convers Knife, 16 cm', 'media' => 'knives-convers-knife-16cm', 'codes' => ['42-2211' => ['size' => '16 cm']]],
    'product-knives-cottle-knife-15cm' => [
        'name' => 'Cottle Knife, 15 cm', 'media' => 'knives-cottle-knife-15cm',
        'codes' => [
            '42-2202' => ['size' => '15 cm', 'option' => 'Option 1', 'image' => 'knives-cottle-knife-15cm-42-2202'],
            '42-2203' => ['size' => '15 cm', 'option' => 'Option 2', 'image' => 'knives-cottle-knife-15cm-42-2203'],
        ],
    ],
    'product-knives-freer-knife-15cm' => ['name' => 'Freer Knife, 15 cm', 'media' => 'knives-freer-knife-15cm', 'codes' => ['42-2204' => ['size' => '15 cm']]],
];

$products = [];
foreach (($canonical['products'] ?? []) as $product) {
    if (is_array($product) && isset($product['id'])) {
        $products[(string) $product['id']] = $product;
    }
}

$page = null;
foreach (($inventory['sources'] ?? []) as $source) {
    if (($source['family'] ?? '') !== 'knives') {
        continue;
    }
    foreach (($source['pages'] ?? []) as $candidate) {
        if ((int) ($candidate['physicalPage'] ?? 0) === 9) {
            $page = $candidate;
            break 2;
        }
    }
}

$issues = [];
if (! is_array($page) || ($page['printedPage'] ?? '') !== '8' || ($page['reviewStatus'] ?? '') !== 'transcribed') {
    $issues[] = 'Knives physical page 9 must be recorded as a visually transcribed printed page 8.';
}

$inventoryByCode = [];
foreach (($page['entries'] ?? []) as $row) {
    if (is_array($row) && isset($row['code'])) {
        $inventoryByCode[(string) $row['code']] = $row;
    }
}
$sourceCodes = array_fill_keys(array_keys($inventoryByCode), true);
$expectedCodes = [];

foreach ($definitions as $id => $definition) {
    $product = $products[$id] ?? null;
    if (! is_array($product)) {
        $issues[] = "Missing canonical source group {$id}.";
        continue;
    }
    if (($product['name'] ?? '') !== $definition['name']
        || ($product['catalogueReference']['family'] ?? '') !== 'Knives'
        || ($product['catalogueReference']['page'] ?? '') !== '8') {
        $issues[] = "{$id} must retain the printed product heading and printed-page-8 reference.";
    }
    if (($product['mediaAssetId'] ?? '') !== $definition['media']
        || ! str_contains((string) ($product['mediaSourceUrl'] ?? ''), 'rosa-knives-catalogue.pdf#page=9')
        || ! str_contains((string) ($product['mediaReviewNote'] ?? ''), 'visually matched to physical page 9')) {
        $issues[] = "{$id} must have a physical-page-9-matched image and provenance.";
    }
    foreach (['mediaPath', 'mediaFallbackPath'] as $field) {
        $path = (string) ($product[$field] ?? '');
        if ($path === '' || ! is_file($root . '/apps/web/public' . $path)) {
            $issues[] = "{$id} is missing its usable {$field}.";
        }
    }

    $actualCodes = [];
    foreach (($product['catalogueCodes'] ?? []) as $reference) {
        $code = (string) ($reference['code'] ?? '');
        $actualCodes[$code] = true;
        if (! isset($definition['codes'][$code])) {
            $issues[] = "{$id} contains unreviewed reference {$code}.";
            continue;
        }
        $expected = $definition['codes'][$code];
        foreach (['size', 'direction', 'catalogueOption'] as $field) {
            $key = $field === 'catalogueOption' ? 'option' : $field;
            if (isset($expected[$key]) && (string) ($reference[$field] ?? '') !== $expected[$key]) {
                $issues[] = "{$code} must retain its exact source {$field} {$expected[$key]}.";
            }
        }
        if (isset($expected['image'])) {
            if ((string) ($reference['mediaAssetId'] ?? '') !== $expected['image']) {
                $issues[] = "{$code} must use its exact source-matched configuration image.";
            }
            foreach (['mediaPath', 'mediaFallbackPath'] as $field) {
                $path = (string) ($reference[$field] ?? '');
                if ($path === '' || ! is_file($root . '/apps/web/public' . $path)) {
                    $issues[] = "{$code} is missing its exact configuration {$field}.";
                }
            }
        }
        if (! isset($sourceCodes[$code])) {
            $issues[] = "{$code} is missing from the page-level source inventory.";
        } else {
            $row = $inventoryByCode[$code];
            if (($row['expectedCanonicalId'] ?? '') !== $id
                || ($row['expectedName'] ?? '') !== $definition['name']
                || (string) ($row['expectedSize'] ?? '') !== $expected['size']) {
                $issues[] = "{$code} must map to its reviewed canonical identity, name, and exact length.";
            }
            if (isset($expected['direction']) && (string) ($row['expectedDirection'] ?? '') !== $expected['direction']) {
                $issues[] = "{$code} must retain its reviewed straight/curved direction.";
            }
            if (isset($expected['option']) && (string) ($row['expectedCatalogueOption'] ?? '') !== $expected['option']) {
                $issues[] = "{$code} must retain its neutral source option label.";
            }
            $asset = $expected['image'] ?? $definition['media'];
            $inventoryAsset = isset($expected['image'])
                ? (string) ($row['expectedConfigurationMediaAssetId'] ?? '')
                : (string) ($row['expectedMediaAssetId'] ?? '');
            if ($inventoryAsset !== $asset) {
                $issues[] = "{$code} must use its exact page-level source image.";
            }
        }
        $expectedCodes[$code] = true;
    }

    ksort($actualCodes);
    $groupCodes = array_fill_keys(array_keys($definition['codes']), true);
    ksort($groupCodes);
    if ($actualCodes !== $groupCodes) {
        $issues[] = "{$id} must contain exactly its reviewed source references.";
    }
}

ksort($sourceCodes);
ksort($expectedCodes);
if ($sourceCodes !== $expectedCodes || count($expectedCodes) !== 9) {
    $issues[] = 'Knives physical page 9 must account for exactly nine references across five source groups.';
}

if ($issues !== []) {
    fwrite(STDERR, "FAIL: Knives printed page 8 source grouping is incomplete:\n- " . implode("\n- ", $issues) . "\n");
    exit(1);
}

echo "PASS: Knives printed page 8 has five source-faithful groups and all nine exact references.\n";
