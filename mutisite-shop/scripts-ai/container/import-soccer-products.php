<?php
/**
 * Resumable, idempotent WooCommerce Soccer Catalog importer for Store C (www.jerseysmiths.com).
 *
 * Mount `/root/wordpress-sites/mutisite-shop/data/soccer-wave1` at `/import/data`
 * and `/root/wordpress-sites/mutisite-shop/data/soccer-wave1/images` at `/import/images` (read-only).
 *
 * Usage via WP-CLI:
 *   wp --url=https://www.jerseysmiths.com eval-file /opt/mutisite/scripts/import-soccer-products.php setup
 *   wp --url=https://www.jerseysmiths.com eval-file /opt/mutisite/scripts/import-soccer-products.php check
 *   wp --url=https://www.jerseysmiths.com eval-file /opt/mutisite/scripts/import-soccer-products.php import 0 50
 *   wp --url=https://www.jerseysmiths.com eval-file /opt/mutisite/scripts/import-soccer-products.php verify
 */

if (!defined('WP_CLI') || !WP_CLI) {
    exit("Run via WP-CLI.\n");
}
if (!class_exists('WC_Product_Variable')) {
    WP_CLI::error('WooCommerce is not active on this site: ' . home_url());
}

// Strict Store C isolation guard
if (get_current_blog_id() !== 3 || untrailingslashit(home_url()) !== 'https://www.jerseysmiths.com') {
    WP_CLI::error('Refusing to run soccer import outside Store C (blog_id=3, https://www.jerseysmiths.com).');
}

$mode = $args[0] ?? 'check';
if (!in_array($mode, ['setup', 'check', 'import', 'verify'], true)) {
    WP_CLI::error('Usage: <setup|check|import|verify> [offset] [limit]');
}

$catalog_path = '/import/data/catalog.json';
$images_root  = '/import/images';
if (!is_readable($catalog_path)) {
    WP_CLI::error('Catalog file not readable at ' . $catalog_path);
}

$catalog  = json_decode(file_get_contents($catalog_path), true, 512, JSON_THROW_ON_ERROR);
$products = $catalog['products'] ?? [];
$cats     = $catalog['categories'] ?? [];
$tier     = (string) ($catalog['meta']['tier'] ?? 'launch-wave-1');
$batch_id = 'soccer-' . sanitize_title($tier) . '-v1';

// Restrict generated image derivatives to WooCommerce's 4 required sizes for fast bulk import.
require_once ABSPATH . 'wp-admin/includes/image.php';
add_filter('intermediate_image_sizes_advanced', static function (array $sizes): array {
    return array_intersect_key(
        $sizes,
        array_flip(['thumbnail', 'woocommerce_thumbnail', 'woocommerce_single', 'woocommerce_gallery_thumbnail'])
    );
});
add_filter('big_image_size_threshold', '__return_false');

const JS_ATTRIBUTES = [
    'size'         => ['label' => 'Size',         'order_by' => 'menu_order'],
    'product_type' => ['label' => 'Product Type', 'order_by' => 'menu_order'],
    'team'         => ['label' => 'Team',         'order_by' => 'name'],
    'league'       => ['label' => 'League',       'order_by' => 'name'],
    'audience'     => ['label' => 'Audience',     'order_by' => 'menu_order'],
    'edition'      => ['label' => 'Edition',      'order_by' => 'menu_order'],
    'cut'          => ['label' => 'Version',      'order_by' => 'menu_order'],
    'sleeve'       => ['label' => 'Sleeve',       'order_by' => 'menu_order'],
    'player'       => ['label' => 'Player',       'order_by' => 'name'],
    'season_group' => ['label' => 'Season',       'order_by' => 'menu_order'],
    'color_family' => ['label' => 'Color',        'order_by' => 'name'],
];

