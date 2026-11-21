<?php
use GroupShop\Manager\{Brands,Stores,Schema};
use GroupShop\MediaManager\MediaLibrary;
if(!defined('WP_CLI')||!WP_CLI||wp_get_environment_type()!=='local'||DB_NAME!=='gsm_qa'||!Brands::root()||!get_option('gsm_media_ready')){throw new RuntimeException('Private local cleanup only');}
$path='/gsm-private/media-v010/fixture.json';$f=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);if(!preg_match('/^[a-f0-9]{8}$/D',$f['suffix'])){throw new RuntimeException('Invalid private fixture');}global $wpdb;
$prefix='QAMEDIA '.$f['suffix'].' ';
foreach(array_merge($f['attachments'],$f['products'],$f['pages']) as $id){$p=get_post($id);if($p&&!str_starts_with($p->post_title,$prefix)){throw new RuntimeException('Unexpected post cleanup target');}}
foreach($f['extra_files'] as $file){if(!str_contains(basename($file),'qamedia-'.$f['suffix'].'-')){throw new RuntimeException('Unexpected extra file');}}
foreach($f['users'] as $id){$identity=GroupShop\Manager\Identities::get($id);if(!str_contains($identity['login_name']??'',$f['suffix'])){throw new RuntimeException('Unexpected user cleanup target');}}
foreach(Brands::unscoped(static fn()=>wc_get_orders(['limit'=>-1])) as $order){foreach($order->get_items() as $item){if(in_array((int)$item->get_product_id(),$f['products'],true)){throw new RuntimeException('Actual order references fixture');}}}
Brands::unscoped(static function()use($f){foreach(array_reverse($f['products']) as $id){$p=wc_get_product($id);if($p){$p->delete(true);}}foreach($f['pages'] as $id){wp_delete_post($id,true);}foreach($f['attachments'] as $id){wp_delete_attachment($id,true);}foreach($f['folders'] as $id){wp_delete_term($id,MediaLibrary::TAX);}});
foreach($f['extra_files'] as $file){if(is_file($file)){unlink($file);}}
require_once ABSPATH.'wp-admin/includes/user.php';foreach($f['users'] as $id){wp_delete_user($id);}
$profiles=json_decode(file_get_contents('/gsm-private/media-v010/usermeta-before.json'),true,512,JSON_THROW_ON_ERROR);$qa_sessions_removed=0;
foreach($profiles as $row){if($row['meta_key']!=='session_tokens'||!Brands::root((int)$row['user_id'])){continue;}$old=maybe_unserialize($row['meta_value']);$now=get_user_meta((int)$row['user_id'],'session_tokens',true);if(!is_array($old)||!is_array($now)){continue;}foreach(array_diff_key($now,$old) as $key=>$session){if(str_starts_with($session['ua']??'','Python-urllib/')){unset($now[$key]);++$qa_sessions_removed;}}update_user_meta((int)$row['user_id'],'session_tokens',$now);}
foreach($profiles as $row){if(in_array($row['meta_key'],['wc_last_active','session_tokens'],true)){continue;}$now=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->usermeta} WHERE umeta_id=%d",$row['umeta_id']),ARRAY_A);if($now!==$row){throw new RuntimeException('Original account profile or permission changed');}}
$before=json_decode(file_get_contents('/gsm-private/media-v010/baseline.json'),true,512,JSON_THROW_ON_ERROR);
$after=$wpdb->get_results("SELECT * FROM {$wpdb->posts} ORDER BY ID",ARRAY_A);if($after!==$before['posts']){throw new RuntimeException('Original posts changed');}
foreach($before['postmeta'] as $row){$now=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->postmeta} WHERE meta_id=%d",$row['meta_id']),ARRAY_A);if($now!==$row){throw new RuntimeException('Original post metadata row changed');}}
foreach($before['original_files'] as $image){if(!is_file($image['path'])||hash_file('sha256',$image['path'])!==$image['sha256']){throw new RuntimeException('Original image bytes changed');}}
if(Brands::registry()!==$before['brands']){throw new RuntimeException('Brand registry changed');}
foreach($before['banks'] as $id=>$old){$now=Brands::raw_options((int)$id);foreach(['trovesia_page_cache_generation','trovesia_page_cache_last_purged_at','trovesia_page_cache_last_reason','gsm_collections_built_at'] as $key){unset($old[$key],$now[$key]);}if($now!==$old){throw new RuntimeException('Brand business settings changed');}}
if(WC()->session){remove_action('shutdown',[WC()->session,'save_data'],20);WC()->session->destroy_session();}
$result=['attachments_removed'=>count($f['attachments']),'products_removed'=>count($f['products']),'pages_removed'=>count($f['pages']),'users_removed'=>count($f['users']),'folders_removed'=>count($f['folders']),'original_profiles_preserved'=>true,'orphaned_qa_sessions_removed'=>$qa_sessions_removed,'original_posts_preserved'=>true,'original_metadata_rows_preserved'=>count($before['postmeta']),'original_image_hashes_preserved'=>count($before['original_files']),'brand_business_settings_preserved'=>true,'parent_products'=>(int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='product'"),'attachments'=>(int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='attachment'")];
file_put_contents('/gsm-private/media-v010/cleanup.json',wp_json_encode($result,JSON_PRETTY_PRINT));unlink($path);echo wp_json_encode($result,JSON_PRETTY_PRINT)."\n";
