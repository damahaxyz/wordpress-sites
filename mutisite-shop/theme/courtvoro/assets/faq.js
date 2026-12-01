(() => {
    'use strict';
    const root = document.querySelector('[data-faq]');
    if (!root) return;
    const groups = [...root.querySelectorAll('[data-faq-group]')];
    const items = [...root.querySelectorAll('.cv-faq-item')];
    const input = root.querySelector('[data-faq-query]');
    const tools = root.querySelector('[data-faq-tools]');
    const status = root.querySelector('[data-faq-status]');
    const empty = root.querySelector('[data-faq-empty]');
    const topics = [...root.querySelectorAll('[data-faq-topic]')];
    if (!groups.length || !items.length || !input || !tools || !status || !empty) return;
    const normalize = value => value.normalize('NFKD').replace(/\p{Diacritic}/gu, '').toLocaleLowerCase().replace(/[’']/g, '').replace(/[^\p{L}\p{N}\s]/gu, ' ').replace(/\s+/g, ' ').trim();
    const texts = new Map(items.map(item => [item, normalize(`${item.closest('[data-faq-group]').querySelector('h2').textContent} ${item.textContent}`)]));
    let initialOpen = null;
    const totals = () => `${items.length} answers across ${groups.length} topics`;
    const filter = () => {
        const query = input.value.trim();
        const words = normalize(query).split(' ').filter(Boolean);
        root.classList.toggle('cv-faq-is-searching', words.length > 0);
        if (words.length && !initialOpen) initialOpen = new Map(items.map(item => [item, item.open]));
        let count = 0;
        items.forEach(item => {
            const visible = words.every(word => texts.get(item).includes(word));
            item.hidden = !visible;
            if (visible) count++;
            if (words.length) item.open = visible;
            else if (initialOpen) item.open = initialOpen.get(item);
        });
        groups.forEach(group => { group.hidden = ![...group.querySelectorAll('.cv-faq-item')].some(item => !item.hidden); });
        empty.hidden = count !== 0;
        root.querySelector('[data-faq-form] [data-faq-clear]').hidden = !query;
        status.textContent = words.length ? `${count} ${count === 1 ? 'answer' : 'answers'} for “${query}”` : totals();
        if (!words.length) initialOpen = null;
    };
    const clear = (focus = false) => { input.value = ''; filter(); if (focus) input.focus(); };
    input.addEventListener('input', filter);
    root.querySelector('[data-faq-form]').addEventListener('submit', event => { event.preventDefault(); filter(); });
    root.querySelectorAll('[data-faq-clear]').forEach(button => button.addEventListener('click', () => clear(true)));
    input.addEventListener('keydown', event => { if (event.key === 'Escape' && input.value) { event.preventDefault(); clear(); } });
    root.querySelector('[data-faq-expand]').addEventListener('click', () => items.filter(item => !item.hidden).forEach(item => { item.open = true; }));
    root.querySelector('[data-faq-collapse]').addEventListener('click', () => items.filter(item => !item.hidden).forEach(item => { item.open = false; }));
    const currentTopic = id => topics.forEach(link => { if (link.getAttribute('href') === `#${id}`) link.setAttribute('aria-current', 'location'); else link.removeAttribute('aria-current'); });
    const revealHash = (focus = false) => {
        let id;
        try { id = decodeURIComponent(location.hash.slice(1)); } catch { return; }
        const target = document.getElementById(id);
        if (!target || !root.contains(target)) return;
        if (input.value) clear();
        const item = target.closest('.cv-faq-item');
        const group = target.closest('[data-faq-group]');
        if (item) item.open = true;
        if (group) currentTopic(group.id);
        requestAnimationFrame(() => {
            target.scrollIntoView({block:'start', behavior:'instant'});
            if (focus && item) item.querySelector('summary').focus({preventScroll:true});
        });
    };
    root.querySelectorAll('a[href^="#faq-"]').forEach(link => link.addEventListener('click', () => {
        if (input.value) clear();
        if (link.hash === location.hash) revealHash(true);
    }));
    window.addEventListener('hashchange', () => revealHash(true));
    topics.forEach(link => {
        const group = groups.find(group => group.dataset.faqGroup === link.dataset.faqTopic);
        if (group) link.querySelector('[data-faq-topic-count]').textContent = group.querySelectorAll('.cv-faq-item').length;
    });
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(entries => {
            const visible = entries.filter(entry => entry.isIntersecting && !entry.target.hidden).sort((a,b) => a.boundingClientRect.top - b.boundingClientRect.top);
            if (visible.length) currentTopic(visible[0].target.id);
        }, {rootMargin:'-4% 0px -65% 0px',threshold:0});
        groups.forEach(group => observer.observe(group));
    }
    status.textContent = totals();
    tools.hidden = false;
    currentTopic(groups[0].id);
    revealHash();
})();
