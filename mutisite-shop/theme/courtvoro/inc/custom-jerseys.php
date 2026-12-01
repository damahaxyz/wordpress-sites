<?php
/** Custom-jersey service page, entry links and current-store product selection. */
defined( 'ABSPATH' ) || exit;

function courtvoro_custom_category_url(): string {
	$term = taxonomy_exists( 'product_cat' ) ? get_term_by( 'slug', 'custom-jerseys', 'product_cat' ) : false;
	$url = $term ? get_term_link( $term ) : false;
	return $url && ! is_wp_error( $url ) ? $url : ( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) );
}

function courtvoro_custom_service_page(): ?WP_Post {
	$page = get_page_by_path( 'custom-jerseys' );
	return $page && 'publish' === $page->post_status && ! $page->post_password && 'page-templates/custom-jerseys.php' === get_post_meta( $page->ID, '_wp_page_template', true ) ? $page : null;
}

function courtvoro_custom_service_url(): string {
	$page = courtvoro_custom_service_page();
	return $page ? get_permalink( $page ) : courtvoro_custom_category_url();
}

/** Preserve the actual category URL for the service page's full-collection links. */
function courtvoro_custom_entry_url( string $url ): string {
	if ( ! courtvoro_custom_service_page() ) { return $url; }
	// A missing category falls back to Shop for browsing, but must never turn every Shop link into a service link.
	if ( ! taxonomy_exists( 'product_cat' ) || ! get_term_by( 'slug', 'custom-jerseys', 'product_cat' ) ) { return $url; }
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( $host && strtolower( $host ) !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) { return $url; }
	if ( wp_parse_url( $url, PHP_URL_QUERY ) ) { return $url; }
	return untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) ) === untrailingslashit( (string) wp_parse_url( courtvoro_custom_category_url(), PHP_URL_PATH ) ) ? courtvoro_custom_service_url() : $url;
}

add_filter( 'nav_menu_link_attributes', static function ( array $attributes ): array {
	if ( isset( $attributes['href'] ) ) { $attributes['href'] = courtvoro_custom_entry_url( $attributes['href'] ); }
	return $attributes;
} );

/** Existing editable About/other page CTAs enter the service page; collection URLs stay intact on the service page. */
add_filter( 'the_content', static function ( string $html ): string {
	if ( ! is_page() || is_page_template( 'page-templates/custom-jerseys.php' ) || ! courtvoro_custom_service_page() ) { return $html; }
	$tags = new WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag( 'A' ) ) {
		$href = $tags->get_attribute( 'href' );
		if ( is_string( $href ) ) { $tags->set_attribute( 'href', courtvoro_custom_entry_url( $href ) ); }
	}
	return $tags->get_updated_html();
}, 12 );

function courtvoro_custom_product_ready( $product ): bool {
	return class_exists( '\MutisiteShop\ProductPersonalization\Personalization' ) && $product instanceof WC_Product
		&& $product->is_type( array( 'simple', 'variable' ) ) && 'publish' === $product->get_status()
		&& 'yes' === $product->get_meta( '_msp_personalization_enabled' ) && has_term( 'custom-jerseys', 'product_cat', $product->get_id() )
		&& $product->is_visible() && $product->is_in_stock() && $product->is_purchasable();
}

