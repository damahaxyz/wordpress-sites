<?php
/** Shopping policies shown below the homepage hero. */

defined( 'ABSPATH' ) || exit;

$returns_page = courtvoro_footer_page_link( 'returns-refunds' );
$faq_page = courtvoro_footer_page_link( 'faq' );
?>
<section id="shop-with-confidence" class="hv-shell hv-home-assurance" aria-label="<?php esc_attr_e( 'Shop with confidence', 'courtvoro' ); ?>">
	<ul role="list">
		<li>
			<span class="hv-home-assurance-icon" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.6" focusable="false"><path d="M8 10a11 11 0 1 1-3 9M8 4v7H1"/><path d="m11 16 4 4 7-8"/></svg></span>
			<div>
				<strong><?php esc_html_e( '30-Day Returns', 'courtvoro' ); ?></strong>
				<p><?php esc_html_e( 'Request a return or size exchange on eligible jerseys within 30 days of delivery.', 'courtvoro' ); ?></p>
				<?php if ( $returns_page ) : ?>
					<a class="hv-text-link" href="<?php echo esc_url( $returns_page['url'] . '#returns' ); ?>"><?php esc_html_e( 'Return eligibility', 'courtvoro' ); ?> <span aria-hidden="true">&rarr;</span></a>
				<?php endif; ?>
			</div>
		</li>
		<li>
			<span class="hv-home-assurance-icon" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.6" focusable="false"><path d="m16 2 11 5v8c0 7-6 12-11 15C11 27 5 22 5 15V7Z"/><path d="m10 15 4 4 8-8"/></svg></span>
			<div>
				<strong><?php esc_html_e( '365-Day Quality Guarantee', 'courtvoro' ); ?></strong>
				<p><?php esc_html_e( 'Limited coverage for material or workmanship defects, including on personalized jerseys.', 'courtvoro' ); ?></p>
				<?php if ( $returns_page ) : ?>
					<a class="hv-text-link" href="<?php echo esc_url( $returns_page['url'] . '#quality-guarantee' ); ?>"><?php esc_html_e( 'Warranty coverage', 'courtvoro' ); ?> <span aria-hidden="true">&rarr;</span></a>
				<?php endif; ?>
			</div>
		</li>
		<li>
			<span class="hv-home-assurance-icon" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.6" focusable="false"><rect x="5" y="13" width="22" height="16" rx="3"/><path d="M10 13V8a6 6 0 0 1 12 0v5M16 19v5"/></svg></span>
			<div>
				<strong><?php esc_html_e( 'Secure Checkout', 'courtvoro' ); ?></strong>
				<p><?php esc_html_e( 'Choose from the payment options available at checkout. Your provider handles payment details.', 'courtvoro' ); ?></p>
				<?php if ( $faq_page ) : ?>
					<a class="hv-text-link" href="<?php echo esc_url( $faq_page['url'] . '#faq-payment-methods' ); ?>"><?php esc_html_e( 'Payment methods', 'courtvoro' ); ?> <span aria-hidden="true">&rarr;</span></a>
				<?php endif; ?>
			</div>
		</li>
	</ul>
</section>
