<?php
/**
 * Single Product Page (PDP) enhancements for JerseySmiths.
 *
 * Preserves standard WooCommerce variation form & hooks (so Product Personalization
 * plugin renders seamlessly on woocommerce_before_add_to_cart_button), adds semantic
 * badges, sibling colorway switcher, Fit & Craft guidance, Size Guide modal, Auto Apply
 * Coupons offer cards, and Same-Team cross-sell strip.
 *
 * @package JerseySmiths
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

// Keep WooCommerce single product summary clean and focused
remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40);
remove_action('woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20);
add_filter('woocommerce_product_description_heading', '__return_empty_string');

/**
 * 0b. Replace the shared single-input personalization markup on Store C with a
 *     Pitch Atelier two-field (Name + Number) custom printing studio while keeping
 *     100% compatibility with MutisiteShop\ProductPersonalization (Cart, Checkout,
 *     Order Meta, Order Hub, and Emails).
 */
add_action('wp', static function (): void {
    if (class_exists(\MutisiteShop\ProductPersonalization\Personalization::class)) {
        remove_action(
            'woocommerce_before_add_to_cart_button',
            [\MutisiteShop\ProductPersonalization\Personalization::class, 'render_input'],
            10
        );
    }
}, 20);

/**
 * Check whether a product requires custom name & number personalization.
 */
function js_product_requires_personalization(?WC_Product $product): bool {
    if (!$product instanceof WC_Product) {
        return false;
    }
    if ($product->is_type('variation')) {
        $product = wc_get_product($product->get_parent_id()) ?: null;
    }
    if (!$product instanceof WC_Product || !$product->is_type(['simple', 'variable'])) {
        return false;
    }
    return $product->get_meta('_msp_personalization_enabled') === 'yes';
}

/**
 * Compose standardized personalization_text from Name and Number inputs.
 */
function js_format_personalization_parts(string $raw_name, string $raw_number): string {
    $name   = preg_replace('/[\p{Cc}<>]+/u', '', $raw_name);
    $name   = trim((string) preg_replace('/\s+/u', ' ', (string) $name));
    if (mb_strlen($name, 'UTF-8') > 20) {
        $name = mb_substr($name, 0, 20, 'UTF-8');
    }

    $number = preg_replace('/[^0-9]/', '', $raw_number);
    $number = substr((string) $number, 0, 2);

    if ($name !== '' && $number !== '') {
        return 'Name: ' . $name . ' | Number: ' . $number;
    }
    if ($name !== '') {
        return 'Name: ' . $name;
    }
    if ($number !== '') {
        return 'Number: ' . $number;
    }
    return '';
}

