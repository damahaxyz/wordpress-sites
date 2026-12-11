<?php
declare(strict_types=1);

namespace MutisiteShop\Campaigns;

defined('ABSPATH') || exit;

function field(string $key, string $label, string $value, string $type = 'text', string $placeholder = '', string $desc = ''): void {
    $id = 'mshop-campaign-' . $key;
    echo '<div class="mshop-field">';
    echo '<label for="' . esc_attr($id) . '"><strong>' . esc_html($label) . '</strong></label>';
    echo '<input class="regular-text" id="' . esc_attr($id) . '" type="' . esc_attr($type)
        . '" name="mshop_campaign[' . esc_attr($key) . ']" value="' . esc_attr($value) . '"';
    if ($placeholder !== '') {
        echo ' placeholder="' . esc_attr($placeholder) . '"';
    }
    echo '>';
    if ($desc !== '') {
        echo '<p class="description">' . esc_html($desc) . '</p>';
    }
    echo '</div>';
}

function media_field(string $key, string $label, int $id, string $desc = ''): void {
    ?>
    <div class="mshop-field mshop-campaign-media">
        <label><strong><?php echo esc_html($label); ?></strong></label>
        <input type="hidden" name="mshop_campaign[<?php echo esc_attr($key); ?>]" value="<?php echo esc_attr((string) $id); ?>">
        <div class="mshop-campaign-media-preview"><?php echo $id ? wp_get_attachment_image($id, 'medium') : ''; ?></div>
        <p class="mshop-media-actions">
            <button type="button" class="button mshop-campaign-media-select"><?php esc_html_e('Select image', 'campaign-manager'); ?></button>
            <button type="button" class="button mshop-campaign-media-remove"><?php esc_html_e('Remove', 'campaign-manager'); ?></button>
        </p>
        <?php if ($desc !== '') : ?>
            <p class="description"><?php echo esc_html($desc); ?></p>
        <?php endif; ?>
    </div>
    <?php
}

function preview_url(int $id, bool $landing = false): string {
    $base = $landing ? (string) get_permalink($id) : home_url('/');
    if ($base === '') {
        $base = home_url('/');
    }
    $args = [PREVIEW => $id, '_wpnonce' => wp_create_nonce(preview_nonce($id))];
    if ($landing && get_post_status($id) !== 'publish') {
        $args['preview'] = 'true';
    }
    return add_query_arg($args, $base);
}

function local_time(int $time, string $format = 'Y-m-d H:i T'): string {
    return $time ? wp_date($format, $time, timezone()) : '';
}

function annual_date_fields(string $key, string $label, string $rule, string $default_time): void {
    $name = 'mshop_campaign[' . $key;
    $time_val = $rule !== '' ? substr($rule, 6, 5) : $default_time;
    ?>
    <fieldset class="mshop-date-row">
        <legend><strong><?php echo esc_html($label); ?></strong></legend>
        <label><?php esc_html_e('Month', 'campaign-manager'); ?>
            <select name="<?php echo esc_attr($name . '_month]'); ?>">
                <option value=""><?php esc_html_e('Choose', 'campaign-manager'); ?></option>
                <?php for ($month = 1; $month <= 12; $month++) : ?>
                    <option value="<?php echo esc_attr((string) $month); ?>" <?php selected((int) substr($rule, 0, 2), $month); ?>><?php echo esc_html(wp_date('F', gmmktime(12, 0, 0, $month, 15, 2000))); ?></option>
                <?php endfor; ?>
            </select>
        </label>
        <label><?php esc_html_e('Day', 'campaign-manager'); ?>
            <input type="number" min="1" max="31" name="<?php echo esc_attr($name . '_day]'); ?>" value="<?php echo esc_attr($rule === '' ? '' : (string) (int) substr($rule, 3, 2)); ?>">
        </label>
        <label><?php esc_html_e('Time', 'campaign-manager'); ?>
            <input type="time" name="<?php echo esc_attr($name . '_time]'); ?>" value="<?php echo esc_attr($time_val); ?>">
        </label>
    </fieldset>
    <?php
}

