<?php
/**
 * Configure Store C (www.jerseysmiths.com) Worldwide Shipping, 9 Annual Campaigns,
 * 9 Annual-Scheduled Auto Apply Coupons (4 Tiers), and 2 Manual Retention Coupons
 * (WELCOME10 & SQUAD20).
 *
 * Run inside wpcli container scoped to Store C ONLY:
 *   ./scripts/wp.sh --url=https://www.jerseysmiths.com eval-file /opt/mutisite/scripts/configure-jerseysmiths-promotions.php
 */

if (!defined('ABSPATH')) {
    fwrite(STDERR, "Must run inside WordPress WP-CLI context.\n");
    exit(1);
}

$home = untrailingslashit(home_url('/'));
if (stripos($home, 'jerseysmiths.com') === false) {
    fwrite(STDERR, "Safety abort: expected jerseysmiths.com, got {$home}\n");
    exit(1);
}

// -----------------------------------------------------------------------------
// 1. Configure Worldwide Shipping Zone (Zone 0: Rest of the World)
//    - Free Shipping on orders $75+ (before discounts)
//    - Standard Worldwide Flat Rate $8.99
// -----------------------------------------------------------------------------
$zone = WC_Shipping_Zones::get_zone(0);
$existing_methods = $zone->get_shipping_methods(false);
$has_free = false;
$has_flat = false;

foreach ($existing_methods as $m) {
    if ($m->id === 'free_shipping') {
        $has_free = true;
        $opt_key = $m->get_instance_option_key();
        $opts = (array) get_option($opt_key, []);
        $opts['title']            = 'Free Worldwide Shipping';
        $opts['requires']         = 'min_amount';
        $opts['min_amount']       = '75';
        $opts['ignore_discounts'] = 'yes';
        update_option($opt_key, $opts);
    } elseif ($m->id === 'flat_rate') {
        $has_flat = true;
        $opt_key = $m->get_instance_option_key();
        $opts = (array) get_option($opt_key, []);
        $opts['title']      = 'Standard Worldwide Shipping (7–15 Days · Tax-Inclusive)';
        $opts['tax_status'] = 'none';
        $opts['cost']       = '8.99';
        update_option($opt_key, $opts);
    }
}

if (!$has_free) {
    $inst_id = $zone->add_shipping_method('free_shipping');
    update_option('woocommerce_free_shipping_' . $inst_id . '_settings', [
        'title'            => 'Free Worldwide Shipping',
        'requires'         => 'min_amount',
        'min_amount'       => '75',
        'ignore_discounts' => 'yes',
    ]);
}
if (!$has_flat) {
    $inst_id = $zone->add_shipping_method('flat_rate');
    update_option('woocommerce_flat_rate_' . $inst_id . '_settings', [
        'title'      => 'Standard Worldwide Shipping (7–15 Days · Tax-Inclusive)',
        'tax_status' => 'none',
        'cost'       => '8.99',
    ]);
}
echo "SHIPPING configured: Free Shipping $75+ (before discounts) + Standard Worldwide $8.99\n";

// -----------------------------------------------------------------------------
// 2. Helper: Upsert Native WooCommerce Coupon
// -----------------------------------------------------------------------------
$upsert_coupon = static function (array $cfg): int {
    $code = wc_format_coupon_code($cfg['code']);
    $id   = wc_get_coupon_id_by_code($code);
    $c    = $id > 0 ? new WC_Coupon($id) : new WC_Coupon();

    $c->set_code($code);
    $c->set_description($cfg['description']);
    $c->set_discount_type('percent');
    $c->set_amount((float) $cfg['amount']);
    $c->set_minimum_amount($cfg['min'] > 0 ? (string) $cfg['min'] : '');
    $c->set_maximum_amount($cfg['max'] > 0 ? (string) $cfg['max'] : '');
    $c->set_individual_use(true);
    $c->set_exclude_sale_items(false);
    $c->set_date_expires(null);
    $c->set_usage_limit(0);
    $c->set_usage_limit_per_user((int) ($cfg['limit_per_user'] ?? 0));
    $cid = $c->save();

    update_post_meta($cid, '_sa_aacscwc_schedule_mode', (string) ($cfg['schedule_mode'] ?? ''));
    update_post_meta($cid, '_sa_aacscwc_annual_windows', (string) ($cfg['annual_windows'] ?? ''));
    update_post_meta($cid, '_sa_aacscwc_priority', (int) ($cfg['priority'] ?? 0));

    echo sprintf(
        "COUPON id=%d code=%s %s%% min=%s max=%s mode=%s prio=%d\n",
        $cid,
        strtoupper($code),
        $cfg['amount'],
        $cfg['min'],
        $cfg['max'] ?: 'none',
        $cfg['schedule_mode'] ?: 'evergreen',
        (int) ($cfg['priority'] ?? 0)
    );
    return $cid;
};

