<?php
// Used only with --skip-plugins --skip-themes; never invoke activation/deactivation hooks.
if(!defined('WP_CLI')||!WP_CLI||wp_get_environment_type()!=='local'||DB_NAME!=='gsm_qa'||get_option('home')!=='http://www.main.local'||!get_option('gsm_media_ready')){throw new RuntimeException('Local file gate test only');}
$path='/gsm-private/media-v010/gate-active.json';$plugin='media-manager-plugin/media-manager-plugin.php';$active=get_option('active_plugins');
if(($args[0]??'')==='pause'){
 if(file_exists($path)||!in_array($plugin,$active,true)){throw new RuntimeException('Inspect gate test state first');}
 file_put_contents($path,wp_json_encode($active));chmod($path,0600);update_option('active_plugins',array_values(array_diff($active,[$plugin])));
}elseif(($args[0]??'')==='restore'){
 $before=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);if($active!==array_values(array_diff($before,[$plugin]))){throw new RuntimeException('Concurrent plugin change; preserve private state for inspection');}
 update_option('active_plugins',$before);unlink($path);
}else{throw new RuntimeException('Explicit pause/restore required');}
echo "Local media gate test state updated.\n";
