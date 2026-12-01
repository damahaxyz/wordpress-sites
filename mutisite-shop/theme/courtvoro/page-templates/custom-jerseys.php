<?php
/** Template Name: CourtVoro Custom Jerseys */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="hv-main" class="hv-shell hv-main cv-custom-main" tabindex="-1">
	<?php while ( have_posts() ) : the_post(); ?>
		<article <?php post_class( 'cv-custom-page' ); ?>><?php the_content(); ?><?php wp_link_pages(); ?></article>
	<?php endwhile; ?>
</main>
<?php get_footer(); ?>
