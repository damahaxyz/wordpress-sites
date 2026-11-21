<?php
/** Reversible public-navigation fixture for local footer acceptance. */
if ( wp_get_environment_type() !== 'local' ) { WP_CLI::error( 'Local only.' ); }
$key = 'cv_footer_fixture';
$fixture = get_option( $key );
if ( ( $args[0] ?? 'setup' ) === 'cleanup' ) {
	if ( ! $fixture ) { WP_CLI::success( 'No footer fixture.' ); return; }
	foreach ( $fixture['menus'] as $id ) { wp_delete_nav_menu( $id ); }
	foreach ( $fixture['products'] as $id ) { $p = wc_get_product( $id ); if ( $p ) { $p->delete( true ); } }
	foreach ( $fixture['pages'] as $id ) { wp_delete_post( $id, true ); }
	foreach ( array_reverse( $fixture['terms'] ) as $id ) { wp_delete_term( $id, 'product_cat' ); }
	set_theme_mod( 'nav_menu_locations', $fixture['locations'] );
	foreach ( $fixture['prior'] as $name => $value ) { $value === null ? delete_option( $name ) : update_option( $name, $value ); }
	delete_option( $key );
	WP_CLI::success( 'Footer fixture removed and original settings restored.' );
	return;
}
if ( $fixture ) { WP_CLI::error( 'Fixture already exists.' ); }
$fixture = array( 'menus' => array(), 'pages' => array(), 'terms' => array(), 'products' => array(), 'locations' => get_theme_mod( 'nav_menu_locations', array() ), 'prior' => array( 'woocommerce_coming_soon' => get_option( 'woocommerce_coming_soon', null ) ) );
$save = static function () use ( $key, &$fixture ) { update_option( $key, $fixture, false ); };
$save();
$pages = array();
foreach ( array( 'contact-us' => 'Contact Us', 'faq' => 'FAQ', 'size-guide' => 'Size Guide', 'shipping-delivery' => 'Shipping & Delivery', 'returns-refunds' => 'Returns & Refunds', 'terms-of-service' => 'Terms of Service', 'privacy-policy' => 'Privacy Policy', 'aboutus' => 'About Us' ) as $slug => $title ) {
	$page = get_page_by_path( $slug );
	if ( ! $page ) {
		$id = wp_insert_post( array( 'post_type' => 'page', 'post_name' => $slug, 'post_title' => $title, 'post_status' => 'publish', 'post_content' => '<p>Temporary local footer navigation acceptance page.</p>' ), true );
		if ( is_wp_error( $id ) ) { WP_CLI::error( $id->get_error_message() ); }
		$fixture['pages'][] = $id; $save();
	} else { $id = $page->ID; }
	$pages[$slug] = $id;
}
$terms = array();
foreach ( array( 'atlantic', 'central', 'northwest', 'pacific', 'southeast', 'southwest', 'nba-hub-related', 'custom-jerseys' ) as $slug ) {
	$t = get_term_by( 'slug', $slug, 'product_cat' );
	if ( ! $t ) {
		$result = wp_insert_term( $slug === 'custom-jerseys' ? 'Custom Jerseys' : strtoupper( $slug ), 'product_cat', array( 'slug' => $slug, 'parent' => $slug === 'custom-jerseys' ? $terms['nba-hub-related'] : 0 ) );
		if ( is_wp_error( $result ) ) { WP_CLI::error( $result->get_error_message() ); }
		$id = $result['term_id']; $fixture['terms'][] = $id; $save();
	} else { $id = $t->term_id; }
	$terms[$slug] = $id;
}
$locations = $fixture['locations'];
foreach ( array( 'primary', 'footer' ) as $location ) {
	$id = wp_create_nav_menu( 'Temporary footer QA ' . $location );
	if ( is_wp_error( $id ) ) { WP_CLI::error( $id->get_error_message() ); }
	$fixture['menus'][] = $id; $save(); $locations[$location] = $id;
	if ( $location === 'primary' ) {
		foreach ( $terms as $slug => $term_id ) {
			if ( $slug === 'nba-hub-related' ) { continue; }
			wp_update_nav_menu_item( $id, 0, array( 'menu-item-type' => 'taxonomy', 'menu-item-object' => 'product_cat', 'menu-item-object-id' => $term_id, 'menu-item-status' => 'publish' ) );
		}
	} else {
		foreach ( array( 'contact-us', 'faq', 'size-guide', 'shipping-delivery', 'returns-refunds', 'terms-of-service' ) as $slug ) {
			wp_update_nav_menu_item( $id, 0, array( 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $pages[$slug], 'menu-item-status' => 'publish' ) );
		}
	}
}
set_theme_mod( 'nav_menu_locations', $locations );
$catalog_path = '/opt/mutisite/packages/cv-footer-catalog-qa.json';
$catalog = file_exists( $catalog_path ) ? json_decode( file_get_contents( $catalog_path ), true ) : array();
$team_ids = array();
foreach ( $catalog['teams'] ?? array() as $team ) {
	$parts = explode( '/', trim( wp_parse_url( $team['url'], PHP_URL_PATH ), '/' ) );
	$slug = array_pop( $parts ); $division = array_pop( $parts );
	$t = get_term_by( 'slug', $slug, 'product_cat' );
	if ( ! $t ) {
		$result = wp_insert_term( $team['name'], 'product_cat', array( 'slug' => $slug, 'parent' => $terms[$division] ) );
		if ( is_wp_error( $result ) ) { WP_CLI::error( $result->get_error_message() ); }
		$id = $result['term_id']; $fixture['terms'][] = $id; $save();
	} else { $id = $t->term_id; }
	$team_ids[] = $id;
}
$audiences = array_values( $catalog['attrs']['audience'] ?? array( array( 'label' => 'Men' ) ) );
$editions = array_values( $catalog['attrs']['edition'] ?? array( array( 'label' => 'Icon Edition' ) ) );
foreach ( $editions as $i => $edition ) {
	$audience = $audiences[$i % count( $audiences )]['label'];
	$product = new WC_Product_Simple(); $product->set_name( 'Footer QA ' . $audience . ' ' . $edition['label'] ); $product->set_regular_price( '39.90' ); $product->set_status( 'publish' ); $product->set_virtual( true ); $product->set_tax_status( 'none' ); $product->set_category_ids( array( $team_ids ? $team_ids[$i % count( $team_ids )] : $terms['atlantic'] ) );
	$attributes = array();
	foreach ( array( 'Audience' => $audience, 'Edition' => $edition['label'] ) as $name => $value ) {
		$attribute = new WC_Product_Attribute(); $attribute->set_name( $name ); $attribute->set_options( array( $value ) ); $attribute->set_visible( true ); $attributes[] = $attribute;
	}
	$product->set_attributes( $attributes );
	$fixture['products'][] = $product->save(); $save();
}
update_option( 'woocommerce_coming_soon', 'no' );
echo wp_json_encode( array( 'product' => get_permalink( $product->get_id() ), 'product_id' => $product->get_id(), 'category' => get_term_link( $terms['atlantic'], 'product_cat' ), 'created' => $fixture ) );
