<?php
/**
 * Homepage template — Pitch Atelier storefront with Campaign Manager 2.0 support.
 *
 * @package JerseySmiths
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

get_header();

$shop_url     = function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : home_url('/shop/');
$wc_url       = js_category_url('world-cup-2026');
$clubs_url    = js_category_url('clubs');
$kids_url     = js_category_url('kids-youth');
$training_url = js_category_url('training-tracksuits');
$custom_url   = js_category_url('custom-jerseys');

$campaign          = function_exists('mutisite_campaign_current') ? mutisite_campaign_current() : null;
$campaign_products = ($campaign && function_exists('mutisite_campaign_products')) ? mutisite_campaign_products($campaign, 8) : [];
$offers            = js_get_store_offers();

$wc_data    = js_get_world_cup_menu_data();
$clubs_data = js_get_clubs_menu_data();
$players    = js_get_featured_players(8);

/**
 * Helper to fetch a small curated slice of products for homepage tabs & hero showcase.
 *
 * @return WC_Product[]
 */
$fetch_products = static function (array $extra_args = [], int $limit = 8): array {
    $args = array_merge([
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => $limit,
        'no_found_rows'  => true,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ], $extra_args);
    $q = new WP_Query($args);
    $items = [];
    if ($q->have_posts()) {
        while ($q->have_posts()) {
            $q->the_post();
            $p = wc_get_product(get_the_ID());
            if ($p instanceof WC_Product) {
                $items[] = $p;
            }
        }
        wp_reset_postdata();
    }
    return $items;
};

// Hero visual showcase products (2 headline jerseys)
$hero_showcase = $fetch_products([
    'tax_query' => [
        [
            'taxonomy' => 'product_cat',
            'field'    => 'slug',
            'terms'    => ['world-cup-2026'],
        ],
    ],
    'meta_query' => [
        [
            'key'     => '_thumbnail_id',
            'compare' => 'EXISTS',
        ],
    ],
], 2);

