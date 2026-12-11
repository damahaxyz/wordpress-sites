<?php
/** Reversible two-phase migration for existing CourtVoro WooCommerce SKU data. */
declare(strict_types=1);

define('WP_DISABLE_FATAL_ERROR_HANDLER', true);
require_once __DIR__ . '/courtvoro-catalog-identity.php';

$mode = $argv[1] ?? '';
$target = $argv[2] ?? '';
if (PHP_SAPI !== 'cli' || !in_array($target, ['https://www.courtvoro.com', 'http://www.brandx.local'], true)) {
    throw new RuntimeException('Expected a CourtVoro production or local CLI target.');
}
$_SERVER['HTTP_HOST'] = $_SERVER['SERVER_NAME'] = parse_url($target, PHP_URL_HOST);
$_SERVER['REQUEST_URI'] = '/';
if (str_starts_with($target, 'https:')) {
    $_SERVER['HTTPS'] = 'on';
}
require '/var/www/html/wp-load.php';

function sku_guard(bool $condition, string $reason): void {
    if (!$condition) {
        throw new RuntimeException($reason);
    }
}

function sku_rows(array $ids = []): array {
    global $wpdb;
    $scope = $ids ? ' AND p.ID IN (' . implode(',', array_map('intval', $ids)) . ')' : '';
    $lookup = $wpdb->prefix . 'wc_product_meta_lookup';
    $rows = $wpdb->get_results(
        "SELECT p.ID AS id, p.post_parent AS parent, p.post_type AS type, p.post_status AS status,
            sku.meta_value AS sku, origin.meta_value AS origin, l.sku AS lookup_sku
          FROM $wpdb->posts p
          LEFT JOIN $wpdb->postmeta sku ON sku.post_id = p.ID AND sku.meta_key = '_sku'
          LEFT JOIN $wpdb->postmeta origin ON origin.post_id = p.ID AND BINARY origin.meta_key = 'originId'
          LEFT JOIN $lookup l ON l.product_id = p.ID
          WHERE p.post_type IN ('product','product_variation') AND p.post_status NOT IN ('trash','auto-draft')
          $scope ORDER BY p.ID",
        ARRAY_A
    );
    sku_guard(is_array($rows) && !$wpdb->last_error, 'Could not read WooCommerce identity data.');
    $result = [];
    foreach ($rows as $row) {
        $id = (int) $row['id'];
        sku_guard(!isset($result[$id]), "Multiple identity values on product $id.");
        $row['id'] = $id;
        $row['parent'] = (int) $row['parent'];
        $result[$id] = $row;
    }
    return $result;
}

function sku_collision_count(): int {
    global $wpdb;
    $lookup = $wpdb->prefix . 'wc_product_meta_lookup';
    $count = $wpdb->get_var(
        "SELECT COUNT(*) FROM $wpdb->posts p
          JOIN $lookup l ON l.product_id <> p.ID AND l.sku = CONCAT(
             'CV-', IF(p.post_type = 'product', 'P', 'V'),
             LPAD(CAST(p.ID AS CHAR), GREATEST(7, LENGTH(p.ID)), '0')
          )
          WHERE p.post_type IN ('product','product_variation') AND p.post_status NOT IN ('trash','auto-draft')"
    );
    sku_guard($count !== null && !$wpdb->last_error, 'Could not validate SKU collisions.');
    return (int) $count;
}

function sku_meta(int $id, string $key): ?string {
    $values = get_post_meta($id, $key, false);
    sku_guard(count($values) <= 1 && (!isset($values[0]) || is_string($values[0])), "Unexpected $key metadata on product $id.");
    return $values[0] ?? null;
}

function sku_expected_origin(array $row): ?string {
    return $row['sku'] === '' || $row['sku'] === null ? $row['origin'] : $row['sku'];
}

function sku_write_origin(int $id, ?string $current, ?string $expected): void {
    if ($current === $expected) {
        return;
    }
    if ($expected === null) {
        delete_post_meta($id, 'originId', $current);
    } elseif ($current === null) {
        add_post_meta($id, 'originId', wp_slash($expected), true);
    } else {
        update_post_meta($id, 'originId', wp_slash($expected), wp_slash($current));
    }
    sku_guard(sku_meta($id, 'originId') === $expected, "Could not verify originId on product $id.");
}

function sku_invariant(array $expected, array $actual): bool {
    return $actual['type'] === $expected['type'] && $actual['parent'] === $expected['parent']
        && $actual['status'] === $expected['status'];
}

sku_guard(home_url('/') === "$target/" && get_current_blog_id() === 1 && class_exists('WooCommerce'), 'Unexpected WordPress site or WooCommerce version.');
$local = wp_get_environment_type() === 'local';
sku_guard($local === ($target === 'http://www.brandx.local'), 'Environment does not match the target.');