const JS_SIZE_ORDER = [
    'XXS', 'XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '5XL',
    'Youth XS', 'Youth S', 'Youth M', 'Youth L', 'Youth XL',
    '1-2Y', '2-3Y', '3-4Y', '4-5Y', '5-6Y', '6-7Y', '7-8Y',
    '8-9Y', '8-10Y', '9-10Y', '9-11Y', '10-11Y', '10-12Y', '11-12Y',
    '12-13Y', '12-14Y', '13-14Y', '13-15Y', '14-16Y', '15-16Y',
    '0-3M', '2-4M', '3-6M', '4-6M', '6-9M', '6-12M', '9-12M',
    '12-18M', '18-24M', '24-36M',
    'UK 12-2 (Kids)', 'UK 2.5-4 (Kids)', 'UK 4.5-6', 'UK 6-8', 'UK 8.5-10', 'UK 10.5-13',
    'One Size',
];

function js_ensure_global_attributes(): array {
    $existing = [];
    foreach (wc_get_attribute_taxonomies() as $tax) {
        $existing[$tax->attribute_name] = (int) $tax->attribute_id;
    }
    $attr_ids = [];
    foreach (JS_ATTRIBUTES as $slug => $cfg) {
        if (isset($existing[$slug])) {
            $attr_id = $existing[$slug];
        } else {
            $attr_id = wc_create_attribute([
                'name'         => $cfg['label'],
                'slug'         => $slug,
                'type'         => 'select',
                'order_by'     => $cfg['order_by'],
                'has_archives' => false,
            ]);
            if (is_wp_error($attr_id)) {
                WP_CLI::error('Failed creating attribute ' . $slug . ': ' . $attr_id->get_error_message());
            }
            $attr_id = (int) $attr_id;
        }
        $taxonomy = wc_attribute_taxonomy_name($slug);
        if (!taxonomy_exists($taxonomy)) {
            register_taxonomy($taxonomy, ['product'], ['hierarchical' => false, 'show_ui' => false]);
        }
        $attr_ids[$slug] = $attr_id;
    }
    delete_transient('wc_attribute_taxonomies');
    return $attr_ids;
}

function js_ensure_categories_and_seo(array $categories): array {
    $slug_to_id = [];
    usort($categories, static fn($a, $b) => ($a['level'] <=> $b['level']) ?: ($a['position'] <=> $b['position']));
    foreach ($categories as $c) {
        $parent_id = 0;
        if (!empty($c['parent_id'])) {
            if (!isset($slug_to_id[$c['parent_id']])) {
                WP_CLI::error('Missing parent category: ' . $c['parent_id']);
            }
            $parent_id = $slug_to_id[$c['parent_id']];
        }
        $existing = get_term_by('slug', $c['slug'], 'product_cat');
        if ($existing && !is_wp_error($existing)) {
            $tid = (int) $existing->term_id;
            if ((int) $existing->parent !== $parent_id) {
                wp_update_term($tid, 'product_cat', ['parent' => $parent_id]);
            }
        } else {
            $res = wp_insert_term($c['name'], 'product_cat', [
                'slug'        => $c['slug'],
                'parent'      => $parent_id,
                'description' => (string) ($c['description'] ?? ''),
            ]);
            if (is_wp_error($res)) {
                WP_CLI::error('Failed creating category ' . $c['slug'] . ': ' . $res->get_error_message());
            }
            $tid = (int) $res['term_id'];
        }
        update_term_meta($tid, 'order', (int) ($c['position'] ?? 0));
        // Write SEO Control category meta if present
        if (!empty($c['seo_title'])) {
            update_term_meta($tid, '_seo_control_category_title', (string) $c['seo_title']);
        }
        if (!empty($c['meta_description'])) {
            update_term_meta($tid, '_seo_control_category_description', (string) $c['meta_description']);
        }
        $slug_to_id[$c['id']] = $tid;
    }
    clean_taxonomy_cache('product_cat');
    return $slug_to_id;
}

function js_ensure_term(string $taxonomy, string $name, string $slug, array $meta = []): int {
    static $cache = [];
    $key = $taxonomy . ':' . $slug;
    if (isset($cache[$key])) {
        return $cache[$key];
    }
    $term = get_term_by('slug', $slug, $taxonomy);
    if (!$term) {
        $res = wp_insert_term($name, $taxonomy, ['slug' => $slug]);
        if (is_wp_error($res)) {
            if ($res->get_error_code() === 'term_exists') {
                $tid = (int) $res->get_error_data();
            } else {
                WP_CLI::error("Failed inserting term {$taxonomy}/{$slug}: " . $res->get_error_message());
            }
        } else {
            $tid = (int) $res['term_id'];
        }
    } else {
        $tid = (int) $term->term_id;
    }
    foreach ($meta as $mk => $mv) {
        update_term_meta($tid, $mk, $mv);
    }
    return $cache[$key] = $tid;
}

