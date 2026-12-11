<?php
/** In-stock personalization picks, process and collection links. */

defined( 'ABSPATH' ) || exit;

$picks = array_slice( courtvoro_custom_picks()['ids'], 0, 2 );
if ( ! $picks ) {
	return;
}

$columns = count( $picks );
$product_prompt = static function (): void {
	echo '<span class="hv-home-custom-product-action">' . esc_html__( 'Personalize', 'courtvoro' ) . ' <span aria-hidden="true">&rarr;</span></span>';
};
add_action( 'woocommerce_after_shop_loop_item_title', $product_prompt, 15 );
try {
	$products = do_shortcode( '[products ids="' . implode( ',', $picks ) . '" columns="' . $columns . '" limit="' . $columns . '" orderby="post__in"]' );
} finally {
	remove_action( 'woocommerce_after_shop_loop_item_title', $product_prompt, 15 );
}
if ( ! trim( wp_strip_all_tags( $products ) ) ) {
	return;
}

$service_page = courtvoro_custom_service_page();
?>
<section id="home-custom-jerseys" class="hv-shell hv-home-custom" aria-labelledby="hv-home-custom-title">
	<div class="hv-home-custom-copy">
		<h2 id="hv-home-custom-title"><?php esc_html_e( 'Custom jerseys', 'courtvoro' ); ?></h2>
		<p><?php esc_html_e( 'Make your team jersey your own with a number and a name on supported styles.', 'courtvoro' ); ?></p>
		<ol class="hv-home-custom-steps">
			<li><strong><?php esc_html_e( 'Pick a jersey', 'courtvoro' ); ?></strong> <span><?php esc_html_e( 'Choose your team, edition and size.', 'courtvoro' ); ?></span></li>
			<li><strong><?php esc_html_e( 'Enter your details', 'courtvoro' ); ?></strong> <span><?php esc_html_e( 'Add your number and instructions in the Personalization field.', 'courtvoro' ); ?></span></li>
			<li><strong><?php esc_html_e( 'Review your cart', 'courtvoro' ); ?></strong> <span><?php esc_html_e( 'Check the size, spelling and digits before checkout.', 'courtvoro' ); ?></span></li>
		</ol>
		<div class="hv-home-custom-actions">
			<a class="hv-button" href="<?php echo esc_url( courtvoro_custom_category_url() ); ?>"><?php esc_html_e( 'Shop all custom jerseys', 'courtvoro' ); ?> <span aria-hidden="true">&rarr;</span></a>
			<?php if ( $service_page ) : ?>
				<a class="hv-button hv-home-custom-guide" href="<?php echo esc_url( get_permalink( $service_page ) . '#cv-custom-process' ); ?>"><?php esc_html_e( 'How it works', 'courtvoro' ); ?> <span aria-hidden="true">&rarr;</span></a>
			<?php endif; ?>
		</div>
	</div>
	<div class="hv-home-custom-products">
		<h3><?php esc_html_e( 'Featured custom styles', 'courtvoro' ); ?></h3>
		<?php echo $products; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Native WooCommerce output. ?>
	</div>
</section>
