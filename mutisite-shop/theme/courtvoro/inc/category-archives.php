<?php
/** Buying guides and navigation for CourtVoro product category archives. */

defined( 'ABSPATH' ) || exit;

function courtvoro_category_archive_type( WP_Term $term ): string {
	if ( in_array( $term->slug, courtvoro_team_divisions(), true ) ) {
		return 'division';
	}
	if ( courtvoro_is_team_category( $term ) ) {
		return 'team';
	}
	return match ( $term->slug ) {
		'custom-jerseys' => 'custom',
		'nba-hub-related' => 'hub',
		default => '',
	};
}

function courtvoro_category_archive(): ?WP_Term {
	if ( ! function_exists( 'is_product_category' ) || ! is_product_category() ) {
		return null;
	}
	$term = get_queried_object();
	return $term instanceof WP_Term && courtvoro_category_archive_type( $term ) ? $term : null;
}

function courtvoro_archive_product_ids( WP_Term $term, bool $in_stock = false ): array {
	static $cache = array();
	$key = get_current_blog_id() . ':' . $term->term_id . ':' . (int) $in_stock;
	return $cache[ $key ] ??= array_fill_keys( courtvoro_browse_product_ids( array(
		array( 'taxonomy' => 'product_cat', 'terms' => $term->term_id ),
	), $in_stock ), true );
}

/** Map products from the current archive to the same team records as the main menu. */
function courtvoro_archive_teams( WP_Term $term ): array {
	static $cache = array();
	$key = get_current_blog_id() . ':' . $term->term_id;
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}
	$is_division = 'division' === courtvoro_category_archive_type( $term );
	$teams = courtvoro_home_teams();
	if ( $is_division ) {
		$teams = array_filter( $teams, static fn( $team ) => $team['division'] === $term->slug );
	}
	$products = array_keys( courtvoro_archive_product_ids( $term ) );
	$relations = $products ? wp_get_object_terms( $products, 'product_cat', array( 'fields' => 'ids' ) ) : array();
	$assigned = is_wp_error( $relations ) ? array() : array_fill_keys( $relations, true );
	return $cache[ $key ] = array_filter( $teams, static fn( $team ) => array_intersect_key( $assigned, array_fill_keys( $team['ids'], true ) ) );
}

/** Infer only explicit product names from the archive. Unclassified items remain in All products. */
function courtvoro_archive_product_types( WP_Term $team ): array {
	static $cache = array();
	$key = get_current_blog_id() . ':' . $team->term_id;
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}
	$types = array(
		'jerseys' => array( 'label' => __( 'Basketball jerseys', 'courtvoro' ) ),
		'shorts' => array( 'label' => __( 'Shorts', 'courtvoro' ) ),
		'fanwear' => array( 'label' => __( 'Fanwear', 'courtvoro' ) ),
	);
	$ids = array_keys( courtvoro_archive_product_ids( $team ) );
	_prime_post_caches( $ids, false, false );
	foreach ( $ids as $id ) {
		$title = get_post_field( 'post_title', $id, 'raw' );
		$type = match ( true ) {
			(bool) preg_match( '/\bshorts\b/i', $title ) => 'shorts',
			(bool) preg_match( '/\b(?:baseball|football|hockey|full[- ]button|hoodie|t[- ]shirt|warm[- ]up)\b/i', $title ) => 'fanwear',
			(bool) preg_match( '/\bjersey\b/i', $title ) => 'jerseys',
			default => '',
		};
		if ( $type ) {
			$types[ $type ]['products'][ $id ] = true;
		}
	}
	return $cache[ $key ] = array_filter( $types, static fn( $type ) => ! empty( $type['products'] ) );
}

