<?php
/**
 * Shared Admin UI Components.
 *
 * Provides reusable UI elements and helper methods for all templates.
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
 * Shared admin UI component helper class.
 *
 * Provides static methods for rendering reusable UI elements
 * across all Entity Schema templates.
 *
 * @since 1.0.0
 */
class Entisc_Admin_UI {

	/**
	 * Render a validation/notice message.
	 *
	 * @param string $type Message type: success, error, warning, info.
	 * @param string $message Message content.
	 */
	public static function validation_message( $type, $message ) {
		$classes = array(
			'success' => 'entisc-success-box',
			'error'   => 'entisc-error-box',
			'warning' => 'entisc-warning-box',
			'info'    => 'entisc-info-box',
		);

		$class = $classes[ $type ] ?? 'entisc-info-box';
		$icons = array(
			'success' => '✓',
			'error'   => '✗',
			'warning' => '⚠',
			'info'    => 'ℹ',
		);

		$icon = $icons[ $type ] ?? 'ℹ';

		?>
		<div class="<?php echo esc_attr( $class ); ?>">
			<strong><?php echo esc_html( $icon ); ?></strong>
			<?php echo wp_kses_post( $message ); ?>
		</div>
		<?php
	}

	/**
	 * Render a help tooltip.
	 *
	 * @param string $content Tooltip content.
	 * @param string $position Tooltip position: top, right, bottom, left.
	 */
	public static function help_tooltip( $content, $position = 'top' ) {
		?>
		<span class="entisc-tooltip" data-position="<?php echo esc_attr( $position ); ?>">
			<span class="dashicons dashicons-editor-help"></span>
			<span class="entisc-tooltip-content"><?php echo wp_kses_post( $content ); ?></span>
		</span>
		<?php
	}

