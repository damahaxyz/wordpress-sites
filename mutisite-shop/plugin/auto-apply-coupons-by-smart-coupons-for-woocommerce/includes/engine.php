<?php
defined( 'ABSPATH' ) || exit;
/** Synchronize native cart totals for classic, AJAX and Store API requests. */
function sa_aacscwc_sync_cart_promotion( $cart ): void {
	static $syncing = array();
	$site = get_current_blog_id();
	if ( ! empty( $syncing[$site] ) || sa_aacscwc_old_engine_active() || ! $cart instanceof WC_Cart || ( is_admin() && ! wp_doing_ajax() ) ) { return; }
	$session = WC()->session;
	$tracked = (array) ( $session ? $session->get( 'sa_aacscwc_auto_codes', array() ) : array() );
	if ( $session && ! $session->get( 'sa_aacscwc_session_migrated' ) ) {
		$legacy = array_intersect( $cart->get_applied_coupons(), (array) get_option( 'sa_aacscwc_legacy_codes', array() ) );
		$tracked = array_values( array_unique( array_merge( $tracked, $legacy, (array) $session->get( 'mutisite_promotions_auto_codes', array() ) ) ) );
		$session->set( 'sa_aacscwc_session_migrated', true );
		$session->__unset( 'mutisite_promotions_auto_codes' );
		$session->__unset( 'mutisite_promotions_session_v2' );
	}
	$coupons = array_reverse( sa_aacscwc_promotion_coupons() );
	$selected_codes = array_map( static fn( $c ) => $c->get_code(), $coupons );
	$manual = array_diff( $cart->get_applied_coupons(), $tracked, $selected_codes );
	$target = ''; $discounts = new WC_Discounts( $cart );
	foreach ( $coupons as $coupon ) {
		$conflict = false;
		foreach ( $manual as $code ) {
			if ( $coupon->get_individual_use() || ( new WC_Coupon( $code ) )->get_individual_use() ) { $conflict = true; break; }
		}
		if ( ! $conflict && ! $cart->is_empty() && true === $discounts->is_coupon_valid( $coupon ) ) { $target = $coupon->get_code(); break; }
	}
	$changed = false; $syncing[$site] = true;
	try {
		foreach ( $cart->get_applied_coupons() as $code ) {
			if ( ( in_array( $code, $tracked, true ) || in_array( $code, $selected_codes, true ) ) && $code !== $target ) { $cart->remove_coupon( $code ); $changed = true; }
		}
		if ( $target && ! $cart->has_discount( $target ) ) { $changed = $cart->apply_coupon( $target ) || $changed; }
		if ( $session ) { $session->set( 'sa_aacscwc_auto_codes', $target && $cart->has_discount( $target ) ? array( $target ) : array() ); }
		if ( $changed ) { $cart->calculate_totals(); }
	} finally { $syncing[$site] = false; }
}
add_action( 'woocommerce_after_calculate_totals', 'sa_aacscwc_sync_cart_promotion', 30 );
// Native WooCommerce otherwise rejects a non-exclusive manual coupon when an auto exclusive one is present.
add_filter( 'woocommerce_apply_with_individual_use_coupon', static function ( $allowed, $coupon, $existing ): bool {
	$tracked = WC()->session ? (array) WC()->session->get( 'sa_aacscwc_auto_codes', array() ) : array();
	return ! sa_aacscwc_old_engine_active() && ! in_array( $coupon->get_id(), sa_aacscwc_configured_coupon_ids(), true ) && in_array( $existing->get_code(), $tracked, true ) ? true : (bool) $allowed;
}, 10, 3 );
