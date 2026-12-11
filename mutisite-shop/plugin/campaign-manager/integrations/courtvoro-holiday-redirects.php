<?php
/**
 * Plugin Name: CourtVoro Holiday Campaign Redirects
 * Description: Routes the three original CourtVoro holiday pages to their Campaign Manager landing pages.
 */
declare(strict_types=1);

defined('ABSPATH') || exit;

add_action('template_redirect', static function (): void {
    if (!is_404() || wp_parse_url(home_url(), PHP_URL_HOST) !== 'www.courtvoro.com'
        || !function_exists('mutisite_campaign_get')
        || !in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
        return;
    }

    $path = wp_parse_url(wp_unslash($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    $slug = is_string($path) ? ltrim(untrailingslashit($path), '/') : '';
    $campaign_ids = [
        'holiday-jersey-gift-guide' => 47397,
        'christmas-matchup-picks' => 47400,
        'year-end-jersey-picks' => 47403,
    ];
    if (!isset($campaign_ids[$slug]) || get_post_status($campaign_ids[$slug]) !== 'publish') {
        return;
    }

    $campaign = mutisite_campaign_get($campaign_ids[$slug]);
    if (empty($campaign['has_landing_page']) || empty($campaign['permalink'])) {
        return;
    }

    $attribution = [];
    foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_id', 'utm_term', 'utm_content'] as $key) {
        if (isset($_GET[$key]) && is_string($_GET[$key])) {
            $attribution[$key] = sanitize_text_field(wp_unslash($_GET[$key]));
        }
    }
    $url = add_query_arg($attribution, $campaign['permalink']);
    if (wp_safe_redirect($url, 301, 'CourtVoro Holiday Campaigns')) {
        exit;
    }
}, 9);
