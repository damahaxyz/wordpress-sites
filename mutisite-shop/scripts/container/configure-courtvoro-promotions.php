<?php
if ( get_current_blog_id() !== 1 || untrailingslashit(home_url()) !== 'https://www.courtvoro.com' || get_woocommerce_currency() !== 'USD' ) {
    WP_CLI::error('Production CourtVoro USD store only.');
}
if (!function_exists('mutisite_sync_cart_promotion')) { WP_CLI::error('Activate mutisite-promotions first.'); }
$tiers = [
    ['minimum' => '99', 'maximum' => '198.99', 'percent' => '15', 'code' => 'auto99-15'],
    ['minimum' => '199', 'maximum' => '', 'percent' => '20', 'code' => 'auto199-20'],
];
foreach ($tiers as $tier) {
    $id = wc_get_coupon_id_by_code($tier['code']);
    if ($id && (new WC_Coupon($id))->get_meta('_mutisite_promotion_key') !== 'courtvoro-' . $tier['code']) {
        WP_CLI::error('Unmanaged coupon conflict: ' . $tier['code']);
    }
}
foreach ($tiers as $tier) {
    $coupon = new WC_Coupon(wc_get_coupon_id_by_code($tier['code']) ?: 0);
    $coupon->set_code($tier['code']);
    $coupon->set_status('publish');
    $coupon->set_discount_type('percent');
    $coupon->set_amount($tier['percent']);
    $coupon->set_minimum_amount($tier['minimum']);
    $coupon->set_maximum_amount($tier['maximum']);
    $coupon->set_individual_use(true);
    $coupon->set_exclude_sale_items(false);
    $coupon->set_free_shipping(false);
    $coupon->set_description('CourtVoro automatic ' . $tier['percent'] . '% merchandise discount. Highest qualifying tier only; sale items included.');
    $coupon->update_meta_data('_mutisite_promotion_key', 'courtvoro-' . $tier['code']);
    $coupon->save();
    mutisite_set_coupon_participation($coupon,true);
    mutisite_set_coupon_participation($coupon,true);
}
$legacy_id = wc_get_coupon_id_by_code('auto100-10');
if ($legacy_id) { $legacy = new WC_Coupon($legacy_id); $legacy->set_status('draft'); $legacy->save(); }
update_option('sa_aacscwc_auto_apply_coupons', '', false);
update_option('woocommerce_enable_coupons', 'yes');
update_option('woocommerce_shipping_hide_rates_when_free', 'yes');
mutisite_remember_coupon_code('auto100-10');
WP_CLI::success('CourtVoro: 15% at $99, 20% at $199. Highest tier only; native free shipping takes priority when available.');
