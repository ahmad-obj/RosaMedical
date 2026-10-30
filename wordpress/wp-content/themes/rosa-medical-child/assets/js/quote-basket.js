(() => {
  'use strict';

  const storageKey = 'rosa_quote_basket_v1';
  const version = 1;
  const legacyAliases = new Map();
  const aliasRows = window.RosaQuoteBasketConfig?.legacyAliases;

  if (Array.isArray(aliasRows)) {
    aliasRows.forEach((alias) => {
      const source = alias?.source;
      const target = alias?.target;
      const sourceProductId = Number(source?.productId);
      const sourceVariationId = source?.variationId == null ? 0 : Number(source.variationId);
      const sourceSku = typeof source?.sku === 'string' ? source.sku.trim() : '';
      const targetIdentity = target && typeof target === 'object' ? {
        productId: Number(target.productId),
        variationId: target.variationId == null ? 0 : Number(target.variationId),
        sku: typeof target.sku === 'string' ? target.sku.trim() : '',
      } : null;
      if (!Number.isInteger(sourceProductId) || sourceProductId <= 0
        || !Number.isInteger(sourceVariationId) || sourceVariationId < 0 || sourceSku === ''
        || !targetIdentity || !Number.isInteger(targetIdentity.productId) || targetIdentity.productId <= 0
        || !Number.isInteger(targetIdentity.variationId) || targetIdentity.variationId < 0
        || (sourceVariationId === 0) !== (targetIdentity.variationId === 0)
        || targetIdentity.sku === '') return;
      legacyAliases.set(JSON.stringify([sourceProductId, sourceVariationId, sourceSku]), {
        target: targetIdentity,
        title: typeof alias.title === 'string' ? alias.title.trim().slice(0, 180) : '',
        configuration: typeof alias.configuration === 'string' ? alias.configuration.trim().slice(0, 240) : '',
        image: typeof alias.imageUrl === 'string' ? alias.imageUrl.trim().slice(0, 500) : '',
      });
    });
  }

  const emptyState = () => ({ version, items: [] });

  const cloneState = (state) => ({
    version,
    items: state.items.map((item) => ({ ...item })),
  });

  const normalizeIdentity = (value) => {
    if (!value || typeof value !== 'object') return null;

    const productId = Number(value.productId);
    const variationId = value.variationId == null ? 0 : Number(value.variationId);
    const sku = typeof value.sku === 'string' ? value.sku.trim() : '';

    if (!Number.isInteger(productId) || productId <= 0) return null;
    if (!Number.isInteger(variationId) || variationId < 0) return null;
    if (sku === '') return null;

    return { productId, variationId, sku };
  };

  const normalizeQuantity = (value, fallback = 1) => {
    const quantity = Number(value);
    return Number.isSafeInteger(quantity) && quantity > 0 ? quantity : fallback;
  };

  const normalizeItem = (value) => {
    const sourceIdentity = normalizeIdentity(value);
    if (!sourceIdentity) return null;
    const alias = legacyAliases.get(JSON.stringify([sourceIdentity.productId, sourceIdentity.variationId, sourceIdentity.sku]));
    const identity = alias ? alias.target : sourceIdentity;
    if (!identity) return null;

    const displayTitle = alias?.title || (typeof value.displayTitle === 'string'
      ? value.displayTitle.trim().slice(0, 180)
      : '');
    const displayConfiguration = alias
      ? alias.configuration
      : (typeof value.displayConfiguration === 'string'
      ? value.displayConfiguration.trim().slice(0, 240)
      : '');
    const displayImage = alias?.image || (typeof value.displayImage === 'string'
      ? value.displayImage.trim().slice(0, 500)
      : '');

    return {
      ...identity,
      quantity: normalizeQuantity(value.quantity, 1),
      ...(typeof value.selectionId === 'string' && /^[a-zA-Z0-9.-]{1,100}$/.test(value.selectionId) ? { selectionId: value.selectionId } : {}),
      ...(displayTitle ? { displayTitle } : {}),
      ...(displayConfiguration ? { displayConfiguration } : {}),
      ...(displayImage ? { displayImage } : {}),
    };
  };

  const identityKey = (value) => {
    const identity = normalizeIdentity(value);
    return identity ? JSON.stringify([identity.productId, identity.variationId, identity.sku]) : null;
  };

  let storageWriteFailed = false;
  const persist = (state) => {
    const safeState = cloneState(state);
    try {
      window.localStorage.setItem(storageKey, JSON.stringify(safeState));
      storageWriteFailed = false;
    } catch {
      storageWriteFailed = true;
      // Keep the in-memory basket usable when storage is unavailable.
    }
    return safeState;
  };

  const hydrate = () => {
    try {
      const raw = window.localStorage.getItem(storageKey);
      if (!raw) return emptyState();

      const parsed = JSON.parse(raw);
      if (!parsed || parsed.version !== version || !Array.isArray(parsed.items)) {
        return emptyState();
      }

      const items = [];
      const indexByIdentity = new Map();

      for (const candidate of parsed.items) {
        const item = normalizeItem(candidate);
        if (!item) continue;

        const key = identityKey(item);
        if (indexByIdentity.has(key)) {
          const index = indexByIdentity.get(key);
          items[index].quantity += item.quantity;
          continue;
        }

        indexByIdentity.set(key, items.length);
        items.push(item);
      }

      return { version, items };
    } catch {
      return emptyState();
    }
  };

  let state = hydrate();
  if (legacyAliases.size > 0) {
    // Migrate matching persisted identities immediately so future pages/reloads
    // no longer depend on the legacy source record being present.
    state = persist(state);
  }

  const getState = () => cloneState(state);

  const announceChange = () => {
    window.dispatchEvent(new CustomEvent('rosa:quote-basket-change', {
      detail: getState(),
    }));
  };

  const add = (candidate) => {
    const item = normalizeItem(candidate);
    if (!item) return getState();

    const key = identityKey(item);
    const existing = state.items.find((entry) => identityKey(entry) === key);

    if (existing) {
      if (!Number.isSafeInteger(existing.quantity + item.quantity)) return getState();
      existing.quantity += item.quantity;
    } else {
      const selectionId = window.crypto?.randomUUID?.() || `${Date.now().toString(36)}.${Math.random().toString(36).slice(2)}`;
      state.items.push({ ...item, selectionId });
    }

    state = persist(state);
    announceChange();
    return getState();
  };

  const remove = (identity) => {
    const key = identityKey(identity);
    if (!key) return getState();

    state.items = state.items.filter((entry) => identityKey(entry) !== key);
    state = persist(state);
    announceChange();
    return getState();
  };

  const setQuantity = (identity, nextQuantity) => {
    const key = identityKey(identity);
    const quantity = normalizeQuantity(nextQuantity, 0);
    if (!key || quantity <= 0) return getState();

    const existing = state.items.find((entry) => identityKey(entry) === key);
    if (!existing) return getState();

    existing.quantity = quantity;
    state = persist(state);
    announceChange();
    return getState();
  };

  const clear = () => {
    state = persist(emptyState());
    announceChange();
    return getState();
  };

  // Complete only the submitted units; selections made during the request survive.
  const complete = (submittedItems) => {
    try { if (!storageWriteFailed && window.localStorage.getItem(storageKey)) state = hydrate(); } catch { /* Use memory when storage is unavailable. */ }
    const submitted = new Map((Array.isArray(submittedItems) ? submittedItems : [])
      .map(normalizeItem).filter(Boolean).map((item) => [identityKey(item), item]));
    state.items = state.items.map((item) => {
      const completed = submitted.get(identityKey(item));
      if (!completed || completed.selectionId !== item.selectionId) return item;
      return { ...item, quantity: item.quantity - completed.quantity };
    })
      .filter((item) => item.quantity > 0);
    state = persist(state);
    announceChange();
    return getState();
  };

  window.addEventListener('storage', (event) => {
    if (storageWriteFailed) return;
    if (event.storageArea !== window.localStorage || (event.key !== storageKey && event.key !== null)) return;
    state = hydrate();
    announceChange();
  });

  const revalidate = (canonicalItems) => {
    const allowed = new Set();

    if (Array.isArray(canonicalItems)) {
      for (const candidate of canonicalItems) {
        if (!candidate || candidate.published !== true) continue;
        const key = identityKey(candidate);
        if (key) allowed.add(key);
      }
    }

    state.items = state.items.filter((entry) => allowed.has(identityKey(entry)));
    state = persist(state);
    announceChange();
    return getState();
  };

  const safeImageUrl = (value) => {
    if (!String(value || '').trim()) return '';
    try {
      const url = new URL(String(value || ''), window.location.origin);
      return ['http:', 'https:'].includes(url.protocol) && url.origin === window.location.origin && !url.username && !url.password ? url.href : '';
    } catch { return ''; }
  };

  window.RosaQuoteBasket = Object.freeze({
    storageKey,
    version,
    safeImageUrl,
    getState,
    add,
    remove,
    setQuantity,
    clear,
    complete,
    revalidate,
  });
})();
