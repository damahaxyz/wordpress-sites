<?php
/** Production read-only snapshot / v2 policy check; CLI only. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { throw new RuntimeException('CLI only.'); }
require '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
if (home_url() !== 'https://www.courtvoro.com' || get_current_blog_id() !== 1) { throw new RuntimeException('Wrong target.'); }
$mode = $argv[1] ?? 'state';
if ($mode === 'check') {
    if (get_plugin_data(WP_PLUGIN_DIR . '/page-cache-plugin/page-cache-plugin.php', false, false)['Version'] !== '1.1.0') { throw new RuntimeException('Wrong version.'); }
    $_COOKIE = ['_ga' => 'qa', 'unlisted' => 'qa']; $_SERVER['HTTP_COOKIE'] = '_ga=qa; unlisted=qa';
    if (\MutisiteShop\PageCache\Page_Cache::has_private_cookies()) { throw new RuntimeException('Public cookies blocked.'); }
    foreach (['wordpress_logged_in_qa', 'wp_woocommerce_session_qa', 'wp-postpass_qa', 'comment_author_email_qa', 'PHPSESSID', 'client_currency', 'aelia_tax_exempt'] as $name) {
        $_SERVER['HTTP_COOKIE'] = '_ga=qa; ' . $name . '=qa';
        if (!\MutisiteShop\PageCache\Page_Cache::has_private_cookies()) { throw new RuntimeException('Private cookie accepted: ' . $name); }
    }
    foreach (get_sites(['number' => 0]) as $site) {
        switch_to_blog($site->blog_id);
        $state = json_decode(file_get_contents(\MutisiteShop\PageCache\Page_Cache::state_dir() . '/site-' . $site->blog_id . '.json'), true, 512, JSON_THROW_ON_ERROR);
        if ($state['version'] !== 2 || $state['cookie_rules'] !== \MutisiteShop\PageCache\Cookie_Policy::rules()) { throw new RuntimeException('Published policy mismatch.'); }
        restore_current_blog();
    }
    echo "PHP public/private checks and every site's v2 policy passed.\n"; exit;
}
if ($mode !== 'state') { throw new RuntimeException('Unknown mode.'); }
$sites = [];
foreach (get_sites(['number' => 0]) as $site) {
    switch_to_blog($site->blog_id); $options = [];
    foreach (['active_plugins', 'stylesheet', 'template', 'blog_public', 'woocommerce_coming_soon', 'woocommerce_store_pages_only', 'woocommerce_default_customer_address', 'woocommerce_currency', 'woocommerce_shop_page_id', 'woocommerce_cart_page_id', 'woocommerce_checkout_page_id', 'woocommerce_myaccount_page_id', 'pcp_site_enabled', 'pcp_cookie_bypass_rules', 'sitemap_control_settings', 'sa_aacscwc_auto_apply_coupons', 'woocommerce_google_analytics_settings'] as $key) { $options[$key] = get_option($key, null); }
    $sites[] = ['id' => (int)$site->blog_id, 'url' => home_url(), 'options' => $options, 'theme_version' => wp_get_theme()->get('Version')]; restore_current_blog();
}
$products = get_posts(['post_type' => 'product', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids']);
$terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => true, 'number' => 1]);
$samples = [home_url('/'), wc_get_page_permalink('shop')];
if ($products) { $samples[] = get_permalink($products[0]); }
if (!is_wp_error($terms) && $terms) { $samples[] = get_term_link($terms[0]); }
echo wp_json_encode(['global_cache' => getenv('PAGE_CACHE_ENABLED'), 'network_plugins' => get_site_option('active_sitewide_plugins'), 'sites' => $sites, 'samples' => $samples], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
