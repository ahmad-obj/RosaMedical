<?php
declare(strict_types=1);

$GLOBALS['rosa_finalization_options'] = [];
$GLOBALS['rosa_finalization_meta'] = [];
$GLOBALS['rosa_finalization_cleared'] = [];

function get_option(string $key, mixed $default = false): mixed
{
    return $GLOBALS['rosa_finalization_options'][$key] ?? $default;
}

function update_option(string $key, mixed $value, bool $autoload = true): bool
{
    $GLOBALS['rosa_finalization_options'][$key] = $value;
    return true;
}

function get_posts(array $args): array
{
    return [11, 12, 13];
}

function get_post_meta(int $postId, string $key, bool $single = false): mixed
{
    return $GLOBALS['rosa_finalization_meta'][$postId][$key] ?? '';
}

function update_post_meta(int $postId, string $key, mixed $value): bool
{
    $GLOBALS['rosa_finalization_meta'][$postId][$key] = $value;
    return true;
}

function delete_post_meta(int $postId, string $key): bool
{
    $GLOBALS['rosa_finalization_cleared'][] = [$postId, $key];
    unset($GLOBALS['rosa_finalization_meta'][$postId][$key]);
    return true;
}

function clean_post_cache(int $postId): void
{
    $GLOBALS['rosa_finalization_cleared'][] = [$postId, 'post_cache'];
}

function wp_json_encode(mixed $value, int $flags = 0): string|false
{
    return json_encode($value, $flags);
}

require_once __DIR__ . '/../../wp-content/plugins/rosa-medical-core/src/Settings/ContentSchema.php';

function fail_batch_one_migration(string $message): never
{
    fwrite(STDERR, "FAIL: {$message}\n");
    exit(1);
}

$migrationFile = __DIR__ . '/../../wp-content/plugins/rosa-medical-core/src/Migration/FinalizationBatchOne.php';
if (is_file($migrationFile)) {
    require_once $migrationFile;
}
if (! class_exists(\RosaMedical\Core\Migration\FinalizationBatchOne::class)) {
    fail_batch_one_migration('Batch 1 content migration is missing');
}

use RosaMedical\Core\Migration\FinalizationBatchOne;

$GLOBALS['rosa_finalization_options']['rosa_home_content'] = [
    'en' => [
        'stat_1_value' => '5',
        'stat_1_label' => 'Product families',
        'who_title' => 'Client-written heading',
    ],
    'ar' => [
        'stat_1_value' => '5',
        'stat_1_label' => 'فئات منتجات',
    ],
];
$GLOBALS['rosa_finalization_options']['rosa_about_content'] = [
    'en' => [
        'card_1_title' => 'Product Families',
        'card_1_body' => 'Five focused catalogue families for instrument discovery.',
        'feature_title' => 'Clear support for procurement requirements',
    ],
    'ar' => [],
];
$GLOBALS['rosa_finalization_options']['rosa_site_content'] = [
    'en' => ['nav_shop' => 'Shop'],
    'ar' => [],
];

$GLOBALS['rosa_finalization_meta'][11]['_elementor_data'] = json_encode([
    [
        'id' => 'home-root',
        'elType' => 'container',
        'elements' => [
            ['id' => 'who', 'elType' => 'widget', 'widgetType' => 'rosa-home-who', 'settings' => [
                'stat_1_value' => '5', 'stat_1_label' => 'Product families',
                'stat_2_value' => '5', 'stat_2_label' => 'Catalogue PDFs',
                'stat_3_value' => '2', 'stat_3_label' => 'Preview languages',
            ], 'elements' => []],
            ['id' => 'latest', 'elType' => 'widget', 'widgetType' => 'rosa-home-latest', 'settings' => ['latest_title' => 'Latest Products'], 'elements' => []],
            ['id' => 'evidence', 'elType' => 'widget', 'widgetType' => 'rosa-home-evidence', 'settings' => ['evidence_title' => 'Turn an instrument need into a clear procurement request.'], 'elements' => []],
            ['id' => 'custom', 'elType' => 'widget', 'widgetType' => 'heading', 'settings' => ['title' => 'Client custom content'], 'elements' => []],
        ],
    ],
]);
$GLOBALS['rosa_finalization_meta'][12]['_elementor_data'] = json_encode([
    [
        'id' => 'about-root',
        'elType' => 'container',
        'elements' => [
            ['id' => 'cards', 'elType' => 'widget', 'widgetType' => 'rosa-about-cards', 'settings' => [
                'card_1_title' => 'Product Families',
                'card_1_body' => 'Five focused catalogue families for instrument discovery.',
            ], 'elements' => []],
            ['id' => 'hero', 'elType' => 'widget', 'widgetType' => 'rosa-page-hero-about', 'settings' => [
                'page_eyebrow' => 'ROSA',
                'page_title' => 'من نحن',
            ], 'elements' => []],
            ['id' => 'proof', 'elType' => 'widget', 'widgetType' => 'rosa-about-proof', 'settings' => [
                'proof_1' => 'Clear catalogue references',
            ], 'elements' => []],
        ],
    ],
]);
$GLOBALS['rosa_finalization_meta'][13]['_elementor_data'] = json_encode([
    ['id' => 'unrelated', 'elType' => 'widget', 'widgetType' => 'heading', 'settings' => ['title' => 'Do not touch'], 'elements' => []],
]);

