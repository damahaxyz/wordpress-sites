<?php
/**
 * HoopGrid theme bootstrap.
 *
 * @package HoopGrid
 */

if (!defined('ABSPATH')) {
    exit;
}

define('HOOPGRID_VERSION', '1.0.0');

add_action('after_setup_theme', static function (): void {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo', [
        'height'      => 48,
        'width'       => 200,
        'flex-height' => true,
        'flex-width'  => true,
    ]);
    add_theme_support('html5', ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script']);
    add_theme_support('woocommerce', [
        'thumbnail_image_width' => 600,
        'single_image_width'    => 900,
        'product_grid'          => [
            'default_rows'    => 4,
            'min_rows'        => 1,
            'default_columns' => 4,
            'min_columns'     => 2,
            'max_columns'     => 4,
        ],
    ]);
    add_theme_support('wc-product-gallery-zoom');
    add_theme_support('wc-product-gallery-lightbox');
    add_theme_support('wc-product-gallery-slider');
    add_theme_support('mutisite-campaign', [
        'scope' => 'home',
        'slots' => ['hero'],
    ]);

    register_nav_menus([
        'primary' => __('Primary Navigation', 'hoopgrid'),
        'footer'  => __('Footer Links', 'hoopgrid'),
    ]);
});

add_action('wp_enqueue_scripts', static function (): void {
    $uri = get_template_directory_uri();
    $dir = get_template_directory();

    $css_ver = file_exists($dir . '/assets/hoopgrid.css') ? (string) filemtime($dir . '/assets/hoopgrid.css') : HOOPGRID_VERSION;
    wp_enqueue_style('hoopgrid-main', $uri . '/assets/hoopgrid.css', [], $css_ver);

    $js_ver = file_exists($dir . '/assets/hoopgrid.js') ? (string) filemtime($dir . '/assets/hoopgrid.js') : HOOPGRID_VERSION;
    wp_enqueue_script('hoopgrid-main', $uri . '/assets/hoopgrid.js', [], $js_ver, true);
    wp_localize_script('hoopgrid-main', 'HoopGridConfig', [
        'shopUrl'         => function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/'),
        'homeUrl'         => home_url('/'),
        'searchEndpoint'  => rest_url('hoopgrid/v1/search'),
        'popularSearches' => function_exists('hoopgrid_get_popular_searches') ? hoopgrid_get_popular_searches() : [],
    ]);
});

// Remove WooCommerce's dedicated Login button group from the Coming Soon template.
add_filter('render_block_core/buttons', static function (string $content, array $block): string {
    $classes = wp_parse_list($block['attrs']['className'] ?? '');

    return in_array('woocommerce-coming-soon-header-login', $classes, true) ? '' : $content;
}, 10, 2);

/**
 * Helper: get NBA division -> teams category hierarchy from current store.
 */
function hoopgrid_get_division_tree(): array {
    if (!taxonomy_exists('product_cat')) {
        return [];
    }
    $division_slugs = ['atlantic', 'central', 'southeast', 'northwest', 'pacific', 'southwest'];
    $tree = [];
    foreach ($division_slugs as $slug) {
        $parent = get_term_by('slug', $slug, 'product_cat');
        if (!$parent || is_wp_error($parent)) {
            continue;
        }
        $children = get_terms([
            'taxonomy'   => 'product_cat',
            'parent'     => (int) $parent->term_id,
            'hide_empty' => false,
            'orderby'    => 'name',
            'order'      => 'ASC',
        ]);
        if (is_wp_error($children)) {
            $children = [];
        }
        $tree[] = [
            'division' => $parent,
            'teams'    => $children,
        ];
    }
    return $tree;
}

/**
 * Helper: get top players from pa_player global attribute.
 */
