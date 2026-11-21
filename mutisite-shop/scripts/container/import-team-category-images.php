<?php
/** Import prepared WebP files and assign them to matching second-level product categories. */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

if ( ! in_array( home_url(), array( 'https://www.courtvoro.com', 'http://www.brandx.local' ), true ) || 1 !== get_current_blog_id() ) {
	WP_CLI::error( 'Select the courtvoro store or its local test site.' );
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$directory = '/opt/mutisite/packages/courtvoro-team-logos';
$files = glob( $directory . '/*.webp' );
if ( ! $files ) {
	WP_CLI::error( 'Place the prepared WebP files in the courtvoro-team-logos package directory.' );
}

$imports = array();
foreach ( $files as $file ) {
	$slug = basename( $file, '.webp' );
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	$info = wp_getimagesize( $file );
	if ( ! $term instanceof WP_Term || ! $term->parent ) {
		WP_CLI::error( 'Expected a child product category for ' . $slug );
	}
	if ( ! $info || 'image/webp' !== $info['mime'] || max( $info[0], $info[1] ) > 1000 ) {
		WP_CLI::error( 'Expected a WebP image within 1000 × 1000 px for ' . $slug );
	}
	$imports[] = array( $term, $file );
}

foreach ( $imports as list( $term, $file ) ) {
	$attachment_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	if ( $attachment_id && wp_attachment_is_image( $attachment_id ) ) {
		WP_CLI::log( $term->slug . ' already has an image.' );
		continue;
	}

	$existing = get_posts( array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'fields'         => 'ids',
		'posts_per_page' => 1,
		'meta_key'       => '_courtvoro_team_logo',
		'meta_value'     => $term->slug,
	) );
	$attachment_id = (int) ( $existing[0] ?? 0 );
	if ( ! $attachment_id ) {
		$temp = wp_tempnam( $file );
		if ( ! $temp || ! copy( $file, $temp ) ) {
			WP_CLI::error( 'Could not stage ' . $term->slug );
		}
		$title = $term->name . ' logo';
		$attachment_id = media_handle_sideload(
			array( 'name' => basename( $file ), 'tmp_name' => $temp ),
			0,
			$title,
			array( 'meta_input' => array( '_wp_attachment_image_alt' => $title, '_courtvoro_team_logo' => $term->slug ) )
		);
		if ( is_wp_error( $attachment_id ) ) {
			wp_delete_file( $temp );
			WP_CLI::error( $term->slug . ': ' . $attachment_id->get_error_message() );
		}
	}
	$result = update_term_meta( $term->term_id, 'thumbnail_id', $attachment_id );
	if ( is_wp_error( $result ) || (int) get_term_meta( $term->term_id, 'thumbnail_id', true ) !== $attachment_id ) {
		WP_CLI::error( 'Could not set the category image for ' . $term->slug );
	}
	WP_CLI::log( sprintf( '%s → attachment %d', $term->slug, $attachment_id ) );
}
WP_CLI::success( sprintf( 'Checked %d team category images.', count( $imports ) ) );