function courtvoro_custom_picks(): array {
	if ( ! function_exists( 'WC' ) || ! class_exists( '\\MutisiteShop\\ProductPersonalization\\Personalization' ) ) { return array( 'ids' => array(), 'has_sales' => false ); }
	$cached = get_transient( 'cv_custom_picks_v1' );
	if ( is_array( $cached ) && isset( $cached['ids'], $cached['has_sales'] ) && is_array( $cached['ids'] ) ) {
		$valid = array_filter( $cached['ids'], static fn( $id ) => courtvoro_custom_product_ready( wc_get_product( $id ) ) );
		if ( count( $valid ) === count( $cached['ids'] ) ) { return $cached; }
	}
	$term = get_term_by( 'slug', 'custom-jerseys', 'product_cat' );
	if ( ! $term ) { return array( 'ids' => array(), 'has_sales' => false ); }
	$visibility = wc_get_product_visibility_term_ids();
	$sort = static function ( array $clauses, WP_Query $query ): array {
		return $query->get( 'cv_custom_pick_query' ) ? WC()->query->order_by_popularity_post_clauses( $clauses ) : $clauses;
	};
	add_filter( 'posts_clauses', $sort, 10, 2 );
	try {
		$query = new WP_Query( array(
			'post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'no_found_rows' => true,
			'update_post_meta_cache' => false, 'update_post_term_cache' => false, 'cv_custom_pick_query' => true,
			'tax_query' => array( 'relation' => 'AND', array( 'taxonomy' => 'product_cat', 'terms' => $term->term_id ), array( 'taxonomy' => 'product_visibility', 'terms' => array( $visibility['exclude-from-catalog'] ), 'operator' => 'NOT IN' ) ),
			'meta_query' => array( array( 'key' => '_msp_personalization_enabled', 'value' => 'yes' ), array( 'key' => '_stock_status', 'value' => 'instock' ) ),
		) );
	} finally { remove_filter( 'posts_clauses', $sort, 10 ); }
	$chosen = array(); $teams = array(); $has_sales = false;
	foreach ( $query->posts as $id ) {
		$p = wc_get_product( $id );
		if ( ! courtvoro_custom_product_ready( $p ) ) { continue; }
		if ( $p->get_total_sales() <= 0 ) { break; }
		$chosen[] = (int) $id; $has_sales = true;
		$teams[ strtolower( $p->get_attribute( 'team' ) ?: $p->get_name() ) ] = true;
		if ( count( $chosen ) === 8 ) { break; }
	}
	// For sales ties/new stores, introduce a range of teams instead of eight near-identical items.
	foreach ( $query->posts as $id ) {
		if ( count( $chosen ) >= 8 ) { break; }
		if ( in_array( (int) $id, $chosen, true ) ) { continue; }
		$p = wc_get_product( $id );
		if ( ! courtvoro_custom_product_ready( $p ) ) { continue; }
		$team = strtolower( $p->get_attribute( 'team' ) ?: $p->get_name() );
		if ( isset( $teams[$team] ) ) { continue; }
		$chosen[] = (int) $id; $teams[$team] = true;
	}
	foreach ( $query->posts as $id ) {
		if ( count( $chosen ) >= 8 ) { break; }
		if ( ! in_array( (int) $id, $chosen, true ) && courtvoro_custom_product_ready( wc_get_product( $id ) ) ) { $chosen[] = (int) $id; }
	}
	$result = array( 'ids' => $chosen, 'has_sales' => $has_sales );
	set_transient( 'cv_custom_picks_v1', $result, 30 * MINUTE_IN_SECONDS );
	return $result;
}

function courtvoro_custom_picks_changed(): void { delete_transient( 'cv_custom_picks_v1' ); }
foreach ( array( 'woocommerce_new_product', 'woocommerce_update_product', 'woocommerce_delete_product', 'woocommerce_updated_product_sales', 'woocommerce_product_set_stock_status', 'woocommerce_variation_set_stock_status', 'set_object_terms' ) as $hook ) {
	add_action( $hook, 'courtvoro_custom_picks_changed', 20, 0 );
}

