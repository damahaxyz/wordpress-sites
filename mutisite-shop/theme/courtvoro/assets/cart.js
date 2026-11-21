/* Count quantities, using native cart state and the current store's session only. */
(() => {
  'use strict';
  const config = window.courtvoroCart;
  if (!config) return;
  const $ = window.jQuery;
  const storageKey = `courtvoro-cart-updated:${config.endpoint}`;
  let lastCount = Number(document.querySelector('[data-cv-cart-count]')?.dataset.count || 0);
  let requestVersion = 0;
  let refreshTimer;
  const label = count => (count === 1 ? config.one : config.many).replace('%d', String(count));
  const hasCartCookie = () => document.cookie.split(';').some(cookie => /^\s*woocommerce_items_in_cart=[1-9]/.test(cookie));

  function render(count, broadcast = true) {
    count = Number(count);
    if (!Number.isFinite(count) || count < 0) return;
    count = Math.floor(count);
    document.querySelectorAll('[data-cv-cart-count]').forEach(badge => {
      badge.textContent = count > 99 ? '99+' : String(count);
      badge.dataset.count = String(count);
      badge.hidden = count === 0;
    });
    document.querySelectorAll('.hv-cart-link').forEach(link => link.setAttribute('aria-label', count ? `${config.label}, ${label(count)}` : config.label));
    document.querySelectorAll('[data-cv-cart-summary]').forEach(summary => {
      summary.textContent = label(count);
      summary.hidden = count === 0;
    });
    if (count !== lastCount && broadcast) {
      try { localStorage.setItem(storageKey, `${Date.now()}:${Math.random()}`); } catch (_) { /* Storage can be disabled. */ }
    }
    lastCount = count;
  }

  async function refresh() {
    const version = ++requestVersion;
    try {
      const response = await fetch(config.endpoint, {credentials:'same-origin', cache:'no-store', headers:{Accept:'application/json'}});
      if (!response.ok) return;
      const cart = await response.json();
      if (version === requestVersion && Number.isFinite(cart.items_count)) render(cart.items_count);
    } catch (_) { /* Keep the last valid count if the network is unavailable. */ }
  }

  function scheduleRefresh() {
    clearTimeout(refreshTimer);
    refreshTimer = setTimeout(refresh, 120);
  }

  let storeConnected = false;
  function connectStore() {
    if (storeConnected || !window.wp?.data || !window.wc?.wcBlocksData?.cartStore) return storeConnected;
    storeConnected = true;
    const store = window.wc.wcBlocksData.cartStore;
    const sync = () => {
      const selectors = window.wp.data.select(store);
      if (!selectors.hasFinishedResolution('getCartData')) return;
      const count = selectors.getCartData().itemsCount;
      if (!Number.isFinite(count)) return;
      // A resolved block update is newer than any outstanding background request.
      if (count !== lastCount) { requestVersion++; render(count); }
    };
    window.wp.data.subscribe(sync, store);
    sync();
    return true;
  }

  render(lastCount, false);
  if (!connectStore() && (lastCount > 0 || hasCartCookie())) scheduleRefresh();
  $?.(() => {
    connectStore();
    $(document.body).on('added_to_cart removed_from_cart updated_wc_div updated_cart_totals', scheduleRefresh);
    $(document.body).on('wc_fragments_loaded wc_fragments_refreshed', () => {
      const badge = document.querySelector('[data-cv-cart-count]');
      if (badge) render(Number(badge.dataset.count));
    });
  });
  document.body.addEventListener('wc-blocks_added_to_cart', scheduleRefresh);
  document.body.addEventListener('wc-blocks_removed_from_cart', scheduleRefresh);
  window.addEventListener('pageshow', event => {
    connectStore();
    if (event.persisted) scheduleRefresh();
  });
  window.addEventListener('storage', event => { if (event.key === storageKey) scheduleRefresh(); });
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden && (lastCount > 0 || hasCartCookie())) scheduleRefresh();
  });
})();
