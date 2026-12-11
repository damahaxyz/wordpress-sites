<?php
/** Reversible local checkout fixture; never run on production. */
if(wp_get_environment_type()!=='local'){WP_CLI::error('Local only.');}
$key='cv_checkout_fixture';$fixture=get_option($key);
if(($args[0]??'setup')==='cleanup'){
 if(!$fixture){WP_CLI::success('No checkout fixture.');return;}
 foreach(wc_get_orders(['limit'=>-1,'type'=>'shop_order','status'=>array_merge(array_keys(wc_get_order_statuses()),['wc-checkout-draft'])])as$order){foreach($order->get_items()as$item){if(in_array($item->get_product_id(),$fixture['products'],true)){$order->delete(true);break;}}}
 foreach($fixture['coupons']as$id){$c=new WC_Coupon($id);if($c->get_id()){$c->delete(true);}}
 foreach(array_reverse($fixture['products'])as$id){$p=wc_get_product($id);if($p){$p->delete(true);}}
 if($fixture['image']){wp_delete_attachment($fixture['image'],true);}if($fixture['zone']){(new WC_Shipping_Zone($fixture['zone']))->delete();}
 foreach($fixture['prior']as$k=>$v){$v===null?delete_option($k):update_option($k,$v);}if($fixture['shipping_key']){delete_option($fixture['shipping_key']);}
 delete_option($key);sa_aacscwc_reschedule_offer_expiry();WP_CLI::success('Fixture, test orders and settings cleaned.');return;
}
if($fixture){WP_CLI::error('Fixture already exists.');}
$fixture=['prior'=>[],'products'=>[],'coupons'=>[],'image'=>0,'zone'=>0,'shipping_key'=>''];
foreach(['woocommerce_coming_soon','woocommerce_enable_coupons','sa_aacscwc_auto_apply_coupons','sa_aacscwc_legacy_codes','woocommerce_cod_settings','woocommerce_enable_guest_checkout','woocommerce_currency']as$k){$fixture['prior'][$k]=get_option($k,null);}update_option($key,$fixture,false);
require_once ABSPATH.'wp-admin/includes/file.php';require_once ABSPATH.'wp-admin/includes/media.php';require_once ABSPATH.'wp-admin/includes/image.php';
$source=get_theme_file_path('assets/courtside-jersey.webp');$upload=wp_upload_bits('checkout-qa-jersey.webp',null,file_get_contents($source));if($upload['error']){WP_CLI::error($upload['error']);}
$fixture['image']=wp_insert_attachment(['post_title'=>'Temporary checkout QA image','post_mime_type'=>'image/webp','post_status'=>'inherit'],$upload['file']);update_option($key,$fixture,false);wp_update_attachment_metadata($fixture['image'],wp_generate_attachment_metadata($fixture['image'],$upload['file']));
$p=new WC_Product_Variable();$p->set_name('Men’s Boston Celtics 2024 Icon Edition Fast Break Custom Jersey – Kelly Green');$p->set_status('publish');$p->set_image_id($fixture['image']);$p->update_meta_data('_msp_personalization_enabled','yes');$attribute=new WC_Product_Attribute();$attribute->set_name('Size');$attribute->set_options(['M','L']);$attribute->set_visible(true);$attribute->set_variation(true);$p->set_attributes([$attribute]);$fixture['products'][]=$p->save();update_option($key,$fixture,false);
foreach(['M','L']as$size){$v=new WC_Product_Variation();$v->set_parent_id($p->get_id());$v->set_status('publish');$v->set_attributes(['size'=>$size]);$v->set_regular_price('57.70');$v->set_sale_price('39.90');$v->set_tax_status('none');$fixture['products'][]=$v->save();update_option($key,$fixture,false);}WC_Product_Variable::sync($p->get_id());
$second=new WC_Product_Simple();$second->set_name('Men’s Ben Simmons Brooklyn Nets #10 2020–21 Earned Edition Swingman Jersey – Black');$second->set_status('publish');$second->set_regular_price('79.90');$second->set_sale_price('58.80');$second->set_tax_status('none');$second->set_image_id($fixture['image']);$fixture['products'][]=$second->save();update_option($key,$fixture,false);
foreach([['checkout-qa-15','15','99','198.99'],['checkout-qa-20','20','199','']]as[$code,$amount,$min,$max]){$c=new WC_Coupon();$c->set_code($code);$c->set_status('publish');$c->set_discount_type('percent');$c->set_amount($amount);$c->set_minimum_amount($min);$c->set_maximum_amount($max);$c->set_individual_use(true);$c->set_exclude_sale_items(false);$fixture['coupons'][]=$c->save();update_option($key,$fixture,false);}
$zone=new WC_Shipping_Zone();$zone->set_zone_name('Temporary Checkout QA US');$zone->set_zone_order(0);$zone->add_location('US','country');$fixture['zone']=$zone->save();update_option($key,$fixture,false);$method=$zone->add_shipping_method('free_shipping');$fixture['shipping_key']='woocommerce_free_shipping_'.$method.'_settings';update_option($key,$fixture,false);update_option($fixture['shipping_key'],['enabled'=>'yes','requires'=>'min_amount','min_amount'=>'29.9','ignore_discounts'=>'no']);
update_option('woocommerce_cod_settings',['enabled'=>'yes','title'=>'Pay on delivery','description'=>'Pay when your order arrives. This is a local checkout test.','enable_for_methods'=>[],'enable_for_virtual'=>'yes']);update_option('woocommerce_coming_soon','no');update_option('woocommerce_enable_guest_checkout','yes');update_option('woocommerce_enable_coupons','yes');update_option('woocommerce_currency','USD');update_option('sa_aacscwc_auto_apply_coupons',$fixture['coupons']);
echo wp_json_encode(['product'=>get_permalink($p->get_id()),'second'=>get_permalink($second->get_id()),'variation'=>$fixture['products'][1],'simple'=>$second->get_id()]).PHP_EOL;
