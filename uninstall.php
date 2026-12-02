<?php
/**
 * Removes the plugin settings when the plugin is deleted.
 *
 * @package ESPA_Banner
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Deletes the options of the current site, including the ones of version 0.1.
 */
function espa_banner_delete_site_options() {
	$settings = get_option( 'espa_banner_settings' );

	// Remove the strings registered in WPML String Translation.
	if ( function_exists( 'icl_unregister_string' ) && is_array( $settings ) && ! empty( $settings['banners'] ) && is_array( $settings['banners'] ) ) {
		foreach ( $settings['banners'] as $banner ) {
			if ( is_array( $banner ) && ! empty( $banner['id'] ) && is_string( $banner['id'] ) ) {
				icl_unregister_string( 'Banner for ESPA', 'banner-' . $banner['id'] . '-alt' );
				icl_unregister_string( 'Banner for ESPA', 'banner-' . $banner['id'] . '-url' );
			}
		}
	}

	delete_option( 'espa_banner_settings' );
	delete_option( 'espabanner' );
}

if ( is_multisite() ) {
	$espa_banner_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $espa_banner_site_ids as $espa_banner_site_id ) {
		switch_to_blog( $espa_banner_site_id );
		espa_banner_delete_site_options();
		restore_current_blog();
	}
} else {
	espa_banner_delete_site_options();
}
