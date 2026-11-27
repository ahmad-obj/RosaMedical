<?php

declare(strict_types=1);

namespace RosaMedical\EmailVerification;

use WP_Error;

final class VerificationService
{
    private static function localFixture(): bool
    {
        return wp_get_environment_type() === 'local' && getenv('ROSA_INQUIRY_TEST_FIXTURE') === '1';
    }

    public static function siteKey(): string
    {
        return self::localFixture() && defined('ROSA_INQUIRY_TURNSTILE_SITE_KEY')
            ? trim((string) ROSA_INQUIRY_TURNSTILE_SITE_KEY) : Settings::value('site_key');
    }

    public static function mode(): string
    {
        return self::localFixture() && defined('ROSA_INQUIRY_MODE')
            ? (string) ROSA_INQUIRY_MODE : Settings::value('mode', 'verify');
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
        return self::localFixture() && defined('ROSA_INQUIRY_TURNSTILE_SECRET_KEY')
            ? trim((string) ROSA_INQUIRY_TURNSTILE_SECRET_KEY) : Settings::value('secret_key');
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
        $recipient = InquiryMailer::recipient();
        if (! self::enabled() || $recipient === '') {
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
            $attemptDigest = hash_hmac('sha256', 'bot:' . $attemptId, wp_salt('auth'));
            $payloadDigest = hash_hmac('sha256', $channel . ':' . $locale . ':' . $json, wp_salt('auth'));
            $previous = RequestStore::attempt($attemptDigest);
            if ($previous !== null) {
                return self::replay($previous, $payloadDigest);
            }

            $challengeError = self::checkChallenge($channel, $challenge);
            if ($challengeError !== null) {
                $previous = RequestStore::attempt($attemptDigest);
                return $previous === null ? $challengeError : self::replay($previous, $payloadDigest);
            }

            $reference = bin2hex(random_bytes(16));
            $tokenDigest = hash('sha256', $challenge);
            $now = time();
            RateLimiter::query('START TRANSACTION');
            try {
                // The shared mail bucket serializes token and submission claims.
                $retry = RateLimiter::reserve(RateLimiter::mailBudgets($source, $tokenDigest), $now);
                $previous = RequestStore::attempt($attemptDigest, true);
                if ($previous !== null || $retry > 0) {
                    RateLimiter::query('ROLLBACK');
                    return $previous !== null
                        ? self::replay($previous, $payloadDigest)
                        : self::error('rate_limited', 429, $retry);
                }
                RequestStore::create([
                    'reference' => $reference,
                    'token_digest' => $tokenDigest,
                    'attempt_digest' => $attemptDigest,
                    'payload_digest' => $payloadDigest,
                    'channel' => $channel,
                    'locale' => $locale,
                    'now' => $now,
                    'expires_at' => $now + 300,
                ]);
                RateLimiter::query('COMMIT');
            } catch (\Throwable $error) {
                RateLimiter::query('ROLLBACK');
                throw $error;
            }
        } catch (\Throwable $error) {
            error_log('[Rosa inquiries] Could not reserve a submission.');
            return self::error('unavailable', 503);
        }

        try {
            $sent = InquiryMailer::staff($payload, $recipient, $channel, $locale);
            $state = $sent ? 'sent' : 'staff_failed';
            if (RequestStore::staffResult($reference, $state, time())) {
                return $sent ? ['state' => 'sent'] : self::error('staff_failed', 502);
            }
        } catch (\Throwable $error) {
            // Leave the send claimed if its outcome cannot be recorded.
        }
        error_log('[Rosa inquiries] Mail outcome unknown for ' . $reference);
        return self::error('staff_delivery_unknown', 503);
    }

    private static function replay(array $row, string $payloadDigest): array|WP_Error
    {
        if (! hash_equals($row['payload_digest'], $payloadDigest)) {
            return self::error('invalid_submission', 422);
        }

        return match ($row['state']) {
            'sent' => ['state' => 'sent'],
            'staff_failed' => self::error('staff_failed', 502),
            'staff_sending' => (int) $row['updated_at'] > time() - 300
                ? self::error('in_progress', 409, 3)
                : self::error('staff_delivery_unknown', 503),
            default => self::error('staff_delivery_unknown', 503),
        };
    }
}
