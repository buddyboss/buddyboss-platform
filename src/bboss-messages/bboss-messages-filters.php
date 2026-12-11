<?php
/**
 * BuddyBoss Messages Filters.
 *
 * Apply WordPress defined filters to private messages.
 *
 * @package BuddyBoss\Messages\Filters
 * @since BuddyPress 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

add_filter( 'bp_get_message_notice_subject', 'wp_filter_kses', 1 );
add_filter( 'bp_get_message_notice_text', 'wp_filter_kses', 1 );
add_filter( 'bp_get_message_thread_subject', 'wp_filter_kses', 1 );
add_filter( 'bp_get_message_thread_excerpt', 'wp_filter_kses', 1 );
add_filter( 'bp_get_messages_subject_value', 'wp_filter_kses', 1 );
add_filter( 'bp_get_messages_content_value', 'wp_filter_kses', 1 );
add_filter( 'messages_message_subject_before_save', 'wp_filter_kses', 1 );
add_filter( 'messages_notice_subject_before_save', 'wp_filter_kses', 1 );
add_filter( 'bp_get_the_thread_subject', 'wp_filter_kses', 1 );

add_filter( 'bp_get_the_thread_message_content', 'bp_messages_filter_kses', 1 );
add_filter( 'messages_message_content_before_save', 'bp_messages_filter_kses', 1 );
add_filter( 'messages_notice_message_before_save', 'bp_messages_filter_kses', 1 );
add_filter( 'bp_get_message_thread_content', 'bp_messages_filter_kses', 1 );

add_filter( 'messages_message_content_before_save', 'force_balance_tags' );
add_filter( 'messages_message_subject_before_save', 'force_balance_tags' );
add_filter( 'messages_notice_message_before_save', 'force_balance_tags' );
add_filter( 'messages_notice_subject_before_save', 'force_balance_tags' );

if ( function_exists( 'wp_encode_emoji' ) ) {
	add_filter( 'messages_message_subject_before_save', 'wp_encode_emoji' );
	add_filter( 'messages_message_content_before_save', 'wp_encode_emoji' );
	add_filter( 'messages_notice_message_before_save', 'wp_encode_emoji' );
	add_filter( 'messages_notice_subject_before_save', 'wp_encode_emoji' );
}

add_filter( 'bp_get_message_notice_subject', 'wptexturize' );
add_filter( 'bp_get_message_notice_text', 'wptexturize' );
add_filter( 'bp_get_message_thread_subject', 'wptexturize' );
add_filter( 'bp_get_message_thread_excerpt', 'wptexturize' );
add_filter( 'bp_get_the_thread_message_content', 'wptexturize' );
add_filter( 'bp_get_message_thread_content', 'wptexturize' );

add_filter( 'bp_get_message_notice_subject', 'convert_smilies', 2 );
add_filter( 'bp_get_message_notice_text', 'convert_smilies', 2 );
add_filter( 'bp_get_message_thread_subject', 'convert_smilies', 2 );
add_filter( 'bp_get_message_thread_excerpt', 'convert_smilies', 2 );
add_filter( 'bp_get_the_thread_message_content', 'convert_smilies', 2 );
add_filter( 'bp_get_message_thread_content', 'convert_smilies', 2 );

add_filter( 'bp_get_message_notice_subject', 'convert_chars' );
add_filter( 'bp_get_message_notice_text', 'convert_chars' );
add_filter( 'bp_get_message_thread_subject', 'convert_chars' );
add_filter( 'bp_get_message_thread_excerpt', 'convert_chars' );
add_filter( 'bp_get_the_thread_message_content', 'convert_chars' );
add_filter( 'bp_get_message_thread_content', 'convert_chars' );

add_filter( 'bp_get_message_notice_text', 'make_clickable', 9 );
add_filter( 'bp_get_the_thread_message_content', 'make_clickable', 9 );
add_filter( 'bp_get_message_thread_content', 'make_clickable', 9 );

add_filter( 'bp_get_message_notice_text', 'bb_autop' );
add_filter( 'bp_get_the_thread_message_content', 'bb_autop' );
add_filter( 'bp_get_message_thread_content', 'bb_autop' );

add_filter( 'bp_get_message_thread_excerpt', 'bb_messages_make_nofollow_filter' );
add_filter( 'bp_get_the_thread_message_content', 'bb_messages_make_nofollow_filter' );
add_filter( 'bp_get_message_thread_content', 'bb_messages_make_nofollow_filter' );

add_filter( 'bp_get_message_notice_subject', 'stripslashes_deep' );
add_filter( 'bp_get_message_notice_text', 'stripslashes_deep' );
add_filter( 'bp_get_message_thread_subject', 'stripslashes_deep' );
add_filter( 'bp_get_message_thread_excerpt', 'stripslashes_deep' );
add_filter( 'bp_get_message_get_recipient_usernames', 'stripslashes_deep' );
add_filter( 'bp_get_messages_subject_value', 'stripslashes_deep' );
add_filter( 'bp_get_messages_content_value', 'stripslashes_deep' );
add_filter( 'bp_get_the_thread_message_content', 'stripslashes_deep' );
add_filter( 'bp_get_the_thread_subject', 'stripslashes_deep' );
add_filter( 'bp_get_message_thread_content', 'stripslashes_deep', 1 );

// Actions
add_action( 'messages_screen_compose', 'maybe_redirects_to_previous_thread_message' );

add_action( 'groups_join_group', 'bp_group_messages_join_new_member', 10, 2 );
add_action( 'groups_accept_invite', 'bp_group_messages_accept_new_member', 10, 2 );
add_action( 'groups_banned_member', 'bp_group_messages_banned_member', 10, 2 );
add_action( 'groups_ban_member', 'bp_group_messages_admin_banned_member', 10, 2 );
add_action( 'groups_unban_member', 'bp_group_messages_unbanned_member', 10, 2 );
add_action( 'groups_membership_accepted', 'bp_group_messages_groups_membership_accepted', 10, 3 );
add_action( 'messages_message_sent', 'bp_media_messages_save_group_data' );

add_action( 'groups_leave_group', 'bp_group_messages_remove_group_member_from_thread', 10, 2 );
add_action( 'groups_remove_member', 'bp_group_messages_remove_group_member_from_thread', 10, 2 );

add_filter( 'bp_repair_list', 'bp_messages_repair_items_unread_count' );

add_filter( 'bp_recipients_recipient_get_where_conditions', 'bp_recipients_recipient_get_where_conditions_callback', 10, 2 );

add_filter( 'bp_messages_message_validated_content', 'bb_check_is_message_content_empty', 10, 3 );

add_filter( 'bp_core_get_js_strings', 'bp_core_get_js_strings_callback', 10, 1 );

// Load Messages Notifications.
add_action( 'bp_messages_includes', 'bb_load_messages_notifications', 20 );
add_action( 'bp_notification_settings', 'messages_screen_notification_settings', 2 );

// Hide archived thread notifications.
add_filter( 'bp_notifications_get_where_conditions', 'bb_messages_hide_archived_notifications', 10, 2 );

/**
 * Enforce limitations on viewing private message contents
 *
 * @since BuddyPress 2.3.2
 *
 * @see bboss_has_message_threads() for description of parameters
 *
 * @param array|string $args See {@link bboss_has_message_threads()}.
 * @return array|string
 */
