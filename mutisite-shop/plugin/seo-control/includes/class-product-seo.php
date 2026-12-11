<?php
/** Product SEO settings shared by the classic editor, REST API, and storefront. */
declare(strict_types=1);
namespace SitemapControl;

defined('ABSPATH') || exit;

require_once __DIR__ . '/class-title.php';

final class Product_SEO {
    private const FIELDS = [
        'seo_title' => ['meta' => '_seo_control_product_seo_title', 'legacy' => 'courtvoro_seo_title'],
        'meta_description' => ['meta' => '_seo_control_meta_description', 'legacy' => 'courtvoro_seo_description'],
    ];

    public static function boot(): void {
        add_action('add_meta_boxes_product', [self::class, 'add_panel']);
        add_action('woocommerce_admin_process_product_object', [self::class, 'save_admin']);
        add_filter('woocommerce_rest_product_schema', [self::class, 'schema']);
        add_filter('woocommerce_rest_pre_insert_product_object', [self::class, 'save_rest'], 10, 2);
        add_filter('woocommerce_rest_prepare_product_object', [self::class, 'prepare_rest'], 10, 2);
        add_filter('seo_control_product_seo_title', [self::class, 'theme_title'], 10, 2);
        add_filter('seo_control_format_product_title', [Title::class, 'format'], 10, 2);
        add_filter('seo_control_product_meta_description', [self::class, 'theme_description'], 10, 2);
        add_filter('seo_control_product_head_enabled', [Plugin::class, 'meta_output_enabled']);
        add_filter('document_title_parts', [self::class, 'document_title'], 20);
        add_action('wp_head', [self::class, 'print_head']);
        add_filter('woocommerce_structured_data_breadcrumblist', [self::class, 'clean_breadcrumb_schema'], 20);
        add_filter('woocommerce_structured_data_product', [self::class, 'clean_product_schema'], 20);
    }

    private static function read(int $product_id, string $field): string {
        $keys = self::FIELDS[$field];
        $stored = get_post_meta($product_id, $keys['meta'], false);
        // An explicit empty value clears the override, including the legacy value.
        $value = $stored ? $stored[0] : get_post_meta($product_id, $keys['legacy'], true);
        return is_string($value) ? sanitize_text_field($value) : '';
    }

    public static function add_panel(): void {
        add_meta_box('seo-control-product', __('SEO', 'sitemap-control'), [self::class, 'render_panel'], 'product', 'normal', 'high');
    }

    public static function render_panel(\WP_Post $post): void {
        ?>
        <p><label for="seo-control-seo-title"><strong><?php esc_html_e('SEO title', 'sitemap-control'); ?></strong></label></p>
        <input id="seo-control-seo-title" name="seo_control_seo_title" type="text" class="large-text"
            aria-describedby="seo-control-title-help" value="<?php echo esc_attr(self::read($post->ID, 'seo_title')); ?>">
        <p id="seo-control-title-help" class="description"><?php esc_html_e('Leave blank to use the product name. The site name is added once when the complete SEO title fits within 70 characters.', 'sitemap-control'); ?></p>
        <label for="seo-control-meta-description"><strong><?php esc_html_e('Meta description', 'sitemap-control'); ?></strong></label>
        <textarea id="seo-control-meta-description" name="seo_control_meta_description"
            aria-describedby="seo-control-description-help" class="large-text" rows="3"><?php echo esc_textarea(self::read($post->ID, 'meta_description')); ?></textarea>
        <p id="seo-control-description-help" class="description"><?php esc_html_e('Write a short summary of this product for search engines. Leave blank to use the storefront’s default behavior.', 'sitemap-control'); ?></p>
        <?php
    }

    public static function save_admin(\WC_Product $product): void {
        // WooCommerce checks the edit nonce and permissions before this hook.
        foreach (self::FIELDS as $field => $keys) {
            $value = $_POST['seo_control_' . $field] ?? null;
            if (is_string($value)) {
                $product->update_meta_data($keys['meta'], sanitize_text_field(wp_unslash($value)));
            }
        }
    }

    public static function schema(array $schema): array {
        $labels = [
            'seo_title' => __('Custom product SEO title. An empty string restores the storefront’s default title.', 'sitemap-control'),
            'meta_description' => __('Custom product meta description. An empty string clears it.', 'sitemap-control'),
        ];
        foreach ($labels as $field => $label) {
            $schema[$field] = [
                'type' => 'string',
                'description' => $label,
                'context' => ['view', 'edit'],
                'arg_options' => ['sanitize_callback' => [self::class, 'sanitize_rest']],
            ];
        }
        return $schema;
    }

    public static function sanitize_rest($value, \WP_REST_Request $request, string $field): string|\WP_Error {
        if (is_string($value)) {
            return sanitize_text_field($value);
        }
        $message = $field === 'seo_title'
            ? __('SEO title must be a string.', 'sitemap-control')
            : __('Meta description must be a string.', 'sitemap-control');
        return new \WP_Error('seo_control_invalid_' . $field, $message, ['status' => 400]);
    }

    public static function save_rest($product, \WP_REST_Request $request) {
        if (!$product instanceof \WC_Product) {
            return $product;
        }

        // WooCommerce batch items can reach this hook outside normal route validation.
        $values = [];
        foreach (self::FIELDS as $field => $keys) {
            if (!$request->has_param($field)) {
                continue;
            }
            $value = self::sanitize_rest($request->get_param($field), $request, $field);
            if (is_wp_error($value)) {
                return $value;
            }
            $values[$keys['meta']] = $value;
        }
        foreach ($values as $key => $value) {
            $product->update_meta_data($key, $value);
        }
        return $product;
    }

