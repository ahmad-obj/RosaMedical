<?php
/** Standalone confirmation document. Keep this page free of analytics and third-party assets. */
if (! defined('ABSPATH')) {
    exit;
}

$ar = $locale === 'ar';
$pending = $state === 'pending_verification';
$messages = [
    'pending_verification' => ['Verify your email', 'Confirm to send your saved request to Rosa.', 'تحقّق من بريدك الإلكتروني', 'أكّد لإرسال طلبك المحفوظ إلى روسا.'],
    'verification_sending' => ['Your verification email is being prepared', 'Wait a moment, then reload this page.', 'جارٍ تجهيز رسالة التحقق', 'انتظر قليلاً ثم أعد تحميل هذه الصفحة.'],
    'staff_sending' => ['Your request is being sent', 'Wait a moment, then reload this page.', 'جارٍ إرسال طلبك', 'انتظر قليلاً ثم أعد تحميل هذه الصفحة.'],
    'sent' => ['Your request has been sent', 'Your email address was verified and your request was sent to Rosa.', 'تم إرسال طلبك', 'تم التحقق من بريدك الإلكتروني وإرسال طلبك إلى روسا.'],
    'missing_proof' => ['Open the original email link', 'Allow cookies for this site and reopen the link from your email.', 'افتح الرابط الأصلي في بريدك', 'اسمح بملفات تعريف الارتباط لهذا الموقع ثم أعد فتح الرابط من بريدك.'],
    'expired' => ['This link has expired', 'Return to the form to request a new verification email.', 'انتهت صلاحية الرابط', 'ارجع إلى النموذج لطلب رسالة تحقق جديدة.'],
    'rate_limited' => ['Please wait a moment', 'Try opening the link again in a few minutes.', 'يرجى الانتظار قليلاً', 'حاول فتح الرابط مرة أخرى بعد بضع دقائق.'],
    'staff_failed' => ['Delivery could not be confirmed', 'Your email was verified. Contact Rosa for help with this request.', 'تعذّر تأكيد الإرسال', 'تم التحقق من بريدك الإلكتروني. تواصل مع روسا للمساعدة بشأن هذا الطلب.'],
    'staff_delivery_unknown' => ['Delivery could not be confirmed', 'Contact Rosa for help before submitting the request again.', 'تعذّر تأكيد الإرسال', 'تواصل مع روسا للمساعدة قبل إعادة إرسال الطلب.'],
    'unavailable' => ['Confirmation is temporarily unavailable', 'Try again later or use the contact details on our Contact page.', 'التأكيد غير متاح مؤقتاً', 'حاول لاحقاً أو استخدم بيانات التواصل في صفحة اتصل بنا.'],
    'invalid' => ['This link cannot be used', 'Open the link from your verification email or return to the form for a new link.', 'لا يمكن استخدام هذا الرابط', 'افتح الرابط من رسالة التحقق أو ارجع إلى النموذج لطلب رابط جديد.'],
];
$copy = $messages[$state] ?? $messages['invalid'];
$title = $copy[$ar ? 2 : 0];
$body = $copy[$ar ? 3 : 1];
$assetUrl = get_stylesheet_directory_uri() . '/assets/css/';
?>
<!doctype html>
<html lang="<?php echo $ar ? 'ar' : 'en'; ?>" dir="<?php echo $ar ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo esc_html($title . ($ar ? ' | روسا' : ' | Rosa')); ?></title>
    <link rel="stylesheet" href="<?php echo esc_url($assetUrl . 'tokens.css'); ?>">
    <link rel="stylesheet" href="<?php echo esc_url($assetUrl . 'inquiry-feedback.css'); ?>">
</head>
<body class="rosa-inquiry-screen">
    <main class="rosa-inquiry-card">
        <p class="rosa-inquiry-brand"><?php echo $ar ? 'روسا الطبية' : 'ROSA Medical'; ?></p>
        <h1><?php echo esc_html($title); ?></h1>
        <p><?php echo esc_html($body); ?></p>
        <?php if ($pending) : ?>
            <form action="<?php echo esc_url($action); ?>" method="post">
                <input type="hidden" name="proof" value="<?php echo esc_attr($formProof); ?>">
                <button type="submit" class="rosa-inquiry-primary"><?php echo $ar ? 'تأكيد وإرسال' : 'Confirm and send'; ?></button>
            </form>
        <?php elseif ($state === 'expired') : ?>
            <a class="rosa-inquiry-primary" href="<?php echo esc_url($originalForm); ?>"><?php echo $ar ? 'العودة إلى النموذج' : 'Return to the form'; ?></a>
        <?php else : ?>
            <a class="rosa-inquiry-primary" href="<?php echo esc_url($contactUrl); ?>"><?php echo $ar ? 'اتصل بنا' : 'Contact Rosa'; ?></a>
        <?php endif; ?>
    </main>
</body>
</html>
