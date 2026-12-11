<?php
/**
 * Instant live product/team/player search with soccer synonym expansion.
 *
 * Exposes read-only REST endpoint: GET /wp-json/jerseysmiths/v1/search?q=<term>
 *
 * @package JerseySmiths
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

const JS_SEARCH_SYNONYMS = [
    'psg'      => 'paris saint-germain',
    'barca'    => 'barcelona',
    'fcb'      => 'barcelona',
    'man utd'  => 'manchester united',
    'man u'    => 'manchester united',
    'mufc'     => 'manchester united',
    'man city' => 'manchester city',
    'mcfc'     => 'manchester city',
    'spurs'    => 'tottenham hotspur',
    'bvb'      => 'borussia dortmund',
    'bayern'   => 'bayern munich',
    'real'     => 'real madrid',
    'rmcf'     => 'real madrid',
    'atleti'   => 'atletico madrid',
    'inter'    => 'inter milan',
    'juve'     => 'juventus',
    'holland'  => 'netherlands',
    'usmnt'    => 'usa',
    'cr7'      => 'cristiano ronaldo',
    'vini'     => 'vinicius',
    'wc 2026'  => '2026 world cup',
    'wc26'     => '2026 world cup',
    'gk'       => 'goalkeeper',
    'ls'       => 'long sleeve',
];

function js_expand_search_query(string $raw): string {
    $clean = trim(preg_replace('/\s+/', ' ', $raw) ?? '');
    $low   = strtolower($clean);
    if (isset(JS_SEARCH_SYNONYMS[$low])) {
        return JS_SEARCH_SYNONYMS[$low];
    }
    return $clean;
}

/**
 * Expand synonym queries on standard WordPress product search pages too.
 */
add_action('pre_get_posts', static function (WP_Query $query): void {
    if (is_admin() || !$query->is_main_query() || !$query->is_search()) {
        return;
    }
    $s = (string) $query->get('s');
    if ($s === '') {
        return;
    }
    $expanded = js_expand_search_query($s);
    if ($expanded !== $s) {
        $query->set('s', $expanded);
    }
});

/**
 * Register lightweight public read-only live search endpoint.
 */
add_action('rest_api_init', static function (): void {
    register_rest_route('jerseysmiths/v1', '/search', [
        'methods'             => WP_REST_Server::READABLE,
        'permission_callback' => '__return_true',
        'args'                => [
            'q' => [
                'type'              => 'string',
                'required'          => true,
                'sanitize_callback' => 'sanitize_text_field',
            ],
        ],
        'callback'            => static function (WP_REST_Request $request): WP_REST_Response {
            $raw = trim((string) $request->get_param('q'));
            if (mb_strlen($raw, 'UTF-8') < 2) {
                return new WP_REST_Response(['teams' => [], 'players' => [], 'products' => []], 200);
            }

            $term = js_expand_search_query($raw);

            // 1. Matching categories (teams & leagues)
            $teams = [];
            if (taxonomy_exists('product_cat')) {
                $cat_matches = get_terms([
                    'taxonomy'   => 'product_cat',
                    'hide_empty' => true,
                    'search'     => $term,
                    'number'     => 5,
                    'orderby'    => 'count',
                    'order'      => 'DESC',
                ]);
                if (!is_wp_error($cat_matches)) {
                    foreach ($cat_matches as $c) {
                        $url = get_term_link($c);
                        if (!is_wp_error($url)) {
                            $teams[] = [
                                'name'  => $c->name,
                                'count' => (int) $c->count,
                                'url'   => (string) $url,
                            ];
                        }
                    }
                }
            }

            // 2. Matching star players
            $players = [];
            if (taxonomy_exists('pa_player')) {
                $player_matches = get_terms([
                    'taxonomy'   => 'pa_player',
                    'hide_empty' => true,
                    'search'     => $term,
                    'number'     => 4,
                    'orderby'    => 'count',
                    'order'      => 'DESC',
                ]);
                if (!is_wp_error($player_matches)) {
                    foreach ($player_matches as $pl) {
                        $players[] = [
                            'name'  => $pl->name,
                            'count' => (int) $pl->count,
                            'url'   => js_filter_url('player', $pl->slug),
                        ];
                    }
                }
            }

            // 3. Matching published products
            $products = [];
            $q = new WP_Query([
                'post_type'      => 'product',
                'post_status'    => 'publish',
                's'              => $term,
                'posts_per_page' => 6,
                'no_found_rows'  => true,
            ]);
            if ($q->have_posts()) {
                while ($q->have_posts()) {
                    $q->the_post();
                    $prod = wc_get_product(get_the_ID());
                    if (!$prod instanceof WC_Product) {
                        continue;
                    }
                    $img_id = (int) $prod->get_image_id();
                    $thumb  = $img_id > 0 ? (string) wp_get_attachment_image_url($img_id, 'woocommerce_gallery_thumbnail') : '';
                    $raw_price = $prod->is_type('variable') && $prod instanceof WC_Product_Variable
                        ? (float) $prod->get_variation_price('min', true)
                        : (float) $prod->get_price();
                    $price_str = $raw_price > 0
                        ? html_entity_decode(wp_strip_all_tags(wc_price($raw_price)), ENT_QUOTES, 'UTF-8')
                        : '';
                    $products[] = [
                        'id'    => $prod->get_id(),
                        'title' => $prod->get_name(),
                        'url'   => (string) get_permalink($prod->get_id()),
                        'price' => $price_str,
                        'thumb' => $thumb,
                        'meta'  => trim(implode(' · ', array_filter([
                            js_first_term_name($prod->get_id(), 'pa_audience'),
                            js_first_term_name($prod->get_id(), 'pa_cut'),
                        ]))),
                    ];
                }
                wp_reset_postdata();
            }

            return new WP_REST_Response([
                'query'    => $raw,
                'expanded' => $term,
                'teams'    => $teams,
                'players'  => $players,
                'products' => $products,
            ], 200);
        },
    ]);
});
