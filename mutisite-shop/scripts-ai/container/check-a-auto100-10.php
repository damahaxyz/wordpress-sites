<?php
// Native WooCommerce calculations with an in-memory guest cart only.
if (get_current_blog_id() !== 1 || untrailingslashit(home_url()) !== 'https://www.courtvoro.com') { WP_CLI::error('Store A only.'); }
class Mutisite_Promotion_Memory_Session extends WC_Session {
    public function __construct() { $this->_customer_id = 'mutisite-promotion-check'; }
    public function has_session() { return false; }
    public function set_customer_session_cookie($set) {}
    public function save_data($old_session_key = 0) {}
}
wp_set_current_user(0);
WC()->session = new Mutisite_Promotion_Memory_Session();
WC()->customer = new WC_Customer(0, true);
WC()->customer->set_shipping_country('US');
WC()->customer->set_shipping_state('CA');
WC()->customer->set_shipping_postcode('90001');
WC()->customer->set_shipping_city('Los Angeles');
WC()->customer->set_calculated_shipping(true);
WC()->cart = new WC_Cart();
add_filter('woocommerce_package_rates', static function ($rates) {
    return ['promotion_test_flat' => new WC_Shipping_Rate('promotion_test_flat', 'Test shipping', 12.50, [], 'flat_rate')];
}, PHP_INT_MAX);
$ids = get_posts(['post_type' => 'product_variation', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC']);
if (!$ids) { WP_CLI::error('No existing variation for the in-memory calculation.'); }
$source_product = wc_get_product($ids[0]);
$coupon_id = (int) get_option('sa_aacscwc_auto_apply_coupons');
$coupon = new WC_Coupon($coupon_id);
$code = $coupon->get_code();
if ($code !== 'auto100-10' || $coupon->get_exclude_sale_items() || $coupon->get_free_shipping()) { WP_CLI::error('Coupon configuration mismatch.'); }
$usage_before = $coupon->get_usage_count();
$set_cart = static function (string $sale, int $quantity) use ($source_product) {
    $product = clone $source_product;
    $product->set_regular_price('160.00');
    $product->set_sale_price($sale);
    $product->set_price($sale);
    $product->set_tax_status('none');
    $product->set_virtual(false);
    WC()->session->set('shipping_for_package_0', false);
    WC()->cart->set_cart_contents(['promotion-check' => [
        'key' => 'promotion-check', 'product_id' => $product->get_parent_id(), 'variation_id' => $product->get_id(),
        'variation' => $product->get_variation_attributes(), 'quantity' => $quantity, 'data' => $product, 'data_hash' => wc_get_cart_item_data_hash($product),
    ]]);
    WC()->cart->calculate_totals();
    do_action('woocommerce_check_cart_items');
    SA_AACSCWC_Auto_Apply_Coupons::get_instance()->sa_aacscwc_auto_apply_coupons();
    WC()->cart->calculate_totals();
};
$assert_cart = static function (string $name, string $subtotal, string $discount, bool $applied) use ($code) {
    $cart = WC()->cart;
    if (abs((float) $cart->get_subtotal() - (float) $subtotal) > 0.005 || abs((float) $cart->get_discount_total() - (float) $discount) > 0.005 || $cart->has_discount($code) !== $applied) {
        WP_CLI::error($name . ': ' . wp_json_encode(['subtotal' => $cart->get_subtotal(), 'discount' => $cart->get_discount_total(), 'coupons' => $cart->get_applied_coupons()]));
    }
    if (abs((float) $cart->get_shipping_total() - 12.50) > 0.005) { WP_CLI::error('Shipping changed: ' . $cart->get_shipping_total()); }
    WP_CLI::log($name . ': ' . wp_json_encode(['merchandise' => $cart->get_subtotal(), 'discount' => $cart->get_discount_total(), 'shipping' => $cart->get_shipping_total(), 'total' => $cart->get_total('edit')]));
};
$set_cart('99.99', 1);
$assert_cart('Below threshold, even with shipping total above $100', '99.99', '0', false);
$set_cart('50.00', 2);
$assert_cart('Exactly $100 of sale-priced goods', '100', '10', true);
$set_cart('60.00', 2);
$assert_cart('$120 of sale-priced goods', '120', '12', true);
$set_cart('80.00', 1);
$assert_cart('Reduced below threshold removes coupon', '80', '0', false);
if ((new WC_Coupon($coupon_id))->get_usage_count() !== $usage_before) { WP_CLI::error('Coupon usage count changed.'); }
WP_CLI::success('Threshold, sale-price stacking, automatic apply/removal and unchanged shipping verified without orders or persistent customer carts.');
