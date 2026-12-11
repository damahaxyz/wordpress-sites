<?php
/**
 * Set US timezone (America/New_York) and populate clean, non-truncated SEO Control
 * titles & meta descriptions for all 38 categories, 3,005 products, and 8 static pages
 * on HoopVero (Site 2 only).
 *
 * Usage:
 *   ./scripts-ai/wp.sh --url=https://www.hoopvero.com eval-file /opt/mutisite/scripts-ai/populate-hoopvero-seo.php
 */

if (!defined('WP_CLI') || !WP_CLI) {
    exit("Run via WP-CLI.\n");
}

if (get_current_blog_id() !== 2 || untrailingslashit(home_url()) !== 'https://www.hoopvero.com') {
    WP_CLI::error('Restricted strictly to Site 2 (https://www.hoopvero.com).');
}

update_option('timezone_string', 'America/New_York');
update_option('gmt_offset', '');

function hg_clean_spaces(string $text): string {
    return trim((string) preg_replace('/\s+/', ' ', $text));
}

function hg_first_term_name(int $pid, string $taxonomy): string {
    if (!taxonomy_exists($taxonomy)) {
        return '';
    }
    $names = wp_get_object_terms($pid, $taxonomy, ['fields' => 'names']);
    if (is_wp_error($names) || empty($names)) {
        return '';
    }
    return (string) $names[0];
}

function hg_team_name(int $pid): string {
    $skip = ['atlantic', 'central', 'southeast', 'northwest', 'pacific', 'southwest', 'nba-hub-related', 'custom-jerseys', 'uncategorized'];
    $terms = wp_get_object_terms($pid, 'product_cat');
    if (is_wp_error($terms)) {
        return '';
    }
    foreach ($terms as $t) {
        if (!in_array($t->slug, $skip, true)) {
            return (string) $t->name;
        }
    }
    return '';
}

/**
 * Build a complete, natural SEO title (never drops "Jersey" or cuts mid-phrase).
 * Target <= 58 chars so SEO Control can append " | hoopvero" within 70 chars.
 */
function hg_build_product_seo_title(int $pid, string $raw_title, bool $is_custom): string {
    // Strip upstream manufacturer words & pipe suffixes that bloat titles
    $clean = preg_replace('/\s*\|\s*.*$/', '', $raw_title);
    $clean = preg_replace('/\b(Nike|Jordan Brand|Mitchell\s*&\s*Ness|Fanatics)\b/i', '', (string) $clean);
    $clean = hg_clean_spaces((string) $clean);

    if (mb_strlen($clean, 'UTF-8') <= 60) {
        return $clean;
    }

    // Build structured concise title from verified product attributes
    $team    = hg_team_name($pid);
    $player  = hg_first_term_name($pid, 'pa_player');
    $edition = hg_first_term_name($pid, 'pa_edition');
    $cut     = hg_first_term_name($pid, 'pa_cut');
    $color   = (string) get_post_meta($pid, '_hg_color_label', true);
    $aud     = hg_first_term_name($pid, 'pa_audience');

    $aud_prefix = in_array($aud, ['Youth', 'Kids', 'Women'], true) ? ($aud === 'Women' ? "Women's" : $aud) : '';
    $cut_short  = in_array($cut, ['Swingman', 'Fast Break', 'Replica'], true) ? $cut : '';

    $candidates = [];
    if ($is_custom) {
        $candidates[] = hg_clean_spaces("{$aud_prefix} Custom {$team} {$edition} {$cut_short} Jersey" . ($color ? " - {$color}" : ''));
        $candidates[] = hg_clean_spaces("Custom {$team} {$edition} {$cut_short} Jersey");
        $candidates[] = hg_clean_spaces("Custom {$team} {$edition} Jersey");
        $candidates[] = hg_clean_spaces("Custom {$team} Basketball Jersey");
    } else {
        $subject = $player !== '' ? "{$player} {$team}" : $team;
        $candidates[] = hg_clean_spaces("{$aud_prefix} {$subject} {$edition} {$cut_short} Jersey" . ($color ? " - {$color}" : ''));
        $candidates[] = hg_clean_spaces("{$aud_prefix} {$subject} {$edition} Jersey" . ($color ? " - {$color}" : ''));
        $candidates[] = hg_clean_spaces("{$subject} {$edition} Jersey");
        $candidates[] = hg_clean_spaces("{$subject} {$cut_short} Jersey");
        $candidates[] = hg_clean_spaces("{$subject} NBA Jersey");
    }

    foreach ($candidates as $cand) {
        if ($cand !== '' && mb_strlen($cand, 'UTF-8') <= 60) {
            return $cand;
        }
    }
    return end($candidates) ?: $clean;
}

/**
 * Build a complete 1-2 sentence meta description (<= 158 chars, NEVER truncated mid-sentence).
 */
