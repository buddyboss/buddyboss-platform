<?php
/**
 * Core component CSS & JS.
 *
 * @package BuddyBoss\Core
 * @since BuddyPress 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Register scripts commonly used by BuddyPress.
 *
 * @since BuddyPress 2.1.0
 */
function bboss_core_register_common_scripts() {
	$min = bboss_core_get_minified_asset_suffix();
	$url = bboss()->plugin_url . 'bboss-core/js/';

	// Set up default scripts to register.
	$scripts = array(
		// Legacy.
		'bp-confirm'          => array(
			'file'         => "{$url}confirm{$min}.js",
			'dependencies' => array( 'jquery' ),
			'footer'       => false,
		),
		'bp-widget-members'   => array(
			'file'         => "{$url}widget-members{$min}.js",
			'dependencies' => array( 'jquery' ),
			'footer'       => false,
		),
		'bp-jquery-query'     => array(
			'file'         => "{$url}jquery-query{$min}.js",
			'dependencies' => array( 'jquery' ),
			'footer'       => false,
		),
		'bp-jquery-cookie'    => array(
			'file'         => "{$url}vendor/jquery-cookie{$min}.js",
			'dependencies' => array( 'jquery' ),
			'footer'       => false,
		),
		'bp-jquery-scroll-to' => array(
			'file'         => "{$url}vendor/jquery-scroll-to{$min}.js",
			'dependencies' => array( 'jquery' ),
			'footer'       => false,
		),

		// Version 2.1.
		'jquery-caret'        => array(
			'file'         => "{$url}vendor/jquery.caret{$min}.js",
			'dependencies' => array( 'jquery' ),
			'footer'       => true,
		),
		'jquery-atwho'        => array(
			'file'         => "{$url}jquery.atwho{$min}.js",
			'dependencies' => array( 'jquery', 'jquery-caret' ),
			'footer'       => true,
		),

		// Version 2.3.
		'bp-plupload'         => array(
			'file'         => "{$url}bboss-plupload{$min}.js",
			'dependencies' => array( 'plupload', 'jquery', 'json2', 'wp-backbone', 'bb-heic-converter' ),
			'footer'       => true,
		),
		'bp-avatar'           => array(
			'file'         => "{$url}avatar{$min}.js",
			'dependencies' => array( 'jcrop' ),
			'footer'       => true,
		),
		'bp-webcam'           => array(
			'file'         => "{$url}webcam{$min}.js",
			'dependencies' => array( 'bp-avatar' ),
			'footer'       => true,
		),

		// Version 2.4.
		'bp-cover-image'      => array(
			'file'         => "{$url}cover-image{$min}.js",
			'dependencies' => array(),
			'footer'       => true,
		),

		// Version 2.7.
		'bp-livestamp'        => array(
			'file'         => "{$url}livestamp{$min}.js",
			'dependencies' => array( 'jquery', 'moment' ),
			'footer'       => true,
		),

		'jquery-mask'         => array(
			'file'         => "{$url}vendor/jquery.mask{$min}.js",
			'dependencies' => array( 'jquery' ),
			'footer'       => true,
		),

		// Cropper.js for image cropping functionality
		'bb-cropper-js'                 => array(
			'file'         => "{$url}vendor/cropper{$min}.js",
			'dependencies' => array( 'jquery' ),
			'footer'       => true,
		),
		'emojione'                      => array(
			'file'         => "{$url}emojione-edited{$min}.js",
			'dependencies' => array(),
			'footer'       => true,
		),
		'emojionearea'                  => array(
			'file'         => "{$url}emojionearea-edited{$min}.js",
			'dependencies' => array( 'emojione' ),
			'footer'       => true,
		),
		'bp-exif'                       => array( 'file' => "{$url}vendor/exif.js" ),
		'bb-heic-converter'             => array(
			'file'         => "{$url}bboss-heic-converter{$min}.js",
			'dependencies' => array( 'jquery' ),
			'footer'       => true,
		),
		'bp-media-dropzone'             => array(
			'file'         => "{$url}vendor/dropzone{$min}.js",
			'dependencies' => array(),
			'footer'       => false,
		),
		'bp-medium-editor'              => array(
			'file'         => "{$url}vendor/medium-editor{$min}.js",
			'dependencies' => array(),
			'footer'       => false,
		),
		'bp-select2'                    => array(
			'file'         => "{$url}vendor/select2.min.js",
			'dependencies' => array(),
			'footer'       => false,
		),
		'isInViewport'                  => array(
			'file'         => "{$url}vendor/isInViewport{$min}.js",
			'dependencies' => array(),
			'footer'       => true,
		),
		'jquery-datetimepicker'         => array(
			'file'         => "{$url}vendor/jquery.datetimepicker.full{$min}.js",
			'dependencies' => array( 'jquery' ),
			'footer'       => true,
		),
		'bb-twemoji'                    => array(
			'file'         => includes_url( "js/twemoji{$min}.js" ),
			'dependencies' => array(),
			'footer'       => false,
		),
		'bb-emoji-loader'               => array(
			'file'         => "{$url}bboss-emoji-loader{$min}.js",
			'dependencies' => array( 'bb-twemoji' ),
			'footer'       => false,
		),
	);

	// Add the "register.js" file if it's a register page and Profile Type field.
	if ( bboss_is_register_page() && bboss_get_xprofile_member_type_field_id() > 0 ) {
		$scripts['bp-register-page'] = array(
			'file'         => "{$url}register{$min}.js",
			'dependencies' => array( 'jquery' ),
			'footer'       => false,
		);
	}

	/**
	 * Filters the BuddyBoss Core javascript files to register.
	 *
	 * Default handles include 'bp-confirm', 'bp-widget-members',
	 * 'bp-jquery-query', 'bp-jquery-cookie', and 'bp-jquery-scroll-to'.
	 *
	 * @since BuddyPress 2.1.0 'jquery-caret', 'jquery-atwho' added.
	 * @since BuddyPress 2.3.0 'bp-plupload', 'bp-avatar', 'bp-webcam' added.
	 * @since BuddyPress 2.4.0 'bp-cover-image' added.
	 * @since BuddyPress 2.7.0 'bp-moment', 'bp-livestamp' added. 'bp-moment-locale' is added conditionally if a moment.js locale file is found.
	 * @since BuddyBoss 2.4.50 Removed 'bp-moment' and used WordPress moment.js.
	 *
	 * @param array $value Array of javascript file information to register.
	 */
	$scripts = apply_filters( 'bp_core_register_common_scripts', $scripts );

	$version = bboss_get_version();
	foreach ( $scripts as $id => $script ) {
		$dependencies = isset( $script['dependencies'] ) ? $script['dependencies'] : array();
		$footer       = isset( $script['footer'] ) ? $script['footer'] : false;
		// Scripts added by another plugin (e.g. BuddyBoss Add-ons) may carry their own version.
		$script_version = isset( $script['version'] ) ? $script['version'] : $version;
		wp_register_script( $id, $script['file'], $dependencies, $script_version, $footer );
	}

	/**
	 * Translation for select2 script text.
	 */
	$bp_select2 = array(
		'i18n' => array(
			'errorLoading'     => esc_js( __( 'The results could not be loaded.', 'buddyboss-community-social-network-groups-forums' ) ),
			'inputTooLong'     => esc_js( __( 'Please delete %% character', 'buddyboss-community-social-network-groups-forums' ) ),
			'inputTooShort'    => esc_js( __( 'Please enter %% or more characters', 'buddyboss-community-social-network-groups-forums' ) ),
			'loadingMore'      => esc_js( __( 'Loading more results…', 'buddyboss-community-social-network-groups-forums' ) ),
			'maximumSelected'  => esc_js( __( 'You can only select %% item', 'buddyboss-community-social-network-groups-forums' ) ),
			'noResults'        => esc_js( __( 'No results found', 'buddyboss-community-social-network-groups-forums' ) ),
			'searching'        => esc_js( __( 'Searching…', 'buddyboss-community-social-network-groups-forums' ) ),
			'removeAllItems'   => esc_js( __( 'Remove all items', 'buddyboss-community-social-network-groups-forums' ) ),
			'msginputTooShort' => esc_js( __( 'Start typing to find members', 'buddyboss-community-social-network-groups-forums' ) ),
		),
	);

	wp_localize_script( 'bp-select2', 'bp_select2', $bp_select2 );

	/**
	 * Filters the browser-side HEIC to JPEG conversion settings.
	 *
	 * @since BuddyBoss 3.8.2
	 *
	 * @param array $settings {
	 *     @type string $library_url heic2any URL, loaded only when a HEIC file is added. Empty disables conversion.
	 *     @type float  $quality     JPEG quality, 0-1.
	 *     @type array  $strings     Messages.
	 * }
	 */
	$bb_heic_converter = apply_filters(
		'bb_heic_converter_settings',
		array(
			'library_url' => add_query_arg( 'ver', $version, "{$url}vendor/heic2any{$min}.js" ),
			'quality'     => 0.9,
			'strings'     => array(
				'convert_error' => __( 'This HEIC image could not be converted. Please upload a JPG or PNG instead.', 'buddyboss-community-social-network-groups-forums' ),
			),
		)
	);

	wp_localize_script( 'bb-heic-converter', 'bbHeicConverter', $bb_heic_converter );

	/**
	 * Translate EmojineArea
	 */
	$bp_emojionearea = array(
		'recent'            => __( 'Recent', 'buddyboss-community-social-network-groups-forums' ),
		'smileys_people'    => __( 'Smileys & People', 'buddyboss-community-social-network-groups-forums' ),
		'animals_nature'    => __( 'Animals & Nature', 'buddyboss-community-social-network-groups-forums' ),
		'food_drink'        => __( 'Food & Drink', 'buddyboss-community-social-network-groups-forums' ),
		'activity'          => __( 'Activity', 'buddyboss-community-social-network-groups-forums' ),
		'travel_places'     => __( 'Travel & Places', 'buddyboss-community-social-network-groups-forums' ),
		'objects'           => __( 'Objects', 'buddyboss-community-social-network-groups-forums' ),
		'symbols'           => __( 'Symbols', 'buddyboss-community-social-network-groups-forums' ),
		'flags'             => __( 'Flags', 'buddyboss-community-social-network-groups-forums' ),
		'tones'             => __( 'Diversity', 'buddyboss-community-social-network-groups-forums' ),
		'searchPlaceholder' => __( 'Search', 'buddyboss-community-social-network-groups-forums' ),
	);

	wp_localize_script( 'emojionearea', 'bp_emojionearea', $bp_emojionearea );

	/**
	 * Translate Dropzone
	 */
	wp_localize_script(
		'bp-media-dropzone',
		'bp_media_dropzone',
		array(
			'dictDefaultMessage'           => __( "Drop files here to upload", 'buddyboss-community-social-network-groups-forums' ),
			'dictFallbackMessage'          => __( "Your browser does not support drag'n'drop file uploads.", 'buddyboss-community-social-network-groups-forums' ),
			'dictFallbackText'             => __( "Please use the fallback form below to upload your files like in the olden days.", 'buddyboss-community-social-network-groups-forums' ),
			'dictFileTooBig'               => __( "Sorry, file size is too big ({{filesize}} MB). Max file size limit: {{maxFilesize}} MB.", 'buddyboss-community-social-network-groups-forums' ),
			'dictInvalidFileType'          => __( "You can't upload files of this type.", 'buddyboss-community-social-network-groups-forums' ),
			'dictResponseError'            => __( "Server responded with {{statusCode}} code.", 'buddyboss-community-social-network-groups-forums' ),
			'dictCancelUpload'             => __( "Cancel upload", 'buddyboss-community-social-network-groups-forums' ),
			'dictUploadCanceled'           => __( "Upload canceled.", 'buddyboss-community-social-network-groups-forums' ),
			'dictCancelUploadConfirmation' => __( "Are you sure you want to cancel this upload?", 'buddyboss-community-social-network-groups-forums' ),
			'dictRemoveFile'               => __( "Remove file", 'buddyboss-community-social-network-groups-forums' ),
			'dictMaxFilesExceeded'         => __( "You cannot upload more than 10 files at a time.", 'buddyboss-community-social-network-groups-forums' ),
		)
	);
}
add_action( 'bp_enqueue_scripts', 'bboss_core_register_common_scripts', 1 );
add_action( 'bp_admin_enqueue_scripts', 'bboss_core_register_common_scripts', 1 );

