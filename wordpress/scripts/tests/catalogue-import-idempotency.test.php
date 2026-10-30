<?php

declare(strict_types=1);

namespace {
    if (! defined('ABSPATH')) {
        define('ABSPATH', __DIR__ . '/../../');
    }
    if (! defined('ROSA_MEDICAL_CORE_FILE')) {
        define('ROSA_MEDICAL_CORE_FILE', __DIR__ . '/../../wp-content/plugins/rosa-medical-core/rosa-medical-core.php');
    }
}

namespace RosaMedical\Tests {
    require_once __DIR__ . '/../../wp-content/plugins/rosa-medical-core/src/Catalogue/CatalogueImporter.php';

    use RosaMedical\Core\Catalogue\CatalogueImporter;

    $dataset = CatalogueImporter::getCanonicalDataset();
    assert(isset($dataset['families']), 'Dataset must contain families');
    assert(count($dataset['families']) === 5, 'Must contain exactly 5 canonical families');

    $familySlugs = array_keys($dataset['families']);
    sort($familySlugs);
    $expectedSlugs = ['chisels', 'cutters', 'knives', 'punches', 'scissors'];
    sort($expectedSlugs);
    assert($familySlugs === $expectedSlugs, 'Family slugs must match expected 5 families');

    // Verify Scissors details
    $scissors = $dataset['families']['scissors'];
    assert($scissors['name'] === 'Scissors', 'Scissors name must be Scissors');
    assert($scissors['name_ar'] === 'المقصات', 'Scissors Arabic name must be المقصات');
    assert($scissors['order'] === 1, 'Scissors order must be 1');
    assert(str_contains($scissors['pdf_file'], 'rosa-scissors-catalogue.pdf'), 'Scissors PDF must reference the canonical Rosa Scissors PDF');

    // Verify Cutters details
    $cutters = $dataset['families']['cutters'];
    assert($cutters['name'] === 'Cutters', 'Cutters name must be Cutters');
    assert($cutters['name_ar'] === 'القواطع', 'Cutters Arabic name must be القواطع');
    assert($cutters['order'] === 2, 'Cutters order must be 2');

    // Verify Punches details
    $punches = $dataset['families']['punches'];
    assert($punches['order'] === 3, 'Punches order must be 3');

    // Verify Chisels details
    $chisels = $dataset['families']['chisels'];
    assert($chisels['order'] === 4, 'Chisels order must be 4');

    // Verify Knives details
    $knives = $dataset['families']['knives'];
    assert($knives['order'] === 5, 'Knives order must be 5');

    // Verify Products
    assert(isset($dataset['products']) && is_array($dataset['products']), 'Products array must exist');
    assert(count($dataset['products']) >= 111, 'Canonical products must include the baseline catalogue and verified additions');

    $slugs = [];
    foreach ($dataset['products'] as $product) {
        assert(! empty($product['name']), 'Product name must not be empty');
        assert(! empty($product['code']), 'Product code must not be empty');
        assert(in_array($product['familySlug'], $expectedSlugs, true), "Product {$product['name']} family must be valid");
        assert(! empty($product['slug']), 'Product slug must not be empty');

        $slug = (string) $product['slug'];
        if (isset($slugs[$slug])) {
            fwrite(STDERR, "FAIL: canonical product slugs must be globally unique; duplicate {$slug}\n");
            exit(1);
        }
        $slugs[$slug] = true;
    }

    $sourceVerifiedProducts = [];
    foreach ($dataset['products'] as $product) {
        foreach (($product['catalogueCodes'] ?? []) as $reference) {
            $sourceVerifiedProducts[(string) ($reference['code'] ?? '')][] = $product;
        }
    }

