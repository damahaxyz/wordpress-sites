<?php
/** Migrate the plugin basename while retaining WordPress activation and SEO settings. */
declare(strict_types=1);

define('WP_DISABLE_FATAL_ERROR_HANDLER', true);
$mode = $argv[1] ?? '';
$site_url = $argv[2] ?? '';
$site = parse_url($site_url);
if (PHP_SAPI !== 'cli' || !isset($site['host'], $site['scheme'])) {
    throw new RuntimeException('Run from the command line with a site URL.');
}
$_SERVER['HTTP_HOST'] = $site['host'] . (isset($site['port']) ? ':' . $site['port'] : '');
$_SERVER['SERVER_NAME'] = $site['host'];
$_SERVER['REQUEST_URI'] = $site['path'] ?? '/';
if ($site['scheme'] === 'https') {
    $_SERVER['HTTPS'] = 'on';
}
require '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

const OLD_PLUGIN = 'sitemap-control/sitemap-control.php';
const NEW_PLUGIN = 'seo-control/seo-control.php';

function guard(bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function activation(): array {
    $network = (array) get_site_option('active_sitewide_plugins', []);
    $sites = [];
    foreach (get_sites(['number' => 0]) as $site) {
        switch_to_blog((int) $site->blog_id);
        $sites[get_current_blog_id()] = [
            'url' => home_url('/'),
            'plugins' => (array) get_option('active_plugins', []),
            'seo_settings' => hash('sha256', serialize([
                get_option('sitemap_control_settings'),
                get_option('courtvoro_home_seo_title'),
                get_option('courtvoro_home_seo_description'),
            ])),
        ];
        restore_current_blog();
    }
    return ['network' => $network, 'sites' => $sites];
}

function replace_path(array $state, string $from, string $to): array {
    $network = [];
    foreach ($state['network'] as $path => $activation_time) {
        $network[$path === $from ? $to : $path] = $activation_time;
    }
    $state['network'] = $network;
    foreach ($state['sites'] as &$site) {
        $site['plugins'] = array_map(static fn(string $path): string => $path === $from ? $to : $path, $site['plugins']);
    }
    unset($site);
    return $state;
}

function save_activation(array $before, array $after): void {
    if ($before['network'] !== $after['network']) {
        update_site_option('active_sitewide_plugins', $after['network']);
    }
    foreach ($after['sites'] as $id => $site) {
        if ($before['sites'][$id]['plugins'] === $site['plugins']) {
            continue;
        }
        switch_to_blog((int) $id);
        update_option('active_plugins', $site['plugins']);
        restore_current_blog();
    }
    wp_clean_plugins_cache();
    guard(activation() === $after, 'Activation or settings do not match the expected data.');
}

guard(rtrim(home_url('/'), '/') === rtrim($site_url, '/') && is_multisite(), 'Unexpected WordPress site.');
if ($mode === 'verify-site') {
    $plugin = get_plugin_data(WP_PLUGIN_DIR . '/' . NEW_PLUGIN, false, false);
    guard($plugin['Name'] === 'SEO Control' && $plugin['Version'] === '1.4.1', 'Unexpected plugin version.');
    guard(!is_plugin_active(OLD_PLUGIN), 'A legacy activation still exists.');
    $active = is_plugin_active(NEW_PLUGIN);
    if ($active) {
        guard(defined('SITEMAP_CONTROL_FILE') && SITEMAP_CONTROL_FILE === WP_PLUGIN_DIR . '/' . NEW_PLUGIN, 'WordPress loaded a different entry point.');
        if (class_exists('WooCommerce')) {
            $schema = apply_filters('woocommerce_rest_product_schema', []);
            foreach (['seo_title', 'meta_description'] as $field) {
                guard(($schema[$field]['type'] ?? '') === 'string', "Missing WooCommerce field $field.");
            }
        }
    }
    printf("%s SEO Control 1.4.1 is %s.\n", $site_url, $active ? 'active' : 'inactive');
    exit;
}

guard(get_current_blog_id() === (int) get_main_site_id(), 'Run activation changes from the network main site.');
$current = activation();
if ($mode === 'snapshot') {
    echo wp_json_encode($current, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), "\n";
    exit;
}
if ($mode === 'purge') {
    wp_clean_plugins_cache();
    if (class_exists('MutisiteShop\\PageCache\\Page_Cache')) {
        $status = \MutisiteShop\PageCache\Page_Cache::instance()->purge(
            is_plugin_active_for_network(NEW_PLUGIN) || is_plugin_active_for_network(OLD_PLUGIN),
            'SEO Control plugin path migration'
        );
        guard(!is_wp_error($status), 'Page Cache purge failed.');
    }
    exit;
}

$before = json_decode(file_get_contents($argv[3]), true, 512, JSON_THROW_ON_ERROR);
$after = replace_path($before, OLD_PLUGIN, NEW_PLUGIN);
switch ($mode) {
    case 'apply':
        guard($current === $before, 'Live settings differ from the pre-migration snapshot.');
        guard($before !== $after && replace_path($before, NEW_PLUGIN, OLD_PLUGIN) === $before, 'Expected only the legacy plugin to be active.');
        guard(defined('SITEMAP_CONTROL_FILE') && SITEMAP_CONTROL_FILE === WP_PLUGIN_DIR . '/' . NEW_PLUGIN, 'The new release has not loaded through the transition file.');
        save_activation($current, $after);
        break;
    case 'rollback':
        save_activation($current, replace_path($current, NEW_PLUGIN, OLD_PLUGIN));
        break;
    case 'verify':
        guard($current === $after, 'Final plugin activation or site settings differ from the migration plan.');
        break;
    default:
        throw new RuntimeException('Unexpected mode.');
}
