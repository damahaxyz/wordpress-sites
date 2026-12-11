<?php
/**
 * Plan A multi-facet Shop & Category filters (Player, Color, Cut, Price, Size, Audience, Edition, Season).
 *
 * @package HoopGrid
 */

if (!defined('ABSPATH')) {
    exit;
}

const HG_TAX_FACETS = [
    'player'       => ['taxonomy' => 'pa_player',       'label' => 'Player',   'limit' => 20, 'searchable' => true],
    'color_family' => ['taxonomy' => 'pa_color_family', 'label' => 'Color',    'limit' => 20, 'swatch' => true],
    'cut'          => ['taxonomy' => 'pa_cut',          'label' => 'Cut',      'limit' => 10],
    'size'         => ['taxonomy' => 'pa_size',         'label' => 'Size',     'limit' => 12, 'pills' => true],
    'audience'     => ['taxonomy' => 'pa_audience',     'label' => 'Audience', 'limit' => 10],
    'edition'      => ['taxonomy' => 'pa_edition',      'label' => 'Edition',  'limit' => 15],
    'season'       => ['taxonomy' => 'pa_season',       'label' => 'Season',   'limit' => 18],
];

const HG_COLOR_FAMILY_HEX = [
    'white'  => '#F8FAFC',
    'black'  => '#111827',
    'blue'   => '#1D4ED8',
    'red'    => '#DC2626',
    'purple' => '#6D28D9',
    'green'  => '#15803D',
    'yellow' => '#EAB308',
    'gray'   => '#6B7280',
    'teal'   => '#0D9488',
    'orange' => '#EA580C',
    'brown'  => '#78350F',
    'pink'   => '#EC4899',
];

const HG_PRICE_TIERS = [
    'under-35' => ['label' => 'Under $35', 'min' => 0,  'max' => 34.99],
    '35-55'    => ['label' => '$35 – $55', 'min' => 35, 'max' => 54.99],
    '55-75'    => ['label' => '$55 – $75', 'min' => 55, 'max' => 74.99],
    '75-plus'  => ['label' => '$75+',      'min' => 75, 'max' => null],
];

function hoopgrid_get_active_filters(): array {
    $active = [];
    foreach (HG_TAX_FACETS as $key => $cfg) {
        $param = 'hg_' . $key;
        if (!isset($_GET[$param])) {
            continue;
        }
        $raw  = wp_unslash($_GET[$param]);
        $vals = is_array($raw) ? $raw : [$raw];
        $vals = array_values(array_filter(array_map('sanitize_title', $vals)));
        if (!empty($vals)) {
            $active[$key] = $vals;
        }
    }
    if (!empty($_GET['hg_price_tier'])) {
        $tier = sanitize_title((string) wp_unslash($_GET['hg_price_tier']));
        if (isset(HG_PRICE_TIERS[$tier])) {
            $active['price_tier'] = $tier;
        }
    }
    if (isset($_GET['hg_min_price']) && $_GET['hg_min_price'] !== '') {
        $active['min_price'] = max(0, (float) wp_unslash($_GET['hg_min_price']));
    }
    if (isset($_GET['hg_max_price']) && $_GET['hg_max_price'] !== '') {
        $active['max_price'] = max(0, (float) wp_unslash($_GET['hg_max_price']));
    }
    return $active;
}

