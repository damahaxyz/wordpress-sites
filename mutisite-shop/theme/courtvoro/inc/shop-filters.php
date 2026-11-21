<?php
/** Shop filters for product categories and WooCommerce product attributes. */

defined( 'ABSPATH' ) || exit;

function courtvoro_is_catalog(): bool {
	return function_exists( 'is_shop' ) && ( is_shop() || is_product_category() );
}

function courtvoro_local_shop_attributes(): array {
	global $wpdb;
	$cache_group = 'courtvoro_shop';
	$cache_key = 'attributes:v2:' . wp_cache_get_last_changed( 'posts' ) . ':' . wp_cache_get_last_changed( $cache_group );
	$index = wp_cache_get( $cache_key, $cache_group );
	if ( is_array( $index ) ) {
		return $index;
	}

	$index = array( 'size' => array(), 'audience' => array(), 'edition' => array(), 'season' => array() );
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
	$site_id = get_current_blog_id() . ( is_product_category() ? ':category' : ':shop' );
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
	$size_order = array_flip( array( 'xxs', 'xs', 's', 'm', 'l', 'xl', '2xl', '3xl', '4xl', '5xl', '6xl' ) );
	foreach ( courtvoro_local_shop_attributes() as $key => $options ) {
		$taxonomy = wc_attribute_taxonomy_name( $key );
		if ( taxonomy_exists( $taxonomy ) ) {
			$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => true ) );
			foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
				$options[ $term->slug ]['label'] = $term->name;
				$options[ $term->slug ]['term'] = $term->term_id;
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
	if ( is_product_category() ) {
		unset( $groups['category'] );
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
		$query->set( 'tax_query', array(
			'relation' => 'AND',
			(array) $query->get( 'tax_query' ),
			array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => array_keys( $selected['category'] ) ),
		) );
		unset( $selected['category'] );
	}
	if ( ! $selected ) {
		return;
	}

	$product_ids = array_fill_keys( (array) $query->get( 'post__in', array() ), true ) ?: null;
	foreach ( $selected as $key => $options ) {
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
		$product_ids = null === $product_ids ? $matches : array_intersect_key( $product_ids, $matches );
	}
	$query->set( 'post__in', array_values( array_diff( array_keys( $product_ids ), (array) $query->get( 'post__not_in' ) ) ) ?: array( 0 ) );
}
add_action( 'woocommerce_product_query', 'courtvoro_filter_shop_query' );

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
	echo '<h1 class="screen-reader-text">' . esc_html( woocommerce_page_title( false ) ) . '</h1>';
}