FinalizationBatchOne::migrate();

if (($GLOBALS['rosa_finalization_options']['rosa_home_content']['en']['stat_1_value'] ?? null) !== '1000+') {
    fail_batch_one_migration('unchanged legacy Home metric did not receive the confirmed replacement');
}
if (($GLOBALS['rosa_finalization_options']['rosa_home_content']['en']['who_title'] ?? null) !== 'Client-written heading') {
    fail_batch_one_migration('migration overwrote unrelated client-owned Home content');
}
if (($GLOBALS['rosa_finalization_options']['rosa_about_content']['en']['card_1_title'] ?? null) !== 'Focused Expertise') {
    fail_batch_one_migration('unchanged legacy About card copy did not receive the approved replacement');
}
if (($GLOBALS['rosa_finalization_options']['rosa_site_content']['en']['nav_shop'] ?? null) !== 'Products') {
    fail_batch_one_migration('legacy English Shop navigation label did not migrate to Products');
}

$home = json_decode((string) $GLOBALS['rosa_finalization_meta'][11]['_elementor_data'], true);
$homeWidgets = $home[0]['elements'] ?? [];
if (count($homeWidgets) !== 2 || ($homeWidgets[0]['widgetType'] ?? '') !== 'rosa-home-who' || ($homeWidgets[1]['widgetType'] ?? '') !== 'heading') {
    fail_batch_one_migration('migration did not remove only the retired Rosa Home widgets while preserving custom content');
}
if (($homeWidgets[0]['settings']['stat_2_label'] ?? null) !== 'Products Sold') {
    fail_batch_one_migration('migration did not update exact generated Elementor metric copy');
}

$about = json_decode((string) $GLOBALS['rosa_finalization_meta'][12]['_elementor_data'], true);
if (($about[0]['elements'][0]['settings']['card_1_body'] ?? null) !== 'Our work centers on surgical and dental instrumentation, with careful attention to product type, specification, and intended use.') {
    fail_batch_one_migration('migration did not update generated About card body copy');
}
if (($about[0]['elements'][2]['settings']['proof_1_title'] ?? null) !== 'Attention to Detail'
    || ($about[0]['elements'][2]['settings']['proof_1_body'] ?? null) !== 'We take the small differences in instruments and specifications seriously.') {
    fail_batch_one_migration('migration did not establish title and body content for About evidence points');
}
if (($about[0]['elements'][1]['settings']['page_eyebrow'] ?? null) !== 'روسا') {
    fail_batch_one_migration('Arabic Elementor brand eyebrow did not migrate from standalone ROSA');
}
if (($GLOBALS['rosa_finalization_meta'][13]['_elementor_data'] ?? '') === '') {
    fail_batch_one_migration('migration touched an unrelated Elementor document');
}
if (($GLOBALS['rosa_finalization_options'][FinalizationBatchOne::OPTION] ?? null) !== FinalizationBatchOne::VERSION) {
    fail_batch_one_migration('migration version marker was not stored');
}

fwrite(STDOUT, "PASS: Batch 1 migration updates only untouched Rosa defaults and generated widgets\n");
