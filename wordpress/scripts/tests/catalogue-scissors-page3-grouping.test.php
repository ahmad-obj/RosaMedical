<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
$cataloguePath = $root . '/wordpress/data/canonical-catalogue.json';
$catalogue = json_decode((string) file_get_contents($cataloguePath), true);

if (! is_array($catalogue) || ! is_array($catalogue['products'] ?? null)) {
    fwrite(STDERR, "FAIL: the canonical catalogue is unreadable.\n");
    exit(1);
}

$definitions = [
    'product-scissors-metzenbaum-regular' => [
        'name' => 'Metzenbaum Scissors, Regular', 'slug' => 'metzenbaum-scissors-regular',
        'prefix' => '04', 'variant' => 'Regular', 'media' => 'scissors-metzenbaum-regular',
        'legacy' => ['product-scissors-metzenbaum-regular-straight', 'product-scissors-metzenbaum-regular-curved'],
    ],
    'product-scissors-metzenbaum-super-cut' => [
        'name' => 'Metzenbaum Scissors, Super Cut', 'slug' => 'metzenbaum-scissors-super-cut',
        'prefix' => '05', 'variant' => 'Super Cut', 'media' => 'scissors-metzenbaum-super-cut',
        'legacy' => ['product-scissors-metzenbaum-super-cut-straight', 'product-scissors-metzenbaum-super-cut-curved'],
    ],
    'product-scissors-metzenbaum-tungsten-carbide' => [
        'name' => 'TC Metzenbaum Scissors', 'slug' => 'tc-metzenbaum-scissors',
        'prefix' => '06', 'variant' => 'Tungsten Carbide', 'media' => 'scissors-metzenbaum-tungsten-carbide',
        'legacy' => ['product-scissors-metzenbaum-tungsten-carbide-straight', 'product-scissors-metzenbaum-tungsten-carbide-curved'],
    ],
];
$sizeCodes = [
    ['11 cm', '01', '11', 'short'],
    ['14 cm', '02', '12', 'short'],
    ['16 cm', '09', '19', 'short'],
    ['18 cm', '03', '13', 'long'],
    ['20 cm', '04', '14', 'long'],
    ['23 cm', '05', '15', 'long'],
];

$products = [];
foreach ($catalogue['products'] as $product) {
    if (is_array($product) && str_starts_with((string) ($product['id'] ?? ''), 'product-scissors-metzenbaum-')) {
        $products[(string) $product['id']] = $product;
    }
}

$issues = [];
if (count($products) !== 3) {
    $issues[] = 'Printed page 3 must be represented by three finish-level Metzenbaum products, not separate straight/curved products; found ' . count($products) . '.';
}

$allCodes = [];
foreach ($definitions as $id => $definition) {
    $product = $products[$id] ?? null;
    if (! is_array($product)) {
        $issues[] = "Missing source-faithful product {$id}.";
        continue;
    }
    if (($product['name'] ?? '') !== $definition['name'] || ($product['slug'] ?? '') !== $definition['slug']) {
        $issues[] = "{$id} must use the printed heading and finish-specific public URL.";
    }
    if (($product['mediaAssetId'] ?? '') !== $definition['media'] . '-short'
        || ! str_contains((string) ($product['mediaSourceUrl'] ?? ''), 'rosa-scissors-catalogue.pdf#page=4')
        || ! str_contains((string) ($product['mediaReviewNote'] ?? ''), 'visually matched to physical page 4')) {
        $issues[] = "{$id} is missing its reviewed physical-page-4 product image/provenance.";
    }
    if (($product['variants'] ?? []) !== [$definition['variant']]
        || ($product['directions'] ?? []) !== ['Straight', 'Curved']) {
        $issues[] = "{$id} must keep finish as product identity and direction as a selectable configuration.";
    }
    $legacyIds = array_values(array_map(static fn (array $row): string => (string) ($row['id'] ?? ''), $product['legacyParents'] ?? []));
    sort($legacyIds, SORT_STRING);
    $expectedLegacyIds = $definition['legacy'];
    sort($expectedLegacyIds, SORT_STRING);
    if ($legacyIds !== $expectedLegacyIds) {
        $issues[] = "{$id} must retain both reviewed straight/curved source-parent identities for safe alias migration.";
    }

    $expectedCodes = [];
    foreach ($sizeCodes as [$size, $straightSuffix, $curvedSuffix, $imageLength]) {
        foreach ([['Straight', $straightSuffix], ['Curved', $curvedSuffix]] as [$direction, $suffix]) {
            $code = $definition['prefix'] . '-19' . $suffix;
            $expectedCodes[] = $code;
            $allCodes[] = $code;
            $matches = array_values(array_filter(
                $product['catalogueCodes'] ?? [],
                static fn (array $entry): bool => (string) ($entry['code'] ?? '') === $code
            ));
            $assetId = $definition['media'] . '-' . $imageLength;
            if (count($matches) !== 1
                || (string) ($matches[0]['size'] ?? '') !== $size
                || (string) ($matches[0]['direction'] ?? '') !== $direction
                || (string) ($matches[0]['pointStyle'] ?? '') !== 'Blunt'
                || (string) ($matches[0]['legacyParentId'] ?? '') !== $definition['legacy'][$direction === 'Straight' ? 0 : 1]
                || ($imageLength === 'long' && (string) ($matches[0]['mediaAssetId'] ?? '') !== $assetId)
                || ! is_file($root . '/apps/web/public/media/catalogue-preview/scissors/' . $assetId . '.webp')) {
                $issues[] = "{$code} must map to {$definition['name']} / {$size} / {$direction} / Blunt with the exact {$imageLength} source image.";
            }
        }
    }
    $actualCodes = array_values(array_unique(array_map(
        static fn (array $entry): string => (string) ($entry['code'] ?? ''),
        $product['catalogueCodes'] ?? []
    )));
    sort($expectedCodes, SORT_STRING);
    sort($actualCodes, SORT_STRING);
    if ($actualCodes !== $expectedCodes) {
        $issues[] = "{$id} must contain exactly its twelve printed references.";
    }
}

if (count($allCodes) !== 36 || count(array_unique($allCodes)) !== 36) {
    $issues[] = 'Printed page 3 must yield 36 unique exact configuration references.';
}

if ($issues !== []) {
    fwrite(STDERR, "FAIL: Scissors printed page 3 does not yet match its verified product groups:\n - " . implode("\n - ", $issues) . "\n");
    exit(1);
}

fwrite(STDOUT, "PASS: Scissors printed page 3 has three finish-specific products, 36 exact configurations, and size-matched source imagery.\n");
