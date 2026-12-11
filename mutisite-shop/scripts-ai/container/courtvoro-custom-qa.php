<?php
/** Local A fixtures and meaningful integration checks. No outbound mail or payment. */
require '/var/www/html/wp-load.php';
set_exception_handler(static function(Throwable $e):void{fwrite(STDERR,$e->getMessage()."\n");exit(1);});
if(PHP_SAPI!=='cli'||wp_get_environment_type()!=='local'||home_url()!=='http://www.brandx.local'){throw new RuntimeException('Local A only.');}
add_filter('pre_wp_mail','__return_true',PHP_INT_MAX);
add_filter('woocommerce_email_enabled_new_order','__return_false');
add_filter('woocommerce_email_enabled_customer_on_hold_order','__return_false');
$key='cv_custom_qa_fixture';$mode=$argv[1]??'check';$f=get_option($key);
if($mode==='setup'){
 if($f){throw new RuntimeException('Fixture already exists.');}
 $f=['pages'=>[],'products'=>[],'images'=>[],'terms'=>[],'menus'=>[],'options'=>['woocommerce_coming_soon'=>get_option('woocommerce_coming_soon',null),'blogname'=>get_option('blogname',null)],'nav'=>get_theme_mod('nav_menu_locations')];
 $save=static function()use(&$f,$key):void{update_option($key,$f,false);};$save();
 require_once ABSPATH.'wp-admin/includes/image.php';
 $parent=get_term_by('slug','nba-hub-related','product_cat');
 if(!$parent){$id=wp_insert_term('NBA Hub Related','product_cat',['slug'=>'nba-hub-related']);if(is_wp_error($id)){throw new RuntimeException($id->get_error_message());}$f['terms'][]=$id['term_id'];$save();$parent=get_term($id['term_id']);}
 $cat=get_term_by('slug','custom-jerseys','product_cat');
 if(!$cat){$id=wp_insert_term('Custom Jerseys','product_cat',['slug'=>'custom-jerseys','parent'=>$parent->term_id]);if(is_wp_error($id)){throw new RuntimeException($id->get_error_message());}$f['terms'][]=$id['term_id'];$save();$cat=get_term($id['term_id']);}
 $f['category']=$cat->term_id;$save();
 $source=json_decode(file_get_contents('/tmp/cv-custom/production-products.json'),true,512,JSON_THROW_ON_ERROR);
 foreach($source as $i=>$data){
  $image=wp_upload_bits('cv-custom-qa-'.$i.'.webp',null,file_get_contents('/tmp/cv-custom/images/'.$i.'.webp'));
  if($image['error']){throw new RuntimeException($image['error']);}
  $att=wp_insert_attachment(['post_mime_type'=>'image/webp','post_title'=>$data['name'],'post_status'=>'inherit'],$image['file']);$f['images'][]=$att;$save();
  wp_update_attachment_metadata($att,wp_generate_attachment_metadata($att,$image['file']));
  $p=new WC_Product_Variable();$p->set_name($data['name']);$p->set_status('publish');$p->set_catalog_visibility('visible');$p->set_description($data['description']);$p->set_category_ids([$cat->term_id]);$p->set_image_id($att);$p->update_meta_data('_msp_personalization_enabled','yes');
  $attributes=[];foreach($data['attributes']as$a){$attr=new WC_Product_Attribute();$attr->set_name($a['name']);$attr->set_options($a['options']);$attr->set_visible($a['visible']);$attr->set_variation($a['variation']);$attributes[]=$attr;}$p->set_attributes($attributes);
  $id=$p->save();$f['products'][]=$id;$save();
  foreach($data['variations']as$variant){$v=new WC_Product_Variation();$v->set_parent_id($id);$v->set_attributes($variant['attributes']);$v->set_status('publish');$v->set_stock_status('instock');$v->set_regular_price($variant['regular']?:$variant['price']);$v->set_sale_price($variant['sale']);$v->save();}
  WC_Product_Variable::sync($id);
 }
 foreach(['outofstock','hidden','disabled']as$type){$p=new WC_Product_Simple();$p->set_name('QA excluded '.$type);$p->set_status('publish');$p->set_regular_price('50');$p->set_category_ids([$cat->term_id]);$p->set_catalog_visibility($type==='hidden'?'hidden':'visible');$p->set_stock_status($type==='outofstock'?'outofstock':'instock');$p->update_meta_data('_msp_personalization_enabled',$type==='disabled'?'no':'yes');$p->set_total_sales(100);$id=$p->save();$f['products'][]=$id;$f['excluded'][]=$id;$save();}
 $source=json_decode(file_get_contents('/tmp/cv-custom/production-source.json'),true,512,JSON_THROW_ON_ERROR);
 foreach($source['pages']as$slug=>$data){if(in_array($slug,['faq','custom-jerseys'],true)||get_page_by_path($slug)){continue;}$id=wp_insert_post(wp_slash(['post_type'=>'page','post_name'=>$slug,'post_title'=>$data['title'],'post_status'=>'publish','post_content'=>str_replace('https://www.courtvoro.com',home_url(),$data['content'])]),true);if(is_wp_error($id)){throw new RuntimeException($id->get_error_message());}$f['pages'][]=$id;$save();if($data['template'])update_post_meta($id,'_wp_page_template',$data['template']);if($data['footer_page'])update_post_meta($id,'_hoopvibe_footer_page',$data['footer_page']);}
 $menu=wp_create_nav_menu('Custom service local QA');if(is_wp_error($menu)){throw new RuntimeException($menu->get_error_message());}$f['menus'][]=$menu;$save();
 foreach(['Home'=>home_url('/'),'Shop all'=>wc_get_page_permalink('shop')]as$label=>$url){wp_update_nav_menu_item($menu,0,['menu-item-title'=>$label,'menu-item-url'=>$url,'menu-item-status'=>'publish']);}
 wp_update_nav_menu_item($menu,0,['menu-item-title'=>'Custom Jerseys','menu-item-type'=>'taxonomy','menu-item-object'=>'product_cat','menu-item-object-id'=>$cat->term_id,'menu-item-status'=>'publish']);
 $nav=$f['nav']?:[];$nav['primary']=$menu;set_theme_mod('nav_menu_locations',$nav);
 update_option('woocommerce_coming_soon','no');update_option('blogname','CourtVoro');courtvoro_custom_picks_changed();
 echo wp_json_encode(['created_products'=>count($f['products']),'category'=>get_term_link($cat),'product'=>get_permalink($f['products'][0])],JSON_UNESCAPED_SLASHES)."\n";exit;
}
if($mode==='cleanup'){
 if(!$f){echo "No fixture.\n";exit;}
 if(isset($f['about_before'])){wp_update_post(wp_slash(['ID'=>$f['about_before']['id'],'post_content'=>$f['about_before']['content']]));}
 global $wpdb;
 $handler=new WC_Session_Handler();$sessions=$wpdb->get_results("SELECT session_key, session_value FROM {$wpdb->prefix}woocommerce_sessions");$removed=0;
 foreach($sessions as$row){$data=maybe_unserialize($row->session_value);$cart=is_array($data)?maybe_unserialize($data['cart']??[]):[];if(!is_array($cart)){continue;}foreach($cart as$item){if(is_array($item)&&in_array((int)($item['product_id']??0),$f['products'],true)){$handler->delete_session($row->session_key);$removed++;break;}}}
 foreach($f['products']as$id){$p=wc_get_product($id);if($p)$p->delete(true);}
 foreach($f['images']as$id){wp_delete_attachment($id,true);}
 foreach($f['pages']as$id){wp_delete_post($id,true);}
 foreach($f['menus']as$id){wp_delete_nav_menu($id);}
 foreach(array_reverse($f['terms'])as$id){wp_delete_term($id,'product_cat');}
 $f['nav']===false?remove_theme_mod('nav_menu_locations'):set_theme_mod('nav_menu_locations',$f['nav']);
 foreach($f['options']as$name=>$v){$v===null?delete_option($name):update_option($name,$v);}
 delete_option($key);courtvoro_custom_picks_changed();echo "Temporary products, media, menu, reference pages and $removed test cart sessions removed; visibility and settings restored. Service and FAQ pages retained.\n";exit;
}
if(!$f){throw new RuntimeException('Set up fixture first.');}
// Older local About content used a shop fallback because the custom category did not exist.
// Give its existing custom CTA the real category URL for this test, then restore it during cleanup.
if(!isset($f['about_before'])){
 $about=get_page_by_path('aboutus');
 if($about){$patched=preg_replace('~<a href="[^"]+">Explore custom jerseys~','<a href="'.esc_url(courtvoro_custom_category_url()).'">Explore custom jerseys',$about->post_content,1);
  if($patched!==$about->post_content){$f['about_before']=['id'=>$about->ID,'content'=>$about->post_content];update_option($key,$f,false);wp_update_post(wp_slash(['ID'=>$about->ID,'post_content'=>$patched]));}
 }
}
$checks=[];$ok=static function(bool $pass,string $label)use(&$checks):void{if(!$pass){throw new RuntimeException($label);}$checks[]=$label;};
$page=courtvoro_custom_service_page();$ok((bool)$page,'Dedicated standalone page and template');
$service_id=$page->ID;$raw=$page->post_content;$html=apply_filters('the_content',$raw);
$ok(!str_contains($html,'{{')&&!preg_match('/\[courtvoro_custom_[^\]]+\]/',$html),'All page content and shortcodes resolve');
$ok(substr_count($html,'class="cv-custom-select"')===8,'Exactly eight native product cards');
$ok(substr_count($html,'<details>')===9,'Nine native custom-service FAQ answers');
$ok(str_contains($html,home_url('/faq/')),'Separate full FAQ page linked');
$ok(str_contains($html,'60 characters')&&str_contains($html,'007 and 7')&&str_contains($html,'same jersey style'),'Limits, leading zero and style-specific craft instructions');
$picks=courtvoro_custom_picks();$ok(count($picks['ids'])===8&&!$picks['has_sales'],'No-sales selection honestly described');
$ok(!array_intersect($f['excluded'],$picks['ids']),'Hidden, out-of-stock and disabled items excluded despite high sales');
$teams=array_map(static fn($id)=>wc_get_product($id)->get_attribute('team'),$picks['ids']);$ok(count(array_unique($teams))===8,'No-sales selection spans eight teams');
$promoted=wc_get_product($f['products'][0]);$promoted->set_total_sales(5);$promoted->save();
$picks=courtvoro_custom_picks();$ok($picks['has_sales']&&$picks['ids'][0]===$promoted->get_id(),'Sales update invalidates cache and popularity order uses lookup table');
$ok(str_contains(do_shortcode('[courtvoro_custom_picks]'),'Popular custom jerseys'),'Sales-backed selection heading');
$promoted->set_total_sales(0);$promoted->save();
$cat=courtvoro_custom_category_url();$ok($cat!==courtvoro_custom_service_url(),'Service and category have separate routes');
$ok(courtvoro_custom_entry_url($cat)===get_permalink($service_id),'Entry button goes to service');
$ok(get_term_link($f['category'])===$cat,'Native category URL stays usable');
$ok(courtvoro_custom_entry_url($cat.'?orderby=price')===$cat.'?orderby=price','Filtered category links remain direct');
$ok(courtvoro_custom_entry_url('https://example.com'.wp_parse_url($cat,PHP_URL_PATH))==='https://example.com'.wp_parse_url($cat,PHP_URL_PATH),'External links untouched');
$doc=new DOMDocument();@$doc->loadHTML('<?xml encoding="utf-8" ?>'.$html);$xp=new DOMXPath($doc);$ids=[];
foreach($xp->query('//*[@id]')as$n){$ok(!isset($ids[$n->getAttribute('id')]),'Unique anchor '.$n->getAttribute('id'));$ids[$n->getAttribute('id')]=true;}
foreach($xp->query('//a[starts-with(@href,"#")]')as$n){$ok(isset($ids[substr($n->getAttribute('href'),1)]),'Valid jump '.$n->getAttribute('href'));}
// The real personalization plugin validates classic and Store API item data.
foreach(['',str_repeat('x',61),'<script>']as$text){$rejected=false;try{apply_filters('woocommerce_add_cart_item_data',['personalization_text'=>$text],$f['products'][0],0);}catch(Throwable $e){$rejected=true;}$ok($rejected,'Invalid personalization rejected '.strlen($text));}
$valid=apply_filters('woocommerce_add_cart_item_data',['personalization_text'=>'007'],$f['products'][0],0);$ok($valid['personalization_text']==='007','Leading zeros stay intact');
wc_load_cart();WC()->cart->empty_cart();
$p=wc_get_product($f['products'][0]);$v=wc_get_product($p->get_children()[0]);$entry='Number: 007; Name: TAYLOR; Notes: match this style';
$first=WC()->cart->add_to_cart($p->get_id(),1,$v->get_id(),$v->get_variation_attributes(),['personalization_text'=>$entry]);
$second=WC()->cart->add_to_cart($p->get_id(),1,$v->get_id(),$v->get_variation_attributes(),['personalization_text'=>'Number: 23; Name: MORGAN; Notes: match this style']);
$ok((bool)$first&&(bool)$second&&$first!==$second&&count(WC()->cart->get_cart())===2,'Same variation, different instructions become two native cart lines');
$data=WC()->cart->get_cart()[$first];$ok(str_contains(wc_get_formatted_cart_item_data($data),esc_html($entry)),'Cart displays full number/name/instructions');
$order=null;$simple=null;
try{
 $simple=new WC_Product_Simple();$simple->set_name('Local custom integration sample');$simple->set_status('publish');$simple->set_regular_price('25');$simple->set_category_ids([$f['category']]);$simple->update_meta_data('_msp_personalization_enabled','yes');$simple->save();
 $simple_key=WC()->cart->add_to_cart($simple->get_id(),1,0,[],['personalization_text'=>'007']);
 $ok(courtvoro_custom_product_ready($simple)&&(bool)$simple_key,'Simple custom product remains eligible and accepts native personalization');
 $order=wc_create_order(['status'=>'pending','customer_id'=>0,'created_via'=>'cv-custom-local-qa']);$ok($order instanceof WC_Order,'Native guest test order created');
 foreach(WC()->cart->get_cart()as$cart_key=>$values){$item=new WC_Order_Item_Product();$item->set_product($values['data']);$item->set_quantity(1);$item->set_subtotal($values['data']->get_price());$item->set_total($values['data']->get_price());do_action('woocommerce_checkout_create_order_line_item',$item,$cart_key,$values,$order);$order->add_item($item);}
 $order->calculate_totals();$order->save();$read=wc_get_order($order->get_id());$items=array_values($read->get_items());
 $ok(count($items)===3&&$items[0]->get_meta('product_personalization')===$entry&&$items[2]->get_meta('product_personalization')==='007','Order CRUD persists complete instructions per simple/variable item');
 $ok(str_contains(wc_display_item_meta($items[0],['echo'=>false]),'007'),'Order customer metadata renders leading-zero number');
}finally{if($order instanceof WC_Order){$order->delete(true);}WC()->cart->empty_cart();if($simple instanceof WC_Product){$simple->delete(true);}if(WC()->session){WC()->session->destroy_session();}}
// Empty list fallback and current-store isolation.
$ids=courtvoro_custom_picks()['ids'];foreach($ids as$id){$p=wc_get_product($id);$p->update_meta_data('_msp_personalization_enabled','no');$p->save();}
$ok(courtvoro_custom_picks()['ids']===[]&&str_contains(do_shortcode('[courtvoro_custom_picks]'),'cv-custom-empty'),'Empty selection has useful collection fallback');
foreach($ids as$id){$p=wc_get_product($id);$p->update_meta_data('_msp_personalization_enabled','yes');$p->save();}
foreach([2,3]as$id){switch_to_blog($id);$ok(get_stylesheet()==='storefront'&&!get_page_by_path('custom-jerseys'),'Other store theme and pages unchanged '.$id);restore_current_blog();}
file_put_contents('/tmp/courtvoro-custom-checks.json',wp_json_encode(['passed'=>true,'count'=>count($checks),'checks'=>$checks,'wp'=>get_bloginfo('version'),'wc'=>WC_VERSION,'theme'=>wp_get_theme()->get('Version')],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
echo count($checks)." PHP/content/order integration checks passed.\n";
