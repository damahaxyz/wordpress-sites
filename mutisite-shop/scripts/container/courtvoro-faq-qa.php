<?php
/** Local-only FAQ fixtures and rendering checks; does not create orders or send mail. */
require '/var/www/html/wp-load.php';
if(PHP_SAPI!=='cli'||wp_get_environment_type()!=='local'||home_url()!=='http://www.brandx.local'){throw new RuntimeException('Local A only.');}
set_exception_handler(static function(Throwable $e):void{fwrite(STDERR,$e->getMessage()."\n");exit(1);});
add_filter('pre_wp_mail','__return_false',PHP_INT_MAX);
$key='cv_faq_qa_fixture';$mode=$argv[1]??'check';$f=get_option($key);
if($mode==='setup'){
    if($f){throw new RuntimeException('Fixture already exists.');}
    $f=['pages'=>[],'options'=>['woocommerce_coming_soon'=>get_option('woocommerce_coming_soon',null),'blogname'=>get_option('blogname',null)]];
    update_option($key,$f,false);
    $source=json_decode(file_get_contents('/tmp/courtvoro-faq-source.json'),true,512,JSON_THROW_ON_ERROR);
    foreach($source['pages'] as $slug=>$data){
        if($slug==='faq'||get_page_by_path($slug)){continue;}
        $html=str_replace('https://www.courtvoro.com',home_url(),$data['content']);
        $id=wp_insert_post(wp_slash(['post_type'=>'page','post_name'=>$slug,'post_title'=>$data['title'],'post_status'=>'publish','post_content'=>$html]),true);
        if(is_wp_error($id)){throw new RuntimeException($id->get_error_message());}
        $f['pages'][]=$id;update_option($key,$f,false);
        if($data['template']){update_post_meta($id,'_wp_page_template',$data['template']);}
        if($data['footer_page']){update_post_meta($id,'_hoopvibe_footer_page',$data['footer_page']);}
    }
    update_option('woocommerce_coming_soon','no');update_option('blogname','CourtVoro');
    echo "Temporary reference pages created; local A public for browser acceptance.\n";exit;
}
if($mode==='cleanup'){
    if(!$f){echo "No fixture.\n";exit;}
    foreach($f['pages'] as $id){wp_delete_post($id,true);}
    foreach($f['options'] as $name=>$value){$value===null?delete_option($name):update_option($name,$value);}
    delete_option($key);echo "Reference fixtures removed; original local visibility and name restored.\n";exit;
}
$checks=[];$ok=static function(bool $pass,string $label)use(&$checks):void{if(!$pass){throw new RuntimeException($label);}$checks[]=$label;};
$page=get_page_by_path('faq');$raw=$page->post_content;$html=apply_filters('the_content',$raw);
$ok(get_post_meta($page->ID,'_wp_page_template',true)==='page-templates/faq.php','Dedicated template assigned');
$ok(substr_count($raw,'class="cv-faq-item"')===40,'40 editable questions stored in page');
$ok(substr_count($raw,'data-faq-group=')===8,'Eight topic sections stored in page');
$ok(substr_count($html,'<h1>')===1,'Single primary heading');
$ok(!str_contains($html,'{{')&&!preg_match('/\[courtvoro_faq_[^\]]+\]/',$html),'All links and shortcodes resolved');
$ok(str_contains($html,'<form')&&str_contains($html,'<input')&&str_contains($html,'data-faq-expand'),'Search and accordion controls retained');
$ok(str_contains($html,'007')&&str_contains($html,'30 days of delivery')&&str_contains($html,'365 days of delivery'),'Customization and published protection periods preserved');
$doc=new DOMDocument();@$doc->loadHTML('<?xml encoding="utf-8" ?>'.$html);$xpath=new DOMXPath($doc);
$ids=[];foreach($xpath->query('//*[@id]')as$node){$ok(!isset($ids[$node->getAttribute('id')]),'Unique anchor '.$node->getAttribute('id'));$ids[$node->getAttribute('id')]=true;}
foreach($xpath->query('//a[starts-with(@href,"#")]')as$link){$ok(isset($ids[substr($link->getAttribute('href'),1)]),'Navigation target exists '.$link->getAttribute('href'));}
$currency_filter=static fn()=> 'EUR';add_filter('pre_option_woocommerce_currency',$currency_filter);$ok(do_shortcode('[courtvoro_faq_currency]')==='EUR','Currency follows current store option');remove_filter('pre_option_woocommerce_currency',$currency_filter);
$guest_filter=static fn()=> 'no';add_filter('pre_option_woocommerce_enable_guest_checkout',$guest_filter);$ok(str_contains(do_shortcode('[courtvoro_faq_guest_checkout]'),'Sign in'),'Guest answer responds to checkout setting');remove_filter('pre_option_woocommerce_enable_guest_checkout',$guest_filter);
$gateway_filter=static fn($gateways)=>[];add_filter('woocommerce_payment_gateways',$gateway_filter);
$ok(!str_contains(do_shortcode('[courtvoro_faq_payment_methods]'),'<script'),'Payment title output is text');remove_filter('woocommerce_payment_gateways',$gateway_filter);
$shipping=do_shortcode('[courtvoro_faq_shipping_offer]');$ok($shipping!==''&&!str_contains($shipping,'['),'Shipping output has a readable fallback');
foreach(['_wp_page_template','_courtvoro_faq_version']as$meta){$ok(get_post_meta($page->ID,$meta,true)!=='','Managed metadata '.$meta);}
foreach([2,3]as$id){switch_to_blog($id);$ok(get_stylesheet()==='storefront','Other store theme unchanged '.$id);$faq=get_page_by_path('faq');$ok(!$faq||get_post_meta($faq->ID,'_wp_page_template',true)!=='page-templates/faq.php','Other store FAQ not assigned '.$id);restore_current_blog();}
file_put_contents('/tmp/courtvoro-faq-checks.json',wp_json_encode(['passed'=>true,'count'=>count($checks),'checks'=>$checks,'wp'=>get_bloginfo('version'),'wc'=>WC_VERSION,'theme'=>wp_get_theme()->get('Version')],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
echo count($checks)." PHP/content checks passed.\n";
