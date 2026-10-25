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
			// A query string is part of the identity (plain permalinks); a
			// slash appended after it would corrupt the last parameter.
			if ( false === strpos( $url, '?' ) ) {
				$url = trailingslashit( $url );
			}
			if ( self::normalize_url( $url ) === self::normalize_url( $home ) ) {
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
		$current = self::normalize_url( $current_url );
		foreach ( $routing_map as $index => $url ) {
			if ( self::normalize_url( $url ) === $current ) {
				$matches[] = $index;
			}
		}
		return $matches;
	}

	/**
	 * Comparable form of a page URL: scheme dropped (http and https are the
	 * same page), host lower-cased with any leading "www." removed, fragment
	 * dropped, no trailing slash on the path. The query string is part of
	 * the page's identity (plain permalinks are "/?page_id=12") and is kept
	 * with its parameters sorted so only their order is ignored. Path case
	 * is kept.
	 *
	 * @param string $url URL to normalize.
	 * @return string Normalized "host/path?query" string ('' for an empty URL).
	 */
	public static function normalize_url( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return '';
		}
		$url   = preg_replace( '#^[a-z][a-z0-9+.-]*://#i', '', $url );
		$url   = preg_replace( '/#.*$/', '', $url );
		$query = '';
		$qpos  = strpos( $url, '?' );
		if ( false !== $qpos ) {
			$query = substr( $url, $qpos + 1 );
			$url   = substr( $url, 0, $qpos );
		}
		$slash = strpos( $url, '/' );
		$host  = false === $slash ? $url : substr( $url, 0, $slash );
		$path  = false === $slash ? '' : substr( $url, $slash );
		$host  = strtolower( $host );
		if ( 0 === strpos( $host, 'www.' ) ) {
			$host = substr( $host, 4 );
		}
		$path = untrailingslashit( $path );
		if ( '' !== $query ) {
			$params = explode( '&', $query );
			sort( $params, SORT_STRING );
			$query = '?' . implode( '&', array_filter( $params, 'strlen' ) );
			if ( '' === $path ) {
				$path = '/';
			}
		}
		return $host . $path . $query;
	}

	/**
	 * The posts whose URL matches no designated location page.
	 *
	 * @param array $posts       List of array( 'title' => string, 'url' => string ).
	 * @param array $routing_map Output of build_routing_map().
	 * @return array Subset of $posts (re-indexed) that no location links to.
	 */
	public static function unlinked_urls( $posts, $routing_map ) {
		$unlinked = array();
		foreach ( (array) $posts as $post ) {
			if ( ! is_array( $post ) || empty( $post['url'] ) ) {
				continue;
			}
			if ( empty( self::match_url( $routing_map, $post['url'] ) ) ) {
				$unlinked[] = $post;
			}
		}
		return $unlinked;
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
		return self::normalize_url( $location_url ) === self::normalize_url( $filter );
	}
}
