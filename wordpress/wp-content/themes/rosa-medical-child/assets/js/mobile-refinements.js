(() => {
  const root = document.documentElement;
  const responsive = window.matchMedia('(max-width: 1023.98px), (hover: none) and (pointer: coarse)');
  const disclosure = document.querySelector('.rosa-news-sidebar__disclosure');
  const phone = window.matchMedia('(max-width: 767.98px)');
  if (disclosure instanceof HTMLDetailsElement) {
    const syncMode = () => { disclosure.open = !phone.matches; };
    phone.addEventListener('change', syncMode);
    syncMode();
  }
  const sort = document.querySelector('[data-rosa-sort]');
  if (sort instanceof HTMLSelectElement && sort.options[0]) {
    const original = sort.options[0].textContent;
    const syncSortLabel = () => {
      sort.options[0].textContent = responsive.matches
        ? (document.documentElement.dir === 'rtl' ? 'المختارة' : 'Featured')
        : original;
    };
    responsive.addEventListener('change', syncSortLabel);
    syncSortLabel();
  }
  const syncQuote = () => {
    const items = window.RosaQuoteBasket?.getState()?.items || [];
    document.body.classList.toggle('rosa-has-quote-items', items.length > 0);
  };
  window.addEventListener('rosa:quote-basket-change', syncQuote);
  syncQuote();

  let frame = 0;
  let previousHeight = -1;
  let previousTop = -1;
  const fit = () => {
    frame = 0;
    if (!responsive.matches) return;
    const viewport = window.visualViewport;
    const visibleTop = viewport?.offsetTop || 0;
    const height = viewport?.height || window.innerHeight;
    if (height !== previousHeight) root.style.setProperty('--rosa-viewport-height', height + 'px');
    if (visibleTop !== previousTop) root.style.setProperty('--rosa-viewport-top', visibleTop + 'px');
    previousHeight = height;
    previousTop = visibleTop;
    const dropdown = document.querySelector('.rosa-search-autocomplete');
    if (!(dropdown instanceof HTMLElement) || dropdown.hidden) return;
    const input = document.querySelector('#rosa-live-shop-search');
    const form = input?.closest('form');
    if (!(form instanceof HTMLElement)) return;
    const bottom = visibleTop + height;
    let top = dropdown.getBoundingClientRect().top;
    const formTop = form.getBoundingClientRect().top;
    if (bottom - top < 160 && document.activeElement === input && formTop > visibleTop + 12) {
      window.scrollBy({ top: formTop - visibleTop - 12, behavior: 'instant' });
      top = dropdown.getBoundingClientRect().top;
    }
    dropdown.style.setProperty('--rosa-search-space', Math.max(0, bottom - top - 12) + 'px');
  };
  const schedule = () => { if (!frame) frame = requestAnimationFrame(fit); };
  const suggestions = document.querySelector('.rosa-search-autocomplete');
  if (suggestions) new MutationObserver(schedule).observe(suggestions, { attributes: true, attributeFilter: ['hidden'], childList: true });
  window.addEventListener('resize', schedule);
  window.addEventListener('scroll', schedule, { passive: true });
  window.visualViewport?.addEventListener('resize', schedule);
  window.visualViewport?.addEventListener('scroll', schedule);
  responsive.addEventListener('change', schedule);
  schedule();
})();
