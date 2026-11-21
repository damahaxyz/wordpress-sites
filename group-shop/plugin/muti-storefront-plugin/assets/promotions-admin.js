(() => {
    const form = document.querySelector('.gsm-promotions-form');
    if (!form) return;
    const rows = form.querySelector('.gsm-tiers tbody');
    const add = form.querySelector('.gsm-tier-add');
    let index = rows.children.length;
    const update = () => {
        add.disabled = rows.children.length >= 10;
        const amount = form.querySelector('[name="free_min"]');
        amount.disabled = form.querySelector('[name="free_mode"]').value !== 'custom';
        amount.required = !amount.disabled;
    };
    add.addEventListener('click', () => {
        if (rows.children.length >= 10) return;
        const template = document.getElementById('gsm-tier-template').content.cloneNode(true);
        template.querySelectorAll('[name]').forEach(input => { input.name = input.name.replace('__INDEX__', String(index)); });
        index += 1;
        const focus = template.querySelector('input');
        rows.append(template);
        update();
        focus.focus();
    });
    rows.addEventListener('click', event => {
        const button = event.target.closest('.gsm-tier-remove');
        if (!button) return;
        button.closest('tr').remove();
        update();
        add.focus();
    });
    form.querySelector('[name="free_mode"]').addEventListener('change', update);
    update();
})();
