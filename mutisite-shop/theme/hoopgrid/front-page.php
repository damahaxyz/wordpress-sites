<?php
/**
 * Pro Sport Flagship Homepage (Plan A).
 *
 * @package HoopGrid
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

$shop_url       = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
$custom_term    = taxonomy_exists('product_cat') ? get_term_by('slug', 'custom-jerseys', 'product_cat') : false;
$custom_url     = ($custom_term && !is_wp_error($custom_term)) ? get_term_link($custom_term) : $shop_url;
$top_players    = hoopgrid_get_top_players(12);
$player_thumbs  = function_exists('hoopgrid_get_player_thumb_map') ? hoopgrid_get_player_thumb_map($top_players) : [];
$divisions      = hoopgrid_get_division_tree();
$hero_store_cfg = function_exists('hoopgrid_get_store_settings') ? hoopgrid_get_store_settings() : [
    'free_shipping_mode'   => 'none',
    'free_shipping_label'  => '',
    'free_shipping_detail' => '',
    'promo_summary'        => '',
    'return_days'          => 30,
    'guarantee_days'       => 365,
];

$hero_base_uri = get_template_directory_uri() . '/assets/hero/';
$catalog_cnt   = function_exists('hoopgrid_get_catalog_counts') ? hoopgrid_get_catalog_counts() : [
    'products_label' => '1,600+',
    'custom_label'   => '300+',
    'players_label'  => '200+',
];
$hero_slides   = [];

// If an active Campaign Manager 2.0 campaign exists, prepend it as Slide 1.
$active_campaign = function_exists('mutisite_campaign_current') ? mutisite_campaign_current() : null;
if (is_array($active_campaign) && !empty($active_campaign['title'])) {
    $camp_img = !empty($active_campaign['image']['url'])
        ? (string) $active_campaign['image']['url']
        : $hero_base_uri . 'hero-flagship.webp';
    $hero_slides[] = [
        'badge'          => (string) ($active_campaign['badge'] ?: __('LIMITED EVENT', 'hoopgrid')),
        'title'          => (string) $active_campaign['title'],
        'lead'           => (string) ($active_campaign['summary'] ?: ''),
        'offer_note'     => (string) ($active_campaign['offer_note'] ?: ''),
        'primary_label'  => (string) ($active_campaign['cta_label'] ?: __('Explore Event →', 'hoopgrid')),
        'primary_url'    => (string) ($active_campaign['cta_url'] ?: $shop_url),
        'secondary_label'=> __('Shop All Jerseys', 'hoopgrid'),
        'secondary_url'  => $shop_url,
        'image'          => $camp_img,
        'image_alt'      => (string) ($active_campaign['image']['alt'] ?? $active_campaign['title']),
    ];
}

$hero_slides[] = [
    'badge'           => __('NBA PRO JERSEY FLAGSHIP', 'hoopgrid'),
    'title'           => __('Find Your Player. Own the Colorway.', 'hoopgrid'),
    'lead'            => sprintf(__('Explore %s NBA jerseys across all 30 teams. Filter instantly by star player, colorway, Swingman & Fast Break cut, and price.', 'hoopgrid'), $catalog_cnt['products_label']),
    'offer_note'      => !empty($hero_store_cfg['promo_summary']) ? $hero_store_cfg['promo_summary'] . ' · ' . __('Auto-Applied at Cart', 'hoopgrid') : '',
    'primary_label'   => __('Shop All Jerseys →', 'hoopgrid'),
    'primary_url'     => $shop_url,
    'secondary_label' => __('Custom Jerseys', 'hoopgrid'),
    'secondary_url'   => $custom_url,
    'image'           => $hero_base_uri . 'hero-flagship.webp',
    'image_alt'       => __('HoopVero NBA basketball jerseys collection on court rack', 'hoopgrid'),
];

$hero_slides[] = [
    'badge'           => __('LIVE BACK-OF-JERSEY PREVIEW', 'hoopgrid'),
    'title'           => __('Custom Name & Number. Built for You.', 'hoopgrid'),
    'lead'            => sprintf(__('Personalize %s team styles with your own uppercase name and number (0–99) — preview the back of your jersey live before checkout.', 'hoopgrid'), $catalog_cnt['custom_label']),
    'offer_note'      => sprintf(__('Backed by our %d-Day Quality Guarantee — including personalized jerseys', 'hoopgrid'), (int) $hero_store_cfg['guarantee_days']),
    'primary_label'   => __('Start Customizing →', 'hoopgrid'),
    'primary_url'     => $custom_url,
    'secondary_label' => __('Size Guide', 'hoopgrid'),
    'secondary_url'   => home_url('/size-guide/'),
    'image'           => $hero_base_uri . 'hero-custom.webp',
    'image_alt'       => __('Custom stitched basketball jersey back view with name and number', 'hoopgrid'),
];

$hero_slides[] = [
    'badge'           => __('CITY EDITION & THROWBACKS', 'hoopgrid'),
    'title'           => __('Iconic Editions. Hardwood Classics.', 'hoopgrid'),
    'lead'            => __('From current-season City Editions to timeless retro Hardwood Classics in breathable Swingman and lightweight Fast Break cuts.', 'hoopgrid'),
    'offer_note'      => !empty($hero_store_cfg['free_shipping_label']) ? $hero_store_cfg['free_shipping_label'] . ' · ' . __('Men, Women & Youth Sizes', 'hoopgrid') : __('Men, Women & Youth Sizes', 'hoopgrid'),
    'primary_label'   => __('Explore Classics →', 'hoopgrid'),
    'primary_url'     => hoopgrid_filter_url('edition', 'hardwood-classics'),
    'secondary_label' => __('City Edition', 'hoopgrid'),
    'secondary_url'   => hoopgrid_filter_url('edition', 'city-edition'),
    'image'           => $hero_base_uri . 'hero-classics.webp',
    'image_alt'       => __('Retro throwback and City Edition basketball jerseys display', 'hoopgrid'),
];

$shipping_page = get_page_by_path('shipping-delivery');
$shipping_url  = ($shipping_page && $shipping_page->post_status === 'publish') ? get_permalink($shipping_page) : home_url('/shipping-delivery/');
$returns_page  = get_page_by_path('returns-refunds');
$returns_url   = ($returns_page && $returns_page->post_status === 'publish') ? get_permalink($returns_page) : home_url('/returns-refunds/');
$track_page_h  = get_page_by_path('track-order');
$track_url_h   = ($track_page_h && $track_page_h->post_status === 'publish') ? get_permalink($track_page_h) : home_url('/track-order/');
?>

<section class="hg-hero-stage" aria-label="<?php esc_attr_e('Featured Promotions', 'hoopgrid'); ?>">
    <div class="hg-container">
        <div class="hg-hero-carousel" data-hg-hero-carousel data-interval="6000">
            <div class="hg-hero-slides">
                <?php foreach ($hero_slides as $idx => $slide) : ?>
                    <article class="hg-hero-slide<?php echo $idx === 0 ? ' is-active' : ''; ?>"
                             data-hg-slide="<?php echo (int) $idx; ?>"
                             aria-hidden="<?php echo $idx === 0 ? 'false' : 'true'; ?>">
                        <div class="hg-hero-slide__copy">
                            <span class="hg-hero-slide__badge"><?php echo esc_html($slide['badge']); ?></span>
                            <?php if ($idx === 0) : ?>
                                <h1 class="hg-hero-slide__title"><?php echo esc_html($slide['title']); ?></h1>
                            <?php else : ?>
                                <h2 class="hg-hero-slide__title"><?php echo esc_html($slide['title']); ?></h2>
                            <?php endif; ?>
                            <p class="hg-hero-slide__lead"><?php echo esc_html($slide['lead']); ?></p>
                            <?php if (!empty($slide['offer_note'])) : ?>
                                <div class="hg-hero-slide__offer"><?php echo esc_html($slide['offer_note']); ?></div>
                            <?php endif; ?>
                            <div class="hg-hero-slide__ctas">
                                <a class="hg-btn hg-btn--accent" href="<?php echo esc_url($slide['primary_url']); ?>"><?php echo esc_html($slide['primary_label']); ?></a>
                                <?php if (!empty($slide['secondary_label']) && !empty($slide['secondary_url'])) : ?>
                                    <a class="hg-hero-slide__link" href="<?php echo esc_url($slide['secondary_url']); ?>"><?php echo esc_html($slide['secondary_label']); ?></a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="hg-hero-slide__media">
                            <img src="<?php echo esc_url($slide['image']); ?>"
                                 alt="<?php echo esc_attr($slide['image_alt']); ?>"
                                 loading="<?php echo $idx === 0 ? 'eager' : 'lazy'; ?>"
                                 <?php echo $idx === 0 ? 'fetchpriority="high"' : ''; ?>
                                 decoding="async">
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if (count($hero_slides) > 1) : ?>
                <div class="hg-hero-controls" role="group" aria-label="<?php esc_attr_e('Banner navigation', 'hoopgrid'); ?>">
                    <button type="button" class="hg-hero-ctrl" data-hg-hero-prev aria-label="<?php esc_attr_e('Previous slide', 'hoopgrid'); ?>">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    </button>
                    <div class="hg-hero-dots" role="tablist" aria-label="<?php esc_attr_e('Choose a slide', 'hoopgrid'); ?>">
                        <?php foreach ($hero_slides as $idx => $slide) : ?>
                            <button type="button"
                                    class="hg-hero-dot<?php echo $idx === 0 ? ' is-active' : ''; ?>"
                                    role="tab"
                                    aria-selected="<?php echo $idx === 0 ? 'true' : 'false'; ?>"
                                    aria-label="<?php echo esc_attr(sprintf(__('Slide %d: %s', 'hoopgrid'), $idx + 1, $slide['title'])); ?>"
                                    data-hg-hero-dot="<?php echo (int) $idx; ?>"></button>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="hg-hero-ctrl" data-hg-hero-next aria-label="<?php esc_attr_e('Next slide', 'hoopgrid'); ?>">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                    </button>
                    <button type="button" class="hg-hero-ctrl" data-hg-hero-toggle aria-pressed="false" aria-label="<?php esc_attr_e('Pause carousel', 'hoopgrid'); ?>">
                        <svg class="hg-icon-pause" width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="4" width="4" height="16" rx="1"/><rect x="14" y="4" width="4" height="16" rx="1"/></svg>
                        <svg class="hg-icon-play" width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" hidden><polygon points="6,4 20,12 6,20"/></svg>
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <div class="hg-trust-strip" aria-label="<?php esc_attr_e('Shopping guarantees', 'hoopgrid'); ?>">
            <a class="hg-trust-card" href="<?php echo esc_url($returns_url); ?>">
                <span class="hg-trust-card__icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                </span>
                <div class="hg-trust-card__body">
                    <strong><?php echo esc_html(sprintf(__('%d-Day Returns', 'hoopgrid'), (int) $hero_store_cfg['return_days'])); ?></strong>
                    <p><?php echo esc_html(sprintf(__('Request a return or size exchange on eligible unworn jerseys within %d days of delivery.', 'hoopgrid'), (int) $hero_store_cfg['return_days'])); ?></p>
                    <span class="hg-trust-card__link"><?php esc_html_e('Return eligibility →', 'hoopgrid'); ?></span>
                </div>
            </a>

            <a class="hg-trust-card" href="<?php echo esc_url($returns_url); ?>">
                <span class="hg-trust-card__icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                </span>
                <div class="hg-trust-card__body">
                    <strong><?php echo esc_html(sprintf(__('%d-Day Quality Guarantee', 'hoopgrid'), (int) $hero_store_cfg['guarantee_days'])); ?></strong>
                    <p><?php esc_html_e('Limited coverage for fabric, stitching, or graphic defects—including on personalized jerseys.', 'hoopgrid'); ?></p>
                    <span class="hg-trust-card__link"><?php esc_html_e('Warranty coverage →', 'hoopgrid'); ?></span>
                </div>
            </a>

            <a class="hg-trust-card" href="<?php echo esc_url($shipping_url); ?>">
                <span class="hg-trust-card__icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                </span>
                <div class="hg-trust-card__body">
                    <strong><?php echo esc_html(!empty($hero_store_cfg['free_shipping_label']) ? $hero_store_cfg['free_shipping_label'] : __('Tracked Express Delivery', 'hoopgrid')); ?></strong>
                    <p><?php esc_html_e('Tracked worldwide shipping with email dispatch updates and real-time order status lookup.', 'hoopgrid'); ?></p>
                    <span class="hg-trust-card__link"><?php esc_html_e('Shipping & delivery →', 'hoopgrid'); ?></span>
                </div>
            </a>

            <a class="hg-trust-card" href="<?php echo esc_url($track_url_h); ?>">
                <span class="hg-trust-card__icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                </span>
                <div class="hg-trust-card__body">
                    <strong><?php esc_html_e('Secure Checkout', 'hoopgrid'); ?></strong>
                    <p><?php esc_html_e('SSL-encrypted checkout through trusted payment providers with instant order confirmation.', 'hoopgrid'); ?></p>
                    <span class="hg-trust-card__link"><?php esc_html_e('Track your order →', 'hoopgrid'); ?></span>
                </div>
            </a>
        </div>
    </div>
</section>

<?php if (!empty($top_players)) : ?>
<section class="hg-section hg-players-strip">
    <div class="hg-container">
        <div class="hg-section__head">
            <div>
                <span class="hg-eyebrow"><?php esc_html_e('SHOP BY STAR', 'hoopgrid'); ?></span>
                <h2 class="hg-section__title"><?php esc_html_e('Top Players', 'hoopgrid'); ?></h2>
            </div>
            <a class="hg-section__link" href="<?php echo esc_url($shop_url); ?>"><?php echo esc_html(sprintf(__('All %s Players →', 'hoopgrid'), $catalog_cnt['players_label'])); ?></a>
        </div>
        <div class="hg-player-cards">
            <?php foreach ($top_players as $pl) :
                $thumb = $player_thumbs[(int) $pl->term_id] ?? '';
                ?>
                <a class="hg-player-card" href="<?php echo esc_url(hoopgrid_filter_url('player', $pl->slug)); ?>">
                    <span class="hg-player-card__thumb">
                        <?php if ($thumb !== '') : ?>
                            <img src="<?php echo esc_url($thumb); ?>" alt="<?php echo esc_attr($pl->name . ' Jersey'); ?>" loading="lazy" decoding="async" width="72" height="72">
                        <?php else : ?>
                            <span class="hg-player-card__fallback" aria-hidden="true"><?php echo esc_html(strtoupper(mb_substr($pl->name, 0, 2))); ?></span>
                        <?php endif; ?>
                    </span>
                    <span class="hg-player-card__info">
                        <span class="hg-player-card__name"><?php echo esc_html($pl->name); ?></span>
                        <span class="hg-player-card__count"><?php echo esc_html(sprintf(__('%d Jerseys', 'hoopgrid'), (int) $pl->count)); ?></span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="hg-colorway-bar">
            <span class="hg-colorway-bar__label"><?php esc_html_e('Quick Filter by Colorway:', 'hoopgrid'); ?></span>
            <div class="hg-colorway-bar__list">
                <?php
                $quick_colors = [
                    'black'  => ['Black', '#111827'],
                    'white'  => ['White', '#F8FAFC'],
                    'blue'   => ['Blue', '#1D4ED8'],
                    'red'    => ['Red', '#DC2626'],
                    'purple' => ['Purple', '#6D28D9'],
                    'green'  => ['Green', '#15803D'],
                    'yellow' => ['Gold', '#EAB308'],
                    'teal'   => ['Teal', '#0D9488'],
                ];
                foreach ($quick_colors as $slug => [$label, $hex]) :
                    ?>
                    <a class="hg-colorway-chip" href="<?php echo esc_url(hoopgrid_filter_url('color_family', $slug)); ?>">
                        <span class="hg-swatch-dot" style="background-color: <?php echo esc_attr($hex); ?>;"></span>
                        <span><?php echo esc_html($label); ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="hg-section hg-cuts">
    <div class="hg-container hg-cuts__grid">
        <a class="hg-cut-card" href="<?php echo esc_url(hoopgrid_filter_url('cut', 'swingman')); ?>">
            <span class="hg-eyebrow"><?php esc_html_e('ATHLETIC TAILORED FIT', 'hoopgrid'); ?></span>
            <h3><?php esc_html_e('Swingman Jerseys', 'hoopgrid'); ?></h3>
            <p><?php esc_html_e('Double-knit breathable mesh with heat-applied twill name & numbers. Built for game day.', 'hoopgrid'); ?></p>
            <span class="hg-cut-card__cta"><?php esc_html_e('Explore Swingman →', 'hoopgrid'); ?></span>
        </a>
        <a class="hg-cut-card" href="<?php echo esc_url(hoopgrid_filter_url('cut', 'fast-break')); ?>">
            <span class="hg-eyebrow"><?php esc_html_e('LIGHTWEIGHT EVERYDAY DRAPE', 'hoopgrid'); ?></span>
            <h3><?php esc_html_e('Fast Break Jerseys', 'hoopgrid'); ?></h3>
            <p><?php esc_html_e('Streamlined FanFit cut in soft, lightweight polyester for effortless everyday wear.', 'hoopgrid'); ?></p>
            <span class="hg-cut-card__cta"><?php esc_html_e('Explore Fast Break →', 'hoopgrid'); ?></span>
        </a>
        <a class="hg-cut-card hg-cut-card--accent" href="<?php echo esc_url($custom_url); ?>">
            <span class="hg-eyebrow"><?php esc_html_e('LIVE BACK PREVIEW', 'hoopgrid'); ?></span>
            <h3><?php esc_html_e('Custom Name & Number', 'hoopgrid'); ?></h3>
            <p><?php esc_html_e('Type your name and number and see it previewed live on the back of your team jersey.', 'hoopgrid'); ?></p>
            <span class="hg-cut-card__cta"><?php esc_html_e('Start Customizing →', 'hoopgrid'); ?></span>
        </a>
    </div>
</section>

<?php if (function_exists('wc_get_products')) : ?>
<?php
$showcase_tabs = [
    'trending' => [
        'label'    => __('Trending', 'hoopgrid'),
        'cta_text' => __('View All Jerseys →', 'hoopgrid'),
        'cta_url'  => $shop_url,
        'ids'      => hoopgrid_get_showcase_product_ids('trending', 8),
    ],
    'city-edition' => [
        'label'    => __('City Edition', 'hoopgrid'),
        'cta_text' => __('View All City Edition →', 'hoopgrid'),
        'cta_url'  => hoopgrid_filter_url('edition', 'city-edition'),
        'ids'      => hoopgrid_get_showcase_product_ids('city-edition', 8),
    ],
    'hardwood-classics' => [
        'label'    => __('Hardwood Classics', 'hoopgrid'),
        'cta_text' => __('View All Classics →', 'hoopgrid'),
        'cta_url'  => hoopgrid_filter_url('edition', 'hardwood-classics'),
        'ids'      => hoopgrid_get_showcase_product_ids('hardwood-classics', 8),
    ],
    'youth' => [
        'label'    => __('Youth', 'hoopgrid'),
        'cta_text' => __('View All Youth →', 'hoopgrid'),
        'cta_url'  => hoopgrid_filter_url('audience', 'youth'),
        'ids'      => hoopgrid_get_showcase_product_ids('youth', 8),
    ],
];
?>
<section class="hg-section hg-showcase" data-hg-showcase-tabs>
    <div class="hg-container">
        <div class="hg-section__head">
            <div>
                <span class="hg-eyebrow"><?php esc_html_e('FEATURED ROTATION', 'hoopgrid'); ?></span>
                <h2 class="hg-section__title"><?php esc_html_e('Shop by Collection', 'hoopgrid'); ?></h2>
            </div>
            <a class="hg-section__link" data-hg-showcase-cta href="<?php echo esc_url($shop_url); ?>"><?php esc_html_e('View All Jerseys →', 'hoopgrid'); ?></a>
        </div>

        <div class="hg-faq-tabs hg-showcase-tabs" role="tablist" aria-label="<?php esc_attr_e('Featured Collections', 'hoopgrid'); ?>">
            <?php $first = true; foreach ($showcase_tabs as $key => $tab) : ?>
                <?php if (empty($tab['ids'])) { continue; } ?>
                <button type="button"
                        class="hg-faq-tab<?php echo $first ? ' is-active' : ''; ?>"
                        role="tab"
                        aria-selected="<?php echo $first ? 'true' : 'false'; ?>"
                        data-hg-showcase-tab="<?php echo esc_attr($key); ?>"
                        data-cta-url="<?php echo esc_url($tab['cta_url']); ?>"
                        data-cta-text="<?php echo esc_attr($tab['cta_text']); ?>">
                    <?php echo esc_html($tab['label']); ?>
                </button>
                <?php $first = false; ?>
            <?php endforeach; ?>
        </div>

        <?php $first = true; foreach ($showcase_tabs as $key => $tab) : ?>
            <?php if (empty($tab['ids'])) { continue; } ?>
            <div class="hg-showcase-panel" role="tabpanel" data-hg-showcase-panel="<?php echo esc_attr($key); ?>"<?php echo $first ? '' : ' hidden'; ?>>
                <?php hoopgrid_render_product_grid_by_ids($tab['ids'], 4); ?>
            </div>
            <?php $first = false; ?>
        <?php endforeach; ?>
    </div>
</section>

<?php
$custom_ids = hoopgrid_get_showcase_product_ids('custom', 3);
$store_cfg  = function_exists('hoopgrid_get_store_settings') ? hoopgrid_get_store_settings() : [
    'free_shipping_mode'  => 'none',
    'free_min_str'        => '',
    'free_shipping_label' => '',
    'flat_cost_str'       => '',
    'promo_summary'       => '',
    'return_days'         => 30,
    'guarantee_days'      => 365,
    'support_email'       => '',
];
?>
<section class="hg-section hg-custom-spotlight-wrap">
    <div class="hg-container">
        <div class="hg-custom-spotlight">
            <div class="hg-custom-spotlight__copy">
                <span class="hg-eyebrow"><?php esc_html_e('LIVE BACK-OF-JERSEY PREVIEW', 'hoopgrid'); ?></span>
                <h2 class="hg-custom-spotlight__title"><?php esc_html_e('Build Your Own Custom Jersey', 'hoopgrid'); ?></h2>
                <p class="hg-custom-spotlight__lead">
                    <?php echo esc_html(sprintf(__('Personalize %s NBA team styles with your own name & number — previewed live on the back of your jersey before you add to cart.', 'hoopgrid'), $catalog_cnt['custom_label'])); ?>
                </p>

                <ol class="hg-custom-steps">
                    <li>
                        <span class="hg-custom-steps__num">01</span>
                        <div>
                            <strong><?php esc_html_e('Pick Your Team & Edition', 'hoopgrid'); ?></strong>
                            <span><?php esc_html_e('Choose from Icon, Statement, City Edition, or Hardwood Classics.', 'hoopgrid'); ?></span>
                        </div>
                    </li>
                    <li>
                        <span class="hg-custom-steps__num">02</span>
                        <div>
                            <strong><?php esc_html_e('Type Name & Number Live', 'hoopgrid'); ?></strong>
                            <span><?php esc_html_e('Up to 12 uppercase letters and numbers 0–99 synced straight to your order.', 'hoopgrid'); ?></span>
                        </div>
                    </li>
                    <li>
                        <span class="hg-custom-steps__num">03</span>
                        <div>
                            <strong><?php esc_html_e('Order With Confidence', 'hoopgrid'); ?></strong>
                            <?php
                            $step3_parts = [];
                            if (!empty($store_cfg['free_shipping_label'])) {
                                $step3_parts[] = $store_cfg['free_shipping_label'];
                            }
                            if (!empty($store_cfg['promo_summary'])) {
                                $step3_parts[] = __('auto volume discounts', 'hoopgrid');
                            }
                            $step3_parts[] = sprintf(__('%d-day quality guarantee', 'hoopgrid'), (int) $store_cfg['guarantee_days']);
                            ?>
                            <span><?php echo esc_html(implode(', ', $step3_parts) . '.'); ?></span>
                        </div>
                    </li>
                </ol>

                <div class="hg-custom-spotlight__cta">
                    <a class="hg-btn hg-btn--accent" href="<?php echo esc_url($custom_url); ?>"><?php esc_html_e('Start Customizing →', 'hoopgrid'); ?></a>
                </div>
            </div>

            <?php if (!empty($custom_ids)) : ?>
                <div class="hg-custom-picks">
                    <?php foreach ($custom_ids as $cid) :
                        $cprod = wc_get_product($cid);
                        if (!$cprod instanceof WC_Product) {
                            continue;
                        }
                        $cimg_id = (int) $cprod->get_image_id();
                        $cimg    = $cimg_id ? wp_get_attachment_image_url($cimg_id, 'woocommerce_thumbnail') : '';
                        $cprice  = $cprod->is_type('variable') ? $cprod->get_variation_price('min', true) : $cprod->get_price();
                        ?>
                        <a class="hg-custom-pick" href="<?php echo esc_url(get_permalink($cid)); ?>">
                            <span class="hg-custom-pick__img">
                                <?php if ($cimg) : ?>
                                    <img src="<?php echo esc_url($cimg); ?>" alt="<?php echo esc_attr($cprod->get_name()); ?>" loading="lazy">
                                <?php endif; ?>
                            </span>
                            <span class="hg-custom-pick__info">
                                <span class="hg-custom-pick__tag"><?php esc_html_e('Live Preview', 'hoopgrid'); ?></span>
                                <span class="hg-custom-pick__title"><?php echo esc_html($cprod->get_name()); ?></span>
                                <span class="hg-custom-pick__bottom">
                                    <span class="hg-custom-pick__price"><?php echo $cprice !== '' ? wp_kses_post(wc_price($cprice)) : ''; ?></span>
                                    <span class="hg-custom-pick__go"><?php esc_html_e('Customize →', 'hoopgrid'); ?></span>
                                </span>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if (!empty($divisions)) :
    $team_thumbs = function_exists('hoopgrid_get_team_thumb_map') ? hoopgrid_get_team_thumb_map($divisions) : [];
    $east_slugs  = ['atlantic', 'central', 'southeast'];
?>
<section class="hg-section hg-teams-section" id="shop-by-team">
    <div class="hg-container">
        <div class="hg-section__head">
            <div>
                <span class="hg-eyebrow"><?php esc_html_e('ALL 30 FRANCHISES', 'hoopgrid'); ?></span>
                <h2 class="hg-section__title"><?php esc_html_e('Shop by Division & Team', 'hoopgrid'); ?></h2>
            </div>
        </div>
        <div class="hg-divisions-grid">
            <?php foreach ($divisions as $group) :
                $div_slug   = (string) ($group['division']->slug ?? '');
                $conf_label = in_array($div_slug, $east_slugs, true) ? __('Eastern', 'hoopgrid') : __('Western', 'hoopgrid');
                $div_total  = 0;
                foreach ($group['teams'] as $t_item) {
                    $div_total += (int) $t_item->count;
                }
                ?>
                <div class="hg-division-box">
                    <div class="hg-division-box__head">
                        <div class="hg-division-box__heading">
                            <h3 class="hg-division-box__title"><?php echo esc_html($group['division']->name); ?></h3>
                            <span class="hg-division-box__conf"><?php echo esc_html($conf_label); ?></span>
                        </div>
                        <span class="hg-division-box__total"><?php echo esc_html(sprintf(__('%d Jerseys', 'hoopgrid'), $div_total)); ?></span>
                    </div>
                    <ul class="hg-team-list">
                        <?php foreach ($group['teams'] as $team) :
                            $team_thumb = $team_thumbs[(int) $team->term_id] ?? '';
                            $parts      = preg_split('/\s+/', trim((string) $team->name)) ?: [];
                            $abbr       = '';
                            foreach ($parts as $part) {
                                $abbr .= mb_substr($part, 0, 1);
                            }
                            $abbr = strtoupper(mb_substr($abbr !== '' ? $abbr : (string) $team->name, 0, 3));
                            ?>
                            <li>
                                <a class="hg-team-row" href="<?php echo esc_url(get_term_link($team)); ?>">
                                    <span class="hg-team-row__thumb">
                                        <?php if ($team_thumb !== '') : ?>
                                            <img src="<?php echo esc_url($team_thumb); ?>" alt="" loading="lazy" decoding="async" width="40" height="40">
                                        <?php else : ?>
                                            <span class="hg-team-row__fallback" aria-hidden="true"><?php echo esc_html($abbr); ?></span>
                                        <?php endif; ?>
                                    </span>
                                    <span class="hg-team-row__name"><?php echo esc_html($team->name); ?></span>
                                    <span class="hg-team-row__meta">
                                        <span class="hg-count"><?php echo esc_html((string) $team->count); ?></span>
                                        <span class="hg-team-row__arrow" aria-hidden="true">→</span>
                                    </span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php
$faq_page    = get_page_by_path('faq');
$faq_url     = ($faq_page && $faq_page->post_status === 'publish') ? get_permalink($faq_page) : home_url('/faq/');
$track_page  = get_page_by_path('track-order');
$track_url   = ($track_page && $track_page->post_status === 'publish') ? get_permalink($track_page) : home_url('/track-order/');
$size_page   = get_page_by_path('size-guide');
$size_url    = ($size_page && $size_page->post_status === 'publish') ? get_permalink($size_page) : home_url('/size-guide/');
$return_page = get_page_by_path('returns-refunds');
$return_url  = ($return_page && $return_page->post_status === 'publish') ? get_permalink($return_page) : home_url('/returns-refunds/');
?>
<section class="hg-section hg-home-faq" id="home-faq" data-hg-faq-tabs>
    <div class="hg-container">
        <div class="hg-section__head">
            <div>
                <span class="hg-eyebrow"><?php esc_html_e('HELP & SUPPORT', 'hoopgrid'); ?></span>
                <h2 class="hg-section__title"><?php esc_html_e('Frequently Asked Questions', 'hoopgrid'); ?></h2>
            </div>
            <a class="hg-section__link" href="<?php echo esc_url($faq_url); ?>"><?php esc_html_e('View All FAQs →', 'hoopgrid'); ?></a>
        </div>

        <div class="hg-faq-tabs" role="tablist" aria-label="<?php esc_attr_e('FAQ Categories', 'hoopgrid'); ?>">
            <button type="button" class="hg-faq-tab is-active" role="tab" aria-selected="true" data-hg-faq-tab="shipping"><?php esc_html_e('Shipping & Delivery', 'hoopgrid'); ?></button>
            <button type="button" class="hg-faq-tab" role="tab" aria-selected="false" data-hg-faq-tab="custom"><?php esc_html_e('Custom Jerseys', 'hoopgrid'); ?></button>
            <button type="button" class="hg-faq-tab" role="tab" aria-selected="false" data-hg-faq-tab="returns"><?php esc_html_e('Returns & Guarantee', 'hoopgrid'); ?></button>
        </div>

        <div class="hg-faq-panel" role="tabpanel" data-hg-faq-panel="shipping">
            <div class="hg-faq-list">
                <details class="hg-faq-item" open>
                    <summary><?php esc_html_e('How much is shipping and do you offer free delivery?', 'hoopgrid'); ?></summary>
                    <?php
                    if (($store_cfg['free_shipping_mode'] ?? 'none') === 'threshold' && !empty($store_cfg['free_min_str'])) {
                        $ship_faq = !empty($store_cfg['flat_cost_str'])
                            ? sprintf(__('Orders of %1$s or more automatically qualify for Free Shipping. Orders under %1$s ship via Standard Express for a flat %2$s.', 'hoopgrid'), $store_cfg['free_min_str'], $store_cfg['flat_cost_str'])
                            : sprintf(__('Orders of %s or more automatically qualify for Free Shipping. Applicable shipping options are shown at checkout.', 'hoopgrid'), $store_cfg['free_min_str']);
                    } elseif (($store_cfg['free_shipping_mode'] ?? 'none') === 'free') {
                        $ship_faq = __('All orders qualify for Free Shipping with no minimum order required.', 'hoopgrid');
                    } elseif (!empty($store_cfg['flat_cost_str'])) {
                        $ship_faq = sprintf(__('Standard Express shipping is a flat %s. Exact shipping options are shown at checkout.', 'hoopgrid'), $store_cfg['flat_cost_str']);
                    } else {
                        $ship_faq = __('Available shipping options and rates are calculated automatically at checkout.', 'hoopgrid');
                    }
                    ?>
                    <p><?php echo esc_html($ship_faq); ?></p>
                </details>
                <details class="hg-faq-item">
                    <summary><?php esc_html_e('How do I track my order after checkout?', 'hoopgrid'); ?></summary>
                    <p>
                        <?php esc_html_e('As soon as your order dispatches, we email your tracking details. You can also check your status anytime using your Order ID and billing email on our', 'hoopgrid'); ?>
                        <a href="<?php echo esc_url($track_url); ?>"><?php esc_html_e('Track Order', 'hoopgrid'); ?></a>
                        <?php esc_html_e('page.', 'hoopgrid'); ?>
                    </p>
                </details>
                <details class="hg-faq-item">
                    <summary><?php esc_html_e('Do I need a promo code for volume discounts?', 'hoopgrid'); ?></summary>
                    <?php
                    $promo_faq = !empty($store_cfg['promo_summary'])
                        ? sprintf(__('No code is needed. Qualifying orders automatically receive %s directly in your cart and checkout.', 'hoopgrid'), $store_cfg['promo_summary'])
                        : __('Eligible promotional discounts are applied automatically in your cart and checkout whenever an offer is active.', 'hoopgrid');
                    ?>
                    <p><?php echo esc_html($promo_faq); ?></p>
                </details>
            </div>
        </div>

        <div class="hg-faq-panel" role="tabpanel" data-hg-faq-panel="custom" hidden>
            <div class="hg-faq-list">
                <details class="hg-faq-item" open>
                    <summary><?php esc_html_e('How does live custom name & number preview work?', 'hoopgrid'); ?></summary>
                    <p><?php esc_html_e('Open any Custom Jersey product page, enter your name (up to 12 uppercase letters) and number (0–99), and preview the back of your jersey live before adding to cart.', 'hoopgrid'); ?></p>
                </details>
                <details class="hg-faq-item">
                    <summary><?php esc_html_e('How do I choose between Swingman and Fast Break cuts?', 'hoopgrid'); ?></summary>
                    <p>
                        <?php esc_html_e('Swingman jerseys feature an athletic tailored fit in double-knit mesh, while Fast Break offers a lighter, slightly more relaxed drape. Use the interactive Size Calculator on any product page or check our', 'hoopgrid'); ?>
                        <a href="<?php echo esc_url($size_url); ?>"><?php esc_html_e('Size Guide', 'hoopgrid'); ?></a>.
                    </p>
                </details>
                <details class="hg-faq-item">
                    <summary><?php esc_html_e('Can I edit or cancel a personalized jersey after placing an order?', 'hoopgrid'); ?></summary>
                    <p><?php echo esc_html(sprintf(__('Please email %s with your order number as soon as possible. Changes depend on whether customization has already entered production.', 'hoopgrid'), $store_cfg['support_email'])); ?></p>
                </details>
            </div>
        </div>

        <div class="hg-faq-panel" role="tabpanel" data-hg-faq-panel="returns" hidden>
            <div class="hg-faq-list">
                <details class="hg-faq-item" open>
                    <summary><?php esc_html_e('What is your return and exchange window?', 'hoopgrid'); ?></summary>
                    <p>
                        <?php echo esc_html(sprintf(__('Unworn jerseys in original condition can be returned or exchanged within %d days of delivery. Review full eligibility details on our', 'hoopgrid'), (int) $store_cfg['return_days'])); ?>
                        <a href="<?php echo esc_url($return_url); ?>"><?php esc_html_e('Returns & Refunds', 'hoopgrid'); ?></a>
                        <?php esc_html_e('page.', 'hoopgrid'); ?>
                    </p>
                </details>
                <details class="hg-faq-item">
                    <summary><?php echo esc_html(sprintf(__('What does the %d-day quality guarantee cover?', 'hoopgrid'), (int) $store_cfg['guarantee_days'])); ?></summary>
                    <p><?php echo esc_html(sprintf(__('Every jersey is backed by our %d-day limited quality guarantee against manufacturing defects in fabric, stitching, or applied graphics.', 'hoopgrid'), (int) $store_cfg['guarantee_days'])); ?></p>
                </details>
                <details class="hg-faq-item">
                    <summary><?php esc_html_e('How can I contact customer support?', 'hoopgrid'); ?></summary>
                    <p><?php echo esc_html(sprintf(__('Email %s with your order number or sizing question and our team will get back to you promptly.', 'hoopgrid'), $store_cfg['support_email'])); ?></p>
                </details>
            </div>
        </div>
    </div>
</section>

<?php
get_footer();