add_action('woocommerce_before_add_to_cart_button', static function (): void {
    global $product;
    if (!$product instanceof WC_Product || !js_product_requires_personalization($product)) {
        return;
    }

    // Preserve submitted inputs if WooCommerce returns to PDP (e.g. missing size selection)
    $prefill_name   = isset($_POST['js_custom_name']) ? sanitize_text_field((string) wp_unslash($_POST['js_custom_name'])) : '';
    $prefill_number = isset($_POST['js_custom_number']) ? preg_replace('/[^0-9]/', '', (string) wp_unslash($_POST['js_custom_number'])) : '';
    $prefill_number = substr((string) $prefill_number, 0, 2);
    $prefill_full   = js_format_personalization_parts($prefill_name, $prefill_number);
    ?>
    <div class="js-custom-print-box" data-js-custom-print>
        <div class="js-custom-print-box__head">
            <div class="js-custom-print-box__title-wrap">
                <svg class="js-custom-print-box__ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23Z"/>
                </svg>
                <span class="js-custom-print-box__title"><?php esc_html_e('Custom Name & Number', 'jerseysmiths'); ?></span>
                <span class="js-custom-print-box__req"><?php esc_html_e('Required', 'jerseysmiths'); ?></span>
            </div>
            <div class="js-custom-print-preview<?php echo $prefill_full !== '' ? ' has-value' : ''; ?>" data-js-print-preview aria-live="polite">
                <?php if ($prefill_full !== '') : ?>
                    <?php if ($prefill_name !== '') : ?>
                        <span class="js-custom-print-preview__name"><?php echo esc_html($prefill_name); ?></span>
                    <?php endif; ?>
                    <?php if ($prefill_number !== '') : ?>
                        <span class="js-custom-print-preview__num">#<?php echo esc_html($prefill_number); ?></span>
                    <?php endif; ?>
                <?php else : ?>
                    <span class="js-custom-print-preview__placeholder"><?php esc_html_e('Back print preview', 'jerseysmiths'); ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="js-custom-print-grid">
            <div class="js-custom-field">
                <label class="js-custom-field__label" for="js-custom-name">
                    <span><?php esc_html_e('Name', 'jerseysmiths'); ?></span>
                    <span class="js-custom-field__meta" data-js-name-count><?php echo esc_html((string) mb_strlen($prefill_name, 'UTF-8')); ?>/20</span>
                </label>
                <input
                    type="text"
                    id="js-custom-name"
                    name="js_custom_name"
                    class="js-custom-field__input"
                    value="<?php echo esc_attr($prefill_name); ?>"
                    maxlength="20"
                    placeholder="<?php esc_attr_e('e.g. MESSI', 'jerseysmiths'); ?>"
                    autocomplete="off"
                    spellcheck="false"
                    aria-describedby="js-custom-print-help"
                >
            </div>

            <div class="js-custom-field js-custom-field--number">
                <label class="js-custom-field__label" for="js-custom-number">
                    <span><?php esc_html_e('Number', 'jerseysmiths'); ?></span>
                    <span class="js-custom-field__meta">0–99</span>
                </label>
                <input
                    type="text"
                    id="js-custom-number"
                    name="js_custom_number"
                    class="js-custom-field__input js-custom-field__input--number"
                    value="<?php echo esc_attr($prefill_number); ?>"
                    inputmode="numeric"
                    pattern="[0-9]{1,2}"
                    maxlength="2"
                    placeholder="<?php esc_attr_e('e.g. 10', 'jerseysmiths'); ?>"
                    autocomplete="off"
                    aria-describedby="js-custom-print-help"
                >
            </div>
        </div>

        <input
            type="hidden"
            id="msp-personalization-text"
            name="personalization_text"
            value="<?php echo esc_attr($prefill_full); ?>"
        >

        <p class="js-custom-print-error" data-js-print-error hidden role="alert">
            <?php esc_html_e('Please enter a name and/or squad number before adding to cart.', 'jerseysmiths'); ?>
        </p>

        <p id="js-custom-print-help" class="js-custom-print-help">
            <?php esc_html_e('Enter name (max 20 chars) and/or number (0–99) as you want it printed. Custom jerseys ship in 2–5 business days.', 'jerseysmiths'); ?>
        </p>
    </div>
    <?php
}, 10);

/**
 * Server-side composition fallback (runs at priority 5, before Product Personalization's
 * priority 10 validator) so Name + Number still work cleanly even without JS.
 */
add_filter('woocommerce_add_cart_item_data', static function (array $data, int $product_id, int $variation_id): array {
    $product = wc_get_product($variation_id ?: $product_id);
    if (!js_product_requires_personalization($product ?: null)) {
        return $data;
    }

    if (isset($_POST['js_custom_name']) || isset($_POST['js_custom_number'])) {
        $raw_name   = (string) wp_unslash($_POST['js_custom_name'] ?? '');
        $raw_number = (string) wp_unslash($_POST['js_custom_number'] ?? '');
        $composed   = js_format_personalization_parts($raw_name, $raw_number);
        if ($composed !== '') {
            $data['personalization_text'] = $composed;
        }
    }

    return $data;
}, 5, 3);

/**
 * 0. Hide "Additional information" tab and merge product attributes directly inside Description.
 */
add_filter('woocommerce_product_tabs', static function (array $tabs): array {
    unset($tabs['additional_information']);

    if (isset($tabs['description'])) {
        $tabs['description']['callback'] = 'js_render_merged_description_tab';
    } else {
        // Ensure specifications still display if a product only has attributes and no long description
        global $product;
        if ($product instanceof WC_Product && ($product->has_attributes() || $product->has_dimensions() || $product->has_weight())) {
            $tabs = array_merge([
                'description' => [
                    'title'    => __('Description', 'jerseysmiths'),
                    'priority' => 10,
                    'callback' => 'js_render_merged_description_tab',
                ],
            ], $tabs);
        }
    }

    return $tabs;
}, 20);

