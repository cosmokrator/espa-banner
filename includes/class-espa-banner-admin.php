<?php
/**
 * Settings page (Settings > Banner for ESPA) and plugin list links.
 *
 * @package ESPA_Banner
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin screens.
 */
class ESPA_Banner_Admin {

	/**
	 * Settings page slug.
	 */
	const PAGE = 'banner-for-espa';

	/**
	 * Hook suffix of the settings page.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Hooks the admin screens.
	 */
	public static function init() {
		add_action( 'admin_init', array( 'ESPA_Banner_Settings', 'register' ) );
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( ESPA_BANNER_FILE ), array( __CLASS__, 'action_links' ) );
		add_filter( 'plugin_row_meta', array( __CLASS__, 'row_meta' ), 10, 2 );
		add_action( 'admin_notices', array( __CLASS__, 'legacy_plugin_notice' ) );
	}

	/**
	 * Warns when the old "ESPA Banner" 0.1 plugin is still active next to this one.
	 *
	 * Version 0.1 lived in the espa-banner folder; this plugin replaces it.
	 */
	public static function legacy_plugin_notice() {
		$legacy = 'espa-banner/espa-banner.php';

		if ( ! current_user_can( 'activate_plugins' ) || ! function_exists( 'is_plugin_active' ) || ! is_plugin_active( $legacy ) ) {
			return;
		}

		$data = get_plugin_data( WP_PLUGIN_DIR . '/' . $legacy, false, false );
		if ( empty( $data['Version'] ) || version_compare( $data['Version'], '1.0', '>=' ) ) {
			return;
		}

		printf(
			'<div class="notice notice-warning"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
			esc_html__( 'The old "ESPA Banner" plugin (version 0.1) is still active, so visitors may see two banners. Its settings have been imported into Banner for ESPA. Please deactivate and delete the old plugin.', 'banner-for-espa' ),
			esc_url( admin_url( 'plugins.php' ) ),
			esc_html__( 'Go to Plugins', 'banner-for-espa' )
		);
	}

	/**
	 * Adds Settings > Banner for ESPA.
	 */
	public static function add_page() {
		self::$hook = (string) add_options_page(
			__( 'Banner for ESPA settings', 'banner-for-espa' ),
			__( 'Banner for ESPA', 'banner-for-espa' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * URL of the settings page.
	 *
	 * @return string
	 */
	public static function page_url() {
		return admin_url( 'options-general.php?page=' . self::PAGE );
	}

	/**
	 * Adds a "Settings" link on the Plugins screen.
	 *
	 * @param array $links Action links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			sprintf( '<a href="%s">%s</a>', esc_url( self::page_url() ), esc_html__( 'Settings', 'banner-for-espa' ) )
		);

		return $links;
	}

	/**
	 * Adds a "Donate" link under the plugin description on the Plugins screen.
	 *
	 * @param array  $links Row meta links.
	 * @param string $file  Plugin file.
	 * @return array
	 */
	public static function row_meta( $links, $file ) {
		if ( plugin_basename( ESPA_BANNER_FILE ) === $file ) {
			$links[] = sprintf( '<a href="%s">%s</a>', esc_url( ESPA_BANNER_DONATE_URL ), esc_html__( 'Donate', 'banner-for-espa' ) );
		}

		return $links;
	}

	/**
	 * Loads the settings page assets.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function enqueue_assets( $hook ) {
		if ( self::$hook !== $hook ) {
			return;
		}

		wp_enqueue_media();

		wp_enqueue_style( 'espa-banner-admin', ESPA_BANNER_URL . 'assets/css/admin.css', array(), ESPA_BANNER_VERSION );
		wp_enqueue_script( 'espa-banner-admin', ESPA_BANNER_URL . 'assets/js/admin.js', array( 'wp-a11y' ), ESPA_BANNER_VERSION, true );

		wp_localize_script(
			'espa-banner-admin',
			'espaBannerAdmin',
			array(
				/* translators: %d: banner number. */
				'bannerTitle'     => __( 'Banner %d', 'banner-for-espa' ),
				'selectImage'     => __( 'Select banner image', 'banner-for-espa' ),
				'useImage'        => __( 'Use this image', 'banner-for-espa' ),
				'selectFile'      => __( 'Select file', 'banner-for-espa' ),
				'useFile'         => __( 'Use this file', 'banner-for-espa' ),
				'noFile'          => __( 'No file selected.', 'banner-for-espa' ),
				/* translators: %s: image alternative text or file name. */
				'imagePreviewAlt' => __( 'Preview: %s', 'banner-for-espa' ),
				'imageSelected'   => __( 'Image selected.', 'banner-for-espa' ),
				'imageRemoved'    => __( 'Image removed.', 'banner-for-espa' ),
				/* translators: %s: file name. */
				'fileSelected'    => __( 'File selected: %s', 'banner-for-espa' ),
				'fileRemoved'     => __( 'File removed.', 'banner-for-espa' ),
				/* translators: %d: banner number. */
				'bannerAdded'     => __( 'Banner %d added.', 'banner-for-espa' ),
				'bannerRemoved'   => __( 'Banner removed.', 'banner-for-espa' ),
				/* translators: %d: new position of the banner. */
				'bannerMoved'     => __( 'Banner moved to position %d.', 'banner-for-espa' ),
				'alreadyFirst'    => __( 'This banner is already first.', 'banner-for-espa' ),
				'alreadyLast'     => __( 'This banner is already last.', 'banner-for-espa' ),
			)
		);
	}

	/**
	 * Renders the settings page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = ESPA_Banner_Settings::get();
		$option   = ESPA_Banner_Settings::OPTION;
		?>
		<div class="wrap espa-banner-admin">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<?php self::render_alt_text_notice( $settings['banners'] ); ?>

			<div class="espa-banner-admin__layout">
				<form method="post" action="options.php" class="espa-banner-admin__main" novalidate>
					<?php settings_fields( ESPA_Banner_Settings::GROUP ); ?>

					<h2><?php esc_html_e( 'Banners', 'banner-for-espa' ); ?></h2>
					<p>
						<?php esc_html_e( 'Add the banners required by your ESPA programme. They are shown one under the other, in this order.', 'banner-for-espa' ); ?>
						<?php if ( ESPA_Banner_Multilingual::is_active() ) : ?>
							<?php esc_html_e( 'You can show each banner in all languages or in one language only.', 'banner-for-espa' ); ?>
						<?php endif; ?>
					</p>

					<div id="espa-banner-list" class="espa-banner-admin__banners">
						<?php
						foreach ( $settings['banners'] as $index => $banner ) {
							self::render_banner_fields( (string) $index, $banner, $index + 1 );
						}
						?>
					</div>

					<p>
						<button type="button" class="button button-secondary" id="espa-banner-add">
							<?php esc_html_e( 'Add banner', 'banner-for-espa' ); ?>
						</button>
					</p>

					<template id="espa-banner-template">
						<?php self::render_banner_fields( '__INDEX__', ESPA_Banner_Settings::banner_defaults(), 0 ); ?>
					</template>

					<h2><?php esc_html_e( 'Floating banner', 'banner-for-espa' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Visibility', 'banner-for-espa' ); ?></th>
							<td>
								<label for="espa-banner-enabled">
									<input type="checkbox" id="espa-banner-enabled" name="<?php echo esc_attr( $option ); ?>[enabled]" value="1" <?php checked( $settings['enabled'] ); ?> />
									<?php esc_html_e( 'Show the floating banner on the website', 'banner-for-espa' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Pages', 'banner-for-espa' ); ?></th>
							<td>
								<fieldset>
									<legend class="screen-reader-text"><?php esc_html_e( 'Pages', 'banner-for-espa' ); ?></legend>
									<label for="espa-banner-show-on-all">
										<input type="radio" id="espa-banner-show-on-all" name="<?php echo esc_attr( $option ); ?>[show_on]" value="all" <?php checked( $settings['show_on'], 'all' ); ?> />
										<?php esc_html_e( 'Every page', 'banner-for-espa' ); ?>
									</label><br />
									<label for="espa-banner-show-on-front">
										<input type="radio" id="espa-banner-show-on-front" name="<?php echo esc_attr( $option ); ?>[show_on]" value="front" <?php checked( $settings['show_on'], 'front' ); ?> />
										<?php esc_html_e( 'Home page only', 'banner-for-espa' ); ?>
									</label>
								</fieldset>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="espa-banner-position"><?php esc_html_e( 'Position', 'banner-for-espa' ); ?></label></th>
							<td>
								<select id="espa-banner-position" name="<?php echo esc_attr( $option ); ?>[position]">
									<?php foreach ( ESPA_Banner_Settings::positions() as $value => $label ) : ?>
										<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['position'], $value ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<?php
						self::render_number_row( 'offset', __( 'Distance from the screen edge', 'banner-for-espa' ), $settings['offset'], 0, 200, __( 'In pixels.', 'banner-for-espa' ) );
						self::render_number_row( 'max_width', __( 'Maximum width', 'banner-for-espa' ), $settings['max_width'], 80, 1200, __( 'In pixels. Also used by the [espa_banner] shortcode.', 'banner-for-espa' ) );
						self::render_number_row( 'max_width_mobile', __( 'Maximum width on phones', 'banner-for-espa' ), $settings['max_width_mobile'], 60, 600, __( 'In pixels, for screens up to 600 pixels wide. Keep it small so the banner does not cover the content.', 'banner-for-espa' ) );
						self::render_number_row( 'z_index', __( 'Layer order (z-index)', 'banner-for-espa' ), $settings['z_index'], 1, 2147483647, __( 'Higher numbers are shown on top of other content. The default, 9990, keeps the banner below cookie consent banners such as Complianz. Raise it only if your theme covers the banner.', 'banner-for-espa' ) );
						?>
					</table>

					<h2><?php esc_html_e( 'Closing the banner', 'banner-for-espa' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Close button', 'banner-for-espa' ); ?></th>
							<td>
								<label for="espa-banner-dismissible">
									<input type="checkbox" id="espa-banner-dismissible" name="<?php echo esc_attr( $option ); ?>[dismissible]" value="1" aria-describedby="espa-banner-dismissible-description" <?php checked( $settings['dismissible'] ); ?> />
									<?php esc_html_e( 'Let visitors close the floating banner', 'banner-for-espa' ); ?>
								</label>
								<p class="description" id="espa-banner-dismissible-description">
									<?php esc_html_e( 'Recommended for accessibility: a banner that cannot be closed may cover content. Check your programme\'s publicity rules before turning it off.', 'banner-for-espa' ); ?>
								</p>
							</td>
						</tr>
						<?php
						self::render_number_row( 'dismiss_days', __( 'Keep it closed for', 'banner-for-espa' ), $settings['dismiss_days'], 0, 365, __( 'Days. 0 means until the visitor closes the browser.', 'banner-for-espa' ) );
						?>
					</table>

					<h2><?php esc_html_e( 'Shortcode', 'banner-for-espa' ); ?></h2>
					<p>
						<?php
						printf(
							/* translators: %s: the shortcode. */
							esc_html__( 'To show the banners inside a page, for example on a page that describes the funded project, add the shortcode %s.', 'banner-for-espa' ),
							'<code>[espa_banner]</code>'
						);
						?>
					</p>

					<?php submit_button(); ?>
				</form>

				<aside class="espa-banner-admin__sidebar" aria-labelledby="espa-banner-support-title">
					<div class="espa-banner-admin__card">
						<h2 id="espa-banner-support-title"><?php esc_html_e( 'Support this plugin', 'banner-for-espa' ); ?></h2>
						<p><?php esc_html_e( 'Banner for ESPA is free and open source. If it saves you time, you can buy me a coffee.', 'banner-for-espa' ); ?></p>
						<p>
							<a class="espa-banner-admin__coffee" href="<?php echo esc_url( ESPA_BANNER_DONATE_URL ); ?>" target="_blank" rel="noopener">
								<img src="<?php echo esc_url( ESPA_BANNER_URL . 'assets/images/coffee-cup.svg' ); ?>" alt="" width="24" height="24" />
								<span><?php esc_html_e( 'Buy me a coffee', 'banner-for-espa' ); ?></span>
								<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'banner-for-espa' ); ?></span>
							</a>
						</p>
					</div>
				</aside>
			</div>
		</div>
		<?php
	}

	/**
	 * Warns about banners whose image has no alternative text anywhere.
	 *
	 * Skipped right after saving, because the save already shows the same warning.
	 *
	 * @param array $banners Saved banners.
	 */
	private static function render_alt_text_notice( array $banners ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only flag set by options.php after saving.
		if ( isset( $_GET['settings-updated'] ) ) {
			return;
		}

		$missing = 0;
		foreach ( $banners as $banner ) {
			if ( $banner['image_id'] && '' === $banner['alt'] && '' === ESPA_Banner_Settings::attachment_alt( $banner['image_id'] ) ) {
				++$missing;
			}
		}

		if ( ! $missing ) {
			return;
		}

		printf(
			'<div class="notice notice-warning inline"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: %d: number of banners. */
					_n( '%d banner has no alternative text. Screen reader users need it to understand the banner.', '%d banners have no alternative text. Screen reader users need it to understand the banners.', $missing, 'banner-for-espa' ),
					$missing
				)
			)
		);
	}

	/**
	 * Renders a number field row.
	 *
	 * @param string $key         Setting key.
	 * @param string $label       Field label.
	 * @param int    $value       Current value.
	 * @param int    $min         Minimum value.
	 * @param int    $max         Maximum value.
	 * @param string $description Help text.
	 */
	private static function render_number_row( $key, $label, $value, $min, $max, $description ) {
		$id = 'espa-banner-' . str_replace( '_', '-', $key );
		?>
		<tr>
			<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td>
				<input type="number" class="small-text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( ESPA_Banner_Settings::OPTION . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( (string) $value ); ?>" min="<?php echo esc_attr( (string) $min ); ?>" max="<?php echo esc_attr( (string) $max ); ?>" step="1" aria-describedby="<?php echo esc_attr( $id ); ?>-description" />
				<p class="description" id="<?php echo esc_attr( $id ); ?>-description"><?php echo esc_html( $description ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Renders the fields of one banner.
	 *
	 * @param string $index  Field index (or __INDEX__ for the template).
	 * @param array  $banner Banner settings.
	 * @param int    $number Banner number shown to the user (0 for the template).
	 */
	private static function render_banner_fields( $index, array $banner, $number ) {
		$banner = wp_parse_args( $banner, ESPA_Banner_Settings::banner_defaults() );
		$name   = ESPA_Banner_Settings::OPTION . '[banners][' . $index . ']';
		$id     = 'espa-banner-' . $index;

		$image_html = '';
		if ( $banner['image_id'] ) {
			$preview_alt = '' !== $banner['alt'] ? $banner['alt'] : ESPA_Banner_Settings::attachment_alt( $banner['image_id'] );
			$image_html  = wp_get_attachment_image(
				$banner['image_id'],
				'medium',
				false,
				array(
					/* translators: %s: image alternative text. */
					'alt' => '' !== $preview_alt ? sprintf( __( 'Preview: %s', 'banner-for-espa' ), $preview_alt ) : __( 'Preview of the banner image', 'banner-for-espa' ),
				)
			);
		}

		$file_name = '';
		if ( $banner['file_id'] ) {
			$file      = get_attached_file( $banner['file_id'] );
			$file_name = $file ? wp_basename( $file ) : get_the_title( $banner['file_id'] );
		}

		$languages    = ESPA_Banner_Multilingual::languages();
		$is_file_link = 'url' !== $banner['link_type'];
		/* translators: %d: banner number. */
		$title = sprintf( __( 'Banner %d', 'banner-for-espa' ), $number );
		?>
		<fieldset class="espa-banner-admin__banner" data-index="<?php echo esc_attr( $index ); ?>">
			<legend class="espa-banner-admin__legend" id="<?php echo esc_attr( $id ); ?>-title"><?php echo esc_html( $title ); ?></legend>

			<input type="hidden" name="<?php echo esc_attr( $name ); ?>[id]" value="<?php echo esc_attr( $banner['id'] ); ?>" />

			<div class="espa-banner-admin__row">
				<span class="espa-banner-admin__label" id="<?php echo esc_attr( $id ); ?>-image-label"><?php esc_html_e( 'Image', 'banner-for-espa' ); ?></span>
				<div class="espa-banner-admin__media" role="group" aria-labelledby="<?php echo esc_attr( $id ); ?>-image-label">
					<input type="hidden" class="espa-banner-admin__image-id" name="<?php echo esc_attr( $name ); ?>[image_id]" value="<?php echo esc_attr( (string) $banner['image_id'] ); ?>" />
					<div class="espa-banner-admin__preview"<?php echo $image_html ? '' : ' hidden'; ?>><?php echo $image_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by wp_get_attachment_image(). ?></div>
					<p class="espa-banner-admin__empty"<?php echo $image_html ? ' hidden' : ''; ?>><?php esc_html_e( 'No image selected.', 'banner-for-espa' ); ?></p>
					<button type="button" class="button espa-banner-admin__select-image" aria-describedby="<?php echo esc_attr( $id ); ?>-title"><?php esc_html_e( 'Select image', 'banner-for-espa' ); ?></button>
					<button type="button" class="button-link button-link-delete espa-banner-admin__remove-image"<?php echo $image_html ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove image', 'banner-for-espa' ); ?></button>
				</div>
			</div>

			<div class="espa-banner-admin__row">
				<label class="espa-banner-admin__label" for="<?php echo esc_attr( $id ); ?>-alt"><?php esc_html_e( 'Alternative text', 'banner-for-espa' ); ?></label>
				<div>
					<input type="text" class="large-text espa-banner-admin__alt" id="<?php echo esc_attr( $id ); ?>-alt" name="<?php echo esc_attr( $name ); ?>[alt]" value="<?php echo esc_attr( $banner['alt'] ); ?>" aria-describedby="<?php echo esc_attr( $id ); ?>-alt-description" />
					<p class="description" id="<?php echo esc_attr( $id ); ?>-alt-description">
						<?php esc_html_e( 'Write the text shown in the banner, e.g. the programme, the funds and "Co-financed by Greece and the European Union". Leave empty to use the alternative text of the image in the Media Library.', 'banner-for-espa' ); ?>
					</p>
				</div>
			</div>

			<fieldset class="espa-banner-admin__row espa-banner-admin__link-type">
				<legend class="espa-banner-admin__label"><?php esc_html_e( 'Link', 'banner-for-espa' ); ?></legend>
				<div>
					<label for="<?php echo esc_attr( $id ); ?>-link-file">
						<input type="radio" id="<?php echo esc_attr( $id ); ?>-link-file" name="<?php echo esc_attr( $name ); ?>[link_type]" value="file" <?php checked( $is_file_link ); ?> />
						<?php esc_html_e( 'File from the Media Library', 'banner-for-espa' ); ?>
					</label><br />
					<label for="<?php echo esc_attr( $id ); ?>-link-url">
						<input type="radio" id="<?php echo esc_attr( $id ); ?>-link-url" name="<?php echo esc_attr( $name ); ?>[link_type]" value="url" <?php checked( ! $is_file_link ); ?> />
						<?php esc_html_e( 'Web address (URL)', 'banner-for-espa' ); ?>
					</label>
				</div>
			</fieldset>

			<div class="espa-banner-admin__row espa-banner-admin__file-row"<?php echo $is_file_link ? '' : ' hidden'; ?>>
				<span class="espa-banner-admin__label" id="<?php echo esc_attr( $id ); ?>-file-label"><?php esc_html_e( 'File', 'banner-for-espa' ); ?></span>
				<div class="espa-banner-admin__media" role="group" aria-labelledby="<?php echo esc_attr( $id ); ?>-file-label">
					<input type="hidden" class="espa-banner-admin__file-id" name="<?php echo esc_attr( $name ); ?>[file_id]" value="<?php echo esc_attr( (string) $banner['file_id'] ); ?>" />
					<p class="espa-banner-admin__file-name"><?php echo '' !== $file_name ? esc_html( $file_name ) : esc_html__( 'No file selected.', 'banner-for-espa' ); ?></p>
					<button type="button" class="button espa-banner-admin__select-file" aria-describedby="<?php echo esc_attr( $id ); ?>-title"><?php esc_html_e( 'Select file', 'banner-for-espa' ); ?></button>
					<button type="button" class="button-link button-link-delete espa-banner-admin__remove-file"<?php echo '' !== $file_name ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove file', 'banner-for-espa' ); ?></button>
					<p class="description"><?php esc_html_e( 'Usually the PDF that describes the funded project. Make sure the PDF itself is accessible.', 'banner-for-espa' ); ?></p>
				</div>
			</div>

			<div class="espa-banner-admin__row espa-banner-admin__url-row"<?php echo $is_file_link ? ' hidden' : ''; ?>>
				<label class="espa-banner-admin__label" for="<?php echo esc_attr( $id ); ?>-url"><?php esc_html_e( 'URL', 'banner-for-espa' ); ?></label>
				<div>
					<input type="url" class="large-text" id="<?php echo esc_attr( $id ); ?>-url" name="<?php echo esc_attr( $name ); ?>[url]" value="<?php echo esc_attr( $banner['url'] ); ?>" placeholder="https://" />
				</div>
			</div>

			<div class="espa-banner-admin__row">
				<span class="espa-banner-admin__label" aria-hidden="true"></span>
				<label for="<?php echo esc_attr( $id ); ?>-new-tab">
					<input type="checkbox" id="<?php echo esc_attr( $id ); ?>-new-tab" name="<?php echo esc_attr( $name ); ?>[new_tab]" value="1" <?php checked( $banner['new_tab'] ); ?> />
					<?php esc_html_e( 'Open the link in a new tab', 'banner-for-espa' ); ?>
				</label>
			</div>

			<?php if ( $languages ) : ?>
				<div class="espa-banner-admin__row">
					<label class="espa-banner-admin__label" for="<?php echo esc_attr( $id ); ?>-lang"><?php esc_html_e( 'Language', 'banner-for-espa' ); ?></label>
					<div>
						<select id="<?php echo esc_attr( $id ); ?>-lang" name="<?php echo esc_attr( $name ); ?>[lang]">
							<option value="" <?php selected( $banner['lang'], '' ); ?>><?php esc_html_e( 'All languages', 'banner-for-espa' ); ?></option>
							<?php foreach ( $languages as $code => $language_name ) : ?>
								<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $banner['lang'], $code ); ?>><?php echo esc_html( $language_name ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>
			<?php else : ?>
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>[lang]" value="<?php echo esc_attr( $banner['lang'] ); ?>" />
			<?php endif; ?>

			<div class="espa-banner-admin__actions">
				<button type="button" class="button espa-banner-admin__move-up" aria-describedby="<?php echo esc_attr( $id ); ?>-title"><?php esc_html_e( 'Move up', 'banner-for-espa' ); ?></button>
				<button type="button" class="button espa-banner-admin__move-down" aria-describedby="<?php echo esc_attr( $id ); ?>-title"><?php esc_html_e( 'Move down', 'banner-for-espa' ); ?></button>
				<button type="button" class="button-link button-link-delete espa-banner-admin__remove" aria-describedby="<?php echo esc_attr( $id ); ?>-title"><?php esc_html_e( 'Remove banner', 'banner-for-espa' ); ?></button>
			</div>
		</fieldset>
		<?php
	}
}
