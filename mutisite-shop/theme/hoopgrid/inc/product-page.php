<?php
/**
 * Plan A Product Detail Page (PDP) enhancements:
 * - Sibling Colorway Swatches
 * - Interactive Height/Weight Size Recommender
 * - Swingman vs Fast Break vs Replica Cut Comparison Card
 * - Live Back-of-Jersey Visual Preview for Custom Jerseys (compatible with product-personalization-plugin)
 *
 * @package HoopGrid
 */

if (!defined('ABSPATH')) {
    exit;
}

// Keep PDP summary clean (omit raw SKU/tags block as per flagship storefront styling).
remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40);

// Remove unused default WooCommerce sidebar on single product pages.
add_action('wp', static function (): void {
    if (function_exists('is_product') && is_product()) {
        remove_action('woocommerce_sidebar', 'woocommerce_get_sidebar', 10);
    }
});

// Remove redundant Additional Information tab (Product Details table is already in Description).
add_filter('woocommerce_product_tabs', static function (array $tabs): array {
    unset($tabs['additional_information']);
    return $tabs;
}, 98);

// 1. Sibling Colorway Swatches right after price.
add_action('woocommerce_single_product_summary', static function (): void {
    global $product;
    if (!$product instanceof WC_Product) {
        return;
    }
    $siblings = hoopgrid_get_style_siblings($product->get_id());
    if (empty($siblings)) {
        return;
    }
    $current_label = (string) get_post_meta($product->get_id(), '_hg_color_label', true);
    ?>
    <div class="hg-pdp-swatches">
        <div class="hg-pdp-swatches__label">
            <?php esc_html_e('Colorway:', 'hoopgrid'); ?>
            <strong><?php echo esc_html($current_label); ?></strong>
        </div>
        <div class="hg-pdp-swatches__list">
            <?php foreach ($siblings as $s) : ?>
                <?php $is_cur = $s['id'] === $product->get_id(); ?>
                <a class="hg-pdp-swatch<?php echo $is_cur ? ' is-active' : ''; ?>"
                   href="<?php echo esc_url($s['url']); ?>"
                   title="<?php echo esc_attr($s['label']); ?>"
                   aria-current="<?php echo $is_cur ? 'page' : 'false'; ?>">
                    <span class="hg-swatch-dot" style="background-color: <?php echo esc_attr($s['hex']); ?>;"></span>
                    <span><?php echo esc_html($s['label']); ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
}, 15);

// 2. Visual Custom Jersey Preview mount point (enhances native #msp-personalization-text).
add_action('woocommerce_before_add_to_cart_button', static function (): void {
    global $product;
    if (!$product instanceof WC_Product) {
        return;
    }
    $pid = $product->get_id();
    if (get_post_meta($pid, '_msp_personalization_enabled', true) !== 'yes') {
        return;
    }
    $ink      = (string) (get_post_meta($pid, '_hg_preview_ink_color', true) ?: '#FFFFFF');
    $hover_id = (int) get_post_meta($pid, '_hg_hover_image_id', true);
    $img_id   = $hover_id ?: (int) $product->get_image_id();
    $img_url  = $img_id ? (string) wp_get_attachment_image_url($img_id, 'woocommerce_single') : '';
    ?>
    <div class="hg-customizer"
         data-hg-customizer
         data-ink="<?php echo esc_attr($ink); ?>"
         data-preview-img="<?php echo esc_url($img_url); ?>">
        <div class="hg-customizer__head">
            <strong><?php esc_html_e('Live Jersey Personalization', 'hoopgrid'); ?></strong>
            <span class="hg-customizer__hint"><?php esc_html_e('Preview updates as you type', 'hoopgrid'); ?></span>
        </div>
        <div class="hg-customizer__grid">
            <div class="hg-customizer__fields">
                <label class="hg-field">
                    <span><?php esc_html_e('Name on Back (max 12)', 'hoopgrid'); ?></span>
                    <input type="text" maxlength="12" autocomplete="off" data-hg-custom-name placeholder="e.g. JORDAN">
                </label>
                <label class="hg-field">
                    <span><?php esc_html_e('Number (0–99)', 'hoopgrid'); ?></span>
                    <input type="text" maxlength="2" inputmode="numeric" autocomplete="off" data-hg-custom-number placeholder="e.g. 23">
                </label>
                <p class="hg-customizer__note"><?php esc_html_e('Uppercase letters A–Z and numbers 0–9. Synced directly to your order.', 'hoopgrid'); ?></p>
            </div>
            <div class="hg-customizer__preview" style="--hg-ink: <?php echo esc_attr($ink); ?>;">
                <?php if ($img_url) : ?>
                    <img src="<?php echo esc_url($img_url); ?>" alt="<?php esc_attr_e('Jersey back preview', 'hoopgrid'); ?>" loading="lazy">
                <?php endif; ?>
                <div class="hg-customizer__overlay" aria-live="polite">
                    <span class="hg-customizer__name" data-hg-preview-name>YOUR NAME</span>
                    <span class="hg-customizer__number" data-hg-preview-number>23</span>
                </div>
            </div>
        </div>
    </div>
    <?php
}, 5);

