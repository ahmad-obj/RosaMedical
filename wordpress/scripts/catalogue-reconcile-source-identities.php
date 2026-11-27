<?php

if (! defined('ABSPATH')) {
    exit(1);
}

use RosaMedical\Core\Catalogue\CatalogueSourceReconciler;

$mediaRoot = getenv('ROSA_PREVIEW_MEDIA_ROOT');
if (! is_string($mediaRoot) || $mediaRoot === '' || ! is_dir($mediaRoot)) {
    $mediaRoot = is_dir('/rosa-reference-media') ? '/rosa-reference-media' : ABSPATH . '../apps/web/public/media';
}

$logger = static function (string $message): void {
    if (class_exists('WP_CLI')) {
        WP_CLI::log($message);
    } else {
        echo $message . "\n";
    }
};

if (getenv('ROSA_CATALOGUE_RECONCILE_APPLY') === '1') {
    $result = CatalogueSourceReconciler::apply($mediaRoot, $logger);
    $logger(sprintf(
        'Applied source reconciliation: %d parent corrections, %d legacy links, %d variation image repairs, %d variation-attribute repairs, %d merged legacy parents, %d archived duplicate listings.',
        $result['renamed'],
        $result['linkedLegacy'],
        $result['repairedVariationMedia'],
        $result['repairedVariationAttributes'],
        $result['mergedParents'],
        $result['archivedDuplicates']
    ));
    return;
}

$plan = CatalogueSourceReconciler::preview();
foreach ($plan['actions'] as $action) {
    $logger(sprintf('%s product %d (%s)', $action['type'], $action['productId'], $action['canonicalId'] ?? $action['targetCanonicalId'] ?? $action['target']['id'] ?? ''));
}
foreach ($plan['blocked'] as $blocked) {
    $logger('BLOCKED: ' . $blocked);
}
$logger(sprintf('Dry run: %d actions, %d blockers. No database values were changed.', count($plan['actions']), count($plan['blocked'])));

if (class_exists('WP_CLI') && $plan['blocked'] !== []) {
    WP_CLI::error('Source reconciliation is blocked; review the records above.');
}
