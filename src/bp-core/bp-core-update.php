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
function bp_is_install() {
	return ! bp_get_db_version_raw();
}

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
function bp_is_update() {

	// Get current DB version.
	$current_db = (int) bp_get_option( '_bp_db_version' );
	// Get the raw database version.
	$current_live = (int) bp_get_db_version();

	// Pro plugin version history.
	bp_version_bump();
	$bb_plugin_version_history = (array) bp_get_option( 'bb_plugin_version_history', array() );
	$initial_version_data      = ! empty( $bb_plugin_version_history ) ? end( $bb_plugin_version_history ) : array();
	$bb_version_exists         = ! empty( $initial_version_data ) && ! empty( $initial_version_data['version'] ) && (string) BP_PLATFORM_VERSION === (string) $initial_version_data['version'];
	if ( ! $bb_version_exists || $current_live !== $current_db ) {
		$current_date                = new DateTime( 'now', new DateTimeZone( 'UTC' ) );
		$bb_latest_plugin_version    = array(
			'db_version' => $current_live,
			'date'       => $current_date->format( 'Y-m-d H:i:s' ),
			'version'    => BP_PLATFORM_VERSION,
		);
		$bb_plugin_version_history[] = $bb_latest_plugin_version;
		bp_update_option( 'bb_plugin_version_history', array_filter( $bb_plugin_version_history ) );
	}

	$is_update = false;
	if ( $current_live !== $current_db ) {
		$is_update = true;
	}

	// Return the product of version comparison.
	return $is_update;
}

/**
 * Determine whether BuddyPress is in the process of being activated.
 *
 * @param string $basename BuddyPress basename.
 *
 * @return bool True if activating BuddyPress, false if not.
 * @since BuddyPress 1.6.0
 */
