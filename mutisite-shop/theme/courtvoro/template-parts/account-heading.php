<?php defined( 'ABSPATH' ) || exit; ?>
<header class="cv-account-heading">
	<div><h1><?php echo esc_html( hoopvibe_page_title() ); ?></h1>
		<p><?php echo esc_html( is_wc_endpoint_url( 'lost-password' ) ? __( 'Enter your details to get back to your account.', 'courtvoro' ) : ( is_user_logged_in() ? __( 'Manage your orders, addresses and account details.', 'courtvoro' ) : __( 'Sign in to follow your orders and get ready for game day.', 'courtvoro' ) ) ); ?></p>
	</div>
	<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><span aria-hidden="true">←</span> <?php esc_html_e( 'Continue shopping', 'courtvoro' ); ?></a>
</header>
