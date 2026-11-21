<?php
defined( 'ABSPATH' ) || exit;
function sa_aacscwc_offer_money( $amount ): string {
	return html_entity_decode( wp_strip_all_tags( wc_price( $amount, array( 'decimals' => (float) $amount === (float) (int) $amount ? 0 : wc_get_price_decimals() ) ) ), ENT_QUOTES, get_bloginfo( 'charset' ) );
}
function sa_aacscwc_free_shipping_copy(): array {
	$rule = sa_aacscwc_free_shipping_rule();
	$title = __( 'Free shipping', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' );
	if ( 'threshold' === $rule['mode'] ) {
		return array( 'title' => $title, 'detail' => sprintf( __( 'Orders %s+', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ), sa_aacscwc_offer_money( $rule['minimum'] ) ), 'assurance' => sprintf( __( 'Free shipping from %s', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ), sa_aacscwc_offer_money( $rule['minimum'] ) ), 'note' => $rule['before_discount'] ? __( 'Shipping threshold is calculated before discounts.', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ) : __( 'Shipping threshold is calculated after discounts.', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ) );
	}
	if ( 'free' === $rule['mode'] ) { return array( 'title' => $title, 'detail' => __( 'No minimum order', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ), 'assurance' => $title, 'note' => '' ); }
	if ( 'regional' === $rule['mode'] ) { return array( 'title' => $title, 'detail' => __( 'Eligible destinations and orders', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ), 'assurance' => __( 'Free shipping on eligible orders', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ), 'note' => __( 'Shipping eligibility depends on your destination. See delivery details.', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ) ); }
	return array( 'title' => '', 'detail' => '', 'assurance' => __( 'Shipping & delivery', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ), 'note' => '' );
}
function sa_aacscwc_offer_cards(): array {
	$cards = array(); $shipping = sa_aacscwc_free_shipping_copy();
	if ( $shipping['title'] ) { $cards[] = array( 'kind' => 'shipping', 'title' => $shipping['title'], 'detail' => $shipping['detail'] ); }
	foreach ( sa_aacscwc_promotion_coupons() as $coupon ) {
		$min = $coupon->get_minimum_amount(); $max = $coupon->get_maximum_amount();
		$detail = (float) $max > 0 ? sprintf( __( 'Orders %1$s–%2$s', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ), sa_aacscwc_offer_money( $min ), sa_aacscwc_offer_money( $max ) ) : ( (float) $min > 0 ? sprintf( __( 'Orders %s+', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ), sa_aacscwc_offer_money( $min ) ) : __( 'No minimum order', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ) );
		$cards[] = array( 'kind' => 'discount', 'title' => sprintf( __( '%s%% OFF', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ), wc_format_localized_decimal( $coupon->get_amount() ) ), 'detail' => $detail );
	}
	return $cards;
}
function sa_aacscwc_offer_note(): string {
	$notes = array();
	if ( sa_aacscwc_promotion_coupons() ) { $notes[] = __( 'Discounts apply automatically to eligible items. Highest qualifying tier applies; discount tiers do not combine.', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ); }
	$shipping = sa_aacscwc_free_shipping_copy(); if ( $shipping['note'] ) { $notes[] = $shipping['note']; }
	return implode( ' ', $notes );
}
add_shortcode( 'sa_aacscwc_offers', static function (): string {
	$cards = sa_aacscwc_offer_cards(); if ( ! $cards ) { return ''; }
	$html = '<div class="cv-configured-offers"><ul>';
	foreach ( $cards as $card ) { $html .= '<li><strong>' . esc_html( $card['title'] ) . '</strong> — ' . esc_html( $card['detail'] ) . '</li>'; }
	return $html . '</ul><p>' . esc_html( sa_aacscwc_offer_note() ) . '</p></div>';
} );
add_shortcode( 'sa_aacscwc_shipping_offer', static function (): string {
	$copy = sa_aacscwc_free_shipping_copy();
	return esc_html( $copy['title'] ? $copy['title'] . ': ' . $copy['detail'] . '. ' . $copy['note'] : __( 'Shipping options and charges are shown at checkout.', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ) );
} );
