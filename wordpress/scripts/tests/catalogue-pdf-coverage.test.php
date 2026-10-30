<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
$canonicalPath = $root . '/wordpress/data/canonical-catalogue.json';
$pluginCanonicalPath = $root . '/wordpress/wp-content/plugins/rosa-medical-core/data/canonical-catalogue.json';
$fixturePath = __DIR__ . '/fixtures/catalogue-pdf-coverage-known-gaps.json';
$inventoryPath = $root . '/wordpress/data/catalogue-audit/inventory.json';

$expectedSources = [
    'knives' => ['rosa-knives-catalogue.pdf', 15, 'babb328d97f5dda7cf3903bc716828ddb2589c9cf64de522294973b099b49175'],
    'scissors' => ['rosa-scissors-catalogue.pdf', 11, 'd55e98a41ddab4c87b328b8b4750a5a06f904f86f123d7618497a5f4de067901'],
    'punches' => ['rosa-punches-catalogue.pdf', 31, '124db1af5b108bb1439b76750b23f7dd4aaa050cfe9f5d225bf49426ff0ff09f'],
    'chisels' => ['rosa-chisels-catalogue.pdf', 21, '52ed46c5e88008566e0ee5c65e87dc853bf6a928e05625f5d382724071c5b3a0'],
    'cutters' => ['rosa-cutters-catalogue.pdf', 13, '79c0051f5298dea217ea8d99c2feec3a683667e44143dabb920a1d21ba68a6df'],
];

function rosa_coverage_fail(string $message, int $status = 1): never
{
    fwrite(STDERR, "FAIL: {$message}\n");
    exit($status);
}

function rosa_coverage_read_json(string $path): array
{
    $contents = file_get_contents($path);
    if (! is_string($contents)) {
        rosa_coverage_fail("Unable to read {$path}");
    }

    $decoded = json_decode($contents, true);
    if (! is_array($decoded)) {
        rosa_coverage_fail("Invalid JSON in {$path}");
    }

    return $decoded;
}

function rosa_coverage_index(array $catalogue): array
{
    $index = [];
    foreach (($catalogue['products'] ?? []) as $product) {
        if (! is_array($product)) {
            continue;
        }
        $productCodes = [];
        foreach (($product['catalogueCodes'] ?? []) as $reference) {
            $code = (string) ($reference['code'] ?? '');
            if ($code !== '') {
                $productCodes[$code] = true;
            }
        }
        $parentCode = (string) ($product['code'] ?? '');
        if ($parentCode !== '') {
            $productCodes[$parentCode] = true;
        }
        foreach (array_keys($productCodes) as $code) {
            $index[$code][] = $product;
        }
    }

    return $index;
}

