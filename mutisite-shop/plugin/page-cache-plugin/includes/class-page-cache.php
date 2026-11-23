<?php
/** Adapted from Tikool's generation-based invalidation; site state is data, never executable Nginx configuration. */
declare(strict_types=1);
namespace MutisiteShop\PageCache;
if (!defined('ABSPATH')) { exit; }

final class Page_Cache {
    private static ?self $instance = null;
    private array $pending = [];
    private bool $network_pending = false;
    private bool $flushing = false;
    private bool $deactivating = false;

    public static function instance(): self { return self::$instance ??= new self(); }
    public static function state_dir(): string { return rtrim(getenv('PAGE_CACHE_STATE_DIR') ?: '/var/run/page-cache/state', '/'); }
    public static function globally_enabled(): bool { return getenv('PAGE_CACHE_ENABLED') === '1'; }
    public static function activate(bool $network_wide): void { self::instance()->purge($network_wide, 'Plugin activated'); }
    public static function deactivate(bool $network_wide): void { $self = self::instance(); $self->deactivating = true; $self->purge($network_wide, 'Plugin deactivated', false); }

    public function boot(): void {
        add_action('init', [$this, 'ensure_state'], 30);
        add_action('template_redirect', [$this, 'response_policy'], PHP_INT_MAX);
        add_action('shutdown', [$this, 'flush'], PHP_INT_MAX);
        add_action('save_post', [$this, 'post_changed'], 100, 3);
        foreach (['before_delete_post', 'trashed_post', 'untrashed_post'] as $hook) { add_action($hook, [$this, 'post_deleted']); }
        foreach (['created_term', 'edited_term', 'delete_term'] as $hook) { add_action($hook, [$this, 'term_changed'], 100, 3); }
        add_action('set_object_terms', function ($id, $terms, $tt_ids, $taxonomy) { if (is_taxonomy_viewable($taxonomy)) { $this->schedule('Changed taxonomy relationships'); } }, 100, 4);
        foreach (['woocommerce_product_set_stock', 'woocommerce_variation_set_stock', 'woocommerce_update_product', 'woocommerce_update_product_variation', 'woocommerce_scheduled_sales', 'woocommerce_tax_rate_added', 'woocommerce_tax_rate_updated', 'woocommerce_tax_rate_deleted', 'wp_update_nav_menu', 'customize_save_after', 'switch_theme', 'comment_post', 'edit_comment', 'deleted_comment', 'transition_comment_status'] as $hook) {
            add_action($hook, function () use ($hook) { $this->schedule($hook); }, 100);
        }
        foreach (['added_post_meta', 'updated_post_meta', 'deleted_post_meta'] as $hook) {
            add_action($hook, function ($meta_id, $id, $key) {
                $keys = ['_price', '_regular_price', '_sale_price', '_sale_price_dates_from', '_sale_price_dates_to', '_stock', '_stock_status', '_manage_stock', '_product_image_gallery', '_thumbnail_id', '_wp_attachment_image_alt'];
                if (in_array($key, $keys, true) && (is_post_type_viewable((string) get_post_type($id)) || get_post_type($id) === 'product_variation')) { $this->schedule('Changed display metadata ' . $key); }
            }, 100, 3);
        }
        add_action('updated_option', [$this, 'option_changed'], 100, 3);
        add_action('added_option', function ($key, $value) { $this->option_changed($key, null, $value); }, 100, 2);
        add_action('deleted_option', function ($key) { if ($key === Cookie_Policy::OPTION) { $this->publish('Cookie bypass rules reset'); } }, 100);
        foreach (['wp_initialize_site', 'upgrader_process_complete'] as $hook) {
            add_action($hook, function () { $this->network_pending = true; }, 200);
        }
        add_action('wp_update_site', function ($new, $old) {
            foreach (['domain', 'path', 'public', 'archived', 'spam', 'deleted'] as $field) {
                if ((string) $new->$field !== (string) $old->$field) { $this->network_pending = true; break; }
            }
        }, 200, 2);
        add_action('wp_delete_site', function ($site) {
            $path = self::state_dir() . '/site-' . (int) $site->blog_id . '.json';
            $state = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
            if (is_array($state)) {
                $state['enabled'] = false; $state['generation'] = bin2hex(random_bytes(16));
                $state['reason'] = 'Site deleted'; $state['requested_at'] = time();
                try { $this->write_state($state); } catch (\Throwable $error) { error_log('Page-cache deletion signal failed: ' . $error->getMessage()); }
            }
            $this->network_pending = true;
        }, 200);
        foreach (['activated_plugin', 'deactivated_plugin'] as $hook) {
            add_action($hook, function ($plugin, $network) { if ($plugin === 'page-cache-plugin/page-cache-plugin.php') { return; } if ($network) { $this->network_pending = true; } else { $this->schedule('Changed plugins'); } }, 100, 2);
        }
        add_action('admin_menu', function () { add_management_page('Page Cache', 'Page Cache', 'manage_options', 'page-cache-plugin', [$this, 'tools_page']); });
        add_action('network_admin_menu', function () { add_submenu_page('settings.php', 'Page Cache', 'Page Cache', 'manage_network_options', 'page-cache-plugin', [$this, 'network_page']); });
        add_action('admin_bar_menu', function ($bar) { if (current_user_can('manage_options')) { $bar->add_node(['id' => 'pcp-page-cache', 'title' => 'Page Cache', 'href' => admin_url('tools.php?page=page-cache-plugin')]); } }, 100);
        add_action('admin_post_pcp_manage', [$this, 'manage']);
        if (defined('WP_CLI') && WP_CLI) { \WP_CLI::add_command('page-cache', Commands::class); }
    }

