<?php
/** Read-only production snapshot / cookie-policy check for the 1.0.1 release. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { throw new RuntimeException('CLI only.'); }
require '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
if (home_url() !== 'https://www.courtvoro.com' || get_current_blog_id() !== 1) { throw new RuntimeException('Wrong target.'); }
$mode = $argv[1] ?? 'state';
if ($mode === 'check') {
    if (get_plugin_data(WP_PLUGIN_DIR . '/page-cache-plugin/page-cache-plugin.php', false, false)['Version'] !== '1.0.1') { throw new RuntimeException('Wrong version.'); }
    $_COOKIE = [];
    foreach (['sbjs_current', 'sbjs_current_add', 'sbjs_first', 'sbjs_first_add', 'sbjs_migrations', 'sbjs_session', 'sbjs_udata'] as $name) { $_COOKIE[$name] = 'qa'; }
    $_SERVER['HTTP_COOKIE'] = implode('; ', array_map(static fn($name) => $name . '=qa', array_keys($_COOKIE)));
    if (\MutisiteShop\PageCache\Page_Cache::has_private_cookies()) { throw new RuntimeException('Tracking cookies blocked.'); }
    $_COOKIE['wp_woocommerce_session_test'] = 'qa';
    if (!\MutisiteShop\PageCache\Page_Cache::has_private_cookies()) { throw new RuntimeException('Private cookie accepted.'); }
    echo "PHP tracking/private cookie checks passed.\n";
    exit;
}
if ($mode !== 'state') { throw new RuntimeException('Unknown mode.'); }
$sites = [];
foreach (get_sites(['number' => 0]) as $site) {
    switch_to_blog($site->blog_id);
    $options = [];
    foreach (['active_plugins', 'stylesheet', 'template', 'blog_public', 'woocommerce_coming_soon', 'woocommerce_store_pages_only', 'woocommerce_default_customer_address', 'woocommerce_currency', 'woocommerce_shop_page_id', 'woocommerce_cart_page_id', 'woocommerce_checkout_page_id', 'woocommerce_myaccount_page_id', 'pcp_site_enabled', 'sitemap_control_settings', 'sa_aacscwc_auto_apply_coupons'] as $key) { $options[$key] = get_option($key, null); }
    $sites[] = ['id' => (int)$site->blog_id, 'url' => home_url(), 'options' => $options, 'theme_version' => wp_get_theme()->get('Version')];
    restore_current_blog();
}
$product = get_posts(['post_type' => 'product', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids']);
$terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => true, 'number' => 1]);
$samples = [home_url('/'), wc_get_page_permalink('shop')];
if ($product) { $samples[] = get_permalink($product[0]); }
if (!is_wp_error($terms) && $terms) { $samples[] = get_term_link($terms[0]); }
echo wp_json_encode(['global_cache' => getenv('PAGE_CACHE_ENABLED'), 'network_plugins' => get_site_option('active_sitewide_plugins'), 'sites' => $sites, 'samples' => $samples], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
