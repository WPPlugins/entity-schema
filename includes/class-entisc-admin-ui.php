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
			'Cash'           => 'Cash',
			'Credit Card'    => 'Credit Card',
			'Debit Card'     => 'Debit Card',
			'Check'          => 'Check',
			'Invoice'        => 'Invoice/Net Terms',
			'PayPal'         => 'PayPal',
			'Venmo'          => 'Venmo',
			'Cryptocurrency' => 'Cryptocurrency',
			'Wire Transfer'  => 'Wire Transfer',
			'ACH'            => 'ACH/Direct Deposit',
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
				'GovernmentOrganization' => 'Government Organization',
				'PerformingGroup'        => 'Performing Group (band, theater troupe)',
				'SportsOrganization'     => 'Sports Organization / Team',
			),
			'Online Business'       => array(
				'OnlineBusiness' => 'Online Business (SaaS, telehealth, online media)',
				'OnlineStore'    => 'Online Store / eCommerce',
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
				'Optometric'          => 'Optometry / Eye Care',
				'Otolaryngologic'     => 'ENT / Ear, Nose & Throat',
				'Pediatric'           => 'Pediatric',
				'Physician'           => 'Physician',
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
	 * Map of business type => specialized template class, derived from the
	 * business-type dropdown optgroups (get_business_types) so routing can never
	 * drift from the options users actually see. Only populated under Pro, where
	 * the specialized optgroups exist.
	 *
	 * @return array<string,string>
	 */
	public static function get_business_template_map() {
		$groups = self::get_business_types();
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
				<optgroup label="<?php echo esc_attr( $group ); ?>">
					<?php foreach ( $types as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>"
						<?php selected( $current_value, $value ); ?>>
						<?php echo esc_html( $label ); ?>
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
				placeholder="e.g., MedicalClinic, ProfessionalService"
				id="entisc-custom-business-type">
			<small><?php esc_html_e( 'Optional: Enter a specific Schema.org type not in the list above.', 'entity-schema' ); ?> <a href="https://schema.org/LocalBusiness" target="_blank"><?php esc_html_e( 'See all types', 'entity-schema' ); ?></a></small>
		</div>
		<?php endif; ?>
		<?php
	}
}