function edit_box(\WP_Post $post): void {
    $campaign = data($post);
    $zone = campaign_timezone($campaign);
    $ref_zone = network_reference_timezone();
    $now = time();
    $window = window_after($campaign, $now);
    $mode = $campaign['schedule_mode'];
    $start_date = $campaign['start'] > 0 ? date_at($campaign['start'], $zone)->format('Y-m-d') : '';
    $start_time = $campaign['start'] > 0 ? date_at($campaign['start'], $zone)->format('H:i') : '00:00';
    $end_date = $campaign['end'] > 0 ? date_at($campaign['end'], $zone)->format('Y-m-d') : '';
    $end_time = $campaign['end'] > 0 ? date_at($campaign['end'], $zone)->format('H:i') : '23:59';
    $landing_url = $post->post_status !== 'auto-draft' ? (string) get_permalink($post->ID) : '';

    wp_nonce_field('mshop_campaign_save', '_mshop_campaign_nonce', false);
    ?>
    <div class="mshop-admin-form">
        <div class="mshop-section">
            <h3><?php esc_html_e('1. Campaign Basics', 'campaign-manager'); ?></h3>
            <div class="mshop-grid-2">
                <?php
                field('title', __('Public title', 'campaign-manager'), $campaign['title'], 'text', __('e.g. Black Friday Jersey Sale', 'campaign-manager'));
                field('badge', __('Badge / Eyebrow (optional)', 'campaign-manager'), $campaign['badge'], 'text', __('e.g. BLACK FRIDAY · LIMITED DROP', 'campaign-manager'));
                ?>
            </div>
            <div class="mshop-grid-2">
                <?php
                field('summary', __('Short summary (Hero & cards)', 'campaign-manager'), $campaign['summary'], 'text', __('One or two concise sentences shown on homepage banners.', 'campaign-manager'));
                field('offer_note', __('Offer highlight (optional)', 'campaign-manager'), $campaign['offer_note'], 'text', __('e.g. 20% Off · Free Shipping Over $99', 'campaign-manager'));
                ?>
            </div>
            <?php media_field('image_id', __('Main banner image', 'campaign-manager'), $campaign['image_id'], __('Used by themes for the homepage hero and Open Graph preview.', 'campaign-manager')); ?>
        </div>

        <div class="mshop-section">
            <h3><?php esc_html_e('2. Schedule & Status', 'campaign-manager'); ?></h3>
            <p class="description">
                <?php printf(esc_html__('Active timezone: %s. Start time defaults to 00:00 and end time defaults to 23:59.', 'campaign-manager'), esc_html($zone->getName())); ?>
            </p>
            <p class="mshop-mode-toggle">
                <label><input type="radio" name="mshop_campaign[schedule_mode]" value="fixed" <?php checked($mode, 'fixed'); ?>> <?php esc_html_e('One-time (exact dates)', 'campaign-manager'); ?></label>
                <label><input type="radio" name="mshop_campaign[schedule_mode]" value="annual" <?php checked($mode, 'annual'); ?>> <?php esc_html_e('Repeat every year (month & day)', 'campaign-manager'); ?></label>
            </p>

            <div class="mshop-schedule-panel" data-schedule-panel="fixed"<?php echo $mode !== 'fixed' ? ' hidden' : ''; ?>>
                <div class="mshop-grid-2">
                    <fieldset class="mshop-date-row">
                        <legend><strong><?php esc_html_e('Start', 'campaign-manager'); ?></strong></legend>
                        <input type="date" name="mshop_campaign[fixed_start_date]" value="<?php echo esc_attr($start_date); ?>">
                        <input type="time" name="mshop_campaign[fixed_start_time]" value="<?php echo esc_attr($start_time); ?>">
                    </fieldset>
                    <fieldset class="mshop-date-row">
                        <legend><strong><?php esc_html_e('End', 'campaign-manager'); ?></strong></legend>
                        <input type="date" name="mshop_campaign[fixed_end_date]" value="<?php echo esc_attr($end_date); ?>">
                        <input type="time" name="mshop_campaign[fixed_end_time]" value="<?php echo esc_attr($end_time); ?>">
                    </fieldset>
                </div>
            </div>

            <div class="mshop-schedule-panel" data-schedule-panel="annual"<?php echo $mode !== 'annual' ? ' hidden' : ''; ?>>
                <div class="mshop-grid-2">
                    <?php
                    annual_date_fields('start', __('Start (annual)', 'campaign-manager'), $campaign['start_rule'], '00:00');
                    annual_date_fields('end', __('End (annual)', 'campaign-manager'), $campaign['end_rule'], '23:59');
                    ?>
                </div>
                <p class="description"><?php esc_html_e('Cross-year windows (e.g. Dec 20 → Jan 5) are supported automatically.', 'campaign-manager'); ?></p>
            </div>

            <div class="mshop-grid-2">
                <div class="mshop-field">
                    <label for="mshop-campaign-status"><strong><?php esc_html_e('Status', 'campaign-manager'); ?></strong></label>
                    <select id="mshop-campaign-status" name="mshop_campaign[status]">
                        <option value="enabled" <?php selected($campaign['status'], 'enabled'); ?>><?php esc_html_e('Enabled (auto-show on schedule)', 'campaign-manager'); ?></option>
                        <option value="paused" <?php selected($campaign['status'], 'paused'); ?>><?php esc_html_e('Paused (hide immediately)', 'campaign-manager'); ?></option>
                    </select>
                    <?php if ($post->post_status !== 'auto-draft') : ?>
                        <p class="description"><?php printf(esc_html__('Current state: %s', 'campaign-manager'), esc_html(campaign_status($post, $campaign, $now))); ?></p>
                    <?php endif; ?>
                </div>
                <?php field('slug', __('Landing URL slug (optional)', 'campaign-manager'), $post->post_name, 'text', __('e.g. black-friday-2026', 'campaign-manager'), $landing_url !== '' ? sprintf(__('Page URL: %s', 'campaign-manager'), $landing_url) : __('Generated automatically from title on save.', 'campaign-manager')); ?>
            </div>

            <?php if ($window) : ?>
                <div class="mshop-schedule-summary">
                    <strong><?php esc_html_e('Resolved window:', 'campaign-manager'); ?></strong>
                    <?php printf(esc_html__('%1$s → %2$s', 'campaign-manager'),
                        esc_html(wp_date('Y-m-d H:i T', $window['start'], $zone)),
                        esc_html(wp_date('Y-m-d H:i T', $window['end'], $zone))); ?>
                    <?php if ($ref_zone && $ref_zone->getName() !== $zone->getName()) : ?>
                        <span class="mshop-ref-tz">
                            (<?php echo esc_html($ref_zone->getName()); ?>:
                            <?php printf(esc_html__('%1$s → %2$s', 'campaign-manager'),
                                esc_html(wp_date('Y-m-d H:i', $window['start'], $ref_zone)),
                                esc_html(wp_date('Y-m-d H:i', $window['end'], $ref_zone))); ?>)
                        </span>
                    <?php endif; ?>
                    <?php foreach (campaigns() as $other) :
                        $record = data($other);
                        $other_window = $other->ID !== $post->ID && $record['status'] === 'enabled' && ready($record) ? window_after($record, $window['start']) : null;
                        if ($other_window && $other_window['start'] < $window['end']) : ?>
                            <div class="mshop-overlap-warning">
                                <?php printf(esc_html__('Overlaps with "%s" (priority %d).', 'campaign-manager'), esc_html(get_the_title($other)), $record['priority']); ?>
                            </div>
                        <?php endif;
                    endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="mshop-section">
            <h3><?php esc_html_e('3. Built-in HTML Landing Page & CTA', 'campaign-manager'); ?></h3>
            <p class="description">
                <?php esc_html_e('Paste campaign HTML directly below — no separate WordPress Page required. Clicking the homepage campaign CTA will automatically open this dedicated landing page unless you set a custom Button destination.', 'campaign-manager'); ?>
            </p>
            <div class="mshop-field mshop-landing-editor">
                <div class="mshop-landing-editor-toolbar">
                    <label for="mshop-campaign-html"><strong><?php esc_html_e('Landing page HTML', 'campaign-manager'); ?></strong></label>
                    <div class="mshop-landing-editor-actions">
                        <button type="button" class="button" data-mshop-format-html hidden><?php esc_html_e('Format HTML', 'campaign-manager'); ?></button>
                        <?php if ($post->post_status !== 'auto-draft') : ?>
                            <a class="button" href="<?php echo esc_url(preview_url($post->ID, true)); ?>" target="_blank" rel="noopener"><?php esc_html_e('Preview saved page', 'campaign-manager'); ?></a>
                        <?php endif; ?>
                    </div>
                </div>
                <textarea id="mshop-campaign-html" class="large-text code mshop-code-area" name="mshop_campaign[html]" rows="16" spellcheck="false" aria-describedby="mshop-campaign-html-help" placeholder="<section class=&quot;promo-hero&quot;>..."><?php echo esc_textarea($campaign['html_raw']); ?></textarea>
                <p id="mshop-campaign-html-help" class="description"><?php esc_html_e('WooCommerce shortcodes such as [products] work here. Save the campaign before previewing your changes.', 'campaign-manager'); ?></p>
            </div>
            <details class="mshop-details">
                <summary><strong><?php esc_html_e('Scoped CSS & Landing Page Policy (optional)', 'campaign-manager'); ?></strong></summary>
                <div class="mshop-details-body">
                    <div class="mshop-field">
                        <label for="mshop-campaign-css"><strong><?php esc_html_e('Landing page CSS (automatically scoped to .mshop-campaign-page)', 'campaign-manager'); ?></strong></label>
                        <textarea id="mshop-campaign-css" class="large-text code mshop-code-area" name="mshop_campaign[page_css]" rows="5" placeholder=".promo-hero { padding: 3rem 1.5rem; border-radius: 16px; }"><?php echo esc_textarea($campaign['page_css']); ?></textarea>
                    </div>
                    <div class="mshop-grid-2">
                        <div class="mshop-field">
                            <label for="mshop-campaign-behavior"><strong><?php esc_html_e('When campaign is inactive', 'campaign-manager'); ?></strong></label>
                            <select id="mshop-campaign-behavior" name="mshop_campaign[page_behavior]">
                                <option value="redirect_shop" <?php selected($campaign['page_behavior'], 'redirect_shop'); ?>><?php esc_html_e('Redirect visitors to Shop (recommended)', 'campaign-manager'); ?></option>
                                <option value="notice" <?php selected($campaign['page_behavior'], 'notice'); ?>><?php esc_html_e('Show upcoming/ended status notice (noindex)', 'campaign-manager'); ?></option>
                                <option value="evergreen" <?php selected($campaign['page_behavior'], 'evergreen'); ?>><?php esc_html_e('Keep HTML page accessible year-round (evergreen)', 'campaign-manager'); ?></option>
                            </select>
                        </div>
                        <div class="mshop-field">
                            <label><strong><?php esc_html_e('Search engine indexing', 'campaign-manager'); ?></strong></label>
                            <label class="mshop-checkbox-row">
                                <input type="checkbox" name="mshop_campaign[indexable]" value="1" <?php checked($campaign['indexable']); ?>>
                                <?php esc_html_e('Allow search engines & XML Sitemap to index this landing page (off by default for short promos)', 'campaign-manager'); ?>
                            </label>
                        </div>
                    </div>
                </div>
            </details>

            <div class="mshop-grid-2" style="margin-top: 12px;">
                <?php
                field('cta_label', __('CTA button text (optional)', 'campaign-manager'), $campaign['cta_label'], 'text', __('Default: Explore the campaign', 'campaign-manager'));
                field('cta_url', __('Custom CTA destination URL (optional)', 'campaign-manager'), $campaign['cta_url'], 'text', __('Leave blank to auto-link to landing page or category', 'campaign-manager'));
                ?>
            </div>
        </div>

        <?php if (taxonomy_exists('product_cat')) : ?>
            <div class="mshop-section">
                <h3><?php esc_html_e('4. Featured Products (optional)', 'campaign-manager'); ?></h3>
                <div class="mshop-grid-2">
                    <div class="mshop-field">
                        <label for="mshop-campaign-category"><strong><?php esc_html_e('Product category', 'campaign-manager'); ?></strong></label>
                        <?php wp_dropdown_categories([
                            'taxonomy' => 'product_cat',
                            'hide_empty' => false,
                            'hierarchical' => true,
                            'show_option_none' => __('None (optional)', 'campaign-manager'),
                            'option_none_value' => '0',
                            'name' => 'mshop_campaign[category_id]',
                            'id' => 'mshop-campaign-category',
                            'selected' => $campaign['category_id'],
                        ]); ?>
                        <p class="description"><?php esc_html_e('Used by themes via mutisite_campaign_products() when no specific products are selected.', 'campaign-manager'); ?></p>
                    </div>
                    <div class="mshop-field mshop-product-picker"
                         data-ajax-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"
                         data-nonce="<?php echo esc_attr(wp_create_nonce('mshop_campaign_product_search')); ?>">
                        <label for="mshop-product-search"><strong><?php esc_html_e('Specific products (up to 8, takes priority over category)', 'campaign-manager'); ?></strong></label>
                        <input type="hidden" class="mshop-product-ids" name="mshop_campaign[product_ids]" value="<?php echo esc_attr(implode(',', $campaign['product_ids'])); ?>">
                        <input type="search" id="mshop-product-search" class="regular-text mshop-product-search" placeholder="<?php esc_attr_e('Search products by title or ID…', 'campaign-manager'); ?>" autocomplete="off">
                        <div class="mshop-product-results" hidden></div>
                        <ul class="mshop-product-chips">
                            <?php foreach ($campaign['product_ids'] as $pid) :
                                $p = get_post((int) $pid);
                                if ($p && $p->post_type === 'product') : ?>
                                    <li data-id="<?php echo esc_attr((string) $pid); ?>">
                                        <span><?php echo esc_html('#' . $pid . ' ' . $p->post_title); ?></span>
                                        <button type="button" class="mshop-chip-remove" aria-label="<?php esc_attr_e('Remove', 'campaign-manager'); ?>">&times;</button>
                                    </li>
                                <?php endif;
                            endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <details class="mshop-details">
            <summary><strong><?php esc_html_e('Advanced options (mobile image & priority)', 'campaign-manager'); ?></strong></summary>
            <div class="mshop-details-body">
                <div class="mshop-grid-2">
                    <?php
                    media_field('mobile_id', __('Mobile / portrait image (optional)', 'campaign-manager'), $campaign['mobile_id'], __('Only needed when mobile uses a different crop than the main banner.', 'campaign-manager'));
                    field('priority', __('Priority (-1000 to 1000, higher wins on overlap)', 'campaign-manager'), (string) $campaign['priority'], 'number');
                    ?>
                </div>
            </div>
        </details>

        <?php if ($post->post_status !== 'auto-draft') : ?>
            <div class="mshop-preview-bar">
                <a class="button button-secondary" href="<?php echo esc_url(preview_url($post->ID, false)); ?>" target="_blank" rel="noopener"><?php esc_html_e('Preview on homepage', 'campaign-manager'); ?></a>
            </div>
        <?php endif; ?>
    </div>
    <?php
}

