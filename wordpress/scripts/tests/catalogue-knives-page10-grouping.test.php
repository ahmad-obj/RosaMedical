<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
$canonical = json_decode((string) file_get_contents($root . '/wordpress/data/canonical-catalogue.json'), true);
$inventory = json_decode((string) file_get_contents($root . '/wordpress/data/catalogue-audit/inventory.json'), true);

if (! is_array($canonical) || ! is_array($inventory)) {
    fwrite(STDERR, "FAIL: canonical catalogue or source inventory is unreadable.\n");
    exit(1);
}

$groups = [
    'Ward 1' => ['440/1 S1', '440/1 S2'],
    'Ward 1S' => ['440/2 S1', '440/2 S2'],
    'Ward 2' => ['440/3 S1', '440/3 S2'],
    'Hollenback 1/2' => ['441/2 S1', '441/2 S2'],
    'Hollenback 3' => ['441/3 S1', '441/3 S2'],
    'Hollenback 3S' => ['441/4 S1', '441/4 S2'],
    'USC 2' => ['443/0 S1', '443/0 S2'],
    '104' => ['445/4 S1', '445/4 S2'],
    '3-SHO' => ['445/1 S1', '445/1 S2'],
    'SHO-A' => ['445/3 S1', '445/3 S2'],
    'Wiland 8' => ['445/8 S1', '445/8 S2'],
    'SPR18' => ['447/0 S1', '447/0 S2'],
    'Frahm 0/1' => ['442/1 S1', '442/1 S2'],
    'Frahm 2/3' => ['442/0 S1', '442/0 S2'],
    'Interproximal 1 IPC1' => ['444/1 S1', '444/1 S2'],
    'Interproximal Off-Angle' => ['444/2 S1', '444/2 S2'],
    'Mercury' => ['446/1 S1', '446/1 S2'],
    '0' => ['490/0 S1', '490/0 S2'],
    '89/92' => ['490/1 S1', '490/1 S2'],
    '4/5' => ['490/2 S1', '490/2 S2'],
    'WACD' => ['490/3 S1', '490/3 S2'],
    '3/6' => ['490/4 S1', '490/4 S2'],
    '110' => ['490/5 S1', '490/5 S2'],
];
$diameters = [
    '490/0 S1' => '1,7 mm', '490/0 S2' => '1,7 mm',
    '490/1 S1' => '2 mm', '490/1 S2' => '2,4 mm',
    '490/2 S1' => '2,5 mm', '490/2 S2' => '2 mm',
    '490/3 S1' => '2,1 mm', '490/3 S2' => '2,6 mm',
    '490/4 S1' => '2,7 mm', '490/4 S2' => '3 mm',
    '490/5 S1' => '2 mm', '490/5 S2' => '2 mm',
];

$page = null;
foreach (($inventory['sources'] ?? []) as $source) {
    if (($source['family'] ?? '') !== 'knives') {
        continue;
    }
    foreach (($source['pages'] ?? []) as $candidate) {
        if ((int) ($candidate['physicalPage'] ?? 0) === 11) {
            $page = $candidate;
            break 2;
        }
    }
}

$issues = [];
if (! is_array($page)
    || ($page['printedPage'] ?? '') !== '10'
    || ($page['disposition'] ?? '') !== 'product-page'
    || ($page['reviewStatus'] ?? '') !== 'unresolved') {
    $issues[] = 'Knives physical page 11 must be recorded as printed page 10 and held unresolved until source artwork is safely mapped.';
}

$actualGroups = [];
foreach (($page['unresolvedEntries'] ?? []) as $entry) {
    if (! is_array($entry) || ! is_string($entry['name'] ?? null)) {
        $issues[] = 'Every held source group must retain its printed name and exact references.';
        continue;
    }
    $actualGroups[$entry['name']] = array_values($entry['codes'] ?? []);
    if (trim((string) ($entry['reason'] ?? '')) === '') {
        $issues[] = "{$entry['name']} needs a concrete unresolved reason.";
    }
    foreach (($entry['dimensionsByCode'] ?? []) as $code => $dimension) {
        if (! isset($diameters[$code]) || $dimension !== $diameters[$code]) {
            $issues[] = "{$entry['name']} has an unverified diameter mapping for {$code}.";
        }
    }
}

if ($actualGroups !== $groups) {
    $issues[] = 'Knives physical page 11 must retain all 23 printed headings and their exact S1/S2 code pairs.';
}

$actualDiameters = [];
foreach (($page['unresolvedEntries'] ?? []) as $entry) {
    foreach (($entry['dimensionsByCode'] ?? []) as $code => $dimension) {
        $actualDiameters[$code] = $dimension;
    }
}
ksort($actualDiameters);
$expectedDiameters = $diameters;
ksort($expectedDiameters);
if ($actualDiameters !== $expectedDiameters) {
    $issues[] = 'The six visible 490-series diameter pairs must remain attached to the corresponding exact S1/S2 references.';
}

$canonicalCodes = [];
foreach (($canonical['products'] ?? []) as $product) {
    foreach (($product['catalogueCodes'] ?? []) as $reference) {
        $canonicalCodes[(string) ($reference['code'] ?? '')] = true;
    }
}
foreach ($groups as $name => $codes) {
    foreach ($codes as $code) {
        if (isset($canonicalCodes[$code])) {
            $issues[] = "Unresolved source reference {$code} ({$name}) must not be published before its image identity is reviewed.";
        }
    }
}

if ($issues !== []) {
    fwrite(STDERR, "FAIL: Knives printed page 10 source transcription is incomplete:\n- " . implode("\n- ", $issues) . "\n");
    exit(1);
}

echo "PASS: Knives printed page 10 retains 23 source headings and all 46 exact references, including 12 visible diameters, without guessing image ownership.\n";
