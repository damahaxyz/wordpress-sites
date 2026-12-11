<?php
/** Per-site administration using the native Settings API. */
declare(strict_types=1);
namespace SitemapControl;

defined('ABSPATH') || exit;

final class Admin {
    public static function boot(): void {
        add_action('admin_menu', [self::class, 'menu']);
        add_action('admin_init', [self::class, 'register']);
        add_action('admin_enqueue_scripts', [self::class, 'assets']);
        add_action('wp_ajax_sitemap_control_search', [self::class, 'search']);
        add_filter('plugin_action_links_' . plugin_basename(SITEMAP_CONTROL_FILE), [self::class, 'links']);
    }

    public static function menu(): void {
        add_options_page(__('SEO Control', 'sitemap-control'), __('SEO Control', 'sitemap-control'), 'manage_options', 'sitemap-control', [self::class, 'render']);
    }

    public static function register(): void {
        register_setting('sitemap_control', Settings::OPTION, ['type' => 'array', 'sanitize_callback' => [Settings::class, 'sanitize'], 'default' => Settings::defaults(), 'show_in_rest' => false]);
    }

    public static function links(array $links): array {
        array_unshift($links, '<a href="' . esc_url(admin_url('options-general.php?page=sitemap-control')) . '">' . esc_html__('Settings', 'sitemap-control') . '</a>');
        return $links;
    }

    public static function assets(string $hook): void {
        if ($hook !== 'settings_page_sitemap-control') { return; }
        wp_enqueue_style('sitemap-control-admin', plugins_url('assets/admin.css', SITEMAP_CONTROL_FILE), [], '1.1.0');
        wp_enqueue_script('sitemap-control-admin', plugins_url('assets/admin.js', SITEMAP_CONTROL_FILE), [], '1.1.0', true);
        wp_localize_script('sitemap-control-admin', 'sitemapControl', ['url' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('sitemap_control_search'), 'add' => __('Exclude', 'sitemap-control'), 'remove' => __('Remove exclusion', 'sitemap-control'), 'empty' => __('No published content found.', 'sitemap-control'), 'error' => __('Search failed. Please try again.', 'sitemap-control'), 'searching' => __('Searching…', 'sitemap-control'), 'idLabel' => __('Content ID', 'sitemap-control'), 'removeUrl' => __('Remove URL', 'sitemap-control'), 'urlAdded' => __('URL added to the list. Save Changes to publish the whitelist.', 'sitemap-control')]);
    }

    public static function search(): void {
        if (!current_user_can('manage_options')) { wp_send_json_error(['message' => 'Forbidden'], 403); }
        check_ajax_referer('sitemap_control_search', 'nonce');
        $raw = $_GET['q'] ?? '';
        $q = is_string($raw) ? substr(sanitize_text_field(wp_unslash($raw)), 0, 120) : '';
        if (strlen($q) < 2 && !ctype_digit($q)) { wp_send_json_success([]); }
        $args = ['post_type' => array_keys(Settings::post_types()), 'post_status' => 'publish', 'posts_per_page' => 20, 'orderby' => 'title', 'order' => 'ASC', 'no_found_rows' => true];
        if (ctype_digit($q)) { $args['post__in'] = [(int) $q]; } else { $args['s'] = $q; }
        $items = [];
        if ($args['post_type']) {
            foreach ((new \WP_Query($args))->posts as $post) {
                $items[] = ['id' => $post->ID, 'title' => html_entity_decode(get_the_title($post), ENT_QUOTES, get_bloginfo('charset')), 'type' => get_post_type_object($post->post_type)->labels->singular_name];
            }
        }
        wp_send_json_success($items);
    }

    private static function checkbox(string $name, bool $checked, string $label): void {
        echo '<label><input type="checkbox" name="' . esc_attr(Settings::OPTION . '[' . $name . ']') . '" value="1" ' . checked($checked, true, false) . '> ' . esc_html($label) . '</label>';
    }

