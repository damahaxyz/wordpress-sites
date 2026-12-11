<?php
declare(strict_types=1);

namespace MutisiteShop\Campaigns;

defined('ABSPATH') || exit;

const REST_NAMESPACE = 'campaign-manager/v1';
const REST_POST_STATUSES = ['draft', 'pending', 'publish', 'future', 'private'];
const REST_CAMPAIGN_STATUSES = ['enabled', 'paused'];

add_action('rest_api_init', static function (): void {
    register_rest_route(REST_NAMESPACE, '/campaigns', [
        [
            'methods' => 'GET',
            'callback' => __NAMESPACE__ . '\\rest_list_campaigns',
            'permission_callback' => static fn() => rest_collection_permission(),
            'args' => [
                'page' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 1000000, 'default' => 1],
                'per_page' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 20],
                'post_status' => ['type' => 'string', 'enum' => REST_POST_STATUSES],
                'slug' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 200],
            ],
        ],
        [
            'methods' => 'POST',
            'callback' => __NAMESPACE__ . '\\rest_write_campaign',
            'permission_callback' => static fn() => rest_collection_permission('create_posts'),
        ],
    ]);
    $item_route = '/campaigns/(?P<id>[1-9][0-9]*)';
    register_rest_route(REST_NAMESPACE, $item_route, [
        [
            'methods' => 'GET',
            'callback' => static fn(\WP_REST_Request $request) => rest_campaign_response(rest_get_campaign($request)),
            'permission_callback' => __NAMESPACE__ . '\\rest_item_permission',
        ],
        [
            'methods' => 'PATCH',
            'callback' => __NAMESPACE__ . '\\rest_write_campaign',
            'permission_callback' => __NAMESPACE__ . '\\rest_item_permission',
        ],
    ]);
    register_rest_route(REST_NAMESPACE, $item_route . '/publish', [
        'methods' => 'POST',
        'callback' => static fn(\WP_REST_Request $request) => rest_write_campaign($request, true),
        'permission_callback' => static fn(\WP_REST_Request $request) => rest_item_permission($request, true),
    ]);
});

function rest_collection_permission(string $capability = 'edit_posts'): bool|\WP_Error {
    if (current_user_can(get_post_type_object(POST_TYPE)->cap->$capability)) {
        return true;
    }
    return new \WP_Error('campaign_forbidden', __('You cannot manage campaigns on this site.', 'campaign-manager'), [
        'status' => rest_authorization_required_code(),
    ]);
}

function rest_get_campaign(\WP_REST_Request $request): ?\WP_Post {
    $post = get_post((int) $request->get_url_params()['id']);
    return $post && $post->post_type === POST_TYPE && in_array($post->post_status, REST_POST_STATUSES, true)
        ? $post : null;
}

function rest_item_permission(\WP_REST_Request $request, bool $publish = false): bool|\WP_Error {
    $permission = rest_collection_permission();
    if (is_wp_error($permission)) {
        return $permission;
    }
    $post = rest_get_campaign($request);
    if (!$post || !current_user_can('edit_post', $post->ID)) {
        return new \WP_Error('campaign_not_found', __('Campaign not found on this site.', 'campaign-manager'), ['status' => 404]);
    }
    if ($publish && !current_user_can(get_post_type_object(POST_TYPE)->cap->publish_posts)) {
        return new \WP_Error('campaign_cannot_publish', __('You cannot publish campaigns on this site.', 'campaign-manager'), ['status' => 403]);
    }
    return true;
}

