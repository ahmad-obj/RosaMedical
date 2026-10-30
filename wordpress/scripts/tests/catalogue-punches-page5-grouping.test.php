<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
$canonical = json_decode((string) file_get_contents($root . '/wordpress/data/canonical-catalogue.json'), true);
$inventory = json_decode((string) file_get_contents($root . '/wordpress/data/catalogue-audit/inventory.json'), true);
if (! is_array($canonical) || ! is_array($inventory)) {
    fwrite(STDERR, "FAIL: canonical catalogue or source inventory is unreadable.\n");
    exit(1);
}

$expectedName = 'Ferris-Smith-Kerrison Punch';
$expectedId = 'product-punches-ferris-smith-kerrison';
$expectedAsset = 'punches-ferris-smith-kerrison';
$angles = [90 => 'Upwards cutting 90°', 40 => 'Upwards cutting 40°'];
$shaftLengths = ['15.2 cm (6 in)', '18.0 cm (7 in)', '20.3 cm (8 in)'];
$expected = [];
foreach ([90, 40] as $angle) {
    foreach ([1, 2, 3, 4, 5, 6] as $width) {
        foreach ($shaftLengths as $shaftLength) {
            $rowPrefix = $angle === 90 ? [
                '15.2 cm (6 in)' => '38-280',
                '18.0 cm (7 in)' => '38-281',
                '20.3 cm (8 in)' => '38-282',
            ][$shaftLength] : [
                '15.2 cm (6 in)' => '38-290',
                '18.0 cm (7 in)' => '38-291',
                '20.3 cm (8 in)' => '38-292',
            ][$shaftLength];
            $code = $rowPrefix . $width;
            $expected[$code] = [
                'direction' => $angles[$angle],
                'size' => $width . ' mm',
                'shaftLength' => $shaftLength,
            ];
        }
    }
}

$product = null;
foreach (($canonical['products'] ?? []) as $candidate) {
    if (($candidate['id'] ?? '') === $expectedId) {
        $product = $candidate;
        break;
    }
}
$issues = [];
if (! is_array($product)) {
    $issues[] = 'Missing the source-backed Ferris-Smith-Kerrison Punch product.';
}

$page = null;
foreach (($inventory['sources'] ?? []) as $source) {
    if (($source['family'] ?? '') !== 'punches') continue;
    foreach (($source['pages'] ?? []) as $candidate) {
        if ((int) ($candidate['physicalPage'] ?? 0) === 6) {
            $page = $candidate;
            break 2;
        }
    }
}
if (! is_array($page)
    || ($page['printedPage'] ?? '') !== '5'
    || ($page['disposition'] ?? '') !== 'product-page'
    || ($page['reviewStatus'] ?? '') !== 'transcribed') {
    $issues[] = 'Punches physical page 6 must be recorded as the transcribed printed page 5.';
}

if (is_array($product)) {
    if (($product['familySlug'] ?? '') !== 'punches'
        || ($product['name'] ?? '') !== $expectedName
        || ($product['code'] ?? '') !== '38-2801'
        || ($product['catalogueReference']['page'] ?? '') !== '5–8'
        || ($product['mediaAssetId'] ?? '') !== $expectedAsset
        || ! str_contains((string) ($product['shortDescription'] ?? ''), '+R')
        || ! str_contains((string) ($product['mediaSourceUrl'] ?? ''), 'rosa-punches-catalogue.pdf#page=6')
        || ! str_contains((string) ($product['mediaReviewNote'] ?? ''), 'visually matched to physical page 6')
        || ! str_contains((string) ($product['description'] ?? ''), '+R')) {
        $issues[] = 'Ferris-Smith-Kerrison identity, optional ring-handle note, approved image, and page-6 provenance must match the source.';
    }
    foreach (['mediaPath', 'mediaFallbackPath'] as $field) {
        $path = (string) ($product[$field] ?? '');
        if ($path === '' || ! is_file($root . '/apps/web/public' . $path)) $issues[] = "Ferris-Smith-Kerrison is missing {$field}.";
    }

    $references = [];
    foreach (($product['catalogueCodes'] ?? []) as $reference) {
        $references[(string) ($reference['code'] ?? '')] = $reference;
    }
    if (array_slice(array_keys($references), 0, count($expected)) !== array_keys($expected)) {
        $issues[] = 'The product must retain all 36 printed page-5 references first, in source table order.';
    }
    foreach ($expected as $code => $configuration) {
        $reference = $references[$code] ?? null;
        if (! is_array($reference)
            || ($reference['direction'] ?? '') !== $configuration['direction']
            || ($reference['size'] ?? '') !== $configuration['size']
            || ($reference['shaftLength'] ?? '') !== $configuration['shaftLength']) {
            $issues[] = "{$code} must retain its exact cutting angle, jaw width, and shaft length.";
        }
    }
}

$entries = [];
foreach (($page['entries'] ?? []) as $entry) $entries[(string) ($entry['code'] ?? '')] = $entry;
if (array_keys($entries) !== array_keys($expected)) {
    $issues[] = 'Punches printed page 5 inventory must contain exactly the 36 printed references in table order.';
}
foreach ($expected as $code => $configuration) {
    $entry = $entries[$code] ?? null;
    if (! is_array($entry)
        || ($entry['expectedName'] ?? '') !== $expectedName
        || ($entry['expectedCanonicalId'] ?? '') !== $expectedId
        || ($entry['expectedDirection'] ?? '') !== $configuration['direction']
        || ($entry['expectedSize'] ?? '') !== $configuration['size']
        || ($entry['expectedShaftLength'] ?? '') !== $configuration['shaftLength']
        || ($entry['expectedMediaAssetId'] ?? '') !== $expectedAsset) {
        $issues[] = "{$code} must map to the reviewed Ferris-Smith-Kerrison configuration and source illustration.";
    }
}

if ($issues !== []) {
    fwrite(STDERR, "FAIL: Punches printed page 5 mapping is incomplete:\n- " . implode("\n- ", $issues) . "\n");
    exit(1);
}
echo "PASS: Punches printed page 5 maps all 36 references to exact angles, jaw widths, shaft lengths, and approved source imagery.\n";
