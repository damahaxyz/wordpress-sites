<?php
/**
 * Plugin Name: Campaign Manager
 * Description: Network-wide campaign data engine, scheduler, and built-in HTML landing pages for multisite storefronts.
 * Version: 2.1.0
 * Requires at least: 6.8
 * Requires PHP: 8.1
 * Network: true
 * Update URI: false
 * Text Domain: campaign-manager
 * License: GPL-2.0-or-later
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

define('MSHOP_CAMPAIGN_FILE', __FILE__);
define('MSHOP_CAMPAIGN_VERSION', '2.1.0');

require_once __DIR__ . '/includes/campaigns.php';
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/landing.php';
require_once __DIR__ . '/includes/display.php';
require_once __DIR__ . '/includes/rest.php';
if (is_admin()) {
    require_once __DIR__ . '/includes/admin.php';
}

/* --------------------------------------------------------------------------
 * v2 Public Theme Data API (theme-agnostic, usable on any template/page)
 * -------------------------------------------------------------------------- */

/**
 * Returns the current highest-priority active campaign (or authorized preview)
 * on any page, hydrated with resolved media, CTA URL, landing page HTML, and timing.
 */
function mutisite_campaign_current(): ?array {
    return \MutisiteShop\Campaigns\current();
}

/**
 * Returns all currently active campaigns sorted by priority, start time, and ID (desc).
 *
 * @return array<int, array<string, mixed>>
 */
function mutisite_campaigns_active(): array {
    return \MutisiteShop\Campaigns\active_list();
}

/**
 * Returns the next upcoming scheduled campaign for teasers or countdowns.
 */
function mutisite_campaign_upcoming(): ?array {
    return \MutisiteShop\Campaigns\upcoming();
}

/**
 * Fetches and hydrates a single campaign by post ID or slug.
 */
function mutisite_campaign_get(int|string $id_or_slug): ?array {
    return \MutisiteShop\Campaigns\find($id_or_slug);
}

/**
 * Returns published WC_Product instances associated with the campaign
 * (explicit product_ids take precedence over category_id).
 *
 * @return array<int, \WC_Product>
 */
function mutisite_campaign_products(array $campaign, int $limit = 8): array {
    return \MutisiteShop\Campaigns\products($campaign, $limit);
}

/**
 * Returns the campaign's dedicated landing page URL (/campaign/{slug}/).
 */
function mutisite_campaign_url(array $campaign): string {
    return (string) ($campaign['permalink'] ?? '');
}

/* --------------------------------------------------------------------------
 * v1 Compatibility API (preserved for CourtVoro, HoopGrid, Storefront, etc.)
 * -------------------------------------------------------------------------- */

/** Returns the site's active homepage campaign, or an authorized preview. */
function mutisite_campaign_active(string $placement = ''): ?array {
    return \MutisiteShop\Campaigns\active($placement);
}

/** Returns responsive hero image markup using the site's media library. */
function mutisite_campaign_hero_image(array $campaign): string {
    return \MutisiteShop\Campaigns\hero_image($campaign);
}

/** Returns the plugin's theme-neutral hero or an empty string. */
function mutisite_campaign_render_hero(?array $campaign = null): string {
    return \MutisiteShop\Campaigns\render_hero($campaign ?? mutisite_campaign_active());
}

/** Returns the campaign content and product selection or an empty string. */
function mutisite_campaign_render_module(?array $campaign = null): string {
    return \MutisiteShop\Campaigns\render_module($campaign ?? mutisite_campaign_active());
}

/** Returns the site's campaign notice or an empty string. */
function mutisite_campaign_render_notice(?array $campaign = null): string {
    return \MutisiteShop\Campaigns\render_notice($campaign ?? mutisite_campaign_active());
}
