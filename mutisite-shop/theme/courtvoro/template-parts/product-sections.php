<?php
/** Native WooCommerce description, reviews and extension callbacks in document order. */
defined( 'ABSPATH' ) || exit;

$sections = $args['sections'] ?? array();
?>
<div class="cv-product-sections">
	<?php foreach ( $sections as $key => $section ) : ?>
		<?php if ( empty( $section['callback'] ) || ! is_callable( $section['callback'] ) ) { continue; } ?>
		<section id="tab-<?php echo esc_attr( $key ); ?>" class="cv-product-section cv-product-<?php echo esc_attr( sanitize_html_class( $key ) ); ?>" aria-label="<?php echo esc_attr( wp_strip_all_tags( $section['title'] ?? $key ) ); ?>">
			<?php if ( 'description' === $key ) : ?>
				<h2 class="cv-product-section-title"><?php esc_html_e( 'Description', 'courtvoro' ); ?></h2>
			<?php endif; ?>
			<?php call_user_func( $section['callback'], $key, $section ); ?>
		</section>
	<?php endforeach; ?>
	<?php do_action( 'woocommerce_product_after_tabs' ); ?>
</div>
