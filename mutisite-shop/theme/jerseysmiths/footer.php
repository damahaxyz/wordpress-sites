<?php
/**
 * Theme footer — Pitch Atelier deep pine footer with structured soccer links.
 *
 * @package JerseySmiths
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

$shop_url    = function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : home_url('/shop/');
$account_url = function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('myaccount') : home_url('/my-account/');
$cart_url    = function_exists('wc_get_cart_url') ? (string) wc_get_cart_url() : home_url('/cart/');
$track_url   = js_track_order_url();
?>
</main>

<footer class="js-footer" role="contentinfo">
    <div class="js-container js-footer__grid">
        <div class="js-footer__brand">
            <a class="js-footer__logo" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(get_bloginfo('name')); ?>">
                <img class="js-footer__logo-img"
                     src="<?php echo esc_url(JS_THEME_URI . '/assets/img/logo-dark.svg'); ?>"
                     alt="<?php echo esc_attr(get_bloginfo('name')); ?>"
                     width="187"
                     height="34"
                     loading="lazy"
                     decoding="async">
            </a>
            <p class="js-footer__tagline">
                <?php esc_html_e('JerseySmiths helps soccer fans wear the colors they love. Explore club and national team jerseys in fan and player versions, and personalize select styles with a custom name and number.', 'jerseysmiths'); ?>
            </p>
            <div class="js-footer__badges">
                <span><?php esc_html_e('Fan & Player Versions', 'jerseysmiths'); ?></span>
                <span><?php esc_html_e('Custom Printing', 'jerseysmiths'); ?></span>
                <span><?php esc_html_e('Secure Checkout', 'jerseysmiths'); ?></span>
            </div>
        </div>

        <div class="js-footer__col">
            <h3><?php esc_html_e('World Cup & Clubs', 'jerseysmiths'); ?></h3>
            <ul>
                <li><a href="<?php echo esc_url(js_category_url('world-cup-2026')); ?>"><?php esc_html_e('2026 World Cup', 'jerseysmiths'); ?></a></li>
                <li><a href="<?php echo esc_url(js_category_url('premier-league')); ?>"><?php esc_html_e('Premier League', 'jerseysmiths'); ?></a></li>
                <li><a href="<?php echo esc_url(js_category_url('la-liga')); ?>"><?php esc_html_e('La Liga', 'jerseysmiths'); ?></a></li>
                <li><a href="<?php echo esc_url(js_category_url('bundesliga')); ?>"><?php esc_html_e('Bundesliga', 'jerseysmiths'); ?></a></li>
                <li><a href="<?php echo esc_url(js_category_url('serie-a')); ?>"><?php esc_html_e('Serie A', 'jerseysmiths'); ?></a></li>
                <li><a href="<?php echo esc_url(js_category_url('ligue-1')); ?>"><?php esc_html_e('Ligue 1', 'jerseysmiths'); ?></a></li>
                <li><a href="<?php echo esc_url(js_category_url('mls-and-americas')); ?>"><?php esc_html_e('MLS & Americas', 'jerseysmiths'); ?></a></li>
            </ul>
        </div>

        <div class="js-footer__col">
            <h3><?php esc_html_e('Shop by Style', 'jerseysmiths'); ?></h3>
            <ul>
                <li><a href="<?php echo esc_url($shop_url); ?>"><?php esc_html_e('Shop All Kits', 'jerseysmiths'); ?></a></li>
                <li><a href="<?php echo esc_url(js_filter_url('cut', 'player-version')); ?>"><?php esc_html_e('Player Version (Authentic)', 'jerseysmiths'); ?></a></li>
                <li><a href="<?php echo esc_url(js_filter_url('cut', 'fan-version')); ?>"><?php esc_html_e('Fan Version (Stadium)', 'jerseysmiths'); ?></a></li>
                <li><a href="<?php echo esc_url(js_category_url('kids-youth')); ?>"><?php esc_html_e('Kids & Youth Kits', 'jerseysmiths'); ?></a></li>
                <li><a href="<?php echo esc_url(js_filter_url('audience', 'women')); ?>"><?php esc_html_e("Women's Jerseys", 'jerseysmiths'); ?></a></li>
                <li><a href="<?php echo esc_url(js_filter_url('sleeve', 'long-sleeve')); ?>"><?php esc_html_e('Long-Sleeve Shirts', 'jerseysmiths'); ?></a></li>
                <li><a href="<?php echo esc_url(js_category_url('custom-jerseys')); ?>"><?php esc_html_e('Custom Name & Number', 'jerseysmiths'); ?></a></li>
            </ul>
        </div>

        <div class="js-footer__col">
            <h3><?php esc_html_e('Customer Care', 'jerseysmiths'); ?></h3>
            <ul>
                <li><a href="<?php echo esc_url($account_url); ?>"><?php esc_html_e('My Account', 'jerseysmiths'); ?></a></li>
                <li><a href="<?php echo esc_url($cart_url); ?>"><?php esc_html_e('Shopping Cart', 'jerseysmiths'); ?></a></li>
                <li><a href="<?php echo esc_url($track_url); ?>"><?php esc_html_e('Track Order', 'jerseysmiths'); ?></a></li>
                <?php
                foreach (['size-guide' => 'Size Guide', 'contact-us' => 'Contact Us', 'follow-us' => 'Follow Us', 'about-us' => 'About Us', 'faq' => 'FAQ'] as $slug => $label) {
                    $p = get_page_by_path($slug);
                    if ($p instanceof WP_Post && $p->post_status === 'publish') {
                        printf('<li><a href="%s">%s</a></li>', esc_url((string) get_permalink($p)), esc_html($label));
                    }
                }
                ?>
            </ul>
        </div>

        <div class="js-footer__col">
            <h3><?php esc_html_e('Policies', 'jerseysmiths'); ?></h3>
            <ul>
                <?php
                foreach ([
                    'shipping-policy'  => 'Shipping Policy',
                    'returns-refunds'  => 'Returns & Refunds',
                    'terms-of-service' => 'Terms of Service',
                    'privacy-policy'   => 'Privacy Policy',
                ] as $slug => $label) {
                    $p = get_page_by_path($slug);
                    if ($p instanceof WP_Post && $p->post_status === 'publish') {
                        printf('<li><a href="%s">%s</a></li>', esc_url((string) get_permalink($p)), esc_html($label));
                    }
                }
                ?>
            </ul>
        </div>
    </div>

    <div class="js-footer__bottom">
        <div class="js-container js-footer__bottom-inner">
            <?php $support_email = defined('JS_SUPPORT_EMAIL') ? JS_SUPPORT_EMAIL : 'support@jerseysmiths.com'; ?>
            <span>&copy; <?php echo esc_html((string) wp_date('Y')); ?> <?php echo esc_html(get_bloginfo('name')); ?>. <?php esc_html_e('All rights reserved.', 'jerseysmiths'); ?></span>
            <span class="js-footer__support"><?php esc_html_e('Support:', 'jerseysmiths'); ?> <a href="mailto:<?php echo esc_attr($support_email); ?>"><?php echo esc_html($support_email); ?></a> · <?php esc_html_e('Prices in', 'jerseysmiths'); ?> <?php echo esc_html(function_exists('get_woocommerce_currency') ? get_woocommerce_currency() : 'USD'); ?></span>
            <div class="js-footer__payment-strip">
                <img class="js-footer__payments"
                     src="<?php echo esc_url(JS_THEME_URI . '/assets/img/payment-marks.png'); ?>"
                     alt="<?php esc_attr_e('Payment logos for PayPal, Venmo, Visa, Mastercard, American Express, Discover, Apple Pay, Google Pay, BLIK, iDEAL, and Bancontact', 'jerseysmiths'); ?>"
                     width="1914"
                     height="248"
                     loading="lazy"
                     decoding="async">
            </div>
        </div>
    </div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
