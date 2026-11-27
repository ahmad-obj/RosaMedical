(() => {
  'use strict';

  const config = window.rosaBotCheck;
  if (!config) return;
  const locale = config.locale === 'ar' ? 'ar' : 'en';
  const ar = locale === 'ar';
  const pick = (english, arabic) => ar ? arabic : english;
  const channel = config.channel;
  const selector = channel === 'quote' ? '[data-rosa-quote-request-form]' : '[data-rosa-contact-form]';
  const quote = channel === 'quote';
  const copy = {
    progress: pick('Checking for bots', 'جارٍ التحقق من أنك لست روبوتاً'),
    check: pick('Please wait while we run a quick bot check. If a checkbox appears, select it to continue.', 'يرجى الانتظار حتى نتأكد من أنك لست روبوتاً. إذا ظهر مربع اختيار، حدّده للمتابعة.'),
    sending: quote ? pick('Sending your quote request…', 'جارٍ إرسال طلب عرض السعر…') : pick('Sending your message…', 'جارٍ إرسال رسالتك…'),
    sent: quote ? pick('Quote request sent', 'تم إرسال طلب عرض السعر') : pick('Message sent', 'تم إرسال الرسالة'),
    sentDetail: quote
      ? pick('Your quote request has been sent to Rosa.', 'تم إرسال طلب عرض السعر إلى روسا.')
      : pick('Your message has been sent to Rosa.', 'تم إرسال رسالتك إلى روسا.'),
    checkFailed: pick('The bot check didn’t finish. Close this window and try again.', 'لم يكتمل التحقق من أنك لست روبوتاً. أغلق هذه النافذة وحاول مجدداً.'),
    unavailable: pick('This form is temporarily unavailable. You can reach us using the details on the Contact page.', 'هذا النموذج غير متاح مؤقتاً. يمكنك التواصل معنا باستخدام البيانات في صفحة اتصل بنا.'),
    close: pick('Close', 'إغلاق'),
    done: pick('Done', 'تم'),
    problem: pick('We couldn’t finish sending', 'تعذّر إكمال الإرسال'),
    empty: pick('Add an instrument before sending a quote request.', 'أضف أداة قبل إرسال طلب عرض السعر.'),
    failure: pick('Please try again in a moment.', 'يرجى المحاولة بعد قليل.'),
    unknown: pick('We couldn’t confirm that your request was sent. Check with Rosa before sending it again.', 'تعذّر تأكيد إرسال طلبك. تواصل مع روسا قبل إرساله مجدداً.'),
  };
  const attempts = new WeakMap();
  let loader;

  function turnstile() {
    if (window.turnstile?.render && window.turnstile?.execute) return Promise.resolve(window.turnstile);
    if (loader) return loader;
    loader = new Promise((resolve, reject) => {
      const script = document.createElement('script');
      const cleanup = () => {
        clearTimeout(timer);
        delete window.rosaEmailTurnstileReady;
      };
      const fail = () => {
        cleanup();
        script.remove();
        reject(new Error(copy.checkFailed));
      };
      const timer = setTimeout(fail, 15000);
      window.rosaEmailTurnstileReady = () => {
        cleanup();
        resolve(window.turnstile);
      };
      script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=rosaEmailTurnstileReady';
      script.async = true;
      script.addEventListener('error', fail, { once: true });
      document.head.append(script);
    }).catch((error) => {
      loader = null;
      throw error;
    });
    return loader;
  }

  function popup(title, anchor = document.activeElement) {
    const dialog = document.createElement('dialog');
    dialog.className = 'rosa-email-dialog';
    dialog.setAttribute('aria-labelledby', 'rosa-email-dialog-title');
    const heading = document.createElement('h2');
    heading.id = 'rosa-email-dialog-title';
    heading.textContent = title;
    const text = document.createElement('p');
    text.setAttribute('role', 'status');
    const spinner = document.createElement('span');
    spinner.className = 'rosa-email-spinner';
    spinner.hidden = true;
    spinner.setAttribute('aria-hidden', 'true');
    const challenge = document.createElement('div');
    challenge.className = 'rosa-email-challenge';
    const actions = document.createElement('div');
    actions.className = 'rosa-email-actions';
    const done = document.createElement('button');
    done.type = 'button';
    done.className = 'rosa-email-primary';
    done.textContent = copy.close;
    done.addEventListener('click', () => dialog.close());
    actions.append(done);
    dialog.append(heading, text, spinner, challenge, actions);
    document.body.append(dialog);

    const controller = new AbortController();
    dialog.addEventListener('close', () => {
      controller.abort();
      dialog.remove();
      anchor?.focus?.();
    }, { once: true });
    dialog.addEventListener('cancel', (event) => {
      if (done.disabled) event.preventDefault();
    });
    dialog.showModal();
    done.focus();

    return { heading, text, spinner, challenge, done, signal: controller.signal };
  }

  async function challengeToken(view) {
    const provider = await turnstile();
    if (view.signal.aborted) throw new Error(copy.checkFailed);

    return new Promise((resolve, reject) => {
      let widget = null;
      let finished = false;
      const finish = (result, error) => {
        if (finished) return;
        finished = true;
        clearTimeout(timer);
        view.signal.removeEventListener('abort', cancel);
        if (widget !== null) provider.remove(widget);
        if (error) reject(error);
        else resolve(result);
      };
      const cancel = () => finish(null, new Error(copy.checkFailed));
      const timer = setTimeout(cancel, 90000);
      view.signal.addEventListener('abort', cancel, { once: true });

      try {
        widget = provider.render(view.challenge, {
          sitekey: config.siteKey,
          action: 'rosa_' + channel,
          language: locale,
          size: view.challenge.clientWidth >= 300 ? 'normal' : 'compact',
          appearance: 'interaction-only',
          execution: 'execute',
          callback: (token) => finish(token),
          'error-callback': cancel,
          'expired-callback': cancel,
          'timeout-callback': cancel,
        });
        provider.execute(widget);
      } catch {
        cancel();
      }
    });
  }

  function attemptId(form, fields) {
    const snapshot = JSON.stringify(fields);
    if (attempts.get(form)?.snapshot !== snapshot) {
      const random = crypto.getRandomValues(new Uint8Array(16));
      attempts.set(form, {
        snapshot,
        id: [...random].map((value) => value.toString(16).padStart(2, '0')).join(''),
      });
    }
    return attempts.get(form).id;
  }

  function basketSignature(items) {
    return JSON.stringify(items.map(({ productId, variationId, sku, quantity }) =>
      JSON.stringify([Number(productId), Number(variationId), String(sku), Number(quantity)])
    ).sort());
  }

  async function begin(form, submitter) {
    if (form.dataset.rosaEmailBusy === '1') return;
    const view = popup(copy.progress, submitter);
    const fields = new FormData(form);
    const read = (name) => String(fields.get(name) || '');
    const email = read('email').trim();
    const nonceField = channel === 'quote' ? 'rosa_quote_nonce' : 'nonce';
    const common = { name: read('name'), email, phone: read('phone') };
    const draft = channel === 'contact'
      ? { ...common, subject: read('subject'), message: read('message') }
      : {
          customer: { ...common, institution: read('institution'), location: read('location'), notes: read('notes') },
          items: (window.RosaQuoteBasket?.getState?.()?.items ?? []).map(({ productId, variationId, sku, quantity }) => ({
            productId, variationId, sku, quantity,
          })),
          operation: 'email',
        };

    form.dataset.rosaEmailBusy = '1';
    view.text.textContent = copy.check;
    view.spinner.hidden = false;
    try {
      if (channel === 'quote' && draft.items.length === 0) throw new Error(copy.empty);
      if (!config.siteKey) throw new Error(copy.unavailable);
      const endpoint = new URL(config.url);
      if (endpoint.origin !== window.location.origin) throw new Error(copy.unavailable);
      endpoint.searchParams.set('action', channel === 'quote' ? 'rosa_submit_quote_request' : 'rosa_submit_contact_request');

      const challenge = await challengeToken(view);
      if (view.signal.aborted) return;
      view.heading.textContent = copy.sending;
      view.text.textContent = '';
      view.done.disabled = true;
      const delivery = new AbortController();
      const timeout = setTimeout(() => delivery.abort(), 30000);
      let response;
      let result;
      try {
        response = await fetch(endpoint, {
          method: 'POST', credentials: 'same-origin', signal: delivery.signal,
          headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
          body: JSON.stringify({
            ...draft, locale, nonce: read(nonceField), website: read('website'),
            attempt: attemptId(form, draft), challenge, flow: 'bot-check',
          }),
        });
        result = await response.json();
      } catch {
        throw new Error(copy.unknown);
      } finally {
        clearTimeout(timeout);
      }

      if (response.ok && result.accepted === true && result.state === 'sent') {
        attempts.delete(form);
        form.reset();
        const basket = window.RosaQuoteBasket;
        if (quote && basket?.getState && basket?.clear
          && basketSignature(basket.getState().items) === basketSignature(draft.items)) {
          basket.clear();
        }
        view.heading.textContent = copy.sent;
        view.text.textContent = copy.sentDetail;
        view.done.textContent = copy.done;
        return;
      }
      if (result.code === 'staff_failed') attempts.delete(form);
      if (result.code === 'expired_form') {
        endpoint.searchParams.set('action', 'rosa_email_nonces');
        const fresh = await fetch(endpoint, { credentials: 'same-origin', cache: 'no-store' });
        const tokens = await fresh.json();
        if (fresh.ok && typeof tokens[channel] === 'string' && form.elements.namedItem(nonceField)) {
          form.elements.namedItem(nonceField).value = tokens[channel];
          throw new Error(pick('Your form was refreshed. Close this window and submit again.', 'تم تحديث النموذج. أغلق النافذة وأعد الإرسال.'));
        }
      }
      throw new Error(result.message || copy.failure);
    } catch (error) {
      if (!view.signal.aborted) {
        view.heading.textContent = copy.problem;
        view.text.textContent = error instanceof Error ? error.message : copy.failure;
      }
    } finally {
      view.spinner.hidden = true;
      view.done.disabled = false;
      delete form.dataset.rosaEmailBusy;
    }
  }

  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.matches(selector)) return;
    if (channel === 'quote' && event.submitter?.dataset.inquiryWhatsapp === '1') return;
    event.preventDefault();
    event.stopImmediatePropagation();
    begin(form, event.submitter);
  }, true);

})();
