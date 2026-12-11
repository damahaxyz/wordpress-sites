<?php
/**
 * Instant Search REST API endpoint & Popular Searches helper.
 *
 * @package HoopGrid
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Curated + dynamic popular search chips for the header search dropdown.
 *
 * @return array<int, array{label:string, query:string, url:string}>
 */
function hoopgrid_get_popular_searches(): array {
    $shop_url    = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
    $custom_term = taxonomy_exists('product_cat') ? get_term_by('slug', 'custom-jerseys', 'product_cat') : false;
    $custom_url  = ($custom_term && !is_wp_error($custom_term)) ? (string) get_term_link($custom_term) : $shop_url;

    $raw = function_exists('hoopgrid_get_store_settings')
        ? trim((string) hoopgrid_get_store_settings()['popular_searches_raw'])
        : '';

    $lines = $raw !== ''
        ? array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw))))
        : ['LeBron James', 'Stephen Curry', 'Kobe Bryant', 'Michael Jordan', 'City Edition', 'Hardwood Classics', 'Custom Jerseys', 'Youth Jerseys'];

    $items = [];
    foreach (array_slice($lines, 0, 12) as $label) {
        $slug = sanitize_title($label);
        $url  = add_query_arg(['s' => $label, 'post_type' => 'product'], home_url('/'));

        if ($slug === 'custom-jerseys' || $slug === 'custom-jersey') {
            $url = $custom_url;
        } elseif ($slug === 'youth-jerseys' || $slug === 'youth') {
            $url = hoopgrid_filter_url('audience', 'youth');
        } elseif (taxonomy_exists('pa_edition') && term_exists($slug, 'pa_edition')) {
            $url = hoopgrid_filter_url('edition', $slug);
        } elseif (taxonomy_exists('pa_cut') && term_exists($slug, 'pa_cut')) {
            $url = hoopgrid_filter_url('cut', $slug);
        } elseif (taxonomy_exists('pa_player') && term_exists($slug, 'pa_player')) {
            $url = hoopgrid_filter_url('player', $slug);
        } elseif (taxonomy_exists('product_cat')) {
            $cat = get_term_by('slug', $slug, 'product_cat');
            if ($cat instanceof WP_Term && !is_wp_error($cat)) {
                $cat_link = get_term_link($cat);
                if (!is_wp_error($cat_link)) {
                    $url = (string) $cat_link;
                }
            }
        }

        $items[] = [
            'label' => $label,
            'query' => $label,
            'url'   => $url,
        ];
    }

    return $items;
}

add_action('rest_api_init', static function (): void {
    register_rest_route('hoopgrid/v1', '/search', [
        'methods'             => WP_REST_Server::READABLE,
        'permission_callback' => '__return_true',
        'args'                => [
            'q' => [
                'type'              => 'string',
                'required'          => true,
                'sanitize_callback' => 'sanitize_text_field',
            ],
        ],
        'callback'            => 'hoopgrid_rest_instant_search',
    ]);
});

/**
 * REST callback for live header search suggestions.
 */
function hoopgrid_rest_instant_search(WP_REST_Request $request): WP_REST_Response {
    $raw_q = trim((string) $request->get_param('q'));
    if (mb_strlen($raw_q) < 2) {
        return new WP_REST_Response([
            'query'     => $raw_q,
            'total'     => 0,
            'searchUrl' => add_query_arg(['s' => $raw_q, 'post_type' => 'product'], home_url('/')),
            'teams'     => [],
            'players'   => [],
            'products'  => [],
        ], 200);
    }

    $cache_key = 'q_' . md5(strtolower($raw_q));
    $cached    = wp_cache_get($cache_key, 'hoopgrid_search');
    if (is_array($cached)) {
        return new WP_REST_Response($cached, 200);
    }

    // 1. Matching NBA teams (child categories under division categories).
    $teams = [];
    if (taxonomy_exists('product_cat')) {
        $cat_terms = get_terms([
            'taxonomy'   => 'product_cat',
            'search'     => $raw_q,
            'hide_empty' => true,
            'number'     => 4,
            'orderby'    => 'count',
            'order'      => 'DESC',
        ]);
        if (!is_wp_error($cat_terms)) {
            foreach ($cat_terms as $term) {
                if ((int) $term->parent === 0 && $term->slug !== 'custom-jerseys') {
                    continue;
                }
                $link = get_term_link($term);
                if (!is_wp_error($link)) {
                    $teams[] = [
                        'name'  => $term->name,
                        'count' => (int) $term->count,
                        'url'   => (string) $link,
                    ];
                }
            }
        }
    }

    // 2. Matching players from pa_player attribute.
    $players = [];
    if (taxonomy_exists('pa_player')) {
        $player_terms = get_terms([
            'taxonomy'   => 'pa_player',
            'search'     => $raw_q,
            'hide_empty' => true,
            'number'     => 4,
            'orderby'    => 'count',
            'order'      => 'DESC',
        ]);
        if (!is_wp_error($player_terms)) {
            foreach ($player_terms as $term) {
                $players[] = [
                    'name'  => $term->name,
                    'count' => (int) $term->count,
                    'url'   => hoopgrid_filter_url('player', $term->slug),
                ];
            }
        }
    }

    // 3. Matching published WooCommerce products (top 6).
    $query = new WP_Query([
        'post_type'           => 'product',
        'post_status'         => 'publish',
        's'                   => $raw_q,
        'posts_per_page'      => 6,
        'ignore_sticky_posts' => true,
        'no_found_rows'       => false,
    ]);

    $products = [];
    if ($query->have_posts()) {
        foreach ($query->posts as $post_obj) {
            $product = function_exists('wc_get_product') ? wc_get_product($post_obj->ID) : null;
            if (!$product instanceof WC_Product) {
                continue;
            }
            $img_id  = (int) $product->get_image_id();
            $img_url = $img_id
                ? (string) wp_get_attachment_image_url($img_id, 'woocommerce_gallery_thumbnail')
                : (function_exists('wc_placeholder_img_src') ? (string) wc_placeholder_img_src('woocommerce_gallery_thumbnail') : '');

            $price_html = '';
            $reg_price  = $product->is_type('variable') ? $product->get_variation_regular_price('min', true) : $product->get_regular_price();
            $cur_price  = $product->is_type('variable') ? $product->get_variation_price('min', true) : $product->get_price();

            if ($product->is_on_sale() && $reg_price !== '' && $cur_price !== '' && (float) $reg_price > (float) $cur_price) {
                $price_html = '<del>' . wc_price($reg_price) . '</del> <ins>' . wc_price($cur_price) . '</ins>';
            } elseif ($cur_price !== '') {
                $price_html = '<span class="hg-search-price-regular">' . wc_price($cur_price) . '</span>';
            }

            $products[] = [
                'id'        => $product->get_id(),
                'title'     => html_entity_decode($product->get_name(), ENT_QUOTES, 'UTF-8'),
                'url'       => (string) get_permalink($product->get_id()),
                'image'     => $img_url,
                'priceHtml' => $price_html,
                'onSale'    => $product->is_on_sale(),
            ];
        }
    }

    $payload = [
        'query'     => $raw_q,
        'total'     => (int) $query->found_posts,
        'searchUrl' => add_query_arg(['s' => $raw_q, 'post_type' => 'product'], home_url('/')),
        'teams'     => array_slice($teams, 0, 3),
        'players'   => array_slice($players, 0, 4),
        'products'  => $products,
    ];

    wp_cache_set($cache_key, $payload, 'hoopgrid_search', 300);

    return new WP_REST_Response($payload, 200);
}
