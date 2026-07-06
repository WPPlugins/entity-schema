<?php
/**
 * General plugin settings sanitizer for the `entisc_settings` option.
 *
 * Kept as a small, WordPress-light, loadable class so the toggle/checkbox
 * sanitization can be unit-tested independently of the main plugin bootstrap.
 *
 * @package Entity_Schema
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Sanitizes the general settings (conflict manager toggle, uninstall toggle,
 * template hint) saved by the Tools page form.
 */
class Entisc_Settings {

	/**
	 * Valid FAQ display styles. Single source of truth shared by the settings
	 * sanitizer, the FAQ metabox save, and the shortcode's display resolver so
	 * the accepted set can never drift between layers.
	 *
	 * @return string[]
	 */
	public static function valid_faq_styles() {
		return array( 'list', 'accordion', 'minimal' );
	}

	/**
	 * Valid FAQ question heading levels (same sharing rationale as
	 * valid_faq_styles).
	 *
	 * @return string[]
	 */
	public static function valid_faq_heading_levels() {
		return array( 'h2', 'h3', 'h4' );
	}

	/**
	 * Sanitize the `entisc_settings` form input.
	 *
	 * Checkboxes are the important case: an unchecked checkbox is absent from the
	 * POST payload entirely. We therefore derive each boolean from presence with
	 * `! empty()` and ALWAYS write it, so an unchecked (off) toggle persists as an
	 * explicit `false` instead of being omitted — otherwise the runtime would
	 * fall back to its "enabled" default and ignore the user's choice. Both
	 * checkboxes live in the same form, so always-writing them never clobbers the
	 * other field.
	 *
	 * @param mixed $input Raw form input (expected array).
	 * @return array Sanitized settings.
	 */
	public static function sanitize_general( $input ) {
		if ( ! is_array( $input ) ) {
			return array();
		}

		$clean = array();

		if ( isset( $input['template'] ) ) {
			$clean['template'] = sanitize_text_field( $input['template'] );
		}

		$clean['conflict_management'] = ! empty( $input['conflict_management'] );
		$clean['delete_on_uninstall'] = ! empty( $input['delete_on_uninstall'] );

		// FAQ display defaults (whitelisted; invalid or absent stores '' which
		// the shortcode's resolver treats as "fall through to built-in").
		$faq_style          = $input['faq_style'] ?? '';
		$clean['faq_style'] = in_array( $faq_style, self::valid_faq_styles(), true ) ? $faq_style : '';

		$faq_level                  = $input['faq_heading_level'] ?? '';
		$clean['faq_heading_level'] = in_array( $faq_level, self::valid_faq_heading_levels(), true ) ? $faq_level : '';

		return $clean;
	}

	/**
	 * Default general settings, used to re-initialize the `entisc_settings`
	 * option after a "Reset to Defaults". Conflict management is on by default;
	 * uninstall data deletion is off by default (configuration is preserved).
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			// Conflict management is opt-in: off by default so a fresh install (or
			// a reset) never alters another plugin's schema until the user enables it.
			'conflict_management' => false,
			'delete_on_uninstall' => false,
			// FAQ display defaults: '' means "use the built-in default"
			// (list / h3) via the shortcode resolver's layer 4.
			'faq_style'           => '',
			'faq_heading_level'   => '',
		);
	}

	/**
	 * Whether automatic conflict management is enabled.
	 *
	 * Strictly opt-in: a missing key (fresh activation, before the settings form
	 * is ever saved) reads as DISABLED, so activation alone is inert with respect
	 * to other plugins' schema output. Only an explicitly truthy saved value
	 * turns filtering on.
	 *
	 * @param array $settings The entisc_settings option value.
	 * @return bool
	 */
	public static function conflict_management_enabled( $settings ) {
		return is_array( $settings ) && ! empty( $settings['conflict_management'] );
	}
}