function rest_list_campaigns(\WP_REST_Request $request): \WP_REST_Response {
    $page = (int) $request['page'];
    $per_page = (int) $request['per_page'];
    $slug = isset($request['slug']) ? sanitize_title($request['slug']) : null;
    $statuses = isset($request['post_status']) ? [$request['post_status']] : REST_POST_STATUSES;
    if (!current_user_can(get_post_type_object(POST_TYPE)->cap->edit_published_posts)) {
        $statuses = array_values(array_diff($statuses, ['publish', 'future']));
    }

    $items = [];
    $has_more = false;
    if ($statuses && $slug !== '') {
        $args = [
            'post_type' => POST_TYPE,
            'post_status' => $statuses,
            'posts_per_page' => $per_page + 1,
            'offset' => ($page - 1) * $per_page,
            'orderby' => 'ID',
            'order' => 'DESC',
            'perm' => 'editable',
            'no_found_rows' => true,
            'update_post_term_cache' => false,
        ];
        if ($slug !== null) {
            $args['post_name__in'] = [$slug];
        }
        $posts = (new \WP_Query($args))->posts;
        $has_more = count($posts) > $per_page;
        foreach (array_slice($posts, 0, $per_page) as $post) {
            if (current_user_can('edit_post', $post->ID)) {
                $items[] = rest_campaign_data($post, false);
            }
        }
    }

    return new \WP_REST_Response([
        'items' => $items,
        'page' => $page,
        'per_page' => $per_page,
        'has_more' => $has_more,
    ], 200, ['Cache-Control' => 'private, no-store']);
}

function rest_schedule_data(array $campaign): array {
    $zone = campaign_timezone($campaign);
    $format = static function (string $key) use ($campaign, $zone): ?string {
        if ($campaign['annual']) {
            return $campaign[$key . '_rule'] !== '' ? substr($campaign[$key . '_rule'], 0, 11) : null;
        }
        return $campaign[$key] > 0 ? date_at($campaign[$key], $zone)->format('Y-m-d H:i') : null;
    };
    return ['mode' => $campaign['schedule_mode'], 'start' => $format('start'), 'end' => $format('end'), 'timezone' => $zone->getName()];
}

function rest_campaign_data(\WP_Post $post, bool $include_content = true): array {
    $campaign = data($post);
    $now = time();
    $window = window_after($campaign, $now);
    $zone = campaign_timezone($campaign);
    $fields = array_intersect_key($campaign, array_flip([
        'id', 'slug', 'title', 'summary', 'badge', 'offer_note', 'priority', 'status',
        'image_id', 'mobile_id', 'product_ids', 'category_id', 'cta_label', 'cta_url', 'page_behavior', 'indexable',
    ]));
    $fields += [
        'site_id' => get_current_blog_id(),
        'internal_title' => $post->post_title,
        'post_status' => $post->post_status,
        'schedule' => rest_schedule_data($campaign),
        'starts_at' => $window ? date_at($window['start'], $zone)->format(DATE_ATOM) : null,
        'ends_at' => $window ? date_at($window['end'], $zone)->format(DATE_ATOM) : null,
        'is_active' => $post->post_status === 'publish' && $campaign['status'] === 'enabled'
            && $campaign['committed'] && ready($campaign) && $window && $window['start'] <= $now,
        'landing_url' => $post->post_status === 'publish' ? get_permalink($post) : null,
    ];
    if ($include_content) {
        $fields += ['html' => $campaign['html_raw'], 'page_css' => $campaign['page_css']];
    }
    return $fields;
}

function rest_campaign_response(?\WP_Post $post, int $status = 200): \WP_REST_Response|\WP_Error {
    if (!$post) {
        return new \WP_Error('campaign_not_found', __('Campaign not found on this site.', 'campaign-manager'), ['status' => 404]);
    }
    $headers = ['Cache-Control' => 'private, no-store'];
    if ($status === 201) {
        $headers['Location'] = rest_url(REST_NAMESPACE . '/campaigns/' . $post->ID);
    }
    return new \WP_REST_Response(rest_campaign_data($post), $status, $headers);
}

