(() => {
  'use strict';
  document.querySelectorAll('[data-size-guide]').forEach(guide => {
  const nav = guide.querySelector('.cv-size-tabs');
  const units = guide.querySelector('.cv-size-units');
  if (!nav || !units) return;
  const tabs = [...nav.querySelectorAll('a')];
  const panels = [...guide.querySelectorAll('.cv-size-panel')];
  if (!tabs.length || tabs.length !== panels.length) return;
  const embedded = Boolean(guide.closest('dialog'));
  const buttons = [...units.querySelectorAll('button')];
  function selectTab(index, updateHash = false) {
    tabs.forEach((tab, i) => {
      tab.setAttribute('aria-selected', String(i === index));
      tab.tabIndex = i === index ? 0 : -1;
      panels[i].hidden = i !== index;
    });
    if (updateHash && !embedded) history.replaceState(null, '', tabs[index].hash);
  }
  nav.setAttribute('role', 'tablist');
  tabs.forEach((tab, index) => {
    tab.setAttribute('role', 'tab');
    tab.setAttribute('aria-controls', panels[index].id);
    panels[index].setAttribute('role', 'tabpanel');
    panels[index].setAttribute('aria-labelledby', tab.id);
    tab.addEventListener('click', event => { event.preventDefault(); selectTab(index, true); });
    tab.addEventListener('keydown', event => {
      let next = index;
      if (event.key === ' ' || event.key === 'Enter') next = index;
      else if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
      else if (event.key === 'ArrowLeft') next = (index + tabs.length - 1) % tabs.length;
      else if (event.key === 'Home') next = 0;
      else if (event.key === 'End') next = tabs.length - 1;
      else return;
      event.preventDefault();
      selectTab(next, true);
      tabs[next].focus();
    });
  });
  buttons.forEach(button => button.addEventListener('click', () => {
    guide.dataset.sizeUnit = button.dataset.sizeUnit;
    buttons.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
  }));
  guide.dataset.sizeUnit = 'cm';
  guide.classList.add('cv-size-ready');
  units.hidden = false;
  const fromHash = () => {
    const index = tabs.findIndex(tab => tab.hash === location.hash);
    selectTab(index < 0 ? 0 : index);
  };
  if (embedded) selectTab(0);
  else {
    fromHash();
    window.addEventListener('hashchange', fromHash);
  }
  });
})();
