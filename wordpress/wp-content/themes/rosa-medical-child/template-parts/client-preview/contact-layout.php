<?php
if (! defined('ABSPATH')) { exit; }
$sectionArgs = isset($args) && is_array($args) ? $args : [];
$locale = (string) ($sectionArgs['locale'] ?? rosa_preview_locale());
$content = isset($sectionArgs['content']) && is_array($sectionArgs['content']) ? $sectionArgs['content'] : [];
$c = static function (string $key, string $en, string $ar) use ($content, $locale): string {
    if (array_key_exists($key, $content) && is_scalar($content[$key])) {
        $value = trim((string) $content[$key]);
        if ($value !== '') {
            return $value;
        }
    }
    return rosa_preview_content('contact', $key, $locale, $locale === 'ar' ? $ar : $en);
};
$address = rosa_preview_business_value('address', $locale);
$phone = rosa_theme_business_value('phone');
$email = rosa_theme_business_value('email');

$conversationEyebrow = $c('conversation_eyebrow', 'GET IN TOUCH', 'تواصل معنا');
$conversationTitle = $c('conversation_title', 'Let’s start talking about your requirements.', 'لنبدأ الحديث عن احتياجك.');
$formTitle = $c('form_title', 'Send us a message', 'أرسل لنا رسالة');
$sendLabel = $c('send_email', 'Send Message', 'إرسال الرسالة');

// Existing Elementor documents may still contain the historical defaults.
// Preserve real client edits, but translate only those untouched old defaults
// to the approved live Contact wording.
if ($formTitle === 'Share your requirements' || $formTitle === 'شارك متطلباتك') {
    $formTitle = $locale === 'ar' ? 'أرسل لنا رسالة' : 'Send us a message';
}
if ($sendLabel === 'Send by email' || $sendLabel === 'إرسال عبر البريد الإلكتروني') {
    $sendLabel = $locale === 'ar' ? 'إرسال الرسالة' : 'Send Message';
}

