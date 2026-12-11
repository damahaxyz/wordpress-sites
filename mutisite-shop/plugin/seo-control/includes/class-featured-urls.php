<?php
/** URL-only curation. No HTTP requests, crawling or changes to page SEO metadata. */
declare(strict_types=1);
namespace SitemapControl;

defined('ABSPATH') || exit;

final class Featured_URLs {
    public static function normalize($input, array $settings): array {
        $lines = is_string($input) ? preg_split('/\R/u', $input) : (is_array($input) ? $input : []);
        $urls = []; $invalid = 0; $duplicates = 0;
        $blocked = self::blocked_routes($settings);
        foreach ($lines as $line) {
            if (!is_string($line) || trim($line) === '') { continue; }
            $line = str_replace(['&amp;', '&#038;', '&#38;'], '&', trim($line));
            $url = self::normalize_one($line, $blocked);
            if ($url === null) { $invalid++; continue; }
            if (isset($urls[$url])) { $duplicates++; continue; }
            $urls[$url] = $url;
        }
        return ['urls' => array_values($urls), 'invalid' => $invalid, 'duplicates' => $duplicates];
    }

    private static function blocked_routes(array $settings): array {
        $ids = Settings::ids($settings['manual_ids'] ?? []);
        if (!empty($settings['auto_woocommerce'])) { $ids = array_merge($ids, array_values(Settings::automatic_pages())); }
        $routes = [];
        foreach (array_unique($ids) as $id) {
            $url = get_permalink($id);
            if (!$url) { continue; }
            $parts = wp_parse_url($url); $query = [];
            if (!empty($parts['query'])) { wp_parse_str($parts['query'], $query); }
            $routes[] = ['path' => rtrim(rawurldecode($parts['path'] ?? '/'), '/'), 'query' => $query];
        }
        foreach ([admin_url(), site_url('wp-login.php')] as $url) {
            $routes[] = ['path' => rtrim((string) wp_parse_url($url, PHP_URL_PATH), '/'), 'query' => []];
        }
        return ['ids' => array_values(array_unique($ids)), 'routes' => $routes];
    }

    private static function normalize_one(string $raw, array $blocked): ?string {
        if (strlen($raw) > 8192 || preg_match('/[\x00-\x20\x7f\\\\]/', $raw) || str_starts_with($raw, '//') || str_starts_with($raw, '#') || str_starts_with($raw, '?')) { return null; }
        $home = wp_parse_url(home_url('/'));
        if (!preg_match('~^[a-z][a-z0-9+.-]*:~i', $raw)) { $raw = home_url('/' . ltrim($raw, '/')); }
        $parts = wp_parse_url($raw);
        if (!is_array($parts) || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || isset($parts['user']) || isset($parts['pass'])) { return null; }
        $scheme = strtolower($parts['scheme']);
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        $home_port = $home['port'] ?? ($home['scheme'] === 'https' ? 443 : 80);
        if (strtolower($parts['host'] ?? '') !== strtolower($home['host']) || $scheme !== strtolower($home['scheme']) || $port !== $home_port) { return null; }
        $path = $parts['path'] ?? '/';
        if (preg_match('/%(?![a-f0-9]{2})/i', $path) || preg_match('/[<>"`{}|^]/', $path)) { return null; }
        $decoded = rawurldecode($path);
        // Reject traversal, encoded separators and control bytes instead of changing routing semantics.
        if (preg_match('~(?:^|/)\.{1,2}(?:/|$)|[\x00-\x20\x7f\\\\]~', $decoded) || preg_match('/%(?:2f|5c)/i', $path)) { return null; }
        $base = rtrim($home['path'] ?? '', '/');
        if ($base !== '' && $path !== $base && !str_starts_with($path, $base . '/')) { return null; }
        if (preg_match('~/(?:wp-json|wp-sitemap[^/]*)(?:/|$)~i', $decoded)) { return null; }
        $query = [];
        if (!empty($parts['query'])) {
            if (preg_match('/%(?![a-f0-9]{2})/i', $parts['query'])) { return null; }
            if (preg_match('/[\x00-\x1f\x7f]/', rawurldecode($parts['query']))) { return null; }
            wp_parse_str($parts['query'], $query);
            foreach (array_keys($query) as $key) {
                if (preg_match('/^(?:add-to-cart|remove_item|undo_item|wc-ajax|rest_route|sitemap|sitemap-subtype|sitemap-stylesheet|key|token|access_token|password|pwd|email|nonce|_wpnonce|_ajax_nonce)$/i', (string) $key)) { return null; }
            }
            $query = self::normalize_query($query);
        }
        foreach (['p', 'page_id'] as $key) {
            if (isset($query[$key]) && is_scalar($query[$key]) && in_array((int) $query[$key], $blocked['ids'], true)) { return null; }
        }
        foreach ($blocked['routes'] as $route) {
            $prefix = $route['path'];
            $matches_path = rtrim($decoded, '/') === $prefix || ($prefix !== '' && str_starts_with($decoded, $prefix . '/'));
            if (!$matches_path) { continue; }
            $matches_query = true;
            foreach ($route['query'] as $key => $value) {
                if (!isset($query[$key]) || $query[$key] !== $value) { $matches_query = false; break; }
            }
            if ($matches_query) { return null; }
        }
        $origin = strtolower($home['scheme']) . '://' . strtolower($home['host']) . (isset($home['port']) ? ':' . $home['port'] : '');
        $url = $origin . $path . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
        return strlen($url) <= 2048 ? $url : null;
    }

    private static function normalize_query(array $values): array {
        if ($values && self::is_string_list($values)) {
            $values = array_values(array_unique($values));
            sort($values, SORT_STRING);
            return $values;
        }
        if (!array_is_list($values)) { ksort($values, SORT_STRING); }
        foreach ($values as &$value) { if (is_array($value)) { $value = self::normalize_query($value); } }
        return $values;
    }

    private static function is_string_list(array $values): bool {
        foreach ($values as $key => $value) {
            if (!is_int($key) || !is_string($value)) { return false; }
        }
        return true;
    }
}
