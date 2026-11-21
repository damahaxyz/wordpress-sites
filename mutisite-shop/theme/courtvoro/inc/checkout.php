<?php
/** Checkout presentation only. Native blocks, validation and gateways remain in control. */
defined( 'ABSPATH' ) || exit;
function courtvoro_is_checkout_form(): bool {
	return function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url();
}
add_filter( 'body_class', static function ( array $classes ): array {
	if ( courtvoro_is_checkout_form() ) { $classes[] = 'cv-checkout-page'; }
	return $classes;
} );
add_action( 'wp_enqueue_scripts', static function (): void {
	if ( ! courtvoro_is_checkout_form() ) { return; }
	$version = wp_get_theme()->get( 'Version' );
	if ( 'local' === wp_get_environment_type() ) { $version .= '.' . filemtime( get_theme_file_path( 'assets/checkout.css' ) ); }
	wp_enqueue_style( 'courtvoro-checkout', get_theme_file_uri( 'assets/checkout.css' ), array( 'hoopvibe' ), $version );
}, 40 );
