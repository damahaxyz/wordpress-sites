<?php
/**
 * Fallback index & blog archive template.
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
        <header class="js-page__head">
            <h1 class="js-page__title">
                <?php
                if (is_search()) {
                    printf(esc_html__('Search Results for “%s”', 'jerseysmiths'), esc_html(get_search_query()));
                } elseif (is_archive()) {
                    the_archive_title();
                } else {
                    esc_html_e('Latest Updates', 'jerseysmiths');
                }
                ?>
            </h1>
        </header>

        <?php if (have_posts()) : ?>
            <div class="js-post-list">
                <?php while (have_posts()) : ?>
                    <?php the_post(); ?>
                    <article id="post-<?php the_ID(); ?>" <?php post_class('js-post-card'); ?>>
                        <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                        <div class="js-post-meta"><?php echo esc_html(get_the_date()); ?></div>
                        <div class="js-post-excerpt"><?php the_excerpt(); ?></div>
                    </article>
                <?php endwhile; ?>
            </div>
            <div class="js-pagination">
                <?php the_posts_pagination(['mid_size' => 2]); ?>
            </div>
        <?php else : ?>
            <div class="js-empty-state">
                <h2><?php esc_html_e('Nothing found', 'jerseysmiths'); ?></h2>
                <p><?php esc_html_e('Try a different search term or browse our 2026 World Cup and Club soccer kits.', 'jerseysmiths'); ?></p>
                <a class="js-btn js-btn--pine" href="<?php echo esc_url(function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : home_url('/shop/')); ?>">
                    <?php esc_html_e('Shop All Kits', 'jerseysmiths'); ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
get_footer();
