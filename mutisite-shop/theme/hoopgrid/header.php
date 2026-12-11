<?php
/**
 * Theme header.
 *
 * @package HoopGrid
 */

if (!defined('ABSPATH')) {
    exit;
}

$shop_url    = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
$cart_url    = function_exists('wc_get_cart_url') ? wc_get_cart_url() : home_url('/cart/');
$account_url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : home_url('/my-account/');
$cart_count  = (function_exists('WC') && WC()->cart) ? (int) WC()->cart->get_cart_contents_count() : 0;
$divisions   = hoopgrid_get_division_tree();
$custom_term = taxonomy_exists('product_cat') ? get_term_by('slug', 'custom-jerseys', 'product_cat') : false;
$custom_url  = ($custom_term && !is_wp_error($custom_term)) ? get_term_link($custom_term) : $shop_url;
$track_page  = get_page_by_path('track-order');
$track_url   = ($track_page && $track_page->post_status === 'publish')
    ? get_permalink($track_page)
    : (function_exists('wc_get_account_endpoint_url') ? wc_get_account_endpoint_url('orders') : $account_url);
$store_cfg   = function_exists('hoopgrid_get_store_settings') ? hoopgrid_get_store_settings() : [
    'free_shipping_label' => '',
    'discount_tiers'      => [],
    'promo_note'          => '',
];
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link screen-reader-text" href="#main-content"><?php esc_html_e('Skip to content', 'hoopgrid'); ?></a>

<div class="hg-announcement">
    <div class="hg-container hg-announcement__inner">
        <?php if (!empty($store_cfg['free_shipping_label'])) : ?>
            <span class="hg-announcement__left">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                <span><?php echo esc_html($store_cfg['free_shipping_label']); ?></span>
            </span>
        <?php endif; ?>
        <?php if (!empty($store_cfg['discount_tiers'])) : ?>
            <div class="hg-announcement__center">
                <?php
                $tier_count = count($store_cfg['discount_tiers']);
                foreach ($store_cfg['discount_tiers'] as $idx => $tier) :
                    $is_top = ($tier_count > 1 && $idx === $tier_count - 1);
                    ?>
                    <span class="hg-promo-pill<?php echo $is_top ? ' hg-promo-pill--accent' : ''; ?>"><?php echo esc_html($tier['pill']); ?></span>
                <?php endforeach; ?>
                <?php if (!empty($store_cfg['promo_note'])) : ?>
                    <span class="hg-announcement__note"><?php echo esc_html($store_cfg['promo_note']); ?></span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <a class="hg-announcement__right" href="<?php echo esc_url($track_url); ?>">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
            <span><?php esc_html_e('Track Order', 'hoopgrid'); ?></span>
        </a>
    </div>
</div>

