<?php
/**
 * Groups: Single group "Photos" screen handler
 *
 * @package BuddyBoss\Groups\Screens
 * @since BuddyBoss 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Handle the loading of a single group's photos.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_groups_screen_group_media() {

	if ( ! bboss_is_single_item() ) {
		return false;
	}

	/**
	 * Fires before the loading of a single group's photos page.
	 *
	 * @since BuddyBoss 1.0.0
	 */
	do_action( 'groups_screen_group_media' );

	/**
	 * Filters the template to load for a single group's photos page.
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param string $value Path to a single group's template to load.
	 */
	bboss_core_load_template( apply_filters( 'groups_screen_group_media', 'groups/single/home' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_screen_group_media' ) && ! function_exists( 'groups_screen_group_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_screen_group_media()}.
	 *
	 * @deprecated Use bboss_groups_screen_group_media() instead.
	 */
	function groups_screen_group_media() {
		return bboss_groups_screen_group_media();
	}
}
// @bbwt-com-end compat-layer

