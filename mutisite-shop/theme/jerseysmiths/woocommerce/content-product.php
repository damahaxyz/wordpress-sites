<?php
/**
 * The template for displaying product content within loops.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package JerseySmiths
 * @version 9.4.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

global $product;

if (!is_a($product, WC_Product::class) || !$product->is_visible()) {
    return;
}

js_render_product_card($product);
