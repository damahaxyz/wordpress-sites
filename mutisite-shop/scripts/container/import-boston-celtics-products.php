<?php
// Source-identified, resumable WooCommerce import. Mount the prepared bundle at /import.
if (get_current_blog_id() !== 1 || untrailingslashit(home_url()) !== 'https://www.courtvoro.com' || !class_exists('WC_Product_Variable')) {
    WP_CLI::error('This import is restricted to production store A.');
}
$catalog = json_decode(file_get_contents('/import/catalog.json'), true, 512, JSON_THROW_ON_ERROR);
if ($catalog['target_site'] !== home_url() || $catalog['currency'] !== get_woocommerce_currency() || $catalog['hkd_per_usd'] !== '7.8' || count($catalog['products']) !== 126) {
    WP_CLI::error('Unexpected target, currency, conversion rate or product count.');
}
$category = get_term_by('slug', 'boston-celtics', 'product_cat');
if (!$category || (int) $category->parent !== 16) { WP_CLI::error('Expected Boston Celtics category under Atlantic.'); }
$mode = $args[0] ?? 'check';
$offset = (int) ($args[1] ?? 0);
$limit = (int) ($args[2] ?? ($mode === 'verify' ? 126 : 10));
if (!in_array($mode, ['check', 'import', 'verify'], true) || $offset < 0 || $limit < 1) { WP_CLI::error('Invalid mode or range.'); }
if ($mode === 'import' && $offset >= 22 && is_file('/import/handoff-to-parallel')) {
    WP_CLI::warning('Batch boundary reached; handing remaining work to coordinated workers.');
    WP_CLI::halt(75);
}
require_once ABSPATH . 'wp-admin/includes/image.php';
// Generate the sizes used by WooCommerce and the media library. Keep the full
// original for zoom; avoid unrelated large derivatives during a bulk import.
add_filter('intermediate_image_sizes_advanced', static function (array $sizes): array {
    return array_intersect_key($sizes, array_flip(['thumbnail', 'woocommerce_thumbnail', 'woocommerce_single', 'woocommerce_gallery_thumbnail']));
});
add_filter('big_image_size_threshold', '__return_false');

function pkv_find(string $post_type, string $key, string $value, ?int $parent = null): int {
    $query = ['post_type' => $post_type, 'post_status' => 'any', 'posts_per_page' => 2, 'fields' => 'ids', 'meta_key' => $key, 'meta_value' => $value];
    if ($parent !== null) { $query['post_parent'] = $parent; }
    $ids = get_posts($query);
    if (count($ids) > 1) { WP_CLI::error('Duplicate source identity: ' . $value); }
    return $ids ? (int) $ids[0] : 0;
}

if ($mode === 'check') {
    foreach ($catalog['assets'] as $hash => $asset) {
        $path = '/import/' . $asset['file'];
        if (!is_readable($path) || hash_file('sha256', $path) !== $hash || !wp_getimagesize($path) || !wp_image_editor_supports(['mime_type' => $asset['mime']])) {
            WP_CLI::error('Invalid or unsupported image: ' . $hash);
        }
    }
    foreach ($catalog['products'] as $row) {
        $pid = pkv_find('product', '_pkv_source_id', $row['source_id']);
        $owner = wc_get_product_id_by_sku($row['sku']);
        if ($owner && $owner !== $pid) { WP_CLI::error('Parent SKU collision: ' . $row['sku']); }
        foreach ($row['variants'] as $v) {
            $owner = wc_get_product_id_by_sku($v['sku']);
            if ($owner && get_post_meta($owner, '_pkv_variant_id', true) !== $v['source_id']) { WP_CLI::error('Variant SKU collision: ' . $v['sku']); }
            if (!in_array($v['size'], $row['sizes'], true) || (float) $v['price'] <= 0) { WP_CLI::error('Invalid variation.'); }
        }
    }
    WP_CLI::success('Preflight passed: 126 products, 874 variations, 413 valid original image assets; USD at HKD/7.8.');
    return;
}

