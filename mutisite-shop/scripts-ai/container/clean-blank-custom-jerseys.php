<?php
/**
 * Remove 25 regular blank-back jerseys from Custom Jerseys on Store C (JerseySmiths),
 * disable _msp_personalization_enabled / _js_is_custom, and clean up outdated
 * "add your own name at checkout" sentences on the 12 affected descriptions.
 *
 * Run via: ./scripts/wp.sh --url=https://www.jerseysmiths.com eval-file /var/www/html/wp-content/tmp-clean/clean-blank-custom-jerseys.php
 * Note: No declare(strict_types=1) because WP-CLI eval-file runs inside eval().
 */

if (!defined('ABSPATH')) {
    fwrite(STDERR, "Must run inside WordPress/WP-CLI.\n");
    exit(1);
}

$home = home_url('/');
if (stripos($home, 'jerseysmiths.com') === false) {
    fwrite(STDERR, "Safety abort: expected jerseysmiths.com, got {$home}\n");
    exit(1);
}

$custom_term = get_term_by('slug', 'custom-jerseys', 'product_cat');
if (!$custom_term instanceof WP_Term) {
    fwrite(STDERR, "Category custom-jerseys not found.\n");
    exit(1);
}

$target_ids = [
    3944, 3295, 3231, 3217, 2872, 2761, 2517, 2503, 2469,
    2429, 2407, 2398, 2384, 2240, 2198, 2086, 1923, 1913,
    1759, 1138, 989, 312, 303, 209, 75,
];

// Exact sentence replacements for the 12 blank jerseys whose descriptions previously mentioned checkout customization
$copy_replacements = [
    3944 => [
        'The jersey is shown with a blank back, and the listing offers custom name printing at checkout.' =>
        'The jersey comes with a clean, unprinted back ready for immediate dispatch.',
    ],
    3295 => [
        'The listing describes a blank back with the option to add your own name.' =>
        'This kids’ shirt arrives with a clean, unprinted back.',
    ],
    3231 => [
        'The listing says you can add your own name at checkout, and the pictured back has no player name or number.' =>
        'The back arrives clean and unprinted with no player name or number.',
    ],
    2872 => [
        '<p>Choose the blank back or add your own name at checkout.</p>' =>
        '<p>This fan version ships with a clean, unprinted back across standard men’s sizes.</p>',
    ],
    2761 => [
        'The listing describes a blank back with the option to add your own name.' =>
        'This edition ships with a clean, unprinted back.',
    ],
    2503 => [
        'The listing offers sizes for ages 3–4 through 12–13 and describes a checkout option to add your own name to the shirt or leave the back blank.' =>
        'Sizes span ages 3–4 through 12–13, and the shirt ships with a clean, unprinted back.',
    ],
    2429 => [
        'Leave the back blank or add your own name at checkout.' =>
        'The shirt arrives with a clean, unprinted back.',
    ],
    2407 => [
        'The listing describes a blank back with the option to add your own name.' =>
        'The back comes clean and unprinted for an effortless classic look.',
    ],
    2398 => [
        'The listing describes a blank back with the option to add your own name.' =>
        'The navy back ships clean and unprinted.',
    ],
    2384 => [
        'The back is shown blank, and the listing describes printing your own name to order.' =>
        'The back ships clean and unprinted.',
    ],
    1759 => [
        'The listing describes a back with no name or number as standard and offers the option to enter your own name at checkout.' =>
        'This special edition ships with a clean, unprinted back.',
    ],
    989 => [
        'The listing describes leaving the back blank or adding your own name and number to order.' =>
        'This kids’ fan edition ships with a clean, unprinted back ready for immediate dispatch.',
    ],
];

$cleaned_flags = 0;
$cleaned_copy  = 0;

foreach ($target_ids as $pid) {
    $post = get_post($pid);
    if (!$post instanceof WP_Post || $post->post_type !== 'product') {
        continue;
    }

    // 1. Remove custom-jerseys category while keeping all other categories intact
    wp_remove_object_terms($pid, [(int) $custom_term->term_id], 'product_cat');

    // 2. Disable personalization & custom flags
    update_post_meta($pid, '_msp_personalization_enabled', 'no');
    update_post_meta($pid, '_js_is_custom', 'no');
    $cleaned_flags++;

    // 3. Clean outdated "add your own name at checkout" wording if present
    if (isset($copy_replacements[$pid])) {
        $old_content = (string) $post->post_content;
        $new_content = $old_content;
        foreach ($copy_replacements[$pid] as $search => $replace) {
            $new_content = str_replace($search, $replace, $new_content);
        }
        if ($new_content !== $old_content) {
            $res = wp_update_post([
                'ID'           => $pid,
                'post_content' => $new_content,
            ], true);
            if (!is_wp_error($res)) {
                $cleaned_copy++;
            }
        }
    }
}

// Refresh product_cat term count accurately
$refreshed_term = get_term($custom_term->term_id, 'product_cat');
$remaining_ids  = get_posts([
    'post_type'      => 'product',
    'post_status'    => 'publish',
    'posts_per_page' => -1,
    'fields'         => 'ids',
    'tax_query'      => [[
        'taxonomy' => 'product_cat',
        'field'    => 'slug',
        'terms'    => ['custom-jerseys'],
    ]],
    'no_found_rows'  => true,
]);

// Flush Store C page cache if page cache plugin is active
if (function_exists('mutisite_page_cache_purge_current_site')) {
    mutisite_page_cache_purge_current_site();
} elseif (class_exists('\MutisiteShop\PageCache\Cache') && method_exists('\MutisiteShop\PageCache\Cache', 'purge_site')) {
    \MutisiteShop\PageCache\Cache::purge_site(get_current_blog_id());
}

echo json_encode([
    'site'                     => $home,
    'cleaned_blank_jerseys'    => $cleaned_flags,
    'cleaned_descriptions'     => $cleaned_copy,
    'remaining_custom_count'   => count($remaining_ids),
    'custom_cat_term_count'    => $refreshed_term instanceof WP_Term ? (int) $refreshed_term->count : -1,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
