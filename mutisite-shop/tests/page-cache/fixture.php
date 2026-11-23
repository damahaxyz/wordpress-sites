<?php
use MutisiteShop\PageCache\Page_Cache;
if (wp_get_environment_type() !== 'local' || home_url() !== 'http://www.brandx.local') { WP_CLI::error('Local store A only.'); }
add_filter('pre_wp_mail', '__return_false');
$path = Page_Cache::state_dir() . '/.qa-fixture.json';
$mode = $args[0] ?? 'prepare';
$state = is_file($path) ? json_decode(file_get_contents($path), true) : null;
function pcp_qa_save($path, $state) { file_put_contents($path, wp_json_encode($state)); chmod($path, 0600); }
function pcp_qa_site($id, $fn) { $change = get_current_blog_id() !== (int)$id;if($change)switch_to_blog($id);try{return $fn();}finally{if($change)restore_current_blog();} }
if ($mode === 'prepare') {
    if ($state) { WP_CLI::error('Clean the recorded QA fixture first.'); }
    $state = ['slug' => 'pcp-qa-' . strtolower(wp_generate_password(8,false)), 'sites' => [], 'created_site' => 0];
    foreach ([1,2] as $id) {
        $state['sites'][$id] = pcp_qa_site($id, function () {
            $values=[];foreach(['woocommerce_coming_soon','woocommerce_default_customer_address','woocommerce_myaccount_page_id','blog_public','pcp_site_enabled','pcp_cookie_bypass_rules'] as $key){$v=get_option($key,null);$values[$key]=['exists'=>$v!==null,'value'=>$v];}
            return ['options'=>$values,'posts'=>[]];
        });
    }
    pcp_qa_save($path,$state);
    foreach ([1,2] as $id) {
        pcp_qa_site($id,function()use(&$state,$id,$path){
            update_option('woocommerce_coming_soon','no');update_option('woocommerce_default_customer_address','base');update_option('blog_public',1);update_option('pcp_site_enabled',true);Page_Cache::instance()->set_cookie_rules([]);
            $post=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_name'=>$state['slug'],'post_title'=>'PCP QA Public '.$id,'post_content'=>'PCP-PUBLIC-'.$id.'-VERSION-1'],true);
            if(is_wp_error($post))throw new Exception($post->get_error_message());$state['sites'][$id]['posts'][]=$post;$state['sites'][$id]['url']=get_permalink($post);pcp_qa_save($path,$state);
        });
    }
    $private=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_name'=>$state['slug'].'-private','post_title'=>'PCP QA Private Account','post_content'=>'[woocommerce_my_account]']);
    $state['sites'][1]['posts'][]=$private;$state['private_url']=get_permalink($private);pcp_qa_save($path,$state);update_option('woocommerce_myaccount_page_id',$private);
    $password=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_name'=>$state['slug'].'-password','post_title'=>'PCP QA Password','post_content'=>'PCP-PASSWORD-PROTECTED','post_password'=>'pcp-test-only']);
    $state['sites'][1]['posts'][]=$password;$state['password_url']=get_permalink($password);pcp_qa_save($path,$state);
    $product=new WC_Product_Simple();$product->set_name('PCP QA Stock');$product->set_status('publish');$product->set_regular_price('50');$product->set_manage_stock(true);$product->set_stock_quantity(5);$product->save();$state['product']=$product->get_id();$state['sites'][1]['posts'][]=$product->get_id();pcp_qa_save($path,$state);
    $cat=wp_insert_term('PCP QA Category','product_cat',['slug'=>$state['slug'].'-category']);if(is_wp_error($cat))throw new Exception($cat->get_error_message());$state['category']=$cat['term_id'];pcp_qa_save($path,$state);$product->set_category_ids([$state['category']]);$product->save();
    $state['home_url']=home_url('/');$state['shop_url']=wc_get_page_permalink('shop');$state['category_url']=get_term_link($state['category'],'product_cat');pcp_qa_save($path,$state);
    $sub=wpmu_create_blog('www.brandx.local','/'.$state['slug'].'-site/','PCP QA Subsite',get_user_by('login','network_admin')->ID,['public'=>1]);
    if(is_wp_error($sub))throw new Exception($sub->get_error_message());$state['created_site']=$sub;pcp_qa_save($path,$state);
    pcp_qa_site($sub,function()use(&$state,$path,$sub){update_option('woocommerce_coming_soon','no');update_option('woocommerce_default_customer_address','base');$p=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_name'=>$state['slug'],'post_title'=>'PCP QA Subsite Page','post_content'=>'PCP-SUBSITE-VERSION-1']);$state['sub_url']=get_permalink($p);pcp_qa_save($path,$state);});
    WP_CLI::log(wp_json_encode($state));
} elseif ($mode === 'rules-add') {
    $r=Page_Cache::instance()->set_cookie_rules(['currency','member_tier','private_session_*']);if(is_wp_error($r))throw new Exception($r->get_error_message());WP_CLI::success('A-only custom cookie rules published.');
} elseif ($mode === 'legacy-state') {
    $last=get_option('pcp_last_request');$last['version']=1;unset($last['cookie_rules']);update_option('pcp_last_request',$last,false);file_put_contents(Page_Cache::state_dir().'/site-1.json',wp_json_encode($last));WP_CLI::success('Recorded pre-upgrade state.');
} elseif ($mode === 'change') {
    wp_update_post(['ID'=>$state['sites'][1]['posts'][0],'post_content'=>'PCP-PUBLIC-1-VERSION-2']);WP_CLI::success('Updated only A fixture.');
} elseif ($mode === 'change-disabled') {
    wp_update_post(['ID'=>$state['sites'][1]['posts'][0],'post_content'=>'PCP-PUBLIC-1-VERSION-3']);WP_CLI::success('Updated disabled-store fixture.');
} elseif ($mode === 'stock') {
    wc_update_product_stock($state['product'],2);WP_CLI::success('Updated test stock.');
} elseif ($mode === 'scheduled-sale') {
    do_action('woocommerce_scheduled_sales');WP_CLI::success('Scheduled-sale hook executed.');
} elseif ($mode === 'metadata') {
    update_post_meta($state['product'],'_thumbnail_id',4);WP_CLI::success('Updated native display metadata.');
} elseif ($mode === 'corrupt-state') {
    file_put_contents(Page_Cache::state_dir().'/site-1.json','{invalid-json');WP_CLI::success('Corrupted only QA signal.');
} elseif ($mode === 'repair-state') {
    $r=Page_Cache::instance()->publish('QA repaired signal');if(is_wp_error($r))throw new Exception($r->get_error_message());WP_CLI::success('Repaired signal.');
} elseif ($mode === 'price') {
    $product=wc_get_product($state['product']);$product->set_regular_price('75');$product->save();WP_CLI::success('Updated test price.');
} elseif ($mode === 'cleanup') {
    if(!$state){WP_CLI::success('No fixture.');return;}
    foreach($state['sites'] as $id=>$data){pcp_qa_site($id,function()use($data){foreach($data['posts'] as $post){if(($record=get_post($post))&&str_starts_with($record->post_title,'PCP QA '))wp_delete_post($post,true);}foreach($data['options'] as $key=>$entry){if($entry['exists'])update_option($key,$entry['value']);else delete_option($key);}});}
    if(!empty($state['category'])){$t=get_term($state['category'],'product_cat');if($t instanceof WP_Term&&$t->name==='PCP QA Category')wp_delete_term($t->term_id,'product_cat');}
    if($state['created_site']){$site=get_site($state['created_site']);if($site&&$site->domain==='www.brandx.local'&&$site->path==='/'.$state['slug'].'-site/'){require_once ABSPATH.'wp-admin/includes/ms.php';wpmu_delete_blog($site->blog_id,true);}}
    unlink($path);WP_CLI::success('Only recorded QA content removed; original options restored.');
} else { WP_CLI::error('Unknown QA mode.'); }
