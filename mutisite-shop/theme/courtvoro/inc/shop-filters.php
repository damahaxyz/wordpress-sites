<?php
/** Shop filters for product categories and WooCommerce product attributes. */

defined( 'ABSPATH' ) || exit;

function courtvoro_is_catalog(): bool {
	return function_exists( 'is_shop' ) && ( is_shop() || is_product_category() );
}

function courtvoro_local_shop_attributes(): array {
	global $wpdb;
	$cache_group = 'courtvoro_shop';
	$cache_key = 'attributes:v3:' . wp_cache_get_last_changed( 'posts' ) . ':' . wp_cache_get_last_changed( $cache_group );
	$index = wp_cache_get( $cache_key, $cache_group );
	if ( is_array( $index ) ) {
		return $index;
	}

	$index = array( 'size' => array(), 'audience' => array(), 'edition' => array(), 'season' => array(), 'player' => array() );
	// Product-specific attributes are stored as a delimited value inside serialized metadata.
	$rows = $wpdb->get_results( "SELECT p.ID, m.meta_value FROM {$wpdb->posts} p
		INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_product_attributes'
		WHERE p.post_type = 'product' AND p.post_status = 'publish'" );

	foreach ( $rows as $row ) {
		$attributes = maybe_unserialize( $row->meta_value );
		if ( ! is_array( $attributes ) ) {
			continue;
		}
		foreach ( array_keys( $index ) as $key ) {
			$attribute = $attributes[ $key ] ?? array();
			if ( empty( $attribute['value'] ) || ! empty( $attribute['is_taxonomy'] ) ) {
				continue;
			}
			foreach ( wc_get_text_attributes( $attribute['value'] ) as $value ) {
				$slug = sanitize_title( $value );
				if ( '' !== $slug ) {
					$index[ $key ][ $slug ]['label'] = $value;
					$index[ $key ][ $slug ]['products'][ (int) $row->ID ] = true;
				}
			}
		}
	}

	if ( ! $wpdb->last_error ) {
		wp_cache_set( $cache_key, $index, $cache_group, 10 * MINUTE_IN_SECONDS );
	}
	return $index;
}

function courtvoro_invalidate_shop_attributes( $meta_id, $post_id, string $meta_key ): void {
	if ( '_product_attributes' === $meta_key ) {
		wp_cache_set_last_changed( 'courtvoro_shop' );
	}
}
add_action( 'added_post_meta', 'courtvoro_invalidate_shop_attributes', 10, 3 );
add_action( 'updated_post_meta', 'courtvoro_invalidate_shop_attributes', 10, 3 );
add_action( 'deleted_post_meta', 'courtvoro_invalidate_shop_attributes', 10, 3 );

function courtvoro_shop_filter_groups(): array {
	static $groups_by_site = array();
	$category = is_product_category() ? get_queried_object() : null;
	$site_id = get_current_blog_id() . ':' . ( $category instanceof WP_Term ? $category->term_id : 'shop' );
	if ( isset( $groups_by_site[ $site_id ] ) ) {
		return $groups_by_site[ $site_id ];
	}

	$groups = array();
	$categories = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'orderby' => 'name' ) );
	if ( ! is_wp_error( $categories ) && $categories ) {
		$groups['category'] = array( 'label' => __( 'Categories', 'courtvoro' ), 'options' => array() );
		// Keep parents next to their child categories.
		$by_parent = array();
		foreach ( $categories as $term ) {
			$by_parent[ $term->parent ][] = $term;
		}
		$add_branch = static function ( int $parent, int $depth ) use ( &$add_branch, &$groups, $by_parent ): void {
			foreach ( $by_parent[ $parent ] ?? array() as $term ) {
				$groups['category']['options'][ $term->slug ] = array( 'label' => $term->name, 'depth' => $depth );
				$add_branch( $term->term_id, $depth + 1 );
			}
		};
		$add_branch( 0, 0 );
	}

	$labels = array( 'size' => __( 'Size', 'courtvoro' ), 'audience' => __( 'Audience', 'courtvoro' ), 'edition' => __( 'Edition', 'courtvoro' ), 'season' => __( 'Season', 'courtvoro' ) );
	$archive_type = $category instanceof WP_Term ? courtvoro_category_archive_type( $category ) : '';
	if ( 'team' === $archive_type ) {
		$labels['player'] = __( 'Player', 'courtvoro' );
	}
	$size_order = array_flip( array( 'xxs', 'xs', 's', 'm', 'l', 'xl', '2xl', '3xl', '4xl', '5xl', '6xl' ) );
	foreach ( array_intersect_key( courtvoro_local_shop_attributes(), $labels ) as $key => $options ) {
		$taxonomy = wc_attribute_taxonomy_name( $key );
		if ( taxonomy_exists( $taxonomy ) ) {
			$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => true ) );
			foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
				$options[ $term->slug ]['label'] = $term->name;
				$options[ $term->slug ]['term'] = $term->term_id;
			}
		}
		if ( 'player' === $key ) {
			$team_ids = courtvoro_archive_product_ids( $category );
			foreach ( $options as $slug => $option ) {
				$matching = array_intersect_key( $team_ids, courtvoro_attribute_product_ids( $key, array( $option ) ) );
				if ( ! $matching || preg_match( '/^(?:custom(?:-|$)|none$|n-a$)/', $slug ) ) {
					unset( $options[ $slug ] );
					continue;
				}
				$options[ $slug ] = array( 'label' => $option['label'], 'products' => $matching );
			}
		}
		if ( 'size' === $key ) {
			uksort( $options, static fn( $a, $b ) => ( $size_order[ $a ] ?? PHP_INT_MAX ) <=> ( $size_order[ $b ] ?? PHP_INT_MAX ) ?: strnatcasecmp( $a, $b ) );
		} else {
			uasort( $options, static fn( $a, $b ) => strnatcasecmp( $a['label'], $b['label'] ) );
			if ( 'season' === $key ) {
				$options = array_reverse( $options, true );
			}
		}
		if ( $options ) {
			$groups[ $key ] = array( 'label' => $labels[ $key ], 'options' => $options );
		}
	}
	if ( $category instanceof WP_Term ) {
		$custom = $groups['category']['options']['custom-jerseys'] ?? null;
		unset( $groups['category'] );
		if ( in_array( $archive_type, array( 'division', 'custom' ), true ) ) {
			$options = array();
			foreach ( courtvoro_archive_teams( $category ) as $team ) {
				$options[ $team['slug'] ] = array( 'label' => $team['name'], 'terms' => $team['ids'] );
			}
			if ( $options ) {
				$groups = array( 'category' => array( 'label' => __( 'Team', 'courtvoro' ), 'options' => $options, 'open' => 'division' === $archive_type ) ) + $groups;
			}
		} elseif ( 'team' === $archive_type ) {
			if ( $custom ) {
				$groups['category'] = array( 'label' => __( 'Collection', 'courtvoro' ), 'options' => array( 'custom-jerseys' => $custom ) );
			}
			$options = courtvoro_archive_product_types( $category );
			if ( count( $options ) > 1 ) {
				$groups = array( 'product-kind' => array( 'label' => __( 'Product type', 'courtvoro' ), 'options' => $options ) ) + $groups;
			}
		}
	}
	$groups_by_site[ $site_id ] = $groups;
	return $groups;
}

