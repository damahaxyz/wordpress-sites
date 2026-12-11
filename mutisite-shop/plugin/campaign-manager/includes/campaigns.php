<?php
declare(strict_types=1);

namespace MutisiteShop\Campaigns;

defined('ABSPATH') || exit;

const POST_TYPE = 'mshop_campaign';
const META = '_mshop_campaign';
const TIMEZONE_OPTION = 'mshop_campaign_timezone';
const REWRITE_VERSION_OPTION = 'mshop_campaign_rewrite_version';
const REWRITE_VERSION = '2.0.0';
const NETWORK_TEMPLATES_OPTION = 'mshop_campaign_network_templates';
const NETWORK_REF_TZ_OPTION = 'mshop_campaign_network_ref_timezone';
const PLACEMENTS = ['hero', 'module', 'notice'];
const PREVIEW = 'mshop_campaign_preview';
const PAGE_BEHAVIORS = ['redirect_shop', 'notice', 'evergreen'];

function register_campaigns(): void {
    $slug = sanitize_title((string) apply_filters('mshop_campaign_rewrite_slug', 'campaign'));
    if ($slug === '') {
        $slug = 'campaign';
    }
    register_post_type(POST_TYPE, [
        'labels' => [
            'name' => __('Campaigns', 'campaign-manager'),
            'singular_name' => __('Campaign', 'campaign-manager'),
            'add_new_item' => __('Add campaign', 'campaign-manager'),
            'edit_item' => __('Edit campaign', 'campaign-manager'),
            'all_items' => __('All campaigns', 'campaign-manager'),
            'view_item' => __('View campaign page', 'campaign-manager'),
        ],
        'public' => false,
        'publicly_queryable' => true,
        'exclude_from_search' => true,
        'show_ui' => true,
        'show_in_rest' => false,
        'has_archive' => false,
        'rewrite' => [
            'slug' => $slug,
            'with_front' => false,
            'pages' => false,
            'feeds' => false,
        ],
        'query_var' => POST_TYPE,
        'capability_type' => 'page',
        'map_meta_cap' => true,
        'supports' => ['title', 'revisions'],
        'menu_icon' => 'dashicons-calendar-alt',
    ]);

    add_rewrite_tag('%mshop_campaign_hub%', '1');
    add_rewrite_rule('^' . preg_quote($slug, '/') . '/?$', 'index.php?mshop_campaign_hub=1', 'top');
}
add_action('init', __NAMESPACE__ . '\\register_campaigns', 5);

add_filter('query_vars', static function (array $vars): array {
    $vars[] = 'mshop_campaign_hub';
    return $vars;
});

/** Flush per-site rewrite rules once when a site first loads the v2 campaign route. */
function maybe_flush_rewrites(): void {
    if (get_option(REWRITE_VERSION_OPTION, '') === REWRITE_VERSION) {
        return;
    }
    flush_rewrite_rules(false);
    update_option(REWRITE_VERSION_OPTION, REWRITE_VERSION, true);
}
add_action('init', __NAMESPACE__ . '\\maybe_flush_rewrites', 20);

function timezone(): \DateTimeZone {
    $name = get_option(TIMEZONE_OPTION);
    return is_string($name) && in_array($name, timezone_identifiers_list(), true)
        ? new \DateTimeZone($name) : wp_timezone();
}

function network_reference_timezone(): ?\DateTimeZone {
    $name = is_multisite() ? get_site_option(NETWORK_REF_TZ_OPTION, '') : '';
    return is_string($name) && $name !== '' && in_array($name, timezone_identifiers_list(), true)
        ? new \DateTimeZone($name) : null;
}

function theme_support_config(): array {
    $support = get_theme_support('mutisite-campaign');
    $config = is_array($support) && isset($support[0]) && is_array($support[0]) ? $support[0] : [];
    $scope = ($config['scope'] ?? 'home') === 'sitewide' ? 'sitewide' : 'home';
    $scope = (string) apply_filters('mshop_campaign_cache_scope', $scope);
    return [
        'declared' => (bool) $support,
        'scope' => $scope === 'sitewide' ? 'sitewide' : 'home',
        'slots' => is_array($config['slots'] ?? null) ? array_values(array_filter($config['slots'], 'is_string')) : [],
    ];
}