add_action('woocommerce_product_query', static function (WP_Query $query): void {
    if (is_admin() || !$query->is_main_query()) {
        return;
    }
    $active = hoopgrid_get_active_filters();
    if (empty($active)) {
        return;
    }

    // Taxonomy facets: OR within a facet, AND across facets.
    $tax_query = (array) $query->get('tax_query');
    foreach (HG_TAX_FACETS as $key => $cfg) {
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

    // Price filtering via _price meta (populated by WC_Product_Variable::sync).
    $min = $active['min_price'] ?? null;
    $max = $active['max_price'] ?? null;
    if (isset($active['price_tier'])) {
        $t   = HG_PRICE_TIERS[$active['price_tier']];
        $min = $min !== null ? $min : $t['min'];
        $max = $max !== null ? $max : $t['max'];
    }
    if ($min !== null || $max !== null) {
        $meta_query = (array) $query->get('meta_query');
        if ($min !== null && $max !== null) {
            $meta_query[] = [
                'key'     => '_price',
                'value'   => [$min, $max],
                'compare' => 'BETWEEN',
                'type'    => 'DECIMAL(10,2)',
            ];
        } elseif ($min !== null) {
            $meta_query[] = [
                'key'     => '_price',
                'value'   => $min,
                'compare' => '>=',
                'type'    => 'DECIMAL(10,2)',
            ];
        } elseif ($max !== null) {
            $meta_query[] = [
                'key'     => '_price',
                'value'   => $max,
                'compare' => '<=',
                'type'    => 'DECIMAL(10,2)',
            ];
        }
        $query->set('meta_query', $meta_query);
    }
});

function hoopgrid_current_archive_base_url(): string {
    if (is_tax('product_cat') || is_tax('product_tag') || is_tax()) {
        $obj = get_queried_object();
        if ($obj instanceof WP_Term) {
            $link = get_term_link($obj);
            if (!is_wp_error($link)) {
                return $link;
            }
        }
    }
    return function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
}

function hoopgrid_render_active_filter_chips(): void {
    $active = hoopgrid_get_active_filters();
    if (empty($active)) {
        return;
    }
    $base = hoopgrid_current_archive_base_url();
    echo '<div class="hg-active-filters" aria-label="' . esc_attr__('Active filters', 'hoopgrid') . '">';
    foreach ($active as $key => $val) {
        if ($key === 'price_tier' && isset(HG_PRICE_TIERS[$val])) {
            $remove_url = remove_query_arg('hg_price_tier');
            echo '<a class="hg-chip" href="' . esc_url($remove_url) . '">' . esc_html(HG_PRICE_TIERS[$val]['label']) . ' <span aria-hidden="true">&times;</span></a>';
            continue;
        }
        if ($key === 'min_price' || $key === 'max_price') {
            $prefix = $key === 'min_price' ? 'Min $' : 'Max $';
            $remove_url = remove_query_arg('hg_' . $key);
            echo '<a class="hg-chip" href="' . esc_url($remove_url) . '">' . esc_html($prefix . $val) . ' <span aria-hidden="true">&times;</span></a>';
            continue;
        }
        if (!isset(HG_TAX_FACETS[$key])) {
            continue;
        }
        $tax = HG_TAX_FACETS[$key]['taxonomy'];
        foreach ((array) $val as $slug) {
            $term  = get_term_by('slug', $slug, $tax);
            $label = $term ? $term->name : $slug;
            $remaining = array_values(array_diff((array) $val, [$slug]));
            $remove_url = empty($remaining)
                ? remove_query_arg('hg_' . $key)
                : add_query_arg('hg_' . $key, $remaining);
            echo '<a class="hg-chip" href="' . esc_url($remove_url) . '">' . esc_html(HG_TAX_FACETS[$key]['label'] . ': ' . $label) . ' <span aria-hidden="true">&times;</span></a>';
        }
    }
    echo '<a class="hg-chip hg-chip--clear" href="' . esc_url($base) . '">' . esc_html__('Clear all', 'hoopgrid') . '</a>';
    echo '</div>';
}

function hoopgrid_render_filter_sidebar(): void {
    $active   = hoopgrid_get_active_filters();
    $base_url = hoopgrid_current_archive_base_url();
    ?>
    <aside class="hg-filters" id="hg-filters-drawer" aria-label="<?php esc_attr_e('Filter products', 'hoopgrid'); ?>">
        <div class="hg-filters__header">
            <h2 class="hg-filters__title"><?php esc_html_e('Filter Jerseys', 'hoopgrid'); ?></h2>
            <button type="button" class="hg-filters__close" data-hg-close-filters aria-label="<?php esc_attr_e('Close filters', 'hoopgrid'); ?>">&times;</button>
        </div>

        <form class="hg-filters__form" method="get" action="<?php echo esc_url($base_url); ?>">
            <?php if (!empty($_GET['s'])) : ?>
                <input type="hidden" name="s" value="<?php echo esc_attr((string) wp_unslash($_GET['s'])); ?>">
                <input type="hidden" name="post_type" value="product">
            <?php endif; ?>
            <?php if (!empty($_GET['orderby'])) : ?>
                <input type="hidden" name="orderby" value="<?php echo esc_attr((string) wp_unslash($_GET['orderby'])); ?>">
            <?php endif; ?>

            <!-- Price Filter -->
            <details class="hg-facet" open>
                <summary class="hg-facet__summary"><?php esc_html_e('Price', 'hoopgrid'); ?></summary>
                <div class="hg-facet__body">
                    <div class="hg-price-tiers">
                        <?php foreach (HG_PRICE_TIERS as $slug => $cfg) : ?>
                            <?php $checked = (($active['price_tier'] ?? '') === $slug); ?>
                            <label class="hg-pill-option<?php echo $checked ? ' is-selected' : ''; ?>">
                                <input type="radio" name="hg_price_tier" value="<?php echo esc_attr($slug); ?>" <?php checked($checked); ?>>
                                <span><?php echo esc_html($cfg['label']); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <div class="hg-price-range">
                        <input type="number" step="1" min="0" name="hg_min_price" placeholder="Min $" value="<?php echo isset($active['min_price']) ? esc_attr((string) $active['min_price']) : ''; ?>">
                        <span>–</span>
                        <input type="number" step="1" min="0" name="hg_max_price" placeholder="Max $" value="<?php echo isset($active['max_price']) ? esc_attr((string) $active['max_price']) : ''; ?>">
                    </div>
                </div>
            </details>

            <?php
            foreach (HG_TAX_FACETS as $key => $cfg) :
                if (!taxonomy_exists($cfg['taxonomy'])) {
                    continue;
                }
                $orderby = $key === 'player' ? 'count' : ($key === 'size' ? 'term_id' : 'count');
                $order   = $key === 'size' ? 'ASC' : 'DESC';
                $terms   = get_terms([
                    'taxonomy'   => $cfg['taxonomy'],
                    'hide_empty' => true,
                    'orderby'    => $orderby,
                    'order'      => $order,
                    'number'     => $cfg['limit'],
                ]);
                if (is_wp_error($terms) || empty($terms)) {
                    continue;
                }
                $selected = (array) ($active[$key] ?? []);
                $is_open  = in_array($key, ['player', 'color_family', 'cut', 'size'], true) || !empty($selected);
                ?>
                <details class="hg-facet" <?php echo $is_open ? 'open' : ''; ?>>
                    <summary class="hg-facet__summary">
                        <?php echo esc_html($cfg['label']); ?>
                        <?php if (!empty($selected)) : ?>
                            <span class="hg-facet__badge"><?php echo esc_html((string) count($selected)); ?></span>
                        <?php endif; ?>
                    </summary>
                    <div class="hg-facet__body">
                        <?php if (!empty($cfg['searchable'])) : ?>
                            <input type="search" class="hg-facet__search" data-hg-facet-search placeholder="<?php esc_attr_e('Search player…', 'hoopgrid'); ?>">
                        <?php endif; ?>

                        <?php if (!empty($cfg['swatch'])) : ?>
                            <div class="hg-color-grid">
                                <?php foreach ($terms as $t) : ?>
                                    <?php
                                    $is_checked = in_array($t->slug, $selected, true);
                                    $hex = HG_COLOR_FAMILY_HEX[$t->slug] ?? '#CBD5E1';
                                    ?>
                                    <label class="hg-color-option<?php echo $is_checked ? ' is-selected' : ''; ?>" title="<?php echo esc_attr($t->name . ' (' . $t->count . ')'); ?>">
                                        <input type="checkbox" name="hg_<?php echo esc_attr($key); ?>[]" value="<?php echo esc_attr($t->slug); ?>" <?php checked($is_checked); ?>>
                                        <span class="hg-color-dot" style="background-color: <?php echo esc_attr($hex); ?>;"></span>
                                        <span class="hg-color-name"><?php echo esc_html($t->name); ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php elseif (!empty($cfg['pills'])) : ?>
                            <div class="hg-pill-grid">
                                <?php foreach ($terms as $t) : ?>
                                    <?php $is_checked = in_array($t->slug, $selected, true); ?>
                                    <label class="hg-pill-option<?php echo $is_checked ? ' is-selected' : ''; ?>">
                                        <input type="checkbox" name="hg_<?php echo esc_attr($key); ?>[]" value="<?php echo esc_attr($t->slug); ?>" <?php checked($is_checked); ?>>
                                        <span><?php echo esc_html($t->name); ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php else : ?>
                            <ul class="hg-facet__list">
                                <?php foreach ($terms as $t) : ?>
                                    <?php $is_checked = in_array($t->slug, $selected, true); ?>
                                    <li data-hg-facet-item="<?php echo esc_attr(strtolower($t->name)); ?>">
                                        <label class="hg-check-option">
                                            <input type="checkbox" name="hg_<?php echo esc_attr($key); ?>[]" value="<?php echo esc_attr($t->slug); ?>" <?php checked($is_checked); ?>>
                                            <span><?php echo esc_html($t->name); ?></span>
                                            <span class="hg-count"><?php echo esc_html((string) $t->count); ?></span>
                                        </label>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </details>
            <?php endforeach; ?>

            <div class="hg-filters__actions">
                <button type="submit" class="hg-btn hg-btn--primary hg-btn--full"><?php esc_html_e('Apply Filters', 'hoopgrid'); ?></button>
                <?php if (!empty($active)) : ?>
                    <a class="hg-btn hg-btn--ghost hg-btn--full" href="<?php echo esc_url($base_url); ?>"><?php esc_html_e('Reset', 'hoopgrid'); ?></a>
                <?php endif; ?>
            </div>
        </form>
    </aside>
    <?php
}
