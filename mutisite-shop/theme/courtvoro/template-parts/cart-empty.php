<?php defined( 'ABSPATH' ) || exit; ?>
<section class="cv-cart-empty-hero" aria-labelledby="cv-cart-empty-title">
	<div class="cv-cart-empty-art" aria-hidden="true"><svg viewBox="0 0 80 80" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 28h34l3 36H20l3-36Z"/><path d="M31 32V22a9 9 0 0 1 18 0v10"/><circle cx="40" cy="48" r="10"/><path d="M30 48h20M40 38v20m-6-18c6 4 6 12 0 16m12-16c-6 4-6 12 0 16"/></svg></div>
	<p class="hv-kicker"><?php esc_html_e( 'MAKE ROOM FOR YOUR NEXT FAVORITE', 'courtvoro' ); ?></p>
	<h2 id="cv-cart-empty-title"><?php esc_html_e( 'Your cart is waiting', 'courtvoro' ); ?></h2>
	<p class="cv-cart-empty-copy"><?php esc_html_e( 'Find your team colors, choose your fit, and build your game-day lineup.', 'courtvoro' ); ?></p>
	<div class="cv-cart-empty-actions"><a class="hv-button" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Shop all jerseys', 'courtvoro' ); ?> <span aria-hidden="true">→</span></a><a href="<?php echo esc_url( home_url( '/#shop-by-team' ) ); ?>"><?php esc_html_e( 'Explore teams', 'courtvoro' ); ?></a></div>
</section>
<section class="cv-cart-recommendations" aria-labelledby="cv-cart-recommendations-title">
	<div class="cv-cart-recommendations-heading"><h2 id="cv-cart-recommendations-title"><?php esc_html_e( 'New in store', 'courtvoro' ); ?></h2><a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'View all', 'courtvoro' ); ?> <span aria-hidden="true">↗</span></a></div>
	<?php echo do_shortcode( '[products limit="4" columns="4" orderby="date" order="DESC" visibility="visible"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Native WooCommerce rendering. ?>
</section>
