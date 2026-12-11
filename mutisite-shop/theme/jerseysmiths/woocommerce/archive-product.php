<?php
/**
 * The Template for displaying product archives, including the main shop page and product categories.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package JerseySmiths
 * @version 8.6.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

get_header('shop');

$active_filters   = js_get_active_filters();
$active_chips     = js_get_active_filter_chips();
$quick_pills      = js_get_quick_slice_pills();
$hide_team_facet  = js_is_single_team_category();
$clear_url        = js_current_catalog_base_url();
$is_cat           = is_product_category();
$queried_term     = $is_cat ? get_queried_object() : null;
$single_filter    = !is_search() ? js_describe_single_filter_query() : null;
$filter_copy      = $single_filter
    ? js_get_single_filter_copy($single_filter, $queried_term instanceof WP_Term ? $queried_term : null)
    : null;
$sub_categories   = ($queried_term instanceof WP_Term)
    ? get_terms(['taxonomy' => 'product_cat', 'parent' => $queried_term->term_id, 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC'])
    : [];
$sub_categories   = is_wp_error($sub_categories) ? [] : $sub_categories;
?>

<div class="js-catalog">
    <div class="js-catalog__hero">
        <div class="js-container">
            <div class="js-breadcrumbs">
                <?php woocommerce_breadcrumb(['delimiter' => ' <span aria-hidden="true">/</span> ']); ?>
            </div>

            <div class="js-catalog__title-row">
                <div>
                    <?php if (apply_filters('woocommerce_show_page_title', true)) : ?>
                        <h1 class="js-catalog__title">
                            <?php
                            if ($filter_copy !== null) {
                                echo esc_html($filter_copy['h1']);
                            } else {
                                woocommerce_page_title();
                            }
                            ?>
                        </h1>
                    <?php endif; ?>
                    <?php if ($filter_copy !== null) : ?>
                        <p class="js-catalog__desc"><?php echo esc_html($filter_copy['description']); ?></p>
                    <?php elseif ($queried_term instanceof WP_Term && trim($queried_term->description) !== '') : ?>
                        <p class="js-catalog__desc"><?php echo esc_html(wp_strip_all_tags($queried_term->description)); ?></p>
                    <?php elseif (is_shop() && !is_search()) : ?>
                        <p class="js-catalog__desc"><?php esc_html_e('Filter 2026 World Cup national teams and global club soccer kits by type, fit, audience, sleeve, size, color, or player.', 'jerseysmiths'); ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!empty($sub_categories)) : ?>
                <div class="js-subcats" aria-label="<?php esc_attr_e('Subcategories', 'jerseysmiths'); ?>">
                    <?php foreach ($sub_categories as $sub) : ?>
                        <a class="js-subcat-pill" href="<?php echo esc_url((string) get_term_link($sub)); ?>">
                            <span><?php echo esc_html($sub->name); ?></span>
                            <span class="js-subcat-pill__cnt"><?php echo esc_html((string) $sub->count); ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Quick-Slice Category Pills -->
            <div class="js-quick-pills" aria-label="<?php esc_attr_e('Quick kit filters', 'jerseysmiths'); ?>">
                <?php foreach ($quick_pills as $pill) : ?>
                    <a class="js-quick-pill<?php echo $pill['active'] ? ' is-active' : ''; ?>" href="<?php echo esc_url($pill['url']); ?>">
                        <?php echo esc_html($pill['label']); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="js-container js-catalog__layout">
        <!-- Left Collapsible Filter Sidebar (becomes off-canvas drawer on mobile) -->
        <aside id="js-filter-sidebar" class="js-sidebar" aria-label="<?php esc_attr_e('Filter products', 'jerseysmiths'); ?>">
            <div class="js-sidebar__mobile-head">
                <strong><?php esc_html_e('Filter Kits', 'jerseysmiths'); ?></strong>
                <button type="button" class="js-drawer__close" data-js-filter-close aria-label="<?php esc_attr_e('Close filters', 'jerseysmiths'); ?>">×</button>
            </div>

            <div class="js-sidebar__body">
                <?php if (!empty($active_chips)) : ?>
                    <div class="js-sidebar__reset">
                        <a class="js-btn js-btn--outline js-btn--sm" href="<?php echo esc_url($clear_url); ?>"><?php esc_html_e('Clear All Filters', 'jerseysmiths'); ?></a>
                    </div>
                <?php endif; ?>

                <?php
                foreach (JS_TAX_FACETS as $key => $cfg) :
                    if ($key === 'team' && $hide_team_facet) {
                        continue;
                    }
                    $terms = js_get_facet_terms($key);
                    if (empty($terms)) {
                        continue;
                    }
                    $selected_vals = $active_filters[$key] ?? [];
                    $open_default  = in_array($key, ['type', 'audience', 'edition', 'cut', 'size'], true) || !empty($selected_vals);
                    ?>
                    <details class="js-facet"<?php echo $open_default ? ' open' : ''; ?>>
                        <summary class="js-facet__head">
                            <span><?php echo esc_html($cfg['label']); ?></span>
                            <?php if (!empty($selected_vals)) : ?>
                                <span class="js-facet__badge"><?php echo esc_html((string) count($selected_vals)); ?></span>
                            <?php endif; ?>
                        </summary>

                        <div class="js-facet__body">
                            <?php if ($cfg['style'] === 'swatch') : ?>
                                <div class="js-facet-swatches">
                                    <?php foreach ($terms as $t) : ?>
                                        <?php
                                        $is_on = in_array($t->slug, $selected_vals, true);
                                        $hex   = (string) get_term_meta($t->term_id, '_js_color_hex', true);
                                        if ($hex === '') {
                                            $hex = JS_COLOR_SWATCH_HEX[$t->slug] ?? '#0B3B2E';
                                        }
                                        ?>
                                        <a class="js-facet-swatch<?php echo $is_on ? ' is-selected' : ''; ?>"
                                           href="<?php echo esc_url(js_filter_toggle_url($key, $t->slug)); ?>"
                                           title="<?php echo esc_attr($t->name); ?>">
                                            <span class="js-swatch" style="--swatch: <?php echo esc_attr($hex); ?>"></span>
                                            <span><?php echo esc_html($t->name); ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php elseif ($cfg['style'] === 'pills') : ?>
                                <div class="js-facet-pills">
                                    <?php foreach ($terms as $t) : ?>
                                        <?php $is_on = in_array($t->slug, $selected_vals, true); ?>
                                        <a class="js-facet-pill<?php echo $is_on ? ' is-selected' : ''; ?>"
                                           href="<?php echo esc_url(js_filter_toggle_url($key, $t->slug)); ?>">
                                            <?php echo esc_html($t->name); ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php else : ?>
                                <ul class="js-facet-list">
                                    <?php foreach ($terms as $t) : ?>
                                        <?php $is_on = in_array($t->slug, $selected_vals, true); ?>
                                        <li>
                                            <a class="js-facet-link<?php echo $is_on ? ' is-selected' : ''; ?>"
                                               href="<?php echo esc_url(js_filter_toggle_url($key, $t->slug)); ?>">
                                                <span class="js-facet-check" aria-hidden="true"><?php echo $is_on ? '✓' : ''; ?></span>
                                                <span class="js-facet-name"><?php echo esc_html($t->name); ?></span>
                                                <span class="js-facet-cnt"><?php echo esc_html((string) $t->count); ?></span>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </details>
                <?php endforeach; ?>

                <!-- Price Tier Facet -->
                <details class="js-facet"<?php echo !empty($active_filters['price']) ? ' open' : ''; ?>>
                    <summary class="js-facet__head">
                        <span><?php esc_html_e('Price', 'jerseysmiths'); ?></span>
                    </summary>
                    <div class="js-facet__body">
                        <ul class="js-facet-list">
                            <?php foreach (JS_PRICE_TIERS as $slug => $tier) : ?>
                                <?php $is_on = ($active_filters['price'] ?? '') === $slug; ?>
                                <li>
                                    <a class="js-facet-link<?php echo $is_on ? ' is-selected' : ''; ?>"
                                       href="<?php echo esc_url(js_filter_toggle_url('price', $slug)); ?>">
                                        <span class="js-facet-check" aria-hidden="true"><?php echo $is_on ? '✓' : ''; ?></span>
                                        <span class="js-facet-name"><?php echo esc_html($tier['label']); ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </details>
            </div>
        </aside>

        <!-- Main Product Grid Column -->
        <div class="js-catalog__content">
            <?php woocommerce_output_all_notices(); ?>

            <div class="js-toolbar">
                <div class="js-toolbar__left">
                    <button type="button" class="js-btn js-btn--outline js-btn--sm js-filter-open-btn" data-js-filter-open aria-controls="js-filter-sidebar" aria-expanded="false">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="4" y1="6" x2="20" y2="6"/><line x1="7" y1="12" x2="17" y2="12"/><line x1="10" y1="18" x2="14" y2="18"/></svg>
                        <span><?php esc_html_e('Filters', 'jerseysmiths'); ?></span>
                        <?php if (!empty($active_chips)) : ?>
                            <span class="js-facet__badge"><?php echo esc_html((string) count($active_chips)); ?></span>
                        <?php endif; ?>
                    </button>
                    <div class="js-toolbar__count"><?php woocommerce_result_count(); ?></div>
                </div>
                <div class="js-toolbar__right">
                    <?php woocommerce_catalog_ordering(); ?>
                </div>
            </div>

            <?php if (!empty($active_chips)) : ?>
                <div class="js-active-chips" aria-label="<?php esc_attr_e('Active filters', 'jerseysmiths'); ?>">
                    <?php foreach ($active_chips as $chip) : ?>
                        <a class="js-chip" href="<?php echo esc_url($chip['remove_url']); ?>">
                            <span><?php echo esc_html($chip['label']); ?></span>
                            <span class="js-chip__x" aria-hidden="true">×</span>
                        </a>
                    <?php endforeach; ?>
                    <a class="js-chip js-chip--clear" href="<?php echo esc_url($clear_url); ?>"><?php esc_html_e('Clear all', 'jerseysmiths'); ?></a>
                </div>
            <?php endif; ?>

            <?php if (woocommerce_product_loop()) : ?>
                <div class="js-product-grid js-product-grid--3">
                    <?php
                    if (wc_get_loop_prop('total')) {
                        while (have_posts()) {
                            the_post();
                            do_action('woocommerce_shop_loop');
                            wc_get_template_part('content', 'product');
                        }
                    }
                    ?>
                </div>

                <div class="js-pagination">
                    <?php woocommerce_pagination(); ?>
                </div>
            <?php else : ?>
                <div class="js-empty-state">
                    <h2><?php esc_html_e('No kits match your current filters', 'jerseysmiths'); ?></h2>
                    <p><?php esc_html_e('Try removing one or more filters or explore all 2026 World Cup and club kits.', 'jerseysmiths'); ?></p>
                    <div class="js-empty-state__actions">
                        <a class="js-btn js-btn--pine" href="<?php echo esc_url($clear_url); ?>"><?php esc_html_e('Reset Filters', 'jerseysmiths'); ?></a>
                        <a class="js-btn js-btn--outline" href="<?php echo esc_url(js_category_url('world-cup-2026')); ?>"><?php esc_html_e('Browse 2026 World Cup', 'jerseysmiths'); ?></a>
                    </div>
                </div>
            <?php endif; ?>

            <?php
            if (function_exists('js_render_catalog_seo_guide')) {
                js_render_catalog_seo_guide();
            }
            ?>
        </div>
    </div>
</div>

<?php
get_footer('shop');
