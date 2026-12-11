<?php
function fail_config(string $message): void {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}
$url = getenv('NETWORK_URL');
$parts = parse_url($url);
if (!$parts || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)
    || empty($parts['host']) || str_ends_with($parts['host'], '.invalid')
    || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
    || !in_array($parts['path'] ?? '', ['', '/'], true) || isset($parts['port'])) {
    fail_config('Set NETWORK_URL to a real root URL, without credentials, query or port.');
}
$email = getenv('WP_ADMIN_EMAIL');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || str_ends_with($email, '.invalid')) {
    fail_config('Set WP_ADMIN_EMAIL to a valid administrator email.');
}
foreach (['WORDPRESS_DB_PASSWORD', 'WP_ADMIN_PASSWORD'] as $key) {
    $value = getenv($key);
    if (strlen($value ?: '') < 20 || str_starts_with($value, 'CHANGE_ME')) {
        fail_config("Set a strong $key (at least 20 characters).");
    }
}
if (!in_array(getenv('SUBDOMAIN_INSTALL'), ['0', '1'], true)) {
    fail_config('SUBDOMAIN_INSTALL must be 0 or 1.');
}
if (getenv('SUBDOMAIN_INSTALL') === '1' && ($parts['host'] === 'localhost' || filter_var($parts['host'], FILTER_VALIDATE_IP))) {
    fail_config('Subdomain networks require a DNS domain.');
}
echo "Configuration valid.\n";