function data(\WP_Post $post): array {
    $stored = get_post_meta($post->ID, META, true);
    $stored = is_array($stored) ? $stored : [];

    // Migrate legacy v1.0 keys transparently.
    if (!array_key_exists('title', $stored)) {
        $title = $stored['hero_title'] ?? '';
        $section = $stored['section_title'] ?? '';
        $stored = array_replace($stored, [
            'title' => $title !== '' ? $title : $section,
            'summary' => $stored['hero_copy'] ?? '',
            'content' => $stored['section_copy'] ?? '',
            'image_id' => $stored['desktop_id'] ?? 0,
            'module_title_override' => $section === $title ? '' : $section,
        ]);
    }

    // Map v1 button_* keys to v2 cta_* keys when v2 keys are not yet saved.
    if (!array_key_exists('cta_label', $stored) && isset($stored['button_label'])) {
        $stored['cta_label'] = $stored['button_label'];
    }
    if (!array_key_exists('cta_url', $stored) && isset($stored['button_url'])) {
        $stored['cta_url'] = $stored['button_url'];
    }

    $is_annual = !empty($stored['annual']) || ($stored['schedule_mode'] ?? '') === 'annual';
    $defaults = [
        'id' => $post->ID,
        'slug' => $post->post_name,
        'start' => 0,
        'end' => 0,
        'start_rule' => '',
        'end_rule' => '',
        'committed' => ($stored['start'] ?? 0) > 0 && ($stored['end'] ?? 0) > ($stored['start'] ?? 0),
        'schedule_zone' => $stored['annual_zone'] ?? '',
        'schedule_mode' => $is_annual ? 'annual' : 'fixed',
        'annual' => $is_annual,
        'priority' => 0,
        'status' => !empty($stored['paused']) ? 'paused' : 'enabled',
        'badge' => '',
        'title' => '',
        'summary' => '',
        'offer_note' => '',
        'content' => '',
        'page_css' => '',
        'page_behavior' => 'redirect_shop',
        'indexable' => false,
        'image_id' => 0,
        'mobile_id' => 0,
        'cta_label' => '',
        'cta_url' => '',
        'button_label' => '',
        'button_url' => '',
        'hero_title_override' => '',
        'hero_summary_override' => '',
        'hero_image_override' => 0,
        'hero_mobile_override' => 0,
        'module_title_override' => '',
        'module_content_override' => '',
        'product_ids' => [],
        'category_id' => 0,
    ];
    $record = array_replace($defaults, array_intersect_key($stored, $defaults), [
        'id' => $post->ID,
        'slug' => $post->post_name,
    ]);
    $record['annual'] = $record['schedule_mode'] === 'annual';
    if (!in_array($record['page_behavior'], PAGE_BEHAVIORS, true)) {
        $record['page_behavior'] = 'redirect_shop';
    }
    $record['indexable'] = (bool) $record['indexable'];
    // v1 stored the homepage module copy in metadata, separate from the landing page body.
    $record['html_raw'] = $post->post_content;
    if ($record['start'] > 0 && $record['end'] > $record['start'] && $record['start_rule'] === '') {
        $zone = campaign_timezone($record);
        $record['start_rule'] = date_at($record['start'], $zone)->format('m-d H:i:s');
        $record['end_rule'] = date_at($record['end'], $zone)->format('m-d H:i:s');
    }
    return $record;
}

function campaign_timezone(array $campaign): \DateTimeZone {
    $zone = (string) ($campaign['schedule_zone'] ?? '');
    return $zone !== '' && (in_array($zone, timezone_identifiers_list(), true)
        || preg_match('/\A[+-](?:0\d|1[0-4]):[0-5]\d\z/', $zone))
        ? new \DateTimeZone($zone) : timezone();
}

function date_at(int $time, \DateTimeZone $zone): \DateTimeImmutable {
    return (new \DateTimeImmutable('@' . $time))->setTimezone($zone);
}

function valid_annual_window(array $campaign): bool {
    $zone = campaign_timezone($campaign);
    $start = date_at($campaign['start'], $zone);
    $end = date_at($campaign['end'], $zone);
    $year_gap = (int) $end->format('Y') - (int) $start->format('Y');
    return $year_gap === 0 || ($year_gap === 1 && $end->format('m-d H:i:s') <= $start->format('m-d H:i:s'));
}

function ready(array $campaign): bool {
    return $campaign['start'] > 0 && $campaign['end'] > $campaign['start']
        && $campaign['title'] !== ''
        && (!$campaign['annual'] || valid_annual_window($campaign));
}

