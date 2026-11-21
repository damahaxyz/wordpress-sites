<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="screen-reader-text hv-skip-link" href="#hv-main"><?php esc_html_e( 'Skip to content', 'courtvoro' ); ?></a>
<header class="hv-header">
	<div class="hv-shell hv-header-inner">
		<details class="hv-mobile-nav" name="hv-header-panels">
			<summary class="hv-icon-link" aria-label="<?php esc_attr_e( 'Menu', 'courtvoro' ); ?>">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
			</summary>
			<nav class="hv-popover hv-mobile-menu" aria-label="<?php esc_attr_e( 'Primary menu', 'courtvoro' ); ?>"><?php hoopvibe_primary_menu( 'hv-menu-mobile' ); ?></nav>
		</details>
		<?php get_template_part( 'template-parts/brand' ); ?>
		<div class="hv-header-actions">
			<details class="hv-search" name="hv-header-panels">
				<summary class="hv-icon-link" aria-label="<?php esc_attr_e( 'Search', 'courtvoro' ); ?>">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15 15 5 5"/></svg>
				</summary>
				<div class="hv-popover">
					<?php if ( function_exists( 'get_product_search_form' ) ) : ?>
						<?php get_product_search_form(); ?>
					<?php else : ?>
						<?php get_search_form(); ?>
					<?php endif; ?>
				</div>
			</details>
			<?php if ( function_exists( 'wc_get_page_permalink' ) && wc_get_page_id( 'myaccount' ) > 0 ) : ?>
				<a class="hv-icon-link" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" aria-label="<?php esc_attr_e( 'My account', 'courtvoro' ); ?>">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="8" r="3.25"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/></svg>
				</a>
			<?php endif; ?>
			<?php if ( function_exists( 'wc_get_cart_url' ) && wc_get_page_id( 'cart' ) > 0 ) : ?>
				<a class="hv-icon-link hv-cart-link" href="<?php echo esc_url( wc_get_cart_url() ); ?>" aria-label="<?php echo esc_attr( courtvoro_cart_label() ); ?>">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 8h16l1 13H3L4 8Z"/><path d="M8 10V6a4 4 0 0 1 8 0v4"/></svg>
					<?php echo courtvoro_cart_badge(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped theme markup. ?>
				</a>
			<?php endif; ?>
		</div>
	</div>
	<nav class="hv-desktop-nav hv-shell" aria-label="<?php esc_attr_e( 'Primary menu', 'courtvoro' ); ?>"><?php hoopvibe_primary_menu( 'hv-menu-desktop' ); ?></nav>
</header>
