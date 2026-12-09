<?php
/**
 * Universal Schema Builder Template.
 *
 * Flexible template for every business type in the catalog (see
 * Entisc_Admin_UI::get_business_types()) — professional services, retail
 * stores, and most standard business models.
 *
 * @package Entity_Schema
 * @since 1.0.0
 * @license GPL-2.0+
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Universal schema builder template.
 *
 * Flexible template for every business type in the catalog.
 */
class Entisc_Universal_Template extends Entisc_Base_Template {

	/**
	 * Maximum number of additional business types (so 4 @type entries total,
	 * including the primary). Enforced in the multi-select UI (options disable
	 * at the cap) and in validate_settings() (array_slice belt-and-suspenders,
	 * applied AFTER filtering so stripped entries never consume slots).
	 *
	 * @var int
	 */
	const MAX_ADDITIONAL_TYPES = 3;

	/**
	 * Template identifier.
	 *
	 * @var string
	 */
	protected $template_id = 'universal';

	/**
	 * Template display name.
	 *
	 * @var string
	 */
	protected $template_name = 'Universal Schema Builder';

	/**
	 * Template description. Placeholder only: the constructor rewrites it with
	 * the count derived from the business-type catalog, so it can never drift
	 * from the real dropdown contents.
	 *
	 * @var string
	 */
	protected $template_description = 'Flexible template for your business type';

	/**
	 * Derive the catalog-count description before the base constructor runs
	 * its settings load. Entisc_Admin_UI is required at plugin boot in
	 * production; the fallback require keeps partial loads (standalone
	 * harness) working — same pattern as field_types().
	 */
	public function __construct() {
		if ( ! class_exists( 'Entisc_Admin_UI' ) ) {
			require_once dirname( __DIR__ ) . '/includes/class-entisc-admin-ui.php';
		}
		$this->template_description = sprintf(
			'Flexible template for %d+ business types',
			Entisc_Admin_UI::business_type_count()
		);
		parent::__construct();
	}

	/**
	 * Settings option name.
	 *
	 * @var string
	 */
	protected $option_name = 'entisc_schema_data';

	/**
	 * Get default settings structure.
	 *
	 * @return array Default settings.
	 */
	protected function get_default_settings() {
		// Every registry key defaults to '' so the type-conditional fields can
		// never become orphan keys (stored but absent from defaults/sanitizer).
		$type_conditional_defaults = array_fill_keys( array_keys( self::type_conditional_fields() ), '' );

		return $type_conditional_defaults + $this->founders_default_settings() + $this->team_default_settings() + array(
			// Business Information.
			'has_physical_location'     => 'yes', // Default to yes - most users are local businesses.
			'business_type'             => 'LocalBusiness',
			'custom_business_type'      => '',
			// Extra Schema.org types emitted alongside the primary type on each
			// location node's @type (e.g. Restaurant + BarOrPub). Output-only:
			// template routing always reads the scalar business_type.
			'additional_business_types' => array(),
			'business_name'             => '',
			'legal_name'                => '',
			'description'               => '',
			'url'                       => '',
			'logo_id'                   => '',
			'logo'                      => '',
			'image_id'                  => '',
			'image'                     => '',
			'additional_images'         => array(),

			// Locations (using base class structure).
			'locations'                 => array(),

			// Service Areas.
			'service_areas'             => array(),

			// Services.
			'services'                  => array(),
			'price_currency'            => 'USD',

			// Social Profiles.
			'social_profiles'           => array(
				'facebook'  => '',
				'twitter'   => '',
				'linkedin'  => '',
				'instagram' => '',
				'youtube'   => '',
			),

			// Contact Points.
			'contact_points'            => array(),

			// Aggregate Rating.
			'aggregate_rating'          => array(
				'rating_value' => '',
				'review_count' => '',
				'best_rating'  => '5',
				'worst_rating' => '1',
			),

			// Business Details.
			'payment_methods'           => array(),
			'price_range'               => '',
			'founding_date'             => '',
			'tax_id'                    => '',
			'duns_number'               => '',
			'email'                     => '',
			'phone'                     => '',
			'google_business_profile'   => '',
			// Organization-level entity links (feed org sameAs; distinct from
			// the per-service-area AdministrativeArea same_as rows).
			'wikipedia_url'             => '',
			'wikidata_url'              => '',
			'number_of_employees'       => '',
		);
	}

	/**
	 * Enqueue admin assets for this template.
	 *
	 * @return void
	 */
	protected function enqueue_admin_assets() {
		// Enqueue universal template admin JS.
		wp_enqueue_script(
			'entisc-universal-admin',
			plugins_url( 'assets/js/entisc-universal-admin.js', ENTISC_PLUGIN_DIR . '/entity-schema.php' ),
			array( 'jquery' ),
			defined( 'ENTISC_VERSION' ) ? ENTISC_VERSION : '2.1.0',
			true
		);

		// Pass dynamic data to JavaScript.
		$services      = isset( $this->settings['services'] ) ? $this->settings['services'] : array();
		$service_areas = isset( $this->settings['service_areas'] ) ? $this->settings['service_areas'] : array();
		wp_localize_script(
			'entisc-universal-admin',
			'entiscUniversalAdmin',
			array(
				'serviceIndex'          => ! empty( $services ) ? count( $services ) : 0,
				'serviceAreaIndex'      => ! empty( $service_areas ) ? count( $service_areas ) : 1,
				'optionName'            => $this->option_name,
				// Strings used by the admin script. 'dialogs' go to confirm()/
				// alert(); 'row' strings are inserted into the JS-built
				// service row markup, so they are escaped here.
				'i18n'                  => array(
					'dialogs' => array(
						'removeLocation'    => __( 'Remove this location?', 'entity-schema' ),
						'removeService'     => __( 'Remove this service/product?', 'entity-schema' ),
						'removeServiceArea' => __( 'Remove this service area?', 'entity-schema' ),
						'selectTypeFirst'   => __( 'Please select a business type first.', 'entity-schema' ),
						'switchConfirm'     => __( 'Switching templates changes which fields this form shows. Settings specific to your current template are kept and will return if you switch back. Per-location details the new template doesn\'t have, such as pharmacy hours or location images, will not be kept. Continue?', 'entity-schema' ),
						/* translators: %s: business type name */
						'saveWithType'      => __( 'Save with %s business type?', 'entity-schema' ),
						'infoPreserved'     => __( 'Your information will be preserved', 'entity-schema' ),
						'continueUniversal' => __( 'You\'ll continue using the Universal template', 'entity-schema' ),
						'continue'          => __( 'Continue?', 'entity-schema' ),
					),
					'row'     => array(
						'serviceName'            => esc_html__( 'Service/Product Name', 'entity-schema' ),
						'serviceNamePlaceholder' => esc_attr__( 'e.g., Managed IT Services, Computer Sales', 'entity-schema' ),
						'type'                   => esc_html__( 'Type', 'entity-schema' ),
						'service'                => esc_html__( 'Service', 'entity-schema' ),
						'product'                => esc_html__( 'Product', 'entity-schema' ),
						'typeHelp'               => esc_html__( 'Services are intangible (consulting, repairs). Products are tangible items or digital goods.', 'entity-schema' ),
						'description'            => esc_html__( 'Description', 'entity-schema' ),
						'price'                  => esc_html__( 'Price (optional)', 'entity-schema' ),
						'pricePlaceholder'       => esc_attr__( 'e.g., 99.99', 'entity-schema' ),
						'priceHelp'              => esc_html__( 'Enter a number, e.g., 99.99 or 99,99. Leave blank if the price varies. Uses the currency set above.', 'entity-schema' ),
						'image'                  => esc_html__( 'Image', 'entity-schema' ),
						'selectFromMedia'        => esc_html__( 'Select from Media Library', 'entity-schema' ),
						'deleteImage'            => esc_html__( 'Delete Image', 'entity-schema' ),
						'imageHelp'              => esc_html__( 'An image of this product or service.', 'entity-schema' ),
						'serviceUrl'             => esc_html__( 'Service URL (optional)', 'entity-schema' ),
						'serviceUrlHelp'         => esc_html__( 'Set this to the page about this item. Entity Schema outputs a standalone Product or Service node on that page, including the price if you\'ve entered one. If the page is a WooCommerce product, leave this blank; WooCommerce already outputs Product markup there.', 'entity-schema' ),
						'category'               => esc_html__( 'Category (optional)', 'entity-schema' ),
						'removeService'          => esc_html__( 'Remove Service/Product', 'entity-schema' ),
					),
				),
				// type => "Healthcare" etc., derived from the dropdown so the
				// switch-template dialog names the same destination routing uses.
				'specializedTemplates'  => Entisc_Admin_UI::specialized_template_labels(),
				// Primaries that disable additional types: the multi-select
				// hides (and clears) when the primary is one of these.
				// validate_settings() empties the stored set for the same
				// list. Education-group types are deliberately absent — an
				// edu primary may carry additional types (key name kept for
				// JS compatibility; the list is no longer the full org side).
				'orgSideTypes'          => self::additional_types_blocked_primaries(),
				// Selection cap for the additional-types multi-select; mirrors
				// the array_slice guard in validate_settings().
				'maxAdditionalTypes'    => self::MAX_ADDITIONAL_TYPES,
				// field key => applicable business types, for the generic
				// show/hide handler over [data-entisc-conditional-field]
				// wrappers. array_values() so JSON encodes as arrays.
				'typeConditionalFields' => array_map(
					function ( $field_def ) {
						return array_values( self::field_types( $field_def ) );
					},
					self::type_conditional_fields()
				),
			)
		);
	}

