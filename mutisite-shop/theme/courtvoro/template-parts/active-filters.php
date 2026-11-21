<?php
/** Selected filters above the catalogue results. */

defined( 'ABSPATH' ) || exit;
?>
<div class="hv-active-filters" role="region" aria-label="<?php esc_attr_e( 'Active filters', 'courtvoro' ); ?>">
	<ul>
		<?php if ( '' !== $args['search'] ) : ?>
			<li><a class="hv-filter-chip" href="<?php echo esc_url( courtvoro_catalog_filter_url( $args['selected'], false ) ); ?>" aria-label="<?php printf( esc_attr__( 'Remove search term %s', 'courtvoro' ), esc_attr( $args['search'] ) ); ?>">
				<span><?php echo esc_html( __( 'Search', 'courtvoro' ) . ' · ' . $args['search'] ); ?></span><span aria-hidden="true">&times;</span>
			</a></li>
		<?php endif; ?>
		<?php foreach ( $args['selected'] as $key => $options ) : ?>
			<?php foreach ( $options as $slug => $option ) : ?>
				<?php
				$remaining = $args['selected'];
				unset( $remaining[ $key ][ $slug ] );
				$label = $args['groups'][ $key ]['label'] . ' · ' . $option['label'];
				?>
				<li><a class="hv-filter-chip" href="<?php echo esc_url( courtvoro_catalog_filter_url( $remaining ) ); ?>" aria-label="<?php printf( esc_attr__( 'Remove %s filter', 'courtvoro' ), esc_attr( $label ) ); ?>">
					<span><?php echo esc_html( $label ); ?></span><span aria-hidden="true">&times;</span>
				</a></li>
			<?php endforeach; ?>
		<?php endforeach; ?>
	</ul>
	<a class="hv-clear-filters" href="<?php echo esc_url( courtvoro_catalog_filter_url( array(), false ) ); ?>"><?php esc_html_e( 'Clear all', 'courtvoro' ); ?></a>
</div>
