<?php
/**
 * Deprecated functions.
 *
 * @deprecated BuddyPress 2.7.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Get the DB schema to use for BuddyPress components.
 *
 * @since BuddyPress 1.1.0
 * @deprecated BuddyPress 2.7.0
 *
 * @return string The default database character-set, if set.
 */
function bp_core_set_charset() {
	global $wpdb;

	// @bbwt-com-start legacy-fallbacks
	// Old callers ran dbDelta() straight after this function without loading its file themselves.
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	// @bbwt-com-end legacy-fallbacks

	_deprecated_function( __FUNCTION__, '2.7', 'wpdb::get_charset_collate()' );

	return ! empty( $wpdb->charset ) ? "DEFAULT CHARACTER SET {$wpdb->charset}" : '';
}
