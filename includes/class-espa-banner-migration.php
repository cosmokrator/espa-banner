<?php
/**
 * Imports the settings of version 0.1 (Redux based).
 *
 * @package ESPA_Banner
 */

defined( 'ABSPATH' ) || exit;

/**
 * One-time migration from the old "espabanner" Redux option.
 */
class ESPA_Banner_Migration {

	/**
	 * Option used by version 0.1.
	 */
	const LEGACY_OPTION = 'espabanner';

	/**
	 * Old position keys mapped to the new ones.
	 *
	 * @var array
	 */
	private static $position_map = array(
		'left-top'      => 'top-left',
		'left-center'   => 'center-left',
		'left-bottom'   => 'bottom-left',
		'center-top'    => 'top-center',
		'center-bottom' => 'bottom-center',
		'right-top'     => 'top-right',
		'right-center'  => 'center-right',
		'right-bottom'  => 'bottom-right',
	);

	/**
	 * Imports the old settings if the new option does not exist yet.
	 *
	 * Runs on init so that sites updated without visiting the admin keep their banner.
	 */
	public static function maybe_migrate() {
		if ( false !== get_option( ESPA_Banner_Settings::OPTION, false ) ) {
			return;
		}

		$legacy = get_option( self::LEGACY_OPTION, false );
		if ( ! is_array( $legacy ) ) {
			return;
		}

		$settings = ESPA_Banner_Settings::defaults();

		if ( isset( $legacy['position'] ) && isset( self::$position_map[ $legacy['position'] ] ) ) {
			$settings['position'] = self::$position_map[ $legacy['position'] ];
		}

		$banner = ESPA_Banner_Settings::banner_defaults();

		// Image: Redux stores an array with "id" and "url".
		if ( isset( $legacy['espaimage'] ) && is_array( $legacy['espaimage'] ) ) {
			$image    = $legacy['espaimage'];
			$image_id = isset( $image['id'] ) ? absint( $image['id'] ) : 0;
			if ( ! $image_id && ! empty( $image['url'] ) ) {
				$image_id = self::find_attachment( $image['url'] );
			}
			$banner['image_id'] = $image_id;
			if ( $image_id ) {
				$banner['alt'] = ESPA_Banner_Settings::attachment_alt( $image_id );
			}
		}

		// Link: a free-text URL. Use the Media Library file when the URL points to one.
		if ( ! empty( $legacy['espapdf'] ) && is_string( $legacy['espapdf'] ) ) {
			$url     = trim( $legacy['espapdf'] );
			$file_id = self::find_attachment( $url );
			if ( $file_id ) {
				$banner['link_type'] = 'file';
				$banner['file_id']   = $file_id;
			} else {
				$banner['link_type'] = 'url';
				$banner['url']       = $url;
			}
		}

		if ( $banner['image_id'] || $banner['file_id'] || '' !== $banner['url'] ) {
			$settings['banners'][] = $banner;
		}

		// The old option stays in place until uninstall, so a rollback to 0.1 still works.
		add_option( ESPA_Banner_Settings::OPTION, ESPA_Banner_Settings::sanitize_quietly( $settings ) );
	}

	/**
	 * Finds the Media Library item of an uploads URL.
	 *
	 * Also works with relative URLs and with URLs saved before the site moved to another domain.
	 *
	 * @param string $url File URL.
	 * @return int Attachment ID, or 0.
	 */
	private static function find_attachment( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return 0;
		}

		$id = attachment_url_to_postid( $url );
		if ( $id ) {
			return $id;
		}

		// Compare the part of the path after the uploads folder with the stored file path.
		$uploads_path = (string) wp_parse_url( wp_get_upload_dir()['baseurl'], PHP_URL_PATH );
		$url_path     = (string) wp_parse_url( $url, PHP_URL_PATH );
		if ( '' === $uploads_path || 0 !== strpos( $url_path, trailingslashit( $uploads_path ) ) ) {
			return 0;
		}

		$relative = ltrim( substr( $url_path, strlen( trailingslashit( $uploads_path ) ) ), '/' );
		$matches  = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_wp_attached_file', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Runs once, during the migration.
				'meta_value'     => rawurldecode( $relative ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Runs once, during the migration.
			)
		);

		return $matches ? (int) $matches[0] : 0;
	}
}
