<?php
/**
 * Create & publish all 7 Pitch Atelier static pages for Store C (www.jerseysmiths.com)
 * with tailored SEO Control metadata and WordPress/WooCommerce policy bindings.
 *
 * Run inside wpcli container scoped to Store C ONLY:
 *   ./scripts/wp.sh --url=https://www.jerseysmiths.com eval-file /opt/mutisite/scripts/create-jerseysmiths-pages.php
 */

if (!defined('ABSPATH')) {
    fwrite(STDERR, "Must run inside WordPress WP-CLI context.\n");
    exit(1);
}

$home = untrailingslashit(home_url('/'));
if (stripos($home, 'jerseysmiths.com') === false) {
    fwrite(STDERR, "Safety abort: expected jerseysmiths.com, got {$home}\n");
    exit(1);
}

$updated_date = wp_date('F j, Y');

$shipping_html = <<<HTML
<!-- wp:html -->
<div class="js-policy-highlights">
  <div class="js-highlight-tile">
    <span class="js-highlight-tile__label">Destinations</span>
    <span class="js-highlight-tile__value">Worldwide</span>
    <span class="js-highlight-tile__note">Tracked international delivery</span>
  </div>
  <div class="js-highlight-tile">
    <span class="js-highlight-tile__label">In-Stock Processing</span>
    <span class="js-highlight-tile__value">1–3 Business Days</span>
    <span class="js-highlight-tile__note">2–5 business days for custom prints</span>
  </div>
  <div class="js-highlight-tile">
    <span class="js-highlight-tile__label">Estimated Transit</span>
    <span class="js-highlight-tile__value">7–15 Calendar Days</span>
    <span class="js-highlight-tile__note">After carrier dispatch</span>
  </div>
  <div class="js-highlight-tile">
    <span class="js-highlight-tile__label">Customs &amp; Taxes</span>
    <span class="js-highlight-tile__value">Tax-Inclusive</span>
    <span class="js-highlight-tile__note">Duties covered — no surprise fees</span>
  </div>
</div>

<div class="js-policy-body">
  <div class="js-policy-main">
    <section class="js-policy-section">
      <h2>1. Shipping Coverage &amp; Live Rates</h2>
      <p>JerseySmiths ships <strong>worldwide</strong>. Exact shipping rates and any active free-shipping thresholds are pulled directly from our store shipping configuration and confirmed automatically at checkout before payment.</p>
<!-- /wp:html -->

<!-- wp:shortcode -->
[js_shipping_rates]
<!-- /wp:shortcode -->

<!-- wp:html -->
    </section>

    <section class="js-policy-section">
      <h2>2. Order Processing Time</h2>
      <p>Orders are verified, picked, quality-checked, and packed Monday through Friday (excluding public holidays):</p>
      <ul>
        <li><strong>Standard In-Stock Jerseys &amp; Kits:</strong> <strong>1–3 business days</strong> before dispatch.</li>
        <li><strong>Custom Name &amp; Number Jerseys:</strong> <strong>2–5 business days</strong> to allow precision heat-pressing and print inspection.</li>
      </ul>
      <p>Orders containing both standard and custom-printed items are normally shipped together once printing is complete.</p>
    </section>

    <section class="js-policy-section">
      <h2>3. Estimated Transit Time &amp; Tracking</h2>
      <p>Once dispatched, standard worldwide delivery takes approximately <strong>7–15 calendar days</strong> depending on destination and local postal handoff.</p>
      <p>As soon as your parcel leaves our warehouse, we email your tracking number to the address used at checkout. Tracking scans typically activate within 24–72 hours of label creation.</p>
    </section>

    <section class="js-policy-section">
      <h2>4. Tax-Inclusive Shipping (Duties &amp; Customs Covered)</h2>
      <p>All JerseySmiths orders are shipped on a <strong>tax-inclusive</strong> basis. Standard import duties and customs clearance charges are covered by us so you will not be asked for unexpected customs fees on delivery.</p>
      <p>Please ensure your shipping address, postal code, and contact phone/email are accurate at checkout so the local courier can complete delivery smoothly.</p>
    </section>

    <section class="js-policy-section">
      <h2>5. Order Changes &amp; Cancellations Before Dispatch</h2>
      <p>Need to update your shipping address, change a jersey size, edit custom printing, or cancel an order? Contact <a href="mailto:support@jerseysmiths.com">support@jerseysmiths.com</a> with your order number <strong>at any time before the parcel is dispatched</strong>.</p>
      <p>Once a shipment has been handed to the courier and a tracking number has been issued, we can no longer modify or cancel the parcel in transit; please refer to our <a href="/returns-refunds/">Returns &amp; Refunds Policy</a> after delivery.</p>
    </section>
  </div>

  <aside class="js-policy-aside">
    <div class="js-info-card">
      <span class="js-info-card__tag">Need Delivery Help?</span>
      <h3>Shipping Support</h3>
      <p><strong>Email:</strong> <a href="mailto:support@jerseysmiths.com">support@jerseysmiths.com</a></p>
      <p><strong>Hours:</strong> Mon–Fri · Reply within 24 hours</p>
      <p>Include your order number for faster carrier lookup or pre-dispatch address changes.</p>
    </div>
    <div class="js-info-card js-info-card--pine">
      <span class="js-info-card__tag">Related Policies</span>
      <h3>Helpful Links</h3>
      <ul class="js-quick-links-list">
        <li><a href="/returns-refunds/">30-Day Returns &amp; 365-Day Guarantee →</a></li>
        <li><a href="/size-guide/">Jersey Size &amp; Fit Guide →</a></li>
        <li><a href="/contact-us/">Contact Customer Support →</a></li>
      </ul>
    </div>
  </aside>
