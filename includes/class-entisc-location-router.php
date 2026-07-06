<?php
/**
 * Per-location URL routing logic.
 *
 * Decides which multi-location entries render on which page. Deliberately
 * WordPress-light (only trailingslashit/untrailingslashit) so it is unit
 * testable with the standalone harness. Used by both Entity_Schema (output
 * routing) and the templates (per-location filtering in generate_schema()).
 *
 * @package Entity_Schema
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Stateless helpers for routing locations to pages by URL.
 */
class Entisc_Location_Router {

	/**
	 * Map of [ location index => normalized page URL ] for every location that
	 * designates its OWN page: non-empty url that is not the site home URL.
	 * Blank-url and home-url locations are the homepage bucket and excluded.
	 *
	 * @param array  $locations Raw locations from entisc_schema_data.
	 * @param string $home_url  Site home URL.
	 * @return array<int,string> index => trailingslashit'd url.
	 */
	public static function build_routing_map( $locations, $home_url ) {
		$map  = array();
		$home = trailingslashit( $home_url );
		if ( ! is_array( $locations ) ) {
			return $map;
		}
		foreach ( $locations as $index => $location ) {
			if ( ! is_array( $location ) ) {
				continue;
			}
			$url = isset( $location['url'] ) ? trim( (string) $location['url'] ) : '';
			if ( '' === $url ) {
				continue;
			}
			$url = trailingslashit( $url );
			if ( $url === $home ) {
				continue;
			}
			$map[ $index ] = $url;
		}
		return $map;
	}

	/**
	 * Location indexes whose designated page matches the current URL.
	 *
	 * @param array  $routing_map Output of build_routing_map().
	 * @param string $current_url Current request URL.
	 * @return int[] Matching indexes (may be empty or multiple).
	 */
	public static function match_url( $routing_map, $current_url ) {
		$matches = array();
		if ( ! is_array( $routing_map ) ) {
			return $matches;
		}
		$current = trailingslashit( (string) $current_url );
		foreach ( $routing_map as $index => $url ) {
			if ( $current === $url || untrailingslashit( $current ) === untrailingslashit( $url ) ) {
				$matches[] = $index;
			}
		}
		return $matches;
	}

	/**
	 * Per-template predicate: should this location render under the given filter?
	 *
	 * @param string $location_url The location's own url value (may be empty).
	 * @param mixed  $filter       null (all), 'homepage', or a URL string.
	 * @param string $home_url     Site home URL.
	 * @return bool
	 */
	public static function location_passes_filter( $location_url, $filter, $home_url ) {
		$location_url = trim( (string) $location_url );

		if ( null === $filter ) {
			return true;
		}

		if ( 'homepage' === $filter ) {
			if ( '' === $location_url ) {
				return true;
			}
			return trailingslashit( $location_url ) === trailingslashit( $home_url );
		}

		// $filter is a specific URL.
		if ( '' === $location_url ) {
			return false;
		}
		$loc = trailingslashit( $location_url );
		$f   = trailingslashit( (string) $filter );
		return $loc === $f || untrailingslashit( $loc ) === untrailingslashit( $f );
	}
}
