<?php
/**
 * Multi-facet Shop & Category filter engine for JerseySmiths (js_* parameters).
 *
 * Supports OR within a single facet and AND across facets, clean toggle URLs,
 * quick-slice pills on category pages, and automatic SEO Control compatibility.
 *
 * @package JerseySmiths
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

const JS_TAX_FACETS = [
    'type'     => ['taxonomy' => 'pa_product_type', 'label' => 'Category',   'limit' => 12, 'style' => 'list'],
    'audience' => ['taxonomy' => 'pa_audience',     'label' => 'Audience',   'limit' => 8,  'style' => 'pills'],
    'edition'  => ['taxonomy' => 'pa_edition',      'label' => 'Kit Edition','limit' => 10, 'style' => 'list'],
    'cut'      => ['taxonomy' => 'pa_cut',          'label' => 'Version',    'limit' => 6,  'style' => 'list'],
    'sleeve'   => ['taxonomy' => 'pa_sleeve',       'label' => 'Sleeve',     'limit' => 6,  'style' => 'pills'],
    'size'     => ['taxonomy' => 'pa_size',         'label' => 'Size',       'limit' => 16, 'style' => 'pills'],
    'color'    => ['taxonomy' => 'pa_color_family', 'label' => 'Color',      'limit' => 16, 'style' => 'swatch'],
    'team'     => ['taxonomy' => 'pa_team',         'label' => 'Team',       'limit' => 18, 'style' => 'search'],
    'player'   => ['taxonomy' => 'pa_player',       'label' => 'Player',     'limit' => 18, 'style' => 'search'],
    'season'   => ['taxonomy' => 'pa_season_group', 'label' => 'Season',     'limit' => 8,  'style' => 'list'],
];

const JS_PRICE_TIERS = [
    'under-35' => ['label' => 'Under $35', 'min' => 0.0,  'max' => 34.99],
    '35-45'    => ['label' => '$35 – $45', 'min' => 35.0, 'max' => 44.99],
    '45-60'    => ['label' => '$45 – $60', 'min' => 45.0, 'max' => 59.99],
    '60-plus'  => ['label' => '$60+',      'min' => 60.0, 'max' => null],
];

const JS_COLOR_SWATCH_HEX = [
    'white'      => '#F8FAFC',
    'black'      => '#111827',
    'blue'       => '#1D4ED8',
    'navy'       => '#1E3A5F',
    'red'        => '#DC2626',
    'green'      => '#15803D',
    'yellow'     => '#EAB308',
    'gray'       => '#6B7280',
    'cream'      => '#F5F0E1',
    'pink'       => '#EC4899',
    'purple'     => '#6D28D9',
    'orange'     => '#EA580C',
    'teal'       => '#0D9488',
    'brown'      => '#78350F',
    'multicolor' => '#6366F1',
];

/**
 * Parse active js_* filters from $_GET safely.
 */
function js_get_active_filters(): array {
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $active = [];
    foreach (JS_TAX_FACETS as $key => $cfg) {
        $param = 'js_' . $key;
        if (!isset($_GET[$param])) {
            continue;
        }
        $raw  = wp_unslash($_GET[$param]);
        $vals = is_array($raw) ? $raw : explode(',', (string) $raw);
        $vals = array_values(array_unique(array_filter(array_map('sanitize_title', $vals))));
        if (!empty($vals)) {
            $active[$key] = $vals;
        }
    }

    if (!empty($_GET['js_price'])) {
        $tier = sanitize_title((string) wp_unslash($_GET['js_price']));
        if (isset(JS_PRICE_TIERS[$tier])) {
            $active['price'] = $tier;
        }
    }

    if (!empty($_GET['js_custom'])) {
        $active['custom'] = '1';
    }

    return $cached = $active;
}

/**
 * Apply active js_* filters to WooCommerce main catalog query.
 */
