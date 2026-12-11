<?php
if(!function_exists('mutisite_migrate_promotions')){WP_CLI::error('Activate mutisite-promotions first.');}
foreach(get_sites(['number'=>0])as$site){switch_to_blog($site->blog_id);try{
 if(mutisite_legacy_plugin_active()){WP_CLI::error('Deactivate old CourtVoro plugin for site '.$site->blog_id);}
 mutisite_migrate_promotions();
 foreach(get_posts(['post_type'=>'page','post_status'=>['publish','draft','private','pending','future'],'numberposts'=>-1])as$p){
  $content=str_replace(['[courtvoro_offers','[courtvoro_shipping_offer'],['[mutisite_offers','[mutisite_shipping_offer'],$p->post_content);
  if($content!==$p->post_content){$r=wp_update_post(['ID'=>$p->ID,'post_content'=>$content],true);if(is_wp_error($r)){WP_CLI::error($r->get_error_message());}}
 }
 mutisite_offers_changed();
 echo wp_json_encode(['site'=>$site->blog_id,'url'=>home_url('/'),'marked_coupons'=>mutisite_configured_coupon_ids(),'cards'=>mutisite_offer_cards(),'old_option'=>get_option('courtvoro_promotions')]).PHP_EOL;
}finally{restore_current_blog();}}