function bp_is_activation( $basename = '' ) {
	$bp     = buddypress();
	$action = false;

	if ( ! empty( $_REQUEST['action'] ) && ( '-1' != $_REQUEST['action'] ) ) {
		$action = $_REQUEST['action'];
	} elseif ( ! empty( $_REQUEST['action2'] ) && ( '-1' != $_REQUEST['action2'] ) ) {
		$action = $_REQUEST['action2'];
	}

	// Bail if not activating.
	if ( empty( $action ) || ! in_array( $action, array( 'activate', 'activate-selected' ) ) ) {
		return false;
	}

	// The plugin(s) being activated.
	if ( 'activate' === $action ) {
		$plugins = isset( $_GET['plugin'] ) ? array( $_GET['plugin'] ) : array();
	} else {
		$plugins = isset( $_POST['checked'] ) ? (array) $_POST['checked'] : array();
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

/**
 * Determine whether BuddyPress is in the process of being deactivated.
 *
 * @param string $basename BuddyPress basename.
 *
 * @return bool True if deactivating BuddyPress, false if not.
 * @since BuddyPress 1.6.0
 */
function bp_is_deactivation( $basename = '' ) {
	$bp     = buddypress();
	$action = false;

	if ( ! empty( $_REQUEST['action'] ) && ( '-1' != $_REQUEST['action'] ) ) {
		$action = $_REQUEST['action'];
	} elseif ( ! empty( $_REQUEST['action2'] ) && ( '-1' != $_REQUEST['action2'] ) ) {
		$action = $_REQUEST['action2'];
	}

	// Bail if not deactivating.
	if ( empty( $action ) || ! in_array( $action, array( 'deactivate', 'deactivate-selected' ) ) ) {
		return false;
	}

	// The plugin(s) being deactivated.
	if ( 'deactivate' == $action ) {
		$plugins = isset( $_GET['plugin'] ) ? array( $_GET['plugin'] ) : array();
	} else {
		$plugins = isset( $_POST['checked'] ) ? (array) $_POST['checked'] : array();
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

/**
 * Update the BP version stored in the database to the current version.
 *
 * @since BuddyPress 1.6.0
 */
function bp_version_bump() {
	bp_update_option( '_bp_db_version', bp_get_db_version() );
}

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
function bp_setup_updater() {

	if ( bb_is_db_update_pending() && ! bb_can_run_db_update_in_request() ) {
		bb_dispatch_db_update_request();
		return;
	}

	// Are we running an outdated version of BuddyPress?
	if ( ! bp_is_update() ) {
		return;
	}

	bp_version_updater();
}

/**
 * Whether the DB version stored for the site differs from the DB version of the code.
 *
 * Unlike `bp_is_update()`, this does not bump the stored version.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return bool
 */
function bb_is_db_update_pending() {
	return (int) bp_get_option( '_bp_db_version' ) !== (int) bp_get_db_version();
}

/**
 * Whether the current request may run a pending DB update.
 *
 * True for a user who can manage the site, for WP-CLI, and for the background request started by
 * `bb_dispatch_db_update_request()`. A DB update can take a long time on a large site, so it is not
 * run inside the request of any other user.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return bool
 */
function bb_can_run_db_update_in_request() {
	$can_run = (
		( defined( 'WP_CLI' ) && WP_CLI ) ||
		current_user_can( 'manage_options' ) ||
		bb_is_db_update_request()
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

/**
 * Whether the current request is the background request started to run a pending DB update.
 *
 * The request carries a one-time key stored by `bb_dispatch_db_update_request()`. The key is removed
 * when it is matched, so it can be used once.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return bool
 */
function bb_is_db_update_request() {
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

	$stored = bp_get_option( 'bb_db_update_request', array() );

	if ( ! is_array( $stored ) || empty( $stored['key'] ) || ! is_string( $stored['key'] ) || ! hash_equals( $stored['key'], $key ) ) {
		return false;
	}

	bp_delete_option( 'bb_db_update_request' );

	return true;
}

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
function bb_dispatch_db_update_request() {
	$stored = bp_get_option( 'bb_db_update_request', array() );

	if ( is_array( $stored ) && ! empty( $stored['time'] ) && ( time() - (int) $stored['time'] ) < MINUTE_IN_SECONDS ) {
		return false;
	}

	$key = wp_generate_password( 32, false );

	bp_update_option(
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

/**
 * Ends the background request that ran a pending DB update.
 *
 * The update itself runs earlier in the request, on `admin_init`.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return void
 */
function bb_db_update_request_handler() {
	wp_die( '', '', array( 'response' => 200 ) );
}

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
function bp_version_updater() {

	// Get current DB version.
	$current_db = (int) bp_get_option( '_bp_db_version' );
	// Get the raw database version.
	$raw_db_version = (int) bp_get_db_version_raw();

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

	$get_default_forum = bp_get_option( 'bbp_set_forum_to_default', '' );
	if ( 'yes' === $get_default_forum ) {
		$default_components['forums'] = 1;
	}

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	require_once buddypress()->plugin_dir . '/bp-core/admin/bp-core-admin-schema.php';
	$switched_to_root_blog = false;

	// Make sure the current blog is set to the root blog.
	if ( ! bp_is_root_blog() ) {
		switch_to_blog( bp_get_root_blog_id() );
		bp_register_taxonomies();

		$switched_to_root_blog = true;
	}

	// Install BP schema and activate only Activity and XProfile.
	if ( bp_is_install() ) {

		do_action( 'bb_core_before_install', $default_components );

		// Apply schema and set Activity and XProfile components as active.
		bp_core_install( $default_components );
		bp_update_option( 'bp-active-components', $default_components );
		bp_core_add_page_mappings( $default_components, 'delete' );
		bp_core_install_emails();
		bp_core_install_invitations();

		// Seed media section toggle defaults when media component is active.
		if ( isset( $default_components['media'] ) ) {
			bb_seed_media_section_toggle_defaults();
		}

		do_action( 'bb_core_after_install', $default_components );

		// Upgrades.
	} else {

		// Run the schema install to update tables.
		bp_core_install();

		// Version 1.5.0.
		if ( $raw_db_version < 1801 ) {
			bp_update_to_1_5();
			bp_core_add_page_mappings( $default_components, 'delete' );
		}

		// Version 1.6.0.
		if ( $raw_db_version < 6067 ) {
			bp_update_to_1_6();
		}

		// Version 1.9.0.
		if ( $raw_db_version < 7553 ) {
			bp_update_to_1_9();
		}

		// Version 1.9.2.
		if ( $raw_db_version < 7731 ) {
			bp_update_to_1_9_2();
		}

		// Version 2.0.0.
		if ( $raw_db_version < 7892 ) {
			bp_update_to_2_0();
		}

		// Version 2.0.1.
		if ( $raw_db_version < 8311 ) {
			bp_update_to_2_0_1();
		}

		// Version 2.2.0.
		if ( $raw_db_version < 9181 ) {
			bp_update_to_2_2();
		}

		// Version 2.3.0.
		if ( $raw_db_version < 9615 ) {
			bp_update_to_2_3();
		}

		// Version 2.5.0.
		if ( $raw_db_version < 10440 ) {
			bp_update_to_2_5();
		}

		// Version 2.7.0.
		if ( $raw_db_version < 11105 ) {
			bp_update_to_2_7();
		}

		// Version 3.1.1.
		if ( $raw_db_version < 13731 ) {
			bp_update_to_3_1_1();
		}

		// Version 3.1.1.
		if ( $raw_db_version < 14001 ) {
			bb_update_to_1_2_3();
		}

		// Version 3.1.1.
		if ( $raw_db_version < 14801 ) {
			bp_update_to_1_2_4();
		}

		if ( $raw_db_version < 14901 ) {
			bp_update_to_1_2_9();
		}

		if ( $raw_db_version < 15200 ) {
			bp_update_to_1_3_0();
		}

		// Version 1.3.5.
		if ( $raw_db_version < 15601 ) {
			bb_update_to_1_3_5();
		}

		// Version 1.4.0.
		if ( $raw_db_version < 15800 ) {
			bp_update_to_1_4_0();
		}

		if ( $raw_db_version < 16000 ) {
			bp_update_to_1_4_3();
		}

		if ( $raw_db_version < 16201 ) {
			bp_update_to_1_5_1();
		}

		if ( $raw_db_version < 16301 ) {
			bp_update_to_1_5_5();
		}

		if ( $raw_db_version < 16401 ) {
			bb_update_to_1_5_6();
		}

		// Version 1.7.0.
		if ( $raw_db_version < 16601 ) {
			bp_update_to_1_7_0();
		}

		// Version 1.7.2.
		if ( $raw_db_version < 16901 ) {
			bb_update_to_1_7_2();
		}

		if ( $raw_db_version < 17401 ) {
			bb_update_to_1_7_5();
		}

		if ( $raw_db_version < 17701 ) {
			bb_update_to_1_7_7();
		}

		if ( $raw_db_version < 17901 ) {
			bb_update_to_1_7_8();
		}

		if ( $raw_db_version < 17951 ) {
			bb_update_to_1_8_1();
		}

		if ( $raw_db_version < 18401 ) {
			bb_update_to_1_8_6();
		}

		if ( $raw_db_version < 18501 ) {
			bb_update_to_1_9_0_1();
		}

		if ( $raw_db_version < 18651 ) {
			bb_update_to_1_9_1();
		}

		if ( $raw_db_version < 18701 ) {
			bb_update_to_1_9_3();
		}

		if ( $raw_db_version < 18855 ) {
			bb_update_to_2_1_1();
		}

		if ( $raw_db_version < 18951 ) {
			bb_update_to_2_1_4();
		}

		if ( $raw_db_version < 18981 ) {
			bb_update_to_2_1_5();
		}

		if ( $raw_db_version < 19081 ) {
			bb_update_to_2_2_3();
		}

		if ( $raw_db_version < 19181 ) {
			bb_update_to_2_2_4();
		}

		if ( $raw_db_version < 19281 ) {
			bb_update_to_2_2_5();
		}

		if ( $raw_db_version < 19381 ) {
			bb_update_to_2_2_6();
		}

		if ( $raw_db_version < 19481 ) {
			bb_update_to_2_2_7();
		}

		if ( $raw_db_version < 19551 ) {
			bb_update_to_2_2_8();
		}

		if ( $raw_db_version < 19571 ) {
			bb_update_to_2_2_9();
		}

		if ( $raw_db_version < 19971 ) {
			bb_update_to_2_3_0();
		}

		if ( $raw_db_version < 19991 ) {
			bb_update_to_2_3_1();
		}

		if ( $raw_db_version < 20101 ) {
			bb_update_to_2_3_4();
		}

		if ( $raw_db_version < 20211 ) {
			bb_update_to_2_3_50();
		}

		if ( $raw_db_version < 20261 ) {
			bb_update_to_2_3_60();
		}

		if ( $raw_db_version < 20371 ) {
			bb_update_to_2_3_80();
		}

		if ( $raw_db_version < 20561 ) {
			bb_update_to_2_4_10();
		}

		if ( $raw_db_version < 20654 ) {
			bb_update_to_2_4_41();
		}

		if ( $raw_db_version < 20674 ) {
			bb_update_to_2_4_50();
		}

		if ( $raw_db_version < 20761 ) {
			bb_update_to_2_4_60();
		}

		if ( $raw_db_version < 20861 ) {
			bb_update_to_2_4_71();
		}

		if ( $raw_db_version < 20991 ) {
			bb_update_to_2_4_74();
		}

		if ( $raw_db_version < 21011 ) {
			bb_update_to_2_4_75();
		}

		if ( $raw_db_version < 21081 ) {
			bb_update_to_2_5_80();
		}

		if ( $raw_db_version < 21111 ) {
			bb_update_to_2_6_10();
		}

		if ( $raw_db_version < 21121 ) {
			bb_update_to_2_6_20();
		}

		if ( $raw_db_version < 21151 ) {
			bb_update_to_2_6_51();
		}

		if ( $raw_db_version < 21161 ) {
			bb_update_to_2_6_70();
		}

		if ( $raw_db_version < 23221 ) {
			bb_update_to_2_6_80();
		}

		if ( $raw_db_version < 23321 ) {
			bb_update_to_2_8_20();
		}

		if ( $raw_db_version < 23421 ) {
			bb_update_to_2_9_2();
		}

		if ( $raw_db_version < 23431 ) {
			bb_update_to_2_9_4();
		}

		if ( $raw_db_version < 23521 ) {
			bb_update_to_2_9_50();
		}

		if ( $raw_db_version < 23531 ) {
			bb_update_to_2_10_1();
		}

		if (
			$raw_db_version < 23541 &&
			class_exists( '\BuddyBoss\Core\Admin\Mothership\BB_Mothership_Loader' ) &&
			method_exists( '\BuddyBoss\Core\Admin\Mothership\BB_Mothership_Loader', 'migrate_legacy_license' )
		) {
			\BuddyBoss\Core\Admin\Mothership\BB_Mothership_Loader::migrate_legacy_license();
		}

		if ( $raw_db_version < 23551 ) {
			bb_update_to_2_16_1();
		}

		// DB version 23584 — 3.0.0 release migration block (Settings 2.0
		// feature activation + ReadyLaunch option-shape canonicalization).
		if ( $raw_db_version < 23584 ) {
			bb_update_to_3_0_0();
			bb_rl_migrate_settings();
		}

		// DB version 23601 — 3.0.2 release migration. Cleans up `_none`
		// xprofile `member_type` meta rows that the Settings 2.0 React
		// modal inadvertently saved when its "Profile Types" dropdown
		// defaulted to "All". Gated to the 3.0.0/3.0.1 buggy window only —
		// sites upgrading from pre-3.0.0 used the legacy admin UI where
		// `_none` is an explicit admin selection ("Users with no profile
		// type") and must be preserved.
		if ( $raw_db_version >= 23584 && $raw_db_version < 23601 ) {
			bb_update_to_3_0_3();
		}

		// DB version 23604 — offer the BuddyBoss Addons bundle to entitled customers,
		// once, on the upgrade into this release (PROD-10242). Runs on every update
		// path — Plugins screen, auto-update, or a direct FTP/copy-paste — because this
		// keys on the stored _bp_db_version vs the code db_version. It only raises the
		// admin notice; Add-ons is installed when an admin clicks its button.
		if ( $raw_db_version < 23604 ) {
			bb_install_addons_bundle_on_upgrade();
		}

		// DB version 23605 — the topics and reply REST endpoints now return the
		// legacy oEmbed for posts without `_link_embed` meta (PROD-10630). Purge
		// their App API cache so cached empty previews are not served for 30 days.
		if ( $raw_db_version < 23605 ) {
			bb_purge_forums_api_cache_for_legacy_embed();
		}

		// DB version 23631 — offer BuddyBoss Add-ons to entitled sites that do not have it
		// (the 23604 step above already ran on 3.4.2+ sites, so it would not run again),
		// then ask for the update of an active Add-ons to the version this Platform requires
		// (PROD-9995). Both only raise the admin notice; nothing is downloaded until an
		// admin clicks its button.
		if ( $raw_db_version < 23631 ) {
			bb_install_addons_bundle_on_upgrade();
			bb_queue_addons_bundle_update();
		}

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
			bb_drafts_cleanup_on_upgrade();
			bb_purge_activity_api_cache_for_comment_access();
		}

		// DB version 23651 — restore the default document extensions on sites whose
		// list was stored as an empty array by bb_update_to_2_4_10() or an earlier
		// toggle-only save, so Manage File Extensions lists them again (PROD-10342).
		if ( $raw_db_version < 23651 ) {
			bb_repair_empty_document_extensions_on_upgrade();
		}

		// DB version 23661 — member switching stored the original user's plain session token
		// in the switched-to member's session data. Replace the values already stored with a
		// keyed hash, in background batches (PROD-11016).
		// DB version 23671 — Platform no longer bundles zipstream-php and php-ffmpeg;
		// BuddyBoss Add-ons ships its own copies from the version in
		// bb_get_addons_update_target_version() on (PROD-11021). An older Add-ons build
		// creates no video thumbnails with this Platform, and the 23631 step does not run
		// again on sites already past it, so queue the update of an active Add-ons again.
		// DB version 23681 — with WPML active, deleting any post while a non-default
		// language was current saved translated page IDs into `bp-pages` (PROD-10669).
		// Save the option again so it holds the default-language pages.
		if ( $raw_db_version < 23681 ) {
			bb_update_to_member_switching_session_hash();
			bb_queue_addons_bundle_update();
			bb_repair_wpml_directory_page_ids_on_upgrade();
		}

		// DB version 23711 — from 2.7.30, suspending a member while Forums was inactive left
		// their activity, documents, photos and videos visible. Hide that content for members
		// who are suspended now, in background batches (PROD-11082).
		if ( $raw_db_version < 23711 ) {
			bb_update_to_repair_suspended_member_content();
		}

		// DB version 23721 — sub-folder lookups read bp_document_folder one level at a time by
		// parent; without an index on parent every level reads the whole table (PROD-10930).
		// 23681, 23701 and 23711 are taken by other upgrade steps, so sites already on any of
		// them still run this one.
		if ( $raw_db_version < 23721 ) {
			bb_update_to_document_folder_parent_index();
		}

		// DB version 23701 — the members REST endpoints no longer return roles and capabilities
		// in `context=edit` to callers who may not edit the member (PROD-11073). The App API
		// cache is read before the REST permission check, so purge the members API cache once to
		// drop edit-context responses cached before the update. This purge does not stop new
		// edit-context rows from being stored: that comes from the API cache change
		// (`exclude_context` on the members endpoints), which ships with it in bp-performance.
		if ( $raw_db_version < 23701 ) {
			bb_purge_members_api_cache_for_edit_context();
		}

		// DB version 23731 — earlier versions could save wrong profile completion totals: another
		// person's progress, or totals from before a display name option changed (PROD-11140).
		// Clear the saved data once, in background batches; each member's next view builds it
		// again. 23681 to 23721 are taken by other upgrade steps, so sites already on any of
		// them still run this one.
		if ( $raw_db_version < 23731 ) {
			bb_update_to_clear_profile_completion_data();
		}

		// DB version 23741 — earlier versions cached activity hierarchies that followed the
		// WordPress post ID of a blog post, course, product or forum activity as if it were an
		// activity ID, and those entries never expire (PROD-11121). Clear the activity object
		// cache group and the App API activity and media caches once. 23681 to 23731 are taken
		// by other upgrade steps on dev, so sites already on any of them still run this one.
		if ( $raw_db_version < 23741 ) {
			bb_update_to_activity_hierarchy_cache_reset();
		}

		// DB version 23751 — with the WordPress 7.2 kses parser, links saved from a form lost their
		// https: and gained quotes. Repair the stored ones in background batches (PROD-11144).
		if ( $raw_db_version < 23751 ) {
			bb_update_to_repair_kses_links();
		}

		if ( $raw_db_version !== $current_db ) {
			// @todo - Write only data manipulate migration here. ( This is not for DB structure change ).

			// Run migration about the moderation.
			if ( function_exists( 'bb_moderation_migration_on_update' ) ) {
				bb_moderation_migration_on_update();
			}

			if ( function_exists( 'bb_xprofile_update_social_network_fields' ) ) {
				bb_xprofile_update_social_network_fields();
			}

			// Create the table when class loaded.
			if ( class_exists( '\BuddyBoss\Performance\Performance' ) ) {
				\BuddyBoss\Performance\Performance::instance()->on_activation();
			}

			if ( function_exists( 'bb_messages_migration' ) ) {
				bb_messages_migration();
			}

			// Run migration about activity.
			if ( function_exists( 'bb_activity_migration' ) ) {
				bb_activity_migration( $raw_db_version, $current_db );
			}

			// Run migration about forums.
			if ( function_exists( 'bb_forums_migration' ) ) {
				bb_forums_migration( $raw_db_version );
			}

			// Run migration about media/video description.
			if ( function_exists( 'bb_media_migration' ) ) {
				bb_media_migration();
			}

			// Run migration about document description.
			if ( function_exists( 'bb_document_migration' ) ) {
				bb_document_migration();
			}

			// Run migration about group.
			if ( function_exists( 'bb_group_migration' ) ) {
				bb_group_migration();
			}

			// Run migration about profile fields visibility.
			if ( function_exists( 'bb_migrate_xprofile_visibility' ) ) {
				bb_migrate_xprofile_visibility( true );
			}

			if ( function_exists( 'bb_remove_deleted_user_last_activities' ) ) {
				bb_remove_deleted_user_last_activities();
			}

			// Store Blogs Social Link options added after the feature was activated.
			if ( function_exists( 'bb_blog_migration' ) ) {
				bb_blog_migration();
			}
		}
	}

	/* All done! *************************************************************/

	if ( $switched_to_root_blog ) {
		restore_current_blog();
	}
}

/**
 * Perform database operations that must take place before the general schema upgrades.
 *
 * `dbDelta()` cannot handle certain operations - like changing indexes - so we do it here instead.
 *
 * @since BuddyPress 2.3.0
 */
function bp_pre_schema_upgrade() {
	global $wpdb;

	$raw_db_version = (int) bp_get_db_version_raw();
	$bp_prefix      = bp_core_get_table_prefix();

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
				if ( $wpdb->query( $wpdb->prepare( 'SHOW TABLES LIKE %s', bp_esc_like( $table_name ) ) ) ) {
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
	$table_exists   = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', bp_esc_like( $activity_table ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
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

/** Upgrade Routines **********************************************************/

/**
 * Remove unused metadata from database when upgrading from < 1.5.
 *
 * Database update methods based on version numbers.
 *
 * @since BuddyPress 1.7.0
 */
function bp_update_to_1_5() {

	// Delete old database version options.
	delete_site_option( 'bp-activity-db-version' );
	delete_site_option( 'bp-blogs-db-version' );
	delete_site_option( 'bp-friends-db-version' );
	delete_site_option( 'bp-groups-db-version' );
	delete_site_option( 'bp-messages-db-version' );
	delete_site_option( 'bp-xprofile-db-version' );
}

/**
 * Remove unused metadata from database when upgrading from < 1.6.0.
 *
 * Database update methods based on version numbers.
 *
 * @since BuddyPress 1.7.0
 */
function bp_update_to_1_6() {

	// Delete possible site options.
	delete_site_option( 'bp-db-version' );
	delete_site_option( '_bp_db_version' );
	delete_site_option( 'bp-core-db-version' );
	delete_site_option( '_bp-core-db-version' );

	// Delete possible blog options.
	delete_blog_option( bp_get_root_blog_id(), 'bp-db-version' );
	delete_blog_option( bp_get_root_blog_id(), 'bp-core-db-version' );
	delete_site_option( bp_get_root_blog_id(), '_bp-core-db-version' );
	delete_site_option( bp_get_root_blog_id(), '_bp_db_version' );
}

/**
 * Add the notifications component to active components.
 *
 * Notifications was added in 1.9.0, and previous installations will already
 * have the core notifications API active. We need to add the new Notifications
 * component to the active components option to retain existing functionality.
 *
 * @since BuddyPress 1.9.0
 */
function bp_update_to_1_9() {

	// Setup hardcoded keys.
	$active_components_key      = 'bp-active-components';
	$notifications_component_id = 'notifications';

	// Get the active components.
	$active_components = bp_get_option( $active_components_key );

	// Add notifications.
	if ( ! in_array( $notifications_component_id, $active_components ) ) {
		$active_components[ $notifications_component_id ] = 1;
	}

	// Update the active components option.
	bp_update_option( $active_components_key, $active_components );
}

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
function bp_update_to_1_9_2() {
	// Kept for back-compat with callers. There is nothing left to update.
}

/**
 * 2.0 update routine.
 *
 * - Ensure that the activity tables are installed, for last_activity storage.
 * - Migrate last_activity data from usermeta to activity table.
 * - Add values for all BuddyPress options to the options table.
 *
 * @since BuddyPress 2.0.0
 */
function bp_update_to_2_0() {

	/* Install activity tables for 'last_activity' ***************************/

	bp_core_install_activity_streams();

	/* Migrate 'last_activity' data ******************************************/

	bp_last_activity_migrate();

	/* Migrate signups data **************************************************/

	if ( ! is_multisite() ) {

		// Maybe install the signups table.
		bp_core_maybe_install_signups();

		// Run the migration script.
		bp_members_migrate_signups();
	}

	/* Add BP options to the options table ***********************************/

	bp_add_options();
}

/**
 * 2.0.1 database upgrade routine.
 *
 * @since BuddyPress 2.0.1
 */
function bp_update_to_2_0_1() {

	// We purposely call this during both the 2.0 upgrade and the 2.0.1 upgrade.
	// Don't worry; it won't break anything, and safely handles all cases.
	bp_core_maybe_install_signups();
}

/**
 * 2.2.0 update routine.
 *
 * - Add messages meta table.
 * - Update the component field of the 'new members' activity type.
 * - Clean up hidden friendship activities.
 *
 * @since BuddyPress 2.2.0
 */
function bp_update_to_2_2() {

	// Also handled by `bp_core_install()`.
	if ( bp_is_active( 'messages' ) ) {
		bp_core_install_private_messaging();
	}

	if ( bp_is_active( 'activity' ) ) {
		bp_migrate_new_member_activity_component();

		if ( bp_is_active( 'friends' ) ) {
			bp_cleanup_friendship_activities();
		}
	}
}

/**
 * 2.3.0 update routine.
 *
 * - Add notifications meta table.
 *
 * @since BuddyPress 2.3.0
 */
function bp_update_to_2_3() {

	// Also handled by `bp_core_install()`.
	if ( bp_is_active( 'notifications' ) ) {
		bp_core_install_notifications();
	}
}

/**
 * 2.5.0 update routine.
 *
 * - Add emails.
 *
 * @since BuddyPress 2.5.0
 */
function bp_update_to_2_5() {
	bp_core_install_emails();
}

/**
 * 2.7.0 update routine.
 *
 * - Add email unsubscribe salt.
 * - Save legacy directory titles to the corresponding WP pages.
 * - Add ignore deprecated code option (false for updates).
 *
 * @since BuddyPress 2.7.0
 */
function bp_update_to_2_7() {
	bp_add_option( 'bp-emails-unsubscribe-salt', base64_encode( wp_generate_password( 64, true, true ) ) );

	// Update post_titles.
	bp_migrate_directory_page_titles();

	/*
	 * Add `parent_id` column to groups table.
	 * Also handled by `bp_core_install()`.
	 */
	if ( bp_is_active( 'groups' ) ) {
		bp_core_install_groups();

		// Invalidate all cached group objects.
		global $wpdb;
		$bp = buddypress();

		$group_ids = $wpdb->get_col( "SELECT id FROM {$bp->groups->table_name}" );

		foreach ( $group_ids as $group_id ) {
			wp_cache_delete( $group_id, 'bp_groups' );
		}
	}

	// Do not ignore deprecated code for existing installs.
	bp_add_option( '_bp_ignore_deprecated_code', false );
}

/**
 * 3.1.1 update routine.
 *
 * - Add follow table.
 *
 * @since BuddyBoss 1.0.0
 */
function bp_update_to_3_1_1() {

	bp_core_install_activity_streams();
	bp_core_install_follow();
	bp_core_install_default_profiles_fields();
	bp_core_install_bbp_emails();
	bp_core_install_invites_email();
	bp_core_update_activity_favorites();
	bp_core_fix_media_activities();
	bp_core_install_media();
}

/**
 * 1.2.3 update routine.
 *
 * - Add follow table.
 *
 * @since BuddyBoss 1.2.3
 */
function bp_update_to_1_2_4() {
	bp_core_install_media();
}

function bp_update_to_1_4_0() {
	bp_core_install_document();
}

/**
 * Fix forums media showing in users profile media tab.
 *
 * @since BuddyBoss 1.4.3
 */
function bp_update_to_1_4_3() {
	global $wpdb;
	$bp      = buddypress();
	$squery  = "SELECT GROUP_CONCAT( pm.meta_value ) as media_id FROM {$wpdb->posts} p, {$wpdb->postmeta} pm WHERE p.ID = pm.post_id and p.post_type in ( 'forum', 'topic', 'reply' ) and pm.meta_key = 'bp_media_ids' and pm.meta_value != ''";
	$records = $wpdb->get_col( $squery );
	if ( ! empty( $records ) && bp_is_active( 'media' ) ) {
		$records = reset( $records );
		if ( ! empty( $records ) ) {
			$update_query = "UPDATE {$bp->media->table_name} SET `privacy`= 'forums' WHERE id in (" . $records . ')';
			$wpdb->query( $update_query );
		}
	}
}

/**
 * Fix forums media showing in users profile media tab.
 *
 * @since BuddyBoss 1.5.1
 */
function bp_update_to_1_5_1() {
	if ( bp_is_active( 'xprofile' ) ) {
		$nickname_field_id = bp_xprofile_nickname_field_id();
		bp_xprofile_update_field_meta( $nickname_field_id, 'default_visibility', 'public' );
		bp_xprofile_update_field_meta( $nickname_field_id, 'allow_custom_visibility', 'disabled' );
	}
}

/**
 * Update media table for the video components.
 *
 * @since BuddyBoss 1.7.0
 */
function bp_update_to_1_7_0() {
	bp_core_install_media();
	bp_update_option( 'bp_media_symlink_support', 1 );
}

/**
 * Flush rewrite rule after update.
 *
 * @since BuddyBoss 1.7.2
 */
function bb_update_to_1_7_2() {
	flush_rewrite_rules();
	bb_update_to_1_7_2_activity_setting_feed_comments_migration();
}

/**
 * Function to update data
 *
 * @since BuddyBoss 1.7.5
 */
function bb_update_to_1_7_5() {
	global $bp_background_updater;

	$bp_background_updater->push_to_queue(
		array(
			'callback' => 'bb_moderation_bg_update_moderation_data',
			'args'     => array(),
		)
	);
	$bp_background_updater->save()->schedule_event();

}

/**
 * Function to update data
 * - Updated .htaccess file for bb files protection.
 *
 * @since BuddyBoss 1.7.7
 */
function bb_update_to_1_7_7() {
	$upload_dir        = wp_get_upload_dir();
	$media_htaccess    = $upload_dir['basedir'] . '/bb_medias/.htaccess';
	$document_htaccess = $upload_dir['basedir'] . '/bb_documents/.htaccess';
	$video_htaccess    = $upload_dir['basedir'] . '/bb_videos/.htaccess';

	if ( ! class_exists( '\WP_Filesystem_Direct' ) ) {
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
	}

	$wp_files_system = new \WP_Filesystem_Direct( array() );

	if ( file_exists( $media_htaccess ) ) {
		$wp_files_system->delete( $media_htaccess, false, 'f' );
	}

	if ( file_exists( $document_htaccess ) ) {
		$wp_files_system->delete( $document_htaccess, false, 'f' );
	}

	if ( file_exists( $video_htaccess ) ) {
		$wp_files_system->delete( $video_htaccess, false, 'f' );
	}
}

function bp_update_default_doc_extensions() {

	$get_extensions = bp_get_option( 'bp_document_extensions_support', array() );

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


/**
 * 1.2.3 update routine.
 *
 * @since BuddyBoss 1.2.3
 */
function bb_update_to_1_2_3() {
	bp_add_option( '_bp_ignore_deprecated_code', false );

	// Fix current forums media privacy to 'forums'.
	bp_core_fix_forums_media();
}

/**
 * Updates the component field for new_members type.
 *
 * @since BuddyPress 2.2.0
 *
 * @global wpdb $wpdb WordPress database abstraction object.
 */
function bp_migrate_new_member_activity_component() {
	global $wpdb;
	$bp = buddypress();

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

/**
 * Remove all hidden friendship activities.
 *
 * @since BuddyPress 2.2.0
 */
function bp_cleanup_friendship_activities() {
	bp_activity_delete(
		array(
			'component'     => buddypress()->friends->id,
			'type'          => 'friendship_created',
			'hide_sitewide' => true,
		)
	);
}

/**
 * Update WP pages so that their post_title matches the legacy component directory title.
 *
 * As of 2.7.0, component directory titles come from the `post_title` attribute of the corresponding WP post object,
 * instead of being hardcoded. To ensure that directory titles don't change for existing installations, we update these
 * WP posts with the formerly hardcoded titles.
 *
 * @since BuddyPress 2.7.0
 */
function bp_migrate_directory_page_titles() {
	$bp_pages = bp_core_get_directory_page_ids( 'all' );

	$default_titles = bp_core_get_directory_page_default_titles();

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

/**
 * Redirect user to BP's What's New page on first page load after activation.
 *
 * @since BuddyPress 1.7.0
 *
 * @internal Used internally to redirect BuddyPress to the about page on activation.
 */
function bp_add_activation_redirect() {

	// Bail if activating from network, or bulk.
	if ( isset( $_GET['activate-multi'] ) ) {
		return;
	}

	// Install the API cache table on plugin activation if mu file was found.
	if ( class_exists( '\BuddyBoss\Performance\Performance' ) ) {
		\BuddyBoss\Performance\Performance::instance()->on_activation();
	}

	// Record that this is a new installation, so we show the right
	// welcome message.
	if ( bp_is_install() ) {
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

		// If found the topics then go ahead.
		if ( ! empty( $topics ) ) {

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
				bp_update_option( 'bp-active-components', $bp_active_components );

			}

			// If Forums page is not set.
			$option = bp_get_option( '_bbp_root_slug_custom_slug', '' );
			if ( '' === $option ) {

				$default_title = bp_core_get_directory_page_default_titles();
				$title         = ( isset( $default_title['new_forums_page'] ) ) ? $default_title['new_forums_page'] : '';

				$new_page = array(
					'post_title'     => $title,
					'post_status'    => 'publish',
					'post_author'    => bp_loggedin_user_id(),
					'post_type'      => 'page',
					'comment_status' => 'closed',
					'ping_status'    => 'closed',
				);

				// Create Forums Page.
				$page_id = wp_insert_post( $new_page );

				bp_update_option( '_bbp_root_slug_custom_slug', $page_id );
				$slug = get_page_uri( $page_id );

				// Set BBPress root Slug.
				bp_update_option( '_bbp_root_slug', urldecode( $slug ) );

			}

			// Reset the permalink.
			bp_update_option( 'rewrite_rules', '' );

		}

		if ( empty( $topic_archive_slug ) ) {
			update_option( '_bbp_topic_archive_slug', 'topics' );
		}

		if ( empty( $topic_tag_slug ) ) {
			// Tags found so set the _bbp_topic_tag_slug to "topic-reply" instead of "discussion-reply" otherwise it will create the issue who used previously BBPress.
			update_option( '_bbp_topic_tag_slug', 'topic-tag' );

		}
	}

	bb_remove_deleted_user_last_activities();

	// Add the transient to redirect.
	set_transient( '_bp_activation_redirect', true, 30 );
}

/** Signups *******************************************************************/

/**
 * Check if the signups table needs to be created or upgraded.
 *
 * @since BuddyPress 2.0.0
 *
 * @global wpdb $wpdb WordPress database abstraction object.
 */
function bp_core_maybe_install_signups() {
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
			bp_core_upgrade_signups();
		}

		// Table does not exist, and we are a single site, so install the multisite
		// signups table using WordPress core's database schema.
	} elseif ( ! is_multisite() ) {
		bp_core_install_signups();
	}

	// Restore previous error suppression setting.
	$wpdb->suppress_errors( $old_suppress );
}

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
function bp_activation() {

	// Remove the legacy bp-default flag. Nothing reads it since BuddyBoss stopped registering a theme directory.
	delete_site_option( '_bp_retain_bp_default' );
	bp_delete_option( '_bp_retain_bp_default' );

	// Add options.
	bp_add_options();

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

/**
 * Fire deactivation hooks and events.
 *
 * Runs on BuddyPress deactivation.
 *
 * @since BuddyPress 1.6.0
 * @since BuddyBoss 3.8.3 No longer switches the active theme. A plugin must not change the theme without the admin's action.
 * @since BuddyBoss 3.8.3 No longer clears the `theme_roots` transient, as the plugin registers no theme directory.
 */
function bp_deactivation() {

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

/**
 * Fire uninstall hook.
 *
 * Runs when uninstalling BuddyPress.
 *
 * @since BuddyPress 1.6.0
 */
function bp_uninstall() {

	/**
	 * Fires during the uninstallation of BuddyPress.
	 *
	 * @since BuddyPress 1.6.0
	 */
	do_action( 'bp_uninstall' );
}

/**
 * Update activity favorites data
 *
 * @since BuddyBoss 1.0.0
 */
function bp_core_update_activity_favorites() {
	if ( bp_is_active( 'activity' ) ) {
		bp_activity_favorites_upgrade_data();
	}
}

/**
 * Fix media activities
 *
 * @since BuddyBoss 1.0.0
 */
function bp_core_fix_media_activities() {
	if ( bp_is_active( 'activity' ) ) {
		bp_activity_media_fix_data();
	}
}

/**
 * 1.2.8 update routine.
 *
 * @since BuddyBoss 1.2.9
 */
function bp_update_to_1_2_9() {
	bp_core_install_group_message_email();
}

/**
 * Fix forums media
 *
 * @since BuddyBoss 1.2.3
 */
function bp_core_fix_forums_media() {
	if ( bp_is_active( 'forums' ) && bp_is_active( 'media' ) ) {
		bbp_fix_forums_media();
	}
}

function bp_update_to_1_3_0() {
	bp_core_install_private_messaging();
}

/**
 * 1.3.5 update routine.
 *
 * - Create the invitations table.
 * - Migrate requests and invitations to the new table.
 */
function bb_update_to_1_3_5() {
	bp_core_install_invitations();

	if ( bp_is_active( 'groups' ) ) {
		bp_groups_migrate_invitations();
	}
}

/**
 * Fix message media showing in group photos tab.
 *
 * @since BuddyBoss 1.5.5
 */
function bp_update_to_1_5_5() {

	global $wpdb;
	$bp = buddypress();

	// Reset the message media to group_id to 0, activity_id to 0, album_id to 0 as it's never associated with the groups, activity and album.
	$wpdb->query( $wpdb->prepare( "UPDATE {$bp->media->table_name} SET `group_id`= 0, `activity_id`= 0, `album_id`= 0 WHERE privacy = %s and ( group_id > 0 OR activity_id > 0 OR album_id > 0 )", 'message' ) );
}

/**
 * Create Moderation emails.
 *
 * @since BuddyBoss 1.5.6
 */
function bb_update_to_1_5_6() {
	bp_core_install_moderation_emails();
}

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

/**
 * Migration for activity setting feed comments.
 * Enable all custom post type comments when the default post type comments are enable.
 *
 * @since BuddyBoss 1.7.2
 *
 * @uses bb_feed_post_types()                    Get all post types.
 * @uses bb_post_type_feed_option_name()         Option key for individual post type.
 * @uses bb_post_type_feed_comment_option_name() Option key for individual post type comment.
 * @uses bp_is_post_type_feed_enable()           Checks if post type feed is enabled.
 *
 * @return void
 */
function bb_update_to_1_7_2_activity_setting_feed_comments_migration() {
	$custom_post_types = bb_feed_post_types();

	// Run over all custom post type.
	foreach ( $custom_post_types as $post_type ) {
		// Post type option name.
		$pt_opt_name = bb_post_type_feed_option_name( $post_type );

		// Post type comment option name.
		$ptc_opt_name = bb_post_type_feed_comment_option_name( $post_type );

		if ( bp_is_post_type_feed_enable( $post_type ) ) {
			bp_update_option( $ptc_opt_name, 1 );
		}
	}
}

/**
 * 1.7.8 update routine.
 * Update forum meta with its associated group id.
 *
 * @since BuddyBoss 1.7.8
 *
 * @return void
 */
function bb_update_to_1_7_8() {
	// Return, when group or forum component deactive.
	if ( ! bp_is_active( 'groups' ) || ! bp_is_active( 'forums' ) ) {
		return;
	}

	// Get all forum associated groups.
	$group_data = groups_get_groups(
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
			$forum_ids = groups_get_groupmeta( $group_id, 'forum_id' );

			if ( empty( $forum_ids ) ) {
				continue;
			}

			// Group never contains multiple forums.
			$forum_id  = current( $forum_ids );
			$group_ids = bbp_get_forum_group_ids( $forum_id );
			$group_ids = empty( $group_ids ) ? array() : $group_ids;

			if ( ! empty( $group_ids ) && in_array( $group_id, $group_ids, true ) ) {
				continue;
			}

			$group_ids[] = $group_id;

			bbp_update_forum_group_ids( $forum_id, $group_ids );
		}
	}
}

/**
 * update routine.
 * Created new table for bp email queue.
 *
 * @since BuddyBoss 1.8.1
 */
function bb_update_to_1_8_1() {
	if ( function_exists( 'bb_email_queue' ) ) {
		// Install email queue table.
		bb_email_queue()::create_db_table();
	}
}

/**
 * update routine.
 * Migrate default cover images from theme option.
 *
 * @since BuddyBoss 1.8.6
 */
function bb_update_to_1_8_6() {
	global $buddyboss_theme_options;

	// Do not ignore deprecated code for existing installs.
	bp_add_option( '_bp_ignore_deprecated_code', false );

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

	$reset_files = $_FILES;
	$reset_post  = $_POST;

	// Set Profile Avatar.
	$show_profile_avatar = bp_get_option( 'show_avatars' );
	$default_avatar      = bp_get_option( 'avatar_default', 'mystery' );

	if ( $show_profile_avatar && 'mystery' === $default_avatar ) {
		bp_update_option( 'bp-profile-avatar-type', 'BuddyBoss' );
		bp_update_option( 'bp-default-profile-avatar-type', 'buddyboss' );
	} else {
		bp_update_option( 'bp-profile-avatar-type', 'WordPress' );
	}

	// Set Group Avatar.
	bp_update_option( 'bp-default-group-avatar-type', 'buddyboss' );

	// Profile Cover.
	bp_update_option( 'bp-default-profile-cover-type', 'buddyboss' );

	if ( ! bp_disable_cover_image_uploads() && function_exists( 'buddyboss_theme_get_option' ) && class_exists( 'BP_Attachment_Cover_Image' ) ) {

		$temp_profile_cover = bb_to_1_8_6_upload_temp_cover_file( 'buddyboss_profile_cover_default' );

		if ( isset( $temp_profile_cover['filename'], $temp_profile_cover['path'], $temp_profile_cover['url'] ) && ! empty( $temp_profile_cover['filename'] ) && ! empty( $temp_profile_cover['path'] ) && ! empty( $temp_profile_cover['url'] ) ) {

			add_filter( 'bp_attachments_get_allowed_types', 'bb_to_1_8_6_allow_extension', 10, 2 );
			add_filter( 'bp_attachment_upload_overrides', 'bb_to_1_8_6_change_overrides' );
			add_filter( 'bp_attachments_cover_image_upload_dir', 'bb_to_1_8_6_image_upload_dir', 99 );

			// Upload the file.
			$cover_image_attachment                        = new BP_Attachment_Cover_Image();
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
			$profile_cover_image = $cover_image_attachment->upload( $_FILES );

			remove_filter( 'bp_attachments_get_allowed_types', 'bb_to_1_8_6_allow_extension' );
			remove_filter( 'bp_attachment_upload_overrides', 'bb_to_1_8_6_change_overrides' );
			remove_filter( 'bp_attachments_cover_image_upload_dir', 'bb_to_1_8_6_image_upload_dir' );

			if ( ! empty( $profile_cover_image ) && isset( $profile_cover_image['url'] ) ) {
				bp_update_option( 'bp-default-profile-cover-type', 'custom' );
				bp_update_option( 'bp-default-custom-profile-cover', $profile_cover_image['url'] );

				if ( ! class_exists( '\WP_Filesystem_Direct' ) ) {
					require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
					require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
				}
				$file_system_direct = new WP_Filesystem_Direct( false );
				$file_system_direct->rmdir( wp_upload_dir()['basedir'] . '/bb-cover', true );

				// Delete option after migration.
				bp_delete_option( 'buddyboss_profile_cover_default_migration' );

				if ( isset( $buddyboss_theme_options['buddyboss_profile_cover_default'] ) ) {
					add_option( 'bb_platform_profile_cover_default_migration', $buddyboss_theme_options['buddyboss_profile_cover_default'] );
					unset( $buddyboss_theme_options['buddyboss_profile_cover_default'] );
				}
			}

			// Reset POST and FILES request.
			$_FILES = $reset_files;
			$_POST  = $reset_post;
		} else {
			bp_update_option( 'bp-default-profile-cover-type', 'none' );
		}
	}

	// Group Cover.
	bp_update_option( 'bp-default-group-cover-type', 'buddyboss' );

	if ( ! bp_disable_group_cover_image_uploads() && function_exists( 'buddyboss_theme_get_option' ) && class_exists( 'BP_Attachment_Cover_Image' ) ) {

		$temp_group_cover = bb_to_1_8_6_upload_temp_cover_file( 'buddyboss_group_cover_default' );

		if ( isset( $temp_group_cover['filename'], $temp_group_cover['path'], $temp_group_cover['url'] ) && ! empty( $temp_group_cover['filename'] ) && ! empty( $temp_group_cover['path'] ) && ! empty( $temp_group_cover['url'] ) ) {

			add_filter( 'bp_attachments_get_allowed_types', 'bb_to_1_8_6_allow_extension', 10, 2 );
			add_filter( 'bp_attachment_upload_overrides', 'bb_to_1_8_6_change_overrides' );
			add_filter( 'bp_attachments_cover_image_upload_dir', 'bb_to_1_8_6_image_upload_dir', 99 );

			// Upload the file.
			$group_cover_image_attachment                        = new BP_Attachment_Cover_Image();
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
			$group_cover_image = $group_cover_image_attachment->upload( $_FILES );

			remove_filter( 'bp_attachments_get_allowed_types', 'bb_to_1_8_6_allow_extension' );
			remove_filter( 'bp_attachment_upload_overrides', 'bb_to_1_8_6_change_overrides' );
			remove_filter( 'bp_attachments_cover_image_upload_dir', 'bb_to_1_8_6_image_upload_dir' );

			if ( ! empty( $group_cover_image ) && isset( $group_cover_image['url'] ) ) {
				bp_update_option( 'bp-default-group-cover-type', 'custom' );
				bp_update_option( 'bp-default-custom-group-cover', $group_cover_image['url'] );

				if ( ! class_exists( '\WP_Filesystem_Direct' ) ) {
					require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
					require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
				}
				$file_system_direct = new WP_Filesystem_Direct( false );
				$file_system_direct->rmdir( wp_upload_dir()['basedir'] . '/bb-cover', true );

				// Delete option after migration.
				bp_delete_option( 'buddyboss_group_cover_default_migration' );

				if ( isset( $buddyboss_theme_options['buddyboss_group_cover_default'] ) ) {
					add_option( 'bb_platform_cover_default_migration', $buddyboss_theme_options['buddyboss_group_cover_default'] );
					unset( $buddyboss_theme_options['buddyboss_group_cover_default'] );
				}
			}

			// Reset POST and FILES request.
			$_FILES = $reset_files;
			$_POST  = $reset_post;
		} else {
			bp_update_option( 'bp-default-group-cover-type', 'none' );
		}
	}

	if ( ! empty( $buddyboss_theme_options ) ) {
		update_option( 'buddyboss_theme_options', $buddyboss_theme_options );
	}
}

/**
 * Upload default cover image to temp directory.
 *
 * @since BuddyBoss 1.8.6
 * @since BuddyBoss 3.8.3 The temp folder gets the WordPress directory permissions instead of 0777.
 *
 * @param string $cover_type The option name of cover. 'buddyboss_profile_cover_default' or 'buddyboss_group_cover_default'.
 * @return array Array containing the path, URL, and file name.
 */
function bb_to_1_8_6_upload_temp_cover_file( $cover_type ) {
	$data = array(
		'filename' => '',
		'path'     => '',
		'url'      => '',
	);

	$default_cover_url = buddyboss_theme_get_option( $cover_type, 'url' );

	if ( empty( $default_cover_url ) ) {
		$bb_default_cover_url = bp_get_option( $cover_type . '_migration', array() );

		if ( ! empty( $bb_default_cover_url ) && isset( $bb_default_cover_url['url'] ) ) {
			$default_cover_url = $bb_default_cover_url['url'];
		}
	}

	if ( ! empty( $default_cover_url ) ) {

		$default_cover_path = str_replace( trailingslashit( get_site_url() ), ABSPATH, $default_cover_url );
		$upload_dir         = wp_upload_dir();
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

				$dir_perms          = defined( 'FS_CHMOD_DIR' ) ? FS_CHMOD_DIR : ( fileperms( ABSPATH ) & 0777 | 0755 );
				$file_system_direct = new WP_Filesystem_Direct( false );
				$file_system_direct->chmod( $upload_dir, $dir_perms );
			}
		}

		if ( is_dir( $upload_dir ) ) {
			$data['filename'] = basename( $default_cover_path );
			$data['path']     = trailingslashit( $upload_dir ) . $data['filename'];
			$data['url']      = str_replace( ABSPATH, trailingslashit( get_site_url() ), $data['path'] );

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

/**
 * Allow 'webp' extension to migrate cover images.
 *
 * @since BuddyBoss 1.8.6
 *
 * @param array  $exts List of allowed extensions.
 * @param string $type The requested file type.
 * @return array List of allowed extensions.
 */
function bb_to_1_8_6_allow_extension( $exts, $type ) {
	$exts[] = 'webp';
	return $exts;
}

/**
 * Disallow to check 'action' param when migrate cover images.
 *
 * @since BuddyBoss 1.8.6
 *
 * @param array $overrides The wp_handle_upload overrides.
 * @return array The wp_handle_upload overrides.
 */
function bb_to_1_8_6_change_overrides( $overrides ) {
	$overrides['test_form'] = false;
	return $overrides;
}

/**
 * Gets the upload dir array for cover photos.
 *
 * @since BuddyBoss 1.8.6
 *
 * @return array See wp_upload_dir().
 */
function bb_to_1_8_6_image_upload_dir( $args ) {
	// Set the subdir.
	$subdir = '/members/0/cover-image';
	if ( isset( $_POST['group_cover_upload'] ) ) {
		$subdir = '/groups/0/cover-image';
	}

	$upload_dir = bp_attachments_uploads_dir_get();

	return array(
		'path'    => $upload_dir['basedir'] . $subdir,
		'url'     => set_url_scheme( $upload_dir['baseurl'] ) . $subdir,
		'subdir'  => $subdir,
		'basedir' => $upload_dir['basedir'],
		'baseurl' => set_url_scheme( $upload_dir['baseurl'] ),
		'error'   => false,
	);
}

/**
 * Clear the scheduled cron job of symlink.
 *
 * @since BuddyBoss 1.9.0.1
 *
 * @return void
 */
function bb_update_to_1_9_0_1() {
	wp_clear_scheduled_hook( 'bb_bb_video_deleter_older_symlink_hook' );
	wp_clear_scheduled_hook( 'bb_bb_document_deleter_older_symlink_hook' );
	wp_clear_scheduled_hook( 'bb_bb_media_deleter_older_symlink_hook' );
}

/**
 * Update routine.
 * Migrate the cover sizes from the theme option.
 *
 * @since BuddyBoss 1.9.1
 */
function bb_update_to_1_9_1() {
	// Display plugin update notice.
	update_option( '_bb_is_update', true );

	// If enabled follow component then return follow as primary action.
	$primary_action = '';
	if ( ! function_exists( 'bb_platform_pro' ) && function_exists( 'bp_is_active' ) && bp_is_active( 'activity' ) && function_exists( 'bp_is_activity_follow_active' ) && bp_is_activity_follow_active() ) {
		$primary_action = 'follow';
	}
	bp_update_option( 'bb-member-profile-primary-action', $primary_action );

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
		$buddyboss_theme_options = bp_get_option( 'buddyboss_theme_options', array() );
	}

	if ( ! empty( $buddyboss_theme_options ) ) {
		bp_update_option( 'old_buddyboss_theme_options_1_8_7', $buddyboss_theme_options );
	}

	$profile_cover_width  = $buddyboss_theme_options['buddyboss_profile_cover_width'] ?? bp_get_option( 'buddyboss_profile_cover_width' );
	$profile_cover_height = $buddyboss_theme_options['buddyboss_profile_cover_height'] ?? bp_get_option( 'buddyboss_profile_cover_height' );
	$group_cover_width    = $buddyboss_theme_options['buddyboss_group_cover_width'] ?? bp_get_option( 'buddyboss_group_cover_width' );
	$group_cover_height   = $buddyboss_theme_options['buddyboss_group_cover_height'] ?? bp_get_option( 'buddyboss_group_cover_height' );

	if ( ! empty( $profile_cover_width ) ) {
		bp_delete_option( 'bb-pro-cover-profile-width' );
		bp_add_option( 'bb-pro-cover-profile-width', $profile_cover_width );
	}

	if ( ! empty( $profile_cover_height ) ) {
		bp_delete_option( 'bb-pro-cover-profile-height' );
		bp_add_option( 'bb-pro-cover-profile-height', $profile_cover_height );
	}

	if ( ! empty( $group_cover_width ) ) {
		bp_delete_option( 'bb-pro-cover-group-width' );
		bp_add_option( 'bb-pro-cover-group-width', $group_cover_width );
	}

	if ( ! empty( $group_cover_height ) ) {
		bp_delete_option( 'bb-pro-cover-group-height' );
		bp_add_option( 'bb-pro-cover-group-height', $group_cover_height );
	}
}

/**
 * Update routine.
 *
 * @since BuddyBoss 1.9.3
 */
function bb_update_to_1_9_3() {

	// Update the email situation labels.
	bb_core_update_email_situation_labels();

	// Update the users settings.
	bb_core_update_user_settings();

	// Installed missing emails.
	bp_admin_install_emails();
}

/**
 * Update the email situation labels.
 *
 * @since BuddyBoss 1.9.3
 */
function bb_core_update_email_situation_labels() {

	$email_situation_labels = array(
		'activity-at-message'          => esc_html__( 'A member is mentioned in an activity post', 'buddyboss' ),
		'groups-at-message'            => esc_html__( 'A member is mentioned in a group activity post', 'buddyboss' ),
		'zoom-scheduled-meeting-email' => esc_html__( 'A Zoom meeting is scheduled in a group', 'buddyboss' ),
		'zoom-scheduled-webinar-email' => esc_html__( 'A Zoom webinar is scheduled in a group', 'buddyboss' ),
	);

	foreach ( $email_situation_labels as $situation_slug => $situation_label ) {
		$situation_term = get_term_by( 'slug', $situation_slug, bp_get_email_tax_type() );

		if ( ! empty( $situation_term ) && $situation_term->term_id ) {
			wp_update_term(
				(int) $situation_term->term_id,
				bp_get_email_tax_type(),
				array(
					'description' => $situation_label,
				)
			);
		}
	}

}

/**
 * Update the users settings.
 *
 * @since BuddyBoss 1.9.3
 */
function bb_core_update_user_settings() {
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
					'callback' => 'migrate_notification_preferences',
					'args'     => array( $chunk ),
				),
			)
		);

		$bp_background_updater->save()->schedule_event();
	}
}

/**
 * Migrate notification preferences.
 *
 * @since BuddyBoss 1.9.3
 *
 * @param array $user_ids Array of user ids.
 *
 * @return void
 */
function migrate_notification_preferences( $user_ids ) {
	$all_keys = bb_preferences_key_maps();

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

/**
 * Update moderation tables.
 *
 * @since BuddyBoss 2.1.1
 */
function bb_update_to_2_1_1() {
	bb_moderation_add_user_report_column();
}

/**
 * Function to add user report column in moderation for user report.
 *
 * @since BuddyBoss 2.1.1
 */
function bb_moderation_add_user_report_column() {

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

/**
 * Migrate group member meta table, is_deleted column in messages table and migrate existing email templates.
 *
 * @since BuddyBoss 2.1.4
 */
function bb_update_to_2_1_4() {

	// Do not ignore deprecated code for existing installs.
	bp_update_option( '_bp_ignore_deprecated_code', false );

	// Create 'bp_groups_membermeta' table.
	if ( bp_is_active( 'groups' ) ) {
		bp_core_install_groups();
	}

	// Create 'bp_invitations_invitemeta' table.
	bp_core_install_invitations();

	// Add 'is_deleted' column in 'bp_messages_messages' table.
	bb_messages_add_is_deleted_column();

	// Migrate the 'bp_messages_deleted' value from 'wp_bp_messages_meta' table to 'is_deleted' column in 'bp_messages_messages' table.
	bb_messages_migrate_is_deleted_column();

	// For existing customer set default values for Messaging Notifications metabox.
	bb_set_default_value_for_messaging_notifications_metabox();

	// Update the messages email templates.
	bb_migrate_messages_email_templates();

}

/**
 * Add 'is_deleted' column to bp_messages table.
 *
 * @since BuddyBoss 2.1.4
 *
 * @return void
 */
function bb_messages_add_is_deleted_column() {
	global $wpdb;

	// Add 'is_deleted' column in 'bp_messages_messages' table.
	$row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE table_name = '{$wpdb->base_prefix}bp_messages_messages' AND column_name = 'is_deleted'" ); //phpcs:ignore

	if ( empty( $row ) ) {
		$wpdb->query( "ALTER TABLE {$wpdb->base_prefix}bp_messages_messages ADD `is_deleted` TINYINT( 1 ) NOT NULL DEFAULT '0' AFTER `message`" ); //phpcs:ignore
	}
}

/**
 * Migrate message table for is_deleted column.
 *
 * @since BuddyBoss 2.1.4
 *
 * @return void
 */
function bb_messages_migrate_is_deleted_column() {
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

/**
 * For existing customer set default values for Messaging Notifications metabox.
 *
 * @since BuddyBoss 2.1.4
 *
 * @return void
 */
function bb_set_default_value_for_messaging_notifications_metabox() {
	bp_update_option( 'delay_email_notification', 0 );
	bp_update_option( 'time_delay_email_notification', 15 );
}

/**
 * For existing customer update the messages email template.
 *
 * @since BuddyBoss 2.1.4
 *
 * @return void
 */
function bb_migrate_messages_email_templates() {
	$emails = get_posts(
		array(
			'post_status'            => 'publish',
			'post_type'              => bp_get_email_post_type(),
			'suppress_filters'       => false,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'tax_query'              => array(
				array(
					'taxonomy' => bp_get_email_tax_type(),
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

/**
 * Clear api cache on the update.
 *
 * @since BuddyBoss 2.1.5
 *
 * @return void
 */
function bb_update_to_2_1_5() {
	// Purge all the cache for API.
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		BuddyBoss\Performance\Cache::instance()->purge_all();
	}
}

/**
 * Install email template for activity following post.
 *
 * @since BuddyBoss 2.2.3
 *
 * @return void
 */
function bb_update_to_2_2_3() {
	$defaults = array(
		'post_status' => 'publish',
		'post_type'   => bp_get_email_post_type(),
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
		term_exists( $id, bp_get_email_tax_type() ) &&
		get_terms(
			array(
				'taxonomy' => bp_get_email_tax_type(),
				'slug'     => $id,
				'fields'   => 'count',
			)
		) > 0
	) {
		return;
	}

	$post_id = wp_insert_post( bp_parse_args( $email, $defaults, 'install_email_' . $id ) );
	if ( ! $post_id ) {
		return;
	}

	$tt_ids = wp_set_object_terms( $post_id, $id, bp_get_email_tax_type() );

	foreach ( $tt_ids as $tt_id ) {
		$term = get_term_by( 'term_taxonomy_id', (int) $tt_id, bp_get_email_tax_type() );
		wp_update_term(
			(int) $term->term_id,
			bp_get_email_tax_type(),
			array(
				'description' => esc_html__( 'New activity post by someone a member is following', 'buddyboss' ),
			)
		);
	}
}

/**
 * Clear web and api cache on the update.
 *
 * @since BuddyBoss 2.2.4
 *
 * @return void
 */
function bb_update_to_2_2_4() {
	wp_cache_flush();
	// Purge all the cache for API.
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		// Clear members API cache.
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-members' );
	}
}

/**
 * Install email template for following.
 *
 * @since BuddyBoss 2.2.5
 *
 * @return void
 */
function bb_update_to_2_2_5() {
	wp_cache_flush();
	// Purge all the cache for API.
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'post_comment' );
	}

	$defaults = array(
		'post_status' => 'publish',
		'post_type'   => bp_get_email_post_type(),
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
		term_exists( $id, bp_get_email_tax_type() ) &&
		get_terms(
			array(
				'taxonomy' => bp_get_email_tax_type(),
				'slug'     => $id,
				'fields'   => 'count',
			)
		) > 0
	) {
		return;
	}

	$post_id = wp_insert_post( bp_parse_args( $email, $defaults, 'install_email_' . $id ) );
	if ( ! $post_id ) {
		return;
	}

	$tt_ids = wp_set_object_terms( $post_id, $id, bp_get_email_tax_type() );

	foreach ( $tt_ids as $tt_id ) {
		$term = get_term_by( 'term_taxonomy_id', (int) $tt_id, bp_get_email_tax_type() );
		wp_update_term(
			(int) $term->term_id,
			bp_get_email_tax_type(),
			array(
				'description' => esc_html__( 'A member receives a new follower', 'buddyboss' ),
			)
		);
	}
}

/**
 * Clear web and api cache on the update.
 *
 * @since BuddyBoss 2.2.6
 *
 * @return void
 */
function bb_update_to_2_2_6() {
	wp_cache_flush();
	// Purge all the cache for API.
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		// Clear medias API cache.
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-media-photos' );
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-media-albums' );
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-document' );
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-video' );
	}
	bb_migrate_subscriptions();
}

/**
 * Migrate forum/topic subscription to new table.
 *
 * @since BuddyBoss 2.2.6
 *
 * @return void
 */
function bb_migrate_subscriptions() {
	$is_already_run = get_transient( 'bb_migrate_subscriptions' );
	if ( $is_already_run ) {
		return;
	}

	set_transient( 'bb_migrate_subscriptions', 'yes', HOUR_IN_SECONDS );
	// Create subscription table.
	bb_core_install_subscription();

	// Migrate the subscription data to new table.
	bb_subscriptions_migrate_users_forum_topic( true, true );

	// Flush the cache to delete all old cached subscriptions.
	wp_cache_flush();
}

/**
 * Clear web and api cache on the update.
 *
 * @since BuddyBoss 2.2.7
 *
 * @return void
 */
function bb_update_to_2_2_7() {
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

/**
 * Migrate when update the platform to the latest version.
 *
 * @since BuddyBoss 2.2.8
 *
 * @return void
 */
function bb_update_to_2_2_8() {
	$is_already_run = get_transient( 'bb_migrate_group_subscriptions' );
	if ( $is_already_run ) {
		return;
	}

	set_transient( 'bb_migrate_group_subscriptions', 'yes', HOUR_IN_SECONDS );

	// Default enabled the group subscriptions.
	bp_update_option( 'bb_enable_group_subscriptions', 1 );

	// Install new group subscription email templates.
	bb_migrate_group_subscription_email_templates();

	// Migrate group subscriptions. The migration ships with BuddyBoss Add-ons, which also offers it as a repair tool.
	if ( function_exists( 'bb_migrate_group_subscription' ) ) {
		bb_migrate_group_subscription( true );
	}
}

/**
 * Install group subscription email templates.
 *
 * @since BuddyBoss 2.2.8
 *
 * @return void
 */
function bb_migrate_group_subscription_email_templates() {
	$email_templates = array(
		array(
			/* translators: do not remove {} brackets or translate its contents. */
			'post_title'       => __( '[{{{site.name}}}] {{poster.name}} posted {{activity.type}} in {{group.name}}', 'buddyboss' ),
			/* translators: do not remove {} brackets or translate its contents. */
			'post_content'     => __( "<a href=\"{{{poster.url}}}\">{{poster.name}}</a> posted {{activity.type}} in <a href=\"{{{group.url}}}\">{{group.name}}</a>:\n\n{{{activity.content}}}", 'buddyboss' ),
			/* translators: do not remove {} brackets or translate its contents. */
			'post_excerpt'     => __( "{{poster.name}} posted {{activity.type}} in {{group.name}}:\n\n{{{activity.content}}}\"\n\nView the post: {{{activity.url}}}", 'buddyboss' ),
			'post_status'      => 'publish',
			'post_type'        => bp_get_email_post_type(),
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
			'post_type'        => bp_get_email_post_type(),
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
			term_exists( $email_template_id, bp_get_email_tax_type() ) &&
			get_terms(
				array(
					'taxonomy' => bp_get_email_tax_type(),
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

		$tt_ids = wp_set_object_terms( $post_id, $email_template_id, bp_get_email_tax_type() );

		foreach ( $tt_ids as $tt_id ) {
			$term = get_term_by( 'term_taxonomy_id', (int) $tt_id, bp_get_email_tax_type() );
			wp_update_term(
				(int) $term->term_id,
				bp_get_email_tax_type(),
				array(
					'description' => $term_description,
				)
			);
		}
	}
}

/**
 * Background job to update friends count.
 *
 * @since BuddyBoss 2.2.9
 *
 * @return void
 */
function bb_update_to_2_2_9() {
	$is_already_run = get_transient( 'bb_update_to_2_2_9' );
	if ( $is_already_run ) {
		return;
	}

	set_transient( 'bb_update_to_2_2_9', 'yes', HOUR_IN_SECONDS );

	bb_create_background_member_friends_count();
}

/**
 * Create a background job to update the friend count when member suspend/un-suspend.
 *
 * @since BuddyBoss 2.2.9
 *
 * @param int $paged The current page. Default 1.
 *
 * @return void
 */
function bb_create_background_member_friends_count( $paged = 1 ) {
	global $bb_background_updater;

	if ( ! bp_is_active( 'friends' ) ) {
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
			'callback' => 'bb_migrate_member_friends_count_callback',
			'args'     => array( $user_ids, $paged ),
		),
	);
	$bb_background_updater->save()->schedule_event();
}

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
function bb_migrate_member_friends_count_callback( $user_ids, $paged ) {
	if ( empty( $user_ids ) ) {
		return;
	}

	foreach ( $user_ids as $user_id ) {
		$friends = bp_core_get_users(
			array(
				'type'            => 'alphabetical',
				'user_id'         => $user_id,
				'per_page'        => 1,
				'populate_extras' => false,
			)
		);

		if ( ! empty( $friends ) ) {
			bp_update_user_meta( $user_id, 'total_friend_count', (int) $friends['total'] );
		}
	}

	// Call recursive to finish update for all users.
	$paged++;
	bb_create_background_member_friends_count( $paged );
}

/**
 * Migration for the activity widget based on the relevant feed.
 *
 * @since BuddyBoss 2.3.0
 *
 * @return void
 */
function bb_update_to_2_3_0() {

	if ( bp_is_relevant_feed_enabled() ) {
		$settings = get_option( 'widget_bp_latest_activities' );
		if ( ! empty( $settings ) ) {
			foreach ( $settings as $k => $widget_data ) {
				if ( ! is_int( $k ) ) {
					continue;
				}

				if ( ! empty( $widget_data ) ) {
					if ( ! isset( $widget_data['relevant'] ) ) {
						$widget_data['relevant'] = (bool) bp_is_relevant_feed_enabled();
					}

					$settings[ $k ] = $widget_data;
				}
			}
		}

		update_option( 'widget_bp_latest_activities', $settings );
	}
}

/**
 * Background job to generate user profile slug.
 * Load BuddyBoss Presence API mu plugin.
 *
 * @since BuddyBoss 2.3.1
 *
 * @return void
 */
function bb_update_to_2_3_1() {

	$is_already_run = get_transient( 'bb_update_to_2_3_1' );
	if ( $is_already_run ) {
		return;
	}

	set_transient( 'bb_update_to_2_3_1', 'yes', DAY_IN_SECONDS );

	if ( class_exists( 'BB_Presence' ) ) {
		BB_Presence::bb_load_presence_api_mu_plugin();
		BB_Presence::bb_check_native_presence_load_directly();
	}
}

/**
 * Updated buddyboss mu file.
 * Migration favorites from user meta to topic meta.
 *
 * @since BuddyBoss 2.3.4
 *
 * @return void
 */
function bb_update_to_2_3_4() {
	if ( file_exists( WPMU_PLUGIN_DIR . '/buddyboss-presence-api.php' ) ) {

		if ( ! class_exists( '\WP_Filesystem_Direct' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
		}

		$wp_files_system = new \WP_Filesystem_Direct( array() );
		$wp_files_system->delete( WPMU_PLUGIN_DIR . '/buddyboss-presence-api.php', false, 'f' );
	}

	$is_already_run = get_transient( 'bb_migrate_favorites' );
	if ( $is_already_run ) {
		return;
	}

	set_transient( 'bb_migrate_favorites', 'yes', DAY_IN_SECONDS );
	// Migrate the topic favorites.
	if ( function_exists( 'bb_admin_upgrade_user_favorites' ) ) {
		bb_admin_upgrade_user_favorites( true, get_current_blog_id() );
	}

	wp_cache_flush();
}

/**
 * Update the member slugs.
 *
 * @since BuddyBoss 2.3.41
 */
function bb_core_update_repair_member_slug() {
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
	bb_set_bulk_user_profile_slug( $user_ids );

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
			'callback' => 'bb_core_update_repair_member_slug',
			'args'     => array(),
		),
	);
	$bb_background_updater->save()->schedule_event();
}

/**
 * Clear web and api cache on the update.
 * Install email template for activity following post.
 *
 * @since BuddyBoss 2.3.50
 *
 * @return void
 */
function bb_update_to_2_3_50() {
	// Clear cache.
	wp_cache_flush();
	// Purge all the cache for API.
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		// Clear API cache.
		BuddyBoss\Performance\Cache::instance()->purge_all();
	}

	$defaults = array(
		'post_status' => 'publish',
		'post_type'   => bp_get_email_post_type(),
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
		term_exists( $id, bp_get_email_tax_type() ) &&
		get_terms(
			array(
				'taxonomy' => bp_get_email_tax_type(),
				'slug'     => $id,
				'fields'   => 'count',
			)
		) > 0
	) {
		return;
	}

	$post_id = wp_insert_post( bp_parse_args( $email, $defaults, 'install_email_' . $id ) );
	if ( ! $post_id ) {
		return;
	}

	$tt_ids = wp_set_object_terms( $post_id, $id, bp_get_email_tax_type() );

	foreach ( $tt_ids as $tt_id ) {
		$term = get_term_by( 'term_taxonomy_id', (int) $tt_id, bp_get_email_tax_type() );
		wp_update_term(
			(int) $term->term_id,
			bp_get_email_tax_type(),
			array(
				'description' => esc_html__( 'A member receives a reply to their WordPress post comment', 'buddyboss' ),
			)
		);
	}
}

/**
 * Update background job once plugin update.
 * Migration to add index and new column to media tables.
 * Save the default notification types.
 *
 * @since BuddyBoss 2.3.60
 *
 * @return void
 */
function bb_update_to_2_3_60() {
	global $wpdb;

	// Disabled notification for post type comment reply notification.
	$enabled_notification = bp_get_option( 'bb_enabled_notification', array() );
	if ( ! isset( $enabled_notification['bb_posts_new_comment_reply'] ) ) {
		bb_disable_notification_type( 'bb_posts_new_comment_reply' );
	}

	bb_background_update_group_member_count();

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
		if ( $wpdb->query( $wpdb->prepare( 'SHOW TABLES LIKE %s', bp_esc_like( $table_name ) ) ) ) {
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

	// Update older data.
	bb_create_background_message_media_document_update( $table_exists );
}

/**
 * Function to update group member count with background updater.
 *
 * @since BuddyBoss 2.3.60
 */
function bb_background_update_group_member_count() {
	global $wpdb, $bp_background_updater;

	if ( ! bp_is_active( 'groups' ) ) {
		return;
	}

	// Fetch all groups.
	$sql       = "SELECT DISTINCT id FROM {$wpdb->base_prefix}bp_groups ORDER BY id DESC";
	$group_ids = $wpdb->get_col( $sql );

	if ( empty( $group_ids ) ) {
		return;
	}

	$min_count = (int) apply_filters( 'bb_update_group_member_count', 10 );

	if ( count( $group_ids ) > $min_count ) {
		foreach ( array_chunk( $group_ids, $min_count ) as $chunk ) {
			$bp_background_updater->data(
				array(
					array(
						'callback' => 'bb_update_group_member_count',
						'args'     => array( $chunk ),
					),
				)
			);
			$bp_background_updater->save()->schedule_event();
		}
	} else {
		bb_update_group_member_count( $group_ids );
	}
}

/**
 * Schedule event for message media and document migration.
 *
 * @since BuddyBoss 2.3.60
 *
 * @param array $table_exists List of tables.
 * @param int   $paged        Page number.
 */
function bb_create_background_message_media_document_update( $table_exists, $paged = 1 ) {
	global $wpdb, $bp_background_updater;

	if ( empty( $paged ) ) {
		$paged = 1;
	}

	$per_page = 50;
	$offset   = ( ( $paged - 1 ) * $per_page );
	$results  = array();

	$message_meta_table_name = $wpdb->base_prefix . 'bp_messages_meta';
	if ( $wpdb->query( $wpdb->prepare( 'SHOW TABLES LIKE %s', bp_esc_like( $message_meta_table_name ) ) ) ) {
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
				'callback' => 'bb_migrate_message_media_document',
				'args'     => array( $table_exists, $results, $paged ),
			),
		)
	);
	$bp_background_updater->save()->schedule_event();
}

/**
 * Message media and document migration callback.
 *
 * @since BuddyBoss 2.3.60
 *
 * @param array $table_exists List of tables.
 * @param array $results      Results from message meta table.
 * @param int   $paged        Page number.
 */
function bb_migrate_message_media_document( $table_exists, $results, $paged ) {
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
			$query = $wpdb->prepare( "UPDATE {$table_name} SET message_id = %d WHERE id IN ( {$result->meta_value} )", $result->message_id );

			$wpdb->query( $query );
		}
	}

	// Call recursive to finish update for all records.
	$paged++;
	bb_create_background_message_media_document_update( $table_exists, $paged );
}

/**
 * Migrate data when plugin update.
 *
 * @since BuddyBoss 2.3.80
 */
function bb_update_to_2_3_80() {
	bb_core_update_repair_duplicate_following_notification();

	// Purge all the cache for API.
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		BuddyBoss\Performance\Cache::instance()->purge_all();
	}
}

/**
 * Function will fetch and delete duplicate following notification data.
 *
 * @since BuddyBoss 2.3.80
 */
function bb_core_update_repair_duplicate_following_notification() {
	global $wpdb;
	$bp = buddypress();

	// Identify the duplicate "following" notifications once (keep the newest per
	// user + secondary item, mark the older ones for deletion), then remove them in
	// chunks so a site with many duplicates cannot time out this one-time upgrade.
	$sql  = "SELECT DISTINCT n1.id FROM {$bp->notifications->table_name} n1";
	$sql .= " JOIN {$bp->notifications->table_name} n2 ON n1.user_id = n2.user_id";
	$sql .= ' WHERE n1.secondary_item_id = n2.secondary_item_id';
	$sql .= ' AND n1.date_notified < n2.date_notified';
	$sql .= ' AND n1.component_name = %s AND n1.component_action = %s';
	$sql .= ' ORDER BY n1.id DESC';

	$notification_ids = wp_parse_id_list( $wpdb->get_col( $wpdb->prepare( $sql, 'activity', 'bb_following_new' ) ) );

	// Delete the duplicate notifications in chunks (bounded lock time on large sites).
	foreach ( array_chunk( $notification_ids, 500 ) as $chunk ) {
		$ids_sql = implode( ',', $chunk );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( "DELETE FROM {$bp->notifications->table_name} WHERE id IN ({$ids_sql})" );
	}

	// Clean up the now-orphaned metadata after the notifications are gone.
	if ( ! empty( $notification_ids ) && function_exists( 'bb_notifications_delete_meta_for_ids' ) ) {
		bb_notifications_delete_meta_for_ids( $notification_ids );
	}

	// Purge all the cache for API.
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		// Clear notifications API cache.
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-notifications' );
	}
}

/**
 * Migrate icon class for the documents.
 * Assign the group organizer to the group has 0 members.
 *
 * @since BuddyBoss 2.4.10
 *
 * @return void
 */
function bb_update_to_2_4_10() {
	global $wpdb;

	if ( bp_is_active( 'document' ) ) {
		$saved_extensions = bp_get_option( 'bp_document_extensions_support', array() );

		// Only touch the option when something was actually saved. Writing
		// array() back here when nothing existed used to permanently poison
		// the option: get_option() would then keep returning that stored
		// empty value forever, indistinguishable from an admin's later
		// deliberate "delete all extensions" save (see
		// bb_media_get_saved_extensions() in
		// bp-core/admin/settings/media/callbacks.php).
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

			bp_update_option( 'bp_document_extensions_support', $saved_extensions );
		}
	}

	if ( ! bp_is_active( 'groups' ) ) {
		return;
	}

	$groups     = $wpdb->base_prefix . 'bp_groups';
	$group_meta = $wpdb->base_prefix . 'bp_groups_groupmeta';

	$sql = "SELECT g.id FROM {$groups} g";
	$sql .= " INNER JOIN {$group_meta} gm ON gm.group_id = g.id";
	$sql .= ' WHERE gm.meta_key = %s AND gm.meta_value = %d';

	// Get the group ids with 0 members.
	$groups = $wpdb->get_results( $wpdb->prepare( $sql, 'total_member_count', 0 ) );

	if ( ! empty( $groups ) ) {
		$admin = get_users(
			array(
				'blog_id' => bp_get_root_blog_id(),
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
				groups_join_group( $group->id, $admin_id );
				$member = new BP_Groups_Member( $admin_id, $group->id );
				$member->promote( 'admin' );
			}
		}
	}
}

/**
 * Migrate member slug generated background jobs.
 *
 * @since BuddyBoss 2.4.41
 *
 * @return void
 */
function bb_update_to_2_4_41() {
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
			'callback' => 'bb_core_update_repair_member_slug',
			'args'     => array(),
		),
	);
	$bb_background_updater->save()->dispatch();

	$bb_background_updater->data(
		array(
			'type'     => 'repair_member_slug',
			'group'    => 'bb_core_update_repair_member_slug',
			'priority' => 5,
			'callback' => 'bb_core_update_repair_member_slug',
			'args'     => array(),
		),
	);
	$bb_background_updater->save()->schedule_event();

	$bb_background_updater->data(
		array(
			'type'     => 'repair_member_slug',
			'group'    => 'bb_core_update_repair_member_slug',
			'priority' => 5,
			'callback' => 'bb_core_update_repair_member_slug',
			'args'     => array(),
		),
	);
	$bb_background_updater->save()->schedule_event();

	$bb_background_updater->data(
		array(
			'type'     => 'repair_member_slug',
			'group'    => 'bb_core_update_repair_member_slug',
			'priority' => 5,
			'callback' => 'bb_core_update_repair_member_slug',
			'args'     => array(),
		),
	);
	$bb_background_updater->save()->schedule_event();

	$bb_background_updater->data(
		array(
			'type'     => 'repair_member_slug',
			'group'    => 'bb_core_update_repair_member_slug',
			'priority' => 5,
			'callback' => 'bb_core_update_repair_member_slug',
			'args'     => array(),
		),
	);
	$bb_background_updater->save()->schedule_event();
}

/**
 * Add 'description' column to bp_media and bp_document table.
 *
 * @since BuddyBoss 2.4.50
 *
 * @return void
 */
function bb_update_to_2_4_50() {
	global $wpdb, $bp;

	if ( ! bp_is_active( 'media' ) ) {
		return;
	}

	// Add 'description' column in 'bp_media' table.
	$media_row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE table_name = '{$bp->media->table_name}' AND column_name = 'description'" ); //phpcs:ignore

	if ( empty( $media_row ) ) {
		$wpdb->query( "ALTER TABLE {$bp->media->table_name} ADD `description` text AFTER `title`" ); //phpcs:ignore
	}

	// Add 'description' column in 'bp_document' table.
	$document_row = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE table_name = '{$bp->document->table_name}' AND column_name = 'description'" ); //phpcs:ignore

	if ( empty( $document_row ) ) {
		$wpdb->query( "ALTER TABLE {$bp->document->table_name} ADD `description` text AFTER `title`" ); //phpcs:ignore
	}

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

/**
 * Migrate a background job to new table for update the friends count when member suspend/un-suspend.
 * For existing install disable pin post setting by default.
 *
 * @since BuddyBoss 2.4.60
 *
 * @return void
 */
function bb_update_to_2_4_60() {
	global $wpdb;

	$is_already_run = get_transient( 'bb_update_to_2_4_60' );
	if ( $is_already_run ) {
		return;
	}

	set_transient( 'bb_update_to_2_4_60', true, HOUR_IN_SECONDS );

	bp_update_option( '_bb_enable_activity_pinned_posts', 0 );

	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE `option_name` LIKE 'wp_1_bp_updater_batch_%' AND `option_value` LIKE '%bb_migrate_member_friends_count%'" );

	bb_create_background_member_friends_count();
}

/**
 * Migrate a background job for remove the duplicate metas.
 *
 * @since BuddyBoss 2.4.71
 *
 * @return void
 */
function bb_update_to_2_4_71() {
	global $wpdb;

	$is_already_run = get_transient( 'bb_update_to_2_4_71' );
	if ( $is_already_run ) {
		return;
	}

	bb_background_removed_orphaned_metadata();

	set_transient( 'bb_update_to_2_4_71', true, HOUR_IN_SECONDS );
}

/**
 * Register background jobs to delete the duplicate metas for the user profiles.
 *
 * @since BuddyBoss 2.4.71
 *
 * @return void
 */
function bb_background_removed_orphaned_metadata() {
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
			'callback' => 'bb_core_removed_orphaned_member_slug',
			'args'     => array(),
		),
	);

	$bb_background_updater->save()->schedule_event();
}

/**
 * Delete the duplicate metas for the user profiles in the background.
 *
 * @since BuddyBoss 2.4.71
 *
 * @return void
 */
function bb_core_removed_orphaned_member_slug() {
	global $wpdb;

	$limit = apply_filters( 'bb_core_removed_orphaned_member_slug_limit', 50 );

	$query = "SELECT user_id FROM (
		SELECT user_id, COUNT(*) AS count FROM {$wpdb->usermeta}
		    WHERE meta_key LIKE 'bb_profile_%'
		    GROUP BY user_id
		    ORDER BY count DESC
		    LIMIT {$limit}
		) AS t
		WHERE count > 3;";

	// Retrieve users with more than 3 profile slug metas.
	$users = $wpdb->get_col( $query );

	if (
		empty( $users ) ||
		is_wp_error( $users )
	) {
		return;
	}

	bb_set_bulk_user_profile_slug( $users );

	// Re-register the background jobs until the result is empty.
	bb_background_removed_orphaned_metadata();
}

