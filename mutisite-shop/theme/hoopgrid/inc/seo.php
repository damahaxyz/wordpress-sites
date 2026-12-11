<?php
/**
 * Technical SEO enhancements for HoopGrid (complements seo-control without duplicating tags):
 * 1. Crawl-budget protection: noindex, follow on faceted/filtered/sorted archive URLs & /track-order/.
 * 2. Shop archive (is_shop) meta description & og:description (seo-control handles canonical/title/og:image).
 * 3. FAQPage JSON-LD appended into seo-control's shared @graph on Homepage and /faq/.
 * 4. WooCommerce Product Offer JSON-LD enrichment (shippingDetails + hasMerchantReturnPolicy).
 *
 * @package HoopGrid
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Helper: detect whether current shop/archive request has active facet, price, or sort query params.
 */
function hoopgrid_is_filtered_or_sorted_archive(): bool {
    if (!function_exists('is_shop') || !function_exists('is_product_taxonomy')) {
        return false;
    }
    if (!is_shop() && !is_product_taxonomy()) {
        return false;
    }
    $params = [
        'hg_player',
        'hg_color',
        'hg_color_family',
        'hg_cut',
        'hg_edition',
        'hg_audience',
        'hg_season',
        'hg_price',
        'min_price',
        'max_price',
        'orderby',
    ];
    foreach ($params as $key) {
        if (isset($_GET[$key]) && $_GET[$key] !== '' && $_GET[$key] !== []) {
            return true;
        }
    }
    return false;
}

/**
 * Helper: check if the current /shop/ request matches a whitelisted Featured Collection URL.
 */
function hoopgrid_is_featured_collection_request(): bool {
    if (!function_exists('hoopgrid_current_shop_collection')) {
        return false;
    }
    return !empty(hoopgrid_current_shop_collection(false));
}

/**
 * 1. Protect crawl budget: noindex, follow on multi-facet/sorted archive URLs and /track-order/,
 *    while allowing curated single-facet Featured Collections (edition / cut / audience) to index.
 */
add_filter('wp_robots', static function (array $robots): array {
    if (is_page('track-order') || (hoopgrid_is_filtered_or_sorted_archive() && !hoopgrid_is_featured_collection_request())) {
        $robots['noindex'] = true;
        $robots['follow']  = true;
        unset($robots['index'], $robots['max-image-preview']);
    }
    return $robots;
}, 25);

/**
 * 1b. Connect HoopGrid curated collections & Shop defaults to SEO Control (title, meta description, breadcrumbs, OG fallback).
 */
add_filter('seo_control_default_og_image', static function (string $image): string {
    return $image !== '' ? $image : get_theme_file_uri('assets/hero/hero-flagship.webp');
});

add_filter('seo_control_product_description_facts', static function (array $facts, WC_Product $product): array {
    if (get_post_meta($product->get_id(), '_msp_personalization_enabled', true) === 'yes') {
        array_unshift($facts, __('Custom name & number preview available.', 'hoopgrid'));
    }
    return $facts;
}, 10, 2);

add_filter('seo_control_shop_seo_title', static function (string $title, string $featured, array $query): string {
    if ($title !== '') {
        return $title;
    }
    if (empty($query)) {
        $shop_id = function_exists('wc_get_page_id') ? (int) wc_get_page_id('shop') : 0;
        if ($shop_id > 0) {
            $saved = trim(sanitize_text_field((string) get_post_meta($shop_id, '_seo_control_page_seo_title', true)));
            if ($saved !== '') {
                return $saved;
            }
        }
        return __('Shop All NBA Jerseys — 30 Teams, Swingman & Custom', 'hoopgrid');
    }
    if ($featured !== '' && function_exists('hoopgrid_match_shop_collection')) {
        $col = hoopgrid_match_shop_collection($query);
        if (!empty($col['title'])) {
            return (string) $col['title'];
        }
    }
    return '';
}, 10, 3);

add_filter('seo_control_shop_meta_description', static function (string $description, string $featured, array $query): string {
    if ($description !== '') {
        return $description;
    }
    if (empty($query)) {
        $shop_id = function_exists('wc_get_page_id') ? (int) wc_get_page_id('shop') : 0;
        if ($shop_id > 0) {
            $saved = trim(sanitize_text_field((string) get_post_meta($shop_id, '_seo_control_page_meta_description', true)));
            if ($saved !== '') {
                return $saved;
            }
        }
        $site_name = trim((string) get_bloginfo('name')) ?: 'HoopVero';
        return sprintf(
            'Shop NBA jerseys across all 30 teams at %s. Filter by player, colorway, edition, Swingman & Fast Break cuts, plus custom name-and-number jerseys.',
            $site_name
        );
    }
    if ($featured !== '' && function_exists('hoopgrid_match_shop_collection')) {
        $col = hoopgrid_match_shop_collection($query);
        if (!empty($col['description'])) {
            return (string) $col['description'];
        }
    }
    return '';
}, 10, 3);

