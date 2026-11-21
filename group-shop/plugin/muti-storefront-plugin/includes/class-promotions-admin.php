<?php
declare(strict_types=1);
namespace GroupShop\Manager;
if (!defined('ABSPATH')) { exit; }

final class PromotionsAdmin {
    public static function boot(): void {
        add_action('admin_post_gsm_promotions_save', [self::class,'handle']);
        add_action('admin_enqueue_scripts', static function(): void {
            if (($_GET['page'] ?? '') !== 'muti-storefront-plugin' || ($_GET['tab'] ?? '') !== 'promotions' || !Stores::can_manage()) { return; }
            wp_enqueue_style('gsm-promotions-admin', plugins_url('assets/promotions-admin.css', GSM_FILE), [], GSM_VERSION);
            wp_enqueue_script('gsm-promotions-admin', plugins_url('assets/promotions-admin.js', GSM_FILE), [], GSM_VERSION, true);
        });
    }

    public static function handle(): void {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { wp_die('请使用优惠设置表单。', '', ['response'=>405]); }
        if (!Stores::can_manage()) { wp_die('需要商城总管理员权限。', '', ['response'=>403]); }
        $data = wp_unslash($_POST);
        $brand = is_scalar($data['store'] ?? null) ? absint($data['store']) : 0;
        check_admin_referer('gsm_promotions_'.$brand);
        try {
            Promotions::save($brand, $data);
            set_transient('gsm_promotion_notice_'.get_current_user_id(), ['brand'=>$brand, 'ok'=>true, 'message'=>'本店优惠设置已保存。'], 120);
            delete_transient('gsm_promotion_retry_'.get_current_user_id());
        } catch (\Throwable $error) {
            set_transient('gsm_promotion_notice_'.get_current_user_id(), ['brand'=>$brand, 'ok'=>false, 'message'=>$error->getMessage()], 120);
            // Keep only bounded form fields in this administrator's private retry state.
            $fields = array_intersect_key($data, array_flip(['enabled','show_banner','tiers','start','end','free_mode','free_min','revision']));
            $fields['enabled'] = !empty($data['enabled']);
            $fields['show_banner'] = !empty($data['show_banner']);
            foreach (['start','end','free_mode','free_min','revision'] as $key) {
                if (isset($fields[$key]) && !is_scalar($fields[$key])) { unset($fields[$key]); }
            }
            if (strlen(wp_json_encode($fields)) < 12000) {
                set_transient('gsm_promotion_retry_'.get_current_user_id(), ['brand'=>$brand, 'fields'=>$fields], 120);
            }
        }
        wp_safe_redirect(wp_make_link_relative(Admin::url('promotions', ['store'=>$brand])));
        exit;
    }

    private static function row(string $index, array $tier = []): void {
        echo '<tr><td><label><span class="screen-reader-text">最低商品金额</span><input type="number" min="0" max="999999999" step="'.esc_attr((string)(1 / 10 ** wc_get_price_decimals())).'" name="tiers['.esc_attr($index).'][minimum]" value="'.esc_attr(is_scalar($tier['minimum'] ?? null) ? (string)$tier['minimum'] : '').'" placeholder="例如 99"></label></td>';
        echo '<td><label><span class="screen-reader-text">优惠百分比</span><input type="number" min="0.01" max="100" step="0.01" name="tiers['.esc_attr($index).'][percent]" value="'.esc_attr(is_scalar($tier['percent'] ?? null) ? (string)$tier['percent'] : '').'" placeholder="例如 15"> % OFF</label></td><td><button type="button" class="button gsm-tier-remove">删除此档</button></td></tr>';
    }

