<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
$canonical = json_decode((string) file_get_contents($root . '/wordpress/data/canonical-catalogue.json'), true);
$inventory = json_decode((string) file_get_contents($root . '/wordpress/data/catalogue-audit/inventory.json'), true);
if (! is_array($canonical) || ! is_array($inventory)) {
    fwrite(STDERR, "FAIL: canonical catalogue or source inventory is unreadable.\n");
    exit(1);
}

$casparId = 'product-punches-caspar-serrated-fenestrated';
$casparName = 'CASPAR Serrated and Fenestrated Jaws';
$casparGroups = [
    ['size' => '2x12 mm', 'asset' => 'punches-caspar-profile-3-size-2x12', 'references' => ['38-4521' => '14.0 cm', '38-4522' => '16.0 cm', '038-4523' => '18.5 cm']],
    ['size' => '3x12 mm', 'asset' => 'punches-caspar-profile-3-size-3x12', 'references' => ['38-4621' => '14.0 cm', '38-4622' => '16.0 cm', '038-4623' => '18.5 cm']],
    ['size' => '4x14 mm', 'asset' => 'punches-caspar-profile-3-size-4x14', 'references' => ['38-4721' => '14.0 cm', '38-4722' => '16.0 cm', '038-4723' => '18.5 cm']],
    ['size' => '5x14 mm', 'asset' => 'punches-caspar-profile-3-size-5x14', 'references' => ['38-4821' => '14.0 cm', '38-4822' => '16.0 cm', '038-4823' => '18.5 cm']],
    ['size' => '6x16 mm', 'asset' => 'punches-caspar-profile-3-size-6x16', 'references' => ['38-4921' => '14.0 cm', '38-4922' => '16.0 cm', '038-4923' => '18.5 cm']],
];
$lowerProducts = [
    ['id' => 'product-punches-oldberg-sharp-pituitary-rongeur', 'name' => 'Oldberg Sharp Pituitary Rongeur', 'code' => '38-5000', 'diameter' => '7.0 mm', 'length' => '18.0 cm', 'asset' => 'punches-oldberg-sharp-pituitary-rongeur'],
    ['id' => 'product-punches-landolt-sharp-pituitary-rongeur', 'name' => 'Landolt Sharp Pituitary Rongeur', 'code' => '38-5101', 'diameter' => '2.2 mm', 'length' => '19.0 cm', 'asset' => 'punches-landolt-sharp-pituitary-rongeur-diameter-2-2'],
    ['id' => 'product-punches-yasargil-sharp-pituitary-rongeur', 'name' => 'Yasargil Sharp Pituitary Rongeur', 'code' => '38-5100', 'diameter' => '3.5 mm', 'length' => '19.0 cm', 'asset' => 'punches-yasargil-sharp-pituitary-rongeur-diameter-3-5'],
    ['id' => 'product-punches-landolt-tumor-grasping-forceps', 'name' => 'Landolt Tumor Grasping Forceps', 'code' => '38-5102', 'diameter' => '9.0 mm', 'length' => '20.0 cm', 'asset' => 'punches-landolt-tumor-grasping-forceps-diameter-9'],
];
$expectedPageCodes = [];
foreach ($casparGroups as $group) $expectedPageCodes = [...$expectedPageCodes, ...array_keys($group['references'])];
foreach ($lowerProducts as $product) $expectedPageCodes[] = $product['code'];
$products = array_values(array_filter(
    $canonical['products'] ?? [],
    static fn (array $candidate): bool => ($candidate['id'] ?? '') === $casparId
        || in_array(($candidate['id'] ?? ''), array_column($lowerProducts, 'id'), true)
));
$page = null;
foreach (($inventory['sources'] ?? []) as $source) {
    if (($source['family'] ?? '') !== 'punches') continue;
    foreach (($source['pages'] ?? []) as $candidate) {
        if ((int) ($candidate['physicalPage'] ?? 0) === 15) {
            $page = $candidate;
            break 2;
        }
    }
}

$issues = [];
if (count($products) !== 5) $issues[] = 'Printed page 14 must extend the CASPAR parent and add exactly four distinct named rongeur/forceps products.';
if (($canonical['productCount'] ?? null) !== count($canonical['products'] ?? [])) $issues[] = 'The canonical productCount must match its product records.';
if (! is_array($page)
    || ($page['printedPage'] ?? '') !== '14'
    || ($page['disposition'] ?? '') !== 'product-page'
    || ($page['reviewStatus'] ?? '') !== 'transcribed'
    || (int) ($page['mediaSourcePhysicalPage'] ?? 0) !== 15) {
    $issues[] = 'Punches physical page 15 must be transcribed as printed page 14 with page-specific image provenance.';
}

