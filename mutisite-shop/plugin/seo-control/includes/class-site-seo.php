<?php
/** Universal site-wide page & homepage SEO, Open Graph, Twitter Cards, and cache invalidation. */
declare(strict_types=1);
namespace SitemapControl;

defined('ABSPATH') || exit;

require_once __DIR__ . '/class-title.php';

final class Site_SEO {
    public const PAGE_TITLE = '_seo_control_page_seo_title';
    public const PAGE_DESCRIPTION = '_seo_control_page_meta_description';
    private const LEGACY_TITLE = 'courtvoro_seo_title';
    private const LEGACY_DESCRIPTION = 'courtvoro_seo_description';
    private const NONCE = 'seo_control_page_nonce';

    public static function boot(): void {
        add_action('add_meta_boxes_page', [self::class, 'add_panel']);
        add_action('save_post_page', [self::class, 'save_admin'], 10, 2);
        add_action('rest_api_init', [self::class, 'register_rest']);
        add_filter('document_title_parts', [self::class, 'document_title'], 15);
        add_action('wp_head', [self::class, 'print_head'], 12);

        foreach (['added_post_meta', 'updated_post_meta', 'deleted_post_meta'] as $hook) {
            add_action($hook, [self::class, 'meta_changed'], 10, 3);
        }
    }

    public static function read_page(int $post_id, string $field): string {
        $meta_key = $field === 'seo_title' ? self::PAGE_TITLE : self::PAGE_DESCRIPTION;
        $legacy_key = $field === 'seo_title' ? self::LEGACY_TITLE : self::LEGACY_DESCRIPTION;
        $stored = get_post_meta($post_id, $meta_key, false);
        $value = $stored ? $stored[0] : get_post_meta($post_id, $legacy_key, true);
        return is_string($value) ? sanitize_text_field($value) : '';
    }

    public static function home_field(string $field): string {
        $settings = Settings::get();
        if ($field === 'seo_title') {
            if ($settings['home_seo_title'] !== '') {
                return $settings['home_seo_title'];
            }
            $legacy = get_option('courtvoro_home_seo_title', '');
            return is_string($legacy) ? sanitize_text_field($legacy) : '';
        }
        if ($settings['home_meta_description'] !== '') {
            return $settings['home_meta_description'];
        }
        $legacy = get_option('courtvoro_home_seo_description', '');
        return is_string($legacy) ? sanitize_text_field($legacy) : '';
    }

    public static function add_panel(): void {
        add_meta_box('seo-control-page', __('SEO', 'sitemap-control'), [self::class, 'render_panel'], 'page', 'normal', 'high');
    }

    public static function render_panel(\WP_Post $post): void {
        wp_nonce_field(self::NONCE, self::NONCE, false);
        ?>
        <p><label for="seo-control-page-title"><strong><?php esc_html_e('SEO title', 'sitemap-control'); ?></strong></label></p>
        <input id="seo-control-page-title" name="seo_control_page_seo_title" type="text" class="large-text"
            value="<?php echo esc_attr(self::read_page($post->ID, 'seo_title')); ?>">
        <p class="description"><?php esc_html_e('Leave blank to use the page title and site name.', 'sitemap-control'); ?></p>
        <p><label for="seo-control-page-description"><strong><?php esc_html_e('Meta description', 'sitemap-control'); ?></strong></label></p>
        <textarea id="seo-control-page-description" name="seo_control_page_meta_description" class="large-text" rows="3"><?php echo esc_textarea(self::read_page($post->ID, 'meta_description')); ?></textarea>
        <p class="description"><?php esc_html_e('Write a concise search snippet for this page. Leave blank to fall back to the page excerpt.', 'sitemap-control'); ?></p>
        <?php
    }

