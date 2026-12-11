<?php
/**
 * Pitch Atelier static page shortcodes & dynamic components for JerseySmiths.
 *
 * - [js_shipping_rates]  : Live WooCommerce shipping zones/rates + free shipping rule (zero hardcoded fees)
 * - [js_contact_form]    : Interactive mailto: composer form with webmail copy fallback (Page-Cache safe)
 * - [js_size_guide_page] : Full interactive Men/Women/Kids/Baby Size Guide + Fan vs Player + Care guide
 * - [js_follow_us_page]  : Community & Social Channels hub (easy config when handles go live)
 *
 * @package JerseySmiths
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

const JS_SUPPORT_EMAIL = 'support@jerseysmiths.com';

/**
 * Centralized social channel registry — fill in real URLs when accounts launch
 * to automatically turn "Launching Soon" cards into live links.
 */
function js_get_social_channels(): array {
    return [
        [
            'id'     => 'facebook',
            'name'   => 'Facebook',
            'handle' => 'Jersey Smiths',
            'url'    => 'https://www.facebook.com/people/Jersey-Smiths/61597250438116/',
            'pitch'  => __('Follow Jersey Smiths for new jersey releases and store updates.', 'jerseysmiths'),
        ],
        [
            'id'     => 'instagram',
            'name'   => 'Instagram',
            'handle' => '@jerseysmiths',
            'url'    => '',
            'pitch'  => __('Daily 2026 World Cup kit reveals, close-up fabric & crest details, and fan match-day photos.', 'jerseysmiths'),
        ],
        [
            'id'     => 'tiktok',
            'name'   => 'TikTok',
            'handle' => '@jerseysmiths',
            'url'    => '',
            'pitch'  => __('Fan vs. Player version fit try-ons, custom name & number pressing clips, and jersey unboxings.', 'jerseysmiths'),
        ],
        [
            'id'     => 'x',
            'name'   => 'X (Twitter)',
            'handle' => '@jerseysmiths',
            'url'    => '',
            'pitch'  => __('Instant restock alerts, 26/27 club drop announcements, and match-day polls.', 'jerseysmiths'),
        ],
    ];
}

/**
 * Shortcode: [js_shipping_rates]
 * Reads Store C's live WooCommerce shipping zones & methods plus Auto Apply Coupons shipping rule.
 */
add_shortcode('js_shipping_rates', static function (): string {
    $rows = [];

    if (class_exists('WC_Shipping_Zones')) {
        $zones = WC_Shipping_Zones::get_zones();
        // Append Rest of the World (zone 0)
        $rest_zone = WC_Shipping_Zones::get_zone(0);
        if ($rest_zone) {
            $zones[] = [
                'zone_name'        => $rest_zone->get_zone_name(),
                'shipping_methods' => $rest_zone->get_shipping_methods(true),
            ];
        }

        foreach ($zones as $zone) {
            $zone_name = (string) ($zone['zone_name'] ?? __('Worldwide', 'jerseysmiths'));
            $methods   = $zone['shipping_methods'] ?? [];
            foreach ($methods as $method) {
                if (!is_object($method) || (isset($method->enabled) && $method->enabled !== 'yes')) {
                    continue;
                }
                $title = method_exists($method, 'get_title') ? (string) $method->get_title() : '';
                if ($title === '') {
                    continue;
                }

                $cost_label = __('Calculated at checkout', 'jerseysmiths');
                if ($method->id === 'free_shipping') {
                    $min = isset($method->min_amount) ? (float) $method->min_amount : 0.0;
                    $cost_label = $min > 0
                        ? sprintf(__('Free on orders %s+', 'jerseysmiths'), html_entity_decode(wp_strip_all_tags(wc_price($min)), ENT_QUOTES, 'UTF-8'))
                        : __('Free', 'jerseysmiths');
                } elseif (isset($method->cost) && is_numeric($method->cost)) {
                    $c = (float) $method->cost;
                    $cost_label = $c > 0
                        ? html_entity_decode(wp_strip_all_tags(wc_price($c)), ENT_QUOTES, 'UTF-8')
                        : __('Free', 'jerseysmiths');
                }

                $rows[] = [
                    'zone'   => $zone_name,
                    'method' => $title,
                    'cost'   => $cost_label,
                    'eta'    => __('7–15 calendar days', 'jerseysmiths'),
                ];
            }
        }
    }

    $free_copy = function_exists('sa_aacscwc_free_shipping_copy') ? sa_aacscwc_free_shipping_copy() : [];
    $free_note = (is_array($free_copy) && !empty($free_copy['title']))
        ? trim($free_copy['title'] . (!empty($free_copy['detail']) ? ' — ' . $free_copy['detail'] : ''))
        : '';

    ob_start();
    ?>
    <div class="js-shipping-live">
        <?php if ($free_note !== '') : ?>
            <div class="js-callout js-callout--emerald">
                <strong><?php esc_html_e('Active Shipping Offer:', 'jerseysmiths'); ?></strong>
                <span><?php echo esc_html($free_note); ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($rows)) : ?>
            <div class="js-table-wrap">
                <table class="js-policy-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Region', 'jerseysmiths'); ?></th>
                            <th><?php esc_html_e('Method', 'jerseysmiths'); ?></th>
                            <th><?php esc_html_e('Estimated Transit', 'jerseysmiths'); ?></th>
                            <th><?php esc_html_e('Rate', 'jerseysmiths'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r) : ?>
                            <tr>
                                <td><strong><?php echo esc_html($r['zone']); ?></strong></td>
                                <td><?php echo esc_html($r['method']); ?></td>
                                <td><?php echo esc_html($r['eta']); ?></td>
                                <td><?php echo esc_html($r['cost']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else : ?>
            <div class="js-callout">
                <strong><?php esc_html_e('Live Checkout Shipping Rates', 'jerseysmiths'); ?></strong>
                <p><?php esc_html_e('Standard Worldwide Shipping takes 7–15 calendar days after dispatch. Exact shipping fees and any available free-shipping offers are calculated automatically at checkout based on your delivery destination and order subtotal.', 'jerseysmiths'); ?></p>
            </div>
        <?php endif; ?>
    </div>
    <?php
    return (string) ob_get_clean();
});

