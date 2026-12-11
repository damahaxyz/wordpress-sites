<?php
/**
 * Publish editable static & policy pages for HoopGrid stores.
 * Policy structure aligned with courtvoro.com:
 * - Dynamic service@<root-domain> support email
 * - 30-day return window + 365-day limited quality guarantee (incl. personalized jerseys)
 * - No hardcoded entity name, street address, or fixed support hours
 *
 * Usage:
 *   ./scripts-ai/wp.sh --url=https://www.hoopvero.com eval-file /opt/mutisite/scripts-ai/publish-hoopgrid-pages.php
 */

if (!defined('WP_CLI') || !WP_CLI) {
    exit("Run via WP-CLI.\n");
}

$host = (string) wp_parse_url(home_url(), PHP_URL_HOST);
if (get_current_blog_id() === 1 && $host === 'www.courtvoro.com') {
    WP_CLI::error('Refusing to overwrite pages on production Store A (www.courtvoro.com).');
}

$brand     = esc_html((string) get_bloginfo('name'));
$root_host = preg_replace('/^www\./i', '', $host);
$email     = esc_html('service@' . ($root_host ?: 'example.com'));
$shop_url  = esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/'));
$custom_t  = taxonomy_exists('product_cat') ? get_term_by('slug', 'custom-jerseys', 'product_cat') : false;
$custom_url = esc_url(($custom_t && !is_wp_error($custom_t)) ? get_term_link($custom_t) : $shop_url);

$url_for = static fn(string $slug): string => esc_url(home_url('/' . ltrim($slug, '/') . '/'));

$shipping_offer_block = shortcode_exists('mutisite_shipping_offer')
    ? '[mutisite_shipping_offer]'
    : '<div class="hg-callout"><strong>Free Standard Shipping</strong> on qualifying orders of <strong>$29.90 USD or more</strong>.</div>';

