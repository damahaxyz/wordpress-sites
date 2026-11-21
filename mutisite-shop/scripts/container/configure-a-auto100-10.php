<?php
if (get_current_blog_id() !== 1 || untrailingslashit(home_url()) !== 'https://www.courtvoro.com' || get_woocommerce_currency() !== 'USD') {
    WP_CLI::error('Run only against production store A in USD.');
}
if (!class_exists('SA_AACSCWC_Auto_Apply_Coupons')) { WP_CLI::error('Auto Apply Coupons is not loaded.'); }
$code = 'auto100-10';
$existing_id = wc_get_coupon_id_by_code($code);
$coupon = new WC_Coupon($existing_id ?: 0);
if ($existing_id && $coupon->get_meta('_mutisite_promotion_key') !== 'a-auto100-10') {
    WP_CLI::error('An existing coupon uses this code; kept it unchanged.');
}
$other_settings = [];
foreach ([2, 3] as $id) {
    switch_to_blog($id);
    $other_settings[$id] = get_option('sa_aacscwc_auto_apply_coupons', null);
    restore_current_blog();
}
$coupon->set_code($code);
$coupon->set_status('publish');
$coupon->set_description('Store A: automatic 10% off when the merchandise subtotal reaches USD 100. Sale items included; shipping is not discounted.');
$coupon->set_discount_type('percent');
$coupon->set_amount('10');
$coupon->set_minimum_amount('100');
$coupon->set_maximum_amount('');
$coupon->set_exclude_sale_items(false);
$coupon->set_free_shipping(false);
$coupon->set_product_ids([]);
$coupon->set_excluded_product_ids([]);
$coupon->set_product_categories([]);
$coupon->set_excluded_product_categories([]);
$coupon->set_email_restrictions([]);
$coupon->set_date_expires(null);
$coupon->update_meta_data('_mutisite_promotion_key', 'a-auto100-10');
$id = $coupon->save();
update_option('woocommerce_enable_coupons', 'yes');
update_option('sa_aacscwc_auto_apply_coupons', (string) $id, false);
foreach ($other_settings as $site_id => $before) {
    switch_to_blog($site_id);
    if (get_option('sa_aacscwc_auto_apply_coupons', null) !== $before) { WP_CLI::error('Another store setting changed.'); }
    restore_current_blog();
}
WP_CLI::success(wp_json_encode(['coupon_id' => $id, 'code' => $code, 'minimum_usd' => '100', 'discount_percent' => '10', 'sale_items' => true, 'free_shipping' => false, 'selected_for_auto_apply' => true], JSON_UNESCAPED_SLASHES));
