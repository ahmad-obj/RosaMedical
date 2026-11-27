<?php

declare(strict_types=1);

namespace RosaMedical\EmailVerification;

final class InterfaceLayer
{
    private static function channel(): string
    {
        $path = rtrim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
        foreach (['contact', 'quote-request'] as $page) {
            foreach (['/', '/ar/'] as $prefix) {
                $expected = wp_parse_url(home_url($prefix . $page . '/'), PHP_URL_PATH);
                if ($path === rtrim((string) $expected, '/')) {
                    return $page === 'contact' ? 'contact' : 'quote';
                }
            }
        }
        return '';
    }

    public static function register(): void
    {
        add_action('wp_enqueue_scripts', static function (): void {
            $channel = self::channel();
            if ($channel === '') return;

            $plugin = dirname(__DIR__) . '/rosa-email-verification.php';
            wp_enqueue_style('rosa-email-verification', plugins_url('assets/verification.css', $plugin), [], '2.0.0');
            wp_enqueue_script('rosa-email-verification', plugins_url('assets/verification.js', $plugin), [], '2.0.0', true);
            wp_add_inline_script('rosa-email-verification', 'window.rosaBotCheck = ' . wp_json_encode([
                'channel' => $channel,
                'url' => admin_url('admin-ajax.php'),
                'siteKey' => VerificationService::enabled() ? VerificationService::siteKey() : '',
                'locale' => str_contains((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/ar/') ? 'ar' : 'en',
            ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';', 'before');
        });
    }
}
