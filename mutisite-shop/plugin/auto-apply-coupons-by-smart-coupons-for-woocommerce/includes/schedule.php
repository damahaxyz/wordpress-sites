<?php
/**
 * Annual recurring schedule (MM-DD..MM-DD) & tier priority support for Auto Apply Coupons.
 *
 * Meta keys on `shop_coupon`:
 * - _sa_aacscwc_schedule_mode   : '' (always active) | 'annual' (recurring every year in site timezone)
 * - _sa_aacscwc_annual_windows  : comma/newline-separated MM-DD..MM-DD windows (supports cross-year, e.g. 12-26..01-05)
 * - _sa_aacscwc_priority        : integer tier priority (default 0; higher active priority group supersedes evergreen tiers)
 */
defined( 'ABSPATH' ) || exit;

/**
 * Parse raw MM-DD..MM-DD window string into normalized integer tuples.
 *
 * @return array<int, array{sm:int, sd:int, em:int, ed:int}>
 */
function sa_aacscwc_parse_annual_windows( string $raw ): array {
	$parts = preg_split( '/[\r\n,;]+/', trim( $raw ) ) ?: array();
	$out   = array();
	foreach ( $parts as $part ) {
		$part = trim( $part );
		if ( ! preg_match( '/^(\d{1,2})-(\d{1,2})\s*(?:\.\.|to|–|—)\s*(\d{1,2})-(\d{1,2})$/i', $part, $m ) ) {
			continue;
		}
		$sm = (int) $m[1];
		$sd = (int) $m[2];
		$em = (int) $m[3];
		$ed = (int) $m[4];
		if ( $sm < 1 || $sm > 12 || $em < 1 || $em > 12 || $sd < 1 || $sd > 31 || $ed < 1 || $ed > 31 ) {
			continue;
		}
		$out[] = array( 'sm' => $sm, 'sd' => $sd, 'em' => $em, 'ed' => $ed );
	}
	return $out;
}

/**
 * Clamp a (year, month, day) safely to a valid calendar date in the site timezone.
 */
function sa_aacscwc_make_tz_datetime( int $year, int $month, int $day, int $hour, int $min, int $sec, DateTimeZone $tz ): DateTimeImmutable {
	$max_day = (int) ( new DateTimeImmutable( sprintf( '%04d-%02d-01 00:00:00', $year, $month ), $tz ) )->format( 't' );
	$d       = min( $day, $max_day );
	return new DateTimeImmutable( sprintf( '%04d-%02d-%02d %02d:%02d:%02d', $year, $month, $d, $hour, $min, $sec ), $tz );
}

/**
 * Evaluate a coupon's schedule mode, priority, active state, and next transition Unix timestamp.
 *
 * @return array{mode:string, priority:int, active:bool, next_transition:int}
 */
function sa_aacscwc_coupon_schedule_status( int $coupon_id, ?int $now = null ): array {
	$now      = $now ?? time();
	$mode     = (string) get_post_meta( $coupon_id, '_sa_aacscwc_schedule_mode', true );
	$priority = (int) get_post_meta( $coupon_id, '_sa_aacscwc_priority', true );

	if ( 'annual' !== $mode ) {
		return array(
			'mode'            => '',
			'priority'        => $priority,
			'active'          => true,
			'next_transition' => 0,
		);
	}

	$windows = sa_aacscwc_parse_annual_windows( (string) get_post_meta( $coupon_id, '_sa_aacscwc_annual_windows', true ) );
	if ( ! $windows ) {
		return array(
			'mode'            => 'annual',
			'priority'        => $priority,
			'active'          => false,
			'next_transition' => 0,
		);
	}

	$tz        = function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'UTC' );
	$cur_year  = (int) ( new DateTimeImmutable( '@' . $now ) )->setTimezone( $tz )->format( 'Y' );
	$is_active = false;
	$next_ts   = 0;

	foreach ( $windows as $w ) {
		$crosses_year = ( $w['em'] < $w['sm'] ) || ( $w['em'] === $w['sm'] && $w['ed'] < $w['sd'] );
		// Check previous, current, and next year instances to handle cross-year boundaries cleanly
		foreach ( array( $cur_year - 1, $cur_year, $cur_year + 1 ) as $start_year ) {
			$end_year = $crosses_year ? $start_year + 1 : $start_year;
			$start_ts = sa_aacscwc_make_tz_datetime( $start_year, $w['sm'], $w['sd'], 0, 0, 0, $tz )->getTimestamp();
			$end_ts   = sa_aacscwc_make_tz_datetime( $end_year, $w['em'], $w['ed'], 23, 59, 59, $tz )->getTimestamp();

			if ( $now >= $start_ts && $now <= $end_ts ) {
				$is_active = true;
				$candidate = $end_ts + 1;
				if ( ! $next_ts || $candidate < $next_ts ) {
					$next_ts = $candidate;
				}
			} elseif ( $start_ts > $now ) {
				if ( ! $next_ts || $start_ts < $next_ts ) {
					$next_ts = $start_ts;
				}
			}
		}
	}

	return array(
		'mode'            => 'annual',
		'priority'        => $priority,
		'active'          => $is_active,
		'next_transition' => $next_ts,
	);
}

