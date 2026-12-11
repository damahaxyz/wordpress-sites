<?php
/**
 * Plugin Name: SEO Control
 * Description: Per-site controls for native WordPress sitemaps, structured data, social sharing, and WooCommerce product and category SEO.
 * Version: 1.5.1
 * Requires at least: 6.8
 * Requires PHP: 8.1
 * License: GPL-2.0-or-later
 * Text Domain: sitemap-control
 */

declare(strict_types=1);
namespace SitemapControl;

defined('ABSPATH') || exit;
if (defined('SITEMAP_CONTROL_FILE')) {
    return;
}

define('SITEMAP_CONTROL_FILE', __FILE__);
require_once __DIR__ . '/includes/class-settings.php';
require_once __DIR__ . '/includes/class-featured-urls.php';
require_once __DIR__ . '/includes/class-plugin.php';
require_once __DIR__ . '/includes/class-admin.php';
require_once __DIR__ . '/includes/class-site-seo.php';
require_once __DIR__ . '/includes/class-structured-data.php';
require_once __DIR__ . '/includes/class-product-seo.php';
require_once __DIR__ . '/includes/class-product-category-seo.php';
Plugin::boot();
Admin::boot();
Site_SEO::boot();
Structured_Data::boot();
$boot_woocommerce_seo = static function (): void {
    Product_SEO::boot();
    Product_Category_SEO::boot();
};
add_action('woocommerce_loaded', $boot_woocommerce_seo);
// WooCommerce may already have loaded when SEO Control is activated.
if (did_action('woocommerce_loaded')) {
    $boot_woocommerce_seo();
}
unset($boot_woocommerce_seo);
