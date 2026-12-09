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

require_once __DIR__ . '/class-entisc-schema-migrator.php';
require_once __DIR__ . '/class-entisc-pro-state.php';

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
		// Read guard (Phase 0 Session 2): migrate stale blobs in memory so
		// renders are canonical from the first post-deploy request. Zero
		// extra queries and NO writes here — persistence happens once on the
		// admin_init upgrade pass (Entity_Schema::run_upgrade()).
		if ( is_array( $settings ) && ! empty( $settings ) ) {
			$settings = Entisc_Schema_Migrator::migrate( $settings );
		}
		return wp_parse_args( $settings, $this->get_default_settings() );
	}

	/**
	 * Top-level settings keys this template manages (its form and validator
	 * own them). Any other stored key belongs to a different template.
	 *
	 * @return string[]
	 */
	public function get_managed_keys() {
		return array_keys( $this->get_default_settings() );
	}

	/**
	 * Resolve duns_number for a save from a template whose form does not
	 * render a DUNS field (the value arrives via import).
	 *
	 * A submitted value wins, sanitized — including an explicitly empty one.
	 * Otherwise the stored value is carried forward, so a form that does not
	 * own the field can never erase it.
	 *
	 * @param mixed $input Raw settings input.
	 * @return string|null Value to store, or null when there is nothing to
	 *                     store (not submitted and nothing stored).
	 */
	protected function resolve_duns_number( $input ) {
		if ( is_array( $input ) && array_key_exists( 'duns_number', $input ) ) {
			return sanitize_text_field( $input['duns_number'] );
		}
		$stored = get_option( $this->option_name, array() );
		if ( is_array( $stored ) && array_key_exists( 'duns_number', $stored ) ) {
			return sanitize_text_field( $stored['duns_number'] );
		}
		return null;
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
				$day_name = self::weekday_labels()[ $day ];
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
	 * Two fields: Area Name (required) and Wikipedia/Wikidata URL (optional).
	 * Output always emits @type AdministrativeArea, so there is no type
	 * choice. The JS clone template uses {{LOC}}/{{AREA}} placeholders.
	 *
	 * @param int|string $location_index Location index.
	 * @param int|string $area_index     Area index within the location.
	 * @param array      $area           Area data ({name, same_as}).
	 */
	protected function render_location_service_area_row( $location_index, $area_index, $area = array() ) {
		$name_base = $this->option_name . '[locations][' . $location_index . '][service_areas][' . $area_index . ']';
		?>
		<div class="entisc-loc-sa-item" style="display:flex; gap:8px; align-items:flex-start; margin-bottom:8px;">
			<div class="entisc-field" style="flex:1;">
				<label><?php esc_html_e( 'Area Name', 'entity-schema' ); ?></label>
				<input type="text" name="<?php echo esc_attr( $name_base ); ?>[name]" value="<?php echo esc_attr( $area['name'] ?? '' ); ?>" placeholder="<?php echo esc_attr__( 'e.g., Santa Fe, New Mexico', 'entity-schema' ); ?>">
			</div>
			<div class="entisc-field" style="flex:2;">
				<label><?php esc_html_e( 'Wikipedia/Wikidata URL (Optional)', 'entity-schema' ); ?></label>
				<input type="text" name="<?php echo esc_attr( $name_base ); ?>[same_as]" value="<?php echo esc_attr( $area['same_as'] ?? '' ); ?>" placeholder="https://en.wikipedia.org/wiki/...">
				<small><?php esc_html_e( 'Link to the Wikipedia or Wikidata page for this area for stronger entity signals.', 'entity-schema' ); ?></small>
			</div>
			<button type="button" class="button button-small button-link-delete entisc-loc-remove-service-area" style="margin-top:20px;"><?php esc_html_e( 'Remove', 'entity-schema' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Render a single org-level service-area row (shared by Universal,
	 * Healthcare, and Nonprofit — markup previously triplicated).
	 *
	 * @param int|string $sa_index     Row index (or '{{INDEX}}' in the clone template).
	 * @param array      $area         Area data ({name, same_as}).
	 * @param string     $remove_class CSS class the template's remove handler is bound to.
	 */
	protected function render_org_service_area_row( $sa_index, $area = array(), $remove_class = 'entisc-remove-service-area' ) {
		$name_base = $this->option_name . '[service_areas][' . $sa_index . ']';
		?>
		<div class="entisc-service-area-item" style="background: #f9f9f9; padding: 15px; margin-bottom: 10px; border-radius: 4px; border: 1px solid #ddd;">
			<div class="entisc-field-row">
				<div class="entisc-field" style="flex: 1;">
					<label><?php esc_html_e( 'Area Name *', 'entity-schema' ); ?></label>
					<input type="text"
						name="<?php echo esc_attr( $name_base ); ?>[name]"
						value="<?php echo esc_attr( $area['name'] ?? '' ); ?>"
						placeholder="<?php echo esc_attr__( 'e.g., Santa Fe, New Mexico', 'entity-schema' ); ?>">
				</div>
				<div class="entisc-field" style="flex: 2;">
					<label><?php esc_html_e( 'Wikipedia/Wikidata URL (Optional)', 'entity-schema' ); ?></label>
					<input type="text"
						name="<?php echo esc_attr( $name_base ); ?>[same_as]"
						value="<?php echo esc_attr( $area['same_as'] ?? '' ); ?>"
						placeholder="https://en.wikipedia.org/wiki/...">
					<small><?php esc_html_e( 'Link to the Wikipedia or Wikidata page for this area for stronger entity signals.', 'entity-schema' ); ?></small>
				</div>
			</div>
			<?php if ( '0' !== (string) $sa_index ) : ?>
			<button type="button" class="button button-small button-link-delete <?php echo esc_attr( $remove_class ); ?>">
				<?php esc_html_e( 'Remove Area', 'entity-schema' ); ?>
			</button>
			<?php endif; ?>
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
	 * FOUNDERS (shared field group)
	 * =========================================================================
	 *
	 * One implementation shared by all four templates: the admin section
	 * (render_founders_section), the save-path sanitizer (sanitize_founders),
	 * and the render-time node builder (build_founder_nodes). Each template
	 * calls these from its render_settings / validate_settings /
	 * generate_schema. Founder markup has no Google rich-result surface; its
	 * value is entity-graph comprehension for search engines and AI systems,
	 * and the admin help text says exactly that.
	 */

	/**
	 * Default settings keys for the founders group, merged into each
	 * template's get_default_settings().
	 *
	 * @return array
	 */
	protected function founders_default_settings() {
		return array(
			'has_founders' => false,
			'founders'     => array(),
		);
	}

	/**
	 * Render the "Organization Founders" admin section: a checkbox toggle
	 * (Casino amenity pattern) that reveals the founder repeater. Row markup
	 * comes from render_founder_row() for both the saved rows and the inert
	 * <script> clone templates ({{FIDX}}/{{PIDX}} placeholders, substituted by
	 * entisc-admin-media.js), so cloned rows can never drift from saved rows
	 * and the templates are never POSTed.
	 *
	 * @param array $data Current template settings.
	 */
	protected function render_founders_section( $data ) {
		$has      = ! empty( $data['has_founders'] );
		$founders = ( ! empty( $data['founders'] ) && is_array( $data['founders'] ) ) ? array_values( array_filter( $data['founders'], 'is_array' ) ) : array();
		if ( empty( $founders ) ) {
			// Minimum one visible row when the toggle is on.
			$founders = array( array() );
		}
		?>
		<div class="entisc-section entisc-founders-section">
			<h2><?php esc_html_e( 'Organization Founders', 'entity-schema' ); ?></h2>

			<div class="entisc-field">
				<label>
					<input type="checkbox" class="entisc-has-founders-check" name="<?php echo esc_attr( $this->option_name ); ?>[has_founders]" value="1" <?php checked( $has ); ?>>
					<?php esc_html_e( 'This organization has founders', 'entity-schema' ); ?>
				</label>
				<small style="display:block; margin-top:4px;"><?php esc_html_e( 'Each founder is added to your schema as a Person, linked to your organization as its founder. Founder markup is not used for Google rich results.', 'entity-schema' ); ?></small>
			</div>

			<div class="entisc-founders-fields" style="<?php echo esc_attr( $has ? '' : 'display:none;' ); ?>">
				<div class="entisc-founders-items">
					<?php
					foreach ( $founders as $findex => $founder ) {
						$this->render_founder_row( $findex, $founder );
					}
					?>
				</div>
				<button type="button" class="button entisc-add-founder">
					<span class="dashicons dashicons-plus-alt"></span> <?php esc_html_e( 'Add Founder', 'entity-schema' ); ?>
				</button>

				<script type="text/html" class="entisc-founder-row-template">
					<?php $this->render_founder_row( '{{FIDX}}', array() ); ?>
				</script>
				<script type="text/html" class="entisc-founder-profile-template">
					<?php $this->render_founder_profile_row( '{{FIDX}}', '{{PIDX}}', '' ); ?>
				</script>
			</div>
		</div>
		<?php
	}

	/**
	 * Render ONE founder repeater row (saved rows and the JS clone template).
	 *
	 * @param int|string $findex  Founder index (or '{{FIDX}}' in the clone template).
	 * @param array      $founder Founder data ({name, job_title, url, description, same_as, image, image_id}).
	 */
	protected function render_founder_row( $findex, $founder = array() ) {
		$name_base = $this->option_name . '[founders][' . $findex . ']';
		$profiles  = ( ! empty( $founder['same_as'] ) && is_array( $founder['same_as'] ) ) ? array_values( $founder['same_as'] ) : array();
		if ( empty( $profiles ) ) {
			$profiles = array( '' );
		}
		?>
		<div class="entisc-founder-item" data-founder-index="<?php echo esc_attr( $findex ); ?>" style="background:#f9f9f9; border:1px solid #ddd; border-radius:4px; padding:15px; margin-bottom:10px;">
			<div class="entisc-field">
				<label><?php esc_html_e( 'Full Name *', 'entity-schema' ); ?></label>
				<input type="text" name="<?php echo esc_attr( $name_base ); ?>[name]" value="<?php echo esc_attr( $founder['name'] ?? '' ); ?>" placeholder="<?php echo esc_attr__( 'e.g., Jane Doe', 'entity-schema' ); ?>">
				<small><?php esc_html_e( 'Required. A founder without a name is not included in the schema.', 'entity-schema' ); ?></small>
			</div>

			<div class="entisc-field">
				<label><?php esc_html_e( 'Title / Role', 'entity-schema' ); ?></label>
				<input type="text" name="<?php echo esc_attr( $name_base ); ?>[job_title]" value="<?php echo esc_attr( $founder['job_title'] ?? '' ); ?>" placeholder="<?php echo esc_attr__( 'e.g., Co-Founder & CEO', 'entity-schema' ); ?>">
			</div>

			<div class="entisc-field">
				<label><?php esc_html_e( 'Website or Bio Page URL', 'entity-schema' ); ?></label>
				<input type="url" name="<?php echo esc_attr( $name_base ); ?>[url]" value="<?php echo esc_attr( $founder['url'] ?? '' ); ?>" placeholder="https://...">
			</div>

			<div class="entisc-field">
				<label><?php esc_html_e( 'Description', 'entity-schema' ); ?></label>
				<textarea name="<?php echo esc_attr( $name_base ); ?>[description]" rows="2" placeholder="<?php echo esc_attr__( 'Brief description of this founder.', 'entity-schema' ); ?>"><?php echo esc_textarea( $founder['description'] ?? '' ); ?></textarea>
			</div>

			<div class="entisc-founder-profiles entisc-field">
				<label><?php esc_html_e( 'Social Profiles', 'entity-schema' ); ?></label>
				<div class="entisc-founder-profile-items">
					<?php
					foreach ( $profiles as $pindex => $profile_url ) {
						$this->render_founder_profile_row( $findex, $pindex, $profile_url );
					}
					?>
				</div>
				<button type="button" class="button button-small entisc-add-founder-profile">
					<span class="dashicons dashicons-plus-alt"></span> <?php esc_html_e( 'Add Profile', 'entity-schema' ); ?>
				</button>
			</div>

			<?php
			$this->render_media_selector(
				'founder-image-' . $findex,
				__( 'Photo', 'entity-schema' ),
				$founder['image_id'] ?? '',
				__( 'Optional photo of this founder.', 'entity-schema' ),
				$founder['image'] ?? '',
				array(
					'dom_id'   => 'founder-image-' . $findex,
					'url_name' => $name_base . '[image]',
					'id_name'  => $name_base . '[image_id]',
				)
			);
			?>

			<button type="button" class="button button-small button-link-delete entisc-remove-founder"><?php esc_html_e( 'Remove Founder', 'entity-schema' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Render ONE social-profile URL row inside a founder row.
	 *
	 * @param int|string $findex Founder index (or '{{FIDX}}').
	 * @param int|string $pindex Profile index within the founder (or '{{PIDX}}').
	 * @param string     $url    Saved profile URL.
	 */
	protected function render_founder_profile_row( $findex, $pindex, $url = '' ) {
		?>
		<div class="entisc-founder-profile-item" style="display:flex; gap:8px; align-items:center; margin-bottom:6px;">
			<input type="url" style="flex:1; max-width:500px;" name="<?php echo esc_attr( $this->option_name . '[founders][' . $findex . '][same_as][' . $pindex . ']' ); ?>" value="<?php echo esc_attr( $url ); ?>" placeholder="https://linkedin.com/in/...">
			<button type="button" class="button button-small button-link-delete entisc-remove-founder-profile"><?php esc_html_e( 'Remove', 'entity-schema' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Sanitize the submitted founders repeater for storage.
	 *
	 * Rows the user never touched (the section always seeds one empty row) are
	 * dropped; partially-filled rows are kept even without a name so a save
	 * never destroys in-progress data — build_founder_nodes() skips nameless
	 * rows at render time instead. Blank sameAs sub-rows are dropped.
	 *
	 * @param mixed $raw Raw submitted founders array.
	 * @return array Sanitized rows.
	 */
	protected function sanitize_founders( $raw ) {
		if ( empty( $raw ) || ! is_array( $raw ) ) {
			return array();
		}
		$out = array();
		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$same_as = array();
			foreach ( (array) ( $row['same_as'] ?? array() ) as $profile ) {
				$profile = is_string( $profile ) ? esc_url_raw( $profile ) : '';
				if ( '' !== $profile ) {
					$same_as[] = $profile;
				}
			}
			$clean = array(
				'name'        => sanitize_text_field( $row['name'] ?? '' ),
				'job_title'   => sanitize_text_field( $row['job_title'] ?? '' ),
				'url'         => esc_url_raw( $row['url'] ?? '' ),
				'description' => sanitize_textarea_field( $row['description'] ?? '' ),
				'same_as'     => $same_as,
				'image'       => esc_url_raw( $row['image'] ?? '' ),
				'image_id'    => absint( $row['image_id'] ?? 0 ),
			);
			if ( '' === $clean['name'] && '' === $clean['job_title'] && '' === $clean['url']
				&& '' === $clean['description'] && empty( $clean['same_as'] )
				&& '' === $clean['image'] && 0 === $clean['image_id'] ) {
				continue;
			}
			$out[] = $clean;
		}
		return $out;
	}

	/**
	 * Build the founder Person nodes and the { @id } references the org node
	 * carries in its `founder` property (singular per schema.org, an array
	 * even for one founder).
	 *
	 * Toggle off, no rows, or only nameless rows -> both lists empty, so the
	 * caller emits nothing. @ids follow #person-{sanitize_title(name)};
	 * duplicate names get -2/-3/... suffixes, resolved at render time so
	 * stored data never carries slugs.
	 *
	 * @param array $data Template settings.
	 * @return array { refs: array[], nodes: array[] }
	 */
	protected function build_founder_nodes( $data ) {
		if ( empty( $data['has_founders'] ) || empty( $data['founders'] ) || ! is_array( $data['founders'] ) ) {
			return array(
				'refs'  => array(),
				'nodes' => array(),
			);
		}

		$base_id = trailingslashit( home_url() );
		$taken   = array();
		$refs    = array();
		$nodes   = array();

		foreach ( $data['founders'] as $founder ) {
			if ( ! is_array( $founder ) || empty( $founder['name'] ) ) {
				continue;
			}

			$slug = $this->claim_person_slug( $founder['name'], $taken, 'founder' );
			$id   = $base_id . '#person-' . $slug;

			$refs[]  = array( '@id' => $id );
			$nodes[] = $this->person_node_from_row( $founder, $id );
		}

		return array(
			'refs'  => $refs,
			'nodes' => $nodes,
		);
	}

	/**
	 * Claim a unique #person-{slug} fragment for a name, suffixing -2/-3/...
	 * on collision. Resolved at render time so stored data never carries
	 * slugs; $taken accumulates across one render so founders and team
	 * members on the same page can never collide.
	 *
	 * @param string $name     Person's name.
	 * @param array  $taken    Claimed slugs (passed by reference).
	 * @param string $fallback Fragment for degenerate names (all symbols).
	 * @return string The claimed slug.
	 */
	protected function claim_person_slug( $name, array &$taken, $fallback ) {
		$slug = sanitize_title( $name );
		if ( '' === $slug ) {
			// Degenerate names (all symbols) still need a stable fragment.
			$slug = $fallback;
		}
		$candidate = $slug;
		$suffix    = 1;
		while ( isset( $taken[ $candidate ] ) ) {
			++$suffix;
			$candidate = $slug . '-' . $suffix;
		}
		$taken[ $candidate ] = true;
		return $candidate;
	}

	/**
	 * Build a Person node from one stored repeater row (the field set shared
	 * by founders and team members: name, job_title, url, description,
	 * same_as, image/image_id). Only populated properties are emitted.
	 *
	 * @param array  $row Stored row.
	 * @param string $id  The node's @id.
	 * @return array Person node.
	 */
	protected function person_node_from_row( $row, $id ) {
		$person = array(
			'@type' => 'Person',
			'@id'   => $id,
			'name'  => $row['name'],
		);

		if ( ! empty( $row['job_title'] ) ) {
			$person['jobTitle'] = $row['job_title'];
		}
		if ( ! empty( $row['url'] ) ) {
			$person['url'] = esc_url( $row['url'] );
		}
		if ( ! empty( $row['description'] ) ) {
			$person['description'] = $row['description'];
		}

		if ( ! empty( $row['same_as'] ) && is_array( $row['same_as'] ) ) {
			$same_as = array();
			foreach ( $row['same_as'] as $profile ) {
				if ( is_string( $profile ) && '' !== trim( $profile ) ) {
					$same_as[] = esc_url( $profile );
				}
			}
			if ( ! empty( $same_as ) ) {
				$person['sameAs'] = $same_as;
			}
		}

		// Photo: prefer the stored URL (manual paste or prior selection),
		// else resolve the attachment ID. The ImageObject stays nested
		// inline — it is a property-value object, not an independent
		// entity, per the established @graph nesting line.
		if ( ! empty( $row['image'] ) ) {
			$image_url       = esc_url( $row['image'] );
			$person['image'] = array(
				'@type'      => 'ImageObject',
				'url'        => $image_url,
				'contentUrl' => $image_url,
			);
		} elseif ( ! empty( $row['image_id'] ) ) {
			$image = $this->generate_image_schema( $row['image_id'] );
			if ( $image ) {
				$person['image'] = $image;
			}
		}

		return $person;
	}

	/**
	 * =========================================================================
	 * ABOUT / TEAM PAGE (shared field group)
	 * =========================================================================
	 *
	 * One implementation shared by all four templates, mirroring the Founders
	 * group: the admin section (render_team_section), the save-path sanitizer
	 * (sanitize_team_fields), and the render-time graph builder
	 * (build_team_graph). Team members render as top-level Person nodes on
	 * the designated About/Team page with a worksFor back-reference to the
	 * organization node; @ids reuse the founder #person-{slug} pattern so a
	 * founder included on the About page is the SAME entity as on the
	 * homepage.
	 */

	/**
	 * Default settings keys for the About/Team group, merged into each
	 * template's get_default_settings().
	 *
	 * @return array
	 */
	protected function team_default_settings() {
		return array(
			'about_page_id'         => 0,
			'has_team'              => false,
			'team_members'          => array(),
			'team_include_founders' => false,
		);
	}

	/**
	 * Render the "About / Team Page" admin section: a published-Pages
	 * dropdown, the checkbox toggle (founders pattern) that reveals the team
	 * repeater, and the include-founders checkbox. Row markup comes from
	 * render_team_row() for both the saved rows and the inert <script> clone
	 * templates ({{TIDX}}/{{PIDX}}/{{CIDX}} placeholders, substituted by
	 * entisc-admin-media.js), so cloned rows can never drift from saved rows
	 * and the templates are never POSTed.
	 *
	 * @param array $data Current template settings.
	 */
	protected function render_team_section( $data ) {
		$about_page_id    = absint( $data['about_page_id'] ?? 0 );
		$has              = ! empty( $data['has_team'] );
		$include_founders = ! empty( $data['team_include_founders'] );
		$members          = ( ! empty( $data['team_members'] ) && is_array( $data['team_members'] ) ) ? array_values( array_filter( $data['team_members'], 'is_array' ) ) : array();
		if ( empty( $members ) ) {
			// Minimum one visible row when the toggle is on.
			$members = array( array() );
		}

		$pages          = get_pages( array( 'post_status' => 'publish' ) );
		$pages          = is_array( $pages ) ? $pages : array();
		$selected_found = 0 === $about_page_id;
		?>
		<div class="entisc-section entisc-team-section">
			<h2><?php esc_html_e( 'About / Team Page', 'entity-schema' ); ?></h2>

			<div class="entisc-field">
				<label for="entisc-about-page-id"><?php esc_html_e( 'About or Team page', 'entity-schema' ); ?></label>
				<select id="entisc-about-page-id" name="<?php echo esc_attr( $this->option_name ); ?>[about_page_id]">
					<option value="0"><?php esc_html_e( '— None —', 'entity-schema' ); ?></option>
					<?php foreach ( $pages as $page ) : ?>
						<?php
						if ( (int) $page->ID === $about_page_id ) {
							$selected_found = true;
						}
						?>
						<option value="<?php echo esc_attr( $page->ID ); ?>" <?php selected( $about_page_id, (int) $page->ID ); ?>><?php echo esc_html( $page->post_title ); ?></option>
					<?php endforeach; ?>
				</select>
				<small><?php esc_html_e( 'Person schema for the people below is output on this page. Each person is linked to your organization via worksFor.', 'entity-schema' ); ?></small>
				<?php if ( ! $selected_found ) : ?>
					<small style="display:block; color:#b32d2e;"><?php esc_html_e( 'The previously selected page is no longer published. Team schema will not be output until you choose a page.', 'entity-schema' ); ?></small>
				<?php endif; ?>
			</div>

			<div class="entisc-field">
				<label>
					<input type="checkbox" class="entisc-has-team-check" name="<?php echo esc_attr( $this->option_name ); ?>[has_team]" value="1" <?php checked( $has ); ?>>
					<?php esc_html_e( 'This organization has team members to display on the About page', 'entity-schema' ); ?>
				</label>
				<small style="display:block; margin-top:4px;"><?php esc_html_e( 'Each team member is added to your schema as a Person on the About page, linked to your organization as their employer. Team member markup is not used for Google rich results.', 'entity-schema' ); ?></small>
			</div>

			<div class="entisc-team-fields" style="<?php echo esc_attr( $has ? '' : 'display:none;' ); ?>">
				<div class="entisc-field">
					<label>
						<input type="checkbox" name="<?php echo esc_attr( $this->option_name ); ?>[team_include_founders]" value="1" <?php checked( $include_founders ); ?>>
						<?php esc_html_e( 'Also include founders on the About page', 'entity-schema' ); ?>
					</label>
					<small style="display:block; margin-top:4px;"><?php esc_html_e( 'Founders configured above are output on the About page as the same entities, without re-entering their details.', 'entity-schema' ); ?></small>
				</div>

				<div class="entisc-team-items">
					<?php
					foreach ( $members as $tindex => $member ) {
						$this->render_team_row( $tindex, $member );
					}
					?>
				</div>
				<button type="button" class="button entisc-add-team-member">
					<span class="dashicons dashicons-plus-alt"></span> <?php esc_html_e( 'Add Team Member', 'entity-schema' ); ?>
				</button>

				<script type="text/html" class="entisc-team-row-template">
					<?php $this->render_team_row( '{{TIDX}}', array() ); ?>
				</script>
				<script type="text/html" class="entisc-team-profile-template">
					<?php $this->render_team_profile_row( '{{TIDX}}', '{{PIDX}}', '' ); ?>
				</script>
				<script type="text/html" class="entisc-team-credential-template">
					<?php $this->render_team_credential_row( '{{TIDX}}', '{{CIDX}}', array() ); ?>
				</script>
			</div>
		</div>
		<?php
	}

	/**
	 * Render ONE team-member repeater row (saved rows and the JS clone
	 * template).
	 *
	 * @param int|string $tindex Member index (or '{{TIDX}}' in the clone template).
	 * @param array      $member Member data ({name, job_title, url, description, same_as, image, image_id, knows_about, alumni_of, credentials}).
	 */
	protected function render_team_row( $tindex, $member = array() ) {
		$name_base = $this->option_name . '[team_members][' . $tindex . ']';
		$profiles  = ( ! empty( $member['same_as'] ) && is_array( $member['same_as'] ) ) ? array_values( $member['same_as'] ) : array();
		if ( empty( $profiles ) ) {
			$profiles = array( '' );
		}
		$credentials = ( ! empty( $member['credentials'] ) && is_array( $member['credentials'] ) ) ? array_values( array_filter( $member['credentials'], 'is_array' ) ) : array();
		if ( empty( $credentials ) ) {
			$credentials = array( array() );
		}
		?>
		<div class="entisc-team-item" data-team-index="<?php echo esc_attr( $tindex ); ?>" style="background:#f9f9f9; border:1px solid #ddd; border-radius:4px; padding:15px; margin-bottom:10px;">
			<div class="entisc-field">
				<label><?php esc_html_e( 'Full Name *', 'entity-schema' ); ?></label>
				<input type="text" name="<?php echo esc_attr( $name_base ); ?>[name]" value="<?php echo esc_attr( $member['name'] ?? '' ); ?>" placeholder="<?php echo esc_attr__( 'e.g., Jane Doe', 'entity-schema' ); ?>">
				<small><?php esc_html_e( 'Required. A team member without a name is not included in the schema.', 'entity-schema' ); ?></small>
			</div>

			<div class="entisc-field">
				<label><?php esc_html_e( 'Title / Role', 'entity-schema' ); ?></label>
				<input type="text" name="<?php echo esc_attr( $name_base ); ?>[job_title]" value="<?php echo esc_attr( $member['job_title'] ?? '' ); ?>" placeholder="<?php echo esc_attr__( 'e.g., Chief Operating Officer', 'entity-schema' ); ?>">
			</div>

			<div class="entisc-field">
				<label><?php esc_html_e( 'Website or Bio Page URL', 'entity-schema' ); ?></label>
				<input type="url" name="<?php echo esc_attr( $name_base ); ?>[url]" value="<?php echo esc_attr( $member['url'] ?? '' ); ?>" placeholder="https://...">
			</div>

			<div class="entisc-field">
				<label><?php esc_html_e( 'Description', 'entity-schema' ); ?></label>
				<textarea name="<?php echo esc_attr( $name_base ); ?>[description]" rows="2" placeholder="<?php echo esc_attr__( 'Brief bio or summary for this person.', 'entity-schema' ); ?>"><?php echo esc_textarea( $member['description'] ?? '' ); ?></textarea>
			</div>

			<div class="entisc-field">
				<label><?php esc_html_e( 'Areas of Expertise', 'entity-schema' ); ?></label>
				<textarea name="<?php echo esc_attr( $name_base ); ?>[knows_about]" rows="2" placeholder="<?php echo esc_attr__( "e.g., Cardiology\nRobotic Surgery", 'entity-schema' ); ?>"><?php echo esc_textarea( $member['knows_about'] ?? '' ); ?></textarea>
				<small><?php esc_html_e( 'One per line (commas also work). Output as the Person\'s knowsAbout list.', 'entity-schema' ); ?></small>
			</div>

			<div class="entisc-field">
				<label><?php esc_html_e( 'Alma Mater', 'entity-schema' ); ?></label>
				<input type="text" name="<?php echo esc_attr( $name_base ); ?>[alumni_of]" value="<?php echo esc_attr( $member['alumni_of'] ?? '' ); ?>" placeholder="<?php echo esc_attr__( 'e.g., University of New Mexico', 'entity-schema' ); ?>">
				<small><?php esc_html_e( 'Educational institution name, output as the Person\'s alumniOf organization.', 'entity-schema' ); ?></small>
			</div>

			<div class="entisc-team-credentials entisc-field">
				<label><?php esc_html_e( 'Professional Credentials', 'entity-schema' ); ?></label>
				<div class="entisc-team-credential-items">
					<?php
					foreach ( $credentials as $cindex => $credential ) {
						$this->render_team_credential_row( $tindex, $cindex, $credential );
					}
					?>
				</div>
				<button type="button" class="button button-small entisc-add-team-credential">
					<span class="dashicons dashicons-plus-alt"></span> <?php esc_html_e( 'Add Credential', 'entity-schema' ); ?>
				</button>
			</div>

			<div class="entisc-team-profiles entisc-field">
				<label><?php esc_html_e( 'Social Profiles', 'entity-schema' ); ?></label>
				<div class="entisc-team-profile-items">
					<?php
					foreach ( $profiles as $pindex => $profile_url ) {
						$this->render_team_profile_row( $tindex, $pindex, $profile_url );
					}
					?>
				</div>
				<button type="button" class="button button-small entisc-add-team-profile">
					<span class="dashicons dashicons-plus-alt"></span> <?php esc_html_e( 'Add Profile', 'entity-schema' ); ?>
				</button>
			</div>

			<?php
			$this->render_media_selector(
				'team-image-' . $tindex,
				__( 'Photo', 'entity-schema' ),
				$member['image_id'] ?? '',
				__( 'Optional photo of this team member.', 'entity-schema' ),
				$member['image'] ?? '',
				array(
					'dom_id'   => 'team-image-' . $tindex,
					'url_name' => $name_base . '[image]',
					'id_name'  => $name_base . '[image_id]',
				)
			);
			?>

			<button type="button" class="button button-small button-link-delete entisc-remove-team-member"><?php esc_html_e( 'Remove Team Member', 'entity-schema' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Render ONE social-profile URL row inside a team-member row.
	 *
	 * @param int|string $tindex Member index (or '{{TIDX}}').
	 * @param int|string $pindex Profile index within the member (or '{{PIDX}}').
	 * @param string     $url    Saved profile URL.
	 */
	protected function render_team_profile_row( $tindex, $pindex, $url = '' ) {
		?>
		<div class="entisc-team-profile-item" style="display:flex; gap:8px; align-items:center; margin-bottom:6px;">
			<input type="url" style="flex:1; max-width:500px;" name="<?php echo esc_attr( $this->option_name . '[team_members][' . $tindex . '][same_as][' . $pindex . ']' ); ?>" value="<?php echo esc_attr( $url ); ?>" placeholder="https://linkedin.com/in/...">
			<button type="button" class="button button-small button-link-delete entisc-remove-team-profile"><?php esc_html_e( 'Remove', 'entity-schema' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Render ONE credential row inside a team-member row.
	 *
	 * @param int|string $tindex     Member index (or '{{TIDX}}').
	 * @param int|string $cindex     Credential index within the member (or '{{CIDX}}').
	 * @param array      $credential Saved credential ({category, name, issued_by}).
	 */
	protected function render_team_credential_row( $tindex, $cindex, $credential = array() ) {
		$cred_base = $this->option_name . '[team_members][' . $tindex . '][credentials][' . $cindex . ']';
		// Unique per row so each label can target its input; the clone
		// template's {{TIDX}}/{{CIDX}} tokens are substituted here too.
		$cred_id = 'entisc-team-' . $tindex . '-credential-' . $cindex;
		?>
		<div class="entisc-team-credential-item" style="display:flex; gap:8px; align-items:flex-end; margin-bottom:10px;">
			<div style="flex:1; max-width:240px;">
				<label for="<?php echo esc_attr( $cred_id ); ?>-category"><?php esc_html_e( 'Credential type', 'entity-schema' ); ?></label>
				<input type="text" style="width:100%;" id="<?php echo esc_attr( $cred_id ); ?>-category" name="<?php echo esc_attr( $cred_base ); ?>[category]" value="<?php echo esc_attr( $credential['category'] ?? '' ); ?>" placeholder="<?php echo esc_attr__( 'e.g., Board Certification', 'entity-schema' ); ?>">
			</div>
			<div style="flex:1; max-width:240px;">
				<label for="<?php echo esc_attr( $cred_id ); ?>-name"><?php esc_html_e( 'Credential name', 'entity-schema' ); ?></label>
				<input type="text" style="width:100%;" id="<?php echo esc_attr( $cred_id ); ?>-name" name="<?php echo esc_attr( $cred_base ); ?>[name]" value="<?php echo esc_attr( $credential['name'] ?? '' ); ?>" placeholder="<?php echo esc_attr__( 'e.g., MD', 'entity-schema' ); ?>">
			</div>
			<div style="flex:1; max-width:300px;">
				<label for="<?php echo esc_attr( $cred_id ); ?>-issued-by"><?php esc_html_e( 'Issued by', 'entity-schema' ); ?></label>
				<input type="text" style="width:100%;" id="<?php echo esc_attr( $cred_id ); ?>-issued-by" name="<?php echo esc_attr( $cred_base ); ?>[issued_by]" value="<?php echo esc_attr( $credential['issued_by'] ?? '' ); ?>" placeholder="<?php echo esc_attr__( 'e.g., American Board of Pediatrics', 'entity-schema' ); ?>">
			</div>
			<button type="button" class="button button-small button-link-delete entisc-remove-team-credential"><?php esc_html_e( 'Remove', 'entity-schema' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Sanitize the submitted About/Team fields for storage. Same row
	 * semantics as sanitize_founders(): rows the user never touched are
	 * dropped, partially-filled rows are kept even without a name (render
	 * skips them), blank sub-rows are dropped.
	 *
	 * @param array $input Raw submitted settings.
	 * @return array The four sanitized About/Team keys.
	 */
	protected function sanitize_team_fields( $input ) {
		$members = array();
		if ( ! empty( $input['team_members'] ) && is_array( $input['team_members'] ) ) {
			foreach ( $input['team_members'] as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$same_as = array();
				foreach ( (array) ( $row['same_as'] ?? array() ) as $profile ) {
					$profile = is_string( $profile ) ? esc_url_raw( $profile ) : '';
					if ( '' !== $profile ) {
						$same_as[] = $profile;
					}
				}
				$credentials = array();
				foreach ( (array) ( $row['credentials'] ?? array() ) as $credential ) {
					if ( ! is_array( $credential ) ) {
						continue;
					}
					$category  = sanitize_text_field( $credential['category'] ?? '' );
					$cred_name = sanitize_text_field( $credential['name'] ?? '' );
					$issued_by = sanitize_text_field( $credential['issued_by'] ?? '' );
					if ( '' === $category && '' === $cred_name && '' === $issued_by ) {
						continue;
					}
					$credentials[] = array(
						'category'  => $category,
						'name'      => $cred_name,
						'issued_by' => $issued_by,
					);
				}
				$clean = array(
					'name'        => sanitize_text_field( $row['name'] ?? '' ),
					'job_title'   => sanitize_text_field( $row['job_title'] ?? '' ),
					'url'         => esc_url_raw( $row['url'] ?? '' ),
					'description' => sanitize_textarea_field( $row['description'] ?? '' ),
					'same_as'     => $same_as,
					'image'       => esc_url_raw( $row['image'] ?? '' ),
					'image_id'    => absint( $row['image_id'] ?? 0 ),
					'knows_about' => sanitize_textarea_field( $row['knows_about'] ?? '' ),
					'alumni_of'   => sanitize_text_field( $row['alumni_of'] ?? '' ),
					'credentials' => $credentials,
				);
				if ( '' === $clean['name'] && '' === $clean['job_title'] && '' === $clean['url']
					&& '' === $clean['description'] && empty( $clean['same_as'] )
					&& '' === $clean['image'] && 0 === $clean['image_id']
					&& '' === $clean['knows_about'] && '' === $clean['alumni_of']
					&& empty( $clean['credentials'] ) ) {
					continue;
				}
				$members[] = $clean;
			}
		}

		return array(
			'about_page_id'         => absint( $input['about_page_id'] ?? 0 ),
			'has_team'              => ! empty( $input['has_team'] ),
			'team_members'          => $members,
			'team_include_founders' => ! empty( $input['team_include_founders'] ),
		);
	}

	/**
	 * The @id of the business entity this template's homepage graph renders,
	 * which Person nodes reference via worksFor. Templates whose main node is
	 * not #organization (Casino's is #casino) override this.
	 *
	 * @return string
	 */
	public function business_entity_id() {
		return trailingslashit( home_url() ) . '#organization';
	}

	/**
	 * Build the About/Team page node list: included founder Person nodes
	 * (same @ids as their homepage rendering, so both merge into one
	 * entity, plus a worksFor back-reference the homepage direction makes
	 * redundant there), team-member Person nodes with worksFor
	 * back-references. Every Person renders as a plain top-level node.
	 *
	 * Founder slugs are claimed first, in build_founder_nodes() order, so a
	 * team member sharing a founder's name dedupes to -2/-3 exactly like a
	 * duplicate founder name would.
	 *
	 * @param array $data Template settings.
	 * @return array Top-level nodes for the About page (empty when nothing renders).
	 */
	public function build_team_graph( $data ) {
		$base_id   = trailingslashit( home_url() );
		$entity_id = $this->business_entity_id();
		$taken     = array();
		$nodes     = array();

		if ( ! empty( $data['team_include_founders'] ) ) {
			$founders = $this->build_founder_nodes( $data );
			foreach ( $founders['nodes'] as $node ) {
				// The homepage org node carries the Organization -> founder
				// direction, so founder nodes render there without worksFor.
				// On the About page the org node is absent, so add the same
				// worksFor back-reference team members carry; the @id is
				// untouched, so both renderings remain one entity.
				$node['worksFor'] = array( '@id' => $entity_id );
				$nodes[]          = $node;
				// Reserve the founder's slug so a same-named team member
				// suffixes instead of colliding.
				$taken[ substr( $node['@id'], strlen( $base_id . '#person-' ) ) ] = true;
			}
		}

		if ( ! empty( $data['has_team'] ) && ! empty( $data['team_members'] ) && is_array( $data['team_members'] ) ) {
			foreach ( $data['team_members'] as $member ) {
				if ( ! is_array( $member ) || empty( $member['name'] ) ) {
					continue;
				}

				$slug   = $this->claim_person_slug( $member['name'], $taken, 'team-member' );
				$person = $this->person_node_from_row( $member, $base_id . '#person-' . $slug );

				$person['worksFor'] = array( '@id' => $entity_id );

				if ( ! empty( $member['knows_about'] ) && is_string( $member['knows_about'] ) ) {
					$topics = array();
					foreach ( preg_split( '/[\r\n,]+/', $member['knows_about'] ) as $topic ) {
						$topic = trim( $topic );
						if ( '' !== $topic ) {
							$topics[] = $topic;
						}
					}
					if ( ! empty( $topics ) ) {
						$person['knowsAbout'] = $topics;
					}
				}

				if ( ! empty( $member['alumni_of'] ) ) {
					$person['alumniOf'] = array(
						'@type' => 'Organization',
						'name'  => $member['alumni_of'],
					);
				}

				if ( ! empty( $member['credentials'] ) && is_array( $member['credentials'] ) ) {
					$credentials = array();
					foreach ( $member['credentials'] as $credential ) {
						if ( ! is_array( $credential ) ) {
							continue;
						}
						$entry = array( '@type' => 'EducationalOccupationalCredential' );
						if ( ! empty( $credential['category'] ) ) {
							$entry['credentialCategory'] = $credential['category'];
						}
						if ( ! empty( $credential['name'] ) ) {
							$entry['name'] = $credential['name'];
						}
						// The granting organization. recognizedBy is the only
						// organization property schema.org defines for credentials.
						if ( ! empty( $credential['issued_by'] ) ) {
							$entry['recognizedBy'] = array(
								'@type' => 'Organization',
								'name'  => $credential['issued_by'],
							);
						}
						if ( count( $entry ) > 1 ) {
							$credentials[] = $entry;
						}
					}
					if ( ! empty( $credentials ) ) {
						$person['hasCredential'] = $credentials;
					}
				}

				$nodes[] = $person;
			}
		}

		return $nodes;
	}

	/**
	 * =========================================================================
	 * SCHEMA GENERATION HELPERS
	 * =========================================================================
	 */

	/**
	 * Site-wide currency for offering prices: the stored ISO 4217 code when
	 * it is one the Currency dropdown offers, otherwise USD (also the
	 * default when the key has never been saved).
	 *
	 * @param array $data Schema settings (or raw save input).
	 * @return string Three-letter currency code.
	 */
	public static function resolve_price_currency( $data ) {
		$code = is_array( $data ) && isset( $data['price_currency'] ) && is_string( $data['price_currency'] )
			? strtoupper( trim( $data['price_currency'] ) )
			: '';
		if ( '' === $code ) {
			return 'USD';
		}
		$known = class_exists( 'Entisc_Admin_UI' ) ? Entisc_Admin_UI::currency_codes() : array( 'USD' => 'US Dollar' );
		return isset( $known[ $code ] ) ? $code : 'USD';
	}

	/**
	 * Parse a user-entered price. The ONE parser used both on save and on
	 * output, so a value that was stored before this parser existed can never
	 * be published as a mangled number.
	 *
	 * Currency symbols and whitespace are stripped. What remains must be:
	 *   - digits only ("1299", "0"), or
	 *   - digits, a period, and 1-2 decimals ("99.99"), or
	 *   - digits, a comma, and 1-2 decimals ("99,99" -> "99.99").
	 * Everything else is rejected, including thousands separators ("1,299",
	 * "1.299,00") and text ("Call for pricing"). Zero is a valid price.
	 *
	 * @param mixed $raw Raw price.
	 * @return string|false Normalized price, '' for empty input, false when rejected.
	 */
	public static function parse_price( $raw ) {
		if ( null === $raw ) {
			return '';
		}
		if ( ! is_scalar( $raw ) || is_bool( $raw ) ) {
			return false;
		}
		$raw = (string) $raw;
		if ( '' === trim( $raw ) ) {
			return '';
		}
		$value = preg_replace( '/[\p{Sc}\s\x{00A0}]+/u', '', $raw );
		if ( ! is_string( $value ) || '' === $value ) {
			return false;
		}
		if ( preg_match( '/^\d+$/', $value ) ) {
			return $value;
		}
		if ( preg_match( '/^\d+[.,]\d{1,2}$/', $value ) ) {
			return str_replace( ',', '.', $value );
		}
		return false;
	}

	/**
	 * Offer node for a Product/Service price, shared by the homepage catalog
	 * and the standalone offering output so both publish the same thing: the
	 * price plus the site-wide currency.
	 *
	 * @param mixed $raw_price Stored price value.
	 * @param array $data      Schema settings (source of the currency).
	 * @return array|null Offer node, or null when there is no price or the stored value does not parse.
	 */
	public static function price_offer( $raw_price, $data ) {
		$price = self::parse_price( $raw_price );
		if ( false === $price || '' === $price ) {
			return null;
		}
		return array(
			'@type'         => 'Offer',
			'price'         => $price,
			'priceCurrency' => self::resolve_price_currency( $data ),
		);
	}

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

		$address = array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => $location_data['street_address'],
			'addressLocality' => $location_data['city'],
		);

		// Optional sub-fields: omit rather than emit empty strings, and never
		// substitute a country the user didn't enter.
		if ( ! empty( $location_data['state'] ) ) {
			$address['addressRegion'] = $location_data['state'];
		}
		if ( ! empty( $location_data['postal_code'] ) ) {
			$address['postalCode'] = $location_data['postal_code'];
		}
		if ( ! empty( $location_data['country'] ) ) {
			$address['addressCountry'] = $location_data['country'];
		}

		return $address;
	}

	/**
	 * Build an areaServed array from a list of structured service-area entries.
	 *
	 * Every entry is emitted as an AdministrativeArea node; the legacy per-row
	 * `type` key (City/State/Country/County) is deliberately ignored and never
	 * migrated. Blank-named entries are skipped. Returns an array of name-only
	 * typed nodes (with optional sameAs), matching the shape the templates have
	 * always emitted. Returns an empty array when there is nothing valid to
	 * emit, so callers can omit areaServed entirely.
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
			// Always AdministrativeArea: the legacy per-row `type` key
			// (City/State/Country) is deliberately ignored, never migrated.
			$entry = array(
				'@type' => 'AdministrativeArea',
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
	 * The name is sanitized and blank-named entries are dropped. The stored
	 * shape is name + same_as only; no `type` key is written (build_area_served()
	 * always emits AdministrativeArea regardless). Used for both the global
	 * service-area repeater and any per-location override.
	 *
	 * @param mixed $areas Raw submitted service-area entries.
	 * @return array Sanitized entries ({name, same_as}).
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
			$same_as = esc_url_raw( $area['same_as'] ?? '' );
			$this->flag_non_wiki_service_area_url( $same_as );
			$out[] = array(
				'name'    => sanitize_text_field( $area['name'] ),
				'same_as' => $same_as,
			);
		}
		return $out;
	}

	/**
	 * Warn (without blocking the save) when a service-area URL is not a
	 * Wikipedia/Wikidata page. Guarded so the front-end render path and the
	 * test harness need no add_settings_error() stub.
	 *
	 * @param string $url Sanitized URL ('' allowed).
	 */
	protected function flag_non_wiki_service_area_url( $url ) {
		if ( '' === $url || ! function_exists( 'add_settings_error' ) ) {
			return;
		}
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		if ( in_array( $host, array( 'en.wikipedia.org', 'www.wikidata.org' ), true ) ) {
			return;
		}
		add_settings_error(
			$this->option_name,
			'entisc_service_area_url',
			sprintf(
				/* translators: %s: the URL the user entered */
				__( 'Service area link "%s" was saved, but only en.wikipedia.org or www.wikidata.org URLs provide entity signals.', 'entity-schema' ),
				$url
			),
			'warning'
		);
	}

	/**
	 * Translated weekday labels for the hours UI, keyed by the stored
	 * (English, lowercase) day key. Display only: stored keys and the
	 * schema.org dayOfWeek output stay English (see generate_hours_schema()).
	 *
	 * @return array<string,string>
	 */
	protected static function weekday_labels() {
		return array(
			'monday'    => __( 'Monday', 'entity-schema' ),
			'tuesday'   => __( 'Tuesday', 'entity-schema' ),
			'wednesday' => __( 'Wednesday', 'entity-schema' ),
			'thursday'  => __( 'Thursday', 'entity-schema' ),
			'friday'    => __( 'Friday', 'entity-schema' ),
			'saturday'  => __( 'Saturday', 'entity-schema' ),
			'sunday'    => __( 'Sunday', 'entity-schema' ),
		);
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
	 * Schema.org types that get LocalBusiness auto-added as an @type co-type.
	 *
	 * Schema.org's validator does not reliably resolve inherited LocalBusiness
	 * properties (geo, openingHoursSpecification, paymentAccepted, ...) through
	 * deep type chains, so it warns on types two or more levels below
	 * LocalBusiness. Direct children resolve fine. Adding LocalBusiness as a
	 * co-type in the @type array clears the warnings; Google's Rich Results
	 * Test is unaffected either way.
	 *
	 * The list was derived from the schema.org 30.0 vocabulary
	 * (tests/fixtures/schemaorg-30.0.jsonld) crossed with the plugin's full
	 * business-type catalog (Entisc_Admin_UI::all_business_type_values(true)):
	 *
	 * - Every catalog type whose minimum subClassOf depth below LocalBusiness
	 *   is >= 2 (110 types; includes the MedicalBusiness specialty types such
	 *   as Dermatology/PrimaryCare, which the vocabulary types as
	 *   MedicalSpecialty but still subclasses under MedicalBusiness).
	 * - Five place types the catalog sells as business types that are NOT
	 *   LocalBusiness subtypes at all in the current vocabulary, so property
	 *   inheritance genuinely never reaches LocalBusiness: VeterinaryCare
	 *   (MedicalOrganization branch), Museum / Zoo / ParkingFacility / RVPark
	 *   (CivicStructure branch; RVPark appears only as a Casino venue node).
	 *
	 * Deliberately EXCLUDED: LocalBusiness itself, its 30 direct children
	 * (Store, MedicalBusiness, Dentist, RealEstateAgent, ...), and
	 * Organization-side types (Organization, Corporation, NGO,
	 * MedicalOrganization, EducationalOrganization and its schools,
	 * OnlineBusiness/OnlineStore) which are organizations, not places.
	 *
	 * @return string[] Types needing the LocalBusiness co-type.
	 */
	protected static function localbusiness_cotype_types() {
		return array(
			// Depth >= 2 below LocalBusiness.
			'AccountingService',
			'AmusementPark',
			'ArtGallery',
			'Attorney',
			'Audiology',
			'AutoBodyShop',
			'AutoDealer',
			'AutoPartsStore',
			'AutoRental',
			'AutoRepair',
			'AutoWash',
			'AutomatedTeller',
			'Bakery',
			'BankOrCreditUnion',
			'BarOrPub',
			'BeautySalon',
			'BedAndBreakfast',
			'BikeStore',
			'BookStore',
			'BowlingAlley',
			'Brewery',
			'CafeOrCoffeeShop',
			'Campground',
			'Casino',
			'ClothingStore',
			'ComedyClub',
			'CommunityHealth',
			'ComputerStore',
			'ConvenienceStore',
			'DaySpa',
			'DepartmentStore',
			'Dermatology',
			'DietNutrition',
			'Distillery',
			'Electrician',
			'ElectronicsStore',
			'Emergency',
			'ExerciseGym',
			'FastFoodRestaurant',
			'Florist',
			'FurnitureStore',
			'GardenStore',
			'GasStation',
			'GeneralContractor',
			'Geriatric',
			'GolfCourse',
			'GroceryStore',
			'Gynecologic',
			'HVACBusiness',
			'HairSalon',
			'HardwareStore',
			'HealthClub',
			'HobbyShop',
			'HomeGoodsStore',
			'Hospital',
			'Hostel',
			'Hotel',
			'HousePainter',
			'IceCreamShop',
			'InsuranceAgency',
			'JewelryStore',
			'LiquorStore',
			'Locksmith',
			'MedicalClinic',
			'Midwifery',
			'MobilePhoneStore',
			'Motel',
			'MotorcycleDealer',
			'MotorcycleRepair',
			'MovieTheater',
			'MovingCompany',
			'MusicStore',
			'NailSalon',
			'NightClub',
			'Notary',
			'Nursing',
			'Obstetric',
			'OfficeEquipmentStore',
			'Oncologic',
			'Ophthalmology',
			'Optician',
			'Optometric',
			'Otolaryngologic',
			'OutletStore',
			'PawnShop',
			'Pediatric',
			'PetStore',
			'Pharmacy',
			'Physician',
			'PhysiciansOffice',
			'Physiotherapy',
			'PlasticSurgery',
			'Plumber',
			'Podiatric',
			'PrimaryCare',
			'Psychiatric',
			'PublicHealth',
			'PublicSwimmingPool',
			'Resort',
			'Restaurant',
			'RoofingContractor',
			'ShoeStore',
			'SkiResort',
			'SportingGoodsStore',
			'SportsClub',
			'StadiumOrArena',
			'TattooParlor',
			'TennisComplex',
			'TireShop',
			'ToyStore',
			'VacationRental',
			'WholesaleStore',
			'Winery',
			// Not LocalBusiness subtypes in the vocabulary, but sold as
			// business types (VeterinaryCare) or emitted as venue nodes
			// (RVPark); co-typing is what makes inheritance resolve at all.
			'Museum',
			'ParkingFacility',
			'RVPark',
			'VeterinaryCare',
			'Zoo',
		);
	}

	/**
	 * Whether a business type needs LocalBusiness auto-added as a co-type.
	 *
	 * @param string $type Schema.org business type.
	 * @return bool
	 */
	public static function needs_localbusiness_cotype( $type ) {
		return in_array( (string) $type, self::localbusiness_cotype_types(), true );
	}

	/**
	 * Append LocalBusiness to an @type value when its primary type needs the
	 * co-type and LocalBusiness is not already present.
	 *
	 * Emit-time only: the result is never stored, never shown in the admin
	 * type selector, and does not count against any user-facing type limit.
	 *
	 * @param string|array $type Current @type value (scalar or co-type array).
	 * @return string|array Unchanged value, or an array with LocalBusiness appended.
	 */
	public static function maybe_add_localbusiness_cotype( $type ) {
		$types   = array_values( (array) $type );
		$primary = $types[0] ?? '';

		if ( '' === $primary
			|| in_array( 'LocalBusiness', $types, true )
			|| ! self::needs_localbusiness_cotype( $primary ) ) {
			return $type;
		}

		$types[] = 'LocalBusiness';
		return $types;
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
	 * Normalize a stored phone number to E.164 at render time.
	 *
	 * Storage is never touched — users and importers write any format; this
	 * runs only when building JSON-LD. US/NANP numbers render hyphenated
	 * (+1-XXX-XXX-XXXX). Non-US numbers (per the node's address country)
	 * render compact (+XXXXXXXXXXX) when a '+' country code is present;
	 * without one, digits pass through unchanged because fabricating a
	 * country code would corrupt the number.
	 *
	 * @param string $phone   Raw stored phone number.
	 * @param string $country Address country of the owning node ('' = US).
	 * @return string Normalized number, or '' when the property must be omitted.
	 */
	public static function normalize_telephone( $phone, $country = '' ) {
		if ( ! is_string( $phone ) || '' === trim( $phone ) ) {
			return '';
		}
		$has_plus = 0 === strpos( ltrim( $phone ), '+' );
		$digits   = preg_replace( '/\D/', '', $phone );
		if ( '' === $digits ) {
			return '';
		}

		$country_norm = strtoupper( trim( (string) $country ) );
		$is_us        = in_array( $country_norm, array( '', 'US', 'USA', 'UNITED STATES' ), true );

		if ( $is_us ) {
			if ( 10 === strlen( $digits ) ) {
				$digits = '1' . $digits;
			}
			if ( 11 === strlen( $digits ) && '1' === $digits[0] ) {
				return '+1-' . substr( $digits, 1, 3 ) . '-' . substr( $digits, 4, 3 ) . '-' . substr( $digits, 7 );
			}
			// An explicitly international number stored on a US node.
			return ( $has_plus && strlen( $digits ) >= 10 ) ? '+' . $digits : '';
		}

		if ( $has_plus ) {
			return '+' . $digits;
		}
		return strlen( $digits ) >= 7 ? $digits : '';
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
	 * Merge URLs into a node's sameAs, keeping what the node already has.
	 *
	 * Existing entries come first, in their order; new URLs follow in theirs.
	 * Exact duplicates are dropped and blank or non-string values skipped. A
	 * node that ends up with no URLs is returned unchanged, so callers can
	 * pass an empty list without creating an empty sameAs.
	 *
	 * @param array $node Schema node.
	 * @param mixed $urls URLs to add (list of strings).
	 * @return array The node.
	 */
	protected static function merge_same_as( array $node, $urls ) {
		$merged = array();
		$seen   = array();
		$add    = static function ( $url ) use ( &$merged, &$seen ) {
			if ( ! is_string( $url ) || '' === trim( $url ) ) {
				return;
			}
			$url = esc_url( trim( $url ) );
			if ( '' === $url || isset( $seen[ $url ] ) ) {
				return;
			}
			$seen[ $url ] = true;
			$merged[]     = $url;
		};

		foreach ( (array) ( $node['sameAs'] ?? array() ) as $url ) {
			$add( $url );
		}
		foreach ( (array) $urls as $url ) {
			$add( $url );
		}

		if ( ! empty( $merged ) ) {
			$node['sameAs'] = $merged;
		}
		return $node;
	}

	/**
	 * =========================================================================
	 * LISTING PROFILES (per-location sameAs)
	 * =========================================================================
	 */

	/**
	 * Sanitize a submitted list of listing profile URLs.
	 *
	 * Links to a location's pages on listing and review sites (Yelp,
	 * TripAdvisor, Healthgrades...). Each entry is trimmed and must be an
	 * absolute http or https URL; anything else (javascript:, ftp:, mailto:,
	 * scheme-relative) is dropped. esc_url_raw() is limited to http/https.
	 * Empty rows and exact duplicates are skipped. No domain allowlist.
	 *
	 * @param mixed $raw Submitted value (list of strings).
	 * @return string[] Clean URLs, re-indexed.
	 */
	public static function sanitize_listing_profiles( $raw ) {
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$clean = array();
		foreach ( $raw as $url ) {
			if ( ! is_string( $url ) ) {
				continue;
			}
			$url = trim( $url );
			if ( '' === $url || ! preg_match( '#^https?://[^/\s]+#i', $url ) ) {
				continue;
			}
			$url = esc_url_raw( $url, array( 'http', 'https' ) );
			if ( '' !== $url && ! in_array( $url, $clean, true ) ) {
				$clean[] = $url;
			}
		}
		return $clean;
	}

	/**
	 * Render the "Listing profiles" repeatable URL field.
	 *
	 * Starts with no rows (like the per-location service areas), so an
	 * untouched location posts nothing and the max_input_vars budget is
	 * unchanged. Rows are added from the shared row template
	 * (render_listing_profile_row_template()) by the delegated handler in
	 * entisc-admin-media.js, which reads the input name prefix from
	 * data-name-base. Inside a location clone template the prefix carries
	 * {{INDEX}}, which the location clone replaces.
	 *
	 * @param string   $name_base Input name prefix, e.g. "entisc_schema_data[locations][0][listing_profiles]".
	 * @param string[] $urls      Saved URLs.
	 * @param string   $help      Help text shown under the field.
	 */
	protected function render_listing_profiles_field( $name_base, $urls, $help ) {
		$urls = is_array( $urls ) ? array_values( array_filter( $urls, 'is_string' ) ) : array();
		?>
		<div class="entisc-field entisc-listing-profiles" data-name-base="<?php echo esc_attr( $name_base ); ?>">
			<label><?php esc_html_e( 'Listing profiles', 'entity-schema' ); ?></label>
			<div class="entisc-listing-profile-items">
				<?php
				foreach ( $urls as $lindex => $url ) {
					$this->render_listing_profile_row( $name_base . '[' . $lindex . ']', $url );
				}
				?>
			</div>
			<button type="button" class="button button-small entisc-add-listing-profile">
				<span class="dashicons dashicons-plus-alt"></span> <?php esc_html_e( 'Add Listing Profile', 'entity-schema' ); ?>
			</button>
			<small style="display:block;"><?php echo esc_html( $help ); ?></small>
		</div>
		<?php
	}

	/**
	 * Render ONE listing profile URL row.
	 *
	 * @param string $name Full input name (or '{{NAME}}' in the row template).
	 * @param string $url  Saved URL.
	 */
	protected function render_listing_profile_row( $name, $url = '' ) {
		?>
		<div class="entisc-listing-profile-item" style="display:flex; gap:8px; align-items:center; margin-bottom:6px;">
			<input type="url" style="flex:1; max-width:500px;" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $url ); ?>" placeholder="https://www.yelp.com/biz/...">
			<button type="button" class="button button-small button-link-delete entisc-remove-listing-profile"><?php esc_html_e( 'Remove', 'entity-schema' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Print the row template the "Add Listing Profile" button clones. Printed
	 * once per settings page, outside any location clone template (a nested
	 * script element would end the outer one).
	 */
	protected function render_listing_profile_row_template() {
		?>
		<script type="text/template" id="entisc-listing-profile-row-template">
			<?php $this->render_listing_profile_row( '{{NAME}}', '' ); ?>
		</script>
		<?php
	}

	/**
	 * Render the per-location field for a location row.
	 *
	 * @param int|string $index    Location index (or '{{INDEX}}' in a clone template).
	 * @param array      $location Location row.
	 */
	protected function render_location_listing_profiles( $index, $location = array() ) {
		$this->render_listing_profiles_field(
			$this->option_name . '[locations][' . $index . '][listing_profiles]',
			$location['listing_profiles'] ?? array(),
			__( "Links to this location's pages on listing and review sites such as Yelp, TripAdvisor or Healthgrades. Social media profiles for the whole business go in the Social Media Profiles section.", 'entity-schema' )
		);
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
	 * @param string          $field_key Field key encoded into the settings-error
	 *                               code so the render side can place the message
	 *                               inline next to the rejected field.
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
	 * Validate founding_date (Phase 0 §2.1): '' passes, YYYY or YYYY-MM-DD
	 * pass, anything else is rejected and the prior stored value retained —
	 * same reject-and-retain contract as the GBP URL field. This closes a
	 * live gap: before 2.7.0 any string sanitized straight into foundingDate.
	 *
	 * @param string $raw   Posted value.
	 * @param string $prior Previously stored value.
	 * @return string Value to store.
	 */
	protected function validate_founding_date( $raw, $prior ) {
		$raw = trim( (string) $raw );
		if ( '' === $raw ) {
			return '';
		}
		if ( preg_match( Entisc_Schema_Migrator::FOUNDING_DATE_REGEX, $raw ) ) {
			return $raw;
		}
		if ( function_exists( 'add_settings_error' ) ) {
			add_settings_error(
				self::GBP_ERROR_SLUG,
				'entisc_founding_date',
				__( 'Year Founded must be a 4-digit year (e.g. 1985) or a full date (YYYY-MM-DD). The previous value was kept.', 'entity-schema' ),
				'error'
			);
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
		$url       = $normalize( $location['url'] ?? '' );
		$name      = $normalize( $location['name'] ?? '' );
		$city      = $normalize( $location['city'] ?? '' );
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
