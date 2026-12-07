<?php
/**
 * Messages: Bulk-delete action handler
 *
 * @package BuddyBoss\Message\Actions
 * @since BuddyPress 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Process a request to bulk delete messages.
 *
 * @return bool False on failure.
 */
function messages_action_bulk_delete() {

	if ( ! bp_is_messages_component() || ! bp_is_action_variable( 'bulk-delete', 0 ) ) {
		return false;
	}

	$thread_ids = isset( $_POST['thread_ids'] ) ? map_deep( wp_unslash( $_POST['thread_ids'] ), 'sanitize_text_field' ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked below with check_admin_referer() before anything is deleted.

	if ( ! $thread_ids || ! messages_check_thread_access( $thread_ids ) ) {
		bp_core_redirect( trailingslashit( bp_displayed_user_domain() . bp_get_messages_slug() . '/' . bp_current_action() ) );
	} else {
		if ( ! check_admin_referer( 'messages_delete_thread' ) ) {
			return false;
		}

		if ( ! messages_delete_thread( $thread_ids ) ) {
			bp_core_add_message( __( 'There was an error deleting messages.', 'buddyboss' ), 'error' );
		} else {
			bp_core_add_message( __( 'Messages deleted.', 'buddyboss' ) );
		}

		bp_core_redirect( trailingslashit( bp_displayed_user_domain() . bp_get_messages_slug() . '/' . bp_current_action() ) );
	}
}
add_action( 'bp_actions', 'messages_action_bulk_delete' );
