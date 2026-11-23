<?php
/**
 * Plugin Name: page-cache-plugin
 * Description: Per-site Nginx FastCGI page-cache coordination for WordPress Multisite and WooCommerce.
 * Network: true
 * Version: 1.1.0
 * Requires at least: 6.8
 * Requires PHP: 8.1
 * License: GPL-2.0-or-later
 * Text Domain: page-cache-plugin
 */
declare(strict_types=1);
namespace MutisiteShop\PageCache;
if (!defined('ABSPATH')) { exit; }
require_once __DIR__ . '/includes/class-cookie-policy.php';
require_once __DIR__ . '/includes/class-cookie-admin.php';
require_once __DIR__ . '/includes/class-page-cache.php';
register_activation_hook(__FILE__, [Page_Cache::class, 'activate']);
register_deactivation_hook(__FILE__, [Page_Cache::class, 'deactivate']);
Page_Cache::instance()->boot();
Cookie_Admin::boot();
