<?php
declare(strict_types=1);

use RosaMedical\Core\Inquiry\Schema;
use RosaMedical\Core\Inquiry\VerificationService;

if (! defined('ABSPATH') || ! defined('WP_CLI') || ! WP_CLI
    || wp_parse_url(home_url(), PHP_URL_HOST) !== 'localhost') {
    throw new RuntimeException('Run this test only in the isolated localhost WordPress fixture.');
}

$assert = static function (bool $ok, string $message): void {
    if (! $ok) {
        throw new RuntimeException($message);
    }
};
$assert(class_exists(Schema::class), 'The inquiry schema must be available.');
$assert(Schema::ready(), 'The versioned inquiry tables must be ready.');
$assert(class_exists(VerificationService::class), 'The inquiry verification service must be available.');

use RosaMedical\Core\Inquiry\RateLimiter;
use RosaMedical\Core\Inquiry\RequestStore;

global $wpdb;
$run = bin2hex(random_bytes(5));
$mail = [];
$transport = true;
add_filter('pre_wp_mail', static function ($result, array $attributes) use (&$mail, &$transport): ?bool {
    $mail[] = $attributes;
    if ($transport instanceof Throwable) {
        throw $transport;
    }
    return $transport;
}, 100, 2);

$start = static function (string $tag, string $channel = 'contact', ?string $attempt = null) use ($run): array|WP_Error {
    return VerificationService::start($channel, 'en', [
        'email' => "$tag-$run@example.test",
        'subject' => 'Fixture subject',
        'body' => 'Fixture does not leave localhost',
    ], $attempt ?? bin2hex(random_bytes(16)), 'rosa_' . $channel, "$tag-$run");
};

$proof = static function (array $result) use (&$mail): array {
    preg_match('/[?&]token=([a-f0-9]{64})/', (string) end($mail)['message'], $matches);
    return [$result['reference'], $matches[1] ?? ''];
};

$attempt = bin2hex(random_bytes(16));
$first = $start('retry', 'contact', $attempt);
$assert(is_array($first) && $first['state'] === 'pending_verification', 'The first form submission must become pending.');
$assert($start('retry', 'contact', $attempt) === $first, 'An identical retry must return the same pending request.');
$assert($start('changed', 'contact', $attempt)->get_error_code() === 'invalid_submission', 'An attempt ID cannot change the stored address.');
$throttle = $start('retry', 'quote');
$assert(is_wp_error($throttle) && $throttle->get_error_code() === 'rate_limited', 'Mailbox limits must be shared by both forms.');
$assert(count($mail) === 1, 'No retry may send another verification message.');
[$reference, $secret] = $proof($first);
$stored = RequestStore::find($reference);
$assert(is_array($stored) && $stored['token_digest'] === hash('sha256', $secret), 'Only the verification digest must be persisted.');
$assert(VerificationService::confirm($reference, str_repeat('0', 64))['state'] === 'invalid', 'Tampered tokens cannot send.');
$assert(count($mail) === 1, 'Tampered token must not attempt mail.');
$confirmed = VerificationService::confirm($reference, $secret);
$assert($confirmed['state'] === 'sent' && ! empty($confirmed['receipt']), 'The valid token must send and issue a receipt.');
$assert(VerificationService::confirm($reference, $secret)['state'] === 'sent' && count($mail) === 2, 'Second confirmation must not attempt another send.');
$assert(RequestStore::find($reference)['payload'] === null, 'Successful delivery must scrub the request payload.');
$assert(RequestStore::takeReceipt($reference, $confirmed['receipt'], 'ar', time()) === null, 'A receipt is issued for one locale.');
$assert(RequestStore::takeReceipt(str_repeat('0', 32), $confirmed['receipt'], 'en', time()) === null, 'A receipt cannot be consumed for another request.');
$assert(RequestStore::takeReceipt($reference, $confirmed['receipt'], 'en', time()) === ['reference' => $reference, 'channel' => 'contact'], 'A valid receipt must be consumable once.');
$assert(RequestStore::takeReceipt($reference, $confirmed['receipt'], 'en', time()) === null, 'A spent receipt cannot be replayed.');

$expired = $start('expiry');
[$expiredRef, $expiredSecret] = $proof($expired);
$wpdb->update(Schema::requests(), ['expires_at' => time() - 1], ['reference' => $expiredRef]);
$before = count($mail);
$assert(VerificationService::confirm($expiredRef, $expiredSecret)['state'] === 'expired', 'Expired verification must be rejected synchronously.');
$assert(count($mail) === $before, 'Expired verification must not attempt mail.');
RequestStore::cleanup();
$assert(RequestStore::find($expiredRef)['payload'] === null, 'Cleanup must remove expired private content.');

$transport = false;
$fail = $start('verify-fail');
$assert(is_wp_error($fail) && $fail->get_error_code() === 'verification_mail_failed', 'Verification transport failure must never report pending.');
$transport = true;
$failedStaff = $start('staff-fail');
[$failedRef, $failedSecret] = $proof($failedStaff);
$transport = false;
$result = VerificationService::confirm($failedRef, $failedSecret);
$assert($result['state'] === 'staff_failed' && empty($result['receipt']), 'A rejected staff send must never create a success receipt.');
$before = count($mail);
VerificationService::confirm($failedRef, $failedSecret);
$assert(count($mail) === $before, 'Failed staff sends cannot be retried from the email token.');

$transport = true;
$unknownStaff = $start('staff-unknown');
[$unknownRef, $unknownSecret] = $proof($unknownStaff);
$transport = new RuntimeException('Simulated uncertain transport result');
$result = VerificationService::confirm($unknownRef, $unknownSecret);
$assert($result['state'] === 'staff_delivery_unknown' && empty($result['receipt']), 'An uncertain staff send must never show success.');
$before = count($mail);
VerificationService::confirm($unknownRef, $unknownSecret);
$assert(count($mail) === $before, 'Uncertain staff sends cannot be replayed from the browser.');

$transport = true;
$staleStaff = $start('staff-stale');
[$staleRef, $staleSecret] = $proof($staleStaff);
$assert(RequestStore::claim($staleRef, hash('sha256', $staleSecret), time()), 'A pending row must be claimable.');
$wpdb->update(Schema::requests(), ['updated_at' => time() - 301], ['reference' => $staleRef]);
$before = count($mail);
$assert(VerificationService::confirm($staleRef, $staleSecret)['state'] === 'staff_delivery_unknown', 'A stale claim must not reopen or retry.');
$assert(count($mail) === $before, 'A stale claim cannot invoke mail again.');
RequestStore::cleanup();
$assert(RequestStore::find($staleRef)['state'] === 'staff_delivery_unknown', 'Cleanup must transition stale claims to unknown.');

$clock = time();
$scope = 'test:' . $run;
$reserve = static function (int $now) use ($scope): int {
    RateLimiter::query('START TRANSACTION');
    $retry = RateLimiter::reserve([$scope => [[600, 1], [86400, 3]]], $now);
    RateLimiter::query($retry === 0 ? 'COMMIT' : 'ROLLBACK');
    return $retry;
};
$assert($reserve($clock) === 0 && $reserve($clock + 599) === 1, 'Cooldown must be enforced to the second.');
$assert($reserve($clock + 600) === 0 && $reserve($clock + 1200) === 0, 'An event exactly at the window boundary must expire.');
$assert($reserve($clock + 1800) === 84600, 'Three sends must fill the rolling daily budget.');
$assert($reserve($clock + 86400) === 0, 'The daily budget must reopen after the first event expires.');

echo "PASS: database state, verification snapshots, shared throttles, replay, expiry, failure and cleanup\n";