add_action('woocommerce_product_query', static function (WP_Query $query): void {
    if (is_admin() || !$query->is_main_query()) {
        return;
    }

    $active = js_get_active_filters();
    if (empty($active)) {
        return;
    }

    $tax_query = (array) $query->get('tax_query');
    foreach (JS_TAX_FACETS as $key => $cfg) {
        if (empty($active[$key]) || !taxonomy_exists($cfg['taxonomy'])) {
            continue;
        }
        $tax_query[] = [
            'taxonomy' => $cfg['taxonomy'],
            'field'    => 'slug',
            'terms'    => $active[$key],
            'operator' => 'IN',
        ];
    }
    if (!empty($tax_query)) {
        if (!isset($tax_query['relation'])) {
            $tax_query['relation'] = 'AND';
        }
        $query->set('tax_query', $tax_query);
    }

    $meta_query = (array) $query->get('meta_query');
    if (!empty($active['price']) && isset(JS_PRICE_TIERS[$active['price']])) {
        $tier = JS_PRICE_TIERS[$active['price']];
        if ($tier['max'] !== null) {
            $meta_query[] = [
                'key'     => '_price',
                'value'   => [$tier['min'], $tier['max']],
                'compare' => 'BETWEEN',
                'type'    => 'NUMERIC',
            ];
        } else {
            $meta_query[] = [
                'key'     => '_price',
                'value'   => $tier['min'],
                'compare' => '>=',
                'type'    => 'NUMERIC',
            ];
        }
    }

    if (!empty($active['custom'])) {
        $meta_query[] = [
            'key'     => '_js_is_custom',
            'value'   => 'yes',
            'compare' => '=',
        ];
    }

    if (!empty($meta_query)) {
        if (!isset($meta_query['relation'])) {
            $meta_query['relation'] = 'AND';
        }
        $query->set('meta_query', $meta_query);
    }
}, 20);

/**
 * Current archive base URL without pagination or js_* filter params.
 */
function js_current_catalog_base_url(): string {
    if (function_exists('is_product_category') && is_product_category()) {
        $term = get_queried_object();
        if ($term instanceof WP_Term) {
            $link = get_term_link($term);
            if (!is_wp_error($link)) {
                return (string) $link;
            }
        }
    }
    if (function_exists('is_product_taxonomy') && is_product_taxonomy()) {
        $term = get_queried_object();
        if ($term instanceof WP_Term) {
            $link = get_term_link($term);
            if (!is_wp_error($link)) {
                return (string) $link;
            }
        }
    }
    return function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : home_url('/shop/');
}

/**
 * Build a Shop (or base URL) link with one single js_* filter applied.
 */
function js_filter_url(string $key, string $value, ?string $base_url = null): string {
    $base = $base_url ?? (function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : home_url('/shop/'));
    if ($key === 'price') {
        return (string) add_query_arg('js_price', sanitize_title($value), $base);
    }
    if ($key === 'custom') {
        return (string) add_query_arg('js_custom', '1', $base);
    }
    return (string) add_query_arg('js_' . $key, sanitize_title($value), $base);
}

/**
 * Toggle a single facet value on top of current active filters, resetting pagination to page 1.
 */
function js_filter_toggle_url(string $key, string $value): string {
    $base   = js_current_catalog_base_url();
    $active = js_get_active_filters();
    $slug   = sanitize_title($value);

    $params = [];
    if (!empty($_GET['orderby'])) {
        $params['orderby'] = sanitize_key((string) wp_unslash($_GET['orderby']));
    }
    if (!empty($_GET['s'])) {
        $params['s']         = sanitize_text_field((string) wp_unslash($_GET['s']));
        $params['post_type'] = 'product';
    }

    if ($key === 'price') {
        if (($active['price'] ?? '') !== $slug) {
            $params['js_price'] = $slug;
        }
    } elseif (!empty($active['price'])) {
        $params['js_price'] = $active['price'];
    }

    if ($key === 'custom') {
        if (empty($active['custom'])) {
            $params['js_custom'] = '1';
        }
    } elseif (!empty($active['custom'])) {
        $params['js_custom'] = '1';
    }

    foreach (JS_TAX_FACETS as $fkey => $cfg) {
        $vals = $active[$fkey] ?? [];
        if ($fkey === $key) {
            if (in_array($slug, $vals, true)) {
                $vals = array_values(array_diff($vals, [$slug]));
            } else {
                $vals[] = $slug;
            }
        }
        if (!empty($vals)) {
            sort($vals);
            $params['js_' . $fkey] = implode(',', $vals);
        }
    }

    return empty($params) ? $base : (string) add_query_arg($params, $base);
}

/**
 * Check if current category is a leaf team category (so we hide redundant pa_team facet).
 */
function js_is_single_team_category(): bool {
    if (!function_exists('is_product_category') || !is_product_category()) {
        return false;
    }
    $term = get_queried_object();
    if (!$term instanceof WP_Term || (int) $term->parent === 0) {
        return false;
    }
    $children = get_term_children($term->term_id, 'product_cat');
    return empty($children) || is_wp_error($children);
}

/**
 * Get terms available for a facet inside the current catalog context (fast term query).
 *
 * @return WP_Term[]
 */