add_filter('seo_control_shop_breadcrumb_item', static function ($item, string $shop_url) {
    if (!function_exists('hoopgrid_current_shop_collection')) {
        return $item;
    }
    $col = hoopgrid_current_shop_collection(false);
    if (empty($col['h1']) || empty($col['param']) || empty($col['slug'])) {
        return $item;
    }
    $clean = add_query_arg([$col['param'] => [$col['slug']]], $shop_url);
    if (class_exists('\SitemapControl\Featured_URLs') && class_exists('\SitemapControl\Settings')) {
        $norm = \SitemapControl\Featured_URLs::normalize([$clean], \SitemapControl\Settings::get());
        if (!empty($norm['urls'][0])) {
            $clean = $norm['urls'][0];
        }
    }
    return [
        'name' => (string) $col['h1'],
        'item' => $clean,
    ];
}, 10, 2);

/**
 * 2. Fallback meta description & og:description on Shop archive ONLY when SEO Control is inactive (prevents duplicates).
 */
add_action('wp_head', static function (): void {
    if (is_preview() || is_paged() || !function_exists('is_shop') || !is_shop()) {
        return;
    }
    if (class_exists('\SitemapControl\Settings') || defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('AIOSEO_VERSION') || defined('SEOPRESS_VERSION')) {
        return;
    }

    $site_name   = trim((string) get_bloginfo('name')) ?: 'HoopVero';
    $shop_id     = function_exists('wc_get_page_id') ? (int) wc_get_page_id('shop') : 0;
    $description = '';

    // Tailor description when a single nav facet (e.g. Hardwood Classics, Swingman) is active on /shop/.
    $active       = function_exists('hoopgrid_get_active_filters') ? hoopgrid_get_active_filters() : [];
    $facet_labels = [];
    foreach (['edition' => 'pa_edition', 'cut' => 'pa_cut', 'player' => 'pa_player', 'audience' => 'pa_audience', 'season' => 'pa_season'] as $key => $tax) {
        if (!empty($active[$key]) && is_array($active[$key]) && taxonomy_exists($tax)) {
            foreach ($active[$key] as $slug) {
                $t = get_term_by('slug', (string) $slug, $tax);
                if ($t instanceof WP_Term && !is_wp_error($t)) {
                    $facet_labels[] = $t->name;
                }
            }
        }
    }
    if (count($facet_labels) === 1) {
        $description = sprintf(
            'Shop %s NBA jerseys at %s. Filter by team, player, colorway, and size, or customize your own name and number.',
            $facet_labels[0],
            $site_name
        );
    }

    // Otherwise check Shop page admin SEO meta / excerpt / content first.
    if ($description === '' && $shop_id > 0) {
        $meta_keys = [
            '_seo_control_meta_description',
            '_seo_control_page_meta_description',
            '_seo_control_page_description',
            '_seo_control_description',
            'courtvoro_seo_description',
        ];
        foreach ($meta_keys as $meta_key) {
            $val = trim(sanitize_text_field((string) get_post_meta($shop_id, $meta_key, true)));
            if ($val !== '') {
                $description = $val;
                break;
            }
        }
        if ($description === '') {
            $shop_post = get_post($shop_id);
            if ($shop_post instanceof WP_Post) {
                $excerpt = trim(sanitize_text_field((string) $shop_post->post_excerpt));
                if ($excerpt !== '') {
                    $description = wp_trim_words($excerpt, 25, '…');
                } else {
                    $content = trim(sanitize_text_field(wp_strip_all_tags((string) $shop_post->post_content)));
                    if ($content !== '') {
                        $description = wp_trim_words($content, 25, '…');
                    }
                }
            }
        }
    }

    if ($description === '') {
        $description = sprintf(
            'Shop NBA jerseys across all 30 teams at %s. Filter by player, colorway, edition, Swingman & Fast Break cuts, plus custom name-and-number jerseys.',
            $site_name
        );
    }

    printf("<meta name=\"description\" content=\"%s\" />\n", esc_attr($description));
    printf("<meta property=\"og:description\" content=\"%s\" />\n", esc_attr($description));
}, 12);

/**
 * 3. Append FAQPage JSON-LD to seo-control's shared @graph (zero duplicate script tags).
 */
