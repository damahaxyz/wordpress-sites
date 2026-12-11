<?php
/** Scheduled campaign posters and landing page links for the homepage. */

defined( 'ABSPATH' ) || exit;

$single_campaign = 1 === count( $args['campaigns'] );
$store_offers = array( 'offers' => $args['offers'], 'note' => $args['note'] );
$clock_units = array(
	'days'    => __( 'Days', 'courtvoro' ),
	'hours'   => __( 'Hours', 'courtvoro' ),
	'minutes' => __( 'Minutes', 'courtvoro' ),
	'seconds' => __( 'Seconds', 'courtvoro' ),
);
?>
<section id="home-campaigns" class="hv-shell hv-home-campaigns" aria-label="<?php esc_attr_e( 'Campaigns', 'courtvoro' ); ?>">
	<div class="hv-campaign-grid">
		<?php foreach ( $args['campaigns'] as $campaign ) : ?>
			<?php
			$title = $campaign['title'] ?? ( $campaign['hero_title'] ?? __( 'Campaign', 'courtvoro' ) );
			$summary = $campaign['summary'] ?? ( $campaign['hero_copy'] ?? '' );
			$badge = $campaign['badge'] ?? '';
			$destination = esc_url_raw( $campaign['cta_url'] ?? ( $campaign['button_url'] ?? '' ) );
			$url = $destination ?: $args['shop_url'];
			$label = $destination
				? ( ( $campaign['cta_label'] ?? ( $campaign['button_label'] ?? '' ) ) ?: __( 'Explore the campaign', 'courtvoro' ) )
				: __( 'Shop all jerseys', 'courtvoro' );
			$image = courtvoro_home_campaign_poster( $campaign, $single_campaign );
			$deadline = (int) ( $campaign['ends_at'] ?? ( $campaign['end'] ?? 0 ) );
			$local_end = $campaign['ends_local'] ?? '';
			?>
			<article class="hv-campaign-card<?php echo $image ? ' hv-campaign-card--poster' : ''; ?>">
				<?php if ( $image ) : ?>
					<div class="hv-campaign-poster">
						<?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped attachment markup. ?>
					</div>
				<?php endif; ?>
				<div class="hv-campaign-copy">
					<?php if ( $badge && 0 !== strcasecmp( $badge, $title ) ) : ?>
						<p class="hv-kicker"><?php echo esc_html( $badge ); ?></p>
					<?php endif; ?>
					<h2><?php echo esc_html( $title ); ?></h2>
					<?php if ( $summary ) : ?>
						<p class="hv-campaign-summary"><?php echo esc_html( $summary ); ?></p>
					<?php endif; ?>
					<?php if ( $deadline > 0 ) : ?>
						<?php wp_enqueue_script( 'courtvoro-campaign-countdown', get_theme_file_uri( 'assets/campaign-countdown.js' ), array(), wp_get_theme()->get( 'Version' ), true ); ?>
						<div class="hv-campaign-timing" data-campaign-ends="<?php echo esc_attr( (string) $deadline ); ?>">
							<div data-campaign-clock hidden>
								<p class="hv-campaign-detail-title"><?php esc_html_e( 'Campaign ends in', 'courtvoro' ); ?></p>
								<div class="hv-campaign-digits" role="timer" aria-live="off" aria-label="<?php esc_attr_e( 'Time until the campaign ends', 'courtvoro' ); ?>">
									<?php foreach ( $clock_units as $unit => $unit_label ) : ?>
										<span><strong data-clock-unit="<?php echo esc_attr( $unit ); ?>"></strong><?php echo esc_html( $unit_label ); ?></span>
									<?php endforeach; ?>
								</div>
							</div>
							<p class="hv-campaign-deadline" data-campaign-deadline>
								<?php esc_html_e( 'Scheduled end', 'courtvoro' ); ?>
								<time datetime="<?php echo esc_attr( gmdate( DATE_ATOM, $deadline ) ); ?>"><?php echo esc_html( $local_end ?: wp_date( 'Y-m-d H:i T', $deadline ) ); ?></time>
							</p>
							<p class="hv-campaign-detail-title" data-campaign-ended role="status" hidden><?php esc_html_e( 'Campaign ended', 'courtvoro' ); ?></p>
						</div>
					<?php endif; ?>
					<?php if ( $single_campaign && $store_offers['offers'] ) : ?>
						<?php get_template_part( 'template-parts/home-campaign-offers', null, $store_offers ); ?>
					<?php endif; ?>
					<?php if ( $url ) : ?>
						<a class="hv-button hv-campaign-link" href="<?php echo esc_url( $url ); ?>">
							<?php echo esc_html( $label ); ?> <span aria-hidden="true">&rarr;</span>
						</a>
					<?php endif; ?>
				</div>
			</article>
		<?php endforeach; ?>
	</div>
	<?php if ( ! $single_campaign && $store_offers['offers'] ) : ?>
		<?php get_template_part( 'template-parts/home-campaign-offers', null, $store_offers ); ?>
	<?php endif; ?>
</section>
