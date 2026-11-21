<?php
/**
 * Plugin Name: Mutisite Admin IP Allowlist
 * Description: Restricts WordPress management requests across the multisite network.
 * Version: 1.0.0
 * Requires PHP: 8.3
 */

namespace Mutisite\AdminIp;

if (!defined('ABSPATH') || !is_multisite()) {
    return;
}

const OPTION = 'mutisite_admin_ip_allowlist';
const PAGE = 'mutisite-admin-ip';
const ACTION = 'mutisite_admin_ip_update';
const STOREFRONT_AJAX = [
    'woocommerce_get_refreshed_fragments',
    'woocommerce_apply_coupon',
    'woocommerce_remove_coupon',
    'woocommerce_update_shipping_method',
    'woocommerce_get_cart_totals',
    'woocommerce_update_order_review',
    'woocommerce_add_to_cart',
    'woocommerce_remove_from_cart',
    'woocommerce_checkout',
    'woocommerce_get_variation',
    'woocommerce_get_customer_location',
];

function mask(int $size, int $bits): string
{
    $mask = str_repeat("\xff", intdiv($bits, 8));
    if ($bits % 8) {
        $mask .= chr((0xff << (8 - $bits % 8)) & 0xff);
    }
    return str_pad($mask, $size, "\0");
}

/** Returns a canonical IP or network, or null for invalid input. */
function rule(string $input): ?array
{
    [$address, $prefix] = array_pad(explode('/', trim($input), 2), 2, null);
    if (!filter_var($address, FILTER_VALIDATE_IP)) {
        return null;
    }

    $packed = inet_pton($address);
    $size = strlen($packed);
    $bits = $size * 8;
    if ($prefix !== null) {
        if (!preg_match('/\A[0-9]{1,3}\z/', $prefix) || (int) $prefix < 1 || (int) $prefix > $bits) {
            return null;
        }
        $bits = (int) $prefix;
    }

    if ($size === 16 && substr($packed, 0, 12) === str_repeat("\0", 10) . "\xff\xff") {
        if ($bits <= 96) {
            return null;
        }
        $packed = substr($packed, 12);
        $size = 4;
        $bits -= 96;
    }

    $mask = mask($size, $bits);
    $network = $packed & $mask;
    $key = inet_ntop($network);
    if ($bits < $size * 8) {
        $key .= '/' . $bits;
    }
    return ['network' => $network, 'mask' => $mask, 'key' => $key];
}

function client(): ?array
{
    // A FastCGI parameter set by the container Nginx, outside the HTTP_* header namespace.
    $address = $_SERVER['MUTISITE_ADMIN_CLIENT_IP'] ?? '';
    return is_string($address) && filter_var($address, FILTER_VALIDATE_IP) ? rule($address) : null;
}

function allows(?array $client, array $entries): bool
{
    if ($client === null) {
        return false;
    }
    $address = $client['network'];
    foreach ($entries as $entry) {
        $candidate = is_string($entry) ? rule($entry) : null;
        if ($candidate !== null && strlen($address) === strlen($candidate['network'])
            && ($address & $candidate['mask']) === $candidate['network']) {
            return true;
        }
    }
    return false;
}

function settings(): array
{
    $value = get_network_option(get_current_network_id(), OPTION, ['mode' => 'off', 'entries' => []]);
    if (!is_array($value) || !in_array($value['mode'] ?? null, ['off', 'observe', 'enforce'], true)
        || !is_array($value['entries'] ?? null) || $value['entries'] !== array_filter($value['entries'], 'is_string')) {
        // Only an absent option starts in off mode. A malformed stored policy must deny access.
        return ['mode' => 'enforce', 'entries' => []];
    }
    return $value;
}

/** Serializes admin-page and SSH writes so that an add cannot overwrite a concurrent add. */
function change(string $operation, string $input = '', bool $fromWeb = false): void
{
    global $wpdb;
    $network = get_current_network_id();
    $lock = hash('sha256', DB_NAME . ':' . $wpdb->sitemeta . ':' . $network . ':' . OPTION);
    if ((string) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 5)', $lock)) !== '1') {
        throw new \RuntimeException('The allowlist is busy. Try again.');
    }

    try {
        wp_cache_delete($network . ':' . OPTION, 'site-options');
        wp_cache_delete($network . ':notoptions', 'site-options');
        $previous = settings();
        $updated = $previous;
        if ($operation === 'add' || $operation === 'remove') {
            $entry = rule($input);
            if ($entry === null) {
                throw new \RuntimeException('Enter a valid IPv4, IPv6 or CIDR. A /0 range is prohibited.');
            }
            $entries = array_values(array_diff($previous['entries'], [$entry['key']]));
            if ($operation === 'add') {
                $entries[] = $entry['key'];
            }
            sort($entries, SORT_STRING);
            $updated['entries'] = $entries;
        } else {
            $updated['mode'] = $operation;
        }

        if ($updated['mode'] === 'enforce') {
            if (!$updated['entries']) {
                throw new \RuntimeException('Keep at least one address in the allowlist before enforcing it.');
            }
            if ($fromWeb && !allows(client(), $updated['entries'])) {
                throw new \RuntimeException('This change would block your current connection. Use SSH to change the list.');
            }
        }
        if ($updated !== $previous && !update_network_option($network, OPTION, $updated)) {
            throw new \RuntimeException('The allowlist could not be saved.');
        }
    } finally {
        $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
    }
}

