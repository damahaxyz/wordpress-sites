<?php
/**
 * Native SEO Control 1.5.1 integration for JerseySmiths.
 *
 * Never duplicates <title>, <meta description>, canonical, or OG tags when SEO Control
 * is active — instead hooks SEO Control's public filters for js_* catalog parameters,
 * Shop archive metadata, featured filtered views, and deduplicated BreadcrumbList JSON-LD.
 *
 * @package JerseySmiths
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 1. Register `js_*` query parameters with SEO Control so un-whitelisted filtered
 *    Shop/Category URLs automatically receive `noindex` + clean canonical URL.
 */
add_filter('seo_control_catalog_query_pattern', static function (string $pattern): string {
    return '/^(?:orderby|js_[a-z0-9_-]+|cv_filter|hg_[a-z0-9_-]+|min_price|max_price|rating_filter|filter_stock_status|filter_[a-z0-9_-]+|query_type_[a-z0-9_-]+)$/';
});

/**
 * Resolve a human-readable single-filter descriptor from query args or current active filters.
 *
 * @return array{key:string, slug:string, label:string}|null
 */
function js_describe_single_filter_query(?array $query = null): ?array {
    $clean = [];
    if ($query === null) {
        if (!empty($_GET['orderby'])) {
            return null;
        }
        $active = js_get_active_filters();
        foreach ($active as $k => $v) {
            $clean[$k] = is_array($v) ? $v : [$v];
        }
    } else {
        foreach ($query as $k => $v) {
            if ($k === 'orderby') {
                return null;
            }
            if (str_starts_with((string) $k, 'js_')) {
                $clean[substr((string) $k, 3)] = is_array($v) ? $v : explode(',', (string) $v);
            }
        }
    }

    if (count($clean) !== 1) {
        return null;
    }

    $key  = (string) array_key_first($clean);
    $vals = array_values(array_filter(array_map('sanitize_title', $clean[$key])));
    if (count($vals) !== 1) {
        return null;
    }

    $slug = $vals[0];
    if ($key === 'custom') {
        return ['key' => 'custom', 'slug' => '1', 'label' => __('Custom Soccer Jerseys', 'jerseysmiths')];
    }
    if (isset(JS_TAX_FACETS[$key]) && taxonomy_exists(JS_TAX_FACETS[$key]['taxonomy'])) {
        $term = get_term_by('slug', $slug, JS_TAX_FACETS[$key]['taxonomy']);
        if ($term instanceof WP_Term) {
            return ['key' => $key, 'slug' => $slug, 'label' => (string) $term->name];
        }
    }
    return null;
}

/**
 * Shared copy builder for single-filter Shop and Category views so H1, <title>,
 * <meta description>, and visible breadcrumbs stay 100% consistent.
 *
 * @param array{key:string, slug:string, label:string} $desc
 * @return array{h1:string, title:string, description:string, crumb:string}
 */