add_action('add_meta_boxes_' . POST_TYPE, static function (): void {
    add_meta_box('mshop-campaign-fields', __('Campaign configuration', 'campaign-manager'), __NAMESPACE__ . '\\edit_box', POST_TYPE, 'normal', 'high');
});

add_action('admin_enqueue_scripts', static function (): void {
    $screen = get_current_screen();
    if (!$screen) {
        return;
    }
    $is_campaign_screen = $screen->post_type === POST_TYPE
        || str_contains($screen->id, 'mshop-campaign')
        || str_contains($screen->id, 'mshop-network-campaigns');
    if (!$is_campaign_screen) {
        return;
    }
    wp_enqueue_style('mshop-campaign-admin', plugins_url('assets/admin.css', MSHOP_CAMPAIGN_FILE), [], MSHOP_CAMPAIGN_VERSION);
    if ($screen->post_type === POST_TYPE && $screen->base === 'post') {
        wp_enqueue_media();
        wp_enqueue_script('mshop-campaign-admin', plugins_url('assets/admin.js', MSHOP_CAMPAIGN_FILE), ['media-editor'], MSHOP_CAMPAIGN_VERSION, true);
        $settings = wp_enqueue_code_editor([
            'type' => 'text/html',
            'codemirror' => [
                'lineNumbers' => true,
                'lineWrapping' => true,
                'indentUnit' => 2,
                'lint' => false,
                'screenReaderLabel' => __('Landing page HTML', 'campaign-manager'),
            ],
        ]);
        $handle = 'mshop-campaign-landing-editor';
        wp_enqueue_script($handle, plugins_url('assets/landing-editor.js', MSHOP_CAMPAIGN_FILE), $settings ? ['code-editor'] : [], MSHOP_CAMPAIGN_VERSION, true);
        if ($settings) {
            wp_add_inline_script($handle, 'window.mshopCampaignLandingEditor = ' . wp_json_encode($settings, JSON_HEX_TAG) . ';', 'before');
        }
    }
});

/** AJAX product search for the campaign editor (WooCommerce sites). */
add_action('wp_ajax_mshop_campaign_search_products', static function (): void {
    check_ajax_referer('mshop_campaign_product_search', 'nonce');
    if (!current_user_can('edit_pages')) {
        wp_send_json_error(['message' => 'Forbidden'], 403);
    }
    $term = isset($_GET['q']) && is_string($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';
    if ($term === '') {
        wp_send_json_success([]);
    }
    $args = [
        'post_type' => 'product',
        'post_status' => 'publish',
        'posts_per_page' => 12,
        'suppress_filters' => true,
    ];
    if (ctype_digit($term)) {
        $args['post__in'] = [(int) $term];
    } else {
        $args['s'] = $term;
    }
    $results = [];
    foreach (get_posts($args) as $p) {
        $results[] = ['id' => $p->ID, 'title' => $p->post_title];
    }
    wp_send_json_success($results);
});

function config_from_input(array $input, array $existing, bool $publishing, int $now): array {
    $text = static fn(string $key): string => is_string($input[$key] ?? null) ? $input[$key] : '';
    $plain = static fn(string $key): string => sanitize_text_field($text($key));
    $url = sanitize_cta_url($text('cta_url'));
    $image = static function (string $value): int {
        $id = absint($value);
        return $id && wp_attachment_is_image($id) ? $id : 0;
    };
    $ids = array_filter(wp_parse_id_list($text('product_ids')), static fn(int $id): bool => get_post_type($id) === 'product');
    $category = absint($text('category_id'));
    $behavior = in_array($text('page_behavior'), PAGE_BEHAVIORS, true) ? $text('page_behavior') : 'redirect_shop';
    $cta_label = $plain('cta_label');

    return schedule_from_input($input, $existing, $publishing, $now) + [
        'priority' => max(-1000, min(1000, (int) $text('priority'))),
        'status' => $text('status') === 'paused' ? 'paused' : 'enabled',
        'badge' => $plain('badge'),
        'title' => $plain('title'),
        'summary' => $plain('summary'),
        'offer_note' => $plain('offer_note'),
        'content' => $existing['content'] ?? '',
        'page_css' => sanitize_scoped_css($text('page_css')),
        'page_behavior' => $behavior,
        'indexable' => $text('indexable') === '1',
        'image_id' => $image($text('image_id')),
        'mobile_id' => $image($text('mobile_id')),
        'cta_label' => $cta_label,
        'cta_url' => $url,
        'button_label' => $cta_label,
        'button_url' => $url,
        // Preserve any legacy v1 override keys if untouched on older posts
        'hero_title_override' => (string) ($existing['hero_title_override'] ?? ''),
        'hero_summary_override' => (string) ($existing['hero_summary_override'] ?? ''),
        'hero_image_override' => (int) ($existing['hero_image_override'] ?? 0),
        'hero_mobile_override' => (int) ($existing['hero_mobile_override'] ?? 0),
        'module_title_override' => (string) ($existing['module_title_override'] ?? ''),
        'module_content_override' => (string) ($existing['module_content_override'] ?? ''),
        'product_ids' => isset($input['product_ids']) ? array_slice(array_values($ids), 0, 8) : ($existing['product_ids'] ?? []),
        'category_id' => isset($input['category_id']) ? ($category && term_exists($category, 'product_cat') ? $category : 0) : ($existing['category_id'] ?? 0),
    ];
}

function submitted_fields(): ?array {
    return isset($_POST['_mshop_campaign_nonce'], $_POST['mshop_campaign'])
        && is_string($_POST['_mshop_campaign_nonce']) && is_array($_POST['mshop_campaign'])
        && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_mshop_campaign_nonce'])), 'mshop_campaign_save')
        ? wp_unslash($_POST['mshop_campaign']) : null;
}

add_filter('enter_title_here', static function (string $title, \WP_Post $post): string {
    return $post->post_type === POST_TYPE ? __('Internal name (optional — defaults to Public title)', 'campaign-manager') : $title;
}, 10, 2);

add_filter('wp_insert_post_data', static function (array $data): array {
    if ($data['post_type'] !== POST_TYPE) {
        return $data;
    }
    $fields = submitted_fields();
    if ($fields === null) {
        return $data;
    }
    if (trim($data['post_title']) === '' && is_string($fields['title'] ?? null)) {
        $data['post_title'] = wp_slash(sanitize_text_field($fields['title']));
    }
    if (isset($fields['html']) && is_string($fields['html'])) {
        $data['post_content'] = wp_slash(sanitize_campaign_html($fields['html']));
    }
    if (isset($fields['slug']) && is_string($fields['slug']) && trim($fields['slug']) !== '') {
        $data['post_name'] = sanitize_title($fields['slug']);
    }
    return $data;
});

function save(int $id, \WP_Post $post): void {
    static $saving = false;
    if ($saving || wp_is_post_autosave($id) || wp_is_post_revision($id) || !current_user_can('edit_post', $id)) {
        return;
    }
    $input = submitted_fields();
    if ($input === null) {
        return;
    }
    $existing = data($post);
    $config = config_from_input($input, $existing, $post->post_status === 'publish', time());
    if (in_array($post->post_status, ['publish', 'future'], true) && !ready($config)) {
        $saving = true;
        try {
            if (!$existing['committed'] || !ready($existing)) {
                update_post_meta($id, META, wp_slash($config));
                wp_update_post(['ID' => $id, 'post_status' => 'draft']);
            }
            set_transient('mshop_campaign_error_' . get_current_user_id(), $id, MINUTE_IN_SECONDS);
        } finally {
            $saving = false;
        }
        return;
    }
    update_post_meta($id, META, wp_slash($config));
}
add_action('save_post_' . POST_TYPE, __NAMESPACE__ . '\\save', 10, 2);

add_action('admin_notices', static function (): void {
    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== POST_TYPE) {
        return;
    }
    $key = 'mshop_campaign_error_' . get_current_user_id();
    if (get_transient($key)) {
        delete_transient($key);
        echo '<div class="notice notice-error"><p>' . esc_html__('Campaign could not be published. Check that Public title and valid Start / End dates are filled (End must be later than Start).', 'campaign-manager') . '</p></div>';
    }
});

