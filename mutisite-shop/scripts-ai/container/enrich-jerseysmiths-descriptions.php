<?php
/**
 * Enrich Top 94 Flagship Product Descriptions on Store C (JerseySmiths)
 * and normalize HTML-entity-encoded apostrophes/ampersands in post_excerpt.
 *
 * Idempotent: skips products already containing `js-desc-highlights`.
 * Run via: ./scripts/wp.sh --url=https://www.jerseysmiths.com eval-file /tmp/enrich-jerseysmiths-descriptions.php
 *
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

$json_path = __DIR__ . '/flagship_enriched_all.json';
if (!file_exists($json_path)) {
    fwrite(STDERR, "Missing enrichment JSON at {$json_path}\n");
    exit(1);
}

$map = json_decode((string) file_get_contents($json_path), true);
if (!is_array($map) || empty($map)) {
    fwrite(STDERR, "Invalid enrichment JSON.\n");
    exit(1);
}

$updated_desc   = 0;
$skipped_desc   = 0;
$missing_ids    = 0;
$cleaned_excerpts = 0;

foreach ($map as $id_str => $enrichment_html) {
    $pid  = (int) $id_str;
    $post = get_post($pid);
    if (!$post instanceof WP_Post || $post->post_type !== 'product') {
        $missing_ids++;
        continue;
    }

    $content = (string) $post->post_content;
    if (strpos($content, 'js-desc-highlights') !== false) {
        $skipped_desc++;
        continue;
    }

    $snippet = trim((string) $enrichment_html);
    if ($snippet === '') {
        $skipped_desc++;
        continue;
    }

    // Insert bespoke prose + highlights cleanly BEFORE any embedded size table
    $table_pos = stripos($content, '<table');
    if ($table_pos !== false) {
        $before      = rtrim(substr($content, 0, $table_pos));
        $after       = ltrim(substr($content, $table_pos));
        $new_content = $before . "\n\n" . $snippet . "\n\n" . $after;
    } else {
        $new_content = rtrim($content) . "\n\n" . $snippet;
    }

    $res = wp_update_post([
        'ID'           => $pid,
        'post_content' => $new_content,
    ], true);

    if (is_wp_error($res)) {
        fwrite(STDERR, "Failed updating product {$pid}: " . $res->get_error_message() . "\n");
        continue;
    }
    $updated_desc++;
}

// Clean HTML-entity-encoded apostrophes/quotes in post_excerpt across Store C published products
$all_ids = get_posts([
    'post_type'      => 'product',
    'post_status'    => 'publish',
    'posts_per_page' => -1,
    'fields'         => 'ids',
    'no_found_rows'  => true,
]);

foreach ($all_ids as $pid) {
    $post = get_post((int) $pid);
    if (!$post instanceof WP_Post) {
        continue;
    }
    $excerpt = (string) $post->post_excerpt;
    if (
        strpos($excerpt, '&#039;') === false
        && strpos($excerpt, '&#8217;') === false
        && strpos($excerpt, '&amp;') === false
        && strpos($excerpt, '&quot;') === false
    ) {
        continue;
    }
    $decoded = html_entity_decode($excerpt, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if ($decoded !== $excerpt) {
        $res = wp_update_post([
            'ID'           => (int) $pid,
            'post_excerpt' => $decoded,
        ], true);
        if (!is_wp_error($res)) {
            $cleaned_excerpts++;
        }
    }
}

// Compute post-update stats on enriched flagship products
$word_counts = [];
foreach (array_keys($map) as $id_str) {
    $p = get_post((int) $id_str);
    if (!$p instanceof WP_Post) {
        continue;
    }
    $no_table = preg_replace('/<table[\s\S]*?<\/table>/i', '', (string) $p->post_content);
    $plain    = trim(wp_strip_all_tags((string) $no_table));
    $word_counts[] = $plain === '' ? 0 : str_word_count($plain);
}
sort($word_counts);
$n = count($word_counts);

echo json_encode([
    'site'                   => $home,
    'updated_descriptions'   => $updated_desc,
    'skipped_descriptions'   => $skipped_desc,
    'missing_ids'            => $missing_ids,
    'cleaned_excerpts'       => $cleaned_excerpts,
    'flagship_prose_min'     => $word_counts[0] ?? 0,
    'flagship_prose_median'  => $word_counts[(int) ($n * 0.5)] ?? 0,
    'flagship_prose_avg'     => $n ? round(array_sum($word_counts) / $n, 1) : 0,
    'flagship_prose_max'     => $word_counts[$n - 1] ?? 0,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
