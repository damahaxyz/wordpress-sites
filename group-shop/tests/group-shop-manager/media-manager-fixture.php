<?php
use GroupShop\Manager\{Brands,Stores,Identities,ProductVersions};
use GroupShop\MediaManager\MediaLibrary;
if(!defined('WP_CLI')||!WP_CLI||wp_get_environment_type()!=='local'||DB_NAME!=='gsm_qa'||!Brands::root()||!get_option('gsm_media_ready')){throw new RuntimeException('Private local media QA only');}
$path='/gsm-private/media-v010/fixture.json';if(file_exists($path)){throw new RuntimeException('Inspect and clean previous media fixture first');}global $wpdb;
$f=['suffix'=>bin2hex(random_bytes(4)),'attachments'=>[],'products'=>[],'pages'=>[],'users'=>[],'folders'=>[],'extra_files'=>[],'checks'=>[]];
$save=static function()use(&$f,$path){file_put_contents($path,wp_json_encode($f));chmod($path,0600);};register_shutdown_function($save);$save();
$check=static function($ok,$name)use(&$f,$save){if(!$ok){throw new RuntimeException('FAIL: '.$name);}$f['checks'][]=$name;$save();};
require_once ABSPATH.'wp-admin/includes/file.php';require_once ABSPATH.'wp-admin/includes/media.php';require_once ABSPATH.'wp-admin/includes/image.php';
$roots=get_option('gsm_media_roots');$prefix='QAMEDIA '.$f['suffix'].' ';$root=get_current_user_id();
foreach(['a'=>6,'b'=>7] as $key=>$brand){
 $temp=wp_tempnam();$im=imagecreatetruecolor(1000,700);$color=imagecolorallocate($im,$brand===6?220:40,90,$brand===7?220:40);imagefill($im,0,0,$color);imagepng($im,$temp);imagedestroy($im);
 $_REQUEST['gsm_media_folder']=$roots[$brand];$id=media_handle_sideload(['name'=>'qamedia-'.$f['suffix'].'-'.$key.'.png','tmp_name'=>$temp],0,$prefix.$key);unset($_REQUEST['gsm_media_folder']);
 if(is_wp_error($id)){throw new RuntimeException($id->get_error_message());}$f[$key]=(int)$id;$f['attachments'][]=(int)$id;$save();$check(MediaLibrary::owner($id)===$brand,'Upload owner from explicit folder '.$key);
 $f['urls'][$key]=wp_get_attachment_url($id);$f['paths'][$key]=get_attached_file($id);$meta=wp_get_attachment_metadata($id);$f['sizes'][$key]=[];
 foreach($meta['sizes'] as $name=>$size){$f['sizes'][$key][$name]='/wp-content/uploads/'.dirname($meta['file']).'/'.$size['file'];}
}
$a_file=get_attached_file($f['a']);$backup=dirname($a_file).'/qamedia-'.$f['suffix'].'-backup.png';copy($a_file,$backup);$f['extra_files'][]=$backup;update_post_meta($f['a'],'_wp_attachment_backup_sizes',['full-orig'=>['file'=>basename($backup),'width'=>1000,'height'=>700]]);wp_update_attachment_metadata($f['a'],wp_get_attachment_metadata($f['a']));$f['backup_url']='/wp-content/uploads/'.dirname(get_post_meta($f['a'],'_wp_attached_file',true)).'/'.basename($backup);$save();
$u=wp_upload_dir();$orphan=$u['path'].'/qamedia-'.$f['suffix'].'-unindexed.png';copy($a_file,$orphan);$f['extra_files'][]=$orphan;$f['orphan_url']='/wp-content/uploads/'.$u['subdir'].'/'.basename($orphan);$f['orphan_url']=str_replace('//','/',$f['orphan_url']);$save();
foreach(['admin'=>'administrator','manager'=>'shop_manager'] as $key=>$role){$login='qamedia_'.$key.'_'.$f['suffix'];$password=wp_generate_password(28,true,true);$id=Identities::create_staff(['user_login'=>$login,'user_email'=>$login.'@example.invalid','user_pass'=>$password]);if(is_wp_error($id)){throw new RuntimeException('Cannot create synthetic staff');}$f['users'][]=$id;$f[$key]=['id'=>$id,'login'=>$login,'password'=>$password];update_user_meta($id,'_gsm_brand_roles',[6=>$role]);$save();}
$base=new WC_Product_Simple();$base->set_name($prefix.'base');$base->set_regular_price('15');$base->set_status('draft');$base->save();$f['base']=$base->get_id();$f['products'][]=$base->get_id();$f['edition']=ProductVersions::ensure_edition($f['base'],6)['id'];$f['products'][]=$f['edition'];$save();
Stores::within(6,static function()use(&$f,$check){
 $p=wc_get_product($f['edition']);$p->update_meta_data('_gsm_overrides',['images']);$p->set_image_id($f['a']);$p->save();$check($p->get_image_id()===$f['a'],'Own brand product accepts own image');
 $p->set_image_id($f['b']);$denied=false;try{$p->save();}catch(WC_Data_Exception $e){$denied=true;}$check($denied&&(int)get_post_meta($f['edition'],'_thumbnail_id',true)===$f['a'],'Cross-brand product image save rejected before database write');
});
$_REQUEST['gsm_brand']=6;$id=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>$prefix.'page','post_content'=>'<img src="'.$f['urls']['a'].'">'],true);unset($_REQUEST['gsm_brand']);if(is_wp_error($id)||!$id){throw new RuntimeException('Cannot create synthetic page');}$f['page']=$id;$f['pages'][]=$id;$save();
$old=get_post_field('post_content',$id);$bad=wp_update_post(['ID'=>$id,'post_content'=>'<img src="'.$f['urls']['b'].'">']);$check(!$bad&&get_post_field('post_content',$id)===$old,'Cross-brand page media blocked before content save');
$check(MediaLibrary::path_owner($f['backup_url'])===6,'Edited/backup file indexed to same owner');
$check(MediaLibrary::path_owner($f['orphan_url'])===-1,'Physical unindexed file remains denied');
update_post_meta($f['a'],MediaLibrary::META,7);$check(MediaLibrary::owner($f['a'])===6,'Raw metadata cannot reassign media owner');
foreach(['admin'=>true,'manager'=>false] as $who=>$all){wp_set_current_user($f[$who]['id']);Stores::within(6,static function()use($who,$all,$f,$check){$q=new WP_Query(['post_type'=>'attachment','post_status'=>'inherit','posts_per_page'=>-1,'fields'=>'ids']);$check(in_array($f['b'],$q->posts,true)===$all,'Cross-brand backend media visibility for '.$who);$check(MediaLibrary::admin_all()===$all,'Administrator-only global media read for '.$who);$check(!current_user_can('manage_options'),'Media visibility does not grant global settings to '.$who);});}wp_set_current_user($root);
$f['root_nonce']=wp_create_nonce('gsm_media_folder');$save();if(WC()->session){remove_action('shutdown',[WC()->session,'save_data'],20);WC()->session->destroy_session();}
echo wp_json_encode(['passed'=>count($f['checks']),'checks'=>$f['checks']],JSON_PRETTY_PRINT)."\n";