function campaign_status(\WP_Post $post, array $campaign, int $now): string {
    if ($post->post_status !== 'publish') {
        return __('Draft', 'campaign-manager');
    }
    if ($campaign['status'] !== 'enabled') {
        return __('Paused', 'campaign-manager');
    }
    if (!$campaign['committed'] || !ready($campaign)) {
        return __('Incomplete', 'campaign-manager');
    }
    $window = window_after($campaign, $now);
    if (!$window) {
        return __('Ended', 'campaign-manager');
    }
    if ($window['start'] > $now) {
        return __('Upcoming', 'campaign-manager');
    }
    return (snapshot()['campaign']['id'] ?? 0) === $campaign['id']
        ? __('Active (primary)', 'campaign-manager') : __('Active (lower priority)', 'campaign-manager');
}

add_filter('manage_' . POST_TYPE . '_posts_columns', static function (array $columns): array {
    unset($columns['date']);
    return $columns + [
        'mshop_schedule' => __('Campaign dates', 'campaign-manager'),
        'mshop_landing' => __('Landing page', 'campaign-manager'),
        'mshop_status' => __('Status', 'campaign-manager'),
        'mshop_priority' => __('Priority', 'campaign-manager'),
    ];
});
add_action('manage_' . POST_TYPE . '_posts_custom_column', static function (string $column, int $id): void {
    $post = get_post($id);
    if (!$post) {
        return;
    }
    $campaign = data($post);
    if ($column === 'mshop_schedule') {
        $window = window_after($campaign, time()) ?? $campaign;
        echo esc_html(local_time($window['start'], 'Y-m-d H:i') ?: '—'), '<br>', esc_html(local_time($window['end'], 'Y-m-d H:i') ?: '—');
        if ($campaign['annual']) {
            echo '<br><span class="mshop-pill mshop-pill--annual">', esc_html__('Annual', 'campaign-manager'), '</span>';
        }
    } elseif ($column === 'mshop_landing') {
        $has_html = trim($campaign['html_raw']) !== '';
        $url = (string) get_permalink($id);
        if ($has_html) {
            echo '<span class="mshop-pill mshop-pill--html">', esc_html__('HTML Page', 'campaign-manager'), '</span><br>';
            echo '<code>', esc_html((string) wp_parse_url($url, PHP_URL_PATH)), '</code>';
        } else {
            echo '<span class="description">', esc_html__('No HTML', 'campaign-manager'), '</span>';
        }
    } elseif ($column === 'mshop_status') {
        echo esc_html(campaign_status($post, $campaign, time()));
    } elseif ($column === 'mshop_priority') {
        echo esc_html((string) $campaign['priority']);
    }
}, 10, 2);

add_filter('post_row_actions', static function (array $actions, \WP_Post $post): array {
    if ($post->post_type !== POST_TYPE || !current_user_can('edit_post', $post->ID) || $post->post_status === 'trash') {
        return $actions;
    }
    $copy = wp_nonce_url(add_query_arg(['action' => 'mshop_campaign_copy', 'id' => $post->ID], admin_url('admin-post.php')), 'mshop_campaign_copy_' . $post->ID);
    $actions['mshop_copy'] = '<a href="' . esc_url($copy) . '">' . esc_html__('Duplicate', 'campaign-manager') . '</a>';
    $actions['mshop_preview_home'] = '<a href="' . esc_url(preview_url($post->ID, false)) . '" target="_blank" rel="noopener">' . esc_html__('Preview home', 'campaign-manager') . '</a>';
    $actions['mshop_preview_page'] = '<a href="' . esc_url(preview_url($post->ID, true)) . '" target="_blank" rel="noopener">' . esc_html__('Preview page', 'campaign-manager') . '</a>';
    return $actions;
}, 10, 2);

add_action('admin_post_mshop_campaign_copy', static function (): void {
    $id = isset($_GET['id']) && is_scalar($_GET['id']) ? absint($_GET['id']) : 0;
    check_admin_referer('mshop_campaign_copy_' . $id);
    $post = get_post($id);
    if (!$post || $post->post_type !== POST_TYPE || !current_user_can('edit_post', $id) || !current_user_can('edit_pages')) {
        wp_die(esc_html__('You cannot copy this campaign.', 'campaign-manager'), '', ['response' => 403]);
    }
    $config = data($post);
    unset($config['id'], $config['slug'], $config['html_raw']);
    $config['committed'] = false;
    $copy = wp_insert_post([
        'post_type' => POST_TYPE,
        'post_status' => 'draft',
        'post_title' => wp_slash(sprintf(__('%s (copy)', 'campaign-manager'), $post->post_title)),
        'post_content' => wp_slash($post->post_content),
        'meta_input' => [META => wp_slash($config)],
    ], true);
    if (is_wp_error($copy)) {
        wp_die(esc_html($copy->get_error_message()));
    }
    wp_safe_redirect(get_edit_post_link($copy, 'raw'));
    exit;
});

function date_filter(string $key, int $min, int $max): int {
    $value = isset($_GET[$key]) && is_scalar($_GET[$key]) ? absint($_GET[$key]) : 0;
    return $value >= $min && $value <= $max ? $value : 0;
}

add_filter('disable_months_dropdown', static function (bool $disabled, string $type): bool {
    return $disabled || $type === POST_TYPE;
}, 10, 2);

add_action('restrict_manage_posts', static function (string $type, string $which): void {
    if ($type !== POST_TYPE || $which !== 'top') {
        return;
    }
    $current_year = (int) wp_date('Y', null, timezone());
    $years = range($current_year - 1, $current_year + 2);
    foreach (campaigns(['publish', 'draft', 'future', 'pending', 'private']) as $post) {
        $campaign = data($post);
        if ($campaign['start']) {
            $years[] = (int) local_time($campaign['start'], 'Y');
        }
        if ($campaign['end'] > $campaign['start']) {
            $years[] = (int) local_time($campaign['end'] - 1, 'Y');
        }
    }
    $years = array_unique($years);
    rsort($years);
    ?>
    <select name="mshop_year" aria-label="<?php esc_attr_e('Campaign year', 'campaign-manager'); ?>">
        <option value="0"><?php esc_html_e('All campaign years', 'campaign-manager'); ?></option>
        <?php foreach ($years as $year) : ?>
            <option value="<?php echo esc_attr((string) $year); ?>" <?php selected(date_filter('mshop_year', 1970, 9999), $year); ?>><?php echo esc_html((string) $year); ?></option>
        <?php endforeach; ?>
    </select>
    <select name="mshop_month" aria-label="<?php esc_attr_e('Campaign month', 'campaign-manager'); ?>">
        <option value="0"><?php esc_html_e('All months', 'campaign-manager'); ?></option>
        <?php for ($month = 1; $month <= 12; $month++) : ?>
            <option value="<?php echo esc_attr((string) $month); ?>" <?php selected(date_filter('mshop_month', 1, 12), $month); ?>><?php echo esc_html(wp_date('F', gmmktime(12, 0, 0, $month, 15, 2000))); ?></option>
        <?php endfor; ?>
    </select>
    <?php
}, 10, 2);