function js_find_post_by_origin_id(string $origin_id, string $post_type = 'product'): int {
    global $wpdb;
    if ($origin_id === '') {
        return 0;
    }
    $id = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT p.ID FROM {$wpdb->posts} p
               JOIN {$wpdb->postmeta} m ON m.post_id = p.ID
              WHERE p.post_type = %s
                AND p.post_status NOT IN ('trash', 'auto-draft')
                AND m.meta_key = 'originId'
                AND BINARY m.meta_key = 'originId'
                AND m.meta_value = %s
              ORDER BY p.ID ASC
              LIMIT 1",
            $post_type,
            $origin_id
        )
    );
    return $id ? (int) $id : 0;
}

function js_format_sku(int $post_id, bool $is_variation = false): string {
    $prefix = $is_variation ? 'JS-V' : 'JS-P';
    return $prefix . str_pad((string) $post_id, max(7, strlen((string) $post_id)), '0', STR_PAD_LEFT);
}

function js_find_attachment_by_md5(string $md5): int {
    static $cache = [];
    if (isset($cache[$md5])) {
        return $cache[$md5];
    }
    $ids = get_posts([
        'post_type'      => 'attachment',
        'post_status'    => 'any',
        'posts_per_page' => 1,
        'fields'         => 'ids',
        'meta_key'       => '_js_asset_md5',
        'meta_value'     => $md5,
    ]);
    return $ids ? ($cache[$md5] = (int) $ids[0]) : 0;
}

function js_import_image(array $img, string $title, int $parent_id, string $images_root): int {
    $md5 = (string) ($img['md5'] ?? '');
    if ($md5 !== '') {
        $existing = js_find_attachment_by_md5($md5);
        if ($existing && is_readable((string) get_attached_file($existing))) {
            return $existing;
        }
    }
    $rel  = preg_replace('#^images/#', '', (string) $img['url']);
    $path = rtrim($images_root, '/') . '/' . ltrim($rel, '/');
    if (!is_readable($path)) {
        WP_CLI::error('Missing image file: ' . $path);
    }
    $filename = sanitize_file_name(($md5 ? substr($md5, 0, 16) : uniqid('js_', true)) . '.webp');
    $uploaded = wp_upload_bits($filename, null, file_get_contents($path));
    if (!empty($uploaded['error'])) {
        WP_CLI::error('wp_upload_bits failed: ' . $uploaded['error']);
    }
    $att_id = wp_insert_attachment(
        [
            'post_title'     => $title,
            'post_mime_type' => 'image/webp',
            'post_status'    => 'inherit',
            'guid'           => $uploaded['url'],
        ],
        $uploaded['file'],
        $parent_id,
        true
    );
    if (is_wp_error($att_id)) {
        WP_CLI::error('wp_insert_attachment failed: ' . $att_id->get_error_message());
    }
    $att_id = (int) $att_id;
    if ($md5 !== '') {
        update_post_meta($att_id, '_js_asset_md5', $md5);
    }
    update_post_meta($att_id, '_wp_attachment_image_alt', (string) ($img['alt'] ?: $title));
    $meta = wp_generate_attachment_metadata($att_id, $uploaded['file']);
    wp_update_attachment_metadata($att_id, $meta);
    return $att_id;
}

if ($mode === 'setup') {
    $attr_ids = js_ensure_global_attributes();
    $cat_map  = js_ensure_categories_and_seo($cats);
    foreach (JS_SIZE_ORDER as $idx => $sz) {
        js_ensure_term('pa_size', $sz, sanitize_title($sz), ['order' => $idx]);
    }
    WP_CLI::success(sprintf(
        'Setup complete on %s: %d global attributes, %d categories (with SEO Control metadata).',
        home_url(),
        count($attr_ids),
        count($cat_map)
    ));
    return;
}

