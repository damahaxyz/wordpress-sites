<?php
/** CourtVoro theme-specific SEO adapters (generic SEO, OG/Twitter, and core JSON-LD live in SEO Control). */

defined( 'ABSPATH' ) || exit;

function courtvoro_seo_site_name( string $name ): string {
	return 0 === strcasecmp( $name, 'CourtVoro' ) ? 'CourtVoro' : $name;
}
add_filter( 'seo_control_site_title_name', 'courtvoro_seo_site_name' );

function courtvoro_default_og_image(): string {
	return get_theme_file_uri( 'assets/courtside-jersey.webp' );
}
add_filter( 'seo_control_default_og_image', 'courtvoro_default_og_image' );

function courtvoro_product_description_facts( array $facts, WC_Product $product ): array {
	if ( function_exists( 'courtvoro_custom_product_ready' ) && courtvoro_custom_product_ready( $product ) ) {
		array_unshift( $facts, __( 'Personalization available.', 'courtvoro' ) );
	}
	return $facts;
}
add_filter( 'seo_control_product_description_facts', 'courtvoro_product_description_facts', 10, 2 );

function courtvoro_shop_featured_catalog(): array {
	return array(
		'audience' => array(
			'kids'   => array(
				'h1'          => __( "Kids' NBA Basketball Jerseys", 'courtvoro' ),
				'title'       => __( "Kids' NBA Basketball Jerseys", 'courtvoro' ),
				'description' => __( "Lightweight kids' basketball jerseys in NBA team colors, player styles, and easy-care fabrics built for young fans at CourtVoro.", 'courtvoro' ),
			),
			'men'    => array(
				'h1'          => __( "Men's NBA Basketball Jerseys", 'courtvoro' ),
				'title'       => __( "Men's NBA Basketball Jerseys", 'courtvoro' ),
				'description' => __( "Men's NBA basketball jerseys across Swingman, Fast Break, Hardwood Classics, and custom designs in sizes XS through 5XL at CourtVoro.", 'courtvoro' ),
			),
			'unisex' => array(
				'h1'          => __( 'Unisex NBA Basketball Jerseys', 'courtvoro' ),
				'title'       => __( 'Unisex NBA Basketball Jerseys', 'courtvoro' ),
				'description' => __( 'Versatile unisex NBA basketball jerseys spanning current player editions, throwback favorites, and custom name-and-number options at CourtVoro.', 'courtvoro' ),
			),
			'women'  => array(
				'h1'          => __( "Women's NBA Basketball Jerseys", 'courtvoro' ),
				'title'       => __( "Women's NBA Basketball Jerseys", 'courtvoro' ),
				'description' => __( "Tailored women's NBA basketball jerseys featuring team Icon, Association, Statement, and City Edition designs from all 30 franchises at CourtVoro.", 'courtvoro' ),
			),
			'youth'  => array(
				'h1'          => __( 'Youth NBA Basketball Jerseys', 'courtvoro' ),
				'title'       => __( 'Youth NBA Basketball Jerseys', 'courtvoro' ),
				'description' => __( 'Youth NBA basketball jerseys in sizes S through XL featuring star player designs, team editions, and breathable mesh cuts at CourtVoro.', 'courtvoro' ),
			),
		),
		'edition'  => array(
			'association-edition' => array(
				'h1'          => __( 'NBA Association Edition Jerseys', 'courtvoro' ),
				'title'       => __( 'NBA Association Edition Jerseys', 'courtvoro' ),
				'description' => __( 'Crisp white NBA Association Edition jerseys representing all 30 teams in Swingman, Fast Break, and customizable styles at CourtVoro.', 'courtvoro' ),
			),
			'city-edition'        => array(
				'h1'          => __( 'NBA City Edition Jerseys', 'courtvoro' ),
				'title'       => __( 'NBA City Edition Jerseys', 'courtvoro' ),
				'description' => __( 'Seasonal NBA City Edition basketball jerseys inspired by local franchise heritage, skyline motifs, and alternate palettes at CourtVoro.', 'courtvoro' ),
			),
			'classic-edition'     => array(
				'h1'          => __( 'NBA Classic Edition Jerseys', 'courtvoro' ),
				'title'       => __( 'NBA Classic Edition Jerseys', 'courtvoro' ),
				'description' => __( 'Heritage NBA Classic Edition uniforms reviving historic team scripts, vintage colorways, and anniversary throwback cuts at CourtVoro.', 'courtvoro' ),
			),
			'earned-edition'      => array(
				'h1'          => __( 'NBA Earned Edition Jerseys', 'courtvoro' ),
				'title'       => __( 'NBA Earned Edition Jerseys', 'courtvoro' ),
				'description' => __( 'Playoff-inspired NBA Earned Edition basketball jerseys highlighting postseason alternate colorways and distinctive team lettering at CourtVoro.', 'courtvoro' ),
			),
			'fashion'             => array(
				'h1'          => __( 'NBA Fashion Basketball Jerseys', 'courtvoro' ),
				'title'       => __( 'NBA Fashion Basketball Jerseys', 'courtvoro' ),
				'description' => __( 'Streetwear-driven NBA fashion jerseys including artist collaborations, bold graphic editions, and relaxed mesh cuts at CourtVoro.', 'courtvoro' ),
			),
			'hardwood-classics'   => array(
				'h1'          => __( 'NBA Hardwood Classics Jerseys', 'courtvoro' ),
				'title'       => __( 'NBA Hardwood Classics Jerseys', 'courtvoro' ),
				'description' => __( 'Retro NBA Hardwood Classics jerseys celebrating legendary players, championship eras, and archival 1980s–2000s team uniforms at CourtVoro.', 'courtvoro' ),
			),
			'icon-edition'        => array(
				'h1'          => __( 'NBA Icon Edition Jerseys', 'courtvoro' ),
				'title'       => __( 'NBA Icon Edition Jerseys', 'courtvoro' ),
				'description' => __( "Primary team-color NBA Icon Edition jerseys across all 30 franchises in men's, women's, youth, and custom name-and-number options at CourtVoro.", 'courtvoro' ),
			),
			'jordan-edition'      => array(
				'h1'          => __( 'Jordan Brand NBA Basketball Jerseys', 'courtvoro' ),
				'title'       => __( 'Jordan Brand NBA Basketball Jerseys', 'courtvoro' ),
				'description' => __( 'Jumpman-accented NBA basketball jerseys spanning Statement Edition uniforms and Charlotte Hornets team collections at CourtVoro.', 'courtvoro' ),
			),
			'mashup'              => array(
				'h1'          => __( 'NBA Mashup Basketball Jerseys', 'courtvoro' ),
				'title'       => __( 'NBA Mashup Basketball Jerseys', 'courtvoro' ),
				'description' => __( 'Multi-era NBA Mashup basketball jerseys blending archival team stripes, classic crests, and throwback typography into collector designs at CourtVoro.', 'courtvoro' ),
			),
			'nba-x-kidsuper-hometown' => array(
				'h1'          => __( 'NBA x KidSuper Hometown Jerseys', 'courtvoro' ),
				'title'       => __( 'NBA x KidSuper Hometown Jerseys', 'courtvoro' ),
				'description' => __( 'Browse NBA x KidSuper Hometown jerseys at CourtVoro. Explore illustrated team designs and compare available cuts and sizes.', 'courtvoro' ),
			),
			'retro'               => array(
				'h1'          => __( 'Retro NBA Basketball Jerseys', 'courtvoro' ),
				'title'       => __( 'Retro NBA Basketball Jerseys', 'courtvoro' ),
				'description' => __( 'Vintage-inspired retro NBA jerseys and throwback mesh tops honoring iconic basketball eras and classic franchise wordmarks at CourtVoro.', 'courtvoro' ),
			),
			'select-series'       => array(
				'h1'          => __( 'NBA Select Series Jerseys', 'courtvoro' ),
				'title'       => __( 'NBA Select Series Jerseys', 'courtvoro' ),
				'description' => __( 'Shop NBA Select Series jerseys at CourtVoro. Compare player designs, alternate colorways and available sizes.', 'courtvoro' ),
			),
			'select-series-rookie-of-the-year' => array(
				'h1'          => __( 'NBA Select Series Rookie of the Year Jerseys', 'courtvoro' ),
				'title'       => __( 'NBA Select Series Rookie of the Year Jerseys', 'courtvoro' ),
				'description' => __( 'Explore NBA Select Series Rookie of the Year jerseys at CourtVoro. Browse by player and compare jersey graphics, cuts and sizes.', 'courtvoro' ),
			),
			'statement-edition'   => array(
				'h1'          => __( 'NBA Statement Edition Jerseys', 'courtvoro' ),
				'title'       => __( 'NBA Statement Edition Jerseys', 'courtvoro' ),
				'description' => __( 'Bold alternate NBA Statement Edition jerseys featuring Jumpman branding, dark or contrasting team palettes, and player or custom styles at CourtVoro.', 'courtvoro' ),
			),
		),
	);
}

