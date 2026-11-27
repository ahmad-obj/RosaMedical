/**
 * Rosa Medical - Shop Filters & Autocomplete
 */
(() => {
  'use strict';

  // ==========================================================================
  // Live Search Autocomplete Dropdown
  // ==========================================================================
  const searchInput = document.querySelector('input#rosa-live-shop-search');
  if (searchInput instanceof HTMLInputElement) {
    const isArabic = (document.documentElement.lang || '').toLowerCase().startsWith('ar') || document.documentElement.dir === 'rtl';
    const form = searchInput.closest('form');
    
    // Ensure container is relative for absolute positioning of dropdown
    if (form instanceof HTMLElement) {
      form.style.position = 'relative';
    }

    let dropdown = document.querySelector('.rosa-search-autocomplete');
    if (!dropdown) {
      dropdown = document.createElement('div');
      dropdown.className = 'rosa-search-autocomplete';
      dropdown.hidden = true;
      dropdown.setAttribute('role', 'listbox');
      dropdown.setAttribute('aria-label', isArabic ? 'اقتراحات البحث' : 'Search suggestions');
      searchInput.parentElement?.appendChild(dropdown);
    }

    let debounceTimer = null;
    let activeIndex = -1;
    let currentResults = [];
    let requestSequence = 0;

    const escapeHtml = (value) => String(value ?? '')
      .replaceAll('&', '&amp;')
      .replaceAll('<', '&lt;')
      .replaceAll('>', '&gt;')
      .replaceAll('"', '&quot;')
      .replaceAll("'", '&#039;');

    const safeProductUrl = (value) => {
      try {
        const url = new URL(String(value || ''), window.location.origin);
        return url.origin === window.location.origin ? url.href : '#';
      } catch (_) {
        return '#';
      }
    };

    const closeDropdown = () => {
      requestSequence += 1;
      if (dropdown) dropdown.hidden = true;
      activeIndex = -1;
      currentResults = [];
    };

    const renderResults = (items, query) => {
      currentResults = items;
      activeIndex = -1;
      if (!dropdown) return;
      const queryLabel = escapeHtml(query);

      if (!items || items.length === 0) {
        dropdown.innerHTML = `
          <div class="rosa-search-autocomplete__empty">
            ${isArabic ? `لم يتم العثور على أدوات تطابق "${queryLabel}"` : `No instruments found matching "${queryLabel}"`}
          </div>`;
        dropdown.hidden = false;
        return;
      }

      const itemsHtml = items.map((item, idx) => `
        <a href="${escapeHtml(safeProductUrl(item.url))}" class="rosa-search-autocomplete__item" role="option" data-index="${idx}">
          <div class="rosa-search-autocomplete__thumb">
            ${item.thumbnail ? `<img src="${escapeHtml(item.thumbnail)}" alt="" loading="lazy">` : `<span class="rosa-search-autocomplete__no-thumb" aria-hidden="true">${isArabic ? 'روسا' : 'ROSA'}</span>`}
          </div>
          <div class="rosa-search-autocomplete__info">
            <span class="rosa-search-autocomplete__title">${escapeHtml(item.name)}</span>
            <div class="rosa-search-autocomplete__meta">
              ${item.family ? `<span class="rosa-search-autocomplete__family">${escapeHtml(item.family)}</span>` : ''}
              ${(item.matchedSku || item.sku) ? `<span class="rosa-search-autocomplete__sku">REF: ${escapeHtml(item.matchedSku || item.sku)}</span>` : ''}
            </div>
          </div>
          <span class="rosa-search-autocomplete__arrow" aria-hidden="true">${isArabic ? '←' : '→'}</span>
        </a>
      `).join('');

      dropdown.innerHTML = `
        <div class="rosa-search-autocomplete__header">
          ${isArabic ? 'الأدوات المقترحة' : 'Suggested Instruments'}
        </div>
        <div class="rosa-search-autocomplete__list">
          ${itemsHtml}
        </div>
        <div class="rosa-search-autocomplete__footer">
          <a href="${form?.getAttribute('action') || '/shop/'}?s=${encodeURIComponent(query)}" class="rosa-search-autocomplete__all">
            ${isArabic ? `عرض جميع النتائج لـ "${queryLabel}"` : `View all results for "${queryLabel}"`} ${isArabic ? '←' : '→'}
          </a>
        </div>
      `;
      dropdown.hidden = false;
    };

    const updateHighlight = () => {
      if (!dropdown) return;
      const elements = dropdown.querySelectorAll('.rosa-search-autocomplete__item');
      elements.forEach((el, idx) => {
        el.classList.toggle('is-highlighted', idx === activeIndex);
        if (idx === activeIndex) {
          el.scrollIntoView({ block: 'nearest' });
        }
      });
    };

    searchInput.addEventListener('input', () => {
      clearTimeout(debounceTimer);
      const query = searchInput.value.trim();
      if (query.length < 2) {
        closeDropdown();
        return;
      }

      const requestId = ++requestSequence;
      debounceTimer = setTimeout(async () => {
        try {
          const langParam = isArabic ? '&lang=ar' : '&lang=en';
          const res = await fetch(`/wp-json/rosa/v1/search?q=${encodeURIComponent(query)}${langParam}`);
          if (!res.ok) throw new Error('Search failed');
          const data = await res.json();
          if (requestId !== requestSequence || searchInput.value.trim() !== query) return;
          renderResults(data, query);
        } catch (err) {
          console.warn('Search autocomplete error:', err);
        }
      }, 250);
    });

    searchInput.addEventListener('keydown', (event) => {
      if (dropdown.hidden || currentResults.length === 0) return;

      if (event.key === 'ArrowDown') {
        event.preventDefault();
        activeIndex = (activeIndex + 1) % currentResults.length;
        updateHighlight();
      } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        activeIndex = (activeIndex - 1 + currentResults.length) % currentResults.length;
        updateHighlight();
      } else if (event.key === 'Enter') {
        if (activeIndex >= 0 && activeIndex < currentResults.length) {
          event.preventDefault();
          window.location.href = currentResults[activeIndex].url;
        }
      } else if (event.key === 'Escape') {
        closeDropdown();
      }
    });

    document.addEventListener('click', (event) => {
      if (!form?.contains(event.target)) {
        closeDropdown();
      }
    });
  }

  // ==========================================================================
  // Amazon-Style Faceted Sidebar Filters & Shop Grid Engine
  // ==========================================================================
  const shopContainer = document.querySelector('.rosa-shop-container');
  if (shopContainer instanceof HTMLElement) {
    const isArabic = (document.documentElement.lang || '').toLowerCase().startsWith('ar') || document.documentElement.dir === 'rtl';
    const sidebar = shopContainer.querySelector('[data-rosa-shop-sidebar]');
    const grid = shopContainer.querySelector('[data-rosa-products-grid]');
    const rawItems = Array.from(shopContainer.querySelectorAll('[data-product-card-wrap]'));
    const items = rawItems.map((el, index) => ({
      el,
      originalIndex: index,
      family: el.getAttribute('data-family') || '',
      profile: el.getAttribute('data-profile') || '',
      grade: el.getAttribute('data-grade') || '',
      length: el.getAttribute('data-length') || '',
      name: (el.getAttribute('data-name') || '').toLowerCase(),
      sku: (el.getAttribute('data-sku') || '').toLowerCase(),
    }));

    const filterInputs = Array.from(shopContainer.querySelectorAll('input[data-filter]'));
    const activeFiltersWrap = shopContainer.querySelector('[data-rosa-active-filters]');
    const chipsContainer = shopContainer.querySelector('[data-rosa-filter-chips]');
    const clearButtons = Array.from(shopContainer.querySelectorAll('[data-rosa-clear-filters]'));
    const sortSelect = shopContainer.querySelector('[data-rosa-sort]');
    const countLabel = shopContainer.querySelector('[data-rosa-results-count]');
    const emptyState = shopContainer.querySelector('[data-rosa-empty-state]');
    const toggleBtn = shopContainer.querySelector('[data-rosa-filter-toggle]');
    const closeBtn = shopContainer.querySelector('[data-rosa-filter-close]');
    const activeCountBadge = shopContainer.querySelector('[data-rosa-active-count]');
    const pagination = shopContainer.querySelector('[data-rosa-shop-pagination]');
    const paginationPages = shopContainer.querySelector('[data-rosa-page-pages]');
    const previousPageButton = shopContainer.querySelector('[data-rosa-page-prev]');
    const nextPageButton = shopContainer.querySelector('[data-rosa-page-next]');
    const pageSize = 16;
    let currentPage = 1;
    let filteredItems = [];
    let previouslyFocused = null;
    let lockedBodyOverflow = null;

    // Mobile drawer backdrop
    let backdrop = document.querySelector('.rosa-shop-sidebar-backdrop');
    if (!backdrop) {
      backdrop = document.createElement('div');
      backdrop.className = 'rosa-shop-sidebar-backdrop';
      document.body.appendChild(backdrop);
    }

    const drawerFocusables = () => {
      if (!sidebar) return [];
      return Array.from(sidebar.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'))
        .filter((element) => element instanceof HTMLElement && element.checkVisibility());
    };

    const drawerIsOpen = () => Boolean(sidebar?.classList.contains('is-open'));

    const openDrawer = () => {
      previouslyFocused = document.activeElement instanceof HTMLElement ? document.activeElement : toggleBtn;
      sidebar?.classList.add('is-open');
      sidebar?.setAttribute('role', 'dialog');
      sidebar?.setAttribute('aria-modal', 'true');
      backdrop?.classList.add('is-active');
      backdrop?.setAttribute('aria-hidden', 'true');
      toggleBtn?.setAttribute('aria-expanded', 'true');
      lockedBodyOverflow = document.body.style.overflow;
      document.body.style.overflow = 'hidden';
      requestAnimationFrame(() => {
        const focusTarget = closeBtn instanceof HTMLElement ? closeBtn : drawerFocusables()[0];
        focusTarget?.focus();
      });
    };

    const closeDrawer = ({ restoreFocus = true } = {}) => {
      sidebar?.classList.remove('is-open');
      sidebar?.removeAttribute('role');
      sidebar?.removeAttribute('aria-modal');
      backdrop?.classList.remove('is-active');
      toggleBtn?.setAttribute('aria-expanded', 'false');
      document.body.style.overflow = lockedBodyOverflow ?? '';
      lockedBodyOverflow = null;
      if (restoreFocus) {
        const target = previouslyFocused instanceof HTMLElement && previouslyFocused.isConnected ? previouslyFocused : toggleBtn;
        requestAnimationFrame(() => target?.focus());
      }
    };

    toggleBtn?.addEventListener('click', openDrawer);
    closeBtn?.addEventListener('click', closeDrawer);
    backdrop.addEventListener('click', closeDrawer);
    document.addEventListener('keydown', (e) => {
      if (!drawerIsOpen()) return;
      if (e.key === 'Escape') {
        e.preventDefault();
        closeDrawer();
        return;
      }
      if (e.key !== 'Tab') return;
      const focusables = drawerFocusables();
      if (focusables.length === 0) {
        e.preventDefault();
        return;
      }
      const first = focusables[0];
      const last = focusables[focusables.length - 1];
      if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      }
    });
    document.addEventListener('focusin', (event) => {
      if (!drawerIsOpen() || sidebar?.contains(event.target)) return;
      drawerFocusables()[0]?.focus();
    });
    window.addEventListener('resize', () => {
      if (drawerIsOpen() && window.matchMedia('(min-width: 1025px)').matches) closeDrawer();
    });

    const getActiveFilters = () => {
      let family = 'all';
      const familyChecked = filterInputs.find(i => i.getAttribute('data-filter') === 'family' && i.checked);
      if (familyChecked && familyChecked.value) {
        family = familyChecked.value;
      }

      const profiles = filterInputs
        .filter(i => i.getAttribute('data-filter') === 'profile' && i.checked)
        .map(i => i.value);

      const grades = filterInputs
        .filter(i => i.getAttribute('data-filter') === 'grade' && i.checked)
        .map(i => i.value);

      const lengths = filterInputs
        .filter(i => i.getAttribute('data-filter') === 'length' && i.checked)
        .map(i => i.value);

      return { family, profiles, grades, lengths };
    };

    const itemMatches = (item, filters) => {
      const matchesAnyFacetValue = (itemValues, selectedValues) => {
        const values = itemValues.split(',').filter(Boolean);
        return selectedValues.some(value => values.includes(value));
      };

      if (filters.family !== 'all' && item.family !== filters.family) {
        return false;
      }
      if (filters.profiles.length > 0 && !matchesAnyFacetValue(item.profile, filters.profiles)) {
        return false;
      }
      if (filters.grades.length > 0 && !matchesAnyFacetValue(item.grade, filters.grades)) {
        return false;
      }
      if (filters.lengths.length > 0 && !matchesAnyFacetValue(item.length, filters.lengths)) {
        return false;
      }
      return true;
    };

    const updateFilterCounts = (currentFilters) => {
      const filterGroups = shopContainer.querySelectorAll('[data-filter-group]');
      filterGroups.forEach((group) => {
        const groupType = group.getAttribute('data-filter-group');
        const inputs = Array.from(group.querySelectorAll('input[data-filter]'));

        inputs.forEach((input) => {
          const val = input.value;
          // Calculate potential matches if this option is chosen along with all other groups' selections
          let potentialMatches = 0;

          if (groupType === 'family') {
            const testFilters = { ...currentFilters, family: val };
            potentialMatches = items.filter(it => itemMatches(it, testFilters)).length;
          } else if (groupType === 'profile') {
            const testProfiles = input.checked ? currentFilters.profiles : [...currentFilters.profiles, val];
            const testFilters = { ...currentFilters, profiles: testProfiles };
            potentialMatches = items.filter(it => itemMatches(it, testFilters)).length;
          } else if (groupType === 'grade') {
            const testGrades = input.checked ? currentFilters.grades : [...currentFilters.grades, val];
            const testFilters = { ...currentFilters, grades: testGrades };
            potentialMatches = items.filter(it => itemMatches(it, testFilters)).length;
          } else if (groupType === 'length') {
            const testLengths = input.checked ? currentFilters.lengths : [...currentFilters.lengths, val];
            const testFilters = { ...currentFilters, lengths: testLengths };
            potentialMatches = items.filter(it => itemMatches(it, testFilters)).length;
          }

          // Update count badge
          const countSpan = group.querySelector(`[data-count-${groupType}="${val}"]`);
          if (countSpan) {
            countSpan.textContent = `(${potentialMatches})`;
          }

          const optionLabel = input.closest('.rosa-filter-option');
          if (optionLabel) {
            if (potentialMatches === 0 && !input.checked && val !== 'all') {
              optionLabel.classList.add('is-disabled');
              input.disabled = true;
            } else {
              optionLabel.classList.remove('is-disabled');
              input.disabled = false;
            }
          }
        });
      });
    };

    const renderActiveChips = (filters) => {
      if (!chipsContainer || !activeFiltersWrap) return;
      chipsContainer.innerHTML = '';

      let totalActive = 0;
      const chips = [];

      if (filters.family !== 'all') {
        totalActive++;
        const input = filterInputs.find(i => i.getAttribute('data-filter') === 'family' && i.value === filters.family);
        const nameEl = input?.closest('.rosa-filter-option')?.querySelector('.rosa-filter-option__name');
        chips.push({
          label: nameEl?.textContent?.trim() || filters.family,
          filterType: 'family',
          value: filters.family,
        });
      }

      ['profile', 'grade', 'length'].forEach((groupType) => {
        const prop = groupType === 'profile' ? 'profiles' : groupType === 'grade' ? 'grades' : 'lengths';
        filters[prop].forEach((val) => {
          totalActive++;
          const input = filterInputs.find(i => i.getAttribute('data-filter') === groupType && i.value === val);
          const nameEl = input?.closest('.rosa-filter-option')?.querySelector('.rosa-filter-option__name');
          chips.push({
            label: nameEl?.textContent?.trim() || val,
            filterType: groupType,
            value: val,
          });
        });
      });

      if (totalActive === 0) {
        activeFiltersWrap.hidden = true;
        if (activeCountBadge) {
          activeCountBadge.hidden = true;
          activeCountBadge.textContent = '0';
        }
        return;
      }

      activeFiltersWrap.hidden = false;
      if (activeCountBadge) {
        activeCountBadge.hidden = false;
        activeCountBadge.textContent = String(totalActive);
      }

      chips.forEach((chip) => {
        const chipEl = document.createElement('span');
        chipEl.className = 'rosa-filter-chip';
        chipEl.innerHTML = `
          <span>${chip.label}</span>
          <button type="button" class="rosa-filter-chip__remove" aria-label="${isArabic ? 'إزالة الفلتر' : 'Remove filter'}">×</button>
        `;
        const removeBtn = chipEl.querySelector('.rosa-filter-chip__remove');
        removeBtn?.addEventListener('click', () => {
          if (chip.filterType === 'family') {
            const allRadio = filterInputs.find(i => i.getAttribute('data-filter') === 'family' && i.value === 'all');
            if (allRadio) allRadio.checked = true;
          } else {
            const targetInput = filterInputs.find(i => i.getAttribute('data-filter') === chip.filterType && i.value === chip.value);
            if (targetInput) targetInput.checked = false;
          }
          filterProducts();
        });
        chipsContainer.appendChild(chipEl);
      });
    };

    const featuredOrder = (products) => {
      const familyOrder = ['knives', 'scissors', 'punches', 'chisels', 'cutters'];
      const productsByFamily = new Map();
      products.forEach((product) => {
        const family = product.family || 'other';
        if (!productsByFamily.has(family)) {
          productsByFamily.set(family, { products: [], next: 0 });
        }
        productsByFamily.get(family).products.push(product);
      });

      const families = [...new Set([...familyOrder, ...productsByFamily.keys()])]
        .map((family) => productsByFamily.get(family))
        .filter(Boolean);
      const featured = [];
      while (featured.length < products.length) {
        const totalLeft = products.length - featured.length;
        const seats = Math.min(pageSize, totalLeft);
        const afterThisPage = totalLeft - seats;
        const active = families.filter((family) => family.next < family.products.length);
        const remainder = afterThisPage % pageSize;
        const futurePages = Math.floor(afterThisPage / pageSize) + Number(remainder >= active.length);
        const canMix = active.length <= pageSize;

        // Reserve one card per family on later pages when stock and page size
        // allow it, then distribute the extra seats across the larger families.
        const quotas = active.map((family) => {
          const remaining = family.products.length - family.next;
          const canReserve = canMix && remaining > futurePages;
          return {
            family,
            target: remaining * seats / totalLeft,
            limit: canReserve ? remaining - futurePages : remaining,
            count: canReserve || featured.length === 0 ? 1 : 0,
          };
        });
        let used = 0;
        quotas.forEach((quota) => {
          if (used < seats) used += quota.count;
          else quota.count = 0;
        });
        while (used < seats) {
          const best = quotas.reduce((current, quota) => {
            if (quota.count >= quota.limit) return current;
            return current === null || quota.target - quota.count > current.target - current.count
              ? quota : current;
          }, null);
          best.count += 1;
          used += 1;
        }

        // Round robin within the page, keeping the original order of products
        // within each family.
        for (let position = 0; position < seats; position += 1) {
          quotas.forEach(({ family, count }) => {
            if (position < count) {
              featured.push(family.products[family.next]);
              family.next += 1;
            }
          });
        }
      }
      return featured;
    };

    const sortGrid = () => {
      if (!grid || !sortSelect) return;
      const val = sortSelect.value;
      let sorted = [...items];

      if (val === 'alpha-asc') {
        sorted.sort((a, b) => a.name.localeCompare(b.name));
      } else if (val === 'alpha-desc') {
        sorted.sort((a, b) => b.name.localeCompare(a.name));
      } else if (val === 'sku') {
        sorted.sort((a, b) => a.sku.localeCompare(b.sku));
      } else {
        sorted = featuredOrder(sorted.sort((a, b) => a.originalIndex - b.originalIndex));
      }

      const orderedCards = document.createDocumentFragment();
      sorted.forEach((item) => orderedCards.appendChild(item.el));
      grid.appendChild(orderedCards);
      items.splice(0, items.length, ...sorted);
    };

    const fitCardTitles = () => {
      const titles = grid?.querySelectorAll('.rosa-preview-product__title') || [];
      titles.forEach((title) => {
        if (!(title instanceof HTMLElement)) return;
        if (title.clientWidth === 0) return;
        const link = title.querySelector('a');
        title.style.removeProperty('--rosa-card-title-size');
        const baseSize = Math.min(15, parseFloat(getComputedStyle(title).fontSize) || 14);
        let size = baseSize;
        const minimum = 10;
        title.style.setProperty('--rosa-card-title-size', `${size}px`);
        while (title.scrollWidth > title.clientWidth + 1 && size > minimum) {
          size = Math.max(minimum, size - .25);
          title.style.setProperty('--rosa-card-title-size', `${size}px`);
        }
        if (link instanceof HTMLElement) {
          const fullTitle = link.textContent?.trim() || '';
          if (fullTitle !== '') link.setAttribute('title', fullTitle);
        }
      });
    };

    const renderPagination = (total) => {
      if (!(pagination instanceof HTMLElement) || !(paginationPages instanceof HTMLElement)) return;
      const pageCount = Math.ceil(total / pageSize);
      pagination.hidden = pageCount <= 1;
      paginationPages.innerHTML = '';
      if (pageCount <= 1) {
        previousPageButton?.setAttribute('disabled', 'disabled');
        nextPageButton?.setAttribute('disabled', 'disabled');
        return;
      }

      const visiblePageNumbers = new Set([1, pageCount, currentPage - 1, currentPage, currentPage + 1]);
      const pageNumbers = [...visiblePageNumbers]
        .filter((pageNumber) => pageNumber >= 1 && pageNumber <= pageCount)
        .sort((a, b) => a - b);
      let previousPageNumber = 0;
      pageNumbers.forEach((pageNumber) => {
        if (previousPageNumber > 0 && pageNumber - previousPageNumber > 1) {
          const ellipsis = document.createElement('span');
          ellipsis.className = 'rosa-shop-pagination__ellipsis';
          ellipsis.setAttribute('aria-hidden', 'true');
          ellipsis.textContent = '…';
          paginationPages.appendChild(ellipsis);
        }
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'rosa-shop-pagination__page';
        button.textContent = String(pageNumber);
        button.setAttribute('aria-label', isArabic ? `الصفحة ${pageNumber}` : `Page ${pageNumber}`);
        if (pageNumber === currentPage) button.setAttribute('aria-current', 'page');
        button.addEventListener('click', () => {
          currentPage = pageNumber;
          filterProducts('none', false);
          button.focus();
        });
        paginationPages.appendChild(button);
        previousPageNumber = pageNumber;
      });

      if (previousPageButton instanceof HTMLButtonElement) {
        previousPageButton.disabled = currentPage <= 1;
        previousPageButton.onclick = () => {
          if (currentPage <= 1) return;
          currentPage -= 1;
          filterProducts('none', false);
          previousPageButton.focus();
        };
      }
      if (nextPageButton instanceof HTMLButtonElement) {
        nextPageButton.disabled = currentPage >= pageCount;
        nextPageButton.onclick = () => {
          if (currentPage >= pageCount) return;
          currentPage += 1;
          filterProducts('none', false);
          nextPageButton.focus();
        };
      }
    };

    const updateUrlParams = (filters, historyMode = 'push') => {
      if (historyMode === 'none') return;
      const url = new URL(window.location.href);
      if (filters.family !== 'all') {
        url.searchParams.set('family', filters.family);
      } else {
        url.searchParams.delete('family');
      }

      if (filters.profiles.length > 0) {
        url.searchParams.set('profile', filters.profiles.join(','));
      } else {
        url.searchParams.delete('profile');
      }

      if (filters.grades.length > 0) {
        url.searchParams.set('grade', filters.grades.join(','));
      } else {
        url.searchParams.delete('grade');
      }

      if (filters.lengths.length > 0) {
        url.searchParams.set('length', filters.lengths.join(','));
      } else {
        url.searchParams.delete('length');
      }

      if (url.toString() === window.location.href) return;
      window.history[historyMode === 'replace' ? 'replaceState' : 'pushState']({}, '', url.toString());
    };

    const filterProducts = (historyMode = 'push', resetPage = true) => {
      const filters = getActiveFilters();
      if (resetPage) currentPage = 1;
      filteredItems = items.filter((item) => itemMatches(item, filters));
      const pageCount = Math.max(1, Math.ceil(filteredItems.length / pageSize));
      currentPage = Math.min(currentPage, pageCount);
      const pageStart = (currentPage - 1) * pageSize;
      const visibleItems = new Set(filteredItems.slice(pageStart, pageStart + pageSize));

      items.forEach((item) => {
        const visible = visibleItems.has(item);
        if (visible) {
          item.el.classList.remove('is-hidden');
        } else {
          item.el.classList.add('is-hidden');
        }
      });

      const visibleCount = filteredItems.length;

      if (countLabel) {
        if (isArabic) {
          countLabel.textContent = `عرض ${visibleCount} منتج`;
        } else {
          countLabel.textContent = `Showing ${visibleCount} instrument${visibleCount === 1 ? '' : 's'}`;
        }
      }

      if (emptyState && grid) {
        if (visibleCount === 0) {
          emptyState.hidden = false;
          grid.style.display = 'none';
        } else {
          emptyState.hidden = true;
          grid.style.display = '';
        }
      }

      updateFilterCounts(filters);
      renderActiveChips(filters);
      renderPagination(visibleCount);
      requestAnimationFrame(fitCardTitles);
      updateUrlParams(filters, historyMode);
    };

    // Event listeners for filter changes
    filterInputs.forEach((input) => {
      input.addEventListener('change', () => {
        filterProducts('push', true);
      });
    });

    // Clear all filters
    clearButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        filterInputs.forEach((input) => {
          if (input.getAttribute('data-filter') === 'family') {
            input.checked = input.value === 'all';
          } else {
            input.checked = false;
          }
        });
        filterProducts('push', true);
      });
    });

    // Sorting
    sortSelect?.addEventListener('change', () => {
      sortGrid();
      filterProducts('none', true);
    });

    const restoreFiltersFromUrl = (historyMode) => {
      const params = new URLSearchParams(window.location.search);
      const requested = {
        family: params.get('family') || 'all',
        profile: params.get('profile')?.split(',').filter(Boolean) || [],
        grade: params.get('grade')?.split(',').filter(Boolean) || [],
        length: params.get('length')?.split(',').filter(Boolean) || [],
      };

      // Reset first, then apply only known controls. Invalid query values fail
      // safely to the neutral catalogue state rather than leaving a stale UI.
      filterInputs.forEach((input) => {
        if (input.getAttribute('data-filter') === 'family') {
          input.checked = input.value === 'all';
        } else {
          input.checked = false;
        }
      });

      const family = filterInputs.find((input) => input.getAttribute('data-filter') === 'family' && input.value === requested.family);
      if (family) family.checked = true;

      [['profile', requested.profile], ['grade', requested.grade], ['length', requested.length]].forEach(([type, values]) => {
        values.forEach((value) => {
          const input = filterInputs.find((candidate) => candidate.getAttribute('data-filter') === type && candidate.value === value);
          if (input) input.checked = true;
        });
      });

      filterProducts(historyMode);
    };

    // Normalise a direct/shared URL once at load. Back/Forward restores state
    // without writing a competing history entry.
    sortGrid();
    restoreFiltersFromUrl('replace');
    window.addEventListener('popstate', () => restoreFiltersFromUrl('none'));
    window.addEventListener('resize', () => requestAnimationFrame(fitCardTitles));
    if (document.fonts?.ready) document.fonts.ready.then(() => requestAnimationFrame(fitCardTitles));
  }
})();
