<?php
defined( 'ABSPATH' ) || exit;
function sa_aacscwc_offers_changed(): void {
	if ( class_exists( '\MutisiteShop\PageCache\Page_Cache' ) ) { \MutisiteShop\PageCache\Page_Cache::instance()->schedule( 'Automatic coupon rules changed' ); }
	// Coalesce writes: coupon metadata may be written after save_post.
	$GLOBALS['sa_aacscwc_offers_reschedule'][get_current_blog_id()] = true;
}
foreach ( array( 'woocommerce_new_coupon', 'woocommerce_update_coupon', 'woocommerce_delete_coupon', 'woocommerce_trash_coupon', 'woocommerce_increase_coupon_usage_count', 'woocommerce_decrease_coupon_usage_count', 'woocommerce_shipping_zone_method_added', 'woocommerce_shipping_zone_method_deleted', 'woocommerce_shipping_zone_method_status_toggled', 'woocommerce_shipping_zone_saved', 'woocommerce_new_shipping_zone', 'woocommerce_update_shipping_zone', 'woocommerce_delete_shipping_zone', 'woocommerce_shipping_zones_save_changes', 'woocommerce_after_shipping_zone_object_save', 'woocommerce_update_options' ) as $hook ) { add_action( $hook, 'sa_aacscwc_offers_changed' ); }
add_action( 'save_post_shop_coupon', 'sa_aacscwc_offers_changed' );
add_action( 'before_delete_post', static function ( $id ): void { if ( 'shop_coupon' === get_post_type( $id ) && in_array( (int) $id, sa_aacscwc_configured_coupon_ids(), true ) ) { sa_aacscwc_remember_coupon_code( get_post_field( 'post_title', $id ) ); } } );
foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) { add_action( $hook, static function ( $meta_id, $id, $key ): void { if ( 'shop_coupon' === get_post_type( $id ) && ! str_starts_with( $key, '_edit_' ) ) { clean_post_cache( $id ); sa_aacscwc_offers_changed(); } }, 10, 3 ); }
add_action( 'woocommerce_update_non_option_setting', static function ( $setting ): void { if ( str_starts_with( $setting['id'] ?? '', 'zone_' ) ) { sa_aacscwc_offers_changed(); } } );
add_action( 'deleted_post', static function ( $id, $post ): void { if ( 'shop_coupon' === $post->post_type ) { sa_aacscwc_offers_changed(); } }, 10, 2 );
add_action( 'woocommerce_before_coupon_object_save', static function ( $coupon ): void {
	if ( in_array( $coupon->get_id(), sa_aacscwc_configured_coupon_ids(), true ) && isset( $coupon->get_changes()['code'] ) ) { sa_aacscwc_remember_coupon_code( get_post_field( 'post_title', $coupon->get_id() ) ); }
} );
function sa_aacscwc_offers_option_changed( $key ): void {
	if ( in_array( $key, array( 'sa_aacscwc_legacy_codes', 'sa_aacscwc_auto_apply_coupons' ), true ) || 'woocommerce_enable_coupons' === $key || str_starts_with( $key, 'woocommerce_free_shipping_' ) ) { sa_aacscwc_offers_changed(); }
}
add_action( 'updated_option', 'sa_aacscwc_offers_option_changed' );
add_action( 'added_option', 'sa_aacscwc_offers_option_changed' );
add_action( 'deleted_option', 'sa_aacscwc_offers_option_changed' );
function sa_aacscwc_offers_next_expiry(): int {
	$next = 0;
	$now  = time();
	foreach ( sa_aacscwc_configured_coupon_ids() as $id ) {
		$coupon = new WC_Coupon( $id );
		if ( ! $coupon->get_id() || 'publish' !== $coupon->get_status() ) { continue; }
		$expires = $coupon->get_date_expires();
		if ( $expires && $expires->getTimestamp() + 1 > $now && ( ! $next || $expires->getTimestamp() + 1 < $next ) ) {
			$next = $expires->getTimestamp() + 1;
		}
		if ( function_exists( 'sa_aacscwc_coupon_schedule_status' ) ) {
			$status = sa_aacscwc_coupon_schedule_status( $id, $now );
			if ( ! empty( $status['next_transition'] ) && $status['next_transition'] > $now && ( ! $next || $status['next_transition'] < $next ) ) {
				$next = (int) $status['next_transition'];
			}
		}
	}
	return $next;
}
function sa_aacscwc_reschedule_offer_expiry(): void {
	$pending = array_keys( $GLOBALS['sa_aacscwc_offers_reschedule'] ?? array() );
	$GLOBALS['sa_aacscwc_offers_reschedule'] = array();
	foreach ( $pending as $site ) {
		$switched = (int) $site !== get_current_blog_id();
		if ( $switched ) { switch_to_blog( $site ); }
		try {
			wp_clear_scheduled_hook( 'sa_aacscwc_offers_expired' );
			$next = sa_aacscwc_offers_next_expiry();
			if ( $next ) { wp_schedule_single_event( $next, 'sa_aacscwc_offers_expired' ); }
		} finally { if ( $switched ) { restore_current_blog(); } }
	}
}
add_action( 'shutdown', 'sa_aacscwc_reschedule_offer_expiry', 5 );
add_action( 'sa_aacscwc_offers_expired', 'sa_aacscwc_offers_changed' );
// Cached HTML cannot outlive a coupon even if WP-Cron has not run yet.
add_action( 'template_redirect', static function (): void {
	$next = sa_aacscwc_offers_next_expiry();
	if ( $next && ! headers_sent() ) { header( 'X-Accel-Expires: ' . max( 1, min( 600, $next - time() ) ) ); }
}, PHP_INT_MAX - 1 );
// Keep prior codes for sessions that predate automatic-coupon source tracking.
add_filter( 'pre_update_option_sa_aacscwc_auto_apply_coupons', static function ( $value, $old ) {
    foreach ( sa_aacscwc_normalize_ids( $old ) as $id ) { $c = new WC_Coupon( $id ); if ( $c->get_id() ) { sa_aacscwc_remember_coupon_code( $c->get_code() ); } }
    return $value;
}, 10, 2 );
