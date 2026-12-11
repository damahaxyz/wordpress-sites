<?php
/** Brand and current WooCommerce offers. */

defined( 'ABSPATH' ) || exit;

$offers = $args['offers'];
$shop_url = $args['shop_url'];
$offer_note = $args['offer_note'];
$team_url = $args['has_teams'] ? '#shop-by-team' : $shop_url;
?>
<section class="hv-hero" aria-labelledby="hv-hero-title">
	<h1 id="hv-hero-title" class="screen-reader-text"><?php esc_html_e( 'Basketball Jerseys and Custom Jerseys', 'courtvoro' ); ?></h1>
	<div class="hv-shell hv-hero-carousel"<?php if ( $offers ) : ?> data-hero-carousel<?php endif; ?>>
		<div class="hv-hero-slides" id="hv-hero-slides">
			<?php if ( $offers ) : ?>
				<div class="hv-hero-layout hv-hero-slide hv-hero-slide--offers" data-hero-slide role="group" aria-label="<?php esc_attr_e( 'Current store offers', 'courtvoro' ); ?>">
					<div class="hv-hero-copy">
						<h2 class="hv-hero-heading"><?php esc_html_e( 'Game-day savings.', 'courtvoro' ); ?></h2>
						<ul class="hv-hero-offers">
							<?php foreach ( $offers as $offer ) : ?>
								<li><strong><?php echo esc_html( $offer['title'] ); ?></strong><span><?php echo esc_html( $offer['detail'] ); ?></span></li>
							<?php endforeach; ?>
						</ul>
						<?php if ( $shop_url ) : ?>
							<div class="hv-hero-actions">
								<a class="hv-button" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'Shop All Jerseys', 'courtvoro' ); ?> <span aria-hidden="true">&rarr;</span></a>
							</div>
						<?php endif; ?>
						<?php if ( $offer_note ) : ?>
							<details class="hv-hero-offer-details" open>
								<summary><?php esc_html_e( 'Offer details', 'courtvoro' ); ?></summary>
								<p><?php echo esc_html( $offer_note ); ?></p>
							</details>
						<?php endif; ?>
					</div>
					<div class="hv-hero-media">
						<img src="<?php echo esc_url( get_theme_file_uri( 'assets/home-visuals/game-day-savings.webp' ) ); ?>" alt="" width="1680" height="946" fetchpriority="high" decoding="async">
					</div>
				</div>
			<?php endif; ?>

			<div class="hv-hero-layout hv-hero-slide hv-hero-slide--brand" data-hero-slide<?php if ( $offers ) : ?> hidden role="group" aria-label="<?php esc_attr_e( 'Find your jersey', 'courtvoro' ); ?>"<?php endif; ?>>
				<div class="hv-hero-copy">
					<h2 class="hv-hero-heading"><?php esc_html_e( 'Your team. Your jersey.', 'courtvoro' ); ?></h2>
					<p class="hv-hero-description"><?php esc_html_e( 'Shop basketball jerseys by team, find a throwback, or add your own name and number to a custom jersey.', 'courtvoro' ); ?></p>
					<?php if ( $shop_url ) : ?>
						<div class="hv-hero-actions">
							<a class="hv-button" href="<?php echo esc_url( $team_url ); ?>"><?php echo $args['has_teams'] ? esc_html__( 'Shop by Team', 'courtvoro' ) : esc_html__( 'Shop All Jerseys', 'courtvoro' ); ?> <span aria-hidden="true">&rarr;</span></a>
							<?php if ( $args['custom_url'] ) : ?>
								<a class="hv-hero-custom-link" href="<?php echo esc_url( $args['custom_url'] ); ?>"><?php esc_html_e( 'Custom Jerseys', 'courtvoro' ); ?></a>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</div>
				<div class="hv-hero-media">
					<img src="<?php echo esc_url( get_theme_file_uri( 'assets/courtside-jersey.webp' ) ); ?>" alt="<?php esc_attr_e( 'Orange basketball jersey hanging above an indoor court', 'courtvoro' ); ?>" width="1536" height="1024" fetchpriority="<?php echo $offers ? 'low' : 'high'; ?>" decoding="async">
				</div>
			</div>
		</div>

		<?php if ( $offers ) : ?>
			<div class="hv-hero-controls" data-hero-controls role="group" aria-label="<?php esc_attr_e( 'Homepage slides', 'courtvoro' ); ?>" hidden>
				<button type="button" class="hv-hero-control" data-hero-step="-1" aria-controls="hv-hero-slides" aria-label="<?php esc_attr_e( 'Previous slide', 'courtvoro' ); ?>"><span aria-hidden="true">&larr;</span></button>
				<button type="button" class="hv-hero-control" data-hero-jump="0" aria-current="true" aria-controls="hv-hero-slides" aria-label="<?php esc_attr_e( 'Show current offers', 'courtvoro' ); ?>"></button>
				<button type="button" class="hv-hero-control" data-hero-jump="1" aria-controls="hv-hero-slides" aria-label="<?php esc_attr_e( 'Show jersey collection', 'courtvoro' ); ?>"></button>
				<button type="button" class="hv-hero-control" data-hero-step="1" aria-controls="hv-hero-slides" aria-label="<?php esc_attr_e( 'Next slide', 'courtvoro' ); ?>"><span aria-hidden="true">&rarr;</span></button>
				<button type="button" class="hv-hero-control" data-hero-pause aria-pressed="false" aria-label="<?php esc_attr_e( 'Pause automatic rotation', 'courtvoro' ); ?>"><span aria-hidden="true"></span></button>
			</div>
		<?php endif; ?>
	</div>
</section>
