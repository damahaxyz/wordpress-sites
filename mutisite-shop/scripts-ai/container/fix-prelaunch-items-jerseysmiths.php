<?php
/**
 * Pre-Launch Fix for Store C (JerseySmiths):
 * 1. Fix 4 misattributed pa_player products:
 *    - ID 404 (Brazil Ronaldo #9): move from cristiano-ronaldo -> ronaldo-nazario ("Ronaldo Nazário")
 *    - ID 1781 (Portugal Kids' blank kit): clear pa_player
 *    - ID 218 & 183 (Belgium blank kits): clear pa_player
 *    - Remove now-empty kevin-de-bruyne from SEO Control featured_urls
 * 2. Align WooCommerce Email settings with Store C FluentSMTP sender & Pitch Atelier brand:
 *    - woocommerce_email_from_address -> support@jerseysmiths.com
 *    - woocommerce_email_from_name    -> JerseySmiths
 *    - woocommerce_email_base_color   -> #0B3B2E (Deep Pine)
 *    - woocommerce_email_header_image -> Store C custom_logo HTTPS URL
 *
 * Strictly scoped to jerseysmiths.com. No declare(strict_types=1) for wp eval-file safety.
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

/**
 * Helper: set or clear pa_player cleanly on both taxonomy terms AND WC_Product attributes.
 */
$update_product_player = static function (int $pid, ?int $new_term_id): bool {
    $product = wc_get_product($pid);
    if (!$product instanceof WC_Product) {
        return false;
    }

    if ($new_term_id !== null && $new_term_id > 0) {
        wp_set_object_terms($pid, [$new_term_id], 'pa_player', false);
    } else {
        wp_set_object_terms($pid, [], 'pa_player', false);
    }

    $attrs = $product->get_attributes();
    if ($new_term_id !== null && $new_term_id > 0) {
        if (isset($attrs['pa_player']) && $attrs['pa_player'] instanceof WC_Product_Attribute) {
            $attrs['pa_player']->set_options([$new_term_id]);
        } else {
            $attr = new WC_Product_Attribute();
            $attr->set_id(wc_attribute_taxonomy_id_by_name('pa_player'));
            $attr->set_name('pa_player');
            $attr->set_options([$new_term_id]);
            $attr->set_visible(true);
            $attr->set_variation(false);
            $attrs['pa_player'] = $attr;
        }
    } else {
        unset($attrs['pa_player']);
    }

    $product->set_attributes($attrs);
    $product->save();
    return true;
};

// 1a. Create or reuse "Ronaldo Nazário" term for ID 404 (Brazil #9)
$r9_term = get_term_by('slug', 'ronaldo-nazario', 'pa_player');
if (!$r9_term instanceof WP_Term) {
    $ins = wp_insert_term('Ronaldo Nazário', 'pa_player', ['slug' => 'ronaldo-nazario']);
    if (is_wp_error($ins)) {
        fwrite(STDERR, 'Failed creating ronaldo-nazario term: ' . $ins->get_error_message() . "\n");
        exit(1);
    }
    $r9_term_id = (int) $ins['term_id'];
} else {
    $r9_term_id = (int) $r9_term->term_id;
}

$fixed_404  = $update_product_player(404, $r9_term_id);
$fixed_1781 = $update_product_player(1781, null);
$fixed_218  = $update_product_player(218, null);
$fixed_183  = $update_product_player(183, null);

// 1b. Remove empty kevin-de-bruyne URL from SEO Control featured_urls
$seo = get_option('sitemap_control_settings', []);
$removed_featured = false;
if (is_array($seo) && !empty($seo['featured_urls']) && is_array($seo['featured_urls'])) {
    $before = count($seo['featured_urls']);
    $seo['featured_urls'] = array_values(array_filter(
        $seo['featured_urls'],
        static fn($u): bool => stripos((string) $u, 'js_player=kevin-de-bruyne') === false
    ));
    if (count($seo['featured_urls']) !== $before) {
        update_option('sitemap_control_settings', $seo);
        $removed_featured = true;
    }
}

// 2. Align WooCommerce Email Sender & Brand Settings with FluentSMTP + Pitch Atelier
$logo_id  = (int) get_theme_mod('custom_logo');
$logo_url = $logo_id > 0 ? (string) wp_get_attachment_image_url($logo_id, 'full') : '';

update_option('woocommerce_email_from_name', 'JerseySmiths');
update_option('woocommerce_email_from_address', 'support@jerseysmiths.com');
update_option('woocommerce_email_base_color', '#0B3B2E');
if ($logo_url !== '') {
    update_option('woocommerce_email_header_image', $logo_url);
}

// Verify resulting player counts
$cr7 = get_term_by('slug', 'cristiano-ronaldo', 'pa_player');
$kdb = get_term_by('slug', 'kevin-de-bruyne', 'pa_player');
$r9  = get_term_by('slug', 'ronaldo-nazario', 'pa_player');

echo json_encode([
    'site'                     => $home,
    'fixed_404_r9'             => $fixed_404,
    'fixed_1781_cleared'       => $fixed_1781,
    'fixed_218_cleared'        => $fixed_218,
    'fixed_183_cleared'        => $fixed_183,
    'removed_kdb_featured_url' => $removed_featured,
    'featured_urls_count'      => is_array($seo['featured_urls'] ?? null) ? count($seo['featured_urls']) : 0,
    'player_counts'            => [
        'cristiano-ronaldo' => $cr7 instanceof WP_Term ? (int) $cr7->count : 0,
        'kevin-de-bruyne'   => $kdb instanceof WP_Term ? (int) $kdb->count : 0,
        'ronaldo-nazario'   => $r9 instanceof WP_Term ? (int) $r9->count : 0,
    ],
    'email_settings'           => [
        'from_name'    => get_option('woocommerce_email_from_name'),
        'from_address' => get_option('woocommerce_email_from_address'),
        'base_color'   => get_option('woocommerce_email_base_color'),
        'header_image' => get_option('woocommerce_email_header_image'),
    ],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
