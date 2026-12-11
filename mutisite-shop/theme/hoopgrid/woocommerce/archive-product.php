<?php
/**
 * WooCommerce Shop & Category Archive template with Plan A multi-facet sidebar.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package HoopGrid
 * @version 8.6.0
 */

defined('ABSPATH') || exit;

get_header('shop');

do_action('woocommerce_before_main_content');
?>

<?php
$active_collection = function_exists('hoopgrid_current_shop_collection') ? hoopgrid_current_shop_collection(false) : [];
?>
<div class="hg-container hg-shop-wrap">
    <header class="hg-shop-header">
        <?php if (apply_filters('woocommerce_show_page_title', true)) : ?>
            <h1 class="hg-shop-header__title woocommerce-products-header__title page-title"><?php echo esc_html(function_exists('hoopgrid_shop_heading') ? hoopgrid_shop_heading() : woocommerce_page_title(false)); ?></h1>
        <?php endif; ?>
        <?php if (!empty($active_collection['intro'])) : ?>
            <p class="hg-shop-header__intro"><?php echo esc_html((string) $active_collection['intro']); ?></p>
        <?php endif; ?>
        <?php do_action('woocommerce_archive_description'); ?>
    </header>

    <div class="hg-shop-layout">
        <?php hoopgrid_render_filter_sidebar(); ?>

        <div class="hg-shop-content">
            <div class="hg-shop-toolbar">
                <button type="button" class="hg-btn hg-btn--outline hg-mobile-filter-btn" data-hg-open-filters aria-controls="hg-filters-drawer" aria-expanded="false">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="4" y1="6" x2="20" y2="6"/><line x1="7" y1="12" x2="17" y2="12"/><line x1="10" y1="18" x2="14" y2="18"/></svg>
                    <span><?php esc_html_e('Filters', 'hoopgrid'); ?></span>
                </button>
                <div class="hg-shop-toolbar__right">
                    <?php
                    if (woocommerce_product_loop()) {
                        do_action('woocommerce_before_shop_loop');
                    }
                    ?>
                </div>
            </div>

            <?php hoopgrid_render_active_filter_chips(); ?>

            <?php
            if (woocommerce_product_loop()) {
                woocommerce_product_loop_start();
                if (wc_get_loop_prop('total')) {
                    while (have_posts()) {
                        the_post();
                        do_action('woocommerce_shop_loop');
                        wc_get_template_part('content', 'product');
                    }
                }
                woocommerce_product_loop_end();
                do_action('woocommerce_after_shop_loop');
            } else {
                do_action('woocommerce_no_products_found');
            }
            if (function_exists('hoopgrid_render_shop_collection_guide')) {
                hoopgrid_render_shop_collection_guide();
            }
            if (function_exists('hoopgrid_render_team_seo_footer')) {
                hoopgrid_render_team_seo_footer();
            }
            ?>
        </div>
    </div>
</div>

<?php
do_action('woocommerce_after_main_content');

get_footer('shop');
