<?php
/**
 * Front-end output: the floating banner and the [espa_banner] shortcode.
 *
 * @package ESPA_Banner
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders the banners on the public site.
 */
class ESPA_Banner_Frontend {

	/**
	 * Breakpoint (px) below which the mobile maximum width applies. Keep in sync with the CSS.
	 */
	const MOBILE_BREAKPOINT = 600;

	/**
	 * Banners visible in the current request (cached).
	 *
	 * @var array|null
	 */
	private static $visible = null;

	/**
	 * Hooks the front-end output.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'wp_footer', array( __CLASS__, 'render_floating' ), 5 );
		add_shortcode( 'espa_banner', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * Registers the front-end stylesheet and script.
	 */
	public static function register_assets() {
		if ( wp_style_is( 'banner-for-espa', 'registered' ) ) {
			return;
		}

		wp_register_style( 'banner-for-espa', ESPA_BANNER_URL . 'assets/css/espa-banner.css', array(), ESPA_BANNER_VERSION );
		wp_register_script(
			'banner-for-espa',
			ESPA_BANNER_URL . 'assets/js/espa-banner.js',
			array(),
			ESPA_BANNER_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Enqueues the assets only on pages that show the floating banner.
	 */
	public static function enqueue_assets() {
		self::register_assets();

		if ( self::should_show_floating() ) {
			wp_enqueue_style( 'banner-for-espa' );
			wp_enqueue_script( 'banner-for-espa' );
		}
	}

	/**
	 * Banners that have an image and match the current language.
	 *
	 * @return array
	 */
	public static function visible_banners() {
		if ( null !== self::$visible ) {
			return self::$visible;
		}

		$settings      = ESPA_Banner_Settings::get();
		self::$visible = array();

		foreach ( $settings['banners'] as $banner ) {
			if ( ! $banner['image_id'] || ! wp_attachment_is_image( $banner['image_id'] ) ) {
				continue;
			}
			if ( ! ESPA_Banner_Multilingual::banner_matches_language( $banner ) ) {
				continue;
			}
			self::$visible[] = $banner;
		}

		return self::$visible;
	}

	/**
	 * Whether the floating banner is shown on the current page.
	 *
	 * @return bool
	 */
	public static function should_show_floating() {
		$settings = ESPA_Banner_Settings::get();

		$show = $settings['enabled']
			&& ! empty( self::visible_banners() )
			&& ( 'all' === $settings['show_on'] || is_front_page() );

		/**
		 * Filters whether the floating ESPA banner is shown on the current page.
		 *
		 * @param bool  $show     Whether to show the banner.
		 * @param array $settings Plugin settings.
		 */
		return (bool) apply_filters( 'espa_banner_show_floating', $show, $settings );
	}

	/**
	 * Prints the floating banner in the footer.
	 */
	public static function render_floating() {
		if ( ! self::should_show_floating() ) {
			return;
		}

		$settings = ESPA_Banner_Settings::get();
		$banners  = self::visible_banners();

		$classes = array(
			'espa-banner',
			'espa-banner--floating',
			'espa-banner--' . $settings['position'],
		);
		if ( $settings['dismissible'] ) {
			$classes[] = 'espa-banner--dismissible';
		}

		$style = sprintf(
			'--espa-banner-offset:%1$dpx;--espa-banner-max-width:%2$dpx;--espa-banner-max-width-mobile:%3$dpx;--espa-banner-count:%4$d;--espa-banner-z-index:%5$d;',
			$settings['offset'],
			$settings['max_width'],
			$settings['max_width_mobile'],
			count( $banners ),
			$settings['z_index']
		);

		// Changing the banners creates a new version, so visitors who closed the old ones see the new ones.
		$version = substr( md5( (string) wp_json_encode( $banners ) ), 0, 12 );

		printf(
			'<aside id="espa-banner" class="%1$s" style="%2$s" aria-label="%3$s" data-espa-version="%4$s" data-espa-dismiss-days="%5$d">',
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( $style ),
			esc_attr__( 'ESPA co-financing', 'banner-for-espa' ),
			esc_attr( $version ),
			(int) $settings['dismiss_days']
		);

		if ( $settings['dismissible'] ) {
			printf(
				'<button type="button" class="espa-banner__close" aria-label="%s"><svg aria-hidden="true" focusable="false" width="15" height="15" viewBox="0 0 16 16"><path class="espa-banner__close-halo" d="M2.5 2.5l11 11M13.5 2.5l-11 11" fill="none" stroke="#fff" stroke-width="4.5" stroke-linecap="round"/><path class="espa-banner__close-mark" d="M2.5 2.5l11 11M13.5 2.5l-11 11" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button>',
				esc_attr__( 'Close the ESPA banner', 'banner-for-espa' )
			);
		}

		echo self::list_markup( $banners, $settings, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in list_markup().

		echo '</aside>';

		if ( $settings['dismissible'] ) {
			// Hides the banner before it is painted when the visitor has closed it. Works with page caching.
			// Each storage is checked on its own; old or expired entries are removed.
			wp_print_inline_script_tag( '(function(){try{var b=document.getElementById("espa-banner"),k="espaBannerDismissed",v=b&&b.getAttribute("data-espa-version"),h=false;[localStorage,sessionStorage].forEach(function(s){var d=JSON.parse(s.getItem(k)||"null");if(!d){return;}if(d.v===v&&(!d.u||d.u>Date.now())){h=true;}else{s.removeItem(k);}});if(b&&h){b.hidden=true;}}catch(e){}})();' );
		}
	}

	/**
	 * Handles the [espa_banner] shortcode: the banners inline in the content.
	 *
	 * @return string
	 */
	public static function shortcode() {
		$banners = self::visible_banners();
		if ( empty( $banners ) ) {
			return '';
		}

		$settings = ESPA_Banner_Settings::get();

		self::register_assets();
		wp_enqueue_style( 'banner-for-espa' );

		return sprintf(
			'<div class="espa-banner espa-banner--inline" style="%1$s">%2$s</div>',
			esc_attr( sprintf( '--espa-banner-max-width:%dpx;', $settings['max_width'] ) ),
			self::list_markup( $banners, $settings, false )
		);
	}

	/**
	 * Builds the list of banners.
	 *
	 * @param array $banners  Banners to show.
	 * @param array $settings Plugin settings.
	 * @param bool  $floating Whether this is the floating banner.
	 * @return string Escaped HTML.
	 */
	private static function list_markup( array $banners, array $settings, $floating ) {
		$html = '<ul class="espa-banner__list" role="list">';

		foreach ( $banners as $banner ) {
			$html .= '<li class="espa-banner__item">' . self::banner_markup( $banner, $settings, $floating ) . '</li>';
		}

		return $html . '</ul>';
	}

	/**
	 * Builds the markup of one banner: the image, linked when a link is set.
	 *
	 * @param array $banner   Banner settings.
	 * @param array $settings Plugin settings.
	 * @param bool  $floating Whether this is the floating banner.
	 * @return string Escaped HTML.
	 */
	private static function banner_markup( array $banner, array $settings, $floating ) {
		$alt = ESPA_Banner_Multilingual::translate( $banner, 'alt' );
		if ( '' === $alt ) {
			$alt = ESPA_Banner_Settings::attachment_alt( $banner['image_id'] );
		}
		if ( '' === $alt ) {
			$alt = __( 'ESPA co-financing banner', 'banner-for-espa' );
		}

		$attributes = array(
			'class' => 'espa-banner__image',
			'alt'   => $alt,
			'sizes' => $floating
				? sprintf( '(max-width: %1$dpx) %2$dpx, %3$dpx', self::MOBILE_BREAKPOINT, $settings['max_width_mobile'], $settings['max_width'] )
				: sprintf( '(max-width: %1$dpx) 100vw, %1$dpx', $settings['max_width'] ),
		);
		if ( $floating ) {
			// The floating banner is visible on load, so do not lazy-load it, but let the page's main image load first.
			$attributes['loading']       = false;
			$attributes['fetchpriority'] = 'auto';
		}

		$image = wp_get_attachment_image( $banner['image_id'], 'full', false, $attributes );

		$link = self::link( $banner );
		if ( ! $link ) {
			return $image;
		}

		$hints = array();
		if ( $link['type'] ) {
			$hints[] = $link['type'];
		}
		if ( $link['size'] ) {
			$hints[] = $link['size'];
		}
		if ( $banner['new_tab'] ) {
			$hints[] = __( 'opens in a new tab', 'banner-for-espa' );
		}

		$hint = '';
		if ( $hints ) {
			$hint = sprintf(
				/* translators: %s: link details, e.g. "PDF, 1.2 MB, opens in a new tab". */
				__( '(%s)', 'banner-for-espa' ),
				implode( _x( ', ', 'separator between link details', 'banner-for-espa' ), $hints )
			);
			$hint = ' <span class="espa-banner__sr">' . esc_html( $hint ) . '</span>';
		}

		$target = $banner['new_tab'] ? ' target="_blank" rel="noopener"' : '';

		return sprintf(
			'<a class="espa-banner__link" href="%1$s"%2$s>%3$s%4$s</a>',
			esc_url( $link['url'] ),
			$target,
			$image,
			$hint
		);
	}

	/**
	 * Resolves the link of a banner.
	 *
	 * @param array $banner Banner settings.
	 * @return array|null URL, file type label and file size, or null when there is no link.
	 */
	private static function link( array $banner ) {
		if ( 'url' === $banner['link_type'] ) {
			$url = ESPA_Banner_Multilingual::translate( $banner, 'url' );
			if ( '' === $url ) {
				return null;
			}

			$type = '';
			if ( preg_match( '/\.pdf$/i', (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) {
				$type = 'PDF';
			}

			return array(
				'url'  => $url,
				'type' => $type,
				'size' => '',
			);
		}

		if ( ! $banner['file_id'] ) {
			return null;
		}

		$url = wp_get_attachment_url( $banner['file_id'] );
		if ( ! $url ) {
			return null;
		}

		$file      = get_attached_file( $banner['file_id'] );
		$extension = pathinfo( (string) wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION );
		$size      = ( $file && file_exists( $file ) ) ? size_format( (int) filesize( $file ), 1 ) : '';

		return array(
			'url'  => $url,
			'type' => $extension ? strtoupper( $extension ) : '',
			'size' => $size ? $size : '',
		);
	}
}