function hoopgrid_get_top_players(int $limit = 12): array {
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
 * Helper: get 1 real published jersey thumbnail URL per pa_player term (cached, single query).
 *
 * @param WP_Term[] $terms
 * @return array<int, string> Map of term_id => thumbnail URL
 */
function hoopgrid_get_player_thumb_map(array $terms): array {
    if (empty($terms)) {
        return [];
    }
    $tt_ids = [];
    $tt_to_term = [];
    foreach ($terms as $t) {
        if ($t instanceof WP_Term) {
            $tt_ids[] = (int) $t->term_taxonomy_id;
            $tt_to_term[(int) $t->term_taxonomy_id] = (int) $t->term_id;
        }
    }
    if (empty($tt_ids)) {
        return [];
    }

    $cache_key = 'player_thumbs_' . md5(implode(',', $tt_ids));
    $cached    = wp_cache_get($cache_key, 'hoopgrid_home');
    if (is_array($cached)) {
        return $cached;
    }

    global $wpdb;
    $in_sql = implode(',', array_map('intval', $tt_ids));
    $rows   = $wpdb->get_results(
        "SELECT tr.term_taxonomy_id, MAX(CAST(pm.meta_value AS UNSIGNED)) AS thumb_id
         FROM {$wpdb->term_relationships} tr
         INNER JOIN {$wpdb->posts} p
           ON tr.object_id = p.ID AND p.post_type = 'product' AND p.post_status = 'publish'
         INNER JOIN {$wpdb->postmeta} pm
           ON p.ID = pm.post_id AND pm.meta_key = '_thumbnail_id' AND pm.meta_value <> ''
         WHERE tr.term_taxonomy_id IN ({$in_sql})
         GROUP BY tr.term_taxonomy_id",
        ARRAY_A
    );

    $map = [];
    if (is_array($rows)) {
        foreach ($rows as $row) {
            $tt_id    = (int) $row['term_taxonomy_id'];
            $thumb_id = (int) $row['thumb_id'];
            if ($thumb_id > 0 && isset($tt_to_term[$tt_id])) {
                $url = wp_get_attachment_image_url($thumb_id, 'woocommerce_thumbnail');
                if ($url) {
                    $map[$tt_to_term[$tt_id]] = (string) $url;
                }
            }
        }
    }

    wp_cache_set($cache_key, $map, 'hoopgrid_home', 3600);
    return $map;
}

/**
 * Helper: get 1 real published jersey thumbnail URL per team product_cat term (cached, single query).
 *
 * @param array<int, array{division: WP_Term, teams: WP_Term[]}> $divisions
 * @return array<int, string> Map of term_id => thumbnail URL
 */
function hoopgrid_get_team_thumb_map(array $divisions): array {
    $team_terms = [];
    foreach ($divisions as $group) {
        if (!empty($group['teams']) && is_array($group['teams'])) {
            foreach ($group['teams'] as $t) {
                if ($t instanceof WP_Term) {
                    $team_terms[(int) $t->term_id] = $t;
                }
            }
        }
    }
    if (empty($team_terms)) {
        return [];
    }

    $cache_key = 'team_thumbs_' . md5(implode(',', array_keys($team_terms)));
    $cached    = wp_cache_get($cache_key, 'hoopgrid_home');
    if (is_array($cached)) {
        return $cached;
    }

    $map        = [];
    $tt_ids     = [];
    $tt_to_term = [];

    foreach ($team_terms as $term_id => $t) {
        $cat_thumb_id = (int) get_term_meta($term_id, 'thumbnail_id', true);
        if ($cat_thumb_id > 0) {
            $url = wp_get_attachment_image_url($cat_thumb_id, 'woocommerce_thumbnail');
            if ($url) {
                $map[$term_id] = (string) $url;
                continue;
            }
        }
        $tt_ids[] = (int) $t->term_taxonomy_id;
        $tt_to_term[(int) $t->term_taxonomy_id] = $term_id;
    }

    if (!empty($tt_ids)) {
        global $wpdb;
        $in_sql = implode(',', array_map('intval', $tt_ids));
        $rows   = $wpdb->get_results(
            "SELECT tr.term_taxonomy_id, MAX(CAST(pm.meta_value AS UNSIGNED)) AS thumb_id
             FROM {$wpdb->term_relationships} tr
             INNER JOIN {$wpdb->posts} p
               ON tr.object_id = p.ID AND p.post_type = 'product' AND p.post_status = 'publish'
             INNER JOIN {$wpdb->postmeta} pm
               ON p.ID = pm.post_id AND pm.meta_key = '_thumbnail_id' AND pm.meta_value <> ''
             WHERE tr.term_taxonomy_id IN ({$in_sql})
             GROUP BY tr.term_taxonomy_id",
            ARRAY_A
        );

        if (is_array($rows)) {
            foreach ($rows as $row) {
                $tt_id    = (int) $row['term_taxonomy_id'];
                $thumb_id = (int) $row['thumb_id'];
                if ($thumb_id > 0 && isset($tt_to_term[$tt_id])) {
                    $url = wp_get_attachment_image_url($thumb_id, 'woocommerce_thumbnail');
                    if ($url) {
                        $map[$tt_to_term[$tt_id]] = (string) $url;
                    }
                }
            }
        }
    }

    wp_cache_set($cache_key, $map, 'hoopgrid_home', 3600);
    return $map;
}

/**
 * Helper: build a shop filter URL for a single facet.
 */
function hoopgrid_filter_url(string $facet, string $value): string {
    $base = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
    return add_query_arg(['hg_' . $facet => [$value]], $base);
}

/**
 * Helper: dynamically read published catalog counts (products, custom styles, active players) with object cache.
 *
 * @return array{products:int,custom:int,players:int,products_label:string,custom_label:string,players_label:string}
 */
function hoopgrid_get_catalog_counts(): array {
    $cached = wp_cache_get('catalog_counts', 'hoopgrid_home');
    if (is_array($cached)) {
        return $cached;
    }

    global $wpdb;
    $products = (int) $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish'"
    );
    $custom = (int) $wpdb->get_var(
        "SELECT COUNT(DISTINCT p.ID)
         FROM {$wpdb->posts} p
         INNER JOIN {$wpdb->postmeta} pm
           ON pm.post_id = p.ID AND pm.meta_key = '_msp_personalization_enabled' AND pm.meta_value = 'yes'
         WHERE p.post_type = 'product' AND p.post_status = 'publish'"
    );
    $players = (int) $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->term_taxonomy} WHERE taxonomy = 'pa_player' AND count > 0"
    );

    $fmt = static function (int $n, int $step): string {
        if ($n >= $step) {
            return number_format_i18n((int) (floor($n / $step) * $step)) . '+';
        }
        return number_format_i18n($n);
    };

    $counts = [
        'products'       => $products,
        'custom'         => $custom,
        'players'        => $players,
        'products_label' => $fmt($products, 100),
        'custom_label'   => $fmt($custom, 10),
        'players_label'  => $fmt($players, 10),
    ];

    wp_cache_set('catalog_counts', $counts, 'hoopgrid_home', 900);
    return $counts;
}

