<?php
/**
 * Plugin Name:       Banner for ESPA
 * Plugin URI:        https://github.com/cosmokrator/espa-banner
 * Description:       Shows the mandatory ESPA / EU co-financing banners on your website, with links to the funded project's files. Accessible (WCAG 2.2 AA) and multilingual (WPML, Polylang).
 * Version:           1.0.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Sotirios Boutris
 * Author URI:        https://profiles.wordpress.org/perfectpixel/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       banner-for-espa
 * Domain Path:       /languages
 *
 * @package ESPA_Banner
 */

defined( 'ABSPATH' ) || exit;

define( 'ESPA_BANNER_VERSION', '1.0.1' );
define( 'ESPA_BANNER_FILE', __FILE__ );
define( 'ESPA_BANNER_DIR', plugin_dir_path( __FILE__ ) );
define( 'ESPA_BANNER_URL', plugin_dir_url( __FILE__ ) );
define( 'ESPA_BANNER_DONATE_URL', 'https://ko-fi.com/i2i6ud3o' );

require_once ESPA_BANNER_DIR . 'includes/class-espa-banner-settings.php';
require_once ESPA_BANNER_DIR . 'includes/class-espa-banner-multilingual.php';
require_once ESPA_BANNER_DIR . 'includes/class-espa-banner-migration.php';
require_once ESPA_BANNER_DIR . 'includes/class-espa-banner-frontend.php';

/**
 * Loads the bundled translations.
 *
 * Translations from translate.wordpress.org (in wp-content/languages/plugins)
 * take priority; the bundled files cover sites that install the plugin from GitHub.
 */
function espa_banner_load_textdomain() {
	// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Bundled translations are needed for installs outside WordPress.org.
	load_plugin_textdomain( 'banner-for-espa', false, dirname( plugin_basename( ESPA_BANNER_FILE ) ) . '/languages' );
}
add_action( 'init', 'espa_banner_load_textdomain', 1 );

add_action( 'init', array( 'ESPA_Banner_Migration', 'maybe_migrate' ), 5 );

ESPA_Banner_Multilingual::init();
ESPA_Banner_Frontend::init();

if ( is_admin() ) {
	require_once ESPA_BANNER_DIR . 'includes/class-espa-banner-admin.php';
	ESPA_Banner_Admin::init();
}
