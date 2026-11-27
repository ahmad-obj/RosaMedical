<?php

declare(strict_types=1);

namespace RosaMedical\EmailVerification;

final class Schema
{
    public const VERSION = '1';
    public const CLEANUP = 'rosa_email_verification_cleanup';
    private const OPTION = 'rosa_email_verification_schema';

    public static function requests(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'rosa_email_requests';
    }

    public static function limits(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'rosa_email_limits';
    }

    public static function ready(): bool
    {
        return get_option(self::OPTION) === self::VERSION;
    }

    public static function install(): void
    {
        if (! self::ready()) {
            global $wpdb;
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
            $requests = self::requests();
            $limits = self::limits();
            $collation = $wpdb->get_charset_collate();

            dbDelta("CREATE TABLE {$requests} (
                reference char(32) NOT NULL,
                attempt_digest char(64) NOT NULL,
                payload_digest char(64) NOT NULL,
                token_digest char(64) NOT NULL,
                channel varchar(8) NOT NULL,
                locale char(2) NOT NULL,
                payload mediumtext NULL,
                state varchar(32) NOT NULL,
                created_at bigint unsigned NOT NULL,
                updated_at bigint unsigned NOT NULL,
                expires_at bigint unsigned NOT NULL,
                receipt_digest char(64) NULL,
                receipt_expires bigint unsigned NULL,
                PRIMARY KEY  (reference),
                UNIQUE KEY attempt_digest (attempt_digest),
                UNIQUE KEY receipt_digest (receipt_digest),
                KEY state_expiry (state,expires_at),
                KEY updated_at (updated_at)
            ) ENGINE=InnoDB {$collation};");

            dbDelta("CREATE TABLE {$limits} (
                bucket char(64) NOT NULL,
                events text NOT NULL,
                updated_at bigint unsigned NOT NULL,
                PRIMARY KEY  (bucket),
                KEY updated_at (updated_at)
            ) ENGINE=InnoDB {$collation};");

            foreach ([$requests, $limits] as $table) {
                $row = $wpdb->get_row($wpdb->prepare('SHOW TABLE STATUS WHERE Name = %s', $table), ARRAY_A);
                if (! is_array($row) || strcasecmp((string) ($row['Engine'] ?? ''), 'InnoDB') !== 0) {
                    return;
                }
            }

            update_option(self::OPTION, self::VERSION, false);
        }

        if (! wp_next_scheduled(self::CLEANUP)) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'hourly', self::CLEANUP);
        }
    }
}
