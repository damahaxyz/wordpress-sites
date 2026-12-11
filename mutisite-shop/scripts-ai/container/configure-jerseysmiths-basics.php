<?php
/**
 * Apply confirmed basic WordPress, WooCommerce, and SEO Control settings
 * strictly to Store C (blog_id=3, https://www.jerseysmiths.com).
 *
 * Does NOT touch: email sender address, SMTP, shipping, coupons/promotions,
 * payments, taxes, or Store A / Store B.
 */

if (!defined('WP_CLI') || !WP_CLI) {
    exit("Run via WP-CLI.\n");
}

if (get_current_blog_id() !== 3 || untrailingslashit(home_url()) !== 'https://www.jerseysmiths.com') {
    WP_CLI::error('Refusing to run outside Store C (blog_id=3, https://www.jerseysmiths.com).');
}

// Snapshot Store A & B blogname + blog_public to prove strict isolation
$other_before = [];
foreach ([1, 2] as $sid) {
    switch_to_blog($sid);
    $other_before[$sid] = [
        'blogname' => get_option('blogname'),
        'blog_public' => get_option('blog_public'),
        'timezone_string' => get_option('timezone_string'),
    ];
    restore_current_blog();
}

// 1. WordPress core basic settings
update_option('blogname', 'JerseySmiths');
update_option('blogdescription', '2026 World Cup & Club Soccer Jerseys');
update_option('timezone_string', 'America/New_York');
update_option('gmt_offset', '');
update_option('start_of_week', '0');
update_option('default_comment_status', 'closed');
update_option('default_ping_status', 'closed');
update_option('blog_public', '0');

// 2. WooCommerce basic settings (excluding shipping, coupons, payments, taxes, sender email address)
update_option('woocommerce_default_country', 'US:NY');
update_option('woocommerce_email_from_name', 'JerseySmiths');

// 3. SEO Control settings (preserving any existing keys while enabling category SEO & home SEO)
$existing_seo = get_option('sitemap_control_settings');
if (!is_array($existing_seo)) {
    $existing_seo = [];
}
$new_seo = array_merge($existing_seo, [
    'enabled'               => true,
    'auto_woocommerce'      => true,
    'manual_ids'            => $existing_seo['manual_ids'] ?? [],
    'excluded_post_types'   => $existing_seo['excluded_post_types'] ?? [],
    'excluded_taxonomies'   => $existing_seo['excluded_taxonomies'] ?? [],
    'include_authors'       => false,
    'manual_noindex'        => $existing_seo['manual_noindex'] ?? false,
    'featured_urls'         => $existing_seo['featured_urls'] ?? [],
    'product_category_seo'  => true,
    'home_seo_title'        => 'JerseySmiths — 2026 World Cup & Club Soccer Jerseys',
    'home_meta_description' => 'Match-ready 2026 World Cup national team and club soccer jerseys in fan and player versions, youth kits, training wear, and custom back prints.',
]);
update_option('sitemap_control_settings', $new_seo);
do_action('sitemap_control_settings_updated', get_current_blog_id());

// 4. Trash default demo content (Hello world! & Sample Page) safely by slug check
$trashed = [];
$hello = get_post(1);
if ($hello && $hello->post_type === 'post' && $hello->post_name === 'hello-world' && $hello->post_status !== 'trash') {
    wp_trash_post(1);
    $trashed[] = 'post#1 (hello-world)';
}
$sample = get_post(2);
if ($sample && $sample->post_type === 'page' && $sample->post_name === 'sample-page' && $sample->post_status !== 'trash') {
    wp_trash_post(2);
    $trashed[] = 'page#2 (sample-page)';
}

// Verify Store A & B untouched
foreach ($other_before as $sid => $snap) {
    switch_to_blog($sid);
    $after = [
        'blogname' => get_option('blogname'),
        'blog_public' => get_option('blog_public'),
        'timezone_string' => get_option('timezone_string'),
    ];
    restore_current_blog();
    if ($after !== $snap) {
        WP_CLI::error('Store isolation check failed for site ' . $sid);
    }
}

// Print final verified state
$verify_keys = [
    'blogname',
    'blogdescription',
    'timezone_string',
    'gmt_offset',
    'start_of_week',
    'default_comment_status',
    'default_ping_status',
    'blog_public',
    'woocommerce_default_country',
    'woocommerce_email_from_name',
    'woocommerce_email_from_address',
    'sitemap_control_settings',
];
foreach ($verify_keys as $k) {
    $v = get_option($k);
    WP_CLI::log($k . ' => ' . (is_array($v) ? wp_json_encode($v) : var_export($v, true)));
}
WP_CLI::log('trashed_demo => ' . ($trashed ? implode(', ', $trashed) : 'none'));
WP_CLI::success('Store C (www.jerseysmiths.com) basic settings updated and verified. Store A/B unchanged.');
