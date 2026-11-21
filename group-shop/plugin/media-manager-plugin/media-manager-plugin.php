<?php
/**
 * Plugin Name: media-manager-plugin
 * Description: Public and brand media folders with domain-scoped file access for Group Shop.
 * Version: 0.1.2
 * Requires at least: 6.8
 * Requires PHP: 8.3
 * Requires Plugins: muti-storefront-plugin
 * Text Domain: media-manager-plugin
 * License: GPL-2.0-or-later
 */
declare(strict_types=1);
if(!defined('ABSPATH')){exit;}
define('GSM_MEDIA_FILE',__FILE__);define('GSM_MEDIA_VERSION','0.1.2');
require_once __DIR__.'/includes/class-library.php';
add_action('plugins_loaded',static function(){
 if(!class_exists('GroupShop\\Manager\\Brands')||!GroupShop\Manager\Brands::active()){return;}
 add_action('init',static fn()=>register_taxonomy(GroupShop\MediaManager\MediaLibrary::TAX,'attachment',['hierarchical'=>true,'public'=>false,'show_ui'=>false,'show_in_rest'=>false,'show_in_nav_menus'=>false,'update_count_callback'=>'_update_generic_term_count']),0);
 GroupShop\MediaManager\MediaLibrary::boot();
},30);
// Activation and uninstall never migrate, move or delete business files.
