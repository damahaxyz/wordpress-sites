<?php
/** Product filters for Shop and product category archives. */

defined( 'ABSPATH' ) || exit;

$shop_url = courtvoro_catalog_url();
$query_args = courtvoro_catalog_query_args();
$clear_url = courtvoro_catalog_filter_url( array(), false );
$filter_count = array_sum( array_map( 'count', $args['selected'] ) );
?>
<button type="button" class="hv-filter-toggle hv-button" data-cv-filter-open aria-controls="hv-filter-drawer" aria-haspopup="dialog" aria-expanded="false">
	<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4"/></svg>
	<span><?php esc_html_e( 'Filters', 'courtvoro' ); ?></span>
	<?php if ( $filter_count ) : ?><span class="hv-filter-toggle-count"><?php echo esc_html( $filter_count ); ?></span><?php endif; ?>
</button>
<aside class="hv-shop-filters" aria-labelledby="hv-filters-title">
	<div class="hv-filter-header">
		<h2 id="hv-filters-title"><?php esc_html_e( 'Filter products', 'courtvoro' ); ?></h2>
		<button type="button" class="hv-filter-close" data-cv-filter-close aria-label="<?php esc_attr_e( 'Close filters', 'courtvoro' ); ?>"><span aria-hidden="true">&times;</span></button>
	</div>
	<form action="<?php echo esc_url( $shop_url . '#hv-catalog-products' ); ?>" method="get" data-cv-filters>
		<?php wc_query_string_form_fields( $query_args ); ?>
		<div class="hv-filter-fields">
		<?php foreach ( $args['groups'] as $key => $group ) : ?>
			<details class="hv-filter-group"<?php if ( ( $group['open'] ?? ! in_array( $key, array( 'category', 'player' ), true ) ) || isset( $args['selected'][ $key ] ) ) : ?> open<?php endif; ?>>
				<summary>
					<?php echo esc_html( $group['label'] ); ?>
					<?php if ( isset( $args['selected'][ $key ] ) ) : ?>
						<span class="hv-filter-count"><?php echo esc_html( count( $args['selected'][ $key ] ) ); ?></span>
					<?php endif; ?>
				</summary>
				<div class="hv-filter-options" role="group" aria-label="<?php echo esc_attr( $group['label'] ); ?>">
					<?php foreach ( $group['options'] as $slug => $option ) : ?>
						<label class="<?php echo empty( $option['depth'] ) ? '' : 'hv-filter-child'; ?>">
							<input type="checkbox" name="cv_filter[<?php echo esc_attr( $key ); ?>][]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( isset( $args['selected'][ $key ][ $slug ] ) ); ?>>
							<span><?php echo esc_html( $option['label'] ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</details>
		<?php endforeach; ?>
		</div>
		<div class="hv-filter-actions">
			<button type="submit" class="hv-button hv-filter-submit"><?php esc_html_e( 'Apply filters', 'courtvoro' ); ?></button>
			<?php if ( $args['selected'] ) : ?>
				<a href="<?php echo esc_url( $clear_url ); ?>"><?php esc_html_e( 'Clear all', 'courtvoro' ); ?></a>
			<?php endif; ?>
		</div>
	</form>
</aside>