/**
 * Create a new table for background process logs.
 *
 * @since BuddyBoss 2.5.60
 *
 * @return void
 */
function bb_update_to_2_4_74() {
	if ( class_exists( 'BB_BG_Process_Log' ) ) {
		BB_BG_Process_Log::instance()->create_table();
	}
}

/**
 * Remove columns from index key for background logs table.
 *
 * @since BuddyBoss 2.5.70
 *
 * @return void
 */
function bb_update_to_2_4_75() {
	global $wpdb;

	if ( class_exists( 'BB_BG_Process_Log' ) ) {

		// Delete the existing table.
		$log_table_name = bp_core_get_table_prefix() . 'bb_background_process_logs';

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
		BB_BG_Process_Log::instance()->create_table();
	}
}

/**
 * For existing installation, disable close comments setting by default.
 * Migrate comment related discussion settings to new comment settings.
 * Migrate the performance-related setting for existing installations.
 *
 * @since BuddyBoss 2.5.80
 *
 * @return void
 */
function bb_update_to_2_5_80() {

	$is_already_run = get_transient( 'bb_update_to_2_5_80' );
	if ( $is_already_run ) {
		return;
	}

	set_transient( 'bb_update_to_2_5_80', true, HOUR_IN_SECONDS );

	bp_update_option( '_bb_enable_close_activity_comments', 0 );

	bp_update_option( '_bb_enable_activity_comment_threading', (int) get_option( 'thread_comments' ) );

	$thread_comments_depth = (int) get_option( 'thread_comments_depth', 3 );
	if ( $thread_comments_depth > 4 ) {
		$thread_comments_depth = 4;
	}
	bp_update_option( '_bb_activity_comment_threading_depth', $thread_comments_depth );

	$is_autoload = (bool) bp_get_option( '_bp_enable_activity_autoload', true );
	$autoload_new_setting = ( $is_autoload ) ? 'infinite' : 'load_more';

	bp_update_option( 'bb_activity_load_type', $autoload_new_setting );
	bp_update_option( 'bb_ajax_request_page_load', 2 );
	bp_update_option( 'bb_load_activity_per_request', 10 );
}

