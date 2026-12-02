<?php
/**
 * WPML and Polylang integration.
 *
 * Each banner can be limited to one language, and its alternative text and
 * custom URL are registered as translatable strings.
 *
 * @package ESPA_Banner
 */

defined( 'ABSPATH' ) || exit;

/**
 * Small adapter around WPML and Polylang.
 */
class ESPA_Banner_Multilingual {

	/**
	 * String group / context shown in WPML String Translation and Polylang.
	 */
	const CONTEXT = 'Banner for ESPA';

	/**
	 * Hooks the string registration.
	 */
	public static function init() {
		// WPML keeps registered strings in its database, so register them when the settings change.
		add_action( 'add_option_' . ESPA_Banner_Settings::OPTION, array( __CLASS__, 'on_option_added' ), 10, 2 );
		add_action( 'update_option_' . ESPA_Banner_Settings::OPTION, array( __CLASS__, 'on_option_updated' ), 10, 2 );

		// Polylang needs the strings registered on every admin request.
		add_action( 'init', array( __CLASS__, 'register_polylang_strings' ), 20 );
	}

	/**
	 * Whether Polylang is active.
	 *
	 * @return bool
	 */
	public static function is_polylang() {
		return function_exists( 'pll_languages_list' ) && function_exists( 'pll_current_language' );
	}

	/**
	 * Whether WPML is active.
	 *
	 * @return bool
	 */
	public static function is_wpml() {
		return defined( 'ICL_SITEPRESS_VERSION' ) && ! self::is_polylang();
	}

	/**
	 * Whether a supported multilingual plugin is active.
	 *
	 * @return bool
	 */
	public static function is_active() {
		return self::is_polylang() || self::is_wpml();
	}

	/**
	 * Returns the site languages.
	 *
	 * @return array Language code => language name.
	 */
	public static function languages() {
		$languages = array();

		if ( self::is_polylang() ) {
			$list = pll_languages_list( array( 'fields' => '' ) );
			foreach ( (array) $list as $language ) {
				if ( is_object( $language ) && isset( $language->slug, $language->name ) ) {
					$languages[ $language->slug ] = $language->name;
				}
			}
		} elseif ( self::is_wpml() ) {
			$list = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML hook.
			foreach ( (array) $list as $code => $language ) {
				if ( ! is_array( $language ) ) {
					continue;
				}
				$name = '';
				if ( ! empty( $language['native_name'] ) ) {
					$name = $language['native_name'];
				} elseif ( ! empty( $language['translated_name'] ) ) {
					$name = $language['translated_name'];
				}
				$languages[ (string) $code ] = '' !== $name ? $name : (string) $code;
			}
		}

		return $languages;
	}

	/**
	 * Returns the language of the current request, or an empty string.
	 *
	 * @return string
	 */
	public static function current_language() {
		$language = '';

		if ( self::is_polylang() ) {
			$language = pll_current_language( 'slug' );
		} elseif ( self::is_wpml() ) {
			$language = apply_filters( 'wpml_current_language', null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML hook.
		}

		return is_string( $language ) ? $language : '';
	}

	/**
	 * Whether a banner should be shown in the current language.
	 *
	 * @param array $banner Banner settings.
	 * @return bool
	 */
	public static function banner_matches_language( array $banner ) {
		if ( '' === $banner['lang'] || ! self::is_active() ) {
			return true;
		}

		$current = self::current_language();

		// When the language is unknown (for example "All languages" in the admin), show everything.
		return '' === $current || 'all' === $current || $current === $banner['lang'];
	}

	/**
	 * Returns the translated value of a banner field.
	 *
	 * @param array  $banner Banner settings.
	 * @param string $field  Field name (alt or url).
	 * @return string
	 */
	public static function translate( array $banner, $field ) {
		$value = isset( $banner[ $field ] ) ? (string) $banner[ $field ] : '';

		if ( '' === $value ) {
			return $value;
		}

		if ( self::is_polylang() && function_exists( 'pll__' ) ) {
			return pll__( $value );
		}

		if ( self::is_wpml() ) {
			return (string) apply_filters( 'wpml_translate_single_string', $value, self::CONTEXT, self::string_name( $banner, $field ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML hook.
		}

		return $value;
	}

	/**
	 * Registers the banner strings with WPML after the option is created.
	 *
	 * @param string $option Option name.
	 * @param mixed  $value  New value.
	 */
	public static function on_option_added( $option, $value ) {
		self::register_wpml_strings( $value );
	}

	/**
	 * Registers the banner strings with WPML after the option is updated.
	 *
	 * @param mixed $old_value Previous value.
	 * @param mixed $value     New value.
	 */
	public static function on_option_updated( $old_value, $value ) {
		self::register_wpml_strings( $value );
	}

	/**
	 * Registers translatable strings with WPML String Translation.
	 *
	 * @param mixed $settings Plugin settings.
	 */
	public static function register_wpml_strings( $settings ) {
		if ( ! self::is_wpml() ) {
			return;
		}

		foreach ( self::translatable_strings( $settings ) as $name => $value ) {
			do_action( 'wpml_register_single_string', self::CONTEXT, $name, $value ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML hook.
		}
	}

	/**
	 * Registers translatable strings with Polylang (admin only).
	 */
	public static function register_polylang_strings() {
		if ( ! is_admin() || ! self::is_polylang() || ! function_exists( 'pll_register_string' ) ) {
			return;
		}

		foreach ( self::translatable_strings( ESPA_Banner_Settings::get() ) as $name => $value ) {
			pll_register_string( $name, $value, self::CONTEXT );
		}
	}

	/**
	 * Collects the strings that can be translated.
	 *
	 * @param mixed $settings Plugin settings.
	 * @return array String name => value.
	 */
	private static function translatable_strings( $settings ) {
		$strings = array();

		if ( ! is_array( $settings ) || empty( $settings['banners'] ) || ! is_array( $settings['banners'] ) ) {
			return $strings;
		}

		foreach ( $settings['banners'] as $banner ) {
			if ( ! is_array( $banner ) || empty( $banner['id'] ) ) {
				continue;
			}

			if ( ! empty( $banner['alt'] ) ) {
				$strings[ self::string_name( $banner, 'alt' ) ] = $banner['alt'];
			}

			if ( ! empty( $banner['url'] ) && isset( $banner['link_type'] ) && 'url' === $banner['link_type'] ) {
				$strings[ self::string_name( $banner, 'url' ) ] = $banner['url'];
			}
		}

		return $strings;
	}

	/**
	 * Builds the string name used by WPML and Polylang.
	 *
	 * @param array  $banner Banner settings.
	 * @param string $field  Field name.
	 * @return string
	 */
	private static function string_name( array $banner, $field ) {
		return sprintf( 'banner-%s-%s', $banner['id'], $field );
	}
}