function js_get_single_filter_copy(array $desc, ?WP_Term $cat_term = null): array {
    $key   = $desc['key'];
    $slug  = $desc['slug'];
    $label = $desc['label'];

    if ($cat_term instanceof WP_Term) {
        $cat_name = $cat_term->name;
        $h1 = match (true) {
            $key === 'audience' && $slug === 'kids'  => sprintf('%s Kids & Youth Soccer Kits', $cat_name),
            $key === 'audience' && $slug === 'women' => sprintf("%s Women's Soccer Jerseys", $cat_name),
            $key === 'audience' && $slug === 'men'   => sprintf("%s Men's Soccer Jerseys", $cat_name),
            $key === 'cut'                           => sprintf('%s %s Soccer Jerseys', $cat_name, $label),
            $key === 'sleeve'                        => sprintf('%s %s Soccer Jerseys', $cat_name, $label),
            $key === 'custom'                        => sprintf('Custom %s Soccer Jerseys', $cat_name),
            default                                  => sprintf('%s %s Soccer Kits', $cat_name, $label),
        };
        $description = match (true) {
            $key === 'audience' && $slug === 'kids'  => sprintf('Shop %s kids and youth soccer kits, mini full sets, and junior match jerseys in age-based sizes from 3–4Y through 14–16Y.', $cat_name),
            $key === 'audience' && $slug === 'women' => sprintf("Shop %s women's soccer jerseys in contoured stadium and match cuts across home, away, and third editions.", $cat_name),
            $key === 'sleeve' && $slug === 'long-sleeve' => sprintf('Explore %s long-sleeve soccer shirts in fan and player versions across home, away, and special editions.', $cat_name),
            $key === 'cut' && $slug === 'player-version' => sprintf('Compare %s Player Version authentic match jerseys engineered with athletic slim cuts and breathable performance knit.', $cat_name),
            default => sprintf('Browse %s %s kits and jerseys from the 2026 World Cup and 25/26–26/27 seasons in stadium and authentic cuts.', $cat_name, strtolower($label)),
        };

        return [
            'h1'          => $h1,
            'title'       => $h1,
            'description' => $description,
            'crumb'       => $label,
        ];
    }

    // Shop-level single-filter copy
    $h1 = match (true) {
        $key === 'player'                        => sprintf('%s Soccer Jerseys & Kits', $label),
        $key === 'cut' && $slug === 'player-version' => 'Player Version Soccer Jerseys (Authentic Cut)',
        $key === 'cut' && $slug === 'fan-version'    => 'Fan Version Soccer Jerseys (Stadium Cut)',
        $key === 'cut'                           => sprintf('%s Soccer Jerseys & Match Kits', $label),
        $key === 'sleeve'                        => sprintf('%s Soccer Jerseys', $label),
        $key === 'audience' && $slug === 'women' => "Women's Soccer Jerseys & Kits",
        $key === 'audience' && $slug === 'kids'  => 'Kids & Youth Soccer Jerseys & Full Kits',
        $key === 'audience' && $slug === 'men'   => "Men's Soccer Jerseys & Match Kits",
        $key === 'audience'                      => sprintf('%s Soccer Jerseys & Kits', $label),
        $key === 'edition'                       => sprintf('%s Soccer Jerseys', $label),
        $key === 'type'                          => sprintf('Soccer %s — 2026 World Cup & Club', $label),
        default                                  => $label,
    };

    $description = match (true) {
        $key === 'player' => sprintf('Shop %s club and national team soccer jerseys in fan and player versions, youth kits, and long-sleeve match shirts from the 2026 World Cup and 25/26–26/27 seasons.', $label),
        $key === 'cut' && $slug === 'player-version' => 'Compare Player Version authentic soccer jerseys across 2026 World Cup nations and top clubs with athletic slim cuts, heat-applied crests, and breathable match fabric.',
        $key === 'cut' && $slug === 'fan-version'    => 'Shop Fan Version stadium-cut soccer jerseys with a relaxed everyday fit and durable embroidered crests across 2026 World Cup nations and European clubs.',
        $key === 'cut' => sprintf('Compare %s soccer jerseys across 2026 World Cup nations and top European clubs in home, away, and third editions.', $label),
        $key === 'sleeve' && $slug === 'long-sleeve' => 'Explore long-sleeve 2026 World Cup and European club soccer shirts in fan and player cuts across men’s, women’s, and youth sizes.',
        $key === 'sleeve' => sprintf('Explore %s 2026 World Cup and club soccer shirts in fan and authentic cuts across men’s, women’s, and youth sizes.', $label),
        $key === 'audience' && $slug === 'women' => "Shop women's 2026 World Cup and club soccer jerseys in contoured stadium and match cuts across home, away, and third shirts.",
        $key === 'audience' && $slug === 'kids'  => 'Shop kids and youth soccer jerseys and full top-plus-shorts kits for 2026 World Cup national teams and global clubs in ages 3–16Y.',
        $key === 'audience' && $slug === 'men'   => "Shop men's 2026 World Cup and club soccer jerseys in fan and player versions from S to 3XL, including home, away, third, and long-sleeve shirts.",
        $key === 'audience' => sprintf('Find %s soccer jerseys, full kits, and training wear for 2026 World Cup national teams and leading global clubs.', $label),
        default => sprintf('Browse %s across 2026 World Cup national teams and European clubs in men’s, women’s, and kids’ sizes.', $label),
    };

    return [
        'h1'          => $h1,
        'title'       => $h1,
        'description' => $description,
        'crumb'       => $label,
    ];
}

/**
 * Check whether a candidate URL is currently whitelisted in SEO Control's featured_urls.
 */
function js_is_featured_url(string $candidate_url): bool {
    $settings = get_option('sitemap_control_settings', []);
    if (!is_array($settings) || empty($settings['enabled']) || empty($settings['featured_urls']) || !is_array($settings['featured_urls'])) {
        return false;
    }
    return in_array($candidate_url, $settings['featured_urls'], true);
}

