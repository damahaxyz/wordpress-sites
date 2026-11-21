<?php
/** Unified storefront notification presentation; WooCommerce retains notice state. */
defined( 'ABSPATH' ) || exit;

function courtvoro_notice_assets(): void {
	$version = wp_get_theme()->get( 'Version' );
	if ( 'local' === wp_get_environment_type() ) {
		$version .= '.' . max( filemtime( get_theme_file_path( 'assets/toasts.js' ) ), filemtime( get_theme_file_path( 'assets/toasts.css' ) ) );
	}
	wp_enqueue_style( 'courtvoro-toasts', get_theme_file_uri( 'assets/toasts.css' ), array( 'hoopvibe' ), $version );
	$dependencies = class_exists( 'WooCommerce' ) ? array( 'jquery', 'woocommerce' ) : array( 'jquery' );
	wp_enqueue_script( 'courtvoro-toasts', get_theme_file_uri( 'assets/toasts.js' ), $dependencies, $version, true );
	wp_localize_script( 'courtvoro-toasts', 'courtvoroToastStrings', array(
		'success' => __( 'Success', 'courtvoro' ),
		'error'   => __( 'Please check', 'courtvoro' ),
		'warning' => __( 'Please note', 'courtvoro' ),
		'info'    => __( 'For your information', 'courtvoro' ),
		'dismiss' => __( 'Dismiss notification', 'courtvoro' ),
	) );
}
add_action( 'wp_enqueue_scripts', 'courtvoro_notice_assets', 40 );

function courtvoro_notice_region(): void {
	?>
	<section id="cv-toast-region" class="cv-toasts" aria-label="<?php esc_attr_e( 'Notifications', 'courtvoro' ); ?>" tabindex="-1"></section>
	<div id="cv-toast-polite" class="screen-reader-text" role="status" aria-live="polite" aria-atomic="false" aria-relevant="additions text"></div>
	<div id="cv-toast-assertive" class="screen-reader-text" role="alert" aria-live="assertive" aria-atomic="false" aria-relevant="additions text"></div>
	<?php
}
add_action( 'wp_footer', 'courtvoro_notice_region', 5 );