/**
 * Purge the existing old cache to implement the new 30 days cache expiry system.
 * Remove symlinks of media, documents and videos.
 *
 * @since BuddyBoss 2.6.10
 *
 * @return void
 */
function bb_update_to_2_6_10() {
	global $wpdb;

	// Purge all the cache for API.
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		BuddyBoss\Performance\Cache::instance()->purge_all();
	}

	if ( function_exists( 'bp_media_symlink_path' ) ) {
		$media_symlinks_path = bp_media_symlink_path();
		bb_remove_symlinks( $media_symlinks_path );
	}

	if ( function_exists( 'bp_document_symlink_path' ) ) {
		$document_symlinks_path = bp_document_symlink_path();
		bb_remove_symlinks( $document_symlinks_path );
	}

	if ( function_exists( 'bb_video_symlink_path' ) ) {
		$video_symlinks_path = bb_video_symlink_path();
		bb_remove_symlinks( $video_symlinks_path );
	}

	$bp_prefix = function_exists( 'bp_core_get_table_prefix' ) ? bp_core_get_table_prefix() : $wpdb->base_prefix;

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

/**
 * Remove from the directory symlinks of media, documents and videos.
 *
 * @since BuddyBoss 2.6.10
 *
 * @param string $folder_path The folder path.
 *
 * @return void
 */
