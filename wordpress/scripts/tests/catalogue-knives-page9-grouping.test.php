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
    'Goldman-Fox N.7' => ['374/7 S1', '374/7 S2'],
    'Goldman-Fox N.8' => ['374/8 S1', '374/8 S2'],
    'Goldman-Fox N.9' => ['374/9 S1', '374/9 S2'],
    'Goldman-Fox N.11' => ['374/11 S1', '374/11 S2'],
    'Buck 3-4' => ['375/4 S1', '375/4 S2'],
    'Buck 5-6' => ['375/6 S1', '375/6 S2'],
    'Sanders 1/2' => ['376/2 S1', '376/2 S2'],
    'Sanders 4/5' => ['376/5 S1', '376/5 S2'],
    'USC Towner 19/20' => ['388/20 S1', '388/20 S2'],
    'Crane-Caplan CK3' => ['389/3 S1', '389/3 S2'],
    'Kirkland 16 Left' => ['341/1 S1', '341/1 S2'],
    'Kirkland 15 Right' => ['341/2 S1', '341/2 S2'],
    'Orban Left' => ['342/1 S1', '342/1 S2'],
    'Orban Right' => ['342/2 S1', '342/2 S2'],
    'Kirkland 15-16' => ['343/3 S1', '343/3 S2'],
    'Orban 1/2' => ['347/3 S1', '347/3 S2'],
];

$page = null;
foreach (($inventory['sources'] ?? []) as $source) {
    if (($source['family'] ?? '') !== 'knives') {
        continue;
    }
    foreach (($source['pages'] ?? []) as $candidate) {
        if ((int) ($candidate['physicalPage'] ?? 0) === 10) {
            $page = $candidate;
            break 2;
        }
    }
}

$issues = [];
if (! is_array($page)
    || ($page['printedPage'] ?? '') !== '9'
    || ($page['disposition'] ?? '') !== 'product-page'
    || ($page['reviewStatus'] ?? '') !== 'unresolved') {
    $issues[] = 'Knives physical page 10 must be recorded as printed page 9 and held unresolved until source artwork is safely mapped.';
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
}

if ($actualGroups !== $groups) {
    $issues[] = 'Knives physical page 10 must retain all 16 printed headings and their exact S1/S2 code pairs.';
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
    fwrite(STDERR, "FAIL: Knives printed page 9 source transcription is incomplete:\n- " . implode("\n- ", $issues) . "\n");
    exit(1);
}

echo "PASS: Knives printed page 9 retains 16 source headings and all 32 exact references without guessing image ownership.\n";