$caspars = array_values(array_filter($products, static fn (array $candidate): bool => ($candidate['id'] ?? '') === $casparId));
$caspar = $caspars[0] ?? null;
$casparReferences = is_array($caspar['catalogueCodes'] ?? null) ? $caspar['catalogueCodes'] : [];
$expectedCasparPageCodes = [];
foreach ($casparGroups as $group) $expectedCasparPageCodes = [...$expectedCasparPageCodes, ...array_keys($group['references'])];
if (count($caspars) !== 1
    || count($casparReferences) !== 45
    || ($caspar['variants'] ?? []) !== ['Illustrated profile 1', 'Illustrated profile 2', 'Illustrated profile 3']
    || ($caspar['catalogueReference']['page'] ?? '') !== '13–14') {
    $issues[] = 'CASPAR must remain one canonical parent with all 45 references across printed pages 13–14 and three neutral illustrated profiles.';
}
foreach ($casparGroups as $group) {
    foreach ($group['references'] as $code => $shaftLength) {
        $matches = array_values(array_filter($casparReferences, static fn (array $row): bool => (string) ($row['code'] ?? '') === $code));
        if (count($matches) !== 1
            || ($matches[0]['catalogueOption'] ?? '') !== 'Illustrated profile 3'
            || ($matches[0]['size'] ?? '') !== $group['size']
            || ($matches[0]['shaftLength'] ?? '') !== $shaftLength
            || ($matches[0]['mediaAssetId'] ?? '') !== $group['asset']
            || ($matches[0]['mediaPath'] ?? '') !== "/media/catalogue-preview/punches/{$group['asset']}.avif"
            || ($matches[0]['mediaFallbackPath'] ?? '') !== "/media/catalogue-preview/punches/{$group['asset']}.webp"
            || ! str_contains((string) ($matches[0]['mediaSourceUrl'] ?? ''), 'rosa-punches-catalogue.pdf#page=15')
            || ! str_contains((string) ($matches[0]['mediaReviewNote'] ?? ''), 'visually matched to physical page 15')) {
            $issues[] = "CASPAR reference {$code} must preserve the exact third form, jaw size, shaft length, and page-15 illustration.";
        }
    }
}

foreach ($lowerProducts as $expected) {
    $isReferencePhoto = $expected['code'] !== '38-5000';
    $expectedImageSource = $isReferencePhoto
        ? 'https://www.medin.cz/data/filecache/news/file/katalog-neurochirurgie.pdf#page=37'
        : 'apps/web/public/media/catalogues/pdf/rosa-punches-catalogue.pdf#page=15';
    $matches = array_values(array_filter($products, static fn (array $candidate): bool => ($candidate['id'] ?? '') === $expected['id']));
    $product = $matches[0] ?? null;
    $references = is_array($product['catalogueCodes'] ?? null) ? $product['catalogueCodes'] : [];
    if (count($matches) !== 1
        || ($product['name'] ?? '') !== $expected['name']
        || ($product['code'] ?? '') !== $expected['code']
        || ($product['sizes'] ?? []) !== [$expected['diameter']]
        || count($references) !== 1
        || ($references[0]['code'] ?? '') !== $expected['code']
        || ($references[0]['size'] ?? '') !== $expected['diameter']
        || ($references[0]['shaftLength'] ?? '') !== $expected['length']
        || ($product['mediaAssetId'] ?? '') !== $expected['asset']
        || ($product['mediaSourceUrl'] ?? '') !== $expectedImageSource
        || ! empty($product['mediaReferenceOnly']) !== $isReferencePhoto) {
        $issues[] = "{$expected['code']} must remain a simple product with its exact printed model, diameter, shaft length, and source-backed image.";
    }
}

if (is_array($page)) {
    $entries = $page['entries'] ?? [];
    $pageCodes = array_values(array_map(static fn (array $row): string => (string) ($row['code'] ?? ''), $entries));
    if (count($pageCodes) !== 19 || $pageCodes !== $expectedPageCodes) $issues[] = 'Printed page-14 inventory must retain all 19 references in source order, including the three leading-zero references.';
    foreach ($entries as $entry) {
        $code = (string) ($entry['code'] ?? '');
        $expectedLower = null;
        foreach ($lowerProducts as $candidate) if ($candidate['code'] === $code) $expectedLower = $candidate;
        if ($expectedLower !== null
            && (($entry['expectedName'] ?? '') !== $expectedLower['name']
                || ($entry['expectedCanonicalId'] ?? '') !== $expectedLower['id']
                || ($entry['expectedMediaAssetId'] ?? '') !== $expectedLower['asset'])) {
            $issues[] = "Inventory mapping for {$code} must retain its exact simple product and its page-specific media.";
        }
    }
}

foreach ([...array_column($casparGroups, 'asset'), ...array_column($lowerProducts, 'asset')] as $asset) {
    foreach (['avif', 'webp'] as $extension) {
        if (! is_file($root . "/apps/web/public/media/catalogue-preview/punches/{$asset}.{$extension}")) {
            $issues[] = "{$asset}.{$extension} is missing.";
        }
    }
}

if ($issues !== []) {
    fwrite(STDERR, "FAIL: Punches printed page 14 mapping is incomplete:\n- " . implode("\n- ", $issues) . "\n");
    exit(1);
}

echo "PASS: Punches printed page 14 retains the third CASPAR form and maps four distinct simple products to their exact references and source artwork.\n";