/**
 * Render Description content followed by a clean Product Specifications section
 * (previously in the hidden Additional Information tab).
 */
function js_render_merged_description_tab(): void {
    global $product;

    echo '<div class="js-pdp-desc-content">';
    the_content();
    echo '</div>';

    if ($product instanceof WC_Product && ($product->has_attributes() || $product->has_dimensions() || $product->has_weight())) {
        ob_start();
        do_action('woocommerce_product_additional_information', $product);
        $specs_html = trim((string) ob_get_clean());
        if ($specs_html !== '') {
            echo '<div class="js-pdp-specs-block">';
            echo '<h3 class="js-pdp-specs-block__title">' . esc_html__('Product Specifications', 'jerseysmiths') . '</h3>';
            echo $specs_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core WooCommerce template output
            echo '</div>';
        }
    }
}

/**
 * 1. Render semantic badges (Version · Audience · Sleeve · Custom) above product H1.
 */
add_action('woocommerce_single_product_summary', static function (): void {
    global $product;
    if (!$product instanceof WC_Product) {
        return;
    }
    $pid       = $product->get_id();
    $cut_slug  = (string) get_post_meta($pid, '_js_cut_slug', true);
    $cut_label = js_first_term_name($pid, 'pa_cut');
    $audience  = js_first_term_name($pid, 'pa_audience');
    $sleeve    = js_first_term_name($pid, 'pa_sleeve');
    $season    = (string) get_post_meta($pid, '_js_season', true);
    $is_custom = get_post_meta($pid, '_js_is_custom', true) === 'yes';

    echo '<div class="js-pdp-badges">';
    if ($cut_label !== '') {
        $cls = $cut_slug === 'player-version' ? 'js-badge js-badge--pine' : 'js-badge js-badge--soft';
        printf('<span class="%s">%s</span>', esc_attr($cls), esc_html($cut_label));
    }
    if ($audience !== '') {
        printf('<span class="js-badge js-badge--soft">%s</span>', esc_html($audience));
    }
    if ($sleeve !== '') {
        printf('<span class="js-badge js-badge--soft">%s</span>', esc_html($sleeve));
    }
    if ($season !== '') {
        printf('<span class="js-badge js-badge--outline">%s</span>', esc_html($season));
    }
    if ($is_custom) {
        printf('<span class="js-badge js-badge--lime">%s</span>', esc_html__('Custom Printable', 'jerseysmiths'));
    }
    echo '</div>';
}, 4);

/**
 * 2. Render sibling colorway switcher before the Add to Cart form.
 */
add_action('woocommerce_single_product_summary', static function (): void {
    global $product;
    if (!$product instanceof WC_Product) {
        return;
    }
    $siblings = js_get_style_group_siblings($product->get_id(), 8);
    if (empty($siblings)) {
        return;
    }
    $current_color = (string) get_post_meta($product->get_id(), '_js_color_label', true);
    ?>
    <div class="js-pdp-swatches">
        <div class="js-pdp-swatches__label">
            <span><?php esc_html_e('Colorway / Edition:', 'jerseysmiths'); ?></span>
            <strong><?php echo esc_html($current_color ?: __('Selected', 'jerseysmiths')); ?></strong>
        </div>
        <div class="js-pdp-swatches__list">
            <?php foreach ($siblings as $sib) : ?>
                <a class="js-pdp-swatch<?php echo $sib['current'] ? ' is-current' : ''; ?>"
                   href="<?php echo esc_url($sib['url']); ?>"
                   title="<?php echo esc_attr($sib['title']); ?>">
                    <span class="js-swatch" style="--swatch: <?php echo esc_attr($sib['hex']); ?>"></span>
                    <span class="js-pdp-swatch__name"><?php echo esc_html($sib['color']); ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
}, 25);

/**
 * 2b. Output variation size specs JSON before the variations form so JS can render
 *     Style B Two-Line Size Cards even when variations exceed WooCommerce's AJAX threshold.
 */
