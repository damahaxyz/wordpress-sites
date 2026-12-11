<?php
/** Featured teams and the complete team directory. */

defined( 'ABSPATH' ) || exit;

$teams = $args['teams'];
$featured = courtvoro_featured_teams( $teams );
$grid = static function ( array $items ): void {
	?>
	<ul class="hv-home-team-grid">
		<?php foreach ( $items as $team ) : ?>
			<li><a href="<?php echo esc_url( $team['url'] ); ?>">
				<?php if ( $team['image_id'] ) : ?>
					<?php echo wp_get_attachment_image( $team['image_id'], 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
				<?php endif; ?>
				<span><?php echo esc_html( $team['name'] ); ?></span>
			</a></li>
		<?php endforeach; ?>
	</ul>
	<?php
};
?>
<section id="shop-by-team" class="hv-shell hv-section hv-home-teams" aria-label="<?php esc_attr_e( 'Shop by Team', 'courtvoro' ); ?>">
	<?php $grid( $featured ); ?>
	<?php if ( count( $teams ) > count( $featured ) ) : ?>
		<details class="hv-all-teams" id="all-teams">
			<summary class="hv-category-trigger"><?php printf( esc_html__( 'View all %s teams', 'courtvoro' ), esc_html( number_format_i18n( count( $teams ) ) ) ); ?></summary>
			<?php $grid( $teams ); ?>
		</details>
	<?php endif; ?>
</section>
