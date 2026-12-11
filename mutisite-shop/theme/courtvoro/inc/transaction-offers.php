<?php
/** Display the store's configured offers alongside native cart and checkout totals. */
defined( 'ABSPATH' ) || exit;

function courtvoro_is_transaction_summary_page(): bool {
	return ( function_exists( 'is_cart' ) && is_cart() ) || courtvoro_is_checkout_form();
}

function courtvoro_transaction_discount_label( WC_Coupon $coupon ): string {
	$percentage = wc_format_localized_decimal( $coupon->get_amount() );
	$minimum = (float) $coupon->get_minimum_amount();
	$maximum = (float) $coupon->get_maximum_amount();
	if ( $maximum > 0 ) {
		return sprintf( __( '%1$s%% off %2$s–%3$s', 'courtvoro' ), $percentage, sa_aacscwc_offer_money( $minimum ), sa_aacscwc_offer_money( $maximum ) );
	}
	if ( $minimum > 0 ) {
		return sprintf( __( '%1$s%% off %2$s+', 'courtvoro' ), $percentage, sa_aacscwc_offer_money( $minimum ) );
	}
	return sprintf( __( '%s%% off', 'courtvoro' ), $percentage );
}

function courtvoro_transaction_offers(): string {
	if ( ! function_exists( 'sa_aacscwc_offer_cards' ) ) {
		return '';
	}
	$shipping = sa_aacscwc_free_shipping_copy();
	$shipping_line = $shipping['title'] ? $shipping['assurance'] : '';
	$discounts = array_map( 'courtvoro_transaction_discount_label', sa_aacscwc_promotion_coupons() );
	$lines = array_filter( array( $shipping_line, implode( ' · ', $discounts ) ) );
	if ( ! $lines ) {
		return '';
	}
	return '<div class="cv-transaction-offers"><p>' . implode( '</p><p>', array_map( 'esc_html', $lines ) ) . '</p></div>';
}

function courtvoro_transaction_offers_block( string $content ): string {
	if ( is_admin() || ! courtvoro_is_transaction_summary_page() ) {
		return $content;
	}
	$offers = courtvoro_transaction_offers();
	if ( '' === $offers ) {
		return $content;
	}

	// WooCommerce renders these children immediately before its generated total.
	return preg_replace_callback( '#</div>(\s*)$#', static fn( array $closing ): string => $offers . $closing[0], $content ) ?? $content;
}
add_filter( 'render_block_woocommerce/cart-order-summary-block', 'courtvoro_transaction_offers_block' );
add_filter( 'render_block_woocommerce/checkout-order-summary-block', 'courtvoro_transaction_offers_block' );

function courtvoro_transaction_offers_row(): void {
	$offers = courtvoro_transaction_offers();
	if ( '' !== $offers ) {
		// Offer copy is escaped in courtvoro_transaction_offers().
		echo '<tr class="cv-transaction-offers-row"><td colspan="2">' . $offers . '</td></tr>';
	}
}
add_action( 'woocommerce_cart_totals_before_order_total', 'courtvoro_transaction_offers_row' );
add_action( 'woocommerce_review_order_before_order_total', 'courtvoro_transaction_offers_row' );

add_action( 'wp_enqueue_scripts', static function (): void {
	if ( ! courtvoro_is_transaction_summary_page() ) {
		return;
	}
	$asset = 'assets/transaction-offers.css';
	$version = (string) filemtime( get_theme_file_path( $asset ) );
	wp_enqueue_style( 'courtvoro-transaction-offers', get_theme_file_uri( $asset ), array( 'hoopvibe' ), $version );
}, 45 );
