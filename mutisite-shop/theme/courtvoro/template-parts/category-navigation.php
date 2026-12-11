<?php
/** Primary category links with disclosure panels for direct children. */

defined( 'ABSPATH' ) || exit;

$menu_id = $args['menu_id'];
$current_term = is_product_category() ? (int) get_queried_object_id() : 0;
?>
<ul id="<?php echo esc_attr( $menu_id ); ?>" class="hv-category-menu">
	<?php foreach ( $args['categories'] as $branch ) : ?>
		<?php if ( isset( $branch['panel'] ) ) : ?>
			<li<?php if ( $branch['current'] ) : ?> class="hv-category-current"<?php endif; ?>>
				<?php if ( $branch['panel'] ) : ?>
					<details class="hv-category-disclosure hv-category-disclosure--shop" name="<?php echo esc_attr( $menu_id ); ?>-categories">
						<summary class="hv-category-trigger"><?php echo esc_html( $branch['label'] ); ?></summary>
						<?php get_template_part( 'template-parts/shop-navigation-panel', null, $branch + array( 'mobile' => 'hv-menu-mobile' === $menu_id ) ); ?>
					</details>
				<?php else : ?>
					<a class="hv-category-trigger" href="<?php echo esc_url( $branch['url'] ); ?>"<?php if ( $branch['current'] ) : ?> aria-current="page"<?php endif; ?>><?php echo esc_html( $branch['label'] ); ?></a>
				<?php endif; ?>
			</li>
			<?php continue; ?>
		<?php endif; ?>
		<?php
		$parent = $branch['term'];
		if ( ! $parent instanceof WP_Term ) {
			$walker = new Walker_Nav_Menu();
			$menu_args = (object) array(
				'menu_id'        => $menu_id,
				'theme_location' => 'primary',
				'before'         => '',
				'after'          => '',
				'link_before'    => '',
				'link_after'     => '',
				'item_spacing'   => 'preserve',
			);
			echo $walker->walk( $branch['menu_items'], 0, $menu_args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress renders and escapes standard menu links.
			continue;
		}
		$label = isset( $branch['menu_item'] ) ? $branch['menu_item']->title : $parent->name;
		$parent_url = get_term_link( $parent );
		if ( is_wp_error( $parent_url ) ) {
			continue;
		}
		$custom_current = 'custom-jerseys' === $parent->slug && is_page_template( 'page-templates/custom-jerseys.php' );
		$parent_url = courtvoro_custom_entry_url( $parent_url );
		$active = $custom_current || $parent->term_id === $current_term || in_array( $current_term, wp_list_pluck( $branch['children'], 'term_id' ), true );
		?>
		<li<?php if ( $active ) : ?> class="hv-category-current"<?php endif; ?>>
			<?php if ( ! $branch['children'] ) : ?>
				<a class="hv-category-trigger" href="<?php echo esc_url( $parent_url ); ?>"<?php if ( $custom_current || $current_term === $parent->term_id ) : ?> aria-current="page"<?php endif; ?>><?php echo esc_html( $label ); ?></a>
			<?php else : ?>
				<details class="hv-category-disclosure" name="<?php echo esc_attr( $menu_id ); ?>-categories">
					<summary class="hv-category-trigger"><?php echo esc_html( $label ); ?></summary>
					<div class="hv-category-panel">
						<ul class="hv-category-children">
							<?php foreach ( $branch['children'] as $child ) : ?>
								<?php
								$url = get_term_link( $child );
								if ( is_wp_error( $url ) ) {
									continue;
								}
								$url = courtvoro_custom_entry_url( $url );
								$image_id = (int) get_term_meta( $child->term_id, 'thumbnail_id', true );
								?>
								<li><a href="<?php echo esc_url( $url ); ?>"<?php if ( $current_term === $child->term_id ) : ?> aria-current="page"<?php endif; ?>>
									<?php if ( $image_id ) : ?>
										<?php echo wp_get_attachment_image( $image_id, 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
									<?php endif; ?>
									<span><?php echo esc_html( $child->name ); ?></span>
								</a></li>
							<?php endforeach; ?>
						</ul>
					</div>
				</details>
			<?php endif; ?>
		</li>
	<?php endforeach; ?>
</ul>
