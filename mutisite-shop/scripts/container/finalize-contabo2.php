<?php
// One-time finalization of the imported local snapshot. Run only on contabo2.
$expected = [1 => 'https://a.animecats.online', 2 => 'https://b.animecats.online', 3 => 'https://c.animecats.online'];
if (getenv('NETWORK_URL') !== $expected[1] || wp_get_environment_type() !== 'production') {
    WP_CLI::error('This migration is only for the contabo2 production network.');
}
foreach ($expected as $id => $url) {
    $site = get_site($id);
    if (!$site || $site->domain !== wp_parse_url($url, PHP_URL_HOST) || $site->path !== '/') {
        WP_CLI::error('Migrate all site domains before finalizing production.');
    }
}
$user = get_user_by('login', getenv('WP_ADMIN_USER'));
if (!$user || !is_super_admin($user->ID)) {
    WP_CLI::error('Expected network administrator is missing.');
}
$email = getenv('WP_ADMIN_EMAIL');
$password = getenv('WP_ADMIN_PASSWORD');
if (!is_email($email) || strlen($password ?: '') < 20) {
    WP_CLI::error('Set the production email and a strong administrator password first.');
}
// Migration changes are administrative; do not send automatic change notices.
add_filter('pre_wp_mail', '__return_true');
add_filter('send_email_change_email', '__return_false');
$result = wp_update_user(['ID' => $user->ID, 'user_email' => $email]);
if (is_wp_error($result)) { WP_CLI::error($result->get_error_message()); }
wp_set_password($password, $user->ID);
update_network_option(1, 'admin_email', $email);
foreach ($expected as $id => $url) {
    switch_to_blog($id);
    update_option('home', $url);
    update_option('siteurl', $url);
    update_option('admin_email', $email);
    delete_option('new_admin_email');
    flush_rewrite_rules(false);
    restore_current_blog();
}
wp_cache_flush();
WP_CLI::success('Production domains, administrator email and independent password configured.');