add_shortcode( 'courtvoro_custom_hero_image', static function (): string {
	$picks = courtvoro_custom_picks(); $product = $picks['ids'] ? wc_get_product( $picks['ids'][0] ) : false;
	if ( ! $product || ! $product->get_image_id() ) { return '<div class="cv-custom-hero-example"><span>YOUR NAME</span><strong>007</strong><small>' . esc_html__( 'Personalization example', 'courtvoro' ) . '</small></div>'; }
	return '<figure class="cv-custom-hero-product"><a href="' . esc_url( $product->get_permalink() ) . '">' . wp_get_attachment_image( $product->get_image_id(), 'large', false, array( 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async', 'alt' => $product->get_name() ) ) . '</a><figcaption>' . esc_html__( 'Start with a real jersey. Make the details yours.', 'courtvoro' ) . '</figcaption></figure>';
} );

add_shortcode( 'courtvoro_custom_picks', static function (): string {
	$picks = courtvoro_custom_picks();
	$button = static function (): void {
		global $product;
		echo '<a class="cv-custom-select" href="' . esc_url( $product->get_permalink() ) . '">' . esc_html__( 'Choose & personalize', 'courtvoro' ) . '<span aria-hidden="true">↗</span></a>';
	};
	ob_start();
	?>
	<section class="cv-custom-picks" id="cv-custom-picks" aria-labelledby="cv-custom-picks-title">
		<div class="cv-custom-section-heading"><div><p class="hv-kicker"><?php echo $picks['has_sales'] ? esc_html__( 'CUSTOMER FAVORITES', 'courtvoro' ) : esc_html__( 'A FEW PLACES TO START', 'courtvoro' ); ?></p><h2 id="cv-custom-picks-title"><?php echo $picks['has_sales'] ? esc_html__( 'Popular custom jerseys', 'courtvoro' ) : esc_html__( 'Find your custom jersey.', 'courtvoro' ); ?></h2></div><p><?php esc_html_e( 'Choose a style below to see its sizes, price and personalization field.', 'courtvoro' ); ?></p></div>
		<?php
		if ( $picks['ids'] ) {
			add_action( 'woocommerce_after_shop_loop_item', $button, 10 );
			try { echo do_shortcode( '[products ids="' . implode( ',', $picks['ids'] ) . '" columns="4" limit="8" orderby="post__in"]' ); } finally { remove_action( 'woocommerce_after_shop_loop_item', $button, 10 ); }
		} else { echo '<p class="cv-custom-empty">' . esc_html__( 'Explore the collection for current styles, or ask our team for help finding a jersey.', 'courtvoro' ) . '</p>'; }
		?>
		<div class="cv-custom-more"><p><?php esc_html_e( 'Looking for another team, edition or color?', 'courtvoro' ); ?></p><a class="hv-button" href="<?php echo esc_url( courtvoro_custom_category_url() ); ?>"><?php esc_html_e( 'View all custom jerseys', 'courtvoro' ); ?> <span aria-hidden="true">→</span></a></div>
	</section>
	<?php
	return ob_get_clean();
} );

/** A short per-item reminder directly beside the existing required product field. */
add_action( 'woocommerce_before_add_to_cart_button', static function (): void {
	global $product;
	if ( ! courtvoro_custom_product_ready( $product ) ) { return; }
	echo '<div class="cv-custom-field-guide"><strong>' . esc_html__( 'Your number + your instructions', 'courtvoro' ) . '</strong><p>' . esc_html__( 'Enter both in the Personalization field below before adding this jersey to your cart. Include a name if your chosen style supports one.', 'courtvoro' ) . '</p><p class="cv-custom-field-example">' . esc_html__( 'Example: Number: 007; Name: TAYLOR; Notes: match this style', 'courtvoro' ) . '</p><a href="' . esc_url( courtvoro_custom_service_url() . '#cv-custom-details' ) . '">' . esc_html__( 'See the customization guide', 'courtvoro' ) . ' ↗</a></div>';
}, 9 );

function courtvoro_custom_page_content(): string {
	$values = array( '{{collection_url}}' => courtvoro_custom_category_url() );
	foreach ( array( 'size-guide', 'contact-us', 'shipping-delivery', 'returns-refunds', 'faq' ) as $slug ) {
		$page = get_page_by_path( $slug );
		$values['{{' . str_replace( '-', '_', $slug ) . '_url}}'] = $page && 'publish' === $page->post_status ? get_permalink( $page ) : home_url( '/' . $slug . '/' );
	}
	$html = file_get_contents( get_theme_file_path( 'content/custom-jerseys.html' ) );
	foreach ( $values as $token => $url ) { $html = str_replace( $token, esc_url( $url ), $html ); }
	return $html;
}
