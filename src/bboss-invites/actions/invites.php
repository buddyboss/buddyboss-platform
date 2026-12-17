<?php

/**
 * Email Invite: Submit Actions and Filters
 *
 * @package BuddyBoss\Invite\Actions
 * @since BuddyBoss 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

 /**
  * Member submit email invite.
  *
  * @since BuddyBoss 1.0.0
  */
function bboss_member_invite_submit() {

	global $bp;

	if ( ! bboss_is_invites_component() ) {
		return;
	}

	if ( ! bboss_is_my_profile() ) {
		return;
	}

	if ( ! bboss_is_post_request() ) {
		return;
	}

	// Bail if no submit action.
	if ( ! isset( $_POST['member-invite-submit'] ) ) {
		return;
	}

	// Bail if not in settings.
	if ( ! bboss_is_invites_component() || ! bboss_is_current_action( 'send-invites' ) ) {
		return;
	}

	// 404 if there are any additional action variables attached
	if ( bboss_action_variables() ) {
		bboss_do_404();
		return;
	}

	// Nonce check.
	check_admin_referer( 'bp_member_invite_submit' );

	if ( empty( $_POST ) ) {
		bboss_core_add_message( __( 'You didn\'t include any email addresses!', 'buddyboss' ), 'error' );
		bboss_core_redirect( $bp->loggedin_user->domain . '/invites' );
		die();
	}

	$invite_correct_array    = array();
	$invite_wrong_array      = array();
	$invite_exists_array     = array();
	$invite_restricted_array = array();
	$invite_duplicate_array  = array();
	$duplicate_email_inputs  = array();

	foreach ( ( isset( $_POST['email'] ) && is_array( $_POST['email'] ) ? map_deep( $_POST['email'], 'bboss_sanitize_posted_content' ) : array() ) as $key => $value ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- nested array of rows; every address is sanitised with sanitize_email( wp_unslash() ) where it is used below.

		// Ignore duplicate email input.
		if ( isset( $_POST['email'][ $key ][0] ) && in_array( $_POST['email'][ $key ][0], $duplicate_email_inputs, true ) ) {
			continue;
		}
		$duplicate_email_inputs[] = isset( $_POST['email'][ $key ][0] ) ? strtolower( trim( bboss_sanitize_posted_content( $_POST['email'][ $key ][0] ) ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- only compared with the other submitted rows to skip duplicates; the address is sanitised with sanitize_email( wp_unslash() ) before it is used.

		/*
		 * Sanitize and gate the invitee Profile Type before it is stored.
		 *
		 * This value is saved as `_bp_invitee_member_type` and read back at activation by
		 * bp_assign_default_member_type_to_activate_user(), which applies the type's
		 * `_bp_member_type_wp_roles` mapping via add_role(). It was previously taken from
		 * $_POST verbatim — unlike the name and email on the same lines — so any member who
		 * can send invites could name a profile type that the dropdown never offered
		 * (including one mapped to a privileged role), invite an address they control and
		 * self-assign that role on registration. Anything not actually offered to this
		 * inviter falls back to no type, which is the same result as leaving the select
		 * on its default "-- Select Type --" option.
		 */
		$bb_invitee_member_type = isset( $_POST['member-type'][ $key ][0] )
			? sanitize_text_field( wp_unslash( $_POST['member-type'][ $key ][0] ) )
			: '';

		if ( '' !== $bb_invitee_member_type && ! bboss_is_member_type_allowed_on_invite( $bb_invitee_member_type ) ) {
			$bb_invitee_member_type = '';
		}

		if ( isset( $_POST['email'][ $key ][0] ) && ( ! isset( $_POST['invitee'][ $key ][0] ) || '' !== $_POST['invitee'][ $key ][0] ) && '' !== $_POST['email'][ $key ][0] && is_email( $_POST['email'][ $key ][0] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- only compared with an empty string and validated with is_email(); sanitised with sanitize_email( wp_unslash() ) before it is used.
			if ( email_exists( (string) sanitize_email( wp_unslash( $_POST['email'][ $key ][0] ) ) ) ) {
				$invite_exists_array[] = sanitize_email( wp_unslash( $_POST['email'][ $key ][0] ) );
			} elseif ( bboss_is_email_address_already_invited( sanitize_email( wp_unslash( $_POST['email'][ $key ][0] ) ), bboss_loggedin_user_id() ) ) {
				$invite_duplicate_array[] = sanitize_email( wp_unslash( $_POST['email'][ $key ][0] ) );
			} elseif ( bboss_is_allowed_register_email_address( sanitize_email( wp_unslash( $_POST['email'][ $key ][0] ) ) ) ) {
				$invite_correct_array[] = array(
					'name'        => isset( $_POST['invitee'][ $key ][0] ) ? sanitize_text_field( wp_unslash( $_POST['invitee'][ $key ][0] ) ) : '',
					'email'       => sanitize_email( wp_unslash( $_POST['email'][ $key ][0] ) ),
					'member_type' => $bb_invitee_member_type,
				);
			} else {
				$invite_restricted_array[] = sanitize_email( wp_unslash( $_POST['email'][ $key ][0] ) );
			}
		} else {
			$invite_wrong_array[] = array(
				'name'        => isset( $_POST['invitee'][ $key ][0] ) ? sanitize_text_field( wp_unslash( $_POST['invitee'][ $key ][0] ) ) : '',
				'email'       => sanitize_email( wp_unslash( $_POST['email'][ $key ][0] ) ),
				'member_type' => $bb_invitee_member_type,
			);
		}
	}
	$query_string = array();

	// check if it has enough recipients to use batch emails.
	$min_count_recipients = function_exists( 'bboss_email_queue_has_min_count' ) && bboss_email_queue_has_min_count( $invite_correct_array );

	foreach ( $invite_correct_array as $key => $value ) {

		if ( true === bboss_disable_invite_member_email_subject() ) {
			$subject = isset( $_POST['bp_member_invites_custom_subject'] ) ? sanitize_textarea_field( wp_unslash( $_POST['bp_member_invites_custom_subject'] ) ) : '';
		} else {
			$subject = stripslashes( wp_strip_all_tags( bboss_get_member_invitation_subject() ) );
		}

		if ( true === bboss_disable_invite_member_email_content() ) {
			$message = isset( $_POST['bp_member_invites_custom_content'] ) ? stripslashes( wp_strip_all_tags( bboss_sanitize_posted_content( $_POST['bp_member_invites_custom_content'] ) ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- invitation message (content); tags are stripped with wp_strip_all_tags() and it is unslashed with stripslashes() on this line.
		} else {
			$message = stripslashes( wp_strip_all_tags( bboss_get_member_invitation_message() ) );
		}

		$email          = sanitize_email( wp_unslash( $value['email'] ) );
		$name           = sanitize_text_field( wp_unslash( $value['name'] ) );
		$member_type    = $value['member_type'];

		// A name is plain text; a serialized PHP value stored as invite meta can be turned into an object by code
		// that unserializes meta. Check what update_post_meta() will store, after its own wp_unslash().
		if ( is_serialized( wp_unslash( $name ) ) ) {
			$invite_wrong_array[] = $value;
			continue;
		}

		$query_string[] = $email;
		// Delivered to a plain email address with no member behind it - resolve the inviter's name
		// as the public, logged-out view rather than as the inviter sees their own profile.
		$inviter_name = bboss_core_get_user_displayname( bboss_loggedin_user_id(), bboss_core_guest_viewer_id() );

		$message .= '

' . bboss_get_member_invites_wildcard_replace( stripslashes( wp_strip_all_tags( bboss_get_invites_member_invite_url() ) ), $email );

		$inviter_name = bboss_core_get_user_displayname( bboss_loggedin_user_id(), bboss_core_guest_viewer_id() );
		$site_name    = get_bloginfo( 'name' );
		$inviter_url  = bboss_loggedin_user_domain();

		$email_encode = urlencode( $email );

		// set post variable
		$_POST['custom_user_email'] = $email;

		// Set both variable which will use in email.
		$_POST['custom_user_name']   = $name;
		$_POST['custom_user_avatar'] = apply_filters( 'bp_sent_invite_email_avatar', bboss_attachments_get_default_profile_group_avatar_image( array( 'object' => 'user' ) ) );

		$accept_link = add_query_arg(
			array(
				'bp-invites' => 'accept-member-invitation',
				'email'      => $email_encode,
				'inviter'    => base64_encode( bboss_loggedin_user_id() ),
			),
			bboss_get_root_domain() . '/' . bboss_get_signup_slug() . '/'
		);
		$accept_link = apply_filters( 'bp_member_invitation_accept_url', $accept_link );
		$args        = array(
			'tokens' => array(
				'inviter.name' => $inviter_name,
				'inviter.url' => $inviter_url,
				'invitee.url'  => $accept_link,
			),
		);

		/**
		 * Remove Recipients avatar and name
		 *
		 * T:1602 - https://trello.com/c/p2VKGMHs/1602-recipients-name-and-avatar-should-not-be-showing-on-email-invite-template
		 */
		add_filter( 'bp_email_get_salutation', '__return_false' );
		// Send invitation email.
		if ( function_exists( 'bboss_is_email_queue' ) && bboss_is_email_queue() && $min_count_recipients ) {
			bboss_email_queue()->add_record( 'invites-member-invite', $email, $args );
			// call email background process.
			bboss_email_queue()->bb_email_background_process();
		} else {
			bboss_send_email( 'invites-member-invite', $email, $args );
		}

		$insert_post_args = array(
			'post_author'  => $bp->loggedin_user->id,
			'post_content' => $message,
			'post_title'   => $subject,
			'post_status'  => 'publish',
			'post_type'    => bboss_get_invite_post_type(),
		);

		if ( ! $post_id = wp_insert_post( $insert_post_args ) ) {
			return false;
		}

		// Save a blank bp_ia_accepted post_meta
		update_post_meta( $post_id, 'bp_member_invites_accepted', '' );
		update_post_meta( $post_id, '_bp_invitee_email', $email );
		update_post_meta( $post_id, '_bp_invitee_name', $name );
		update_post_meta( $post_id, '_bp_inviter_name', $inviter_name );
		update_post_meta( $post_id, '_bp_invitee_status', 0 );
		update_post_meta( $post_id, '_bp_invitee_member_type', $member_type );

		$user_id = bboss_loggedin_user_id();

		/**
		 * Fires after a member invitation sent to invitee.
		 *
		 * @param int $user_id Inviter user id.
		 * @param int $post_id Invitation id.
		 *
		 * @since BuddyBoss 1.4.7
		 */
		do_action( 'bp_member_invite_submit', $user_id, $post_id );
	}

	$failed_invite = wp_list_pluck( array_filter( $invite_wrong_array ), 'email' );
	bboss_core_redirect( bboss_displayed_user_domain() . 'invites/sent-invites?email=' . urlencode( implode( ', ', $query_string ) ) . '&exists=' . urlencode( implode( ', ', $invite_exists_array ) ) . '&restricted=' . urlencode( implode( ', ', $invite_restricted_array ) ) . '&failed=' . urlencode( implode( ',', array_filter( $failed_invite ) ) ) . '&duplicates=' . urlencode( implode( ', ', $invite_duplicate_array ) ) );

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_invite_submit' ) && ! function_exists( 'bp_member_invite_submit' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_invite_submit()}.
	 *
	 * @deprecated Use bboss_member_invite_submit() instead.
	 */
	function bp_member_invite_submit() {
		return bboss_member_invite_submit();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_actions', 'bp_member_invite_submit' );

/**
 * Changes the subject based on the user typed.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param string $subject
 * @param email  $email
 *
 * @return mixed
 */
function bboss_invites_member_invite_filter_subject( $subject, $email ) {

	if ( isset( $_POST['bp_member_invites_custom_subject'] ) && '' !== $_POST['bp_member_invites_custom_subject'] && 'invites-member-invite' === $email->get( 'type' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- email filter, not a request handler; the handler that sends the invitation verifies the request (check_admin_referer() in bp_member_invite_submit()).
		$subject = bboss_get_member_invites_wildcard_replace( bboss_sanitize_posted_content( $_POST['bp_member_invites_custom_subject'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- email filter, not a request handler; the handler that sends the invitation verifies the request (check_admin_referer() in bp_member_invite_submit()).
	}
	return apply_filters( 'bp_invites_member_invite_filter_subject', $subject, $email );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_invites_member_invite_filter_subject' ) && ! function_exists( 'bp_invites_member_invite_filter_subject' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_invites_member_invite_filter_subject()}.
	 *
	 * @deprecated Use bboss_invites_member_invite_filter_subject() instead.
	 */
	function bp_invites_member_invite_filter_subject( $subject, $email ) {
		return bboss_invites_member_invite_filter_subject( $subject, $email );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_email_set_subject', 'bp_invites_member_invite_filter_subject', 99, 2 );

/**
 * Changes the content based on the user type.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $subject
 * @param $email
 *
 * @return mixed
 */
function bboss_invites_member_invite_filter_content( $content, $email ) {

	if ( isset( $_POST['bp_member_invites_custom_content'] ) && '' !== $_POST['bp_member_invites_custom_content'] && 'invites-member-invite' === $email->get( 'type' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- email filter, not a request handler; the handler that sends the invitation verifies the request (check_admin_referer() in bp_member_invite_submit()).
		$content = bboss_get_member_invites_wildcard_replace( wp_kses( wp_unslash( $_POST['bp_member_invites_custom_content'] ), bboss_invites_kses_allowed_tags() ), isset( $_POST['custom_user_email'] ) ? sanitize_email( wp_unslash( $_POST['custom_user_email'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- email filter, not a request handler; the handler that sends the invitation verifies the request (check_admin_referer() in bp_member_invite_submit()). The message is content: unslashed with stripslashes() and filtered with wp_kses() on this line; custom_user_email is set by the sending handler from a sanitize_email() value and urlencode()d in bp_get_member_invites_wildcard_replace().
	}

	if ( 'invites-member-invite' === $email->get( 'type' ) ) {
		$content .= '<br>' .
		            bboss_get_member_invites_wildcard_replace(
			            wp_kses(
				            /* translators: %s: invitation URL token. */
				            sprintf( __( 'To accept this invitation, please <a href="%s">click here</a>.', 'buddyboss' ), '{{invitee.url}}' ),
				            bboss_invites_kses_allowed_tags()
			            )
		            );
	}
	return apply_filters( 'bp_invites_member_invite_filter_content', $content, $email );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_invites_member_invite_filter_content' ) && ! function_exists( 'bp_invites_member_invite_filter_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_invites_member_invite_filter_content()}.
	 *
	 * @deprecated Use bboss_invites_member_invite_filter_content() instead.
	 */
	function bp_invites_member_invite_filter_content( $content, $email ) {
		return bboss_invites_member_invite_filter_content( $content, $email );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_email_set_content_html', 'bp_invites_member_invite_filter_content', 99, 2 );

/**
 * Changes the content based on the user type.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $subject
 * @param $email
 *
 * @return mixed
 */
function bboss_invites_member_invite_filter_content_plaintext( $content, $email ) {

	if ( isset( $_POST['bp_member_invites_custom_content'] ) && '' !== $_POST['bp_member_invites_custom_content'] && 'invites-member-invite' === $email->get( 'type' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- email filter, not a request handler; the handler that sends the invitation verifies the request (check_admin_referer() in bp_member_invite_submit()).
		$content = bboss_get_member_invites_wildcard_replace( wp_kses( wp_unslash( $_POST['bp_member_invites_custom_content'] ), bboss_invites_kses_allowed_tags() ), isset( $_POST['custom_user_email'] ) ? sanitize_email( wp_unslash( $_POST['custom_user_email'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- email filter, not a request handler; the handler that sends the invitation verifies the request (check_admin_referer() in bp_member_invite_submit()). The message is content: unslashed with stripslashes() and filtered with wp_kses() on this line; custom_user_email is set by the sending handler from a sanitize_email() value and urlencode()d in bp_get_member_invites_wildcard_replace().
	}

	if ( 'invites-member-invite' === $email->get( 'type' ) ) {
		$content .= '<br>' . bboss_get_member_invites_wildcard_replace( wp_kses( 'You have been invited by {{inviter.name}} to join the [{{{site.name}}}] community.', bboss_invites_kses_allowed_tags() ) );
	}

	return apply_filters( 'bp_invites_member_invite_filter_content_plaintext', $content, $email );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_invites_member_invite_filter_content_plaintext' ) && ! function_exists( 'bp_invites_member_invite_filter_content_plaintext' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_invites_member_invite_filter_content_plaintext()}.
	 *
	 * @deprecated Use bboss_invites_member_invite_filter_content_plaintext() instead.
	 */
	function bp_invites_member_invite_filter_content_plaintext( $content, $email ) {
		return bboss_invites_member_invite_filter_content_plaintext( $content, $email );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_email_set_content_plaintext', 'bp_invites_member_invite_filter_content_plaintext', 99, 2 );

/**
 * Passes the invite user avatar.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $avatar
 * @param $data
 *
 * @return \http\Url
 */
function bboss_invites_member_invite_set_email_avatar( $avatar, $data ) {

	if ( isset( $_POST['custom_user_avatar'] ) && '' === $avatar && '' !== $_POST['custom_user_avatar'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- email filter, not a request handler; the handler that sends the invitation verifies the request (check_admin_referer() in bp_member_invite_submit()).
		$avatar = esc_url_raw( wp_unslash( $_POST['custom_user_avatar'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- email filter, not a request handler; the handler that sends the invitation verifies the request (check_admin_referer() in bp_member_invite_submit()).
	}
	return apply_filters( 'bp_invites_member_invite_set_email_avatar', $avatar, $data );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_invites_member_invite_set_email_avatar' ) && ! function_exists( 'bp_invites_member_invite_set_email_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_invites_member_invite_set_email_avatar()}.
	 *
	 * @deprecated Use bboss_invites_member_invite_set_email_avatar() instead.
	 */
	function bp_invites_member_invite_set_email_avatar( $avatar, $data ) {
		return bboss_invites_member_invite_set_email_avatar( $avatar, $data );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_email_recipient_get_avatar', 'bp_invites_member_invite_set_email_avatar', 99, 2 );

/**
 * Passes the invite user name.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $name
 * @param $data
 *
 * @return string
 */
function bboss_invites_member_invite_set_email_user_name( $name, $data ) {

	if ( isset( $_POST['custom_user_name'] ) && '' === $name && '' !== $_POST['custom_user_name'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- email filter, not a request handler; the handler that sends the invitation verifies the request (check_admin_referer() in bp_member_invite_submit()).
		$name = sanitize_text_field( wp_unslash( $_POST['custom_user_name'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- email filter, not a request handler; the handler that sends the invitation verifies the request (check_admin_referer() in bp_member_invite_submit()).
	}
	return apply_filters( 'bp_invites_member_invite_set_email_user_name', $name, $data );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_invites_member_invite_set_email_user_name' ) && ! function_exists( 'bp_invites_member_invite_set_email_user_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_invites_member_invite_set_email_user_name()}.
	 *
	 * @deprecated Use bboss_invites_member_invite_set_email_user_name() instead.
	 */
	function bp_invites_member_invite_set_email_user_name( $name, $data ) {
		return bboss_invites_member_invite_set_email_user_name( $name, $data );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_email_recipient_get_name', 'bp_invites_member_invite_set_email_user_name', 99, 2 );

/**
 * Allows html within the invite email content.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $subject
 * @param $email
 *
 * @return array
 */
function bboss_invites_kses_allowed_tags() {
	return apply_filters(
		'bp_invites_kses_allowed_tags',
		array(

			// Links
			'a'          => array(
				'href'   => array(),
				'title'  => array(),
				'rel'    => array(),
				'target' => array(),
			),

			// Quotes
			'blockquote' => array(
				'cite' => array(),
			),

			// Code
			'code'       => array(),
			'pre'        => array(),

			// Formatting
			'em'         => array(),
			'strong'     => array(),
			'del'        => array(
				'datetime' => true,
			),

			// Lists
			'ul'         => array(),
			'ol'         => array(
				'start' => true,
			),
			'li'         => array(),

			// Images
			'img'        => array(
				'src'    => true,
				'border' => true,
				'alt'    => true,
				'height' => true,
				'width'  => true,
			),
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_invites_kses_allowed_tags' ) && ! function_exists( 'bp_invites_kses_allowed_tags' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_invites_kses_allowed_tags()}.
	 *
	 * @deprecated Use bboss_invites_kses_allowed_tags() instead.
	 */
	function bp_invites_kses_allowed_tags() {
		return bboss_invites_kses_allowed_tags();
	}
}
// @bbwt-com-end compat-layer

