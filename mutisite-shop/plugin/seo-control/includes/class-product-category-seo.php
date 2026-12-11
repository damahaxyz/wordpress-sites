<?php
/** Product category editing, archive SEO and native sitemap entries. */
declare(strict_types=1);
namespace SitemapControl;

defined('ABSPATH') || exit;

require_once __DIR__ . '/class-title.php';

final class Product_Category_SEO {
    public const TITLE = '_seo_control_category_title';
    public const DESCRIPTION = '_seo_control_category_description';
    private const TAXONOMY = 'product_cat';
    private const NONCE = 'seo_control_category_nonce';

    public static function boot(): void {
        add_action('product_cat_edit_form_fields', [self::class, 'render_fields']);
        add_action('edited_product_cat', [self::class, 'save']);
        add_filter('woocommerce_rest_product_cat_schema', [self::class, 'rest_schema']);
        add_action('woocommerce_rest_insert_product_cat', [self::class, 'rest_save'], 10, 2);
        add_filter('woocommerce_rest_prepare_product_cat', [self::class, 'rest_prepare'], 10, 2);
        add_filter('seo_control_product_category_head_enabled', [Plugin::class, 'meta_output_enabled']);
        add_filter('document_title_parts', [self::class, 'title']);
        add_filter('wp_robots', [self::class, 'robots'], 20);
        add_action('wp_head', [self::class, 'head']);
        add_filter('wp_sitemaps_taxonomies_query_args', [self::class, 'sitemap_query'], 10, 2);
    }

    public static function render_fields(\WP_Term $term): void {
        ?>
        <tr class="form-field">
            <th scope="row"><label for="<?php echo esc_attr(self::TITLE); ?>"><?php esc_html_e('SEO title', 'sitemap-control'); ?></label></th>
            <td>
                <?php wp_nonce_field(self::NONCE, self::NONCE, false); ?>
                <input type="text" id="<?php echo esc_attr(self::TITLE); ?>" name="<?php echo esc_attr(self::TITLE); ?>" value="<?php echo esc_attr(self::read($term, self::TITLE)); ?>">
                <p class="description"><?php esc_html_e('Leave blank to use the category name and site name.', 'sitemap-control'); ?></p>
            </td>
        </tr>
        <tr class="form-field">
            <th scope="row"><label for="<?php echo esc_attr(self::DESCRIPTION); ?>"><?php esc_html_e('Meta description', 'sitemap-control'); ?></label></th>
            <td>
                <textarea id="<?php echo esc_attr(self::DESCRIPTION); ?>" name="<?php echo esc_attr(self::DESCRIPTION); ?>" rows="4"><?php echo esc_textarea(self::read($term, self::DESCRIPTION)); ?></textarea>
                <p class="description"><?php esc_html_e('Leave blank to use an excerpt of the category description.', 'sitemap-control'); ?></p>
            </td>
        </tr>
        <?php
    }

