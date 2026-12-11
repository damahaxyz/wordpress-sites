<?php
/**
 * Native WordPress Customizer settings & live WooCommerce shipping/promo config reader.
 * Reads Free Shipping & Flat Rate live from WooCommerce Shipping Zones (and Auto Apply Coupons'
 * sa_aacscwc_free_shipping_rule), and reads Volume Discounts live from Auto Apply Coupons
 * (sa_aacscwc_promotion_coupons / sa_aacscwc_offer_cards) — never hardcoded.
 *
 * @package HoopGrid
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Format a monetary threshold using WooCommerce currency settings (integers drop .00).
 */
function hoopgrid_format_offer_money(float $amount): string {
    if (function_exists('sa_aacscwc_offer_money')) {
        return sa_aacscwc_offer_money($amount);
    }
    if (function_exists('wc_price')) {
        $decimals = (float) (int) $amount === $amount ? 0 : (function_exists('wc_get_price_decimals') ? wc_get_price_decimals() : 2);
        return html_entity_decode(
            wp_strip_all_tags(wc_price($amount, ['decimals' => $decimals])),
            ENT_QUOTES,
            get_bloginfo('charset') ?: 'UTF-8'
        );
    }
    $sym = function_exists('get_woocommerce_currency_symbol') ? html_entity_decode((string) get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8') : '$';
    return $sym . ((float) (int) $amount === $amount ? (string) (int) $amount : number_format($amount, 2));
}

/**
 * Read live Free Shipping rule & Flat Rate cost from WooCommerce Shipping Zones (including Zone 0).
 *
 * @return array{mode: string, free_min: float, flat_cost: float}
 */
function hoopgrid_get_wc_shipping_defaults(): array {
    $result = [
        'mode'      => 'none',
        'free_min'  => 0.0,
        'flat_cost' => 0.0,
    ];

    // Prefer Auto Apply Coupons' zone-aware rule helper when available.
    if (function_exists('sa_aacscwc_free_shipping_rule')) {
        $rule = sa_aacscwc_free_shipping_rule();
        $mode = (string) ($rule['mode'] ?? 'none');
        $result['mode'] = $mode;
        if ($mode === 'threshold' && isset($rule['minimum'])) {
            $result['free_min'] = (float) $rule['minimum'];
        }
    }

    if (class_exists('WC_Shipping_Zones') && class_exists('WC_Shipping_Zone')) {
        $zones   = WC_Shipping_Zones::get_zones();
        $zones[] = ['zone_id' => 0];
        $found_free = ($result['mode'] !== 'none');
        $found_flat = false;

        foreach ($zones as $z) {
            $zone = new WC_Shipping_Zone((int) ($z['zone_id'] ?? 0));
            foreach ($zone->get_shipping_methods(true) as $method) {
                if (!$found_free && $method->id === 'free_shipping') {
                    $requires = (string) $method->get_option('requires', '');
                    if ($requires === '') {
                        $result['mode']     = 'free';
                        $result['free_min'] = 0.0;
                        $found_free         = true;
                    } elseif (in_array($requires, ['min_amount', 'either', 'both'], true)) {
                        $min = (float) wc_format_decimal($method->get_option('min_amount', 0));
                        $result['mode']     = $min > 0 ? 'threshold' : 'free';
                        $result['free_min'] = $min;
                        $found_free         = true;
                    }
                }
                if (!$found_flat && $method->id === 'flat_rate') {
                    $cost = $method->get_option('cost', '');
                    if (is_numeric($cost)) {
                        $result['flat_cost'] = (float) $cost;
                        $found_flat          = true;
                    }
                }
            }
            if ($found_free && $found_flat) {
                break;
            }
        }
    }

    return $result;
}

/**
 * Read live auto-apply discount tiers directly from Auto Apply Coupons for WooCommerce.
 *
 * @return array<int, array{min: float, max: float, short_label: string, pill: string}>
 */
function hoopgrid_get_live_discount_tiers(): array {
    $tiers = [];

    if (function_exists('sa_aacscwc_promotion_coupons')) {
        foreach (sa_aacscwc_promotion_coupons() as $coupon) {
            if (!$coupon instanceof WC_Coupon) {
                continue;
            }
            $amount = (float) $coupon->get_amount();
            if ($amount <= 0) {
                continue;
            }
            $min  = (float) $coupon->get_minimum_amount();
            $max  = (float) $coupon->get_maximum_amount();
            $type = (string) $coupon->get_discount_type();

            if ($type === 'percent') {
                $amt_str     = (float) (int) $amount === $amount ? (string) (int) $amount : rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.');
                $short_label = $amt_str . '% OFF';
            } else {
                $short_label = hoopgrid_format_offer_money($amount) . ' OFF';
            }

            if ($max > 0 && $min > 0) {
                $pill = sprintf('%s %s–%s', $short_label, hoopgrid_format_offer_money($min), hoopgrid_format_offer_money($max));
            } elseif ($min > 0) {
                $pill = sprintf('%s %s+', $short_label, hoopgrid_format_offer_money($min));
            } else {
                $pill = $short_label;
            }

            $tiers[] = [
                'min'         => $min,
                'max'         => $max,
                'short_label' => $short_label,
                'pill'        => $pill,
            ];
        }
    } elseif (function_exists('sa_aacscwc_offer_cards')) {
        foreach (sa_aacscwc_offer_cards() as $card) {
            if (($card['kind'] ?? '') !== 'discount') {
                continue;
            }
            $short_label = trim((string) ($card['title'] ?? ''));
            $detail      = trim((string) ($card['detail'] ?? ''));
            if ($short_label === '') {
                continue;
            }
            $min = 0.0;
            if (preg_match('/([0-9]+(?:\.[0-9]+)?)/', $detail, $m)) {
                $min = (float) $m[1];
            }
            $clean_detail = preg_replace('/^Orders\s+/i', '', $detail);
            $pill         = $clean_detail !== '' && stripos($clean_detail, 'No minimum') === false
                ? trim($short_label . ' ' . $clean_detail)
                : $short_label;

            $tiers[] = [
                'min'         => $min,
                'max'         => 0.0,
                'short_label' => $short_label,
                'pill'        => $pill,
            ];
        }
    }

    usort($tiers, static fn(array $a, array $b): int => $a['min'] <=> $b['min']);
    return $tiers;
}

/**
 * Unified store settings combining live WooCommerce shipping rules, live Auto Apply Coupons,
 * and Customizer settings.
 *
 * @return array{
 *   currency_symbol: string,
 *   free_shipping_mode: string,
 *   free_min: float,
 *   free_min_str: string,
 *   free_shipping_label: string,
 *   free_shipping_detail: string,
 *   flat_cost: float,
 *   flat_cost_str: string,
 *   discount_tiers: array<int, array{min: float, max: float, short_label: string, pill: string}>,
 *   promo_tier_1: string,
 *   promo_tier_2: string,
 *   promo_summary: string,
 *   promo_note: string,
 *   return_days: int,
 *   guarantee_days: int,
 *   support_email: string,
 *   popular_searches_raw: string
 * }
 */
function hoopgrid_get_store_settings(): array {
    static $memo = null;
    if (is_array($memo)) {
        return $memo;
    }

    $currency_symbol = function_exists('get_woocommerce_currency_symbol')
        ? html_entity_decode((string) get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8')
        : '$';

    $wc_ship    = hoopgrid_get_wc_shipping_defaults();
    $free_mode  = $wc_ship['mode'];
    $free_min   = $wc_ship['free_min'];
    $flat_cost  = $wc_ship['flat_cost'];

    $free_min_str         = $free_mode === 'threshold' && $free_min > 0 ? hoopgrid_format_offer_money($free_min) : '';
    $flat_cost_str        = $flat_cost > 0 ? hoopgrid_format_offer_money($flat_cost) : '';
    $free_shipping_label  = '';
    $free_shipping_detail = '';

    if ($free_mode === 'threshold' && $free_min_str !== '') {
        $free_shipping_label  = sprintf(__('Free Shipping %s+', 'hoopgrid'), $free_min_str);
        $free_shipping_detail = sprintf(__('Orders %s+', 'hoopgrid'), $free_min_str);
    } elseif ($free_mode === 'free') {
        $free_shipping_label  = __('Free Shipping', 'hoopgrid');
        $free_shipping_detail = __('No minimum order', 'hoopgrid');
    } elseif ($free_mode === 'regional') {
        $free_shipping_label  = __('Free Shipping on Eligible Orders', 'hoopgrid');
        $free_shipping_detail = __('Eligible destinations', 'hoopgrid');
    }

    $discount_tiers = hoopgrid_get_live_discount_tiers();
    $tier_pills     = array_values(array_filter(array_map(static fn(array $t): string => $t['pill'], $discount_tiers)));

    $promo_summary = '';
    if (count($tier_pills) === 1) {
        $promo_summary = $tier_pills[0];
    } elseif (count($tier_pills) > 1) {
        $last          = array_pop($tier_pills);
        $promo_summary = implode(', ', $tier_pills) . ' and ' . $last;
    }

    $promo_note_override = trim((string) get_theme_mod('hg_promo_note', ''));
    $promo_note          = !empty($discount_tiers)
        ? ($promo_note_override !== '' ? $promo_note_override : __('Auto-Applied at Cart', 'hoopgrid'))
        : '';

    $return_days    = max(1, (int) get_theme_mod('hg_return_days', 30));
    $guarantee_days = max(1, (int) get_theme_mod('hg_guarantee_days', 365));

    $host          = (string) wp_parse_url(home_url(), PHP_URL_HOST);
    $root_host     = preg_replace('/^www\./i', '', $host);
    $default_email = 'service@' . ($root_host ?: 'example.com');
    $support_email = sanitize_email((string) get_theme_mod('hg_support_email', $default_email));
    if ($support_email === '') {
        $support_email = $default_email;
    }

    $memo = [
        'currency_symbol'      => $currency_symbol,
        'free_shipping_mode'   => $free_mode,
        'free_min'             => $free_min,
        'free_min_str'         => $free_min_str,
        'free_shipping_label'  => $free_shipping_label,
        'free_shipping_detail' => $free_shipping_detail,
        'flat_cost'            => $flat_cost,
        'flat_cost_str'        => $flat_cost_str,
        'discount_tiers'       => $discount_tiers,
        'promo_tier_1'         => $discount_tiers[0]['pill'] ?? '',
        'promo_tier_2'         => $discount_tiers[1]['pill'] ?? '',
        'promo_summary'        => $promo_summary,
        'promo_note'           => $promo_note,
        'return_days'          => $return_days,
        'guarantee_days'       => $guarantee_days,
        'support_email'        => $support_email,
        'popular_searches_raw' => (string) get_theme_mod('hg_popular_searches', ''),
    ];

    return $memo;
}

/**
 * Register Appearance -> Customize -> Storefront Promotions & Search controls.
 */
add_action('customize_register', static function (WP_Customize_Manager $wp_customize): void {
    $wp_customize->add_section('hoopgrid_storefront', [
        'title'       => __('Storefront Promotions & Search', 'hoopgrid'),
        'description' => __('Free shipping thresholds and auto-apply discount tiers are synced automatically from WooCommerce Shipping Zones and Auto Apply Coupons.', 'hoopgrid'),
        'priority'    => 35,
    ]);

    $host          = (string) wp_parse_url(home_url(), PHP_URL_HOST);
    $root_host     = preg_replace('/^www\./i', '', $host);
    $default_email = 'service@' . ($root_host ?: 'example.com');

    $text_fields = [
        'hg_promo_note' => [
            'label'   => __('Announcement Promo Note (optional)', 'hoopgrid'),
            'default' => '',
        ],
        'hg_support_email' => [
            'label'   => __('Customer Support Email', 'hoopgrid'),
            'default' => $default_email,
        ],
    ];

    foreach ($text_fields as $id => $cfg) {
        $wp_customize->add_setting($id, [
            'default'           => $cfg['default'],
            'sanitize_callback' => $id === 'hg_support_email' ? 'sanitize_email' : 'sanitize_text_field',
        ]);
        $wp_customize->add_control($id, [
            'label'   => $cfg['label'],
            'section' => 'hoopgrid_storefront',
            'type'    => 'text',
        ]);
    }

    $wp_customize->add_setting('hg_return_days', [
        'default'           => 30,
        'sanitize_callback' => 'absint',
    ]);
    $wp_customize->add_control('hg_return_days', [
        'label'   => __('Return Window (Days)', 'hoopgrid'),
        'section' => 'hoopgrid_storefront',
        'type'    => 'number',
    ]);

    $wp_customize->add_setting('hg_guarantee_days', [
        'default'           => 365,
        'sanitize_callback' => 'absint',
    ]);
    $wp_customize->add_control('hg_guarantee_days', [
        'label'   => __('Quality Guarantee (Days)', 'hoopgrid'),
        'section' => 'hoopgrid_storefront',
        'type'    => 'number',
    ]);

    $wp_customize->add_setting('hg_popular_searches', [
        'default'           => "LeBron James\nStephen Curry\nKobe Bryant\nMichael Jordan\nCity Edition\nHardwood Classics\nCustom Jerseys\nYouth Jerseys",
        'sanitize_callback' => 'sanitize_textarea_field',
    ]);
    $wp_customize->add_control('hg_popular_searches', [
        'label'       => __('Popular Searches (one term per line)', 'hoopgrid'),
        'description' => __('Shown as quick-pick chips when shoppers click the header search bar.', 'hoopgrid'),
        'section'     => 'hoopgrid_storefront',
        'type'        => 'textarea',
    ]);
});
