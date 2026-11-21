<?php
use GroupShop\Manager\{Brands,Stores,Identities,Schema};
use GroupShop\MediaManager\MediaLibrary as M;
if(!defined('WP_CLI')||!WP_CLI||wp_get_environment_type()!=='local'||DB_NAME!=='gsm_qa'||!Brands::root()||GSM_MEDIA_VERSION!=='0.1.2'){throw new RuntimeException('Current local media layout acceptance only');}
global $wpdb;$dir='/gsm-private/media-layout-v012';wp_mkdir_p($dir);$path=$dir.'/fixture.json';$mode=$args[0]??'';
$hashes=static function()use($wpdb){$out=[];foreach(['posts','postmeta','terms','termmeta','term_taxonomy','term_relationships','users'] as $table){$out[$table]=hash('sha256',serialize($wpdb->get_results("SELECT * FROM {$wpdb->$table} ORDER BY 1,2",ARRAY_A)));}$out['file_index']=hash('sha256',serialize($wpdb->get_results('SELECT * FROM '.M::table().' ORDER BY path_hash',ARRAY_A)));$out['identities']=hash('sha256',serialize($wpdb->get_results('SELECT * FROM '.Schema::table('identities').' ORDER BY user_id',ARRAY_A)));return $out;};
if($mode==='prepare'){
 if(file_exists($path)){throw new RuntimeException('Inspect existing layout fixture before repeating');}
 $f=['suffix'=>bin2hex(random_bytes(4)),'before'=>$hashes(),'folders'=>[],'attachments'=>[],'users'=>[],'checks'=>[]];
 $save=static function()use(&$f,$path){file_put_contents($path,wp_json_encode($f));chmod($path,0600);};$save();register_shutdown_function($save);
 $check=static function($ok,$name)use(&$f,$save){if(!$ok){throw new RuntimeException('FAIL: '.$name);}$f['checks'][]=$name;$save();};
 $roots=get_option('gsm_media_roots');$prefix='QA_TREE_'.$f['suffix'].'_';$f['prefix']=$prefix;
 foreach(['public'=>0,'a'=>6,'b'=>7] as $key=>$owner){
  $term=wp_insert_term($prefix.strtoupper($key),M::TAX,['parent'=>$roots[$owner]]);if(is_wp_error($term)){throw new RuntimeException($term->get_error_message());}
  $id=(int)$term['term_id'];$f['folders'][]=$id;$f['parents'][$key]=$id;$save();
  if($key!=='b'){$child=wp_insert_term($prefix.'CHILD',M::TAX,['parent'=>$id]);if(is_wp_error($child)){throw new RuntimeException($child->get_error_message());}$id=(int)$child['term_id'];$f['folders'][]=$id;$save();}
  $f['targets'][$key]=$id;$check(M::folder_owner($id)===$owner,'Nested folder inherits owner '.$key);
  require_once ABSPATH.'wp-admin/includes/file.php';require_once ABSPATH.'wp-admin/includes/media.php';require_once ABSPATH.'wp-admin/includes/image.php';
  $temp=wp_tempnam();$im=imagecreatetruecolor(80,80);imagefill($im,0,0,imagecolorallocate($im,$owner===6?210:80,100,$owner===7?210:80));imagepng($im,$temp);imagedestroy($im);
  $_REQUEST['gsm_media_folder']=$id;$attachment=media_handle_sideload(['name'=>strtolower($prefix.$key).'.png','tmp_name'=>$temp],0,$prefix.$key);unset($_REQUEST['gsm_media_folder']);
  if(is_wp_error($attachment)){throw new RuntimeException($attachment->get_error_message());}$f['attachments'][]=(int)$attachment;$f['media'][$key]=(int)$attachment;$f['urls'][$key]=wp_get_attachment_url($attachment);$save();
 }
 $query=static function($scope,$folder=0)use(&$f){$q=new WP_Query(['post_type'=>'attachment','post_status'=>'inherit','post__in'=>$f['attachments'],'fields'=>'ids','posts_per_page'=>-1,'gsm_media_scope'=>$scope,'gsm_folder'=>$folder]);$ids=array_map('intval',$q->posts);sort($ids);return $ids;};
 foreach(['public'=>0,'a'=>6,'b'=>7] as $key=>$owner){$check($query($roots[$owner])===[$f['media'][$key]],'Brand root filter includes nested attachment '.$key);$check($query($roots[$owner],$f['targets'][$key])===[$f['media'][$key]],'Brand and folder intersection '.$key);}
 $check(!$query($roots[6],$f['targets']['public']),'A scope cannot be broadened by public child folder');
 $check(!$query($roots[0],$f['targets']['a']),'Public scope cannot be broadened by A child folder');
 $check(!$query($f['targets']['a']),'Non-root scope is rejected');
 $check(count($query(0))===3,'All scope includes all synthetic media');
 $login='qatree_'.$f['suffix'];$password=wp_generate_password(28,true,true);$user=Identities::create_staff(['user_login'=>$login,'user_email'=>$login.'@example.invalid','user_pass'=>$password]);if(is_wp_error($user)){throw new RuntimeException('Cannot create local acceptance staff');}$f['users'][]=$user;$f['admin']=['id'=>$user,'login'=>$login,'password'=>$password];update_user_meta($user,'_gsm_brand_roles',[6=>'administrator']);$save();
 $root=get_current_user_id();wp_set_current_user($user);Stores::within(6,static function()use($check){$check(M::admin_all(),'Brand administrator retains global media read');$check(M::can_edit(6)&&!M::can_edit(7)&&!M::can_edit(0),'Tree edit flags preserve brand and public restrictions');$check(!current_user_can('manage_options'),'Tree grants no global settings');});wp_set_current_user($root);
 $output=['passed'=>count($f['checks']),'checks'=>$f['checks']];
}elseif($mode==='cleanup'){
 $f=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);if(!preg_match('/^QA_TREE_[a-f0-9]{8}_$/D',$f['prefix'])){throw new RuntimeException('Invalid cleanup prefix');}
 foreach($f['attachments'] as $id){if(!str_starts_with(get_the_title($id),$f['prefix'])){throw new RuntimeException('Unexpected attachment cleanup target');}}
 foreach($f['folders'] as $id){$term=get_term($id,M::TAX);if(!$term instanceof WP_Term||!str_starts_with($term->name,$f['prefix'])){throw new RuntimeException('Unexpected folder cleanup target');}}
 foreach($f['users'] as $id){if(!str_contains(Identities::alias($id),$f['suffix'])){throw new RuntimeException('Unexpected user cleanup target');}}
 Brands::unscoped(static function()use($f){foreach($f['attachments'] as $id){wp_delete_attachment($id,true);}foreach(array_reverse($f['folders']) as $id){if(get_objects_in_term($id,M::TAX)||get_terms(['taxonomy'=>M::TAX,'parent'=>$id,'hide_empty'=>false])){throw new RuntimeException('Test directory contains unexpected content');}wp_delete_term($id,M::TAX);}});
 require_once ABSPATH.'wp-admin/includes/user.php';foreach($f['users'] as $id){wp_delete_user($id);}
 if($hashes()!==$f['before']){throw new RuntimeException('Original tables or index changed');}
 $result=['passed'=>count($f['checks']),'checks'=>$f['checks'],'cleaned_attachments'=>count($f['attachments']),'cleaned_folders'=>count($f['folders']),'cleaned_users'=>count($f['users']),'original_seven_tables_identity_index_and_file_index_preserved'=>true];file_put_contents($dir.'/result.json',wp_json_encode($result,JSON_PRETTY_PRINT));unlink($path);$output=$result;
}else{throw new RuntimeException('Explicit prepare/cleanup required');}
if(WC()->session){remove_action('shutdown',[WC()->session,'save_data'],20);WC()->session->destroy_session();}

echo wp_json_encode($output,JSON_PRETTY_PRINT)."\n";
