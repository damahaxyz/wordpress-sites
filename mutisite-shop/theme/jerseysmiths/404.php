<?php
/**
 * 404 Not Found template.
 *
 * @package JerseySmiths
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

get_header();
?>

<div class="js-page">
    <div class="js-container">
        <div class="js-empty-state">
            <span class="js-badge js-badge--pine">404</span>
            <h1><?php esc_html_e('Page Not Found', 'jerseysmiths'); ?></h1>
            <p><?php esc_html_e('The page or kit you are looking for may have moved. Jump straight back into the collection below.', 'jerseysmiths'); ?></p>
            <div class="js-empty-state__actions">
                <a class="js-btn js-btn--pine" href="<?php echo esc_url(js_category_url('world-cup-2026')); ?>"><?php esc_html_e('Shop 2026 World Cup', 'jerseysmiths'); ?></a>
                <a class="js-btn js-btn--outline" href="<?php echo esc_url(js_category_url('clubs')); ?>"><?php esc_html_e('Shop Clubs', 'jerseysmiths'); ?></a>
                <a class="js-btn js-btn--outline" href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Back to Home', 'jerseysmiths'); ?></a>
            </div>
        </div>
    </div>
</div>

<?php
get_footer();
