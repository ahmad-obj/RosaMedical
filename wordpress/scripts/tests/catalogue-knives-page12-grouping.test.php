<?php

$root = dirname(__DIR__, 3);
$dataset = json_decode((string) file_get_contents($root . '/wordpress/data/canonical-catalogue.json'), true);
$inventory = json_decode((string) file_get_contents($root . '/wordpress/data/catalogue-audit/inventory.json'), true);
$products = [];
foreach (($dataset['products'] ?? []) as $product) {
    $products[(string) ($product['id'] ?? '')] = $product;
}

$definitions = [
    ['id' => 'product-knives-le-cron-700-101', 'slug' => 'le-cron-700-101', 'name' => 'Le Cron, 165 mm', 'heading' => 'Le Cron', 'dimension' => 'mm 165', 'size' => '165 mm', 'code' => '700/101', 'media' => 'knives-le-cron-700-101'],
    ['id' => 'product-knives-le-cron-700-102', 'slug' => 'le-cron-700-102', 'name' => 'Le Cron, 160 mm', 'heading' => 'Le Cron', 'dimension' => 'mm 160', 'size' => '160 mm', 'code' => '700/102', 'media' => 'knives-le-cron-700-102'],
    ['id' => 'product-knives-le-cron-700-103', 'slug' => 'le-cron-700-103', 'name' => 'Le Cron, 160 mm', 'heading' => 'Le Cron', 'dimension' => 'mm 160', 'size' => '160 mm', 'code' => '700/103', 'media' => 'knives-le-cron-700-103'],
    ['id' => 'product-knives-msy-700-104', 'slug' => 'msy-700-104', 'name' => 'MSY, 145 mm', 'heading' => 'MSY', 'dimension' => 'mm 145', 'size' => '145 mm', 'code' => '700/104', 'media' => 'knives-msy-700-104'],
    ['id' => 'product-knives-msy-700-105', 'slug' => 'msy-700-105', 'name' => 'MSY, 155 mm', 'heading' => 'MSY', 'dimension' => 'mm 155', 'size' => '155 mm', 'code' => '700/105', 'media' => 'knives-msy-700-105'],
    ['id' => 'product-knives-le-cron-700-106', 'slug' => 'le-cron-700-106', 'name' => 'Le Cron, 160 mm', 'heading' => 'Le Cron', 'dimension' => 'mm 160', 'size' => '160 mm', 'code' => '700/106', 'media' => 'knives-le-cron-700-106'],
    ['id' => 'product-knives-hylin-700-107', 'slug' => 'hylin-700-107', 'name' => 'Hylin, 135 mm', 'heading' => 'Hylin', 'dimension' => 'mm 135', 'size' => '135 mm', 'code' => '700/107', 'media' => 'knives-hylin-700-107'],
    ['id' => 'product-knives-hylin-700-108', 'slug' => 'hylin-700-108', 'name' => 'Hylin, 145 mm', 'heading' => 'Hylin', 'dimension' => 'mm 145', 'size' => '145 mm', 'code' => '700/108', 'media' => 'knives-hylin-700-108'],
    ['id' => 'product-knives-hylin-700-109', 'slug' => 'hylin-700-109', 'name' => 'Hylin, 135 mm', 'heading' => 'Hylin', 'dimension' => 'mm 135', 'size' => '135 mm', 'code' => '700/109', 'media' => 'knives-hylin-700-109'],
    ['id' => 'product-knives-zahle-700-110', 'slug' => 'zahle-700-110', 'name' => 'Zahle, 120 mm', 'heading' => 'Zahle', 'dimension' => 'mm 120', 'size' => '120 mm', 'code' => '700/110', 'media' => 'knives-zahle-700-110'],
    ['id' => 'product-knives-zahle-700-111', 'slug' => 'zahle-700-111', 'name' => 'Zahle, 130 mm', 'heading' => 'Zahle', 'dimension' => 'mm 130', 'size' => '130 mm', 'code' => '700/111', 'media' => 'knives-zahle-700-111'],
    ['id' => 'product-knives-zahle-700-112', 'slug' => 'zahle-700-112', 'name' => 'Zahle, 125 mm', 'heading' => 'Zahle', 'dimension' => 'mm 125', 'size' => '125 mm', 'code' => '700/112', 'media' => 'knives-zahle-700-112'],
    ['id' => 'product-knives-gritman-700-113', 'slug' => 'gritman-700-113', 'name' => 'Gritman, 180 mm', 'heading' => 'Gritman', 'dimension' => 'mm 180', 'size' => '180 mm', 'code' => '700/113', 'media' => 'knives-gritman-700-113'],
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
    if ((int) ($candidate['physicalPage'] ?? 0) === 13) {
        $page = $candidate;
        break;
    }
}

