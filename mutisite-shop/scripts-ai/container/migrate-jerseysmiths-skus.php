<?php
/**
 * Safe, atomic, idempotent SKU & originId migration for JerseySmiths (Store C only).
 *
 * - Sets post meta `originId` (case-sensitive) to:
 *     - Parent products:   `source.id` (from catalog.json / `_js_source_id`)
 *     - Variations:        `source_variant_id` (from catalog.json matched by current/source SKU)
 * - Updates `_sku` to:
 *     - Parent products:   `JS-P` + 7-digit zero-padded post ID
 *     - Variations:        `JS-V` + 7-digit zero-padded post ID
 * - Syncs `wc_product_meta_lookup.sku`, flushes caches, and verifies 0 missing / 0 collisions.
 *
 * Usage:
 *   docker compose --profile tools run --rm -T \
 *     -v /root/wordpress-sites/mutisite-shop/data/soccer-wave1:/import/data:ro \
 *     wpcli wp --url=https://www.jerseysmiths.com eval-file /opt/mutisite/scripts/migrate-jerseysmiths-skus.php
 */

if (!defined('WP_CLI') || !WP_CLI) {
    exit("Run via WP-CLI.\n");
}

if (get_current_blog_id() !== 3 || untrailingslashit(home_url()) !== 'https://www.jerseysmiths.com') {
    WP_CLI::error('Restricted strictly to Store C (blog_id=3, https://www.jerseysmiths.com).');
}

$catalog_path = '/import/data/catalog.json';
if (!is_readable($catalog_path)) {
    WP_CLI::error('Catalog file not readable at ' . $catalog_path);
}

$catalog = json_decode(file_get_contents($catalog_path), true, 512, JSON_THROW_ON_ERROR);
$parent_origin_by_old_sku = [];
$parent_origin_by_slug    = [];
$var_origin_by_old_sku    = [];
$var_origin_by_parent_sz  = [];

foreach ($catalog['products'] ?? [] as $p) {
    $src_id = (string) ($p['source']['id'] ?? '');
    if ($src_id === '') {
        WP_CLI::error('Missing source.id in catalog for ' . ($p['id'] ?? 'unknown'));
    }
    $parent_origin_by_old_sku[$p['sku']]  = $src_id;
    $parent_origin_by_slug[$p['slug']]    = $src_id;
    foreach ($p['variants'] ?? [] as $v) {
        $v_src_id = (string) ($v['source_variant_id'] ?? '');
        if ($v_src_id === '') {
            WP_CLI::error('Missing source_variant_id in catalog for ' . ($v['sku'] ?? 'unknown'));
        }
        $var_origin_by_old_sku[$v['sku']] = $v_src_id;
        $var_origin_by_parent_sz[$src_id . '|' . sanitize_title((string) $v['size'])] = $v_src_id;
    }
}

global $wpdb;
$posts  = $wpdb->posts;
$meta   = $wpdb->postmeta;
$lookup = $wpdb->prefix . 'wc_product_meta_lookup';

// Snapshot Store A & B counts to prove zero cross-site impact
$other_before = [];
foreach ([1, 2] as $sid) {
    switch_to_blog($sid);
    $other_before[$sid] = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE BINARY meta_key = 'originId'");
    restore_current_blog();
}

$rows = $wpdb->get_results(
    "SELECT p.ID AS id, p.post_type AS type, p.post_parent AS parent_id, p.post_name AS slug,
            sku.meta_id AS sku_meta_id, sku.meta_value AS sku,
            origin.meta_id AS origin_meta_id, origin.meta_value AS origin,
            src.meta_value AS js_source_id,
            sz.meta_value AS var_size
       FROM {$posts} p
       LEFT JOIN {$meta} sku ON sku.post_id = p.ID AND sku.meta_key = '_sku'
       LEFT JOIN {$meta} origin ON origin.post_id = p.ID AND BINARY origin.meta_key = 'originId'
       LEFT JOIN {$meta} src ON src.post_id = p.ID AND src.meta_key = '_js_source_id'
       LEFT JOIN {$meta} sz ON sz.post_id = p.ID AND sz.meta_key = 'attribute_pa_size'
      WHERE p.post_type IN ('product', 'product_variation')
        AND p.post_status NOT IN ('trash', 'auto-draft')
      ORDER BY p.ID",
    ARRAY_A
);

