(() => {
  'use strict';

  const mainImage = document.querySelector('[data-rosa-product-main-image]');
  const thumbnails = Array.from(document.querySelectorAll('[data-rosa-product-thumb]'));

  const showImage = (src, srcset, alt, imageId = '') => {
    if (!(mainImage instanceof HTMLImageElement) || !src) return;
    mainImage.src = src;
    if (srcset) mainImage.srcset = srcset;
    else mainImage.removeAttribute('srcset');
    if (alt) mainImage.alt = alt;
    if (imageId) mainImage.dataset.imageId = imageId;

    const activeThumbnail = thumbnails.find((button) => button.dataset.imageId === String(imageId)) || null;
    thumbnails.forEach((candidate) => {
      const active = candidate === activeThumbnail;
      candidate.classList.toggle('is-active', active);
      candidate.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
  };

  thumbnails.forEach((button) => {
    if (!(button instanceof HTMLButtonElement)) return;
    button.addEventListener('click', () => {
      if (mainImage instanceof HTMLImageElement) {
        const src = button.dataset.fullSrc || '';
        const srcset = button.dataset.fullSrcset || '';
        const alt = button.dataset.alt || '';
        showImage(src, srcset, alt, button.dataset.imageId || '');
      }
    });
  });

  document.querySelectorAll('.rosa-product-detail__tabs a[href^="#"]').forEach((link) => {
    if (!(link instanceof HTMLAnchorElement)) return;
    link.addEventListener('click', (event) => {
      const id = link.getAttribute('href');
      if (!id || id === '#') return;
      const target = document.querySelector(id);
      if (!(target instanceof HTMLElement)) return;
      event.preventDefault();
      document.querySelectorAll('.rosa-product-detail__tabs a').forEach((candidate) => {
        candidate.classList.toggle('is-active', candidate === link);
      });
      target.scrollIntoView({
        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
        block: 'start',
      });
      if (history.replaceState) history.replaceState(null, '', id);
    });
  });

  document.querySelectorAll('[data-rosa-quote-configuration]').forEach((select) => {
    if (!(select instanceof HTMLSelectElement)) return;
    const requestedSku = new URLSearchParams(window.location.search).get('rosa_sku');
    if (requestedSku) {
      const requestedOption = Array.from(select.options).find((option) => option.dataset.sku === requestedSku);
      if (requestedOption) select.value = requestedOption.value;
    }
    const sync = () => {
      const container = select.closest('[data-rosa-quote-item]');
      const button = container?.querySelector('[data-rosa-add-to-quote]');
      const option = select.selectedOptions[0];
      if (!(button instanceof HTMLButtonElement) || !(option instanceof HTMLOptionElement)) return;
      button.dataset.variationId = option.dataset.variationId || '0';
      button.dataset.sku = option.dataset.sku || '';
      const selectedReference = select.closest('[data-preview-product-summary]')?.querySelector('[data-rosa-selected-reference]');
      if (selectedReference instanceof HTMLElement && option.dataset.sku) {
        selectedReference.textContent = option.dataset.sku;
      }
      if (option.dataset.imageUrl) button.dataset.productImage = option.dataset.imageUrl;
      showImage(
        option.dataset.imageSrc || '',
        option.dataset.imageSrcset || '',
        option.dataset.imageAlt || '',
        option.dataset.imageId || '',
      );
    };
    sync();
    select.addEventListener('change', sync);
  });
})();