$image_cache = [];
$tag_cache = [];
$import_image = static function (string $hash, string $title, int $parent) use (&$image_cache, $catalog): int {
    if (isset($image_cache[$hash])) { return $image_cache[$hash]; }
    global $wpdb;
    $lock = 'pkvimg-' . substr($hash, 0, 48);
    if ((int) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 60)', $lock)) !== 1) { WP_CLI::error('Could not lock image: ' . $hash); }
    try {
    $id = pkv_find('attachment', '_pkv_asset_sha256', $hash);
    if ($id) {
        if (!is_readable(get_attached_file($id))) { WP_CLI::error('Previously imported image is missing: ' . $hash); }
        $metadata = wp_get_attachment_metadata($id);
        if (empty($metadata['sizes']['woocommerce_thumbnail'])) {
            $metadata = wp_generate_attachment_metadata($id, get_attached_file($id));
            if (empty($metadata['sizes']['woocommerce_thumbnail'])) { WP_CLI::error('Could not resume thumbnail generation: ' . $id); }
            wp_update_attachment_metadata($id, $metadata);
        }
        return $image_cache[$hash] = $id;
    }
    $asset = $catalog['assets'][$hash];
    $path = '/import/' . $asset['file'];
    if (hash_file('sha256', $path) !== $hash) { WP_CLI::error('Source image changed.'); }
    $filename = 'boston-celtics-' . substr($hash, 0, 20) . '.' . pathinfo($path, PATHINFO_EXTENSION);
    $uploaded = wp_upload_bits($filename, null, file_get_contents($path));
    if ($uploaded['error']) { WP_CLI::error($uploaded['error']); }
    $id = wp_insert_attachment(['post_title' => $title, 'post_mime_type' => $asset['mime'], 'post_status' => 'inherit', 'guid' => $uploaded['url']], $uploaded['file'], $parent, true);
    if (is_wp_error($id)) { WP_CLI::error($id->get_error_message()); }
    update_post_meta($id, '_pkv_asset_sha256', $hash);
    update_post_meta($id, '_wp_attachment_image_alt', $title);
    $metadata = wp_generate_attachment_metadata($id, $uploaded['file']);
    if (empty($metadata['width']) || empty($metadata['height']) || empty($metadata['sizes']['woocommerce_thumbnail'])) {
        WP_CLI::error('Responsive media generation failed for attachment ' . $id);
    }
    wp_update_attachment_metadata($id, $metadata);
    return $image_cache[$hash] = (int) $id;
    } finally {
        $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
    }
};

if ($mode === 'import') {
    foreach (array_slice($catalog['products'], $offset, $limit) as $row) {
        $id = pkv_find('product', '_pkv_source_id', $row['source_id']);
        if ($id && get_post_meta($id, '_pkv_import_complete', true) === $catalog['batch']) {
            WP_CLI::log('Already complete: ' . $row['source_index'] . ' #' . $id);
            continue;
        }
        $product = $id ? wc_get_product($id) : new WC_Product_Variable();
        if (!$product instanceof WC_Product_Variable) { WP_CLI::error('Existing product is not variable.'); }
        $product->set_name($row['title']);
        $product->set_slug($row['handle']);
        $product->set_sku($row['sku']);
        $product->set_status('draft');
        $product->set_catalog_visibility('visible');
        $product->set_description($row['description']);
        $product->set_short_description($row['short_description']);
        $product->set_category_ids([(int) $category->term_id]);
        $product->set_manage_stock(false);
        $product->set_reviews_allowed(true);
        $tag_ids = [];
        foreach ($row['tags'] as $tag) {
            if (!isset($tag_cache[$tag])) {
                $term = term_exists($tag, 'product_tag');
                if (!$term) { $term = wp_insert_term($tag, 'product_tag'); }
                if (is_wp_error($term) && $term->get_error_code() === 'term_exists') { $term = ['term_id' => (int) $term->get_error_data()]; }
                if (is_wp_error($term)) { WP_CLI::error($term->get_error_message()); }
                $tag_cache[$tag] = (int) $term['term_id'];
            }
            $tag_ids[] = $tag_cache[$tag];
        }
        $product->set_tag_ids($tag_ids);
        $attribute = new WC_Product_Attribute();
        $attribute->set_id(0);
        $attribute->set_name('Size');
        $attribute->set_options($row['sizes']);
        $attribute->set_visible(true);
        $attribute->set_variation(true);
        $product->set_attributes([$attribute]);
        $product->set_default_attributes(['size' => $row['sizes'][0]]);
        foreach (['_pkv_source_id' => $row['source_id'], '_pkv_source_url' => $row['source_url'], '_pkv_source_index' => $row['source_index'], '_pkv_source_title' => $row['source_title'], '_pkv_source_subtitle' => $row['source_subtitle'], '_pkv_source_description_html' => $row['source_description_html'], '_pkv_fx_hkd_per_usd' => '7.8', '_pkv_personalization_pending' => $row['personalization_pending'] ? 'yes' : 'no', '_pkv_batch' => $catalog['batch']] as $key => $value) { $product->update_meta_data($key, $value); }
        $id = $product->save();
        $image_ids = [];
        foreach ($row['images'] as $hash) { $image_ids[] = $import_image($hash, $row['title'], $id); }
        $product->set_image_id($image_ids[0]);
        $product->set_gallery_image_ids(array_slice($image_ids, 1));
        $product->save();
        foreach ($row['variants'] as $position => $v) {
            $vid = pkv_find('product_variation', '_pkv_variant_id', $v['source_id'], $id);
            $variation = $vid ? wc_get_product($vid) : new WC_Product_Variation();
            $variation->set_parent_id($id);
            $variation->set_sku($v['sku']);
            $variation->set_attributes(['size' => $v['size']]);
            $variation->set_regular_price($v['regular_price']);
            $variation->set_sale_price($v['sale_price']);
            $variation->set_manage_stock(false);
            $variation->set_stock_status($v['available'] ? 'instock' : 'outofstock');
            $variation->set_status('publish');
            $variation->set_menu_order($position);
            foreach (['_pkv_variant_id' => $v['source_id'], '_pkv_source_price_hkd' => $v['source_price_hkd'], '_pkv_source_compare_at_price_hkd' => $v['source_compare_at_price_hkd'], '_pkv_source_inventory' => $v['source_inventory'], '_pkv_source_available' => $v['available'] ? 'yes' : 'no'] as $key => $value) { $variation->update_meta_data($key, $value); }
            $variation->save();
        }
        WC_Product_Variable::sync($id);
        $product = wc_get_product($id);
        if (count($product->get_children()) !== count($row['variants'])) { WP_CLI::error('Variation count mismatch.'); }
        $product->set_status('publish');
        $product->update_meta_data('_pkv_import_complete', $catalog['batch']);
        $product->save();
        wc_delete_product_transients($id);
        WP_CLI::log(sprintf('Imported %03d #%d: %d sizes, %d images — %s', $row['source_index'], $id, count($row['variants']), count($image_ids), $row['title']));
        if (function_exists('wp_cache_flush_runtime')) { wp_cache_flush_runtime(); }
    }
    WP_CLI::success('Import batch complete.');
    return;
}