function sa_aacscwc_coupon_is_scheduled_active( WC_Coupon $coupon, ?int $now = null ): bool {
	return sa_aacscwc_coupon_schedule_status( $coupon->get_id(), $now )['active'];
}

function sa_aacscwc_coupon_priority( WC_Coupon $coupon ): int {
	return (int) get_post_meta( $coupon->get_id(), '_sa_aacscwc_priority', true );
}

/**
 * Enforce annual schedule window on WooCommerce native coupon validation too,
 * so seasonal coupon codes cannot be manually redeemed outside their active dates.
 */
add_filter( 'woocommerce_coupon_is_valid', static function ( bool $valid, $coupon ): bool {
	if ( ! $valid || ! $coupon instanceof WC_Coupon || ! $coupon->get_id() ) {
		return $valid;
	}
	if ( ! sa_aacscwc_coupon_is_scheduled_active( $coupon ) ) {
		throw new Exception(
			esc_html__( 'This promotional coupon is not active on today’s date.', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ),
			107
		);
	}
	return $valid;
}, 10, 2 );

/**
 * Admin Coupon Edit UI — General tab fields for Annual Schedule & Auto-Apply Priority.
 */
add_action( 'woocommerce_coupon_options', static function ( int $coupon_id ): void {
	$mode     = (string) get_post_meta( $coupon_id, '_sa_aacscwc_schedule_mode', true );
	$windows  = (string) get_post_meta( $coupon_id, '_sa_aacscwc_annual_windows', true );
	$priority = (string) get_post_meta( $coupon_id, '_sa_aacscwc_priority', true );
	$status   = sa_aacscwc_coupon_schedule_status( $coupon_id );

	echo '<div class="options_group">';
	woocommerce_wp_select(
		array(
			'id'          => '_sa_aacscwc_schedule_mode',
			'label'       => __( 'Annual schedule', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ),
			'value'       => $mode,
			'options'     => array(
				''       => __( 'Always active (use standard expiry)', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ),
				'annual' => __( 'Repeat every year (month & day)', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ),
			),
			'desc_tip'    => true,
			'description' => __( 'Automatically activates and deactivates this coupon on the same dates every year in the store timezone.', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ),
		)
	);

	woocommerce_wp_text_input(
		array(
			'id'          => '_sa_aacscwc_annual_windows',
			'label'       => __( 'Annual date windows', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ),
			'value'       => $windows,
			'placeholder' => '11-20..12-03, 12-26..01-05',
			'desc_tip'    => true,
			'description' => __( 'Comma-separated MM-DD..MM-DD ranges (supports cross-year like 12-26..01-05).', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ),
		)
	);

	woocommerce_wp_text_input(
		array(
			'id'                => '_sa_aacscwc_priority',
			'label'             => __( 'Auto-apply priority', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ),
			'type'              => 'number',
			'value'             => '' === $priority ? '0' : $priority,
			'custom_attributes' => array( 'step' => '1' ),
			'desc_tip'          => true,
			'description'       => __( 'When multiple auto-apply coupons are active, only the highest-priority tier group is used (e.g. 0=evergreen, 20=seasonal, 30=major, 40=Black Friday).', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ),
		)
	);

	if ( 'annual' === $mode ) {
		echo '<p class="form-field"><label>' . esc_html__( 'Schedule status', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ) . '</label><span>';
		echo $status['active']
			? '<strong style="color:#0f7a52;">' . esc_html__( 'Active now', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ) . '</strong>'
			: '<span style="color:#64748b;">' . esc_html__( 'Scheduled (inactive today)', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ) . '</span>';
		if ( $status['next_transition'] > 0 ) {
			$tz = function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'UTC' );
			echo ' — ' . esc_html( sprintf( __( 'Next switch: %s', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ), wp_date( 'Y-m-d H:i T', $status['next_transition'], $tz ) ) );
		}
		echo '</span></p>';
	}
	echo '</div>';
} );

add_action( 'woocommerce_coupon_options_save', static function ( int $coupon_id ): void {
	if ( ! current_user_can( 'edit_post', $coupon_id ) ) {
		return;
	}
	if ( isset( $_POST['_sa_aacscwc_schedule_mode'] ) ) {
		$mode = sanitize_key( (string) wp_unslash( $_POST['_sa_aacscwc_schedule_mode'] ) );
		update_post_meta( $coupon_id, '_sa_aacscwc_schedule_mode', 'annual' === $mode ? 'annual' : '' );
	}
	if ( isset( $_POST['_sa_aacscwc_annual_windows'] ) ) {
		$raw = sanitize_text_field( (string) wp_unslash( $_POST['_sa_aacscwc_annual_windows'] ) );
		update_post_meta( $coupon_id, '_sa_aacscwc_annual_windows', $raw );
	}
	if ( isset( $_POST['_sa_aacscwc_priority'] ) ) {
		$prio = (int) wp_unslash( $_POST['_sa_aacscwc_priority'] );
		update_post_meta( $coupon_id, '_sa_aacscwc_priority', $prio );
	}
} );
