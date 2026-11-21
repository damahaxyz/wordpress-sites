<?php
/** Reading layout for the store's footer pages. */

$support_page = sanitize_html_class( get_post_meta( get_the_ID(), '_hoopvibe_footer_page', true ) );
?>
<article <?php post_class( array( 'hv-support', 'hv-support--' . $support_page ) ); ?>>
	<header class="hv-support-heading">
		<p><?php esc_html_e( 'Customer support', 'courtvoro' ); ?></p>
		<h1><?php echo esc_html( hoopvibe_page_title() ); ?></h1>
	</header>
	<div class="hv-support-layout">
		<details class="hv-support-toc" hidden>
			<summary><?php esc_html_e( 'On this page', 'courtvoro' ); ?></summary>
			<nav aria-label="<?php esc_attr_e( 'On this page', 'courtvoro' ); ?>">
				<ul></ul>
			</nav>
		</details>
		<div class="hv-entry-content hv-support-content">
			<?php the_content(); ?>
			<?php wp_link_pages(); ?>
		</div>
	</div>
</article>