/**
 * Shortcode: [js_contact_form]
 * Page-Cache-safe interactive mailto: composer with email-client launch + Copy fallback.
 */
add_shortcode('js_contact_form', static function (): string {
    $email = JS_SUPPORT_EMAIL;
    ob_start();
    ?>
    <div class="js-contact-layout">
        <div class="js-contact-main">
            <div class="js-card-panel">
                <div class="js-card-panel__head">
                    <h2><?php esc_html_e('Send Us a Message', 'jerseysmiths'); ?></h2>
                    <p><?php esc_html_e('Fill in the details below and click the button to open a pre-addressed message in your email app.', 'jerseysmiths'); ?></p>
                </div>

                <form id="js-contact-mailto-form" class="js-contact-form" data-email="<?php echo esc_attr($email); ?>" novalidate>
                    <div class="js-form-grid">
                        <div class="js-field">
                            <label for="js-cf-name"><?php esc_html_e('Your Name', 'jerseysmiths'); ?> <span class="js-req">*</span></label>
                            <input id="js-cf-name" name="name" type="text" required autocomplete="name" placeholder="<?php esc_attr_e('Alex Morgan', 'jerseysmiths'); ?>">
                        </div>
                        <div class="js-field">
                            <label for="js-cf-email"><?php esc_html_e('Your Email', 'jerseysmiths'); ?> <span class="js-req">*</span></label>
                            <input id="js-cf-email" name="email" type="email" required autocomplete="email" placeholder="you@example.com">
                        </div>
                    </div>

                    <div class="js-form-grid">
                        <div class="js-field">
                            <label for="js-cf-topic"><?php esc_html_e('Topic', 'jerseysmiths'); ?></label>
                            <select id="js-cf-topic" name="topic">
                                <option value="Order Status & Tracking"><?php esc_html_e('Order Status & Tracking', 'jerseysmiths'); ?></option>
                                <option value="Modify or Cancel Order (Before Dispatch)"><?php esc_html_e('Modify or Cancel Order (Before Dispatch)', 'jerseysmiths'); ?></option>
                                <option value="Sizing & Fit Advice"><?php esc_html_e('Sizing & Fit Advice', 'jerseysmiths'); ?></option>
                                <option value="Custom Name & Number Printing"><?php esc_html_e('Custom Name & Number Printing', 'jerseysmiths'); ?></option>
                                <option value="Returns, Exchanges & Nearest Warehouse"><?php esc_html_e('Returns, Exchanges & Nearest Warehouse', 'jerseysmiths'); ?></option>
                                <option value="365-Day Quality Guarantee"><?php esc_html_e('365-Day Quality Guarantee', 'jerseysmiths'); ?></option>
                                <option value="General Inquiry"><?php esc_html_e('General Inquiry', 'jerseysmiths'); ?></option>
                            </select>
                        </div>
                        <div class="js-field">
                            <label for="js-cf-order"><?php esc_html_e('Order Number (Optional)', 'jerseysmiths'); ?></label>
                            <input id="js-cf-order" name="order" type="text" placeholder="#10482">
                        </div>
                    </div>

                    <div class="js-field">
                        <label for="js-cf-message"><?php esc_html_e('Message', 'jerseysmiths'); ?> <span class="js-req">*</span></label>
                        <textarea id="js-cf-message" name="message" rows="5" required placeholder="<?php esc_attr_e('Tell us your team, size, order number, or how we can help…', 'jerseysmiths'); ?>"></textarea>
                    </div>

                    <div id="js-cf-status" class="js-auth-alert" hidden role="status"></div>

                    <div class="js-contact-form__actions">
                        <button type="submit" class="js-btn js-btn--emerald">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                            <span><?php esc_html_e('Open in Email App →', 'jerseysmiths'); ?></span>
                        </button>
                        <button type="button" id="js-cf-copy" class="js-btn js-btn--outline">
                            <?php esc_html_e('Copy Email & Message', 'jerseysmiths'); ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <aside class="js-contact-aside">
            <div class="js-info-card">
                <span class="js-info-card__tag"><?php esc_html_e('Direct Support', 'jerseysmiths'); ?></span>
                <h3><?php esc_html_e('Customer Care Desk', 'jerseysmiths'); ?></h3>
                <p>
                    <strong><?php esc_html_e('Email:', 'jerseysmiths'); ?></strong>
                    <a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a>
                </p>
                <p>
                    <strong><?php esc_html_e('Hours:', 'jerseysmiths'); ?></strong>
                    <?php esc_html_e('Monday – Friday', 'jerseysmiths'); ?>
                </p>
                <p>
                    <strong><?php esc_html_e('Response Time:', 'jerseysmiths'); ?></strong>
                    <?php esc_html_e('Within 24 hours on business days', 'jerseysmiths'); ?>
                </p>
            </div>

            <div class="js-info-card">
                <span class="js-info-card__tag"><?php esc_html_e('Returns & Warehouses', 'jerseysmiths'); ?></span>
                <h3><?php esc_html_e('Regional Return Address', 'jerseysmiths'); ?></h3>
                <p><?php esc_html_e('To keep return shipping fast and affordable, email our support team with your order number and we will assign the nearest regional warehouse address before you ship.', 'jerseysmiths'); ?></p>
            </div>

            <div class="js-info-card js-info-card--pine">
                <span class="js-info-card__tag"><?php esc_html_e('Quick Links', 'jerseysmiths'); ?></span>
                <h3><?php esc_html_e('Self-Service Help', 'jerseysmiths'); ?></h3>
                <ul class="js-quick-links-list">
                    <li><a href="<?php echo esc_url(js_track_order_url()); ?>"><?php esc_html_e('Track Your Order →', 'jerseysmiths'); ?></a></li>
                    <li><a href="<?php echo esc_url(home_url('/shipping-policy/')); ?>"><?php esc_html_e('Shipping & Delivery Times →', 'jerseysmiths'); ?></a></li>
                    <li><a href="<?php echo esc_url(home_url('/returns-refunds/')); ?>"><?php esc_html_e('30-Day Returns & 365-Day Guarantee →', 'jerseysmiths'); ?></a></li>
                    <li><a href="<?php echo esc_url(home_url('/size-guide/')); ?>"><?php esc_html_e('Jersey Size & Fit Guide →', 'jerseysmiths'); ?></a></li>
                </ul>
            </div>
        </aside>
    </div>
    <?php
    return (string) ob_get_clean();
});

