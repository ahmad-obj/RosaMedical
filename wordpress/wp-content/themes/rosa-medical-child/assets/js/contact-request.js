(() => {
  'use strict';

  const feedback = window.RosaInquiryFeedback;
  if (!feedback) return;

  document.querySelectorAll('[data-rosa-contact-form]').forEach((form) => {
    const submit = form.querySelector('button[type="submit"]');
    const status = form.querySelector('[data-rosa-contact-status]');
    if (!(form instanceof HTMLFormElement) || !submit || !status) return;

    const ar = form.dataset.locale === 'ar';
    const genericError = ar ? 'تعذّر بدء التحقق. حاول مرة أخرى.' : 'Verification could not start. Please try again.';
    const unavailable = ar ? 'النموذج غير متاح مؤقتاً. يرجى استخدام بيانات التواصل على هذه الصفحة.' : 'The form is temporarily unavailable. Please use the contact details on this page.';

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (submit.disabled) return;
      if (!form.querySelector('[data-inquiry-site-key]')) {
        status.textContent = unavailable;
        return;
      }
      submit.disabled = true;
      status.textContent = ar ? 'جارٍ تجهيز رسالة التحقق…' : 'Preparing your verification email…';
      const values = new FormData(form);
      const payload = { locale: ar ? 'ar' : 'en' };
      for (const name of ['name', 'email', 'phone', 'subject', 'message']) {
        payload[name] = String(values.get(name) || '');
      }

      try {
        const response = await fetch(form.action, {
          method: 'POST',
          credentials: 'same-origin',
          headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
          body: JSON.stringify({
            ...payload,
            nonce: values.get('nonce'),
            website: values.get('website'),
            attempt: feedback.attempt(form, payload),
            challenge: feedback.challenge(form),
          }),
        });
        const result = await response.json();
        if (response.ok && result?.state === 'pending_verification') {
          feedback.pending(form, payload.email, status);
        } else {
          status.textContent = typeof result?.message === 'string' ? result.message : genericError;
          if (result?.code === 'expired_form' && await feedback.refreshNonce(form, 'contact')) {
            status.textContent = ar ? 'تم تحديث النموذج. اضغط إرسال مرة أخرى.' : 'The form was refreshed. Select Send Message again.';
          }
          if (['attempt_finished', 'verification_mail_failed'].includes(result?.code)) feedback.forgetAttempt(form);
        }
      } catch {
        status.textContent = genericError;
      } finally {
        feedback.resetChallenge(form);
        submit.disabled = false;
      }
    });
  });
})();