function bb_remove_symlinks( $folder_path ) {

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
				unlink( $entry_path );
			}
		}
		// Close the folder handle.
		closedir( $handle );
	}
}

/**
 * Add keys for user_suspended, hide_parent, hide_sitewide columns.
 *
 * @since BuddyBoss 2.6.50
 *
 * @return void
 */
function bb_update_to_2_6_20() {
	global $wpdb;

	$bp_prefix = function_exists( 'bp_core_get_table_prefix' ) ? bp_core_get_table_prefix() : $wpdb->base_prefix;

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
		bb_remove_deleted_user_last_activities();

		// Migrate xprofile visibility data.
		bb_core_install_xprofile_visibility();
		bb_migrate_xprofile_visibility( true );
		set_transient( 'bb_migrate_xprofile_visibility', 'yes', HOUR_IN_SECONDS );
	}

}

/**
 * Remove duplicate last_activity entries from activity table.
 * For count fix, create the last_activity entries for the users based on the registered date.
 *
 * @since BuddyBoss 2.6.51
 *
 * @return void
 */
function bb_update_to_2_6_51() {
	// Remove deleted user last_activity on update.
	bb_remove_deleted_user_last_activities();

	global $wpdb;
	$bp_prefix = bp_core_get_table_prefix();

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

/**
 * Delete all existing group entries from the suspended table that were added when a user was suspended.
 *
 * @since BuddyBoss 2.6.80
 *
 * @return void
 */
function bb_update_to_2_6_70() {
	global $wpdb;
	$bp_prefix             = function_exists( 'bp_core_get_table_prefix' ) ? bp_core_get_table_prefix() : $wpdb->base_prefix;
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
						"DELETE FROM {$suspend_details_table} WHERE suspend_id IN ($ids_placeholder)",
						$ids_to_delete
					)
				);
			}

			$moderation_table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $moderation_table ) );
			if ( $moderation_table_exists ) {

				// Delete related entries from the moderation table.
				$wpdb->query(
					$wpdb->prepare(
						"DELETE FROM {$moderation_table} WHERE moderation_id IN ($ids_placeholder)",
						$ids_to_delete
					)
				);
			}

			$moderation_meta_table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $moderation_meta_table ) );
			if ( $moderation_meta_table_exists ) {

				// Delete related entries from the moderation meta table.
				$wpdb->query(
					$wpdb->prepare(
						"DELETE FROM {$moderation_meta_table} WHERE moderation_id IN ($ids_placeholder)",
						$ids_to_delete
					)
				);
			}

			// Delete the rows from the suspend table.
			$wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$suspend_table} WHERE ID IN ($ids_placeholder)",
					$ids_to_delete
				)
			);
		}
	}
}

/**
 * Enable the member and group directory count option for existing installations.
 *
 * @since BuddyBoss 2.8.10
 *
 * @return void
 */
function bb_update_to_2_6_80() {
	bp_update_option( 'bb-enable-content-counts', 1 );
}

/**
 * Fixed count for my connection.
 * Add updated_time column in activity table.
 *
 * @since BuddyBoss 2.8.20
 */
function bb_update_to_2_8_20() {
	$is_already_run = get_transient( 'bb_update_to_2_8_20' );
	if ( $is_already_run ) {
		return;
	}

	// Set a transient to avoid running the update multiple times within an hour.
	set_transient( 'bb_update_to_2_8_20', 'yes', HOUR_IN_SECONDS );

	if ( bp_is_active( 'moderation' ) ) {
		bb_create_background_member_friends_count();
	}

	global $wpdb;

	$bp_prefix = function_exists( 'bp_core_get_table_prefix' ) ? bp_core_get_table_prefix() : $wpdb->base_prefix;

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
	$enable_activity_tabs = (bool) bp_get_option( '_bp_enable_activity_tabs', false );
	if ( ! $enable_activity_tabs ) {
		bp_update_option( 'bb_activity_filter_options', array( 'all' => 1 ) );
		bp_update_option( 'bb_activity_timeline_filter_options', array( 'just-me' => 1 ) );
	}

	bp_update_option(
		'bb_activity_sorting_options',
		array(
			'date_recorded' => 1,
			'date_updated'  => 1,
		)
	);
	bp_update_option( 'bb_enable_activity_search', true );
}

/**
 * Migrate for BuddyBoss 2.9.20.
 *
 * @since BuddyBoss 2.9.20
 *
 * @return void
 */
function bb_update_to_2_9_2() {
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

/**
 * Migrate for BuddyBoss 2.10.0.
 *
 * @since BuddyBoss 2.10.0
 */
function bb_update_to_2_9_4() {
	// Purge all the cache for API.
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		// Clear groups API cache.
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-groups' );
	}
}

/**
 * Add index for activity table.
 *
 * @since BuddyBoss 2.11.0
 *
 * @return void
 */