function rosa_coverage_audit(array $rows, array $catalogue): array
{
    global $root;

    $index = rosa_coverage_index($catalogue);
    $issues = [];
    foreach ($rows as $row) {
        $code = (string) ($row['code'] ?? '');
        $matches = $index[$code] ?? [];
        $familyName = (string) ($row['familyName'] ?? ucfirst((string) ($row['family'] ?? 'Unknown')));
        $page = (string) ($row['printedPage'] ?? '?');
        $name = (string) ($row['name'] ?? 'Unnamed product');
        if ($matches === []) {
            $issues[] = "{$familyName}, printed page {$page}, reference {$code}: missing canonical product/configuration ({$name})";
            continue;
        }

        $expectedName = (string) ($row['expectedName'] ?? '');
        $expectedVariant = (string) ($row['variant'] ?? '');
        $expectedDirection = (string) ($row['direction'] ?? '');
        $expectedSize = (string) ($row['expectedSize'] ?? $row['size'] ?? '');
        $expectedCanonicalId = (string) ($row['expectedCanonicalId'] ?? '');
        $expectedCodeDirection = (string) ($row['expectedCodeDirection'] ?? '');
        $expectedBladeConfiguration = (string) ($row['expectedBladeConfiguration'] ?? '');
        $expectedPointStyle = (string) ($row['expectedPointStyle'] ?? '');
        $expectedFigure = (string) ($row['expectedFigure'] ?? '');
        $expectedTipDiameter = (string) ($row['expectedTipDiameter'] ?? '');
        $expectedCatalogueOption = (string) ($row['expectedCatalogueOption'] ?? '');
        $expectedShaftLength = (string) ($row['expectedShaftLength'] ?? '');
        $mapped = array_values(array_filter($matches, static function (array $product) use ($row, $expectedName, $expectedVariant, $expectedDirection, $expectedSize, $expectedCanonicalId, $expectedCodeDirection, $expectedBladeConfiguration, $expectedPointStyle, $expectedFigure, $expectedTipDiameter, $expectedCatalogueOption, $expectedShaftLength, $code): bool {
            if (($product['familySlug'] ?? '') !== ($row['family'] ?? '')) {
                return false;
            }
            if ($expectedCanonicalId !== '' && ($product['id'] ?? '') !== $expectedCanonicalId) {
                return false;
            }
            if ($expectedName !== '' && ($product['name'] ?? '') !== $expectedName) {
                return false;
            }
            if ($expectedVariant !== '' && ! in_array($expectedVariant, $product['variants'] ?? [], true)) {
                return false;
            }
            if ($expectedDirection !== '' && ! in_array($expectedDirection, $product['directions'] ?? [], true)) {
                return false;
            }
            if ($expectedSize !== '') {
                $codeRows = array_values(array_filter(
                    $product['catalogueCodes'] ?? [],
                    static fn (array $reference): bool => (string) ($reference['code'] ?? '') === $code
                ));
                if (count($codeRows) !== 1 || (string) ($codeRows[0]['size'] ?? '') !== $expectedSize) {
                    return false;
                }
            }
            if ($expectedCodeDirection !== '' || $expectedBladeConfiguration !== '' || $expectedPointStyle !== '' || $expectedFigure !== '' || $expectedTipDiameter !== '' || $expectedCatalogueOption !== '' || $expectedShaftLength !== '') {
                $codeRows = array_values(array_filter(
                    $product['catalogueCodes'] ?? [],
                    static fn (array $reference): bool => (string) ($reference['code'] ?? '') === $code
                ));
                if (count($codeRows) !== 1
                    || ($expectedCodeDirection !== '' && (string) ($codeRows[0]['direction'] ?? '') !== $expectedCodeDirection)
                    || ($expectedBladeConfiguration !== '' && (string) ($codeRows[0]['bladeConfiguration'] ?? '') !== $expectedBladeConfiguration)
                    || ($expectedPointStyle !== '' && (string) ($codeRows[0]['pointStyle'] ?? '') !== $expectedPointStyle)
                    || ($expectedFigure !== '' && (string) ($codeRows[0]['figure'] ?? '') !== $expectedFigure)
                    || ($expectedTipDiameter !== '' && (string) ($codeRows[0]['tipDiameter'] ?? '') !== $expectedTipDiameter)
                    || ($expectedCatalogueOption !== '' && (string) ($codeRows[0]['catalogueOption'] ?? '') !== $expectedCatalogueOption)
                    || ($expectedShaftLength !== '' && (string) ($codeRows[0]['shaftLength'] ?? '') !== $expectedShaftLength)) {
                    return false;
                }
            }

            return true;
        }));

        if (count($mapped) !== 1) {
            $mappedNames = implode(', ', array_unique(array_map(static fn (array $product): string => (string) ($product['name'] ?? 'unnamed'), $matches)));
            $issues[] = "{$familyName}, printed page {$page}, reference {$code}: source entry {$name} expects "
                . implode(' · ', array_filter([$expectedName, $expectedVariant, $expectedDirection, $expectedSize, $expectedShaftLength]))
                . "; canonical matches: {$mappedNames}";
        } elseif (is_string($row['expectedConfigurationMediaAssetId'] ?? null) && $row['expectedConfigurationMediaAssetId'] !== '') {
            $product = $mapped[0];
            $assetId = (string) $row['expectedConfigurationMediaAssetId'];
            $codeRows = array_values(array_filter(
                $product['catalogueCodes'] ?? [],
                static fn (array $reference): bool => (string) ($reference['code'] ?? '') === $code
            ));
            if (count($codeRows) !== 1 || (string) ($codeRows[0]['mediaAssetId'] ?? '') !== $assetId) {
                $issues[] = "{$familyName}, printed page {$page}, reference {$code}: expected configuration image {$assetId} on that exact reference";
                continue;
            }
            foreach (['mediaPath', 'mediaFallbackPath'] as $mediaField) {
                $mediaPath = (string) ($codeRows[0][$mediaField] ?? '');
                if ($mediaPath === '' || ! is_file($root . '/apps/web/public' . $mediaPath)) {
                    $issues[] = "{$familyName}, printed page {$page}, reference {$code}: {$assetId} is missing its {$mediaField} file";
                }
            }
            $expectedPhysicalPage = (int) ($row['expectedMediaSourcePhysicalPage'] ?? $row['physicalPage'] ?? 0);
            $sourceUrl = (string) ($codeRows[0]['mediaSourceUrl'] ?? '');
            $reviewNote = (string) ($codeRows[0]['mediaReviewNote'] ?? '');
            if (! str_contains($sourceUrl, 'rosa-' . ($row['family'] ?? '') . '-catalogue.pdf#page=' . $expectedPhysicalPage)
                || ! str_contains($reviewNote, 'visually matched to physical page ' . $expectedPhysicalPage)) {
                $issues[] = "{$familyName}, printed page {$page}, reference {$code}: {$assetId} lacks exact page-level configuration-image provenance";
            }
        } elseif (is_string($row['expectedMediaAssetId'] ?? null) && $row['expectedMediaAssetId'] !== '') {
            $product = $mapped[0];
            $assetId = (string) ($row['expectedMediaAssetId']);
            if (($product['mediaAssetId'] ?? '') !== $assetId) {
                $issues[] = "{$familyName}, printed page {$page}, reference {$code}: expected source image {$assetId}, found " . (string) ($product['mediaAssetId'] ?? 'no image id');
            }
            foreach (['mediaPath', 'mediaFallbackPath'] as $mediaField) {
                $mediaPath = (string) ($product[$mediaField] ?? '');
                if ($mediaPath === '' || ! is_file($root . '/apps/web/public' . $mediaPath)) {
                    $issues[] = "{$familyName}, printed page {$page}, reference {$code}: {$assetId} is missing its {$mediaField} file";
                }
            }
            $expectedPhysicalPage = (int) ($row['expectedMediaSourcePhysicalPage'] ?? $row['physicalPage'] ?? 0);
            $sourceUrl = (string) ($product['mediaSourceUrl'] ?? '');
            $reviewNote = (string) ($product['mediaReviewNote'] ?? '');
            if (! str_contains($sourceUrl, 'rosa-' . ($row['family'] ?? '') . '-catalogue.pdf#page=' . $expectedPhysicalPage)
                || ! str_contains($reviewNote, 'visually matched to physical page ' . $expectedPhysicalPage)) {
                $issues[] = "{$familyName}, printed page {$page}, reference {$code}: {$assetId} lacks exact page-level image provenance";
            }
        }
    }

    return $issues;
}

