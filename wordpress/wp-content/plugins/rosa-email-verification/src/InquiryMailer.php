<?php

declare(strict_types=1);

namespace RosaMedical\EmailVerification;

use RosaMedical\Core\Settings\BusinessSettings;

final class InquiryMailer
{
    public static function recipient(): string
    {
        $configured = function_exists('rosa_theme_business_value')
            ? (string) rosa_theme_business_value('email')
            : (class_exists(BusinessSettings::class) ? BusinessSettings::get('email') : '');
        $fallback = defined('ROSA_QUOTE_RECIPIENT') ? (string) ROSA_QUOTE_RECIPIENT : '';
        foreach ([$configured, $fallback, (string) get_option('admin_email')] as $address) {
            $address = trim($address);
            if (is_email($address)) {
                return $address;
            }
        }

        return '';
    }

    public static function staff(array $payload, string $recipient, string $channel, string $locale): bool
    {
        $replyTo = (string) ($payload['email'] ?? '');
        if (! is_email($replyTo)) {
            return false;
        }

        $header = $channel === 'quote' ? 'X-Rosa-Quote-Locale: ' : 'X-Rosa-Contact-Locale: ';
        return wp_mail($recipient, (string) $payload['subject'], (string) $payload['body'], [
            'Content-Type: text/plain; charset=UTF-8',
            'Reply-To: ' . $replyTo,
            $header . $locale,
        ]);
    }
}