function bb_update_to_2_9_50() {
	global $wpdb;

	$is_already_run = get_transient( 'bb_update_to_2_9_50' );
	if ( $is_already_run ) {
		return;
	}

	set_transient( 'bb_update_to_2_9_50', 'yes', HOUR_IN_SECONDS );

	$bp_prefix      = function_exists( 'bp_core_get_table_prefix' ) ? bp_core_get_table_prefix() : $wpdb->base_prefix;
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

/**
 * Migrate for BuddyBoss 2.13.0.
 *
 * @since BuddyBoss 2.13.0
 *
 * @return void
 */
function bb_update_to_2_10_1() {
	global $wpdb;

	$bp_prefix = function_exists( 'bp_core_get_table_prefix' ) ? bp_core_get_table_prefix() : $wpdb->base_prefix;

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

/**
 * Migrate for BuddyBoss 2.17.0.
 *
 * @since BuddyBoss 2.17.0
 *
 * @return void
 */
function bb_update_to_2_16_1() {
	// Purge all the cache for API.
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		// Clear activity API cache.
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp_activity' );
	}
}

/**
 * Migration for BuddyBoss 3.0.0 - Settings 2.0 feature activation.
 *
 * Seeds bb-active-features based on existing settings so the new
 * feature cards reflect the user's prior configuration.
 *
 * @since BuddyBoss 3.0.0
 */
function bb_update_to_3_0_0() {

	// Seed media section toggle defaults when media component is active.
	// This runs regardless of reactions migration state.
	$active_components = bp_get_option( 'bp-active-components', array() );
	if ( isset( $active_components['media'] ) ) {
		bb_seed_media_section_toggle_defaults();
	}

	$active_features = bp_get_option( 'bb-active-features', array() );

	// Reactions migration: only run if not yet migrated.
	if ( ! isset( $active_features['reactions'] ) ) {
		// Check the legacy bb_all_reactions option.
		// Default: array( 'activity' => true, 'activity_comment' => true ).
		$all_reactions = (array) bp_get_option( 'bb_all_reactions', array() );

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
		$recaptcha_settings = bp_get_option( 'bb_recaptcha', array() );
		$is_connected       = ! empty( $recaptcha_settings['connection_status'] ) && 'connected' === $recaptcha_settings['connection_status'];

		$active_features['recaptcha'] = $is_connected ? 1 : 0;
	}

	bp_update_option( 'bb-active-features', $active_features );

	// Migrate legacy group avatar type: 'legacy' option removed from Settings 2.0.
	$avatar_type = bp_get_option( 'bp-default-group-avatar-type', 'buddyboss' );
	if ( 'legacy' === $avatar_type ) {
		bp_update_option( 'bp-default-group-avatar-type', 'buddyboss' );
	}

	// Migrate legacy profile avatar type: 'legacy' option removed from Settings 2.0.
	$profile_avatar_type = bp_get_option( 'bp-default-profile-avatar-type', 'buddyboss' );
	if ( 'legacy' === $profile_avatar_type ) {
		bp_update_option( 'bp-default-profile-avatar-type', 'buddyboss' );
	}

	bb_migrate_email_type_groups();
}

/**
 * Companion migration for DB version 23584 — canonicalize ReadyLaunch
 * sidebar/menu/pages option shapes. Runs alongside bb_update_to_3_0_0() as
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
function bb_rl_migrate_settings() {
	// Independent idempotency flag — the outer DB-version gate is shared with
	// `bb_update_to_3_0_0()`. If that partially fails, the gate stays open and
	// the version updater re-enters on every request until it succeeds. This
	// migration is self-idempotent (list-to-map conversions no-op on already
	// canonical data), but an explicit flag still saves five option reads +
	// two helper calls per request during an incident window.
	if ( bp_get_option( 'bb_rl_shapes_migrated' ) ) {
		return;
	}

	if ( ! function_exists( 'bb_appearance_normalize_list_to_map' ) || ! function_exists( 'bb_appearance_normalize_side_menu_shape' ) ) {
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
		$stored = bp_get_option( $option_name, null );
		if ( null === $stored || ! is_array( $stored ) ) {
			continue;
		}
		$normalized = bb_appearance_normalize_list_to_map( $stored );
		if ( $normalized !== $stored ) {
			bp_update_option( $option_name, $normalized );
		}
	}

	// Sequential list of item objects → associative map keyed by id.
	$side_menu = bp_get_option( 'bb_rl_side_menu', null );
	if ( null !== $side_menu && is_array( $side_menu ) ) {
		$normalized_menu = bb_appearance_normalize_side_menu_shape( $side_menu );
		if ( $normalized_menu !== $side_menu ) {
			bp_update_option( 'bb_rl_side_menu', $normalized_menu );
		}
	}

	// Mark as complete so future `bp_version_updater` runs short-circuit even
	// if the outer DB version bump happens to fail mid-flight.
	//
	// @todo: Remove after 3 release. Once every active site has run this
	// migration the flag and the entire `bb_rl_migrate_settings()` function
	// can be deleted along with its idempotency short-circuit at the top.
	bp_update_option( 'bb_rl_shapes_migrated', 1 );
}

/**
 * Seed media section toggle defaults into the database.
 *
 * Ensures that bb_media_*_support options exist in the DB with a default
 * value of 1 (enabled) so that frontend/backend code reading them via
 * get_option() or bp_get_option() gets `1` instead of `false`.
 *
 * @since BuddyBoss 3.0.0
 */
function bb_seed_media_section_toggle_defaults() {
	$media_section_toggles = array(
		'bb_media_photos_support',
		'bb_media_videos_support',
		'bb_media_documents_support',
		'bb_media_emoji_support',
		'bb_media_gif_support',
	);

	foreach ( $media_section_toggles as $toggle ) {
		if ( false === bp_get_option( $toggle, false ) ) {
			bp_update_option( $toggle, 1 );
		}
	}
}

/**
 * Seed media section toggle defaults when media feature is activated.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $feature_id The feature ID that was activated.
 */
function bb_on_media_feature_activated( $feature_id ) {
	if ( 'media' === $feature_id ) {
		bb_seed_media_section_toggle_defaults();
	}
}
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
function bb_migrate_email_type_groups() {

	// One-time migration guard — skip if already completed.
	if ( bp_get_option( 'bb_email_type_groups_migrated' ) ) {
		return;
	}

	$taxonomy = function_exists( 'bp_get_email_tax_type' ) ? bp_get_email_tax_type() : 'bp_email_type';
	$terms    = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
		)
	);

	if ( empty( $terms ) || is_wp_error( $terms ) ) {
		return;
	}

	// Complete map of all known BB Platform + Pro email type slugs to group keys.
	// This covers all 34 email types: 8 from core schema, 24 from notification classes, 2 from Pro Zoom.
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
	 * Pro or third-party plugins can add their email types to the migration
	 * so they get proper group assignment instead of falling to "Other".
	 *
	 * @since BuddyBoss 3.0.0
	 *
	 * @param array $group_map Email type slug => group key map.
	 */
	$group_map = apply_filters( 'bb_email_type_group_migration_map', $group_map );

	foreach ( $terms as $term ) {
		if ( isset( $group_map[ $term->slug ] ) ) {
			// Known BB/Pro term — always set the correct group (overwrites stale values).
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
	bp_update_option( 'bb_email_type_groups_migrated', true );
}

/**
 * Migration for DB version 23601 — clean up `_none` member_type meta rows
 * the Settings 2.0 React profile-field modal saved by mistake on 3.0.0 / 3.0.1.
 *
 * The modal defaulted its "Profile Types" dropdown to "All Profile Types"
 * but the save handler routed the empty selection through
 * `$field->set_member_types( array() )` — which stores the `_none` sentinel
 * (see `class-bp-xprofile-field.php:753`) instead of clearing the meta.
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
function bb_update_to_3_0_3() {
	global $wpdb;
	$bp = buddypress();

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
		bp_xprofile_delete_meta( (int) $field_id, 'field', 'member_type' );
	}

	// Mirror the cache invalidation that
	// `bp_xprofile_clear_member_type_cache` performs — the global
	// `field_member_types` cache aggregates all fields' member-type
	// associations, so a bulk delete invalidates it once at the end
	// rather than per-field.
	wp_cache_delete( 'field_member_types', 'bp_xprofile' );
}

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
function bb_is_entitled_to_addons() {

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

/**
 * Whether the buddyboss-addons plugin is active.
 *
 * @since BuddyBoss 3.4.2
 *
 * @return bool True when active.
 */
function bb_is_addons_plugin_active() {
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	return is_plugin_active( 'buddyboss-addons/buddyboss-addons.php' );
}

/**
 * Raise one of the BuddyBoss Add-ons notice flags on the BuddyBoss root site, autoloaded.
 *
 * The notice looks for the flags in the autoloaded options only (see
 * bb_addons_bundle_notice_get_flag()), so a normal admin page spends no query on them.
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
function bb_addons_bundle_raise_notice_flag( $option ) {
	$root_blog_id = (int) bp_get_root_blog_id();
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

/**
 * One-time upgrade migration: offer the BuddyBoss Addons bundle to entitled customers.
 *
 * Invoked once from bp_version_updater() (PROD-10242). When the licence includes
 * Add-ons and Add-ons is not active, it raises the `bb_addons_bundle_install_notice`
 * flag. bb_addons_bundle_render_notice() then shows an "Install & activate" (or
 * "Activate") button to users who can install plugins. Platform never installs or
 * activates another plugin without that click. No capability gate here:
 * bp_version_updater() runs on the first admin request after the update, whoever
 * makes it, and only the notice is gated. Writes no feature settings.
 *
 * @since BuddyBoss 3.4.2
 * @since BuddyBoss 3.8.3 Raises the admin notice instead of installing and activating Add-ons, and stores its flag autoloaded.
 *
 * @return void
 */
function bb_install_addons_bundle_on_upgrade() {
	// Already active → nothing to offer (checked first: no license lookup).
	if ( bb_is_addons_plugin_active() ) {
		return;
	}

	if ( ! bb_is_entitled_to_addons() ) {
		return;
	}

	bb_addons_bundle_raise_notice_flag( 'bb_addons_bundle_install_notice' );
}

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
function bb_purge_forums_api_cache_for_legacy_embed() {
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bbp-topics' );
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bbp-replies' );
	}
}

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
function bb_drafts_cleanup_on_upgrade() {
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
	bb_draft_oneshot_schedule( MINUTE_IN_SECONDS );

	$result = bb_drafts_oneshot_batch( 10 );

	// Finished inside this request after all, so the queued continuation has
	// nothing left to do.
	if ( ! empty( $result['complete'] ) ) {
		bb_draft_oneshot_unschedule();
	}
}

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
function bb_purge_activity_api_cache_for_comment_access() {
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-activity' );
	}
}

/**
 * Purge the App API cache of members.
 *
 * The members REST endpoints now refuse `context=edit` to guests and members who may not list
 * users, and return roles and capabilities only for members the caller may edit. Responses
 * cached before the update, guest responses included, still hold them for up to 30 days, and
 * the cache is read before the REST permission check, so clear them once on the upgrade
 * (PROD-11073).
 *
 * `bp-members` also matches the per-item `bp-members_<id>` groups. One DELETE statement, no
 * per-row work, and safe to run again.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @return void
 */
function bb_purge_members_api_cache_for_edit_context() {
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-members' );
	}
}

/**
 * Clear activity hierarchies cached by earlier versions.
 *
 * The chains of bb_get_activity_hierarchy() are cached under `bb_activity_hierarchy_{id}` in
 * the `bp_activity` group without an expiry, and an entry is only deleted when that activity
 * is saved or deleted. Earlier versions walked from a blog post, course, product or forum
 * activity on to its WordPress post ID as if it were an activity ID, so on a site with a
 * persistent object cache a comment kept that wrong top-level activity after the update.
 * The comment attachment access check and the group of a comment attachment in the media
 * REST endpoints read the top-level activity, so clear the group once.
 *
 * Backends without group flush support get a full cache flush, as in bb_update_to_2_2_7().
 * The App API caches of activities (comment attachments are embedded in comment responses),
 * photos, documents and videos were built from those chains and are read before the REST
 * permission check, so they are purged too. Albums do not read the hierarchy.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @return void
 */
function bb_update_to_activity_hierarchy_cache_reset() {
	if (
		function_exists( 'wp_cache_flush_group' ) &&
		function_exists( 'wp_cache_supports' ) &&
		wp_cache_supports( 'flush_group' )
	) {
		wp_cache_flush_group( 'bp_activity' );
	} else {
		wp_cache_flush();
	}

	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-activity' );
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-media-photos' );
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-document' );
		BuddyBoss\Performance\Cache::instance()->purge_by_component( 'bp-video' );
	}
}

/**
 * Restore the default document extensions when the saved list is empty.
 *
 * Before this release, bb_update_to_2_4_10() and the toggle-only save of the
 * Settings 2.0 extensions field wrote an empty array to
 * `bp_document_extensions_support` on sites that had never saved the list.
 * The Manage File Extensions modal then showed no extensions, and the
 * Add-ons seed (bb_addons_document_save_default_extensions()) skips the
 * option because the row exists. Uploads are not affected:
 * bp_document_extensions_list() merges the defaults into the saved list, so
 * an empty, missing or default list allows the same types.
 *
 * Only an option that is exactly an empty array is changed. When the
 * defaults are loaded (BuddyBoss Add-ons, Documents), they are saved now.
 * Otherwise the empty row is deleted, so the Add-ons seed saves the defaults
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
function bb_repair_empty_document_extensions_on_upgrade( $defaults = null ) {
	$saved = bp_get_option( 'bp_document_extensions_support', false );

	if ( array() !== $saved ) {
		return;
	}

	if ( null === $defaults ) {
		$defaults = function_exists( 'bp_media_allowed_document_type' ) ? bp_media_allowed_document_type() : array();
	}

	if ( ! empty( $defaults ) && is_array( $defaults ) ) {
		bp_update_option( 'bp_document_extensions_support', $defaults );
		return;
	}

	bp_delete_option( 'bp_document_extensions_support' );
}

/**
 * Store the directory pages (`bp-pages`) in the default WPML language.
 *
 * Before this release, with WPML active, deleting any post while a non-default
 * language was current saved the translated page IDs into `bp-pages`. WPML maps
 * them back on read, which hid the problem, but with WPML deactivated the
 * directories pointed at the translated pages (for example `/members/<user>/`
 * returned 404). The option is passed through
 * BB_WPML_Helpers::bb_core_save_wpml_default_directory_page_ids() and saved
 * again; update_option() skips the write when nothing changes, so the step is
 * safe to run more than once.
 *
 * Runs only when the BuddyBoss WPML helper is loaded (WPML active) and WPML has
 * a default language. A site that has WPML deactivated during this upgrade is
 * not repaired by this step; it is repaired on the next save of the Pages
 * settings with WPML active.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @return void
 */
function bb_repair_wpml_directory_page_ids_on_upgrade() {
	// The helper is loaded only when WPML (SitePress) is active, and it holds the ID mapping.
	if ( ! class_exists( 'BB_WPML_Helpers', false ) ) {
		return;
	}

	// WPML is installed but not set up yet: there is no default language to map to.
	if ( empty( apply_filters( 'wpml_default_language', null ) ) ) {
		return;
	}

	$page_ids = bp_get_option( 'bp-pages', array() );

	if ( empty( $page_ids ) || ! is_array( $page_ids ) ) {
		return;
	}

	bp_core_update_directory_page_ids( BB_WPML_Helpers::instance()->bb_core_save_wpml_default_directory_page_ids( $page_ids ) );
}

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
function bb_update_to_member_switching_session_hash() {
	$is_already_run = get_transient( 'bb_update_to_member_switching_session_hash' );
	if ( $is_already_run ) {
		return;
	}

	bb_background_member_switching_session_hash();

	set_transient( 'bb_update_to_member_switching_session_hash', true, HOUR_IN_SECONDS );
}

/**
 * Register the background job that replaces plain member switching session tokens.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param int $last_meta_id Optional. Highest user meta ID already handled. Default 0.
 *
 * @return void
 */
function bb_background_member_switching_session_hash( $last_meta_id = 0 ) {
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
			'callback' => 'bb_member_switching_session_hash_batch',
			'args'     => array( absint( $last_meta_id ) ),
		)
	);

	$bb_background_updater->save()->schedule_event();
}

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
 * Each value is rewritten by `bb_member_switching_hash_legacy_sessions()`, which also marks the
 * session with `bb_switched_from_legacy` and runs on every later write of `session_tokens`, so a
 * value written back after this batch passed is replaced then. While the standalone User Switching
 * plugin is active nothing is scanned or changed: it stores the same keys in its own sessions.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param int $last_meta_id Optional. Highest user meta ID already handled. Default 0.
 * @param int $limit        Optional. Number of rows per batch. Default 100.
 *
 * @return void Nothing, so BB_Background_Updater removes the job; the next batch is a new job.
 */
function bb_member_switching_session_hash_batch( $last_meta_id = 0, $limit = 100 ) {
	global $wpdb;

	if ( bb_member_switching_user_switching_plugin_active() ) {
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

			$hashed = bb_member_switching_hash_legacy_sessions( $sessions );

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
		bb_background_member_switching_session_hash( $retry_from - 1 );
	} elseif ( count( $rows ) >= $limit ) {
		$last_row = end( $rows );
		bb_background_member_switching_session_hash( (int) $last_row->umeta_id );
	}
}

/**
 * Queue the repair of links that were damaged by the WordPress 7.2 kses parser.
 *
 * Content that reached wp_kses() slashed was stored with quotes inside its attribute values, and
 * links and images lost their protocol: href="//example.com/\&quot;". See bb_kses_unslash_tag_quotes().
 *
 * On WordPress before 7.2 nothing is queued. The site may have been on 7.2 earlier and gone back, with
 * damaged links still stored, so the repair is remembered in the "bb_repair_kses_links_owed" option and
 * queued by bb_queue_owed_repair_kses_links() once the site runs WordPress 7.2 or later.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @return void
 */
function bb_update_to_repair_kses_links() {
	// Only the kses parser of WordPress 7.2 damaged links, so an older site has nothing to repair now. "7.2-alpha"
	// is the lowest 7.2 version string, so 7.2 beta and RC builds count as 7.2.
	if ( version_compare( get_bloginfo( 'version' ), '7.2-alpha', '<' ) ) {
		// The update step runs once and on the root blog. Autoloaded, so that looking for it later needs no query.
		update_option( 'bb_repair_kses_links_owed', 1, true );

		return;
	}

	if ( get_transient( 'bb_update_to_repair_kses_links' ) ) {
		return;
	}

	bb_queue_repair_kses_links( 'activity' );

	set_transient( 'bb_update_to_repair_kses_links', true, HOUR_IN_SECONDS );
}

/**
 * Queue the damaged link repair that the update left out because the site ran WordPress before 7.2.
 *
 * Runs on the admin screens of a user who can manage the site, after the updater. The option is
 * autoloaded and looked up in the autoloaded options of the root blog, which every request has
 * loaded already, so a site with nothing left out runs no query here. The option is deleted before
 * the job is queued and only the request that deleted it goes on, so the repair is queued once.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @return void
 */
function bb_queue_owed_repair_kses_links() {
	global $bb_background_updater;

	if (
		version_compare( get_bloginfo( 'version' ), '7.2-alpha', '<' ) ||
		wp_doing_ajax() ||
		! current_user_can( 'manage_options' ) ||
		empty( $bb_background_updater )
	) {
		return;
	}

	// The update step runs on the root blog, see bp_version_updater().
	$switched = false;
	if ( ! bp_is_root_blog() ) {
		switch_to_blog( bp_get_root_blog_id() );
		$switched = true;
	}

	// Not get_option(): for an option that does not exist it asks the database on a site without a persistent object cache.
	$alloptions = wp_load_alloptions();

	if ( isset( $alloptions['bb_repair_kses_links_owed'] ) && delete_option( 'bb_repair_kses_links_owed' ) ) {
		bb_update_to_repair_kses_links();
	}

	if ( $switched ) {
		restore_current_blog();
	}
}

/**
 * Register one background batch of the damaged link repair.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param string $source  Where to look: 'activity', 'messages', 'groups', 'xprofile', 'notices' (sitewide notices) or 'usermeta' (the "description" copy of the Bio field).
 * @param int    $last_id Optional. Highest row ID already handled. Default 0.
 *
 * @return void
 */
function bb_queue_repair_kses_links( $source, $last_id = 0 ) {
	global $bb_background_updater;

	if ( empty( $bb_background_updater ) ) {
		return;
	}

	$bb_background_updater->data(
		array(
			'type'     => 'repair_kses_links',
			'group'    => 'bb_repair_kses_links',
			'priority' => 5,
			'callback' => 'bb_repair_kses_links_batch',
			'args'     => array( $source, absint( $last_id ) ),
		)
	);

	$bb_background_updater->save()->schedule_event();
}

/**
 * Repair the damaged links in one batch of rows, then register the next batch.
 *
 * A batch reads a range of at most $scan rows in primary key order and repairs at most $limit of
 * them. A row is written only if it still holds, byte for byte, the value that was read, so an
 * edit made by a member in between is never overwritten. Such a row is read again, up to three
 * times. Running a batch twice changes nothing the second time. The dates of the row stay as they
 * are, and no save hook runs, so nobody is notified.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param string $source  Where to look: 'activity', 'messages', 'groups', 'xprofile', 'notices' (sitewide notices) or 'usermeta' (the "description" copy of the Bio field).
 * @param int    $last_id Optional. Highest row ID already handled. Default 0.
 * @param int    $scan    Optional. Rows to look at per batch. Default 5000.
 * @param int    $limit   Optional. Rows to repair per batch. Default 200.
 *
 * @return void Nothing, so BB_Background_Updater removes the job; the next batch is a new job.
 */
