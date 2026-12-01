<?php
/** Template Name: CourtVoro FAQ */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="hv-main" class="hv-shell hv-main cv-faq-main" tabindex="-1">
	<?php while ( have_posts() ) : the_post(); ?>
		<article <?php post_class( 'cv-faq-page' ); ?>>
			<?php the_content(); ?>
			<?php wp_link_pages(); ?>
		</article>
	<?php endwhile; ?>
</main>
<?php get_footer(); ?>