function courtvoro_selected_shop_filters( array $groups ): array {
	$requested = isset( $_GET['cv_filter'] ) && is_array( $_GET['cv_filter'] ) ? wp_unslash( $_GET['cv_filter'] ) : array();
	$selected = array();
	foreach ( array_intersect_key( $requested, $groups ) as $key => $values ) {
		$values = array_filter( (array) $values, 'is_string' );
		$matches = array_intersect_key( $groups[ $key ]['options'], array_fill_keys( $values, true ) );
		if ( $matches ) {
			$selected[ $key ] = $matches;
		}
	}
	return $selected;
}

function courtvoro_filter_shop_query( WP_Query $query ): void {
	if ( ! $query->is_main_query() || ! courtvoro_is_catalog() || empty( $_GET['cv_filter'] ) ) {
		return;
	}
	$selected = courtvoro_selected_shop_filters( courtvoro_shop_filter_groups() );
	if ( isset( $selected['category'] ) ) {
		$categories = array_merge( ...array_column( $selected['category'], 'terms' ) );
		$query->set( 'tax_query', array(
			'relation' => 'AND',
			(array) $query->get( 'tax_query' ),
			$categories
				? array( 'taxonomy' => 'product_cat', 'terms' => $categories )
				: array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => array_keys( $selected['category'] ) ),
		) );
		unset( $selected['category'] );
	}
	if ( ! $selected ) {
		return;
	}

	$product_ids = array_fill_keys( (array) $query->get( 'post__in', array() ), true ) ?: null;
	foreach ( $selected as $key => $options ) {
		$matches = courtvoro_attribute_product_ids( $key, $options );
		$product_ids = null === $product_ids ? $matches : array_intersect_key( $product_ids, $matches );
	}
	$query->set( 'post__in', array_values( array_diff( array_keys( $product_ids ), (array) $query->get( 'post__not_in' ) ) ) ?: array( 0 ) );
}
add_action( 'woocommerce_product_query', 'courtvoro_filter_shop_query' );

