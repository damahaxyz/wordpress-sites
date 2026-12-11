<?php
/** Store navigation and team archive entry points. */

defined( 'ABSPATH' ) || exit;

function courtvoro_team_divisions(): array {
	return array( 'atlantic', 'central', 'northwest', 'pacific', 'southeast', 'southwest' );
}

function courtvoro_is_team_category( WP_Term $term ): bool {
	$parent = $term->parent ? get_term( $term->parent, 'product_cat' ) : null;
	return $parent instanceof WP_Term && in_array( $parent->slug, courtvoro_team_divisions(), true );
}

function courtvoro_category_navigation(): array {
	static $menus = array();
	$site_id = get_current_blog_id();
	if ( isset( $menus[ $site_id ] ) ) {
		return $menus[ $site_id ];
	}
	$menus[ $site_id ] = array();
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return array();
	}

	$location = get_nav_menu_locations()['primary'] ?? 0;
	$menu_items = $location ? wp_get_nav_menu_items( $location ) : array();
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'orderby' => 'name' ) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$roots = array();
	$children = array();
	$terms_by_id = array();
	$default_category = (int) get_option( 'default_product_cat' );
	foreach ( $terms as $term ) {
		$terms_by_id[ $term->term_id ] = $term;
		if ( $term->parent ) {
			$children[ $term->parent ][] = $term;
		} elseif ( $term->term_id !== $default_category ) {
			$roots[ $term->term_id ] = $term;
		}
	}

	// Keep ordinary menu links alongside the automatically populated team categories.
	if ( $menu_items ) {
		_wp_menu_item_classes_by_context( $menu_items );
		$menu_children = array();
		foreach ( $menu_items as $item ) {
			$menu_children[ (int) $item->menu_item_parent ][] = $item;
		}
		foreach ( $menu_items as $item ) {
			if ( isset( $menu_children[ $item->ID ] ) ) {
				$item->classes[] = 'menu-item-has-children';
			}
		}
		$collect_branch = static function ( WP_Post $item ) use ( &$collect_branch, $menu_children ): array {
			$branch = array( $item );
			foreach ( $menu_children[ $item->ID ] ?? array() as $child ) {
				$branch = array_merge( $branch, $collect_branch( $child ) );
			}
			return $branch;
		};
		foreach ( $menu_children[0] ?? array() as $item ) {
			$term = 'product_cat' === $item->object ? ( $terms_by_id[ $item->object_id ] ?? null ) : null;
			$menus[ $site_id ][] = array(
				'term'       => $term,
				'children'   => $term ? ( $children[ $term->term_id ] ?? array() ) : array(),
				'menu_item'  => $item,
				'menu_items' => $collect_branch( $item ),
			);
		}
	} else {
		foreach ( $roots as $id => $root ) {
			$menus[ $site_id ][] = array( 'term' => $root, 'children' => $children[ $id ] ?? array() );
		}
	}
	$menus[ $site_id ] = courtvoro_group_shop_navigation( $menus[ $site_id ] );
	return $menus[ $site_id ];
}

/** Replace the catalogue entries with two disclosures and keep other configured menu branches. */
function courtvoro_group_shop_navigation( array $branches ): array {
	if ( ! function_exists( 'wc_get_page_id' ) || wc_get_page_id( 'shop' ) <= 0 ) {
		return $branches;
	}
	$shop_url = wc_get_page_permalink( 'shop' );
	$teams = courtvoro_home_teams();
	$collections = courtvoro_collection_links();
	$custom_url = isset( $collections['custom'] ) || courtvoro_custom_service_page() ? courtvoro_custom_service_url() : '';
	$menu = array();
	$remaining = array();
	foreach ( $branches as $branch ) {
		$slug = $branch['term']->slug ?? '';
		$url = $branch['menu_item']->url ?? '';
		$relative = untrailingslashit( $url );
		if ( in_array( $slug, courtvoro_team_divisions(), true ) || ( 'custom-jerseys' === $slug && $custom_url ) ) {
			continue;
		}
		if ( $relative === untrailingslashit( $shop_url ) || ( $custom_url && $relative === untrailingslashit( $custom_url ) ) ) {
			continue;
		}
		if ( '/' === $url || $relative === untrailingslashit( home_url( '/' ) ) ) {
			$menu[] = $branch;
		} else {
			$remaining[] = $branch;
		}
	}
	if ( $teams ) {
		$menu[] = array(
			'panel'   => 'teams',
			'label'   => __( 'Shop by Team', 'courtvoro' ),
			'url'     => home_url( count( $teams ) > 6 ? '/#all-teams' : '/#shop-by-team' ),
			'teams'   => $teams,
			'current' => is_product_category() && ( courtvoro_is_team_category( get_queried_object() ) || is_product_category( courtvoro_team_divisions() ) ),
		);
	}
	unset( $collections['custom'] );
	$menu[] = array(
		'panel'       => $collections ? 'collections' : '',
		'label'       => __( 'Shop Jerseys', 'courtvoro' ),
		'url'         => $shop_url,
		'collections' => $collections,
		'current'     => is_shop(),
	);
	if ( $custom_url ) {
		$menu[] = array(
			'panel'   => '',
			'label'   => __( 'Custom Jerseys', 'courtvoro' ),
			'url'     => $custom_url,
			'current' => is_page_template( 'page-templates/custom-jerseys.php' ) || is_product_category( 'custom-jerseys' ),
		);
	}
	return array_merge( $menu, $remaining );
}

function courtvoro_team_archive_image(): void {
	if ( ! function_exists( 'is_product_category' ) || ! is_product_category() ) {
		return;
	}
	$category = get_queried_object();
	if ( ! $category instanceof WP_Term || ! $category->parent ) {
		return;
	}
	$image = wp_get_attachment_image( (int) get_term_meta( $category->term_id, 'thumbnail_id', true ), 'medium', false, array( 'loading' => 'eager' ) );
	if ( $image ) {
		echo '<div class="hv-team-archive-image">' . $image . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated by WordPress.
	}
}
add_action( 'woocommerce_archive_description', 'courtvoro_team_archive_image', 5 );