/**
 * 2. Supply clean Shop archive & featured Shop filter SEO titles to SEO Control.
 */
add_filter('seo_control_shop_seo_title', static function (string $title, string $featured, array $query): string {
    if ($title !== '') {
        return $title;
    }

    if ($featured !== '') {
        $desc = js_describe_single_filter_query($query);
        if ($desc) {
            return js_get_single_filter_copy($desc)['title'];
        }
    }

    if (empty($query)) {
        return 'Shop 2026 World Cup & Club Soccer Jerseys';
    }

    return '';
}, 10, 3);

/**
 * 3. Supply clean Shop archive & featured Shop filter meta descriptions to SEO Control.
 */
add_filter('seo_control_shop_meta_description', static function (string $description, string $featured, array $query): string {
    if ($description !== '') {
        return $description;
    }

    if ($featured !== '') {
        $desc = js_describe_single_filter_query($query);
        if ($desc) {
            return js_get_single_filter_copy($desc)['description'];
        }
    }

    if (empty($query)) {
        return 'Browse 2026 World Cup national team and club soccer jerseys across Premier League, La Liga, Serie A, Bundesliga, Ligue 1, and MLS in fan and player cuts.';
    }

    return '';
}, 10, 3);

/**
 * 4. Supply featured category filter metadata (SEO Control 1.5.1+) when whitelisted.
 */
add_filter('seo_control_featured_category_metadata', static function (array $metadata, WP_Term $term, string $featured, array $query): array {
    $desc = js_describe_single_filter_query($query);
    if (!$desc) {
        return $metadata;
    }
    $copy = js_get_single_filter_copy($desc, $term);
    return [
        'title'       => $copy['title'],
        'description' => $copy['description'],
    ];
}, 10, 4);

/**
 * 5. Supply clean 3rd-level BreadcrumbList JSON-LD item ONLY on whitelisted featured Shop views
 *    (avoids signaling non-canonical URLs on un-whitelisted noindex filter combinations).
 */
add_filter('seo_control_shop_breadcrumb_item', static function ($item, string $shop_url) {
    $desc = js_describe_single_filter_query();
    if (!$desc) {
        return $item;
    }
    $candidate = js_filter_url($desc['key'], $desc['slug'], $shop_url);
    if (!js_is_featured_url($candidate)) {
        return $item;
    }
    return [
        'name' => $desc['label'],
        'item' => $candidate,
    ];
}, 10, 2);

/**
 * 6. Suppress WooCommerce's duplicate BreadcrumbList JSON-LD on /shop/ when SEO Control
 *    is active so Shop & featured Shop filter pages output exactly ONE BreadcrumbList.
 */
add_filter('woocommerce_structured_data_breadcrumblist', static function (array $markup): array {
    if (function_exists('is_shop') && is_shop() && !is_search() && class_exists(\SitemapControl\Structured_Data::class)) {
        return [];
    }
    return $markup;
}, 20);

/**
 * 7. Align visible WooCommerce breadcrumb on single-filter Shop/Category views.
 */
add_filter('woocommerce_get_breadcrumb', static function (array $crumbs): array {
    if (!function_exists('is_shop') || (!is_shop() && !is_product_category()) || is_search()) {
        return $crumbs;
    }
    $desc = js_describe_single_filter_query();
    if (!$desc) {
        return $crumbs;
    }
    // Make the previous tail crumb (Shop or Category) clickable before appending the active filter label
    $last_idx = count($crumbs) - 1;
    if ($last_idx >= 0 && empty($crumbs[$last_idx][1])) {
        $crumbs[$last_idx][1] = js_current_catalog_base_url();
    }
    $crumbs[] = [$desc['label'], ''];
    return $crumbs;
}, 20);

/**
 * 8. Supply structured soccer facts to SEO Control fallback product description generator
 *    (used only if a future product lacks a manual _seo_control_meta_description).
 */
add_filter('seo_control_product_description_facts', static function (array $facts, $product): array {
    if (!$product instanceof WC_Product) {
        return $facts;
    }
    $pid  = $product->get_id();
    $cut  = js_first_term_name($pid, 'pa_cut');
    $aud  = js_first_term_name($pid, 'pa_audience');
    $slv  = js_first_term_name($pid, 'pa_sleeve');
    if ($cut !== '') {
        $facts[] = $cut;
    }
    if ($aud !== '') {
        $facts[] = $aud;
    }
    if ($slv !== '') {
        $facts[] = $slv;
    }
    return array_values(array_unique($facts));
}, 10, 2);
