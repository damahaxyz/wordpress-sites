<?php
// Loaded as a MU plugin only in the disposable HTTP test stack.
if (!defined('ABSPATH') || wp_get_environment_type() !== 'local'
    || !str_ends_with((string) wp_parse_url(home_url(), PHP_URL_HOST), '.test')) {
    return;
}

add_filter('pre_wp_mail', '__return_true');
add_action('woocommerce_api_ipqa_gateway', static function (): void {
    if (($_SERVER['HTTP_X_IPQA_SIGNATURE'] ?? '') === 'test-signature') {
        wp_send_json(['marker' => 'test-gateway']);
    }
    wp_send_json_error(null, 401);
});

add_action('init', static function (): void {
    foreach ([
        'wp_ajax_nopriv_ipqa_dual' => 'guest-ajax',
        'wp_ajax_ipqa_dual' => 'private-ajax',
        'wp_ajax_ipqa_customer' => 'customer-ajax',
        'admin_post_nopriv_ipqa_public' => 'guest-post',
        'admin_post_ipqa_customer' => 'customer-post',
    ] as $hook => $marker) {
        add_action($hook, static function () use ($marker): void {
            wp_send_json(['marker' => $marker]);
        });
    }
});
add_filter('mutisite_admin_ip_frontend_ajax_actions', static function (array $actions): array {
    $actions[] = 'ipqa_customer';
    return $actions;
});
add_filter('mutisite_admin_ip_frontend_post_actions', static function (array $actions): array {
    $actions[] = 'ipqa_customer';
    return $actions;
});

add_action('template_redirect', static function (): void {
    if (!isset($_GET['ipqa_session']) || !is_user_logged_in()) {
        return;
    }
    nocache_headers();
    wp_send_json([
        'rest' => wp_create_nonce('wp_rest'),
        'logout' => html_entity_decode(wp_logout_url(), ENT_QUOTES),
    ]);
}, -100);

if (defined('WP_CLI') && WP_CLI) {
    WP_CLI::add_command('admin-ip-qa seed', static function (): void {
        global $wpdb;
        foreach (get_sites() as $site) {
            switch_to_blog((int) $site->blog_id);
            update_option('woocommerce_coming_soon', 'no');
            update_option('permalink_structure', '/%postname%/');
            flush_rewrite_rules(false);
            restore_current_blog();
        }
        update_option('admin_email_lifespan', time() + DAY_IN_SECONDS);
        $username = 'ipqa-' . bin2hex(random_bytes(5));
        $password = wp_generate_password(28, false);
        $customer = wp_insert_user([
            'user_login' => $username,
            'user_pass' => $password,
            'user_email' => $username . '@example.test',
            'role' => 'customer',
        ]);
        if (is_wp_error($customer)) {
            WP_CLI::error($customer);
        }

        $product = new WC_Product_Simple();
        $product->set_name('QA shirt');
        $product->set_regular_price('15');
        $product->set_status('publish');
        $product->set_virtual(true);
        $productId = $product->save();
        $protectedId = wp_insert_post([
            'post_type' => 'page',
            'post_status' => 'publish',
            'post_title' => 'QA password protected page',
            'post_password' => 'ipqa-content-pass',
            'post_content' => 'IPQA gated content.',
        ]);

        $admin = get_user_by('login', 'admin');
        $app = WP_Application_Passwords::create_new_application_password($admin->ID, ['name' => 'IP QA']);
        if (is_wp_error($app)) {
            WP_CLI::error($app);
        }
        $key = 'ck_' . bin2hex(random_bytes(20));
        $secret = 'cs_' . bin2hex(random_bytes(20));
        $wpdb->insert($wpdb->prefix . 'woocommerce_api_keys', [
            'user_id' => $admin->ID,
            'description' => 'IP QA',
            'permissions' => 'read',
            'consumer_key' => wc_api_hash($key),
            'consumer_secret' => $secret,
            'truncated_key' => substr($key, -7),
        ]);
        WP_CLI::line(wp_json_encode([
            'customer' => $username,
            'customer_password' => $password,
            'admin_password' => getenv('WP_ADMIN_PASSWORD'),
            'product' => $productId,
            'protected_page' => get_permalink($protectedId),
            'app' => $app[0],
            'key' => $key,
            'secret' => $secret,
        ]));
    });
}
