<?php
defined( 'ABSPATH' ) || exit;
/** Account for every reachable zone; never use the lowest regional threshold as a global promise. */
function sa_aacscwc_free_shipping_rule(): array {
	if ( ! class_exists( 'WC_Shipping_Zones' ) ) { return array( 'mode' => 'none' ); }
	$zones = WC_Shipping_Zones::get_zones();
	$zones[] = array( 'zone_id' => 0 );
	$rules = array(); $has_free = false;
	foreach ( $zones as $data ) {
		$zone = new WC_Shipping_Zone( $data['zone_id'] );
		$best = null;
		foreach ( $zone->get_shipping_methods( true ) as $method ) {
			if ( 'free_shipping' !== $method->id ) { continue; }
			$has_free = true;
			$requires = $method->get_option( 'requires', '' );
			if ( ! in_array( $requires, array( '', 'min_amount' ), true ) ) { continue; }
			$minimum = '' === $requires ? 0 : (float) wc_format_decimal( $method->get_option( 'min_amount', 0 ) );
			$rule = array( 'minimum' => $minimum, 'before_discount' => 'yes' === $method->get_option( 'ignore_discounts', 'no' ) );
			if ( ! $best || $minimum < $best['minimum'] ) { $best = $rule; }
		}
		$rules[] = $best;
		// An unrestricted earlier zone also captures all destinations in zone 0.
		if ( $zone->get_id() && ! $zone->get_zone_locations() ) { break; }
	}
	if ( ! $has_free ) { return array( 'mode' => 'none' ); }
	$first = $rules[0] ?? null;
	foreach ( $rules as $rule ) { if ( ! $first || $rule !== $first ) { return array( 'mode' => 'regional' ); } }
	return array_merge( array( 'mode' => $first['minimum'] > 0 ? 'threshold' : 'free' ), $first );
}
