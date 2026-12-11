<?php
/**
 * Custom Pitch Atelier Campaign Landing Page template (`single-mshop_campaign.php`).
 *
 * Overrides Campaign Manager's generic fallback so every /campaign/{slug}/ page
 * renders a full-bleed Pitch Atelier hero, live countdown, live Auto Apply Coupons
 * tier spotlight, native 1:1 Pitch Atelier product cards, and one-click voucher codes.
 *
 * @package JerseySmiths
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

get_header();

$post = get_queried_object();
if (!$post instanceof WP_Post) {
    get_footer();
    return;
}

$campaign = null;
$state    = 'active';
$fallback = function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : home_url('/shop/');

if (function_exists('\MutisiteShop\Campaigns\data') && function_exists('\MutisiteShop\Campaigns\hydrate')) {
    $record = \MutisiteShop\Campaigns\data($post);
    if (function_exists('\MutisiteShop\Campaigns\window_after')) {
        $win = \MutisiteShop\Campaigns\window_after($record, time());
        if (is_array($win) && !empty($win['end'])) {
            $record['start'] = (int) $win['start'];
            $record['end']   = (int) $win['end'];
        }
    }
    $campaign = \MutisiteShop\Campaigns\hydrate($record);
    $state    = function_exists('\MutisiteShop\Campaigns\landing_state')
        ? (string) \MutisiteShop\Campaigns\landing_state($post, $record)
        : 'active';
    if (function_exists('\MutisiteShop\Campaigns\landing_fallback_url')) {
        $fallback = (string) \MutisiteShop\Campaigns\landing_fallback_url();
    }
}

$title      = $campaign && !empty($campaign['title']) ? (string) $campaign['title'] : get_the_title($post);
$badge      = $campaign && !empty($campaign['badge']) ? (string) $campaign['badge'] : __('SPECIAL EVENT', 'jerseysmiths');
$summary    = $campaign && !empty($campaign['summary']) ? (string) $campaign['summary'] : '';
$offer_note = $campaign && !empty($campaign['offer_note']) ? (string) $campaign['offer_note'] : '';
$ends_at    = $campaign && !empty($campaign['ends_at']) ? (int) $campaign['ends_at'] : 0;
$ends_local = $campaign && !empty($campaign['ends_local']) ? (string) $campaign['ends_local'] : '';
$cat_url    = $campaign && !empty($campaign['category_url']) ? (string) $campaign['category_url'] : $fallback;
$hero_img   = ($campaign && function_exists('mutisite_campaign_hero_image')) ? mutisite_campaign_hero_image($campaign) : null;

$offers   = function_exists('js_get_store_offers') ? js_get_store_offers() : ['cards' => [], 'note' => '', 'shipping' => ''];
$vouchers = function_exists('js_get_manual_promo_codes') ? js_get_manual_promo_codes() : [];

// Fetch up to 16 curated campaign products (falls back cleanly to latest published products)
$products = [];
if ($campaign && function_exists('mutisite_campaign_products')) {
    $products = mutisite_campaign_products($campaign, 16);
}
if (empty($products) && function_exists('wc_get_product')) {
    $q = new WP_Query([
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => 12,
        'no_found_rows'  => true,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ]);
    while ($q->have_posts()) {
        $q->the_post();
        $p = wc_get_product(get_the_ID());
        if ($p instanceof WC_Product) {
            $products[] = $p;
        }
    }
    wp_reset_postdata();
}
?>

<?php if ($state === 'preview') : ?>
    <div class="js-camp-preview-bar" role="status">
        <div class="js-container">
            <strong><?php esc_html_e('Campaign Preview Mode', 'jerseysmiths'); ?></strong> —
            <?php esc_html_e('Only visible to store editors. Public visitors follow the live annual schedule.', 'jerseysmiths'); ?>
        </div>
    </div>
<?php endif; ?>

<?php if (in_array($state, ['upcoming', 'ended', 'paused'], true)) : ?>
    <div class="js-page">
        <div class="js-container">
            <div class="js-empty-state">
                <span class="js-badge js-badge--pine"><?php echo esc_html($badge); ?></span>
                <h1><?php echo esc_html($title); ?></h1>
                <p>
                    <?php
                    if ($state === 'upcoming' && !empty($campaign['starts_local'])) {
                        printf(esc_html__('This event kicks off on %s. Bookmark this page or explore our latest drops now.', 'jerseysmiths'), esc_html((string) $campaign['starts_local']));
                    } elseif ($state === 'ended') {
                        esc_html_e('This seasonal event has wrapped up. Explore our full 2026 World Cup and Club collection with everyday automatic savings.', 'jerseysmiths');
                    } else {
                        esc_html_e('This campaign is currently unavailable. Explore all in-stock kits below.', 'jerseysmiths');
                    }
                    ?>
                </p>
                <div class="js-empty-state__actions">
                    <a class="js-btn js-btn--emerald" href="<?php echo esc_url($fallback); ?>"><?php esc_html_e('Shop All Kits →', 'jerseysmiths'); ?></a>
                    <a class="js-btn js-btn--outline" href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Back to Home', 'jerseysmiths'); ?></a>
                </div>
            </div>
        </div>
    </div>
<?php else : ?>
    <!-- 1. Full-Bleed Pitch Atelier Campaign Hero -->
    <section class="js-camp-hero">
        <div class="js-container">
            <div class="js-camp-hero__crumb">
                <a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Home', 'jerseysmiths'); ?></a>
                <span aria-hidden="true">/</span>
                <a href="<?php echo esc_url($fallback); ?>"><?php esc_html_e('Shop', 'jerseysmiths'); ?></a>
                <span aria-hidden="true">/</span>
                <span><?php echo esc_html($badge); ?></span>
            </div>

            <div class="js-camp-hero__grid">
                <div class="js-camp-hero__copy">
                    <div class="js-camp-hero__badges">
                        <span class="js-camp-hero__eyebrow"><?php echo esc_html($badge); ?></span>
                        <span class="js-camp-hero__live">
                            <span class="js-camp-hero__dot" aria-hidden="true"></span>
                            <?php esc_html_e('Live Now', 'jerseysmiths'); ?>
                        </span>
                    </div>

                    <h1 class="js-camp-hero__title"><?php echo esc_html($title); ?></h1>

                    <?php if ($summary !== '') : ?>
                        <p class="js-camp-hero__sub"><?php echo esc_html($summary); ?></p>
                    <?php endif; ?>

                    <?php if ($ends_at > time()) : ?>
                        <div class="js-camp-countdown" data-js-countdown-end="<?php echo esc_attr((string) $ends_at); ?>">
                            <span class="js-camp-countdown__label">
                                <?php esc_html_e('Event ends in', 'jerseysmiths'); ?>
                                <?php if ($ends_local !== '') : ?>
                                    <small>(<?php echo esc_html($ends_local); ?>)</small>
                                <?php endif; ?>
                            </span>
                            <div class="js-camp-countdown__boxes" aria-label="<?php esc_attr_e('Countdown timer', 'jerseysmiths'); ?>">
                                <div class="js-cd-box"><strong data-cd="d">--</strong><span><?php esc_html_e('Days', 'jerseysmiths'); ?></span></div>
                                <div class="js-cd-box"><strong data-cd="h">--</strong><span><?php esc_html_e('Hrs', 'jerseysmiths'); ?></span></div>
                                <div class="js-cd-box"><strong data-cd="m">--</strong><span><?php esc_html_e('Min', 'jerseysmiths'); ?></span></div>
                                <div class="js-cd-box"><strong data-cd="s">--</strong><span><?php esc_html_e('Sec', 'jerseysmiths'); ?></span></div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="js-camp-hero__actions">
                        <a class="js-btn js-btn--lime" href="#js-camp-products"><?php esc_html_e('Shop Featured Kits ↓', 'jerseysmiths'); ?></a>
                        <a class="js-btn js-btn--ghost-light" href="<?php echo esc_url($cat_url); ?>"><?php esc_html_e('Browse Full Category →', 'jerseysmiths'); ?></a>
                    </div>
                </div>

                <!-- Right Spotlight Card: Live Auto-Applied Offers (+ optional uploaded hero banner) -->
                <div class="js-camp-hero__panel">
                    <?php if (!empty($hero_img['url'])) : ?>
                        <div class="js-camp-hero__media">
                            <img src="<?php echo esc_url((string) $hero_img['url']); ?>"
                                 alt="<?php echo esc_attr((string) ($hero_img['alt'] ?? $title)); ?>"
                                 loading="eager">
                        </div>
                    <?php endif; ?>

                    <div class="js-camp-offer-box">
                        <div class="js-camp-offer-box__head">
                            <span><?php esc_html_e('Event Perks & Savings', 'jerseysmiths'); ?></span>
                            <span class="js-badge js-badge--lime"><?php esc_html_e('Auto-Applied', 'jerseysmiths'); ?></span>
                        </div>

                        <?php if (!empty($offers['cards'])) : ?>
                            <div class="js-camp-offer-list">
                                <?php foreach ($offers['cards'] as $card) : ?>
                                    <div class="js-camp-offer-row">
                                        <strong><?php echo esc_html((string) ($card['title'] ?? '')); ?></strong>
                                        <span><?php echo esc_html((string) ($card['detail'] ?? '')); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php elseif ($offer_note !== '') : ?>
                            <p class="js-camp-offer-box__fallback"><?php echo esc_html($offer_note); ?></p>
                        <?php endif; ?>

                        <div class="js-camp-offer-box__foot">
                            <span><?php esc_html_e('Highest qualifying tier applies automatically in cart — no code needed.', 'jerseysmiths'); ?></span>
                            <?php if (!empty($vouchers)) : ?>
                                <a class="js-camp-offer-box__link" href="#js-camp-vouchers"><?php esc_html_e('See WELCOME10 & SQUAD20 codes ↓', 'jerseysmiths'); ?></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. 3-Column Assurance Strip -->
    <section class="js-camp-trust">
        <div class="js-container js-camp-trust__grid">
            <div class="js-camp-trust__item">
                <strong><?php esc_html_e('Instant Cart Savings', 'jerseysmiths'); ?></strong>
                <span><?php esc_html_e('Tiered discounts upgrade automatically as you add kits to cart.', 'jerseysmiths'); ?></span>
            </div>
            <div class="js-camp-trust__item">
                <strong><?php esc_html_e('Tax-Inclusive Worldwide Delivery', 'jerseysmiths'); ?></strong>
                <span><?php esc_html_e('Free shipping over $75 · 7–15 calendar days · No customs surprises.', 'jerseysmiths'); ?></span>
            </div>
            <div class="js-camp-trust__item">
                <strong><?php esc_html_e('365-Day Quality Guarantee', 'jerseysmiths'); ?></strong>
                <span><?php esc_html_e('30-day returns + 365-day coverage on prints, crests, and stitching.', 'jerseysmiths'); ?></span>
            </div>
        </div>
    </section>

    <!-- 3. Curated Campaign Products (Native Pitch Atelier 1:1 Cards) -->
    <section id="js-camp-products" class="js-section">
        <div class="js-container">
            <div class="js-section-head">
                <div>
                    <h2><?php esc_html_e('Featured Event Kits', 'jerseysmiths'); ?></h2>
                    <p class="js-section-sub"><?php esc_html_e('All items below qualify automatically for the active event tiers in your cart.', 'jerseysmiths'); ?></p>
                </div>
                <a class="js-text-link" href="<?php echo esc_url($fallback); ?>"><?php esc_html_e('Shop all 430+ kits →', 'jerseysmiths'); ?></a>
            </div>

            <div class="js-camp-pills" aria-label="<?php esc_attr_e('Shop by collection', 'jerseysmiths'); ?>">
                <a class="js-quick-pill is-active" href="#js-camp-products"><?php esc_html_e('Featured Event', 'jerseysmiths'); ?></a>
                <a class="js-quick-pill" href="<?php echo esc_url(js_category_url('world-cup-2026')); ?>"><?php esc_html_e('2026 World Cup', 'jerseysmiths'); ?></a>
                <a class="js-quick-pill" href="<?php echo esc_url(js_category_url('clubs')); ?>"><?php esc_html_e('Top Clubs', 'jerseysmiths'); ?></a>
                <a class="js-quick-pill" href="<?php echo esc_url(js_filter_url('cut', 'player-version')); ?>"><?php esc_html_e('Player Version', 'jerseysmiths'); ?></a>
                <a class="js-quick-pill" href="<?php echo esc_url(js_filter_url('sleeve', 'long-sleeve')); ?>"><?php esc_html_e('Long Sleeve', 'jerseysmiths'); ?></a>
                <a class="js-quick-pill" href="<?php echo esc_url(js_category_url('kids-youth')); ?>"><?php esc_html_e('Kids & Youth', 'jerseysmiths'); ?></a>
                <a class="js-quick-pill" href="<?php echo esc_url(js_filter_url('audience', 'women')); ?>"><?php esc_html_e("Women's", 'jerseysmiths'); ?></a>
                <a class="js-quick-pill" href="<?php echo esc_url(js_category_url('custom-jerseys')); ?>"><?php esc_html_e('Custom Printing', 'jerseysmiths'); ?></a>
            </div>

            <?php if (!empty($products)) : ?>
                <div class="js-product-grid js-product-grid--4">
                    <?php foreach ($products as $prod) : ?>
                        <?php if ($prod instanceof WC_Product) : ?>
                            <?php js_render_product_card($prod); ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="js-camp-more">
                <a class="js-btn js-btn--pine" href="<?php echo esc_url($fallback); ?>"><?php esc_html_e('Explore Full Store Catalog →', 'jerseysmiths'); ?></a>
            </div>
        </div>
    </section>

    <!-- 4. Bonus Manual Voucher Codes (WELCOME10 & SQUAD20) -->
    <?php if (!empty($vouchers)) : ?>
        <section id="js-camp-vouchers" class="js-section js-section--surface">
            <div class="js-container">
                <div class="js-section-head">
                    <div>
                        <h2><?php esc_html_e('Extra Storefront Promo Codes', 'jerseysmiths'); ?></h2>
                        <p class="js-section-sub"><?php esc_html_e('Buying a single starter jersey or outfitting a full squad? Copy a dedicated code below.', 'jerseysmiths'); ?></p>
                    </div>
                </div>

                <div class="js-promo-voucher-grid js-camp-vouchers">
                    <?php foreach ($vouchers as $v) : ?>
                        <div class="js-voucher-card">
                            <div class="js-voucher-card__top">
                                <span class="js-voucher-card__label"><?php echo esc_html($v['label']); ?></span>
                                <span class="js-badge js-badge--lime"><?php echo esc_html($v['badge']); ?></span>
                            </div>
                            <div class="js-voucher-card__detail"><?php echo esc_html($v['detail']); ?></div>
                            <div class="js-voucher-card__bar">
                                <code class="js-voucher-code"><?php echo esc_html($v['code']); ?></code>
                                <button type="button"
                                        class="js-btn js-btn--pine js-btn--sm js-voucher-copy"
                                        data-js-copy-code="<?php echo esc_attr($v['code']); ?>">
                                    <?php esc_html_e('Copy Code', 'jerseysmiths'); ?>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="js-camp-vouchers__note">
                    <?php esc_html_e('Note: Manual promo codes do not combine with automatic tier discounts. Use whichever gives you the bigger discount.', 'jerseysmiths'); ?>
                </p>
            </div>
        </section>
    <?php endif; ?>

    <!-- 5. Custom Printing & Fit Guide CTA Strip -->
    <section class="js-section">
        <div class="js-container">
            <div class="js-community-banner">
                <div>
                    <span class="js-badge js-badge--lime"><?php esc_html_e('NEED CUSTOM PRINTING OR SIZING HELP?', 'jerseysmiths'); ?></span>
                    <h2><?php esc_html_e('Personalize Any Kit or Check Fan vs. Player Fit', 'jerseysmiths'); ?></h2>
                    <p><?php esc_html_e('Custom name & number jerseys take 2–5 business days to press before tax-inclusive worldwide dispatch. Compare exact chest, bust, and youth height measurements anytime.', 'jerseysmiths'); ?></p>
                </div>
                <div class="js-community-banner__actions">
                    <a class="js-btn js-btn--lime" href="<?php echo esc_url(js_category_url('custom-jerseys')); ?>"><?php esc_html_e('Shop Custom Jerseys →', 'jerseysmiths'); ?></a>
                    <a class="js-btn js-btn--ghost-light" href="<?php echo esc_url(home_url('/size-guide/')); ?>"><?php esc_html_e('Size & Fit Guide', 'jerseysmiths'); ?></a>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php
get_footer();
