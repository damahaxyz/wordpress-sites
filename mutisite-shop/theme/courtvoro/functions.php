<?php
/** Theme setup and WooCommerce integration. */

defined( 'ABSPATH' ) || exit;

require_once get_theme_file_path( 'inc/shop-filters.php' );
require_once get_theme_file_path( 'inc/category-navigation.php' );
require_once get_theme_file_path( 'inc/category-archives.php' );
require_once get_theme_file_path( 'inc/team-landing-pages.php' );
require_once get_theme_file_path( 'inc/homepage.php' );
require_once get_theme_file_path( 'inc/product-page.php' );
require_once get_theme_file_path( 'inc/notices.php' );
require_once get_theme_file_path( 'inc/cart.php' );
require_once get_theme_file_path( 'inc/checkout.php' );
require_once get_theme_file_path( 'inc/transaction-offers.php' );
require_once get_theme_file_path( 'inc/account.php' );
require_once get_theme_file_path( 'inc/footer.php' );
require_once get_theme_file_path( 'inc/faq.php' );
require_once get_theme_file_path( 'inc/custom-jerseys.php' );
require_once get_theme_file_path( 'inc/email-appearance.php' );
require_once get_theme_file_path( 'inc/seo.php' );
require_once get_theme_file_path( 'inc/shop-collections.php' );

function hoopvibe_setup(): void {
	load_theme_textdomain( 'courtvoro', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'woocommerce', array( 'product_grid' => array( 'default_columns' => 4, 'default_rows' => 3 ) ) );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );
	add_theme_support( 'mutisite-campaign', array( 'scope' => 'home', 'slots' => array( 'campaigns' ) ) );
	register_nav_menus( array(
		'primary' => __( 'Primary menu', 'courtvoro' ),
		'footer'  => __( 'Footer menu', 'courtvoro' ),
		'footer_shop' => __( 'Footer teams', 'courtvoro' ),
		'footer_explore' => __( 'Footer information', 'courtvoro' ),
	) );
}
add_action( 'after_setup_theme', 'hoopvibe_setup' );

function hoopvibe_enqueue_styles(): void {
	$version = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'hoopvibe', get_stylesheet_uri(), array(), $version );
	$footer_version = 'local' === wp_get_environment_type() ? $version . '.' . filemtime( get_theme_file_path( 'assets/footer.css' ) ) : $version;
	wp_enqueue_style( 'courtvoro-footer', get_theme_file_uri( 'assets/footer.css' ), array( 'hoopvibe' ), $footer_version );
	if ( is_front_page() ) {
		wp_enqueue_style( 'courtvoro-homepage', get_theme_file_uri( 'assets/homepage.css' ), array( 'hoopvibe' ), $version );
		if ( courtvoro_home_offers() ) {
			wp_enqueue_script( 'courtvoro-home-hero', get_theme_file_uri( 'assets/home-hero.js' ), array(), $version, true );
		}
	}
	if ( is_singular( 'mshop_campaign' ) ) {
		wp_enqueue_style( 'courtvoro-campaign-editorial', get_theme_file_uri( 'assets/campaign-editorial.css' ), array( 'hoopvibe' ), $version );
		remove_action( 'woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10 );
		add_action( 'woocommerce_shop_loop_item_title', static function (): void {
			echo '<h3 class="woocommerce-loop-product__title">' . esc_html( get_the_title() ) . '</h3>';
		}, 10 );
	}
	if ( is_page_template( 'page-templates/about-us.php' ) ) {
		wp_enqueue_style( 'courtvoro-about-us', get_theme_file_uri( 'assets/about-us.css' ), array( 'hoopvibe' ), $version );
	}
	if ( is_page_template( 'page-templates/faq.php' ) ) {
		wp_enqueue_style( 'courtvoro-faq', get_theme_file_uri( 'assets/faq.css' ), array( 'hoopvibe' ), $version );
		wp_enqueue_script( 'courtvoro-faq', get_theme_file_uri( 'assets/faq.js' ), array(), $version, true );
	}
	if ( is_page_template( 'page-templates/custom-jerseys.php' ) ) {
		wp_enqueue_style( 'courtvoro-custom-jerseys', get_theme_file_uri( 'assets/custom-jerseys.css' ), array( 'hoopvibe' ), $version );
	}
	if ( function_exists( 'is_product' ) && is_product() && courtvoro_custom_product_ready( wc_get_product( get_queried_object_id() ) ) ) {
		wp_enqueue_style( 'courtvoro-custom-instructions', get_theme_file_uri( 'assets/custom-instructions.css' ), array( 'courtvoro-product-page' ), $version );
	}
	if ( is_page_template( 'page-templates/size-guide.php' ) || ( function_exists( 'is_product' ) && is_product() && courtvoro_size_guide_page() ) ) {
		wp_enqueue_style( 'courtvoro-size-guide', get_theme_file_uri( 'assets/size-guide.css' ), array( 'hoopvibe' ), $version );
		wp_enqueue_script( 'courtvoro-size-guide', get_theme_file_uri( 'assets/size-guide.js' ), array(), $version, true );
	}
	if ( function_exists( 'is_product' ) && is_product() ) {
		wp_enqueue_style( 'courtvoro-product-page', get_theme_file_uri( 'assets/product-page.css' ), array( 'hoopvibe' ), $version );
		wp_enqueue_script( 'courtvoro-product-sections', get_theme_file_uri( 'assets/product-sections.js' ), array(), $version, true );
		if ( courtvoro_size_guide_page() ) {
			wp_enqueue_script( 'courtvoro-product-page', get_theme_file_uri( 'assets/product-page.js' ), array( 'courtvoro-size-guide' ), $version, true );
		}
	}
	if ( courtvoro_is_catalog() ) {
		wp_enqueue_script( 'courtvoro-catalog-filters', get_theme_file_uri( 'assets/catalog-filters.js' ), array(), $version, true );
	}
	if ( courtvoro_category_navigation() ) {
		wp_enqueue_script( 'courtvoro-category-navigation', get_theme_file_uri( 'assets/category-navigation.js' ), array(), $version, true );
	}
	if ( is_page() && ! is_page_template( 'page-templates/faq.php' ) && get_post_meta( get_queried_object_id(), '_hoopvibe_footer_page', true ) ) {
		wp_enqueue_style( 'hoopvibe-support-pages', get_theme_file_uri( 'assets/support-pages.css' ), array( 'hoopvibe' ), $version );
		wp_enqueue_script( 'hoopvibe-support-pages', get_theme_file_uri( 'assets/support-pages.js' ), array(), $version, true );
	}
	if ( function_exists( 'is_product' ) && is_product() && wp_script_is( 'wc-add-to-cart-variation', 'registered' ) ) {
		wp_enqueue_script( 'hoopvibe-product-options', get_theme_file_uri( 'assets/product-options.js' ), array( 'wc-add-to-cart-variation' ), $version, true );
	}
}
add_action( 'wp_enqueue_scripts', 'hoopvibe_enqueue_styles', 30 );

