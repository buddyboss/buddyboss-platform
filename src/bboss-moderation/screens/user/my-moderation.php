<?php
/**
 * Moderation: User's "Moderation" screen handler
 *
 * @since   BuddyBoss 1.5.6
 * @package BuddyBoss\Moderation\Screens
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Handle the loading of the My Groups page.
 *
 * @since BuddyBoss 1.5.6
 */
function bboss_moderation_screen() {

	/**
	 * Fires before the loading of the My Groups page.
	 *
	 * @since BuddyBoss 1.5.6
	 */
	do_action( 'bp_moderation_screen' );

	/**
	 * Filters the template to load for the My Groups page.
	 *
	 * @since BuddyBoss 1.5.6
	 *
	 * @param string $value Path to the My Groups page template to load.
	 */
	$bb_filtered_value = apply_filters( 'bboss_moderation_template_content', 'members/single/home' );
	bboss_core_load_template( $bb_filtered_value );
}
