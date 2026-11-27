<?php

declare(strict_types=1);

namespace RosaMedical\EmailVerification;

use RuntimeException;

final class RequestStore
{
    public static function attempt(string $digest, bool $lock = false): ?array
    {
        return self::fetch('attempt_digest', $digest, $lock);
    }

    private static function fetch(string $column, string $key, bool $lock = false): ?array
    {
        global $wpdb;
        $table = Schema::requests();
        $previous = $wpdb->suppress_errors(true);
        try {
            $row = $wpdb->get_row(
                $wpdb->prepare("SELECT * FROM {$table} WHERE {$column} = %s" . ($lock ? ' FOR UPDATE' : ''), $key),
                ARRAY_A
            );
            if ($wpdb->last_error !== '') {
                throw new RuntimeException('Cannot read an inquiry.');
            }
        } finally {
            $wpdb->suppress_errors($previous);
        }
        return is_array($row) ? $row : null;
    }

    public static function create(array $row): void
    {
        global $wpdb;
        $table = Schema::requests();
        RateLimiter::query($wpdb->prepare(
            "INSERT INTO {$table}
             (reference,attempt_digest,payload_digest,token_digest,channel,locale,payload,state,created_at,updated_at,expires_at)
             VALUES (%s,%s,%s,%s,%s,%s,NULL,'staff_sending',%d,%d,%d)",
            $row['reference'],
            $row['attempt_digest'],
            $row['payload_digest'],
            $row['token_digest'],
            $row['channel'],
            $row['locale'],
            $row['now'],
            $row['now'],
            $row['expires_at']
        ));
    }

    public static function staffResult(string $reference, string $state, int $now): bool
    {
        global $wpdb;
        $table = Schema::requests();
        return RateLimiter::query($wpdb->prepare(
            "UPDATE {$table} SET state = %s, updated_at = %d
             WHERE reference = %s AND state = 'staff_sending'",
            $state, $now, $reference
        )) === 1;
    }

    public static function cleanup(): void
    {
        if (! Schema::ready()) {
            return;
        }

        global $wpdb;
        $requests = Schema::requests();
        $limits = Schema::limits();
        $now = time();

        try {
            $staleVerification = RateLimiter::query($wpdb->prepare(
                "UPDATE {$requests} SET state = 'verification_failed', payload = NULL, token_digest = '', updated_at = %d
                 WHERE state = 'verification_sending' AND expires_at <= %d",
                $now, $now
            ));
            if ($staleVerification > 0) {
                error_log('[Rosa inquiries] Unresolved verification sends expired: ' . $staleVerification);
            }
            RateLimiter::query($wpdb->prepare(
                "UPDATE {$requests} SET state = 'expired', payload = NULL, token_digest = '', updated_at = %d
                 WHERE state = 'pending_verification' AND expires_at <= %d",
                $now, $now
            ));
            RateLimiter::query($wpdb->prepare(
                "UPDATE {$requests} SET state = 'staff_delivery_unknown', updated_at = %d
                 WHERE state = 'staff_sending' AND updated_at <= %d",
                $now, $now - 300
            ));
            RateLimiter::query($wpdb->prepare(
                "UPDATE {$requests} SET payload = NULL, token_digest = ''
                 WHERE state IN ('staff_failed','staff_delivery_unknown') AND payload IS NOT NULL AND updated_at <= %d",
                $now - DAY_IN_SECONDS
            ));
            RateLimiter::query($wpdb->prepare(
                "UPDATE {$requests} SET receipt_digest = NULL, receipt_expires = NULL WHERE receipt_expires <= %d",
                $now
            ));
            RateLimiter::query($wpdb->prepare("DELETE FROM {$requests} WHERE updated_at <= %d", $now - 7 * DAY_IN_SECONDS));
            RateLimiter::query($wpdb->prepare("DELETE FROM {$limits} WHERE updated_at <= %d", $now - DAY_IN_SECONDS));
        } catch (\Throwable $error) {
            error_log('[Rosa inquiries] Cleanup could not complete.');
        }
    }
}
