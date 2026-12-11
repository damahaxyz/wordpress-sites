<?php
/** A-only 1.1.0 upgrade helper; no HTTP entry point. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { throw new RuntimeException('CLI only.'); }
require '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
if (get_current_blog_id() !== 1 || home_url() !== 'https://www.courtvoro.com') { throw new RuntimeException('Unexpected production target.'); }
if (!is_plugin_active('sitemap-control/sitemap-control.php') || is_plugin_active_for_network('sitemap-control/sitemap-control.php')) { throw new RuntimeException('Unexpected plugin activation.'); }
$info = get_plugin_data(WP_PLUGIN_DIR . '/sitemap-control/sitemap-control.php', false, false);
if ($info['Version'] !== '1.1.0') { throw new RuntimeException('Version mismatch.'); }
$mode = $argv[1] ?? '';
$input = json_decode(file_get_contents($argv[2]), true, 512, JSON_THROW_ON_ERROR);
$expected = array_column($input, 'url');
if (count($expected) !== 16 || !function_exists('courtvoro_footer_links')) { throw new RuntimeException('Unexpected footer link fixture.'); }
$actual = array_merge(courtvoro_footer_links('audience'), courtvoro_footer_links('edition'));
if ($expected !== array_column($actual, 'url')) { throw new RuntimeException('Footer links changed since review.'); }
$settings = \SitemapControl\Settings::get();
$normalized = \SitemapControl\Featured_URLs::normalize($expected, $settings);
if ($normalized['invalid'] || $normalized['duplicates'] || count($normalized['urls']) !== 16) { throw new RuntimeException('Footer URLs failed validation.'); }
if ($mode === 'apply') {
    $raw = get_option(\SitemapControl\Settings::OPTION, []);
    if (!is_array($raw) || !$settings['enabled']) { throw new RuntimeException('Review current settings before upgrading.'); }
    $all = \SitemapControl\Featured_URLs::normalize(array_merge($settings['featured_urls'], $normalized['urls']), $settings);
    if ($all['invalid']) { throw new RuntimeException('Existing whitelist validation failed.'); }
    $raw['featured_urls'] = $all['urls'];
    update_option(\SitemapControl\Settings::OPTION, $raw);
    wp_clean_plugins_cache(false);
} elseif ($mode !== 'verify') { throw new RuntimeException('Unknown mode.'); }
$settings = \SitemapControl\Settings::get();
foreach ($normalized['urls'] as $url) {
    if (!in_array($url, $settings['featured_urls'], true)) { throw new RuntimeException('Missing footer URL.'); }
}
$provider = wp_sitemaps_get_server()->registry->get_provider('scfeatured');
if (!$provider || array_column($provider->get_url_list(1), 'loc') !== $settings['featured_urls']) { throw new RuntimeException('Provider mismatch.'); }
$pages = array_column((new WP_Sitemaps_Posts())->get_url_list(1, 'page'), 'loc');
foreach (['cart', 'checkout', 'myaccount'] as $name) {
    if (in_array(get_permalink(wc_get_page_id($name)), $pages, true)) { throw new RuntimeException('Utility page in sitemap.'); }
}
if (!in_array(get_permalink(wc_get_page_id('shop')), $pages, true)) { throw new RuntimeException('Shop missing.'); }
echo wp_json_encode(['version' => $info['Version'], 'wp' => get_bloginfo('version'), 'wc' => WC_VERSION, 'settings' => $settings, 'page_urls' => $pages, 'featured_sitemap' => get_sitemap_url('scfeatured'), 'footer_count' => count($normalized['urls']), 'passed' => true], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
