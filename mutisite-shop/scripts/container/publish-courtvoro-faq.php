<?php
/** Explicit content publication. A production invocation requires a before snapshot supplied by the deployment wrapper. */
require '/var/www/html/wp-load.php';
if(PHP_SAPI!=='cli'||get_current_blog_id()!==1||get_stylesheet()!=='courtvoro'||!function_exists('courtvoro_faq_content')){throw new RuntimeException('CourtVoro A CLI only.');}
set_exception_handler(static function(Throwable $e):void{fwrite(STDERR,$e->getMessage()."\n");exit(1);});
$local=wp_get_environment_type()==='local';
if(!$local&&home_url()!=='https://www.courtvoro.com'){throw new RuntimeException('Unexpected production site.');}
$page=get_page_by_path('faq');
if(!$local){
    $backup=$argv[1]??'';
    if($backup!=='/tmp/courtvoro-faq-release/before.json'||!is_file($backup)){throw new RuntimeException('Production backup required.');}
    $snapshot=json_decode(file_get_contents($backup),true,512,JSON_THROW_ON_ERROR);
    if(!$page||$page->ID!==$snapshot['faq']['id']||hash('sha256',$page->post_content)!==$snapshot['faq']['content_sha256']){throw new RuntimeException('FAQ changed since review/backup.');}
}
$html=courtvoro_faq_content();
if(substr_count($html,'class="cv-faq-item"')!==40){throw new RuntimeException('Unexpected FAQ count.');}
if($local){
    $file='/tmp/courtvoro-faq-local-before.json';
    if(!file_exists($file)){file_put_contents($file,wp_json_encode(['page'=>$page,'meta'=>$page?get_post_meta($page->ID):[]],JSON_PRETTY_PRINT));chmod($file,0600);}
}
$kses=has_filter('content_save_pre','wp_filter_post_kses');
if($kses!==false){remove_filter('content_save_pre','wp_filter_post_kses',$kses);}
try {
    // Only this reviewed, generated CLI template may retain its search form controls.
    $id=wp_insert_post(wp_slash(['ID'=>$page?$page->ID:0,'post_type'=>'page','post_name'=>'faq','post_title'=>'FAQ','post_status'=>'publish','post_content'=>$html]),true);
} finally {if($kses!==false){add_filter('content_save_pre','wp_filter_post_kses',$kses);}}
if(is_wp_error($id)){throw new RuntimeException($id->get_error_message());}
update_post_meta($id,'_wp_page_template','page-templates/faq.php');
update_post_meta($id,'_courtvoro_faq_version','0.2.33');
echo wp_json_encode(['id'=>$id,'url'=>get_permalink($id),'questions'=>40,'topics'=>8,'version'=>'0.2.33','content_sha256'=>hash('sha256',get_post($id)->post_content)],JSON_UNESCAPED_SLASHES)."\n";
