<?php
/**
 * Groups: Single group "Group Messages" screen handler
 *
 * @package BuddyBoss\Groups\Screens
 * @since BuddyBoss 1.2.9
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Handle the display of a group's Group Messages page.
 *
 * @since BuddyBoss 1.2.9
 */
function bboss_groups_screen_group_messages() {

	if ( ! bboss_is_single_item() || ! bboss_disable_group_messages() || ! bboss_is_current_action( 'messages' ) ) {
		return false;
	}

	if ( false === bboss_get_group_current_messages_tab() && 'messages' === bboss_current_action() ) {
		bboss_core_redirect( bboss_get_group_permalink( bboss_groups_get_current_group() ) . 'messages/public-message/' );
	}

	add_action( 'bp_template_content', 'bp_groups_public_message_screen_content' );

	/**
	 * Fires after the sending of a group message inside the group's Group Message page.
	 *
	 * @since BuddyBoss 1.2.9
	 *
	 * @param int $id ID of the group whose members are being displayed.
	 */
	do_action( 'bboss_groups_screen_group_messages' );
	// @bbwt-com-start legacy-hook-names
	do_action( 'groups_screen_group_messages' );
	// @bbwt-com-end legacy-hook-names

	/**
	 * Filters the template to load for a single group's message page.
	 *
	 * @since BuddyBoss 1.2.9
	 *
	 * @param string $value Path to a single group's template to load.
	 */
	$bb_filtered_value = apply_filters( 'bboss_groups_template_group_messages', 'groups/single/home' );
	// @bbwt-com-start legacy-hook-names
	$bb_filtered_value = apply_filters( 'groups_template_group_messages', $bb_filtered_value );
	// @bbwt-com-end legacy-hook-names
	bboss_core_load_template( $bb_filtered_value );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_screen_group_messages' ) && ! function_exists( 'groups_screen_group_messages' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_screen_group_messages()}.
	 *
	 * @deprecated Use bboss_groups_screen_group_messages() instead.
	 */
	function groups_screen_group_messages() {
		return bboss_groups_screen_group_messages();
	}
}
// @bbwt-com-end compat-layer


/**
 * Load the template of the group public message.
 */
function bboss_groups_public_message_screen_content() {
	bboss_get_template_part( 'groups/single/messages' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_public_message_screen_content' ) && ! function_exists( 'bp_groups_public_message_screen_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_public_message_screen_content()}.
	 *
	 * @deprecated Use bboss_groups_public_message_screen_content() instead.
	 */
	function bp_groups_public_message_screen_content() {
		return bboss_groups_public_message_screen_content();
	}
}
// @bbwt-com-end compat-layer

