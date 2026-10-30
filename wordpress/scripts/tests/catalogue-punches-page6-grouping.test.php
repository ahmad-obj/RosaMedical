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
$expected = [];
foreach ([
    'Downwards cutting 90°' => ['18.0 cm (7 in)' => '38-301', '20.3 cm (8 in)' => '38-302'],
    'Downwards cutting 40°' => ['18.0 cm (7 in)' => '38-311', '20.3 cm (8 in)' => '38-312'],
] as $direction => $lengthPrefixes) {
    foreach ([1, 2, 3, 4, 5, 6] as $width) {
        foreach ($lengthPrefixes as $shaftLength => $prefix) {
            $code = $prefix . $width;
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
    $issues[] = 'Missing the existing Ferris-Smith-Kerrison Punch product; page 6 must not create a duplicate parent.';
}

$page = null;
foreach (($inventory['sources'] ?? []) as $source) {
    if (($source['family'] ?? '') !== 'punches') continue;
    foreach (($source['pages'] ?? []) as $candidate) {
        if ((int) ($candidate['physicalPage'] ?? 0) === 7) {
            $page = $candidate;
            break 2;
        }
    }
}
if (! is_array($page)
    || ($page['printedPage'] ?? '') !== '6'
    || ($page['disposition'] ?? '') !== 'product-page'
    || (int) ($page['mediaSourcePhysicalPage'] ?? 0) !== 6
    || ($page['reviewStatus'] ?? '') !== 'transcribed') {
    $issues[] = 'Punches physical page 7 must be transcribed as printed page 6 and explicitly link its reused image to physical page 6.';
}

if (is_array($product)) {
    $allCodes = array_values(array_map(
        static fn(array $reference): string => (string) ($reference['code'] ?? ''),
        $product['catalogueCodes'] ?? []
    ));
    if (count($allCodes) !== 132 || count(array_unique($allCodes)) !== 132) {
        $issues[] = 'The shared parent must expose exactly 132 distinct references across printed pages 5–8.';
    }
    $directions = $product['directions'] ?? [];
    foreach (['Downwards cutting 90°', 'Downwards cutting 40°'] as $direction) {
        if (! in_array($direction, $directions, true)) {
            $issues[] = "The canonical selector must include {$direction}.";
        }
    }
    if (($product['name'] ?? '') !== $expectedName
        || stripos((string) ($product['description'] ?? ''), 'downward') === false
        || stripos((string) ($product['shortDescription'] ?? ''), 'downward') === false
        || ! str_contains((string) ($product['shortDescription'] ?? ''), '+R')
        || ($product['mediaAssetId'] ?? '') !== $expectedAsset) {
        $issues[] = 'The existing parent must retain its identity, accurately describe both cutting directions, preserve +R, and reuse its approved product image.';
    }

    $references = array_values(array_filter(
        $product['catalogueCodes'] ?? [],
        static fn(array $reference): bool => isset($expected[(string) ($reference['code'] ?? '')])
    ));
    $mapped = [];
    foreach ($references as $reference) {
        $mapped[(string) ($reference['code'] ?? '')] = $reference;
    }
    if (array_keys($mapped) !== array_keys($expected)) {
        $issues[] = 'The existing parent must add exactly the 24 printed page-6 references in source table order.';
    }
    foreach ($expected as $code => $configuration) {
        $reference = $mapped[$code] ?? null;
        if (! is_array($reference)
            || ($reference['direction'] ?? '') !== $configuration['direction']
            || ($reference['size'] ?? '') !== $configuration['size']
            || ($reference['shaftLength'] ?? '') !== $configuration['shaftLength']) {
            $issues[] = "{$code} must retain its exact downward angle, jaw width, and shaft length.";
        }
    }
}

$entries = [];
foreach (($page['entries'] ?? []) as $entry) $entries[(string) ($entry['code'] ?? '')] = $entry;
if (array_keys($entries) !== array_keys($expected)) {
    $issues[] = 'Punches printed page 6 inventory must contain exactly the 24 printed references in table order.';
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
        $issues[] = "{$code} must map to the existing product's reviewed source illustration and exact configuration.";
    }
}

if ($issues !== []) {
    fwrite(STDERR, "FAIL: Punches printed page 6 mapping is incomplete:\n- " . implode("\n- ", $issues) . "\n");
    exit(1);
}
echo "PASS: Punches printed page 6 adds 24 exact downward-cutting references to the existing Ferris-Smith-Kerrison parent and approved image.\n";
