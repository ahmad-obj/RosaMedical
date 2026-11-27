<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
$canonical = json_decode((string) file_get_contents($root . '/wordpress/data/canonical-catalogue.json'), true);
$inventory = json_decode((string) file_get_contents($root . '/wordpress/data/catalogue-audit/inventory.json'), true);
if (! is_array($canonical) || ! is_array($inventory)) {
    fwrite(STDERR, "FAIL: canonical catalogue or source inventory is unreadable.\n");
    exit(1);
}

$expectedId = 'product-punches-ferris-smith-kerrison';
$expectedName = 'Ferris-Smith-Kerrison Punch';
$expectedAsset = 'punches-ferris-smith-kerrison';
$shaftLengths = ['27.9 cm (11 in)', '30.5 cm (12 in)', '33.0 cm (13 in)'];
$expected = [];
foreach ([
    'Upwards cutting 90°' => '32',
    'Upwards cutting 40°' => '33',
] as $direction => $prefix) {
    foreach ([1, 2, 3, 4, 5, 6] as $width) {
        foreach ($shaftLengths as $lengthIndex => $shaftLength) {
            $code = '38-' . $prefix . $lengthIndex . $width;
            $expected[$code] = [
                'direction' => $direction,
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
    $issues[] = 'Printed page 7 must extend the existing Ferris-Smith-Kerrison parent, not create a duplicate.';
}

$page = null;
foreach (($inventory['sources'] ?? []) as $source) {
    if (($source['family'] ?? '') !== 'punches') {
        continue;
    }
    foreach (($source['pages'] ?? []) as $candidate) {
        if ((int) ($candidate['physicalPage'] ?? 0) === 8) {
            $page = $candidate;
            break 2;
        }
    }
}
if (! is_array($page)
    || ($page['printedPage'] ?? '') !== '7'
    || ($page['disposition'] ?? '') !== 'product-page'
    || (int) ($page['mediaSourcePhysicalPage'] ?? 0) !== 6
    || ($page['reviewStatus'] ?? '') !== 'transcribed') {
    $issues[] = 'Punches physical page 8 must be transcribed as printed page 7 and explicitly reuse the reviewed physical-page-6 image.';
}

if (is_array($product)) {
    $references = $product['catalogueCodes'] ?? [];
    $codes = array_values(array_map(static fn (array $row): string => (string) ($row['code'] ?? ''), $references));
    if (count($codes) !== 132 || count(array_unique($codes)) !== 132) {
        $issues[] = 'The shared product must expose 132 distinct references across printed pages 5–8.';
    }
    if (array_slice($codes, 60, count($expected)) !== array_keys($expected)) {
        $issues[] = 'The 36 printed page-7 codes must append in the PDF table order after the existing 60 references.';
    }
    foreach ($expected as $code => $configuration) {
        $matches = array_values(array_filter($references, static fn (array $row): bool => (string) ($row['code'] ?? '') === $code));
        if (count($matches) !== 1
            || ($matches[0]['direction'] ?? '') !== $configuration['direction']
            || ($matches[0]['size'] ?? '') !== $configuration['size']
            || ($matches[0]['shaftLength'] ?? '') !== $configuration['shaftLength']) {
            $issues[] = "Reference {$code} must retain its exact source direction, width, and shaft length.";
        }
    }

    if (($product['name'] ?? '') !== $expectedName
        || ($product['mediaAssetId'] ?? '') !== $expectedAsset
        || ! str_contains((string) ($product['description'] ?? ''), '33.0 cm/13 in')
        || ! str_contains((string) ($product['shortDescription'] ?? ''), '33.0 cm')) {
        $issues[] = 'The parent name/image must remain shared and its verified summary must include the newly listed longest shaft.';
    }
}

if (is_array($page)) {
    $entries = $page['entries'] ?? [];
    $pageCodes = array_values(array_map(static fn (array $row): string => (string) ($row['code'] ?? ''), $entries));
    if (count($pageCodes) !== 36 || $pageCodes !== array_keys($expected)) {
        $issues[] = 'The page-7 inventory must list all 36 exact printed codes in source order.';
    }
    foreach ($entries as $entry) {
        $code = (string) ($entry['code'] ?? '');
        $configuration = $expected[$code] ?? null;
        if (! is_array($configuration)
            || ($entry['expectedName'] ?? '') !== $expectedName
            || ($entry['expectedCanonicalId'] ?? '') !== $expectedId
            || ($entry['expectedVariant'] ?? '') !== $configuration['direction']
            || ($entry['expectedDirection'] ?? '') !== $configuration['direction']
            || ($entry['expectedSize'] ?? '') !== $configuration['size']
            || ($entry['expectedShaftLength'] ?? '') !== $configuration['shaftLength']
            || ($entry['expectedMediaAssetId'] ?? '') !== $expectedAsset) {
            $issues[] = "Inventory mapping for {$code} must use the same parent, exact axes, and approved image.";
        }
    }
}

if ($issues !== []) {
    fwrite(STDERR, "FAIL: " . implode("\n - ", $issues) . "\n");
    exit(1);
}

echo "PASS: Punches printed page 7 remains mapped to the existing Ferris-Smith-Kerrison parent and approved upward image.\n";