    public static function save(int $term_id): void {
        $nonce = $_POST[self::NONCE] ?? '';
        if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), self::NONCE) || !current_user_can('edit_term', $term_id)) {
            return;
        }
        foreach ([self::TITLE, self::DESCRIPTION] as $key) {
            $value = $_POST[$key] ?? null;
            if (is_string($value)) {
                update_term_meta($term_id, $key, wp_slash(sanitize_text_field(wp_unslash($value))));
            }
        }
    }

    private static function read(\WP_Term $term, string $key): string {
        return sanitize_text_field(get_term_meta($term->term_id, $key, true));
    }

    public static function rest_schema(array $schema): array {
        $labels = [
            'seo_title' => __('Custom product category SEO title.', 'sitemap-control'),
            'meta_description' => __('Custom product category meta description.', 'sitemap-control'),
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
        return new \WP_Error('seo_control_invalid_category_' . $field, $message, ['status' => 400]);
    }

    public static function rest_save(\WP_Term $term, \WP_REST_Request $request): void {
        $map = ['seo_title' => self::TITLE, 'meta_description' => self::DESCRIPTION];
        foreach ($map as $param => $meta_key) {
            if (!$request->has_param($param)) {
                continue;
            }
            $value = $request->get_param($param);
            if (is_string($value)) {
                update_term_meta($term->term_id, $meta_key, wp_slash(sanitize_text_field($value)));
            }
        }
    }

    public static function rest_prepare(\WP_REST_Response $response, \WP_Term $term): \WP_REST_Response {
        $data = $response->get_data();
        $data['seo_title'] = self::read($term, self::TITLE);
        $data['meta_description'] = self::read($term, self::DESCRIPTION);
        $response->set_data($data);
        return $response;
    }

    private static function category(): ?\WP_Term {
        if (!is_tax(self::TAXONOMY) || is_preview() || !Settings::get()['product_category_seo']
            || !apply_filters('seo_control_product_category_head_enabled', true)) {
            return null;
        }
        $term = get_queried_object();
        return $term instanceof \WP_Term ? $term : null;
    }

    private static function is_shop_archive(): bool {
        return function_exists('is_shop') && is_shop() && !is_search() && !is_preview()
            && Settings::get()['product_category_seo']
            && apply_filters('seo_control_product_category_head_enabled', true);
    }

    private static function populated_ids(): array {
        // Core's hierarchical term query includes a parent with non-empty descendants.
        $ids = get_terms(['taxonomy' => self::TAXONOMY, 'hide_empty' => true, 'hierarchical' => true, 'fields' => 'ids']);
        return is_array($ids) ? array_map('intval', $ids) : [];
    }

    public static function sitemap_query(array $args, string $taxonomy): array {
        if ($taxonomy !== self::TAXONOMY) {
            return $args;
        }
        $settings = Settings::get();
        if (!$settings['enabled'] || !$settings['product_category_seo'] || empty($args['hide_empty'])
            || !empty($args['include']) || !empty($args['exclude']) || !empty($args['exclude_tree'])) {
            return $args;
        }
        $ids = self::populated_ids();
        if (!$ids) {
            return $args;
        }
        // The core count query skips hierarchical processing. Apply the same IDs to count and URL queries.
        $args['include'] = $ids;
        $args['hide_empty'] = false;
        return $args;
    }

    public static function title(array $parts): array {
        $term = self::category();
        if ($term) {
            $query = self::catalog_query();
            $featured = self::featured_url(self::term_url($term), $query);
            $metadata = self::featured_category_metadata($term, $featured, $query);
            return Title::document_parts($parts, $metadata['title'] ?? self::read($term, self::TITLE));
        }
        if (self::is_shop_archive()) {
            $url = self::shop_url();
            $query = self::catalog_query();
            $featured = self::featured_url($url, $query);
            $override = sanitize_text_field((string) apply_filters('seo_control_shop_seo_title', '', $featured, $query));
            return Title::document_parts($parts, $override);
        }
        return $parts;
    }

    public static function robots(array $robots): array {
        $term = self::category();
        if ($term) {
            $query = self::catalog_query();
            if (!in_array($term->term_id, self::populated_ids(), true) || ($query && self::featured_url(self::term_url($term), $query) === '')) {
                $robots['noindex'] = true;
            }
            return $robots;
        }
        if (self::is_shop_archive()) {
            $query = self::catalog_query();
            if ($query && self::featured_url(self::shop_url(), $query) === '') {
                $robots['noindex'] = true;
            }
        }
        return $robots;
    }

    private static function catalog_query(): array {
        $raw = wp_unslash($_GET);
        $pattern = (string) apply_filters(
            'seo_control_catalog_query_pattern',
            '/^(?:orderby|cv_filter|hg_[a-z0-9_-]+|min_price|max_price|rating_filter|filter_stock_status|filter_[a-z0-9_-]+|query_type_[a-z0-9_-]+)$/'
        );
        $matched = $pattern !== ''
            ? array_filter($raw, static fn($key): bool => @preg_match($pattern, (string) $key) === 1, ARRAY_FILTER_USE_KEY)
            : [];
        $filtered = apply_filters('seo_control_catalog_query', $matched, $raw);
        return is_array($filtered) ? $filtered : $matched;
    }

    private static function paginate_url(string $url): string {
        if ($url === '') {
            return '';
        }
        $page = (int) get_query_var('paged');
        if ($page > 1) {
            global $wp_rewrite;
            return $wp_rewrite->using_permalinks() && !str_contains($url, '?')
                ? user_trailingslashit(trailingslashit($url) . $wp_rewrite->pagination_base . '/' . $page, 'paged')
                : add_query_arg('paged', $page, $url);
        }
        return $url;
    }

    private static function term_url(\WP_Term $term): string {
        $url = get_term_link($term);
        return is_wp_error($url) ? '' : self::paginate_url($url);
    }

    private static function shop_base_url(): string {
        if (!function_exists('wc_get_page_permalink')) {
            return '';
        }
        $url = wc_get_page_permalink('shop');
        return is_string($url) && $url !== '' ? $url : '';
    }

    private static function shop_url(): string {
        return self::paginate_url(self::shop_base_url());
    }

    private static function featured_url(string $url, array $query): string {
        if ($url === '' || !$query || array_key_exists('orderby', $query)) {
            return '';
        }
        $settings = Settings::get();
        if (!$settings['enabled'] || !$settings['featured_urls']) {
            return '';
        }
        $candidate = Featured_URLs::normalize([add_query_arg($query, $url)], $settings)['urls'][0] ?? '';
        return in_array($candidate, $settings['featured_urls'], true) ? $candidate : '';
    }

    private static function featured_category_metadata(\WP_Term $term, string $featured, array $query): array {
        if ($featured === '') {
            return [];
        }
        $metadata = apply_filters('seo_control_featured_category_metadata', [], $term, $featured, $query);
        if (!is_array($metadata)) {
            return [];
        }
        return array_filter([
            'title' => is_string($metadata['title'] ?? null) ? sanitize_text_field($metadata['title']) : '',
            'description' => is_string($metadata['description'] ?? null) ? sanitize_text_field($metadata['description']) : '',
        ], static fn(string $value): bool => $value !== '');
    }

    private static function print_social_tags(string $title, string $description, string $canonical, string $image = ''): void {
        $site_name = sanitize_text_field((string) apply_filters('seo_control_site_title_name', get_bloginfo('name', 'raw')));
        if ($description !== '') {
            printf("<meta name=\"description\" content=\"%s\" />\n", esc_attr($description));
            printf("<meta property=\"og:description\" content=\"%s\" />\n", esc_attr($description));
        }
        printf("<meta property=\"og:title\" content=\"%s\" />\n", esc_attr($title));
        printf("<meta property=\"og:type\" content=\"website\" />\n");
        printf("<meta property=\"og:url\" content=\"%s\" />\n", esc_url($canonical));
        if ($site_name !== '') {
            printf("<meta property=\"og:site_name\" content=\"%s\" />\n", esc_attr($site_name));
        }
        if ($image !== '') {
            printf("<meta property=\"og:image\" content=\"%s\" />\n", esc_url($image));
        }
        printf("<meta name=\"twitter:card\" content=\"%s\" />\n", $image !== '' ? 'summary_large_image' : 'summary');
        printf("<meta name=\"twitter:title\" content=\"%s\" />\n", esc_attr($title));
        if ($description !== '') {
            printf("<meta name=\"twitter:description\" content=\"%s\" />\n", esc_attr($description));
        }
        if ($image !== '') {
            printf("<meta name=\"twitter:image\" content=\"%s\" />\n", esc_url($image));
        }
    }

    private static function default_og_image(bool $include_shop_thumb = false): string {
        return Settings::default_og_image($include_shop_thumb);
    }

    private static function default_shop_description(): string {
        if (!function_exists('wc_get_page_id')) {
            return '';
        }
        $shop_id = (int) wc_get_page_id('shop');
        if ($shop_id <= 0) {
            return '';
        }
        $post = get_post($shop_id);
        if (!$post instanceof \WP_Post) {
            return '';
        }
        $source = trim($post->post_excerpt) !== ''
            ? $post->post_excerpt
            : wp_strip_all_tags(strip_shortcodes($post->post_content));
        $source = sanitize_text_field($source);
        return $source !== '' ? wp_trim_words($source, 25, '…') : '';
    }

    public static function head(): void {
        $term = self::category();
        if ($term) {
            if (($url = self::term_url($term)) === '') {
                return;
            }
            $query = self::catalog_query();
            $featured = self::featured_url($url, $query);
            $canonical = $featured ?: $url;
            printf("<link rel=\"canonical\" href=\"%s\" />\n", esc_url($canonical));
            // Keep the first-page description specific to the category landing page.
            if (is_paged() || ($query && $featured === '') || !in_array($term->term_id, self::populated_ids(), true)) {
                return;
            }
            $metadata = self::featured_category_metadata($term, $featured, $query);
            $description = $metadata['description'] ?? self::read($term, self::DESCRIPTION);
            if ($description === '') {
                $description = wp_trim_words(sanitize_text_field($term->description), 25, '…');
            }
            $thumb_id = (int) get_term_meta($term->term_id, 'thumbnail_id', true);
            $image = $thumb_id > 0 ? (string) wp_get_attachment_image_url($thumb_id, 'full') : '';
            if ($image === '') {
                $image = self::default_og_image(false);
            }
            self::print_social_tags(wp_get_document_title(), $description, $canonical, $image);
            return;
        }

        if (!self::is_shop_archive() || ($url = self::shop_url()) === '') {
            return;
        }
        $query = self::catalog_query();
        $featured = self::featured_url($url, $query);
        $canonical = $featured !== '' ? $featured : ($query ? self::shop_base_url() : $url);
        printf("<link rel=\"canonical\" href=\"%s\" />\n", esc_url($canonical));
        if (is_paged() || ($query && $featured === '')) {
            return;
        }
        $description = sanitize_text_field((string) apply_filters('seo_control_shop_meta_description', '', $featured, $query));
        if ($description === '' && $featured === '') {
            $description = self::default_shop_description();
        }
        self::print_social_tags(wp_get_document_title(), $description, $canonical, self::default_og_image(true));
    }
}
