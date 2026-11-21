<?php get_header(); ?>
<main id="hv-main" class="hv-shell hv-main" tabindex="-1">
	<header class="hv-page-heading">
		<p class="hv-kicker"><span aria-hidden="true"></span>courtvoro</p>
		<?php if ( is_search() ) : ?>
			<h1><?php printf( esc_html__( 'Search results for %s', 'courtvoro' ), esc_html( get_search_query( false ) ) ); ?></h1>
		<?php elseif ( is_archive() ) : ?>
			<?php the_archive_title( '<h1>', '</h1>' ); ?>
			<?php the_archive_description(); ?>
		<?php else : ?>
			<h1><?php echo esc_html( single_post_title( '', false ) ?: __( 'Journal', 'courtvoro' ) ); ?></h1>
		<?php endif; ?>
	</header>
	<?php if ( have_posts() ) : ?>
		<div class="hv-post-grid">
			<?php while ( have_posts() ) : ?>
				<?php the_post(); ?>
				<article <?php post_class( 'hv-post-card' ); ?>>
					<?php if ( has_post_thumbnail() ) : ?>
						<a href="<?php the_permalink(); ?>" aria-label="<?php the_title_attribute(); ?>"><?php the_post_thumbnail( 'medium_large' ); ?></a>
					<?php endif; ?>
					<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<?php the_excerpt(); ?>
				</article>
			<?php endwhile; ?>
		</div>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p class="hv-empty"><?php echo esc_html( is_search() ? __( 'Nothing matched your search. Try another term.', 'courtvoro' ) : __( 'There are no posts to show yet.', 'courtvoro' ) ); ?></p>
		<?php get_search_form(); ?>
	<?php endif; ?>
</main>
<?php get_footer(); ?>
