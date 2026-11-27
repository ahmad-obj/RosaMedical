<?php

$root = dirname(__DIR__, 3);
$dataset = json_decode((string) file_get_contents($root . '/wordpress/data/canonical-catalogue.json'), true);
$inventory = json_decode((string) file_get_contents($root . '/wordpress/data/catalogue-audit/inventory.json'), true);
$products = [];
foreach (($dataset['products'] ?? []) as $product) {
    $products[(string) ($product['id'] ?? '')] = $product;
}

$definitions = [
    'product-knives-satterlee' => ['heading' => 'Satterlee', 'name' => 'Satterlee, 29 cm', 'slug' => 'satterlee', 'size' => '29 cm', 'code' => '45-6007', 'media' => 'knives-satterlee'],
    'product-knives-langebeck' => ['heading' => 'Langebeck', 'name' => 'Langebeck, 23.5 cm', 'slug' => 'langebeck', 'size' => '23.5 cm', 'code' => '45-6008', 'media' => 'knives-langebeck'],
    'product-knives-bier' => ['heading' => 'Bier', 'name' => 'Bier, 42 cm', 'slug' => 'bier', 'size' => '42 cm', 'code' => '45-6009', 'media' => 'knives-bier', 'note' => '4 mm, 6 mm, and 8 mm'],
    'product-knives-charriere' => ['heading' => 'Charriere', 'name' => 'Charriere, 27 cm', 'slug' => 'charriere', 'size' => '27 cm', 'code' => '45-6010', 'media' => 'knives-charriere'],
    'product-knives-goulian' => ['heading' => 'Goulian', 'name' => 'Goulian, 18 cm', 'slug' => 'goulian', 'size' => '18 cm', 'code' => '45-6011', 'media' => 'knives-goulian', 'note' => 'three blades'],
    'product-knives-silver' => ['heading' => 'Silver', 'name' => 'Silver, 19 cm', 'slug' => 'silver', 'size' => '19 cm', 'code' => '45-6012', 'media' => 'knives-silver'],
    'product-knives-braithwaite' => ['heading' => 'Braithwaite', 'name' => 'Braithwaite, 31.5 cm', 'slug' => 'braithwaite', 'size' => '31.5 cm', 'code' => '45-6013', 'media' => 'knives-braithwaite'],
    'product-knives-humby' => ['heading' => 'Humby', 'name' => 'Humby, 36.5 cm', 'slug' => 'humby', 'size' => '36.5 cm', 'code' => '45-6014', 'media' => 'knives-humby'],
];

$source = null;
foreach (($inventory['sources'] ?? []) as $candidate) {
    if (($candidate['family'] ?? '') === 'knives') {
        $source = $candidate;
        break;
    }
}
$page = null;
foreach (($source['pages'] ?? []) as $candidate) {
    if ((int) ($candidate['physicalPage'] ?? 0) === 12) {
        $page = $candidate;
        break;
    }
}

$issues = [];
if (! is_array($page) || ($page['printedPage'] ?? '') !== '11' || ($page['reviewStatus'] ?? '') !== 'transcribed') {
    $issues[] = 'Knives physical page 12 must be recorded as a visually transcribed printed page 11.';
}

$inventoryByCode = [];
foreach (($page['entries'] ?? []) as $row) {
    if (is_array($row) && isset($row['code'])) {
        $inventoryByCode[(string) $row['code']] = $row;
    }
}

$expectedCodes = [];
foreach ($definitions as $id => $definition) {
    $product = $products[$id] ?? null;
    if (! is_array($product)) {
        $issues[] = "Missing canonical source group {$id}.";
        continue;
    }
    if (($product['name'] ?? '') !== $definition['name']
        || ($product['slug'] ?? '') !== $definition['slug']
        || ($product['familySlug'] ?? '') !== 'knives'
        || ($product['catalogueReference']['family'] ?? '') !== 'Knives'
        || ($product['catalogueReference']['page'] ?? '') !== '11') {
        $issues[] = "{$id} must preserve the printed identity and printed-page-11 source.";
    }
    if (($product['mediaAssetId'] ?? '') !== $definition['media']
        || ! str_contains((string) ($product['mediaSourceUrl'] ?? ''), 'rosa-knives-catalogue.pdf#page=12')
        || ! str_contains((string) ($product['mediaReviewNote'] ?? ''), 'visually matched to physical page 12')) {
        $issues[] = "{$id} must use the exact physical-page-12 image with source provenance.";
    }
    foreach (['mediaPath', 'mediaFallbackPath'] as $field) {
        $path = (string) ($product[$field] ?? '');
        if ($path === '' || ! is_file($root . '/apps/web/public' . $path)) {
            $issues[] = "{$id} is missing its usable {$field}.";
        }
    }

    $size = $definition['size'];
    $references = $product['catalogueCodes'] ?? [];
    if (($product['code'] ?? '') !== $definition['code'] || count($references) !== 1) {
        $issues[] = "{$id} must remain one simple catalogue product for {$definition['code']}.";
    }
    $reference = $references[0] ?? [];
    if (($reference['code'] ?? '') !== $definition['code'] || ($reference['size'] ?? '') !== $size) {
        $issues[] = "{$definition['code']} must retain its exact source reference and size {$size}.";
    }
    if (isset($definition['note']) && ! str_contains((string) ($product['description'] ?? ''), $definition['note'])) {
        $issues[] = "{$definition['code']} must retain the source note that it comes with three blades.";
    }

    $row = $inventoryByCode[$definition['code']] ?? null;
    if (! is_array($row)
        || ($row['name'] ?? '') !== $definition['heading']
        || ($row['expectedName'] ?? '') !== $definition['name']
        || ($row['expectedCanonicalId'] ?? '') !== $id
        || ($row['expectedSize'] ?? '') !== $size
        || ($row['expectedMediaAssetId'] ?? '') !== $definition['media']) {
        $issues[] = "{$definition['code']} must map to its reviewed source name, size, identity, and image.";
    }
    $expectedCodes[$definition['code']] = true;
}

$sourceCodes = array_fill_keys(array_keys($inventoryByCode), true);
ksort($sourceCodes);
ksort($expectedCodes);
if ($sourceCodes !== $expectedCodes || count($expectedCodes) !== 8) {
    $issues[] = 'Knives physical page 12 must account for exactly eight source entries and eight references.';
}

if ($issues !== []) {
    fwrite(STDERR, "FAIL: Knives printed page 11 source grouping is incomplete:\n- " . implode("\n- ", $issues) . "\n");
    exit(1);
}

echo "PASS: Knives printed page 11 has eight source-faithful products, references, sizes, and image mappings.\n";
