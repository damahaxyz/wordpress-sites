<?php
// Import the supplied two-level category reference into production store A only.
if (get_current_blog_id() !== 1 || untrailingslashit(home_url()) !== 'https://www.courtvoro.com') {
    WP_CLI::error('Run this import with --url=https://www.courtvoro.com on production store A.');
}
if (!taxonomy_exists('product_cat') || !is_taxonomy_hierarchical('product_cat')) {
    WP_CLI::error('WooCommerce product categories are not available.');
}

$groups = [
    'ATLANTIC' => ['Boston Celtics', 'Brooklyn Nets', 'New York Knicks', 'Philadelphia 76ers', 'Toronto Raptors'],
    'CENTRAL' => ['Chicago Bulls', 'Cleveland Cavaliers', 'Detroit Pistons', 'Indiana Pacers', 'Milwaukee Bucks'],
    'SOUTHEAST' => ['Atlanta Hawks', 'Charlotte Hornets', 'Miami Heat', 'Orlando Magic', 'Washington Wizards'],
    'NORTHWEST' => ['Denver Nuggets', 'Minnesota Timberwolves', 'Oklahoma City Thunder', 'Portland Trail Blazers', 'Utah Jazz'],
    'PACIFIC' => ['Golden State Warriors', 'LA Clippers', 'Los Angeles Lakers', 'Phoenix Suns', 'Sacramento Kings'],
    'SOUTHWEST' => ['Dallas Mavericks', 'Houston Rockets', 'Memphis Grizzlies', 'New Orleans Pelicans', 'San Antonio Spurs'],
    'NBA HUB & RELATED' => ['NBA Season Hub', 'Player Hubs', 'NBA All-Star', 'Custom Jerseys'],
    'NCAA' => ['NCAA Hub', 'NCAA Jerseys'],
];

function basketball_category_snapshot(int $site_id): array {
    switch_to_blog($site_id);
    try {
        $terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false, 'orderby' => 'term_id']);
        if (is_wp_error($terms)) { WP_CLI::error($terms->get_error_message()); }
        return array_map(static fn($term) => [$term->term_id, $term->name, $term->slug, $term->parent, $term->count], $terms);
    } finally {
        restore_current_blog();
    }
}

$other_sites_before = [2 => basketball_category_snapshot(2), 3 => basketball_category_snapshot(3)];
$created = 0;
$kept = 0;

$ensure_category = static function (string $name, int $parent, int $order) use (&$created, &$kept): int {
    $existing = term_exists($name, 'product_cat', $parent);
    if ($existing) {
        $term = get_term((int) $existing['term_id'], 'product_cat');
        if (is_wp_error($term) || !$term || wp_specialchars_decode($term->name, ENT_QUOTES) !== $name || (int) $term->parent !== $parent) {
            WP_CLI::error('Existing category conflicts with reference: ' . $name);
        }
        $kept++;
        return (int) $term->term_id;
    }
    $slug = sanitize_title($name);
    if (get_term_by('slug', $slug, 'product_cat')) {
        WP_CLI::error('Existing category slug has a different parent or name: ' . $slug);
    }
    $result = wp_insert_term($name, 'product_cat', ['parent' => $parent, 'slug' => $slug]);
    if (is_wp_error($result)) { WP_CLI::error($result->get_error_message()); }
    $id = (int) $result['term_id'];
    update_term_meta($id, 'order', $order);
    $created++;
    return $id;
};

$root_order = 0;
$expected = [];
foreach ($groups as $parent_name => $children) {
    $parent = $ensure_category($parent_name, 0, $root_order++);
    $expected[$parent] = [$parent_name, 0];
    foreach ($children as $order => $child_name) {
        $id = $ensure_category($child_name, $parent, $order);
        $expected[$id] = [$child_name, $parent];
    }
    WP_CLI::log($parent_name . ': ' . count($children) . ' child categories');
}

foreach ($expected as $id => [$name, $parent]) {
    $term = get_term($id, 'product_cat');
    if (is_wp_error($term) || !$term || wp_specialchars_decode($term->name, ENT_QUOTES) !== $name || (int) $term->parent !== $parent) {
        WP_CLI::error('Category verification failed: ' . $name);
    }
}
foreach ($other_sites_before as $site_id => $before) {
    if (basketball_category_snapshot($site_id) !== $before) {
        WP_CLI::error('Another store changed while the import was running; inspect site ' . $site_id);
    }
}
if (count($expected) !== 44) { WP_CLI::error('Expected 8 parent and 36 child categories.'); }
WP_CLI::success(sprintf('Verified 8 parent and 36 child product categories; created=%d, existing=%d. Store B/C categories unchanged.', $created, $kept));