/**
 * Shortcode: [js_size_guide_page]
 * Interactive Size & Fit Guide built directly from Store C's catalog measurements.
 */
add_shortcode('js_size_guide_page', static function (): string {
    ob_start();
    ?>
    <div class="js-editorial-stack">
        <!-- 1. Fan vs Player Cut Comparison -->
        <section class="js-sg-compare">
            <div class="js-sg-cut-card">
                <span class="js-badge js-badge--soft"><?php esc_html_e('Everyday Fit', 'jerseysmiths'); ?></span>
                <h2><?php esc_html_e('Fan Version (Stadium Cut)', 'jerseysmiths'); ?></h2>
                <p><?php esc_html_e('Relaxed straight-cut silhouette made for match-day stands and casual wear. Fits true to your normal T-shirt size with stitched or woven badges and breathable polyester.', 'jerseysmiths'); ?></p>
                <div class="js-sg-tip"><?php esc_html_e('Sizing advice: Choose your regular size.', 'jerseysmiths'); ?></div>
            </div>
            <div class="js-sg-cut-card js-sg-cut-card--pine">
                <span class="js-badge js-badge--lime"><?php esc_html_e('Athletic Slim Fit', 'jerseysmiths'); ?></span>
                <h2><?php esc_html_e('Player Version (Authentic Cut)', 'jerseysmiths'); ?></h2>
                <p><?php esc_html_e('Tapered on-pitch match silhouette crafted from ultra-light engineered knit with heat-applied crests for zero-chafe performance. Hugs the chest and waist closer than Fan cuts.', 'jerseysmiths'); ?></p>
                <div class="js-sg-tip"><?php esc_html_e('Sizing advice: Size up 1 size if between sizes or for a looser drape.', 'jerseysmiths'); ?></div>
            </div>
        </section>

        <!-- 2. Interactive Audience Size Charts -->
        <section class="js-card-panel">
            <div class="js-section-head js-section-head--tabs">
                <div>
                    <h2><?php esc_html_e('Measurement Charts by Audience', 'jerseysmiths'); ?></h2>
                    <p class="js-section-sub"><?php esc_html_e('Matched directly to JerseySmiths product sizing specs. Allow 1–2 cm tolerance for garment manufacturing.', 'jerseysmiths'); ?></p>
                </div>
                <div class="js-tabs" role="tablist" aria-label="<?php esc_attr_e('Size chart audience', 'jerseysmiths'); ?>">
                    <button type="button" class="js-tab is-active" role="tab" aria-selected="true" data-js-tab-target="sg-men"><?php esc_html_e("Men's", 'jerseysmiths'); ?></button>
                    <button type="button" class="js-tab" role="tab" aria-selected="false" data-js-tab-target="sg-women"><?php esc_html_e("Women's", 'jerseysmiths'); ?></button>
                    <button type="button" class="js-tab" role="tab" aria-selected="false" data-js-tab-target="sg-kids"><?php esc_html_e('Kids & Youth', 'jerseysmiths'); ?></button>
                    <button type="button" class="js-tab" role="tab" aria-selected="false" data-js-tab-target="sg-baby"><?php esc_html_e('Toddler & Baby', 'jerseysmiths'); ?></button>
                </div>
            </div>

            <div id="sg-men" data-js-tab-panel>
                <div class="js-table-wrap">
                    <table class="js-policy-table">
                        <thead>
                            <tr><th>Size</th><th>Chest (in)</th><th>Chest (cm)</th><th>Recommended Height (cm)</th><th>Fit Notes</th></tr>
                        </thead>
                        <tbody>
                            <tr><td><strong>XS</strong></td><td>34–36"</td><td>86–91 cm</td><td>160–167 cm</td><td>Trim adult / older youth</td></tr>
                            <tr><td><strong>S</strong></td><td>34–36"</td><td>86–91 cm</td><td>167–173 cm</td><td>Standard Small</td></tr>
                            <tr><td><strong>M</strong></td><td>38–40"</td><td>97–102 cm</td><td>173–178 cm</td><td>Most popular regular fit</td></tr>
                            <tr><td><strong>L</strong></td><td>42–44"</td><td>107–112 cm</td><td>178–183 cm</td><td>Roomy athletic chest</td></tr>
                            <tr><td><strong>XL</strong></td><td>46–48"</td><td>117–122 cm</td><td>183–188 cm</td><td>Generous shoulder & torso</td></tr>
                            <tr><td><strong>2XL</strong></td><td>50–52"</td><td>127–132 cm</td><td>188–194 cm</td><td>Extended chest comfort</td></tr>
                            <tr><td><strong>3XL</strong></td><td>54–56"</td><td>137–142 cm</td><td>194–200 cm</td><td>Relaxed extended sizing</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="sg-women" data-js-tab-panel hidden>
                <div class="js-table-wrap">
                    <table class="js-policy-table">
                        <thead>
                            <tr><th>Size</th><th>Bust (in)</th><th>Bust (cm)</th><th>Approx. US Dress</th><th>Cut</th></tr>
                        </thead>
                        <tbody>
                            <tr><td><strong>XS</strong></td><td>30"</td><td>76 cm</td><td>0–2</td><td>Contoured waist</td></tr>
                            <tr><td><strong>S</strong></td><td>32"</td><td>81 cm</td><td>4–6</td><td>Contoured waist</td></tr>
                            <tr><td><strong>M</strong></td><td>34"</td><td>86 cm</td><td>8–10</td><td>Contoured waist</td></tr>
                            <tr><td><strong>L</strong></td><td>36"</td><td>91 cm</td><td>12–14</td><td>Contoured waist</td></tr>
                            <tr><td><strong>XL</strong></td><td>38"</td><td>97 cm</td><td>16–18</td><td>Contoured waist</td></tr>
                            <tr><td><strong>2XL</strong></td><td>40"</td><td>102 cm</td><td>20–22</td><td>Contoured waist</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="sg-kids" data-js-tab-panel hidden>
                <div class="js-table-wrap">
                    <table class="js-policy-table">
                        <thead>
                            <tr><th>Age Size</th><th>Catalog Spec</th><th>Height Range (cm)</th><th>Typical Age</th></tr>
                        </thead>
                        <tbody>
                            <tr><td><strong>5–6Y</strong></td><td>66 cm Chest</td><td>110–116 cm</td><td>5–6 years</td></tr>
                            <tr><td><strong>7–8Y</strong></td><td>71 cm Chest</td><td>122–128 cm</td><td>7–8 years</td></tr>
                            <tr><td><strong>9–10Y</strong></td><td>76 cm Chest</td><td>134–140 cm</td><td>9–10 years</td></tr>
                            <tr><td><strong>11–12Y</strong></td><td>81 cm Chest</td><td>146–152 cm</td><td>11–12 years</td></tr>
                            <tr><td><strong>13–14Y</strong></td><td>86 cm Chest</td><td>158–164 cm</td><td>13–14 years</td></tr>
                            <tr><td><strong>15–16Y</strong></td><td>34–36" Chest</td><td>165–172 cm</td><td>15–16 years</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="sg-baby" data-js-tab-panel hidden>
                <div class="js-table-wrap">
                    <table class="js-policy-table">
                        <thead>
                            <tr><th>Age Size</th><th>Height Range (cm)</th><th>Typical Age</th><th>Kit Format</th></tr>
                        </thead>
                        <tbody>
                            <tr><td><strong>1–2Y</strong></td><td>86–92 cm</td><td>12–24 months</td><td>Mini Jersey + Shorts Set</td></tr>
                            <tr><td><strong>2–3Y</strong></td><td>92–98 cm</td><td>2–3 years</td><td>Mini Jersey + Shorts Set</td></tr>
                            <tr><td><strong>3–4Y</strong></td><td>98–104 cm</td><td>3–4 years</td><td>Mini Jersey + Shorts Set</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- 3. How to Measure + Care Guide -->
        <section class="js-editorial-grid-2">
            <div class="js-info-card">
                <span class="js-info-card__tag"><?php esc_html_e('Step-by-Step', 'jerseysmiths'); ?></span>
                <h3><?php esc_html_e('How to Measure Accurately', 'jerseysmiths'); ?></h3>
                <ol class="js-step-list">
                    <li><strong><?php esc_html_e('Chest / Bust:', 'jerseysmiths'); ?></strong> <?php esc_html_e('Wrap a soft tape horizontally around the fullest part of your chest under the arms, keeping the tape level and comfortably snug.', 'jerseysmiths'); ?></li>
                    <li><strong><?php esc_html_e('Flat Jersey Check:', 'jerseysmiths'); ?></strong> <?php esc_html_e('Lay a jersey you love flat, measure armpit-to-armpit, and double that number to compare with our chest specs.', 'jerseysmiths'); ?></li>
                    <li><strong><?php esc_html_e('Kids & Toddlers:', 'jerseysmiths'); ?></strong> <?php esc_html_e('Prioritize height over age label. If your child is near the upper height limit, move up one size for growing room.', 'jerseysmiths'); ?></li>
                </ol>
            </div>

            <div class="js-info-card">
                <span class="js-info-card__tag"><?php esc_html_e('Print & Fabric Care', 'jerseysmiths'); ?></span>
                <h3><?php esc_html_e('Keep Names, Numbers & Crests Crisp', 'jerseysmiths'); ?></h3>
                <ul class="js-check-list">
                    <li><?php esc_html_e('Turn jerseys inside-out before washing to protect printed names, numbers, and sleeve patches.', 'jerseysmiths'); ?></li>
                    <li><?php esc_html_e('Machine wash cold (30°C / 86°F) on gentle cycle with mild detergent — skip bleach and fabric softener.', 'jerseysmiths'); ?></li>
                    <li><?php esc_html_e('Hang dry in shade; never tumble dry or iron directly over heat-pressed badges or vinyl lettering.', 'jerseysmiths'); ?></li>
                    <li><?php esc_html_e('Questions about a specific player cut or custom fit? Email support@jerseysmiths.com anytime Mon–Fri.', 'jerseysmiths'); ?></li>
                </ul>
            </div>
        </section>
    </div>
    <?php
    return (string) ob_get_clean();
});

