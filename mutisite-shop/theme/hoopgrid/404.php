<?php
/**
 * 404 Not Found template.
 *
 * @package HoopGrid
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();
$shop_url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
?>
<div class="hg-container hg-page-wrap hg-404">
    <h1><?php esc_html_e('Page Not Found', 'hoopgrid'); ?></h1>
    <p><?php esc_html_e('The jersey or page you are looking for could not be found.', 'hoopgrid'); ?></p>
    <a class="hg-btn hg-btn--primary" href="<?php echo esc_url($shop_url); ?>"><?php esc_html_e('Back to Shop', 'hoopgrid'); ?></a>
</div>
<?php
get_footer();