/** Combine the product-specific and global WooCommerce values for a facet. */
function courtvoro_attribute_product_ids( string $key, array $options ): array {
	$matches = array();
	foreach ( $options as $option ) {
		$matches += $option['products'] ?? array();
	}
	$term_ids = array_column( $options, 'term' );
	if ( $term_ids ) {
		$objects = get_objects_in_term( $term_ids, wc_attribute_taxonomy_name( $key ) );
		if ( ! is_wp_error( $objects ) ) {
			$matches += array_fill_keys( $objects, true );
		}
	}
	return $matches;
}

function courtvoro_collection_options(): array {
	return array(
		'city'   => array( 'group' => 'edition', 'slugs' => array( 'city-edition' ), 'label' => __( 'City Edition', 'courtvoro' ), 'description' => __( 'Designs inspired by each team’s city.', 'courtvoro' ) ),
		'retro'  => array( 'group' => 'edition', 'slugs' => array( 'hardwood-classics', 'retro' ), 'label' => __( 'Retro Jerseys', 'courtvoro' ), 'description' => __( 'Hardwood Classics and throwback looks.', 'courtvoro' ) ),
		'youth'  => array( 'group' => 'audience', 'slugs' => array( 'youth' ), 'label' => __( 'Youth Jerseys', 'courtvoro' ), 'description' => __( 'Jerseys sized for young fans.', 'courtvoro' ) ),
		'custom' => array( 'group' => 'category', 'slugs' => array( 'custom-jerseys' ), 'label' => __( 'Custom Jerseys', 'courtvoro' ), 'description' => __( 'Add your details to a supported style.', 'courtvoro' ) ),
	);
}

function courtvoro_collection_product_ids( string $group, array $options ): array {
	if ( 'category' !== $group ) {
		return courtvoro_attribute_product_ids( $group, $options );
	}
	$term = get_term_by( 'slug', 'custom-jerseys', 'product_cat' );
	if ( ! $term ) {
		return array();
	}
	$descendants = get_term_children( $term->term_id, 'product_cat' );
	$ids = get_objects_in_term( array_merge( array( $term->term_id ), is_wp_error( $descendants ) ? array() : $descendants ), 'product_cat' );
	return is_wp_error( $ids ) ? array() : array_fill_keys( $ids, true );
}

