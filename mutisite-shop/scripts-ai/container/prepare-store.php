<?php
// A fresh child site has no WooCommerce tables until installation runs.
// Prepare tables before WooCommerce's init callbacks query them in WP-CLI.
WP_CLI::add_wp_hook('plugins_loaded', static function (): void {
    if (class_exists('WC_Install') && !get_option('woocommerce_db_version')) {
        WC_Install::create_tables();
    }
}, 100);
