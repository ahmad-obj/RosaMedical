<?php

declare(strict_types=1);

namespace RosaMedical\Core\Inquiry;

use RosaMedical\Core\Settings\BusinessSettings;

final class InquiryMailer
{
    public static function recipient(): string
    {
        $configured = BusinessSettings::get('email');
        $fallback = defined('ROSA_QUOTE_RECIPIENT') ? (string) ROSA_QUOTE_RECIPIENT : '';
        foreach ([$configured, $fallback, (string) get_option('admin_email')] as $address) {
            $address = trim($address);
            if (is_email($address)) {
                return $address;
            }
        }

        return '';
    }

    public static function verification(string $email, string $channel, string $locale, string $link): bool
    {
        $quote = $channel === 'quote';
        $subject = $locale === 'ar' ? 'تحقّق من بريدك الإلكتروني | روسا' : 'Verify your email | Rosa';
        if ($locale === 'ar') {
            $purpose = $quote ? 'طلب عرض السعر' : 'رسالتك';
            $body = "افتح الرابط ثم اختر «تأكيد وإرسال» لإرسال {$purpose} إلى روسا.\n\n{$link}\n\n";
            $body .= 'تنتهي صلاحية الرابط بعد 30 دقيقة. إذا لم تطلب ذلك، يمكنك تجاهل هذا البريد.';
        } else {
            $purpose = $quote ? 'quote request' : 'message';
            $body = "Open the link, then choose Confirm and send to send your {$purpose} to Rosa.\n\n{$link}\n\n";
            $body .= 'This link expires in 30 minutes. If you did not request this, you can ignore this email.';
        }

        return wp_mail($email, $subject, $body, ['Content-Type: text/plain; charset=UTF-8']);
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