/** Keep native WooCommerce order within each group, with jerseys first in the default team view. */
add_filter( 'posts_orderby', static function ( string $order, WP_Query $query ): string {
	$term = $query->is_main_query() && 'product_query' === $query->get( 'wc_query' ) ? courtvoro_category_archive() : null;
	if ( ! $term || $query->is_search() || 'team' !== courtvoro_category_archive_type( $term ) || 'menu_order' !== ( $_GET['orderby'] ?? get_option( 'woocommerce_default_catalog_orderby', 'menu_order' ) ) || ! $order ) {
		return $order;
	}
	$types = courtvoro_archive_product_types( $term );
	$jerseys = array_keys( $types['jerseys']['products'] ?? array() );
	if ( count( $types ) < 2 || ! $jerseys ) {
		return $order;
	}
	global $wpdb;
	return $wpdb->posts . '.ID IN (' . implode( ',', array_map( 'absint', $jerseys ) ) . ') DESC, ' . $order;
}, 30, 2 );

function courtvoro_archive_product_image( array $products ): int {
	if ( ! $products ) {
		return 0;
	}
	$first = get_posts( array(
		'post_type' => 'product',
		'numberposts' => 1,
		'fields' => 'ids',
		'post__in' => array_keys( $products ),
		'orderby' => 'post__in',
		'meta_query' => array( array( 'key' => '_thumbnail_id', 'value' => 0, 'compare' => '>', 'type' => 'UNSIGNED' ) ),
	) );
	return $first ? (int) get_post_thumbnail_id( $first[0] ) : 0;
}

