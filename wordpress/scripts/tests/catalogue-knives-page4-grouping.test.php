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
    'product-knives-kuhnt-corneal-scarifier' => [
        'name' => 'Kuhnt Corneal Scarifier',
        'codes' => ['40-1801' => 'Fig.1', '40-1802' => 'Fig.2', '40-1803' => 'Fig.3', '40-1804' => 'Fig.4'],
        'axis' => 'figure',
        'media' => 'knives-kuhnt-corneal-scarifier',
    ],
    'product-knives-foreign-body-needle' => [
        'name' => 'Foreign Body Needle',
        'codes' => ['40-1901' => 'Straight', '40-1911' => 'Curved'],
        'axis' => 'direction',
        'media' => 'knives-foreign-body-needle',
    ],
    'product-knives-meyhoefer' => [
        'name' => 'Meyhoefer',
        'codes' => [
            '40-1700' => '0.5 mm', '40-1701' => '1.0 mm', '40-1702' => '1.5 mm',
            '40-1703' => '1.8 mm', '40-1704' => '2.0 mm', '40-1705' => '2.5 mm',
            '40-1706' => '3.0 mm', '40-1707' => '3.5 mm', '40-1708' => '4.0 mm',
            '40-1709' => '4.5 mm',
        ],
        'axis' => 'tipDiameter',
        'media' => 'knives-meyhoefer',
    ],
    'product-knives-graefe-scarifier' => [
        'name' => 'Graefe Scarifier',
        'codes' => ['40-2000' => null],
        'axis' => null,
        'media' => 'knives-graefe-scarifier',
    ],
    'product-knives-hamburg-air-keratome' => [
        'name' => 'Hamburg Air Keratome',
        'codes' => ['40-3000' => null],
        'axis' => null,
        'media' => 'knives-hamburg-air-keratome',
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
        if ((int) ($candidate['physicalPage'] ?? 0) === 5) {
            $page = $candidate;
            break 2;
        }
    }
}

$issues = [];
if (! is_array($page) || ($page['printedPage'] ?? '') !== '4' || ($page['reviewStatus'] ?? '') !== 'transcribed') {
    $issues[] = 'Knives physical page 5 must be recorded as a visually transcribed printed page 4.';
}

$sourceCodes = [];
foreach (($page['entries'] ?? []) as $row) {
    if (is_array($row) && isset($row['code'])) {
        $sourceCodes[(string) $row['code']] = true;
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
        || ($product['catalogueReference']['page'] ?? '') !== '4') {
        $issues[] = "{$id} must use its source heading and printed-page-4 catalogue reference.";
    }
    if (($product['mediaAssetId'] ?? '') !== $definition['media']
        || ! str_contains((string) ($product['mediaSourceUrl'] ?? ''), 'rosa-knives-catalogue.pdf#page=5')
        || ! str_contains((string) ($product['mediaReviewNote'] ?? ''), 'visually matched to physical page 5')) {
        $issues[] = "{$id} must have page-5-matched source imagery and provenance.";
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
        $expectedConfiguration = $definition['codes'][$code] ?? null;
        if (! array_key_exists($code, $definition['codes'])) {
            $issues[] = "{$id} contains unreviewed reference {$code}.";
            continue;
        }
        if ($definition['axis'] === 'figure' && (string) ($reference['figure'] ?? '') !== $expectedConfiguration) {
            $issues[] = "{$code} must retain the printed " . $expectedConfiguration . ' figure.';
        } elseif ($definition['axis'] === 'direction' && (string) ($reference['direction'] ?? '') !== $expectedConfiguration) {
            $issues[] = "{$code} must retain the printed {$expectedConfiguration} direction.";
        } elseif ($definition['axis'] === 'tipDiameter' && (string) ($reference['tipDiameter'] ?? '') !== $expectedConfiguration) {
            $issues[] = "{$code} must retain the printed {$expectedConfiguration} tip diameter.";
        }
        if (! isset($sourceCodes[$code])) {
            $issues[] = "{$code} is missing from the page-level source inventory.";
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
if ($sourceCodes !== $expectedSourceCodes || count($expectedSourceCodes) !== 18) {
    $issues[] = 'Knives physical page 5 must account for exactly the 18 printed references across the five groups.';
}

if ($issues !== []) {
    fwrite(STDERR, "FAIL: Knives printed page 4 does not yet match its verified product groups:\n - " . implode("\n - ", $issues) . "\n");
    exit(1);
}

fwrite(STDOUT, "PASS: Knives printed page 4 has five source-faithful groups and all 18 exact references.\n");