if ($mode === 'check') {
    $currency = get_woocommerce_currency();
    if ($currency !== 'USD') {
        WP_CLI::warning("Store currency is {$currency}, catalog currency is USD.");
    }
    $missing_images = 0;
    foreach ($products as $p) {
        foreach ($p['images'] as $im) {
            $rel  = preg_replace('#^images/#', '', (string) $im['url']);
            $path = rtrim($images_root, '/') . '/' . ltrim($rel, '/');
            if (!is_readable($path)) {
                $missing_images++;
            }
        }
    }
    if ($missing_images > 0) {
        WP_CLI::error("Missing {$missing_images} image files under {$images_root}.");
    }
    WP_CLI::success(sprintf(
        'Preflight OK on %s: %d products, %d categories, 0 missing images.',
        home_url(),
        count($products),
        count($cats)
    ));
    return;
}

if ($mode === 'import') {
    $attr_ids = js_ensure_global_attributes();
    $cat_map  = js_ensure_categories_and_seo($cats);

    $offset = max(0, (int) ($args[1] ?? 0));
    $limit  = max(1, (int) ($args[2] ?? 50));
    $slice  = array_slice($products, $offset, $limit);
    WP_CLI::log(sprintf('Importing slice offset=%d limit=%d (actual=%d, batch=%s).', $offset, $limit, count($slice), $batch_id));

    $imported = 0;
    $skipped  = 0;

    foreach ($slice as $row) {
        $source_product_id = (string) ($row['source']['id'] ?? '');
        $existing_id = js_find_post_by_origin_id($source_product_id, 'product');
        if (!$existing_id) {
            $existing_id = wc_get_product_id_by_sku($row['sku']);
        }
        if ($existing_id && get_post_meta($existing_id, '_js_import_batch', true) === $batch_id) {
            $skipped++;
            continue;
        }

        $product = $existing_id ? wc_get_product($existing_id) : new WC_Product_Variable();
        if (!$product instanceof WC_Product_Variable) {
            $product = new WC_Product_Variable();
        }

        $product->set_name($row['title']);
        $product->set_slug($row['slug']);
        if ($existing_id) {
            $product->set_sku(js_format_sku($existing_id, false));
        }
        $product->set_status('publish');
        $product->set_catalog_visibility('visible');
        $product->set_description((string) ($row['description_html'] ?? ''));
        $product->set_short_description(esc_html((string) ($row['short_description'] ?? $row['subtitle'] ?? '')));
        $product->set_manage_stock(false);
        $product->set_stock_status('instock');
        $product->set_reviews_allowed(true);

        // Categories
        $cids = [];
        foreach ($row['category_ids'] as $cid_slug) {
            if (isset($cat_map[$cid_slug])) {
                $cids[] = $cat_map[$cid_slug];
            }
        }
        $product->set_category_ids(array_values(array_unique($cids)));

        // Tags
        $tids = [];
        foreach ($row['tags'] ?? [] as $tag) {
            $tids[] = js_ensure_term('product_tag', $tag, sanitize_title($tag));
        }
        $product->set_tag_ids(array_values(array_unique($tids)));

        // Global Attributes (pa_*)
        $f = $row['filters'];
        $wc_attrs = [];
        $pos = 0;

        // 1. pa_size (variation axis)
        $size_term_ids = [];
        foreach ($f['sizes'] as $sz) {
            $size_term_ids[] = js_ensure_term('pa_size', $sz, sanitize_title($sz));
        }
        $attr_size = new WC_Product_Attribute();
        $attr_size->set_id($attr_ids['size']);
        $attr_size->set_name('pa_size');
        $attr_size->set_options($size_term_ids);
        $attr_size->set_position($pos++);
        $attr_size->set_visible(true);
        $attr_size->set_variation(true);
        $wc_attrs['pa_size'] = $attr_size;

        // Helper for non-variation global filter attributes
        $bind_attr = static function (string $key, ?string $label, ?string $slug, array $term_meta = []) use (&$wc_attrs, &$pos, $attr_ids): void {
            if (!$label || !$slug || !isset($attr_ids[$key])) {
                return;
            }
            $tax = wc_attribute_taxonomy_name($key);
            $tid = js_ensure_term($tax, $label, $slug, $term_meta);
            $a   = new WC_Product_Attribute();
            $a->set_id($attr_ids[$key]);
            $a->set_name($tax);
            $a->set_options([$tid]);
            $a->set_position($pos++);
            $a->set_visible(true);
            $a->set_variation(false);
            $wc_attrs[$tax] = $a;
        };

        $bind_attr('product_type', $f['product_type']['label'] ?? null, $f['product_type']['slug'] ?? null);
        $bind_attr('team', $f['team']['label'] ?? null, $f['team']['slug'] ?? null);
        $bind_attr('league', $f['league']['label'] ?? null, $f['league']['slug'] ?? null);
        $bind_attr('audience', $f['audience']['label'] ?? null, $f['audience']['slug'] ?? null);
        $bind_attr('edition', $f['edition']['label'] ?? null, $f['edition']['slug'] ?? null);
        $bind_attr('cut', $f['cut']['label'] ?? null, $f['cut']['slug'] ?? null);
        if (!empty($f['sleeve'])) {
            $bind_attr('sleeve', $f['sleeve']['label'], $f['sleeve']['slug']);
        }
        if (!empty($f['player'])) {
            $bind_attr('player', $f['player']['label'], $f['player']['slug']);
        }
        if (!empty($f['season_group'])) {
            $bind_attr('season_group', $f['season_group']['label'], $f['season_group']['slug']);
        }
        if (!empty($f['color_family'])) {
            $bind_attr('color_family', $f['color_family']['label'], $f['color_family']['slug'], [
                '_js_color_hex' => (string) ($f['color_family']['hex'] ?? '#111827'),
            ]);
        }

        $product->set_attributes($wc_attrs);
        $product->set_default_attributes(['pa_size' => sanitize_title($f['sizes'][0])]);

        // SEO Control + Product Personalization + Storefront metadata
        $is_custom = !empty($f['is_custom']);
        $meta_map  = [
            'originId'                       => $source_product_id,
            '_seo_control_product_seo_title' => (string) ($row['seo_title'] ?? ''),
            '_seo_control_meta_description'  => (string) ($row['meta_description'] ?? ''),
            '_msp_personalization_enabled'   => $is_custom ? 'yes' : 'no',
            '_js_launch_wave'                => (string) ($row['launch_wave'] ?? 1),
            '_js_is_custom'                  => $is_custom ? 'yes' : 'no',
            '_js_style_group_key'            => (string) ($row['style_group']['key'] ?? ''),
            '_js_primary_category_slug'      => (string) ($row['primary_category_id'] ?? ''),
            '_js_color_hex'                  => (string) ($f['color_family']['hex'] ?? '#111827'),
            '_js_color_label'                => (string) ($f['color_family']['raw_color'] ?? $f['color_family']['label'] ?? ''),
            '_js_sizing_audience'            => (string) ($row['sizing_guide']['audience_guide_id'] ?? 'men'),
            '_js_cut_slug'                   => (string) ($f['cut']['slug'] ?? 'standard'),
            '_js_season'                     => (string) ($f['season'] ?? ''),
            '_js_material'                   => (string) ($f['material'] ?? ''),
            '_js_source_site'                => (string) ($row['source']['site'] ?? ''),
            '_js_source_id'                  => (string) ($row['source']['id'] ?? ''),
            '_js_source_sku'                 => (string) ($row['source']['sku'] ?? ''),
            '_js_source_url'                 => (string) ($row['source']['url'] ?? ''),
        ];
        if (!empty($row['personalization']['player_presets'])) {
            $meta_map['_js_player_presets'] = wp_json_encode($row['personalization']['player_presets']);
        }
        foreach ($meta_map as $mk => $mv) {
            if ($mv !== '') {
                $product->update_meta_data($mk, $mv);
            }
        }

        $pid = (int) $product->save();
        $canonical_sku = js_format_sku($pid, false);
        if ($product->get_sku() !== $canonical_sku) {
            $product->set_sku($canonical_sku);
            $product->save();
        }

        // Images (deduped by MD5)
        $img_ids = [];
        foreach ($row['images'] as $im) {
            $img_ids[] = js_import_image($im, $row['title'], $pid, $images_root);
        }
        if (!empty($img_ids)) {
            $product->set_image_id($img_ids[0]);
            if (count($img_ids) > 1) {
                $product->set_gallery_image_ids(array_slice($img_ids, 1));
                $product->update_meta_data('_js_hover_image_id', $img_ids[1]);
            }
            $product->save();
        }

        // Variations
        foreach ($row['variants'] as $vpos => $v) {
            $v_origin_id = (string) ($v['source_variant_id'] ?? '');
            $vid = js_find_post_by_origin_id($v_origin_id, 'product_variation');
            if (!$vid) {
                $vid = wc_get_product_id_by_sku($v['sku']);
            }
            $variation = ($vid && wp_get_post_parent_id($vid) === $pid) ? wc_get_product($vid) : new WC_Product_Variation();
            if (!$variation instanceof WC_Product_Variation) {
                $variation = new WC_Product_Variation();
            }
            $variation->set_parent_id($pid);
            if ($vid && wp_get_post_parent_id($vid) === $pid) {
                $variation->set_sku(js_format_sku($vid, true));
            }
            $variation->set_attributes(['pa_size' => sanitize_title($v['size'])]);

            $price = (float) $v['price'];
            $cmp   = isset($v['compare_at_price']) && $v['compare_at_price'] !== null ? (float) $v['compare_at_price'] : null;
            if ($cmp !== null && $cmp > $price) {
                $variation->set_regular_price(number_format($cmp, 2, '.', ''));
                $variation->set_sale_price(number_format($price, 2, '.', ''));
            } else {
                $variation->set_regular_price(number_format($price, 2, '.', ''));
                $variation->set_sale_price('');
            }
            $variation->set_manage_stock(false);
            $variation->set_stock_status(!empty($v['available']) ? 'instock' : 'outofstock');
            $variation->set_status('publish');
            $variation->set_menu_order($vpos);
            if ($v_origin_id !== '') {
                $variation->update_meta_data('originId', $v_origin_id);
            }
            if (!empty($v['raw_size'])) {
                $variation->update_meta_data('_js_raw_size', (string) $v['raw_size']);
            }
            if (!empty($v['size_spec'])) {
                $variation->update_meta_data('_mshop_variation_spec', (string) $v['size_spec']);
            }
            $saved_vid = (int) $variation->save();
            $canonical_vsku = js_format_sku($saved_vid, true);
            if ($variation->get_sku() !== $canonical_vsku) {
                $variation->set_sku($canonical_vsku);
                $variation->save();
            }
        }

        WC_Product_Variable::sync($pid);
        update_post_meta($pid, '_js_import_batch', $batch_id);
        $imported++;
    }

    WP_CLI::success(sprintf('Slice done on %s: imported=%d, skipped=%d.', home_url(), $imported, $skipped));
    return;
}

