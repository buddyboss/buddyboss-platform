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
function bboss_messages_action_bulk_delete() {

	if ( ! bboss_is_messages_component() || ! bboss_is_action_variable( 'bulk-delete', 0 ) ) {
		return false;
	}

	$thread_ids = isset( $_POST['thread_ids'] ) ? map_deep( wp_unslash( $_POST['thread_ids'] ), 'sanitize_text_field' ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked below with check_admin_referer() before anything is deleted.

	if ( ! $thread_ids || ! bboss_messages_check_thread_access( $thread_ids ) ) {
		bboss_core_redirect( trailingslashit( bboss_displayed_user_domain() . bboss_get_messages_slug() . '/' . bboss_current_action() ) );
	} else {
		if ( ! check_admin_referer( 'messages_delete_thread' ) ) {
			return false;
		}

		if ( ! bboss_messages_delete_thread( $thread_ids ) ) {
			bboss_core_add_message( __( 'There was an error deleting messages.', 'buddyboss' ), 'error' );
		} else {
			bboss_core_add_message( __( 'Messages deleted.', 'buddyboss' ) );
		}

		bboss_core_redirect( trailingslashit( bboss_displayed_user_domain() . bboss_get_messages_slug() . '/' . bboss_current_action() ) );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_messages_action_bulk_delete' ) && ! function_exists( 'messages_action_bulk_delete' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_messages_action_bulk_delete()}.
	 *
	 * @deprecated Use bboss_messages_action_bulk_delete() instead.
	 */
	function messages_action_bulk_delete() {
		return bboss_messages_action_bulk_delete();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_actions', 'messages_action_bulk_delete' );
