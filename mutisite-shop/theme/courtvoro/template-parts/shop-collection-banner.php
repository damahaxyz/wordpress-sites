<?php
/** Introduction for the shop or a selected jersey collection. */

defined( 'ABSPATH' ) || exit;

$portrait = str_starts_with( $args['art'], 'home-visuals/' );
?>
<header class="hv-collection-banner hv-collection-banner--<?php echo esc_attr( $args['tone'] ); ?>">
	<div class="hv-collection-banner-copy">
		<h1><?php echo esc_html( $args['heading'] ); ?></h1>
		<p><?php echo esc_html( $args['intro'] ); ?></p>
		<a href="#hv-catalog-products"><?php esc_html_e( 'Browse jerseys', 'courtvoro' ); ?> <span aria-hidden="true">&darr;</span></a>
	</div>
	<div class="hv-collection-banner-art">
		<img src="<?php echo esc_url( get_theme_file_uri( 'assets/' . $args['art'] ) ); ?>" alt="" width="<?php echo $portrait ? 720 : 1200; ?>" height="<?php echo $portrait ? 1080 : 800; ?>" fetchpriority="high" decoding="async">
	</div>
</header>
