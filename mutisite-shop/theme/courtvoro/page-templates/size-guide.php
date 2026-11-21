<?php
/**
 * Template Name: CourtVoro Size Guide
 * Template Post Type: page
 */
get_header();
?>
<main id="hv-main" class="hv-size-guide hv-shell" tabindex="-1">
	<?php while ( have_posts() ) : the_post(); ?>
		<article <?php post_class( 'cv-size-page' ); ?>><?php the_content(); ?></article>
	<?php endwhile; ?>
</main>
<?php get_footer(); ?>