    public static function prepare_rest(\WP_REST_Response $response, \WC_Product $product): \WP_REST_Response {
        $data = $response->get_data();
        foreach (array_keys(self::FIELDS) as $field) {
            $data[$field] = self::read($product->get_id(), $field);
        }
        $response->set_data($data);
        return $response;
    }

    public static function theme_title(string $title, int $product_id): string {
        return self::read($product_id, 'seo_title');
    }

    public static function theme_description(string $description, int $product_id): string {
        return self::read($product_id, 'meta_description');
    }

    private static function public_product(): ?\WP_Post {
        if (!is_singular('product') || is_preview() || is_paged() || (int) get_query_var('page') > 1
            || !apply_filters('seo_control_product_head_enabled', true)) {
            return null;
        }
        $post = get_queried_object();
        return $post instanceof \WP_Post && $post->post_status === 'publish' && $post->post_password === '' ? $post : null;
    }

    public static function document_title(array $parts): array {
        if (current_theme_supports('seo-control-product-seo-title')) {
            return $parts;
        }
        $post = self::public_product();
        return $post ? Title::document_parts($parts, self::read($post->ID, 'seo_title')) : $parts;
    }

    public static function auto_description(\WC_Product $product): string {
        $name = sanitize_text_field($product->get_name());
        if ($name === '') {
            return '';
        }
        $brand = Settings::site_name();
        $facts = (array) apply_filters('seo_control_product_description_facts', [], $product);
        $color = sanitize_text_field((string) ($product->get_attribute('color') ?: $product->get_attribute('pa_color')));
        if ($color !== '' && stripos($name, $color) === false) {
            $facts[] = sprintf(__('Color: %s.', 'sitemap-control'), $color);
        }
        $material = sanitize_text_field((string) ($product->get_attribute('material') ?: $product->get_attribute('pa_material')));
        if ($material !== '') {
            $facts[] = sprintf(__('Material: %s.', 'sitemap-control'), $material);
        }
        $sizes = sanitize_text_field((string) ($product->get_attribute('size') ?: $product->get_attribute('pa_size')));
        if ($sizes !== '') {
            $facts[] = sprintf(__('Size options: %s.', 'sitemap-control'), str_replace(' | ', ', ', $sizes));
        }
        if ($brand !== '') {
            $facts[] = sprintf(__('View product details at %s.', 'sitemap-control'), $brand);
        }

        $description = rtrim($name, '.!? ') . '.';
        foreach ($facts as $fact) {
            $fact = sanitize_text_field((string) $fact);
            if ($fact !== '' && mb_strlen($description . ' ' . $fact) <= 160) {
                $description .= ' ' . $fact;
            }
        }
        return mb_strlen($description) > 160 ? wp_html_excerpt($description, 159, '…') : $description;
    }

    public static function print_head(): void {
        // Legacy CourtVoro themes (< 0.2.41) print their own product tags during a staggered upgrade.
        if (current_theme_supports('seo-control-product-meta-description') || function_exists('courtvoro_product_seo_fields')) {
            return;
        }
        $post = self::public_product();
        if (!$post) {
            return;
        }
        $product = function_exists('wc_get_product') ? wc_get_product($post->ID) : null;
        $description = self::read($post->ID, 'meta_description');
        if ($description === '' && $product instanceof \WC_Product) {
            $description = self::auto_description($product);
        }
        $title = wp_get_document_title();
        $url = (string) wp_get_canonical_url($post);
        $image = '';
        $image_alt = '';
        if ($product instanceof \WC_Product) {
            $image_id = (int) $product->get_image_id();
            if ($image_id > 0) {
                $image = (string) wp_get_attachment_image_url($image_id, 'full');
                $image_alt = sanitize_text_field((string) get_post_meta($image_id, '_wp_attachment_image_alt', true)) ?: sanitize_text_field($product->get_name());
            }
        }
        if ($image === '') {
            $image = Settings::default_og_image(false);
            $image_alt = '';
        }
        Site_SEO::print_social_tags($title, $description, $url, 'product', $image, $image_alt);
    }

    public static function clean_breadcrumb_schema(array $markup): array {
        if (empty($markup['itemListElement']) || !is_array($markup['itemListElement'])) {
            return $markup;
        }
        foreach ($markup['itemListElement'] as $index => $item) {
            if (!is_array($item)) {
                continue;
            }
            if (isset($item['item']['name']) && is_string($item['item']['name'])) {
                $markup['itemListElement'][$index]['item']['name'] = self::decode_schema_text($item['item']['name']);
            }
            if (isset($item['name']) && is_string($item['name'])) {
                $markup['itemListElement'][$index]['name'] = self::decode_schema_text($item['name']);
            }
        }
        return $markup;
    }

    public static function clean_product_schema(array $markup): array {
        foreach (['name', 'description'] as $key) {
            if (isset($markup[$key]) && is_string($markup[$key])) {
                $markup[$key] = self::decode_schema_text($markup[$key]);
            }
        }
        return $markup;
    }

    private static function decode_schema_text(string $text): string {
        $decoded = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $decoded = html_entity_decode($decoded, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(wp_strip_all_tags($decoded));
    }
}
