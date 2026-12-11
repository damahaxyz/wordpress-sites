<?php
/**
 * Atomic Plan A USD price migration for Store C (www.jerseysmiths.com, blog_id=3).
 *
 * Updates variation `_regular_price`, `_sale_price`, `_price` from
 * `/import/data/wave1-price-plan-a.json` matched by `originId`, syncs all parent
 * variable products + `wc_product_meta_lookup`, flushes caches, and verifies 0 anomalies.
 */

if (!defined('WP_CLI') || !WP_CLI) {
    exit("Run via WP-CLI.\n");
}

if (get_current_blog_id() !== 3 || untrailingslashit(home_url()) !== 'https://www.jerseysmiths.com') {
    WP_CLI::error('Restricted strictly to Store C (blog_id=3, https://www.jerseysmiths.com).');
}

$plan_path = '/import/data/wave1-price-plan-a.json';
if (!is_readable($plan_path)) {
    WP_CLI::error('Price plan not readable at ' . $plan_path);
}

$plan = json_decode(file_get_contents($plan_path), true, 512, JSON_THROW_ON_ERROR);
if (!is_array($plan) || empty($plan)) {
    WP_CLI::error('Invalid or empty price plan.');
}

global $wpdb;
$posts  = $wpdb->posts;
$meta   = $wpdb->postmeta;
$lookup = $wpdb->prefix . 'wc_product_meta_lookup';

// Snapshot Store A & B price checksums to prove zero cross-site impact
$other_before = [];
foreach ([1, 2] as $sid) {
    switch_to_blog($sid);
    $other_before[$sid] = (string) $wpdb->get_var(
        "SELECT COALESCE(SUM(CAST(meta_value AS DECIMAL(12,2))), 0) FROM {$wpdb->postmeta} WHERE meta_key = '_price'"
    );
    restore_current_blog();
}

$rows = $wpdb->get_results(
    "SELECT p.ID AS id, p.post_parent AS parent_id, o.meta_value AS origin_id
       FROM {$posts} p
       JOIN {$meta} o ON o.post_id = p.ID AND BINARY o.meta_key = 'originId'
      WHERE p.post_type = 'product_variation'
        AND p.post_status NOT IN ('trash', 'auto-draft')
      ORDER BY p.ID",
    ARRAY_A
);

// Preflight validate every variation in Store C has a valid plan entry
$parent_ids = [];
$work = [];
foreach ($rows as $r) {
    $oid = (string) $r['origin_id'];
    if (!isset($plan[$oid])) {
        WP_CLI::error('Missing price plan entry for variation #' . $r['id'] . ' originId=' . $oid);
    }
    $reg  = (string) $plan[$oid]['regular_price'];
    $sale = (string) $plan[$oid]['sale_price'];
    if ($sale !== '' && (float) $sale >= (float) $reg) {
        WP_CLI::error("Invalid plan prices for {$oid}: sale={$sale} >= regular={$reg}");
    }
    $eff = $sale !== '' ? $sale : $reg;
    $work[] = [
        'id'        => (int) $r['id'],
        'parent_id' => (int) $r['parent_id'],
        'reg'       => $reg,
        'sale'      => $sale,
        'eff'       => $eff,
    ];
    $parent_ids[(int) $r['parent_id']] = true;
}

WP_CLI::log(sprintf('Preflight OK on Store C: variations=%d, parents=%d.', count($work), count($parent_ids)));

$upsert_meta = static function (int $post_id, string $key, string $val) use ($wpdb, $meta): void {
    $existing_id = $wpdb->get_var($wpdb->prepare(
        "SELECT meta_id FROM {$meta} WHERE post_id = %d AND meta_key = %s ORDER BY meta_id ASC LIMIT 1",
        $post_id,
        $key
    ));
    if ($existing_id) {
        $ok = $wpdb->update($meta, ['meta_value' => $val], ['meta_id' => (int) $existing_id], ['%s'], ['%d']);
    } else {
        $ok = $wpdb->insert($meta, ['post_id' => $post_id, 'meta_key' => $key, 'meta_value' => $val], ['%d', '%s', '%s']);
    }
    if ($ok === false) {
        throw new RuntimeException("Failed updating {$key} on post {$post_id}: " . $wpdb->last_error);
    }
};

