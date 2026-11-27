<?php
/**
 * Test-only MU plugin for a loopback Docker fixture with a Mailpit service named mail.
 */
if (! defined('ABSPATH') || wp_get_environment_type() !== 'local'
    || getenv('ROSA_INQUIRY_TEST_FIXTURE') !== '1'
    || ! in_array(wp_parse_url(home_url(), PHP_URL_HOST), ['localhost', '127.0.0.1'], true)) {
    return;
}

define('ROSA_INQUIRY_MODE', getenv('ROSA_INQUIRY_TEST_PAUSED') === '1' ? 'paused' : 'verify');
define('ROSA_INQUIRY_TURNSTILE_SITE_KEY', '1x00000000000000000000AA');
define('ROSA_INQUIRY_TURNSTILE_SECRET_KEY', '1x0000000000000000000000000000000AA');

add_filter('pre_http_request', static function ($response, $args, $url) {
    if ($url !== 'https://challenges.cloudflare.com/turnstile/v0/siteverify') {
        return $response;
    }
    $action = $args['body']['response'] ?? '';
    return [
        'response' => ['code' => 200],
        'body' => wp_json_encode([
            'success' => in_array($action, ['rosa_contact', 'rosa_quote'], true),
            'hostname' => wp_parse_url(home_url(), PHP_URL_HOST),
            'action' => $action,
        ]),
    ];
}, 10, 3);

add_action('phpmailer_init', static function ($mail) {
    $mail->isSMTP();
    $mail->Host = 'mail';
    $mail->Port = 1025;
    $mail->SMTPAuth = false;
    $mail->SMTPAutoTLS = false;
    $mail->SMTPSecure = '';
    $mail->setFrom('wordpress@example.test', 'Rosa Local', false);
}, 999);

add_filter('pre_wp_mail', static function ($result, $attributes) {
    foreach ((array) $attributes['to'] as $recipient) {
        if (! str_ends_with($recipient, '@example.test')) {
            return false;
        }
    }
    return $result;
}, 999, 2);

add_filter('pre_option_admin_email', static fn () => 'staff@example.test');
add_filter('pre_option_rosa_business_settings', static fn () => ['email' => 'staff@example.test']);

// Simulate a leftover callback on upgrade. The new shared gate must finish first.
foreach (['quote', 'contact'] as $channel) {
    foreach (['wp_ajax_', 'wp_ajax_nopriv_'] as $hook) {
        add_action($hook . 'rosa_submit_' . $channel . '_request', static function (): void {
            wp_send_json(['code' => 'legacy_inquiry_handler_reached'], 500);
        }, 10);
    }
}
