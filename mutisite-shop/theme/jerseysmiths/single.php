<?php
/**
 * Single post template.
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
        <?php while (have_posts()) : ?>
            <?php the_post(); ?>
            <article id="post-<?php the_ID(); ?>" <?php post_class('js-page__article js-prose'); ?>>
                <header class="js-page__head">
                    <div class="js-post-meta"><?php echo esc_html(get_the_date()); ?></div>
                    <h1 class="js-page__title"><?php the_title(); ?></h1>
                </header>
                <div class="js-page__content">
                    <?php the_content(); ?>
                </div>
            </article>
        <?php endwhile; ?>
    </div>
</div>

<?php
get_footer();