function courtvoro_category_archive_copy( WP_Term $term ): array {
	$type = courtvoro_category_archive_type( $term );
	$name = $term->name;
	switch ( $type ) {
		case 'division':
			$names = array(
				'atlantic' => _x( 'Atlantic', 'NBA division', 'courtvoro' ),
				'central' => _x( 'Central', 'NBA division', 'courtvoro' ),
				'northwest' => _x( 'Northwest', 'NBA division', 'courtvoro' ),
				'pacific' => _x( 'Pacific', 'NBA division', 'courtvoro' ),
				'southeast' => _x( 'Southeast', 'NBA division', 'courtvoro' ),
				'southwest' => _x( 'Southwest', 'NBA division', 'courtvoro' ),
			);
			$name = $names[ $term->slug ];
			return array(
				'title' => sprintf( __( '%s Division Jerseys', 'courtvoro' ), $name ),
				'intro' => sprintf( __( 'Shop jerseys from the %s Division. Pick a team or compare editions, seasons and sizes across the division.', 'courtvoro' ), $name ),
				'cta' => sprintf( __( 'Browse all %s jerseys', 'courtvoro' ), $name ),
				'guide_title' => sprintf( __( 'How to shop the %s Division', 'courtvoro' ), $name ),
				'guide_intro' => __( 'Open a team’s collection if you already know who you’re shopping for. Use the Team filter to keep several teams in one list and compare their jerseys side by side.', 'courtvoro' ),
				'tips' => array(
					array( __( 'Find a design you like', 'courtvoro' ), __( 'Compare Icon for familiar team colors, Association for white-based uniforms, and City Edition for designs tied to a city or season. Use Season when you want a specific year.', 'courtvoro' ) ),
					array( __( 'Check who it’s for', 'courtvoro' ), __( 'Choose Audience before comparing sizes. A youth L and an adult L are measured differently. Check the size chart for the product and compare it with a jersey that already fits.', 'courtvoro' ) ),
					array( __( 'Compare details before ordering', 'courtvoro' ), __( 'Open the product page to check the front and back photos, the printed name and number, and which sizes are available for that design.', 'courtvoro' ) ),
				),
				'faqs' => array(
					array( __( 'Can I see two teams at once?', 'courtvoro' ), __( 'Yes. Select both teams under Team. You can then narrow the combined list by size, edition or season.', 'courtvoro' ) ),
					array( __( 'Why is a team missing after I apply a filter?', 'courtvoro' ), __( 'That team may have no products matching all selected filters. Remove a size, season or edition to broaden the list.', 'courtvoro' ) ),
					array( __( 'What should I check when buying a gift?', 'courtvoro' ), __( 'Confirm the recipient’s team, player or era, then check the chart for the cut and audience shown on the product. For a personalized gift, check the spelling and number before adding it to your cart.', 'courtvoro' ) ),
				),
			);
		case 'team':
			return array(
				'title' => sprintf( __( '%s Jerseys', 'courtvoro' ), $name ),
				'intro' => sprintf( __( 'Find your %s jersey by player, edition and fit. Check the season, color and size on the product before ordering.', 'courtvoro' ), $name ),
				'cta' => __( 'Browse team jerseys', 'courtvoro' ),
				'guide_title' => sprintf( __( 'How to choose a %s jersey', 'courtvoro' ), $name ),
				'guide_intro' => sprintf( __( 'Choose the colors or era you want to wear, then narrow the %s collection by player, audience and size. The available filters and collection links reflect what’s listed for this team.', 'courtvoro' ), $name ),
				'tips' => array(
					array( __( 'Pick an edition and season', 'courtvoro' ), __( 'Start with Icon for team colors, City Edition for a city-inspired look, or Retro for a throwback. Compare the season in the listing and the front and back photos before choosing.', 'courtvoro' ) ),
					array( __( 'Check the cut and measurements', 'courtvoro' ), __( 'Compare Swingman, Fast Break or other cuts by the details on the product page. Choose the right audience and check the size chart. Measure a jersey that fits if you’re between sizes or plan to wear a layer underneath.', 'courtvoro' ) ),
					array( __( 'Confirm the name and number', 'courtvoro' ), __( 'Players can have multiple jerseys with similar colors or different numbers across seasons. Check the back photo and product name. If the product has a Personalization field, review your entry before adding it to the cart.', 'courtvoro' ) ),
				),
				'faqs' => array(
					array( __( 'How do I find a specific player or era?', 'courtvoro' ), __( 'Use Player when available, then narrow by Season or Edition. For an older design, start with Retro if it’s listed and confirm the season on the product page.', 'courtvoro' ) ),
					array( __( 'Can I use my usual size?', 'courtvoro' ), __( 'Check the chart for that product’s cut and audience. Youth and adult measurements differ, and two cuts with the same letter size can fit differently.', 'courtvoro' ) ),
					array( __( 'Can I add my own name and number?', 'courtvoro' ), __( 'Open Custom Jerseys when it’s listed. Choose a product with a Personalization field and follow its instructions. The size and text are set on the product page.', 'courtvoro' ) ),
				),
			);
		case 'custom':
			return array(
				'title' => __( 'Custom NBA Jerseys', 'courtvoro' ),
				'intro' => __( 'Choose a team, design and size. Open an eligible jersey to enter your name and number, then review the details before you order.', 'courtvoro' ),
				'cta' => __( 'Browse custom jerseys', 'courtvoro' ),
				'guide_title' => __( 'How to order a custom jersey', 'courtvoro' ),
				'guide_intro' => __( 'Start with the jersey you want to wear. Designs that support customization show a Personalization field on the product page.', 'courtvoro' ),
				'tips' => array(
					array( __( 'Choose a team and fit', 'courtvoro' ), __( 'Use Team, Audience and Size, then open the product to check the design and its measurements.', 'courtvoro' ) ),
					array( __( 'Enter your personalization', 'courtvoro' ), __( 'Follow the instructions beside the Personalization field. Check the spelling, spacing and number before adding the jersey to your cart.', 'courtvoro' ) ),
					array( __( 'Review before checkout', 'courtvoro' ), __( 'Check the selected size and personalization in your cart. Read the store’s return policy before purchasing a personalized item.', 'courtvoro' ) ),
				),
				'faqs' => array(
					array( __( 'Where do I enter my name and number?', 'courtvoro' ), __( 'On the product page, select the size and follow the instructions beside Personalization before adding the jersey to your cart.', 'courtvoro' ) ),
					array( __( 'Can I buy the same jersey with two different names?', 'courtvoro' ), __( 'Add the first jersey with its personalization, then return to the product and add the second with its own details. Review both entries in the cart.', 'courtvoro' ) ),
					array( __( 'What if I spot a typo?', 'courtvoro' ), __( 'Before checkout, remove the item and add it again with the correct details. After placing an order, contact the store as soon as possible.', 'courtvoro' ) ),
				),
			);
		default:
			return array(
				'title' => __( 'NBA Jersey Collections', 'courtvoro' ),
				'intro' => __( 'Explore jersey collections and find the design and fit you want. Open a collection for its full selection and shopping details.', 'courtvoro' ),
				'cta' => __( 'Browse all products', 'courtvoro' ),
			);
	}
}

