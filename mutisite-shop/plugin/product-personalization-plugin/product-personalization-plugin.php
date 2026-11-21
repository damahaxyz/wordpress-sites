<?php
/**
 * Plugin Name: Product Personalization
 * Description: Adds an optional per-product switch for required personalization text in WooCommerce.
 * Version: 1.0.0
 * Requires at least: 6.8
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * Text Domain: product-personalization-plugin
 * License: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace MutisiteShop\ProductPersonalization;

use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use Automattic\WooCommerce\Utilities\FeaturesUtil;

if (!defined('ABSPATH')) {
    exit;
}

final class Personalization {
    private const SETTING = '_msp_personalization_enabled';
    private const SETTINGS_PRESENT = '_msp_personalization_settings_present';
    private const API_FIELD = 'personalization_enabled';
    private const TEXT_FIELD = 'personalization_text';
    private const ORDER_META = 'product_personalization';
    private const MAX_LENGTH = 60;

    public static function boot(): void {
        add_action('before_woocommerce_init', [self::class, 'declare_hpos']);
        add_action('woocommerce_product_options_inventory_product_data', [self::class, 'render_setting']);
        add_action('woocommerce_admin_process_product_object', [self::class, 'save_setting']);

        add_filter('woocommerce_rest_product_schema', [self::class, 'product_schema']);
        add_filter('woocommerce_rest_pre_insert_product_object', [self::class, 'save_rest_setting'], 10, 2);
        add_filter('woocommerce_rest_prepare_product_object', [self::class, 'prepare_rest_product'], 10, 3);

        add_action('woocommerce_before_add_to_cart_button', [self::class, 'render_input']);
        add_filter('woocommerce_product_add_to_cart_url', [self::class, 'product_link'], 10, 2);
        add_filter('woocommerce_product_add_to_cart_text', [self::class, 'product_button'], 10, 2);
        add_filter('woocommerce_product_supports', [self::class, 'product_supports'], 10, 3);

        add_filter('woocommerce_store_api_add_to_cart_data', [self::class, 'store_api_cart_data'], 10, 2);
        add_filter('woocommerce_add_cart_item_data', [self::class, 'add_cart_item_data'], 10, 3);
        add_filter('woocommerce_get_item_data', [self::class, 'display_cart_item_data'], 10, 2);
        add_action('woocommerce_check_cart_items', [self::class, 'check_cart']);
        add_action('woocommerce_store_api_cart_errors', [self::class, 'check_store_api_cart'], 10, 2);
        add_action('woocommerce_checkout_create_order_line_item', [self::class, 'save_order_item'], 10, 3);
        add_filter('woocommerce_order_item_display_meta_key', [self::class, 'order_item_label'], 10, 2);
    }

    public static function declare_hpos(): void {
        if (class_exists(FeaturesUtil::class)) {
            FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
        }
    }

    private static function supported(\WC_Product $product): bool {
        return $product->is_type(['simple', 'variable']);
    }

    private static function enabled(?\WC_Product $product): bool {
        if ($product && $product->is_type('variation')) {
            $product = wc_get_product($product->get_parent_id()) ?: null;
        }

        return $product && self::supported($product) && $product->get_meta(self::SETTING) === 'yes';
    }

    public static function render_setting(): void {
        global $product_object;
        if (!$product_object instanceof \WC_Product) {
            return;
        }
        ?>
        <div class="options_group show_if_simple show_if_variable">
            <input type="hidden" name="<?php echo esc_attr(self::SETTINGS_PRESENT); ?>" value="1">
            <?php
            woocommerce_wp_checkbox([
                'id' => self::SETTING,
                'label' => __('Personalization', 'product-personalization-plugin'),
                'description' => __('Require custom text or numbers before adding this product to the cart.', 'product-personalization-plugin'),
                'value' => self::enabled($product_object) ? 'yes' : 'no',
            ]);
            ?>
        </div>
        <?php
    }

    public static function save_setting(\WC_Product $product): void {
        // WooCommerce validates its product edit nonce and permissions before this hook.
        if (isset($_POST[self::SETTINGS_PRESENT]) && self::supported($product)) {
            $product->update_meta_data(self::SETTING, ($_POST[self::SETTING] ?? '') === 'yes' ? 'yes' : 'no');
        }
    }

    public static function product_schema(array $schema): array {
        $schema[self::API_FIELD] = [
            'type' => 'boolean',
            'description' => __('Require personalization for this simple or variable product.', 'product-personalization-plugin'),
            'context' => ['view', 'edit'],
        ];
        return $schema;
    }

    public static function save_rest_setting($product, \WP_REST_Request $request) {
        if (!$product instanceof \WC_Product || !$request->has_param(self::API_FIELD)) {
            return $product;
        }

        $value = $request->get_param(self::API_FIELD);
        // WooCommerce batch items can reach this hook outside normal route validation.
        $valid = rest_validate_value_from_schema($value, ['type' => 'boolean'], self::API_FIELD);
        if (is_wp_error($valid)) {
            $valid->add_data(['status' => 400]);
            return $valid;
        }

        $enabled = rest_sanitize_boolean($value);
        if ($enabled && !self::supported($product)) {
            return new \WP_Error(
                'msp_unsupported_product_type',
                __('Personalization is available for simple and variable products.', 'product-personalization-plugin'),
                ['status' => 400]
            );
        }

        $product->update_meta_data(self::SETTING, $enabled ? 'yes' : 'no');
        return $product;
    }

    public static function prepare_rest_product(\WP_REST_Response $response, \WC_Product $product, \WP_REST_Request $request): \WP_REST_Response {
        $data = $response->get_data();
        $data[self::API_FIELD] = self::enabled($product);
        $response->set_data($data);
        return $response;
    }

    public static function render_input(): void {
        global $product;
        if (!$product instanceof \WC_Product || !self::enabled($product)) {
            return;
        }
        ?>
        <p class="form-row form-row-wide msp-personalization">
            <label for="msp-personalization-text">
                <?php esc_html_e('Personalization (required)', 'product-personalization-plugin'); ?>
            </label>
            <input type="text" id="msp-personalization-text" class="input-text"
                name="<?php echo esc_attr(self::TEXT_FIELD); ?>"
                maxlength="<?php echo esc_attr((string) self::MAX_LENGTH); ?>"
                aria-describedby="msp-personalization-help" required>
            <small id="msp-personalization-help">
                <?php esc_html_e('Enter text or numbers as you want them to appear. Maximum 60 characters.', 'product-personalization-plugin'); ?>
            </small>
        </p>
        <?php
    }

    public static function product_link(string $url, \WC_Product $product): string {
        return self::enabled($product) ? $product->get_permalink() : $url;
    }

    public static function product_button(string $text, \WC_Product $product): string {
        if (self::enabled($product) && $product->is_purchasable() && $product->is_in_stock()) {
            return __('Personalize', 'product-personalization-plugin');
        }
        return $text;
    }

    public static function product_supports(bool $supports, string $feature, \WC_Product $product): bool {
        return $feature === 'ajax_add_to_cart' && self::enabled($product) ? false : $supports;
    }

    public static function store_api_cart_data(array $data, \WP_REST_Request $request): array {
        if ($request->has_param(self::TEXT_FIELD)) {
            $data['cart_item_data'][self::TEXT_FIELD] = $request->get_param(self::TEXT_FIELD);
        }
        return $data;
    }

    private static function validated_text($value): string {
        if (!is_string($value) || !preg_match('//u', $value) || preg_match('/[\p{Cc}<>]/u', $value)) {
            return '';
        }

        $value = preg_replace('/^\s+|\s+$/u', '', $value);
        return is_string($value) && mb_strlen($value, 'UTF-8') <= self::MAX_LENGTH ? $value : '';
    }

    public static function add_cart_item_data(array $data, int $product_id, int $variation_id): array {
        $product = wc_get_product($variation_id ?: $product_id);
        if (!self::enabled($product ?: null)) {
            unset($data[self::TEXT_FIELD]);
            return $data;
        }

        $value = $data[self::TEXT_FIELD] ?? wp_unslash($_POST[self::TEXT_FIELD] ?? '');
        $text = self::validated_text($value);
        if ($text === '') {
            // The classic cart catches this exception and displays a notice. The Store API returns HTTP 400.
            throw new RouteException('msp_invalid_personalization', self::input_error(), 400);
        }

        // WooCommerce includes item data in the cart key, so distinct text creates distinct lines.
        $data[self::TEXT_FIELD] = $text;
        return $data;
    }

    private static function input_error(): string {
        return __('Enter personalization as a single line of text or numbers, up to 60 characters, without < or >.', 'product-personalization-plugin');
    }

    public static function display_cart_item_data(array $display, array $item): array {
        if (isset($item[self::TEXT_FIELD])) {
            $display[] = [
                'key' => __('Personalization', 'product-personalization-plugin'),
                'value' => esc_html($item[self::TEXT_FIELD]),
            ];
        }
        return $display;
    }

    private static function cart_error(\WC_Cart $cart): string {
        foreach ($cart->get_cart() as $item) {
            if (self::enabled($item['data']) && self::validated_text($item[self::TEXT_FIELD] ?? '') === '') {
                return __('A product in your cart requires personalization. Remove it and add it again with your text.', 'product-personalization-plugin');
            }
        }
        return '';
    }

    public static function check_cart(): void {
        $message = self::cart_error(WC()->cart);
        if ($message !== '' && !wc_has_notice($message, 'error')) {
            wc_add_notice($message, 'error');
        }
    }

    public static function check_store_api_cart(\WP_Error $errors, \WC_Cart $cart): void {
        $message = self::cart_error($cart);
        if ($message !== '') {
            $errors->add('msp_missing_cart_personalization', $message);
        }
    }

    public static function save_order_item(\WC_Order_Item_Product $item, string $key, array $values): void {
        $text = self::validated_text($values[self::TEXT_FIELD] ?? '');
        if ($text !== '') {
            $item->add_meta_data(self::ORDER_META, $text, true);
        }
    }

    public static function order_item_label(string $label, \WC_Meta_Data $meta): string {
        return $meta->key === self::ORDER_META ? __('Personalization', 'product-personalization-plugin') : $label;
    }
}

Personalization::boot();
