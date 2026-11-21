<?php if ( post_password_required() ) { return; } ?>
<section class="hv-comments" aria-labelledby="hv-comments-title">
	<h2 id="hv-comments-title"><?php esc_html_e( 'Comments', 'courtvoro' ); ?></h2>
	<?php if ( have_comments() ) : ?>
		<ol><?php wp_list_comments( array( 'style' => 'ol', 'short_ping' => true ) ); ?></ol>
		<?php the_comments_pagination(); ?>
	<?php endif; ?>
	<?php comment_form(); ?>
</section>
