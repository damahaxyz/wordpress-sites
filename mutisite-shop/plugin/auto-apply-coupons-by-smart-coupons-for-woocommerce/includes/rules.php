<?php
defined( 'ABSPATH' ) || exit;
function sa_aacscwc_old_engine_active(): bool {
	foreach ( array( 'mutisite-promotions/mutisite-promotions.php', 'courtvoro-promotions/courtvoro-promotions.php' ) as $key ) {
		if ( in_array( $key, (array) get_option( 'active_plugins', array() ), true ) || isset( get_site_option( 'active_sitewide_plugins', array() )[$key] ) ) { return true; }
	}
	return false;
}
function sa_aacscwc_normalize_ids( $value ): array {
	return array_values( array_unique( array_filter( array_map( static fn( $id ) => is_scalar( $id ) && ctype_digit( (string) $id ) ? absint( $id ) : 0, (array) $value ) ) ) );
}
function sa_aacscwc_configured_coupon_ids(): array {
	return sa_aacscwc_normalize_ids( get_option( 'sa_aacscwc_auto_apply_coupons', array() ) );
}
function sa_aacscwc_remember_coupon_code( string $code ): void {
	$codes = (array) get_option( 'sa_aacscwc_legacy_codes', array() );
	$code = wc_format_coupon_code( $code );
	if ( $code && ! in_array( $code, $codes, true ) ) { $codes[] = $code; update_option( 'sa_aacscwc_legacy_codes', $codes, false ); }
}
/** One-time per-site migration. Legacy metadata remains read-only for rollback. */
function sa_aacscwc_migrate_promotions(): void {
	if ( sa_aacscwc_old_engine_active() || get_option( 'sa_aacscwc_migration_version' ) ) { return; }
	$ids = sa_aacscwc_configured_coupon_ids();
	$marked = get_posts( array( 'post_type' => 'shop_coupon', 'post_status' => array( 'publish', 'draft', 'private', 'pending', 'future', 'trash' ), 'fields' => 'ids', 'numberposts' => -1, 'meta_key' => '_mutisite_promotion_enabled', 'meta_value' => 'yes' ) );
	$ids = array_values( array_unique( array_merge( $ids, array_map( 'intval', $marked ) ) ) );
	$managed = get_posts( array( 'post_type' => 'shop_coupon', 'post_status' => 'any', 'fields' => 'ids', 'numberposts' => -1, 'meta_key' => '_mutisite_promotion_managed', 'meta_value' => 'yes' ) );
	foreach ( array_merge( $ids, $managed ) as $id ) { $coupon = new WC_Coupon( $id ); if ( $coupon->get_id() ) { sa_aacscwc_remember_coupon_code( $coupon->get_code() ); } }
	foreach ( (array) get_option( 'mutisite_promotions_legacy_codes', array() ) as $code ) { sa_aacscwc_remember_coupon_code( $code ); }
	update_option( 'sa_aacscwc_auto_apply_coupons', $ids, false );
	wp_clear_scheduled_hook( 'mutisite_offers_expired' );
	update_option( 'sa_aacscwc_migration_version', '1', false );
	sa_aacscwc_offers_changed();
}
add_action( 'init', 'sa_aacscwc_migrate_promotions', 20 );
/**
 * Only explicitly selected public percentage coupons that are currently active
 * (including recurring annual schedule windows) may be automatically applied/displayed.
 * When multiple priority tiers are active simultaneously, only the highest active
 * priority group is returned so seasonal promotions cleanly override evergreen tiers.
 */
function sa_aacscwc_promotion_coupons(): array {
	if ( 'yes' !== get_option( 'woocommerce_enable_coupons', 'yes' ) ) { return array(); }
	$by_priority = array();
	foreach ( sa_aacscwc_configured_coupon_ids() as $id ) {
		$coupon = new WC_Coupon( $id ); $expiry = $coupon->get_date_expires();
		if ( ! $coupon->get_id() || 'publish' !== $coupon->get_status() || 'percent' !== $coupon->get_discount_type() || $coupon->get_amount() <= 0 || $coupon->get_amount() > 100 || ( $expiry && $expiry->getTimestamp() < time() ) || ( $coupon->get_usage_limit() && $coupon->get_usage_count() >= $coupon->get_usage_limit() ) ) { continue; }
		if ( function_exists( 'sa_aacscwc_coupon_is_scheduled_active' ) && ! sa_aacscwc_coupon_is_scheduled_active( $coupon ) ) { continue; }
		$prio = function_exists( 'sa_aacscwc_coupon_priority' ) ? sa_aacscwc_coupon_priority( $coupon ) : 0;
		$by_priority[$prio][] = $coupon;
	}
	if ( ! $by_priority ) { return array(); }
	krsort( $by_priority, SORT_NUMERIC );
	$coupons = reset( $by_priority );
	usort( $coupons, static fn( $a, $b ) => ( (float) $a->get_minimum_amount() <=> (float) $b->get_minimum_amount() ) ?: ( $a->get_id() <=> $b->get_id() ) );
	return $coupons;
}

function sa_aacscwc_active_priority(): int {
	$active = sa_aacscwc_promotion_coupons();
	if ( ! $active || ! function_exists( 'sa_aacscwc_coupon_priority' ) ) { return 0; }
	return sa_aacscwc_coupon_priority( $active[0] );
}

function sa_aacscwc_is_seasonal_promotion_active(): bool {
	return sa_aacscwc_active_priority() > 0;
}
