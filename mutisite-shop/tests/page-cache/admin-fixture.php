<?php
/** Disposable local administrators for native admin POST and layout verification. */
require '/var/www/html/wp-load.php';
if (PHP_SAPI !== 'cli' || wp_get_environment_type() !== 'local' || home_url() !== 'http://www.brandx.local') { throw new RuntimeException('Local A CLI only.'); }
add_filter('pre_wp_mail', '__return_false');
$key = 'pcp_admin_qa_fixture'; $fixture = get_site_option($key); $mode = $argv[1] ?? 'prepare';
if ($mode === 'cleanup') {
    if (!$fixture) { echo "No fixture.\n"; exit; }
    $old = $fixture['rules'];
    $old === null ? delete_option('pcp_cookie_bypass_rules') : update_option('pcp_cookie_bypass_rules', $old, false);
    require_once ABSPATH . 'wp-admin/includes/user.php'; require_once ABSPATH . 'wp-admin/includes/ms.php';
    foreach ($fixture['users'] as $id) { wpmu_delete_user((int)$id); }
    delete_site_option($key); @unlink('/tmp/pcp-admin.json'); @unlink('/tmp/pcp-subscriber.json');
    echo "Temporary users and custom rules removed.\n"; exit;
}
if ($fixture) { throw new RuntimeException('Clean previous fixture first.'); }
$fixture = ['users' => [], 'rules' => get_option('pcp_cookie_bypass_rules', null)];
update_site_option($key, $fixture);
foreach (['administrator' => 'admin', 'subscriber' => 'subscriber'] as $role => $kind) {
    $login = 'pcp-' . $kind . '-' . strtolower(wp_generate_password(8, false)); $password = wp_generate_password(28, true, false);
    $id = wp_insert_user(['user_login' => $login, 'user_pass' => $password, 'user_email' => $login . '@example.invalid', 'role' => $role]);
    if (is_wp_error($id)) { throw new RuntimeException($id->get_error_message()); }
    $fixture['users'][] = $id; update_site_option($key, $fixture);
    $path = '/tmp/pcp-' . $kind . '.json'; file_put_contents($path, wp_json_encode(['login' => $login, 'password' => $password])); chmod($path, 0600);
}
echo "Local admin/subscriber fixture prepared.\n";
