<?php
$offers = function_exists( 'mutisite_offer_cards' ) ? mutisite_offer_cards() : array();
if ( ! $offers ) { return; }
?>
<section class="cv-product-offers" aria-label="<?php esc_attr_e( 'Store offers', 'courtvoro' ); ?>">
	<ul style="--cv-offer-count: <?php echo esc_attr( min( 3, count( $offers ) ) ); ?>">
		<?php foreach ( $offers as $offer ) : ?>
		<li><strong><?php echo esc_html( $offer['title'] ); ?></strong><span><?php echo esc_html( $offer['detail'] ); ?></span></li>
		<?php endforeach; ?>
	</ul>
	<p><?php echo esc_html( mutisite_offer_note() ); ?></p>
</section>
