<?php
// Read-only catalogue export; optional original-image copies go only to the mounted audit directory.
if (! defined('ABSPATH')) { exit(2); }
$rows = [];
foreach (wc_get_products(['status' => 'publish', 'limit' => -1, 'orderby' => 'ID', 'order' => 'ASC']) as $product) {
    $items = [$product];
    if ($product->is_type('variable')) {
        foreach ($product->get_children() as $childId) {
            $child = wc_get_product($childId);
            if ($child && $child->get_status() === 'publish' && $child->get_image_id() > 0) { $items[] = $child; }
        }
    }
    foreach ($items as $item) {
        $imageId = $item->get_image_id();
        $file = get_attached_file($imageId);
        $copyName = $imageId . '-' . basename((string) $file);
        if ($file && is_file($file) && is_dir('/rosa-audit')) { copy($file, '/rosa-audit/' . $copyName); }
        $rows[] = [
            'id' => $item->get_id(), 'parent' => $product->get_id(),
            'canonical' => get_post_meta($product->get_id(), '_rosa_product_id', true),
            'name' => $product->get_name(), 'reference' => $item->get_sku(),
            'configuration' => $item->is_type('variation') ? $item->get_attributes() : [],
            'imageId' => $imageId, 'file' => $copyName, 'url' => wp_get_attachment_url($imageId),
            'source' => get_post_meta($imageId, '_rosa_catalogue_source_path', true),
        ];
    }
}
echo wp_json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
