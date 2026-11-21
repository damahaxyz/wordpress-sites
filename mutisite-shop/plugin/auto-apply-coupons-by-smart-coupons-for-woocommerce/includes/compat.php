<?php
defined( 'ABSPATH' ) || exit;
// Existing theme and policy-page integrations. No dependency on the retired plugin.
if ( ! function_exists( 'mutisite_offer_cards' ) ) { function mutisite_offer_cards(): array { return sa_aacscwc_offer_cards(); } }
if ( ! function_exists( 'mutisite_offer_note' ) ) { function mutisite_offer_note(): string { return sa_aacscwc_offer_note(); } }
if ( ! function_exists( 'mutisite_free_shipping_copy' ) ) { function mutisite_free_shipping_copy(): array { return sa_aacscwc_free_shipping_copy(); } }
foreach ( array( 'offers', 'shipping_offer' ) as $suffix ) {
	if ( ! shortcode_exists( 'mutisite_' . $suffix ) ) { add_shortcode( 'mutisite_' . $suffix, $GLOBALS['shortcode_tags']['sa_aacscwc_' . $suffix] ); }
}
