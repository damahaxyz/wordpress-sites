<?php
namespace MutisiteShop\MediaManager;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_Term;

final class Library {
    public const TAX = 'mmp_media_folder';
    public const API = 'media-manager/v1';

    public static function boot(): void {
        add_action('init', [self::class, 'taxonomy']);
        add_action('rest_api_init', [self::class, 'routes']);
        add_action('admin_enqueue_scripts', [self::class, 'assets']);
        add_action('wp_enqueue_media', [self::class, 'assets']);
        add_filter('ajax_query_attachments_args', [self::class, 'ajax_query']);
        add_action('pre_get_posts', [self::class, 'list_query']);
        add_filter('rest_attachment_query', [self::class, 'rest_query'], 10, 2);
        add_filter('rest_attachment_collection_params', static function ($params) {
            $params['mmp_folder'] = ['type' => 'integer', 'minimum' => -1, 'description' => '0 all, -1 unfiled, positive folder ID (includes descendants).'];
            $params['mmp_product'] = ['type' => 'integer', 'minimum' => 0, 'description' => 'A product in the current site.'];
            return $params;
        });
        add_filter('wp_handle_upload_prefilter', [self::class, 'upload_check']);
        add_action('add_attachment', [self::class, 'uploaded']);
        add_filter('rest_pre_insert_attachment', [self::class, 'rest_upload_check'], 10, 2);
        add_filter('attachment_fields_to_edit', [self::class, 'attachment_fields'], 10, 2);
        add_filter('attachment_fields_to_save', [self::class, 'attachment_save'], 10, 2);
        add_filter('manage_media_columns', static function ($cols) { $cols['mmp_folder'] = '文件夹'; return $cols; });
        add_action('manage_media_custom_column', static function ($column, $id) {
            if ($column === 'mmp_folder') { echo esc_html(self::folder_path(self::folder_id((int) $id)) ?: '未分类'); }
        }, 10, 2);
        add_action('restrict_manage_posts', static function () {
            if (($GLOBALS['pagenow'] ?? '') === 'upload.php') {
                echo '<input type="hidden" name="mmp_folder" value="' . esc_attr((string) self::integer($_GET['mmp_folder'] ?? 0, -1)) . '">';
                echo '<input type="hidden" name="mmp_product" value="' . esc_attr((string) self::integer($_GET['mmp_product'] ?? 0)) . '">';
            }
        });
    }

    public static function taxonomy(): void {
        register_taxonomy(self::TAX, ['attachment'], [
            'hierarchical' => true, 'public' => false, 'show_ui' => false, 'show_in_rest' => false,
            'show_in_nav_menus' => false, 'rewrite' => false, 'query_var' => false,
            'update_count_callback' => '_update_generic_term_count',
        ]);
    }

    public static function integer($value, int $minimum = 0): int {
        return is_scalar($value) && preg_match('/^-?\d+$/D', (string) $value) && (int) $value >= $minimum ? (int) $value : PHP_INT_MIN;
    }

    public static function can_read() {
        return current_user_can('upload_files') ? true : new WP_Error('mmp_forbidden', '需要媒体上传权限。', ['status' => is_user_logged_in() ? 403 : 401]);
    }

    public static function can_manage() {
        $read = self::can_read();
        if (is_wp_error($read)) { return $read; }
        return current_user_can('manage_categories') || current_user_can('manage_woocommerce') ? true : new WP_Error('mmp_forbidden', '需要分类或店铺管理权限。', ['status' => 403]);
    }

    public static function term(int $id) {
        $term = $id > 0 ? get_term($id, self::TAX) : null;
        return $term instanceof WP_Term ? $term : new WP_Error('mmp_folder_not_found', '当前店铺中不存在该文件夹。', ['status' => 404]);
    }

    public static function folder_id(int $attachment): int {
        $ids = wp_get_object_terms($attachment, self::TAX, ['fields' => 'ids']);
        return !is_wp_error($ids) && $ids ? (int) $ids[0] : 0;
    }

    public static function folder_path(int $id): string {
        $names = []; $seen = [];
        while ($id && !isset($seen[$id])) {
            $seen[$id] = true; $term = self::term($id);
            if (is_wp_error($term)) { break; }
            array_unshift($names, wp_specialchars_decode($term->name, ENT_QUOTES));
            $id = (int) $term->parent;
        }
        return implode(' / ', $names);
    }

