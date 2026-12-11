<?php
/**
 * Bottom SEO guide & internal links (top players + division sibling teams)
 * rendered on NBA team product_cat archive pages.
 *
 * @package HoopGrid
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Fetch cached top players, editions, and division-sibling teams for an NBA team category.
 */
function hoopgrid_get_team_seo_data(WP_Term $term): array {
    $cache_key = 'team_seo_' . (int) $term->term_id;
    $cached    = wp_cache_get($cache_key, 'hoopgrid_team_seo');
    if (is_array($cached)) {
        return $cached;
    }

    global $wpdb;
    $team_tt_id = (int) $term->term_taxonomy_id;

    // Top 8 players actually present in this team's published jerseys.
    $player_rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT t.term_id, t.name, t.slug, COUNT(DISTINCT p.ID) AS cnt
             FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->term_relationships} tr_cat
               ON p.ID = tr_cat.object_id AND tr_cat.term_taxonomy_id = %d
             INNER JOIN {$wpdb->term_relationships} tr_pl
               ON p.ID = tr_pl.object_id
             INNER JOIN {$wpdb->term_taxonomy} tt_pl
               ON tr_pl.term_taxonomy_id = tt_pl.term_taxonomy_id AND tt_pl.taxonomy = 'pa_player'
             INNER JOIN {$wpdb->terms} t
               ON tt_pl.term_id = t.term_id
             WHERE p.post_type = 'product' AND p.post_status = 'publish'
             GROUP BY t.term_id, t.name, t.slug
             ORDER BY cnt DESC, t.name ASC
             LIMIT 8",
            $team_tt_id
        ),
        ARRAY_A
    );

    $players = [];
    if (is_array($player_rows)) {
        foreach ($player_rows as $r) {
            $players[] = [
                'name'  => (string) $r['name'],
                'slug'  => (string) $r['slug'],
                'count' => (int) $r['cnt'],
            ];
        }
    }

    // Editions present in this team's catalog.
    $edition_names = $wpdb->get_col(
        $wpdb->prepare(
            "SELECT DISTINCT t.name
             FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->term_relationships} tr_cat
               ON p.ID = tr_cat.object_id AND tr_cat.term_taxonomy_id = %d
             INNER JOIN {$wpdb->term_relationships} tr_ed
               ON p.ID = tr_ed.object_id
             INNER JOIN {$wpdb->term_taxonomy} tt_ed
               ON tr_ed.term_taxonomy_id = tt_ed.term_taxonomy_id AND tt_ed.taxonomy = 'pa_edition'
             INNER JOIN {$wpdb->terms} t
               ON tt_ed.term_id = t.term_id
             WHERE p.post_type = 'product' AND p.post_status = 'publish'
             ORDER BY t.name ASC
             LIMIT 6",
            $team_tt_id
        )
    );

    // Division & sibling teams.
    $division_name = '';
    $siblings      = [];
    if ((int) $term->parent > 0) {
        $parent = get_term((int) $term->parent, 'product_cat');
        if ($parent instanceof WP_Term && !is_wp_error($parent)) {
            $division_name = $parent->name;
            $sib_terms     = get_terms([
                'taxonomy'   => 'product_cat',
                'parent'     => (int) $parent->term_id,
                'exclude'    => [(int) $term->term_id],
                'hide_empty' => true,
                'orderby'    => 'name',
                'order'      => 'ASC',
            ]);
            if (is_array($sib_terms)) {
                foreach ($sib_terms as $st) {
                    $link = get_term_link($st);
                    if (!is_wp_error($link)) {
                        $siblings[] = [
                            'name'  => $st->name,
                            'count' => (int) $st->count,
                            'url'   => (string) $link,
                        ];
                    }
                }
            }
        }
    }

    $data = [
        'players'       => $players,
        'editions'      => is_array($edition_names) ? $edition_names : [],
        'division_name' => $division_name,
        'siblings'      => $siblings,
    ];

    wp_cache_set($cache_key, $data, 'hoopgrid_team_seo', 3600);
    return $data;
}

/**
 * On NBA team category pages, move any WP Admin Category Description into our bottom SEO block
 * (Admin First, Code Fallback) so it never renders twice or pushes products down.
 */