</div>
<!-- /wp:html -->
HTML;

$returns_html = <<<HTML
<!-- wp:html -->
<div class="js-policy-highlights">
  <div class="js-highlight-tile">
    <span class="js-highlight-tile__label">Return Window</span>
    <span class="js-highlight-tile__value">30 Days</span>
    <span class="js-highlight-tile__note">From delivery date</span>
  </div>
  <div class="js-highlight-tile">
    <span class="js-highlight-tile__label">Quality Guarantee</span>
    <span class="js-highlight-tile__value">365 Days</span>
    <span class="js-highlight-tile__note">Covers defects &amp; wrong items</span>
  </div>
  <div class="js-highlight-tile">
    <span class="js-highlight-tile__label">Refund Speed</span>
    <span class="js-highlight-tile__value">3–7 Business Days</span>
    <span class="js-highlight-tile__note">Back to original payment method</span>
  </div>
  <div class="js-highlight-tile">
    <span class="js-highlight-tile__label">Return Address</span>
    <span class="js-highlight-tile__value">Nearest Warehouse</span>
    <span class="js-highlight-tile__note">Assigned via customer support</span>
  </div>
</div>

<div class="js-policy-body">
  <div class="js-policy-main">
    <section class="js-policy-section">
      <h2>1. 30-Day Returns &amp; Exchanges</h2>
      <p>You may request a return or exchange within <strong>30 calendar days</strong> of receiving your order. To qualify for a standard return:</p>
      <ul>
        <li>Items must be unworn, unwashed, and in original condition with all tags and packaging intact.</li>
        <li>Original proof of purchase or order number is required.</li>
      </ul>
      <p>For non-quality returns (such as change of mind or sizing preference), the customer is responsible for return shipping costs. To pick the right cut before ordering, review our <a href="/size-guide/">Size &amp; Fit Guide</a>.</p>
    </section>

    <section class="js-policy-section">
      <h2>2. 365-Day Quality Guarantee</h2>
      <p>We stand behind every stitch and print with a <strong>365-Day Quality Guarantee</strong>. If your jersey arrives damaged, has a manufacturing defect, experiences abnormal crest/print peeling under normal cold-wash care, or does not match the item you ordered, email <a href="mailto:support@jerseysmiths.com">support@jerseysmiths.com</a> with your order number and clear photos.</p>
      <p>Once verified, we will arrange a <strong>free replacement or full refund</strong> at no return shipping cost to you.</p>
    </section>

    <section class="js-policy-section">
      <h2>3. Custom Printed Jerseys (Name &amp; Number)</h2>
      <p>Because custom-printed jerseys are pressed specifically to your requested name and number, <strong>personalized items cannot be returned or exchanged for change of mind or sizing preference</strong>.</p>
      <p>If a custom jersey arrives with a printing error on our side, a manufacturing flaw, or the wrong garment/size compared to your order confirmation, it is fully covered under our 365-Day Quality Guarantee for a free replacement or full refund.</p>
    </section>

    <section class="js-policy-section">
      <h2>4. How to Start a Return &amp; Nearest Warehouse Address</h2>
      <ol>
        <li>Email <a href="mailto:support@jerseysmiths.com">support@jerseysmiths.com</a> (Mon–Fri, reply within 24 hours) with your order number, item(s), and reason for return (plus photos if claiming a defect).</li>
        <li>Our support team will confirm eligibility and provide the <strong>nearest regional warehouse return address</strong> along with simple return instructions.</li>
        <li>Please do not mail items back without contacting support first so your parcel is routed to the closest warehouse and matched smoothly to your order.</li>
      </ol>
    </section>

    <section class="js-policy-section">
      <h2>5. Refund Processing Time</h2>
      <p>Once your returned parcel is received and inspected—or immediately after a quality-guarantee refund is approved—your refund is issued back to your <strong>original payment method within 3–7 business days</strong>. Your bank or card issuer may take an additional few days to post the credit on your statement.</p>
    </section>
  </div>

  <aside class="js-policy-aside">
    <div class="js-info-card">
      <span class="js-info-card__tag">Start a Request</span>
      <h3>Returns &amp; Guarantee Desk</h3>
      <p><strong>Email:</strong> <a href="mailto:support@jerseysmiths.com">support@jerseysmiths.com</a></p>
      <p><strong>Hours:</strong> Mon–Fri · Reply within 24 hours</p>
      <p>Contact us first to receive the nearest regional return warehouse address.</p>
    </div>
    <div class="js-info-card js-info-card--pine">
      <span class="js-info-card__tag">Before You Return</span>
      <h3>Need Sizing or Order Help?</h3>
      <ul class="js-quick-links-list">
        <li><a href="/contact-us/">Open Support Message Form →</a></li>
        <li><a href="/shipping-policy/">Shipping &amp; Pre-Dispatch Changes →</a></li>
        <li><a href="/size-guide/">Compare Fan vs. Player Sizing →</a></li>
      </ul>
    </div>
  </aside>
