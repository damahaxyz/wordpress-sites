<?php
namespace MutisiteShop\MediaManager;

use RuntimeException;
use WP_Error;

final class Shared_Storage {
    private static function root(): string {
        return WP_CONTENT_DIR . '/.mmp-shared-media';
    }

    public static function valid_hash($hash): bool {
        return is_string($hash) && preg_match('/^[0-9a-f]{64}$/D', $hash);
    }

    public static function original_path(string $hash): string {
        return self::root() . '/' . substr($hash, 0, 2) . '/original-' . $hash;
    }

    public static function rendition_path(string $hash): string {
        return self::root() . '/' . substr($hash, 0, 2) . '/image-' . $hash;
    }

    public static function store_original(string $source, string $original, string $hash): bool {
        if (is_file($original)) {
            return false;
        }
        $temporary = tempnam(dirname($original), '.incoming-');
        if ($temporary === false) {
            throw new RuntimeException('Cannot stage original.');
        }
        try {
            if (!copy($source, $temporary) || hash_file('sha256', $temporary) !== $hash
                || !chmod($temporary, 0444) || !rename($temporary, $original)) {
                throw new RuntimeException('Cannot publish verified original.');
            }
            return true;
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }

    public static function lock(int $mode) {
        $root = self::root();
        if (!wp_mkdir_p($root) || !($handle = @fopen($root . '/.storage-lock', 'c'))) {
            return false;
        }
        if (!flock($handle, $mode)) {
            fclose($handle);
            return false;
        }
        return $handle;
    }

    public static function hashes(): array {
        $hashes = [];
        foreach (glob(self::root() . '/[0-9a-f][0-9a-f]/original-*', GLOB_NOSORT) ?: [] as $path) {
            $hash = substr(basename($path), strlen('original-'));
            if (self::valid_hash($hash) && $path === self::original_path($hash) && is_file($path) && !is_link($path)) {
                $hashes[] = $hash;
            }
        }
        sort($hashes, SORT_STRING);
        return $hashes;
    }

    public static function references(array $hashes): array|WP_Error {
        if (!$hashes) {
            return [];
        }
        global $wpdb;
        $references = [];
        $values = implode(', ', array_fill(0, count($hashes), '%s'));
        // The storage directory is shared by the entire WordPress installation.
        foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $site_id) {
            switch_to_blog((int) $site_id);
            try {
                $found = $wpdb->get_col($wpdb->prepare(
                    "SELECT DISTINCT meta.meta_value FROM {$wpdb->postmeta} AS meta
                     INNER JOIN {$wpdb->posts} AS post ON post.ID = meta.post_id
                     WHERE post.post_type = 'attachment' AND meta.meta_key IN (%s, %s) AND meta.meta_value IN ({$values})",
                    Shared_Media::HASH_META, Shared_Media::LEGACY_HASH_META, ...$hashes
                ));
                if ($wpdb->last_error !== '') {
                    return new WP_Error('mmp_shared_references', '无法确认店铺引用，请检查数据库后重试。', ['status' => 500]);
                }
                foreach ($found as $hash) {
                    $references[$hash][] = (int) $site_id;
                }
            } finally {
                restore_current_blog();
            }
        }
        return $references;
    }

    public static function record_rendition(string $original, string $master): void {
        $directory = $original . '.renditions';
        $relation = $directory . '/' . basename($master);
        if (!wp_mkdir_p($directory) || (!is_file($relation) && !@link($master, $relation) && !is_file($relation))) {
            throw new RuntimeException('Cannot record rendition.');
        }
    }

    public static function delete_unused(string $hash): bool|WP_Error {
        if (!self::valid_hash($hash)) {
            return new WP_Error('mmp_shared_hash', 'SHA-256 格式无效。', ['status' => 400]);
        }
        $lock = self::lock(LOCK_EX);
        if (!$lock) {
            return self::delete_error();
        }
        try {
            $references = self::references([$hash]);
            if (is_wp_error($references)) {
                return $references;
            }
            $original = self::original_path($hash);
            clearstatcache(true, $original);
            $stat = is_file($original) && !is_link($original) ? stat($original) : false;
            if (!$stat) {
                return new WP_Error('mmp_shared_missing', '找不到共享原图。', ['status' => 404]);
            }
            if (!empty($references[$hash]) || $stat['nlink'] !== 1) {
                return new WP_Error('mmp_shared_in_use', '图片仍被引用。请先在引用店铺解除使用并删除该店附件。', ['status' => 409]);
            }
            if (!self::delete_renditions($original . '.renditions') || !@unlink($original)) {
                return self::delete_error();
            }
            return true;
        } finally {
            fclose($lock);
        }
    }

    private static function delete_renditions(string $directory): bool {
        if (!is_dir($directory)) {
            return true;
        }
        foreach (new \FilesystemIterator($directory) as $relation) {
            $hash = substr($relation->getFilename(), strlen('image-'));
            if (!$relation->isFile() || $relation->isLink() || !self::valid_hash($hash)
                || $relation->getFilename() !== 'image-' . $hash) {
                return false;
            }
            $master = self::rendition_path($hash);
            clearstatcache(true, $master);
            if (is_file($master)) {
                $stat = stat($master);
                $linked = stat($relation->getPathname());
                if (!$stat || !$linked || is_link($master)
                    || $stat['dev'] !== $linked['dev'] || $stat['ino'] !== $linked['ino']) {
                    return false;
                }
                // A count of two means only the private master and this relation remain.
                if ($stat['nlink'] === 2 && !@unlink($master)) {
                    return false;
                }
            }
            if (!@unlink($relation->getPathname())) {
                return false;
            }
        }
        return @rmdir($directory);
    }

    private static function delete_error(): WP_Error {
        return new WP_Error('mmp_shared_delete', '共享文件未能完全清理。请检查存储权限后重试。', ['status' => 500]);
    }
}
