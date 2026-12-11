<?php
/**
 * Store C (JerseySmiths) Launch Polish:
 * 1. Import 1200x630 brand cover image into Media Library and bind to SEO Control default_og_image.
 * 2. Optimize native WooCommerce transactional email palette, logo width, footer, and
 *    customer email additional_content (zero extra plugins, strictly Store C).
 *
 * No declare(strict_types=1) because WP-CLI eval-file wraps inside eval().
 */

if (!defined('ABSPATH')) {
    fwrite(STDERR, "Must run inside WordPress/WP-CLI.\n");
    exit(1);
}

$home = home_url('/');
if (stripos($home, 'jerseysmiths.com') === false) {
    fwrite(STDERR, "Safety abort: expected jerseysmiths.com, got {$home}\n");
    exit(1);
}

// --- 1. Import 1200x630 Brand OG Cover Image (idempotent) ---
$img_file = __DIR__ . '/jerseysmiths-brand-cover-1200x630.jpg';
if (!file_exists($img_file)) {
    fwrite(STDERR, "Missing OG cover file: {$img_file}\n");
    exit(1);
}

$existing = get_posts([
    'post_type'      => 'attachment',
    'post_status'    => 'inherit',
    'posts_per_page' => 1,
    'fields'         => 'ids',
    'meta_key'       => '_js_brand_asset',
    'meta_value'     => 'default_og_cover_1200x630',
]);

$og_att_id = 0;
if (!empty($existing)) {
    $og_att_id = (int) $existing[0];
} else {
    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';

    $uploaded = wp_upload_bits('jerseysmiths-brand-cover-1200x630.jpg', null, (string) file_get_contents($img_file));
    if (!empty($uploaded['error'])) {
        fwrite(STDERR, 'Upload failed: ' . $uploaded['error'] . "\n");
        exit(1);
    }

    $att_id = wp_insert_attachment([
        'post_title'     => 'JerseySmiths Brand Cover (1200x630)',
        'post_mime_type' => 'image/jpeg',
        'post_status'    => 'inherit',
        'guid'           => $uploaded['url'],
    ], $uploaded['file'], 0, true);

    if (is_wp_error($att_id)) {
        fwrite(STDERR, 'Insert attachment failed: ' . $att_id->get_error_message() . "\n");
        exit(1);
    }

    $og_att_id = (int) $att_id;
    $meta = wp_generate_attachment_metadata($og_att_id, $uploaded['file']);
    wp_update_attachment_metadata($og_att_id, $meta);
    update_post_meta($og_att_id, '_wp_attachment_image_alt', 'JerseySmiths — Football Jerseys & Custom Name & Number Printing');
    update_post_meta($og_att_id, '_js_brand_asset', 'default_og_cover_1200x630');
}

$og_url = (string) wp_get_attachment_image_url($og_att_id, 'full');
if ($og_url === '') {
    fwrite(STDERR, "Failed resolving attachment URL for ID {$og_att_id}\n");
    exit(1);
}

$seo = get_option('sitemap_control_settings', []);
if (!is_array($seo)) {
    $seo = [];
}
$seo['default_og_image'] = $og_url;
update_option('sitemap_control_settings', $seo);

// --- 2. Optimize Native WooCommerce Email Settings (Zero Extra Plugin) ---
$email_updates = [
    'woocommerce_email_auto_sync_with_theme'  => 'no',
    'woocommerce_email_from_name'             => 'JerseySmiths',
    'woocommerce_email_from_address'          => 'support@jerseysmiths.com',
    'woocommerce_email_header_image_width'    => '190',
    'woocommerce_email_header_alignment'      => 'left',
    'woocommerce_email_base_color'            => '#0B3B2E',
    'woocommerce_email_background_color'      => '#F4F7F5',
    'woocommerce_email_body_background_color' => '#FFFFFF',
    'woocommerce_email_text_color'            => '#101915',
    'woocommerce_email_footer_text_color'     => '#52625B',
    'woocommerce_email_font_family'           => 'Helvetica',
    'woocommerce_email_footer_text'           => "<strong>{site_title}</strong> — 2026 World Cup &amp; Club Soccer Jerseys<br />Need sizing help, custom printing info, or pre-dispatch order edits? Email support@jerseysmiths.com (Mon–Fri, reply within 24h).<br />Tracked Worldwide Duty-Paid Shipping · 30-Day Returns · 365-Day Quality Guarantee",
];

