<?php
use GroupShop\Manager\{Brands,Stores,ProductVersions,Promotions as P,Schema,Identities};
use Trovesia\Plugin\Addon_Pricing;
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local' || DB_NAME !== 'gsm_qa' || !Brands::root() || GSM_VERSION !== '0.5.12') { throw new RuntimeException('Local promotion acceptance only'); }
foreach (Brands::registry() as $brand) { if (!str_ends_with($brand['domain'], '.local')) { throw new RuntimeException('Only .local fixture'); } }
global $wpdb;
$dir = '/gsm-private/promotions-v0512';
$path = $dir.'/fixture.json';
$mode = $args[0] ?? '';
$root = get_current_user_id();
$hashes = static function() use ($wpdb) {
    $result=[];
    foreach (['posts','postmeta','terms','termmeta','term_taxonomy','term_relationships','comments','commentmeta','users'] as $table) {
        $result[$table]=hash('sha256', serialize($wpdb->get_results("SELECT * FROM {$wpdb->$table} ORDER BY 1,2", ARRAY_A)));
    }
    foreach (['woocommerce_shipping_zones','woocommerce_shipping_zone_locations','woocommerce_shipping_zone_methods','wc_orders','wc_order_addresses','wc_order_operational_data','wc_orders_meta'] as $table) {
        $result[$table]=hash('sha256', serialize($wpdb->get_results("SELECT * FROM {$wpdb->prefix}$table ORDER BY 1,2", ARRAY_A)));
    }
    $result['identities']=hash('sha256',serialize($wpdb->get_results('SELECT * FROM '.Schema::table('identities').' ORDER BY user_id',ARRAY_A)));
    $result['media_files']=hash('sha256',serialize($wpdb->get_results("SELECT * FROM {$wpdb->prefix}gsm_media_files ORDER BY path_hash",ARRAY_A)));
    return $result;
};
$save = static function() use (&$f,$path) { file_put_contents($path,wp_json_encode($f)); chmod($path,0600); };
$check = static function($condition,$name) use (&$f,$save) { if (!$condition) { throw new RuntimeException('FAIL: '.$name); } $f['checks'][]=$name; $save(); };
$form = static function($brand,$changes=[]) {
    return array_replace(['gsm_promotions_complete'=>'1','revision'=>P::settings($brand)['revision'],'enabled'=>'1','show_banner'=>'1',
        'tiers'=>[['minimum'=>'99','percent'=>'15'],['minimum'=>'199','percent'=>'18'],['minimum'=>'299','percent'=>'20']],
        'start'=>'','end'=>'','free_mode'=>'custom','free_min'=>'99'], $changes);
};
$configure = static function($brand,$changes=[]) use ($form,&$f,$save,$root) {
    $user=get_current_user_id();wp_set_current_user($root);
    try { P::save($brand,$form($brand,$changes)); $f['expected_policies'][$brand]=P::settings($brand); $save(); }
    finally { wp_set_current_user($user); }
};
if ($mode === 'prepare') {
    if (file_exists($path)) { throw new RuntimeException('Inspect existing fixture before preparing'); }
    $f=['suffix'=>bin2hex(random_bytes(5)),'ids'=>[],'orders'=>[],'coupons'=>[],'users'=>[],'zones'=>[],'checks'=>[], 'hashes'=>$hashes(), 'banks'=>[], 'brands'=>Brands::registry(), 'expected_policies'=>[]];
    foreach (Brands::registry() as $id=>$_) { $f['banks'][$id]=Brands::raw_options((int)$id); }
    $save();
    $base=static function($key,$price) use (&$f,$save) {
        $p=new WC_Product_Simple();$p->set_name('QA_PROMO_'.$f['suffix'].'_'.$key);$p->set_regular_price($price);$p->set_status('draft');$p->save();
        $f[$key]=$p->get_id();$f['ids'][]=$p->get_id();$save();return $p->get_id();
    };
    $main=$base('base','100');$extra=$base('extra','20');
    foreach (['a'=>[6,$main],'b'=>[7,$main],'extra_a'=>[6,$extra]] as $key=>[$brand,$source]) {
        $id=ProductVersions::ensure_edition($source,$brand)['id'];$f[$key]=$id;$f['ids'][]=$id;$save();
        Stores::within($brand,static function()use($id){$p=wc_get_product($id);$p->set_status('publish');$p->save();});
    }
    $f['rule']=['id'=>'qa-promo-extra','product_id'=>$f['extra_a'],'title'=>'QA add-on','selection_group'=>'','group_title'=>'','group_description'=>'','pricing_mode'=>'fixed','fixed_price'=>5,'compare_at_price'=>20,'discount_percent'=>0,'quantity'=>1,'allowed_values'=>[],'default_selected'=>false];
    Stores::within(6,static function()use(&$f){update_post_meta($f['a'],'_trovesia_addon_rules',[$f['rule']]);});
    foreach (['a'=>6,'b'=>7] as $key=>$brand) {
        Stores::within($brand,static function()use($key,$brand,&$f,$save){
            $c=new WC_Coupon();$c->set_code('qa-promo-'.$key.'-'.$f['suffix']);$c->set_discount_type('percent');$c->set_amount(10);$c->update_meta_data('_gsm_brand_id',$brand);$c->save();
            $f['coupon_'.$key]=$c->get_code();$f['coupons'][]=$c->get_id();$save();
        });
    }
    // Synthetic zone is deliberately limited to an unused country and cleaned by exact ID.
    $zone=new WC_Shipping_Zone();$zone->set_zone_name('QA_PROMO_'.$f['suffix']);$zone->set_zone_order(0);$zone->add_location('AQ','country');$zone->save();
    $f['zones'][]=$zone->get_id();$save();
    $f['flat']=$zone->add_shipping_method('flat_rate');$f['free']=$zone->add_shipping_method('free_shipping');$save();
    update_option('woocommerce_flat_rate_'.$f['flat'].'_settings',['title'=>'QA Standard','cost'=>'5','tax_status'=>'none']);
    update_option('woocommerce_free_shipping_'.$f['free'].'_settings',['title'=>'QA Free shipping','requires'=>'min_amount','min_amount'=>'150','ignore_discounts'=>'no']);
    $configure(6);$configure(7,['tiers'=>[['minimum'=>'100','percent'=>'25']],'free_min'=>'200']);
    $login='qa-promo-'.$f['suffix'];$password=wp_generate_password(28,true,false);
    $id=wp_insert_user(['user_login'=>$login,'user_pass'=>$password,'user_email'=>$login.'@example.invalid']);
    if (is_wp_error($id)) { throw new RuntimeException('Cannot prepare synthetic employee'); }
    $f['users'][]=$id;update_user_meta($id,'_gsm_brand_roles',[6=>'administrator']);$f['staff']=['id'=>$id,'login'=>$login,'password'=>$password];$save();
    $check(P::settings(6)['tiers'][0]['percent']==='15.00' && P::settings(7)['tiers'][0]['percent']==='25.00','Independent brand policies');
    $out=['prepared'=>true,'passed'=>count($f['checks'])];
} elseif (in_array($mode,['runtime','http-prepare','cleanup'],true)) {
    if (!file_exists($path)) { throw new RuntimeException('Prepare a fresh fixture first'); }
    $f=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
    if (!preg_match('/^[a-f0-9]{10}$/D',$f['suffix'])) { throw new RuntimeException('Bad fixture'); }
    foreach ($f['expected_policies'] as $brand=>$policy) { $restored=$mode==='cleanup'&&P::settings((int)$brand)===array_replace(['enabled'=>false,'tiers'=>[],'start'=>'','end'=>'','show_banner'=>true,'free_mode'=>'inherit','free_min'=>'','revision'=>'initial'],(array)($f['banks'][$brand][P::OPTION]??[]));if (P::settings((int)$brand)!==$policy&&!$restored) { throw new RuntimeException('Concurrent policy edit; inspect before continuing'); } }
    if ($mode==='runtime') {
        $f['checks']=['Independent brand policies'];$save();
        $reject=static function($changes,$name)use($form,$check){$before=P::settings(6);$thrown=false;try{P::save(6,$form(6,$changes));}catch(Throwable $e){$thrown=true;}$check($thrown&&P::settings(6)===$before,$name);};
        $reject(['gsm_promotions_complete'=>''],'Incomplete form rejected atomically');
        $reject(['revision'=>'stale'],'Concurrent form revision rejected');
        $reject(['tiers'=>[['minimum'=>'99','percent'=>'15'],['minimum'=>'99','percent'=>'20']]],'Duplicate thresholds rejected');
        $reject(['tiers'=>[['minimum'=>'99','percent'=>'20'],['minimum'=>'199','percent'=>'15']]],'Decreasing benefit rejected');
        $reject(['tiers'=>[['minimum'=>'99','percent'=>'101']]],'Invalid percentage rejected');
        $reject(['free_min'=>'-1'],'Negative shipping threshold rejected');
        $reject(['free_min'=>'0.001'],'Excess currency precision rejected');
        $reject(['start'=>'2026-02-30T12:00'],'Invalid date rejected');
        $reject(['start'=>'2030-01-02T12:00','end'=>'2030-01-01T12:00'],'Inverted dates rejected');
        wp_set_current_user($f['staff']['id']);$denied=false;try{P::save(6,$form(6));}catch(Throwable $e){$denied=true;}wp_set_current_user($root);$check($denied,'Brand administrator cannot edit global promotion policy');
        wp_set_current_user(0);
        Stores::within(6,static function()use(&$f,$check,$configure){
            WC()->cart->empty_cart();
            foreach(['shipping','billing'] as $address){foreach(['country'=>'AQ','state'=>'QA','postcode'=>'00000','city'=>'QA City','address_1'=>'QA synthetic address','first_name'=>'QA','last_name'=>'Synthetic'] as $field=>$value){WC()->customer->{'set_'.$address.'_'.$field}($value);}}
            WC()->customer->set_calculated_shipping(true);
            // Scope the synthetic destination to its own zone in this PHP process only.
            // Existing overlapping zones keep their stored priority and all HTTP behavior.
            wp_cache_set(WC_Cache_Helper::get_cache_prefix('shipping_zones').'wc_shipping_zone_'.md5('AQ+QA+00000'),$f['zones'][0],'shipping_zones');
            $key=WC()->cart->add_to_cart($f['a']);WC()->cart->calculate_totals();
            $check(abs(WC()->cart->get_discount_total()-15)<0.001,'100 receives 15 percent off');
            $check(abs(WC()->cart->get_cart_contents_total()-85)<0.001,'Native item totals reflect automatic discount');
            $check(abs(WC()->cart->get_shipping_total()-5)<0.001,'Shipping threshold uses discounted 85 rather than original 100');
            $first=WC()->cart->get_applied_coupons()[0];
            for($n=0;$n<3;$n++){WC()->cart->calculate_totals();}
            $check(abs(WC()->cart->get_discount_total()-15)<0.001,'Repeated calculation does not compound discounts');
            WC()->cart->set_quantity($key,2);WC()->cart->calculate_totals();
            $check(abs(WC()->cart->get_discount_total()-36)<0.001 && count(WC()->cart->get_applied_coupons())===1,'Highest tier replaces prior tier rather than stacking');
            $check(abs(WC()->cart->get_shipping_total())<0.001,'Discounted 164 reaches store A free shipping');
            $rates=WC()->shipping()->get_packages()[0]['rates'];$check(count($rates)===1&&reset($rates)->get_method_id()==='free_shipping','Paid shipping hidden when free shipping qualifies');
            WC()->cart->set_quantity($key,1);WC()->cart->calculate_totals();$check(abs(WC()->cart->get_shipping_total()-5)<0.001,'Reducing cart invalidates cached free shipping');
            $check(WC()->cart->apply_coupon($f['coupon_a']),'Valid manual coupon accepted while automatic coupon is active');WC()->cart->calculate_totals();
            $check(WC()->cart->get_applied_coupons()===[$f['coupon_a']]&&abs(WC()->cart->get_discount_total()-10)<0.001,'Manual coupon replaces automatic discount');
            WC()->cart->remove_coupon($f['coupon_a']);WC()->cart->calculate_totals();$check(abs(WC()->cart->get_discount_total()-15)<0.001,'Removing manual coupon restores automatic promotion');
            $check(!WC()->cart->apply_coupon($f['coupon_b']),'Foreign manual coupon rejected');
            WC()->cart->empty_cart();$_POST=['trovesia_addons'=>['qa-promo-extra']];$key=WC()->cart->add_to_cart($f['a']);$_POST=[];WC()->cart->calculate_totals();
            $check(count(WC()->cart->get_cart())===2&&abs(P::subtotal(WC()->cart)-100)<0.001,'Add-on price does not increase tier qualifying subtotal');
            $check(abs(WC()->cart->get_discount_total()-15)<0.001&&abs(WC()->cart->get_cart_contents_total()-90)<0.001,'Add-on fixed price remains undiscounted');
            WC()->cart->add_to_cart($f['extra_a']);WC()->cart->calculate_totals();$check(abs(WC()->cart->get_discount_total()-18)<0.001,'Same product purchased normally receives discount independently of add-on line');
            $configure(6,['free_min'=>'80']);WC()->cart->calculate_totals();$check(abs(WC()->cart->get_shipping_total())<0.001,'Changing store threshold invalidates shipping cache');
            $configure(6,['free_mode'=>'disabled']);WC()->cart->calculate_totals();$check(abs(WC()->cart->get_shipping_total()-5)<0.001,'Disabled store free shipping keeps shared paid rate');
            $configure(6,['free_mode'=>'inherit']);WC()->cart->calculate_totals();$check(abs(WC()->cart->get_shipping_total()-5)<0.001,'Inherited original zone threshold remains effective');
            $configure(6,['start'=>'2030-01-01T00:00']);WC()->cart->calculate_totals();$check(WC()->cart->get_discount_total()==0,'Future promotion does not apply');
            $configure(6,['end'=>'2020-01-01T00:00']);WC()->cart->calculate_totals();$check(WC()->cart->get_discount_total()==0,'Expired promotion is removed');
            $configure(6);WC()->cart->empty_cart();$key=WC()->cart->add_to_cart($f['a']);WC()->cart->calculate_totals();
            $order_id=WC()->checkout()->create_order(['payment_method'=>'','billing_email'=>'qa-promo@example.invalid','billing_first_name'=>'QA','billing_last_name'=>'Synthetic']);
            if(is_wp_error($order_id)){throw new RuntimeException('Synthetic native checkout failed');}$order=wc_get_order($order_id);$f['orders'][]=$order_id;
            $check($order->get_meta('_gsm_promotion_snapshot')['discount']==='15.00','Order stores brand tier and discount snapshot');
            $coupons=$order->get_items('coupon');$check(count($coupons)===1&&abs(reset($coupons)->get_discount()-15)<0.001,'Native checkout persists coupon discount line');
            $lines=$order->get_items('line_item');$check(count($lines)===1&&abs(reset($lines)->get_total()-85)<0.001,'Native checkout persists discounted product line');
            $original=$order->get_meta('_gsm_promotion_snapshot');$configure(6,['tiers'=>[['minimum'=>'99','percent'=>'30']]]);WC()->cart->calculate_totals();P::order_snapshot($order);$check($order->get_meta('_gsm_promotion_snapshot')===$original,'Existing order snapshot remains historical after configuration change');
            $draft=new WC_Order();$draft->set_status('checkout-draft');$draft->update_meta_data('_gsm_store_id',6);P::order_snapshot($draft);$draft->save();$f['orders'][]=$draft->get_id();
            $configure(6);WC()->cart->calculate_totals();P::order_snapshot($draft);$check($draft->get_meta('_gsm_promotion_snapshot')['percent']==='15.00','Store API draft snapshot follows current cart policy');
            $foreign=Stores::within(7,static fn()=>(new WC_Coupon($first))->is_valid());$check(!$foreign,'Internal A coupon code cannot be used on B');
            WC()->cart->empty_cart();
        });
        Stores::within(7,static function()use(&$f,$check){WC()->cart->empty_cart();WC()->cart->add_to_cart($f['b']);WC()->cart->calculate_totals();$check(abs(WC()->cart->get_discount_total()-25)<0.001,'Brand B applies its own 25 percent tier');WC()->cart->empty_cart();});
        Stores::within(6,static function()use(&$f,$check){
            $key=WC()->cart->add_to_cart($f['a']);$product=WC()->cart->cart_contents[$key]['data'];
            foreach(['98.99'=>0,'99'=>14.85,'198.99'=>29.85,'199'=>35.82,'299'=>59.8] as $amount=>$expected){$product->set_price((string)$amount);WC()->cart->calculate_totals();$check(abs(WC()->cart->get_discount_total()-$expected)<0.011,'Threshold boundary '.$amount);}
            WC()->cart->empty_cart();
        });
        $configure(6);$configure(7,['tiers'=>[['minimum'=>'100','percent'=>'25']],'free_min'=>'200']);
        $out=['version'=>GSM_VERSION,'passed'=>count($f['checks']),'checks'=>$f['checks']];file_put_contents($dir.'/runtime.json',wp_json_encode($out,JSON_PRETTY_PRINT));$save();
    } elseif ($mode==='http-prepare') {
        if(!empty($f['pages'])){throw new RuntimeException('HTTP pages already prepared');}
        $f['pages']=[];$f['page_bindings']=[];
        foreach([6,7] as $brand){Stores::within($brand,static function()use($brand,&$f,$save){
            foreach(['cart'=>'[woocommerce_cart]','checkout'=>'[woocommerce_checkout]','blocks'=>'<!-- wp:woocommerce/cart --><div class="wp-block-woocommerce-cart alignwide"><!-- wp:woocommerce/filled-cart-block --><div class="wp-block-woocommerce-filled-cart-block"><!-- wp:woocommerce/cart-items-block --><div class="wp-block-woocommerce-cart-items-block"><!-- wp:woocommerce/cart-line-items-block /--></div><!-- /wp:woocommerce/cart-items-block --><!-- wp:woocommerce/cart-totals-block --><div class="wp-block-woocommerce-cart-totals-block"><!-- wp:woocommerce/cart-order-summary-block --><div class="wp-block-woocommerce-cart-order-summary-block"><!-- wp:woocommerce/cart-order-summary-totals-block /--></div><!-- /wp:woocommerce/cart-order-summary-block --></div><!-- /wp:woocommerce/cart-totals-block --></div><!-- /wp:woocommerce/filled-cart-block --><!-- wp:woocommerce/empty-cart-block --><div class="wp-block-woocommerce-empty-cart-block"><!-- wp:paragraph --><p>Empty cart</p><!-- /wp:paragraph --></div><!-- /wp:woocommerce/empty-cart-block --></div><!-- /wp:woocommerce/cart -->'] as $key=>$content){
                if($key==='blocks'&&$brand!==6){continue;}
                $id=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'QA_PROMO_'.$f['suffix'].'_'.$key.'_'.$brand,'post_name'=>'qa-promo-'.$f['suffix'].'-'.$key,'post_content'=>$content,'meta_input'=>['_gsm_brand_id'=>$brand,'_gsm_public_slug'=>'qa-promo-'.$f['suffix'].'-'.$key]],true);
                if(is_wp_error($id)){throw new RuntimeException('Cannot prepare synthetic cart page');}
                $f['pages'][]=$id;$f['urls'][$brand][$key]=get_permalink($id);$save();
                if($key!=='blocks'){$option='woocommerce_'.$key.'_page_id';Brands::set_option($brand,$option,$id);$f['page_bindings'][$brand][$option]=$id;$save();}
            }
        });}
        $f['urls'][6]['product']=Stores::within(6,static fn()=>get_permalink($f['a']));$f['urls'][7]['product']=Stores::within(7,static fn()=>get_permalink($f['b']));$save();
        $out=['prepared_http_pages'=>count($f['pages'])];
    } else {
        $business_bank=static function($bank){foreach(['trovesia_page_cache_generation','trovesia_page_cache_last_purged_at','trovesia_page_cache_last_reason'] as $key){unset($bank[$key]);}return $bank;};
        $restore=[];
        foreach([6,7] as $brand){
            $current=Brands::raw_options($brand);$before=$f['banks'][$brand];
            if(array_key_exists(P::OPTION,$before)){$current[P::OPTION]=$before[P::OPTION];}else{unset($current[P::OPTION]);}
            foreach($f['page_bindings'][$brand]??[] as $key=>$id){if(($current[$key]??0)!==$id&&($current[$key]??0)!==($before[$key]??0)){throw new RuntimeException('Concurrent page binding change');}if(array_key_exists($key,$before)){$current[$key]=$before[$key];}else{unset($current[$key]);}}
            if($business_bank($current)!==$business_bank($before)){throw new RuntimeException('Concurrent brand business settings change; do not restore snapshot');}
            $restore[$brand]=$current;
        }
        foreach($f['ids'] as $id){$p=get_post($id);if($p&&!str_starts_with($p->post_title,'QA_PROMO_'.$f['suffix'].'_')){throw new RuntimeException('Unexpected product cleanup target');}}
        foreach($f['zones'] as $id){$name=$wpdb->get_var($wpdb->prepare("SELECT zone_name FROM {$wpdb->prefix}woocommerce_shipping_zones WHERE zone_id=%d",$id));if($name!==null&&$name!=='QA_PROMO_'.$f['suffix']){throw new RuntimeException('Unexpected shipping zone');}}
        foreach($f['orders'] as $id){$o=wc_get_order($id);if($o&&($o->get_customer_id()||!$o->get_meta('_gsm_promotion_snapshot'))){throw new RuntimeException('Unexpected order cleanup target');}}
        $references=$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}woocommerce_order_itemmeta WHERE meta_key IN ('_product_id','_variation_id') AND meta_value IN (".implode(',',array_map('intval',$f['ids'])).") AND order_item_id IN (SELECT order_item_id FROM {$wpdb->prefix}woocommerce_order_items WHERE order_id NOT IN (".implode(',',array_map('intval',$f['orders']?:[0])).'))');
        if($references){throw new RuntimeException('Synthetic products referenced by another order');}
        Brands::unscoped(static function()use($f){foreach($f['orders'] as $id){$o=wc_get_order($id);if($o){$o->delete(true);}}foreach(array_reverse($f['ids']) as $id){$p=wc_get_product($id);if($p){$p->delete(true);}}foreach($f['coupons'] as $id){$c=new WC_Coupon($id);if(!$c->get_id()){continue;}if(!str_contains($c->get_code(),$f['suffix'])){throw new RuntimeException('Unexpected coupon');}$c->delete(true);}});
        // HPOS may leave order-note comments after deleting a scoped draft/order.
        // Only exact fixture order IDs are eligible; no comment content is inspected or logged.
        if($f['orders']){$notes=$wpdb->get_col("SELECT comment_ID FROM {$wpdb->comments} WHERE comment_type='order_note' AND comment_post_ID IN (".implode(',',array_map('intval',$f['orders'])).')');Brands::unscoped(static function()use($notes){foreach($notes as $id){wp_delete_comment((int)$id,true);}});}
        foreach($f['pages']??[] as $id){if(!get_post($id)){continue;}if(!str_starts_with(get_the_title($id),'QA_PROMO_'.$f['suffix'].'_')){throw new RuntimeException('Unexpected page');}wp_delete_post($id,true);}
        foreach($f['zones'] as $id){if($wpdb->get_var($wpdb->prepare("SELECT zone_id FROM {$wpdb->prefix}woocommerce_shipping_zones WHERE zone_id=%d",$id))){(new WC_Shipping_Zone($id))->delete();}}
        foreach(['flat_rate'=>$f['flat'],'free_shipping'=>$f['free']] as $method=>$id){delete_option('woocommerce_'.$method.'_'.$id.'_settings');}
        require_once ABSPATH.'wp-admin/includes/user.php';foreach($f['users'] as $id){if(!get_userdata($id)){continue;}if(!str_contains(Identities::alias($id),$f['suffix'])){throw new RuntimeException('Unexpected employee');}wp_delete_user($id);}
        foreach($restore as $brand=>$bank){update_option('gsm_brand_options_'.$brand,$bank,false);}
        // Remove only sessions containing the exact synthetic IDs, using unserialize without classes.
        foreach($wpdb->get_results("SELECT session_key,session_value FROM {$wpdb->prefix}woocommerce_sessions",ARRAY_A) as $row){$data=@unserialize($row['session_value'],['allowed_classes'=>false]);$cart=@unserialize($data['cart']??'', ['allowed_classes'=>false]);foreach(is_array($cart)?$cart:[] as $line){if(in_array((int)($line['product_id']??0),$f['ids'],true)){$wpdb->delete($wpdb->prefix.'woocommerce_sessions',['session_key'=>$row['session_key']]);break;}}}
        $check($hashes()===$f['hashes'],'Original nine business/identity tables, shipping tables, HPOS rows and media/identity indexes preserved');
        $banks=[];foreach(Brands::registry() as $id=>$_){$banks[$id]=$business_bank(Brands::raw_options((int)$id));}$check($banks===array_map($business_bank,$f['banks'])&&Brands::registry()===$f['brands'],'All seven original brand business settings and registry preserved; cache purge records remain current');
        Stores::purge();$out=['cleaned_products'=>count($f['ids']),'cleaned_orders'=>count($f['orders']),'cleaned_coupons'=>count($f['coupons']),'cleaned_zones'=>count($f['zones']),'cleaned_users'=>count($f['users']),'passed'=>count($f['checks']),'checks'=>$f['checks']];file_put_contents($dir.'/cleanup.json',wp_json_encode($out,JSON_PRETTY_PRINT));unlink($path);
    }
} else { throw new RuntimeException('Use prepare, runtime, or cleanup'); }
if(WC()->session){remove_action('shutdown',[WC()->session,'save_data'],20);WC()->session->destroy_session();}
echo wp_json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE),"\n";