function courtvoro_shop_seo_copy( string $featured = '', array $query = array() ): array {
	if ( empty( $query ) ) {
		$shop_id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;
		$title   = $shop_id > 0 ? sanitize_text_field( (string) get_post_meta( $shop_id, 'courtvoro_seo_title', true ) ) : '';
		$desc    = $shop_id > 0 ? sanitize_text_field( (string) get_post_meta( $shop_id, 'courtvoro_seo_description', true ) ) : '';
		return array(
			'h1'          => __( 'NBA Basketball Jerseys Shop', 'courtvoro' ),
			'title'       => '' !== $title ? $title : __( 'NBA Basketball Jerseys Shop', 'courtvoro' ),
			'description' => '' !== $desc ? $desc : __( 'Explore NBA basketball jerseys by team, player, edition, or size at CourtVoro, including Swingman, Hardwood Classics, and custom designs.', 'courtvoro' ),
		);
	}

	if ( '' === $featured || ! isset( $query['cv_filter'] ) || ! is_array( $query['cv_filter'] ) || 1 !== count( $query ) ) {
		return array();
	}
	$filters = array_filter( $query['cv_filter'], 'is_array' );
	if ( 1 !== count( $filters ) ) {
		return array();
	}
	$group  = (string) array_key_first( $filters );
	$values = array_values( array_unique( array_filter( $filters[ $group ], 'is_string' ) ) );
	if ( 1 !== count( $values ) ) {
		return array();
	}
	$slug    = sanitize_title( $values[0] );
	$catalog = courtvoro_shop_featured_catalog();
	return $catalog[ $group ][ $slug ] ?? array();
}