function bboss_messages_enforce_current_user( $args = array() ) {

	// Non-community moderators can only ever see their own messages.
	if ( is_user_logged_in() && ! bboss_current_user_can( 'bp_moderate' ) ) {
		$_user_id = (int) bboss_loggedin_user_id();
		if ( $_user_id !== (int) $args['user_id'] ) {
			$args['user_id'] = $_user_id;
		}
	}

	// Return possibly modified $args array.
	return $args;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_messages_enforce_current_user' ) && ! function_exists( 'bp_messages_enforce_current_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_messages_enforce_current_user()}.
	 *
	 * @deprecated Use bboss_messages_enforce_current_user() instead.
	 */
	function bp_messages_enforce_current_user( $args = array() ) {
		return bboss_messages_enforce_current_user( $args );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_after_has_message_threads_parse_args', 'bp_messages_enforce_current_user', 5 );

/**
 * Custom kses filtering for message content.
 *
 * @since BuddyPress 3.0.0
 *
 * @param string $content The message content.
 * @return string         The filtered message content.
 */
function bboss_messages_filter_kses( $content ) {
	$messages_allowedtags      = bboss_get_allowedtags();
	$messages_allowedtags['p'] = array();

	/**
	 * Filters the allowed HTML tags for BuddyBoss Messages content.
	 *
	 * @since BuddyPress 3.0.0
	 *
	 * @param array $value Array of allowed HTML tags and attributes.
	 */
	$messages_allowedtags = apply_filters( 'bp_messages_allowed_tags', $messages_allowedtags );
	return wp_kses( $content, $messages_allowedtags );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_messages_filter_kses' ) && ! function_exists( 'bp_messages_filter_kses' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_messages_filter_kses()}.
	 *
	 * @deprecated Use bboss_messages_filter_kses() instead.
	 */
	function bp_messages_filter_kses( $content ) {
		return bboss_messages_filter_kses( $content );
	}
}
// @bbwt-com-end compat-layer


/**
 * [maybe_redirects_to_previous_thread_message description]
 *
 * @return [type] [description]
 */
function bboss_maybe_redirects_to_previous_thread_message() {
	$recipient = bboss_get_messages_username_value();
	$user_id   = bboss_core_get_userid_from_nicename( $recipient );

	$thread_id = BBoss_Messages_Message::get_existing_thread( array( $user_id ), bboss_loggedin_user_id() );
	if ( ! $thread_id ) {
		return;
	}

	$is_thread_archived = bboss_messages_is_valid_archived_thread( $thread_id, bboss_loggedin_user_id() );

	if ( ! $is_thread_archived ) {
		$thread_url = esc_url( bboss_core_get_user_domain( bboss_loggedin_user_id() ) . bboss_get_messages_slug() . '/view/' . $thread_id . '/' );
	} else {
		$thread_url = esc_url( bboss_get_message_archived_thread_view_link( $thread_id ) );
	}

	wp_safe_redirect( $thread_url );
	exit();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_maybe_redirects_to_previous_thread_message' ) && ! function_exists( 'maybe_redirects_to_previous_thread_message' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_maybe_redirects_to_previous_thread_message()}.
	 *
	 * @deprecated Use bboss_maybe_redirects_to_previous_thread_message() instead.
	 */
	function maybe_redirects_to_previous_thread_message() {
		return bboss_maybe_redirects_to_previous_thread_message();
	}
}
// @bbwt-com-end compat-layer


/**
 * Catch links in messages text so target="_blank" and rel=nofollow can be added.
 *
 * @since BuddyBoss 2.2.4
 *
 * @param string $text Messages text.
 *
 * @return string $text Text with rel=nofollow added to any links.
 */
function bboss_messages_make_nofollow_filter( $text ) {
	return preg_replace_callback( '|<a (.+?)>|i', 'bboss_messages_make_nofollow_filter_callback', $text );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_messages_make_nofollow_filter' ) && ! function_exists( 'bb_messages_make_nofollow_filter' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_messages_make_nofollow_filter()}.
	 *
	 * @deprecated Use bboss_messages_make_nofollow_filter() instead.
	 */
	function bb_messages_make_nofollow_filter( $text ) {
		return bboss_messages_make_nofollow_filter( $text );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add rel=nofollow to a link.
 *
 * @since BuddyBoss 2.2.4
 *
 * @param array $matches Items matched by preg_replace_callback() in bboss_messages_make_nofollow_filter_callback().
 *
 * @return string $text Link with rel=nofollow added.
 */
function bboss_messages_make_nofollow_filter_callback( $matches ) {
	$text = $matches[1];
	$text = str_replace( array( ' rel="nofollow"', " rel='nofollow'" ), '', $text );

	// Extract URL from href.
	preg_match_all( '#\bhttps?://[^,\s()<>]+(?:\([\w\d]+\)|([^,[:punct:]\s]|/))#', $text, $match );

	$url_host      = ( isset( $match[0] ) && isset( $match[0][0] ) ? wp_parse_url( $match[0][0], PHP_URL_HOST ) : '' );
	$base_url_host = wp_parse_url( site_url(), PHP_URL_HOST );

	// If site link then nothing to do.
	if ( $url_host === $base_url_host || empty( $url_host ) ) {
		return "<a $text rel=\"nofollow\">";
		// Else open in new tab.
	} else {
		return "<a target='_blank' $text rel=\"nofollow\">";
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_messages_make_nofollow_filter_callback' ) && ! function_exists( 'bb_messages_make_nofollow_filter_callback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_messages_make_nofollow_filter_callback()}.
	 *
	 * @deprecated Use bboss_messages_make_nofollow_filter_callback() instead.
	 */
	function bb_messages_make_nofollow_filter_callback( $matches ) {
		return bboss_messages_make_nofollow_filter_callback( $matches );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add new message to a existing group thread when someone membership is accepted in group.
 *
 * @since BuddyBoss 1.2.9
 *
 * @param $user_id
 * @param $group_id
 * @param $accepted
 */
function bboss_group_messages_groups_membership_accepted( $user_id, $group_id, $accepted ) {

	global $wpdb, $bp, $messages_template;

	$group_thread = (int) bboss_groups_get_groupmeta( (int) $group_id, 'group_message_thread' );

	if ( $group_thread > 0 ) {

		$first_message = BBoss_Messages_Thread::get_first_message( $group_thread );

		$message_users_ids = bboss_messages_get_meta( $first_message->id, 'message_users_ids', true ); // users list.
		$message_users_ids = explode( ',', $message_users_ids );
		array_push( $message_users_ids, $user_id );
		$group_name = bboss_get_group_name( bboss_groups_get_group( $group_id ) );
		/* translators: %s: group name. */
		$text       = sprintf( __( 'Joined "%s" ', 'buddyboss' ), $group_name );

		bboss_messages_update_meta( $first_message->id, 'message_users_ids', implode( ',', $message_users_ids ) );

		$wpdb->query( $wpdb->prepare( "INSERT INTO {$bp->messages->table_name_recipients} ( user_id, thread_id, unread_count ) VALUES ( %d, %d, 0 )", $user_id, $group_thread ) );

		bboss_clear_group_thread_cache( $group_thread );

		if ( bboss_is_last_message_group_join_message( $group_thread, $user_id ) ) {
			return;
		}

		remove_action( 'messages_message_sent', 'messages_notification_new_message', 10 );
		remove_action( 'messages_message_sent', 'bp_messages_message_sent_add_notification', 10 );
		$new_reply = bboss_messages_new_message(
			array(
				'thread_id'  => $group_thread,
				'sender_id'  => $user_id,
				'subject'    => false,
				'content'    => '<p> </p>',
				'date_sent'  => $date_sent = bboss_core_current_time(),
				'error_type' => 'wp_error',
				'mark_read'  => true,
			)
		);

		add_action( 'messages_message_sent', 'messages_notification_new_message', 10 );
		add_action( 'messages_message_sent', 'bp_messages_message_sent_add_notification', 10 );

		$last_message = BBoss_Messages_Thread::get_last_message( $group_thread );
		bboss_messages_update_meta( $last_message->id, 'group_id', $group_id );
		$joined_user = array(
			'user_id' => $user_id,
			'time'    => bboss_core_current_time(),
		);
		bboss_messages_update_meta( $last_message->id, 'group_message_group_joined_users', array( $joined_user ) );
		bboss_messages_update_meta( $last_message->id, 'group_message_group_joined', 'yes' );
		bboss_messages_update_meta( $last_message->id, 'group_message_users', 'all' );
		bboss_messages_update_meta( $last_message->id, 'group_message_type', 'open' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_messages_groups_membership_accepted' ) && ! function_exists( 'bp_group_messages_groups_membership_accepted' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_messages_groups_membership_accepted()}.
	 *
	 * @deprecated Use bboss_group_messages_groups_membership_accepted() instead.
	 */
	function bp_group_messages_groups_membership_accepted( $user_id, $group_id, $accepted ) {
		return bboss_group_messages_groups_membership_accepted( $user_id, $group_id, $accepted );
	}
}
// @bbwt-com-end compat-layer


/**
 * Save group message meta.
 *
 * @since BuddyBoss 1.2.9
 *
 * @param object $message Message object.
 */
function bboss_media_messages_save_group_data( &$message ) {

	if ( false === bboss_disable_group_messages() ) {
		return;
	}

	static $cache               = array();
	static $cache_first_message = array();

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback on messages_message_sent, not a request handler; nonce checked by the AJAX handler that sends the message (bp_nouveau_ajax_messages_send_message(), bp_nouveau_ajax_messages_send_reply(), bp_nouveau_ajax_groups_send_message()).
	$group                   = ( isset( $_POST ) && isset( $_POST['group'] ) && '' !== $_POST['group'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['group'] ) ) ) : ''; // Group id.
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback on messages_message_sent, not a request handler; nonce checked by the AJAX handler that sends the message (bp_nouveau_ajax_messages_send_message(), bp_nouveau_ajax_messages_send_reply(), bp_nouveau_ajax_groups_send_message()).
	$message_users           = ( isset( $_POST ) && isset( $_POST['users'] ) && '' !== $_POST['users'] ) ? sanitize_text_field( wp_unslash( $_POST['users'] ) ) : ''; // all - individual.
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback on messages_message_sent, not a request handler; nonce checked by the AJAX handler that sends the message (bp_nouveau_ajax_messages_send_message(), bp_nouveau_ajax_messages_send_reply(), bp_nouveau_ajax_groups_send_message()).
	$message_type            = ( isset( $_POST ) && isset( $_POST['type'] ) && '' !== $_POST['type'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['type'] ) ) ) : ''; // open - private.
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback on messages_message_sent, not a request handler; nonce checked by the AJAX handler that sends the message (bp_nouveau_ajax_messages_send_message(), bp_nouveau_ajax_messages_send_reply(), bp_nouveau_ajax_groups_send_message()).
	$message_meta_users_list = ( isset( $_POST ) && isset( $_POST['message_meta_users_list'] ) && '' !== $_POST['message_meta_users_list'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['message_meta_users_list'] ) ) ) : ''; // users list.
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback on messages_message_sent, not a request handler; nonce checked by the AJAX handler that sends the message (bp_nouveau_ajax_messages_send_message(), bp_nouveau_ajax_messages_send_reply(), bp_nouveau_ajax_groups_send_message()).
	$thread_type             = ( isset( $_POST ) && isset( $_POST['message_thread_type'] ) && '' !== $_POST['message_thread_type'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['message_thread_type'] ) ) ) : ''; // new - reply.
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback on messages_message_sent, not a request handler; nonce checked by the AJAX handler that sends the message (bp_nouveau_ajax_messages_send_message(), bp_nouveau_ajax_messages_send_reply(), bp_nouveau_ajax_groups_send_message()).
	$thread_action           = ( isset( $_POST ) && isset( $_POST['action'] ) && '' !== $_POST['action'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['action'] ) ) ) : ''; // new - reply.

	if ( '' === $message_meta_users_list && isset( $group ) && '' !== $group ) {
		if ( isset( $cache[ $group ] ) ) {
			$message_meta_users_list = $cache[ $group ];
		} else {
			// Fetch all the group members.
			$members = BBoss_Groups_Member::get_group_member_ids( (int) $group );

			// Exclude logged-in user ids from the members list.
			if ( in_array( bboss_loggedin_user_id(), $members, true ) ) {
				$members = array_values( array_diff( $members, array( bboss_loggedin_user_id() ) ) );
			}
			$message_meta_users_list = implode( ',', $members );
			$cache[ $group ]         = $message_meta_users_list;
		}
	}

	if ( isset( $group ) && '' !== $group ) {
		$thread_key = 'group_message_thread_id_' . $message->thread_id;
		bboss_messages_update_meta( $message->id, 'group_id', $group );
		bboss_messages_update_meta( $message->id, 'group_message_users', $message_users );
		bboss_messages_update_meta( $message->id, 'group_message_type', $message_type );
		bboss_messages_update_meta( $message->id, 'group_message_thread_type', $thread_type );
		bboss_messages_update_meta( $message->id, 'group_message_fresh', 'yes' );
		bboss_messages_update_meta( $message->id, $thread_key, $group );
		bboss_messages_update_meta( $message->id, 'message_from', 'group' );
		bboss_messages_update_meta( $message->id, 'message_users_ids', $message_meta_users_list );
		bboss_messages_update_meta( $message->id, 'group_message_thread_id', $message->thread_id );
		bboss_messages_update_meta( $message->id, 'thread_action', $thread_action );
	} else {

		if ( isset( $cache_first_message[ $message->thread_id ] ) ) {
			$message_id = $cache_first_message[ $message->thread_id ];
		} else {
			$first_message                              = BBoss_Messages_Thread::get_first_message( (int) $message->thread_id );
			$message_id                                 = (int) $first_message->id;
			$cache_first_message[ $message->thread_id ] = $message_id;
		}

		if ( $message_id > 0 ) {
			$group         = bboss_messages_get_meta( $message_id, 'group_id', true );
			$message_users = bboss_messages_get_meta( $message_id, 'group_message_users', true );
			$message_type  = bboss_messages_get_meta( $message_id, 'group_message_type', true );
			$thread_type   = bboss_messages_get_meta( $message_id, 'group_message_thread_type', true );
		}

		if ( $group ) {
			$thread_key = 'group_message_thread_id_' . $message->thread_id;
			bboss_messages_update_meta( $message->id, 'group_id', $group );
			bboss_messages_update_meta( $message->id, 'group_message_users', $message_users );
			bboss_messages_update_meta( $message->id, 'group_message_type', $message_type );
			bboss_messages_update_meta( $message->id, 'group_message_thread_type', $thread_type );
			bboss_messages_update_meta( $message->id, $thread_key, $group );
			$message_from = 'personal';
			if ( 'all' === $message_users ) {
				$message_from = 'group';
			}
			bboss_messages_update_meta( $message->id, 'message_from', $message_from );
			bboss_messages_update_meta( $message->id, 'group_message_thread_id', $message->thread_id );
			bboss_messages_update_meta( $message->id, 'thread_action', $thread_action );
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_messages_save_group_data' ) && ! function_exists( 'bp_media_messages_save_group_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_messages_save_group_data()}.
	 *
	 * @deprecated Use bboss_media_messages_save_group_data() instead.
	 */
	function bp_media_messages_save_group_data( &$message ) {
		return bboss_media_messages_save_group_data( $message );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add new message to a existing group thread when someone join in group.
 *
 * @since BuddyBoss 1.2.9
 *
 * @param int $group_id Group id.
 * @param int $user_id User id.
 */
function bboss_group_messages_join_new_member( $group_id, $user_id ) {
	global $wpdb, $bp;

	$group_thread = (int) bboss_groups_get_groupmeta( (int) $group_id, 'group_message_thread' );

	if ( $group_thread > 0 ) {

		$first_message     = BBoss_Messages_Thread::get_first_message( $group_thread );
		$message_users_ids = bboss_messages_get_meta( $first_message->id, 'message_users_ids', true ); // users list.
		$message_users_ids = explode( ',', $message_users_ids );
		array_push( $message_users_ids, $user_id );

		bboss_messages_update_meta( $first_message->id, 'message_users_ids', implode( ',', $message_users_ids ) );

		$wpdb->query( $wpdb->prepare( "INSERT INTO {$bp->messages->table_name_recipients} ( user_id, thread_id, unread_count ) VALUES ( %d, %d, 0 )", $user_id, $group_thread ) );

		bboss_clear_group_thread_cache( $group_thread );

		if ( bboss_is_last_message_group_join_message( $group_thread, $user_id ) ) {
			return;
		}

		remove_action( 'messages_message_sent', 'messages_notification_new_message', 10 );
		remove_action( 'messages_message_sent', 'bp_messages_message_sent_add_notification', 10 );
		$new_reply = bboss_messages_new_message(
			array(
				'thread_id'  => $group_thread,
				'sender_id'  => $user_id,
				'subject'    => false,
				'content'    => '<p> </p>',
				'date_sent'  => bboss_core_current_time(),
				'error_type' => 'wp_error',
				'mark_read'  => true,
			)
		);
		add_action( 'messages_message_sent', 'messages_notification_new_message', 10 );
		add_action( 'messages_message_sent', 'bp_messages_message_sent_add_notification', 10 );

		$last_message = BBoss_Messages_Thread::get_last_message( $group_thread );
		bboss_messages_update_meta( $last_message->id, 'group_message_group_joined', 'yes' );
		bboss_messages_update_meta( $last_message->id, 'group_message_users', 'all' );
		bboss_messages_update_meta( $last_message->id, 'group_message_type', 'open' );
		bboss_messages_update_meta( $last_message->id, 'group_id', $group_id );
		$joined_user = array(
			'user_id' => $user_id,
			'time'    => bboss_core_current_time(),
		);
		bboss_messages_update_meta( $last_message->id, 'group_message_group_joined_users', array( $joined_user ) );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_messages_join_new_member' ) && ! function_exists( 'bp_group_messages_join_new_member' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_messages_join_new_member()}.
	 *
	 * @deprecated Use bboss_group_messages_join_new_member() instead.
	 */
	function bp_group_messages_join_new_member( $group_id, $user_id ) {
		return bboss_group_messages_join_new_member( $group_id, $user_id );
	}
}
// @bbwt-com-end compat-layer



/**
 * Add new message to a existing group thread when someone remove from group.
 *
 * @since BuddyBoss 1.2.9
 *
 * @param int $group_id Group id.
 * @param int $user_id User id.
 */
function bboss_group_messages_remove_group_member_from_thread( $group_id, $user_id ) {

	global $wpdb, $bp;

	$group_thread = (int) bboss_groups_get_groupmeta( (int) $group_id, 'group_message_thread' );

	if ( $group_thread > 0 ) {
		$first_message     = BBoss_Messages_Thread::get_first_message( $group_thread );
		$message_users_ids = bboss_messages_get_meta( $first_message->id, 'message_users_ids', true ); // users list.
		$message_users_ids = explode( ',', $message_users_ids );
		if ( ( $key = array_search( $user_id, $message_users_ids ) ) !== false ) {
			unset( $message_users_ids[ $key ] );
		}

		bboss_messages_update_meta( $first_message->id, 'message_users_ids', implode( ',', $message_users_ids ) );

		if ( bboss_is_last_message_group_left_message( $group_thread, $user_id ) ) {
			return;
		}

		remove_action( 'messages_message_sent', 'messages_notification_new_message', 10 );
		remove_action( 'messages_message_sent', 'bp_messages_message_sent_add_notification', 10 );
		$new_reply = bboss_messages_new_message(
			array(
				'sender_id'  => $user_id,
				'thread_id'  => $group_thread,
				'subject'    => false,
				'content'    => '<p> </p>',
				'date_sent'  => bboss_core_current_time(),
				'error_type' => 'wp_error',
				'mark_read'  => true,
			)
		);
		add_action( 'messages_message_sent', 'messages_notification_new_message', 10 );
		add_action( 'messages_message_sent', 'bp_messages_message_sent_add_notification', 10 );

		$last_message = BBoss_Messages_Thread::get_last_message( $group_thread );
		bboss_messages_update_meta( $last_message->id, 'group_id', $group_id );
		bboss_messages_update_meta( $last_message->id, 'group_message_group_left', 'yes' );
		bboss_messages_update_meta( $last_message->id, 'group_message_users', 'all' );
		bboss_messages_update_meta( $last_message->id, 'group_message_type', 'open' );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$bp->messages->table_name_recipients} WHERE user_id = %d AND thread_id = %d", $user_id, (int) $group_thread ) );
		$left_user = array(
			'user_id' => $user_id,
			'time'    => bboss_core_current_time(),
		);
		bboss_messages_update_meta( $last_message->id, 'group_message_group_left_users', array( $left_user ) );

		bboss_clear_group_thread_cache( $group_thread );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_messages_remove_group_member_from_thread' ) && ! function_exists( 'bp_group_messages_remove_group_member_from_thread' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_messages_remove_group_member_from_thread()}.
	 *
	 * @deprecated Use bboss_group_messages_remove_group_member_from_thread() instead.
	 */
	function bp_group_messages_remove_group_member_from_thread( $group_id, $user_id ) {
		return bboss_group_messages_remove_group_member_from_thread( $group_id, $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add new message to group thread if new member joined the group.
 *
 * @since BuddyBoss 1.2.9
 *
 * @param int $user_id  User id.
 * @param int $group_id Group id.
 */
function bboss_group_messages_accept_new_member( $user_id, $group_id ) {

	global $wpdb, $bp;

	$group_thread = (int) bboss_groups_get_groupmeta( (int) $group_id, 'group_message_thread' );

	if ( $group_thread > 0 ) {

		$first_message     = BBoss_Messages_Thread::get_first_message( $group_thread );
		$message_users_ids = bboss_messages_get_meta( $first_message->id, 'message_users_ids', true ); // users list.
		$message_users_ids = explode( ',', $message_users_ids );

		array_push( $message_users_ids, $user_id );
		$group_name = bboss_get_group_name( bboss_groups_get_group( $group_id ) );

		bboss_messages_update_meta( $first_message->id, 'message_users_ids', implode( ',', $message_users_ids ) );

		$wpdb->query( $wpdb->prepare( "INSERT INTO {$bp->messages->table_name_recipients} ( user_id, thread_id, unread_count ) VALUES ( %d, %d, 0 )", $user_id, $group_thread ) );

		bboss_clear_group_thread_cache( $group_thread );

		if ( bboss_is_last_message_group_join_message( $group_thread, $user_id ) ) {
			return;
		}

		remove_action( 'messages_message_sent', 'messages_notification_new_message', 10 );
		remove_action( 'messages_message_sent', 'bp_messages_message_sent_add_notification', 10 );
		$new_reply = bboss_messages_new_message(
			array(
				'thread_id'  => $group_thread,
				'sender_id'  => $user_id,
				'subject'    => false,
				'content'    => '<p> </p>',
				'date_sent'  => $date_sent = bboss_core_current_time(),
				'error_type' => 'wp_error',
				'mark_read'  => true,
			)
		);

		add_action( 'messages_message_sent', 'messages_notification_new_message', 10 );
		add_action( 'messages_message_sent', 'bp_messages_message_sent_add_notification', 10 );

		$last_message = BBoss_Messages_Thread::get_last_message( $group_thread );
		bboss_messages_update_meta( $last_message->id, 'group_message_group_joined', 'yes' );
		bboss_messages_update_meta( $last_message->id, 'group_message_users', 'all' );
		bboss_messages_update_meta( $last_message->id, 'group_message_type', 'open' );
		bboss_messages_update_meta( $last_message->id, 'group_id', $group_id );
		$joined_user = array(
			'user_id' => $user_id,
			'time'    => bboss_core_current_time(),
		);
		bboss_messages_update_meta( $last_message->id, 'group_message_group_joined_users', array( $joined_user ) );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_messages_accept_new_member' ) && ! function_exists( 'bp_group_messages_accept_new_member' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_messages_accept_new_member()}.
	 *
	 * @deprecated Use bboss_group_messages_accept_new_member() instead.
	 */
	function bp_group_messages_accept_new_member( $user_id, $group_id ) {
		return bboss_group_messages_accept_new_member( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add new message to group thread when someone from the group ban.
 *
 * @since BuddyBoss 1.2.9
 *
 * @param int $user_id  User id.
 * @param int $group_id Group id.
 */
function bboss_group_messages_banned_member( $user_id, $group_id ) {

	global $wpdb, $bp;

	$group_thread = (int) bboss_groups_get_groupmeta( (int) $group_id, 'group_message_thread' );

	if ( $group_thread > 0 ) {
		$first_message     = BBoss_Messages_Thread::get_first_message( $group_thread );
		$message_users_ids = bboss_messages_get_meta( $first_message->id, 'message_users_ids', true ); // users list.
		$message_users_ids = explode( ',', $message_users_ids );
		$group_name        = bboss_get_group_name( bboss_groups_get_group( $group_id ) );
		/* translators: %s: group name. */
		$text              = sprintf( __( 'Left "%s" ', 'buddyboss' ), $group_name );
		if ( ( $key = array_search( $user_id, $message_users_ids ) ) !== false ) {
			unset( $message_users_ids[ $key ] );
		}

		bboss_messages_update_meta( $first_message->id, 'message_users_ids', implode( ',', $message_users_ids ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$bp->messages->table_name_recipients} WHERE user_id = %d AND thread_id = %d", $user_id, (int) $group_thread ) );

		bboss_clear_group_thread_cache( $group_thread );

		/**
		 * Fired action after user banned for the message.
		 *
		 * @since BuddyBoss 2.1.4
		 *
		 * @param int $group_thread Group thread ID.
		 * @param int $user_id      User id.
		 * @param int $group_id     Group id.
		 */
		do_action( 'bb_group_messages_banned_member', $group_thread, $user_id, $group_id );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_messages_banned_member' ) && ! function_exists( 'bp_group_messages_banned_member' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_messages_banned_member()}.
	 *
	 * @deprecated Use bboss_group_messages_banned_member() instead.
	 */
	function bp_group_messages_banned_member( $user_id, $group_id ) {
		return bboss_group_messages_banned_member( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add new message to group thread when someone from the group ban.
 *
 * @since BuddyBoss 1.2.9
 *
 * @param int $group_id Group id.
 * @param int $user_id  User id.
 */
function bboss_group_messages_admin_banned_member( $group_id, $user_id ) {

	if ( ! is_admin() ) {
		return;
	}

	global $wpdb, $bp;

	$group_thread = (int) bboss_groups_get_groupmeta( (int) $group_id, 'group_message_thread' );

	if ( $group_thread > 0 ) {
		$first_message     = BBoss_Messages_Thread::get_first_message( $group_thread );
		$message_users_ids = bboss_messages_get_meta( $first_message->id, 'message_users_ids', true ); // users list.
		$message_users_ids = explode( ',', $message_users_ids );
		if ( ( $key = array_search( $user_id, $message_users_ids ) ) !== false ) {
			unset( $message_users_ids[ $key ] );
		}

		bboss_messages_update_meta( $first_message->id, 'message_users_ids', implode( ',', $message_users_ids ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$bp->messages->table_name_recipients} WHERE user_id = %d AND thread_id = %d", $user_id, (int) $group_thread ) );

		bboss_clear_group_thread_cache( $group_thread );

		/**
		 * Fired action after user banned for the message.
		 *
		 * @since BuddyBoss 2.1.4
		 *
		 * @param int $group_thread Group thread ID.
		 * @param int $user_id      User id.
		 * @param int $group_id     Group id.
		 */
		do_action( 'bb_group_messages_banned_member', $group_thread, $user_id, $group_id );

	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_messages_admin_banned_member' ) && ! function_exists( 'bp_group_messages_admin_banned_member' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_messages_admin_banned_member()}.
	 *
	 * @deprecated Use bboss_group_messages_admin_banned_member() instead.
	 */
	function bp_group_messages_admin_banned_member( $group_id, $user_id ) {
		return bboss_group_messages_admin_banned_member( $group_id, $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add new message to group thread when someone from the group unban.
 *
 * @since BuddyBoss 1.2.9
 *
 * @param int $group_id Group id.
 * @param int $user_id  User id.
 */
function bboss_group_messages_unbanned_member( $group_id, $user_id ) {

	global $wpdb, $bp;

	$group_thread = (int) bboss_groups_get_groupmeta( (int) $group_id, 'group_message_thread' );

	if ( $group_thread > 0 ) {

		$first_message     = BBoss_Messages_Thread::get_first_message( $group_thread );
		$message_users_ids = bboss_messages_get_meta( $first_message->id, 'message_users_ids', true ); // users list.
		$message_users_ids = explode( ',', $message_users_ids );
		array_push( $message_users_ids, $user_id );

		bboss_messages_update_meta( $first_message->id, 'message_users_ids', implode( ',', $message_users_ids ) );

		$wpdb->query( $wpdb->prepare( "INSERT INTO {$bp->messages->table_name_recipients} ( user_id, thread_id, unread_count ) VALUES ( %d, %d, 0 )", $user_id, $group_thread ) );

		bboss_clear_group_thread_cache( $group_thread );

		/**
		 * Fired action after user un-banned for the message.
		 *
		 * @since BuddyBoss 2.1.4
		 *
		 * @param int $group_thread Group thread ID.
		 * @param int $user_id      User id.
		 * @param int $group_id     Group id.
		 */
		do_action( 'bb_group_messages_unbanned_member', $group_thread, $user_id, $group_id );

	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_messages_unbanned_member' ) && ! function_exists( 'bp_group_messages_unbanned_member' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_messages_unbanned_member()}.
	 *
	 * @deprecated Use bboss_group_messages_unbanned_member() instead.
	 */
	function bp_group_messages_unbanned_member( $group_id, $user_id ) {
		return bboss_group_messages_unbanned_member( $group_id, $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add member to Group thread when h/she joined the group.
 *
 * @since BuddyBoss 1.3.0
 *
 * @param int $group_id Group id.
 * @param int $user_id  User id.
 */
function bboss_messages_remove_user_to_group_message_thread( $group_id, $user_id ) {

	global $wpdb, $bp;

	if ( true === bboss_disable_group_messages() && bboss_is_active( 'messages' ) ) {

		$group_thread = (int) bboss_groups_get_groupmeta( (int) $group_id, 'group_message_thread' );
		$recipients   = BBoss_Messages_Thread::get_recipients_for_thread( (int) $group_thread );
		$recipients   = wp_list_pluck( $recipients, 'user_id' );

		if ( $group_thread > 0 && in_array( (int) $user_id, $recipients, true ) ) {

			$first_message     = BBoss_Messages_Thread::get_first_message( $group_thread );
			$message_users_ids = bboss_messages_get_meta( $first_message->id, 'message_users_ids', true ); // users list.
			$message_users_ids = explode( ',', $message_users_ids );
			if ( ( $key = array_search( $user_id, $message_users_ids ) ) !== false ) {
				unset( $message_users_ids[ $key ] );
			}

			bboss_messages_update_meta( $first_message->id, 'message_users_ids', implode( ',', $message_users_ids ) );

			if ( bboss_is_last_message_group_left_message( $group_thread, $user_id ) ) {
				return;
			}

			remove_action( 'messages_message_sent', 'messages_notification_new_message', 10 );
			remove_action( 'messages_message_sent', 'bp_messages_message_sent_add_notification', 10 );
			$new_reply = bboss_messages_new_message(
				array(
					'sender_id'  => $user_id,
					'thread_id'  => $group_thread,
					'subject'    => false,
					'content'    => '<p> </p>',
					'date_sent'  => bboss_core_current_time(),
					'error_type' => 'wp_error',
					'mark_read'  => true,
				)
			);
			add_action( 'messages_message_sent', 'messages_notification_new_message', 10 );
			add_action( 'messages_message_sent', 'bp_messages_message_sent_add_notification', 10 );

			$last_message = BBoss_Messages_Thread::get_last_message( $group_thread );
			bboss_messages_update_meta( $last_message->id, 'group_message_group_left', 'yes' );
			bboss_messages_update_meta( $last_message->id, 'group_id', $group_id );
			bboss_messages_update_meta( $last_message->id, 'group_message_users', 'all' );
			bboss_messages_update_meta( $last_message->id, 'group_message_type', 'open' );

			$wpdb->query( $wpdb->prepare( "DELETE FROM {$bp->messages->table_name_recipients} WHERE user_id = %d AND thread_id = %d", $user_id, (int) $group_thread ) );
			$left_user = array(
				'user_id' => $user_id,
				'time'    => bboss_core_current_time(),
			);
			bboss_messages_update_meta( $last_message->id, 'group_message_group_left_users', array( $left_user ) );

			bboss_clear_group_thread_cache( $group_thread );
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_messages_remove_user_to_group_message_thread' ) && ! function_exists( 'bp_messages_remove_user_to_group_message_thread' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_messages_remove_user_to_group_message_thread()}.
	 *
	 * @deprecated Use bboss_messages_remove_user_to_group_message_thread() instead.
	 */
	function bp_messages_remove_user_to_group_message_thread( $group_id, $user_id ) {
		return bboss_messages_remove_user_to_group_message_thread( $group_id, $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add message notification repair list item.
 *
 * @param array $repair_list Repair list.
 *
 * @since BuddyBoss 1.5.0
 * @return array Repair list items.
 */
function bboss_messages_repair_items_unread_count( $repair_list ) {
	$repair_list[] = array(
		'bp-repair-messages-unread-count',
		esc_html__( 'Repair unread messages count', 'buddyboss' ),
		'bboss_messages_admin_repair_unread_messages_count',
	);
	return $repair_list;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_messages_repair_items_unread_count' ) && ! function_exists( 'bp_messages_repair_items_unread_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_messages_repair_items_unread_count()}.
	 *
	 * @deprecated Use bboss_messages_repair_items_unread_count() instead.
	 */
	function bp_messages_repair_items_unread_count( $repair_list ) {
		return bboss_messages_repair_items_unread_count( $repair_list );
	}
}
// @bbwt-com-end compat-layer


/**
 * Repair unread messages count.
 *
 * @since BuddyBoss 1.5.0
 */
function bboss_messages_admin_repair_unread_messages_count() {
	global $wpdb;

	$offset           = isset( $_POST['offset'] ) ? (int) $_POST['offset'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in bp_admin_repair_tools_wrapper_function(), which calls this repair callback.
	$bp               = bboss();
	$recipients_query = $wpdb->prepare( "SELECT DISTINCT thread_id FROM {$bp->messages->table_name_recipients} LIMIT 50 OFFSET %d", $offset ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name from buddypress().
	$recipients       = $wpdb->get_results( $recipients_query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- $recipients_query is $wpdb->prepare()'d above.

	if ( ! empty( $recipients ) ) {
		foreach ( $recipients as $recipient ) {
			$thread_id = (int) $recipient->thread_id;
			if ( ! empty( $thread_id ) ) {
				$is_valid = bboss_messages_is_valid_thread( $thread_id );
				if ( empty( $is_valid ) ) {
					bboss_messages_delete_thread( $thread_id, bboss_loggedin_user_id() );
				}
			}
			$offset ++;
		}
		/* translators: %s: number of message threads updated. */
		$records_updated = sprintf( __( '%s message threads updated successfully.', 'buddyboss' ), bboss_core_number_format( $offset ) );

		return array(
			'status'  => 'running',
			'offset'  => $offset,
			'records' => $records_updated,
		);
	} else {
		return array(
			'status'  => 1,
			'message' => __( 'Repairing unread messages count &hellip; Complete!', 'buddyboss' ),
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_messages_admin_repair_unread_messages_count' ) && ! function_exists( 'bp_messages_admin_repair_unread_messages_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_messages_admin_repair_unread_messages_count()}.
	 *
	 * @deprecated Use bboss_messages_admin_repair_unread_messages_count() instead.
	 */
	function bp_messages_admin_repair_unread_messages_count() {
		return bboss_messages_admin_repair_unread_messages_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Exclude current user and admin user when we open blocked member list.
 *
 * @since BuddyBoss 1.7.6
 *
 * @return string Exclude admin users from message block list.
 */
function bboss_recipients_recipient_get_where_conditions_callback( $where_conditions, $r ) {
	if ( ! empty( $r['exclude_admin_user'] ) ) {
		$where_conditions['exclude_active_users'] = 'r.user_id NOT IN ( ' . implode( ', ', $r['exclude_admin_user'] ) . ' )';
	}
	return $where_conditions;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_recipients_recipient_get_where_conditions_callback' ) && ! function_exists( 'bp_recipients_recipient_get_where_conditions_callback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_recipients_recipient_get_where_conditions_callback()}.
	 *
	 * @deprecated Use bboss_recipients_recipient_get_where_conditions_callback() instead.
	 */
	function bp_recipients_recipient_get_where_conditions_callback( $where_conditions, $r ) {
		return bboss_recipients_recipient_get_where_conditions_callback( $where_conditions, $r );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function will check content is empty or not for the media, document and gif.
 * Return true if content is empty with the media, document and gif object and allow empty content in DB for the media, document and gif.
 *
 * @since BuddyBoss 2.0.4
 *
 * @param bool         $validated_content True if message is valid, false otherwise.
 * @param string       $content           Message content.
 * @param array|object $post              Request object.
 *
 * @return bool
 */
function bboss_check_is_message_content_empty( $validated_content, $content, $post ) {
	if ( ! empty( $post['content'] ) || ! empty( $post['message_content'] ) || ! empty( $content ) ) {
		return true;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_check_is_message_content_empty' ) && ! function_exists( 'bb_check_is_message_content_empty' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_check_is_message_content_empty()}.
	 *
	 * @deprecated Use bboss_check_is_message_content_empty() instead.
	 */
	function bb_check_is_message_content_empty( $validated_content, $content, $post ) {
		return bboss_check_is_message_content_empty( $validated_content, $content, $post );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add nonce for the moderation when click on block member button.
 *
 * @param  array $params Get params.
 *
 * @return array $params Return params.
 */
function bboss_core_get_js_strings_callback( $params ) {
	$params['nonce']['bp_moderation_content_nonce'] = wp_create_nonce( 'bp-moderation-content' );
	$params['current']['message_user_id']           = bboss_loggedin_user_id();

	$archived_threads_ids = array();

	if ( is_user_logged_in() ) {
		$hidden_threads = BBoss_Messages_Thread::get_current_threads_for_user(
			array(
				'fields'                         => 'ids',
				'user_id'                        => bboss_loggedin_user_id(),
				'is_hidden'                      => true,
				'thread_type'                    => 'archived',
				// Same rule as the archived list, so the flag does not count threads the list hides.
				'exclude_disabled_group_threads' => true,
			)
		);

		if ( ! empty( $hidden_threads ) ) {
			$archived_threads_ids = $hidden_threads['threads'];
		}
	}

	$params['archived_threads'] = $archived_threads_ids;

	return $params;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_js_strings_callback' ) && ! function_exists( 'bp_core_get_js_strings_callback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_js_strings_callback()}.
	 *
	 * @deprecated Use bboss_core_get_js_strings_callback() instead.
	 */
	function bp_core_get_js_strings_callback( $params ) {
		return bboss_core_get_js_strings_callback( $params );
	}
}
// @bbwt-com-end compat-layer


/**
 * Register the messages notifications.
 *
 * @since BuddyBoss 1.9.3
 */
function bboss_load_messages_notifications() {
	if ( class_exists( 'BBoss_Messages_Notification' ) ) {
		BBoss_Messages_Notification::instance();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_load_messages_notifications' ) && ! function_exists( 'bb_load_messages_notifications' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_load_messages_notifications()}.
	 *
	 * @deprecated Use bboss_load_messages_notifications() instead.
	 */
	function bb_load_messages_notifications() {
		return bboss_load_messages_notifications();
	}
}
// @bbwt-com-end compat-layer


/**
 * Render the markup for the Messages section of Settings > Notifications.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_messages_screen_notification_settings() {

	if ( bboss_action_variables() ) {
		bboss_do_404();
		return;
	}

	// Bail out if legacy method not enabled.
	if ( false === bboss_enabled_legacy_email_preference() ) {
		return;
	}

	if ( ! $new_messages = bboss_get_user_meta( bboss_displayed_user_id(), 'notification_messages_new_message', true ) ) {
		$new_messages = 'yes';
	} ?>

	<table class="notification-settings" id="messages-notification-settings">
		<thead>
		<tr>
			<th class="icon"></th>
			<th class="title"><?php esc_html_e( 'Messages', 'buddyboss' ); ?></th>
			<th class="yes"><?php esc_html_e( 'Yes', 'buddyboss' ); ?></th>
			<th class="no"><?php esc_html_e( 'No', 'buddyboss' ); ?></th>
		</tr>
		</thead>

		<tbody>
		<tr id="messages-notification-settings-new-message">
			<td></td>
			<td><?php esc_html_e( 'A member sends you a new message', 'buddyboss' ); ?></td>
			<td class="yes">
				<div class="bp-radio-wrap">
					<input type="radio" name="notifications[notification_messages_new_message]" id="notification-messages-new-messages-yes" class="bs-styled-radio" value="yes" <?php checked( $new_messages, 'yes', true ); ?> />
					<label for="notification-messages-new-messages-yes"><span class="bp-screen-reader-text"><?php esc_html_e( 'Yes, send email', 'buddyboss' ); ?></span></label>
				</div>
			</td>
			<td class="no">
				<div class="bp-radio-wrap">
					<input type="radio" name="notifications[notification_messages_new_message]" id="notification-messages-new-messages-no" class="bs-styled-radio" value="no" <?php checked( $new_messages, 'no', true ); ?> />
					<label for="notification-messages-new-messages-no"><span class="bp-screen-reader-text"><?php esc_html_e( 'No, do not send email', 'buddyboss' ); ?></span></label>
				</div>
			</td>
		</tr>

		<?php

		/**
		 * Fires inside the closing </tbody> tag for messages screen notification settings.
		 *
		 * @since BuddyPress 1.0.0
		 */
		do_action( 'messages_screen_notification_settings' );
		?>
		</tbody>
	</table>

	<?php

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_messages_screen_notification_settings' ) && ! function_exists( 'messages_screen_notification_settings' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_messages_screen_notification_settings()}.
	 *
	 * @deprecated Use bboss_messages_screen_notification_settings() instead.
	 */
	function messages_screen_notification_settings() {
		return bboss_messages_screen_notification_settings();
	}
}
// @bbwt-com-end compat-layer


/**
 * Validate the thread is group thread or not.
 *
 * @since BuddyBoss 2.1.4
 *
 * @param int $thread_id Thread ID.
 *
 * @return int
 */
function bboss_messages_validate_groups_thread( $thread_id ) {

	if ( false === bboss_disable_group_messages() ) {
		$first_message           = BBoss_Messages_Thread::get_first_message( $thread_id );
		$group_message_thread_id = bboss_messages_get_meta( $first_message->id, 'group_message_thread_id', true ); // group.
		$message_users           = bboss_messages_get_meta( $first_message->id, 'group_message_users', true ); // all - individual.
		$message_type            = bboss_messages_get_meta( $first_message->id, 'group_message_type', true ); // open - private.
		$message_from            = bboss_messages_get_meta( $first_message->id, 'message_from', true ); // group.

		if ( 'group' === $message_from && $group_message_thread_id && 'all' === $message_users && 'open' === $message_type ) {
			$thread_id = 0;
		}
	}

	return $thread_id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_messages_validate_groups_thread' ) && ! function_exists( 'bb_messages_validate_groups_thread' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_messages_validate_groups_thread()}.
	 *
	 * @deprecated Use bboss_messages_validate_groups_thread() instead.
	 */
	function bb_messages_validate_groups_thread( $thread_id ) {
		return bboss_messages_validate_groups_thread( $thread_id );
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bb_messages_validate_thread', 'bb_messages_validate_groups_thread' );

/**
 * Hide group threads from the message lists while "Group Messages" is disabled.
 *
 * The header dropdown, the Messages sidebar and the inbox screens load their threads with the
 * 'messages' query string, so only those lists change; other callers of the thread query keep
 * group threads (existing-thread lookup on send, user deletion, attachment access checks).
 *
 * @since BuddyBoss 3.6.1
 *
 * @param string|array $querystring        Query string for the current request.
 * @param string       $querystring_object Object the query string is used for.
 *
 * @return string|array
 */
function bboss_messages_exclude_disabled_group_threads_querystring( $querystring, $querystring_object ) {
	if ( 'messages' !== $querystring_object || ! function_exists( 'bboss_disable_group_messages' ) || true === bboss_disable_group_messages() ) {
		return $querystring;
	}

	if ( is_array( $querystring ) ) {
		$querystring['exclude_disabled_group_threads'] = true;
	} else {
		$querystring .= '&exclude_disabled_group_threads=1';
	}

	return $querystring;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_messages_exclude_disabled_group_threads_querystring' ) && ! function_exists( 'bb_messages_exclude_disabled_group_threads_querystring' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_messages_exclude_disabled_group_threads_querystring()}.
	 *
	 * @deprecated Use bboss_messages_exclude_disabled_group_threads_querystring() instead.
	 */
	function bb_messages_exclude_disabled_group_threads_querystring( $querystring, $querystring_object ) {
		return bboss_messages_exclude_disabled_group_threads_querystring( $querystring, $querystring_object );
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bp_ajax_querystring', 'bb_messages_exclude_disabled_group_threads_querystring', 20, 2 );

/**
 * Display the html for the notification preferences actions.
 *
 * @since BuddyBoss 2.1.4
 *
 * @return void
 */
function bboss_messages_compose_action_sub_nav() {
	?>
	<div class="bb_more_options message-action-options">
		<a href="#" class="bb_more_options_action" data-action="more_options" aria-label="<?php esc_attr_e( 'More options', 'buddyboss' ); ?>">
			<i class="bb-icon-f bb-icon-ellipsis-h"></i>
			<span class="bp-screen-reader-text"><?php esc_html_e( 'More options', 'buddyboss' ); ?></span>
		</a>
		<ul class="bb_more_options_list message_action__list">
			<li class="archived-messages">
				<a href="<?php bboss_messages_archived_url(); ?>" class="archived-page" data-action="more_options"><?php echo esc_html__( 'Archived messages', 'buddyboss' ); ?></a>
			</li>
			<?php
			if ( bboss_is_user_messages() && bboss_is_active( 'notifications' ) ) {
				$settings_slug = function_exists( 'bboss_get_settings_slug' ) ? bboss_get_settings_slug() : 'settings';
				$settings_link = bboss_core_get_user_domain( bboss_loggedin_user_id() ) . $settings_slug . '/notifications/';
				$class         = function_exists( 'bboss_enabled_legacy_email_preference' ) && false === bboss_enabled_legacy_email_preference() ? 'notification_preferences' : 'email_preferences';
				$title         = function_exists( 'bboss_enabled_legacy_email_preference' ) && false === bboss_enabled_legacy_email_preference() ? __( 'Notification preferences', 'buddyboss' ) : __( 'Email preferences', 'buddyboss' );
				?>
				<li class="<?php echo esc_attr( $class ); ?>">
					<a href="<?php echo esc_url( $settings_link ); ?>" data-action="more_options"><?php echo esc_html( $title ); ?></a>
				</li>
			<?php } ?>
		</ul>
	</div>
	<?php
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_messages_compose_action_sub_nav' ) && ! function_exists( 'bb_messages_compose_action_sub_nav' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_messages_compose_action_sub_nav()}.
	 *
	 * @deprecated Use bboss_messages_compose_action_sub_nav() instead.
	 */
	function bb_messages_compose_action_sub_nav() {
		return bboss_messages_compose_action_sub_nav();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bb_nouveau_after_nav_link_compose-action', 'bb_messages_compose_action_sub_nav' );

/**
 * Function to exclude the archived notification for messages.
 *
 * @since BuddyBoss 2.1.4
 *
 * @param array $where_conditions Where clause to get notifications.
 * @param array $args             Parsed arguments to get notifications.
 *
 * @return array
 */
function bboss_messages_hide_archived_notifications( $where_conditions, $args ) {
	global $wpdb, $bp;

	if ( is_user_logged_in() ) {

		// The user_id.
		if ( ! empty( $args['user_id'] ) ) {
			$user_id_in = implode( ',', wp_parse_id_list( $args['user_id'] ) );
		} else {
			$user_id_in = bboss_loggedin_user_id();
		}

		$messages_query = $wpdb->prepare( "SELECT DISTINCT m.id FROM {$bp->messages->table_name_recipients} r INNER JOIN {$bp->messages->table_name_messages} m ON m.thread_id = r.thread_id WHERE r.user_id IN ({$user_id_in}) AND r.is_deleted = %d AND r.is_hidden = %d", 0, 1 );

		$where_conditions['archived_exclude'] = "( item_id NOT IN ({$messages_query}) OR component_name = 'messages' )";
	}

	return $where_conditions;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_messages_hide_archived_notifications' ) && ! function_exists( 'bb_messages_hide_archived_notifications' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_messages_hide_archived_notifications()}.
	 *
	 * @deprecated Use bboss_messages_hide_archived_notifications() instead.
	 */
	function bb_messages_hide_archived_notifications( $where_conditions, $args ) {
		return bboss_messages_hide_archived_notifications( $where_conditions, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether the current request is a save of the legacy delayed-email settings form.
 *
 * No settings form shipped with the plugin posts `time_delay_email_notification` with the
 * `bp-notifications-options` nonce any more. This stays as a guarded entry point for legacy
 * or third-party forms that still print that nonce. A POST that carries the field without a valid nonce is not a settings save,
 * so it must not change the digest schedule.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return bool True when the request posts the delay field with a valid nonce.
 */
function bboss_messages_is_delay_settings_save_request() {
	if ( ! isset( $_POST['time_delay_email_notification'], $_POST['_wpnonce'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return false;
	}

	return (bool) wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'bp-notifications-options' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_messages_is_delay_settings_save_request' ) && ! function_exists( 'bb_messages_is_delay_settings_save_request' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_messages_is_delay_settings_save_request()}.
	 *
	 * @deprecated Use bboss_messages_is_delay_settings_save_request() instead.
	 */
	function bb_messages_is_delay_settings_save_request() {
		return bboss_messages_is_delay_settings_save_request();
	}
}
// @bbwt-com-end compat-layer


/**
 * Schedule an event on change notification settings.
 *
 * Only a legacy or third-party form that posts `time_delay_email_notification` together with
 * a valid `bp-notifications-options` nonce reaches the rescheduling; no shipped form does.
 *
 * @since BuddyBoss 2.1.4
 * @since BuddyBoss 3.8.3 Runs only for a request with a valid `bp-notifications-options` nonce.
 */
function bboss_schedule_event_on_update_notification_settings() {

	if ( true === bboss_enabled_legacy_email_preference() || ! bboss_current_user_can( 'bp_moderate' ) || ! bboss_messages_is_delay_settings_save_request() ) {
		return;
	}

	$old_scheduled_time                  = bboss_get_delay_email_notifications_time();
	$new_scheduled_time                  = (int) sanitize_text_field( wp_unslash( $_POST['time_delay_email_notification'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- isset and nonce checked in bb_messages_is_delay_settings_save_request().
	$is_enabled_delay_notification_after = isset( $_POST['delay_email_notification'] ) ? sanitize_text_field( wp_unslash( $_POST['delay_email_notification'] ) ) : false; // phpcs:ignore WordPress.Security.NonceVerification.Missing

	if (
		! empty( $old_scheduled_time ) &&
		(
			( $is_enabled_delay_notification_after && $old_scheduled_time !== $new_scheduled_time ) ||
			( ! $is_enabled_delay_notification_after )
		)
	) {
		$old_schedule_found = bboss_get_delay_notification_time_by_minutes( $old_scheduled_time );
		// Un-schedule the scheduled event.
		if ( ! empty( $old_schedule_found ) ) {
			$timestamp = wp_next_scheduled( 'bb_digest_email_notifications_hook' );
			if ( $timestamp ) {
				wp_unschedule_event( $timestamp, 'bb_digest_email_notifications_hook' );
			}
		}
	}

	if ( $is_enabled_delay_notification_after ) {

		$new_schedule_found = bboss_get_delay_notification_time_by_minutes( $new_scheduled_time );
		// Schedule an action if it's not already scheduled.
		if ( ! empty( $new_schedule_found ) ) {
			bboss_core_schedule_cron( 'digest_email_notifications', 'bboss_digest_message_email_notifications', $new_schedule_found['schedule_key'] );
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_schedule_event_on_update_notification_settings' ) && ! function_exists( 'bb_schedule_event_on_update_notification_settings' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_schedule_event_on_update_notification_settings()}.
	 *
	 * @deprecated Use bboss_schedule_event_on_update_notification_settings() instead.
	 */
	function bb_schedule_event_on_update_notification_settings() {
		return bboss_schedule_event_on_update_notification_settings();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_init', 'bb_schedule_event_on_update_notification_settings', 2 );

/**
 * Re-create the delayed message email event when it is missing.
 *
 * With delayed emails on, new-message emails are only sent by this event, so a site
 * without it sends none. Saving the Settings 2.0 Messages panel from 3.0.0 until 3.6.2 removed
 * the event without re-adding it, and nothing repaired it on upgrade. This checks on every
 * load and schedules the event only when none exists, so an existing schedule is never
 * changed. Only the root blog, where the delay settings live, gets the event.
 *
 * Runs on `bp_init` priority 11: the BuddyBoss cron intervals are registered on `bp_init`
 * priority 10, and wp_schedule_event() rejects an unknown recurrence. The event is scheduled
 * directly rather than through bboss_core_schedule_cron(), so the BBoss_Core_Cron singleton is not
 * built earlier than on release, which would start scheduling unrelated declared crons.
 *
 * @since BuddyBoss 3.6.2
 * @since BuddyBoss 3.8.3 Skips only for a delay settings save that carries a valid nonce.
 */
function bboss_messages_maybe_schedule_digest_email_notifications() {

	// The settings live on the root blog and the save paths only (un)schedule there. On a
	// network-activated multisite, an event on a subsite would process the same global
	// messages and never be removed when the delay is turned off.
	if ( ! bboss_is_root_blog() ) {
		return;
	}

	// A legacy settings save schedules or removes the event itself in this request
	// (bb_schedule_event_on_update_notification_settings()), and the option still holds
	// the old value until that save runs — so leave this request to it. A POST without the
	// settings nonce is not a save and does not skip the repair.
	if ( bboss_messages_is_delay_settings_save_request() ) {
		return;
	}

	if ( wp_next_scheduled( 'bb_digest_email_notifications_hook' ) ) {
		return;
	}

	if ( ! function_exists( 'bboss_check_delay_email_notification' ) || ! bboss_check_delay_email_notification() ) {
		return;
	}

	$schedule = bboss_get_delay_notification_time_by_minutes( bboss_get_delay_email_notifications_time() );
	if ( empty( $schedule['schedule_key'] ) ) {
		return;
	}

	// The same per-hook veto BP_Core_Cron::schedule() applies to declared crons.
	if ( ! apply_filters( 'bp_core_cron_schedule_bb_digest_email_notifications_hook', true ) ) {
		return;
	}

	wp_schedule_event( time(), $schedule['schedule_key'], 'bb_digest_email_notifications_hook' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_messages_maybe_schedule_digest_email_notifications' ) && ! function_exists( 'bb_messages_maybe_schedule_digest_email_notifications' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_messages_maybe_schedule_digest_email_notifications()}.
	 *
	 * @deprecated Use bboss_messages_maybe_schedule_digest_email_notifications() instead.
	 */
	function bb_messages_maybe_schedule_digest_email_notifications() {
		return bboss_messages_maybe_schedule_digest_email_notifications();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_init', 'bb_messages_maybe_schedule_digest_email_notifications', 11 );

/**
 * Record when delayed message emails are turned off and back on.
 *
 * While the delay is off, every new message is emailed at once and that email does not mark
 * the message as sent for the digest. When the delay is turned back on, the save paths schedule
 * the digest event to run straight away, and it looks back one whole delay window — so it would
 * email those messages a second time (up to a day of them with the 24 hour delay).
 * bboss_digest_message_email_notifications() skips messages sent inside the last off period these
 * two markers bound. Messages sent before the delay was turned off were never emailed, so they
 * stay eligible.
 *
 * Hooked to the option update, so every save path (Settings 2.0, legacy settings, direct
 * bboss_update_option() calls) is covered, and it only fires when the stored value changes. The
 * values are compared through the same filter bboss_delay_email_notifications_enabled() applies,
 * so nothing is recorded when a site forces the delay on or off with that filter.
 *
 * @since BuddyBoss 3.6.2
 *
 * @param mixed $old_value Previous value of the delay option.
 * @param mixed $value     New value of the delay option.
 */
function bboss_messages_record_delay_email_notification_change( $old_value, $value ) {
	/** This filter is documented in bboss-notifications/bboss-notifications-functions.php */
	$was_enabled = (bool) apply_filters( 'bb_delay_email_notifications_enabled', $old_value );
	/** This filter is documented in bboss-notifications/bboss-notifications-functions.php */
	$is_enabled = (bool) apply_filters( 'bb_delay_email_notifications_enabled', $value );

	if ( $was_enabled === $is_enabled ) {
		return;
	}

	bboss_update_option( $is_enabled ? 'bb_delay_email_notification_enabled_at' : 'bb_delay_email_notification_disabled_at', bboss_core_current_time() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_messages_record_delay_email_notification_change' ) && ! function_exists( 'bb_messages_record_delay_email_notification_change' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_messages_record_delay_email_notification_change()}.
	 *
	 * @deprecated Use bboss_messages_record_delay_email_notification_change() instead.
	 */
	function bb_messages_record_delay_email_notification_change( $old_value, $value ) {
		return bboss_messages_record_delay_email_notification_change( $old_value, $value );
	}
}
// @bbwt-com-end compat-layer

add_action( 'update_option_delay_email_notification', 'bb_messages_record_delay_email_notification_change', 10, 2 );

/**
 * Record the off edge when the delay option is stored for the first time.
 *
 * Until the delay option is first saved it is absent and defaults to on, so the save that
 * turns the delay off adds the option instead of updating it and the update hook never fires.
 * Without this, bboss_digest_message_email_notifications() would treat everything before the delay
 * was turned back on as off, and skip messages that were still waiting for the digest.
 *
 * @since BuddyBoss 3.6.2
 *
 * @param string $option Option name.
 * @param mixed  $value  Value of the added option.
 */
function bboss_messages_record_delay_email_notification_added( $option, $value ) {
	// The missing option reads as on (see bb_delay_email_notifications_enabled()).
	bboss_messages_record_delay_email_notification_change( 1, $value );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_messages_record_delay_email_notification_added' ) && ! function_exists( 'bb_messages_record_delay_email_notification_added' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_messages_record_delay_email_notification_added()}.
	 *
	 * @deprecated Use bboss_messages_record_delay_email_notification_added() instead.
	 */
	function bb_messages_record_delay_email_notification_added( $option, $value ) {
		return bboss_messages_record_delay_email_notification_added( $option, $value );
	}
}
// @bbwt-com-end compat-layer

add_action( 'add_option_delay_email_notification', 'bb_messages_record_delay_email_notification_added', 10, 2 );

/**
 * Prepare the email notification content.
 *
 * @since BuddyBoss 2.1.4
 * @since BuddyBoss 3.6.2 Sends nothing while delayed emails are not in effect, and skips
 *                              messages sent while the delay was last turned off.
 */
function bboss_digest_message_email_notifications() {
	global $wpdb;

	// The digest only replaces the immediate new-message emails while delayed emails are in
	// effect — the check messages_notification_new_message() and the group senders use to
	// stand down. Otherwise (legacy preferences, delay off, Notifications component off) the
	// immediate email has already been sent, and an event left scheduled would send it again.
	if ( ! function_exists( 'bboss_check_delay_email_notification' ) || ! bboss_check_delay_email_notification() ) {
		return;
	}

	$bp_prefix = bboss_core_get_table_prefix();

	// Get all defined time.
	$db_delay_time = bboss_get_delay_email_notifications_time();

	if ( ! empty( $db_delay_time ) ) {
		$get_delay_time_array = bboss_get_delay_notification_time_by_minutes( $db_delay_time );

		if ( ! empty( $get_delay_time_array ) && $db_delay_time === $get_delay_time_array['value'] ) {

			$current_date = bboss_core_current_time();
			$start_date   = wp_date( 'Y-m-d H:i:s', strtotime( $current_date . ' -' . $db_delay_time . ' minutes' ), new DateTimeZone( 'UTC' ) );

			// Skip messages sent while the delay was last turned off: they were emailed at once.
			// Without an off marker (turned off before the markers existed) the whole time before
			// it was turned back on counts as off. All values are UTC 'Y-m-d H:i:s', so string
			// comparison orders them, and the fragment holds only prepared datetimes.
			$off_period_sql = '';
			$enabled_at     = (string) bboss_get_option( 'bb_delay_email_notification_enabled_at', '' );
			if ( '' !== $enabled_at && $enabled_at > $start_date ) {
				$disabled_at    = (string) bboss_get_option( 'bb_delay_email_notification_disabled_at', '' );
				$off_start      = ( '' !== $disabled_at && $disabled_at <= $enabled_at ) ? $disabled_at : '1970-01-01 00:00:00';
				$off_period_sql = $wpdb->prepare( ' AND ( m.date_sent < %s OR m.date_sent >= %s )', $off_start, $enabled_at );
			}

			$results = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT m.*, r.user_id, r.unread_count FROM `{$bp_prefix}bp_messages_messages` AS m LEFT JOIN `{$bp_prefix}bp_messages_recipients` AS r ON m.thread_id = r.thread_id LEFT JOIN `{$bp_prefix}bp_messages_meta` AS meta1 ON ( m.id = meta1.message_id AND meta1.meta_key = 'bb_sent_digest_email' ) WHERE m.date_sent >= %s AND m.date_sent <= %s AND r.unread_count > %d AND r.is_deleted = %d AND m.sender_id != r.user_id AND r.is_hidden = %d AND meta1.message_id IS NULL{$off_period_sql} ORDER BY m.thread_id, m.id ASC",
					$start_date,
					$current_date,
					0,
					0,
					0
				)
			);

			$threads = array();
			if ( ! empty( $results ) ) {
				foreach ( $results as $unread_message ) {

					// Check the message for group joined.
					$is_left_message = bboss_messages_get_meta( $unread_message->id, 'group_message_group_joined' );
					if ( 'yes' === $is_left_message ) {
						continue;
					}

					// Check the message for group left.
					$is_left_message = bboss_messages_get_meta( $unread_message->id, 'group_message_group_left' );
					if ( 'yes' === $is_left_message ) {
						continue;
					}

					if ( $unread_message->sender_id === $unread_message->user_id ) {
						continue;
					}

					$threads[ $unread_message->thread_id ]['thread_id'] = $unread_message->thread_id;

					// Set messages.
					$threads[ $unread_message->thread_id ]['recipients'][ $unread_message->user_id ][] = array(
						'message_id'    => $unread_message->id,
						'sender_id'     => $unread_message->sender_id,
						'recipients_id' => $unread_message->user_id,
						'message'       => $unread_message->message,
						'subject'       => $unread_message->subject,
						'thread_id'     => $unread_message->thread_id,
					);

					// Save meta to sent unread digest email notifications.
					bboss_messages_update_meta( $unread_message->id, 'bb_sent_digest_email', 'yes' );
				}
			}

			if ( ! empty( $threads ) ) {
				add_filter( 'bp_xprofile_get_hidden_field_types_for_user', 'bb_bypass_name_privacy_for_admin', 10, 3 );
				foreach ( $threads as $thread ) {

					if ( empty( $thread['recipients'] ) ) {
						continue;
					}

					// check if it has enough recipients to use batch emails.
					$min_count_recipients = function_exists( 'bboss_email_queue_has_min_count' ) && bboss_email_queue_has_min_count( (array) $thread['recipients'] );

					if ( function_exists( 'bboss_is_email_queue' ) && bboss_is_email_queue() && $min_count_recipients ) {
						global $bb_background_updater;

						$chunk_recipient_array = array_chunk( $thread['recipients'], bboss_get_email_queue_min_count() );

						if ( ! empty( $chunk_recipient_array ) ) {
							foreach ( $chunk_recipient_array as $chunk_recipient ) {
								$bb_background_updater->data(
									array(
										'type'     => 'email',
										'group'    => 'digest_email_messages',
										'data_id'  => $thread['thread_id'],
										'priority' => 5,
										'callback' => 'bboss_render_digest_messages_template',
										'args'     => array(
											$chunk_recipient,
											$thread['thread_id'],
										),
									),
								);
								$bb_background_updater->save();
							}
							$bb_background_updater->dispatch();
						}
					} else {
						bboss_render_digest_messages_template( $thread['recipients'], $thread['thread_id'] );
					}
				}
				remove_filter( 'bp_xprofile_get_hidden_field_types_for_user', 'bb_bypass_name_privacy_for_admin', 10, 3 );
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_digest_message_email_notifications' ) && ! function_exists( 'bb_digest_message_email_notifications' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_digest_message_email_notifications()}.
	 *
	 * @deprecated Use bboss_digest_message_email_notifications() instead.
	 */
	function bb_digest_message_email_notifications() {
		return bboss_digest_message_email_notifications();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bb_digest_email_notifications_hook', 'bb_digest_message_email_notifications' );

/**
 * Function will fetch only those message recipients which is available in groups.
 * .
 * @since BuddyBoss 2.1.4
 *
 * @param $sql
 * @param $r
 *
 * @return string
 */
function bboss_recipients_recipient_get_join_sql_with_group_members( $sql, $r ) {
	global $wpdb;
	$sql .= ' JOIN ' . $wpdb->base_prefix . 'bp_groups_members gm ON ( gm.user_id = r.user_id )';
	return $sql;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_recipients_recipient_get_join_sql_with_group_members' ) && ! function_exists( 'bb_recipients_recipient_get_join_sql_with_group_members' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_recipients_recipient_get_join_sql_with_group_members()}.
	 *
	 * @deprecated Use bboss_recipients_recipient_get_join_sql_with_group_members() instead.
	 */
	function bb_recipients_recipient_get_join_sql_with_group_members( $sql, $r ) {
		return bboss_recipients_recipient_get_join_sql_with_group_members( $sql, $r );
	}
}
// @bbwt-com-end compat-layer


/**
 * Clear group message thread cache based on thread id.
 *
 * @since BuddyBoss 2.5.50
 *
 * @param int $thread_id Message thread id.
 *
 * @return void
 */
function bboss_clear_group_thread_cache( $thread_id ) {
	if ( ! $thread_id ) {
		return;
	}

	wp_cache_delete( "{$thread_id}99999999", 'bp_messages_threads' );
	bboss_messages_delete_thread_paginated_messages_cache( $thread_id );
	wp_cache_delete( 'thread_recipients_' . $thread_id, 'bp_messages' );
	bboss_core_reset_incrementor( 'bp_messages' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_clear_group_thread_cache' ) && ! function_exists( 'bb_clear_group_thread_cache' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_clear_group_thread_cache()}.
	 *
	 * @deprecated Use bboss_clear_group_thread_cache() instead.
	 */
	function bb_clear_group_thread_cache( $thread_id ) {
		return bboss_clear_group_thread_cache( $thread_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to bypass the name privacy for admin.
 *
 * Only a viewer that resolves to a real administrator account lifts the hidden levels. Every other
 * viewer - an anonymous one, the bboss_core_guest_viewer_id() sentinel, or an ID with no user row -
 * leaves them exactly as the caller computed them: this is a privacy filter, so "we could not
 * establish who is looking" has to mean "hide", never "show everything".
 *
 * @since BuddyBoss 2.7.00
 *
 * @since BuddyBoss 3.5.0 An empty, anonymous or unresolvable viewer no longer clears the
 *        hidden levels.
 *
 * @param array $hidden_levels     Hidden levels.
 * @param int   $displayed_user_id Displayed user id.
 * @param int   $current_user_id   Current user id. May be 0 for an anonymous request or
 *                                 bboss_core_guest_viewer_id() for an explicitly public resolution.
 *
 * @return array
 */
function bboss_bypass_name_privacy_for_admin( $hidden_levels, $displayed_user_id, $current_user_id ) {
	$current_user_id = (int) $current_user_id;

	// No viewer to test. bb_core_guest_viewer_id() is a sentinel, not a user row, so get_userdata()
	// would return false for it and never identify an administrator.
	if (
		empty( $current_user_id ) ||
		( function_exists( 'bboss_core_guest_viewer_id' ) && bboss_core_guest_viewer_id() === $current_user_id )
	) {
		return $hidden_levels;
	}

	$current_user_data = get_userdata( $current_user_id );

	// A deleted or never-existing ID: get_userdata() returns false, and reading ->roles off it is a
	// PHP 8 TypeError in the in_array() below.
	if ( empty( $current_user_data ) || ! is_array( $current_user_data->roles ) ) {
		return $hidden_levels;
	}

	if ( in_array( 'administrator', $current_user_data->roles, true ) ) {
		$hidden_levels = array();
	}

	return $hidden_levels;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bypass_name_privacy_for_admin' ) && ! function_exists( 'bb_bypass_name_privacy_for_admin' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bypass_name_privacy_for_admin()}.
	 *
	 * @deprecated Use bboss_bypass_name_privacy_for_admin() instead.
	 */
	function bb_bypass_name_privacy_for_admin( $hidden_levels, $displayed_user_id, $current_user_id ) {
		return bboss_bypass_name_privacy_for_admin( $hidden_levels, $displayed_user_id, $current_user_id );
	}
}
// @bbwt-com-end compat-layer