function window_for_year(string $start_rule, string $end_rule, int $year, int $year_gap, \DateTimeZone $zone): ?array {
    $end_year = $year + $year_gap;
    if ($end_year > 9999
        || !checkdate((int) substr($start_rule, 0, 2), (int) substr($start_rule, 3, 2), $year)
        || !checkdate((int) substr($end_rule, 0, 2), (int) substr($end_rule, 3, 2), $end_year)) {
        return null;
    }
    $start = (new \DateTimeImmutable($year . '-' . $start_rule, $zone))->getTimestamp();
    $end = (new \DateTimeImmutable($end_year . '-' . $end_rule, $zone))->getTimestamp();
    return $end > $start ? ['start' => $start, 'end' => $end] : null;
}

/** First scheduled start at or after reference time (for annual schedules). */
function next_start(string $start_rule, string $end_rule, \DateTimeZone $zone, int $time): ?array {
    if ($start_rule === '' || $end_rule === '' || (
        substr($start_rule, 0, 5) === substr($end_rule, 0, 5) && $end_rule <= $start_rule
    )) {
        return null;
    }
    $year_gap = $end_rule < $start_rule ? 1 : 0;
    $year = (int) date_at($time, $zone)->format('Y');
    for ($limit = min($year + 10, 10000); $year < $limit; $year++) {
        $window = window_for_year($start_rule, $end_rule, $year, $year_gap, $zone);
        if ($window && $window['end'] > $time) {
            return $window;
        }
    }
    return null;
}

/** Returns the active window or the next upcoming one. */
function window_after(array $campaign, int $time): ?array {
    if ($campaign['start'] <= 0 || $campaign['end'] <= $campaign['start']) {
        return null;
    }
    if (!$campaign['annual']) {
        return $campaign['end'] > $time ? ['start' => $campaign['start'], 'end' => $campaign['end']] : null;
    }
    if (!valid_annual_window($campaign)) {
        return null;
    }
    $zone = campaign_timezone($campaign);
    $first_start = date_at($campaign['start'], $zone);
    $first_end = date_at($campaign['end'], $zone);
    $start_year = (int) $first_start->format('Y');
    $year_gap = (int) $first_end->format('Y') - $start_year;
    $year = max($start_year, (int) date_at($time, $zone)->format('Y') - $year_gap);

    for ($limit = min($year + 10, 10000); $year < $limit; $year++) {
        $window = $year === $start_year ? ['start' => $campaign['start'], 'end' => $campaign['end']]
            : window_for_year($campaign['start_rule'], $campaign['end_rule'], $year, $year_gap, $zone);
        if ($window && $window['end'] > $time) {
            return $window;
        }
    }
    return null;
}

function campaigns(array $statuses = ['publish']): array {
    return get_posts([
        'post_type' => POST_TYPE,
        'post_status' => $statuses,
        'numberposts' => -1,
        'orderby' => 'ID',
        'order' => 'ASC',
        'suppress_filters' => true,
        'update_post_term_cache' => false,
    ]);
}

function compare_priority(array $a, array $b): int {
    return [$b['priority'], $b['start'], $b['id']] <=> [$a['priority'], $a['start'], $a['id']];
}

/** One schedule snapshot per site and request: all active, winner, upcoming, and next cache boundary. */
function schedule(?int $now = null): array {
    $active = [];
    $upcoming = null;
    $next = 0;
    $now ??= time();
    foreach (campaigns() as $post) {
        $campaign = data($post);
        if (!$campaign['committed'] || $campaign['status'] !== 'enabled' || !ready($campaign)) {
            continue;
        }
        $window = window_after($campaign, $now);
        if (!$window) {
            continue;
        }
        $following = $campaign['annual'] && $window['start'] <= $now ? window_after($campaign, $window['end']) : null;
        $campaign = array_replace($campaign, $window);
        $boundary = $campaign['start'] > $now ? $campaign['start'] : $campaign['end'];
        if ($next === 0 || $boundary < $next) {
            $next = $boundary;
        }
        if ($campaign['start'] > $now) {
            if ($upcoming === null || $campaign['start'] < $upcoming['start']) {
                $upcoming = $campaign;
            }
            continue;
        }
        if ($following && ($upcoming === null || $following['start'] < $upcoming['start'])) {
            $upcoming = array_replace($campaign, $following);
        }
        $active[] = $campaign;
    }
    usort($active, __NAMESPACE__ . '\\compare_priority');
    return [
        'campaign' => $active[0] ?? null,
        'active' => $active,
        'upcoming' => $upcoming,
        'next' => $next,
    ];
}