    public static function folders(): array {
        global $wpdb;
        $terms = get_terms(['taxonomy' => self::TAX, 'hide_empty' => false, 'orderby' => 'name']);
        $rows = $wpdb->get_results($wpdb->prepare("SELECT tt.term_id, COUNT(*) AS n FROM {$wpdb->term_taxonomy} tt JOIN {$wpdb->term_relationships} tr ON tt.term_taxonomy_id=tr.term_taxonomy_id JOIN {$wpdb->posts} p ON p.ID=tr.object_id WHERE tt.taxonomy=%s AND p.post_type='attachment' AND p.post_status<>'trash' GROUP BY tt.term_id", self::TAX));
        $counts = []; foreach ($rows as $row) { $counts[(int) $row->term_id] = (int) $row->n; }
        $total = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='attachment' AND post_status<>'trash'");
        $filed = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p JOIN {$wpdb->term_relationships} tr ON tr.object_id=p.ID JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id=tr.term_taxonomy_id WHERE p.post_type='attachment' AND p.post_status<>'trash' AND tt.taxonomy=%s", self::TAX));
        $folders = [];
        foreach (is_wp_error($terms) ? [] : $terms as $term) {
            $folders[] = ['id' => (int) $term->term_id, 'name' => wp_specialchars_decode($term->name, ENT_QUOTES), 'parent' => (int) $term->parent, 'count' => $counts[$term->term_id] ?? 0];
        }
        return ['site_id' => get_current_blog_id(), 'site_url' => home_url(), 'folders' => $folders, 'total' => $total, 'unfiled' => max(0, $total - $filed), 'can_manage' => self::can_manage() === true];
    }

    private static function validate_folder_input(string $name, int $parent, int $id = 0) {
        $name = trim(sanitize_text_field($name));
        if ($name === '' || !preg_match('/^.{1,100}$/us', $name)) { return new WP_Error('mmp_invalid_name', '文件夹名称须为 1–100 个字符。', ['status' => 400]); }
        if ($parent < 0) { return new WP_Error('mmp_invalid_parent', '父目录不合法。', ['status' => 400]); }
        $cursor = $parent; $seen = []; $depth = 0;
        while ($cursor) {
            if ($cursor === $id || isset($seen[$cursor]) || ++$depth > 20) { return new WP_Error('mmp_cycle', '不能形成循环目录或超过 20 层。', ['status' => 400]); }
            $seen[$cursor] = true; $term = self::term($cursor);
            if (is_wp_error($term)) { return $term; }
            $cursor = (int) $term->parent;
        }
        $existing = get_terms(['taxonomy' => self::TAX, 'hide_empty' => false, 'parent' => $parent, 'name' => $name]);
        foreach (is_wp_error($existing) ? [] : $existing as $term) {
            if ((int) $term->term_id !== $id) { return new WP_Error('mmp_duplicate', '该目录下已有同名文件夹。', ['status' => 409]); }
        }
        return ['name' => $name, 'parent' => $parent];
    }

    public static function save_folder(WP_REST_Request $request) {
        $id = (int) $request['id'];
        $old = $id ? self::term($id) : null;
        if (is_wp_error($old)) { return $old; }
        $input = self::validate_folder_input((string) ($request['name'] ?? ($old ? $old->name : '')), (int) ($request['parent'] ?? ($old ? $old->parent : 0)), $id);
        if (is_wp_error($input)) { return $input; }
        $result = $id ? wp_update_term($id, self::TAX, $input) : wp_insert_term($input['name'], self::TAX, ['parent' => $input['parent']]);
        if (is_wp_error($result)) { return $result; }
        $term = self::term((int) $result['term_id']);
        return new WP_REST_Response(['id' => (int) $term->term_id, 'name' => wp_specialchars_decode($term->name, ENT_QUOTES), 'parent' => (int) $term->parent], $id ? 200 : 201);
    }