// 9 Auto-Apply Coupons across 4 Priority Tiers
$tier_b_windows = '12-26..01-05, 02-05..02-15, 04-01..04-20, 05-15..06-02, 08-10..09-05';
$tier_c_windows = '06-08..07-20, 12-06..12-23';
$tier_d_windows = '11-20..12-03';

$auto_defs = [
    // Tier A — Evergreen (Priority 0)
    [
        'code' => 'AUTO10', 'amount' => 10, 'min' => 99, 'max' => 168.99,
        'description' => 'Everyday Auto Tier 1: 10% OFF orders $99–$168.99',
        'schedule_mode' => '', 'annual_windows' => '', 'priority' => 0,
    ],
    [
        'code' => 'AUTO15', 'amount' => 15, 'min' => 169, 'max' => 0,
        'description' => 'Everyday Auto Tier 2: 15% OFF orders $169+',
        'schedule_mode' => '', 'annual_windows' => '', 'priority' => 0,
    ],
    // Tier B — Seasonal Events (Priority 20)
    [
        'code' => 'SEASON12', 'amount' => 12, 'min' => 79, 'max' => 148.99,
        'description' => 'Seasonal Event Tier 1: 12% OFF orders $79–$148.99',
        'schedule_mode' => 'annual', 'annual_windows' => $tier_b_windows, 'priority' => 20,
    ],
    [
        'code' => 'SEASON18', 'amount' => 18, 'min' => 149, 'max' => 0,
        'description' => 'Seasonal Event Tier 2: 18% OFF orders $149+',
        'schedule_mode' => 'annual', 'annual_windows' => $tier_b_windows, 'priority' => 20,
    ],
    // Tier C — Major Football & Holiday Events (Priority 30)
    [
        'code' => 'MAJOR15', 'amount' => 15, 'min' => 75, 'max' => 148.99,
        'description' => 'Major Event Tier 1: 15% OFF orders $75–$148.99 (World Cup & Holiday)',
        'schedule_mode' => 'annual', 'annual_windows' => $tier_c_windows, 'priority' => 30,
    ],
    [
        'code' => 'MAJOR20', 'amount' => 20, 'min' => 149, 'max' => 0,
        'description' => 'Major Event Tier 2: 20% OFF orders $149+ (World Cup & Holiday)',
        'schedule_mode' => 'annual', 'annual_windows' => $tier_c_windows, 'priority' => 30,
    ],
    // Tier D — Black Friday & Cyber Monday (Priority 40)
    [
        'code' => 'BFCM15', 'amount' => 15, 'min' => 0, 'max' => 98.99,
        'description' => 'Black Friday & Cyber Monday Tier 1: 15% OFF sitewide (no minimum)',
        'schedule_mode' => 'annual', 'annual_windows' => $tier_d_windows, 'priority' => 40,
    ],
    [
        'code' => 'BFCM20', 'amount' => 20, 'min' => 99, 'max' => 168.99,
        'description' => 'Black Friday & Cyber Monday Tier 2: 20% OFF orders $99–$168.99',
        'schedule_mode' => 'annual', 'annual_windows' => $tier_d_windows, 'priority' => 40,
    ],
    [
        'code' => 'BFCM25', 'amount' => 25, 'min' => 169, 'max' => 0,
        'description' => 'Black Friday & Cyber Monday Tier 3: 25% OFF orders $169+',
        'schedule_mode' => 'annual', 'annual_windows' => $tier_d_windows, 'priority' => 40,
    ],
];

$auto_ids = [];
foreach ($auto_defs as $def) {
    $auto_ids[] = $upsert_coupon($def);
}

// Register all 9 auto-apply coupons in Auto Apply Coupons plugin
update_option('woocommerce_enable_coupons', 'yes');
update_option('sa_aacscwc_auto_apply_coupons', $auto_ids, false);
echo 'AUTO_APPLY_CONFIGURED=' . implode(',', $auto_ids) . "\n";

