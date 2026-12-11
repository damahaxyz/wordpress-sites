<?php
/** Shopping advice and FAQs shared by the catalog and featured category archives. */

defined( 'ABSPATH' ) || exit;
?>
<section class="hv-collection-guide" aria-labelledby="hv-collection-guide-heading">
	<h2 id="hv-collection-guide-heading"><?php echo esc_html( $args['guide_title'] ); ?></h2>
	<?php if ( ! empty( $args['guide_intro'] ) ) : ?>
		<p class="hv-collection-guide-intro"><?php echo esc_html( $args['guide_intro'] ); ?></p>
	<?php endif; ?>
	<?php if ( ! empty( $args['tips'] ) && ! empty( $args['faqs'] ) ) : ?>
		<div class="hv-collection-guide-body">
			<div>
				<h3><?php esc_html_e( 'How to choose', 'courtvoro' ); ?></h3>
				<ol class="hv-collection-tips">
					<?php foreach ( $args['tips'] as list( $label, $tip ) ) : ?>
						<li>
							<strong><?php echo esc_html( $label ); ?></strong>
							<p><?php echo esc_html( $tip ); ?></p>
						</li>
					<?php endforeach; ?>
				</ol>
			</div>
			<div class="hv-collection-faq">
				<h3><?php esc_html_e( 'Frequently asked questions', 'courtvoro' ); ?></h3>
				<?php foreach ( $args['faqs'] as list( $question, $answer ) ) : ?>
					<details>
						<summary><?php echo esc_html( $question ); ?><span aria-hidden="true"></span></summary>
						<p><?php echo esc_html( $answer ); ?></p>
					</details>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>
	<?php if ( ! empty( $args['description'] ) ) : ?>
		<div class="cv-archive-about">
			<?php if ( ! empty( $args['guide_intro'] ) ) : ?><h3><?php echo esc_html( $args['about_title'] ); ?></h3><?php endif; ?>
			<?php echo $args['description']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized and formatted with WooCommerce's content renderer. ?>
		</div>
	<?php endif; ?>
	<div class="hv-collection-guide-links">
		<?php foreach ( $args['links'] as $url => $label ) : ?>
			<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
		<?php endforeach; ?>
	</div>
</section>
