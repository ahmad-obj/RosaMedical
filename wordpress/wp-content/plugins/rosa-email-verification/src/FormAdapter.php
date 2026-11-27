<?php

declare(strict_types=1);

namespace RosaMedical\EmailVerification;

use WP_Error;

final class FormAdapter
{
    public static function contact(array $data, string $locale, string $source): array|WP_Error
    {
        $error = Submission::validateForm($data, 'rosa_contact_submission');
        if ($error !== null) return $error;

        $email = Submission::email($data['email'] ?? null);
        $name = Submission::text($data['name'] ?? null, 160);
        $phone = Submission::text($data['phone'] ?? null, 80);
        $subject = Submission::text($data['subject'] ?? null, 160);
        $message = Submission::text($data['message'] ?? null, 4000, true);
        if ($email === '' || $name === '' || trim($message) === '') {
            return VerificationService::error('invalid_submission', 422);
        }
        $ar = $locale === 'ar';
        $body = implode("\n", [
            $ar ? 'رسالة من صفحة اتصل بنا — روسا الطبية' : 'Rosa Medical — Contact enquiry',
            '', ($ar ? 'الاسم: ' : 'Name: ') . $name, ($ar ? 'البريد الإلكتروني: ' : 'Email: ') . $email,
            ($ar ? 'الهاتف: ' : 'Phone: ') . $phone, '', ($ar ? 'الرسالة:' : 'Message:'), $message,
        ]);

        return self::start('contact', $locale, $data, $email, ($ar ? 'رسالة من الموقع — ' : 'Website enquiry — ') . ($subject ?: $name), $body, $source);
    }

    public static function quote(array $data, string $locale, string $source): array|WP_Error
    {
        $error = Submission::validateForm($data, 'rosa_quote_submission');
        if ($error !== null) return $error;

        if (! function_exists('rosa_quote_submission_canonical_item') || ! function_exists('rosa_quote_submission_message')) {
            return VerificationService::error('unavailable', 503);
        }
        $raw = is_array($data['customer'] ?? null) ? $data['customer'] : [];
        $customer = [
            'name' => Submission::text($raw['name'] ?? null, 160),
            'email' => Submission::email($raw['email'] ?? null),
            'phone' => Submission::text($raw['phone'] ?? null, 80),
            'institution' => Submission::text($raw['institution'] ?? null, 200),
            'location' => Submission::text($raw['location'] ?? null, 200),
            'notes' => Submission::text($raw['notes'] ?? null, 2000, true),
        ];
        if ($customer['email'] === '' || $customer['name'] === '') {
            return VerificationService::error('invalid_submission', 422);
        }
        $items = $data['items'] ?? null;
        if (! is_array($items) || count($items) < 1 || count($items) > 50) {
            return VerificationService::error('invalid_selection', 422);
        }
        $validated = [];
        foreach ($items as $candidate) {
            $item = is_array($candidate) ? rosa_quote_submission_canonical_item($candidate) : null;
            if ($item === null) {
                return VerificationService::error('invalid_selection', 422);
            }
            $key = $item['productId'] . ':' . $item['variationId'] . ':' . $item['sku'];
            $item['quantity'] += $validated[$key]['quantity'] ?? 0;
            if ($item['quantity'] > 999) {
                return VerificationService::error('invalid_selection', 422);
            }
            $validated[$key] = $item;
        }

        $body = rosa_quote_submission_message($customer, array_values($validated), $locale);
        if (($data['operation'] ?? '') === 'whatsapp' && defined('ROSA_QUOTE_WHATSAPP_NUMBER')) {
            return ['state' => 'whatsapp_prepared', 'whatsapp' => [
                'prepared' => true,
                'url' => 'https://wa.me/' . rawurlencode((string) ROSA_QUOTE_WHATSAPP_NUMBER) . '?text=' . rawurlencode($body),
            ]];
        }

        $subject = ($locale === 'ar' ? 'طلب عرض سعر - ' : 'Quotation inquiry - ') . ($customer['institution'] ?: $customer['name']);
        return self::start('quote', $locale, $data, $customer['email'], $subject, $body, $source);
    }

    private static function start(string $channel, string $locale, array $data, string $email, string $subject, string $body, string $source): array|WP_Error
    {
        if (($data['flow'] ?? '') !== 'bot-check') {
            return VerificationService::error('reload_form', 409);
        }

        return VerificationService::start($channel, $locale, ['email' => $email, 'subject' => $subject, 'body' => $body],
            is_string($data['attempt'] ?? null) ? $data['attempt'] : '',
            is_string($data['challenge'] ?? null) ? $data['challenge'] : '', $source);
    }
}