function snapshot(): array {
    static $sites = [];
    return $sites[get_current_blog_id()] ??= schedule();
}

function image_payload(int $id): ?array {
    if ($id <= 0) {
        return null;
    }
    $src = wp_get_attachment_image_src($id, 'full');
    if (!$src) {
        return null;
    }
    return [
        'id' => $id,
        'url' => (string) $src[0],
        'width' => (int) $src[1],
        'height' => (int) $src[2],
        'alt' => sanitize_text_field((string) get_post_meta($id, '_wp_attachment_image_alt', true)),
    ];
}

/** Hydrates raw campaign record into the clean theme-ready payload (+ v1 compat keys). */
function hydrate(array $campaign, ?int $now = null): array {
    $now ??= time();
    $zone = campaign_timezone($campaign);
    $permalink = $campaign['id'] > 0 ? (string) get_permalink((int) $campaign['id']) : '';
    $html_raw = (string) ($campaign['html_raw'] ?? $campaign['content'] ?? '');
    $has_landing = trim($html_raw) !== '';
    $category_url = '';
    if (!empty($campaign['category_id']) && taxonomy_exists('product_cat')) {
        $link = get_term_link((int) $campaign['category_id'], 'product_cat');
        if (is_string($link)) {
            $category_url = $link;
        }
    }

    $explicit_url = (string) ($campaign['cta_url'] ?: $campaign['button_url']);
    if ($explicit_url !== '') {
        $resolved_url = $explicit_url;
        $cta_source = 'custom';
    } elseif ($has_landing && $permalink !== '') {
        $resolved_url = $permalink;
        $cta_source = 'landing';
    } elseif ($category_url !== '') {
        $resolved_url = $category_url;
        $cta_source = 'category';
    } else {
        $resolved_url = '';
        $cta_source = 'none';
    }

    $cta_label = (string) ($campaign['cta_label'] ?: $campaign['button_label']);
    if ($cta_label === '' && $resolved_url !== '') {
        $cta_label = __('Explore the campaign', 'campaign-manager');
    }

    $desktop_id = (int) ($campaign['hero_image_override'] ?: $campaign['image_id']);
    $mobile_id = (int) ($campaign['hero_mobile_override'] ?: $campaign['mobile_id']);
    $has_module_content = !empty($campaign['product_ids'])
        || !empty($campaign['category_id'])
        || trim((string) ($campaign['offer_note'] ?? '')) !== ''
        || trim((string) ($campaign['module_content_override'] ?? '')) !== ''
        || (trim((string) ($campaign['content'] ?? '')) !== '' && trim((string) ($campaign['module_title_override'] ?? '')) !== '');

    $section_copy = (string) ($campaign['module_content_override'] ?: ($has_landing ? '' : $campaign['content']));
    if ($section_copy === '' && !empty($campaign['offer_note'])) {
        $section_copy = (string) $campaign['offer_note'];
    }
    $section_title = (string) ($campaign['module_title_override'] ?: ($has_module_content ? $campaign['title'] : ''));

    $starts_at = (int) ($campaign['start'] ?? 0);
    $ends_at = (int) ($campaign['end'] ?? 0);
    $is_active_now = $starts_at > 0 && $ends_at > $starts_at && $starts_at <= $now && $ends_at > $now;

    $hydrated = $campaign + [
        'permalink' => $permalink,
        'has_landing_page' => $has_landing,
        'html' => $html_raw,
        'image' => image_payload($desktop_id),
        'mobile_image' => image_payload($mobile_id),
        'cta_source' => $cta_source,
        'category_url' => $category_url,
        'starts_at' => $starts_at,
        'ends_at' => $ends_at,
        'starts_local' => $starts_at ? wp_date('Y-m-d H:i T', $starts_at, $zone) : '',
        'ends_local' => $ends_at ? wp_date('Y-m-d H:i T', $ends_at, $zone) : '',
        'remaining_seconds' => $is_active_now ? max(0, $ends_at - $now) : 0,
        'is_active' => $is_active_now,
        'timezone' => $zone->getName(),
        // v1 compatibility keys (keep existing theme integrations working seamlessly)
        'placements' => ['hero', 'module'],
        'hero_title' => (string) ($campaign['hero_title_override'] ?: $campaign['title']),
        'hero_copy' => (string) ($campaign['hero_summary_override'] ?: $campaign['summary']),
        'desktop_id' => $desktop_id,
        'hero_mobile_id' => $mobile_id,
        'section_title' => $section_title,
        'section_copy' => $section_copy,
    ];
    $hydrated['cta_label'] = $cta_label;
    $hydrated['cta_url'] = $resolved_url;
    $hydrated['button_label'] = $cta_label;
    $hydrated['button_url'] = $resolved_url;

    return (array) apply_filters('mshop_campaign_hydrated', $hydrated);
}

