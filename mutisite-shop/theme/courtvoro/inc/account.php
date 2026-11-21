<?php
/** Account presentation. WooCommerce retains authentication, endpoint and order permissions. */
defined( 'ABSPATH' ) || exit;
add_filter( 'body_class', static function ( array $classes ): array {
	if ( function_exists( 'is_account_page' ) && is_account_page() ) { $classes[] = 'cv-account-page'; }
	if ( function_exists( 'is_account_page' ) && is_account_page() && is_wc_endpoint_url( 'lost-password' ) ) { $classes[] = 'cv-account-reset'; }
	return $classes;
} );
add_action( 'wp_enqueue_scripts', static function (): void {
	if ( ! function_exists( 'is_account_page' ) || ! is_account_page() ) { return; }
	$version = wp_get_theme()->get( 'Version' );
	if ( 'local' === wp_get_environment_type() ) { $version .= '.' . filemtime( get_theme_file_path( 'assets/account.css' ) ); }
	wp_enqueue_style( 'courtvoro-account', get_theme_file_uri( 'assets/account.css' ), array( 'hoopvibe' ), $version );
}, 40 );

function courtvoro_account_icon( string $name ): string {
	$paths = array(
		'orders' => '<path d="M6 7h12l1 13H5L6 7Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
		'address' => '<path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2"/>',
		'account' => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',
		'downloads' => '<path d="M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5"/>',
		'payment' => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3 10h18m-14 5h3"/>',
	);
	return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ( $paths[$name] ?? $paths['account'] ) . '</svg>';
}
add_action( 'woocommerce_before_account_navigation', static function (): void {
	$user = wp_get_current_user();
	$name = $user->first_name ?: $user->display_name;
	$initial = wp_html_excerpt( $name, 1, '' );
	echo '<aside class="cv-account-sidebar"><div class="cv-account-person"><span class="cv-account-avatar" aria-hidden="true">' . esc_html( $initial ) . '</span><div><span class="cv-account-person-label">' . esc_html__( 'YOUR ACCOUNT', 'courtvoro' ) . '</span><strong>' . esc_html( $name ) . '</strong></div></div>';
} );
add_action( 'woocommerce_after_account_navigation', static function (): void { echo '</aside>'; } );

add_action( 'woocommerce_account_dashboard', static function (): void {
	$cards = array(
		array( 'orders', 'orders', __( 'Your orders', 'courtvoro' ), __( 'View order details and status.', 'courtvoro' ) ),
		array( 'edit-address', 'address', __( 'Your addresses', 'courtvoro' ), __( 'Keep your delivery details up to date.', 'courtvoro' ) ),
		array( 'edit-account', 'account', __( 'Account details', 'courtvoro' ), __( 'Update your profile and password.', 'courtvoro' ) ),
	);
	echo '<nav class="cv-account-shortcuts" aria-label="' . esc_attr__( 'Account shortcuts', 'courtvoro' ) . '">';
	foreach ( $cards as [ $endpoint, $icon, $title, $copy ] ) {
		echo '<a href="' . esc_url( wc_get_account_endpoint_url( $endpoint ) ) . '"><span class="cv-account-shortcut-icon">' . courtvoro_account_icon( $icon ) . '</span><strong>' . esc_html( $title ) . '</strong><span>' . esc_html( $copy ) . '</span><span class="cv-account-shortcut-arrow" aria-hidden="true">↗</span></a>';
	}
	echo '</nav>';
} );

// Empty collections are durable page content, rather than dismissible notifications.
foreach ( array( 'orders', 'downloads', 'payment_methods' ) as $endpoint ) {
	add_action( 'woocommerce_before_account_' . $endpoint, static function ( $has_items ) use ( $endpoint ): void {
		$title = match ( $endpoint ) { 'orders' => __( 'Your next game day starts here', 'courtvoro' ), 'downloads' => __( 'Your downloads, all in one place', 'courtvoro' ), default => __( 'Ready for your next order', 'courtvoro' ) };
		if ( ! $has_items ) { echo '<section class="cv-account-empty">' . courtvoro_account_icon( 'payment_methods' === $endpoint ? 'payment' : $endpoint ) . '<h2>' . esc_html( $title ) . '</h2>'; }
	} );
	add_action( 'woocommerce_after_account_' . $endpoint, static function ( $has_items ): void { if ( ! $has_items ) { echo '</section>'; } } );
}