	/**
	 * Render a section header with optional description.
	 *
	 * @param string $title Section title.
	 * @param string $description Optional description.
	 */
	public static function section_header( $title, $description = '' ) {
		?>
		<div class="entisc-section-header">
			<h3><?php echo esc_html( $title ); ?></h3>
			<?php if ( $description ) : ?>
				<p class="entisc-section-description"><?php echo esc_html( $description ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render social profile fields.
	 *
	 * @param array  $profiles Current profile URLs.
	 * @param string $option_name Option name for form fields.
	 */
	public static function social_profile_fields( $profiles, $option_name ) {
		$social_networks = array(
			'facebook'  => array(
				'label'       => 'Facebook',
				'icon'        => 'facebook-alt',
				'placeholder' => 'https://facebook.com/yourbusiness',
			),
			'instagram' => array(
				'label'       => 'Instagram',
				'icon'        => 'instagram',
				'placeholder' => 'https://instagram.com/yourbusiness',
			),
			'twitter'   => array(
				'label'       => 'Twitter/X',
				'icon'        => 'twitter',
				'placeholder' => 'https://twitter.com/yourbusiness',
			),
			'linkedin'  => array(
				'label'       => 'LinkedIn',
				'icon'        => 'linkedin',
				'placeholder' => 'https://linkedin.com/company/yourbusiness',
			),
			'youtube'   => array(
				'label'       => 'YouTube',
				'icon'        => 'video-alt3',
				'placeholder' => 'https://youtube.com/@yourbusiness',
			),
		);

		?>
		<div class="entisc-social-profiles">
			<h2 style="border-bottom: 3px solid #0073aa; padding-bottom: 10px;"><?php esc_html_e( 'Social Media Profiles', 'entity-schema' ); ?></h2>
			<p><small><?php esc_html_e( 'Add your business social media URLs (these will be included in your schema)', 'entity-schema' ); ?></small></p>

			<?php foreach ( $social_networks as $network => $data ) : ?>
			<div class="entisc-field">
				<label>
					<span class="dashicons dashicons-<?php echo esc_attr( $data['icon'] ); ?>"></span>
					<?php echo esc_html( $data['label'] ); ?>
				</label>
				<input type="url"
					name="<?php echo esc_attr( $option_name ); ?>[social_profiles][<?php echo esc_attr( $network ); ?>]"
					value="<?php echo esc_attr( $profiles[ $network ] ?? '' ); ?>"
					placeholder="<?php echo esc_attr( $data['placeholder'] ); ?>">
			</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Render a simple repeater field template.
	 *
	 * @param string   $label Repeater section label.
	 * @param string   $singular_label Singular item label.
	 * @param callable $render_callback Callback to render single item.
	 * @param array    $items Current items.
	 * @param string   $field_name Base field name.
	 */
	public static function simple_repeater( $label, $singular_label, $render_callback, $items, $field_name ) {
		?>
		<div class="entisc-repeater-section">
			<h4><?php echo esc_html( $label ); ?></h4>

			<div class="entisc-repeater-container" data-field="<?php echo esc_attr( $field_name ); ?>">
				<?php
				if ( ! empty( $items ) ) {
					foreach ( $items as $index => $item ) {
						call_user_func( $render_callback, $index, $item, $field_name );
					}
				} else {
					// Render one empty item.
					call_user_func( $render_callback, 0, array(), $field_name );
				}
				?>
			</div>

			<div class="entisc-button-row">
				<button type="button" class="button button-secondary entisc-add-repeater-item"
					data-field="<?php echo esc_attr( $field_name ); ?>">
					<span class="dashicons dashicons-plus-alt"></span>
					<?php
					/* translators: %s: item type name */
					echo esc_html( sprintf( __( 'Add %s', 'entity-schema' ), $singular_label ) );
					?>
				</button>
			</div>
		</div>
		<?php
	}

	/**
	 * Render aggregate rating fields.
	 *
	 * @param array  $rating Current rating data.
	 * @param string $option_name Option name for form fields.
	 */
	public static function aggregate_rating_fields( $rating, $option_name ) {
		?>
		<div class="entisc-aggregate-rating">
			<h4><?php esc_html_e( 'Aggregate Rating', 'entity-schema' ); ?></h4>
			<p><small><?php esc_html_e( 'Add your average rating and review count from Google Business Profile or review platforms', 'entity-schema' ); ?></small></p>

			<div class="entisc-field-row">
				<div class="entisc-field">
					<label><?php esc_html_e( 'Average Rating', 'entity-schema' ); ?></label>
					<input type="number"
						step="0.1"
						min="0"
						max="5"
						name="<?php echo esc_attr( $option_name ); ?>[aggregate_rating][rating_value]"
						value="<?php echo esc_attr( $rating['rating_value'] ?? '' ); ?>"
						placeholder="4.5">
					<small><?php esc_html_e( 'Out of 5 stars', 'entity-schema' ); ?></small>
				</div>

				<div class="entisc-field">
					<label><?php esc_html_e( 'Review Count', 'entity-schema' ); ?></label>
					<input type="number"
						min="0"
						name="<?php echo esc_attr( $option_name ); ?>[aggregate_rating][review_count]"
						value="<?php echo esc_attr( $rating['review_count'] ?? '' ); ?>"
						placeholder="127">
					<small><?php esc_html_e( 'Total number of reviews', 'entity-schema' ); ?></small>
				</div>
			</div>

			<input type="hidden"
				name="<?php echo esc_attr( $option_name ); ?>[aggregate_rating][best_rating]"
				value="5">
			<input type="hidden"
				name="<?php echo esc_attr( $option_name ); ?>[aggregate_rating][worst_rating]"
				value="1">
		</div>
		<?php
	}

	/**
	 * Render payment methods checkboxes.
	 *
	 * @param array  $selected_methods Currently selected payment methods.
	 * @param string $option_name Option name for form fields.
	 */
	public static function payment_methods_fields( $selected_methods, $option_name ) {
		$payment_methods = array(
			'Cash'           => __( 'Cash', 'entity-schema' ),
			'Credit Card'    => __( 'Credit Card', 'entity-schema' ),
			'Debit Card'     => __( 'Debit Card', 'entity-schema' ),
			'Check'          => __( 'Check', 'entity-schema' ),
			'Invoice'        => __( 'Invoice/Net Terms', 'entity-schema' ),
			'PayPal'         => 'PayPal',
			'Venmo'          => 'Venmo',
			'Cryptocurrency' => __( 'Cryptocurrency', 'entity-schema' ),
			'Wire Transfer'  => __( 'Wire Transfer', 'entity-schema' ),
			'ACH'            => __( 'ACH/Direct Deposit', 'entity-schema' ),
		);

		?>
		<div class="entisc-payment-methods">
			<h4><?php esc_html_e( 'Payment Methods Accepted', 'entity-schema' ); ?></h4>
			<p><small><?php esc_html_e( 'Select all payment methods your business accepts', 'entity-schema' ); ?></small></p>

			<div class="entisc-checkbox-grid">
				<?php foreach ( $payment_methods as $value => $label ) : ?>
				<label class="entisc-checkbox-item">
					<input type="checkbox"
						name="<?php echo esc_attr( $option_name ); ?>[payment_methods][]"
						value="<?php echo esc_attr( $value ); ?>"
						<?php checked( in_array( $value, (array) $selected_methods, true ) ); ?>>
					<?php echo esc_html( $label ); ?>
				</label>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render price range selector.
	 *
	 * @param string $current_value Current price range.
	 * @param string $option_name Option name for form fields.
	 */
	public static function price_range_field( $current_value, $option_name ) {
		?>
		<div class="entisc-field">
			<label><?php esc_html_e( 'Price Range', 'entity-schema' ); ?></label>
			<select name="<?php echo esc_attr( $option_name ); ?>[price_range]">
				<option value=""><?php esc_html_e( 'Not specified', 'entity-schema' ); ?></option>
				<option value="$" <?php selected( $current_value, '$' ); ?>><?php esc_html_e( '$ - Inexpensive', 'entity-schema' ); ?></option>
				<option value="$$" <?php selected( $current_value, '$$' ); ?>><?php esc_html_e( '$$ - Moderate', 'entity-schema' ); ?></option>
				<option value="$$$" <?php selected( $current_value, '$$$' ); ?>><?php esc_html_e( '$$$ - Expensive', 'entity-schema' ); ?></option>
				<option value="$$$$" <?php selected( $current_value, '$$$$' ); ?>><?php esc_html_e( '$$$$ - Very Expensive', 'entity-schema' ); ?></option>
			</select>
			<small><?php esc_html_e( 'Relative price level for your products/services', 'entity-schema' ); ?></small>
		</div>
		<?php
	}

	/**
	 * ISO 4217 currency codes offered in the site-wide Currency dropdown,
	 * keyed by code. The single source for both the form options and the
	 * save/output whitelist (Entisc_Base_Template::resolve_price_currency()).
	 *
	 * @return array<string,string> code => English currency name.
	 */
	public static function currency_codes() {
		return array(
			'AED' => 'UAE Dirham',
			'AFN' => 'Afghan Afghani',
			'ALL' => 'Albanian Lek',
			'AMD' => 'Armenian Dram',
			'ANG' => 'Netherlands Antillean Guilder',
			'AOA' => 'Angolan Kwanza',
			'ARS' => 'Argentine Peso',
			'AUD' => 'Australian Dollar',
			'AWG' => 'Aruban Florin',
			'AZN' => 'Azerbaijani Manat',
			'BAM' => 'Bosnia-Herzegovina Convertible Mark',
			'BBD' => 'Barbadian Dollar',
			'BDT' => 'Bangladeshi Taka',
			'BGN' => 'Bulgarian Lev',
			'BHD' => 'Bahraini Dinar',
			'BIF' => 'Burundian Franc',
			'BMD' => 'Bermudian Dollar',
			'BND' => 'Brunei Dollar',
			'BOB' => 'Bolivian Boliviano',
			'BRL' => 'Brazilian Real',
			'BSD' => 'Bahamian Dollar',
			'BTN' => 'Bhutanese Ngultrum',
			'BWP' => 'Botswana Pula',
			'BYN' => 'Belarusian Ruble',
			'BZD' => 'Belize Dollar',
			'CAD' => 'Canadian Dollar',
			'CDF' => 'Congolese Franc',
			'CHF' => 'Swiss Franc',
			'CLP' => 'Chilean Peso',
			'CNY' => 'Chinese Yuan',
			'COP' => 'Colombian Peso',
			'CRC' => 'Costa Rican Colon',
			'CUP' => 'Cuban Peso',
			'CVE' => 'Cape Verdean Escudo',
			'CZK' => 'Czech Koruna',
			'DJF' => 'Djiboutian Franc',
			'DKK' => 'Danish Krone',
			'DOP' => 'Dominican Peso',
			'DZD' => 'Algerian Dinar',
			'EGP' => 'Egyptian Pound',
			'ERN' => 'Eritrean Nakfa',
			'ETB' => 'Ethiopian Birr',
			'EUR' => 'Euro',
			'FJD' => 'Fijian Dollar',
			'FKP' => 'Falkland Islands Pound',
			'GBP' => 'Pound Sterling',
			'GEL' => 'Georgian Lari',
			'GHS' => 'Ghanaian Cedi',
			'GIP' => 'Gibraltar Pound',
			'GMD' => 'Gambian Dalasi',
			'GNF' => 'Guinean Franc',
			'GTQ' => 'Guatemalan Quetzal',
			'GYD' => 'Guyanese Dollar',
			'HKD' => 'Hong Kong Dollar',
			'HNL' => 'Honduran Lempira',
			'HTG' => 'Haitian Gourde',
			'HUF' => 'Hungarian Forint',
			'IDR' => 'Indonesian Rupiah',
			'ILS' => 'Israeli New Shekel',
			'INR' => 'Indian Rupee',
			'IQD' => 'Iraqi Dinar',
			'IRR' => 'Iranian Rial',
			'ISK' => 'Icelandic Krona',
			'JMD' => 'Jamaican Dollar',
			'JOD' => 'Jordanian Dinar',
			'JPY' => 'Japanese Yen',
			'KES' => 'Kenyan Shilling',
			'KGS' => 'Kyrgyzstani Som',
			'KHR' => 'Cambodian Riel',
			'KMF' => 'Comorian Franc',
			'KPW' => 'North Korean Won',
			'KRW' => 'South Korean Won',
			'KWD' => 'Kuwaiti Dinar',
			'KYD' => 'Cayman Islands Dollar',
			'KZT' => 'Kazakhstani Tenge',
			'LAK' => 'Lao Kip',
			'LBP' => 'Lebanese Pound',
			'LKR' => 'Sri Lankan Rupee',
			'LRD' => 'Liberian Dollar',
			'LSL' => 'Lesotho Loti',
			'LYD' => 'Libyan Dinar',
			'MAD' => 'Moroccan Dirham',
			'MDL' => 'Moldovan Leu',
			'MGA' => 'Malagasy Ariary',
			'MKD' => 'Macedonian Denar',
			'MMK' => 'Myanmar Kyat',
			'MNT' => 'Mongolian Tugrik',
			'MOP' => 'Macanese Pataca',
			'MRU' => 'Mauritanian Ouguiya',
			'MUR' => 'Mauritian Rupee',
			'MVR' => 'Maldivian Rufiyaa',
			'MWK' => 'Malawian Kwacha',
			'MXN' => 'Mexican Peso',
			'MYR' => 'Malaysian Ringgit',
			'MZN' => 'Mozambican Metical',
			'NAD' => 'Namibian Dollar',
			'NGN' => 'Nigerian Naira',
			'NIO' => 'Nicaraguan Cordoba',
			'NOK' => 'Norwegian Krone',
			'NPR' => 'Nepalese Rupee',
			'NZD' => 'New Zealand Dollar',
			'OMR' => 'Omani Rial',
			'PAB' => 'Panamanian Balboa',
			'PEN' => 'Peruvian Sol',
			'PGK' => 'Papua New Guinean Kina',
			'PHP' => 'Philippine Peso',
			'PKR' => 'Pakistani Rupee',
			'PLN' => 'Polish Zloty',
			'PYG' => 'Paraguayan Guarani',
			'QAR' => 'Qatari Riyal',
			'RON' => 'Romanian Leu',
			'RSD' => 'Serbian Dinar',
			'RUB' => 'Russian Ruble',
			'RWF' => 'Rwandan Franc',
			'SAR' => 'Saudi Riyal',
			'SBD' => 'Solomon Islands Dollar',
			'SCR' => 'Seychellois Rupee',
			'SDG' => 'Sudanese Pound',
			'SEK' => 'Swedish Krona',
			'SGD' => 'Singapore Dollar',
			'SHP' => 'Saint Helena Pound',
			'SLE' => 'Sierra Leonean Leone',
			'SOS' => 'Somali Shilling',
			'SRD' => 'Surinamese Dollar',
			'SSP' => 'South Sudanese Pound',
			'STN' => 'Sao Tome and Principe Dobra',
			'SVC' => 'Salvadoran Colon',
			'SYP' => 'Syrian Pound',
			'SZL' => 'Eswatini Lilangeni',
			'THB' => 'Thai Baht',
			'TJS' => 'Tajikistani Somoni',
			'TMT' => 'Turkmenistan Manat',
			'TND' => 'Tunisian Dinar',
			'TOP' => 'Tongan Paanga',
			'TRY' => 'Turkish Lira',
			'TTD' => 'Trinidad and Tobago Dollar',
			'TWD' => 'New Taiwan Dollar',
			'TZS' => 'Tanzanian Shilling',
			'UAH' => 'Ukrainian Hryvnia',
			'UGX' => 'Ugandan Shilling',
			'USD' => 'US Dollar',
			'UYU' => 'Uruguayan Peso',
			'UZS' => 'Uzbekistani Som',
			'VES' => 'Venezuelan Bolivar',
			'VND' => 'Vietnamese Dong',
			'VUV' => 'Vanuatu Vatu',
			'WST' => 'Samoan Tala',
			'XAF' => 'Central African CFA Franc',
			'XCD' => 'East Caribbean Dollar',
			'XCG' => 'Caribbean Guilder',
			'XOF' => 'West African CFA Franc',
			'XPF' => 'CFP Franc',
			'YER' => 'Yemeni Rial',
			'ZAR' => 'South African Rand',
			'ZMW' => 'Zambian Kwacha',
			'ZWG' => 'Zimbabwe Gold',
		);
	}

	/**
	 * Shared "Year Founded" input (Phase 0 §2.1). A text input on purpose:
	 * the old date picker forced users to invent a month and day. The label
	 * and helper steer to a bare year; a real full date is still accepted.
	 *
	 * @param string $value       Current founding_date value.
	 * @param string $option_name Settings option name for the field name attr.
	 * @param string $field_id    HTML id (unique per template form).
	 */
	public static function founding_date_field( $value, $option_name, $field_id = 'founding_date' ) {
		?>
		<div class="entisc-field">
			<label for="<?php echo esc_attr( $field_id ); ?>"><?php esc_html_e( 'Year Founded', 'entity-schema' ); ?></label>
			<input type="text" id="<?php echo esc_attr( $field_id ); ?>"
				name="<?php echo esc_attr( $option_name ); ?>[founding_date]"
				value="<?php echo esc_attr( $value ); ?>" maxlength="10">
			<small><?php esc_html_e( '4-digit year (e.g. 1985). Full dates accepted as YYYY-MM-DD.', 'entity-schema' ); ?></small>
		</div>
		<?php
	}

	/**
	 * Render a tabbed interface.
	 *
	 * @param array $tabs Array of tabs with 'id', 'label', and 'content' keys.
	 */
	public static function tabbed_interface( $tabs ) {
		if ( empty( $tabs ) ) {
			return;
		}

		?>
		<div class="entisc-tabs-container">
			<div class="entisc-tabs-nav">
				<?php foreach ( $tabs as $index => $tab ) : ?>
				<button type="button"
					class="entisc-tab-button <?php echo 0 === $index ? 'active' : ''; ?>"
					data-tab="<?php echo esc_attr( $tab['id'] ); ?>">
					<?php echo esc_html( $tab['label'] ); ?>
				</button>
				<?php endforeach; ?>
			</div>

			<div class="entisc-tabs-content">
				<?php foreach ( $tabs as $index => $tab ) : ?>
				<div class="entisc-tab-pane <?php echo 0 === $index ? 'active' : ''; ?>"
					id="<?php echo esc_attr( $tab['id'] ); ?>">
					<?php echo wp_kses_post( $tab['content'] ); ?>
				</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render a toggle switch.
	 *
	 * @param string $name Field name.
	 * @param string $label Label text.
	 * @param bool   $checked Whether switch is on.
	 * @param string $description Optional description.
	 */
	public static function toggle_switch( $name, $label, $checked, $description = '' ) {
		?>
		<div class="entisc-toggle-field">
			<label class="entisc-toggle-switch">
				<input type="checkbox"
					name="<?php echo esc_attr( $name ); ?>"
					value="1"
					<?php checked( $checked ); ?>>
				<span class="entisc-toggle-slider"></span>
				<span class="entisc-toggle-label"><?php echo esc_html( $label ); ?></span>
			</label>
			<?php if ( $description ) : ?>
				<p class="description"><?php echo esc_html( $description ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Get business type options for dropdown.
	 *
	 * @param bool $include_all Include the Pro-tier optgroups regardless of the
	 *                          Freemius plan gate. Used to derive the complete
	 *                          type catalog (e.g. the custom-business-type
	 *                          validation whitelist) from this single source.
	 * @return array Grouped business types.
	 */
	public static function get_business_types( $include_all = false ) {
		$types = array(
			// Organization is the parent type of LocalBusiness — for entities with no
			// physical customer-facing location (SaaS, online media, remote agencies).
			// Kept outside the ENTISC-PRO markers so it ships in the free build too.
			'Organization'          => array(
				'Organization'           => 'Organization (no physical location)',
				'Corporation'            => 'Corporation',
				'Cooperative'            => 'Cooperative (co-op)',
				'GovernmentOrganization' => 'Government Organization',
				'NewsMediaOrganization'  => 'News Media Organization',
				'PerformingGroup'        => 'Performing Group (band, theater troupe)',
				'SportsOrganization'     => 'Sports Organization / Team',
			),
			'Online Business'       => array(
				'OnlineBusiness'    => 'Online Business (SaaS, telehealth, online media)',
				'OnlineStore'       => 'Online Store / eCommerce',
				'OnlineMarketplace' => 'Online Marketplace',
			),
			'Professional Services' => array(
				'ProfessionalService' => 'Professional Service (general)',
				'AccountingService'   => 'Accounting Service',
				'Attorney'            => 'Attorney/Law Firm',
				'LegalService'        => 'Legal Service (general)',
				'InsuranceAgency'     => 'Insurance Agency',
				'RealEstateAgent'     => 'Real Estate Office / Brokerage',
				'Notary'              => 'Notary',
			),
			'Financial Services'    => array(
				'FinancialService'  => 'Financial Service (general)',
				'BankOrCreditUnion' => 'Bank or Credit Union',
				'AutomatedTeller'   => 'ATM Location',
			),
			'Retail & Sales'        => array(
				'Store'                => 'Store (general)',
				'ElectronicsStore'     => 'Electronics Store',
				'ComputerStore'        => 'Computer Store',
				'HardwareStore'        => 'Hardware Store',
				'FurnitureStore'       => 'Furniture Store',
				'HobbyShop'            => 'Hobby / Craft Store',
				'HomeGoodsStore'       => 'Home Goods Store',
				'ClothingStore'        => 'Clothing Store',
				'ShoeStore'            => 'Shoe Store',
				'BookStore'            => 'Book Store',
				'GroceryStore'         => 'Grocery Store',
				'LiquorStore'          => 'Liquor Store',
				'ConvenienceStore'     => 'Convenience Store',
				'DepartmentStore'      => 'Department Store',
				'JewelryStore'         => 'Jewelry Store',
				'TireShop'             => 'Tire Shop',
				'ToyStore'             => 'Toy Store',
				'SportingGoodsStore'   => 'Sporting Goods Store',
				'BikeStore'            => 'Bike Store',
				'Florist'              => 'Florist',
				'GardenStore'          => 'Garden Store',
				'PawnShop'             => 'Pawn Shop',
				'PetStore'             => 'Pet Store',
				'MobilePhoneStore'     => 'Mobile Phone Store',
				'MusicStore'           => 'Music Store',
				'OfficeEquipmentStore' => 'Office Equipment Store',
				'OutletStore'          => 'Outlet Store',
				'WholesaleStore'       => 'Wholesale Store',
			),
			'Automotive'            => array(
				'AutomotiveBusiness' => 'Automotive Business (general)',
				'AutoBodyShop'       => 'Auto Body Shop',
				'AutoDealer'         => 'Auto Dealer',
				'AutoPartsStore'     => 'Auto Parts Store',
				'AutoRental'         => 'Auto Rental',
				'AutoRepair'         => 'Auto Repair',
				'AutoWash'           => 'Auto Wash',
				'GasStation'         => 'Gas Station',
				'MotorcycleDealer'   => 'Motorcycle Dealer',
				'MotorcycleRepair'   => 'Motorcycle Repair',
				'ParkingFacility'    => 'Parking Facility',
			),
			'Food Service'          => array(
				'FoodEstablishment'  => 'Food Establishment (general)',
				'Restaurant'         => 'Restaurant',
				'Bakery'             => 'Bakery',
				'BarOrPub'           => 'Bar or Pub',
				'Brewery'            => 'Brewery',
				'CafeOrCoffeeShop'   => 'Cafe or Coffee Shop',
				'FastFoodRestaurant' => 'Fast Food Restaurant',
				'IceCreamShop'       => 'Ice Cream Shop',
				'Winery'             => 'Winery',
				'Distillery'         => 'Distillery',
			),
			'Home Services'         => array(
				'HomeAndConstructionBusiness' => 'Home & Construction (general)',
				'Electrician'                 => 'Electrician',
				'GeneralContractor'           => 'General Contractor',
				'HousePainter'                => 'House Painter',
				'Locksmith'                   => 'Locksmith',
				'MovingCompany'               => 'Moving Company',
				'Plumber'                     => 'Plumber',
				'RoofingContractor'           => 'Roofing Contractor',
				'HVACBusiness'                => 'HVAC Business',
			),
			'Lodging'               => array(
				'LodgingBusiness' => 'Lodging Business (general)',
				'Hotel'           => 'Hotel',
				'Motel'           => 'Motel',
				'BedAndBreakfast' => 'Bed and Breakfast',
				'Hostel'          => 'Hostel',
				'Resort'          => 'Resort',
				'Campground'      => 'Campground',
				'VacationRental'  => 'Vacation Rental',
			),
			'Health & Beauty'       => array(
				'HealthAndBeautyBusiness' => 'Health & Beauty (general)',
				'BeautySalon'             => 'Beauty Salon',
				'DaySpa'                  => 'Day Spa',
				'HairSalon'               => 'Hair Salon',
				'HealthClub'              => 'Health Club',
				'NailSalon'               => 'Nail Salon',
				'TattooParlor'            => 'Tattoo Parlor',
				'Dentist'                 => 'Dentist',
				'Pharmacy'                => 'Pharmacy',
				'Optician'                => 'Optician',
				'VeterinaryCare'          => 'Veterinary Care',
			),
			'Entertainment'         => array(
				'EntertainmentBusiness' => 'Entertainment Business (general)',
				'AmusementPark'         => 'Amusement Park',
				'ArtGallery'            => 'Art Gallery',
				'MovieTheater'          => 'Movie Theater',
				'NightClub'             => 'Night Club',
				'ComedyClub'            => 'Comedy Club',
				'Museum'                => 'Museum',
				'Zoo'                   => 'Zoo',
			),
			'Sports & Recreation'   => array(
				'SportsActivityLocation' => 'Sports Activity Location (general)',
				'BowlingAlley'           => 'Bowling Alley',
				'ExerciseGym'            => 'Exercise Gym',
				'GolfCourse'             => 'Golf Course',
				'SkiResort'              => 'Ski Resort',
				'StadiumOrArena'         => 'Stadium or Arena',
				'TennisComplex'          => 'Tennis Complex',
				'PublicSwimmingPool'     => 'Public Swimming Pool',
				'SportsClub'             => 'Sports Club',
			),
			'Education'             => array(
				'EducationalOrganization' => 'Educational Organization (general)',
				'Preschool'               => 'Preschool',
				'ElementarySchool'        => 'Elementary School',
				'MiddleSchool'            => 'Middle School',
				'HighSchool'              => 'High School',
				'School'                  => 'School (general)',
				'CollegeOrUniversity'     => 'College or University',
			),
			'Other'                 => array(
				'LocalBusiness'            => 'Local Business (general)',
				'AnimalShelter'            => 'Animal Shelter',
				'ChildCare'                => 'Child Care',
				'DryCleaningOrLaundry'     => 'Dry Cleaning or Laundry',
				'EmergencyService'         => 'Emergency Service',
				'EmploymentAgency'         => 'Employment Agency',
				'GovernmentOffice'         => 'Government Office',
				'Library'                  => 'Library',
				'SelfStorage'              => 'Self Storage',
				'TravelAgency'             => 'Travel Agency',
				'InternetCafe'             => 'Internet Cafe',
				'RadioStation'             => 'Radio Station',
				'TelevisionStation'        => 'Television Station',
				'RecyclingCenter'          => 'Recycling Center',
				'ShoppingCenter'           => 'Shopping Center',
				'TouristInformationCenter' => 'Tourist Information Center',
				'ArchiveOrganization'      => 'Archive Organization',
			),
		);

		// Pro-tier optgroups. Deliberately OUTSIDE the ENTISC-PRO strip markers:
		// this is inert data (type strings + labels), and the full catalog must
		// survive build-free.sh so $include_all callers (the custom-business-type
		// whitelist) can derive the complete list in every build. The plan gate
		// controls display only; $include_all short-circuits it.
		if ( $include_all || false ) {
			// Add Pro healthcare types as their own optgroup (general healthcare types live under Health & Beauty).
			$types['Healthcare'] = array(
				'MedicalBusiness'     => 'Medical Business (general)',
				'Audiology'           => 'Audiology',
				'CommunityHealth'     => 'Community Health Center',
				'Dermatology'         => 'Dermatology',
				'DietNutrition'       => 'Dietitian / Nutritionist',
				// 'Emergency' (a schema.org MedicalBusiness subtype) is
				// intentionally distinct from 'EmergencyService' in the Other
				// optgroup (fire/ambulance-style services, routed to Universal).
				// Both are correct; do not "deduplicate" them.
				'Emergency'           => 'Emergency Medicine / Urgent Care',
				'Geriatric'           => 'Geriatrics / Senior Care',
				'Gynecologic'         => 'Gynecologic / OB-GYN',
				'Hospital'            => 'Hospital',
				'MedicalClinic'       => 'Medical Clinic',
				'MedicalOrganization' => 'Medical Organization',
				'Midwifery'           => 'Midwifery / Birth Center',
				'Nursing'             => 'Nursing / Home Health / Hospice',
				'Obstetric'           => 'Obstetric',
				'Oncologic'           => 'Oncology',
				'Ophthalmology'       => 'Ophthalmology',
				'Optometric'          => 'Optometry / Eye Care',
				'Otolaryngologic'     => 'ENT / Ear, Nose & Throat',
				'Pediatric'           => 'Pediatric',
				'Physician'           => 'Physician',
				'PhysiciansOffice'    => 'Physician\'s Office',
				'Physiotherapy'       => 'Physical Therapy',
				'PlasticSurgery'      => 'Plastic & Cosmetic Surgery',
				'Podiatric'           => 'Podiatry / Foot & Ankle',
				'PrimaryCare'         => 'Primary Care / Family Medicine',
				'Psychiatric'         => 'Psychiatry / Behavioral Health',
				'PublicHealth'        => 'Public Health',
			);
			// Add Casino to Entertainment.
			$types['Entertainment']['Casino'] = 'Casino';
			// Add Nonprofit category.
			$types['Nonprofit'] = array(
				'NGO' => 'Nonprofit Organization',
			);
		}

		return $types;
	}

	/**
	 * Locale the display-label caches below were built for.
	 *
	 * @return string
	 */
	private static function display_label_locale() {
		return function_exists( 'determine_locale' ) ? (string) determine_locale() : '';
	}

	/**
	 * Translated DISPLAY labels for business types, keyed by type value.
	 *
	 * Render-time only. get_business_types() stays plain, language-neutral
	 * data: it is read on every request (routing, conflict filtering,
	 * whitelists, imports) where no translation is wanted, and its keys are
	 * what gets stored and output. Only the dropdown renders call this.
	 *
	 * The English source text here must mirror the catalog label, minus the
	 * Pro display suffix (asserted by tests/test-display-label-translation.php).
	 *
	 * @return array<string,string>
	 */
	public static function business_type_display_labels() {
		static $cache = array();
		$locale       = self::display_label_locale();
		if ( isset( $cache[ $locale ] ) ) {
			return $cache[ $locale ];
		}
		$cache[ $locale ] = array(
			'Organization'                => __( 'Organization (no physical location)', 'entity-schema' ),
			'Corporation'                 => __( 'Corporation', 'entity-schema' ),
			'Cooperative'                 => __( 'Cooperative (co-op)', 'entity-schema' ),
			'GovernmentOrganization'      => __( 'Government Organization', 'entity-schema' ),
			'NewsMediaOrganization'       => __( 'News Media Organization', 'entity-schema' ),
			'PerformingGroup'             => __( 'Performing Group (band, theater troupe)', 'entity-schema' ),
			'SportsOrganization'          => __( 'Sports Organization / Team', 'entity-schema' ),
			'OnlineBusiness'              => __( 'Online Business (SaaS, telehealth, online media)', 'entity-schema' ),
			'OnlineStore'                 => __( 'Online Store / eCommerce', 'entity-schema' ),
			'OnlineMarketplace'           => __( 'Online Marketplace', 'entity-schema' ),
			'ProfessionalService'         => __( 'Professional Service (general)', 'entity-schema' ),
			'AccountingService'           => __( 'Accounting Service', 'entity-schema' ),
			'Attorney'                    => __( 'Attorney/Law Firm', 'entity-schema' ),
			'LegalService'                => __( 'Legal Service (general)', 'entity-schema' ),
			'InsuranceAgency'             => __( 'Insurance Agency', 'entity-schema' ),
			'RealEstateAgent'             => __( 'Real Estate Office / Brokerage', 'entity-schema' ),
			'Notary'                      => __( 'Notary', 'entity-schema' ),
			'FinancialService'            => __( 'Financial Service (general)', 'entity-schema' ),
			'BankOrCreditUnion'           => __( 'Bank or Credit Union', 'entity-schema' ),
			'AutomatedTeller'             => __( 'ATM Location', 'entity-schema' ),
			'Store'                       => __( 'Store (general)', 'entity-schema' ),
			'ElectronicsStore'            => __( 'Electronics Store', 'entity-schema' ),
			'ComputerStore'               => __( 'Computer Store', 'entity-schema' ),
			'HardwareStore'               => __( 'Hardware Store', 'entity-schema' ),
			'FurnitureStore'              => __( 'Furniture Store', 'entity-schema' ),
			'HobbyShop'                   => __( 'Hobby / Craft Store', 'entity-schema' ),
			'HomeGoodsStore'              => __( 'Home Goods Store', 'entity-schema' ),
			'ClothingStore'               => __( 'Clothing Store', 'entity-schema' ),
			'ShoeStore'                   => __( 'Shoe Store', 'entity-schema' ),
			'BookStore'                   => __( 'Book Store', 'entity-schema' ),
			'GroceryStore'                => __( 'Grocery Store', 'entity-schema' ),
			'LiquorStore'                 => __( 'Liquor Store', 'entity-schema' ),
			'ConvenienceStore'            => __( 'Convenience Store', 'entity-schema' ),
			'DepartmentStore'             => __( 'Department Store', 'entity-schema' ),
			'JewelryStore'                => __( 'Jewelry Store', 'entity-schema' ),
			'TireShop'                    => __( 'Tire Shop', 'entity-schema' ),
			'ToyStore'                    => __( 'Toy Store', 'entity-schema' ),
			'SportingGoodsStore'          => __( 'Sporting Goods Store', 'entity-schema' ),
			'BikeStore'                   => __( 'Bike Store', 'entity-schema' ),
			'Florist'                     => __( 'Florist', 'entity-schema' ),
			'GardenStore'                 => __( 'Garden Store', 'entity-schema' ),
			'PawnShop'                    => __( 'Pawn Shop', 'entity-schema' ),
			'PetStore'                    => __( 'Pet Store', 'entity-schema' ),
			'MobilePhoneStore'            => __( 'Mobile Phone Store', 'entity-schema' ),
			'MusicStore'                  => __( 'Music Store', 'entity-schema' ),
			'OfficeEquipmentStore'        => __( 'Office Equipment Store', 'entity-schema' ),
			'OutletStore'                 => __( 'Outlet Store', 'entity-schema' ),
			'WholesaleStore'              => __( 'Wholesale Store', 'entity-schema' ),
			'AutomotiveBusiness'          => __( 'Automotive Business (general)', 'entity-schema' ),
			'AutoBodyShop'                => __( 'Auto Body Shop', 'entity-schema' ),
			'AutoDealer'                  => __( 'Auto Dealer', 'entity-schema' ),
			'AutoPartsStore'              => __( 'Auto Parts Store', 'entity-schema' ),
			'AutoRental'                  => __( 'Auto Rental', 'entity-schema' ),
			'AutoRepair'                  => __( 'Auto Repair', 'entity-schema' ),
			'AutoWash'                    => __( 'Auto Wash', 'entity-schema' ),
			'GasStation'                  => __( 'Gas Station', 'entity-schema' ),
			'MotorcycleDealer'            => __( 'Motorcycle Dealer', 'entity-schema' ),
			'MotorcycleRepair'            => __( 'Motorcycle Repair', 'entity-schema' ),
			'ParkingFacility'             => __( 'Parking Facility', 'entity-schema' ),
			'FoodEstablishment'           => __( 'Food Establishment (general)', 'entity-schema' ),
			'Restaurant'                  => __( 'Restaurant', 'entity-schema' ),
			'Bakery'                      => __( 'Bakery', 'entity-schema' ),
			'BarOrPub'                    => __( 'Bar or Pub', 'entity-schema' ),
			'Brewery'                     => __( 'Brewery', 'entity-schema' ),
			'CafeOrCoffeeShop'            => __( 'Cafe or Coffee Shop', 'entity-schema' ),
			'FastFoodRestaurant'          => __( 'Fast Food Restaurant', 'entity-schema' ),
			'IceCreamShop'                => __( 'Ice Cream Shop', 'entity-schema' ),
			'Winery'                      => __( 'Winery', 'entity-schema' ),
			'Distillery'                  => __( 'Distillery', 'entity-schema' ),
			'HomeAndConstructionBusiness' => __( 'Home & Construction (general)', 'entity-schema' ),
			'Electrician'                 => __( 'Electrician', 'entity-schema' ),
			'GeneralContractor'           => __( 'General Contractor', 'entity-schema' ),
			'HousePainter'                => __( 'House Painter', 'entity-schema' ),
			'Locksmith'                   => __( 'Locksmith', 'entity-schema' ),
			'MovingCompany'               => __( 'Moving Company', 'entity-schema' ),
			'Plumber'                     => __( 'Plumber', 'entity-schema' ),
			'RoofingContractor'           => __( 'Roofing Contractor', 'entity-schema' ),
			'HVACBusiness'                => __( 'HVAC Business', 'entity-schema' ),
			'LodgingBusiness'             => __( 'Lodging Business (general)', 'entity-schema' ),
			'Hotel'                       => __( 'Hotel', 'entity-schema' ),
			'Motel'                       => __( 'Motel', 'entity-schema' ),
			'BedAndBreakfast'             => __( 'Bed and Breakfast', 'entity-schema' ),
			'Hostel'                      => __( 'Hostel', 'entity-schema' ),
			'Resort'                      => __( 'Resort', 'entity-schema' ),
			'Campground'                  => __( 'Campground', 'entity-schema' ),
			'VacationRental'              => __( 'Vacation Rental', 'entity-schema' ),
			'HealthAndBeautyBusiness'     => __( 'Health & Beauty (general)', 'entity-schema' ),
			'BeautySalon'                 => __( 'Beauty Salon', 'entity-schema' ),
			'DaySpa'                      => __( 'Day Spa', 'entity-schema' ),
			'HairSalon'                   => __( 'Hair Salon', 'entity-schema' ),
			'HealthClub'                  => __( 'Health Club', 'entity-schema' ),
			'NailSalon'                   => __( 'Nail Salon', 'entity-schema' ),
			'TattooParlor'                => __( 'Tattoo Parlor', 'entity-schema' ),
			'Dentist'                     => __( 'Dentist', 'entity-schema' ),
			'Pharmacy'                    => __( 'Pharmacy', 'entity-schema' ),
			'Optician'                    => __( 'Optician', 'entity-schema' ),
			'VeterinaryCare'              => __( 'Veterinary Care', 'entity-schema' ),
			'EntertainmentBusiness'       => __( 'Entertainment Business (general)', 'entity-schema' ),
			'AmusementPark'               => __( 'Amusement Park', 'entity-schema' ),
			'ArtGallery'                  => __( 'Art Gallery', 'entity-schema' ),
			'MovieTheater'                => __( 'Movie Theater', 'entity-schema' ),
			'NightClub'                   => __( 'Night Club', 'entity-schema' ),
			'ComedyClub'                  => __( 'Comedy Club', 'entity-schema' ),
			'Museum'                      => __( 'Museum', 'entity-schema' ),
			'Zoo'                         => __( 'Zoo', 'entity-schema' ),
			'Casino'                      => __( 'Casino', 'entity-schema' ),
			'SportsActivityLocation'      => __( 'Sports Activity Location (general)', 'entity-schema' ),
			'BowlingAlley'                => __( 'Bowling Alley', 'entity-schema' ),
			'ExerciseGym'                 => __( 'Exercise Gym', 'entity-schema' ),
			'GolfCourse'                  => __( 'Golf Course', 'entity-schema' ),
			'SkiResort'                   => __( 'Ski Resort', 'entity-schema' ),
			'StadiumOrArena'              => __( 'Stadium or Arena', 'entity-schema' ),
			'TennisComplex'               => __( 'Tennis Complex', 'entity-schema' ),
			'PublicSwimmingPool'          => __( 'Public Swimming Pool', 'entity-schema' ),
			'SportsClub'                  => __( 'Sports Club', 'entity-schema' ),
			'EducationalOrganization'     => __( 'Educational Organization (general)', 'entity-schema' ),
			'Preschool'                   => __( 'Preschool', 'entity-schema' ),
			'ElementarySchool'            => __( 'Elementary School', 'entity-schema' ),
			'MiddleSchool'                => __( 'Middle School', 'entity-schema' ),
			'HighSchool'                  => __( 'High School', 'entity-schema' ),
			'School'                      => __( 'School (general)', 'entity-schema' ),
			'CollegeOrUniversity'         => __( 'College or University', 'entity-schema' ),
			'LocalBusiness'               => __( 'Local Business (general)', 'entity-schema' ),
			'AnimalShelter'               => __( 'Animal Shelter', 'entity-schema' ),
			'ChildCare'                   => __( 'Child Care', 'entity-schema' ),
			'DryCleaningOrLaundry'        => __( 'Dry Cleaning or Laundry', 'entity-schema' ),
			'EmergencyService'            => __( 'Emergency Service', 'entity-schema' ),
			'EmploymentAgency'            => __( 'Employment Agency', 'entity-schema' ),
			'GovernmentOffice'            => __( 'Government Office', 'entity-schema' ),
			'Library'                     => __( 'Library', 'entity-schema' ),
			'SelfStorage'                 => __( 'Self Storage', 'entity-schema' ),
			'TravelAgency'                => __( 'Travel Agency', 'entity-schema' ),
			'InternetCafe'                => __( 'Internet Cafe', 'entity-schema' ),
			'RadioStation'                => __( 'Radio Station', 'entity-schema' ),
			'TelevisionStation'           => __( 'Television Station', 'entity-schema' ),
			'RecyclingCenter'             => __( 'Recycling Center', 'entity-schema' ),
			'ShoppingCenter'              => __( 'Shopping Center', 'entity-schema' ),
			'TouristInformationCenter'    => __( 'Tourist Information Center', 'entity-schema' ),
			'ArchiveOrganization'         => __( 'Archive Organization', 'entity-schema' ),
			'MedicalBusiness'             => __( 'Medical Business (general)', 'entity-schema' ),
			'Audiology'                   => __( 'Audiology', 'entity-schema' ),
			'CommunityHealth'             => __( 'Community Health Center', 'entity-schema' ),
			'Dermatology'                 => __( 'Dermatology', 'entity-schema' ),
			'DietNutrition'               => __( 'Dietitian / Nutritionist', 'entity-schema' ),
			'Emergency'                   => __( 'Emergency Medicine / Urgent Care', 'entity-schema' ),
			'Geriatric'                   => __( 'Geriatrics / Senior Care', 'entity-schema' ),
			'Gynecologic'                 => __( 'Gynecologic / OB-GYN', 'entity-schema' ),
			'Hospital'                    => __( 'Hospital', 'entity-schema' ),
			'MedicalClinic'               => __( 'Medical Clinic', 'entity-schema' ),
			'MedicalOrganization'         => __( 'Medical Organization', 'entity-schema' ),
			'Midwifery'                   => __( 'Midwifery / Birth Center', 'entity-schema' ),
			'Nursing'                     => __( 'Nursing / Home Health / Hospice', 'entity-schema' ),
			'Obstetric'                   => __( 'Obstetric', 'entity-schema' ),
			'Oncologic'                   => __( 'Oncology', 'entity-schema' ),
			'Ophthalmology'               => __( 'Ophthalmology', 'entity-schema' ),
			'Optometric'                  => __( 'Optometry / Eye Care', 'entity-schema' ),
			'Otolaryngologic'             => __( 'ENT / Ear, Nose & Throat', 'entity-schema' ),
			'Pediatric'                   => __( 'Pediatric', 'entity-schema' ),
			'Physician'                   => __( 'Physician', 'entity-schema' ),
			'PhysiciansOffice'            => __( 'Physician\'s Office', 'entity-schema' ),
			'Physiotherapy'               => __( 'Physical Therapy', 'entity-schema' ),
			'PlasticSurgery'              => __( 'Plastic & Cosmetic Surgery', 'entity-schema' ),
			'Podiatric'                   => __( 'Podiatry / Foot & Ankle', 'entity-schema' ),
			'PrimaryCare'                 => __( 'Primary Care / Family Medicine', 'entity-schema' ),
			'Psychiatric'                 => __( 'Psychiatry / Behavioral Health', 'entity-schema' ),
			'PublicHealth'                => __( 'Public Health', 'entity-schema' ),
			'NGO'                         => __( 'Nonprofit Organization', 'entity-schema' ),
		);
		return $cache[ $locale ];
	}

	/**
	 * Translated DISPLAY labels for the business-type groups, keyed by the
	 * group's (language-neutral) array key in get_business_types().
	 *
	 * @return array<string,string>
	 */
	public static function business_type_group_display_labels() {
		static $cache = array();
		$locale       = self::display_label_locale();
		if ( isset( $cache[ $locale ] ) ) {
			return $cache[ $locale ];
		}
		$cache[ $locale ] = array(
			'Organization'          => __( 'Organization', 'entity-schema' ),
			'Online Business'       => __( 'Online Business', 'entity-schema' ),
			'Professional Services' => __( 'Professional Services', 'entity-schema' ),
			'Financial Services'    => __( 'Financial Services', 'entity-schema' ),
			'Retail & Sales'        => __( 'Retail & Sales', 'entity-schema' ),
			'Automotive'            => __( 'Automotive', 'entity-schema' ),
			'Food Service'          => __( 'Food Service', 'entity-schema' ),
			'Home Services'         => __( 'Home Services', 'entity-schema' ),
			'Lodging'               => __( 'Lodging', 'entity-schema' ),
			'Health & Beauty'       => __( 'Health & Beauty', 'entity-schema' ),
			'Entertainment'         => __( 'Entertainment', 'entity-schema' ),
			'Sports & Recreation'   => __( 'Sports & Recreation', 'entity-schema' ),
			'Education'             => __( 'Education', 'entity-schema' ),
			'Other'                 => __( 'Other', 'entity-schema' ),
			'Healthcare'            => __( 'Healthcare', 'entity-schema' ),
			'Nonprofit'             => __( 'Nonprofit', 'entity-schema' ),
		);
		return $cache[ $locale ];
	}

	/**
	 * Translated DISPLAY names for currencies, keyed by ISO 4217 code.
	 * currency_codes() stays the language-neutral whitelist.
	 *
	 * @return array<string,string>
	 */
	public static function currency_display_names() {
		static $cache = array();
		$locale       = self::display_label_locale();
		if ( isset( $cache[ $locale ] ) ) {
			return $cache[ $locale ];
		}
		$cache[ $locale ] = array(
			'AED' => __( 'UAE Dirham', 'entity-schema' ),
			'AFN' => __( 'Afghan Afghani', 'entity-schema' ),
			'ALL' => __( 'Albanian Lek', 'entity-schema' ),
			'AMD' => __( 'Armenian Dram', 'entity-schema' ),
			'ANG' => __( 'Netherlands Antillean Guilder', 'entity-schema' ),
			'AOA' => __( 'Angolan Kwanza', 'entity-schema' ),
			'ARS' => __( 'Argentine Peso', 'entity-schema' ),
			'AUD' => __( 'Australian Dollar', 'entity-schema' ),
			'AWG' => __( 'Aruban Florin', 'entity-schema' ),
			'AZN' => __( 'Azerbaijani Manat', 'entity-schema' ),
			'BAM' => __( 'Bosnia-Herzegovina Convertible Mark', 'entity-schema' ),
			'BBD' => __( 'Barbadian Dollar', 'entity-schema' ),
			'BDT' => __( 'Bangladeshi Taka', 'entity-schema' ),
			'BGN' => __( 'Bulgarian Lev', 'entity-schema' ),
			'BHD' => __( 'Bahraini Dinar', 'entity-schema' ),
			'BIF' => __( 'Burundian Franc', 'entity-schema' ),
			'BMD' => __( 'Bermudian Dollar', 'entity-schema' ),
			'BND' => __( 'Brunei Dollar', 'entity-schema' ),
			'BOB' => __( 'Bolivian Boliviano', 'entity-schema' ),
			'BRL' => __( 'Brazilian Real', 'entity-schema' ),
			'BSD' => __( 'Bahamian Dollar', 'entity-schema' ),
			'BTN' => __( 'Bhutanese Ngultrum', 'entity-schema' ),
			'BWP' => __( 'Botswana Pula', 'entity-schema' ),
			'BYN' => __( 'Belarusian Ruble', 'entity-schema' ),
			'BZD' => __( 'Belize Dollar', 'entity-schema' ),
			'CAD' => __( 'Canadian Dollar', 'entity-schema' ),
			'CDF' => __( 'Congolese Franc', 'entity-schema' ),
			'CHF' => __( 'Swiss Franc', 'entity-schema' ),
			'CLP' => __( 'Chilean Peso', 'entity-schema' ),
			'CNY' => __( 'Chinese Yuan', 'entity-schema' ),
			'COP' => __( 'Colombian Peso', 'entity-schema' ),
			'CRC' => __( 'Costa Rican Colon', 'entity-schema' ),
			'CUP' => __( 'Cuban Peso', 'entity-schema' ),
			'CVE' => __( 'Cape Verdean Escudo', 'entity-schema' ),
			'CZK' => __( 'Czech Koruna', 'entity-schema' ),
			'DJF' => __( 'Djiboutian Franc', 'entity-schema' ),
			'DKK' => __( 'Danish Krone', 'entity-schema' ),
			'DOP' => __( 'Dominican Peso', 'entity-schema' ),
			'DZD' => __( 'Algerian Dinar', 'entity-schema' ),
			'EGP' => __( 'Egyptian Pound', 'entity-schema' ),
			'ERN' => __( 'Eritrean Nakfa', 'entity-schema' ),
			'ETB' => __( 'Ethiopian Birr', 'entity-schema' ),
			'EUR' => __( 'Euro', 'entity-schema' ),
			'FJD' => __( 'Fijian Dollar', 'entity-schema' ),
			'FKP' => __( 'Falkland Islands Pound', 'entity-schema' ),
			'GBP' => __( 'Pound Sterling', 'entity-schema' ),
			'GEL' => __( 'Georgian Lari', 'entity-schema' ),
			'GHS' => __( 'Ghanaian Cedi', 'entity-schema' ),
			'GIP' => __( 'Gibraltar Pound', 'entity-schema' ),
			'GMD' => __( 'Gambian Dalasi', 'entity-schema' ),
			'GNF' => __( 'Guinean Franc', 'entity-schema' ),
			'GTQ' => __( 'Guatemalan Quetzal', 'entity-schema' ),
			'GYD' => __( 'Guyanese Dollar', 'entity-schema' ),
			'HKD' => __( 'Hong Kong Dollar', 'entity-schema' ),
			'HNL' => __( 'Honduran Lempira', 'entity-schema' ),
			'HTG' => __( 'Haitian Gourde', 'entity-schema' ),
			'HUF' => __( 'Hungarian Forint', 'entity-schema' ),
			'IDR' => __( 'Indonesian Rupiah', 'entity-schema' ),
			'ILS' => __( 'Israeli New Shekel', 'entity-schema' ),
			'INR' => __( 'Indian Rupee', 'entity-schema' ),
			'IQD' => __( 'Iraqi Dinar', 'entity-schema' ),
			'IRR' => __( 'Iranian Rial', 'entity-schema' ),
			'ISK' => __( 'Icelandic Krona', 'entity-schema' ),
			'JMD' => __( 'Jamaican Dollar', 'entity-schema' ),
			'JOD' => __( 'Jordanian Dinar', 'entity-schema' ),
			'JPY' => __( 'Japanese Yen', 'entity-schema' ),
			'KES' => __( 'Kenyan Shilling', 'entity-schema' ),
			'KGS' => __( 'Kyrgyzstani Som', 'entity-schema' ),
			'KHR' => __( 'Cambodian Riel', 'entity-schema' ),
			'KMF' => __( 'Comorian Franc', 'entity-schema' ),
			'KPW' => __( 'North Korean Won', 'entity-schema' ),
			'KRW' => __( 'South Korean Won', 'entity-schema' ),
			'KWD' => __( 'Kuwaiti Dinar', 'entity-schema' ),
			'KYD' => __( 'Cayman Islands Dollar', 'entity-schema' ),
			'KZT' => __( 'Kazakhstani Tenge', 'entity-schema' ),
			'LAK' => __( 'Lao Kip', 'entity-schema' ),
			'LBP' => __( 'Lebanese Pound', 'entity-schema' ),
			'LKR' => __( 'Sri Lankan Rupee', 'entity-schema' ),
			'LRD' => __( 'Liberian Dollar', 'entity-schema' ),
			'LSL' => __( 'Lesotho Loti', 'entity-schema' ),
			'LYD' => __( 'Libyan Dinar', 'entity-schema' ),
			'MAD' => __( 'Moroccan Dirham', 'entity-schema' ),
			'MDL' => __( 'Moldovan Leu', 'entity-schema' ),
			'MGA' => __( 'Malagasy Ariary', 'entity-schema' ),
			'MKD' => __( 'Macedonian Denar', 'entity-schema' ),
			'MMK' => __( 'Myanmar Kyat', 'entity-schema' ),
			'MNT' => __( 'Mongolian Tugrik', 'entity-schema' ),
			'MOP' => __( 'Macanese Pataca', 'entity-schema' ),
			'MRU' => __( 'Mauritanian Ouguiya', 'entity-schema' ),
			'MUR' => __( 'Mauritian Rupee', 'entity-schema' ),
			'MVR' => __( 'Maldivian Rufiyaa', 'entity-schema' ),
			'MWK' => __( 'Malawian Kwacha', 'entity-schema' ),
			'MXN' => __( 'Mexican Peso', 'entity-schema' ),
			'MYR' => __( 'Malaysian Ringgit', 'entity-schema' ),
			'MZN' => __( 'Mozambican Metical', 'entity-schema' ),
			'NAD' => __( 'Namibian Dollar', 'entity-schema' ),
			'NGN' => __( 'Nigerian Naira', 'entity-schema' ),
			'NIO' => __( 'Nicaraguan Cordoba', 'entity-schema' ),
			'NOK' => __( 'Norwegian Krone', 'entity-schema' ),
			'NPR' => __( 'Nepalese Rupee', 'entity-schema' ),
			'NZD' => __( 'New Zealand Dollar', 'entity-schema' ),
			'OMR' => __( 'Omani Rial', 'entity-schema' ),
			'PAB' => __( 'Panamanian Balboa', 'entity-schema' ),
			'PEN' => __( 'Peruvian Sol', 'entity-schema' ),
			'PGK' => __( 'Papua New Guinean Kina', 'entity-schema' ),
			'PHP' => __( 'Philippine Peso', 'entity-schema' ),
			'PKR' => __( 'Pakistani Rupee', 'entity-schema' ),
			'PLN' => __( 'Polish Zloty', 'entity-schema' ),
			'PYG' => __( 'Paraguayan Guarani', 'entity-schema' ),
			'QAR' => __( 'Qatari Riyal', 'entity-schema' ),
			'RON' => __( 'Romanian Leu', 'entity-schema' ),
			'RSD' => __( 'Serbian Dinar', 'entity-schema' ),
			'RUB' => __( 'Russian Ruble', 'entity-schema' ),
			'RWF' => __( 'Rwandan Franc', 'entity-schema' ),
			'SAR' => __( 'Saudi Riyal', 'entity-schema' ),
			'SBD' => __( 'Solomon Islands Dollar', 'entity-schema' ),
			'SCR' => __( 'Seychellois Rupee', 'entity-schema' ),
			'SDG' => __( 'Sudanese Pound', 'entity-schema' ),
			'SEK' => __( 'Swedish Krona', 'entity-schema' ),
			'SGD' => __( 'Singapore Dollar', 'entity-schema' ),
			'SHP' => __( 'Saint Helena Pound', 'entity-schema' ),
			'SLE' => __( 'Sierra Leonean Leone', 'entity-schema' ),
			'SOS' => __( 'Somali Shilling', 'entity-schema' ),
			'SRD' => __( 'Surinamese Dollar', 'entity-schema' ),
			'SSP' => __( 'South Sudanese Pound', 'entity-schema' ),
			'STN' => __( 'Sao Tome and Principe Dobra', 'entity-schema' ),
			'SVC' => __( 'Salvadoran Colon', 'entity-schema' ),
			'SYP' => __( 'Syrian Pound', 'entity-schema' ),
			'SZL' => __( 'Eswatini Lilangeni', 'entity-schema' ),
			'THB' => __( 'Thai Baht', 'entity-schema' ),
			'TJS' => __( 'Tajikistani Somoni', 'entity-schema' ),
			'TMT' => __( 'Turkmenistan Manat', 'entity-schema' ),
			'TND' => __( 'Tunisian Dinar', 'entity-schema' ),
			'TOP' => __( 'Tongan Paanga', 'entity-schema' ),
			'TRY' => __( 'Turkish Lira', 'entity-schema' ),
			'TTD' => __( 'Trinidad and Tobago Dollar', 'entity-schema' ),
			'TWD' => __( 'New Taiwan Dollar', 'entity-schema' ),
			'TZS' => __( 'Tanzanian Shilling', 'entity-schema' ),
			'UAH' => __( 'Ukrainian Hryvnia', 'entity-schema' ),
			'UGX' => __( 'Ugandan Shilling', 'entity-schema' ),
			'USD' => __( 'US Dollar', 'entity-schema' ),
			'UYU' => __( 'Uruguayan Peso', 'entity-schema' ),
			'UZS' => __( 'Uzbekistani Som', 'entity-schema' ),
			'VES' => __( 'Venezuelan Bolivar', 'entity-schema' ),
			'VND' => __( 'Vietnamese Dong', 'entity-schema' ),
			'VUV' => __( 'Vanuatu Vatu', 'entity-schema' ),
			'WST' => __( 'Samoan Tala', 'entity-schema' ),
			'XAF' => __( 'Central African CFA Franc', 'entity-schema' ),
			'XCD' => __( 'East Caribbean Dollar', 'entity-schema' ),
			'XCG' => __( 'Caribbean Guilder', 'entity-schema' ),
			'XOF' => __( 'West African CFA Franc', 'entity-schema' ),
			'XPF' => __( 'CFP Franc', 'entity-schema' ),
			'YER' => __( 'Yemeni Rial', 'entity-schema' ),
			'ZAR' => __( 'South African Rand', 'entity-schema' ),
			'ZMW' => __( 'Zambian Kwacha', 'entity-schema' ),
			'ZWG' => __( 'Zimbabwe Gold', 'entity-schema' ),
		);
		return $cache[ $locale ];
	}

	/**
	 * Display label for one business type.
	 *
	 * @param string $value    Business type value (the stored key).
	 * @param string $fallback English label from get_business_types(); shown
	 *                         as-is when the type has no translated label.
	 * @return string
	 */
	public static function business_type_label( $value, $fallback = '' ) {
		$labels = self::business_type_display_labels();
		if ( ! isset( $labels[ $value ] ) ) {
			return (string) $fallback;
		}
		// Catalog labels of Pro types end in a display suffix; keep it after
		// the translated name. The free build strips the suffix from label
		// literals, this one included, which leaves it empty there.
		$suffix = '';
		if ( '' !== $suffix && is_string( $fallback ) && substr( $fallback, -strlen( $suffix ) ) === $suffix ) {
			return $labels[ $value ] . $suffix;
		}
		return $labels[ $value ];
	}

	/**
	 * Display label for one business-type group.
	 *
	 * @param string $group Group key from get_business_types().
	 * @return string
	 */
	public static function business_type_group_label( $group ) {
		$labels = self::business_type_group_display_labels();
		return isset( $labels[ $group ] ) ? $labels[ $group ] : (string) $group;
	}

	/**
	 * Display name for one currency.
	 *
	 * @param string $code     ISO 4217 code.
	 * @param string $fallback English name from currency_codes().
	 * @return string
	 */
	public static function currency_name( $code, $fallback = '' ) {
		$names = self::currency_display_names();
		return isset( $names[ $code ] ) ? $names[ $code ] : (string) $fallback;
	}

	/**
	 * Map of business type => specialized template class, derived from the
	 * business-type dropdown optgroups (get_business_types) so routing can never
	 * drift from the options users actually see. Only populated under Pro, where
	 * the specialized optgroups exist.
	 *
	 * @param bool $include_all Forwarded to get_business_types(): true bypasses
	 *                          the plan gate, so callers can tell whether a
	 *                          STORED type is a Pro type while Pro is inactive.
	 * @return array<string,string>
	 */
	public static function get_business_template_map( $include_all = false ) {
		$groups = self::get_business_types( $include_all );
		$map    = array();

		if ( ! empty( $groups['Healthcare'] ) && is_array( $groups['Healthcare'] ) ) {
			foreach ( array_keys( $groups['Healthcare'] ) as $type ) {
				$map[ $type ] = 'Entisc_Healthcare_Template';
			}
		}

		if ( ! empty( $groups['Nonprofit'] ) && is_array( $groups['Nonprofit'] ) ) {
			foreach ( array_keys( $groups['Nonprofit'] ) as $type ) {
				$map[ $type ] = 'Entisc_Nonprofit_Template';
			}
		}

		// Casino lives inside the shared Entertainment optgroup, so map it by name.
		if ( isset( $groups['Entertainment']['Casino'] ) ) {
			$map['Casino'] = 'Entisc_Casino_Template';
		}

		return $map;
	}

	/**
	 * Flat list of every business-type value across all dropdown optgroups.
	 * Used to build the conflict-filter "owned types" set so other SEO plugins'
	 * LocalBusiness/Organization output (any subtype Entity Schema offers) is
	 * recognised and removed.
	 *
	 * @param bool $include_all Forwarded to get_business_types().
	 * @return string[]
	 */
	public static function all_business_type_values( $include_all = false ) {
		$values = array();
		foreach ( self::get_business_types( $include_all ) as $types ) {
			if ( is_array( $types ) ) {
				$values = array_merge( $values, array_keys( $types ) );
			}
		}
		return array_values( array_unique( $values ) );
	}

	/**
	 * Dropdown optgroups whose values are Organization-side types (not
	 * LocalBusiness subtypes): the generic Organization group, online-only
	 * businesses, educational organizations and the Pro Nonprofit group.
	 * Everything else the dropdown offers is a LocalBusiness subtype or a
	 * medical type the Healthcare template emits as a place.
	 *
	 * @return string[] Optgroup labels.
	 */
	private static function organization_side_optgroups() {
		return array( 'Organization', 'Online Business', 'Education', 'Nonprofit' );
	}

	/**
	 * Business-type values that describe a physical business location:
	 * LocalBusiness and every dropdown subtype of it, including the Pro
	 * Healthcare group (the Healthcare template emits those as location
	 * nodes). Organization-side optgroups are excluded. Always the full
	 * catalog regardless of plan, because this feeds the conflict manager's
	 * location-page removal set and another plugin's output can use any
	 * subtype.
	 *
	 * @return string[]
	 */
	public static function location_business_type_values() {
		$values = array( 'LocalBusiness' );
		foreach ( self::get_business_types( true ) as $group => $types ) {
			if ( ! is_array( $types ) || in_array( $group, self::organization_side_optgroups(), true ) ) {
				continue;
			}
			$values = array_merge( $values, array_keys( $types ) );
		}
		return array_values( array_unique( $values ) );
	}

	/**
	 * Number of business types in the catalog, derived so user-facing count
	 * strings can never drift from the real dropdown contents again (shipped
	 * "150+" strings sat next to a 135-type free catalog for two releases).
	 * Gate-aware by default: the free build counts its own catalog (135),
	 * the pro build its superset (161, and growing with catalog additions).
	 *
	 * @param bool $include_all Forwarded to all_business_type_values(); true
	 *                          bypasses the plan gate for the full catalog.
	 * @return int
	 */
	public static function business_type_count( $include_all = false ) {
		return count( self::all_business_type_values( $include_all ) );
	}

	/**
	 * Business-type values of the 'Food Service' dropdown optgroup — the
	 * FoodEstablishment subtypes eligible for food-specific schema properties
	 * (servesCuisine, menu).
	 *
	 * This is the SEMANTIC accessor for the group: consumers (the Universal
	 * template's type-conditional field registry) reference this method, never
	 * the optgroup label, so the label string lives only here and in the
	 * definition directly above. If the group is renamed or emptied this fails
	 * loudly (_doing_it_wrong + empty return -> harness test failure) instead
	 * of silently dropping the fields. include_all bypasses the plan gate so
	 * the set never varies between free and pro builds (same principle as the
	 * custom-type whitelist in Universal validate_settings()).
	 *
	 * @return string[] Food Service business-type values.
	 */
	public static function food_establishment_types() {
		$groups = self::get_business_types( true );
		if ( empty( $groups['Food Service'] ) || ! is_array( $groups['Food Service'] ) ) {
			if ( function_exists( '_doing_it_wrong' ) ) {
				_doing_it_wrong( __METHOD__, "The 'Food Service' business-type optgroup is missing or empty; type-conditional food fields are disabled.", '2.5.1' );
			}
			return array();
		}
		return array_keys( $groups['Food Service'] );
	}

	/**
	 * Lodging business-type values for the type-conditional lodging fields
	 * (checkinTime / checkoutTime / petsAllowed). Derived from the 'Lodging'
	 * optgroup — never a hardcoded list — plus SkiResort, which lives in the
	 * Sports & Recreation group but IS a LodgingBusiness subtype per schema.org
	 * (SkiResort ⊂ Resort ⊂ LodgingBusiness). Same fail-loud drift rules as
	 * food_establishment_types(); include_all bypasses the plan gate so the set
	 * never varies between free and pro builds.
	 *
	 * @return string[] Lodging business-type values.
	 */
	public static function lodging_business_types() {
		$groups = self::get_business_types( true );
		if ( empty( $groups['Lodging'] ) || ! is_array( $groups['Lodging'] ) ) {
			if ( function_exists( '_doing_it_wrong' ) ) {
				_doing_it_wrong( __METHOD__, "The 'Lodging' business-type optgroup is missing or empty; type-conditional lodging fields are disabled.", '2.9.1' );
			}
			return array();
		}
		return array_merge( array_keys( $groups['Lodging'] ), array( 'SkiResort' ) );
	}

	/**
	 * Resolve the template class for a business type. Falls back to the Universal
	 * template for any type not claimed by a specialized template (and for every
	 * type in the free build, where no specialized optgroups exist).
	 *
	 * @param string $business_type Schema.org business type value.
	 * @return string Template class name.
	 */
	public static function template_class_for_business_type( $business_type ) {
		$map = self::get_business_template_map();
		return isset( $map[ $business_type ] ) ? $map[ $business_type ] : 'Entisc_Universal_Template';
	}

	/**
	 * Human-readable specialized-template labels keyed by business type, for the
	 * Universal admin "switch template" confirmation dialog. Derived from the same
	 * map as routing so the dialog and the actual destination always agree.
	 *
	 * @return array<string,string>
	 */
	public static function specialized_template_labels() {
		$class_labels = array();

		$labels = array();
		foreach ( self::get_business_template_map() as $type => $class ) {
			if ( isset( $class_labels[ $class ] ) ) {
				$labels[ $type ] = $class_labels[ $class ];
			}
		}
		return $labels;
	}

	/**
	 * Render business type dropdown.
	 *
	 * @param string $current_value Current business type.
	 * @param string $option_name Option name for form fields.
	 * @param bool   $show_custom Whether to show custom type field.
	 * @param string $custom_value Saved custom business type, echoed back into the
	 *                             custom field so it survives a page reload.
	 */
	public static function business_type_dropdown( $current_value, $option_name, $show_custom = true, $custom_value = '' ) {
		$business_types = self::get_business_types();

		?>
		<div class="entisc-field">
			<label><?php esc_html_e( 'Business Type *', 'entity-schema' ); ?></label>
			<select name="<?php echo esc_attr( $option_name ); ?>[business_type]"
				id="entisc-business-type"
				required>
				<option value=""><?php esc_html_e( '-- Select Business Type --', 'entity-schema' ); ?></option>
				<?php foreach ( $business_types as $group => $types ) : ?>
				<optgroup label="<?php echo esc_attr( self::business_type_group_label( $group ) ); ?>">
					<?php foreach ( $types as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>"
						<?php selected( $current_value, $value ); ?>>
						<?php echo esc_html( self::business_type_label( $value, $label ) ); ?>
					</option>
					<?php endforeach; ?>
				</optgroup>
				<?php endforeach; ?>
			</select>
			<small><?php esc_html_e( 'Select the Schema.org type that best describes your business', 'entity-schema' ); ?></small>
		</div>

		<?php if ( $show_custom ) : ?>
		<div class="entisc-field">
			<label><?php esc_html_e( 'Custom Business Type', 'entity-schema' ); ?></label>
			<input type="text"
				name="<?php echo esc_attr( $option_name ); ?>[custom_business_type]"
				value="<?php echo esc_attr( $custom_value ); ?>"
				placeholder="<?php esc_attr_e( 'e.g., MedicalClinic, ProfessionalService', 'entity-schema' ); ?>"
				id="entisc-custom-business-type">
			<small><?php esc_html_e( 'Optional: Enter a specific Schema.org type not in the list above.', 'entity-schema' ); ?> <a href="https://schema.org/LocalBusiness" target="_blank"><?php esc_html_e( 'See all types', 'entity-schema' ); ?></a></small>
		</div>
		<?php endif; ?>
		<?php
	}
}