add_action('woocommerce_before_variations_form', static function (): void {
    global $product;
    if (!$product instanceof WC_Product || !$product->is_type('variable')) {
        return;
    }

    $pid        = $product->get_id();
    $size_specs = [];
    if (function_exists('mutisite_product_variation_specs')) {
        $all_specs = mutisite_product_variation_specs($pid);
        if (is_array($all_specs['by_attribute']['pa_size'] ?? null)) {
            foreach ($all_specs['by_attribute']['pa_size'] as $slug => $spec) {
                $clean = trim((string) $spec);
                if ($clean !== '') {
                    $size_specs[sanitize_title((string) $slug)] = $clean;
                }
            }
        }
    }

    $payload = [
        'specs'   => $size_specs,
        'cutSlug' => (string) get_post_meta($pid, '_js_cut_slug', true),
        'audience'=> (string) get_post_meta($pid, '_js_sizing_audience', true),
    ];

    printf(
        '<script type="application/json" class="js-size-specs-data">%s</script>',
        wp_json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP)
    );
}, 5);

/**
 * 3. Add Size Guide trigger button right above the Add to Cart button.
 */
add_action('woocommerce_before_add_to_cart_button', static function (): void {
    ?>
    <div class="js-size-guide-bar">
        <button type="button" class="js-size-guide-trigger" data-js-modal-open="js-size-guide-modal">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 7 7 21"/><path d="M16 3 3 16l5 5L21 8Z"/><path d="m14 5 2 2"/><path d="m11 8 2 2"/><path d="m8 11 2 2"/></svg>
            <span><?php esc_html_e('Size & Fit Guide', 'jerseysmiths'); ?></span>
        </button>
    </div>
    <?php
}, 5);

/**
 * 4. Render Auto Apply Coupons offers + Fit & Craft guide below Add to Cart.
 */
