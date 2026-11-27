<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
$canonical = json_decode((string) file_get_contents($root . '/wordpress/data/canonical-catalogue.json'), true);
$inventory = json_decode((string) file_get_contents($root . '/wordpress/data/catalogue-audit/inventory.json'), true);

if (! is_array($canonical) || ! is_array($inventory)) {
    fwrite(STDERR, "FAIL: canonical catalogue or source inventory is unreadable.\n");
    exit(1);
}

$buckSizes = ['#000', '#00', '#0', '#1', '#2', '#3', '#4'];
$buckOptions = [
    4000 => ['value' => 'Option 1', 'perSizeImage' => true],
    4010 => ['value' => 'Sharp', 'perSizeImage' => false],
    4100 => ['value' => 'Option 2', 'perSizeImage' => true],
    4110 => ['value' => 'Blunt', 'perSizeImage' => false],
];
$buckCodes = [];
foreach ($buckOptions as $base => $option) {
    foreach ($buckSizes as $index => $size) {
        $code = sprintf('41-%04d', $base + $index + 1);
        $image = $option['perSizeImage']
            ? 'knives-buck-knife-16cm-' . $code
            : 'knives-buck-knife-16cm-' . strtolower($option['value']);
        $buckCodes[$code] = [
            'size' => $size,
            'option' => $option['value'],
            'image' => $image,
            'overallLength' => '16 cm',
        ];
    }
}

$ballengerSizes = ['3 mm', '4 mm', '5 mm'];
$ballengerCodes = [];
foreach ([2300 => 'Option 1', 2310 => 'Option 2'] as $base => $option) {
    foreach ($ballengerSizes as $index => $size) {
        $code = sprintf('42-%04d', $base + $index + 1);
        $ballengerCodes[$code] = [
            'size' => $size,
            'option' => $option,
            'image' => 'knives-ballenger-20cm-' . $code,
            'overallLength' => '20 cm',
        ];
    }
}

$definitions = [
    'product-knives-buck-knife-head-options-16cm' => [
        'name' => 'Buck Knife, 16 cm',
        'media' => 'knives-buck-knife-head-options-16cm',
        'codes' => $buckCodes,
    ],
    'product-knives-ballenger-20cm' => [
        'name' => 'Ballenger, 20 cm',
        'media' => 'knives-ballenger-20cm',
        'codes' => $ballengerCodes,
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
        if ((int) ($candidate['physicalPage'] ?? 0) === 8) {
            $page = $candidate;
            break 2;
        }
    }
}

$issues = [];
if (! is_array($page) || ($page['printedPage'] ?? '') !== '7' || ($page['reviewStatus'] ?? '') !== 'transcribed') {
    $issues[] = 'Knives physical page 8 must be recorded as a visually transcribed printed page 7.';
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
        || ($product['catalogueReference']['page'] ?? '') !== '7') {
        $issues[] = "{$id} must retain the printed product heading and printed-page-7 reference.";
    }
    if (($product['mediaAssetId'] ?? '') !== $definition['media']
        || ! str_contains((string) ($product['mediaSourceUrl'] ?? ''), 'rosa-knives-catalogue.pdf#page=8')
        || ! str_contains((string) ($product['mediaReviewNote'] ?? ''), 'visually matched to physical page 8')) {
        $issues[] = "{$id} must have a physical-page-8-matched image and provenance.";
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
        foreach (['size', 'catalogueOption', 'overallLength'] as $field) {
            $expectedField = match ($field) {
                'catalogueOption' => 'option',
                default => $field,
            };
            if (isset($expected[$expectedField]) && (string) ($reference[$field] ?? '') !== $expected[$expectedField]) {
                $issues[] = "{$code} must retain its exact source {$field} {$expected[$expectedField]}.";
            }
        }
        if ((string) ($reference['mediaAssetId'] ?? '') !== $expected['image']) {
            $issues[] = "{$code} must use its exact source-matched product or configuration image.";
        }
        foreach (['mediaPath', 'mediaFallbackPath'] as $field) {
            $path = (string) ($reference[$field] ?? '');
            if ($path === '' || ! is_file($root . '/apps/web/public' . $path)) {
                $issues[] = "{$code} is missing its source-matched {$field}.";
            }
        }
        if (! str_contains((string) ($reference['mediaSourceUrl'] ?? ''), 'rosa-knives-catalogue.pdf#page=8')
            || ! str_contains((string) ($reference['mediaReviewNote'] ?? ''), 'visually matched to physical page 8')) {
            $issues[] = "{$code} must retain exact page-level image provenance.";
        }

        if (! isset($sourceCodes[$code])) {
            $issues[] = "{$code} is missing from the page-level source inventory.";
        } else {
            $row = $inventoryByCode[$code];
            if (($row['expectedCanonicalId'] ?? '') !== $id
                || ($row['expectedName'] ?? '') !== $definition['name']
                || (string) ($row['expectedSize'] ?? '') !== $expected['size']
                || (string) ($row['expectedCatalogueOption'] ?? '') !== $expected['option']
                || (string) ($row['expectedOverallLength'] ?? '') !== $expected['overallLength']) {
                $issues[] = "{$code} must map to its reviewed name, length, size, and catalogue option.";
            }
            $inventoryImage = (string) ($row['expectedConfigurationMediaAssetId'] ?? '');
            if ($inventoryImage !== $expected['image']) {
                $issues[] = "{$code} must reference its exact page-level configuration image.";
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
if ($sourceCodes !== $expectedCodes || count($expectedCodes) !== 34) {
    $issues[] = 'Knives physical page 8 must account for exactly 34 references across two source groups.';
}

if ($issues !== []) {
    fwrite(STDERR, "FAIL: Knives printed page 7 source grouping is incomplete:\n- " . implode("\n- ", $issues) . "\n");
    exit(1);
}

echo "PASS: Knives printed page 7 has two source-faithful groups and all 34 exact references.\n";
