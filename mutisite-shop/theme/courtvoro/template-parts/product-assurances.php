<?php
$returns = get_page_by_path( 'returns-refunds' );
$shipping = get_page_by_path( 'shipping-delivery' );
$contact = get_page_by_path( 'contact-us' );
$returns_url = $returns ? get_permalink( $returns ) : home_url( '/returns-refunds/' );
$shipping_url = $shipping ? get_permalink( $shipping ) : home_url( '/shipping-delivery/' );
$contact_url = $contact ? get_permalink( $contact ) : home_url( '/contact-us/' );
$shipping_copy = function_exists( 'mutisite_free_shipping_copy' ) ? mutisite_free_shipping_copy()['assurance'] : __( 'Shipping & delivery', 'courtvoro' );
?>
<section class="cv-product-assurances" aria-labelledby="cv-product-assurances-title">
	<h2 id="cv-product-assurances-title"><?php esc_html_e( 'Shop with confidence', 'courtvoro' ); ?></h2>
	<ul>
		<li><span class="cv-assurance-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M3 5h11v12H3V5Zm11 4h4l3 4v4h-7"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/></svg></span><div><h3><?php echo esc_html( $shipping_copy ); ?></h3><p><?php esc_html_e( 'Shipping options and tracking details for your order.', 'courtvoro' ); ?></p><a href="<?php echo esc_url( $shipping_url ); ?>"><?php esc_html_e( 'Delivery details', 'courtvoro' ); ?></a></div></li>
		<li><span class="cv-assurance-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M6 8a8 8 0 1 1-2 8M6 3v6H1"/><path d="m8 12 3 3 5-6"/></svg></span><div><h3><?php esc_html_e( '30-Day Hassle-Free Returns', 'courtvoro' ); ?></h3><p><?php esc_html_e( 'Request an eligible return within 30 days of delivery.', 'courtvoro' ); ?></p><a href="<?php echo esc_url( $returns_url ); ?>"><?php esc_html_e( 'Return policy', 'courtvoro' ); ?></a></div></li>
		<li><span class="cv-assurance-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m12 2 8 4v6c0 5-4 8-8 10-4-2-8-5-8-10V6Z"/><path d="m8 12 3 3 5-6"/></svg></span><div><h3><?php esc_html_e( '365-Day Quality Warranty', 'courtvoro' ); ?></h3><p><?php esc_html_e( 'Coverage for defects in materials or workmanship.', 'courtvoro' ); ?></p><a href="<?php echo esc_url( $returns_url ); ?>"><?php esc_html_e( 'Quality guarantee', 'courtvoro' ); ?></a></div></li>
		<li><span class="cv-assurance-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="4" y="10" width="16" height="12" rx="2"/><path d="M8 10V6a4 4 0 0 1 8 0v4M12 14v4"/></svg></span><div><h3><?php esc_html_e( 'Encrypted payment', 'courtvoro' ); ?></h3><p><?php esc_html_e( 'A secure checkout for your payment details.', 'courtvoro' ); ?></p></div></li>
	</ul>
	<p class="cv-product-support"><span><?php esc_html_e( 'Questions before or after ordering?', 'courtvoro' ); ?></span> <a href="<?php echo esc_url( $contact_url ); ?>"><?php esc_html_e( 'We are here to help', 'courtvoro' ); ?> <span aria-hidden="true">→</span></a></p>
</section>
