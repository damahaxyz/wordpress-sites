(() => {
  'use strict';
  const field = document.getElementById('sc-manual-ids');
  const search = document.getElementById('sc-search');
  if (!field || !search) return;
  const selected = document.getElementById('sc-selected');
  const results = document.getElementById('sc-search-results');
  const status = document.getElementById('sc-search-status');
  const button = document.getElementById('sc-search-button');
  const known = new Map(Array.from(selected.children).map(li => [Number(li.dataset.id), li.dataset.title]));
  const ids = () => [...new Set(field.value.split(/[\s,，]+/).filter(x => /^\d+$/.test(x) && Number.isSafeInteger(Number(x)) && Number(x) > 0).map(Number))];
  function render() {
    selected.replaceChildren();
    ids().forEach(id => {
      const li = document.createElement('li');
      const label = document.createElement('span');
      label.textContent = `${known.get(id) || sitemapControl.idLabel} · #${id}`;
      const remove = document.createElement('button');
      remove.type = 'button'; remove.className = 'button-link-delete';
      remove.textContent = sitemapControl.remove;
      remove.setAttribute('aria-label', `${sitemapControl.remove}: ${known.get(id) || id}`);
      remove.addEventListener('click', () => { field.value = ids().filter(x => x !== id).join(', '); render(); field.focus(); });
      li.append(label, remove); selected.append(li);
    });
  }
  let controller;
  async function runSearch() {
    controller?.abort(); controller = new AbortController();
    const term = search.value.trim();
    results.replaceChildren(); status.textContent = '';
    if (term.length < 2 && !/^\d+$/.test(term)) return;
    status.textContent = sitemapControl.searching;
    const url = new URL(sitemapControl.url);
    url.searchParams.set('action', 'sitemap_control_search'); url.searchParams.set('nonce', sitemapControl.nonce); url.searchParams.set('q', term);
    try {
      const response = await fetch(url, {credentials:'same-origin', signal:controller.signal});
      const body = await response.json();
      if (!response.ok || !body.success || !Array.isArray(body.data)) throw new Error('Search failed');
      status.textContent = body.data.length ? '' : sitemapControl.empty;
      body.data.forEach(item => {
        known.set(item.id, item.title);
        const li = document.createElement('li');
        const label = document.createElement('span'); label.textContent = `${item.title} · ${item.type} · #${item.id}`;
        const add = document.createElement('button'); add.type = 'button'; add.className = 'button'; add.textContent = sitemapControl.add;
        add.setAttribute('aria-label', `${sitemapControl.add}: ${item.title}`);
        add.addEventListener('click', () => { field.value = [...new Set([...ids(), item.id])].join(', '); render(); });
        li.append(label, add); results.append(li);
      });
      render();
    } catch (error) { if (error.name !== 'AbortError') status.textContent = sitemapControl.error; }
  }
  button.addEventListener('click', runSearch);
  search.addEventListener('keydown', event => { if (event.key === 'Enter') {event.preventDefault(); runSearch();} });
  field.addEventListener('input', render);
  render();
  const featured = document.getElementById('sc-featured-urls');
  const featuredInput = document.getElementById('sc-featured-input');
  const featuredList = document.getElementById('sc-featured-list');
  const featuredStatus = document.getElementById('sc-featured-status');
  if (featured && featuredInput && featuredList) {
    const lines = () => [...new Set(featured.value.split(/\r?\n/).map(x => x.trim()).filter(Boolean))];
    function renderFeatured() {
      featuredList.replaceChildren();
      lines().forEach(url => {
        const li = document.createElement('li');
        const label = document.createElement('span'); label.textContent = url;
        const remove = document.createElement('button'); remove.type = 'button'; remove.className = 'button-link-delete'; remove.textContent = sitemapControl.removeUrl;
        remove.setAttribute('aria-label', `${sitemapControl.removeUrl}: ${url}`);
        remove.addEventListener('click', () => { featured.value = lines().filter(x => x !== url).join('\n'); renderFeatured(); featured.focus(); });
        li.append(label, remove); featuredList.append(li);
      });
    }
    function addFeatured() {
      const url = featuredInput.value.trim();
      if (!url) { featuredInput.focus(); return; }
      featured.value = [...new Set([...lines(), url])].join('\n'); featuredInput.value = ''; renderFeatured(); featuredStatus.textContent = sitemapControl.urlAdded; featuredInput.focus();
    }
    document.getElementById('sc-featured-add').addEventListener('click', addFeatured);
    featuredInput.addEventListener('keydown', event => { if (event.key === 'Enter') { event.preventDefault(); addFeatured(); } });
    featured.addEventListener('input', renderFeatured);
    renderFeatured();
  }
})();