/** Published catalogue products. The homepage also requires stock even when the shop displays sold-out items. */
function courtvoro_browse_product_ids( array $tax_query = array(), bool $in_stock = false ): array {
	$visibility = wc_get_product_visibility_term_ids();
	$exclude = array( $visibility['exclude-from-catalog'] );
	if ( $in_stock || 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
		$exclude[] = $visibility['outofstock'];
	}
	$tax_query[] = array( 'taxonomy' => 'product_visibility', 'terms' => $exclude, 'operator' => 'NOT IN' );
	return get_posts( array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'orderby'        => array( 'date' => 'DESC', 'ID' => 'DESC' ),
		'tax_query'      => $tax_query,
	) );
}

/** Reuse the catalogue's actual filter values for shortcuts in every storefront surface. */
function courtvoro_collection_links( ?WP_Term $team = null ): array {
	if ( ! function_exists( 'wc_get_page_id' ) || wc_get_page_id( 'shop' ) <= 0 ) {
		return array();
	}
	$base = $team ? get_term_link( $team ) : wc_get_page_permalink( 'shop' );
	if ( is_wp_error( $base ) ) {
		return array();
	}
	$team_ids = $team ? courtvoro_archive_product_ids( $team, true ) : array();
	$groups = courtvoro_shop_filter_groups();
	$links = array();
	foreach ( courtvoro_collection_options() as $key => $collection ) {
		$group = $collection['group'];
		// Global navigation is rendered on category pages too, where the sidebar hides unrelated categories.
		if ( 'custom' === $key && ! $team ) {
			$term = get_term_by( 'slug', 'custom-jerseys', 'product_cat' );
			if ( $term && $term->count ) {
				$links[ $key ] = $collection + array( 'url' => courtvoro_custom_category_url() );
			}
			continue;
		}
		$options = $groups[ $group ]['options'] ?? array();
		$slugs = array_values( array_intersect( $collection['slugs'], array_keys( $options ) ) );
		$matches = array_intersect_key( $options, array_fill_keys( $slugs, true ) );
		$products = $team && $matches ? array_intersect_key( $team_ids, courtvoro_collection_product_ids( $group, $matches ) ) : array();
		if ( ! $matches || ( $team && ! $products ) ) {
			continue;
		}
		// Use the existing single-facet public landing pages for store-wide shortcuts.
		$links[ $key ] = $collection + array(
			'url' => add_query_arg( array( 'cv_filter' => array( $group => $team ? $slugs : array_slice( $slugs, 0, 1 ) ) ), $base ) . ( $team ? '#hv-catalog-products' : '' ),
		);
		if ( $team ) {
			$links[ $key ]['products'] = $products;
		}
	}
	return $links;
}

function courtvoro_catalog_url(): string {
	if ( is_product_category() ) {
		$url = get_term_link( get_queried_object() );
		if ( ! is_wp_error( $url ) ) {
			return $url;
		}
	}
	return wc_get_page_permalink( 'shop' );
}

function courtvoro_catalog_query_args(): array {
	$query_args = array();
	wp_parse_str( (string) wp_parse_url( courtvoro_catalog_url(), PHP_URL_QUERY ), $query_args );
	foreach ( array( 'orderby', 's', 'post_type', 'min_price', 'max_price', 'rating_filter' ) as $key ) {
		if ( isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ) {
			$query_args[ $key ] = sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
		}
	}
	return $query_args;
}

function courtvoro_catalog_filter_url( array $selected, bool $include_search = true ): string {
	$args = courtvoro_catalog_query_args();
	if ( ! $include_search ) {
		unset( $args['s'] );
		if ( 'relevance' === ( $args['orderby'] ?? '' ) ) {
			unset( $args['orderby'] );
		}
	}
	foreach ( $selected as $key => $options ) {
		if ( $options ) {
			$args['cv_filter'][ $key ] = array_keys( $options );
		}
	}
	return add_query_arg( $args, courtvoro_catalog_url() ) . '#hv-catalog-products';
}

