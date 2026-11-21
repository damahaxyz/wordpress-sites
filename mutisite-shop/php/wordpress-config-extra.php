<?php
// Shared by PHP-FPM and WP-CLI. Site URLs come from each site's database options.
define('DISALLOW_FILE_EDIT', true);
define('WP_MEMORY_LIMIT', '256M');
define('WP_MAX_MEMORY_LIMIT', '500M');
define('WP_ENVIRONMENT_TYPE', getenv('WP_ENVIRONMENT_TYPE') ?: 'production');
define('WP_ALLOW_MULTISITE', true);

if (getenv('WORDPRESS_MULTISITE') !== '0') {
    $network = parse_url(getenv('NETWORK_URL'));
    define('MULTISITE', true);
    define('SUBDOMAIN_INSTALL', getenv('SUBDOMAIN_INSTALL') === '1');
    define('DOMAIN_CURRENT_SITE', $network['host'] . (isset($network['port']) ? ':' . $network['port'] : ''));
    define('PATH_CURRENT_SITE', '/');
    define('SITE_ID_CURRENT_SITE', 1);
    define('BLOG_ID_CURRENT_SITE', 1);
}

// The loopback upstream must be reached through the trusted host reverse proxy.
if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
    $_SERVER['HTTPS'] = 'on';
}

define('WP_REDIS_HOST', getenv('WORDPRESS_REDIS_HOST') ?: 'redis');
define('WP_REDIS_PORT', 6379);
define('WP_REDIS_DATABASE', (int) (getenv('WORDPRESS_REDIS_DATABASE') ?: 0));
define('WP_REDIS_PREFIX', getenv('WORDPRESS_REDIS_PREFIX') ?: 'mutisite-shop:');
define('WP_REDIS_TIMEOUT', 1);
define('WP_REDIS_READ_TIMEOUT', 1);
