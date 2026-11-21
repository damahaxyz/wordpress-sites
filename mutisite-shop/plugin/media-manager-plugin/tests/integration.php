<?php
use MutisiteShop\MediaManager\Library;
if (wp_get_environment_type() !== 'local' || home_url() !== 'http://www.brandx.local') { WP_CLI::error('Local store A only.'); }
require_once ABSPATH.'wp-admin/includes/image.php';
require_once ABSPATH.'wp-admin/includes/user.php';
$admin=get_user_by('login','network_admin')->ID;
wp_set_current_user($admin);
rest_get_server();
$mode=$args[0]??'run';
$state_path='/mmp-qa/state.json';
function request_mmp($method,$path,$params=[]){$r=new WP_REST_Request($method,$path);foreach($params as $k=>$v)$r->set_param($k,$v);return rest_do_request($r);}
function clean_mmp($s){
 wp_set_current_user(get_user_by('login','network_admin')->ID);
 foreach($s['products']??[] as $id){$p=wc_get_product($id);if($p&&str_starts_with($p->get_name(),$s['prefix']))$p->delete(true);}
 foreach($s['attachments']??[] as $id){if(str_starts_with((string)get_the_title($id),$s['prefix']))wp_delete_attachment($id,true);}
 foreach(array_reverse($s['folders']??[]) as $id){$t=get_term($id,Library::TAX);if($t instanceof WP_Term&&str_starts_with($t->name,$s['prefix']))wp_delete_term($id,Library::TAX);}
 foreach($s['users']??[] as $id){$u=get_userdata($id);if($u&&str_starts_with($u->user_login,'mmpqa'))wpmu_delete_user($id);}
}
if($mode==='cleanup'){clean_mmp(json_decode(file_get_contents($state_path),true));WP_CLI::success('Only recorded local QA fixtures removed.');return;}
$s=['prefix'=>'MMP-QA-'.wp_generate_password(8,false),'folders'=>[],'attachments'=>[],'products'=>[],'users'=>[]];
$checks=[];
$check=static function($ok,$name)use(&$checks){if(!$ok)throw new RuntimeException($name);$checks[]=$name;};
try {
 $create=static function($name,$parent=0)use(&$s){$r=request_mmp('POST','/media-manager/v1/folders',['name'=>$s['prefix'].' '.$name,'parent'=>$parent]);if($r->get_status()!==201)throw new RuntimeException('Create failed: '.wp_json_encode($r->get_data()));$id=(int)$r->get_data()['id'];$s['folders'][]=$id;return $id;};
 $parent=$create('ATLANTIC');$child=$create('Boston Celtics',$parent);$empty=$create('Empty');
 $author=wp_insert_user(['user_login'=>'mmpqa'.strtolower(wp_generate_password(8,false)),'user_pass'=>wp_generate_password(32,true),'user_email'=>'mmpqa-'.wp_generate_password(8,false).'@example.invalid','role'=>'author']);
 $subscriber=wp_insert_user(['user_login'=>'mmpqa'.strtolower(wp_generate_password(8,false)),'user_pass'=>wp_generate_password(32,true),'user_email'=>'mmpqa-'.wp_generate_password(8,false).'@example.invalid','role'=>'subscriber']);
 if(is_wp_error($author)||is_wp_error($subscriber))throw new RuntimeException('Test users');$s['users']=[$author,$subscriber];
 foreach([$admin,$author] as $i=>$owner){$im=imagecreatetruecolor(320,320);imagefill($im,0,0,imagecolorallocate($im,$i?28:20,110,$i?160:58));ob_start();imagepng($im);$bytes=ob_get_clean();imagedestroy($im);$bits=wp_upload_bits(strtolower($s['prefix']).'-'.$i.'.png',null,$bytes);$id=wp_insert_attachment(['post_title'=>$s['prefix'].' image '.$i,'post_author'=>$owner,'post_mime_type'=>'image/png','post_status'=>'inherit'],$bits['file'],0,true);if(is_wp_error($id))throw new RuntimeException('Attachment');wp_update_attachment_metadata($id,wp_generate_attachment_metadata($id,$bits['file']));$s['attachments'][]=$id;}
 $product=new WC_Product_Simple();$product->set_name($s['prefix'].' Celtics Jersey');$product->set_status('publish');$product->set_regular_price('50');$product->set_image_id($s['attachments'][0]);$product->set_gallery_image_ids([$s['attachments'][1]]);$s['products'][]=$product->save();
 $before=[];foreach($s['attachments'] as $id)$before[$id]=[wp_get_attachment_url($id),hash_file('sha256',get_attached_file($id))];
 wp_set_current_user(0);$check(request_mmp('GET','/media-manager/v1/folders')->get_status()===401,'Guests denied folder API');
 wp_set_current_user($subscriber);$check(request_mmp('GET','/media-manager/v1/folders')->get_status()===403,'Subscribers denied media API');
 wp_set_current_user($author);$check(request_mmp('GET','/media-manager/v1/folders')->get_status()===200,'Upload-capable authors can browse folders');
 $check(request_mmp('POST','/media-manager/v1/folders',['name'=>'unauthorized'])->get_status()===403,'Authors cannot manage folder tree');
 $check(request_mmp('POST','/media-manager/v1/media/move',['attachment_ids'=>[$s['attachments'][1],$s['attachments'][0]],'folder_id'=>$child])->get_status()===403,'Mixed-ownership batch rejected');
 $check(Library::folder_id($s['attachments'][1])===0,'Rejected batch does not partially move own image');
 wp_set_current_user($admin);
 $check(request_mmp('POST','/media-manager/v1/folders',['name'=>$s['prefix'].' ATLANTIC','parent'=>0])->get_status()===409,'Sibling duplicates rejected');
 $check(request_mmp('PATCH','/media-manager/v1/folders/'.$parent,['parent'=>$child])->get_status()===400,'Hierarchy cycles rejected');
 $check(request_mmp('DELETE','/media-manager/v1/folders/'.$parent)->get_status()===409,'Parent with child cannot be deleted');
 $check(request_mmp('POST','/media-manager/v1/media/move',['attachment_ids'=>[$s['attachments'][0],999999999],'folder_id'=>$child])->get_status()===404,'Unknown attachment blocks whole batch');
 $check(Library::folder_id($s['attachments'][0])===0,'Missing-ID batch leaves valid image unchanged');
 $r=request_mmp('POST','/media-manager/v1/media/move',['attachment_ids'=>$s['attachments'],'folder_id'=>$child]);$check($r->get_status()===200,'Administrator batch move succeeds');
 $check(request_mmp('DELETE','/media-manager/v1/folders/'.$child)->get_status()===409,'Nonempty folder deletion rejected');
 $r=request_mmp('GET','/media-manager/v1/media',['folder_id'=>$parent]);$check($r->get_status()===200,'Media collection endpoint works');$data=$r->get_data();$check(count($data)===2,'Parent query includes descendant images');
 $paged=request_mmp('GET','/media-manager/v1/media',['folder_id'=>$parent,'per_page'=>1]);$headers=$paged->get_headers();$check(str_contains($headers['Link']??'','/media-manager/v1/media?')&&str_contains($headers['Link'],'folder_id='.$parent)&&str_contains($headers['Link'],'page=2'),'Pagination links keep custom endpoint and filters');
 $r=request_mmp('GET','/media-manager/v1/media',['product_id'=>$product->get_id()]);$check($r->get_status()===200&&count($r->get_data())===2,'Product filter includes hero and shared gallery references');
 $r=request_mmp('GET','/media-manager/v1/media',['folder_id'=>$empty,'product_id'=>$product->get_id()]);$check($r->get_status()===200&&count($r->get_data())===0,'Folder and product filters intersect');
 $r=request_mmp('GET','/wp/v2/media',['mmp_folder'=>$parent,'per_page'=>100]);$check($r->get_status()===200&&count($r->get_data())===2,'Native WordPress media REST filter works');
 $r=request_mmp('PATCH','/wp/v2/media/'.$s['attachments'][0],['media_folder'=>$empty]);$check($r->get_status()===200&&Library::folder_id($s['attachments'][0])===$empty,'Native media folder update works');
 $r=request_mmp('PATCH','/wp/v2/media/'.$s['attachments'][0],['media_folder'=>999999999]);$check($r->get_status()===404&&Library::folder_id($s['attachments'][0])===$empty,'Invalid REST folder rejected before changing attachment');
 Library::move($s['attachments'],$child);
 foreach($s['attachments'] as $id)$check($before[$id]===[wp_get_attachment_url($id),hash_file('sha256',get_attached_file($id))],'Image URL and bytes preserved: '.$id);
 $p=wc_get_product($product->get_id());$actual=[(int)$p->get_image_id(),array_map('intval',$p->get_gallery_image_ids())];$expected=[(int)$s['attachments'][0],[(int)$s['attachments'][1]]];$check($actual===$expected,'Product image references preserved '.wp_json_encode([$actual,$expected]));
 switch_to_blog(2);try{$r=request_mmp('GET','/media-manager/v1/folders');$names=array_column($r->get_data()['folders'],'name');$check(!array_filter($names,fn($n)=>str_starts_with($n,$s['prefix'])),'Other store cannot see folder tree');$check(request_mmp('PATCH','/media-manager/v1/folders/'.$child,['name'=>'cross-store'])->get_status()===404,'Other store cannot mutate source folder');}finally{restore_current_blog();}
 $r=request_mmp('PATCH','/media-manager/v1/folders/'.$empty,['name'=>$s['prefix'].' Renamed','parent'=>$parent]);$check($r->get_status()===200,'Rename and reparent work');
 $check(request_mmp('DELETE','/media-manager/v1/folders/'.$empty)->get_status()===200,'Empty folder can be deleted');$s['folders']=array_values(array_diff($s['folders'],[$empty]));
 $s['parent']=$parent;$s['child']=$child;
 if($mode==='prepare') {WP_CLI::log(wp_json_encode(['fixture'=>$s,'checks'=>$checks]));return;}
 clean_mmp($s);WP_CLI::log(wp_json_encode(['passed'=>count($checks),'checks'=>$checks,'cleaned'=>true]));
}catch(Throwable $e){clean_mmp($s);throw $e;}