if ($mode === 'verify') {
    if (function_exists('wc_update_product_lookup_tables')) {
        wc_update_product_lookup_tables();
    }
    $counts   = wp_count_posts('product');
    $v_counts = wp_count_posts('product_variation');
    $no_img   = get_posts([
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'meta_query'     => [['key' => '_thumbnail_id', 'compare' => 'NOT EXISTS']],
    ]);
    $no_seo   = get_posts([
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'meta_query'     => [['key' => '_seo_control_meta_description', 'compare' => 'NOT EXISTS']],
    ]);
    $empty_cats = [];
    foreach ($cats as $c) {
        $term = get_term_by('slug', $c['slug'], 'product_cat');
        if (!$term || (int) $term->count === 0) {
            $empty_cats[] = $c['slug'];
        }
    }
    WP_CLI::success(sprintf(
        'Verify on %s: published_products=%d, variations=%d, missing_thumbnail=%d, missing_seo=%d, empty_categories=%d.',
        home_url(),
        (int) ($counts->publish ?? 0),
        (int) ($v_counts->publish ?? 0),
        count($no_img),
        count($no_seo),
        count($empty_cats)
    ));
    if (!empty($empty_cats)) {
        WP_CLI::warning('Empty categories: ' . implode(', ', $empty_cats));
    }
}
