<?php
/** Classic email shell. Based on WooCommerce email-footer.php @version 10.4.0; preserves the native footer filter. */
defined('ABSPATH') || exit;
$email = $email ?? null;
$footer = get_option('woocommerce_email_footer_text', '');
if (apply_filters('woocommerce_is_email_preview', false)) {
    $preview = get_transient('woocommerce_email_footer_text');
    $footer = $preview !== false ? $preview : $footer;
}
?>
</div>
</td></tr></table>
</td></tr></table>
</td></tr>
<tr><td>
<table id="template_footer" width="100%" border="0" cellpadding="0" cellspacing="0" role="presentation"><tr><td id="credit">
    <p class="cve-footer-brand"><?php echo esc_html(get_bloginfo('name', 'display')); ?></p>
    <p class="cve-footer-links">
        <?php $separator = ''; foreach (\CourtVoro\EmailStyle\Branding::footer_links() as $label => $url) : ?>
            <?php echo esc_html($separator); ?><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a>
        <?php $separator = '  ·  '; endforeach; ?>
    </p>
    <div class="cve-footer-text"><?php echo wp_kses_post(wpautop(wptexturize(apply_filters('woocommerce_email_footer_text', $footer, $email)))); ?></div>
</td></tr></table>
</td></tr>
</table>
</td></tr>
</table>
</div>
<!--[if mso]></td></tr></table><![endif]-->
</td></tr></table>
</body>
</html>
