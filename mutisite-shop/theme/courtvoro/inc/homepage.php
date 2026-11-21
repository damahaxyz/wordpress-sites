<?php
/** Homepage content from the current store's catalog. */

defined( 'ABSPATH' ) || exit;

function courtvoro_about_url(): string {
	$page = get_page_by_path( 'aboutus' );
	return $page && 'publish' === $page->post_status ? get_permalink( $page ) : home_url( '/aboutus/' );
}

function courtvoro_home_teams(): array {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return array();
	}
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$divisions = array( 'atlantic', 'central', 'northwest', 'pacific', 'southeast', 'southwest' );
	$parents = array();
	$by_slug = array();
	foreach ( $terms as $term ) {
		$by_slug[ $term->slug ] = $term;
		if ( in_array( $term->slug, $divisions, true ) ) {
			$parents[] = $term->term_id;
		}
	}
	$teams = array();
	foreach ( $terms as $term ) {
		if ( ! in_array( $term->parent, $parents, true ) ) {
			continue;
		}
		$url = get_term_link( $term );
		if ( is_wp_error( $url ) ) {
			continue;
		}
		$name = $term->name;
		// This store has two Clippers categories. Include both without duplicating the team card.
		if ( 'la-clippers' === $term->slug && isset( $by_slug['los-angeles-clippers'] ) ) {
			$name = $by_slug['los-angeles-clippers']->name;
			$url = add_query_arg( 'cv_filter', array( 'category' => array( $term->slug, 'los-angeles-clippers' ) ), wc_get_page_permalink( 'shop' ) );
		}
		$teams[] = array(
			'name' => $name,
			'url' => $url,
			'image_id' => (int) get_term_meta( $term->term_id, 'thumbnail_id', true ),
		);
	}
	usort( $teams, static fn( $a, $b ) => strcasecmp( $a['name'], $b['name'] ) );
	return $teams;
}

function courtvoro_home_products( string $orderby ): void {
	static $new_ids = array();
	// Use WooCommerce's native visibility, pricing and sales ranking.
	$order = 'popularity' === $orderby ? 'popularity' : 'date';
	$capture = static function ( $results ) use ( &$new_ids ) {
		$new_ids = $results->ids;
		return $results;
	};
	$exclude = static function ( $query ) use ( &$new_ids ) {
		$query['post__not_in'] = array_unique( array_merge( $query['post__not_in'] ?? array(), $new_ids ) );
		return $query;
	};
	// Avoid repeating the same four jerseys on both homepage shelves.
	$hook = 'date' === $order ? 'woocommerce_shortcode_products_query_results' : 'woocommerce_shortcode_products_query';
	$callback = 'date' === $order ? $capture : $exclude;
	add_filter( $hook, $callback );
	try {
		$html = do_shortcode( '[products limit="4" columns="4" orderby="' . $order . '" order="DESC"]' );
	} finally {
		remove_filter( $hook, $callback );
	}
	// Small catalogs can still show their available products on both shelves.
	if ( 'popularity' === $order && ! trim( wp_strip_all_tags( $html ) ) ) {
		$html = do_shortcode( '[products limit="4" columns="4" orderby="popularity" order="DESC"]' );
	}
	if ( trim( wp_strip_all_tags( $html ) ) ) {
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Native WooCommerce output.
	} else {
		echo '<p class="hv-empty">' . esc_html__( 'New jerseys are on the way. Check back soon.', 'courtvoro' ) . '</p>';
	}
}
