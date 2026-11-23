<?php
/**
 * Plugin Name: Sitemap Control
 * Description: Per-site controls for native WordPress sitemaps, with automatic WooCommerce utility-page exclusions.
 * Version: 1.1.0
 * Requires at least: 6.8
 * Requires PHP: 8.1
 * License: GPL-2.0-or-later
 * Text Domain: sitemap-control
 */

declare(strict_types=1);
namespace SitemapControl;

defined('ABSPATH') || exit;

define('SITEMAP_CONTROL_FILE', __FILE__);
require_once __DIR__ . '/includes/class-settings.php';
require_once __DIR__ . '/includes/class-featured-urls.php';
require_once __DIR__ . '/includes/class-plugin.php';
require_once __DIR__ . '/includes/class-admin.php';
Plugin::boot();
Admin::boot();
