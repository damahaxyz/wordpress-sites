<?php
/**
 * Resumable, idempotent WooCommerce Plan A NBA Jersey importer.
 *
 * Mount `/Users/apple/Documents/my/mutisite-shop/data/nba-clean` at `/import/data`
 * and `/Users/apple/Documents/my/product-catalog/nba-product/images` at `/import/images` (read-only).
 *
 * Usage via WP-CLI (always pass --url=<target-site>):
 *   wp --url=http://www.brandy.local eval-file /opt/mutisite/scripts-ai/import-nba-plan-a.php setup
 *   wp --url=http://www.brandy.local eval-file /opt/mutisite/scripts-ai/import-nba-plan-a.php check
 *   wp --url=http://www.brandy.local eval-file /opt/mutisite/scripts-ai/import-nba-plan-a.php import sample
 *   wp --url=http://www.brandy.local eval-file /opt/mutisite/scripts-ai/import-nba-plan-a.php import 0 50
 *   wp --url=http://www.brandy.local eval-file /opt/mutisite/scripts-ai/import-nba-plan-a.php verify
 */

if (!defined('WP_CLI') || !WP_CLI) {
    exit("Run via WP-CLI.\n");
}
if (!class_exists('WC_Product_Variable')) {
    WP_CLI::error('WooCommerce is not active on this site: ' . home_url());
}

$mode = $args[0] ?? 'check';
if (!in_array($mode, ['setup', 'check', 'import', 'verify'], true)) {
    WP_CLI::error('Usage: <setup|check|import|verify> [offset|sample] [limit]');
}

$catalog_path = '/import/data/catalog.json';
$images_root  = '/import/images';
if (!is_readable($catalog_path)) {
    WP_CLI::error('Catalog file not readable at ' . $catalog_path);
}

$catalog  = json_decode(file_get_contents($catalog_path), true, 512, JSON_THROW_ON_ERROR);
$products = $catalog['products'] ?? [];
$cats     = $catalog['categories'] ?? [];
$batch_id = $catalog['meta']['schema'] ?? 'nba-plan-a-v1';

// Guard against accidentally importing into Store A (production courtvoro) unless explicitly allowed.
$host = (string) wp_parse_url(home_url(), PHP_URL_HOST);
if (get_current_blog_id() === 1 && $host === 'www.courtvoro.com' && empty(getenv('ALLOW_STORE_A_IMPORT'))) {
    WP_CLI::error('Refusing to run Plan A import on production Store A (www.courtvoro.com). Target Store B or set ALLOW_STORE_A_IMPORT=1.');
}

// Restrict generated image derivatives to WooCommerce's 4 required sizes for fast bulk import.
require_once ABSPATH . 'wp-admin/includes/image.php';
add_filter('intermediate_image_sizes_advanced', static function (array $sizes): array {
    return array_intersect_key(
        $sizes,
        array_flip(['thumbnail', 'woocommerce_thumbnail', 'woocommerce_single', 'woocommerce_gallery_thumbnail'])
    );
});
add_filter('big_image_size_threshold', '__return_false');

const HG_ATTRIBUTES = [
    'size'         => ['label' => 'Size',         'order_by' => 'menu_order'],
    'player'       => ['label' => 'Player',       'order_by' => 'name'],
    'color'        => ['label' => 'Color',        'order_by' => 'name'],
    'color_family' => ['label' => 'Color Family', 'order_by' => 'name'],
    'cut'          => ['label' => 'Cut',          'order_by' => 'menu_order'],
    'edition'      => ['label' => 'Edition',      'order_by' => 'name'],
    'audience'     => ['label' => 'Audience',     'order_by' => 'menu_order'],
    'season'       => ['label' => 'Season',       'order_by' => 'name'],
];

