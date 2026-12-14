<?php
/**
 * Groups: Single group "Members > Leaders" screen handler
 *
 * @package BuddyBoss\Groups\Screens
 * @since BuddyBoss 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Handle the display of a group's members/leaders page.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_groups_screen_group_members_leaders() {

	if ( 'leaders' != bboss_get_group_current_members_tab() ) {
		return false;
	}

	$bp = bboss();

	/**
	 * Fires before the loading of the group members/leaders page template.
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param int $id ID of the group that is being displayed.
	 */
	do_action( 'bboss_groups_screen_group_members_leaders', $bp->groups->current_group->id );
	// @bbwt-com-start legacy-hook-names
	do_action( 'groups_screen_group_members_leaders', $bp->groups->current_group->id );
	// @bbwt-com-end legacy-hook-names

	/**
	 * Filters the template to load for a group's members/leaders page.
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param string $value Path to a group's members/leaders template.
	 */
	bboss_core_load_template( apply_filters( 'groups_template_group_members', 'groups/single/home' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_screen_group_members_leaders' ) && ! function_exists( 'groups_screen_group_members_leaders' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_screen_group_members_leaders()}.
	 *
	 * @deprecated Use bboss_groups_screen_group_members_leaders() instead.
	 */
	function groups_screen_group_members_leaders() {
		return bboss_groups_screen_group_members_leaders();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_screens', 'groups_screen_group_members_leaders' );