$canonicalBytes = file_get_contents($canonicalPath);
$pluginBytes = file_get_contents($pluginCanonicalPath);
if (! is_string($canonicalBytes) || ! is_string($pluginBytes) || $canonicalBytes !== $pluginBytes) {
    rosa_coverage_fail('The runtime and reference canonical JSON copies must remain byte-identical.');
}

$catalogue = json_decode($canonicalBytes, true);
if (! is_array($catalogue)) {
    rosa_coverage_fail('The canonical catalogue JSON is invalid.');
}
if ((int) ($catalogue['productCount'] ?? -1) !== count($catalogue['products'] ?? [])) {
    rosa_coverage_fail(sprintf(
        'The declared canonical productCount (%s) must match the %d actual product records.',
        (string) ($catalogue['productCount'] ?? 'missing'),
        count($catalogue['products'] ?? [])
    ));
}

$fixture = rosa_coverage_read_json($fixturePath);
$rows = [];
$pageIssues = [];

if (is_file($inventoryPath)) {
    $inventory = rosa_coverage_read_json($inventoryPath);
    if (($inventory['schemaVersion'] ?? null) !== 1 || ! is_array($inventory['sources'] ?? null)) {
        rosa_coverage_fail('The PDF inventory must use schemaVersion 1 and contain sources.');
    }

    $seenFamilies = [];
    foreach ($inventory['sources'] as $source) {
        $family = (string) ($source['family'] ?? '');
        if (! isset($expectedSources[$family])) {
            $pageIssues[] = "Inventory contains unexpected source family {$family}";
            continue;
        }
        [$expectedPdf, $expectedPageCount, $expectedHash] = $expectedSources[$family];
        $seenFamilies[$family] = true;
        $sourcePath = $root . '/' . ltrim((string) ($source['path'] ?? ''), '/');
        $actualHash = is_file($sourcePath) ? hash_file('sha256', $sourcePath) : false;
        if (($source['pdf'] ?? '') !== $expectedPdf || ($source['physicalPageCount'] ?? null) !== $expectedPageCount
            || ($source['sha256'] ?? '') !== $expectedHash || $actualHash !== $expectedHash) {
            $pageIssues[] = "{$family}: source PDF name, page count, or SHA-256 does not match the verified baseline";
        }

        $explicitPages = [];
        foreach (($source['pages'] ?? []) as $page) {
            $physicalPage = filter_var($page['physicalPage'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($physicalPage === false || isset($explicitPages[$physicalPage])) {
                $pageIssues[] = "{$family}: invalid or duplicate physical page record";
                continue;
            }
            $explicitPages[$physicalPage] = $page;
        }
        $defaults = $source['pageDefaults'] ?? [];
        for ($physicalPage = 1; $physicalPage <= $expectedPageCount; $physicalPage++) {
            $page = $explicitPages[$physicalPage] ?? $defaults;
            $printedPage = $page['printedPage'] ?? ($page['printedPageOffset'] ?? $defaults['printedPageOffset'] ?? null);
            if (! array_key_exists('printedPage', $page) && is_numeric($printedPage)) {
                $printedPage = (string) ($physicalPage + (int) $printedPage);
            }
            $disposition = (string) ($page['disposition'] ?? '');
            $reviewStatus = (string) ($page['reviewStatus'] ?? 'unreviewed');
            if ($disposition === '') {
                $pageIssues[] = "{$family}, physical page {$physicalPage}: page disposition is missing";
            }
            if ($reviewStatus !== 'transcribed') {
                $pageIssues[] = "{$family}, physical page {$physicalPage}: source page review is {$reviewStatus}";
            }
            if ($disposition === 'product-page' && empty($page['entries']) && empty($page['entrySets']) && $reviewStatus === 'transcribed') {
                $pageIssues[] = "{$family}, physical page {$physicalPage}: verified product page has no transcribed entries";
            }

            $pageEntries = is_array($page['entries'] ?? null) ? $page['entries'] : [];
            foreach (($page['entrySets'] ?? []) as $entrySet) {
                $matrixName = (string) ($entrySet['matrix'] ?? '');
                $matrix = $page['sourceMatrices'][$matrixName] ?? null;
                $prefix = (string) ($entrySet['prefix'] ?? '');
                if (! is_array($matrix) || preg_match('/^[0-9]{2}$/', $prefix) !== 1) {
                    $pageIssues[] = "{$family}, physical page {$physicalPage}: a reviewed entry set has an invalid source matrix or code prefix";
                    continue;
                }
                foreach ($matrix as $configuration) {
                    $suffix = (string) ($configuration['suffix'] ?? '');
                    if (preg_match('/^[0-9]{4}$/', $suffix) !== 1) {
                        $pageIssues[] = "{$family}, physical page {$physicalPage}: a source matrix row has an invalid reference suffix";
                        continue;
                    }
                    $pageEntries[] = [
                        'name' => (string) ($entrySet['name'] ?? ''),
                        'expectedName' => (string) ($entrySet['expectedName'] ?? ''),
                        'variant' => (string) ($entrySet['variant'] ?? ''),
                        'expectedCanonicalId' => (string) ($entrySet['expectedCanonicalId'] ?? ''),
                        'expectedMediaAssetId' => (string) ($entrySet['expectedMediaAssetId'] ?? ''),
                        'size' => (string) ($configuration['size'] ?? ''),
                        'direction' => (string) ($configuration['direction'] ?? ''),
                        'expectedCodeDirection' => (string) ($configuration['direction'] ?? ''),
                        'bladeConfiguration' => (string) ($configuration['bladeConfiguration'] ?? ''),
                        'expectedBladeConfiguration' => (string) ($configuration['bladeConfiguration'] ?? ''),
                        'code' => $prefix . '-' . $suffix,
                    ];
                }
            }

            foreach ($pageEntries as $entry) {
                $code = is_string($entry['code'] ?? null) ? $entry['code'] : '';
                if ($code === '' || trim($code) !== $code) {
                    $pageIssues[] = "{$family}, physical page {$physicalPage}: product entry has a missing/invalid string code";
                    continue;
                }
                $rows[] = $entry + [
                    'family' => $family,
                    'familyName' => (string) ($source['familyName'] ?? ucfirst($family)),
                    'physicalPage' => $physicalPage,
                    'printedPage' => $printedPage ?? '?',
                    'expectedMediaSourcePhysicalPage' => (int) ($page['mediaSourcePhysicalPage'] ?? $physicalPage),
                ];
            }

            foreach (($page['unresolvedEntries'] ?? []) as $unresolved) {
                foreach (($unresolved['codes'] ?? []) as $unresolvedCode) {
                    foreach (($catalogue['products'] ?? []) as $product) {
                        if (($product['familySlug'] ?? '') !== $family) {
                            continue;
                        }
                        $canonicalCodes = array_map(
                            static fn (array $reference): string => (string) ($reference['code'] ?? ''),
                            is_array($product['catalogueCodes'] ?? null) ? $product['catalogueCodes'] : []
                        );
                        if (in_array((string) $unresolvedCode, $canonicalCodes, true) || (string) ($product['code'] ?? '') === (string) $unresolvedCode) {
                            $pageIssues[] = "{$familyName}, physical page {$physicalPage}: unresolved source reference {$unresolvedCode} was published as {$product['name']}";
                        }
                    }
                }
            }
        }
    }
    foreach (array_keys($expectedSources) as $family) {
        if (! isset($seenFamilies[$family])) {
            $pageIssues[] = "Inventory is missing the {$family} source PDF";
        }
    }

    $inventoryCodes = [];
    foreach ($rows as $row) {
        $inventoryCodes[$row['family'] . ':' . $row['physicalPage'] . ':' . $row['code']] = true;
    }
    foreach (($fixture['references'] ?? []) as $reference) {
        $fixtureKey = ($fixture['family'] ?? 'unknown') . ':' . ($fixture['physicalPage'] ?? 0) . ':' . ($reference['code'] ?? '');
        if (! isset($inventoryCodes[$fixtureKey])) {
            $pageIssues[] = 'Known-gap fixture reference is not included in the page-level inventory: ' . ($reference['code'] ?? '');
        }
    }
} else {
    rosa_coverage_fail('The page-level PDF inventory is required.');
}

$coverageIssues = rosa_coverage_audit($rows, $catalogue);
$issues = array_merge($pageIssues, $coverageIssues);
if (in_array('--assert-reviewed-slice', $argv, true)) {
    if ($coverageIssues !== []) {
        rosa_coverage_fail("Visually reviewed PDF pages must reconcile to the canonical catalogue:\n" . implode("\n", $coverageIssues));
    }
    foreach (($fixture['references'] ?? []) as $reference) {
        $code = (string) ($reference['code'] ?? '');
        $needle = "printed page 1, reference {$code}:";
        if (array_filter($coverageIssues, static fn (string $issue): bool => str_contains($issue, $needle))) {
            rosa_coverage_fail("The verified Scissors page-1 mapping regressed for {$code}.");
        }
    }
    fwrite(STDOUT, sprintf("PASS: all %d references on visually transcribed product pages map to canonical names, sizes, variants, finishes and directions; page-level image mappings also match their reviewed source evidence.\n", count($rows)));
    fwrite(STDOUT, sprintf("Remaining page-level transcription review: %d issues; full PDF coverage remains intentionally blocked.\n", count($pageIssues)));
    exit(0);
}

if ($issues !== []) {
    rosa_coverage_fail("PDF references do not all resolve to canonical product/configuration data:\n" . implode("\n", $issues));
}

fwrite(STDOUT, "PASS: every inventoried PDF reference resolves to the canonical catalogue\n");