// 2 Manual Retention Coupons (NOT in auto-apply list)
$upsert_coupon([
    'code' => 'WELCOME10', 'amount' => 10, 'min' => 49, 'max' => 0, 'limit_per_user' => 1,
    'description' => 'New Customer First Order: 10% OFF orders $49+ (1 use per customer)',
    'schedule_mode' => '', 'annual_windows' => '', 'priority' => 0,
]);
$upsert_coupon([
    'code' => 'SQUAD20', 'amount' => 20, 'min' => 350, 'max' => 0, 'limit_per_user' => 0,
    'description' => 'Team & Squad Bulk Order: 20% OFF orders $350+',
    'schedule_mode' => '', 'annual_windows' => '', 'priority' => 0,
]);

// -----------------------------------------------------------------------------
// 3. Configure 9 Annual Campaigns in Campaign Manager (schedule_mode = annual)
// -----------------------------------------------------------------------------
update_option('mshop_campaign_timezone', 'America/New_York');
$tz = new DateTimeZone('America/New_York');

$cat_id_by_slug = static function (string $slug): int {
    $t = get_term_by('slug', $slug, 'product_cat');
    return ($t instanceof WP_Term) ? (int) $t->term_id : 0;
};

$campaigns = [
    [
        'slug'       => 'new-year-kit-refresh',
        'badge'      => 'BOXING DAY & NEW YEAR',
        'title'      => 'New Year Kit Refresh — Up to 18% Off',
        'summary'    => 'Kick off the new year with Premier League, European club, and training kits in fan and authentic cuts.',
        'offer_note' => 'Auto-applied: 12% OFF $79+ · 18% OFF $149+ · Free Shipping $75+',
        'start_md'   => '12-26',
        'end_md'     => '01-05',
        'priority'   => 20,
        'cat_slug'   => 'premier-league',
        'cta_label'  => 'Shop New Year Deals',
        'cta_url'    => '',
    ],
    [
        'slug'       => 'valentines-match-day-pair',
        'badge'      => 'MATCH-DAY PAIR',
        'title'      => 'Valentine’s Matching Kits — Save Up to 18%',
        'summary'    => 'Pair men’s, women’s, and custom name-and-number soccer jerseys for match day together.',
        'offer_note' => 'Auto-applied: 12% OFF $79+ · 18% OFF $149+ · Free Shipping $75+',
        'start_md'   => '02-05',
        'end_md'     => '02-15',
        'priority'   => 20,
        'cat_slug'   => 'custom-jerseys',
        'cta_label'  => 'Shop Matching & Custom Kits',
        'cta_url'    => '',
    ],
    [
        'slug'       => 'champions-knockout-push',
        'badge'      => 'EUROPEAN KNOCKOUTS',
        'title'      => 'Spring Knockout Nights — Up to 18% Off Club Kits',
        'summary'    => 'Suit up for European quarter-finals and spring football with Real Madrid, Barcelona, Arsenal, Bayern, PSG, and Inter kits.',
        'offer_note' => 'Auto-applied: 12% OFF $79+ · 18% OFF $149+ · Free Shipping $75+',
        'start_md'   => '04-01',
        'end_md'     => '04-20',
        'priority'   => 20,
        'cat_slug'   => 'clubs',
        'cta_label'  => 'Shop Club Kits',
        'cta_url'    => '',
    ],
    [
        'slug'       => 'finals-title-race',
        'badge'      => 'FINALS & TITLE RACE',
        'title'      => 'Championship Finals Event — Up to 18% Off',
        'summary'    => 'Celebrate league title deciders and European finals with authentic player-cut and star-player printed shirts.',
        'offer_note' => 'Auto-applied: 12% OFF $79+ · 18% OFF $149+ · Free Shipping $75+',
        'start_md'   => '05-15',
        'end_md'     => '06-02',
        'priority'   => 20,
        'cat_slug'   => 'clubs',
        'cta_label'  => 'Shop Finals Collection',
        'cta_url'    => '',
    ],
    [
        'slug'       => 'world-cup-summer-event',
        'badge'      => '2026 WORLD CUP EVENT',
        'title'      => '2026 World Cup Fever — Up to 20% Off National Kits',
        'summary'    => 'Back your nation across 24 World Cup teams with home, away, long-sleeve, kids full kits, and player-version match jerseys.',
        'offer_note' => 'Auto-applied: 15% OFF $75+ · 20% OFF $149+ · Free Shipping $75+',
        'start_md'   => '06-08',
        'end_md'     => '07-20',
        'priority'   => 30,
        'cat_slug'   => 'world-cup-2026',
        'cta_label'  => 'Shop 2026 World Cup',
        'cta_url'    => '',
    ],
    [
        'slug'       => 'new-season-back-to-school',
        'badge'      => 'NEW SEASON & BACK TO SCHOOL',
        'title'      => 'New Season Kickoff — Up to 18% Off Club & Youth Kits',
        'summary'    => 'Fresh season club drops, kids top-and-shorts full sets, and training tracksuits built for autumn kickoff.',
        'offer_note' => 'Auto-applied: 12% OFF $79+ · 18% OFF $149+ · Free Shipping $75+',
        'start_md'   => '08-10',
        'end_md'     => '09-05',
        'priority'   => 20,
        'cat_slug'   => 'kids-youth',
        'cta_label'  => 'Shop New Season & Youth',
        'cta_url'    => '',
    ],
    [
        'slug'       => 'autumn-derby-long-sleeve',
        'badge'      => 'AUTUMN DERBY DROP',
        'title'      => 'Long-Sleeve & Training Edit — Autumn Match Ready',
        'summary'    => 'Classic long-sleeve shirts, player-version match jerseys, and training gear ready for cooler derby weekends.',
        'offer_note' => 'Auto-applied: 10% OFF $99+ · 15% OFF $169+ · Free Shipping $75+',
        'start_md'   => '10-15',
        'end_md'     => '10-31',
        'priority'   => 10,
        'cat_slug'   => 'training-tracksuits',
        'cta_label'  => 'Shop Long-Sleeve Kits',
        'cta_url'    => home_url('/shop/?js_sleeve=long-sleeve'),
    ],
    [
        'slug'       => 'black-friday-cyber-monday',
        'badge'      => 'BLACK FRIDAY & CYBER MONDAY',
        'title'      => 'Black Friday Mega Sale — Up to 25% Off Sitewide',
        'summary'    => 'Our biggest event of the year: instant 15% off with no minimum, 20% off $99+, and 25% off $169+ across World Cup and Club kits.',
        'offer_note' => 'Auto-applied: 15% OFF Sitewide · 20% OFF $99+ · 25% OFF $169+ · Free Shipping $75+',
        'start_md'   => '11-20',
        'end_md'     => '12-03',
        'priority'   => 40,
        'cat_slug'   => 'world-cup-2026',
        'cta_label'  => 'Shop Black Friday Deals',
        'cta_url'    => home_url('/shop/'),
    ],
    [
        'slug'       => 'holiday-gift-custom-jersey',
        'badge'      => 'HOLIDAY GIFT EVENT',
        'title'      => 'Holiday Gift & Custom Jersey Sale — Up to 20% Off',
        'summary'    => 'Gift 2026 World Cup shirts, star-player editions, youth full kits, or custom name-and-number jerseys (allow 2–5 business days for custom printing).',
        'offer_note' => 'Auto-applied: 15% OFF $75+ · 20% OFF $149+ · Free Shipping $75+',
        'start_md'   => '12-06',
        'end_md'     => '12-23',
        'priority'   => 30,
        'cat_slug'   => 'world-cup-2026',
        'cta_label'  => 'Shop Holiday Gifts',
        'cta_url'    => '',
    ],
];