/**
 * Scripts for the inline popup used by the register, login, moderation, messages and add-on screens.
 *
 * All of them load in the footer: every caller binds on document ready or on a user action.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return array Script definitions keyed by handle.
 */
function bboss_core_get_popup_scripts() {
	$min = bboss_core_get_minified_asset_suffix();
	$url = bboss()->plugin_url . 'bboss-core/js/';

	return array(
		'bb-a11y-dialog'            => array(
			'file'         => "{$url}vendor/a11y-dialog{$min}.js",
			'dependencies' => array(),
			'version'      => '8.1.5',
			'footer'       => true,
		),
		'bb-popup'                  => array(
			'file'         => "{$url}bboss-popup{$min}.js",
			'dependencies' => array( 'jquery', 'bb-a11y-dialog' ),
			'footer'       => true,
		),
		// The handle Magnific Popup used before bboss-popup.js. Kept for code that lists it as a dependency:
		// it now loads bboss-popup-compat.js, which maps $.fn.magnificPopup and $.magnificPopup to bboss-popup.js.
		'bp-nouveau-magnific-popup' => array(
			'file'         => "{$url}bboss-popup-compat{$min}.js",
			'dependencies' => array( 'bb-popup' ),
			'footer'       => true,
		),
	);
}

/**
 * Strings for bboss-popup.js.
 *
 * @since BuddyBoss 3.8.3
 */