</div>
<!-- /wp:html -->
HTML;

$terms_html = <<<HTML
<!-- wp:html -->
<div class="js-policy-body">
  <div class="js-policy-main">
    <section class="js-policy-section">
      <h2>1. Overview &amp; Acceptance of Terms</h2>
      <p>Welcome to <strong>JerseySmiths</strong> (<code>www.jerseysmiths.com</code>). By visiting our website, creating an account, or placing an order, you agree to be bound by these Terms of Service together with our <a href="/shipping-policy/">Shipping Policy</a>, <a href="/returns-refunds/">Returns &amp; Refunds Policy</a>, and <a href="/privacy-policy/">Privacy Policy</a>.</p>
      <p><em>Last updated: {$updated_date}.</em></p>
    </section>

    <section class="js-policy-section">
      <h2>2. Products, Sizing &amp; Custom Printing</h2>
      <p>We strive to display accurate product photography, colorway details, and measurement charts across Men’s, Women’s, Kids &amp; Youth, and Toddler soccer apparel. Minor color variations may occur due to screen display differences, and garment measurements carry a normal 1–2 cm manufacturing tolerance.</p>
      <p>When ordering a <strong>Custom Name &amp; Number</strong> jersey, you are responsible for verifying spelling, capitalization, and number accuracy before completing checkout. Custom printing requires 2–5 business days of processing and is non-returnable except for quality defects or fulfillment errors.</p>
    </section>

    <section class="js-policy-section">
      <h2>3. Pricing, Currency &amp; Payments</h2>
      <p>All prices displayed on JerseySmiths are listed in USD unless otherwise indicated at checkout. Shipping fees (where applicable) are calculated automatically at checkout according to our live shipping settings. Orders are shipped on a tax-inclusive basis.</p>
      <p>We reserve the right to update product availability, pricing, or promotional offers without prior notice. If an order cannot be fulfilled due to stock unavailability or a verified pricing error, we will contact you promptly and issue a full refund.</p>
    </section>

    <section class="js-policy-section">
      <h2>4. Order Modifications, Shipping &amp; Returns</h2>
      <p>You may request an address update, size change, or order cancellation at any time <strong>before dispatch</strong> by emailing <a href="mailto:support@jerseysmiths.com">support@jerseysmiths.com</a>. Once shipped, orders are governed by our <a href="/shipping-policy/">Shipping Policy</a> and <a href="/returns-refunds/">Returns &amp; Refunds Policy</a> (including our 30-day return window and 365-day quality guarantee).</p>
    </section>

    <section class="js-policy-section">
      <h2>5. Customer Accounts &amp; Acceptable Use</h2>
      <p>You are responsible for keeping your account credentials confidential and for all activity under your account. You agree not to misuse the site, submit fraudulent orders, scrape automated data, or attempt unauthorized access to our systems.</p>
    </section>

    <section class="js-policy-section">
      <h2>6. Intellectual Property &amp; Limitation of Liability</h2>
      <p>All original website design, store copy, photography layouts, and brand elements belonging to JerseySmiths may not be reproduced commercially without permission. To the fullest extent permitted by applicable law, JerseySmiths’ liability for any claim arising out of a purchase shall not exceed the total amount paid for the specific order in question.</p>
    </section>

    <section class="js-policy-section">
      <h2>7. Updates &amp; Contact</h2>
      <p>We may update these Terms of Service periodically to reflect operational or legal changes; the updated date at the top of this page indicates the latest version. For any questions about these terms, reach us at <a href="mailto:support@jerseysmiths.com">support@jerseysmiths.com</a> (Mon–Fri, reply within 24 hours).</p>
    </section>
  </div>

  <aside class="js-policy-aside">
    <div class="js-info-card">
      <span class="js-info-card__tag">Store Operator</span>
      <h3>JerseySmiths</h3>
      <p><strong>Website:</strong> www.jerseysmiths.com</p>
      <p><strong>Support:</strong> <a href="mailto:support@jerseysmiths.com">support@jerseysmiths.com</a></p>
      <p><strong>Hours:</strong> Mon–Fri · 24h response</p>
      <p><strong>Return Warehouse:</strong> Assigned via email to your nearest regional hub.</p>
    </div>
    <div class="js-info-card js-info-card--pine">
      <span class="js-info-card__tag">Store Policies</span>
      <h3>Policy Hub</h3>
      <ul class="js-quick-links-list">
        <li><a href="/privacy-policy/">Privacy Policy →</a></li>
        <li><a href="/shipping-policy/">Shipping Policy →</a></li>
        <li><a href="/returns-refunds/">Returns &amp; Refunds Policy →</a></li>
      </ul>
    </div>
  </aside>
