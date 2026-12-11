<?php
/** Run with WP-CLI eval and require this file on a local WooCommerce site using SEO Control. */
declare(strict_types=1);

if (wp_get_environment_type() !== 'local' || !class_exists(\SitemapControl\Product_SEO::class)) {
    throw new RuntimeException('Run on a local site with SEO Control loaded.');
}

$assert = static function (bool $condition, string $label): void {
    if (!$condition) {
        throw new RuntimeException($label);
    }
};
$admin = get_user_by('login', get_super_admins()[0]);
$assert($admin instanceof WP_User, 'Local administrator exists');
wp_set_current_user($admin->ID);
$server = rest_get_server();
$dispatch = static function (string $method, string $route, ?array $body = null) use ($server): array {
    $request = new WP_REST_Request($method, $route);
    if ($body !== null) {
        $request->set_header('Content-Type', 'application/json');
        $request->set_body(wp_json_encode($body));
    }
    $response = $server->dispatch($request);
    return [$response->get_status(), $response->get_data()];
};

$route = '/wc/v3/products';
$description_key = '_seo_control_meta_description';
$title_key = '_seo_control_product_seo_title';
$legacy_title_key = 'courtvoro_seo_title';
$legacy_key = 'courtvoro_seo_description';
$site_name = sanitize_text_field(apply_filters('seo_control_site_title_name', get_bloginfo('name', 'raw')));
$suffix = ' | ' . $site_name;
$assert(\SitemapControl\Title::format(str_repeat('球', 58), 'CourtVoro') === str_repeat('球', 58) . ' | CourtVoro', 'Exactly 70 visible characters can include the suffix');
$assert(\SitemapControl\Title::format(str_repeat('球', 59), 'CourtVoro') === str_repeat('球', 59), 'Titles beyond the combined 70 character limit exclude the suffix');
$already_branded = str_repeat('A', 70) . ' courtVORO';
$assert(\SitemapControl\Title::format($already_branded, 'CourtVoro') === $already_branded, 'Existing brand is preserved case-insensitively before checking length');
$entity_title = str_repeat('A', 54) . ' &amp; X';
$assert(\SitemapControl\Title::format($entity_title, 'CourtVoro') === $entity_title . ' | CourtVoro', 'HTML entities count by their visible characters');
$head = static function (int $id): string {
    global $wp_query;
    $original = $wp_query;
    $wp_query = new WP_Query(['post_type' => 'product', 'p' => $id]);
    try {
        ob_start();
        wp_head();
        return ob_get_clean();
    } finally {
        $wp_query = $original;
    }
};
$products = [];