add_action('pre_get_posts', static function (\WP_Query $query): void {
    if (!$query->is_main_query() || $query->get('post_type') !== POST_TYPE) {
        return;
    }
    $year = date_filter('mshop_year', 1970, 9999);
    $month = date_filter('mshop_month', 1, 12);
    if (!$year && !$month) {
        return;
    }
    $year = $year ?: (int) wp_date('Y', null, timezone());
    $start = new \DateTimeImmutable(sprintf('%04d-%02d-01 00:00:00', $year, $month ?: 1), timezone());
    $end = $start->modify($month ? '+1 month' : '+1 year');
    $ids = [];
    foreach (campaigns(['publish', 'draft', 'future', 'pending', 'private', 'trash']) as $post) {
        $campaign = data($post);
        $window = window_after($campaign, $start->getTimestamp());
        if ($window && $window['start'] < $end->getTimestamp()) {
            $ids[] = $post->ID;
        }
    }
    $query->set('post__in', $ids ?: [0]);
});

/* --------------------------------------------------------------------------
 * Submenus: 12-Month Timeline + JSON Import/Export + Settings
 * -------------------------------------------------------------------------- */

add_action('admin_menu', static function (): void {
    add_submenu_page('edit.php?post_type=' . POST_TYPE, __('Annual timeline & import', 'campaign-manager'),
        __('Timeline & Import', 'campaign-manager'), 'edit_pages', 'mshop-campaign-timeline', __NAMESPACE__ . '\\render_timeline_page');
    add_submenu_page('edit.php?post_type=' . POST_TYPE, __('Campaign settings', 'campaign-manager'),
        __('Settings', 'campaign-manager'), 'manage_options', 'mshop-campaign-settings', __NAMESPACE__ . '\\settings');
});

function build_export_payload(): array {
    $items = [];
    $zone = timezone();
    foreach (campaigns(['publish', 'draft', 'future', 'pending']) as $post) {
        $c = data($post);
        $cat_slug = '';
        if ($c['category_id'] > 0 && taxonomy_exists('product_cat')) {
            $term = get_term($c['category_id'], 'product_cat');
            if ($term instanceof \WP_Term) {
                $cat_slug = $term->slug;
            }
        }
        $items[] = [
            'slug' => $post->post_name,
            'title' => $c['title'],
            'badge' => $c['badge'],
            'summary' => $c['summary'],
            'offer_note' => $c['offer_note'],
            'schedule_mode' => $c['schedule_mode'],
            'start_date' => $c['start'] > 0 ? date_at($c['start'], $zone)->format('Y-m-d') : '',
            'start_time' => $c['start'] > 0 ? date_at($c['start'], $zone)->format('H:i') : '00:00',
            'end_date' => $c['end'] > 0 ? date_at($c['end'], $zone)->format('Y-m-d') : '',
            'end_time' => $c['end'] > 0 ? date_at($c['end'], $zone)->format('H:i') : '23:59',
            'priority' => $c['priority'],
            'cta_label' => $c['cta_label'],
            'cta_url' => $c['cta_url'],
            'category_slug' => $cat_slug,
            'page_behavior' => $c['page_behavior'],
            'indexable' => $c['indexable'],
            'html' => $c['html_raw'],
            'page_css' => $c['page_css'],
        ];
    }
    return $items;
}

function import_campaign_records(array $items, string $post_status = 'draft'): array {
    $zone = timezone();
    $created = 0;
    $skipped = 0;
    foreach ($items as $item) {
        if (!is_array($item)) {
            $skipped++;
            continue;
        }
        $title = sanitize_text_field((string) ($item['title'] ?? ''));
        if ($title === '') {
            $skipped++;
            continue;
        }
        $mode = ($item['schedule_mode'] ?? 'fixed') === 'annual' ? 'annual' : 'fixed';
        $start = submitted_fixed_timestamp((string) ($item['start_date'] ?? ''), (string) ($item['start_time'] ?? '00:00'), '00:00', $zone);
        $end = submitted_fixed_timestamp((string) ($item['end_date'] ?? ''), (string) ($item['end_time'] ?? '23:59'), '23:59', $zone);
        $start_rule = $start > 0 ? date_at($start, $zone)->format('m-d H:i:s') : '';
        $end_rule = $end > 0 ? date_at($end, $zone)->format('m-d H:i:s') : '';
        $cat_id = 0;
        $cat_slug = sanitize_title((string) ($item['category_slug'] ?? ''));
        if ($cat_slug !== '' && taxonomy_exists('product_cat')) {
            $term = get_term_by('slug', $cat_slug, 'product_cat');
            if ($term instanceof \WP_Term) {
                $cat_id = (int) $term->term_id;
            }
        }
        $cta_url = sanitize_cta_url((string) ($item['cta_url'] ?? ''));
        $cta_label = sanitize_text_field((string) ($item['cta_label'] ?? ''));
        $behavior = in_array((string) ($item['page_behavior'] ?? ''), PAGE_BEHAVIORS, true) ? (string) $item['page_behavior'] : 'redirect_shop';
        $html = sanitize_campaign_html((string) ($item['html'] ?? ''));

        $meta = [
            'start' => $start,
            'end' => $end,
            'start_rule' => $start_rule,
            'end_rule' => $end_rule,
            'committed' => false,
            'schedule_zone' => $zone->getName(),
            'schedule_mode' => $mode,
            'annual' => $mode === 'annual',
            'priority' => max(-1000, min(1000, (int) ($item['priority'] ?? 0))),
            'status' => 'enabled',
            'badge' => sanitize_text_field((string) ($item['badge'] ?? '')),
            'title' => $title,
            'summary' => sanitize_text_field((string) ($item['summary'] ?? '')),
            'offer_note' => sanitize_text_field((string) ($item['offer_note'] ?? '')),
            'content' => '',
            'page_css' => sanitize_scoped_css((string) ($item['page_css'] ?? '')),
            'page_behavior' => $behavior,
            'indexable' => !empty($item['indexable']),
            'image_id' => 0,
            'mobile_id' => 0,
            'cta_label' => $cta_label,
            'cta_url' => $cta_url,
            'button_label' => $cta_label,
            'button_url' => $cta_url,
            'product_ids' => [],
            'category_id' => $cat_id,
        ];
        $post_id = wp_insert_post([
            'post_type' => POST_TYPE,
            'post_status' => $post_status,
            'post_title' => wp_slash($title),
            'post_name' => sanitize_title((string) ($item['slug'] ?? $title)),
            'post_content' => wp_slash($html),
            'meta_input' => [META => wp_slash($meta)],
        ], true);
        if (is_wp_error($post_id)) {
            $skipped++;
        } else {
            $created++;
        }
    }
    return ['created' => $created, 'skipped' => $skipped];
}

add_action('admin_post_mshop_campaign_import', static function (): void {
    check_admin_referer('mshop_campaign_import');
    if (!current_user_can('edit_pages')) {
        wp_die(esc_html__('Permission denied.', 'campaign-manager'), '', ['response' => 403]);
    }
    $raw = isset($_POST['mshop_import_json']) && is_string($_POST['mshop_import_json'])
        ? wp_unslash($_POST['mshop_import_json']) : '';
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        $url = add_query_arg(['post_type' => POST_TYPE, 'page' => 'mshop-campaign-timeline', 'import_err' => 1], admin_url('edit.php'));
        wp_safe_redirect($url);
        exit;
    }
    $result = import_campaign_records($decoded, 'draft');
    $url = add_query_arg([
        'post_type' => POST_TYPE,
        'page' => 'mshop-campaign-timeline',
        'imported' => $result['created'],
        'skipped' => $result['skipped'],
    ], admin_url('edit.php'));
    wp_safe_redirect($url);
    exit;
});

