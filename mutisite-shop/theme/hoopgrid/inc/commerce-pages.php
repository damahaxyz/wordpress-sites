<?php
/**
 * Cart, Checkout, Order Confirmation, and My Account visual enhancements.
 * Preserves native WooCommerce blocks, shortcodes, hooks, and personalization metadata.
 *
 * @package HoopGrid
 */

if (!defined('ABSPATH')) {
    exit;
}

// Replace the default sad-face Empty Cart block with a Pro Sport Flagship empty-cart experience.
add_filter('render_block_woocommerce/empty-cart-block', static function (string $block_content): string {
    $shop_url    = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
    $custom_term = taxonomy_exists('product_cat') ? get_term_by('slug', 'custom-jerseys', 'product_cat') : false;
    $custom_url  = ($custom_term && !is_wp_error($custom_term)) ? get_term_link($custom_term) : $shop_url;

    ob_start();
    ?>
    <div class="wp-block-woocommerce-empty-cart-block hg-empty-cart">
        <div class="hg-empty-cart__hero">
            <div class="hg-empty-cart__icon" aria-hidden="true">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/>
                    <path d="M3 6h18"/>
                    <path d="M16 10a4 4 0 0 1-8 0"/>
                </svg>
            </div>
            <h2 class="hg-empty-cart__title"><?php esc_html_e('Your Shopping Bag is Empty', 'hoopgrid'); ?></h2>
            <?php $hg_cnt = function_exists('hoopgrid_get_catalog_counts') ? hoopgrid_get_catalog_counts() : ['products_label' => '1,600+']; ?>
            <p class="hg-empty-cart__copy"><?php echo esc_html(sprintf(__('Explore %s NBA jerseys across all 30 teams or design your own custom name & number.', 'hoopgrid'), $hg_cnt['products_label'])); ?></p>
            <div class="hg-empty-cart__ctas">
                <a class="hg-btn hg-btn--primary" href="<?php echo esc_url($shop_url); ?>"><?php esc_html_e('Shop All Jerseys', 'hoopgrid'); ?></a>
                <a class="hg-btn hg-btn--outline" href="<?php echo esc_url($custom_url); ?>"><?php esc_html_e('Build Custom Jersey', 'hoopgrid'); ?></a>
            </div>
        </div>

        <div class="hg-empty-cart__recs">
            <div class="hg-section__head">
                <div>
                    <span class="hg-eyebrow"><?php esc_html_e('TRENDING NOW', 'hoopgrid'); ?></span>
                    <h3 class="hg-section__title"><?php esc_html_e('Popular Jerseys', 'hoopgrid'); ?></h3>
                </div>
                <a class="hg-section__link" href="<?php echo esc_url($shop_url); ?>"><?php esc_html_e('View All →', 'hoopgrid'); ?></a>
            </div>
            <?php echo do_shortcode('[products limit="4" columns="4" orderby="date" order="DESC"]'); ?>
        </div>
    </div>
    <?php
    return (string) ob_get_clean();
});

// Inject dynamic Free Shipping & Volume Discount Progress Bar above WooCommerce Cart Block.
add_filter('render_block_woocommerce/cart', static function (string $block_content): string {
    $cfg = function_exists('hoopgrid_get_store_settings') ? hoopgrid_get_store_settings() : [
        'currency_symbol'    => '$',
        'free_shipping_mode' => 'none',
        'free_min'           => 0.0,
        'discount_tiers'     => [],
    ];

    $milestones = [];
    if (($cfg['free_shipping_mode'] ?? 'none') === 'threshold' && (float) ($cfg['free_min'] ?? 0) > 0) {
        $milestones[] = [
            'kind'        => 'shipping',
            'min'         => round((float) $cfg['free_min'], 2),
            'shortLabel'  => __('Free Shipping', 'hoopgrid'),
            'stepLabel'   => (string) ($cfg['free_shipping_label'] ?? ''),
        ];
    }
    foreach ((array) ($cfg['discount_tiers'] ?? []) as $tier) {
        $min = (float) ($tier['min'] ?? 0);
        if ($min <= 0) {
            continue;
        }
        $milestones[] = [
            'kind'       => 'discount',
            'min'        => round($min, 2),
            'shortLabel' => (string) ($tier['short_label'] ?? ''),
            'stepLabel'  => (string) ($tier['pill'] ?? ''),
        ];
    }

    if (empty($milestones)) {
        return $block_content;
    }

    usort($milestones, static fn(array $a, array $b): int => $a['min'] <=> $b['min']);

    $shop_url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
    $subtotal = (function_exists('WC') && WC()->cart) ? (float) WC()->cart->get_subtotal() : 0.0;

    $mount = sprintf(
        '<div id="hg-cart-progress" class="hg-cart-progress" hidden data-shop-url="%s" data-currency-symbol="%s" data-milestones="%s" data-initial-subtotal="%s" aria-live="polite"></div>',
        esc_url($shop_url),
        esc_attr((string) ($cfg['currency_symbol'] ?? '$')),
        esc_attr((string) wp_json_encode($milestones)),
        esc_attr(number_format($subtotal, 2, '.', ''))
    );

    return $mount . $block_content;
});
