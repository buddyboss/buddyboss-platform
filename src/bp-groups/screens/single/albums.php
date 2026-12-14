<?php
/**
 * Groups: Single group "Albums" screen handler
 *
 * @package BuddyBoss\Groups\Screens
 * @since BuddyPress 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Handle the loading of a single group's albums.
 *
 * @since BuddyPress 2.4.0
 */
function groups_screen_group_albums() {

	if ( ! bp_is_single_item() ) {
		return false;
	}

	/**
	 * Fires before the loading of a single group's activity page.
	 *
	 * @since BuddyPress 2.4.0
	 */
	do_action( 'bboss_groups_screen_group_albums' );
	// @bbwt-com-start legacy-hook-names
	do_action( 'groups_screen_group_albums' );
	// @bbwt-com-end legacy-hook-names

	/**
	 * Filters the template to load for a single group's activity page.
	 *
	 * @since BuddyPress 2.4.0
	 *
	 * @param string $value Path to a single group's template to load.
	 */
	$bb_filtered_value = apply_filters( 'bboss_groups_screen_group_albums', 'groups/single/home' );
	// @bbwt-com-start legacy-hook-names
	$bb_filtered_value = apply_filters( 'groups_screen_group_albums', $bb_filtered_value );
	// @bbwt-com-end legacy-hook-names
	bp_core_load_template( $bb_filtered_value );
}
