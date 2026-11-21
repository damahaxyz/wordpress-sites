<?php
/**
 * Plugin Name: Network Order Hub
 * Description: Lists WooCommerce orders across a Multisite network and opens each order in its own store.
 * Version: 1.0.0
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * Network: true
 */

declare(strict_types=1);

namespace MutisiteShop\NetworkOrderHub;

use Automattic\WooCommerce\Utilities\FeaturesUtil;

if (!defined('ABSPATH') || !is_multisite()) {
    return;
}

const PAGE = 'network-order-hub';
const PAGE_SIZE = 25;

add_action('before_woocommerce_init', static function (): void {
    FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
});

add_action('network_admin_menu', static function (): void {
    add_menu_page('订单中心', '订单中心', 'manage_network', PAGE, __NAMESPACE__ . '\\render', 'dashicons-list-view');
});

function input(string $key): string
{
    $value = $_GET[$key] ?? '';
    return is_string($value) ? trim(wp_unslash($value)) : '';
}

function page_url(array $args = []): string
{
    return add_query_arg(['page' => PAGE] + $args, network_admin_url('admin.php'));
}

function stores(): array
{
    $stores = [];
    $sites = get_sites([
        'network_id' => get_current_network_id(),
        'archived' => 0,
        'spam' => 0,
        'deleted' => 0,
        'number' => 0,
    ]);

    foreach ($sites as $site) {
        $siteId = (int) $site->blog_id;
        if (get_blog_option($siteId, 'woocommerce_db_version')) {
            $stores[$siteId] = (string) (get_blog_option($siteId, 'blogname') ?: $site->domain . $site->path);
        }
    }

    return $stores;
}

function filter_date(string $date): ?\DateTimeImmutable
{
    if ($date === '') {
        return null;
    }
    $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date, wp_timezone());
    if (!$parsed || $parsed->format('Y-m-d') !== $date || $parsed->getTimestamp() < 0) {
        throw new \InvalidArgumentException('请输入有效的日期。');
    }
    return $parsed;
}

/** Read and serialize orders before leaving the store's database and cache context. */
function read_store(int $siteId, array $filters, int $offset, int $limit): array
{
    global $wpdb;

    switch_to_blog($siteId);
    try {
        $statuses = $filters['status'] === 'all' ? array_keys(wc_get_order_statuses()) : [$filters['status']];
        if ($filters['id'] !== null) {
            $order = $offset === 0 ? wc_get_order($filters['id']) : false;
            $created = $order instanceof \WC_Order ? $order->get_date_created()?->getTimestamp() : null;
            $orders = $order instanceof \WC_Order && $order->get_type() === 'shop_order'
                && in_array('wc-' . $order->get_status(), $statuses, true)
                && $created !== null && $created >= ($filters['since'] ?? 0) && $created <= $filters['until']
                ? [$order]
                : [];
        } else {
            $orders = wc_get_orders([
                'type' => 'shop_order',
                'status' => $statuses,
                'date_created' => $filters['since'] === null
                    ? '<=' . $filters['until']
                    : $filters['since'] . '...' . $filters['until'],
                'orderby' => ['date' => 'DESC', 'ID' => 'DESC'],
                'limit' => $limit,
                'offset' => $offset,
            ]);
        }
        if (!is_array($orders) || $wpdb->last_error !== '') {
            throw new \RuntimeException('Order query failed.');
        }

        $rows = [];
        foreach ($orders as $order) {
            $rows[] = [
                'site' => $siteId,
                'id' => $order->get_id(),
                'number' => (string) $order->get_order_number(),
                'created' => $order->get_date_created()?->getTimestamp() ?? 0,
                'status' => wc_get_order_status_name($order->get_status()),
                'total' => wc_price($order->get_total(), ['currency' => $order->get_currency()]),
                'currency' => $order->get_currency(),
                'url' => $order->get_edit_order_url(),
            ];
        }

        return $rows;
    } finally {
        restore_current_blog();
    }
}

/** The cursor records how many rows from each store precede the requested page. */
function order_page(array $stores, array $filters, array $offsets, bool $previous): array
{
    $rows = [];
    $errors = [];
    foreach ($stores as $siteId => $name) {
        $offset = $offsets[$siteId];
        $limit = $previous ? min($offset, PAGE_SIZE) : PAGE_SIZE + 1;
        if ($limit === 0) {
            continue;
        }
        try {
            $rows = array_merge($rows, read_store($siteId, $filters, $previous ? $offset - $limit : $offset, $limit));
        } catch (\Throwable) {
            $errors[] = $name;
        }
    }

    usort($rows, static fn(array $a, array $b): int =>
        [$b['created'], $b['site'], $b['id']] <=> [$a['created'], $a['site'], $a['id']]);

    $hasNext = $previous || count($rows) > PAGE_SIZE;
    $rows = $previous ? array_slice($rows, -PAGE_SIZE) : array_slice($rows, 0, PAGE_SIZE);
    $start = $next = $offsets;
    foreach ($rows as $row) {
        if ($previous) {
            --$start[$row['site']];
        } else {
            ++$next[$row['site']];
        }
    }

    return [$rows, $start, $hasNext ? $next : null, $errors];
}