function bb_repair_kses_links_batch( $source, $last_id = 0, $scan = 5000, $limit = 200 ) {
	global $wpdb;

	$prefix  = bp_core_get_table_prefix();
	$sources = array(
		'activity' => array( $prefix . 'bp_activity', 'content', 'id, type, item_id, secondary_item_id', 'bp-activity' ),
		'messages' => array( $prefix . 'bp_messages_messages', 'message', 'id, thread_id', 'bp-messages' ),
		'groups'   => array( $prefix . 'bp_groups', 'description', 'id', 'bp-groups' ),
		'xprofile' => array( $prefix . 'bp_xprofile_data', 'value', 'id, user_id, field_id', 'bp-members' ),
		'notices'  => array( $prefix . 'bp_messages_notices', 'message', 'id', 'bp-messages' ),
		// The Bio field is copied to the "description" user meta when it is saved, with the same damage.
		'usermeta' => array( $wpdb->usermeta, 'meta_value', 'umeta_id AS id, user_id', 'bp-members', 'umeta_id', "meta_key = 'description'" ),
	);

	if ( ! isset( $sources[ $source ] ) ) {
		return;
	}

	list( $table, $column, $fields ) = $sources[ $source ];

	// Primary key, and a condition that keeps the scan on the rows of one meta key (indexed).
	$key   = isset( $sources[ $source ][4] ) ? $sources[ $source ][4] : 'id';
	$where = isset( $sources[ $source ][5] ) ? $sources[ $source ][5] . ' AND ' : '';

	$last_id = absint( $last_id );
	$max_id  = 0;
	$rows    = array();

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table and column names come from the list above.
	if ( $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
		$max_id = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT MAX( {$key} ) FROM ( SELECT {$key} FROM {$table} WHERE {$where}{$key} > %d ORDER BY {$key} ASC LIMIT %d ) batch",
				$last_id,
				$scan
			)
		);
	}

	if ( $max_id ) {
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT {$fields}, {$column} AS html FROM {$table} WHERE {$where}{$key} > %d AND {$key} <= %d AND {$column} LIKE %s ORDER BY {$key} ASC LIMIT %d",
				$last_id,
				$max_id,
				'%&quot;%',
				$limit
			)
		);
	}

	// The saved link preview of a post still knows the address the member entered.
	$previews = array();
	if ( 'activity' === $source && $rows ) {
		$ids      = implode( ',', wp_parse_id_list( wp_list_pluck( $rows, 'id' ) ) );
		$previews = $wpdb->get_results( "SELECT activity_id, meta_value FROM {$table}_meta WHERE activity_id IN ({$ids}) AND meta_key = '_link_preview_data'", OBJECT_K );
	}

	// Caches are cleared after each row and not after the whole batch: when a batch dies halfway, the next
	// run no longer finds the rows that were already repaired.
	// The messages of one thread share their caches, so a thread is cleared once, after its last message.
	$sets = array();
	foreach ( (array) $rows as $row ) {
		$sets[ 'messages' === $source ? $row->thread_id : $row->id ][] = $row;
	}

	foreach ( $sets as $set ) {
		$repaired = array();

		foreach ( $set as $row ) {
			$html    = $row->html;
			$preview = isset( $previews[ $row->id ] ) ? maybe_unserialize( $previews[ $row->id ]->meta_value ) : array();
			$urls    = is_array( $preview ) && ! empty( $preview['url'] ) ? array( $preview['url'] ) : array();

			for ( $attempt = 0; $attempt < 3 && null !== $html; $attempt++ ) {
				$fixed = bb_repair_kses_links( $html, $urls );

				if ( $fixed === $html ) {
					break;
				}

				$updated = $wpdb->query(
					$wpdb->prepare(
						"UPDATE {$table} SET {$column} = %s WHERE {$key} = %d AND {$column} = CAST( %s AS BINARY )",
						$fixed,
						$row->id,
						$html
					)
				);

				if ( $updated ) {
					$repaired[] = $row;
					break;
				}

				// The row changed or is gone: read it again.
				$html = $wpdb->get_var( $wpdb->prepare( "SELECT {$column} FROM {$table} WHERE {$key} = %d", $row->id ) );
			}
		}

		bb_repair_kses_links_clear_cache( $source, $repaired );
	}
	// phpcs:enable

	if ( count( (array) $rows ) >= $limit ) {
		$last_row = end( $rows );
		bb_queue_repair_kses_links( $source, $last_row->id );
	} elseif ( $max_id ) {
		bb_queue_repair_kses_links( $source, $max_id );
	} else {
		// The BuddyBoss App API cache holds the rendered content. Clearing it reads its whole table, so
		// that is done once per source, after the last row.
		if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
			BuddyBoss\Performance\Cache::instance()->purge_by_component( $sources[ $source ][3] );
		}

		$names = array_keys( $sources );
		$next  = array_search( $source, $names, true ) + 1;
		if ( isset( $names[ $next ] ) ) {
			bb_queue_repair_kses_links( $names[ $next ] );
		}
	}
}

/**
 * Clear the caches of rows whose links were repaired.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param string   $source Where the rows are from: 'activity', 'messages', 'groups', 'xprofile', 'notices' (sitewide notices) or 'usermeta' (the "description" copy of the Bio field).
 * @param object[] $rows   Repaired rows.
 *
 * @return void
 */
function bb_repair_kses_links_clear_cache( $source, $rows ) {
	if ( empty( $rows ) ) {
		return;
	}

	global $wpdb;

	$roots   = array();
	$threads = array();

	// Cached message queries go first, or the thread cache could be filled from them again.
	if ( 'messages' === $source ) {
		bp_core_reset_incrementor( 'bp_messages' );
	}

	foreach ( $rows as $row ) {
		if ( 'activity' === $source ) {
			if ( function_exists( 'bp_activity_clear_cache_for_activity' ) ) {
				bp_activity_clear_cache_for_activity( $row );
			}
			if ( 'activity_comment' === $row->type ) {
				$roots[] = $row->item_id;
			}
		} elseif ( 'messages' === $source ) {
			$threads[] = (int) $row->thread_id;
		} elseif ( 'groups' === $source ) {
			wp_cache_delete( $row->id, 'bp_groups' );
		} elseif ( 'notices' === $source ) {
			wp_cache_delete( 'active_notice', 'bp_messages' );
		} elseif ( 'usermeta' === $source ) {
			wp_cache_delete( $row->user_id, 'user_meta' );
		} else {
			wp_cache_delete( "{$row->user_id}:{$row->field_id}", 'bp_xprofile_data' );
		}
	}

	if ( $roots && function_exists( 'bb_activity_clear_comment_tree_cache' ) ) {
		bb_activity_clear_comment_tree_cache( $roots );
	}

	// Each cached page of a thread is keyed by the date of the message before it. bp_messages_delete_thread_paginated_messages_cache()
	// finds the pages by reading them as the current user, and a background job has none.
	$per_page = $threads ? apply_filters( 'bp_messages_default_per_page', 10 ) : 0;
	$table    = bp_core_get_table_prefix() . 'bp_messages_messages';

	foreach ( array_unique( $threads ) as $thread_id ) {
		$keys = array( "{$thread_id}{$per_page}", "{$thread_id}99999999" );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT date_sent FROM {$table} WHERE thread_id = %d", $thread_id ) ) as $date_sent ) {
			$keys[] = "{$thread_id}{$date_sent}{$per_page}";
		}

		foreach ( array_chunk( $keys, 500 ) as $chunk ) {
			bb_core_cache_delete_multiple( $chunk, 'bp_messages_threads' );
		}
	}
}

/**
 * Repair the attributes that the WordPress 7.2 kses parser damaged in stored content.
 *
 * Only a tag with a stray quote at the start or end of its href, src, class, rel, target or id is
 * changed. An address that begins with a protocol, "/", "#" or "?" and ends in a quote is one a
 * member typed (?q="phrase") and is kept, unless a backslash comes before that quote: the parser
 * left one there when it dropped everything up to a colon (/b\&quot; from https://e.com/a:/b).
 *
 * The quotes are removed from the attributes of the tag. An address that starts with "//" gets the
 * protocol it has in $urls or in the text of the link, or else https:. When the host is lost too (an
 * address with a port, or a colon in its path), the address is taken from $urls or the link text if
 * one of them ends in the part that is left. Without a match the address stays as it is. Words that
 * were cut off at a space cannot be restored.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param string   $html Stored content, slashed or not.
 * @param string[] $urls Optional. Addresses the content is known to link to.
 *
 * @return string
 */
function bb_repair_kses_links( $html, $urls = array() ) {
	if ( ! is_string( $html ) || false === strpos( $html, '&quot;' ) || is_serialized( $html ) ) {
		return $html;
	}

	$attribute = '/(?<=\s)([a-z][\w:-]*)=(\\\\?)"([^"]*?)\2"/i';
	$edges     = '/^(?:\\\\*&quot;)+|(?:\\\\*&quot;)+$/';
	$is_stray  = static function ( $name, $value ) use ( $edges ) {
		if ( ! preg_match( $edges, $value ) ) {
			return false;
		}

		if ( ! in_array( strtolower( $name ), array( 'href', 'src' ), true ) ) {
			return true;
		}

		// An address can not hold a backslash, so a quote with one before it was left by the parser.
		return ! preg_match( '%^(?:https?://|/(?!/)|[#?]|\{\{)%i', $value ) || preg_match( '/\\\\&quot;$/', $value );
	};

	$result = preg_replace_callback(
		'/<[a-z][^<>]*>(?=([^<]*))/i',
		static function ( $tag ) use ( $attribute, $edges, $is_stray, $urls ) {
			if ( ! preg_match_all( $attribute, $tag[0], $found, PREG_SET_ORDER ) ) {
				return $tag[0];
			}

			$damaged = false;
			foreach ( $found as $match ) {
				if ( in_array( strtolower( $match[1] ), array( 'href', 'src', 'class', 'rel', 'target', 'id' ), true ) && $is_stray( $match[1], $match[3] ) ) {
					$damaged = true;
					break;
				}
			}

			if ( ! $damaged ) {
				return $tag[0];
			}

			$urls[] = trim( str_replace( '\\', '', $tag[1] ) );

			return preg_replace_callback(
				$attribute,
				static function ( $attr ) use ( $edges, $is_stray, $urls ) {
					if ( ! $is_stray( $attr[1], $attr[3] ) ) {
						return $attr[0];
					}

					$value = preg_replace( $edges, '', $attr[3] );

					if ( in_array( strtolower( $attr[1] ), array( 'href', 'src' ), true ) ) {
						$value = bb_repair_kses_url( $value, $urls );
						if ( '' === $value ) {
							return $attr[0];
						}
					}

					return $attr[1] . '=' . $attr[2] . '"' . $value . $attr[2] . '"';
				},
				$tag[0]
			);
		},
		$html
	);

	return is_string( $result ) ? $result : $html;
}

/**
 * Work out the original address from what is left of it.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param string   $value Address as stored, without the stray quotes.
 * @param string[] $urls  Addresses it may have been.
 *
 * @return string The address, or an empty string when it cannot be worked out.
 */
function bb_repair_kses_url( $value, $urls ) {
	foreach ( $urls as $url ) {
		$url = is_string( $url ) ? str_replace( '&', '&amp;', wp_specialchars_decode( $url, ENT_QUOTES ) ) : '';

		// The parser dropped everything up to a colon.
		if ( '' !== $value && preg_match( '%^https?://[^\s"\'<>\\\\]+$%i', $url ) && substr( $url, -strlen( ':' . $value ) ) === ':' . $value ) {
			return $url;
		}
	}

	if ( preg_match( '%^//[^/\s]%', $value ) ) {
		return 'https:' . $value;
	}

	// Already complete, or relative to this site.
	if ( preg_match( '%^(?:https?://|[/#?]|\{\{)%i', $value ) ) {
		return $value;
	}

	return is_email( $value ) ? 'mailto:' . $value : '';
}

/**
 * Minimum BuddyBoss Add-ons version that can run Video and Documents with this Platform.
 *
 * Reads the floor from the version-compatibility notice file; that file is
 * admin-only, hence the fallback. The version the update notice asks for, and
 * the post-update Add-ons update moves to, can be higher, see
 * bb_get_addons_update_target_version().
 *
 * @since BuddyBoss 3.7.0
 * @since BuddyBoss 3.8.3 Reads bb_platform_3_addons_components_required_version().
 *
 * @return string Minimum Add-ons version.
 */
function bb_get_addons_required_version() {
	if ( ! function_exists( 'bb_platform_3_addons_components_required_version' ) ) {
		require_once buddypress()->plugin_dir . 'bp-core/admin/bb-admin-version-compatibility-notices.php';
	}

	return bb_platform_3_addons_components_required_version();
}

/**
 * BuddyBoss Add-ons version the post-update Add-ons update moves an active Add-ons to.
 *
 * Can be higher than the components floor in bb_get_addons_required_version(): an
 * Add-ons build between the two keeps Video and Documents on, but still needs the
 * update (from Platform 3.8.3 on, Add-ons ships the zipstream-php and php-ffmpeg
 * libraries Platform no longer bundles). Reads the version the "requires updates"
 * notice asks for; that file is admin-only, hence the fallback.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return string Add-ons version to update to.
 */
function bb_get_addons_update_target_version() {
	if ( ! function_exists( 'bb_platform_3_addons_required_version' ) ) {
		require_once buddypress()->plugin_dir . 'bp-core/admin/bb-admin-version-compatibility-notices.php';
	}

	return bb_platform_3_addons_required_version();
}

/**
 * Get the installed BuddyBoss Add-ons version, read from the plugin header on disk.
 *
 * @since BuddyBoss 3.7.0
 *
 * @return string Version, or an empty string when it is not installed or unreadable.
 */
function bb_get_installed_addons_version() {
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

/**
 * Whether a BuddyBoss Add-ons version is below the version this Platform requires.
 *
 * @since BuddyBoss 3.7.0
 *
 * @param string|null $version Optional. Version to check. Default: the installed version.
 *
 * @return bool False when the version is unknown (not installed or unreadable).
 */
function bb_is_addons_below_required_version( $version = null ) {
	$version = null === $version ? bb_get_installed_addons_version() : (string) $version;

	return '' !== $version && version_compare( $version, bb_get_addons_required_version(), '<' );
}

/**
 * Whether a BuddyBoss Add-ons version is below the version the post-update Add-ons update moves to.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param string|null $version Optional. Version to check. Default: the installed version.
 *
 * @return bool False when the version is unknown (not installed or unreadable).
 */
function bb_is_addons_below_update_target_version( $version = null ) {
	$version = null === $version ? bb_get_installed_addons_version() : (string) $version;

	return '' !== $version && version_compare( $version, bb_get_addons_update_target_version(), '<' );
}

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
 * @since BuddyBoss 3.8.3 Compares against bb_get_addons_update_target_version(), not the
 *                              components floor, so a build that keeps Video and Documents on
 *                              but lacks the bundled libraries is updated too.
 *
 * @return string Result: 'inactive', 'up_to_date', 'vcs_checkout', 'not_entitled', 'no_package',
 *                'updated' or 'failed'.
 */
function bb_update_addons_bundle_to_required_version() {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';

	$plugin_file = 'buddyboss-addons/buddyboss-addons.php';

	// Only an active copy is updated; an inactive or missing one is left alone.
	if ( ! is_plugin_active( $plugin_file ) ) {
		return 'inactive';
	}

	$installed = bb_get_installed_addons_version();

	if ( '' !== $installed && ! bb_is_addons_below_update_target_version( $installed ) ) {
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
	if ( ! bb_is_entitled_to_addons() ) {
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
		bb_is_addons_below_update_target_version( $latest )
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

		if ( is_wp_error( $activated ) && function_exists( 'bb_error_log' ) ) {
			bb_error_log( 'BuddyBoss Addons auto-update: re-activation failed: ' . $activated->get_error_message() );
		}
	}

	if ( true !== $result ) {
		if ( function_exists( 'bb_error_log' ) ) {
			bb_error_log( 'BuddyBoss Addons auto-update: update failed' . ( is_wp_error( $result ) ? ': ' . $result->get_error_message() : '.' ) );
		}

		return 'failed';
	}

	return 'updated';
}

/**
 * Queue the clearing of the saved profile completion data of all members.
 *
 * Before this release, saving another member's profile stored the editor's progress for that
 * member, and changing a display name option left the old totals in place. A wrong total cannot
 * be told from a right one, so all saved data is removed. Each member's next view builds it
 * again from their own profile.
 *
 * Only a job is queued here, so the update request stays short on sites with many members. The
 * job stops at the newest row that exists now, so members whose data is saved for the first
 * time after the update keep it.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @return void
 */
function bb_update_to_clear_profile_completion_data() {
	$max_meta_id = bb_get_last_profile_completion_meta_id();

	if ( $max_meta_id ) {
		bb_background_clear_profile_completion_data( 0, $max_meta_id );
	}
}

/**
 * Clear the saved profile completion data of all members after a display name option changed.
 *
 * The first batch is cleared at once, so small sites show new totals on the next view. Background
 * jobs clear the rest, so the settings request stays short on sites with many members.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @return void
 */
function bb_clear_profile_completion_data_on_option_change() {
	$max_meta_id = bb_get_last_profile_completion_meta_id();

	if ( $max_meta_id ) {
		bb_clear_profile_completion_data_batch( 0, $max_meta_id );
	}
}

/**
 * Get the user meta ID of the newest saved profile completion data.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @return int User meta ID, or 0 when no member has saved data.
 */
function bb_get_last_profile_completion_meta_id() {
	global $wpdb;

	// Not MAX(): that reads every matching row, because the index holds only the start of the key.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	return (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT umeta_id FROM {$wpdb->usermeta} WHERE meta_key = %s ORDER BY umeta_id DESC LIMIT 1",
			bp_get_user_meta_key( 'bp_profile_completion_widgets' )
		)
	);
}

/**
 * Register the background job that clears one batch of saved profile completion data.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param int $last_meta_id Highest user meta ID already handled.
 * @param int $max_meta_id  Highest user meta ID to clear.
 * @param int $attempt      Optional. Which try of this batch the job is. Default 1.
 *
 * @return void
 */
function bb_background_clear_profile_completion_data( $last_meta_id, $max_meta_id, $attempt = 1 ) {
	global $bb_background_updater;

	if ( empty( $bb_background_updater ) ) {
		return;
	}

	$bb_background_updater->data(
		array(
			'type'     => 'clear_profile_completion_data',
			'group'    => 'bb_clear_profile_completion_data',
			'priority' => 5,
			'callback' => 'bb_clear_profile_completion_data_batch',
			'args'     => array( absint( $last_meta_id ), absint( $max_meta_id ), absint( $attempt ) ),
		)
	);

	$bb_background_updater->save()->schedule_event();
}

/**
 * Clear the saved profile completion data of one batch of members, then queue the next batch.
 *
 * Safe to run again with the same arguments: rows that are already deleted are not found. When the
 * read or the delete fails, for example on a deadlock, the same batch is queued again, up to three
 * tries. After that a failed delete is skipped and a failed read ends the job, so it always ends.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param int $last_meta_id Highest user meta ID already handled.
 * @param int $max_meta_id  Highest user meta ID to clear.
 * @param int $attempt      Optional. Which try of this batch this is. Default 1.
 * @param int $limit        Optional. Number of rows per batch. Default 1000.
 *
 * @return void Nothing, so BB_Background_Updater removes the job; the next batch is a new job.
 */
