<?php
/**
 * Plan A Product Card enhancements: Hover Back-Image Flip + Colorway Swatches.
 *
 * @package HoopGrid
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Fetch sibling colorways in the same style group (cached per request).
 */
function hoopgrid_get_style_siblings(int $product_id): array {
    static $group_cache = [];

    $group_key = (string) get_post_meta($product_id, '_hg_style_group_key', true);
    if ($group_key === '') {
        return [];
    }

    if (!isset($group_cache[$group_key])) {
        $ids = get_posts([
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => 16,
            'fields'         => 'ids',
            'meta_key'       => '_hg_style_group_key',
            'meta_value'     => $group_key,
            'orderby'        => 'ID',
            'order'          => 'ASC',
        ]);
        $items = [];
        foreach ($ids as $id) {
            $id    = (int) $id;
            $label = trim((string) get_post_meta($id, '_hg_color_label', true));
            if ($label === '') {
                continue;
            }
            $items[] = [
                'id'    => $id,
                'url'   => get_permalink($id),
                'hex'   => (string) (get_post_meta($id, '_hg_color_hex', true) ?: '#111827'),
                'label' => $label,
            ];
        }
        $group_cache[$group_key] = $items;
    }

    // Deduplicate by color label so identical colors never appear twice, always keeping the current product.
    $all = $group_cache[$group_key];
    if (count($all) <= 1) {
        return [];
    }
    $current_color = '';
    foreach ($all as $item) {
        if ($item['id'] === $product_id) {
            $current_color = strtolower($item['label']);
            break;
        }
    }
    $by_color = [];
    foreach ($all as $item) {
        $ck = strtolower($item['label']);
        if ($item['id'] === $product_id) {
            $by_color[$ck] = $item;
        } elseif (!isset($by_color[$ck]) && $ck !== $current_color) {
            $by_color[$ck] = $item;
        }
    }

    $deduped = array_values($by_color);
    return count($deduped) > 1 ? array_slice($deduped, 0, 8) : [];
}

// Replace default product card thumbnail to render Front + Hover Back image.
remove_action('woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10);
add_action('woocommerce_before_shop_loop_item_title', static function (): void {
    global $product;
    if (!$product instanceof WC_Product) {
        return;
    }
    $pid      = $product->get_id();
    $hover_id = (int) get_post_meta($pid, '_hg_hover_image_id', true);
    if (!$hover_id) {
        $gallery = $product->get_gallery_image_ids();
        if (!empty($gallery)) {
            $hover_id = (int) $gallery[0];
        }
    }
    $cut_slug = (string) get_post_meta($pid, '_hg_cut_slug', true);
    $is_custom = get_post_meta($pid, '_hg_is_custom', true) === 'yes';

    echo '<div class="hg-card-media' . ($hover_id ? ' has-hover' : '') . '">';
    echo '<div class="hg-card-badges">';
    if ($product->is_on_sale()) {
        echo '<span class="hg-badge hg-badge--sale">' . esc_html__('Sale', 'hoopgrid') . '</span>';
    }
    if ($is_custom) {
        echo '<span class="hg-badge hg-badge--custom">' . esc_html__('Custom', 'hoopgrid') . '</span>';
    } elseif ($cut_slug === 'swingman') {
        echo '<span class="hg-badge hg-badge--cut">Swingman</span>';
    } elseif ($cut_slug === 'fast-break') {
        echo '<span class="hg-badge hg-badge--cut">Fast Break</span>';
    }
    echo '</div>';

    echo '<div class="hg-card-media__front">' . $product->get_image('woocommerce_thumbnail') . '</div>';
    if ($hover_id) {
        echo '<div class="hg-card-media__back">' . wp_get_attachment_image($hover_id, 'woocommerce_thumbnail', false, ['loading' => 'lazy', 'alt' => '']) . '</div>';
    }
    echo '</div>';
}, 10);

// Hide default Sale flash on loop cards (handled inside .hg-card-badges).
remove_action('woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10);

// Render non-interactive colorway count indicator below the card price (avoids nested <a> and false button affordance).
add_action('woocommerce_after_shop_loop_item_title', static function (): void {
    global $product;
    if (!$product instanceof WC_Product) {
        return;
    }
    $siblings = hoopgrid_get_style_siblings($product->get_id());
    $count    = count($siblings);
    if ($count < 2) {
        return;
    }
    echo '<div class="hg-card-swatches">';
    echo '<span class="hg-card-swatches__dots" aria-hidden="true">';
    foreach (array_slice($siblings, 0, 5) as $s) {
        echo '<span class="hg-card-swatches__pip" style="background-color:' . esc_attr($s['hex']) . '"></span>';
    }
    echo '</span>';
    echo '<span class="hg-card-swatches__label">' . esc_html(sprintf(_n('%d Color', '%d Colors', $count, 'hoopgrid'), $count)) . '</span>';
    echo '</div>';
}, 15);
