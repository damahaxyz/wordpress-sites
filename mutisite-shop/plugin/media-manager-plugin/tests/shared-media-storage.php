<?php
use MutisiteShop\MediaManager\Shared_Storage;

if (wp_get_environment_type() !== 'local' || home_url() !== 'http://www.brandx.local') {
    WP_CLI::error('Local store A only.');
}

$contents = [random_bytes(32), random_bytes(32), random_bytes(32)];
$hashes = array_map(static fn($bytes) => hash('sha256', $bytes), $contents);
$paths = [
    Shared_Storage::original_path($hashes[0]),
    Shared_Storage::original_path($hashes[1]),
    Shared_Storage::rendition_path($hashes[2]),
];
$created = [];
try {
    foreach ($paths as $index => $path) {
        wp_mkdir_p(dirname($path));
        $file = fopen($path, 'x');
        if (!$file) {
            throw new RuntimeException('Cannot create fixture.');
        }
        $created[] = $path;
        fwrite($file, $contents[$index]);
        fclose($file);
    }
    Shared_Storage::record_rendition($paths[0], $paths[2]);
    Shared_Storage::record_rendition($paths[1], $paths[2]);
    if (Shared_Storage::delete_unused($hashes[0]) !== true || is_file($paths[0])
        || !is_file($paths[1]) || !is_file($paths[2])) {
        throw new RuntimeException('A rendition used by a second original must survive.');
    }
    if (Shared_Storage::delete_unused($hashes[1]) !== true || is_file($paths[1]) || is_file($paths[2])) {
        throw new RuntimeException('The rendition must be removed with its last original.');
    }
    WP_CLI::success('A shared rendition survives the first deletion and is removed with the final original.');
} finally {
    foreach (array_slice($paths, 0, 2) as $path) {
        if (in_array($path, $created, true)) {
            @unlink($path . '.renditions/' . basename($paths[2]));
            @rmdir($path . '.renditions');
        }
    }
    foreach ($created as $path) {
        if (is_file($path)) {
            unlink($path);
        }
    }
}