add_filter('seo_control_structured_data_graph', static function (array $graph): array {
    $qa_pairs = [];

    if (is_front_page()) {
        $cfg = function_exists('hoopgrid_get_store_settings') ? hoopgrid_get_store_settings() : [
            'free_shipping_mode' => 'none',
            'free_min_str'       => '',
            'flat_cost_str'      => '',
            'promo_summary'      => '',
            'return_days'        => 30,
            'guarantee_days'     => 365,
            'support_email'      => '',
        ];
        if (($cfg['free_shipping_mode'] ?? 'none') === 'threshold' && !empty($cfg['free_min_str'])) {
            $ship_ans = !empty($cfg['flat_cost_str'])
                ? sprintf('Orders of %1$s or more automatically qualify for Free Shipping. Orders under %1$s ship via Standard Express for a flat %2$s.', $cfg['free_min_str'], $cfg['flat_cost_str'])
                : sprintf('Orders of %s or more automatically qualify for Free Shipping. Applicable shipping options are shown at checkout.', $cfg['free_min_str']);
        } elseif (($cfg['free_shipping_mode'] ?? 'none') === 'free') {
            $ship_ans = 'All orders qualify for Free Shipping with no minimum order required.';
        } elseif (!empty($cfg['flat_cost_str'])) {
            $ship_ans = sprintf('Standard Express shipping is a flat %s. Exact shipping options are shown at checkout.', $cfg['flat_cost_str']);
        } else {
            $ship_ans = 'Available shipping options and rates are calculated automatically at checkout.';
        }
        $promo_ans = !empty($cfg['promo_summary'])
            ? sprintf('No code is needed. Qualifying orders automatically receive %s directly in your cart and checkout.', $cfg['promo_summary'])
            : 'Eligible promotional discounts are applied automatically in your cart and checkout whenever an offer is active.';
        $qa_pairs = [
            [
                'q' => 'How much is shipping and do you offer free delivery?',
                'a' => $ship_ans,
            ],
            [
                'q' => 'How do I track my order after checkout?',
                'a' => 'As soon as your order dispatches, we email your tracking details. You can also check your status anytime using your Order ID and billing email on our Track Order page.',
            ],
            [
                'q' => 'Do I need a promo code for volume discounts?',
                'a' => $promo_ans,
            ],
            [
                'q' => 'How does live custom name & number preview work?',
                'a' => 'Open any Custom Jersey product page, enter your name (up to 12 uppercase letters) and number (0–99), and preview the back of your jersey live before adding to cart.',
            ],
            [
                'q' => 'How do I choose between Swingman and Fast Break cuts?',
                'a' => 'Swingman jerseys feature an athletic tailored fit in double-knit mesh, while Fast Break offers a lighter, slightly more relaxed drape. Use the interactive Size Calculator on any product page or check our Size Guide.',
            ],
            [
                'q' => 'Can I edit or cancel a personalized jersey after placing an order?',
                'a' => sprintf('Please email %s with your order number as soon as possible. Changes depend on whether customization has already entered production.', $cfg['support_email']),
            ],
            [
                'q' => 'What is your return and exchange window?',
                'a' => sprintf('Unworn jerseys in original condition can be returned or exchanged within %d days of delivery. Review full eligibility details on our Returns & Refunds page.', (int) $cfg['return_days']),
            ],
            [
                'q' => sprintf('What does the %d-day quality guarantee cover?', (int) $cfg['guarantee_days']),
                'a' => sprintf('Every jersey is backed by our %d-day limited quality guarantee against manufacturing defects in fabric, stitching, or applied graphics.', (int) $cfg['guarantee_days']),
            ],
            [
                'q' => 'How can I contact customer support?',
                'a' => sprintf('Email %s with your order number or sizing question and our team will get back to you promptly.', $cfg['support_email']),
            ],
        ];
    } elseif (is_page('faq')) {
        $post = get_queried_object();
        if ($post instanceof WP_Post && $post->post_content !== '') {
            if (preg_match_all('/<details[^>]*class="[^"]*hg-faq-item[^"]*"[^>]*>.*?<summary>(.*?)<\/summary>.*?<p>(.*?)<\/p>.*?<\/details>/is', $post->post_content, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $m) {
                    $q = trim(wp_strip_all_tags(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                    $a = trim(wp_strip_all_tags(html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                    if ($q !== '' && $a !== '') {
                        $qa_pairs[] = ['q' => $q, 'a' => $a];
                    }
                }
            }
        }
    } elseif (function_exists('hoopgrid_current_shop_collection')) {
        $col = hoopgrid_current_shop_collection(false);
        if (!empty($col['faqs']) && is_array($col['faqs'])) {
            foreach ($col['faqs'] as $faq) {
                $q = trim((string) ($faq[0] ?? ''));
                $a = trim((string) ($faq[1] ?? ''));
                if ($q !== '' && $a !== '') {
                    $qa_pairs[] = ['q' => $q, 'a' => $a];
                }
            }
        }
    }

    if (empty($qa_pairs)) {
        return $graph;
    }

    $entities = [];
    foreach ($qa_pairs as $pair) {
        $entities[] = [
            '@type'          => 'Question',
            'name'           => $pair['q'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text'  => $pair['a'],
            ],
        ];
    }

    if (is_front_page()) {
        $page_url = home_url('/');
    } elseif (function_exists('hoopgrid_current_shop_collection') && !empty($col['param']) && !empty($col['slug'])) {
        $shop_url = function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : home_url('/shop/');
        $page_url = add_query_arg([$col['param'] => [$col['slug']]], $shop_url);
        if (class_exists('\SitemapControl\Featured_URLs') && class_exists('\SitemapControl\Settings')) {
            $norm = \SitemapControl\Featured_URLs::normalize([$page_url], \SitemapControl\Settings::get());
            if (!empty($norm['urls'][0])) {
                $page_url = $norm['urls'][0];
            }
        }
    } else {
        $page_url = (string) get_permalink();
    }
    $graph[]  = [
        '@type'      => 'FAQPage',
        '@id'        => $page_url . '#faq',
        'mainEntity' => $entities,
    ];

    return $graph;
}, 20);

/**
 * 3. Enrich WooCommerce Product Offer JSON-LD with shippingDetails & hasMerchantReturnPolicy.
 */
add_filter('woocommerce_structured_data_product_offer', static function (array $markup_offer, WC_Product $product): array {
    $price_val = 0.0;
    if ($product->is_type('variable')) {
        $price_val = (float) $product->get_variation_price('min', true);
    } else {
        $price_val = (float) $product->get_price();
    }

    $cfg       = function_exists('hoopgrid_get_store_settings') ? hoopgrid_get_store_settings() : ['free_shipping_mode' => 'none', 'free_min' => 0.0, 'flat_cost' => 0.0, 'return_days' => 30];
    $free_mode = (string) ($cfg['free_shipping_mode'] ?? 'none');
    $free_min  = (float) ($cfg['free_min'] ?? 0.0);
    $flat_cost = (float) ($cfg['flat_cost'] ?? 0.0);
    $is_free   = ($free_mode === 'free') || ($free_mode === 'threshold' && $free_min > 0 && $price_val >= $free_min);
    $shipping_cost = $is_free ? '0.00' : number_format($flat_cost, 2, '.', '');
    $currency_code = function_exists('get_woocommerce_currency') ? (string) get_woocommerce_currency() : 'USD';

    if ($is_free || $flat_cost > 0) {
        $markup_offer['shippingDetails'] = [
            '@type'               => 'OfferShippingDetails',
            'shippingRate'        => [
                '@type'    => 'MonetaryAmount',
                'value'    => $shipping_cost,
                'currency' => $currency_code,
            ],
            'shippingDestination' => [
                '@type'          => 'DefinedRegion',
                'addressCountry' => 'US',
            ],
            'deliveryTime'        => [
                '@type'        => 'ShippingDeliveryTime',
                'handlingTime' => [
                    '@type'    => 'QuantitativeValue',
                    'minValue' => 1,
                    'maxValue' => 3,
                    'unitCode' => 'DAY',
                ],
                'transitTime'  => [
                    '@type'    => 'QuantitativeValue',
                    'minValue' => 5,
                    'maxValue' => 10,
                    'unitCode' => 'DAY',
                ],
            ],
        ];
    }

    $markup_offer['hasMerchantReturnPolicy'] = [
        '@type'                => 'MerchantReturnPolicy',
        'applicableCountry'    => 'US',
        'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
        'merchantReturnDays'   => (int) $cfg['return_days'],
        'returnMethod'         => 'https://schema.org/ReturnByMail',
        'returnFees'           => 'https://schema.org/ReturnShippingFees',
    ];

    return $markup_offer;
}, 20, 2);

/**
 * Ensure Product JSON-LD carries store Brand when not already set.
 */
add_filter('woocommerce_structured_data_product', static function (array $markup, WC_Product $product): array {
    if (empty($markup['brand'])) {
        $markup['brand'] = [
            '@type' => 'Brand',
            'name'  => get_bloginfo('name') ?: 'hoopvero',
        ];
    }
    return $markup;
}, 20, 2);
