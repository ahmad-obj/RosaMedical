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
    'product-knives-schuknecht-knife-16cm' => ['name' => 'Schuknecht Knife, 16 cm', 'media' => 'knives-schuknecht-knife-16cm', 'codes' => ['41-3000' => ['size' => '16 cm']]],
    'product-knives-wullstein-knife-16cm' => ['name' => 'Wullstein Knife, 16 cm', 'media' => 'knives-wullstein-knife-16cm', 'codes' => ['41-3100' => ['size' => '16 cm']]],
    'product-knives-tabb-knife-16cm' => ['name' => 'Tabb Knife, 16 cm', 'media' => 'knives-tabb-knife-16cm', 'codes' => ['41-3200' => ['size' => '16 cm']]],
    'product-knives-plester-knife-16cm' => ['name' => 'Plester Knife, 16 cm', 'media' => 'knives-plester-knife-16cm', 'codes' => ['41-3300' => ['size' => '16 cm']]],
    'product-knives-rosen-knife-16cm' => [
        'name' => 'Rosen Knife, 16 cm', 'media' => 'knives-rosen-knife-16cm',
        'codes' => [
            '41-3401' => ['size' => '16 cm', 'tipDiameter' => '1.0 mm', 'image' => 'knives-rosen-knife-16cm-41-3401'],
            '41-3402' => ['size' => '16 cm', 'tipDiameter' => '1.4 mm', 'image' => 'knives-rosen-knife-16cm-41-3402'],
            '41-3403' => ['size' => '16 cm', 'tipDiameter' => '1.6 mm', 'image' => 'knives-rosen-knife-16cm-41-3403'],
            '41-3404' => ['size' => '16 cm', 'tipDiameter' => '2.0 mm', 'image' => 'knives-rosen-knife-16cm-41-3404'],
            '41-3405' => ['size' => '16 cm', 'tipDiameter' => '2.6 mm', 'image' => 'knives-rosen-knife-16cm-41-3405'],
            '41-3406' => ['size' => '16 cm', 'tipDiameter' => '2.8 mm', 'image' => 'knives-rosen-knife-16cm-41-3406'],
            '41-3407' => ['size' => '16 cm', 'tipDiameter' => '3.0 mm', 'image' => 'knives-rosen-knife-16cm-41-3407'],
        ],
    ],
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
        if ((int) ($candidate['physicalPage'] ?? 0) === 7) {
            $page = $candidate;
            break 2;
        }
    }
}

$issues = [];
if (! is_array($page) || ($page['printedPage'] ?? '') !== '6' || ($page['reviewStatus'] ?? '') !== 'transcribed') {
    $issues[] = 'Knives physical page 7 must be recorded as a visually transcribed printed page 6.';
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
        || ($product['catalogueReference']['page'] ?? '') !== '6') {
        $issues[] = "{$id} must use its source-faithful name and printed-page-6 reference.";
    }
    if (($product['mediaAssetId'] ?? '') !== $definition['media']
        || ! str_contains((string) ($product['mediaSourceUrl'] ?? ''), 'rosa-knives-catalogue.pdf#page=7')
        || ! str_contains((string) ($product['mediaReviewNote'] ?? ''), 'visually matched to physical page 7')) {
        $issues[] = "{$id} must have a physical-page-7-matched image and provenance.";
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
        foreach (['size', 'tipDiameter'] as $field) {
            if (isset($expected[$field]) && (string) ($reference[$field] ?? '') !== $expected[$field]) {
                $issues[] = "{$code} must retain its exact source {$field} {$expected[$field]}.";
            }
        }
        if (isset($expected['image'])) {
            if ((string) ($reference['mediaAssetId'] ?? '') !== $expected['image']) {
                $issues[] = "{$code} must use its exact source-matched tip image.";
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
                || (string) ($row['expectedSize'] ?? '') !== ($expected['size'] ?? '')) {
                $issues[] = "{$code} must map to its reviewed canonical identity, name, and length.";
            }
            if (isset($expected['tipDiameter'])
                && (string) ($row['expectedTipDiameter'] ?? '') !== $expected['tipDiameter']) {
                $issues[] = "{$code} must retain its reviewed tip diameter.";
            }
            $assetId = $expected['image'] ?? $definition['media'];
            $inventoryAsset = isset($expected['image'])
                ? (string) ($row['expectedConfigurationMediaAssetId'] ?? '')
                : (string) ($row['expectedMediaAssetId'] ?? '');
            if ($inventoryAsset !== $assetId) {
                $issues[] = "{$code} must reference its source-matched image.";
            }
        }
        $expectedCodes[$code] = true;
    }

    ksort($actualCodes);
    $groupExpectedCodes = array_fill_keys(array_keys($definition['codes']), true);
    ksort($groupExpectedCodes);
    if ($actualCodes !== $groupExpectedCodes) {
        $issues[] = "{$id} must contain exactly its reviewed source references.";
    }
}

ksort($sourceCodes);
ksort($expectedCodes);
if ($sourceCodes !== $expectedCodes || count($expectedCodes) !== 11) {
    $issues[] = 'Knives physical page 7 must account for exactly 11 references across five source groups.';
}

if ($issues !== []) {
    fwrite(STDERR, "FAIL: Knives printed page 6 source grouping is incomplete:\n- " . implode("\n- ", $issues) . "\n");
    exit(1);
}

echo "PASS: Knives printed page 6 has five source-faithful groups and all 11 exact references.\n";