function render_timeline_page(): void {
    $zone = timezone();
    $year = date_filter('timeline_year', 2000, 2100) ?: (int) wp_date('Y', null, $zone);
    $year_start = (new \DateTimeImmutable($year . '-01-01 00:00:00', $zone))->getTimestamp();
    $year_end = (new \DateTimeImmutable(($year + 1) . '-01-01 00:00:00', $zone))->getTimestamp();
    $year_span = max(1, $year_end - $year_start);
    $now = time();

    $rows = [];
    foreach (campaigns(['publish', 'draft', 'future', 'pending']) as $post) {
        $c = data($post);
        $w = null;
        if ($c['annual'] && $c['start_rule'] !== '' && $c['end_rule'] !== '') {
            $gap = $c['end_rule'] < $c['start_rule'] ? 1 : 0;
            $w = window_for_year($c['start_rule'], $c['end_rule'], $year, $gap, $zone);
        } elseif ($c['start'] > 0 && $c['end'] > $c['start']) {
            $w = ['start' => $c['start'], 'end' => $c['end']];
        }
        if (!$w || $w['end'] <= $year_start || $w['start'] >= $year_end) {
            continue;
        }
        $rows[] = ['post' => $post, 'campaign' => $c, 'window' => $w];
    }
    usort($rows, static fn(array $a, array $b): int => $a['window']['start'] <=> $b['window']['start']);

    $base_url = admin_url('edit.php?post_type=' . POST_TYPE . '&page=mshop-campaign-timeline');
    $export_json = wp_json_encode(build_export_payload(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    ?>
    <div class="wrap">
        <h1><?php printf(esc_html__('Annual Campaign Timeline (%d)', 'campaign-manager'), $year); ?></h1>
        <?php if (isset($_GET['imported'])) : ?>
            <div class="notice notice-success"><p>
                <?php printf(esc_html__('Imported %1$d campaign drafts (skipped %2$d).', 'campaign-manager'), absint($_GET['imported']), absint($_GET['skipped'] ?? 0)); ?>
            </p></div>
        <?php elseif (isset($_GET['import_err'])) : ?>
            <div class="notice notice-error"><p><?php esc_html_e('Invalid JSON array. Please check your syntax and try again.', 'campaign-manager'); ?></p></div>
        <?php endif; ?>

        <p class="mshop-timeline-nav">
            <a class="button" href="<?php echo esc_url(add_query_arg('timeline_year', $year - 1, $base_url)); ?>">&larr; <?php echo esc_html((string) ($year - 1)); ?></a>
            <strong><?php echo esc_html((string) $year); ?></strong>
            <a class="button" href="<?php echo esc_url(add_query_arg('timeline_year', $year + 1, $base_url)); ?>"><?php echo esc_html((string) ($year + 1)); ?> &rarr;</a>
            <a class="button button-primary" href="<?php echo esc_url(admin_url('post-new.php?post_type=' . POST_TYPE)); ?>"><?php esc_html_e('Add campaign', 'campaign-manager'); ?></a>
        </p>

        <div class="mshop-timeline">
            <div class="mshop-timeline-header">
                <div class="mshop-timeline-label"><?php esc_html_e('Campaign', 'campaign-manager'); ?></div>
                <div class="mshop-timeline-months">
                    <?php for ($m = 1; $m <= 12; $m++) : ?>
                        <span><?php echo esc_html(wp_date('M', gmmktime(12, 0, 0, $m, 15, $year))); ?></span>
                    <?php endfor; ?>
                </div>
            </div>
            <?php if (!$rows) : ?>
                <p class="mshop-timeline-empty"><?php esc_html_e('No campaigns scheduled in this year yet.', 'campaign-manager'); ?></p>
            <?php else : ?>
                <?php foreach ($rows as $row) :
                    $p = $row['post'];
                    $c = $row['campaign'];
                    $w = $row['window'];
                    $left = max(0, (($w['start'] - $year_start) / $year_span) * 100);
                    $right = min(100, (($w['end'] - $year_start) / $year_span) * 100);
                    $width = max(1.2, $right - $left);
                    $state_class = $p->post_status !== 'publish' ? 'draft' : ($c['status'] !== 'enabled' ? 'paused' : ($w['start'] <= $now && $w['end'] > $now ? 'active' : ($w['start'] > $now ? 'upcoming' : 'ended')));
                    ?>
                    <div class="mshop-timeline-row">
                        <div class="mshop-timeline-label">
                            <a href="<?php echo esc_url((string) get_edit_post_link($p->ID)); ?>"><strong><?php echo esc_html($c['title'] ?: $p->post_title); ?></strong></a>
                            <small><?php echo esc_html(wp_date('m/d', $w['start'], $zone) . ' – ' . wp_date('m/d', $w['end'], $zone)); ?></small>
                        </div>
                        <div class="mshop-timeline-track">
                            <a class="mshop-timeline-bar mshop-timeline-bar--<?php echo esc_attr($state_class); ?>"
                               style="left: <?php echo esc_attr(sprintf('%.2f%%', $left)); ?>; width: <?php echo esc_attr(sprintf('%.2f%%', $width)); ?>;"
                               href="<?php echo esc_url((string) get_edit_post_link($p->ID)); ?>"
                               title="<?php echo esc_attr(($c['title'] ?: $p->post_title) . ' (' . wp_date('Y-m-d H:i', $w['start'], $zone) . ' → ' . wp_date('Y-m-d H:i', $w['end'], $zone) . ')'); ?>">
                                <?php echo esc_html($c['badge'] ?: $c['title']); ?>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <hr>
        <h2><?php esc_html_e('Batch JSON Import & Export', 'campaign-manager'); ?></h2>
        <div class="mshop-grid-2">
            <div>
                <h3><?php esc_html_e('Import Annual Schedule (creates drafts)', 'campaign-manager'); ?></h3>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php wp_nonce_field('mshop_campaign_import'); ?>
                    <input type="hidden" name="action" value="mshop_campaign_import">
                    <textarea name="mshop_import_json" class="large-text code" rows="10" placeholder='[{"title":"Black Friday Sale","badge":"BLACK FRIDAY","slug":"black-friday","summary":"Up to 25% off jerseys.","schedule_mode":"fixed","start_date":"2026-11-24","end_date":"2026-11-30","html":"<section><h1>Black Friday</h1></section>"}]'></textarea>
                    <?php submit_button(__('Import campaigns as drafts', 'campaign-manager')); ?>
                </form>
            </div>
            <div>
                <h3><?php esc_html_e('Current Site Campaigns (JSON Export)', 'campaign-manager'); ?></h3>
                <textarea class="large-text code" rows="10" readonly><?php echo esc_textarea((string) $export_json); ?></textarea>
                <p class="description"><?php esc_html_e('Copy this JSON to back up your annual schedule or import into another store.', 'campaign-manager'); ?></p>
            </div>
        </div>
    </div>
    <?php
}

add_action('admin_init', static function (): void {
    register_setting('mshop_campaign_settings', TIMEZONE_OPTION, [
        'type' => 'string',
        'default' => '',
        'sanitize_callback' => static function ($value): string {
            $value = is_string($value) ? trim($value) : '';
            if ($value === '' || in_array($value, timezone_identifiers_list(), true)) {
                return $value;
            }
            add_settings_error(TIMEZONE_OPTION, 'invalid_timezone', __('Choose a time zone from the list.', 'campaign-manager'));
            return (string) get_option(TIMEZONE_OPTION);
        },
    ]);
});

function settings(): void {
    $theme_cfg = theme_support_config();
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Campaign settings', 'campaign-manager'); ?></h1>
        <?php settings_errors(); ?>
        <form action="options.php" method="post">
            <?php settings_fields('mshop_campaign_settings'); ?>
            <p><label for="mshop-campaign-zone"><strong><?php esc_html_e('Campaign time zone', 'campaign-manager'); ?></strong></label></p>
            <input class="regular-text" name="<?php echo esc_attr(TIMEZONE_OPTION); ?>" id="mshop-campaign-zone"
                list="mshop-campaign-zones" value="<?php echo esc_attr((string) get_option(TIMEZONE_OPTION)); ?>"
                placeholder="America/New_York">
            <datalist id="mshop-campaign-zones">
                <?php foreach (timezone_identifiers_list() as $zone) : ?>
                    <option value="<?php echo esc_attr($zone); ?>"></option>
                <?php endforeach; ?>
            </datalist>
            <p class="description"><?php esc_html_e('Leave blank to use the site time zone. Existing campaigns keep their saved schedule and time zone.', 'campaign-manager'); ?></p>
            <?php submit_button(); ?>
        </form>
        <hr>
        <h2><?php esc_html_e('Theme Integration Diagnostics', 'campaign-manager'); ?></h2>
        <p><strong><?php esc_html_e('Detected integration:', 'campaign-manager'); ?></strong> <?php echo esc_html(homepage_integration()); ?></p>
        <p><strong><?php esc_html_e('Cache boundary scope:', 'campaign-manager'); ?></strong> <code><?php echo esc_html($theme_cfg['scope']); ?></code></p>
        <p><strong><?php esc_html_e('Landing hub URL:', 'campaign-manager'); ?></strong> <code><?php echo esc_html(home_url('/campaign/')); ?></code></p>
    </div>
    <?php
}

function homepage_integration(): string {
    $cfg = theme_support_config();
    if ($cfg['declared']) {
        $slots = $cfg['slots'] ? ' (' . implode(', ', $cfg['slots']) . ')' : '';
        return sprintf(__('Theme API (%1$s)%2$s', 'campaign-manager'), $cfg['scope'], $slots);
    }
    if (get_template() === 'storefront') {
        return __('Storefront hook', 'campaign-manager');
    }
    $path = get_theme_file_path('front-page.php');
    if (is_readable($path) && str_contains((string) file_get_contents($path), 'mutisite_campaign_')) {
        return __('Theme template (v1 compat)', 'campaign-manager');
    }
    $page = get_option('show_on_front') === 'page' ? (int) get_option('page_on_front') : 0;
    if ($page && array_filter(PLACEMENTS, static fn(string $part): bool => has_block('mutisite-shop/campaign-' . $part, $page))) {
        return __('Homepage blocks', 'campaign-manager');
    }
    return __('Landing pages only (no theme home hook)', 'campaign-manager');
}

/* --------------------------------------------------------------------------
 * Network Admin: Overview + Reusable Annual Templates Push + Network Settings
 * -------------------------------------------------------------------------- */

function starter_annual_templates(): array {
    $y = (int) gmdate('Y');
    return [
        ['slug' => 'new-year-drop', 'title' => 'New Year Collection', 'badge' => 'NEW YEAR', 'summary' => 'Fresh season jerseys to kick off the year.', 'schedule_mode' => 'annual', 'start_date' => "$y-01-01", 'end_date' => "$y-01-07"],
        ['slug' => 'all-star-weekend', 'title' => 'All-Star Weekend Edit', 'badge' => 'ALL-STAR', 'summary' => 'Spotlight jerseys and limited-edition colorways.', 'schedule_mode' => 'fixed', 'start_date' => "$y-02-12", 'end_date' => "$y-02-18"],
        ['slug' => 'playoffs-kickoff', 'title' => 'Playoffs Tip-Off', 'badge' => 'PLAYOFFS', 'summary' => 'Rep your playoff contenders in home, away, and Statement styles.', 'schedule_mode' => 'fixed', 'start_date' => "$y-04-15", 'end_date' => "$y-05-05"],
        ['slug' => 'finals-spotlight', 'title' => 'Championship Finals Event', 'badge' => 'FINALS', 'summary' => 'Championship-ready jerseys for every matchup.', 'schedule_mode' => 'fixed', 'start_date' => "$y-06-01", 'end_date' => "$y-06-20"],
        ['slug' => 'summer-throwbacks', 'title' => 'Summer Hardwood Classics', 'badge' => 'THROWBACKS', 'summary' => 'Retro era designs built for summer wear.', 'schedule_mode' => 'annual', 'start_date' => "$y-07-01", 'end_date' => "$y-07-10"],
        ['slug' => 'back-to-school', 'title' => 'Back to School Lineup', 'badge' => 'BACK TO SCHOOL', 'summary' => 'Youth, kids, and adult jerseys ready for the new term.', 'schedule_mode' => 'annual', 'start_date' => "$y-08-18", 'end_date' => "$y-09-02"],
        ['slug' => 'season-tip-off', 'title' => 'New Season Tip-Off', 'badge' => 'TIP-OFF', 'summary' => 'New-season silhouettes and player editions.', 'schedule_mode' => 'fixed', 'start_date' => "$y-10-18", 'end_date' => "$y-10-31"],
        ['slug' => 'black-friday', 'title' => 'Black Friday Jersey Event', 'badge' => 'BLACK FRIDAY', 'summary' => 'Our biggest annual event across teams, classics, and custom jerseys.', 'schedule_mode' => 'fixed', 'start_date' => "$y-11-24", 'end_date' => "$y-12-01"],
        ['slug' => 'holiday-gift-guide', 'title' => 'Holiday Gift Shop', 'badge' => 'HOLIDAY GIFTS', 'summary' => 'Find the right team, player, and custom gift jerseys.', 'schedule_mode' => 'annual', 'start_date' => "$y-12-10", 'end_date' => "$y-12-26"],
    ];
}

function network_templates(): array {
    $raw = get_site_option(NETWORK_TEMPLATES_OPTION, []);
    return is_array($raw) ? array_values($raw) : [];
}

add_action('network_admin_edit_mshop_network_campaigns_save', static function (): void {
    check_admin_referer('mshop_network_campaigns_save');
    if (!current_user_can('manage_network_options')) {
        wp_die(esc_html__('Permission denied.', 'campaign-manager'), '', ['response' => 403]);
    }
    $op = isset($_POST['mshop_net_op']) && is_string($_POST['mshop_net_op']) ? $_POST['mshop_net_op'] : '';
    $base = network_admin_url('sites.php?page=mshop-network-campaigns');

    if ($op === 'save_ref_tz') {
        $tz = isset($_POST['ref_timezone']) && is_string($_POST['ref_timezone']) ? trim(wp_unslash($_POST['ref_timezone'])) : '';
        if ($tz === '' || in_array($tz, timezone_identifiers_list(), true)) {
            update_site_option(NETWORK_REF_TZ_OPTION, $tz);
        }
        wp_safe_redirect(add_query_arg(['tab' => 'settings', 'saved' => 1], $base));
        exit;
    }

    if ($op === 'load_starter') {
        update_site_option(NETWORK_TEMPLATES_OPTION, starter_annual_templates());
        wp_safe_redirect(add_query_arg(['tab' => 'templates', 'saved' => 1], $base));
        exit;
    }

    if ($op === 'save_templates') {
        $raw = isset($_POST['templates_json']) && is_string($_POST['templates_json']) ? wp_unslash($_POST['templates_json']) : '[]';
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            update_site_option(NETWORK_TEMPLATES_OPTION, array_values(array_filter($decoded, 'is_array')));
            wp_safe_redirect(add_query_arg(['tab' => 'templates', 'saved' => 1], $base));
            exit;
        }
        wp_safe_redirect(add_query_arg(['tab' => 'templates', 'err' => 1], $base));
        exit;
    }

    if ($op === 'push_templates') {
        $templates = network_templates();
        $site_ids = array_map('absint', (array) ($_POST['target_sites'] ?? []));
        $indices = array_map('absint', (array) ($_POST['template_indices'] ?? []));
        $selected = [];
        foreach ($indices as $idx) {
            if (isset($templates[$idx])) {
                $selected[] = $templates[$idx];
            }
        }
        $pushed = 0;
        if ($selected && $site_ids) {
            foreach ($site_ids as $blog_id) {
                if ($blog_id <= 0 || !get_site($blog_id)) {
                    continue;
                }
                switch_to_blog($blog_id);
                try {
                    $res = import_campaign_records($selected, 'draft');
                    $pushed += $res['created'];
                } finally {
                    restore_current_blog();
                }
            }
        }
        wp_safe_redirect(add_query_arg(['tab' => 'templates', 'pushed' => $pushed], $base));
        exit;
    }

    wp_safe_redirect($base);
    exit;
});

function network_overview(): void {
    if (!current_user_can('manage_network_options')) {
        return;
    }
    $tab = isset($_GET['tab']) && is_string($_GET['tab']) ? $_GET['tab'] : 'overview';
    $base = network_admin_url('sites.php?page=mshop-network-campaigns');
    $sites = get_sites(['network_id' => get_current_network_id(), 'number' => 0, 'archived' => 0, 'spam' => 0, 'deleted' => 0]);
    $now = time();
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Network Campaigns', 'campaign-manager'); ?></h1>
        <h2 class="nav-tab-wrapper">
            <a href="<?php echo esc_url(add_query_arg('tab', 'overview', $base)); ?>" class="nav-tab<?php echo $tab === 'overview' ? ' nav-tab-active' : ''; ?>"><?php esc_html_e('Overview', 'campaign-manager'); ?></a>
            <a href="<?php echo esc_url(add_query_arg('tab', 'templates', $base)); ?>" class="nav-tab<?php echo $tab === 'templates' ? ' nav-tab-active' : ''; ?>"><?php esc_html_e('Annual Templates (Push to Sites)', 'campaign-manager'); ?></a>
            <a href="<?php echo esc_url(add_query_arg('tab', 'settings', $base)); ?>" class="nav-tab<?php echo $tab === 'settings' ? ' nav-tab-active' : ''; ?>"><?php esc_html_e('Network Settings', 'campaign-manager'); ?></a>
        </h2>

        <?php if (!empty($_GET['saved'])) : ?>
            <div class="notice notice-success"><p><?php esc_html_e('Settings saved.', 'campaign-manager'); ?></p></div>
        <?php elseif (isset($_GET['pushed'])) : ?>
            <div class="notice notice-success"><p><?php printf(esc_html__('Pushed %d campaign drafts to selected sites.', 'campaign-manager'), absint($_GET['pushed'])); ?></p></div>
        <?php elseif (!empty($_GET['err'])) : ?>
            <div class="notice notice-error"><p><?php esc_html_e('Invalid template JSON.', 'campaign-manager'); ?></p></div>
        <?php endif; ?>

        <?php if ($tab === 'templates') :
            $templates = network_templates();
            ?>
            <p class="description" style="margin-top:12px;">
                <?php esc_html_e('Maintain shared annual campaign templates here and push them as drafts to any store. Each store can then upload its own brand image and customize HTML/products independently.', 'campaign-manager'); ?>
            </p>
            <form method="post" action="<?php echo esc_url(network_admin_url('edit.php?action=mshop_network_campaigns_save')); ?>" style="margin-bottom:16px;">
                <?php wp_nonce_field('mshop_network_campaigns_save'); ?>
                <input type="hidden" name="mshop_net_op" value="load_starter">
                <button type="submit" class="button"><?php esc_html_e('Load Starter Annual Calendar (9 templates)', 'campaign-manager'); ?></button>
            </form>

            <?php if ($templates) : ?>
                <form method="post" action="<?php echo esc_url(network_admin_url('edit.php?action=mshop_network_campaigns_save')); ?>">
                    <?php wp_nonce_field('mshop_network_campaigns_save'); ?>
                    <input type="hidden" name="mshop_net_op" value="push_templates">
                    <h3><?php esc_html_e('Push Templates to Subsites (as Drafts)', 'campaign-manager'); ?></h3>
                    <table class="widefat striped" style="margin-bottom:12px;">
                        <thead><tr>
                            <th style="width:32px;"></th>
                            <th><?php esc_html_e('Title', 'campaign-manager'); ?></th>
                            <th><?php esc_html_e('Badge', 'campaign-manager'); ?></th>
                            <th><?php esc_html_e('Schedule', 'campaign-manager'); ?></th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($templates as $idx => $tpl) : ?>
                            <tr>
                                <td><input type="checkbox" name="template_indices[]" value="<?php echo esc_attr((string) $idx); ?>" checked></td>
                                <td><strong><?php echo esc_html((string) ($tpl['title'] ?? '')); ?></strong><br><small><?php echo esc_html((string) ($tpl['summary'] ?? '')); ?></small></td>
                                <td><?php echo esc_html((string) ($tpl['badge'] ?? '—')); ?></td>
                                <td><?php echo esc_html((string) ($tpl['start_date'] ?? '') . ' → ' . (string) ($tpl['end_date'] ?? '') . ' (' . (string) ($tpl['schedule_mode'] ?? 'fixed') . ')'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <p><strong><?php esc_html_e('Target stores:', 'campaign-manager'); ?></strong></p>
                    <p>
                        <?php foreach ($sites as $site) :
                            $details = get_blog_details((int) $site->blog_id);
                            ?>
                            <label style="margin-right:16px;">
                                <input type="checkbox" name="target_sites[]" value="<?php echo esc_attr((string) $site->blog_id); ?>">
                                <?php echo esc_html(($details ? $details->blogname : 'Site #' . $site->blog_id) . ' (' . $site->domain . ')'); ?>
                            </label>
                        <?php endforeach; ?>
                    </p>
                    <?php submit_button(__('Push selected templates as drafts', 'campaign-manager')); ?>
                </form>
                <hr>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url(network_admin_url('edit.php?action=mshop_network_campaigns_save')); ?>">
                <?php wp_nonce_field('mshop_network_campaigns_save'); ?>
                <input type="hidden" name="mshop_net_op" value="save_templates">
                <h3><?php esc_html_e('Edit Template Library (JSON)', 'campaign-manager'); ?></h3>
                <textarea name="templates_json" class="large-text code" rows="12"><?php echo esc_textarea((string) wp_json_encode($templates, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)); ?></textarea>
                <?php submit_button(__('Save template library', 'campaign-manager')); ?>
            </form>
        <?php elseif ($tab === 'settings') :
            $ref_tz = (string) get_site_option(NETWORK_REF_TZ_OPTION, '');
            ?>
            <form method="post" action="<?php echo esc_url(network_admin_url('edit.php?action=mshop_network_campaigns_save')); ?>" style="margin-top:16px;">
                <?php wp_nonce_field('mshop_network_campaigns_save'); ?>
                <input type="hidden" name="mshop_net_op" value="save_ref_tz">
                <p><label for="mshop-net-ref-tz"><strong><?php esc_html_e('Operator reference timezone (optional)', 'campaign-manager'); ?></strong></label></p>
                <input class="regular-text" id="mshop-net-ref-tz" name="ref_timezone" list="mshop-net-zones" value="<?php echo esc_attr($ref_tz); ?>" placeholder="Asia/Shanghai">
                <datalist id="mshop-net-zones">
                    <?php foreach (timezone_identifiers_list() as $z) : ?>
                        <option value="<?php echo esc_attr($z); ?>"></option>
                    <?php endforeach; ?>
                </datalist>
                <p class="description"><?php esc_html_e('When set, campaign editors display a secondary time conversion alongside each store timezone. Leave blank to disable.', 'campaign-manager'); ?></p>
                <?php submit_button(); ?>
            </form>
        <?php else : ?>
            <table class="widefat striped" style="margin-top:16px;">
                <thead><tr>
                    <th><?php esc_html_e('Site', 'campaign-manager'); ?></th>
                    <th><?php esc_html_e('Active campaign', 'campaign-manager'); ?></th>
                    <th><?php esc_html_e('Next campaign start', 'campaign-manager'); ?></th>
                    <th><?php esc_html_e('Campaigns (HTML pages)', 'campaign-manager'); ?></th>
                    <th><?php esc_html_e('Theme integration', 'campaign-manager'); ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($sites as $site) :
                    switch_to_blog((int) $site->blog_id);
                    try {
                        $window = schedule($now);
                        $cur = $window['campaign'];
                        $up = $window['upcoming'];
                        $all = campaigns(['publish', 'draft']);
                        $html_count = 0;
                        foreach ($all as $ap) {
                            if (trim($ap->post_content) !== '') {
                                $html_count++;
                            }
                        }
                        ?>
                        <tr>
                            <td>
                                <a href="<?php echo esc_url(admin_url('edit.php?post_type=' . POST_TYPE)); ?>"><strong><?php echo esc_html(get_bloginfo('name')); ?></strong></a><br>
                                <?php echo esc_html(home_url('/')); ?>
                                · <a href="<?php echo esc_url(admin_url('edit.php?post_type=' . POST_TYPE . '&page=mshop-campaign-timeline')); ?>"><?php esc_html_e('Timeline', 'campaign-manager'); ?></a>
                            </td>
                            <td><?php echo esc_html($cur ? $cur['title'] : '—'); ?></td>
                            <td><?php echo esc_html($up ? $up['title'] . ' · ' . local_time($up['start']) : '—'); ?></td>
                            <td><?php echo esc_html(count($all) . ' (' . $html_count . ')'); ?></td>
                            <td><?php echo esc_html(homepage_integration()); ?></td>
                        </tr>
                        <?php
                    } finally {
                        restore_current_blog();
                    }
                endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    <?php
}

add_action('network_admin_menu', static function (): void {
    add_submenu_page('sites.php', __('Network campaigns', 'campaign-manager'), __('Campaigns', 'campaign-manager'),
        'manage_network_options', 'mshop-network-campaigns', __NAMESPACE__ . '\\network_overview');
});