<header class="hg-header" role="banner">
    <div class="hg-container hg-header__top">
        <div class="hg-brand">
            <?php if (has_custom_logo()) : ?>
                <?php the_custom_logo(); ?>
            <?php else : ?>
                <a class="hg-brand__name" href="<?php echo esc_url(home_url('/')); ?>">
                    <span class="hg-brand__mark" aria-hidden="true"></span>
                    <span><?php echo esc_html(get_bloginfo('name')); ?></span>
                </a>
            <?php endif; ?>
        </div>

        <div class="hg-search-wrap" id="hg-search-wrap">
            <form class="hg-search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" autocomplete="off">
                <input type="hidden" name="post_type" value="product">
                <label class="screen-reader-text" for="hg-header-search"><?php esc_html_e('Search jerseys, players, or teams', 'hoopgrid'); ?></label>
                <input id="hg-header-search"
                       class="hg-search__input"
                       type="search"
                       name="s"
                       value="<?php echo esc_attr(get_search_query()); ?>"
                       placeholder="<?php esc_attr_e('Search player, team, edition (e.g. LeBron, City Edition)…', 'hoopgrid'); ?>"
                       aria-autocomplete="list"
                       aria-controls="hg-search-panel"
                       aria-expanded="false">
                <button class="hg-search__btn" type="submit" aria-label="<?php esc_attr_e('Search', 'hoopgrid'); ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                </button>
            </form>
            <div id="hg-search-panel" class="hg-search-panel" hidden role="region" aria-label="<?php esc_attr_e('Search suggestions', 'hoopgrid'); ?>"></div>
        </div>

        <div class="hg-actions">
            <button type="button" class="hg-icon-link hg-search-toggle" aria-expanded="false" aria-controls="hg-search-wrap" aria-label="<?php esc_attr_e('Search', 'hoopgrid'); ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            </button>
            <a class="hg-icon-link" href="<?php echo esc_url($account_url); ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span><?php esc_html_e('Account', 'hoopgrid'); ?></span>
            </a>
            <a class="hg-icon-link hg-icon-link--cart" href="<?php echo esc_url($cart_url); ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                <span><?php esc_html_e('Cart', 'hoopgrid'); ?></span>
                <span class="hg-cart-badge<?php echo $cart_count === 0 ? ' is-empty' : ''; ?>"><?php echo esc_html($cart_count > 99 ? '99+' : (string) $cart_count); ?></span>
            </a>
            <button type="button" class="hg-menu-toggle" aria-expanded="false" aria-controls="hg-primary-nav">
                <span><?php esc_html_e('Menu', 'hoopgrid'); ?></span>
            </button>
        </div>
    </div>

    <?php
    $active_filters = function_exists('hoopgrid_get_active_filters') ? hoopgrid_get_active_filters() : [];
    $is_custom_cat  = function_exists('is_product_category') && is_product_category('custom-jerseys');
    $is_team_cat    = function_exists('is_product_category') && is_product_category() && !$is_custom_cat;
    $is_swingman    = in_array('swingman', (array) ($active_filters['cut'] ?? []), true);
    $is_fast_break  = in_array('fast-break', (array) ($active_filters['cut'] ?? []), true);
    $is_city        = in_array('city-edition', (array) ($active_filters['edition'] ?? []), true);
    $is_classics    = in_array('hardwood-classics', (array) ($active_filters['edition'] ?? []), true);
    $is_shop_all    = function_exists('is_shop') && is_shop() && !$is_swingman && !$is_fast_break && !$is_city && !$is_classics;
    $is_about       = is_page('about-us');
    ?>
    <nav id="hg-primary-nav" class="hg-nav" aria-label="<?php esc_attr_e('Primary', 'hoopgrid'); ?>">
        <div class="hg-container hg-nav__inner">
            <a class="hg-nav__link<?php echo $is_shop_all ? ' is-active' : ''; ?>" href="<?php echo esc_url($shop_url); ?>"><?php esc_html_e('Shop All', 'hoopgrid'); ?></a>

            <?php if (!empty($divisions)) : ?>
                <div class="hg-nav__dropdown">
                    <button type="button" class="hg-nav__link hg-nav__trigger<?php echo $is_team_cat ? ' is-active' : ''; ?>" aria-expanded="false">
                        <?php esc_html_e('Teams', 'hoopgrid'); ?>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="hg-mega-menu">
                        <div class="hg-mega-menu__grid">
                            <?php foreach ($divisions as $group) : ?>
                                <div class="hg-mega-menu__col">
                                    <div class="hg-mega-menu__heading"><?php echo esc_html($group['division']->name); ?></div>
                                    <ul>
                                        <?php foreach ($group['teams'] as $team) : ?>
                                            <li>
                                                <a href="<?php echo esc_url(get_term_link($team)); ?>">
                                                    <?php echo esc_html($team->name); ?>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <a class="hg-nav__link<?php echo $is_swingman ? ' is-active' : ''; ?>" href="<?php echo esc_url(hoopgrid_filter_url('cut', 'swingman')); ?>"><?php esc_html_e('Swingman', 'hoopgrid'); ?></a>
            <a class="hg-nav__link<?php echo $is_fast_break ? ' is-active' : ''; ?>" href="<?php echo esc_url(hoopgrid_filter_url('cut', 'fast-break')); ?>"><?php esc_html_e('Fast Break', 'hoopgrid'); ?></a>
            <a class="hg-nav__link<?php echo $is_city ? ' is-active' : ''; ?>" href="<?php echo esc_url(hoopgrid_filter_url('edition', 'city-edition')); ?>"><?php esc_html_e('City Edition', 'hoopgrid'); ?></a>
            <a class="hg-nav__link<?php echo $is_classics ? ' is-active' : ''; ?>" href="<?php echo esc_url(hoopgrid_filter_url('edition', 'hardwood-classics')); ?>"><?php esc_html_e('Classics', 'hoopgrid'); ?></a>
            <a class="hg-nav__link<?php echo $is_custom_cat ? ' is-active' : ''; ?>" href="<?php echo esc_url($custom_url); ?>"><?php esc_html_e('Custom Jerseys', 'hoopgrid'); ?></a>
            <?php
            $about_page = get_page_by_path('about-us');
            if ($about_page && $about_page->post_status === 'publish') :
                ?>
                <a class="hg-nav__link<?php echo $is_about ? ' is-active' : ''; ?>" href="<?php echo esc_url(get_permalink($about_page)); ?>"><?php esc_html_e('About Us', 'hoopgrid'); ?></a>
            <?php endif; ?>
            <a class="hg-nav__link hg-nav__link--mobile-only<?php echo is_page('track-order') ? ' is-active' : ''; ?>" href="<?php echo esc_url($track_url); ?>"><?php esc_html_e('Track Order', 'hoopgrid'); ?></a>
        </div>
    </nav>
</header>

<main id="main-content" class="hg-main" role="main">
