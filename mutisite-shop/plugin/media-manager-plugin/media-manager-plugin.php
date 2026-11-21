<?php
/**
 * Plugin Name: media-manager-plugin
 * Description: Multisite media folders, product image filtering and shared product image imports.
 * Version: 1.1.5
 * Requires at least: 6.8
 * Requires PHP: 8.1
 * Text Domain: media-manager-plugin
 * License: GPL-2.0-or-later
 */
namespace MutisiteShop\MediaManager;
if (!defined('ABSPATH')) { exit; }
define('MMP_FILE', __FILE__);
define('MMP_VERSION', '1.1.5');
require_once __DIR__ . '/includes/class-library.php';
require_once __DIR__ . '/includes/class-shared-storage.php';
require_once __DIR__ . '/includes/class-shared-media.php';
require_once __DIR__ . '/includes/class-shared-admin.php';
require_once __DIR__ . '/includes/class-public-media-url.php';
Library::boot();
Shared_Media::boot();
Shared_Admin::boot();
Public_Media_Url::boot();
if (defined('WP_CLI') && WP_CLI && is_multisite()) {
    require_once __DIR__ . '/includes/class-legacy-index.php';
    \WP_CLI::add_command('mmp shared-index', [Legacy_Index::class, 'run'], ['synopsis' => [
        ['type' => 'positional', 'name' => 'mode', 'optional' => false, 'options' => ['inventory', 'scan', 'apply', 'verify']],
        ['type' => 'assoc', 'name' => 'after', 'optional' => true],
        ['type' => 'assoc', 'name' => 'through', 'optional' => true],
        ['type' => 'assoc', 'name' => 'limit', 'optional' => true],
    ]]);
}
