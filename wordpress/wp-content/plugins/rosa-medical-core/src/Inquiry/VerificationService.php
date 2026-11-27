<?php

declare(strict_types=1);

namespace RosaMedical\Core\Inquiry;

use WP_Error;

final class VerificationService
{
    public const LIFETIME = 1800;

    public static function siteKey(): string
    {
        return defined('ROSA_INQUIRY_TURNSTILE_SITE_KEY') ? trim((string) ROSA_INQUIRY_TURNSTILE_SITE_KEY) : '';
    }

    public static function mode(): string
    {
        return defined('ROSA_INQUIRY_MODE') && ROSA_INQUIRY_MODE === 'verify' ? 'verify' : 'paused';
    }

    public static function enabled(): bool
    {
        return self::mode() === 'verify' && Schema::ready() && self::secureOrigin()
            && self::siteKey() !== '' && self::secretKey() !== '';
    }

    public static function secureOrigin(): bool
    {
        $scheme = wp_parse_url(home_url('/'), PHP_URL_SCHEME);
        $host = wp_parse_url(home_url('/'), PHP_URL_HOST);
        return ($scheme === 'https' && is_ssl()) || (wp_get_environment_type() === 'local'
            && in_array($host, ['localhost', '127.0.0.1', '[::1]'], true));
    }

    private static function secretKey(): string
    {
        return defined('ROSA_INQUIRY_TURNSTILE_SECRET_KEY') ? trim((string) ROSA_INQUIRY_TURNSTILE_SECRET_KEY) : '';
    }

    public static function error(string $code, int $status, int $retry = 0): WP_Error
    {
        return new WP_Error($code, '', ['status' => $status, 'retry' => $retry]);
    }