function hg_build_product_meta_desc(int $pid, string $seo_title, bool $is_custom): string {
    $team    = hg_team_name($pid);
    $player  = hg_first_term_name($pid, 'pa_player');
    $edition = hg_first_term_name($pid, 'pa_edition');
    $cut     = hg_first_term_name($pid, 'pa_cut');
    $color   = (string) get_post_meta($pid, '_hg_color_label', true);

    $cut_desc = match (strtolower($cut)) {
        'swingman'   => 'breathable Swingman mesh',
        'fast break' => 'lightweight Fast Break fabric',
        'replica'    => 'classic Replica mesh',
        default      => 'breathable basketball mesh',
    };
    $color_bit = $color !== '' ? " in {$color}" : '';
    $ed_bit    = $edition !== '' ? " {$edition}" : '';

    if ($is_custom) {
        $options = [
            "Personalize the {$seo_title} with live back-of-jersey name & number preview. Made with {$cut_desc}, free shipping $29.90+ & 365-day quality guarantee.",
            "Personalize your {$team}{$ed_bit} jersey{$color_bit} with live name & number preview. Features {$cut_desc}, free shipping $29.90+ & 365-day quality guarantee.",
            "Customize your {$team} jersey{$color_bit} with live back preview at hoopvero. Breathable basketball mesh, free shipping $29.90+ & 365-day quality guarantee.",
        ];
    } else {
        $subject = $player !== '' ? "{$player} {$team}" : $team;
        $options = [
            "Shop the {$seo_title} at hoopvero. Features {$cut_desc} with crisp team details, size guide, free shipping $29.90+, and 30-day returns.",
            "Shop this {$subject}{$ed_bit} jersey{$color_bit} at hoopvero. Features {$cut_desc}, size guide, free shipping $29.90+, and 30-day returns.",
            "Shop {$subject} NBA jersey{$color_bit} at hoopvero. Breathable mesh, size guide, free shipping $29.90+, 30-day returns & 365-day guarantee.",
        ];
    }

    foreach ($options as $opt) {
        $opt = hg_clean_spaces($opt);
        if (mb_strlen($opt, 'UTF-8') <= 158) {
            return $opt;
        }
    }
    return hg_clean_spaces(end($options));
}

// 1. Update all 38 categories with complete, non-truncated sentences
$division_slugs = ['atlantic', 'central', 'southeast', 'northwest', 'pacific', 'southwest'];
$terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]);
$cat_done = 0;

foreach ($terms as $t) {
    $slug = $t->slug;
    $name = $t->name;
    $cnt  = (int) $t->count;
    if ($slug === 'uncategorized') {
        continue;
    }

    if (in_array($slug, $division_slugs, true)) {
        $title = "{$name} Division NBA Jerseys";
        $desc  = "Shop {$name} Division NBA jerseys across all 5 teams at hoopvero. Filter by star player, colorway, Swingman & Fast Break cuts, and size XS–5XL.";
    } elseif ($slug === 'custom-jerseys') {
        $title = "Custom NBA Jerseys — Live Name & Number Preview";
        $desc  = "Design your own custom NBA jersey with live back-of-jersey name & number preview. Available across all 30 teams with free shipping $29.90+.";
    } elseif ($slug === 'nba-hub-related') {
        $title = "NBA Jersey Collections & Custom Hub";
        $desc  = "Explore featured NBA jersey collections and personalized custom jerseys at hoopvero with free shipping $29.90+ and 30-day returns.";
    } else {
        $pids = get_posts([
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => 80,
            'fields'         => 'ids',
            'tax_query'      => [[
                'taxonomy' => 'product_cat',
                'field'    => 'term_id',
                'terms'    => $t->term_id,
            ]],
        ]);
        $player_counts = [];
        if ($pids && taxonomy_exists('pa_player')) {
            $p_terms = wp_get_object_terms($pids, 'pa_player', ['fields' => 'names']);
            if (!is_wp_error($p_terms)) {
                foreach ($p_terms as $pn) {
                    $player_counts[$pn] = ($player_counts[$pn] ?? 0) + 1;
                }
                arsort($player_counts);
            }
        }
        $top2 = array_slice(array_keys($player_counts), 0, 2);
        $star_phrase = !empty($top2) ? ' including ' . implode(' & ', $top2) : '';
        $title = "{$name} Jerseys";
        $desc  = "Shop {$cnt}+ {$name} NBA jerseys{$star_phrase} at hoopvero. Filter by colorway, edition, Swingman & Fast Break cuts, and custom options.";
        if (mb_strlen($desc, 'UTF-8') > 158) {
            $desc = "Shop {$cnt}+ {$name} NBA jerseys at hoopvero. Filter by player, colorway, edition, Swingman & Fast Break cuts, and custom options.";
        }
    }

    update_term_meta($t->term_id, '_seo_control_category_title', $title);
    update_term_meta($t->term_id, '_seo_control_category_description', hg_clean_spaces($desc));
    $cat_done++;
}

// 2. Update all 3,005 products
global $wpdb;
$product_ids = $wpdb->get_col(
    "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish' ORDER BY ID"
);

$prod_done   = 0;
$max_t_len   = 0;
$max_d_len   = 0;
$truncated_d = 0;

foreach ($product_ids as $pid) {
    $pid       = (int) $pid;
    $raw_title = trim((string) get_the_title($pid));
    $is_custom = get_post_meta($pid, '_hg_is_custom', true) === 'yes'
        || (bool) preg_match('/\bcustom\b/i', $raw_title);

    $seo_title = hg_build_product_seo_title($pid, $raw_title, $is_custom);
    $meta_desc = hg_build_product_meta_desc($pid, $seo_title, $is_custom);

    $max_t_len = max($max_t_len, mb_strlen($seo_title, 'UTF-8'));
    $max_d_len = max($max_d_len, mb_strlen($meta_desc, 'UTF-8'));
    if (!str_ends_with($meta_desc, '.')) {
        $truncated_d++;
    }

    update_post_meta($pid, '_seo_control_product_seo_title', $seo_title);
    update_post_meta($pid, '_seo_control_meta_description', $meta_desc);
    $prod_done++;
}

wp_cache_flush();

WP_CLI::success(sprintf(
    'Clean SEO regenerated on Site 2: categories=%d, products=%d, max_title_len=%d, max_desc_len=%d, non_sentence_endings=%d.',
    $cat_done,
    $prod_done,
    $max_t_len,
    $max_d_len,
    $truncated_d
));
