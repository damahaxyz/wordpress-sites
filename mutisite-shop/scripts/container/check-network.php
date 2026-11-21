<?php
$network = get_network(1);
$host = parse_url(getenv('NETWORK_URL'), PHP_URL_HOST);
if (!$network || $network->domain !== $host || $network->path !== '/') {
    WP_CLI::error('Existing network domain differs from NETWORK_URL. Restore its configuration or migrate explicitly.');
}
$stored_subdomains = (bool) get_network_option(1, 'subdomain_install');
if ($stored_subdomains !== (getenv('SUBDOMAIN_INSTALL') === '1')) {
    WP_CLI::error('Existing network mode differs from SUBDOMAIN_INSTALL; do not change it after installation.');
}
$main_url = untrailingslashit(get_home_url(1));
if ($main_url !== untrailingslashit(getenv('NETWORK_URL'))) {
    WP_CLI::error('Existing main site URL differs from NETWORK_URL. Migrate URLs explicitly.');
}
WP_CLI::success('Network configuration matches the installed database.');
