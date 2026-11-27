<?php

declare(strict_types=1);

namespace RosaMedical\Core\Inquiry;

final class VerificationRoutes
{
    private const PROOF_COOKIE = 'rosa_inquiry_proof';
    private const RECEIPT_COOKIE_PREFIX = 'rosa_inquiry_receipt_';
    private const RETURN_QUERY = 'rosa_inquiry_return';
    private static ?array $receipt = null;

    public static function register(): void
    {
        add_action('init', [self::class, 'rewrites']);
        add_filter('query_vars', static function (array $vars): array {
            $vars[] = 'rosa_inquiry_reference';
            return $vars;
        });
        add_action('admin_init', static function (): void {
            if (! wp_doing_ajax() && current_user_can('manage_options')) {
                Schema::install();
            }
        });
        add_action(Schema::CLEANUP, [RequestStore::class, 'cleanup']);
        add_action('template_redirect', [self::class, 'route'], -10);

        if (defined('WP_CLI') && WP_CLI) {
            \WP_CLI::add_command('rosa-inquiries install', static function (): void {
                Schema::install();
                if (! Schema::ready()) {
                    \WP_CLI::error('The inquiry tables could not be prepared.');
                }
                \WP_CLI::success('Inquiry tables are ready.');
            });
            \WP_CLI::add_command('rosa-inquiries status', static function (array $args): void {
                $reference = $args[0] ?? '';
                if (! preg_match('/\A[a-f0-9]{32}\z/', $reference) || ! Schema::ready()) {
                    \WP_CLI::error('Supply a valid request reference on a configured site.');
                }
                $row = RequestStore::find($reference);
                if ($row === null) {
                    \WP_CLI::error('No request found for that reference.');
                }
                \WP_CLI::log(implode(' ', [$row['reference'], $row['channel'], $row['state'], gmdate('c', (int) $row['updated_at'])]));
            }, ['synopsis' => '<reference>']);
        }

        foreach (['rosa_submit_contact_request' => 'contact', 'rosa_submit_quote_request' => 'quote'] as $action => $channel) {
            // This boundary also runs before any legacy submit handler loaded by an older overlay.
            $handler = static fn () => Submission::dispatch($channel);
            add_action('wp_ajax_' . $action, $handler, -100);
            add_action('wp_ajax_nopriv_' . $action, $handler, -100);
        }
        add_action('wp_ajax_rosa_inquiry_nonces', [Submission::class, 'nonces']);
        add_action('wp_ajax_nopriv_rosa_inquiry_nonces', [Submission::class, 'nonces']);
    }

    public static function rewrites(): void
    {
        add_rewrite_rule('^(?:ar/)?verify-inquiry/([a-f0-9]{32})/?$', 'index.php?rosa_inquiry_reference=$matches[1]', 'top');
    }

    public static function url(string $locale, string $reference): string
    {
        return home_url(($locale === 'ar' ? '/ar' : '') . '/verify-inquiry/' . ($reference === '' ? '' : $reference . '/'));
    }

    public static function receipt(): ?array
    {
        return self::$receipt;
    }

    private static function contactUrl(string $locale): string
    {
        return home_url($locale === 'ar' ? '/ar/contact/' : '/contact/');
    }

    private static function path(string $url): string
    {
        return (string) wp_parse_url($url, PHP_URL_PATH);
    }

