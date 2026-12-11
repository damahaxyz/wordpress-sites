((blocks, element, editor, i18n) => {
    const { __ } = i18n;
    const panels = {
        hero: __('Campaign Hero', 'campaign-manager'),
        module: __('Campaign Content', 'campaign-manager'),
        notice: __('Campaign Notice', 'campaign-manager'),
    };

    Object.entries(panels).forEach(([part, title]) => {
        blocks.registerBlockType('mutisite-shop/campaign-' + part, {
            apiVersion: 3,
            title,
            category: 'widgets',
            icon: 'calendar-alt',
            supports: { html: false, multiple: false },
            edit() {
                return element.createElement('div', editor.useBlockProps(),
                    element.createElement('strong', null, title),
                    element.createElement('p', null,
                        __('Shows the active campaign on the homepage. Use Campaigns to schedule and preview it.', 'campaign-manager')));
            },
            save() {
                return null;
            },
        });
    });
})(wp.blocks, wp.element, wp.blockEditor, wp.i18n);