function rest_campaign_input(\WP_REST_Request $request, bool $creating): array|\WP_Error {
    $body = $request->get_json_params();
    if (!$body) {
        return new \WP_Error('campaign_json_required', __('Send a non-empty JSON object.', 'campaign-manager'), ['status' => 400]);
    }
    $string = ['type' => 'string'];
    $id = ['type' => 'integer', 'minimum' => 0];
    $schema = [
        'type' => 'object',
        'additionalProperties' => false,
        'properties' => [
            'title' => $string + ['minLength' => 1, 'required' => $creating],
            'internal_title' => $string,
            'slug' => $string + ['minLength' => 1, 'maxLength' => 200],
            'summary' => $string,
            'badge' => $string,
            'offer_note' => $string,
            'priority' => ['type' => 'integer', 'minimum' => -1000, 'maximum' => 1000],
            'status' => $string + ['enum' => REST_CAMPAIGN_STATUSES],
            'cta_label' => $string,
            'cta_url' => $string,
            'image_id' => $id,
            'mobile_id' => $id,
            'product_ids' => ['type' => 'array', 'items' => ['type' => 'integer', 'minimum' => 1], 'maxItems' => 8],
            'category_id' => $id,
            'page_behavior' => $string + ['enum' => PAGE_BEHAVIORS],
            'indexable' => ['type' => 'boolean'],
            'html' => $string,
            'page_css' => $string,
            'schedule' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['mode', 'start', 'end'],
                'properties' => [
                    'mode' => $string + ['enum' => ['fixed', 'annual']],
                    'start' => $string,
                    'end' => $string,
                ],
            ],
        ],
    ];
    $valid = rest_validate_value_from_schema($body, $schema, 'campaign');
    if (is_wp_error($valid)) {
        $valid->add_data(['status' => 400]);
        return $valid;
    }
    return rest_sanitize_value_from_schema($body, $schema, 'campaign');
}

function rest_invalid_field(string $field, string $message): \WP_Error {
    return new \WP_Error('campaign_invalid_field', $message, ['status' => 400, 'field' => $field]);
}

function rest_parse_schedule(array $schedule, array $existing, bool $publishing, int $now): array|\WP_Error {
    $annual = $schedule['mode'] === 'annual';
    $pattern = $annual ? '/\A(\d{2})-(\d{2}) (\d{2}:\d{2})\z/' : '/\A(\d{4}-\d{2}-\d{2}) (\d{2}:\d{2})\z/';
    $input = ['schedule_mode' => $schedule['mode']];
    foreach (['start', 'end'] as $key) {
        if (!preg_match($pattern, $schedule[$key], $parts)) {
            return rest_invalid_field('schedule.' . $key, __('Use YYYY-MM-DD HH:MM for a fixed schedule or MM-DD HH:MM for an annual schedule.', 'campaign-manager'));
        }
        if ($annual) {
            [$input[$key . '_month'], $input[$key . '_day'], $input[$key . '_time']] = array_slice($parts, 1);
        } else {
            [$input['fixed_' . $key . '_date'], $input['fixed_' . $key . '_time']] = array_slice($parts, 1);
        }
    }

    $config = schedule_from_input($input, $existing, $publishing, $now);
    if ($config['start'] <= 0 || $config['end'] <= $config['start']) {
        return rest_invalid_field('schedule', __('Enter valid campaign dates and a window with an end after its start.', 'campaign-manager'));
    }
    if (!$annual) {
        $saved = rest_schedule_data($config);
        if ($saved['start'] !== $schedule['start'] || $saved['end'] !== $schedule['end']) {
            return rest_invalid_field('schedule', __('The requested local time does not exist in the campaign time zone.', 'campaign-manager'));
        }
    }
    return $config;
}

function rest_write_campaign(\WP_REST_Request $request, bool $publish = false): \WP_REST_Response|\WP_Error {
    $id = (int) ($request->get_url_params()['id'] ?? 0);
    if ($publish && trim($request->get_body() ?? '') !== '') {
        return new \WP_Error('campaign_publish_body', __('Send campaign edits with PATCH before publishing.', 'campaign-manager'), ['status' => 400]);
    }
    $input = $publish ? [] : rest_campaign_input($request, $id === 0);
    if (is_wp_error($input)) {
        return $input;
    }

    global $wpdb;
    // A store-wide lock serializes REST changes to the same record and slug.
    $lock = 'mshop_campaign_' . md5(DB_NAME . ':' . $wpdb->posts);
    $acquired = $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 3)', $lock));
    if ((int) $acquired !== 1) {
        return new \WP_Error('campaign_write_busy', __('Another campaign write is in progress. Retry shortly.', 'campaign-manager'), ['status' => 503]);
    }
    try {
        if ($id) {
            wp_cache_delete($id, 'posts');
            wp_cache_delete($id, 'post_meta');
            $permission = rest_item_permission($request, $publish);
            if (is_wp_error($permission)) {
                return $permission;
            }
        }
        return rest_save_campaign($id ? rest_get_campaign($request) : null, $input, $publish);
    } finally {
        $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
    }
}

