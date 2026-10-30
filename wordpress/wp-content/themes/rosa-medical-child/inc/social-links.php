<?php
/**
 * Owner-provided social profiles shared by Contact and Footer surfaces.
 */
if (! defined('ABSPATH')) {
    exit;
}

function rosa_preview_social_links(): array
{
    return [
        ['label' => 'Instagram', 'href' => 'https://www.instagram.com/rosa_international/'],
        ['label' => 'Facebook', 'href' => 'https://www.facebook.com/profile.php?id=61581294504389'],
        ['label' => 'X', 'href' => 'https://x.com/rosamedical_sa'],
        ['label' => 'LinkedIn', 'href' => 'https://www.linkedin.com/in/rosa-int-l-trading-co-370a74398/?isSelfProfile=true'],
    ];
}