if (!is_array($rows) || $wpdb->last_error) {
    WP_CLI::error('Failed reading Store C rows: ' . $wpdb->last_error);
}

// First pass: resolve parent post_id -> parent originId
$parent_id_to_origin = [];
foreach ($rows as $r) {
    if ($r['type'] !== 'product') {
        continue;
    }
    $pid = (int) $r['id'];
    $orig = (string) ($r['origin'] ?? '');
    if ($orig === '') {
        $orig = (string) ($r['js_source_id'] ?? '');
    }
    if ($orig === '' && isset($parent_origin_by_old_sku[$r['sku']])) {
        $orig = $parent_origin_by_old_sku[$r['sku']];
    }
    if ($orig === '' && isset($parent_origin_by_slug[$r['slug']])) {
        $orig = $parent_origin_by_slug[$r['slug']];
    }
    if ($orig === '') {
        WP_CLI::error("Could not resolve parent originId for product ID={$pid} sku={$r['sku']}");
    }
    $parent_id_to_origin[$pid] = $orig;
}

// Build complete migration plan
$plan = [];
$seen_new_skus = [];
$seen_origins  = [];
$total_parents = 0;
$total_vars    = 0;

foreach ($rows as $r) {
    $id     = (int) $r['id'];
    $is_var = $r['type'] === 'product_variation';
    $prefix = $is_var ? 'JS-V' : 'JS-P';
    $new_sku = $prefix . str_pad((string) $id, max(7, strlen((string) $id)), '0', STR_PAD_LEFT);

    if (isset($seen_new_skus[$new_sku])) {
        WP_CLI::error('Duplicate generated SKU: ' . $new_sku);
    }
    $seen_new_skus[$new_sku] = $id;

    if ($is_var) {
        $total_vars++;
        $target_origin = (string) ($r['origin'] ?? '');
        if ($target_origin === '' && isset($var_origin_by_old_sku[$r['sku']])) {
            $target_origin = $var_origin_by_old_sku[$r['sku']];
        }
        if ($target_origin === '') {
            $p_orig = $parent_id_to_origin[(int) $r['parent_id']] ?? '';
            $sz_key = $p_orig . '|' . (string) ($r['var_size'] ?? '');
            if (isset($var_origin_by_parent_sz[$sz_key])) {
                $target_origin = $var_origin_by_parent_sz[$sz_key];
            }
        }
        if ($target_origin === '') {
            WP_CLI::error("Could not resolve variation originId for ID={$id} parent={$r['parent_id']} sku={$r['sku']}");
        }
    } else {
        $total_parents++;
        $target_origin = $parent_id_to_origin[$id];
    }

    if (isset($seen_origins[$target_origin])) {
        WP_CLI::error("Duplicate originId {$target_origin} between ID {$seen_origins[$target_origin]} and ID {$id}");
    }
    $seen_origins[$target_origin] = $id;

    $plan[] = [
        'id'             => $id,
        'type'           => $r['type'],
        'sku_meta_id'    => $r['sku_meta_id'] !== null ? (int) $r['sku_meta_id'] : null,
        'cur_sku'        => (string) ($r['sku'] ?? ''),
        'new_sku'        => $new_sku,
        'origin_meta_id' => $r['origin_meta_id'] !== null ? (int) $r['origin_meta_id'] : null,
        'cur_origin'     => (string) ($r['origin'] ?? ''),
        'target_origin'  => $target_origin,
    ];
}

WP_CLI::log(sprintf('Preflight OK on Store C: parents=%d, variations=%d, total=%d.', $total_parents, $total_vars, count($plan)));

