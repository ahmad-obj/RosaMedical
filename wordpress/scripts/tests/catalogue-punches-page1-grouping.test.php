<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
$canonical = json_decode((string) file_get_contents($root . '/wordpress/data/canonical-catalogue.json'), true);
$inventory = json_decode((string) file_get_contents($root . '/wordpress/data/catalogue-audit/inventory.json'), true);
if (! is_array($canonical) || ! is_array($inventory)) {
    fwrite(STDERR, "FAIL: canonical catalogue or source inventory is unreadable.\n");
    exit(1);
}

$groups = [
    'product_yeoman' => ['asset' => 'punches-yeoman-21-10', 'codes' => ['21-1001', '21-1002', '21-1003']],
    'product_yeoman_perforated' => ['asset' => 'punches-yeoman-21-11', 'codes' => ['21-1101', '21-1102', '21-1103']],
    'product_yeoman_rectangular' => ['asset' => 'punches-yeoman-21-12', 'codes' => ['21-1201', '21-1202', '21-1203']],
    'product-punches-yeoman-21-13' => ['asset' => 'punches-yeoman-21-13', 'codes' => ['21-1301', '21-1302', '21-1303']],
];
$expectedSizes = ['28.0 cm', '35.0 cm', '42.0 cm'];
$page = null;
foreach (($inventory['sources'] ?? []) as $source) {
    if (($source['family'] ?? '') !== 'punches') {
        continue;
    }
    foreach (($source['pages'] ?? []) as $candidate) {
        if ((int) ($candidate['physicalPage'] ?? 0) === 2) {
            $page = $candidate;
            break 2;
        }
    }
}

$issues = [];
if (! is_array($page)
    || ($page['printedPage'] ?? '') !== '1'
    || ($page['disposition'] ?? '') !== 'product-page'
    || ($page['reviewStatus'] ?? '') !== 'transcribed') {
    $issues[] = 'Punches physical page 2 must be recorded as the transcribed printed page 1.';
}

$productsById = [];
foreach (($canonical['products'] ?? []) as $product) {
    $productsById[(string) ($product['id'] ?? '')] = $product;
}
$inventoryByCode = [];
foreach (($page['entries'] ?? []) as $entry) {
    $inventoryByCode[(string) ($entry['code'] ?? '')] = $entry;
}
$expectedCodeMap = [];

foreach ($groups as $id => $group) {
    $product = $productsById[$id] ?? null;
    if (! is_array($product)) {
        $issues[] = "Missing source-backed Yeoman product {$id}.";
        continue;
    }
    if (($product['familySlug'] ?? '') !== 'punches'
        || ($product['catalogueReference']['family'] ?? '') !== 'Punches'
        || ($product['catalogueReference']['page'] ?? '') !== '1'
        || ($product['mediaAssetId'] ?? '') !== $group['asset']
        || ! str_contains((string) ($product['mediaSourceUrl'] ?? ''), 'rosa-punches-catalogue.pdf#page=2')
        || ! str_contains((string) ($product['mediaReviewNote'] ?? ''), 'visually matched to physical page 2')
        || ! str_contains((string) ($product['mediaReviewNote'] ?? ''), 'approved')) {
        $issues[] = "{$id} must retain approved source provenance and its exact page-specific working-end image.";
    }

    $canonicalRows = [];
    foreach (($product['catalogueCodes'] ?? []) as $reference) {
        $canonicalRows[(string) ($reference['code'] ?? '')] = $reference;
    }
    if (array_keys($canonicalRows) !== $group['codes']) {
        $issues[] = "{$id} must contain its exact three page-1 references in catalogue order.";
    }

    foreach ($group['codes'] as $position => $code) {
        $expectedCodeMap[$code] = true;
        $reference = $canonicalRows[$code] ?? null;
        $entry = $inventoryByCode[$code] ?? null;
        if (! is_array($reference)
            || ($reference['size'] ?? '') !== $expectedSizes[$position]) {
            $issues[] = "{$code} must retain its exact printed size under the correct source group.";
        }
        if (! is_array($entry)
            || ($entry['expectedName'] ?? '') !== 'Yeoman Punch'
            || ($entry['expectedCanonicalId'] ?? '') !== $id
            || ($entry['expectedSize'] ?? '') !== $expectedSizes[$position]
            || ($entry['expectedMediaAssetId'] ?? '') !== $group['asset']) {
            $issues[] = "{$code} must map from the visually reviewed source entry to its canonical configuration.";
        }
    }

    foreach (['mediaPath', 'mediaFallbackPath'] as $field) {
        $assetPath = (string) ($product[$field] ?? '');
        if ($assetPath === '' || ! is_file($root . '/apps/web/public' . $assetPath)) {
            $issues[] = "{$id} is missing its usable {$field} image.";
        }
    }
}

$actualCodes = array_fill_keys(array_keys($inventoryByCode), true);
ksort($actualCodes);
ksort($expectedCodeMap);
if ($actualCodes !== $expectedCodeMap || count($expectedCodeMap) !== 12) {
    $issues[] = 'Printed page 1 must map exactly the twelve size references across its four Yeoman working-end groups.';
}

if ($issues !== []) {
    fwrite(STDERR, "FAIL: Punches printed page 1 mapping is incomplete:\n- " . implode("\n- ", $issues) . "\n");
    exit(1);
}

echo "PASS: Punches printed page 1 maps all 12 references to four source-backed Yeoman working-end groups.\n";
