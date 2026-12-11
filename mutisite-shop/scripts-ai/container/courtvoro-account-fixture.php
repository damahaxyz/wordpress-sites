<?php
/** Disposable customer and native orders for local account presentation QA. */
if(wp_get_environment_type()!=='local'){WP_CLI::error('Local only.');}
$key='cv_account_fixture';$fixture=get_option($key);
if(($args[0]??'setup')==='cleanup'){
 if(!$fixture){WP_CLI::success('Nothing to clean.');return;}
 foreach($fixture['orders']as$id){$o=wc_get_order($id);if($o){$o->delete(true);}}
 foreach($fixture['products']as$id){$p=wc_get_product($id);if($p){$p->delete(true);}}
 require_once ABSPATH.'wp-admin/includes/user.php';
 if(is_multisite()){require_once ABSPATH.'wp-admin/includes/ms.php';}
 foreach($fixture['users']as$id){if(is_multisite()){wpmu_delete_user($id);}else{wp_delete_user($id);}}
 foreach($fixture['prior']as$k=>$v){$v===null?delete_option($k):update_option($k,$v);}delete_option($key);WP_CLI::success('Local customers, orders and settings removed.');return;
}
if($fixture||username_exists('cv-account-qa-20261119')||username_exists('cv-account-other-20261119')){WP_CLI::error('Fixture/user already exists; do not overwrite.');}
$fixture=['users'=>[],'orders'=>[],'products'=>[],'prior'=>[]];foreach(['woocommerce_coming_soon','woocommerce_enable_myaccount_registration']as$k){$fixture['prior'][$k]=get_option($k,null);}update_option($key,$fixture,false);
foreach([['cv-account-qa-20261119','Alex','Jordan'],['cv-account-other-20261119','Other','Customer']]as[$login,$first,$last]){
 $id=wp_insert_user(['user_login'=>$login,'user_pass'=>'Cv-account-local-2026-QA-41!','user_email'=>$login.'@example.invalid','role'=>'customer','first_name'=>$first,'last_name'=>$last,'display_name'=>$first.' '.$last]);if(is_wp_error($id)){WP_CLI::error($id->get_error_message());}$fixture['users'][]=$id;update_option($key,$fixture,false);
 foreach(['billing','shipping']as$type){foreach(['first_name'=>$first,'last_name'=>$last,'address_1'=>'100 Example Street','city'=>'San Francisco','state'=>'CA','postcode'=>'94105','country'=>'US']as$field=>$value){update_user_meta($id,$type.'_'.$field,$value);}}
 update_user_meta($id,'billing_email',$login.'@example.invalid');
}
$p=new WC_Product_Simple();$p->set_name('Men’s Boston Celtics Icon Edition Swingman Custom Jersey – Kelly Green');$p->set_status('private');$p->set_regular_price('39.90');$p->set_virtual(true);$p->set_tax_status('none');$fixture['products'][]=$p->save();update_option($key,$fixture,false);
foreach($fixture['users']as$id){$o=wc_create_order(['customer_id'=>$id,'status'=>'pending']);$fixture['orders'][]=$o->get_id();update_option($key,$fixture,false);$line=$o->add_product($p,1);$item=$o->get_item($line);$item->add_meta_data('Size','M');$item->add_meta_data('product_personalization','007');$item->save();$o->calculate_totals();$o->save();}
update_option('woocommerce_coming_soon','no');
echo wp_json_encode(['user'=>$fixture['users'][0],'other_user'=>$fixture['users'][1],'order'=>$fixture['orders'][0],'other_order'=>$fixture['orders'][1],'login'=>'cv-account-qa-20261119','account'=>wc_get_page_permalink('myaccount')]).PHP_EOL;
