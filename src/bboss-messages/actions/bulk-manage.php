<?php
/**
 * Messages: Bulk-manage action handler
 *
 * @package BuddyBoss\Message\Actions
 * @since BuddyPress 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Handle bulk management (mark as read/unread, delete) of message threads.
 *
 * @since BuddyPress 2.2.0
 *
 * @return bool Returns false on failure. Otherwise redirects back to the
 *              message box URL.
 */
function bboss_messages_action_bulk_manage() {

	if ( ! bboss_is_messages_component() || bboss_is_current_action( 'notices' ) || ! bboss_is_action_variable( 'bulk-manage', 0 ) ) {
		return false;
	}

	$action   = ! empty( $_POST['messages_bulk_action'] ) ? sanitize_text_field( wp_unslash( $_POST['messages_bulk_action'] ) ) : '';
	$nonce    = ! empty( $_POST['messages_bulk_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['messages_bulk_nonce'] ) ) : '';
	$messages = ! empty( $_POST['message_ids'] ) ? wp_parse_id_list( wp_unslash( $_POST['message_ids'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- nonce checked below with wp_verify_nonce() before anything is changed; ids are run through wp_parse_id_list() below.

	$messages = wp_parse_id_list( $messages );

	// Bail if no action or no IDs.
	if ( ( ! in_array( $action, array( 'delete', 'read', 'unread' ) ) ) || empty( $messages ) || empty( $nonce ) ) {
		bboss_core_redirect( bboss_displayed_user_domain() . bboss_get_messages_slug() . '/' . bboss_current_action() . '/' );
	}

	// Check the nonce.
	if ( ! wp_verify_nonce( $nonce, 'messages_bulk_nonce' ) ) {
		return false;
	}

	// Make sure the user has access to all notifications before managing them.
	foreach ( $messages as $message ) {
		if ( ! bboss_messages_check_thread_access( $message ) && ! bboss_current_user_can( 'bp_moderate' ) ) {
			bboss_core_add_message( __( 'There was a problem managing your messages.', 'buddyboss' ), 'error' );
			bboss_core_redirect( bboss_displayed_user_domain() . bboss_get_messages_slug() . '/' . bboss_current_action() . '/' );
		}
	}

	// Delete, mark as read or unread depending on the user 'action'.
	switch ( $action ) {
		case 'delete':
			foreach ( $messages as $message ) {
				bboss_messages_delete_thread( $message );
			}
			bboss_core_add_message( __( 'Messages deleted.', 'buddyboss' ) );
			break;

		case 'read':
			foreach ( $messages as $message ) {
				bboss_messages_mark_thread_read( $message );
			}
			bboss_core_add_message( __( 'Messages marked as read', 'buddyboss' ) );
			break;

		case 'unread':
			foreach ( $messages as $message ) {
				bboss_messages_mark_thread_unread( $message );
			}
			bboss_core_add_message( __( 'Messages marked as unread.', 'buddyboss' ) );
			break;
	}

	// Redirect back to message box.
	bboss_core_redirect( bboss_displayed_user_domain() . bboss_get_messages_slug() . '/' . bboss_current_action() . '/' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_messages_action_bulk_manage' ) && ! function_exists( 'bp_messages_action_bulk_manage' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_messages_action_bulk_manage()}.
	 *
	 * @deprecated Use bboss_messages_action_bulk_manage() instead.
	 */
	function bp_messages_action_bulk_manage() {
		return bboss_messages_action_bulk_manage();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_actions', 'bp_messages_action_bulk_manage' );
