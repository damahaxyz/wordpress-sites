<?php
namespace MutisiteShop\MediaManager;

use RuntimeException;
use WP_CLI;

final class Legacy_Index {
    private const MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    public static function run(array $args, array $options): void {
        global $wpdb;
        $environment = wp_get_environment_type();
        $site = home_url();
        if (get_current_blog_id() !== 1 || !in_array([$environment, $site], [
            ['local', 'http://www.brandx.local'], ['production', 'https://www.courtvoro.com'],
        ], true)) {
            WP_CLI::error('Select store A in the local or production network.');
        }
        $mode = $args[0];
        if ($mode === 'inventory') {
            $inventory = $wpdb->get_row(
                "SELECT COUNT(*) AS total, COALESCE(MAX(ID), 0) AS high_water
                 FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_status = 'inherit' AND post_mime_type LIKE 'image/%'",
                ARRAY_A
            );
            if ($wpdb->last_error !== '' || !$inventory) {
                WP_CLI::error('Unable to read the attachment inventory.');
            }
            WP_CLI::line(wp_json_encode(['site' => $site, 'total' => (int) $inventory['total'], 'high_water' => (int) $inventory['high_water']]));
            return;
        }

        $after = self::cursor($options['after'] ?? '0', 0, PHP_INT_MAX);
        $through = self::cursor($options['through'] ?? '', 1, PHP_INT_MAX);
        $limit = self::cursor($options['limit'] ?? '500', 1, 1000);
        if ($after > $through || !in_array($mode, ['scan', 'apply', 'verify'], true)) {
            WP_CLI::error('Invalid mode or attachment range.');
        }
        $ids = array_map('intval', $wpdb->get_col($wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts}
             WHERE post_type = 'attachment' AND post_status = 'inherit' AND post_mime_type LIKE 'image/%%'
             AND ID > %d AND ID <= %d ORDER BY ID ASC LIMIT %d",
            $after, $through, $limit
        )));
        if ($wpdb->last_error !== '') {
            WP_CLI::error('Unable to read attachments in this batch.');
        }
        _prime_post_caches($ids, false, true);
        $upload_root = realpath(wp_get_upload_dir()['basedir']);
        if (!$upload_root) {
            WP_CLI::error('Unable to locate store A uploads.');
        }
        $storage_lock = $mode === 'apply' ? Shared_Storage::lock(LOCK_SH) : null;
        if ($mode === 'apply' && !$storage_lock) {
            WP_CLI::error('Unable to lock shared storage.');
        }
        $entries = [];
        $counts = [];
        try {
            foreach ($ids as $id) {
                $entry = self::process($id, $upload_root, $mode);
                $entries[] = $entry;
                $status = $entry['status'];
                $counts[$status] = ($counts[$status] ?? 0) + 1;
            }
        } finally {
            if ($storage_lock) {
                fclose($storage_lock);
            }
        }
        WP_CLI::line(wp_json_encode([
            'site' => $site, 'mode' => $mode, 'after' => $after, 'through' => $through,
            'last_id' => $ids ? end($ids) : $after, 'processed' => count($ids), 'counts' => $counts, 'entries' => $entries,
        ], JSON_UNESCAPED_SLASHES));
    }

    private static function cursor($value, int $min, int $max): int {
        $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        if ($number === false) {
            WP_CLI::error('Pass an explicit --through ID, a valid --after cursor and a limit from 1 to 1000.');
        }
        return $number;
    }

    private static function process(int $id, string $upload_root, string $mode): array {
        $base = ['id' => $id];
        $file = wp_get_original_image_path($id, true);
        $source = $file ? realpath($file) : false;
        if (!$source || !str_starts_with($source, $upload_root . DIRECTORY_SEPARATOR) || !is_file($source) || !is_readable($source)) {
            return $base + ['status' => 'missing_or_external'];
        }
        if (!in_array(wp_get_image_mime($source), self::MIMES, true)) {
            return $base + ['status' => 'unsupported'];
        }
        $hash = hash_file('sha256', $source);
        if (!$hash) {
            return $base + ['status' => 'error', 'error' => 'Cannot read original bytes.'];
        }
        $base += [
            'sha256' => $hash, 'bytes' => filesize($source), 'url' => wp_get_attachment_url($id),
            'media_state' => hash('sha256', serialize([
                get_attached_file($id, true), wp_get_attachment_metadata($id, true), get_post_meta($id, '_wp_attachment_image_alt', true),
            ])),
        ];
        if ($mode === 'scan') {
            return $base + ['status' => 'ready'];
        }
        $original = Shared_Storage::original_path($hash);
        $managed = get_post_meta($id, Shared_Media::HASH_META, true);
        if ($mode === 'verify') {
            if ($managed === $hash || get_post_meta($id, Shared_Media::LEGACY_HASH_META, true) === $hash) {
                if (is_file($original) && hash_file('sha256', $original) === $hash) {
                    return $base + ['status' => 'verified'];
                }
            }
            return $base + ['status' => 'error', 'error' => 'Shared original or attachment index does not match.'];
        }

        if ($managed && $managed !== $hash) {
            return $base + ['status' => 'error', 'error' => 'Managed attachment has a different original hash.'];
        }
        $shard = dirname($original);
        if (!wp_mkdir_p($shard) || !($lock = @fopen($shard . '/.lock', 'c'))) {
            return $base + ['status' => 'error', 'error' => 'Cannot open the original lock.'];
        }
        try {
            if (!flock($lock, LOCK_EX)) {
                throw new RuntimeException('Cannot acquire the original lock.');
            }
            $copied = Shared_Storage::store_original($source, $original, $hash);
            if (!$copied && hash_file('sha256', $original) !== $hash) {
                throw new RuntimeException('Existing shared original failed its hash check.');
            }
            if ($managed === $hash) {
                return $base + ['status' => 'already_shared', 'copied' => $copied];
            }
            clean_post_cache($id);
            $current_file = wp_get_original_image_path($id, true);
            if (!$current_file || realpath($current_file) !== $source || get_post($id)?->post_status !== 'inherit') {
                throw new RuntimeException('Attachment changed while it was being indexed.');
            }
            $previous = get_post_meta($id, Shared_Media::LEGACY_HASH_META, true);
            if ($previous !== $hash && !update_post_meta($id, Shared_Media::LEGACY_HASH_META, $hash)) {
                throw new RuntimeException('Cannot save the existing attachment index.');
            }
            return $base + ['status' => $previous === $hash ? 'already_indexed' : 'indexed', 'copied' => $copied];
        } catch (RuntimeException $error) {
            return $base + ['status' => 'error', 'error' => $error->getMessage()];
        } finally {
            fclose($lock);
        }
    }
}
