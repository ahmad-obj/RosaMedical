<?php

// Run through local WP-CLI eval-file with the tests directory mounted read-only.
if (! defined('ABSPATH')) {
    fwrite(STDERR, "Run this test through the local WordPress WP-CLI runtime.\n");
    exit(2);
}

$checked = 0;
$failures = [];
foreach (wc_get_products(['status' => 'publish', 'limit' => -1]) as $product) {
    $metadata = wp_get_attachment_metadata($product->get_image_id());
    if (empty($metadata['width']) || empty($metadata['height'])) {
        continue;
    }

    ob_start();
    get_template_part('template-parts/client-preview/product-card', null, [
        'product' => $product,
        'locale' => 'en',
    ]);
    $html = (string) ob_get_clean();
    $tags = new WP_HTML_Tag_Processor($html);
    if (! $tags->next_tag('img')) {
        $failures[] = $product->get_name() . ': missing card image';
        continue;
    }
    $width = (int) $tags->get_attribute('width');
    $height = (int) $tags->get_attribute('height');
    $originalRatio = $metadata['width'] / $metadata['height'];
    if ($width <= 0 || $height <= 0 || abs(($width / $height) / $originalRatio - 1) > 0.02) {
        $failures[] = sprintf('%s: card source %dx%d crops original %dx%d', $product->get_name(), $width, $height, $metadata['width'], $metadata['height']);
    }
    $checked++;
}

$quoteChecked = 0;
$uploads = wp_upload_dir();
$fileSizes = [];
foreach (rosa_quote_request_catalog_payload() as $line) {
    $imageUrl = (string) ($line['imageUrl'] ?? '');
    if ($imageUrl === '' || ! str_starts_with($imageUrl, $uploads['baseurl'] . '/')) {
        $failures[] = ($line['sku'] ?? '?') . ': quote image is missing or not a local canonical image';
        continue;
    }
    $item = wc_get_product((int) (($line['variationId'] ?? 0) ?: $line['productId']));
    $imageId = $item ? $item->get_image_id() : 0;
    if ($imageId <= 0) { $imageId = wc_get_product((int) $line['productId'])->get_image_id(); }
    $metadata = wp_get_attachment_metadata($imageId);
    $file = $uploads['basedir'] . substr($imageUrl, strlen($uploads['baseurl']));
    if (! isset($fileSizes[$file])) { $fileSizes[$file] = is_file($file) ? getimagesize($file) : false; }
    $size = $fileSizes[$file];
    if (! $size || empty($metadata['width']) || empty($metadata['height'])
        || abs(($size[0] / $size[1]) / ($metadata['width'] / $metadata['height']) - 1) > 0.02) {
        $failures[] = ($line['sku'] ?? '?') . ': quote thumbnail crops the source instrument';
    }
    $quoteChecked++;
}

if ($checked === 0 || $quoteChecked === 0 || $failures !== []) {
    fwrite(STDERR, "FAIL: product cards must use the complete, uncropped image\n" . implode("\n", $failures) . "\n");
    exit(1);
}
echo "PASS: all {$checked} product-card and {$quoteChecked} quotation image sources preserve the original image proportions\n";