$nameLabel = $c('field_name', 'Name', 'الاسم');
$phoneLabel = $c('field_phone', 'Phone', 'الهاتف');
$subjectLabel = $c('field_subject', 'Subject', 'الموضوع');
$emailFieldLabel = $c('field_email', 'Email', 'البريد الإلكتروني');
$messageLabel = $c('field_message', 'Message', 'الرسالة');
$socialLinks = rosa_preview_social_links();
?>
<section class="rosa-preview-contact" data-preview-contact-layout id="inquiry">
    <div class="rosa-preview-rail">
        <div class="rosa-preview-contact__cards">
            <article class="rosa-preview-contact__card rosa-preview-contact__conversation-card">
                <p class="rosa-preview-eyebrow"><?php echo esc_html($conversationEyebrow); ?></p>
                <h2><?php echo esc_html($conversationTitle); ?></h2>

                <div class="rosa-preview-contact__channels">
                    <article class="rosa-preview-contact__channel" data-preview-contact-location>
                        <span class="rosa-preview-contact__channel-number">01</span>
                        <div>
                            <span class="rosa-preview-contact__channel-label"><?php echo esc_html($c('location_label', 'Location', 'الموقع')); ?></span>
                            <strong><?php echo esc_html($address); ?></strong>
                        </div>
                    </article>
                    <article class="rosa-preview-contact__channel" data-preview-contact-phone>
                        <span class="rosa-preview-contact__channel-number">02</span>
                        <div>
                            <span class="rosa-preview-contact__channel-label"><?php echo esc_html($c('phone_label', 'Call us', 'اتصل بنا')); ?></span>
                            <?php if ($phone !== '') : ?>
                                <a href="tel:<?php echo esc_attr((string) preg_replace('/[^0-9+]/', '', $phone)); ?>"><bdi dir="ltr"><?php echo esc_html($phone); ?></bdi></a>
                            <?php endif; ?>
                        </div>
                    </article>
                    <article class="rosa-preview-contact__channel" data-preview-contact-email>
                        <span class="rosa-preview-contact__channel-number">03</span>
                        <div>
                            <span class="rosa-preview-contact__channel-label"><?php echo esc_html($c('email_label', 'Email us', 'البريد الإلكتروني')); ?></span>
                            <?php if ($email !== '') : ?>
                                <a href="mailto:<?php echo esc_attr($email); ?>"><bdi dir="ltr"><?php echo esc_html($email); ?></bdi></a>
                            <?php endif; ?>
                        </div>
                    </article>
                </div>
                <div class="rosa-preview-contact__social" aria-label="<?php echo esc_attr($locale === 'ar' ? 'روابط التواصل الاجتماعي' : 'Social media links'); ?>">
                    <span class="rosa-preview-contact__social-label"><?php echo esc_html($locale === 'ar' ? 'تابع روسا الطبية' : 'Follow Rosa Medical'); ?></span>
                    <div class="rosa-preview-contact__social-links">
                        <?php foreach ($socialLinks as $social) : ?>
                            <a class="rosa-preview-contact__social-link" href="<?php echo esc_url($social['href']); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr($social['label']); ?>" data-social-network="<?php echo esc_attr(strtolower($social['label'])); ?>">
                                <?php if ($social['label'] === 'Instagram') : ?><svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><rect x="3.5" y="3.5" width="17" height="17" rx="4"/><circle cx="12" cy="12" r="4"/><circle cx="17.4" cy="6.7" r=".85" fill="currentColor" stroke="none"/></svg><?php elseif ($social['label'] === 'Facebook') : ?><svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="M13.6 21v-8h2.7l.4-3h-3.1V8.1c0-.9.3-1.6 1.7-1.6h1.8V3.8c-.3 0-1.3-.1-2.4-.1-2.4 0-4 1.5-4 4.1V10H8v3h2.7v8h2.9Z" fill="currentColor" stroke="none"/></svg><?php elseif ($social['label'] === 'LinkedIn') : ?><svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><rect x="3" y="3" width="18" height="18" rx="2" fill="currentColor" stroke="none"/><path d="M7.2 10v7m0-9.6v.1M11 17v-7m0 3c0-1.3.8-2.3 2.1-2.3 1.4 0 2.1.9 2.1 2.4V17" fill="none" stroke="#fff" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/></svg><?php else : ?><svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="m5 4 14 16M19 4 5 20"/></svg><?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </article>

            <article class="rosa-preview-contact__card rosa-preview-contact__message-card">
                <h2><?php echo esc_html($formTitle); ?></h2>
                <form class="rosa-preview-contact-form" method="post"
                    action="<?php echo esc_url(admin_url('admin-ajax.php?action=rosa_submit_contact_request')); ?>"
                    data-preview-contact-form data-rosa-contact-form data-locale="<?php echo esc_attr($locale); ?>">
                    <input type="hidden" name="nonce" value="<?php echo esc_attr(wp_create_nonce('rosa_contact_submission')); ?>">
                    <label class="rosa-inquiry-trap" aria-hidden="true">Website<input name="website" type="text" tabindex="-1" autocomplete="off"></label>
                    <label><?php echo esc_html($nameLabel); ?><input type="text" name="name" required maxlength="160" autocomplete="name" placeholder="<?php echo esc_attr($nameLabel); ?>"></label>
                    <label><?php echo esc_html($phoneLabel); ?><input type="tel" name="phone" maxlength="80" autocomplete="tel" dir="ltr" placeholder="<?php echo esc_attr($phoneLabel); ?>"></label>
                    <label><?php echo esc_html($subjectLabel); ?><input type="text" name="subject" maxlength="160" placeholder="<?php echo esc_attr($subjectLabel); ?>"></label>
                    <label><?php echo esc_html($emailFieldLabel); ?><input type="email" name="email" required maxlength="254" autocomplete="email" dir="ltr" placeholder="<?php echo esc_attr($emailFieldLabel); ?>"></label>
                    <label><?php echo esc_html($messageLabel); ?><textarea name="message" required maxlength="4000" rows="5" placeholder="<?php echo esc_attr($messageLabel); ?>"></textarea></label>
                    <?php rosa_inquiry_widget('contact', $locale); ?>
                    <button type="submit" class="rosa-preview-button rosa-preview-button--accent"><?php echo esc_html($sendLabel); ?></button>
                    <p class="rosa-contact-status rosa-inquiry-status" data-rosa-contact-status role="status" aria-live="polite" aria-atomic="true"></p>
                </form>
                <?php get_template_part('template-parts/client-preview/inquiry-feedback', null, ['locale' => $locale, 'channel' => 'contact']); ?>
            </article>
        </div>
    </div>
</section>
