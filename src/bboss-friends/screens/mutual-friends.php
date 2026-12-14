<?php
/**
 * Connections: User's "Connections" screen handler
 *
 * @package BuddyBoss\Connections\Screens
 * @since BuddyBoss 1.0.0
 */

 // Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Catch and process the Mutual Connections page.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_friends_screen_mutual_friends() {

	/**
	 * Fires before the loading of template for the Mutual Connections page.
	 *
	 * @since BuddyBoss 1.0.0
	 */
	do_action( 'bboss_friends_screen_mutual_friends' );
	// @bbwt-com-start legacy-hook-names
	do_action( 'friends_screen_mutual_friends' );
	// @bbwt-com-end legacy-hook-names

	/**
	 * Filters the template used to display the Mutual Connections page.
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param string $template Path to the mutual connections template to load.
	 */
	$bb_filtered_value = apply_filters( 'bboss_friends_template_mutual_friends', 'members/single/home' );
	// @bbwt-com-start legacy-hook-names
	$bb_filtered_value = apply_filters( 'friends_template_mutual_friends', $bb_filtered_value );
	// @bbwt-com-end legacy-hook-names
	bboss_core_load_template( $bb_filtered_value );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_friends_screen_mutual_friends' ) && ! function_exists( 'friends_screen_mutual_friends' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_friends_screen_mutual_friends()}.
	 *
	 * @deprecated Use bboss_friends_screen_mutual_friends() instead.
	 */
	function friends_screen_mutual_friends() {
		return bboss_friends_screen_mutual_friends();
	}
}
// @bbwt-com-end compat-layer