function bb_clear_profile_completion_data_batch( $last_meta_id, $max_meta_id, $attempt = 1, $limit = 1000 ) {
	global $wpdb;

	$limit = max( 1, absint( $limit ) );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT umeta_id, user_id FROM {$wpdb->usermeta} WHERE meta_key = %s AND umeta_id > %d AND umeta_id <= %d ORDER BY umeta_id ASC LIMIT %d",
			bp_get_user_meta_key( 'bp_profile_completion_widgets' ),
			absint( $last_meta_id ),
			absint( $max_meta_id ),
			$limit
		)
	);

	if ( empty( $rows ) ) {
		// A failed read also returns no rows.
		if ( $wpdb->last_error && $attempt < 3 ) {
			bb_background_clear_profile_completion_data( $last_meta_id, $max_meta_id, $attempt + 1 );
		}
		return;
	}

	$meta_ids = array_map( 'intval', wp_list_pluck( $rows, 'umeta_id' ) );
	$user_ids = array_map( 'intval', wp_list_pluck( $rows, 'user_id' ) );

	// Also before the delete: if the job is stopped right after it, a new run no longer finds these members.
	bb_core_cache_delete_multiple( $user_ids, 'user_meta' );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$deleted = $wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->usermeta} WHERE umeta_id IN (" . implode( ',', array_fill( 0, count( $meta_ids ), '%d' ) ) . ')', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$meta_ids
		)
	);

	if ( false === $deleted && $attempt < 3 ) {
		bb_background_clear_profile_completion_data( $last_meta_id, $max_meta_id, $attempt + 1 );
		return;
	}

	bb_core_cache_delete_multiple( $user_ids, 'user_meta' );

	if ( count( $rows ) >= $limit ) {
		bb_background_clear_profile_completion_data( end( $meta_ids ), $max_meta_id );
	}
}

/**
 * Ask for the update of an active BuddyBoss Add-ons below the update target version.
 *
 * Called once from bp_version_updater() for db versions 23631 and 23671. It only records that
 * the update is due; bb_addons_bundle_render_notice() then shows an "Update BuddyBoss
 * Add-ons" button to users who can update plugins, and the update runs when one of
 * them clicks it (bb_media_ajax_update_addons()). Platform never downloads or
 * replaces a plugin on its own.
 *
 * @since BuddyBoss 3.7.0
 * @since BuddyBoss 3.8.3 Raises the admin notice instead of queuing an update that ran on the next admin page load, and stores its flag autoloaded.
 *
 * @return void
 */
function bb_queue_addons_bundle_update() {
	bb_addons_bundle_raise_notice_flag( 'bb_addons_bundle_update_queued' );

	// Left by the update runner of earlier versions.
	bp_delete_option( 'bb_addons_bundle_update_attempts' );
	delete_transient( 'bb_addons_bundle_update_retry_wait' );
}

/**
 * Queue the repair of suspended members whose content was left visible.
 *
 * From 2.7.30, suspending a member while the Forums component was inactive stopped after the
 * blog comment step, so the member's activity, activity comments, documents, photos and videos
 * stayed visible (PROD-11082). The background job hides that content for members who are
 * suspended now. It never shows content again.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @return void
 */
function bb_update_to_repair_suspended_member_content() {
	$is_already_run = get_transient( 'bb_update_to_repair_suspended_member_content' );
	if ( $is_already_run ) {
		return;
	}

	bb_background_repair_suspended_member_content();

	set_transient( 'bb_update_to_repair_suspended_member_content', true, HOUR_IN_SECONDS );
}

/**
 * Count the repair batch jobs of suspended members that are in the background queue.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @return int Number of queued repair batch jobs. 0 when the background updater is not loaded.
 */
function bb_repair_suspended_member_content_queued_jobs() {
	global $bb_background_updater, $wpdb;

	if ( empty( $bb_background_updater ) ) {
		return 0;
	}

	$table_name = $bb_background_updater::$table_name;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$total_bg = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT count(DISTINCT id) as total FROM {$table_name} WHERE `type` = %s AND `group` = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			'repair_suspended_member_content',
			'bb_repair_suspended_member_content'
		)
	);

	return ! empty( $total_bg->total ) ? (int) $total_bg->total : 0;
}

/**
 * Register the background job that repairs one batch of suspended members.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param int $last_suspend_id Optional. Highest suspend record ID already handled. Default 0.
 * @param int $pass            Optional. Number of the pass over the suspend records. Default 1.
 * @param int $started         Optional. Members whose suspend process was started in this pass
 *                             so far. Default 0.
 *
 * @return void
 */
function bb_background_repair_suspended_member_content( $last_suspend_id = 0, $pass = 1, $started = 0 ) {
	global $bb_background_updater;

	if ( empty( $bb_background_updater ) || ! bp_is_active( 'moderation' ) ) {
		return;
	}

	// Ensure that the background job count does not exceed 4.
	if ( bb_repair_suspended_member_content_queued_jobs() > 4 ) {
		return;
	}

	/*
	 * Priority 11, not 5 like the other update routines. A batch starts the suspend process
	 * of a few members, and those jobs are queued at the default priority 10. The queue runs
	 * the lowest priority number first, so with 11 the next batch waits until the jobs started
	 * by this batch, and the jobs they queue, are done. With 5 every batch would run first and
	 * the suspend process of all members would pile up in the queue at once.
	 */
	$bb_background_updater->data(
		array(
			'type'     => 'repair_suspended_member_content',
			'group'    => 'bb_repair_suspended_member_content',
			'priority' => 11,
			'callback' => 'bb_repair_suspended_member_content_batch',
			'args'     => array( absint( $last_suspend_id ), max( 1, absint( $pass ) ), absint( $started ) ),
		)
	);

	$bb_background_updater->save()->schedule_event();
}

/**
 * Hide the content of one batch of suspended members that was left visible.
 *
 * Reads the member suspend records in ID order and picks members who are suspended now and
 * still own content that is not marked as suspended. For each of them it starts the hiding
 * of the member's content again, the same background walk a new suspension runs, so the
 * content is hidden the same way. It does not fire the `bp_suspend_hide_user` action: the
 * member was suspended before, so its listeners already ran, and running them again would,
 * for example, take a member who organises a group out of it on an update.
 * A member whose suspend or unsuspend process is still running is skipped.
 *
 * A batch starts the suspend process of a few members only (5 by default) and registers the
 * next batch from the last record it handled, so the queue never holds the suspend process of
 * all members at once. When no record is left and this pass started at least one member, the
 * records are read again from the first one, because a suspend process that was cut off can
 * leave content visible. It stops after a pass that starts nothing, or after 3 passes.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param int $last_suspend_id Optional. Highest suspend record ID already handled. Default 0.
 * @param int $pass            Optional. Number of the pass over the suspend records. Default 1.
 * @param int $started         Optional. Members whose suspend process was started in this pass
 *                             by earlier batches. Default 0.
 *
 * @return void Nothing, so BB_Background_Updater removes the job; the next batch is a new job.
 */
function bb_repair_suspended_member_content_batch( $last_suspend_id = 0, $pass = 1, $started = 0 ) {
	global $wpdb, $moderation_suspend;

	if (
		! bp_is_active( 'moderation' ) ||
		! class_exists( 'BP_Suspend_Member' ) ||
		empty( $moderation_suspend['user'] ) ||
		! $moderation_suspend['user'] instanceof BP_Suspend_Member
	) {
		return;
	}

	$last_suspend_id = absint( $last_suspend_id );
	$pass            = max( 1, absint( $pass ) );
	$started         = absint( $started );
	$table_name      = buddypress()->moderation->table_name;

	/**
	 * Filters the number of members whose suspend process one repair batch may start.
	 *
	 * Each started member adds background jobs for all of their content, so a higher number
	 * makes the repair finish sooner and the background queue longer.
	 *
	 * @since BuddyBoss [BBVERSION]
	 *
	 * @param int $members_per_batch Number of members per batch. Default 5, at least 1.
	 */
	$members_per_batch = max( 1, (int) apply_filters( 'bb_repair_suspended_member_content_members_per_batch', 5 ) );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT id, item_id FROM {$table_name} WHERE item_type = %s AND user_suspended = 1 AND id > %d ORDER BY id ASC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			BP_Suspend_Member::$type,
			$last_suspend_id,
			50
		)
	);

	// No record is left in this pass. Read them again only when this pass started a member.
	if ( empty( $rows ) ) {
		if ( $started > 0 && $pass < 3 ) {
			bb_background_repair_suspended_member_content( 0, $pass + 1, 0 );
		}

		return;
	}

	$started_in_batch = 0;

	foreach ( $rows as $row ) {
		$last_suspend_id = (int) $row->id;
		$member_id       = (int) $row->item_id;

		// A suspend or unsuspend process is still running for this member.
		if ( bb_suspend_get_meta( $row->id, 'suspend' ) || bb_suspend_get_meta( $row->id, 'unsuspend' ) ) {
			continue;
		}

		if ( ! bb_moderation_suspended_member_has_visible_content( $member_id ) ) {
			continue;
		}

		// Only the hiding of the member's content, in the background: the listeners of a new suspension already ran.
		$moderation_suspend['user']->manage_hidden_member(
			$member_id,
			1,
			array(
				'action'           => 'suspended',
				'force_bg_process' => true,
			)
		);

		++$started_in_batch;

		// Enough members for one batch. The records after this one are read by the next batch.
		if ( $started_in_batch >= $members_per_batch ) {
			break;
		}
	}

	bb_background_repair_suspended_member_content( $last_suspend_id, $pass, $started + $started_in_batch );
}

/**
 * Check whether a suspended member still owns content that the suspension did not hide.
 *
 * Looks at the first page of each content type of the suspend process after the blog comment
 * step, the page the suspend process starts with. An item hidden for another reason, such as a
 * report, is not counted, because the suspend process leaves it as it is. Each type costs two
 * queries: the page of the member's items, and the suspend records of those items.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param int $member_id Member ID.
 *
 * @return bool True when at least one item is neither marked as suspended nor hidden.
 */
function bb_moderation_suspended_member_has_visible_content( $member_id ) {
	global $wpdb;

	$checks = array(
		'forums'   => array(
			'BP_Suspend_Forum'       => 'get_member_forum_ids',
			'BP_Suspend_Forum_Topic' => 'get_member_topic_ids',
			'BP_Suspend_Forum_Reply' => 'get_member_reply_ids',
		),
		'activity' => array(
			'BP_Suspend_Activity'         => 'get_member_activity_ids',
			'BP_Suspend_Activity_Comment' => 'get_member_activity_comment_ids',
		),
		'document' => array(
			'BP_Suspend_Folder'   => 'get_member_folder_ids',
			'BP_Suspend_Document' => 'get_member_document_ids',
		),
		'media'    => array(
			'BP_Suspend_Album' => 'get_member_album_ids',
			'BP_Suspend_Media' => 'get_member_media_ids',
		),
		'video'    => array(
			'BP_Suspend_Video' => 'get_member_video_ids',
		),
	);

	$table_name = buddypress()->moderation->table_name;

	foreach ( $checks as $component => $classes ) {
		if ( ! bp_is_active( $component ) ) {
			continue;
		}

		foreach ( $classes as $class => $method ) {
			if ( ! is_callable( array( $class, $method ) ) ) {
				continue;
			}

			// Without an action the page is not filtered item by item; one query below reads the suspend records of all its items.
			$item_ids = wp_parse_id_list( call_user_func( array( $class, $method ), (int) $member_id, '', 1 ) );
			if ( empty( $item_ids ) ) {
				continue;
			}

			// Items marked as suspended, or hidden for another reason, are not visible.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$hidden_ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT DISTINCT item_id FROM {$table_name} WHERE item_type = %s AND item_id IN ( " . implode( ',', $item_ids ) . ' ) AND ( user_suspended = 1 OR hide_sitewide = 1 OR hide_parent = 1 )', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
					$class::$type
				)
			);

			if ( array_diff( $item_ids, wp_parse_id_list( $hidden_ids ) ) ) {
				return true;
			}
		}
	}

	return false;
}

/**
 * Add the index on `parent` to the document folder table.
 *
 * Sub-folder lookups (search inside a folder, move, delete) query the table by parent, one
 * level at a time. New installs create the index with the table; existing sites get it here.
 * Does nothing when the table does not exist (Documents never turned on) or already has an
 * index that starts with parent. When another index is already called `parent`, the new one
 * is called `bb_folder_parent`.
 *
 * Adding the index waits for a metadata lock on the table, and while it waits every new read
 * and write of the folder table queues behind it. A slow folder query that is still running
 * would hold Documents up for the whole wait, so the ALTER waits at most 10 seconds
 * (`lock_wait_timeout` for this connection only, put back afterwards). Once the lock is held,
 * InnoDB builds the index online, so the table stays readable and writable while the index is
 * built.
 *
 * A failed ALTER prints no database error. The time of the next try is stored in the
 * `bb_document_folder_parent_index_pending` option and bb_maybe_retry_document_folder_parent_index()
 * runs it in an admin page request. When the table was busy (lock wait timeout or deadlock), the
 * next try is an hour later, then two, four and so on up to once a day. Any other failure (no ALTER
 * privilege, for example) is unlikely to pass soon, so it is tried again once a day. While a try is
 * pending, component installs (component saves, Settings 2.0 feature toggles) do not run the ALTER.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @return void
 */
function bb_update_to_document_folder_parent_index() {
	global $wpdb;

	$table = bp_core_get_table_prefix() . 'bp_document_folder';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
		bp_delete_option( 'bb_document_folder_parent_index_pending' );
		return;
	}

	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Table name from the BuddyBoss table prefix.
	$indexes    = (array) $wpdb->get_results( "SHOW INDEX FROM `{$table}`" );
	$index_name = 'parent';
	foreach ( $indexes as $index ) {
		if ( 'parent' === $index->Column_name && 1 === (int) $index->Seq_in_index ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			bp_delete_option( 'bb_document_folder_parent_index_pending' );
			return;
		}

		// An index on another column already has the name.
		if ( 'parent' === $index->Key_name ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$index_name = 'bb_folder_parent';
		}
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$lock_wait_timeout = $wpdb->get_var( 'SELECT @@SESSION.lock_wait_timeout' );
	if ( is_numeric( $lock_wait_timeout ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( 'SET SESSION lock_wait_timeout = 10' );
	}

	// The failure is handled below; a database error page or notice would only reach the admin's screen or an AJAX response.
	$suppress = $wpdb->suppress_errors( true );

	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Table name from the BuddyBoss table prefix; index name is a fixed string.
	$added = $wpdb->query( "ALTER TABLE `{$table}` ADD INDEX `{$index_name}` (parent)" );
	$error = $wpdb->last_error;
	$errno = ( false === $added && $wpdb->dbh instanceof mysqli ) ? mysqli_errno( $wpdb->dbh ) : 0; // phpcs:ignore WordPress.DB.RestrictedFunctions.mysql_mysqli_errno -- wpdb keeps only the message; the error number tells a busy table from a lasting failure.

	$wpdb->suppress_errors( $suppress );

	if ( is_numeric( $lock_wait_timeout ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( 'SET SESSION lock_wait_timeout = %d', (int) $lock_wait_timeout ) );
	}

	if ( false !== $added ) {
		bp_delete_option( 'bb_document_folder_parent_index_pending' );
		return;
	}

	// Always logged: without BB_DEBUG_LOG a failure would leave no trace. At most once per stored try,
	// as component installs skip the step while a try is pending.
	bb_error_log( sprintf( 'BuddyBoss: could not add the parent index to %1$s: %2$s', $table, $error ), true );

	$pending  = bp_get_option( 'bb_document_folder_parent_index_pending' );
	$attempts = ( is_array( $pending ) && isset( $pending['attempts'] ) ? (int) $pending['attempts'] : 0 ) + 1;

	// 1205 lock wait timeout, 1213 deadlock: the table was busy, a try soon can work.
	$busy = in_array( (int) $errno, array( 1205, 1213 ), true ) || ( ! $errno && false !== stripos( $error, 'lock wait timeout' ) );
	if ( $busy ) {
		// One hour after the first failure, doubling after each one, at most a day.
		$wait = min( DAY_IN_SECONDS, HOUR_IN_SECONDS * pow( 2, min( $attempts - 1, 5 ) ) );
	} else {
		// A missing privilege or a similar lasting failure: once a day, until a site admin fixes it.
		$wait = DAY_IN_SECONDS;
	}

	bp_update_option(
		'bb_document_folder_parent_index_pending',
		array(
			'attempts' => $attempts,
			'next'     => time() + $wait,
		)
	);
}

/**
 * Try again to add the index on the document folder table's parent column.
 *
 * Runs on `bp_admin_init` after bp_setup_updater(), when bb_update_to_document_folder_parent_index()
 * could not add the index (the table was busy, or a lasting failure such as a missing privilege)
 * and the time it stored for the next try has passed. Only in an admin page request (not admin-ajax or Heartbeat) by a user who may run DB
 * updates. The time of the next try is stored on the root site, so on a multisite network one
 * request tries at most once, whichever site it is for.
 *
 * To try at once, run `wp eval 'bb_update_to_document_folder_parent_index();'`.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @return void
 */
function bb_maybe_retry_document_folder_parent_index() {
	$pending = bp_get_option( 'bb_document_folder_parent_index_pending' );
	if ( empty( $pending ) || wp_doing_ajax() || ! bb_can_run_db_update_in_request() ) {
		return;
	}

	if ( is_array( $pending ) && isset( $pending['next'] ) && (int) $pending['next'] > time() ) {
		return;
	}

	bb_update_to_document_folder_parent_index();
}

/**
 * Add the index on the document folder table's parent column once the table is created.
 *
 * The upgrade step skips a site that has no folder table yet. When Documents is turned on later,
 * or the Add-ons plugin is activated, an Add-ons version older than the index creates the table
 * without it. This runs the step after those installs, so the new table gets the index too. It
 * costs two quick queries when the index is already there. While a retry of a failed ALTER is
 * pending, it leaves the retry to bb_maybe_retry_document_folder_parent_index().
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param array|string $arg Components being installed (`bp_core_install`) or the activated
 *                          plugin's basename (`activated_plugin`).
 *
 * @return void
 */
function bb_maybe_add_document_folder_parent_index_after_install( $arg = array() ) {
	if ( is_array( $arg ) ) {
		if ( empty( $arg['document'] ) && empty( $arg['media'] ) ) {
			return;
		}
	} else {
		// Match the Add-ons plugin by its main file, wherever its folder is (renamed or a release zip
		// with a version suffix), and by the file it defines once loaded.
		$plugin    = wp_normalize_path( (string) $arg );
		$is_addons = 'buddyboss-addons.php' === basename( $plugin );
		if ( ! $is_addons && defined( 'BB_ADDONS_PLUGIN_FILE' ) ) {
			$is_addons = plugin_basename( BB_ADDONS_PLUGIN_FILE ) === $plugin;
		}
		if ( ! $is_addons ) {
			return;
		}
	}

	// bp_version_updater() runs the schema install too; its own upgrade step adds the index, so the
	// request does not wait for the table's lock twice.
	if ( (int) bp_get_db_version_raw() < (int) bp_get_db_version() ) {
		return;
	}

	// An earlier try failed: bb_maybe_retry_document_folder_parent_index() tries again at the stored
	// time, in an admin page request. A component save or feature toggle (admin-ajax) does not wait
	// for the table's lock or log the failure again in the meantime.
	if ( bp_get_option( 'bb_document_folder_parent_index_pending' ) ) {
		return;
	}

	bb_update_to_document_folder_parent_index();
}
