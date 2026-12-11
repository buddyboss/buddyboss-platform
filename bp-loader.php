<?php
/**
 * Plugin Name: BuddyBoss – Community, Social Network, Groups, Forums & Private Messaging
 * Description: Build your online community with member profiles, activity feeds, groups, forums and private messaging in one social network plugin.
 * Author:      BuddyBoss
 * Author URI:  https://buddyboss.com/
 * Version:     3.8.3
 * Requires at least: 6.3
 * Requires PHP: 7.4
 * Text Domain: buddyboss-community-social-network-groups-forums
 * Domain Path: /src/languages
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * BuddyBoss Community began as a fork of BuddyPress (https://buddypress.org/) and
 * bbPress (https://bbpress.org/) and still contains code from both, released under
 * the GPL. Copyright for that code remains with its original authors.
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

// Skip the Composer autoloader below PHP 7.4: src/bp-loader.php shows the
// unsupported-PHP notice and stops before anything needs it (BP_REQUIRED_PHP_VERSION).
if ( version_compare( phpversion(), '7.4.0', '>=' ) && file_exists( dirname( __FILE__ ) . '/vendor/autoload.php' ) ) {
	require dirname( __FILE__ ) . '/vendor/autoload.php';
}

// Assume you want to load from build.
$bp_loader = dirname( __FILE__ ) . '/src/bp-loader.php';
$subdir    = 'src';

if ( ! defined( 'BBOSS_SOURCE_SUBDIRECTORY' ) ) {
	// Set source subdirectory.
	define( 'BBOSS_SOURCE_SUBDIRECTORY', $subdir );
}

// Define overrides - only applicable to those running trunk.
if ( ! defined( 'BBOSS_PLUGIN_DIR' ) ) {
	define( 'BBOSS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'BBOSS_PLUGIN_URL' ) ) {
	// Be nice to symlinked directories.
	define( 'BBOSS_PLUGIN_URL', plugins_url( trailingslashit( basename( constant( 'BBOSS_PLUGIN_DIR' ) ) ) ) );
}

// Include BuddyBoss Community.
include( $bp_loader );

// Unset the loader, since it's loaded in global scope.
unset( $bp_loader );
