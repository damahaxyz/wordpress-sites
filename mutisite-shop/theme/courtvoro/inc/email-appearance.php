<?php
/** Brand styling for the native WooCommerce HTML email frame. */

use Automattic\WooCommerce\Utilities\FeaturesUtil;

defined( 'ABSPATH' ) || exit;

function courtvoro_email_appearance( string $styles ): string {
	if ( ! class_exists( FeaturesUtil::class )
		|| ! FeaturesUtil::feature_is_enabled( 'email_improvements' )
		|| FeaturesUtil::feature_is_enabled( 'block_email_editor' ) ) {
		return $styles;
	}

	$path = get_theme_file_path( 'assets/email-appearance.css' );
	if ( ! is_readable( $path ) ) {
		return $styles;
	}

	$appearance = file_get_contents( $path );
	return false === $appearance ? $styles : $styles . "\n" . $appearance;
}
add_filter( 'woocommerce_email_styles', 'courtvoro_email_appearance', 30 );
