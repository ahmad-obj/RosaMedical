# WordPress inquiry email verification

The Contact and Quote forms save a pending request, send a verification link to the requester, and send the saved contents to Rosa only after **Confirm and send**. Manual email and WhatsApp links remain available.

## Install on staging

1. Back up and stage a copy of the existing site. This is a file overlay for the existing Rosa Medical Core plugin and Rosa child theme. Extract it at the WordPress root, where `wp-content` already exists. It adds two prefixed InnoDB tables and a WordPress schema option. It does not import products, replace the database, or reseed Elementor.
2. Before the overlay, pause the website send paths if they are under abuse. On the old build, use a targeted host rule or remove the old mail handlers under a controlled maintenance window. Scope an edge rule to `rosa_submit_contact_request` and `rosa_submit_quote_request` without blocking all WordPress AJAX traffic. If the rule applies only to query parameters, also verify that the old handlers cannot still be reached through form-encoded POST actions. The new Core dispatch owns these actions and stops on rejection before a standard-priority legacy callback can execute. Inventory any other active form plugins, widgets, endpoints, old copies, and custom callbacks on staging. Remove any independent path that still sends before verification.
3. Keep the new forms paused while checking the setup. Add the following to `wp-config.php` or set equivalent server configuration before WordPress loads. Leave existing SMTP constants and `ROSA_QUOTE_RECIPIENT` in place. Put real key values only in the hosting configuration.

   ```php
   define('ROSA_INQUIRY_MODE', 'paused');
   define('ROSA_INQUIRY_TURNSTILE_SITE_KEY', 'YOUR_TURNSTILE_SITE_KEY');
   define('ROSA_INQUIRY_TURNSTILE_SECRET_KEY', 'YOUR_TURNSTILE_SECRET_KEY');
   // Optional site-wide cap on verification attempts per rolling hour.
   define('ROSA_INQUIRY_VERIFICATION_LIMIT', 60);
   ```

4. As a WordPress administrator, load a non-AJAX dashboard screen once, or run `wp rosa-inquiries install`. Confirm that both tables exist and use InnoDB. The install command also registers the hourly data cleanup and refreshes the rewrite rules. Confirm `wp cron event list --hook=rosa_inquiries_cleanup` lists the event. If WordPress cron is disabled, configure your host's scheduler to run due WordPress cron events regularly.
5. Verify the configured WordPress home URL is the correct HTTPS origin, and WordPress recognizes the HTTPS request. Match the Turnstile widget host to that origin. Allow Cloudflare's widget script and frame on the two form pages if the site uses a Content Security Policy. The verification page itself needs only first-party CSS.
6. Verify PHP sees the real visitor IP on staging. Prefer having the trusted front end set `REMOTE_ADDR` correctly. An installation whose immediate reverse proxy overwrites `CF-Connecting-IP` may set `ROSA_INQUIRY_TRUSTED_PROXIES` to an array of exact immediate proxy IPs. Keep the origin inaccessible to untrusted clients if using that forwarded header. Leave the array unset in other setups. Compare two controlled sources before enabling the forms, and test a shared network.
7. Exclude `/contact/`, `/ar/contact/`, `/quote-request/`, `/ar/quote-request/`, both `/verify-inquiry/` path prefixes, and these WordPress AJAX actions from Hostinger/LiteSpeed and CDN page caching. Purge any existing cached pages and Elementor render cache on rollout. Redact query strings for verification URLs in access, proxy, monitoring, and error logs. Keep mail link tracking disabled for these emails. Although WordPress immediately redirects to a clean URL, the first HTTPS request carries the secret. Check the host's actual logs before enabling the flows.
8. Enable `ROSA_INQUIRY_MODE` as `verify` on staging and remove the temporary route block there. Set a controlled staging recipient in Rosa Business settings. Submit both forms in English and Arabic using controlled Gmail and Outlook or Microsoft 365 mailboxes. Check arrival, spam folders, link behavior, and the exact staff recipient and Reply-To. Opening, scanning, or refreshing the link before POST must send zero staff emails. A repeated confirmation must result in one staff email total. Verify that a forged return marker cannot show the confirmation popup. Verify the older application code or client assets cannot bypass the gate.
9. After staging acceptance and release approval, install the same overlay on production while paused. Confirm the effective staff recipient in Rosa Business settings. The expected client mailbox is `info@rosamedical.org`. If Business email is unset, WordPress uses `ROSA_QUOTE_RECIPIENT` and then its configured admin email. Enable verification after the host settings, recipient, and controlled smoke check pass.

Configure SMTP with a sender authorized by the provider. A successful WordPress mail call means the transport accepted the message. Check the recipient inbox and provider delivery logs as well.

## Pause and recover

- Set `ROSA_INQUIRY_MODE` to `paused` to pause verification and staff mail from both forms immediately. Purge relevant cache entries. A quote can still prepare a manual WhatsApp message. Direct Contact details remain available.
- Keep the pending tables during rollback. Restoring an older version of the code can restore its immediate mail behavior. Before any such downgrade, block or disable the old email actions so neither guest nor authenticated requests can reach them.
- Use `wp rosa-inquiries status <reference>` to read the state and timestamp without printing personal information. Compare a failed or uncertain send with provider logs privately. There is no automatic retry after staff delivery becomes uncertain. After establishing that the original was rejected or never sent, coordinate a new request with the customer through the normal verified flow.
- Do not export pending tables into public handoff files. The hourly cleanup removes expired payloads, failed or uncertain payloads after their retention period, spent receipt data, old metadata, and expired rate records.

## Reproduce the local checks

Use an isolated Docker WordPress with a loopback home URL, English and Arabic Contact pages, and seeded WooCommerce variations. Add a Mailpit container with service name `mail`. Mount `wordpress/scripts/tests/fixtures/inquiry-local-mail.php` as a WordPress MU plugin, and set `WP_ENVIRONMENT_TYPE=local` and `ROSA_INQUIRY_TEST_FIXTURE=1` in the WordPress and WP-CLI containers. That fixture uses a simulated Turnstile response and sends only to reserved `example.test` addresses through Mailpit. Keep it out of all site upload files.

Run `wp rosa-inquiries install`, then use WP-CLI to require `inquiry-verification-runtime.test.php` with `wp eval`. Pass the test file's container path to `require`. Run `node wordpress/scripts/tests/client-handoff-inquiry-verification.test.mjs <wordpress-url> <mailpit-url>` from the repository for the four browser flows. Use a fresh test database or wait out the shared IP limit before repeating the mail suite. Use the staging procedure above for live Turnstile and public mailbox delivery.

## Default limits

| Scope | Limit |
| --- | --- |
| One mailbox across both forms | One per 10 minutes, three per rolling day |
| One IPv4 address or IPv6 /64 across both forms | Five per 15 minutes, 20 per rolling day |
| All verification email attempts | 60 per rolling hour |
| Verification link | 30 minutes, one staff-send claim |

Do not raise the site-wide cap without checking the authenticated sender's quotas and leaving room for staff notifications.
