<?php
/**
 * Safe, idempotent SKU migration for HoopVero (Site 2 only):
 * - Preserves each parent/variation source SKU into post meta `originId`
 * - Converts parent `_sku` to `HV-P` + 7-digit zero-padded post ID
 * - Converts variation `_sku` to `HV-V` + 7-digit zero-padded post ID
 * - Syncs `wc_product_meta_lookup.sku` and verifies 0 collisions / 0 mismatches
 *
 * Usage:
 *   ./scripts-ai/wp.sh --url=https://www.hoopvero.com eval-file /opt/mutisite/scripts-ai/migrate-hoopvero-skus.php
 */

if (!defined('WP_CLI') || !WP_CLI) {
    exit("Run via WP-CLI.\n");
}

if (get_current_blog_id() !== 2 || untrailingslashit(home_url()) !== 'https://www.hoopvero.com') {
    WP_CLI::error('This SKU migration is restricted strictly to Site 2 (https://www.hoopvero.com).');
}

global $wpdb;
$posts  = $wpdb->posts;
$meta   = $wpdb->postmeta;
$lookup = $wpdb->prefix . 'wc_product_meta_lookup';

// 1. Read all active products & variations
$rows = $wpdb->get_results(
    "SELECT p.ID AS id, p.post_type AS type,
            sku.meta_id AS sku_meta_id, sku.meta_value AS sku,
            origin.meta_id AS origin_meta_id, origin.meta_value AS origin
       FROM {$posts} p
       LEFT JOIN {$meta} sku ON sku.post_id = p.ID AND sku.meta_key = '_sku'
       LEFT JOIN {$meta} origin ON origin.post_id = p.ID AND BINARY origin.meta_key = 'originId'
      WHERE p.post_type IN ('product', 'product_variation')
        AND p.post_status NOT IN ('trash', 'auto-draft')
      ORDER BY p.ID",
    ARRAY_A
);

if (!is_array($rows) || $wpdb->last_error) {
    WP_CLI::error('Failed reading Site 2 product rows: ' . $wpdb->last_error);
}

$total_parents    = 0;
$total_variations = 0;
$seen_new_skus    = [];
$plan             = [];

foreach ($rows as $row) {
    $id      = (int) $row['id'];
    $is_var  = $row['type'] === 'product_variation';
    $prefix  = $is_var ? 'HV-V' : 'HV-P';
    $new_sku = $prefix . str_pad((string) $id, max(7, strlen((string) $id)), '0', STR_PAD_LEFT);

    if (isset($seen_new_skus[$new_sku])) {
        WP_CLI::error("Internal SKU collision detected: {$new_sku}");
    }
    $seen_new_skus[$new_sku] = $id;

    if ($is_var) {
        $total_variations++;
    } else {
        $total_parents++;
    }

    $cur_sku    = $row['sku'] !== null ? (string) $row['sku'] : '';
    $cur_origin = $row['origin'] !== null ? (string) $row['origin'] : '';

    // Determine originId: keep existing originId if already migrated, otherwise capture current source SKU
    $target_origin = $cur_origin !== '' ? $cur_origin : ($cur_sku !== '' && $cur_sku !== $new_sku ? $cur_sku : '');

    $plan[] = [
        'id'             => $id,
        'sku_meta_id'    => $row['sku_meta_id'] !== null ? (int) $row['sku_meta_id'] : null,
        'cur_sku'        => $cur_sku,
        'new_sku'        => $new_sku,
        'origin_meta_id' => $row['origin_meta_id'] !== null ? (int) $row['origin_meta_id'] : null,
        'cur_origin'     => $cur_origin,
        'target_origin'  => $target_origin,
    ];
}

WP_CLI::log(sprintf('Preflight OK on Site 2: parents=%d, variations=%d, total=%d.', $total_parents, $total_variations, count($plan)));

// 2. Apply atomically in a transaction
$wpdb->query('START TRANSACTION');
try {
    $origin_inserted = 0;
    $sku_updated     = 0;

    foreach ($plan as $item) {
        if ($item['target_origin'] !== '' && $item['cur_origin'] === '') {
            $ok = $wpdb->insert(
                $meta,
                [
                    'post_id'    => $item['id'],
                    'meta_key'   => 'originId',
                    'meta_value' => $item['target_origin'],
                ],
                ['%d', '%s', '%s']
            );
            if ($ok === false) {
                throw new RuntimeException('Failed inserting originId for ID ' . $item['id'] . ': ' . $wpdb->last_error);
            }
            $origin_inserted++;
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
    }

    // Sync wc_product_meta_lookup.sku directly from _sku
    $sync_ok = $wpdb->query(
        "UPDATE {$lookup} l
           JOIN {$meta} m ON m.post_id = l.product_id AND m.meta_key = '_sku'
            SET l.sku = m.meta_value"
    );
    if ($sync_ok === false) {
        throw new RuntimeException('Failed syncing wc_product_meta_lookup: ' . $wpdb->last_error);
    }

    $wpdb->query('COMMIT');
} catch (Throwable $e) {
    $wpdb->query('ROLLBACK');
    WP_CLI::error('Migration rolled back: ' . $e->getMessage());
}

// Clear object cache so WooCommerce reads fresh _sku and originId
wp_cache_flush();

// 3. Full post-migration verification
$bad_sku = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM {$posts} p
       LEFT JOIN {$meta} s ON s.post_id = p.ID AND s.meta_key = '_sku'
      WHERE p.post_type IN ('product', 'product_variation')
        AND p.post_status NOT IN ('trash', 'auto-draft')
        AND (s.meta_value IS NULL OR s.meta_value <> CONCAT('HV-', IF(p.post_type = 'product', 'P', 'V'), LPAD(CAST(p.ID AS CHAR), GREATEST(7, LENGTH(p.ID)), '0')))"
);
$bad_lookup = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM {$lookup} l
       JOIN {$meta} s ON s.post_id = l.product_id AND s.meta_key = '_sku'
      WHERE l.sku <> s.meta_value"
);
$missing_origin = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM {$posts} p
       LEFT JOIN {$meta} o ON o.post_id = p.ID AND BINARY o.meta_key = 'originId'
      WHERE p.post_type IN ('product', 'product_variation')
        AND p.post_status NOT IN ('trash', 'auto-draft')
        AND (o.meta_value IS NULL OR o.meta_value = '')"
);

if ($bad_sku > 0 || $bad_lookup > 0 || $missing_origin > 0) {
    WP_CLI::error(sprintf('Verification failed: bad_sku=%d, bad_lookup=%d, missing_origin=%d', $bad_sku, $bad_lookup, $missing_origin));
}

WP_CLI::success(sprintf(
    'Site 2 SKU migration verified: parents=%d (HV-P*), variations=%d (HV-V*), origin_inserted=%d, sku_updated=%d, bad_sku=0, bad_lookup=0, missing_origin=0.',
    $total_parents,
    $total_variations,
    $origin_inserted,
    $sku_updated
));