function rest_prepare_config(array $input, array $existing, bool $publishing, int $now): array|\WP_Error {
    $config = $existing;
    foreach (['title', 'summary', 'badge', 'offer_note', 'cta_label'] as $key) {
        if (isset($input[$key])) {
            $config[$key] = sanitize_text_field($input[$key]);
        }
    }
    if (isset($input['title']) && $config['title'] === '') {
        return rest_invalid_field('title', __('A public title is required.', 'campaign-manager'));
    }
    if (isset($input['cta_label'])) {
        $config['button_label'] = $config['cta_label'];
    }
    if (isset($input['cta_url'])) {
        $config['cta_url'] = sanitize_cta_url($input['cta_url']);
        if ($config['cta_url'] === '' && trim($input['cta_url']) !== '') {
            return rest_invalid_field('cta_url', __('Use an HTTP or HTTPS URL, a site-relative path, or a fragment.', 'campaign-manager'));
        }
        $config['button_url'] = $config['cta_url'];
    }
    foreach (['image_id', 'mobile_id'] as $key) {
        if (!empty($input[$key]) && (!wp_attachment_is_image($input[$key]) || !current_user_can('read_post', $input[$key]))) {
            return rest_invalid_field($key, __('Choose a readable image attachment on this site.', 'campaign-manager'));
        }
    }
    if (!empty($input['category_id']) && !term_exists($input['category_id'], 'product_cat')) {
        return rest_invalid_field('category_id', __('Choose a product category on this site.', 'campaign-manager'));
    }
    if (isset($input['product_ids'])) {
        foreach ($input['product_ids'] as $id) {
            $product = get_post($id);
            if (!$product || $product->post_type !== 'product' || $product->post_status !== 'publish') {
                return rest_invalid_field('product_ids', __('Choose published products on this site.', 'campaign-manager'));
            }
        }
        $config['product_ids'] = array_values(array_unique($input['product_ids']));
    }

    $config = array_replace($config, array_intersect_key($input, array_flip([
        'priority', 'status', 'page_behavior', 'indexable', 'image_id', 'mobile_id', 'category_id',
    ])));
    if (isset($input['page_css'])) {
        $config['page_css'] = sanitize_scoped_css($input['page_css']);
    }

    if (isset($input['schedule']) && $input['schedule'] != array_diff_key(rest_schedule_data($existing), ['timezone' => true])) {
        $schedule = rest_parse_schedule($input['schedule'], $existing, $publishing, $now);
        if (is_wp_error($schedule)) {
            return $schedule;
        }
        $config = array_replace($config, $schedule);
    }
    if ($publishing) {
        $config = commit_schedule($config, $now);
        if (!$config['committed'] || !ready($config)) {
            return rest_invalid_field('schedule', __('Publishing requires a public title and a valid campaign schedule.', 'campaign-manager'));
        }
    }
    return $config;
}

function rest_campaign_slug_in_use(string $slug, int $id): bool {
    if (wp_unique_post_slug($slug, $id, 'publish', POST_TYPE, 0) !== $slug) {
        return true;
    }
    // WordPress does not check slug uniqueness for drafts.
    return (bool) get_posts([
        'post_type' => POST_TYPE,
        'post_status' => REST_POST_STATUSES,
        'post_name__in' => [$slug],
        'post__not_in' => $id ? [$id] : [],
        'fields' => 'ids',
        'numberposts' => 1,
    ]);
}