</div>
<!-- /wp:html -->
HTML;

$privacy_html = <<<HTML
<!-- wp:html -->
<div class="js-policy-body">
  <div class="js-policy-main">
    <section class="js-policy-section">
      <h2>1. Who We Are</h2>
      <p>This Privacy Policy explains how <strong>JerseySmiths</strong> (<code>www.jerseysmiths.com</code>) collects, uses, and safeguards your personal information when you visit our store, create an account, or place an order.</p>
      <p><em>Last updated: {$updated_date}.</em></p>
    </section>

    <section class="js-policy-section">
      <h2>2. Information We Collect</h2>
      <ul>
        <li><strong>Order &amp; Contact Information:</strong> Name, email address, phone number, billing and shipping addresses, order history, and any custom jersey printing text you submit.</li>
        <li><strong>Account Information:</strong> Username/email, saved addresses, and encrypted authentication credentials if you register an account.</li>
        <li><strong>Payment Information:</strong> Payments are processed securely through third-party payment providers. JerseySmiths does <strong>not</strong> store your full credit card number or CVV code on our servers.</li>
        <li><strong>Technical &amp; Usage Data:</strong> Essential session cookies (for shopping cart, checkout, and login), IP address, browser type, and basic site performance metrics.</li>
      </ul>
    </section>

    <section class="js-policy-section">
      <h2>3. How We Use Your Information</h2>
      <ul>
        <li>To process, print, pack, ship, and track your orders worldwide.</li>
        <li>To send transactional order confirmations, tracking numbers, and customer support responses.</li>
        <li>To administer our 30-day return window, assign the nearest return warehouse, and honor our 365-day quality guarantee.</li>
        <li>To prevent fraudulent transactions, secure site logins, and maintain store reliability.</li>
      </ul>
    </section>

    <section class="js-policy-section">
      <h2>4. Sharing With Trusted Service Providers</h2>
      <p>We never sell your personal data. We only share necessary information with service partners who help fulfill your order—such as payment processors, printing and warehouse fulfillment partners, shipping carriers, and transactional email delivery providers—strictly for completing your purchase and support requests.</p>
    </section>

    <section class="js-policy-section">
      <h2>5. Cookies &amp; Session Storage</h2>
      <p>We use essential cookies so WooCommerce can keep items in your shopping cart, preserve login state, and complete secure checkout. You can control or delete cookies through your browser settings, though disabling essential cookies may prevent checkout from working properly.</p>
    </section>

    <section class="js-policy-section">
      <h2>6. Data Retention &amp; Your Privacy Rights</h2>
      <p>We retain order records only as long as needed to fulfill orders, honor our 365-day quality guarantee, and meet accounting or legal obligations. Depending on your jurisdiction, you may request access to, correction of, export of, or deletion of your personal data at any time.</p>
      <p>To submit a privacy request, email <a href="mailto:support@jerseysmiths.com">support@jerseysmiths.com</a> from the email address associated with your order or account, and our team will respond within 24 hours (Mon–Fri).</p>
    </section>
  </div>

  <aside class="js-policy-aside">
    <div class="js-info-card">
      <span class="js-info-card__tag">Privacy Contact</span>
      <h3>Data &amp; Privacy Requests</h3>
      <p><strong>Email:</strong> <a href="mailto:support@jerseysmiths.com">support@jerseysmiths.com</a></p>
      <p><strong>Response:</strong> Mon–Fri within 24 hours</p>
      <p>Request a copy, update, or deletion of your customer data anytime.</p>
    </div>
    <div class="js-info-card js-info-card--pine">
      <span class="js-info-card__tag">Your Security</span>
      <h3>Key Commitments</h3>
      <ul class="js-quick-links-list">
        <li><a href="/terms-of-service/">Terms of Service →</a></li>
        <li><a href="/returns-refunds/">Returns &amp; 365-Day Guarantee →</a></li>
        <li><a href="/contact-us/">Contact Support →</a></li>
      </ul>
    </div>
  </aside>
