(() => {
  const trigger = document.querySelector('[data-rosa-preview-menu-trigger]');
  const drawer = document.querySelector('[data-rosa-preview-menu-drawer]');
  const overlay = document.querySelector('[data-rosa-preview-menu-overlay]');
  const closeButton = document.querySelector('[data-rosa-preview-menu-close]');
  const announcement = document.querySelector('.rosa-preview-announcement');
  const headerInner = document.querySelector('.rosa-preview-header__inner');
  const main = document.querySelector('.rosa-site-main');
  const footer = document.querySelector('[data-rosa-preview-footer]');

  if (!(trigger instanceof HTMLElement) || !(drawer instanceof HTMLElement) || !(overlay instanceof HTMLElement)) return;

  // Fixed navigation must paint above the page independently of the header's stacking layer.
  // Keeping it inside the header can leave only the backdrop painted after catalogue scrolling.
  document.body.append(overlay, drawer);

  const focusables = () => Array.from(
    drawer.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]),[tabindex]:not([tabindex="-1"])')
  ).filter((node) => node instanceof HTMLElement && !node.hasAttribute('hidden'));

  const inertTargets = [announcement, headerInner, main, footer].filter((node) => node instanceof HTMLElement);
  const setInert = (value) => inertTargets.forEach((node) => { node.inert = value; });

  const syncMenuGeometry = () => {
    const header = trigger.closest('.rosa-preview-header');
    const headerRect = header instanceof HTMLElement ? header.getBoundingClientRect() : null;
    const headerBottom = headerRect
      ? Math.max(0, Math.min(window.innerHeight, headerRect.bottom))
      : 0;
    const triggerTop = Math.max(
      0,
      Math.min(window.innerHeight - 44, trigger.getBoundingClientRect().top),
    );

    document.documentElement.style.setProperty('--rosa-preview-menu-top', `${headerBottom}px`);
    document.documentElement.style.setProperty('--rosa-preview-menu-close-top', `${triggerTop}px`);
  };

  const clearMenuGeometry = () => {
    document.documentElement.style.removeProperty('--rosa-preview-menu-top');
    document.documentElement.style.removeProperty('--rosa-preview-menu-close-top');
  };

  const open = () => {
    window.dispatchEvent(new CustomEvent('rosa:overlay-open', { detail: 'navigation' }));
    syncMenuGeometry();
    trigger.setAttribute('aria-expanded', 'true');
    drawer.hidden = false;
    overlay.hidden = false;
    document.documentElement.classList.add('rosa-preview-menu-open');
    setInert(true);
    closeButton?.focus({ preventScroll: true });
    syncMenuGeometry();
  };

  const close = (restore = true) => {
    trigger.setAttribute('aria-expanded', 'false');
    drawer.hidden = true;
    overlay.hidden = true;
    document.documentElement.classList.remove('rosa-preview-menu-open');
    setInert(false);
    clearMenuGeometry();
    if (restore) trigger.focus();
  };

  window.addEventListener('rosa:overlay-open', (event) => {
    if (event.detail !== 'navigation' && !drawer.hidden) close(false);
  });
  window.addEventListener('pagehide', () => close(false));

  trigger.addEventListener('click', () => trigger.getAttribute('aria-expanded') === 'true' ? close() : open());
  closeButton?.addEventListener('click', () => close());
  overlay.addEventListener('click', () => close());
  drawer.addEventListener('click', (event) => {
    if (event.target instanceof Element && event.target.closest('a[href]')) close(false);
  });

  window.addEventListener('resize', () => {
    if (trigger.getAttribute('aria-expanded') === 'true') syncMenuGeometry();
  });
  window.addEventListener('scroll', () => {
    if (trigger.getAttribute('aria-expanded') !== 'true') return;
    window.requestAnimationFrame(syncMenuGeometry);
  }, { passive: true });

  document.addEventListener('keydown', (event) => {
    if (trigger.getAttribute('aria-expanded') !== 'true') return;
    if (event.key === 'Escape') {
      event.preventDefault();
      close();
      return;
    }
    if (event.key !== 'Tab') return;

    const items = focusables();
    if (!items.length) return;
    const first = items[0];
    const last = items[items.length - 1];

    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  });

  const submenuItems = Array.from(document.querySelectorAll('.rosa-preview-nav__item--has-submenu'));
  const closeSubmenus = (restoreFocus = false) => {
    submenuItems.forEach((item) => {
      const button = item.querySelector('[data-rosa-nav-submenu-trigger]');
      const submenu = item.querySelector('[data-rosa-nav-submenu]');
      if (!(button instanceof HTMLElement) || !(submenu instanceof HTMLElement)) return;
      item.classList.remove('is-open');
      button.setAttribute('aria-expanded', 'false');
      submenu.setAttribute('aria-hidden', 'true');
      if (restoreFocus) {
        button.dataset.rosaSubmenuSkipFocus = '1';
        button.focus({ preventScroll: true });
      }
    });
  };

  submenuItems.forEach((item) => {
    const button = item.querySelector('[data-rosa-nav-submenu-trigger]');
    const submenu = item.querySelector('[data-rosa-nav-submenu]');
    if (!(button instanceof HTMLElement) || !(submenu instanceof HTMLElement)) return;

    const setOpen = (open, focusFirst = false) => {
      item.classList.toggle('is-open', open);
      button.setAttribute('aria-expanded', open ? 'true' : 'false');
      submenu.setAttribute('aria-hidden', open ? 'false' : 'true');
      if (open && focusFirst) submenu.querySelector('a[href]')?.focus({ preventScroll: true });
    };

    button.addEventListener('click', (event) => {
      event.preventDefault();
      event.stopPropagation();
      setOpen(button.getAttribute('aria-expanded') !== 'true');
    });
    item.addEventListener('focusin', () => {
      if (button.dataset.rosaSubmenuSkipFocus === '1') {
        delete button.dataset.rosaSubmenuSkipFocus;
        return;
      }
      setOpen(true);
    });
    button.addEventListener('keydown', (event) => {
      if (event.key === 'ArrowDown') {
        event.preventDefault();
        setOpen(true, true);
      } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        setOpen(true, true);
      }
    });
    item.addEventListener('mouseenter', () => setOpen(true));
    item.addEventListener('mouseleave', () => {
      if (!item.contains(document.activeElement)) setOpen(false);
    });
    item.addEventListener('focusout', () => {
      window.setTimeout(() => {
        if (!item.contains(document.activeElement)) setOpen(false);
      }, 0);
    });
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    const openSubmenu = submenuItems.find((item) => item.classList.contains('is-open'));
    if (!openSubmenu) return;
    event.preventDefault();
    closeSubmenus(true);
  });
  document.addEventListener('click', (event) => {
    if (event.target instanceof Node && submenuItems.some((item) => item.contains(event.target))) return;
    closeSubmenus(false);
  });
})();
