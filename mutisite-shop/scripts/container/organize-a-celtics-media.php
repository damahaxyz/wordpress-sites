<?php
// One-time, idempotent classification of the known Celtics import. No file moves.
use MutisiteShop\MediaManager\Library;
if (get_current_blog_id() !== 1 || untrailingslashit(home_url()) !== 'https://www.courtvoro.com' || !class_exists(Library::class)) {
    WP_CLI::error('Only production store A with media-manager-plugin active is supported.');
}
$mode = $args[0] ?? 'check';
if (!in_array($mode, ['check', 'apply'], true)) { WP_CLI::error('Expected check or apply.'); }
$user = get_user_by('login', 'network_admin');
if (!$user) { WP_CLI::error('Expected network administrator.'); }
wp_set_current_user($user->ID);
$ids = array_map('intval', get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_pkv_asset_sha256', 'posts_per_page' => -1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC']));
$products = get_posts(['post_type' => 'product', 'post_status' => 'any', 'meta_key' => '_pkv_import_complete', 'meta_value' => 'prokitvault-boston-celtics-20261106', 'posts_per_page' => -1, 'fields' => 'ids']);
$category = get_term_by('slug', 'boston-celtics', 'product_cat');
if (count($ids) !== 413 || count($products) !== 126 || !$category) { WP_CLI::error('Unexpected imported image/product/category inventory.'); }
function mmp_import_snapshot(array $ids): array {
    global $wpdb;
    $files = [];
    foreach ($ids as $id) {
        $file = get_attached_file($id);
        if (!is_readable($file)) { throw new RuntimeException('Missing original attachment ' . $id); }
        $files[$id] = [wp_get_attachment_url($id), $file, hash_file('sha256', $file), get_post_meta($id, '_wp_attachment_metadata', true)];
    }
    // Snapshot all current hero/gallery refs, including variations and unrelated products.
    $refs = $wpdb->get_results("SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE meta_key IN ('_thumbnail_id','_product_image_gallery') ORDER BY post_id,meta_key,meta_id", ARRAY_A);
    return ['files' => hash('sha256', serialize($files)), 'product_references' => hash('sha256', serialize($refs))];
}
$before = mmp_import_snapshot($ids);
$created = []; $old = [];
try {
    $ensure = static function (string $name, int $parent) use (&$created): int {
        $terms = get_terms(['taxonomy' => Library::TAX, 'hide_empty' => false, 'name' => $name, 'parent' => $parent]);
        if (is_wp_error($terms)) { throw new RuntimeException($terms->get_error_message()); }
        if ($terms) { return (int) $terms[0]->term_id; }
        $r = new WP_REST_Request('POST', '/media-manager/v1/folders');
        $r->set_param('name', $name); $r->set_param('parent', $parent);
        $result = Library::save_folder($r);
        if (is_wp_error($result)) { throw new RuntimeException($result->get_error_message()); }
        $id = (int) $result->get_data()['id']; $created[] = $id; return $id;
    };
    if ($mode === 'check') {
        WP_CLI::log(wp_json_encode(['mode' => $mode, 'images' => count($ids), 'products' => count($products), 'snapshot' => $before]));
        return;
    }
    $root = $ensure('ATLANTIC', 0); $child = $ensure('Boston Celtics', $root);
    foreach ($ids as $id) {
        $old[$id] = Library::folder_id($id);
        if ($old[$id] && $old[$id] !== $child) { throw new RuntimeException('An imported image is already organized elsewhere: ' . $id); }
    }
    foreach (array_chunk($ids, 200) as $batch) {
        $result = Library::move($batch, $child);
        if (is_wp_error($result)) { throw new RuntimeException($result->get_error_message()); }
    }
    if ($before !== mmp_import_snapshot($ids)) { throw new RuntimeException('File or product reference snapshot changed.'); }
    foreach ($ids as $id) { if (Library::folder_id($id) !== $child) { throw new RuntimeException('Folder verification failed: ' . $id); } }
    WP_CLI::log(wp_json_encode(['site_id' => get_current_blog_id(), 'root_id' => $root, 'folder_id' => $child, 'path' => Library::folder_path($child), 'images' => count($ids), 'products' => count($products), 'snapshot_preserved' => $before, 'folders' => Library::folders()]));
} catch (Throwable $error) {
    $groups = [];
    foreach ($old as $id => $original) { $groups[$original][] = $id; }
    foreach ($groups as $original => $group) { foreach (array_chunk($group, 200) as $batch) { Library::move($batch, (int) $original); } }
    foreach (array_reverse($created) as $id) { wp_delete_term($id, Library::TAX); }
    WP_CLI::error($error->getMessage());
}