    $sourceContractErrors = [];
    $pageOneSource = json_decode((string) file_get_contents(__DIR__ . '/fixtures/catalogue-pdf-coverage-known-gaps.json'), true);
    foreach (($pageOneSource['references'] ?? []) as $reference) {
        $code = (string) ($reference['code'] ?? '');
        $matches = $sourceVerifiedProducts[$code] ?? [];
        $expectedName = (string) ($reference['expectedName'] ?? '');
        $expectedVariant = (string) ($reference['variant'] ?? '');
        $expectedDirection = (string) ($reference['direction'] ?? '');
        $expectedSize = (string) ($reference['size'] ?? '');
        $codeRows = count($matches) === 1
            ? array_values(array_filter($matches[0]['catalogueCodes'] ?? [], static fn (array $row): bool => (string) ($row['code'] ?? '') === $code))
            : [];

        if (count($matches) !== 1
            || ($matches[0]['familySlug'] ?? '') !== 'scissors'
            || ($matches[0]['name'] ?? '') !== $expectedName
            || ($expectedVariant !== '' && ! in_array($expectedVariant, $matches[0]['variants'] ?? [], true))
            || ($expectedDirection !== '' && ! in_array($expectedDirection, $matches[0]['directions'] ?? [], true))
            || ($expectedSize !== '' && (count($codeRows) !== 1 || (string) ($codeRows[0]['size'] ?? '') !== $expectedSize))) {
            $sourceContractErrors[] = "Scissors printed page 1 reference {$code} must map to {$expectedName} ({$expectedVariant}, {$expectedDirection}, {$expectedSize})";
        }
    }

    $duplicateReferenceProducts = array_values(array_filter(
        $dataset['products'],
        static fn (array $product): bool => (string) ($product['code'] ?? '') === '18-0644'
    ));
    if (count($duplicateReferenceProducts) !== 1
        || ($duplicateReferenceProducts[0]['id'] ?? '') !== 'product-knives-round-straight'
        || ($duplicateReferenceProducts[0]['name'] ?? '') !== 'Round Scalpel Handle') {
        $sourceContractErrors[] = 'Knives printed page 2 reference 18-0644 must map only to Round Scalpel Handle — Straight';
    }

    $numberThree = array_values(array_filter(
        $dataset['products'],
        static fn (array $product): bool => ($product['id'] ?? '') === 'product-knives-number-3'
    ));
    if (count($numberThree) !== 1
        || ! in_array('18-0103', array_map(static fn (array $reference): string => (string) ($reference['code'] ?? ''), $numberThree[0]['catalogueCodes'] ?? []), true)
        || ! in_array('18-0103S', array_map(static fn (array $reference): string => (string) ($reference['code'] ?? ''), $numberThree[0]['catalogueCodes'] ?? []), true)) {
        $sourceContractErrors[] = 'Scalpel Handle No. 3 must retain its verified 18-0103 and 18-0103S references';
    }

    $stevensRegular = array_values(array_filter(
        $dataset['products'],
        static fn (array $product): bool => ($product['id'] ?? '') === 'product-scissors-stevens-regular'
    ));
    $stevensCodes = [];
    foreach (($stevensRegular[0]['catalogueCodes'] ?? []) as $reference) {
        $stevensCodes[(string) ($reference['code'] ?? '')] = $reference;
    }
    if (count($stevensRegular) !== 1
        || array_keys($stevensCodes) !== ['04-0901', '04-0911']
        || ($stevensCodes['04-0901']['direction'] ?? '') !== 'Straight'
        || ($stevensCodes['04-0911']['direction'] ?? '') !== 'Curved'
        || empty($stevensCodes['04-0901']['mediaPath'])
        || empty($stevensCodes['04-0911']['mediaPath'])) {
        $sourceContractErrors[] = 'Stevens Regular must retain both direction-specific references and reviewed per-variation image paths';
    }

    if ($sourceContractErrors !== []) {
        fwrite(STDERR, "FAIL: Source-verified identity assertions failed:\n - " . implode("\n - ", $sourceContractErrors) . "\n");
        exit(1);
    }

    echo "PASS: CatalogueImporter dataset contract\n";
}