add_action('woocommerce_single_product_summary', static function (): void {
    global $product;
    if (!$product instanceof WC_Product) {
        return;
    }
    $pid           = $product->get_id();
    $cut_slug      = (string) get_post_meta($pid, '_js_cut_slug', true);
    $profile       = js_get_cut_profile($cut_slug);
    $offers        = js_get_store_offers();
    $material      = (string) get_post_meta($pid, '_js_material', true);
    $team          = js_first_term_name($pid, 'pa_team');
    $player_name   = js_first_term_name($pid, 'pa_player');
    $is_custom     = get_post_meta($pid, '_js_is_custom', true) === 'yes'
        || get_post_meta($pid, '_msp_personalization_enabled', true) === 'yes';
    $sizing_aud    = sanitize_key((string) get_post_meta($pid, '_js_sizing_audience', true));
    $has_heat_art  = $cut_slug === 'player-version' || $player_name !== '' || $is_custom;

    $page_link = static function (string $slug): string {
        $p = get_page_by_path($slug);
        return ($p instanceof WP_Post && $p->post_status === 'publish') ? (string) get_permalink($p) : '';
    };
    $size_guide_url = $page_link('size-guide');
    $shipping_url   = $page_link('shipping-policy');
    $returns_url    = $page_link('returns-refunds');

    $wash_care = $has_heat_art
        ? __('Turn inside out and machine wash cold (max 30°C / 86°F) on a gentle cycle with mild liquid detergent. Skip bleach and fabric softeners to preserve heat-applied crests and back name/number prints.', 'jerseysmiths')
        : __('Machine wash cold (30°C / 86°F) inside out with similar colors using mild detergent to protect woven crests, trims, and breathable mesh knit.', 'jerseysmiths');

    $dry_care = $has_heat_art
        ? __('Hang or lay flat to air dry away from direct heat. Do not tumble dry, dry clean, or iron over badges, sponsor marks, or player numbers.', 'jerseysmiths')
        : __('Air dry in shade to retain shape and color depth. If needed, iron on low heat from the inside out and avoid direct contact with emblems.', 'jerseysmiths');

    $fit_care = match (true) {
        $cut_slug === 'player-version' => __('Athletic slim match cut — order one size up if you prefer a classic stadium drape.', 'jerseysmiths'),
        in_array($sizing_aud, ['kids', 'baby'], true) => __('Age-graded youth sizing built for active play — double-check chest and height specs before ordering.', 'jerseysmiths'),
        $sizing_aud === 'women' => __("Contoured women's cut — match your bust measurement against the chart for an ideal fit.", 'jerseysmiths'),
        default => __('True-to-size regular stadium fit designed for everyday wear and matchday layering.', 'jerseysmiths'),
    };

    $dispatch_copy = $is_custom
        ? __('Custom name & number jerseys are printed to order in 2–5 business days before tracked dispatch.', 'jerseysmiths')
        : __('In-stock kits ship within 1–3 business days with end-to-end parcel tracking.', 'jerseysmiths');

    $returns_copy = $is_custom
        ? __('365-day quality guarantee against printing or manufacturing defects. Made-to-order custom shirts receive free replacement or full refund for defects or wrong items.', 'jerseysmiths')
        : __('30-day return & exchange window plus a 365-day quality guarantee against manufacturing defects.', 'jerseysmiths');
    ?>
    <?php if (!empty($offers['cards'])) : ?>
        <div class="js-pdp-offers" aria-label="<?php esc_attr_e('Store offers', 'jerseysmiths'); ?>">
            <?php foreach ($offers['cards'] as $offer) : ?>
                <div class="js-offer-card js-offer-card--<?php echo esc_attr((string) ($offer['kind'] ?? 'discount')); ?>">
                    <strong><?php echo esc_html((string) ($offer['title'] ?? '')); ?></strong>
                    <span><?php echo esc_html((string) ($offer['detail'] ?? '')); ?></span>
                </div>
            <?php endforeach; ?>
            <?php if ($offers['note'] !== '') : ?>
                <p class="js-pdp-offers__note"><?php echo esc_html($offers['note']); ?></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="js-fit-box">
        <div class="js-fit-box__title"><?php echo esc_html($profile['title']); ?></div>
        <ul class="js-fit-box__list">
            <li><strong><?php esc_html_e('Fit:', 'jerseysmiths'); ?></strong> <?php echo esc_html($profile['fit']); ?></li>
            <li><strong><?php esc_html_e('Craft:', 'jerseysmiths'); ?></strong> <?php echo esc_html($profile['craft']); ?></li>
            <?php if ($material !== '') : ?>
                <li><strong><?php esc_html_e('Fabric:', 'jerseysmiths'); ?></strong> <?php echo esc_html($material); ?></li>
            <?php endif; ?>
        </ul>
    </div>

    <div class="js-pdp-accordions">
        <details class="js-pdp-acc">
            <summary class="js-pdp-acc__head">
                <span><?php esc_html_e('Care, Washing & Sizing Advice', 'jerseysmiths'); ?></span>
                <span class="js-pdp-acc__icon" aria-hidden="true"></span>
            </summary>
            <div class="js-pdp-acc__body">
                <ul class="js-pdp-acc__list">
                    <li><strong><?php esc_html_e('Washing:', 'jerseysmiths'); ?></strong> <?php echo esc_html($wash_care); ?></li>
                    <li><strong><?php esc_html_e('Drying & Ironing:', 'jerseysmiths'); ?></strong> <?php echo esc_html($dry_care); ?></li>
                    <li>
                        <strong><?php esc_html_e('Sizing:', 'jerseysmiths'); ?></strong>
                        <?php echo esc_html($fit_care); ?>
                        <?php if ($size_guide_url !== '') : ?>
                            <a href="<?php echo esc_url($size_guide_url); ?>"><?php esc_html_e('Full Size Guide →', 'jerseysmiths'); ?></a>
                        <?php endif; ?>
                    </li>
                </ul>
            </div>
        </details>

        <details class="js-pdp-acc">
            <summary class="js-pdp-acc__head">
                <span><?php esc_html_e('Worldwide Shipping & Returns', 'jerseysmiths'); ?></span>
                <span class="js-pdp-acc__icon" aria-hidden="true"></span>
            </summary>
            <div class="js-pdp-acc__body">
                <ul class="js-pdp-acc__list">
                    <li><strong><?php esc_html_e('Processing:', 'jerseysmiths'); ?></strong> <?php echo esc_html($dispatch_copy); ?></li>
                    <li>
                        <strong><?php esc_html_e('Delivery:', 'jerseysmiths'); ?></strong>
                        <?php esc_html_e('Tracked worldwide shipping in 7–15 calendar days with duties & taxes included.', 'jerseysmiths'); ?>
                        <?php if (!empty($offers['shipping'])) : ?>
                            <?php echo ' ' . esc_html($offers['shipping']) . '.'; ?>
                        <?php endif; ?>
                    </li>
                    <li><strong><?php esc_html_e('Returns & Guarantee:', 'jerseysmiths'); ?></strong> <?php echo esc_html($returns_copy); ?></li>
                </ul>
                <?php if ($shipping_url !== '' || $returns_url !== '') : ?>
                    <div class="js-pdp-acc__links">
                        <?php if ($shipping_url !== '') : ?>
                            <a href="<?php echo esc_url($shipping_url); ?>"><?php esc_html_e('Shipping Policy', 'jerseysmiths'); ?></a>
                        <?php endif; ?>
                        <?php if ($returns_url !== '') : ?>
                            <a href="<?php echo esc_url($returns_url); ?>"><?php esc_html_e('Returns & Refunds', 'jerseysmiths'); ?></a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </details>
    </div>

    <div class="js-pdp-meta-strip">
        <?php if ($team !== '') : ?>
            <span><strong><?php esc_html_e('Team:', 'jerseysmiths'); ?></strong> <?php echo esc_html($team); ?></span>
        <?php endif; ?>
        <?php if ($product->get_sku()) : ?>
            <span><strong><?php esc_html_e('SKU:', 'jerseysmiths'); ?></strong> <?php echo esc_html($product->get_sku()); ?></span>
        <?php endif; ?>
    </div>
    <?php
}, 38);

