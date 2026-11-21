<?php
namespace MutisiteShop\MediaManager;

use RuntimeException;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

final class Shared_Media {
    public const HASH_META = '_mmp_shared_hash';
    public const LEGACY_HASH_META = '_mmp_legacy_hash';
    private const FORMATS = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
    private const FILENAME_PATTERN = '^[a-z0-9][a-z0-9_-]{0,119}\.(jpg|jpeg|png|webp)$';
    private const HASH_PATTERN = '^[0-9a-f]{64}$';
    private const LOOKUP_LIMIT = 200;

    public static function boot(): void {
        if (!is_multisite()) {
            return;
        }
        add_action('rest_api_init', [self::class, 'routes']);
        add_action('delete_attachment', [self::class, 'record_legacy_renditions'], 10, 2);
        add_filter('wp_save_image_editor_file', [self::class, 'protect_shared_image'], 10, 5);
        add_filter('update_attached_file', [self::class, 'invalidate_legacy_path'], 99, 2);
        add_filter('wp_update_attachment_metadata', [self::class, 'verify_legacy_source'], 99, 2);
    }

    public static function routes(): void {
        $permissions = ['permission_callback' => [Library::class, 'can_read']];
        $hash_arg = ['type' => 'string', 'pattern' => self::HASH_PATTERN];
        register_rest_route(Library::API, '/shared-media', [
            $permissions + [
                'methods' => 'GET',
                'callback' => [self::class, 'lookup'],
                'args' => ['sha256' => $hash_arg + ['required' => true]],
            ],
            $permissions + [
                'methods' => 'POST',
                'callback' => [self::class, 'import'],
                'args' => [
                    'filename' => [
                        'type' => 'string', 'required' => true,
                        'pattern' => self::FILENAME_PATTERN,
                    ],
                    'sha256' => $hash_arg,
                    'media_folder' => ['type' => 'integer', 'minimum' => 0],
                    'alt_text' => ['type' => 'string', 'sanitize_callback' => 'sanitize_text_field'],
                ],
            ],
        ]);
        register_rest_route(Library::API, '/shared-media/lookup', $permissions + [
            'methods' => 'POST',
            'callback' => [self::class, 'lookup_batch'],
            'args' => ['sha256s' => [
                'type' => 'array', 'required' => true, 'items' => $hash_arg,
                'minItems' => 1, 'maxItems' => self::LOOKUP_LIMIT,
            ]],
        ]);
    }

    public static function lookup(WP_REST_Request $request) {
        $hash = $request['sha256'];
        if (!preg_match('/' . self::HASH_PATTERN . '/D', $hash)) {
            return new WP_Error('mmp_shared_input', 'SHA-256 格式无效。', ['status' => 400]);
        }
        return rest_ensure_response(self::lookup_result($hash, self::find_attachment($hash), current_user_can('manage_network')));
    }

    public static function lookup_batch(WP_REST_Request $request) {
        $hashes = array_unique($request['sha256s']);
        foreach ($hashes as $hash) {
            if (!preg_match('/' . self::HASH_PATTERN . '/D', $hash)) {
                return new WP_Error('mmp_shared_input', 'SHA-256 格式无效。', ['status' => 400]);
            }
        }

        $ids = self::find_attachments($hashes);
        $folders = [];
        if ($ids) {
            $terms = wp_get_object_terms(array_values($ids), Library::TAX, ['fields' => 'all_with_object_id']);
            if (is_wp_error($terms)) {
                return self::storage_error();
            }
            foreach ($terms as $term) {
                $folders[$term->object_id] ??= (int) $term->term_id;
            }
        }

        $results = [];
        $can_check_shared = current_user_can('manage_network');
        foreach ($hashes as $hash) {
            $id = $ids[$hash] ?? 0;
            $result = self::lookup_result($hash, $id, $can_check_shared, $folders[$id] ?? 0);
            $results[] = is_wp_error($result) ? [
                'sha256' => $hash,
                'error' => [
                    'code' => $result->get_error_code(),
                    'message' => $result->get_error_message(),
                    'status' => $result->get_error_data()['status'],
                ],
            ] : $result;
        }
        return rest_ensure_response(['site_id' => get_current_blog_id(), 'results' => $results]);
    }

