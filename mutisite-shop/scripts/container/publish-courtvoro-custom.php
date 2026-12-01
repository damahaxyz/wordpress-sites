<?php
/** Reviewed page publication. Production requires a matching before snapshot. */
require '/var/www/html/wp-load.php';
set_exception_handler(static function(Throwable $e):void{fwrite(STDERR,$e->getMessage()."\n");exit(1);});
if(PHP_SAPI!=='cli'||get_current_blog_id()!==1||get_stylesheet()!=='courtvoro'||!function_exists('courtvoro_custom_page_content')){throw new RuntimeException('CourtVoro A CLI only.');}
$local=wp_get_environment_type()==='local';
if(home_url()!==($local?'http://www.brandx.local':'https://www.courtvoro.com')){throw new RuntimeException('Unexpected target site.');}
$page=get_page_by_path('custom-jerseys');
if($page&&get_post_meta($page->ID,'_wp_page_template',true)!=='page-templates/custom-jerseys.php'){throw new RuntimeException('An unmanaged page already uses this slug.');}
if(!$local){
    $backup=$argv[1]??'';
    if($backup!=='/tmp/courtvoro-custom-release/before.json'||!is_file($backup)){throw new RuntimeException('Production before snapshot required.');}
    $snapshot=json_decode(file_get_contents($backup),true,512,JSON_THROW_ON_ERROR);
    $old=$snapshot['custom_page']??null;
    if(($page&&!$old)||(!$page&&$old)||($page&&($page->ID!==$old['id']||hash('sha256',$page->post_content)!==$old['content_sha256']))){throw new RuntimeException('Page changed since backup.');}
}
$html=courtvoro_custom_page_content();
if(str_contains($html,'{{')||substr_count($html,'[courtvoro_custom_picks]')!==1){throw new RuntimeException('Invalid generated content.');}
$id=wp_insert_post(wp_slash(['ID'=>$page?$page->ID:0,'post_type'=>'page','post_name'=>'custom-jerseys','post_title'=>'Custom Jerseys','post_status'=>'publish','post_content'=>$html]),true);
if(is_wp_error($id)){throw new RuntimeException($id->get_error_message());}
update_post_meta($id,'_wp_page_template','page-templates/custom-jerseys.php');
update_post_meta($id,'_courtvoro_custom_version','0.2.34');
courtvoro_custom_picks_changed();
echo wp_json_encode(['id'=>$id,'url'=>get_permalink($id),'version'=>'0.2.34','content_sha256'=>hash('sha256',get_post($id)->post_content)],JSON_UNESCAPED_SLASHES)."\n";