function is_transactional_page(): bool {
    return function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page());
}

function on_home(): bool {
    return is_front_page() && !is_paged() && !is_feed() && !is_embed()
        && (!is_singular() || !post_password_required())
        && !is_transactional_page();
}

/** v2 Data API: returns current winning campaign (or authorized preview) on ANY non-transactional page. */
function current(): ?array {
    if (is_feed() || is_embed() || is_transactional_page()) {
        return null;
    }
    $preview = $GLOBALS['mshop_campaign_preview_data'][get_current_blog_id()] ?? null;
    $raw = $preview ?: snapshot()['campaign'];
    return $raw ? hydrate($raw) : null;
}

/** v2 Data API: returns all currently active campaigns sorted by priority. */
function active_list(): array {
    if (is_feed() || is_embed() || is_transactional_page()) {
        return [];
    }
    $preview = $GLOBALS['mshop_campaign_preview_data'][get_current_blog_id()] ?? null;
    if ($preview) {
        return [hydrate($preview)];
    }
    return array_map(static fn(array $c): array => hydrate($c), snapshot()['active']);
}

/** v2 Data API: returns the next upcoming scheduled campaign. */
function upcoming(): ?array {
    $raw = snapshot()['upcoming'];
    return $raw ? hydrate($raw) : null;
}

/** v2 Data API: finds and hydrates a campaign by post ID or slug. */
function find(int|string $id_or_slug): ?array {
    $post = null;
    if (is_int($id_or_slug) || ctype_digit((string) $id_or_slug)) {
        $candidate = get_post((int) $id_or_slug);
        if ($candidate instanceof \WP_Post && $candidate->post_type === POST_TYPE) {
            $post = $candidate;
        }
    } else {
        $slug = sanitize_title($id_or_slug);
        if ($slug !== '') {
            $matches = get_posts([
                'post_type' => POST_TYPE,
                'name' => $slug,
                'post_status' => ['publish', 'draft', 'future', 'pending', 'private'],
                'numberposts' => 1,
                'suppress_filters' => true,
            ]);
            $post = $matches[0] ?? null;
        }
    }
    if (!$post instanceof \WP_Post) {
        return null;
    }
    $record = data($post);
    $window = window_after($record, time());
    if ($window) {
        $record = array_replace($record, $window);
    }
    return hydrate($record);
}

/** v2 Data API: returns WC_Product instances for themes to render with their own cards. */
function products(array $campaign, int $limit = 8): array {
    if (!function_exists('wc_get_products')) {
        return [];
    }
    $limit = max(1, min(24, $limit));
    $ids = wp_parse_id_list($campaign['product_ids'] ?? []);
    if ($ids) {
        $items = wc_get_products([
            'include' => array_slice($ids, 0, $limit),
            'status' => 'publish',
            'orderby' => 'post__in',
            'limit' => $limit,
        ]);
        return is_array($items) ? $items : [];
    }
    $cat_id = (int) ($campaign['category_id'] ?? 0);
    if ($cat_id > 0 && taxonomy_exists('product_cat')) {
        $term = get_term($cat_id, 'product_cat');
        if ($term instanceof \WP_Term) {
            $items = wc_get_products([
                'category' => [$term->slug],
                'status' => 'publish',
                'visibility' => 'catalog',
                'limit' => $limit,
            ]);
            return is_array($items) ? $items : [];
        }
    }
    return [];
}

/** v1 Compatibility API: homepage-scoped active campaign. */
function active(string $placement = ''): ?array {
    if (!on_home()) {
        return null;
    }
    if ($placement !== '' && !in_array($placement, PLACEMENTS, true)) {
        return null;
    }
    return current();
}

