<?php
/** A-only service page release snapshots, read-only acceptance and guarded content rollback. */
require '/var/www/html/wp-load.php';
set_exception_handler(static function(Throwable $e):void{fwrite(STDERR,$e->getMessage()."\n");exit(1);});
if(PHP_SAPI!=='cli'||get_current_blog_id()!==1||home_url()!=='https://www.courtvoro.com'||get_stylesheet()!=='courtvoro'||WC_VERSION!=='11.2.2'){throw new RuntimeException('Unexpected production target.');}
$dir='/tmp/courtvoro-service-release';$mode=$argv[1]??'state';
$manifest=json_decode(file_get_contents($dir.'/manifest.json'),true,512,JSON_THROW_ON_ERROR);
function cvs_page(string $slug): ?array {
 $p=get_page_by_path($slug);if(!$p){return null;}
 return ['id'=>$p->ID,'content_sha256'=>hash('sha256',$p->post_content),'post'=>get_object_vars($p),'meta'=>get_post_meta($p->ID)];
}
function cvs_state():array {
 global $wpdb;
 $sites=[];
 foreach(get_sites(['number'=>0])as$s){switch_to_blog($s->blog_id);
  $options=[];foreach(['home','siteurl','blogname','stylesheet','template','active_plugins','woocommerce_coming_soon','woocommerce_store_pages_only','woocommerce_enable_guest_checkout','woocommerce_enable_myaccount_registration','woocommerce_enable_signup_and_login_from_checkout','woocommerce_registration_generate_password','woocommerce_registration_generate_username','woocommerce_shop_page_id','woocommerce_cart_page_id','woocommerce_checkout_page_id','woocommerce_myaccount_page_id','woocommerce_currency','woocommerce_default_country','woocommerce_calc_taxes','woocommerce_prices_include_tax','theme_mods_courtvoro','theme_mods_storefront']as$n){$options[$n]=hash('sha256',serialize(get_option($n)));}
  $names=$wpdb->get_col("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'woocommerce%settings' OR option_name LIKE 'woocommerce%settings_%' OR option_name LIKE 'fluent%'");foreach($names as$n){$options[$n]=hash('sha256',serialize(get_option($n)));}ksort($options);
  $menus=[];foreach(wp_get_nav_menus()as$m){$items=[];foreach(wp_get_nav_menu_items($m->term_id)?:[]as$i){$items[]=['id'=>$i->ID,'title'=>$i->title,'url'=>$i->url,'parent'=>$i->menu_item_parent,'order'=>$i->menu_order,'meta'=>get_post_meta($i->ID)];}$menus[$m->term_id]=$items;}
  $pages=[];foreach(get_posts(['post_type'=>'page','post_status'=>'any','numberposts'=>-1,'orderby'=>'ID','order'=>'ASC'])as$p){if(get_current_blog_id()===1&&in_array($p->post_name,['faq','custom-jerseys'],true)){continue;}$pages[$p->ID]=['slug'=>$p->post_name,'status'=>$p->post_status,'content'=>hash('sha256',$p->post_content),'template'=>get_post_meta($p->ID,'_wp_page_template',true)];}
  $sites[get_current_blog_id()]=['home'=>home_url(),'stylesheet'=>get_stylesheet(),'options'=>$options,'menus_sha256'=>hash('sha256',serialize($menus)),'other_pages_sha256'=>hash('sha256',serialize($pages))];restore_current_blog();
 }
 $files=[];$base=WP_CONTENT_DIR.'/themes/courtvoro/';foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base,FilesystemIterator::SKIP_DOTS))as$f){if($f->isFile()){$files[substr($f->getPathname(),strlen($base))]=hash_file('sha256',$f->getPathname());}}ksort($files);
 return ['wp'=>get_bloginfo('version'),'wc'=>WC_VERSION,'theme_version'=>wp_get_theme()->get('Version'),'sites'=>$sites,'network_plugins_sha256'=>hash('sha256',serialize(get_site_option('active_sitewide_plugins'))),'theme_files'=>$files,'faq'=>cvs_page('faq'),'custom_page'=>cvs_page('custom-jerseys')];
}
function cvs_purge():void {
 if(!class_exists('\\MutisiteShop\\PageCache\\Page_Cache')){throw new RuntimeException('Page Cache not available.');}
 $r=\MutisiteShop\PageCache\Page_Cache::instance()->purge(false,'CourtVoro service pages 0.2.34');if(is_wp_error($r)){throw new RuntimeException($r->get_error_message());}
}
if($mode==='state'){
 $state=cvs_state();
 if($state['theme_version']!=='0.2.32'||$state['custom_page']!==null||!$state['faq']||$state['faq']['id']!==2553||$state['faq']['content_sha256']!==$manifest['reviewed_faq_sha256']){throw new RuntimeException('Page/theme baseline changed.');}
 foreach($state['sites']as$id=>$s){if($s['stylesheet']!==($id===1?'courtvoro':'storefront')){throw new RuntimeException('Unexpected shared theme scope.');}}
 foreach($manifest['previous_files']as$n=>$h){if(($state['theme_files'][$n]??null)!==$h){throw new RuntimeException('Changed theme baseline '.$n);}}
 echo wp_json_encode($state,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n";exit;
}
$before=json_decode(file_get_contents($dir.'/before.json'),true,512,JSON_THROW_ON_ERROR);
if($mode==='refresh'){
 wp_clean_themes_cache(false);if(function_exists('courtvoro_custom_picks_changed'))courtvoro_custom_picks_changed();cvs_purge();echo "A theme caches refreshed and Page Cache purged.\n";exit;
}
if($mode==='rollback'){
 foreach(['faq','custom_page']as$key){$slug=$key==='faq'?'faq':'custom-jerseys';$old=$before[$key];$current=get_page_by_path($slug);
  if(!$old){if($current){if(get_post_meta($current->ID,'_courtvoro_custom_version',true)!=='0.2.34'){throw new RuntimeException('Refuse deleting unmanaged custom page.');}wp_delete_post($current->ID,true);}continue;}
  if(!$current||$current->ID!==$old['id']){throw new RuntimeException('Page identity changed; manual review required.');}
  $allowed=[$old['content_sha256']];$source=$key==='faq'?'courtvoro_faq_content':'courtvoro_custom_page_content';if(function_exists($source))$allowed[]=hash('sha256',$source());
  if(!in_array(hash('sha256',$current->post_content),$allowed,true)){throw new RuntimeException('Page edited after release; refuse overwriting.');}
  $p=$old['post'];$restore=['ID'=>$old['id']];foreach(['post_title','post_content','post_excerpt','post_status','post_name','post_password','post_date','post_date_gmt','post_modified','post_modified_gmt','post_parent','menu_order','comment_status','ping_status']as$n){$restore[$n]=$p[$n];}
  $kses=has_filter('content_save_pre','wp_filter_post_kses');if($kses!==false)remove_filter('content_save_pre','wp_filter_post_kses',$kses);
  try{$r=wp_update_post(wp_slash($restore),true);if(is_wp_error($r))throw new RuntimeException($r->get_error_message());}finally{if($kses!==false)add_filter('content_save_pre','wp_filter_post_kses',$kses);}
  foreach(['_wp_page_template','_courtvoro_faq_version','_courtvoro_custom_version']as$n){delete_post_meta($old['id'],$n);foreach($old['meta'][$n]??[]as$v){add_post_meta($old['id'],$n,maybe_unserialize($v));}}
 }
 cvs_purge();echo "A service page content restored.\n";exit;
}
if(!in_array($mode,['verify','verify-rollback'],true)){throw new RuntimeException('Unknown mode.');}
$after=cvs_state();$checks=[];$ok=static function(bool $v,string $s)use(&$checks):void{if(!$v)throw new RuntimeException($s);$checks[]=$s;};
$ok($after['sites']===$before['sites'],'All site theme choices, menus, other pages and business settings preserved');
$ok($after['network_plugins_sha256']===$before['network_plugins_sha256'],'Network plugin activation unchanged');
$expected=$before['theme_files'];if($mode==='verify'){foreach($manifest['files']as$n=>$h){$expected[$n]=$h;}}ksort($expected);
$ok($after['theme_files']===$expected,'All runtime theme files match release; unrelated files preserved');
if($mode==='verify-rollback'){
 $ok($after['faq']['id']===$before['faq']['id']&&$after['faq']['content_sha256']===$before['faq']['content_sha256'],'Original FAQ restored');
 $ok($after['custom_page']===null,'New custom service page removed');
}else{
 $ok($after['theme_version']==='0.2.34','Theme version 0.2.34');
 $ok($after['faq']['id']===2553&&get_post_meta(2553,'_wp_page_template',true)==='page-templates/faq.php','FAQ URL/ID retained with independent template');
 $faq=apply_filters('the_content',$after['faq']['post']['post_content']);$ok(substr_count($faq,'class="cv-faq-item"')===40&&str_contains($faq,'data-faq-query'),'40 FAQ answers and search controls retained');
 $ok($after['custom_page']!==null&&get_post_meta($after['custom_page']['id'],'_wp_page_template',true)==='page-templates/custom-jerseys.php','Standalone custom service template assigned');
 $custom=apply_filters('the_content',$after['custom_page']['post']['post_content']);
 $ok(substr_count($custom,'class="cv-custom-select"')===8,'Eight dynamic native custom products rendered');
 $ok(!str_contains($faq,'{{')&&!str_contains($custom,'{{')&&!preg_match('/\[courtvoro_(?:faq|custom)_/',$faq.$custom),'All content tokens and shortcodes resolve');
 $ok(courtvoro_custom_entry_url(courtvoro_custom_category_url())===courtvoro_custom_service_url(),'Custom entry routes to service page');
 $ok(str_contains($custom,'href="'.esc_url(courtvoro_custom_category_url()).'"'),'More button keeps native full category route');
 $picks=courtvoro_custom_picks();foreach($picks['ids']as$id){$ok(courtvoro_custom_product_ready(wc_get_product($id)),'Eligible custom product '.$id);}
}
file_put_contents($dir.'/after.json',wp_json_encode($after,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
echo wp_json_encode(['passed'=>true,'count'=>count($checks),'checks'=>$checks,'faq_url'=>home_url('/faq/'),'custom_url'=>home_url('/custom-jerseys/')],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n";
