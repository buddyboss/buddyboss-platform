<?php
/**
 * Groups: Single group "Subgroups" screen handler
 *
 * @package BuddyBoss\Groups\Screens
 * @since BuddyBoss 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Handle the loading of a single group's subgroups.
 *
 * @since BuddyBoss 1.0.0
 */
function groups_screen_group_subgroups() {

	if ( ! bp_is_single_item() ) {
		return false;
	}

	/**
	 * Fires before the loading of a single group's subgroups page.
	 *
	 * @since BuddyBoss 1.0.0
	 */
	do_action( 'bboss_groups_screen_group_subgroups' );
	// @bbwt-com-start legacy-hook-names
	do_action( 'groups_screen_group_subgroups' );
	// @bbwt-com-end legacy-hook-names

	/**
	 * Filters the template to load for a single group's subgroups page.
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param string $value Path to a single group's template to load.
	 */
	$bb_filtered_value = apply_filters( 'bboss_groups_screen_group_subgroups', 'groups/single/home' );
	// @bbwt-com-start legacy-hook-names
	$bb_filtered_value = apply_filters( 'groups_screen_group_subgroups', $bb_filtered_value );
	// @bbwt-com-end legacy-hook-names
	bp_core_load_template( $bb_filtered_value );

}
