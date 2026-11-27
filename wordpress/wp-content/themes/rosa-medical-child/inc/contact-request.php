<?php

use RosaMedical\Core\Inquiry\Submission;
use RosaMedical\Core\Inquiry\VerificationService;

if (! defined('ABSPATH')) {
    exit;
}

/** The Core plugin owns the public AJAX action and its strict request boundary. */
function rosa_inquiry_handle_contact(array $data, string $locale, string $source): array|WP_Error
{
    $error = Submission::validateForm($data, 'rosa_contact_submission');
    if ($error !== null) {
        return $error;
    }
    if (! VerificationService::enabled()) {
        return VerificationService::error('unavailable', 503);
    }

    $email = Submission::email($data['email'] ?? null);
    $name = Submission::text($data['name'] ?? null, 160);
    $phone = Submission::text($data['phone'] ?? null, 80);
    $subject = Submission::text($data['subject'] ?? null, 160);
    $message = Submission::text($data['message'] ?? null, 4000, true);
    if ($email === '' || $name === '' || trim($message) === '') {
        return VerificationService::error('invalid_submission', 422);
    }

    $ar = $locale === 'ar';
    $staffSubject = ($ar ? 'رسالة من الموقع — ' : 'Website enquiry — ') . ($subject !== '' ? $subject : $name);
    $labels = $ar ? ['الاسم', 'البريد الإلكتروني', 'الهاتف', 'الرسالة'] : ['Name', 'Email', 'Phone', 'Message'];
    $body = implode("\n", [
        $ar ? 'رسالة من صفحة اتصل بنا — روسا الطبية' : 'Rosa Medical — Contact enquiry',
        '',
        $labels[0] . ': ' . $name,
        $labels[1] . ': ' . $email,
        $labels[2] . ': ' . $phone,
        '',
        $labels[3] . ':',
        $message,
    ]);

    return VerificationService::start('contact', $locale, [
        'email' => $email,
        'subject' => $staffSubject,
        'body' => $body,
    ], is_string($data['attempt'] ?? null) ? $data['attempt'] : '',
        is_string($data['challenge'] ?? null) ? $data['challenge'] : '', $source);
}

function rosa_inquiry_assets(): void
{
    $directory = get_stylesheet_directory();
    $url = get_stylesheet_directory_uri();
    $assets = [
        'rosa-inquiry-feedback' => '/assets/js/inquiry-feedback.js',
        'rosa-contact-request' => '/assets/js/contact-request.js',
    ];
    $style = '/assets/css/inquiry-feedback.css';
    wp_enqueue_style('rosa-inquiry-feedback', $url . $style, [], (string) filemtime($directory . $style));
    foreach ($assets as $handle => $file) {
        wp_register_script(
            $handle,
            $url . $file,
            $handle === 'rosa-contact-request' ? ['rosa-inquiry-feedback'] : [],
            (string) filemtime($directory . $file),
            true
        );
    }
    wp_enqueue_script('rosa-inquiry-feedback');
}

function rosa_inquiry_widget(string $channel, string $locale): void
{
    if (! class_exists(VerificationService::class) || ! VerificationService::enabled()) {
        return;
    }
    echo '<div class="rosa-inquiry-widget" data-inquiry-site-key="' . esc_attr(VerificationService::siteKey())
        . '" data-inquiry-action="' . esc_attr('rosa_' . $channel)
        . '" data-inquiry-language="' . esc_attr($locale) . '"></div>';
}

add_action('wp_enqueue_scripts', static function (): void {
    $uri = is_page() ? get_page_uri(get_queried_object_id()) : '';
    if (in_array($uri, ['contact', 'ar/contact'], true)) {
        rosa_inquiry_assets();
        wp_enqueue_style(
            'rosa-contact-request',
            get_stylesheet_directory_uri() . '/assets/css/contact-request.css',
            ['rosa-inquiry-feedback'],
            (string) filemtime(get_stylesheet_directory() . '/assets/css/contact-request.css')
        );
        wp_enqueue_script('rosa-contact-request');
    }
});

add_action('wp_footer', static function (): void {
    $routes = \RosaMedical\Core\Inquiry\VerificationRoutes::class;
    $receipt = class_exists($routes) ? $routes::receipt() : null;
    if ($receipt !== null) {
        get_template_part('template-parts/client-preview/inquiry-feedback', null, [
            'locale' => rosa_preview_locale(),
            'receipt' => $receipt,
        ]);
    }
}, 5);
