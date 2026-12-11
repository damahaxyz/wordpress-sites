<?php
/**
 * Theme footer.
 *
 * @package HoopGrid
 */

if (!defined('ABSPATH')) {
    exit;
}

$shop_url    = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
$account_url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : home_url('/my-account/');
$cart_url    = function_exists('wc_get_cart_url') ? wc_get_cart_url() : home_url('/cart/');
$divisions   = hoopgrid_get_division_tree();
$footer_cfg  = function_exists('hoopgrid_get_store_settings') ? hoopgrid_get_store_settings() : [
    'free_shipping_label' => '',
    'promo_summary'       => '',
    'return_days'         => 30,
    'guarantee_days'      => 365,
    'support_email'       => '',
];
?>
</main>

<footer class="hg-footer" role="contentinfo">
    <div class="hg-container hg-footer__grid">
        <div class="hg-footer__col hg-footer__brand">
            <div class="hg-footer__title"><?php echo esc_html(get_bloginfo('name')); ?></div>
            <p class="hg-footer__copy">
                <?php esc_html_e('Dedicated NBA basketball jersey storefront across all 30 franchises — featuring Swingman, Fast Break, Hardwood Classics, and live back-of-jersey custom preview.', 'hoopgrid'); ?>
            </p>
            <ul class="hg-footer__highlights">
                <?php if (!empty($footer_cfg['free_shipping_label'])) : ?>
                    <li>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                        <span><?php echo esc_html($footer_cfg['free_shipping_label']); ?></span>
                    </li>
                <?php endif; ?>
                <?php if (!empty($footer_cfg['promo_summary'])) : ?>
                    <li>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
                        <span><?php echo esc_html($footer_cfg['promo_summary']); ?></span>
                    </li>
                <?php endif; ?>
                <li>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    <span><?php echo esc_html(sprintf(__('%1$d-Day Returns · %2$d-Day Quality Warranty', 'hoopgrid'), (int) $footer_cfg['return_days'], (int) $footer_cfg['guarantee_days'])); ?></span>
                </li>
            </ul>
            <?php if (!empty($footer_cfg['support_email'])) : ?>
                <div class="hg-footer__contact">
                    <span class="hg-footer__contact-label"><?php esc_html_e('Customer Support', 'hoopgrid'); ?></span>
                    <a class="hg-footer__email" href="<?php echo esc_url('mailto:' . $footer_cfg['support_email']); ?>">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>
                        <span><?php echo esc_html($footer_cfg['support_email']); ?></span>
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <div class="hg-footer__col">
            <div class="hg-footer__heading"><?php esc_html_e('Shop by Cut & Style', 'hoopgrid'); ?></div>
            <ul class="hg-footer__list">
                <li><a href="<?php echo esc_url($shop_url); ?>"><?php esc_html_e('All Jerseys', 'hoopgrid'); ?></a></li>
                <li><a href="<?php echo esc_url(hoopgrid_filter_url('cut', 'swingman')); ?>"><?php esc_html_e('Swingman Jerseys', 'hoopgrid'); ?></a></li>
                <li><a href="<?php echo esc_url(hoopgrid_filter_url('cut', 'fast-break')); ?>"><?php esc_html_e('Fast Break Jerseys', 'hoopgrid'); ?></a></li>
                <li><a href="<?php echo esc_url(hoopgrid_filter_url('edition', 'city-edition')); ?>"><?php esc_html_e('City Edition', 'hoopgrid'); ?></a></li>
                <li><a href="<?php echo esc_url(hoopgrid_filter_url('edition', 'hardwood-classics')); ?>"><?php esc_html_e('Hardwood Classics', 'hoopgrid'); ?></a></li>
                <li><a href="<?php echo esc_url(hoopgrid_filter_url('edition', 'icon-edition')); ?>"><?php esc_html_e('Icon Edition', 'hoopgrid'); ?></a></li>
                <li><a href="<?php echo esc_url(hoopgrid_filter_url('edition', 'statement-edition')); ?>"><?php esc_html_e('Statement Edition', 'hoopgrid'); ?></a></li>
                <li><a href="<?php echo esc_url(hoopgrid_filter_url('edition', 'association-edition')); ?>"><?php esc_html_e('Association Edition', 'hoopgrid'); ?></a></li>
            </ul>
        </div>

        <div class="hg-footer__col">
            <div class="hg-footer__heading"><?php esc_html_e('Shop by Audience', 'hoopgrid'); ?></div>
            <ul class="hg-footer__list">
                <li><a href="<?php echo esc_url(hoopgrid_filter_url('audience', 'men')); ?>"><?php esc_html_e("Men's Jerseys", 'hoopgrid'); ?></a></li>
                <li><a href="<?php echo esc_url(hoopgrid_filter_url('audience', 'women')); ?>"><?php esc_html_e("Women's Jerseys", 'hoopgrid'); ?></a></li>
                <li><a href="<?php echo esc_url(hoopgrid_filter_url('audience', 'youth')); ?>"><?php esc_html_e('Youth Jerseys', 'hoopgrid'); ?></a></li>
                <li><a href="<?php echo esc_url(hoopgrid_filter_url('audience', 'kids')); ?>"><?php esc_html_e("Kids' Jerseys", 'hoopgrid'); ?></a></li>
                <li><a href="<?php echo esc_url(hoopgrid_filter_url('audience', 'unisex')); ?>"><?php esc_html_e('Unisex Jerseys', 'hoopgrid'); ?></a></li>
                <li><a href="<?php echo esc_url(hoopgrid_filter_url('edition', 'classic-edition')); ?>"><?php esc_html_e('Classic Edition', 'hoopgrid'); ?></a></li>
                <li><a href="<?php echo esc_url(hoopgrid_filter_url('edition', 'retro')); ?>"><?php esc_html_e('Retro Jerseys', 'hoopgrid'); ?></a></li>
            </ul>
        </div>

        <div class="hg-footer__col">
            <div class="hg-footer__heading"><?php esc_html_e('Customer Care', 'hoopgrid'); ?></div>
            <ul class="hg-footer__list">
                <?php
                $footer_pages = [
                    'about-us'          => __('About Us', 'hoopgrid'),
                    'track-order'       => __('Track Order', 'hoopgrid'),
                    'size-guide'        => __('Size Guide', 'hoopgrid'),
                    'shipping-delivery' => __('Shipping & Delivery', 'hoopgrid'),
                    'returns-refunds'   => __('Returns & Refunds', 'hoopgrid'),
                    'faq'               => __('FAQ', 'hoopgrid'),
                    'contact-us'        => __('Contact Us', 'hoopgrid'),
                    'terms-of-service'  => __('Terms of Service', 'hoopgrid'),
                ];
                foreach ($footer_pages as $slug => $label) {
                    $pg = get_page_by_path($slug);
                    if ($pg && $pg->post_status === 'publish') {
                        echo '<li><a href="' . esc_url(get_permalink($pg)) . '">' . esc_html($label) . '</a></li>';
                    }
                }
                $privacy_url = get_privacy_policy_url();
                if ($privacy_url) :
                    ?>
                    <li><a href="<?php echo esc_url($privacy_url); ?>"><?php esc_html_e('Privacy Policy', 'hoopgrid'); ?></a></li>
                <?php endif; ?>
                <li><a href="<?php echo esc_url($account_url); ?>"><?php esc_html_e('My Account', 'hoopgrid'); ?></a></li>
            </ul>
        </div>
    </div>

    <?php if (!empty($divisions)) : ?>
        <div class="hg-container hg-footer__teams">
            <div class="hg-footer__heading"><?php esc_html_e('Shop by Team', 'hoopgrid'); ?></div>
            <div class="hg-footer__team-grid">
                <?php
                $all_teams = [];
                foreach ($divisions as $group) {
                    foreach ($group['teams'] as $team) {
                        $all_teams[] = $team;
                    }
                }
                usort($all_teams, static fn($a, $b) => strcmp($a->name, $b->name));
                foreach ($all_teams as $team) :
                    ?>
                    <a href="<?php echo esc_url(get_term_link($team)); ?>"><?php echo esc_html($team->name); ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="hg-container hg-footer__bottom">
        <div class="hg-footer__legal">
            <span>&copy; <?php echo esc_html(gmdate('Y') . ' ' . get_bloginfo('name')); ?>. <?php esc_html_e('All rights reserved.', 'hoopgrid'); ?></span>
            <span class="hg-footer__ssl">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <span><?php esc_html_e('256-bit SSL Encrypted Checkout', 'hoopgrid'); ?></span>
            </span>
        </div>

        <div class="hg-payment-strip" aria-label="<?php esc_attr_e('Accepted payment methods', 'hoopgrid'); ?>">
            <span class="hg-pay-badge hg-pay-badge--paypal" title="PayPal">
                <svg width="52" height="15" viewBox="0 0 72 20" aria-hidden="true"><text x="36" y="14.5" text-anchor="middle" font-family="system-ui, -apple-system, sans-serif" font-size="13" font-weight="800" font-style="italic"><tspan fill="#003087">Pay</tspan><tspan fill="#0079C1">Pal</tspan></text></svg>
            </span>
            <span class="hg-pay-badge" title="Visa">
                <svg width="40" height="15" viewBox="0 0 54 20" aria-hidden="true"><text x="27" y="14.5" text-anchor="middle" font-family="system-ui, -apple-system, sans-serif" font-size="14" font-weight="900" font-style="italic" letter-spacing="0.5" fill="#1A1F71">VISA</text></svg>
            </span>
            <span class="hg-pay-badge" title="Mastercard">
                <svg width="34" height="16" viewBox="0 0 36 22" aria-hidden="true"><circle cx="13" cy="11" r="8" fill="#EB001B"/><circle cx="23" cy="11" r="8" fill="#F79E1B" fill-opacity="0.9"/></svg>
            </span>
            <span class="hg-pay-badge hg-pay-badge--amex" title="American Express">
                <svg width="42" height="15" viewBox="0 0 56 20" aria-hidden="true"><text x="28" y="14" text-anchor="middle" font-family="system-ui, -apple-system, sans-serif" font-size="11.5" font-weight="900" letter-spacing="0.6" fill="#FFFFFF">AMEX</text></svg>
            </span>
            <span class="hg-pay-badge" title="Google Pay">
                <svg width="46" height="15" viewBox="0 0 64 20" aria-hidden="true"><text x="32" y="14.5" text-anchor="middle" font-family="system-ui, -apple-system, sans-serif" font-size="12.5" font-weight="700"><tspan fill="#4285F4">G</tspan><tspan fill="#1E293B"> Pay</tspan></text></svg>
            </span>
        </div>
    </div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
