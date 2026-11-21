<?php get_header(); ?>
<main id="hv-main" class="hv-shell hv-main" tabindex="-1">
	<?php while ( have_posts() ) : ?>
		<?php the_post(); ?>
		<article <?php post_class( 'hv-prose' ); ?>>
			<header class="hv-page-heading">
				<p class="hv-kicker"><span aria-hidden="true"></span><?php echo esc_html( get_the_date() ); ?></p>
				<?php the_title( '<h1>', '</h1>' ); ?>
			</header>
			<?php the_post_thumbnail( 'large' ); ?>
			<?php the_content(); ?>
			<?php wp_link_pages(); ?>
			<?php if ( comments_open() || get_comments_number() ) : ?>
				<?php comments_template(); ?>
			<?php endif; ?>
		</article>
	<?php endwhile; ?>
</main>
<?php get_footer(); ?>