function courtvoro_shop_heading(): string {
	if ( ! function_exists( 'is_shop' ) || ! is_shop() || is_search() ) {
		return function_exists( 'woocommerce_page_title' ) ? (string) woocommerce_page_title( false ) : '';
	}
	$query = array();
	if ( isset( $_GET['cv_filter'] ) && is_array( $_GET['cv_filter'] ) ) {
		$query['cv_filter'] = wp_unslash( $_GET['cv_filter'] );
	}
	$copy = courtvoro_shop_seo_copy( empty( $query ) ? '' : 'active', $query );
	if ( ! empty( $copy['h1'] ) ) {
		return $copy['h1'];
	}
	return function_exists( 'woocommerce_page_title' ) ? (string) woocommerce_page_title( false ) : __( 'Shop', 'courtvoro' );
}

function courtvoro_filter_shop_seo_title( string $title, string $featured, array $query ): string {
	if ( '' !== $title ) {
		return $title;
	}
	$copy = courtvoro_shop_seo_copy( $featured, $query );
	return $copy['title'] ?? '';
}
add_filter( 'seo_control_shop_seo_title', 'courtvoro_filter_shop_seo_title', 10, 3 );

function courtvoro_filter_shop_meta_description( string $description, string $featured, array $query ): string {
	if ( '' !== $description ) {
		return $description;
	}
	$copy = courtvoro_shop_seo_copy( $featured, $query );
	return $copy['description'] ?? '';
}
add_filter( 'seo_control_shop_meta_description', 'courtvoro_filter_shop_meta_description', 10, 3 );

function courtvoro_filter_shop_breadcrumb_item( $item, string $shop_url ) {
	$query = wp_unslash( $_GET );
	if ( array_key_exists( 'orderby', $query ) || empty( $query['cv_filter'] ) || ! is_array( $query['cv_filter'] ) ) {
		return $item;
	}
	$cv_only = array( 'cv_filter' => $query['cv_filter'] );
	$copy    = courtvoro_shop_seo_copy( 'active', $cv_only );
	if ( empty( $copy['h1'] ) || 'NBA Basketball Jerseys Shop' === $copy['h1'] ) {
		return $item;
	}
	$clean_feat = add_query_arg( $cv_only, $shop_url );
	if ( class_exists( '\SitemapControl\Featured_URLs' ) && class_exists( '\SitemapControl\Settings' ) ) {
		$norm = \SitemapControl\Featured_URLs::normalize( array( $clean_feat ), \SitemapControl\Settings::get() );
		if ( ! empty( $norm['urls'][0] ) ) {
			$clean_feat = $norm['urls'][0];
		}
	}
	return array(
		'name' => $copy['h1'],
		'item' => $clean_feat,
	);
}
add_filter( 'seo_control_shop_breadcrumb_item', 'courtvoro_filter_shop_breadcrumb_item', 10, 2 );

function courtvoro_faq_structured_data( array $graph ): array {
	if ( ! is_singular( 'page' ) || ! is_page_template( 'page-templates/faq.php' ) ) {
		return $graph;
	}
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status || '' !== $post->post_password ) {
		return $graph;
	}
	$entities = array();
	if ( preg_match_all( '~<details\b[^>]*class="[^"]*\bcv-faq-item\b[^"]*"[^>]*>\s*<summary>\s*<h3[^>]*>(.*?)</h3>\s*</summary>\s*<div\b[^>]*class="[^"]*\bcv-faq-answer\b[^"]*"[^>]*>(.*?)</div>\s*</details>~is', $post->post_content, $matches, PREG_SET_ORDER ) ) {
		foreach ( $matches as $match ) {
			$question = trim( wp_strip_all_tags( html_entity_decode( $match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
			$answer   = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( do_shortcode( $match[2] ) ) ) );
			if ( '' !== $question && '' !== $answer ) {
				$entities[] = array(
					'@type'          => 'Question',
					'name'           => $question,
					'acceptedAnswer' => array(
						'@type' => 'Answer',
						'text'  => $answer,
					),
				);
			}
		}
	}
	if ( $entities ) {
		$graph[] = array(
			'@type'      => 'FAQPage',
			'@id'        => wp_get_canonical_url( $post ) . '#faq',
			'mainEntity' => $entities,
		);
	}
	return $graph;
}
add_filter( 'seo_control_structured_data_graph', 'courtvoro_faq_structured_data' );