/**
 * 5. Same-Team "Complete the Kit" cross-sell strip below product tabs.
 */
add_action('woocommerce_after_single_product_summary', static function (): void {
    global $product;
    if (!$product instanceof WC_Product) {
        return;
    }
    $pid       = $product->get_id();
    $team_name = js_first_term_name($pid, 'pa_team');
    $team_terms = taxonomy_exists('pa_team') ? get_the_terms($pid, 'pa_team') : [];
    $team_slug = (!is_wp_error($team_terms) && !empty($team_terms)) ? $team_terms[0]->slug : '';

    $args = [
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => 4,
        'post__not_in'   => [$pid],
        'no_found_rows'  => true,
        'orderby'        => 'rand',
    ];
    if ($team_slug !== '') {
        $args['tax_query'] = [[
            'taxonomy' => 'pa_team',
            'field'    => 'slug',
            'terms'    => [$team_slug],
        ]];
    }

    $q = new WP_Query($args);
    if (!$q->have_posts()) {
        return;
    }
    ?>
    <section class="js-related-section">
        <div class="js-section-head">
            <h2>
                <?php
                echo $team_name !== ''
                    ? esc_html(sprintf(__('More %s Kits & Gear', 'jerseysmiths'), $team_name))
                    : esc_html__('You May Also Like', 'jerseysmiths');
                ?>
            </h2>
            <?php if ($team_slug !== '') : ?>
                <a class="js-text-link" href="<?php echo esc_url(js_category_url($team_slug)); ?>">
                    <?php esc_html_e('View full team collection →', 'jerseysmiths'); ?>
                </a>
            <?php endif; ?>
        </div>
        <div class="js-product-grid js-product-grid--4">
            <?php
            while ($q->have_posts()) {
                $q->the_post();
                $rel = wc_get_product(get_the_ID());
                if ($rel instanceof WC_Product) {
                    js_render_product_card($rel);
                }
            }
            wp_reset_postdata();
            ?>
        </div>
    </section>
    <?php
}, 22);

/**
 * 6. Output reusable accessible Size Guide modal in footer on product pages,
 *    prioritizing and highlighting the chart matching `_js_sizing_audience`.
 */
