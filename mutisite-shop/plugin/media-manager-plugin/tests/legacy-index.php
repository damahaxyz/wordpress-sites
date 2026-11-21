<?php
use MutisiteShop\MediaManager\Legacy_Index;
use MutisiteShop\MediaManager\Shared_Media;
use MutisiteShop\MediaManager\Shared_Storage;

if (wp_get_environment_type() !== 'local' || home_url() !== 'http://www.brandx.local') {
    WP_CLI::error('Local store A only.');
}
require_once ABSPATH . 'wp-admin/includes/image.php';
$admin = get_user_by('login', 'network_admin');
wp_set_current_user($admin->ID);

$assert = static function ($condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};
$request = static function ($method, $path, array $params) {
    $request = new WP_REST_Request($method, '/media-manager/v1/shared-media' . $path);
    foreach ($params as $key => $value) {
        $request->set_param($key, $value);
    }
    return rest_do_request($request);
};
$image = imagecreatetruecolor(420, 420);
imagefill($image, 0, 0, imagecolorallocate($image, random_int(0, 255), random_int(0, 255), random_int(0, 255)));
ob_start();
imagepng($image);
$bytes = ob_get_clean();
$hash = hash('sha256', $bytes);
$upload = wp_upload_bits('legacy-test-' . substr($hash, 0, 16) . '.png', null, $bytes);
$id = wp_insert_attachment(['post_title' => 'Legacy migration test', 'post_mime_type' => 'image/png', 'post_status' => 'inherit'], $upload['file'], 0, true);
$assert(is_int($id) && $id > 0, 'Legacy attachment fixture could not be created.');
$other = 0;
try {
    wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $upload['file']));
    $metadata = wp_get_attachment_metadata($id, true);
    $url = wp_get_attachment_url($id);
    $range = ['after' => (string) ($id - 1), 'through' => (string) $id, 'limit' => '1'];
    Legacy_Index::run(['scan'], $range);
    Legacy_Index::run(['apply'], $range);
    Legacy_Index::run(['apply'], $range);
    Legacy_Index::run(['verify'], $range);
    $assert(get_post_meta($id, Shared_Media::LEGACY_HASH_META, true) === $hash, 'Legacy hash was not indexed.');
    $assert(wp_get_attachment_url($id) === $url && wp_get_attachment_metadata($id, true) === $metadata, 'Existing URL or metadata changed.');
    $assert(apply_filters('wp_save_image_editor_file', null, $upload['file'], null, 'image/png', $id) === null, 'Indexed legacy images must remain editable.');
    $match = $request('POST', '/lookup', ['sha256s' => [$hash]]);
    $assert($match->get_status() === 200 && $match->get_data()['results'][0]['attachment']['id'] === $id, 'Batch lookup did not return the existing A attachment.');
    $assert(is_wp_error(Shared_Storage::delete_unused($hash)), 'An indexed legacy attachment must block shared deletion.');
    switch_to_blog(2);
    try {
        $registered = $request('POST', '', ['sha256' => $hash, 'filename' => 'legacy-reuse-' . substr($hash, 0, 16) . '.png']);
        $assert($registered->get_status() === 201, 'B could not register the migrated source.');
        $other = $registered->get_data()['id'];
        $assert(hash_file('sha256', get_attached_file($other, true)) === $hash, 'B received incorrect image bytes.');
    } finally {
        if ($other) {
            wp_delete_attachment($other, true);
        }
        restore_current_blog();
    }
    update_attached_file($id, $upload['file'] . '.replaced');
    $assert(get_post_meta($id, Shared_Media::LEGACY_HASH_META, true) === '', 'Replacing the source must invalidate its old index.');
    update_attached_file($id, $upload['file']);
} finally {
    wp_delete_attachment($id, true);
    if (is_file(Shared_Storage::original_path($hash))) {
        Shared_Storage::delete_unused($hash);
    }
}
WP_CLI::success('Legacy migration, idempotency, A lookup, B reuse, editing and cleanup passed.');