function render(): void
{
    if (!is_network_admin() || !is_super_admin() || !current_user_can('manage_network')) {
        wp_die('需要网络管理员权限。', '', ['response' => 403]);
    }

    echo '<div class="wrap"><h1>订单中心</h1>';
    if (!function_exists('wc_get_orders')) {
        echo '<div class="notice notice-warning inline"><p>请先在网络启用 WooCommerce。</p></div></div>';
        return;
    }

    $stores = stores();
    $statuses = ['all' => '全部状态'] + wc_get_order_statuses();
    $site = input('store');
    $status = input('status') ?: 'wc-processing';
    $from = input('from');
    $to = input('to');
    $number = ltrim(input('order_id'), '#');
    ?>
    <form action="<?php echo esc_url(network_admin_url('admin.php')); ?>" method="get">
        <input type="hidden" name="page" value="<?php echo esc_attr(PAGE); ?>">
        <label>店铺
            <select name="store">
                <option value="">全部店铺</option>
                <?php foreach ($stores as $id => $name) : ?>
                    <option value="<?php echo esc_attr((string) $id); ?>" <?php selected($site, (string) $id); ?>><?php echo esc_html($name); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>状态
            <select name="status">
                <?php foreach ($statuses as $value => $label) : ?>
                    <option value="<?php echo esc_attr($value); ?>" <?php selected($status, $value); ?>><?php echo esc_html($label); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>开始日期 <input type="date" name="from" value="<?php echo esc_attr($from); ?>"></label>
        <label>结束日期 <input type="date" name="to" value="<?php echo esc_attr($to); ?>"></label>
        <label>订单 ID <input type="search" name="order_id" value="<?php echo esc_attr($number); ?>" inputmode="numeric" size="10"></label>
        <button class="button button-primary">筛选</button>
    </form>
    <?php
    try {
        if ($site !== '' && (!ctype_digit($site) || !isset($stores[(int) $site]))) {
            throw new \InvalidArgumentException('请选择有效的店铺。');
        }
        if (!isset($statuses[$status])) {
            throw new \InvalidArgumentException('请选择有效的订单状态。');
        }
        $orderId = $number === '' ? null : filter_var($number, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($orderId === false) {
            throw new \InvalidArgumentException('请输入有效的数字订单 ID。');
        }
        $startDate = filter_date($from);
        $endDate = filter_date($to);
        if ($startDate && $endDate && $startDate > $endDate) {
            throw new \InvalidArgumentException('结束日期应晚于或等于开始日期。');
        }
    } catch (\InvalidArgumentException $error) {
        echo '<div class="notice notice-error inline"><p>' . esc_html($error->getMessage()) . '</p></div></div>';
        return;
    }

    $selectedStores = $site === '' ? $stores : [(int) $site => $stores[(int) $site]];
    $now = time();
    $snapshot = filter_var(input('before'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $now]]) ?: $now;
    $until = $endDate ? min($endDate->modify('+1 day')->getTimestamp() - 1, $snapshot) : $snapshot;
    $filters = ['id' => $orderId, 'status' => $status, 'since' => $startDate?->getTimestamp(), 'until' => $until];
    $offsets = [];
    $requested = is_array($_GET['offset'] ?? null) ? $_GET['offset'] : [];
    foreach ($selectedStores as $id => $name) {
        $offsets[$id] = filter_var($requested[$id] ?? '', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0, 'max_range' => PHP_INT_MAX - PAGE_SIZE],
        ]) ?: 0;
    }

    [$rows, $start, $next, $errors] = $startDate && $startDate->getTimestamp() > $until
        ? [[], $offsets, null, []]
        : order_page($selectedStores, $filters, $offsets, input('direction') === 'previous' && array_sum($offsets) > 0);

    if ($errors) {
        echo '<div class="notice notice-warning inline"><p>部分店铺查询失败，请刷新重试。' . esc_html(implode('、', $errors)) . '</p></div>';
    }

    $query = ['store' => $site, 'status' => $status, 'from' => $from, 'to' => $to, 'order_id' => $number];
    ?>
    <table class="widefat fixed striped" style="margin-top:1em">
        <thead><tr>
            <th scope="col">店铺</th>
            <th scope="col">订单号</th>
            <th scope="col">下单时间（<?php echo esc_html(wp_timezone_string()); ?>）</th>
            <th scope="col">状态</th>
            <th scope="col">金额</th>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $row) : ?>
            <tr>
                <td><?php echo esc_html($stores[$row['site']]); ?></td>
                <td><a href="<?php echo esc_url($row['url']); ?>" target="_blank" rel="noopener noreferrer"
                    aria-label="<?php echo esc_attr($stores[$row['site']] . ' #' . $row['number'] . '（在新标签页打开）'); ?>">#<?php echo esc_html($row['number']); ?></a></td>
                <td><?php echo esc_html(wp_date('Y-m-d H:i', $row['created'])); ?></td>
                <td><?php echo esc_html($row['status']); ?></td>
                <td><?php echo wp_kses_post($row['total']); ?> <?php echo esc_html($row['currency']); ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows) : ?>
            <tr><td colspan="5"><?php echo esc_html($errors ? '当前没有可显示的查询结果。' : '没有符合筛选条件的订单。'); ?></td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    <div class="tablenav"><nav class="tablenav-pages" aria-label="订单分页">
        <?php if (array_sum($start) > 0 || $errors) : ?>
            <a class="button" href="<?php echo esc_url(page_url($query)); ?>">第一页</a>
        <?php endif; ?>
        <?php if (!$errors && array_sum($start) > 0) : ?>
            <a class="button" href="<?php echo esc_url(page_url($query + ['before' => $snapshot, 'offset' => $start, 'direction' => 'previous'])); ?>">上一页</a>
        <?php endif; ?>
        <?php if (!$errors && $next !== null) : ?>
            <a class="button" href="<?php echo esc_url(page_url($query + ['before' => $snapshot, 'offset' => $next])); ?>">下一页</a>
        <?php endif; ?>
    </nav></div></div>
    <?php
}
