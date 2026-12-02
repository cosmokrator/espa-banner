<?php
/**
 * Settings storage, defaults and sanitizing.
 *
 * @package ESPA_Banner
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles the plugin option.
 */
class ESPA_Banner_Settings {

	/**
	 * Option name in the wp_options table.
	 */
	const OPTION = 'espa_banner_settings';

	/**
	 * Settings group used by the Settings API.
	 */
	const GROUP = 'espa_banner';

	/**
	 * When true, sanitize() does not add admin notices (used by the migration).
	 *
	 * @var bool
	 */
	private static $quiet = false;

	/**
	 * Whether sanitize() already added its notices in this request.
	 *
	 * WordPress may run the sanitize callback twice on the first save.
	 *
	 * @var bool
	 */
	private static $notices_added = false;

	/**
	 * How many numbers sanitize() had to move into their allowed range.
	 *
	 * @var int
	 */
	private static $numbers_adjusted = 0;

	/**
	 * Default plugin settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled'          => true,
			'show_on'          => 'all',
			'position'         => 'bottom-right',
			'offset'           => 0,
			'max_width'        => 300,
			'max_width_mobile' => 160,
			'z_index'          => 9990,
			'dismissible'      => true,
			'dismiss_days'     => 0,
			'banners'          => array(),
		);
	}

	/**
	 * Default values for a single banner.
	 *
	 * @return array
	 */
	public static function banner_defaults() {
		return array(
			'id'        => '',
			'image_id'  => 0,
			'alt'       => '',
			'link_type' => 'file',
			'file_id'   => 0,
			'url'       => '',
			'new_tab'   => true,
			'lang'      => '',
		);
	}

	/**
	 * Available positions for the floating banner.
	 *
	 * @return array Position key => label.
	 */
	public static function positions() {
		return array(
			'top-left'      => __( 'Top left', 'banner-for-espa' ),
			'top-center'    => __( 'Top center', 'banner-for-espa' ),
			'top-right'     => __( 'Top right', 'banner-for-espa' ),
			'center-left'   => __( 'Middle left', 'banner-for-espa' ),
			'center-right'  => __( 'Middle right', 'banner-for-espa' ),
			'bottom-left'   => __( 'Bottom left', 'banner-for-espa' ),
			'bottom-center' => __( 'Bottom center', 'banner-for-espa' ),
			'bottom-right'  => __( 'Bottom right', 'banner-for-espa' ),
		);
	}

	/**
	 * Returns the saved settings merged with the defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$saved    = get_option( self::OPTION, array() );
		$settings = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );

		$banners = array();
		foreach ( (array) $settings['banners'] as $banner ) {
			if ( is_array( $banner ) ) {
				$banners[] = wp_parse_args( $banner, self::banner_defaults() );
			}
		}
		$settings['banners'] = $banners;

		return $settings;
	}

	/**
	 * Registers the setting with the Settings API.
	 */
	public static function register() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Sanitizes settings without adding admin notices.
	 *
	 * @param mixed $input Raw settings.
	 * @return array
	 */
	public static function sanitize_quietly( $input ) {
		self::$quiet = true;
		$clean       = self::sanitize( $input );
		self::$quiet = false;

		return $clean;
	}