try {
    [$status, $index] = $dispatch('GET', '/');
    $endpoints = $index['routes'][$route]['endpoints'];
    $schema_available = false;
    foreach ($endpoints as $endpoint) {
        if (in_array('POST', $endpoint['methods'], true)) {
            $schema_available = ($endpoint['args']['meta_description']['type'] ?? '') === 'string'
                && ($endpoint['args']['seo_title']['type'] ?? '') === 'string';
        }
    }
    $assert($status === 200 && $schema_available, 'Both product SEO fields declared as strings in the REST index');

    [$status, $created] = $dispatch('POST', $route, [
        'name' => 'SEO Control QA Product',
        'status' => 'publish',
        'description' => 'Long description.',
        'short_description' => 'Short description.',
        'regular_price' => '19.00',
    ]);
    $id = (int) ($created['id'] ?? 0);
    if ($id > 0) {
        $products[] = $id;
    }
    $assert($status === 201 && $created['meta_description'] === '', 'Omitted description on create returns an empty string');
    $assert($created['seo_title'] === '', 'Omitted title on create returns an empty string');
    $item = $route . '/' . $id;
    update_post_meta($id, $legacy_key, 'Existing CourtVoro description.');
    update_post_meta($id, $legacy_title_key, 'Existing CourtVoro title');

    [, $read] = $dispatch('GET', $item);
    $assert($read['meta_description'] === 'Existing CourtVoro description.', 'Existing description is readable through the REST API');
    $assert($read['seo_title'] === 'Existing CourtVoro title', 'Existing title is readable through the REST API');
    require_once ABSPATH . 'wp-admin/includes/template.php';
    do_action('add_meta_boxes_product', get_post($id));
    ob_start();
    do_meta_boxes('product', 'normal', get_post($id));
    $panel = ob_get_clean();
    $assert(str_contains($panel, 'Meta description') && str_contains($panel, 'Existing CourtVoro description.'), 'Editor displays existing description');
    $assert(str_contains($panel, 'SEO title') && str_contains($panel, 'Existing CourtVoro title'), 'Editor displays existing title');
    $assert(str_contains($head($id), 'Existing CourtVoro description.'), 'Legacy description appears on the storefront');
    $legacy_title = stripos('Existing CourtVoro title', $site_name) !== false ? 'Existing CourtVoro title' : 'Existing CourtVoro title' . $suffix;
    $assert(str_contains($head($id), '<title>' . esc_html($legacy_title) . '</title>'), 'Legacy title is formatted for the current store');

    [$status, $updated] = $dispatch('PUT', $item, [
        'seo_title' => '  <b>New SEO title</b>  ',
        'meta_description' => '  Colour & <b>"custom"</b> sizing.  ',
    ]);
    $assert($status === 200 && $updated['meta_description'] === 'Colour & "custom" sizing.', 'REST saves sanitized plain text');
    $assert($updated['seo_title'] === 'New SEO title' && $updated['name'] === 'SEO Control QA Product', 'REST saves the raw SEO title independently of the product name');
    $assert(str_contains($updated['description'], 'Long description.') && str_contains($updated['short_description'], 'Short description.'), 'Both product descriptions are retained');
    $html = $head($id);
    $assert(substr_count($html, '<meta name="description"') === 1, 'Storefront has one meta description');
    $assert(str_contains($html, 'content="Colour &amp; &quot;custom&quot; sizing."'), 'Storefront renders and escapes the new description');
    $rendered = 'New SEO title' . $suffix;
    $assert(substr_count($html, '<title>') === 1 && str_contains($html, '<title>' . esc_html($rendered) . '</title>'), 'Storefront renders exactly one branded SEO title');
    if (current_theme_supports('seo-control-product-meta-description')) {
        $assert(str_contains($html, '<meta property="og:description" content="Colour &amp; &quot;custom&quot; sizing."'), 'CourtVoro also updates Open Graph');
        $assert(str_contains($html, '<meta property="og:title" content="' . esc_attr($rendered) . '"'), 'CourtVoro shares the same SEO title');
    }
    $suppress = static fn() => false;
    add_filter('seo_control_product_head_enabled', $suppress);
    $assert(!str_contains($head($id), '<meta name="description"'), 'Another SEO provider can own the storefront tag');
    $assert(!str_contains($head($id), 'New SEO title'), 'Another SEO provider can own the storefront title');
    remove_filter('seo_control_product_head_enabled', $suppress);

    [, $updated] = $dispatch('PUT', $item, ['regular_price' => '22.00']);
    $assert($updated['meta_description'] === 'Colour & "custom" sizing.', 'Unrelated REST edits retain the description');
    $assert($updated['seo_title'] === 'New SEO title', 'Unrelated REST edits retain the SEO title');
    foreach ([null, [], 123, true] as $invalid) {
        [$status] = $dispatch('PUT', $item, ['meta_description' => $invalid]);
        $assert($status === 400, 'REST rejects ' . get_debug_type($invalid) . ' descriptions');
        [$status] = $dispatch('PUT', $item, ['seo_title' => $invalid]);
        $assert($status === 400, 'REST rejects ' . get_debug_type($invalid) . ' titles');
    }

    wp_set_current_user(0);
    [$status] = $dispatch('PUT', $item, ['meta_description' => 'No access']);
    $assert(in_array($status, [401, 403], true), 'WooCommerce rejects unauthenticated edits');
    wp_set_current_user($admin->ID);

    $long_title = str_repeat('Jersey ', 9) . '2022–23';
    [, $updated] = $dispatch('PUT', $item, ['seo_title' => $long_title]);
    $assert($updated['seo_title'] === $long_title, 'Long SEO title is stored intact');
    $assert(str_contains($head($id), '<title>' . esc_html($long_title) . '</title>'), 'Long title is rendered intact and no suffix is added');

    // WooCommerce runs this hook on the submitted product before saving it.
    $previous_post = $_POST;
    try {
        $_POST['seo_control_meta_description'] = wp_slash("Editor's description.");
        $_POST['seo_control_seo_title'] = wp_slash("Editor's title");
        $product = wc_get_product($id);
        do_action('woocommerce_admin_process_product_object', $product);
        $product->save();
    } finally {
        $_POST = $previous_post;
    }
    [, $read] = $dispatch('GET', $item);
    $assert($read['meta_description'] === "Editor's description.", 'Editor changes are readable through REST');
    $assert($read['seo_title'] === "Editor's title", 'Editor title is readable through REST');

    [$status, $batch] = $dispatch('POST', $route . '/batch', [
        'create' => [['name' => 'SEO Control QA Variable', 'type' => 'variable', 'status' => 'draft', 'seo_title' => 'Variable product title', 'meta_description' => 'Variable product SEO.']],
        'update' => [
            ['id' => $id, 'seo_title' => 'Should not be saved', 'meta_description' => []],
            ['id' => $id, 'seo_title' => ''],
            ['id' => $id, 'meta_description' => ''],
        ],
    ]);
    $batch_id = (int) ($batch['create'][0]['id'] ?? 0);
    if ($batch_id > 0) {
        $products[] = $batch_id;
    }
    $assert($status === 200 && $batch_id > 0 && $batch['create'][0]['meta_description'] === 'Variable product SEO.', 'Batch creation saves the description on a variable parent');
    $assert($batch['create'][0]['seo_title'] === 'Variable product title', 'Batch creation saves the SEO title on a variable parent');
    $assert(!str_contains($head($batch_id), '<meta name="description"'), 'Draft products do not publish their description');
    $assert(($batch['update'][0]['error']['data']['status'] ?? 0) === 400, 'Invalid batch items receive an item-level 400');
    $assert($batch['update'][1]['seo_title'] === '' && get_post_meta($id, $title_key, false) === [''], 'Empty string clears a legacy title override');
    $assert($batch['update'][1]['meta_description'] === "Editor's description.", 'Clearing the title retains the description');
    $assert($batch['update'][2]['meta_description'] === '' && get_post_meta($id, $description_key, false) === [''], 'Empty string clears the legacy description override');
    $assert(get_post_meta($id, $legacy_title_key, true) === 'Existing CourtVoro title', 'Legacy title data is retained for rollback');
    $assert(get_post_meta($id, $legacy_key, true) === 'Existing CourtVoro description.', 'Legacy data is retained for rollback');
    $html = $head($id);
    $assert(!str_contains($html, 'Existing CourtVoro description.'), 'Clearing the description suppresses the legacy value');
    $assert(!str_contains($html, 'Existing CourtVoro title') && str_contains($html, '<title>' . esc_html('SEO Control QA Product' . $suffix) . '</title>'), 'Clearing restores the regular product title with its automatic suffix');
    if (current_theme_supports('seo-control-product-meta-description')) {
        $assert(str_contains($html, '<meta name="description" content="SEO Control QA Product.'), 'CourtVoro falls back to a generated description');
    } else {
        $assert(!str_contains($html, '<meta name="description"'), 'Storefront leaves empty descriptions to its default behavior');
    }

    fwrite(STDOUT, sprintf("Passed product SEO on %s (%s, WooCommerce %s).\n", home_url(), get_stylesheet(), WC_VERSION));
} finally {
    foreach ($products as $product_id) {
        wp_delete_post($product_id, true);
    }
}