if ($mode === 'plan') {
    $ids = $local && isset($argv[3]) ? array_map('intval', explode(',', $argv[3])) : [];
    sku_guard(!$local || ($ids && min($ids) > 0), 'Use explicit disposable IDs in the local environment.');
    $rows = sku_rows($ids);
    sku_guard($rows && (!$ids || count($ids) === count($rows)), 'Expected catalog records were not found.');
    sku_guard(sku_collision_count() === 0, 'A proposed SKU already belongs to a different product.');
    foreach ($rows as &$row) {
        $id = $row['id'];
        sku_guard($row['origin'] === null || $row['origin'] === '' || $row['origin'] === $row['sku'], "Existing originId conflicts on product $id.");
        sku_guard($row['sku'] === $row['lookup_sku'], "WooCommerce SKU index differs on product $id.");
        $row['new_sku'] = courtvoro_catalog_sku($id, $row['type'] === 'product_variation');
    }
    unset($row);
    echo wp_json_encode(['site' => "$target/", 'local' => $local, 'rows' => array_values($rows)], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), "\n";
    exit;
}

$plan = json_decode(file_get_contents($argv[3]), true, 512, JSON_THROW_ON_ERROR);
sku_guard($plan['site'] === "$target/" && $plan['local'] === $local && !empty($plan['rows']), 'Wrong or empty migration plan.');
$rows = $plan['rows'];

if (in_array($mode, ['verify-origins', 'verify', 'verify-rollback'], true)) {
    $actual = sku_rows($local ? array_column($rows, 'id') : []);
    sku_guard(count($actual) === count($rows), 'Catalog record count changed after the migration plan.');
    foreach ($rows as $row) {
        $id = $row['id'];
        sku_guard(isset($actual[$id]) && sku_invariant($row, $actual[$id]), "Product $id changed during the migration.");
        $expected_sku = $mode === 'verify' ? $row['new_sku'] : $row['sku'];
        $expected_origin = $mode === 'verify-rollback' ? $row['origin'] : sku_expected_origin($row);
        sku_guard($actual[$id]['sku'] === $expected_sku && $actual[$id]['lookup_sku'] === $expected_sku
            && $actual[$id]['origin'] === $expected_origin, "Identity verification failed on product $id.");
    }
    echo "$mode: verified " . count($rows) . " catalog records and the WooCommerce SKU index.\n";
    exit;
}

sku_guard(in_array($mode, ['origin', 'sku', 'rollback'], true), 'Unexpected mode.');
$offset = (int) ($argv[4] ?? 0);
$limit = (int) ($argv[5] ?? 250);
sku_guard($offset >= 0 && $offset < count($rows) && $limit > 0 && $limit <= 1000, 'Invalid batch range.');
$batch = array_slice($rows, $offset, $limit);
$current = sku_rows(array_column($batch, 'id'));

foreach ($batch as $row) {
    $id = $row['id'];
    $sku = $current[$id]['sku'] ?? null;
    $origin = $current[$id]['origin'] ?? null;
    $expected_origin = sku_expected_origin($row);
    sku_guard(isset($current[$id]) && sku_invariant($row, $current[$id]), "Product $id changed during the migration.");
    sku_guard($sku === $row['sku'] || $sku === $row['new_sku'], "Concurrent SKU change on product $id.");
    if ($mode === 'origin') {
        sku_guard($sku === $row['sku'] && ($origin === $row['origin'] || $origin === $expected_origin), "Unexpected identity on product $id.");
        sku_write_origin($id, $origin, $expected_origin);
        continue;
    }
    if ($mode === 'sku') {
        sku_guard($origin === $expected_origin, "originId is not preserved on product $id.");
    } else {
        sku_guard($origin === $expected_origin || $origin === $row['origin'], "Concurrent originId change on product $id.");
    }
    $desired_sku = $mode === 'sku' ? $row['new_sku'] : $row['sku'];
    if ($sku !== $desired_sku) {
        $product = wc_get_product($id);
        sku_guard($product && $product->get_sku('edit') === ($sku ?? ''), "WooCommerce read a different SKU on product $id.");
        $product->set_sku($desired_sku ?? '');
        $product->save();
        if ($desired_sku === null) {
            delete_post_meta($id, '_sku', '');
        }
        sku_guard(sku_meta($id, '_sku') === $desired_sku, "Could not verify saved SKU on product $id.");
    }
    if ($mode === 'rollback') {
        sku_write_origin($id, $origin, $row['origin']);
    }
}
printf("%s: %d–%d / %d\n", $mode, $offset + 1, $offset + count($batch), count($rows));
