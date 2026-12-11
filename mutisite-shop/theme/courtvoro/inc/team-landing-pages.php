<?php
/** Content for a team's collection and player shortcuts. */

defined( 'ABSPATH' ) || exit;

function courtvoro_team_landing( WP_Term $team, array $query ): array {
	$filters = $query['cv_filter'] ?? null;
	if ( ! courtvoro_is_team_category( $team ) || 1 !== count( $query ) || ! is_array( $filters ) || 1 !== count( $filters ) ) {
		return array();
	}
	$group = array_key_first( $filters );
	$values = $filters[ $group ];
	if ( ! is_array( $values ) || ! $values || count( array_filter( $values, 'is_string' ) ) !== count( $values ) ) {
		return array();
	}
	$values = array_unique( $values );
	$options = courtvoro_shop_filter_groups()[ $group ]['options'] ?? array();
	$selected = array_intersect_key( $options, array_fill_keys( $values, true ) );
	if ( count( $selected ) !== count( $values ) ) {
		return array();
	}
	if ( 'player' === $group && 1 === count( $selected ) ) {
		$option = reset( $selected );
		return courtvoro_team_player_copy( $team->name, $option['label'], $option['products'] );
	}
	foreach ( courtvoro_collection_options() as $style => $definition ) {
		if ( $group !== $definition['group'] || array_diff( $values, $definition['slugs'] ) ) {
			continue;
		}
		$products = courtvoro_collection_product_ids( $group, $selected );
		if ( array_intersect_key( courtvoro_archive_product_ids( $team ), $products ) ) {
			return courtvoro_team_style_copy( $team->name, $style );
		}
	}
	return array();
}

function courtvoro_current_team_landing( WP_Term $team ): array {
	static $landings = array();
	$query = array_filter( wp_unslash( $_GET ), static fn( $key ) => preg_match( '/^(?:cv_filter|s|min_price|max_price|rating_filter|filter_.+|query_type_.+|hg_.+)$/', (string) $key ), ARRAY_FILTER_USE_KEY );
	$key = get_current_blog_id() . ':' . $team->term_id . ':' . md5( serialize( $query ) );
	return $landings[ $key ] ??= courtvoro_team_landing( $team, $query );
}

add_filter( 'seo_control_featured_category_metadata', static function ( array $metadata, WP_Term $term ): array {
	$landing = courtvoro_current_team_landing( $term );
	if ( $landing ) {
		$metadata['title'] = $landing['title'];
		$metadata['description'] = $landing['intro'];
	}
	return $metadata;
}, 10, 2 );

