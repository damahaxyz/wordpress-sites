(function () {
  'use strict';

  // 1. Mobile navigation & Teams dropdown toggle (desktop uses hover only, never click-pinned)
  const menuToggle = document.querySelector('.hg-menu-toggle');
  const nav = document.getElementById('hg-primary-nav');
  if (menuToggle && nav) {
    menuToggle.addEventListener('click', () => {
      const open = nav.classList.toggle('is-open');
      menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (!open) {
        nav.querySelectorAll('.hg-nav__dropdown.is-open').forEach((wrap) => {
          wrap.classList.remove('is-open');
          const t = wrap.querySelector('.hg-nav__trigger');
          if (t) t.setAttribute('aria-expanded', 'false');
        });
      }
    });
  }
  document.querySelectorAll('.hg-nav__trigger').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      if (window.matchMedia('(min-width: 769px)').matches) {
        e.preventDefault();
        return;
      }
      const wrap = btn.closest('.hg-nav__dropdown');
      if (!wrap) return;
      const open = wrap.classList.toggle('is-open');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  });

  // 2. Mobile Shop filter drawer
  const filterDrawer = document.getElementById('hg-filters-drawer');
  const openFilterBtn = document.querySelector('[data-hg-open-filters]');
  const closeFilterBtn = document.querySelector('[data-hg-close-filters]');
  if (filterDrawer && openFilterBtn) {
    openFilterBtn.addEventListener('click', () => {
      filterDrawer.classList.add('is-open');
      openFilterBtn.setAttribute('aria-expanded', 'true');
    });
  }
  if (filterDrawer && closeFilterBtn) {
    closeFilterBtn.addEventListener('click', () => {
      filterDrawer.classList.remove('is-open');
      if (openFilterBtn) openFilterBtn.setAttribute('aria-expanded', 'false');
    });
  }

  // 3. Client-side search inside Player filter list
  document.querySelectorAll('[data-hg-facet-search]').forEach((input) => {
    input.addEventListener('input', () => {
      const q = input.value.trim().toLowerCase();
      const body = input.closest('.hg-facet__body');
      if (!body) return;
      body.querySelectorAll('[data-hg-facet-item]').forEach((li) => {
        const hay = li.getAttribute('data-hg-facet-item') || '';
        li.style.display = !q || hay.includes(q) ? '' : 'none';
      });
    });
  });

  // Sync pill/color visual checked state in filter sidebar
  document.querySelectorAll('.hg-color-option input, .hg-pill-option input').forEach((inp) => {
    inp.addEventListener('change', () => {
      if (inp.type === 'radio') {
        const group = inp.closest('.hg-price-tiers');
        if (group) {
          group.querySelectorAll('.hg-pill-option').forEach((l) => l.classList.remove('is-selected'));
        }
      }
      const label = inp.closest('label');
      if (label) label.classList.toggle('is-selected', inp.checked);
    });
  });

  // 4–7. PDP Widgets (wrapped in initPdpWidgets so in-place colorway switching re-initializes cleanly)
  const initPdpWidgets = (root) => {
    const scope = root || document;

    // 4. PDP Size Pill Buttons (progressive enhancement over WooCommerce pa_size <select>)
    const sizeSelect = scope.querySelector('select[name="attribute_pa_size"]');
    if (sizeSelect && !sizeSelect.dataset.hgPills) {
      sizeSelect.dataset.hgPills = '1';
      const wrap = document.createElement('div');
      wrap.className = 'hg-size-pills';
      wrap.setAttribute('role', 'radiogroup');
      wrap.setAttribute('aria-label', 'Size');

      const rebuildPills = () => {
        wrap.innerHTML = '';
        Array.from(sizeSelect.options).forEach((opt) => {
          if (!opt.value) return;
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'hg-size-pill' + (sizeSelect.value === opt.value ? ' is-selected' : '');
          btn.textContent = opt.textContent.trim();
          btn.disabled = opt.disabled;
          btn.setAttribute('aria-checked', sizeSelect.value === opt.value ? 'true' : 'false');
          btn.addEventListener('click', () => {
            sizeSelect.value = opt.value;
            sizeSelect.dispatchEvent(new Event('change', { bubbles: true }));
            rebuildPills();
          });
          wrap.appendChild(btn);
        });
      };

      sizeSelect.style.position = 'absolute';
      sizeSelect.style.opacity = '0';
      sizeSelect.style.pointerEvents = 'none';
      sizeSelect.style.height = '1px';
      sizeSelect.parentNode.insertBefore(wrap, sizeSelect.nextSibling);
      sizeSelect.addEventListener('change', rebuildPills);
      rebuildPills();
    }

    // 5. PDP Live Back-of-Jersey Customizer (enhances native #msp-personalization-text)
    const customizer = scope.querySelector('[data-hg-customizer]');
    const nativeInput = scope.querySelector('#msp-personalization-text');
    if (customizer && nativeInput && !customizer.dataset.hgBound) {
      customizer.dataset.hgBound = '1';
      const nameInput = customizer.querySelector('[data-hg-custom-name]');
      const numInput = customizer.querySelector('[data-hg-custom-number]');
      const previewName = customizer.querySelector('[data-hg-preview-name]');
      const previewNum = customizer.querySelector('[data-hg-preview-number]');

      // Hide the raw plugin row visually while keeping native required validation intact
      const nativeRow = nativeInput.closest('.msp-personalization');
      if (nativeRow) {
        nativeRow.style.position = 'absolute';
        nativeRow.style.opacity = '0';
        nativeRow.style.pointerEvents = 'none';
        nativeRow.style.height = '1px';
        nativeRow.style.overflow = 'hidden';
      }

      const syncPersonalization = () => {
        const cleanName = (nameInput.value || '')
          .toUpperCase()
          .replace(/[^A-Z0-9 .'-]/g, '')
          .slice(0, 12);
        if (nameInput.value !== cleanName) nameInput.value = cleanName;

        const cleanNum = (numInput.value || '').replace(/[^0-9]/g, '').slice(0, 2);
        if (numInput.value !== cleanNum) numInput.value = cleanNum;

        if (previewName) previewName.textContent = cleanName || 'YOUR NAME';
        if (previewNum) previewNum.textContent = cleanNum || '23';

        const combined = [cleanName, cleanNum ? '#' + cleanNum : ''].filter(Boolean).join(' ');
        nativeInput.value = combined;
        nativeInput.dispatchEvent(new Event('input', { bubbles: true }));
      };

      nameInput.addEventListener('input', syncPersonalization);
      numInput.addEventListener('input', syncPersonalization);
    }

    // 6. PDP Height / Weight Size Recommender
    const fitBox = scope.querySelector('[data-hg-fit-helper]');
    if (fitBox && !fitBox.dataset.hgBound) {
      fitBox.dataset.hgBound = '1';
      const toggleBtn = fitBox.querySelector('[data-hg-toggle-fit]');
      const calcPanel = fitBox.querySelector('.hg-fit-calc');
      const hInput = fitBox.querySelector('[data-hg-height]');
      const wInput = fitBox.querySelector('[data-hg-weight]');
      const prefInput = fitBox.querySelector('[data-hg-fit-pref]');
      const resultEl = fitBox.querySelector('[data-hg-fit-result]');
      const audience = fitBox.getAttribute('data-audience') || 'men';
      const sizes = ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '5XL'];

      const computeSize = () => {
        const h = parseFloat(hInput.value) || 178;
        const w = parseFloat(wInput.value) || 75;
        const pref = parseInt(prefInput.value, 10) || 0;

        let idx = 2; // M default
        if (audience === 'youth' || audience === 'kids') {
          if (h < 135 || w < 30) idx = 1; // S
          else if (h < 150 || w < 42) idx = 2; // M
          else if (h < 162 || w < 54) idx = 3; // L
          else idx = 4; // XL
        } else {
          const score = (w - 50) / 11 + (h - 165) / 14;
          if (score < 0.8) idx = 0;      // XS
          else if (score < 1.9) idx = 1; // S
          else if (score < 3.1) idx = 2; // M
          else if (score < 4.3) idx = 3; // L
          else if (score < 5.5) idx = 4; // XL
          else if (score < 6.7) idx = 5; // 2XL
          else if (score < 7.9) idx = 6; // 3XL
          else if (score < 9.1) idx = 7; // 4XL
          else idx = 8;                  // 5XL
        }
        idx = Math.min(sizes.length - 1, Math.max(0, idx + pref));
        const rec = sizes[idx];
        resultEl.innerHTML =
          'Recommended size: <strong>' +
          rec +
          '</strong> (based on ' +
          h +
          ' cm / ' +
          w +
          ' kg' +
          (pref ? ', relaxed fit' : ', true-to-size fit') +
          ').';
      };

      if (toggleBtn && calcPanel) {
        toggleBtn.addEventListener('click', () => {
          const nextHidden = !calcPanel.hidden;
          calcPanel.hidden = nextHidden;
          toggleBtn.setAttribute('aria-expanded', nextHidden ? 'false' : 'true');
          if (!nextHidden) computeSize();
        });
      }
      [hInput, wInput, prefInput].forEach((el) => {
        if (el) el.addEventListener('input', computeSize);
        if (el) el.addEventListener('change', computeSize);
      });
    }

    // 7. PDP Quantity Stepper (- / + buttons)
    scope.querySelectorAll('form.cart .quantity').forEach((qtyWrap) => {
      if (qtyWrap.classList.contains('hidden') || qtyWrap.dataset.hgStepper) return;
      const input = qtyWrap.querySelector('input.qty');
      if (!input || input.type === 'hidden') return;
      qtyWrap.dataset.hgStepper = '1';

      const minusBtn = document.createElement('button');
      minusBtn.type = 'button';
      minusBtn.className = 'hg-qty-btn hg-qty-btn--minus';
      minusBtn.setAttribute('aria-label', 'Decrease quantity');
      minusBtn.textContent = '−';

      const plusBtn = document.createElement('button');
      plusBtn.type = 'button';
      plusBtn.className = 'hg-qty-btn hg-qty-btn--plus';
      plusBtn.setAttribute('aria-label', 'Increase quantity');
      plusBtn.textContent = '+';

      qtyWrap.insertBefore(minusBtn, input);
      qtyWrap.appendChild(plusBtn);

      const syncButtons = () => {
        const min = input.min !== '' ? parseFloat(input.min) : 1;
        const max = input.max !== '' ? parseFloat(input.max) : Infinity;
        const val = parseFloat(input.value) || min;
        minusBtn.disabled = val <= min;
        plusBtn.disabled = val >= max;
      };

      const stepBy = (dir) => {
        const min = input.min !== '' ? parseFloat(input.min) : 1;
        const max = input.max !== '' ? parseFloat(input.max) : Infinity;
        const step = input.step && input.step !== 'any' ? parseFloat(input.step) : 1;
        const cur = parseFloat(input.value) || min;
        const next = Math.min(max, Math.max(min, cur + dir * step));
        if (next !== cur) {
          input.value = String(next);
          input.dispatchEvent(new Event('input', { bubbles: true }));
          input.dispatchEvent(new Event('change', { bubbles: true }));
        }
        syncButtons();
      };

      minusBtn.addEventListener('click', () => stepBy(-1));
      plusBtn.addEventListener('click', () => stepBy(1));
      input.addEventListener('change', syncButtons);
      input.addEventListener('input', syncButtons);
      syncButtons();
    });
  };

  if (document.body.classList.contains('single-product')) {
    initPdpWidgets(document);

    // 7b. Seamless In-Place PDP Colorway Swatch Switcher (no page reload, keeps URL unchanged)
    const swatchCache = new Map();
    let swatchBusy = false;

    const cacheCurrentProduct = () => {
      const activeLink = document.querySelector('.hg-pdp-swatch.is-active');
      if (activeLink && activeLink.href && !swatchCache.has(activeLink.href)) {
        fetchSwatchPage(activeLink.href).catch(() => {});
      }
    };

    const fetchSwatchPage = (url) => {
      if (swatchCache.has(url)) return swatchCache.get(url);
      const req = fetch(url, { credentials: 'same-origin' })
        .then((res) => {
          if (!res.ok) throw new Error('HTTP ' + res.status);
          return res.text();
        })
        .then((html) => {
          const doc = new DOMParser().parseFromString(html, 'text/html');
          const prodEl = doc.querySelector('div.product');
          if (!prodEl) throw new Error('Product container not found');
          return {
            productHtml: prodEl.outerHTML,
            breadcrumbHtml: (doc.querySelector('.woocommerce-breadcrumb') || {}).outerHTML || '',
            docTitle: doc.title || document.title,
          };
        })
        .catch((err) => {
          swatchCache.delete(url);
          throw err;
        });
      swatchCache.set(url, req);
      return req;
    };

    // Prefetch sibling colorway on hover/focus for instant switching
    document.addEventListener('pointerenter', (e) => {
      const link = e.target && e.target.closest ? e.target.closest('.hg-pdp-swatch') : null;
      if (link && !link.classList.contains('is-active') && link.href) {
        fetchSwatchPage(link.href).catch(() => {});
      }
    }, true);

    document.addEventListener('click', (e) => {
      const link = e.target && e.target.closest ? e.target.closest('.hg-pdp-swatch') : null;
      if (!link || !link.href) return;
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;

      e.preventDefault();
      if (link.classList.contains('is-active') || swatchBusy) return;

      const curProd = document.querySelector('div.product');
      if (!curProd) {
        window.location.href = link.href;
        return;
      }

      cacheCurrentProduct();
      const prevSizeSelect = curProd.querySelector('select[name="attribute_pa_size"]');
      const prevSizeVal = prevSizeSelect ? prevSizeSelect.value : '';

      swatchBusy = true;
      curProd.classList.add('is-hg-switching');
      link.setAttribute('aria-busy', 'true');

      fetchSwatchPage(link.href)
        .then((data) => {
          const tpl = document.createElement('template');
          tpl.innerHTML = data.productHtml.trim();
          const nextProd = tpl.content.firstElementChild;
          if (!nextProd) throw new Error('Empty product markup');

          curProd.replaceWith(nextProd);

          if (data.breadcrumbHtml) {
            const curBc = document.querySelector('.woocommerce-breadcrumb');
            if (curBc) {
              const bcTpl = document.createElement('template');
              bcTpl.innerHTML = data.breadcrumbHtml.trim();
              if (bcTpl.content.firstElementChild) {
                curBc.replaceWith(bcTpl.content.firstElementChild);
              }
            }
          }
          if (data.docTitle) {
            document.title = data.docTitle;
          }

          // Re-initialize WooCommerce gallery, variations, and tabs
          if (window.jQuery) {
            const $next = window.jQuery(nextProd);
            $next.find('.woocommerce-product-gallery').each(function () {
              if (typeof window.jQuery(this).wc_product_gallery === 'function') {
                window.jQuery(this).wc_product_gallery();
              }
            });
            $next.find('.variations_form').each(function () {
              if (typeof window.jQuery(this).wc_variation_form === 'function') {
                window.jQuery(this).wc_variation_form();
              }
            });
            $next.find('.wc-tabs-wrapper, .woocommerce-tabs').trigger('init');
          }

          // Re-initialize HoopGrid PDP widgets (size pills, customizer, fit calc, qty stepper)
          initPdpWidgets(nextProd);

          // Preserve previously chosen size if available on the new colorway
          if (prevSizeVal) {
            const nextSize = nextProd.querySelector('select[name="attribute_pa_size"]');
            if (nextSize && Array.from(nextSize.options).some((o) => o.value === prevSizeVal && !o.disabled)) {
              nextSize.value = prevSizeVal;
              nextSize.dispatchEvent(new Event('change', { bubbles: true }));
            }
          }
        })
        .catch(() => {
          window.location.href = link.href;
        })
        .finally(() => {
          swatchBusy = false;
        });
    });
  }

  // 8. Instant Search Dropdown + Popular Searches + Mobile Search Toggle
  const searchWrap = document.getElementById('hg-search-wrap');
  const searchInput = document.getElementById('hg-header-search');
  const searchPanel = document.getElementById('hg-search-panel');
  const searchToggle = document.querySelector('.hg-search-toggle');
  const cfg = window.HoopGridConfig || {};

  if (searchWrap && searchInput && searchPanel) {
    const popular = Array.isArray(cfg.popularSearches) ? cfg.popularSearches : [];
    const endpoint = cfg.searchEndpoint || '';
    const shopUrl = cfg.shopUrl || '/shop/';
    const cache = new Map();
    let debounceTimer = null;
    let activeAbort = null;
    let activeIdx = -1;

    const esc = (str) =>
      String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const getNavItems = () => Array.from(searchPanel.querySelectorAll('[data-hg-search-nav]'));

    const setHighlight = (idx) => {
      const items = getNavItems();
      items.forEach((el, i) => {
        el.classList.toggle('is-highlighted', i === idx);
      });
      activeIdx = idx;
      if (idx >= 0 && items[idx]) {
        items[idx].scrollIntoView({ block: 'nearest' });
      }
    };

    const openPanel = () => {
      searchPanel.hidden = false;
      searchInput.setAttribute('aria-expanded', 'true');
    };

    const closePanel = () => {
      searchPanel.hidden = true;
      searchInput.setAttribute('aria-expanded', 'false');
      activeIdx = -1;
    };

    const renderPopular = () => {
      const chipsHtml = popular
        .map(
          (item) =>
            '<a class="hg-search-chip" data-hg-search-nav href="' +
            esc(item.url) +
            '">' +
            esc(item.label) +
            '</a>'
        )
        .join('');

      searchPanel.innerHTML =
        '<div class="hg-search-section">' +
          '<div class="hg-search-section__label">Popular Searches</div>' +
          '<div class="hg-search-chips">' + chipsHtml + '</div>' +
        '</div>' +
        '<div class="hg-search-footer">' +
          '<span class="hg-search-hint">↑↓ navigate · ↵ select · esc close</span>' +
          '<a class="hg-search-all" data-hg-search-nav href="' + esc(shopUrl) + '">Browse all jerseys →</a>' +
        '</div>';
      activeIdx = -1;
      openPanel();
    };

    const renderResults = (data) => {
      const teams = Array.isArray(data.teams) ? data.teams : [];
      const players = Array.isArray(data.players) ? data.players : [];
      const products = Array.isArray(data.products) ? data.products : [];
      const total = Number(data.total || 0);
      const q = data.query || '';
      let html = '';

      if (teams.length || players.length) {
        const quickLinks = [
          ...teams.map(
            (t) =>
              '<a class="hg-search-chip hg-search-chip--team" data-hg-search-nav href="' +
              esc(t.url) +
              '">Team: ' +
              esc(t.name) +
              ' <span>' + esc(t.count) + '</span></a>'
          ),
          ...players.map(
            (p) =>
              '<a class="hg-search-chip hg-search-chip--player" data-hg-search-nav href="' +
              esc(p.url) +
              '">Player: ' +
              esc(p.name) +
              ' <span>' + esc(p.count) + '</span></a>'
          ),
        ].join('');
        html +=
          '<div class="hg-search-section">' +
            '<div class="hg-search-section__label">Quick Jump</div>' +
            '<div class="hg-search-chips">' + quickLinks + '</div>' +
          '</div>';
      }

      if (products.length) {
        const rows = products
          .map(
            (item) =>
              '<a class="hg-search-item" data-hg-search-nav href="' +
              esc(item.url) +
              '">' +
                '<span class="hg-search-item__thumb">' +
                  (item.image ? '<img src="' + esc(item.image) + '" alt="" loading="lazy">' : '') +
                '</span>' +
                '<span class="hg-search-item__info">' +
                  '<span class="hg-search-item__title">' + esc(item.title) + '</span>' +
                  '<span class="hg-search-item__meta">' +
                    (item.onSale ? '<span class="hg-search-item__badge">Sale</span>' : '') +
                    '<span class="hg-search-item__price">' + (item.priceHtml || '') + '</span>' +
                  '</span>' +
                '</span>' +
              '</a>'
          )
          .join('');
        html +=
          '<div class="hg-search-section">' +
            '<div class="hg-search-section__label">Matching Jerseys</div>' +
            '<div class="hg-search-list">' + rows + '</div>' +
          '</div>';
      } else {
        html +=
          '<div class="hg-search-empty">No jerseys matched “<strong>' +
          esc(q) +
          '</strong>”. Try a player name, team, or edition (e.g. Lakers, Curry, City Edition).</div>';
      }

      html +=
        '<div class="hg-search-footer">' +
          '<span class="hg-search-hint">↑↓ navigate · ↵ select · esc close</span>' +
          (total > 0
            ? '<a class="hg-search-all" data-hg-search-nav href="' +
              esc(data.searchUrl || shopUrl) +
              '">View all ' + esc(total) + ' results →</a>'
            : '<a class="hg-search-all" data-hg-search-nav href="' + esc(shopUrl) + '">Browse all jerseys →</a>') +
        '</div>';

      searchPanel.innerHTML = html;
      activeIdx = -1;
      openPanel();
    };

    const runSearch = (q) => {
      const trimmed = q.trim();
      if (trimmed.length < 2) {
        renderPopular();
        return;
      }
      if (!endpoint) return;

      const key = trimmed.toLowerCase();
      if (cache.has(key)) {
        renderResults(cache.get(key));
        return;
      }

      if (activeAbort) activeAbort.abort();
      activeAbort = new AbortController();

      searchPanel.innerHTML = '<div class="hg-search-loading">Searching jerseys…</div>';
      openPanel();

      const sep = endpoint.includes('?') ? '&' : '?';
      fetch(endpoint + sep + 'q=' + encodeURIComponent(trimmed), {
        signal: activeAbort.signal,
        headers: { Accept: 'application/json' },
      })
        .then((res) => (res.ok ? res.json() : Promise.reject(new Error('HTTP ' + res.status))))
        .then((data) => {
          cache.set(key, data);
          if (searchInput.value.trim().toLowerCase() === key) {
            renderResults(data);
          }
        })
        .catch((err) => {
          if (err && err.name === 'AbortError') return;
          closePanel();
        });
    };

    searchInput.addEventListener('focus', () => {
      const val = searchInput.value.trim();
      if (val.length >= 2) {
        runSearch(val);
      } else {
        renderPopular();
      }
    });

    searchInput.addEventListener('input', () => {
      clearTimeout(debounceTimer);
      const val = searchInput.value.trim();
      if (val.length < 2) {
        renderPopular();
        return;
      }
      debounceTimer = setTimeout(() => runSearch(val), 200);
    });

    searchInput.addEventListener('keydown', (e) => {
      if (searchPanel.hidden) return;
      const items = getNavItems();
      if (e.key === 'Escape') {
        closePanel();
        searchInput.blur();
      } else if (e.key === 'ArrowDown' && items.length) {
        e.preventDefault();
        setHighlight((activeIdx + 1) % items.length);
      } else if (e.key === 'ArrowUp' && items.length) {
        e.preventDefault();
        setHighlight(activeIdx <= 0 ? items.length - 1 : activeIdx - 1);
      } else if (e.key === 'Enter' && activeIdx >= 0 && items[activeIdx]) {
        e.preventDefault();
        window.location.href = items[activeIdx].getAttribute('href');
      }
    });

    document.addEventListener('click', (e) => {
      const insideWrap = searchWrap.contains(e.target);
      const insideToggle = searchToggle && searchToggle.contains(e.target);
      if (!insideWrap && !insideToggle) {
        closePanel();
        if (searchWrap.classList.contains('is-mobile-open')) {
          searchWrap.classList.remove('is-mobile-open');
          if (searchToggle) searchToggle.setAttribute('aria-expanded', 'false');
        }
      }
    });

    if (searchToggle) {
      searchToggle.addEventListener('click', () => {
        const open = searchWrap.classList.toggle('is-mobile-open');
        searchToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) {
          if (nav && nav.classList.contains('is-open')) {
            nav.classList.remove('is-open');
            if (menuToggle) menuToggle.setAttribute('aria-expanded', 'false');
          }
          setTimeout(() => {
            searchInput.focus();
            if (searchInput.value.trim().length < 2) renderPopular();
          }, 20);
        } else {
          closePanel();
        }
      });
    }
  }

  // 9. Homepage Tabbed FAQ
  document.querySelectorAll('[data-hg-faq-tabs]').forEach((root) => {
    const tabs = Array.from(root.querySelectorAll('[data-hg-faq-tab]'));
    const panels = Array.from(root.querySelectorAll('[data-hg-faq-panel]'));
    if (!tabs.length || !panels.length) return;

    tabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const key = tab.getAttribute('data-hg-faq-tab');
        tabs.forEach((t) => {
          const active = t === tab;
          t.classList.toggle('is-active', active);
          t.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        panels.forEach((p) => {
          p.hidden = p.getAttribute('data-hg-faq-panel') !== key;
        });
      });
    });
  });

  // 10. Homepage Collection Showcase Tabs
  document.querySelectorAll('[data-hg-showcase-tabs]').forEach((root) => {
    const tabs = Array.from(root.querySelectorAll('[data-hg-showcase-tab]'));
    const panels = Array.from(root.querySelectorAll('[data-hg-showcase-panel]'));
    const cta = root.querySelector('[data-hg-showcase-cta]');
    if (!tabs.length || !panels.length) return;

    tabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const key = tab.getAttribute('data-hg-showcase-tab');
        tabs.forEach((t) => {
          const active = t === tab;
          t.classList.toggle('is-active', active);
          t.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        panels.forEach((p) => {
          p.hidden = p.getAttribute('data-hg-showcase-panel') !== key;
        });
        if (cta) {
          const nextUrl = tab.getAttribute('data-cta-url');
          const nextText = tab.getAttribute('data-cta-text');
          if (nextUrl) cta.setAttribute('href', nextUrl);
          if (nextText) cta.textContent = nextText;
        }
      });
    });
  });

  // 11. Live Cart Free-Shipping & Volume-Discount Progress Bar (100% driven by live WooCommerce milestones)
  const cartProgress = document.getElementById('hg-cart-progress');
  if (cartProgress) {
    let milestones = [];
    try {
      milestones = JSON.parse(cartProgress.dataset.milestones || '[]');
    } catch (_) {
      milestones = [];
    }
    milestones = Array.isArray(milestones)
      ? milestones.filter((m) => m && Number(m.min) > 0).sort((a, b) => Number(a.min) - Number(b.min))
      : [];

    const sym = cartProgress.dataset.currencySymbol || '$';
    const shopUrl = cartProgress.dataset.shopUrl || '/shop/';
    const fmt = (n) => sym + Math.max(0, n).toFixed(2);
    const escHtml = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    let lastRendered = -1;

    const renderBar = (subtotal) => {
      const val = Number.isFinite(subtotal) ? Math.max(0, subtotal) : 0;
      if (Math.abs(val - lastRendered) < 0.005) return;
      lastRendered = val;

      if (val <= 0.001 || milestones.length === 0) {
        cartProgress.hidden = true;
        cartProgress.innerHTML = '';
        return;
      }

      const maxMin = Number(milestones[milestones.length - 1].min);
      const pct = Math.min(100, Math.round((val / maxMin) * 100));
      const unlocked = milestones.filter((m) => val >= Number(m.min));
      const next = milestones.find((m) => val < Number(m.min));
      const allDone = !next;

      let msg = '';
      if (allDone) {
        const summary = unlocked.map((m) => escHtml(m.shortLabel)).join(' + ');
        msg = '<span class="hg-cp-ok">✓ Max savings unlocked:</span> <strong>' + summary + '</strong> auto-applied!';
      } else if (unlocked.length === 0) {
        msg = 'Add <strong>' + fmt(Number(next.min) - val) + '</strong> more to unlock <strong>' + escHtml(next.shortLabel) + '</strong>';
      } else {
        const lastUnlocked = unlocked[unlocked.length - 1];
        msg = '<span class="hg-cp-ok">✓ ' + escHtml(lastUnlocked.shortLabel) + ' unlocked!</span> Add <strong>' + fmt(Number(next.min) - val) + '</strong> more for <strong>' + escHtml(next.shortLabel) + '</strong>';
      }

      const stepsHtml = milestones.map((m) => {
        const done = val >= Number(m.min);
        const label = m.stepLabel || (m.shortLabel + ' ' + fmt(Number(m.min)) + '+');
        return '<span class="hg-cp-step' + (done ? ' is-done' : '') + '">' + (done ? '✓ ' : '') + escHtml(label) + '</span>';
      }).join('');

      cartProgress.hidden = false;
      cartProgress.classList.toggle('is-max', allDone);
      cartProgress.innerHTML =
        '<div class="hg-cart-progress__top">' +
          '<div class="hg-cart-progress__msg">' + msg + '</div>' +
          (!allDone ? '<a class="hg-cart-progress__cta" href="' + escHtml(shopUrl) + '">Keep Shopping →</a>' : '') +
        '</div>' +
        '<div class="hg-cart-progress__track" role="progressbar" aria-valuemin="0" aria-valuemax="' + maxMin + '" aria-valuenow="' + val.toFixed(2) + '">' +
          '<div class="hg-cart-progress__fill" style="width:' + pct + '%"></div>' +
        '</div>' +
        '<div class="hg-cart-progress__milestones">' + stepsHtml + '</div>';
    };

    const readFromStore = () => {
      try {
        if (window.wp && window.wp.data && typeof window.wp.data.select === 'function') {
          const store = window.wp.data.select('wc/store/cart');
          if (store && typeof store.getCartData === 'function') {
            const data = store.getCartData();
            if (data && data.totals && typeof data.totals.total_items !== 'undefined') {
              const minor = Number(data.totals.currency_minor_unit ?? 2);
              const divisor = Math.pow(10, minor);
              const itemsSubtotal = Number(data.totals.total_items) / divisor;
              if (Number.isFinite(itemsSubtotal)) {
                renderBar(itemsSubtotal);
                return true;
              }
            }
          }
        }
      } catch (e) {
        // Fallback below
      }
      return false;
    };

    // Initial render from server subtotal
    renderBar(parseFloat(cartProgress.dataset.initialSubtotal || '0') || 0);

    // Subscribe to WooCommerce Cart Block store for instant +/- updates
    let subscribed = false;
    const attachStoreSub = () => {
      if (subscribed) return;
      if (window.wp && window.wp.data && typeof window.wp.data.subscribe === 'function') {
        subscribed = true;
        readFromStore();
        window.wp.data.subscribe(() => {
          readFromStore();
        });
      }
    };
    attachStoreSub();
    window.addEventListener('load', attachStoreSub);
    setTimeout(attachStoreSub, 800);
  }

  // 12. Homepage Flagship Hero Carousel (autoplay, prev/next, dots, pause/play, swipe)
  document.querySelectorAll('[data-hg-hero-carousel]').forEach((carousel) => {
    const slides = Array.from(carousel.querySelectorAll('[data-hg-slide]'));
    if (slides.length <= 1) return;

    const dots = Array.from(carousel.querySelectorAll('[data-hg-hero-dot]'));
    const prevBtn = carousel.querySelector('[data-hg-hero-prev]');
    const nextBtn = carousel.querySelector('[data-hg-hero-next]');
    const toggleBtn = carousel.querySelector('[data-hg-hero-toggle]');
    const intervalMs = Math.max(3000, parseInt(carousel.dataset.interval || '6000', 10) || 6000);
    const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    let current = 0;
    let paused = reducedMotion;
    let hoverPaused = false;
    let timer = null;

    const syncToggleIcon = () => {
      if (!toggleBtn) return;
      toggleBtn.setAttribute('aria-pressed', paused ? 'true' : 'false');
      toggleBtn.setAttribute('aria-label', paused ? 'Play carousel' : 'Pause carousel');
      const iconPause = toggleBtn.querySelector('.hg-icon-pause');
      const iconPlay = toggleBtn.querySelector('.hg-icon-play');
      if (iconPause) iconPause.toggleAttribute('hidden', paused);
      if (iconPlay) iconPlay.toggleAttribute('hidden', !paused);
    };

    const goTo = (index) => {
      current = (index + slides.length) % slides.length;
      slides.forEach((s, i) => {
        const active = i === current;
        s.classList.toggle('is-active', active);
        s.setAttribute('aria-hidden', active ? 'false' : 'true');
      });
      dots.forEach((d, i) => {
        const active = i === current;
        d.classList.toggle('is-active', active);
        d.setAttribute('aria-selected', active ? 'true' : 'false');
      });
    };

    const stopTimer = () => {
      if (timer) {
        clearInterval(timer);
        timer = null;
      }
    };

    const startTimer = () => {
      stopTimer();
      if (paused || hoverPaused) return;
      timer = setInterval(() => goTo(current + 1), intervalMs);
    };

    if (prevBtn) prevBtn.addEventListener('click', () => { goTo(current - 1); startTimer(); });
    if (nextBtn) nextBtn.addEventListener('click', () => { goTo(current + 1); startTimer(); });
    dots.forEach((d, i) => d.addEventListener('click', () => { goTo(i); startTimer(); }));

    if (toggleBtn) {
      toggleBtn.addEventListener('click', () => {
        paused = !paused;
        syncToggleIcon();
        if (paused) stopTimer(); else startTimer();
      });
    }

    carousel.addEventListener('mouseenter', () => { hoverPaused = true; stopTimer(); });
    carousel.addEventListener('mouseleave', () => { hoverPaused = false; startTimer(); });
    carousel.addEventListener('focusin', () => { hoverPaused = true; stopTimer(); });
    carousel.addEventListener('focusout', () => { hoverPaused = false; startTimer(); });

    // Touch swipe support on mobile
    let touchStartX = 0;
    carousel.addEventListener('touchstart', (e) => {
      if (e.touches && e.touches.length === 1) touchStartX = e.touches[0].clientX;
    }, { passive: true });
    carousel.addEventListener('touchend', (e) => {
      if (!touchStartX || !e.changedTouches || !e.changedTouches.length) return;
      const dx = e.changedTouches[0].clientX - touchStartX;
      touchStartX = 0;
      if (Math.abs(dx) > 45) {
        goTo(dx < 0 ? current + 1 : current - 1);
        startTimer();
      }
    }, { passive: true });

    syncToggleIcon();
    startTimer();
  });
})();
