<?php
/**
 * Plugin Name: Store Policy Visibility
 * Description: Keeps a store's published checkout policies accessible when only WooCommerce store pages are in Coming soon mode.
 * Version: 1.0.0
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'woocommerce_coming_soon_exclude', static function ( bool $exclude ): bool {
	if ( $exclude || 'yes' !== get_option( 'woocommerce_store_pages_only' ) || ! is_page() ) {
		return $exclude;
	}

	$page_id = get_queried_object_id();
	$policy_ids = array(
		(int) get_option( 'wp_page_for_privacy_policy' ),
		(int) get_option( 'woocommerce_terms_page_id' ),
	);

	return in_array( $page_id, $policy_ids, true ) && 'publish' === get_post_status( $page_id );
} );
