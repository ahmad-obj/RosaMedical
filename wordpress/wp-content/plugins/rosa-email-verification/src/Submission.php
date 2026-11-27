<?php

declare(strict_types=1);

namespace RosaMedical\EmailVerification;

use WP_Error;

final class Submission
{
    public static function nonces(): void
    {
        nocache_headers();
        header('Cache-Control: no-store, private, max-age=0');
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
            header('Allow: GET');
            wp_send_json([], 405);
        }
        wp_send_json([
            'contact' => wp_create_nonce('rosa_contact_submission'),
            'quote' => wp_create_nonce('rosa_quote_submission'),
        ]);
    }

    public static function dispatch(string $channel): void
    {
        nocache_headers();
        header('Cache-Control: no-store, private, max-age=0');
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Allow: POST');
            self::respondError(VerificationService::error('post_required', 405), 'en');
        }
        $type = strtolower(trim(explode(';', (string) ($_SERVER['CONTENT_TYPE'] ?? ''), 2)[0]));
        if ($type !== 'application/json') {
            self::respondError(VerificationService::error('invalid_submission', 415), 'en');
        }

        $raw = file_get_contents('php://input', false, null, 0, 32769);
        if (is_string($raw) && strlen($raw) > 32768) {
            self::respondError(VerificationService::error('too_large', 413), 'en');
        }
        $data = is_string($raw) ? json_decode($raw, true, 16) : null;
        if (! is_array($data) || ! str_starts_with(ltrim($raw), '{')) {
            self::respondError(VerificationService::error('invalid_submission', 400), 'en');
        }

        $locale = ($data['locale'] ?? '') === 'ar' ? 'ar' : 'en';
        $handler = $channel === 'quote' ? [FormAdapter::class, 'quote'] : [FormAdapter::class, 'contact'];
        if (! Schema::ready()) {
            self::respondError(VerificationService::error('unavailable', 503), $locale);
        }

        try {
            $source = RateLimiter::source();
            $retry = RateLimiter::commitRequest($source, time());
        } catch (\Throwable $error) {
            self::respondError(VerificationService::error('unavailable', 503), $locale);
        }
        if ($retry > 0) {
            self::respondError(VerificationService::error('rate_limited', 429, $retry), $locale);
        }

        $result = $handler($data, $locale, $source);
        if (is_wp_error($result)) {
            self::respondError($result, $locale);
        }
        wp_send_json(['accepted' => true] + $result, 200);
    }

    public static function validateForm(array $data, string $nonceAction): ?WP_Error
    {
        if (! is_string($data['nonce'] ?? null) || strlen($data['nonce']) > 128
            || ! wp_verify_nonce($data['nonce'], $nonceAction)) {
            return VerificationService::error('expired_form', 403);
        }
        if (! array_key_exists('website', $data) || ! is_string($data['website'] ?? '') || trim($data['website'] ?? '') !== '') {
            return VerificationService::error('invalid_submission', 422);
        }

        return null;
    }

    public static function email($raw): string
    {
        $email = is_string($raw) ? trim($raw) : '';
        return strlen($email) <= 254 && is_email($email) ? $email : '';
    }

    public static function text($raw, int $max, bool $multiline = false): string
    {
        $value = is_string($raw) ? $raw : '';
        $value = $multiline ? sanitize_textarea_field($value) : sanitize_text_field($value);
        return function_exists('mb_substr') ? mb_substr($value, 0, $max) : substr($value, 0, $max);
    }

    public static function respondError(WP_Error $error, string $locale): void
    {
        $messages = [
            'expired_form' => ['This form expired. Refresh the page and try again.', 'انتهت صلاحية النموذج. حدّث الصفحة وحاول مرة أخرى.'],
            'challenge_required' => ['Complete the bot check and try again.', 'أكمل التحقق من أنك لست روبوتاً ثم حاول مرة أخرى.'],
            'rate_limited' => ['You’ve made several requests. Please wait before trying again.', 'لقد أرسلت عدة طلبات. يرجى الانتظار قبل المحاولة مجدداً.'],
            'in_progress' => ['Your request is still being sent. Please wait a moment.', 'جارٍ إرسال طلبك. يرجى الانتظار قليلاً.'],
            'reload_form' => ['This form has been updated. Refresh the page and try again.', 'تم تحديث النموذج. حدّث الصفحة وحاول مرة أخرى.'],
            'staff_failed' => ['We couldn’t send your request. Your details are still in the form. Please try again.', 'تعذّر إرسال طلبك. بياناتك ما زالت في النموذج. يرجى المحاولة مجدداً.'],
            'staff_delivery_unknown' => ['We couldn’t confirm that your request was sent. Please check with Rosa before sending it again.', 'تعذّر تأكيد إرسال طلبك. يرجى التواصل مع روسا قبل إرساله مجدداً.'],
            'unavailable' => ['This form is temporarily unavailable. Please use the contact details on our Contact page.', 'النموذج غير متاح مؤقتاً. يرجى استخدام بيانات التواصل في صفحة اتصل بنا.'],
            'invalid_selection' => ['Check your instrument selection and quantities.', 'تحقّق من الأدوات المحددة والكميات.'],
            'invalid_submission' => ['Check your details and try again.', 'تحقّق من بياناتك وحاول مرة أخرى.'],
            'too_large' => ['This request is too long. Shorten the message or selection and try again.', 'الطلب طويل جداً. اختصر الرسالة أو التحديد وحاول مرة أخرى.'],
            'post_required' => ['Use the website form to submit your request.', 'استخدم نموذج الموقع لإرسال طلبك.'],
        ];
        $code = (string) $error->get_error_code();
        $data = $error->get_error_data();
        if (! empty($data['retry'])) {
            header('Retry-After: ' . (int) $data['retry']);
        }
        $copy = $messages[$code] ?? $messages['unavailable'];
        wp_send_json(['accepted' => false, 'code' => $code, 'message' => $copy[$locale === 'ar' ? 1 : 0]], (int) ($data['status'] ?? 503));
    }
}
