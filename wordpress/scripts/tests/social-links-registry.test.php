<?php

declare(strict_types=1);

define('ABSPATH', dirname(__DIR__, 2) . '/');
$registry = dirname(__DIR__, 2) . '/wp-content/themes/rosa-medical-child/inc/social-links.php';

if (! is_file($registry)) {
    fwrite(STDERR, "Shared social-link registry is missing\n");
    exit(1);
}

require_once $registry;
$actual = rosa_preview_social_links();
$expected = [
    ['label' => 'Instagram', 'href' => 'https://www.instagram.com/rosa_international/'],
    ['label' => 'Facebook', 'href' => 'https://www.facebook.com/profile.php?id=61581294504389'],
    ['label' => 'X', 'href' => 'https://x.com/rosamedical_sa'],
    ['label' => 'LinkedIn', 'href' => 'https://www.linkedin.com/in/rosa-int-l-trading-co-370a74398/?isSelfProfile=true'],
];

if ($actual !== $expected) {
    fwrite(STDERR, "Shared social-link registry does not match the owner-provided profiles\n");
    exit(1);
}

echo "PASS: all public social surfaces share the four owner-provided profiles\n";