function courtvoro_team_style_copy( string $team, string $style ): array {
	switch ( $style ) {
		case 'city':
			return array(
				'title' => sprintf( __( '%s City Edition Jerseys', 'courtvoro' ), $team ),
				'intro' => sprintf( __( 'Shop %s City Edition jerseys. Compare season-specific colorways, player designs and available sizes.', 'courtvoro' ), $team ),
				'guide_title' => sprintf( __( 'Choosing a %s City Edition jersey', 'courtvoro' ), $team ),
				'guide_intro' => __( 'City Edition designs draw on a team’s local identity. Start with the season, then compare the lettering, colors and trim in the product photos. Check the listing for the player, cut and available sizes.', 'courtvoro' ),
				'tips' => array(
					array( __( 'Start with the season', 'courtvoro' ), __( 'Use Season to find a design from a specific year. The same player may appear on several City Edition designs.', 'courtvoro' ) ),
					array( __( 'Check the product measurements', 'courtvoro' ), __( 'Select the audience and compare the size chart for the listed cut before choosing a size.', 'courtvoro' ) ),
				),
				'faqs' => array(
					array( __( 'Does City Edition look the same every season?', 'courtvoro' ), __( 'Colors, trim and lettering may change. Check the season and both sides of the jersey in the product photos.', 'courtvoro' ) ),
					array( __( 'Where can I see other editions for this team?', 'courtvoro' ), __( 'Use All team jerseys below to browse the full range, or select a different style card above the results.', 'courtvoro' ) ),
				),
			);
		case 'retro':
			return array(
				'title' => sprintf( __( '%s Retro Jerseys', 'courtvoro' ), $team ),
				'intro' => sprintf( __( 'Browse %s retro and Hardwood Classics jerseys by player, season and size. Compare throwback colors, lettering and numbers.', 'courtvoro' ), $team ),
				'guide_title' => sprintf( __( 'Choosing a %s throwback jersey', 'courtvoro' ), $team ),
				'guide_intro' => __( 'Shop by the player, era or uniform you remember. Product names and front and back photos help distinguish similar designs from different years.', 'courtvoro' ),
				'tips' => array(
					array( __( 'Match the era', 'courtvoro' ), __( 'Look at the season and team markings, then check the player’s number shown in the listing.', 'courtvoro' ) ),
					array( __( 'Check the specific cut', 'courtvoro' ), __( 'Use measurements for the jersey you choose. Throwback styles can come in different cuts and fits.', 'courtvoro' ) ),
				),
				'faqs' => array(
					array( __( 'Where do I find the season?', 'courtvoro' ), __( 'Look for the season in the product title or details, or use the Season filter when it is available.', 'courtvoro' ) ),
					array( __( 'Can I compare retro and current styles?', 'courtvoro' ), __( 'Use All team jerseys, then switch editions to compare the same player or team colors across collections.', 'courtvoro' ) ),
				),
			);
		case 'youth':
			return array(
				'title' => sprintf( __( '%s Youth Jerseys', 'courtvoro' ), $team ),
				'intro' => sprintf( __( 'Explore %s youth jerseys by player, design and available size. Check the youth size chart before choosing.', 'courtvoro' ), $team ),
				'guide_title' => sprintf( __( 'Choosing a %s youth jersey', 'courtvoro' ), $team ),
				'guide_intro' => __( 'Start with the measurements for the listed youth fit. Once you have a size, look for the player or color the young fan wants.', 'courtvoro' ),
				'tips' => array(
					array( __( 'Measure a jersey that fits', 'courtvoro' ), __( 'Compare its width and length with the youth chart. Letter sizes describe different measurements across age groups.', 'courtvoro' ) ),
					array( __( 'Check who and what is on the jersey', 'courtvoro' ), __( 'Look at the back photo to confirm the name and number. Confirm the correct size on the product page before ordering.', 'courtvoro' ) ),
				),
				'faqs' => array(
					array( __( 'How do I choose between youth sizes?', 'courtvoro' ), __( 'Use the product chart and allow room for layers where needed. The Size guide below explains how to measure.', 'courtvoro' ) ),
					array( __( 'Are all team designs available in youth sizes?', 'courtvoro' ), __( 'Available designs vary by product. The results above show the jerseys in this team’s youth collection.', 'courtvoro' ) ),
				),
			);
		case 'custom':
			return array(
				'title' => sprintf( __( 'Custom %s Jerseys', 'courtvoro' ), $team ),
				'intro' => sprintf( __( 'Shop custom %s jerseys. Compare designs and sizes, then enter a name and number on an eligible product.', 'courtvoro' ), $team ),
				'guide_title' => sprintf( __( 'Ordering a custom %s jersey', 'courtvoro' ), $team ),
				'guide_intro' => __( 'Choose the design, color and size first. Open a jersey with a Personalization field, follow the instructions there and review your details in the cart.', 'courtvoro' ),
				'tips' => array(
					array( __( 'Check the fit before personalizing', 'courtvoro' ), __( 'Compare the product’s size chart with a jersey you already wear.', 'courtvoro' ) ),
					array( __( 'Confirm spelling and numbers', 'courtvoro' ), __( 'Check capitalization, spacing and digits against the product instructions before adding the item to your cart.', 'courtvoro' ) ),
				),
				'faqs' => array(
					array( __( 'Where do I enter my name and number?', 'courtvoro' ), __( 'Look for the Personalization field on the product page. The instructions there explain the accepted format.', 'courtvoro' ) ),
					array( __( 'How do I check what I entered?', 'courtvoro' ), __( 'Review the personalization text and size on the cart line before checking out.', 'courtvoro' ) ),
				),
			);
	}
	return array();
}

function courtvoro_team_player_copy( string $team, string $player, array $products ): array {
	$editions = array();
	foreach ( courtvoro_shop_filter_groups()['edition']['options'] ?? array() as $option ) {
		$matches = array_intersect_key( $products, courtvoro_attribute_product_ids( 'edition', array( $option ) ) );
		if ( $matches ) {
			$editions[ $option['label'] ] = count( $matches );
		}
	}
	arsort( $editions );
	$examples = $editions ? wp_sprintf_l( '%l', array_slice( array_keys( $editions ), 0, 3 ) ) : '';
	return array(
		'title' => sprintf( __( '%1$s %2$s Jerseys', 'courtvoro' ), $player, $team ),
		'intro' => sprintf( __( 'Browse %1$s jerseys in the %2$s collection. Compare available editions, colors, seasons and sizes.', 'courtvoro' ), $player, $team ),
		'guide_title' => sprintf( __( 'Finding the right %s jersey', 'courtvoro' ), $player ),
		'guide_intro' => $examples
			? sprintf( __( 'The %1$s listings for %2$s include designs such as %3$s. Compare season and color in each listing, then check the back photo for the player name and number.', 'courtvoro' ), $team, $player, $examples )
			: sprintf( __( 'Compare the %1$s listings for %2$s by checking the season, color and number shown in each product.', 'courtvoro' ), $team, $player ),
		'tips' => array(
			array( __( 'Compare editions and seasons', 'courtvoro' ), __( 'Two jerseys for the same player can use different colors, lettering or numbers. The product photos and season help identify the version you want.', 'courtvoro' ) ),
			array( __( 'Choose the right fit', 'courtvoro' ), __( 'Check the listed cut and audience before comparing the product’s size chart with a jersey that fits.', 'courtvoro' ) ),
		),
		'faqs' => array(
			array( __( 'How can I see a specific design for this player?', 'courtvoro' ), __( 'Use Edition, Season or Size in the filters. Remove a filter to see more of this player’s collection.', 'courtvoro' ) ),
			array( __( 'Where can I browse other players for this team?', 'courtvoro' ), __( 'Choose a different player from the shortcuts or use All team jerseys below to return to the full collection.', 'courtvoro' ) ),
		),
	);
}
