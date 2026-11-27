<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
$canonical = json_decode((string) file_get_contents($root . '/wordpress/data/canonical-catalogue.json'), true);
$inventory = json_decode((string) file_get_contents($root . '/wordpress/data/catalogue-audit/inventory.json'), true);
if (! is_array($canonical) || ! is_array($inventory)) {
    fwrite(STDERR, "FAIL: canonical catalogue or source inventory is unreadable.\n");
    exit(1);
}

$expected = [
    '700/114' => ['', ['4,0', '2,5']],
    '700/115' => ['', ['4,0', '5,5']],
    '700/116' => ['', ['5,5', '5,5']],
    '700/117' => ['', ['6,5', '6,5']],
    '700/118' => ['', ['7,5', '7,5']],
    '700/119' => ['', ['6,5', '9,5']],
    '700/132' => ['', ['mm 215']],
    '700/133' => ['', ['mm 205']],
    '700/134' => ['Curved, rigid', ['mm 200']],
    '700/135' => ['Rigid', ['mm 180']],
    '700/136' => ['Rigid', ['mm 180']],
];
$published = [
    '700/120' => ['Weston', 'Weston', 'product-knives-weston-700-120', 'knives-weston-700-120', ''],
    '700/121' => ['Flexible', 'Flexible', 'product-knives-flexible-700-121', 'knives-flexible-700-121', ''],
    '700/122' => ['Thin', 'Thin', 'product-knives-thin-700-122', 'knives-thin-700-122', ''],
    '700/131' => ['Spatula 8x', 'Spatula 8x, 230 mm', 'product-knives-spatula-8x-700-131', 'knives-spatula-8x-700-131', '230 mm'],
];

$page = null;
foreach (($inventory['sources'] ?? []) as $source) {
    if (($source['family'] ?? '') !== 'knives') {
        continue;
    }
    foreach (($source['pages'] ?? []) as $candidate) {
        if ((int) ($candidate['physicalPage'] ?? 0) === 14) {
            $page = $candidate;
            break 2;
        }
    }
}

$issues = [];
if (! is_array($page)
    || ($page['printedPage'] ?? '') !== '13'
    || ($page['disposition'] ?? '') !== 'product-page'
    || ($page['reviewStatus'] ?? '') !== 'unresolved') {
    $issues[] = 'Knives physical page 14 must be recorded as printed page 13, with unresolved source groups held.';
}

$actual = [];
foreach (($page['unresolvedEntries'] ?? []) as $row) {
    if (trim((string) ($row['reason'] ?? '')) === '') {
        $issues[] = 'Every held page-13 reference needs a concrete source-identity reason.';
    }
    foreach (($row['codes'] ?? []) as $code) {
        $actual[(string) $code] = [
            (string) (($row['printedLabelsByCode'] ?? [])[$code] ?? ''),
            array_values(($row['printedMeasurementsByCode'] ?? [])[$code] ?? []),
        ];
    }
}
ksort($expected);
ksort($actual);
if ($actual !== $expected) {
    $issues[] = 'Knives printed page 13 must retain the eleven unnamed/ambiguous references and literal visible labels and measurements.';
}

$catalogueCodes = [];
foreach (($canonical['products'] ?? []) as $product) {
    foreach (($product['catalogueCodes'] ?? []) as $reference) {
        $catalogueCodes[(string) ($reference['code'] ?? '')] = true;
    }
    $catalogueCodes[(string) ($product['code'] ?? '')] = true;
}
foreach (array_keys($expected) as $code) {
    if (isset($catalogueCodes[$code])) {
        $issues[] = "Unresolved page-13 reference {$code} must not be published under an inferred product name.";
    }
}
foreach ($published as $code => [$printedName, $expectedName, $expectedId, $expectedMedia, $expectedSize]) {
    $inventoryRows = array_values(array_filter(
        $page['entries'] ?? [],
        static fn (array $row): bool => ($row['code'] ?? '') === $code
    ));
    if (count($inventoryRows) !== 1
        || ($inventoryRows[0]['name'] ?? '') !== $printedName
        || ($inventoryRows[0]['expectedName'] ?? '') !== $expectedName
        || ($inventoryRows[0]['expectedCanonicalId'] ?? '') !== $expectedId
        || ($inventoryRows[0]['expectedMediaAssetId'] ?? '') !== $expectedMedia) {
        $issues[] = "Printed page-13 reference {$code} must retain its exact reviewed source-to-canonical mapping.";
    }
    $matches = array_values(array_filter(
        $canonical['products'] ?? [],
        static fn (array $product): bool => ($product['familySlug'] ?? '') === 'knives'
            && in_array($code, array_column($product['catalogueCodes'] ?? [], 'code'), true)
    ));
    if (count($matches) !== 1) {
        $issues[] = "Visibly named page-13 reference {$code} must map to exactly one canonical product.";
        continue;
    }
    $product = $matches[0];
    $reference = array_values(array_filter($product['catalogueCodes'] ?? [], static fn (array $row): bool => ($row['code'] ?? '') === $code))[0] ?? [];
    $sizeMatches = $expectedSize === ''
        ? (($product['sizes'] ?? []) === [])
        : (($reference['size'] ?? '') === $expectedSize);
    if (($product['name'] ?? '') !== $expectedName
        || ($product['id'] ?? '') !== $expectedId
        || ($product['mediaAssetId'] ?? '') !== $expectedMedia
        || ! $sizeMatches
        || ! str_contains((string) ($product['mediaSourceUrl'] ?? ''), 'rosa-knives-catalogue.pdf#page=14')
        || ! is_file($root . '/apps/web/public' . (string) ($product['mediaPath'] ?? ''))
        || ($printedName === 'Spatula 8x' && ($reference['size'] ?? '') !== $expectedSize)) {
        $issues[] = "Printed page-13 item {$code} must retain its printed name, exact media source, and listed dimensions.";
    }
}
$pageCodes = array_keys($actual + array_fill_keys(array_keys($published), []));
sort($pageCodes);
if (count($pageCodes) !== 15) {
    $issues[] = 'Knives physical page 14 must account for all fifteen exact reference labels.';
}

if ($issues !== []) {
    fwrite(STDERR, "FAIL: Knives printed page 13 transcription is incomplete:\n- " . implode("\n- ", $issues) . "\n");
    exit(1);
}

echo "PASS: Knives printed page 13 retains all 15 references and literal visible labels/measurements without inventing product names.\n";
