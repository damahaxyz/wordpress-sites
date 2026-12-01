<?php
/**
 * Plugin Name: CourtVoro Email Style
 * Description: CourtVoro branding for classic WooCommerce emails and customer password resets. Enable separately in each store's email settings.
 * Version: 1.0.0
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * Text Domain: courtvoro-email-style
 */
namespace CourtVoro\EmailStyle;

defined('ABSPATH') || exit;

add_action('before_woocommerce_init', static function (): void {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
});

final class Branding {
    public static function default_logo(): string {
        $url = set_url_scheme(plugins_url('assets/courtvoro-logo.png', __FILE__), wp_parse_url(home_url('/'), PHP_URL_SCHEME));
        return add_query_arg('ver', '1.0.0', $url);
    }

    public static function enabled(): bool {
        return get_option('cve_email_branding_enabled', 'no') === 'yes' && function_exists('WC')
            && !\Automattic\WooCommerce\Utilities\FeaturesUtil::feature_is_enabled('block_email_editor');
    }

    public static function logo(): string {
        $url = get_option('woocommerce_email_header_image', '');
        if (apply_filters('woocommerce_is_email_preview', false)) {
            $preview = get_transient('woocommerce_email_header_image');
            $url = $preview !== false ? $preview : $url;
        }
        return esc_url_raw($url ?: self::default_logo());
    }

    public static function template(string $located, string $name): string {
        if (!self::enabled()) { return $located; }
        $allowed = ['emails/email-header.php', 'emails/email-footer.php'];
        if (!in_array($name, $allowed, true)) { return $located; }
        $path = __DIR__ . '/templates/' . basename($name);
        return is_readable($path) ? $path : $located;
    }

    public static function styles(string $css, $email = null): string {
        if (!self::enabled() || ($email instanceof \WC_Email && $email->get_email_type() === 'plain')) { return $css; }
        $css .= "\n" . file_get_contents(__DIR__ . '/assets/email.css');
        if ($email instanceof \WC_Email) {
            if ($email->id === 'customer_reset_password') {
                $css .= "\n#body_content_inner .email-introduction a.link { display:inline-block; background-color:#f48253; color:#22201e; padding:14px 22px; border-radius:8px; font-weight:700; text-decoration:none; }";
                $css .= "\n@media (prefers-color-scheme:dark) { #body_content_inner .email-introduction a.link { background-color:#f48253 !important; color:#22201e !important; } }";
            }
            if ($email->id === 'customer_new_account') {
                $css .= "\n#body_content_inner .email-introduction p > a { display:inline-block; background-color:#f48253; color:#22201e; padding:14px 22px; border-radius:8px; font-weight:700; text-decoration:none; }";
                $css .= "\n@media (prefers-color-scheme:dark) { #body_content_inner .email-introduction p > a { background-color:#f48253 !important; color:#22201e !important; } }";
            }
        }
        return $css;
    }

    public static function order_link($order, $admin, $plain, $email): void {
        if (!self::enabled() || $admin || $plain || !$order instanceof \WC_Order || !$email instanceof \WC_Email
            || !in_array($email->id, ['customer_processing_order','customer_on_hold_order','customer_completed_order','customer_refunded_order','customer_partially_refunded_order','customer_note'], true)) { return; }
        $url = $order->get_customer_id() ? $order->get_view_order_url() : $order->get_checkout_order_received_url();
        echo '<p class="cve-order-action"><a class="cve-button" href="' . esc_url($url) . '">' . esc_html__('View your order', 'courtvoro-email-style') . '</a></p>';
    }

    public static function footer_links(): array {
        $links = [__('Visit store', 'courtvoro-email-style') => wc_get_page_permalink('shop')];
        $contact = get_page_by_path('contact-us');
        if ($contact && $contact->post_status === 'publish') { $links[__('Contact us', 'courtvoro-email-style')] = get_permalink($contact); }
        $privacy = get_privacy_policy_url();
        if ($privacy) { $links[__('Privacy', 'courtvoro-email-style')] = $privacy; }
        return $links;
    }

    /** Preserve the original core subject, recipient, message and reset URL; scope to this store's customers. */
    public static function password_reset(array $mail, string $key, string $login, $user): array {
        if (!self::enabled() || !$user instanceof \WP_User || !is_user_member_of_blog($user->ID, get_current_blog_id())
            || !in_array('customer', $user->roles, true) || user_can($user, 'manage_options')
            || empty($mail['message']) || stripos(wp_json_encode($mail['headers'] ?? ''), 'text/html') !== false) { return $mail; }
        $email = new \WC_Email();
        $email->id = 'cve_core_password_reset';
        $email->email_type = 'html';
        $message = make_clickable(nl2br(esc_html($mail['message'])));
        $mail['message'] = $email->style_inline(WC()->mailer()->wrap_message(__('Reset your password', 'courtvoro-email-style'), $message));
        $headers = $mail['headers'] ?? '';
        if (!is_array($headers)) { $headers = $headers ? preg_split('/\r?\n/', trim($headers)) : []; }
        $headers = array_filter($headers, static fn($header) => stripos($header, 'Content-Type:') !== 0);
        $headers[] = 'Content-Type: text/html; charset=' . get_bloginfo('charset');
        $mail['headers'] = array_values($headers);
        return $mail;
    }

    public static function settings(array $settings): array {
        $settings[] = ['title' => __('CourtVoro email layout', 'courtvoro-email-style'), 'type' => 'title', 'id' => 'cve_email_style'];
        $settings[] = ['title' => __('Brand styling', 'courtvoro-email-style'), 'id' => 'cve_email_branding_enabled', 'type' => 'checkbox', 'default' => 'no', 'desc' => __('Use the CourtVoro classic email layout for this store. Uses the email Logo and footer above. Block email templates keep their own layout.', 'courtvoro-email-style')];
        $settings[] = ['type' => 'sectionend', 'id' => 'cve_email_style'];
        return $settings;
    }
}

add_filter('wc_get_template', [Branding::class, 'template'], 30, 2);
add_filter('woocommerce_email_styles', [Branding::class, 'styles'], 30, 2);
add_action('woocommerce_email_after_order_table', [Branding::class, 'order_link'], 20, 4);
add_filter('woocommerce_email_settings', [Branding::class, 'settings']);
add_filter('retrieve_password_notification_email', [Branding::class, 'password_reset'], 30, 4);
