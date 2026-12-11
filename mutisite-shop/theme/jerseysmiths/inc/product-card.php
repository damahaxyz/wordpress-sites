<?php
/**
 * Pitch Atelier product card renderer.
 *
 * Features fixed 1:1 stage, hover back-view image flip, semantic badges,
 * sibling colorway swatch dots, 2-line title clamp, and aligned pricing.
 *
 * @package JerseySmiths
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Render a single Pitch Atelier product card.
 */
function js_render_product_card(WC_Product $product): void {
    $pid       = $product->get_id();
    $permalink = (string) get_permalink($pid);
    $title     = $product->get_name();

    $img_id   = (int) $product->get_image_id();
    $hover_id = (int) get_post_meta($pid, '_js_hover_image_id', true);
    if ($hover_id <= 0) {
        $gallery = $product->get_gallery_image_ids();
        if (!empty($gallery)) {
            $hover_id = (int) $gallery[0];
        }
    }

    $cut_slug = (string) get_post_meta($pid, '_js_cut_slug', true);
    $is_custom = get_post_meta($pid, '_js_is_custom', true) === 'yes';
    $audience = js_first_term_name($pid, 'pa_audience');
    $sleeve   = js_first_term_name($pid, 'pa_sleeve');
    $cut_name = $cut_slug === 'player-version'
        ? __('Player Ver.', 'jerseysmiths')
        : ($cut_slug === 'fan-version' ? __('Fan Ver.', 'jerseysmiths') : '');

    // Compute clean discount percentage
    $discount_pct = 0;
    if ($product->is_on_sale()) {
        $reg  = (float) $product->get_regular_price();
        $sale = (float) $product->get_sale_price();
        if ($product->is_type('variable') && $product instanceof WC_Product_Variable) {
            $reg  = (float) $product->get_variation_regular_price('min', true);
            $sale = (float) $product->get_variation_sale_price('min', true);
        }
        if ($reg > 0 && $sale > 0 && $sale < $reg) {
            $discount_pct = (int) round((1 - $sale / $reg) * 100);
        }
    }

    // Sibling colorway swatches
    $siblings = js_get_style_group_siblings($pid, 5);

    // Subtitle chips (keep short and scannable)
    $meta_bits = array_filter([
        $audience,
        $cut_name,
        ($sleeve === 'Long Sleeve') ? __('Long Sleeve', 'jerseysmiths') : '',
    ]);
    ?>
    <article class="js-card<?php echo $hover_id > 0 ? ' js-card--has-hover' : ''; ?>">
        <a class="js-card__media" href="<?php echo esc_url($permalink); ?>" aria-label="<?php echo esc_attr($title); ?>">
            <div class="js-card__badges">
                <?php if ($cut_slug === 'player-version') : ?>
                    <span class="js-badge js-badge--pine"><?php esc_html_e('Player Ver.', 'jerseysmiths'); ?></span>
                <?php elseif ($is_custom) : ?>
                    <span class="js-badge js-badge--lime"><?php esc_html_e('Custom', 'jerseysmiths'); ?></span>
                <?php endif; ?>
                <?php if ($discount_pct >= 10) : ?>
                    <span class="js-badge js-badge--sale">-<?php echo esc_html((string) $discount_pct); ?>%</span>
                <?php endif; ?>
            </div>

            <?php if ($img_id > 0) : ?>
                <?php
                echo wp_get_attachment_image($img_id, 'woocommerce_thumbnail', false, [
                    'class'   => 'js-card__img js-card__img--primary',
                    'loading' => 'lazy',
                    'alt'     => $title,
                ]);
                ?>
            <?php else : ?>
                <div class="js-card__placeholder" aria-hidden="true"></div>
            <?php endif; ?>

            <?php if ($hover_id > 0 && $hover_id !== $img_id) : ?>
                <?php
                echo wp_get_attachment_image($hover_id, 'woocommerce_thumbnail', false, [
                    'class'       => 'js-card__img js-card__img--hover',
                    'loading'     => 'lazy',
                    'alt'         => '',
                    'aria-hidden' => 'true',
                ]);
                ?>
            <?php endif; ?>
        </a>

        <div class="js-card__body">
            <?php if (!empty($siblings)) : ?>
                <div class="js-card__swatches" aria-label="<?php esc_attr_e('Available colorways', 'jerseysmiths'); ?>">
                    <?php foreach ($siblings as $sib) : ?>
                        <a class="js-swatch<?php echo $sib['current'] ? ' is-current' : ''; ?>"
                           href="<?php echo esc_url($sib['url']); ?>"
                           title="<?php echo esc_attr($sib['color']); ?>"
                           style="--swatch: <?php echo esc_attr($sib['hex']); ?>">
                            <span class="screen-reader-text"><?php echo esc_html($sib['color']); ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($meta_bits)) : ?>
                <div class="js-card__meta"><?php echo esc_html(implode(' · ', $meta_bits)); ?></div>
            <?php endif; ?>

            <h3 class="js-card__title">
                <a href="<?php echo esc_url($permalink); ?>"><?php echo esc_html($title); ?></a>
            </h3>

            <div class="js-card__price">
                <?php echo wp_kses_post($product->get_price_html()); ?>
            </div>
        </div>
    </article>
    <?php
}