    public static function render(): void {
        if (!current_user_can('manage_options')) { wp_die(esc_html__('You cannot manage these settings.', 'sitemap-control')); }
        $settings = Settings::get();
        $automatic = $settings['enabled'] && $settings['auto_woocommerce'] ? Settings::automatic_pages() : [];
        $server = wp_sitemaps_get_server();
        $enabled = $server->sitemaps_enabled();
        ?>
        <div class="wrap sc-wrap">
            <h1><?php esc_html_e('SEO Control', 'sitemap-control'); ?></h1>
            <p><?php esc_html_e('Control the native WordPress sitemap for this site. Each site keeps its own settings, including when the plugin is network activated.', 'sitemap-control'); ?></p>
            <section class="sc-card" aria-labelledby="sc-status-title">
                <h2 id="sc-status-title"><?php esc_html_e('Current site status', 'sitemap-control'); ?></h2>
                <dl class="sc-status">
                    <dt><?php esc_html_e('Site', 'sitemap-control'); ?></dt><dd><?php echo esc_html(home_url('/')); ?></dd>
                    <dt><?php esc_html_e('Search engine visibility', 'sitemap-control'); ?></dt><dd><?php echo get_option('blog_public') ? esc_html__('Public', 'sitemap-control') : esc_html__('Discouraged — review Settings → Reading', 'sitemap-control'); ?></dd>
                    <dt><?php esc_html_e('Native sitemap', 'sitemap-control'); ?></dt><dd><?php echo $enabled ? esc_html__('Enabled', 'sitemap-control') : esc_html__('Disabled by the site configuration or another plugin', 'sitemap-control'); ?> · <a href="<?php echo esc_url($server->index->get_index_url()); ?>"><?php esc_html_e('Open sitemap index', 'sitemap-control'); ?></a></dd>
                    <dt><?php esc_html_e('Exclusion rules', 'sitemap-control'); ?></dt><dd><?php echo $settings['enabled'] ? esc_html__('Active', 'sitemap-control') : esc_html__('Paused — WordPress defaults apply', 'sitemap-control'); ?></dd>
                </dl>
                <p class="description"><?php esc_html_e('This plugin controls native WordPress sitemaps. Yoast, Rank Math and other sitemap generators need their own integration. Search engine visibility and robots.txt are managed by WordPress.', 'sitemap-control'); ?></p>
            </section>
            <form method="post" action="options.php">
                <?php settings_fields('sitemap_control'); ?>
                <section class="sc-card" aria-labelledby="sc-site-seo-title">
                    <h2 id="sc-site-seo-title"><?php esc_html_e('Homepage & social sharing defaults', 'sitemap-control'); ?></h2>
                    <p><label for="sc-home-title"><strong><?php esc_html_e('Homepage SEO title', 'sitemap-control'); ?></strong></label><br>
                    <input id="sc-home-title" type="text" class="large-text" name="<?php echo esc_attr(Settings::OPTION); ?>[home_seo_title]" value="<?php echo esc_attr($settings['home_seo_title']); ?>"></p>
                    <p class="description"><?php esc_html_e('Leave blank to use the static front page SEO title or site name and tagline.', 'sitemap-control'); ?></p>
                    <p><label for="sc-home-desc"><strong><?php esc_html_e('Homepage meta description', 'sitemap-control'); ?></strong></label><br>
                    <textarea id="sc-home-desc" class="large-text" rows="3" name="<?php echo esc_attr(Settings::OPTION); ?>[home_meta_description]"><?php echo esc_textarea($settings['home_meta_description']); ?></textarea></p>
                    <p class="description"><?php esc_html_e('Leave blank to use the static front page meta description or site tagline.', 'sitemap-control'); ?></p>
                    <p><label for="sc-default-og"><strong><?php esc_html_e('Default social sharing image URL (og:image)', 'sitemap-control'); ?></strong></label><br>
                    <input id="sc-default-og" type="url" class="large-text" name="<?php echo esc_attr(Settings::OPTION); ?>[default_og_image]" value="<?php echo esc_attr($settings['default_og_image']); ?>" placeholder="https://example.com/media/social-card.webp"></p>
                    <p class="description"><?php esc_html_e('Recommended 1200×630 image. Leave blank to fall back to the theme default, site logo, or site icon.', 'sitemap-control'); ?></p>
                </section>
                <section class="sc-card" aria-labelledby="sc-product-category-seo-title">
                    <h2 id="sc-product-category-seo-title"><?php esc_html_e('Product category SEO', 'sitemap-control'); ?></h2>
                    <p><?php self::checkbox('product_category_seo', (bool) $settings['product_category_seo'], __('Enable SEO metadata and indexing rules for WooCommerce product categories', 'sitemap-control')); ?></p>
                    <p class="description"><?php esc_html_e('Edit the title and description under Products → Categories. When sitemap rules are enabled, parent categories with products in their subcategories are also listed.', 'sitemap-control'); ?></p>
                </section>
                <section class="sc-card" aria-labelledby="sc-rules-title">
                    <h2 id="sc-rules-title"><?php esc_html_e('Automatic rules', 'sitemap-control'); ?></h2>
                    <p><?php self::checkbox('enabled', (bool) $settings['enabled'], __('Enable sitemap rules for this site', 'sitemap-control')); ?></p>
                    <p><?php self::checkbox('auto_woocommerce', (bool) $settings['auto_woocommerce'], __('Automatically exclude WooCommerce Cart, Checkout and My account', 'sitemap-control')); ?></p>
                    <p class="description"><?php esc_html_e('Follows the current WooCommerce page assignments. Shop remains included. WooCommerce is optional.', 'sitemap-control'); ?></p>
                    <?php if ($automatic) : ?>
                    <ul class="sc-automatic">
                        <?php foreach ($automatic as $role => $id) : ?>
                        <li><strong><?php echo esc_html($role); ?></strong> — <?php echo esc_html(get_the_title($id)); ?> <code>#<?php echo esc_html((string) $id); ?></code> · <a href="<?php echo esc_url(get_permalink($id)); ?>"><?php esc_html_e('View page', 'sitemap-control'); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php else : ?><p><?php esc_html_e('No automatic page exclusions are active.', 'sitemap-control'); ?></p><?php endif; ?>
                </section>
                <section class="sc-card" aria-labelledby="sc-featured-title">
                    <h2 id="sc-featured-title"><?php esc_html_e('Featured URL whitelist', 'sitemap-control'); ?></h2>
                    <p><?php esc_html_e('Select the public URLs you want in an additional sitemap, including curated filter pages. Only URLs on this site are accepted.', 'sitemap-control'); ?></p>
                    <label for="sc-featured-input"><?php esc_html_e('Add a featured URL', 'sitemap-control'); ?></label>
                    <div class="sc-search-row sc-url-row"><input id="sc-featured-input" type="text" inputmode="url" autocomplete="off" placeholder="<?php echo esc_attr(home_url('/')); ?>"><button id="sc-featured-add" type="button" class="button"><?php esc_html_e('Add URL', 'sitemap-control'); ?></button></div>
                    <p id="sc-featured-status" role="status" aria-live="polite"></p>
                    <label for="sc-featured-urls"><?php esc_html_e('Featured URLs — one per line', 'sitemap-control'); ?></label>
                    <p id="sc-featured-help" class="description"><?php esc_html_e('Paste full URLs or site-relative paths. Edit or delete lines to change the list. Saving removes anchors, normalizes query parameters and merges duplicates; off-site, sensitive and excluded utility URLs are skipped.', 'sitemap-control'); ?></p>
                    <textarea id="sc-featured-urls" name="<?php echo esc_attr(Settings::OPTION); ?>[featured_urls]" rows="6" aria-describedby="sc-featured-help" spellcheck="false"><?php echo esc_textarea(implode("\n", $settings['featured_urls'])); ?></textarea>
                    <ul id="sc-featured-list" class="sc-content-list"></ul>
                    <p><?php printf(esc_html__('%d valid URLs currently saved.', 'sitemap-control'), count($settings['featured_urls'])); ?>
                    <?php if ($settings['enabled'] && $settings['featured_urls']) : ?>
                        <a href="<?php echo esc_url(get_sitemap_url('scfeatured')); ?>"><?php esc_html_e('Open featured URL sitemap', 'sitemap-control'); ?></a>
                    <?php endif; ?></p>
                    <p class="description"><?php esc_html_e('Add canonical pages that return 200 and are intended for indexing. Listing a URL does not change its title, canonical tag or noindex setting. Existing content and utility-page exclusions take priority.', 'sitemap-control'); ?></p>
                </section>
                <section class="sc-card" aria-labelledby="sc-manual-title">
                    <h2 id="sc-manual-title"><?php esc_html_e('Manual content exclusions', 'sitemap-control'); ?></h2>
                    <label for="sc-search"><?php esc_html_e('Find published content by title or ID', 'sitemap-control'); ?></label>
                    <div class="sc-search-row"><input id="sc-search" type="search" autocomplete="off"><button id="sc-search-button" class="button" type="button"><?php esc_html_e('Search', 'sitemap-control'); ?></button></div>
                    <p id="sc-search-status" role="status" aria-live="polite"></p>
                    <ul id="sc-search-results" class="sc-content-list"></ul>
                    <label for="sc-manual-ids"><?php esc_html_e('Excluded content IDs', 'sitemap-control'); ?></label>
                    <p class="description" id="sc-ids-help"><?php esc_html_e('Search above to add items, or enter IDs separated by commas or new lines. IDs are validated against this site when saved.', 'sitemap-control'); ?></p>
                    <textarea id="sc-manual-ids" name="<?php echo esc_attr(Settings::OPTION); ?>[manual_ids]" rows="3" aria-describedby="sc-ids-help"><?php echo esc_textarea(implode(', ', Settings::ids($settings['manual_ids']))); ?></textarea>
                    <ul id="sc-selected" class="sc-content-list">
                        <?php foreach (Settings::ids($settings['manual_ids']) as $id) : ?>
                        <li data-id="<?php echo esc_attr((string) $id); ?>" data-title="<?php echo esc_attr(get_the_title($id)); ?>"><?php echo esc_html(get_the_title($id)); ?> <code>#<?php echo esc_html((string) $id); ?></code></li>
                        <?php endforeach; ?>
                    </ul>
                    <p><?php self::checkbox('manual_noindex', (bool) $settings['manual_noindex'], __('Also add noindex to manually excluded content', 'sitemap-control')); ?></p>
                    <p class="description"><?php esc_html_e('Sitemap exclusion and search indexing are separate controls. This optional setting only applies to the manually selected content; it preserves existing robots directives.', 'sitemap-control'); ?></p>
                </section>
                <section class="sc-card" aria-labelledby="sc-types-title">
                    <h2 id="sc-types-title"><?php esc_html_e('Content types and archives', 'sitemap-control'); ?></h2>
                    <fieldset><legend><?php esc_html_e('Exclude these content types', 'sitemap-control'); ?></legend><div class="sc-options">
                        <?php foreach (Settings::post_types() as $name => $type) : ?>
                        <label><input type="checkbox" name="<?php echo esc_attr(Settings::OPTION); ?>[excluded_post_types][]" value="<?php echo esc_attr($name); ?>" <?php checked(in_array($name, $settings['excluded_post_types'], true)); ?>> <?php echo esc_html($type->labels->name); ?> <code><?php echo esc_html($name); ?></code></label>
                        <?php endforeach; ?>
                    </div></fieldset>
                    <fieldset><legend><?php esc_html_e('Exclude these taxonomies', 'sitemap-control'); ?></legend><div class="sc-options">
                        <?php foreach (Settings::taxonomies() as $name => $taxonomy) : ?>
                        <label><input type="checkbox" name="<?php echo esc_attr(Settings::OPTION); ?>[excluded_taxonomies][]" value="<?php echo esc_attr($name); ?>" <?php checked(in_array($name, $settings['excluded_taxonomies'], true)); ?>> <?php echo esc_html($taxonomy->labels->name); ?> <code><?php echo esc_html($name); ?></code></label>
                        <?php endforeach; ?>
                    </div></fieldset>
                    <p><?php self::checkbox('include_authors', (bool) $settings['include_authors'], __('Include author archives in the sitemap', 'sitemap-control')); ?></p>
                    <p class="description"><?php esc_html_e('These controls affect sitemap inclusion. They do not change archive access or add noindex to entire content types.', 'sitemap-control'); ?></p>
                </section>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}
