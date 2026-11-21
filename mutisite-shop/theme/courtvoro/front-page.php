<?php
if ( is_page() && ( post_password_required() || ( function_exists( 'is_woocommerce' ) && ( is_cart() || is_checkout() || is_account_page() ) ) ) ) {
	require get_theme_file_path( 'page.php' );
	return;
}

get_header();
$shop_url = function_exists( 'wc_get_page_permalink' ) && wc_get_page_id( 'shop' ) > 0 ? wc_get_page_permalink( 'shop' ) : '';
$offers = function_exists( 'mutisite_offer_cards' ) ? mutisite_offer_cards() : array();
?>
<main id="hv-main" class="hv-home" tabindex="-1">
	<section class="hv-hero" aria-labelledby="hv-hero-title">
		<div class="hv-shell hv-hero-layout">
			<div class="hv-hero-copy">
				<p class="hv-kicker"><?php esc_html_e( 'FOR THE LOVE OF THE GAME', 'courtvoro' ); ?></p>
				<h1 id="hv-hero-title"><?php esc_html_e( 'Your team. Your jersey.', 'courtvoro' ); ?></h1>
				<p class="hv-hero-description"><?php esc_html_e( 'Basketball jerseys for every kind of fan. Discover team colors, throwback favorites and a jersey to make your own.', 'courtvoro' ); ?></p>
				<?php if ( $shop_url ) : ?>
					<div class="hv-hero-actions">
						<a class="hv-button" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'Shop all jerseys', 'courtvoro' ); ?> <span aria-hidden="true">&rarr;</span></a>
						<a class="hv-hero-team-link" href="#shop-by-team"><?php esc_html_e( 'Find your team', 'courtvoro' ); ?></a>
					</div>
				<?php endif; ?>
			</div>
			<div class="hv-hero-media">
				<img src="<?php echo esc_url( get_theme_file_uri( 'assets/courtside-jersey.webp' ) ); ?>" alt="<?php esc_attr_e( 'Orange basketball jersey hanging above an indoor court', 'courtvoro' ); ?>" width="1536" height="1024" fetchpriority="high" decoding="async">
			</div>
		</div>
	</section>

	<?php if ( $offers ) : ?>
	<section class="hv-shell hv-home-offers" aria-labelledby="hv-offers-title">
		<div class="hv-offers-heading">
			<p class="hv-kicker"><?php esc_html_e( 'MORE JERSEYS. MORE VALUE.', 'courtvoro' ); ?></p>
			<h2 id="hv-offers-title"><?php esc_html_e( 'Gear up. Save more.', 'courtvoro' ); ?></h2>
		</div>
		<ul class="hv-offer-grid" style="--cv-offer-count: <?php echo esc_attr( min( 3, count( $offers ) ) ); ?>">
			<?php foreach ( $offers as $offer_index => $offer ) : ?>
			<li><span class="hv-offer-label"><?php echo 'shipping' === $offer['kind'] ? esc_html__( 'A LITTLE EXTRA, ON US', 'courtvoro' ) : ( $offer_index > 1 ? esc_html__( 'THE BIGGER THE HAUL', 'courtvoro' ) : esc_html__( 'BUILD YOUR LINEUP', 'courtvoro' ) ); ?></span><strong><?php echo esc_html( $offer['title'] ); ?></strong><span><?php echo esc_html( $offer['detail'] ); ?></span></li>
			<?php endforeach; ?>
		</ul>
		<p class="hv-offer-note"><?php echo esc_html( mutisite_offer_note() ); ?></p>
	</section>
	<?php endif; ?>

	<section class="hv-shell hv-home-assurance" aria-label="<?php esc_attr_e( 'Shop with confidence', 'courtvoro' ); ?>">
		<ul>
			<li><svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M8 10a11 11 0 1 1-3 9M8 4v7H1"/><path d="m11 16 4 4 7-8"/></svg><span><?php esc_html_e( '30-Day Hassle-Free Returns', 'courtvoro' ); ?></span></li>
			<li><svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m16 2 11 5v8c0 7-6 12-11 15C11 27 5 22 5 15V7Z"/><path d="m10 15 4 4 8-8"/></svg><span><?php esc_html_e( '365-Day Quality Warranty', 'courtvoro' ); ?></span></li>
			<li><svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="5" y="13" width="22" height="16" rx="3"/><path d="M10 13V8a6 6 0 0 1 12 0v5M16 19v5"/></svg><span><?php esc_html_e( '100% Encrypted Payment', 'courtvoro' ); ?></span></li>
		</ul>
	</section>

	<?php if ( $shop_url ) : ?>
		<section id="new-arrivals" class="hv-shell hv-section hv-arrivals" aria-labelledby="hv-arrivals-title">
			<div class="hv-section-heading">
				<div><p class="hv-kicker"><?php esc_html_e( 'FRESH IN THE ROTATION', 'courtvoro' ); ?></p><h2 id="hv-arrivals-title"><?php esc_html_e( 'New arrivals', 'courtvoro' ); ?></h2></div>
				<a class="hv-text-link" href="<?php echo esc_url( add_query_arg( 'orderby', 'date', $shop_url ) ); ?>"><?php esc_html_e( 'Explore new arrivals', 'courtvoro' ); ?> <span aria-hidden="true">&rarr;</span></a>
			</div>
			<?php if ( wc_notice_count() ) { woocommerce_output_all_notices(); } ?>
			<?php courtvoro_home_products( 'date' ); ?>
		</section>

		<section id="best-sellers" class="hv-shell hv-section hv-bestsellers" aria-labelledby="hv-bestsellers-title">
			<div class="hv-section-heading">
				<div><p class="hv-kicker"><?php esc_html_e( 'FIND YOUR NEXT FAVORITE', 'courtvoro' ); ?></p><h2 id="hv-bestsellers-title"><?php esc_html_e( 'Best sellers', 'courtvoro' ); ?></h2></div>
				<a class="hv-text-link" href="<?php echo esc_url( add_query_arg( 'orderby', 'popularity', $shop_url ) ); ?>"><?php esc_html_e( 'Shop best sellers', 'courtvoro' ); ?> <span aria-hidden="true">&rarr;</span></a>
			</div>
			<?php courtvoro_home_products( 'popularity' ); ?>
		</section>

		<?php $teams = courtvoro_home_teams(); ?>
		<?php if ( $teams ) : ?>
			<section id="shop-by-team" class="hv-home-teams" aria-labelledby="hv-teams-title">
				<div class="hv-shell hv-section">
					<div class="hv-section-heading"><div><p class="hv-kicker"><?php esc_html_e( 'REP YOUR COLORS', 'courtvoro' ); ?></p><h2 id="hv-teams-title"><?php esc_html_e( 'One game. Every team.', 'courtvoro' ); ?></h2></div><p class="hv-section-intro"><?php esc_html_e( 'Find your team. Wear your pride.', 'courtvoro' ); ?></p></div>
					<ul class="hv-home-team-grid">
						<?php foreach ( $teams as $team ) : ?>
							<li><a href="<?php echo esc_url( $team['url'] ); ?>">
								<?php echo wp_get_attachment_image( $team['image_id'], 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
								<span><?php echo esc_html( $team['name'] ); ?></span>
							</a></li>
						<?php endforeach; ?>
					</ul>
				</div>
			</section>
		<?php endif; ?>
	<?php endif; ?>

	<section id="our-story" class="hv-shell hv-section hv-home-story" aria-labelledby="hv-story-title">
		<a class="hv-story-image" href="<?php echo esc_url( courtvoro_about_url() ); ?>" aria-label="<?php esc_attr_e( 'Read the CourtVoro story', 'courtvoro' ); ?>"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/courtvoro-storefront-day.webp' ) ); ?>" alt="<?php esc_attr_e( 'CourtVoro storefront with basketball jerseys displayed in the windows', 'courtvoro' ); ?>" width="1000" height="750" loading="lazy" decoding="async"></a>
		<div class="hv-story-copy">
			<p class="hv-kicker"><?php esc_html_e( 'THIS IS COURTVORO', 'courtvoro' ); ?></p>
			<h2 id="hv-story-title"><?php esc_html_e( 'A store for jerseys. A home for fans.', 'courtvoro' ); ?></h2>
			<p><?php esc_html_e( 'Some jerseys take you back to a championship night. Others carry the colors you grew up with, or the name that made you fall in love with basketball.', 'courtvoro' ); ?></p>
			<p><?php esc_html_e( 'CourtVoro is dedicated to basketball jerseys: team favorites, throwback styles and personalized picks. We bring them together so you can find a jersey that means something to you, whether you wear it courtside, on the court or every day.', 'courtvoro' ); ?></p>
			<a class="hv-text-link" href="<?php echo esc_url( courtvoro_about_url() ); ?>"><?php esc_html_e( 'More about CourtVoro', 'courtvoro' ); ?> <span aria-hidden="true">&rarr;</span></a>
		</div>
	</section>

	<?php if ( is_page() ) : ?>
		<?php while ( have_posts() ) : the_post(); ?>
			<?php if ( trim( get_the_content() ) ) : ?><div class="hv-shell hv-section hv-prose"><?php the_content(); ?></div><?php endif; ?>
		<?php endwhile; ?>
	<?php endif; ?>
</main>
<?php get_footer(); ?>
