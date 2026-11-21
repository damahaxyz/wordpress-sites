<?php
if (get_option('mutisite_shop_initialized')) {
    WP_CLI::success('Store already initialized; kept existing settings.');
    return;
}
if (!class_exists('WC_Install')) {
    WP_CLI::error('WooCommerce must be activated before configuring a store.');
}
WC_Install::install();
WC_Install::create_pages();
switch_theme('storefront');
update_option('permalink_structure', '/%postname%/');
flush_rewrite_rules(false);
update_option('mutisite_shop_initialized', 1);
WP_CLI::success('Created WooCommerce pages and activated Storefront for this store.');