    private static function lookup_result(string $hash, int $id, bool $can_check_shared, ?int $folder = null): array|WP_Error {
        $attachment = null;
        if ($id) {
            if (!current_user_can('edit_post', $id)) {
                return self::attachment_forbidden();
            }
            $file = get_attached_file($id, true);
            if (!$file || !is_file($file)) {
                return self::storage_error();
            }
            $attachment = self::attachment_data($id, $hash, $folder);
        }
        return [
            'site_id' => get_current_blog_id(),
            'sha256' => $hash,
            'exists' => $id !== 0,
            'attachment' => $attachment,
            'shared_original_exists' => $can_check_shared ? is_file(Shared_Storage::original_path($hash)) : null,
        ];
    }

    private static function find_attachment(string $hash, bool $include_pending = false): int {
        return self::find_attachments([$hash], $include_pending)[$hash] ?? 0;
    }

    private static function find_attachments(array $hashes, bool $include_pending = false): array {
        $attachments = get_posts([
            'post_type' => 'attachment',
            'post_status' => $include_pending ? ['inherit', 'auto-draft'] : 'inherit',
            'posts_per_page' => -1, 'orderby' => 'ID', 'order' => 'DESC',
            'update_post_term_cache' => false,
            'meta_query' => [[
                'key' => [self::HASH_META, self::LEGACY_HASH_META], 'compare_key' => 'IN',
                'value' => array_values($hashes), 'compare' => 'IN',
            ]],
        ]);
        $requested = array_fill_keys($hashes, true);
        $managed = [];
        $legacy = [];
        foreach ($attachments as $attachment) {
            $hash = get_post_meta($attachment->ID, self::HASH_META, true);
            if (is_string($hash) && isset($requested[$hash])) {
                $managed[$hash] ??= (int) $attachment->ID;
            }
            $hash = get_post_meta($attachment->ID, self::LEGACY_HASH_META, true);
            if ($attachment->post_status === 'inherit' && is_string($hash) && isset($requested[$hash])) {
                $legacy[$hash] = (int) $attachment->ID;
            }
        }
        return $managed + $legacy;
    }

    public static function import(WP_REST_Request $request) {
        $filename = $request['filename'];
        $upload = $request->get_file_params()['file'] ?? null;
        $hash = $request['sha256'];
        if (!preg_match('/' . self::FILENAME_PATTERN . '/D', $filename)
            || ($hash !== null && !preg_match('/' . self::HASH_PATTERN . '/D', $hash))) {
            return new WP_Error('mmp_shared_input', '文件名或 SHA-256 格式无效。', ['status' => 400]);
        }
        if (($upload === null) === ($hash === null)) {
            return new WP_Error('mmp_shared_source', '请提供上传文件或已登记原图的 SHA-256。', ['status' => 400]);
        }
        if ($upload === null && !current_user_can('manage_network')) {
            return new WP_Error('mmp_shared_forbidden', '按哈希引用其他店铺上传的原图需要网络管理权限。', ['status' => 403]);
        }

        $folder = (int) $request['media_folder'];
        if ($folder && is_wp_error($term = Library::term($folder))) {
            return $term;
        }
        $mime = self::FORMATS[pathinfo($filename, PATHINFO_EXTENSION)];
        $source = null;
        if ($upload !== null) {
            $source = $upload['tmp_name'] ?? null;
            if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
                || !is_string($source) || !is_uploaded_file($source)) {
                return new WP_Error('mmp_shared_upload', '未收到有效的上传文件。', ['status' => 400]);
            }
            if (filesize($source) > wp_max_upload_size()) {
                return new WP_Error('mmp_shared_upload_size', '图片超过当前店铺的上传限制。', ['status' => 413]);
            }
            $hash = hash_file('sha256', $source);
            if ($hash === false) {
                return self::storage_error();
            }
        }

