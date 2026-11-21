<?php
/** Cart presentation. Prices, sessions and checkout remain native WooCommerce. */
defined( 'ABSPATH' ) || exit;

function courtvoro_cart_count(): int {
	return function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
}

function courtvoro_cart_badge(): string {
	$count = courtvoro_cart_count();
	return '<span class="cv-cart-count" data-cv-cart-count data-count="' . esc_attr( $count ) . '" aria-hidden="true"' . ( $count ? '' : ' hidden' ) . '>' . esc_html( $count > 99 ? '99+' : (string) $count ) . '</span>';
}

function courtvoro_cart_label(): string {
	$count = courtvoro_cart_count();
	return $count ? __( 'Shopping cart', 'courtvoro' ) . ', ' . sprintf( _n( '%d item', '%d items', $count, 'courtvoro' ), $count ) : __( 'Shopping cart', 'courtvoro' );
}

function courtvoro_cart_fragments( array $fragments ): array {
	$fragments['.cv-cart-count'] = courtvoro_cart_badge();
	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'courtvoro_cart_fragments' );

function courtvoro_cart_assets(): void {
	if ( ! function_exists( 'WC' ) ) { return; }
	$version = wp_get_theme()->get( 'Version' );
	if ( 'local' === wp_get_environment_type() ) {
		$version .= '.' . max( filemtime( get_theme_file_path( 'assets/cart.js' ) ), filemtime( get_theme_file_path( 'assets/cart.css' ) ) );
	}
	$dependencies = array( 'jquery' );
	if ( ( is_cart() || is_checkout() ) && wp_script_is( 'wc-blocks-data-store', 'registered' ) ) {
		$dependencies[] = 'wc-blocks-data-store';
	}
	wp_enqueue_script( 'courtvoro-cart', get_theme_file_uri( 'assets/cart.js' ), $dependencies, $version, true );
	wp_localize_script( 'courtvoro-cart', 'courtvoroCart', array(
		'endpoint' => esc_url_raw( rest_url( 'wc/store/v1/cart' ) ),
		'label'    => __( 'Shopping cart', 'courtvoro' ),
		'one'      => __( '%d item', 'courtvoro' ),
		'many'     => __( '%d items', 'courtvoro' ),
	) );
	if ( is_cart() ) {
		wp_enqueue_style( 'courtvoro-cart', get_theme_file_uri( 'assets/cart.css' ), array( 'hoopvibe' ), $version );
	}
}
add_action( 'wp_enqueue_scripts', 'courtvoro_cart_assets', 40 );

/** Keep the native empty-cart block wrapper so transitions from filled to empty work. */
function courtvoro_empty_cart_block( string $content ): string {
	if ( is_admin() || ! function_exists( 'is_cart' ) || ! is_cart() ) { return $content; }
	ob_start();
	get_template_part( 'template-parts/cart-empty' );
	return '<div data-block-name="woocommerce/empty-cart-block" class="wp-block-woocommerce-empty-cart-block cv-empty-cart">' . ob_get_clean() . '</div>';
}
add_filter( 'render_block_woocommerce/empty-cart-block', 'courtvoro_empty_cart_block' );