function courtvoro_open_shop_catalog(): void {
	if ( ! courtvoro_is_catalog() ) {
		return;
	}
	$groups = courtvoro_shop_filter_groups();
	$selected = courtvoro_selected_shop_filters( $groups );
	if ( $selected ) {
		wc_set_loop_prop( 'is_filtered', true );
	}
	echo '<div class="hv-catalog">';
	if ( $groups ) {
		get_template_part( 'template-parts/shop-filters', null, array( 'groups' => $groups, 'selected' => $selected ) );
	}
	echo '<div id="hv-catalog-products" class="hv-catalog-results" tabindex="-1">';
	$search = trim( get_search_query( false ) );
	if ( $selected || '' !== $search ) {
		get_template_part( 'template-parts/active-filters', null, array( 'groups' => $groups, 'selected' => $selected, 'search' => $search ) );
	}
}
add_action( 'woocommerce_shop_loop_header', 'courtvoro_open_shop_catalog', 20 );

function courtvoro_close_shop_catalog(): void {
	if ( courtvoro_is_catalog() ) {
		echo '</div></div>';
		courtvoro_render_shop_collection_guide();
	}
}
add_action( 'woocommerce_after_main_content', 'courtvoro_close_shop_catalog', 5 );

function courtvoro_open_catalog_toolbar(): void {
	if ( courtvoro_is_catalog() ) {
		echo '<div class="hv-catalog-toolbar">';
	}
}
add_action( 'woocommerce_before_shop_loop', 'courtvoro_open_catalog_toolbar', 15 );

function courtvoro_close_catalog_toolbar(): void {
	if ( courtvoro_is_catalog() ) {
		echo '</div>';
	}
}
add_action( 'woocommerce_before_shop_loop', 'courtvoro_close_catalog_toolbar', 40 );

function courtvoro_category_description(): void {
	$term = get_queried_object();
	if ( $term instanceof WP_Term ) {
		$description = apply_filters( 'woocommerce_taxonomy_archive_description_raw', $term->description, $term );
		if ( '' !== trim( $description ) ) {
			echo '<div class="term-description">' . wc_format_content( wp_kses_post( $description ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Formatted with WooCommerce's standard content renderer.
		}
	}
}

function courtvoro_enable_paginated_category_description(): void {
	if ( courtvoro_is_catalog() ) {
		remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
		add_action( 'woocommerce_before_shop_loop', 'courtvoro_catalog_ordering', 30 );
		if ( is_shop() ) {
			remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
			remove_action( 'woocommerce_shop_loop_header', 'woocommerce_product_taxonomy_archive_header', 10 );
			add_action( 'woocommerce_shop_loop_header', 'courtvoro_shop_accessible_title', 10 );
		}
	}
	if ( function_exists( 'is_product_category' ) && is_product_category() ) {
		remove_action( 'woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10 );
		add_action( 'woocommerce_archive_description', 'courtvoro_category_description', 10 );
	}
}
add_action( 'wp', 'courtvoro_enable_paginated_category_description' );

function courtvoro_catalog_ordering(): void {
	woocommerce_catalog_ordering( array( 'useLabel' => true ) );
}

function courtvoro_shop_accessible_title(): void {
	if ( is_search() ) {
		echo '<h1 class="screen-reader-text">' . esc_html( courtvoro_shop_heading() ) . '</h1>';
		return;
	}

	$banner = courtvoro_current_shop_collection() ?: array(
		'heading' => __( 'NBA Basketball Jerseys', 'courtvoro' ),
		'intro'   => __( 'Browse basketball jerseys by team, edition, season and size.', 'courtvoro' ),
		'tone'    => 'rust',
		'art'     => 'collection-banners/all-jerseys.webp',
	);
	get_template_part( 'template-parts/shop-collection-banner', null, $banner );
}
