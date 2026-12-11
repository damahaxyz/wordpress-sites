<?php
/**
 * Fallback index template.
 *
 * @package HoopGrid
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();
?>
<div class="hg-container hg-page-wrap">
    <?php if (have_posts()) : ?>
        <?php while (have_posts()) : the_post(); ?>
            <article id="post-<?php the_ID(); ?>" <?php post_class('hg-post-card'); ?>>
                <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                <div><?php the_excerpt(); ?></div>
            </article>
        <?php endwhile; ?>
        <?php the_posts_pagination(); ?>
    <?php else : ?>
        <p><?php esc_html_e('No content found.', 'hoopgrid'); ?></p>
    <?php endif; ?>
</div>
<?php
get_footer();