function hg_ensure_global_attributes(): array {
    $existing = [];
    foreach (wc_get_attribute_taxonomies() as $tax) {
        $existing[$tax->attribute_name] = (int) $tax->attribute_id;
    }
    $attr_ids = [];
    foreach (HG_ATTRIBUTES as $slug => $cfg) {
        if (isset($existing[$slug])) {
            $attr_id = $existing[$slug];
        } else {
            $attr_id = wc_create_attribute([
                'name'         => $cfg['label'],
                'slug'         => $slug,
                'type'         => 'select',
                'order_by'     => $cfg['order_by'],
                'has_archives' => in_array($slug, ['player', 'edition', 'cut'], true),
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

function hg_ensure_categories(array $categories): array {
    $slug_to_id = [];
    // Sort by level so parents are always created before children.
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
        if ($existing) {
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
        $slug_to_id[$c['id']] = $tid;
    }
    return $slug_to_id;
}

function hg_ensure_term(string $taxonomy, string $name, string $slug, array $meta = []): int {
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

function hg_find_attachment_by_md5(string $md5): int {
    static $cache = [];
    if (isset($cache[$md5])) {
        return $cache[$md5];
    }
    $ids = get_posts([
        'post_type'      => 'attachment',
        'post_status'    => 'any',
        'posts_per_page' => 1,
        'fields'         => 'ids',
        'meta_key'       => '_hg_asset_md5',
        'meta_value'     => $md5,
    ]);
    return $ids ? ($cache[$md5] = (int) $ids[0]) : 0;
}

function hg_import_image(array $img, string $title, int $parent_id, string $images_root): int {
    $md5 = (string) ($img['md5'] ?? '');
    if ($md5 !== '') {
        $existing = hg_find_attachment_by_md5($md5);
        if ($existing && is_readable((string) get_attached_file($existing))) {
            return $existing;
        }
    }
    $rel  = preg_replace('#^images/#', '', (string) $img['url']);
    $path = rtrim($images_root, '/') . '/' . ltrim($rel, '/');
    if (!is_readable($path)) {
        WP_CLI::error('Missing image file: ' . $path);
    }
    $filename = sanitize_file_name(($md5 ? substr($md5, 0, 16) : uniqid('hg_', true)) . '.webp');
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
        update_post_meta($att_id, '_hg_asset_md5', $md5);
    }
    update_post_meta($att_id, '_wp_attachment_image_alt', (string) ($img['alt'] ?: $title));
    $meta = wp_generate_attachment_metadata($att_id, $uploaded['file']);
    wp_update_attachment_metadata($att_id, $meta);
    return $att_id;
}

/**
 * Pick 24 representative sample jerseys:
 * - Multi-colorway style groups (for Swatches testing)
 * - Top star players (LeBron, Curry, Jordan, Luka, Tatum)
 * - Both Swingman and Fast Break cuts
 * - Custom jerseys (for Name + Number visual customizer)
 * - Youth / Kids / Women audiences
 */
function hg_select_sample(array $products): array {
    $picked = [];
    $add = static function (array $p) use (&$picked): void {
        if (!isset($picked[$p['id']])) {
            $picked[$p['id']] = $p;
        }
    };
    // 1. Pick 2 rich multi-swatch groups (3 items each = 6)
    $by_group = [];
    foreach ($products as $p) {
        $by_group[$p['style_group']['key']][] = $p;
    }
    $groups_added = 0;
    foreach ($by_group as $members) {
        if (count($members) >= 3 && !empty($members[0]['filters']['player']) && !$members[0]['filters']['is_custom']) {
            foreach (array_slice($members, 0, 3) as $m) {
                $add($m);
            }
            if (++$groups_added >= 2) {
                break;
            }
        }
    }
    // 2. Pick top star players across different teams/colors/cuts
    $star_slugs = ['lebron-james', 'stephen-curry', 'michael-jordan', 'luka-doncic', 'jayson-tatum', 'nikola-jokic', 'giannis-antetokounmpo', 'ja-morant'];
    foreach ($star_slugs as $star) {
        foreach ($products as $p) {
            if (($p['filters']['player']['slug'] ?? '') === $star && $p['card_media']['hover_image'] && !isset($picked[$p['id']])) {
                $add($p);
                break;
            }
        }
    }
    // 3. Pick 4 custom jerseys (mix of dark and light colors)
    $dark_c = 0;
    $light_c = 0;
    foreach ($products as $p) {
        if ($p['filters']['is_custom'] && $p['card_media']['hover_image']) {
            $is_dark = ($p['personalization']['preview_ink_color'] ?? '#FFFFFF') === '#FFFFFF';
            if ($is_dark && $dark_c < 2) {
                $add($p);
                $dark_c++;
            } elseif (!$is_dark && $light_c < 2) {
                $add($p);
                $light_c++;
            }
            if ($dark_c >= 2 && $light_c >= 2) {
                break;
            }
        }
    }
    // 4. Pick Fast Break, Youth, Women, Kids, Under-$35 items up to 24
    foreach (['fast-break', 'replica'] as $cut) {
        foreach ($products as $p) {
            if ($p['filters']['cut']['slug'] === $cut && !isset($picked[$p['id']])) {
                $add($p);
                break;
            }
        }
    }
    foreach (['women', 'youth', 'kids'] as $aud) {
        foreach ($products as $p) {
            if ($p['filters']['audience']['slug'] === $aud && !isset($picked[$p['id']])) {
                $add($p);
                break;
            }
        }
    }
    foreach ($products as $p) {
        if (count($picked) >= 24) {
            break;
        }
        if ($p['filters']['price_tier']['slug'] === 'under-35') {
            $add($p);
        }
    }
    return array_values(array_slice($picked, 0, 24));
}

if ($mode === 'setup') {
    $attr_ids = hg_ensure_global_attributes();
    $cat_map  = hg_ensure_categories($cats);
    // Pre-seed Size order so S/M/L/XL/2XL always sort canonically.
    $size_order = ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '5XL'];
    foreach ($size_order as $idx => $sz) {
        hg_ensure_term('pa_size', $sz, strtolower($sz), ['order' => $idx]);
    }
    WP_CLI::success(sprintf(
        'Setup complete on %s: %d global attributes, %d categories.',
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
    $attr_ids = hg_ensure_global_attributes();
    $cat_map  = hg_ensure_categories($cats);

    $arg1 = $args[1] ?? '0';
    if ($arg1 === 'sample') {
        $slice = hg_select_sample($products);
        WP_CLI::log('Selected ' . count($slice) . ' representative sample jerseys.');
    } else {
        $offset = max(0, (int) $arg1);
        $limit  = max(1, (int) ($args[2] ?? 50));
        $slice  = array_slice($products, $offset, $limit);
        WP_CLI::log(sprintf('Importing slice offset=%d limit=%d (actual=%d).', $offset, $limit, count($slice)));
    }

    $imported = 0;
    $skipped  = 0;

    foreach ($slice as $row) {
        $existing_id = wc_get_product_id_by_sku($row['sku']);
        if ($existing_id && get_post_meta($existing_id, '_hg_import_batch', true) === $batch_id) {
            $skipped++;
            continue;
        }

        $product = $existing_id ? wc_get_product($existing_id) : new WC_Product_Variable();
        if (!$product instanceof WC_Product_Variable) {
            $product = new WC_Product_Variable();
        }

        $product->set_name($row['title']);
        $product->set_slug($row['slug']);
        $product->set_sku($row['sku']);
        $product->set_status('publish');
        $product->set_catalog_visibility('visible');
        $product->set_description($row['description_html']);
        $product->set_short_description(nl2br(esc_html($row['short_description'])));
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
        foreach ($row['tags'] as $tag) {
            $tids[] = hg_ensure_term('product_tag', $tag, sanitize_title($tag));
        }
        $product->set_tag_ids(array_values(array_unique($tids)));

        // Global Attributes (pa_*)
        $f = $row['filters'];
        $wc_attrs = [];
        $pos = 0;

        // 1. pa_size (used for variations)
        $size_term_ids = [];
        foreach ($f['sizes'] as $sz) {
            $size_term_ids[] = hg_ensure_term('pa_size', $sz, strtolower($sz));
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
            if (!$label || !$slug) {
                return;
            }
            $tax = wc_attribute_taxonomy_name($key);
            $tid = hg_ensure_term($tax, $label, $slug, $term_meta);
            $a   = new WC_Product_Attribute();
            $a->set_id($attr_ids[$key]);
            $a->set_name($tax);
            $a->set_options([$tid]);
            $a->set_position($pos++);
            $a->set_visible(true);
            $a->set_variation(false);
            $wc_attrs[$tax] = $a;
        };

        if (!empty($f['player'])) {
            $bind_attr('player', $f['player']['label'], $f['player']['slug']);
        }
        if (!empty($f['color'])) {
            $bind_attr('color', $f['color']['label'], $f['color']['slug'], ['_hg_color_hex' => $f['color']['hex']]);
        }
        if (!empty($f['color_family'])) {
            $bind_attr('color_family', $f['color_family']['label'], $f['color_family']['slug']);
        }
        $bind_attr('cut', $f['cut']['label'], $f['cut']['slug']);
        if (!empty($f['edition'])) {
            $bind_attr('edition', $f['edition']['label'], $f['edition']['slug']);
        }
        $bind_attr('audience', $f['audience']['label'], $f['audience']['slug']);
        $bind_attr('season', $f['season'], sanitize_title($f['season']));

        $product->set_attributes($wc_attrs);
        $product->set_default_attributes(['pa_size' => strtolower($f['sizes'][0])]);

        // Plan A custom metadata + Product Personalization plugin toggle
        $is_custom = !empty($f['is_custom']);
        $meta_map  = [
            '_msp_personalization_enabled' => $is_custom ? 'yes' : 'no',
            '_hg_is_custom'                => $is_custom ? 'yes' : 'no',
            '_hg_preview_ink_color'        => (string) ($row['personalization']['preview_ink_color'] ?? '#FFFFFF'),
            '_hg_style_group_key'          => (string) $row['style_group']['key'],
            '_hg_color_hex'                => (string) ($f['color']['hex'] ?? '#111827'),
            '_hg_color_label'              => (string) ($f['color']['label'] ?? ''),
            '_hg_sizing_audience'          => (string) $row['sizing_guide']['audience_guide_id'],
            '_hg_cut_slug'                 => (string) $f['cut']['slug'],
            '_hg_primary_category_slug'    => (string) $row['primary_category_id'],
            '_hg_source_site'              => (string) ($row['source']['site'] ?? ''),
            '_hg_source_id'                => (string) ($row['source']['id'] ?? ''),
            '_hg_source_url'               => (string) ($row['source']['url'] ?? ''),
        ];
        foreach ($meta_map as $mk => $mv) {
            $product->update_meta_data($mk, $mv);
        }

        $pid = (int) $product->save();

        // Images (deduped by MD5)
        $img_ids = [];
        foreach ($row['images'] as $im) {
            $img_ids[] = hg_import_image($im, $row['title'], $pid, $images_root);
        }
        $product->set_image_id($img_ids[0]);
        if (count($img_ids) > 1) {
            $product->set_gallery_image_ids(array_slice($img_ids, 1));
            $product->update_meta_data('_hg_hover_image_id', $img_ids[1]);
        }
        $product->save();

        // Variations
        foreach ($row['variants'] as $vpos => $v) {
            $vid = wc_get_product_id_by_sku($v['sku']);
            $variation = ($vid && wp_get_post_parent_id($vid) === $pid) ? wc_get_product($vid) : new WC_Product_Variation();
            if (!$variation instanceof WC_Product_Variation) {
                $variation = new WC_Product_Variation();
            }
            $variation->set_parent_id($pid);
            $variation->set_sku($v['sku']);
            $variation->set_attributes(['pa_size' => strtolower($v['size'])]);
            $variation->set_regular_price((string) $v['compare_at_price']);
            $variation->set_sale_price((string) $v['price']);
            $variation->set_manage_stock(false);
            $variation->set_stock_status($v['available'] ? 'instock' : 'outofstock');
            $variation->set_status('publish');
            $variation->set_menu_order($vpos);
            $variation->save();
        }

        WC_Product_Variable::sync($pid);
        update_post_meta($pid, '_hg_import_batch', $batch_id);
        $imported++;
    }

    WP_CLI::success(sprintf('Batch done on %s: imported=%d, skipped=%d.', home_url(), $imported, $skipped));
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
    WP_CLI::success(sprintf(
        'Verify on %s: published_products=%d, variations=%d, missing_thumbnail=%d.',
        home_url(),
        (int) ($counts->publish ?? 0),
        (int) ($v_counts->publish ?? 0),
        count($no_img)
    ));
}