	/**
	 * Sanitizes the settings submitted from the settings page.
	 *
	 * @param mixed $input Raw settings.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$defaults = self::defaults();

		if ( ! is_array( $input ) ) {
			return $defaults;
		}

		self::$numbers_adjusted = 0;

		$position = isset( $input['position'] ) && is_string( $input['position'] ) ? $input['position'] : '';

		$clean = array(
			'enabled'          => ! empty( $input['enabled'] ),
			'show_on'          => ( isset( $input['show_on'] ) && 'front' === $input['show_on'] ) ? 'front' : 'all',
			'position'         => array_key_exists( $position, self::positions() ) ? $position : $defaults['position'],
			'offset'           => self::int_in_range( $input, 'offset', 0, 200, $defaults['offset'] ),
			'max_width'        => self::int_in_range( $input, 'max_width', 80, 1200, $defaults['max_width'] ),
			'max_width_mobile' => self::int_in_range( $input, 'max_width_mobile', 60, 600, $defaults['max_width_mobile'] ),
			'z_index'          => self::int_in_range( $input, 'z_index', 1, 2147483647, $defaults['z_index'] ),
			'dismissible'      => ! empty( $input['dismissible'] ),
			'dismiss_days'     => self::int_in_range( $input, 'dismiss_days', 0, 365, $defaults['dismiss_days'] ),
			'banners'          => array(),
		);

		$missing_image = 0;
		$missing_alt   = 0;
		$invalid_urls  = 0;

		$banners = isset( $input['banners'] ) && is_array( $input['banners'] ) ? $input['banners'] : array();

		foreach ( $banners as $raw ) {
			if ( ! is_array( $raw ) ) {
				continue;
			}

			$banner = self::sanitize_banner( $raw );

			// A web address was typed but rejected (for example not http or https).
			if ( 'url' === $banner['link_type'] && '' === $banner['url'] && isset( $raw['url'] ) && is_string( $raw['url'] ) && '' !== trim( $raw['url'] ) ) {
				++$invalid_urls;
			}

			$is_empty = ! $banner['image_id'] && '' === $banner['alt'] && ! $banner['file_id'] && '' === $banner['url'];
			if ( $is_empty ) {
				continue;
			}

			if ( ! $banner['image_id'] ) {
				++$missing_image;
			} elseif ( '' === $banner['alt'] && '' === self::attachment_alt( $banner['image_id'] ) ) {
				++$missing_alt;
			}

			$clean['banners'][] = $banner;
		}

		if ( ! self::$quiet && ! self::$notices_added && function_exists( 'add_settings_error' ) ) {
			self::$notices_added = true;

			if ( $missing_image ) {
				add_settings_error(
					self::OPTION,
					'espa_banner_missing_image',
					sprintf(
						/* translators: %d: number of banners. */
						_n( '%d banner has no image and will not be shown.', '%d banners have no image and will not be shown.', $missing_image, 'banner-for-espa' ),
						$missing_image
					),
					'warning'
				);
			}

			if ( $missing_alt ) {
				add_settings_error(
					self::OPTION,
					'espa_banner_missing_alt',
					sprintf(
						/* translators: %d: number of banners. */
						_n( '%d banner has no alternative text. Screen reader users need it to understand the banner.', '%d banners have no alternative text. Screen reader users need it to understand the banners.', $missing_alt, 'banner-for-espa' ),
						$missing_alt
					),
					'warning'
				);
			}

			if ( $invalid_urls ) {
				add_settings_error(
					self::OPTION,
					'espa_banner_invalid_url',
					sprintf(
						/* translators: %d: number of banners. */
						_n( '%d banner has a web address that is not valid and was removed. Use a full address that starts with https:// or http://.', '%d banners have a web address that is not valid and was removed. Use a full address that starts with https:// or http://.', $invalid_urls, 'banner-for-espa' ),
						$invalid_urls
					),
					'error'
				);
			}

			if ( self::$numbers_adjusted ) {
				add_settings_error(
					self::OPTION,
					'espa_banner_numbers_adjusted',
					__( 'Some numbers were outside the allowed range and were changed to the nearest allowed value. Please check the display settings.', 'banner-for-espa' ),
					'warning'
				);
			}
		}

		return $clean;
	}

	/**
	 * Sanitizes a single banner.
	 *
	 * @param array $raw Raw banner values.
	 * @return array
	 */
	public static function sanitize_banner( array $raw ) {
		$banner = self::banner_defaults();

		$id           = isset( $raw['id'] ) && is_string( $raw['id'] ) ? strtolower( $raw['id'] ) : '';
		$banner['id'] = preg_match( '/^[a-z0-9]{6,20}$/', $id ) ? $id : self::new_banner_id();

		$image_id = isset( $raw['image_id'] ) && is_scalar( $raw['image_id'] ) ? absint( $raw['image_id'] ) : 0;
		if ( $image_id && wp_attachment_is_image( $image_id ) ) {
			$banner['image_id'] = $image_id;
		}

		$banner['alt'] = isset( $raw['alt'] ) ? sanitize_text_field( $raw['alt'] ) : '';

		$banner['link_type'] = ( isset( $raw['link_type'] ) && 'url' === $raw['link_type'] ) ? 'url' : 'file';

		$file_id = isset( $raw['file_id'] ) && is_scalar( $raw['file_id'] ) ? absint( $raw['file_id'] ) : 0;
		if ( $file_id && 'attachment' === get_post_type( $file_id ) ) {
			$banner['file_id'] = $file_id;
		}

		$banner['url'] = isset( $raw['url'] ) && is_string( $raw['url'] ) ? esc_url_raw( trim( $raw['url'] ), array( 'http', 'https' ) ) : '';

		$banner['new_tab'] = ! empty( $raw['new_tab'] );

		$banner['lang'] = isset( $raw['lang'] ) && is_string( $raw['lang'] ) ? sanitize_key( $raw['lang'] ) : '';

		return $banner;
	}

	/**
	 * Returns the alternative text saved on an image in the Media Library.
	 *
	 * @param int $image_id Attachment ID.
	 * @return string
	 */
	public static function attachment_alt( $image_id ) {
		return trim( (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) );
	}

	/**
	 * Generates a random banner ID.
	 *
	 * @return string
	 */
	public static function new_banner_id() {
		return strtolower( wp_generate_password( 10, false, false ) );
	}

	/**
	 * Reads an integer from the input and keeps it inside a range.
	 *
	 * @param array  $input   Raw input.
	 * @param string $key     Key to read.
	 * @param int    $min     Minimum value.
	 * @param int    $max     Maximum value.
	 * @param int    $fallback Value used when the key is missing or not numeric.
	 * @return int
	 */
	private static function int_in_range( array $input, $key, $min, $max, $fallback ) {
		if ( ! isset( $input[ $key ] ) || ! is_numeric( $input[ $key ] ) ) {
			return $fallback;
		}

		$value   = (int) $input[ $key ];
		$clamped = max( $min, min( $max, $value ) );
		if ( $clamped !== $value ) {
			++self::$numbers_adjusted;
		}

		return $clamped;
	}
}
