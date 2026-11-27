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
    'product-punches-yeoman-21-14' => ['name' => 'Yeoman Punch, 360° Turnable', 'asset' => 'punches-yeoman-21-14', 'codes' => ['21-1401', '21-1402', '21-1403']],
    'product-punches-yeoman-21-15' => ['name' => 'Yeoman Punch, 360° Turnable', 'asset' => 'punches-yeoman-21-15', 'codes' => ['21-1501', '21-1502', '21-1503']],
    'product-punches-turrel-21-16' => ['name' => 'Turrel Punch, 360° Turnable', 'asset' => 'punches-turrel-21-16', 'codes' => ['21-1601', '21-1602', '21-1603']],
    'product-punches-turrel-21-17' => ['name' => 'Turrel Punch, 360° Turnable', 'asset' => 'punches-turrel-21-17', 'codes' => ['21-1701', '21-1702', '21-1703']],
];
$sizes = ['28.0 cm', '35.0 cm', '40.0 cm'];
$page = null;
foreach (($inventory['sources'] ?? []) as $source) {
    if (($source['family'] ?? '') !== 'punches') continue;
    foreach (($source['pages'] ?? []) as $candidate) {
        if ((int) ($candidate['physicalPage'] ?? 0) === 3) {
            $page = $candidate;
            break 2;
        }
    }
}

$issues = [];
if (! is_array($page)
    || ($page['printedPage'] ?? '') !== '2'
    || ($page['disposition'] ?? '') !== 'product-page'
    || ($page['reviewStatus'] ?? '') !== 'transcribed') {
    $issues[] = 'Punches physical page 3 must be recorded as the transcribed printed page 2.';
}
$productsById = [];
foreach (($canonical['products'] ?? []) as $product) $productsById[(string) ($product['id'] ?? '')] = $product;
$inventoryByCode = [];
foreach (($page['entries'] ?? []) as $entry) $inventoryByCode[(string) ($entry['code'] ?? '')] = $entry;
$expectedCodes = [];

foreach ($groups as $id => $group) {
    $product = $productsById[$id] ?? null;
    if (! is_array($product)) {
        $issues[] = "Missing source-backed Punches group {$id}.";
        continue;
    }
    if (($product['familySlug'] ?? '') !== 'punches'
        || ($product['name'] ?? '') !== $group['name']
        || ($product['catalogueReference']['page'] ?? '') !== '2'
        || ($product['mediaAssetId'] ?? '') !== $group['asset']
        || ! str_contains((string) ($product['mediaSourceUrl'] ?? ''), 'rosa-punches-catalogue.pdf#page=3')
        || ! str_contains((string) ($product['mediaReviewNote'] ?? ''), 'visually matched to physical page 3')
        || ! str_contains((string) ($product['mediaReviewNote'] ?? ''), 'approved')) {
        $issues[] = "{$id} must retain its printed identity, approved image and physical-page-3 provenance.";
    }
    $references = [];
    foreach (($product['catalogueCodes'] ?? []) as $reference) $references[(string) ($reference['code'] ?? '')] = $reference;
    if (array_keys($references) !== $group['codes']) $issues[] = "{$id} must contain its exact three source references in order.";

    foreach ($group['codes'] as $index => $code) {
        $expectedCodes[$code] = true;
        $reference = $references[$code] ?? null;
        $entry = $inventoryByCode[$code] ?? null;
        if (! is_array($reference) || ($reference['size'] ?? '') !== $sizes[$index]) {
            $issues[] = "{$code} must preserve its source-listed shaft length.";
        }
        if (! is_array($entry)
            || ($entry['expectedName'] ?? '') !== $group['name']
            || ($entry['expectedCanonicalId'] ?? '') !== $id
            || ($entry['expectedSize'] ?? '') !== $sizes[$index]
            || ($entry['expectedMediaAssetId'] ?? '') !== $group['asset']) {
            $issues[] = "{$code} must map to the source-backed product, length and correct working-end image.";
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
if ($actualCodes !== $expectedCodes || count($expectedCodes) !== 12) {
    $issues[] = 'Printed page 2 must map exactly twelve references across its four turnable Punches groups.';
}
if ($issues !== []) {
    fwrite(STDERR, "FAIL: Punches printed page 2 mapping is incomplete:\n- " . implode("\n- ", $issues) . "\n");
    exit(1);
}
echo "PASS: Punches printed page 2 maps all 12 references to four source-backed turnable groups.\n";
