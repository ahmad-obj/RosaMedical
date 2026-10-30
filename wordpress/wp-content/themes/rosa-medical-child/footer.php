<?php
if (! defined('ABSPATH')) { exit; }
$locale = function_exists('rosa_preview_locale') ? rosa_preview_locale() : 'en';
$address = rosa_preview_business_value('address', $locale);
$phone = rosa_theme_business_value('phone');
$email = rosa_theme_business_value('email');
$shopPath = $locale === 'ar' ? '/ar/shop/' : '/shop/';
$logoId = function_exists('rosa_preview_media_id') ? rosa_preview_media_id('logo') : 0;
$footerLogoAlt = $locale === 'ar' ? 'شعار روسا الطبية' : 'Rosa Medical logo';
$copyrightBrand = $locale === 'ar' ? 'روسا الطبية' : 'ROSA Medical';
$content = static fn(string $key, string $en, string $ar): string => rosa_preview_content('site', $key, $locale, $locale === 'ar' ? $ar : $en);
$isArabic = $locale === 'ar';
$homePath = $isArabic ? '/ar/' : '/';
$aboutPath = $isArabic ? '/ar/about/' : '/about/';
$contactPath = $isArabic ? '/ar/contact/' : '/contact/';
$newsPath = $isArabic ? '/ar/news/' : '/news/';
$quotePath = $isArabic ? '/ar/quote-request/' : '/quote-request/';
$socialLinks = rosa_preview_social_links();
?>
</main>
<footer class="rosa-preview-footer" data-rosa-preview-footer>
    <div class="rosa-preview-rail rosa-preview-footer__grid">
        <section class="rosa-preview-footer__column rosa-preview-footer__about">
            <a class="rosa-preview-footer__brand" href="<?php echo esc_url(home_url($homePath)); ?>" aria-label="<?php echo esc_attr($copyrightBrand); ?>">
                <?php if ($logoId > 0) : ?><?php echo wp_get_attachment_image($logoId, 'full', false, ['class' => 'rosa-preview-footer__brand-logo', 'alt' => $footerLogoAlt]); ?><?php else : ?><?php echo esc_html($copyrightBrand); ?><?php endif; ?>
            </a>
            <p class="rosa-preview-footer__description"><?php echo esc_html($content('footer_description', 'Medical and surgical instruments with clear catalogue and quotation support.', 'أدوات طبية وجراحية مع دعم واضح للكتالوج وطلبات عروض الأسعار.')); ?></p>
        </section>
        <nav class="rosa-preview-footer__column rosa-preview-footer__nav" aria-label="<?php echo esc_attr($isArabic ? 'روابط روسا الطبية' : 'Rosa Medical links'); ?>">
            <h2><?php echo esc_html($isArabic ? 'استكشف' : 'Explore'); ?></h2>
            <a href="<?php echo esc_url(home_url($homePath)); ?>"><?php echo esc_html($isArabic ? 'الرئيسية' : 'Home'); ?></a>
            <a href="<?php echo esc_url(home_url($aboutPath)); ?>"><?php echo esc_html($content('footer_about_label', 'About us', 'من نحن')); ?></a>
            <a href="<?php echo esc_url(home_url($shopPath)); ?>"><?php echo esc_html($content('footer_products_label', 'Products', 'المنتجات')); ?></a>
            <a href="<?php echo esc_url(home_url($newsPath)); ?>"><?php echo esc_html($isArabic ? 'الأخبار' : 'News'); ?></a>
        </nav>
        <nav class="rosa-preview-footer__column rosa-preview-footer__nav" aria-label="<?php echo esc_attr($isArabic ? 'المساعدة والتواصل' : 'Help and contact'); ?>">
            <h2><?php echo esc_html($isArabic ? 'المساعدة' : 'Help'); ?></h2>
            <a href="<?php echo esc_url(home_url($contactPath)); ?>"><?php echo esc_html($content('footer_contact_label', 'Contact us', 'اتصل بنا')); ?></a>
            <a class="rosa-preview-footer__quote-link" href="<?php echo esc_url(home_url($quotePath)); ?>"><?php echo esc_html($isArabic ? 'اطلب عرض سعر' : 'Request a Quote'); ?><span aria-hidden="true">→</span></a>
        </nav>
        <section class="rosa-preview-footer__column rosa-preview-footer__contact">
            <h2><?php echo esc_html($content('footer_touch_heading', 'Get in touch', 'تواصل معنا')); ?></h2>
            <?php if ($address !== '') : ?><p class="rosa-preview-footer__address"><svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="M12 21s7-6.2 7-12A7 7 0 0 0 5 9c0 5.8 7 12 7 12Zm0-9.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z"/></svg><span><?php echo esc_html($address); ?></span></p><?php endif; ?>
            <?php if ($phone !== '') : ?><a href="tel:<?php echo esc_attr((string) preg_replace('/[^0-9+]/', '', $phone)); ?>"><svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="M6.6 3.5 9.2 3a1.6 1.6 0 0 1 1.8 1.1l1.1 3.4a1.6 1.6 0 0 1-.6 1.8l-1.8 1.3a15 15 0 0 0 3.7 3.7l1.3-1.8a1.6 1.6 0 0 1 1.8-.6l3.4 1.1a1.6 1.6 0 0 1 1.1 1.8l-.5 2.6a2.1 2.1 0 0 1-2.1 1.7C10.1 19.1 4.9 13.9 4.9 5.6A2.1 2.1 0 0 1 6.6 3.5Z"/></svg><bdi dir="ltr"><?php echo esc_html($phone); ?></bdi></a><?php endif; ?>
            <?php if ($email !== '') : ?><a class="rosa-preview-footer__contact-link rosa-preview-footer__email-link" href="mailto:<?php echo esc_attr($email); ?>"><svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="M3 6.5 12 13l9-6.5M4.5 5h15A1.5 1.5 0 0 1 21 6.5v11a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 17.5v-11A1.5 1.5 0 0 1 4.5 5Z"/></svg><bdi dir="ltr"><?php echo esc_html($email); ?></bdi></a><?php endif; ?>
            <div class="rosa-preview-footer__social" aria-label="<?php echo esc_attr($isArabic ? 'روابط التواصل الاجتماعي' : 'Social media links'); ?>">
                <span class="rosa-preview-footer__social-label"><?php echo esc_html($isArabic ? 'تابع روسا الطبية' : 'Follow Rosa Medical'); ?></span>
                <div class="rosa-preview-footer__social-links">
                    <?php foreach ($socialLinks as $social) : ?>
                        <a href="<?php echo esc_url($social['href']); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr($social['label']); ?>" data-social-network="<?php echo esc_attr(strtolower($social['label'])); ?>">
                            <?php if ($social['label'] === 'Instagram') : ?><svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><rect x="3.5" y="3.5" width="17" height="17" rx="4"/><circle cx="12" cy="12" r="4"/><circle cx="17.4" cy="6.7" r=".85" fill="currentColor" stroke="none"/></svg><?php elseif ($social['label'] === 'Facebook') : ?><svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="M13.6 21v-8h2.7l.4-3h-3.1V8.1c0-.9.3-1.6 1.7-1.6h1.8V3.8c-.3 0-1.3-.1-2.4-.1-2.4 0-4 1.5-4 4.1V10H8v3h2.7v8h2.9Z" fill="currentColor" stroke="none"/></svg><?php elseif ($social['label'] === 'LinkedIn') : ?><svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><rect x="3" y="3" width="18" height="18" rx="2" fill="currentColor" stroke="none"/><path d="M7.2 10v7m0-9.6v.1M11 17v-7m0 3c0-1.3.8-2.3 2.1-2.3 1.4 0 2.1.9 2.1 2.4V17" fill="none" stroke="#fff" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/></svg><?php else : ?><svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="m5 4 14 16M19 4 5 20"/></svg><?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    </div>
    <div class="rosa-preview-rail rosa-preview-footer__bottom"><span>© <?php echo esc_html((string) wp_date('Y')); ?> <?php echo esc_html($copyrightBrand); ?></span><span><?php echo esc_html($content('footer_bottom_location', 'Riyadh, Saudi Arabia', 'الرياض، المملكة العربية السعودية')); ?></span></div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