add_action('wp', static function (): void {
    if (!function_exists('is_product_category') || !is_product_category()) {
        return;
    }
    $term = get_queried_object();
    if (!$term instanceof WP_Term || (int) $term->parent === 0) {
        return;
    }
    $parent = get_term((int) $term->parent, 'product_cat');
    $division_slugs = ['atlantic', 'central', 'southeast', 'northwest', 'pacific', 'southwest'];
    if ($parent instanceof WP_Term && in_array($parent->slug, $division_slugs, true)) {
        remove_action('woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10);
    }
});

/**
 * Render the bottom SEO block on NBA team product_cat archives (Admin Description First, Dynamic Fallback).
 */
function hoopgrid_render_team_seo_footer(): void {
    if (!function_exists('is_product_category') || !is_product_category()) {
        return;
    }
    $term = get_queried_object();
    if (!$term instanceof WP_Term || (int) $term->parent === 0) {
        return;
    }

    $division_slugs = ['atlantic', 'central', 'southeast', 'northwest', 'pacific', 'southwest'];
    $parent         = get_term((int) $term->parent, 'product_cat');
    if (!$parent instanceof WP_Term || !in_array($parent->slug, $division_slugs, true)) {
        return;
    }

    $data          = hoopgrid_get_team_seo_data($term);
    $team_name     = $term->name;
    $team_count    = (int) $term->count;
    $division_name = $data['division_name'] ?: $parent->name;
    $editions      = $data['editions'];
    $editions_text = !empty($editions)
        ? implode(', ', array_slice($editions, 0, 4))
        : 'Icon, Statement, City Edition, and Hardwood Classics';

    $cfg = function_exists('hoopgrid_get_store_settings') ? hoopgrid_get_store_settings() : [
        'free_shipping_label' => '',
        'promo_summary'       => '',
        'return_days'         => 30,
        'guarantee_days'      => 365,
    ];

    $site_name   = trim((string) get_bloginfo('name')) ?: 'hoopvero';
    $custom_term = get_term_by('slug', 'custom-jerseys', 'product_cat');
    $custom_url  = ($custom_term && !is_wp_error($custom_term)) ? (string) get_term_link($custom_term) : home_url('/shop/');
    $size_page   = get_page_by_path('size-guide');
    $size_url    = ($size_page && $size_page->post_status === 'publish') ? (string) get_permalink($size_page) : home_url('/size-guide/');
    $team_url    = (string) get_term_link($term);
    $admin_desc  = trim((string) term_description($term->term_id, 'product_cat'));
    ?>
    <section class="hg-team-seo" aria-label="<?php echo esc_attr(sprintf(__('About %s Jerseys', 'hoopgrid'), $team_name)); ?>">
        <div class="hg-team-seo__head">
            <span class="hg-eyebrow"><?php echo esc_html(sprintf(__('%s DIVISION COLLECTION', 'hoopgrid'), strtoupper($division_name))); ?></span>
            <h2 class="hg-team-seo__title"><?php echo esc_html(sprintf(__('Shop %s NBA Jerseys', 'hoopgrid'), $team_name)); ?></h2>
        </div>

        <?php if ($admin_desc !== '') : ?>
            <div class="hg-team-seo__intro"><?php echo wp_kses_post($admin_desc); ?></div>
        <?php else : ?>
            <p class="hg-team-seo__intro">
                <?php
                echo esc_html(
                    sprintf(
                        'Browse %d+ %s basketball jerseys at %s across %s styles. Compare athletic-fit Swingman, lightweight Fast Break, and classic Replica cuts for Men, Women, and Youth — or filter by player, colorway, and price above.',
                        $team_count,
                        $team_name,
                        $site_name,
                        $editions_text
                    )
                );
                ?>
            </p>
        <?php endif; ?>

        <?php if (!empty($data['players'])) : ?>
            <div class="hg-team-seo__group">
                <h3 class="hg-team-seo__sub"><?php echo esc_html(sprintf(__('Popular %s Players', 'hoopgrid'), $team_name)); ?></h3>
                <div class="hg-team-seo__chips">
                    <?php foreach ($data['players'] as $pl) : ?>
                        <?php $pl_url = add_query_arg(['hg_player' => [$pl['slug']]], $team_url); ?>
                        <a class="hg-team-seo__chip" href="<?php echo esc_url($pl_url); ?>">
                            <span><?php echo esc_html($pl['name']); ?></span>
                            <span class="hg-count"><?php echo esc_html((string) $pl['count']); ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <details class="hg-team-seo__more">
            <summary><?php echo esc_html(sprintf(__('Read more about %s cuts, sizing & customization', 'hoopgrid'), $team_name)); ?></summary>
            <div class="hg-team-seo__body">
                <p>
                    <?php
                    echo esc_html(
                        sprintf(
                            'Every %s jersey listing at %s includes interactive colorway swatches, front-and-back views, and an on-page Size Calculator to help you pick the right fit.',
                            $team_name,
                            $site_name
                        )
                    );
                    ?>
                    <?php esc_html_e('Check full chest and length measurements anytime in our', 'hoopgrid'); ?>
                    <a href="<?php echo esc_url($size_url); ?>"><?php esc_html_e('NBA Jersey Size Guide', 'hoopgrid'); ?></a>.
                </p>
                <p>
                    <?php esc_html_e('Want your own name and number on the back?', 'hoopgrid'); ?>
                    <a href="<?php echo esc_url($custom_url); ?>"><?php esc_html_e('Explore Custom NBA Jerseys', 'hoopgrid'); ?></a>
                    <?php
                    $perks = [];
                    if (!empty($cfg['free_shipping_label'])) {
                        $perks[] = $cfg['free_shipping_label'];
                    }
                    if (!empty($cfg['promo_summary'])) {
                        $perks[] = sprintf('automatic %s volume savings', $cfg['promo_summary']);
                    }
                    $perks[] = sprintf('%d-day returns and a %d-day quality guarantee', (int) $cfg['return_days'], (int) $cfg['guarantee_days']);
                    echo esc_html('with live back-of-jersey preview. Enjoy ' . implode(', ', $perks) . '.');
                    ?>
                </p>
            </div>
        </details>

        <?php if (!empty($data['siblings'])) : ?>
            <div class="hg-team-seo__group hg-team-seo__siblings">
                <h3 class="hg-team-seo__sub"><?php echo esc_html(sprintf(__('More %s Division Teams', 'hoopgrid'), $division_name)); ?></h3>
                <div class="hg-team-seo__chips">
                    <?php foreach ($data['siblings'] as $sib) : ?>
                        <a class="hg-team-seo__chip" href="<?php echo esc_url($sib['url']); ?>">
                            <span><?php echo esc_html($sib['name']); ?></span>
                            <span class="hg-count"><?php echo esc_html((string) $sib['count']); ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
    <?php
}
