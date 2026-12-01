<?php
/** FAQ content builder for explicit publication; page content remains editable in WordPress. */
defined( 'ABSPATH' ) || exit;

function courtvoro_faq_content(): string {
	$data = json_decode( file_get_contents( get_theme_file_path( 'data/faq.json' ) ), true, 512, JSON_THROW_ON_ERROR );
	$page_url = static function ( string $slug ): string {
		$page = get_page_by_path( $slug );
		return $page && 'publish' === $page->post_status ? get_permalink( $page ) : home_url( '/' . $slug . '/' );
	};
	$values = array(
		'{{shop_url}}' => esc_url( wc_get_page_permalink( 'shop' ) ),
		'{{account_url}}' => esc_url( wc_get_page_permalink( 'myaccount' ) ),
		'{{password_url}}' => esc_url( wc_get_endpoint_url( 'lost-password', '', wc_get_page_permalink( 'myaccount' ) ) ),
		'{{support_email}}' => esc_html( sanitize_email( $data['support_email'] ) ),
		'{{support_mailto}}' => esc_url( 'mailto:' . sanitize_email( $data['support_email'] ) ),
	);
	foreach ( array( 'contact-us', 'shipping-delivery', 'returns-refunds', 'size-guide', 'aboutus', 'privacy-policy', 'terms-of-service' ) as $slug ) {
		$values['{{' . str_replace( '-', '_', $slug ) . '_url}}'] = esc_url( $page_url( $slug ) );
	}
	$links = ''; $groups = ''; $count = 0; $ids = array();
	foreach ( $data['groups'] as $index => $group ) {
		$id = sanitize_title( $group['id'] );
		$links .= '<li><a href="#faq-' . esc_attr( $id ) . '" data-faq-topic="' . esc_attr( $id ) . '"><span>' . esc_html( $group['title'] ) . '</span><span class="cv-faq-topic-count" data-faq-topic-count>' . count( $group['items'] ) . '</span></a></li>';
		$groups .= '<section id="faq-' . esc_attr( $id ) . '" class="cv-faq-group" data-faq-group="' . esc_attr( $id ) . '"><header class="cv-faq-group-heading"><span aria-hidden="true">' . sprintf( '%02d', $index + 1 ) . '</span><div><h2>' . esc_html( $group['title'] ) . '</h2><p>' . esc_html( $group['description'] ) . '</p></div></header><div class="cv-faq-questions">';
		foreach ( $group['items'] as $item ) {
			$item_id = 'faq-' . sanitize_title( $item['id'] );
			if ( isset( $ids[$item_id] ) ) { throw new RuntimeException( 'Duplicate FAQ identifier.' ); }
			$ids[$item_id] = true;
			$groups .= '<details class="cv-faq-item" id="' . esc_attr( $item_id ) . '"' . ( 0 === $count ? ' open' : '' ) . '><summary><h3>' . esc_html( $item['question'] ) . '</h3></summary><div class="cv-faq-answer">' . wp_kses_post( $item['answer'] ) . '</div></details>';
			$count++;
		}
		$groups .= '</div></section>';
	}
	$values['{{topic_links}}'] = $links;
	$values['{{faq_groups}}'] = $groups;
	$values['{{question_count}}'] = (string) $count;
	$values['{{topic_count}}'] = (string) count( $data['groups'] );
	$html = strtr( file_get_contents( get_theme_file_path( 'content/faq.html' ) ), $values );
	// Answer placeholders are introduced by the group HTML in the first pass.
	$html = strtr( $html, $values );
	if ( str_contains( $html, '{{' ) ) { throw new RuntimeException( 'Unresolved FAQ link.' ); }
	return $html;
}

add_shortcode( 'courtvoro_faq_shipping_offer', static function (): string {
	if ( function_exists( 'sa_aacscwc_free_shipping_copy' ) ) {
		$copy = sa_aacscwc_free_shipping_copy();
		if ( $copy['title'] ) { return esc_html( $copy['title'] . ': ' . $copy['detail'] . '. ' . $copy['note'] ); }
	}
	return esc_html__( 'Shipping options and charges are shown at checkout.', 'courtvoro' );
} );
add_shortcode( 'courtvoro_faq_payment_methods', static function (): string {
	$methods = array();
	if ( function_exists( 'WC' ) ) {
		foreach ( WC()->payment_gateways()->payment_gateways() as $gateway ) {
			if ( 'yes' === $gateway->enabled ) { $methods[] = wp_strip_all_tags( $gateway->get_title() ); }
		}
	}
	return esc_html( $methods ? implode( ', ', array_unique( $methods ) ) : __( 'the methods displayed at checkout', 'courtvoro' ) );
} );
add_shortcode( 'courtvoro_faq_currency', static fn(): string => esc_html( function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '' ) );
add_shortcode( 'courtvoro_faq_guest_checkout', static function (): string {
	return esc_html( 'yes' === get_option( 'woocommerce_enable_guest_checkout' )
		? __( 'You can check out as a guest without creating an account. Enter an email address you can access so you can receive order updates.', 'courtvoro' )
		: __( 'Sign in to your account before checking out. Visit My account to see the sign-in and registration options available.', 'courtvoro' ) );
} );

/** These public answers must expire with checkout/payment configuration changes. */
function courtvoro_faq_checkout_changed( string $option ): void {
	$payment_setting = str_starts_with( $option, 'woocommerce' ) && ( str_ends_with( $option, '_settings' ) || str_ends_with( $option, '-settings' ) );
	if ( ( 'woocommerce_enable_guest_checkout' === $option || $payment_setting ) && class_exists( '\MutisiteShop\PageCache\Page_Cache' ) ) {
		\MutisiteShop\PageCache\Page_Cache::instance()->schedule( 'FAQ checkout information changed' );
	}
}
add_action( 'updated_option', 'courtvoro_faq_checkout_changed', 10, 1 );
add_action( 'added_option', 'courtvoro_faq_checkout_changed', 10, 1 );
add_action( 'deleted_option', 'courtvoro_faq_checkout_changed', 10, 1 );
