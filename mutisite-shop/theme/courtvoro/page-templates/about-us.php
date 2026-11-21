<?php
/**
 * Template Name: About CourtVoro
 * Template Post Type: page
 */
get_header();
?>
<main id="hv-main" class="hv-about" tabindex="-1">
	<?php while ( have_posts() ) : the_post(); ?>
		<?php if ( post_password_required() ) : ?>
			<div class="hv-shell hv-main"><?php the_content(); ?></div>
		<?php else : ?>
			<article <?php post_class( 'hv-about-page' ); ?>><?php the_content(); ?></article>
		<?php endif; ?>
	<?php endwhile; ?>
</main>
<?php get_footer(); ?>
