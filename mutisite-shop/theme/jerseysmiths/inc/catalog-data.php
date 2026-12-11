<?php
/**
 * Soccer catalog hierarchy, navigation trees, players, swatches, and sizing data helpers.
 *
 * Reads live terms from the current store (never hardcodes site IDs, term IDs, or domains).
 *
 * @package JerseySmiths
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get the 2026 World Cup category and its child national team terms grouped for Mega Menu display.
 */
function js_get_world_cup_menu_data(): array {
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $empty = [
        'parent' => null,
        'groups' => [],
        'all'    => [],
    ];
    if (!taxonomy_exists('product_cat')) {
        return $cache = $empty;
    }

    $parent = get_term_by('slug', 'world-cup-2026', 'product_cat');
    if (!$parent instanceof WP_Term) {
        return $cache = $empty;
    }

    $children = get_terms([
        'taxonomy'   => 'product_cat',
        'parent'     => $parent->term_id,
        'hide_empty' => true,
        'orderby'    => 'count',
        'order'      => 'DESC',
    ]);
    if (is_wp_error($children) || empty($children)) {
        return $cache = ['parent' => $parent, 'groups' => [], 'all' => []];
    }

    $europe_top = ['england', 'france', 'spain', 'portugal', 'germany', 'italy'];
    $europe_ext = ['belgium', 'netherlands', 'denmark', 'croatia', 'scotland', 'switzerland'];

    $g1 = [];
    $g2 = [];
    $g3 = [];
    foreach ($children as $term) {
        if (in_array($term->slug, $europe_top, true)) {
            $g1[] = $term;
        } elseif (in_array($term->slug, $europe_ext, true)) {
            $g2[] = $term;
        } else {
            $g3[] = $term;
        }
    }

    $groups = [];
    if ($g1) {
        $groups[] = ['title' => __('Europe — Top Contenders', 'jerseysmiths'), 'terms' => $g1];
    }
    if ($g2) {
        $groups[] = ['title' => __('Europe — More Nations', 'jerseysmiths'), 'terms' => $g2];
    }
    if ($g3) {
        $groups[] = ['title' => __('Americas, Africa & Asia', 'jerseysmiths'), 'terms' => $g3];
    }

    return $cache = [
        'parent' => $parent,
        'groups' => $groups,
        'all'    => $children,
    ];
}

/**
 * Get the Clubs hierarchy (Leagues -> Club Teams) for the 6-column Clubs Mega Menu.
 */
function js_get_clubs_menu_data(): array {
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $empty = ['parent' => null, 'leagues' => [], 'all_clubs' => []];
    if (!taxonomy_exists('product_cat')) {
        return $cache = $empty;
    }

    $parent = get_term_by('slug', 'clubs', 'product_cat');
    if (!$parent instanceof WP_Term) {
        return $cache = $empty;
    }

    $league_order = ['premier-league', 'la-liga', 'bundesliga', 'serie-a', 'ligue-1', 'mls-and-americas', 'other-clubs'];
    $league_terms = get_terms([
        'taxonomy'   => 'product_cat',
        'parent'     => $parent->term_id,
        'hide_empty' => true,
    ]);
    if (is_wp_error($league_terms) || empty($league_terms)) {
        return $cache = ['parent' => $parent, 'leagues' => [], 'all_clubs' => []];
    }

    usort($league_terms, static function (WP_Term $a, WP_Term $b) use ($league_order): int {
        $ia = array_search($a->slug, $league_order, true);
        $ib = array_search($b->slug, $league_order, true);
        $ia = $ia === false ? 99 : $ia;
        $ib = $ib === false ? 99 : $ib;
        return $ia <=> $ib;
    });

    $leagues   = [];
    $all_clubs = [];
    foreach ($league_terms as $league) {
        $clubs = get_terms([
            'taxonomy'   => 'product_cat',
            'parent'     => $league->term_id,
            'hide_empty' => true,
            'orderby'    => 'count',
            'order'      => 'DESC',
        ]);
        $clubs = is_wp_error($clubs) ? [] : $clubs;
        foreach ($clubs as $c) {
            $all_clubs[] = $c;
        }
        $leagues[] = [
            'league' => $league,
            'clubs'  => $clubs,
        ];
    }

    usort($all_clubs, static fn(WP_Term $a, WP_Term $b): int => $b->count <=> $a->count);

    return $cache = [
        'parent'    => $parent,
        'leagues'   => $leagues,
        'all_clubs' => $all_clubs,
    ];
}

/**
 * Get top active star players from pa_player taxonomy for navigation & homepage.
 *
 * @return WP_Term[]
 */
function js_get_featured_players(int $limit = 12): array {
    if (!taxonomy_exists('pa_player')) {
        return [];
    }
    $terms = get_terms([
        'taxonomy'   => 'pa_player',
        'hide_empty' => true,
        'orderby'    => 'count',
        'order'      => 'DESC',
        'number'     => $limit,
    ]);
    return is_wp_error($terms) ? [] : $terms;
}

/**
 * Resolve a product category link safely by slug, falling back to Shop URL.
 */
