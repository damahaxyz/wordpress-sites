<?php
/**
 * Theme header — Pitch Atelier two-row header with World Cup & Clubs Mega Menus.
 *
 * @package JerseySmiths
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

$shop_url    = function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : home_url('/shop/');
$cart_url    = function_exists('wc_get_cart_url') ? (string) wc_get_cart_url() : home_url('/cart/');
$account_url = function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('myaccount') : home_url('/my-account/');
$track_url   = js_track_order_url();
$cart_count  = (function_exists('WC') && WC()->cart) ? (int) WC()->cart->get_cart_contents_count() : 0;

$wc_data    = js_get_world_cup_menu_data();
$clubs_data = js_get_clubs_menu_data();
$players    = js_get_featured_players(12);
$offers     = js_get_store_offers();

$wc_url       = js_category_url('world-cup-2026');
$clubs_url    = js_category_url('clubs');
$kids_url     = js_category_url('kids-youth');
$training_url = js_category_url('training-tracksuits');
$custom_url   = js_category_url('custom-jerseys');
$player_v_url = js_filter_url('cut', 'player-version');

$active_filters = js_get_active_filters();
$is_wc_cat      = function_exists('is_product_category') && (is_product_category('world-cup-2026') || (!empty($wc_data['parent']) && is_product_category() && term_is_ancestor_of($wc_data['parent']->term_id, get_queried_object_id(), 'product_cat')));
$is_clubs_cat   = function_exists('is_product_category') && (is_product_category('clubs') || (!empty($clubs_data['parent']) && is_product_category() && term_is_ancestor_of($clubs_data['parent']->term_id, get_queried_object_id(), 'product_cat')));
$is_kids_cat    = function_exists('is_product_category') && is_product_category('kids-youth');
$is_train_cat   = function_exists('is_product_category') && is_product_category('training-tracksuits');
$is_custom_cat  = function_exists('is_product_category') && is_product_category('custom-jerseys');
$is_player_v    = in_array('player-version', $active_filters['cut'] ?? [], true);
$is_player_flt  = !empty($active_filters['player']);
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

<a class="skip-link screen-reader-text" href="#main-content"><?php esc_html_e('Skip to content', 'jerseysmiths'); ?></a>

<div class="js-topbar">
    <div class="js-container js-topbar__inner">
        <div class="js-topbar__left">
            <?php if (!empty($offers['shipping'])) : ?>
                <span><?php echo esc_html($offers['shipping']); ?></span>
            <?php else : ?>
                <span><?php esc_html_e('2026 World Cup & 26/27 Season Kits — Fan & Player Versions', 'jerseysmiths'); ?></span>
            <?php endif; ?>
        </div>

        <?php if (!empty($offers['cards'])) : ?>
            <div class="js-topbar__offers">
                <?php foreach (array_slice($offers['cards'], 0, 2) as $card) : ?>
                    <span class="js-topbar__pill"><?php echo esc_html(trim(($card['title'] ?? '') . ' ' . ($card['detail'] ?? ''))); ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="js-topbar__right">
            <button type="button" class="js-topbar__promo-btn" data-js-promo-open>
                <span aria-hidden="true">★</span>
                <span><?php esc_html_e('Offers & Codes', 'jerseysmiths'); ?></span>
            </button>
            <a href="<?php echo esc_url($track_url); ?>"><?php esc_html_e('Track Order', 'jerseysmiths'); ?></a>
            <a href="<?php echo esc_url($shop_url); ?>"><?php esc_html_e('Shop All', 'jerseysmiths'); ?></a>
        </div>
    </div>
</div>

<header class="js-header" role="banner">
    <div class="js-container js-header__bar">
        <div class="js-brand">
            <?php if (has_custom_logo()) : ?>
                <?php the_custom_logo(); ?>
            <?php else : ?>
                <a class="js-brand__link" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(get_bloginfo('name')); ?>">
                    <img class="js-brand__logo-img"
                         src="<?php echo esc_url(JS_THEME_URI . '/assets/img/logo.svg'); ?>"
                         alt="<?php echo esc_attr(get_bloginfo('name')); ?>"
                         width="198"
                         height="36"
                         decoding="async">
                </a>
            <?php endif; ?>
        </div>

        <div class="js-search-wrap" id="js-search-wrap">
            <form class="js-search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" autocomplete="off">
                <input type="hidden" name="post_type" value="product">
                <label class="screen-reader-text" for="js-header-search"><?php esc_html_e('Search soccer jerseys, teams, or players', 'jerseysmiths'); ?></label>
                <input id="js-header-search"
                       class="js-search__input"
                       type="search"
                       name="s"
                       value="<?php echo esc_attr(get_search_query()); ?>"
                       placeholder="<?php esc_attr_e('Search Real Madrid, PSG, Mbappé, England 2026…', 'jerseysmiths'); ?>"
                       aria-autocomplete="list"
                       aria-controls="js-search-results"
                       aria-expanded="false">
                <button class="js-search__btn" type="submit" aria-label="<?php esc_attr_e('Search', 'jerseysmiths'); ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                </button>
            </form>
            <div id="js-search-results" class="js-search-panel" hidden role="region" aria-label="<?php esc_attr_e('Live search suggestions', 'jerseysmiths'); ?>"></div>
        </div>

        <div class="js-header__actions">
            <?php if (is_user_logged_in()) : ?>
                <a class="js-action-link" href="<?php echo esc_url($account_url); ?>">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <span><?php esc_html_e('Account', 'jerseysmiths'); ?></span>
                </a>
            <?php else : ?>
                <a class="js-action-link" href="<?php echo esc_url($account_url); ?>" data-js-auth-open="login">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <span><?php esc_html_e('Sign In', 'jerseysmiths'); ?></span>
                </a>
            <?php endif; ?>
            <a class="js-action-link js-action-link--cart" href="<?php echo esc_url($cart_url); ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                <span><?php esc_html_e('Cart', 'jerseysmiths'); ?></span>
                <span class="js-cart-count<?php echo $cart_count === 0 ? ' is-empty' : ''; ?>"><?php echo esc_html($cart_count > 99 ? '99+' : (string) $cart_count); ?></span>
            </a>
            <button type="button" class="js-mobile-toggle" id="js-mobile-toggle" aria-expanded="false" aria-controls="js-mobile-drawer" aria-label="<?php esc_attr_e('Open navigation menu', 'jerseysmiths'); ?>">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
        </div>
    </div>

    <nav class="js-nav" aria-label="<?php esc_attr_e('Primary navigation', 'jerseysmiths'); ?>">
        <div class="js-container js-nav__inner">
            <!-- 1. 2026 World Cup Mega Menu -->
            <div class="js-nav__item js-nav__item--mega">
                <a class="js-nav__link<?php echo $is_wc_cat ? ' is-active' : ''; ?>" href="<?php echo esc_url($wc_url); ?>">
                    <span><?php esc_html_e('2026 World Cup', 'jerseysmiths'); ?></span>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </a>
                <?php if (!empty($wc_data['groups'])) : ?>
                    <div class="js-mega">
                        <div class="js-mega__grid js-mega__grid--wc">
                            <?php foreach ($wc_data['groups'] as $grp) : ?>
                                <div class="js-mega__col">
                                    <div class="js-mega__heading"><?php echo esc_html($grp['title']); ?></div>
                                    <ul class="js-mega__list">
                                        <?php foreach ($grp['terms'] as $term) : ?>
                                            <li>
                                                <a href="<?php echo esc_url((string) get_term_link($term)); ?>">
                                                    <span><?php echo esc_html($term->name); ?></span>
                                                    <span class="js-mega__cnt"><?php echo esc_html((string) $term->count); ?></span>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endforeach; ?>
                            <div class="js-mega__col js-mega__spotlight">
                                <div class="js-mega__heading"><?php esc_html_e('Quick Filters', 'jerseysmiths'); ?></div>
                                <ul class="js-mega__list">
                                    <li><a href="<?php echo esc_url(js_filter_url('audience', 'kids', $wc_url)); ?>"><?php esc_html_e('World Cup Kids Kits', 'jerseysmiths'); ?></a></li>
                                    <li><a href="<?php echo esc_url(js_filter_url('audience', 'women', $wc_url)); ?>"><?php esc_html_e("World Cup Women's", 'jerseysmiths'); ?></a></li>
                                    <li><a href="<?php echo esc_url(js_filter_url('sleeve', 'long-sleeve', $wc_url)); ?>"><?php esc_html_e('World Cup Long Sleeve', 'jerseysmiths'); ?></a></li>
                                    <li><a href="<?php echo esc_url(js_filter_url('cut', 'player-version', $wc_url)); ?>"><?php esc_html_e('World Cup Player Version', 'jerseysmiths'); ?></a></li>
                                    <li><a href="<?php echo esc_url(js_filter_url('custom', '1', $wc_url)); ?>"><?php esc_html_e('Custom World Cup Jerseys', 'jerseysmiths'); ?></a></li>
                                </ul>
                                <a class="js-mega__cta" href="<?php echo esc_url($wc_url); ?>"><?php esc_html_e('Shop All 2026 World Cup →', 'jerseysmiths'); ?></a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- 2. Clubs 6-League Mega Menu -->
            <div class="js-nav__item js-nav__item--mega">
                <a class="js-nav__link<?php echo $is_clubs_cat ? ' is-active' : ''; ?>" href="<?php echo esc_url($clubs_url); ?>">
                    <span><?php esc_html_e('Clubs', 'jerseysmiths'); ?></span>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </a>
                <?php if (!empty($clubs_data['leagues'])) : ?>
                    <div class="js-mega">
                        <div class="js-mega__grid js-mega__grid--clubs">
                            <?php foreach ($clubs_data['leagues'] as $row) : ?>
                                <div class="js-mega__col">
                                    <a class="js-mega__heading js-mega__heading--link" href="<?php echo esc_url((string) get_term_link($row['league'])); ?>">
                                        <?php echo esc_html($row['league']->name); ?>
                                    </a>
                                    <ul class="js-mega__list">
                                        <?php foreach ($row['clubs'] as $club) : ?>
                                            <li>
                                                <a href="<?php echo esc_url((string) get_term_link($club)); ?>">
                                                    <span><?php echo esc_html($club->name); ?></span>
                                                    <span class="js-mega__cnt"><?php echo esc_html((string) $club->count); ?></span>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="js-mega__footer">
                            <a href="<?php echo esc_url($clubs_url); ?>"><?php esc_html_e('All Clubs', 'jerseysmiths'); ?></a>
                            <a href="<?php echo esc_url(js_filter_url('type', 'match-jersey', $clubs_url)); ?>"><?php esc_html_e('Match Jerseys', 'jerseysmiths'); ?></a>
                            <a href="<?php echo esc_url(js_filter_url('type', 'full-kit', $clubs_url)); ?>"><?php esc_html_e('Full Kits', 'jerseysmiths'); ?></a>
                            <a href="<?php echo esc_url(js_filter_url('type', 'goalkeeper', $clubs_url)); ?>"><?php esc_html_e('Goalkeeper', 'jerseysmiths'); ?></a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- 3. Players Dropdown -->
            <div class="js-nav__item js-nav__item--dropdown">
                <a class="js-nav__link<?php echo $is_player_flt ? ' is-active' : ''; ?>" href="<?php echo esc_url($shop_url); ?>">
                    <span><?php esc_html_e('Players', 'jerseysmiths'); ?></span>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </a>
                <?php if (!empty($players)) : ?>
                    <div class="js-dropdown">
                        <div class="js-mega__heading"><?php esc_html_e('Featured Star Players', 'jerseysmiths'); ?></div>
                        <ul class="js-dropdown__grid">
                            <?php foreach ($players as $pl) : ?>
                                <li>
                                    <a href="<?php echo esc_url(js_filter_url('player', $pl->slug)); ?>">
                                        <span><?php echo esc_html($pl->name); ?></span>
                                        <span class="js-mega__cnt"><?php echo esc_html((string) $pl->count); ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>

            <!-- 4–7. Direct High-Intent Entries -->
            <a class="js-nav__link<?php echo $is_kids_cat ? ' is-active' : ''; ?>" href="<?php echo esc_url($kids_url); ?>"><?php esc_html_e('Kids & Youth', 'jerseysmiths'); ?></a>
            <a class="js-nav__link<?php echo $is_train_cat ? ' is-active' : ''; ?>" href="<?php echo esc_url($training_url); ?>"><?php esc_html_e('Training & Kits', 'jerseysmiths'); ?></a>
            <a class="js-nav__link<?php echo $is_player_v ? ' is-active' : ''; ?>" href="<?php echo esc_url($player_v_url); ?>"><?php esc_html_e('Player Version', 'jerseysmiths'); ?></a>
            <a class="js-nav__link js-nav__link--custom<?php echo $is_custom_cat ? ' is-active' : ''; ?>" href="<?php echo esc_url($custom_url); ?>"><?php esc_html_e('Custom', 'jerseysmiths'); ?></a>
        </div>
    </nav>
</header>

<!-- Mobile Navigation Drawer -->
<div id="js-mobile-drawer" class="js-drawer" hidden role="dialog" aria-modal="true" aria-label="<?php esc_attr_e('Mobile navigation', 'jerseysmiths'); ?>">
    <div class="js-drawer__backdrop" data-js-drawer-close></div>
    <div class="js-drawer__panel">
        <div class="js-drawer__head">
            <img class="js-drawer__logo"
                 src="<?php echo esc_url(JS_THEME_URI . '/assets/img/logo-dark.svg'); ?>"
                 alt="<?php echo esc_attr(get_bloginfo('name')); ?>"
                 width="154"
                 height="28"
                 decoding="async">
            <button type="button" class="js-drawer__close" data-js-drawer-close aria-label="<?php esc_attr_e('Close menu', 'jerseysmiths'); ?>">×</button>
        </div>
        <div class="js-drawer__body">
            <a class="js-drawer__top-link" href="<?php echo esc_url($shop_url); ?>"><?php esc_html_e('Shop All Kits', 'jerseysmiths'); ?></a>

            <details class="js-drawer__group">
                <summary><?php esc_html_e('2026 World Cup', 'jerseysmiths'); ?></summary>
                <div class="js-drawer__links">
                    <a href="<?php echo esc_url($wc_url); ?>"><strong><?php esc_html_e('All 2026 World Cup', 'jerseysmiths'); ?></strong></a>
                    <?php foreach ($wc_data['all'] as $term) : ?>
                        <a href="<?php echo esc_url((string) get_term_link($term)); ?>"><?php echo esc_html($term->name); ?></a>
                    <?php endforeach; ?>
                </div>
            </details>

            <details class="js-drawer__group">
                <summary><?php esc_html_e('Clubs', 'jerseysmiths'); ?></summary>
                <div class="js-drawer__links">
                    <a href="<?php echo esc_url($clubs_url); ?>"><strong><?php esc_html_e('All Clubs', 'jerseysmiths'); ?></strong></a>
                    <?php foreach ($clubs_data['leagues'] as $row) : ?>
                        <a href="<?php echo esc_url((string) get_term_link($row['league'])); ?>"><strong><?php echo esc_html($row['league']->name); ?></strong></a>
                        <?php foreach ($row['clubs'] as $club) : ?>
                            <a class="js-drawer__sub" href="<?php echo esc_url((string) get_term_link($club)); ?>"><?php echo esc_html($club->name); ?></a>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            </details>

            <?php if (!empty($players)) : ?>
                <details class="js-drawer__group">
                    <summary><?php esc_html_e('Star Players', 'jerseysmiths'); ?></summary>
                    <div class="js-drawer__links">
                        <?php foreach ($players as $pl) : ?>
                            <a href="<?php echo esc_url(js_filter_url('player', $pl->slug)); ?>"><?php echo esc_html($pl->name); ?></a>
                        <?php endforeach; ?>
                    </div>
                </details>
            <?php endif; ?>

            <a class="js-drawer__top-link" href="<?php echo esc_url($kids_url); ?>"><?php esc_html_e('Kids & Youth Kits', 'jerseysmiths'); ?></a>
            <a class="js-drawer__top-link" href="<?php echo esc_url($training_url); ?>"><?php esc_html_e('Training & Tracksuits', 'jerseysmiths'); ?></a>
            <a class="js-drawer__top-link" href="<?php echo esc_url($player_v_url); ?>"><?php esc_html_e('Player Version', 'jerseysmiths'); ?></a>
            <a class="js-drawer__top-link js-drawer__top-link--accent" href="<?php echo esc_url($custom_url); ?>"><?php esc_html_e('Custom Jerseys', 'jerseysmiths'); ?></a>
            <button type="button" class="js-drawer__promo-btn" data-js-promo-open data-js-drawer-close>
                <?php esc_html_e('★ View Offers & Promo Codes (WELCOME10)', 'jerseysmiths'); ?>
            </button>

            <div class="js-drawer__foot">
                <?php if (is_user_logged_in()) : ?>
                    <a href="<?php echo esc_url($account_url); ?>"><?php esc_html_e('My Account', 'jerseysmiths'); ?></a>
                <?php else : ?>
                    <a href="<?php echo esc_url($account_url); ?>" data-js-auth-open="login" data-js-drawer-close><?php esc_html_e('Sign In', 'jerseysmiths'); ?></a>
                    <?php if (function_exists('js_is_registration_enabled') && js_is_registration_enabled()) : ?>
                        <a href="<?php echo esc_url(add_query_arg('tab', 'register', $account_url)); ?>" data-js-auth-open="register" data-js-drawer-close><?php esc_html_e('Register', 'jerseysmiths'); ?></a>
                    <?php endif; ?>
                <?php endif; ?>
                <a href="<?php echo esc_url($track_url); ?>"><?php esc_html_e('Track Order', 'jerseysmiths'); ?></a>
            </div>
        </div>
    </div>
</div>

<main id="main-content" class="js-main" role="main">
