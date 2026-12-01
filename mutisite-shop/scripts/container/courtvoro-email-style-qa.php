<?php
/** Local-only real WooCommerce rendering and notification acceptance; all delivery is intercepted. */
require '/var/www/html/wp-load.php';
if (PHP_SAPI !== 'cli' || wp_get_environment_type() !== 'local' || home_url() !== 'http://www.brandx.local') { throw new RuntimeException('Local A-store CLI only.'); }
set_exception_handler(static function(Throwable $e): void { fwrite(STDERR, $e->getMessage() . "\n"); exit(1); });
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/user.php';
require_once ABSPATH . 'wp-admin/includes/ms.php';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$out = '/tmp/cve-email-qa';
if (!is_dir($out)) { mkdir($out, 0700); }
$plugin = 'courtvoro-email-style/courtvoro-email-style.php';
$prior = [];
foreach (['cve_email_branding_enabled','woocommerce_email_header_image','woocommerce_email_header_image_width','woocommerce_email_base_color','woocommerce_email_background_color','woocommerce_email_body_background_color','woocommerce_email_text_color','woocommerce_email_footer_text_color','active_plugins'] as $key) { $prior[$key] = get_option($key, null); }
if (!file_exists($out . '/before.json')) { file_put_contents($out . '/before.json', wp_json_encode($prior, JSON_PRETTY_PRINT)); }
$r = activate_plugin($plugin, '', false, true);
if (is_wp_error($r)) { throw new RuntimeException($r->get_error_message()); }
require_once WP_PLUGIN_DIR . '/' . $plugin;
$captured = [];
$core_captured = [];
add_filter('woocommerce_mail_callback', static function($callback, $email) use (&$captured) {
    return static function($to, $subject, $message, $headers, $attachments) use (&$captured, $email): bool {
        $captured[] = ['id' => $email->id, 'message' => $message, 'to' => $to];
        return true;
    };
}, PHP_INT_MAX, 2);
add_filter('pre_wp_mail', static function($pre, $atts) use (&$core_captured) { $core_captured[] = $atts; return true; }, PHP_INT_MAX, 2);
$checks = [];
$ok = static function(bool $pass, string $label) use (&$checks): void { if (!$pass) { throw new RuntimeException($label); } $checks[] = $label; };
$save = static function(string $name, string $content) use ($out): void {
    // Even local preview artifacts do not retain usable order or password-reset tokens.
    $content = preg_replace('/wc_order_[A-Za-z0-9]+/', 'wc_order_preview_redacted', $content);
    $content = preg_replace('/([?&](?:amp;)?(?:key|token)=)[^"&<\s]+/', '$1preview-redacted', $content);
    file_put_contents($out . '/' . $name, $content);
};
$ids = []; $orders = []; $users = [];
$temp = ['blogname' => get_option('blogname'), 'woocommerce_ship_to_destination' => get_option('woocommerce_ship_to_destination', null), 'woocommerce_feature_block_email_editor_enabled' => get_option('woocommerce_feature_block_email_editor_enabled',null)];
$others_before = [];
foreach ([2,3] as $id) { switch_to_blog($id); $others_before[$id] = [get_option('active_plugins'),get_option('cve_email_branding_enabled',null), get_option('woocommerce_email_header_image'),get_option('woocommerce_email_base_color')]; restore_current_blog(); }
try {
    update_option('blogname', 'CourtVoro'); update_option('woocommerce_ship_to_destination', 'shipping');
    $user_id = wp_insert_user(['user_login' => 'cve-qa-' . wp_generate_password(8,false), 'user_pass' => wp_generate_password(32,true), 'user_email' => 'email-style-qa@example.invalid', 'role' => 'customer', 'first_name' => 'Jordan', 'last_name' => 'Taylor']);
    if (is_wp_error($user_id)) { throw new RuntimeException($user_id->get_error_message()); } $users[] = $user_id;
    $parent = new WC_Product_Variable(); $parent->set_name('Men’s Boston Celtics City Edition Swingman Basketball Jersey — Custom Player Name and Number'); $parent->set_status('private'); $ids[] = $parent->save();
    $v = new WC_Product_Variation(); $v->set_parent_id($parent->get_id()); $v->set_status('publish'); $v->set_regular_price('76.90'); $v->set_sale_price('48.90'); $v->set_attributes(['size'=>'L']); $ids[] = $v->save();
    $order = wc_create_order(['status'=>'pending','customer_id'=>$user_id]); $orders[] = $order->get_id();
    $order->set_currency('USD');
    $address = ['first_name'=>'Jordan','last_name'=>'Taylor','address_1'=>'123 Example Avenue','address_2'=>'Apartment 12','city'=>'New York','state'=>'NY','postcode'=>'10001','country'=>'US','email'=>'email-style-qa@example.invalid','phone'=>'2125550100'];
    $order->set_address($address,'billing'); $order->set_address($address,'shipping');
    $order->set_payment_method('bacs'); $order->set_payment_method_title('Direct bank transfer');
    $order->set_customer_note('Please keep the jersey number as 007.');
    $item_id = $order->add_product(wc_get_product($v->get_id()),2);
    $item = $order->get_item($item_id); $item->add_meta_data('Size','L'); $item->add_meta_data('product_personalization','007'); $item->save();
    $coupon = new WC_Coupon(); $coupon->set_code('cve-qa-' . wp_generate_password(8,false)); $coupon->set_discount_type('fixed_cart'); $coupon->set_amount('10'); $ids[]=$coupon->save();
    $shipping = new WC_Order_Item_Shipping(); $shipping->set_method_id('flat_rate'); $shipping->set_method_title('Standard shipping'); $shipping->set_total('5.00'); $order->add_item($shipping);
    $order->save(); $order=wc_get_order($order->get_id());
    $discounted=$order->apply_coupon($coupon); if(is_wp_error($discounted)){throw new RuntimeException($discounted->get_error_message());}
    $order->calculate_totals(false); $order->save();
    $emails = []; foreach (WC()->mailer()->get_emails() as $email) { $emails[$email->id] = $email; }
    $render = static function(string $id, bool $plain = false) use (&$emails, &$order): string {
        $email = $emails[$id]; $email->object = wc_get_order($order->get_id()); $email->recipient = 'email-style-qa@example.invalid';
        $email->placeholders['{order_number}'] = $order->get_order_number();
        $email->placeholders['{order_date}'] = wc_format_datetime($order->get_date_created());
        $email->email_type = $plain ? 'plain' : 'html';
        return $plain ? $email->get_content_plain() : $email->style_inline($email->get_content_html());
    };
    update_option('cve_email_branding_enabled','no');
    $save('before.html',$render('customer_processing_order'));
    $plain_before = $render('customer_processing_order',true);
    update_option('cve_email_branding_enabled','yes');
    foreach (['woocommerce_email_header_image'=>\CourtVoro\EmailStyle\Branding::default_logo(),'woocommerce_email_header_image_width'=>'224','woocommerce_email_base_color'=>'#9b3a20','woocommerce_email_background_color'=>'#faf9f7','woocommerce_email_body_background_color'=>'#ffffff','woocommerce_email_text_color'=>'#22201e','woocommerce_email_footer_text_color'=>'#615c57'] as $key=>$value) { update_option($key,$value); }
    $order->update_status('processing');
    $ok(in_array('customer_processing_order',array_column($captured,'id'),true),'Real pending-to-processing transition captured customer notification');
    $ok(in_array('new_order',array_column($captured,'id'),true),'Real status transition captured admin notification');
    foreach (['customer_processing_order','customer_on_hold_order','customer_completed_order','new_order','cancelled_order','failed_order','customer_failed_order','customer_cancelled_order','customer_invoice'] as $id) {
        if ($id === 'customer_invoice') { $order->update_status('pending'); }
        $html = $render($id); $save($id . '.html',$html);
        $ok(str_contains($html,'class="cve-email"'),$id . ' branded shell');
        $ok(str_contains($html,'007') && str_contains($html,'Personalization') && str_contains($html,'Size'),$id . ' native variation and customization');
        $ok(str_contains($html,'97.80') && str_contains($html,'92.80') && str_contains($html,'10.00'),$id . ' native subtotal, discount and total');
        $ok(str_contains($html,'123 Example Avenue') && str_contains($html,'email-style-qa@example.invalid'),$id . ' native address and contact');
        $ok(!str_contains($html,'#8526ff'),$id . ' no default purple');
        if ($id === 'customer_invoice') { $ok(str_contains($html,'order-pay/') && str_contains($html,$order->get_order_key()),'Native payment link and order key preserved'); $order->update_status('processing'); }
        if ($id === 'new_order') { $ok(!str_contains($html,'class="cve-order-action"'),'Admin email does not contain customer order action'); }
    }
    $save('plain.txt',$render('customer_processing_order',true));
    $ok($render('customer_processing_order',true) === $plain_before,'Plain-text content unchanged');
    $order->update_status('completed');
    $ok(in_array('customer_completed_order',array_column($captured,'id'),true),'Real completion notification captured');
    $refund = wc_create_refund(['order_id'=>$order->get_id(),'amount'=>10,'reason'=>'Local styling QA refund','refund_payment'=>false,'restock_items'=>false]);
    if (is_wp_error($refund)) { throw new RuntimeException($refund->get_error_message()); } $orders[] = $refund->get_id();
    $emails['customer_refunded_order']->partial_refund = true; $emails['customer_refunded_order']->refund = $refund;
    $save('customer_partial_refund.html',$render('customer_refunded_order'));
    $ok(in_array('customer_partially_refunded_order',array_column($captured,'id'),true),'Real partial-refund notification captured without payment gateway call');
    $remaining=wc_get_order($order->get_id())->get_remaining_refund_amount();
    $full_refund=wc_create_refund(['order_id'=>$order->get_id(),'amount'=>$remaining,'reason'=>'Local styling QA full refund','refund_payment'=>false,'restock_items'=>false]);
    if(is_wp_error($full_refund)){throw new RuntimeException($full_refund->get_error_message());} $orders[]=$full_refund->get_id();
    $ok(in_array('customer_refunded_order',array_column($captured,'id'),true),'Real full-refund notification captured without payment gateway call');
    $save('customer_full_refund.html',$render('customer_refunded_order'));
    $emails['customer_note']->customer_note = 'Your customization was recorded as 007.';
    $save('customer_note.html',$render('customer_note'));
    $emails['customer_new_account']->trigger($user_id,'',true);
    $account = $emails['customer_new_account']->style_inline($emails['customer_new_account']->get_content_html());
    $save('customer_new_account.html',$account);
    $ok(str_contains($account,'My account') && str_contains($account,'key='),'New-account native password setup URL preserved');
    $emails['customer_reset_password']->trigger(get_userdata($user_id)->user_login,'cve-test-reset');
    $reset = $emails['customer_reset_password']->style_inline($emails['customer_reset_password']->get_content_html());
    $save('customer_reset_password.html',$reset);
    $ok(str_contains($reset,'key=cve-test-reset') && str_contains($reset,'lost-password'),'WooCommerce reset link preserved');
    retrieve_password(get_userdata($user_id)->user_login);
    $core = end($core_captured); $save('wordpress_customer_reset.html',$core['message']);
    $ok(str_contains($core['message'],'cve-email') && str_contains($core['message'],'action=rp'),'Actual WordPress customer reset captured with original endpoint');
    $doc = new DOMDocument(); @$doc->loadHTML($core['message']); $valid_reset = false;
    foreach ($doc->getElementsByTagName('a') as $link) {
        $href=html_entity_decode($link->getAttribute('href'),ENT_QUOTES|ENT_HTML5);
        parse_str(wp_parse_url($href,PHP_URL_QUERY) ?: '',$params);
        if (($params['action']??'')==='rp' && isset($params['key'],$params['login'])) {
            $verified=check_password_reset_key($params['key'],$params['login']);
            $valid_reset=$verified instanceof WP_User && $verified->ID===$user_id;
        }
    }
    $ok($valid_reset,'Branded WordPress reset link passes native key validation');
    $admin = new WP_User(); $admin->ID = get_current_user_id();
    $raw = ['to'=>'untouched@example.invalid','subject'=>'Unchanged','message'=>'Original text','headers'=>''];
    $ok(\CourtVoro\EmailStyle\Branding::password_reset($raw,'key','admin',$admin) === $raw,'Non-customer WordPress mail unchanged');
    $processing = $emails['customer_processing_order']; $processing->email_type = 'html';
    $guest_order = clone $order; $guest_order->set_customer_id(0);
    ob_start(); \CourtVoro\EmailStyle\Branding::order_link($guest_order,false,false,$processing); $guest_action=ob_get_clean();
    $ok(str_contains($guest_action,'order-received/') && str_contains($guest_action,$order->get_order_key()),'Guest action uses native order key and confirmation endpoint');
    foreach ([2,3] as $id) {
        switch_to_blog($id);
        $same = [get_option('active_plugins'),get_option('cve_email_branding_enabled',null),get_option('woocommerce_email_header_image'),get_option('woocommerce_email_base_color')];
        $ok($same === $others_before[$id], 'Store ' . $id . ' options and activation unchanged');
        $ok(\CourtVoro\EmailStyle\Branding::template('/native/email-header.php','emails/email-header.php') === '/native/email-header.php','Store ' . $id . ' keeps its native template');
        $ok(\CourtVoro\EmailStyle\Branding::styles('native-css') === 'native-css','Store ' . $id . ' keeps its native styles');
        restore_current_blog();
    }
    $ok(\CourtVoro\EmailStyle\Branding::template('/extension/custom.php','emails/extension-custom.php') === '/extension/custom.php','Extension templates are not replaced');
    update_option('woocommerce_feature_block_email_editor_enabled','yes');
    $ok(\CourtVoro\EmailStyle\Branding::styles('block-css') === 'block-css','Block email mode retains upstream styling');
    delete_option('woocommerce_feature_block_email_editor_enabled');
    file_put_contents($out . '/verification.json',wp_json_encode(['wp'=>get_bloginfo('version'),'wc'=>WC_VERSION,'checks'=>$checks,'count'=>count($checks),'captured_notifications'=>array_column($captured,'id'),'actual_smtp_delivery'=>false],JSON_PRETTY_PRINT));
    echo count($checks) . " integration checks passed; notifications captured only.\n";
} finally {
    foreach (array_reverse($orders) as $id) { $o=wc_get_order($id); if ($o) { $o->delete(true); } }
    foreach (array_reverse($ids) as $id) { wp_delete_post($id,true); }
    foreach ($users as $id) { wpmu_delete_user($id); }
    foreach ($temp as $key=>$value) { $value===null ? delete_option($key) : update_option($key,$value); }
    echo "Temporary local order, refund, products and customer removed.\n";
}
