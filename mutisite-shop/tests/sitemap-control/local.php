<?php
/** Real WordPress/WooCommerce integration fixture and checks. CLI and local only. */
require '/var/www/html/wp-load.php';
if (PHP_SAPI !== 'cli' || wp_get_environment_type() !== 'local') { throw new RuntimeException('Local CLI only.'); }
set_exception_handler(static function (Throwable $error): void { fwrite(STDERR, $error->getMessage() . "\n"); exit(1); });
require_once ABSPATH . 'wp-admin/includes/plugin.php';
$key = 'sitemap_control_qa_fixture';
$f = get_site_option($key);
$mode = $argv[1] ?? 'check';
$plugin = 'sitemap-control/sitemap-control.php';
$save = static function () use ($key, &$f) { update_site_option($key, $f); };
if ($mode === 'cleanup') {
    if (!$f) { echo "No fixture.\n"; exit; }
    foreach ($f['sites'] as $site) {
        switch_to_blog($site['id']);
        foreach ($site['posts'] as $id) { wp_delete_post($id, true); }
        foreach ($site['prior'] as $name => $value) { $value === null ? delete_option($name) : update_option($name, $value); }
        restore_current_blog();
    }
    require_once ABSPATH . 'wp-admin/includes/user.php';
    require_once ABSPATH . 'wp-admin/includes/ms.php';
    foreach ($f['users'] as $id) { wpmu_delete_user($id); }
    if (!$f['network_active']) { deactivate_plugins($plugin, true, true); }
    delete_site_option($key);
    @unlink('/tmp/sc-qa-login.json');
    @unlink('/tmp/sc-qa-subscriber.json');
    echo "Fixture removed; original site options and network activation restored.\n"; exit;
}
if ($mode === 'security') {
    if (!$f || username_exists('sitemap-control-subscriber')) { throw new RuntimeException('Missing fixture or subscriber already exists.'); }
    $password = wp_generate_password(25, true, false);
    $id = wp_insert_user(['user_login' => 'sitemap-control-subscriber', 'user_pass' => $password, 'user_email' => 'sitemap-control-subscriber@example.invalid', 'role' => 'subscriber']);
    if (is_wp_error($id)) { throw new RuntimeException($id->get_error_message()); }
    $f['users'][] = $id; $save();
    file_put_contents('/tmp/sc-qa-subscriber.json', json_encode(['login' => 'sitemap-control-subscriber', 'password' => $password])); chmod('/tmp/sc-qa-subscriber.json', 0600);
    echo "Temporary low-privilege account created.\n"; exit;
}
if ($mode === 'setup') {
    if ($f || username_exists('sitemap-control-qa')) { throw new RuntimeException('Fixture/user already exists.'); }
    $f = ['sites' => [], 'users' => [], 'network_active' => is_plugin_active_for_network($plugin)]; $save();
    if (!$f['network_active']) { $r = activate_plugin($plugin, '', true, true); if (is_wp_error($r)) { throw new RuntimeException($r->get_error_message()); } }
    foreach ([1, 2] as $site_id) {
        switch_to_blog($site_id);
        $s = ['id' => $site_id, 'prior' => [], 'posts' => []];
        foreach (['blog_public', 'woocommerce_coming_soon', 'woocommerce_cart_page_id', \SitemapControl\Settings::OPTION] as $name) { $s['prior'][$name] = get_option($name, null); }
        $f['sites'][] = $s; $index = count($f['sites']) - 1; $save();
        foreach (['manual-page' => 'page', 'other-page' => 'page', 'article' => 'post'] as $slug => $type) {
            $id = wp_insert_post(['post_type' => $type, 'post_status' => 'publish', 'post_title' => 'Sitemap QA ' . $slug, 'post_name' => 'sc-qa-' . $slug, 'post_content' => 'Disposable local sitemap acceptance content.'], true);
            if (is_wp_error($id)) { throw new RuntimeException($id->get_error_message()); }
            $f['sites'][$index]['posts'][$slug] = $id; $save();
        }
        update_option('blog_public', 1); update_option('woocommerce_coming_soon', 'no');
        delete_option(\SitemapControl\Settings::OPTION);
        restore_current_blog();
    }
    $password = wp_generate_password(25, true, false);
    $id = wp_insert_user(['user_login' => 'sitemap-control-qa', 'user_pass' => $password, 'user_email' => 'sitemap-control-qa@example.invalid', 'role' => 'administrator']);
    if (is_wp_error($id)) { throw new RuntimeException($id->get_error_message()); }
    $f['users'][] = $id; $save();
    file_put_contents('/tmp/sc-qa-login.json', json_encode(['login' => 'sitemap-control-qa', 'password' => $password])); chmod('/tmp/sc-qa-login.json', 0600);
    echo json_encode($f); exit;
}
if (!$f) { throw new RuntimeException('Set up the fixture first.'); }
$checks = [];
$ok = static function (bool $condition, string $label) use (&$checks) { if (!$condition) { throw new RuntimeException($label); } $checks[] = $label; };
use SitemapControl\Settings;
use SitemapControl\Plugin;
$one = $f['sites'][0]; $two = $f['sites'][1];
$prior = get_option(Settings::OPTION, null);
try {
    $defaults = Settings::defaults(); update_option(Settings::OPTION, $defaults);
    $auto = array_values(Settings::automatic_pages());
    $ok(count($auto) === 3, 'Automatic WooCommerce pages resolved');
    $ok(!in_array(wc_get_page_id('shop'), Settings::excluded_ids(), true), 'Shop is retained');
    $provider = new WP_Sitemaps_Posts();
    $urls = array_column($provider->get_url_list(1, 'page'), 'loc');
    foreach ($auto as $id) { $ok(!in_array(get_permalink($id), $urls, true), 'Automatic page excluded: ' . $id); }
    $ok(in_array(get_permalink($one['posts']['manual-page']), $urls, true), 'Normal page retained by default');
    $s = Settings::sanitize(array_merge($defaults, ['manual_ids' => '-1, 0, 1.5, ' . $one['posts']['manual-page'] . ', ' . $one['posts']['manual-page'] . ', 99999999', 'excluded_post_types' => ['fake', 'post'], 'excluded_taxonomies' => ['fake', 'product_cat']]));
    $ok($s['manual_ids'] === [$one['posts']['manual-page']], 'Manual IDs validated and deduplicated');
    $ok($s['excluded_post_types'] === ['post'] && $s['excluded_taxonomies'] === ['product_cat'], 'Only known content types/taxonomies accepted');
    update_option(Settings::OPTION, $s);
    $merged = Plugin::posts_query(['post__not_in' => [$one['posts']['other-page']]], 'page');
    $ok(in_array($one['posts']['other-page'], $merged['post__not_in'], true) && in_array($one['posts']['manual-page'], $merged['post__not_in'], true), 'Existing exclusions merged');
    $types = apply_filters('wp_sitemaps_post_types', Settings::post_types()); $ok(!isset($types['post']) && isset($types['page']), 'Content type selection');
    $tax = apply_filters('wp_sitemaps_taxonomies', Settings::taxonomies()); $ok(!isset($tax['product_cat']) && isset($tax['category']), 'Taxonomy selection');
    $ok(Plugin::provider(new WP_Sitemaps_Users(), 'users') instanceof WP_Sitemaps_Users, 'Author maps retained by default');
    $s['include_authors'] = false; update_option(Settings::OPTION, $s);
    $ok(Plugin::provider(new WP_Sitemaps_Users(), 'users') === false, 'Author maps can be excluded');
    $s['manual_ids'][] = $one['posts']['article']; update_option(Settings::OPTION, $s);
    $ok(in_array($one['posts']['article'], Plugin::posts_query([], 'post')['post__not_in'], true), 'Manual article exclusions supported');
    $max = static fn() => 2; add_filter('wp_sitemaps_max_urls', $max);
    $provider = new WP_Sitemaps_Posts(); $max_pages = $provider->get_max_num_pages('page'); $all = [];
    for ($page = 1; $page <= $max_pages; $page++) { $all = array_merge($all, array_column($provider->get_url_list($page, 'page'), 'loc')); }
    $ok(count($all) === count(array_unique($all)), 'Pagination has no duplicate URLs');
    foreach (Settings::excluded_ids() as $id) { $ok(!in_array(get_permalink($id), $all, true), 'Excluded ID absent across all pages: ' . $id); }
    $expected = (new WP_Query(Plugin::posts_query(['post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids'], 'page')))->posts;
    foreach ($expected as $id) { $ok(in_array(get_permalink($id), $all, true), 'Pagination retains allowed page: ' . $id); }
    remove_filter('wp_sitemaps_max_urls', $max);
    $old_cart = wc_get_page_id('cart'); update_option('woocommerce_cart_page_id', $one['posts']['other-page']);
    $ok(in_array($one['posts']['other-page'], Settings::excluded_ids(), true) && !in_array($old_cart, Settings::excluded_ids(), true), 'WooCommerce page reassignment follows automatically');
    update_option('woocommerce_cart_page_id', -1);
    $ok(!in_array(1, Settings::excluded_ids(), true) && !in_array(-1, Settings::excluded_ids(), true), 'Unassigned WooCommerce page does not exclude ID 1');
    update_option('woocommerce_cart_page_id', $old_cart);
    switch_to_blog(2);
    $ok(Settings::get() === Settings::defaults(), 'Other site keeps its independent defaults');
    $ok(!in_array($one['posts']['manual-page'], Settings::excluded_ids(), true), 'Manual IDs do not leak across sites');
    $other = $defaults; $other['enabled'] = false; update_option(Settings::OPTION, $other);
    $ok(Plugin::posts_query([], 'page') === [], 'Per-site pause restores native queries');
    restore_current_blog();
    $ok(Settings::get()['manual_ids'] === $s['manual_ids'], 'Returning to A restores A settings');
    $ok(Settings::get()['enabled'], 'B pause does not disable A');
    $s['enabled'] = false; update_option(Settings::OPTION, $s);
    $ok(Plugin::posts_query(['post__not_in' => [17]], 'page') === ['post__not_in' => [17]], 'Pause preserves third-party query args');
    $ok(Plugin::provider(new WP_Sitemaps_Users(), 'users') instanceof WP_Sitemaps_Users, 'Pause restores author provider');
    $s['enabled'] = true; $s['auto_woocommerce'] = false; update_option(Settings::OPTION, $s);
    $ok(!in_array($old_cart, Settings::excluded_ids(), true), 'Automatic exclusions can be switched off');
    echo json_encode(['passed' => count($checks), 'checks' => $checks], JSON_PRETTY_PRINT);
} finally {
    update_option('woocommerce_cart_page_id', $one['prior']['woocommerce_cart_page_id']);
    $prior === null ? delete_option(Settings::OPTION) : update_option(Settings::OPTION, $prior);
    switch_to_blog(2); delete_option(Settings::OPTION); restore_current_blog();
}
