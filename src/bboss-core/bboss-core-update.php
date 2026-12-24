<?php
/**
 * BuddyPress Updater.
 *
 * @package BuddyBoss\Updater
 * @since BuddyPress 1.6.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Is this a fresh installation of BuddyPress?
 *
 * If there is no raw DB version, we infer that this is the first installation.
 *
 * @return bool True if this is a fresh BP install, otherwise false.
 * @since BuddyPress 1.7.0
 */
function bboss_is_install() {
	return ! bboss_get_db_version_raw();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_install' ) && ! function_exists( 'bp_is_install' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_install()}.
	 *
	 * @deprecated Use bboss_is_install() instead.
	 */
	function bp_is_install() {
		return bboss_is_install();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is this a BuddyPress update?
 *
 * Determined by comparing the registered BuddyPress version to the version
 * number stored in the database. If the registered version is greater, it's
 * an update.
 *
 * @return bool True if update, otherwise false.
 * @since BuddyPress 1.6.0
 */
function bboss_is_update() {

	// Get current DB version.
	$current_db = (int) bboss_get_option( '_bp_db_version' );
	// Get the raw database version.
	$current_live = (int) bboss_get_db_version();

	// Plugin version history.
	bboss_version_bump();
	$bb_plugin_version_history = (array) bboss_get_option( 'bb_plugin_version_history', array() );
	$initial_version_data      = ! empty( $bb_plugin_version_history ) ? end( $bb_plugin_version_history ) : array();
	$bb_version_exists         = ! empty( $initial_version_data ) && ! empty( $initial_version_data['version'] ) && (string) BBOSS_PLATFORM_VERSION === (string) $initial_version_data['version'];
	if ( ! $bb_version_exists || $current_live !== $current_db ) {
		$current_date                = new DateTime( 'now', new DateTimeZone( 'UTC' ) );
		$bb_latest_plugin_version    = array(
			'db_version' => $current_live,
			'date'       => $current_date->format( 'Y-m-d H:i:s' ),
			'version'    => BBOSS_PLATFORM_VERSION,
		);
		$bb_plugin_version_history[] = $bb_latest_plugin_version;
		bboss_update_option( 'bb_plugin_version_history', array_filter( $bb_plugin_version_history ) );
	}

	$is_update = false;
	if ( $current_live !== $current_db ) {
		$is_update = true;
	}

	// Return the product of version comparison.
	return $is_update;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_update' ) && ! function_exists( 'bp_is_update' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_update()}.
	 *
	 * @deprecated Use bboss_is_update() instead.
	 */
	function bp_is_update() {
		return bboss_is_update();
	}
}
// @bbwt-com-end compat-layer


/**
 * Determine whether BuddyPress is in the process of being activated.
 *
 * @param string $basename BuddyPress basename.
 *
 * @return bool True if activating BuddyPress, false if not.
 * @since BuddyPress 1.6.0
 */
function bboss_is_activation( $basename = '' ) {
	$bp     = bboss();
	$action = false;

	if ( ! empty( $_REQUEST['action'] ) && ( '-1' != $_REQUEST['action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check; WordPress core verifies the nonce for the plugin action.
		$action = sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check; WordPress core verifies the nonce for the plugin action.
	} elseif ( ! empty( $_REQUEST['action2'] ) && ( '-1' != $_REQUEST['action2'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check; WordPress core verifies the nonce for the plugin action.
		$action = sanitize_text_field( wp_unslash( $_REQUEST['action2'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check; WordPress core verifies the nonce for the plugin action.
	}

	// Bail if not activating.
	if ( empty( $action ) || ! in_array( $action, array( 'activate', 'activate-selected' ) ) ) {
		return false;
	}

	// The plugin(s) being activated.
	if ( 'activate' === $action ) {
		$plugins = isset( $_GET['plugin'] ) ? array( sanitize_text_field( wp_unslash( $_GET['plugin'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check; WordPress core verifies the nonce for the plugin action.
	} else {
		$plugins = isset( $_POST['checked'] ) ? array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['checked'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only check; WordPress core verifies the nonce for the plugin action.
	}

	// Set basename if empty.
	if ( empty( $basename ) && ! empty( $bp->basename ) ) {
		$basename = $bp->basename;
	}

	// Bail if no basename.
	if ( empty( $basename ) ) {
		return false;
	}

	// Is BuddyPress being activated?
	return in_array( $basename, $plugins );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_activation' ) && ! function_exists( 'bp_is_activation' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_activation()}.
	 *
	 * @deprecated Use bboss_is_activation() instead.
	 */
	function bp_is_activation( $basename = '' ) {
		return bboss_is_activation( $basename );
	}
}
// @bbwt-com-end compat-layer


/**
 * Determine whether BuddyPress is in the process of being deactivated.
 *
 * @param string $basename BuddyPress basename.
 *
 * @return bool True if deactivating BuddyPress, false if not.
 * @since BuddyPress 1.6.0
 */
function bboss_is_deactivation( $basename = '' ) {
	$bp     = bboss();
	$action = false;

	if ( ! empty( $_REQUEST['action'] ) && ( '-1' != $_REQUEST['action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check; WordPress core verifies the nonce for the plugin action.
		$action = sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check; WordPress core verifies the nonce for the plugin action.
	} elseif ( ! empty( $_REQUEST['action2'] ) && ( '-1' != $_REQUEST['action2'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check; WordPress core verifies the nonce for the plugin action.
		$action = sanitize_text_field( wp_unslash( $_REQUEST['action2'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check; WordPress core verifies the nonce for the plugin action.
	}

	// Bail if not deactivating.
	if ( empty( $action ) || ! in_array( $action, array( 'deactivate', 'deactivate-selected' ) ) ) {
		return false;
	}

	// The plugin(s) being deactivated.
	if ( 'deactivate' == $action ) {
		$plugins = isset( $_GET['plugin'] ) ? array( sanitize_text_field( wp_unslash( $_GET['plugin'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check; WordPress core verifies the nonce for the plugin action.
	} else {
		$plugins = isset( $_POST['checked'] ) ? array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['checked'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only check; WordPress core verifies the nonce for the plugin action.
	}

	// Set basename if empty.
	if ( empty( $basename ) && ! empty( $bp->basename ) ) {
		$basename = $bp->basename;
	}

	// Bail if no basename.
	if ( empty( $basename ) ) {
		return false;
	}

	// Is bbPress being deactivated?
	return in_array( $basename, $plugins );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_deactivation' ) && ! function_exists( 'bp_is_deactivation' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_deactivation()}.
	 *
	 * @deprecated Use bboss_is_deactivation() instead.
	 */
	function bp_is_deactivation( $basename = '' ) {
		return bboss_is_deactivation( $basename );
	}
}
// @bbwt-com-end compat-layer


/**
 * Update the BP version stored in the database to the current version.
 *
 * @since BuddyPress 1.6.0
 */
function bboss_version_bump() {
	bboss_update_option( '_bp_db_version', bboss_get_db_version() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_version_bump' ) && ! function_exists( 'bp_version_bump' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_version_bump()}.
	 *
	 * @deprecated Use bboss_version_bump() instead.
	 */
	function bp_version_bump() {
		return bboss_version_bump();
	}
}
// @bbwt-com-end compat-layer


/**
 * Set up the BuddyPress updater.
 *
 * @since BuddyPress 1.6.0
 * @since BuddyBoss 3.8.3 A DB version change is no longer run inside the request of a user who
 *                              can't manage the site (for example a member's `admin-ajax.php` call).
 *                              That request starts a separate background request that runs it, and
 *                              returns without waiting. The DB version is not bumped there, so the
 *                              update still runs if that request is blocked, on the next request of a
 *                              user who can manage the site.
 */
function bboss_setup_updater() {

	if ( bboss_is_db_update_pending() && ! bboss_can_run_db_update_in_request() ) {
		bboss_dispatch_db_update_request();
		return;
	}

	// Are we running an outdated version of BuddyPress?
	if ( ! bboss_is_update() ) {
		return;
	}

	bboss_version_updater();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_setup_updater' ) && ! function_exists( 'bp_setup_updater' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_setup_updater()}.
	 *
	 * @deprecated Use bboss_setup_updater() instead.
	 */
	function bp_setup_updater() {
		return bboss_setup_updater();
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether the DB version stored for the site differs from the DB version of the code.
 *
 * Unlike `bboss_is_update()`, this does not bump the stored version.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return bool
 */
function bboss_is_db_update_pending() {
	return (int) bboss_get_option( '_bp_db_version' ) !== (int) bboss_get_db_version();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_db_update_pending' ) && ! function_exists( 'bb_is_db_update_pending' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_db_update_pending()}.
	 *
	 * @deprecated Use bboss_is_db_update_pending() instead.
	 */
	function bb_is_db_update_pending() {
		return bboss_is_db_update_pending();
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether the current request may run a pending DB update.
 *
 * True for a user who can manage the site, for WP-CLI, and for the background request started by
 * `bboss_dispatch_db_update_request()`. A DB update can take a long time on a large site, so it is not
 * run inside the request of any other user.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return bool
 */
function bboss_can_run_db_update_in_request() {
	$can_run = (
		( defined( 'WP_CLI' ) && WP_CLI ) ||
		current_user_can( 'manage_options' ) ||
		bboss_is_db_update_request()
	);

	/**
	 * Filters whether the current request may run a pending DB update.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param bool $can_run Whether the current request may run a pending DB update.
	 */
	return (bool) apply_filters( 'bb_can_run_db_update_in_request', $can_run );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_can_run_db_update_in_request' ) && ! function_exists( 'bb_can_run_db_update_in_request' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_can_run_db_update_in_request()}.
	 *
	 * @deprecated Use bboss_can_run_db_update_in_request() instead.
	 */
	function bb_can_run_db_update_in_request() {
		return bboss_can_run_db_update_in_request();
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether the current request is the background request started to run a pending DB update.
 *
 * The request carries a one-time key stored by `bboss_dispatch_db_update_request()`. The key is removed
 * when it is matched, so it can be used once.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return bool
 */
function bboss_is_db_update_request() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- The one-time key below is the check.
	if (
		! wp_doing_ajax() ||
		empty( $_POST['action'] ) ||
		'bb_run_db_update' !== $_POST['action'] ||
		empty( $_POST['key'] ) ||
		! is_string( $_POST['key'] )
	) {
		return false;
	}

	$key = sanitize_text_field( wp_unslash( $_POST['key'] ) );
	// phpcs:enable WordPress.Security.NonceVerification.Missing

	$stored = bboss_get_option( 'bb_db_update_request', array() );

	if ( ! is_array( $stored ) || empty( $stored['key'] ) || ! is_string( $stored['key'] ) || ! hash_equals( $stored['key'], $key ) ) {
		return false;
	}

	bboss_delete_option( 'bb_db_update_request' );

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_db_update_request' ) && ! function_exists( 'bb_is_db_update_request' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_db_update_request()}.
	 *
	 * @deprecated Use bboss_is_db_update_request() instead.
	 */
	function bb_is_db_update_request() {
		return bboss_is_db_update_request();
	}
}
// @bbwt-com-end compat-layer


/**
 * Starts a background request that runs a pending DB update.
 *
 * Sends a non-blocking request to `admin-ajax.php` with a one-time key, so the current request does
 * not wait for the update. At most one request is started per minute. If the request does not arrive
 * (some hosts block requests to the site itself), the update runs on the next request of a user who
 * can manage the site.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return bool Whether a request was started.
 */
function bboss_dispatch_db_update_request() {
	$stored = bboss_get_option( 'bb_db_update_request', array() );

	if ( is_array( $stored ) && ! empty( $stored['time'] ) && ( time() - (int) $stored['time'] ) < MINUTE_IN_SECONDS ) {
		return false;
	}

	$key = wp_generate_password( 32, false );

	bboss_update_option(
		'bb_db_update_request',
		array(
			'key'  => $key,
			'time' => time(),
		)
	);

	wp_remote_post(
		admin_url( 'admin-ajax.php' ),
		array(
			'timeout'   => 0.01,
			'blocking'  => false,
			/** This filter is documented in wp-includes/class-wp-http-streams.php */
			'sslverify' => apply_filters( 'https_local_ssl_verify', false ),
			'body'      => array(
				'action' => 'bb_run_db_update',
				'key'    => $key,
			),
		)
	);

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_dispatch_db_update_request' ) && ! function_exists( 'bb_dispatch_db_update_request' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_dispatch_db_update_request()}.
	 *
	 * @deprecated Use bboss_dispatch_db_update_request() instead.
	 */
	function bb_dispatch_db_update_request() {
		return bboss_dispatch_db_update_request();
	}
}
// @bbwt-com-end compat-layer


/**
 * Ends the background request that ran a pending DB update.
 *
 * The update itself runs earlier in the request, on `admin_init`.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return void
 */
function bboss_db_update_request_handler() {
	wp_die( '', '', array( 'response' => 200 ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_db_update_request_handler' ) && ! function_exists( 'bb_db_update_request_handler' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_db_update_request_handler()}.
	 *
	 * @deprecated Use bboss_db_update_request_handler() instead.
	 */
	function bb_db_update_request_handler() {
		return bboss_db_update_request_handler();
	}
}
// @bbwt-com-end compat-layer


/**
 * Initialize an update or installation of BuddyPress.
 *
 * BuddyPress's version updater looks at what the current database version is,
 * and runs whatever other code is needed - either the "update" or "install"
 * code.
 *
 * This is most often used when the data schema changes, but should also be used
 * to correct issues with BuddyPress metadata silently on software update.
 *
 * @since BuddyPress 1.7.0
 */
function bboss_version_updater() {

	// Get current DB version.
	$current_db = (int) bboss_get_option( '_bp_db_version' );
	// Get the raw database version.
	$raw_db_version = (int) bboss_get_db_version_raw();

	/**
	 * Filters the default components to activate for a new install.
	 *
	 * @param array $value Array of default components to activate.
	 *
	 * @since BuddyPress 1.7.0
	 */
	$default_components = apply_filters(
		'bp_new_install_default_components',
		array(
			'activity'      => 1,
			'members'       => 1,
			'settings'      => 1,
			'xprofile'      => 1,
			'notifications' => 1,
		)
	);

	$get_default_forum = bboss_get_option( 'bbp_set_forum_to_default', '' );
	if ( 'yes' === $get_default_forum ) {
		$default_components['forums'] = 1;
	}

	require_once bboss()->plugin_dir . '/bboss-core/admin/bboss-core-admin-schema.php';
	$switched_to_root_blog = false;

	// Make sure the current blog is set to the root blog.
	if ( ! bboss_is_root_blog() ) {
		switch_to_blog( bboss_get_root_blog_id() );
		bboss_register_taxonomies();

		$switched_to_root_blog = true;
	}

	// Install BP schema and activate only Activity and XProfile.
	if ( bboss_is_install() ) {

		do_action( 'bb_core_before_install', $default_components );

		// Apply schema and set Activity and XProfile components as active.
		bboss_core_install( $default_components );
		bboss_update_option( 'bp-active-components', $default_components );
		bboss_core_add_page_mappings( $default_components, 'delete' );
		bboss_core_install_emails();
		bboss_core_install_invitations();

		// Seed media section toggle defaults when media component is active.
		if ( isset( $default_components['media'] ) ) {
			bboss_seed_media_section_toggle_defaults();
		}

		do_action( 'bb_core_after_install', $default_components );

		// Upgrades.
	} else {

		// Run the schema install to update tables.
		bboss_core_install();

		// Version 1.5.0.
		if ( $raw_db_version < 1801 ) {
			bboss_update_to_1_5();
			bboss_core_add_page_mappings( $default_components, 'delete' );
		}

		// Version 1.6.0.
		if ( $raw_db_version < 6067 ) {
			bboss_update_to_1_6();
		}

		// Version 1.9.0.
		if ( $raw_db_version < 7553 ) {
			bboss_update_to_1_9();
		}

		// Version 1.9.2.
		if ( $raw_db_version < 7731 ) {
			bboss_update_to_1_9_2();
		}

		// Version 2.0.0.
		if ( $raw_db_version < 7892 ) {
			bboss_update_to_2_0();
		}

		// Version 2.0.1.
		if ( $raw_db_version < 8311 ) {
			bboss_update_to_2_0_1();
		}

		// Version 2.2.0.
		if ( $raw_db_version < 9181 ) {
			bboss_update_to_2_2();
		}

		// Version 2.3.0.
		if ( $raw_db_version < 9615 ) {
			bboss_update_to_2_3();
		}

		// Version 2.5.0.
		if ( $raw_db_version < 10440 ) {
			bboss_update_to_2_5();
		}

		// Version 2.7.0.
		if ( $raw_db_version < 11105 ) {
			bboss_update_to_2_7();
		}

		// Version 3.1.1.
		if ( $raw_db_version < 13731 ) {
			bboss_update_to_3_1_1();
		}

		// Version 3.1.1.
		if ( $raw_db_version < 14001 ) {
			bboss_update_to_1_2_3();
		}

		// Version 3.1.1.
		if ( $raw_db_version < 14801 ) {
			bboss_update_to_1_2_4();
		}

		if ( $raw_db_version < 14901 ) {
			bboss_update_to_1_2_9();
		}

		if ( $raw_db_version < 15200 ) {
			bboss_update_to_1_3_0();
		}

		// Version 1.3.5.
		if ( $raw_db_version < 15601 ) {
			bboss_update_to_1_3_5();
		}

		// Version 1.4.0.
		if ( $raw_db_version < 15800 ) {
			bboss_update_to_1_4_0();
		}

		if ( $raw_db_version < 16000 ) {
			bboss_update_to_1_4_3();
		}

		if ( $raw_db_version < 16201 ) {
			bboss_update_to_1_5_1();
		}

		if ( $raw_db_version < 16301 ) {
			bboss_update_to_1_5_5();
		}

		if ( $raw_db_version < 16401 ) {
			bboss_update_to_1_5_6();
		}

		// Version 1.7.0.
		if ( $raw_db_version < 16601 ) {
			bboss_update_to_1_7_0();
		}

		// Version 1.7.2.
		if ( $raw_db_version < 16901 ) {
			bboss_update_to_1_7_2();
		}

		if ( $raw_db_version < 17401 ) {
			bboss_update_to_1_7_5();
		}

		if ( $raw_db_version < 17701 ) {
			bboss_update_to_1_7_7();
		}

		if ( $raw_db_version < 17901 ) {
			bboss_update_to_1_7_8();
		}

		if ( $raw_db_version < 17951 ) {
			bboss_update_to_1_8_1();
		}

		if ( $raw_db_version < 18401 ) {
			bboss_update_to_1_8_6();
		}

		if ( $raw_db_version < 18501 ) {
			bboss_update_to_1_9_0_1();
		}

		if ( $raw_db_version < 18651 ) {
			bboss_update_to_1_9_1();
		}

		if ( $raw_db_version < 18701 ) {
			bboss_update_to_1_9_3();
		}

		if ( $raw_db_version < 18855 ) {
			bboss_update_to_2_1_1();
		}

		if ( $raw_db_version < 18951 ) {
			bboss_update_to_2_1_4();
		}

		if ( $raw_db_version < 18981 ) {
			bboss_update_to_2_1_5();
		}

		if ( $raw_db_version < 19081 ) {
			bboss_update_to_2_2_3();
		}

		if ( $raw_db_version < 19181 ) {
			bboss_update_to_2_2_4();
		}

		if ( $raw_db_version < 19281 ) {
			bboss_update_to_2_2_5();
		}

		if ( $raw_db_version < 19381 ) {
			bboss_update_to_2_2_6();
		}

		if ( $raw_db_version < 19481 ) {
			bboss_update_to_2_2_7();
		}

		if ( $raw_db_version < 19551 ) {
			bboss_update_to_2_2_8();
		}

		if ( $raw_db_version < 19571 ) {
			bboss_update_to_2_2_9();
		}

		if ( $raw_db_version < 19971 ) {
			bboss_update_to_2_3_0();
		}

		if ( $raw_db_version < 19991 ) {
			bboss_update_to_2_3_1();
		}

		if ( $raw_db_version < 20101 ) {
			bboss_update_to_2_3_4();
		}

		if ( $raw_db_version < 20211 ) {
			bboss_update_to_2_3_50();
		}

		if ( $raw_db_version < 20261 ) {
			bboss_update_to_2_3_60();
		}

		if ( $raw_db_version < 20371 ) {
			bboss_update_to_2_3_80();
		}

		if ( $raw_db_version < 20561 ) {
			bboss_update_to_2_4_10();
		}

		if ( $raw_db_version < 20654 ) {
			bboss_update_to_2_4_41();
		}

		if ( $raw_db_version < 20674 ) {
			bboss_update_to_2_4_50();
		}

		if ( $raw_db_version < 20761 ) {
			bboss_update_to_2_4_60();
		}

		if ( $raw_db_version < 20861 ) {
			bboss_update_to_2_4_71();
		}

		if ( $raw_db_version < 20991 ) {
			bboss_update_to_2_4_74();
		}

		if ( $raw_db_version < 21011 ) {
			bboss_update_to_2_4_75();
		}

		if ( $raw_db_version < 21081 ) {
			bboss_update_to_2_5_80();
		}

		if ( $raw_db_version < 21111 ) {
			bboss_update_to_2_6_10();
		}

		if ( $raw_db_version < 21121 ) {
			bboss_update_to_2_6_20();
		}

		if ( $raw_db_version < 21151 ) {
			bboss_update_to_2_6_51();
		}

		if ( $raw_db_version < 21161 ) {
			bboss_update_to_2_6_70();
		}

		if ( $raw_db_version < 23221 ) {
			bboss_update_to_2_6_80();
		}

		if ( $raw_db_version < 23321 ) {
			bboss_update_to_2_8_20();
		}

		if ( $raw_db_version < 23421 ) {
			bboss_update_to_2_9_2();
		}

		if ( $raw_db_version < 23431 ) {
			bboss_update_to_2_9_4();
		}

		if ( $raw_db_version < 23521 ) {
			bboss_update_to_2_9_50();
		}

		if ( $raw_db_version < 23531 ) {
			bboss_update_to_2_10_1();
		}

		// @bbwt-com-start mothership-hub
		if (
			$raw_db_version < 23541 &&
			class_exists( '\BuddyBoss\Core\Admin\Mothership\BB_Mothership_Loader' ) &&
			method_exists( '\BuddyBoss\Core\Admin\Mothership\BB_Mothership_Loader', 'migrate_legacy_license' )
		) {
			\BuddyBoss\Core\Admin\Mothership\BB_Mothership_Loader::migrate_legacy_license();
		}
		// @bbwt-com-end mothership-hub

		if ( $raw_db_version < 23551 ) {
			bboss_update_to_2_16_1();
		}

		// DB version 23584 — 3.0.0 release migration block (Settings 2.0
		// feature activation + ReadyLaunch option-shape canonicalization).
		if ( $raw_db_version < 23584 ) {
			bboss_update_to_3_0_0();
			bboss_rl_migrate_settings();
		}

		// DB version 23601 — 3.0.2 release migration. Cleans up `_none`
		// xprofile `member_type` meta rows that the Settings 2.0 React
		// modal inadvertently saved when its "Profile Types" dropdown
		// defaulted to "All". Gated to the 3.0.0/3.0.1 buggy window only —
		// sites upgrading from pre-3.0.0 used the legacy admin UI where
		// `_none` is an explicit admin selection ("Users with no profile
		// type") and must be preserved.
		if ( $raw_db_version >= 23584 && $raw_db_version < 23601 ) {
			bboss_update_to_3_0_3();
		}

		// @bbwt-com-start installers
		// DB version 23604 — offer the BuddyBoss Addons bundle to entitled customers,
		// once, on the upgrade into this release (PROD-10242). Runs on every update
		// path — Plugins screen, auto-update, or a direct FTP/copy-paste — because this
		// keys on the stored _bp_db_version vs the code db_version. It only raises the
		// admin notice; Add-ons is installed when an admin clicks its button.
		if ( $raw_db_version < 23604 ) {
			bboss_install_addons_bundle_on_upgrade();
		}
		// @bbwt-com-end installers

		// DB version 23605 — the topics and reply REST endpoints now return the
		// legacy oEmbed for posts without `_link_embed` meta (PROD-10630). Purge
		// their App API cache so cached empty previews are not served for 30 days.
		if ( $raw_db_version < 23605 ) {
			bboss_purge_forums_api_cache_for_legacy_embed();
		}

		// @bbwt-com-start installers
		// DB version 23631 — offer BuddyBoss Add-ons to entitled sites that do not have it
		// (the 23604 step above already ran on 3.4.2+ sites, so it would not run again),
		// then ask for the update of an active Add-ons to the version this Platform requires
		// (PROD-9995). Both only raise the admin notice; nothing is downloaded until an
		// admin clicks its button.
		if ( $raw_db_version < 23631 ) {
			bboss_install_addons_bundle_on_upgrade();
			bboss_queue_addons_bundle_update();
		}
		// @bbwt-com-end installers

		// DB version 23641 — gated above 23631, the db_version 3.7.0 shipped with, so sites
		// already on 3.7.0 still run these steps.
		// - Rewrite rules regenerated during a BuddyBoss page request were stored with the
		// post rule ahead of the page rule, so regular pages returned 404 (PROD-10720). This
		// version bump runs the updater on every update path, including auto-updates and FTP
		// or deploy copies that never flush the rules themselves. Regenerate them here
		// explicitly, so the repair does not depend on the flush in bp_core_install().
		// - Heal oversized/aggregate-oversized draft usermeta rows and start the draft
		// retention machinery.
		// - The activity REST endpoints now refuse comments whose root activity the user
		// cannot read (PROD-10649). Purge their App API cache so comments cached before the
		// update are not served for 30 days.
		if ( $raw_db_version < 23641 ) {
			flush_rewrite_rules( false );
			bboss_drafts_cleanup_on_upgrade();
			bboss_purge_activity_api_cache_for_comment_access();
		}

		// @bbwt-com-start addons-media
		// DB version 23651 — restore the default document extensions on sites whose
		// list was stored as an empty array by bb_update_to_2_4_10() or an earlier
		// toggle-only save, so Manage File Extensions lists them again (PROD-10342).
		if ( $raw_db_version < 23651 ) {
			bboss_repair_empty_document_extensions_on_upgrade();
		}
		// @bbwt-com-end addons-media

		// DB version 23661 — member switching stored the original user's plain session token
		// in the switched-to member's session data. Replace the values already stored with a
		// keyed hash, in background batches (PROD-11016).
		// @bbwt-com-start addons-media
		// DB version 23671 — Platform no longer bundles zipstream-php and php-ffmpeg;
		// BuddyBoss Add-ons ships its own copies from the version in
		// bb_get_addons_update_target_version() on (PROD-11021). An older Add-ons build
		// creates no video thumbnails with this Platform, and the 23631 step does not run
		// again on sites already past it, so queue the update of an active Add-ons again.
		// @bbwt-com-end addons-media
		if ( $raw_db_version < 23671 ) {
			bboss_update_to_member_switching_session_hash();
			// @bbwt-com-start installers
			bboss_queue_addons_bundle_update();
			// @bbwt-com-end installers
		}

		if ( $raw_db_version !== $current_db ) {
			// @todo - Write only data manipulate migration here. ( This is not for DB structure change ).

			// Run migration about the moderation.
			if ( function_exists( 'bboss_moderation_migration_on_update' ) ) {
				bboss_moderation_migration_on_update();
			}

			if ( function_exists( 'bboss_xprofile_update_social_network_fields' ) ) {
				bboss_xprofile_update_social_network_fields();
			}

			// Create the table when class loaded.
			if ( class_exists( '\BuddyBoss\Performance\Performance' ) ) {
				\BuddyBoss\Performance\Performance::instance()->on_activation();
			}

			if ( function_exists( 'bboss_messages_migration' ) ) {
				bboss_messages_migration();
			}

			// Run migration about activity.
			if ( function_exists( 'bboss_activity_migration' ) ) {
				bboss_activity_migration( $raw_db_version, $current_db );
			}

			// Run migration about forums.
			if ( function_exists( 'bboss_forums_migration' ) ) {
				bboss_forums_migration( $raw_db_version );
			}

			// Run migration about media/video description.
			if ( function_exists( 'bboss_media_migration' ) ) {
				bboss_media_migration();
			}

			// @bbwt-com-start addons-media
			// Run migration about document description.
			if ( function_exists( 'bb_document_migration' ) ) {
				bb_document_migration();
			}
			// @bbwt-com-end addons-media

			// Run migration about group.
			if ( function_exists( 'bboss_group_migration' ) ) {
				bboss_group_migration();
			}

			// Run migration about profile fields visibility.
			if ( function_exists( 'bboss_migrate_xprofile_visibility' ) ) {
				bboss_migrate_xprofile_visibility( true );
			}

			if ( function_exists( 'bboss_remove_deleted_user_last_activities' ) ) {
				bboss_remove_deleted_user_last_activities();
			}
		}
	}

	/* All done! *************************************************************/

	if ( $switched_to_root_blog ) {
		restore_current_blog();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_version_updater' ) && ! function_exists( 'bp_version_updater' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_version_updater()}.
	 *
	 * @deprecated Use bboss_version_updater() instead.
	 */
	function bp_version_updater() {
		return bboss_version_updater();
	}
}
// @bbwt-com-end compat-layer


/**
 * Perform database operations that must take place before the general schema upgrades.
 *
 * `dbDelta()` cannot handle certain operations - like changing indexes - so we do it here instead.
 *
 * @since BuddyPress 2.3.0
 */
function bboss_pre_schema_upgrade() {
	global $wpdb;

	$raw_db_version = (int) bboss_get_db_version_raw();
	$bp_prefix      = bboss_core_get_table_prefix();

	// 2.3.0: Change index lengths to account for utf8mb4.
	if ( $raw_db_version < 9695 ) {
		// Map table_name => columns.
		$tables = array(
			$bp_prefix . 'bp_activity_meta'       => array( 'meta_key' ),
			$bp_prefix . 'bp_groups_groupmeta'    => array( 'meta_key' ),
			$bp_prefix . 'bp_messages_meta'       => array( 'meta_key' ),
			$bp_prefix . 'bp_notifications_meta'  => array( 'meta_key' ),
			$bp_prefix . 'bp_user_blogs_blogmeta' => array( 'meta_key' ),
			$bp_prefix . 'bp_xprofile_meta'       => array( 'meta_key' ),
		);

		foreach ( $tables as $table_name => $indexes ) {
			foreach ( $indexes as $index ) {
				if ( $wpdb->query( $wpdb->prepare( 'SHOW TABLES LIKE %s', bboss_esc_like( $table_name ) ) ) ) {
					$wpdb->query( "ALTER TABLE {$table_name} DROP INDEX {$index}" );
				}
			}
		}
	}

	// 3.0.0: Drop any malformed `post_title` index on bp_activity that lacks
	// a prefix length. Some installs upgraded through an intermediate version that
	// created `KEY post_title (post_title)` without the (191) length specifier
	// against a TEXT column. When dbDelta later tries to re-spec the column, MySQL
	// rejects the ALTER with: "BLOB/TEXT column 'post_title' used in key
	// specification without a key length". Dropping the bad index here lets dbDelta
	// recreate it correctly via the canonical schema in bp_core_install_activity_streams().
	$activity_table = $bp_prefix . 'bp_activity';
	$table_exists   = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', bboss_esc_like( $activity_table ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	if ( $table_exists ) {
		// SUB_PART is NULL when an index has no prefix length. For indexes on a
		// TEXT column, SUB_PART must be a positive integer (e.g. 191). The query
		// also ignores FULLTEXT indexes (INDEX_TYPE = 'FULLTEXT') because those
		// legitimately store no SUB_PART value but are valid on TEXT columns.
		$bad_indexes = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT DISTINCT INDEX_NAME
				 FROM INFORMATION_SCHEMA.STATISTICS
				 WHERE TABLE_SCHEMA = DATABASE()
				   AND TABLE_NAME = %s
				   AND COLUMN_NAME = 'post_title'
				   AND SUB_PART IS NULL
				   AND INDEX_TYPE != 'FULLTEXT'",
				$activity_table
			)
		);

		if ( ! empty( $bad_indexes ) ) {
			foreach ( $bad_indexes as $index_name ) {
				// Index name comes from INFORMATION_SCHEMA, not user input — safe to interpolate
				// inside backticks. Cannot use prepare() for identifiers.
				$index_name = preg_replace( '/[^A-Za-z0-9_]/', '', $index_name );
				if ( '' !== $index_name ) {
					$wpdb->query( "ALTER TABLE `{$activity_table}` DROP INDEX `{$index_name}`" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				}
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_pre_schema_upgrade' ) && ! function_exists( 'bp_pre_schema_upgrade' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_pre_schema_upgrade()}.
	 *
	 * @deprecated Use bboss_pre_schema_upgrade() instead.
	 */
	function bp_pre_schema_upgrade() {
		return bboss_pre_schema_upgrade();
	}
}
// @bbwt-com-end compat-layer


/** Upgrade Routines **********************************************************/

/**
 * Remove unused metadata from database when upgrading from < 1.5.
 *
 * Database update methods based on version numbers.
 *
 * @since BuddyPress 1.7.0
 */
function bboss_update_to_1_5() {

	// Delete old database version options.
	delete_site_option( 'bp-activity-db-version' );
	delete_site_option( 'bp-blogs-db-version' );
	delete_site_option( 'bp-friends-db-version' );
	delete_site_option( 'bp-groups-db-version' );
	delete_site_option( 'bp-messages-db-version' );
	delete_site_option( 'bp-xprofile-db-version' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_5' ) && ! function_exists( 'bp_update_to_1_5' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_5()}.
	 *
	 * @deprecated Use bboss_update_to_1_5() instead.
	 */
	function bp_update_to_1_5() {
		return bboss_update_to_1_5();
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove unused metadata from database when upgrading from < 1.6.0.
 *
 * Database update methods based on version numbers.
 *
 * @since BuddyPress 1.7.0
 */
function bboss_update_to_1_6() {

	// Delete possible site options.
	delete_site_option( 'bp-db-version' );
	delete_site_option( '_bp_db_version' );
	delete_site_option( 'bp-core-db-version' );
	delete_site_option( '_bp-core-db-version' );

	// Delete possible blog options.
	delete_blog_option( bboss_get_root_blog_id(), 'bp-db-version' );
	delete_blog_option( bboss_get_root_blog_id(), 'bp-core-db-version' );
	delete_site_option( bboss_get_root_blog_id(), '_bp-core-db-version' );
	delete_site_option( bboss_get_root_blog_id(), '_bp_db_version' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_6' ) && ! function_exists( 'bp_update_to_1_6' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_6()}.
	 *
	 * @deprecated Use bboss_update_to_1_6() instead.
	 */
	function bp_update_to_1_6() {
		return bboss_update_to_1_6();
	}
}
// @bbwt-com-end compat-layer


/**
 * Add the notifications component to active components.
 *
 * Notifications was added in 1.9.0, and previous installations will already
 * have the core notifications API active. We need to add the new Notifications
 * component to the active components option to retain existing functionality.
 *
 * @since BuddyPress 1.9.0
 */
function bboss_update_to_1_9() {

	// Setup hardcoded keys.
	$active_components_key      = 'bp-active-components';
	$notifications_component_id = 'notifications';

	// Get the active components.
	$active_components = bboss_get_option( $active_components_key );

	// Add notifications.
	if ( ! in_array( $notifications_component_id, $active_components ) ) {
		$active_components[ $notifications_component_id ] = 1;
	}

	// Update the active components option.
	bboss_update_option( $active_components_key, $active_components );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_9' ) && ! function_exists( 'bp_update_to_1_9' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_9()}.
	 *
	 * @deprecated Use bboss_update_to_1_9() instead.
	 */
	function bp_update_to_1_9() {
		return bboss_update_to_1_9();
	}
}
// @bbwt-com-end compat-layer


/**
 * Perform database updates for BP 1.9.2.
 *
 * In 1.9, BuddyPress stopped registering its theme directory when it detected
 * that bp-default (or a child theme) was not currently being used, in effect
 * deprecating bp-default. However, this ended up causing problems when site
 * admins using bp-default would switch away from the theme temporarily:
 * bp-default would no longer be available, with no obvious way (outside of
 * a manual filter) to restore it. In 1.9.2, we add an option that flags
 * whether bp-default or a child theme is active at the time of upgrade; if so,
 *
 * the theme directory will continue to be registered even if the theme is
 * deactivated temporarily. Thus, new installations will not see bp-default,
 * but legacy installations using the theme will continue to see it.
 *
 * @since BuddyPress 1.9.2
 * @since BuddyBoss 3.8.3 No longer stores the `_bp_retain_bp_default` flag. BuddyBoss does not
 *                              ship bp-default or register a theme directory, so nothing reads it.
 */
function bboss_update_to_1_9_2() {
	// Kept for back-compat with callers. There is nothing left to update.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_9_2' ) && ! function_exists( 'bp_update_to_1_9_2' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_9_2()}.
	 *
	 * @deprecated Use bboss_update_to_1_9_2() instead.
	 */
	function bp_update_to_1_9_2() {
		return bboss_update_to_1_9_2();
	}
}
// @bbwt-com-end compat-layer


/**
 * 2.0 update routine.
 *
 * - Ensure that the activity tables are installed, for last_activity storage.
 * - Migrate last_activity data from usermeta to activity table.
 * - Add values for all BuddyPress options to the options table.
 *
 * @since BuddyPress 2.0.0
 */
function bboss_update_to_2_0() {

	/* Install activity tables for 'last_activity' ***************************/

	bboss_core_install_activity_streams();

	/* Migrate 'last_activity' data ******************************************/

	bboss_last_activity_migrate();

	/* Migrate signups data **************************************************/

	if ( ! is_multisite() ) {

		// Maybe install the signups table.
		bboss_core_maybe_install_signups();

		// Run the migration script.
		bboss_members_migrate_signups();
	}

	/* Add BP options to the options table ***********************************/

	bboss_add_options();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_0' ) && ! function_exists( 'bp_update_to_2_0' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_0()}.
	 *
	 * @deprecated Use bboss_update_to_2_0() instead.
	 */
	function bp_update_to_2_0() {
		return bboss_update_to_2_0();
	}
}
// @bbwt-com-end compat-layer


/**
 * 2.0.1 database upgrade routine.
 *
 * @since BuddyPress 2.0.1
 */
function bboss_update_to_2_0_1() {

	// We purposely call this during both the 2.0 upgrade and the 2.0.1 upgrade.
	// Don't worry; it won't break anything, and safely handles all cases.
	bboss_core_maybe_install_signups();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_0_1' ) && ! function_exists( 'bp_update_to_2_0_1' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_0_1()}.
	 *
	 * @deprecated Use bboss_update_to_2_0_1() instead.
	 */
	function bp_update_to_2_0_1() {
		return bboss_update_to_2_0_1();
	}
}
// @bbwt-com-end compat-layer


/**
 * 2.2.0 update routine.
 *
 * - Add messages meta table.
 * - Update the component field of the 'new members' activity type.
 * - Clean up hidden friendship activities.
 *
 * @since BuddyPress 2.2.0
 */
function bboss_update_to_2_2() {

	// Also handled by `bp_core_install()`.
	if ( bboss_is_active( 'messages' ) ) {
		bboss_core_install_private_messaging();
	}

	if ( bboss_is_active( 'activity' ) ) {
		bboss_migrate_new_member_activity_component();

		if ( bboss_is_active( 'friends' ) ) {
			bboss_cleanup_friendship_activities();
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_2' ) && ! function_exists( 'bp_update_to_2_2' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_2()}.
	 *
	 * @deprecated Use bboss_update_to_2_2() instead.
	 */
	function bp_update_to_2_2() {
		return bboss_update_to_2_2();
	}
}
// @bbwt-com-end compat-layer


/**
 * 2.3.0 update routine.
 *
 * - Add notifications meta table.
 *
 * @since BuddyPress 2.3.0
 */
function bboss_update_to_2_3() {

	// Also handled by `bp_core_install()`.
	if ( bboss_is_active( 'notifications' ) ) {
		bboss_core_install_notifications();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_3' ) && ! function_exists( 'bp_update_to_2_3' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_3()}.
	 *
	 * @deprecated Use bboss_update_to_2_3() instead.
	 */
	function bp_update_to_2_3() {
		return bboss_update_to_2_3();
	}
}
// @bbwt-com-end compat-layer


/**
 * 2.5.0 update routine.
 *
 * - Add emails.
 *
 * @since BuddyPress 2.5.0
 */
function bboss_update_to_2_5() {
	bboss_core_install_emails();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_5' ) && ! function_exists( 'bp_update_to_2_5' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_5()}.
	 *
	 * @deprecated Use bboss_update_to_2_5() instead.
	 */
	function bp_update_to_2_5() {
		return bboss_update_to_2_5();
	}
}
// @bbwt-com-end compat-layer


/**
 * 2.7.0 update routine.
 *
 * - Add email unsubscribe salt.
 * - Save legacy directory titles to the corresponding WP pages.
 * - Add ignore deprecated code option (false for updates).
 *
 * @since BuddyPress 2.7.0
 */
function bboss_update_to_2_7() {
	bboss_add_option( 'bp-emails-unsubscribe-salt', base64_encode( wp_generate_password( 64, true, true ) ) );

	// Update post_titles.
	bboss_migrate_directory_page_titles();

	/*
	 * Add `parent_id` column to groups table.
	 * Also handled by `bp_core_install()`.
	 */
	if ( bboss_is_active( 'groups' ) ) {
		bboss_core_install_groups();

		// Invalidate all cached group objects.
		global $wpdb;
		$bp = bboss();

		$group_ids = $wpdb->get_col( "SELECT id FROM {$bp->groups->table_name}" );

		foreach ( $group_ids as $group_id ) {
			wp_cache_delete( $group_id, 'bp_groups' );
		}
	}

	// Do not ignore deprecated code for existing installs.
	bboss_add_option( '_bp_ignore_deprecated_code', false );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_7' ) && ! function_exists( 'bp_update_to_2_7' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_7()}.
	 *
	 * @deprecated Use bboss_update_to_2_7() instead.
	 */
	function bp_update_to_2_7() {
		return bboss_update_to_2_7();
	}
}
// @bbwt-com-end compat-layer


/**
 * 3.1.1 update routine.
 *
 * - Add follow table.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_update_to_3_1_1() {

	bboss_core_install_activity_streams();
	bboss_core_install_follow();
	bboss_core_install_default_profiles_fields();
	bboss_core_install_bbp_emails();
	bboss_core_install_invites_email();
	bboss_core_update_activity_favorites();
	bboss_core_fix_media_activities();
	bboss_core_install_media();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_3_1_1' ) && ! function_exists( 'bp_update_to_3_1_1' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_3_1_1()}.
	 *
	 * @deprecated Use bboss_update_to_3_1_1() instead.
	 */
	function bp_update_to_3_1_1() {
		return bboss_update_to_3_1_1();
	}
}
// @bbwt-com-end compat-layer


/**
 * 1.2.3 update routine.
 *
 * - Add follow table.
 *
 * @since BuddyBoss 1.2.3
 */
function bboss_update_to_1_2_4() {
	bboss_core_install_media();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_2_4' ) && ! function_exists( 'bp_update_to_1_2_4' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_2_4()}.
	 *
	 * @deprecated Use bboss_update_to_1_2_4() instead.
	 */
	function bp_update_to_1_2_4() {
		return bboss_update_to_1_2_4();
	}
}
// @bbwt-com-end compat-layer


function bboss_update_to_1_4_0() {
	// @bbwt-com-start addons-media
	bboss_core_install_document();
	// @bbwt-com-end addons-media
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_4_0' ) && ! function_exists( 'bp_update_to_1_4_0' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_4_0()}.
	 *
	 * @deprecated Use bboss_update_to_1_4_0() instead.
	 */
	function bp_update_to_1_4_0() {
		return bboss_update_to_1_4_0();
	}
}
// @bbwt-com-end compat-layer


/**
 * Fix forums media showing in users profile media tab.
 *
 * @since BuddyBoss 1.4.3
 */
function bboss_update_to_1_4_3() {
	global $wpdb;
	$bp      = bboss();
	$squery  = "SELECT GROUP_CONCAT( pm.meta_value ) as media_id FROM {$wpdb->posts} p, {$wpdb->postmeta} pm WHERE p.ID = pm.post_id and p.post_type in ( 'forum', 'topic', 'reply' ) and pm.meta_key = 'bp_media_ids' and pm.meta_value != ''";
	$records = $wpdb->get_col( $squery ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- constant query, table names from $wpdb.
	if ( ! empty( $records ) && bboss_is_active( 'media' ) ) {
		$records = wp_parse_id_list( explode( ',', (string) reset( $records ) ) );
		if ( ! empty( $records ) ) {
			$update_query = $wpdb->prepare( "UPDATE {$bp->media->table_name} SET `privacy`= 'forums' WHERE id in (" . implode( ',', array_fill( 0, count( $records ), '%d' ) ) . ')', $records ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- table name from buddypress(); one %d per media id (the stored meta is parsed to ints first).
			$wpdb->query( $update_query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- $update_query is $wpdb->prepare()'d above.
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_4_3' ) && ! function_exists( 'bp_update_to_1_4_3' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_4_3()}.
	 *
	 * @deprecated Use bboss_update_to_1_4_3() instead.
	 */
	function bp_update_to_1_4_3() {
		return bboss_update_to_1_4_3();
	}
}
// @bbwt-com-end compat-layer


/**
 * Fix forums media showing in users profile media tab.
 *
 * @since BuddyBoss 1.5.1
 */
function bboss_update_to_1_5_1() {
	if ( bboss_is_active( 'xprofile' ) ) {
		$nickname_field_id = bboss_xprofile_nickname_field_id();
		bboss_xprofile_update_field_meta( $nickname_field_id, 'default_visibility', 'public' );
		bboss_xprofile_update_field_meta( $nickname_field_id, 'allow_custom_visibility', 'disabled' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_5_1' ) && ! function_exists( 'bp_update_to_1_5_1' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_5_1()}.
	 *
	 * @deprecated Use bboss_update_to_1_5_1() instead.
	 */
	function bp_update_to_1_5_1() {
		return bboss_update_to_1_5_1();
	}
}
// @bbwt-com-end compat-layer


/**
 * Update media table for the video components.
 *
 * @since BuddyBoss 1.7.0
 */
function bboss_update_to_1_7_0() {
	bboss_core_install_media();
	bboss_update_option( 'bp_media_symlink_support', 1 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_7_0' ) && ! function_exists( 'bp_update_to_1_7_0' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_7_0()}.
	 *
	 * @deprecated Use bboss_update_to_1_7_0() instead.
	 */
	function bp_update_to_1_7_0() {
		return bboss_update_to_1_7_0();
	}
}
// @bbwt-com-end compat-layer


/**
 * Flush rewrite rule after update.
 *
 * @since BuddyBoss 1.7.2
 */
function bboss_update_to_1_7_2() {
	flush_rewrite_rules();
	bboss_update_to_1_7_2_activity_setting_feed_comments_migration();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_7_2' ) && ! function_exists( 'bb_update_to_1_7_2' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_7_2()}.
	 *
	 * @deprecated Use bboss_update_to_1_7_2() instead.
	 */
	function bb_update_to_1_7_2() {
		return bboss_update_to_1_7_2();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to update data
 *
 * @since BuddyBoss 1.7.5
 */
function bboss_update_to_1_7_5() {
	global $bp_background_updater;

	$bp_background_updater->push_to_queue(
		array(
			'callback' => 'bboss_moderation_bg_update_moderation_data',
			'args'     => array(),
		)
	);
	$bp_background_updater->save()->schedule_event();

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_7_5' ) && ! function_exists( 'bb_update_to_1_7_5' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_7_5()}.
	 *
	 * @deprecated Use bboss_update_to_1_7_5() instead.
	 */
	function bb_update_to_1_7_5() {
		return bboss_update_to_1_7_5();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to update data
 * - Updated .htaccess file for bb files protection.
 *
 * @since BuddyBoss 1.7.7
 */
function bboss_update_to_1_7_7() {
	$upload_dir        = wp_get_upload_dir();
	$media_htaccess    = $upload_dir['basedir'] . '/bb_medias/.htaccess';
	// @bbwt-com-start addons-media
	$document_htaccess = $upload_dir['basedir'] . '/bb_documents/.htaccess';
	$video_htaccess    = $upload_dir['basedir'] . '/bb_videos/.htaccess';
	// @bbwt-com-end addons-media

	if ( ! class_exists( '\WP_Filesystem_Direct' ) ) {
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
	}

	$wp_files_system = new \WP_Filesystem_Direct( array() );

	if ( file_exists( $media_htaccess ) ) {
		$wp_files_system->delete( $media_htaccess, false, 'f' );
	}

	// @bbwt-com-start addons-media
	if ( file_exists( $document_htaccess ) ) {
		$wp_files_system->delete( $document_htaccess, false, 'f' );
	}

	if ( file_exists( $video_htaccess ) ) {
		$wp_files_system->delete( $video_htaccess, false, 'f' );
	}
	// @bbwt-com-end addons-media
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_7_7' ) && ! function_exists( 'bb_update_to_1_7_7' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_7_7()}.
	 *
	 * @deprecated Use bboss_update_to_1_7_7() instead.
	 */
	function bb_update_to_1_7_7() {
		return bboss_update_to_1_7_7();
	}
}
// @bbwt-com-end compat-layer


function bboss_update_default_doc_extensions() {

	$get_extensions = bboss_get_option( 'bp_document_extensions_support', array() );

	// $changed_array = array(
	// 'bb_doc_52'   => array(
	// 'description' => '7z Archive XYZ',
	// )
	// );
	//
	//
	// if ( !empty( $changed_array ) ) {
	// foreach ( $changed_array as $k => $v ) {
	// if ( array_key_exists( $k, $get_extensions ) ) {
	// $extension = $get_extensions[$k];
	// $get_extensions[$k] = array_replace( $extension, $v );
	// } else {
	// For newly add key.
	// $get_extensions[$k] = $v;
	// }
	// }
	// }
	//
	// $removed_array = array(
	// 'bb_doc_51'
	// );
	//
	// if ( !empty( $removed_array ) ) {
	// foreach (  $removed_array as $key ) {
	// unset( $get_extensions[$key] );
	// }
	//
	// }

	// bp_update_option( 'bp_document_extensions_support', $get_extensions );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_default_doc_extensions' ) && ! function_exists( 'bp_update_default_doc_extensions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_default_doc_extensions()}.
	 *
	 * @deprecated Use bboss_update_default_doc_extensions() instead.
	 */
	function bp_update_default_doc_extensions() {
		return bboss_update_default_doc_extensions();
	}
}
// @bbwt-com-end compat-layer



/**
 * 1.2.3 update routine.
 *
 * @since BuddyBoss 1.2.3
 */
function bboss_update_to_1_2_3() {
	bboss_add_option( '_bp_ignore_deprecated_code', false );

	// Fix current forums media privacy to 'forums'.
	bboss_core_fix_forums_media();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_2_3' ) && ! function_exists( 'bb_update_to_1_2_3' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_2_3()}.
	 *
	 * @deprecated Use bboss_update_to_1_2_3() instead.
	 */
	function bb_update_to_1_2_3() {
		return bboss_update_to_1_2_3();
	}
}
// @bbwt-com-end compat-layer


/**
 * Updates the component field for new_members type.
 *
 * @since BuddyPress 2.2.0
 *
 * @global wpdb $wpdb WordPress database abstraction object.
 */
function bboss_migrate_new_member_activity_component() {
	global $wpdb;
	$bp = bboss();

	// Update the component for the new_member type.
	$wpdb->update(
		// Activity table.
		$bp->members->table_name_last_activity,
		array(
			'component' => $bp->members->id,
		),
		array(
			'component' => 'xprofile',
			'type'      => 'new_member',
		),
		// Data sanitization format.
		array(
			'%s',
		),
		// WHERE sanitization format.
		array(
			'%s',
			'%s',
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_migrate_new_member_activity_component' ) && ! function_exists( 'bp_migrate_new_member_activity_component' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_migrate_new_member_activity_component()}.
	 *
	 * @deprecated Use bboss_migrate_new_member_activity_component() instead.
	 */
	function bp_migrate_new_member_activity_component() {
		return bboss_migrate_new_member_activity_component();
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove all hidden friendship activities.
 *
 * @since BuddyPress 2.2.0
 */
function bboss_cleanup_friendship_activities() {
	bboss_activity_delete(
		array(
			'component'     => bboss()->friends->id,
			'type'          => 'friendship_created',
			'hide_sitewide' => true,
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_cleanup_friendship_activities' ) && ! function_exists( 'bp_cleanup_friendship_activities' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_cleanup_friendship_activities()}.
	 *
	 * @deprecated Use bboss_cleanup_friendship_activities() instead.
	 */
	function bp_cleanup_friendship_activities() {
		return bboss_cleanup_friendship_activities();
	}
}
// @bbwt-com-end compat-layer


/**
 * Update WP pages so that their post_title matches the legacy component directory title.
 *
 * As of 2.7.0, component directory titles come from the `post_title` attribute of the corresponding WP post object,
 * instead of being hardcoded. To ensure that directory titles don't change for existing installations, we update these
 * WP posts with the formerly hardcoded titles.
 *
 * @since BuddyPress 2.7.0
 */
function bboss_migrate_directory_page_titles() {
	$bp_pages = bboss_core_get_directory_page_ids( 'all' );

	$default_titles = bboss_core_get_directory_page_default_titles();

	$legacy_titles = array(
		'activity' => __( 'Site-Wide Activity', 'buddyboss' ),
		'blogs'    => __( 'Sites', 'buddyboss' ),
		'groups'   => __( 'Groups', 'buddyboss' ),
		'members'  => __( 'Members', 'buddyboss' ),
	);

	foreach ( $bp_pages as $component => $page_id ) {
		if ( ! isset( $legacy_titles[ $component ] ) ) {
			continue;
		}

		$page = get_post( $page_id );
		if ( ! $page ) {
			continue;
		}

		// If the admin has changed the default title, don't touch it.
		if ( isset( $default_titles[ $component ] ) && $default_titles[ $component ] !== $page->post_title ) {
			continue;
		}

		// If the saved page title is the same as the legacy title, there's nothing to do.
		if ( $legacy_titles[ $component ] == $page->post_title ) {
			continue;
		}

		// Update the page with the legacy title.
		wp_update_post(
			array(
				'ID'         => $page_id,
				'post_title' => $legacy_titles[ $component ],
			)
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_migrate_directory_page_titles' ) && ! function_exists( 'bp_migrate_directory_page_titles' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_migrate_directory_page_titles()}.
	 *
	 * @deprecated Use bboss_migrate_directory_page_titles() instead.
	 */
	function bp_migrate_directory_page_titles() {
		return bboss_migrate_directory_page_titles();
	}
}
// @bbwt-com-end compat-layer


/**
 * Redirect user to BP's What's New page on first page load after activation.
 *
 * @since BuddyPress 1.7.0
 *
 * @internal Used internally to redirect BuddyPress to the about page on activation.
 */
function bboss_add_activation_redirect() {

	// Bail if activating from network, or bulk.
	if ( isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.
		return;
	}

	// Install the API cache table on plugin activation if mu file was found.
	if ( class_exists( '\BuddyBoss\Performance\Performance' ) ) {
		\BuddyBoss\Performance\Performance::instance()->on_activation();
	}

	// Record that this is a new installation, so we show the right
	// welcome message.
	if ( bboss_is_install() ) {
		set_transient( '_bp_is_new_install', true, 30 );
	}

	// Check in Current DB having a below 2 options are saved for the BBPress Topic & Topic Reply previously.
	$topic_slug         = get_option( '_bbp_topic_slug' );
	$topic_tag_slug     = get_option( '_bbp_topic_tag_slug' );
	$topic_archive_slug = get_option( '_bbp_topic_archive_slug' );

	if ( empty( $topic_slug ) ) {

		// Check if there is any topics their in DB.
		$topics = get_posts(
			array(
				'post_type'              => 'topic',
				'numberposts'            => 1,
				'suppress_filters'       => false,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		// If found the topics then go ahead, on the first activation only.
		// This function stores `_bbp_topic_archive_slug` further down on every
		// activation that finds no stored topic slug. So a stored archive slug
		// next to a missing topic slug means the plugin was active on this site
		// before and its discussions were created with the plugin's own default
		// slug: switching it now would move their links.
		if ( ! empty( $topics ) && empty( $topic_archive_slug ) ) {

			// Topics found so set the _bbp_topic_slug to "topic" instead of "discussion" otherwise it will create the issue who used previously BBPress.
			update_option( '_bbp_topic_slug', 'topic' );

			// Set Flag to enable Forums default.
			update_option( 'bbp_set_forum_to_default', 'yes' );

			// Get current active component.
			$bp_active_components = get_option( 'bp-active-components', array() );

			if ( ! in_array( 'forums', $bp_active_components ) ) {

				// Add Forums to current components.
				$bp_active_components['forums'] = 1;

				// Set the forums to in DB.
				bboss_update_option( 'bp-active-components', $bp_active_components );

			}

			// If Forums page is not set.
			$option = bboss_get_option( '_bbp_root_slug_custom_slug', '' );
			if ( '' === $option ) {

				$default_title = bboss_core_get_directory_page_default_titles();
				$title         = ( isset( $default_title['new_forums_page'] ) ) ? $default_title['new_forums_page'] : '';

				$new_page = array(
					'post_title'     => $title,
					'post_status'    => 'publish',
					'post_author'    => bboss_loggedin_user_id(),
					'post_type'      => 'page',
					'comment_status' => 'closed',
					'ping_status'    => 'closed',
				);

				// Create Forums Page.
				$page_id = wp_insert_post( $new_page );

				bboss_update_option( '_bbp_root_slug_custom_slug', $page_id );
				$slug = get_page_uri( $page_id );

				// Set BBPress root Slug.
				bboss_update_option( '_bbp_root_slug', urldecode( $slug ) );

			}

			// Reset the permalink.
			bboss_update_option( 'rewrite_rules', '' );

		}

		if ( empty( $topic_archive_slug ) ) {
			update_option( '_bbp_topic_archive_slug', 'topics' );
		}

		if ( empty( $topic_tag_slug ) ) {
			// Tags found so set the _bbp_topic_tag_slug to "topic-reply" instead of "discussion-reply" otherwise it will create the issue who used previously BBPress.
			update_option( '_bbp_topic_tag_slug', 'topic-tag' );

		}
	}

	bboss_remove_deleted_user_last_activities();

	// Add the transient to redirect.
	set_transient( '_bp_activation_redirect', true, 30 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_add_activation_redirect' ) && ! function_exists( 'bp_add_activation_redirect' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_add_activation_redirect()}.
	 *
	 * @deprecated Use bboss_add_activation_redirect() instead.
	 */
	function bp_add_activation_redirect() {
		return bboss_add_activation_redirect();
	}
}
// @bbwt-com-end compat-layer


/** Signups *******************************************************************/

/**
 * Check if the signups table needs to be created or upgraded.
 *
 * @since BuddyPress 2.0.0
 *
 * @global wpdb $wpdb WordPress database abstraction object.
 */
function bboss_core_maybe_install_signups() {
	global $wpdb;

	// The table to run queries against.
	$signups_table = $wpdb->base_prefix . 'signups';

	// Suppress errors because users shouldn't see what happens next.
	$old_suppress = $wpdb->suppress_errors();

	// Never use bp_core_get_table_prefix() for any global users tables.
	$table_exists = (bool) $wpdb->get_results( "DESCRIBE {$signups_table};" );

	// Table already exists, so maybe upgrade instead?
	if ( true === $table_exists ) {

		// Look for the 'signup_id' column.
		$column_exists = $wpdb->query( "SHOW COLUMNS FROM {$signups_table} LIKE 'signup_id'" );

		// 'signup_id' column doesn't exist, so run the upgrade
		if ( empty( $column_exists ) ) {
			bboss_core_upgrade_signups();
		}

		// Table does not exist, and we are a single site, so install the multisite
		// signups table using WordPress core's database schema.
	} elseif ( ! is_multisite() ) {
		bboss_core_install_signups();
	}

	// Restore previous error suppression setting.
	$wpdb->suppress_errors( $old_suppress );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_maybe_install_signups' ) && ! function_exists( 'bp_core_maybe_install_signups' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_maybe_install_signups()}.
	 *
	 * @deprecated Use bboss_core_maybe_install_signups() instead.
	 */
	function bp_core_maybe_install_signups() {
		return bboss_core_maybe_install_signups();
	}
}
// @bbwt-com-end compat-layer


/** Activation Actions ********************************************************/

/**
 * Fire activation hooks and events.
 *
 * Runs on BuddyPress activation.
 *
 * @since BuddyPress 1.6.0
 * @since BuddyBoss 3.8.3 No longer clears the `theme_roots` transient, as the plugin registers no theme
 *                              directory. Deletes the unused `_bp_retain_bp_default` option.
 */
function bboss_activation() {

	// Remove the legacy bp-default flag. Nothing reads it since BuddyBoss stopped registering a theme directory.
	delete_site_option( '_bp_retain_bp_default' );
	bboss_delete_option( '_bp_retain_bp_default' );

	// Add options.
	bboss_add_options();

	/**
	 * Fires during the activation of BuddyPress.
	 *
	 * Use as of 1.6.0.
	 *
	 * @since BuddyPress 1.6.0
	 */
	do_action( 'bp_activation' );

	// @deprecated as of 1.6.0
	do_action( 'bp_loader_activate' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activation' ) && ! function_exists( 'bp_activation' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activation()}.
	 *
	 * @deprecated Use bboss_activation() instead.
	 */
	function bp_activation() {
		return bboss_activation();
	}
}
// @bbwt-com-end compat-layer


/**
 * Fire deactivation hooks and events.
 *
 * Runs on BuddyPress deactivation.
 *
 * @since BuddyPress 1.6.0
 * @since BuddyBoss 3.8.3 No longer switches the active theme. A plugin must not change the theme without the admin's action.
 * @since BuddyBoss 3.8.3 No longer clears the `theme_roots` transient, as the plugin registers no theme directory.
 */
function bboss_deactivation() {

	/**
	 * Fires during the deactivation of BuddyPress.
	 *
	 * Use as of 1.6.0.
	 *
	 * @since BuddyPress 1.6.0
	 */
	do_action( 'bp_deactivation' );

	// @deprecated as of 1.6.0
	do_action( 'bp_loader_deactivate' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_deactivation' ) && ! function_exists( 'bp_deactivation' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_deactivation()}.
	 *
	 * @deprecated Use bboss_deactivation() instead.
	 */
	function bp_deactivation() {
		return bboss_deactivation();
	}
}
// @bbwt-com-end compat-layer


/**
 * Fire uninstall hook.
 *
 * Runs when uninstalling BuddyPress.
 *
 * @since BuddyPress 1.6.0
 */
function bboss_uninstall() {

	/**
	 * Fires during the uninstallation of BuddyPress.
	 *
	 * @since BuddyPress 1.6.0
	 */
	do_action( 'bp_uninstall' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_uninstall' ) && ! function_exists( 'bp_uninstall' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_uninstall()}.
	 *
	 * @deprecated Use bboss_uninstall() instead.
	 */
	function bp_uninstall() {
		return bboss_uninstall();
	}
}
// @bbwt-com-end compat-layer


/**
 * Update activity favorites data
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_core_update_activity_favorites() {
	if ( bboss_is_active( 'activity' ) ) {
		bboss_activity_favorites_upgrade_data();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_update_activity_favorites' ) && ! function_exists( 'bp_core_update_activity_favorites' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_update_activity_favorites()}.
	 *
	 * @deprecated Use bboss_core_update_activity_favorites() instead.
	 */
	function bp_core_update_activity_favorites() {
		return bboss_core_update_activity_favorites();
	}
}
// @bbwt-com-end compat-layer


/**
 * Fix media activities
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_core_fix_media_activities() {
	if ( bboss_is_active( 'activity' ) ) {
		bboss_activity_media_fix_data();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_fix_media_activities' ) && ! function_exists( 'bp_core_fix_media_activities' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_fix_media_activities()}.
	 *
	 * @deprecated Use bboss_core_fix_media_activities() instead.
	 */
	function bp_core_fix_media_activities() {
		return bboss_core_fix_media_activities();
	}
}
// @bbwt-com-end compat-layer


/**
 * 1.2.8 update routine.
 *
 * @since BuddyBoss 1.2.9
 */
function bboss_update_to_1_2_9() {
	bboss_core_install_group_message_email();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_2_9' ) && ! function_exists( 'bp_update_to_1_2_9' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_2_9()}.
	 *
	 * @deprecated Use bboss_update_to_1_2_9() instead.
	 */
	function bp_update_to_1_2_9() {
		return bboss_update_to_1_2_9();
	}
}
// @bbwt-com-end compat-layer


/**
 * Fix forums media
 *
 * @since BuddyBoss 1.2.3
 */
function bboss_core_fix_forums_media() {
	if ( bboss_is_active( 'forums' ) && bboss_is_active( 'media' ) ) {
		bboss_bbp_fix_forums_media();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_fix_forums_media' ) && ! function_exists( 'bp_core_fix_forums_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_fix_forums_media()}.
	 *
	 * @deprecated Use bboss_core_fix_forums_media() instead.
	 */
	function bp_core_fix_forums_media() {
		return bboss_core_fix_forums_media();
	}
}
// @bbwt-com-end compat-layer


function bboss_update_to_1_3_0() {
	bboss_core_install_private_messaging();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_3_0' ) && ! function_exists( 'bp_update_to_1_3_0' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_3_0()}.
	 *
	 * @deprecated Use bboss_update_to_1_3_0() instead.
	 */
	function bp_update_to_1_3_0() {
		return bboss_update_to_1_3_0();
	}
}
// @bbwt-com-end compat-layer


/**
 * 1.3.5 update routine.
 *
 * - Create the invitations table.
 * - Migrate requests and invitations to the new table.
 */
function bboss_update_to_1_3_5() {
	bboss_core_install_invitations();

	if ( bboss_is_active( 'groups' ) ) {
		bboss_groups_migrate_invitations();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_3_5' ) && ! function_exists( 'bb_update_to_1_3_5' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_3_5()}.
	 *
	 * @deprecated Use bboss_update_to_1_3_5() instead.
	 */
	function bb_update_to_1_3_5() {
		return bboss_update_to_1_3_5();
	}
}
// @bbwt-com-end compat-layer


/**
 * Fix message media showing in group photos tab.
 *
 * @since BuddyBoss 1.5.5
 */
function bboss_update_to_1_5_5() {

	global $wpdb;
	$bp = bboss();

	// Reset the message media to group_id to 0, activity_id to 0, album_id to 0 as it's never associated with the groups, activity and album.
	$wpdb->query( $wpdb->prepare( "UPDATE {$bp->media->table_name} SET `group_id`= 0, `activity_id`= 0, `album_id`= 0 WHERE privacy = %s and ( group_id > 0 OR activity_id > 0 OR album_id > 0 )", 'message' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_5_5' ) && ! function_exists( 'bp_update_to_1_5_5' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_5_5()}.
	 *
	 * @deprecated Use bboss_update_to_1_5_5() instead.
	 */
	function bp_update_to_1_5_5() {
		return bboss_update_to_1_5_5();
	}
}
// @bbwt-com-end compat-layer


/**
 * Create Moderation emails.
 *
 * @since BuddyBoss 1.5.6
 */
function bboss_update_to_1_5_6() {
	bboss_core_install_moderation_emails();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_5_6' ) && ! function_exists( 'bb_update_to_1_5_6' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_5_6()}.
	 *
	 * @deprecated Use bboss_update_to_1_5_6() instead.
	 */
	function bb_update_to_1_5_6() {
		return bboss_update_to_1_5_6();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Add new video support to document extensions.
 *
 * @since BuddyBoss 1.7.0
 */
add_filter(
	'bp_media_allowed_document_type',
	function ( $extensions ) {
		$changed_array = array(
			'bb_doc_77' => array(
				'extension'   => '.mp4',
				'mime_type'   => 'video/mp4',
				'description' => __( 'MP4', 'buddyboss' ),
				'is_default'  => 1,
				'is_active'   => 1,
				'icon'        => '',
			),
			'bb_doc_78' => array(
				'extension'   => '.webm',
				'mime_type'   => 'video/webm',
				'description' => __( 'WebM', 'buddyboss' ),
				'is_default'  => 1,
				'is_active'   => 1,
				'icon'        => '',
			),
			'bb_doc_79' => array(
				'extension'   => '.ogg',
				'mime_type'   => 'video/ogg',
				'description' => __( 'Ogg', 'buddyboss' ),
				'is_default'  => 1,
				'is_active'   => 1,
				'icon'        => '',
			),
			'bb_doc_80' => array(
				'extension'   => '.mov',
				'mime_type'   => 'video/quicktime',
				'description' => __( 'Quicktime', 'buddyboss' ),
				'is_default'  => 1,
				'is_active'   => 1,
				'icon'        => '',
			),
		);

		$extensions = array_merge( $extensions, $changed_array );

		return $extensions;
	}
);
// @bbwt-com-end addons-media

/**
 * Migration for activity setting feed comments.
 * Enable all custom post type comments when the default post type comments are enable.
 *
 * @since BuddyBoss 1.7.2
 *
 * @uses bboss_feed_post_types()                    Get all post types.
 * @uses bboss_post_type_feed_option_name()         Option key for individual post type.
 * @uses bboss_post_type_feed_comment_option_name() Option key for individual post type comment.
 * @uses bboss_is_post_type_feed_enable()           Checks if post type feed is enabled.
 *
 * @return void
 */
function bboss_update_to_1_7_2_activity_setting_feed_comments_migration() {
	$custom_post_types = bboss_feed_post_types();

	// Run over all custom post type.
	foreach ( $custom_post_types as $post_type ) {
		// Post type option name.
		$pt_opt_name = bboss_post_type_feed_option_name( $post_type );

		// Post type comment option name.
		$ptc_opt_name = bboss_post_type_feed_comment_option_name( $post_type );

		if ( bboss_is_post_type_feed_enable( $post_type ) ) {
			bboss_update_option( $ptc_opt_name, 1 );
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_7_2_activity_setting_feed_comments_migration' ) && ! function_exists( 'bb_update_to_1_7_2_activity_setting_feed_comments_migration' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_7_2_activity_setting_feed_comments_migration()}.
	 *
	 * @deprecated Use bboss_update_to_1_7_2_activity_setting_feed_comments_migration() instead.
	 */
	function bb_update_to_1_7_2_activity_setting_feed_comments_migration() {
		return bboss_update_to_1_7_2_activity_setting_feed_comments_migration();
	}
}
// @bbwt-com-end compat-layer


/**
 * 1.7.8 update routine.
 * Update forum meta with its associated group id.
 *
 * @since BuddyBoss 1.7.8
 *
 * @return void
 */
function bboss_update_to_1_7_8() {
	// Return, when group or forum component deactive.
	if ( ! bboss_is_active( 'groups' ) || ! bboss_is_active( 'forums' ) ) {
		return;
	}

	// Get all forum associated groups.
	$group_data = bboss_groups_get_groups(
		array(
			'per_page'   => -1,
			'fields'     => 'ids',
			'status'     => array( 'public', 'private', 'hidden' ),
			'meta_query' => array(
				'relation' => 'AND',
				array(
					'key'     => 'forum_id',
					'value'   => 'a:0:{}',
					'compare' => '!=',
				),
				array(
					'key'     => 'forum_id',
					'value'   => '',
					'compare' => '!=',
				),
			),
		)
	);

	$groups = empty( $group_data['groups'] ) ? array() : $group_data['groups'];

	if ( ! empty( $groups ) ) {
		foreach ( $groups as $group_id ) {
			$forum_ids = bboss_groups_get_groupmeta( $group_id, 'forum_id' );

			if ( empty( $forum_ids ) ) {
				continue;
			}

			// Group never contains multiple forums.
			$forum_id  = current( $forum_ids );
			$group_ids = bboss_bbp_get_forum_group_ids( $forum_id );
			$group_ids = empty( $group_ids ) ? array() : $group_ids;

			if ( ! empty( $group_ids ) && in_array( $group_id, $group_ids, true ) ) {
				continue;
			}

			$group_ids[] = $group_id;

			bboss_bbp_update_forum_group_ids( $forum_id, $group_ids );
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_7_8' ) && ! function_exists( 'bb_update_to_1_7_8' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_7_8()}.
	 *
	 * @deprecated Use bboss_update_to_1_7_8() instead.
	 */
	function bb_update_to_1_7_8() {
		return bboss_update_to_1_7_8();
	}
}
// @bbwt-com-end compat-layer


/**
 * update routine.
 * Created new table for bp email queue.
 *
 * @since BuddyBoss 1.8.1
 */
function bboss_update_to_1_8_1() {
	if ( function_exists( 'bboss_email_queue' ) ) {
		// Install email queue table.
		bboss_email_queue()::create_db_table();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_8_1' ) && ! function_exists( 'bb_update_to_1_8_1' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_8_1()}.
	 *
	 * @deprecated Use bboss_update_to_1_8_1() instead.
	 */
	function bb_update_to_1_8_1() {
		return bboss_update_to_1_8_1();
	}
}
// @bbwt-com-end compat-layer


/**
 * update routine.
 * Migrate default cover images from theme option.
 *
 * @since BuddyBoss 1.8.6
 */
function bboss_update_to_1_8_6() {
	global $buddyboss_theme_options;

	// Do not ignore deprecated code for existing installs.
	bboss_add_option( '_bp_ignore_deprecated_code', false );

	// Purge all the cache for API.
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		BuddyBoss\Performance\Cache::instance()->purge_all();
	}

	// Delete custom css transient.
	delete_transient( 'buddyboss_theme_compressed_elementor_custom_css' );

	/* Check if options are empty */
	if ( empty( $buddyboss_theme_options ) ) {
		$buddyboss_theme_options = get_option( 'buddyboss_theme_options', array() );
	}

	$reset_files = $_FILES; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- upgrade routine, not a form request; the superglobals are backed up here and restored after the migration upload.
	$reset_post  = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- upgrade routine, not a form request; the superglobals are backed up here and restored after the migration upload.

	// Set Profile Avatar.
	$show_profile_avatar = bboss_get_option( 'show_avatars' );
	$default_avatar      = bboss_get_option( 'avatar_default', 'mystery' );

	if ( $show_profile_avatar && 'mystery' === $default_avatar ) {
		bboss_update_option( 'bp-profile-avatar-type', 'BuddyBoss' );
		bboss_update_option( 'bp-default-profile-avatar-type', 'buddyboss' );
	} else {
		bboss_update_option( 'bp-profile-avatar-type', 'WordPress' );
	}

	// Set Group Avatar.
	bboss_update_option( 'bp-default-group-avatar-type', 'buddyboss' );

	// Profile Cover.
	bboss_update_option( 'bp-default-profile-cover-type', 'buddyboss' );

	// @bbwt-com-start legacy-fallbacks
	if ( ! bboss_disable_cover_image_uploads() && function_exists( 'buddyboss_theme_get_option' ) && class_exists( 'BBoss_Attachment_Cover_Image' ) ) {

		$temp_profile_cover = bboss_to_1_8_6_upload_temp_cover_file( 'buddyboss_profile_cover_default' );

		if ( isset( $temp_profile_cover['filename'], $temp_profile_cover['path'], $temp_profile_cover['url'] ) && ! empty( $temp_profile_cover['filename'] ) && ! empty( $temp_profile_cover['path'] ) && ! empty( $temp_profile_cover['url'] ) ) {

			add_filter( 'bp_attachments_get_allowed_types', 'bb_to_1_8_6_allow_extension', 10, 2 );
			add_filter( 'bp_attachment_upload_overrides', 'bb_to_1_8_6_change_overrides' );
			add_filter( 'bp_attachments_cover_image_upload_dir', 'bb_to_1_8_6_image_upload_dir', 99 );

			// Upload the file.
			$cover_image_attachment                        = new BBoss_Attachment_Cover_Image();
			$_POST['action']                               = $cover_image_attachment->action;
			$_POST['profile_cover_upload']                 = true;
			$_FILES[ $cover_image_attachment->file_input ] = array(
				'tmp_name' => $temp_profile_cover['path'],
				'name'     => basename( $temp_profile_cover['path'] ),
				'type'     => wp_check_filetype( $temp_profile_cover['url'] )['type'],
				'error'    => 0,
				'size'     => filesize( $temp_profile_cover['path'] ),
			);

			// No error.
			$profile_cover_image = $cover_image_attachment->upload( $_FILES ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- upgrade routine; $_FILES is filled by this function just above, not by a request.

			remove_filter( 'bp_attachments_get_allowed_types', 'bb_to_1_8_6_allow_extension' );
			remove_filter( 'bp_attachment_upload_overrides', 'bb_to_1_8_6_change_overrides' );
			remove_filter( 'bp_attachments_cover_image_upload_dir', 'bb_to_1_8_6_image_upload_dir' );

			if ( ! empty( $profile_cover_image ) && isset( $profile_cover_image['url'] ) ) {
				bboss_update_option( 'bp-default-profile-cover-type', 'custom' );
				bboss_update_option( 'bp-default-custom-profile-cover', $profile_cover_image['url'] );

				if ( ! class_exists( '\WP_Filesystem_Direct' ) ) {
					require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
					require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
				}
				$file_system_direct = new WP_Filesystem_Direct( false );
				$file_system_direct->rmdir( wp_upload_dir()['basedir'] . '/bb-cover', true );

				// Delete option after migration.
				bboss_delete_option( 'buddyboss_profile_cover_default_migration' );

				if ( isset( $buddyboss_theme_options['buddyboss_profile_cover_default'] ) ) {
					add_option( 'bb_platform_profile_cover_default_migration', $buddyboss_theme_options['buddyboss_profile_cover_default'] );
					unset( $buddyboss_theme_options['buddyboss_profile_cover_default'] );
				}
			}

			// Reset POST and FILES request.
			$_FILES = $reset_files;
			$_POST  = $reset_post;
		} else {
			bboss_update_option( 'bp-default-profile-cover-type', 'none' );
		}
	}
	// @bbwt-com-end legacy-fallbacks

	// Group Cover.
	bboss_update_option( 'bp-default-group-cover-type', 'buddyboss' );

	// @bbwt-com-start legacy-fallbacks
	if ( ! bboss_disable_group_cover_image_uploads() && function_exists( 'buddyboss_theme_get_option' ) && class_exists( 'BBoss_Attachment_Cover_Image' ) ) {

		$temp_group_cover = bboss_to_1_8_6_upload_temp_cover_file( 'buddyboss_group_cover_default' );

		if ( isset( $temp_group_cover['filename'], $temp_group_cover['path'], $temp_group_cover['url'] ) && ! empty( $temp_group_cover['filename'] ) && ! empty( $temp_group_cover['path'] ) && ! empty( $temp_group_cover['url'] ) ) {

			add_filter( 'bp_attachments_get_allowed_types', 'bb_to_1_8_6_allow_extension', 10, 2 );
			add_filter( 'bp_attachment_upload_overrides', 'bb_to_1_8_6_change_overrides' );
			add_filter( 'bp_attachments_cover_image_upload_dir', 'bb_to_1_8_6_image_upload_dir', 99 );

			// Upload the file.
			$group_cover_image_attachment                        = new BBoss_Attachment_Cover_Image();
			$_POST['action']                                     = $group_cover_image_attachment->action;
			$_POST['group_cover_upload']                         = true;
			$_FILES[ $group_cover_image_attachment->file_input ] = array(
				'tmp_name' => $temp_group_cover['path'],
				'name'     => basename( $temp_group_cover['path'] ),
				'type'     => wp_check_filetype( $temp_group_cover['url'] )['type'],
				'error'    => 0,
				'size'     => filesize( $temp_group_cover['path'] ),
			);

			// No error.
			$group_cover_image = $group_cover_image_attachment->upload( $_FILES ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- upgrade routine; $_FILES is filled by this function just above, not by a request.

			remove_filter( 'bp_attachments_get_allowed_types', 'bb_to_1_8_6_allow_extension' );
			remove_filter( 'bp_attachment_upload_overrides', 'bb_to_1_8_6_change_overrides' );
			remove_filter( 'bp_attachments_cover_image_upload_dir', 'bb_to_1_8_6_image_upload_dir' );

			if ( ! empty( $group_cover_image ) && isset( $group_cover_image['url'] ) ) {
				bboss_update_option( 'bp-default-group-cover-type', 'custom' );
				bboss_update_option( 'bp-default-custom-group-cover', $group_cover_image['url'] );

				if ( ! class_exists( '\WP_Filesystem_Direct' ) ) {
					require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
					require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
				}
				$file_system_direct = new WP_Filesystem_Direct( false );
				$file_system_direct->rmdir( wp_upload_dir()['basedir'] . '/bb-cover', true );

				// Delete option after migration.
				bboss_delete_option( 'buddyboss_group_cover_default_migration' );

				if ( isset( $buddyboss_theme_options['buddyboss_group_cover_default'] ) ) {
					add_option( 'bb_platform_cover_default_migration', $buddyboss_theme_options['buddyboss_group_cover_default'] );
					unset( $buddyboss_theme_options['buddyboss_group_cover_default'] );
				}
			}

			// Reset POST and FILES request.
			$_FILES = $reset_files;
			$_POST  = $reset_post;
		} else {
			bboss_update_option( 'bp-default-group-cover-type', 'none' );
		}
	}
	// @bbwt-com-end legacy-fallbacks

	if ( ! empty( $buddyboss_theme_options ) ) {
		update_option( 'buddyboss_theme_options', $buddyboss_theme_options );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_8_6' ) && ! function_exists( 'bb_update_to_1_8_6' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_8_6()}.
	 *
	 * @deprecated Use bboss_update_to_1_8_6() instead.
	 */
	function bb_update_to_1_8_6() {
		return bboss_update_to_1_8_6();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start legacy-fallbacks
/**
 * Upload default cover image to temp directory.
 *
 * @since BuddyBoss 1.8.6
 * @since BuddyBoss 3.8.3 The temp folder gets the WordPress directory permissions instead of 0777.
 *
 * @param string $cover_type The option name of cover. 'buddyboss_profile_cover_default' or 'buddyboss_group_cover_default'.
 * @return array Array containing the path, URL, and file name.
 */
function bboss_to_1_8_6_upload_temp_cover_file( $cover_type ) {
	$data = array(
		'filename' => '',
		'path'     => '',
		'url'      => '',
	);

	$default_cover_url = buddyboss_theme_get_option( $cover_type, 'url' );

	if ( empty( $default_cover_url ) ) {
		$bb_default_cover_url = bboss_get_option( $cover_type . '_migration', array() );

		if ( ! empty( $bb_default_cover_url ) && isset( $bb_default_cover_url['url'] ) ) {
			$default_cover_url = $bb_default_cover_url['url'];
		}
	}

	if ( ! empty( $default_cover_url ) ) {

		$upload_dir         = wp_upload_dir();
		$upload_base_url    = $upload_dir['baseurl'];
		$default_cover_path = str_replace( array( set_url_scheme( $upload_base_url, 'https' ), set_url_scheme( $upload_base_url, 'http' ) ), $upload_dir['basedir'], $default_cover_url );
		if ( $default_cover_path === $default_cover_url ) {
			// Not an uploads URL (a theme or plugin image): map it through the content directory. The second URL covers a multisite update that switched to the root site, whose URL is not the one content_url() is built from.
			$content_urls = array( content_url(), trailingslashit( get_site_url() ) . basename( WP_CONTENT_DIR ) );
			foreach ( $content_urls as $content_url ) {
				$default_cover_path = str_replace( array( set_url_scheme( $content_url, 'https' ), set_url_scheme( $content_url, 'http' ) ), untrailingslashit( WP_CONTENT_DIR ), $default_cover_path );
			}
		}
		$upload_dir         = $upload_dir['basedir'];

		// Create temp folder.
		$upload_dir = $upload_dir . '/bb-cover';

		// If folder not exists then create.
		if ( ! is_dir( $upload_dir ) ) {

			// Create temp folder.
			wp_mkdir_p( $upload_dir );

			/*
			 * wp_mkdir_p() copies the permissions of the parent folder, which can be
			 * world-writable. Use the directory permissions WordPress uses instead.
			 */
			if ( is_dir( $upload_dir ) ) {
				if ( ! class_exists( '\WP_Filesystem_Direct' ) ) {
					require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
					require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
				}

				// Same default WordPress gives FS_CHMOD_DIR in WP_Filesystem(); ABSPATH is read for its permissions only, no path is built from it.
				$dir_perms          = defined( 'FS_CHMOD_DIR' ) ? FS_CHMOD_DIR : ( fileperms( ABSPATH ) & 0777 | 0755 );
				$file_system_direct = new WP_Filesystem_Direct( false );
				$file_system_direct->chmod( $upload_dir, $dir_perms );
			}
		}

		if ( is_dir( $upload_dir ) ) {
			$data['filename'] = basename( $default_cover_path );
			$data['path']     = trailingslashit( $upload_dir ) . $data['filename'];
			$data['url']      = trailingslashit( $upload_base_url ) . 'bb-cover/' . $data['filename'];

			if ( ! file_exists( $data['path'] ) ) {
				if ( copy( $default_cover_path, $data['path'] ) ) {
					// Return copied file information.
					return $data;
				}
			}
		}
	}

	return $data;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_to_1_8_6_upload_temp_cover_file' ) && ! function_exists( 'bb_to_1_8_6_upload_temp_cover_file' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_to_1_8_6_upload_temp_cover_file()}.
	 *
	 * @deprecated Use bboss_to_1_8_6_upload_temp_cover_file() instead.
	 */
	function bb_to_1_8_6_upload_temp_cover_file( $cover_type ) {
		return bboss_to_1_8_6_upload_temp_cover_file( $cover_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Allow 'webp' extension to migrate cover images.
 *
 * @since BuddyBoss 1.8.6
 *
 * @param array  $exts List of allowed extensions.
 * @param string $type The requested file type.
 * @return array List of allowed extensions.
 */
function bboss_to_1_8_6_allow_extension( $exts, $type ) {
	$exts[] = 'webp';
	return $exts;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_to_1_8_6_allow_extension' ) && ! function_exists( 'bb_to_1_8_6_allow_extension' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_to_1_8_6_allow_extension()}.
	 *
	 * @deprecated Use bboss_to_1_8_6_allow_extension() instead.
	 */
	function bb_to_1_8_6_allow_extension( $exts, $type ) {
		return bboss_to_1_8_6_allow_extension( $exts, $type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Disallow to check 'action' param when migrate cover images.
 *
 * @since BuddyBoss 1.8.6
 *
 * @param array $overrides The wp_handle_upload overrides.
 * @return array The wp_handle_upload overrides.
 */
function bboss_to_1_8_6_change_overrides( $overrides ) {
	$overrides['test_form'] = false;
	return $overrides;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_to_1_8_6_change_overrides' ) && ! function_exists( 'bb_to_1_8_6_change_overrides' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_to_1_8_6_change_overrides()}.
	 *
	 * @deprecated Use bboss_to_1_8_6_change_overrides() instead.
	 */
	function bb_to_1_8_6_change_overrides( $overrides ) {
		return bboss_to_1_8_6_change_overrides( $overrides );
	}
}
// @bbwt-com-end compat-layer


/**
 * Gets the upload dir array for cover photos.
 *
 * @since BuddyBoss 1.8.6
 *
 * @return array See wp_upload_dir().
 */
function bboss_to_1_8_6_image_upload_dir( $args ) {
	// Set the subdir.
	$subdir = '/members/0/cover-image';
	if ( isset( $_POST['group_cover_upload'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- flag set by bb_update_to_1_8_6(), not by a request.
		$subdir = '/groups/0/cover-image';
	}

	$upload_dir = bboss_attachments_uploads_dir_get();

	return array(
		'path'    => $upload_dir['basedir'] . $subdir,
		'url'     => set_url_scheme( $upload_dir['baseurl'] ) . $subdir,
		'subdir'  => $subdir,
		'basedir' => $upload_dir['basedir'],
		'baseurl' => set_url_scheme( $upload_dir['baseurl'] ),
		'error'   => false,
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_to_1_8_6_image_upload_dir' ) && ! function_exists( 'bb_to_1_8_6_image_upload_dir' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_to_1_8_6_image_upload_dir()}.
	 *
	 * @deprecated Use bboss_to_1_8_6_image_upload_dir() instead.
	 */
	function bb_to_1_8_6_image_upload_dir( $args ) {
		return bboss_to_1_8_6_image_upload_dir( $args );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end legacy-fallbacks

/**
 * Clear the scheduled cron job of symlink.
 *
 * @since BuddyBoss 1.9.0.1
 *
 * @return void
 */
function bboss_update_to_1_9_0_1() {
	// @bbwt-com-start addons-media
	wp_clear_scheduled_hook( 'bb_bb_video_deleter_older_symlink_hook' );
	wp_clear_scheduled_hook( 'bb_bb_document_deleter_older_symlink_hook' );
	// @bbwt-com-end addons-media
	wp_clear_scheduled_hook( 'bb_bb_media_deleter_older_symlink_hook' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_9_0_1' ) && ! function_exists( 'bb_update_to_1_9_0_1' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_9_0_1()}.
	 *
	 * @deprecated Use bboss_update_to_1_9_0_1() instead.
	 */
	function bb_update_to_1_9_0_1() {
		return bboss_update_to_1_9_0_1();
	}
}
// @bbwt-com-end compat-layer


/**
 * Update routine.
 * Migrate the cover sizes from the theme option.
 *
 * @since BuddyBoss 1.9.1
 */
function bboss_update_to_1_9_1() {
	// Display plugin update notice.
	update_option( '_bb_is_update', true );

	// If enabled follow component then return follow as primary action.
	$primary_action    = '';
	$follow_is_primary = true;
	// @bbwt-com-start paid-extras
	$follow_is_primary = ! function_exists( 'bb_platform_pro' );
	// @bbwt-com-end paid-extras
	if ( $follow_is_primary && function_exists( 'bboss_is_active' ) && bboss_is_active( 'activity' ) && function_exists( 'bboss_is_activity_follow_active' ) && bboss_is_activity_follow_active() ) {
		$primary_action = 'follow';
	}
	bboss_update_option( 'bb-member-profile-primary-action', $primary_action );

	if ( ! function_exists( 'buddyboss_theme' ) ) {
		return;
	}

	// Get BuddyBoss theme options.
	global $buddyboss_theme_options;

	// Get BuddyBoss theme version.
	$bb_theme_version = wp_get_theme()->get( 'Version' );

	// Check the theme already upto date or not.
	if ( function_exists( 'buddyboss_theme' ) && version_compare( $bb_theme_version, '1.8.7', '>=' ) ) {
		return;
	}

	// Check if options are empty.
	if ( empty( $buddyboss_theme_options ) ) {
		$buddyboss_theme_options = bboss_get_option( 'buddyboss_theme_options', array() );
	}

	if ( ! empty( $buddyboss_theme_options ) ) {
		bboss_update_option( 'old_buddyboss_theme_options_1_8_7', $buddyboss_theme_options );
	}

	// @bbwt-com-start paid-extras
	$profile_cover_width  = $buddyboss_theme_options['buddyboss_profile_cover_width'] ?? bboss_get_option( 'buddyboss_profile_cover_width' );
	$profile_cover_height = $buddyboss_theme_options['buddyboss_profile_cover_height'] ?? bboss_get_option( 'buddyboss_profile_cover_height' );
	$group_cover_width    = $buddyboss_theme_options['buddyboss_group_cover_width'] ?? bboss_get_option( 'buddyboss_group_cover_width' );
	$group_cover_height   = $buddyboss_theme_options['buddyboss_group_cover_height'] ?? bboss_get_option( 'buddyboss_group_cover_height' );

	if ( ! empty( $profile_cover_width ) ) {
		bboss_delete_option( 'bb-pro-cover-profile-width' );
		bboss_add_option( 'bb-pro-cover-profile-width', $profile_cover_width );
	}

	if ( ! empty( $profile_cover_height ) ) {
		bboss_delete_option( 'bb-pro-cover-profile-height' );
		bboss_add_option( 'bb-pro-cover-profile-height', $profile_cover_height );
	}

	if ( ! empty( $group_cover_width ) ) {
		bboss_delete_option( 'bb-pro-cover-group-width' );
		bboss_add_option( 'bb-pro-cover-group-width', $group_cover_width );
	}

	if ( ! empty( $group_cover_height ) ) {
		bboss_delete_option( 'bb-pro-cover-group-height' );
		bboss_add_option( 'bb-pro-cover-group-height', $group_cover_height );
	}
	// @bbwt-com-end paid-extras
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_9_1' ) && ! function_exists( 'bb_update_to_1_9_1' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_9_1()}.
	 *
	 * @deprecated Use bboss_update_to_1_9_1() instead.
	 */
	function bb_update_to_1_9_1() {
		return bboss_update_to_1_9_1();
	}
}
// @bbwt-com-end compat-layer


/**
 * Update routine.
 *
 * @since BuddyBoss 1.9.3
 */
function bboss_update_to_1_9_3() {

	// Update the email situation labels.
	bboss_core_update_email_situation_labels();

	// Update the users settings.
	bboss_core_update_user_settings();

	// Installed missing emails.
	bboss_admin_install_emails();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_1_9_3' ) && ! function_exists( 'bb_update_to_1_9_3' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_1_9_3()}.
	 *
	 * @deprecated Use bboss_update_to_1_9_3() instead.
	 */
	function bb_update_to_1_9_3() {
		return bboss_update_to_1_9_3();
	}
}
// @bbwt-com-end compat-layer


/**
 * Update the email situation labels.
 *
 * @since BuddyBoss 1.9.3
 */
function bboss_core_update_email_situation_labels() {

	$email_situation_labels = array(
		'activity-at-message'          => esc_html__( 'A member is mentioned in an activity post', 'buddyboss' ),
		'groups-at-message'            => esc_html__( 'A member is mentioned in a group activity post', 'buddyboss' ),
		'zoom-scheduled-meeting-email' => esc_html__( 'A Zoom meeting is scheduled in a group', 'buddyboss' ),
		'zoom-scheduled-webinar-email' => esc_html__( 'A Zoom webinar is scheduled in a group', 'buddyboss' ),
	);

	foreach ( $email_situation_labels as $situation_slug => $situation_label ) {
		$situation_term = get_term_by( 'slug', $situation_slug, bboss_get_email_tax_type() );

		if ( ! empty( $situation_term ) && $situation_term->term_id ) {
			wp_update_term(
				(int) $situation_term->term_id,
				bboss_get_email_tax_type(),
				array(
					'description' => $situation_label,
				)
			);
		}
	}

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_update_email_situation_labels' ) && ! function_exists( 'bb_core_update_email_situation_labels' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_update_email_situation_labels()}.
	 *
	 * @deprecated Use bboss_core_update_email_situation_labels() instead.
	 */
	function bb_core_update_email_situation_labels() {
		return bboss_core_update_email_situation_labels();
	}
}
// @bbwt-com-end compat-layer


/**
 * Update the users settings.
 *
 * @since BuddyBoss 1.9.3
 */
function bboss_core_update_user_settings() {
	global $bp_background_updater;

	$user_ids = get_users(
		array(
			'fields'     => 'ids',
			'meta_query' => array(
				array(
					'key'     => 'last_activity',
					'compare' => 'EXISTS',
				),
			),
		)
	);

	if ( empty( $user_ids ) ) {
		return;
	}

	foreach ( array_chunk( $user_ids, 200 ) as $chunk ) {
		$bp_background_updater->data(
			array(
				array(
					'callback' => 'bboss_migrate_notification_preferences',
					'args'     => array( $chunk ),
				),
			)
		);

		$bp_background_updater->save()->schedule_event();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_update_user_settings' ) && ! function_exists( 'bb_core_update_user_settings' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_update_user_settings()}.
	 *
	 * @deprecated Use bboss_core_update_user_settings() instead.
	 */
	function bb_core_update_user_settings() {
		return bboss_core_update_user_settings();
	}
}
// @bbwt-com-end compat-layer


/**
 * Migrate notification preferences.
 *
 * @since BuddyBoss 1.9.3
 *
 * @param array $user_ids Array of user ids.
 *
 * @return void
 */
function bboss_migrate_notification_preferences( $user_ids ) {
	$all_keys = bboss_preferences_key_maps();

	if ( empty( $user_ids ) || empty( $all_keys ) ) {
		return;
	}

	foreach ( $user_ids as $user_id ) {
		foreach ( $all_keys as $old_key => $new_key ) {
			$old_key = str_replace( array( '_0', '_1' ), '', $old_key );
			if ( metadata_exists( 'user', $user_id, $old_key ) ) {
				$old_val = get_user_meta( $user_id, $old_key, true );
				update_user_meta( $user_id, $new_key, $old_val );
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_migrate_notification_preferences' ) && ! function_exists( 'migrate_notification_preferences' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_migrate_notification_preferences()}.
	 *
	 * @deprecated Use bboss_migrate_notification_preferences() instead.
	 */
	function migrate_notification_preferences( $user_ids ) {
		return bboss_migrate_notification_preferences( $user_ids );
	}
}
// @bbwt-com-end compat-layer


/**
 * Update moderation tables.
 *
 * @since BuddyBoss 2.1.1
 */
function bboss_update_to_2_1_1() {
	bboss_moderation_add_user_report_column();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_1_1' ) && ! function_exists( 'bb_update_to_2_1_1' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_1_1()}.
	 *
	 * @deprecated Use bboss_update_to_2_1_1() instead.
	 */
	function bb_update_to_2_1_1() {
		return bboss_update_to_2_1_1();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to add user report column in moderation for user report.
 *
 * @since BuddyBoss 2.1.1
 */
function bboss_moderation_add_user_report_column() {

	global $wpdb;

	$row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE table_name = '{$wpdb->base_prefix}bp_moderation' AND column_name = 'user_report'" ); //phpcs:ignore

	if ( empty( $row ) ) {
		$wpdb->query( "ALTER TABLE {$wpdb->base_prefix}bp_moderation ADD user_report TINYINT NULL DEFAULT '0'" ); //phpcs:ignore
	}

	$row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE table_name = '{$wpdb->base_prefix}bp_suspend' AND column_name = 'user_report'" ); //phpcs:ignore

	if ( empty( $row ) ) {
		$wpdb->query( "ALTER TABLE {$wpdb->base_prefix}bp_suspend ADD user_report TINYINT NULL DEFAULT '0'" ); //phpcs:ignore
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_moderation_add_user_report_column' ) && ! function_exists( 'bb_moderation_add_user_report_column' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_moderation_add_user_report_column()}.
	 *
	 * @deprecated Use bboss_moderation_add_user_report_column() instead.
	 */
	function bb_moderation_add_user_report_column() {
		return bboss_moderation_add_user_report_column();
	}
}
// @bbwt-com-end compat-layer


/**
 * Migrate group member meta table, is_deleted column in messages table and migrate existing email templates.
 *
 * @since BuddyBoss 2.1.4
 */
function bboss_update_to_2_1_4() {

	// Do not ignore deprecated code for existing installs.
	bboss_update_option( '_bp_ignore_deprecated_code', false );

	// Create 'bp_groups_membermeta' table.
	if ( bboss_is_active( 'groups' ) ) {
		bboss_core_install_groups();
	}

	// Create 'bp_invitations_invitemeta' table.
	bboss_core_install_invitations();

	// Add 'is_deleted' column in 'bp_messages_messages' table.
	bboss_messages_add_is_deleted_column();

	// Migrate the 'bp_messages_deleted' value from 'wp_bp_messages_meta' table to 'is_deleted' column in 'bp_messages_messages' table.
	bboss_messages_migrate_is_deleted_column();

	// For existing customer set default values for Messaging Notifications metabox.
	bboss_set_default_value_for_messaging_notifications_metabox();

	// Update the messages email templates.
	bboss_migrate_messages_email_templates();

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_1_4' ) && ! function_exists( 'bb_update_to_2_1_4' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_1_4()}.
	 *
	 * @deprecated Use bboss_update_to_2_1_4() instead.
	 */
	function bb_update_to_2_1_4() {
		return bboss_update_to_2_1_4();
	}
}
// @bbwt-com-end compat-layer


/**
 * Add 'is_deleted' column to bp_messages table.
 *
 * @since BuddyBoss 2.1.4
 *
 * @return void
 */
function bboss_messages_add_is_deleted_column() {
	global $wpdb;

	// Add 'is_deleted' column in 'bp_messages_messages' table.
	$row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE table_name = '{$wpdb->base_prefix}bp_messages_messages' AND column_name = 'is_deleted'" ); //phpcs:ignore

	if ( empty( $row ) ) {
		$wpdb->query( "ALTER TABLE {$wpdb->base_prefix}bp_messages_messages ADD `is_deleted` TINYINT( 1 ) NOT NULL DEFAULT '0' AFTER `message`" ); //phpcs:ignore
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_messages_add_is_deleted_column' ) && ! function_exists( 'bb_messages_add_is_deleted_column' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_messages_add_is_deleted_column()}.
	 *
	 * @deprecated Use bboss_messages_add_is_deleted_column() instead.
	 */
	function bb_messages_add_is_deleted_column() {
		return bboss_messages_add_is_deleted_column();
	}
}
// @bbwt-com-end compat-layer


/**
 * Migrate message table for is_deleted column.
 *
 * @since BuddyBoss 2.1.4
 *
 * @return void
 */
function bboss_messages_migrate_is_deleted_column() {
	global $wpdb;

	$table_name = $wpdb->base_prefix . 'bp_messages_messages';
	$meta_table = $wpdb->base_prefix . 'bp_messages_meta';

	$query = $wpdb->prepare(
		'SELECT DISTINCT `message_id` FROM `' . $meta_table . '` WHERE `meta_key` = %s',  // phpcs:ignore
		'bp_messages_deleted'
	);

	// phpcs:ignore
	$wpdb->query(
		$wpdb->prepare(
			'UPDATE  `' . $table_name . '` SET `is_deleted` = %s WHERE `id` IN ( ' . $query . ' )',  // phpcs:ignore
			'1'
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_messages_migrate_is_deleted_column' ) && ! function_exists( 'bb_messages_migrate_is_deleted_column' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_messages_migrate_is_deleted_column()}.
	 *
	 * @deprecated Use bboss_messages_migrate_is_deleted_column() instead.
	 */
	function bb_messages_migrate_is_deleted_column() {
		return bboss_messages_migrate_is_deleted_column();
	}
}
// @bbwt-com-end compat-layer


/**
 * For existing customer set default values for Messaging Notifications metabox.
 *
 * @since BuddyBoss 2.1.4
 *
 * @return void
 */
function bboss_set_default_value_for_messaging_notifications_metabox() {
	bboss_update_option( 'delay_email_notification', 0 );
	bboss_update_option( 'time_delay_email_notification', 15 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_set_default_value_for_messaging_notifications_metabox' ) && ! function_exists( 'bb_set_default_value_for_messaging_notifications_metabox' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_set_default_value_for_messaging_notifications_metabox()}.
	 *
	 * @deprecated Use bboss_set_default_value_for_messaging_notifications_metabox() instead.
	 */
	function bb_set_default_value_for_messaging_notifications_metabox() {
		return bboss_set_default_value_for_messaging_notifications_metabox();
	}
}
// @bbwt-com-end compat-layer


/**
 * For existing customer update the messages email template.
 *
 * @since BuddyBoss 2.1.4
 *
 * @return void
 */
function bboss_migrate_messages_email_templates() {
	$emails = get_posts(
		array(
			'post_status'            => 'publish',
			'post_type'              => bboss_get_email_post_type(),
			'suppress_filters'       => false,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'tax_query'              => array(
				array(
					'taxonomy' => bboss_get_email_tax_type(),
					'field'    => 'slug',
					'terms'    => array( 'group-message-email', 'messages-unread' ), // phpcs:ignore
				),
			),
		)
	);

	if ( $emails ) {
		foreach ( $emails as $email ) {

			// First verify the content if already have 3 brackets.
			$existing_token                      = array();
			$existing_token['{{{sender.name}}}'] = '{{sender.name}}';
			$existing_token['{{{group.name}}}']  = '{{group.name}}';

			// Replace tokens to existing content.
			$post_content = strtr( $email->post_content, $existing_token );
			$post_title   = strtr( $email->post_title, $existing_token );
			$post_excerpt = strtr( $email->post_excerpt, $existing_token );

			// Generate token to replace in existing email templates.
			$token                    = array();
			$token['{{sender.name}}'] = '{{{sender.name}}}';
			$token['{{group.name}}']  = '{{{group.name}}}';

			// Replace actual tokens to existing content.
			$post_content = strtr( $post_content, $token );
			$post_title   = strtr( $post_title, $token );
			$post_excerpt = strtr( $post_excerpt, $token );

			// Update the email template.
			wp_update_post(
				array(
					'ID'           => $email->ID,
					'post_title'   => $post_title,
					'post_content' => $post_content,
					'post_excerpt' => $post_excerpt,
				)
			);
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_migrate_messages_email_templates' ) && ! function_exists( 'bb_migrate_messages_email_templates' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_migrate_messages_email_templates()}.
	 *
	 * @deprecated Use bboss_migrate_messages_email_templates() instead.
	 */
	function bb_migrate_messages_email_templates() {
		return bboss_migrate_messages_email_templates();
	}
}
// @bbwt-com-end compat-layer


/**
 * Clear api cache on the update.
 *
 * @since BuddyBoss 2.1.5
 *
 * @return void
 */
function bboss_update_to_2_1_5() {
	// Purge all the cache for API.
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		BuddyBoss\Performance\Cache::instance()->purge_all();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_1_5' ) && ! function_exists( 'bb_update_to_2_1_5' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_1_5()}.
	 *
	 * @deprecated Use bboss_update_to_2_1_5() instead.
	 */
	function bb_update_to_2_1_5() {
		return bboss_update_to_2_1_5();
	}
}
// @bbwt-com-end compat-layer


/**
 * Install email template for activity following post.
 *
 * @since BuddyBoss 2.2.3
 *
 * @return void
 */
function bboss_update_to_2_2_3() {
	$defaults = array(
		'post_status' => 'publish',
		'post_type'   => bboss_get_email_post_type(),
	);

	$email = array(
		/* translators: do not remove {} brackets or translate its contents. */
		'post_title'   => __( '[{{{site.name}}}] {{poster.name}} posted {{activity.type}}.', 'buddyboss' ),
		/* translators: do not remove {} brackets or translate its contents. */
		'post_content' => __( "<a href=\"{{{poster.url}}}\">{{poster.name}}</a> posted {{activity.type}}:\n\n{{{activity.content}}}", 'buddyboss' ),
		/* translators: do not remove {} brackets or translate its contents. */
		'post_excerpt' => __( "{{poster.name}} posted {{activity.type}}:\n\n{{{activity.content}}}\\n\nView the post: {{{activity.url}}}", 'buddyboss' ),
	);

	$id = 'new-activity-following';

	if (
		term_exists( $id, bboss_get_email_tax_type() ) &&
		get_terms(
			array(
				'taxonomy' => bboss_get_email_tax_type(),
				'slug'     => $id,
				'fields'   => 'count',
			)
		) > 0
	) {
		return;
	}

	$post_id = wp_insert_post( bboss_parse_args( $email, $defaults, 'install_email_' . $id ) );
	if ( ! $post_id ) {
		return;
	}

	$tt_ids = wp_set_object_terms( $post_id, $id, bboss_get_email_tax_type() );

	foreach ( $tt_ids as $tt_id ) {
		$term = get_term_by( 'term_taxonomy_id', (int) $tt_id, bboss_get_email_tax_type() );
		wp_update_term(
			(int) $term->term_id,
			bboss_get_email_tax_type(),
			array(
				'description' => esc_html__( 'New activity post by someone a member is following', 'buddyboss' ),
			)
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_2_3' ) && ! function_exists( 'bb_update_to_2_2_3' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_2_3()}.
	 *
	 * @deprecated Use bboss_update_to_2_2_3() instead.
	 */
	function bb_update_to_2_2_3() {
		return bboss_update_to_2_2_3();
	}
}
// @bbwt-com-end compat-layer


/**
 * Clear web and api cache on the update.
 *
 * @since BuddyBoss 2.2.4
 *
 * @return void
 */
function bboss_update_to_2_2_4() {
	wp_cache_flush();
	// Purge all the cache for API.
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		// Clear members API cache.
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-members' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_2_4' ) && ! function_exists( 'bb_update_to_2_2_4' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_2_4()}.
	 *
	 * @deprecated Use bboss_update_to_2_2_4() instead.
	 */
	function bb_update_to_2_2_4() {
		return bboss_update_to_2_2_4();
	}
}
// @bbwt-com-end compat-layer


/**
 * Install email template for following.
 *
 * @since BuddyBoss 2.2.5
 *
 * @return void
 */
function bboss_update_to_2_2_5() {
	wp_cache_flush();
	// Purge all the cache for API.
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'post_comment' );
	}

	$defaults = array(
		'post_status' => 'publish',
		'post_type'   => bboss_get_email_post_type(),
	);

	$email = array(
		/* translators: do not remove {} brackets or translate its contents. */
		'post_title'   => __( '[{{{site.name}}}] {{follower.name}} started following you', 'buddyboss' ),
		/* translators: do not remove {} brackets or translate its contents. */
		'post_content' => __( "<a href=\"{{{follower.url}}}\">{{follower.name}}</a> started following you.\n\n{{{member.card}}}", 'buddyboss' ),
		/* translators: do not remove {} brackets or translate its contents. */
		'post_excerpt' => __( "{{follower.name}} started following you.\n\nTo learn more about them, visit their profile: {{{follower.url}}}", 'buddyboss' ),
	);

	$id = 'new-follower';

	if (
		term_exists( $id, bboss_get_email_tax_type() ) &&
		get_terms(
			array(
				'taxonomy' => bboss_get_email_tax_type(),
				'slug'     => $id,
				'fields'   => 'count',
			)
		) > 0
	) {
		return;
	}

	$post_id = wp_insert_post( bboss_parse_args( $email, $defaults, 'install_email_' . $id ) );
	if ( ! $post_id ) {
		return;
	}

	$tt_ids = wp_set_object_terms( $post_id, $id, bboss_get_email_tax_type() );

	foreach ( $tt_ids as $tt_id ) {
		$term = get_term_by( 'term_taxonomy_id', (int) $tt_id, bboss_get_email_tax_type() );
		wp_update_term(
			(int) $term->term_id,
			bboss_get_email_tax_type(),
			array(
				'description' => esc_html__( 'A member receives a new follower', 'buddyboss' ),
			)
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_2_5' ) && ! function_exists( 'bb_update_to_2_2_5' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_2_5()}.
	 *
	 * @deprecated Use bboss_update_to_2_2_5() instead.
	 */
	function bb_update_to_2_2_5() {
		return bboss_update_to_2_2_5();
	}
}
// @bbwt-com-end compat-layer


/**
 * Clear web and api cache on the update.
 *
 * @since BuddyBoss 2.2.6
 *
 * @return void
 */
function bboss_update_to_2_2_6() {
	wp_cache_flush();
	// Purge all the cache for API.
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		// Clear medias API cache.
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-media-photos' );
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-media-albums' );
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-document' );
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-video' );
	}
	bboss_migrate_subscriptions();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_2_6' ) && ! function_exists( 'bb_update_to_2_2_6' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_2_6()}.
	 *
	 * @deprecated Use bboss_update_to_2_2_6() instead.
	 */
	function bb_update_to_2_2_6() {
		return bboss_update_to_2_2_6();
	}
}
// @bbwt-com-end compat-layer


/**
 * Migrate forum/topic subscription to new table.
 *
 * @since BuddyBoss 2.2.6
 *
 * @return void
 */
function bboss_migrate_subscriptions() {
	$is_already_run = get_transient( 'bb_migrate_subscriptions' );
	if ( $is_already_run ) {
		return;
	}

	set_transient( 'bb_migrate_subscriptions', 'yes', HOUR_IN_SECONDS );
	// Create subscription table.
	bboss_core_install_subscription();

	// Migrate the subscription data to new table.
	bboss_subscriptions_migrate_users_forum_topic( true, true );

	// Flush the cache to delete all old cached subscriptions.
	wp_cache_flush();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_migrate_subscriptions' ) && ! function_exists( 'bb_migrate_subscriptions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_migrate_subscriptions()}.
	 *
	 * @deprecated Use bboss_migrate_subscriptions() instead.
	 */
	function bb_migrate_subscriptions() {
		return bboss_migrate_subscriptions();
	}
}
// @bbwt-com-end compat-layer


/**
 * Clear web and api cache on the update.
 *
 * @since BuddyBoss 2.2.7
 *
 * @return void
 */
function bboss_update_to_2_2_7() {
	// Clear cache.
	if (
		function_exists( 'wp_cache_flush_group' ) &&
		function_exists( 'wp_cache_supports' ) &&
		wp_cache_supports( 'flush_group' )
	) {
		wp_cache_flush_group( 'bp_activity' );
		wp_cache_flush_group( 'bp_groups' );
		wp_cache_flush_group( 'bbpress_posts' );
		wp_cache_flush_group( 'post_comment' );
		wp_cache_flush_group( 'bbp-forums' );
		wp_cache_flush_group( 'bbp-replies' );
		wp_cache_flush_group( 'bbp-topics' );
		wp_cache_flush_group( 'blog_post' );
		wp_cache_flush_group( 'bp-notifications' );
	} else {
		wp_cache_flush();
	}

	// Purge all the cache for API.
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		// Clear API cache.
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp_activity' );
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp_groups' );
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bbpress_posts' );
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'post_comment' );
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bbp-forums' );
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bbp-replies' );
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bbp-topics' );
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'blog_post' );
		// Clear notifications API cache.
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-notifications' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_2_7' ) && ! function_exists( 'bb_update_to_2_2_7' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_2_7()}.
	 *
	 * @deprecated Use bboss_update_to_2_2_7() instead.
	 */
	function bb_update_to_2_2_7() {
		return bboss_update_to_2_2_7();
	}
}
// @bbwt-com-end compat-layer


/**
 * Migrate when update the platform to the latest version.
 *
 * @since BuddyBoss 2.2.8
 *
 * @return void
 */
function bboss_update_to_2_2_8() {
	$is_already_run = get_transient( 'bb_migrate_group_subscriptions' );
	if ( $is_already_run ) {
		return;
	}

	set_transient( 'bb_migrate_group_subscriptions', 'yes', HOUR_IN_SECONDS );

	// Default enabled the group subscriptions.
	bboss_update_option( 'bb_enable_group_subscriptions', 1 );

	// Install new group subscription email templates.
	bboss_migrate_group_subscription_email_templates();

	// @bbwt-com-start paid-extras
	// Migrate group subscriptions. The migration ships with BuddyBoss Add-ons, which also offers it as a repair tool.
	if ( function_exists( 'bb_migrate_group_subscription' ) ) {
		bb_migrate_group_subscription( true );
	}
	// @bbwt-com-end paid-extras
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_2_8' ) && ! function_exists( 'bb_update_to_2_2_8' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_2_8()}.
	 *
	 * @deprecated Use bboss_update_to_2_2_8() instead.
	 */
	function bb_update_to_2_2_8() {
		return bboss_update_to_2_2_8();
	}
}
// @bbwt-com-end compat-layer


/**
 * Install group subscription email templates.
 *
 * @since BuddyBoss 2.2.8
 *
 * @return void
 */
function bboss_migrate_group_subscription_email_templates() {
	$email_templates = array(
		array(
			/* translators: do not remove {} brackets or translate its contents. */
			'post_title'       => __( '[{{{site.name}}}] {{poster.name}} posted {{activity.type}} in {{group.name}}', 'buddyboss' ),
			/* translators: do not remove {} brackets or translate its contents. */
			'post_content'     => __( "<a href=\"{{{poster.url}}}\">{{poster.name}}</a> posted {{activity.type}} in <a href=\"{{{group.url}}}\">{{group.name}}</a>:\n\n{{{activity.content}}}", 'buddyboss' ),
			/* translators: do not remove {} brackets or translate its contents. */
			'post_excerpt'     => __( "{{poster.name}} posted {{activity.type}} in {{group.name}}:\n\n{{{activity.content}}}\"\n\nView the post: {{{activity.url}}}", 'buddyboss' ),
			'post_status'      => 'publish',
			'post_type'        => bboss_get_email_post_type(),
			'id'               => 'groups-new-activity',
			'term_description' => __( 'New activity post in a group a member is subscribed to', 'buddyboss' ),
		),
		array(
			/* translators: do not remove {} brackets or translate its contents. */
			'post_title'       => __( '[{{{site.name}}}] New discussion in {{group.name}}', 'buddyboss' ),
			/* translators: do not remove {} brackets or translate its contents. */
			'post_content'     => __( "<a href=\"{{{poster.url}}}\">{{poster.name}}</a> created a discussion in <a href=\"{{{group.url}}}\">{{group.name}}</a>:\n\n{{{discussion.content}}}", 'buddyboss' ),
			/* translators: do not remove {} brackets or translate its contents. */
			'post_excerpt'     => __( "{{poster.name}} created a discussion {{discussion.title}} in {{group.name}}:\n\n{{{discussion.content}}}\n\nDiscussion Link: {{discussion.url}}", 'buddyboss' ),
			'post_status'      => 'publish',
			'post_type'        => bboss_get_email_post_type(),
			'id'               => 'groups-new-discussion',
			'term_description' => __( 'New forum discussion in a group a member is subscribed to', 'buddyboss' ),
		),
	);

	foreach ( $email_templates as $email_template ) {
		$email_template_id = $email_template['id'];
		$term_description  = $email_template['term_description'];
		unset( $email_template['id'] );
		unset( $email_template['term_description'] );

		if (
			term_exists( $email_template_id, bboss_get_email_tax_type() ) &&
			get_terms(
				array(
					'taxonomy' => bboss_get_email_tax_type(),
					'slug'     => $email_template_id,
					'fields'   => 'count',
				)
			) > 0
		) {
			continue;
		}

		$post_id = wp_insert_post( $email_template );
		if ( ! $post_id ) {
			continue;
		}

		$tt_ids = wp_set_object_terms( $post_id, $email_template_id, bboss_get_email_tax_type() );

		foreach ( $tt_ids as $tt_id ) {
			$term = get_term_by( 'term_taxonomy_id', (int) $tt_id, bboss_get_email_tax_type() );
			wp_update_term(
				(int) $term->term_id,
				bboss_get_email_tax_type(),
				array(
					'description' => $term_description,
				)
			);
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_migrate_group_subscription_email_templates' ) && ! function_exists( 'bb_migrate_group_subscription_email_templates' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_migrate_group_subscription_email_templates()}.
	 *
	 * @deprecated Use bboss_migrate_group_subscription_email_templates() instead.
	 */
	function bb_migrate_group_subscription_email_templates() {
		return bboss_migrate_group_subscription_email_templates();
	}
}
// @bbwt-com-end compat-layer


/**
 * Background job to update friends count.
 *
 * @since BuddyBoss 2.2.9
 *
 * @return void
 */
function bboss_update_to_2_2_9() {
	$is_already_run = get_transient( 'bb_update_to_2_2_9' );
	if ( $is_already_run ) {
		return;
	}

	set_transient( 'bb_update_to_2_2_9', 'yes', HOUR_IN_SECONDS );

	bboss_create_background_member_friends_count();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_2_9' ) && ! function_exists( 'bb_update_to_2_2_9' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_2_9()}.
	 *
	 * @deprecated Use bboss_update_to_2_2_9() instead.
	 */
	function bb_update_to_2_2_9() {
		return bboss_update_to_2_2_9();
	}
}
// @bbwt-com-end compat-layer


/**
 * Create a background job to update the friend count when member suspend/un-suspend.
 *
 * @since BuddyBoss 2.2.9
 *
 * @param int $paged The current page. Default 1.
 *
 * @return void
 */
function bboss_create_background_member_friends_count( $paged = 1 ) {
	global $bb_background_updater;

	if ( ! bboss_is_active( 'friends' ) ) {
		return;
	}

	$per_page = apply_filters( 'bb_core_update_update_member_friends_count_limit', 50 );
	$paged    = empty( $paged ) ? 1 : $paged;
	$offset   = ( ( $paged - 1 ) * $per_page );

	$user_ids = get_users(
		array(
			'fields'     => 'ids',
			'number'     => $per_page,
			'offset'     => $offset,
			'orderby'    => 'ID',
			'order'      => 'DESC',
			'meta_query' => array(
				array(
					'key'     => 'total_friend_count',
					'compare' => 'EXISTS',
				),
			),
		)
	);

	if ( empty( $user_ids ) ) {
		return;
	}

	$bb_background_updater->data(
		array(
			'type'     => 'update_member_friends_count',
			'group'    => 'bb_migrate_member_friends_count',
			'priority' => 5,
			'callback' => 'bboss_migrate_member_friends_count_callback',
			'args'     => array( $user_ids, $paged ),
		),
	);
	$bb_background_updater->save()->schedule_event();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_create_background_member_friends_count' ) && ! function_exists( 'bb_create_background_member_friends_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_create_background_member_friends_count()}.
	 *
	 * @deprecated Use bboss_create_background_member_friends_count() instead.
	 */
	function bb_create_background_member_friends_count( $paged = 1 ) {
		return bboss_create_background_member_friends_count( $paged );
	}
}
// @bbwt-com-end compat-layer


/**
 * Update the friend count when member suspend/un-suspend.
 *
 * @since BuddyBoss 2.2.9
 *
 * @param array $user_ids Array of user ID.
 * @param int   $paged    The current page. Default 1.
 *
 * @return void
 */
function bboss_migrate_member_friends_count_callback( $user_ids, $paged ) {
	if ( empty( $user_ids ) ) {
		return;
	}

	foreach ( $user_ids as $user_id ) {
		$friends = bboss_core_get_users(
			array(
				'type'            => 'alphabetical',
				'user_id'         => $user_id,
				'per_page'        => 1,
				'populate_extras' => false,
			)
		);

		if ( ! empty( $friends ) ) {
			bboss_update_user_meta( $user_id, 'total_friend_count', (int) $friends['total'] );
		}
	}

	// Call recursive to finish update for all users.
	$paged++;
	bboss_create_background_member_friends_count( $paged );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_migrate_member_friends_count_callback' ) && ! function_exists( 'bb_migrate_member_friends_count_callback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_migrate_member_friends_count_callback()}.
	 *
	 * @deprecated Use bboss_migrate_member_friends_count_callback() instead.
	 */
	function bb_migrate_member_friends_count_callback( $user_ids, $paged ) {
		return bboss_migrate_member_friends_count_callback( $user_ids, $paged );
	}
}
// @bbwt-com-end compat-layer


/**
 * Migration for the activity widget based on the relevant feed.
 *
 * @since BuddyBoss 2.3.0
 *
 * @return void
 */
function bboss_update_to_2_3_0() {

	if ( bboss_is_relevant_feed_enabled() ) {
		$settings = get_option( 'widget_bp_latest_activities' );
		if ( ! empty( $settings ) ) {
			foreach ( $settings as $k => $widget_data ) {
				if ( ! is_int( $k ) ) {
					continue;
				}

				if ( ! empty( $widget_data ) ) {
					if ( ! isset( $widget_data['relevant'] ) ) {
						$widget_data['relevant'] = (bool) bboss_is_relevant_feed_enabled();
					}

					$settings[ $k ] = $widget_data;
				}
			}
		}

		update_option( 'widget_bp_latest_activities', $settings );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_3_0' ) && ! function_exists( 'bb_update_to_2_3_0' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_3_0()}.
	 *
	 * @deprecated Use bboss_update_to_2_3_0() instead.
	 */
	function bb_update_to_2_3_0() {
		return bboss_update_to_2_3_0();
	}
}
// @bbwt-com-end compat-layer


/**
 * Background job to generate user profile slug.
 * Load BuddyBoss Presence API mu plugin.
 *
 * @since BuddyBoss 2.3.1
 *
 * @return void
 */
function bboss_update_to_2_3_1() {

	$is_already_run = get_transient( 'bb_update_to_2_3_1' );
	if ( $is_already_run ) {
		return;
	}

	set_transient( 'bb_update_to_2_3_1', 'yes', DAY_IN_SECONDS );

	if ( class_exists( 'BBoss_Presence' ) ) {
		// @bbwt-com-start presence-mu-plugin
		BBoss_Presence::bb_load_presence_api_mu_plugin();
		// @bbwt-com-end presence-mu-plugin
		BBoss_Presence::bb_check_native_presence_load_directly();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_3_1' ) && ! function_exists( 'bb_update_to_2_3_1' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_3_1()}.
	 *
	 * @deprecated Use bboss_update_to_2_3_1() instead.
	 */
	function bb_update_to_2_3_1() {
		return bboss_update_to_2_3_1();
	}
}
// @bbwt-com-end compat-layer


/**
 * Updated buddyboss mu file.
 * Migration favorites from user meta to topic meta.
 *
 * @since BuddyBoss 2.3.4
 *
 * @return void
 */
function bboss_update_to_2_3_4() {
	// @bbwt-com-start presence-mu-plugin
	if ( file_exists( WPMU_PLUGIN_DIR . '/buddyboss-presence-api.php' ) ) {

		if ( ! class_exists( '\WP_Filesystem_Direct' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
		}

		$wp_files_system = new \WP_Filesystem_Direct( array() );
		$wp_files_system->delete( WPMU_PLUGIN_DIR . '/buddyboss-presence-api.php', false, 'f' );
	}
	// @bbwt-com-end presence-mu-plugin

	$is_already_run = get_transient( 'bb_migrate_favorites' );
	if ( $is_already_run ) {
		return;
	}

	set_transient( 'bb_migrate_favorites', 'yes', DAY_IN_SECONDS );
	// Migrate the topic favorites.
	if ( function_exists( 'bboss_admin_upgrade_user_favorites' ) ) {
		bboss_admin_upgrade_user_favorites( true, get_current_blog_id() );
	}

	wp_cache_flush();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_3_4' ) && ! function_exists( 'bb_update_to_2_3_4' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_3_4()}.
	 *
	 * @deprecated Use bboss_update_to_2_3_4() instead.
	 */
	function bb_update_to_2_3_4() {
		return bboss_update_to_2_3_4();
	}
}
// @bbwt-com-end compat-layer


/**
 * Update the member slugs.
 *
 * @since BuddyBoss 2.3.41
 */
function bboss_core_update_repair_member_slug() {
	global $wpdb, $bb_background_updater, $is_member_slug_background;

	$user_limit = apply_filters( 'bb_core_update_repair_member_slug_limit', 50 );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
	$user_ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT u.ID FROM `{$wpdb->users}` AS u LEFT JOIN `{$wpdb->usermeta}` AS um ON ( u.ID = um.user_id AND um.meta_key = %s ) WHERE ( um.user_id IS NULL OR LENGTH(meta_value) = %d ) ORDER BY u.ID ASC LIMIT %d, %d",
			'bb_profile_slug',
			40,
			0,
			$user_limit
		)
	);

	$table_name = $bb_background_updater::$table_name;

	if ( empty( $user_ids ) ) {
		// Delete existing migration from options table.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$table_name} WHERE `type` = %s AND `group` = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				'repair_member_slug',
				'bb_core_update_repair_member_slug'
			)
		);

		return;
	}

	$is_member_slug_background = true;
	bboss_set_bulk_user_profile_slug( $user_ids );

	$total_bg = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT count(DISTINCT id) as total FROM {$table_name} WHERE `type` = %s AND `group` = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			'repair_member_slug',
			'bb_core_update_repair_member_slug'
		)
	);

	// If total background job is more than 6 then don't create new background job.
	if ( ! empty( $total_bg->total ) && $total_bg->total > 6 ) {
		return;
	}

	// Register a new background job.
	$bb_background_updater->data(
		array(
			'type'     => 'repair_member_slug',
			'group'    => 'bb_core_update_repair_member_slug',
			'priority' => 5,
			'callback' => 'bboss_core_update_repair_member_slug',
			'args'     => array(),
		),
	);
	$bb_background_updater->save()->schedule_event();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_update_repair_member_slug' ) && ! function_exists( 'bb_core_update_repair_member_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_update_repair_member_slug()}.
	 *
	 * @deprecated Use bboss_core_update_repair_member_slug() instead.
	 */
	function bb_core_update_repair_member_slug() {
		return bboss_core_update_repair_member_slug();
	}
}
// @bbwt-com-end compat-layer


/**
 * Clear web and api cache on the update.
 * Install email template for activity following post.
 *
 * @since BuddyBoss 2.3.50
 *
 * @return void
 */
function bboss_update_to_2_3_50() {
	// Clear cache.
	wp_cache_flush();
	// Purge all the cache for API.
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		// Clear API cache.
		BuddyBoss\Performance\Cache::instance()->purge_all();
	}

	$defaults = array(
		'post_status' => 'publish',
		'post_type'   => bboss_get_email_post_type(),
	);

	$email = array(
		/* translators: do not remove {} brackets or translate its contents. */
		'post_title'   => __( '[{{{site.name}}}] {{commenter.name}} replied to your comment', 'buddyboss' ),
		/* translators: do not remove {} brackets or translate its contents. */
		'post_content' => __( "<a href=\"{{{commenter.url}}}\">{{commenter.name}}</a> replied to your comment:\n\n{{{comment_reply}}}", 'buddyboss' ),
		/* translators: do not remove {} brackets or translate its contents. */
		'post_excerpt' => __( "{{commenter.name}} replied to your comment:\n\n{{{comment_reply}}}\n\nView the comment: {{{comment.url}}}", 'buddyboss' ),
	);

	$id = 'new-comment-reply';

	if (
		term_exists( $id, bboss_get_email_tax_type() ) &&
		get_terms(
			array(
				'taxonomy' => bboss_get_email_tax_type(),
				'slug'     => $id,
				'fields'   => 'count',
			)
		) > 0
	) {
		return;
	}

	$post_id = wp_insert_post( bboss_parse_args( $email, $defaults, 'install_email_' . $id ) );
	if ( ! $post_id ) {
		return;
	}

	$tt_ids = wp_set_object_terms( $post_id, $id, bboss_get_email_tax_type() );

	foreach ( $tt_ids as $tt_id ) {
		$term = get_term_by( 'term_taxonomy_id', (int) $tt_id, bboss_get_email_tax_type() );
		wp_update_term(
			(int) $term->term_id,
			bboss_get_email_tax_type(),
			array(
				'description' => esc_html__( 'A member receives a reply to their WordPress post comment', 'buddyboss' ),
			)
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_3_50' ) && ! function_exists( 'bb_update_to_2_3_50' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_3_50()}.
	 *
	 * @deprecated Use bboss_update_to_2_3_50() instead.
	 */
	function bb_update_to_2_3_50() {
		return bboss_update_to_2_3_50();
	}
}
// @bbwt-com-end compat-layer


/**
 * Update background job once plugin update.
 * Migration to add index and new column to media tables.
 * Save the default notification types.
 *
 * @since BuddyBoss 2.3.60
 *
 * @return void
 */
function bboss_update_to_2_3_60() {
	global $wpdb;

	// Disabled notification for post type comment reply notification.
	$enabled_notification = bboss_get_option( 'bb_enabled_notification', array() );
	if ( ! isset( $enabled_notification['bb_posts_new_comment_reply'] ) ) {
		bboss_disable_notification_type( 'bb_posts_new_comment_reply' );
	}

	bboss_background_update_group_member_count();

	$tables = array(
		$wpdb->base_prefix . 'bp_media'    => array(
			'blog_id',
			'message_id',
			'group_id',
			'privacy',
			'type',
			'menu_order',
			'date_created',
		),
		$wpdb->base_prefix . 'bp_document' => array(
			'blog_id',
			'message_id',
			'group_id',
			'privacy',
			'menu_order',
			'date_created',
			'date_modified',
		),
	);

	$table_exists = array();
	foreach ( $tables as $table_name => $indexes ) {
		if ( $wpdb->query( $wpdb->prepare( 'SHOW TABLES LIKE %s', bboss_esc_like( $table_name ) ) ) ) {
			$row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE table_name = '{$table_name}' AND column_name = 'message_id'" );
			if ( empty( $row ) ) {
				$wpdb->query( "ALTER TABLE {$table_name} ADD message_id BIGINT(20) DEFAULT 0 AFTER activity_id" );
			}
			foreach ( $indexes as $index ) {
				$wpdb->query( "ALTER TABLE {$table_name} ADD INDEX ({$index})" );
			}
			$table_exists[ $table_name ] = true;
		}
	}

	// @bbwt-com-start addons-media
	// Update older data.
	bboss_create_background_message_media_document_update( $table_exists );
	// @bbwt-com-end addons-media
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_3_60' ) && ! function_exists( 'bb_update_to_2_3_60' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_3_60()}.
	 *
	 * @deprecated Use bboss_update_to_2_3_60() instead.
	 */
	function bb_update_to_2_3_60() {
		return bboss_update_to_2_3_60();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to update group member count with background updater.
 *
 * @since BuddyBoss 2.3.60
 */
function bboss_background_update_group_member_count() {
	global $wpdb, $bp_background_updater;

	if ( ! bboss_is_active( 'groups' ) ) {
		return;
	}

	// Fetch all groups.
	$sql       = "SELECT DISTINCT id FROM {$wpdb->base_prefix}bp_groups ORDER BY id DESC";
	$group_ids = $wpdb->get_col( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- constant query, table prefix from $wpdb.

	if ( empty( $group_ids ) ) {
		return;
	}

	$min_count = (int) apply_filters( 'bb_update_group_member_count', 10 );

	if ( count( $group_ids ) > $min_count ) {
		foreach ( array_chunk( $group_ids, $min_count ) as $chunk ) {
			$bp_background_updater->data(
				array(
					array(
						'callback' => 'bboss_update_group_member_count',
						'args'     => array( $chunk ),
					),
				)
			);
			$bp_background_updater->save()->schedule_event();
		}
	} else {
		bboss_update_group_member_count( $group_ids );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_background_update_group_member_count' ) && ! function_exists( 'bb_background_update_group_member_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_background_update_group_member_count()}.
	 *
	 * @deprecated Use bboss_background_update_group_member_count() instead.
	 */
	function bb_background_update_group_member_count() {
		return bboss_background_update_group_member_count();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Schedule event for message media and document migration.
 *
 * @since BuddyBoss 2.3.60
 *
 * @param array $table_exists List of tables.
 * @param int   $paged        Page number.
 */
function bboss_create_background_message_media_document_update( $table_exists, $paged = 1 ) {
	global $wpdb, $bp_background_updater;

	if ( empty( $paged ) ) {
		$paged = 1;
	}

	$per_page = 50;
	$offset   = ( ( $paged - 1 ) * $per_page );
	$results  = array();

	$message_meta_table_name = $wpdb->base_prefix . 'bp_messages_meta';
	if ( $wpdb->query( $wpdb->prepare( 'SHOW TABLES LIKE %s', bboss_esc_like( $message_meta_table_name ) ) ) ) {
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT message_id, meta_key, meta_value FROM {$message_meta_table_name} WHERE meta_key IN
				('bp_media_ids', 'bp_video_ids', 'bp_document_ids') AND meta_value !=''
				ORDER BY message_id LIMIT %d offset %d",
				$per_page,
				$offset
			)
		);
	}

	if ( empty( $results ) ) {
		return;
	}

	$bp_background_updater->data(
		array(
			array(
				'callback' => 'bboss_migrate_message_media_document',
				'args'     => array( $table_exists, $results, $paged ),
			),
		)
	);
	$bp_background_updater->save()->schedule_event();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_create_background_message_media_document_update' ) && ! function_exists( 'bb_create_background_message_media_document_update' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_create_background_message_media_document_update()}.
	 *
	 * @deprecated Use bboss_create_background_message_media_document_update() instead.
	 */
	function bb_create_background_message_media_document_update( $table_exists, $paged = 1 ) {
		return bboss_create_background_message_media_document_update( $table_exists, $paged );
	}
}
// @bbwt-com-end compat-layer


/**
 * Message media and document migration callback.
 *
 * @since BuddyBoss 2.3.60
 *
 * @param array $table_exists List of tables.
 * @param array $results      Results from message meta table.
 * @param int   $paged        Page number.
 */
function bboss_migrate_message_media_document( $table_exists, $results, $paged ) {
	global $wpdb;

	if ( empty( $results ) ) {
		return;
	}

	foreach ( $results as $result ) {
		$table_name = $wpdb->base_prefix . 'bp_media';
		if ( 'bp_document_ids' === $result->meta_key ) {
			$table_name = $wpdb->base_prefix . 'bp_document';
		}

		// Check valid ids & update message_id column.
		if (
			! empty( $table_exists ) &&
			array_key_exists( $table_name, $table_exists ) &&
			isset( $result->message_id ) &&
			isset( $result->meta_value ) &&
			preg_match( '/^\d+(?:,\d+)*$/', $result->meta_value )
		) {
			$ids   = wp_parse_id_list( explode( ',', $result->meta_value ) );
			$query = $wpdb->prepare( "UPDATE {$table_name} SET message_id = %d WHERE id IN ( " . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ' )', array_merge( array( $result->message_id ), $ids ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- table name from $wpdb->base_prefix; one %d per stored media/document id.

			$wpdb->query( $query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- $query is $wpdb->prepare()'d above.
		}
	}

	// Call recursive to finish update for all records.
	$paged++;
	bboss_create_background_message_media_document_update( $table_exists, $paged );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_migrate_message_media_document' ) && ! function_exists( 'bb_migrate_message_media_document' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_migrate_message_media_document()}.
	 *
	 * @deprecated Use bboss_migrate_message_media_document() instead.
	 */
	function bb_migrate_message_media_document( $table_exists, $results, $paged ) {
		return bboss_migrate_message_media_document( $table_exists, $results, $paged );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

/**
 * Migrate data when plugin update.
 *
 * @since BuddyBoss 2.3.80
 */
function bboss_update_to_2_3_80() {
	bboss_core_update_repair_duplicate_following_notification();

	// Purge all the cache for API.
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		BuddyBoss\Performance\Cache::instance()->purge_all();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_3_80' ) && ! function_exists( 'bb_update_to_2_3_80' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_3_80()}.
	 *
	 * @deprecated Use bboss_update_to_2_3_80() instead.
	 */
	function bb_update_to_2_3_80() {
		return bboss_update_to_2_3_80();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function will fetch and delete duplicate following notification data.
 *
 * @since BuddyBoss 2.3.80
 */
function bboss_core_update_repair_duplicate_following_notification() {
	global $wpdb;
	$bp = bboss();

	// Identify the duplicate "following" notifications once (keep the newest per
	// user + secondary item, mark the older ones for deletion), then remove them in
	// chunks so a site with many duplicates cannot time out this one-time upgrade.
	$sql  = "SELECT DISTINCT n1.id FROM {$bp->notifications->table_name} n1";
	$sql .= " JOIN {$bp->notifications->table_name} n2 ON n1.user_id = n2.user_id";
	$sql .= ' WHERE n1.secondary_item_id = n2.secondary_item_id';
	$sql .= ' AND n1.date_notified < n2.date_notified';
	$sql .= ' AND n1.component_name = %s AND n1.component_action = %s';
	$sql .= ' ORDER BY n1.id DESC';

	$notification_ids = wp_parse_id_list( $wpdb->get_col( $wpdb->prepare( $sql, 'activity', 'bb_following_new' ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- $sql is the literal query built just above (component name/action as %s), table name from buddypress().

	// Delete the duplicate notifications in chunks (bounded lock time on large sites).
	foreach ( array_chunk( $notification_ids, 500 ) as $chunk ) {
		$ids_sql = implode( ',', $chunk );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( "DELETE FROM {$bp->notifications->table_name} WHERE id IN ({$ids_sql})" );
	}

	// Clean up the now-orphaned metadata after the notifications are gone.
	if ( ! empty( $notification_ids ) && function_exists( 'bboss_notifications_delete_meta_for_ids' ) ) {
		bboss_notifications_delete_meta_for_ids( $notification_ids );
	}

	// Purge all the cache for API.
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		// Clear notifications API cache.
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-notifications' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_update_repair_duplicate_following_notification' ) && ! function_exists( 'bb_core_update_repair_duplicate_following_notification' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_update_repair_duplicate_following_notification()}.
	 *
	 * @deprecated Use bboss_core_update_repair_duplicate_following_notification() instead.
	 */
	function bb_core_update_repair_duplicate_following_notification() {
		return bboss_core_update_repair_duplicate_following_notification();
	}
}
// @bbwt-com-end compat-layer


/**
 * Migrate icon class for the documents.
 * Assign the group organizer to the group has 0 members.
 *
 * @since BuddyBoss 2.4.10
 *
 * @return void
 */
function bboss_update_to_2_4_10() {
	global $wpdb;

	// @bbwt-com-start addons-media
	if ( bboss_is_active( 'document' ) ) {
		$saved_extensions = bboss_get_option( 'bp_document_extensions_support', array() );

		// Only touch the option when something was actually saved. Writing
		// array() back here when nothing existed used to permanently poison
		// the option: get_option() would then keep returning that stored
		// empty value forever, indistinguishable from an admin's later
		// deliberate "delete all extensions" save (see
		// bb_media_get_saved_extensions() in
		// bboss-core/admin/settings/media/callbacks.php).
		//
		// @since BuddyBoss 3.8.2.
		if ( ! empty( $saved_extensions ) ) {
			$default = bp_media_allowed_document_type();

			foreach ( $default as $key => $value ) {
				if ( isset( $saved_extensions[ $key ] ) ) {
					$document_file_extension          = substr( strrchr( $value['extension'], '.' ), 1 );
					$new_icon                         = bp_document_svg_icon( $document_file_extension );
					$saved_extensions[ $key ]['icon'] = $new_icon;
				}
			}

			bboss_update_option( 'bp_document_extensions_support', $saved_extensions );
		}
	}
	// @bbwt-com-end addons-media

	if ( ! bboss_is_active( 'groups' ) ) {
		return;
	}

	$groups     = $wpdb->base_prefix . 'bp_groups';
	$group_meta = $wpdb->base_prefix . 'bp_groups_groupmeta';

	$sql = "SELECT g.id FROM {$groups} g";
	$sql .= " INNER JOIN {$group_meta} gm ON gm.group_id = g.id";
	$sql .= ' WHERE gm.meta_key = %s AND gm.meta_value = %d';

	// Get the group ids with 0 members.
	$groups = $wpdb->get_results( $wpdb->prepare( $sql, 'total_member_count', 0 ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- $sql is the literal query built just above (meta key %s, value %d), table names from $wpdb->base_prefix.

	if ( ! empty( $groups ) ) {
		$admin = get_users(
			array(
				'blog_id' => bboss_get_root_blog_id(),
				'fields'  => 'ID',
				'number'  => 1,
				'orderby' => 'ID',
				'role'    => 'administrator',
			)
		);

		if ( ! empty( $admin ) && ! is_wp_error( $admin ) ) {
			$admin_id = current( $admin );

			// Assign the group organizer to all the group that has 0 members.
			foreach ( $groups as $group ) {
				bboss_groups_join_group( $group->id, $admin_id );
				$member = new BBoss_Groups_Member( $admin_id, $group->id );
				$member->promote( 'admin' );
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_4_10' ) && ! function_exists( 'bb_update_to_2_4_10' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_4_10()}.
	 *
	 * @deprecated Use bboss_update_to_2_4_10() instead.
	 */
	function bb_update_to_2_4_10() {
		return bboss_update_to_2_4_10();
	}
}
// @bbwt-com-end compat-layer


/**
 * Migrate member slug generated background jobs.
 *
 * @since BuddyBoss 2.4.41
 *
 * @return void
 */
function bboss_update_to_2_4_41() {
	global $wpdb, $bb_background_updater;

	// Delete existing `bb_set_bulk_user_profile_slug` background jobs from options table.
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE `option_name` LIKE 'wp_1_bp_updater_batch_%' AND `option_value` LIKE '%bb_set_bulk_user_profile_slug%'" );

	// Register a new background process.
	$bb_background_updater->data(
		array(
			'type'     => 'repair_member_slug',
			'group'    => 'bb_core_update_repair_member_slug',
			'priority' => 5,
			'callback' => 'bboss_core_update_repair_member_slug',
			'args'     => array(),
		),
	);
	$bb_background_updater->save()->dispatch();

	$bb_background_updater->data(
		array(
			'type'     => 'repair_member_slug',
			'group'    => 'bb_core_update_repair_member_slug',
			'priority' => 5,
			'callback' => 'bboss_core_update_repair_member_slug',
			'args'     => array(),
		),
	);
	$bb_background_updater->save()->schedule_event();

	$bb_background_updater->data(
		array(
			'type'     => 'repair_member_slug',
			'group'    => 'bb_core_update_repair_member_slug',
			'priority' => 5,
			'callback' => 'bboss_core_update_repair_member_slug',
			'args'     => array(),
		),
	);
	$bb_background_updater->save()->schedule_event();

	$bb_background_updater->data(
		array(
			'type'     => 'repair_member_slug',
			'group'    => 'bb_core_update_repair_member_slug',
			'priority' => 5,
			'callback' => 'bboss_core_update_repair_member_slug',
			'args'     => array(),
		),
	);
	$bb_background_updater->save()->schedule_event();

	$bb_background_updater->data(
		array(
			'type'     => 'repair_member_slug',
			'group'    => 'bb_core_update_repair_member_slug',
			'priority' => 5,
			'callback' => 'bboss_core_update_repair_member_slug',
			'args'     => array(),
		),
	);
	$bb_background_updater->save()->schedule_event();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_4_41' ) && ! function_exists( 'bb_update_to_2_4_41' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_4_41()}.
	 *
	 * @deprecated Use bboss_update_to_2_4_41() instead.
	 */
	function bb_update_to_2_4_41() {
		return bboss_update_to_2_4_41();
	}
}
// @bbwt-com-end compat-layer


/**
 * Add 'description' column to BBoss_Media and bp_document table.
 *
 * @since BuddyBoss 2.4.50
 *
 * @return void
 */
function bboss_update_to_2_4_50() {
	global $wpdb, $bp;

	if ( ! bboss_is_active( 'media' ) ) {
		return;
	}

	// Add 'description' column in 'bp_media' table.
	$media_row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE table_name = '{$bp->media->table_name}' AND column_name = 'description'" ); //phpcs:ignore

	if ( empty( $media_row ) ) {
		$wpdb->query( "ALTER TABLE {$bp->media->table_name} ADD `description` text AFTER `title`" ); //phpcs:ignore
	}

	// @bbwt-com-start addons-media
	// Add 'description' column in 'bp_document' table.
	$document_row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE table_name = '{$bp->document->table_name}' AND column_name = 'description'" ); //phpcs:ignore
	// @bbwt-com-end addons-media

	// @bbwt-com-start addons-media
	if ( empty( $document_row ) ) {
		$wpdb->query( "ALTER TABLE {$bp->document->table_name} ADD `description` text AFTER `title`" ); //phpcs:ignore
	}
	// @bbwt-com-end addons-media

	// Purge all the cache.
	wp_cache_flush();

	// Purge all the cache for API.
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		// Clear medias API cache.
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-media-photos' );
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-media-albums' );
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-document' );
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-video' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_4_50' ) && ! function_exists( 'bb_update_to_2_4_50' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_4_50()}.
	 *
	 * @deprecated Use bboss_update_to_2_4_50() instead.
	 */
	function bb_update_to_2_4_50() {
		return bboss_update_to_2_4_50();
	}
}
// @bbwt-com-end compat-layer


/**
 * Migrate a background job to new table for update the friends count when member suspend/un-suspend.
 * For existing install disable pin post setting by default.
 *
 * @since BuddyBoss 2.4.60
 *
 * @return void
 */
function bboss_update_to_2_4_60() {
	global $wpdb;

	$is_already_run = get_transient( 'bb_update_to_2_4_60' );
	if ( $is_already_run ) {
		return;
	}

	set_transient( 'bb_update_to_2_4_60', true, HOUR_IN_SECONDS );

	bboss_update_option( '_bb_enable_activity_pinned_posts', 0 );

	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE `option_name` LIKE 'wp_1_bp_updater_batch_%' AND `option_value` LIKE '%bb_migrate_member_friends_count%'" );

	bboss_create_background_member_friends_count();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_4_60' ) && ! function_exists( 'bb_update_to_2_4_60' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_4_60()}.
	 *
	 * @deprecated Use bboss_update_to_2_4_60() instead.
	 */
	function bb_update_to_2_4_60() {
		return bboss_update_to_2_4_60();
	}
}
// @bbwt-com-end compat-layer


/**
 * Migrate a background job for remove the duplicate metas.
 *
 * @since BuddyBoss 2.4.71
 *
 * @return void
 */
function bboss_update_to_2_4_71() {
	global $wpdb;

	$is_already_run = get_transient( 'bb_update_to_2_4_71' );
	if ( $is_already_run ) {
		return;
	}

	bboss_background_removed_orphaned_metadata();

	set_transient( 'bb_update_to_2_4_71', true, HOUR_IN_SECONDS );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_4_71' ) && ! function_exists( 'bb_update_to_2_4_71' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_4_71()}.
	 *
	 * @deprecated Use bboss_update_to_2_4_71() instead.
	 */
	function bb_update_to_2_4_71() {
		return bboss_update_to_2_4_71();
	}
}
// @bbwt-com-end compat-layer


/**
 * Register background jobs to delete the duplicate metas for the user profiles.
 *
 * @since BuddyBoss 2.4.71
 *
 * @return void
 */
function bboss_background_removed_orphaned_metadata() {
	global $bb_background_updater, $wpdb;

	$table_name = $bb_background_updater::$table_name;

	$total_bg = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT count(DISTINCT id) as total FROM {$table_name} WHERE `type` = %s AND `group` = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			'removed_orphaned_metadata',
			'bb_core_removed_orphaned_member_slug'
		)
	);

	// Ensure that the background job count does not exceed 4.
	if ( ! empty( $total_bg->total ) && $total_bg->total > 4 ) {
		return;
	}

	$bb_background_updater->data(
		array(
			'type'     => 'removed_orphaned_metadata',
			'group'    => 'bb_core_removed_orphaned_member_slug',
			'priority' => 3,
			'callback' => 'bboss_core_removed_orphaned_member_slug',
			'args'     => array(),
		),
	);

	$bb_background_updater->save()->schedule_event();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_background_removed_orphaned_metadata' ) && ! function_exists( 'bb_background_removed_orphaned_metadata' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_background_removed_orphaned_metadata()}.
	 *
	 * @deprecated Use bboss_background_removed_orphaned_metadata() instead.
	 */
	function bb_background_removed_orphaned_metadata() {
		return bboss_background_removed_orphaned_metadata();
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete the duplicate metas for the user profiles in the background.
 *
 * @since BuddyBoss 2.4.71
 *
 * @return void
 */
function bboss_core_removed_orphaned_member_slug() {
	global $wpdb;

	$limit = apply_filters( 'bb_core_removed_orphaned_member_slug_limit', 50 );

	$query = $wpdb->prepare(
		"SELECT user_id FROM (
		SELECT user_id, COUNT(*) AS count FROM {$wpdb->usermeta}
		    WHERE meta_key LIKE %s
		    GROUP BY user_id
		    ORDER BY count DESC
		    LIMIT %d
		) AS t
		WHERE count > 3;",
		$wpdb->esc_like( 'bb_profile_' ) . '%',
		absint( $limit )
	);

	// Retrieve users with more than 3 profile slug metas.
	$users = $wpdb->get_col( $query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- $query is $wpdb->prepare()'d above (LIMIT %d).

	if (
		empty( $users ) ||
		is_wp_error( $users )
	) {
		return;
	}

	bboss_set_bulk_user_profile_slug( $users );

	// Re-register the background jobs until the result is empty.
	bboss_background_removed_orphaned_metadata();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_removed_orphaned_member_slug' ) && ! function_exists( 'bb_core_removed_orphaned_member_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_removed_orphaned_member_slug()}.
	 *
	 * @deprecated Use bboss_core_removed_orphaned_member_slug() instead.
	 */
	function bb_core_removed_orphaned_member_slug() {
		return bboss_core_removed_orphaned_member_slug();
	}
}
// @bbwt-com-end compat-layer


/**
 * Create a new table for background process logs.
 *
 * @since BuddyBoss 2.5.60
 *
 * @return void
 */
function bboss_update_to_2_4_74() {
	if ( class_exists( 'BBoss_BG_Process_Log' ) ) {
		BBoss_BG_Process_Log::instance()->create_table();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_4_74' ) && ! function_exists( 'bb_update_to_2_4_74' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_4_74()}.
	 *
	 * @deprecated Use bboss_update_to_2_4_74() instead.
	 */
	function bb_update_to_2_4_74() {
		return bboss_update_to_2_4_74();
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove columns from index key for background logs table.
 *
 * @since BuddyBoss 2.5.70
 *
 * @return void
 */
function bboss_update_to_2_4_75() {
	global $wpdb;

	if ( class_exists( 'BBoss_BG_Process_Log' ) ) {

		// Delete the existing table.
		$log_table_name = bboss_core_get_table_prefix() . 'bb_background_process_logs';

		// Check the index keys.
		$indices_columns = $wpdb->get_col( $wpdb->prepare( "SELECT COLUMN_NAME FROM information_schema.statistics WHERE table_schema = %s AND table_name = %s", $wpdb->__get( 'dbname' ), $log_table_name ) );

		if ( empty( $indices_columns ) ) {
			return;
		}

		$pre_indices  = array( 'id', 'process_start_date_gmt' );
		$diff_indices = array_diff( $indices_columns, $pre_indices );

		if ( empty( $diff_indices ) ) {
			return;
		}

		// Delete the existing table.
		$wpdb->query( "DROP TABLE IF EXISTS {$log_table_name}" );

		// Create a new table again.
		BBoss_BG_Process_Log::instance()->create_table();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_4_75' ) && ! function_exists( 'bb_update_to_2_4_75' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_4_75()}.
	 *
	 * @deprecated Use bboss_update_to_2_4_75() instead.
	 */
	function bb_update_to_2_4_75() {
		return bboss_update_to_2_4_75();
	}
}
// @bbwt-com-end compat-layer


/**
 * For existing installation, disable close comments setting by default.
 * Migrate comment related discussion settings to new comment settings.
 * Migrate the performance-related setting for existing installations.
 *
 * @since BuddyBoss 2.5.80
 *
 * @return void
 */
function bboss_update_to_2_5_80() {

	$is_already_run = get_transient( 'bb_update_to_2_5_80' );
	if ( $is_already_run ) {
		return;
	}

	set_transient( 'bb_update_to_2_5_80', true, HOUR_IN_SECONDS );

	bboss_update_option( '_bb_enable_close_activity_comments', 0 );

	bboss_update_option( '_bb_enable_activity_comment_threading', (int) get_option( 'thread_comments' ) );

	$thread_comments_depth = (int) get_option( 'thread_comments_depth', 3 );
	if ( $thread_comments_depth > 4 ) {
		$thread_comments_depth = 4;
	}
	bboss_update_option( '_bb_activity_comment_threading_depth', $thread_comments_depth );

	$is_autoload = (bool) bboss_get_option( '_bp_enable_activity_autoload', true );
	$autoload_new_setting = ( $is_autoload ) ? 'infinite' : 'load_more';

	bboss_update_option( 'bb_activity_load_type', $autoload_new_setting );
	bboss_update_option( 'bb_ajax_request_page_load', 2 );
	bboss_update_option( 'bb_load_activity_per_request', 10 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_5_80' ) && ! function_exists( 'bb_update_to_2_5_80' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_5_80()}.
	 *
	 * @deprecated Use bboss_update_to_2_5_80() instead.
	 */
	function bb_update_to_2_5_80() {
		return bboss_update_to_2_5_80();
	}
}
// @bbwt-com-end compat-layer


/**
 * Purge the existing old cache to implement the new 30 days cache expiry system.
 * Remove symlinks of media, documents and videos.
 *
 * @since BuddyBoss 2.6.10
 *
 * @return void
 */
function bboss_update_to_2_6_10() {
	global $wpdb;

	// Purge all the cache for API.
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		BuddyBoss\Performance\Cache::instance()->purge_all();
	}

	if ( function_exists( 'bboss_media_symlink_path' ) ) {
		$media_symlinks_path = bboss_media_symlink_path();
		bboss_remove_symlinks( $media_symlinks_path );
	}

	// @bbwt-com-start addons-media
	if ( function_exists( 'bp_document_symlink_path' ) ) {
		$document_symlinks_path = bp_document_symlink_path();
		bboss_remove_symlinks( $document_symlinks_path );
	}

	if ( function_exists( 'bb_video_symlink_path' ) ) {
		$video_symlinks_path = bb_video_symlink_path();
		bboss_remove_symlinks( $video_symlinks_path );
	}
	// @bbwt-com-end addons-media

	$bp_prefix = function_exists( 'bboss_core_get_table_prefix' ) ? bboss_core_get_table_prefix() : $wpdb->base_prefix;

	// Check if the 'bp_activity' table exists.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$table_exists = $wpdb->get_var( "SHOW TABLES LIKE '{$bp_prefix}bp_activity'" );
	if ( $table_exists ) {

		// Add 'status' column in 'bp_activity' table.
		$row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE table_schema= '" . DB_NAME . "' AND table_name = '{$bp_prefix}bp_activity' AND column_name = 'status'" ); //phpcs:ignore
		if ( empty( $row ) ) {
			$wpdb->query( "ALTER TABLE {$bp_prefix}bp_activity ADD `status` varchar( 20 ) NOT NULL DEFAULT 'published' AFTER `privacy`" ); //phpcs:ignore
		}
	}

	// Check if the 'bp_media' table exists.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$table_exists = $wpdb->get_var( "SHOW TABLES LIKE '{$bp_prefix}bp_media'" );
	if ( $table_exists ) {

		// Add 'status' column in 'bp_media' table.
		$row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE table_schema= '" . DB_NAME . "' AND table_name = '{$bp_prefix}bp_media' AND column_name = 'status'" ); //phpcs:ignore

		if ( empty( $row ) ) {
			$wpdb->query( "ALTER TABLE {$bp_prefix}bp_media ADD `status` varchar( 20 ) NOT NULL DEFAULT 'published' AFTER `menu_order`" ); //phpcs:ignore
		}
	}

	// Check if the 'bp_document' table exists.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$table_exists = $wpdb->get_var( "SHOW TABLES LIKE '{$bp_prefix}bp_document'" );
	if ( $table_exists ) {

		// Add 'status' column in 'bp_document' table.
		$row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE table_schema= '" . DB_NAME . "' AND table_name = '{$bp_prefix}bp_document' AND column_name = 'status'" ); //phpcs:ignore

		if ( empty( $row ) ) {
			$wpdb->query( "ALTER TABLE {$bp_prefix}bp_document ADD `status` varchar( 20 ) NOT NULL DEFAULT 'published' AFTER `menu_order`" ); //phpcs:ignore
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_6_10' ) && ! function_exists( 'bb_update_to_2_6_10' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_6_10()}.
	 *
	 * @deprecated Use bboss_update_to_2_6_10() instead.
	 */
	function bb_update_to_2_6_10() {
		return bboss_update_to_2_6_10();
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove from the directory symlinks of media, documents and videos.
 *
 * @since BuddyBoss 2.6.10
 *
 * @param string $folder_path The folder path.
 *
 * @return void
 */
function bboss_remove_symlinks( $folder_path ) {

	if ( ! file_exists( $folder_path ) ) {
		return;
	}

	// Open the folder.
	if ( $handle = opendir( $folder_path ) ) {
		// Loop through the folder contents.
		while ( false !== ( $entry = readdir( $handle ) ) ) {

			// Skip ., .. and index.html.
			if ( '.' === $entry || '..' === $entry || 'index.html' === $entry ) {
				continue;
			}

			// Full path to the entry.
			$entry_path = $folder_path . '/' . $entry;

			// Check if the entry is a symlink.
			if ( is_link( $entry_path ) ) {
				// Delete the symlink.
				wp_delete_file( $entry_path );
			}
		}
		// Close the folder handle.
		closedir( $handle );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_remove_symlinks' ) && ! function_exists( 'bb_remove_symlinks' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_remove_symlinks()}.
	 *
	 * @deprecated Use bboss_remove_symlinks() instead.
	 */
	function bb_remove_symlinks( $folder_path ) {
		return bboss_remove_symlinks( $folder_path );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add keys for user_suspended, hide_parent, hide_sitewide columns.
 *
 * @since BuddyBoss 2.6.50
 *
 * @return void
 */
function bboss_update_to_2_6_20() {
	global $wpdb;

	$bp_prefix = function_exists( 'bboss_core_get_table_prefix' ) ? bboss_core_get_table_prefix() : $wpdb->base_prefix;

	// Check if the 'bp_suspend' table exists.
	$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $bp_prefix . 'bp_suspend' ) );
	if ( $table_exists ) {

		// Get all existing indexes for the table.
		$indexes = $wpdb->get_col( $wpdb->prepare( 'SELECT index_name FROM INFORMATION_SCHEMA.STATISTICS WHERE table_schema = DATABASE() AND table_name = %s', $bp_prefix . 'bp_suspend' ) );

		// Array to store parts of the ALTER TABLE query.
		$alter_statements = array();

		// Add key for user_suspended if it doesn't exist.
		if ( ! in_array( 'user_suspended', $indexes, true ) ) {
			$alter_statements[] = 'ADD KEY user_suspended (user_suspended)';
		}

		// Add key for hide_parent if it doesn't exist.
		if ( ! in_array( 'hide_parent', $indexes, true ) ) {
			$alter_statements[] = 'ADD KEY hide_parent (hide_parent)';
		}

		// Add key for hide_sitewide if it doesn't exist.
		if ( ! in_array( 'hide_sitewide', $indexes, true ) ) {
			$alter_statements[] = 'ADD KEY hide_sitewide (hide_sitewide)';
		}

		// If there are any statements to execute, run the ALTER TABLE query.
		if ( ! empty( $alter_statements ) ) {
			$alter_query = "ALTER TABLE {$bp_prefix}bp_suspend " . implode( ', ', $alter_statements );
			$wpdb->query( $alter_query ); //phpcs:ignore
		}
	}

	// Run migration.
	$is_already_run = get_transient( 'bb_migrate_xprofile_visibility' );
	if ( ! $is_already_run ) {

		// Remove deleted user last_activity on update.
		bboss_remove_deleted_user_last_activities();

		// Migrate xprofile visibility data.
		bboss_core_install_xprofile_visibility();
		bboss_migrate_xprofile_visibility( true );
		set_transient( 'bb_migrate_xprofile_visibility', 'yes', HOUR_IN_SECONDS );
	}

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_6_20' ) && ! function_exists( 'bb_update_to_2_6_20' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_6_20()}.
	 *
	 * @deprecated Use bboss_update_to_2_6_20() instead.
	 */
	function bb_update_to_2_6_20() {
		return bboss_update_to_2_6_20();
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove duplicate last_activity entries from activity table.
 * For count fix, create the last_activity entries for the users based on the registered date.
 *
 * @since BuddyBoss 2.6.51
 *
 * @return void
 */
function bboss_update_to_2_6_51() {
	// Remove deleted user last_activity on update.
	bboss_remove_deleted_user_last_activities();

	global $wpdb;
	$bp_prefix = bboss_core_get_table_prefix();

	$insert_query = "INSERT INTO {$bp_prefix}bp_activity (user_id, component, type, action, content, primary_link, item_id, secondary_item_id, date_recorded, hide_sitewide, mptt_left, mptt_right, is_spam)
		SELECT
		    u.ID AS user_id,
		    'members' AS component,
		    'last_activity' AS type,
		    '' AS action,
		    '' AS content,
		    '' AS primary_link,
		    0 AS item_id,
		    0 AS secondary_item_id,
		    u.user_registered AS date_recorded,
		    0 AS hide_sitewide,
		    0 AS mptt_left,
		    0 AS mptt_right,
		    0 AS is_spam
		FROM
		    {$bp_prefix}users u
		LEFT JOIN
		    {$bp_prefix}bp_activity a ON u.ID = a.user_id AND a.component = 'members' AND a.type = 'last_activity'
		WHERE
		    u.user_status = 0
		    AND a.user_id IS NULL;
		";

	// Insert the last_activity entries for the users based on the registered date.
	$wpdb->query( $insert_query ); // phpcs:ignore

	// Insert query to add 'last_activity' meta for users who don't have it.
	$insert_query = "INSERT INTO {$wpdb->usermeta} (user_id, meta_key, meta_value) SELECT u.ID, 'last_activity', u.user_registered FROM {$wpdb->users} u LEFT JOIN {$wpdb->usermeta} um ON u.ID = um.user_id AND um.meta_key = 'last_activity' AND u.user_status = 0 WHERE um.user_id IS NULL;";

	// Insert the last_activity meta for the users who don't have it.
	$wpdb->query($insert_query); // phpcs:ignore
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_6_51' ) && ! function_exists( 'bb_update_to_2_6_51' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_6_51()}.
	 *
	 * @deprecated Use bboss_update_to_2_6_51() instead.
	 */
	function bb_update_to_2_6_51() {
		return bboss_update_to_2_6_51();
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete all existing group entries from the suspended table that were added when a user was suspended.
 *
 * @since BuddyBoss 2.6.80
 *
 * @return void
 */
function bboss_update_to_2_6_70() {
	global $wpdb;
	$bp_prefix             = function_exists( 'bboss_core_get_table_prefix' ) ? bboss_core_get_table_prefix() : $wpdb->base_prefix;
	$suspend_table         = $bp_prefix . 'bp_suspend';
	$suspend_details_table = $bp_prefix . 'bp_suspend_details';
	$moderation_table      = $bp_prefix . 'bp_moderation';
	$moderation_meta_table = $bp_prefix . 'bp_moderation_meta';

	// Check if the 'bp_suspend' table exists.
	$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $suspend_table ) );
	if ( $table_exists ) {

		// Get the IDs of the rows that will be deleted.
		$ids_to_delete = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$suspend_table} WHERE item_type = %s AND reported = 0",
				'groups'
			)
		);

		if ( ! empty( $ids_to_delete ) ) {

			// Convert IDs array to a comma-separated list for the IN clause.
			$ids_placeholder = implode( ',', array_fill( 0, count( $ids_to_delete ), '%d' ) );

			$suspend_details_table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $suspend_details_table ) );
			if ( $suspend_details_table_exists ) {

				// Delete related entries from the suspend details table.
				$wpdb->query(
					$wpdb->prepare(
						"DELETE FROM {$suspend_details_table} WHERE suspend_id IN ($ids_placeholder)", // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- the placeholders are built above, one per value passed.
						$ids_to_delete
					)
				);
			}

			$moderation_table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $moderation_table ) );
			if ( $moderation_table_exists ) {

				// Delete related entries from the moderation table.
				$wpdb->query(
					$wpdb->prepare(
						"DELETE FROM {$moderation_table} WHERE moderation_id IN ($ids_placeholder)", // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- the placeholders are built above, one per value passed.
						$ids_to_delete
					)
				);
			}

			$moderation_meta_table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $moderation_meta_table ) );
			if ( $moderation_meta_table_exists ) {

				// Delete related entries from the moderation meta table.
				$wpdb->query(
					$wpdb->prepare(
						"DELETE FROM {$moderation_meta_table} WHERE moderation_id IN ($ids_placeholder)", // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- the placeholders are built above, one per value passed.
						$ids_to_delete
					)
				);
			}

			// Delete the rows from the suspend table.
			$wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$suspend_table} WHERE ID IN ($ids_placeholder)", // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- the placeholders are built above, one per value passed.
					$ids_to_delete
				)
			);
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_6_70' ) && ! function_exists( 'bb_update_to_2_6_70' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_6_70()}.
	 *
	 * @deprecated Use bboss_update_to_2_6_70() instead.
	 */
	function bb_update_to_2_6_70() {
		return bboss_update_to_2_6_70();
	}
}
// @bbwt-com-end compat-layer


/**
 * Enable the member and group directory count option for existing installations.
 *
 * @since BuddyBoss 2.8.10
 *
 * @return void
 */
function bboss_update_to_2_6_80() {
	bboss_update_option( 'bb-enable-content-counts', 1 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_6_80' ) && ! function_exists( 'bb_update_to_2_6_80' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_6_80()}.
	 *
	 * @deprecated Use bboss_update_to_2_6_80() instead.
	 */
	function bb_update_to_2_6_80() {
		return bboss_update_to_2_6_80();
	}
}
// @bbwt-com-end compat-layer


/**
 * Fixed count for my connection.
 * Add updated_time column in activity table.
 *
 * @since BuddyBoss 2.8.20
 */
function bboss_update_to_2_8_20() {
	$is_already_run = get_transient( 'bb_update_to_2_8_20' );
	if ( $is_already_run ) {
		return;
	}

	// Set a transient to avoid running the update multiple times within an hour.
	set_transient( 'bb_update_to_2_8_20', 'yes', HOUR_IN_SECONDS );

	if ( bboss_is_active( 'moderation' ) ) {
		bboss_create_background_member_friends_count();
	}

	global $wpdb;

	$bp_prefix = function_exists( 'bboss_core_get_table_prefix' ) ? bboss_core_get_table_prefix() : $wpdb->base_prefix;

	// Check if the 'bp_activity' table exists.
	$activity_table = $bp_prefix . 'bp_activity';
	$table_exists   = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $activity_table ) ); // phpcs:ignore
	if ( $table_exists ) {

		// Add 'date_updated' column in 'bp_activity' table.
		$column_exists = $wpdb->query( "SHOW COLUMNS FROM {$activity_table} LIKE 'date_updated'" ); // phpcs:ignore
		if ( empty( $column_exists ) ) {
			$wpdb->query( "ALTER TABLE {$activity_table} ADD `date_updated` datetime NOT NULL AFTER `date_recorded`" ); // phpcs:ignore
		} else {
			// Handle case when WordPress creates the column automatically from the create query.

			// Get the current column order.
			$columns = $wpdb->get_results( "SHOW COLUMNS FROM {$activity_table}", ARRAY_A ); // phpcs:ignore

			$column_positions = array();
			foreach ( $columns as $index => $column ) {
				$column_positions[] = $column['Field'];
			}

			// Check if 'date_updated' is already after 'date_recorded'.
			$date_recorded_index = array_search( 'date_recorded', $column_positions, true );
			$date_updated_index  = array_search( 'date_updated', $column_positions, true );

			// If 'date_updated' is not already after 'date_recorded', modify its position.
			if ( false !== $date_recorded_index && false !== $date_updated_index && ( $date_recorded_index + 1 ) !== $date_updated_index ) {
				$wpdb->query( "ALTER TABLE {$activity_table} MODIFY `date_updated` datetime NOT NULL AFTER `date_recorded`" ); // phpcs:ignore
			}
		}

		// Populate 'date_updated' with the value of 'date_recorded'.
		$wpdb->query( "UPDATE {$activity_table} SET `date_updated` = `date_recorded` WHERE date_updated IS NULL OR date_updated = '0000-00-00 00:00:00'" ); // phpcs:ignore

		// Get all existing indexes for the table.
		$indexes = $wpdb->get_col( $wpdb->prepare( 'SELECT index_name FROM INFORMATION_SCHEMA.STATISTICS WHERE table_schema = DATABASE() AND table_name = %s', $activity_table ) ); //phpcs:ignore

		// Add key for date_updated if it doesn't exist.
		if ( ! in_array( 'date_updated', $indexes, true ) ) {
			$wpdb->query( "ALTER TABLE {$activity_table} ADD KEY `date_updated` (`date_updated`)" ); //phpcs:ignore
		}
	}

	// Migrate activity tabs settings to filters.
	$enable_activity_tabs = (bool) bboss_get_option( '_bp_enable_activity_tabs', false );
	if ( ! $enable_activity_tabs ) {
		bboss_update_option( 'bb_activity_filter_options', array( 'all' => 1 ) );
		bboss_update_option( 'bb_activity_timeline_filter_options', array( 'just-me' => 1 ) );
	}

	bboss_update_option(
		'bb_activity_sorting_options',
		array(
			'date_recorded' => 1,
			'date_updated'  => 1,
		)
	);
	bboss_update_option( 'bb_enable_activity_search', true );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_8_20' ) && ! function_exists( 'bb_update_to_2_8_20' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_8_20()}.
	 *
	 * @deprecated Use bboss_update_to_2_8_20() instead.
	 */
	function bb_update_to_2_8_20() {
		return bboss_update_to_2_8_20();
	}
}
// @bbwt-com-end compat-layer


/**
 * Migrate for BuddyBoss 2.9.20.
 *
 * @since BuddyBoss 2.9.20
 *
 * @return void
 */
function bboss_update_to_2_9_2() {
	global $wpdb;

	$postmeta_table = $wpdb->prefix . 'postmeta';
	$activity_table = $wpdb->base_prefix . 'bp_activity';

	$updates = array(
		array(
			'table'    => $wpdb->base_prefix . 'bp_media',
			'key_name' => 'bp_media_activity_id',
		),
		array(
			'table'    => $wpdb->base_prefix . 'bp_document',
			'key_name' => 'bp_document_activity_id',
		),
		array(
			'table'    => $wpdb->base_prefix . 'bp_media',
			'key_name' => 'bp_video_activity_id',
		),
	);

	// Check activity table exists.
	if ( ! $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $activity_table ) ) ) {
		return;
	}

	// Filter to only existing tables.
	$updates = array();
	foreach ( $updates as $update ) {
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $update['table'] ) ) ) {
			$updates[] = $update;
		}
	}

	foreach ( $updates as $update ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			"UPDATE {$update['table']} m
			INNER JOIN {$postmeta_table} pm
				ON m.attachment_id = pm.post_id AND pm.meta_key = '{$update['key_name']}'
			INNER JOIN {$activity_table} a
				ON pm.meta_value = a.id AND a.type = 'activity_comment'
			SET m.privacy = 'comment'
			WHERE m.privacy = 'grouponly' AND m.attachment_id IS NOT NULL"
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_9_2' ) && ! function_exists( 'bb_update_to_2_9_2' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_9_2()}.
	 *
	 * @deprecated Use bboss_update_to_2_9_2() instead.
	 */
	function bb_update_to_2_9_2() {
		return bboss_update_to_2_9_2();
	}
}
// @bbwt-com-end compat-layer


/**
 * Migrate for BuddyBoss 2.10.0.
 *
 * @since BuddyBoss 2.10.0
 */
function bboss_update_to_2_9_4() {
	// Purge all the cache for API.
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		// Clear groups API cache.
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-groups' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_9_4' ) && ! function_exists( 'bb_update_to_2_9_4' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_9_4()}.
	 *
	 * @deprecated Use bboss_update_to_2_9_4() instead.
	 */
	function bb_update_to_2_9_4() {
		return bboss_update_to_2_9_4();
	}
}
// @bbwt-com-end compat-layer


/**
 * Add index for activity table.
 *
 * @since BuddyBoss 2.11.0
 *
 * @return void
 */
function bboss_update_to_2_9_50() {
	global $wpdb;

	$is_already_run = get_transient( 'bb_update_to_2_9_50' );
	if ( $is_already_run ) {
		return;
	}

	set_transient( 'bb_update_to_2_9_50', 'yes', HOUR_IN_SECONDS );

	$bp_prefix      = function_exists( 'bboss_core_get_table_prefix' ) ? bboss_core_get_table_prefix() : $wpdb->base_prefix;
	$activity_table = $bp_prefix . 'bp_activity';
	$table_exists   = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $activity_table ) ); // phpcs:ignore

	// Check if the activity table exists.
	if ( $table_exists ) {

		// Check if index activity_type_is_spam exists for the table.
		$index_exists = $wpdb->get_var( $wpdb->prepare( 'SELECT index_name FROM INFORMATION_SCHEMA.STATISTICS WHERE table_schema = DATABASE() AND table_name = %s AND index_name = %s', $activity_table, 'activity_type_is_spam' ) ); //phpcs:ignore

		// Add index for activity_type_is_spam if it doesn't exist.
		if ( empty( $index_exists ) ) {
			$wpdb->query( $wpdb->prepare( "ALTER TABLE {$activity_table} ADD KEY activity_type_is_spam (type,is_spam)" ) ); //phpcs:ignore
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_9_50' ) && ! function_exists( 'bb_update_to_2_9_50' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_9_50()}.
	 *
	 * @deprecated Use bboss_update_to_2_9_50() instead.
	 */
	function bb_update_to_2_9_50() {
		return bboss_update_to_2_9_50();
	}
}
// @bbwt-com-end compat-layer


/**
 * Migrate for BuddyBoss 2.13.0.
 *
 * @since BuddyBoss 2.13.0
 *
 * @return void
 */
function bboss_update_to_2_10_1() {
	global $wpdb;

	$bp_prefix = function_exists( 'bboss_core_get_table_prefix' ) ? bboss_core_get_table_prefix() : $wpdb->base_prefix;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$table_exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $bp_prefix . 'bp_activity' ) ); // phpcs:ignore
	if ( $table_exists ) {
		// Add 'post_title' column in 'bp_activity' table.
		$row = $wpdb->get_results( $wpdb->prepare( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE table_schema= %s AND table_name = %s AND column_name = 'post_title'", DB_NAME, $bp_prefix . 'bp_activity' ) ); // phpcs:ignore
		if ( empty( $row ) ) {
			$wpdb->query( "ALTER TABLE {$bp_prefix}bp_activity ADD `post_title` text DEFAULT NULL AFTER `action`" ); //phpcs:ignore

			$indexes = $wpdb->get_col( $wpdb->prepare( 'SELECT index_name FROM INFORMATION_SCHEMA.STATISTICS WHERE table_schema = DATABASE() AND table_name = %s', $bp_prefix . 'bp_activity' ) ); //phpcs:ignore
			if ( ! in_array( 'post_title', $indexes, true ) ) {
				$wpdb->query( "ALTER TABLE {$bp_prefix}bp_activity ADD KEY `post_title` (`post_title`(191))" ); //phpcs:ignore
			}
			if ( ! in_array( 'bb_post_title', $indexes, true ) ) {
				$wpdb->query( "ALTER TABLE {$bp_prefix}bp_activity ADD FULLTEXT KEY `bb_post_title` (`post_title`)" ); //phpcs:ignore
			}
			if ( ! in_array( 'bb_content', $indexes, true ) ) {
				$wpdb->query( "ALTER TABLE {$bp_prefix}bp_activity ADD FULLTEXT KEY `bb_content` (`content`)" ); //phpcs:ignore
			}
			if ( ! in_array( 'bb_title_content', $indexes, true ) ) {
				$wpdb->query( "ALTER TABLE {$bp_prefix}bp_activity ADD FULLTEXT KEY `bb_title_content` (`post_title`, `content`)" ); //phpcs:ignore
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_10_1' ) && ! function_exists( 'bb_update_to_2_10_1' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_10_1()}.
	 *
	 * @deprecated Use bboss_update_to_2_10_1() instead.
	 */
	function bb_update_to_2_10_1() {
		return bboss_update_to_2_10_1();
	}
}
// @bbwt-com-end compat-layer


/**
 * Migrate for BuddyBoss 2.17.0.
 *
 * @since BuddyBoss 2.17.0
 *
 * @return void
 */
function bboss_update_to_2_16_1() {
	// Purge all the cache for API.
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		// Clear activity API cache.
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp_activity' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_2_16_1' ) && ! function_exists( 'bb_update_to_2_16_1' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_2_16_1()}.
	 *
	 * @deprecated Use bboss_update_to_2_16_1() instead.
	 */
	function bb_update_to_2_16_1() {
		return bboss_update_to_2_16_1();
	}
}
// @bbwt-com-end compat-layer


/**
 * Migration for BuddyBoss 3.0.0 - Settings 2.0 feature activation.
 *
 * Seeds bb-active-features based on existing settings so the new
 * feature cards reflect the user's prior configuration.
 *
 * @since BuddyBoss 3.0.0
 */
function bboss_update_to_3_0_0() {

	// Seed media section toggle defaults when media component is active.
	// This runs regardless of reactions migration state.
	$active_components = bboss_get_option( 'bp-active-components', array() );
	if ( isset( $active_components['media'] ) ) {
		bboss_seed_media_section_toggle_defaults();
	}

	$active_features = bboss_get_option( 'bb-active-features', array() );

	// Reactions migration: only run if not yet migrated.
	if ( ! isset( $active_features['reactions'] ) ) {
		// Check the legacy bb_all_reactions option.
		// Default: array( 'activity' => true, 'activity_comment' => true ).
		$all_reactions = (array) bboss_get_option( 'bb_all_reactions', array() );

		// If ANY reaction type was enabled, enable the reactions feature.
		$any_enabled = false;
		foreach ( $all_reactions as $value ) {
			if ( ! empty( $value ) ) {
				$any_enabled = true;
				break;
			}
		}

		$active_features['reactions'] = $any_enabled ? 1 : 0;
	}

	// reCAPTCHA migration: auto-enable if already connected.
	if ( ! isset( $active_features['recaptcha'] ) ) {
		$recaptcha_settings = bboss_get_option( 'bb_recaptcha', array() );
		$is_connected       = ! empty( $recaptcha_settings['connection_status'] ) && 'connected' === $recaptcha_settings['connection_status'];

		$active_features['recaptcha'] = $is_connected ? 1 : 0;
	}

	bboss_update_option( 'bb-active-features', $active_features );

	// Migrate legacy group avatar type: 'legacy' option removed from Settings 2.0.
	$avatar_type = bboss_get_option( 'bp-default-group-avatar-type', 'buddyboss' );
	if ( 'legacy' === $avatar_type ) {
		bboss_update_option( 'bp-default-group-avatar-type', 'buddyboss' );
	}

	// Migrate legacy profile avatar type: 'legacy' option removed from Settings 2.0.
	$profile_avatar_type = bboss_get_option( 'bp-default-profile-avatar-type', 'buddyboss' );
	if ( 'legacy' === $profile_avatar_type ) {
		bboss_update_option( 'bp-default-profile-avatar-type', 'buddyboss' );
	}

	bboss_migrate_email_type_groups();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_3_0_0' ) && ! function_exists( 'bb_update_to_3_0_0' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_3_0_0()}.
	 *
	 * @deprecated Use bboss_update_to_3_0_0() instead.
	 */
	function bb_update_to_3_0_0() {
		return bboss_update_to_3_0_0();
	}
}
// @bbwt-com-end compat-layer


/**
 * Companion migration for DB version 23584 — canonicalize ReadyLaunch
 * sidebar/menu/pages option shapes. Runs alongside bboss_update_to_3_0_0() as
 * part of the same 3.0.0 release migration block.
 *
 * The legacy ReadyLaunch onboarding wizard persisted these options as sequential
 * arrays:
 *   bb_rl_activity_sidebars        [ 'complete_profile', 'latest_updates', ... ]
 *   bb_rl_member_profile_sidebars  [ 'complete_profile', 'connections', ... ]
 *   bb_rl_groups_sidebars          [ 'about_group', 'group_members' ]
 *   bb_rl_enabled_pages            [ 'registration', 'courses' ]
 *   bb_rl_side_menu                [ { id, enabled, order, icon }, ... ]
 *
 * Settings 2.0 expects the associative-map shape:
 *   { complete_profile: 1, latest_updates: 1, ... }
 *   { activity_feed: { enabled, order, icon }, ... }
 *
 * Reading the legacy shape into the Settings 2.0 React admin renders every
 * toggle as unchecked because the AJAX layer's `array_map( 'absint', ... )`
 * coerces the string members to `0`. This one-shot migration reads each
 * option, normalizes via the same helpers the save-side sanitize callbacks
 * use, and writes back. Idempotent — values already in canonical shape pass
 * through unchanged.
 *
 * @since BuddyBoss 3.0.0
 *
 * @return void
 */
function bboss_rl_migrate_settings() {
	// Independent idempotency flag — the outer DB-version gate is shared with
	// `bb_update_to_3_0_0()`. If that partially fails, the gate stays open and
	// the version updater re-enters on every request until it succeeds. This
	// migration is self-idempotent (list-to-map conversions no-op on already
	// canonical data), but an explicit flag still saves five option reads +
	// two helper calls per request during an incident window.
	if ( bboss_get_option( 'bb_rl_shapes_migrated' ) ) {
		return;
	}

	if ( ! function_exists( 'bboss_appearance_normalize_list_to_map' ) || ! function_exists( 'bboss_appearance_normalize_side_menu_shape' ) ) {
		return;
	}

	// Sequential list → associative `{ key => 1 }` map.
	$list_options = array(
		'bb_rl_activity_sidebars',
		'bb_rl_member_profile_sidebars',
		'bb_rl_groups_sidebars',
		'bb_rl_enabled_pages',
	);
	foreach ( $list_options as $option_name ) {
		$stored = bboss_get_option( $option_name, null );
		if ( null === $stored || ! is_array( $stored ) ) {
			continue;
		}
		$normalized = bboss_appearance_normalize_list_to_map( $stored );
		if ( $normalized !== $stored ) {
			bboss_update_option( $option_name, $normalized );
		}
	}

	// Sequential list of item objects → associative map keyed by id.
	$side_menu = bboss_get_option( 'bb_rl_side_menu', null );
	if ( null !== $side_menu && is_array( $side_menu ) ) {
		$normalized_menu = bboss_appearance_normalize_side_menu_shape( $side_menu );
		if ( $normalized_menu !== $side_menu ) {
			bboss_update_option( 'bb_rl_side_menu', $normalized_menu );
		}
	}

	// Mark as complete so future `bp_version_updater` runs short-circuit even
	// if the outer DB version bump happens to fail mid-flight.
	//
	// @todo: Remove after 3 release. Once every active site has run this
	// migration the flag and the entire `bb_rl_migrate_settings()` function
	// can be deleted along with its idempotency short-circuit at the top.
	bboss_update_option( 'bb_rl_shapes_migrated', 1 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_rl_migrate_settings' ) && ! function_exists( 'bb_rl_migrate_settings' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_rl_migrate_settings()}.
	 *
	 * @deprecated Use bboss_rl_migrate_settings() instead.
	 */
	function bb_rl_migrate_settings() {
		return bboss_rl_migrate_settings();
	}
}
// @bbwt-com-end compat-layer


/**
 * Seed media section toggle defaults into the database.
 *
 * Ensures that bb_media_*_support options exist in the DB with a default
 * value of 1 (enabled) so that frontend/backend code reading them via
 * get_option() or bboss_get_option() gets `1` instead of `false`.
 *
 * @since BuddyBoss 3.0.0
 */
function bboss_seed_media_section_toggle_defaults() {
	$media_section_toggles = array(
		'bb_media_photos_support',
		// @bbwt-com-start addons-media
		'bb_media_videos_support',
		'bb_media_documents_support',
		// @bbwt-com-end addons-media
		'bb_media_emoji_support',
		// @bbwt-com-start addons-media
		'bb_media_gif_support',
		// @bbwt-com-end addons-media
	);

	foreach ( $media_section_toggles as $toggle ) {
		if ( false === bboss_get_option( $toggle, false ) ) {
			bboss_update_option( $toggle, 1 );
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_seed_media_section_toggle_defaults' ) && ! function_exists( 'bb_seed_media_section_toggle_defaults' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_seed_media_section_toggle_defaults()}.
	 *
	 * @deprecated Use bboss_seed_media_section_toggle_defaults() instead.
	 */
	function bb_seed_media_section_toggle_defaults() {
		return bboss_seed_media_section_toggle_defaults();
	}
}
// @bbwt-com-end compat-layer


/**
 * Seed media section toggle defaults when media feature is activated.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $feature_id The feature ID that was activated.
 */
function bboss_on_media_feature_activated( $feature_id ) {
	if ( 'media' === $feature_id ) {
		bboss_seed_media_section_toggle_defaults();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_on_media_feature_activated' ) && ! function_exists( 'bb_on_media_feature_activated' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_on_media_feature_activated()}.
	 *
	 * @deprecated Use bboss_on_media_feature_activated() instead.
	 */
	function bb_on_media_feature_activated( $feature_id ) {
		return bboss_on_media_feature_activated( $feature_id );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bb_feature_activated', 'bb_on_media_feature_activated' );

/**
 * Backfill bb_email_group term meta for all bp_email_type taxonomy terms.
 *
 * Email situations in Settings 2.0 are grouped by category (Activity, Groups, etc.).
 * The group is resolved from the schema 'group' key at runtime, but the schema only
 * includes email types from ACTIVE components. When a component is disabled, its email
 * types disappear from the schema and would fall to "Other" group.
 *
 * This migration writes the group as term meta so it persists regardless of component state.
 * Uses a hardcoded map of all known BB email types — safe because these slugs are controlled
 * by BuddyBoss and never change.
 *
 * @since BuddyBoss 3.0.0
 */
function bboss_migrate_email_type_groups() {

	// One-time migration guard — skip if already completed.
	if ( bboss_get_option( 'bb_email_type_groups_migrated' ) ) {
		return;
	}

	$taxonomy = function_exists( 'bboss_get_email_tax_type' ) ? bboss_get_email_tax_type() : 'bp_email_type';
	$terms    = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
		)
	);

	if ( empty( $terms ) || is_wp_error( $terms ) ) {
		return;
	}

	// Complete map of all known email type slugs to group keys.
	// This covers the email types from the core schema, the notification classes and known integrations.
	$group_map = array(
		// Account.
		'core-user-registration'              => 'account',
		'core-user-registration-with-blog'    => 'account',
		'settings-verify-email-change'        => 'account',
		'invites-member-invite'               => 'account',
		'content-moderation-email'            => 'account',
		'user-moderation-email'               => 'account',
		'settings-password-changed'           => 'account',
		'zoom-scheduled-meeting-email'        => 'account',
		'zoom-scheduled-webinar-email'        => 'account',

		// Activity.
		'activity-at-message'                 => 'activity',
		'activity-comment'                    => 'activity',
		'activity-comment-author'             => 'activity',
		'new-activity-following'              => 'activity',
		'new-activity-following-poll'         => 'activity',
		'new-comment-reply'                   => 'activity',
		'new-mention'                         => 'activity',

		// Groups & Discussions.
		'groups-at-message'                   => 'groups_discussions',
		'groups-details-updated'              => 'groups_discussions',
		'groups-member-promoted'              => 'groups_discussions',
		'groups-invitation'                   => 'groups_discussions',
		'groups-membership-request'           => 'groups_discussions',
		'groups-membership-request-accepted'  => 'groups_discussions',
		'groups-membership-request-rejected'  => 'groups_discussions',
		'groups-new-activity'                 => 'groups_discussions',
		'groups-new-discussion'               => 'groups_discussions',
		'new-mention-group'                   => 'groups_discussions',

		// Forums (under Groups & Discussions).
		'bbp-new-forum-reply'                 => 'groups_discussions',
		'bbp-new-forum-topic'                 => 'groups_discussions',

		// Connections.
		'new-follower'                        => 'connections',
		'friends-request'                     => 'connections',
		'friends-request-accepted'            => 'connections',

		// Messages.
		'messages-unread'                     => 'messages',
		'messages-unread-digest'              => 'messages',
		'group-message-email'                 => 'messages',
		'group-message-digest'                => 'messages',
	);

	/**
	 * Filters the email type group map used during migration.
	 *
	 * Other plugins can add their email types to the migration
	 * so they get proper group assignment instead of falling to "Other".
	 *
	 * @since BuddyBoss 3.0.0
	 *
	 * @param array $group_map Email type slug => group key map.
	 */
	$group_map = apply_filters( 'bb_email_type_group_migration_map', $group_map );

	foreach ( $terms as $term ) {
		if ( isset( $group_map[ $term->slug ] ) ) {
			// Known term — always set the correct group (overwrites stale values).
			update_term_meta( $term->term_id, 'bb_email_group', sanitize_key( $group_map[ $term->slug ] ) );
		} else {
			// Unknown/third-party term — only set if no meta exists (don't overwrite).
			$existing = get_term_meta( $term->term_id, 'bb_email_group', true );
			if ( empty( $existing ) ) {
				update_term_meta( $term->term_id, 'bb_email_group', 'other' );
			}
		}
	}

	// Mark migration as completed so it doesn't run again.
	bboss_update_option( 'bb_email_type_groups_migrated', true );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_migrate_email_type_groups' ) && ! function_exists( 'bb_migrate_email_type_groups' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_migrate_email_type_groups()}.
	 *
	 * @deprecated Use bboss_migrate_email_type_groups() instead.
	 */
	function bb_migrate_email_type_groups() {
		return bboss_migrate_email_type_groups();
	}
}
// @bbwt-com-end compat-layer


/**
 * Migration for DB version 23601 — clean up `_none` member_type meta rows
 * the Settings 2.0 React profile-field modal saved by mistake on 3.0.0 / 3.0.1.
 *
 * The modal defaulted its "Profile Types" dropdown to "All Profile Types"
 * but the save handler routed the empty selection through
 * `$field->set_member_types( array() )` — which stores the `_none` sentinel
 * (see `class-bboss-xprofile-field.php:753`) instead of clearing the meta.
 * Admins saw "No Profile Type Users" rendered next time they opened the
 * field, and the field was hidden from every profile type.
 *
 * This pass deletes every `member_type` meta row whose value is `_none`.
 * Trade-off: any field an admin intentionally configured for
 * "No Profile Type Users" only on 3.0.0 / 3.0.1 will also become
 * unrestricted. The intentional case is rare; the buggy case is the
 * common one. Caller already gates this on the 3.0.0–3.0.1 upgrade
 * window so legacy (pre-3.0.0) explicit `_none` selections are
 * preserved.
 *
 * Idempotent — re-running on already-clean data is a no-op.
 *
 * @since BuddyBoss 3.0.3
 *
 * @return void
 */
function bboss_update_to_3_0_3() {
	global $wpdb;
	$bp = bboss();

	if ( empty( $bp->profile->table_name_meta ) ) {
		return;
	}

	$table = $bp->profile->table_name_meta;

	// One query to find affected field IDs so we can clear per-field caches
	// after deletion. `_none` is the exact sentinel `set_member_types()`
	// writes when given an empty input array.
	$field_ids = $wpdb->get_col(
		$wpdb->prepare(
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table from $bp->profile->table_name_meta is plugin-controlled.
			"SELECT object_id FROM {$table} WHERE object_type = %s AND meta_key = %s AND meta_value = %s",
			'field',
			'member_type',
			'_none'
		)
	);

	if ( empty( $field_ids ) ) {
		return;
	}

	foreach ( $field_ids as $field_id ) {
		bboss_xprofile_delete_meta( (int) $field_id, 'field', 'member_type' );
	}

	// Mirror the cache invalidation that
	// `bp_xprofile_clear_member_type_cache` performs — the global
	// `field_member_types` cache aggregates all fields' member-type
	// associations, so a bulk delete invalidates it once at the end
	// rather than per-field.
	wp_cache_delete( 'field_member_types', 'bp_xprofile' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_3_0_3' ) && ! function_exists( 'bb_update_to_3_0_3' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_3_0_3()}.
	 *
	 * @deprecated Use bboss_update_to_3_0_3() instead.
	 */
	function bb_update_to_3_0_3() {
		return bboss_update_to_3_0_3();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Whether the current site is entitled to the BuddyBoss Addons bundle.
 *
 * Entitlement = Mothership present AND active license AND the catalog carries
 * the buddyboss-addons product AND the products API did not error. The plan's
 * catalog is the single source of truth — plans not entitled to the bundle
 * simply do not carry the product. Never returns true on an errored catalog
 * read.
 *
 * @since BuddyBoss 3.4.2
 *
 * @return bool True when entitled.
 */
function bboss_is_entitled_to_addons() {

	/**
	 * Short-circuit the BuddyBoss Addons entitlement decision.
	 *
	 * Return a non-null boolean to override the result before any Mothership
	 * call. This is the seam the test suite and integrators use to force the
	 * decision without a live license/catalog lookup (the checks below all
	 * short-circuit to false when the Mothership layer is absent).
	 *
	 * @since BuddyBoss 3.4.2
	 *
	 * @param bool|null $override Non-null boolean to force the decision, or null to compute it.
	 */
	$override = apply_filters( 'bb_pre_is_entitled_to_addons', null );
	if ( null !== $override ) {
		return (bool) $override;
	}

	$entitled = false;
	$product  = null;

	// @bbwt-com-start licence-state-probes
	$has_mothership = class_exists( '\BuddyBoss\Core\Admin\Mothership\BB_Plugin_Connector' )
		&& class_exists( '\BuddyBoss\Core\Admin\Mothership\BB_Addons_Manager' );

	if ( ! $has_mothership ) {
		return false;
	}

	$connector = new \BuddyBoss\Core\Admin\Mothership\BB_Plugin_Connector();

	if ( ! $connector->getLicenseActivationStatus() ) {
		return false;
	}

	// Fetch the product first (warms the products transient), then read the
	// error flag from that same warm cache. An errored read returns false.
	$product = \BuddyBoss\Core\Admin\Mothership\BB_Addons_Manager::checkProductBySlug( 'buddyboss-addons' );

	if ( \BuddyBoss\Core\Admin\Mothership\BB_Addons_Manager::productsApiErrored() ) {
		return false;
	}

	$entitled = ! empty( $product );
	// @bbwt-com-end licence-state-probes

	/**
	 * Filters the computed BuddyBoss Addons entitlement decision.
	 *
	 * Runs only when the decision was computed (not short-circuited by
	 * `bb_pre_is_entitled_to_addons`); use this to adjust the final value with
	 * the matched product in hand.
	 *
	 * @since BuddyBoss 3.4.2
	 *
	 * @param bool        $entitled Whether the site is entitled.
	 * @param object|null $product  The matched product object, or null.
	 */
	return (bool) apply_filters( 'bb_is_entitled_to_addons', $entitled, $product );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_entitled_to_addons' ) && ! function_exists( 'bb_is_entitled_to_addons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_entitled_to_addons()}.
	 *
	 * @deprecated Use bboss_is_entitled_to_addons() instead.
	 */
	function bb_is_entitled_to_addons() {
		return bboss_is_entitled_to_addons();
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether the buddyboss-addons plugin is active.
 *
 * @since BuddyBoss 3.4.2
 *
 * @return bool True when active.
 */
function bboss_is_addons_plugin_active() {
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	return is_plugin_active( 'buddyboss-addons/buddyboss-addons.php' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_addons_plugin_active' ) && ! function_exists( 'bb_is_addons_plugin_active' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_addons_plugin_active()}.
	 *
	 * @deprecated Use bboss_is_addons_plugin_active() instead.
	 */
	function bb_is_addons_plugin_active() {
		return bboss_is_addons_plugin_active();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

// @bbwt-com-start installers
/**
 * Raise one of the BuddyBoss Add-ons notice flags on the BuddyBoss root site, autoloaded.
 *
 * The notice looks for the flags in the autoloaded options only (see
 * bboss_addons_bundle_notice_get_flag()), so a normal admin page spends no query on them.
 * update_option() keeps the autoload of an existing row when the value is unchanged, so a
 * row that something stored with autoload off (a database optimiser, manual tuning) is
 * stored again, autoloaded.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param string $option Flag option name.
 *
 * @return void
 */
function bboss_addons_bundle_raise_notice_flag( $option ) {
	$root_blog_id = (int) bboss_get_root_blog_id();
	$switched     = is_multisite() && get_current_blog_id() !== $root_blog_id;

	if ( $switched ) {
		switch_to_blog( $root_blog_id );
	}

	update_option( $option, 1, true );

	if ( ! array_key_exists( $option, wp_load_alloptions() ) ) {
		delete_option( $option );
		add_option( $option, 1, '', true );
	}

	if ( $switched ) {
		restore_current_blog();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_addons_bundle_raise_notice_flag' ) && ! function_exists( 'bb_addons_bundle_raise_notice_flag' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_addons_bundle_raise_notice_flag()}.
	 *
	 * @deprecated Use bboss_addons_bundle_raise_notice_flag() instead.
	 */
	function bb_addons_bundle_raise_notice_flag( $option ) {
		return bboss_addons_bundle_raise_notice_flag( $option );
	}
}
// @bbwt-com-end compat-layer


/**
 * One-time upgrade migration: offer the BuddyBoss Addons bundle to entitled customers.
 *
 * Invoked once from bboss_version_updater() (PROD-10242). When the licence includes
 * Add-ons and Add-ons is not active, it raises the `bb_addons_bundle_install_notice`
 * flag. bboss_addons_bundle_render_notice() then shows an "Install & activate" (or
 * "Activate") button to users who can install plugins. Platform never installs or
 * activates another plugin without that click. No capability gate here:
 * bboss_version_updater() runs on the first admin request after the update, whoever
 * makes it, and only the notice is gated. Writes no feature settings.
 *
 * @since BuddyBoss 3.4.2
 * @since BuddyBoss 3.8.3 Raises the admin notice instead of installing and activating Add-ons, and stores its flag autoloaded.
 *
 * @return void
 */
function bboss_install_addons_bundle_on_upgrade() {
	// Already active → nothing to offer (checked first: no license lookup).
	if ( bboss_is_addons_plugin_active() ) {
		return;
	}

	if ( ! bboss_is_entitled_to_addons() ) {
		return;
	}

	bboss_addons_bundle_raise_notice_flag( 'bb_addons_bundle_install_notice' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_install_addons_bundle_on_upgrade' ) && ! function_exists( 'bb_install_addons_bundle_on_upgrade' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_install_addons_bundle_on_upgrade()}.
	 *
	 * @deprecated Use bboss_install_addons_bundle_on_upgrade() instead.
	 */
	function bb_install_addons_bundle_on_upgrade() {
		return bboss_install_addons_bundle_on_upgrade();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end installers

/**
 * Purge the App API cache of forum topics and replies.
 *
 * The topics and reply REST endpoints now return the legacy oEmbed (`preview_data`,
 * `link_embed_url`) for posts saved without `_link_embed` meta, as the web already shows.
 * Responses cached before the update still hold the empty preview for up to 30 days, so
 * clear them once on the upgrade (PROD-10630).
 *
 * @since BuddyBoss 3.6.2
 *
 * @return void
 */
function bboss_purge_forums_api_cache_for_legacy_embed() {
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bbp-topics' );
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bbp-replies' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_purge_forums_api_cache_for_legacy_embed' ) && ! function_exists( 'bb_purge_forums_api_cache_for_legacy_embed' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_purge_forums_api_cache_for_legacy_embed()}.
	 *
	 * @deprecated Use bboss_purge_forums_api_cache_for_legacy_embed() instead.
	 */
	function bb_purge_forums_api_cache_for_legacy_embed() {
		return bboss_purge_forums_api_cache_for_legacy_embed();
	}
}
// @bbwt-com-end compat-layer


/**
 * Start the draft cleanup on upgrade.
 *
 * Records the epoch that timestamp-less legacy drafts age from, queues the
 * `bb_draft_oneshot` continuation, and only THEN runs the first healing
 * slice synchronously (bounded by its time budget) so already-affected
 * sites - where oversized draft rows poison the per-user meta cache entry -
 * begin recovering on the upgrade request itself, even on hosts where
 * loopback requests and cron are unreliable. The continuation is queued
 * first because this routine runs inside a non-resumable window: see the
 * inline note. It is unscheduled again when the slice completes, and the
 * `wp bb drafts cleanup` WP-CLI command can drain it manually.
 *
 * Idempotent: the epoch is only recorded once, disposal of an absent row
 * is a no-op, and the `bb_drafts_cleanup_on_upgrade` option timestamps the
 * last synchronous slice so the updater firing more than once inside an
 * upgrade window cannot repeat it.
 *
 * @since BuddyBoss 3.7.1
 *
 * @return void
 */
function bboss_drafts_cleanup_on_upgrade() {
	if ( ! get_site_option( 'bb_draft_cleanup_epoch' ) ) {
		update_site_option( 'bb_draft_cleanup_epoch', time() );
	}

	// Guarded with an autoload-false OPTION rather than a transient, for the
	// same reason bb_draft_oneshot_done is one: transients live in the very
	// object cache this routine repairs, so on the installs it exists for the
	// guard can evaporate and this 10-second synchronous slice would re-run on
	// every admin request in the upgrade window.
	$last_started = (int) get_site_option( 'bb_drafts_cleanup_on_upgrade', 0 );

	if ( $last_started && ( time() - $last_started ) < HOUR_IN_SECONDS ) {
		return;
	}

	update_site_option( 'bb_drafts_cleanup_on_upgrade', time() );

	// Scheduled BEFORE the first slice runs, not after it. _bp_db_version is
	// bumped by bp_version_bump() inside bp_is_update() - before this updater
	// body executes - so bp_setup_updater() never re-enters it. A fatal or a
	// max_execution_time timeout inside the slice below would therefore skip
	// both the continuation AND the remaining migrations in this routine, with
	// no retry. Scheduling first means the healing still finishes on cron even
	// if this request dies (H1).
	// Scheduled on the ROOT blog: the healing is network-wide but this updater
	// runs on whichever subsite's admin loads first after the version bump, and
	// cron events are per-blog - so a naive schedule here could strand the
	// continuation on a low-traffic subsite's cron (L10).
	bboss_draft_oneshot_schedule( MINUTE_IN_SECONDS );

	$result = bboss_drafts_oneshot_batch( 10 );

	// Finished inside this request after all, so the queued continuation has
	// nothing left to do.
	if ( ! empty( $result['complete'] ) ) {
		bboss_draft_oneshot_unschedule();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_drafts_cleanup_on_upgrade' ) && ! function_exists( 'bb_drafts_cleanup_on_upgrade' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_drafts_cleanup_on_upgrade()}.
	 *
	 * @deprecated Use bboss_drafts_cleanup_on_upgrade() instead.
	 */
	function bb_drafts_cleanup_on_upgrade() {
		return bboss_drafts_cleanup_on_upgrade();
	}
}
// @bbwt-com-end compat-layer


/**
 * Purge the App API cache of activities.
 *
 * The activity REST endpoints now refuse an activity comment to users who cannot read
 * its root activity, such as non-members of a private or hidden group. Responses cached
 * before the update still hold those comments for up to 30 days, and the cache is read
 * before the REST permission check, so clear them once on the upgrade (PROD-10649).
 *
 * `bp-activity` also matches the per-item `bp-activity_<id>` groups.
 *
 * @since BuddyBoss 3.7.1
 *
 * @return void
 */
function bboss_purge_activity_api_cache_for_comment_access() {
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-activity' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_purge_activity_api_cache_for_comment_access' ) && ! function_exists( 'bb_purge_activity_api_cache_for_comment_access' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_purge_activity_api_cache_for_comment_access()}.
	 *
	 * @deprecated Use bboss_purge_activity_api_cache_for_comment_access() instead.
	 */
	function bb_purge_activity_api_cache_for_comment_access() {
		return bboss_purge_activity_api_cache_for_comment_access();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Restore the default document extensions when the saved list is empty.
 *
 * Before this release, bboss_update_to_2_4_10() and the toggle-only save of the
 * Settings 2.0 extensions field wrote an empty array to
 * `bp_document_extensions_support` on sites that had never saved the list.
 * The Manage File Extensions modal then showed no extensions, and the
 * seed that saves the default list skips the
 * option because the row exists. Uploads are not affected:
 * bboss_document_extensions_list() merges the defaults into the saved list, so
 * an empty, missing or default list allows the same types.
 *
 * Only an option that is exactly an empty array is changed. When the
 * defaults are loaded, they are saved now.
 * Otherwise the empty row is deleted, so the seed saves the defaults
 * on the first admin request where they are available. An admin who empties
 * the list after this upgrade keeps an empty list. The video list is left
 * alone: an empty video list blocks every video upload, so restoring the
 * defaults there would change which files members can upload.
 *
 * @since BuddyBoss 3.8.2
 *
 * @param array|null $defaults Optional. Default document list to save. Default null reads
 *                             bp_media_allowed_document_type() when it is loaded.
 *
 * @return void
 */
function bboss_repair_empty_document_extensions_on_upgrade( $defaults = null ) {
	$saved = bboss_get_option( 'bp_document_extensions_support', false );

	if ( array() !== $saved ) {
		return;
	}

	if ( null === $defaults ) {
		$defaults = function_exists( 'bp_media_allowed_document_type' ) ? bp_media_allowed_document_type() : array();
	}

	if ( ! empty( $defaults ) && is_array( $defaults ) ) {
		bboss_update_option( 'bp_document_extensions_support', $defaults );
		return;
	}

	bboss_delete_option( 'bp_document_extensions_support' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_repair_empty_document_extensions_on_upgrade' ) && ! function_exists( 'bb_repair_empty_document_extensions_on_upgrade' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_repair_empty_document_extensions_on_upgrade()}.
	 *
	 * @deprecated Use bboss_repair_empty_document_extensions_on_upgrade() instead.
	 */
	function bb_repair_empty_document_extensions_on_upgrade( $defaults = null ) {
		return bboss_repair_empty_document_extensions_on_upgrade( $defaults );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

/**
 * Queue the removal of plain session tokens stored by member switching.
 *
 * Before this release, switching to a member stored the original user's plain session token
 * as `switched_from_session` in the member's `session_tokens` user meta. WordPress removes
 * expired sessions only when it next writes that user's sessions, so the values stay for
 * members who don't log in again. The background job replaces each value with the keyed hash
 * that switching stores now.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return void
 */
function bboss_update_to_member_switching_session_hash() {
	$is_already_run = get_transient( 'bb_update_to_member_switching_session_hash' );
	if ( $is_already_run ) {
		return;
	}

	bboss_background_member_switching_session_hash();

	set_transient( 'bb_update_to_member_switching_session_hash', true, HOUR_IN_SECONDS );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_to_member_switching_session_hash' ) && ! function_exists( 'bb_update_to_member_switching_session_hash' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_to_member_switching_session_hash()}.
	 *
	 * @deprecated Use bboss_update_to_member_switching_session_hash() instead.
	 */
	function bb_update_to_member_switching_session_hash() {
		return bboss_update_to_member_switching_session_hash();
	}
}
// @bbwt-com-end compat-layer


/**
 * Register the background job that replaces plain member switching session tokens.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param int $last_meta_id Optional. Highest user meta ID already handled. Default 0.
 *
 * @return void
 */
function bboss_background_member_switching_session_hash( $last_meta_id = 0 ) {
	global $bb_background_updater, $wpdb;

	if ( empty( $bb_background_updater ) ) {
		return;
	}

	$table_name = $bb_background_updater::$table_name;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$total_bg = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT count(DISTINCT id) as total FROM {$table_name} WHERE `type` = %s AND `group` = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			'member_switching_session_hash',
			'bb_member_switching_session_hash'
		)
	);

	// Ensure that the background job count does not exceed 4.
	if ( ! empty( $total_bg->total ) && $total_bg->total > 4 ) {
		return;
	}

	$bb_background_updater->data(
		array(
			'type'     => 'member_switching_session_hash',
			'group'    => 'bb_member_switching_session_hash',
			'priority' => 5,
			'callback' => 'bboss_member_switching_session_hash_batch',
			'args'     => array( absint( $last_meta_id ) ),
		)
	);

	$bb_background_updater->save()->schedule_event();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_background_member_switching_session_hash' ) && ! function_exists( 'bb_background_member_switching_session_hash' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_background_member_switching_session_hash()}.
	 *
	 * @deprecated Use bboss_background_member_switching_session_hash() instead.
	 */
	function bb_background_member_switching_session_hash( $last_meta_id = 0 ) {
		return bboss_background_member_switching_session_hash( $last_meta_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Replace plain member switching session tokens for one batch of users.
 *
 * Reads the `session_tokens` rows that still hold a `switched_from_session` key, in user meta
 * ID order, straight from the database. Each row is rewritten only if it still holds, byte for
 * byte, the value that was read: the UPDATE matches the row's `umeta_id` and its stored
 * `meta_value`. A row that changed in between (a logout, a login, a destroyed session) is
 * therefore never overwritten with the older sessions. It is read again and rewritten from the
 * new value, up to three times. A row that is gone by then, or no longer holds the key, needs
 * no change. A row that still could not be written makes the next batch start again just
 * before it, once; if it fails again there, the batch moves on and the row keeps its value
 * until WordPress drops the expired session. The user meta cache of each rewritten user is
 * cleared so the next read loads the new value. Sessions without the key are not changed.
 * Registers the next batch until no row is left.
 *
 * Each value is rewritten by `bboss_member_switching_hash_legacy_sessions()`, which also marks the
 * session with `bb_switched_from_legacy` and runs on every later write of `session_tokens`, so a
 * value written back after this batch passed is replaced then. While the standalone User Switching
 * plugin is active nothing is scanned or changed: it stores the same keys in its own sessions.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param int $last_meta_id Optional. Highest user meta ID already handled. Default 0.
 * @param int $limit        Optional. Number of rows per batch. Default 100.
 *
 * @return void Nothing, so BBoss_BB_Background_Updater removes the job; the next batch is a new job.
 */
function bboss_member_switching_session_hash_batch( $last_meta_id = 0, $limit = 100 ) {
	global $wpdb;

	if ( bboss_member_switching_user_switching_plugin_active() ) {
		return;
	}

	$last_meta_id = absint( $last_meta_id );
	$limit        = max( 1, absint( $limit ) );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT umeta_id, user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key = %s AND umeta_id > %d AND meta_value LIKE %s ORDER BY umeta_id ASC LIMIT %d",
			'session_tokens',
			$last_meta_id,
			'%' . $wpdb->esc_like( 's:21:"switched_from_session";' ) . '%',
			$limit
		)
	);

	if ( empty( $rows ) ) {
		return;
	}

	$retry_from = 0;

	foreach ( $rows as $row ) {
		$meta_id = (int) $row->umeta_id;
		$raw     = $row->meta_value;
		$settled = false;

		for ( $attempt = 0; $attempt < 3; $attempt++ ) {
			$sessions = maybe_unserialize( $raw );

			if ( ! is_array( $sessions ) ) {
				$settled = true;
				break;
			}

			$hashed = bboss_member_switching_hash_legacy_sessions( $sessions );

			if ( $hashed === $sessions ) {
				$settled = true;
				break;
			}

			// Compare-and-swap: write only if the row still holds, byte for byte, the value that was read.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$updated = $wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->usermeta} SET meta_value = %s WHERE umeta_id = %d AND meta_key = %s AND meta_value = CAST( %s AS BINARY )",
					maybe_serialize( $hashed ),
					$meta_id,
					'session_tokens',
					$raw
				)
			);

			if ( $updated ) {
				wp_cache_delete( (int) $row->user_id, 'user_meta' );
				$settled = true;
				break;
			}

			// The row changed or is gone: read it again from the database.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$raw = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT meta_value FROM {$wpdb->usermeta} WHERE umeta_id = %d AND meta_key = %s",
					$meta_id,
					'session_tokens'
				)
			);

			if ( null === $raw ) {
				$settled = true;
				break;
			}
		}

		if ( ! $settled && ! $retry_from && $meta_id - 1 !== $last_meta_id ) {
			$retry_from = $meta_id;
		}
	}

	if ( $retry_from ) {
		// Start the next batch just before the row that could not be written.
		bboss_background_member_switching_session_hash( $retry_from - 1 );
	} elseif ( count( $rows ) >= $limit ) {
		$last_row = end( $rows );
		bboss_background_member_switching_session_hash( (int) $last_row->umeta_id );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_switching_session_hash_batch' ) && ! function_exists( 'bb_member_switching_session_hash_batch' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_switching_session_hash_batch()}.
	 *
	 * @deprecated Use bboss_member_switching_session_hash_batch() instead.
	 */
	function bb_member_switching_session_hash_batch( $last_meta_id = 0, $limit = 100 ) {
		return bboss_member_switching_session_hash_batch( $last_meta_id, $limit );
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Minimum BuddyBoss Add-ons version that can run Video and Documents with this Platform.
 *
 * Reads the floor from the version-compatibility notice file; that file is
 * admin-only, hence the fallback. The version the update notice asks for, and
 * the post-update Add-ons update moves to, can be higher, see
 * bboss_get_addons_update_target_version().
 *
 * @since BuddyBoss 3.7.0
 * @since BuddyBoss 3.8.3 Reads bboss_platform_3_addons_components_required_version().
 *
 * @return string Minimum Add-ons version.
 */
function bboss_get_addons_required_version() {
	if ( ! function_exists( 'bboss_platform_3_addons_components_required_version' ) ) {
		require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-version-compatibility-notices.php';
	}

	return bboss_platform_3_addons_components_required_version();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_addons_required_version' ) && ! function_exists( 'bb_get_addons_required_version' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_addons_required_version()}.
	 *
	 * @deprecated Use bboss_get_addons_required_version() instead.
	 */
	function bb_get_addons_required_version() {
		return bboss_get_addons_required_version();
	}
}
// @bbwt-com-end compat-layer


/**
 * BuddyBoss Add-ons version the post-update Add-ons update moves an active Add-ons to.
 *
 * Can be higher than the components floor in bboss_get_addons_required_version(): an
 * Add-ons build between the two keeps Video and Documents on, but still needs the
 * update (from Platform 3.8.3 on, Add-ons ships the zipstream-php and php-ffmpeg
 * libraries Platform no longer bundles). Reads the version the "requires updates"
 * notice asks for; that file is admin-only, hence the fallback.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return string Add-ons version to update to.
 */
function bboss_get_addons_update_target_version() {
	if ( ! function_exists( 'bboss_platform_3_addons_required_version' ) ) {
		require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-version-compatibility-notices.php';
	}

	return bboss_platform_3_addons_required_version();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_addons_update_target_version' ) && ! function_exists( 'bb_get_addons_update_target_version' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_addons_update_target_version()}.
	 *
	 * @deprecated Use bboss_get_addons_update_target_version() instead.
	 */
	function bb_get_addons_update_target_version() {
		return bboss_get_addons_update_target_version();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the installed BuddyBoss Add-ons version, read from the plugin header on disk.
 *
 * @since BuddyBoss 3.7.0
 *
 * @return string Version, or an empty string when it is not installed or unreadable.
 */
function bboss_get_installed_addons_version() {
	static $version = null;

	if ( null === $version ) {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$plugins = get_plugins();
		$version = isset( $plugins['buddyboss-addons/buddyboss-addons.php']['Version'] ) ? (string) $plugins['buddyboss-addons/buddyboss-addons.php']['Version'] : '';
	}

	return $version;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_installed_addons_version' ) && ! function_exists( 'bb_get_installed_addons_version' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_installed_addons_version()}.
	 *
	 * @deprecated Use bboss_get_installed_addons_version() instead.
	 */
	function bb_get_installed_addons_version() {
		return bboss_get_installed_addons_version();
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether a BuddyBoss Add-ons version is below the version this Platform requires.
 *
 * @since BuddyBoss 3.7.0
 *
 * @param string|null $version Optional. Version to check. Default: the installed version.
 *
 * @return bool False when the version is unknown (not installed or unreadable).
 */
function bboss_is_addons_below_required_version( $version = null ) {
	$version = null === $version ? bboss_get_installed_addons_version() : (string) $version;

	return '' !== $version && version_compare( $version, bboss_get_addons_required_version(), '<' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_addons_below_required_version' ) && ! function_exists( 'bb_is_addons_below_required_version' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_addons_below_required_version()}.
	 *
	 * @deprecated Use bboss_is_addons_below_required_version() instead.
	 */
	function bb_is_addons_below_required_version( $version = null ) {
		return bboss_is_addons_below_required_version( $version );
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether a BuddyBoss Add-ons version is below the version the post-update Add-ons update moves to.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param string|null $version Optional. Version to check. Default: the installed version.
 *
 * @return bool False when the version is unknown (not installed or unreadable).
 */
function bboss_is_addons_below_update_target_version( $version = null ) {
	$version = null === $version ? bboss_get_installed_addons_version() : (string) $version;

	return '' !== $version && version_compare( $version, bboss_get_addons_update_target_version(), '<' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_addons_below_update_target_version' ) && ! function_exists( 'bb_is_addons_below_update_target_version' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_addons_below_update_target_version()}.
	 *
	 * @deprecated Use bboss_is_addons_below_update_target_version() instead.
	 */
	function bb_is_addons_below_update_target_version( $version = null ) {
		return bboss_is_addons_below_update_target_version( $version );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

// @bbwt-com-start installers
/**
 * Update an active BuddyBoss Add-ons below the update target version.
 *
 * The package comes from the Mothership catalog of the activated license, so the
 * plan decides: a plan that carries the buddyboss-addons product gets the latest
 * build; a plan that does not (e.g. Free or Lite) has nothing to download and is
 * skipped. Non-interactive (Automatic_Upgrader_Skin); the add-on is re-activated
 * in its previous scope afterwards, as WordPress does after a manual update.
 *
 * @since BuddyBoss 3.7.0
 * @since BuddyBoss 3.8.3 Compares against bboss_get_addons_update_target_version(), not the
 *                              components floor, so a build that keeps Video and Documents on
 *                              but lacks the bundled libraries is updated too.
 *
 * @return string Result: 'inactive', 'up_to_date', 'vcs_checkout', 'not_entitled', 'no_package',
 *                'updated' or 'failed'.
 */
function bboss_update_addons_bundle_to_required_version() {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';

	$plugin_file = 'buddyboss-addons/buddyboss-addons.php';

	// Only an active copy is updated; an inactive or missing one is left alone.
	if ( ! is_plugin_active( $plugin_file ) ) {
		return 'inactive';
	}

	$installed = bboss_get_installed_addons_version();

	if ( '' !== $installed && ! bboss_is_addons_below_update_target_version( $installed ) ) {
		return 'up_to_date';
	}

	// Never overwrite a version-control checkout (a development copy), as WordPress
	// core's own auto-updater does not.
	$plugin_dir = trailingslashit( WP_PLUGIN_DIR ) . dirname( $plugin_file );
	foreach ( array( '.git', '.svn', '.hg', '.bzr' ) as $vcs_dir ) {
		if ( is_dir( $plugin_dir . '/' . $vcs_dir ) ) {
			return 'vcs_checkout';
		}
	}

	// Plan check: only a license whose plan carries the add-on product can download it.
	if ( ! bboss_is_entitled_to_addons() ) {
		// For an activated license a catalog outage also reads as "not entitled"; report
		// it as a failure so it is retried.
		if (
			class_exists( '\BuddyBoss\Core\Admin\Mothership\BB_Plugin_Connector' ) &&
			class_exists( '\BuddyBoss\Core\Admin\Mothership\BB_Addons_Manager' ) &&
			( new \BuddyBoss\Core\Admin\Mothership\BB_Plugin_Connector() )->getLicenseActivationStatus() &&
			\BuddyBoss\Core\Admin\Mothership\BB_Addons_Manager::productsApiErrored()
		) {
			return 'failed';
		}

		return 'not_entitled';
	}

	$product      = \BuddyBoss\Core\Admin\Mothership\BB_Addons_Manager::checkProductBySlug( 'buddyboss-addons' );
	$download_url = \BuddyBoss\Core\Admin\Mothership\BB_Addons_Manager::get_product_download_url( $product );
	$latest       = \BuddyBoss\Core\Admin\Mothership\BB_Addons_Manager::get_product_latest_version( $product );
	$latest       = ( null !== $latest && ! empty( $latest->number ) ) ? (string) $latest->number : '';

	/**
	 * Filters the BuddyBoss Add-ons package used for the post-update upgrade.
	 *
	 * @since BuddyBoss 3.7.0
	 *
	 * @param array       $package {
	 *     @type string $url     Package URL (or local zip path).
	 *     @type string $version Package version.
	 * }
	 * @param object|null $product The Mothership product, or null.
	 */
	$package      = (array) apply_filters(
		'bb_addons_bundle_update_package',
		array(
			'url'     => $download_url,
			'version' => $latest,
		),
		$product
	);
	$download_url = isset( $package['url'] ) ? (string) $package['url'] : '';
	$latest       = isset( $package['version'] ) ? (string) $package['version'] : '';

	// A build that is newer but still below the update target is not installed: the
	// queue is kept and retried until Mothership serves the target build.
	if (
		'' === $download_url ||
		'' === $latest ||
		version_compare( $latest, $installed, '<=' ) ||
		bboss_is_addons_below_update_target_version( $latest )
	) {
		return 'no_package';
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

	// Plugin_Upgrader::upgrade() reads the package from the update transient.
	$inject_package = function ( $transient ) use ( $plugin_file, $download_url, $latest ) {
		if ( ! is_object( $transient ) ) {
			$transient = new stdClass();
		}
		if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
			$transient->response = array();
		}
		$transient->response[ $plugin_file ] = (object) array(
			'slug'        => 'buddyboss-addons',
			'plugin'      => $plugin_file,
			'new_version' => $latest,
			'package'     => $download_url,
		);

		return $transient;
	};

	$network_wide = is_multisite() && is_plugin_active_for_network( $plugin_file );

	add_filter( 'site_transient_update_plugins', $inject_package );
	$upgrader = new Plugin_Upgrader( new Automatic_Upgrader_Skin() );
	$result   = $upgrader->upgrade( $plugin_file );
	remove_filter( 'site_transient_update_plugins', $inject_package );

	// The upgrader deactivates the plugin before replacing it; restore it in the same
	// scope even when the update failed part-way. Silent, like WordPress's own reactivation.
	if ( ! is_plugin_active( $plugin_file ) ) {
		$activated = activate_plugin( $plugin_file, '', $network_wide, true );

		if ( is_wp_error( $activated ) && function_exists( 'bboss_error_log' ) ) {
			bboss_error_log( 'BuddyBoss Addons auto-update: re-activation failed: ' . $activated->get_error_message() );
		}
	}

	if ( true !== $result ) {
		if ( function_exists( 'bboss_error_log' ) ) {
			bboss_error_log( 'BuddyBoss Addons auto-update: update failed' . ( is_wp_error( $result ) ? ': ' . $result->get_error_message() : '.' ) );
		}

		return 'failed';
	}

	return 'updated';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_addons_bundle_to_required_version' ) && ! function_exists( 'bb_update_addons_bundle_to_required_version' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_addons_bundle_to_required_version()}.
	 *
	 * @deprecated Use bboss_update_addons_bundle_to_required_version() instead.
	 */
	function bb_update_addons_bundle_to_required_version() {
		return bboss_update_addons_bundle_to_required_version();
	}
}
// @bbwt-com-end compat-layer


/**
 * Ask for the update of an active BuddyBoss Add-ons below the update target version.
 *
 * Called once from bboss_version_updater() for db versions 23631 and 23671. It only records that
 * the update is due; bboss_addons_bundle_render_notice() then shows an "Update BuddyBoss
 * Add-ons" button to users who can update plugins, and the update runs when one of
 * them clicks it (bboss_media_ajax_update_addons()). Platform never downloads or
 * replaces a plugin on its own.
 *
 * @since BuddyBoss 3.7.0
 * @since BuddyBoss 3.8.3 Raises the admin notice instead of queuing an update that ran on the next admin page load, and stores its flag autoloaded.
 *
 * @return void
 */
function bboss_queue_addons_bundle_update() {
	bboss_addons_bundle_raise_notice_flag( 'bb_addons_bundle_update_queued' );

	// Left by the update runner of earlier versions.
	bboss_delete_option( 'bb_addons_bundle_update_attempts' );
	delete_transient( 'bb_addons_bundle_update_retry_wait' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_queue_addons_bundle_update' ) && ! function_exists( 'bb_queue_addons_bundle_update' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_queue_addons_bundle_update()}.
	 *
	 * @deprecated Use bboss_queue_addons_bundle_update() instead.
	 */
	function bb_queue_addons_bundle_update() {
		return bboss_queue_addons_bundle_update();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end installers
