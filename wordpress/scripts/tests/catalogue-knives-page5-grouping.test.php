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
    'product-knives-buck-knife' => ['name' => 'Buck Knife', 'media' => 'knives-buck-knife', 'codes' => ['41-2400' => ['size' => '16 cm']]],
    'product-knives-politzer-knife-15cm' => ['name' => 'Politzer Knife, 15 cm', 'media' => 'knives-politzer-knife-15cm', 'codes' => ['41-2500' => ['size' => '15 cm']]],
    'product-knives-sexton-knife-18cm' => [
        'name' => 'Sexton Knife, 18 cm', 'media' => 'knives-sexton-knife-18cm',
        'codes' => [
            '41-2601' => ['size' => '18 cm', 'option' => 'Option 1', 'image' => 'knives-sexton-18cm-41-2601'],
            '41-2602' => ['size' => '18 cm', 'option' => 'Option 2', 'image' => 'knives-sexton-18cm-41-2602'],
            '41-2603' => ['size' => '18 cm', 'option' => 'Option 3', 'image' => 'knives-sexton-18cm-41-2603'],
        ],
    ],
    'product-knives-sexton-angled-knife-17cm' => [
        'name' => 'Sexton Knife, Angled, 17 cm', 'media' => 'knives-sexton-angled-17cm',
        'codes' => [
            '41-2611' => ['size' => '17 cm', 'direction' => 'Angled', 'option' => 'Option 1', 'image' => 'knives-sexton-angled-17cm-41-2611'],
            '41-2612' => ['size' => '17 cm', 'direction' => 'Angled', 'option' => 'Option 2', 'image' => 'knives-sexton-angled-17cm-41-2612'],
            '41-2613' => ['size' => '17 cm', 'direction' => 'Angled', 'option' => 'Option 3', 'image' => 'knives-sexton-angled-17cm-41-2613'],
        ],
    ],
    'product-knives-gerzog-knife' => ['name' => 'Gerzog Knife, 17 cm', 'media' => 'knives-gerzog-knife', 'codes' => ['041-2700' => ['size' => '17 cm']]],
    'product-knives-politzer-knife-16cm' => ['name' => 'Politzer Knife, 16 cm', 'media' => 'knives-politzer-knife-16cm', 'codes' => ['41-2801' => ['size' => '16 cm']]],
    'product-knives-politzer-knife-16cm-horizontal' => ['name' => 'Politzer Knife, Horizontal, 16 cm', 'media' => 'knives-politzer-knife-16cm-horizontal', 'codes' => ['41-2802' => ['size' => '16 cm', 'direction' => 'Horizontal']]],
    'product-knives-lucae-knife-18cm' => [
        'name' => 'Lucae Knife, 18 cm', 'media' => 'knives-lucae-knife-18cm',
        'codes' => [
            '41-2901' => ['size' => '18 cm', 'option' => 'Option 1', 'image' => 'knives-lucae-knife-18cm-41-2901'],
            '041-2902' => ['size' => '18 cm', 'option' => 'Option 2', 'image' => 'knives-lucae-knife-18cm-041-2902'],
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
        if ((int) ($candidate['physicalPage'] ?? 0) === 6) {
            $page = $candidate;
            break 2;
        }
    }
}

$issues = [];
if (! is_array($page) || ($page['printedPage'] ?? '') !== '5' || ($page['reviewStatus'] ?? '') !== 'transcribed') {
    $issues[] = 'Knives physical page 6 must be recorded as a visually transcribed printed page 5.';
}

$sourceCodes = [];
$inventoryByCode = [];
foreach (($page['entries'] ?? []) as $row) {
    if (is_array($row) && isset($row['code'])) {
        $sourceCodes[(string) $row['code']] = true;
        $inventoryByCode[(string) $row['code']] = $row;
    }
}

