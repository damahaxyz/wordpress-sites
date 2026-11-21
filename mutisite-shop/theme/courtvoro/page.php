<?php get_header(); ?>
<main id="hv-main" class="hv-shell hv-main" tabindex="-1">
	<?php while ( have_posts() ) : ?>
		<?php the_post(); ?>
		<?php if ( get_post_meta( get_the_ID(), '_hoopvibe_footer_page', true ) ) : ?>
			<?php get_template_part( 'template-parts/support-page' ); ?>
			<?php continue; ?>
		<?php endif; ?>
		<article <?php post_class( 'hv-page' ); ?>>
			<?php if ( function_exists( 'is_cart' ) && is_cart() ) : ?>
				<?php get_template_part( 'template-parts/cart-heading' ); ?>
			<?php elseif ( function_exists( 'courtvoro_is_checkout_form' ) && courtvoro_is_checkout_form() ) : ?>
				<?php get_template_part( 'template-parts/checkout-heading' ); ?>
			<?php elseif ( function_exists( 'is_account_page' ) && is_account_page() ) : ?>
				<?php get_template_part( 'template-parts/account-heading' ); ?>
			<?php else : ?>
			<header class="hv-page-heading">
				<h1><?php echo esc_html( hoopvibe_page_title() ); ?></h1>
			</header>
			<?php endif; ?>
			<div class="hv-entry-content">
				<?php the_content(); ?>
				<?php wp_link_pages(); ?>
			</div>
			<?php if ( function_exists( 'is_cart' ) && is_cart() ) : ?>
				<p class="cv-cart-help"><?php esc_html_e( 'Need a hand with your order?', 'courtvoro' ); ?> <a href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>"><?php esc_html_e( 'We are here to help', 'courtvoro' ); ?> <span aria-hidden="true">↗</span></a></p>
			<?php endif; ?>
		</article>
	<?php endwhile; ?>
</main>
<?php get_footer(); ?>
