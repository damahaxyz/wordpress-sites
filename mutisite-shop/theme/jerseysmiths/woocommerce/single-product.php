<?php
/**
 * The Template for displaying all single products.
 *
 * Preserves WooCommerce core single-product hooks so Product Personalization,
 * gallery slider, variation scripts, and reviews work natively.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package JerseySmiths
 * @version 1.6.4
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

get_header('shop');
?>

<div class="js-pdp-shell">
    <div class="js-container">
        <div class="js-breadcrumbs js-breadcrumbs--pdp">
            <?php woocommerce_breadcrumb(['delimiter' => ' <span aria-hidden="true">/</span> ']); ?>
        </div>

        <?php while (have_posts()) : ?>
            <?php the_post(); ?>
            <?php wc_get_template_part('content', 'single-product'); ?>
        <?php endwhile; ?>
    </div>
</div>

<?php
get_footer('shop');
