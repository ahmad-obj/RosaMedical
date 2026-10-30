<?php
/** Narrow, dry-run-first image migration. Run through WP-CLI; old attachments are retained. */
use RosaMedical\Core\Catalogue\CatalogueImporter;
if (! defined('ABSPATH')) { exit(2); }
$manifestPath = getenv('ROSA_IMAGE_REPAIR_MANIFEST') ?: '';
$manifest = json_decode((string) file_get_contents($manifestPath), true);
if (! is_array($manifest['repairs'] ?? null)) { throw new RuntimeException('Image repair manifest is required.'); }
$apply = getenv('ROSA_IMAGE_REPAIR_APPLY') === '1';
$definitions = array_column(CatalogueImporter::getCanonicalDataset()['products'], null, 'id');
$changes = [];
$blocked = [];
$parents = [];
foreach (wc_get_products(['status' => 'publish', 'limit' => -1]) as $product) {
    $definition = $definitions[get_post_meta($product->get_id(), CatalogueImporter::PRODUCT_ID_META, true)] ?? null;
    if (! is_array($definition)) { continue; }
    $entries = array_column($definition['catalogueCodes'] ?? [], null, 'code');
    $items = [$product];
    if ($product->is_type('variable')) {
        foreach ($product->get_children() as $childId) {
            $child = wc_get_product($childId);
            if ($child && $child->get_status() === 'publish') { $items[] = $child; }
        }
    }
    foreach ($items as $item) {
        $entry = $item->is_type('variation') ? ($entries[$item->get_sku()] ?? []) : $definition;
        $asset = $entry['mediaAssetId'] ?? pathinfo((string) ($entry['mediaPath'] ?? ''), PATHINFO_FILENAME);
        $repair = $manifest['repairs'][$asset] ?? null;
        if (! is_array($repair)) { continue; }
        $oldId = (int) $item->get_image_id();
        $source = (string) get_post_meta($oldId, CatalogueImporter::SOURCE_PATH_META, true);
        if ($source === $repair['mediaFallbackPath']) { continue; }
        if ($oldId > 0 && ($source === '' || pathinfo($source, PATHINFO_FILENAME) !== $asset)) {
            $blocked[] = $item->get_id() . ': image changed since source ownership review';
            continue;
        }
        $changes[] = ['productId' => $item->get_id(), 'parentId' => $product->get_id(), 'asset' => $asset, 'before' => $oldId, 'source' => $repair['mediaFallbackPath']];
    }
    $parents[$product->get_id()] = $product;
}
if ($blocked !== []) { throw new RuntimeException(implode('; ', $blocked)); }
if ($apply) {
    $replacements = [];
    foreach ($changes as &$change) {
        $repair = $manifest['repairs'][$change['asset']];
        $newId = CatalogueImporter::ensureMediaFile($repair['mediaFallbackPath'], '/rosa-reference-media', $repair['mediaPath']);
        if ($newId <= 0) { throw new RuntimeException('Cannot import ' . $change['asset']); }
        $item = wc_get_product($change['productId']);
        if ((int) $item->get_image_id() !== $change['before']) { throw new RuntimeException('Image changed during migration.'); }
        add_post_meta($item->get_id(), '_rosa_image_audit_previous_attachment_20261021', $change['before'], true);
        $item->set_image_id($newId);
        $item->save();
        if (! $item->is_type('variation')) {
            update_post_meta($item->get_id(), '_rosa_catalogue_product_image_attachment_id', $newId);
        }
        update_post_meta($newId, '_rosa_catalogue_reference_image', ! empty($repair['mediaReferenceOnly']) ? 1 : 0);
        update_post_meta($newId, '_wp_attachment_image_alt', $item->get_name());
        wp_update_post(['ID' => $newId, 'post_content' => $repair['mediaReviewNote'] . "\nSource: " . $repair['mediaSourceUrl']]);
        $change['after'] = $newId;
        $replacements[$change['before']] = $newId;
    }
    unset($change);
    foreach ($parents as $parentId => $product) {
        $gallery = $product->get_gallery_image_ids();
        $updated = array_values(array_unique(array_map(static fn($id) => $replacements[$id] ?? $id, $gallery)));
        if ($gallery !== $updated) { $product->set_gallery_image_ids($updated); $product->save(); }
    }
}
echo wp_json_encode(['mode' => $apply ? 'applied' : 'dry-run', 'count' => count($changes), 'changes' => $changes], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
