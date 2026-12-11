<?php
/**
 * Plugin Name: Go Product
 * Description: Redirects external product links to this store using the product's originId.
 * Version: 1.1.0
 * Requires at least: 6.8
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * License: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace MutisiteShop\GoProduct;

defined('ABSPATH') || exit;

function respond(int $status, string $message): never {
    status_header($status);
    header('Content-Type: text/plain; charset=UTF-8');
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'HEAD') {
        echo $message, "\n";
    }
    exit;
}

function find_product(string $origin_id): ?\WP_Post {
    global $wpdb;

    $matches = $wpdb->get_results($wpdb->prepare(
        "SELECT DISTINCT p.ID, p.post_type, p.post_parent
         FROM $wpdb->postmeta AS m
         JOIN $wpdb->posts AS p ON p.ID = m.post_id
         WHERE m.meta_key = 'originId' AND BINARY m.meta_key = 'originId'
           AND BINARY m.meta_value = %s
           AND p.post_type IN ('product', 'product_variation')
           AND p.post_status = 'publish' AND p.post_password = ''
         LIMIT 2",
        $origin_id
    ));

    if (count($matches) !== 1) {
        return null;
    }

    $match = $matches[0];
    $id = (int) ($match->post_type === 'product_variation' ? $match->post_parent : $match->ID);
    $product = $id > 0 ? get_post($id) : null;

    return $product && $product->post_type === 'product'
        && $product->post_status === 'publish' && $product->post_password === ''
        ? $product : null;
}

function redirect(): void {
    $path = wp_parse_url(wp_unslash($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    $route = wp_parse_url(home_url('/goproduct'), PHP_URL_PATH);
    if (!is_string($path) || rtrim($path, '/') !== $route) {
        return;
    }

    nocache_headers();
    header('X-Robots-Tag: noindex');

    if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
        header('Allow: GET, HEAD');
        respond(405, 'Method not allowed.');
    }

    $encoded = $_GET['param'] ?? null;
    if (!is_string($encoded) || strlen($encoded) > 1024
        || !preg_match('~\A[A-Za-z0-9+/]+={0,2}\z~', $encoded)) {
        respond(400, 'Invalid product link.');
    }

    $decoded = base64_decode($encoded, true);
    if ($decoded === false || !str_contains($decoded, '#')) {
        respond(400, 'Invalid product link.');
    }

    [$source, $origin_id] = explode('#', $decoded, 2);
    if ($source === '' || !preg_match('/\A[^#\x00-\x1F\x7F]{1,255}\z/u', $origin_id)) {
        respond(400, 'Invalid product link.');
    }

    $product = find_product($origin_id);
    $url = $product ? get_permalink($product) : false;
    if (!$url || wp_parse_url($url, PHP_URL_HOST) !== wp_parse_url(home_url(), PHP_URL_HOST)) {
        respond(404, 'Product not found.');
    }

    // Let WooCommerce carry the source from the product page to its order attribution fields.
    $url = add_query_arg('utm_source', rawurlencode($source), $url);
    if (wp_safe_redirect($url, 302, 'Go Product')) {
        exit;
    }
    respond(404, 'Product not found.');
}

// Handle this route before WordPress attempts a canonical redirect for an unknown path.
add_action('template_redirect', __NAMESPACE__ . '\\redirect', 9);