    private static function checkChallenge(string $channel, string $challenge): ?WP_Error
    {
        if ($challenge === '' || strlen($challenge) > 2048) {
            return self::error('challenge_required', 422);
        }

        $response = wp_remote_post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
            'timeout' => 5,
            'redirection' => 0,
            'limit_response_size' => 8192,
            'body' => ['secret' => self::secretKey(), 'response' => $challenge],
        ]);
        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            return self::error('unavailable', 503);
        }

        $result = json_decode(wp_remote_retrieve_body($response), true);
        if (! is_array($result)) {
            return self::error('unavailable', 503);
        }
        if (($result['success'] ?? false) !== true
            || ($result['action'] ?? '') !== 'rosa_' . $channel
            || strtolower((string) ($result['hostname'] ?? '')) !== strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST))) {
            return self::error('challenge_required', 422);
        }

        return null;
    }

    public static function start(
        string $channel,
        string $locale,
        array $payload,
        string $attemptId,
        string $challenge,
        string $source
    ): array|WP_Error {
        if (! self::enabled() || InquiryMailer::recipient() === '') {
            return self::error('unavailable', 503);
        }
        if (! preg_match('/\A[a-f0-9]{32}\z/', $attemptId) || ! is_email($payload['email'] ?? '')) {
            return self::error('invalid_submission', 422);
        }

        try {
            $json = wp_json_encode($payload);
            if (! is_string($json) || strlen($json) > 65536) {
                return self::error('invalid_submission', 422);
            }
            $attemptDigest = hash_hmac('sha256', $attemptId, wp_salt('auth'));
            $payloadDigest = hash_hmac('sha256', $channel . ':' . $locale . ':' . $json, wp_salt('auth'));
            $now = time();
            $previous = RequestStore::attempt($attemptDigest);
            if ($previous !== null) {
                return self::replay($previous, $payloadDigest, $now);
            }

            $challengeError = self::checkChallenge($channel, $challenge);
            if ($challengeError !== null) {
                // A retry may be racing the original request's single-use challenge.
                $previous = RequestStore::attempt($attemptDigest);
                return $previous === null ? $challengeError : self::replay($previous, $payloadDigest, time());
            }

            $reference = bin2hex(random_bytes(16));
            $secret = bin2hex(random_bytes(32));
            $now = time();
            $expires = $now + self::LIFETIME;
            RateLimiter::query('START TRANSACTION');
            try {
                // The global mail bucket serializes initiation even for distinct sources.
                $retry = RateLimiter::reserve(RateLimiter::mailBudgets($payload['email'], $source), $now);
                $previous = RequestStore::attempt($attemptDigest, true);
                if ($previous !== null || $retry > 0) {
                    RateLimiter::query('ROLLBACK');
                    return $previous !== null
                        ? self::replay($previous, $payloadDigest, $now)
                        : self::error('rate_limited', 429, $retry);
                }

                RequestStore::create([
                    'reference' => $reference,
                    'token_digest' => hash('sha256', $secret),
                    'attempt_digest' => $attemptDigest,
                    'payload_digest' => $payloadDigest,
                    'channel' => $channel,
                    'locale' => $locale,
                    'payload' => $json,
                    'now' => $now,
                    'expires_at' => $expires,
                ]);
                RateLimiter::query('COMMIT');
            } catch (\Throwable $error) {
                RateLimiter::query('ROLLBACK');
                throw $error;
            }

            $link = add_query_arg('token', $secret, VerificationRoutes::url($locale, $reference));
            $sent = InquiryMailer::verification($payload['email'], $channel, $locale, $link);
            if (! RequestStore::verificationResult($reference, $sent, time()) || ! $sent) {
                error_log('[Rosa inquiries] Verification mail unavailable for ' . $reference);
                return self::error('verification_mail_failed', 502);
            }

            return ['state' => 'pending_verification', 'reference' => $reference];
        } catch (\Throwable $error) {
            error_log('[Rosa inquiries] Could not initialize verification.');
            return self::error('unavailable', 503);
        }
    }

    private static function replay(array $row, string $payloadDigest, int $now): array|WP_Error
    {
        if (! hash_equals($row['payload_digest'], $payloadDigest)) {
            return self::error('invalid_submission', 422);
        }
        if ($row['state'] === 'pending_verification' && (int) $row['expires_at'] > $now) {
            return ['state' => 'pending_verification', 'reference' => $row['reference']];
        }
        if ($row['state'] === 'verification_sending' && (int) $row['expires_at'] > $now) {
            return self::error('in_progress', 409, 3);
        }
        if ($row['state'] === 'verification_failed') {
            return self::error('verification_mail_failed', 502);
        }

        return self::error('attempt_finished', 409);
    }

    public static function inspect(string $reference, string $secret, int $now): ?array
    {
        if (! Schema::ready() || ! preg_match('/\A[a-f0-9]{32}\z/', $reference)
            || ! preg_match('/\A[a-f0-9]{64}\z/', $secret)) {
            return null;
        }

        $row = RequestStore::find($reference);
        if ($row === null || ! hash_equals($row['token_digest'], hash('sha256', $secret))) {
            return null;
        }
        $state = $row['state'];
        if ($state === 'staff_sending' && (int) $row['updated_at'] <= $now - 300) {
            $state = 'staff_delivery_unknown';
        }
        if (in_array($state, ['verification_sending', 'pending_verification'], true)) {
            $state = (int) $row['expires_at'] > $now ? $state : 'expired';
        } elseif ((int) $row['updated_at'] + 600 <= $now) {
            return null;
        }

        return ['locale' => $row['locale'], 'channel' => $row['channel'], 'state' => $state, 'expires_at' => (int) $row['expires_at']];
    }

    public static function confirm(string $reference, string $secret): array
    {
        if (! self::enabled()) {
            return ['state' => 'unavailable'];
        }

        try {
            $now = time();
            $proof = self::inspect($reference, $secret, $now);
            if ($proof === null || $proof['state'] !== 'pending_verification') {
                return $proof ?? ['state' => 'invalid'];
            }
            $row = RequestStore::find($reference);
            $payload = json_decode((string) ($row['payload'] ?? ''), true);
            $recipient = InquiryMailer::recipient();
            if (! is_array($payload) || $recipient === '') {
                return ['state' => 'unavailable'];
            }

            // Generate the receipt before the irreversible send. Only the claim winner can mail.
            $receipt = bin2hex(random_bytes(32));
            if (! RequestStore::claim($reference, hash('sha256', $secret), time())) {
                return self::inspect($reference, $secret, time()) ?? ['state' => 'invalid'];
            }

            try {
                $sent = InquiryMailer::staff($payload, $recipient, $proof['channel'], $proof['locale']);
            } catch (\Throwable $error) {
                RequestStore::staffResult($reference, 'staff_delivery_unknown', time());
                error_log('[Rosa inquiries] Staff mail outcome unknown for ' . $reference);
                return ['state' => 'staff_delivery_unknown'];
            }

            $state = $sent ? 'sent' : 'staff_failed';
            if (! RequestStore::staffResult($reference, $state, time(), $sent ? $receipt : null)) {
                error_log('[Rosa inquiries] Staff mail result could not be saved for ' . $reference);
                return ['state' => 'staff_delivery_unknown'];
            }
            if (! $sent) {
                error_log('[Rosa inquiries] Staff mail rejected for ' . $reference);
            }

            return array_merge($proof, ['state' => $state, 'receipt' => $sent ? $receipt : null]);
        } catch (\Throwable $error) {
            error_log('[Rosa inquiries] Confirmation could not complete for ' . $reference);
            return ['state' => 'staff_delivery_unknown'];
        }
    }
}
