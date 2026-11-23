<?php
/** Site-local controls for extra private-cookie names and prefixes. */
declare(strict_types=1);
namespace MutisiteShop\PageCache;
defined('ABSPATH') || exit;

final class Cookie_Admin {
    public static function boot(): void { add_action('admin_post_pcp_cookie_rules', [self::class, 'save']); }
    public static function save(): void {
        if (!current_user_can('manage_options')) { wp_die('Forbidden', '', ['response' => 403]); }
        check_admin_referer('pcp_cookie_rules');
        try { $rules = Cookie_Policy::sanitize(wp_unslash($_POST['cookie_rules'] ?? '')); }
        catch (\InvalidArgumentException $error) { wp_die(esc_html($error->getMessage()), '', ['response' => 400]); }
        $result = Page_Cache::instance()->set_cookie_rules($rules);
        wp_safe_redirect(add_query_arg('pcp_cookie_result', is_wp_error($result) ? 'error' : 'saved', admin_url('tools.php?page=page-cache-plugin')));
        exit;
    }
    public static function render(bool $network): void {
        echo '<hr><h2>Cookie 绕过规则</h2><p>已知私有状态绕过，其他格式正常的 Cookie 默认允许缓存。GA、广告和来源追踪 Cookie 无需逐项添加放行规则。</p>';
        if ($network) {
            echo '<p>规则按店铺独立保存，请进入对应店铺配置。</p><ul>';
            foreach (get_sites(['number' => 0]) as $site) { echo '<li><a href="' . esc_url(get_admin_url((int)$site->blog_id, 'tools.php?page=page-cache-plugin')) . '">' . esc_html($site->domain . $site->path) . '</a></li>'; }
            echo '</ul>'; return;
        }
        if (isset($_GET['pcp_cookie_result'])) {
            $saved = sanitize_key($_GET['pcp_cookie_result']) === 'saved';
            echo '<div class="notice ' . ($saved ? 'notice-success' : 'notice-error') . '"><p>' . ($saved ? 'Cookie 规则已保存，当前店铺缓存版本已更新。' : '规则未能发布，未接受此次更改；请检查状态目录和错误信息。') . '</p></div>';
        }
        $raw = get_option(Cookie_Policy::OPTION, []);
        $text = is_string($raw) ? $raw : implode("\n", is_array($raw) ? array_filter($raw, 'is_string') : []);
        echo '<details><summary>查看内置绕过规则（不能移除）</summary><p><code>' . esc_html(implode(', ', Cookie_Policy::BUILTINS)) . '</code></p></details>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="pcp_cookie_rules">';
        wp_nonce_field('pcp_cookie_rules');
        echo '<p><label for="pcp-cookie-rules"><strong>新增个性化功能的 Cookie</strong></label></p><textarea id="pcp-cookie-rules" name="cookie_rules" rows="7" class="large-text code" placeholder="member_tier&#10;my_currency&#10;custom_session_*">' . esc_textarea($text) . '</textarea>';
        echo '<p class="description">每行一个完整名称，或末尾带 * 的前缀。最多 100 条；不填写 Cookie 值或正则表达式。新增会根据 Cookie 改变价格、语言或会员内容的功能时，先添加对应规则。保存会立即更新当前店铺状态及缓存版本，无需重载 Nginx。</p>';
        submit_button('保存 Cookie 绕过规则'); echo '</form>';
    }
}
