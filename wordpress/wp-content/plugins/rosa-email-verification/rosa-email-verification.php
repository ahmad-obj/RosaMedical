<?php
/**
 * Plugin Name: Rosa Contact and Quote Bot Check
 * Description: Checks Contact and Quote submissions with Cloudflare Turnstile before sending to Rosa.
 * Version: 2.0.0
 * Requires at least: 6.4
 * Requires PHP: 8.0
 */

declare(strict_types=1);

namespace RosaMedical\EmailVerification;

if (! defined('ABSPATH')) {
    exit;
}

foreach (['Settings', 'Schema', 'RateLimiter', 'RequestStore', 'InquiryMailer', 'VerificationService', 'FormAdapter', 'Submission', 'VerificationRoutes', 'InterfaceLayer'] as $class) {
    require_once __DIR__ . '/src/' . $class . '.php';
}

register_activation_hook(__FILE__, static function (): void {
    Schema::install();
});
register_deactivation_hook(__FILE__, static function (): void {
    wp_clear_scheduled_hook(Schema::CLEANUP);
    delete_option('rewrite_rules');
});
add_action('plugins_loaded', static function (): void {
    Settings::register();
    add_action(Schema::CLEANUP, [RequestStore::class, 'cleanup']);
    VerificationRoutes::register();
    InterfaceLayer::register();
});