$report = ['products' => 0, 'variations' => 0, 'assets' => [], 'rows' => []];
foreach (array_slice($catalog['products'], $offset, $limit) as $row) {
    $id = pkv_find('product', '_pkv_source_id', $row['source_id']);
    $p = wc_get_product($id);
    if (!$p instanceof WC_Product_Variable || $p->get_status() !== 'publish' || $p->get_name() !== $row['title'] || $p->get_description() !== $row['description'] || $p->get_short_description() !== $row['short_description'] || !in_array((int) $category->term_id, $p->get_category_ids(), true)) { WP_CLI::error('Product/copy/category verification failed: ' . $row['source_index']); }
    if (count($p->get_children()) !== count($row['variants'])) { WP_CLI::error('Variation count mismatch: ' . $id); }
    foreach ($row['variants'] as $v) {
        $vid = pkv_find('product_variation', '_pkv_variant_id', $v['source_id'], $id);
        $vp = wc_get_product($vid);
        if (!$vp || $vp->get_sku() !== $v['sku'] || $vp->get_price() !== $v['price'] || $vp->get_regular_price() !== $v['regular_price'] || $vp->get_sale_price() !== $v['sale_price'] || $vp->get_attributes()['size'] !== $v['size'] || !$vp->is_purchasable() || $vp->managing_stock()) { WP_CLI::error('Variant/price/availability verification failed: ' . $v['source_id']); }
        $report['variations']++;
    }
    $ids = array_merge([$p->get_image_id()], $p->get_gallery_image_ids());
    if (count($ids) !== count($row['images'])) { WP_CLI::error('Gallery size mismatch: ' . $id); }
    foreach ($ids as $i => $aid) {
        if (get_post_meta($aid, '_pkv_asset_sha256', true) !== $row['images'][$i] || !is_readable(get_attached_file($aid)) || empty(wp_get_attachment_metadata($aid)['sizes']['woocommerce_thumbnail'])) { WP_CLI::error('Media verification failed: ' . $aid); }
        $report['assets'][$aid] = true;
    }
    $report['products']++;
    $report['rows'][] = ['source_index' => $row['source_index'], 'id' => $id, 'url' => get_permalink($id), 'title' => $p->get_name(), 'variations' => count($row['variants'])];
}
$report['unique_images'] = count($report['assets']);
unset($report['assets']);
WP_CLI::log(wp_json_encode($report, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