    private function sites(bool $all): array {
        return $all && is_multisite() ? array_map('intval', get_sites(['number' => 0, 'fields' => 'ids'])) : [get_current_blog_id()];
    }
    private function in_site(int $id, callable $callback) {
        $switched = is_multisite() && get_current_blog_id() !== $id;
        if ($switched) { switch_to_blog($id); }
        try { return $callback(); } finally { if ($switched) { restore_current_blog(); } }
    }
    private function route(): array {
        $url = wp_parse_url(home_url('/'));
        $host = strtolower($url['host'] ?? '');
        if (!preg_match('/\A[a-z0-9]+(?:[.-][a-z0-9]+)*\z/D', $host) || strlen($host) > 253) { throw new \RuntimeException('Use an ASCII / punycode domain for page caching.'); }
        $path = $this->encoded_path($url['path'] ?? '/');
        return ['host' => $host, 'path' => trailingslashit($path)];
    }
    private function encoded_path(string $path): string {
        $path = '/' . ltrim($path, '/');
        $path = implode('/', array_map(static fn($part) => rawurlencode(rawurldecode($part)), explode('/', $path)));
        if (strlen($path) > 2048 || str_contains(rawurldecode($path), "\0")) { throw new \RuntimeException('Invalid page-cache URL path.'); }
        return $path;
    }
    private function private_paths(): array {
        $paths = [];
        if (function_exists('wc_get_page_permalink')) {
            foreach (['cart', 'checkout', 'myaccount'] as $name) {
                $url = wc_get_page_permalink($name);
                // Missing WC page IDs can resolve to home_url(); never turn the whole shop into a private prefix.
                if (function_exists('wc_get_page_id') && wc_get_page_id($name) <= 0) { continue; }
                $path = wp_parse_url($url, PHP_URL_PATH);
                if (is_string($path)) { $paths[] = $this->encoded_path($path); }
            }
        }
        return array_values(array_unique($paths));
    }
    public function publish(string $reason, ?bool $force_enabled = null) {
        try {
            $site_id = get_current_blog_id(); $site = is_multisite() ? get_site($site_id) : null;
            $enabled = $force_enabled ?? (bool) get_option('pcp_site_enabled', true);
            if ($site && ($site->deleted || $site->archived || $site->spam)) { $enabled = false; }
            $state = $this->route() + ['version' => 2, 'site_id' => $site_id, 'generation' => bin2hex(random_bytes(16)), 'enabled' => $enabled, 'private_paths' => $this->private_paths(), 'cookie_rules' => Cookie_Policy::rules(), 'requested_at' => time(), 'reason' => sanitize_text_field($reason)];
            $this->write_state($state);
            update_option('pcp_last_request', $state, false);
            delete_option('pcp_last_error');
            do_action('pcp_cache_purge_requested', $site_id, $state['generation'], $reason);
            return true;
        } catch (\Throwable $error) {
            // Invalid new policy must not leave an older, more permissive state serving HITs.
            if (isset($site_id)) {
                $path = self::state_dir() . '/site-' . (int)$site_id . '.json';
                if (is_file($path)) { @unlink($path); }
            }
            update_option('pcp_last_error', $error->getMessage(), false);
            return new \WP_Error('pcp_publish_failed', $error->getMessage());
        }
    }
    private function write_state(array $state): void {
        $directory = self::state_dir();
        if ((!is_dir($directory) && !wp_mkdir_p($directory)) || !is_writable($directory)) { throw new \RuntimeException('Page-cache state directory is not writable: ' . $directory); }
        $path = $directory . '/site-' . (int) $state['site_id'] . '.json';
        $temporary = tempnam($directory, '.pcp-');
        if (!$temporary) { throw new \RuntimeException('Cannot create cache signal.'); }
        $data = wp_json_encode($state, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
        try {
            if (file_put_contents($temporary, $data, LOCK_EX) !== strlen($data) || !chmod($temporary, 0644) || !rename($temporary, $path)) { throw new \RuntimeException('Cannot atomically publish cache signal.'); }
        } finally { if (is_file($temporary)) { unlink($temporary); } }
        $this->sync_registry();
    }
    private function sync_registry(): void {
        $directory = self::state_dir();
        $lock = fopen($directory . '/.routes.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX)) { throw new \RuntimeException('Cannot lock route registry.'); }
        try {
            $file = $directory . '/routes.json';
            $previous = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
            $routes = []; $live = $this->sites(true);
            // Retain disabled deleted-site routes so they cannot fall through to a parent.
            foreach ($previous['routes'] ?? [] as $route) {
                if (!is_array($route) || empty($route['site_id']) || in_array((int) $route['site_id'], $live, true)) { continue; }
                $routes[$route['host'] . '|' . $route['path']] = $route;
            }
            foreach ($live as $id) {
                $route = $this->in_site($id, fn() => $this->route());
                $key = $route['host'] . '|' . $route['path'];
                if (isset($routes[$key]) && in_array((int) $routes[$key]['site_id'], $live, true)) { throw new \RuntimeException('Duplicate cache route.'); }
                $routes[$key] = ['site_id' => $id] + $route;
            }
            ksort($routes);
            $data = wp_json_encode(['version' => 1, 'routes' => array_values($routes)], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
            if (is_file($file) && file_get_contents($file) === $data) { return; }
            $temporary = tempnam($directory, '.routes-');
            if (!$temporary) { throw new \RuntimeException('Cannot create route registry.'); }
            try {
                if (file_put_contents($temporary, $data, LOCK_EX) !== strlen($data) || !chmod($temporary, 0644) || !rename($temporary, $file)) { throw new \RuntimeException('Cannot publish route registry.'); }
            } finally { if (is_file($temporary)) { unlink($temporary); } }
        } finally { flock($lock, LOCK_UN); fclose($lock); }
    }
    public function purge(bool $all = false, string $reason = 'Manual purge', ?bool $force_enabled = null) {
        $errors = [];
        foreach ($this->sites($all) as $id) {
            $result = $this->in_site($id, fn() => $this->publish($reason, $force_enabled));
            unset($this->pending[$id]);
            if (is_wp_error($result)) { $errors[] = 'Site ' . $id . ': ' . $result->get_error_message(); }
        }
        if ($all) { $this->network_pending = false; }
        return $errors ? new \WP_Error('pcp_purge_failed', implode('; ', $errors)) : true;
    }
    public function ensure_state(): void {
        $last = get_option('pcp_last_request');
        try { $route = $this->route(); $rules = Cookie_Policy::rules(); } catch (\Throwable $e) { return; }
        if (!is_array($last) || ($last['version'] ?? 0) !== 2 || ($last['cookie_rules'] ?? null) !== $rules || ($last['host'] ?? '') !== $route['host'] || ($last['path'] ?? '') !== $route['path'] || !is_file(self::state_dir() . '/site-' . get_current_blog_id() . '.json')) { $this->publish('Synchronized site route / cookie policy'); }
    }
    public function schedule(string $reason): void { if (!$this->flushing && !$this->deactivating && get_option('pcp_site_enabled', true)) { $this->pending[get_current_blog_id()][$reason] = true; } }
    public function flush(): void {
        if ($this->flushing || $this->deactivating) { return; } $this->flushing = true;
        try {
            if ($this->network_pending) { $this->purge(true, 'Network / software changed'); }
            foreach ($this->pending as $id => $reasons) { $this->in_site((int) $id, fn() => $this->publish(implode('; ', array_keys($reasons)))); }
            $this->pending = [];
        } finally { $this->flushing = false; }
    }
    public function post_changed(int $id, \WP_Post $post, bool $updated): void {
        if (wp_is_post_revision($id) || wp_is_post_autosave($id)) { return; }
        if (is_post_type_viewable($post->post_type) || in_array($post->post_type, ['product_variation', 'shop_coupon', 'nav_menu_item', 'wp_template', 'wp_template_part', 'wp_navigation', 'custom_css'], true)) { $this->schedule('Changed ' . $post->post_type); }
    }
    public function post_deleted(int $id): void { $post = get_post($id); if ($post) { $this->post_changed($id, $post, true); } }
    public function term_changed(int $id, int $tt_id, string $taxonomy): void { if (is_taxonomy_viewable($taxonomy)) { $this->schedule('Changed ' . $taxonomy); } }
    public function option_changed(string $key, $old, $value): void {
        if ($key === Cookie_Policy::OPTION) { $this->publish('Cookie bypass rules changed'); return; }
        $tracked = ['home', 'siteurl', 'blogname', 'blogdescription', 'blog_public', 'permalink_structure', 'WPLANG', 'date_format', 'time_format', 'timezone_string', 'page_on_front', 'page_for_posts', 'show_on_front', 'sidebars_widgets', 'template', 'stylesheet', 'woocommerce_shop_page_id', 'woocommerce_cart_page_id', 'woocommerce_checkout_page_id', 'woocommerce_myaccount_page_id', 'woocommerce_currency', 'woocommerce_currency_pos', 'woocommerce_price_num_decimals', 'woocommerce_price_decimal_sep', 'woocommerce_price_thousand_sep', 'woocommerce_calc_taxes', 'woocommerce_prices_include_tax', 'woocommerce_tax_display_shop', 'woocommerce_hide_out_of_stock_items', 'woocommerce_default_customer_address', 'woocommerce_coming_soon', 'woocommerce_store_pages_only', 'sa_aacscwc_auto_apply_coupons'];
        if (in_array($key, $tracked, true) || str_starts_with($key, 'theme_mods_') || str_starts_with($key, 'widget_')) { $this->schedule('Changed option ' . $key); }
    }

    /** Compatibility entry point; the private-cookie list is shared through site state. */
    public static function has_private_cookies(): bool {
        return Cookie_Policy::has_private_cookies();
    }

    public function response_policy(): void {
        $method = $_SERVER['REQUEST_METHOD'] ?? '';
        $allowed = self::globally_enabled() && get_option('pcp_site_enabled', true) && get_option('blog_public', 1) && in_array($method, ['GET', 'HEAD'], true) && !$_GET && !self::has_private_cookies() && empty($_SERVER['HTTP_AUTHORIZATION']);
        $allowed = $allowed && !is_user_logged_in() && !is_admin() && !wp_doing_ajax() && !is_preview() && !is_feed() && !is_trackback() && !is_embed() && !is_404() && !is_search();
        $allowed = $allowed && !(defined('REST_REQUEST') && REST_REQUEST) && !(defined('DONOTCACHEPAGE') && DONOTCACHEPAGE) && !(is_singular() && post_password_required());
        if (function_exists('is_woocommerce')) {
            if (is_cart() || is_checkout() || is_account_page() || get_option('woocommerce_coming_soon') === 'yes' || in_array(get_option('woocommerce_default_customer_address'), ['geolocation', 'geolocation_ajax'], true)) { $allowed = false; }
            if (function_exists('WC') && WC()->session && WC()->session->has_session()) { $allowed = false; }
        }
        foreach (headers_list() as $header) {
            if (preg_match('/^Cache-Control:.*(?:private|no-store|no-cache|max-age\s*=\s*0)/i', $header) || stripos($header, 'Set-Cookie:') === 0) { $allowed = false; }
        }
        $allowed = $allowed && (bool) apply_filters('pcp_cacheable_request', $allowed);
        // Filters may opt out, but may not opt private requests back in.
        if (!$allowed) { header('X-PCP-Store: 0'); nocache_headers(); return; }
        $last = get_option('pcp_last_request');
        if (!is_array($last) || empty($last['enabled']) || empty($last['generation'])) { header('X-PCP-Store: 0'); nocache_headers(); return; }
        header('X-PCP-Store: 1');
        header('X-PCP-Namespace: ' . get_current_blog_id() . '-' . $last['generation']);
        header('Cache-Control: public, max-age=0, s-maxage=600');
    }
    public function status(): array {
        $last = get_option('pcp_last_request', []);
        $file = self::state_dir() . '/site-' . get_current_blog_id() . '.json';
        $state = is_readable($file) ? json_decode((string) file_get_contents($file), true) : null;
        return ['site_id' => get_current_blog_id(), 'url' => home_url('/'), 'global_enabled' => self::globally_enabled(), 'site_enabled' => (bool) get_option('pcp_site_enabled', true), 'generation' => $last['generation'] ?? '', 'state_published' => !empty($last['generation']) && ($state['generation'] ?? '') === $last['generation'] && is_readable(self::state_dir() . '/routes.json'), 'runtime_mode' => 'njs-dynamic-read', 'last_requested_at' => $last['requested_at'] ?? 0, 'last_reason' => $last['reason'] ?? '', 'error' => get_option('pcp_last_error', ''), 'state_writable' => is_writable(self::state_dir())];
    }
    public function statuses(bool $all): array { return array_map(fn($id) => $this->in_site($id, fn() => $this->status()), $this->sites($all)); }
    public function set_enabled(bool $enabled, bool $all = false) {
        foreach ($this->sites($all) as $id) { $this->in_site($id, static fn() => update_option('pcp_site_enabled', $enabled, false)); }
        return $this->purge($all, $enabled ? 'Enabled site cache' : 'Disabled site cache');
    }
    public function set_cookie_rules($input) {
        try { $rules = Cookie_Policy::sanitize($input); }
        catch (\InvalidArgumentException $error) { return new \WP_Error('pcp_cookie_invalid', $error->getMessage()); }
        $old = get_option(Cookie_Policy::OPTION, null);
        if ($old === $rules) { return $this->publish('Cookie bypass rules saved'); }
        if (!update_option(Cookie_Policy::OPTION, $rules, false)) { return new \WP_Error('pcp_cookie_save_failed', 'Cannot save cookie bypass rules.'); }
        if ($error = get_option('pcp_last_error')) {
            $old === null ? delete_option(Cookie_Policy::OPTION) : update_option(Cookie_Policy::OPTION, $old, false);
            return new \WP_Error('pcp_cookie_publish_failed', $error);
        }
        return true;
    }
    public function manage(): void {
        $all = isset($_POST['network']);
        if (!current_user_can($all ? 'manage_network_options' : 'manage_options')) { wp_die('Forbidden', '', ['response' => 403]); }
        check_admin_referer('pcp_manage');
        $task = sanitize_key($_POST['task'] ?? 'purge');
        if ($task === 'purge') { $result = $this->purge($all, 'Manual admin purge'); }
        elseif (in_array($task, ['enable', 'disable'], true)) { $result = $this->set_enabled($task === 'enable', $all); }
        else { wp_die('Unknown cache action.', '', ['response' => 400]); }
        $target = $all ? network_admin_url('settings.php?page=page-cache-plugin') : admin_url('tools.php?page=page-cache-plugin');
        wp_safe_redirect(add_query_arg('pcp_result', is_wp_error($result) ? 'error' : 'requested', $target)); exit;
    }
    public function tools_page(): void { $this->render(false); }
    public function network_page(): void { $this->render(true); }
    private function render(bool $all): void {
        if (!current_user_can($all ? 'manage_network_options' : 'manage_options')) { return; }
        echo '<div class="wrap"><h1>Page Cache</h1><p>匿名 HTML 的 Nginx FastCGI 缓存。全局开关 PAGE_CACHE_ENABLED 必须为 1；Nginx 在请求中动态读取当前版本，无需监听或重载。HIT 才表示实际命中缓存。</p>';
        if (isset($_GET['pcp_result'])) { echo '<div class="notice notice-info"><p>' . (sanitize_key($_GET['pcp_result']) === 'requested' ? '缓存版本已更新，请通过响应头 X-Page-Cache / X-Page-Cache-Version 验收。' : '写入失败，请检查状态目录权限。') . '</p></div>'; }
        echo '<table class="widefat striped"><thead><tr><th>店铺</th><th>全局 / 店铺</th><th>当前缓存版本</th><th>最近请求 / 原因</th><th>错误</th></tr></thead><tbody>';
        foreach ($this->statuses($all) as $row) {
            echo '<tr><td>' . esc_html($row['url']) . '</td><td>' . esc_html(($row['global_enabled'] ? '开' : '关') . ' / ' . ($row['site_enabled'] ? '开' : '关') . ($row['state_published'] ? '，状态已发布' : '，状态未发布')) . '</td><td><code>' . esc_html($row['generation']) . '</code></td><td>' . esc_html(($row['last_requested_at'] ? wp_date('Y-m-d H:i:s', $row['last_requested_at']) : '无') . ' / ' . $row['last_reason']) . '</td><td>' . esc_html($row['error']) . '</td></tr>';
        }
        echo '</tbody></table><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="pcp_manage">';
        if ($all) { echo '<input type="hidden" name="network" value="1">'; }
        wp_nonce_field('pcp_manage');
        echo '<p><button class="button button-primary" name="task" value="purge">清空' . ($all ? '全网络' : '当前店铺') . '页面缓存</button> <button class="button" name="task" value="enable">启用店铺缓存</button> <button class="button" name="task" value="disable">停用店铺缓存</button></p></form><p>登录、私有会话、内置或自定义绕过 Cookie、查询参数、购物车、结账、账户和 API 不参与缓存。Coming soon、非公开站点和 WooCommerce 地理定位模式也会绕过缓存。旧缓存由 Nginx 按容量和过期策略回收。</p>';
        Cookie_Admin::render($all);
        echo '</div>';
    }
}

final class Commands {
    /** Show cache coordination status. Options: --all, --format=table|json */
    public function status(array $args, array $options): void {
        \WP_CLI\Utils\format_items($options['format'] ?? 'table', Page_Cache::instance()->statuses(isset($options['all'])), ['site_id', 'url', 'global_enabled', 'site_enabled', 'state_published', 'runtime_mode', 'generation', 'error']);
    }
    /** Start a new generation. Use --all to purge every site. */
    public function purge(array $args, array $options): void { $this->result(Page_Cache::instance()->purge(isset($options['all']), 'WP-CLI purge')); }
    /** Enable site caching. Global PAGE_CACHE_ENABLED=1 is also required. */
    public function enable(array $args, array $options): void { $this->result(Page_Cache::instance()->set_enabled(true, isset($options['all']))); }
    /** Disable site caching without deleting any cached files. */
    public function disable(array $args, array $options): void { $this->result(Page_Cache::instance()->set_enabled(false, isset($options['all']))); }
    private function result($result): void { if (is_wp_error($result)) { \WP_CLI::error($result->get_error_message()); } \WP_CLI::success('Cache version published. Nginx reads it on subsequent requests; verify X-Page-Cache / X-Page-Cache-Version.'); }
}
