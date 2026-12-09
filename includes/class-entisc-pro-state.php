<?php
/**
 * Pro entitlement state.
 *
 * Entitlement decides whether Pro functionality and output are available;
 * stored data persists independently of it. This class is the single place
 * that separation is enforced:
 *
 *  - output_view() narrows stored data, in memory only, to what an inactive
 *    entitlement may output (LocalBusiness, first location).
 *  - preserve_on_save() puts back everything the inactive fallback form does
 *    not own, so a save from it can never delete a dormant Pro configuration.
 *
 * Neither method writes to the database.
 *
 * @package Entity_Schema
 * @since 2.10.2
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Pro entitlement state helpers.
 */
class Entisc_Pro_State {

	/**
	 * Per-location keys the single-location (inactive/free) Universal form
	 * renders and therefore owns. Every other key on the first location row
	 * is carried forward from storage on an inactive save. Must match the
	 * [locations][0][...] inputs in Entisc_Universal_Template::render_settings()
	 * (asserted by tests/test-inactive-pro-data-preservation.php).
	 */
	const FALLBACK_LOCATION_FORM_KEYS = array(
		'name',
		'street_address',
		'city',
		'state',
		'postal_code',
		'country',
		'phone',
		'email',
		'latitude',
		'longitude',
		'open_24_7',
		'hours',
		'listing_profiles',
	);

	/**
	 * Whether the Pro entitlement is currently active.
	 *
	 * @return bool
	 */
	public static function is_active() {
		return function_exists( 'entisc_fs' ) && (bool) false;
	}

	/**
	 * Whether a business type routes to a specialized Pro-tier template,
	 * regardless of the current entitlement.
	 *
	 * @param mixed $business_type Business type value.
	 * @return bool
	 */
	public static function is_pro_type( $business_type ) {
		if ( ! is_string( $business_type ) || '' === $business_type ) {
			return false;
		}
		$map = Entisc_Admin_UI::get_business_template_map( true );
		return isset( $map[ $business_type ] );
	}

	/**
	 * Whether stored data holds a Pro configuration that the current
	 * entitlement leaves dormant.
	 *
	 * @param mixed $stored Stored schema data.
	 * @return bool
	 */
	public static function has_dormant_data( $stored ) {
		if ( self::is_active() || ! is_array( $stored ) ) {
			return false;
		}
		if ( self::is_pro_type( $stored['business_type'] ?? '' ) ) {
			return true;
		}
		return isset( $stored['locations'] ) && is_array( $stored['locations'] ) && count( $stored['locations'] ) > 1;
	}

	/**
	 * Stored data as it may be OUTPUT under the current entitlement.
	 *
	 * Active: unchanged. Inactive: a Pro business type falls back to
	 * LocalBusiness and only the first location is kept. Returns a copy; the
	 * stored option is never modified.
	 *
	 * @param mixed $data Stored schema data.
	 * @return mixed
	 */
	public static function output_view( $data ) {
		if ( self::is_active() || ! is_array( $data ) ) {
			return $data;
		}
		if ( self::is_pro_type( $data['business_type'] ?? '' ) ) {
			$data['business_type'] = 'LocalBusiness';
		}
		if ( isset( $data['locations'] ) && is_array( $data['locations'] ) && count( $data['locations'] ) > 1 ) {
			$data['locations'] = array_slice( $data['locations'], 0, 1 );
		}
		return $data;
	}

	/**
	 * Put back stored data the inactive fallback form does not own.
	 *
	 * Runs on a save made while the entitlement is inactive. The fallback
	 * form's own fields keep whatever was submitted — including cleared
	 * values, removed repeater rows and unchecked boxes. Everything the form
	 * does not own keeps its stored value, even if the request submitted
	 * something for it (a Pro form rendered before the entitlement lapsed):
	 *
	 *  - a stored Pro business type (the form cannot change it);
	 *  - stored top-level keys outside $form_keys;
	 *  - keys on the first location outside FALLBACK_LOCATION_FORM_KEYS;
	 *  - locations 2..N, verbatim.
	 *
	 * Deliberately not a recursive merge: every key is owned wholesale by
	 * either the form or storage.
	 *
	 * @param mixed    $validated Result of the template's validate_settings().
	 * @param mixed    $stored    Currently stored schema data.
	 * @param string[] $form_keys Top-level keys the fallback form owns (the
	 *                            validating template's managed keys).
	 * @return mixed
	 */
	public static function preserve_on_save( $validated, $stored, $form_keys = array() ) {
		if ( self::is_active() || ! is_array( $validated ) || ! is_array( $stored ) || empty( $stored ) ) {
			return $validated;
		}

		if ( self::is_pro_type( $stored['business_type'] ?? '' ) ) {
			$validated['business_type'] = $stored['business_type'];
		}

		if ( ! empty( $stored['locations'] ) && is_array( $stored['locations'] ) ) {
			$stored_locations = array_values( $stored['locations'] );
			$submitted        = ( isset( $validated['locations'] ) && is_array( $validated['locations'] ) )
				? reset( $validated['locations'] )
				: false;

			if ( is_array( $submitted ) && is_array( $stored_locations[0] ) ) {
				$stored_locations[0] = array_intersect_key( $submitted, array_flip( self::FALLBACK_LOCATION_FORM_KEYS ) )
					+ array_diff_key( $stored_locations[0], array_flip( self::FALLBACK_LOCATION_FORM_KEYS ) );
			} elseif ( is_array( $submitted ) ) {
				$stored_locations[0] = $submitted;
			}
			$validated['locations'] = $stored_locations;
		}

		// Stored top-level keys the fallback form does not own win over
		// anything submitted for them.
		foreach ( $stored as $key => $value ) {
			if ( 'locations' !== $key && 'business_type' !== $key && ! in_array( $key, $form_keys, true ) ) {
				$validated[ $key ] = $value;
			}
		}

		// Anything else stored that the save did not define.
		return $validated + $stored;
	}

	/**
	 * Entitlement component for schema cache keys, so cached output can
	 * never outlive an entitlement change in either direction.
	 *
	 * @return string
	 */
	public static function cache_salt() {
		return self::is_active() ? '|pro' : '|free';
	}
}
