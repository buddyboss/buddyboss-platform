<?php
/**
 * Messages: View action handler
 *
 * @package BuddyBoss\Message\Actions
 * @since BuddyBoss 2.1.4
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Process a request to view a single message archived thread.
 */
function bboss_messages_action_archived() {

	// Bail if not viewing a single conversation.
	if ( ! bboss_is_messages_component() || ! bboss_is_current_action( 'archived' ) ) {
		return false;
	}

	if ( ! is_user_logged_in() ) {
		bboss_core_no_access();
		return;
	}

	// check if user has archived threads or not, if yes then redirect to latest archived thread.
	if ( bboss_has_message_threads( bboss_ajax_querystring( 'messages' ) . '&thread_type=archived' ) ) {
		$thread_id = 0;
		while ( bboss_message_threads() ) :
			bboss_message_thread();
			$thread_id = bboss_get_message_thread_id();
			break;
		endwhile;

		if ( $thread_id ) {
			wp_safe_redirect( bboss_get_message_archived_thread_view_link( $thread_id ) );
			exit;
		}
	}

	/**
	 * Fires after processing a view request for a single message archived thread.
	 *
	 * @since BuddyBoss 2.1.4
	 */
	do_action( 'bboss_messages_action_archived' );
	// @bbwt-com-start legacy-hook-names
	do_action( 'messages_action_archived' );
	// @bbwt-com-end legacy-hook-names

	/**
	 * Filters the template to load for the Messages view screen.
	 *
	 * @since BuddyBoss 2.1.4
	 *
	 * @param string $template Path to the messages template to load.
	 */
	$bb_filtered_value = apply_filters( 'bboss_messages_template_archived', 'members/single/home' );
	// @bbwt-com-start legacy-hook-names
	$bb_filtered_value = apply_filters( 'messages_template_archived', $bb_filtered_value );
	// @bbwt-com-end legacy-hook-names
	bboss_core_load_template( $bb_filtered_value );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_messages_action_archived' ) && ! function_exists( 'messages_action_archived' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_messages_action_archived()}.
	 *
	 * @deprecated Use bboss_messages_action_archived() instead.
	 */
	function messages_action_archived() {
		return bboss_messages_action_archived();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_actions', 'messages_action_archived' );
