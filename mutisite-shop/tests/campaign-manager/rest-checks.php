<?php
declare(strict_types=1);

if (!defined('ABSPATH') || wp_get_environment_type() !== 'local' || home_url() !== 'http://www.brandx.local') {
    throw new RuntimeException('Run the Campaign Manager REST checks in local Brand X only.');
}

require_once ABSPATH . 'wp-admin/includes/ms.php';

$check = static function (bool $result, string $label): void {
    if (!$result) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    fwrite(STDOUT, "PASS: {$label}\n");
};

$call = static function (string $method, string $path, ?array $body = null, array $query = []): WP_REST_Response {
    $request = new WP_REST_Request($method, '/campaign-manager/v1' . $path);
    $request->set_query_params($query);
    if ($body !== null) {
        $request->set_header('Content-Type', 'application/json');
        $request->set_body(wp_json_encode($body));
    }
    return rest_do_request($request);
};

$users = [];
$posts = [];
$suffix = strtolower(wp_generate_password(12, false));
$actor = get_current_user_id();
$new_user = static function (string $role) use ($suffix, &$users): int {
    $id = wp_insert_user([
        'user_login' => "campaign-rest-{$role}-{$suffix}",
        'user_email' => "campaign-rest-{$role}-{$suffix}@example.invalid",
        'user_pass' => wp_generate_password(),
        'role' => $role,
    ]);
    if (is_wp_error($id)) {
        throw new RuntimeException($id->get_error_message());
    }
    $users[] = $id;
    return $id;
};

