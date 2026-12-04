<?php
/**
 * Makes this edition of BuddyBoss Platform take precedence over another copy.
 *
 * Two copies of Platform cannot run in one request: they declare the same functions
 * and classes. This edition carries licensing and add-on compatibility, so when it
 * finds another copy already running it deactivates that copy and stays out for the
 * rest of the request. From the next request on, this edition runs alone.
 *
 * The loader reads this file before it declares anything, so this file must not
 * declare a function, a class or a constant.
 *
 * @package BuddyBoss\Core
 * @since BuddyBoss [BBVERSION]
 *
 * @return bool True when this copy must not load in the current request.
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

return ( static function () {
	// This edition is already running in this request.
	if ( defined( 'BBOSS_PLATFORM_LOADED_FROM' ) ) {
		return true;
	}

	// No other copy of Platform has loaded.
	if ( ! function_exists( 'bboss_core_active_plugin_is' ) ) {
		return false;
	}

	// Another copy loaded first. Find its plugin entry among the files of this request.
	$loaded = array();
	foreach ( get_included_files() as $file ) {
		if ( 'bp-loader.php' === basename( $file ) ) {
			$loaded[ wp_normalize_path( $file ) ] = true;
		}
	}

	$network = is_multisite() ? array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) : array();
	$active  = array_merge( $network, (array) get_option( 'active_plugins', array() ) );
	$other   = array();

	$this_file = wp_normalize_path( __FILE__ );
	$this_real = wp_normalize_path( (string) realpath( __FILE__ ) );
	foreach ( $active as $plugin ) {
		if ( ! is_string( $plugin ) || 'bp-loader.php' !== basename( $plugin ) ) {
			continue;
		}
		if ( ! isset( $loaded[ wp_normalize_path( WP_PLUGIN_DIR . '/' . $plugin ) ] ) ) {
			continue;
		}

		// Never this copy itself: its own loader is among the included files too.
		$folder = trailingslashit( wp_normalize_path( WP_PLUGIN_DIR . '/' . dirname( $plugin ) ) );
		$real   = realpath( $folder );
		if ( 0 === strpos( $this_file, $folder ) || ( false !== $real && 0 === strpos( $this_real, trailingslashit( wp_normalize_path( $real ) ) ) ) ) {
			continue;
		}
		if ( bboss_core_active_plugin_is( $plugin, 'BuddyPress' ) ) {
			continue;
		}
		$other[] = $plugin;
	}

	if ( ! empty( $other ) ) {
		if ( ! function_exists( 'deactivate_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		// Record, once, the date this site switched from the WordPress.org edition. Telemetry
		// reports it as `bb_wporg_origin`, so a site that moved to this edition can be counted.
		foreach ( $other as $plugin ) {
			if ( 'buddyboss-community-social-network-groups-forums-messaging' === dirname( $plugin ) ) {
				if ( '' === (string) get_site_option( 'bb_wporg_origin', '' ) ) {
					update_site_option( 'bb_wporg_origin', gmdate( 'Y-m-d' ) );
				}
				break;
			}
		}

		// Silent: Platform itself stays active, so its deactivation routine must not run.
		deactivate_plugins( array_unique( $other ), true );
	}

	return true;
} )();