add_action( 'wp', static function (): void {
	if ( ! courtvoro_category_archive() ) {
		return;
	}
	remove_action( 'woocommerce_shop_loop_header', 'woocommerce_product_taxonomy_archive_header', 10 );
	add_action( 'woocommerce_shop_loop_header', 'courtvoro_render_category_archive', 10 );
	add_action( 'woocommerce_after_main_content', 'courtvoro_render_category_guide', 7 );
	if ( is_product_category( 'custom-jerseys' ) ) {
		add_action( 'woocommerce_after_shop_loop_item_title', 'courtvoro_custom_archive_product_action', 15 );
	}
} );

add_action( 'wp_enqueue_scripts', static function (): void {
	if ( courtvoro_category_archive() ) {
		wp_enqueue_style( 'courtvoro-category-archives', get_theme_file_uri( 'assets/category-archives.css' ), array( 'hoopvibe' ), wp_get_theme()->get( 'Version' ) );
	}
} );

function courtvoro_custom_archive_product_action(): void {
	global $product;
	if ( courtvoro_custom_product_ready( $product ) ) {
		echo '<span class="cv-archive-custom-action">' . esc_html__( 'Choose size & personalize', 'courtvoro' ) . ' <span aria-hidden="true">↗</span></span>';
	}
}

function courtvoro_render_category_archive(): void {
	$term = courtvoro_category_archive();
	$type = courtvoro_category_archive_type( $term );
	$args = courtvoro_current_team_landing( $term ) ?: courtvoro_category_archive_copy( $term );
	$args['cta'] ??= __( 'Browse these jerseys', 'courtvoro' );
	$args['type'] = $type;
	$args['cards'] = array();
	$args['players'] = array();
	$args['logo'] = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	$args['art'] = '';

	if ( 'division' === $type ) {
		$args['cards_title'] = __( 'Teams in this division', 'courtvoro' );
		foreach ( courtvoro_archive_teams( $term ) as $team ) {
			$url = get_term_link( $team['ids'][0], 'product_cat' );
			if ( count( $team['ids'] ) > 1 ) {
				// Keep the archive's team filter so both configured Clippers categories remain available.
				$url = courtvoro_catalog_filter_url( array( 'category' => array( $team['slug'] => true ) ) );
			}
			if ( ! is_wp_error( $url ) ) {
				$args['cards'][] = array( 'label' => $team['name'], 'url' => $url, 'image' => $team['image_id'] );
			}
		}
	} elseif ( 'team' === $type ) {
		$args['cards_title'] = __( 'Jersey styles', 'courtvoro' );
		$art = 'assets/team-banners/' . sanitize_file_name( $term->slug ) . '.webp';
		if ( is_file( get_theme_file_path( $art ) ) ) {
			$args['art'] = $art;
		}
		$groups = courtvoro_shop_filter_groups();
		$selected = courtvoro_selected_shop_filters( $groups );
		foreach ( courtvoro_collection_links( $term ) as $key => $collection ) {
			$slugs = array_keys( $selected[ $collection['group'] ] ?? array() );
			$args['cards'][] = array(
				'label' => $collection['label'],
				'blurb' => $collection['description'],
				'url' => explode( '#', $collection['url'], 2 )[0],
				'image' => courtvoro_archive_product_image( $collection['products'] ),
				'art' => 'home-visuals/' . array( 'city' => 'city-edition', 'retro' => 'retro-jerseys', 'youth' => 'youth-jerseys', 'custom' => 'custom-jerseys' )[ $key ] . '.webp',
				'active' => 1 === count( $selected ) && $slugs && ! array_diff( $slugs, $collection['slugs'] ),
			);
		}
		$players = $groups['player']['options'] ?? array();
		uasort( $players, static fn( $a, $b ) => count( $b['products'] ) <=> count( $a['products'] ) );
		foreach ( array_slice( $players, 0, 5, true ) as $slug => $player ) {
			$filters = $selected;
			$filters['player'] = array( $slug => $player );
			$url = courtvoro_catalog_filter_url( $filters );
			$args['players'][] = array(
				'label' => $player['label'],
				'url' => 1 === count( $filters ) ? explode( '#', $url, 2 )[0] : $url,
				'active' => array( $slug ) === array_keys( $selected['player'] ?? array() ),
			);
		}
	} elseif ( 'custom' === $type ) {
		$args['art'] = 'assets/home-visuals/custom-jerseys.webp';
		$args['steps'] = array( __( 'Choose a team and size', 'courtvoro' ), __( 'Enter your name and number', 'courtvoro' ), __( 'Review your details in the cart', 'courtvoro' ) );
	} else {
		$args['cards_title'] = __( 'Explore collections', 'courtvoro' );
		$children = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $term->term_id, 'hide_empty' => true ) );
		foreach ( is_wp_error( $children ) ? array() : $children as $child ) {
			$url = get_term_link( $child );
			if ( ! is_wp_error( $url ) ) {
				$args['cards'][] = array(
					'label' => $child->name,
					'blurb' => 'custom-jerseys' === $child->slug ? __( 'Find a style you can personalize with your name and number.', 'courtvoro' ) : '',
					'url' => $url,
					'image' => (int) get_term_meta( $child->term_id, 'thumbnail_id', true ),
					'art' => 'custom-jerseys' === $child->slug ? 'home-visuals/custom-jerseys.webp' : '',
				);
			}
		}
	}
	get_template_part( 'template-parts/category-archive', null, $args );
}

