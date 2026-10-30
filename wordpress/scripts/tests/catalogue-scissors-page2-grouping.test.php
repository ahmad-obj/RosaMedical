<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
$cataloguePath = $root . '/wordpress/data/canonical-catalogue.json';
$catalogue = json_decode((string) file_get_contents($cataloguePath), true);

if (! is_array($catalogue) || ! is_array($catalogue['products'] ?? null)) {
    fwrite(STDERR, "FAIL: the canonical catalogue is unreadable.\n");
    exit(1);
}

$expected = [
    'product-scissors-operating-regular-straight-sharp-sharp' => [
        'name' => 'OP Scissors, Regular', 'prefix' => '04', 'variant' => 'Regular',
        'media' => 'scissors-op-regular',
    ],
    'product-scissors-operating-super-cut-straight-sharp-sharp' => [
        'name' => 'OP Scissors, Super Cut', 'prefix' => '05', 'variant' => 'Super Cut',
        'media' => 'scissors-op-super-cut',
    ],
    'product-scissors-operating-tungsten-carbide-straight-sharp-sharp' => [
        'name' => 'TC OP Scissors', 'prefix' => '06', 'variant' => 'Tungsten Carbide',
        'media' => 'scissors-op-tungsten-carbide',
    ],
    'product-scissors-mayo-regular-straight' => [
        'name' => 'Mayo Scissors, Regular', 'prefix' => '04', 'variant' => 'Regular',
        'media' => 'scissors-mayo-regular',
    ],
    'product-scissors-mayo-super-cut-straight' => [
        'name' => 'Mayo Scissors, Super Cut', 'prefix' => '05', 'variant' => 'Super Cut',
        'media' => 'scissors-mayo-super-cut',
    ],
    'product-scissors-mayo-tungsten-carbide-straight' => [
        'name' => 'TC Mayo Scissors', 'prefix' => '06', 'variant' => 'Tungsten Carbide',
        'media' => 'scissors-mayo-tungsten-carbide',
    ],
];

$opMatrix = [
    ['0121', '12 cm', 'Straight', 'Sh/Sh'], ['0131', '12 cm', 'Curved', 'Sh/Sh'],
    ['0221', '12 cm', 'Straight', 'Sh/Bl'], ['0231', '12 cm', 'Curved', 'Sh/Bl'],
    ['0321', '12 cm', 'Straight', 'Bl/Bl'], ['0331', '12 cm', 'Curved', 'Bl/Bl'],
    ['0101', '14 cm', 'Straight', 'Sh/Sh'], ['0111', '14 cm', 'Curved', 'Sh/Sh'],
    ['0201', '14 cm', 'Straight', 'Sh/Bl'], ['0211', '14 cm', 'Curved', 'Sh/Bl'],
    ['0301', '14 cm', 'Straight', 'Bl/Bl'], ['0311', '14 cm', 'Curved', 'Bl/Bl'],
    ['0102', '17 cm', 'Straight', 'Sh/Sh'], ['0112', '17 cm', 'Curved', 'Sh/Sh'],
    ['0202', '17 cm', 'Straight', 'Sh/Bl'], ['0212', '17 cm', 'Curved', 'Sh/Bl'],
    ['0302', '17 cm', 'Straight', 'Bl/Bl'], ['0312', '17 cm', 'Curved', 'Bl/Bl'],
];
$mayoMatrix = [
    ['0401', '14.5 cm', 'Straight'], ['0411', '14.5 cm', 'Curved'],
    ['0402', '17 cm', 'Straight'], ['0412', '17 cm', 'Curved'],
    ['0403', '20 cm', 'Straight'], ['0413', '20 cm', 'Curved'],
    ['0404', '23 cm', 'Straight'], ['0414', '23 cm', 'Curved'],
];

$byId = [];
foreach ($catalogue['products'] as $product) {
    if (is_array($product) && str_starts_with((string) ($product['id'] ?? ''), 'product-scissors-operating-')) {
        $byId[(string) $product['id']] = $product;
    } elseif (is_array($product) && str_starts_with((string) ($product['id'] ?? ''), 'product-scissors-mayo-')) {
        $byId[(string) $product['id']] = $product;
    }
}

$issues = [];
if (count($byId) !== count($expected)) {
    $issues[] = 'Printed page 2 must be represented by six logical products (three OP finishes and three Mayo finishes); found ' . count($byId) . '.';
}

$allCodes = [];
foreach ($expected as $id => $definition) {
    $product = $byId[$id] ?? null;
    if (! is_array($product)) {
        $issues[] = "Missing logical product {$id}.";
        continue;
    }
    if (($product['name'] ?? '') !== $definition['name']) {
        $issues[] = "{$id} must use the printed product heading '{$definition['name']}'.";
    }
    if (($product['mediaAssetId'] ?? '') !== $definition['media']) {
        $issues[] = "{$id} must use its physical-page-3 source image {$definition['media']}.";
    }
    if (! str_contains((string) ($product['mediaSourceUrl'] ?? ''), 'rosa-scissors-catalogue.pdf#page=3')
        || ! str_contains((string) ($product['mediaReviewNote'] ?? ''), 'visually matched to physical page 3')) {
        $issues[] = "{$id} is missing physical-page-3 image provenance.";
    }
    if (($product['variants'] ?? []) !== [$definition['variant']]) {
        $issues[] = "{$id} must keep finish separate from the source's selectable shape attributes.";
    }

    $matrix = str_starts_with($id, 'product-scissors-operating-') ? $opMatrix : $mayoMatrix;
    $expectedCodes = [];
    foreach ($matrix as $row) {
        $code = $definition['prefix'] . '-' . $row[0];
        $expectedCodes[] = $code;
        $allCodes[] = $code;
        $matches = array_values(array_filter(
            $product['catalogueCodes'] ?? [],
            static fn (array $entry): bool => (string) ($entry['code'] ?? '') === $code
        ));
        $rowMatches = count($matches) === 1
            && (string) ($matches[0]['size'] ?? '') === $row[1]
            && (string) ($matches[0]['direction'] ?? '') === $row[2]
            && (str_starts_with($id, 'product-scissors-mayo-')
                || (string) ($matches[0]['bladeConfiguration'] ?? '') === $row[3]);
        if (! $rowMatches) {
            $shape = str_starts_with($id, 'product-scissors-mayo-') ? '' : ' · ' . $row[3];
            $issues[] = "{$code} must map to {$definition['name']} / {$row[1]} / {$row[2]}{$shape}.";
        }
    }
    $actualCodes = array_values(array_unique(array_map(
        static fn (array $entry): string => (string) ($entry['code'] ?? ''),
        $product['catalogueCodes'] ?? []
    )));
    sort($expectedCodes, SORT_STRING);
    sort($actualCodes, SORT_STRING);
    if ($actualCodes !== $expectedCodes) {
        $issues[] = "{$id} must contain exactly its " . count($expectedCodes) . ' printed references.';
    }
}

if (count($allCodes) !== 78 || count(array_unique($allCodes)) !== 78) {
    $issues[] = 'The printed page 2 source matrix must yield 78 unique exact references.';
}

if ($issues !== []) {
    fwrite(STDERR, "FAIL: Scissors printed page 2 does not yet match its verified product groups:\n - " . implode("\n - ", $issues) . "\n");
    exit(1);
}

fwrite(STDOUT, "PASS: Scissors printed page 2 has six source-faithful product groups, 78 exact configurations, and page-matched imagery.\n");
