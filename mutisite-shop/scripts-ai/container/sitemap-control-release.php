<?php
/** Production release helper: state, apply, verify and rollback only. */
declare(strict_types=1);
require '/var/www/html/wp-load.php';
if (PHP_SAPI !== 'cli') { throw new RuntimeException('CLI only.'); }
require_once ABSPATH . 'wp-admin/includes/plugin.php';
$new = 'sitemap-control/sitemap-control.php';
$old = 'store-policy-visibility/store-policy-visibility.php';
$mode = $argv[1] ?? 'state';
if ($mode === 'state') {
    $sites = [];
    foreach (get_sites(['number' => 0]) as $site) {
        switch_to_blog($site->blog_id);
        $options = [];
        foreach (['active_plugins', 'sitemap_control_settings', 'stylesheet', 'template', 'woocommerce_coming_soon', 'woocommerce_store_pages_only', 'blog_public', 'woocommerce_shop_page_id', 'woocommerce_cart_page_id', 'woocommerce_checkout_page_id', 'woocommerce_myaccount_page_id', 'wp_page_for_privacy_policy', 'woocommerce_terms_page_id', 'woocommerce_currency', 'sa_aacscwc_auto_apply_coupons'] as $name) { $options[$name] = get_option($name, null); }
        $policies = [];
        foreach (['wp_page_for_privacy_policy', 'woocommerce_terms_page_id'] as $name) {
            $post = get_post((int) get_option($name));
            $policies[$name] = $post ? ['id' => $post->ID, 'status' => $post->post_status, 'content_sha256' => hash('sha256', $post->post_content), 'url' => get_permalink($post)] : null;
        }
        $sites[] = ['id' => (int) $site->blog_id, 'url' => home_url(), 'options' => $options, 'policies' => $policies, 'theme_version' => wp_get_theme()->get('Version')];
        restore_current_blog();
    }
    echo json_encode(['network_plugins' => get_site_option('active_sitewide_plugins', []), 'sites' => $sites], JSON_THROW_ON_ERROR);
    exit;
}
if (get_current_blog_id() !== 1 || home_url() !== 'https://www.courtvoro.com') { throw new RuntimeException('Unexpected production target.'); }
if ($mode === 'apply') {
    if (get_option('woocommerce_coming_soon') !== 'no') { throw new RuntimeException('Target store is not live.'); }
    if (is_plugin_active_for_network($old) || is_plugin_active_for_network($new)) { throw new RuntimeException('Unexpected network activation.'); }
    foreach (get_sites(['number' => 0, 'site__not_in' => [1]]) as $site) {
        switch_to_blog($site->blog_id);
        $unexpected = is_plugin_active($old) || is_plugin_active($new);
        restore_current_blog();
        if ($unexpected) { throw new RuntimeException('Other store uses a release plugin.'); }
    }
    if (get_option('sitemap_control_settings', null) !== null) { throw new RuntimeException('Existing Sitemap Control settings require review.'); }
    $result = activate_plugin($new, '', false, true);
    if (is_wp_error($result)) { throw new RuntimeException($result->get_error_message()); }
    deactivate_plugins($old, true, false);
    echo "Sitemap Control activated only on A; Store Policy Visibility deactivated.\n";
    exit;
}
if ($mode === 'verify') {
    if (!is_plugin_active($new) || is_plugin_active($old) || is_plugin_active_for_network($new)) { throw new RuntimeException('Plugin activation mismatch.'); }
    $info = get_plugin_data(WP_PLUGIN_DIR . '/' . $new, false, false);
    if ($info['Version'] !== '1.0.0' || !class_exists('SitemapControl\\Settings')) { throw new RuntimeException('Release version mismatch.'); }
    if (\SitemapControl\Settings::get() !== \SitemapControl\Settings::defaults()) { throw new RuntimeException('Unexpected non-default settings.'); }
    $pages = array_column((new WP_Sitemaps_Posts())->get_url_list(1, 'page'), 'loc');
    foreach (['cart', 'checkout', 'myaccount'] as $name) { if (in_array(get_permalink(wc_get_page_id($name)), $pages, true)) { throw new RuntimeException('Utility page remains in sitemap.'); } }
    foreach (['shop'] as $name) { if (!in_array(get_permalink(wc_get_page_id($name)), $pages, true)) { throw new RuntimeException('Shop missing from sitemap.'); } }
    echo json_encode(['wp' => get_bloginfo('version'), 'wc' => WC_VERSION, 'version' => $info['Version'], 'settings' => \SitemapControl\Settings::get(), 'page_urls' => $pages, 'policy_plugin_active' => false], JSON_THROW_ON_ERROR);
    exit;
}
if ($mode === 'rollback') {
    $before = json_decode(file_get_contents($argv[2]), true, 512, JSON_THROW_ON_ERROR);
    $a = array_values(array_filter($before['sites'], static fn($site) => $site['id'] === 1))[0];
    update_option('active_plugins', $a['options']['active_plugins']);
    $settings = $a['options']['sitemap_control_settings'];
    $settings === null ? delete_option('sitemap_control_settings') : update_option('sitemap_control_settings', $settings);
    if (class_exists('MutisiteShop\\PageCache\\Page_Cache')) { \MutisiteShop\PageCache\Page_Cache::instance()->purge(false, 'Sitemap Control release rollback'); }
    echo "Original A plugin state restored.\n";
    exit;
}
throw new RuntimeException('Unknown release mode.');
