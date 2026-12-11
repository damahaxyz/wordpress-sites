(() => {
    const textarea = document.getElementById('mshop-campaign-html');
    const formatButton = document.querySelector('[data-mshop-format-html]');
    if (!textarea || !formatButton) {
        return;
    }

    const blockTags = new Set([
        'address', 'article', 'aside', 'blockquote', 'dd', 'details', 'div', 'dl', 'dt',
        'fieldset', 'figcaption', 'figure', 'footer', 'form', 'h1', 'h2', 'h3', 'h4',
        'h5', 'h6', 'header', 'hr', 'li', 'main', 'nav', 'ol', 'p', 'picture', 'pre',
        'section', 'summary', 'table', 'tbody', 'td', 'tfoot', 'th', 'thead', 'tr', 'ul',
    ]);
    const productShortcodes = new Set(['products', 'sa_aacscwc_offers']);

    function formatHtml(source) {
        // Match quoted attributes, comments, shortcodes and whitespace-sensitive elements as whole tokens.
        const tokens = /<!--[\s\S]*?(?:-->|$)|<(pre|textarea|script|style|code|kbd|samp|svg|math)\b(?:[^"'<>]|"[^"]*"|'[^']*')*>[\s\S]*?(?:<\/\1\s*>|$)|\[\[?\/?([a-z][\w-]*)(?=[\s/\]])(?:[^\]"']|"[^"]*"|'[^']*')*\]\]?|<(\/?)([a-z][\w:-]*)(?=[\s/>])(?:[^"'<>]|"[^"]*"|'[^']*')*>|[^<[]+|[<[]/gi;
        const blocks = [];
        const output = [];
        let pending = '';
        let previous;

        for (const [token, opaqueTag, shortcode, closing, htmlTag] of source.matchAll(tokens)) {
            if (/^[\t\n\f\r ]+$/.test(token)) {
                pending += token;
                continue;
            }

            const tag = (htmlTag || opaqueTag || '').toLowerCase();
            const block = blockTags.has(tag);
            const standalone = block || (productShortcodes.has(shortcode) && !token.startsWith('[[') && !token.startsWith('[/'));
            const opening = block && !opaqueTag && !closing && tag !== 'hr' && !token.endsWith('/>');
            if (block && closing) {
                const position = blocks.lastIndexOf(tag);
                if (position !== -1) {
                    blocks.length = position;
                }
            }

            // Keep text and adjacent inline HTML as entered.
            const emptyBlock = closing && previous?.opening && previous.tag === tag && !pending;
            if (standalone && previous?.standalone && !emptyBlock) {
                output.push('\n', '  '.repeat(blocks.length));
            } else {
                output.push(pending);
            }
            output.push(token);
            pending = '';
            previous = { tag, opening, standalone };
            if (opening) {
                blocks.push(tag);
            }
        }
        output.push(pending);
        return output.join('');
    }

    const settings = window.mshopCampaignLandingEditor;
    const editor = settings && window.wp?.codeEditor?.initialize(textarea, settings)?.codemirror;
    if (editor) {
        editor.getInputField().setAttribute('aria-describedby', 'mshop-campaign-html-help');
        editor.on('change', (instance) => instance.save());
    }

    formatButton.hidden = false;
    formatButton.addEventListener('click', () => {
        const source = editor ? editor.getValue() : textarea.value;
        const formatted = formatHtml(source);
        if (formatted === source) {
            return;
        }
        if (editor) {
            const last = editor.lastLine();
            editor.replaceRange(formatted, { line: 0, ch: 0 }, { line: last, ch: editor.getLine(last).length }, 'format');
            editor.setCursor(0, 0);
            editor.focus();
        } else {
            textarea.setRangeText(formatted, 0, source.length, 'start');
            textarea.focus();
        }
    });
})();
