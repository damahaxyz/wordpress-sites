<?php
/** One-off, fixed-plan FJV price update. Never recalculates from already updated prices. */
declare(strict_types=1);
require '/var/www/html/wp-load.php';
if (PHP_SAPI !== 'cli' || !defined('WC_VERSION')) { throw new RuntimeException('WooCommerce CLI only.'); }
add_filter('pre_wp_mail', '__return_false');
set_exception_handler(static function(Throwable $e){fwrite(STDERR,$e->getMessage()."\n");exit(1);});

function fjv_tail9(string $value, int $tenths): string {
    if (!preg_match('/\A([0-9]{1,8})(?:\.([0-9]{1,6}))?\z/D', $value, $m)) { throw new RuntimeException('Invalid decimal price.'); }
    $fraction = $m[2] ?? '';
    $units = (int)($m[1] . $fraction);
    return intdiv($units * $tenths, (10 ** strlen($fraction)) * 10) . '.90';
}
function fjv_equal($a, $b): bool {
    return ($a === '' || $b === '') ? $a === $b : wc_format_decimal($a, 2) === wc_format_decimal($b, 2);
}
function fjv_normalize($value) {
    if ($value instanceof WC_DateTime) { return $value->getTimestamp(); }
    if ($value instanceof WC_Product_Attribute || $value instanceof WC_Meta_Data) { return fjv_normalize($value->get_data()); }
    if (is_array($value)) { foreach ($value as &$item) { $item = fjv_normalize($item); } unset($item); }
    return $value;
}
function fjv_record(WC_Product $p): array {
    $data = $p->get_data();
    foreach (['regular_price', 'sale_price', 'price', 'date_modified', 'date_on_sale_from', 'date_on_sale_to'] as $key) { unset($data[$key]); }
    return ['id' => $p->get_id(), 'sku' => $p->get_sku('edit'), 'parent_id' => $p->get_parent_id('edit'), 'regular' => $p->get_regular_price('edit'), 'sale' => $p->get_sale_price('edit'), 'price' => $p->get_price('edit'), 'sale_from' => $p->get_date_on_sale_from('edit')?->getTimestamp(), 'sale_to' => $p->get_date_on_sale_to('edit')?->getTimestamp(), 'business_sha256' => hash('sha256', wp_json_encode(fjv_normalize($data), JSON_THROW_ON_ERROR))];
}
function fjv_sync_price(int $id): void {
    $p = wc_get_product($id);
    if (!$p || !$p->is_type('variable')) { throw new RuntimeException('Unexpected parent product.'); }
    wc_delete_product_transients($id);
    // Sync only prices, not stock or attributes.
    WC_Data_Store::load('product-variable')->sync_price($p);
    $p->set_date_modified(time()); $p->save(); wc_delete_product_transients($id);
}
function fjv_write(string $path, array $value): void {
    $tmp = $path . '.tmp';
    if (file_put_contents($tmp, wp_json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)) === false || !chmod($tmp, 0600) || !rename($tmp, $path)) { throw new RuntimeException('Cannot persist job checkpoint.'); }
}