function blocks(string $entryPoint): bool
{
    $policy = settings();
    if ($policy['mode'] === 'off') {
        return false;
    }

    $client = client();
    if (allows($client, $policy['entries'])) {
        return false;
    }
    if ($policy['mode'] === 'observe') {
        error_log(sprintf('[admin-ip] would block site=%d entry=%s ip=%s', get_current_blog_id(), $entryPoint, $client['key'] ?? 'untrusted'));
        return false;
    }
    return true;
}

function deny(): never
{
    nocache_headers();
    wp_die('This network location is not allowed to access WordPress administration.', 'Forbidden', ['response' => 403]);
    exit;
}

function guard_admin(): void
{
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    if (!is_admin() && !preg_match('~/wp-admin/[^?]*\.php$~iD', $script)) {
        return;
    }

    if (shared_endpoint() !== '') {
        // Frontend callbacks are registered during normal bootstrap, before admin_init.
        return;
    }

    if (blocks('admin')) {
        deny();
    }
}

function shared_endpoint(): string
{
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    if (str_ends_with($script, '/wp-admin/admin-ajax.php')) {
        return 'ajax';
    }
    if (str_ends_with($script, '/wp-admin/admin-post.php')) {
        return 'post';
    }
    return '';
}

function guard_shared(): void
{
    $endpoint = shared_endpoint();
    if ($endpoint === '') {
        return;
    }

    $ajax = $endpoint === 'ajax';
    $action = $_REQUEST['action'] ?? '';
    if (is_string($action)) {
        // Match the action name as the corresponding WordPress dispatcher sees it.
        $action = $ajax ? $action : sanitize_text_field($action);
        $hook = $ajax ? 'wp_ajax_' : 'admin_post_';
        if (!is_user_logged_in()) {
            $guestHook = $hook . ($action === '' ? 'nopriv' : 'nopriv_' . $action);
            // Core registers these two public callbacks after admin_init.
            if (has_action($guestHook) || ($ajax && in_array($action, ['generate-password', 'heartbeat'], true))) {
                return;
            }
        } else {
            // A public action name does not authorize its separate logged-in callback.
            $publicActions = apply_filters('mutisite_admin_ip_frontend_' . $endpoint . '_actions', $ajax ? STOREFRONT_AJAX : []);
            if ($action !== '' && has_action($hook . $action) && is_array($publicActions)
                && in_array($action, $publicActions, true)) {
                return;
            }
        }
    }
    if (blocks($endpoint)) {
        deny();
    }
}

function guard_login(): void
{
    $action = $GLOBALS['action'] ?? '';
    // The public content form writes a post-password cookie, not an account session.
    if ($action === 'postpass' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
        && is_string($_POST['post_password'] ?? null) && is_string($_POST['redirect_to'] ?? '')) {
        return;
    }

    $nonce = $_REQUEST['_wpnonce'] ?? '';
    // WordPress must resolve the request to logout and verify the current session's nonce.
    if ($action === 'logout' && is_string($nonce) && is_user_logged_in()
        && wp_verify_nonce($nonce, 'log-out')) {
        $policy = settings();
        if ($policy['mode'] === 'enforce' && !allows(client(), $policy['entries'])) {
            add_filter('logout_redirect', __NAMESPACE__ . '\\frontend_logout_redirect', PHP_INT_MAX);
        }
        return;
    }
    if (blocks('login')) {
        deny();
    }
}

function frontend_logout_redirect(string $redirect): string
{
    $path = wp_parse_url($redirect, PHP_URL_PATH);
    if (is_string($path) && preg_match('~(?:^|/)(?:wp-login\.php|wp-admin)(?:/|$)~i', rawurldecode($path))) {
        return home_url('/');
    }
    return $redirect;
}

function guard_rest($result, \WP_REST_Server $server, \WP_REST_Request $request)
{
    if (!defined('REST_REQUEST') || !REST_REQUEST || is_wp_error($result) || !is_user_logged_in()) {
        return $result;
    }

    $route = $request->get_route();
    if (preg_match('~^/wc/store/v1(?:/|$)~i', $route)) {
        return $result;
    }

    $appPassword = rest_get_authenticated_app_password() !== null;
    if ($appPassword && preg_match('~^/(?:media-manager/v1|wp/v2/media)(?:/|$)~i', $route)) {
        return $result;
    }
    // WooCommerce authenticates and checks permissions on its own keys. Cookie sessions
    // must pass the IP policy even when a request includes API credential parameters.
    if (!$appPassword && ($GLOBALS['wp_rest_auth_cookie'] ?? null) !== true
        && preg_match('~^/wc/v3(?:/|$)~i', $route)) {
        return $result;
    }

    if (blocks('rest')) {
        nocache_headers();
        return new \WP_Error('mutisite_admin_ip_forbidden', 'This network location is not allowed to access WordPress administration.', ['status' => 403]);
    }
    return $result;
}

