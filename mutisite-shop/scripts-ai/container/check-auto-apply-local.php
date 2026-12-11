<?php
/** Disposable integration tests for the local Auto Apply Coupons fork. */
if (wp_get_environment_type() !== 'local' || !function_exists('sa_aacscwc_sync_cart_promotion') || sa_aacscwc_old_engine_active()) { WP_CLI::error('Use local environment with only the new engine active.'); }
class AAC_Test_Session extends WC_Session {
    public function __construct(){ $this->_customer_id='aac-test-'.get_current_blog_id(); }
    public function has_session(){return false;}
    public function save_data($old_session_key=0){}
    public function set_customer_session_cookie($set){}
}
$assert=static function($ok,$msg){if(!$ok){throw new RuntimeException($msg);}echo "PASS: $msg\n";};
$keys=['sa_aacscwc_auto_apply_coupons','sa_aacscwc_legacy_codes','sa_aacscwc_migration_version','woocommerce_enable_coupons'];
$prior=[];foreach($keys as$key){$prior[$key]=get_option($key,null);}
$ids=[];$product=null;$post=$_POST;$get=$_GET;$user=get_current_user_id();$order=null;
$cart_before=WC()->cart;$session_before=WC()->session;$customer_before=WC()->customer;
$make=static function($min,$max,$amount,$type='percent')use(&$ids){$c=new WC_Coupon();$c->set_code('aac-test-'.wp_generate_password(10,false));$c->set_status('publish');$c->set_discount_type($type);$c->set_amount($amount);$c->set_minimum_amount($min);$c->set_maximum_amount($max);$c->set_individual_use(true);$c->set_exclude_sale_items(false);$ids[]=$c->save();return$c;};
try {
    $low=$make('99','198.99','15');$high=$make('199','','20');$manual=$make('0','','10','fixed_cart');
    $draft=$make('0','','30');$draft->set_status('draft');$draft->save();
    $low->update_meta_data('_mutisite_promotion_enabled','yes');$low->update_meta_data('_mutisite_promotion_managed','yes');$low->save_meta_data();
    update_option('sa_aacscwc_auto_apply_coupons',(string)$high->get_id());delete_option('sa_aacscwc_migration_version');
    sa_aacscwc_migrate_promotions();
    $assert(count(sa_aacscwc_configured_coupon_ids())===2,'Scalar upstream option and old metadata migrate into a single array');
    update_option('sa_aacscwc_auto_apply_coupons',[]);sa_aacscwc_migrate_promotions();
    $assert(!sa_aacscwc_configured_coupon_ids(),'Migration is idempotent and does not re-enable cleared choices');
    $engine=SA_AACSCWC_Auto_Apply_Coupons::get_instance();
    require_once WC_ABSPATH.'includes/admin/class-wc-admin-settings.php';
    $selection=[$low->get_id(),$high->get_id()];update_option('sa_aacscwc_auto_apply_coupons',$selection);
    $_GET['tab']=$engine::$tab_slug;$_POST=['sa_aacscwc_security'=>wp_create_nonce('sa_aacscwc_auto_apply_coupons_settings'),'sa_aacscwc_auto_apply_coupons'=>[]];wp_set_current_user(0);$engine->sa_aacscwc_save_admin_settings();
    $assert(sa_aacscwc_configured_coupon_ids()===$selection,'Unauthorised settings save rejected');
    $admins=get_users(['role'=>'administrator','number'=>1,'fields'=>'ID']);wp_set_current_user($admins[0]);$_POST['sa_aacscwc_security']='invalid';$engine->sa_aacscwc_save_admin_settings();
    $assert(sa_aacscwc_configured_coupon_ids()===$selection,'Bad nonce rejected');
    $_POST['sa_aacscwc_security']=wp_create_nonce('sa_aacscwc_auto_apply_coupons_settings');$_POST['sa_aacscwc_auto_apply_coupons']=[$low->get_id(),$low->get_id(),$high->get_id()];$engine->sa_aacscwc_save_admin_settings();
    $assert(sa_aacscwc_configured_coupon_ids()===$selection,'Authorised multiselect save deduplicates IDs');
    $_POST['sa_aacscwc_auto_apply_coupons']=[$manual->get_id()];$engine->sa_aacscwc_save_admin_settings();$assert(sa_aacscwc_configured_coupon_ids()===$selection,'Fixed coupon cannot enter public tier selection');
    $_POST['sa_aacscwc_auto_apply_coupons']=[$draft->get_id()];$engine->sa_aacscwc_save_admin_settings();$assert(sa_aacscwc_configured_coupon_ids()===$selection,'Draft coupon rejected');
    $_POST['sa_aacscwc_auto_apply_coupons']='malformed';$engine->sa_aacscwc_save_admin_settings();$assert(sa_aacscwc_configured_coupon_ids()===$selection,'Malformed settings payload leaves selection unchanged');
    ob_start();$engine->sa_aacscwc_auto_apply_settings_page();$html=ob_get_clean();$assert(str_contains($html,'multiple="multiple"')&&str_contains($html,'name="sa_aacscwc_auto_apply_coupons[]"')&&substr_count($html,'selected=')>=2,'Native settings render a populated multiple selector');
    ob_start();do_action('woocommerce_coupon_options',$low->get_id(),$low);$html=ob_get_clean();$assert(!str_contains($html,'mutisite_promotion_nonce'),'Old coupon checkbox is absent');
    wp_set_current_user(0);update_option('woocommerce_enable_coupons','yes');WC()->session=new AAC_Test_Session();WC()->customer=new WC_Customer(0,true);WC()->customer->set_shipping_country('US');WC()->cart=new WC_Cart();
    $product=new WC_Product_Simple();$product->set_name('Temporary AAC integration test');$product->set_status('publish');$product->set_virtual(true);$product->set_tax_status('none');$product->set_regular_price('300');$product->set_sale_price('99');$product->save();
    $cart=static function($amount,$expected,$code)use($product,$assert){$p=clone$product;$p->set_price($amount);WC()->cart->set_cart_contents(['test'=>['key'=>'test','product_id'=>$p->get_id(),'variation_id'=>0,'variation'=>[],'quantity'=>1,'data'=>$p,'data_hash'=>wc_get_cart_item_data_hash($p)]]);WC()->cart->calculate_totals();$assert(abs(WC()->cart->get_discount_total()-$expected)<0.005&&array_values(WC()->cart->get_applied_coupons())===($code?[$code]:[]),"Native cart $amount => $expected: ".wp_json_encode(["actual"=>WC()->cart->get_discount_total(),"codes"=>WC()->cart->get_applied_coupons(),"tracking"=>WC()->session->get("sa_aacscwc_auto_codes"),"expected_code"=>$code]));$response=rest_do_request(new WP_REST_Request('GET','/wc/store/v1/cart'));$data=json_decode(wp_json_encode($response->get_data()),true);$assert($response->get_status()===200&&(int)$data['totals']['total_discount']===(int)round($expected*100),'Store API returns the same native discount');};
    foreach([[98.99,0,''],[99,14.85,$low->get_code()],[198.99,29.85,$low->get_code()],[199,39.8,$high->get_code()],[250,50,$high->get_code()],[150,22.5,$low->get_code()],[0,0,'']]as[$amount,$expected,$code]){$cart($amount,$expected,$code);}
    $cart(150,22.5,$low->get_code());$shipping=new WC_Shipping_Free_Shipping();$shipping->requires='min_amount';$shipping->min_amount='140';$shipping->ignore_discounts='yes';$assert($shipping->is_available([]),'Native shipping before-discount threshold preserved');$shipping->ignore_discounts='no';$assert(!$shipping->is_available([]),'Native shipping after-discount threshold preserved');update_option('sa_aacscwc_auto_apply_coupons',[]);$cart(150,0,'');
    $assert(!str_contains(wp_json_encode(mutisite_offer_cards()),'15% OFF'),'Clear selection removes auto discount and public offer');
    update_option('sa_aacscwc_auto_apply_coupons',$selection);$cart(150,22.5,$low->get_code());
    WC()->cart->apply_coupon($manual->get_code());$cart(150,10,$manual->get_code());
    WC()->cart->remove_coupon($manual->get_code());WC()->cart->calculate_totals();$cart(150,22.5,$low->get_code());
    $manual->set_individual_use(false);$manual->save();$assert(WC()->cart->apply_coupon($manual->get_code()),'Non-exclusive manual coupon can replace exclusive automatic tier');$cart(150,10,$manual->get_code());
    WC()->cart->remove_coupon($manual->get_code());WC()->cart->calculate_totals();
    $low->set_minimum_amount('129');$low->set_amount('18');$low->save();$cart(128.99,0,'');$cart(129,23.22,$low->get_code());
    $assert(str_contains(do_shortcode('[mutisite_offers]'),'18% OFF')&&str_contains(do_shortcode('[sa_aacscwc_offers]'),'18% OFF'),'Legacy and new offer shortcodes share native coupon data');
    $old_code=$low->get_code();$low->set_code($old_code.'-renamed');$low->save();$cart(150,27,$low->get_code());$assert(in_array($old_code,(array)get_option('sa_aacscwc_legacy_codes'),true),'Rename keeps previous code for old sessions');
    $high->set_date_expires(time()-30);$high->save();$cart(250,0,'');$high->set_date_expires(time()+3600);$high->save();sa_aacscwc_reschedule_offer_expiry();$assert((int)wp_next_scheduled('sa_aacscwc_offers_expired')===$high->get_date_expires()->getTimestamp()+1,'Coupon expiry refresh scheduled');
    $high->set_usage_limit(1);$high->set_usage_count(1);$high->save();$cart(250,0,'');$high->set_usage_count(0);$high->save();
    $high->set_status('draft');$high->save();$cart(250,0,'');$high->set_status('publish');$high->save();
    update_option('woocommerce_enable_coupons','no');$cart(150,0,'');update_option('woocommerce_enable_coupons','yes');$cart(150,27,$low->get_code());
    WC()->cart->empty_cart(false);WC()->cart->calculate_totals();$assert(!WC()->cart->get_applied_coupons(),'Empty cart removes automatic coupon');
    // Actual Store API quantity mutation, not only a read of precomputed totals.
    $low->set_minimum_amount('99');$low->set_amount('15');$low->save();$key=WC()->cart->add_to_cart($product->get_id());WC()->cart->calculate_totals();
    $nonce_filter=static fn()=>true;add_filter('woocommerce_store_api_disable_nonce_check',$nonce_filter);
    foreach([[2,29.7],[3,59.4],[1,14.85]]as[$qty,$expected]){$req=new WP_REST_Request('POST','/wc/store/v1/cart/update-item');$req->set_param('key',$key);$req->set_param('quantity',$qty);$res=rest_do_request($req);$data=json_decode(wp_json_encode($res->get_data()),true);$assert($res->get_status()===200&&(int)($data['totals']['total_discount']??-1)===(int)round($expected*100),"Store API updates quantity to $qty and changes tier");}
    remove_filter('woocommerce_store_api_disable_nonce_check',$nonce_filter);
    // Old persisted cart migrates its source tracking, then clears an unselected coupon.
    WC()->session=new AAC_Test_Session();WC()->session->set('mutisite_promotions_auto_codes',[$low->get_code()]);update_option('sa_aacscwc_auto_apply_coupons',[]);$cart(150,0,'');$assert(!WC()->session->get('mutisite_promotions_auto_codes'),'Legacy session tracking consumed once');
    update_option('sa_aacscwc_auto_apply_coupons',$selection);$cache=\MutisiteShop\PageCache\Page_Cache::instance();$cache->flush();$generation=$cache->status()['generation'];update_option('sa_aacscwc_auto_apply_coupons',[]);$cache->flush();$assert($generation!==$cache->status()['generation'],'Selection changes invalidate page cache');update_option('sa_aacscwc_auto_apply_coupons',$selection);$cache->flush();
    $blog=get_current_blog_id();$cards=wp_json_encode(sa_aacscwc_offer_cards());$generation=$cache->status()['generation'];$saved_cart=WC()->cart;$saved_session=WC()->session;$saved_customer=WC()->customer;
    $other=array_values(array_filter(get_sites(['fields'=>'ids','number'=>0]),fn($id)=>(int)$id!==$blog))[0];switch_to_blog($other);
    $b_prior=[];foreach(array_merge($keys,['woocommerce_currency'])as$key){$b_prior[$key]=get_option($key,null);}$b_coupon=null;$b_product=null;
    try{
        $assert(!sa_aacscwc_configured_coupon_ids(),'Another store does not inherit A selection');
        $b_coupon=new WC_Coupon();$b_coupon->set_code($low->get_code());$b_coupon->set_status('publish');$b_coupon->set_minimum_amount('50');$b_coupon->set_discount_type('percent');$b_coupon->set_amount('7');$b_coupon->save();update_option('sa_aacscwc_auto_apply_coupons',[$b_coupon->get_id()]);update_option('woocommerce_currency','EUR');update_option('woocommerce_enable_coupons','yes');
        WC()->session=new AAC_Test_Session();WC()->customer=new WC_Customer(0,true);WC()->cart=new WC_Cart();$b_product=new WC_Product_Simple();$b_product->set_name('Temporary B AAC test');$b_product->set_status('publish');$b_product->set_virtual(true);$b_product->set_tax_status('none');$b_product->set_regular_price('100');$b_product->save();WC()->cart->add_to_cart($b_product->get_id());WC()->cart->calculate_totals();
        $assert(abs(WC()->cart->get_discount_total()-7)<0.005,'B same-code coupon uses B discount only');$assert(str_contains(wp_json_encode(sa_aacscwc_offer_cards(),JSON_UNESCAPED_UNICODE),'€'),'B display uses B currency');
        $b_coupon->set_date_expires(time()+3600);$b_coupon->save();switch_to_blog($blog);try{sa_aacscwc_reschedule_offer_expiry();}finally{restore_current_blog();}$assert((int)wp_next_scheduled('sa_aacscwc_offers_expired')===$b_coupon->get_date_expires()->getTimestamp()+1,'Cross-site shutdown schedules correct expiry');
    }finally{if($b_coupon){$b_coupon->delete(true);}if($b_product){$b_product->delete(true);}foreach($b_prior as$key=>$val){$val===null?delete_option($key):update_option($key,$val);}sa_aacscwc_reschedule_offer_expiry();$cache->flush();restore_current_blog();WC()->cart=$saved_cart;WC()->session=$saved_session;WC()->customer=$saved_customer;}
    $assert(wp_json_encode(sa_aacscwc_offer_cards())===$cards&&$cache->status()['generation']===$generation,'B changes do not alter A offers or cache');
    echo "All Auto Apply Coupons integration checks passed.\n";
}finally{
    $_POST=$post;$_GET=$get;wp_set_current_user($user);
    if($order){$order->delete(true);}foreach($ids as$id){$c=new WC_Coupon($id);if($c->get_id()){$c->delete(true);}}if($product){$product->delete(true);}
    foreach($prior as$key=>$val){$val===null?delete_option($key):update_option($key,$val);}sa_aacscwc_reschedule_offer_expiry();
    WC()->cart=$cart_before;WC()->session=$session_before;WC()->customer=$customer_before;
}