$logo_id = (int) get_theme_mod('custom_logo');
if ($logo_id > 0) {
    $logo_url = (string) wp_get_attachment_image_url($logo_id, 'full');
    if ($logo_url !== '') {
        $email_updates['woocommerce_email_header_image'] = $logo_url;
    }
}

foreach ($email_updates as $k => $v) {
    update_option($k, $v);
}

// Per-email additional_content polish (only touches additional_content; preserves enabled/subject/heading)
$per_email_copy = [
    'woocommerce_customer_processing_order_settings' => [
        'additional_content' => 'Thank you for shopping with JerseySmiths! In-stock kits ship within 1–3 business days (custom name & number jerseys print in 2–5 business days), followed by tracked 7–15 calendar day worldwide duty-paid delivery. Need a size or address update before dispatch? Contact support@jerseysmiths.com.',
    ],
    'woocommerce_customer_completed_order_settings' => [
        'additional_content' => 'Your JerseySmiths order is complete and on its way! Care tip: turn printed or authentic jerseys inside out, machine wash cold on a gentle cycle, and air dry to keep crests and numbers crisp. Backed by our 30-day return window and 365-day quality guarantee.',
    ],
    'woocommerce_customer_on_hold_order_settings' => [
        'additional_content' => 'We have received your order and will confirm payment shortly. If you need any pre-dispatch edits or sizing advice, reach our team at support@jerseysmiths.com.',
    ],
    'woocommerce_customer_refunded_order_settings' => [
        'additional_content' => 'Your refund has been issued and will return to your original payment method within 3–7 business days. Questions? Contact support@jerseysmiths.com.',
    ],
    'woocommerce_customer_new_account_settings' => [
        'additional_content' => 'Welcome to JerseySmiths! Sign in anytime to track worldwide deliveries, review order details, and manage saved shipping addresses.',
    ],
    'woocommerce_customer_reset_password_settings' => [
        'additional_content' => 'If you did not request a password reset, you can safely ignore this email—your account stays protected. Need help? Contact support@jerseysmiths.com.',
    ],
];

$updated_templates = [];
foreach ($per_email_copy as $opt_key => $fields) {
    $cur = get_option($opt_key, []);
    if (!is_array($cur)) {
        $cur = [];
    }
    foreach ($fields as $fk => $fv) {
        $cur[$fk] = $fv;
    }
    update_option($opt_key, $cur);
    $updated_templates[] = $opt_key;
}

echo json_encode([
    'site'                 => $home,
    'og_attachment_id'     => $og_att_id,
    'default_og_image'     => $og_url,
    'email_palette'        => [
        'auto_sync'    => get_option('woocommerce_email_auto_sync_with_theme'),
        'from_name'    => get_option('woocommerce_email_from_name'),
        'from_address' => get_option('woocommerce_email_from_address'),
        'logo'         => get_option('woocommerce_email_header_image'),
        'logo_width'   => get_option('woocommerce_email_header_image_width'),
        'alignment'    => get_option('woocommerce_email_header_alignment'),
        'base_color'   => get_option('woocommerce_email_base_color'),
        'outer_bg'     => get_option('woocommerce_email_background_color'),
        'body_bg'      => get_option('woocommerce_email_body_background_color'),
        'text_color'   => get_option('woocommerce_email_text_color'),
        'footer_color' => get_option('woocommerce_email_footer_text_color'),
        'font'         => get_option('woocommerce_email_font_family'),
    ],
    'updated_email_copies' => $updated_templates,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
