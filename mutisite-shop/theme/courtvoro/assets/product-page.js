(() => {
  'use strict';
  const dialog = document.getElementById('cv-product-size-dialog');
  const openers = [...document.querySelectorAll('.cv-size-open')];
  if (!dialog || typeof dialog.showModal !== 'function') return;
  let initialized = false;
  openers.forEach(opener => opener.addEventListener('click', event => {
    event.preventDefault();
    if (dialog.open) return;
    dialog.showModal();
    document.documentElement.classList.add('cv-size-modal-open');
    openers.forEach(link => link.setAttribute('aria-expanded', 'true'));
    if (!initialized) {
      const tab = [...dialog.querySelectorAll('.cv-size-tabs a')].find(link => link.hash === '#cv-size-' + opener.dataset.sizeChart);
      tab?.click();
      initialized = true;
    }
  }));
  dialog.querySelector('.cv-size-dialog-close')?.addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', event => {
    if (event.target !== dialog) return;
    const box = dialog.getBoundingClientRect();
    if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) dialog.close();
  });
  dialog.addEventListener('close', () => {
    document.documentElement.classList.remove('cv-size-modal-open');
    openers.forEach(link => link.setAttribute('aria-expanded', 'false'));
  });
})();