</div>
<!-- /wp:html -->
HTML;

$pages = [
    [
        'slug'        => 'shipping-policy',
        'title'       => 'Shipping Policy',
        'content'     => $shipping_html,
        'seo_title'   => 'Shipping Policy — Worldwide Tax-Inclusive Delivery | JerseySmiths',
        'seo_desc'    => 'Worldwide tax-inclusive soccer jersey shipping in 7–15 calendar days, with 1–3 business day standard processing, 2–5 days for custom prints, and free pre-dispatch edits.',
        'reuse_id'    => 0,
    ],
    [
        'slug'        => 'returns-refunds',
        'title'       => 'Returns & Refunds Policy',
        'content'     => $returns_html,
        'seo_title'   => 'Returns & Refunds — 30-Day Returns & 365-Day Guarantee | JerseySmiths',
        'seo_desc'    => 'Learn about JerseySmiths 30-day return window, 365-day quality guarantee, custom jersey printing rules, nearest regional warehouse returns, and 3–7 business day refunds.',
        'reuse_id'    => 8, // Existing draft Refund and Returns Policy page
    ],
    [
        'slug'        => 'terms-of-service',
        'title'       => 'Terms of Service',
        'content'     => $terms_html,
        'seo_title'   => 'Terms of Service | JerseySmiths',
        'seo_desc'    => 'Read JerseySmiths Terms of Service covering soccer jersey orders, custom name and number printing, USD checkout pricing, pre-dispatch edits, and buyer protection.',
        'reuse_id'    => 0,
    ],
    [
        'slug'        => 'privacy-policy',
        'title'       => 'Privacy Policy',
        'content'     => $privacy_html,
        'seo_title'   => 'Privacy Policy | JerseySmiths',
        'seo_desc'    => 'Understand how JerseySmiths collects, protects, and uses your order, account, and cookie data—and how to request access or deletion via support@jerseysmiths.com.',
        'reuse_id'    => 0,
    ],
    [
        'slug'        => 'size-guide',
        'title'       => 'Size Guide',
        'content'     => "<!-- wp:shortcode -->\n[js_size_guide_page]\n<!-- /wp:shortcode -->",
        'seo_title'   => 'Soccer Jersey Size & Fit Guide — Men, Women, Kids & Baby | JerseySmiths',
        'seo_desc'    => 'Compare Fan Version vs. Player Version soccer jersey fits and check exact chest, bust, and height charts for Men S–3XL, Women XS–2XL, Kids 5–16Y, and Toddler 1–4Y kits.',
        'reuse_id'    => 0,
    ],
    [
        'slug'        => 'contact-us',
        'title'       => 'Contact Us',
        'content'     => "<!-- wp:shortcode -->\n[js_contact_form]\n<!-- /wp:shortcode -->",
        'seo_title'   => 'Contact Us — Customer Support & Order Help | JerseySmiths',
        'seo_desc'    => 'Reach JerseySmiths support at support@jerseysmiths.com (Mon–Fri, reply within 24 hours) for order edits before dispatch, sizing help, custom printing, or return warehouse details.',
        'reuse_id'    => 0,
    ],
    [
        'slug'        => 'follow-us',
        'title'       => 'Follow Us',
        'content'     => "<!-- wp:shortcode -->\n[js_follow_us_page]\n<!-- /wp:shortcode -->",
        'seo_title'   => 'Follow Us — JerseySmiths Community & Social Channels',
        'seo_desc'    => 'Connect with the JerseySmiths soccer jersey community for upcoming social channels, 2026 World Cup kit drops, Fan vs. Player fit guides, and creator inquiries.',
        'reuse_id'    => 0,
    ],
];

