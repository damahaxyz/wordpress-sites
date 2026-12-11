<?php
/** Footer content and navigation from the current store. */

defined( 'ABSPATH' ) || exit;

/** Only link to published, publicly readable pages. */
function courtvoro_footer_page_link( string $path ): ?array {
	$page = get_page_by_path( $path );
	if ( ! $page || 'publish' !== $page->post_status || $page->post_password ) {
		return null;
	}
	return array( 'label' => get_the_title( $page ), 'url' => get_permalink( $page ) );
}

function courtvoro_footer_links( string $group ): array {
	$links = array();
	if ( 'teams' === $group ) {
		$teams = array();
		foreach ( courtvoro_home_teams() as $team ) {
			// Keep one team link if the catalog contains both Clippers category spellings.
			if ( ! isset( $teams[ $team['name'] ] ) || str_contains( $team['url'], 'cv_filter' ) ) {
				$teams[ $team['name'] ] = array( 'label' => $team['name'], 'url' => $team['url'] );
			}
		}
		return array_values( $teams );
	}
	if ( in_array( $group, array( 'audience', 'edition' ), true ) ) {
		if ( ! function_exists( 'wc_get_page_permalink' ) || wc_get_page_id( 'shop' ) <= 0 ) {
			return array();
		}
		$groups = courtvoro_shop_filter_groups();
		foreach ( $groups[ $group ]['options'] ?? array() as $slug => $option ) {
			$links[] = array(
				'label' => $option['label'],
				'url' => add_query_arg( array( 'cv_filter' => array( $group => array( $slug ) ) ), wc_get_page_permalink( 'shop' ) ) . ( 'edition' === $group || 'youth' === $slug ? '' : '#hv-catalog-products' ),
			);
		}
		return $links;
	}
	if ( 'explore' === $group ) {
		$shop_id = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'shop' ) : 0;
		if ( $shop_id > 0 && 'publish' === get_post_status( $shop_id ) ) {
			$links[] = array( 'label' => __( 'Shop all jerseys', 'courtvoro' ), 'url' => get_permalink( $shop_id ) );
		}
		$term = taxonomy_exists( 'product_cat' ) ? get_term_by( 'slug', 'custom-jerseys', 'product_cat' ) : false;
		if ( $term ) {
			$url = get_term_link( $term );
			if ( ! is_wp_error( $url ) ) {
				$url = courtvoro_custom_entry_url( $url );
				$links[] = array( 'label' => $term->name, 'url' => $url );
			}
		}
	}
	if ( in_array( $group, array( 'help', 'explore' ), true ) ) {
		$paths = 'help' === $group
			? array( 'contact-us', 'faq', 'size-guide', 'shipping-delivery', 'returns-refunds', 'terms-of-service' )
			: array( 'aboutus' );
		foreach ( $paths as $path ) {
			$link = courtvoro_footer_page_link( $path );
			if ( $link ) {
				$links[] = $link;
			}
		}
		if ( 'explore' === $group ) {
			$account_id = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'myaccount' ) : 0;
			if ( $account_id > 0 && 'publish' === get_post_status( $account_id ) ) {
				$links[] = array( 'label' => __( 'My account', 'courtvoro' ), 'url' => get_permalink( $account_id ) );
			}
			$privacy = get_privacy_policy_url();
			$link = $privacy ? array( 'label' => __( 'Privacy Policy', 'courtvoro' ), 'url' => $privacy ) : courtvoro_footer_page_link( 'privacy-policy' );
			if ( $link ) {
				$links[] = $link;
			}
		}
	}
	return $links;
}

function courtvoro_footer_navigation( string $location, array $links ): void {
	if ( has_nav_menu( $location ) ) {
		wp_nav_menu( array( 'theme_location' => $location, 'container' => false, 'fallback_cb' => false, 'depth' => 1, 'menu_class' => 'cv-footer-links' ) );
		return;
	}
	echo '<ul class="cv-footer-links">';
	foreach ( $links as $link ) {
		echo '<li><a href="' . esc_url( $link['url'] ) . '">' . esc_html( html_entity_decode( $link['label'], ENT_QUOTES, get_bloginfo( 'charset' ) ) ) . '</a></li>';
	}
	echo '</ul>';
}

/** Store owners can edit the introduction without changing theme files. */
function courtvoro_footer_customize( WP_Customize_Manager $customizer ): void {
	$customizer->add_section( 'courtvoro_footer', array( 'title' => __( 'Footer', 'courtvoro' ), 'priority' => 160 ) );
	$customizer->add_setting( 'courtvoro_footer_intro', array( 'default' => '', 'sanitize_callback' => 'sanitize_textarea_field' ) );
	$customizer->add_control( 'courtvoro_footer_intro', array( 'section' => 'courtvoro_footer', 'label' => __( 'Store introduction', 'courtvoro' ), 'type' => 'textarea', 'description' => __( 'Leave empty to use the default basketball jersey introduction.', 'courtvoro' ) ) );
}
add_action( 'customize_register', 'courtvoro_footer_customize' );
