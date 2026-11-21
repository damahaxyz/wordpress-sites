<?php
use GroupShop\Manager\Brands;
use GroupShop\MediaManager\MediaLibrary;
if(!defined('WP_CLI')||!WP_CLI||wp_get_environment_type()!=='local'||DB_NAME!=='gsm_qa'||!Brands::root()){throw new RuntimeException('Local final state only');}
global $wpdb;$checks=[];$check=static function($ok,$name)use(&$checks){$checks[]=['check'=>$name,'passed'=>(bool)$ok];};
$check(get_option('gsm_media_ready')&&GSM_MEDIA_VERSION==='0.1.0'&&GSM_VERSION==='0.5.11','Final plugin versions and initialization');
$check(count(get_option('gsm_media_roots'))===8,'Public and seven brand roots retained');
$check((int)$wpdb->get_var('SELECT COUNT(*) FROM '.MediaLibrary::table())===448,'Only 448 original media file index entries remain');
$check((int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='attachment'")===72,'72 original attachments remain');
$check((int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='product'")===144,'144 original parent products remain');
$check((int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->users}")===2,'Only two original backend accounts remain');
$check(!(int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_title LIKE 'QAMEDIA %'"),'No synthetic media posts remain');
$check(!file_exists('/gsm-private/media-v010/fixture.json')&&!file_exists('/gsm-private/media-v010/gate-active.json'),'No pending fixture or paused gate state');
$check(!class_exists('Trovesia\\Channel\\Plugin',false)&&!defined('WPMF_VERSION'),'Channel and vendor folder plugin are not loaded');
$check(count(Brands::registry())===7,'Seven original brands retained');
$data=['passed'=>count(array_filter($checks,static fn($x)=>$x['passed'])),'failed'=>count(array_filter($checks,static fn($x)=>!$x['passed'])),'wordpress'=>get_bloginfo('version'),'woocommerce'=>WC_VERSION,'php'=>PHP_VERSION,'checks'=>$checks];
file_put_contents('/gsm-private/media-v010/final.json',wp_json_encode($data,JSON_PRETTY_PRINT));if(WC()->session){remove_action('shutdown',[WC()->session,'save_data'],20);WC()->session->destroy_session();}echo wp_json_encode($data,JSON_PRETTY_PRINT)."\n";if($data['failed']){throw new RuntimeException('Final state verification failed');}
