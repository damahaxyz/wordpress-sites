<?php
/** Homepage content from the current store's catalog. */

defined( 'ABSPATH' ) || exit;

function courtvoro_about_url(): string {
	$page = get_page_by_path( 'aboutus' );
	return $page && 'publish' === $page->post_status ? get_permalink( $page ) : home_url( '/aboutus/' );
}

function courtvoro_home_offers(): array {
	static $cards = array();
	return $cards[ get_current_blog_id() ] ??= function_exists( 'sa_aacscwc_offer_cards' ) ? sa_aacscwc_offer_cards() : array();
}

function courtvoro_home_campaigns(): array {
	if ( is_paged() ) {
		return array();
	}

	if ( function_exists( 'mutisite_campaigns_active' ) ) {
		return mutisite_campaigns_active();
	}

	$campaign = function_exists( 'mutisite_campaign_active' ) ? mutisite_campaign_active() : null;
	return $campaign ? array( $campaign ) : array();
}

function courtvoro_home_campaign_poster( array $campaign, bool $featured = false ): string {
	$desktop_id = (int) ( $campaign['image']['id'] ?? ( $campaign['desktop_id'] ?? 0 ) );
	$mobile_id = (int) ( $campaign['mobile_image']['id'] ?? ( $campaign['hero_mobile_id'] ?? 0 ) );

	$attributes = array(
		'loading' => 'lazy',
		'decoding' => 'async',
		'sizes' => $featured
			? '(max-width: 1279px) 96vw, (max-width: 1360px) 54vw, 735px'
			: '(max-width: 680px) 96vw, (max-width: 1320px) 52vw, 680px',
	);
	$image = wp_get_attachment_image( $desktop_id, 'large', false, $attributes );
	if ( ! $image ) {
		return wp_get_attachment_image( $mobile_id, 'large', false, $attributes );
	}

	if ( ! $mobile_id || $mobile_id === $desktop_id ) {
		return $image;
	}

	$mobile = wp_get_attachment_image_srcset( $mobile_id, 'medium_large' ) ?: wp_get_attachment_image_url( $mobile_id, 'medium_large' );
	return $mobile
		? '<picture><source media="(max-width: 700px)" sizes="96vw" srcset="' . esc_attr( $mobile ) . '">' . $image . '</picture>'
		: $image;
}

function courtvoro_home_teams(): array {
	static $directories = array();
	$site_id = get_current_blog_id();
	if ( isset( $directories[ $site_id ] ) ) {
		return $directories[ $site_id ];
	}
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return array();
	}
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$parents = array();
	$by_slug = array();
	foreach ( $terms as $term ) {
		$by_slug[ $term->slug ] = $term;
		if ( in_array( $term->slug, courtvoro_team_divisions(), true ) ) {
			$parents[ $term->term_id ] = $term;
		}
	}
	$teams = array();
	$clippers = $by_slug['los-angeles-clippers'] ?? null;
	$legacy_clippers = $by_slug['la-clippers'] ?? null;
	$merge_clippers = $clippers && $legacy_clippers && isset( $parents[ $clippers->parent ], $parents[ $legacy_clippers->parent ] );
	foreach ( $terms as $term ) {
		if ( ! isset( $parents[ $term->parent ] ) || ( $merge_clippers && $term === $clippers ) ) {
			continue;
		}
		$url = get_term_link( $term );
		if ( is_wp_error( $url ) ) {
			continue;
		}
		$name = $term->name;
		$slug = $term->slug;
		$ids = array( $term->term_id );
		$image_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		// This store has two Clippers categories. Include both without duplicating the team card.
		if ( $merge_clippers && $term === $legacy_clippers ) {
			$name = $clippers->name;
			$slug = $clippers->slug;
			$ids[] = $clippers->term_id;
			$image_id = $image_id ?: (int) get_term_meta( $clippers->term_id, 'thumbnail_id', true );
			if ( $term->count || $clippers->count ) {
				$url = add_query_arg( 'cv_filter', array( 'category' => array( $term->slug, $clippers->slug ) ), wc_get_page_permalink( 'shop' ) );
			}
		}
		$teams[] = array(
			'name'     => $name,
			'slug'     => $slug,
			'url'      => $url,
			'ids'      => $ids,
			'division' => $parents[ $term->parent ]->slug,
			'image_id' => $image_id,
		);
	}
	usort( $teams, static fn( $a, $b ) => strcasecmp( $a['name'], $b['name'] ) );
	return $directories[ $site_id ] = $teams;
}

function courtvoro_featured_teams( array $teams ): array {
	$by_slug = array_column( $teams, null, 'slug' );
	$featured = array();
	foreach ( array( 'los-angeles-lakers', 'golden-state-warriors', 'boston-celtics', 'chicago-bulls', 'new-york-knicks', 'dallas-mavericks' ) as $slug ) {
		if ( isset( $by_slug[ $slug ] ) ) {
			$featured[ $slug ] = $by_slug[ $slug ];
		}
	}
	return array_slice( array_values( $featured + $by_slug ), 0, 6 );
}

