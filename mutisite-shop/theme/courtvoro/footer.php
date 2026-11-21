<footer class="hv-footer">
	<div class="hv-shell">
		<div class="hv-footer-main cv-footer-grid">
			<div class="cv-footer-brand">
				<?php get_template_part( 'template-parts/brand' ); ?>
				<p class="cv-footer-tagline"><?php esc_html_e( 'Wear your colors.', 'courtvoro' ); ?></p>
				<p class="cv-footer-intro"><?php echo esc_html( get_theme_mod( 'courtvoro_footer_intro' ) ?: __( 'Basketball jerseys for the teams, players and moments you love. Explore current favorites, throwback styles and personalized picks for game day and every day.', 'courtvoro' ) ); ?></p>
				<?php $about = courtvoro_footer_page_link( 'aboutus' ); ?>
				<?php if ( $about ) : ?>
					<a class="cv-footer-story" href="<?php echo esc_url( $about['url'] ); ?>"><?php esc_html_e( 'Discover our story', 'courtvoro' ); ?><span aria-hidden="true">↗</span></a>
				<?php endif; ?>
			</div>
			<?php
			$groups = array(
				array( 'key' => 'audience', 'location' => '', 'title' => __( 'Shop by audience', 'courtvoro' ) ),
				array( 'key' => 'edition', 'location' => '', 'title' => __( 'Shop by edition', 'courtvoro' ) ),
				array( 'key' => 'help', 'location' => 'footer', 'title' => __( 'Customer care', 'courtvoro' ) ),
				array( 'key' => 'explore', 'location' => 'footer_explore', 'title' => __( 'Explore', 'courtvoro' ) ),
			);
			foreach ( $groups as $group ) :
				$links = courtvoro_footer_links( $group['key'] );
				if ( ! $links && ! has_nav_menu( $group['location'] ) ) {
					continue;
				}
				?>
				<nav class="cv-footer-nav" aria-labelledby="cv-footer-<?php echo esc_attr( $group['key'] ); ?>">
					<h2 id="cv-footer-<?php echo esc_attr( $group['key'] ); ?>"><?php echo esc_html( $group['title'] ); ?></h2>
					<?php courtvoro_footer_navigation( $group['location'], $links ); ?>
				</nav>
			<?php endforeach; ?>
		</div>
		<?php $teams = courtvoro_footer_links( 'teams' ); ?>
		<?php if ( $teams || has_nav_menu( 'footer_shop' ) ) : ?>
			<nav class="cv-footer-nav cv-footer-teams" aria-labelledby="cv-footer-teams">
				<h2 id="cv-footer-teams"><?php esc_html_e( 'Shop by team', 'courtvoro' ); ?></h2>
				<?php courtvoro_footer_navigation( 'footer_shop', $teams ); ?>
			</nav>
		<?php endif; ?>
		<div class="hv-footer-meta">
			<span>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( get_bloginfo( 'name' ) ); ?>. <?php esc_html_e( 'All rights reserved.', 'courtvoro' ); ?></span>
			<span><?php esc_html_e( 'For the game. For the fans.', 'courtvoro' ); ?></span>
		</div>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
