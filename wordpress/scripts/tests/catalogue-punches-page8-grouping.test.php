<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
$canonical = json_decode((string) file_get_contents($root . '/wordpress/data/canonical-catalogue.json'), true);
$inventory = json_decode((string) file_get_contents($root . '/wordpress/data/catalogue-audit/inventory.json'), true);
if (! is_array($canonical) || ! is_array($inventory)) {
    fwrite(STDERR, "FAIL: canonical catalogue or source inventory is unreadable.\n");
    exit(1);
}

$productId = 'product-punches-ferris-smith-kerrison';
$productName = 'Ferris-Smith-Kerrison Punch';
$imageAsset = 'punches-ferris-smith-kerrison-downwards';
$imagePath = '/media/catalogue-preview/punches/' . $imageAsset;
$expected = [];
foreach ([
    'Downwards cutting 90°' => '34',
    'Downwards cutting 40°' => '35',
] as $direction => $prefix) {
    foreach ([1, 2, 3, 4, 5, 6] as $width) {
        foreach ([
            0 => '27.9 cm (11 in)',
            1 => '30.5 cm (12 in)',
            2 => '33.0 cm (13 in)',
        ] as $lengthIndex => $shaftLength) {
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
    if (($candidate['id'] ?? '') === $productId) {
        $product = $candidate;
        break;
    }
}
$page = null;
foreach (($inventory['sources'] ?? []) as $source) {
    if (($source['family'] ?? '') !== 'punches') continue;
    foreach (($source['pages'] ?? []) as $candidate) {
        if ((int) ($candidate['physicalPage'] ?? 0) === 9) {
            $page = $candidate;
            break 2;
        }
    }
}

$issues = [];
if (! is_array($product)) {
    $issues[] = 'Printed page 8 must extend the existing Ferris-Smith-Kerrison parent, not create another product.';
}
if (! is_array($page)
    || ($page['printedPage'] ?? '') !== '8'
    || ($page['disposition'] ?? '') !== 'product-page'
    || ($page['reviewStatus'] ?? '') !== 'transcribed'
    || (int) ($page['mediaSourcePhysicalPage'] ?? 0) !== 9) {
    $issues[] = 'Physical page 9 must be reviewed as printed page 8, with its own downward-instrument source crop recorded.';
}

if (is_array($product)) {
    $references = $product['catalogueCodes'] ?? [];
    $codes = array_values(array_map(static fn (array $row): string => (string) ($row['code'] ?? ''), $references));
    if (count($codes) !== 132 || count(array_unique($codes)) !== 132) {
        $issues[] = 'The existing parent must have 132 distinct references through printed pages 5–8.';
    }
    if (array_slice($codes, 96) !== array_keys($expected)) {
        $issues[] = 'The 36 printed page-8 references must append in source order after the existing 96.';
    }
    foreach ($expected as $code => $configuration) {
        $matches = array_values(array_filter($references, static fn (array $row): bool => (string) ($row['code'] ?? '') === $code));
        if (count($matches) !== 1
            || ($matches[0]['direction'] ?? '') !== $configuration['direction']
            || ($matches[0]['size'] ?? '') !== $configuration['size']
            || ($matches[0]['shaftLength'] ?? '') !== $configuration['shaftLength']
            || ($matches[0]['mediaPath'] ?? '') !== $imagePath . '.avif'
            || ($matches[0]['mediaFallbackPath'] ?? '') !== $imagePath . '.webp') {
            $issues[] = "Reference {$code} must keep exact source axes and the reviewed downward-specific illustration.";
        }
    }
    if (($product['catalogueReference']['page'] ?? '') !== '5–8'
        || ! str_contains((string) ($product['description'] ?? ''), '27.9 cm/11 in, 30.5 cm/12 in, and 33.0 cm/13 in')
        || ! str_contains((string) ($product['description'] ?? ''), 'downward-cutting options')) {
        $issues[] = 'The shared parent summary and page range must cover the newly verified downward shaft lengths.';
    }
}

if (is_array($page)) {
    $entries = $page['entries'] ?? [];
    $pageCodes = array_values(array_map(static fn (array $row): string => (string) ($row['code'] ?? ''), $entries));
    if (count($pageCodes) !== 36 || $pageCodes !== array_keys($expected)) {
        $issues[] = 'The page-8 audit inventory must contain all 36 references in exact printed table order.';
    }
    foreach ($entries as $entry) {
        $code = (string) ($entry['code'] ?? '');
        $configuration = $expected[$code] ?? null;
        if (! is_array($configuration)
            || ($entry['expectedName'] ?? '') !== $productName
            || ($entry['expectedCanonicalId'] ?? '') !== $productId
            || ($entry['expectedDirection'] ?? '') !== $configuration['direction']
            || ($entry['expectedSize'] ?? '') !== $configuration['size']
            || ($entry['expectedShaftLength'] ?? '') !== $configuration['shaftLength']
            || ($entry['expectedMediaAssetId'] ?? '') !== $imageAsset) {
            $issues[] = "Inventory mapping for {$code} must preserve exact axes, parent identity, and downward image provenance.";
        }
    }
}

foreach (['avif', 'webp'] as $extension) {
    if (! is_file($root . '/apps/web/public' . $imagePath . '.' . $extension)) {
        $issues[] = "The source-derived downward instrument image is missing its {$extension} asset.";
    }
}

if ($issues !== []) {
    fwrite(STDERR, "FAIL: Punches printed page 8 mapping is incomplete:\n- " . implode("\n- ", $issues) . "\n");
    exit(1);
}

echo "PASS: Punches printed page 8 adds 36 exact downward references to the existing parent with a verified source-specific image.\n";
