/**
 * JerseySmiths (Pitch Atelier) progressive UI interactions.
 *
 * - Debounced live search (teams, star players, products via /wp-json/jerseysmiths/v1/search)
 * - Homepage "Shop by Team" tab switcher
 * - Mobile navigation drawer & mobile catalog filter drawer
 * - Accessible Size Guide modal
 * - Progressive PDP Size Pill enhancement synced 2-way with WooCommerce native <select>
 */
(function () {
  'use strict';

  document.documentElement.classList.add('js-has-js');

  var cfg = window.JSShop || {};
  var i18n = cfg.i18n || {};

  function escapeHtml(str) {
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  /* ----------------------------------------------------------------------
   * 1. Live Header Search
   * -------------------------------------------------------------------- */
  function initLiveSearch() {
    var wrap = document.getElementById('js-search-wrap');
    var input = document.getElementById('js-header-search');
    var panel = document.getElementById('js-search-results');
    if (!wrap || !input || !panel || !cfg.searchUrl) return;

    var timer = null;
    var controller = null;

    function closePanel() {
      panel.hidden = true;
      input.setAttribute('aria-expanded', 'false');
    }

    function openPanel(html) {
      panel.innerHTML = html;
      panel.hidden = false;
      input.setAttribute('aria-expanded', 'true');
    }

    function renderResults(data, rawQuery) {
      var teams = Array.isArray(data.teams) ? data.teams : [];
      var players = Array.isArray(data.players) ? data.players : [];
      var products = Array.isArray(data.products) ? data.products : [];

      if (!teams.length && !players.length && !products.length) {
        openPanel(
          '<div class="js-search-panel__status">' +
            escapeHtml(i18n.noResults || 'No matching jerseys or teams found.') +
            '</div>'
        );
        return;
      }

      var html = '';

      if (teams.length) {
        html += '<div class="js-search-panel__group">';
        html += '<div class="js-search-panel__title">' + escapeHtml(i18n.teams || 'Teams & Categories') + '</div>';
        html += '<div class="js-search-panel__chips">';
        teams.forEach(function (t) {
          html +=
            '<a class="js-search-panel__chip" href="' + escapeHtml(t.url) + '">' +
            '<span>' + escapeHtml(t.name) + '</span>' +
            '<small>(' + escapeHtml(t.count) + ')</small>' +
            '</a>';
        });
        html += '</div></div>';
      }

      if (players.length) {
        html += '<div class="js-search-panel__group">';
        html += '<div class="js-search-panel__title">' + escapeHtml(i18n.players || 'Players') + '</div>';
        html += '<div class="js-search-panel__chips">';
        players.forEach(function (pl) {
          html +=
            '<a class="js-search-panel__chip" href="' + escapeHtml(pl.url) + '">' +
            '<span>' + escapeHtml(pl.name) + '</span>' +
            '<small>(' + escapeHtml(pl.count) + ')</small>' +
            '</a>';
        });
        html += '</div></div>';
      }

      if (products.length) {
        html += '<div class="js-search-panel__group">';
        html += '<div class="js-search-panel__title">' + escapeHtml(i18n.products || 'Products') + '</div>';
        html += '<div class="js-search-panel__products">';
        products.forEach(function (p) {
          html += '<a class="js-search-panel__prod" href="' + escapeHtml(p.url) + '">';
          if (p.thumb) {
            html += '<img class="js-search-panel__thumb" src="' + escapeHtml(p.thumb) + '" alt="" loading="lazy">';
          } else {
            html += '<div class="js-search-panel__thumb" aria-hidden="true"></div>';
          }
          html += '<div class="js-search-panel__info">';
          html += '<div class="js-search-panel__name">' + escapeHtml(p.title) + '</div>';
          if (p.meta) {
            html += '<div class="js-search-panel__meta">' + escapeHtml(p.meta) + '</div>';
          }
          html += '</div>';
          if (p.price) {
            html += '<div class="js-search-panel__price">' + escapeHtml(p.price) + '</div>';
          }
          html += '</a>';
        });
        html += '</div></div>';
      }

      var searchAllUrl = '/?s=' + encodeURIComponent(rawQuery) + '&post_type=product';
      html +=
        '<a class="js-search-panel__footer" href="' + escapeHtml(searchAllUrl) + '">' +
        escapeHtml(i18n.viewAll || 'View all search results') + ' “' + escapeHtml(rawQuery) + '” →' +
        '</a>';

      openPanel(html);
    }

    input.addEventListener('input', function () {
      var val = input.value.trim();
      clearTimeout(timer);
      if (val.length < 2) {
        closePanel();
        return;
      }

      timer = setTimeout(function () {
        if (controller) controller.abort();
        controller = typeof AbortController === 'function' ? new AbortController() : null;

        openPanel('<div class="js-search-panel__status">' + escapeHtml(i18n.searching || 'Searching kits…') + '</div>');

        var url = cfg.searchUrl + (cfg.searchUrl.indexOf('?') >= 0 ? '&' : '?') + 'q=' + encodeURIComponent(val);
        fetch(url, { signal: controller ? controller.signal : undefined })
          .then(function (res) {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
          })
          .then(function (data) {
            if (input.value.trim() === val) {
              renderResults(data || {}, val);
            }
          })
          .catch(function (err) {
            if (err && err.name === 'AbortError') return;
            closePanel();
          });
      }, 220);
    });

    document.addEventListener('click', function (e) {
      if (!wrap.contains(e.target)) {
        closePanel();
      }
    });

    input.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        closePanel();
      }
    });
  }

  /* ----------------------------------------------------------------------
   * 2. Homepage Shop-by-Team Tab Switcher
   * -------------------------------------------------------------------- */
  function initTeamTabs() {
    var buttons = document.querySelectorAll('[data-js-tab-target]');
    if (!buttons.length) return;

    buttons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var targetId = btn.getAttribute('data-js-tab-target');
        var tablist = btn.closest('[role="tablist"]');
        if (!tablist) return;

        tablist.querySelectorAll('[data-js-tab-target]').forEach(function (b) {
          var active = b === btn;
          b.classList.toggle('is-active', active);
          b.setAttribute('aria-selected', active ? 'true' : 'false');
        });

        var section = btn.closest('section') || document;
        section.querySelectorAll('[data-js-tab-panel]').forEach(function (panel) {
          panel.hidden = panel.id !== targetId;
        });
      });
    });
  }

  /* ----------------------------------------------------------------------
   * 3. Mobile Navigation Drawer & Mobile Catalog Filter Drawer
   * -------------------------------------------------------------------- */
  function initDrawers() {
    var navToggle = document.getElementById('js-mobile-toggle');
    var navDrawer = document.getElementById('js-mobile-drawer');

    function closeNavDrawer() {
      if (!navDrawer) return;
      navDrawer.hidden = true;
      document.body.classList.remove('js-lock-scroll');
      if (navToggle) navToggle.setAttribute('aria-expanded', 'false');
    }

    if (navToggle && navDrawer) {
      navToggle.addEventListener('click', function () {
        var opening = navDrawer.hidden;
        navDrawer.hidden = !opening;
        document.body.classList.toggle('js-lock-scroll', opening);
        navToggle.setAttribute('aria-expanded', opening ? 'true' : 'false');
      });

      navDrawer.querySelectorAll('[data-js-drawer-close]').forEach(function (el) {
        el.addEventListener('click', closeNavDrawer);
      });
    }

    var filterSidebar = document.getElementById('js-filter-sidebar');
    var filterOpenBtns = document.querySelectorAll('[data-js-filter-open]');
    var filterCloseBtns = document.querySelectorAll('[data-js-filter-close]');

    function setFilterOpen(open) {
      if (!filterSidebar) return;
      filterSidebar.classList.toggle('is-open', open);
      document.body.classList.toggle('js-lock-scroll', open);
      filterOpenBtns.forEach(function (b) {
        b.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    }

    filterOpenBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        setFilterOpen(true);
      });
    });

    filterCloseBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        setFilterOpen(false);
      });
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        closeNavDrawer();
        setFilterOpen(false);
      }
    });
  }

  /* ----------------------------------------------------------------------
   * 4. Accessible Size Guide Modal
   * -------------------------------------------------------------------- */
  function initModals() {
    var lastTrigger = null;

    document.querySelectorAll('[data-js-modal-open]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var modalId = btn.getAttribute('data-js-modal-open');
        var modal = modalId ? document.getElementById(modalId) : null;
        if (!modal) return;
        lastTrigger = btn;
        modal.hidden = false;
        document.body.classList.add('js-lock-scroll');
        var closeBtn = modal.querySelector('.js-modal__close');
        if (closeBtn) closeBtn.focus();
      });
    });

    function closeAllModals() {
      var anyOpen = false;
      document.querySelectorAll('.js-modal').forEach(function (modal) {
        if (!modal.hidden) {
          modal.hidden = true;
          anyOpen = true;
        }
      });
      if (anyOpen) {
        document.body.classList.remove('js-lock-scroll');
        if (lastTrigger && typeof lastTrigger.focus === 'function') {
          lastTrigger.focus();
        }
      }
    }

    document.querySelectorAll('[data-js-modal-close]').forEach(function (el) {
      el.addEventListener('click', closeAllModals);
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        closeAllModals();
      }
    });
  }

  /* ----------------------------------------------------------------------
   * 5. Progressive PDP Style B Two-Line Size Cards (synced 2-way with <select>)
   *    Reads specs from PHP mutisite_product_variation_specs() JSON AND
   *    WooCommerce available_variations (`variation.variation_spec`).
   * -------------------------------------------------------------------- */
  function initSizePills() {
    var form = document.querySelector('form.variations_form');
    if (!form) return;

    var select = form.querySelector('select[name="attribute_pa_size"]');
    if (!select) return;

    // 1. Collect size specs from PHP payload + WooCommerce data-product_variations fallback
    var sizeSpecs = {};
    var cutSlug = '';
    var specScript = form.querySelector('script.js-size-specs-data');
    if (specScript) {
      try {
        var parsed = JSON.parse(specScript.textContent || '{}');
        if (parsed && parsed.specs && typeof parsed.specs === 'object') {
          sizeSpecs = parsed.specs;
        }
        if (parsed && parsed.cutSlug) {
          cutSlug = String(parsed.cutSlug);
        }
      } catch (e) {}
    }

    var rawVars = form.getAttribute('data-product_variations');
    if (rawVars && rawVars !== 'false') {
      try {
        var variations = JSON.parse(rawVars);
        if (Array.isArray(variations)) {
          variations.forEach(function (v) {
            if (!v || !v.attributes) return;
            var slug = v.attributes.attribute_pa_size;
            var spec = v.variation_spec ? String(v.variation_spec).trim() : '';
            if (slug && spec && !sizeSpecs[slug]) {
              sizeSpecs[slug] = spec;
            }
          });
        }
      } catch (e) {}
    }

    var wrap = document.createElement('div');
    wrap.className = 'js-size-pills';
    wrap.setAttribute('role', 'radiogroup');
    wrap.setAttribute('aria-label', 'Size');
    select.parentNode.insertBefore(wrap, select.nextSibling);

    // Move "Size & Fit Guide" inline with the Size label row to eliminate extra blank lines
    var sizeRow = select.closest('tr');
    var sizeLabelCell = sizeRow ? sizeRow.querySelector('th.label') : null;
    var guideBar = form.querySelector('.js-size-guide-bar');
    if (sizeLabelCell && guideBar) {
      var guideBtn = guideBar.querySelector('.js-size-guide-trigger');
      if (guideBtn) {
        sizeLabelCell.classList.add('js-var-label-row');
        sizeLabelCell.appendChild(guideBtn);
        guideBar.remove();
      }
    }

    var noteEl = document.createElement('div');
    noteEl.className = 'js-size-selection-note';
    noteEl.hidden = true;
    noteEl.setAttribute('aria-live', 'polite');

    var noteTextEl = document.createElement('span');
    noteTextEl.className = 'js-size-selection-note__text';
    noteEl.appendChild(noteTextEl);

    // Dock WooCommerce's "Clear" (a.reset_variations) inside the selection bar instead of its own line
    var resetLink = form.querySelector('a.reset_variations');
    if (resetLink) {
      resetLink.classList.add('js-reset-inline');
      noteEl.appendChild(resetLink);
    }

    wrap.parentNode.insertBefore(noteEl, wrap.nextSibling);
    select.classList.add('js-visually-enhanced');

    function updateSelectionNote(explicitSpec) {
      var val = select.value;
      if (!val) {
        noteEl.hidden = true;
        noteTextEl.textContent = '';
        return;
      }
      var selectedOpt = select.options[select.selectedIndex];
      var label = selectedOpt ? selectedOpt.textContent.trim() : val.toUpperCase();
      var spec = explicitSpec ? String(explicitSpec).trim() : (sizeSpecs[val] || '');
      var parts = [];
      if (spec) {
        parts.push('Size ' + label + ': ' + spec);
      } else {
        parts.push('Selected: ' + label);
      }
      if (cutSlug === 'player-version') {
        parts.push('Athletic slim cut — size up 1 for relaxed fit');
      }
      noteTextEl.textContent = parts.join(' · ');
      noteEl.hidden = false;
    }

    function rebuildPills() {
      var currentVal = select.value;
      var hasAnySpec = false;

      Array.prototype.forEach.call(select.options, function (opt) {
        if (opt.value && sizeSpecs[opt.value]) {
          hasAnySpec = true;
        }
      });

      wrap.classList.toggle('js-size-pills--cards', hasAnySpec);
      wrap.innerHTML = '';

      Array.prototype.forEach.call(select.options, function (opt) {
        if (!opt.value) return;
        var spec = sizeSpecs[opt.value] || '';
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className =
          'js-size-pill' +
          (hasAnySpec ? ' js-size-pill--card' : '') +
          (opt.value === currentVal ? ' is-selected' : '');
        btn.disabled = !!opt.disabled;
        btn.setAttribute('role', 'radio');
        btn.setAttribute('aria-checked', opt.value === currentVal ? 'true' : 'false');
        btn.setAttribute('data-value', opt.value);

        var labelSpan = document.createElement('span');
        labelSpan.className = 'js-size-pill__label';
        labelSpan.textContent = opt.textContent.trim();
        btn.appendChild(labelSpan);

        if (spec) {
          var specSpan = document.createElement('span');
          specSpan.className = 'js-size-pill__spec';
          specSpan.textContent = spec;
          btn.appendChild(specSpan);
        }

        btn.addEventListener('click', function () {
          if (btn.disabled) return;
          var nextVal = select.value === opt.value ? '' : opt.value;
          select.value = nextVal;
          select.dispatchEvent(new Event('change', { bubbles: true }));
          if (window.jQuery) {
            window.jQuery(select).trigger('change');
          }
          syncSelected();
        });

        btn.addEventListener('keydown', function (e) {
          if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft' && e.key !== 'ArrowDown' && e.key !== 'ArrowUp') {
            return;
          }
          var enabled = Array.prototype.slice.call(wrap.querySelectorAll('.js-size-pill:not(:disabled)'));
          var idx = enabled.indexOf(btn);
          if (idx < 0 || enabled.length < 2) return;
          e.preventDefault();
          var delta = (e.key === 'ArrowRight' || e.key === 'ArrowDown') ? 1 : -1;
          var nextBtn = enabled[(idx + delta + enabled.length) % enabled.length];
          nextBtn.focus();
          nextBtn.click();
        });

        wrap.appendChild(btn);
      });

      updateSelectionNote();
    }

    function syncSelected() {
      var val = select.value;
      wrap.querySelectorAll('.js-size-pill').forEach(function (btn) {
        var on = btn.getAttribute('data-value') === val;
        btn.classList.toggle('is-selected', on);
        btn.setAttribute('aria-checked', on ? 'true' : 'false');
      });
      updateSelectionNote();
    }

    rebuildPills();
    select.addEventListener('change', syncSelected);

    if (window.jQuery) {
      var $form = window.jQuery(form);
      $form.on('woocommerce_update_variation_values', function () {
        setTimeout(rebuildPills, 10);
      });
      $form.on('found_variation', function (event, variation) {
        var spec = (variation && variation.variation_spec) ? variation.variation_spec : '';
        if (spec && select.value && !sizeSpecs[select.value]) {
          sizeSpecs[select.value] = String(spec).trim();
          rebuildPills();
        }
        updateSelectionNote(spec);
      });
      $form.on('reset_data', function () {
        setTimeout(syncSelected, 10);
      });
    }
  }

  /* ----------------------------------------------------------------------
   * 5b. Crisp Quantity Stepper (− 1 +) on Single Product Pages
   * -------------------------------------------------------------------- */
  function initQuantityStepper() {
    var qtyWraps = document.querySelectorAll('.single-product form.cart .quantity');
    if (!qtyWraps.length) return;

    qtyWraps.forEach(function (qtyWrap) {
      var input = qtyWrap.querySelector('input.qty');
      if (!input || input.type === 'hidden' || qtyWrap.classList.contains('js-qty-stepper')) return;

      qtyWrap.classList.add('js-qty-stepper');

      var decBtn = document.createElement('button');
      decBtn.type = 'button';
      decBtn.className = 'js-qty-btn';
      decBtn.setAttribute('aria-label', 'Decrease quantity');
      decBtn.textContent = '−';

      var incBtn = document.createElement('button');
      incBtn.type = 'button';
      incBtn.className = 'js-qty-btn';
      incBtn.setAttribute('aria-label', 'Increase quantity');
      incBtn.textContent = '+';

      qtyWrap.insertBefore(decBtn, input);
      qtyWrap.appendChild(incBtn);

      function stepQty(delta) {
        var step = parseFloat(input.step) || 1;
        var min = input.min !== '' ? parseFloat(input.min) : 1;
        var max = input.max !== '' ? parseFloat(input.max) : Infinity;
        var cur = parseFloat(input.value);
        if (isNaN(cur)) cur = min;
        var next = Math.min(max, Math.max(min, cur + delta * step));
        if (next !== cur) {
          input.value = String(next);
          input.dispatchEvent(new Event('change', { bubbles: true }));
        }
      }

      decBtn.addEventListener('click', function () {
        stepQty(-1);
      });
      incBtn.addEventListener('click', function () {
        stepQty(1);
      });
    });
  }

  /* ----------------------------------------------------------------------
   * 5c. Custom Name & Number Back Printing Studio (syncs into personalization_text)
   * -------------------------------------------------------------------- */
  function initCustomPersonalization() {
    var box = document.querySelector('[data-js-custom-print]');
    if (!box) return;

    var nameInput = box.querySelector('#js-custom-name');
    var numInput = box.querySelector('#js-custom-number');
    var hiddenInput = box.querySelector('#msp-personalization-text');
    var previewEl = box.querySelector('[data-js-print-preview]');
    var countEl = box.querySelector('[data-js-name-count]');
    var errEl = box.querySelector('[data-js-print-error]');
    var form = box.closest('form.cart');
    if (!nameInput || !numInput || !hiddenInput) return;

    function sanitizeName(val) {
      return String(val || '')
        .replace(/[<>]/g, '')
        .replace(/[\u0000-\u001F\u007F]/g, '')
        .slice(0, 20);
    }

    function sanitizeNumber(val) {
      return String(val || '').replace(/[^0-9]/g, '').slice(0, 2);
    }

    function syncFields() {
      var cleanName = sanitizeName(nameInput.value);
      if (cleanName !== nameInput.value) {
        nameInput.value = cleanName;
      }

      var cleanNum = sanitizeNumber(numInput.value);
      if (cleanNum !== numInput.value) {
        numInput.value = cleanNum;
      }

      var trimmedName = cleanName.trim().replace(/\s+/g, ' ');
      if (countEl) {
        countEl.textContent = String(cleanName.length) + '/20';
      }

      var combined = '';
      if (trimmedName && cleanNum) {
        combined = 'Name: ' + trimmedName + ' | Number: ' + cleanNum;
      } else if (trimmedName) {
        combined = 'Name: ' + trimmedName;
      } else if (cleanNum) {
        combined = 'Number: ' + cleanNum;
      }
      hiddenInput.value = combined;

      if (previewEl) {
        previewEl.innerHTML = '';
        if (combined) {
          previewEl.classList.add('has-value');
          if (trimmedName) {
            var nSpan = document.createElement('span');
            nSpan.className = 'js-custom-print-preview__name';
            nSpan.textContent = trimmedName;
            previewEl.appendChild(nSpan);
          }
          if (cleanNum) {
            var numSpan = document.createElement('span');
            numSpan.className = 'js-custom-print-preview__num';
            numSpan.textContent = '#' + cleanNum;
            previewEl.appendChild(numSpan);
          }
        } else {
          previewEl.classList.remove('has-value');
          var ph = document.createElement('span');
          ph.className = 'js-custom-print-preview__placeholder';
          ph.textContent = 'Back print preview';
          previewEl.appendChild(ph);
        }
      }

      if (combined) {
        box.classList.remove('is-invalid');
        if (errEl) errEl.hidden = true;
      }
    }

    nameInput.addEventListener('input', syncFields);
    numInput.addEventListener('input', syncFields);
    syncFields();

    if (form) {
      form.addEventListener('submit', function (e) {
        syncFields();
        if (!hiddenInput.value) {
          e.preventDefault();
          box.classList.add('is-invalid');
          if (errEl) errEl.hidden = false;
          nameInput.focus();
        }
      });
    }
  }

  /* ----------------------------------------------------------------------
   * 6. Keyboard Escape support for Desktop Mega Menus
   * -------------------------------------------------------------------- */
  function initDesktopNav() {
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        document.querySelectorAll('.js-nav__item.is-open').forEach(function (item) {
          item.classList.remove('is-open');
        });
        if (document.activeElement && document.activeElement.closest('.js-nav')) {
          document.activeElement.blur();
        }
      }
    });
  }

  /* ----------------------------------------------------------------------
   * 7. Page-Cache-Safe Login / Register Modal
   * -------------------------------------------------------------------- */
  function initAuthModal() {
    var modal = document.getElementById('js-auth-modal');
    if (!modal) return;

    var titleEl = document.getElementById('js-auth-modal-title');
    var alertEl = document.getElementById('js-auth-alert');
    var loginForm = document.getElementById('js-auth-login-form');
    var registerForm = document.getElementById('js-auth-register-form');
    var authNonce = '';
    var noncePromise = null;

    function showAlert(msg, isSuccess) {
      if (!alertEl) return;
      alertEl.textContent = msg;
      alertEl.className = 'js-auth-alert ' + (isSuccess ? 'is-success' : 'is-error');
      alertEl.hidden = false;
    }

    function clearAlert() {
      if (!alertEl) return;
      alertEl.hidden = true;
      alertEl.textContent = '';
    }

    function hydrateNonce(force) {
      if (authNonce && !force) {
        return Promise.resolve(authNonce);
      }
      if (noncePromise && !force) {
        return noncePromise;
      }
      if (!cfg.authStateUrl) {
        return Promise.resolve('');
      }
      noncePromise = fetch(cfg.authStateUrl, { credentials: 'same-origin', cache: 'no-store' })
        .then(function (res) {
          return res.json();
        })
        .then(function (data) {
          noncePromise = null;
          if (data && data.loggedIn) {
            window.location.href = data.myAccountUrl || cfg.myAccountUrl || '/my-account/';
            return '';
          }
          authNonce = (data && data.nonce) ? String(data.nonce) : '';
          return authNonce;
        })
        .catch(function () {
          noncePromise = null;
          return '';
        });
      return noncePromise;
    }

    function setTab(mode) {
      var target = (mode === 'register' && registerForm) ? 'register' : 'login';
      clearAlert();

      modal.querySelectorAll('.js-auth-tab').forEach(function (tab) {
        var active = tab.getAttribute('data-js-auth-tab') === target;
        tab.classList.toggle('is-active', active);
        tab.setAttribute('aria-selected', active ? 'true' : 'false');
      });

      if (loginForm) loginForm.hidden = target !== 'login';
      if (registerForm) registerForm.hidden = target !== 'register';

      if (titleEl) {
        titleEl.textContent =
          target === 'register'
            ? (i18n.registerTitle || 'Create Your Account')
            : (i18n.signInTitle || 'Sign In to Your Account');
      }

      var activeForm = target === 'register' ? registerForm : loginForm;
      var firstInput = activeForm ? activeForm.querySelector('input:not([type="hidden"])') : null;
      if (firstInput) {
        setTimeout(function () {
          firstInput.focus();
        }, 20);
      }
    }

    function openAuthModal(mode) {
      modal.hidden = false;
      document.body.classList.add('js-lock-scroll');
      setTab(mode);
      hydrateNonce(false);
    }

    document.querySelectorAll('[data-js-auth-open]').forEach(function (trigger) {
      trigger.addEventListener('click', function (e) {
        // Respect Cmd/Ctrl/Shift-click for opening in new tab
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button === 1) {
          return;
        }
        e.preventDefault();
        openAuthModal(trigger.getAttribute('data-js-auth-open') || 'login');
      });
    });

    modal.querySelectorAll('[data-js-auth-tab]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        setTab(btn.getAttribute('data-js-auth-tab') || 'login');
      });
    });

    modal.querySelectorAll('[data-js-toggle-password]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var inputId = btn.getAttribute('data-js-toggle-password');
        var input = inputId ? document.getElementById(inputId) : null;
        if (!input) return;
        var showing = input.type === 'text';
        input.type = showing ? 'password' : 'text';
        btn.textContent = showing ? (i18n.showPassword || 'Show') : (i18n.hidePassword || 'Hide');
      });
    });

    function postAuth(endpoint, payload, submitBtn, defaultLabel, busyLabel, isRetry) {
      if (!endpoint) return;
      clearAlert();
      submitBtn.disabled = true;
      submitBtn.textContent = busyLabel;

      hydrateNonce(!!isRetry)
        .then(function (nonce) {
          payload.nonce = nonce;
          return fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
          });
        })
        .then(function (res) {
          return res.json().then(function (body) {
            return { status: res.status, body: body || {} };
          });
        })
        .then(function (result) {
          if (result.status === 403 && !isRetry) {
            authNonce = '';
            postAuth(endpoint, payload, submitBtn, defaultLabel, busyLabel, true);
            return;
          }
          if (result.body && result.body.ok) {
            showAlert(result.body.message || 'Success! Redirecting…', true);
            var targetUrl = result.body.redirect || cfg.myAccountUrl || window.location.href;
            window.location.href = targetUrl;
            return;
          }
          submitBtn.disabled = false;
          submitBtn.textContent = defaultLabel;
          showAlert((result.body && result.body.message) || (i18n.networkError || 'Please check your details and try again.'), false);
        })
        .catch(function () {
          submitBtn.disabled = false;
          submitBtn.textContent = defaultLabel;
          showAlert(i18n.networkError || 'Network error. Please try again.', false);
        });
    }

    if (loginForm) {
      loginForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var submitBtn = loginForm.querySelector('.js-auth-submit');
        var username = (loginForm.querySelector('[name="username"]').value || '').trim();
        var password = loginForm.querySelector('[name="password"]').value || '';
        var remember = !!loginForm.querySelector('[name="remember"]').checked;
        var redirectTarget = document.body.classList.contains('js-account-signed-out')
          ? (cfg.myAccountUrl || window.location.href)
          : window.location.href;

        postAuth(
          cfg.loginUrl,
          { username: username, password: password, remember: remember, redirect: redirectTarget },
          submitBtn,
          i18n.signInBtn || 'Sign In',
          i18n.signingIn || 'Signing in…',
          false
        );
      });
    }

    if (registerForm) {
      registerForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var submitBtn = registerForm.querySelector('.js-auth-submit');
        var emailInput = registerForm.querySelector('[name="email"]');
        var userInput = registerForm.querySelector('[name="username"]');
        var passInput = registerForm.querySelector('[name="password"]');
        var redirectTarget = cfg.myAccountUrl || window.location.href;

        postAuth(
          cfg.registerUrl,
          {
            email: emailInput ? emailInput.value.trim() : '',
            username: userInput ? userInput.value.trim() : '',
            password: passInput ? passInput.value : '',
            redirect: redirectTarget,
          },
          submitBtn,
          i18n.registerBtn || 'Create Account',
          i18n.creatingAccount || 'Creating account…',
          false
        );
      });
    }

    // Auto-open modal on logged-out /my-account/ (unless WC is showing an error notice)
    var gate = document.querySelector('[data-js-auto-auth="1"]');
    var hasWcError = !!document.querySelector('.woocommerce-error');
    if (gate && !hasWcError) {
      var params = new URLSearchParams(window.location.search);
      var initialTab = (params.get('tab') === 'register' || window.location.hash === '#register') ? 'register' : 'login';
      openAuthModal(initialTab);
    }
  }

  /* ----------------------------------------------------------------------
   * 8. Contact Us Mailto Form Composer (Page-Cache Safe)
   * -------------------------------------------------------------------- */
  function initContactMailto() {
    var form = document.getElementById('js-contact-mailto-form');
    if (!form) return;

    var toEmail = form.getAttribute('data-email') || 'support@jerseysmiths.com';
    var statusEl = document.getElementById('js-cf-status');
    var copyBtn = document.getElementById('js-cf-copy');

    function showStatus(msg, ok) {
      if (!statusEl) return;
      statusEl.textContent = msg;
      statusEl.className = 'js-auth-alert ' + (ok ? 'is-success' : 'is-error');
      statusEl.hidden = false;
    }

    function buildPayload() {
      var name = (form.querySelector('[name="name"]').value || '').trim();
      var email = (form.querySelector('[name="email"]').value || '').trim();
      var topic = (form.querySelector('[name="topic"]').value || 'General Inquiry').trim();
      var order = (form.querySelector('[name="order"]').value || '').trim();
      var message = (form.querySelector('[name="message"]').value || '').trim();

      var subject = '[JerseySmiths] ' + topic + (order ? ' (' + order + ')' : '');
      var lines = [
        'Name: ' + (name || '-'),
        'Email: ' + (email || '-'),
        'Topic: ' + topic,
      ];
      if (order) lines.push('Order Number: ' + order);
      lines.push('', 'Message:', message);

      return {
        name: name,
        email: email,
        message: message,
        subject: subject,
        body: lines.join('\n'),
      };
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var d = buildPayload();
      if (!d.name || !d.email || !d.message) {
        showStatus('Please fill in your name, email address, and message before continuing.', false);
        return;
      }
      var mailto =
        'mailto:' + encodeURIComponent(toEmail) +
        '?subject=' + encodeURIComponent(d.subject) +
        '&body=' + encodeURIComponent(d.body);

      showStatus('Opening your email app addressed to ' + toEmail + '… If it does not open automatically, click "Copy Email & Message".', true);
      window.location.href = mailto;
    });

    if (copyBtn) {
      copyBtn.addEventListener('click', function () {
        var d = buildPayload();
        var full = 'To: ' + toEmail + '\nSubject: ' + d.subject + '\n\n' + d.body;
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(full).then(function () {
            showStatus('Copied recipient (' + toEmail + '), subject, and message to clipboard!', true);
          }).catch(function () {
            showStatus('Please email ' + toEmail + ' directly from your webmail.', true);
          });
        } else {
          showStatus('Please email ' + toEmail + ' directly from your webmail.', true);
        }
      });
    }
  }

  /* ----------------------------------------------------------------------
   * 9. Dynamic Welcome Offer & Promo Codes Popup (#js-promo-modal)
   *    Auto-opens softly on first visit (remembers dismissal for 7 days per
   *    campaign signature), re-openable anytime via [data-js-promo-open].
   * -------------------------------------------------------------------- */
  function initPromoModal() {
    var modal = document.getElementById('js-promo-modal');
    if (!modal) return;

    var STORAGE_KEY = 'js_promo_dismissed_v1';
    var DISMISS_DAYS = 7;
    var sig = modal.getAttribute('data-js-promo-sig') || 'default';

    function isDismissed() {
      try {
        var raw = window.localStorage.getItem(STORAGE_KEY);
        if (!raw) return false;
        var data = JSON.parse(raw);
        if (!data || data.sig !== sig) return false;
        return Date.now() - Number(data.ts || 0) < DISMISS_DAYS * 86400000;
      } catch (e) {
        return false;
      }
    }

    function markDismissed() {
      try {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify({ sig: sig, ts: Date.now() }));
      } catch (e) {}
    }

    function openPromo() {
      modal.hidden = false;
      document.body.classList.add('js-lock-scroll');
      var closeBtn = modal.querySelector('.js-modal__close');
      if (closeBtn) closeBtn.focus();
    }

    // Track dismissal whenever promo modal is closed
    modal.querySelectorAll('[data-js-modal-close]').forEach(function (el) {
      el.addEventListener('click', markDismissed);
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !modal.hidden) {
        markDismissed();
      }
    });

    // Manual reopen triggers (topbar button, homepage offer banner, mobile drawer)
    document.querySelectorAll('[data-js-promo-open]').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        openPromo();
      });
    });

    // Auto-open softly after 1.6s if not dismissed and no other dialog is open
    if (!isDismissed()) {
      setTimeout(function () {
        var anyOpen = false;
        document.querySelectorAll('.js-modal').forEach(function (m) {
          if (!m.hidden) anyOpen = true;
        });
        if (!anyOpen) {
          openPromo();
        }
      }, 1600);
    }
  }

  /* ----------------------------------------------------------------------
   * 9b. Global One-Click Promo Code Copy ([data-js-copy-code])
   * -------------------------------------------------------------------- */
  function initCopyCodes() {
    document.querySelectorAll('[data-js-copy-code]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var code = btn.getAttribute('data-js-copy-code') || '';
        if (!code) return;
        var orig = btn.textContent;
        function flashCopied() {
          btn.textContent = 'Copied ✓';
          btn.classList.add('is-copied');
          setTimeout(function () {
            btn.textContent = orig;
            btn.classList.remove('is-copied');
          }, 1800);
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(code).then(flashCopied).catch(flashCopied);
        } else {
          var ta = document.createElement('textarea');
          ta.value = code;
          ta.style.position = 'fixed';
          ta.style.opacity = '0';
          document.body.appendChild(ta);
          ta.select();
          try { document.execCommand('copy'); } catch (e) {}
          document.body.removeChild(ta);
          flashCopied();
        }
      });
    });
  }

  /* ----------------------------------------------------------------------
   * 10. Live Campaign Countdown Timer ([data-js-countdown-end])
   * -------------------------------------------------------------------- */
  function initCampaignCountdown() {
    var nodes = document.querySelectorAll('[data-js-countdown-end]');
    if (!nodes.length) return;

    function pad(n) {
      return n < 10 ? '0' + n : String(n);
    }

    nodes.forEach(function (el) {
      var endSec = parseInt(el.getAttribute('data-js-countdown-end') || '0', 10);
      if (!endSec) return;
      var dEl = el.querySelector('[data-cd="d"]');
      var hEl = el.querySelector('[data-cd="h"]');
      var mEl = el.querySelector('[data-cd="m"]');
      var sEl = el.querySelector('[data-cd="s"]');

      function tick() {
        var rem = Math.max(0, endSec - Math.floor(Date.now() / 1000));
        var d = Math.floor(rem / 86400);
        var h = Math.floor((rem % 86400) / 3600);
        var m = Math.floor((rem % 3600) / 60);
        var s = rem % 60;
        if (dEl) dEl.textContent = pad(d);
        if (hEl) hEl.textContent = pad(h);
        if (mEl) mEl.textContent = pad(m);
        if (sEl) sEl.textContent = pad(s);
        return rem > 0;
      }

      if (tick()) {
        var iv = setInterval(function () {
          if (!tick()) clearInterval(iv);
        }, 1000);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initLiveSearch();
    initTeamTabs();
    initDrawers();
    initModals();
    initSizePills();
    initQuantityStepper();
    initCustomPersonalization();
    initDesktopNav();
    initAuthModal();
    initContactMailto();
    initPromoModal();
    initCopyCodes();
    initCampaignCountdown();
  });
})();