$wpdb->query('START TRANSACTION');
try {
    foreach ($work as $w) {
        $upsert_meta($w['id'], '_regular_price', $w['reg']);
        $upsert_meta($w['id'], '_sale_price', $w['sale']);
        $upsert_meta($w['id'], '_price', $w['eff']);
        $wpdb->update(
            $lookup,
            [
                'min_price' => $w['eff'],
                'max_price' => $w['eff'],
                'onsale'    => $w['sale'] !== '' ? 1 : 0,
            ],
            ['product_id' => $w['id']],
            ['%s', '%s', '%d'],
            ['%d']
        );
    }
    $wpdb->query('COMMIT');
} catch (Throwable $e) {
    $wpdb->query('ROLLBACK');
    WP_CLI::error('Rolled back price update: ' . $e->getMessage());
}

// Clear cache & sync parent variable products (min/max price, onsale lookup, transients)
wp_cache_flush();
$data_store = WC_Data_Store::load('product-variable');
$synced = 0;
foreach (array_keys($parent_ids) as $pid) {
    wc_delete_product_transients($pid);
    $parent = wc_get_product($pid);
    if ($parent instanceof WC_Product_Variable) {
        $data_store->sync_price($parent);
        $synced++;
    }
    wc_delete_product_transients($pid);
}

if (function_exists('wc_update_product_lookup_tables')) {
    wc_update_product_lookup_tables();
}
wp_cache_flush();

// Trigger Page Cache refresh for Store C if available
if (function_exists('do_action')) {
    do_action('sitemap_control_settings_updated', get_current_blog_id());
}

// Verify zero invalid prices & zero non-.99 sale prices / non-.00 regular prices
$bad_sale = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM {$posts} p
      JOIN {$meta} s ON s.post_id = p.ID AND s.meta_key = '_sale_price'
     WHERE p.post_type = 'product_variation'
       AND p.post_status NOT IN ('trash', 'auto-draft')
       AND s.meta_value <> ''
       AND s.meta_value NOT REGEXP '^[0-9]+\\.99$'"
);
$bad_reg = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM {$posts} p
      JOIN {$meta} r ON r.post_id = p.ID AND r.meta_key = '_regular_price'
     WHERE p.post_type = 'product_variation'
       AND p.post_status NOT IN ('trash', 'auto-draft')
       AND r.meta_value NOT REGEXP '^[0-9]+\\.00$'"
);
$bad_order = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM {$posts} p
      JOIN {$meta} r ON r.post_id = p.ID AND r.meta_key = '_regular_price'
      JOIN {$meta} s ON s.post_id = p.ID AND s.meta_key = '_sale_price'
     WHERE p.post_type = 'product_variation'
       AND p.post_status NOT IN ('trash', 'auto-draft')
       AND s.meta_value <> ''
       AND CAST(s.meta_value AS DECIMAL(12,2)) >= CAST(r.meta_value AS DECIMAL(12,2))"
);

// Verify Store A & B untouched
foreach ($other_before as $sid => $before_sum) {
    switch_to_blog($sid);
    $after_sum = (string) $wpdb->get_var(
        "SELECT COALESCE(SUM(CAST(meta_value AS DECIMAL(12,2))), 0) FROM {$wpdb->postmeta} WHERE meta_key = '_price'"
    );
    restore_current_blog();
    if ($after_sum !== $before_sum) {
        WP_CLI::error("Store isolation violated on site {$sid}");
    }
}

if ($bad_sale > 0 || $bad_reg > 0 || $bad_order > 0) {
    WP_CLI::error("Price verification failed: bad_sale={$bad_sale}, bad_reg={$bad_reg}, bad_order={$bad_order}");
}

// Show 5 sample updated parent products
$sample_ids = array_slice(array_keys($parent_ids), 0, 5);
foreach ($sample_ids as $spid) {
    $sp = wc_get_product($spid);
    if ($sp) {
        WP_CLI::log(sprintf(
            'Sample #%d (%s): regular=$%s | sale=$%s',
            $spid,
            $sp->get_sku(),
            $sp->get_variation_regular_price('min', false),
            $sp->get_variation_sale_price('min', false)
        ));
    }
}

WP_CLI::success(sprintf(
    'Plan A price update verified on Store C: variations=%d, parents_synced=%d, bad_sale=0, bad_reg=0, bad_order=0. Store A/B unchanged.',
    count($work),
    $synced
));
