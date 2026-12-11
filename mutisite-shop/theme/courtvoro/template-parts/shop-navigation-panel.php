<?php
/** Primary menu panels for teams and jersey collections. */

defined( 'ABSPATH' ) || exit;

if ( 'collections' === $args['panel'] ) :
	?>
	<div class="hv-category-panel">
		<ul class="hv-nav-collections">
			<li><a href="<?php echo esc_url( $args['url'] ); ?>"><?php esc_html_e( 'All Jerseys', 'courtvoro' ); ?></a></li>
			<?php foreach ( $args['collections'] as $link ) : ?>
				<li><a href="<?php echo esc_url( $link['url'] ); ?>"><?php echo esc_html( $link['label'] ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php
	return;
endif;

$divisions = array();
foreach ( $args['teams'] as $team ) {
	$divisions[ $team['division'] ][] = $team;
}
$current = is_product_category() ? get_queried_object_id() : 0;
$team_links = static function ( array $teams ) use ( $current ): void {
	?>
	<ul>
		<?php foreach ( $teams as $team ) : ?>
			<li><a class="hv-nav-team-link" href="<?php echo esc_url( $team['url'] ); ?>"<?php if ( in_array( $current, $team['ids'], true ) ) : ?> aria-current="page"<?php endif; ?>>
				<?php if ( $team['image_id'] ) : ?>
					<?php echo wp_get_attachment_image( $team['image_id'], 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '24px' ) ); ?>
				<?php endif; ?>
				<span><?php echo esc_html( $team['name'] ); ?></span>
			</a></li>
		<?php endforeach; ?>
	</ul>
	<?php
};
?>
<div class="hv-category-panel">
	<div class="hv-nav-teams">
		<div class="hv-nav-team-featured">
			<p class="hv-nav-group-title"><?php esc_html_e( 'Featured Teams', 'courtvoro' ); ?></p>
			<?php $team_links( courtvoro_featured_teams( $args['teams'] ) ); ?>
			<a class="hv-text-link" href="<?php echo esc_url( $args['url'] ); ?>"><?php esc_html_e( 'View all teams', 'courtvoro' ); ?> <span aria-hidden="true">&rarr;</span></a>
		</div>
		<div class="hv-nav-divisions">
			<?php foreach ( courtvoro_team_divisions() as $slug ) : ?>
				<?php
				if ( empty( $divisions[ $slug ] ) ) {
					continue;
				}
				$division = get_term_by( 'slug', $slug, 'product_cat' );
				$url = $division ? get_term_link( $division ) : '';
				$label = $division ? $division->name : ucfirst( $slug );
				?>
				<?php if ( $args['mobile'] ) : ?>
					<details>
						<summary class="hv-category-trigger"><?php echo esc_html( $label ); ?></summary>
						<?php $team_links( $divisions[ $slug ] ); ?>
						<?php if ( $url && ! is_wp_error( $url ) ) : ?>
							<a class="hv-nav-division-all" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Shop this division', 'courtvoro' ); ?></a>
						<?php endif; ?>
					</details>
				<?php else : ?>
					<div>
						<p class="hv-nav-group-title">
							<?php if ( $url && ! is_wp_error( $url ) ) : ?>
								<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
							<?php else : ?>
								<?php echo esc_html( $label ); ?>
							<?php endif; ?>
						</p>
						<?php $team_links( $divisions[ $slug ] ); ?>
					</div>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
	</div>
</div>