    public static function render(int $brand): void {
        Stores::authorize();
        Stores::assert_store($brand);
        $s = Promotions::settings($brand);
        foreach (['start','end'] as $key) { $s[$key] = $s[$key] ? wp_date('Y-m-d\TH:i', (int)$s[$key]) : ''; }
        $retry = get_transient('gsm_promotion_retry_'.get_current_user_id());
        if (is_array($retry) && (int)$retry['brand'] === $brand) {
            $s = array_replace($s, $retry['fields']);
            // Retain user input, but a concurrent edit must be reloaded before overwriting it.
            delete_transient('gsm_promotion_retry_'.get_current_user_id());
        }
        $notice = get_transient('gsm_promotion_notice_'.get_current_user_id());
        if (is_array($notice) && (int)$notice['brand'] === $brand) {
            echo '<div class="notice notice-'.($notice['ok'] ? 'success' : 'error').' inline"><p>'.esc_html($notice['message']).'</p></div>';
            delete_transient('gsm_promotion_notice_'.get_current_user_id());
        }
        echo '<section class="gsm-card gsm-promotions-editor"><h2>'.esc_html(Brands::name($brand)).' · 优惠设置</h2><p>每店独立配置，币种统一为 '.esc_html(get_woocommerce_currency()).'。本页由商城总管理员管理；新店默认关闭自动满折、继承原生配送规则。</p>';
        if (!wc_coupons_enabled()) { echo '<div class="notice notice-warning inline"><p>WooCommerce 当前关闭优惠券功能，自动满折也不会生效。请由总管理员在 WooCommerce 常规设置启用优惠券。</p></div>'; }
        echo '<form method="post" class="gsm-promotions-form" action="'.esc_url(admin_url('admin-post.php')).'">';
        wp_nonce_field('gsm_promotions_'.$brand);
        echo '<input type="hidden" name="action" value="gsm_promotions_save"><input type="hidden" name="store" value="'.(int)$brand.'"><input type="hidden" name="revision" value="'.esc_attr(is_scalar($s['revision']) ? (string)$s['revision'] : '').'">';
        echo '<h3>满额免运</h3><label class="gsm-field"><span>免运模式</span><select name="free_mode">';
        foreach (['inherit'=>'继承原生配送区域的免费配送规则','custom'=>'使用本店折后商品金额门槛','disabled'=>'关闭本店免费配送'] as $value=>$label) {
            echo '<option value="'.$value.'" '.selected($s['free_mode'], $value, false).'>'.esc_html($label).'</option>';
        }
        echo '</select></label>';
        Admin::input('本店免运门槛（'.get_woocommerce_currency().'）', 'free_min', is_scalar($s['free_min']) ? $s['free_min'] : '', 'number', 'min="0" max="999999999" step="'.esc_attr((string)(1 / 10 ** wc_get_price_decimals())).'"');
        echo '<p class="description">本店门槛按全部商品优惠后金额判断，不含税费及运费，包含加购商品；填0为无金额门槛。继承模式保留原生区域条件。达到免运时只保留免费配送和自提选项。</p><p class="description">须先在 <a href="'.esc_url(admin_url('admin.php?page=wc-settings&tab=shipping')).'">WooCommerce → 设置 → 配送</a> 配置配送区域、普通运费，并在允许免运的区域添加、启用“免费配送”。本页不会新增区域或运送方式，也不会扩大可配送地区。</p>';
        echo '<hr><h3>阶梯满折</h3><p><label><input type="checkbox" name="enabled" value="1" '.checked(!empty($s['enabled']), true, false).'> 启用本店自动满折</label></p>';
        echo '<table class="widefat gsm-tiers"><thead><tr><th>参与活动商品金额满（'.esc_html(get_woocommerce_currency()).'）</th><th>减免百分比</th><th>操作</th></tr></thead><tbody>';
        $tiers = is_array($s['tiers']) ? array_slice($s['tiers'], 0, 10) : [];
        foreach ($tiers ?: [[]] as $index=>$tier) { self::row((string)$index, is_array($tier) ? $tier : []); }
        echo '</tbody></table><p><button type="button" class="button gsm-tier-add">添加优惠阶梯</button> <span class="description">最多10档，保存后按门槛排序；15% OFF = 8.5折。</span></p><template id="gsm-tier-template">';
        self::row('__INDEX__');
        echo '</template>';
        Admin::input('开始时间（选填）', 'start', is_scalar($s['start']) ? $s['start'] : '', 'datetime-local');
        Admin::input('结束时间（选填）', 'end', is_scalar($s['end']) ? $s['end'] : '', 'datetime-local');
        echo '<p class="description">时间采用商城时区 '.esc_html(wp_timezone_string()).'，到达结束时间即停止；留空表示不限。</p><p><label><input type="checkbox" name="show_banner" value="1" '.checked(!empty($s['show_banner']), true, false).'> 在本店商品页显示活动条及展开说明</label></p>';
        echo '<div class="gsm-promotion-rules"><strong>统一计算规则</strong><ul><li>按当前售价（含促销价）、活动折扣前的参与商品金额判断，不含税费及运费；整单参与商品只应用最高达标档。</li><li>加购优惠商品不计入满折门槛、不享受阶梯折扣；同商品正常单独购买可参与。</li><li>自动满折与优惠码互斥。输入有效优惠码后暂停满折，移除优惠码后自动恢复；不会自动选择两者中更优惠的一项。</li><li>先计算商品及加购价，再计算满折或优惠码，最后以折后商品金额判断本店免运门槛。历史订单保留当时优惠快照。</li></ul></div>';
        // Last input detects truncated POST bodies before any configuration is written.
        echo '<input type="hidden" name="gsm_promotions_complete" value="1">';
        submit_button('保存本店优惠设置');
        echo '</form></section>';
    }
}
