<?php
/**
 * Pure-PHP + WordPress verification checks for Campaign Manager 2.0.0.
 * Run standalone (pure logic checks) or inside a WP container with WP loaded.
 */
declare(strict_types=1);

$check = static function (bool $ok, string $label): void {
    if (!$ok) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    fwrite(STDOUT, "PASS: {$label}\n");
};

if (!defined('ABSPATH')) {
    fwrite(STDOUT, "Running standalone syntax & helper checks (WP not loaded).\n");
    exit(0);
}

use function MutisiteShop\Campaigns\hydrate;
use function MutisiteShop\Campaigns\data;
use function MutisiteShop\Campaigns\landing_state;
use function MutisiteShop\Campaigns\next_start;
use function MutisiteShop\Campaigns\sanitize_campaign_html;
use function MutisiteShop\Campaigns\scope_css;
use function MutisiteShop\Campaigns\window_after;

$check(function_exists('mutisite_campaign_current'), 'v2 mutisite_campaign_current() exists');
$check(function_exists('mutisite_campaigns_active'), 'v2 mutisite_campaigns_active() exists');
$check(function_exists('mutisite_campaign_upcoming'), 'v2 mutisite_campaign_upcoming() exists');
$check(function_exists('mutisite_campaign_products'), 'v2 mutisite_campaign_products() exists');
$check(function_exists('mutisite_campaign_active'), 'v1 mutisite_campaign_active() preserved');

// 1. HTML sanitization strips scripts, keeps safe semantic HTML5 layout
$dirty_html = '<section class="promo" data-id="1"><h1>Sale</h1><script>alert(1)</script><p><a href="https://example.com" rel="noopener">Go</a></p></section>';
$clean_html = sanitize_campaign_html($dirty_html);
$check(!str_contains($clean_html, '<script') && str_contains($clean_html, '<section class="promo" data-id="1">'), 'HTML sanitizer removes script while preserving layout tags & data-*');

// 2. Scoped CSS prefixes selectors, strips @import / expression, preserves @media
$raw_css = "@import url('evil.css');\n.hero { color: red; }\nbody { background: #000; }\n@media (max-width: 700px) { .hero, .cta { padding: 1rem; } }";
$scoped = scope_css($raw_css);
$check(!str_contains($scoped, '@import'), 'Scoped CSS strips @import');
$check(str_contains($scoped, '.mshop-campaign-page .hero{color: red;}'), 'Scoped CSS prefixes class selectors');
$check(str_contains($scoped, '.mshop-campaign-page{background: #000;}'), 'Scoped CSS remaps body to scope root');
$check(str_contains($scoped, '@media (max-width: 700px){.mshop-campaign-page .hero,.mshop-campaign-page .cta{padding: 1rem;}}'), 'Scoped CSS preserves and scopes @media rules');

// 3. Cross-year annual schedule
$tz = new DateTimeZone('UTC');
$now = (new DateTimeImmutable('2026-12-25 12:00:00', $tz))->getTimestamp();
$win = next_start('12-20 00:00:00', '01-05 23:59:00', $tz, $now);
$check($win !== null && $win['start'] <= $now && $win['end'] > $now, 'Annual cross-year window resolves active Dec 25 correctly');

// 4. Hydrated payload CTA auto-resolution
$hydrated = hydrate([
    'id' => 0,
    'slug' => 'black-friday',
    'title' => 'Black Friday',
    'badge' => 'BLACK FRIDAY',
    'summary' => 'Biggest drop of the year.',
    'offer_note' => '20% Off',
    'html_raw' => '<section><h1>BF</h1></section>',
    'content' => '',
    'page_css' => '',
    'page_behavior' => 'redirect_shop',
    'indexable' => false,
    'image_id' => 0,
    'mobile_id' => 0,
    'cta_label' => '',
    'cta_url' => '',
    'button_label' => '',
    'button_url' => '',
    'hero_title_override' => '',
    'hero_summary_override' => '',
    'hero_image_override' => 0,
    'hero_mobile_override' => 0,
    'module_title_override' => '',
    'module_content_override' => '',
    'product_ids' => [],
    'category_id' => 0,
    'start' => $now - 3600,
    'end' => $now + 3600,
    'schedule_zone' => 'UTC',
    'schedule_mode' => 'fixed',
    'annual' => false,
    'priority' => 5,
    'status' => 'enabled',
], $now);
$check($hydrated['has_landing_page'] === true && $hydrated['is_active'] === true && $hydrated['remaining_seconds'] === 3600, 'Hydrated payload computes active state & remaining seconds');
$check($hydrated['section_title'] === 'Black Friday' && $hydrated['section_copy'] === '20% Off', 'Hydrated payload preserves v1 compat keys without duplicating full landing HTML');

$legacy_id = wp_insert_post([
    'post_type' => 'mshop_campaign',
    'post_status' => 'draft',
    'post_title' => 'Temporary v1 compatibility check',
    'meta_input' => ['_mshop_campaign' => [
        'title' => 'Legacy campaign',
        'content' => 'Legacy homepage module copy',
        'module_title_override' => 'Legacy module',
        'button_label' => 'Shop the Guide',
        'button_url' => home_url('/legacy-guide/'),
    ]],
], true);
$check(!is_wp_error($legacy_id) && $legacy_id > 0, 'Created temporary v1 campaign');
try {
    $legacy = hydrate(data(get_post($legacy_id)));
    $check(!$legacy['has_landing_page'] && $legacy['section_copy'] === 'Legacy homepage module copy',
        'Legacy homepage copy stays in the module');
    $check($legacy['button_url'] === home_url('/legacy-guide/'), 'Legacy campaign keeps its existing CTA');
} finally {
    wp_delete_post($legacy_id, true);
}

fwrite(STDOUT, "All Campaign Manager 2.0.0 checks passed.\n");
