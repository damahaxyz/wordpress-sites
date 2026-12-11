<?php
/**
 * Plugin Name: Auto Apply Coupons for WooCommerce
 * Plugin URI: https://www.storeapps.org/product/smart-coupons/
 * Description: Per-site automatic coupon tiers, native coupon settings and offer display. Locally maintained fork of StoreApps 1.1.0.
 * Version: 1.3.0-local.1
 * Author: StoreApps; local modifications by Mutisite Shop
 * Author URI: https://www.storeapps.org/
 * Requires at least: 5.8
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * Update URI: https://www.courtvoro.com/plugins/auto-apply-coupons-local/
 * Text Domain: auto-apply-coupons-by-smart-coupons-for-woocommerce
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Copyright (c) 2025-2026 StoreApps. Local modifications 2026 Mutisite Shop.
 *
 * Derived from Auto Apply Coupons 1.1.0 (GPLv2+). See FORK.md for provenance.
 */
defined( 'ABSPATH' ) || exit;
define( 'SA_AACSCWC_PLUGIN_FILE', __FILE__ );
define( 'SA_AACSCWC_PLUGIN_DIRPATH', plugin_dir_path( __FILE__ ) );
define( 'SA_AACSCWC_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'SA_AACSCWC_PLUGIN_VERSION', '1.3.0-local.1' );
function sa_aacscwc_coupons_initialize(): void {
    // Class availability also covers network activation; no active_plugins bridge needed.
    if ( ! class_exists( 'WooCommerce' ) || class_exists( 'WC_Smart_Coupons' ) ) { return; }
    foreach ( array( 'schedule', 'rules', 'shipping', 'engine', 'display', 'cache', 'compat', 'class-sa-aacscwc-auto-apply-coupons' ) as $file ) {
        require_once __DIR__ . '/includes/' . $file . '.php';
    }
}
add_action( 'plugins_loaded', 'sa_aacscwc_coupons_initialize', 20 );
// Deliberate local releases only; never overwrite with the upstream single-coupon engine.
add_filter( 'auto_update_plugin', static function ( $update, $item ) {
    return ( $item->plugin ?? '' ) === SA_AACSCWC_PLUGIN_BASENAME ? false : $update;
}, 10, 2 );
register_deactivation_hook( __FILE__, static function ( $network ): void {
    $sites = $network && is_multisite() ? get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) : array( get_current_blog_id() );
    foreach ( $sites as $site ) { switch_to_blog( $site ); wp_clear_scheduled_hook( 'sa_aacscwc_offers_expired' ); restore_current_blog(); }
    if ( class_exists( '\MutisiteShop\PageCache\Page_Cache' ) ) { \MutisiteShop\PageCache\Page_Cache::instance()->purge( (bool) $network, 'Auto Apply Coupons deactivated' ); }
} );
