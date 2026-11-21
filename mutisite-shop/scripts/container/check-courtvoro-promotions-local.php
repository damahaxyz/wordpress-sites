<?php
if (wp_get_environment_type() === 'production') { WP_CLI::error('Local test environment only.'); }
if (!function_exists('mutisite_sync_cart_promotion')) { require_once WP_PLUGIN_DIR . '/mutisite-promotions/mutisite-promotions.php'; }
class CV_Promotion_Memory_Session extends WC_Session {
    public function __construct() { $this->_customer_id = 'courtvoro-local-promotion-check'; }
    public function has_session() { return false; }
    public function set_customer_session_cookie($set) {}
    public function save_data($old_session_key = 0) {}
}
$legacy_before = get_option('mutisite_promotions_legacy_codes', null);
$ids = [];
$product = new WC_Product_Simple();
try {
    foreach ([['99','198.99','15','cv-qa-99'],['199','','20','cv-qa-199']] as [$min,$max,$percent,$code]) {
        $coupon = new WC_Coupon();
        $coupon->set_code($code); $coupon->set_discount_type('percent'); $coupon->set_amount($percent);
        $coupon->set_minimum_amount($min); $coupon->set_maximum_amount($max); $coupon->set_individual_use(true);
        $coupon->set_exclude_sale_items(false); $ids[] = $coupon->save(); mutisite_set_coupon_participation($coupon,true);
    }
    wp_set_current_user(0);
    WC()->session = new CV_Promotion_Memory_Session(); WC()->customer = new WC_Customer(0,true);
    WC()->customer->set_shipping_country('US'); WC()->customer->set_shipping_state('CA'); WC()->customer->set_shipping_postcode('90001');
    WC()->customer->set_calculated_shipping(true); WC()->cart = new WC_Cart();
    $product->set_name('Temporary CourtVoro promotion verification'); $product->set_status('publish'); $product->set_regular_price('300'); $product->set_sale_price('99'); $product->set_price('99'); $product->set_tax_status('none'); $product->save();
    add_filter('woocommerce_package_rates', static fn($rates)=>['cv_qa_shipping'=>new WC_Shipping_Rate('cv_qa_shipping','QA shipping',7,[],'flat_rate')], PHP_INT_MAX);
    foreach ([[98.99,0,''],[99,14.85,'cv-qa-99'],[198.99,29.85,'cv-qa-99'],[199,39.8,'cv-qa-199'],[250,50,'cv-qa-199'],[150,22.5,'cv-qa-99'],[29.89,0,''],[29.9,0,''],[99,14.85,'cv-qa-99']] as [$amount,$expected,$code]) {
        $item=clone $product; $item->set_price($amount); $item->set_sale_price($amount);
        WC()->session->set('shipping_for_package_0',false);
        WC()->cart->set_cart_contents(['check'=>['key'=>'check','product_id'=>$product->get_id(),'variation_id'=>0,'variation'=>[],'quantity'=>1,'data'=>$item,'data_hash'=>wc_get_cart_item_data_hash($item)]]);
        WC()->cart->calculate_totals();
        $cart=WC()->cart;
        if (abs($cart->get_discount_total()-$expected)>0.005 || array_values($cart->get_applied_coupons())!==($code?[$code]:[])) {
            throw new RuntimeException(wp_json_encode(['amount'=>$amount,'discount'=>$cart->get_discount_total(),'coupons'=>$cart->get_applied_coupons(),'shipping'=>$cart->get_shipping_total()]));
        }
        $response=rest_do_request(new WP_REST_Request('GET','/wc/store/v1/cart'));
        $data=json_decode(wp_json_encode($response->get_data()),true);
        if ($response->get_status()!==200 || (int)($data['totals']['total_discount'] ?? -1)!==(int)round($expected*100)) { throw new RuntimeException('Store API discount mismatch: '.wp_json_encode($data)); }
        $method=new WC_Shipping_Free_Shipping(); $method->requires='min_amount'; $method->min_amount='29.9'; $method->ignore_discounts='no';
        if ($method->is_available([])!==($amount>=29.9)) { throw new RuntimeException('Free shipping threshold failed'); }
        echo '$'.$amount.' => discount '.$expected.', correct coupon tier and shipping eligibility'."\n";
    }
    WC()->cart->empty_cart(); WC()->cart->calculate_totals();
    if (WC()->cart->get_applied_coupons()) { throw new RuntimeException('Empty cart retained promotion'); }
    echo "PASS: boundary amounts, sale items, highest tier, downgrade, removal, empty cart and shipping.\n";
} finally {
    foreach ($ids as $id) { (new WC_Coupon($id))->delete(true); }
    if ($product->get_id()) { $product->delete(true); }
    if ($legacy_before===null) { delete_option('mutisite_promotions_legacy_codes'); } else { update_option('mutisite_promotions_legacy_codes',$legacy_before); }

}
