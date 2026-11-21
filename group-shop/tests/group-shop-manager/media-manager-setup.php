<?php
use GroupShop\Manager\{Brands,Stores};
use GroupShop\MediaManager\MediaLibrary;
if(!defined('WP_CLI')||!WP_CLI||wp_get_environment_type()!=='local'||DB_NAME!=='gsm_qa'||!Brands::root()||!Brands::active()||get_option('home')!=='http://www.main.local'){throw new RuntimeException('Private local media setup only');}
$file='/gsm-private/media-v010/baseline.json';if(file_exists($file)){throw new RuntimeException('Inspect existing media baseline before repeating');}global $wpdb;
$before=['posts'=>$wpdb->get_results("SELECT * FROM {$wpdb->posts} ORDER BY ID",ARRAY_A),'postmeta'=>$wpdb->get_results("SELECT * FROM {$wpdb->postmeta} ORDER BY meta_id",ARRAY_A),'brands'=>Brands::registry(),'banks'=>[],'original_files'=>[]];
foreach(Stores::all() as $id=>$_){$before['banks'][$id]=Brands::raw_options((int)$id);}
foreach($wpdb->get_col("SELECT ID FROM {$wpdb->posts} WHERE post_type='attachment'") as $id){$path=get_attached_file($id);$before['original_files'][$id]=['path'=>$path,'sha256'=>hash_file('sha256',$path)];}
file_put_contents($file,wp_json_encode($before));chmod($file,0600);
$result=MediaLibrary::setup();file_put_contents('/gsm-private/media-v010/setup.json',wp_json_encode($result,JSON_PRETTY_PRINT));chmod('/gsm-private/media-v010/setup.json',0600);
if(WC()->session){remove_action('shutdown',[WC()->session,'save_data'],20);WC()->session->destroy_session();}
echo wp_json_encode(['public_attachments'=>count($result['public_attachments']),'roots'=>count($result['roots']),'indexed_files'=>$result['indexed_files']],JSON_PRETTY_PRINT)."\n";
