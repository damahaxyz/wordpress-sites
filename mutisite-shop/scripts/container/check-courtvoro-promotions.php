<?php
// Read-only production verification: cloned products and an in-memory guest cart.
if (get_current_blog_id() !== 1 || untrailingslashit(home_url()) !== 'https://www.courtvoro.com') { WP_CLI::error('CourtVoro only.'); }
class Courtvoro_Promotion_Check_Session extends WC_Session {
    public function __construct() { $this->_customer_id='courtvoro-promotion-check'; }
    public function has_session() { return false; }
    public function set_customer_session_cookie($set) {}
    public function save_data($old_session_key=0) {}
}
wp_set_current_user(0);
WC()->session=new Courtvoro_Promotion_Check_Session();
WC()->customer=new WC_Customer(0,true);
WC()->customer->set_shipping_country('US'); WC()->customer->set_shipping_state('CA');
WC()->customer->set_shipping_postcode('90001'); WC()->customer->set_shipping_city('Los Angeles');
WC()->customer->set_calculated_shipping(true); WC()->cart=new WC_Cart();
$ids=get_posts(['post_type'=>'product_variation','post_status'=>'publish','numberposts'=>1,'fields'=>'ids']);
if (!$ids) { WP_CLI::error('No source variation.'); }
$source=wc_get_product($ids[0]);
$usage=[];
foreach(['auto99-15','auto199-20','auto100-10'] as $code) { $usage[$code]=(new WC_Coupon($code))->get_usage_count(); }
$check=static function(float $amount,float $discount,string $coupon,int $quantity=1) use ($source) {
    $product=clone $source; $product->set_regular_price('300'); $product->set_sale_price((string)$amount); $product->set_price((string)$amount);
    $product->set_tax_status('none'); $product->set_virtual(false);
    WC()->session->set('shipping_for_package_0',false);
    WC()->cart->set_cart_contents(['check'=>['key'=>'check','product_id'=>$product->get_parent_id(),'variation_id'=>$product->get_id(),'variation'=>$product->get_variation_attributes(),'quantity'=>$quantity,'data'=>$product,'data_hash'=>wc_get_cart_item_data_hash($product)]]);
    WC()->cart->calculate_totals();
    $cart=WC()->cart;
    if(abs($cart->get_discount_total()-$discount)>0.005 || array_values($cart->get_applied_coupons())!==($coupon?[$coupon]:[])) {
        throw new RuntimeException(wp_json_encode(['subtotal'=>$cart->get_subtotal(),'discount'=>$cart->get_discount_total(),'coupons'=>$cart->get_applied_coupons()]));
    }
    $expected_shipping=$amount*$quantity>=29.9?0:7;
    if(abs($cart->get_shipping_total()-$expected_shipping)>0.005) { throw new RuntimeException('Unexpected shipping: '.$cart->get_shipping_total()); }
    echo wp_json_encode(['subtotal'=>$cart->get_subtotal(),'discount'=>$cart->get_discount_total(),'coupons'=>array_values($cart->get_applied_coupons()),'shipping'=>$cart->get_shipping_total()])."\n";
};
$check(98.99,0,''); $check(99,14.85,'auto99-15'); $check(198.99,29.85,'auto99-15');
$check(199,39.8,'auto199-20'); $check(250,50,'auto199-20'); $check(150,22.5,'auto99-15');
$check(29.89,0,''); $check(29.9,0,''); $check(50,15,'auto99-15',2); $check(50,40,'auto199-20',4);
WC()->cart->empty_cart(false); WC()->cart->calculate_totals();
if(WC()->cart->get_discount_total()!=0 || WC()->cart->get_applied_coupons()) { throw new RuntimeException('Empty cart retains promotion'); }
foreach($usage as $code=>$count) { if((new WC_Coupon($code))->get_usage_count()!==$count) { throw new RuntimeException('Coupon usage changed'); } }
WP_CLI::success('Native coupon tiers, sale items, quantity, downgrade, removal, empty cart and actual free shipping verified without orders or saved carts.');
