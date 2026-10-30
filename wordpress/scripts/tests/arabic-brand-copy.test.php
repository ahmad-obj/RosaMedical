<?php
declare(strict_types=1);

function add_filter(string $hook, callable $callback, int $priority = 10, int $acceptedArgs = 1): void {}
function add_action(string $hook, callable $callback, int $priority = 10, int $acceptedArgs = 1): void {}

require_once __DIR__ . '/../../wp-content/themes/rosa-medical-child/inc/client-preview.php';

$assert = static function (string $expected, string $actual, string $message): void {
    if ($expected !== $actual) {
        fwrite(STDERR, "FAIL: {$message}\nExpected: {$expected}\nActual: {$actual}\n");
        exit(1);
    }
};
$assertBoolean = static function (bool $expected, bool $actual, string $message): void {
    if ($expected !== $actual) {
        fwrite(STDERR, "FAIL: {$message}\nExpected: " . ($expected ? 'true' : 'false') . "\nActual: " . ($actual ? 'true' : 'false') . "\n");
        exit(1);
    }
};

$assert('روسا', rosa_preview_normalize_brand_copy('روزا', 'ar'), 'the legacy Arabic spelling must normalize to the owner-approved transliteration');
$assert('روسا الطبية', rosa_preview_normalize_brand_copy('ROSA Medical', 'ar'), 'Latin company copy must be transliterated in Arabic locale');
$assert('تواصل مع روسا الطبية', rosa_preview_normalize_brand_copy('تواصل مع روزا الطبية', 'ar'), 'legacy brand spelling must be corrected inside Arabic sentences');
$assert('info@rosamedical.org', rosa_preview_normalize_brand_copy('info@rosamedical.org', 'ar'), 'brand normalization must not corrupt email addresses');
$assert('ROSA Medical', rosa_preview_normalize_brand_copy('ROSA Medical', 'en'), 'English brand copy must remain unchanged');
$assertBoolean(true, rosa_preview_is_brand_label('Rosa Medical', 'en'), 'standalone English company name must be recognized as a brand-only banner label');
$assertBoolean(true, rosa_preview_is_brand_label('  ROSA  ', 'en'), 'brand-only banner labels must ignore surrounding whitespace and case');
$assertBoolean(true, rosa_preview_is_brand_label('روزا الطبية', 'ar'), 'legacy Arabic company name must be recognized as a brand-only banner label');
$assertBoolean(false, rosa_preview_is_brand_label('Procurement support', 'en'), 'useful banner labels must be preserved');
$assertBoolean(false, rosa_preview_is_brand_label('Rosa catalogues', 'en'), 'meaningful phrases containing the brand must be preserved');
$assertBoolean(false, rosa_preview_is_brand_label('دعم التوريد', 'ar'), 'useful Arabic banner labels must be preserved');

fwrite(STDOUT, "PASS: Arabic brand-copy spelling and non-Arabic data preservation\n");