        // The network lock covers the lookup and publication of a site attachment.
        $storage_lock = Shared_Storage::lock(LOCK_SH);
        if (!$storage_lock) {
            return self::storage_error();
        }
        $original = Shared_Storage::original_path($hash);
        $shard = dirname($original);
        if (!wp_mkdir_p($shard) || !($lock = @fopen($shard . '/.lock', 'c'))) {
            fclose($storage_lock);
            return self::storage_error();
        }
        try {
            if (!flock($lock, LOCK_EX)) {
                return self::storage_error();
            }
            if ($source === null && !is_file($original)) {
                return new WP_Error('mmp_shared_missing', '找不到该原图，请先上传文件。', ['status' => 404]);
            }
            $type = wp_check_filetype_and_ext($source ?? $original, $filename);
            if ($type['type'] !== $mime || wp_get_image_mime($source ?? $original) !== $mime) {
                return new WP_Error('mmp_shared_type', '图片内容、文件扩展名或当前店铺允许的格式不匹配。', ['status' => 415]);
            }

            $id = self::find_attachment($hash, true);
            if ($id) {
                if (!current_user_can('edit_post', $id)) {
                    return self::attachment_forbidden();
                }
                if (get_post_status($id) !== 'auto-draft') {
                    $file = get_attached_file($id, true);
                    if (!$file || !is_file($file)) {
                        return self::storage_error();
                    }
                    if (wp_basename($file) !== $filename) {
                        return new WP_Error('mmp_shared_filename_conflict', '该原图已使用其他文件名，现有 URL 已保留。', ['status' => 409]);
                    }
                    return self::response($id, $hash, false);
                }
                // A killed import can leave a draft, which has never been returned to a client.
                self::discard($id);
            }

            if ($source !== null) {
                Shared_Storage::store_original($source, $original, $hash);
            }
            return self::create_attachment($original, $hash, $filename, $mime, $folder, $request['alt_text']);
        } catch (RuntimeException $error) {
            return self::storage_error();
        } finally {
            fclose($lock);
            fclose($storage_lock);
        }
    }

    private static function directory(int $id): string {
        return wp_get_upload_dir()['basedir'] . '/product-media/' . $id;
    }

    private static function create_attachment(string $original, string $hash, string $filename, string $mime, int $folder, ?string $alt) {
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $id = wp_insert_attachment([
            'post_title' => pathinfo($filename, PATHINFO_FILENAME),
            'post_mime_type' => $mime,
            'post_status' => 'auto-draft',
            'meta_input' => [self::HASH_META => $hash],
        ], false, 0, true);
        if (is_wp_error($id)) {
            return $id;
        }
        $id = (int) $id;
        $completed = false;
        try {
            $directory = self::directory($id);
            $path = $directory . '/' . $filename;
            if (!wp_mkdir_p($directory) || !copy($original, $path) || !chmod($path, 0644)
                || !update_attached_file($id, $path)) {
                throw new RuntimeException('Cannot create attachment file.');
            }
            $metadata = self::generate_sizes($id, $path);
            $files = array_column($metadata['sizes'], 'file');
            $files[] = $filename;
            if (isset($metadata['original_image'])) {
                $files[] = $metadata['original_image'];
            }
            foreach (array_unique($files) as $file) {
                self::share_file($directory . '/' . $file, $original);
            }
            wp_update_attachment_metadata($id, $metadata);
            if ($folder) {
                $result = Library::move([$id], $folder);
                if (is_wp_error($result)) {
                    return $result;
                }
            }
            if ($alt !== null) {
                update_post_meta($id, '_wp_attachment_image_alt', wp_slash($alt));
            }
            $result = wp_update_post([
                'ID' => $id, 'post_status' => 'inherit', 'guid' => wp_get_attachment_url($id),
            ], true);
            if (is_wp_error($result)) {
                return $result;
            }
            $completed = true;
            clean_dirsize_cache($path);
            return self::response($id, $hash, true);
        } finally {
            if (!$completed) {
                self::discard($id);
            }
        }
    }

    private static function generate_sizes(int $id, string $path): array {
        $keep_size = static fn($threshold, $dimensions, $file, $attachment) => $attachment === $id ? false : $threshold;
        $keep_format = static fn($formats, $file) => $file === $path ? [] : $formats;
        add_filter('big_image_size_threshold', $keep_size, PHP_INT_MAX, 4);
        add_filter('image_editor_output_format', $keep_format, PHP_INT_MAX, 2);
        try {
            $metadata = wp_generate_attachment_metadata($id, $path);
        } finally {
            remove_filter('big_image_size_threshold', $keep_size, PHP_INT_MAX);
            remove_filter('image_editor_output_format', $keep_format, PHP_INT_MAX);
        }
        if (empty($metadata['file'])) {
            throw new RuntimeException('Cannot read image metadata.');
        }
        $full = get_attached_file($id, true);
        if ($full !== $path) {
            // Core may create an EXIF-rotated full image. Keep the public alias and retain the raw original.
            $raw = dirname($path) . '/original-' . wp_basename($path);
            if (!rename($path, $raw) || !rename($full, $path) || !update_attached_file($id, $path)) {
                throw new RuntimeException('Cannot restore the public filename.');
            }
            $metadata['file'] = _wp_relative_upload_path($path);
            $metadata['original_image'] = wp_basename($raw);
        }
        $metadata['sizes'] ??= [];
        return $metadata;
    }

    private static function share_file(string $file, string $original): void {
        $hash = hash_file('sha256', $file);
        if ($hash === false) {
            throw new RuntimeException('Cannot read attachment file.');
        }
        if (str_ends_with($original, $hash)) {
            $master = $original;
        } else {
            $master = Shared_Storage::rendition_path($hash);
            // Concurrent imports can race here. link() publishes exactly one immutable master.
            if (!wp_mkdir_p(dirname($master)) || !chmod($file, 0444)
                || (!is_file($master) && !@link($file, $master) && !is_file($master))) {
                throw new RuntimeException('Cannot publish shared rendition.');
            }
            Shared_Storage::record_rendition($original, $master);
        }
        $master_stat = stat($master);
        $file_stat = stat($file);
        if ($master_stat && $file_stat
            && $master_stat['dev'] === $file_stat['dev'] && $master_stat['ino'] === $file_stat['ino']) {
            return;
        }
        $temporary = $file . '.mmp-link';
        if (!@link($master, $temporary)) {
            throw new RuntimeException('Cannot create image hard link.');
        }
        if (!rename($temporary, $file)) {
            unlink($temporary);
            throw new RuntimeException('Cannot install image hard link.');
        }
        clearstatcache(true, $file);
    }

    public static function record_legacy_renditions(int $id, \WP_Post $attachment): void {
        $hash = get_post_meta($id, self::HASH_META, true);
        if ($attachment->post_status === 'auto-draft' || !Shared_Storage::valid_hash($hash)) {
            return;
        }
        $lock = Shared_Storage::lock(LOCK_SH);
        if (!$lock) {
            return;
        }
        try {
            $original = Shared_Storage::original_path($hash);
            if (!is_file($original)) {
                return;
            }
            foreach (glob(self::directory($id) . '/*') ?: [] as $file) {
                if (!is_file($file) || is_link($file)) {
                    continue;
                }
                $digest = hash_file('sha256', $file);
                if ($digest && $digest !== $hash && is_file($master = Shared_Storage::rendition_path($digest))) {
                    Shared_Storage::record_rendition($original, $master);
                }
            }
        } catch (RuntimeException $error) {
            error_log('[media-manager-plugin] Unable to record renditions for attachment ' . $id);
        } finally {
            fclose($lock);
        }
    }

    private static function discard(int $id): void {
        wp_delete_attachment($id, true);
        $directory = self::directory($id);
        if (is_dir($directory)) {
            foreach (new \FilesystemIterator($directory) as $entry) {
                if ($entry->isFile() || $entry->isLink()) {
                    unlink($entry->getPathname());
                }
            }
            rmdir($directory);
        }
    }

    private static function attachment_data(int $id, string $hash, ?int $folder = null): array {
        return [
            'id' => $id,
            'site_id' => get_current_blog_id(),
            'filename' => wp_basename(get_attached_file($id, true)),
            'source_url' => wp_get_attachment_url($id),
            'sha256' => $hash,
            'folder_id' => $folder ?? Library::folder_id($id),
            'alt_text' => (string) get_post_meta($id, '_wp_attachment_image_alt', true),
        ];
    }

    private static function response(int $id, string $hash, bool $created): WP_REST_Response {
        return new WP_REST_Response(self::attachment_data($id, $hash) + ['created' => $created], $created ? 201 : 200);
    }

    private static function attachment_forbidden(): WP_Error {
        return new WP_Error('mmp_shared_attachment_forbidden', '没有编辑当前店铺该附件的权限。', ['status' => 403]);
    }

    private static function storage_error(): WP_Error {
        return new WP_Error('mmp_shared_storage', '无法保存共享图片。请检查存储权限与硬链接支持。', ['status' => 500]);
    }

    public static function protect_shared_image($result, $filename, $editor, $mime, $id) {
        if (get_post_meta($id, self::HASH_META, true)) {
            return new WP_Error('mmp_shared_read_only', '共享图片文件为只读。请上传修改后的图片作为新附件。');
        }
        return $result;
    }

    public static function invalidate_legacy_path($file, int $id) {
        if (get_post_meta($id, self::LEGACY_HASH_META, true) && $file !== get_attached_file($id, true)) {
            delete_post_meta($id, self::LEGACY_HASH_META);
        }
        return $file;
    }

    public static function verify_legacy_source($metadata, int $id) {
        $hash = get_post_meta($id, self::LEGACY_HASH_META, true);
        if ($hash) {
            $file = get_attached_file($id, true);
            if ($file && !empty($metadata['original_image'])) {
                $file = dirname($file) . '/' . wp_basename($metadata['original_image']);
            }
            if (!$file || !is_readable($file) || hash_file('sha256', $file) !== $hash) {
                delete_post_meta($id, self::LEGACY_HASH_META);
            }
        }
        return $metadata;
    }
}
