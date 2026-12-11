<?php
/**
 * Plugin Name: Variation Spec
 * Description: Adds a generic per-variation option spec/subtitle field (_mshop_variation_spec) to WooCommerce Variations admin, REST API, available_variations JSON, and theme Data API.
 * Version: 1.0.0
 * Requires at least: 6.8
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * License: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace MutisiteShop\VariationSpec {

    defined('ABSPATH') || exit;

    const META_KEY   = '_mshop_variation_spec';
    const REST_FIELD = 'variation_spec';
    const MAX_LEN    = 80;

    function sanitize_spec(mixed $raw): string {
        if (!is_scalar($raw)) {
            return '';
        }
        $clean = trim(sanitize_text_field((string) $raw));
        if ($clean === '') {
            return '';
        }
        if (function_exists('mb_substr')) {
            return mb_substr($clean, 0, MAX_LEN, 'UTF-8');
        }
        return substr($clean, 0, MAX_LEN);
    }

    function get_spec(int $variation_id): string {
        if ($variation_id <= 0) {
            return '';
        }
        $val = get_post_meta($variation_id, META_KEY, true);
        return is_string($val) ? trim($val) : '';
    }

    function save_spec(int $variation_id, string $value): void {
        if ($variation_id <= 0) {
            return;
        }
        $clean = sanitize_spec($value);
        if ($clean === '') {
            delete_post_meta($variation_id, META_KEY);
        } else {
            update_post_meta($variation_id, META_KEY, $clean);
        }
        $parent_id = (int) wp_get_post_parent_id($variation_id);
        do_action('mshop_variation_spec_updated', $variation_id, $parent_id, $clean);
    }

    /**
     * Render single-line "Option Spec / Subtitle" input inside WooCommerce Variations panel.
     */
    function render_admin_field(int $loop, array $variation_data, \WP_Post $variation): void {
        if (!function_exists('woocommerce_wp_text_input')) {
            return;
        }
        $value = get_spec((int) $variation->ID);
        echo '<div class="form-row form-row-full mshop-variation-spec-field">';
        woocommerce_wp_text_input([
            'id'                => "mshop_variation_spec_{$loop}",
            'name'              => "mshop_variation_spec[{$loop}]",
            'value'             => $value,
            'label'             => __('Option Spec / Subtitle', 'variation-spec'),
            'placeholder'       => __('e.g. 38–40" Chest, 122–128 cm, EU 40–42', 'variation-spec'),
            'desc_tip'          => true,
            'description'       => __('Short secondary label shown on theme variation cards (stored in _mshop_variation_spec). Does not modify the variation description.', 'variation-spec'),
            'wrapper_class'     => 'form-row form-row-full',
            'custom_attributes' => ['maxlength' => (string) MAX_LEN],
        ]);
        echo '</div>';
    }

    /**
     * Save admin field when a variation is saved.
     */
    function save_admin_field(int $variation_id, int $loop): void {
        if (!isset($_POST['mshop_variation_spec']) || !is_array($_POST['mshop_variation_spec'])) {
            return;
        }
        if (!array_key_exists($loop, $_POST['mshop_variation_spec'])) {
            return;
        }
        $raw = wp_unslash($_POST['mshop_variation_spec'][$loop]);
        save_spec($variation_id, is_scalar($raw) ? (string) $raw : '');
    }

    /**
     * Expose `variation_spec` inside WooCommerce frontend `available_variations` JSON.
     */
    function filter_available_variation(array $data, \WC_Product $product, \WC_Product_Variation $variation): array {
        $data[REST_FIELD] = get_spec((int) $variation->get_id());
        return $data;
    }

    /**
     * Register `variation_spec` on WooCommerce REST API product variation endpoints.
     */
    function rest_schema(array $properties): array {
        $properties[REST_FIELD] = [
            'description' => __('Short per-variation spec/subtitle label (_mshop_variation_spec).', 'variation-spec'),
            'type'        => 'string',
            'context'     => ['view', 'edit'],
        ];
        return $properties;
    }

    function rest_prepare(\WP_REST_Response $response, \WC_Data $object): \WP_REST_Response {
        $data = $response->get_data();
        if (is_array($data)) {
            $data[REST_FIELD] = get_spec((int) $object->get_id());
            $response->set_data($data);
        }
        return $response;
    }

    function rest_insert(\WC_Data $object, \WP_REST_Request $request): void {
        if (!$request->offsetExists(REST_FIELD)) {
            return;
        }
        $raw = $request->get_param(REST_FIELD);
        if (!is_string($raw) && $raw !== null) {
            return;
        }
        save_spec((int) $object->get_id(), (string) ($raw ?? ''));
    }

    /**
     * Collect all variation specs for a variable product, indexed both by variation ID
     * and by attribute taxonomy/slug for clean two-line option card rendering in themes.
     *
     * @return array{by_variation_id: array<int, string>, by_attribute: array<string, array<string, string>>}
     */
    function get_product_specs(int $product_id): array {
        $result = [
            'by_variation_id' => [],
            'by_attribute'    => [],
        ];
        if ($product_id <= 0 || !function_exists('wc_get_product')) {
            return $result;
        }
        $product = wc_get_product($product_id);
        if (!$product instanceof \WC_Product_Variable) {
            return $result;
        }
        $child_ids = $product->get_children();
        if (empty($child_ids)) {
            return $result;
        }
        foreach ($child_ids as $vid) {
            $vid  = (int) $vid;
            $spec = get_spec($vid);
            if ($spec === '') {
                continue;
            }
            $result['by_variation_id'][$vid] = $spec;
            $variation = wc_get_product($vid);
            if (!$variation instanceof \WC_Product_Variation) {
                continue;
            }
            $attrs = $variation->get_attributes();
            if (count($attrs) === 1) {
                foreach ($attrs as $tax => $term_slug) {
                    $tax       = (string) $tax;
                    $term_slug = (string) $term_slug;
                    if ($term_slug !== '' && !isset($result['by_attribute'][$tax][$term_slug])) {
                        $result['by_attribute'][$tax][$term_slug] = $spec;
                    }
                }
            }
        }
        return $result;
    }

    function boot(): void {
        if (!class_exists('WooCommerce')) {
            return;
        }
        add_action('woocommerce_product_after_variable_attributes', __NAMESPACE__ . '\\render_admin_field', 10, 3);
        add_action('woocommerce_save_product_variation', __NAMESPACE__ . '\\save_admin_field', 10, 2);
        add_filter('woocommerce_available_variation', __NAMESPACE__ . '\\filter_available_variation', 10, 3);
        add_filter('woocommerce_rest_product_variation_schema', __NAMESPACE__ . '\\rest_schema');
        add_filter('woocommerce_rest_prepare_product_variation_object', __NAMESPACE__ . '\\rest_prepare', 10, 2);
        add_action('woocommerce_rest_insert_product_variation_object', __NAMESPACE__ . '\\rest_insert', 10, 2);
    }

    add_action('plugins_loaded', __NAMESPACE__ . '\\boot', 20);
}

namespace {
    defined('ABSPATH') || exit;

    if (!function_exists('mutisite_variation_spec')) {
        /**
         * Read the short option spec/subtitle for a single WooCommerce variation.
         */
        function mutisite_variation_spec(int $variation_id): string {
            return \MutisiteShop\VariationSpec\get_spec($variation_id);
        }
    }

    if (!function_exists('mutisite_product_variation_specs')) {
        /**
         * Read all variation specs for a variable product.
         *
         * @return array{by_variation_id: array<int, string>, by_attribute: array<string, array<string, string>>}
         */
        function mutisite_product_variation_specs(int $product_id): array {
            return \MutisiteShop\VariationSpec\get_product_specs($product_id);
        }
    }
}