function hoopvibe_woocommerce_layout(): void {
	remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
	remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
	remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
	remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
	add_action( 'woocommerce_before_main_content', 'hoopvibe_shop_main_open', 10 );
	add_action( 'woocommerce_after_main_content', 'hoopvibe_shop_main_close', 10 );
}
add_action( 'after_setup_theme', 'hoopvibe_woocommerce_layout' );

/** Keep product collection cards consistent with the classic product loops. */
function courtvoro_product_collection_button( string $content, array $block ): string {
	return ! empty( $block['attrs']['isDescendentOfQueryLoop'] ) ? '' : $content;
}
add_filter( 'render_block_woocommerce/product-button', 'courtvoro_product_collection_button', 10, 2 );

add_filter( 'woocommerce_product_description_heading', '__return_empty_string' );
add_filter( 'woocommerce_product_additional_information_heading', '__return_empty_string' );

function hoopvibe_shop_main_open(): void {
	echo '<main id="hv-main" class="hv-shell hv-main hv-shop" tabindex="-1">';
}

function hoopvibe_shop_main_close(): void {
	echo '</main>';
}

function hoopvibe_primary_menu( string $menu_id ): void {
	$categories = 'hv-menu-footer' === $menu_id ? array() : courtvoro_category_navigation();
	if ( $categories ) {
		get_template_part( 'template-parts/category-navigation', null, array( 'categories' => $categories, 'menu_id' => $menu_id ) );
		return;
	}

	if ( has_nav_menu( 'primary' ) ) {
		wp_nav_menu( array(
			'theme_location' => 'primary',
			'menu_id'        => $menu_id,
			'container'      => false,
			'fallback_cb'    => false,
		) );
		return;
	}
	?>
	<ul id="<?php echo esc_attr( $menu_id ); ?>">
		<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'courtvoro' ); ?></a></li>
		<?php if ( function_exists( 'wc_get_page_permalink' ) && wc_get_page_id( 'shop' ) > 0 ) : ?>
			<li><a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Jerseys', 'courtvoro' ); ?></a></li>
			<li><a href="<?php echo esc_url( home_url( '/#new-arrivals' ) ); ?>"><?php esc_html_e( 'New arrivals', 'courtvoro' ); ?></a></li>
		<?php endif; ?>
	</ul>
	<?php
}

function hoopvibe_menu_item_id( string $id, WP_Post $item, stdClass $args ): string {
	return 'primary' === $args->theme_location && $id ? $args->menu_id . '-' . $id : $id;
}
add_filter( 'nav_menu_item_id', 'hoopvibe_menu_item_id', 10, 3 );

function hoopvibe_page_title(): string {
	if ( ! function_exists( 'is_wc_endpoint_url' ) ) {
		return get_the_title();
	}

	$endpoint_titles = array(
		'order-received'      => __( 'Order confirmation', 'courtvoro' ),
		'order-pay'           => __( 'Pay for your order', 'courtvoro' ),
		'orders'              => __( 'Your orders', 'courtvoro' ),
		'view-order'          => __( 'Order details', 'courtvoro' ),
		'downloads'           => __( 'Your downloads', 'courtvoro' ),
		'edit-account'        => __( 'Account details', 'courtvoro' ),
		'edit-address'        => __( 'Your addresses', 'courtvoro' ),
		'payment-methods'     => __( 'Payment methods', 'courtvoro' ),
		'add-payment-method'  => __( 'Add a payment method', 'courtvoro' ),
		'lost-password'       => __( 'Reset your password', 'courtvoro' ),
	);

	foreach ( $endpoint_titles as $endpoint => $title ) {
		if ( is_wc_endpoint_url( $endpoint ) ) {
			return $title;
		}
	}

	return get_the_title();
}

// Keep policy content readable when the optional promotions plugin is disabled.
add_action( 'init', static function (): void {
	foreach ( array( 'mutisite_offers' ) as $tag ) { if ( ! shortcode_exists( $tag ) ) { add_shortcode( $tag, '__return_empty_string' ); } }
	foreach ( array( 'mutisite_shipping_offer' ) as $tag ) { if ( ! shortcode_exists( $tag ) ) { add_shortcode( $tag, static fn() => esc_html__( 'Shipping options and charges are shown at checkout.', 'courtvoro' ) ); } }
} );
