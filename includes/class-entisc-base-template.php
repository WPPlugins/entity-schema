<?php
/**
 * Base Template Abstract Class.
 *
 * All Entity Schema templates extend this class to share common functionality
 * and maintain consistent structure across all templates.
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
 * Abstract base template class for all Entity Schema templates.
 *
 * Provides shared functionality including location data,
 * hours of operation, media selectors, and schema generation helpers.
 *
 * @since 1.0.0
 */
abstract class Entisc_Base_Template {

	/**
	 * Template identifier (slug).
	 * Must be set by child class.
	 *
	 * @var string
	 */
	protected $template_id;

	/**
	 * Template display name.
	 * Must be set by child class.
	 *
	 * @var string
	 */
	protected $template_name;

	/**
	 * Template description.
	 * Must be set by child class.
	 *
	 * @var string
	 */
	protected $template_description;

	/**
	 * Settings option name.
	 * Must be set by child class.
	 *
	 * @var string
	 */
	protected $option_name;

	/**
	 * Current settings.
	 *
	 * @var array
	 */
	protected $settings = array();

	/**
	 * Constructor.
	 * Loads settings on instantiation.
	 */
	public function __construct() {
		$this->settings = $this->get_settings();
	}

	/**
	 * Get the option name used for form fields.
	 *
	 * @since 2.0.1
	 * @return string
	 */
	public function get_option_name() {
		return $this->option_name;
	}

	/**
	 * =========================================================================
	 * ABSTRACT METHODS - Must be implemented by child classes
	 * =========================================================================
	 */

	/**
	 * Render template-specific settings fields.
	 * This is where each template displays its unique configuration UI.
	 */
	abstract public function render_settings();

	/**
	 * Generate schema markup for this template.
	 * Each template creates its own schema structure.
	 *
	 * @param array $context {
	 *     Optional. Per-page routing context.
	 *
	 *     @type string|null $location_filter      null = all locations; 'homepage' = locations with
	 *                                             blank or home-page URL; a URL string = only the
	 *                                             location(s) whose URL matches.
	 *     @type bool        $include_organization Whether to include the Organization node. Default true.
	 * }
	 * @return array Schema markup array.
	 */
	abstract public function generate_schema( $context = array() );

	/**
	 * Validate template-specific settings.
	 *
	 * @param array $input Raw input from form submission.
	 * @return array Validated and sanitized settings.
	 */
	abstract public function validate_settings( $input );

	/**
	 * Get default settings for this template.
	 *
	 * @return array Default settings structure.
	 */
	abstract protected function get_default_settings();

	/**
	 * =========================================================================
	 * SHARED METHODS - Available to all templates
	 * =========================================================================
	 */

	/**
	 * Get template settings with defaults merged.
	 *
	 * @return array Current settings.
	 */
	public function get_settings() {
		$settings = get_option( $this->option_name, array() );
		return wp_parse_args( $settings, $this->get_default_settings() );
	}

	/**
	 * Save template settings.
	 *
	 * @param array $settings Settings to save.
	 * @return bool Success.
	 */
	public function save_settings( $settings ) {
		$result = update_option( $this->option_name, $settings );
		if ( $result ) {
			$this->settings = $settings;
		}
		return $result;
	}

	/**
	 * Get template information.
	 *
	 * @return array Template metadata.
	 */
	public function get_template_info() {
		return array(
			'id'          => $this->template_id,
			'name'        => $this->template_name,
			'description' => $this->template_description,
		);
	}

	/**
	 * =========================================================================
	 * LOCATION MANAGEMENT UI
	 * =========================================================================
	 */

	/**
	 * Render location management UI.
	 * Displays fields for a single location.
	 *
	 * @param array $locations Optional locations array (defaults to settings).
	 */
	protected function render_location_manager( $locations = null ) {
		if ( null === $locations ) {
			$locations = $this->settings['locations'] ?? array();
		}

		// Render single location.
		if ( empty( $locations ) ) {
			$locations = array( $this->get_default_location() );
		} else {
			$locations = array( reset( $locations ) );
		}

		?>
		<div class="entisc-location-manager">
			<h3><?php esc_html_e( 'Location', 'entity-schema' ); ?></h3>
			<p><?php esc_html_e( 'Enter your business location details.', 'entity-schema' ); ?></p>

			<?php $this->render_single_location( 0, $locations[0] ); ?>
		</div>
		<?php
	}