add_action('wp_footer', static function (): void {
    if (!function_exists('is_product') || !is_product()) {
        return;
    }

    $pid      = (int) get_queried_object_id();
    $audience = $pid > 0 ? sanitize_key((string) get_post_meta($pid, '_js_sizing_audience', true)) : '';

    $sections = [
        'men' => [
            'title'   => __("Men's / Unisex Jerseys", 'jerseysmiths'),
            'headers' => ['Size', 'Chest (in)', 'Chest (cm)', 'Height (cm)'],
            'rows'    => [
                ['XS',  '34–36', '86–91',   '160–167'],
                ['S',   '34–36', '86–91',   '167–173'],
                ['M',   '38–40', '97–102',  '173–178'],
                ['L',   '42–44', '107–112', '178–183'],
                ['XL',  '46–48', '117–122', '183–188'],
                ['2XL', '50–52', '127–132', '188–194'],
                ['3XL', '54–56', '137–142', '194–200'],
            ],
        ],
        'women' => [
            'title'   => __("Women's Jerseys", 'jerseysmiths'),
            'headers' => ['Size', 'Bust (in)', 'Bust (cm)', 'US Dress'],
            'rows'    => [
                ['XS',  '30', '76',  '0–2'],
                ['S',   '32', '81',  '4–6'],
                ['M',   '34', '86',  '8–10'],
                ['L',   '36', '91',  '12–14'],
                ['XL',  '38', '97',  '16–18'],
                ['2XL', '40', '102', '20–22'],
            ],
        ],
        'kids' => [
            'title'   => __('Kids & Youth Kits', 'jerseysmiths'),
            'headers' => ['Age Size', 'Chest / Spec', 'Height (cm)'],
            'rows'    => [
                ['5–6Y',   '66 cm',        '110–116'],
                ['7–8Y',   '71 cm',        '122–128'],
                ['9–10Y',  '76 cm',        '134–140'],
                ['11–12Y', '81 cm',        '146–152'],
                ['13–14Y', '86 cm',        '158–164'],
                ['15–16Y', '34–36" Chest', '165–172'],
            ],
        ],
        'baby' => [
            'title'   => __('Toddler & Baby Kits', 'jerseysmiths'),
            'headers' => ['Age Size', 'Height (cm)', 'Approx. Age'],
            'rows'    => [
                ['1–2Y', '86–92 cm',  '12–24 months'],
                ['2–3Y', '92–98 cm',  '2–3 years'],
                ['3–4Y', '98–104 cm', '3–4 years'],
            ],
        ],
    ];

    // Move the matching audience table to the top when known
    if ($audience !== '' && isset($sections[$audience])) {
        $matched = [$audience => $sections[$audience]];
        unset($sections[$audience]);
        $sections = $matched + $sections;
    }
    ?>
    <div id="js-size-guide-modal" class="js-modal" hidden role="dialog" aria-modal="true" aria-labelledby="js-size-guide-title">
        <div class="js-modal__backdrop" data-js-modal-close></div>
        <div class="js-modal__panel">
            <div class="js-modal__head">
                <h2 id="js-size-guide-title"><?php esc_html_e('Soccer Jersey Size & Fit Guide', 'jerseysmiths'); ?></h2>
                <button type="button" class="js-modal__close" data-js-modal-close aria-label="<?php esc_attr_e('Close', 'jerseysmiths'); ?>">×</button>
            </div>
            <div class="js-modal__body">
                <p class="js-modal__tip">
                    <strong><?php esc_html_e('Fit Tip:', 'jerseysmiths'); ?></strong>
                    <?php esc_html_e('Fan Version (Stadium) fits true to size. Player Version (Authentic) has an athletic slim cut — size up 1 size if you prefer a relaxed fit.', 'jerseysmiths'); ?>
                </p>

                <?php foreach ($sections as $key => $sec) : ?>
                    <?php $is_match = ($key === $audience); ?>
                    <div class="js-size-section<?php echo $is_match ? ' js-size-section--active' : ''; ?>">
                        <div class="js-size-section__head">
                            <h3><?php echo esc_html($sec['title']); ?></h3>
                            <?php if ($is_match) : ?>
                                <span class="js-badge js-badge--pine"><?php esc_html_e('Matches this item', 'jerseysmiths'); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="js-table-wrap">
                            <table class="js-size-table">
                                <thead>
                                    <tr>
                                        <?php foreach ($sec['headers'] as $th) : ?>
                                            <th><?php echo esc_html($th); ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($sec['rows'] as $row) : ?>
                                        <tr>
                                            <?php foreach ($row as $td) : ?>
                                                <td><?php echo esc_html($td); ?></td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php
});
