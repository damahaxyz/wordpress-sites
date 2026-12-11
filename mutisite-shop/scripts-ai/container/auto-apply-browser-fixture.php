<?php
if(wp_get_environment_type()!=='local'){WP_CLI::error('Local only.');}
$key='aac_local_browser_fixture';$fixture=get_option($key);
if(($args[0]??'setup')==='cleanup'){
 if(!$fixture){WP_CLI::success('Nothing to clean.');return;}
 foreach(wc_get_orders(['status'=>'checkout-draft','limit'=>-1])as$draft){foreach($draft->get_items()as$item){if($item->get_product_id()===$fixture['product']){$draft->delete(true);break;}}}
 foreach($fixture['coupons']as$id){$c=new WC_Coupon($id);if($c->get_id()){$c->delete(true);}}
 if($fixture['product']){(new WC_Product($fixture['product']))->delete(true);}if(!empty($fixture['order'])){$o=wc_get_order($fixture['order']);if($o){$o->delete(true);}}
 foreach($fixture['prior']as$k=>$v){$v===null?delete_option($k):update_option($k,$v);}delete_option($key);sa_aacscwc_reschedule_offer_expiry();WP_CLI::success('Local fixture removed and settings restored.');return;
}
if($fixture){WP_CLI::error('Fixture already exists.');}
$fixture=['prior'=>[],'coupons'=>[],'product'=>0,'order'=>0];foreach(['sa_aacscwc_auto_apply_coupons','sa_aacscwc_legacy_codes','woocommerce_coming_soon','woocommerce_enable_coupons']as$k){$fixture['prior'][$k]=get_option($k,null);}update_option($key,$fixture,false);
try{
 foreach([['aac-qa-15','percent','15','99','198.99'],['aac-qa-20','percent','20','199',''],['aac-qa-manual','fixed_cart','10','','']]as[$code,$type,$amount,$min,$max]){$c=new WC_Coupon();$c->set_code($code);$c->set_discount_type($type);$c->set_amount($amount);$c->set_minimum_amount($min);$c->set_maximum_amount($max);$c->set_individual_use(true);$c->set_exclude_sale_items(false);$fixture['coupons'][]=$c->save();update_option($key,$fixture,false);}
 $p=new WC_Product_Simple();$p->set_name('AAC QA Jersey');$p->set_status('publish');$p->set_regular_price('129');$p->set_sale_price('99');$p->set_virtual(true);$p->set_tax_status('none');$p->set_description('<h2>Quality and fit</h2><p>Local coupon integration fixture.</p><table><tbody><tr><th>Team</th><td>Boston</td></tr><tr><th>Size</th><td>Standard</td></tr></tbody></table>');$fixture['product']=$p->save();update_option($key,$fixture,false);
 update_option('sa_aacscwc_auto_apply_coupons',array_slice($fixture['coupons'],0,2));update_option('woocommerce_enable_coupons','yes');update_option('woocommerce_coming_soon','no');
 $o=wc_create_order(['status'=>'pending']);$fixture['order']=$o->get_id();update_option($key,$fixture,false);$o->set_billing_email('aac-browser@example.invalid');$o->add_product($p,1);$o->apply_coupon('aac-qa-15');$o->calculate_totals();$o->save();
 echo wp_json_encode(['product_url'=>get_permalink($p->get_id()),'coupons'=>$fixture['coupons'],'order_received'=>$o->get_checkout_order_received_url(),'discount'=>$o->get_discount_total(),'total'=>$o->get_total()]).PHP_EOL;
}catch(Throwable$e){WP_CLI::error($e->getMessage());}
