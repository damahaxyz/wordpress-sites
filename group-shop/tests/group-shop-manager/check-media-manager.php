<?php
use GroupShop\Manager\{Brands,Stores};
use GroupShop\MediaManager\MediaLibrary as Library;
if(!defined('WP_CLI')||!WP_CLI||wp_get_environment_type()!=='local'||DB_NAME!=='gsm_qa'||!Brands::root()||!get_option('gsm_media_ready')){throw new RuntimeException('Private local media acceptance only');}
$path='/gsm-private/media-v010/fixture.json';$f=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);$checks=[];
$check=static function($ok,$name)use(&$checks){if(!$ok){throw new RuntimeException('FAIL: '.$name);}$checks[]=$name;};
$check((int)get_post_meta($f['page'],'_gsm_brand_id',true)===6,'Synthetic page has actual A ownership');
Stores::within(7,static function()use($f,$check){
 $set=wp_get_attachment_image_srcset($f['a'],'full');$check($set&&str_contains($set,'www.branda.local')&&!str_contains($set,'www.brandb.local'),'Cross-brand backend srcset uses owner domain');
 $check(str_starts_with(wp_get_attachment_url($f['a']),'http://www.branda.local/'),'Attachment canonical URL follows owner');
});
$a=$f['urls']['a'];$b=$f['urls']['b'];$bp=wp_parse_url($b,PHP_URL_PATH);
$html='<img src="'.$a.'"><img src="'.$b.'" srcset="'.$b.' 1000w"><div style="background:url('.$bp.')"></div><a href="'.$b.'">B</a><img src="https://example.invalid/external.png">';
$out=Library::content($html,6);$check(str_contains($out,$a)&&!str_contains($out,$b)&&!str_contains($out,$bp)&&str_contains($out,'https://example.invalid/external.png'),'Content strips foreign image/link/srcset/style and retains own/external media');
$backups=get_post_meta($f['a'],'_wp_attachment_backup_sizes',true);update_post_meta($f['a'],'_wp_attachment_backup_sizes',$backups+['qa-duplicate'=>reset($backups)]);
$check(Library::path_owner($f['backup_url'])===6,'Backup metadata change immediately refreshes exact file index');update_post_meta($f['a'],'_wp_attachment_backup_sizes',$backups);
$check(Library::relative('/wp-content/uploads/../wp-config.php')===null&&Library::relative('/wp-content/uploads/%2e%2e/wp-config.php')===null,'Traversal paths cannot become file index keys');
$check(!wp_delete_attachment($f['a'],true)&&get_post($f['a']),'Referenced product/page image cannot be permanently deleted');
$before=(int)get_post_meta($f['edition'],'_thumbnail_id',true);update_post_meta($f['edition'],'_thumbnail_id',$f['b']);$check((int)get_post_meta($f['edition'],'_thumbnail_id',true)===$before,'Direct thumbnail metadata cannot cross brand boundary');
$report=['passed'=>count($checks),'checks'=>$checks];file_put_contents('/gsm-private/media-v010/extra-runtime.json',wp_json_encode($report,JSON_PRETTY_PRINT));
if(WC()->session){remove_action('shutdown',[WC()->session,'save_data'],20);WC()->session->destroy_session();}
echo wp_json_encode($report,JSON_PRETTY_PRINT)."\n";
