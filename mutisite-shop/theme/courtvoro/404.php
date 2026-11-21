<?php get_header(); ?>
<main id="hv-main" class="hv-shell hv-main" tabindex="-1">
	<header class="hv-page-heading">
		<p class="hv-kicker"><span aria-hidden="true"></span><?php esc_html_e( '404 / OUT OF BOUNDS', 'courtvoro' ); ?></p>
		<h1><?php esc_html_e( 'Page not found', 'courtvoro' ); ?></h1>
	</header>
	<p><?php esc_html_e( 'The page may have moved. Get back in the game from the homepage.', 'courtvoro' ); ?></p>
	<a class="hv-button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to courtvoro', 'courtvoro' ); ?> <span aria-hidden="true">&rarr;</span></a>
</main>
<?php get_footer(); ?>