// 3. Height/Weight Size Recommender + Swingman vs Fast Break Comparison Card (below Add to Cart & PayPal Express buttons).
add_action('woocommerce_single_product_summary', static function (): void {
    global $product;
    if (!$product instanceof WC_Product) {
        return;
    }
    $pid      = $product->get_id();
    $audience = (string) (get_post_meta($pid, '_hg_sizing_audience', true) ?: 'men');
    $cut      = (string) (get_post_meta($pid, '_hg_cut_slug', true) ?: 'swingman');
    ?>
    <div class="hg-fit-box" data-hg-fit-helper data-audience="<?php echo esc_attr($audience); ?>" data-cut="<?php echo esc_attr($cut); ?>">
        <div class="hg-fit-box__header">
            <div>
                <strong><?php esc_html_e('Find Your Best Size', 'hoopgrid'); ?></strong>
                <span class="hg-fit-box__sub"><?php esc_html_e('Instant recommendation by height & weight', 'hoopgrid'); ?></span>
            </div>
            <button type="button" class="hg-link-btn" data-hg-toggle-fit aria-expanded="false">
                <?php esc_html_e('Size Calculator', 'hoopgrid'); ?>
            </button>
        </div>

        <div class="hg-fit-calc" hidden>
            <div class="hg-fit-calc__row">
                <label class="hg-field">
                    <span><?php esc_html_e('Height (cm)', 'hoopgrid'); ?></span>
                    <input type="number" min="110" max="220" value="178" data-hg-height>
                </label>
                <label class="hg-field">
                    <span><?php esc_html_e('Weight (kg)', 'hoopgrid'); ?></span>
                    <input type="number" min="20" max="160" value="75" data-hg-weight>
                </label>
                <label class="hg-field">
                    <span><?php esc_html_e('Fit Preference', 'hoopgrid'); ?></span>
                    <select data-hg-fit-pref>
                        <option value="0"><?php esc_html_e('True to size', 'hoopgrid'); ?></option>
                        <option value="1"><?php esc_html_e('Relaxed / Over hoodie', 'hoopgrid'); ?></option>
                    </select>
                </label>
            </div>
            <div class="hg-fit-calc__result" data-hg-fit-result aria-live="polite"></div>
        </div>

        <details class="hg-cut-compare">
            <summary><?php esc_html_e('Compare Cuts: Swingman vs. Fast Break vs. Replica', 'hoopgrid'); ?></summary>
            <div class="hg-cut-compare__table-wrap">
                <table class="hg-cut-compare__table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Cut', 'hoopgrid'); ?></th>
                            <th><?php esc_html_e('Fit', 'hoopgrid'); ?></th>
                            <th><?php esc_html_e('Graphics & Fabric', 'hoopgrid'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="<?php echo $cut === 'swingman' ? 'is-current' : ''; ?>">
                            <td><strong>Swingman</strong></td>
                            <td><?php esc_html_e('Athletic tailored fit', 'hoopgrid'); ?></td>
                            <td><?php esc_html_e('Heat-applied twill name & numbers, double-knit breathable mesh', 'hoopgrid'); ?></td>
                        </tr>
                        <tr class="<?php echo $cut === 'fast-break' ? 'is-current' : ''; ?>">
                            <td><strong>Fast Break</strong></td>
                            <td><?php esc_html_e('Lightweight FanFit drape', 'hoopgrid'); ?></td>
                            <td><?php esc_html_e('Soft lightweight polyester with crisp heat-sealed graphics', 'hoopgrid'); ?></td>
                        </tr>
                        <tr class="<?php echo $cut === 'replica' ? 'is-current' : ''; ?>">
                            <td><strong>Replica</strong></td>
                            <td><?php esc_html_e('Classic relaxed fit', 'hoopgrid'); ?></td>
                            <td><?php esc_html_e('Durable everyday mesh with screen-printed team graphics', 'hoopgrid'); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </details>
    </div>

    <?php
    $cfg = function_exists('hoopgrid_get_store_settings') ? hoopgrid_get_store_settings() : ['free_shipping_detail' => '', 'return_days' => 30];
    ?>
    <div class="hg-trust-row">
        <?php if (!empty($cfg['free_shipping_detail'])) : ?>
            <div class="hg-trust-item"><strong><?php esc_html_e('Free Shipping', 'hoopgrid'); ?></strong><span><?php echo esc_html($cfg['free_shipping_detail']); ?></span></div>
        <?php endif; ?>
        <div class="hg-trust-item"><strong><?php echo esc_html(sprintf(__('%d-Day Returns', 'hoopgrid'), (int) $cfg['return_days'])); ?></strong><span><?php esc_html_e('Easy exchanges', 'hoopgrid'); ?></span></div>
        <div class="hg-trust-item"><strong><?php esc_html_e('Secure Checkout', 'hoopgrid'); ?></strong><span><?php esc_html_e('Encrypted payment', 'hoopgrid'); ?></span></div>
    </div>
    <?php
}, 45);