    public static function delete_folder(WP_REST_Request $request) {
        global $wpdb;
        $term = self::term((int) $request['id']);
        if (is_wp_error($term)) { return $term; }
        $children = get_terms(['taxonomy' => self::TAX, 'parent' => $term->term_id, 'hide_empty' => false, 'number' => 1]);
        $objects = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->term_relationships} WHERE term_taxonomy_id=%d", $term->term_taxonomy_id));
        if ($children || $objects) { return new WP_Error('mmp_not_empty', '只能删除空目录，请先移走图片及子目录（包括回收站中的附件）。', ['status' => 409]); }
        $result = wp_delete_term($term->term_id, self::TAX);
        if (is_wp_error($result)) { return $result; }
        return $result ? ['deleted' => true, 'id' => (int) $term->term_id] : new WP_Error('mmp_delete_failed', '文件夹删除失败，请重试。', ['status' => 500]);
    }

    public static function move(array $ids, int $folder) {
        if ($folder < 0) { return new WP_Error('mmp_invalid_folder', '目标目录不合法。', ['status' => 400]); }
        if ($folder && is_wp_error($term = self::term($folder))) { return $term; }
        if (!$ids || count($ids) > 200) { return new WP_Error('mmp_batch_size', '每次请选择 1–200 个附件。', ['status' => 400]); }
        $before = [];
        foreach ($ids as $id) {
            $post = get_post($id);
            if (!$post || $post->post_type !== 'attachment') { return new WP_Error('mmp_attachment_not_found', '当前店铺中不存在指定附件。', ['status' => 404]); }
            if (!current_user_can('edit_post', $id)) { return new WP_Error('mmp_attachment_forbidden', '不能修改所选附件。', ['status' => 403]); }
            $before[$id] = wp_get_object_terms($id, self::TAX, ['fields' => 'ids']);
            if (is_wp_error($before[$id])) { return $before[$id]; }
        }
        foreach ($ids as $id) {
            $result = wp_set_object_terms($id, $folder ? [$folder] : [], self::TAX, false);
            if (is_wp_error($result)) {
                foreach ($before as $original_id => $terms) { wp_set_object_terms($original_id, array_map('intval', $terms), self::TAX, false); }
                return $result;
            }
        }
        return ['moved' => count($ids), 'attachment_ids' => $ids, 'folder_id' => $folder];
    }

    public static function product_images(int $id) {
        global $wpdb;
        if (!function_exists('wc_get_product') || get_post_type($id) !== 'product') { return new WP_Error('mmp_product_not_found', '当前店铺中不存在该商品。', ['status' => 404]); }
        if (!current_user_can('edit_post', $id)) { return new WP_Error('mmp_product_forbidden', '没有该商品的管理权限。', ['status' => 403]); }
        $product = wc_get_product($id);
        $ids = array_merge([$product->get_image_id()], $product->get_gallery_image_ids());
        $variants = $wpdb->get_col($wpdb->prepare("SELECT pm.meta_value FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID=pm.post_id WHERE p.post_parent=%d AND p.post_type='product_variation' AND p.post_status<>'trash' AND pm.meta_key='_thumbnail_id'", $id));
        return array_values(array_unique(array_filter(array_map('intval', array_merge($ids, $variants)))));
    }

    public static function filter_query(array $query, $folder, $product = 0): array {
        $folder = self::integer($folder, -1); $product = self::integer($product);
        if ($folder === PHP_INT_MIN || $product === PHP_INT_MIN) { $query['post__in'] = [0]; return $query; }
        if ($folder !== 0) {
            if ($folder > 0 && is_wp_error(self::term($folder))) { $query['post__in'] = [0]; return $query; }
            $rule = ['taxonomy' => self::TAX];
            if ($folder === -1) { $rule['operator'] = 'NOT EXISTS'; }
            else { $rule += ['field' => 'term_id', 'terms' => [$folder], 'include_children' => true]; }
            $old = $query['tax_query'] ?? [];
            $query['tax_query'] = $old ? ['relation' => 'AND', $old, $rule] : [$rule];
        }
        if ($product) {
            $ids = self::product_images($product);
            if (is_wp_error($ids)) { $query['post__in'] = [0]; return $query; }
            if (!empty($query['post__in'])) { $ids = array_intersect($ids, $query['post__in']); }
            $query['post__in'] = $ids ?: [0];
        }
        return $query;
    }

    public static function ajax_query(array $query): array {
        $raw = is_array($_REQUEST['query'] ?? null) ? $_REQUEST['query'] : [];
        return self::filter_query($query, $raw['mmp_folder'] ?? 0, $raw['mmp_product'] ?? 0);
    }

    public static function list_query($query): void {
        if (!is_admin() || !$query->is_main_query() || ($GLOBALS['pagenow'] ?? '') !== 'upload.php') { return; }
        $args = self::filter_query($query->query_vars, $_GET['mmp_folder'] ?? 0, $_GET['mmp_product'] ?? 0);
        foreach (['tax_query', 'post__in'] as $key) { if (isset($args[$key])) { $query->set($key, $args[$key]); } }
    }

    public static function rest_query(array $query, WP_REST_Request $request): array {
        if (!current_user_can('upload_files')) { return $query; }
        return self::filter_query($query, $request['mmp_folder'] ?? 0, $request['mmp_product'] ?? 0);
    }

    public static function routes(): void {
        $read = ['permission_callback' => [self::class, 'can_read']];
        $manage = ['permission_callback' => [self::class, 'can_manage']];
        $folder_args = ['name' => ['type' => 'string'], 'parent' => ['type' => 'integer', 'minimum' => 0]];
        register_rest_route(self::API, '/folders', [
            $read + ['methods' => 'GET', 'callback' => static fn() => self::folders()],
            $manage + ['methods' => 'POST', 'callback' => [self::class, 'save_folder'], 'args' => array_replace($folder_args, ['name' => ['type' => 'string', 'required' => true]])],
        ]);
        register_rest_route(self::API, '/folders/(?P<id>\d+)', [
            $manage + ['methods' => 'PATCH,PUT', 'callback' => [self::class, 'save_folder'], 'args' => $folder_args],
            $manage + ['methods' => 'DELETE', 'callback' => [self::class, 'delete_folder']],
        ]);
        register_rest_route(self::API, '/media/move', $read + ['methods' => 'POST', 'args' => [
            'attachment_ids' => ['type' => 'array', 'items' => ['type' => 'integer', 'minimum' => 1], 'minItems' => 1, 'maxItems' => 200, 'uniqueItems' => true, 'required' => true],
            'folder_id' => ['type' => 'integer', 'minimum' => 0, 'required' => true],
        ], 'callback' => static fn($r) => self::move($r['attachment_ids'], $r['folder_id'])]);
        register_rest_route(self::API, '/media', $read + ['methods' => 'GET', 'args' => [
            'folder_id' => ['type' => 'integer', 'minimum' => -1, 'default' => 0], 'product_id' => ['type' => 'integer', 'minimum' => 0, 'default' => 0],
            'per_page' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 40], 'page' => ['type' => 'integer', 'minimum' => 1, 'default' => 1], 'search' => ['type' => 'string'],
        ], 'callback' => [self::class, 'media_list']]);
        register_rest_route(self::API, '/products', $read + ['methods' => 'GET', 'args' => ['search' => ['type' => 'string'], 'page' => ['type' => 'integer', 'minimum' => 1, 'default' => 1]], 'callback' => [self::class, 'products']]);
        register_rest_field('attachment', 'media_folder', [
            'get_callback' => static fn($obj) => self::folder_id((int) $obj['id']),
            'update_callback' => static function ($value, $object) { $result = self::move([(int) $object->ID], (int) $value); return is_wp_error($result) ? $result : true; },
            'schema' => ['type' => 'integer', 'minimum' => 0, 'context' => ['edit']],
        ]);
    }

    public static function media_list(WP_REST_Request $request) {
        $folder = (int) $request['folder_id']; $product = (int) $request['product_id'];
        if ($folder > 0 && is_wp_error($error = self::term($folder))) { return $error; }
        if ($product && is_wp_error($error = self::product_images($product))) { return $error; }
        $native = new WP_REST_Request('GET', '/wp/v2/media');
        $controller = new \WP_REST_Attachments_Controller('attachment');
        $defaults = [];
        foreach ($controller->get_collection_params() as $key => $schema) { if (array_key_exists('default', $schema)) { $defaults[$key] = $schema['default']; } }
        $native->set_default_params($defaults);
        foreach (['per_page', 'page', 'search'] as $key) { if ($request[$key] !== null) { $native->set_param($key, $request[$key]); } }
        $native->set_param('mmp_folder', $folder); $native->set_param('mmp_product', $product);
        $response = $controller->get_items($native);
        if (is_wp_error($response)) { return $response; }
        $data = $response->get_data();
        foreach ($data as &$item) { $item['folder_id'] = self::folder_id((int) $item['id']); }
        $response->set_data($data);
        // Keep pagination on this endpoint so following links preserves folder_id fields.
        $headers = $response->get_headers();
        unset($headers['Link']);
        $response->set_headers($headers);
        $page = (int) $native['page']; $pages = (int) ($headers['X-WP-TotalPages'] ?? 0);
        $params = ['folder_id' => $folder, 'product_id' => $product, 'per_page' => (int) $native['per_page']];
        if ((string) $request['search'] !== '') { $params['search'] = (string) $request['search']; }
        $links = [];
        if ($page > 1) { $links[] = '<' . add_query_arg($params + ['page' => $page - 1], rest_url(self::API . '/media')) . '>; rel="prev"'; }
        if ($page < $pages) { $links[] = '<' . add_query_arg($params + ['page' => $page + 1], rest_url(self::API . '/media')) . '>; rel="next"'; }
        if ($links) { $response->header('Link', implode(', ', $links)); }
        return $response;
    }

    public static function products(WP_REST_Request $request) {
        if (!current_user_can('edit_products')) { return new WP_Error('mmp_product_forbidden', '需要商品管理权限。', ['status' => 403]); }
        $args = ['post_type' => 'product', 'post_status' => ['publish', 'draft', 'pending', 'private'], 'posts_per_page' => 20, 'paged' => (int) $request['page'], 's' => sanitize_text_field((string) $request['search']), 'orderby' => 'title', 'order' => 'ASC'];
        if (!current_user_can('edit_others_products')) { $args['author'] = get_current_user_id(); }
        $query = new \WP_Query($args); $data = [];
        foreach ($query->posts as $post) {
            if (current_user_can('edit_post', $post->ID)) { $data[] = ['id' => (int) $post->ID, 'name' => wp_specialchars_decode($post->post_title, ENT_QUOTES)]; }
        }
        $response = new WP_REST_Response($data);
        $response->header('X-WP-Total', (string) $query->found_posts);
        $response->header('X-WP-TotalPages', (string) $query->max_num_pages);
        return $response;
    }

    public static function upload_check(array $file): array {
        if (!isset($_REQUEST['mmp_folder'])) { return $file; }
        $id = self::integer($_REQUEST['mmp_folder']);
        if (!current_user_can('upload_files') || !wp_verify_nonce((string) ($_REQUEST['mmp_nonce'] ?? ''), 'mmp_upload_folder') || $id === PHP_INT_MIN || ($id && is_wp_error(self::term($id)))) {
            $file['error'] = '上传目录不合法或权限已失效，请刷新重试。';
        }
        return $file;
    }

    public static function uploaded(int $id): void {
        if (isset($_REQUEST['mmp_folder']) && current_user_can('edit_post', $id) && wp_verify_nonce((string) ($_REQUEST['mmp_nonce'] ?? ''), 'mmp_upload_folder')) {
            $folder = self::integer($_REQUEST['mmp_folder']);
            if ($folder > 0 && !is_wp_error(self::term($folder))) { wp_set_object_terms($id, [$folder], self::TAX, false); }
        }
    }

    public static function rest_upload_check($prepared, WP_REST_Request $request) {
        if ($request->has_param('media_folder')) {
            $folder = self::integer($request['media_folder']);
            if ($folder === PHP_INT_MIN) { return new WP_Error('mmp_invalid_folder', '上传目录不合法。', ['status' => 400]); }
            if ($folder && is_wp_error($error = self::term($folder))) { return $error; }
        }
        return $prepared;
    }

    public static function attachment_fields(array $fields, $post): array {
        if (!current_user_can('edit_post', $post->ID)) { return $fields; }
        $current = self::folder_id($post->ID);
        $html = '<select name="attachments[' . (int) $post->ID . '][mmp_folder]"><option value="0">未分类</option>';
        foreach (self::folders()['folders'] as $folder) { $html .= '<option value="' . $folder['id'] . '" ' . selected($current, $folder['id'], false) . '>' . esc_html(self::folder_path($folder['id'])) . '</option>'; }
        $fields['mmp_folder'] = ['label' => '文件夹', 'input' => 'html', 'html' => $html . '</select>'];
        return $fields;
    }

    public static function attachment_save(array $post, array $attachment): array {
        if (isset($attachment['mmp_folder'])) {
            $folder = self::integer($attachment['mmp_folder']);
            $result = self::move([(int) $post['ID']], $folder);
            if (is_wp_error($result)) { $post['errors']['mmp_folder']['errors'][] = $result->get_error_message(); }
        }
        return $post;
    }

    public static function assets(): void {
        if (!current_user_can('upload_files')) { return; }
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!did_action('wp_enqueue_media') && !in_array($screen->base ?? '', ['upload', 'media', 'post'], true)) { return; }
        if (!did_action('wp_enqueue_media')) { wp_enqueue_media(); return; }
        wp_enqueue_script('mmp-media-manager', plugins_url('assets/media-manager.js', MMP_FILE), ['jquery', 'media-views'], MMP_VERSION . '.' . filemtime(dirname(MMP_FILE) . '/assets/media-manager.js'), true);
        wp_enqueue_style('mmp-media-manager', plugins_url('assets/media-manager.css', MMP_FILE), ['media-views'], MMP_VERSION . '.' . filemtime(dirname(MMP_FILE) . '/assets/media-manager.css'));
        wp_localize_script('mmp-media-manager', 'mmpMediaManager', self::folders() + [
            'api' => rest_url(self::API . '/'), 'nonce' => wp_create_nonce('wp_rest'), 'upload_nonce' => wp_create_nonce('mmp_upload_folder'),
            'current' => self::integer($_GET['mmp_folder'] ?? 0, -1), 'product' => self::integer($_GET['mmp_product'] ?? 0),
            'can_products' => current_user_can('edit_products'), 'site_name' => get_bloginfo('name'),
        ]);
    }
}
