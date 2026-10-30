(() => {
  'use strict';

  const root = document.querySelector('[data-rosa-catalogue-downloads]');
  if (!(root instanceof HTMLElement)) return;

  const openButton = root.querySelector('[data-rosa-catalogue-downloads-open]');
  const dialog = root.querySelector('[data-rosa-catalogue-downloads-dialog]');
  const panel = root.querySelector('[role="dialog"]');
  if (!(openButton instanceof HTMLButtonElement)
    || !(dialog instanceof HTMLElement)
    || !(panel instanceof HTMLElement)) return;

  let previousFocus = null;
  const hero = root.closest('.rosa-live-shop-hero');

  const focusables = () => Array.from(panel.querySelectorAll(
    'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
  )).filter((element) => element instanceof HTMLElement && !element.hidden && element.getClientRects().length > 0);

  const close = ({ restoreFocus = true } = {}) => {
    if (dialog.hidden) return;
    dialog.hidden = true;
    document.body.classList.remove('rosa-catalogue-downloads-open');
    hero?.classList.remove('rosa-catalogue-dialog-open');
    openButton.setAttribute('aria-expanded', 'false');
    const target = previousFocus instanceof HTMLElement && previousFocus.isConnected
      ? previousFocus
      : openButton;
    previousFocus = null;
    if (restoreFocus) target.focus();
  };

  const open = () => {
    if (!dialog.hidden) return;
    window.dispatchEvent(new CustomEvent('rosa:overlay-open', { detail: 'catalogues' }));
    previousFocus = document.activeElement instanceof HTMLElement ? document.activeElement : openButton;
    dialog.hidden = false;
    document.body.classList.add('rosa-catalogue-downloads-open');
    hero?.classList.add('rosa-catalogue-dialog-open');
    openButton.setAttribute('aria-expanded', 'true');
    requestAnimationFrame(() => {
      if (!dialog.hidden) (focusables()[0] || panel).focus();
    });
  };

  window.addEventListener('rosa:overlay-open', (event) => {
    if (event.detail !== 'catalogues') close({ restoreFocus: false });
  });
  openButton.setAttribute('aria-expanded', 'false');
  openButton.addEventListener('click', open);

  dialog.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;
    if (event.target.closest('[data-rosa-catalogue-downloads-close]')) close();
  });

  document.addEventListener('keydown', (event) => {
    if (dialog.hidden) return;
    if (event.key === 'Escape') {
      event.preventDefault();
      close();
      return;
    }
    if (event.key !== 'Tab') return;

    const elements = focusables();
    if (elements.length === 0) {
      event.preventDefault();
      panel.focus();
      return;
    }
    const first = elements[0];
    const last = elements[elements.length - 1];
    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  });
})();
