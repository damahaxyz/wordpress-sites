<?php
/**
 * JerseySmiths (Pitch Atelier) theme bootstrap.
 *
 * @package JerseySmiths
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

define('JS_THEME_VERSION', '1.0.0');
define('JS_THEME_DIR', get_template_directory());
define('JS_THEME_URI', get_template_directory_uri());

add_action('after_setup_theme', static function (): void {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('automatic-feed-links');
    add_theme_support('responsive-embeds');
    add_theme_support('align-wide');
    add_theme_support('html5', [
        'search-form',
        'comment-form',
        'comment-list',
        'gallery',
        'caption',
        'style',
        'script',
    ]);
    add_theme_support('custom-logo', [
        'height'      => 192,
        'width'       => 1056,
        'flex-height' => true,
        'flex-width'  => true,
    ]);

    // WooCommerce classic theme support
    add_theme_support('woocommerce', [
        'thumbnail_image_width' => 420,
        'single_image_width'    => 900,
        'product_grid'          => [
            'default_rows'    => 6,
            'min_rows'        => 2,
            'default_columns' => 4,
            'min_columns'     => 2,
            'max_columns'     => 4,
        ],
    ]);
    add_theme_support('wc-product-gallery-zoom');
    add_theme_support('wc-product-gallery-lightbox');
    add_theme_support('wc-product-gallery-slider');

    // Native Campaign Manager 2.0 Data-First support (scoped to home + campaign landing pages)
    add_theme_support('mutisite-campaign', [
        'scope' => 'home',
        'slots' => ['hero', 'products'],
    ]);

    register_nav_menus([
        'primary'      => __('Primary Navigation', 'jerseysmiths'),
        'footer_shop'  => __('Footer — Shop', 'jerseysmiths'),
        'footer_help'  => __('Footer — Support', 'jerseysmiths'),
        'footer_legal' => __('Footer — Policies', 'jerseysmiths'),
    ]);
});

add_action('wp_enqueue_scripts', static function (): void {
    $css_path = JS_THEME_DIR . '/assets/css/jerseysmiths.css';
    $js_path  = JS_THEME_DIR . '/assets/js/jerseysmiths.js';

    $css_ver = file_exists($css_path) ? (string) filemtime($css_path) : JS_THEME_VERSION;
    $js_ver  = file_exists($js_path) ? (string) filemtime($js_path) : JS_THEME_VERSION;

    wp_enqueue_style('jerseysmiths-main', JS_THEME_URI . '/assets/css/jerseysmiths.css', [], $css_ver);
    wp_enqueue_script('jerseysmiths-main', JS_THEME_URI . '/assets/js/jerseysmiths.js', [], $js_ver, true);

    wp_localize_script('jerseysmiths-main', 'JSShop', [
        'searchUrl'    => esc_url_raw(rest_url('jerseysmiths/v1/search')),
        'authStateUrl' => esc_url_raw(rest_url('jerseysmiths/v1/auth-state')),
        'loginUrl'     => esc_url_raw(rest_url('jerseysmiths/v1/auth/login')),
        'registerUrl'  => esc_url_raw(rest_url('jerseysmiths/v1/auth/register')),
        'shopUrl'      => esc_url_raw(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/')),
        'myAccountUrl' => esc_url_raw(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : home_url('/my-account/')),
        'isLoggedIn'   => is_user_logged_in(),
        'i18n'         => [
            'searching'        => __('Searching kits…', 'jerseysmiths'),
            'noResults'        => __('No matching jerseys or teams found.', 'jerseysmiths'),
            'teams'            => __('Teams & Categories', 'jerseysmiths'),
            'players'          => __('Players', 'jerseysmiths'),
            'products'         => __('Products', 'jerseysmiths'),
            'viewAll'          => __('View all search results', 'jerseysmiths'),
            'signInTitle'      => __('Sign In to Your Account', 'jerseysmiths'),
            'registerTitle'    => __('Create Your Account', 'jerseysmiths'),
            'signingIn'        => __('Signing in…', 'jerseysmiths'),
            'creatingAccount'  => __('Creating account…', 'jerseysmiths'),
            'signInBtn'        => __('Sign In', 'jerseysmiths'),
            'registerBtn'      => __('Create Account', 'jerseysmiths'),
            'showPassword'     => __('Show', 'jerseysmiths'),
            'hidePassword'     => __('Hide', 'jerseysmiths'),
            'networkError'     => __('Network error. Please try again.', 'jerseysmiths'),
        ],
    ]);
}, 20);

// Clean up default WooCommerce wrapper so our templates control layout consistently
remove_action('woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10);
remove_action('woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10);
remove_action('woocommerce_sidebar', 'woocommerce_get_sidebar', 10);

add_filter('loop_shop_per_page', static fn(): int => 24, 20);
add_filter('loop_shop_columns', static fn(): int => 3, 20);

// Update cart badge fragment on AJAX add-to-cart
add_filter('woocommerce_add_to_cart_fragments', static function (array $fragments): array {
    $count = (function_exists('WC') && WC()->cart) ? (int) WC()->cart->get_cart_contents_count() : 0;
    $label = $count > 99 ? '99+' : (string) $count;
    $empty = $count === 0 ? ' is-empty' : '';
    $fragments['span.js-cart-count'] = '<span class="js-cart-count' . $empty . '">' . esc_html($label) . '</span>';
    return $fragments;
});

// Body classes for clean styling context
add_filter('body_class', static function (array $classes): array {
    $classes[] = 'js-theme';
    if (function_exists('is_shop') && (is_shop() || is_product_category() || is_product_taxonomy())) {
        $classes[] = 'js-catalog-view';
    }
    return $classes;
});

// Emit crisp SVG favicon alongside WordPress site_icon PNGs
add_action('wp_head', static function (): void {
    $svg_icon = JS_THEME_DIR . '/assets/img/icon.svg';
    $ico_file = JS_THEME_DIR . '/assets/img/favicon.ico';
    if (file_exists($svg_icon)) {
        printf(
            '<link rel="icon" type="image/svg+xml" href="%s">' . "\n",
            esc_url(JS_THEME_URI . '/assets/img/icon.svg?ver=' . filemtime($svg_icon))
        );
    }
    if (file_exists($ico_file) && !has_site_icon()) {
        printf(
            '<link rel="icon" sizes="any" href="%s">' . "\n",
            esc_url(JS_THEME_URI . '/assets/img/favicon.ico?ver=' . filemtime($ico_file))
        );
    }
}, 2);

// Load modular theme components
require_once JS_THEME_DIR . '/inc/catalog-data.php';
require_once JS_THEME_DIR . '/inc/filters.php';
require_once JS_THEME_DIR . '/inc/seo.php';
require_once JS_THEME_DIR . '/inc/seo-guides.php';
require_once JS_THEME_DIR . '/inc/search.php';
require_once JS_THEME_DIR . '/inc/product-card.php';
require_once JS_THEME_DIR . '/inc/product-page.php';
require_once JS_THEME_DIR . '/inc/account.php';
require_once JS_THEME_DIR . '/inc/pages.php';
require_once JS_THEME_DIR . '/inc/promotions.php';