// Curated sections
$wc_featured = $fetch_products([
    'tax_query' => [['taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => ['world-cup-2026']]],
], 8);
$club_featured = $fetch_products([
    'tax_query' => [['taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => ['clubs']]],
], 8);
$kids_featured = $fetch_products([
    'tax_query' => [['taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => ['kids-youth']]],
], 4);
?>

<!-- 1. Hero Section (Campaign Manager 2.0 aware with Pitch Atelier default fallback) -->
<section class="js-hero">
    <div class="js-container">
        <div class="js-hero__card">
            <div class="js-hero__copy">
                <?php if ($campaign) : ?>
                    <?php if (!empty($campaign['badge'])) : ?>
                        <span class="js-hero__eyebrow"><?php echo esc_html((string) $campaign['badge']); ?></span>
                    <?php endif; ?>
                    <h1 class="js-hero__title"><?php echo esc_html((string) $campaign['title']); ?></h1>
                    <?php if (!empty($campaign['summary'])) : ?>
                        <p class="js-hero__sub"><?php echo esc_html((string) $campaign['summary']); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($campaign['offer_note'])) : ?>
                        <div class="js-hero__offer"><?php echo esc_html((string) $campaign['offer_note']); ?></div>
                    <?php endif; ?>
                    <div class="js-hero__actions">
                        <a class="js-btn js-btn--lime" href="<?php echo esc_url((string) ($campaign['cta_url'] ?: $shop_url)); ?>">
                            <?php echo esc_html((string) ($campaign['cta_label'] ?: __('Shop Featured Drop', 'jerseysmiths'))); ?> →
                        </a>
                        <a class="js-btn js-btn--ghost-light" href="<?php echo esc_url($shop_url); ?>">
                            <?php esc_html_e('Browse All Kits', 'jerseysmiths'); ?>
                        </a>
                    </div>
                <?php else : ?>
                    <span class="js-hero__eyebrow"><?php esc_html_e('2026 WORLD CUP & 26/27 CLUB COLLECTION', 'jerseysmiths'); ?></span>
                    <h1 class="js-hero__title"><?php esc_html_e('Built for Match Day. Every Nation. Every Club.', 'jerseysmiths'); ?></h1>
                    <p class="js-hero__sub">
                        <?php esc_html_e('Discover 2026 World Cup national team jerseys and European club kits in Fan and Player versions, youth full kits, training wear, and custom back printing.', 'jerseysmiths'); ?>
                    </p>
                    <div class="js-hero__actions">
                        <a class="js-btn js-btn--lime" href="<?php echo esc_url($wc_url); ?>"><?php esc_html_e('Shop 2026 World Cup →', 'jerseysmiths'); ?></a>
                        <a class="js-btn js-btn--ghost-light" href="<?php echo esc_url($clubs_url); ?>"><?php esc_html_e('Shop Top Clubs', 'jerseysmiths'); ?></a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="js-hero__visual">
                <?php
                $camp_img = ($campaign && function_exists('mutisite_campaign_hero_image')) ? mutisite_campaign_hero_image($campaign) : null;
                if (!empty($camp_img['url'])) :
                    ?>
                    <div class="js-hero__banner-img">
                        <img src="<?php echo esc_url((string) $camp_img['url']); ?>"
                             alt="<?php echo esc_attr((string) ($camp_img['alt'] ?? $campaign['title'] ?? '')); ?>"
                             loading="eager">
                    </div>
                <?php elseif (!empty($hero_showcase)) : ?>
                    <div class="js-hero__tiles">
                        <?php foreach ($hero_showcase as $hp) : ?>
                            <?php $hid = (int) $hp->get_image_id(); ?>
                            <a class="js-hero__tile" href="<?php echo esc_url((string) get_permalink($hp->get_id())); ?>">
                                <?php if ($hid > 0) : ?>
                                    <?php echo wp_get_attachment_image($hid, 'woocommerce_thumbnail', false, ['loading' => 'eager', 'alt' => $hp->get_name()]); ?>
                                <?php endif; ?>
                                <span class="js-hero__tile-label"><?php echo esc_html(js_first_term_name($hp->get_id(), 'pa_team') ?: $hp->get_name()); ?></span>
                                <span class="js-hero__tile-price"><?php echo wp_kses_post($hp->get_price_html()); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php if (!empty($offers['cards'])) : ?>
    <section class="js-section js-section--tight">
        <div class="js-container">
            <div class="js-offer-banner">
                <div class="js-offer-banner__items">
                    <?php foreach ($offers['cards'] as $offer) : ?>
                        <div class="js-offer-banner__item">
                            <strong><?php echo esc_html((string) ($offer['title'] ?? '')); ?></strong>
                            <span><?php echo esc_html((string) ($offer['detail'] ?? '')); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="js-btn js-btn--pine js-btn--sm" data-js-promo-open>
                    <?php esc_html_e('Promo Codes & Deals →', 'jerseysmiths'); ?>
                </button>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ($campaign && !empty($campaign_products)) : ?>
    <section class="js-section">
        <div class="js-container">
            <div class="js-section-head">
                <h2><?php echo esc_html(sprintf(__('%s — Featured Selection', 'jerseysmiths'), (string) $campaign['title'])); ?></h2>
                <a class="js-text-link" href="<?php echo esc_url((string) ($campaign['cta_url'] ?: $shop_url)); ?>"><?php esc_html_e('View all →', 'jerseysmiths'); ?></a>
            </div>
            <div class="js-product-grid js-product-grid--4">
                <?php foreach ($campaign_products as $cp) : ?>
                    <?php if ($cp instanceof WC_Product) : ?>
                        <?php js_render_product_card($cp); ?>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- 2. Shop by Team (Interactive World Cup / Clubs Tab Switcher) -->
<section class="js-section js-section--surface">
    <div class="js-container">
        <div class="js-section-head js-section-head--tabs">
            <div>
                <h2><?php esc_html_e('Shop by Team', 'jerseysmiths'); ?></h2>
                <p class="js-section-sub"><?php esc_html_e('Jump straight to 24 World Cup nations or 20 global football clubs.', 'jerseysmiths'); ?></p>
            </div>
            <div class="js-tabs" role="tablist" aria-label="<?php esc_attr_e('Team groups', 'jerseysmiths'); ?>">
                <button type="button" class="js-tab is-active" role="tab" aria-selected="true" data-js-tab-target="teams-wc"><?php esc_html_e('2026 World Cup', 'jerseysmiths'); ?></button>
                <button type="button" class="js-tab" role="tab" aria-selected="false" data-js-tab-target="teams-clubs"><?php esc_html_e('Top Clubs', 'jerseysmiths'); ?></button>
            </div>
        </div>

        <div id="teams-wc" class="js-team-grid" data-js-tab-panel>
            <?php foreach (array_slice($wc_data['all'], 0, 12) as $term) : ?>
                <a class="js-team-chip" href="<?php echo esc_url((string) get_term_link($term)); ?>">
                    <span class="js-team-chip__name"><?php echo esc_html($term->name); ?></span>
                    <span class="js-team-chip__count"><?php echo esc_html((string) $term->count); ?> <?php esc_html_e('kits', 'jerseysmiths'); ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <div id="teams-clubs" class="js-team-grid" data-js-tab-panel hidden>
            <?php foreach (array_slice($clubs_data['all_clubs'], 0, 12) as $club) : ?>
                <a class="js-team-chip" href="<?php echo esc_url((string) get_term_link($club)); ?>">
                    <span class="js-team-chip__name"><?php echo esc_html($club->name); ?></span>
                    <span class="js-team-chip__count"><?php echo esc_html((string) $club->count); ?> <?php esc_html_e('kits', 'jerseysmiths'); ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 3. 6-Tile Audience & Style Scenario Grid -->
<section class="js-section">
    <div class="js-container">
        <div class="js-section-head">
            <h2><?php esc_html_e('Shop by Fit & Style', 'jerseysmiths'); ?></h2>
            <a class="js-text-link" href="<?php echo esc_url($shop_url); ?>"><?php esc_html_e('Explore all filters →', 'jerseysmiths'); ?></a>
        </div>
        <div class="js-scenario-grid">
            <a class="js-scenario-card" href="<?php echo esc_url(js_filter_url('audience', 'men')); ?>">
                <span class="js-scenario-card__tag"><?php esc_html_e('Match Day', 'jerseysmiths'); ?></span>
                <strong><?php esc_html_e("Men's Match Jerseys", 'jerseysmiths'); ?></strong>
                <span><?php esc_html_e('Home, away & third shirts S–3XL', 'jerseysmiths'); ?></span>
            </a>
            <a class="js-scenario-card" href="<?php echo esc_url($kids_url); ?>">
                <span class="js-scenario-card__tag"><?php esc_html_e('Youth & Mini', 'jerseysmiths'); ?></span>
                <strong><?php esc_html_e('Kids & Youth Kits', 'jerseysmiths'); ?></strong>
                <span><?php esc_html_e('Top + shorts sets for ages 3–16', 'jerseysmiths'); ?></span>
            </a>
            <a class="js-scenario-card" href="<?php echo esc_url(js_filter_url('audience', 'women')); ?>">
                <span class="js-scenario-card__tag"><?php esc_html_e('Tailored Fit', 'jerseysmiths'); ?></span>
                <strong><?php esc_html_e("Women's Jerseys", 'jerseysmiths'); ?></strong>
                <span><?php esc_html_e('Contoured stadium & match cuts', 'jerseysmiths'); ?></span>
            </a>
            <a class="js-scenario-card js-scenario-card--pine" href="<?php echo esc_url(js_filter_url('cut', 'player-version')); ?>">
                <span class="js-scenario-card__tag"><?php esc_html_e('Match Cut', 'jerseysmiths'); ?></span>
                <strong><?php esc_html_e('Player Version', 'jerseysmiths'); ?></strong>
                <span><?php esc_html_e('Athletic slim fit & breathable knit', 'jerseysmiths'); ?></span>
            </a>
            <a class="js-scenario-card" href="<?php echo esc_url(js_filter_url('sleeve', 'long-sleeve')); ?>">
                <span class="js-scenario-card__tag"><?php esc_html_e('Classic Look', 'jerseysmiths'); ?></span>
                <strong><?php esc_html_e('Long-Sleeve Shirts', 'jerseysmiths'); ?></strong>
                <span><?php esc_html_e('World Cup & European club editions', 'jerseysmiths'); ?></span>
            </a>
            <a class="js-scenario-card js-scenario-card--accent" href="<?php echo esc_url($custom_url); ?>">
                <span class="js-scenario-card__tag"><?php esc_html_e('Personalized', 'jerseysmiths'); ?></span>
                <strong><?php esc_html_e('Custom Name & Number', 'jerseysmiths'); ?></strong>
                <span><?php esc_html_e('Add your own print on the back', 'jerseysmiths'); ?></span>
            </a>
        </div>
    </div>
</section>

<!-- 4. Featured 2026 World Cup Kits -->
<?php if (!empty($wc_featured)) : ?>
    <section class="js-section js-section--surface">
        <div class="js-container">
            <div class="js-section-head">
                <div>
                    <h2><?php esc_html_e('2026 World Cup Spotlight', 'jerseysmiths'); ?></h2>
                    <p class="js-section-sub"><?php esc_html_e('National team home, away, and youth kits ready for North America.', 'jerseysmiths'); ?></p>
                </div>
                <a class="js-text-link" href="<?php echo esc_url($wc_url); ?>"><?php esc_html_e('Shop all World Cup →', 'jerseysmiths'); ?></a>
            </div>
            <div class="js-product-grid js-product-grid--4">
                <?php foreach ($wc_featured as $prod) : ?>
                    <?php js_render_product_card($prod); ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- 5. Shop by Star Player -->
<?php if (!empty($players)) : ?>
    <section class="js-section">
        <div class="js-container">
            <div class="js-section-head">
                <div>
                    <h2><?php esc_html_e('Shop by Star Player', 'jerseysmiths'); ?></h2>
                    <p class="js-section-sub"><?php esc_html_e('Preprinted club and international shirts featuring top match-winners.', 'jerseysmiths'); ?></p>
                </div>
                <a class="js-text-link" href="<?php echo esc_url($shop_url); ?>"><?php esc_html_e('Browse all players →', 'jerseysmiths'); ?></a>
            </div>
            <div class="js-player-strip">
                <?php foreach ($players as $pl) : ?>
                    <a class="js-player-pill" href="<?php echo esc_url(js_filter_url('player', $pl->slug)); ?>">
                        <strong><?php echo esc_html($pl->name); ?></strong>
                        <span><?php echo esc_html((string) $pl->count); ?> <?php esc_html_e('shirts', 'jerseysmiths'); ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- 6. Featured Club Kits -->
<?php if (!empty($club_featured)) : ?>
    <section class="js-section js-section--surface">
        <div class="js-container">
            <div class="js-section-head">
                <div>
                    <h2><?php esc_html_e('25/26 & 26/27 Club Drops', 'jerseysmiths'); ?></h2>
                    <p class="js-section-sub"><?php esc_html_e('Premier League, La Liga, Bundesliga, Serie A, Ligue 1, and MLS.', 'jerseysmiths'); ?></p>
                </div>
                <a class="js-text-link" href="<?php echo esc_url($clubs_url); ?>"><?php esc_html_e('Shop all Clubs →', 'jerseysmiths'); ?></a>
            </div>
            <div class="js-product-grid js-product-grid--4">
                <?php foreach ($club_featured as $prod) : ?>
                    <?php js_render_product_card($prod); ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- 7. Fan Version vs Player Version Guide Strip -->
<section class="js-section">
    <div class="js-container">
        <div class="js-compare-banner">
            <div class="js-compare-banner__intro">
                <span class="js-badge js-badge--lime"><?php esc_html_e('BUYER GUIDE', 'jerseysmiths'); ?></span>
                <h2><?php esc_html_e('Fan Version vs. Player Version — Which Cut Fits You?', 'jerseysmiths'); ?></h2>
                <p><?php esc_html_e('Every match jersey at JerseySmiths is clearly labeled so you pick the exact fit you expect.', 'jerseysmiths'); ?></p>
            </div>
            <div class="js-compare-banner__cols">
                <div class="js-compare-card">
                    <h3><?php esc_html_e('Fan Version (Stadium)', 'jerseysmiths'); ?></h3>
                    <p><?php esc_html_e('Relaxed everyday cut that fits true to size, with stitched crests and durable breathable polyester for stands or street wear.', 'jerseysmiths'); ?></p>
                    <a class="js-text-link js-text-link--light" href="<?php echo esc_url(js_filter_url('cut', 'fan-version')); ?>"><?php esc_html_e('Browse Fan Version →', 'jerseysmiths'); ?></a>
                </div>
                <div class="js-compare-card">
                    <h3><?php esc_html_e('Player Version (Authentic)', 'jerseysmiths'); ?></h3>
                    <p><?php esc_html_e('Slim athletic match cut with lightweight engineered mesh and heat-applied badges. Size up 1 size for a looser drape.', 'jerseysmiths'); ?></p>
                    <a class="js-text-link js-text-link--light" href="<?php echo esc_url(js_filter_url('cut', 'player-version')); ?>"><?php esc_html_e('Browse Player Version →', 'jerseysmiths'); ?></a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 8. Kids & Youth Spotlight -->
<?php if (!empty($kids_featured)) : ?>
    <section class="js-section js-section--surface">
        <div class="js-container">
            <div class="js-section-head">
                <div>
                    <h2><?php esc_html_e('Kids & Youth Full Kits', 'jerseysmiths'); ?></h2>
                    <p class="js-section-sub"><?php esc_html_e('Easy age-based sizing from 3–4Y through 14–16Y.', 'jerseysmiths'); ?></p>
                </div>
                <a class="js-text-link" href="<?php echo esc_url($kids_url); ?>"><?php esc_html_e('Shop all Kids Kits →', 'jerseysmiths'); ?></a>
            </div>
            <div class="js-product-grid js-product-grid--4">
                <?php foreach ($kids_featured as $prod) : ?>
                    <?php js_render_product_card($prod); ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php
get_footer();