// Disable KSES briefly so structured HTML tables/SVG/attributes save intact cleanly
kses_remove_filters();

$created_ids = [];
foreach ($pages as $cfg) {
    $existing = get_page_by_path($cfg['slug'], OBJECT, 'page');
    $target_id = 0;

    if ($existing instanceof WP_Post) {
        $target_id = (int) $existing->ID;
    } elseif ($cfg['reuse_id'] > 0) {
        $draft = get_post($cfg['reuse_id']);
        if ($draft instanceof WP_Post && $draft->post_type === 'page') {
            $target_id = (int) $draft->ID;
        }
    }

    $post_data = [
        'post_type'    => 'page',
        'post_status'  => 'publish',
        'post_title'   => $cfg['title'],
        'post_name'    => $cfg['slug'],
        'post_content' => $cfg['content'],
    ];

    if ($target_id > 0) {
        $post_data['ID'] = $target_id;
        $page_id = wp_update_post($post_data, true);
        $action  = 'UPDATED';
    } else {
        $page_id = wp_insert_post($post_data, true);
        $action  = 'CREATED';
    }

    if (is_wp_error($page_id)) {
        fwrite(STDERR, "ERROR {$cfg['slug']}: " . $page_id->get_error_message() . "\n");
        continue;
    }

    update_post_meta((int) $page_id, '_seo_control_page_seo_title', $cfg['seo_title']);
    update_post_meta((int) $page_id, '_seo_control_page_meta_description', $cfg['seo_desc']);

    $created_ids[$cfg['slug']] = (int) $page_id;
    echo sprintf("%s id=%d slug=%s url=%s\n", $action, (int) $page_id, $cfg['slug'], get_permalink((int) $page_id));
}

kses_init_filters();

// Bind WordPress Privacy Policy & WooCommerce Terms pages
if (!empty($created_ids['privacy-policy'])) {
    update_option('wp_page_for_privacy_policy', $created_ids['privacy-policy']);
    echo "BOUND wp_page_for_privacy_policy=" . $created_ids['privacy-policy'] . "\n";
}
if (!empty($created_ids['terms-of-service'])) {
    update_option('woocommerce_terms_page_id', $created_ids['terms-of-service']);
    echo "BOUND woocommerce_terms_page_id=" . $created_ids['terms-of-service'] . "\n";
}

// Purge Store C Page Cache
if (class_exists(\MutisiteShop\PageCache\Page_Cache::class)) {
    \MutisiteShop\PageCache\Page_Cache::instance()->purge(false, 'Published JerseySmiths static policy & support pages');
    echo "PURGED Store C page cache\n";
}
