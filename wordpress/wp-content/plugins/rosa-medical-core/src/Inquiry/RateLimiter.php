<?php

declare(strict_types=1);

namespace RosaMedical\Core\Inquiry;

use RuntimeException;

final class RateLimiter
{
    public static function source(): string
    {
        $address = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $proxies = defined('ROSA_INQUIRY_TRUSTED_PROXIES') ? ROSA_INQUIRY_TRUSTED_PROXIES : [];
        // Configure only immediate proxies that overwrite this ingress header.
        if (is_array($proxies) && in_array($address, $proxies, true)) {
            $address = trim((string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? ''));
        }

        $packed = filter_var($address, FILTER_VALIDATE_IP) ? inet_pton($address) : false;
        if ($packed === false) {
            throw new RuntimeException('The visitor IP is unavailable.');
        }

        if (strlen($packed) === 16 && substr($packed, 0, 12) === str_repeat("\0", 10) . "\xff\xff") {
            $packed = substr($packed, 12);
        }

        return bin2hex(strlen($packed) === 16 ? substr($packed, 0, 8) : $packed);
    }

    public static function commitRequest(string $source, int $now, bool $confirmation = false): int
    {
        global $wpdb;
        self::query('START TRANSACTION');
        try {
            $scope = $confirmation ? 'confirm:' : 'request:';
            $retry = self::reserve([$scope . $source => [[300, 30]]], $now);
            self::query($retry === 0 ? 'COMMIT' : 'ROLLBACK');
            return $retry;
        } catch (\Throwable $error) {
            $wpdb->query('ROLLBACK');
            throw $error;
        }
    }

    public static function mailBudgets(string $email, string $source): array
    {
        $global = defined('ROSA_INQUIRY_VERIFICATION_LIMIT') ? (int) ROSA_INQUIRY_VERIFICATION_LIMIT : 60;

        return [
            'global:mail' => [[3600, max(1, min(500, $global))]],
            'email:' . strtolower(trim($email)) => [[600, 1], [86400, 3]],
            'ip:' . $source => [[900, 5], [86400, 20]],
        ];
    }

    /** Reserve under the caller's transaction. Roll back if a retry interval is returned. */
    public static function reserve(array $budgets, int $now): int
    {
        global $wpdb;
        $table = Schema::limits();
        $updates = [];
        $retry = 0;

        foreach ($budgets as $scope => $windows) {
            $key = hash_hmac('sha256', $scope, wp_salt('secure_auth'));
            self::query($wpdb->prepare(
                "INSERT IGNORE INTO {$table} (bucket,events,updated_at) VALUES (%s,'[]',%d)",
                $key,
                $now
            ));
            $raw = $wpdb->get_var($wpdb->prepare("SELECT events FROM {$table} WHERE bucket = %s FOR UPDATE", $key));
            $events = is_string($raw) ? json_decode($raw, true) : null;
            if (! is_array($events)) {
                throw new RuntimeException('Cannot read an inquiry rate limit.');
            }

            $window = max(array_column($windows, 0));
            $events = array_values(array_filter($events, static fn ($event): bool => is_int($event) && $event > $now - $window));
            foreach ($windows as [$seconds, $max]) {
                $hits = array_values(array_filter($events, static fn (int $event): bool => $event > $now - $seconds));
                if (count($hits) >= $max) {
                    $retry = max($retry, $hits[count($hits) - $max] + $seconds - $now);
                }
            }

            $events[] = $now;
            // The clock is sampled before waiting for locks. Keep the array in timestamp order.
            sort($events, SORT_NUMERIC);
            $updates[$key] = wp_json_encode($events);
        }

        if ($retry > 0) {
            return $retry;
        }

        foreach ($updates as $key => $events) {
            self::query($wpdb->prepare(
                "UPDATE {$table} SET events = %s, updated_at = GREATEST(updated_at,%d) WHERE bucket = %s",
                $events,
                $now,
                $key
            ));
        }

        return 0;
    }

    public static function query(string $sql): int
    {
        global $wpdb;
        $previous = $wpdb->suppress_errors(true);
        try {
            $result = $wpdb->query($sql);
        } finally {
            $wpdb->suppress_errors($previous);
        }

        if ($result === false) {
            throw new RuntimeException('Inquiry storage is temporarily unavailable.');
        }
        return (int) $result;
    }
}