function bboss_core_localize_popup_script() {
	wp_localize_script(
		'bb-popup',
		'bbPopupL10n',
		array(
			// Accessible name for a popup whose content has no heading.
			'label' => __( 'Popup', 'buddyboss-community-social-network-groups-forums' ),
			// Title of the close button added to a popup that has none.
			'close' => __( 'Close', 'buddyboss-community-social-network-groups-forums' ),
		)
	);
}

/**
 * Whether the current screen can open a popup from bboss-popup.js.
 *
 * True on the register page, wp-login.php and, with Moderation active, every page (report and
 * block buttons can show anywhere). There bp-nouveau lists bb-popup as a dependency, because
 * buddypress-nouveau.js binds those popups as it loads. The messages script and the add-on scripts
 * that use popups list bb-popup as a dependency, so they load it on their own screens.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return bool
 */
function bboss_core_is_popup_required() {
	$required = (
		bboss_is_register_page() ||
		( isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'] ) ||
		bboss_is_active( 'moderation' )
	);

	/**
	 * Filters whether bboss-popup.js is loaded on the current screen.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param bool $required Whether the screen can open a popup.
	 */
	return (bool) apply_filters( 'bb_core_is_popup_required', $required );
}

/**
 * Whether scripts written for Magnific Popup may be running on the site without asking for it.
 *
 * BuddyBoss Platform Pro releases before bboss-popup.js call $.fn.magnificPopup from screens that
 * never enqueue the "bp-nouveau-magnific-popup" handle. Pro turns this off from the version that
 * uses bboss-popup.js.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return bool
 */
function bboss_core_is_legacy_popup_required() {
	/**
	 * Filters whether the Magnific Popup compatibility script is loaded wherever bboss-popup.js is.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param bool $required True when BuddyBoss Platform Pro is active.
	 */
	return (bool) apply_filters( 'bb_core_is_legacy_popup_required', function_exists( 'bb_platform_pro' ) );
}

/**
 * Point the old handle at the compatibility script when something registered it with the Magnific
 * Popup file Platform no longer ships.
 *
 * Platform registers the handle on bp_enqueue_scripts. Code that ran first and registered it with
 * the old bboss-core/js/vendor/magnific-popup.js URL would otherwise load a missing file.
 *
 * @since BuddyBoss 3.8.3
 */
function bboss_core_release_legacy_popup_handle() {
	$script = wp_scripts()->query( 'bp-nouveau-magnific-popup', 'registered' );
	if ( ! $script || false === strpos( (string) $script->src, 'bboss-core/js/vendor/magnific-popup.js' ) ) {
		return;
	}

	$scripts = bboss_core_get_popup_scripts();

	// The queue keeps the handle, so a script that was enqueued stays enqueued.
	wp_deregister_script( 'bp-nouveau-magnific-popup' );
	foreach ( $scripts as $handle => $data ) {
		if ( 'bp-nouveau-magnific-popup' === $handle || ! wp_script_is( $handle, 'registered' ) ) {
			wp_register_script( $handle, $data['file'], $data['dependencies'], isset( $data['version'] ) ? $data['version'] : bboss_get_version(), $data['footer'] );
		}
	}
}
add_action( 'wp_enqueue_scripts', 'bboss_core_release_legacy_popup_handle', 20 );

/**
 * Script handles of older BuddyBoss Platform Pro releases that call $.fn.magnificPopup without
 * depending on a popup handle.
 *
 * Those scripts relied on the BuddyBoss Theme or on the Pro Zoom integration loading Magnific
 * Popup on every page. Only checked while bboss_core_is_legacy_popup_required() is true.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return string[]
 */
function bboss_core_get_legacy_popup_handles() {
	/**
	 * Filters the script handles that need the Magnific Popup compatibility script when they are enqueued.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param string[] $handles Script handles. Default: the Pro OneSignal web push script.
	 */
	return (array) apply_filters( 'bb_core_legacy_popup_handles', array( 'bb-pro-onesignal-js' ) );
}

/**
 * Load the Magnific Popup compatibility script for older BuddyBoss Platform Pro releases.
 *
 * Loads it next to bboss-popup.js, and on screens where an older Pro script from
 * bboss_core_get_legacy_popup_handles() is enqueued. The compatibility script pulls in bboss-popup.js.
 * Runs just before the footer scripts print, so it also sees scripts enqueued while the page
 * was rendered. ReadyLaunch keeps it: the file is in Platform.
 *
 * @since BuddyBoss 3.8.3
 */
function bboss_core_enqueue_legacy_popup() {
	if ( ! bboss_core_is_legacy_popup_required() ) {
		return;
	}

	$required = wp_script_is( 'bb-popup' );
	if ( ! $required ) {
		foreach ( bboss_core_get_legacy_popup_handles() as $handle ) {
			if ( wp_script_is( $handle ) ) {
				$required = true;
				break;
			}
		}
	}

	if ( $required ) {
		wp_enqueue_script( 'bp-nouveau-magnific-popup' );
	}
}
add_action( 'wp_footer', 'bboss_core_enqueue_legacy_popup', 19 );
add_action( 'login_footer', 'bboss_core_enqueue_legacy_popup', 19 );

/**
 * Register styles commonly used by BuddyPress.
 *
 * @since BuddyPress 2.1.0
 */
function bboss_core_register_common_styles() {
	$min = bboss_core_get_minified_asset_suffix();
	$url = bboss()->plugin_url . 'bboss-core/css/';

	/**
	 * Filters the URL for the Admin Bar stylesheet.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value URL for the Admin Bar stylesheet.
	 */
	$admin_bar_file = apply_filters( 'bp_core_admin_bar_css', "{$url}admin-bar{$min}.css" );

	/**
	 * Filters the BuddyBoss Core stylesheet files to register.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param array $value Array of stylesheet file information to register.
	 */
	$styles = apply_filters(
		'bp_core_register_common_styles',
		array(
			'bp-admin-bar'            => array(
				'file'         => $admin_bar_file,
				'dependencies' => array( 'admin-bar' ),
			),
			'bp-avatar'               => array(
				'file'         => "{$url}avatar{$min}.css",
				'dependencies' => array( 'jcrop' ),
			),
			'emojionearea'            => array(
				'file'         => "{$url}emojionearea-edited{$min}.css",
				'dependencies' => array(),
			),
			'bp-medium-editor'        => array(
				'file'         => "{$url}medium-editor{$min}.css",
				'dependencies' => array(),
			),
			'bp-medium-editor-beagle' => array(
				'file'         => "{$url}medium-editor-beagle{$min}.css",
				'dependencies' => array(),
			),
			'bp-select2'              => array(
				'file'         => "{$url}vendor/select2{$min}.css", // select2.min.css was issuing with rtl.
				'dependencies' => array(),
			),
			'jquery-datetimepicker'   => array(
				'file'         => "{$url}vendor/jquery.datetimepicker{$min}.css",
				'dependencies' => array(),
			),
			'bb-cropper-css'          => array(
				'file'         => "{$url}vendor/cropper{$min}.css",
				'dependencies' => array(),
			),
		)
	);

	foreach ( $styles as $id => $style ) {
		// Styles added by another plugin (e.g. BuddyBoss Add-ons) may carry their own version.
		wp_register_style( $id, $style['file'], $style['dependencies'], isset( $style['version'] ) ? $style['version'] : bboss_get_version() );

		wp_style_add_data( $id, 'rtl', true );
		if ( $min ) {
			wp_style_add_data( $id, 'suffix', $min );
		}
	}
}
add_action( 'bp_enqueue_scripts', 'bboss_core_register_common_styles', 1 );
add_action( 'bp_admin_enqueue_scripts', 'bboss_core_register_common_styles', 1 );

/**
 * Load the JS for "Are you sure?" confirm links.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_core_confirmation_js() {
	if ( is_multisite() && ! bboss_is_root_blog() ) {
		return false;
	}

	wp_enqueue_script( 'bp-confirm' );

	wp_localize_script(
		'bp-confirm',
		'BP_Confirm',
		array(
			'are_you_sure' => __( 'Are you sure?', 'buddyboss-community-social-network-groups-forums' ),
		)
	);

}
add_action( 'bp_enqueue_scripts', 'bboss_core_confirmation_js' );
add_action( 'bp_admin_enqueue_scripts', 'bboss_core_confirmation_js' );

/**
 * Enqueues the css and js required by the Avatar UI.
 *
 * @since BuddyPress 2.3.0
 */
function bboss_core_avatar_scripts() {
	if ( ! bboss_avatar_is_front_edit() ) {
		return false;
	}

	// Enqueue the Attachments scripts for the Avatar UI.
	bboss_attachments_enqueue_scripts( 'BBoss_Attachment_Avatar' );

	// Add Some actions for Theme backcompat.
	add_action( 'bp_after_profile_avatar_upload_content', 'bboss_avatar_template_check' );
	add_action( 'bp_after_group_admin_content', 'bboss_avatar_template_check' );
	add_action( 'bp_after_group_avatar_creation_step', 'bboss_avatar_template_check' );
}
add_action( 'bp_enqueue_scripts', 'bboss_core_avatar_scripts' );

/**
 * Enqueues the css and js required by the Cover Photo UI.
 *
 * @since BuddyPress 2.4.0
 */
function bboss_core_cover_image_scripts() {
	if ( ! bboss_attachments_cover_image_is_edit() ) {
		return false;
	}

	// Enqueue the Attachments scripts for the Cover Photo UI.
	bboss_attachments_enqueue_scripts( 'BBoss_Attachment_Cover_Image' );
}
add_action( 'bp_enqueue_scripts', 'bboss_core_cover_image_scripts' );

/**
 * Enqueues jCrop library and hooks BP's custom cropper JS.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_core_add_jquery_cropper() {
	wp_enqueue_style( 'jcrop' );
	wp_enqueue_script( 'jcrop' );

	// This runs on wp_print_scripts, before the head scripts print, so the inline JS still attaches to the jcrop handle.
	bboss_core_add_cropper_inline_js();
	add_action( 'wp_head', 'bboss_core_add_cropper_inline_css' );
}

/**
 * Attach the inline JS needed for the cropper to the jcrop script, per page.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_core_add_cropper_inline_js() {

	/**
	 * Filters the return value of getimagesize to determine if an image was uploaded.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param array $value Array of data found by getimagesize.
	 */
	$image = apply_filters( 'bp_inline_cropper_image', getimagesize( bboss_core_avatar_upload_path() . bboss()->avatar_admin->image->dir ) );
	if ( empty( $image ) ) {
		return;
	}

	// Get avatar full width and height.
	$full_height = bboss_core_avatar_full_height();
	$full_width  = bboss_core_avatar_full_width();

	// Calculate Aspect Ratio.
	if ( ! empty( $full_height ) && ( $full_width != $full_height ) ) {
		$aspect_ratio = $full_width / $full_height;
	} else {
		$aspect_ratio = 1;
	}

	// Default cropper coordinates.
	// Smaller than full-width: cropper defaults to entire image.
	if ( $image[0] < $full_width ) {
		$crop_left  = 0;
		$crop_right = $image[0];

		// Less than 2x full-width: cropper defaults to full-width.
	} elseif ( $image[0] < ( $full_width * 2 ) ) {
		$padding_w  = round( ( $image[0] - $full_width ) / 2 );
		$crop_left  = $padding_w;
		$crop_right = $image[0] - $padding_w;

		// Larger than 2x full-width: cropper defaults to 1/2 image width.
	} else {
		$crop_left  = round( $image[0] / 4 );
		$crop_right = $image[0] - $crop_left;
	}

	// Smaller than full-height: cropper defaults to entire image.
	if ( $image[1] < $full_height ) {
		$crop_top    = 0;
		$crop_bottom = $image[1];

		// Less than double full-height: cropper defaults to full-height.
	} elseif ( $image[1] < ( $full_height * 2 ) ) {
		$padding_h   = round( ( $image[1] - $full_height ) / 2 );
		$crop_top    = $padding_h;
		$crop_bottom = $image[1] - $padding_h;

		// Larger than 2x full-height: cropper defaults to 1/2 image height.
	} else {
		$crop_top    = round( $image[1] / 4 );
		$crop_bottom = $image[1] - $crop_top;
	}

	$inline_js = sprintf(
		'jQuery(window).load( function(){
			jQuery(\'#avatar-to-crop\').Jcrop({
				onChange: showPreview,
				onSelect: updateCoords,
				aspectRatio: %1$d,
				setSelect: [ %2$d, %3$d, %4$d, %5$d ]
			});
		});

		function updateCoords(c) {
			jQuery(\'#x\').val(c.x);
			jQuery(\'#y\').val(c.y);
			jQuery(\'#w\').val(c.w);
			jQuery(\'#h\').val(c.h);
		}

		function showPreview(coords) {
			if ( parseInt(coords.w) > 0 ) {
				var fw = %6$d;
				var fh = %7$d;
				var rx = fw / coords.w;
				var ry = fh / coords.h;

				jQuery( \'#avatar-crop-preview\' ).css({
					width: Math.round(rx * %8$d) + \'px\',
					height: Math.round(ry * %9$d) + \'px\',
					marginLeft: \'-\' + Math.round(rx * coords.x) + \'px\',
					marginTop: \'-\' + Math.round(ry * coords.y) + \'px\'
				});
			}
		}',
		(int) $aspect_ratio,
		(int) $crop_left,
		(int) $crop_top,
		(int) $crop_right,
		(int) $crop_bottom,
		(int) $full_width,
		(int) $full_height,
		(int) $image[0],
		(int) $image[1]
	);

	wp_add_inline_script( 'jcrop', $inline_js );
}

/**
 * Output the inline CSS for the BP image cropper.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_core_add_cropper_inline_css() {
	// Printed in place on wp_head through the style API (was a raw style tag).
	wp_register_style( 'bb-cropper-inline', false, array(), bboss_get_version() );
	wp_add_inline_style(
		'bb-cropper-inline',
		'.jcrop-holder { float: left; margin: 0 20px 20px 0; text-align: left; } ' .
		'#avatar-crop-pane { width: ' . (int) bboss_core_avatar_full_width() . 'px; height: ' . (int) bboss_core_avatar_full_height() . 'px; overflow: hidden; } ' .
		'#avatar-crop-submit { margin: 20px 0; } ' .
		'.jcrop-holder img, #avatar-crop-pane img, #avatar-upload-form img, #create-group-form img, #group-settings-form img { border: none !important; max-width: none !important; }'
	);
	wp_print_styles( array( 'bb-cropper-inline' ) );
}

/**
 * Define the 'ajaxurl' JS variable, used by themes as an AJAX endpoint.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_core_add_ajax_url_js() {
	$inline_js = "var ajaxurl = '" . esc_url( bboss_core_ajax_url() ) . "';";

	// Printed in place on wp_head: theme scripts read the global before any handle prints.
	wp_print_inline_script_tag( $inline_js );
}
add_action( 'wp_head', 'bboss_core_add_ajax_url_js' );

/**
 * Get the proper value for BP's ajaxurl.
 *
 * Designed to be sensitive to FORCE_SSL_ADMIN and non-standard multisite
 * configurations.
 *
 * @since BuddyPress 1.7.0
 *
 * @return string AJAX endpoint URL.
 */
function bboss_core_ajax_url() {

	/**
	 * Filters the proper value for BuddyPress' ajaxurl.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param string $value Proper ajaxurl value for BuddyPress.
	 */
	return apply_filters( 'bp_core_ajax_url', admin_url( 'admin-ajax.php', is_ssl() ? 'admin' : 'http' ) );
}

/**
 * Get the JavaScript dependencies for buddypress.js.
 *
 * @since BuddyPress 2.0.0
 *
 * @return array The JavaScript dependencies.
 */
function bboss_core_get_js_dependencies() {

	/**
	 * Filters the javascript dependencies for buddypress.js.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param array $value Array of javascript dependencies for buddypress.js.
	 */
	return apply_filters(
		'bp_core_get_js_dependencies',
		array(
			'jquery',
			'bp-confirm',
			'bp-widget-members',
			'bp-jquery-query',
			'bp-jquery-cookie',
			'bp-jquery-scroll-to',
			'wp-util',
			'wp-i18n',
		)
	);
}

/**
 * Add inline css to display the component's single item cover photo.
 *
 * @since BuddyPress 2.4.0
 *
 * @param bool $return True to get the inline css.
 * @return null|array|false The inline css or an associative array containing
 *                          the css rules and the style handle.
 */
function bboss_add_cover_image_inline_css( $return = false ) {
	$bp = bboss();

	// Find the component of the current item.
	if ( bboss_is_user() ) {

		// User is not allowed to upload cover photos
		// no need to carry on.
		if ( bboss_disable_cover_image_uploads() ) {
			return;
		}

		$cover_image_object = array(
			'component' => 'xprofile',
			'object'    => $bp->displayed_user,
		);
	} elseif ( bboss_is_group() ) {

		// Users are not allowed to upload cover photos for their groups
		// no need to carry on.
		if ( bboss_disable_group_cover_image_uploads() ) {
			return;
		}

		$cover_image_object = array(
			'component' => 'groups',
			'object'    => $bp->groups->current_group,
		);
	} else {
		$cover_image_object = apply_filters( 'bp_current_cover_image_object_inline_css', array() );
	}

	// Bail if no component were found.
	if ( empty( $cover_image_object['component'] ) || empty( $cover_image_object['object'] ) || ! bboss_is_active( $cover_image_object['component'], 'cover_image' ) ) {
		return;
	}

	// Get the settings of the cover photo feature for the current component.
	$params = bboss_attachments_get_cover_image_settings( $cover_image_object['component'] );

	// Bail if no params.
	if ( empty( $params ) ) {
		return;
	}

	// Try to call the callback.
	if ( is_callable( $params['callback'] ) ) {

		$object_dir = $cover_image_object['component'];

		if ( 'xprofile' === $object_dir ) {
			$object_dir = 'members';
		}

		$cover_image = bboss_attachments_get_attachment(
			'url',
			array(
				'object_dir' => $object_dir,
				'item_id'    => $cover_image_object['object']->id,
			)
		);

		if ( empty( $cover_image ) ) {
			if ( ! empty( $params['default_cover'] ) ) {
				$cover_image = $params['default_cover'];
			}
		}

		$inline_css = call_user_func_array(
			$params['callback'],
			array(
				array(
					'cover_image' => esc_url_raw( $cover_image ),
					'component'   => sanitize_key( $cover_image_object['component'] ),
					'object_id'   => (int) $cover_image_object['object']->id,
					'width'       => (int) $params['width'],
					'height'      => (int) $params['height'],
				),
			)
		);

		// Finally add the inline css to the handle.
		if ( ! empty( $inline_css ) ) {

			// Used to get the css when Ajax setting the cover photo.
			if ( true === $return ) {
				return array(
					'css_rules' => '<style>' . "\n" . $inline_css . "\n" . '</style>',
					'handle'    => $params['theme_handle'],
				);
			}

			wp_add_inline_style( $params['theme_handle'], $inline_css );
		} else {
			return false;
		}
	}
}
add_action( 'bp_enqueue_scripts', 'bboss_add_cover_image_inline_css', 11 );

/**
 * Enqueues livestamp.js on BuddyPress pages.
 *
 * @since BuddyPress 2.7.0
 */
function bboss_core_add_livestamp() {
	if (
		! bboss_is_buddypress() &&
		( ! function_exists( 'bboss_search_is_search' ) || ! bboss_search_is_search() ) &&
		did_action( 'elementor/theme/before_do_single' )
	) {
		return;
	}

	bboss_core_enqueue_livestamp();
}
add_action( 'bp_enqueue_scripts', 'bboss_core_add_livestamp' );

/**
 * Enqueue and localize livestamp.js script.
 *
 * @since BuddyPress 2.7.0
 */
function bboss_core_enqueue_livestamp() {
	// If bp-livestamp isn't enqueued, do it now.
	if ( wp_script_is( 'bp-livestamp' ) || ! wp_script_is( 'moment', 'registered' ) ) {
		return;
	}

	wp_add_inline_script(
		'moment',
		sprintf(
			"moment.updateLocale( '%s', %s );",
			get_user_locale(),
			wp_json_encode(
				array(
					'relativeTime' => array(
						/* Translators: %s is the relative time (eg: in a few seconds). */
						'future' => __( 'in %s', 'buddyboss-community-social-network-groups-forums' ),
						/* translators: %s: the human time diff. */
						'past'   => __( '%s ago', 'buddyboss-community-social-network-groups-forums' ),
						's'      => __( 'second', 'buddyboss-community-social-network-groups-forums' ),
						/* translators: %d: number of seconds. */
						'ss'     => __( '%d seconds', 'buddyboss-community-social-network-groups-forums' ),
						'm'      => __( 'a minute', 'buddyboss-community-social-network-groups-forums' ),
						/* Translators: %d is the amount of minutes. */
						'mm'     => __( '%d minutes', 'buddyboss-community-social-network-groups-forums' ),
						'h'      => __( 'an hour', 'buddyboss-community-social-network-groups-forums' ),
						/* Translators: %d is the amount of hours. */
						'hh'     => __( '%d hours', 'buddyboss-community-social-network-groups-forums' ),
						'd'      => __( 'a day', 'buddyboss-community-social-network-groups-forums' ),
						/* Translators: %d is the amount of days. */
						'dd'     => __( '%d days', 'buddyboss-community-social-network-groups-forums' ),
						'w'      => __( 'a week', 'buddyboss-community-social-network-groups-forums' ),
						/* Translators: %d is the amount of weeks. */
						'ww'     => __( '%d weeks', 'buddyboss-community-social-network-groups-forums' ),
						'M'      => __( 'a month', 'buddyboss-community-social-network-groups-forums' ),
						/* Translators: %d is the amount of months. */
						'MM'     => __( '%d months', 'buddyboss-community-social-network-groups-forums' ),
						'y'      => __( 'a year', 'buddyboss-community-social-network-groups-forums' ),
						/* Translators: %d is the amount of years. */
						'yy'     => __( '%d years', 'buddyboss-community-social-network-groups-forums' ),
					),
				)
			)
		)
	);

	wp_localize_script(
		'bp-livestamp',
		'bb_livestamp',
		array(
			'year_in_seconds'   => YEAR_IN_SECONDS,
			'day_in_seconds'    => DAY_IN_SECONDS,
			'week_in_seconds'   => WEEK_IN_SECONDS,
			'hour_in_seconds'   => HOUR_IN_SECONDS,
			'minute_in_seconds' => MINUTE_IN_SECONDS,
			'chunks'            => array(
				YEAR_IN_SECONDS,
				YEAR_IN_SECONDS / 6,
				30 * DAY_IN_SECONDS,
				WEEK_IN_SECONDS,
				DAY_IN_SECONDS,
				HOUR_IN_SECONDS,
				MINUTE_IN_SECONDS,
				1,
			),
			'unknown_text'      => apply_filters( 'bp_core_time_since_unknown_text', esc_html__( 'sometime', 'buddyboss-community-social-network-groups-forums' ) ),
			'right_now_text'    => apply_filters( 'bp_core_time_since_right_now_text', esc_html__( 'Just now', 'buddyboss-community-social-network-groups-forums' ) ),
			/* translators: %s: human-readable time span. */
			'ago_text'          => apply_filters( 'bp_core_time_since_ago_text', esc_html__( '%s ago', 'buddyboss-community-social-network-groups-forums' ) ),
			'second_text'       => __( 'a second', 'buddyboss-community-social-network-groups-forums' ),
			'seconds_text'      => __( 'seconds', 'buddyboss-community-social-network-groups-forums' ),
			'minute_text'       => __( 'a minute', 'buddyboss-community-social-network-groups-forums' ),
			'minutes_text'      => __( 'minutes', 'buddyboss-community-social-network-groups-forums' ),
			'hour_text'         => __( 'an hour', 'buddyboss-community-social-network-groups-forums' ),
			'hours_text'        => __( 'hours', 'buddyboss-community-social-network-groups-forums' ),
			'day_text'          => __( 'a day', 'buddyboss-community-social-network-groups-forums' ),
			'days_text'         => __( 'days', 'buddyboss-community-social-network-groups-forums' ),
			'week_text'         => __( 'a week', 'buddyboss-community-social-network-groups-forums' ),
			'weeks_text'        => __( 'weeks', 'buddyboss-community-social-network-groups-forums' ),
			'month_text'        => __( 'a month', 'buddyboss-community-social-network-groups-forums' ),
			'months_text'       => __( 'months', 'buddyboss-community-social-network-groups-forums' ),
			'year_text'         => __( 'a year', 'buddyboss-community-social-network-groups-forums' ),
			'years_text'        => __( 'years', 'buddyboss-community-social-network-groups-forums' ),
		)
	);

	wp_enqueue_script( 'bp-livestamp' );
}

/**
 * Enqueues jquery.mask.js on BuddyPress pages.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_core_add_jquery_mask() {
	if ( ! bboss_is_buddypress() ) {
		return;
	}

	if ( 'profile' != bboss_current_component() || 'edit' != bboss_current_action() ) {
		return;// we need this script only on profile edit screens
	}

	if ( wp_script_is( 'jquery-mask' ) ) {
		return;
	}

	wp_enqueue_script( 'jquery-mask' );

	// Attach the telephone-mask init to the jquery-mask handle it depends on.
	bboss_core_add_jquery_mask_inline_js();
}
add_action( 'bp_enqueue_scripts', 'bboss_core_add_jquery_mask' );

/**
 * Attach the script that adds the input mask to all telephone fields to the jquery-mask handle.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_core_add_jquery_mask_inline_js() {
	$inline_js = <<<'JS'
	jQuery(document).ready(function(){
		jQuery(".field_type_telephone").each(function(){
			var $this = jQuery(this),
				field_id = $this.find('.input_mask_details').data('field_id'),
				pmask = $this.find('.input_mask_details').data('val');

			if ( field_id && pmask ) {
				jQuery( '#' + field_id ).mask( pmask ).bind('keypress', function(e){if(e.which == 13){jQuery(this).blur();} } );
			}
		});
	});
JS;

	wp_add_inline_script( 'jquery-mask', $inline_js );
}

/**
 * Load the JS for register page and populate conditional field
 *
 * @since BuddyBoss 1.1.6
 */
function bboss_core_register_page_js() {

	if ( bboss_is_register_page() && bboss_get_xprofile_member_type_field_id() > 0 ) {
		wp_enqueue_script( 'bp-register-page' );
		wp_enqueue_editor();

		$data = array(
			'ajaxurl'        => bboss_core_ajax_url(),
			'field_id'       => 'field_' . bboss_get_xprofile_member_type_field_id(),
			'nonce'          => wp_create_nonce( 'bp-core-register-page-js' ),
			'mismatch_email' => __( 'Mismatch', 'buddyboss-community-social-network-groups-forums' ),
			'valid_email'    => __( 'Enter valid email', 'buddyboss-community-social-network-groups-forums' ),
			'required_field' => __( 'This is a required field.', 'buddyboss-community-social-network-groups-forums' ),
		);

		wp_localize_script( 'bp-register-page', 'BP_Register', apply_filters( 'bp_core_register_js_settings', $data ) );
	}

}

add_action( 'bp_enqueue_scripts', 'bboss_core_register_page_js' );

function bboss_core_enqueue_isInViewPort() {
	if (
		bboss_is_user_media() ||
		bboss_is_single_album() ||
		bboss_is_media_directory() ||
		bboss_is_activity_component() ||
		bboss_is_group_activity() ||
		bboss_is_group_media() ||
		bboss_is_group_albums() ||
		bboss_is_messages_component() ||
		( function_exists( 'bboss_is_profile_media_support_enabled' ) && bboss_is_profile_media_support_enabled() ) ||
		( function_exists( 'bboss_is_group_media_support_enabled' ) && bboss_is_group_media_support_enabled() ) ||
		( function_exists( 'bboss_is_group_albums_support_enabled' ) && bboss_is_group_albums_support_enabled() ) ||
		( function_exists( 'bboss_is_messages_media_support_enabled' ) && bboss_is_messages_media_support_enabled() )
	) {
		wp_enqueue_script( 'isInViewport' );
	}
}

add_action( 'bp_enqueue_scripts', 'bboss_core_enqueue_isInViewPort', 5 );

/**
 * Load the JS template for link preview.
 *
 * @since BuddyBoss 2.3.60
 */
function bboss_load_link_preview_js_template() {
	bboss_get_template_part( 'common/js-templates/members/bboss-link-preview' );
}

add_action( 'bp_enqueue_scripts', 'bboss_load_link_preview_js_template' );

/**
 * Load the JS to replace emoji with image.
 *
 * @since BuddyBoss 2.4.40
 */
function bboss_load_emoji_detection_script() {
	// Get the current WordPress version.
	$wp_version = get_bloginfo( 'version' );

	// Check if the WordPress version is above 6.0.
	if ( version_compare( $wp_version, '6.0', '>' ) ) {

		// Pinned to the emoji set in WP core's _print_emoji_detection_script(); bump it when core bumps twemoji.
		$emoji_cdn_url = 'https://s.w.org/images/core/emoji/17.0.2/'; // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- WordPress core's own emoji CDN, the same URL _print_emoji_detection_script() uses.

		// Respect core's emoji filters, but ignore the falsey values that "disable emojis" options return to drop the DNS prefetch.
		$emoji_url     = apply_filters( 'emoji_url', $emoji_cdn_url . '72x72/' );
		$emoji_url     = ( ! empty( $emoji_url ) && is_string( $emoji_url ) ) ? $emoji_url : $emoji_cdn_url . '72x72/';
		$emoji_svg_url = apply_filters( 'emoji_svg_url', $emoji_cdn_url . 'svg/' );
		$emoji_svg_url = ( ! empty( $emoji_svg_url ) && is_string( $emoji_svg_url ) ) ? $emoji_svg_url : $emoji_cdn_url . 'svg/';

		$settings = array(
			/**
			 * Filters the URL where emoji png images are hosted.
			 *
			 * Defaults to the value of WordPress core's `emoji_url` filter.
			 *
			 * @since BuddyBoss 2.4.40
			 *
			 * @param string $url The emoji base URL for png images.
			 */
			'baseUrl' => apply_filters( 'bb_emoji_url', $emoji_url ),

			/**
			 * Filters the extension of the emoji png files.
			 *
			 * @since BuddyBoss 2.4.40
			 *
			 * @param string $extension The emoji extension for png files. Default .png.
			 */
			'ext'     => apply_filters( 'bb_emoji_ext', '.png' ),

			/**
			 * Filters the URL where emoji SVG images are hosted.
			 *
			 * Defaults to the value of WordPress core's `emoji_svg_url` filter.
			 *
			 * @since BuddyBoss 2.4.40
			 *
			 * @param string $url The emoji base URL for svg images.
			 */
			'svgUrl'  => apply_filters( 'bb_emoji_svg_url', $emoji_svg_url ),

			/**
			 * Filters the extension of the emoji SVG files.
			 *
			 * @since BuddyBoss 2.4.40
			 *
			 * @param string $extension The emoji extension for svg files. Default .svg.
			 */
			'svgExt'  => apply_filters( 'bb_emoji_svg_ext', '.svg' ),
		);

		// Image emoji support.
		wp_enqueue_script( 'bb-twemoji' );
		wp_localize_script( 'bb-twemoji', 'bbemojiSettings', $settings );
		wp_enqueue_script( 'bb-emoji-loader' );
	}
}

add_action( 'bp_enqueue_scripts', 'bboss_load_emoji_detection_script', 7 );
