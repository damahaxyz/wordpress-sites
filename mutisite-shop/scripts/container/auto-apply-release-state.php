<?php
/** Read-only release snapshot; callable with php in the production container. */
require_once __DIR__ . '/auto-apply-release-bootstrap.php';
if (!function_exists('deactivate_plugins')) { require_once ABSPATH.'wp-admin/includes/plugin.php'; }
$state=['time'=>gmdate('c'),'wp'=>get_bloginfo('version'),'wc'=>WC_VERSION,'network_plugins'=>get_site_option('active_sitewide_plugins'),'sites'=>[]];
foreach(get_sites(['number'=>0])as$site){switch_to_blog($site->blog_id);try{
 $coupons=[];foreach(get_posts(['post_type'=>'shop_coupon','post_status'=>['publish','draft','private','pending','future','trash'],'numberposts'=>-1,'fields'=>'ids','meta_key'=>'_mutisite_promotion_enabled','meta_value'=>'yes'])as$id){$c=new WC_Coupon($id);$coupons[$id]=['code'=>$c->get_code(),'status'=>$c->get_status(),'type'=>$c->get_discount_type(),'amount'=>$c->get_amount(),'minimum'=>$c->get_minimum_amount(),'maximum'=>$c->get_maximum_amount(),'individual'=>$c->get_individual_use(),'exclude_sale'=>$c->get_exclude_sale_items(),'usage_count'=>$c->get_usage_count(),'expiry'=>$c->get_date_expires()?->getTimestamp(),'meta'=>get_post_meta($id)];}
 $options=[];foreach(['active_plugins','stylesheet','sa_aacscwc_auto_apply_coupons','sa_aacscwc_migration_version','sa_aacscwc_legacy_codes','mutisite_promotions_legacy_codes','mutisite_promotions_migration_version','woocommerce_currency','woocommerce_coming_soon']as$key){$options[$key]=get_option($key,null);}
 $state['sites'][]=['id'=>(int)$site->blog_id,'url'=>home_url('/'),'options'=>$options,'marked_coupons'=>$coupons,'cart_page'=>wc_get_page_id('cart'),'checkout_page'=>wc_get_page_id('checkout'),'old_cron'=>wp_next_scheduled('mutisite_offers_expired'),'new_cron'=>wp_next_scheduled('sa_aacscwc_offers_expired'),'cards'=>function_exists('sa_aacscwc_offer_cards')?sa_aacscwc_offer_cards():(function_exists('mutisite_offer_cards')?mutisite_offer_cards():null)];
}finally{restore_current_blog();}}
echo wp_json_encode($state,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