$expectedSourceCodes = [];
foreach ($definitions as $id => $definition) {
    $product = $products[$id] ?? null;
    if (! is_array($product)) {
        $issues[] = "Missing canonical source group {$id}.";
        continue;
    }
    if (($product['name'] ?? '') !== $definition['name']
        || ($product['catalogueReference']['family'] ?? '') !== 'Knives'
        || ($product['catalogueReference']['page'] ?? '') !== '5') {
        $issues[] = "{$id} must use its source heading and printed-page-5 catalogue reference.";
    }
    if (($product['mediaAssetId'] ?? '') !== $definition['media']
        || ! str_contains((string) ($product['mediaSourceUrl'] ?? ''), 'rosa-knives-catalogue.pdf#page=6')
        || ! str_contains((string) ($product['mediaReviewNote'] ?? ''), 'visually matched to physical page 6')) {
        $issues[] = "{$id} must have a page-6-matched source image and provenance.";
    }
    foreach (['mediaPath', 'mediaFallbackPath'] as $mediaField) {
        $mediaPath = (string) ($product[$mediaField] ?? '');
        if ($mediaPath === '' || ! is_file($root . '/apps/web/public' . $mediaPath)) {
            $issues[] = "{$id} is missing its usable {$mediaField}.";
        }
    }

    $actualCodes = [];
    foreach (($product['catalogueCodes'] ?? []) as $reference) {
        $code = (string) ($reference['code'] ?? '');
        $actualCodes[$code] = true;
        if (! array_key_exists($code, $definition['codes'])) {
            $issues[] = "{$id} contains unreviewed reference {$code}.";
            continue;
        }
        $expected = $definition['codes'][$code];
        if ((string) ($reference['size'] ?? '') !== $expected['size']) {
            $issues[] = "{$code} must retain the exact printed length {$expected['size']}.";
        }
        if (isset($expected['direction']) && (string) ($reference['direction'] ?? '') !== $expected['direction']) {
            $issues[] = "{$code} must retain the printed {$expected['direction']} orientation.";
        }
        if (isset($expected['option']) && (string) ($reference['catalogueOption'] ?? '') !== $expected['option']) {
            $issues[] = "{$code} must retain its distinct, neutral catalogue option selector value.";
        }
        if (isset($expected['image']) && (string) ($reference['mediaAssetId'] ?? '') !== $expected['image']) {
            $issues[] = "{$code} must retain its exact matching blade-detail image.";
        }
        if (isset($expected['image'])) {
            foreach (['mediaPath', 'mediaFallbackPath'] as $mediaField) {
                $mediaPath = (string) ($reference[$mediaField] ?? '');
                if ($mediaPath === '' || ! is_file($root . '/apps/web/public' . $mediaPath)) {
                    $issues[] = "{$code} is missing its exact configuration {$mediaField}.";
                }
            }
        }
        if (! isset($sourceCodes[$code])) {
            $issues[] = "{$code} is missing from the page-level source inventory.";
        } else {
            $inventoryRow = $inventoryByCode[$code];
            if (($inventoryRow['expectedCanonicalId'] ?? '') !== $id
                || ($inventoryRow['expectedName'] ?? '') !== $definition['name']) {
                $issues[] = "{$code} must map to its reviewed canonical product identity and name.";
            }
            if (isset($expected['size']) && (string) ($inventoryRow['expectedSize'] ?? '') !== $expected['size']) {
                $issues[] = "{$code} must retain the source-inventory length {$expected['size']}.";
            }
            if (isset($expected['direction']) && (string) ($inventoryRow['expectedDirection'] ?? '') !== $expected['direction']) {
                $issues[] = "{$code} must retain the source-inventory {$expected['direction']} orientation.";
            }
            if (isset($expected['option']) && (string) ($inventoryRow['expectedCatalogueOption'] ?? '') !== $expected['option']) {
                $issues[] = "{$code} must retain its neutral source-inventory option label.";
            }
            $expectedAsset = $expected['image'] ?? $definition['media'];
            $inventoryAsset = isset($expected['image'])
                ? (string) ($inventoryRow['expectedConfigurationMediaAssetId'] ?? '')
                : (string) ($inventoryRow['expectedMediaAssetId'] ?? '');
            if ($inventoryAsset !== $expectedAsset) {
                $issues[] = "{$code} must reference its exact source-matched inventory image.";
            }
        }
        $expectedSourceCodes[$code] = true;
    }
    $expectedCodes = array_fill_keys(array_keys($definition['codes']), true);
    ksort($actualCodes);
    ksort($expectedCodes);
    if ($actualCodes !== $expectedCodes) {
        $issues[] = "{$id} must contain exactly its reviewed references.";
    }
}

ksort($sourceCodes);
ksort($expectedSourceCodes);
if ($sourceCodes !== $expectedSourceCodes || count($expectedSourceCodes) !== 13) {
    $issues[] = 'Knives physical page 6 must account for exactly the 13 printed references across the reviewed groups.';
}

foreach ($definitions as $id => $definition) {
    foreach ($definition['codes'] as $code => $expected) {
        if (! isset($expected['image'])) {
            continue;
        }
        $reference = array_values(array_filter(
            $products[$id]['catalogueCodes'] ?? [],
            static fn (array $entry): bool => (string) ($entry['code'] ?? '') === $code
        ))[0] ?? [];
        if (($reference['mediaAssetId'] ?? '') !== $expected['image']) {
            continue;
        }
        foreach (['mediaPath', 'mediaFallbackPath'] as $mediaField) {
            $mediaPath = (string) ($reference[$mediaField] ?? '');
            if ($mediaPath === '' || ! is_file($root . '/apps/web/public' . $mediaPath)) {
                $issues[] = "{$code} is missing its exact configuration {$mediaField}.";
            }
        }
    }
}

if ($issues !== []) {
    fwrite(STDERR, "FAIL: Knives printed page 5 does not yet match its verified product groups:\n - " . implode("\n - ", $issues) . "\n");
    exit(1);
}

fwrite(STDOUT, "PASS: Knives printed page 5 has eight source-faithful groups and all 13 exact references.\n");