$pages = [
    'about-us' => [
        'title'    => 'About Us',
        'template' => 'page-templates/full-width-editorial.php',
        'content'  => <<<HTML
<section class="hg-editorial-hero">
  <div class="hg-container">
    <span class="hg-eyebrow">ABOUT {$brand}</span>
    <h1>Built for Fans Who Care About Every Stitch, Colorway &amp; Era.</h1>
    <p>{$brand} is a dedicated NBA jersey storefront covering all 30 franchises — from current-season Icon and City Editions to Hardwood Classics and personalized name-and-number jerseys.</p>
    <div class="hg-hero__ctas">
      <a class="hg-btn hg-btn--primary" href="{$shop_url}">Explore All Jerseys</a>
      <a class="hg-btn hg-btn--outline" href="{$custom_url}">Customize a Jersey</a>
    </div>
  </div>
</section>

<section class="hg-editorial-section">
  <div class="hg-container">
    <div class="hg-editorial-grid">
      <div class="hg-editorial-card">
        <h3>Shop by Player, Color &amp; Cut</h3>
        <p>Skip endless scrolling. Filter our catalog in seconds by star player, colorway, Swingman vs. Fast Break cut, audience, season, and price range.</p>
      </div>
      <div class="hg-editorial-card">
        <h3>Live Custom Preview</h3>
        <p>Personalizing a jersey shouldn&rsquo;t be a guessing game. Preview your custom name and number directly on the back of your jersey before adding to cart.</p>
      </div>
      <div class="hg-editorial-card">
        <h3>Confident Fit Guidance</h3>
        <p>Every product page includes our height/weight size recommender, cut comparison table, and detailed chest measurements so you order the right size the first time.</p>
      </div>
    </div>
  </div>
</section>

<section class="hg-editorial-section hg-editorial-section--muted">
  <div class="hg-container">
    <div class="hg-editorial-grid">
      <div class="hg-editorial-card">
        <h3>30-Day Hassle-Free Returns</h3>
        <p>Not the right fit? Unworn standard jerseys can be returned or exchanged within 30 days. Read our <a href="{$url_for('returns-refunds')}">Returns &amp; Refunds</a> policy.</p>
      </div>
      <div class="hg-editorial-card">
        <h3>365-Day Quality Warranty</h3>
        <p>Covered against manufacturing defects in seams, fabric, and lettering under normal wear and care — including personalized jerseys.</p>
      </div>
      <div class="hg-editorial-card">
        <h3>100% Encrypted Payment</h3>
        <p>Every checkout is protected with SSL encryption and trusted payment gateways. Need help? Reach us via <a href="{$url_for('contact-us')}">Contact Us</a>.</p>
      </div>
    </div>
  </div>
</section>
HTML,
    ],

    'size-guide' => [
        'title'    => 'Size Guide',
        'template' => 'page-templates/full-width-editorial.php',
        'content'  => <<<HTML
<section class="hg-editorial-hero">
  <div class="hg-container">
    <span class="hg-eyebrow">FIT &amp; MEASUREMENTS</span>
    <h1>Jersey Size Guide</h1>
    <p>Compare chest measurements and jersey cuts before ordering. For a relaxed fit or wearing over a hoodie, we recommend sizing up one size.</p>
  </div>
</section>

<section class="hg-editorial-section">
  <div class="hg-container">
    <h2 class="jersey-h">Men&rsquo;s &amp; Unisex Jerseys (XS–5XL)</h2>
    <div class="jersey-sizechart">
      <table class="jersey-size-chart">
        <tr><th>Size</th><th>Chest (in)</th><th>Chest (cm)</th><th>Suggested Height</th></tr>
        <tr><td>XS</td><td>31.5–35</td><td>80–89</td><td>160–168 cm</td></tr>
        <tr><td>S</td><td>35–37.5</td><td>89–95</td><td>168–174 cm</td></tr>
        <tr><td>M</td><td>37.5–41</td><td>95–104</td><td>174–180 cm</td></tr>
        <tr><td>L</td><td>41–44</td><td>104–112</td><td>180–186 cm</td></tr>
        <tr><td>XL</td><td>44–48.5</td><td>112–123</td><td>186–192 cm</td></tr>
        <tr><td>2XL</td><td>48.5–53.5</td><td>123–136</td><td>190–198 cm</td></tr>
        <tr><td>3XL</td><td>53.5–58</td><td>136–147</td><td>195–205 cm</td></tr>
        <tr><td>4XL</td><td>58–63</td><td>147–160</td><td>200+ cm</td></tr>
        <tr><td>5XL</td><td>63–68</td><td>160–173</td><td>200+ cm</td></tr>
      </table>
    </div>

    <h2 class="jersey-h">Youth &amp; Kids Jerseys</h2>
    <div class="jersey-sizechart">
      <table class="jersey-size-chart">
        <tr><th>Size</th><th>Age Guide</th><th>Chest (in)</th><th>Height (cm)</th></tr>
        <tr><td>S</td><td>6–8 yrs</td><td>26–28</td><td>122–134 cm</td></tr>
        <tr><td>M</td><td>8–10 yrs</td><td>28–30.5</td><td>134–146 cm</td></tr>
        <tr><td>L</td><td>10–12 yrs</td><td>30.5–33</td><td>146–158 cm</td></tr>
        <tr><td>XL</td><td>12–14 yrs</td><td>33–36</td><td>158–170 cm</td></tr>
      </table>
    </div>

    <h2 class="jersey-h">Cut Comparison: Swingman vs. Fast Break vs. Replica</h2>
    <table class="jersey-specs">
      <tr><th>Swingman</th><td>Athletic tailored cut with double-knit breathable mesh and heat-applied twill name &amp; numbers.</td></tr>
      <tr><th>Fast Break</th><td>Lightweight FanFit drape in soft breathable polyester with crisp heat-sealed graphics for everyday wear.</td></tr>
      <tr><th>Replica</th><td>Classic relaxed silhouette with durable fan-grade mesh and screen-printed team graphics.</td></tr>
    </table>
  </div>
</section>
HTML,
    ],

    'shipping-delivery' => [
        'title'    => 'Shipping & Delivery',
        'template' => 'default',
        'content'  => <<<HTML
<h2>Shipping Offers</h2>
{$shipping_offer_block}
<p>Available shipping methods and costs depend on your delivery address and the items in your order. Enter a complete address at checkout to see the options for your order.</p>

<h2>Processing and Delivery</h2>
<p>Refer to any estimate shown at checkout or in your order notification. Processing is the time needed to prepare your order; transit time begins after dispatch. Check the product and order details for any timing specific to your items.</p>

<h2>Tracking and Delays</h2>
<p>If tracking is available, use the carrier link in your dispatch notification. If we cannot ship within the stated time, we will notify you and offer applicable options, including cancellation and a refund for unshipped merchandise where required.</p>

<h2>Address Changes and Delivery Problems</h2>
<p>Check your address before ordering, including apartment or unit number. Contact us promptly at <a href="mailto:{$email}">{$email}</a> if your address is wrong, tracking stops updating, the parcel is marked delivered but missing, or it arrives damaged. Include your order number and tracking details if available.</p>

<h2>International Delivery</h2>
<p>If checkout offers delivery to your destination, review the charges shown before ordering. Destination taxes, duties, or carrier fees may apply to international shipments, depending on the destination and shipping option. Ask us before ordering if it is unclear which charges are included.</p>
HTML,
    ],

    'returns-refunds' => [
        'title'    => 'Returns & Refunds',
        'template' => 'default',
        'content'  => <<<HTML
<h2>30-Day Return Window</h2>
<p>You may request a return or size exchange within <strong>30 days</strong> of delivery for unworn, unwashed standard jerseys in original condition with tags attached. Email <a href="mailto:{$email}">{$email}</a> for the correct return address and instructions before mailing anything.</p>
<p>Customers cover return postage unless applicable law or an offer for your order provides otherwise. {$brand} will arrange any required return shipping for a covered defect or a fulfillment error.</p>

<h2>Custom Personalized Jerseys</h2>
<p>Personalized name-and-number jerseys are made to order and are non-returnable for sizing or change of mind, unless the item arrives damaged, defective, or with a fulfillment error. Personalized jerseys remain covered under our 365-day limited quality guarantee below.</p>

<h2>365-Day Limited Quality Guarantee</h2>
<p>{$brand} covers defects in materials or workmanship that appear during normal use within <strong>365 days of delivery</strong> on items purchased from this store, including personalized jerseys. Examples include:</p>
<ul>
  <li>Seams opening or stitching coming loose because of a manufacturing defect.</li>
  <li>Premature lifting, peeling, or cracking of printed names or numbers when care instructions are followed.</li>
  <li>Fabric breaking down prematurely under normal wear and washing.</li>
</ul>
<p>Ordinary wear and damage caused by accidents, misuse, or improper care are outside this voluntary coverage. Email <a href="mailto:{$email}">{$email}</a> with proof of purchase, a short description, and photos if available. For a covered defect, {$brand} will repair or replace the item at no charge, or refund the purchase price if an appropriate repair or replacement is unavailable.</p>

<h2>Refunds</h2>
<p>Approved refunds are issued to your original payment method where possible. We will let you know once the refund is issued; the time it takes to appear on your statement depends on your payment provider.</p>
<p>Questions about a return, exchange, or guarantee claim? Email <a href="mailto:{$email}">{$email}</a>.</p>
HTML,
    ],

    'faq' => [
        'title'    => 'Frequently Asked Questions',
        'template' => 'default',
        'content'  => <<<HTML
<p>Quick answers to the most common questions about sizing, custom jerseys, shipping, and orders at {$brand}.</p>
<div class="hg-faq-list">
  <details class="hg-faq-item" open>
    <summary>What is the difference between Swingman and Fast Break jerseys?</summary>
    <p>Swingman jerseys feature an athletic tailored cut with double-knit mesh and heat-applied twill graphics. Fast Break jerseys use a lighter, softer FanFit polyester drape designed for everyday comfort.</p>
  </details>
  <details class="hg-faq-item">
    <summary>How do I choose the right size?</summary>
    <p>Use the interactive Height &amp; Weight Size Calculator on every product page or check our full <a href="{$url_for('size-guide')}">Size Guide</a>. If you plan to wear your jersey over a hoodie, size up one size.</p>
  </details>
  <details class="hg-faq-item">
    <summary>How does custom name &amp; number personalization work?</summary>
    <p>On any <a href="{$custom_url}">Custom Jersey</a> page, enter up to 12 uppercase letters for the name and 1–2 digits (0–99) for the number. The live preview shows how it will look on the back before you add to cart.</p>
  </details>
  <details class="hg-faq-item">
    <summary>What does the 365-day limited quality guarantee cover?</summary>
    <p>It covers manufacturing defects in seams, fabric, or printed names and numbers during normal wear and washing within 365 days of delivery, including personalized jerseys. See <a href="{$url_for('returns-refunds')}">Returns &amp; Refunds</a> for details.</p>
  </details>
  <details class="hg-faq-item">
    <summary>How should I wash my jersey?</summary>
    <p>Machine wash cold inside out with similar colors on a gentle cycle. Do not bleach, do not iron directly over graphics, and hang dry or tumble dry low.</p>
  </details>
</div>
HTML,
    ],

    'contact-us' => [
        'title'    => 'Contact Us',
        'template' => 'default',
        'content'  => <<<HTML
<p>Email {$brand} customer support at <a href="mailto:{$email}">{$email}</a> for help with jersey sizing, orders, deliveries, returns, and quality claims.</p>

<h2>Order and Delivery Questions</h2>
<p>Include your order number and the email address used at checkout. For a delivery issue, include the tracking number if available. For damage, a wrong item, or a quality issue, include a short description and photos if available.</p>

<h2>Returns and Quality Claims</h2>
<p>See our <a href="{$url_for('returns-refunds')}">Returns &amp; Refunds</a> page for the 30-day return window and 365-day limited quality guarantee. Email us at <a href="mailto:{$email}">{$email}</a> for the correct return address and instructions before mailing anything.</p>

<h2>Questions Before Ordering</h2>
<p>Start with our <a href="{$url_for('size-guide')}">Size Guide</a> or <a href="{$url_for('faq')}">FAQ</a>. For a privacy request, email us with the subject &ldquo;Privacy request&rdquo;. Please keep passwords and full payment card details out of your message.</p>
HTML,
    ],

    'terms-of-service' => [
        'title'    => 'Terms of Service',
        'template' => 'default',
        'content'  => <<<HTML
<p>These terms describe purchases from the {$brand} online store. Read them together with the product listing and the order details shown at checkout.</p>

<h2>Products and Personalization</h2>
<p>Review the product&rsquo;s size, edition, availability, and customization options before ordering. If a personalization field is available, check the spelling, number, and other selections in your cart. Contact us promptly about an error; changes depend on the order&rsquo;s processing stage.</p>

<h2>Orders, Prices and Payment</h2>
<p>Provide accurate contact, billing, and delivery details. Review your order total, currency, shipping charges, and any taxes shown at checkout before submitting. If an item is unavailable or an order cannot be fulfilled, we will contact you about the affected item and applicable refund.</p>

<h2>Shipping, Returns and Guarantee</h2>
<p>See <a href="{$url_for('shipping-delivery')}">Shipping &amp; Delivery</a> for delivery options and delays. The <a href="{$url_for('returns-refunds')}">Returns &amp; Refunds</a> policy describes the 30-day return period and the 365-day limited quality guarantee, including how to make a claim.</p>

<h2>Personal Information and Consumer Rights</h2>
<p>See the <a href="{$url_for('privacy-policy')}">Privacy Policy</a> for how we handle your information. These terms and store policies are in addition to any rights or remedies you have under applicable consumer law.</p>

<h2>Contact</h2>
<p>For questions about these terms or an order, email <a href="mailto:{$email}">{$email}</a>.</p>
HTML,
    ],

    'privacy-policy' => [
        'title'    => 'Privacy Policy',
        'template' => 'default',
        'content'  => <<<HTML
<p>{$brand} respects your privacy and is committed to protecting the personal information you share when browsing or ordering from our store.</p>

<h2>Information We Collect</h2>
<ul>
  <li>Order details: name, shipping/billing address, email address, phone number, and selected product or personalization options.</li>
  <li>Payment information is processed securely by encrypted third-party payment gateways; we do not store full payment card numbers on our servers.</li>
  <li>Essential cookies required for shopping cart, checkout, and account sessions.</li>
</ul>

<h2>How We Use Your Information</h2>
<p>We use your information strictly to fulfill orders, send transactional order and shipping notifications, provide customer support, and prevent fraud.</p>

<h2>Your Rights and Contact</h2>
<p>To request access to, correction of, or deletion of your personal data, email <a href="mailto:{$email}">{$email}</a> with the subject &ldquo;Privacy request&rdquo;.</p>
HTML,
    ],

    'track-order' => [
        'title'    => 'Track Your Order',
        'template' => 'default',
        'content'  => <<<HTML
<p>Enter your Order ID and the billing email address used at checkout to check your latest order status and fulfillment details. You can find your Order ID in your {$brand} order confirmation email.</p>

[woocommerce_order_tracking]

<div class="hg-callout">
  <strong>Have an account?</strong> Sign in on <a href="{$url_for('my-account')}">My Account</a> to view your full order history, saved addresses, and tracking updates in one place.
</div>

<h2>Need Help With a Shipment?</h2>
<p>Review estimated dispatch and delivery windows on our <a href="{$url_for('shipping-delivery')}">Shipping &amp; Delivery</a> page, or email <a href="mailto:{$email}">{$email}</a> with your order number and our team will help right away.</p>
HTML,
    ],
];

