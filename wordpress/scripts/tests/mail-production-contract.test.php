<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$mailConfig = $root . '/wp-content/themes/rosa-medical-child/inc/mail-config.php';
$quoteRequest = $root . '/wp-content/themes/rosa-medical-child/inc/quote-request.php';
$mailerFile = $root . '/wp-content/plugins/rosa-medical-core/src/Inquiry/InquiryMailer.php';
$contactRequest = $root . '/wp-content/themes/rosa-medical-child/inc/contact-request.php';
$functions = $root . '/wp-content/themes/rosa-medical-child/functions.php';
$export = $root . '/scripts/hostinger-export.sh';
$runbook = dirname(__DIR__, 3) . '/docs/runbooks/hostinger-wordpress-migration.md';

foreach ([$mailConfig, $quoteRequest, $mailerFile, $contactRequest, $functions, $export, $runbook] as $file) {
    if (! is_readable($file)) {
        fwrite(STDERR, "Missing required file: {$file}\n");
        exit(1);
    }
}

$assert = static function (bool $condition, string $message): void {
    if (! $condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
};

$mail = file_get_contents($mailConfig);
$quote = file_get_contents($quoteRequest);
$mailer = file_get_contents($mailerFile);
$contact = file_get_contents($contactRequest);
$theme = file_get_contents($functions);
$exportSource = file_get_contents($export);
$docs = file_get_contents($runbook);

$assert(str_contains($theme, "require_once __DIR__ . '/inc/mail-config.php';"), 'theme must load the production mail configuration');
$assert(str_contains($mail, "add_action('phpmailer_init', 'rosa_mail_configure_phpmailer');"), 'SMTP must configure WordPress PHPMailer through phpmailer_init');
$assert(str_contains($mail, "add_filter('wp_mail_from'"), 'mail must force a domain-safe sender address');
$assert(str_contains($mail, "add_action('wp_mail_failed'"), 'mail failures must be observable without logging customer content');
$assert(str_contains($mail, 'CHANGE_ME_'), 'SMTP must remain disabled until a real production password is supplied');
$assert(str_contains($mail, "'smtp.gmail.com'"), 'mail adapter fallback must align with the packaged Gmail transport');
$assert(str_contains($mailer, 'ROSA_QUOTE_RECIPIENT'), 'verified inquiry mail must retain the configured recipient fallback');
$assert(str_contains($mailer, 'X-Rosa-Quote-Locale') && str_contains($mailer, 'X-Rosa-Contact-Locale'), 'staff mail must carry a locale header');
$assert(str_contains($mailer, 'Reply-To: ') && ! str_contains($mailer, 'Cc:'), 'reply to the verified requester without mailing a copy');
$assert(! str_contains($quote, 'wp_mail(') && ! str_contains($contact, 'wp_mail('), 'theme form adapters must never deliver mail directly');
$assert(str_contains($quote, "VerificationService::start('quote'") && str_contains($contact, "VerificationService::start('contact'"), 'both forms must go through the verification service');
$assert(str_contains($exportSource, 'smtp.gmail.com'), 'Hostinger export must provide the Gmail SMTP host default');
$assert(str_contains($exportSource, 'ROSA_SMTP_PORT:-587') && str_contains($exportSource, 'ROSA_SMTP_SECURE:-tls'), 'Gmail export must default to authenticated TLS on port 587');
$assert(str_contains($exportSource, 'CHANGE_ME_GMAIL_ADDRESS'), 'Gmail address must remain an explicit post-upload placeholder');
$assert(str_contains($exportSource, 'CHANGE_ME_GMAIL_APP_PASSWORD'), 'Gmail app password must remain an explicit post-upload placeholder');
$assert(str_contains($exportSource, "smtp_password='CHANGE_ME_GMAIL_APP_PASSWORD'"), 'exporter must never package an SMTP password from its environment');
$assert(str_contains($exportSource, 'ROSA_SMTP_PASSWORD'), 'Hostinger export must carry an explicit SMTP password placeholder');
$assert(str_contains($docs, 'smtp.gmail.com') && str_contains($docs, 'Google App Password'), 'Hostinger runbook must document Gmail SMTP and app-password setup');
$assert(str_contains($docs, 'ROSA_SMTP_USERNAME') && str_contains($docs, 'CHANGE_ME_GMAIL_ADDRESS'), 'Hostinger runbook must document the Gmail username placeholder');
$assert(str_contains($docs, 'ROSA_SMTP_PASSWORD'), 'Hostinger runbook must document the one required secret');

fwrite(STDOUT, "PASS: production quotation mail transport, sender safety, recipient validation and Gmail SMTP handoff contract\n");