/**
 * Helper: fetch cached product IDs for homepage showcase tabs and custom spotlight.
 *
 * @return int[]
 */
function hoopgrid_get_showcase_product_ids(string $tab, int $limit = 8): array {
    $cache_key = 'showcase_' . $tab . '_' . $limit;
    $cached    = wp_cache_get($cache_key, 'hoopgrid_home');
    if (is_array($cached)) {
        return $cached;
    }

    $args = [
        'post_type'           => 'product',
        'post_status'         => 'publish',
        'posts_per_page'      => $limit,
        'fields'              => 'ids',
        'ignore_sticky_posts' => true,
        'no_found_rows'       => true,
        'orderby'             => 'date',
        'order'               => 'DESC',
    ];

    if ($tab === 'city-edition' && taxonomy_exists('pa_edition')) {
        $args['tax_query'] = [[
            'taxonomy' => 'pa_edition',
            'field'    => 'slug',
            'terms'    => ['city-edition'],
        ]];
    } elseif ($tab === 'hardwood-classics' && taxonomy_exists('pa_edition')) {
        $args['tax_query'] = [[
            'taxonomy' => 'pa_edition',
            'field'    => 'slug',
            'terms'    => ['hardwood-classics'],
        ]];
    } elseif ($tab === 'youth' && taxonomy_exists('pa_audience')) {
        $args['tax_query'] = [[
            'taxonomy' => 'pa_audience',
            'field'    => 'slug',
            'terms'    => ['youth', 'kids'],
        ]];
    } elseif ($tab === 'custom') {
        $args['meta_query'] = [[
            'key'   => '_msp_personalization_enabled',
            'value' => 'yes',
        ]];
    }

    $ids = array_map('intval', get_posts($args));
    wp_cache_set($cache_key, $ids, 'hoopgrid_home', 900);
    return $ids;
}

/**
 * Helper: render a WooCommerce product grid from a list of product IDs.
 *
 * @param int[] $ids
 */
function hoopgrid_render_product_grid_by_ids(array $ids, int $columns = 4): void {
    if (empty($ids) || !function_exists('wc_get_template_part')) {
        return;
    }
    $q = new WP_Query([
        'post_type'           => 'product',
        'post_status'         => 'publish',
        'post__in'            => $ids,
        'orderby'             => 'post__in',
        'posts_per_page'      => count($ids),
        'ignore_sticky_posts' => true,
        'no_found_rows'       => true,
    ]);
    if (!$q->have_posts()) {
        return;
    }
    echo '<div class="woocommerce columns-' . (int) $columns . '">';
    echo '<ul class="products columns-' . (int) $columns . '">';
    while ($q->have_posts()) {
        $q->the_post();
        wc_get_template_part('content', 'product');
    }
    echo '</ul></div>';
    wp_reset_postdata();
}

// Keep WooCommerce cart badge updated on AJAX fragments.
add_filter('woocommerce_add_to_cart_fragments', static function (array $fragments): array {
    $count = function_exists('WC') && WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
    $label = $count > 99 ? '99+' : (string) $count;
    $hidden = $count === 0 ? ' is-empty' : '';
    $fragments['span.hg-cart-badge'] = '<span class="hg-cart-badge' . $hidden . '">' . esc_html($label) . '</span>';
    return $fragments;
});

// Modern chevron Prev/Next controls and compact mobile window for WooCommerce pagination.
add_filter('woocommerce_pagination_args', static function (array $args): array {
    $args['prev_text'] = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg><span class="hg-pg-label">' . esc_html__('Prev', 'hoopgrid') . '</span>';
    $args['next_text'] = '<span class="hg-pg-label">' . esc_html__('Next', 'hoopgrid') . '</span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>';
    $args['end_size']  = 1;
    $args['mid_size']  = 1;
    return $args;
});

require_once __DIR__ . '/inc/customizer.php';
require_once __DIR__ . '/inc/filters.php';
require_once __DIR__ . '/inc/product-card.php';
require_once __DIR__ . '/inc/product-page.php';
require_once __DIR__ . '/inc/commerce-pages.php';
require_once __DIR__ . '/inc/search.php';
require_once __DIR__ . '/inc/shop-collections.php';
require_once __DIR__ . '/inc/seo.php';
require_once __DIR__ . '/inc/team-seo-footer.php';
