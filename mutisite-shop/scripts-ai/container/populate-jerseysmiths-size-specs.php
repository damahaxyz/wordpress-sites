<?php
/**
 * Populate `_mshop_variation_spec` meta on all Store C (www.jerseysmiths.com) variations
 * for the generic `variation-spec` plugin, matched atomically by `originId`.
 * Also removes legacy `_js_size_spec` meta keys to keep postmeta clean.
 */

if (!defined('WP_CLI') || !WP_CLI) {
    exit("Run via WP-CLI.\n");
}

if (get_current_blog_id() !== 3 || untrailingslashit(home_url()) !== 'https://www.jerseysmiths.com') {
    WP_CLI::error('Restricted strictly to Store C (blog_id=3, https://www.jerseysmiths.com).');
}

$map_path = '/import/data/wave1-size-specs.json';
if (!is_readable($map_path)) {
    WP_CLI::error('Size spec map not readable at ' . $map_path);
}

$spec_map = json_decode(file_get_contents($map_path), true, 512, JSON_THROW_ON_ERROR);

global $wpdb;
$posts = $wpdb->posts;
$meta  = $wpdb->postmeta;

// Snapshot Store A & B to guarantee zero cross-site impact
$other_before = [];
foreach ([1, 2] as $sid) {
    switch_to_blog($sid);
    $other_before[$sid] = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = '_mshop_variation_spec'");
    restore_current_blog();
}

$rows = $wpdb->get_results(
    "SELECT p.ID AS id, o.meta_value AS origin_id, sp.meta_id AS spec_meta_id, sp.meta_value AS cur_spec
       FROM {$posts} p
       JOIN {$meta} o ON o.post_id = p.ID AND BINARY o.meta_key = 'originId'
       LEFT JOIN {$meta} sp ON sp.post_id = p.ID AND sp.meta_key = '_mshop_variation_spec'
      WHERE p.post_type = 'product_variation'
        AND p.post_status NOT IN ('trash', 'auto-draft')
      ORDER BY p.ID",
    ARRAY_A
);

$wpdb->query('START TRANSACTION');
try {
    $written = 0;
    $missing = 0;
    foreach ($rows as $r) {
        $oid = (string) $r['origin_id'];
        if (!isset($spec_map[$oid])) {
            $missing++;
            continue;
        }
        $target = (string) $spec_map[$oid];
        if ((string) ($r['cur_spec'] ?? '') !== $target) {
            if ($r['spec_meta_id'] !== null) {
                $ok = $wpdb->update($meta, ['meta_value' => $target], ['meta_id' => (int) $r['spec_meta_id']], ['%s'], ['%d']);
            } else {
                $ok = $wpdb->insert($meta, ['post_id' => (int) $r['id'], 'meta_key' => '_mshop_variation_spec', 'meta_value' => $target], ['%d', '%s', '%s']);
            }
            if ($ok === false) {
                throw new RuntimeException('Failed writing _mshop_variation_spec for variation ' . $r['id']);
            }
            $written++;
        }
    }
    // Remove legacy _js_size_spec rows on Store C
    $cleaned_legacy = (int) $wpdb->delete($meta, ['meta_key' => '_js_size_spec'], ['%s']);
    $wpdb->query('COMMIT');
} catch (Throwable $e) {
    $wpdb->query('ROLLBACK');
    WP_CLI::error('Rolled back: ' . $e->getMessage());
}

wp_cache_flush();

foreach ($other_before as $sid => $before_cnt) {
    switch_to_blog($sid);
    $after_cnt = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = '_mshop_variation_spec'");
    restore_current_blog();
    if ($after_cnt !== $before_cnt) {
        WP_CLI::error("Store isolation violated on site {$sid}");
    }
}

WP_CLI::success(sprintf(
    'Store C _mshop_variation_spec updated: total_variations=%d, written=%d, missing=%d, cleaned_legacy=%d. Store A/B unchanged.',
    count($rows),
    $written,
    $missing,
    $cleaned_legacy
));
