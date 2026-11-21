<?php
/** Evaluate unmodified upstream in disposable, non-persistent local guest carts. */
if ( wp_get_environment_type() !== 'local' ) { WP_CLI::error( 'Local audit only.' ); }
if ( class_exists( 'SA_AACSCWC_Auto_Apply_Coupons' ) ) { WP_CLI::error( 'Use a local site without the add-on loaded.' ); }
$source = '/opt/mutisite/packages/upstream-auto-apply-1.1.0/auto-apply-coupons-by-smart-coupons-for-woocommerce/auto-apply-coupons-by-smart-coupons-for-woocommerce.php';
if ( ! is_file( $source ) ) { WP_CLI::error( 'Download and extract the official upstream first.' ); }
$report = array( 'version' => '1.1.0', 'wordpress' => get_bloginfo( 'version' ), 'woocommerce' => WC_VERSION, 'tests' => array() );
require_once $source;
sa_aacscwc_coupons_initialize();
$report['loads_with_network_woocommerce_without_bridge'] = class_exists( 'SA_AACSCWC_Auto_Apply_Coupons' );
$bridge = static function ( $plugins ) { $plugins = (array) $plugins; $plugins[] = 'woocommerce/woocommerce.php'; return array_unique( $plugins ); };
add_filter( 'active_plugins', $bridge, PHP_INT_MAX );
sa_aacscwc_coupons_initialize();
$report['loads_with_process_only_bridge'] = class_exists( 'SA_AACSCWC_Auto_Apply_Coupons' );
if ( ! $report['loads_with_process_only_bridge'] ) { WP_CLI::error( 'Upstream could not be loaded for the isolated audit.' ); }
$engine = SA_AACSCWC_Auto_Apply_Coupons::get_instance();
$settings = $engine->sa_aacscwc_get_settings()['auto_apply_coupons'];
$report['settings'] = array( 'type' => $settings['type'], 'multiple' => $settings['custom_attributes']['multiple'] ?? false );
class AAC_Upstream_Audit_Memory_Session extends WC_Session {
    public function __construct() { $this->_customer_id = 'aac-upstream-local-audit'; }
    public function has_session() { return false; }
    public function set_customer_session_cookie( $set ) {}
    public function save_data( $old_session_key = 0 ) {}
}
$prior = get_option( 'sa_aacscwc_auto_apply_coupons', null );
$old_cart = WC()->cart; $old_session = WC()->session; $old_customer = WC()->customer;
$legacy_hook = has_action( 'woocommerce_after_calculate_totals', 'mutisite_sync_cart_promotion' );
if ( false !== $legacy_hook ) { remove_action( 'woocommerce_after_calculate_totals', 'mutisite_sync_cart_promotion', $legacy_hook ); }
$ids = array(); $product = null;
try {
    WC()->session = new AAC_Upstream_Audit_Memory_Session();
    WC()->customer = new WC_Customer( 0, true );
    $product = new WC_Product_Simple(); $product->set_name( 'Temporary Auto Apply source audit' ); $product->set_status( 'private' ); $product->set_virtual( true ); $product->set_tax_status( 'none' ); $product->set_regular_price( '300' ); $product->save();
    $make = static function ( $suffix, $amount, $min, $max, $type = 'percent' ) use ( &$ids ) {
        $coupon = new WC_Coupon(); $coupon->set_code( 'aac-source-audit-' . $suffix . '-' . wp_generate_password( 8, false, false ) ); $coupon->set_discount_type( $type ); $coupon->set_amount( $amount ); $coupon->set_minimum_amount( $min ); $coupon->set_maximum_amount( $max ); $coupon->set_individual_use( true ); $coupon->set_exclude_sale_items( false ); $coupon->save(); $ids[] = $coupon->get_id(); return $coupon;
    };
    $low = $make( 'low', '15', '99', '198.99' );
    $high = $make( 'high', '20', '199', '' );
    $manual = $make( 'manual', '10', '', '', 'fixed_cart' );
    $cart = static function ( $price ) use ( $product ) {
        WC()->cart = new WC_Cart(); $item = clone $product; $item->set_price( $price );
        WC()->cart->set_cart_contents( array( 'audit' => array( 'key' => 'audit', 'product_id' => $product->get_id(), 'variation_id' => 0, 'variation' => array(), 'quantity' => 1, 'data' => $item, 'data_hash' => wc_get_cart_item_data_hash( $item ) ) ) );
        WC()->cart->calculate_totals();
    };
    $snapshot = static function () use ( $low, $high, $manual ) {
        $roles = array( $low->get_code() => 'low', $high->get_code() => 'high', $manual->get_code() => 'manual' );
        return array( 'applied' => array_values( array_map( static fn( $code ) => $roles[$code] ?? 'other', WC()->cart->get_applied_coupons() ) ), 'discount' => WC()->cart->get_discount_total() );
    };
    update_option( 'sa_aacscwc_auto_apply_coupons', (string) $low->get_id(), false );
    $cart( '150' ); $engine->sa_aacscwc_auto_apply_coupons();
    $report['tests']['single_low_at_150'] = $snapshot();
    if ( abs( WC()->cart->get_discount_total() - 22.5 ) > 0.005 ) { throw new RuntimeException( 'Positive control failed.' ); }
    update_option( 'sa_aacscwc_auto_apply_coupons', '', false );
    $engine->sa_aacscwc_auto_apply_coupons(); WC()->cart->calculate_totals();
    $report['tests']['clear_setting_existing_cart'] = $snapshot();
    update_option( 'sa_aacscwc_auto_apply_coupons', array( $low->get_id(), $high->get_id() ), false );
    $cart( '250' ); $engine->sa_aacscwc_auto_apply_coupons();
    $report['tests']['array_selection_at_250'] = $snapshot();
    update_option( 'sa_aacscwc_auto_apply_coupons', (string) $high->get_id(), false );
    $cart( '250' ); $engine->sa_aacscwc_auto_apply_coupons();
    $report['tests']['single_high_at_250'] = $snapshot();
    update_option( 'sa_aacscwc_auto_apply_coupons', (string) $low->get_id(), false );
    $cart( '150' ); WC()->cart->apply_coupon( $manual->get_code() ); WC()->cart->calculate_totals();
    $report['tests']['manual_before_auto'] = $snapshot();
    $engine->sa_aacscwc_auto_apply_coupons();
    $report['tests']['manual_after_auto'] = $snapshot();
    echo wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) . PHP_EOL;
} finally {
    foreach ( $ids as $id ) { ( new WC_Coupon( $id ) )->delete( true ); }
    if ( $product && $product->get_id() ) { $product->delete( true ); }
    if ( null === $prior ) { delete_option( 'sa_aacscwc_auto_apply_coupons' ); } else { update_option( 'sa_aacscwc_auto_apply_coupons', $prior, false ); }
    WC()->cart = $old_cart; WC()->session = $old_session; WC()->customer = $old_customer;
    remove_filter( 'active_plugins', $bridge, PHP_INT_MAX );
    if ( false !== $legacy_hook ) { add_action( 'woocommerce_after_calculate_totals', 'mutisite_sync_cart_promotion', $legacy_hook ); }
}
