<?php
/** Product purchase layout and the shared size guide dialog. */
defined( 'ABSPATH' ) || exit;

function courtvoro_size_guide_page(): ?WP_Post {
	$page = get_page_by_path( 'size-guide' );
	return $page && 'publish' === $page->post_status && ! $page->post_password ? $page : null;
}

function courtvoro_product_size_chart(): string {
	$product = function_exists( 'wc_get_product' ) ? wc_get_product( get_queried_object_id() ) : null;
	if ( ! $product ) {
		return 'men';
	}
	$audience = strtolower( $product->get_attribute( 'audience' ) ?: $product->get_attribute( 'pa_audience' ) );
	if ( str_contains( $audience, 'women' ) ) {
		return 'women';
	}
	if ( str_contains( $audience, 'youth' ) ) {
		return 'youth';
	}
	if ( str_contains( $audience, 'kid' ) ) {
		$sizes = $product->get_attribute( 'size' ) ?: $product->get_attribute( 'pa_size' );
		return preg_match( '/\b(?:XS|S|M|L|XL|XXL|2XL)\b/i', $sizes ) ? 'youth' : 'kids';
	}
	return str_contains( $audience, 'baby' ) ? 'baby' : 'men';
}

function courtvoro_product_layout(): void {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}
	// Limit gallery sticky positioning to the gallery/summary pair, above the details.
	add_action( 'woocommerce_before_single_product_summary', 'courtvoro_product_purchase_open', 0 );
	add_action( 'woocommerce_after_single_product_summary', 'courtvoro_product_purchase_close', 0 );
	// Keep the native sale flash inside the gallery so it follows the image.
	remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
	add_action( 'woocommerce_product_thumbnails', 'woocommerce_show_product_sale_flash', 5 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
	add_action( 'woocommerce_single_product_summary', 'courtvoro_product_offers', 15 );
	add_action( 'woocommerce_single_product_summary', 'courtvoro_product_highlights', 20 );
	add_action( 'woocommerce_single_product_summary', 'courtvoro_product_size_link', 25 );
	add_action( 'woocommerce_single_product_summary', 'courtvoro_product_assurances', 32 );
	add_action( 'wp_footer', 'courtvoro_product_size_dialog', 5 );
	remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 );
	add_action( 'woocommerce_after_single_product_summary', 'courtvoro_product_sections', 10 );
	add_filter( 'woocommerce_reviews_title', 'courtvoro_product_reviews_title', 10, 2 );
	add_filter( 'woocommerce_product_review_comment_form_args', 'courtvoro_product_review_form' );
}
add_action( 'wp', 'courtvoro_product_layout' );

/** Render native product callbacks as independent sections, without tab controls. */
function courtvoro_product_sections(): void {
	$sections = apply_filters( 'woocommerce_product_tabs', array() );
	unset( $sections['additional_information'] );
	if ( ! $sections ) {
		return;
	}
	get_template_part( 'template-parts/product-sections', null, array( 'sections' => $sections ) );
}

function courtvoro_product_reviews_title( string $title, int $count ): string {
	/* translators: %s: number of product reviews. */
	return sprintf( esc_html( _n( '%s customer review', '%s customer reviews', $count, 'courtvoro' ) ), esc_html( number_format_i18n( $count ) ) );
}

function courtvoro_product_review_form( array $args ): array {
	$args['title_reply'] = __( 'Write a review', 'courtvoro' );
	return $args;
}

function courtvoro_product_purchase_open(): void {
	echo '<div class="cv-product-purchase">';
}

function courtvoro_product_purchase_close(): void {
	echo '</div>';
}

function courtvoro_product_highlights(): void {
	global $product;
	if ( ! $product || ! $product->get_short_description() ) {
		return;
	}
	echo '<div class="cv-product-highlights">';
	woocommerce_template_single_excerpt();
	echo '</div>';
}

function courtvoro_product_offers(): void {
	get_template_part( 'template-parts/product-offers' );
}

function courtvoro_product_assurances(): void {
	get_template_part( 'template-parts/product-assurances' );
}

function courtvoro_product_size_link(): void {
	$page = courtvoro_size_guide_page();
	if ( ! $page ) {
		return;
	}
	$chart = courtvoro_product_size_chart();
	?>
	<div class="cv-product-size-heading"><span><?php esc_html_e( 'Find your fit', 'courtvoro' ); ?></span><a class="cv-size-open" href="<?php echo esc_url( get_permalink( $page ) . '#cv-size-' . $chart ); ?>" data-size-chart="<?php echo esc_attr( $chart ); ?>" aria-haspopup="dialog" aria-controls="cv-product-size-dialog" aria-expanded="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m4 15 11-11 5 5L9 20 4 15Z M12 7l2 2M9 10l2 2M6 13l2 2"/></svg><?php esc_html_e( 'Size guide', 'courtvoro' ); ?></a></div>
	<?php
}

function courtvoro_product_size_dialog(): void {
	$page = courtvoro_size_guide_page();
	if ( ! $page ) {
		return;
	}
	$content = apply_filters( 'the_content', $page->post_content );
	// The product remains the page's sole H1; the modal has its own labelled heading.
	$content = preg_replace( '/<h1\b([^>]*)>(.*?)<\/h1>/is', '<h2$1>$2</h2>', $content );
	?>
	<dialog id="cv-product-size-dialog" class="cv-size-dialog" aria-labelledby="cv-size-dialog-title">
		<header class="cv-size-dialog-head"><h2 id="cv-size-dialog-title"><?php esc_html_e( 'Size guide', 'courtvoro' ); ?></h2><div><a href="<?php echo esc_url( get_permalink( $page ) . '#cv-size-' . courtvoro_product_size_chart() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View full guide', 'courtvoro' ); ?></a><button class="cv-size-dialog-close" type="button" aria-label="<?php esc_attr_e( 'Close size guide', 'courtvoro' ); ?>" autofocus><span aria-hidden="true">×</span></button></div></header>
		<div class="cv-size-dialog-scroll"><div class="hv-size-guide"><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Published WordPress page content. ?></div></div>
	</dialog>
	<?php
}
