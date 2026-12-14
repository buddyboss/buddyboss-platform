<?php
/**
 * Messages: Compose action handler
 *
 * @package BuddyBoss\Message\Actions
 * @since BuddyPress 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Handle creating of private messages or sitewide notices
 *
 * @since BuddyPress 2.4.0 This function was split from messages_screen_compose(). See #6505.
 *
 * @return boolean
 */
function bp_messages_action_create_message() {

	// Bail if not posting to the compose message screen.
	if ( ! bp_is_post_request() || ! bp_is_messages_component() || ! bp_is_current_action( 'compose' ) ) {
		return false;
	}

	// Check the nonce.
	check_admin_referer( 'messages_send_message' );

	// Define local variables.
	$redirect_to = '';
	$feedback    = '';
	$success     = false;

	// Missing subject or content.
	if ( empty( $_POST['subject'] ) || empty( $_POST['content'] ) ) {
		$success = false;

		if ( empty( $_POST['subject'] ) ) {
			$feedback = __( 'Your message was not sent. Please enter a subject line.', 'buddyboss' );
		} else {
			$feedback = __( 'Your message was not sent. Please enter some content.', 'buddyboss' );
		}

		// Subject and content present.
	} else {

		// Setup the link to the logged-in user's messages.
		$member_messages = trailingslashit( bp_loggedin_user_domain() . bp_get_messages_slug() );

		// Site-wide notice.
		if ( isset( $_POST['send-notice'] ) ) {

			// Attempt to save the notice and redirect to notices.
			if ( messages_send_notice( bb_sanitize_posted_content( $_POST['subject'] ), bb_sanitize_posted_content( $_POST['content'] ) ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- notice subject and content; filtered with wp_filter_kses() and bp_messages_filter_kses() on messages_notice_subject_before_save / messages_notice_message_before_save, which expect slashed data.
				$success     = true;
				$feedback    = __( 'Notice successfully created.', 'buddyboss' );
				$redirect_to = trailingslashit( $member_messages . 'notices' );

				// Notice could not be sent.
			} else {
				$success  = false;
				$feedback = __( 'Notice was not created. Please try again.', 'buddyboss' );
			}

			// Private conversation.
		} else {

			// Filter recipients into the format we need - array( 'username/userid', 'username/userid' ).
			$autocomplete_recipients = array_map( 'bb_messages_sanitize_recipient', (array) explode( ',', isset( $_POST['send-to-input'] ) ? $_POST['send-to-input'] : '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- recipient usernames or ids; each one is resolved to an existing user id in messages_new_message().
			$typed_recipients        = array_map( 'bb_messages_sanitize_recipient', (array) explode( ' ', isset( $_POST['send_to_usernames'] ) ? $_POST['send_to_usernames'] : '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- recipient usernames or ids; each one is resolved to an existing user id in messages_new_message().
			$recipients              = array_merge( $autocomplete_recipients, $typed_recipients );

			/**
			 * Filters the array of recipients to receive the composed message.
			 *
			 * @since BuddyPress 1.2.10
			 *
			 * @param array $recipients Array of recipients to receive message.
			 */
			$recipients = apply_filters( 'bp_messages_recipients', $recipients );

			// Attempt to send the message.
			$send = messages_new_message(
				array(
					'recipients' => $recipients,
					'subject'    => bb_sanitize_posted_content( $_POST['subject'] ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- message subject (content); filtered with wp_filter_kses() on messages_message_subject_before_save, which expects slashed data.
					'content'    => bb_sanitize_posted_content( $_POST['content'] ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- message content; filtered with bp_messages_filter_kses() on messages_message_content_before_save, which expects slashed data.
					'error_type' => 'wp_error',
				)
			);

			// Send the message and redirect to it.
			if ( true === is_int( $send ) ) {
				$success     = true;
				$feedback    = __( 'Message successfully sent.', 'buddyboss' );
				$view        = trailingslashit( $member_messages . 'view' );
				$redirect_to = trailingslashit( $view . $send );

				// Message could not be sent.
			} else {
				$success  = false;
				$feedback = $send->get_error_message();
			}
		}
	}

	// Feedback.
	if ( ! empty( $feedback ) ) {

		// Determine message type.
		$type = ( true === $success )
			? 'success'
			: 'error';

		// Add feedback message.
		bp_core_add_message( $feedback, $type );
	}

	// Maybe redirect.
	if ( ! empty( $redirect_to ) ) {
		bp_core_redirect( $redirect_to );
	}
}
add_action( 'bp_actions', 'bp_messages_action_create_message' );
