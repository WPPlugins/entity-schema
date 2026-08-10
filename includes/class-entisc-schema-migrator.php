<?php
/**
 * Canonical-key storage migration (Phase 0 Session 2, schema version 2.0).
 *
 * Pure and dependency-free on purpose: no WordPress functions, no I/O. The
 * same function backs the in-memory read guard (get_settings()), the
 * admin_init persistence pass, and the tests — so all three always agree.
 * See docs/superpowers/specs/2026-08-05-phase0-session2-migration-design.md.
 *
 * @package Entity_Schema
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class Entisc_Schema_Migrator {

	const TARGET_VERSION      = '2.0';
	const FOUNDING_DATE_REGEX = '/^\d{4}(-\d{2}-\d{2})?$/';

	/**
	 * The five social networks, in the order every flat emitter listed them —
	 * insertion order here IS emission order downstream, and the golden
	 * outputs pin it.
	 *
	 * @var string[]
	 */
	private static $networks = array( 'facebook', 'instagram', 'twitter', 'linkedin', 'youtube' );

	/**
	 * Migrate a stored settings blob to the canonical key spelling.
	 *
	 * Idempotent: blobs already at TARGET_VERSION (and empty blobs) return
	 * verbatim. Keys the migrator does not recognize pass through untouched
	 * (same contract as the validators' Session 1 retention).
	 *
	 * @param array $data Stored settings blob.
	 * @return array Migrated blob, stamped with _schema_version.
	 */
	public static function migrate( array $data ) {
		if ( empty( $data ) ) {
			return $data;
		}
		if ( version_compare( (string) ( $data['_schema_version'] ?? '1.0' ), self::TARGET_VERSION, '>=' ) ) {
			return $data;
		}

		$out = $data;

		// T4: founding date. First non-empty of founded_date (Universal, most
		// precise) > founded_year (Healthcare/Nonprofit) > founding_year
		// (Casino). Value copied verbatim — validity is flags()' business.
		if ( ! isset( $out['founding_date'] ) || '' === (string) $out['founding_date'] ) {
			foreach ( array( 'founded_date', 'founded_year', 'founding_year' ) as $legacy ) {
				if ( isset( $out[ $legacy ] ) && '' !== (string) $out[ $legacy ] ) {
					$out['founding_date'] = (string) $out[ $legacy ];
					break;
				}
			}
		}
		unset( $out['founded_date'], $out['founded_year'], $out['founding_year'] );

		// T7: Universal media URL keys. Existing canonical value wins (the
		// importer mirrored the same URL to both spellings).
		foreach ( array(
			'logo_id_url'  => 'logo',
			'image_id_url' => 'image',
		) as $legacy => $canonical ) {
			if ( isset( $out[ $legacy ] ) ) {
				if ( '' === (string) ( $out[ $canonical ] ?? '' ) && '' !== (string) $out[ $legacy ] ) {
					$out[ $canonical ] = $out[ $legacy ];
				}
				unset( $out[ $legacy ] );
			}
		}

		// T5: flat social keys -> assoc social_profiles (Universal's shape).
		// Fixed network order = the flat emitters' order, so sameAs output is
		// byte-identical. Existing social_profiles entries win.
		$profiles = ( isset( $out['social_profiles'] ) && is_array( $out['social_profiles'] ) ) ? $out['social_profiles'] : array();
		foreach ( self::$networks as $network ) {
			if ( '' === (string) ( $profiles[ $network ] ?? '' ) && '' !== (string) ( $out[ $network ] ?? '' ) ) {
				$profiles[ $network ] = (string) $out[ $network ];
			}
			unset( $out[ $network ] );
		}
		if ( ! empty( $profiles ) ) {
			$out['social_profiles'] = $profiles;
		}

		// T6: Casino's bare org-level address -> org_ prefix. Guarded by
		// business type: a non-Casino blob with a stray top-level 'street'
		// (old importer single-path writes) keeps it as an inert orphan.
		if ( 'Casino' === (string) ( $out['business_type'] ?? '' ) ) {
			foreach ( array( 'street', 'city', 'state', 'postal', 'country' ) as $part ) {
				if ( isset( $out[ $part ] ) ) {
					if ( '' === (string) ( $out[ 'org_' . $part ] ?? '' ) && '' !== (string) $out[ $part ] ) {
						$out[ 'org_' . $part ] = $out[ $part ];
					}
					unset( $out[ $part ] );
				}
			}
		}

		// T8 (top level): media IDs become integers (junk -> 0).
		foreach ( array( 'logo_id', 'image_id' ) as $id_key ) {
			if ( isset( $out[ $id_key ] ) ) {
				$out[ $id_key ] = abs( (int) $out[ $id_key ] );
			}
		}

		// Location rows: T1/T2/T3 address renames, T8 row IDs, T9 service areas.
		if ( isset( $out['locations'] ) && is_array( $out['locations'] ) ) {
			foreach ( $out['locations'] as $i => $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}

				// T1: street -> street_address (existing canonical wins).
				if ( isset( $row['street'] ) ) {
					if ( '' === (string) ( $row['street_address'] ?? '' ) && '' !== (string) $row['street'] ) {
						$row['street_address'] = $row['street'];
					}
					unset( $row['street'] );
				}
				// T2/T3: postal / zip -> postal_code (existing canonical wins,
				// then postal, then zip).
				foreach ( array( 'postal', 'zip' ) as $legacy_pc ) {
					if ( isset( $row[ $legacy_pc ] ) ) {
						if ( '' === (string) ( $row['postal_code'] ?? '' ) && '' !== (string) $row[ $legacy_pc ] ) {
							$row['postal_code'] = $row[ $legacy_pc ];
						}
						unset( $row[ $legacy_pc ] );
					}
				}

				// T8 (rows): media IDs become integers.
				foreach ( array( 'image_id', 'pharmacy_image_id' ) as $id_key ) {
					if ( isset( $row[ $id_key ] ) ) {
						$row[ $id_key ] = abs( (int) $row[ $id_key ] );
					}
				}

				// T9: newline service_area_text -> typed rows, default
				// AdministrativeArea (never wrong for a county/city/region).
				// An existing non-empty typed set wins outright — no merge.
				if ( isset( $row['service_area_text'] ) ) {
					if ( empty( $row['service_areas'] ) && is_string( $row['service_area_text'] ) && '' !== trim( $row['service_area_text'] ) ) {
						$typed = array();
						foreach ( preg_split( '/\r\n|\r|\n/', $row['service_area_text'] ) as $line ) {
							$line = trim( $line );
							if ( '' !== $line ) {
								$typed[] = array(
									'type'    => 'AdministrativeArea',
									'name'    => $line,
									'same_as' => '',
								);
							}
						}
						if ( ! empty( $typed ) ) {
							$row['service_areas'] = $typed;
						}
					}
					unset( $row['service_area_text'] );
				}

				$out['locations'][ $i ] = $row;
			}
		}

		$out['_schema_version'] = self::TARGET_VERSION;
		return $out;
	}

	/**
	 * Report values the migration preserves but a human should review.
	 *
	 * Computed from the PRE-migration blob with the same precedence rules as
	 * migrate(), so both always describe the same value. Stored by the
	 * persistence pass in the entisc_migration_flags_270 option — never
	 * inside the blob (blob keys not carried by a POST die on the next save).
	 *
	 * @param array $data Stored settings blob (pre-migration).
	 * @return array Map field => offending value; empty when clean.
	 */
	public static function flags( array $data ) {
		$value = '';
		foreach ( array( 'founding_date', 'founded_date', 'founded_year', 'founding_year' ) as $key ) {
			if ( isset( $data[ $key ] ) && '' !== (string) $data[ $key ] ) {
				$value = (string) $data[ $key ];
				break;
			}
		}
		if ( '' !== $value && ! preg_match( self::FOUNDING_DATE_REGEX, $value ) ) {
			return array( 'founding_date' => $value );
		}
		return array();
	}
}
