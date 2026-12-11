<?php
/**
 * Comprehensive Read-Only Pre-Launch Audit for Store C (JerseySmiths).
 *
 * Audits:
 * 1. Product catalog integrity (titles, slugs, descriptions, excerpts, prices, variations,
 *    images, attributes, custom flags, supplier/placeholder leaks, player mismatches)
 * 2. Categories & Tags (uncategorized, empty, SEO title/desc coverage, product_tag bloat)
 * 3. SEO Control settings, product/page/category SEO meta, blog_public, coming_soon
 * 4. Pages, Policies, WooCommerce core settings, Shipping, Coupons, Campaigns
 *
 * Read-only: makes ZERO database modifications.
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

$report = [
    'site' => [
        'home_url'                  => $home,
        'blogname'                  => get_option('blogname'),
        'blogdescription'           => get_option('blogdescription'),
        'timezone_string'           => get_option('timezone_string'),
        'blog_public'               => get_option('blog_public'),
        'woocommerce_coming_soon'   => get_option('woocommerce_coming_soon'),
        'woocommerce_currency'      => function_exists('get_woocommerce_currency') ? get_woocommerce_currency() : '',
        'admin_email'               => get_option('admin_email'),
        'wc_email_from_name'        => get_option('woocommerce_email_from_name'),
        'wc_email_from_address'     => get_option('woocommerce_email_from_address'),
        'registration_enabled'      => get_option('woocommerce_enable_myaccount_registration'),
        'terms_page_id'             => (int) get_option('woocommerce_terms_page_id'),
        'privacy_page_id'           => (int) get_option('wp_page_for_privacy_policy'),
        'custom_logo'               => (int) get_theme_mod('custom_logo'),
        'site_icon'                 => (int) get_option('site_icon'),
        'stylesheet'                => get_stylesheet(),
    ],
];

// --- 1. Product Catalog Deep Audit ---
$all_products = get_posts([
    'post_type'      => 'product',
    'post_status'    => ['publish', 'draft', 'private', 'pending'],
    'posts_per_page' => -1,
    'fields'         => 'ids',
    'no_found_rows'  => true,
]);

$status_counts = [];
$pub_ids = [];
foreach ($all_products as $pid) {
    $st = get_post_status($pid);
    $status_counts[$st] = ($status_counts[$st] ?? 0) + 1;
    if ($st === 'publish') {
        $pub_ids[] = (int) $pid;
    }
}

$issues = [
    'missing_thumbnail'         => [],
    'missing_gallery_file'      => [],
    'zero_or_empty_price'       => [],
    'bad_sale_price'            => [],
    'out_of_stock'              => [],
    'not_purchasable'           => [],
    'variable_no_variations'    => [],
    'variation_missing_price'   => [],
    'variation_missing_spec'    => [],
    'uncategorized_only'        => [],
    'has_uncategorized_term'    => [],
    'missing_pa_team'           => [],
    'missing_pa_cut'            => [],
    'missing_pa_audience'       => [],
    'missing_pa_edition'        => [],
    'missing_pa_product_type'   => [],
    'title_html_entities'       => [],
    'excerpt_html_entities'     => [],
    'content_html_entities'     => [],
    'duplicate_titles'          => [],
    'empty_excerpt'             => [],
    'short_content_lt30'        => [],
    'suspect_leaks'             => [],
    'custom_flag_mismatch'      => [],
    'player_tag_suspect'        => [],
    'missing_seo_title'         => [],
    'missing_seo_desc'          => [],
    'dup_seo_titles'            => [],
    'dup_seo_descs'             => [],
    'seo_title_too_long_gt68'   => [],
    'seo_desc_too_short_lt90'   => [],
    'seo_desc_too_long_gt170'   => [],
    'seo_entities'              => [],
];

$title_map     = [];
$seo_title_map = [];
$seo_desc_map  = [];
$total_variations = 0;

$leak_pattern = '/\b(yupoo|dhgate|taobao|1688|aliexpress|wechat|whatsapp|rep\b|replica\s+factory|fake|aaa\+|thai\s+quality|kitgg|jjsport|soccer03|peterbot|kakasoccer|brfans|minejerseys|courtvoro|hoopgrid|hoopvero|lorem ipsum|todo|tbd|example\.com)\b/i';

foreach ($pub_ids as $pid) {
    $post = get_post($pid);
    $prod = wc_get_product($pid);
    if (!$post instanceof WP_Post || !$prod instanceof WC_Product) {
        continue;
    }

    $title   = (string) $post->post_title;
    $excerpt = (string) $post->post_excerpt;
    $content = (string) $post->post_content;
    $plain   = trim(wp_strip_all_tags(preg_replace('/<table[\s\S]*?<\/table>/i', '', $content)));
    $wc      = $plain === '' ? 0 : str_word_count($plain);

    // Titles & duplicates
    $norm_title = mb_strtolower(trim(preg_replace('/\s+/', ' ', $title)));
    $title_map[$norm_title][] = ['id' => $pid, 'title' => $title, 'slug' => $post->post_name];

    if (preg_match('/&(amp|#039|#8217|quot|lt|gt);/i', $title)) {
        $issues['title_html_entities'][] = ['id' => $pid, 'title' => $title];
    }
    if (preg_match('/&(amp|#039|#8217|quot);/i', $excerpt)) {
        $issues['excerpt_html_entities'][] = ['id' => $pid, 'excerpt' => mb_substr($excerpt, 0, 120)];
    }
    if (preg_match('/&#039;|&amp;amp;/i', $content)) {
        $issues['content_html_entities'][] = ['id' => $pid, 'title' => $title];
    }
    if (trim($excerpt) === '') {
        $issues['empty_excerpt'][] = $pid;
    }
    if ($wc < 30) {
        $issues['short_content_lt30'][] = ['id' => $pid, 'words' => $wc, 'title' => $title];
    }

    // Supplier / other-store / placeholder leak check
    $blob = $title . "\n" . $excerpt . "\n" . wp_strip_all_tags($content);
    if (preg_match($leak_pattern, $blob, $m)) {
        $issues['suspect_leaks'][] = ['id' => $pid, 'match' => $m[0], 'title' => $title];
    }

    // Thumbnail & file check
    $thumb_id = (int) get_post_thumbnail_id($pid);
    if ($thumb_id <= 0) {
        $issues['missing_thumbnail'][] = $pid;
    } else {
        $f = get_attached_file($thumb_id);
        if (!$f || !file_exists($f)) {
            $issues['missing_gallery_file'][] = ['id' => $pid, 'att' => $thumb_id];
        }
    }

    // Stock & Pricing
    if (!$prod->is_in_stock()) {
        $issues['out_of_stock'][] = ['id' => $pid, 'title' => $title];
    }
    if (!$prod->is_purchasable()) {
        $issues['not_purchasable'][] = ['id' => $pid, 'title' => $title];
    }

    if ($prod->is_type('variable')) {
        $children = $prod->get_children();
        if (empty($children)) {
            $issues['variable_no_variations'][] = ['id' => $pid, 'title' => $title];
        } else {
            foreach ($children as $vid) {
                $total_variations++;
                $v = wc_get_product($vid);
                if (!$v instanceof WC_Product_Variation) {
                    continue;
                }
                $vp = (float) $v->get_price();
                $vr = (float) $v->get_regular_price();
                $vs = $v->get_sale_price() !== '' ? (float) $v->get_sale_price() : null;
                if ($vp <= 0 || $vr <= 0) {
                    $issues['variation_missing_price'][] = ['pid' => $pid, 'vid' => $vid];
                }
                if ($vs !== null && $vs >= $vr) {
                    $issues['bad_sale_price'][] = ['pid' => $pid, 'vid' => $vid, 'reg' => $vr, 'sale' => $vs];
                }
                $spec = trim((string) get_post_meta($vid, '_mshop_variation_spec', true));
                if ($spec === '') {
                    $issues['variation_missing_spec'][] = ['pid' => $pid, 'vid' => $vid, 'title' => $title];
                }
            }
        }
        $min_p = (float) $prod->get_variation_price('min', true);
        if ($min_p <= 0) {
            $issues['zero_or_empty_price'][] = ['id' => $pid, 'title' => $title];
        }
    } else {
        $p = (float) $prod->get_price();
        $r = (float) $prod->get_regular_price();
        $s = $prod->get_sale_price() !== '' ? (float) $prod->get_sale_price() : null;
        if ($p <= 0 || $r <= 0) {
            $issues['zero_or_empty_price'][] = ['id' => $pid, 'title' => $title];
        }
        if ($s !== null && $s >= $r) {
            $issues['bad_sale_price'][] = ['pid' => $pid, 'reg' => $r, 'sale' => $s];
        }
    }

    // Categories
    $cat_slugs = wp_get_post_terms($pid, 'product_cat', ['fields' => 'slugs']);
    if (is_wp_error($cat_slugs)) {
        $cat_slugs = [];
    }
    if (in_array('uncategorized', $cat_slugs, true)) {
        $issues['has_uncategorized_term'][] = ['id' => $pid, 'title' => $title, 'cats' => $cat_slugs];
        if (count($cat_slugs) === 1) {
            $issues['uncategorized_only'][] = $pid;
        }
    }

    // Custom flag consistency
    $in_custom_cat = in_array('custom-jerseys', $cat_slugs, true);
    $msp = get_post_meta($pid, '_msp_personalization_enabled', true) === 'yes';
    $jsc = get_post_meta($pid, '_js_is_custom', true) === 'yes';
    if (!($in_custom_cat === $msp && $msp === $jsc)) {
        $issues['custom_flag_mismatch'][] = ['id' => $pid, 'cat' => $in_custom_cat, 'msp' => $msp, 'jsc' => $jsc, 'title' => $title];
    }

    // Core attributes
    $get_t = static function (string $tax) use ($pid): string {
        $terms = get_the_terms($pid, $tax);
        return (!is_wp_error($terms) && !empty($terms)) ? (string) $terms[0]->name : '';
    };
    if ($get_t('pa_team') === '') $issues['missing_pa_team'][] = ['id' => $pid, 'title' => $title];
    if ($get_t('pa_cut') === '') $issues['missing_pa_cut'][] = ['id' => $pid, 'title' => $title];
    if ($get_t('pa_audience') === '') $issues['missing_pa_audience'][] = ['id' => $pid, 'title' => $title];
    if ($get_t('pa_edition') === '') $issues['missing_pa_edition'][] = ['id' => $pid, 'title' => $title];
    if ($get_t('pa_product_type') === '') $issues['missing_pa_product_type'][] = ['id' => $pid, 'title' => $title];

    // Check if pa_player is assigned when title/desc doesn't even mention that player's surname!
    $player = $get_t('pa_player');
    if ($player !== '') {
        $parts = preg_split('/\s+/', trim($player));
        $surname = end($parts);
        $haystack = mb_strtolower($title . ' ' . $excerpt . ' ' . wp_strip_all_tags($content));
        $surname_clean = mb_strtolower(remove_accents((string) $surname));
        $haystack_clean = remove_accents($haystack);
        // Special check: Brazil Ronaldo #9 wrongly tagged Cristiano Ronaldo, or surname completely absent
        if (
            ($player === 'Cristiano Ronaldo' && stripos($title, 'Brazil') !== false)
            || ($surname_clean !== '' && strpos($haystack_clean, $surname_clean) === false && strpos($haystack_clean, 'vini') === false)
        ) {
            $issues['player_tag_suspect'][] = ['id' => $pid, 'player' => $player, 'title' => $title];
        }
    }

    // SEO Control metadata on product
    $seo_title = trim((string) get_post_meta($pid, '_seo_control_title', true));
    $seo_desc  = trim((string) get_post_meta($pid, '_seo_control_meta_description', true));
    if ($seo_title === '') {
        $issues['missing_seo_title'][] = $pid;
    } else {
        $seo_title_map[mb_strtolower($seo_title)][] = $pid;
        if (mb_strlen($seo_title, 'UTF-8') > 68) {
            $issues['seo_title_too_long_gt68'][] = ['id' => $pid, 'len' => mb_strlen($seo_title, 'UTF-8'), 'seo_title' => $seo_title];
        }
        if (preg_match('/&(amp|#039|#8217|quot);/i', $seo_title)) {
            $issues['seo_entities'][] = ['id' => $pid, 'field' => 'title', 'val' => $seo_title];
        }
    }
    if ($seo_desc === '') {
        $issues['missing_seo_desc'][] = $pid;
    } else {
        $seo_desc_map[mb_strtolower($seo_desc)][] = $pid;
        $dlen = mb_strlen($seo_desc, 'UTF-8');
        if ($dlen < 90) {
            $issues['seo_desc_too_short_lt90'][] = ['id' => $pid, 'len' => $dlen, 'desc' => $seo_desc];
        } elseif ($dlen > 170) {
            $issues['seo_desc_too_long_gt170'][] = ['id' => $pid, 'len' => $dlen, 'desc' => mb_substr($seo_desc, 0, 120)];
        }
        if (preg_match('/&(amp|#039|#8217|quot);/i', $seo_desc)) {
            $issues['seo_entities'][] = ['id' => $pid, 'field' => 'desc', 'val' => $seo_desc];
        }
    }
}

foreach ($title_map as $arr) {
    if (count($arr) > 1) $issues['duplicate_titles'][] = $arr;
}
foreach ($seo_title_map as $k => $arr) {
    if (count($arr) > 1) $issues['dup_seo_titles'][] = ['title' => $k, 'ids' => $arr];
}
foreach ($seo_desc_map as $k => $arr) {
    if (count($arr) > 1) $issues['dup_seo_descs'][] = ['desc' => mb_substr($k, 0, 90), 'ids' => $arr];
}

// --- 2. Categories & Tags Audit ---
$all_cats = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]);
$cat_audit = [
    'total'             => is_array($all_cats) ? count($all_cats) : 0,
    'empty_cats'        => [],
    'missing_seo_title' => [],
    'missing_seo_desc'  => [],
    'missing_wp_desc'   => [],
];
if (is_array($all_cats)) {
    foreach ($all_cats as $c) {
        if ($c->slug === 'uncategorized') continue;
        if ((int) $c->count === 0) {
            $cat_audit['empty_cats'][] = ['slug' => $c->slug, 'name' => $c->name];
            continue;
        }
        $t_title = trim((string) get_term_meta($c->term_id, '_seo_control_title', true));
        $t_desc  = trim((string) get_term_meta($c->term_id, '_seo_control_meta_description', true));
        if ($t_title === '') $cat_audit['missing_seo_title'][] = $c->slug;
        if ($t_desc === '') $cat_audit['missing_seo_desc'][] = $c->slug;
        if (trim((string) $c->description) === '') $cat_audit['missing_wp_desc'][] = $c->slug;
    }
}

$all_tags = get_terms(['taxonomy' => 'product_tag', 'hide_empty' => false]);
$tag_count_1 = 0;
$tag_count_0 = 0;
$tag_non_empty = 0;
$top_tags = [];
if (is_array($all_tags)) {
    foreach ($all_tags as $tg) {
        if ((int) $tg->count === 0) $tag_count_0++;
        else {
            $tag_non_empty++;
            if ((int) $tg->count === 1) $tag_count_1++;
        }
    }
    usort($all_tags, static fn($a, $b) => $b->count <=> $a->count);
    foreach (array_slice($all_tags, 0, 12) as $tg) {
        $top_tags[] = $tg->name . ' (' . $tg->count . ')';
    }
}

// --- 3. Pages & SEO Audit ---
$pages = get_posts([
    'post_type'      => 'page',
    'post_status'    => ['publish', 'draft', 'private'],
    'posts_per_page' => -1,
    'orderby'        => 'ID',
    'order'          => 'ASC',
]);
$page_audit = [];
foreach ($pages as $pg) {
    $page_audit[] = [
        'id'        => (int) $pg->ID,
        'slug'      => $pg->post_name,
        'title'     => $pg->post_title,
        'status'    => $pg->post_status,
        'seo_title' => trim((string) get_post_meta($pg->ID, '_seo_control_title', true)),
        'seo_desc'  => trim((string) get_post_meta($pg->ID, '_seo_control_meta_description', true)),
        'noindex'   => get_post_meta($pg->ID, '_seo_control_noindex', true),
    ];
}

// --- 4. Blog Posts & Campaigns Audit ---
$posts = get_posts([
    'post_type'      => 'post',
    'post_status'    => ['publish', 'draft', 'private'],
    'posts_per_page' => -1,
]);
$post_audit = [];
foreach ($posts as $bp) {
    $post_audit[] = ['id' => (int) $bp->ID, 'title' => $bp->post_title, 'status' => $bp->post_status, 'slug' => $bp->post_name];
}

$campaigns = post_type_exists('mshop_campaign') ? get_posts([
    'post_type'      => 'mshop_campaign',
    'post_status'    => ['publish', 'draft'],
    'posts_per_page' => -1,
]) : [];
$camp_audit = [];
foreach ($campaigns as $cp) {
    $camp_audit[] = [
        'id'        => (int) $cp->ID,
        'slug'      => $cp->post_name,
        'title'     => $cp->post_title,
        'status'    => $cp->post_status,
        'seo_title' => trim((string) get_post_meta($cp->ID, '_seo_control_title', true)),
        'seo_desc'  => trim((string) get_post_meta($cp->ID, '_seo_control_meta_description', true)),
    ];
}

// --- 5. SEO Control Settings, Coupons, Shipping ---
$seo_settings = get_option('sitemap_control_settings', []);
$coupons = get_posts(['post_type' => 'shop_coupon', 'post_status' => 'publish', 'posts_per_page' => -1]);
$coupon_codes = array_map(static fn($c) => $c->post_title, $coupons);

$report['catalog'] = [
    'status_counts'     => $status_counts,
    'published_count'   => count($pub_ids),
    'total_variations'  => $total_variations,
    'issue_counts'      => array_map('count', $issues),
    'issues_detail'     => [
        'missing_thumbnail'       => array_slice($issues['missing_thumbnail'], 0, 20),
        'missing_gallery_file'    => array_slice($issues['missing_gallery_file'], 0, 20),
        'zero_or_empty_price'     => array_slice($issues['zero_or_empty_price'], 0, 20),
        'bad_sale_price'          => array_slice($issues['bad_sale_price'], 0, 20),
        'out_of_stock'            => array_slice($issues['out_of_stock'], 0, 20),
        'not_purchasable'         => array_slice($issues['not_purchasable'], 0, 20),
        'variable_no_variations'  => array_slice($issues['variable_no_variations'], 0, 20),
        'variation_missing_price' => array_slice($issues['variation_missing_price'], 0, 20),
        'variation_missing_spec'  => array_slice($issues['variation_missing_spec'], 0, 20),
        'has_uncategorized_term'  => array_slice($issues['has_uncategorized_term'], 0, 20),
        'missing_pa_team'         => array_slice($issues['missing_pa_team'], 0, 20),
        'missing_pa_cut'          => array_slice($issues['missing_pa_cut'], 0, 20),
        'missing_pa_audience'     => array_slice($issues['missing_pa_audience'], 0, 20),
        'missing_pa_edition'      => array_slice($issues['missing_pa_edition'], 0, 20),
        'missing_pa_product_type' => array_slice($issues['missing_pa_product_type'], 0, 20),
        'title_html_entities'     => array_slice($issues['title_html_entities'], 0, 20),
        'excerpt_html_entities'   => array_slice($issues['excerpt_html_entities'], 0, 20),
        'content_html_entities'   => array_slice($issues['content_html_entities'], 0, 20),
        'duplicate_titles'        => array_slice($issues['duplicate_titles'], 0, 20),
        'short_content_lt30'      => array_slice($issues['short_content_lt30'], 0, 20),
        'suspect_leaks'           => array_slice($issues['suspect_leaks'], 0, 20),
        'custom_flag_mismatch'    => array_slice($issues['custom_flag_mismatch'], 0, 20),
        'player_tag_suspect'      => array_slice($issues['player_tag_suspect'], 0, 30),
        'missing_seo_title'       => array_slice($issues['missing_seo_title'], 0, 20),
        'missing_seo_desc'        => array_slice($issues['missing_seo_desc'], 0, 20),
        'dup_seo_titles'          => array_slice($issues['dup_seo_titles'], 0, 20),
        'dup_seo_descs'           => array_slice($issues['dup_seo_descs'], 0, 20),
        'seo_title_too_long_gt68' => array_slice($issues['seo_title_too_long_gt68'], 0, 15),
        'seo_desc_too_short_lt90' => array_slice($issues['seo_desc_too_short_lt90'], 0, 15),
        'seo_desc_too_long_gt170' => array_slice($issues['seo_desc_too_long_gt170'], 0, 15),
        'seo_entities'            => array_slice($issues['seo_entities'], 0, 15),
    ],
];

$report['categories'] = $cat_audit;
$report['tags'] = [
    'total'          => is_array($all_tags) ? count($all_tags) : 0,
    'non_empty'      => $tag_non_empty,
    'single_item'    => $tag_count_1,
    'empty'          => $tag_count_0,
    'top_tags'       => $top_tags,
];
$report['pages']        = $page_audit;
$report['blog_posts']   = $post_audit;
$report['campaigns']    = $camp_audit;
$report['seo_control']  = $seo_settings;
$report['coupons']      = $coupon_codes;

echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