function courtvoro_render_category_guide(): void {
	$term = courtvoro_category_archive();
	$landing = courtvoro_current_team_landing( $term );
	$args = $landing ?: courtvoro_category_archive_copy( $term );
	$description = $landing ? '' : apply_filters( 'woocommerce_taxonomy_archive_description_raw', $term->description, $term );
	if ( empty( $args['guide_title'] ) && '' === trim( $description ) ) {
		return;
	}
	$args['guide_title'] ??= sprintf( __( 'About %s', 'courtvoro' ), $args['title'] );
	$args['description'] = '' !== trim( $description ) ? wc_format_content( wp_kses_post( $description ) ) : '';
	$args['about_title'] = sprintf( __( 'About this %s collection', 'courtvoro' ), $term->name );
	$args['links'] = array( '#hv-catalog-products' => __( 'Back to results', 'courtvoro' ) );
	$size_guide = courtvoro_size_guide_page();
	if ( $size_guide ) {
		$args['links'][ get_permalink( $size_guide ) ] = __( 'Size guide', 'courtvoro' );
	}
	$type = courtvoro_category_archive_type( $term );
	if ( $landing ) {
		$team_url = get_term_link( $term );
		if ( ! is_wp_error( $team_url ) ) {
			$args['links'][ $team_url ] = __( 'All team jerseys', 'courtvoro' );
		}
	}
	$parent = 'team' === $type ? get_term_link( $term->parent, 'product_cat' ) : '';
	if ( $parent && ! is_wp_error( $parent ) ) {
		$args['links'][ $parent ] = __( 'Shop the division', 'courtvoro' );
	}
	if ( 'custom' === $type && courtvoro_custom_service_page() ) {
		$args['links'][ courtvoro_custom_service_url() ] = __( 'Personalization guide', 'courtvoro' );
	}
	get_template_part( 'template-parts/catalog-buying-guide', null, $args );
}

add_filter( 'document_title_parts', static function ( array $parts ): array {
	$term = courtvoro_category_archive();
	if ( $term && ! is_preview() ) {
		$copy = courtvoro_current_team_landing( $term ) ?: courtvoro_category_archive_copy( $term );
		$parts['title'] = $copy['title'];
	}
	return $parts;
}, 9 );

