<?php
if ( is_page() && ( post_password_required() || ( function_exists( 'is_woocommerce' ) && ( is_cart() || is_checkout() || is_account_page() ) ) ) ) {
	require get_theme_file_path( 'page.php' );
	return;
}

get_header();
$shop_url = function_exists( 'wc_get_page_permalink' ) && wc_get_page_id( 'shop' ) > 0 ? wc_get_page_permalink( 'shop' ) : '';
$offers = courtvoro_home_offers();
$offer_note = $offers && function_exists( 'sa_aacscwc_offer_note' ) ? sa_aacscwc_offer_note() : '';
$campaigns = courtvoro_home_campaigns();
$teams = $shop_url ? courtvoro_home_teams() : array();
$collections = courtvoro_collection_links();
$custom_url = isset( $collections['custom'] ) || courtvoro_custom_service_page() ? courtvoro_custom_service_url() : '';
?>
<main id="hv-main" class="hv-home" tabindex="-1">
	<?php
	get_template_part( 'template-parts/home-hero', null, array(
		'offers'     => $offers,
		'offer_note' => $offer_note,
		'shop_url'   => $shop_url,
		'has_teams'  => (bool) $teams,
		'custom_url' => $custom_url,
	) );
	?>
	<?php get_template_part( 'template-parts/home-assurance' ); ?>

	<?php if ( $teams ) : ?>
		<?php get_template_part( 'template-parts/home-teams', null, array( 'teams' => $teams ) ); ?>
	<?php endif; ?>

	<?php if ( $collections ) : ?>
		<section id="shop-by-collection" class="hv-shell hv-section hv-home-collections" aria-label="<?php esc_attr_e( 'Shop by Collection', 'courtvoro' ); ?>">
			<ul>
				<?php
				$images = array(
					'city'   => 'city-edition',
					'retro'  => 'retro-jerseys',
					'youth'  => 'youth-jerseys',
					'custom' => 'custom-jerseys',
				);
				foreach ( $collections as $key => $link ) :
					?>
					<li><a href="<?php echo esc_url( $link['url'] ); ?>">
						<?php if ( isset( $images[ $key ] ) ) : ?>
							<img src="<?php echo esc_url( get_theme_file_uri( 'assets/home-visuals/' . $images[ $key ] . '.webp' ) ); ?>" alt="" width="720" height="1080" loading="lazy" decoding="async">
						<?php endif; ?>
						<span class="hv-collection-copy"><strong><?php echo esc_html( $link['label'] ); ?></strong><span><?php echo esc_html( $link['description'] ); ?></span></span>
						<span aria-hidden="true" class="hv-collection-arrow">&rarr;</span>
					</a></li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

	<?php if ( $shop_url ) : ?>
		<?php
		$arrivals = courtvoro_home_new_arrivals();
		$featured_ids = courtvoro_home_featured_ids( $arrivals['ids'], $teams );
		$featured = $featured_ids ? courtvoro_home_product_cards( '[products ids="' . implode( ',', $featured_ids ) . '" columns="4" orderby="post__in"]' ) : '';
		if ( wc_notice_count() ) {
			echo '<div class="hv-shell">';
			woocommerce_output_all_notices();
			echo '</div>';
		}
		?>
		<?php if ( $featured ) : ?>
			<section id="featured-jerseys" class="hv-shell hv-section" aria-labelledby="hv-featured-title">
				<div class="hv-section-heading"><h2 id="hv-featured-title"><?php esc_html_e( 'Featured Jerseys', 'courtvoro' ); ?></h2>
					<a class="hv-text-link" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'Shop all jerseys', 'courtvoro' ); ?> <span aria-hidden="true">&rarr;</span></a>
				</div>
				<?php echo $featured; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Native WooCommerce output. ?>
			</section>
		<?php endif; ?>

		<?php if ( $arrivals['html'] ) : ?>
			<section id="new-arrivals" class="hv-shell hv-section" aria-labelledby="hv-arrivals-title">
				<div class="hv-section-heading"><h2 id="hv-arrivals-title"><?php esc_html_e( 'New Arrivals', 'courtvoro' ); ?></h2>
					<a class="hv-text-link" href="<?php echo esc_url( add_query_arg( 'orderby', 'date', $shop_url ) ); ?>"><?php esc_html_e( 'Explore new arrivals', 'courtvoro' ); ?> <span aria-hidden="true">&rarr;</span></a>
				</div>
				<?php echo $arrivals['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Native WooCommerce output. ?>
			</section>
		<?php endif; ?>
		<?php get_template_part( 'template-parts/home-custom-jerseys' ); ?>
	<?php endif; ?>

	<?php if ( $campaigns ) : ?>
		<?php
		get_template_part( 'template-parts/home-campaigns', null, array(
			'campaigns' => $campaigns,
			'offers'    => $offers,
			'note'      => $offer_note,
			'shop_url'  => $shop_url,
		) );
		?>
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
