<?php
defined( 'ABSPATH' ) || exit;
$count = courtvoro_cart_count();
?>
<header class="cv-cart-heading">
	<div><div class="cv-cart-heading-title"><h1><?php esc_html_e( 'Your cart', 'courtvoro' ); ?></h1><span class="cv-cart-page-count" data-cv-cart-summary<?php echo $count ? '' : ' hidden'; ?>><?php echo esc_html( sprintf( _n( '%d item', '%d items', $count, 'courtvoro' ), $count ) ); ?></span></div><p><?php esc_html_e( 'Your picks. Your team. Your next game day.', 'courtvoro' ); ?></p></div>
	<a class="cv-cart-continue" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><span aria-hidden="true">←</span> <?php esc_html_e( 'Continue shopping', 'courtvoro' ); ?></a>
</header>
