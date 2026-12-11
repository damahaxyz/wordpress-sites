<?php
/**
 * Page template (also renders WooCommerce Cart, Checkout, and My Account blocks/shortcodes).
 *
 * @package HoopGrid
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();
?>
<div class="hg-container hg-page-wrap">
    <?php
    while (have_posts()) :
        the_post();
        ?>
        <article id="post-<?php the_ID(); ?>" <?php post_class('hg-page'); ?>>
            <header class="hg-page__header">
                <h1 class="hg-page__title"><?php the_title(); ?></h1>
            </header>
            <div class="hg-page__content">
                <?php the_content(); ?>
            </div>
        </article>
    <?php endwhile; ?>
</div>
<?php
get_footer();