function courtvoro_home_card_detail(): void {
	global $product;
	$detail = courtvoro_custom_product_ready( $product ) ? __( 'Personalizable', 'courtvoro' ) : $product->get_attribute( 'edition' );
	if ( '' === $detail ) {
		$detail = $product->get_attribute( 'audience' );
	}
	if ( '' !== $detail ) {
		echo '<p class="hv-home-card-detail">' . esc_html( $detail ) . '</p>';
	}
}

function courtvoro_home_product_cards( string $shortcode ): string {
	add_action( 'woocommerce_shop_loop_item_title', 'courtvoro_home_card_detail', 5 );
	try {
		$html = do_shortcode( $shortcode );
	} finally {
		remove_action( 'woocommerce_shop_loop_item_title', 'courtvoro_home_card_detail', 5 );
	}
	return trim( wp_strip_all_tags( $html ) ) ? $html : '';
}

function courtvoro_home_new_arrivals(): array {
	$ids = array();
	$capture = static function ( $results ) use ( &$ids ) {
		$ids = $results->ids;
		return $results;
	};
	add_filter( 'woocommerce_shortcode_products_query_results', $capture );
	try {
		$html = courtvoro_home_product_cards( '[products limit="4" columns="4" orderby="date" order="DESC"]' );
	} finally {
		remove_filter( 'woocommerce_shortcode_products_query_results', $capture );
	}
	return array( 'ids' => $ids, 'html' => $html );
}

function courtvoro_home_featured_ids( array $new_ids, array $teams ): array {
	if ( ! $teams ) {
		return array();
	}

	$team_by_term = array();
	foreach ( $teams as $team ) {
		foreach ( $team['ids'] as $term_id ) {
			$team_by_term[ $term_id ] = $team['slug'];
		}
	}
	$ids = courtvoro_browse_product_ids( array(
		array( 'taxonomy' => 'product_cat', 'terms' => array_keys( $team_by_term ), 'include_children' => false ),
	), true );
	if ( ! $ids ) {
		return array();
	}
	$team_by_product = array();
	$terms = wp_get_object_terms( $ids, 'product_cat', array( 'fields' => 'all_with_object_id' ) );
	foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
		if ( isset( $team_by_term[ $term->term_id ] ) ) {
			$team_by_product[ $term->object_id ] = $team_by_term[ $term->term_id ];
		}
	}
	$manual = array_fill_keys( wc_get_featured_product_ids(), true );
	$new = array_fill_keys( $new_ids, true );
	usort( $ids, static function ( $left, $right ) use ( $manual, $new ): int {
		return isset( $new[ $left ] ) <=> isset( $new[ $right ] )
			?: isset( $manual[ $right ] ) <=> isset( $manual[ $left ] );
	} );
	$ranked = array_fill_keys( $ids, true );

	$groups = courtvoro_shop_filter_groups();
	$definitions = courtvoro_collection_options();
	$collections = array();
	foreach ( $definitions as $key => $collection ) {
		$group = $collection['group'];
		$options = array_intersect_key( $groups[ $group ]['options'] ?? array(), array_fill_keys( $collection['slugs'], true ) );
		if ( $options ) {
			$collections[ $key ] = array_intersect_key( $ranked, courtvoro_collection_product_ids( $group, $options ) );
		}
	}
	// Give collections with fewer eligible teams the first choice.
	$team_counts = array_map( static fn( $products ) => count( array_unique( array_intersect_key( $team_by_product, $products ) ) ), $collections );
	uksort( $collections, static fn( $left, $right ) => $team_counts[ $left ] <=> $team_counts[ $right ] );
	$used_teams = array();
	$pick = static function ( array $candidates, bool $custom = false ) use ( &$used_teams, $team_by_product ): int {
		foreach ( array_keys( $candidates ) as $id ) {
			$team = $team_by_product[ $id ] ?? '';
			if ( ! $team || isset( $used_teams[ $team ] ) ) {
				continue;
			}
			$product = wc_get_product( $id );
			if ( ! $product || ! $product->is_in_stock() || ! $product->is_purchasable() || ( $custom && ! courtvoro_custom_product_ready( $product ) ) ) {
				continue;
			}
			$used_teams[ $team ] = true;
			return $id;
		}
		return 0;
	};
	$chosen = array_fill_keys( array_keys( $definitions ), 0 );
	foreach ( $collections as $key => $candidates ) {
		$chosen[ $key ] = $pick( $candidates, 'custom' === $key );
	}
	$featured = array_values( array_filter( $chosen ) );
	while ( count( $featured ) < 4 && ( $id = $pick( $ranked ) ) ) {
		$featured[] = $id;
	}
	return $featured;
}