    private static function protect(): void
    {
        if (! defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
        nocache_headers();
        header('Cache-Control: no-store, private, max-age=0');
        header('Referrer-Policy: no-referrer');
    }

    private static function cookie(string $name, string $value, int $expires, string $path): bool
    {
        return setcookie($name, $value, [
            'expires' => $expires,
            'path' => $path,
            'secure' => wp_parse_url(home_url('/'), PHP_URL_SCHEME) === 'https',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private static function cookieValue(string $name): string
    {
        $value = $_COOKIE[$name] ?? '';
        return is_string($value) && preg_match('/\A[a-f0-9]{64}\z/', $value) ? $value : '';
    }

    public static function route(): void
    {
        $path = self::path((string) ($_SERVER['REQUEST_URI'] ?? ''));
        $method = (string) ($_SERVER['REQUEST_METHOD'] ?? '');
        foreach (['en', 'ar'] as $locale) {
            $contactPath = self::path(self::contactUrl($locale));
            $quotePath = self::path(home_url($locale === 'ar' ? '/ar/quote-request/' : '/quote-request/'));
            if (rtrim($path, '/') === rtrim($quotePath, '/') || rtrim($path, '/') === rtrim($contactPath, '/')) {
                self::protect();
            }

            $returnReference = $_GET[self::RETURN_QUERY] ?? '';
            if ($path === $contactPath && $method === 'GET' && is_string($returnReference)
                && preg_match('/\A[a-f0-9]{32}\z/', $returnReference)) {
                self::loadReceipt($returnReference, $locale, $path);
                return;
            }

            $prefix = self::path(self::url($locale, ''));
            $pattern = '~\A' . preg_quote($prefix, '~') . '([a-f0-9]{32})/?\z~';
            if (preg_match($pattern, $path, $match)) {
                self::verify($locale, $match[1], $method);
            }
        }
    }

    private static function loadReceipt(string $reference, string $locale, string $path): void
    {
        $cookie = self::RECEIPT_COOKIE_PREFIX . $reference;
        $receipt = self::cookieValue($cookie);
        if ($receipt === '' || ! Schema::ready() || ! VerificationService::secureOrigin()) {
            return;
        }
        try {
            self::$receipt = RequestStore::takeReceipt($reference, $receipt, $locale, time());
            self::cookie($cookie, '', time() - 3600, $path);
        } catch (\Throwable $error) {
            error_log('[Rosa inquiries] Could not read a confirmation receipt.');
        }
    }

    private static function verify(string $locale, string $reference, string $method): void
    {
        self::protect();
        header('X-Robots-Tag: noindex, nofollow, noarchive');
        header("Content-Security-Policy: default-src 'none'; style-src 'self'; font-src 'self'; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
        header('X-Content-Type-Options: nosniff');

        if ($method === 'HEAD') {
            status_header(204);
            exit;
        }
        if (! in_array($method, ['GET', 'POST'], true)) {
            header('Allow: GET, HEAD, POST');
            self::display($locale, 'invalid', '', '', 405);
        }

        $url = self::url($locale, $reference);
        $path = self::path($url);
        if (! VerificationService::enabled()) {
            self::display($locale, 'unavailable', $url, '', 503);
        }

        try {
            $retry = RateLimiter::commitRequest(RateLimiter::source(), time(), true);
            if ($retry > 0) {
                header('Retry-After: ' . $retry);
                self::display($locale, 'rate_limited', $url, '', 429);
            }

            if ($method === 'GET' && array_key_exists('token', $_GET)) {
                $token = is_string($_GET['token']) ? wp_unslash($_GET['token']) : '';
                $proof = VerificationService::inspect($reference, $token, time());
                if ($proof === null || $proof['locale'] !== $locale) {
                    self::display($locale, 'invalid', $url, '', 404);
                }
                if ($proof['state'] === 'expired') {
                    self::display($locale, 'expired', $url, '', 410, $proof['channel']);
                }
                $expires = in_array($proof['state'], ['verification_sending', 'pending_verification'], true)
                    ? $proof['expires_at'] : time() + 300;
                if (! self::cookie(self::PROOF_COOKIE, $token, $expires, $path)) {
                    self::display($locale, 'missing_proof', $url, '', 400);
                }
                wp_safe_redirect($url, 303);
                exit;
            }

            $token = self::cookieValue(self::PROOF_COOKIE);
            if ($token === '') {
                self::display($locale, 'missing_proof', $url, '', 400);
            }
            $proof = VerificationService::inspect($reference, $token, time());
            if ($proof === null || $proof['locale'] !== $locale) {
                self::display($locale, 'invalid', $url, '', 404);
            }

            $formProof = hash_hmac('sha256', $reference . ':' . $proof['expires_at'] . ':' . $token, wp_salt('nonce'));
            if ($method === 'POST') {
                $submittedProof = is_string($_POST['proof'] ?? null) ? wp_unslash($_POST['proof']) : '';
                if (! hash_equals($formProof, $submittedProof)) {
                    self::display($locale, 'invalid', $url, '', 403);
                }

                $result = VerificationService::confirm($reference, $token);
                if ($result['state'] === 'sent' && ! empty($result['receipt'])) {
                    $destination = self::contactUrl($result['locale']);
                    self::cookie(self::PROOF_COOKIE, '', time() - 3600, $path);
                    if (! self::cookie(self::RECEIPT_COOKIE_PREFIX . $reference, $result['receipt'], time() + 600, self::path($destination))) {
                        self::display($locale, 'sent', $url, '', 200);
                    }
                    wp_safe_redirect(add_query_arg(self::RETURN_QUERY, $reference, $destination), 303);
                    exit;
                }

                $status = in_array($result['state'], ['staff_failed', 'staff_delivery_unknown', 'unavailable'], true) ? 503 : 200;
                self::display($locale, $result['state'], $url, '', $status);
            }

            $status = $proof['state'] === 'expired' ? 410 : 200;
            self::display($locale, $proof['state'], $url, $formProof, $status, $proof['channel']);
        } catch (\Throwable $error) {
            self::display($locale, 'unavailable', $url, '', 503);
        }
    }

    private static function display(string $locale, string $state, string $action, string $formProof, int $status, string $channel = 'contact'): void
    {
        status_header($status);
        header('Content-Type: text/html; charset=UTF-8');
        $contactUrl = self::contactUrl($locale);
        $originalForm = $channel === 'quote'
            ? home_url($locale === 'ar' ? '/ar/quote-request/' : '/quote-request/')
            : $contactUrl;
        $template = get_stylesheet_directory() . '/page-templates/inquiry-verification.php';
        if (is_readable($template)) {
            include $template;
        } else {
            echo esc_html($locale === 'ar' ? 'صفحة التأكيد غير متاحة.' : 'The confirmation page is unavailable.');
        }
        exit;
    }
}