function preview_nonce(int $id): string {
    return PREVIEW . '_' . get_current_blog_id() . '_' . $id;
}

function setup_preview(): void {
    if (!isset($_GET[PREVIEW])) {
        return;
    }
    $id = is_scalar($_GET[PREVIEW]) && ctype_digit((string) $_GET[PREVIEW]) ? (int) $_GET[PREVIEW] : 0;
    $nonce = isset($_GET['_wpnonce']) && is_string($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';
    $post = $id > 0 && current_user_can('edit_post', $id) && wp_verify_nonce($nonce, preview_nonce($id)) ? get_post($id) : null;
    if (!$post || $post->post_type !== POST_TYPE || in_array($post->post_status, ['trash', 'auto-draft'], true)) {
        nocache_headers();
        wp_die(esc_html__('This campaign preview is unavailable.', 'campaign-manager'), '', ['response' => 403]);
    }
    $GLOBALS['mshop_campaign_preview_data'][get_current_blog_id()] = data($post);
    nocache_headers();
    header('X-Robots-Tag: noindex, nofollow');
}
add_action('template_redirect', __NAMESPACE__ . '\\setup_preview', 1);

function apply_cache_boundary(): void {
    if (headers_sent() || is_user_logged_in() || $_GET || is_transactional_page()) {
        return;
    }
    $is_campaign_page = is_singular(POST_TYPE);
    $scope = theme_support_config()['scope'];
    if (!$is_campaign_page && !on_home() && $scope !== 'sitewide') {
        return;
    }
    $next = snapshot()['next'];
    if ($is_campaign_page) {
        $post = get_queried_object();
        if ($post instanceof \WP_Post) {
            $window = window_after(data($post), time());
            if ($window) {
                $boundary = $window['start'] > time() ? $window['start'] : $window['end'];
                $next = $next === 0 ? $boundary : min($next, $boundary);
            }
        }
    }
    if ($next === 0) {
        return;
    }
    $coupon_end = on_home() && function_exists('sa_aacscwc_offers_next_expiry') ? sa_aacscwc_offers_next_expiry() : 0;
    $now = time();
    $expires = min($next, $coupon_end ?: PHP_INT_MAX, $now + 600);
    if ($expires <= $now) {
        header('X-Accel-Expires: 0');
        header('X-PCP-Store: 0');
        nocache_headers();
        return;
    }
    header('X-Accel-Expires: @' . $expires);
    if (in_array('X-PCP-Store: 1', headers_list(), true)) {
        header('Cache-Control: public, max-age=0, s-maxage=' . ($expires - $now));
    }
}
add_filter('template_include', static function (string $template): string {
    apply_cache_boundary();
    return $template;
}, PHP_INT_MAX);

function invalidate(): void {
    if (class_exists(\MutisiteShop\PageCache\Page_Cache::class)) {
        \MutisiteShop\PageCache\Page_Cache::instance()->schedule('Storefront campaign changed');
    }
}

add_action('transition_post_status', static function (string $new, string $old, \WP_Post $post): void {
    if ($post->post_type === POST_TYPE && $new !== $old && ($new === 'publish' || $old === 'publish')) {
        invalidate();
    }
}, 10, 3);
add_action('wp_after_insert_post', static function (int $id, \WP_Post $post): void {
    if ($post->post_type !== POST_TYPE || get_post_status($id) !== 'publish') {
        return;
    }
    $existing = data($post);
    if ($existing['committed']) {
        return;
    }
    $campaign = commit_schedule($existing, time());
    if ($campaign['committed'] && ready($campaign)) {
        unset($campaign['id'], $campaign['slug'], $campaign['html_raw']);
        update_post_meta($id, META, wp_slash($campaign));
    }
}, 10, 2);
add_action('before_delete_post', static function (int $id, \WP_Post $post): void {
    if ($post->post_type === POST_TYPE && $post->post_status === 'publish') {
        invalidate();
    }
}, 10, 2);
foreach (['added_post_meta', 'updated_post_meta', 'deleted_post_meta'] as $hook) {
    add_action($hook, static function ($meta_id, int $id, string $key): void {
        if ($key === META && get_post_type($id) === POST_TYPE && get_post_status($id) === 'publish') {
            invalidate();
        }
    }, 10, 3);
}
