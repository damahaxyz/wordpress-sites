<?php
/** Editorial content for WooCommerce's existing collection filters. */

defined( 'ABSPATH' ) || exit;

function courtvoro_shop_collections(): array {
	return array(
		'city-edition' => array(
			'art' => 'home-visuals/city-edition.webp',
			'tone' => 'violet',
			'intro' => __( 'City-inspired colors, lettering and details that tell a different story for each team.', 'courtvoro' ),
			'guide_title' => __( 'What makes a jersey City Edition?', 'courtvoro' ),
		),
		'hardwood-classics' => array(
			'art' => 'home-visuals/retro-jerseys.webp',
			'tone' => 'rust',
			'intro' => __( 'Throwback lettering, old-school team colors and jerseys from memorable basketball eras.', 'courtvoro' ),
			'guide_title' => __( 'Find the era you remember', 'courtvoro' ),
		),
		'retro' => array(
			'tone' => 'rust',
			'intro' => __( 'Vintage-inspired colors and graphics for fans who like an old-school basketball look.', 'courtvoro' ),
			'guide_title' => __( 'Choosing a retro jersey', 'courtvoro' ),
		),
		'youth' => array(
			'art' => 'home-visuals/youth-jerseys.webp',
			'tone' => 'blue',
			'intro' => __( 'Team colors and favorite player jerseys sized for young basketball fans.', 'courtvoro' ),
			'guide_title' => __( 'Find the right youth fit', 'courtvoro' ),
		),
		'association-edition' => array(
			'tone' => 'blue',
			'intro' => __( 'White-based uniforms with each team’s colors in the lettering, numbers and trim.', 'courtvoro' ),
			'guide_title' => __( 'Compare Association Edition details', 'courtvoro' ),
		),
		'classic-edition' => array(
			'tone' => 'rust',
			'intro' => __( 'Team uniforms that bring historic colors and lettering back into the rotation.', 'courtvoro' ),
			'guide_title' => __( 'Explore the uniform behind the design', 'courtvoro' ),
		),
		'earned-edition' => array(
			'tone' => 'green',
			'intro' => __( 'Playoff-inspired alternate designs with a different take on familiar team colors.', 'courtvoro' ),
			'guide_title' => __( 'Compare Earned Edition by team and season', 'courtvoro' ),
		),
		'fashion' => array(
			'tone' => 'violet',
			'intro' => __( 'Graphic basketball jerseys for pairing with your everyday wardrobe.', 'courtvoro' ),
			'guide_title' => __( 'Pick a jersey to wear off the court', 'courtvoro' ),
		),
		'icon-edition' => array(
			'tone' => 'blue',
			'intro' => __( 'Jerseys in the primary colors fans associate with each team.', 'courtvoro' ),
			'guide_title' => __( 'Start with your team’s main colors', 'courtvoro' ),
		),
		'jordan-edition' => array(
			'tone' => 'rust',
			'intro' => __( 'Basketball jerseys with Jumpman detailing and distinctive team colorways.', 'courtvoro' ),
			'guide_title' => __( 'Check the Jordan Edition details', 'courtvoro' ),
		),
		'mashup' => array(
			'tone' => 'green',
			'intro' => __( 'Jerseys that mix colors, lettering or motifs from different parts of a team’s history.', 'courtvoro' ),
			'guide_title' => __( 'See which details come together', 'courtvoro' ),
		),
		'nba-x-kidsuper-hometown' => array(
			'tone' => 'violet',
			'intro' => __( 'Illustrated jerseys from the KidSuper Hometown collection, with artwork inspired by local identity.', 'courtvoro' ),
			'guide_title' => __( 'Look closer at the Hometown artwork', 'courtvoro' ),
		),
		'select-series' => array(
			'tone' => 'green',
			'intro' => __( 'Player-focused jersey designs with alternate colors and graphic details.', 'courtvoro' ),
			'guide_title' => __( 'Find a Select Series player design', 'courtvoro' ),
		),
		'select-series-rookie-of-the-year' => array(
			'tone' => 'green',
			'intro' => __( 'Select Series jerseys celebrating players and their Rookie of the Year seasons.', 'courtvoro' ),
			'guide_title' => __( 'Shop by player and rookie season', 'courtvoro' ),
		),
		'statement-edition' => array(
			'tone' => 'violet',
			'intro' => __( 'Alternate team uniforms with bolder colors, lettering and contrast.', 'courtvoro' ),
			'guide_title' => __( 'Compare Statement Edition colorways', 'courtvoro' ),
		),
	);
}

function courtvoro_current_shop_collection(): array {
	if ( ! is_shop() || is_search() ) {
		return array();
	}

	$selected = courtvoro_selected_shop_filters( courtvoro_shop_filter_groups() );
	$editions = $selected['edition'] ?? array();
	$audience = $selected['audience'] ?? array();
	if ( 1 === count( $editions ) ) {
		$group = 'edition';
		$slug = array_key_first( $editions );
	} elseif ( ! $editions && array( 'youth' ) === array_keys( $audience ) ) {
		$group = 'audience';
		$slug = 'youth';
	} else {
		return array();
	}

	$collection = courtvoro_shop_collections()[ $slug ] ?? array();
	if ( ! $collection ) {
		return array();
	}
	$head = courtvoro_shop_featured_catalog()[ $group ][ $slug ] ?? array();
	return $collection + array(
		'heading' => $head['h1'] ?? $selected[ $group ][ $slug ]['label'],
		'art'     => 'collection-banners/' . $slug . '.webp',
		'slug'    => $slug,
	);
}

function courtvoro_render_shop_collection_guide(): void {
	$collection = courtvoro_current_shop_collection();
	if ( ! $collection ) {
		return;
	}
	require_once get_theme_file_path( 'inc/shop-collection-guides.php' );
	$guide = courtvoro_shop_collection_guide_copy( $collection['slug'] );
	if ( ! $guide ) {
		return;
	}
	$size_guide = courtvoro_size_guide_page();
	$links = array( '#hv-catalog-products' => __( 'Back to results', 'courtvoro' ) );
	if ( $size_guide ) {
		$links[ get_permalink( $size_guide ) ] = __( 'Size guide', 'courtvoro' );
	}
	$links[ wc_get_page_permalink( 'shop' ) ] = __( 'Browse all jerseys', 'courtvoro' );
	get_template_part( 'template-parts/catalog-buying-guide', null, array(
		'guide_title' => $collection['guide_title'],
		'guide_intro' => $guide['description'],
		'tips' => $guide['tips'],
		'faqs' => $guide['faqs'],
		'links' => $links,
	) );
}
