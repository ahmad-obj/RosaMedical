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
    'product-punches-fahlbusch' => ['name' => 'Fahlbusch Micro Scissors', 'variant' => 'Horizontal cutting', 'image' => 'punches-fahlbusch', 'codes' => ['38-2401' => '16.5 cm']],
    'product-punches-nicola-spoon-shaped' => ['name' => 'Nicola Forceps', 'variant' => 'Spoon-shaped', 'image' => 'punches-nicola-spoon-shaped', 'codes' => ['38-2410' => '16.5 cm']],
    'product-punches-nicola-biopsy-straight' => ['name' => 'Nicola Forceps Scissors', 'variant' => 'Straight', 'image' => 'punches-nicola-biopsy-straight', 'codes' => ['38-2402' => '16.5 cm']],
    'product-punches-yasargil-nicola' => ['name' => 'Yasargil-Nicola Forceps', 'variant' => 'Forceps', 'image' => 'punches-yasargil-nicola', 'codes' => ['038-2420' => '16.5 cm']],
    'product-punches-citelly' => ['name' => 'Citelly Laminectomy Punches', 'variant' => '8.0 cm shaft', 'image' => 'punches-citelly', 'codes' => ['38-2501' => '1.0 mm', '38-2502' => '2.0 mm', '38-2503' => '3.0 mm']],
    'product-punches-beyer' => ['name' => 'Beyer Laminectomy Punch', 'variant' => '9.5 cm shaft, 1.5 mm opening', 'image' => 'punches-beyer', 'codes' => ['38-2510' => '1.5 mm']],
];
$page = null;
foreach (($inventory['sources'] ?? []) as $source) {
    if (($source['family'] ?? '') !== 'punches') continue;
    foreach (($source['pages'] ?? []) as $candidate) {
        if ((int) ($candidate['physicalPage'] ?? 0) === 4) {
            $page = $candidate;
            break 2;
        }
    }
}

$issues = [];
if (! is_array($page)
    || ($page['printedPage'] ?? '') !== '3'
    || ($page['disposition'] ?? '') !== 'product-page'
    || ($page['reviewStatus'] ?? '') !== 'transcribed') {
    $issues[] = 'Punches physical page 4 must be recorded as the transcribed printed page 3.';
}
$productsById = [];
foreach (($canonical['products'] ?? []) as $product) $productsById[(string) ($product['id'] ?? '')] = $product;
$inventoryByCode = [];
foreach (($page['entries'] ?? []) as $entry) $inventoryByCode[(string) ($entry['code'] ?? '')] = $entry;
$expectedCodes = [];

foreach ($definitions as $id => $definition) {
    $product = $productsById[$id] ?? null;
    if (! is_array($product)) {
        $issues[] = "Missing source-backed Punches product {$id}.";
        continue;
    }
    if (($product['familySlug'] ?? '') !== 'punches'
        || ($product['name'] ?? '') !== $definition['name']
        || ($product['variants'][0] ?? '') !== $definition['variant']
        || ($product['catalogueReference']['page'] ?? '') !== '3'
        || ($product['mediaAssetId'] ?? '') !== $definition['image']
        || ! str_contains((string) ($product['mediaSourceUrl'] ?? ''), 'rosa-punches-catalogue.pdf#page=4')
        || ! str_contains((string) ($product['mediaReviewNote'] ?? ''), 'visually matched to physical page 4')
        || ! str_contains((string) ($product['mediaReviewNote'] ?? ''), 'approved')) {
        $issues[] = "{$id} must use source-backed naming, approved artwork and physical-page-4 provenance.";
    }
    if ($id === 'product-punches-nicola-biopsy-straight'
        && (in_array('Biopsy, straight', $product['variants'] ?? [], true)
            || str_contains((string) ($product['mediaLabel'] ?? ''), 'Biopsy'))) {
        $issues[] = 'The source says “Forceps Scissors, straight”; do not publish the unprinted “Biopsy” label.';
    }
    $references = [];
    foreach (($product['catalogueCodes'] ?? []) as $reference) $references[(string) ($reference['code'] ?? '')] = $reference;
    if (array_keys($references) !== array_keys($definition['codes'])) $issues[] = "{$id} must contain exactly its printed page-3 references.";
    foreach ($definition['codes'] as $code => $size) {
        $expectedCodes[$code] = true;
        $reference = $references[$code] ?? null;
        $entry = $inventoryByCode[$code] ?? null;
        if (! is_array($reference) || ($reference['size'] ?? '') !== $size) $issues[] = "{$code} must retain printed dimension {$size}.";
        if (! is_array($entry)
            || ($entry['expectedName'] ?? '') !== $definition['name']
            || ($entry['expectedCanonicalId'] ?? '') !== $id
            || ($entry['expectedSize'] ?? '') !== $size
            || ($entry['expectedMediaAssetId'] ?? '') !== $definition['image']) {
            $issues[] = "{$code} must map to its printed product, dimension and exact product image.";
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
if ($actualCodes !== $expectedCodes || count($expectedCodes) !== 8) $issues[] = 'Printed page 3 must map exactly eight references across six source-backed Punches products.';
if ($issues !== []) {
    fwrite(STDERR, "FAIL: Punches printed page 3 mapping is incomplete:\n- " . implode("\n- ", $issues) . "\n");
    exit(1);
}
echo "PASS: Punches printed page 3 maps all eight references to six source-backed products without inferred names.\n";
