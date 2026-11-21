<?php
$id = (int) ($args[0] ?? 0);
$url = $args[1] ?? '';
$parts = wp_parse_url($url);
if ($id <= 1 || !get_site($id) || !$parts || empty($parts['host'])
    || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)
    || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])
    || isset($parts['query']) || isset($parts['fragment']) || !empty($parts['path'])) {
    WP_CLI::error('Provide a child site ID and a root http(s) domain URL.');
}
foreach (get_sites(['domain' => $parts['host'], 'path' => '/']) as $existing) {
    if ((int) $existing->blog_id !== $id) {
        WP_CLI::error('That mapped domain is already assigned to a site.');
    }
}
$result = update_blog_details($id, ['domain' => $parts['host'], 'path' => '/']);
if (!$result) { WP_CLI::error('Could not update the site domain.'); }
switch_to_blog($id);
update_option('home', $url);
update_option('siteurl', $url);
restore_current_blog();
clean_blog_cache($id);
WP_CLI::success('Mapped child site to ' . $url);
