<?php

declare(strict_types=1);

namespace RosaMedical\EmailVerification;

final class Settings
{
    private const OPTION = 'rosa_email_verification_settings';
    private const PAGE = 'rosa-email-verification';

    public static function value(string $key, string $default = ''): string
    {
        $settings = get_option(self::OPTION, []);
        return is_string($settings[$key] ?? null) ? $settings[$key] : $default;
    }

    public static function register(): void
    {
        add_action('admin_menu', static function (): void {
            add_options_page('Rosa Bot Check', 'Rosa Bot Check', 'manage_options', self::PAGE, [self::class, 'render']);
        });
        add_action('admin_post_rosa_save_email_verification', [self::class, 'save']);
    }

    public static function save(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die('You do not have permission to change the bot check.', '', ['response' => 403]);
        }
        check_admin_referer('rosa_save_email_verification');
        $read = static fn (string $name): string => is_string($_POST[$name] ?? null)
            ? trim(wp_unslash($_POST[$name])) : '';
        $mode = $read('mode');
        $site = $read('site_key');
        $secret = $read('secret_key') ?: self::value('secret_key');
        $keysValid = preg_match('/\A[A-Za-z0-9_-]{1,255}\z/', $site)
            && preg_match('/\A[A-Za-z0-9_-]{1,255}\z/', $secret);
        $valid = in_array($mode, ['verify', 'paused'], true)
            && ($mode !== 'verify' || ($keysValid && VerificationService::secureOrigin() && Schema::ready()
                && InquiryMailer::recipient() !== '' && function_exists('rosa_quote_submission_canonical_item')
                && function_exists('rosa_quote_submission_message')))
            && ($site === '' || preg_match('/\A[A-Za-z0-9_-]{1,255}\z/', $site))
            && ($secret === '' || preg_match('/\A[A-Za-z0-9_-]{1,255}\z/', $secret));
        if ($valid) {
            update_option(self::OPTION, ['mode' => $mode, 'site_key' => $site, 'secret_key' => $secret], false);
        }
        wp_safe_redirect(add_query_arg(['page' => self::PAGE, 'rosa_saved' => $valid ? '1' : '0'], admin_url('options-general.php')));
        exit;
    }

    public static function render(): void
    {
        if (! current_user_can('manage_options')) {
            return;
        }
        $mode = VerificationService::mode() === 'verify' ? 'verify' : 'paused';
        ?>
        <div class="wrap">
            <h1>Rosa Bot Check</h1>
            <?php if (($_GET['rosa_saved'] ?? '') === '1') : ?>
                <div class="notice notice-success"><p>Settings saved.</p></div>
            <?php elseif (($_GET['rosa_saved'] ?? '') === '0') : ?>
                <div class="notice notice-error"><p>Settings could not be saved. Verification requires HTTPS, valid key formats, a staff recipient, the inquiry tables, and the existing Rosa quote handler.</p></div>
            <?php endif; ?>
            <p>Both email forms run a bot check before sending. Select Pause to temporarily stop Contact and Quote email.</p>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="rosa_save_email_verification">
                <?php wp_nonce_field('rosa_save_email_verification'); ?>
                <table class="form-table">
                    <tr><th scope="row"><label for="rosa-email-mode">Mode</label></th><td>
                        <select id="rosa-email-mode" name="mode">
                            <option value="verify" <?php selected($mode, 'verify'); ?>>Require bot check</option>
                            <option value="paused" <?php selected($mode, 'paused'); ?>>Pause Contact and Quote email</option>
                        </select>
                    </td></tr>
                    <tr><th scope="row"><label for="rosa-email-site">Turnstile site key</label></th><td>
                        <input id="rosa-email-site" type="text" name="site_key" class="regular-text" value="<?php echo esc_attr(self::value('site_key')); ?>">
                    </td></tr>
                    <tr><th scope="row"><label for="rosa-email-secret">Turnstile secret key</label></th><td>
                        <input id="rosa-email-secret" type="password" name="secret_key" class="regular-text" autocomplete="new-password">
                        <?php if (self::value('secret_key') !== '') : ?><p class="description">A secret is saved. Leave this field blank to keep it.</p><?php endif; ?>
                    </td></tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}