kses_remove_filters();

foreach ($campaigns as $cfg) {
    $existing = get_page_by_path($cfg['slug'], OBJECT, 'mshop_campaign');
    $cat_id   = $cat_id_by_slug($cfg['cat_slug']);

    $start_rule = $cfg['start_md'] . ' 00:00:00';
    $end_rule   = $cfg['end_md'] . ' 23:59:59';
    $crosses    = $end_rule < $start_rule;
    $base_year  = 2025;
    $end_year   = $crosses ? $base_year + 1 : $base_year;

    $start_ts = (new DateTimeImmutable($base_year . '-' . $start_rule, $tz))->getTimestamp();
    $end_ts   = (new DateTimeImmutable($end_year . '-' . $end_rule, $tz))->getTimestamp();

    $landing_html = sprintf(
        "<section class=\"js-camp-landing\">\n"
        . "  <div class=\"js-camp-landing__hero\">\n"
        . "    <span class=\"js-camp-landing__badge\">%s</span>\n"
        . "    <h1>%s</h1>\n"
        . "    <p>%s</p>\n"
        . "    <div class=\"js-camp-landing__offer\">%s</div>\n"
        . "  </div>\n"
        . "  <div class=\"js-camp-landing__grid\">\n"
        . "    [products limit=\"12\" columns=\"4\" category=\"%s\"]\n"
        . "  </div>\n"
        . "</section>",
        esc_html($cfg['badge']),
        esc_html($cfg['title']),
        esc_html($cfg['summary']),
        esc_html($cfg['offer_note']),
        esc_attr($cfg['cat_slug'])
    );

    $landing_css = ".js-camp-landing{max-width:1320px;margin:0 auto;padding:28px 20px 56px;}"
        . ".js-camp-landing__hero{background:linear-gradient(135deg,#07241c 0%,#0b3b2e 65%,#105540 100%);color:#fff;border-radius:14px;padding:36px 34px;margin-bottom:28px;}"
        . ".js-camp-landing__badge{display:inline-block;padding:4px 10px;border-radius:999px;background:rgba(200,241,53,.18);border:1px solid rgba(200,241,53,.4);color:#c8f135;font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;margin-bottom:10px;}"
        . ".js-camp-landing__hero h1{margin:0 0 10px;font-size:32px;line-height:1.15;color:#fff;}"
        . ".js-camp-landing__hero p{margin:0 0 16px;max-width:62ch;color:rgba(255,255,255,.85);font-size:15px;}"
        . ".js-camp-landing__offer{display:inline-block;padding:8px 14px;border-radius:8px;background:rgba(255,255,255,.12);color:#c8f135;font-size:13px;font-weight:700;}";

    $post_arr = [
        'post_type'    => 'mshop_campaign',
        'post_status'  => 'publish',
        'post_title'   => $cfg['title'],
        'post_name'    => $cfg['slug'],
        'post_content' => $landing_html,
    ];

    if ($existing instanceof WP_Post) {
        $post_arr['ID'] = $existing->ID;
        $cid = wp_update_post($post_arr, true);
        $act = 'UPDATED';
    } else {
        $cid = wp_insert_post($post_arr, true);
        $act = 'CREATED';
    }

    if (is_wp_error($cid)) {
        fwrite(STDERR, "CAMPAIGN ERROR {$cfg['slug']}: " . $cid->get_error_message() . "\n");
        continue;
    }

    $meta = [
        'start'         => $start_ts,
        'end'           => $end_ts,
        'start_rule'    => $start_rule,
        'end_rule'      => $end_rule,
        'committed'     => true,
        'schedule_zone' => 'America/New_York',
        'schedule_mode' => 'annual',
        'annual'        => true,
        'priority'      => (int) $cfg['priority'],
        'status'        => 'enabled',
        'badge'         => $cfg['badge'],
        'title'         => $cfg['title'],
        'summary'       => $cfg['summary'],
        'offer_note'    => $cfg['offer_note'],
        'content'       => '',
        'page_css'      => $landing_css,
        'page_behavior' => 'redirect_shop',
        'indexable'     => false,
        'image_id'      => 0,
        'mobile_id'     => 0,
        'cta_label'     => $cfg['cta_label'],
        'cta_url'       => $cfg['cta_url'],
        'product_ids'   => [],
        'category_id'   => $cat_id,
    ];
    update_post_meta((int) $cid, '_mshop_campaign', $meta);
    echo sprintf("%s CAMPAIGN id=%d slug=%s (%s..%s P%d cat=%d)\n", $act, (int) $cid, $cfg['slug'], $cfg['start_md'], $cfg['end_md'], $cfg['priority'], $cat_id);
}

kses_init_filters();

// Verify active campaign & active auto-apply offers right now
$cur_camp = function_exists('mutisite_campaign_current') ? mutisite_campaign_current() : null;
$cur_cards = function_exists('sa_aacscwc_offer_cards') ? sa_aacscwc_offer_cards() : [];
echo "ACTIVE_CAMPAIGN_NOW=" . ($cur_camp ? ($cur_camp['slug'] . ' | ' . $cur_camp['title']) : 'NONE') . "\n";
echo "ACTIVE_OFFER_CARDS_NOW=" . wp_json_encode($cur_cards, JSON_UNESCAPED_UNICODE) . "\n";

if (function_exists('sa_aacscwc_offers_changed')) {
    sa_aacscwc_offers_changed();
}
if (class_exists(\MutisiteShop\PageCache\Page_Cache::class)) {
    \MutisiteShop\PageCache\Page_Cache::instance()->purge(false, 'Configured Store C annual campaigns and auto-apply coupons');
    echo "PURGED Store C page cache\n";
}
