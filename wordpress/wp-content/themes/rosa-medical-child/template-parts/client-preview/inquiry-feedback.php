<?php
if (! defined('ABSPATH')) {
    exit;
}

$locale = ($args['locale'] ?? '') === 'ar' ? 'ar' : 'en';
$channel = ($args['channel'] ?? '') === 'quote' ? 'quote' : 'contact';
$receipt = isset($args['receipt']) && is_array($args['receipt']) ? $args['receipt'] : null;
$ar = $locale === 'ar';
$titleId = wp_unique_id('rosa-inquiry-title-');
if ($receipt !== null) :
    $sentQuote = $receipt['channel'] === 'quote';
    $sentTitle = $ar
        ? ($sentQuote ? 'تم إرسال طلب عرض السعر' : 'تم إرسال رسالتك')
        : ($sentQuote ? 'Your quote request has been sent' : 'Your message has been sent');
    $sentBody = $ar ? 'تم التحقق من بريدك الإلكتروني وإرسال طلبك إلى روسا.' : 'Your email is verified. We’ve sent your request to Rosa.';
    ?>
    <div class="rosa-inquiry-success" data-rosa-inquiry-receipt="<?php echo esc_attr($receipt['reference']); ?>" data-channel="<?php echo esc_attr($receipt['channel']); ?>">
        <p class="rosa-inquiry-inline" role="status"><?php echo esc_html($sentTitle); ?></p>
        <dialog class="rosa-inquiry-dialog" aria-labelledby="<?php echo esc_attr($titleId); ?>">
            <h2 id="<?php echo esc_attr($titleId); ?>"><?php echo esc_html($sentTitle); ?></h2>
            <p><?php echo esc_html($sentBody); ?></p>
            <div class="rosa-inquiry-actions">
                <button type="button" class="rosa-preview-button rosa-preview-button--accent" data-inquiry-close><?php echo $ar ? 'تم' : 'Done'; ?></button>
                <?php if ($sentQuote) : ?>
                    <button type="button" class="rosa-inquiry-secondary" data-inquiry-clear-basket hidden><?php echo $ar ? 'إفراغ قائمة عرض السعر' : 'Clear quote basket'; ?></button>
                <?php endif; ?>
            </div>
        </dialog>
    </div>
<?php else : ?>
    <dialog class="rosa-inquiry-dialog" data-rosa-inquiry-pending aria-labelledby="<?php echo esc_attr($titleId); ?>">
        <h2 id="<?php echo esc_attr($titleId); ?>"><?php echo $ar ? 'تحقّق من بريدك الإلكتروني' : 'Check your email'; ?></h2>
        <p><?php echo $ar ? 'أرسلنا رابط التحقق إلى' : 'We sent a verification link to'; ?> <bdi dir="ltr" data-inquiry-email></bdi><?php echo $ar ? '،' : '.'; ?>
            <?php
            echo esc_html($ar
                ? ($channel === 'quote' ? 'افتحه لتأكيد طلب عرض السعر وإرساله.' : 'افتحه لتأكيد رسالتك وإرسالها.')
                : ($channel === 'quote' ? 'Open it to confirm and send your quote request.' : 'Open it to confirm and send your message.'));
            ?>
        </p>
        <div class="rosa-inquiry-actions">
            <button type="button" class="rosa-preview-button rosa-preview-button--accent" data-inquiry-close><?php echo $ar ? 'تم' : 'Done'; ?></button>
            <button type="button" class="rosa-inquiry-secondary" data-inquiry-edit-email><?php echo $ar ? 'تغيير البريد الإلكتروني' : 'Change email'; ?></button>
        </div>
    </dialog>
<?php endif; ?>
