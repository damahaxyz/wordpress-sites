<?php defined( 'ABSPATH' ) || exit; ?>
<header class="cv-checkout-heading">
	<div>
		<h1><?php esc_html_e( 'Checkout', 'courtvoro' ); ?></h1>
		<p><?php esc_html_e( 'Review your order and add your delivery details.', 'courtvoro' ); ?></p>
	</div>
	<a class="cv-checkout-back" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><span aria-hidden="true">←</span> <?php esc_html_e( 'Return to cart', 'courtvoro' ); ?></a>
</header>
