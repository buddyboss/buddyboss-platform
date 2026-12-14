<?php
/**
 * Messages: Bulk-manage star action handler
 *
 * @package BuddyBoss\Message\Actions
 * @since BuddyPress 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Bulk manage handler to set the star status for multiple messages.
 *
 * @since BuddyPress 2.3.0
 */
function bboss_messages_star_bulk_manage_handler() {
	if ( empty( $_POST['messages_bulk_nonce'] ) ) {
		return;
	}

	// Check the nonce.
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['messages_bulk_nonce'] ) ), 'messages_bulk_nonce' ) ) {
		return;
	}

	// Check capability.
	if ( ! is_user_logged_in() || ! bboss_core_can_edit_settings() ) {
		return;
	}

	$action  = ! empty( $_POST['messages_bulk_action'] ) ? sanitize_text_field( wp_unslash( $_POST['messages_bulk_action'] ) ) : '';
	$threads = ! empty( $_POST['message_ids'] ) ? wp_parse_id_list( wp_unslash( $_POST['message_ids'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- ids; run through wp_parse_id_list() on the next line.
	$threads = wp_parse_id_list( $threads );

	// Bail if action doesn't match our star actions or no IDs.
	if ( false === in_array( $action, array( 'star', 'unstar' ), true ) || empty( $threads ) ) {
		return;
	}

	// It's star time!
	switch ( $action ) {
		case 'star':
			$count = count( $threads );

			// If we're starring a thread, we only star the first message in the thread.
			foreach ( $threads as $thread ) {
				$thread = new BBoss_Messages_Thread( $thread );
				$mids   = wp_list_pluck( $thread->messages, 'id' );

				bboss_messages_star_set_action(
					array(
						'action'     => 'star',
						'message_id' => $mids[0],
					)
				);
			}

			/* translators: %s: number of messages starred. */
			bboss_core_add_message( sprintf( _n( '%s message was successfully starred', '%s messages were successfully starred', $count, 'buddyboss' ), $count ) );
			break;

		case 'unstar':
			$count = count( $threads );

			foreach ( $threads as $thread ) {
				bboss_messages_star_set_action(
					array(
						'action'    => 'unstar',
						'thread_id' => $thread,
						'bulk'      => true,
					)
				);
			}

			/* translators: %s: number of messages unstarred. */
			bboss_core_add_message( sprintf( _n( '%s message was successfully unstarred', '%s messages were successfully unstarred', $count, 'buddyboss' ), $count ) );
			break;
	}

	// Redirect back to message box.
	bboss_core_redirect( bboss_displayed_user_domain() . bboss_get_messages_slug() . '/' . bboss_current_action() . '/' );
	die();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_messages_star_bulk_manage_handler' ) && ! function_exists( 'bp_messages_star_bulk_manage_handler' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_messages_star_bulk_manage_handler()}.
	 *
	 * @deprecated Use bboss_messages_star_bulk_manage_handler() instead.
	 */
	function bp_messages_star_bulk_manage_handler() {
		return bboss_messages_star_bulk_manage_handler();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_actions', 'bp_messages_star_bulk_manage_handler', 5 );
