/* Keep wide description tables scrollable without widening the product page. */
(() => {
  'use strict';
  document.querySelectorAll('.cv-product-description table').forEach(table => {
    if (table.closest('.cv-product-table-scroll')) return;
    const wrapper = document.createElement('div');
    wrapper.className = 'cv-product-table-scroll';
    table.before(wrapper);
    wrapper.append(table);
    const update = () => {
      if (wrapper.scrollWidth > wrapper.clientWidth + 1) {
        wrapper.tabIndex = 0;
        wrapper.setAttribute('role', 'region');
        const heading = wrapper.previousElementSibling;
        if (heading && /^H[2-6]$/.test(heading.tagName)) {
          wrapper.setAttribute('aria-label', heading.textContent.trim());
        } else {
          wrapper.setAttribute('aria-label', document.querySelector('.cv-product-section-title')?.textContent.trim() || 'Description');
        }
      } else {
        wrapper.removeAttribute('tabindex');
        wrapper.removeAttribute('role');
        wrapper.removeAttribute('aria-label');
      }
    };
    if (typeof ResizeObserver === 'function') new ResizeObserver(update).observe(wrapper);
    update();
  });
})();