$published = 0;
$skipped   = 0;

foreach ($pages as $slug => $cfg) {
    $existing = get_page_by_path($slug);
    if ($existing && trim((string) $existing->post_content) !== '' && !get_post_meta($existing->ID, '_hg_page_managed', true)) {
        WP_CLI::log("Skipped existing unmanaged page: {$slug} (#{$existing->ID})");
        $skipped++;
        continue;
    }

    $post_id = wp_insert_post(
        wp_slash([
            'ID'           => $existing ? (int) $existing->ID : 0,
            'post_type'    => 'page',
            'post_name'    => $slug,
            'post_title'   => $cfg['title'],
            'post_status'  => 'publish',
            'post_content' => $cfg['content'],
        ]),
        true
    );
    if (is_wp_error($post_id)) {
        WP_CLI::error("Failed publishing {$slug}: " . $post_id->get_error_message());
    }
    $post_id = (int) $post_id;
    update_post_meta($post_id, '_wp_page_template', $cfg['template']);
    update_post_meta($post_id, '_hg_page_managed', '1');
    if ($slug === 'privacy-policy') {
        update_option('wp_page_for_privacy_policy', $post_id);
    }
    WP_CLI::log("Published {$slug}: " . get_permalink($post_id));
    $published++;
}

$sample = get_page_by_path('sample-page');
if ($sample) {
    wp_delete_post((int) $sample->ID, true);
    WP_CLI::log('Removed default Sample Page.');
}

WP_CLI::success(sprintf('Static pages ready on %s (support=%s): published=%d, skipped=%d.', home_url(), $email, $published, $skipped));
