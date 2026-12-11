<?php
/** Apply reviewed 2026-12 de-templated category SEO titles & descriptions on A store (CourtVoro). */
require '/var/www/html/wp-load.php';
if ( PHP_SAPI !== 'cli' || get_current_blog_id() !== 1 || get_stylesheet() !== 'courtvoro' ) {
	throw new RuntimeException( 'Run on CourtVoro store A via WP-CLI only.' );
}
if ( ! class_exists( '\SitemapControl\Product_Category_SEO' ) ) {
	throw new RuntimeException( 'SEO Control plugin must be active.' );
}

$plan_path = $argv[1] ?? '/opt/mutisite/packages/courtvoro-category-seo-202612.json';
if ( ! is_file( $plan_path ) ) {
	throw new RuntimeException( 'Missing category SEO plan file: ' . $plan_path );
}
$plan = json_decode( (string) file_get_contents( $plan_path ), true, 512, JSON_THROW_ON_ERROR );
if ( ! is_array( $plan ) || count( $plan ) < 30 ) {
	throw new RuntimeException( 'Invalid category SEO plan.' );
}

$before = array();
$updated = 0;
$missing = array();
foreach ( $plan as $slug => $entry ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	if ( ! $term instanceof WP_Term ) {
		$missing[] = $slug;
		continue;
	}
	$before[ $slug ] = array(
		'term_id'     => $term->term_id,
		'seo_title'   => (string) get_term_meta( $term->term_id, \SitemapControl\Product_Category_SEO::TITLE, true ),
		'description' => (string) get_term_meta( $term->term_id, \SitemapControl\Product_Category_SEO::DESCRIPTION, true ),
	);
	$title = sanitize_text_field( (string) ( $entry['seo_title'] ?? '' ) );
	$desc  = sanitize_text_field( (string) ( $entry['meta_description'] ?? '' ) );
	update_term_meta( $term->term_id, \SitemapControl\Product_Category_SEO::TITLE, wp_slash( $title ) );
	update_term_meta( $term->term_id, \SitemapControl\Product_Category_SEO::DESCRIPTION, wp_slash( $desc ) );
	$updated++;
}

$backup = '/tmp/courtvoro-category-seo-before-' . gmdate( 'YmdHis' ) . '.json';
file_put_contents( $backup, wp_json_encode( $before, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
chmod( $backup, 0600 );

if ( class_exists( '\MutisiteShop\PageCache\Page_Cache' ) ) {
	\MutisiteShop\PageCache\Page_Cache::instance()->purge( false, 'Updated 38 category SEO descriptions' );
}

echo wp_json_encode(
	array(
		'updated' => $updated,
		'missing' => $missing,
		'backup'  => $backup,
	),
	JSON_UNESCAPED_SLASHES
) . "\n";
