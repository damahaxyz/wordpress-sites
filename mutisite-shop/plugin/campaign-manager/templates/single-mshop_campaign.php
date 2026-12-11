<?php
/**
 * Default theme-agnostic Campaign Landing Page template.
 * Themes can override this by adding single-mshop_campaign.php in the theme root.
 */
declare(strict_types=1);

use function MutisiteShop\Campaigns\data;
use function MutisiteShop\Campaigns\enqueue_fallback_style;
use function MutisiteShop\Campaigns\hero_image;
use function MutisiteShop\Campaigns\hydrate;
use function MutisiteShop\Campaigns\landing_fallback_url;
use function MutisiteShop\Campaigns\landing_state;
use function MutisiteShop\Campaigns\render_landing_html;
use function MutisiteShop\Campaigns\render_landing_style;
use function MutisiteShop\Campaigns\render_products;

defined('ABSPATH') || exit;

enqueue_fallback_style();
get_header();

$post = get_queried_object();
if ($post instanceof WP_Post) {
    $record = data($post);
    $campaign = hydrate($record);
    $state = landing_state($post, $record);
    $html = render_landing_html($campaign);
    $has_product_shortcode = str_contains($record['html_raw'] ?? '', '[products');
    ?>
    <main id="mshop-campaign-main" class="mshop-campaign-page mshop-campaign-page--<?php echo esc_attr($campaign['slug'] ?: (string) $campaign['id']); ?>">
        <?php echo render_landing_style($campaign); ?>
        <div class="mshop-campaign-page__inner">
            <?php if ($state === 'preview') : ?>
                <div class="mshop-campaign-page__banner" role="status">
                    <?php esc_html_e('Campaign Preview — only visible to editors.', 'campaign-manager'); ?>
                </div>
            <?php endif; ?>

            <?php if (in_array($state, ['upcoming', 'ended', 'paused'], true)) : ?>
                <section class="mshop-campaign-page__status">
                    <h1><?php echo esc_html($campaign['title'] ?: get_the_title($post)); ?></h1>
                    <p>
                        <?php
                        if ($state === 'upcoming' && $campaign['starts_local'] !== '') {
                            printf(esc_html__('This campaign starts on %s.', 'campaign-manager'), esc_html($campaign['starts_local']));
                        } elseif ($state === 'ended') {
                            esc_html_e('This campaign has ended.', 'campaign-manager');
                        } else {
                            esc_html_e('This campaign is currently unavailable.', 'campaign-manager');
                        }
                        ?>
                    </p>
                    <p><a class="mshop-campaign__button" href="<?php echo esc_url(landing_fallback_url()); ?>"><?php esc_html_e('Browse the store', 'campaign-manager'); ?></a></p>
                </section>
            <?php else : ?>
                <?php if ($html !== '') : ?>
                    <div class="mshop-campaign-page__html">
                        <?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized on save & filterable ?>
                    </div>
                <?php else : ?>
                    <header class="mshop-campaign-page__hero">
                        <?php if ($campaign['badge'] !== '') : ?>
                            <p class="mshop-campaign-page__badge"><?php echo esc_html($campaign['badge']); ?></p>
                        <?php endif; ?>
                        <h1><?php echo esc_html($campaign['title']); ?></h1>
                        <?php if ($campaign['summary'] !== '') : ?>
                            <p class="mshop-campaign-page__summary"><?php echo esc_html($campaign['summary']); ?></p>
                        <?php endif; ?>
                        <?php if ($campaign['offer_note'] !== '') : ?>
                            <p class="mshop-campaign-page__offer"><?php echo esc_html($campaign['offer_note']); ?></p>
                        <?php endif; ?>
                        <?php $hero = hero_image($campaign); if ($hero !== '') : ?>
                            <div class="mshop-campaign-page__media"><?php echo $hero; ?></div>
                        <?php endif; ?>
                    </header>
                <?php endif; ?>

                <?php
                if (!$has_product_shortcode) {
                    $products_html = render_products($campaign);
                    if ($products_html !== '') {
                        echo '<section class="mshop-campaign-page__products">' . $products_html . '</section>';
                    }
                }
                ?>
            <?php endif; ?>
        </div>
    </main>
    <?php
}

get_footer();