	/**
	 * Render a single location block.
	 *
	 * @param int|string $index Location index.
	 * @param array      $location Location data.
	 * @param bool       $is_template Whether this is being rendered as a JS template.
	 */
	protected function render_single_location( $index, $location, $is_template = false ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		?>
		<div class="entisc-location-block" data-index="<?php echo esc_attr( $index ); ?>">
			<div class="entisc-location-content">
				<div class="entisc-field">
					<label><?php esc_html_e( 'Location Name', 'entity-schema' ); ?></label>
					<input type="text" name="<?php echo esc_attr( $this->option_name ); ?>[locations][<?php echo esc_attr( $index ); ?>][name]"
						value="<?php echo esc_attr( $location['name'] ?? '' ); ?>"
						placeholder="<?php echo esc_attr__( 'e.g., Downtown Office, Main Store', 'entity-schema' ); ?>">
					<small><?php esc_html_e( 'Optional: Helps you identify this location', 'entity-schema' ); ?></small>
				</div>

				<div class="entisc-field">
					<label>
						<input type="checkbox" name="<?php echo esc_attr( $this->option_name ); ?>[locations][<?php echo esc_attr( $index ); ?>][is_headquarters]"
							value="1" <?php checked( ! empty( $location['is_headquarters'] ) ); ?>>
						<?php esc_html_e( 'This is the headquarters/main location', 'entity-schema' ); ?>
					</label>
				</div>

				<h4><?php esc_html_e( 'Address', 'entity-schema' ); ?></h4>

				<div class="entisc-field">
					<label><?php esc_html_e( 'Street Address *', 'entity-schema' ); ?></label>
					<input type="text" name="<?php echo esc_attr( $this->option_name ); ?>[locations][<?php echo esc_attr( $index ); ?>][street_address]"
						value="<?php echo esc_attr( $location['street_address'] ?? '' ); ?>" required>
				</div>

				<div class="entisc-field-row">
					<div class="entisc-field">
						<label><?php esc_html_e( 'City *', 'entity-schema' ); ?></label>
						<input type="text" name="<?php echo esc_attr( $this->option_name ); ?>[locations][<?php echo esc_attr( $index ); ?>][city]"
							value="<?php echo esc_attr( $location['city'] ?? '' ); ?>" required>
					</div>

					<div class="entisc-field">
						<label><?php esc_html_e( 'State/Province *', 'entity-schema' ); ?></label>
						<input type="text" name="<?php echo esc_attr( $this->option_name ); ?>[locations][<?php echo esc_attr( $index ); ?>][state]"
							value="<?php echo esc_attr( $location['state'] ?? '' ); ?>"
							placeholder="NM" required>
					</div>
				</div>

				<div class="entisc-field-row">
					<div class="entisc-field">
						<label><?php esc_html_e( 'Postal Code *', 'entity-schema' ); ?></label>
						<input type="text" name="<?php echo esc_attr( $this->option_name ); ?>[locations][<?php echo esc_attr( $index ); ?>][zip]"
							value="<?php echo esc_attr( $location['zip'] ?? '' ); ?>" required>
					</div>

					<div class="entisc-field">
						<label><?php esc_html_e( 'Country *', 'entity-schema' ); ?></label>
						<input type="text" name="<?php echo esc_attr( $this->option_name ); ?>[locations][<?php echo esc_attr( $index ); ?>][country]"
							value="<?php echo esc_attr( $location['country'] ?? 'US' ); ?>"
							placeholder="US" required>
					</div>
				</div>

				<h4><?php esc_html_e( 'Geographic Coordinates', 'entity-schema' ); ?></h4>
				<p><small><?php esc_html_e( 'Optional but recommended for better local SEO.', 'entity-schema' ); ?> <a href="https://www.google.com/maps" target="_blank"><?php esc_html_e( 'Find on Google Maps', 'entity-schema' ); ?></a></small></p>

				<div class="entisc-field-row">
					<div class="entisc-field">
						<label><?php esc_html_e( 'Latitude', 'entity-schema' ); ?></label>
						<input type="text" name="<?php echo esc_attr( $this->option_name ); ?>[locations][<?php echo esc_attr( $index ); ?>][latitude]"
							value="<?php echo esc_attr( $location['latitude'] ?? '' ); ?>"
							placeholder="35.6870">
					</div>

					<div class="entisc-field">
						<label><?php esc_html_e( 'Longitude', 'entity-schema' ); ?></label>
						<input type="text" name="<?php echo esc_attr( $this->option_name ); ?>[locations][<?php echo esc_attr( $index ); ?>][longitude]"
							value="<?php echo esc_attr( $location['longitude'] ?? '' ); ?>"
							placeholder="-105.9378">
					</div>
				</div>

				<h4><?php esc_html_e( 'Contact Information', 'entity-schema' ); ?></h4>

				<div class="entisc-field">
					<label><?php esc_html_e( 'Phone Number', 'entity-schema' ); ?></label>
					<input type="tel" name="<?php echo esc_attr( $this->option_name ); ?>[locations][<?php echo esc_attr( $index ); ?>][phone]"
						value="<?php echo esc_attr( $location['phone'] ?? '' ); ?>"
						placeholder="(505) 555-0100">
				</div>

				<div class="entisc-field">
					<label><?php esc_html_e( 'Email Address', 'entity-schema' ); ?></label>
					<input type="email" name="<?php echo esc_attr( $this->option_name ); ?>[locations][<?php echo esc_attr( $index ); ?>][email]"
						value="<?php echo esc_attr( $location['email'] ?? '' ); ?>">
				</div>

				<div class="entisc-field">
					<label><?php esc_html_e( 'Location URL', 'entity-schema' ); ?></label>
					<input type="url" name="<?php echo esc_attr( $this->option_name ); ?>[locations][<?php echo esc_attr( $index ); ?>][url]"
						value="<?php echo esc_attr( $location['url'] ?? '' ); ?>"
						placeholder="<?php echo esc_url( home_url() ); ?>">
					<small><?php esc_html_e( 'Specific page for this location (optional)', 'entity-schema' ); ?></small>
				</div>

				<?php $this->render_hours_ui( $index, $location['hours'] ?? array() ); ?>
				<?php $this->render_service_area_ui( $index, $location ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the per-location schema validation links.
	 *
	 * Shows "Test with Google Rich Results" and "Validate at Schema.org" links for
	 * a location's designated page URL, plus a save-first reminder and a
	 * public-access note. Hidden when the URL is empty; the admin JS
	 * (entisc-location-validate) updates the links live and toggles visibility as
	 * the URL field changes. Must be called INSIDE an element with class
	 * "entisc-loc-url-field" (alongside the .entisc-loc-url input) so the JS can
	 * pair the links to their field.
	 *
	 * @param string $url The location's current page URL (may be empty).
	 * @return void
	 */
	protected function render_location_validation_links( $url ) {
		$url    = trim( (string) $url );
		$hidden = ( '' === $url );
		$google = $hidden ? '#' : esc_url( 'https://search.google.com/test/rich-results?url=' . rawurlencode( $url ) );
		$schema = $hidden ? '#' : esc_url( 'https://validator.schema.org/#url=' . rawurlencode( $url ) );
		?>
		<div class="entisc-loc-validate"<?php echo $hidden ? ' style="display:none;"' : ''; ?>>
			<a class="entisc-loc-validate-google" href="<?php echo esc_url( $google ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Test with Google Rich Results', 'entity-schema' ); ?></a>
			<a class="entisc-loc-validate-schema" href="<?php echo esc_url( $schema ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Validate at Schema.org', 'entity-schema' ); ?></a>
			<p class="entisc-loc-validate-note"><?php esc_html_e( 'Validates the last saved version. Save changes before testing.', 'entity-schema' ); ?></p>
			<p class="entisc-loc-validate-subnote"><?php esc_html_e( 'Works on publicly accessible pages only.', 'entity-schema' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Get default location structure.
	 *
	 * @return array
	 */
	protected function get_default_location() {
		return array(
			'name'                => '',
			'is_headquarters'     => false,
			'street_address'      => '',
			'city'                => '',
			'state'               => '',
			'zip'                 => '',
			'country'             => 'US',
			'latitude'            => '',
			'longitude'           => '',
			'phone'               => '',
			'email'               => '',
			'url'                 => '',
			'hours'               => $this->get_default_hours(),
			'service_area_type'   => 'none',
			'service_area_radius' => '',
			'service_area_unit'   => 'mi',
			'service_area_named'  => '',
		);
	}

	/**
	 * =========================================================================
	 * HOURS OF OPERATION UI
	 * =========================================================================
	 */

	/**
	 * Render hours of operation UI.
	 *
	 * @param int|string $location_index Location index (null for global/flat hours).
	 * @param array      $hours_data Current hours data.
	 * @param string     $field_key Explicit flat field key (e.g. an amenity's
	 *                              hours option). Takes precedence over
	 *                              $location_index when provided.
	 */
	protected function render_hours_ui( $location_index = null, $hours_data = array(), $field_key = null ) {
		if ( null !== $field_key ) {
			$field_prefix = "{$this->option_name}[{$field_key}]";
			$unique_id    = "key-{$field_key}";
		} elseif ( null !== $location_index ) {
			$field_prefix = "{$this->option_name}[locations][{$location_index}][hours]";
			$unique_id    = "loc-{$location_index}";
		} else {
			$field_prefix = "{$this->option_name}[hours]";
			$unique_id    = 'global';
		}

		$hours = wp_parse_args( $hours_data, $this->get_default_hours() );

		?>
		<div class="entisc-hours-section">
			<h4><?php esc_html_e( 'Hours of Operation', 'entity-schema' ); ?></h4>

			<div class="entisc-field">
				<button type="button" class="button button-secondary entisc-copy-hours" data-target="<?php echo esc_attr( $unique_id ); ?>">
					<?php esc_html_e( 'Copy Monday to All Days', 'entity-schema' ); ?>
				</button>
				<small style="display:block;margin-top:5px;"><?php esc_html_e( 'Fill Monday first, then click to apply to all days', 'entity-schema' ); ?></small>
			</div>

			<?php
			$days = array( 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday' );
			foreach ( $days as $day ) :
				$day_name = ucfirst( $day );
				?>
			<div class="entisc-hours-row" data-day="<?php echo esc_attr( $day ); ?>" data-group="<?php echo esc_attr( $unique_id ); ?>">
				<label><?php echo esc_html( $day_name ); ?></label>
				<input type="time"
					name="<?php echo esc_attr( $field_prefix ); ?>[<?php echo esc_attr( $day ); ?>][open]"
					value="<?php echo esc_attr( $hours[ $day ]['open'] ?? '' ); ?>"
					class="entisc-hours-open">
				<span><?php esc_html_e( 'to', 'entity-schema' ); ?></span>
				<input type="time"
					name="<?php echo esc_attr( $field_prefix ); ?>[<?php echo esc_attr( $day ); ?>][close]"
					value="<?php echo esc_attr( $hours[ $day ]['close'] ?? '' ); ?>"
					class="entisc-hours-close">
				<label style="display:inline;font-weight:normal;margin-left:10px;">
					<input type="checkbox"
						name="<?php echo esc_attr( $field_prefix ); ?>[<?php echo esc_attr( $day ); ?>][closed]"
						value="1"
						class="entisc-hours-closed"
						<?php checked( ! empty( $hours[ $day ]['closed'] ) ); ?>>
					<?php esc_html_e( 'Closed', 'entity-schema' ); ?>
				</label>
			</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Get default hours structure.
	 *
	 * @return array
	 */
	protected function get_default_hours() {
		$default_day = array(
			'open'   => '',
			'close'  => '',
			'closed' => false,
		);
		return array(
			'monday'    => $default_day,
			'tuesday'   => $default_day,
			'wednesday' => $default_day,
			'thursday'  => $default_day,
			'friday'    => $default_day,
			'saturday'  => $default_day,
			'sunday'    => $default_day,
		);
	}

	/**
	 * Build a get_default_hours()-shaped array with all seven days open.
	 *
	 * Used to express an "open 24/7" selection as a structured hours array so it
	 * flows through generate_hours_schema() like any other entry.
	 *
	 * @param string $open  Opening time (e.g. '00:00').
	 * @param string $close Closing time (e.g. '23:59').
	 * @return array Hours array with every day open $open-$close, closed=false.
	 */
	protected function full_week_hours( $open, $close ) {
		$day   = array(
			'open'   => $open,
			'close'  => $close,
			'closed' => false,
		);
		$hours = array();
		foreach ( array( 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday' ) as $name ) {
			$hours[ $name ] = $day;
		}
		return $hours;
	}

	/**
	 * Sanitize structured hours data.
	 *
	 * @param mixed $hours_data Hours data (array or legacy string).
	 * @return array Sanitized hours array.
	 */
	protected function sanitize_hours( $hours_data ) {
		if ( ! is_array( $hours_data ) ) {
			return array();
		}

		$valid_days = array( 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday' );
		$sanitized  = array();

		foreach ( $valid_days as $day ) {
			if ( isset( $hours_data[ $day ] ) && is_array( $hours_data[ $day ] ) ) {
				$sanitized[ $day ] = array(
					'open'   => sanitize_text_field( $hours_data[ $day ]['open'] ?? '' ),
					'close'  => sanitize_text_field( $hours_data[ $day ]['close'] ?? '' ),
					'closed' => ! empty( $hours_data[ $day ]['closed'] ),
				);
			}
		}

		return $sanitized;
	}

	/**
	 * =========================================================================
	 * SERVICE AREA UI
	 * =========================================================================
	 */

	/**
	 * Render service area UI for a location.
	 *
	 * @param int|string $location_index Location index.
	 * @param array      $location Location data.
	 */
	protected function render_service_area_ui( $location_index, $location ) {
		$service_area_type = $location['service_area_type'] ?? 'none';
		?>
		<div class="entisc-service-area-section">
			<h4><?php esc_html_e( 'Service Area', 'entity-schema' ); ?></h4>
			<p><small><?php esc_html_e( 'Define the geographic area this location serves (optional)', 'entity-schema' ); ?></small></p>

			<div class="entisc-field">
				<label><?php esc_html_e( 'Service Area Type', 'entity-schema' ); ?></label>
				<select name="<?php echo esc_attr( $this->option_name ); ?>[locations][<?php echo esc_attr( $location_index ); ?>][service_area_type]"
					class="entisc-service-area-type">
					<option value="none" <?php selected( $service_area_type, 'none' ); ?>><?php esc_html_e( 'No service area', 'entity-schema' ); ?></option>
					<option value="radius" <?php selected( $service_area_type, 'radius' ); ?>><?php esc_html_e( 'Radius (miles/km)', 'entity-schema' ); ?></option>
					<option value="named" <?php selected( $service_area_type, 'named' ); ?>><?php esc_html_e( 'Named areas (cities/counties)', 'entity-schema' ); ?></option>
				</select>
			</div>

			<div class="entisc-service-area-radius" style="<?php echo esc_attr( 'radius' !== $service_area_type ? 'display:none;' : '' ); ?>">
				<div class="entisc-field-row">
					<div class="entisc-field">
						<label><?php esc_html_e( 'Radius', 'entity-schema' ); ?></label>
						<input type="number"
							name="<?php echo esc_attr( $this->option_name ); ?>[locations][<?php echo esc_attr( $location_index ); ?>][service_area_radius]"
							value="<?php echo esc_attr( $location['service_area_radius'] ?? '' ); ?>"
							placeholder="50">
					</div>
					<div class="entisc-field">
						<label><?php esc_html_e( 'Unit', 'entity-schema' ); ?></label>
						<select name="<?php echo esc_attr( $this->option_name ); ?>[locations][<?php echo esc_attr( $location_index ); ?>][service_area_unit]">
							<option value="mi" <?php selected( ( $location['service_area_unit'] ?? 'mi' ), 'mi' ); ?>><?php esc_html_e( 'Miles', 'entity-schema' ); ?></option>
							<option value="km" <?php selected( ( $location['service_area_unit'] ?? 'mi' ), 'km' ); ?>><?php esc_html_e( 'Kilometers', 'entity-schema' ); ?></option>
						</select>
					</div>
				</div>
			</div>

			<div class="entisc-service-area-named" style="<?php echo esc_attr( 'named' !== $service_area_type ? 'display:none;' : '' ); ?>">
				<div class="entisc-field">
					<label><?php esc_html_e( 'Named Areas', 'entity-schema' ); ?></label>
					<textarea name="<?php echo esc_attr( $this->option_name ); ?>[locations][<?php echo esc_attr( $location_index ); ?>][service_area_named]"
						rows="3"
						placeholder="<?php echo esc_attr__( 'e.g., Santa Fe County, Los Alamos County, Taos County', 'entity-schema' ); ?>"><?php echo esc_textarea( $location['service_area_named'] ?? '' ); ?></textarea>
					<small><?php esc_html_e( 'Enter cities, counties, or regions separated by commas', 'entity-schema' ); ?></small>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render a per-location service-area override (typed repeater).
	 *
	 * Mirrors the global service-area repeater's structure for a single location.
	 * Leaving it empty makes the location inherit the global service areas at
	 * output time; adding areas here overrides them for this location only. Used
	 * by templates whose location markup supports a DOM-clone repeater (Universal).
	 *
	 * @param int|string $location_index Location index (or a clone placeholder).
	 * @param array      $location        Location data.
	 */
	protected function render_location_service_areas( $location_index, $location ) {
		$areas = ( ! empty( $location['service_areas'] ) && is_array( $location['service_areas'] ) ) ? $location['service_areas'] : array();
		?>
		<div class="entisc-loc-service-areas" data-loc-index="<?php echo esc_attr( $location_index ); ?>">
			<h4><?php esc_html_e( 'Service Area (location override)', 'entity-schema' ); ?></h4>
			<p><small><?php esc_html_e( 'Leave blank to use the main service areas above. Add areas here to override them for this location only.', 'entity-schema' ); ?></small></p>
			<div class="entisc-loc-sa-items">
				<?php
				foreach ( $areas as $aidx => $area ) {
					$this->render_location_service_area_row( $location_index, $aidx, $area );
				}
				?>
			</div>
			<button type="button" class="button button-small entisc-loc-add-service-area">
				<span class="dashicons dashicons-plus-alt"></span> <?php esc_html_e( 'Add Area', 'entity-schema' ); ?>
			</button>
		</div>
		<?php
	}

	/**
	 * Render a single per-location service-area row.
	 *
	 * The "County" type is intentionally absent (not a valid areaServed target);
	 * a county is entered as AdministrativeArea or City. The JS clone template
	 * uses {{LOC}}/{{AREA}} placeholders for the indices.
	 *
	 * @param int|string $location_index Location index.
	 * @param int|string $area_index     Area index within the location.
	 * @param array      $area           Area data ({type, name}).
	 */
	protected function render_location_service_area_row( $location_index, $area_index, $area = array() ) {
		$name_base = $this->option_name . '[locations][' . $location_index . '][service_areas][' . $area_index . ']';
		$type      = $area['type'] ?? 'City';
		?>
		<div class="entisc-loc-sa-item" style="display:flex; gap:8px; align-items:flex-end; margin-bottom:8px;">
			<div class="entisc-field">
				<label><?php esc_html_e( 'Area Type', 'entity-schema' ); ?></label>
				<select name="<?php echo esc_attr( $name_base ); ?>[type]">
					<option value="City" <?php selected( $type, 'City' ); ?>>City</option>
					<option value="State" <?php selected( $type, 'State' ); ?>>State</option>
					<option value="Country" <?php selected( $type, 'Country' ); ?>>Country</option>
					<option value="AdministrativeArea" <?php selected( $type, 'AdministrativeArea' ); ?>>AdministrativeArea</option>
				</select>
			</div>
			<div class="entisc-field" style="flex:2;">
				<label><?php esc_html_e( 'Area Name', 'entity-schema' ); ?></label>
				<input type="text" name="<?php echo esc_attr( $name_base ); ?>[name]" value="<?php echo esc_attr( $area['name'] ?? '' ); ?>" placeholder="<?php echo esc_attr__( 'e.g., Santa Fe', 'entity-schema' ); ?>">
			</div>
			<button type="button" class="button button-small button-link-delete entisc-loc-remove-service-area"><?php esc_html_e( 'Remove', 'entity-schema' ); ?></button>
		</div>
		<?php
	}

	/**
	 * =========================================================================
	 * MEDIA SELECTOR UI
	 * =========================================================================
	 */

	/**
	 * Render the shared WordPress Media Library selector.
	 *
	 * Single source of truth for every image/logo field. It renders two states
	 * and detects the saved state on load: with a stored value it shows the
	 * preview + "Change"/"Delete"; empty it shows a single "Select" button. The
	 * media JS (entisc-admin-media.js) wires Select/Change/Delete via event
	 * delegation keyed on the unique data-target selector, so repeated and cloned
	 * instances operate independently.
	 *
	 * By default the field names are derived from $field_id and the template's
	 * option (the URL goes to [{field_id}_url], the attachment ID to [{field_id}]).
	 * For repeater rows or for back-compatible Pro fields that store the URL under
	 * an existing key, pass $args to override:
	 *   - 'dom_id'   : unique DOM id base for this instance (defaults to $field_id).
	 *   - 'url_name' : full name attribute for the visible URL input.
	 *   - 'id_name'  : full name attribute for the hidden attachment-ID input.
	 *
	 * @param string $field_id          Field ID (also the default DOM id).
	 * @param string $field_label       Field label.
	 * @param mixed  $current_value     Current media attachment ID.
	 * @param string $field_description Optional description.
	 * @param string $current_url       Persisted URL (manual paste or prior selection); preferred over the ID-derived URL so pasted URLs survive round-trips.
	 * @param array  $args              Optional name/DOM overrides (see above).
	 */
	protected function render_media_selector( $field_id, $field_label, $current_value = '', $field_description = '', $current_url = '', $args = array() ) {
		$dom      = ! empty( $args['dom_id'] ) ? $args['dom_id'] : $field_id;
		$id_name  = ! empty( $args['id_name'] ) ? $args['id_name'] : $this->option_name . '[' . $field_id . ']';
		$url_name = ! empty( $args['url_name'] ) ? $args['url_name'] : $this->option_name . '[' . $field_id . '_url]';

		$image_url = $current_url;
		if ( empty( $image_url ) && $current_value ) {
			$image_url = wp_get_attachment_image_url( $current_value, 'medium' );
		}
		$has_image = ! empty( $current_value ) || ! empty( $image_url );

		?>
		<div class="entisc-field">
			<label for="<?php echo esc_attr( $dom ); ?>_url"><?php echo esc_html( $field_label ); ?></label>
			<div class="entisc-media-field">
				<!-- Visible URL input field for direct paste -->
				<input type="url"
					id="<?php echo esc_attr( $dom ); ?>_url"
					name="<?php echo esc_attr( $url_name ); ?>"
					value="<?php echo esc_attr( $image_url ); ?>"
					class="entisc-media-url"
					data-id-field="#<?php echo esc_attr( $dom ); ?>"
					data-preview="#<?php echo esc_attr( $dom ); ?>-preview"
					placeholder="https://yoursite.com/image.jpg"
					style="width: 100%; max-width: 500px;">

				<!-- Hidden field for media ID -->
				<input type="hidden"
					id="<?php echo esc_attr( $dom ); ?>"
					name="<?php echo esc_attr( $id_name ); ?>"
					value="<?php echo esc_attr( $current_value ); ?>"
					class="entisc-media-id">

				<div style="margin-top: 8px;">
					<button type="button" class="button entisc-media-upload-btn" data-target="#<?php echo esc_attr( $dom ); ?>" data-url-field="#<?php echo esc_attr( $dom ); ?>_url">
						<?php echo $has_image ? esc_html__( 'Change Image', 'entity-schema' ) : esc_html__( 'Select from Media Library', 'entity-schema' ); ?>
					</button>
					<?php if ( $has_image ) : ?>
					<button type="button" class="button button-link-delete entisc-media-remove-btn" data-target="#<?php echo esc_attr( $dom ); ?>" data-url-field="#<?php echo esc_attr( $dom ); ?>_url">
						<?php esc_html_e( 'Delete Image', 'entity-schema' ); ?>
					</button>
					<?php endif; ?>
				</div>

				<div class="entisc-media-preview" id="<?php echo esc_attr( $dom ); ?>-preview" style="margin-top: 10px;">
					<?php if ( $image_url ) : ?>
						<img src="<?php echo esc_url( $image_url ); ?>" alt="" style="max-width: 150px; height: auto; border: 1px solid #ddd; border-radius: 4px;">
					<?php endif; ?>
				</div>
			</div>
			<?php if ( $field_description ) : ?>
				<small><?php echo esc_html( $field_description ); ?></small>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * =========================================================================
	 * SCHEMA GENERATION HELPERS
	 * =========================================================================
	 */

	/**
	 * Generate PostalAddress schema object.
	 *
	 * @param array $location_data Location data.
	 * @return array|null Address schema or null if incomplete.
	 */
	protected function generate_address_schema( $location_data ) {
		if ( empty( $location_data['street_address'] ) || empty( $location_data['city'] ) ) {
			return null;
		}

		return array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => $location_data['street_address'],
			'addressLocality' => $location_data['city'],
			'addressRegion'   => $location_data['state'] ?? '',
			'postalCode'      => $location_data['zip'] ?? '',
			'addressCountry'  => $location_data['country'] ?? 'US',
		);
	}

	/**
	 * Normalize a stored service-area type to a valid schema.org areaServed target.
	 *
	 * The areaServed property accepts Text, AdministrativeArea, GeoShape, or Place;
	 * AdministrativeArea's subtypes are City, State, Country, and SchoolDistrict.
	 * There is no "County" type, so legacy stored "County" values are mapped to
	 * the generic AdministrativeArea (a county is a valid AdministrativeArea).
	 * Any unrecognized value falls back to City, preserving prior behavior.
	 *
	 * @param string $type Stored area type.
	 * @return string A valid schema.org type for areaServed.
	 */
	protected function normalize_area_type( $type ) {
		$type = (string) $type;
		if ( 'County' === $type ) {
			return 'AdministrativeArea';
		}
		$valid = array( 'City', 'State', 'Country', 'AdministrativeArea' );
		return in_array( $type, $valid, true ) ? $type : 'City';
	}

	/**
	 * Build an areaServed array from a list of structured service-area entries.
	 *
	 * Each entry is {type, name, same_as}; the type is normalized (see
	 * normalize_area_type()) and blank-named entries are skipped. Returns an
	 * array of name-only typed nodes (with optional sameAs), matching the shape
	 * the templates have always emitted. Returns an empty array when there is
	 * nothing valid to emit, so callers can omit areaServed entirely.
	 *
	 * @param mixed $areas List of service-area entries.
	 * @return array areaServed nodes (possibly empty).
	 */
	protected function build_area_served( $areas ) {
		if ( empty( $areas ) || ! is_array( $areas ) ) {
			return array();
		}
		$out = array();
		foreach ( $areas as $area ) {
			if ( ! is_array( $area ) || empty( $area['name'] ) ) {
				continue;
			}
			$entry = array(
				'@type' => $this->normalize_area_type( $area['type'] ?? 'City' ),
				'name'  => $area['name'],
			);
			if ( ! empty( $area['same_as'] ) ) {
				$entry['sameAs'] = esc_url( $area['same_as'] );
			}
			$out[] = $entry;
		}
		return $out;
	}

	/**
	 * Sanitize a list of structured service-area entries for storage.
	 *
	 * Mirrors build_area_served()'s normalization at the save layer: each entry's
	 * type is normalized (legacy "County" -> "AdministrativeArea"), the name is
	 * sanitized, and blank-named entries are dropped. Used for both the global
	 * service-area repeater and any per-location override.
	 *
	 * @param mixed $areas Raw submitted service-area entries.
	 * @return array Sanitized entries ({type, name, same_as}).
	 */
	protected function sanitize_service_areas( $areas ) {
		if ( empty( $areas ) || ! is_array( $areas ) ) {
			return array();
		}
		$out = array();
		foreach ( $areas as $area ) {
			if ( ! is_array( $area ) || empty( $area['name'] ) ) {
				continue;
			}
			$out[] = array(
				'type'    => $this->normalize_area_type( $area['type'] ?? 'City' ),
				'name'    => sanitize_text_field( $area['name'] ),
				'same_as' => esc_url_raw( $area['same_as'] ?? '' ),
			);
		}
		return $out;
	}

	/**
	 * Build a plain-Text areaServed array from a newline-separated string.
	 *
	 * Used by the per-location override on templates whose location markup is
	 * built as JS strings (Healthcare, Nonprofit), where one area is entered per
	 * line. Each non-empty line is emitted as a plain Text value, which is a
	 * valid areaServed target. Subtypes are intentionally NOT inferred from the
	 * text.
	 *
	 * @param mixed $text Newline-separated area names.
	 * @return array List of Text strings (possibly empty).
	 */
	protected function build_area_served_text( $text ) {
		if ( ! is_string( $text ) || '' === trim( $text ) ) {
			return array();
		}
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n/', $text ) as $line ) {
			$line = trim( $line );
			if ( '' !== $line ) {
				$out[] = $line;
			}
		}
		return $out;
	}

	/**
	 * Generate OpeningHoursSpecification schema array.
	 *
	 * @param array $hours_data Hours data.
	 * @return array Array of OpeningHoursSpecification objects.
	 */
	protected function generate_hours_schema( $hours_data ) {
		// Defensive: legacy data may have stored hours as a string or other scalar.
		// Iterating over a non-array fatals on PHP 8.x.
		if ( ! is_array( $hours_data ) || empty( $hours_data ) ) {
			return array();
		}

		$hours_array = array();
		$days_map    = array(
			'monday'    => 'Monday',
			'tuesday'   => 'Tuesday',
			'wednesday' => 'Wednesday',
			'thursday'  => 'Thursday',
			'friday'    => 'Friday',
			'saturday'  => 'Saturday',
			'sunday'    => 'Sunday',
		);

		foreach ( $hours_data as $day => $times ) {
			// Skip if marked as closed or no times set.
			if ( ! empty( $times['closed'] ) || empty( $times['open'] ) || empty( $times['close'] ) ) {
				continue;
			}

			$day_name = $days_map[ $day ] ?? ucfirst( $day );

			$hours_array[] = array(
				'@type'     => 'OpeningHoursSpecification',
				'dayOfWeek' => $day_name,
				'opens'     => $times['open'],
				'closes'    => $times['close'],
			);
		}

		return $hours_array;
	}

	/**
	 * Generate GeoCoordinates schema object.
	 *
	 * @param string $latitude Latitude.
	 * @param string $longitude Longitude.
	 * @return array|null Geo schema or null if incomplete.
	 */
	protected function generate_geo_schema( $latitude, $longitude ) {
		if ( empty( $latitude ) || empty( $longitude ) ) {
			return null;
		}

		return array(
			'@type'     => 'GeoCoordinates',
			'latitude'  => (string) $latitude,
			'longitude' => (string) $longitude,
		);
	}

	/**
	 * Generate ContactPoint schema object.
	 *
	 * @param array $contact_data Contact point data.
	 * @return array ContactPoint schema.
	 */
	protected function generate_contact_point_schema( $contact_data ) {
		$contact_point = array(
			'@type'       => 'ContactPoint',
			'contactType' => $contact_data['type'] ?? 'customer service',
		);

		if ( ! empty( $contact_data['telephone'] ) ) {
			$contact_point['telephone'] = $this->sanitize_phone( $contact_data['telephone'] );
		}

		if ( ! empty( $contact_data['email'] ) ) {
			$contact_point['email'] = sanitize_email( $contact_data['email'] );
		}

		if ( ! empty( $contact_data['available_language'] ) ) {
			$contact_point['availableLanguage'] = $contact_data['available_language'];
		}

		return $contact_point;
	}

	/**
	 * Generate ImageObject schema from media ID.
	 *
	 * @param int $image_id WordPress media ID.
	 * @return array|null ImageObject schema or null if invalid.
	 */
	protected function generate_image_schema( $image_id ) {
		if ( empty( $image_id ) ) {
			return null;
		}

		$image_url = wp_get_attachment_image_url( $image_id, 'full' );
		if ( ! $image_url ) {
			return null;
		}

		$image_meta = wp_get_attachment_metadata( $image_id );

		$image_object = array(
			'@type'      => 'ImageObject',
			'url'        => $image_url,
			'contentUrl' => $image_url,
		);

		if ( ! empty( $image_meta['width'] ) ) {
			$image_object['width'] = $image_meta['width'];
		}

		if ( ! empty( $image_meta['height'] ) ) {
			$image_object['height'] = $image_meta['height'];
		}

		return $image_object;
	}

	/**
	 * Generate service area schema.
	 *
	 * @param array $location_data Location with service area data.
	 * @return array|null Service area schema or null.
	 */
	protected function generate_service_area_schema( $location_data ) {
		$type = $location_data['service_area_type'] ?? 'none';

		if ( 'radius' === $type && ! empty( $location_data['service_area_radius'] ) ) {
			// Generate GeoCircle.
			if ( empty( $location_data['latitude'] ) || empty( $location_data['longitude'] ) ) {
				return null;
			}

			return array(
				'@type'       => 'GeoCircle',
				'geoMidpoint' => array(
					'@type'     => 'GeoCoordinates',
					'latitude'  => (string) $location_data['latitude'],
					'longitude' => (string) $location_data['longitude'],
				),
				'geoRadius'   => $location_data['service_area_radius'] . ' ' . ( $location_data['service_area_unit'] ?? 'mi' ),
			);
		} elseif ( 'named' === $type && ! empty( $location_data['service_area_named'] ) && is_string( $location_data['service_area_named'] ) ) {
			// Generate array of place names.
			$areas = array_map( 'trim', explode( ',', $location_data['service_area_named'] ) );
			$areas = array_filter( $areas ); // Remove empty values.

			if ( empty( $areas ) ) {
				return null;
			}

			// Return as array of place names (simple format).
			return $areas;
		}

		return null;
	}

	/**
	 * =========================================================================
	 * SANITIZATION HELPERS
	 * =========================================================================
	 */

	/**
	 * Sanitize URL.
	 *
	 * @param string $url URL to sanitize.
	 * @return string Sanitized URL.
	 */
	protected function sanitize_url( $url ) {
		return esc_url_raw( $url );
	}

	/**
	 * Sanitize phone number.
	 * Keeps only numbers, plus, minus, parentheses, and spaces.
	 *
	 * @param string $phone Phone number.
	 * @return string Sanitized phone.
	 */
	protected function sanitize_phone( $phone ) {
		return preg_replace( '/[^0-9+\-\(\)\s]/', '', $phone );
	}

	/**
	 * Sanitize text field.
	 *
	 * @param string $text Text to sanitize.
	 * @return string Sanitized text.
	 */
	protected function sanitize_text( $text ) {
		return sanitize_text_field( $text );
	}

	/**
	 * Sanitize textarea.
	 *
	 * @param string $text Text to sanitize.
	 * @return string Sanitized text.
	 */
	protected function sanitize_textarea( $text ) {
		return sanitize_textarea_field( $text );
	}

	/**
	 * =========================================================================
	 * GOOGLE BUSINESS PROFILE URL (sameAs)
	 * =========================================================================
	 */

	/**
	 * Validate and lightly clean a public Google Business Profile / Maps URL.
	 *
	 * "World A": this field stores a public Google Maps location URL and feeds
	 * the business's sameAs. We validate and store close to as-is -- no
	 * coordinate parsing, Place ID lookup, or redirect resolution (geo
	 * coordinates live in a separate field). Light clean: trim, normalize the
	 * scheme to https, lower-case the host, and strip tracking params
	 * (entry, g_ep, g_st, hl, utm_*) while KEEPING cid (the ?cid= payload
	 * identifies the place). The query string is filtered key-by-key rather than
	 * blanket-stripped so cid survives.
	 *
	 * Empty input is valid: returns an empty url with no error, so callers store
	 * empty and omit sameAs entirely. Hard-rejects (url empty + an error code)
	 * the private business.google.com dashboard, opaque Google share links
	 * (share.google, search.app), /maps/search/ links, non-Google hosts, and
	 * anything that does not parse as a URL.
	 *
	 * @param string $raw Raw user input.
	 * @return array {
	 *     @type string $url   Cleaned URL, or '' when empty or rejected.
	 *     @type string $error Error code ('dashboard'|'opaque_share'|'search'|
	 *                         'non_google'|'malformed'), or '' on accept/empty.
	 * }
	 */
	public function validate_gbp_url( $raw ) {
		$result = array(
			'url'   => '',
			'error' => '',
		);

		$raw = trim( (string) $raw );
		if ( '' === $raw ) {
			return $result; // Empty is valid -> sameAs entry omitted.
		}

		$parts = wp_parse_url( $raw );

		// A bare host with no scheme (e.g. "maps.app.goo.gl/x") parses as a path.
		// Retry once with https prepended, but only when there is no whitespace
		// so typed prose still falls through to the malformed branch.
		if ( ( empty( $parts ) || empty( $parts['host'] ) ) && empty( $parts['scheme'] ) && false === strpos( $raw, ' ' ) ) {
			$parts = wp_parse_url( 'https://' . $raw );
		}

		if ( empty( $parts ) || empty( $parts['host'] ) ) {
			$result['error'] = 'malformed';
			return $result;
		}

		$host = strtolower( $parts['host'] );
		$bare = preg_replace( '/^www\./', '', $host );

		// Private dashboard -- checked explicitly so it gets its own message and
		// never slips through generic Google-host detection.
		if ( 'business.google.com' === $bare ) {
			$result['error'] = 'dashboard';
			return $result;
		}

		// Opaque Google share links (share.google, search.app) can point to
		// anything, so they get their own message rather than the generic
		// non-Google reject. Checked before the non_google branch below.
		if ( 'share.google' === $bare || 'search.app' === $bare ) {
			$result['error'] = 'opaque_share';
			return $result;
		}

		// Explicit host+path allowlist. A Google host alone is never enough: a
		// /maps/place/ path identifies a specific listing, whereas /maps,
		// /maps/dir/, /maps/search/, /search, accounts.google.com, and dead bare
		// goo.gl short links do not. Bias to rejection -- when in doubt, reject.
		$path          = $parts['path'] ?? '';
		$query         = $parts['query'] ?? '';
		$is_place_path = ( 0 === strpos( $path, '/maps/place/' ) );
		$has_cid       = $this->gbp_query_has_cid( $query );

		if ( 'maps.app.goo.gl' === $bare || 'g.page' === $bare ) {
			// Dedicated public share host + legacy g.page short link: any path.
			$accepted = true;
		} elseif ( 'goo.gl' === $bare ) {
			// Legacy: goo.gl is a dead general shortener except /maps/ links.
			$accepted = ( 0 === strpos( $path, '/maps/' ) );
		} elseif ( preg_match( '/^maps\.google\.[a-z][a-z.]+$/', $bare ) ) {
			// The maps subdomain is a Maps host, but still needs a place path or
			// a ?cid= payload to name a specific listing.
			$accepted = ( $is_place_path || $has_cid );
		} elseif ( preg_match( '/^google\.[a-z][a-z.]+$/', $bare ) ) {
			// Bare google.<tld> must carry a /maps/place/ location path.
			$accepted = $is_place_path;
		} else {
			$accepted = false;
		}

		if ( ! $accepted ) {
			// Split the reject taxonomy so the user gets an accurate message: a
			// Google host that just missed the allowlist ("doesn't look like a
			// business-listing link") reads very differently from a non-Google
			// host ("needs to be a Google Maps link"). A Maps *search* link is
			// called out specifically.
			if ( $this->gbp_is_google_host( $bare ) ) {
				$result['error'] = ( false !== stripos( $path, '/maps/search/' ) ) ? 'search' : 'malformed';
			} else {
				$result['error'] = 'non_google';
			}
			return $result;
		}

		// Light clean: force https, keep host/path, filter the query, keep cid.
		$clean = 'https://' . $host;
		if ( ! empty( $parts['port'] ) ) {
			$clean .= ':' . $parts['port'];
		}
		$clean .= $path;

		$query = $this->strip_gbp_tracking_params( $parts['query'] ?? '' );
		if ( '' !== $query ) {
			$clean .= '?' . $query;
		}
		if ( ! empty( $parts['fragment'] ) ) {
			$clean .= '#' . $parts['fragment'];
		}

		$result['url'] = esc_url_raw( $clean );
		return $result;
	}

	/**
	 * Strip tracking params from a Google Maps URL query string, keeping cid.
	 *
	 * Removes entry, g_ep, g_st, hl and any utm_* keys; preserves every other
	 * key=value pair (notably cid) in its original order and raw form so the
	 * stored value stays close to as-is.
	 *
	 * @param string $query Raw query string (without the leading '?').
	 * @return string Filtered query string (without the leading '?').
	 */
	private function strip_gbp_tracking_params( $query ) {
		if ( ! is_string( $query ) || '' === $query ) {
			return '';
		}
		$drop = array( 'authuser', 'entry', 'g_ep', 'g_st', 'hl' );
		$kept = array();
		foreach ( explode( '&', $query ) as $pair ) {
			if ( '' === $pair ) {
				continue;
			}
			$eq    = strpos( $pair, '=' );
			$key   = ( false === $eq ) ? $pair : substr( $pair, 0, $eq );
			$key_l = strtolower( $key );
			if ( in_array( $key_l, $drop, true ) || 0 === strpos( $key_l, 'utm_' ) ) {
				continue;
			}
			$kept[] = $pair;
		}
		return implode( '&', $kept );
	}

	/**
	 * Whether a raw query string carries a cid key (case-insensitive).
	 *
	 * The cid key is the Maps place identifier on maps.google.<tld> root URLs, so
	 * its presence is part of the allowlist gate (it is never stripped).
	 *
	 * @param string $query Raw query string (without the leading '?').
	 * @return bool True if a cid=... pair is present.
	 */
	private function gbp_query_has_cid( $query ) {
		if ( ! is_string( $query ) || '' === $query ) {
			return false;
		}
		foreach ( explode( '&', $query ) as $pair ) {
			if ( '' === $pair ) {
				continue;
			}
			$eq  = strpos( $pair, '=' );
			$key = ( false === $eq ) ? $pair : substr( $pair, 0, $eq );
			if ( 'cid' === strtolower( $key ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether a (www-stripped, lowercased) host is Google-owned.
	 *
	 * Used only to pick the reject MESSAGE: a Google host that missed the
	 * allowlist gets the "doesn't look like a business-listing link" copy, while
	 * a non-Google host gets the "needs to be a Google Maps link" copy. The
	 * opaque-share (share.google/search.app) and dashboard hosts are handled
	 * before this is consulted.
	 *
	 * @param string $bare Lowercased host with any leading "www." removed.
	 * @return bool True if the host is a Google property.
	 */
	private function gbp_is_google_host( $bare ) {
		if ( preg_match( '/(^|\.)google\.[a-z][a-z.]+$/', $bare ) ) {
			return true; // google.<tld>, maps.google.<tld>, accounts.google.com, ...
		}
		return in_array( $bare, array( 'goo.gl', 'g.page', 'maps.app.goo.gl' ), true );
	}

	/**
	 * Map a validate_gbp_url() error code to its user-facing message.
	 *
	 * @param string $code Error code from validate_gbp_url().
	 * @return string Translated, user-facing error message.
	 */
	public function gbp_error_message( $code ) {
		switch ( $code ) {
			case 'opaque_share':
				return __( 'That is a Google share shortcut that hides the real link, so it cannot be verified. Open your listing in Google Maps and use Share, then Copy link, to get a link that starts with maps.app.goo.gl.', 'entity-schema' );
			case 'dashboard':
				return __( 'That is your private Google Business Profile dashboard, which is not public. Open your listing in Google Maps and use Share, then Copy link.', 'entity-schema' );
			case 'search':
				return __( 'That is a Google Maps search, not a specific business. Open your business listing first, then use Share to copy the link.', 'entity-schema' );
			case 'non_google':
				return __( 'This needs to be a Google Maps listing link. Open your business on Google Maps and use Share, then Copy link.', 'entity-schema' );
			case 'malformed':
			default:
				return __( 'That does not look like a Google Maps business-listing link. Open your business on Google Maps and use Share, then Copy link.', 'entity-schema' );
		}
	}

	/**
	 * Build a save-side error message that NAMES the field/location that failed.
	 *
	 * Settings errors raised during validate_settings() must tell the user which
	 * GBP field was rejected (the org field, or a specific location), so this
	 * prefixes the reason with a caller-supplied label.
	 *
	 * @param string $code  Error code from validate_gbp_url().
	 * @param string $label Field/location label (already translated).
	 * @return string Labeled, user-facing message.
	 */
	public function gbp_error_for( $code, $label ) {
		/* translators: 1: field or location label, 2: reason the URL was rejected. */
		return sprintf( __( '%1$s: %2$s', 'entity-schema' ), $label, $this->gbp_error_message( $code ) );
	}

	/**
	 * Validate one GBP URL for a save path, surfacing a labeled error on reject.
	 *
	 * The single choke point every GBP field routes through on save. On accept it
	 * returns the cleaned URL; on reject it registers a settings error that names
	 * the field/location and returns the prior stored value (which may be empty)
	 * so a fumbled re-save never silently drops a previously-valid link.
	 *
	 * @param string          $raw   Raw submitted value.
	 * @param string          $prior Previously stored value to retain on reject.
	 * @param string|callable $label Field/location label for the error message,
	 *                               or a callable returning it. A callable is
	 *                               resolved only on reject, so the (translated)
	 *                               label is built lazily and never on the
	 *                               accept/empty path.
	 * @return string Cleaned URL on accept, or $prior on reject/empty.
	 */
	protected function apply_gbp_validation( $raw, $prior, $label, $field_key = '' ) {
		$gbp = $this->validate_gbp_url( $raw );
		if ( '' === $gbp['error'] ) {
			return $gbp['url'];
		}
		if ( function_exists( 'add_settings_error' ) ) {
			$resolved = is_callable( $label ) ? $label() : $label;
			// Encode WHICH field was rejected into the settings-error code so the
			// render side can place the message inline next to that field, while
			// the top-of-page summary still shows the human message. A blank key
			// keeps the legacy generic code (summary-only) for any caller that
			// has no stable field identity.
			$code = '' !== $field_key ? $this->gbp_error_code( $field_key ) : 'entisc_gbp_invalid';
			add_settings_error( self::GBP_ERROR_SLUG, $code, $this->gbp_error_for( $gbp['error'], $resolved ), 'error' );
		}
		return (string) $prior;
	}

	/**
	 * Settings-error slug every GBP field shares (the option being saved). Used
	 * both to register errors on save and to read them back on render.
	 *
	 * @var string
	 */
	const GBP_ERROR_SLUG = 'entisc_schema_data';

	/**
	 * Stable settings-error code that encodes which GBP field was rejected.
	 *
	 * Save and render both call this with the same field key, so the render side
	 * can find the matching error and print it inline. Hashed to keep the code a
	 * safe HTML-id-friendly token regardless of the key's contents.
	 *
	 * @param string $field_key Field identity ('org' or a per-location key).
	 * @return string Settings-error code.
	 */
	protected function gbp_error_code( $field_key ) {
		return 'entisc_gbp_err_' . substr( md5( (string) $field_key ), 0, 16 );
	}

	/**
	 * Identity key for a location's GBP field, stable across the save-time
	 * re-index of the locations array (empties dropped, indices shift). Built
	 * from the location's own url/name/city, which the save and render paths
	 * both see for the same location.
	 *
	 * @param array $location Location data (uses 'url', 'name', 'city').
	 * @return string Field key, e.g. 'loc:<url>|<name>|<city>'.
	 */
	protected function gbp_location_field_key( $location ) {
		// Save sees the RAW submitted location; render sees the SANITIZED stored
		// one. Collapse whitespace the way sanitize_text_field() does so the two
		// sides compute the same key for the same location (e.g. a stray double
		// space in the name never desyncs the inline error from its field).
		$normalize = static function ( $value ) {
			return trim( (string) preg_replace( '/\s+/', ' ', (string) $value ) );
		};
		$url  = $normalize( $location['url'] ?? '' );
		$name = $normalize( $location['name'] ?? '' );
		$city = $normalize( $location['city'] ?? '' );
		return 'loc:' . $url . '|' . $name . '|' . $city;
	}

	/**
	 * The inline error message for a GBP field, or '' if that field had none.
	 *
	 * Reads the settings errors registered during save (already loaded into the
	 * request by the top-of-page settings_errors() call) and matches on the code
	 * this field would have produced.
	 *
	 * @param string $field_key Field identity ('org' or a per-location key).
	 * @return string Error message, or '' when the field was not rejected.
	 */
	protected function gbp_field_error_message( $field_key ) {
		if ( ! function_exists( 'get_settings_errors' ) ) {
			return '';
		}
		$code = $this->gbp_error_code( $field_key );
		foreach ( get_settings_errors( self::GBP_ERROR_SLUG ) as $err ) {
			if ( isset( $err['code'] ) && $err['code'] === $code ) {
				return (string) ( $err['message'] ?? '' );
			}
		}
		return '';
	}

	/**
	 * Echo the inline error paragraph for a GBP field when it was rejected on
	 * the previous save. Marked with .entisc-field-error so CSS can style it and
	 * the admin JS can scroll the first one into view.
	 *
	 * @param string $field_key Field identity ('org' or a per-location key).
	 * @return void
	 */
	protected function render_gbp_inline_error( $field_key ) {
		$message = $this->gbp_field_error_message( $field_key );
		if ( '' === $message ) {
			return;
		}
		printf(
			'<p class="entisc-field-error" role="alert"><span class="dashicons dashicons-warning"></span> %s</p>',
			esc_html( $message )
		);
	}

	/**
	 * The wrapper class fragment that flags a rejected GBP field for the red
	 * input highlight. Rendered SERVER-SIDE so the highlight is pure CSS and does
	 * not depend on the admin JS running (the admin JS also adds this class as a
	 * progressive-enhancement fallback). Returned with a leading space so it can
	 * be concatenated straight onto an existing class attribute.
	 *
	 * @param string $field_key Field identity ('org' or a per-location key).
	 * @return string ' entisc-has-error' when the field was rejected, else ''.
	 */
	protected function gbp_field_error_class( $field_key ) {
		return '' !== $this->gbp_field_error_message( $field_key ) ? ' entisc-has-error' : '';
	}

	/**
	 * Validate one location's GBP URL on save (single-line call-site wrapper).
	 *
	 * Wraps apply_gbp_validation() with the location's prior-value retention and a
	 * lazily-built, location-named error label, so every template's per-location
	 * sanitizer routes through one line instead of duplicating the wiring.
	 *
	 * @param array $location        Submitted location (uses 'gbp_url','url','name').
	 * @param array $prior_locations Previously stored locations (for retention).
	 * @return string Cleaned URL on accept, or the retained prior value on reject.
	 */
	protected function validate_location_gbp( $location, $prior_locations ) {
		return $this->apply_gbp_validation(
			$location['gbp_url'] ?? '',
			$this->find_prior_location_gbp( $location, $prior_locations ),
			function () use ( $location ) {
				return $this->gbp_location_label( $location );
			},
			$this->gbp_location_field_key( $location )
		);
	}

	/**
	 * Retain a rejected location's previously-stored gbp_url.
	 *
	 * Location arrays are re-indexed on save (empties dropped), so we cannot
	 * match the prior value by index. Match on the location's page URL first
	 * (stable identity), then fall back to its name.
	 *
	 * @param array $location        Submitted location (uses 'url' and 'name').
	 * @param array $prior_locations Previously stored locations array.
	 * @return string The prior gbp_url for the matching location, or ''.
	 */
	protected function find_prior_location_gbp( $location, $prior_locations ) {
		if ( empty( $prior_locations ) || ! is_array( $prior_locations ) ) {
			return '';
		}
		$url  = isset( $location['url'] ) ? trim( (string) $location['url'] ) : '';
		$name = isset( $location['name'] ) ? trim( (string) $location['name'] ) : '';

		if ( '' !== $url ) {
			foreach ( $prior_locations as $p ) {
				if ( is_array( $p ) && isset( $p['url'] ) && trim( (string) $p['url'] ) === $url ) {
					return (string) ( $p['gbp_url'] ?? '' );
				}
			}
		}
		if ( '' !== $name ) {
			foreach ( $prior_locations as $p ) {
				if ( is_array( $p ) && isset( $p['name'] ) && trim( (string) $p['name'] ) === $name ) {
					return (string) ( $p['gbp_url'] ?? '' );
				}
			}
		}
		return '';
	}

	/**
	 * Human label for a location's GBP error message.
	 *
	 * @param array $location Submitted location (uses 'name', then 'city').
	 * @return string Translated label naming the location.
	 */
	protected function gbp_location_label( $location ) {
		$name = isset( $location['name'] ) ? trim( (string) $location['name'] ) : '';
		if ( '' === $name && isset( $location['city'] ) ) {
			$name = trim( (string) $location['city'] );
		}
		if ( '' === $name ) {
			return __( 'Google Business Profile (location)', 'entity-schema' );
		}
		/* translators: %s: location name. */
		return sprintf( __( 'Google Business Profile for location "%s"', 'entity-schema' ), $name );
	}

	/**
	 * Build a pre-filled Google Maps search URL for the help text.
	 *
	 * Maps auto-searches for the business so the user lands on (or near) their
	 * listing, where Share -> Copy link yields a maps.app.goo.gl URL this field
	 * accepts. City/state are appended when available to disambiguate. Falls back
	 * to the bare Maps homepage when no business/location name is known.
	 *
	 * @param string $name  Business or location name.
	 * @param string $city  Optional city.
	 * @param string $state Optional state/region.
	 * @return string Maps search URL (or the Maps homepage as a fallback).
	 */
	protected function gbp_maps_search_href( $name, $city = '', $state = '' ) {
		$name = trim( (string) $name );
		if ( '' === $name ) {
			return 'https://www.google.com/maps';
		}
		$parts = array_filter(
			array( $name, trim( (string) $city ), trim( (string) $state ) ),
			'strlen'
		);
		return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( implode( ', ', $parts ) );
	}

	/**
	 * Extract org-level help-link context (name/city/state) from settings.
	 *
	 * City/state fall back to the first location so the pre-filled Maps search is
	 * disambiguated even on templates that keep their address under locations[0].
	 *
	 * @param array $data Stored schema settings.
	 * @return array {business_name, city, state} for render_gbp_field()'s $args.
	 */
	protected function gbp_org_help_args( $data ) {
		$first = ( ! empty( $data['locations'][0] ) && is_array( $data['locations'][0] ) ) ? $data['locations'][0] : array();
		return array(
			'business_name' => $data['business_name'] ?? '',
			'city'          => $data['city'] ?? ( $first['city'] ?? '' ),
			'state'         => $data['state'] ?? ( $first['state'] ?? '' ),
		);
	}

	/**
	 * Echo the shared GBP help paragraph with a pre-filled, clickable Maps link.
	 *
	 * @param string $href Pre-filled Maps search URL (from gbp_maps_search_href).
	 * @return void
	 */
	protected function render_gbp_help( $href ) {
		$html = sprintf(
			/* translators: %s: pre-filled Google Maps search URL. */
			__( 'Go to <a href="%s" target="_blank" rel="noopener">Google Maps</a>. It will search for your business automatically. Click your business in the results to open its listing, then select Share, choose Copy link, and paste it here. Do not use the Share button on a Google Search result, which produces a share.google link this field cannot use.', 'entity-schema' ),
			esc_url( $href )
		);
		$allowed = array(
			'a' => array(
				'href'   => array(),
				'target' => array(),
				'rel'    => array(),
			),
		);
		printf( '<p class="description">%s</p>', wp_kses( $html, $allowed ) );
	}

	/**
	 * Render the per-location Google Business Profile field (label, input, help).
	 *
	 * Shared across templates so every per-location GBP field looks and behaves
	 * the same. The help link is built from THIS location's own name/address. The
	 * stored value feeds the location's sameAs; validate_gbp_url() is the
	 * save-side gate (see the templates' validate/sanitize paths).
	 *
	 * @param int|string $index    Location index, or the JS clone placeholder.
	 * @param array      $location Current location data (may be empty for clones).
	 * @return void
	 */
	protected function render_location_gbp_field( $index, $location = array() ) {
		$value     = $location['gbp_url'] ?? '';
		$field_key = $this->gbp_location_field_key( $location );
		$href      = $this->gbp_maps_search_href(
			$location['name'] ?? '',
			$location['city'] ?? '',
			$location['state'] ?? ''
		);
		?>
		<div class="entisc-field entisc-loc-gbp-field<?php echo esc_attr( $this->gbp_field_error_class( $field_key ) ); ?>">
			<label><?php esc_html_e( 'Google Business Profile', 'entity-schema' ); ?></label>
			<input type="url" class="entisc-loc-gbp"
				name="<?php echo esc_attr( $this->option_name ); ?>[locations][<?php echo esc_attr( $index ); ?>][gbp_url]"
				value="<?php echo esc_url( $value ); ?>"
				placeholder="https://maps.app.goo.gl/...">
			<?php $this->render_gbp_inline_error( $field_key ); ?>
			<?php $this->render_gbp_help( $href ); ?>
		</div>
		<?php
	}

	/**
	 * Render the shared Google Business Profile field (label, input, help text).
	 *
	 * Single source of truth for the org-level GBP field across templates. The
	 * stored value feeds sameAs; see validate_gbp_url() for the save-side gate.
	 *
	 * @param string $value Current stored value.
	 * @param array  $args  Optional context for the pre-filled Maps help link:
	 *                      'business_name', 'city', 'state'.
	 * @return void
	 */
	protected function render_gbp_field( $value = '', $args = array() ) {
		$href = $this->gbp_maps_search_href(
			$args['business_name'] ?? '',
			$args['city'] ?? '',
			$args['state'] ?? ''
		);
		?>
		<div class="entisc-field<?php echo esc_attr( $this->gbp_field_error_class( 'org' ) ); ?>">
			<label for="entisc-google-business-profile">
				<span class="dashicons dashicons-google" style="color: #4285f4;"></span>
				<?php esc_html_e( 'Google Business Profile', 'entity-schema' ); ?>
			</label>
			<input type="url"
				id="entisc-google-business-profile"
				name="<?php echo esc_attr( $this->option_name ); ?>[google_business_profile]"
				value="<?php echo esc_url( $value ); ?>"
				placeholder="https://maps.app.goo.gl/..."
				style="width: 100%; max-width: 500px;">
			<?php $this->render_gbp_inline_error( 'org' ); ?>
			<?php $this->render_gbp_help( $href ); ?>
		</div>
		<?php
	}
}
