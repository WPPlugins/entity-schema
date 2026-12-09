<?php // phpcs:ignore WordPress.Files.FileName.InvalidClassFileName
/**
 * Plugin Name: Entity Schema
 * Plugin URI: https://entityschema.com
 * Description: LocalBusiness schema with multi-type support (up to 4 @type values), 135+ business types, and FAQ schema. Clean JSON-LD, no dependencies.
 * Version: 2.10.5
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Entity Schema
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: entity-schema
 * Domain Path: /languages
 *
 * @package Entity_Schema
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Freemius auto-deactivation mechanism: when the Pro version is active,
// the free version detects entisc_fs() already exists and self-deactivates.
if ( function_exists( 'entisc_fs' ) ) {
	entisc_fs()->set_basename( true, __FILE__ );
} else {
	/**
	 * DO NOT REMOVE THIS IF, IT IS ESSENTIAL FOR THE.
	 * `function_exists` CALL ABOVE TO PROPERLY WORK.
	 */
	if ( ! function_exists( 'entisc_fs' ) ) {
		/**
		 * Create a helper function for easy SDK access.
		 *
		 * @return Freemius The Freemius SDK instance.
		 */
		function entisc_fs() {
			global $entisc_fs;

			if ( ! isset( $entisc_fs ) ) {
				// Include Freemius SDK.
				require_once __DIR__ . '/vendor/freemius/start.php';

				$entisc_fs = fs_dynamic_init(
					array(
						'id'                  => '24430',
						'slug'                => 'entity-schema',
						'premium_slug'        => 'entity-schema-pro',
						'type'                => 'plugin',
						'public_key'          => 'pk_d93551c693edcca44449d2619a266',
						'is_premium'          => false,
						'premium_suffix'      => 'Pro',
						// If your plugin is a serviceware, set this option to false.
						'has_premium_version' => true,
						'has_addons'          => false,
						'has_paid_plans'      => true,
						'is_org_compliant'    => true,
						'menu'                => array(
							'slug'    => 'entity-schema',
							'support' => false,
						),
					)
				);
			}

			return $entisc_fs;
		}

		// Init Freemius.
		entisc_fs();
		// Signal that SDK was initiated.
		do_action( 'entisc_fs_loaded' );

		/**
		 * Hook uninstall cleanup to Freemius so it can track the event.
		 */
		function entisc_fs_uninstall_cleanup() {
			$entisc_settings    = get_option( 'entisc_settings', array() );
			$entisc_delete_data = ! empty( $entisc_settings['delete_on_uninstall'] );

			// Only delete data if user explicitly opted-in.
			if ( ! $entisc_delete_data ) {
				return;
			}

			// Delete all plugin options.
			delete_option( 'entisc_settings' );
			delete_option( 'entisc_schema_data' );
			delete_option( 'entisc_welcome_dismissed' );
			delete_option( 'entisc_schema_data_backup_270' );
			delete_option( 'entisc_migration_flags_270' );

			// Delete all plugin post meta.
			global $wpdb;

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key IN ( 'entisc_faqs', 'entisc_faq_style', 'entisc_faq_heading_level' )" );

			// For multisite installations, clean up all sites.
			if ( is_multisite() ) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$entisc_blog_ids = $wpdb->get_col( "SELECT blog_id FROM {$wpdb->blogs}" );

				foreach ( $entisc_blog_ids as $blog_id ) {
					switch_to_blog( $blog_id );

					delete_option( 'entisc_settings' );
					delete_option( 'entisc_schema_data' );
					delete_option( 'entisc_welcome_dismissed' );
					delete_option( 'entisc_schema_data_backup_270' );
					delete_option( 'entisc_migration_flags_270' );

                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key IN ( 'entisc_faqs', 'entisc_faq_style', 'entisc_faq_heading_level' )" );

					restore_current_blog();
				}
			}

			wp_cache_flush();
		}
		entisc_fs()->add_action( 'after_uninstall', 'entisc_fs_uninstall_cleanup' );
	}

	// Plugin version.
	define( 'ENTISC_VERSION', '2.10.5' );

	define( 'ENTISC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
	define( 'ENTISC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

	// Plugin-specific debug logging. Site owners can enable by adding
	// define( 'ENTISC_DEBUG', true ); to wp-config.php.
	if ( ! defined( 'ENTISC_DEBUG' ) ) {
		define( 'ENTISC_DEBUG', false );
	}

	// Load base class and shared components.
	require_once ENTISC_PLUGIN_DIR . 'includes/class-entisc-schema-migrator.php';
	require_once ENTISC_PLUGIN_DIR . 'includes/class-entisc-base-template.php';
	require_once ENTISC_PLUGIN_DIR . 'includes/class-entisc-admin-ui.php';
	require_once ENTISC_PLUGIN_DIR . 'includes/class-entisc-pro-state.php';
	require_once ENTISC_PLUGIN_DIR . 'includes/class-entisc-location-router.php';
	require_once ENTISC_PLUGIN_DIR . 'includes/class-entisc-settings.php';
	require_once ENTISC_PLUGIN_DIR . 'includes/class-entisc-conflict-filter.php';

	// Translation loading is handled automatically by WordPress 4.6+ for plugins hosted on WordPress.org.

	// phpcs:disable Universal.Files.SeparateFunctionsFromOO.Mixed
	/**
	 * Main Entity Schema Class.
	 */
	class Entity_Schema {

		/**
		 * Option name for general plugin settings.
		 *
		 * @var string
		 */
		private $option_name = 'entisc_settings';

		/**
		 * Option name for schema data.
		 *
		 * @var string
		 */
		private $schema_option = 'entisc_schema_data';

		/**
		 * Active template instance.
		 *
		 * @var Entisc_Base_Template|null
		 */
		private $template = null;

		/**
		 * Detected SEO plugin conflicts.
		 *
		 * @var array
		 */
		private $detected_plugins = array();

		/**
		 * Cache settings to avoid multiple get_option calls.
		 *
		 * @var array|null
		 */
		private $settings_cache = null;

		/**
		 * FAQ shortcode color configuration.
		 *
		 * @var array
		 */
		private $faq_colors = array();

		/**
		 * Whether the FAQ shortcode has been used on the current page.
		 *
		 * @var bool
		 */
		private $faq_shortcode_used = false;

		/**
		 * The @ids other plugins' schema output defines on the current request,
		 * recorded by observe_seo_schema() so output_schema() knows whether a
		 * node Entity Schema references is already on the page.
		 *
		 * @var string[]
		 */
		private $seo_emitted_ids = array();

		/**
		 * Memo for omitted_business_ids() (null until computed on a request).
		 *
		 * @var string[]|null
		 */
		private $omitted_business_ids = null;

		/**
		 * Template routing configuration.
		 * Maps business types to template classes for automatic routing.
		 *
		 * @var array
		 */
		/**
		 * Constructor. Register hooks and initialize plugin.
		 */
		public function __construct() {
			// Initialize.
			add_action( 'init', array( $this, 'detect_conflicts' ) );
			add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
			add_action( 'admin_init', array( $this, 'check_version_upgrade' ) );
			add_action( 'admin_init', array( $this, 'register_settings' ) );
			add_action( 'admin_init', array( $this, 'redirect_legacy_tools_slug' ) );
			add_action( 'admin_post_entisc_reset_settings', array( $this, 'handle_reset_settings' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
			// Output at priority 999 to run after SEO plugins finish their post-processing
			// This prevents them from detecting and removing our schema as a "duplicate".
			add_action( 'wp_head', array( $this, 'output_schema' ), 999 );
			add_action( 'wp', array( $this, 'apply_conflict_filters' ) );
			// Observe (never change) SEO plugins' final schema, whether or not
			// conflict management is on, so inner pages can tell whether the
			// node Entity Schema references (e.g. #organization) is emitted.
			foreach ( array( 'wpseo_schema_graph', 'aioseo_schema_output', 'rank_math/json_ld' ) as $entisc_seo_hook ) {
				add_filter( $entisc_seo_hook, array( $this, 'observe_seo_schema' ), PHP_INT_MAX );
			}
			// Capacity notice runs at priority 9 -- before show_admin_notices
			// (default 10) -- so it can see the entisc_truncation_warning
			// transient and suppress itself before show_admin_notices renders
			// the Layer 2 notice and consumes (deletes) that transient.
			add_action( 'admin_notices', array( $this, 'show_capacity_notice' ), 9 );
			add_action( 'admin_notices', array( $this, 'show_admin_notices' ) );
			add_action( 'admin_notices', array( $this, 'show_inactive_pro_notice' ) );
			add_action( 'current_screen', array( $this, 'check_schema_completeness' ) );

			// FAQ Metabox.
			add_action( 'add_meta_boxes', array( $this, 'add_faq_metabox' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_faq_metabox_assets' ) );
			add_action( 'save_post', array( $this, 'save_faq_metabox' ), 10, 2 );

			// FAQ Shortcode.
			add_shortcode( 'entisc_faq', array( $this, 'faq_shortcode' ) );
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_faq_assets' ) );

			// AJAX handlers.
			add_action( 'wp_ajax_entisc_dismiss_welcome_notice', array( $this, 'dismiss_welcome_notice' ) );

			// Lazy load template only when needed (performance optimization)
			// Template is loaded in maybe_load_template() before schema output.
		}

		/**
		 * Detect SEO plugin conflicts.
		 */
		public function detect_conflicts() {
			// Detect SEO plugins.
			if ( class_exists( 'AIOSEO\\Plugin\\AIOSEO' ) ) {
				$this->detected_plugins['aioseo'] = 'All in One SEO';
			}

			// Rank Math: check several signals — the main class name has varied
			// across versions, so also accept its version constant / bootstrap fn.
			if ( class_exists( 'RankMath' ) || defined( 'RANK_MATH_VERSION' ) || function_exists( 'rank_math' ) ) {
				$this->detected_plugins['rankmath'] = 'Rank Math';
			}

			if ( defined( 'WPSEO_VERSION' ) ) {
				$this->detected_plugins['yoast'] = 'Yoast SEO';
			}
		}

		/**
		 * Check for version upgrades and run migrations if needed.
		 *
		 * @since 1.0.3
		 */
		public function check_version_upgrade() {
			$db_version = (string) get_option( 'entisc_db_version', '0' );

			if ( ENTISC_VERSION === $db_version ) {
				return;
			}

			// The running plugin is not the version that last wrote the schema
			// cache (an update, or a rollback), so cached output may come from
			// different code. Clear it rather than serve it until it expires.
			$this->invalidate_schema_cache();

			// Only run upgrade if database version is older than current plugin version.
			if ( version_compare( $db_version, ENTISC_VERSION, '<' ) ) {
				$this->run_upgrade( $db_version, ENTISC_VERSION );
			}

			update_option( 'entisc_db_version', ENTISC_VERSION, false ); // No autoload - only checked on admin_init.
		}

		/**
		 * Run upgrade routines for version changes.
		 *
		 * @since 1.0.3
		 * @param string $from_version Previous database version.
		 * @param string $to_version Current plugin version.
		 */
		private function run_upgrade( $from_version, $to_version ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
			// Version-specific migrations go here.

			// For v1.0.3: No migrations needed, just establishing the upgrade system
			// Future versions can add migration code here.

			// Phase 0 Session 2: persist the canonical-key migration. The read
			// guard in Entisc_Base_Template::get_settings() keeps renders correct
			// between deploy and this admin_init pass; here the result is written
			// once, after a one-time snapshot (the rollback path) and the
			// bad-founding-date flags (surfaced as an admin notice).
			$schema_data = get_option( $this->schema_option, array() );
			if ( is_array( $schema_data ) && ! empty( $schema_data )
				&& version_compare( (string) ( $schema_data['_schema_version'] ?? '1.0' ), Entisc_Schema_Migrator::TARGET_VERSION, '<' ) ) {
				if ( false === get_option( 'entisc_schema_data_backup_270' ) ) {
					update_option( 'entisc_schema_data_backup_270', $schema_data, false );
				}
				$migration_flags = Entisc_Schema_Migrator::flags( $schema_data );
				if ( ! empty( $migration_flags ) ) {
					update_option( 'entisc_migration_flags_270', $migration_flags, false );
				}
				update_option( $this->schema_option, Entisc_Schema_Migrator::migrate( $schema_data ), false );
			}

			$this->migrate_unconfigured_defaults();
		}

		/**
		 * One-time cleanup of plugin-injected defaults in stored schema data.
		 *
		 * Older versions stored values the user never entered: validate_settings
		 * force-wrote currencies_accepted = array('USD') (no UI field exists for
		 * it), and the sanitizers substituted 'US' when a country field was left
		 * blank. Those stored defaults are indistinguishable from user input at
		 * emit time, so they are cleaned here once; the emit paths now treat
		 * empty as "omit the property".
		 *
		 * A country of 'US' is only cleared when the sibling state and postal
		 * fields are also blank: a user who filled in state + zip almost
		 * certainly meant US, while 'US' attached to a bare street + city is
		 * the sanitizer's injection.
		 */
		private function migrate_unconfigured_defaults() {
			if ( get_option( 'entisc_defaults_migrated' ) ) {
				return;
			}

			$schema_data = get_option( $this->schema_option, array() );

			if ( is_array( $schema_data ) && ! empty( $schema_data ) ) {
				// No UI field has ever existed for currency; the stored value was
				// always the forced 'USD'.
				unset( $schema_data['currencies_accepted'] );

				// Top-level country fields and their sibling state/postal keys.
				// 'country' covers both the Casino main address and the Nonprofit
				// legacy single-location fields (same key names in both).
				$country_fields = array(
					'country'        => array( 'state', 'postal' ),
					'hotel_country'  => array( 'hotel_state', 'hotel_postal' ),
					'golf_country'   => array( 'golf_state', 'golf_postal' ),
					'org_country'    => array( 'org_state', 'org_postal' ),
					'parent_country' => array( 'parent_state', 'parent_postal' ),
				);
				foreach ( $country_fields as $country_key => $siblings ) {
					if ( ( $schema_data[ $country_key ] ?? '' ) === 'US'
						&& empty( $schema_data[ $siblings[0] ] )
						&& empty( $schema_data[ $siblings[1] ] ) ) {
						$schema_data[ $country_key ] = '';
					}
				}

				// Per-location country (Universal locations use state/zip;
				// Nonprofit locations use state/postal_code).
				if ( ! empty( $schema_data['locations'] ) && is_array( $schema_data['locations'] ) ) {
					foreach ( $schema_data['locations'] as &$location ) {
						if ( ! is_array( $location ) ) {
							continue;
						}
						$postal = ! empty( $location['zip'] ) ? $location['zip'] : ( $location['postal_code'] ?? '' );
						if ( ( $location['country'] ?? '' ) === 'US'
							&& empty( $location['state'] )
							&& empty( $postal ) ) {
							$location['country'] = '';
						}
					}
					unset( $location );
				}

				update_option( $this->schema_option, $schema_data, false ); // No autoload - large data.
			}

			update_option( 'entisc_defaults_migrated', 1, false );
		}

		/**
		 * Get settings with object-level caching.
		 * Prevents multiple get_option calls per request.
		 *
		 * @since 1.0.4
		 * @return array Settings array.
		 */
		private function get_settings() {
			if ( null === $this->settings_cache ) {
				$this->settings_cache = get_option( $this->option_name, array() );
			}
			return $this->settings_cache;
		}

		/**
		 * Debug logging helper.
		 * Writes to wp-content/entity-schema-debug.log when debug is enabled.
		 *
		 * @param string $message The message to log.
		 */
		private function debug_log( $message ) {
			if ( ENTISC_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug output only when site owner enables ENTISC_DEBUG.
				error_log( '[Entity Schema] ' . $message );
			}
		}

		/**
		 * Apply conflict filters.
		 */
		public function apply_conflict_filters() {
			$settings = $this->get_settings();
			$debug    = defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG;

			// Conflict management is strictly opt-in. A fresh activation leaves the
			// setting unsaved, which must read as DISABLED so activation alone never
			// touches another plugin's schema. Only an explicitly enabled toggle
			// registers any of the SEO-plugin filters below.
			if ( ! Entisc_Settings::conflict_management_enabled( $settings ) ) {
				if ( $debug ) {
					$this->debug_log( 'Conflict management is DISABLED - no filtering applied' );
				}
				return;
			}

			// Only apply filtering on front page or singular pages.
			if ( ! is_front_page() && ! is_singular() ) {
				if ( $debug ) {
					$this->debug_log( 'Not front page or singular - skipping filters' );
				}
				return;
			}

			if ( $debug ) {
				$this->debug_log( '=== CONFLICT FILTERS STARTING ===' );
				$this->debug_log( 'Is front page: ' . ( is_front_page() ? 'YES' : 'NO' ) );
				$this->debug_log( 'Is singular: ' . ( is_singular() ? 'YES' : 'NO' ) );
				$this->debug_log( 'Detected plugins: ' . implode( ', ', array_keys( $this->detected_plugins ) ) );
			}

			// Entity Schema renders its Organization/LocalBusiness/WebSite entity
			// on the FRONT PAGE only, so that is the only page where the other
			// plugin's copies are duplicates. On inner pages those nodes are the
			// page's sole entity graph — removing them there leaves dangling @id
			// references (e.g. a BlogPosting's publisher pointing at a
			// /#organization that no longer exists on the page).
			// The front page counts only when Entity Schema actually renders its
			// entity there: with nothing to render (e.g. no business name yet)
			// the other plugin's Organization is the page's only business entity,
			// so the front page is handled like an inner page and nothing of the
			// other plugin's is suppressed (Entity Schema FAQs still are).
			$front = is_front_page() && $this->renders_front_page_entity();
			if ( $debug && is_front_page() && ! $front ) {
				$this->debug_log( 'Front page without an Entity Schema entity - Organization/WebSite left to the SEO plugin' );
			}

			// On singular pages with Entity Schema FAQs, also filter FAQPage schema.
			$filter_faq = false;
			if ( is_singular() ) {
				global $post;
				if ( isset( $post ) && $this->has_entisc_faqs( $post->ID ) ) {
					$filter_faq = true;
					if ( $debug ) {
						$this->debug_log( 'Post has Entity Schema FAQs - will filter FAQPage schema' );
					}
				}
			}

			// Location-page rule: on a singular page where Entity Schema
			// ACTUALLY publishes a location node (same decision as
			// output_schema(), so an inactive entitlement or a template that
			// skips the location leaves the other plugin's markup alone), the
			// other plugin's business-location nodes are duplicates and are
			// removed by @type: LocalBusiness, its dropdown subtypes and Place.
			// Its Organization/WebSite/WebPage/Breadcrumb stay, as on every
			// inner page.
			$location_page = ! $front && is_singular() && $this->publishes_location_on_current_page();

			// Inner page without Entity Schema FAQ data or a published
			// location: nothing on it is ours, so register no filters at all.
			if ( ! $front && ! $filter_faq && ! $location_page ) {
				if ( $debug ) {
					$this->debug_log( 'Inner page without Entity Schema FAQs or location - no filtering applied' );
				}
				return;
			}
			if ( $debug && $location_page ) {
				$this->debug_log( 'Entity Schema publishes a location on this page - will filter business-location schema' );
			}

			// The full owned set (base conflict types + every dropdown business
			// type + Rank Math's companion 'Place' node), applied uniformly to
			// ALL three plugin paths — but ONLY on the front page. Location
			// pages use the narrower business-location set. Other inner pages
			// suppress nothing by @type (the empty set); their only removal is
			// the FAQPage handled via $filter_faq.
			if ( $front ) {
				$remove_types = $this->owned_schema_types();
			} elseif ( $location_page ) {
				$remove_types = $this->location_schema_types();
			} else {
				$remove_types = array();
			}

			// Graph names to prevent (for aioseo_schema_graphs filter): the
			// site-level graphs on the front page, only the LocalBusiness
			// graph (AIOSEO's per-location node) on a location page.
			// WebSite is deliberately NOT prevented: the SEO plugin's WebSite
			// stays on the homepage (site-name signal) and the WebPage's
			// isPartOf resolves to it. The Organization graphs stay prevented;
			// Entity Schema emits its own Organization under the same
			// /#organization @id, so the WebSite's publisher resolves to it.
			if ( $front ) {
				$remove_graphs = array(
					'Organization',
					'LocalBusiness',
					'KnowledgeGraphOrganization',
					'KnowledgeGraph',
				);
			} elseif ( $location_page ) {
				$remove_graphs = array( 'LocalBusiness' );
			} else {
				$remove_graphs = array();
			}

			// Filter AIOSEO schema.
			if ( isset( $this->detected_plugins['aioseo'] ) ) {
				if ( $debug ) {
					$this->debug_log( 'Setting up AIOSEO filters...' );
				}

				// METHOD 1: Filter the graph list BEFORE schema is built
				// This prevents Organization/WebSite from even being generated.
				// Front page and location pages only — other inner pages keep
				// AIOSEO's graphs intact.
				if ( ! empty( $remove_graphs ) ) {
					add_filter(
						'aioseo_schema_graphs',
						function ( $graphs ) use ( $remove_graphs, $debug ) {
							if ( $debug ) {
								$this->debug_log( 'aioseo_schema_graphs filter called' );
								$this->debug_log( 'Graphs BEFORE filter: ' . wp_json_encode( $graphs ) );
							}

							if ( ! is_array( $graphs ) ) {
								return $graphs;
							}

							$filtered = array_filter(
								$graphs,
								function ( $graph ) use ( $remove_graphs, $debug ) {
									// Handle both string and array graph definitions.
									$graph_name = is_array( $graph ) ? ( $graph['type'] ?? $graph[0] ?? '' ) : $graph;

									foreach ( $remove_graphs as $remove ) {
										if ( stripos( $graph_name, $remove ) !== false ) {
											if ( $debug ) {
												$this->debug_log( "Removing graph: {$graph_name}" );
											}
											return false;
										}
									}
									return true;
								}
							);

							if ( $debug ) {
								$this->debug_log( 'Graphs AFTER filter: ' . wp_json_encode( array_values( $filtered ) ) );
							}

							return array_values( $filtered );
						},
						1,
						1
					);
				}

				// METHOD 2: Filter the final schema output (belt and suspenders).
				add_filter(
					'aioseo_schema_output',
					function ( $schema ) use ( $remove_types, $filter_faq, $front, $debug ) {
						if ( $debug ) {
							$this->debug_log( 'aioseo_schema_output filter called (priority 1)' );
							$this->debug_log( 'Schema type: ' . gettype( $schema ) );
							if ( is_array( $schema ) ) {
								$this->debug_log( 'Schema structure: ' . ( isset( $schema['@graph'] ) ? '@graph format' : ( isset( $schema[0] ) ? 'plain array' : 'single object' ) ) );
								$this->debug_log( 'Schema BEFORE filter: ' . wp_json_encode( $schema, JSON_PRETTY_PRINT ) );
							}
						}

						$filtered = $this->filter_schema( $schema, $remove_types, $filter_faq, $front ? $this->own_front_page_graph() : array() );

						if ( $debug ) {
							$this->debug_log( 'Schema AFTER filter: ' . wp_json_encode( $filtered, JSON_PRETTY_PRINT ) );
						}

						return $filtered;
					},
					1,
					1
				);

				// METHOD 3: Also hook at priority 999 in case something re-adds schema later.
				add_filter(
					'aioseo_schema_output',
					function ( $schema ) use ( $remove_types, $filter_faq, $front, $debug ) {
						if ( $debug ) {
							$this->debug_log( 'aioseo_schema_output filter called (priority 999 - late check)' );
						}
						$schema = $this->filter_schema( $schema, $remove_types, $filter_faq, $front ? $this->own_front_page_graph() : array() );
						return $front ? $this->repair_suppressed_org_references( $schema ) : $schema;
					},
					999,
					1
				);
			}

			// Filter Rank Math schema.
			if ( isset( $this->detected_plugins['rankmath'] ) ) {
				if ( $debug ) {
					$this->debug_log( 'Setting up Rank Math filters...' );
				}

				// $remove_types already carries the full owned set (see
				// owned_schema_types); alias kept for the closure below.
				$owned_types = $remove_types;

				// Rank Math uses rank_math/json_ld for all schema output
				// Data structure uses keyed associative array: publisher, WebSite, WebPage, etc.
				// Priority 99 ensures Rank Math has populated the data before we filter it.
				add_filter(
					'rank_math/json_ld',
					function ( $data, $jsonld = null ) use ( $owned_types, $front, $filter_faq, $debug ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
						// Defensive: another plugin filtering this hook earlier could return a non-array.
						// AIOSEO Pro hit this exact failure mode on PHP 8.x.
						if ( ! is_array( $data ) ) {
							return $data;
						}

						if ( $debug ) {
							$this->debug_log( 'rank_math/json_ld filter called' );
							$this->debug_log( 'Data keys BEFORE: ' . implode( ', ', array_keys( $data ) ) );
						}

						// Front page only: remove the site-wide node (Rank Math keys
						// it 'publisher', typed Organization or the Local SEO
						// business type), WebSite, AND any other entity Entity
						// Schema owns by @type (the companion 'place'; a location
						// post's node under its schema-<meta_id> key). Then clean
						// orphaned refs. Inner pages must keep all of these.
						if ( $front ) {
							$data = Entisc_Conflict_Filter::filter_rank_math( $data, $owned_types, $this->own_front_page_graph() );
						}

						// Entity Schema owns the FAQPage wherever it has FAQ data.
						if ( $filter_faq ) {
							$data = Entisc_Conflict_Filter::remove_faq_nodes( $data );
						}

						if ( $debug ) {
							$this->debug_log( 'Data keys AFTER: ' . implode( ', ', array_keys( (array) $data ) ) );
						}

						return $data;
					},
					99,
					2
				);

				// Location page: Rank Math Pro adds the location post's node,
				// its companion `place` and a slim publisher at priority 100
				// (Frontend::add_location_schema), so the business-location
				// removal must run after that. The priority-99 callback above
				// is left as is for the front page and FAQ pages.
				if ( $location_page ) {
					$location_types = $remove_types;
					add_filter(
						'rank_math/json_ld',
						function ( $data, $jsonld = null ) use ( $location_types, $debug ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
							if ( ! is_array( $data ) ) {
								return $data;
							}
							$data = Entisc_Conflict_Filter::filter_rank_math_location( $data, $location_types );
							if ( $debug ) {
								$this->debug_log( 'rank_math/json_ld location-page filter: keys AFTER: ' . implode( ', ', array_keys( $data ) ) );
							}
							return $data;
						},
						101,
						2
					);
				}
			}

			// Filter Yoast schema.
			if ( isset( $this->detected_plugins['yoast'] ) ) {
				if ( $debug ) {
					$this->debug_log( 'Setting up Yoast filters...' );
				}

				// METHODS 1 & 2 suppress Yoast's Organization generation entirely
				// — front page only; inner pages must keep it. The WebSite piece
				// is kept everywhere (site-name signal, not a business entity);
				// its publisher is pointed at Entity Schema's Organization by the
				// reference repair in METHOD 3.
				if ( $front ) {
					// METHOD 1: Disable the Organization piece entirely.
					// This filter prevents the piece from being generated at all.
					add_filter(
						'wpseo_schema_needs_organization',
						function ( $needs ) use ( $debug ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
							if ( $debug ) {
								$this->debug_log( 'wpseo_schema_needs_organization: returning false' );
							}
							return false;
						},
						1,
						1
					);

					// METHOD 2: Filter graph pieces before they're built.
					add_filter(
						'wpseo_schema_graph_pieces',
						function ( $pieces, $context ) use ( $debug ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
							if ( ! is_array( $pieces ) ) {
								return $pieces;
							}

							if ( $debug ) {
								$this->debug_log( 'wpseo_schema_graph_pieces filter called' );
								$piece_types = array_map(
									function ( $piece ) {
										return get_class( $piece );
									},
									$pieces
								);
								$this->debug_log( 'Pieces BEFORE: ' . implode( ', ', $piece_types ) );
							}

							// Filter out the Organization piece (the WebSite piece stays).
							$filtered_pieces = array_filter(
								$pieces,
								function ( $piece ) use ( $debug ) {
									$class_name = get_class( $piece );

									// Check for Organization in the class name.
									if ( stripos( $class_name, 'Organization' ) !== false ) {
										if ( $debug ) {
											$this->debug_log( "Removing Yoast piece: {$class_name}" );
										}
										return false;
									}
									return true;
								}
							);

							if ( $debug ) {
								$remaining = array_map(
									function ( $piece ) {
										return get_class( $piece );
									},
									$filtered_pieces
								);
								$this->debug_log( 'Pieces AFTER: ' . implode( ', ', $remaining ) );
							}

							return array_values( $filtered_pieces );
						},
						1,
						2
					);
				}

				// METHOD 3: Filter the final @graph output (belt and suspenders).
				add_filter(
					'wpseo_schema_graph',
					function ( $graph ) use ( $remove_types, $filter_faq, $front, $debug ) {
						if ( ! is_array( $graph ) ) {
							return $graph;
						}

						if ( $debug ) {
							$this->debug_log( 'wpseo_schema_graph filter called' );
							$this->debug_log( 'Graph items: ' . count( $graph ) );
							$this->debug_log( 'Schema BEFORE: ' . wp_json_encode( $graph ) );
						}

						// Filter out removed schema types ($remove_types is empty on
						// inner pages, so only FAQPage can go there) and repair the
						// references to removed nodes the same way as for AIOSEO: on
						// the front page a reference is kept when Entity Schema emits
						// that @id, remapped to its node of the same type, otherwise
						// dropped. Inner pages keep Organization/WebSite, so nothing
						// is orphaned there.
						$filtered = $this->filter_schema_graph( $graph, $remove_types, $filter_faq, $front ? $this->own_front_page_graph() : array() );

						// filter_schema_graph passes through non-array inputs; bail if we got one.
						if ( ! is_array( $filtered ) ) {
							return $filtered;
						}

						if ( $front ) {
							$filtered = $this->repair_suppressed_org_references( $filtered );
						}

						if ( $debug ) {
							$this->debug_log( 'Schema AFTER: ' . wp_json_encode( $filtered ) );
						}
						return $filtered;
					},
					1,
					1
				);

				// METHOD 4: Filter individual pieces if they somehow still get
				// through. Front page only, like methods 1 & 2.
				if ( $front ) {
					add_filter(
						'wpseo_schema_organization',
						function ( $data ) use ( $debug ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
							// Yoast runs this per-@type filter on its Person-mode
							// site entity too (typed ["Person","Organization"]).
							// That is the person, not the business: keep it, or
							// Yoast's publisher/about references dangle.
							if ( Entisc_Conflict_Filter::is_person_entity( $data ) ) {
								return $data;
							}
							if ( $debug ) {
								$this->debug_log( 'wpseo_schema_organization: returning empty array' );
							}
							return array(); // Return empty to prevent output.
						},
						1,
						1
					);
				}
			}

			if ( $debug ) {
				$this->debug_log( '=== CONFLICT FILTERS SETUP COMPLETE ===' );
			}
		}

		/**
		 * Filter schema array (handles AIOSEO/Rank Math format).
		 *
		 * @param array $schema       The schema data to filter.
		 * @param array $remove_types Schema types to remove.
		 * @param bool  $filter_faq   Whether to filter FAQPage schema.
		 * @param array $own_graph    Entity Schema's own nodes on the page, for
		 *                            repairing references to removed nodes.
		 * @return array Filtered schema data.
		 */
		private function filter_schema( $schema, $remove_types, $filter_faq = false, $own_graph = array() ) {
			if ( empty( $schema ) ) {
				return $schema;
			}

			$debug = defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG;

			// Handle plain array (AIOSEO format - array of schema objects).
			if ( is_array( $schema ) && isset( $schema[0] ) && is_array( $schema[0] ) ) {
				if ( $debug ) {
					$this->debug_log( 'Detected plain array format (AIOSEO style) with ' . count( $schema ) . ' items' );
				}
				$filtered = $this->filter_schema_graph( $schema, $remove_types, $filter_faq, $own_graph );
				// Return filtered array even if empty - don't return null.
				return $filtered;
			}

			// Handle @graph structure (Yoast/some AIOSEO formats).
			if ( isset( $schema['@graph'] ) && is_array( $schema['@graph'] ) ) {
				if ( $debug ) {
					$this->debug_log( 'Detected @graph format with ' . count( $schema['@graph'] ) . ' items' );
				}
				$schema['@graph'] = $this->filter_schema_graph( $schema['@graph'], $remove_types, $filter_faq, $own_graph );

				// If @graph is empty after filtering, check if there are other valuable properties.
				if ( empty( $schema['@graph'] ) ) {
					$other_keys = array_diff( array_keys( $schema ), array( '@context', '@graph' ) );
					if ( empty( $other_keys ) ) {
						return array();
					}
				}

				return $schema;
			}

			// Handle single object - if it should be removed, return empty array.
			if ( isset( $schema['@type'] ) ) {
				$types = is_array( $schema['@type'] ) ? $schema['@type'] : array( $schema['@type'] );

				if ( $debug ) {
					$this->debug_log( 'Detected single object with @type: ' . implode( ', ', $types ) );
				}

				// Never filter a Person-typed node: an SEO plugin's site entity
				// in Person mode is the person, not the business.
				if ( in_array( 'Person', $types, true ) ) {
					return $schema;
				}

				// Filter FAQPage if Entity Schema has FAQs on this page.
				if ( $filter_faq && in_array( 'FAQPage', $types, true ) ) {
					if ( $debug ) {
						$this->debug_log( 'Filtering out FAQPage (Entity Schema has FAQs)' );
					}
					return array();
				}

				// Check if any of the types should be removed (including subtypes).
				foreach ( $types as $type ) {
					if ( $this->should_filter_type( $type, $remove_types ) ) {
						if ( $debug ) {
							$this->debug_log( 'Filtering out type: ' . $type );
						}
						return array();
					}
				}
			}

			return $schema;
		}

		/**
		 * The full set of schema @types Entity Schema owns when conflict
		 * management is on: the base conflict list, every business type the
		 * dropdown offers (so another plugin's LocalBusiness output is caught
		 * whatever subtype it uses), and bare 'Place' — Rank Math's Local SEO
		 * emits the business location as a companion `Place` node (#place)
		 * keyed separately from its LocalBusiness entity, which otherwise
		 * survives type-based sweeps as an orphaned duplicate. Top-level Place
		 * nodes in an SEO plugin's business graph are exactly that location
		 * pattern; nested location objects are untouched (filtering only
		 * removes whole graph entries).
		 *
		 * WebSite is deliberately NOT owned: it is a site-name signal, not a
		 * business entity, and Entity Schema emits none of its own, so the SEO
		 * plugin's WebSite stays on the homepage. Its publisher reference is
		 * pointed at Entity Schema's Organization by the reference repair.
		 *
		 * Used by ALL three plugin paths (AIOSEO, Rank Math, Yoast) so their
		 * coverage can't drift apart again.
		 *
		 * @return string[] Owned @type values.
		 */
		private function owned_schema_types() {
			$remove_types = array(
				'Organization',
				'LocalBusiness',
				'Hotel',
				'Corporation',
				'EducationalOrganization',
				'GovernmentOrganization',
				'SportsOrganization',
			);

			// Business types Rank Math offers that the ES dropdown historically
			// did not (RM's choices_business_types list is a superset). The RM
			// sweep is type-based for nodes not keyed 'publisher' (e.g. RM Pro
			// location-CPT pages emit the bare selected type), so these must be
			// owned too or an RM site typed with one of them leaks its node.
			// DietNutrition/Emergency/Geriatric now ALSO exist in the Pro
			// Healthcare optgroup; they stay listed here because the free-build
			// catalog lacks that optgroup and the merge below dedupes anyway.
			$rank_math_only_types = array(
				'AdultEntertainment',
				'Airline',
				'Consortium',
				'DanceGroup',
				'DiagnosticLab',
				'DietNutrition',
				'Emergency',
				'FireStation',
				'FundingAgency',
				'FundingScheme',
				'Geriatric',
				'LibrarySystem',
				'MensClothingStore',
				'MovieRentalStore',
				'MusicGroup',
				'NewsMediaOrganization',
				'OnlineBusiness',
				'OnlineStore',
				'PerformingGroup',
				'PoliceStation',
				'PostOffice',
				'Project',
				'ResearchProject',
				'SportsTeam',
				'TheaterGroup',
				'WorkersUnion',
			);

			return array_values(
				array_unique(
					array_merge(
						$remove_types,
						Entisc_Admin_UI::all_business_type_values(),
						$rank_math_only_types,
						array( 'Place' )
					)
				)
			);
		}

		/**
		 * The removal set for a page where Entity Schema publishes a location:
		 * business-location types only. LocalBusiness, every LocalBusiness
		 * subtype the dropdown offers (including the Healthcare group), and
		 * Place (Rank Math's companion location node). Never Organization or
		 * WebSite — those stay on inner pages.
		 *
		 * @return string[] @type values.
		 */
		private function location_schema_types() {
			return array_values(
				array_unique(
					array_merge(
						array( 'LocalBusiness', 'Place' ),
						Entisc_Admin_UI::location_business_type_values()
					)
				)
			);
		}

		/**
		 * Whether Entity Schema publishes a location node on the current
		 * singular page: a stored location designates this URL AND the active
		 * template actually renders it. This is the same decision
		 * output_schema() makes, so the conflict manager can never strip the
		 * other plugin's location markup from a page Entity Schema leaves
		 * without one (inactive entitlement, non-physical business, a location
		 * the template skips).
		 *
		 * Protected so a harness can stand in for the template path.
		 *
		 * @return bool
		 */
		protected function publishes_location_on_current_page() {
			// Cheap exits first: no designated location pages at all, then no
			// match for this URL.
			if ( ! is_singular() || empty( $this->get_location_routing_map() ) || empty( $this->get_locations_for_current_page() ) ) {
				return false;
			}
			$this->maybe_load_template();
			if ( ! $this->template ) {
				return false;
			}
			$loc_schema = $this->get_location_schema_for_current_page();
			return is_array( $loc_schema )
				&& ( ! empty( $loc_schema['@type'] ) || ! empty( $loc_schema['@graph'] ) );
		}

		/**
		 * Check if a type should be filtered (includes subtype checking).
		 *
		 * @param string $type         The schema type to check.
		 * @param array  $remove_types Schema types to remove.
		 * @return bool Whether the type should be filtered.
		 */
		private function should_filter_type( $type, $remove_types ) {
			// Direct match.
			if ( in_array( $type, $remove_types, true ) ) {
				return true;
			}

			// Organization subtypes: expanded only when Organization itself is
			// being removed (front page). Location pages remove LocalBusiness
			// without Organization, so these stay.
			$organization_subtypes = array(
				'Airline',
				'Consortium',
				'Corporation',
				'EducationalOrganization',
				'FundingScheme',
				'GovernmentOrganization',
				'LibrarySystem',
				'MedicalOrganization',
				'NGO',
				'NewsMediaOrganization',
				'PerformingGroup',
				'Project',
				'ResearchOrganization',
				'SportsOrganization',
				'WorkersUnion',
			);

			// LocalBusiness subtypes: expanded whenever LocalBusiness is being
			// removed (front page and location pages).
			$localbusiness_subtypes = array(
				'AnimalShelter',
				'ArchiveOrganization',
				'AutomotiveBusiness',
				'ChildCare',
				'Dentist',
				'DryCleaningOrLaundry',
				'EmergencyService',
				'EmploymentAgency',
				'EntertainmentBusiness',
				'FinancialService',
				'FoodEstablishment',
				'GovernmentOffice',
				'HealthAndBeautyBusiness',
				'HomeAndConstructionBusiness',
				'InternetCafe',
				'LegalService',
				'Library',
				'LodgingBusiness',
				'MedicalBusiness',
				'ProfessionalService',
				'RadioStation',
				'RealEstateAgent',
				'RecyclingCenter',
				'SelfStorage',
				'ShoppingCenter',
				'SportsActivityLocation',
				'Store',
				'TelevisionStation',
				'TouristInformationCenter',
				'TravelAgency',
				'Hotel',
				'Motel',
				'BedAndBreakfast',
				'Hostel',
				'Resort',
				// Medical subtypes.
				'Pharmacy',
				'Physician',
				'Hospital',
				'MedicalClinic',
				'Optician',
				'DiagnosticLab',
				'CovidTestingFacility',
				'VeterinaryCare',
				// Food establishments.
				'Restaurant',
				'BarOrPub',
				'Brewery',
				'CafeOrCoffeeShop',
				'Distillery',
				'FastFoodRestaurant',
				'IceCreamShop',
				'Winery',
			);

			if ( in_array( 'Organization', $remove_types, true ) && in_array( $type, $organization_subtypes, true ) ) {
				return true;
			}
			if ( in_array( 'LocalBusiness', $remove_types, true ) && in_array( $type, $localbusiness_subtypes, true ) ) {
				return true;
			}

			return false;
		}

		/**
		 * Filter @graph array.
		 *
		 * @param array $graph        The graph array to filter.
		 * @param array $remove_types Schema types to remove.
		 * @param bool  $filter_faq   Whether to filter FAQPage schema.
		 * @param array $own_graph    Entity Schema's own nodes on the page, for
		 *                            repairing references to removed nodes.
		 * @return array Filtered graph array.
		 */
		private function filter_schema_graph( $graph, $remove_types, $filter_faq = false, $own_graph = array() ) {
			if ( ! is_array( $graph ) ) {
				return $graph;
			}

			$debug = defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG;

			$filtered      = array();
			$removed_count = 0;

			foreach ( $graph as $item ) {
				if ( isset( $item['@type'] ) ) {
					$types = is_array( $item['@type'] ) ? $item['@type'] : array( $item['@type'] );

					// Never filter a Person-typed node: an SEO plugin's site
					// entity in Person mode (Yoast/AIOSEO/Rank Math) is the
					// person, not the business, and its references must keep
					// resolving.
					if ( in_array( 'Person', $types, true ) ) {
						$filtered[] = $item;
						continue;
					}

					// Filter FAQPage if Entity Schema has FAQs on this page.
					if ( $filter_faq && in_array( 'FAQPage', $types, true ) ) {
						if ( $debug ) {
							$this->debug_log( 'Removing FAQPage from graph (Entity Schema has FAQs)' );
						}
						++$removed_count;
						continue;
					}

					// Check if any of the types should be removed.
					$should_remove = false;
					foreach ( $types as $type ) {
						if ( $this->should_filter_type( $type, $remove_types ) ) {
							$should_remove = true;
							if ( $debug ) {
								$this->debug_log( 'Removing from graph: @type=' . $type );
							}
							break;
						}
					}

					if ( $should_remove ) {
						++$removed_count;
						continue;
					}
				}
				$filtered[] = $item;
			}

			if ( $debug && $removed_count > 0 ) {
				$this->debug_log( "Removed {$removed_count} items from schema graph. Remaining: " . count( $filtered ) );
			}

			// Repair references to the removed nodes (e.g. a WebPage `isPartOf`
			// pointing at the removed WebSite) so no @id dangles: pointed at
			// Entity Schema's own node of the same @id/type when $own_graph
			// has one (front page), otherwise dropped.
			$filtered = array_values( $filtered );
			if ( $removed_count > 0 ) {
				$removed = array();
				foreach ( $graph as $item ) {
					if ( is_array( $item ) && ! empty( $item['@id'] ) && is_string( $item['@id'] ) && ! in_array( $item, $filtered, true ) ) {
						$removed[] = array(
							'@id'   => $item['@id'],
							'@type' => $item['@type'] ?? '',
						);
					}
				}
				$filtered = Entisc_Conflict_Filter::remove_dangling_references(
					$filtered,
					array_column( $removed, '@id' ),
					Entisc_Conflict_Filter::reference_map( $removed, $own_graph )
				);
			}

			return $filtered;
		}

		/**
		 * Load template only when needed (lazy loading for performance).
		 *
		 * @since 1.0.4
		 */
		private function maybe_load_template() {
			// Only load if not already loaded.
			if ( null !== $this->template ) {
				return;
			}

			// Only load on pages that need schema output or admin pages.
			if ( ! is_admin() && ! is_front_page() && ! is_singular() ) {
				return;
			}

			$this->load_template();
		}

		/**
		 * Load active template based on business type configuration.
		 *
		 * @return void
		 */
		private function load_template() {
			// Always load Universal template.
			$universal_path = ENTISC_PLUGIN_DIR . 'templates/class-entisc-universal-template.php';
			if ( file_exists( $universal_path ) ) {
				require_once $universal_path;
			} else {
				add_action(
					'admin_notices',
					function () {
						echo '<div class="notice notice-error"><p>';
						echo '<strong>' . esc_html__( 'Entity Schema Error:', 'entity-schema' ) . '</strong> ';
						echo esc_html__( 'Universal template file is missing. Please reinstall the plugin.', 'entity-schema' );
						echo '</p></div>';
					}
				);
				return;
			}

			// Default: Instantiate Universal template.
			if ( class_exists( 'Entisc_Universal_Template' ) ) {
				$this->template = new Entisc_Universal_Template();
			} else {
				add_action(
					'admin_notices',
					function () {
						echo '<div class="notice notice-error"><p>';
						echo '<strong>' . esc_html__( 'Entity Schema Error:', 'entity-schema' ) . '</strong> ';
						echo esc_html__( 'Template class not available. Please reinstall the plugin.', 'entity-schema' );
						echo '</p></div>';
					}
				);
			}
		}

		/**
		 * Add admin menu.
		 *
		 * @since 1.0.0
		 */
		public function add_admin_menu() {
			add_menu_page(
				__( 'Entity Schema', 'entity-schema' ),
				__( 'Entity Schema', 'entity-schema' ),
				'manage_options',
				'entity-schema',
				array( $this, 'render_admin_page' ),
				'dashicons-networking',
				30
			);

			// Add submenu pages.
			add_submenu_page(
				'entity-schema',
				__( 'Settings', 'entity-schema' ),
				__( 'Settings', 'entity-schema' ),
				'manage_options',
				'entity-schema',
				array( $this, 'render_admin_page' )
			);

			add_submenu_page(
				'entity-schema',
				__( 'Tools', 'entity-schema' ),
				__( 'Tools', 'entity-schema' ),
				'manage_options',
				'entity-schema-tools',
				array( $this, 'render_conflicts_page' )
			);
		}

		/**
		 * Redirect the legacy "entity-schema-conflicts" page slug to the renamed
		 * "entity-schema-tools" page so existing bookmarks keep working.
		 */
		public function redirect_legacy_tools_slug() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation redirect, no state change.
			if ( isset( $_GET['page'] ) && 'entity-schema-conflicts' === sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
				wp_safe_redirect( admin_url( 'admin.php?page=entity-schema-tools' ) );
				exit;
			}
		}

		/**
		 * Handle the "Reset to Defaults" POST action from the Tools page.
		 * Verifies capability and nonce, resets settings, then redirects back.
		 */
		public function handle_reset_settings() {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You do not have permission to perform this action.', 'entity-schema' ) );
			}
			check_admin_referer( 'entisc_reset_settings', 'entisc_reset_nonce' );

			$this->reset_to_defaults();

			wp_safe_redirect( add_query_arg( 'entisc_reset', 'success', admin_url( 'admin.php?page=entity-schema-tools' ) ) );
			exit;
		}

		/**
		 * Reset all Entity Schema settings to plugin defaults.
		 *
		 * Deletes the plugin's option rows and clears every schema cache, then
		 * re-initializes the general settings with defaults so the plugin stays
		 * active and functional. Does NOT remove the full data footprint — page
		 * FAQ content is preserved (that removal is "Delete All Data" on uninstall).
		 */
		private function reset_to_defaults() {
			// Clear cached schema output (homepage, offering, location).
			$this->invalidate_schema_cache();

			// Clear FAQ schema transients.
			global $wpdb;
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bulk transient deletion.
			$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_entisc_faq_schema_%'" );
			$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_entisc_faq_schema_%'" );
			// phpcs:enable

			// Delete the plugin's option rows.
			delete_option( $this->option_name );
			delete_option( $this->schema_option );
			delete_option( 'entisc_welcome_dismissed' );

			// Drop the in-request settings cache so later reads see defaults.
			$this->settings_cache = null;

			// Re-initialize general settings with defaults (plugin remains functional).
			update_option( $this->option_name, Entisc_Settings::defaults(), false );
		}

		/**
		 * Register settings.
		 */
		public function register_settings() {
			register_setting(
				'entisc_settings_group',
				$this->option_name,
				array(
					'sanitize_callback' => array( $this, 'sanitize_settings' ),
				)
			);
			register_setting(
				'entisc_schema_group',
				$this->schema_option,
				array(
					'type'              => 'array',
					'sanitize_callback' => array( $this, 'sanitize_schema_data' ),
				)
			);

			// Force no autoload for our options (performance optimization).
			add_filter( 'pre_update_option_' . $this->option_name, array( $this, 'set_autoload_false' ), 10, 2 );
			add_filter( 'pre_update_option_' . $this->schema_option, array( $this, 'set_autoload_false' ), 10, 2 );
		}

		/**
		 * Disable autoload when options are updated.
		 * Called via pre_update_option filter.
		 *
		 * @since 1.0.4
		 * @param mixed $value The new option value.
		 * @param mixed $old_value The old option value.
		 * @return mixed The option value (unchanged).
		 */
		public function set_autoload_false( $value, $old_value ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
			// Force autoload to false by deleting and re-adding
			// This is called before update_option, so we modify the autoload setting.
			global $wpdb;

			// Get the current filter to determine which option we're updating.
			$current_filter = current_filter();
			if ( strpos( $current_filter, $this->option_name ) !== false ) {
				$option_name = $this->option_name;
			} elseif ( strpos( $current_filter, $this->schema_option ) !== false ) {
				$option_name = $this->schema_option;
			} else {
				return $value;
			}

			// Update autoload setting in database directly.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Modifying autoload flag which has no WordPress API
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->options} SET autoload = 'no' WHERE option_name = %s",
					$option_name
				)
			);

			// Invalidate the options cache after direct DB modification.
			wp_cache_delete( $option_name, 'options' );
			wp_cache_delete( 'alloptions', 'options' );

			return $value;
		}

		/**
		 * Sanitize settings.
		 *
		 * @param array $input The raw settings input.
		 * @return array Sanitized settings.
		 */
		public function sanitize_settings( $input ) {
			// Delegate to the tested sanitizer. Checkbox toggles (conflict
			// management, delete-on-uninstall) are always persisted as explicit
			// booleans so an unchecked (off) toggle is respected instead of being
			// omitted and defaulted back on. See Entisc_Settings::sanitize_general().
			return Entisc_Settings::sanitize_general( $input );
		}

		/**
		 * Count leaf-level input variables in $_POST.
		 *
		 * This is what PHP counts against max_input_vars: each scalar leaf of a
		 * (possibly nested) input variable, not the intermediate array
		 * containers. Note: count( $_POST, COUNT_RECURSIVE ) does NOT give this
		 * -- it includes every container at every depth and overcounts deeply
		 * nested data by hundreds, so it is unsafe for truncation detection.
		 *
		 * @return int Number of leaf input variables in the current POST.
		 */
		private function post_input_var_count() {
			if ( empty( $_POST ) || ! is_array( $_POST ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- counting only, not consuming.
				return 0;
			}

			$count = 0;
			$stack = array( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- counting only, not consuming.
			while ( $stack ) {
				$node = array_pop( $stack );
				foreach ( $node as $value ) {
					if ( is_array( $value ) ) {
						$stack[] = $value;
					} else {
						++$count;
					}
				}
			}

			return $count;
		}

		/**
		 * Layer 2 detection: did PHP truncate this POST at max_input_vars?
		 *
		 * Two complementary, false-positive-safe checks; either one blocks:
		 *
		 *  - Check A (count): leaf input-var count has reached max_input_vars.
		 *    A complete browser save is always below the limit (sending more is
		 *    what triggers truncation), so reaching it means data was dropped.
		 *
		 *  - Check B (structure): a location carries scalar data (name/street)
		 *    but its `hours` key is entirely absent -- the ragged fingerprint of
		 *    truncation cutting mid-record. A legitimate location always renders
		 *    its hours UI, so the key is present even when every day is marked
		 *    closed (the `closed` sub-keys remain); only truncation removes it.
		 *
		 * Guard is inert outside a real form POST (leaf count 0), so programmatic
		 * paths are unaffected.
		 *
		 * @param array $input Incoming schema data ($_POST['entisc_schema_data']).
		 * @return bool True if the payload is truncated and must not be saved.
		 */
		private function is_truncated_save( $input ) {
			// Truncation can only affect the settings FORM save, which submits the
			// schema as $_POST['entisc_schema_data'][...]. Programmatic saves -- the
			// JSON-LD importer's update_option(), and any other code path -- build
			// the array in PHP and never place it in $_POST, so they cannot be
			// truncated by max_input_vars. Skipping them avoids false positives on
			// imported/merged locations that legitimately omit keys like `hours`
			// (Check B's fingerprint). Under genuine truncation PHP drops only
			// TRAILING input vars, so this top-level key is always still present.
			if ( ! isset( $_POST['entisc_schema_data'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- presence check only; POST data is not consumed here.
				return false;
			}

			$max = (int) ini_get( 'max_input_vars' );
			if ( $max <= 0 ) {
				return false; // No limit configured (or unknown); nothing to detect.
			}

			$count = $this->post_input_var_count();
			if ( 0 === $count ) {
				return false; // Not an HTTP form POST; not a truncation scenario.
			}

			// Check A: input-variable count has hit the ceiling.
			$check_a = ( $count >= $max );

			// Check B: ragged last/boundary location (scalars present, hours gone).
			$check_b = false;
			if ( ! empty( $input['locations'] ) && is_array( $input['locations'] ) ) {
				foreach ( $input['locations'] as $loc ) {
					if ( ! is_array( $loc ) ) {
						continue;
					}
					$has_scalar = ! empty( $loc['name'] ) || ! empty( $loc['street'] ) || ! empty( $loc['street_address'] );
					if ( $has_scalar && ! array_key_exists( 'hours', $loc ) ) {
						$check_b = true;
						break;
					}
				}
			}

			if ( $check_a || $check_b ) {
				$location_count = ( ! empty( $input['locations'] ) && is_array( $input['locations'] ) ) ? count( $input['locations'] ) : 0;
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- intentional support-troubleshooting log.
				error_log(
					sprintf(
						'Entity Schema truncation guard: save blocked to prevent data loss. input_vars=%d, max_input_vars=%d, check_a(count)=%s, check_b(structure)=%s, locations_in_post=%d',
						$count,
						$max,
						$check_a ? 'true' : 'false',
						$check_b ? 'true' : 'false',
						$location_count
					)
				);
				return true;
			}

			return false;
		}

		/**
		 * Sanitize schema data.
		 * Delegates to template's validate_settings() method for proper validation.
		 *
		 * @since 1.0.1
		 * @param array $input The raw schema data input.
		 * @return array Sanitized schema data.
		 */
		public function sanitize_schema_data( $input ) {
			if ( ! is_array( $input ) ) {
				return array();
			}

			// LAYER 2: refuse to persist POST data that PHP silently truncated at
			// max_input_vars. Runs FIRST, before any processing -- a truncated
			// payload must never be validated, transformed, or saved. Preserve the
			// existing DB state (returning it is a no-op save) and flag a notice.
			if ( $this->is_truncated_save( $input ) ) {
				set_transient( 'entisc_truncation_warning', true, 30 );
				return get_option( $this->schema_option, array() );
			}

			// Check for template switching (business type change).
			$old_data          = get_option( $this->schema_option, array() );
			$old_business_type = $old_data['business_type'] ?? '';

			// Inactive entitlement: the fallback form cannot change a stored Pro
			// business type, so reactivation routes straight back to the Pro
			// template. Enforced here, not just in the form markup.
			if ( ! Entisc_Pro_State::is_active() && Entisc_Pro_State::is_pro_type( $old_business_type ) ) {
				$input['business_type'] = $old_business_type;
			}

			// What a save made while the entitlement is inactive must put back
			// (see Entisc_Pro_State::preserve_on_save()). Migrated first so the
			// carried-forward rows match the canonical stamp applied below.
			$dormant_data = is_array( $old_data ) ? Entisc_Schema_Migrator::migrate( $old_data ) : array();

			$new_business_type = $input['business_type'] ?? '';

			if ( ! empty( $old_business_type ) && ! empty( $new_business_type ) && $old_business_type !== $new_business_type ) {
				// Check if this triggers a template switch.
				$old_template = $this->get_template_for_business_type( $old_business_type );
				$new_template = $this->get_template_for_business_type( $new_business_type );

				if ( $old_template !== $new_template ) {
					// Canonical keys (2.7.0) made the old cross-template carry-forward
					// and alias maps redundant: every template reads and writes the
					// same spellings, and validate_settings() retains unknown keys
					// carried by the save (Session 1 §3).

					// Template is changing, set a transient to show notice.
					set_transient(
						'entisc_template_switched',
						array(
							'old'          => $old_business_type,
							'new'          => $new_business_type,
							'old_template' => $old_template,
							'new_template' => $new_template,
						),
						60
					);
				}
			}

			// Invalidate homepage schema cache when settings change (performance optimization).
			$this->invalidate_schema_cache();

			// Determine which template to use for validation
			// When switching templates, use the NEW template's validate_settings.
			$validation_template = $this->template;

			// On the options.php POST this property is unset: load_template() runs
			// only via maybe_load_template() on render/output hooks (admin page
			// render, wp_head, front page), none of which fire on this bare save
			// path. With it null AND the template class FILES never required, the
			// class_exists() gates below were false, so every save silently dropped
			// into the loose fallback sanitizer and bypassed all template-specific
			// validation — including the GBP allowlist/clean. load_template() here
			// require_once's the template files (and sets $this->template), so the
			// class_exists() resolution can actually find the class; then prefer the
			// SUBMITTED business type so a first-time/changed type validates with the
			// right template instead of the stored-type default.
			if ( ! $validation_template ) {
				$this->load_template();
				$validation_template = $this->template;

				$bt  = ! empty( $new_business_type ) ? $new_business_type : $old_business_type;
				$cls = $bt ? $this->get_template_for_business_type( $bt ) : '';
				if ( $cls && class_exists( $cls ) ) {
					$validation_template = new $cls();
				}
			}

			if ( ! empty( $new_business_type ) && ! empty( $old_business_type ) && $old_business_type !== $new_business_type ) {
				$new_template_class = $this->get_template_for_business_type( $new_business_type );

				// Try to instantiate the new template for validation.
				if ( class_exists( $new_template_class ) ) {
					$validation_template = new $new_template_class();
				}
			}

			// First-import-into-a-fresh-site fix. The two blocks above only re-resolve
			// the template when $this->template was null (options.php POST) or when the
			// OLD business type is non-empty (a type change). Neither fires for the
			// first import on a brand-new site: the stored business type is empty AND
			// admin_enqueue_scripts has already cached $this->template as Universal
			// (resolved for that then-empty type). Without this, a specialized import
			// (Healthcare/Casino/Nonprofit) is validated by the stale Universal
			// template, whose whitelist silently drops every specialized field
			// (logo, image, founded_year, specialties, ...). See
			// tests/test-sanitize-empty-old-type-routing.php.
			//
			// Resolve strictly from the SUBMITTED business type via the
			// business_type -> template registry (Entisc_Admin_UI allowlist; a class
			// name is NEVER taken from input), and override only toward a template the
			// registry EXPLICITLY claims as specialized. Unknown/custom types resolve
			// to Universal and keep the existing default handling (no silent switch).
			$submitted_business_type = ! empty( $new_business_type ) ? $new_business_type : $old_business_type;
			if ( '' !== (string) $submitted_business_type ) {
				$resolved_template_class = $this->get_template_for_business_type( $submitted_business_type );
				$current_template_class  = $validation_template ? get_class( $validation_template ) : '';

				if ( 'Entisc_Universal_Template' !== $resolved_template_class
					&& $resolved_template_class !== $current_template_class ) {
					if ( class_exists( $resolved_template_class ) ) {
						$validation_template = new $resolved_template_class();
					} else {
						// The registry resolved a specialized template that is not loaded
						// in this request. Do not validate with a mismatched template and
						// drop its fields silently — flag it for the site owner instead.
						$this->debug_log(
							sprintf(
								'sanitize_schema_data: business type "%s" maps to %s, but that class is not loaded; validating with %s. Specialized fields may be dropped.',
								$submitted_business_type,
								$resolved_template_class,
								'' !== $current_template_class ? $current_template_class : 'the fallback sanitizer'
							)
						);
					}
				}
			}

			// If we have a template with validation, use it.
			if ( $validation_template && method_exists( $validation_template, 'validate_settings' ) ) {
				$validated = $validation_template->validate_settings( $input );
				$validated = Entisc_Pro_State::preserve_on_save(
					$validated,
					$dormant_data,
					method_exists( $validation_template, 'get_managed_keys' ) ? $validation_template->get_managed_keys() : array()
				);
				$validated = $this->carry_forward_unrendered_keys(
					$validated,
					$dormant_data,
					$input,
					$this->posting_form_keys( $old_business_type, $validation_template )
				);
				if ( is_array( $validated ) ) {
					// A save from a current form is canonical by construction
					// (Phase 0 Session 2). Stamping here also survives the
					// whitelist rebuild that used to destroy the old stamp.
					$validated['_schema_version'] = Entisc_Schema_Migrator::TARGET_VERSION;
				}
				return $validated;
			}

			// Fallback: basic sanitization for common fields.
			$sanitized = array();

			// Business type.
			if ( isset( $input['business_type'] ) ) {
				$sanitized['business_type'] = sanitize_text_field( $input['business_type'] );
			}

			// Text fields.
			$text_fields = array( 'business_name', 'legal_name', 'custom_business_type' );
			foreach ( $text_fields as $field ) {
				if ( isset( $input[ $field ] ) ) {
					$sanitized[ $field ] = sanitize_text_field( $input[ $field ] );
				}
			}

			// Textarea fields.
			$textarea_fields = array( 'description', 'mission' );
			foreach ( $textarea_fields as $field ) {
				if ( isset( $input[ $field ] ) ) {
					$sanitized[ $field ] = sanitize_textarea_field( $input[ $field ] );
				}
			}

			// URL fields.
			$url_fields = array( 'url', 'logo', 'image', 'facebook', 'instagram', 'twitter', 'linkedin', 'youtube' );
			foreach ( $url_fields as $field ) {
				if ( isset( $input[ $field ] ) ) {
					$sanitized[ $field ] = esc_url_raw( $input[ $field ] );
				}
			}

			// Email.
			if ( isset( $input['email'] ) ) {
				$sanitized['email'] = sanitize_email( $input['email'] );
			}

			// Phone (allow international formats).
			if ( isset( $input['phone'] ) ) {
				$sanitized['phone'] = sanitize_text_field( $input['phone'] );
			}

			// Numeric fields.
			$numeric_fields = array( 'rating_value', 'review_count', 'founded_year' );
			foreach ( $numeric_fields as $field ) {
				if ( isset( $input[ $field ] ) ) {
					$sanitized[ $field ] = sanitize_text_field( $input[ $field ] );
				}
			}

			// Boolean fields.
			$boolean_fields = array(
				'has_hotel',
				'has_golf',
				'has_restaurant',
				'has_pharmacy',
				'has_convenience_store',
				'has_gas_station',
				'accepts_donations',
				'is_501c3',
				'has_parent',
				'temporarily_closed',
			);
			foreach ( $boolean_fields as $field ) {
				if ( isset( $input[ $field ] ) ) {
					$sanitized[ $field ] = (bool) $input[ $field ];
				}
			}

			if ( isset( $input['locations'] ) && is_array( $input['locations'] ) ) {
				$sanitized['locations'] = $this->sanitize_nested_array( $input['locations'] );
			}

			// Pass through any remaining fields (template-specific)
			// Templates should have their own validate_settings() for comprehensive validation.
			foreach ( $input as $key => $value ) {
				if ( ! isset( $sanitized[ $key ] ) ) {
					if ( is_array( $value ) ) {
						$sanitized[ $key ] = $this->sanitize_nested_array( $value );
					} else {
						$sanitized[ $key ] = sanitize_text_field( $value );
					}
				}
			}

			$sanitized = Entisc_Pro_State::preserve_on_save( $sanitized, $dormant_data );

			if ( is_array( $sanitized ) ) {
				// A save from a current form is canonical by construction
				// (Phase 0 Session 2). Stamping here also survives the
				// whitelist rebuild that used to destroy the old stamp.
				$sanitized['_schema_version'] = Entisc_Schema_Migrator::TARGET_VERSION;
			}
			return $sanitized;
		}

		/**
		 * Recursively sanitize a nested array, applying appropriate sanitization per field.
		 *
		 * @since 2.0.1
		 * @param array $data The nested array to sanitize.
		 * @return array Sanitized array.
		 */
		private function sanitize_nested_array( $data ) {
			if ( ! is_array( $data ) ) {
				return sanitize_text_field( $data );
			}

			$url_keys      = array( 'url', 'website', 'logo_id_url', 'image_id_url', 'image_url', 'logo_url', 'map_url' );
			$email_keys    = array( 'email' );
			$int_keys      = array( 'logo_id', 'image_id', 'id' );
			$bool_keys     = array( 'enabled', 'active' );
			$textarea_keys = array( 'description', 'content' );

			$sanitized = array();
			foreach ( $data as $key => $value ) {
				if ( is_array( $value ) ) {
					$sanitized[ $key ] = $this->sanitize_nested_array( $value );
				} elseif ( in_array( $key, $url_keys, true ) ) {
					$sanitized[ $key ] = esc_url_raw( $value );
				} elseif ( in_array( $key, $email_keys, true ) ) {
					$sanitized[ $key ] = sanitize_email( $value );
				} elseif ( in_array( $key, $int_keys, true ) ) {
					$sanitized[ $key ] = absint( $value );
				} elseif ( in_array( $key, $bool_keys, true ) ) {
					$sanitized[ $key ] = (bool) $value;
				} elseif ( in_array( $key, $textarea_keys, true ) ) {
					$sanitized[ $key ] = sanitize_textarea_field( $value );
				} else {
					$sanitized[ $key ] = sanitize_text_field( $value );
				}
			}
			return $sanitized;
		}

		/**
		 * Get template class name for a given business type.
		 *
		 * @since 1.0.3
		 * @param string $business_type Business type.
		 * @return string Template class name.
		 */
		private function get_template_for_business_type( $business_type ) {
			// Routing is derived from the business-type dropdown optgroups
			// (Entisc_Admin_UI) so it can never drift from the options users see.
			// In the free build no specialized optgroups exist, so everything maps
			// to the Universal template.
			return Entisc_Admin_UI::template_class_for_business_type( $business_type );
		}

		/**
		 * Top-level keys rendered by the form that posted this save.
		 *
		 * The posting form is the one rendered BEFORE the save: the template
		 * routed from the stored business type. On a template switch that is
		 * the old template, not the one validating the POST. A template's
		 * managed keys (its default-settings keys) are a superset of what its
		 * form renders, asserted per template by the i18n/preservation tests,
		 * so they stand in for the rendered set.
		 *
		 * @param string $old_business_type   Business type stored before the save.
		 * @param object $validation_template Template validating the POST (fallback).
		 * @return string[]
		 */
		private function posting_form_keys( $old_business_type, $validation_template ) {
			$posting = $validation_template;
			if ( '' !== (string) $old_business_type ) {
				$class = $this->get_template_for_business_type( $old_business_type );
				if ( $class && class_exists( $class ) ) {
					$posting = new $class();
				}
			}
			return ( $posting && method_exists( $posting, 'get_managed_keys' ) ) ? $posting->get_managed_keys() : array();
		}

		/**
		 * Keep stored top-level keys the posting form did not render.
		 *
		 * A form can only act on what it shows. When the POST comes from a
		 * different template's form (a switch, or the first save after one),
		 * the validator rebuilds its own keys from a POST that never carried
		 * them and would store empties; the same whitelist rebuild drops keys
		 * belonging to a third template. Both are data loss without a user
		 * action, so the stored value wins for every key outside the posting
		 * form's rendered set that the request did not submit either (a
		 * submitted value, e.g. from an import, still wins — the DUNS rule).
		 *
		 * Keys the posting form renders keep the validator's result: an
		 * absent checkbox is "unchecked", a cleared field stays cleared, a
		 * removed row stays removed. The business type is the save's own
		 * decision. 'locations' is carried only as a whole key, for a form that
		 * renders no locations at all (Casino); fields inside a row are out of
		 * scope. Inactive-entitlement saves are owned wholesale by
		 * Entisc_Pro_State::preserve_on_save() and are not touched here.
		 *
		 * @param mixed    $validated Result of validate_settings() (+ preserve_on_save()).
		 * @param array    $stored    Currently stored (migrated) data.
		 * @param array    $input     Raw POST.
		 * @param string[] $form_keys Top-level keys the posting form renders.
		 * @return mixed
		 */
		private function carry_forward_unrendered_keys( $validated, $stored, $input, $form_keys ) {
			if ( ! Entisc_Pro_State::is_active() || ! is_array( $validated ) || ! is_array( $stored ) ) {
				return $validated;
			}
			$never = array( 'business_type', '_schema_version' );
			foreach ( $stored as $key => $value ) {
				if ( in_array( $key, $never, true ) || in_array( $key, $form_keys, true ) ) {
					continue;
				}
				if ( is_array( $input ) && array_key_exists( $key, $input ) ) {
					continue;
				}
				$validated[ $key ] = $value;
			}
			return $validated;
		}

		/**
		 * Invalidate schema output cache.
		 * Called when settings are saved to force schema regeneration.
		 *
		 * @since 1.0.4
		 */
		private function invalidate_schema_cache() {
			// Delete all schema cache variants (homepage + individual offerings).
			global $wpdb;
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bulk transient deletion for performance
			$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_entisc_homepage_schema_%'" );
			$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_entisc_homepage_schema_%'" );
			$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_entisc_offering_schema_%'" );
			$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_entisc_offering_schema_%'" );
			$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_entisc_location_schema_%'" );
			$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_entisc_location_schema_%'" );
			$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_entisc_team_schema_%'" );
			$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_entisc_team_schema_%'" );
			// phpcs:enable
		}

		/**
		 * Map of [ location index => page url ] for locations with their own page.
		 *
		 * @return array
		 */
		private function get_location_routing_map() {
			// Inactive entitlement: only the first location is output, so only
			// it may claim a page.
			$data = Entisc_Pro_State::output_view( get_option( $this->schema_option, array() ) );
			if ( isset( $data['has_physical_location'] ) && 'yes' !== $data['has_physical_location'] ) {
				return array();
			}
			$locations = ( is_array( $data ) && ! empty( $data['locations'] ) && is_array( $data['locations'] ) )
				? $data['locations']
				: array();
			return Entisc_Location_Router::build_routing_map( $locations, home_url() );
		}

		/**
		 * Location indexes whose designated page is the current request URL.
		 *
		 * @return int[]
		 */
		private function get_locations_for_current_page() {
			if ( ! is_singular() ) {
				return array();
			}
			global $wp;
			$current_url = trailingslashit( home_url( add_query_arg( array(), $wp->request ) ) );
			return Entisc_Location_Router::match_url( $this->get_location_routing_map(), $current_url );
		}

		/**
		 * The organization graph the active template renders on the front
		 * page, cached per stored settings + entitlement (the salt keeps cached
		 * output from outliving a license change in either direction). Shared
		 * by output_schema() and the conflict manager's reference repair so
		 * both see the same graph. Caller guarantees $this->template.
		 *
		 * @return array|null
		 */
		private function get_homepage_schema() {
			if ( ! $this->template ) {
				return null;
			}
			$cache_key = 'entisc_homepage_schema_' . md5( maybe_serialize( get_option( $this->schema_option, array() ) ) . Entisc_Pro_State::cache_salt() );
			$schema    = get_transient( $cache_key );

			// Treat any non-array cache hit as a miss (defensive: older
			// versions or corrupted caches may hold scalars/objects).
			if ( false === $schema || ! is_array( $schema ) ) {
				// ALL locations render on the home page, including those that also
				// have dedicated location pages — intentional duplication of the same
				// stored data so the home-page org graph never undercounts locations.
				$schema = $this->template->generate_schema();

				// Cache for 1 hour (invalidated on settings save).
				if ( ! empty( $schema ) && is_array( $schema ) ) {
					set_transient( $cache_key, $schema, HOUR_IN_SECONDS );
				}
			}

			return is_array( $schema ) ? $schema : null;
		}

		/**
		 * Entity Schema's own nodes on the front page, as a flat list, for the
		 * conflict manager's reference repair: a reference another plugin's
		 * surviving node held to a node the filter removed is pointed at the
		 * node here with the same @id or @type (see
		 * Entisc_Conflict_Filter::reference_map()). Empty when nothing renders.
		 * Protected so a harness can stand in for the template path.
		 *
		 * @return array List of nodes.
		 */
		protected function own_front_page_graph() {
			if ( ! is_front_page() ) {
				return array();
			}
			$this->maybe_load_template();
			$schema = $this->get_homepage_schema();
			if ( empty( $schema ) || ! is_array( $schema ) ) {
				return array();
			}
			if ( ! empty( $schema['@graph'] ) && is_array( $schema['@graph'] ) ) {
				return array_values( $schema['@graph'] );
			}
			return ! empty( $schema['@type'] ) ? array( $schema ) : array();
		}

		/**
		 * Whether Entity Schema renders a homepage entity on this request (the
		 * template produces a non-empty graph). The conflict manager suppresses
		 * another plugin's front-page Organization only when this is true, so
		 * suppression never happens without a replacement. Protected so a
		 * harness can stand in for a configured site.
		 *
		 * @return bool
		 */
		protected function renders_front_page_entity() {
			return array() !== $this->own_front_page_graph();
		}

		/**
		 * The @id of the business entity Entity Schema renders on the front page
		 * (#organization, or the template's own, such as Casino's #casino).
		 * Protected so a harness can stand in for the template; callers load
		 * the template first (own_front_page_graph() does).
		 *
		 * @return string Empty when no template is loaded.
		 */
		protected function business_entity_id() {
			return $this->template ? $this->template->business_entity_id() : '';
		}

		/**
		 * Front page, Yoast/AIOSEO: the sweep keeps the plugin from building its
		 * Organization at all, so the plugin's remaining references to it
		 * (WebSite publisher, WebPage about) are repointed at Entity Schema's
		 * entity when it has another @id, or dropped when nothing renders it.
		 * A no-op whenever the @id resolves (Entity Schema emits #organization).
		 *
		 * @param mixed $graph The plugin's final graph.
		 * @return mixed Repaired graph.
		 */
		private function repair_suppressed_org_references( $graph ) {
			// own_front_page_graph() loads the template; with no own graph there
			// is no entity to repoint at, so the references are only dropped.
			$own_graph = $this->own_front_page_graph();
			return Entisc_Conflict_Filter::repair_suppressed_references(
				$graph,
				array( trailingslashit( home_url() ) . '#organization' ),
				$own_graph,
				empty( $own_graph ) ? '' : $this->business_entity_id()
			);
		}

		/**
		 * The location schema the active template renders for the current
		 * singular page (cached per URL + entitlement), or null when the page
		 * is not a designated location page. Shared by output_schema() and the
		 * conflict manager's location-page check so both agree on whether a
		 * location is published here. Caller guarantees $this->template.
		 *
		 * @return array|null
		 */
		private function get_location_schema_for_current_page() {
			if ( ! is_singular() || ! $this->template || empty( $this->get_locations_for_current_page() ) ) {
				return null;
			}
			global $wp;
			$current_url = trailingslashit( home_url( add_query_arg( array(), $wp->request ) ) );
			$cache_key   = 'entisc_location_schema_' . md5( $current_url . Entisc_Pro_State::cache_salt() );
			$loc_schema  = get_transient( $cache_key );

			if ( false === $loc_schema || ! is_array( $loc_schema ) ) {
				$loc_schema = $this->template->generate_schema(
					array(
						'location_filter'      => $current_url,
						'include_organization' => false,
					)
				);
				if ( ! empty( $loc_schema ) && is_array( $loc_schema ) ) {
					set_transient( $cache_key, $loc_schema, HOUR_IN_SECONDS );
				}
			}

			return is_array( $loc_schema ) ? $loc_schema : null;
		}

		/**
		 * Whether the active template (the one loaded for the stored business
		 * type and the current plan) is the Universal template.
		 *
		 * @return bool
		 */
		private function is_universal_template_active() {
			return is_object( $this->template ) && 'Entisc_Universal_Template' === get_class( $this->template );
		}

		/**
		 * Get product/service matching current page URL.
		 *
		 * @since 1.0.5
		 * @return array|null The matching service data or null.
		 */
		private function get_current_page_offering() {
			if ( ! is_singular() ) {
				return null;
			}

			// Offerings belong to the Universal template: it is the only one
			// with a form to add, edit or remove them. Under any other active
			// template, offerings left in stored data from before a template
			// switch must not keep emitting markup nobody can see or manage.
			if ( ! $this->is_universal_template_active() ) {
				return null;
			}

			// Get current page URL.
			global $wp;
			$current_url = home_url( add_query_arg( array(), $wp->request ) );
			$current_url = trailingslashit( $current_url );

			// Get schema data.
			$data = get_option( $this->schema_option, array() );
			if ( empty( $data['services'] ) || ! is_array( $data['services'] ) ) {
				return null;
			}

			// Check each service/product for URL match.
			foreach ( $data['services'] as $service ) {
				if ( empty( $service['url'] ) ) {
					continue;
				}

				$service_url = trailingslashit( esc_url( $service['url'] ) );

				// Check if URLs match.
				if ( $current_url === $service_url || untrailingslashit( $current_url ) === untrailingslashit( $service_url ) ) {
					return $service;
				}
			}

			return null;
		}

		/**
		 * Generate standalone Product or Service schema for individual pages.
		 *
		 * @since 1.0.5
		 * @param array $offering The service/product data.
		 * @return array The schema.
		 */
		private function generate_offering_schema( $offering ) {
			if ( empty( $offering['name'] ) ) {
				return array();
			}

			// Determine type.
			$type = ( ! empty( $offering['type'] ) && 'product' === $offering['type'] ) ? 'Product' : 'Service';

			// Base schema.
			$schema = array(
				'@context' => 'https://schema.org',
				'@type'    => $type,
				'name'     => $offering['name'],
			);

			// Description.
			if ( ! empty( $offering['description'] ) ) {
				$schema['description'] = $offering['description'];
			}

			// URL.
			if ( ! empty( $offering['url'] ) ) {
				$schema['url'] = esc_url( $offering['url'] );
			}

			// Image - get from either image_url (direct URL) or image_id (attachment ID).
			$image_url = '';
			if ( ! empty( $offering['image_url'] ) ) {
				$image_url = esc_url( $offering['image_url'] );
			} elseif ( ! empty( $offering['image_id'] ) ) {
				$image_url = wp_get_attachment_image_url( $offering['image_id'], 'full' );
			}

			if ( $image_url ) {
				// Schema.org prefers image as an array.
				$schema['image'] = array( $image_url );
			}

			// Category.
			if ( ! empty( $offering['category'] ) ) {
				$schema['category'] = $offering['category'];
			}

			// Link to organization.
			$data = get_option( $this->schema_option, array() );
			if ( ! empty( $data['business_name'] ) ) {
				if ( 'Product' === $type ) {
					$schema['brand'] = array(
						'@type' => 'Organization',
						'name'  => $data['business_name'],
					);
				} else {
					$schema['provider'] = array(
						'@type' => 'Organization',
						'name'  => $data['business_name'],
					);
				}
			}

			// Add offers with price if available, in the site-wide currency
			// (same Offer node the homepage catalog nests in the item).
			$price_offer = Entisc_Base_Template::price_offer( $offering['price'] ?? '', $data );
			// Availability is never emitted: there is no field for it.
			if ( null !== $price_offer ) {
				$price_offer['url'] = ! empty( $offering['url'] ) ? esc_url( $offering['url'] ) : '';
				$schema['offers']   = $price_offer;
			}

			return $schema;
		}

		/**
		 * Enqueue admin scripts.
		 *
		 * @param string $hook The current admin page hook suffix.
		 */
		public function enqueue_admin_scripts( $hook ) {
			// Only load on this plugin's pages.
			if ( strpos( $hook, 'entity-schema' ) === false ) {
				return;
			}

			// Core WP media support.
			wp_enqueue_media();

			// Admin JS for media selection and previews.
			wp_enqueue_script(
				'entisc-admin-media',
				plugins_url( 'assets/js/entisc-admin-media.js', __FILE__ ),
				array( 'jquery' ),
				defined( 'ENTISC_VERSION' ) ? ENTISC_VERSION : '1.0.0',
				true
			);

			// Geo coordinates paste handler (auto-split "lat, lng" from Google Maps).
			wp_enqueue_script(
				'entisc-geo-paste',
				plugins_url( 'assets/js/entisc-geo-paste.js', __FILE__ ),
				array( 'jquery' ),
				defined( 'ENTISC_VERSION' ) ? ENTISC_VERSION : '1.0.0',
				true
			);

			// Enqueue admin stylesheet.
			wp_enqueue_style(
				'entisc-admin-styles',
				plugins_url( 'assets/css/admin.css', __FILE__ ),
				array(),
				defined( 'ENTISC_VERSION' ) ? ENTISC_VERSION : '2.2.0'
			);

			// Legacy inline CSS (kept for backwards compatibility with specific styles).
			wp_add_inline_style(
				'entisc-admin-styles',
				'
            .entisc-wrap {
                max-width: 1200px;
            }
            .entisc-header {
                background: #fff;
                padding: 20px;
                margin: 20px 0;
                border-radius: 4px;
                border: 1px solid #ccd0d4;
            }
            .entisc-header h1 {
                margin: 0 0 10px 0;
            }
            .entisc-section {
                background: #fff;
                border: 1px solid #ccd0d4;
                border-radius: 4px;
                padding: 20px;
                margin-bottom: 20px;
            }
            .entisc-section h2 {
                margin-top: 0;
                padding-bottom: 10px;
                border-bottom: 2px solid #2271b1;
            }
            .entisc-field {
                margin-bottom: 15px;
            }
            .entisc-field label {
                display: block;
                font-weight: 600;
                margin-bottom: 5px;
            }
            .entisc-field input[type="text"],
            .entisc-field input[type="url"],
            .entisc-field input[type="tel"],
            .entisc-field input[type="email"],
            .entisc-field input[type="number"],
            .entisc-field textarea,
            .entisc-field select {
                width: 100%;
                max-width: 600px;
            }
            .entisc-field textarea {
                height: 100px;
            }
            .entisc-field small {
                display: block;
                color: #646970;
                margin-top: 5px;
            }
            .entisc-template-selector {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 20px;
                margin: 20px 0;
            }
            .entisc-template-card {
                border: 2px solid #ddd;
                border-radius: 8px;
                padding: 20px;
                cursor: pointer;
                transition: all 0.3s;
                text-align: center;
            }
            .entisc-template-card:hover {
                border-color: #2271b1;
                box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            }
            .entisc-template-card.active {
                border-color: #2271b1;
                background: #f0f6fc;
            }
            .entisc-template-card input[type="radio"] {
                display: none;
            }
            .entisc-template-icon {
                font-size: 48px;
                margin-bottom: 15px;
            }
            .entisc-template-card h3 {
                margin: 10px 0;
            }
            .entisc-template-card p {
                color: #646970;
                font-size: 13px;
            }
            .entisc-badge-new {
                display: inline-block;
                background: #00a32a;
                color: white;
                padding: 2px 8px;
                border-radius: 3px;
                font-size: 11px;
                font-weight: 600;
                margin-top: 8px;
            }
            .entisc-button-row {
                display: flex;
                gap: 10px;
                align-items: center;
                margin-top: 20px;
            }
            .entisc-button-row .button {
                margin: 0 !important;
                height: 32px !important;
                line-height: 30px !important;
                padding: 0 12px !important;
                font-size: 13px !important;
            }
            .entisc-info-box {
                background: #e7f5fe;
                border-left: 4px solid #2271b1;
                padding: 15px;
                margin: 15px 0;
            }
            .entisc-warning-box {
                background: #fff3cd;
                border-left: 4px solid #ff9800;
                padding: 15px;
                margin: 15px 0;
            }
            .entisc-success-box {
                background: #d4edda;
                border-left: 4px solid #28a745;
                padding: 15px;
                margin: 15px 0;
            }
            .entisc-conflict-table {
                width: 100%;
                border-collapse: collapse;
                margin: 20px 0;
            }
            .entisc-conflict-table th,
            .entisc-conflict-table td {
                padding: 12px;
                text-align: left;
                border-bottom: 1px solid #ddd;
            }
            .entisc-conflict-table th {
                background: #f9f9f9;
                font-weight: 600;
            }
            .entisc-status-active {
                color: #46b450;
            }
            .entisc-status-filtered {
                color: #00a0d2;
            }
            .entisc-image-preview {
                margin-top: 10px;
            }
            .entisc-image-preview img {
                max-width: 200px;
                height: auto;
                border: 1px solid #ddd;
                border-radius: 4px;
            }
        '
			);
			// Additional styles specifically for media previews.
			wp_add_inline_style(
				'wp-admin',
				'
            .entisc-media-preview {
                margin-top: 10px;
            }
            .entisc-media-preview img {
                border: 1px solid #ccd0d4;
                border-radius: 4px;
                max-width: 150px;
                height: auto;
            }
            /* Location Manager Styles */
            .entisc-location-manager {
                margin: 20px 0;
            }
            .entisc-location-block {
                background: #f9f9f9;
                border: 1px solid #ddd;
                border-radius: 6px;
                margin-bottom: 15px;
                overflow: hidden;
            }
            .entisc-location-header {
                background: #fff;
                border-bottom: 1px solid #ddd;
                padding: 12px 15px;
                display: flex;
                justify-content: space-between;
                align-items: center;
                cursor: pointer;
            }
            .entisc-location-header h4 {
                margin: 0;
                font-size: 14px;
                display: flex;
                align-items: center;
                gap: 8px;
            }
            .entisc-location-actions {
                display: flex;
                gap: 5px;
            }
            .entisc-location-content {
                padding: 20px;
            }
            .entisc-location-content.collapsed {
                display: none;
            }
            .entisc-field-row {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 15px;
            }
            /* Hours UI Styles */
            .entisc-hours-section {
                margin: 20px 0;
            }
            .entisc-hours-row {
                display: flex;
                align-items: center;
                gap: 10px;
                margin-bottom: 10px;
            }
            .entisc-hours-row label:first-child {
                min-width: 100px;
                font-weight: 600;
            }
            .entisc-hours-row input[type="time"] {
                width: auto;
            }
            /* Service Area Styles */
            .entisc-service-area-section {
                margin: 20px 0;
                padding-top: 20px;
                border-top: 1px solid #ddd;
            }
            /* Social Profiles */
            .entisc-social-profiles .entisc-field label {
                display: flex;
                align-items: center;
                gap: 8px;
            }
            /* Checkbox Grid */
            .entisc-checkbox-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
                gap: 10px;
            }
            .entisc-checkbox-item {
                display: block;
                padding: 8px 12px;
                background: #f9f9f9;
                border: 1px solid #ddd;
                border-radius: 4px;
                cursor: pointer;
            }
            .entisc-checkbox-item:hover {
                background: #fff;
                border-color: #2271b1;
            }
            .entisc-checkbox-item input[type="checkbox"] {
                margin-right: 8px;
            }
            /* Responsive improvements */
            @media (max-width: 782px) {
                .entisc-field-row {
                    grid-template-columns: 1fr;
                }
                .entisc-template-selector {
                    grid-template-columns: 1fr;
                }
            }
            /* Error states */
            .entisc-field input.error,
            .entisc-field textarea.error,
            .entisc-field select.error {
                border-color: #dc3232;
            }
            /* Success states */
            .entisc-save-success {
                position: fixed;
                top: 32px;
                right: 20px;
                background: #00a32a;
                color: white;
                padding: 12px 20px;
                border-radius: 4px;
                box-shadow: 0 2px 8px rgba(0,0,0,0.2);
                z-index: 999999;
                animation: slideIn 0.3s ease-out;
            }
            @keyframes slideIn {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
            /* Loading states */
            .entisc-loading {
                opacity: 0.6;
                pointer-events: none;
            }
            /* V2.0 Welcome Box */
            .entisc-v2-welcome {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                padding: 30px;
                border-radius: 8px;
                margin: 20px 0;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            }
            .entisc-v2-welcome h2 {
                color: white;
                margin-top: 0;
                border: none;
            }
            .entisc-v2-welcome ul {
                list-style: none;
                padding: 0;
                margin: 20px 0;
            }
            .entisc-v2-welcome li {
                padding: 8px 0;
                padding-left: 30px;
                position: relative;
            }
            .entisc-v2-welcome li:before {
                content: "✓";
                position: absolute;
                left: 0;
                font-weight: bold;
                font-size: 18px;
            }
        '
			);

			// Add small admin scripts using wp_add_inline_script
			// Scroll restoration for settings page.
			wp_add_inline_script(
				'entisc-admin-media',
				'
            jQuery(document).ready(function($) {
                // Scroll restoration.
                $("input[type=\"submit\"]").click(function() {
                    localStorage.setItem("entisc_scroll_position", $(window).scrollTop());
                });
                var savedScrollPos = localStorage.getItem("entisc_scroll_position");
                if (savedScrollPos) {
                    $(window).scrollTop(savedScrollPos);
                    localStorage.removeItem("entisc_scroll_position");
                }
            });
        '
			);

			// Localize data for admin scripts.
			wp_localize_script(
				'entisc-admin-media',
				'entiscAdmin',
				array(
					'welcomeNonce' => wp_create_nonce( 'entisc_dismiss_welcome' ),
					'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
					'i18n'         => array(
						'changeImage'     => __( 'Change Image', 'entity-schema' ),
						'selectFromMedia' => __( 'Select from Media Library', 'entity-schema' ),
						'hoursCopied'     => __( 'Monday hours copied to all days!', 'entity-schema' ),
						'selectImage'     => __( 'Select Image', 'entity-schema' ),
						'useThisImage'    => __( 'Use this image', 'entity-schema' ),
					),
				)
			);

			// Welcome notice dismiss handler.
			wp_add_inline_script(
				'entisc-admin-media',
				'
            jQuery(document).ready(function($) {
                $("#entisc-welcome-notice").on("click", ".notice-dismiss", function() {
                    $.post(entiscAdmin.ajaxUrl, {
                        action: "entisc_dismiss_welcome_notice",
                        nonce: entiscAdmin.welcomeNonce
                    });
                });
            });
        '
			);
		}

		/**
		 * Warn that Pro features are inactive while a Pro configuration is
		 * stored. Shown on the Dashboard, the Plugins screen and the plugin's
		 * own screens. The stored configuration is untouched; it is simply not
		 * output until the entitlement is active again.
		 *
		 * @return void
		 */
		public function show_inactive_pro_notice() {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			$screen = get_current_screen();
			if ( ! $screen
				|| ( ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) && false === strpos( $screen->id, 'entity-schema' ) ) ) {
				return;
			}

			if ( ! Entisc_Pro_State::has_dormant_data( get_option( $this->schema_option, array() ) ) ) {
				return;
			}

			printf(
				'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s</p></div>',
				esc_html__( 'Entity Schema: Premium features are inactive.', 'entity-schema' ),
				esc_html__( 'Your site is currently outputting basic LocalBusiness schema for the first location only. Your saved settings — including your business type, additional locations, and premium-only fields — are preserved and will be restored when your license is active again.', 'entity-schema' )
			);
		}

		/**
		 * Show admin notices.
		 */
		public function show_admin_notices() {
			$screen = get_current_screen();
			if ( ! $screen || strpos( $screen->id, 'entity-schema' ) === false ) {
				return;
			}

			// Layer 2: a save was just blocked because PHP truncated the POST.
			if ( get_transient( 'entisc_truncation_warning' ) ) {
				delete_transient( 'entisc_truncation_warning' );
				printf(
					'<div class="notice notice-error"><p><strong>%1$s</strong> %2$s</p></div>',
					esc_html__( 'Entity Schema: Save blocked — data truncation detected.', 'entity-schema' ),
					esc_html(
						sprintf(
							/* translators: %d: max_input_vars value */
							__( 'Your server\'s PHP configuration (max_input_vars = %d) cannot handle the current number of locations. Your previous data has been preserved and no changes were saved. To resolve this, ask your hosting provider to increase the max_input_vars PHP setting, or reduce the number of locations.', 'entity-schema' ),
							(int) ini_get( 'max_input_vars' )
						)
					)
				);
			}

			// Show template switching notice.
			$template_switched = get_transient( 'entisc_template_switched' );
			if ( $template_switched ) {
				delete_transient( 'entisc_template_switched' );

				$template_names = array(
					'Entisc_Universal_Template' => __( 'Universal Schema Builder', 'entity-schema' ),
				);

				$old_name = $template_names[ $template_switched['old_template'] ] ?? $template_switched['old_template'];
				$new_name = $template_names[ $template_switched['new_template'] ] ?? $template_switched['new_template'];

				?>
			<div class="notice notice-warning is-dismissible">
				<p><?php esc_html_e( 'Template switched. Settings specific to your previous template are kept and will return if you switch back. Per-location details this template doesn\'t have will not be kept.', 'entity-schema' ); ?></p>
				<ul style="list-style-type: disc; margin-left: 20px;">
					<li>
						<?php
						/* translators: 1: old business type, 2: old template name */
						echo esc_html( sprintf( __( 'Previous: %1$s (%2$s)', 'entity-schema' ), $template_switched['old'], $old_name ) );
						?>
					</li>
					<li>
						<?php
						/* translators: 1: new business type, 2: new template name */
						echo esc_html( sprintf( __( 'Current: %1$s (%2$s)', 'entity-schema' ), $template_switched['new'], $new_name ) );
						?>
					</li>
				</ul>
			</div>
				<?php
			}

			// Show custom business type warning.
			$custom_type_warning = get_transient( 'entisc_custom_type_warning' );
			if ( $custom_type_warning ) {
				delete_transient( 'entisc_custom_type_warning' );
				?>
			<div class="notice notice-warning is-dismissible">
				<h3><?php esc_html_e( 'Custom Business Type', 'entity-schema' ); ?></h3>
				<p>
					<?php
					/* translators: %s: the custom business type value */
					echo '<strong>' . esc_html__( 'Warning:', 'entity-schema' ) . '</strong> ' . esc_html( sprintf( __( 'The custom business type "%s" may not be a valid Schema.org type.', 'entity-schema' ), $custom_type_warning ) );
					?>
				</p>
				<p><?php echo wp_kses_post( __( 'Please verify your custom type at <a href="https://schema.org/LocalBusiness" target="_blank">schema.org/LocalBusiness</a> to ensure it\'s recognized by search engines.', 'entity-schema' ) ); ?></p>
				<p><?php esc_html_e( 'If you\'re unsure, consider using one of the predefined business types from the dropdown instead.', 'entity-schema' ); ?></p>
			</div>
				<?php
			}

			$settings = $this->get_settings();

			// Show welcome notice (dismissible, shows once).
			$welcome_dismissed = get_option( 'entisc_welcome_dismissed', false );
			if ( ! $welcome_dismissed && 'toplevel_page_entity-schema' === $screen->id ) {
				?>
			<div class="notice is-dismissible" id="entisc-welcome-notice">
				<div style="background: #f0f6fc; padding: 15px; margin: 10px 0;">
					<h3 style="margin-top: 0; display: flex; align-items: center; gap: 8px;">
						<span>🎉</span>
						<span><?php esc_html_e( 'Welcome to Entity Schema!', 'entity-schema' ); ?></span>
					</h3>

					<p><strong><?php esc_html_e( 'Professional schema markup features:', 'entity-schema' ); ?></strong></p>

					<ul style="list-style-type: disc; margin-left: 20px;">
						<li><strong><?php esc_html_e( 'Universal Schema Builder', 'entity-schema' ); ?></strong> - 
						<?php
						printf(
						/* translators: %d: number of business types in the catalog */
							esc_html__( 'Flexible template supporting %d+ business types', 'entity-schema' ),
							(int) Entisc_Admin_UI::business_type_count()
						);
						?>
					</li>
						<li><strong><?php esc_html_e( 'FAQ Schema', 'entity-schema' ); ?></strong> - <?php esc_html_e( 'Drag-and-drop reordering with section headings', 'entity-schema' ); ?></li>
						<li><strong><?php esc_html_e( 'Conflict Management', 'entity-schema' ); ?></strong> - <?php esc_html_e( 'Works seamlessly with popular SEO plugins', 'entity-schema' ); ?></li>
						<li><strong><?php esc_html_e( 'Service Areas', 'entity-schema' ); ?></strong> - <?php esc_html_e( 'Define the cities, states, or regions you serve', 'entity-schema' ); ?></li>
					</ul>

					<p style="margin-bottom: 10px;">
						<a href="https://entityschema.com/quickstart/" class="button button-primary" target="_blank" rel="noopener"><?php esc_html_e( 'Get Started', 'entity-schema' ); ?></a>
						<a href="https://entityschema.com/docs/" class="button" target="_blank" rel="noopener"><?php esc_html_e( 'View Documentation', 'entity-schema' ); ?></a>
					</p>
				</div>
			</div>
				<?php
			}

			// Phase 0 Session 2: values the migration preserved but a human
			// should review (e.g. a founding date that isn't YYYY or
			// YYYY-MM-DD). Dismissal deletes the option.
			$migration_flags = get_option( 'entisc_migration_flags_270', array() );
			if ( ! empty( $migration_flags ) && is_array( $migration_flags ) && 'toplevel_page_entity-schema' === $screen->id ) {
				if ( isset( $_GET['entisc_dismiss_migration_flags'] )
					&& check_admin_referer( 'entisc_dismiss_migration_flags' )
					&& current_user_can( 'manage_options' ) ) {
					delete_option( 'entisc_migration_flags_270' );
				} else {
					$dismiss_url = wp_nonce_url(
						add_query_arg( 'entisc_dismiss_migration_flags', '1' ),
						'entisc_dismiss_migration_flags'
					);
					echo '<div class="notice notice-warning"><p>';
					echo esc_html__( 'Entity Schema migrated your stored data. These values were kept but should be reviewed:', 'entity-schema' );
					echo '</p><ul style="list-style:disc;margin-left:2em;">';
					foreach ( $migration_flags as $field => $value ) {
						echo '<li><code>' . esc_html( $field ) . '</code>: ' . esc_html( $value ) . '</li>';
					}
					echo '</ul><p><a href="' . esc_url( $dismiss_url ) . '">' . esc_html__( 'Dismiss', 'entity-schema' ) . '</a></p></div>';
				}
			}

			// Show conflict warning if SEO plugins detected and conflict management disabled.
			if ( ! empty( $this->detected_plugins ) && empty( $settings['conflict_management'] ) ) {
				?>
			<div class="notice notice-warning">
				<p><strong><?php esc_html_e( 'Entity Schema:', 'entity-schema' ); ?></strong> <?php esc_html_e( 'SEO plugins detected. Enable conflict management to prevent duplicate schema.', 'entity-schema' ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=entity-schema-tools' ) ); ?>"><?php esc_html_e( 'Manage conflicts', 'entity-schema' ); ?></a></p>
			</div>
				<?php
			}
		}

		/**
		 * Per-template POST-variable cost model for the max_input_vars ceiling.
		 *
		 * Each repeater row (location, or restaurant for Casino) costs a fixed
		 * number of POST input variables. PHP's max_input_vars caps the total;
		 * past it, trailing rows are silently truncated on save. These costs are
		 * the realistic worst case: every weekday open (the "closed" checkbox
		 * disables -- and so drops from POST -- the open/close inputs, lowering
		 * the cost, so leaving days open is the maximum). Values verified
		 * empirically (Healthcare) and by field count (others).
		 *
		 * @param string $template_class Resolved template class name.
		 * @return array{cost:int,label:string,unit:string,key:string}
		 */
		private function capacity_profile_for_template( $template_class ) {
			// Default-unchecked checkboxes (has_pharmacy, the per-location
			// "Open 24/7" flag) are NOT counted: unchecked boxes never POST, so
			// the default-state row cost is unchanged. A row with them checked
			// costs +1 each — an advisory-only gap; the Layer 2 truncation
			// guard still blocks a genuinely truncated save.
			$map = array(
				'Entisc_Healthcare_Template' => array(
					'cost'  => 50,
					'label' => __( 'Healthcare', 'entity-schema' ),
					'unit'  => __( 'locations', 'entity-schema' ),
					'key'   => 'locations',
				),
				'Entisc_Nonprofit_Template'  => array(
					'cost'  => 27,
					'label' => __( 'Nonprofit', 'entity-schema' ),
					'unit'  => __( 'locations', 'entity-schema' ),
					'key'   => 'locations',
				),
				'Entisc_Casino_Template'     => array(
					'cost'  => 12,
					'label' => __( 'Casino/Resort', 'entity-schema' ),
					'unit'  => __( 'restaurant/amenity entries', 'entity-schema' ),
					'key'   => 'restaurants',
				),
				'Entisc_Universal_Template'  => array(
					'cost'  => 26,
					'label' => __( 'Universal', 'entity-schema' ),
					'unit'  => __( 'locations', 'entity-schema' ),
					'key'   => 'locations',
				),
			);

			return $map[ $template_class ] ?? $map['Entisc_Universal_Template'];
		}

		/**
		 * Compute the max_input_vars headroom for the active template.
		 *
		 * Read-only: ini_get() plus the already-saved option. No caching, no
		 * writes -- always fresh on settings-page load.
		 *
		 * @return array|null Capacity info, or null if it cannot be computed.
		 */
		private function get_capacity_info() {
			$max = (int) ini_get( 'max_input_vars' );
			if ( $max <= 0 ) {
				return null;
			}

			$schema_data    = get_option( $this->schema_option, array() );
			$business_type  = is_array( $schema_data ) ? ( $schema_data['business_type'] ?? '' ) : '';
			$template_class = $this->get_template_for_business_type( $business_type );
			$profile        = $this->capacity_profile_for_template( $template_class );

			// Org-level fields + WordPress form overhead (settings_fields nonce,
			// option_page, referer, submit). ~32-43 across templates; 40 is a
			// conservative single value.
			$overhead = 40;

			$items   = ( is_array( $schema_data ) && isset( $schema_data[ $profile['key'] ] ) && is_array( $schema_data[ $profile['key'] ] ) )
				? $schema_data[ $profile['key'] ]
				: array();
			$current = count( $items );

			$available = max( 0, $max - $overhead );
			$ceiling   = $profile['cost'] > 0 ? (int) floor( $available / $profile['cost'] ) : 0;

			return array(
				'max_input_vars' => $max,
				'ceiling'        => $ceiling,
				'current'        => $current,
				'remaining'      => $ceiling - $current,
				'template_label' => $profile['label'],
				'unit'           => $profile['unit'],
			);
		}

		/**
		 * Layer 1: warn before the max_input_vars ceiling is reached.
		 *
		 * Shows a dismissible warning within 3 rows of the ceiling, and a
		 * non-dismissible error at or past it. Settings page only.
		 *
		 * @return void
		 */
		public function show_capacity_notice() {
			$screen = get_current_screen();
			if ( ! $screen || 'toplevel_page_entity-schema' !== $screen->id ) {
				return;
			}

			// If a save was just blocked by the Layer 2 truncation guard, its
			// notice (rendered by show_admin_notices) is strictly more useful in
			// this moment -- it confirms the block and that data was preserved.
			// Suppress this capacity notice so the user sees one alarm, not two.
			// This runs at an earlier priority than show_admin_notices (see the
			// add_action calls in the constructor) so the transient is still
			// present here; show_admin_notices consumes it immediately after.
			if ( get_transient( 'entisc_truncation_warning' ) ) {
				return;
			}

			$info = $this->get_capacity_info();
			if ( null === $info || $info['remaining'] > 3 ) {
				return;
			}

			$max     = $info['max_input_vars'];
			$ceiling = $info['ceiling'];
			$current = $info['current'];
			$label   = $info['template_label'];
			$unit    = $info['unit'];

			if ( $info['remaining'] <= 0 ) {
				printf(
					'<div class="notice notice-error"><p><strong>%1$s</strong> %2$s</p></div>',
					esc_html__( 'Entity Schema: Location limit reached.', 'entity-schema' ),
					esc_html(
						sprintf(
							/* translators: 1: max_input_vars value, 2: current count, 3: unit (locations/entries), 4: template name, 5: ceiling */
							__( 'Your server\'s PHP configuration (max_input_vars = %1$d) cannot safely save all %2$d %3$s with the %4$s template (maximum ~%5$d). Saving now may result in data loss. Before making changes, ask your hosting provider to increase the max_input_vars PHP setting, or remove %3$s to return below the safe limit.', 'entity-schema' ),
							$max,
							$current,
							$unit,
							$label,
							$ceiling
						)
					)
				);
				return;
			}

			printf(
				'<div class="notice notice-warning is-dismissible"><p><strong>%1$s</strong> %2$s</p></div>',
				esc_html__( 'Entity Schema: Location limit approaching.', 'entity-schema' ),
				esc_html(
					sprintf(
						/* translators: 1: max_input_vars value, 2: ceiling, 3: unit (locations/entries), 4: template name, 5: current count */
						__( 'Your server\'s PHP configuration (max_input_vars = %1$d) allows approximately %2$d %3$s with the %4$s template. You currently have %5$d. Adding more may cause data loss on save. To support additional %3$s, ask your hosting provider to increase the max_input_vars PHP setting.', 'entity-schema' ),
						$max,
						$ceiling,
						$unit,
						$label,
						$current
					)
				)
			);
		}

		/**
		 * Check schema completeness and show admin notice for missing fields.
		 *
		 * @since 1.0.5
		 */
		public function check_schema_completeness() {
			// Only run for users who can manage options.
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			// Only check on our settings pages after save.
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This is a standard WordPress settings redirect parameter
			if ( ! isset( $_GET['settings-updated'] ) || sanitize_text_field( wp_unslash( $_GET['settings-updated'] ) ) !== 'true' ) {
				return;
			}

			$screen = get_current_screen();
			if ( ! $screen || strpos( $screen->id, 'entity-schema' ) === false ) {
				return;
			}

			$schema_data = get_option( 'entisc_schema_data', array() );
			$missing     = array();

			// Check core business fields.
			if ( empty( $schema_data['description'] ) ) {
				$missing[] = __( 'Business Description', 'entity-schema' );
			}

			// Check for at least one location with address
			// Check address completeness.
			$has_complete_address = false;
			$location_list        = $schema_data['locations'] ?? array();
			if ( ! empty( $location_list ) && is_array( $location_list ) ) {
				if ( ! $has_complete_address && isset( $location_list[0] ) && is_array( $location_list[0] ) ) {
					$location   = $location_list[0];
					$has_street = ! empty( $location['street_address'] ) || ! empty( $location['street'] );
					$has_city   = ! empty( $location['city'] );
					$has_state  = ! empty( $location['state'] );
					if ( $has_street && $has_city && $has_state ) {
						$has_complete_address = true;
					}
				}
			}
			// Also check legacy single-location fields (for specialized templates).
			if ( ! $has_complete_address ) {
				$has_street = ! empty( $schema_data['street'] ) || ! empty( $schema_data['street_address'] );
				if ( $has_street && ! empty( $schema_data['city'] ) ) {
					$has_complete_address = true;
				}
			}

			if ( ! $has_complete_address ) {
				$missing[] = __( 'Complete Address (street, city, state)', 'entity-schema' );
			}

			// Check for phone number.
			$has_phone = ! empty( $schema_data['phone'] );
			if ( ! $has_phone && ! empty( $schema_data['locations'] ) && is_array( $schema_data['locations'] ) ) {
				if ( ! $has_phone && ! empty( $schema_data['locations'][0]['phone'] ) ) {
					$has_phone = true;
				}
			}
			if ( ! $has_phone ) {
				$missing[] = __( 'Phone Number', 'entity-schema' );
			}

			// Only show notice if there are missing fields.
			if ( ! empty( $missing ) ) {
				$missing_list = implode( ', ', $missing );
				add_action(
					'admin_notices',
					function () use ( $missing_list ) {
						?>
				<div class="notice notice-warning is-dismissible">
						<p>
							<?php
							/* translators: %s: comma-separated list of missing fields */
							echo '<strong>' . esc_html__( 'Entity Schema:', 'entity-schema' ) . '</strong> ' . esc_html( sprintf( __( 'Settings saved. For a more complete business entity, consider adding: %s', 'entity-schema' ), $missing_list ) );
							?>
						</p>
						<p><small><?php esc_html_e( 'Test your schema at', 'entity-schema' ); ?> <a href="https://search.google.com/test/rich-results?url=<?php echo esc_attr( rawurlencode( home_url() ) ); ?>" target="_blank"><?php esc_html_e( 'Google Rich Results Test', 'entity-schema' ); ?></a></small></p>
				</div>
						<?php
					}
				);
			}
		}

		/**
		 * Dismiss welcome notice.
		 *
		 * @since 1.0.0
		 */
		public function dismiss_welcome_notice() {
			check_ajax_referer( 'entisc_dismiss_welcome', 'nonce' );

			// Verify user has permission to manage options.
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( __( 'Permission denied', 'entity-schema' ) );
			}

			update_option( 'entisc_welcome_dismissed', true, false ); // No autoload - checked once per admin session.
			wp_send_json_success();
		}

		/**
		 * Render main admin page.
		 */
		public function render_admin_page() {
			// Ensure template is loaded (lazy loading for performance).
			$this->maybe_load_template();

			?>
		<div class="wrap entisc-wrap">
			<div class="entisc-header">
				<h1>Entity Schema <span style="font-size: 14px; color: #666; font-weight: normal;">v<?php echo esc_html( ENTISC_VERSION ); ?></span></h1>
			</div>

			<div class="entisc-info-box" style="background: #f0f6fc; border-left: 4px solid #2271b1; padding: 12px 15px;">
				<strong><?php esc_html_e( 'Features:', 'entity-schema' ); ?></strong>
				<?php
				printf(
					/* translators: %d: number of business types in the catalog */
					esc_html__( 'Drag-and-drop FAQ reordering, conflict management, service areas, and %d+ supported business types.', 'entity-schema' ),
					(int) Entisc_Admin_UI::business_type_count()
				);
				?>
			</div>

			<!-- Template Configuration -->
			<div class="entisc-section">
				<h2><?php esc_html_e( 'Business Schema Configuration', 'entity-schema' ); ?></h2>

				<?php
				// Surface field-level validation errors raised during save
				// (e.g. a rejected Google Business Profile URL). This is a custom
				// settings page, so the Settings API errors are not auto-printed.
				settings_errors( 'entisc_schema_data' );

				// Show success message if settings were saved.
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Standard WordPress settings redirect parameter
				if ( isset( $_GET['settings-updated'] ) && sanitize_text_field( wp_unslash( $_GET['settings-updated'] ) ) === 'true' ) :
					?>
					<div class="notice notice-success">
						<p><strong><?php esc_html_e( 'Settings saved!', 'entity-schema' ); ?></strong> <?php esc_html_e( 'Your schema configuration has been updated.', 'entity-schema' ); ?></p>
					</div>
					<?php
					endif;

				// Load template configuration.
				if ( $this->template && method_exists( $this->template, 'render_settings' ) ) {
					echo '<form method="post" action="options.php" id="entisc-template-form">';
					settings_fields( 'entisc_schema_group' );
					$this->template->render_settings();
					submit_button( __( 'Save All Changes', 'entity-schema' ) );
					echo '</form>';
				} else {
					echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Error:', 'entity-schema' ) . '</strong> ' . esc_html__( 'Template class not loaded properly. Please refresh the page or contact support.', 'entity-schema' ) . '</p></div>';
				}
				?>
			</div>

			<div class="entisc-section">
				<h2><?php esc_html_e( 'Validation & Testing', 'entity-schema' ); ?></h2>
				<p><?php esc_html_e( 'After saving your configuration, test your schema with these tools:', 'entity-schema' ); ?></p>
				<ul>
					<li><a href="https://search.google.com/test/rich-results?url=<?php echo esc_attr( rawurlencode( home_url() ) ); ?>" target="_blank"><?php esc_html_e( 'Google Rich Results Test', 'entity-schema' ); ?></a></li>
					<li><a href="https://validator.schema.org/#url=<?php echo esc_attr( rawurlencode( home_url() ) ); ?>" target="_blank"><?php esc_html_e( 'Schema.org Validator', 'entity-schema' ); ?></a></li>
				</ul>
			</div>

				<?php $this->render_settings_footer(); ?>
		</div>
			<?php
		}

		/**
		 * Render settings page footer with version info.
		 *
		 * @since 2.0.0
		 */

		private function render_settings_footer() {
			$version = defined( 'ENTISC_VERSION' ) ? ENTISC_VERSION : '2.1.0';

			?>
		<div class="entisc-settings-footer" style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; color: #666; font-size: 13px;">
			<p style="margin: 0;">
				<strong>Entity Schema</strong> v<?php echo esc_html( $version ); ?> ·
				<a href="https://entityschema.com/docs/" target="_blank" rel="noopener"><?php esc_html_e( 'Documentation', 'entity-schema' ); ?></a> ·
				<a href="https://wordpress.org/support/plugin/entity-schema/" target="_blank" rel="noopener"><?php esc_html_e( 'Support Forums', 'entity-schema' ); ?></a>
			</p>
		</div>
			<?php
		}

		/**
		 * Render conflicts page.
		 */
		public function render_conflicts_page() {
			$settings = $this->get_settings();
			?>
		<div class="wrap entisc-wrap">
			<div class="entisc-header">
				<h1><?php esc_html_e( 'Tools', 'entity-schema' ); ?> <span style="font-size: 14px; color: #666; font-weight: normal;">v<?php echo esc_html( ENTISC_VERSION ); ?></span></h1>
				<p><?php esc_html_e( 'Manage schema conflicts, reset settings, and configure data handling for Entity Schema.', 'entity-schema' ); ?></p>
			</div>

			<?php if ( isset( $_GET['entisc_reset'] ) && 'success' === sanitize_key( wp_unslash( $_GET['entisc_reset'] ) ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display flag set by our own post-reset redirect. ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Entity Schema settings have been reset to defaults.', 'entity-schema' ); ?></p></div>
			<?php endif; ?>

			<div class="entisc-section">
				<h2><?php esc_html_e( 'Detected Plugins', 'entity-schema' ); ?></h2>
				
				<?php if ( empty( $this->detected_plugins ) ) : ?>
					<div class="entisc-success-box">
						<strong><?php esc_html_e( 'No conflicts detected!', 'entity-schema' ); ?></strong> <?php esc_html_e( 'No competing schema plugins found.', 'entity-schema' ); ?>
					</div>
				<?php else : ?>
					<table class="entisc-conflict-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Plugin', 'entity-schema' ); ?></th>
								<th><?php esc_html_e( 'Status', 'entity-schema' ); ?></th>
								<th><?php esc_html_e( 'Schema Output', 'entity-schema' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<tr>
								<td><strong>Entity Schema</strong></td>
								<td><span class="entisc-status-active"><?php esc_html_e( '✓ Active', 'entity-schema' ); ?></span></td>
								<td><?php esc_html_e( 'Organization/LocalBusiness + FAQ schema', 'entity-schema' ); ?></td>
							</tr>
							<?php foreach ( $this->detected_plugins as $key => $name ) : ?>
							<tr>
								<td><strong><?php echo esc_html( $name ); ?></strong></td>
								<td><span class="entisc-status-active"><?php esc_html_e( '✓ Active', 'entity-schema' ); ?></span></td>
								<td>
									<?php if ( ! empty( $settings['conflict_management'] ) ) : ?>
										<span class="entisc-status-filtered"><?php esc_html_e( '✓ Filtered (content schema only)', 'entity-schema' ); ?></span>
									<?php else : ?>
										<span style="color: #dc3232;"><?php esc_html_e( '⚠ Not filtered (may conflict)', 'entity-schema' ); ?></span>
									<?php endif; ?>
								</td>
							</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
			
			<div class="entisc-section">
				<h2><?php esc_html_e( 'Reset', 'entity-schema' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
					onsubmit="return confirm('<?php echo esc_js( __( 'This will reset all Entity Schema settings to their defaults. Your current configuration will be lost. Continue?', 'entity-schema' ) ); ?>');">
					<input type="hidden" name="action" value="entisc_reset_settings">
					<?php wp_nonce_field( 'entisc_reset_settings', 'entisc_reset_nonce' ); ?>
					<?php submit_button( __( 'Reset to Defaults', 'entity-schema' ), 'secondary', 'entisc_reset_submit', false ); ?>
					<p class="description" style="margin-top: 8px;"><?php esc_html_e( 'Resets all settings to their default values. The plugin will remain active. This does not delete the plugin or its files.', 'entity-schema' ); ?></p>
				</form>
			</div>

			<div class="entisc-section">
				<h2><?php esc_html_e( 'Conflict Management Settings', 'entity-schema' ); ?></h2>

				<form method="post" action="options.php">
					<?php settings_fields( 'entisc_settings_group' ); ?>

					<div class="entisc-field">
						<label>
							<input type="checkbox" name="<?php echo esc_attr( $this->option_name ); ?>[conflict_management]" value="1"
								<?php checked( ! empty( $settings['conflict_management'] ) ); ?>>
							<strong><?php esc_html_e( 'Enable automatic conflict management', 'entity-schema' ); ?></strong>
						</label>
						<small><?php esc_html_e( 'Automatically filters organizational and FAQ schema from SEO plugins to prevent duplicates. When Entity Schema handles FAQs on a page, SEO plugin FAQ schema is filtered. Other content schema (Article, HowTo, Video) works normally.', 'entity-schema' ); ?></small>
					</div>

					<?php if ( ! empty( $this->detected_plugins ) ) : ?>
					<div class="entisc-info-box">
						<strong><?php esc_html_e( 'How it works:', 'entity-schema' ); ?></strong>
						<ul style="margin: 10px 0 0 20px;">
							<li><?php esc_html_e( 'Entity Schema handles: Organization, LocalBusiness, Hotel, FAQ, Product, Service, etc.', 'entity-schema' ); ?></li>
							<li><?php esc_html_e( 'SEO plugins handle: Article, HowTo, Video, Recipe, Event, etc.', 'entity-schema' ); ?></li>
							<li><?php esc_html_e( 'Both work together without conflicts!', 'entity-schema' ); ?></li>
						</ul>
					</div>


					<div class="entisc-info-box" style="margin-top: 20px;">
						<strong><?php esc_html_e( 'FAQ Schema Management', 'entity-schema' ); ?></strong>
						<p style="margin: 10px 0 5px 0;"><strong><?php esc_html_e( 'Automatic conflict resolution:', 'entity-schema' ); ?></strong></p>
						<ul style="margin: 5px 0 0 20px;">
							<li><?php esc_html_e( 'When you add FAQs using Entity Schema on a page, it handles the FAQ schema', 'entity-schema' ); ?></li>
							<li><?php esc_html_e( 'Your SEO plugin\'s FAQ schema is automatically filtered out on that page', 'entity-schema' ); ?></li>
							<li><?php esc_html_e( 'On pages without Entity Schema FAQs, your SEO plugin\'s FAQ features work normally', 'entity-schema' ); ?></li>
							<li><?php esc_html_e( 'No configuration needed - it just works!', 'entity-schema' ); ?></li>
						</ul>
					</div>
					<?php endif; ?>

					<!-- FAQ Display Defaults. Lives INSIDE the entisc_settings form:
						Entisc_Settings::sanitize_general() rebuilds the whole option
						on save, so a separate form would clobber these keys. -->
					<div style="margin-top: 40px; padding-top: 30px; border-top: 2px solid #ddd;">
						<h3 style="margin-top: 0; margin-bottom: 15px; font-size: 16px;"><?php esc_html_e( 'FAQ Display Defaults', 'entity-schema' ); ?></h3>
						<p class="description" style="margin-bottom: 15px;"><?php esc_html_e( 'Site-wide defaults for the [entisc_faq] shortcode. Each page can override these in its FAQ metabox, and shortcode attributes override both.', 'entity-schema' ); ?></p>

						<?php
						// '' (never saved) means the built-in default — render the
						// effective value so the checked state matches real output.
						$faq_style_setting = ! empty( $settings['faq_style'] ) ? $settings['faq_style'] : 'list';
						$faq_level_setting = ! empty( $settings['faq_heading_level'] ) ? $settings['faq_heading_level'] : 'h3';
						?>
						<div class="entisc-field">
							<strong><?php esc_html_e( 'Default display style', 'entity-schema' ); ?></strong><br>
							<label style="margin-right: 15px; font-weight: normal;">
								<input type="radio" name="<?php echo esc_attr( $this->option_name ); ?>[faq_style]" value="list" <?php checked( $faq_style_setting, 'list' ); ?>>
								<?php esc_html_e( 'List', 'entity-schema' ); ?>
							</label>
							<label style="margin-right: 15px; font-weight: normal;">
								<input type="radio" name="<?php echo esc_attr( $this->option_name ); ?>[faq_style]" value="accordion" <?php checked( $faq_style_setting, 'accordion' ); ?>>
								<?php esc_html_e( 'Accordion', 'entity-schema' ); ?>
							</label>
							<label style="font-weight: normal;">
								<input type="radio" name="<?php echo esc_attr( $this->option_name ); ?>[faq_style]" value="minimal" <?php checked( $faq_style_setting, 'minimal' ); ?>>
								<?php esc_html_e( 'Minimal', 'entity-schema' ); ?>
							</label>
							<small><?php esc_html_e( 'List keeps every answer visible. Google says visible content makes "Read more" links in search results more likely.', 'entity-schema' ); ?></small><br>
							<small><?php esc_html_e( 'Collapsed answers are hidden until clicked, which can make "Read more" links in search results less likely.', 'entity-schema' ); ?></small>
						</div>

						<div class="entisc-field">
							<label>
								<strong><?php esc_html_e( 'Default question heading level', 'entity-schema' ); ?></strong>
								<select name="<?php echo esc_attr( $this->option_name ); ?>[faq_heading_level]" style="margin-left: 10px;">
									<option value="h2" <?php selected( $faq_level_setting, 'h2' ); ?>>H2</option>
									<option value="h3" <?php selected( $faq_level_setting, 'h3' ); ?>>H3</option>
									<option value="h4" <?php selected( $faq_level_setting, 'h4' ); ?>>H4</option>
								</select>
							</label>
							<small><?php esc_html_e( 'The HTML heading tag used for each question on the page. H3 fits under the H2 section headings the shortcode already outputs.', 'entity-schema' ); ?></small>
						</div>
					</div>

					<!-- Advanced Options Section -->
					<div style="margin-top: 40px; padding-top: 30px; border-top: 2px solid #ddd;">
						<h3 style="margin-top: 0; margin-bottom: 15px; font-size: 16px;"><?php esc_html_e( 'Advanced Options', 'entity-schema' ); ?></h3>

						<div class="entisc-field">
							<label>
								<input type="checkbox" name="<?php echo esc_attr( $this->option_name ); ?>[delete_on_uninstall]" value="1"
									<?php checked( ! empty( $settings['delete_on_uninstall'] ) ); ?>>
								<strong><?php esc_html_e( 'Delete All Data when plugin is deleted', 'entity-schema' ); ?></strong>
							</label>
							<p style="margin: 8px 0 0 24px; color: #646970;">
								<?php esc_html_e( 'When enabled, ALL Entity Schema data — settings, schema configuration, and page FAQ content — is permanently removed from the database if you delete the plugin (full uninstall). This is different from "Reset to Defaults" above, which only clears settings to defaults while keeping the plugin active and installed. When disabled (default), your configuration is preserved and restored if you reinstall.', 'entity-schema' ); ?>
							</p>
						</div>

					</div>

						<?php submit_button( __( 'Save Settings', 'entity-schema' ) ); ?>
				</form>
			</div>
		</div>
			<?php
		}

		/**
		 * Output schema.
		 */
		public function output_schema() {
			// Lazy load template only when needed (performance optimization).
			$this->maybe_load_template();

			// Every graph printed below, so references they hold can be checked.
			$printed = array();

			// Homepage organization schema.
			if ( is_front_page() && $this->template ) {
				$schema = $this->get_homepage_schema();

				if ( ! empty( $schema ) ) {
					$json = wp_json_encode( $schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );

					// Check for JSON encoding errors.
					if ( false === $json ) {
						$this->debug_log( 'JSON encoding error for organization schema: ' . json_last_error_msg() );
						// Output error comment in debug mode only.
						if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
							echo "\n<!-- Entity Schema: JSON encoding error - " . esc_html( json_last_error_msg() ) . " -->\n\n";
						}
						return;
					}

					$printed[] = $schema;
					echo "\n<!-- Entity Schema V" . esc_html( ENTISC_VERSION ) . " - Organization Schema -->\n";
					wp_print_inline_script_tag( $json, array( 'type' => 'application/ld+json' ) );
					echo "<!-- /Entity Schema -->\n\n";
				}
			}

			// Per-page location schema: a location whose designated URL is this page.
			if ( is_singular() && $this->template ) {
				$matched_locations = $this->get_locations_for_current_page();
				if ( ! empty( $matched_locations ) ) {
					$loc_schema = $this->get_location_schema_for_current_page();

					// Only emit when there is real content (non-empty entity or graph).
					$has_content = is_array( $loc_schema )
						&& ( ! empty( $loc_schema['@type'] ) || ! empty( $loc_schema['@graph'] ) );

					if ( $has_content ) {
						$loc_schema = Entisc_Conflict_Filter::omit_references( $loc_schema, $this->omitted_business_ids() );
						$loc_json   = wp_json_encode( $loc_schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
						if ( false !== $loc_json ) {
							$printed[] = $loc_schema;
							echo "\n<!-- Entity Schema V" . esc_html( ENTISC_VERSION ) . " - Location Schema -->\n";
							wp_print_inline_script_tag( $loc_json, array( 'type' => 'application/ld+json' ) );
							echo "<!-- /Entity Schema -->\n\n";
						}
					}
				}
			}

			// About/Team page: Person graph on the designated page. A trashed
			// or unpublished selection never matches is_page(), so output
			// degrades to nothing without errors.
			if ( is_singular() && $this->template ) {
				$team_data     = get_option( $this->schema_option, array() );
				$about_page_id = absint( is_array( $team_data ) ? ( $team_data['about_page_id'] ?? 0 ) : 0 );
				if ( $about_page_id && is_page( $about_page_id ) ) {
					// Self-invalidating key (homepage-schema pattern): a settings
					// change produces a fresh key.
					$cache_key  = 'entisc_team_schema_' . md5( maybe_serialize( $team_data ) . '|' . $about_page_id );
					$team_nodes = get_transient( $cache_key );

					if ( false === $team_nodes || ! is_array( $team_nodes ) ) {
						$team_nodes = $this->template->build_team_graph( $team_data );
						if ( ! empty( $team_nodes ) && is_array( $team_nodes ) ) {
							set_transient( $cache_key, $team_nodes, HOUR_IN_SECONDS );
						}
					}

					if ( ! empty( $team_nodes ) && is_array( $team_nodes ) ) {
						$team_nodes = Entisc_Conflict_Filter::omit_references( $team_nodes, $this->omitted_business_ids() );
						$team_json  = wp_json_encode(
							array(
								'@context' => 'https://schema.org',
								'@graph'   => $team_nodes,
							),
							JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
						);
						if ( false !== $team_json ) {
							$printed[] = $team_nodes;
							echo "\n<!-- Entity Schema V" . esc_html( ENTISC_VERSION ) . " - Person Schema -->\n";
							wp_print_inline_script_tag( $team_json, array( 'type' => 'application/ld+json' ) );
							echo "<!-- /Entity Schema -->\n\n";
						}
					}
				}
			}

			// FAQ schema on any post/page with FAQ data.
			if ( is_singular() ) {
				global $post;

				// Check transient cache first (performance optimization).
				$cache_key  = 'entisc_faq_schema_' . $post->ID;
				$faq_schema = get_transient( $cache_key );

				if ( false === $faq_schema || ! is_array( $faq_schema ) ) {
					// Cache miss - generate FAQ schema.
					$faq_schema = $this->generate_faq_schema( $post->ID );

					// Cache for 1 hour (invalidated on post save).
					if ( ! empty( $faq_schema ) && is_array( $faq_schema ) ) {
						set_transient( $cache_key, $faq_schema, HOUR_IN_SECONDS );
					}
				}

				if ( ! empty( $faq_schema ) ) {
					$faq_schema = Entisc_Conflict_Filter::omit_references( $faq_schema, $this->omitted_business_ids() );
					$faq_json   = wp_json_encode( $faq_schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );

					// Check for JSON encoding errors.
					if ( false === $faq_json ) {
						$this->debug_log( 'JSON encoding error for FAQ schema: ' . json_last_error_msg() );
						// Output error comment in debug mode only.
						if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
							echo "\n<!-- Entity Schema: JSON encoding error - " . esc_html( json_last_error_msg() ) . " -->\n\n";
						}
						return;
					}

					$printed[] = $faq_schema;
					echo "\n<!-- Entity Schema V" . esc_html( ENTISC_VERSION ) . " - FAQ Schema -->\n";
					wp_print_inline_script_tag( $faq_json, array( 'type' => 'application/ld+json' ) );
					echo "<!-- /Entity Schema -->\n\n";
				}
			}

			// Individual Product/Service schema on matching pages.
			$offering = $this->get_current_page_offering();
			if ( ! empty( $offering ) ) {
				// Check cache first.
				$cache_key       = 'entisc_offering_schema_' . md5( $offering['url'] ?? '' );
				$offering_schema = get_transient( $cache_key );

				if ( false === $offering_schema || ! is_array( $offering_schema ) ) {
					// Cache miss - generate schema.
					$offering_schema = $this->generate_offering_schema( $offering );

					// Cache for 1 hour.
					if ( ! empty( $offering_schema ) && is_array( $offering_schema ) ) {
						set_transient( $cache_key, $offering_schema, HOUR_IN_SECONDS );
					}
				}

				if ( ! empty( $offering_schema ) && is_array( $offering_schema ) ) {
					$offering_schema = Entisc_Conflict_Filter::omit_references( $offering_schema, $this->omitted_business_ids() );
					$offering_json   = wp_json_encode( $offering_schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );

					if ( false !== $offering_json ) {
						$printed[]  = $offering_schema;
						$type_label = $offering_schema['@type'] ?? 'Offering';
						echo "\n<!-- Entity Schema V" . esc_html( ENTISC_VERSION ) . ' - ' . esc_html( $type_label ) . " Schema -->\n";
						wp_print_inline_script_tag( $offering_json, array( 'type' => 'application/ld+json' ) );
						echo "<!-- /Entity Schema -->\n\n";
					}
				}
			}

			$this->output_reference_nodes( $printed );
		}

		/**
		 * Business entity @ids whose references Entity Schema must omit on this
		 * request: no SEO plugin emits the node and Entity Schema cannot print
		 * it or its compact copy, because the homepage graph it comes from is
		 * empty (blank business name). Empty whenever the node can be printed,
		 * so output is otherwise unchanged. SEO plugins print before Entity
		 * Schema (wp_head priority 999), so the observed @ids are complete.
		 *
		 * @return string[]
		 */
		private function omitted_business_ids() {
			if ( null === $this->omitted_business_ids ) {
				$this->omitted_business_ids = $this->template
					? Entisc_Conflict_Filter::unresolvable_ids( array( $this->business_entity_id() ), $this->seo_emitted_ids, $this->get_homepage_schema() )
					: array();
			}
			return $this->omitted_business_ids;
		}

		/**
		 * Record the @ids another plugin's schema defines; the data passes
		 * through untouched. Hooked last on each SEO plugin's final schema filter.
		 *
		 * @param mixed $data Filter value.
		 * @return mixed Unchanged.
		 */
		public function observe_seo_schema( $data ) {
			return Entisc_Conflict_Filter::observe_ids( $data, $this->seo_emitted_ids );
		}

		/**
		 * Make Entity Schema's own references resolve on the page. Inner-page
		 * nodes reference the business entity by @id (a location's
		 * parentOrganization, the team's worksFor) while its full node renders
		 * only on the front page. When neither Entity Schema's printed graphs
		 * nor an SEO plugin define a referenced @id, print a compact copy of
		 * that node, taken from the same homepage graph the front page renders
		 * (identity properties only; see Entisc_Conflict_Filter::compact_node()).
		 *
		 * @param array $printed Graphs output_schema() printed on this page.
		 */
		private function output_reference_nodes( $printed ) {
			if ( empty( $printed ) || ! $this->template ) {
				return;
			}
			if ( array() === Entisc_Conflict_Filter::referenced_ids( $printed ) ) {
				return;
			}
			$nodes = Entisc_Conflict_Filter::missing_reference_nodes( $printed, $this->seo_emitted_ids, (array) $this->get_homepage_schema() );
			if ( empty( $nodes ) ) {
				return;
			}
			$graph = 1 === count( $nodes )
				? array_merge( array( '@context' => 'https://schema.org' ), $nodes[0] )
				: array(
					'@context' => 'https://schema.org',
					'@graph'   => $nodes,
				);
			$json  = wp_json_encode( $graph, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
			if ( false === $json ) {
				return;
			}
			echo "\n<!-- Entity Schema V" . esc_html( ENTISC_VERSION ) . " - Organization Reference -->\n";
			wp_print_inline_script_tag( $json, array( 'type' => 'application/ld+json' ) );
			echo "<!-- /Entity Schema -->\n\n";
		}

		/**
		 * Post types that get the FAQ metabox.
		 *
		 * Every public post type except 'attachment', so custom post type
		 * singles can carry FAQs too. Saving, the [entisc_faq] shortcode, the
		 * FAQPage output and conflict filtering already work on any singular
		 * page; only the metabox was limited to post and page.
		 *
		 * Sites can change the list with the 'entisc_faq_post_types' filter.
		 * A non-array return falls back to the default list.
		 *
		 * @since 2.10.5
		 *
		 * @return string[] Post type slugs.
		 */
		public function get_faq_post_types() {
			$defaults = get_post_types( array( 'public' => true ), 'names' );
			unset( $defaults['attachment'] );
			$defaults = array_values( $defaults );

			/**
			 * Filters the post types that show the Entity Schema FAQ metabox.
			 *
			 * @since 2.10.5
			 *
			 * @param string[] $post_types Post type slugs. Default: every public
			 *                             post type except 'attachment'.
			 */
			$post_types = apply_filters( 'entisc_faq_post_types', $defaults );

			if ( ! is_array( $post_types ) ) {
				$post_types = $defaults;
			}

			$clean = array();
			foreach ( $post_types as $post_type ) {
				if ( ! is_string( $post_type ) ) {
					continue;
				}
				$post_type = sanitize_key( $post_type );
				if ( '' !== $post_type && ! in_array( $post_type, $clean, true ) ) {
					$clean[] = $post_type;
				}
			}

			return $clean;
		}

		/**
		 * Register FAQ metabox.
		 *
		 * @since 1.0.0
		 */
		public function add_faq_metabox() {
			foreach ( $this->get_faq_post_types() as $post_type ) {
				add_meta_box(
					'entisc_faq_metabox',
					__( 'FAQ Schema (Entity Schema)', 'entity-schema' ),
					array( $this, 'render_faq_metabox' ),
					$post_type,
					'normal',
					'high'
				);
			}
		}

		/**
		 * Enqueue FAQ metabox admin assets.
		 *
		 * @param string $hook The current admin page hook.
		 */
		public function enqueue_faq_metabox_assets( $hook ) {
			if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
				return;
			}

			// Enqueue jQuery UI Sortable for drag-and-drop reordering.
			wp_enqueue_script( 'jquery-ui-sortable' );

			// Enqueue FAQ admin CSS.
			wp_enqueue_style(
				'entisc-faq-admin',
				plugins_url( 'assets/css/entisc-faq-admin.css', __FILE__ ),
				array(),
				defined( 'ENTISC_VERSION' ) ? ENTISC_VERSION : '2.1.0'
			);

			// Enqueue FAQ admin JavaScript.
			wp_enqueue_script(
				'entisc-faq-admin',
				plugins_url( 'assets/js/entisc-faq-admin.js', __FILE__ ),
				array( 'jquery', 'jquery-ui-sortable' ),
				defined( 'ENTISC_VERSION' ) ? ENTISC_VERSION : '2.1.0',
				true
			);

			// Pass dynamic data to JavaScript.
			global $post;
			$faqs = array();
			if ( $post && $post->ID ) {
				$faqs = get_post_meta( $post->ID, 'entisc_faqs', true );
				if ( ! is_array( $faqs ) ) {
					$faqs = array();
				}
			}
			wp_localize_script(
				'entisc-faq-admin',
				'entiscFaqAdmin',
				array(
					'faqIndex' => ! empty( $faqs ) ? count( $faqs ) : 2,
					// Strings used by the FAQ editor script. 'dialogs' go to
					// confirm()/prompt(); 'row' strings are inserted into
					// JS-built markup, so they are escaped here.
					'i18n'     => array(
						'dialogs' => array(
							'removeHeading' => __( 'Remove this heading?', 'entity-schema' ),
							'removeFaq'     => __( 'Remove this FAQ?', 'entity-schema' ),
							'enterUrl'      => __( 'Enter URL:', 'entity-schema' ),
							'enterLinkText' => __( 'Enter link text:', 'entity-schema' ),
							'openNewTab'    => __( 'Open link in a new tab?', 'entity-schema' ),
						),
						'row'     => array(
							'faq'                => esc_html__( 'FAQ', 'entity-schema' ),
							'sectionHeading'     => esc_html__( 'Section Heading', 'entity-schema' ),
							'remove'             => esc_html__( 'Remove', 'entity-schema' ),
							'question'           => esc_html__( 'Question:', 'entity-schema' ),
							'answer'             => esc_html__( 'Answer:', 'entity-schema' ),
							'headingText'        => esc_html__( 'Heading Text:', 'entity-schema' ),
							'dragToReorder'      => esc_attr__( 'Drag to reorder', 'entity-schema' ),
							'headingPlaceholder' => esc_attr__( 'e.g., Getting Started, Features, etc.', 'entity-schema' ),
							'insertLink'         => esc_attr__( 'Insert Link', 'entity-schema' ),
							'removeLink'         => esc_attr__( 'Remove Link', 'entity-schema' ),
						),
					),
				)
			);
		}

		/**
		 * Render FAQ metabox content.
		 *
		 * @since 1.0.0
		 * @param WP_Post $post The post object.
		 */
		public function render_faq_metabox( $post ) {
			// Nonce for security.
			wp_nonce_field( 'entisc_faq_metabox', 'entisc_faq_metabox_nonce' );

			// Get existing FAQ data.
			$faqs = get_post_meta( $post->ID, 'entisc_faqs', true );
			if ( ! is_array( $faqs ) ) {
				$faqs = array();
			}

			?>
		<div class="entisc-faq-metabox">
			<p class="description">
				<?php
				printf(
					/* translators: %s: shortcode example */
					esc_html__( 'Add FAQ questions and answers for this page. FAQ schema will be automatically generated. To display FAQs on the page, use the shortcode: %s', 'entity-schema' ),
					'<code>[entisc_faq]</code>'
				);
				?>
				<br><em><?php esc_html_e( 'Colors automatically match your theme!', 'entity-schema' ); ?></em>
				<br><strong>💡 <?php esc_html_e( 'Tip:', 'entity-schema' ); ?></strong> <?php esc_html_e( 'Drag the ⋮⋮ handle to reorder FAQs without deleting them.', 'entity-schema' ); ?>
			</p>
			<p class="description">
				<strong><?php esc_html_e( 'Shortcode:', 'entity-schema' ); ?></strong><br>
				<code>[entisc_faq]</code> - <?php esc_html_e( 'Uses the Display settings below (or the site default from Entity Schema → Tools)', 'entity-schema' ); ?><br>
				<code>[entisc_faq accent_color="#0073aa"]</code> - <?php esc_html_e( 'Custom accent color (optional)', 'entity-schema' ); ?>
			</p>

			<?php
			// Per-post display overrides. '' = "Default (site setting)": the
			// save handler DELETES the meta key for '' (and for any invalid
			// value), so the shortcode resolver falls through to the Tools-page
			// default. Both controls are saved by save_faq_metabox() under the
			// metabox nonce above.
			$faq_style_meta = get_post_meta( $post->ID, 'entisc_faq_style', true );
			$faq_level_meta = get_post_meta( $post->ID, 'entisc_faq_heading_level', true );
			$style_options  = array(
				''          => __( 'Default (site setting)', 'entity-schema' ),
				'list'      => __( 'List', 'entity-schema' ),
				'accordion' => __( 'Accordion', 'entity-schema' ),
				'minimal'   => __( 'Minimal', 'entity-schema' ),
			);
			$level_options  = array(
				''   => __( 'Default (site setting)', 'entity-schema' ),
				'h2' => __( 'H2', 'entity-schema' ),
				'h3' => __( 'H3', 'entity-schema' ),
				'h4' => __( 'H4', 'entity-schema' ),
			);
			?>
			<div class="entisc-faq-display-bar" style="display: flex; gap: 30px; flex-wrap: wrap; align-items: center; background: #f6f7f7; border: 1px solid #dcdcde; border-radius: 4px; padding: 10px 14px; margin-bottom: 15px;">
				<span style="font-weight: 600;"><?php esc_html_e( 'Display:', 'entity-schema' ); ?></span>
				<span>
					<?php foreach ( $style_options as $value => $label ) : ?>
					<label style="margin-right: 12px; font-weight: normal;">
						<input type="radio" name="entisc_faq_style" value="<?php echo esc_attr( $value ); ?>" <?php checked( $faq_style_meta, $value ); ?>>
						<?php echo esc_html( $label ); ?>
					</label>
					<?php endforeach; ?>
				</span>
				<label>
					<?php esc_html_e( 'Question heading level:', 'entity-schema' ); ?>
					<select name="entisc_faq_heading_level">
						<?php foreach ( $level_options as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $faq_level_meta, $value ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</div>

			<div id="entisc-faq-repeater">
				<?php
				if ( ! empty( $faqs ) ) {
					foreach ( $faqs as $index => $faq ) {
						$this->render_faq_row( $index, $faq );
					}
				} else {
					// Show a heading and one empty FAQ row by default.
					$this->render_faq_row(
						0,
						array(
							'type' => 'heading',
							'text' => '',
						)
					);
					$this->render_faq_row(
						1,
						array(
							'type'     => 'faq',
							'question' => '',
							'answer'   => '',
						)
					);
				}
				?>
			</div>

			<p style="margin-top: 15px;">
				<button type="button" class="button button-primary" id="entisc-add-faq"><?php esc_html_e( '+ Add FAQ', 'entity-schema' ); ?></button>
				<button type="button" class="button" id="entisc-add-heading"><?php esc_html_e( '+ Add Heading', 'entity-schema' ); ?></button>
			</p>
		</div>
			<?php
		}

		/**
		 * Render a single FAQ row (question/answer or heading)
		 *
		 * @since 1.0.0
		 * @param int   $index The FAQ item index number.
		 * @param array $faq   The FAQ data array containing 'question' and 'answer' keys, or 'type' and 'text' for headings.
		 */
		private function render_faq_row( $index, $faq ) {
			// Determine item type - default to 'faq' for backward compatibility.
			$type = isset( $faq['type'] ) ? $faq['type'] : 'faq';

			if ( 'heading' === $type ) {
				$this->render_heading_row( $index, $faq );
			} else {
				$this->render_question_row( $index, $faq );
			}
		}

		/**
		 * Render a FAQ question/answer row.
		 *
		 * @since 2.0.0
		 * @param int   $index The item index number.
		 * @param array $faq   The FAQ data array.
		 */
		private function render_question_row( $index, $faq ) {
			$question = isset( $faq['question'] ) ? $faq['question'] : '';
			$answer   = isset( $faq['answer'] ) ? $faq['answer'] : '';
			?>
		<div class="entisc-faq-item entisc-faq-type-faq" data-type="faq">
			<h4>
				<span class="entisc-faq-drag-handle" title="<?php esc_attr_e( 'Drag to reorder', 'entity-schema' ); ?>">⋮⋮</span>
				<span class="entisc-faq-number"><?php esc_html_e( 'FAQ', 'entity-schema' ); ?></span>
				<a href="#" class="entisc-remove-faq"><?php esc_html_e( 'Remove', 'entity-schema' ); ?></a>
			</h4>
			<input type="hidden" name="entisc_faqs[<?php echo esc_attr( $index ); ?>][type]" value="faq" class="entisc-faq-type-field" />
			<div class="entisc-faq-field">
				<label><?php esc_html_e( 'Question:', 'entity-schema' ); ?></label>
				<input type="text" name="entisc_faqs[<?php echo esc_attr( $index ); ?>][question]" value="<?php echo esc_attr( $question ); ?>" class="entisc-faq-question-field" />
			</div>
			<div class="entisc-faq-field">
				<label><?php esc_html_e( 'Answer:', 'entity-schema' ); ?></label>
				<div class="entisc-faq-answer-toolbar">
					<button type="button" class="button button-small entisc-insert-link" title="<?php esc_attr_e( 'Insert Link', 'entity-schema' ); ?>"><span class="dashicons dashicons-admin-links"></span></button>
					<button type="button" class="button button-small entisc-remove-link" title="<?php esc_attr_e( 'Remove Link', 'entity-schema' ); ?>"><span class="dashicons dashicons-editor-unlink"></span></button>
				</div>
				<textarea name="entisc_faqs[<?php echo esc_attr( $index ); ?>][answer]" class="entisc-faq-answer-field"><?php echo esc_textarea( $answer ); ?></textarea>
			</div>
		</div>
			<?php
		}

		/**
		 * Render a section heading row.
		 *
		 * @since 2.0.0
		 * @param int   $index The item index number.
		 * @param array $item  The heading data array.
		 */
		private function render_heading_row( $index, $item ) {
			$text = isset( $item['text'] ) ? $item['text'] : '';
			?>
		<div class="entisc-faq-item entisc-faq-type-heading" data-type="heading">
			<h4>
				<span class="entisc-faq-drag-handle" title="<?php esc_attr_e( 'Drag to reorder', 'entity-schema' ); ?>">⋮⋮</span>
				<span class="entisc-faq-number"><?php esc_html_e( 'Section Heading', 'entity-schema' ); ?></span>
				<a href="#" class="entisc-remove-faq"><?php esc_html_e( 'Remove', 'entity-schema' ); ?></a>
			</h4>
			<input type="hidden" name="entisc_faqs[<?php echo esc_attr( $index ); ?>][type]" value="heading" class="entisc-faq-type-field" />
			<div class="entisc-faq-field">
				<label><?php esc_html_e( 'Heading Text:', 'entity-schema' ); ?></label>
				<input type="text" name="entisc_faqs[<?php echo esc_attr( $index ); ?>][text]" value="<?php echo esc_attr( $text ); ?>" class="entisc-faq-heading-field" placeholder="<?php esc_attr_e( 'e.g., Getting Started, Features, etc.', 'entity-schema' ); ?>" />
			</div>
		</div>
			<?php
		}

		/**
		 * Save FAQ metabox data.
		 *
		 * Validates and saves FAQ questions and answers. Includes security checks
		 * for nonce verification, autosave, and user capabilities.
		 *
		 * @since 1.0.0
		 * @param int     $post_id The post ID.
		 * @param WP_Post $post    The post object.
		 */
		public function save_faq_metabox( $post_id, $post ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
			// Security checks.
			if ( ! isset( $_POST['entisc_faq_metabox_nonce'] ) ) {
				return;
			}

			if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['entisc_faq_metabox_nonce'] ) ), 'entisc_faq_metabox' ) ) {
				return;
			}

			if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
				return;
			}

			if ( ! current_user_can( 'edit_post', $post_id ) ) {
				return;
			}

			// Save FAQ data (supports both FAQ items and section headings).
			if ( isset( $_POST['entisc_faqs'] ) && is_array( $_POST['entisc_faqs'] ) ) {
				$faqs = array();
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is sanitized individually below
				$raw_faqs = wp_unslash( $_POST['entisc_faqs'] );

				foreach ( $raw_faqs as $item ) {
					// Determine item type - default to 'faq' for backward compatibility.
					$type = isset( $item['type'] ) ? sanitize_text_field( $item['type'] ) : 'faq';

					if ( 'heading' === $type ) {
						// Save heading item if it has text.
						if ( ! empty( $item['text'] ) ) {
							$faqs[] = array(
								'type' => 'heading',
								'text' => sanitize_text_field( $item['text'] ),
							);
						}
					} elseif ( ! empty( $item['question'] ) && ! empty( $item['answer'] ) ) {
						// Save FAQ item if both question and answer have content.
						$faqs[] = array(
							'type'     => 'faq',
							'question' => sanitize_text_field( $item['question'] ),
							'answer'   => wp_kses_post( $item['answer'] ), // Allow basic HTML in answers.
						);
					}
				}

				update_post_meta( $post_id, 'entisc_faqs', $faqs );
			} else {
				delete_post_meta( $post_id, 'entisc_faqs' );
			}

			// Per-post display overrides. "Default (site setting)" submits '' and
			// DELETES the meta key (no orphan rows) — get_post_meta() then returns
			// '' and the shortcode resolver falls through to the Tools default.
			// Invalid values are treated identically to Default.
			$style_in = isset( $_POST['entisc_faq_style'] ) ? sanitize_text_field( wp_unslash( $_POST['entisc_faq_style'] ) ) : '';
			if ( in_array( $style_in, Entisc_Settings::valid_faq_styles(), true ) ) {
				update_post_meta( $post_id, 'entisc_faq_style', $style_in );
			} else {
				delete_post_meta( $post_id, 'entisc_faq_style' );
			}

			$level_in = isset( $_POST['entisc_faq_heading_level'] ) ? sanitize_text_field( wp_unslash( $_POST['entisc_faq_heading_level'] ) ) : '';
			if ( in_array( $level_in, Entisc_Settings::valid_faq_heading_levels(), true ) ) {
				update_post_meta( $post_id, 'entisc_faq_heading_level', $level_in );
			} else {
				delete_post_meta( $post_id, 'entisc_faq_heading_level' );
			}

			// Invalidate FAQ schema cache for this post (performance optimization).
			delete_transient( 'entisc_faq_schema_' . $post_id );
		}

		/**
		 * Get theme primary/accent color.
		 */
		private function get_theme_primary_color() {
			// Try common theme mods.
			$color = get_theme_mod( 'accent_color' );
			if ( ! empty( $color ) ) {
				return $color;
			}

			$color = get_theme_mod( 'primary_color' );
			if ( ! empty( $color ) ) {
				return $color;
			}

			// Try to get from theme.json (WordPress 5.9+).
			if ( function_exists( 'wp_get_global_settings' ) ) {
				$settings = wp_get_global_settings();
				if ( isset( $settings['color']['palette']['theme'] ) && is_array( $settings['color']['palette']['theme'] ) ) {
					foreach ( $settings['color']['palette']['theme'] as $palette_color ) {
						if ( is_array( $palette_color ) && isset( $palette_color['slug'] ) &&
						( strpos( $palette_color['slug'], 'primary' ) !== false ||
						strpos( $palette_color['slug'], 'accent' ) !== false ) ) {
							return $palette_color['color'];
						}
					}
				}
			}

			// Fallback to WordPress blue.
			return '#0073aa';
		}

		/**
		 * Get theme background color.
		 */
		private function get_theme_bg_color() {
			// Try theme mod.
			$color = get_theme_mod( 'background_color' );
			if ( ! empty( $color ) ) {
				return '#' . ltrim( $color, '#' );
			}

			// Try to get from theme.json.
			if ( function_exists( 'wp_get_global_settings' ) ) {
				$settings = wp_get_global_settings();
				if ( isset( $settings['color']['palette']['theme'] ) && is_array( $settings['color']['palette']['theme'] ) ) {
					foreach ( $settings['color']['palette']['theme'] as $palette_color ) {
						if ( is_array( $palette_color ) && isset( $palette_color['slug'] ) &&
						( strpos( $palette_color['slug'], 'background' ) !== false ||
						strpos( $palette_color['slug'], 'base' ) !== false ) ) {
							return $palette_color['color'];
						}
					}
				}
			}

			// Fallback to light gray.
			return '#f9f9f9';
		}

		/**
		 * Get theme text color.
		 */
		private function get_theme_text_color() {
			// Try theme mod.
			$color = get_theme_mod( 'text_color' );
			if ( ! empty( $color ) ) {
				return '#' . ltrim( $color, '#' );
			}

			// Try to get from theme.json.
			if ( function_exists( 'wp_get_global_settings' ) ) {
				$settings = wp_get_global_settings();
				if ( isset( $settings['color']['palette']['theme'] ) && is_array( $settings['color']['palette']['theme'] ) ) {
					foreach ( $settings['color']['palette']['theme'] as $palette_color ) {
						if ( is_array( $palette_color ) && isset( $palette_color['slug'] ) &&
						( strpos( $palette_color['slug'], 'foreground' ) !== false ||
						strpos( $palette_color['slug'], 'contrast' ) !== false ) ) {
							return $palette_color['color'];
						}
					}
				}
			}

			// Fallback to dark gray.
			return '#333333';
		}

		/**
		 * Adjust color brightness for hover states.
		 *
		 * @param string $hex     The hex color value.
		 * @param int    $percent The brightness adjustment percentage.
		 * @return string Adjusted hex color.
		 */
		private function adjust_color_brightness( $hex, $percent ) {
			$hex = ltrim( $hex, '#' );

			if ( strlen( $hex ) === 3 ) {
				$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
			}

			$r = hexdec( substr( $hex, 0, 2 ) );
			$g = hexdec( substr( $hex, 2, 2 ) );
			$b = hexdec( substr( $hex, 4, 2 ) );

			$r = (int) round( max( 0, min( 255, $r + ( $r * $percent / 100 ) ) ) );
			$g = (int) round( max( 0, min( 255, $g + ( $g * $percent / 100 ) ) ) );
			$b = (int) round( max( 0, min( 255, $b + ( $b * $percent / 100 ) ) ) );

			return '#' . str_pad( dechex( $r ), 2, '0', STR_PAD_LEFT )
					. str_pad( dechex( $g ), 2, '0', STR_PAD_LEFT )
					. str_pad( dechex( $b ), 2, '0', STR_PAD_LEFT );
		}

		/**
		 * Generate FAQ schema for a post.
		 *
		 * @param int $post_id The post ID.
		 * @return array|null The FAQ schema array or null.
		 */
		public function generate_faq_schema( $post_id ) {
			$faqs = get_post_meta( $post_id, 'entisc_faqs', true );

			if ( empty( $faqs ) || ! is_array( $faqs ) ) {
				return null;
			}

			$main_entity = array();

			foreach ( $faqs as $item ) {
				// Determine item type - default to 'faq' for backward compatibility.
				$type = isset( $item['type'] ) ? $item['type'] : 'faq';

				// Skip headings - they are not part of FAQPage schema.
				if ( 'heading' === $type ) {
					continue;
				}

				// Skip items without question or answer.
				if ( empty( $item['question'] ) || empty( $item['answer'] ) ) {
					continue;
				}

				// Filter answer HTML to only tags Google allows in FAQ structured data.
				$allowed_schema_tags = array(
					'a'      => array( 'href' => array() ),
					'b'      => array(),
					'strong' => array(),
					'em'     => array(),
					'br'     => array(),
					'p'      => array(),
					'ol'     => array(),
					'ul'     => array(),
					'li'     => array(),
				);

				$main_entity[] = array(
					'@type'          => 'Question',
					'name'           => $item['question'],
					'acceptedAnswer' => array(
						'@type' => 'Answer',
						'text'  => wp_kses( $item['answer'], $allowed_schema_tags ),
					),
				);
			}

			if ( empty( $main_entity ) ) {
				return null;
			}

			return array(
				'@context'   => 'https://schema.org',
				'@type'      => 'FAQPage',
				'mainEntity' => $main_entity,
			);
		}

		/**
		 * Check if post has Entity Schema FAQ data.
		 *
		 * @param int $post_id The post ID.
		 * @return bool Whether the post has FAQ data.
		 */
		public function has_entisc_faqs( $post_id ) {
			if ( ! $post_id ) {
				return false;
			}

			$faqs = get_post_meta( $post_id, 'entisc_faqs', true );
			return ! empty( $faqs ) && is_array( $faqs );
		}

		/**
		 * FAQ Shortcode.
		 *
		 * @param array $atts Shortcode attributes.
		 * @return string The FAQ HTML output.
		 */
		public function faq_shortcode( $atts ) {
			global $post;

			if ( ! $post ) {
				return '';
			}

			// Get FAQ data.
			$faqs = get_post_meta( $post->ID, 'entisc_faqs', true );

			if ( empty( $faqs ) || ! is_array( $faqs ) ) {
				return '';
			}

			// Get theme colors as defaults.
			$theme_primary = $this->get_theme_primary_color();
			$theme_bg      = $this->get_theme_bg_color();
			$theme_text    = $this->get_theme_text_color();

			// Heading text colour is only emitted when the shortcode asks for it;
			// otherwise the theme's own heading colour applies (headings are
			// real hN elements, so the theme's cascade must win, like the rest
			// of the heading typography).
			$text_color_set = is_array( $atts ) && isset( $atts['text_color'] ) && '' !== trim( (string) $atts['text_color'] );

			// Parse shortcode attributes (theme colors as defaults, allow manual
			// override). style/heading_level default to '' — only an EXPLICITLY
			// written attribute counts as an override; the built-in defaults
			// (list/h3) live in layer 4 of resolve_faq_display(), otherwise the
			// post-meta and Tools-page layers would be unreachable.
			$atts = shortcode_atts(
				array(
					'style'         => '',
					'heading_level' => '',
					'accent_color'  => $theme_primary,
					'bg_color'      => $theme_bg,
					'text_color'    => $theme_text,
					'answer_bg'     => '#ffffff',
					'answer_text'   => '#666666',
				),
				$atts,
				'entisc_faq'
			);

			// Resolve display style + question heading level across the four
			// precedence layers (attr > post meta > Tools default > built-in).
			$display       = $this->resolve_faq_display( $atts, $post->ID );
			$style         = $display['style'];
			$heading_level = $display['heading_level'];

			// Store colors for use in CSS output.
			$this->faq_colors = array(
				'accent'       => sanitize_hex_color( $atts['accent_color'] ),
				'bg'           => sanitize_hex_color( $atts['bg_color'] ),
				'text'         => sanitize_hex_color( $atts['text_color'] ),
				'text_heading' => $text_color_set,
				'answer_bg'    => sanitize_hex_color( $atts['answer_bg'] ),
				'answer_text'  => sanitize_hex_color( $atts['answer_text'] ),
			);

			// Enqueue assets.
			$this->faq_shortcode_used = true;
			$this->enqueue_faq_frontend_assets();

			// Build output. $heading_level is whitelisted (h2|h3|h4) by the
			// resolver, so interpolating it as a tag name is safe.
			$output    = '<div class="entisc-faq-container entisc-faq-style-' . esc_attr( $style ) . '">';
			$faq_index = 0; // Track FAQ items separately for aria IDs.

			foreach ( $faqs as $item ) {
				// Determine item type - default to 'faq' for backward compatibility.
				$type = isset( $item['type'] ) ? $item['type'] : 'faq';

				if ( 'heading' === $type ) {
					// Render section heading as H2.
					if ( ! empty( $item['text'] ) ) {
						$output .= '<h2 class="entisc-faq-section-heading">' . esc_html( $item['text'] ) . '</h2>';
					}
				} else {
					// Render FAQ item (backward compatible - items without type are treated as FAQs).
					if ( empty( $item['question'] ) || empty( $item['answer'] ) ) {
						continue;
					}

					$output .= '<div class="entisc-faq-item">';

					if ( 'accordion' === $style ) {
						// ARIA Authoring Practices accordion pattern: heading
						// wraps the toggle button. The .entisc-faq-question
						// class stays on the BUTTON so the frontend JS selector
						// and existing custom CSS keep working; the answer is
						// located by aria-controls/id (no DOM traversal).
						$output .= '<' . $heading_level . ' class="entisc-faq-heading"><button class="entisc-faq-question" aria-expanded="false" aria-controls="entisc-faq-answer-' . $faq_index . '">';
						$output .= '<span class="entisc-faq-question-text">' . esc_html( $item['question'] ) . '</span>';
						$output .= '<span class="entisc-faq-icon" aria-hidden="true">+</span>';
						$output .= '</button></' . $heading_level . '>';
						$output .= '<div class="entisc-faq-answer" id="entisc-faq-answer-' . $faq_index . '" hidden>';
						$output .= '<div class="entisc-faq-answer-content">' . wpautop( wp_kses_post( $item['answer'] ) ) . '</div>';
						$output .= '</div>';
					} else {
						// list/minimal: answers are always visible, so the
						// question is a plain heading — no button, no hidden
						// attribute, no ARIA toggle plumbing (a non-interactive
						// "button, collapsed" is wrong for AT users).
						$output .= '<' . $heading_level . ' class="entisc-faq-question">' . esc_html( $item['question'] ) . '</' . $heading_level . '>';
						$output .= '<div class="entisc-faq-answer">';
						$output .= '<div class="entisc-faq-answer-content">' . wpautop( wp_kses_post( $item['answer'] ) ) . '</div>';
						$output .= '</div>';
					}

					$output .= '</div>';

					++$faq_index;
				}
			}

			$output .= '</div>';

			return $output;
		}

		/**
		 * Resolve the FAQ display style and question heading level across the
		 * four precedence layers — first VALID value wins:
		 *
		 *   1. shortcode attribute (style / heading_level)
		 *   2. post meta          (entisc_faq_style / entisc_faq_heading_level)
		 *   3. entisc_settings    (faq_style / faq_heading_level, Tools page)
		 *   4. built-in           (list / h3)
		 *
		 * Whitelist enforcement happens HERE at every layer (not only at write
		 * time): an invalid value at any layer is treated as empty and falls
		 * through, never clamped sideways.
		 *
		 * @param array $atts    Shortcode atts after shortcode_atts() ('' = absent).
		 * @param int   $post_id Post ID for the meta layer.
		 * @return array { style: string, heading_level: string }
		 */
		private function resolve_faq_display( $atts, $post_id ) {
			$settings = get_option( 'entisc_settings', array() );
			$settings = is_array( $settings ) ? $settings : array();

			$pick = static function ( $layers, $valid, $fallback ) {
				foreach ( $layers as $value ) {
					if ( is_string( $value ) && in_array( $value, $valid, true ) ) {
						return $value;
					}
				}
				return $fallback;
			};

			return array(
				'style'         => $pick(
					array(
						$atts['style'] ?? '',
						get_post_meta( $post_id, 'entisc_faq_style', true ),
						$settings['faq_style'] ?? '',
					),
					Entisc_Settings::valid_faq_styles(),
					'list'
				),
				'heading_level' => $pick(
					array(
						$atts['heading_level'] ?? '',
						get_post_meta( $post_id, 'entisc_faq_heading_level', true ),
						$settings['faq_heading_level'] ?? '',
					),
					Entisc_Settings::valid_faq_heading_levels(),
					'h3'
				),
			);
		}

		/**
		 * Register FAQ frontend assets (called on wp_enqueue_scripts)
		 * Assets are registered but only enqueued when shortcode is used.
		 */
		public function enqueue_faq_assets() {
			// Register (but don't enqueue) base FAQ styles - will be enqueued when shortcode runs.
			wp_register_style(
				'entisc-faq-frontend',
				plugins_url( 'assets/css/entisc-faq-frontend.css', __FILE__ ),
				array(),
				defined( 'ENTISC_VERSION' ) ? ENTISC_VERSION : '2.1.0'
			);

			// Register FAQ accordion JavaScript.
			wp_register_script(
				'entisc-faq-frontend',
				plugins_url( 'assets/js/entisc-faq-frontend.js', __FILE__ ),
				array(),
				defined( 'ENTISC_VERSION' ) ? ENTISC_VERSION : '2.1.0',
				true
			);

			// Hook footer output for late styles.
			add_action( 'wp_footer', array( $this, 'output_faq_footer_styles' ), 5 );
		}

		/**
		 * Enqueue FAQ assets when shortcode is used.
		 */
		private function enqueue_faq_frontend_assets() {
			// Enqueue the registered assets.
			wp_enqueue_style( 'entisc-faq-frontend' );
			wp_enqueue_script( 'entisc-faq-frontend' );
		}

		/**
		 * Output FAQ styles in footer (for shortcodes that run after wp_head)
		 */
		public function output_faq_footer_styles() {
			if ( ! $this->faq_shortcode_used ) {
				return;
			}

			// Add inline styles and print them.
			$this->output_faq_dynamic_styles();

			// Print styles that were enqueued after wp_head.
			wp_print_styles( 'entisc-faq-frontend' );
		}

		/**
		 * Output dynamic FAQ color styles using wp_add_inline_style.
		 * Base styles are in assets/css/entisc-faq-frontend.css.
		 */
		public function output_faq_dynamic_styles() {
			if ( ! $this->faq_shortcode_used ) {
				return;
			}

			// Get colors (set by shortcode).
			$colors = ! empty( $this->faq_colors ) ? $this->faq_colors : array(
				'accent'      => '#0073aa',
				'bg'          => '#f9f9f9',
				'text'        => '#333333',
				'answer_bg'   => '#ffffff',
				'answer_text' => '#666666',
			);

			// Calculate derived colors.
			$accent_light = $this->adjust_color_brightness( $colors['accent'], 40 );
			$bg_hover     = $this->adjust_color_brightness( $colors['bg'], -10 );

			// Heading elements (section heading, list/minimal question headings)
			// only get a colour when the shortcode's text_color attribute was
			// written. Otherwise the theme's heading colour applies.
			$heading_color = ! empty( $colors['text_heading'] ) ? '
    color: ' . esc_attr( $colors['text'] ) . ';' : '';

			// Build dynamic color CSS only.
			$dynamic_css = '
/* Dynamic colors - Section Heading */
.entisc-faq-section-heading {
    border-bottom: 2px solid ' . esc_attr( $colors['accent'] ) . ';' . $heading_color . '
}

/* Dynamic colors - Accordion Style */
.entisc-faq-style-accordion .entisc-faq-item {
    border-color: ' . esc_attr( $accent_light ) . ';
}
.entisc-faq-style-accordion .entisc-faq-question {
    background: ' . esc_attr( $colors['bg'] ) . ';
    color: ' . esc_attr( $colors['text'] ) . ';
}
.entisc-faq-style-accordion .entisc-faq-question:hover {
    background: ' . esc_attr( $bg_hover ) . ';
}
.entisc-faq-style-accordion .entisc-faq-question:focus {
    outline: 2px solid ' . esc_attr( $colors['accent'] ) . ';
    outline-offset: -2px;
}
.entisc-faq-style-accordion .entisc-faq-answer-content {
    background: ' . esc_attr( $colors['answer_bg'] ) . ';
    color: ' . esc_attr( $colors['answer_text'] ) . ';
}';

			$dynamic_css .= '
/* Dynamic colors - List Style */' . ( '' !== $heading_color ? '
.entisc-faq-style-list .entisc-faq-question {' . $heading_color . '
}' : '' ) . '
.entisc-faq-style-list .entisc-faq-answer-content {
    color: ' . esc_attr( $colors['answer_text'] ) . ';
}

/* Dynamic colors - Minimal Style */
.entisc-faq-style-minimal .entisc-faq-question {
    border-bottom-color: ' . esc_attr( $accent_light ) . ';' . $heading_color . '
}
.entisc-faq-style-minimal .entisc-faq-answer-content {
    color: ' . esc_attr( $colors['answer_text'] ) . ';
}';

			// Use wp_add_inline_style to properly add dynamic styles.
			wp_add_inline_style( 'entisc-faq-frontend', $dynamic_css );
		}
	}

	// Initialize the plugin.
	new Entity_Schema();

} // End of Freemius auto-deactivation else block