    public static function save_admin(int $post_id, \WP_Post $post): void {
        if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id) || !current_user_can('edit_post', $post_id)) {
            return;
        }
        $nonce = $_POST[self::NONCE] ?? '';
        if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), self::NONCE)) {
            return;
        }
        $map = [
            'seo_control_page_seo_title' => self::PAGE_TITLE,
            'seo_control_page_meta_description' => self::PAGE_DESCRIPTION,
        ];
        foreach ($map as $input => $meta_key) {
            if (isset($_POST[$input]) && is_string($_POST[$input])) {
                update_post_meta($post_id, $meta_key, wp_slash(sanitize_text_field(wp_unslash($_POST[$input]))));
            }
        }
    }

    public static function register_rest(): void {
        foreach (['seo_title' => self::PAGE_TITLE, 'meta_description' => self::PAGE_DESCRIPTION] as $field => $meta_key) {
            register_rest_field('page', $field, [
                'get_callback' => static fn(array $post): string => self::read_page((int) ($post['id'] ?? 0), $field),
                'update_callback' => static function ($value, \WP_Post $post) use ($meta_key, $field) {
                    if (!current_user_can('edit_post', $post->ID)) {
                        return new \WP_Error('rest_cannot_edit', __('Sorry, you are not allowed to edit this page.', 'sitemap-control'), ['status' => 403]);
                    }
                    if (!is_string($value)) {
                        return new \WP_Error('seo_control_invalid_page_' . $field, __('Value must be a string.', 'sitemap-control'), ['status' => 400]);
                    }
                    update_post_meta($post->ID, $meta_key, wp_slash(sanitize_text_field($value)));
                    return true;
                },
                'schema' => [
                    'type' => 'string',
                    'context' => ['view', 'edit'],
                ],
            ]);
        }
    }

    public static function is_transactional_page(): bool {
        return function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page());
    }

    private static function head_enabled(): bool {
        return Plugin::meta_output_enabled(true)
            && !is_preview()
            && !is_paged()
            && (int) get_query_var('page') <= 1
            && !current_theme_supports('seo-control-site-head')
            && !function_exists('courtvoro_seo_head')
            && (bool) apply_filters('seo_control_site_head_enabled', true);
    }

    private static function resolved_context(): ?array {
        if (!self::head_enabled()) {
            return null;
        }
        if (is_front_page() && is_home()) {
            $title = self::home_field('seo_title');
            $desc = self::home_field('meta_description');
            if ($desc === '') {
                $desc = sanitize_text_field((string) get_bloginfo('description', 'raw'));
            }
            return [
                'kind' => 'home_posts',
                'title' => $title,
                'description' => $desc,
                'url' => home_url('/'),
                'type' => 'website',
                'image' => Settings::default_og_image(false),
                'image_alt' => '',
                'print_canonical' => true,
            ];
        }
        if (!is_singular('page') || self::is_transactional_page()) {
            return null;
        }
        $post = get_queried_object();
        if (!$post instanceof \WP_Post || $post->post_status !== 'publish' || $post->post_password !== '') {
            return null;
        }
        $title = self::read_page($post->ID, 'seo_title');
        $desc = self::read_page($post->ID, 'meta_description');
        if (is_front_page()) {
            if ($title === '') {
                $title = self::home_field('seo_title');
            }
            if ($desc === '') {
                $desc = self::home_field('meta_description');
            }
            if ($desc === '') {
                $desc = sanitize_text_field((string) get_bloginfo('description', 'raw'));
            }
        }
        if ($desc === '' && trim($post->post_excerpt) !== '') {
            $desc = wp_trim_words(sanitize_text_field($post->post_excerpt), 28, '…');
        }
        $thumb_id = (int) get_post_thumbnail_id($post->ID);
        $image = $thumb_id > 0 ? (string) wp_get_attachment_image_url($thumb_id, 'full') : '';
        $image_alt = $thumb_id > 0 ? sanitize_text_field((string) get_post_meta($thumb_id, '_wp_attachment_image_alt', true)) : '';
        if ($image === '') {
            $image = Settings::default_og_image(false);
            $image_alt = '';
        }
        return [
            'kind' => is_front_page() ? 'home_page' : 'page',
            'title' => $title,
            'description' => $desc,
            'url' => (string) wp_get_canonical_url($post),
            'type' => 'website',
            'image' => $image,
            'image_alt' => $image_alt,
            'print_canonical' => false,
        ];
    }

    public static function document_title(array $parts): array {
        if (!empty($parts['site'])) {
            $site_name = Settings::site_name();
            if ($site_name !== '') {
                $parts['site'] = $site_name;
            }
        }
        $ctx = self::resolved_context();
        if ($ctx && $ctx['title'] !== '') {
            return Title::document_parts($parts, $ctx['title']);
        }
        return $parts;
    }

    public static function print_social_tags(string $title, string $description, string $url, string $type = 'website', string $image = '', string $image_alt = ''): void {
        $site_name = Settings::site_name();
        if ($description !== '') {
            printf("<meta name=\"description\" content=\"%s\" />\n", esc_attr($description));
            printf("<meta property=\"og:description\" content=\"%s\" />\n", esc_attr($description));
        }
        if ($title !== '') {
            printf("<meta property=\"og:title\" content=\"%s\" />\n", esc_attr($title));
        }
        printf("<meta property=\"og:type\" content=\"%s\" />\n", esc_attr($type));
        if ($url !== '') {
            printf("<meta property=\"og:url\" content=\"%s\" />\n", esc_url($url));
        }
        if ($site_name !== '') {
            printf("<meta property=\"og:site_name\" content=\"%s\" />\n", esc_attr($site_name));
        }
        if ($image !== '') {
            printf("<meta property=\"og:image\" content=\"%s\" />\n", esc_url($image));
            if ($image_alt !== '') {
                printf("<meta property=\"og:image:alt\" content=\"%s\" />\n", esc_attr($image_alt));
            }
        }
        printf("<meta name=\"twitter:card\" content=\"%s\" />\n", $image !== '' ? 'summary_large_image' : 'summary');
        if ($title !== '') {
            printf("<meta name=\"twitter:title\" content=\"%s\" />\n", esc_attr($title));
        }
        if ($description !== '') {
            printf("<meta name=\"twitter:description\" content=\"%s\" />\n", esc_attr($description));
        }
        if ($image !== '') {
            printf("<meta name=\"twitter:image\" content=\"%s\" />\n", esc_url($image));
        }
    }

    public static function print_head(): void {
        $ctx = self::resolved_context();
        if (!$ctx) {
            return;
        }
        if (!empty($ctx['print_canonical']) && $ctx['url'] !== '') {
            printf("<link rel=\"canonical\" href=\"%s\" />\n", esc_url($ctx['url']));
        }
        $title = wp_get_document_title();
        self::print_social_tags($title, $ctx['description'], $ctx['url'], $ctx['type'], $ctx['image'], $ctx['image_alt']);
    }

    public static function meta_changed($meta_id, int $post_id, string $meta_key): void {
        $keys = [
            self::PAGE_TITLE,
            self::PAGE_DESCRIPTION,
            self::LEGACY_TITLE,
            self::LEGACY_DESCRIPTION,
            '_seo_control_product_seo_title',
            '_seo_control_meta_description',
        ];
        if (in_array($meta_key, $keys, true)
            && class_exists('\MutisiteShop\PageCache\Page_Cache')
            && in_array(get_post_type($post_id), ['page', 'product'], true)) {
            \MutisiteShop\PageCache\Page_Cache::instance()->schedule('Changed SEO metadata');
        }
    }
}