try {
    wp_set_current_user(0);
    $check($call('GET', '/campaigns')->get_status() === 401, 'Anonymous campaign data is private');

    $limited_user = $new_user('subscriber');
    wp_set_current_user($limited_user);
    $check($call('GET', '/campaigns')->get_status() === 403, 'Users without edit_pages cannot query campaigns');
    get_user_by('id', $limited_user)->add_cap('edit_pages');

    $editor = $new_user('editor');
    wp_set_current_user($editor);
    $check($call('POST', '/campaigns', ['summary' => 'Missing title'])->get_status() === 400, 'Creation requires a title');
    $check($call('POST', '/campaigns', ['title' => 'Invalid schedule', 'schedule' => ['mode' => 'fixed']])->get_status() === 400,
        'Incomplete schedule objects are rejected');
    $check($call('POST', '/campaigns', ['title' => 'Unknown fields', 'post_status' => 'publish'])->get_status() === 400,
        'Clients cannot set WordPress publication state directly');

    $now = time();
    $zone = MutisiteShop\Campaigns\timezone();
    $slug = 'campaign-rest-qa-' . $suffix;
    $body = [
        'title' => 'Campaign REST QA',
        'slug' => $slug,
        'schedule' => [
            'mode' => 'fixed',
            'start' => wp_date('Y-m-d H:i', $now - HOUR_IN_SECONDS, $zone),
            'end' => wp_date('Y-m-d H:i', $now + HOUR_IN_SECONDS, $zone),
        ],
        'html' => '<section data-campaign="qa"><h1>REST QA \ check</h1><script>alert(1)</script></section>',
        'page_css' => '@import "discard.css"; section { color: red; }',
    ];
    $created = $call('POST', '/campaigns', $body);
    $draft = $created->get_data();
    if ($created->get_status() !== 201) {
        throw new RuntimeException('Creation failed: ' . wp_json_encode($draft));
    }
    $id = $draft['id'];
    $posts[] = $id;
    $path = '/campaigns/' . $id;
    $check($draft['post_status'] === 'draft' && $draft['site_id'] === get_current_blog_id() && !$draft['is_active']
        && str_contains($created->get_headers()['Location'], $path), 'Creation returns a new draft with its site, location and ID');
    $check(str_contains($draft['html'], 'data-campaign="qa"') && str_contains($draft['html'], '\ check')
        && !str_contains($draft['html'], '<script') && !str_contains($draft['page_css'], '@import'),
        'Safe HTML, backslashes and CSS survive while unsafe markup is removed');
    $check($call('POST', '/campaigns', $body)->get_status() === 409, 'A repeated create with the same draft slug returns a conflict');
    $list = $call('GET', '/campaigns', null, ['slug' => $slug, 'post_status' => 'draft'])->get_data();
    $check(count($list['items']) === 1 && $list['items'][0]['id'] === $id && !isset($list['items'][0]['html']), 'List finds the draft by slug without returning full HTML');
    $check($call('GET', $path)->get_data()['html'] === $draft['html'], 'Detail returns the saved HTML');

    $meta = get_post_meta($id, '_mshop_campaign', true);
    $meta['legacy_fixture_key'] = 'preserve me';
    update_post_meta($id, '_mshop_campaign', wp_slash($meta));
    $patched = $call('PATCH', $path, ['internal_title' => 'QA internal name', 'summary' => 'Updated', 'priority' => 42]);
    $details = $patched->get_data();
    $check($patched->get_status() === 200 && $details['summary'] === 'Updated' && $details['priority'] === 42
        && $details['html'] === $draft['html'] && $details['page_css'] === $draft['page_css'] && $details['schedule'] === $draft['schedule']
        && get_post_meta($id, '_mshop_campaign', true)['legacy_fixture_key'] === 'preserve me', 'PATCH preserves omitted content, dates and legacy metadata');
    $check($call('PATCH', $path, ['product_ids' => [999999999]])->get_status() === 400, 'Invalid store product IDs are rejected');

    wp_set_current_user($limited_user);
    $check($call('GET', $path)->get_status() === 404, 'Other users cannot inspect the editor draft');
    $limited_draft = $call('POST', '/campaigns', ['title' => 'Restricted campaign', 'slug' => $slug . '-own']);
    $check($limited_draft->get_status() === 201, 'A restricted page editor can create a draft');
    $posts[] = $limited_draft->get_data()['id'];
    $limited_path = '/campaigns/' . $limited_draft->get_data()['id'];
    $check($call('POST', $limited_path . '/publish')->get_status() === 403, 'Publishing requires publish_pages even for an owned draft');

    wp_set_current_user($editor);
    $check($call('POST', $limited_path . '/publish')->get_status() === 400, 'A draft without a valid schedule cannot be published');
    $block_meta = static fn($result, int $object_id, string $key) => $key === '_mshop_campaign' ? false : $result;
    add_filter('update_post_metadata', $block_meta, 10, 3);
    try {
        $check($call('POST', $path . '/publish')->get_status() === 500 && get_post_status($id) === 'draft',
            'Publication stops if the new configuration cannot be saved');
        $failed_slug = $slug . '-failed-write';
        $check($call('POST', '/campaigns', ['title' => 'Failed draft', 'slug' => $failed_slug])->get_status() === 500
            && $call('GET', '/campaigns', null, ['slug' => $failed_slug])->get_data()['items'] === [],
            'Failed creation leaves no orphaned draft');
    } finally {
        remove_filter('update_post_metadata', $block_meta, 10);
    }

    $block_post = static fn(bool $empty, array $post): bool => $empty || (int) ($post['ID'] ?? 0) === $id;
    add_filter('wp_insert_post_empty_content', $block_post, 10, 2);
    try {
        $check($call('PATCH', $path, ['summary' => 'Write must roll back', 'internal_title' => 'Failed edit'])->get_status() === 500
            && $call('GET', $path)->get_data()['summary'] === 'Updated', 'Failed post update rolls back the companion configuration change');
    } finally {
        remove_filter('wp_insert_post_empty_content', $block_post, 10);
    }
    $check($call('POST', $path . '/publish', ['priority' => 1])->get_status() === 400, 'Publish rejects campaign edits in the request body');
    $published = $call('POST', $path . '/publish');
    $check($published->get_status() === 200 && $published->get_data()['post_status'] === 'publish'
        && $published->get_data()['is_active'] && str_contains($published->get_data()['landing_url'], '/' . $slug . '/'),
        'Publishing commits a valid schedule and makes the activity live');
    $check(in_array($id, array_column(MutisiteShop\Campaigns\schedule()['active'], 'id'), true), 'Published activity is visible to the existing scheduler');
    $published_at = get_post($id)->post_date_gmt;
    $check($call('POST', $path . '/publish')->get_status() === 200 && get_post($id)->post_date_gmt === $published_at, 'Repeat publish preserves the publication date');

    $pause = $call('PATCH', $path, ['status' => 'paused'])->get_data();
    $check($pause['status'] === 'paused' && !$pause['is_active'] && $pause['post_status'] === 'publish'
        && !in_array($id, array_column(MutisiteShop\Campaigns\schedule()['active'], 'id'), true), 'Pause removes the activity from the scheduler while keeping it published');
    $check($call('PATCH', $path, ['status' => 'enabled'])->get_data()['is_active'], 'Resume reuses the saved schedule');

    $annual = $call('PATCH', $limited_path, ['schedule' => ['mode' => 'annual', 'start' => '12-20 00:00', 'end' => '01-05 23:59']]);
    $check($annual->get_status() === 200 && $annual->get_data()['schedule']['mode'] === 'annual'
        && strtotime($annual->get_data()['ends_at']) > strtotime($annual->get_data()['starts_at']), 'Annual schedules can span the year boundary');
    $check($call('POST', $limited_path . '/publish')->get_status() === 200, 'An annual draft can be published');

    $other_site = get_sites(['site__not_in' => [get_current_blog_id()], 'fields' => 'ids', 'number' => 1])[0] ?? null;
    $check((bool) $other_site, 'Found another local subsite for permission checks');
    switch_to_blog((int) $other_site);
    try {
        $check($call('GET', '/campaigns')->get_status() === 403, 'Editor authorization does not carry over to another subsite');
    } finally {
        restore_current_blog();
    }
} finally {
    wp_set_current_user($actor);
    foreach ($posts as $id) {
        wp_delete_post($id, true);
    }
    foreach ($users as $id) {
        wpmu_delete_user($id);
    }
}
