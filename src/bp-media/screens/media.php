<?php
/**
 * Media: User's "Media" screen handler
 *
 * @package BuddyBoss\Media\Screens
 * @since BuddyBoss 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Load the Media screen.
 *
 * @since BuddyPress 1.0.0
 */
function media_screen() {

	if ( bp_action_variables() ) {
		bp_do_404();
		return;
	}

	/**
	 * Fires right before the loading of the Media screen template file.
	 *
	 * @since BuddyBoss 1.0.0
	 */
	do_action( 'bboss_media_screen' );
	// @bbwt-com-start legacy-hook-names
	do_action( 'media_screen' );
	// @bbwt-com-end legacy-hook-names

	/**
	 * Filters the template to load for the Media screen.
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param string $template Path to the media template to load.
	 */
	$bb_filtered_value = apply_filters( 'bboss_media_template', 'members/single/home' );
	// @bbwt-com-start legacy-hook-names
	$bb_filtered_value = apply_filters( 'media_template', $bb_filtered_value );
	// @bbwt-com-end legacy-hook-names
	bp_core_load_template( $bb_filtered_value );
}
