/* Adapt classic and React notices without moving nodes owned by WooCommerce. */
(() => {
  'use strict';
  const region = document.getElementById('cv-toast-region');
  if (!region || typeof MutationObserver !== 'function') return;
  const strings = window.courtvoroToastStrings;
  const selector = '.woocommerce-message, .woocommerce-error, .woocommerce-info, .wc-block-components-notice-banner, .wc-block-components-notice-snackbar, .wc-block-components-snackbar, .components-snackbar';
  const contentSelector = '.wc-block-components-notice-banner__content, .wc-block-components-snackbar__content, .components-snackbar__content';
  const dismissSelector = '.wc-block-components-notice-banner__dismiss, .wc-block-components-snackbar__dismiss, .components-snackbar__dismiss-button';
  const seen = new WeakMap();
  const active = new Map();
  let scheduled = false;
  let sequence = 0;

  const icon = type => {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('aria-hidden', 'true');
    const path = document.createElementNS(svg.namespaceURI, 'path');
    path.setAttribute('d', ({success:'m6 12 4 4 8-8', error:'m8 8 8 8M16 8l-8 8', warning:'M12 6v7m0 4v1', info:'M12 11v7m0-12v1'})[type]);
    svg.append(path);
    return svg;
  };

  const getType = source => {
    if (source.matches('.woocommerce-error, .is-error, .is-error-notice')) return 'error';
    if (source.matches('.is-warning')) return 'warning';
    if (source.matches('.woocommerce-message, .is-success, .components-snackbar, .wc-block-components-notice-snackbar, .wc-block-components-snackbar')) return 'success';
    return 'info';
  };

  function pause(record) {
    if (!record.timer) return;
    clearTimeout(record.timer);
    record.timer = null;
    record.remaining = Math.max(0, record.remaining - (performance.now() - record.started));
  }

  function resume(record) {
    if (!record.remaining || record.timer || record.closed || document.hidden || record.toast.matches(':hover, :focus-within')) return;
    record.started = performance.now();
    record.timer = setTimeout(() => close(record), record.remaining);
  }

  function close(record, dismissSource = false) {
    if (record.closed) return;
    record.closed = true;
    pause(record);
    const focused = record.toast.contains(document.activeElement);
    const next = record.toast.nextElementSibling || record.toast.previousElementSibling;
    record.toast.remove();
    active.delete(record.key);
    if (focused) {
      const target = next?.querySelector('.cv-toast-close') || record.returnFocus;
      if (target?.isConnected && !target.closest('.cv-notice-source')) target.focus({preventScroll:true});
      else document.getElementById('hv-main')?.focus({preventScroll:true});
    }
    if (dismissSource) {
      record.sources.forEach(source => source.querySelector(dismissSelector)?.click());
    }
  }

  function show(source, content, type, key) {
    const duplicate = active.get(key);
    if (duplicate) {
      duplicate.sources.add(source);
      return duplicate;
    }
    const toast = document.createElement('div');
    toast.className = 'cv-toast';
    toast.dataset.type = type;
    toast.setAttribute('role', 'group');
    const title = document.createElement('p');
    title.className = 'cv-toast-title';
    title.id = `cv-toast-title-${++sequence}`;
    title.textContent = strings[type];
    toast.setAttribute('aria-labelledby', title.id);
    const badge = document.createElement('span');
    badge.className = 'cv-toast-icon';
    badge.append(icon(type));
    const body = document.createElement('div');
    body.className = 'cv-toast-body';
    const message = document.createElement('div');
    message.className = 'cv-toast-content';
    if (content.matches('ul, ol')) {
      const list = document.createElement(content.tagName.toLowerCase());
      list.append(...[...content.childNodes].map(node => node.cloneNode(true)));
      message.append(list);
    } else message.append(...[...content.childNodes].map(node => node.cloneNode(true)));
    message.querySelectorAll(dismissSelector + ', script, style').forEach(node => node.remove());
    message.querySelectorAll('[id], [role="alert"], [role="status"], [aria-live]').forEach(node => {
      node.removeAttribute('id');
      node.removeAttribute('role');
      node.removeAttribute('aria-live');
    });
    const sourceActions = [...content.querySelectorAll('a, button')].filter(node => !node.matches(dismissSelector));
    const actions = [...message.querySelectorAll('a, button')];
    actions.forEach((action, index) => action.addEventListener('click', event => {
      // Delegate back to the original node so React callbacks, undo and field links still work.
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || !sourceActions[index]?.isConnected) return;
      event.preventDefault();
      event.stopPropagation();
      sourceActions[index].click();
    }));
    // Classic WooCommerce places its floated action before the message text.
    actions.filter(action => action.matches('.button, .restore-item, button')).forEach(action => message.append(action));
    const closeButton = document.createElement('button');
    closeButton.type = 'button';
    closeButton.className = 'cv-toast-close';
    closeButton.setAttribute('aria-label', strings.dismiss);
    closeButton.append(icon('error'));
    body.append(title, message);
    toast.append(badge, body, closeButton);
    const words = message.textContent.trim().split(/\s+/).length;
    const record = {key, toast, sources:new Set([source]), returnFocus:document.activeElement, closed:false, timer:null,
      remaining:type === 'error' || type === 'warning' || actions.length ? 0 : Math.min(18000, Math.max(6500, words * 280))};
    active.set(key, record);
    region.prepend(toast);
    closeButton.addEventListener('click', () => close(record, true));
    toast.addEventListener('mouseenter', () => pause(record));
    toast.addEventListener('mouseleave', () => resume(record));
    toast.addEventListener('focusin', () => pause(record));
    toast.addEventListener('focusout', () => queueMicrotask(() => resume(record)));
    toast.addEventListener('keydown', event => {
      if (event.key === 'Escape') { event.preventDefault(); event.stopPropagation(); close(record, true); }
    });
    // Block notices already announce through wp.a11y; classic notices use our live regions.
    if (!source.matches('.wc-block-components-notice-banner, .wc-block-components-snackbar, .components-snackbar')) {
      const announcer = document.getElementById(type === 'error' ? 'cv-toast-assertive' : 'cv-toast-polite');
      const line = document.createElement('div');
      line.setAttribute('aria-atomic', 'true');
      line.textContent = `${strings[type]}. ${message.textContent.trim()}`;
      announcer.append(line);
      while (announcer.childElementCount > 5) announcer.firstElementChild.remove();
    }
    resume(record);
    return record;
  }

  function scan() {
    scheduled = false;
    document.querySelectorAll(selector).forEach(source => {
      if (source.closest('#cv-toast-region, .cv-account-empty, dialog:not([open]), [inert]') || source.parentElement?.closest(selector)) return;
      const content = source.querySelector(contentSelector) || source;
      if (!content.textContent.trim() || content.querySelector('form, input:not([type="hidden"]), select, textarea')) return;
      const type = getType(source);
      const fingerprint = `${type}:${content.innerHTML}`;
      if (seen.get(source)?.fingerprint === fingerprint) {
        if (!source.classList.contains('cv-notice-source')) source.classList.add('cv-notice-source');
        return;
      }
      const previous = seen.get(source);
      if (previous?.record && !previous.record.closed) {
        previous.record.sources.delete(source);
        if (!previous.record.sources.size) close(previous.record);
      }
      const key = `${type}:${content.textContent.replace(/\s+/g, ' ').trim()}:${[...content.querySelectorAll('a')].map(a=>a.getAttribute('href')).join('|')}`;
      const record = show(source, content, type, key);
      seen.set(source, {fingerprint, record});
      // The original stays in place for React reconciliation and delegated native actions.
      source.classList.add('cv-notice-source');
      source.setAttribute('aria-hidden', 'true');
    });
    active.forEach(record => {
      record.sources.forEach(source => { if (!source.isConnected) record.sources.delete(source); });
      if (!record.sources.size) close(record);
    });
  }

  function schedule() {
    if (!scheduled) { scheduled = true; queueMicrotask(scan); }
  }
  new MutationObserver(mutations => {
    if (mutations.some(m => !region.contains(m.target) && !m.target.parentElement?.closest('#cv-toast-polite, #cv-toast-assertive'))) schedule();
  }).observe(document.body, {subtree:true, childList:true, characterData:true, attributes:true, attributeFilter:['class']});
  document.addEventListener('visibilitychange', () => active.forEach(record => document.hidden ? pause(record) : resume(record)));
  window.addEventListener('pageshow', schedule);
  scan();

  window.jQuery?.(() => {
    const $ = window.jQuery;
    const nativeScroll = $.scroll_to_notices;
    if (nativeScroll) $.scroll_to_notices = function(element) {
      scan();
      if (element?.is('.cv-notice-source') || element?.find('.cv-notice-source').length) return;
      return nativeScroll.apply(this, arguments);
    };
    $(document.body).on('updated_wc_div updated_cart_totals checkout_error applied_coupon removed_coupon wc_fragments_refreshed', schedule);
  });
})();
