<?php

use RosaMedical\Core\Catalogue\CatalogueDownloads;

if (! defined('ABSPATH')) {
    fwrite(STDERR, "Run this test through the disposable local WordPress WP-CLI runtime.\n");
    exit(2);
}

/** @return never */
function rosa_catalogue_downloads_fail(string $message): void
{
    fwrite(STDERR, "FAIL: {$message}\n");
    exit(1);
}

if (! class_exists(CatalogueDownloads::class)) {
    rosa_catalogue_downloads_fail('CatalogueDownloads is not registered by Rosa Medical Core.');
}

$records = CatalogueDownloads::records('en');
$expectedSlugs = ['knives', 'scissors', 'punches', 'chisels', 'cutters'];
$actualSlugs = array_map(static fn(array $record): string => (string) ($record['slug'] ?? ''), $records);
if (array_slice($actualSlugs, 0, count($expectedSlugs)) !== $expectedSlugs) {
    rosa_catalogue_downloads_fail('Catalogue registry order/content is not the approved five-family set.');
}

$jojos = array_values(array_filter($records, static fn(array $record): bool => ($record['slug'] ?? '') === 'jojos-fam'));
if ($jojos === []) {
    rosa_catalogue_downloads_fail('A family with an assigned PDF must be discoverable on the Catalogues page.');
}
if (($jojos[0]['pdf_filename'] ?? '') !== 'Worksheet-for-Sessional-I.pdf') {
    rosa_catalogue_downloads_fail('Discovered family catalogue must use its assigned attachment filename.');
}

$qaSlug = 'rosa-qa-family-without-pdf-' . substr(md5((string) microtime(true)), 0, 8);
$qaTerm = wp_insert_term('QA family without PDF', 'product_cat', ['slug' => $qaSlug]);
if (! is_wp_error($qaTerm) && is_array($qaTerm)) {
    try {
        $withUnassignedFamily = CatalogueDownloads::records('en');
        $unassignedFound = array_filter($withUnassignedFamily, static fn(array $record): bool => ($record['slug'] ?? '') === $qaSlug);
        if ($unassignedFound !== []) {
            rosa_catalogue_downloads_fail('A family without an assigned PDF must not appear on the Catalogues page.');
        }
    } finally {
        wp_delete_term((int) $qaTerm['term_id'], 'product_cat');
    }
}

foreach ($records as $record) {
    foreach (['slug', 'label', 'description', 'cover_slot', 'pdf_filename', 'shop_url'] as $key) {
        if (! isset($record[$key]) || ! is_string($record[$key]) || trim($record[$key]) === '') {
            rosa_catalogue_downloads_fail("Catalogue record is missing {$key}.");
        }
    }
    if (! str_ends_with((string) $record['pdf_filename'], '.pdf')) {
        rosa_catalogue_downloads_fail('Catalogue PDF filenames must be PDF basenames.');
    }
}

$arabicRecords = CatalogueDownloads::records('ar');
if (count($arabicRecords) !== count($records) || ($arabicRecords[0]['label'] ?? '') === ($records[0]['label'] ?? '')) {
    rosa_catalogue_downloads_fail('Arabic catalogue records must preserve the registry while localizing labels.');
}

foreach ($records as $record) {
    $resolved = CatalogueDownloads::resolveAttachment((string) $record['pdf_filename']);
    if (! is_array($resolved) || (int) ($resolved['id'] ?? 0) <= 0 || ! is_readable((string) ($resolved['path'] ?? ''))) {
        rosa_catalogue_downloads_fail("Could not resolve readable PDF attachment {$record['pdf_filename']}.");
    }
}

if (! has_action('admin_post_rosa_download_catalogues_zip', [CatalogueDownloads::class, 'zipDownload'])) {
    rosa_catalogue_downloads_fail('Authenticated ZIP download hook is not registered.');
}
if (! has_action('admin_post_nopriv_rosa_download_catalogues_zip', [CatalogueDownloads::class, 'zipDownload'])) {
    rosa_catalogue_downloads_fail('Public ZIP download hook is not registered.');
}

echo "PASS: catalogue registry and trusted attachment download contract\n";
