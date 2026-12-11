<?php
/**
 * Storefront Promotions & Dynamic Welcome Offer Popup (#js-promo-modal).
 *
 * - Dynamically combines live Campaign Manager events, live Auto Apply Coupons tiers,
 *   and live manual retention coupons (WELCOME10 / SQUAD20) — zero hardcoded discounts.
 * - 100% Page-Cache safe (public store data only, zero user-specific nonces).
 * - Never interrupts Cart, Checkout, or My Account pages.
 *
 * @package JerseySmiths
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Fetch published manual retention promo codes (WELCOME10, SQUAD20) dynamically from WooCommerce.
 *
 * @return array<int, array{code:string, label:string, badge:string, detail:string}>
 */
function js_get_manual_promo_codes(): array {
    if (!function_exists('wc_get_coupon_id_by_code') || !class_exists('WC_Coupon')) {
        return [];
    }

    $defs = [
        'WELCOME10' => [
            'label' => __('New Customer First Order', 'jerseysmiths'),
            'extra' => __('1 use per customer', 'jerseysmiths'),
        ],
        'SQUAD20' => [
            'label' => __('Team & Squad Bulk Orders', 'jerseysmiths'),
            'extra' => __('Ideal for club & group sets', 'jerseysmiths'),
        ],
    ];

    $out = [];
    foreach ($defs as $code => $meta) {
        $cid = wc_get_coupon_id_by_code($code);
        if (!$cid) {
            continue;
        }
        $coupon = new WC_Coupon($cid);
        if (!$coupon->get_id() || 'publish' !== $coupon->get_status()) {
            continue;
        }
        $expiry = $coupon->get_date_expires();
        if ($expiry && $expiry->getTimestamp() < time()) {
            continue;
        }

        $amt   = (float) $coupon->get_amount();
        $min   = (float) $coupon->get_minimum_amount();
        $badge = $coupon->get_discount_type() === 'percent'
            ? sprintf('%s%% OFF', wc_format_localized_decimal($amt))
            : html_entity_decode(wp_strip_all_tags(wc_price($amt)), ENT_QUOTES, 'UTF-8') . ' OFF';

        $min_label = $min > 0
            ? sprintf(
                __('Orders %s+', 'jerseysmiths'),
                html_entity_decode(wp_strip_all_tags(wc_price($min, ['decimals' => $min === (float) (int) $min ? 0 : wc_get_price_decimals()])), ENT_QUOTES, 'UTF-8')
            )
            : __('No minimum order', 'jerseysmiths');

        $out[] = [
            'code'   => strtoupper($coupon->get_code()),
            'label'  => $meta['label'],
            'badge'  => $badge,
            'detail' => $min_label . ' · ' . $meta['extra'],
        ];
    }

    return $out;
}

/**
 * Render Welcome Offer & Promo Wallet modal in wp_footer on storefront browsing pages.
 */
