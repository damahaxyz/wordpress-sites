<?php
/** Private-cookie policy. Published as data for Nginx; never emits executable rules. */
declare(strict_types=1);
namespace MutisiteShop\PageCache;
defined('ABSPATH') || exit;

final class Cookie_Policy {
    public const OPTION = 'pcp_cookie_bypass_rules';
    public const BUILTINS = [
        'wordpress_*', 'wordpressuser_*', 'wordpresspass_*', 'wp-settings-*',
        'wp-postpass_*', 'comment_author_*',
        'wp_woocommerce_session_*', 'woocommerce_items_in_cart', 'woocommerce_cart_hash',
        'woocommerce_recently_viewed', 'store_notice*', 'PHPSESSID',
        // Known language/currency state; bypass rather than vary by these values.
        'pll_language', 'wp-wpml_current_language', 'wp-wpml_current_admin_language_*',
        '_icl_visitor_lang_js', '_icl_visitor_chosen_lang*',
        'client_currency', 'client_currency_language',
        '_wcml_order_currency', '_wcml_reports_currency', '_wcml_dashboard_currency',
        'aelia_cs_selected_currency', 'aelia_customer_country', 'aelia_customer_state', 'aelia_tax_exempt',
    ];

    /** Exact names or a single trailing *; no regex or executable configuration. */
    public static function sanitize($input, int $limit = 100): array {
        $values = is_string($input) ? preg_split('/\r\n|\r|\n/', $input) : $input;
        if (!is_array($values) || count($values) > $limit) { throw new \InvalidArgumentException('最多添加 100 条 Cookie 绕过规则。'); }
        $out = [];
        foreach ($values as $value) {
            if (!is_string($value)) { throw new \InvalidArgumentException('Cookie 规则必须是文本。'); }
            $value = trim($value);
            if ($value === '') { continue; }
            if (strlen($value) > 128 || !preg_match('/\A[A-Za-z0-9_!#$&\x27.\x5e`|~-]+\*?\z/D', $value)) {
                throw new \InvalidArgumentException('规则只能填写 Cookie 名称，或末尾带 * 的名称前缀；不能填写 Cookie 值或正则表达式。');
            }
            $out[] = $value;
        }
        $out = array_values(array_unique($out)); sort($out, SORT_STRING);
        return $out;
    }

    public static function rules(): array {
        $custom = self::sanitize(get_option(self::OPTION, []));
        /** Add rules before enabling a feature that changes public HTML by cookie. */
        $extensions = self::sanitize(apply_filters('pcp_cookie_bypass_rules', [], get_current_blog_id()));
        $patterns = array_merge(self::BUILTINS, $custom, $extensions);
        // Respect renamed WordPress/WooCommerce/PHP/Polylang session cookies.
        foreach (['AUTH_COOKIE', 'SECURE_AUTH_COOKIE', 'LOGGED_IN_COOKIE', 'TEST_COOKIE', 'RECOVERY_MODE_COOKIE', 'USER_COOKIE', 'PASS_COOKIE', 'PLL_COOKIE'] as $constant) {
            if (defined($constant) && is_string(constant($constant)) && constant($constant) !== '') { $patterns[] = constant($constant); }
        }
        if (function_exists('session_name') && session_name() !== '') { $patterns[] = session_name(); }
        if (defined('COOKIEHASH')) { $patterns[] = apply_filters('woocommerce_cookie', 'wp_woocommerce_session_' . COOKIEHASH); }
        $rules = ['exact' => [], 'prefix' => []];
        foreach (self::sanitize($patterns, 160) as $pattern) {
            // PHP turns dots in incoming names into underscores. Match both forms in Nginx too.
            $pattern = str_replace('.', '_', $pattern);
            $prefix = str_ends_with($pattern, '*');
            $rules[$prefix ? 'prefix' : 'exact'][] = $prefix ? substr($pattern, 0, -1) : $pattern;
        }
        foreach ($rules as &$items) { $items = array_values(array_unique($items)); sort($items, SORT_STRING); }
        return $rules;
    }

    public static function valid_rules($rules): bool {
        if (!is_array($rules) || array_keys($rules) !== ['exact', 'prefix']) { return false; }
        foreach ($rules as $items) {
            if (!is_array($items) || count($items) > 160) { return false; }
            foreach ($items as $name) {
                if (!is_string($name) || strlen($name) > 128 || !preg_match('/\A[A-Za-z0-9_!#$&\x27.\x5e`|~-]+\z/D', $name)) { return false; }
            }
        }
        return true;
    }

    public static function private_name(string $name, array $rules): bool {
        $name = str_replace('.', '_', $name);
        if (in_array($name, $rules['exact'], true)) { return true; }
        foreach ($rules['prefix'] as $prefix) { if (str_starts_with($name, $prefix)) { return true; } }
        return false;
    }

    /** Unknown valid cookies are allowed. Malformed/ambiguous names fail closed. */
    public static function public_header($header, array $rules): bool {
        if (!self::valid_rules($rules)) { return false; }
        if ($header === '') { return true; }
        if (!is_string($header) || strlen($header) > 8192 || strpbrk($header, "\r\n") !== false) { return false; }
        foreach (explode(';', $header) as $part) {
            $pair = trim($part, " \t"); $separator = strpos($pair, '=');
            if ($separator === false) { return false; }
            $name = substr($pair, 0, $separator);
            if (!preg_match('/\A[A-Za-z0-9_!#$&\x27.\x5e`|~*-]+\z/D', $name) || self::private_name($name, $rules)) { return false; }
            if (!preg_match('/\A[\x21\x23-\x2B\x2D-\x3A\x3C-\x5B\x5D-\x7E]*\z/D', substr($pair, $separator + 1))) { return false; }
        }
        return true;
    }

    public static function has_private_cookies(): bool {
        try { $rules = self::rules(); } catch (\Throwable $error) { return true; }
        foreach ($_COOKIE as $name => $value) {
            if (!is_string($value) || self::private_name((string)$name, $rules)) { return true; }
        }
        return !self::public_header($_SERVER['HTTP_COOKIE'] ?? '', $rules);
    }
}