$issues = [];
if (! is_array($page) || ($page['printedPage'] ?? '') !== '12' || ($page['reviewStatus'] ?? '') !== 'transcribed') {
    $issues[] = 'Knives physical page 13 must be recorded as a visually transcribed printed page 12.';
}

$inventoryByCode = [];
foreach (($page['entries'] ?? []) as $row) {
    if (is_array($row) && isset($row['code'])) {
        $inventoryByCode[(string) $row['code']] = $row;
    }
}

$expectedCodes = [];
foreach ($definitions as $definition) {
    $product = $products[$definition['id']] ?? null;
    if (! is_array($product)) {
        $issues[] = "Missing canonical source group {$definition['id']}.";
        continue;
    }
    if (($product['name'] ?? '') !== $definition['name']
        || ($product['slug'] ?? '') !== $definition['slug']
        || ($product['familySlug'] ?? '') !== 'knives'
        || ($product['catalogueReference']['family'] ?? '') !== 'Knives'
        || ($product['catalogueReference']['page'] ?? '') !== '12') {
        $issues[] = "{$definition['id']} must preserve its printed heading, dimension, identity, and printed-page-12 source.";
    }
    if (($product['mediaAssetId'] ?? '') !== $definition['media']
        || ! str_contains((string) ($product['mediaSourceUrl'] ?? ''), 'rosa-knives-catalogue.pdf#page=13')
        || ! str_contains((string) ($product['mediaReviewNote'] ?? ''), 'matched to physical page 13')) {
        $issues[] = "{$definition['id']} must use its own source-page image crop with exact page provenance.";
    }
    foreach (['mediaPath', 'mediaFallbackPath'] as $field) {
        $path = (string) ($product[$field] ?? '');
        if ($path === '' || ! is_file($root . '/apps/web/public' . $path)) {
            $issues[] = "{$definition['id']} is missing its usable {$field}.";
        }
    }
    $references = $product['catalogueCodes'] ?? [];
    if (($product['code'] ?? '') !== $definition['code'] || count($references) !== 1) {
        $issues[] = "{$definition['id']} must remain a one-code product for {$definition['code']}.";
    }
    $reference = $references[0] ?? [];
    if (($reference['code'] ?? '') !== $definition['code'] || ($reference['size'] ?? '') !== $definition['size']) {
        $issues[] = "{$definition['code']} must retain its exact slash reference and printed dimension.";
    }
    $row = $inventoryByCode[$definition['code']] ?? null;
    if (! is_array($row)
        || ($row['name'] ?? '') !== $definition['heading']
        || ($row['size'] ?? '') !== $definition['dimension']
        || ($row['expectedName'] ?? '') !== $definition['name']
        || ($row['expectedCanonicalId'] ?? '') !== $definition['id']
        || ($row['expectedSize'] ?? '') !== $definition['size']
        || ($row['expectedMediaAssetId'] ?? '') !== $definition['media']) {
        $issues[] = "{$definition['code']} must map to its printed name, size, canonical identity, and source image.";
    }
    $expectedCodes[$definition['code']] = true;
}

$sourceCodes = array_fill_keys(array_keys($inventoryByCode), true);
ksort($sourceCodes);
ksort($expectedCodes);
if ($sourceCodes !== $expectedCodes || count($expectedCodes) !== 13) {
    $issues[] = 'Knives physical page 13 must account for exactly 13 source entries and references.';
}

if ($issues !== []) {
    fwrite(STDERR, "FAIL: Knives printed page 12 source grouping is incomplete:\n- " . implode("\n- ", $issues) . "\n");
    exit(1);
}

echo "PASS: Knives printed page 12 has 13 source-faithful products, slash references, dimensions, and image mappings.\n";
