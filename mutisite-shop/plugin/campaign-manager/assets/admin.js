(() => {
    // 1. Media picker
    document.querySelectorAll('.mshop-campaign-media').forEach((field) => {
        const input = field.querySelector('input[type="hidden"]');
        const preview = field.querySelector('.mshop-campaign-media-preview');
        const select = field.querySelector('.mshop-campaign-media-select');
        const remove = field.querySelector('.mshop-campaign-media-remove');
        if (!input || !preview || !select || !remove) {
            return;
        }
        let frame;

        select.addEventListener('click', () => {
            if (!frame) {
                frame = wp.media({ multiple: false, library: { type: 'image' } });
                frame.on('select', () => {
                    const media = frame.state().get('selection').first().toJSON();
                    const image = document.createElement('img');
                    image.src = media.sizes?.medium?.url || media.url;
                    image.alt = media.alt || '';
                    image.style.maxWidth = '240px';
                    image.style.height = 'auto';
                    input.value = media.id;
                    preview.replaceChildren(image);
                });
            }
            frame.open();
        });
        remove.addEventListener('click', () => {
            input.value = '0';
            preview.replaceChildren();
            frame?.state().get('selection').reset();
        });
    });

    // 2. Schedule mode toggle (fixed exact dates vs annual recurring)
    const modeRadios = document.querySelectorAll('input[name="mshop_campaign[schedule_mode]"]');
    const panels = document.querySelectorAll('[data-schedule-panel]');
    if (modeRadios.length && panels.length) {
        const syncMode = () => {
            const active = document.querySelector('input[name="mshop_campaign[schedule_mode]"]:checked')?.value || 'fixed';
            panels.forEach((panel) => {
                panel.hidden = panel.getAttribute('data-schedule-panel') !== active;
            });
        };
        modeRadios.forEach((radio) => radio.addEventListener('change', syncMode));
        syncMode();
    }

    // 3. WooCommerce AJAX product search & chip picker
    document.querySelectorAll('.mshop-product-picker').forEach((picker) => {
        const ajaxUrl = picker.getAttribute('data-ajax-url');
        const nonce = picker.getAttribute('data-nonce');
        const hidden = picker.querySelector('.mshop-product-ids');
        const search = picker.querySelector('.mshop-product-search');
        const results = picker.querySelector('.mshop-product-results');
        const chips = picker.querySelector('.mshop-product-chips');
        if (!ajaxUrl || !nonce || !hidden || !search || !results || !chips) {
            return;
        }

        const getIds = () => hidden.value.split(',').map((s) => s.trim()).filter(Boolean);
        const setIds = (ids) => {
            hidden.value = ids.slice(0, 8).join(',');
        };

        const addChip = (id, title) => {
            const ids = getIds();
            const sid = String(id);
            if (ids.includes(sid) || ids.length >= 8) {
                return;
            }
            ids.push(sid);
            setIds(ids);
            const li = document.createElement('li');
            li.setAttribute('data-id', sid);
            const span = document.createElement('span');
            span.textContent = '#' + sid + ' ' + title;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'mshop-chip-remove';
            btn.textContent = '×';
            li.append(span, btn);
            chips.appendChild(li);
        };

        chips.addEventListener('click', (e) => {
            const btn = e.target.closest('.mshop-chip-remove');
            if (!btn) {
                return;
            }
            const li = btn.closest('li');
            if (!li) {
                return;
            }
            const sid = li.getAttribute('data-id');
            setIds(getIds().filter((id) => id !== sid));
            li.remove();
        });

        let timer;
        search.addEventListener('input', () => {
            clearTimeout(timer);
            const q = search.value.trim();
            if (q.length < 1) {
                results.hidden = true;
                results.replaceChildren();
                return;
            }
            timer = setTimeout(async () => {
                try {
                    const url = new URL(ajaxUrl);
                    url.searchParams.set('action', 'mshop_campaign_search_products');
                    url.searchParams.set('nonce', nonce);
                    url.searchParams.set('q', q);
                    const res = await fetch(url.toString(), { credentials: 'same-origin' });
                    const json = await res.json();
                    const items = Array.isArray(json?.data) ? json.data : [];
                    results.replaceChildren();
                    if (!items.length) {
                        results.hidden = true;
                        return;
                    }
                    items.forEach((item) => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'mshop-product-option';
                        btn.textContent = '#' + item.id + ' ' + item.title;
                        btn.addEventListener('click', () => {
                            addChip(item.id, item.title);
                            search.value = '';
                            results.hidden = true;
                            results.replaceChildren();
                        });
                        results.appendChild(btn);
                    });
                    results.hidden = false;
                } catch {
                    results.hidden = true;
                }
            }, 250);
        });

        document.addEventListener('click', (e) => {
            if (!picker.contains(e.target)) {
                results.hidden = true;
            }
        });
    });
})();
