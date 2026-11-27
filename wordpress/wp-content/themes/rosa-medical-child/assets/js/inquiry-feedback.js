(() => {
  'use strict';

  const attempts = new WeakMap();
  const widgets = new WeakMap();
  const receiptPrefix = 'rosa_inquiry_quote_';
  const referencePattern = /^[a-f0-9]{32}$/;

  function open(dialog, focusTarget, returnTarget = document.activeElement) {
    if (!(dialog instanceof HTMLElement) || typeof dialog.showModal !== 'function') return false;
    const restoreFocus = () => {
      const target = dialog.dataset.editEmail === '1' ? focusTarget : returnTarget;
      delete dialog.dataset.editEmail;
      target?.focus();
    };
    if (!dialog.open) {
      dialog.addEventListener('close', restoreFocus, { once: true });
      dialog.showModal();
      dialog.querySelector('[data-inquiry-close]')?.focus();
    }
    return true;
  }

  document.addEventListener('click', (event) => {
    const control = event.target instanceof Element
      ? event.target.closest('[data-inquiry-close], [data-inquiry-edit-email]')
      : null;
    const dialog = control?.closest('dialog');
    if (!dialog) return;
    if (control.hasAttribute('data-inquiry-edit-email')) dialog.dataset.editEmail = '1';
    dialog.close();
  });

  function mountWidgets() {
    document.querySelectorAll('[data-inquiry-site-key]').forEach((container) => {
      if (widgets.has(container) || typeof window.turnstile?.render !== 'function') return;
      const instance = { id: null, token: '' };
      widgets.set(container, instance);
      instance.id = window.turnstile.render(container, {
        sitekey: container.dataset.inquirySiteKey,
        action: container.dataset.inquiryAction,
        language: container.dataset.inquiryLanguage,
        size: container.clientWidth >= 300 ? 'normal' : 'compact',
        appearance: 'interaction-only',
        callback: (token) => { instance.token = token; },
        'expired-callback': () => { instance.token = ''; },
        'error-callback': () => { instance.token = ''; },
      });
    });
  }

  function loadWidgets() {
    if (!document.querySelector('[data-inquiry-site-key]')) return;
    if (window.turnstile?.render) {
      mountWidgets();
      return;
    }
    const script = document.createElement('script');
    window.rosaInquiryTurnstileLoaded = () => {
      mountWidgets();
      delete window.rosaInquiryTurnstileLoaded;
    };
    script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=rosaInquiryTurnstileLoaded';
    script.async = true;
    document.head.append(script);
  }

  function challenge(form) {
    const widget = form.querySelector('[data-inquiry-site-key]');
    return widgets.get(widget)?.token || '';
  }

  function resetChallenge(form) {
    const widget = widgets.get(form.querySelector('[data-inquiry-site-key]'));
    if (!widget) return;
    widget.token = '';
    if (widget.id !== null) window.turnstile?.reset(widget.id);
  }

  function attempt(form, data) {
    const values = JSON.stringify(data);
    const current = attempts.get(form);
    if (current?.values === values) return current.id;
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    const id = Array.from(bytes, (value) => value.toString(16).padStart(2, '0')).join('');
    attempts.set(form, { values, id });
    return id;
  }

  function pending(form, email, status) {
    const dialog = form.parentElement?.querySelector('dialog[data-rosa-inquiry-pending]');
    const emailNode = dialog?.querySelector('[data-inquiry-email]');
    if (emailNode) emailNode.textContent = email.trim();
    if (status && dialog) status.textContent = (dialog.querySelector('p')?.textContent || '').trim();
    open(dialog, form.elements.namedItem('email'), form.querySelector('button[type="submit"]'));
  }

  async function refreshNonce(form, channel) {
    try {
      const endpoint = new URL(form.action);
      if (endpoint.origin !== window.location.origin) return false;
      endpoint.searchParams.set('action', 'rosa_inquiry_nonces');
      const response = await fetch(endpoint, { credentials: 'same-origin', cache: 'no-store' });
      const data = await response.json();
      const input = form.elements.namedItem(channel === 'quote' ? 'rosa_quote_nonce' : 'nonce');
      if (!response.ok || typeof data?.[channel] !== 'string' || !(input instanceof HTMLInputElement)) return false;
      input.value = data[channel];
      return true;
    } catch {
      return false;
    }
  }

  function selection(items) {
    return JSON.stringify(items.map((item) => JSON.stringify([
      Number(item.productId), Number(item.variationId), String(item.sku), Number(item.quantity),
    ])).sort());
  }

  function rememberQuote(reference, items) {
    if (!referencePattern.test(reference)) return;
    try {
      // Save only item identities and quantities. Bound the lifetime and prune earlier attempts.
      const now = Date.now();
      for (const key of Object.keys(localStorage)) {
        if (!key.startsWith(receiptPrefix)) continue;
        const record = JSON.parse(localStorage.getItem(key) || 'null');
        if (!record?.expires || record.expires <= now) localStorage.removeItem(key);
      }
      localStorage.setItem(receiptPrefix + reference, JSON.stringify({
        selection: selection(items),
        expires: now + 40 * 60 * 1000,
      }));
    } catch {
      // Storage can be blocked. The quote still completes without touching the basket.
    }
  }

  function showReceipt() {
    const url = new URL(window.location.href);
    if (url.searchParams.has('rosa_inquiry_return')) {
      url.searchParams.delete('rosa_inquiry_return');
      window.history.replaceState(window.history.state, '', url);
    }

    const receipt = document.querySelector('[data-rosa-inquiry-receipt]');
    if (!receipt) return;
    const dialog = receipt.querySelector('dialog');
    const basket = window.RosaQuoteBasket;
    const clear = dialog?.querySelector('[data-inquiry-clear-basket]');
    const reference = receipt.dataset.rosaInquiryReceipt;
    const marker = receiptPrefix + reference;

    const matchesBasket = () => {
      if (!referencePattern.test(reference) || !basket?.getState || !basket?.clear) return false;
      try {
        const record = JSON.parse(localStorage.getItem(marker) || 'null');
        const saved = JSON.parse(localStorage.getItem(basket.storageKey) || 'null');
        const current = basket.getState().items;
        return record?.expires > Date.now() && Array.isArray(saved?.items)
          && current.length > 0 && selection(current) === record.selection && selection(saved.items) === record.selection;
      } catch {
        return false;
      }
    };

    if (clear instanceof HTMLButtonElement && matchesBasket()) {
      clear.hidden = false;
      clear.addEventListener('click', () => {
        if (matchesBasket()) {
          basket.clear();
          try { localStorage.removeItem(marker); } catch { /* Storage may be unavailable. */ }
        }
        clear.hidden = true;
        dialog.querySelector('[data-inquiry-close]')?.focus();
      });
    }

    if (open(dialog, null)) {
      const fallback = receipt.querySelector('.rosa-inquiry-inline');
      if (fallback) fallback.hidden = true;
    }
  }

  window.RosaInquiryFeedback = Object.freeze({
    challenge, resetChallenge, attempt, pending, rememberQuote, refreshNonce,
    forgetAttempt: (form) => attempts.delete(form),
  });

  loadWidgets();
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', showReceipt, { once: true });
  } else {
    showReceipt();
  }
})();
