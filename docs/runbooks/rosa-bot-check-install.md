# Install Rosa Contact and Quote Bot Check

1. On a staging copy of the current Rosa site, go to **Plugins → Add New Plugin → Upload Plugin**. Upload `rosa-bot-check-2.0.0.zip` and choose **Replace current with uploaded**. It uses the existing Rosa verification plugin folder and WordPress settings. Keep the plugin active.
2. Open **Settings → Rosa Bot Check** and confirm **Require bot check** is selected. Keep the configured Turnstile keys for their authorized hostname. Use a separate Managed widget for staging if the production widget is restricted to the live hostname.
3. Purge any page cache for Contact and Quote in both languages. Exclude the form submission and nonce endpoints from caching. Confirm WordPress sees the visitor IP. If it sits behind a proxy, configure `ROSA_INQUIRY_TRUSTED_PROXIES` only for immediate proxies that overwrite the visitor-IP header.
4. Submit Contact and Quote with a controlled test address on staging. Look for **Checking for bots**, then the send confirmation. Verify Rosa receives one message with the requester as Reply-To and an empty CC. Use a real quote item to check that the selected item and quantity arrive. Repeat in Arabic if enabled.
5. Replace the same plugin on production once staging passes, then purge the affected page caches and repeat a controlled test.

The default limits are 15 attempts per visitor IP in five minutes, five mail attempts per IP in 15 minutes, 20 per IP in 24 hours, and 60 across the site per hour. Contact and Quote share the limits. A previously claimed submission cannot send a second email. Missing keys or a failed bot check stop the mail send.

**Pause Contact and Quote email** stops email submissions while the plugin remains active. The saved `rosa-email-verification-1.0.1.zip` restores the email-confirmation flow if needed. Keep it offline as a rollback copy. Confirmation links issued by version 1.0.1 require that version and expire after 30 minutes.
