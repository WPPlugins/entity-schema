<?php
/**
 * Pure helpers for stripping duplicate schema from other SEO plugins.
 *
 * Kept WordPress-light and loadable so the filtering logic can be unit-tested
 * independently of the main plugin bootstrap. The Rank Math filter in
 * particular needs to remove the Local Business entity by @type (Rank Math's
 * Local SEO emits it under its own key), not just the publisher/WebSite keys.
 *
 * @package Entity_Schema
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Stateless conflict-filter helpers.
 */
class Entisc_Conflict_Filter {

	/**
	 * Whether a node's @type (a string or array of strings) is one Entity Schema
	 * owns and should therefore be removed from another plugin's output.
	 *
	 * @param mixed $type  The node's @type (string or array).
	 * @param array $owned List of owned @type names.
	 * @return bool
	 */
	public static function type_is_owned( $type, $owned ) {
		$types = is_array( $type ) ? $type : array( $type );
		foreach ( $types as $t ) {
			if ( in_array( $t, $owned, true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Remove ONLY FAQPage-typed entries from a rank_math/json_ld data array.
	 *
	 * Inner-page scope: when Entity Schema has FAQ data for the current post it
	 * owns the FAQPage node and nothing else, so the other plugin's
	 * Organization/WebSite (and every reference to them) must survive intact.
	 *
	 * @param mixed $data The rank_math/json_ld data (associative array).
	 * @return mixed Filtered data (unchanged if not an array).
	 */
	public static function remove_faq_nodes( $data ) {
		if ( ! is_array( $data ) ) {
			return $data;
		}

		foreach ( $data as $key => $item ) {
			if ( is_array( $item ) && isset( $item['@type'] ) && self::type_is_owned( $item['@type'], array( 'FAQPage' ) ) ) {
				unset( $data[ $key ] );
			}
		}

		return $data;
	}

	/**
	 * Filter Rank Math's `rank_math/json_ld` data: remove the Organization
	 * (publisher), WebSite, and ANY entity Entity Schema owns by @type — which
	 * is how Rank Math's Local SEO LocalBusiness gets stripped regardless of the
	 * key it lives under — then clean up references orphaned by those removals.
	 *
	 * @param mixed $data        The rank_math/json_ld data (associative array).
	 * @param array $owned_types @types Entity Schema owns (base + business types).
	 * @return mixed Filtered data (unchanged if not an array).
	 */
	public static function filter_rank_math( $data, $owned_types ) {
		if ( ! is_array( $data ) ) {
			return $data;
		}

		// Rank Math's known keys for Organization / WebSite.
		unset( $data['publisher'], $data['WebSite'] );

		// Remove any remaining entity whose @type Entity Schema owns (covers the
		// Local SEO LocalBusiness entity wherever Rank Math keys it).
		foreach ( $data as $key => $item ) {
			if ( is_array( $item ) && isset( $item['@type'] ) && self::type_is_owned( $item['@type'], $owned_types ) ) {
				unset( $data[ $key ] );
			}
		}

		// Clean references that now point at removed Organization / WebSite /
		// Place nodes (Rank Math's Local SEO #place is removed by the sweep
		// above; a surviving node's ref to it would dangle).
		foreach ( $data as $key => &$item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			foreach ( array( 'publisher', 'isPartOf', 'worksFor', 'about' ) as $ref ) {
				if ( isset( $item[ $ref ]['@id'] )
					&& ( false !== strpos( $item[ $ref ]['@id'], '#organization' )
						|| false !== strpos( $item[ $ref ]['@id'], '#website' )
						|| false !== strpos( $item[ $ref ]['@id'], '#place' ) ) ) {
					unset( $item[ $ref ] );
				}
			}
		}
		unset( $item );

		return $data;
	}
}
