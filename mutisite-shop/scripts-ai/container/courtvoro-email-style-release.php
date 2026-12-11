<?php
/** CLI release/rollback checks; no mail sends, customer reads or order writes. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit(1); }
require '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
set_exception_handler(static function(Throwable $e): void { fwrite(STDERR,$e->getMessage()."\n");exit(1); });
$target=wp_get_environment_type()==='local'?'http://www.brandx.local':'https://www.courtvoro.com';
if(get_current_blog_id()!==1 || home_url()!==$target || WC_VERSION!=='11.2.2' || get_option('stylesheet')!=='courtvoro'){throw new RuntimeException('Unexpected target, theme or WooCommerce version.');}
add_filter('pre_wp_mail','__return_false',PHP_INT_MAX);
add_filter('woocommerce_mail_callback',static fn()=>static fn()=>false,PHP_INT_MAX);
const CVE_PLUGIN='courtvoro-email-style/courtvoro-email-style.php';
const CVE_KEYS=['cve_email_branding_enabled','woocommerce_email_header_image','woocommerce_email_header_image_width','woocommerce_email_base_color','woocommerce_email_background_color','woocommerce_email_body_background_color','woocommerce_email_text_color','woocommerce_email_footer_text_color'];
function cve_values():array{$logo=add_query_arg('ver','1.0.0',set_url_scheme(plugins_url('courtvoro-email-style/assets/courtvoro-logo.png'),wp_parse_url(home_url('/'),PHP_URL_SCHEME)));return ['cve_email_branding_enabled'=>'yes','woocommerce_email_header_image'=>$logo,'woocommerce_email_header_image_width'=>'224','woocommerce_email_base_color'=>'#9b3a20','woocommerce_email_background_color'=>'#faf9f7','woocommerce_email_body_background_color'=>'#ffffff','woocommerce_email_text_color'=>'#22201e','woocommerce_email_footer_text_color'=>'#615c57'];}
function cve_state():array {
    global $wpdb;
    $emails=array_map(static fn($e)=>$e->id,WC()->mailer()->get_emails());
    $result=['network_plugins'=>get_site_option('active_sitewide_plugins'),'sites'=>[]];
    foreach(get_sites(['number'=>0]) as $site){
        switch_to_blog($site->blog_id);$options=[];$notifications=[];
        foreach(array_merge(CVE_KEYS,['stylesheet','template','blog_public','woocommerce_coming_soon','woocommerce_email_footer_text','woocommerce_email_header_alignment','woocommerce_email_font_family','woocommerce_feature_email_improvements_enabled','woocommerce_feature_block_email_editor_enabled']) as $key){$options[$key]=get_option($key,null);}
        foreach($emails as $id){$notifications[$id]=hash('sha256',wp_json_encode(get_option('woocommerce_'.$id.'_settings',[])));}
        $smtp=$wpdb->get_results("SELECT option_name,option_value FROM {$wpdb->options} WHERE option_name LIKE '%smtp%' OR option_name LIKE '%fluent%' ORDER BY option_name",ARRAY_A);
        $active=get_option('active_plugins',[]);sort($active);
        $result['sites'][]=['id'=>(int)$site->blog_id,'url'=>home_url(),'options'=>$options,'active_plugins'=>$active,'notifications_sha256'=>$notifications,'sender_sha256'=>hash('sha256',wp_json_encode([get_option('woocommerce_email_from_name'),get_option('woocommerce_email_from_address')])),'smtp_sha256'=>hash('sha256',wp_json_encode($smtp))];
        restore_current_blog();
    }
    return $result;
}
function cve_compare(array $before,array $after):void {
    if($before['network_plugins']!==$after['network_plugins']){throw new RuntimeException('Network activation changed.');}
    if(count($before['sites'])!==count($after['sites'])){throw new RuntimeException('Site set changed.');}
    foreach($before['sites'] as $index=>$old){
        $now=$after['sites'][$index];
        if($old['id']===1){
            foreach(cve_values() as $key=>$value){if(($now['options'][$key]??null)!==$value){throw new RuntimeException('Brand option mismatch: '.$key);}$now['options'][$key]=$old['options'][$key];}
            $now['active_plugins']=array_values(array_filter($now['active_plugins'],static fn($p)=>$p!==CVE_PLUGIN));
            $old['active_plugins']=array_values(array_filter($old['active_plugins'],static fn($p)=>$p!==CVE_PLUGIN));
        }
        if($old!==$now){throw new RuntimeException('Unexpected notification, SMTP, theme, visibility or other-store change: '.$old['id']);}
    }
}
$mode=$argv[1]??'';$dir=$argv[2]??'/tmp/cve-email-release';
if($dir!=='/tmp/cve-email-release'){throw new RuntimeException('Unexpected release directory.');}
if($mode==='state'){echo wp_json_encode(cve_state(),JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n";exit;}
if($mode==='apply'){
    $before=json_decode(file_get_contents($dir.'/before.json'),true,512,JSON_THROW_ON_ERROR);
    if(cve_state()!==$before){throw new RuntimeException('Settings changed after backup.');}
    if(\Automattic\WooCommerce\Utilities\FeaturesUtil::feature_is_enabled('block_email_editor')){throw new RuntimeException('Block editor needs separate review.');}
    if(is_plugin_active(CVE_PLUGIN)||is_plugin_active_for_network(CVE_PLUGIN)){throw new RuntimeException('Expected first installation.');}
    $r=activate_plugin(CVE_PLUGIN,'',false,true);if(is_wp_error($r)){throw new RuntimeException($r->get_error_message());}
    foreach(cve_values() as $key=>$value){update_option($key,$value);}
    wp_clean_plugins_cache(false);
    echo "A email branding enabled.\n";exit;
}
if($mode==='rollback'){
    $before=json_decode(file_get_contents($dir.'/before.json'),true,512,JSON_THROW_ON_ERROR);
    $old=current(array_filter($before['sites'],static fn($s)=>$s['id']===1));
    foreach(CVE_KEYS as $key){$v=$old['options'][$key];$v===null?delete_option($key):update_option($key,$v);}
    if(!in_array(CVE_PLUGIN,$old['active_plugins'],true)){deactivate_plugins(CVE_PLUGIN,true,false);}
    wp_clean_plugins_cache(false);
    if(cve_state()!==$before){throw new RuntimeException('Rollback settings comparison failed.');}
    echo "Original branding and plugin activation restored; SMTP and business settings unchanged.\n";exit;
}
if($mode==='verify'){
    $manifest=json_decode(file_get_contents($dir.'/manifest.json'),true,512,JSON_THROW_ON_ERROR);
    foreach($manifest['files'] as $name=>$hash){if(hash_file('sha256',WP_PLUGIN_DIR.'/courtvoro-email-style/'.$name)!==$hash){throw new RuntimeException('Runtime hash mismatch: '.$name);}}
    if(!is_plugin_active(CVE_PLUGIN)||is_plugin_active_for_network(CVE_PLUGIN)||!\CourtVoro\EmailStyle\Branding::enabled()){throw new RuntimeException('Activation mismatch.');}
    $data=get_plugin_data(WP_PLUGIN_DIR.'/'.CVE_PLUGIN,false,false);if($data['Version']!=='1.0.0'){throw new RuntimeException('Wrong version.');}
    $before=json_decode(file_get_contents($dir.'/before.json'),true,512,JSON_THROW_ON_ERROR);$after=cve_state();cve_compare($before,$after);
    $e=WC()->mailer()->get_emails()['WC_Email_Customer_Reset_Password'];
    $e->user_id=0;$e->user_login='preview';$e->user_display_name='Customer';$e->reset_key='preview-invalid';$e->email_type='html';
    $html=$e->style_inline($e->get_content_html());
    if(!str_contains($html,'class="cve-email"')||!str_contains($html,cve_values()['woocommerce_email_header_image'])||!str_contains($html,'#f48253')||str_contains($html,'#8526ff')){throw new RuntimeException('Production render mismatch.');}
    if(wp_get_environment_type()!=='local' && (str_contains($html,'brandx.local')||str_contains($html,'brandy.local')||str_contains($html,'brandz.local'))){throw new RuntimeException('Local URL leaked.');}
    file_put_contents($dir.'/production-render.html',$html);
    $e->email_type='plain';$plain=$e->get_content_plain();if(str_contains($plain,'cve-email')||str_contains($plain,'<table')){throw new RuntimeException('Plain email changed.');}
    file_put_contents($dir.'/after.json',wp_json_encode($after,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
    echo wp_json_encode(['passed'=>true,'version'=>'1.0.0','wp'=>get_bloginfo('version'),'wc'=>WC_VERSION,'installed_files'=>count($manifest['files']),'a_only'=>true,'notification_and_smtp_settings_unchanged'=>true,'other_stores_unchanged'=>true,'render_bytes'=>strlen($html),'logo'=>cve_values()['woocommerce_email_header_image'],'mail_sent'=>false],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n";exit;
}
throw new RuntimeException('Unknown mode.');
