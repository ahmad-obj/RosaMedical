<?php

use RosaMedical\Core\Catalogue\CatalogueImporter;
use RosaMedical\Core\Catalogue\CatalogueSourceReconciler;
use RosaMedical\Core\Catalogue\FamilyService;

if (! defined('ABSPATH')) {
    fwrite(STDERR, "Run this test through the disposable local WordPress WP-CLI runtime.\n");
    exit(2);
}

/** @return never */
function rosa_reference_runtime_fail(string $message): void
{
    fwrite(STDERR, "FAIL: {$message}\n");
    exit(1);
}

$mediaRoot = is_dir('/rosa-reference-media') ? '/rosa-reference-media' : ABSPATH . '../apps/web/public/media';
$familyMap = CatalogueImporter::ensureFamilies(new FamilyService(), $mediaRoot);
CatalogueImporter::ensureProducts($familyMap, $mediaRoot);
$reconciliation = CatalogueSourceReconciler::preview();
if (($reconciliation['blocked'] ?? []) !== []) {
    rosa_reference_runtime_fail('The reviewed legacy identity migration must not have blockers: ' . implode(' | ', $reconciliation['blocked']));
}
CatalogueSourceReconciler::apply($mediaRoot);

$reference = '18-0644';
$productIds = get_posts([
    'post_type' => 'product',
    'post_status' => 'publish',
    'post_parent' => 0,
    'posts_per_page' => -1,
    'fields' => 'ids',
    'meta_key' => CatalogueImporter::PRIMARY_CODE_META,
    'meta_value' => $reference,
]);

if (count($productIds) !== 1) {
    rosa_reference_runtime_fail('The source-verified 18-0644 reference must resolve to exactly one published parent after the duplicate alias is archived.');
}

$quoteRows = array_values(array_filter(
    rosa_quote_request_catalog_payload(),
    static fn (array $row): bool => ($row['sku'] ?? '') === $reference
));
if (count($quoteRows) !== 1) {
    rosa_reference_runtime_fail('Only the source-verified 18-0644 parent should be exposed in the public quote catalogue.');
}

foreach ($quoteRows as $row) {
    $product = wc_get_product((int) $row['productId']);
    if (! $product instanceof WC_Product || CatalogueImporter::publicReference($product) !== $reference) {
        rosa_reference_runtime_fail('All public catalogue surfaces must resolve the selected product\'s primary reference before falling back to Woo SKU.');
    }

    $canonical = rosa_quote_submission_canonical_item([
        'productId' => (int) $row['productId'],
        'variationId' => 0,
        'sku' => $reference,
        'quantity' => 2,
    ]);
    if (! is_array($canonical) || ($canonical['sku'] ?? '') !== $reference) {
        rosa_reference_runtime_fail('Quotation canonicalization must validate the public reference against the selected product, not against a globally unique Woo SKU.');
    }
}

$legacyAliasIds = get_posts([
    'post_type' => 'product',
    'post_status' => 'any',
    'post_parent' => 0,
    'posts_per_page' => -1,
    'fields' => 'ids',
    'meta_key' => CatalogueSourceReconciler::LEGACY_ALIAS_REFERENCE_META,
    'meta_value' => $reference,
]);
if (count($legacyAliasIds) !== 1) {
    rosa_reference_runtime_fail('The historical No. 3 record must remain discoverable as one non-public legacy alias.');
}
$legacyId = (int) $legacyAliasIds[0];
$legacyItem = rosa_quote_submission_canonical_item([
    'productId' => $legacyId,
    'variationId' => 0,
    'sku' => $reference,
    'quantity' => 3,
]);
if (! is_array($legacyItem)
    || (int) ($legacyItem['productId'] ?? 0) !== (int) $productIds[0]
    || ($legacyItem['title'] ?? '') !== (string) wc_get_product((int) $productIds[0])->get_name()
    || ($legacyItem['quantity'] ?? 0) !== 3) {
    rosa_reference_runtime_fail('A persisted legacy quote identity must canonicalize server-side to the verified product without losing quantity.');
}

$noThree = array_values(array_filter(
    wc_get_products(['status' => 'publish', 'limit' => -1, 'return' => 'objects']),
    static fn ($product): bool => $product instanceof WC_Product && CatalogueImporter::publicReference($product) === '18-0103'
));
if (count($noThree) !== 1 || $noThree[0]->get_name() !== 'Scalpel Handle No. 3') {
    rosa_reference_runtime_fail('The true Scalpel Handle No. 3 identity must remain public under reference 18-0103.');
}

echo "PASS: one source-correct 18-0644 product remains public, archived quote identity canonicalizes safely, and No. 3 remains distinct\n";