/**
 * Shortcode: [js_follow_us_page]
 * Pitch Atelier Community & Social Hub (no dead links while channels are in preparation).
 */
add_shortcode('js_follow_us_page', static function (): string {
    $channels = js_get_social_channels();
    $email    = JS_SUPPORT_EMAIL;
    ob_start();
    ?>
    <div class="js-editorial-stack">
        <div class="js-callout js-callout--emerald">
            <strong><?php esc_html_e('More Social Channels Coming Soon', 'jerseysmiths'); ?></strong>
            <span><?php esc_html_e('Check back for links to our other official channels as they launch.', 'jerseysmiths'); ?></span>
        </div>

        <div class="js-social-grid">
            <?php foreach ($channels as $ch) : ?>
                <?php $is_live = $ch['url'] !== ''; ?>
                <div class="js-social-card<?php echo $is_live ? ' is-live' : ''; ?>">
                    <div class="js-social-card__top">
                        <h3><?php echo esc_html($ch['name']); ?></h3>
                        <?php if ($is_live) : ?>
                            <span class="js-badge js-badge--pine"><?php esc_html_e('Live', 'jerseysmiths'); ?></span>
                        <?php else : ?>
                            <span class="js-badge js-badge--soft"><?php esc_html_e('Coming Soon', 'jerseysmiths'); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="js-social-card__handle"><?php echo esc_html($ch['handle']); ?></div>
                    <p><?php echo esc_html($ch['pitch']); ?></p>
                    <?php if ($is_live) : ?>
                        <a class="js-btn js-btn--emerald js-btn--sm" href="<?php echo esc_url($ch['url']); ?>" target="_blank" rel="noopener noreferrer">
                            <?php printf(esc_html__('Follow on %s →', 'jerseysmiths'), esc_html($ch['name'])); ?>
                        </a>
                    <?php else : ?>
                        <span class="js-social-card__status"><?php esc_html_e('Launching shortly', 'jerseysmiths'); ?></span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <section class="js-community-banner">
            <div>
                <span class="js-badge js-badge--lime">#JerseySmiths</span>
                <h2><?php esc_html_e('Wear Your Colors. Share Your Match Day.', 'jerseysmiths'); ?></h2>
                <p><?php esc_html_e('Looking for creator collaborations, football club group orders, or custom squad printing? Reach our team directly and we will respond within 24 hours (Mon–Fri).', 'jerseysmiths'); ?></p>
            </div>
            <div class="js-community-banner__actions">
                <a class="js-btn js-btn--lime" href="<?php echo esc_url(home_url('/contact-us/')); ?>"><?php esc_html_e('Contact Our Team →', 'jerseysmiths'); ?></a>
                <a class="js-btn js-btn--ghost-light" href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a>
            </div>
        </section>
    </div>
    <?php
    return (string) ob_get_clean();
});
