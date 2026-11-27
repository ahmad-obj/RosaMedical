<?php

declare(strict_types=1);

namespace RosaMedical\EmailVerification;

final class VerificationRoutes
{
    private const PROOF_COOKIE = 'rosa_email_proof';
    private const RECEIPT_COOKIE_PREFIX = 'rosa_email_receipt_';
    private const RETURN_QUERY = 'rosa_email_verified';
    private static ?array $receipt = null;

    public static function register(): void
    {
        foreach (['rosa_submit_contact_request' => 'contact', 'rosa_submit_quote_request' => 'quote'] as $action => $channel) {
            // This boundary also runs before any legacy submit handler loaded by an older overlay.
            $handler = static fn () => Submission::dispatch($channel);
            add_action('wp_ajax_' . $action, $handler, -1000);
            add_action('wp_ajax_nopriv_' . $action, $handler, -1000);
        }
        add_action('wp_ajax_rosa_email_nonces', [Submission::class, 'nonces']);
        add_action('wp_ajax_nopriv_rosa_email_nonces', [Submission::class, 'nonces']);
    }
}