add_action('wp_footer', static function (): void {
    // Never interrupt transactional or account flows
    if (function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page())) {
        return;
    }

    $offers   = function_exists('js_get_store_offers') ? js_get_store_offers() : ['cards' => [], 'note' => '', 'shipping' => ''];
    $vouchers = js_get_manual_promo_codes();
    $campaign = function_exists('mutisite_campaign_current') ? mutisite_campaign_current() : null;

    if (empty($offers['cards']) && empty($vouchers) && !$campaign) {
        return;
    }

    $is_seasonal = function_exists('sa_aacscwc_is_seasonal_promotion_active') && sa_aacscwc_is_seasonal_promotion_active();
    $active_prio = function_exists('sa_aacscwc_active_priority') ? sa_aacscwc_active_priority() : 0;
    $sig         = ($campaign ? (string) $campaign['slug'] : 'evergreen') . ':p' . $active_prio;

    $shop_url = function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : home_url('/shop/');
    $cta_url  = ($campaign && !empty($campaign['cta_url'])) ? (string) $campaign['cta_url'] : $shop_url;
    $cta_text = ($campaign && !empty($campaign['cta_label'])) ? (string) $campaign['cta_label'] : __('Start Shopping', 'jerseysmiths');

    $eyebrow = ($campaign && !empty($campaign['badge']))
        ? (string) $campaign['badge']
        : ($is_seasonal ? __('LIMITED-TIME EVENT', 'jerseysmiths') : __('WELCOME TO JERSEYSMITHS', 'jerseysmiths'));

    $headline = ($campaign && !empty($campaign['title']))
        ? (string) $campaign['title']
        : __('Save Automatically + Exclusive Promo Codes', 'jerseysmiths');

    $sub = ($campaign && !empty($campaign['summary']))
        ? (string) $campaign['summary']
        : __('Enjoy automatic tiered savings at checkout, free worldwide shipping over $75, plus special codes for first-time buyers and team orders.', 'jerseysmiths');
    ?>
    <div id="js-promo-modal"
         class="js-modal js-promo-modal"
         hidden
         role="dialog"
         aria-modal="true"
         aria-labelledby="js-promo-modal-title"
         data-js-promo-sig="<?php echo esc_attr($sig); ?>">
        <div class="js-modal__backdrop" data-js-modal-close></div>
        <div class="js-modal__panel js-promo-modal__panel">
            <div class="js-promo-modal__head">
                <div class="js-promo-modal__head-copy">
                    <span class="js-promo-modal__eyebrow"><?php echo esc_html($eyebrow); ?></span>
                    <h2 id="js-promo-modal-title"><?php echo esc_html($headline); ?></h2>
                    <p class="js-promo-modal__sub"><?php echo esc_html($sub); ?></p>
                </div>
                <button type="button" class="js-modal__close" data-js-modal-close aria-label="<?php esc_attr_e('Close offers', 'jerseysmiths'); ?>">×</button>
            </div>

            <div class="js-promo-modal__body">
                <?php if (!empty($offers['cards'])) : ?>
                    <div class="js-promo-block">
                        <div class="js-promo-block__head">
                            <h3><?php echo $is_seasonal ? esc_html__('Live Event Auto-Discounts', 'jerseysmiths') : esc_html__('Auto-Applied at Checkout', 'jerseysmiths'); ?></h3>
                            <span class="js-badge js-badge--pine"><?php esc_html_e('No Code Needed', 'jerseysmiths'); ?></span>
                        </div>
                        <div class="js-promo-auto-grid">
                            <?php foreach ($offers['cards'] as $card) : ?>
                                <div class="js-promo-auto-card js-promo-auto-card--<?php echo esc_attr((string) ($card['kind'] ?? 'discount')); ?>">
                                    <strong><?php echo esc_html((string) ($card['title'] ?? '')); ?></strong>
                                    <span><?php echo esc_html((string) ($card['detail'] ?? '')); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($vouchers)) : ?>
                    <div class="js-promo-block">
                        <div class="js-promo-block__head">
                            <h3><?php esc_html_e('Exclusive Promo Codes', 'jerseysmiths'); ?></h3>
                            <span class="js-badge js-badge--soft"><?php esc_html_e('Copy & Apply in Cart', 'jerseysmiths'); ?></span>
                        </div>
                        <div class="js-promo-voucher-grid">
                            <?php foreach ($vouchers as $v) : ?>
                                <div class="js-voucher-card">
                                    <div class="js-voucher-card__top">
                                        <span class="js-voucher-card__label"><?php echo esc_html($v['label']); ?></span>
                                        <span class="js-badge js-badge--lime"><?php echo esc_html($v['badge']); ?></span>
                                    </div>
                                    <div class="js-voucher-card__detail"><?php echo esc_html($v['detail']); ?></div>
                                    <div class="js-voucher-card__bar">
                                        <code class="js-voucher-code"><?php echo esc_html($v['code']); ?></code>
                                        <button type="button"
                                                class="js-btn js-btn--pine js-btn--sm js-voucher-copy"
                                                data-js-copy-code="<?php echo esc_attr($v['code']); ?>">
                                            <?php esc_html_e('Copy', 'jerseysmiths'); ?>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <p class="js-promo-modal__note">
                    <?php esc_html_e('Automatic tier discounts apply in cart with no code needed. Manual codes cannot combine with automatic tiers — checkout always honors your chosen code or highest qualifying tier.', 'jerseysmiths'); ?>
                </p>

                <div class="js-promo-modal__foot">
                    <a class="js-btn js-btn--emerald js-promo-modal__cta" href="<?php echo esc_url($cta_url); ?>" data-js-modal-close>
                        <?php echo esc_html($cta_text); ?> →
                    </a>
                    <button type="button" class="js-promo-modal__dismiss" data-js-modal-close>
                        <?php esc_html_e('Continue browsing', 'jerseysmiths'); ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php
}, 25);
