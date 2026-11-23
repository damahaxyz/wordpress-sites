<?php
require '/var/www/html/wp-load.php';
if (PHP_SAPI !== 'cli' || wp_get_environment_type() !== 'local') { throw new RuntimeException('Local CLI only.'); }
set_exception_handler(static function (Throwable $e): void { fwrite(STDERR, $e->getMessage() . "\n"); exit(1); });
use SitemapControl\Settings;
use SitemapControl\Featured_URLs;
use SitemapControl\Featured_Provider;
$f = get_site_option('sitemap_control_qa_fixture');
if (!$f) { throw new RuntimeException('Fixture is required.'); }
$checks = []; $ok = static function ($value, $label) use (&$checks) { if (!$value) { throw new RuntimeException($label); } $checks[] = $label; };
$prior = get_option(Settings::OPTION, null);
$settings = Settings::defaults(); $host = home_url('/');
try {
    $old = $settings; unset($old['featured_urls']); update_option(Settings::OPTION, $old);
    $ok(Settings::get()['featured_urls'] === [] && Settings::get()['auto_woocommerce'], '1.0 settings migrate with empty whitelist');
    $r = Featured_URLs::normalize("/shop/?cv_filter[audience][]=kids#hv-catalog-products\n" . home_url('/shop/?cv_filter%5Baudience%5D%5B0%5D=kids#other'), $settings);
    $ok(count($r['urls']) === 1 && $r['duplicates'] === 1, 'Relative/absolute and equivalent array syntax deduplicated');
    $ok(!str_contains($r['urls'][0], '#') && str_contains($r['urls'][0], 'kids'), 'Fragment removed, filter retained');
    $r = Featured_URLs::normalize([home_url('/shop/?b=2&a=1'), home_url('/shop/?a=1&b=2')], $settings);
    $ok(count($r['urls']) === 1, 'Query order normalized without losing values');
    $r = Featured_URLs::normalize(['/shop/?a=1&amp;b=2', '/shop/?a=1&b=2'], $settings);
    $ok(count($r['urls']) === 1, 'Pasted XML ampersands normalized');
    $r = Featured_URLs::normalize(['/bad%GG/', '/bad<script>/'], $settings);
    $ok($r['invalid'] === 2 && !$r['urls'], 'Malformed and unsafe path characters rejected');
    $r = Featured_URLs::normalize(['/shop/?cv_filter[audience][]=men&cv_filter[audience][]=kids', '/shop/?cv_filter[audience][]=kids&cv_filter[audience][]=men'], $settings);
    $ok(count($r['urls']) === 1, 'Filter value sets deduplicated independently of order');
    foreach (['https://evil.example/shop/', '//evil.example/shop/', 'javascript:alert(1)', home_url('/shop/?key=wc_order_secret'), home_url('/shop/?_wpnonce=secret'), home_url('/shop/?add-to-cart=12'), home_url('/shop/?email=private@example.invalid'), home_url('/?sitemap=index'), home_url('/wp-json/'), admin_url(), site_url('wp-login.php'), home_url('/shop/../wp-admin/'), home_url('/shop/%2e%2e/wp-admin/'), home_url('/shop/%2fwp-admin'), home_url('/shop/?x=%0aInjected'), home_url('/shop/?x=%GG')] as $url) {
        $r = Featured_URLs::normalize([$url], $settings); $ok(!$r['urls'] && $r['invalid'] === 1, 'Invalid/sensitive route rejected: ' . parse_url($url, PHP_URL_PATH));
    }
    foreach (Settings::automatic_pages() as $id) {
        $r = Featured_URLs::normalize([get_permalink($id), trailingslashit(get_permalink($id)) . 'orders/'], $settings);
        $ok(!$r['urls'], 'Utility page and endpoints blocked: ' . $id);
    }
    $settings['manual_ids'] = [$f['sites'][0]['posts']['manual-page']];
    $r = Featured_URLs::normalize([get_permalink($settings['manual_ids'][0]) . '?x=1'], $settings);
    $ok(!$r['urls'], 'Manual exclusions take priority over whitelist');
    $settings['manual_ids'] = [];
    $settings['featured_urls'] = [home_url('/shop/?cv_filter[audience][]=kids'), home_url('/shop/?cv_filter[audience][]=men'), home_url('/shop/?cv_filter[edition][]=icon-edition')];
    update_option(Settings::OPTION, $settings);
    $provider = new Featured_Provider();
    $ok(count($provider->get_url_list(1)) === 3 && $provider->get_max_num_pages() === 1, 'Native provider emits whitelist URLs');
    $ok(array_keys($provider->get_url_list(1)[0]) === ['loc'], 'No fabricated lastmod or metadata');
    $max = static fn() => 2; add_filter('wp_sitemaps_max_urls', $max);
    $ok($provider->get_max_num_pages() === 2 && count($provider->get_url_list(1)) === 2 && count($provider->get_url_list(2)) === 1, 'Native sitemap page size and count respected');
    $ok($provider->get_url_list(3) === [] && $provider->get_url_list(0) === [] && $provider->get_url_list(1, 'unknown') === [], 'Out-of-range and invalid subtype empty');
    remove_filter('wp_sitemaps_max_urls', $max);
    $old_cart = wc_get_page_id('cart'); update_option('woocommerce_cart_page_id', wc_get_page_id('shop'));
    $ok($provider->get_url_list(1) === [], 'Runtime page reassignment overrides saved URLs');
    update_option('woocommerce_cart_page_id', $old_cart);
    switch_to_blog(2);
    $ok((new Featured_Provider())->get_url_list(1) === [], 'No whitelist leakage to another site');
    $b = Settings::defaults(); $b['featured_urls'] = [home_url('/shop/?segment=local-b')]; update_option(Settings::OPTION, $b);
    $ok(str_starts_with((new Featured_Provider())->get_url_list(1)[0]['loc'], home_url('/')), 'B provider uses B host');
    restore_current_blog();
    $ok(count($provider->get_url_list(1)) === 3, 'A whitelist remains independent');
    $settings['enabled'] = false; update_option(Settings::OPTION, $settings);
    $ok($provider->get_url_list(1) === [] && $provider->get_max_num_pages() === 0, 'Pause hides featured sitemap');
    $subsite = static fn($url) => preg_replace('~^http://www\.brandx\.local~', 'http://www.brandx.local/subsite', $url); add_filter('home_url', $subsite);
    $r = Featured_URLs::normalize(['http://www.brandx.local/other/shop/', 'http://www.brandx.local/subsite/shop/?x=1'], Settings::defaults());
    $ok(count($r['urls']) === 1 && $r['invalid'] === 1, 'Subdirectory multisite boundaries enforced');
    remove_filter('home_url', $subsite);
    $original = get_option('permalink_structure'); global $wp_rewrite;
    $wp_rewrite->set_permalink_structure('');
    try {
        $cart = wc_get_page_id('cart');
        $r = Featured_URLs::normalize([get_permalink($cart), home_url('/?page_id=' . $cart . '&x=1'), home_url('/shop/?cv_filter[audience][]=kids')], Settings::defaults());
        $ok(count($r['urls']) === 1 && $r['invalid'] === 2, 'Plain-permalink utility pages also blocked');
        $ok(str_contains(get_sitemap_url('scfeatured'), 'sitemap=scfeatured'), 'Plain-permalink sitemap URL uses core API');
    } finally { $wp_rewrite->set_permalink_structure($original); }
    echo json_encode(['passed' => count($checks), 'checks' => $checks], JSON_PRETTY_PRINT);
} finally {
    $prior === null ? delete_option(Settings::OPTION) : update_option(Settings::OPTION, $prior);
    switch_to_blog(2); delete_option(Settings::OPTION); restore_current_blog();
}
