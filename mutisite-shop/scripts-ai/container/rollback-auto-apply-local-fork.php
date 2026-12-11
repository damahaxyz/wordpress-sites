<?php
/** Restore only plugin enablement/configuration; never restore orders or the whole database. */
require_once __DIR__ . '/auto-apply-release-bootstrap.php';
$path=$argv[1]??'';if(!is_file($path)){throw new RuntimeException('Backup state required.');}$state=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
foreach($state['sites']as$site){switch_to_blog($site['id']);try{
 foreach($site['options']as$key=>$val){if($key==='active_plugins'||str_starts_with($key,'sa_aacscwc_')){$val===null?delete_option($key):update_option($key,$val);}}
 wp_clear_scheduled_hook('sa_aacscwc_offers_expired');
}finally{restore_current_blog();}}
update_site_option('active_sitewide_plugins',$state['network_plugins']);
echo "Restored plugin configuration; native coupons/orders untouched.\n";