$mode = $argv[1] ?? '';
if ($mode === 'self-test') {
    if (wp_get_environment_type() !== 'local' || home_url() !== 'http://www.brandx.local') { throw new RuntimeException('Local test only.'); }
    $ids = [];
    try {
        if (fjv_tail9('21.98', 22) !== '48.90' || fjv_tail9('21.98', 35) !== '76.90' || fjv_tail9('26.00', 35) !== '91.90') { throw new RuntimeException('Rounding mismatch.'); }
        $parent = new WC_Product_Variable(); $parent->set_name('FJV pricing QA temporary'); $parent->set_status('private'); $ids[] = $parent->save();
        $originals = [];
        foreach (['21.98', '39.89'] as $old) {
            $v = new WC_Product_Variation(); $v->set_parent_id($parent->get_id()); $v->set_status('publish'); $v->set_regular_price($old); $ids[] = $v->save();
            $originals[$v->get_id()] = $old;
        }
        WC_Product_Variable::sync($parent->get_id());
        $parent_business = fjv_record(wc_get_product($parent->get_id()))['business_sha256']; $parent_before_data = fjv_normalize(wc_get_product($parent->get_id())->get_data());
        foreach ($originals as $id => $old) {
            $v = wc_get_product($id);
            $business = fjv_record($v)['business_sha256']; $before_data = fjv_normalize($v->get_data());
            $v->set_regular_price(fjv_tail9($old, 35)); $v->set_sale_price(fjv_tail9($old, 22)); $v->save();
            if (fjv_record(wc_get_product($v->get_id()))['business_sha256'] !== $business || !fjv_equal(wc_get_product($v->get_id())->get_price('edit'), fjv_tail9($old, 22))) { $after_data=fjv_normalize(wc_get_product($v->get_id())->get_data());$diff=[];foreach($before_data as$k=>$val){if(wp_json_encode($val)!==wp_json_encode($after_data[$k]??null))$diff[$k]=['before'=>$val,'after'=>$after_data[$k]??null];}fwrite(STDERR,wp_json_encode($diff)."\n");throw new RuntimeException('Native active sale price or business mismatch.'); }
        }
        fjv_sync_price($parent->get_id()); $parent = wc_get_product($parent->get_id());
        if (!fjv_equal($parent->get_variation_price('min', false), '48.90') || !fjv_equal($parent->get_variation_price('max', false), '87.90') || !fjv_equal($parent->get_variation_regular_price('min', false), '76.90')) { throw new RuntimeException('Variable range mismatch.'); }
        if (fjv_record($parent)['business_sha256'] !== $parent_business) { $after_data=fjv_normalize($parent->get_data());$diff=[];foreach($parent_before_data as$k=>$val){if(wp_json_encode($val)!==wp_json_encode($after_data[$k]??null))$diff[$k]=['before'=>$val,'after'=>$after_data[$k]??null];}fwrite(STDERR,wp_json_encode($diff)."\n");throw new RuntimeException('Parent business fields changed.'); }
        foreach ($originals as $id => $old) {
            $v = wc_get_product($id); $v->set_regular_price($old); $v->set_sale_price(''); $v->save();
            if (!fjv_equal(wc_get_product($id)->get_price('edit'), $old)) { throw new RuntimeException('Rollback price mismatch.'); }
        }
        fjv_sync_price($parent->get_id()); $parent = wc_get_product($parent->get_id());
        if (!fjv_equal($parent->get_variation_price('min',false),'21.98') || !fjv_equal($parent->get_variation_price('max',false),'39.89')) { throw new RuntimeException('Rollback parent range mismatch.'); }
        echo "Exact rounding, native sale activation, business fields, variable price synchronization and rollback passed.\n";
    } finally { foreach (array_reverse($ids) as $id) { wp_delete_post($id, true); } }
    exit;
}
if (get_current_blog_id() !== 1 || home_url() !== 'https://www.courtvoro.com' || get_woocommerce_currency() !== 'USD') { throw new RuntimeException('Wrong production target.'); }
$dir = $argv[2] ?? '';
if ($dir !== '/tmp/fjv-price-update-20261124') { throw new RuntimeException('Unexpected job directory.'); }
$plan_file = $dir . '/plan.json';
if (hash_file('sha256', $plan_file) !== '6f551934bef9ce89444aba7ed64a4463378a18377113f8bd5d21d3e485aa889e') { throw new RuntimeException('Unreviewed plan.'); }
$plan = json_decode(file_get_contents($plan_file), true, 512, JSON_THROW_ON_ERROR);
if (count($plan['items']) !== 1595 || count($plan['parent_ids']) !== 319) { throw new RuntimeException('Unexpected scope.'); }
$by_id = []; $groups = [];
foreach ($plan['items'] as $item) {
    if (isset($by_id[$item['id']]) || fjv_tail9($item['old_regular'], 35) !== $item['new_regular'] || fjv_tail9($item['old_price'], 22) !== $item['new_sale'] || (float)$item['new_sale'] >= (float)$item['new_regular']) { throw new RuntimeException('Invalid planned price.'); }
    $by_id[$item['id']] = $item; $groups[$item['parent_id']][] = $item;
}
$all_ids = array_merge(array_keys($by_id), $plan['parent_ids']); sort($all_ids, SORT_NUMERIC);
function fjv_settings(): array {
    $rows = [];
    foreach (get_sites(['number' => 0]) as $site) {
        switch_to_blog($site->blog_id); $options = [];
        foreach (['active_plugins','stylesheet','template','blog_public','woocommerce_coming_soon','woocommerce_currency','woocommerce_price_num_decimals','woocommerce_shop_page_id','woocommerce_cart_page_id','woocommerce_checkout_page_id','woocommerce_myaccount_page_id','pcp_site_enabled','pcp_cookie_bypass_rules','sitemap_control_settings','sa_aacscwc_auto_apply_coupons'] as $key) { $options[$key] = get_option($key, null); }
        $rows[] = ['id' => (int)$site->blog_id, 'options' => $options]; restore_current_blog();
    }
    return ['network_plugins' => get_site_option('active_sitewide_plugins'), 'sites' => $rows];
}
function fjv_other_prices(array $excluded): array {
    global $wpdb; $result = [];
    foreach (get_sites(['number' => 0]) as $site) {
        switch_to_blog($site->blog_id);
        $exclude = (int)$site->blog_id === 1 ? ' AND p.ID NOT IN (' . implode(',', array_map('intval', $excluded)) . ')' : '';
        $rows = $wpdb->get_results("SELECT p.ID,p.post_type,p.post_status,m.meta_key,m.meta_value FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID WHERE p.post_type IN ('product','product_variation') AND m.meta_key IN ('_regular_price','_sale_price','_price','_sale_price_dates_from','_sale_price_dates_to') {$exclude} ORDER BY p.ID,m.meta_key,m.meta_value", ARRAY_A);
        $result[(int)$site->blog_id] = ['rows' => count($rows), 'sha256' => hash('sha256', wp_json_encode($rows, JSON_THROW_ON_ERROR))]; restore_current_blog();
    }
    return $result;
}
function fjv_assert_old(array $item): WC_Product {
    $p = wc_get_product($item['id']);
    if (!$p || !$p->is_type('variation') || $p->get_parent_id('edit') !== $item['parent_id'] || $p->get_sku('edit') !== $item['sku'] || $p->get_status('edit') !== 'publish' || !fjv_equal($p->get_regular_price('edit'), $item['old_regular']) || $p->get_sale_price('edit') !== '' || !fjv_equal($p->get_price('edit'), $item['old_price']) || $p->get_date_on_sale_from('edit') || $p->get_date_on_sale_to('edit')) { throw new RuntimeException('Price/source changed since audit: ' . $item['id']); }
    return $p;
}
if ($mode === 'prepare') {
    if (file_exists($dir . '/before.json')) { throw new RuntimeException('Job already prepared.'); }
    global $wpdb;
    $matched = $wpdb->get_col($wpdb->prepare("SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_sku' WHERE p.post_type IN ('product','product_variation') AND p.post_status NOT IN ('trash','auto-draft') AND m.meta_value LIKE %s ORDER BY p.ID", $wpdb->esc_like('FJV-') . '%'));
    $matched = array_map('intval', $matched); sort($matched, SORT_NUMERIC);
    if ($matched !== $all_ids) { throw new RuntimeException('FJV catalog scope changed.'); }
    $records = [];
    foreach ($plan['items'] as $item) { $p = fjv_assert_old($item); $records[$item['id']] = fjv_record($p); }
    $parents = [];
    foreach ($plan['parent_ids'] as $id) {
        $p = wc_get_product($id);
        if (!$p || !$p->is_type('variable') || !str_starts_with($p->get_sku('edit'), 'FJV-')) { throw new RuntimeException('Unexpected parent.'); }
        $records[$id] = fjv_record($p); $parents[$id] = ['sku' => $p->get_sku('edit'), 'name' => $p->get_name('edit'), 'url' => get_permalink($id)];
    }
    fjv_write($dir . '/before.json', ['time' => gmdate('c'), 'plan_sha256' => hash_file('sha256',$plan_file), 'records' => $records, 'parents' => $parents, 'settings' => fjv_settings(), 'non_target_prices' => fjv_other_prices($all_ids), 'cache_option' => get_option('pcp_site_enabled', null)]);
    echo "Prepared and validated 319 parents / 1595 variations; no prices changed.\n"; exit;
}
$before = json_decode(file_get_contents($dir . '/before.json'), true, 512, JSON_THROW_ON_ERROR);
if ($mode === 'apply') {
    if (file_exists($dir . '/progress.json')) { throw new RuntimeException('Job already started; use fixed snapshot recovery, never multiply again.'); }
    foreach ($plan['items'] as $item) { fjv_assert_old($item); }
    fjv_write($dir . '/progress.json', ['phase' => 'started', 'parents_done' => [], 'updated' => 0]);
    $result = \MutisiteShop\PageCache\Page_Cache::instance()->set_enabled(false);
    if (is_wp_error($result)) { throw new RuntimeException($result->get_error_message()); }
    $done = []; $updated = 0;
    foreach ($groups as $parent_id => $items) {
        foreach ($items as $item) {
            $p = fjv_assert_old($item); $business = fjv_record($p)['business_sha256'];
            $p->set_regular_price($item['new_regular']); $p->set_sale_price($item['new_sale']); $p->save();
            $fresh = wc_get_product($item['id']);
            if (!fjv_equal($fresh->get_regular_price('edit'),$item['new_regular']) || !fjv_equal($fresh->get_sale_price('edit'),$item['new_sale']) || !fjv_equal($fresh->get_price('edit'),$item['new_sale']) || fjv_record($fresh)['business_sha256'] !== $business) { throw new RuntimeException('Saved product validation failed: ' . $item['id']); }
            $updated++; unset($p,$fresh);
        }
        fjv_sync_price((int)$parent_id); $done[] = (int)$parent_id;
        fjv_write($dir . '/progress.json', ['phase' => 'applying', 'parents_done' => $done, 'updated' => $updated]);
        if (count($done) % 20 === 0) { echo "Updated {$updated}/1595 variations, " . count($done) . "/319 parents\n"; if (function_exists('wp_cache_flush_runtime')) { wp_cache_flush_runtime(); } }
    }
    fjv_write($dir . '/progress.json', ['phase' => 'applied', 'parents_done' => $done, 'updated' => $updated]);
    echo "All planned prices saved; cache remains bypassed until verification.\n"; exit;
}
if ($mode === 'rollback') {
    foreach ($groups as $parent_id => $items) {
        foreach ($items as $item) {
            $p = wc_get_product($item['id']);
            if (!$p || $p->get_sku('edit') !== $item['sku']) { throw new RuntimeException('Rollback identity mismatch.'); }
            $old = $before['records'][$item['id']];
            $already_old = fjv_equal($p->get_regular_price('edit'),$old['regular']) && fjv_equal($p->get_sale_price('edit'),$old['sale']) && fjv_equal($p->get_price('edit'),$old['price']);
            if ($already_old) { continue; }
            if ((!fjv_equal($p->get_regular_price('edit'),$item['new_regular']) && !fjv_equal($p->get_regular_price('edit'),$old['regular'])) || (!fjv_equal($p->get_sale_price('edit'),$item['new_sale']) && !fjv_equal($p->get_sale_price('edit'),$old['sale']))) { throw new RuntimeException('Concurrent price edit: rollback stopped at ' . $item['id']); }
            $p->set_regular_price($old['regular']); $p->set_sale_price($old['sale']); $p->set_date_on_sale_from($old['sale_from']); $p->set_date_on_sale_to($old['sale_to']); $p->save();
        }
        fjv_sync_price((int)$parent_id);
    }
    fjv_write($dir . '/rollback.json', ['time' => gmdate('c'), 'restored' => count($by_id)]);
    echo "Original fixed-snapshot prices restored.\n"; exit;
}
if ($mode === 'verify') {
    $checked = 0;
    foreach ($plan['items'] as $item) {
        $p = wc_get_product($item['id']); $record = fjv_record($p); $old = $before['records'][$item['id']];
        if (!fjv_equal($record['regular'],$item['new_regular']) || !fjv_equal($record['sale'],$item['new_sale']) || !fjv_equal($record['price'],$item['new_sale']) || $record['sale_from'] !== $old['sale_from'] || $record['sale_to'] !== $old['sale_to'] || $record['business_sha256'] !== $old['business_sha256']) { throw new RuntimeException('Final product validation failed: ' . $item['id']); }
        $checked++;
    }
    foreach ($groups as $id => $items) {
        $p = wc_get_product((int)$id); $regular = $items[0]['new_regular']; $sale = $items[0]['new_sale'];
        foreach (['min','max'] as $which) { if (!fjv_equal($p->get_variation_regular_price($which,false),$regular) || !fjv_equal($p->get_variation_sale_price($which,false),$sale) || !fjv_equal($p->get_variation_price($which,false),$sale)) { throw new RuntimeException('Parent price range mismatch: ' . $id); } }
        if (fjv_record($p)['business_sha256'] !== $before['records'][$id]['business_sha256']) { throw new RuntimeException('Parent non-price fields changed: ' . $id); }
    }
    $others = fjv_other_prices($all_ids);
    if ($others !== $before['non_target_prices']) { throw new RuntimeException('Non-target product prices changed.'); }
    fjv_write($dir . '/verification.json', ['time' => gmdate('c'), 'passed' => true, 'variations' => $checked, 'parents' => count($groups), 'non_price_fields_unchanged' => true, 'non_target_prices_unchanged' => true, 'non_target_prices' => $others]);
    echo "Verified all 1595 variations, 319 parent ranges, non-price fields and other-store/non-target prices.\n"; exit;
}
if ($mode === 'finish') {
    $old = $before['cache_option']; $old === null ? delete_option('pcp_site_enabled') : update_option('pcp_site_enabled',$old,false);
    $r = \MutisiteShop\PageCache\Page_Cache::instance()->purge(false,'FJV fixed-plan price job completed / recovered');
    if (is_wp_error($r)) { throw new RuntimeException($r->get_error_message()); }
    $settings = fjv_settings(); if ($settings !== $before['settings']) { throw new RuntimeException('Business settings changed.'); }
    fjv_write($dir . '/after-settings.json', $settings);
    echo "Original cache setting restored; only A cache version refreshed; all business settings preserved.\n"; exit;
}
throw new RuntimeException('Unknown mode.');
