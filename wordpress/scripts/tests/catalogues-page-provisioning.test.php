<?php

use RosaMedical\Core\Migration\CataloguesPage;
use RosaMedical\Core\Catalogue\CatalogueDownloads;

if (! defined('ABSPATH')) {
    fwrite(STDERR, "Run this test through the disposable local WordPress WP-CLI runtime.\n");
    exit(2);
}

/** @return never */
function rosa_catalogues_page_fail(string $message): void
{
    fwrite(STDERR, "FAIL: {$message}\n");
    exit(1);
}

if (! class_exists(CataloguesPage::class) || ! class_exists(CatalogueDownloads::class)) {
    rosa_catalogues_page_fail('Catalogue migration/download services must remain registered.');
}

CataloguesPage::migrate();
if ((string) get_option(CataloguesPage::OPTION, '') !== CataloguesPage::VERSION) {
    rosa_catalogues_page_fail('Catalogue migration must be at the current retired-page version.');
}
if (! has_action('template_redirect', [CataloguesPage::class, 'redirectRetiredRoute'])) {
    rosa_catalogues_page_fail('Retired Catalogues URLs must have a Shop redirect hook.');
}

foreach (['catalogues', 'ar/catalogues'] as $path) {
    $page = get_page_by_path($path, OBJECT, 'page');
    if (! $page instanceof WP_Post) {
        continue;
    }
    $owned = (string) get_page_template_slug((int) $page->ID) === 'page-templates/client-preview-catalogues.php'
        && trim((string) $page->post_content) === '';
    if ($owned && $page->post_status === 'publish') {
        rosa_catalogues_page_fail("Generated {$path} page must no longer remain publicly published.");
    }
}

ob_start();
get_template_part('template-parts/client-preview/catalogue-downloads-popup', null, ['locale' => 'en']);
$englishMarkup = (string) ob_get_clean();
ob_start();
get_template_part('template-parts/client-preview/catalogue-downloads-popup', null, ['locale' => 'ar']);
$arabicMarkup = (string) ob_get_clean();

$expectedCount = count(CatalogueDownloads::records('en'));
foreach ([$englishMarkup, $arabicMarkup] as $markup) {
    if (! str_contains($markup, 'data-rosa-catalogue-downloads')) {
        rosa_catalogues_page_fail('Shop must render the integrated catalogue-download dialog.');
    }
    if (substr_count($markup, 'rosa-catalogue-downloads__item-button') !== $expectedCount) {
        rosa_catalogues_page_fail('Integrated catalogue dialog must expose one PDF action per assigned family.');
    }
    if (! str_contains($markup, 'rosa_download_catalogues_zip')) {
        rosa_catalogues_page_fail('Integrated catalogue dialog must expose the ZIP action.');
    }
}
if (! str_contains($englishMarkup, 'Download catalogue PDFs') || ! str_contains($arabicMarkup, 'تنزيل كتالوجات PDF')) {
    rosa_catalogues_page_fail('Integrated catalogue trigger must be localized.');
}

echo "PASS: retired Catalogues pages redirect safely and Shop renders every assigned family download\n";