$wpdb->query('START TRANSACTION');
try {
    $origin_written = 0;
    $sku_updated    = 0;

    foreach ($plan as $item) {
        if ($item['cur_origin'] !== $item['target_origin']) {
            if ($item['origin_meta_id'] !== null) {
                $ok = $wpdb->update(
                    $meta,
                    ['meta_value' => $item['target_origin']],
                    ['meta_id' => $item['origin_meta_id']],
                    ['%s'],
                    ['%d']
                );
            } else {
                $ok = $wpdb->insert(
                    $meta,
                    [
                        'post_id'    => $item['id'],
                        'meta_key'   => 'originId',
                        'meta_value' => $item['target_origin'],
                    ],
                    ['%d', '%s', '%s']
                );
            }
            if ($ok === false) {
                throw new RuntimeException('Failed writing originId for ID ' . $item['id'] . ': ' . $wpdb->last_error);
            }
            $origin_written++;
        }

        if ($item['cur_sku'] !== $item['new_sku']) {
            if ($item['sku_meta_id'] !== null) {
                $ok = $wpdb->update(
                    $meta,
                    ['meta_value' => $item['new_sku']],
                    ['meta_id' => $item['sku_meta_id']],
                    ['%s'],
                    ['%d']
                );
            } else {
                $ok = $wpdb->insert(
                    $meta,
                    [
                        'post_id'    => $item['id'],
                        'meta_key'   => '_sku',
                        'meta_value' => $item['new_sku'],
                    ],
                    ['%d', '%s', '%s']
                );
            }
            if ($ok === false) {
                throw new RuntimeException('Failed updating _sku for ID ' . $item['id'] . ': ' . $wpdb->last_error);
            }
            $sku_updated++;
        }

        $ok_lookup = $wpdb->update(
            $lookup,
            ['sku' => $item['new_sku']],
            ['product_id' => $item['id']],
            ['%s'],
            ['%d']
        );
        if ($ok_lookup === false) {
            throw new RuntimeException('Failed syncing lookup sku for ID ' . $item['id'] . ': ' . $wpdb->last_error);
        }
    }

    $wpdb->query('COMMIT');
} catch (Throwable $e) {
    $wpdb->query('ROLLBACK');
    WP_CLI::error('Rolled back migration: ' . $e->getMessage());
}

wp_cache_flush();

// Verification queries
$missing_origin = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM {$posts} p
      LEFT JOIN {$meta} o ON o.post_id = p.ID AND BINARY o.meta_key = 'originId'
     WHERE p.post_type IN ('product', 'product_variation')
       AND p.post_status NOT IN ('trash', 'auto-draft')
       AND (o.meta_value IS NULL OR o.meta_value = '')"
);

$bad_sku = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM {$posts} p
      LEFT JOIN {$meta} s ON s.post_id = p.ID AND s.meta_key = '_sku'
     WHERE p.post_type IN ('product', 'product_variation')
       AND p.post_status NOT IN ('trash', 'auto-draft')
       AND (
           (p.post_type = 'product' AND s.meta_value NOT REGEXP '^JS-P[0-9]{7,}$')
        OR (p.post_type = 'product_variation' AND s.meta_value NOT REGEXP '^JS-V[0-9]{7,}$')
       )"
);

$lookup_mismatch = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM {$lookup} l
      JOIN {$meta} s ON s.post_id = l.product_id AND s.meta_key = '_sku'
     WHERE l.sku <> s.meta_value"
);

// Check Store A & B untouched
foreach ($other_before as $sid => $before_cnt) {
    switch_to_blog($sid);
    $after_cnt = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE BINARY meta_key = 'originId'");
    restore_current_blog();
    if ($after_cnt !== $before_cnt) {
        WP_CLI::error("Store isolation violated on site {$sid}");
    }
}

// Show 2 sample parents + 2 sample variations
$samples = $wpdb->get_results(
    "SELECT p.ID, p.post_type, s.meta_value AS sku, o.meta_value AS originId
       FROM {$posts} p
       JOIN {$meta} s ON s.post_id = p.ID AND s.meta_key = '_sku'
       JOIN {$meta} o ON o.post_id = p.ID AND BINARY o.meta_key = 'originId'
      WHERE p.post_type IN ('product', 'product_variation')
        AND p.post_status = 'publish'
      ORDER BY p.ID ASC
      LIMIT 6",
    ARRAY_A
);
foreach ($samples as $sp) {
    WP_CLI::log(sprintf('Sample %s #%d: sku=%s | originId=%s', $sp['post_type'], $sp['ID'], $sp['sku'], $sp['originId']));
}

if ($missing_origin > 0 || $bad_sku > 0 || $lookup_mismatch > 0) {
    WP_CLI::error(sprintf('Verification failed: missing_origin=%d, bad_sku=%d, lookup_mismatch=%d', $missing_origin, $bad_sku, $lookup_mismatch));
}

WP_CLI::success(sprintf(
    'Store C migration verified: parents=%d, variations=%d, origin_written=%d, sku_updated=%d, missing_origin=0, bad_sku=0, lookup_mismatch=0. Store A/B unchanged.',
    $total_parents,
    $total_vars,
    $origin_written,
    $sku_updated
));