function js_category_url(string $slug): string {
    $fallback = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
    if (!taxonomy_exists('product_cat')) {
        return $fallback;
    }
    $term = get_term_by('slug', $slug, 'product_cat');
    if (!$term instanceof WP_Term) {
        return $fallback;
    }
    $link = get_term_link($term);
    return is_wp_error($link) ? $fallback : (string) $link;
}

/**
 * Get sibling colorway products sharing the same _js_style_group_key.
 *
 * @return array<int, array{id:int, url:string, title:string, hex:string, color:string, current:bool}>
 */
function js_get_style_group_siblings(int $product_id, int $limit = 5): array {
    static $group_cache = [];

    $key = (string) get_post_meta($product_id, '_js_style_group_key', true);
    if ($key === '') {
        return [];
    }

    if (!isset($group_cache[$key])) {
        $ids = get_posts([
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => $limit + 1,
            'fields'         => 'ids',
            'orderby'        => 'ID',
            'order'          => 'ASC',
            'meta_key'       => '_js_style_group_key',
            'meta_value'     => $key,
            'no_found_rows'  => true,
        ]);

        $items = [];
        $seen_hex = [];
        foreach ($ids as $id) {
            $id  = (int) $id;
            $hex = (string) get_post_meta($id, '_js_color_hex', true);
            if ($hex === '') {
                $hex = '#0B3B2E';
            }
            $label = (string) get_post_meta($id, '_js_color_label', true);
            $items[] = [
                'id'    => $id,
                'url'   => (string) get_permalink($id),
                'title' => (string) get_the_title($id),
                'hex'   => $hex,
                'color' => $label ?: __('Colorway', 'jerseysmiths'),
            ];
            $seen_hex[$hex] = true;
        }
        $group_cache[$key] = count($items) > 1 ? $items : [];
    }

    $out = [];
    foreach ($group_cache[$key] as $item) {
        $item['current'] = ($item['id'] === $product_id);
        $out[] = $item;
    }
    return array_slice($out, 0, $limit);
}

/**
 * Get the first term name for a product taxonomy cleanly.
 */
function js_first_term_name(int $product_id, string $taxonomy): string {
    if (!taxonomy_exists($taxonomy)) {
        return '';
    }
    $terms = get_the_terms($product_id, $taxonomy);
    if (is_wp_error($terms) || empty($terms)) {
        return '';
    }
    return (string) $terms[0]->name;
}

/**
 * Get cut profile explanation for PDP fit & craft box.
 */
function js_get_cut_profile(string $cut_slug): array {
    $profiles = [
        'fan-version' => [
            'title' => __('Fan Version (Stadium Cut)', 'jerseysmiths'),
            'fit'   => __('Regular stadium fit engineered for everyday comfort — true to size.', 'jerseysmiths'),
            'craft' => __('Breathable performance polyester with stitched/woven crest and durable graphics.', 'jerseysmiths'),
        ],
        'player-version' => [
            'title' => __('Player Version (Authentic Match Cut)', 'jerseysmiths'),
            'fit'   => __('Athletic slim-fit match cut — we recommend sizing up 1 size for a relaxed drape.', 'jerseysmiths'),
            'craft' => __('Ultra-light moisture-wicking match fabric with heat-transferred crest and ventilation zones.', 'jerseysmiths'),
        ],
        'standard' => [
            'title' => __('Standard Athletic Apparel', 'jerseysmiths'),
            'fit'   => __('Standard athletic cut — check the size chart before ordering.', 'jerseysmiths'),
            'craft' => __('Durable training and match-day supporter apparel construction.', 'jerseysmiths'),
        ],
    ];
    return $profiles[$cut_slug] ?? $profiles['standard'];
}

/**
 * Get current store offer cards from Auto Apply Coupons safely (zero hardcoding).
 */
function js_get_store_offers(): array {
    $cards = function_exists('sa_aacscwc_offer_cards') ? (array) sa_aacscwc_offer_cards() : [];
    $note  = function_exists('sa_aacscwc_offer_note') ? (string) sa_aacscwc_offer_note() : '';
    $ship  = '';
    if (function_exists('sa_aacscwc_free_shipping_copy')) {
        $raw_ship = sa_aacscwc_free_shipping_copy();
        if (is_array($raw_ship) && !empty($raw_ship['title'])) {
            $ship = trim((string) $raw_ship['title'] . (!empty($raw_ship['detail']) ? ' — ' . (string) $raw_ship['detail'] : ''));
        } elseif (is_string($raw_ship)) {
            $ship = trim($raw_ship);
        }
    }
    return [
        'cards'    => $cards,
        'note'     => trim($note),
        'shipping' => $ship,
    ];
}

/**
 * Get Order Tracking URL if page exists, else My Account orders endpoint.
 */
function js_track_order_url(): string {
    $page = get_page_by_path('track-order');
    if ($page instanceof WP_Post && $page->post_status === 'publish') {
        return (string) get_permalink($page);
    }
    if (function_exists('wc_get_account_endpoint_url')) {
        return (string) wc_get_account_endpoint_url('orders');
    }
    return function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('myaccount') : home_url('/my-account/');
}
