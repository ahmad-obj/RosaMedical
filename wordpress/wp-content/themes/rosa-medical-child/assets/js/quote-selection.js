(() => {
  'use strict';

  document.addEventListener('input', (event) => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || input.type !== 'number' || !input.closest('.rosa-preview-quote-drawer, .rosa-quote-request-page, .rosa-product-detail__configuration, .rosa-product-detail__quote-form, .rosa-product-detail__quote-controls')) return;
    const valid = Number.isSafeInteger(Number(input.value)) && Number(input.value) > 0;
    input.setCustomValidity(valid ? '' : (document.documentElement.dir === 'rtl' ? 'أدخل عدداً صحيحاً يبدأ من 1.' : 'Enter a whole number of 1 or more.'));
    input.setAttribute('aria-invalid', String(!valid));
  });

  const basket = window.RosaQuoteBasket;
  if (!basket || typeof basket.add !== 'function' || typeof basket.getState !== 'function') return;

  const isArabic = (document.documentElement.lang || '').toLowerCase().startsWith('ar')
    || document.documentElement.dir === 'rtl';
  const copy = isArabic
    ? {
        quantity: 'الكمية',
        add: 'أضف إلى طلب عرض السعر',
        added: 'تمت إضافة العنصر إلى طلب عرض السعر.',
        review: 'مراجعة طلب عرض السعر',
        drawerTitle: 'مراجعة العناصر المحددة',
        close: 'إغلاق مراجعة طلب عرض السعر',
        remove: 'إزالة',
        empty: 'طلب عرض السعر فارغ. أضف أدوات من الكتالوج للبدء.',
        sku: 'SKU',
        configuration: 'التكوين',
        quickTitle: 'إضافة إلى طلب عرض السعر',
        quickClose: 'إغلاق اختيار المنتج',
        quickDescription: 'تفاصيل المنتج',
        quickConfiguration: 'اختر التكوين',
        quickChoose: 'اختر خياراً',
        requestQuote: 'اطلب عرض سعر',
      }
    : {
        quantity: 'Quantity',
        add: 'Add to Quote',
        added: 'Added to your quote request.',
        review: 'Review quote request',
        drawerTitle: 'Review selected quote items',
        close: 'Close quote review',
        remove: 'Remove',
        empty: 'Your quote request is empty. Add catalogue items to begin.',
        sku: 'SKU',
        configuration: 'Configuration',
        quickTitle: 'Add to your quote request',
        quickClose: 'Close product selection',
        quickDescription: 'Product details',
        quickConfiguration: 'Choose configuration',
        quickChoose: 'Select an option',
        requestQuote: 'Request a Quote',
      };
  const brandLabel = isArabic ? 'روسا' : 'ROSA';
  const normalizeBrandCopy = (value) => {
    const text = String(value ?? '');
    if (!isArabic) return text;
    const arabicSpelling = text.replaceAll('روزا', 'روسا');
    return arabicSpelling.replace(/(^|[^\p{L}\p{N}_@./+\-])rosa(?:\s+medical)?(?=$|[^\p{L}\p{N}_@./\-])/giu, (match) => {
      const brand = match.slice(match.search(/rosa/i));
      return `${match.slice(0, match.length - brand.length)}${/\s+medical$/i.test(brand) ? 'روسا الطبية' : 'روسا'}`;
    });
  };

  const identityKey = (item) => `${Number(item.productId) || 0}:${Number(item.variationId) || 0}:${String(item.sku || '').trim()}`;
  const metadata = new Map();

  const totalQuantity = () => basket.getState().items.reduce(
    (total, item) => total + (Number.isInteger(item.quantity) ? item.quantity : 0),
    0,
  );

  const productIdFromBody = () => {
    for (const className of document.body.classList) {
      const match = /^postid-(\d+)$/.exec(className);
      if (match) return Number(match[1]);
    }
    return 0;
  };

  const rememberMetadata = (item, title, configuration) => {
    if (!item || !item.sku) return;
    metadata.set(identityKey(item), {
      title: String(title || '').trim(),
      configuration: String(configuration || '').trim(),
    });
  };

  const collectPageMetadata = () => {
    document.querySelectorAll('.rosa-preview-product:not(.rosa-preview-product--family)').forEach((card) => {
      if (!(card instanceof HTMLElement)) return;
      const button = card.querySelector('[data-rosa-add-to-quote]');
      if (!(button instanceof HTMLButtonElement)) return;
      const productId = Number(button.dataset.productId || '0');
      const title = (card.querySelector('h3')?.textContent || '').trim();
      const selector = card.querySelector('[data-rosa-quote-configuration]');

      if (selector instanceof HTMLSelectElement) {
        Array.from(selector.options).forEach((option) => {
          const variationId = Number(option.dataset.variationId || '0');
          const sku = (option.dataset.sku || '').trim();
          if (productId > 0 && variationId > 0 && sku !== '') {
            rememberMetadata({ productId, variationId, sku }, title, option.dataset.configurationLabel || option.textContent || sku);
          }
        });
        return;
      }

      const variationId = Number(button.dataset.variationId || '0');
      const sku = (button.dataset.sku || '').trim();
      if (productId > 0 && sku !== '') {
        rememberMetadata({ productId, variationId, sku }, title, sku);
      }
    });

    const productId = productIdFromBody();
    const productTitle = (document.querySelector('.rosa-product-detail__summary h1')?.textContent || '').trim();
    if (productId <= 0 || productTitle === '') return;

    document.querySelectorAll('.rosa-product-detail__configuration[data-variation-id]').forEach((row) => {
      if (!(row instanceof HTMLElement)) return;
      const variationId = Number(row.dataset.variationId || '0');
      const sku = (row.querySelector('[data-rosa-add-to-quote]')?.getAttribute('data-sku')
        || row.querySelector('dl dd')?.textContent
        || '').trim();
      if (variationId <= 0 || sku === '') return;

      const heading = (row.querySelector('h3')?.textContent || '').trim();
      const details = Array.from(row.querySelectorAll('dl > div')).map((entry) => {
        const term = (entry.querySelector('dt')?.textContent || '').trim();
        const value = (entry.querySelector('dd')?.textContent || '').trim();
        return term && value ? `${term}: ${value}` : value;
      }).filter(Boolean);
      const configuration = [heading, ...details].filter(Boolean).join(' · ') || sku;
      rememberMetadata({ productId, variationId, sku }, productTitle, configuration);
    });
  };

  const ensureFeedback = () => {
    const existing = document.querySelector('[data-rosa-quote-feedback]');
    if (existing instanceof HTMLElement) return existing;

    const feedback = document.createElement('div');
    feedback.className = 'rosa-preview-quote-feedback';
    feedback.setAttribute('data-rosa-quote-feedback', '');
    feedback.setAttribute('role', 'status');
    feedback.setAttribute('aria-live', 'polite');
    feedback.setAttribute('aria-atomic', 'true');
    feedback.hidden = true;
    document.body.append(feedback);
    return feedback;
  };

  const ensureReviewShell = () => {
    let trigger = document.querySelector('[data-rosa-quote-review-trigger]');
    let drawer = document.querySelector('[data-rosa-quote-drawer]');
    let backdrop = document.querySelector('[data-rosa-quote-drawer-backdrop]');

    if (!(trigger instanceof HTMLButtonElement)) {
      trigger = document.createElement('button');
      trigger.type = 'button';
      trigger.className = 'rosa-preview-quote-review-trigger';
      trigger.setAttribute('data-rosa-quote-review-trigger', '');
      trigger.setAttribute('aria-controls', 'rosa-quote-review-drawer');
      trigger.setAttribute('aria-expanded', 'false');
      trigger.setAttribute('aria-label', copy.review);
      trigger.innerHTML = `<span class="rosa-preview-quote-review-trigger__icon" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg></span><span class="rosa-preview-quote-review-trigger__label">${copy.review}</span><span class="rosa-preview-quote-review-trigger__count" data-rosa-quote-review-count aria-hidden="true">0</span>`;
      document.body.append(trigger);
    }

    if (!(backdrop instanceof HTMLElement)) {
      backdrop = document.createElement('div');
      backdrop.className = 'rosa-preview-quote-drawer-backdrop';
      backdrop.setAttribute('data-rosa-quote-drawer-backdrop', '');
      backdrop.hidden = true;
      document.body.append(backdrop);
    }

    if (!(drawer instanceof HTMLElement)) {
      drawer = document.createElement('section');
      drawer.id = 'rosa-quote-review-drawer';
      drawer.className = 'rosa-preview-quote-drawer';
      drawer.setAttribute('data-rosa-quote-drawer', '');
      drawer.setAttribute('role', 'dialog');
      drawer.setAttribute('aria-modal', 'true');
      drawer.setAttribute('aria-labelledby', 'rosa-quote-review-title');
      drawer.hidden = true;
      drawer.innerHTML = `
        <div class="rosa-preview-quote-drawer__header">
          <div>
            <p class="rosa-preview-quote-drawer__eyebrow">${brandLabel}</p>
            <h2 id="rosa-quote-review-title" data-rosa-quote-drawer-title>${copy.drawerTitle}</h2>
          </div>
          <button type="button" class="rosa-preview-quote-drawer__close" data-rosa-quote-drawer-close aria-label="${copy.close}"><span aria-hidden="true">×</span></button>
        </div>
        <div class="rosa-preview-quote-drawer__body">
          <div class="rosa-preview-quote-drawer__items" data-rosa-quote-drawer-items></div>
          <p class="rosa-preview-quote-drawer__empty" data-rosa-quote-drawer-empty>${copy.empty} <a href="${isArabic ? '/ar/shop/' : '/shop/'}">${isArabic ? 'تصفح المنتجات' : 'Browse products'}</a></p>
        </div>
        <div class="rosa-preview-quote-drawer__footer">
          <a class="rosa-preview-quote-drawer__request" href="${isArabic ? '/ar/quote-request/' : '/quote-request/'}" data-rosa-quote-review-continue>${copy.requestQuote}</a>
        </div>`;
      document.body.append(drawer);
    }

    return { trigger, drawer, backdrop };
  };

  const ensureQuickShell = () => {
    let dialog = document.querySelector('[data-rosa-quote-quick-dialog]');
    if (dialog instanceof HTMLElement) return dialog;

    dialog = document.createElement('div');
    dialog.className = 'rosa-preview-quote-quick-dialog';
    dialog.setAttribute('data-rosa-quote-quick-dialog', '');
    dialog.setAttribute('role', 'dialog');
    dialog.setAttribute('aria-modal', 'true');
    dialog.setAttribute('aria-labelledby', 'rosa-quote-quick-title');
    dialog.hidden = true;
    dialog.innerHTML = `
      <div class="rosa-preview-quote-quick-dialog__backdrop" data-rosa-quick-backdrop></div>
      <div class="rosa-preview-quote-quick-dialog__panel" role="document">
        <div class="rosa-preview-quote-quick-dialog__header">
          <div>
            <p class="rosa-preview-quote-quick-dialog__eyebrow">${brandLabel}</p>
            <h2 id="rosa-quote-quick-title" data-rosa-quick-title>${copy.quickTitle}</h2>
          </div>
          <button type="button" class="rosa-preview-quote-quick-dialog__close" data-rosa-quick-close aria-label="${copy.quickClose}"><span aria-hidden="true">×</span></button>
        </div>
        <div class="rosa-preview-quote-quick-dialog__body">
          <div class="rosa-preview-quote-quick-dialog__product">
            <div class="rosa-preview-quote-quick-dialog__media" data-rosa-quick-media hidden></div>
            <div class="rosa-preview-quote-quick-dialog__copy">
              <p class="rosa-preview-quote-quick-dialog__reference" data-rosa-quick-reference></p>
              <p class="rosa-preview-quote-quick-dialog__description" data-rosa-quick-description></p>
            </div>
          </div>
          <label class="rosa-preview-quote-quick-dialog__field" data-rosa-quick-configuration-field hidden>
            <span data-rosa-quick-configuration-label>${copy.quickConfiguration}</span>
            <select data-rosa-quick-configuration aria-describedby="rosa-quick-configuration-help">
              <option value="">${copy.quickChoose}</option>
            </select>
          </label>
          <p id="rosa-quick-configuration-help" class="rosa-preview-quote-quick-dialog__hint" data-rosa-quick-configuration-hint hidden></p>
          <label class="rosa-preview-quote-quick-dialog__field">
            <span>${copy.quantity}</span>
            <input type="number" min="1" step="1" inputmode="numeric" value="1" aria-describedby="rosa-quick-quantity-error" data-rosa-quick-quantity>
            <span id="rosa-quick-quantity-error" class="rosa-quantity-error" data-rosa-quantity-error role="status" hidden></span>
          </label>
          <button type="button" class="rosa-preview-button rosa-preview-button--accent rosa-preview-quote-quick-dialog__confirm" data-rosa-quick-confirm>${copy.add}</button>
        </div>
      </div>`;
    document.body.append(dialog);
    return dialog;
  };

  const feedback = ensureFeedback();
  const reviewShell = ensureReviewShell();
  const quickDialog = ensureQuickShell();
  const { trigger: reviewTrigger, drawer, backdrop } = reviewShell;
  const isDedicatedQuoteRequestPage = document.querySelector('[data-rosa-quote-request-page]') instanceof HTMLElement;
  const isContactFormPage = document.querySelector('[data-preview-contact-layout]') instanceof HTMLElement;
  const productQuotePanel = document.querySelector('.rosa-product-detail__summary .rosa-product-detail__quote-panel');
  if (productQuotePanel instanceof HTMLElement) {
    reviewTrigger.setAttribute('data-rosa-inline-review', '');
    productQuotePanel.append(reviewTrigger);
  }
  // Form-led routes already give the visitor an in-flow action. A second fixed
  // review button obscures mobile form headings. Product Detail keeps review
  // next to its quotation controls; Shop retains the compact fixed action.
  if (isDedicatedQuoteRequestPage || isContactFormPage) reviewTrigger.hidden = true;
  const reviewCount = reviewTrigger.querySelector('[data-rosa-quote-review-count]');
  const drawerItems = drawer.querySelector('[data-rosa-quote-drawer-items]');
  const drawerEmpty = drawer.querySelector('[data-rosa-quote-drawer-empty]');
  let feedbackTimer = null;
  let quickPreviousFocus = null;
  let quickSelection = null;

  const quickFields = {
    title: quickDialog.querySelector('[data-rosa-quick-title]'),
    reference: quickDialog.querySelector('[data-rosa-quick-reference]'),
    description: quickDialog.querySelector('[data-rosa-quick-description]'),
    media: quickDialog.querySelector('[data-rosa-quick-media]'),
    configurationField: quickDialog.querySelector('[data-rosa-quick-configuration-field]'),
    configuration: quickDialog.querySelector('[data-rosa-quick-configuration]'),
    configurationHint: quickDialog.querySelector('[data-rosa-quick-configuration-hint]'),
    quantity: quickDialog.querySelector('[data-rosa-quick-quantity]'),
    confirm: quickDialog.querySelector('[data-rosa-quick-confirm]'),
  };

  const quickFocusables = () => Array.from(quickDialog.querySelectorAll(
    'button:not([disabled]), input:not([disabled]), select:not([disabled]), [href], [tabindex]:not([tabindex="-1"])',
  )).filter((node) => node instanceof HTMLElement && !node.hidden && node.getClientRects().length > 0);

  const updateQuickConfirmState = () => {
    if (!(quickFields.confirm instanceof HTMLButtonElement)) return;
    const hasConfiguration = !quickSelection?.isVariable
      || (quickFields.configuration instanceof HTMLSelectElement && quickFields.configuration.value !== '');
    const validQuantity = quickFields.quantity instanceof HTMLInputElement
      && Number.isSafeInteger(Number(quickFields.quantity.value)) && Number(quickFields.quantity.value) > 0;
    quickFields.confirm.disabled = !hasConfiguration || !validQuantity;
  };

  const updateQuickSelectionImage = () => {
    if (!(quickFields.media instanceof HTMLElement)) return;
    const selected = quickFields.configuration instanceof HTMLSelectElement
      ? quickFields.configuration.selectedOptions[0]
      : null;
    const imageUrl = basket.safeImageUrl(selected?.dataset.imageUrl || quickSelection?.image);
    quickFields.media.replaceChildren();
    if (imageUrl === '') {
      quickFields.media.hidden = true;
      return;
    }
    const image = document.createElement('img');
    image.src = imageUrl;
    image.alt = '';
    image.loading = 'lazy';
    quickFields.media.append(image);
    quickFields.media.hidden = false;
  };

  const closeQuickDialog = ({ restoreFocus = true } = {}) => {
    if (quickDialog.hidden) return;
    quickDialog.hidden = true;
    document.body.classList.remove('rosa-quote-quick-dialog-open');
    const target = quickPreviousFocus instanceof HTMLElement && quickPreviousFocus.isConnected
      ? quickPreviousFocus
      : null;
    quickPreviousFocus = null;
    quickSelection = null;
    if (restoreFocus) target?.focus();
  };

  const openQuickDialog = (button) => {
    if (!(button instanceof HTMLButtonElement)) return;
    const card = button.closest('.rosa-preview-product:not(.rosa-preview-product--family)');
    if (!(card instanceof HTMLElement)) return;
    const productId = Number(button.dataset.productId || '0');
    const productType = button.dataset.productType === 'variable' ? 'variable' : 'simple';
    const sku = String(button.dataset.sku || '').trim();
    if (!Number.isInteger(productId) || productId <= 0 || sku === '') return;

    quickSelection = {
      productId,
      productType,
      sku,
      title: normalizeBrandCopy(String(button.dataset.productName || card.querySelector('h3')?.textContent || '').trim()),
      description: normalizeBrandCopy(String(button.dataset.productDescription || '').trim()),
      image: String(button.dataset.productImage || '').trim(),
      isVariable: productType === 'variable',
    };
    window.dispatchEvent(new CustomEvent('rosa:overlay-open', { detail: 'quick-add' }));
    quickPreviousFocus = document.activeElement instanceof HTMLElement ? document.activeElement : button;

    if (quickFields.title) quickFields.title.textContent = normalizeBrandCopy(quickSelection.title);
    if (quickFields.reference) quickFields.reference.textContent = `${copy.sku}: ${sku}`;
    if (quickFields.description) {
      quickFields.description.textContent = normalizeBrandCopy(quickSelection.description);
      quickFields.description.hidden = quickSelection.description === '';
    }
    updateQuickSelectionImage();
    if (quickFields.quantity instanceof HTMLInputElement) {
      quickFields.quantity.value = '1';
      quickFields.quantity.setCustomValidity('');
      quickFields.quantity.removeAttribute('aria-invalid');
      const error = quickDialog.querySelector('[data-rosa-quantity-error]');
      if (error) error.hidden = true;
    }
    if (quickFields.configuration instanceof HTMLSelectElement) {
      quickFields.configuration.replaceChildren();
      const choose = document.createElement('option');
      choose.value = '';
      choose.textContent = copy.quickChoose;
      quickFields.configuration.append(choose);
      const template = card.querySelector('template[data-rosa-quick-configurations]');
      if (template instanceof HTMLTemplateElement) {
        quickFields.configuration.append(...Array.from(template.content.querySelectorAll('option')).map((option) => option.cloneNode(true)));
      }
      const hasOptions = quickFields.configuration.options.length > 1;
      if (quickFields.configurationField instanceof HTMLElement) quickFields.configurationField.hidden = !quickSelection.isVariable;
      if (quickFields.configurationHint instanceof HTMLElement) {
        quickFields.configurationHint.textContent = hasOptions ? '' : (isArabic ? 'لا تتوفر تكوينات منشورة لهذا المنتج.' : 'No published configurations are available for this product.');
        quickFields.configurationHint.hidden = !quickSelection.isVariable || hasOptions;
      }
      quickFields.configuration.disabled = !hasOptions;
    } else if (quickFields.configurationField instanceof HTMLElement) {
      quickFields.configurationField.hidden = true;
    }
    updateQuickConfirmState();
    quickDialog.hidden = false;
    document.body.classList.add('rosa-quote-quick-dialog-open');
    requestAnimationFrame(() => {
      if (quickDialog.hidden || !quickSelection) return;
      const focusTarget = quickSelection.isVariable && quickFields.configuration instanceof HTMLSelectElement && !quickFields.configuration.disabled
        ? quickFields.configuration
        : quickDialog.querySelector('[data-rosa-quick-quantity]');
      (focusTarget instanceof HTMLElement ? focusTarget : quickDialog.querySelector('[data-rosa-quick-close]'))?.focus();
    });
  };

  const confirmQuickSelection = () => {
    if (!quickSelection || !(quickFields.quantity instanceof HTMLInputElement)) return;
    const quantity = Number(quickFields.quantity.value);
    if (!Number.isSafeInteger(quantity) || quantity <= 0) {
      quickFields.quantity.reportValidity();
      return;
    }
    let variationId = 0;
    let sku = quickSelection.sku;
    let configuration = '';
    if (quickSelection.isVariable) {
      const selected = quickFields.configuration instanceof HTMLSelectElement ? quickFields.configuration.selectedOptions[0] : null;
      variationId = Number(selected?.dataset.variationId || '0');
      sku = String(selected?.dataset.sku || '').trim();
      configuration = String(selected?.dataset.configurationLabel || selected?.textContent || '').trim();
      if (!Number.isInteger(variationId) || variationId <= 0 || sku === '') return;
    }
    const selectedImage = quickSelection.isVariable && quickFields.configuration instanceof HTMLSelectElement
      ? String(quickFields.configuration.selectedOptions[0]?.dataset.imageUrl || quickSelection.image).trim()
      : quickSelection.image;
    const item = {
      productId: quickSelection.productId,
      variationId,
      sku,
      quantity,
      displayTitle: quickSelection.title,
      ...(configuration ? { displayConfiguration: configuration } : {}),
      ...(selectedImage ? { displayImage: selectedImage } : {}),
    };
    rememberMetadata(item, quickSelection.title, configuration);
    basket.add(item);
    syncReviewUi();
    showFeedback();
    closeQuickDialog();
  };

  const renderDrawer = () => {
    if (!(drawerItems instanceof HTMLElement) || !(drawerEmpty instanceof HTMLElement)) return;
    collectPageMetadata();
    const state = basket.getState();
    drawerItems.replaceChildren();
    drawerEmpty.hidden = state.items.length > 0;

    state.items.forEach((item) => {
      const details = metadata.get(identityKey(item)) || {};
      const displayTitle = details.title || item.displayTitle || '';
      const title = displayTitle ? normalizeBrandCopy(displayTitle) : item.sku;
      const configuration = normalizeBrandCopy(details.configuration || item.displayConfiguration || '');

      const article = document.createElement('article');
      article.className = 'rosa-preview-quote-drawer__item';
      article.setAttribute('data-rosa-quote-drawer-item', '');
      article.setAttribute('data-sku', item.sku);
      article.dataset.productId = String(item.productId);
      article.dataset.variationId = String(item.variationId);
      article.innerHTML = `
        <div class="rosa-preview-quote-drawer__item-media" data-rosa-quote-item-media></div>
        <div class="rosa-preview-quote-drawer__item-copy">
          <h3 data-rosa-quote-item-title></h3>
          <p data-rosa-quote-item-sku></p>
          <p data-rosa-quote-item-configuration></p>
        </div>
        <div class="rosa-preview-quote-drawer__item-actions">
          <label class="screen-reader-text"></label>
          <input type="number" min="1" step="1" inputmode="numeric" data-rosa-quote-drawer-quantity>
          <button type="button" data-rosa-quote-remove>${copy.remove}</button>
        </div>`;

      const titleNode = article.querySelector('[data-rosa-quote-item-title]');
      const skuNode = article.querySelector('[data-rosa-quote-item-sku]');
      const configurationNode = article.querySelector('[data-rosa-quote-item-configuration]');
      const quantity = article.querySelector('[data-rosa-quote-drawer-quantity]');
      const quantityLabel = article.querySelector('label');
      const remove = article.querySelector('[data-rosa-quote-remove]');

      const media = article.querySelector('[data-rosa-quote-item-media]');
      const imageUrl = basket.safeImageUrl(item.displayImage);
      if (media && imageUrl) {
        const image = document.createElement('img');
        image.src = imageUrl; image.alt = ''; image.loading = 'lazy';
        image.addEventListener('error', () => image.remove(), { once: true });
        media.append(image);
      }
      if (titleNode) titleNode.textContent = title;
      if (skuNode) skuNode.textContent = `${copy.sku}: ${item.sku}`;
      if (configurationNode) {
        configurationNode.textContent = configuration !== '' && configuration !== item.sku
          ? `${copy.configuration}: ${configuration}`
          : '';
        configurationNode.hidden = configurationNode.textContent === '';
      }
      if (quantity instanceof HTMLInputElement) {
        const inputId = `rosa-quote-drawer-quantity-${item.productId}-${item.variationId}`;
        quantity.id = inputId;
        quantity.value = String(item.quantity);
        quantity.setAttribute('aria-label', `${copy.quantity}: ${title}`);
        if (quantityLabel instanceof HTMLLabelElement) {
          quantityLabel.htmlFor = inputId;
          quantityLabel.textContent = `${copy.quantity}: ${title}`;
        }
      }
      if (remove instanceof HTMLButtonElement) {
        remove.setAttribute('aria-label', `${copy.remove}: ${title}`);
      }

      drawerItems.append(article);
    });
  };

  const syncCounts = () => {
    const count = totalQuantity();
    if (reviewCount instanceof HTMLElement) reviewCount.textContent = String(count);
    reviewTrigger.setAttribute('aria-label', `${copy.review}: ${count}`);
  };

  const syncReviewUi = () => {
    syncCounts();
    renderDrawer();
  };

  const showFeedback = () => {
    feedback.textContent = copy.added;
    feedback.hidden = false;
    if (feedbackTimer !== null) window.clearTimeout(feedbackTimer);
    feedbackTimer = window.setTimeout(() => {
      feedback.hidden = true;
    }, 4000);
  };

  const enhanceProductDetailConfigurations = () => {
    const productId = productIdFromBody();
    if (!Number.isInteger(productId) || productId <= 0) return;

    document.querySelectorAll('.rosa-product-detail__configuration[data-variation-id]').forEach((configuration) => {
      if (!(configuration instanceof HTMLElement)) return;
      if (configuration.querySelector('[data-rosa-add-to-quote]')) return;

      const variationId = Number(configuration.dataset.variationId || '0');
      const sku = (configuration.querySelector('dl dd')?.textContent || '').trim();
      if (!Number.isInteger(variationId) || variationId <= 0 || sku === '') return;

      const controls = document.createElement('div');
      controls.className = 'rosa-product-detail__quote-controls';
      controls.setAttribute('data-rosa-quote-item', '');

      const label = document.createElement('label');
      label.className = 'screen-reader-text';
      const inputId = `rosa-product-quote-quantity-${variationId}`;
      label.htmlFor = inputId;
      label.textContent = copy.quantity;

      const quantity = document.createElement('input');
      quantity.id = inputId;
      quantity.type = 'number';
      quantity.min = '1';
      quantity.step = '1';
      quantity.value = '1';
      quantity.inputMode = 'numeric';
      quantity.setAttribute('data-rosa-quote-quantity', '');
      quantity.setAttribute('aria-label', copy.quantity);

      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'rosa-preview-button rosa-preview-button--accent';
      button.setAttribute('data-rosa-add-to-quote', '');
      button.dataset.productId = String(productId);
      button.dataset.variationId = String(variationId);
      button.dataset.sku = sku;
      button.textContent = copy.add;

      controls.append(label, quantity, button);
      configuration.append(controls);
    });
  };

  const selectedIdentity = (button) => {
    const container = button.closest('[data-rosa-quote-item]');
    if (!(container instanceof HTMLElement)) return null;

    const productId = Number(button.dataset.productId || '0');
    const quantityInput = container.querySelector('input[data-rosa-quote-quantity]');
    const quantity = Number(quantityInput?.value ?? '');
    let variationId = Number(button.dataset.variationId || '0');
    let sku = (button.dataset.sku || '').trim();
    let configuration = sku;

    const selector = container.querySelector('[data-rosa-quote-configuration]');
    if (selector instanceof HTMLSelectElement) {
      const option = selector.selectedOptions[0];
      variationId = Number(option?.dataset.variationId || '0');
      sku = (option?.dataset.sku || '').trim();
      configuration = (option?.dataset.configurationLabel || option?.textContent || sku).trim();
    }

    if (!Number.isInteger(productId) || productId <= 0) return null;
    if (!Number.isInteger(variationId) || variationId < 0) return null;
    if (sku === '') return null;
    if (!Number.isSafeInteger(quantity) || quantity <= 0) { quantityInput?.reportValidity(); return null; }

    const cardTitle = (container.closest('.rosa-preview-product')?.querySelector('h3')?.textContent || '').trim();
    const productTitle = (document.querySelector('.rosa-product-detail__summary h1')?.textContent || '').trim();
    const title = cardTitle || productTitle ? normalizeBrandCopy(cardTitle || productTitle) : sku;
    let image = (button.dataset.productImage || '').trim();
    if (selector instanceof HTMLSelectElement) {
      image = (selector.selectedOptions[0]?.dataset.imageUrl || image).trim();
    }
    return { item: { productId, variationId, sku, quantity, ...(image ? { displayImage: image } : {}) }, title, configuration: normalizeBrandCopy(configuration) };
  };

  const closeDrawer = (restoreFocus = true) => {
    if (drawer.hidden) return;
    drawer.hidden = true;
    backdrop.hidden = true;
    reviewTrigger.setAttribute('aria-expanded', 'false');
    document.body.classList.remove('rosa-quote-drawer-open');
    if (restoreFocus) reviewTrigger.focus();
  };

  const openDrawer = () => {
    window.dispatchEvent(new CustomEvent('rosa:overlay-open', { detail: 'basket' }));
    renderDrawer();
    drawer.hidden = false;
    backdrop.hidden = false;
    reviewTrigger.setAttribute('aria-expanded', 'true');
    document.body.classList.add('rosa-quote-drawer-open');
    const close = drawer.querySelector('[data-rosa-quote-drawer-close]');
    if (close instanceof HTMLElement) close.focus();
  };

  const focusableInDrawer = () => Array.from(drawer.querySelectorAll(
    'button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), a[href], [tabindex]:not([tabindex="-1"])',
  )).filter((node) => node instanceof HTMLElement && !node.hidden && node.getClientRects().length > 0);

  enhanceProductDetailConfigurations();
  collectPageMetadata();
  syncReviewUi();

  window.addEventListener('rosa:quote-basket-change', syncReviewUi);

  window.addEventListener('rosa:overlay-open', (event) => {
    if (event.detail !== 'basket' && !drawer.hidden) closeDrawer(false);
    if (event.detail !== 'quick-add' && !quickDialog.hidden) closeQuickDialog({ restoreFocus: false });
  });
  reviewTrigger.addEventListener('click', openDrawer);
  backdrop.addEventListener('click', closeDrawer);

  document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;
    const quickButton = event.target.closest('[data-rosa-quick-add]');
    if (quickButton instanceof HTMLButtonElement) {
      event.preventDefault();
      openQuickDialog(quickButton);
      return;
    }
    if (event.target.closest('[data-rosa-quick-close], [data-rosa-quick-backdrop]')) {
      closeQuickDialog();
      return;
    }
    if (event.target.closest('[data-rosa-quick-confirm]')) {
      confirmQuickSelection();
    }
  });

  quickFields.configuration?.addEventListener('change', () => {
    updateQuickConfirmState();
    updateQuickSelectionImage();
  });
  quickFields.quantity?.addEventListener('input', () => {
    if (!(quickFields.quantity instanceof HTMLInputElement)) return;
    const numeric = Number(quickFields.quantity.value);
    const valid = Number.isSafeInteger(numeric) && numeric > 0;
    const message = isArabic ? 'أدخل عدداً صحيحاً يبدأ من 1.' : 'Enter a whole number of 1 or more.';
    quickFields.quantity.setCustomValidity(valid ? '' : message);
    quickFields.quantity.setAttribute('aria-invalid', String(!valid));
    const error = quickDialog.querySelector('[data-rosa-quantity-error]');
    if (error) { error.textContent = valid ? '' : message; error.hidden = valid; }
    updateQuickConfirmState();
  });

  drawer.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;
    if (event.target.closest('[data-rosa-quote-drawer-close]')) {
      closeDrawer();
      return;
    }

    const remove = event.target.closest('[data-rosa-quote-remove]');
    if (!(remove instanceof HTMLButtonElement)) return;
    const line = remove.closest('[data-rosa-quote-drawer-item]');
    if (!(line instanceof HTMLElement)) return;
    basket.remove({
      productId: Number(line.dataset.productId || '0'),
      variationId: Number(line.dataset.variationId || '0'),
      sku: line.dataset.sku || '',
    });
  });

  drawer.addEventListener('change', (event) => {
    if (!(event.target instanceof HTMLInputElement) || !event.target.matches('[data-rosa-quote-drawer-quantity]')) return;
    const line = event.target.closest('[data-rosa-quote-drawer-item]');
    if (!(line instanceof HTMLElement)) return;
    const nextQuantity = Number(event.target.value);
    if (!Number.isSafeInteger(nextQuantity) || nextQuantity <= 0) {
      event.target.setCustomValidity(isArabic ? 'أدخل عدداً صحيحاً يبدأ من 1.' : 'Enter a whole number of 1 or more.');
      event.target.reportValidity();
      return;
    }
    event.target.setCustomValidity('');
    basket.setQuantity({
      productId: Number(line.dataset.productId || '0'),
      variationId: Number(line.dataset.variationId || '0'),
      sku: line.dataset.sku || '',
    }, nextQuantity);
  });

  document.addEventListener('keydown', (event) => {
    if (!quickDialog.hidden) {
      if (event.key === 'Escape') {
        event.preventDefault();
        closeQuickDialog();
        return;
      }
      if (event.key === 'Tab') {
        const focusable = quickFocusables();
        if (focusable.length === 0) {
          event.preventDefault();
          quickDialog.querySelector('[data-rosa-quick-close]')?.focus();
          return;
        }
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) {
          event.preventDefault();
          last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
          event.preventDefault();
          first.focus();
        }
      }
      return;
    }
    if (drawer.hidden) return;
    if (event.key === 'Escape') {
      event.preventDefault();
      closeDrawer();
      return;
    }
    if (event.key !== 'Tab') return;

    const focusable = focusableInDrawer();
    if (focusable.length === 0) {
      event.preventDefault();
      drawer.focus();
      return;
    }
    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  });

  document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;
    const button = event.target.closest('[data-rosa-add-to-quote]');
    if (!(button instanceof HTMLButtonElement)) return;

    const selection = selectedIdentity(button);
    if (!selection) return;

    rememberMetadata(selection.item, selection.title, selection.configuration);
    basket.add({
      ...selection.item,
      displayTitle: selection.title,
      ...(selection.item.displayImage ? { displayImage: selection.item.displayImage } : {}),
      ...(selection.configuration && selection.configuration !== selection.item.sku
        ? { displayConfiguration: selection.configuration }
        : {}),
    });
    syncReviewUi();
    showFeedback();
  });
})();