	/**
	 * Render settings form.
	 *
	 * @return void
	 */
	public function render_settings() {
		$data = $this->settings;

		// Enqueue universal template admin scripts.
		$this->enqueue_admin_assets();

		?>
		<!-- Business Information -->
		<div class="entisc-section">
			<h2><?php esc_html_e( 'Business Information', 'entity-schema' ); ?></h2>

			<!-- Business Type Selector -->
			<div style="background: #f9f9f9; border: 1px solid #ddd; padding: 15px; margin-bottom: 20px; border-radius: 4px;">
				<h3 style="margin-top: 0; display: flex; align-items: center; gap: 8px;">
					<span style="font-size: 20px;">🏢</span>
					<span><?php esc_html_e( 'Business Type', 'entity-schema' ); ?></span>
				</h3>

				<?php
				// Inactive entitlement with a stored Pro type: the type is shown
				// locked and re-submitted unchanged, so saving the fallback form
				// can never overwrite it (also enforced in sanitize_schema_data()).
				$locked_pro_type = ( ! Entisc_Pro_State::is_active() && Entisc_Pro_State::is_pro_type( $data['business_type'] ) )
					? $data['business_type']
					: '';
				if ( '' !== $locked_pro_type ) :
					$locked_pro_label = $locked_pro_type;
					foreach ( Entisc_Admin_UI::get_business_types( true ) as $locked_group_types ) {
						if ( isset( $locked_group_types[ $locked_pro_type ] ) ) {
							$locked_pro_label = $locked_group_types[ $locked_pro_type ];
							break;
						}
					}
					?>
				<input type="hidden" name="<?php echo esc_attr( $this->option_name ); ?>[business_type]" value="<?php echo esc_attr( $locked_pro_type ); ?>">
				<select id="entisc-business-type"
					class="entisc-business-type-dropdown entisc-locked-business-type"
					style="max-width: 400px; height: 38px; margin-bottom: 10px;"
					disabled>
					<option value="<?php echo esc_attr( $locked_pro_type ); ?>" selected><?php echo esc_html( Entisc_Admin_UI::business_type_label( $locked_pro_type, $locked_pro_label ) ); ?></option>
				</select>
				<p class="description" style="margin-top: 5px; color: #666; margin-bottom: 0;">
					<?php esc_html_e( 'This premium business type is preserved while premium features are inactive and cannot be changed here. Your site outputs LocalBusiness schema until your license is active again.', 'entity-schema' ); ?>
				</p>
				<?php else : ?>
				<div style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px;">
					<select name="<?php echo esc_attr( $this->option_name ); ?>[business_type]"
						id="entisc-business-type"
						class="entisc-business-type-dropdown"
						style="flex: 1; max-width: 400px; height: 38px;"
						required>
						<option value=""><?php esc_html_e( '-- Select Business Type --', 'entity-schema' ); ?></option>
						<?php
						$business_types = Entisc_Admin_UI::get_business_types();
						foreach ( $business_types as $group => $types ) :
							?>
						<optgroup label="<?php echo esc_attr( Entisc_Admin_UI::business_type_group_label( $group ) ); ?>">
							<?php foreach ( $types as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>"
								<?php selected( $data['business_type'], $value ); ?>>
								<?php echo esc_html( Entisc_Admin_UI::business_type_label( $value, $label ) ); ?>
							</option>
							<?php endforeach; ?>
						</optgroup>
						<?php endforeach; ?>
					</select>

					<button type="submit" name="entisc_switch_template" value="1" class="button" style="white-space: nowrap; height: 38px;">
						<?php esc_html_e( 'Switch Template →', 'entity-schema' ); ?>
					</button>
				</div>

				<p class="description" style="margin-top: 5px; color: #666; margin-bottom: 0;">
					<?php esc_html_e( 'Select the Schema.org type that best describes your business. Click "Switch Template" to apply specialized templates if needed.', 'entity-schema' ); ?>
				</p>
				<?php endif; ?>
			</div>

			<?php
			// Additional co-equal business types (multi-@type output, e.g. a
			// restaurant that is also a bar, or a preschool that is also a
			// childcare). Options come from the same source as the primary
			// dropdown, minus excluded-option types (non-edu org-side types,
			// bare 'Organization', and OnlineBusiness/OnlineStore — the
			// Education group IS offered) and types that route to specialized
			// templates.
			// The option matching the current primary renders disabled (not
			// omitted) so the JS can re-enable it when the primary changes
			// without a reload; validate_settings() dedups it regardless. The
			// whole field hides when the primary is a blocked-primary type
			// (a distinct policy that currently matches the option exclusion;
			// see additional_types_blocked_primaries()).
			$blocked_primaries   = self::additional_types_blocked_primaries();
			$excluded_options    = self::additional_types_excluded_options();
			$premium_types       = array_keys( Entisc_Admin_UI::get_business_template_map() );
			$selected_additional = ! empty( $data['additional_business_types'] ) && is_array( $data['additional_business_types'] )
				? $data['additional_business_types']
				: array();
			$primary_is_blocked  = in_array( $data['business_type'], $blocked_primaries, true );
			// At the cap, unselected options render disabled (selected ones stay
			// enabled so they can be deselected) — no-JS parity with the live
			// cap handling in entisc-universal-admin.js.
			$at_cap = count( $selected_additional ) >= self::MAX_ADDITIONAL_TYPES;
			?>
			<div class="entisc-field" id="entisc-additional-types-field" style="<?php echo esc_attr( $primary_is_blocked ? 'display:none;' : '' ); ?>">
				<label for="entisc-additional-business-types"><?php esc_html_e( 'Additional Business Types', 'entity-schema' ); ?></label>
				<select multiple
					id="entisc-additional-business-types"
					name="<?php echo esc_attr( $this->option_name ); ?>[additional_business_types][]"
					class="entisc-additional-types-select"
					size="8"
					style="max-width: 400px; width: 100%;">
					<?php
					foreach ( Entisc_Admin_UI::get_business_types() as $group => $types ) :
						// Drop excluded members first so a fully-excluded group
						// (e.g. Organization, Education, Healthcare, Nonprofit)
						// renders no empty optgroup.
						$eligible = array();
						foreach ( $types as $value => $label ) {
							if ( in_array( $value, $excluded_options, true )
								|| in_array( $value, $premium_types, true ) ) {
								continue;
							}
							$eligible[ $value ] = $label;
						}
						if ( empty( $eligible ) ) {
							continue;
						}
						?>
					<optgroup label="<?php echo esc_attr( Entisc_Admin_UI::business_type_group_label( $group ) ); ?>">
						<?php
						foreach ( $eligible as $value => $label ) :
							$is_selected = in_array( $value, $selected_additional, true );
							$is_disabled = $data['business_type'] === $value || ( $at_cap && ! $is_selected );
							?>
						<option value="<?php echo esc_attr( $value ); ?>"
							<?php selected( $is_selected ); ?>
							<?php disabled( $is_disabled ); ?>>
							<?php echo esc_html( Entisc_Admin_UI::business_type_label( $value, $label ) ); ?>
						</option>
						<?php endforeach; ?>
					</optgroup>
					<?php endforeach; ?>
				</select>
				<small><?php esc_html_e( 'Select up to 3 additional schema.org types that also describe this business (Ctrl/Cmd-click for multiple). Most businesses need only one type.', 'entity-schema' ); ?></small>
			</div>

			<div class="entisc-field">
				<label for="universal_custom_business_type"><?php esc_html_e( 'Custom Business Type', 'entity-schema' ); ?></label>
				<input type="text"
					id="universal_custom_business_type"
					name="<?php echo esc_attr( $this->option_name ); ?>[custom_business_type]"
					value="<?php echo esc_attr( $data['custom_business_type'] ); ?>"
					placeholder="<?php esc_attr_e( 'e.g., OnlineBusiness, MedicalClinic, ProfessionalService', 'entity-schema' ); ?>">
				<small><?php esc_html_e( 'Only use this if your business type isn\'t listed above. Must be a valid Schema.org type.', 'entity-schema' ); ?></small>
			</div>

			<div class="entisc-field">
				<label for="universal_business_name"><?php esc_html_e( 'Business Name *', 'entity-schema' ); ?></label>
				<input type="text"
					id="universal_business_name"
					name="<?php echo esc_attr( $this->option_name ); ?>[business_name]"
					value="<?php echo esc_attr( '' !== $data['business_name'] ? $data['business_name'] : get_bloginfo( 'name' ) ); ?>"
					required>
				<small><?php esc_html_e( 'The official name of your business (pre-filled from your site title until saved)', 'entity-schema' ); ?></small>
			</div>

			<div class="entisc-field">
				<label for="universal_legal_name"><?php esc_html_e( 'Legal Business Name', 'entity-schema' ); ?></label>
				<input type="text"
					id="universal_legal_name"
					name="<?php echo esc_attr( $this->option_name ); ?>[legal_name]"
					value="<?php echo esc_attr( $data['legal_name'] ); ?>">
				<small><?php esc_html_e( 'Official registered name if different from business name (optional)', 'entity-schema' ); ?></small>
			</div>

			<div class="entisc-field">
				<label for="universal_description"><?php esc_html_e( 'Business Description *', 'entity-schema' ); ?></label>
				<textarea id="universal_description"
					name="<?php echo esc_attr( $this->option_name ); ?>[description]"
					rows="4"><?php echo esc_textarea( $data['description'] ); ?></textarea>
				<small><?php esc_html_e( 'Brief description of your business (200-300 characters recommended)', 'entity-schema' ); ?></small>
			</div>

			<div class="entisc-field">
				<label for="universal_url"><?php esc_html_e( 'Website URL *', 'entity-schema' ); ?></label>
				<input type="url"
					id="universal_url"
					name="<?php echo esc_attr( $this->option_name ); ?>[url]"
					value="<?php echo esc_attr( '' !== $data['url'] ? $data['url'] : home_url() ); ?>">
				<small><?php esc_html_e( 'Pre-filled from your site address until saved', 'entity-schema' ); ?></small>
			</div>

			<div class="entisc-field-row">
				<div class="entisc-field">
					<label for="universal_phone"><?php esc_html_e( 'Primary Phone *', 'entity-schema' ); ?></label>
					<input type="tel"
						id="universal_phone"
						name="<?php echo esc_attr( $this->option_name ); ?>[phone]"
						value="<?php echo esc_attr( $data['phone'] ); ?>"
						placeholder="(505) 555-0100">
				</div>

				<div class="entisc-field">
					<label for="universal_email"><?php esc_html_e( 'Primary Email', 'entity-schema' ); ?></label>
					<input type="email"
						id="universal_email"
						name="<?php echo esc_attr( $this->option_name ); ?>[email]"
						value="<?php echo esc_attr( $data['email'] ); ?>"
						placeholder="info@yourbusiness.com">
				</div>
			</div>

			<?php
			// Type-specific conditional fields (registry-driven). Server-side
			// initial visibility mirrors the additional-types field pattern:
			// inline display:none when no current @type member matches, with the
			// live toggle handled by the generic JS handler (see
			// typeConditionalFields in enqueue_admin_assets()). Matching uses
			// the same type resolution as generate_schema(): custom type
			// overrides the primary, and additional types count (union).
			$current_node_types = array_merge(
				array( ! empty( $data['custom_business_type'] ) ? $data['custom_business_type'] : $data['business_type'] ),
				! empty( $data['additional_business_types'] ) && is_array( $data['additional_business_types'] )
					? array_values( $data['additional_business_types'] )
					: array()
			);
			foreach ( self::type_conditional_fields() as $field_key => $field_def ) :
				$field_visible = self::field_applies_to_types( self::field_types( $field_def ), $current_node_types[0], array_slice( $current_node_types, 1 ) );
				?>
			<div class="entisc-field entisc-type-conditional-field"
				data-entisc-conditional-field="<?php echo esc_attr( $field_key ); ?>"
				style="<?php echo esc_attr( $field_visible ? '' : 'display:none;' ); ?>">
				<?php
				// Translated strings for this field; the registry's own
				// (English) values are the fallback.
				$field_def = array_merge( $field_def, self::type_conditional_field_strings()[ $field_key ] ?? array() );
				?>
				<label for="universal_tcf_<?php echo esc_attr( $field_key ); ?>"><?php echo esc_html( $field_def['label'] ); ?></label>
				<?php if ( 'select' === $field_def['input'] ) : ?>
				<select id="universal_tcf_<?php echo esc_attr( $field_key ); ?>"
					name="<?php echo esc_attr( $this->option_name ); ?>[<?php echo esc_attr( $field_key ); ?>]">
					<?php foreach ( $field_def['options'] as $opt_value => $opt_label ) : ?>
					<option value="<?php echo esc_attr( $opt_value ); ?>" <?php selected( $data[ $field_key ] ?? '', $opt_value ); ?>><?php echo esc_html( $opt_label ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php else : ?>
				<input type="<?php echo esc_attr( in_array( $field_def['input'], array( 'url', 'time' ), true ) ? $field_def['input'] : 'text' ); ?>"
					id="universal_tcf_<?php echo esc_attr( $field_key ); ?>"
					name="<?php echo esc_attr( $this->option_name ); ?>[<?php echo esc_attr( $field_key ); ?>]"
					value="<?php echo esc_attr( $data[ $field_key ] ?? '' ); ?>"
					placeholder="<?php echo esc_attr( $field_def['placeholder'] ); ?>">
				<?php endif; ?>
				<small><?php echo esc_html( $field_def['help'] ); ?></small>
			</div>
			<?php endforeach; ?>

			<?php
			// Logo.
			$this->render_media_selector(
				'logo',
				__( 'Logo', 'entity-schema' ),
				$data['logo_id'],
				__( 'Square or horizontal logo, minimum 112x112 pixels', 'entity-schema' ),
				$data['logo'] ?? '',
				array(
					'dom_id'   => 'logo_id',
					'url_name' => $this->option_name . '[logo]',
					'id_name'  => $this->option_name . '[logo_id]',
				)
			);

			// Primary Image.
			$this->render_media_selector(
				'image',
				__( 'Primary Image', 'entity-schema' ),
				$data['image_id'],
				__( 'Main image representing your business', 'entity-schema' ),
				$data['image'] ?? '',
				array(
					'dom_id'   => 'image_id',
					'url_name' => $this->option_name . '[image]',
					'id_name'  => $this->option_name . '[image_id]',
				)
			);
			?>

			<div class="entisc-button-row" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd;">
				<button type="submit" class="button button-primary button-large">
					<span class="dashicons dashicons-saved" style="margin-top: 3px; color: #fff;"></span> <?php esc_html_e( 'Save All Changes', 'entity-schema' ); ?>
				</button>
			</div>
		</div>

		<!-- Physical Location Toggle -->
		<div class="entisc-section">
			<h2><?php esc_html_e( 'Business Type', 'entity-schema' ); ?></h2>
			<p><?php esc_html_e( 'Does your business have a physical location that customers can visit?', 'entity-schema' ); ?></p>

			<div class="entisc-field" style="background: #f9f9f9; padding: 15px; border-radius: 4px; border: 1px solid #ddd;">
				<label style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px; cursor: pointer;">
					<input type="radio"
						name="<?php echo esc_attr( $this->option_name ); ?>[has_physical_location]"
						value="yes"
						<?php checked( $data['has_physical_location'] ?? 'yes', 'yes' ); ?>
						class="entisc-location-toggle">
					<span style="font-weight: 500;">
						<span class="dashicons dashicons-store" style="color: #2271b1;"></span>
						<?php esc_html_e( 'Yes, customers visit my location(s)', 'entity-schema' ); ?>
					</span>
				</label>
				<p class="description" style="margin-left: 25px; margin-top: 0; color: #666;">
					<?php esc_html_e( 'Select this for retail stores, restaurants, offices, clinics, etc.', 'entity-schema' ); ?>
				</p>

				<label style="display: flex; align-items: center; gap: 10px; margin-top: 15px; cursor: pointer;">
					<input type="radio"
						name="<?php echo esc_attr( $this->option_name ); ?>[has_physical_location]"
						value="no"
						<?php checked( $data['has_physical_location'] ?? 'yes', 'no' ); ?>
						class="entisc-location-toggle">
					<span style="font-weight: 500;">
						<span class="dashicons dashicons-admin-site-alt3" style="color: #2271b1;"></span>
						<?php esc_html_e( 'No, I serve customers remotely or at their location', 'entity-schema' ); ?>
					</span>
				</label>
				<p class="description" style="margin-left: 25px; margin-top: 0; color: #666;">
					<?php esc_html_e( 'Select this for online-only, home service, or traveling businesses.', 'entity-schema' ); ?>
				</p>
			</div>

			<div class="entisc-button-row" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd;">
				<button type="submit" class="button button-primary button-large">
					<span class="dashicons dashicons-saved" style="margin-top: 3px; color: #fff;"></span> <?php esc_html_e( 'Save All Changes', 'entity-schema' ); ?>
				</button>
			</div>
		</div>

		<!-- Locations -->
		<div class="entisc-section entisc-locations-section" id="entisc-locations-section" style="<?php echo esc_attr( ( $data['has_physical_location'] ?? 'yes' ) === 'no' ? 'display: none;' : '' ); ?>">

			<h2><?php esc_html_e( 'Location', 'entity-schema' ); ?></h2>
			<p><?php esc_html_e( 'Enter your business location details.', 'entity-schema' ); ?></p>

				<?php
				$location = $data['locations'][0] ?? array();
				if ( ! is_array( $location ) ) {
					$location = array();
				}
				?>
				<div class="entisc-location-item" style="border: 2px solid #2271b1; padding: 20px; margin-bottom: 20px; border-radius: 8px; background: #f9f9f9;">
					<h3>
						<span class="dashicons dashicons-location" style="color: #2271b1;"></span>
						<?php esc_html_e( 'Your Location', 'entity-schema' ); ?>
					</h3>

					<div class="entisc-field">
						<label><?php esc_html_e( 'Location Name', 'entity-schema' ); ?></label>
						<input type="text" name="<?php echo esc_attr( $this->option_name ); ?>[locations][0][name]"
							value="<?php echo esc_attr( $location['name'] ?? '' ); ?>"
							placeholder="<?php esc_attr_e( 'e.g., Downtown Office, Main Store', 'entity-schema' ); ?>">
						<small><?php esc_html_e( 'Optional: Helps identify this location', 'entity-schema' ); ?></small>
					</div>

					<h4><?php esc_html_e( 'Address', 'entity-schema' ); ?></h4>

					<div class="entisc-field">
						<label><?php esc_html_e( 'Street Address *', 'entity-schema' ); ?></label>
						<input type="text" name="<?php echo esc_attr( $this->option_name ); ?>[locations][0][street_address]"
							value="<?php echo esc_attr( $location['street_address'] ?? '' ); ?>">
					</div>

					<div class="entisc-field-row">
						<div class="entisc-field">
							<label><?php esc_html_e( 'City *', 'entity-schema' ); ?></label>
							<input type="text" name="<?php echo esc_attr( $this->option_name ); ?>[locations][0][city]"
								value="<?php echo esc_attr( $location['city'] ?? '' ); ?>">
						</div>

						<div class="entisc-field">
							<label><?php esc_html_e( 'State/Province *', 'entity-schema' ); ?></label>
							<input type="text" name="<?php echo esc_attr( $this->option_name ); ?>[locations][0][state]"
								value="<?php echo esc_attr( $location['state'] ?? '' ); ?>" placeholder="NM">
						</div>
					</div>

					<div class="entisc-field-row">
						<div class="entisc-field">
							<label><?php esc_html_e( 'Postal Code *', 'entity-schema' ); ?></label>
							<input type="text" name="<?php echo esc_attr( $this->option_name ); ?>[locations][0][postal_code]"
								value="<?php echo esc_attr( $location['postal_code'] ?? '' ); ?>">
						</div>

						<div class="entisc-field">
							<label><?php esc_html_e( 'Country *', 'entity-schema' ); ?></label>
							<input type="text" name="<?php echo esc_attr( $this->option_name ); ?>[locations][0][country]"
								value="<?php echo esc_attr( $location['country'] ?? '' ); ?>" placeholder="US">
						</div>
					</div>

					<div class="entisc-field-row">
						<div class="entisc-field">
							<label><?php esc_html_e( 'Phone', 'entity-schema' ); ?></label>
							<input type="tel" name="<?php echo esc_attr( $this->option_name ); ?>[locations][0][phone]"
								value="<?php echo esc_attr( $location['phone'] ?? '' ); ?>" placeholder="(505) 555-0100">
						</div>

						<div class="entisc-field">
							<label><?php esc_html_e( 'Email', 'entity-schema' ); ?></label>
							<input type="email" name="<?php echo esc_attr( $this->option_name ); ?>[locations][0][email]"
								value="<?php echo esc_attr( $location['email'] ?? '' ); ?>">
						</div>
					</div>

					<h4><?php esc_html_e( 'Geo Coordinates (Optional but Recommended)', 'entity-schema' ); ?></h4>
					<p><small><?php esc_html_e( 'Add latitude and longitude for enhanced local search visibility.', 'entity-schema' ); ?> <a href="https://www.google.com/maps" target="_blank"><?php esc_html_e( 'Find coordinates on Google Maps', 'entity-schema' ); ?></a></small></p>

					<div class="entisc-field-row">
						<div class="entisc-field">
							<label><?php esc_html_e( 'Latitude', 'entity-schema' ); ?></label>
							<input type="text" name="<?php echo esc_attr( $this->option_name ); ?>[locations][0][latitude]"
								value="<?php echo esc_attr( $location['latitude'] ?? '' ); ?>">
						</div>
						<div class="entisc-field">
							<label><?php esc_html_e( 'Longitude', 'entity-schema' ); ?></label>
							<input type="text" name="<?php echo esc_attr( $this->option_name ); ?>[locations][0][longitude]"
								value="<?php echo esc_attr( $location['longitude'] ?? '' ); ?>">
						</div>
					</div>

					<div class="entisc-field">
						<label>
							<input type="checkbox" class="entisc-open-24-7-check" name="<?php echo esc_attr( $this->option_name ); ?>[locations][0][open_24_7]" value="1"
								<?php checked( ! empty( $location['open_24_7'] ) ); ?>>
							<?php esc_html_e( 'Open 24/7', 'entity-schema' ); ?>
						</label>
					</div>
					<div class="entisc-hours-wrap" style="<?php echo esc_attr( ! empty( $location['open_24_7'] ) ? 'display:none;' : '' ); ?>">
						<?php $this->render_hours_ui( 0, $location['hours'] ?? array() ); ?>
					</div>

					<?php
					$this->render_listing_profiles_field(
						$this->option_name . '[locations][0][listing_profiles]',
						$location['listing_profiles'] ?? array(),
						__( "Links to this location's pages on listing and review sites such as Yelp, TripAdvisor or Healthgrades. Social media profiles for the whole business go in the Social Media Profiles section.", 'entity-schema' )
					);
					?>
				</div>

			<?php $this->render_listing_profile_row_template(); ?>

			<div class="entisc-button-row" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd;">
				<button type="submit" class="button button-primary button-large">
					<span class="dashicons dashicons-saved" style="margin-top: 3px; color: #fff;"></span> <?php esc_html_e( 'Save All Changes', 'entity-schema' ); ?>
				</button>
			</div>
		</div>

		<!-- Service Area -->
		<div class="entisc-section">
			<h2><?php esc_html_e( 'Service Area', 'entity-schema' ); ?></h2>
			<p><?php esc_html_e( 'Define the geographic areas your business serves. This helps search engines understand your coverage area.', 'entity-schema' ); ?></p>
			<p><small><?php esc_html_e( 'Add each city, county, or state you serve as a separate entry. Multiple specific entries create stronger search signals than a single broad one.', 'entity-schema' ); ?></small></p>

			<div id="entisc-service-areas-container">
				<?php
				$service_areas = ! empty( $data['service_areas'] ) ? $data['service_areas'] : array( array() );
				foreach ( $service_areas as $sa_index => $area ) {
					$this->render_org_service_area_row( $sa_index, $area );
				}
				?>
			</div>
			<script type="text/template" id="entisc-org-sa-row-template">
				<?php $this->render_org_service_area_row( '{{INDEX}}', array() ); ?>
			</script>

			<div class="entisc-button-row">
				<button type="button" class="button button-secondary entisc-add-service-area">
					<span class="dashicons dashicons-plus-alt"></span> <?php esc_html_e( 'Add Service Area', 'entity-schema' ); ?>
				</button>
			</div>

			<div class="entisc-button-row" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd;">
				<button type="submit" class="button button-primary button-large">
					<span class="dashicons dashicons-saved" style="margin-top: 3px; color: #fff;"></span> <?php esc_html_e( 'Save All Changes', 'entity-schema' ); ?>
				</button>
			</div>
		</div>

		<!-- Services -->
		<div class="entisc-section">
			<h2><?php esc_html_e( 'Services / Products Offered', 'entity-schema' ); ?></h2>
			<p><?php esc_html_e( 'List the main services or product categories you offer (optional but recommended).', 'entity-schema' ); ?></p>

			<div class="entisc-info-box" style="background: #e7f3ff; padding: 12px; border-left: 4px solid #2271b1; margin-bottom: 15px;">
				<strong><?php esc_html_e( 'ℹ️ Service vs Product:', 'entity-schema' ); ?></strong>
				<ul style="margin: 8px 0 0 20px; font-size: 13px;">
					<li><strong><?php esc_html_e( 'Service', 'entity-schema' ); ?></strong> <?php esc_html_e( '- Things you do for customers (consulting, classes, repairs, appointments)', 'entity-schema' ); ?></li>
					<li><strong><?php esc_html_e( 'Product', 'entity-schema' ); ?></strong> <?php esc_html_e( '- Things customers purchase or own (physical goods, digital downloads, memberships)', 'entity-schema' ); ?></li>
				</ul>
			</div>

			<div class="entisc-field">
				<label for="entisc-price-currency"><?php esc_html_e( 'Currency', 'entity-schema' ); ?></label>
				<select id="entisc-price-currency" name="<?php echo esc_attr( $this->option_name ); ?>[price_currency]" style="width: 300px;">
					<?php
					$current_currency = self::resolve_price_currency( $data );
					foreach ( Entisc_Admin_UI::currency_codes() as $currency_code => $currency_name ) :
						?>
					<option value="<?php echo esc_attr( $currency_code ); ?>" <?php selected( $current_currency, $currency_code ); ?>><?php echo esc_html( $currency_code . ' - ' . Entisc_Admin_UI::currency_name( $currency_code, $currency_name ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<span class="description" style="display: block; margin-top: 5px; color: #646970;">
					<?php esc_html_e( 'Used for every price you enter below.', 'entity-schema' ); ?>
				</span>
			</div>

			<div class="entisc-services-container">
				<?php
				$services = ! empty( $data['services'] ) ? $data['services'] : array( array() );
				foreach ( $services as $index => $service ) :
					?>
				<div class="entisc-service-item" style="background: #f9f9f9; padding: 15px; margin-bottom: 10px; border-radius: 4px; border: 1px solid #ddd;">
					<div class="entisc-field">
						<label><?php esc_html_e( 'Service/Product Name', 'entity-schema' ); ?></label>
						<input type="text"
							name="<?php echo esc_attr( $this->option_name ); ?>[services][<?php echo esc_attr( $index ); ?>][name]"
							value="<?php echo esc_attr( $service['name'] ?? '' ); ?>"
							placeholder="<?php esc_attr_e( 'e.g., Managed IT Services, Computer Sales', 'entity-schema' ); ?>">
					</div>

					<div class="entisc-field">
						<label><?php esc_html_e( 'Type', 'entity-schema' ); ?></label>
						<select name="<?php echo esc_attr( $this->option_name ); ?>[services][<?php echo esc_attr( $index ); ?>][type]"
							style="width: 200px;">
							<option value="service" <?php selected( $service['type'] ?? 'service', 'service' ); ?>>
								<?php esc_html_e( 'Service', 'entity-schema' ); ?>
							</option>
							<option value="product" <?php selected( $service['type'] ?? 'service', 'product' ); ?>>
								<?php esc_html_e( 'Product', 'entity-schema' ); ?>
							</option>
						</select>
						<span class="description" style="display: block; margin-top: 5px; color: #646970;">
							<?php esc_html_e( 'Services are intangible (consulting, repairs). Products are tangible items or digital goods.', 'entity-schema' ); ?>
						</span>
					</div>

					<div class="entisc-field">
						<label><?php esc_html_e( 'Description', 'entity-schema' ); ?></label>
						<textarea name="<?php echo esc_attr( $this->option_name ); ?>[services][<?php echo esc_attr( $index ); ?>][description]"
							rows="2"
							placeholder="<?php esc_attr_e( 'Brief description of this service/product', 'entity-schema' ); ?>"><?php echo esc_textarea( $service['description'] ?? '' ); ?></textarea>
					</div>

					<div class="entisc-field">
						<label><?php esc_html_e( 'Price (optional)', 'entity-schema' ); ?></label>
						<input type="text"
							name="<?php echo esc_attr( $this->option_name ); ?>[services][<?php echo esc_attr( $index ); ?>][price]"
							value="<?php echo esc_attr( $service['price'] ?? '' ); ?>"
							placeholder="<?php esc_attr_e( 'e.g., 99.99', 'entity-schema' ); ?>"
							style="width: 150px;">
						<span class="description" style="display: inline-block; margin-left: 10px; color: #646970;">
							<?php esc_html_e( 'Enter a number, e.g., 99.99 or 99,99. Leave blank if the price varies. Uses the currency set above.', 'entity-schema' ); ?>
						</span>
					</div>

					<?php
					// Image field for this offering.
					$image_id = $service['image_id'] ?? '';
					// Prefer the persisted URL (set whether the user pasted manually or chose from
					// the media library); fall back to the attachment-ID lookup only if no URL is stored.
					$image_url = $service['image_url'] ?? '';
					if ( empty( $image_url ) && $image_id ) {
						$image_url = wp_get_attachment_image_url( $image_id, 'medium' );
					}
					?>
					<div class="entisc-field">
						<label><?php esc_html_e( 'Image', 'entity-schema' ); ?></label>
						<div class="entisc-media-field">
							<input type="url"
								id="service_image_<?php echo esc_attr( $index ); ?>_url"
								name="<?php echo esc_attr( $this->option_name ); ?>[services][<?php echo esc_attr( $index ); ?>][image_url]"
								value="<?php echo esc_attr( $image_url ?? '' ); ?>"
								class="entisc-media-url"
								data-id-field="#service_image_<?php echo esc_attr( $index ); ?>"
								data-preview="#service_image_<?php echo esc_attr( $index ); ?>-preview"
								placeholder="https://yoursite.com/image.jpg"
								style="width: 100%; max-width: 500px;">

							<input type="hidden"
								id="service_image_<?php echo esc_attr( $index ); ?>"
								name="<?php echo esc_attr( $this->option_name ); ?>[services][<?php echo esc_attr( $index ); ?>][image_id]"
								value="<?php echo esc_attr( $image_id ); ?>"
								class="entisc-media-id">

							<div style="margin-top: 8px;">
								<button type="button" class="button entisc-media-upload-btn"
									data-target="#service_image_<?php echo esc_attr( $index ); ?>"
									data-url-field="#service_image_<?php echo esc_attr( $index ); ?>_url">
									<?php echo $image_id ? esc_html__( 'Change Image', 'entity-schema' ) : esc_html__( 'Select from Media Library', 'entity-schema' ); ?>
								</button>
								<?php if ( $image_id ) : ?>
								<button type="button" class="button button-link-delete entisc-media-remove-btn"
									data-target="#service_image_<?php echo esc_attr( $index ); ?>"
									data-url-field="#service_image_<?php echo esc_attr( $index ); ?>_url">
									<?php esc_html_e( 'Delete Image', 'entity-schema' ); ?>
								</button>
								<?php endif; ?>
							</div>

							<div class="entisc-media-preview" id="service_image_<?php echo esc_attr( $index ); ?>-preview" style="margin-top: 10px;">
								<?php if ( $image_url ) : ?>
									<img src="<?php echo esc_url( $image_url ); ?>" alt="" style="max-width: 150px; height: auto; border: 1px solid #ddd; border-radius: 4px;">
								<?php endif; ?>
							</div>
						</div>
						<span class="description" style="display: block; margin-top: 5px; color: #646970;">
							<?php esc_html_e( 'An image of this product or service.', 'entity-schema' ); ?>
						</span>
					</div>

					<div class="entisc-field-row">
						<div class="entisc-field">
							<label><?php esc_html_e( 'Service URL (optional)', 'entity-schema' ); ?></label>
							<input type="url"
								name="<?php echo esc_attr( $this->option_name ); ?>[services][<?php echo esc_attr( $index ); ?>][url]"
								value="<?php echo esc_attr( $service['url'] ?? '' ); ?>"
								placeholder="<?php echo esc_url( home_url( '/services/service-name' ) ); ?>">
							<span class="description" style="display: block; margin-top: 5px; color: #646970;">
								<?php esc_html_e( 'Set this to the page about this item. Entity Schema outputs a standalone Product or Service node on that page, including the price if you\'ve entered one. If the page is a WooCommerce product, leave this blank; WooCommerce already outputs Product markup there.', 'entity-schema' ); ?>
							</span>
						</div>

						<div class="entisc-field">
							<label><?php esc_html_e( 'Category (optional)', 'entity-schema' ); ?></label>
							<input type="text"
								name="<?php echo esc_attr( $this->option_name ); ?>[services][<?php echo esc_attr( $index ); ?>][category]"
								value="<?php echo esc_attr( $service['category'] ?? '' ); ?>"
								placeholder="<?php esc_attr_e( 'e.g., IT Services, Sales', 'entity-schema' ); ?>">
						</div>
					</div>

					<?php if ( $index > 0 ) : ?>
					<button type="button" class="button button-small button-link-delete entisc-remove-service">
						<?php esc_html_e( 'Remove Service/Product', 'entity-schema' ); ?>
					</button>
					<?php endif; ?>
				</div>
				<?php endforeach; ?>
			</div>

			<div class="entisc-button-row">
				<button type="button" class="button button-secondary entisc-add-service">
					<span class="dashicons dashicons-plus-alt"></span> <?php esc_html_e( 'Add Service/Product', 'entity-schema' ); ?>
				</button>
			</div>

			<div class="entisc-button-row" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd;">
				<button type="submit" class="button button-primary button-large">
					<span class="dashicons dashicons-saved" style="margin-top: 3px; color: #fff;"></span> <?php esc_html_e( 'Save All Changes', 'entity-schema' ); ?>
				</button>
			</div>
		</div>

		<!-- Social Profiles -->
		<div class="entisc-section">
			<?php Entisc_Admin_UI::social_profile_fields( $data['social_profiles'], $this->option_name ); ?>

			<div class="entisc-field">
				<label for="entisc_wikipedia_url">
					<span class="dashicons dashicons-book-alt"></span>
					<?php esc_html_e( 'Wikipedia URL', 'entity-schema' ); ?>
				</label>
				<input type="url" id="entisc_wikipedia_url"
					name="<?php echo esc_attr( $this->option_name ); ?>[wikipedia_url]"
					value="<?php echo esc_attr( $data['wikipedia_url'] ?? '' ); ?>"
					placeholder="https://en.wikipedia.org/wiki/Your_Business">
				<small><?php esc_html_e( 'Your organization\'s Wikipedia article (any language edition). Added to sameAs.', 'entity-schema' ); ?></small>
			</div>

			<div class="entisc-field">
				<label for="entisc_wikidata_url">
					<span class="dashicons dashicons-database"></span>
					<?php esc_html_e( 'Wikidata URL', 'entity-schema' ); ?>
				</label>
				<input type="url" id="entisc_wikidata_url"
					name="<?php echo esc_attr( $this->option_name ); ?>[wikidata_url]"
					value="<?php echo esc_attr( $data['wikidata_url'] ?? '' ); ?>"
					placeholder="https://www.wikidata.org/wiki/Q123456">
				<small><?php esc_html_e( 'Your organization\'s Wikidata entity page (Q-item). Added to sameAs.', 'entity-schema' ); ?></small>
			</div>

			<div class="entisc-button-row" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd;">
				<button type="submit" class="button button-primary button-large">
					<span class="dashicons dashicons-saved" style="margin-top: 3px; color: #fff;"></span> <?php esc_html_e( 'Save All Changes', 'entity-schema' ); ?>
				</button>
			</div>
		</div>

		<!-- Google Business Profile -->
		<div class="entisc-section">
			<h2><?php esc_html_e( 'Google Business Profile', 'entity-schema' ); ?></h2>

			<?php $this->render_gbp_field( $data['google_business_profile'] ?? '', $this->gbp_org_help_args( $data ) ); ?>

			<div class="entisc-button-row" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd;">
				<button type="submit" class="button button-primary button-large">
					<span class="dashicons dashicons-saved" style="margin-top: 3px; color: #fff;"></span> <?php esc_html_e( 'Save All Changes', 'entity-schema' ); ?>
				</button>
			</div>
		</div>

		<?php $this->render_founders_section( $data ); ?>
		<?php $this->render_team_section( $data ); ?>

		<!-- Business Details -->
		<div class="entisc-section">
			<h2><?php esc_html_e( 'Additional Business Details', 'entity-schema' ); ?></h2>

			<?php Entisc_Admin_UI::payment_methods_fields( $data['payment_methods'], $this->option_name ); ?>

			<?php Entisc_Admin_UI::price_range_field( $data['price_range'], $this->option_name ); ?>

			<div class="entisc-field-row">
				<?php Entisc_Admin_UI::founding_date_field( $data['founding_date'], $this->option_name, 'universal_founding_date' ); ?>

				<div class="entisc-field">
					<label for="universal_tax_id"><?php esc_html_e( 'Tax ID / EIN', 'entity-schema' ); ?></label>
					<input type="text"
						id="universal_tax_id"
						name="<?php echo esc_attr( $this->option_name ); ?>[tax_id]"
						value="<?php echo esc_attr( $data['tax_id'] ); ?>"
						placeholder="12-3456789">
					<small><?php esc_html_e( 'Optional: US Tax ID or EIN', 'entity-schema' ); ?></small>
				</div>
			</div>

			<div class="entisc-field">
				<label for="entisc-number-of-employees"><?php esc_html_e( 'Number of Employees', 'entity-schema' ); ?></label>
				<select id="entisc-number-of-employees"
					name="<?php echo esc_attr( $this->option_name ); ?>[number_of_employees]"
					style="width: 200px;">
					<option value="" <?php selected( $data['number_of_employees'] ?? '', '' ); ?>>
						<?php esc_html_e( '-- Select Range --', 'entity-schema' ); ?>
					</option>
					<option value="1" <?php selected( $data['number_of_employees'] ?? '', '1' ); ?>>
						<?php esc_html_e( '1 (Solo)', 'entity-schema' ); ?>
					</option>
					<option value="2-10" <?php selected( $data['number_of_employees'] ?? '', '2-10' ); ?>>
						<?php esc_html_e( '2-10', 'entity-schema' ); ?>
					</option>
					<option value="11-50" <?php selected( $data['number_of_employees'] ?? '', '11-50' ); ?>>
						<?php esc_html_e( '11-50', 'entity-schema' ); ?>
					</option>
					<option value="51-200" <?php selected( $data['number_of_employees'] ?? '', '51-200' ); ?>>
						<?php esc_html_e( '51-200', 'entity-schema' ); ?>
					</option>
					<option value="201-500" <?php selected( $data['number_of_employees'] ?? '', '201-500' ); ?>>
						<?php esc_html_e( '201-500', 'entity-schema' ); ?>
					</option>
					<option value="501-1000" <?php selected( $data['number_of_employees'] ?? '', '501-1000' ); ?>>
						<?php esc_html_e( '501-1,000', 'entity-schema' ); ?>
					</option>
					<option value="1001-5000" <?php selected( $data['number_of_employees'] ?? '', '1001-5000' ); ?>>
						<?php esc_html_e( '1,001-5,000', 'entity-schema' ); ?>
					</option>
					<option value="5001+" <?php selected( $data['number_of_employees'] ?? '', '5001+' ); ?>>
						<?php esc_html_e( '5,001+', 'entity-schema' ); ?>
					</option>
				</select>
				<p class="description">
					<?php esc_html_e( 'Approximate number of employees. Helps establish organization size for search engines.', 'entity-schema' ); ?>
				</p>
			</div>

			<div class="entisc-button-row" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd;">
				<button type="submit" class="button button-primary button-large">
					<span class="dashicons dashicons-saved" style="margin-top: 3px; color: #fff;"></span> <?php esc_html_e( 'Save All Changes', 'entity-schema' ); ?>
				</button>
			</div>
		</div>
		<?php
	}

	/**
	 * Generate schema markup.
	 *
	 * @param array $context {
	 *     Optional. Per-page routing context.
	 *
	 *     @type string|null $location_filter      null = all locations; 'homepage' = locations with
	 *                                             blank or home-page URL; a URL string = only the
	 *                                             location(s) whose URL matches.
	 *     @type bool        $include_organization Whether to include the Organization node. Default true.
	 * }
	 * @return array Schema markup.
	 */
	public function generate_schema( $context = array() ) {
		// Inactive entitlement: LocalBusiness and the first location only.
		// Narrowed in memory; stored data is untouched.
		$data = Entisc_Pro_State::output_view( $this->settings );

		$location_filter = array_key_exists( 'location_filter', $context ) ? $context['location_filter'] : null;
		$include_org     = ! array_key_exists( 'include_organization', $context ) || ! empty( $context['include_organization'] );
		$home_for_filter = home_url();

		if ( empty( $data['business_name'] ) ) {
			return array();
		}

		$schema = array(
			'@context' => 'https://schema.org',
			'@graph'   => array(),
		);

		// Determine business type.
		$business_type = ! empty( $data['custom_business_type'] )
			? $data['custom_business_type']
			: $data['business_type'];

		// A location entity is a place, not an organization. When the selected
		// type is the parent Organization type or an online-business type
		// (OnlineBusiness/OnlineStore/OnlineMarketplace are organizations, not
		// places), render location entities as LocalBusiness.
		$location_type = in_array( $business_type, array( 'Organization', 'OnlineBusiness', 'OnlineStore', 'OnlineMarketplace' ), true )
			? 'LocalBusiness'
			: $business_type;

		// Additional co-equal types appended to each location node's @type
		// (validated to LocalBusiness-side, non-premium types on save). They
		// also append to the org node's @type in no-location mode — see
		// $org_type below.
		$additional_types = ! empty( $data['additional_business_types'] ) && is_array( $data['additional_business_types'] )
			? array_values( $data['additional_business_types'] )
			: array();

		// Deep LocalBusiness subtypes (and place types outside the
		// LocalBusiness branch, e.g. VeterinaryCare) get LocalBusiness
		// auto-added as a co-type so schema.org's validator resolves inherited
		// properties. Emit-time only: appended here so it flows to both the
		// org-node and location-node @type, but it is never stored, never a
		// user selection, and does not count against MAX_ADDITIONAL_TYPES.
		if ( ! in_array( 'LocalBusiness', $additional_types, true )
			&& self::needs_localbusiness_cotype( $business_type ) ) {
			$additional_types[] = 'LocalBusiness';
		}

		// Physical-location mode decides where the business typing lives: with
		// location nodes it lives on the locations and the org node stays a
		// bare Organization (S9 design); with none, the org node IS the
		// business node and carries the resolved type. Same condition as the
		// no-location services fallback below.
		$has_physical_location = ( $data['has_physical_location'] ?? 'yes' ) === 'yes';

		// Only locations with street + city produce location nodes
		// (build_location_entity() rejects the rest), so this decision must
		// look at renderable rows, not stored rows: the settings form always
		// submits location row 0, and an untouched or partially-filled row
		// would otherwise strand the business type, areaServed and services
		// on no node at all (the org node stays a bare Organization while
		// every location node is rejected).
		$renderable_locations = array();
		if ( ! empty( $data['locations'] ) && is_array( $data['locations'] ) ) {
			foreach ( $data['locations'] as $location ) {
				if ( is_array( $location ) && ! empty( $location['street_address'] ) && ! empty( $location['city'] ) ) {
					$renderable_locations[] = $location;
				}
			}
		}
		$org_is_business_node = ! $has_physical_location || empty( $renderable_locations );

		$org_type = 'Organization';
		if ( $org_is_business_node ) {
			// Additional types append even under a custom_business_type
			// override — the user chose both deliberately (Option B), same as
			// build_location_entity().
			$org_type = ! empty( $additional_types )
				? array_merge( array( $business_type ), $additional_types )
				: $business_type;
		}

		// Organization entity. name/url are omitted when unconfigured rather
		// than emitted as empty strings.
		$organization = array(
			'@type' => $org_type,
			// home_url(), not get_site_url(): @ids identify the public site, and
			// every other template builds them from home_url() (they differ when
			// WP lives in its own directory).
			'@id'   => trailingslashit( home_url() ) . '#organization',
		);

		if ( ! empty( $data['business_name'] ) ) {
			$organization['name'] = $data['business_name'];
		}

		if ( ! empty( $data['url'] ) ) {
			$organization['url'] = $data['url'];
		}

		if ( ! empty( $data['legal_name'] ) ) {
			$organization['legalName'] = $data['legal_name'];
		}

		if ( ! empty( $data['description'] ) ) {
			$organization['description'] = $data['description'];
		}

		if ( ! empty( $data['founding_date'] ) ) {
			$organization['foundingDate'] = $data['founding_date'];
		}

		if ( ! empty( $data['tax_id'] ) ) {
			$organization['taxID'] = $data['tax_id'];
		}

		if ( ! empty( $data['duns_number'] ) ) {
			$organization['duns'] = $data['duns_number'];
		}

		// Number of employees.
		if ( ! empty( $data['number_of_employees'] ) ) {
			$employee_value = $data['number_of_employees'];

			if ( '1' === $employee_value ) {
				$organization['numberOfEmployees'] = array(
					'@type' => 'QuantitativeValue',
					'value' => 1,
				);
			} elseif ( '5001+' === $employee_value ) {
				$organization['numberOfEmployees'] = array(
					'@type'    => 'QuantitativeValue',
					'minValue' => 5001,
				);
			} elseif ( strpos( $employee_value, '-' ) !== false ) {
				$parts                             = explode( '-', $employee_value );
				$organization['numberOfEmployees'] = array(
					'@type'    => 'QuantitativeValue',
					'minValue' => (int) $parts[0],
					'maxValue' => (int) $parts[1],
				);
			}
		}

		if ( ! empty( $data['email'] ) ) {
			$organization['email'] = sanitize_email( $data['email'] );
		}

		if ( ! empty( $data['phone'] ) ) {
			$org_phone_country = '';
			if ( ! empty( $renderable_locations ) ) {
				$first_renderable  = reset( $renderable_locations ); // Keys may be preserved; do not assume [0].
				$org_phone_country = $first_renderable['country'] ?? '';
			}
			$org_phone = self::normalize_telephone( $data['phone'], $org_phone_country );
			if ( '' !== $org_phone ) {
				$organization['telephone'] = $org_phone;
			}
		}

		// Logo - check URL field first, then ID field.
		if ( ! empty( $data['logo'] ) ) {
			// User pasted a URL directly.
			$organization['logo'] = esc_url( $data['logo'] );
		} elseif ( ! empty( $data['logo_id'] ) ) {
			// User selected from media library.
			$logo = $this->generate_image_schema( $data['logo_id'] );
			if ( $logo ) {
				$organization['logo'] = $logo;
			}
		}

		// Primary image - check URL field first, then ID field.
		if ( ! empty( $data['image'] ) ) {
			// User pasted a URL directly.
			$organization['image'] = esc_url( $data['image'] );
		} elseif ( ! empty( $data['image_id'] ) ) {
			// User selected from media library.
			$image = $this->generate_image_schema( $data['image_id'] );
			if ( $image ) {
				$organization['image'] = $image;
			}
		}

		// Social profiles and Google Business Profile.
		$social_urls = array();
		if ( ! empty( $data['social_profiles'] ) && is_array( $data['social_profiles'] ) ) {
			foreach ( $data['social_profiles'] as $profile_url ) {
				if ( ! empty( $profile_url ) ) {
					$social_urls[] = esc_url( $profile_url );
				}
			}
		}
		// Add Google Business Profile URL.
		if ( ! empty( $data['google_business_profile'] ) ) {
			$social_urls[] = esc_url( $data['google_business_profile'] );
		}
		// Organization-level Wikipedia/Wikidata entity links (org sameAs only;
		// the per-service-area same_as rows are a separate feature).
		if ( ! empty( $data['wikipedia_url'] ) ) {
			$social_urls[] = esc_url( $data['wikipedia_url'] );
		}
		if ( ! empty( $data['wikidata_url'] ) ) {
			$social_urls[] = esc_url( $data['wikidata_url'] );
		}
		if ( ! empty( $social_urls ) ) {
			$organization['sameAs'] = $social_urls;
		}

		// Add Organization address from the first renderable location to
		// satisfy Google validation. Only if has_physical_location is yes.
		// Uses $renderable_locations so an incomplete row 0 (which the form
		// always submits) can't shadow a complete later row.
		if ( $has_physical_location && ! empty( $renderable_locations ) ) {
			$address = $this->generate_address_schema( $renderable_locations[0] );
			if ( $address ) {
				$organization['address'] = $address;
			}
		}

		// Type-specific conditional fields (registry-driven): when the org node
		// IS the business node (no location nodes render), it carries the
		// business typing, so the fields emit here. With location nodes, the
		// org node stays a bare Organization and the same loop in
		// build_location_entity() emits them on each location instead.
		if ( $org_is_business_node ) {
			$organization = self::apply_type_conditional_fields( $organization, $data, $business_type, $additional_types );
		}

		// Founders: { @id } refs on the org node, Person nodes appended after
		// every other @graph node (shared builder in the base class).
		$founders = $this->build_founder_nodes( $data );
		if ( ! empty( $founders['refs'] ) ) {
			$organization['founder'] = $founders['refs'];
		}

		if ( $include_org ) {
			$schema['@graph'][] = $organization;
		}

		// LocalBusiness entities for each location.
		// Only generate if business has physical locations.
		if ( $has_physical_location && ! empty( $data['locations'] ) && is_array( $data['locations'] ) ) {
			$built_locations = false;
			if ( ! $built_locations && isset( $data['locations'][0] ) && is_array( $data['locations'][0] )
				&& Entisc_Location_Router::location_passes_filter( $data['locations'][0]['url'] ?? '', $location_filter, $home_for_filter ) ) {
				$location_entity = $this->build_location_entity( $data, 0, $data['locations'][0], $location_type, $additional_types );
				if ( $location_entity ) {
					$schema['@graph'][] = $location_entity;
				}
			}
		}

		// Fallback: Attach services to the Organization when there are no physical
		// locations. This ensures Organization-only businesses still get
		// hasOfferCatalog. (aggregateRating is no longer emitted on any node.)
		if ( $include_org && $org_is_business_node ) {
			// Services offered - attach to Organization entity.
			if ( ! empty( $data['services'] ) && is_array( $data['services'] ) ) {
				// No catalog-name field exists in the UI, so the node carries no
				// name rather than a plugin-invented placeholder.
				$offer_catalog = array(
					'@type'           => 'OfferCatalog',
					'itemListElement' => array(),
				);

				foreach ( $data['services'] as $service ) {
					if ( ! is_array( $service ) || empty( $service['name'] ) ) {
						continue;
					}

					// Determine type - default to 'Service' for backward compatibility.
					$is_product    = ( ! empty( $service['type'] ) && 'product' === $service['type'] );
					$offering_type = $is_product ? 'Product' : 'Service';

					// Build the item offered (Product or Service).
					$item_offered = array(
						'@type' => $offering_type,
						'name'  => $service['name'],
					);

					if ( ! empty( $service['description'] ) ) {
						$item_offered['description'] = $service['description'];
					}

					if ( ! empty( $service['url'] ) ) {
						$item_offered['url'] = esc_url( $service['url'] );
					}

					// Add image to Product/Service if provided.
					if ( ! empty( $service['image_url'] ) ) {
						$item_offered['image'] = esc_url( $service['image_url'] );
					} elseif ( ! empty( $service['image_id'] ) ) {
						$image = $this->generate_image_schema( $service['image_id'] );
						if ( $image ) {
							$item_offered['image'] = $image;
						}
					}

					// Products and Services with a price: nest offers INSIDE the
					// item, with the site-wide currency (same node the standalone
					// offering page gets). There is no UI for availability, so
					// none is invented here.
					$price_offer = self::price_offer( $service['price'] ?? '', $data );
					if ( null !== $price_offer ) {
						$item_offered['offers'] = $price_offer;
					}

					// Build the catalog offer item.
					$service_item = array(
						'@type'       => 'Offer',
						'itemOffered' => $item_offered,
					);

					if ( ! empty( $service['url'] ) ) {
						$service_item['url'] = esc_url( $service['url'] );
					}

					$offer_catalog['itemListElement'][] = $service_item;
				}

				if ( ! empty( $offer_catalog['itemListElement'] ) ) {
					$schema['@graph'][0]['hasOfferCatalog'] = $offer_catalog;
				}
			}

			// Service-area businesses: with no location nodes, the global
			// service areas have nowhere else to live — emit them on the
			// Organization node.
			$area_served = $this->build_area_served( $data['service_areas'] ?? array() );
			if ( ! empty( $area_served ) ) {
				$schema['@graph'][0]['areaServed'] = $area_served;
			}

			// aggregateRating is intentionally NOT emitted: self-serving review
			// markup on LocalBusiness/Organization is ineligible for star
			// snippets per Google's guidelines (and a manual-action risk). Any
			// stored rating values are preserved (see validate_settings) but
			// never rendered.
		}

		// Founder Person nodes ride with the organization node they are
		// referenced from, so a location-only page (include_org=false) emits
		// neither the refs nor the nodes.
		if ( $include_org && ! empty( $founders['nodes'] ) ) {
			foreach ( $founders['nodes'] as $person ) {
				$schema['@graph'][] = $person;
			}
		}

		return $schema;
	}

	/**
	 * Whether a location node of the given business type may carry the
	 * LocalBusiness-only commerce properties (paymentAccepted, priceRange).
	 *
	 * The location node is typed with the selected business type. Those
	 * properties are defined on LocalBusiness; emitting them on an
	 * Organization-side type (e.g. EducationalOrganization and its school
	 * subtypes) fails Schema.org validation. This guards emit-time only — stored
	 * values are left intact (same principle as the aggregateRating removal).
	 *
	 * The exclusion set lives in organization_side_types() (shared with the
	 * additional_business_types constraint); see that method's doc for how it
	 * mirrors the validate_settings() allowlist.
	 *
	 * @param string $business_type Schema.org type assigned to the location node.
	 * @return bool False for Organization-side types, true otherwise.
	 */
	private function location_type_supports_commerce_props( $business_type ) {
		// Checking only the primary type stays valid even though Education-
		// group types may now appear in additional_business_types: a
		// LocalBusiness-side primary makes the multi-typed node a
		// LocalBusiness regardless of any edu co-type (properties take the
		// union across @type members, so priceRange etc. remain valid), and
		// an org-side primary withholds the props — conservative when a
		// LocalBusiness-side additional is present, but never invalid.
		return ! in_array( $business_type, self::organization_side_types(), true );
	}

	/**
	 * Schema.org Organization-side types the Universal template can assign to a
	 * location node.
	 *
	 * Single source of truth shared by the commerce-prop emit gate
	 * (location_type_supports_commerce_props) and the additional_business_types
	 * constraint in validate_settings()/render_settings(), so the two can never
	 * drift. Mirrors the "Organizations" section of the $valid_types allowlist
	 * in validate_settings(), minus the bare 'Organization' pick and the
	 * OnlineBusiness/OnlineStore/OnlineMarketplace picks, which are converted to 'LocalBusiness'
	 * upstream (see the $location_type mapping in generate_schema) before they
	 * reach any consumer of this list. If a new Organization-side type is
	 * added to that allowlist section, add it here too.
	 *
	 * @return string[] Organization-side type values.
	 */
	private static function organization_side_types() {
		return array(
			'Cooperative',
			'Corporation',
			'EducationalOrganization',
			'GovernmentOrganization',
			'NewsMediaOrganization',
			'NGO',
			'PerformingGroup',
			'SportsOrganization',
			'Preschool',
			'ElementarySchool',
			'MiddleSchool',
			'HighSchool',
			'School',
			'CollegeOrUniversity',
		);
	}

	/**
	 * Registry of type-specific conditional fields.
	 *
	 * Each entry declares one stored settings key that only applies to certain
	 * business types. The registry is the single source of truth for FOUR
	 * consumers: get_default_settings() (key defaults), render_settings()
	 * (conditional admin fields + the JS visibility map), validate_settings()
	 * (sanitization — values are ALWAYS stored regardless of current type;
	 * gating is emit-time only, matching the commerce-props precedent), and
	 * build_location_entity() (JSON-LD emission when the node's @type union
	 * matches and the value is non-empty). Adding a future type-specific field
	 * means adding one entry here.
	 *
	 * Entry shape:
	 *   'label'       Field label (admin UI).
	 *   'input'       Input renderer: 'text' | 'url' | 'time' | 'select'.
	 *   'options'     For 'select' only: value => label map ('' = unspecified).
	 *   'schema_prop' Schema.org property emitted on matching nodes.
	 *   'sanitize'    Callable applied on save.
	 *   'emit'        Optional callable applied at output time (e.g. esc_url).
	 *   'types'       Callable returning the business-type values the field
	 *                 applies to. Always a semantic Entisc_Admin_UI accessor
	 *                 (never an optgroup label string or inline list) so
	 *                 catalog additions propagate and renames fail loudly —
	 *                 see food_establishment_types(). Resolved lazily via
	 *                 field_types() only on the paths that need it (render,
	 *                 emit, JS map): the registry itself stays a pure literal
	 *                 so defaults/validation never depend on load order.
	 *   'help'        Helper text under the input.
	 *   'placeholder' Input placeholder.
	 *
	 * @return array<string,array> field key => definition.
	 */
	private static function type_conditional_fields() {
		return array(
			'serves_cuisine' => array(
				'label'       => 'Cuisine Type',
				'input'       => 'text',
				'schema_prop' => 'servesCuisine',
				'sanitize'    => 'sanitize_text_field',
				'types'       => array( 'Entisc_Admin_UI', 'food_establishment_types' ),
				'help'        => 'The cuisine(s) served, e.g. New Mexican, Italian, Steakhouse.',
				'placeholder' => 'e.g., New Mexican',
			),
			'menu_url'       => array(
				'label'       => 'Menu URL',
				'input'       => 'url',
				'schema_prop' => 'menu',
				'sanitize'    => 'esc_url_raw',
				'emit'        => 'esc_url',
				'types'       => array( 'Entisc_Admin_UI', 'food_establishment_types' ),
				'help'        => 'Link to the page with your full menu.',
				'placeholder' => 'https://example.com/menu/',
			),
			'checkin_time'   => array(
				'label'       => 'Check-in Time',
				'input'       => 'time',
				'schema_prop' => 'checkinTime',
				'sanitize'    => array( 'Entisc_Universal_Template', 'sanitize_time_value' ),
				'types'       => array( 'Entisc_Admin_UI', 'lodging_business_types' ),
				'help'        => 'Earliest check-in time, 24-hour format (e.g. 15:00).',
				'placeholder' => '15:00',
			),
			'checkout_time'  => array(
				'label'       => 'Check-out Time',
				'input'       => 'time',
				'schema_prop' => 'checkoutTime',
				'sanitize'    => array( 'Entisc_Universal_Template', 'sanitize_time_value' ),
				'types'       => array( 'Entisc_Admin_UI', 'lodging_business_types' ),
				'help'        => 'Latest check-out time, 24-hour format (e.g. 11:00).',
				'placeholder' => '11:00',
			),
			'pets_allowed'   => array(
				'label'       => 'Pets Allowed',
				'input'       => 'select',
				'options'     => array(
					''    => 'Not specified',
					'yes' => 'Yes',
					'no'  => 'No',
				),
				'schema_prop' => 'petsAllowed',
				'sanitize'    => array( 'Entisc_Universal_Template', 'sanitize_pets_allowed' ),
				'emit'        => array( 'Entisc_Universal_Template', 'emit_pets_allowed' ),
				'types'       => array( 'Entisc_Admin_UI', 'lodging_business_types' ),
				'help'        => 'Whether pets are allowed. "Not specified" omits the property from schema.',
				'placeholder' => '',
			),
		);
	}

	/**
	 * Translated admin strings for the type_conditional_fields() registry,
	 * keyed by field. Kept out of the registry so the registry stays plain
	 * data: it is read on every settings load, sanitize and schema build,
	 * where no translation is needed. render_settings() merges these over the
	 * registry's English values. Must mirror the registry's label, help,
	 * options and placeholder text (asserted in tests).
	 *
	 * @return array<string,array>
	 */
	private static function type_conditional_field_strings() {
		return array(
			'serves_cuisine' => array(
				'label'       => __( 'Cuisine Type', 'entity-schema' ),
				'help'        => __( 'The cuisine(s) served, e.g. New Mexican, Italian, Steakhouse.', 'entity-schema' ),
				'placeholder' => __( 'e.g., New Mexican', 'entity-schema' ),
			),
			'menu_url'       => array(
				'label' => __( 'Menu URL', 'entity-schema' ),
				'help'  => __( 'Link to the page with your full menu.', 'entity-schema' ),
			),
			'checkin_time'   => array(
				'label' => __( 'Check-in Time', 'entity-schema' ),
				'help'  => __( 'Earliest check-in time, 24-hour format (e.g. 15:00).', 'entity-schema' ),
			),
			'checkout_time'  => array(
				'label' => __( 'Check-out Time', 'entity-schema' ),
				'help'  => __( 'Latest check-out time, 24-hour format (e.g. 11:00).', 'entity-schema' ),
			),
			'pets_allowed'   => array(
				'label'   => __( 'Pets Allowed', 'entity-schema' ),
				'options' => array(
					''    => __( 'Not specified', 'entity-schema' ),
					'yes' => __( 'Yes', 'entity-schema' ),
					'no'  => __( 'No', 'entity-schema' ),
				),
				'help'    => __( 'Whether pets are allowed. "Not specified" omits the property from schema.', 'entity-schema' ),
			),
		);
	}

	/**
	 * Resolve a registry entry's applicable business types. Entisc_Admin_UI is
	 * required at plugin boot in production; the fallback require keeps the
	 * template self-sufficient under partial loads (standalone harness).
	 *
	 * @param array $field_def Registry entry.
	 * @return string[] Business-type values.
	 */
	private static function field_types( $field_def ) {
		if ( ! class_exists( 'Entisc_Admin_UI' ) ) {
			require_once dirname( __DIR__ ) . '/includes/class-entisc-admin-ui.php';
		}
		return call_user_func( $field_def['types'] );
	}

	/**
	 * Emit every applicable type-conditional field onto a schema entity.
	 *
	 * A field emits when its stored value is non-empty AND the node's @type
	 * union (resolved primary + additional types) includes a type the field
	 * applies to; the optional 'emit' escaper runs at output time. Used by
	 * both node builders: the org-as-business-node path in generate_schema()
	 * and build_location_entity(). $additional_types may include the
	 * auto-injected LocalBusiness co-type; harmless, it matches no registry
	 * entry's type set on its own.
	 *
	 * @param array  $entity           Schema entity under construction.
	 * @param array  $data             Stored settings.
	 * @param string $business_type    Resolved primary type of the node.
	 * @param array  $additional_types Additional co-equal types on the node.
	 * @return array Entity with applicable fields added.
	 */
	private static function apply_type_conditional_fields( $entity, $data, $business_type, $additional_types ) {
		foreach ( self::type_conditional_fields() as $field_key => $field_def ) {
			if ( empty( $data[ $field_key ] ) ) {
				continue;
			}
			if ( ! self::field_applies_to_types( self::field_types( $field_def ), $business_type, $additional_types ) ) {
				continue;
			}
			$entity[ $field_def['schema_prop'] ] = ! empty( $field_def['emit'] )
				? call_user_func( $field_def['emit'], $data[ $field_key ] )
				: $data[ $field_key ];
		}
		return $entity;
	}

	/**
	 * Whether a conditional field applies to a node typed with the given
	 * primary + additional types. Membership is checked against the UNION of
	 *
	 * @type members: properties take the union across a multi-typed node (same
	 * reasoning as location_type_supports_commerce_props()), so a LocalBusiness
	 * primary with a BarOrPub additional type IS a food establishment.
	 *
	 * @param array  $field_types      Types the field applies to.
	 * @param string $business_type    Resolved primary type of the node.
	 * @param array  $additional_types Additional co-equal types on the node.
	 * @return bool
	 */
	private static function field_applies_to_types( $field_types, $business_type, $additional_types = array() ) {
		$node_types = array_merge( array( $business_type ), (array) $additional_types );
		return (bool) array_intersect( $node_types, $field_types );
	}

	/**
	 * Validate a 24-hour time value (HH:MM or HH:MM:SS — valid ISO 8601 time,
	 * matching what <input type="time"> posts). Anything else returns ''.
	 *
	 * @param string $value Raw input.
	 * @return string Clean time or ''.
	 */
	public static function sanitize_time_value( $value ) {
		$value = trim( (string) $value );
		return preg_match( '/^([01][0-9]|2[0-3]):[0-5][0-9](:[0-5][0-9])?$/', $value ) ? $value : '';
	}

	/**
	 * Whitelist the pets_allowed tri-state ('' | 'yes' | 'no').
	 *
	 * @param string $value Raw input.
	 * @return string 'yes', 'no', or ''.
	 */
	public static function sanitize_pets_allowed( $value ) {
		return in_array( $value, array( 'yes', 'no' ), true ) ? $value : '';
	}

	/**
	 * Map the stored pets_allowed tri-state to the schema.org Boolean
	 * ('yes' => true, 'no' => false; '' never reaches emit — empty() gate).
	 *
	 * @param string $value Stored 'yes' or 'no'.
	 * @return bool
	 */
	public static function emit_pets_allowed( $value ) {
		return 'yes' === $value;
	}

	/**
	 * Validate an Organization Wikipedia URL. Accepts any language subdomain
	 * (https://<lang>.wikipedia.org/wiki/<article>); everything else returns ''.
	 *
	 * @param string $url Raw input.
	 * @return string Clean URL or ''.
	 */
	public static function sanitize_wikipedia_url( $url ) {
		$url = esc_url_raw( trim( (string) $url ) );
		if ( '' === $url ) {
			return '';
		}
		return preg_match( '#^https://([a-z0-9-]+\.)+wikipedia\.org/wiki/.+#i', $url ) ? $url : '';
	}

	/**
	 * Validate an Organization Wikidata entity URL
	 * (https://www.wikidata.org/wiki/Q<digits> only).
	 *
	 * @param string $url Raw input.
	 * @return string Clean URL or ''.
	 */
	public static function sanitize_wikidata_url( $url ) {
		$url = esc_url_raw( trim( (string) $url ) );
		if ( '' === $url ) {
			return '';
		}
		return preg_match( '#^https://www\.wikidata\.org/wiki/Q\d+$#', $url ) ? $url : '';
	}

	/**
	 * Primary types for which the additional-business-types feature is off:
	 * the multi-select hides (render + JS) and validate_settings() empties the
	 * stored set.
	 *
	 * This list governs whether the multi-select SHOWS; what appears IN it is
	 * governed by additional_types_excluded_options(). The two are distinct
	 * policies that currently evaluate to the same set — the Education group
	 * is carved out of both (edu primaries may carry additional types, AND
	 * edu types may be selected as additional values) — so this delegates
	 * rather than duplicating. Keep the methods separate: a future type may
	 * legitimately be blocked as a primary but still be a valid option, or
	 * vice versa.
	 *
	 * Bare 'Organization' is blocked but lives outside organization_side_types()
	 * because the commerce gate never sees it (remapped to LocalBusiness
	 * upstream); as a PRIMARY pick it means "no physical customer-facing
	 * location", where co-equal LocalBusiness types don't apply.
	 * OnlineBusiness/OnlineStore are handled the same way (same remap).
	 *
	 * @return string[] Primary type values that disable additional types.
	 */
	private static function additional_types_blocked_primaries() {
		return self::additional_types_excluded_options();
	}

	/**
	 * Types never offered (or accepted) as additional_business_types values.
	 *
	 * This list governs what appears IN the multi-select (render option
	 * filter + validate_settings() strip); whether the multi-select shows at
	 * all is governed by additional_types_blocked_primaries(). The base set
	 * is the org-side list plus bare 'Organization' and the online types,
	 * minus the Education group: edu types have real-world crossover both as
	 * primaries and as additional values (a ChildCare that is also a
	 * Preschool; a CollegeOrUniversity that is also a HighSchool), so they
	 * are offered like LocalBusiness-side types. They stay in
	 * organization_side_types(), so an edu PRIMARY still fails the
	 * commerce-prop gate — see location_type_supports_commerce_props() for
	 * why edu ADDITIONAL values never make that gate emit invalid output.
	 * Derived by subtraction so a new org-side type added to
	 * organization_side_types() is excluded here by default (the safe
	 * default) unless it is also added to the edu carve-out.
	 *
	 * @return string[] Type values excluded from the additional-types set.
	 */
	private static function additional_types_excluded_options() {
		$education_types = array(
			'EducationalOrganization',
			'Preschool',
			'ElementarySchool',
			'MiddleSchool',
			'HighSchool',
			'School',
			'CollegeOrUniversity',
		);
		// Re-index: this array reaches JS via additional_types_blocked_primaries()
		// (orgSideTypes), where gappy keys would JSON-encode as an object and
		// break indexOf().
		return array_values(
			array_diff(
				array_merge(
					self::organization_side_types(),
					array( 'Organization', 'OnlineBusiness', 'OnlineStore', 'OnlineMarketplace' )
				),
				$education_types
			)
		);
	}

	/**
	 * Build a single LocalBusiness location entity for the schema graph.
	 *
	 * @param array  $data             Full schema data.
	 * @param int    $index            Location index.
	 * @param array  $location         Single location data.
	 * @param string $business_type    Schema.org business type.
	 * @param array  $additional_types Additional co-equal Schema.org types appended
	 *                                 to @type (empty = scalar @type, unchanged output).
	 * @return array|null Location entity array, or null if location is incomplete.
	 */
	private function build_location_entity( $data, $index, $location, $business_type, $additional_types = array() ) {
		if ( empty( $location['street_address'] ) || empty( $location['city'] ) ) {
			return null;
		}

		$location_entity = array(
			// Multi-type @type is emitted as an array (Google's documented
			// pattern for LocalBusiness; additionalType is not supported).
			// Scalar when no additional types, so single-type installs render
			// byte-identical output.
			'@type' => ! empty( $additional_types )
				? array_merge( array( $business_type ), $additional_types )
				: $business_type,
			// home_url() for the same reason as the org node's @id.
			'@id'   => trailingslashit( home_url() ) . '#location-' . ( $index + 1 ),
		);

		// Omit name entirely when no business name is configured.
		if ( ! empty( $data['business_name'] ) ) {
			$location_entity['name'] = ! empty( $location['name'] )
				? $data['business_name'] . ' - ' . $location['name']
				: $data['business_name'];
		}

		// Back-link to the org node, matching Healthcare and Nonprofit
		// location nodes. On a location-only page this points at the org node
		// on the homepage (the established cross-page @id behavior).
		$location_entity['parentOrganization'] = array( '@id' => trailingslashit( home_url() ) . '#organization' );

		if ( ! empty( $data['description'] ) ) {
			$location_entity['description'] = $data['description'];
		}

		// Address.
		$address = $this->generate_address_schema( $location );
		if ( $address ) {
			$location_entity['address'] = $address;
		}

		// Geo coordinates.
		if ( ! empty( $location['latitude'] ) && ! empty( $location['longitude'] ) ) {
			$geo = $this->generate_geo_schema( $location['latitude'], $location['longitude'] );
			if ( $geo ) {
				$location_entity['geo'] = $geo;
			}
		}

		// Contact info - inherit from business if not set at location level.
		$loc_phone_raw = ! empty( $location['phone'] ) ? $location['phone'] : ( $data['phone'] ?? '' );
		$loc_phone     = self::normalize_telephone( $loc_phone_raw, $location['country'] ?? '' );
		if ( '' !== $loc_phone ) {
			$location_entity['telephone'] = $loc_phone;
		}

		if ( ! empty( $location['email'] ) ) {
			$location_entity['email'] = sanitize_email( $location['email'] );
		} elseif ( ! empty( $data['email'] ) ) {
			$location_entity['email'] = sanitize_email( $data['email'] );
		}

		if ( ! empty( $location['url'] ) ) {
			$location_entity['url'] = esc_url( $location['url'] );
		} elseif ( ! empty( $data['url'] ) ) {
			$location_entity['url'] = $data['url'];
		}

		// This location's own Google Business Profile URL identifies the node,
		// so it belongs in sameAs. Omitted when blank.
		if ( ! empty( $location['gbp_url'] ) ) {
			$location_entity['sameAs'] = array( esc_url( $location['gbp_url'] ) );
		}
		// This location's pages on listing and review sites (Yelp, TripAdvisor...)
		// identify it too: merged into the same sameAs, deduped.
		$location_entity = self::merge_same_as( $location_entity, $location['listing_profiles'] ?? array() );

		// Hours. "Open 24/7" wins over the (preserved but hidden) day fields,
		// emitting the same seven-day spec as the Casino amenity checkboxes.
		if ( ! empty( $location['open_24_7'] ) ) {
			$location_entity['openingHoursSpecification'] = $this->generate_hours_schema( $this->full_week_hours( '00:00', '23:59' ) );
		} elseif ( ! empty( $location['hours'] ) ) {
			$hours = $this->generate_hours_schema( $location['hours'] );
			if ( ! empty( $hours ) ) {
				$location_entity['openingHoursSpecification'] = $hours;
			}
		}

		// Service areas: a location's own repeater overrides the global one
		// (whole-set replacement); a blank location inherits the global set;
		// both empty -> omit. Types are normalized so a legacy "County" never
		// emits as an invalid areaServed target.
		$area_served = $this->build_area_served( $location['service_areas'] ?? array() );
		if ( empty( $area_served ) ) {
			$area_served = $this->build_area_served( $data['service_areas'] ?? array() );
		}
		if ( ! empty( $area_served ) ) {
			$location_entity['areaServed'] = $area_served;
		}

		// Services offered.
		if ( ! empty( $data['services'] ) && is_array( $data['services'] ) ) {
			// No catalog-name field exists in the UI, so the node carries no
			// name rather than a plugin-invented placeholder.
			$offer_catalog = array(
				'@type'           => 'OfferCatalog',
				'itemListElement' => array(),
			);

			foreach ( $data['services'] as $service ) {
				if ( ! is_array( $service ) || empty( $service['name'] ) ) {
					continue;
				}

				// Determine type - default to 'Service' for backward compatibility.
				$is_product    = ( ! empty( $service['type'] ) && 'product' === $service['type'] );
				$offering_type = $is_product ? 'Product' : 'Service';

				// Build the item offered (Product or Service).
				$item_offered = array(
					'@type' => $offering_type,
					'name'  => $service['name'],
				);

				if ( ! empty( $service['description'] ) ) {
					$item_offered['description'] = $service['description'];
				}

				if ( ! empty( $service['url'] ) ) {
					$item_offered['url'] = esc_url( $service['url'] );
				}

				// Add image to Product/Service if provided.
				if ( ! empty( $service['image_url'] ) ) {
					$item_offered['image'] = esc_url( $service['image_url'] );
				} elseif ( ! empty( $service['image_id'] ) ) {
					$image = $this->generate_image_schema( $service['image_id'] );
					if ( $image ) {
						$item_offered['image'] = $image;
					}
				}

				// Products and Services with a price: nest offers INSIDE the
				// item, with the site-wide currency (same node the standalone
				// offering page gets). There is no UI for availability, so
				// none is invented here.
				$price_offer = self::price_offer( $service['price'] ?? '', $data );
				if ( null !== $price_offer ) {
					$item_offered['offers'] = $price_offer;
				}

				// Build the catalog offer item.
				$service_item = array(
					'@type'       => 'Offer',
					'itemOffered' => $item_offered,
				);

				if ( ! empty( $service['url'] ) ) {
					$service_item['url'] = esc_url( $service['url'] );
				}

				$offer_catalog['itemListElement'][] = $service_item;
			}

			if ( ! empty( $offer_catalog['itemListElement'] ) ) {
				$location_entity['hasOfferCatalog'] = $offer_catalog;
			}
		}

		// aggregateRating is intentionally NOT emitted on location nodes:
		// self-serving review markup is ineligible for stars on
		// LocalBusiness/Organization per Google's guidelines.

		// Commerce properties (paymentAccepted, priceRange) are
		// LocalBusiness-only. Suppress them on Organization-side location
		// types (e.g. EducationalOrganization) where they fail validation. Stored
		// values are untouched; this is emit-time suppression only.
		// currenciesAccepted is never emitted: no UI field exists for it, so any
		// value would be plugin-invented rather than user-configured.
		if ( $this->location_type_supports_commerce_props( $business_type ) ) {
			// Payment methods.
			if ( ! empty( $data['payment_methods'] ) ) {
				$location_entity['paymentAccepted'] = implode( ', ', $data['payment_methods'] );
			}

			// Price range.
			if ( ! empty( $data['price_range'] ) ) {
				$location_entity['priceRange'] = $data['price_range'];
			}
		}

		// Type-specific conditional fields (registry-driven; see
		// apply_type_conditional_fields for the emit rules).
		$location_entity = self::apply_type_conditional_fields( $location_entity, $data, $business_type, $additional_types );

		// Logo and image.
		if ( ! empty( $data['logo'] ) ) {
			$location_entity['logo'] = esc_url( $data['logo'] );
		} elseif ( ! empty( $data['logo_id'] ) ) {
			$logo = $this->generate_image_schema( $data['logo_id'] );
			if ( $logo ) {
				$location_entity['logo'] = $logo;
			}
		}

		if ( ! empty( $data['image'] ) ) {
			$location_entity['image'] = esc_url( $data['image'] );
		} elseif ( ! empty( $data['image_id'] ) ) {
			$image = $this->generate_image_schema( $data['image_id'] );
			if ( $image ) {
				$location_entity['image'] = $image;
			}
		}

		return $location_entity;
	}

	/**
	 * Sanitize a single location's input data.
	 *
	 * @param array $location        Raw location input.
	 * @param array $prior_locations Previously stored locations (to retain a
	 *                               rejected per-location GBP URL on save).
	 * @return array Sanitized location data.
	 */
	private function sanitize_location( $location, $prior_locations = array() ) {
		$clean                   = array();
		$clean['name']           = sanitize_text_field( $location['name'] ?? '' );
		$clean['street_address'] = sanitize_text_field( $location['street_address'] ?? '' );
		$clean['city']           = sanitize_text_field( $location['city'] ?? '' );
		$clean['state']          = sanitize_text_field( $location['state'] ?? '' );
		$clean['postal_code']    = sanitize_text_field( $location['postal_code'] ?? '' );
		$clean['country']        = sanitize_text_field( $location['country'] ?? '' );
		$clean['phone']          = sanitize_text_field( $location['phone'] ?? '' );
		$clean['email']          = sanitize_email( $location['email'] ?? '' );
		$clean['url']            = esc_url_raw( $location['url'] ?? '' );
		$clean['gbp_url']        = $this->validate_location_gbp( $location, $prior_locations );
		$clean['latitude']       = sanitize_text_field( $location['latitude'] ?? '' );
		$clean['longitude']      = sanitize_text_field( $location['longitude'] ?? '' );

		// Listing and review site pages for this location (sameAs).
		$clean['listing_profiles'] = self::sanitize_listing_profiles( $location['listing_profiles'] ?? array() );

		// Hours sub-array.
		$hours = $location['hours'] ?? array();
		if ( ! empty( $hours ) && is_array( $hours ) ) {
			$clean['hours'] = array();
			foreach ( $hours as $day => $times ) {
				if ( is_array( $times ) ) {
					$clean['hours'][ sanitize_text_field( $day ) ] = array(
						'open'   => sanitize_text_field( $times['open'] ?? '' ),
						'close'  => sanitize_text_field( $times['close'] ?? '' ),
						// Persist the "Closed" checkbox so a day marked closed
						// survives a save (matches base sanitize_hours()); without
						// it the flag reset itself on every reload.
						'closed' => ! empty( $times['closed'] ),
					);
				}
			}
		} else {
			$clean['hours'] = array();
		}
		// "Open 24/7" flag (Casino amenity pattern): persisted as an explicit
		// bool so an unchecked box is stored false, never dropped.
		$clean['open_24_7'] = ! empty( $location['open_24_7'] );
		// Per-location service-area override (typed repeater). Empty -> the
		// location inherits the global service areas at output time.
		$clean['service_areas'] = $this->sanitize_service_areas( $location['service_areas'] ?? array() );
		// Retain unknown row keys raw (Phase 0 §3). Sanitized keys above
		// always win; foreign-template spellings (e.g. a Healthcare
		// 'street'/'postal' row validated after a reroute) survive as
		// orphans instead of being destroyed, so reroutes stay reversible.
		return $clean + $location;
	}

	/**
	 * Validate settings before saving.
	 *
	 * @param array $input Raw input.
	 * @return array Validated settings.
	 */
	public function validate_settings( $input ) {
		$validated = array();

		// Physical location toggle. Resolve the value once (defaulting to 'yes')
		// so the key is never re-read unguarded -- an absent key previously passed
		// the in_array() check via the coalesce, then the ternary's true branch
		// accessed the missing key, emitting an undefined-key warning and storing null.
		$has_physical_location              = $input['has_physical_location'] ?? 'yes';
		$validated['has_physical_location'] = in_array( $has_physical_location, array( 'yes', 'no' ), true )
			? $has_physical_location
			: 'yes';

		// Business type.
		$validated['business_type']        = sanitize_text_field( $input['business_type'] ?? 'LocalBusiness' );
		$validated['custom_business_type'] = sanitize_text_field( $input['custom_business_type'] ?? '' );

		// Additional business types (multi-@type output only; never routing).
		// Constrained to: known dropdown values, LocalBusiness-side and
		// Education-group types only, no duplicate of the primary type, and no
		// type that routes to a specialized template (those carry their own
		// multi-entity logic).
		// A blocked-primary type empties the set entirely — the UI hides the
		// control in that state, this is the belt-and-suspenders behind it.
		// (Education-group primaries are NOT blocked; see
		// additional_types_blocked_primaries().)
		$additional = isset( $input['additional_business_types'] ) && is_array( $input['additional_business_types'] )
			? array_map( 'sanitize_text_field', $input['additional_business_types'] )
			: array();
		$additional = array_intersect( $additional, Entisc_Admin_UI::all_business_type_values() );
		// Never additional: the primary itself, plus every excluded-option value
		// (non-edu org-side types + Organization + OnlineBusiness/OnlineStore)
		// — single source of truth shared with the render exclusion.
		$additional = array_diff( $additional, array( $validated['business_type'] ) );
		$additional = array_diff( $additional, self::additional_types_excluded_options() );
		$additional = array_diff( $additional, array_keys( Entisc_Admin_UI::get_business_template_map() ) );
		if ( in_array( $validated['business_type'], self::additional_types_blocked_primaries(), true ) ) {
			$additional = array();
		}
		// Cap AFTER filtering so stripped entries never consume slots. The UI
		// disables further selections at the cap; this is the server-side
		// belt-and-suspenders behind it.
		$validated['additional_business_types'] = array_slice( array_values( $additional ), 0, self::MAX_ADDITIONAL_TYPES );

		// Validate custom business type if provided.
		if ( ! empty( $validated['custom_business_type'] ) ) {
			// Known-valid schema.org types = the complete dropdown catalog.
			// include_all bypasses the Freemius plan gate so every build
			// validates the full set — the whitelist can never drift from
			// get_business_types() (single source of truth; see the spec
			// 2026-07-05-remote-business-type-output-design.md §5).
			$valid_types = Entisc_Admin_UI::all_business_type_values( true );

			$custom_type = $validated['custom_business_type'];

			// Check if it's a known valid type (case-insensitive).
			$is_valid = false;
			foreach ( $valid_types as $valid_type ) {
				if ( strcasecmp( $custom_type, $valid_type ) === 0 ) {
					$is_valid = true;
					// Normalize to proper case.
					$validated['custom_business_type'] = $valid_type;
					break;
				}
			}

			// If not in our list, show a warning (not an error - allow it but warn).
			if ( ! $is_valid ) {
				set_transient( 'entisc_custom_type_warning', $custom_type, 60 );
			}
		}

		// Type-specific conditional fields (registry-driven). Always sanitized
		// and stored regardless of the current business type — switching types
		// never destroys data; non-matching types are gated at emit time only
		// (same principle as commerce props / aggregateRating).
		foreach ( self::type_conditional_fields() as $field_key => $field_def ) {
			$validated[ $field_key ] = call_user_func( $field_def['sanitize'], $input[ $field_key ] ?? '' );
		}

		// Basic info.
		$validated['business_name'] = sanitize_text_field( $input['business_name'] ?? '' );
		$validated['legal_name']    = sanitize_text_field( $input['legal_name'] ?? '' );
		$validated['description']   = sanitize_textarea_field( $input['description'] ?? '' );
		$validated['url']           = esc_url_raw( $input['url'] ?? home_url() );

		// Contact.
		$validated['phone'] = $this->sanitize_phone( $input['phone'] ?? '' );
		$validated['email'] = sanitize_email( $input['email'] ?? '' );

		// Media - both IDs and URLs.
		$validated['logo_id']  = absint( $input['logo_id'] ?? 0 );
		$validated['logo']     = esc_url_raw( $input['logo'] ?? '' );
		$validated['image_id'] = absint( $input['image_id'] ?? 0 );
		$validated['image']    = esc_url_raw( $input['image'] ?? '' );

		// Locations - sanitize each field per entry.
		$validated['locations'] = array();
		$first_location_input   = $input['locations'][0] ?? null;
		$validated_multi        = false;
		// Prior locations let a rejected per-location GBP URL fall back to its
		// previously-stored value (matched by page URL / name on re-index).
		$prior_locations = $this->get_settings()['locations'] ?? array();
		if ( ! $validated_multi && is_array( $first_location_input ) ) {
			$validated['locations'][0] = $this->sanitize_location( $first_location_input, $prior_locations );
		}

		// Service areas - validate each entry.
		$validated['service_areas'] = $this->sanitize_service_areas( $input['service_areas'] ?? array() );

		// Site-wide currency for offering prices (ISO 4217). Missing or
		// unrecognized values fall back to USD.
		$validated['price_currency'] = self::resolve_price_currency( $input );

		// Services - validate each service/product item.
		if ( ! empty( $input['services'] ) && is_array( $input['services'] ) ) {
			$validated['services'] = array();

			foreach ( $input['services'] as $service ) {
				if ( empty( $service['name'] ) ) {
					continue; // Skip items without names.
				}

				// Price: store the normalized value. A value the parser rejects
				// is dropped (the offering itself is kept) with a notice naming
				// the offering.
				$raw_price = $service['price'] ?? '';
				$price     = self::parse_price( is_scalar( $raw_price ) ? sanitize_text_field( (string) $raw_price ) : $raw_price );
				if ( false === $price ) {
					$price = '';
					if ( function_exists( 'add_settings_error' ) ) {
						add_settings_error(
							'entisc_schema_data',
							'entisc_price_' . count( $validated['services'] ),
							sprintf(
								/* translators: %s: name of the service or product */
								__( 'Price not saved for %s: use digits with an optional decimal, e.g., 99.99 or 99,99. No currency symbols or thousands separators.', 'entity-schema' ),
								sanitize_text_field( $service['name'] )
							)
						);
					}
				}

				$validated_service = array(
					'name'        => sanitize_text_field( $service['name'] ),
					'type'        => ( ! empty( $service['type'] ) && 'product' === $service['type'] ) ? 'product' : 'service',
					'description' => sanitize_textarea_field( $service['description'] ?? '' ),
					'price'       => $price,
					'image_id'    => absint( $service['image_id'] ?? 0 ),
					'image_url'   => esc_url_raw( $service['image_url'] ?? '' ),
					'url'         => esc_url_raw( $service['url'] ?? '' ),
					'category'    => sanitize_text_field( $service['category'] ?? '' ),
				);

				$validated['services'][] = $validated_service;
			}
		} else {
			$validated['services'] = array();
		}

		// Social profiles.
		$validated['social_profiles'] = array();
		if ( ! empty( $input['social_profiles'] ) && is_array( $input['social_profiles'] ) ) {
			foreach ( $input['social_profiles'] as $key => $url ) {
				$validated['social_profiles'][ $key ] = esc_url_raw( $url );
			}
		}

		// Aggregate rating is no longer editable or emitted (self-serving review
		// markup is ineligible for stars on LocalBusiness/Organization per
		// Google's guidelines). Non-destructive removal: carry forward any
		// previously-stored values rather than wiping them on save, so the data
		// survives if the feature is ever restored.
		$existing_settings             = $this->get_settings();
		$validated['aggregate_rating'] = ( isset( $existing_settings['aggregate_rating'] ) && is_array( $existing_settings['aggregate_rating'] ) )
			? $existing_settings['aggregate_rating']
			: array(
				'rating_value' => '',
				'review_count' => '',
				'best_rating'  => '5',
				'worst_rating' => '1',
			);

		// Business details. payment_methods is a checkbox array; sanitize each
		// element (and guard the type) rather than storing raw POST values.
		$validated['payment_methods'] = ! empty( $input['payment_methods'] ) && is_array( $input['payment_methods'] )
			? array_map( 'sanitize_text_field', $input['payment_methods'] )
			: array();
		$validated['price_range']     = sanitize_text_field( $input['price_range'] ?? '' );
		$validated['founding_date']   = $this->validate_founding_date( $input['founding_date'] ?? '', $this->get_settings()['founding_date'] ?? '' );
		$validated['tax_id']          = sanitize_text_field( $input['tax_id'] ?? '' );
		// No form field renders duns_number (it arrives via import), so a save
		// that does not submit it carries the stored value forward.
		$validated['duns_number'] = array_key_exists( 'duns_number', $input )
			? sanitize_text_field( $input['duns_number'] )
			: sanitize_text_field( $existing_settings['duns_number'] ?? '' );

		// Google Business Profile URL (validate + light clean; feeds sameAs).
		// On reject, retain the prior stored value rather than wiping it, and
		// surface the error so a fumbled re-save never loses a valid link.
		$validated['google_business_profile'] = $this->apply_gbp_validation(
			$input['google_business_profile'] ?? '',
			$this->get_settings()['google_business_profile'] ?? '',
			function () {
				return __( 'Google Business Profile', 'entity-schema' );
			},
			'org'
		);

		// Organization Wikipedia/Wikidata links (feed org sameAs). Invalid
		// values are dropped with an admin notice rather than stored.
		$validated['wikipedia_url'] = self::sanitize_wikipedia_url( $input['wikipedia_url'] ?? '' );
		if ( '' === $validated['wikipedia_url'] && '' !== trim( (string) ( $input['wikipedia_url'] ?? '' ) ) && function_exists( 'add_settings_error' ) ) {
			add_settings_error(
				'entisc_schema_data',
				'entisc_wikipedia_url',
				__( 'Wikipedia URL must look like https://en.wikipedia.org/wiki/Your_Business (any language edition); the value was not saved.', 'entity-schema' )
			);
		}
		$validated['wikidata_url'] = self::sanitize_wikidata_url( $input['wikidata_url'] ?? '' );
		if ( '' === $validated['wikidata_url'] && '' !== trim( (string) ( $input['wikidata_url'] ?? '' ) ) && function_exists( 'add_settings_error' ) ) {
			add_settings_error(
				'entisc_schema_data',
				'entisc_wikidata_url',
				__( 'Wikidata URL must look like https://www.wikidata.org/wiki/Q123456; the value was not saved.', 'entity-schema' )
			);
		}

		// Number of employees.
		$valid_employee_ranges            = array( '', '1', '2-10', '11-50', '51-200', '201-500', '501-1000', '1001-5000', '5001+' );
		$validated['number_of_employees'] = '';
		if ( ! empty( $input['number_of_employees'] ) && in_array( $input['number_of_employees'], $valid_employee_ranges, true ) ) {
			$validated['number_of_employees'] = $input['number_of_employees'];
		}

		// Founders (shared field group; see Entisc_Base_Template).
		$validated['has_founders'] = ! empty( $input['has_founders'] );
		$validated['founders']     = $this->sanitize_founders( $input['founders'] ?? array() );
		foreach ( $this->sanitize_team_fields( $input ) as $team_key => $team_value ) {
			$validated[ $team_key ] = $team_value;
		}

		// Retain unknown top-level keys raw (Phase 0 §3: stop deleting keys
		// this template doesn't manage). $validated wins for every key it
		// defines — including 'locations', so the '{{INDEX}}' placeholder
		// row stays dropped.
		return is_array( $input ) ? $validated + $input : $validated;
	}
}
