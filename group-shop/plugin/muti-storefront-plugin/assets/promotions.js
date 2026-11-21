(() => {
    const automatic = code => String(code).startsWith('gsm-auto-');
    const checkout = window.wc?.blocksCheckout;
    if (checkout?.registerCheckoutFilters) {
        checkout.registerCheckoutFilters('gsm-promotions', {
            // Automatic savings have their own status; omit a removable coupon chip.
            coupons: coupons => coupons.filter(coupon => !automatic(coupon.code)),
            showApplyCouponNotice: (show, extensions, args) => automatic(args?.couponCode) ? false : show,
            showRemoveCouponNotice: (show, extensions, args) => automatic(args?.couponCode) ? false : show,
        });
    }
    // Cart/Checkout Blocks read the same server-computed status as classic and mini carts.
    let previous = '';
    const render = () => {
        const target = document.querySelector('.wc-block-cart, .wc-block-checkout');
        if (!target || !window.wp?.data) return;
        let cart;
        try { cart = wp.data.select('wc/store/cart')?.getCartData(); } catch { return; }
        const messages = cart?.extensions?.['gsm-promotions']?.messages || [];
        const encoded = JSON.stringify(messages);
        let status = target.querySelector('.gsm-promotion-block-status');
        if (encoded === previous && (status || !messages.length)) return;
        previous = encoded;
        if (!messages.length) { status?.remove(); return; }
        if (!status) {
            status = document.createElement('div');
            status.className = 'gsm-promotion-status gsm-promotion-block-status';
            status.setAttribute('aria-live', 'polite');
            target.prepend(status);
        }
        status.replaceChildren(...messages.map(message => {
            const line = document.createElement('p');
            line.textContent = message;
            return line;
        }));
    };
    if (window.wp?.data) wp.data.subscribe(render);
    document.addEventListener('DOMContentLoaded', render);
    render();
})();
