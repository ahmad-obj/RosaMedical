# Install Rosa Contact and Quote Verification

Use `rosa-email-verification-1.0.1.zip` for this update. The ZIP contains only the Rosa Contact and Quote Verification plugin. To update an existing installation, upload the ZIP under **Plugins → Add New Plugin → Upload Plugin** and choose **Replace current with uploaded**. Keep the plugin active and confirm that **Require email verification** remains selected.

## 1. Install on staging

1. Use a staging copy of the **current live site** and take a backup before making the change. Record what the Contact and Quote forms look like on desktop and mobile.
2. In WordPress admin, go to **Plugins → Add New Plugin → Upload Plugin**. Select **`rosa-email-verification-1.0.1.zip`** as-is, choose **Install Now**, then **Activate**. The installed plugin file is `wp-content/plugins/rosa-email-verification/rosa-email-verification.php`.
3. Open **Settings → Rosa Email Verification**. The default **Standby** mode leaves the existing form behavior in effect while you configure the plugin.

## 2. Configure verification

1. In Cloudflare Turnstile, create a **Managed** widget for the staging hostname. Copy its site key and secret key into the plugin settings. Use a widget authorized for the production hostname when preparing the live site. Enter the secret directly in WordPress admin.
2. Confirm that WordPress uses the intended HTTPS home URL and that the existing mail transport can deliver to a controlled requester mailbox and the intended Rosa staff mailbox. The plugin uses the Rosa Business email first, then the configured quote recipient, then the WordPress admin email. For staging, set the Rosa Business email to a controlled test recipient.
3. Bypass the host and CDN page caches for the Contact and Quote routes in each language, the `/rosa-email-confirm/` and `/ar/rosa-email-confirm/` path prefixes, and the WordPress AJAX form requests. Bypass caching for Contact URLs with `rosa_email_verified` in the query string. If you use a Content Security Policy, let the form pages load the Turnstile script and frame from `challenges.cloudflare.com`. Ask the host to omit query strings from verification route access logs because the first link carries a private, short-lived token. If the site is behind a proxy, check that the server sees the actual visitor IP for rate limiting.
4. Choose **Require email verification**, save, and purge the affected caches. If WordPress rejects the setting, check HTTPS, the key format, the configured staff address, and that the current Rosa quote handler is active.

## 3. Test the entire flow

1. Open the Contact page in a private browser. Compare the fields, labels, button, and layout with the pre-update version. Submit using an email account you control. The verification popup should say which address was used.
2. Check the requester inbox, including spam. The verification email should arrive while the staff inbox is still empty. Open the link and stop at the confirmation page. Rosa should still receive nothing.
3. Click **Confirm and send**. Confirm the redirect to Contact and the success popup. Check that Rosa receives one message and the verified requester receives a CC of that same message, including the submitted details. The requester also remains the Reply-To address. Refresh the Contact page and reuse the link to confirm neither recipient gets a duplicate.
4. Repeat on the Quote page with a real selectable product and quantity. Use a different test email address or wait at least ten minutes because the address limit is shared across both forms. Verify the staff email has the expected product, configuration, and quantity. Repeat in Arabic if both locales are active.
5. Open Home, Products, and News and confirm they look as before. Test an expired link and a second submission during the cooldown. The default cap is one verification email per address per ten minutes, with additional daily and IP limits.
6. Apply the same plugin to production after staging passes. Configure the production widget, repeat the host checks, and perform a controlled smoke test after enabling verification.

## Pause or roll back

**Pause Contact and Quote email** stops submissions from sending mail while you investigate. Keep the plugin active in Pause if the old immediate mail behavior is unacceptable. **Standby** or deactivation restores the site's legacy submission behavior. Requests waiting for confirmation will need to be managed when you switch modes. The plugin does not remove its verification tables on deactivation.

The exact upload ZIP was tested on a local WordPress restore with the older Rosa forms. The Contact and Quote form HTML matched before and after, apart from nonce values. Local mail capture and a simulated Turnstile challenge were used. Staging must confirm compatibility with the current live files, real Turnstile, and public mailbox delivery.
