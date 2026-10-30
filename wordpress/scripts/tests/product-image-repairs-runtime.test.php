<?php
use RosaMedical\Core\Catalogue\CatalogueImporter;
if (! defined('ABSPATH')) { exit(2); }
$manifest = json_decode((string) file_get_contents(getenv('ROSA_IMAGE_REPAIR_MANIFEST') ?: ''), true);
$definitions = array_column(CatalogueImporter::getCanonicalDataset()['products'], null, 'id');
$checked = 0;
$failures = [];
foreach (wc_get_products(['status' => 'publish', 'limit' => -1]) as $product) {
    $definition = $definitions[get_post_meta($product->get_id(), CatalogueImporter::PRODUCT_ID_META, true)] ?? null;
    if (! is_array($definition)) { continue; }
    $entries = array_column($definition['catalogueCodes'] ?? [], null, 'code');
    $items = [$product];
    if ($product->is_type('variable')) {
        foreach ($product->get_children() as $id) { $items[] = wc_get_product($id); }
    }
    foreach ($items as $item) {
        if (! $item || $item->get_status() !== 'publish') { continue; }
        $entry = $item->is_type('variation') ? ($entries[$item->get_sku()] ?? []) : $definition;
        $asset = $entry['mediaAssetId'] ?? pathinfo((string) ($entry['mediaPath'] ?? ''), PATHINFO_FILENAME);
        $repair = $manifest['repairs'][$asset] ?? null;
        if (! is_array($repair)) { continue; }
        $checked++;
        $imageId = $item->get_image_id();
        if (get_post_meta($imageId, CatalogueImporter::SOURCE_PATH_META, true) !== $repair['mediaFallbackPath']) {
            $failures[] = $item->get_id() . ' ' . $item->get_name() . ': obsolete/wrong image remains';
        }
        if (! is_file((string) get_attached_file($imageId))) { $failures[] = $asset . ': original image file missing'; }
        if ((bool) get_post_meta($imageId, '_rosa_catalogue_reference_image', true) !== ! empty($repair['mediaReferenceOnly'])) {
            $failures[] = $asset . ': reference-photo disclosure metadata is wrong';
        }
        $previous = (int) get_post_meta($item->get_id(), '_rosa_image_audit_previous_attachment_20261021', true);
        if ($previous > 0 && ! is_file((string) get_attached_file($previous))) { $failures[] = $asset . ': previous source was deleted'; }
    }
}
if ($checked === 0 || $failures !== []) { fwrite(STDERR, "FAIL: image repair runtime\n" . implode("\n", $failures) . "\n"); exit(1); }
echo "PASS: {$checked} repaired parent/configuration assignments use the reviewed source images and retain previous originals\n";