function rest_save_campaign(?\WP_Post $post, array $input, bool $publish): \WP_REST_Response|\WP_Error {
    $now = time();
    $existing = $post ? data($post) : schedule_from_input([], [], false, $now) + ['title' => ''];
    $publishing = $publish || ($post && in_array($post->post_status, ['publish', 'future'], true));
    $config = rest_prepare_config($input, $existing, $publishing, $now);
    if (is_wp_error($config)) {
        return $config;
    }

    $id = $post->ID ?? 0;
    $fields = [];
    if (!$post || isset($input['internal_title'])) {
        $fields['post_title'] = sanitize_text_field($input['internal_title'] ?? '') ?: $config['title'];
    }
    if (isset($input['html'])) {
        $fields['post_content'] = sanitize_campaign_html($input['html']);
    }
    if (!$post || isset($input['slug']) || ($publish && $post->post_status !== 'publish')) {
        $suggested_slug = ($post->post_name ?? '') ?: ($fields['post_title'] ?? $post->post_title ?? '');
        $slug = sanitize_title($input['slug'] ?? $suggested_slug);
        if ($slug === '' || $slug === '0') {
            return rest_invalid_field('slug', __('Provide a valid campaign slug.', 'campaign-manager'));
        }
        if ($slug !== ($post->post_name ?? '') || $publish) {
            if (rest_campaign_slug_in_use($slug, $id)) {
                return new \WP_Error('campaign_slug_conflict', __('This campaign slug is already used or reserved on this site.', 'campaign-manager'), ['status' => 409]);
            }
        }
        $fields['post_name'] = $slug;
    }
    if (!$post) {
        $fields += ['post_type' => POST_TYPE, 'post_status' => 'draft'];
    } elseif ($publish && $post->post_status !== 'publish') {
        $fields += ['post_status' => 'publish', 'post_date' => current_time('mysql'), 'post_date_gmt' => current_time('mysql', true)];
    }
    if ($post) {
        $fields = array_filter($fields, static fn($value, $key): bool => $value !== $post->$key, ARRAY_FILTER_USE_BOTH);
    }

    $previous_meta = null;
    $meta = null;
    if (!$post || $config !== $existing) {
        unset($config['id'], $config['slug'], $config['html_raw']);
        $previous_meta = $post ? get_post_meta($id, META, true) : null;
        $meta = array_replace(is_array($previous_meta) ? $previous_meta : [], $config);
    }
    $save_error = new \WP_Error('campaign_save_failed', __('The campaign could not be saved.', 'campaign-manager'), ['status' => 500]);

    // Store and verify the configuration before changing an existing post's publication state.
    $had_meta = $post && $meta !== null && metadata_exists('post', $id, META);
    if ($post && $meta !== null) {
        update_post_meta($id, META, wp_slash($meta), $previous_meta);
        if (get_post_meta($id, META, true) !== $meta) {
            return $save_error;
        }
    }
    if ($fields) {
        if (!$post) {
            $fields['meta_input'] = [META => $meta];
        }
        $saved = rest_store_post($id, $fields, $fields['post_content'] ?? ($post->post_content ?? ''));
        if (is_wp_error($saved)) {
            if ($post && $meta !== null && get_post_meta($id, META, true) === $meta) {
                if ($had_meta) {
                    update_post_meta($id, META, wp_slash($previous_meta), $meta);
                } else {
                    delete_post_meta($id, META, wp_slash($meta));
                }
            }
            return $save_error;
        }
        $id = $saved;
    }
    if (!$post && get_post_meta($id, META, true) !== $meta) {
        wp_delete_post($id, true);
        return $save_error;
    }
    return rest_campaign_response(get_post($id), $post ? 200 : 201);
}

function rest_store_post(int $id, array $fields, string $content): int|\WP_Error {
    // Apply the same sanitized body used by the admin editor after WordPress field filters.
    // Keep the stored HTML byte-for-byte when a request only updates other post fields.
    $preserve_content = static function (array $data, array $postarr) use ($id, $content): array {
        if ($data['post_type'] === POST_TYPE && (int) ($postarr['ID'] ?? 0) === $id) {
            $data['post_content'] = wp_slash($content);
        }
        return $data;
    };
    add_filter('wp_insert_post_data', $preserve_content, 10, 2);
    try {
        return $id ? wp_update_post(wp_slash(['ID' => $id] + $fields), true) : wp_insert_post(wp_slash($fields), true);
    } finally {
        remove_filter('wp_insert_post_data', $preserve_content, 10);
    }
}