function js_get_facet_terms(string $facet_key): array {
    if (!isset(JS_TAX_FACETS[$facet_key])) {
        return [];
    }
    $cfg = JS_TAX_FACETS[$facet_key];
    if (!taxonomy_exists($cfg['taxonomy'])) {
        return [];
    }

    $args = [
        'taxonomy'   => $cfg['taxonomy'],
        'hide_empty' => true,
        'number'     => $cfg['limit'],
    ];

    if ($facet_key === 'size') {
        $args['orderby']  = 'meta_value_num';
        $args['meta_key'] = 'order';
        $args['order']    = 'ASC';
    } else {
        $args['orderby'] = 'count';
        $args['order']   = 'DESC';
    }

    $terms = get_terms($args);
    if (is_wp_error($terms) || empty($terms)) {
        // Fallback without meta_key if order meta isn't set on every size term
        unset($args['meta_key']);
        $args['orderby'] = 'count';
        $args['order']   = 'DESC';
        $terms = get_terms($args);
    }

    return is_wp_error($terms) ? [] : $terms;
}

/**
 * Return active filter chips for display above product grid.
 *
 * @return array<int, array{label:string, remove_url:string}>
 */
function js_get_active_filter_chips(): array {
    $active = js_get_active_filters();
    $chips  = [];

    foreach (JS_TAX_FACETS as $key => $cfg) {
        if (empty($active[$key]) || !taxonomy_exists($cfg['taxonomy'])) {
            continue;
        }
        foreach ($active[$key] as $slug) {
            $term = get_term_by('slug', $slug, $cfg['taxonomy']);
            $name = ($term instanceof WP_Term) ? $term->name : ucwords(str_replace('-', ' ', $slug));
            $chips[] = [
                'label'      => $cfg['label'] . ': ' . $name,
                'remove_url' => js_filter_toggle_url($key, $slug),
            ];
        }
    }

    if (!empty($active['price']) && isset(JS_PRICE_TIERS[$active['price']])) {
        $chips[] = [
            'label'      => __('Price', 'jerseysmiths') . ': ' . JS_PRICE_TIERS[$active['price']]['label'],
            'remove_url' => js_filter_toggle_url('price', $active['price']),
        ];
    }

    if (!empty($active['custom'])) {
        $chips[] = [
            'label'      => __('Custom Printable', 'jerseysmiths'),
            'remove_url' => js_filter_toggle_url('custom', '1'),
        ];
    }

    return $chips;
}

/**
 * Quick-slice pills shown at the top of Category & Shop pages.
 *
 * @return array<int, array{label:string, url:string, active:bool}>
 */
function js_get_quick_slice_pills(): array {
    $active = js_get_active_filters();
    $base   = js_current_catalog_base_url();

    $pills = [
        [
            'label'  => __('All Kits', 'jerseysmiths'),
            'url'    => $base,
            'active' => empty($active),
        ],
        [
            'label'  => __('Home', 'jerseysmiths'),
            'url'    => js_filter_url('edition', 'home', $base),
            'active' => in_array('home', $active['edition'] ?? [], true),
        ],
        [
            'label'  => __('Away', 'jerseysmiths'),
            'url'    => js_filter_url('edition', 'away', $base),
            'active' => in_array('away', $active['edition'] ?? [], true),
        ],
        [
            'label'  => __('Third / Fourth', 'jerseysmiths'),
            'url'    => js_filter_url('edition', 'third-fourth', $base),
            'active' => in_array('third-fourth', $active['edition'] ?? [], true),
        ],
        [
            'label'  => __('Player Version', 'jerseysmiths'),
            'url'    => js_filter_url('cut', 'player-version', $base),
            'active' => in_array('player-version', $active['cut'] ?? [], true),
        ],
        [
            'label'  => __('Long Sleeve', 'jerseysmiths'),
            'url'    => js_filter_url('sleeve', 'long-sleeve', $base),
            'active' => in_array('long-sleeve', $active['sleeve'] ?? [], true),
        ],
        [
            'label'  => __('Kids & Youth', 'jerseysmiths'),
            'url'    => js_filter_url('audience', 'kids', $base),
            'active' => in_array('kids', $active['audience'] ?? [], true),
        ],
        [
            'label'  => __("Women's", 'jerseysmiths'),
            'url'    => js_filter_url('audience', 'women', $base),
            'active' => in_array('women', $active['audience'] ?? [], true),
        ],
        [
            'label'  => __('Custom', 'jerseysmiths'),
            'url'    => js_filter_url('custom', '1', $base),
            'active' => !empty($active['custom']),
        ],
    ];

    return $pills;
}