function page_url(): string
{
    return network_admin_url('settings.php?page=' . PAGE);
}

function can_manage(): bool
{
    return is_super_admin() && current_user_can('manage_network_options');
}

function network_page(): void
{
    if (!can_manage()) {
        wp_die('Forbidden', '', ['response' => 403]);
    }
    $policy = settings();
    $client = client();
    ?>
    <div class="wrap">
        <h1>后台 IP 白名单</h1>
        <p>应用于网络内所有店铺。运行模式由服务器上的 <code>wp admin-ip</code> 管理。</p>
        <p>当前模式 <strong><?php echo esc_html($policy['mode']); ?></strong>
            · 当前可信 IP <strong><?php echo esc_html($client['key'] ?? '未收到'); ?></strong></p>
        <form method="post" action="<?php echo esc_url(network_admin_url('edit.php?action=' . ACTION)); ?>">
            <?php wp_nonce_field(ACTION); ?>
            <label for="mutisite-admin-ip-entry">IPv4、IPv6 或 CIDR</label>
            <input id="mutisite-admin-ip-entry" name="entry" type="text" required class="regular-text"
                placeholder="203.0.113.42" autocapitalize="off" spellcheck="false">
            <button name="operation" value="add" class="button button-primary">加白</button>
        </form>
        <h2>已加白地址</h2>
        <?php if (!$policy['entries']) : ?>
            <p>尚未添加地址。</p>
        <?php else : ?>
            <ul>
                <?php foreach ($policy['entries'] as $entry) : ?>
                    <li>
                        <form method="post" action="<?php echo esc_url(network_admin_url('edit.php?action=' . ACTION)); ?>">
                            <?php wp_nonce_field(ACTION); ?>
                            <code><?php echo esc_html($entry); ?></code>
                            <input type="hidden" name="entry" value="<?php echo esc_attr($entry); ?>">
                            <button name="operation" value="remove" class="button button-small">移除</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
    <?php
}

function save(): never
{
    if (!can_manage() || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        wp_die('Forbidden', '', ['response' => 403]);
    }
    check_admin_referer(ACTION);
    $operation = $_POST['operation'] ?? '';
    $entry = $_POST['entry'] ?? '';
    if (!in_array($operation, ['add', 'remove'], true) || !is_string($entry)) {
        wp_die('Invalid request.', '', ['response' => 400, 'back_link' => true]);
    }
    try {
        change($operation, wp_unslash($entry), true);
    } catch (\RuntimeException $error) {
        wp_die(esc_html($error->getMessage()), '', ['response' => 400, 'back_link' => true]);
    }
    wp_safe_redirect(page_url());
    exit;
}

function register_cli(): void
{
    \WP_CLI::add_command('admin-ip status', static function (): void {
        $policy = settings();
        \WP_CLI::line('Mode: ' . $policy['mode']);
        foreach ($policy['entries'] as $entry) {
            \WP_CLI::line($entry);
        }
    }, ['shortdesc' => 'Show the network mode and allowed IPs.']);

    foreach (['add' => 'add', 'remove' => 'remove', 'observe' => 'observe', 'enable' => 'enforce', 'disable' => 'off'] as $command => $operation) {
        $takesEntry = in_array($command, ['add', 'remove'], true);
        \WP_CLI::add_command('admin-ip ' . $command, static function (array $args) use ($operation): void {
            try {
                change($operation, $args[0] ?? '');
            } catch (\RuntimeException $error) {
                \WP_CLI::error($error->getMessage());
            }
            \WP_CLI::success('Network allowlist updated.');
        }, [
            'shortdesc' => 'Update the network admin IP policy.',
            'synopsis' => $takesEntry ? '<ip-or-cidr>' : '',
        ]);
    }
}

if (defined('WP_CLI') && WP_CLI) {
    register_cli();
    return;
}

add_action('plugins_loaded', __NAMESPACE__ . '\\guard_admin', PHP_INT_MIN);
add_action('admin_init', __NAMESPACE__ . '\\guard_shared', PHP_INT_MIN);
add_action('login_init', __NAMESPACE__ . '\\guard_login', PHP_INT_MIN);
add_filter('rest_pre_dispatch', __NAMESPACE__ . '\\guard_rest', 5, 3);
add_action('network_admin_menu', static function (): void {
    add_submenu_page('settings.php', '后台 IP 白名单', '后台 IP 白名单', 'manage_network_options', PAGE, __NAMESPACE__ . '\\network_page');
});
add_action('network_admin_edit_' . ACTION, __NAMESPACE__ . '\\save');
