<?php
/** Current store-wide offers shown with the scheduled homepage campaigns. */

defined( 'ABSPATH' ) || exit;
?>
<div class="hv-campaign-offers">
	<p class="hv-campaign-detail-title"><?php esc_html_e( 'Current store offers', 'courtvoro' ); ?></p>
	<ul role="list">
		<?php foreach ( $args['offers'] as $offer ) : ?>
			<li><strong><?php echo esc_html( $offer['title'] ); ?></strong><span><?php echo esc_html( $offer['detail'] ); ?></span></li>
		<?php endforeach; ?>
	</ul>
	<?php if ( $args['note'] ) : ?>
		<p class="hv-campaign-offer-note"><?php echo esc_html( $args['note'] ); ?></p>
	<?php endif; ?>
</div>
