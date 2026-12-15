<?php
/**
 * Filters related to the Activity Feeds component.
 *
 * @package BuddyBoss\Activity
 * @since BuddyPress 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/* Filters *******************************************************************/

// Apply WordPress defined filters.
add_filter( 'bp_get_activity_action', 'bp_activity_filter_kses', 1 );
add_filter( 'bp_get_activity_content_body', 'bp_activity_filter_kses', 1 );
add_filter( 'bp_get_activity_content', 'bp_activity_filter_kses', 1 );
add_filter( 'bp_get_activity_parent_content', 'bp_activity_filter_kses', 1 );
add_filter( 'bp_get_activity_latest_update', 'bp_activity_filter_kses', 1 );
add_filter( 'bp_get_activity_latest_update_excerpt', 'bp_activity_filter_kses', 1 );
add_filter( 'bp_get_activity_feed_item_description', 'bp_activity_filter_kses', 1 );
add_filter( 'bp_activity_content_before_save', 'bp_activity_filter_kses', 1 );
add_filter( 'bp_activity_action_before_save', 'bp_activity_filter_kses', 1 );
add_filter( 'bp_activity_latest_update_content', 'bp_activity_filter_kses', 1 );
add_filter( 'bp_activity_comment_content', 'bp_activity_filter_kses', 1 );

add_filter( 'bp_get_activity_action', 'force_balance_tags' );
add_filter( 'bp_get_activity_content_body', 'force_balance_tags' );
add_filter( 'bp_get_activity_content', 'force_balance_tags' );
add_filter( 'bp_get_activity_latest_update', 'force_balance_tags' );
add_filter( 'bp_get_activity_latest_update_excerpt', 'force_balance_tags' );
add_filter( 'bp_get_activity_feed_item_description', 'force_balance_tags' );
add_filter( 'bp_activity_content_before_save', 'force_balance_tags' );
add_filter( 'bp_activity_action_before_save', 'force_balance_tags' );

if ( function_exists( 'wp_encode_emoji' ) ) {
	add_filter( 'bp_activity_content_before_save', 'wp_encode_emoji' );
}

add_filter( 'bp_activity_mentioned_users', 'bp_find_mentions_by_at_sign', 10, 2 );

add_filter( 'bp_get_activity_action', 'wptexturize' );
add_filter( 'bp_get_activity_content_body', 'wptexturize' );
add_filter( 'bp_get_activity_content', 'wptexturize' );
add_filter( 'bp_get_activity_parent_content', 'wptexturize' );
add_filter( 'bp_get_activity_latest_update', 'wptexturize' );
add_filter( 'bp_get_activity_latest_update_excerpt', 'wptexturize' );
add_filter( 'bp_activity_get_embed_excerpt', 'wptexturize' );

add_filter( 'bp_get_activity_action', 'convert_smilies' );
add_filter( 'bp_get_activity_content_body', 'convert_smilies' );
add_filter( 'bp_get_activity_content', 'convert_smilies' );
add_filter( 'bp_get_activity_parent_content', 'convert_smilies' );
add_filter( 'bp_get_activity_latest_update', 'convert_smilies' );
add_filter( 'bp_get_activity_latest_update_excerpt', 'convert_smilies' );
add_filter( 'bp_activity_get_embed_excerpt', 'convert_smilies' );

add_filter( 'bp_get_activity_action', 'convert_chars' );
add_filter( 'bp_get_activity_content_body', 'convert_chars' );
add_filter( 'bp_get_activity_content', 'convert_chars' );
add_filter( 'bp_get_activity_parent_content', 'convert_chars' );
add_filter( 'bp_get_activity_latest_update', 'convert_chars' );
add_filter( 'bp_get_activity_latest_update_excerpt', 'convert_chars' );
add_filter( 'bp_activity_get_embed_excerpt', 'convert_chars' );

add_filter( 'bp_get_activity_action', 'wpautop' );
add_filter( 'bp_get_activity_content_body', 'wpautop' );
add_filter( 'bp_get_activity_content', 'wpautop' );
add_filter( 'bp_get_activity_feed_item_description', 'wpautop' );
add_filter( 'bp_activity_get_embed_excerpt', 'wpautop' );

add_filter( 'bp_get_activity_action', 'make_clickable', 9 );
add_filter( 'bp_get_activity_content_body', 'make_clickable', 9 );
add_filter( 'bp_get_activity_content', 'make_clickable', 9 );
add_filter( 'bp_get_activity_parent_content', 'make_clickable', 9 );
add_filter( 'bp_get_activity_latest_update', 'make_clickable', 9 );
add_filter( 'bp_get_activity_latest_update_excerpt', 'make_clickable', 9 );
add_filter( 'bp_get_activity_feed_item_description', 'make_clickable', 9 );
add_filter( 'bp_activity_get_embed_excerpt', 'make_clickable', 9 );

add_filter( 'bp_acomment_name', 'stripslashes_deep', 5 );
add_filter( 'bp_get_activity_action', 'stripslashes_deep', 5 );
add_filter( 'bp_get_activity_content', 'stripslashes_deep', 5 );
add_filter( 'bp_get_activity_content_body', 'stripslashes_deep', 5 );
add_filter( 'bp_get_activity_parent_content', 'stripslashes_deep', 5 );
add_filter( 'bp_get_activity_latest_update', 'stripslashes_deep', 5 );
add_filter( 'bp_get_activity_latest_update_excerpt', 'stripslashes_deep', 5 );
add_filter( 'bp_get_activity_feed_item_description', 'stripslashes_deep', 5 );

add_filter( 'bp_activity_primary_link_before_save', 'esc_url_raw' );

// Apply BuddyPress-defined filters.
add_filter( 'bp_get_activity_content', 'bp_activity_make_nofollow_filter' );
add_filter( 'bp_get_activity_content_body', 'bp_activity_make_nofollow_filter' );
add_filter( 'bp_get_activity_parent_content', 'bp_activity_make_nofollow_filter' );
add_filter( 'bp_get_activity_latest_update', 'bp_activity_make_nofollow_filter' );
add_filter( 'bp_get_activity_latest_update_excerpt', 'bp_activity_make_nofollow_filter' );
add_filter( 'bp_get_activity_feed_item_description', 'bp_activity_make_nofollow_filter' );
add_filter( 'bp_activity_new_at_mention_permalink', 'bp_activity_new_at_mention_permalink', 11, 3 );

add_filter( 'pre_comment_content', 'bp_activity_at_name_filter' );
add_filter( 'the_content', 'bp_activity_at_name_filter' );
add_filter( 'bp_activity_get_embed_excerpt', 'bp_activity_at_name_filter' );
add_filter( 'bp_activity_comment_content', 'bp_activity_at_name_filter' );

add_filter( 'bp_get_activity_parent_content', 'bp_create_excerpt' );

add_filter( 'bp_get_activity_content_body', 'bp_activity_truncate_entry', 5 );
add_filter( 'bp_get_activity_content', 'bp_activity_truncate_entry', 5 );

add_filter( 'bp_get_total_favorite_count_for_user', 'bp_core_number_format' );
add_filter( 'bp_get_total_mention_count_for_user', 'bp_core_number_format' );

add_filter( 'bp_activity_get_embed_excerpt', 'bp_activity_embed_excerpt_onclick_location_filter', 9 );
// add_filter( 'bp_after_has_activities_parse_args', 'bp_activity_display_all_types_on_just_me' );

add_filter( 'bp_get_activity_content_body', 'bp_activity_link_preview', 20, 2 );
add_action( 'bp_has_activities', 'bp_activity_has_activity_filter', 10, 2 );
add_action( 'bp_has_activities', 'bp_activity_has_media_activity_filter', 10, 2 );
add_action( 'bp_activity_after_delete', 'bb_activity_delete_link_review_attachment', 10, 1 );

/* Actions *******************************************************************/

// At-name filter.
add_action( 'bp_activity_before_save', 'bp_activity_at_name_filter_updates' );

// Activity feed moderation.
add_action( 'bp_activity_before_save', 'bp_activity_check_moderation_keys', 2, 1 );
add_action( 'bp_activity_before_save', 'bp_activity_check_blacklist_keys', 2, 1 );

// Activity link preview
add_action( 'bp_activity_after_save', 'bp_activity_save_link_data', 2, 1 );
add_action( 'bp_activity_after_save', 'bp_activity_update_comment_privacy', 3 );

// Remove Activity if uncheck the options from the backend BuddyBoss > Settings > Activity > Posts in Activity Feed >BuddyBoss Platform
add_action( 'bp_activity_before_save', 'bp_activity_remove_platform_updates', 999, 1 );

add_action( 'bp_media_add', 'bp_activity_media_add', 9 );
add_filter( 'bp_media_add_handler', 'bp_activity_create_parent_media_activity', 9 );
add_filter( 'bp_media_add_handler', 'bp_activity_edit_update_media', 10 );

// @bbwt-com-start addons-media
add_action( 'bp_video_add', 'bp_activity_video_add', 9 );
add_filter( 'bp_video_add_handler', 'bp_activity_create_parent_video_activity', 9 );
add_filter( 'bp_video_add_handler', 'bp_activity_edit_update_video', 10 );

add_action( 'bp_document_add', 'bp_activity_document_add', 9 );
add_filter( 'bp_document_add_handler', 'bp_activity_create_parent_document_activity', 9 );
add_filter( 'bp_document_add_handler', 'bp_activity_edit_update_document', 10 );
// @bbwt-com-end addons-media

// Temporary filter to remove edit button on popup until we fully make compatible on edit everywhere in popup/reply/comment.
add_filter( 'bb_nouveau_get_activity_entry_bubble_buttons', 'bp_nouveau_remove_edit_activity_entry_buttons', 999, 2 );

// Obey BuddyBoss commenting rules.
add_filter( 'bp_activity_can_comment', 'bb_activity_has_comment_access' );

// Obey BuddyBoss comment reply rules.
add_filter( 'bp_activity_can_comment_reply', 'bb_activity_has_comment_reply_access', 10, 2 );

// Adjust parent ID for max-depth activity comment replies to maintain threading depth limit.
add_filter( 'bb_activity_new_comment_pre_validate', 'bb_adjust_activity_comment_threading_parent' );

// Add max-depth class to the last threaded level UL element.
add_filter( 'bb_activity_recurse_comments_start_ul', 'bb_add_max_depth_class_to_comment_ul' );

// Filter for comment meta button.
add_filter( 'bp_nouveau_get_activity_comment_buttons', 'bb_remove_discussion_comment_reply_button', 10, 3 );

// Filter check content empty or not for the media, document and GIF data.
add_filter( 'bb_is_activity_content_empty', 'bb_check_is_activity_content_empty' );

// Load Activity Notifications.
add_action( 'bp_activity_includes', 'bb_load_activity_notifications' );

// Remove deleted members link from mention for activity/comment.
add_filter( 'bp_get_activity_content', 'bb_mention_remove_deleted_users_link', 20, 1 );
add_filter( 'bp_get_activity_content_body', 'bb_mention_remove_deleted_users_link', 20, 1 );
add_filter( 'bp_activity_comment_content', 'bb_mention_remove_deleted_users_link', 20, 1 );
add_filter( 'comment_max_links_url', 'bb_moderation_remove_mention_count', 10, 3 );

add_action( 'edit_post', 'bb_cpt_post_title_save', 999, 2 );

add_filter( 'bb_activity_comment_get_edit_data', 'bb_blogs_activity_comment_edit_content', 9999 );

add_filter( 'bp_get_activity_content', 'bb_mention_add_user_dynamic_link', 20, 1 );
add_filter( 'bp_get_activity_content_body', 'bb_mention_add_user_dynamic_link', 20, 1 );
add_filter( 'bp_activity_comment_content', 'bb_mention_add_user_dynamic_link', 20, 1 );
add_filter( 'the_content', 'bb_mention_add_user_dynamic_link', 20, 1 );

// Modal template for activity.
add_action( 'bp_after_directory_activity_list', 'bb_activity_add_modal_template' );
add_action( 'bp_after_group_activity_content', 'bb_activity_add_modal_template' );
add_action( 'bp_after_member_activity_content', 'bb_activity_add_modal_template' );
add_action( 'bp_before_directory_activity_list', 'bb_emojionearea_add_popup_template' );
add_action( 'bp_before_group_activity_content', 'bb_emojionearea_add_popup_template' );
add_action( 'bp_before_member_activity_content', 'bb_emojionearea_add_popup_template' );

add_filter( 'bp_ajax_querystring', 'bb_activity_directory_set_pagination', 20, 2 );

// Clear activity parent cache when activity is deleted or saved.
add_action( 'bp_activity_after_delete', 'bb_clear_activity_parent_cache' );
add_action( 'bp_activity_after_save', 'bb_clear_activity_parent_cache' );
add_action( 'bp_activity_after_delete', 'bb_clear_activity_comment_parent_cache' );
add_action( 'bp_activity_after_save', 'bb_clear_activity_comment_parent_cache' );
add_action( 'bp_activity_after_delete', 'bb_clear_activity_all_comment_parent_caches' );
add_action( 'bp_init', 'bb_load_activity_topics_manager' );

// Remove the topic relationship of deleted activities, also while activity topics are switched off.
add_action( 'bp_activity_after_delete', 'bb_delete_topic_relationships_of_deleted_activities' );

add_action( 'bp_activity_after_save', 'bb_activity_save_topic_data', 2, 1 );
add_filter( 'bp_activity_get_join_sql', 'bb_activity_unanswered_only_join_sql_filter', 11, 2 );

/** Functions *****************************************************************/

/**
 * Types of activity feed items to moderate.
 *
 * @since BuddyPress 1.6.0
 *
 * @return array $types List of the activity types to moderate.
 */
function bboss_activity_get_moderated_activity_types() {
	$types = array(
		'activity_comment',
		'activity_update',
	);

	/**
	 * Filters the default activity types that BuddyPress should moderate.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param array $types Default activity types to moderate.
	 */
	return apply_filters( 'bp_activity_check_activity_types', $types );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_get_moderated_activity_types' ) && ! function_exists( 'bp_activity_get_moderated_activity_types' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_get_moderated_activity_types()}.
	 *
	 * @deprecated Use bboss_activity_get_moderated_activity_types() instead.
	 */
	function bp_activity_get_moderated_activity_types() {
		return bboss_activity_get_moderated_activity_types();
	}
}
// @bbwt-com-end compat-layer


/**
 * Moderate the posted activity item, if it contains moderate keywords.
 *
 * @since BuddyPress 1.6.0
 *
 * @param BBoss_Activity_Activity $activity The activity object to check.
 */
function bboss_activity_check_moderation_keys( $activity ) {

	// Only check specific types of activity updates.
	if ( ! in_array( $activity->type, bboss_activity_get_moderated_activity_types() ) ) {
		return;
	}

	// Send back the error so activity update fails.
	// @todo This is temporary until some kind of moderation is built.
	$moderate = bboss_core_check_for_moderation( $activity->user_id, '', $activity->content, 'wp_error' );
	if ( is_wp_error( $moderate ) ) {
		$activity->errors = $moderate;

		// Backpat.
		$activity->component = false;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_check_moderation_keys' ) && ! function_exists( 'bp_activity_check_moderation_keys' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_check_moderation_keys()}.
	 *
	 * @deprecated Use bboss_activity_check_moderation_keys() instead.
	 */
	function bp_activity_check_moderation_keys( $activity ) {
		return bboss_activity_check_moderation_keys( $activity );
	}
}
// @bbwt-com-end compat-layer


/**
 * Mark the posted activity as spam, if it contains blacklist keywords.
 *
 * @since BuddyPress 1.6.0
 *
 * @param BBoss_Activity_Activity $activity The activity object to check.
 */
function bboss_activity_check_blacklist_keys( $activity ) {

	// Only check specific types of activity updates.
	if ( ! in_array( $activity->type, bboss_activity_get_moderated_activity_types() ) ) {
		return;
	}

	// Send back the error so activity update fails.
	// @todo This is temporary until some kind of trash status is built.
	$blacklist = bboss_core_check_for_blacklist( $activity->user_id, '', $activity->content, 'wp_error' );
	if ( is_wp_error( $blacklist ) ) {
		$activity->errors = $blacklist;

		// Backpat.
		$activity->component = false;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_check_blacklist_keys' ) && ! function_exists( 'bp_activity_check_blacklist_keys' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_check_blacklist_keys()}.
	 *
	 * @deprecated Use bboss_activity_check_blacklist_keys() instead.
	 */
	function bp_activity_check_blacklist_keys( $activity ) {
		return bboss_activity_check_blacklist_keys( $activity );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitizes the link preview URL posted with an activity.
 *
 * Adds the http:// scheme when the URL has no host of its own and returns the URL
 * only when it is a valid URL. A valid URL is returned as it was sent.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param mixed $link_url Posted link URL.
 *
 * @return string|false The URL, an empty string when nothing usable was sent, false when the URL is not valid.
 */
function bboss_activity_sanitize_link_url( $link_url ) {
	if ( ! is_string( $link_url ) || empty( $link_url ) ) {
		return '';
	}

	$parsed_url = wp_parse_url( $link_url );
	if ( ! $parsed_url || empty( $parsed_url['host'] ) ) {
		$link_url = 'http://' . $link_url;
	}

	return filter_var( $link_url, FILTER_VALIDATE_URL );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_sanitize_link_url' ) && ! function_exists( 'bb_activity_sanitize_link_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_sanitize_link_url()}.
	 *
	 * @deprecated Use bboss_activity_sanitize_link_url() instead.
	 */
	function bb_activity_sanitize_link_url( $link_url ) {
		return bboss_activity_sanitize_link_url( $link_url );
	}
}
// @bbwt-com-end compat-layer


/**
 * Save link preview data into activity meta key "_link_preview_data"
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $activity
 */
function bboss_activity_save_link_data( $activity ) {

	// bail if the request is for privacy update.
	if (
		(
			isset( $_POST['action'] ) && // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only compares the action name; runs on bp_activity_after_save; the nonce is checked by the handler that saves the activity (bp_nouveau_ajax_post_update()).
			in_array(
				sanitize_text_field( wp_unslash( $_POST['action'] ) ), // phpcs:ignore WordPress.Security.NonceVerification.Missing
				array(
					'activity_update_privacy',
					'bbp-new-topic',
					'bbp-new-reply',
					'bbp-edit-topic',
					'bbp-edit-reply',
				),
				true
			)
		) ||
		( is_admin() && ! wp_doing_ajax() ) // bail if the request is from admin.
	) {
		return;
	}

	// Check if link_url is missing http protocol then update it.
	$link_url = '';
	if ( ! empty( $_POST['link_url'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- runs on bp_activity_after_save; the nonce is checked by the handler that saves the activity (bp_nouveau_ajax_post_update()).
		$link_url = bboss_activity_sanitize_link_url( $_POST['link_url'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- validated with filter_var( FILTER_VALIDATE_URL ) in bb_activity_sanitize_link_url() and stored with bp_activity_update_meta(), which expects slashed data; runs on bp_activity_after_save; the nonce is checked by the handler that saves the activity (bp_nouveau_ajax_post_update()).
	}

	$link_url   = ! empty( $link_url ) ? filter_var( $link_url, FILTER_VALIDATE_URL ) : '';
	$link_embed = isset( $_POST['link_embed'] ) ? filter_var( $_POST['link_embed'], FILTER_VALIDATE_BOOLEAN ) : false; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- only cast to a boolean by filter_var(); runs on bp_activity_after_save; the nonce is checked by the handler that saves the activity (bp_nouveau_ajax_post_update()).

	// Check if link url is set or not.
	if ( empty( $link_url ) ) {
		if ( false === $link_embed ) {
			bboss_activity_update_meta( $activity->id, '_link_embed', '0' );

			// This will remove the preview data if the activity don't have anymore link in content.
			bboss_activity_update_meta( $activity->id, '_link_preview_data', '' );
		}

		return;
	}

	// Return if link embed/link preview was used activity is in edit.
	if ( ( true === $link_embed || ! empty( $link_url ) ) && 'activity_comment' === $activity->type ) {
		return;
	}

	$link_title       = ! empty( $_POST['link_title'] ) ? sanitize_text_field( wp_unslash( $_POST['link_title'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- runs on bp_activity_after_save; the nonce is checked by the handler that saves the activity (bp_nouveau_ajax_post_update()).
	$link_description = ! empty( $_POST['link_description'] ) ? sanitize_text_field( wp_unslash( $_POST['link_description'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- runs on bp_activity_after_save; the nonce is checked by the handler that saves the activity (bp_nouveau_ajax_post_update()).
	$link_image       = ! empty( $_POST['link_image'] ) ? filter_var( $_POST['link_image'], FILTER_VALIDATE_URL ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- validated with filter_var( FILTER_VALIDATE_URL ); runs on bp_activity_after_save; the nonce is checked by the handler that saves the activity (bp_nouveau_ajax_post_update()).

	// Check if link embed was used.
	if ( true === $link_embed && ! empty( $link_url ) ) {
		bboss_activity_update_meta( $activity->id, '_link_embed', $link_url );
		bboss_activity_update_meta( $activity->id, '_link_preview_data', '' );

		return;
	} else {
		bboss_activity_update_meta( $activity->id, '_link_embed', '0' );
	}

	$preview_data['url'] = $link_url;

	if ( ! empty( $link_image ) ) {
		$attachment_id = bboss_bb_media_sideload_attachment( $link_image );
		if ( $attachment_id ) {
			$preview_data['attachment_id'] = $attachment_id;
		} else {
			// store non downloadable urls as it is in preview data.
			$preview_data['image_url'] = $link_image;
		}
	}

	$preview_data['link_image_index_save'] = isset( $_POST['link_image_index_save'] ) ? sanitize_text_field( wp_unslash( $_POST['link_image_index_save'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- runs on bp_activity_after_save; the nonce is checked by the handler that saves the activity (bp_nouveau_ajax_post_update()).

	if ( ! empty( $link_title ) ) {
		$link_title            = wp_kses_post( $link_title );
		$preview_data['title'] = $link_title;
		// Add post title in activity meta. will help to search link preview's title in feed.
		bboss_activity_update_meta( $activity->id, 'post_title', $link_title );
	}

	if ( ! empty( $link_description ) ) {
		$link_description            = wp_kses_post( $link_description );
		$preview_data['description'] = $link_description;
	}

	bboss_activity_update_meta( $activity->id, '_link_preview_data', $preview_data );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_save_link_data' ) && ! function_exists( 'bp_activity_save_link_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_save_link_data()}.
	 *
	 * @deprecated Use bboss_activity_save_link_data() instead.
	 */
	function bp_activity_save_link_data( $activity ) {
		return bboss_activity_save_link_data( $activity );
	}
}
// @bbwt-com-end compat-layer


/**
 * Update activity comment privacy with parent activity privacy update.
 *
 * @since BuddyBoss 1.4.0
 *
 * @param BBoss_Activity_Activity $activity Activity object
 */
function bboss_activity_update_comment_privacy( $activity ) {
	$activity_comments = bboss_activity_get_specific(
		array(
			'activity_ids'     => array( $activity->id ),
			'display_comments' => true,
		)
	);

	if ( ! empty( $activity_comments ) && ! empty( $activity_comments['activities'] ) && isset( $activity_comments['activities'][0]->children ) ) {
		$children = $activity_comments['activities'][0]->children;
		if ( ! empty( $children ) ) {
			foreach ( $children as $comment ) {
				bboss_activity_comment_privacy_update( $comment, $activity->privacy );
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_update_comment_privacy' ) && ! function_exists( 'bp_activity_update_comment_privacy' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_update_comment_privacy()}.
	 *
	 * @deprecated Use bboss_activity_update_comment_privacy() instead.
	 */
	function bp_activity_update_comment_privacy( $activity ) {
		return bboss_activity_update_comment_privacy( $activity );
	}
}
// @bbwt-com-end compat-layer


/**
 * Recursive function to update privacy of comment with nested level.
 *
 * @since BuddyBoss 1.4.0
 *
 * @param BBoss_Activity_Activity $comment Activity comment object.
 * @param string               $privacy Parent Activity privacy.
 */
function bboss_activity_comment_privacy_update( $comment, $privacy ) {
	// @bbwt-com-start addons-media
	// Remove this action because when update the activity with GIF then this GIF also attach to comment who have GIF.
	remove_action( 'bp_activity_after_save', 'bp_media_activity_save_gif_data', 2, 1 );
	// @bbwt-com-end addons-media

	$comment_activity          = new BBoss_Activity_Activity( $comment->id );
	$comment_activity->privacy = $privacy;
	$comment_activity->save();

	if ( ! empty( $comment->children ) ) {
		foreach ( $comment->children as $child_comment ) {
			bboss_activity_comment_privacy_update( $child_comment, $privacy );
		}
	}

	// @bbwt-com-start addons-media
	// The GIF feature ships in the BuddyBoss Add-ons plugin; only re-add when it is loaded.
	if ( function_exists( 'bp_media_activity_save_gif_data' ) ) {
		add_action( 'bp_activity_after_save', 'bp_media_activity_save_gif_data', 2, 1 );
	}
	// @bbwt-com-end addons-media
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_comment_privacy_update' ) && ! function_exists( 'bp_activity_comment_privacy_update' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_comment_privacy_update()}.
	 *
	 * @deprecated Use bboss_activity_comment_privacy_update() instead.
	 */
	function bp_activity_comment_privacy_update( $comment, $privacy ) {
		return bboss_activity_comment_privacy_update( $comment, $privacy );
	}
}
// @bbwt-com-end compat-layer


/**
 * Custom kses filtering for activity content.
 *
 * @since BuddyPress 1.1.0
 *
 * @param string $content The activity content.
 * @return string $content Filtered activity content.
 */
function bboss_activity_filter_kses( $content ) {

	$allowed_tags = bboss_get_allowedtags();

	// Add h3 tag without any attributes.
	$allowed_tags['h3'] = array(
		'class' => array(),
		'id'    => array(),
	);

	// Add h4 tag without any attributes.
	$allowed_tags['h4'] = array(
		'class' => array(),
		'id'    => array(),
	);

	/**
	 * Filters the allowed HTML tags for BuddyBoss Activity content.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param array $value Array of allowed HTML tags and attributes.
	 */
	$activity_allowedtags = apply_filters( 'bp_activity_allowed_tags', $allowed_tags );
	return wp_kses( $content, $activity_allowedtags );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_filter_kses' ) && ! function_exists( 'bp_activity_filter_kses' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_filter_kses()}.
	 *
	 * @deprecated Use bboss_activity_filter_kses() instead.
	 */
	function bp_activity_filter_kses( $content ) {
		return bboss_activity_filter_kses( $content );
	}
}
// @bbwt-com-end compat-layer


/**
 * Find and link @-mentioned users in the contents of a given item.
 *
 * @since BuddyPress 1.2.0
 *
 * @param string $content     The contents of a given item.
 * @param int    $activity_id The activity id. Deprecated.
 * @return string $content Content filtered for mentions.
 */
function bboss_activity_at_name_filter( $content, $activity_id = 0 ) {

	// Are mentions disabled?
	if ( ! bboss_activity_do_mentions() ) {
		return $content;
	}

	// Try to find mentions.
	$usernames = bboss_activity_find_mentions( $content );

	// No mentions? Stop now!
	if ( empty( $usernames ) ) {
		return $content;
	}

	// We don't want to link @mentions that are inside of links, so we
	// temporarily remove them.
	$replace_count = 0;
	$replacements  = array();
	foreach ( $usernames as $username ) {
		// Prevent @ name linking inside <a> tags.
		preg_match_all( '/(<a.*?(?!<\/a>)@' . $username . '.*?<\/a>)/', $content, $content_matches );
		if ( ! empty( $content_matches[1] ) ) {
			foreach ( $content_matches[1] as $replacement ) {
				$unique_index                  = '#BPAN' . $replace_count . '#';
				$replacements[ $unique_index ] = str_replace( "\xef\xbb\xbf", '', $replacement );
				$content                       = str_replace( $replacement, $unique_index, $content );
				$replace_count++;
			}
		}
	}

	// Linkify the mentions with the username.
	foreach ( (array) $usernames as $user_id => $username ) {
		$replacement = "<a class='bp-suggestions-mention' data-bb-hp-profile='" . esc_attr( $user_id ) . "' href='{{mention_user_id_" . esc_attr( $user_id ) . "}}' rel='nofollow'>@" . esc_html( $username ) . '</a>';
		if ( false === strpos( $content, $replacement ) ) {
			// Pattern for cases with existing <a>@mention</a> or @mention.
			$pattern = '/(?<=[^A-Za-z0-9\_\/\.\-\*\+\=\%\$\#\?]|^)@' . preg_quote( $username, '/' ) . '(?!\/)|<a[^>]*>@' . preg_quote( $username, '/' ) . '<\/a>/';
			$content = preg_replace( $pattern, $replacement, $content );
		}
	}

	// Put everything back.
	if ( ! empty( $replacements ) ) {
		foreach ( $replacements as $placeholder => $original ) {
			$content = str_replace( $placeholder, $original, $content );
		}
	}

	// Return the content.
	return $content;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_at_name_filter' ) && ! function_exists( 'bp_activity_at_name_filter' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_at_name_filter()}.
	 *
	 * @deprecated Use bboss_activity_at_name_filter() instead.
	 */
	function bp_activity_at_name_filter( $content, $activity_id = 0 ) {
		return bboss_activity_at_name_filter( $content, $activity_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Catch mentions in an activity item before it is saved into the database.
 *
 * If mentions are found, replace @mention text with user links and add our
 * hook to send mention notifications after the activity item is saved.
 *
 * @since BuddyPress 1.5.0
 *
 * @param BBoss_Activity_Activity $activity Activity Object.
 */
function bboss_activity_at_name_filter_updates( $activity ) {
	// Are mentions disabled?
	if ( ! bboss_activity_do_mentions() ) {
		return;
	}

	// If activity was marked as spam, stop the rest of this function.
	if ( ! empty( $activity->is_spam ) ) {
		return;
	}

	// Try to find mentions.
	$usernames = bboss_activity_find_mentions( $activity->content );

	// We have mentions!
	if ( ! empty( $usernames ) ) {
		// Replace @mention text with userlinks.
		foreach ( (array) $usernames as $user_id => $username ) {
			$replacement = "<a class='bp-suggestions-mention' data-bb-hp-profile='" . esc_attr( $user_id ) . "' href='{{mention_user_id_" . esc_attr( $user_id ) . "}}' rel='nofollow'>@" . esc_html( $username ) . '</a>';
			if ( false === strpos( $activity->content, $replacement ) ) {
				// Pattern for cases with existing <a>@mention</a> or @mention.
				$pattern           = '/(?<=[^A-Za-z0-9\_\/\.\-\*\+\=\%\$\#\?]|^)@' . preg_quote( $username, '/' ) . '(?!\/)|<a[^>]*>@' . preg_quote( $username, '/' ) . '<\/a>/';
				$activity->content = preg_replace( $pattern, $replacement, $activity->content );
			}
		}

		if ( ! bboss_is_rest() ) {
			// Add our hook to send @mention emails after the activity item is saved.
			add_action( 'bp_activity_posted_update', 'bb_activity_at_name_send_emails', 12, 3 );
			add_action( 'bp_groups_posted_update', 'bb_group_activity_at_name_send_emails', 10, 4 );
			add_action( 'bp_activity_comment_posted', 'bb_activity_comment_at_name_send_emails', 12, 3 );
		}

		// Temporary variable to avoid having to run bp_activity_find_mentions() again.
		bboss()->activity->mentioned_users = $usernames;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_at_name_filter_updates' ) && ! function_exists( 'bp_activity_at_name_filter_updates' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_at_name_filter_updates()}.
	 *
	 * @deprecated Use bboss_activity_at_name_filter_updates() instead.
	 */
	function bp_activity_at_name_filter_updates( $activity ) {
		return bboss_activity_at_name_filter_updates( $activity );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sends emails and BP notifications for users @-mentioned in an activity item.
 *
 * @since BuddyPress 1.7.0
 *
 * @param BBoss_Activity_Activity $activity The BBoss_Activity_Activity object.
 */
function bboss_activity_at_name_send_emails( $activity ) {
	// Are mentions disabled?
	if ( ! bboss_activity_do_mentions() || ( ! empty( $activity->privacy ) && 'onlyme' === $activity->privacy ) ) {
		return;
	}

	// Avoid sending notification if the activity is not published.
	if ( bboss_get_activity_published_status() !== $activity->status ) {
		return;
	}

	// If our temporary variable doesn't exist, stop now.
	if ( empty( bboss()->activity->mentioned_users ) ) {
		return;
	}

	// Grab our temporary variable from bp_activity_at_name_filter_updates().
	$usernames = bboss()->activity->mentioned_users;

	// Get rid of temporary variable.
	unset( bboss()->activity->mentioned_users );

	// Send @mentions and setup BP notifications.
	foreach ( (array) $usernames as $user_id => $username ) {

		/**
		 * Filters BuddyPress' ability to send email notifications for @mentions.
		 *
		 * @since BuddyPress 1.6.0
		 * @since BuddyPress 2.5.0 Introduced `$user_id` and `$activity` parameters.
		 *
		 * @param bool                 $value     Whether or not BuddyPress should send a notification to the mentioned users.
		 * @param array                $usernames Array of users potentially notified.
		 * @param int                  $user_id   ID of the current user being notified.
		 * @param BBoss_Activity_Activity $activity  Activity object.
		 */
		if ( apply_filters( 'bp_activity_at_name_do_notifications', true, $usernames, $user_id, $activity ) ) {
			bboss_activity_at_message_notification( $activity->id, $user_id );

			// Updates mention count for the user.
			bboss_activity_update_mention_count_for_user( $user_id, $activity->id );
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_at_name_send_emails' ) && ! function_exists( 'bp_activity_at_name_send_emails' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_at_name_send_emails()}.
	 *
	 * @deprecated Use bboss_activity_at_name_send_emails() instead.
	 */
	function bp_activity_at_name_send_emails( $activity ) {
		return bboss_activity_at_name_send_emails( $activity );
	}
}
// @bbwt-com-end compat-layer


/**
 * Catch links in activity text so rel=nofollow can be added.
 *
 * @since BuddyPress 1.2.0
 *
 * @param string $text Activity text.
 * @return string $text Text with rel=nofollow added to any links.
 */
function bboss_activity_make_nofollow_filter( $text ) {
	return preg_replace_callback( '|<a (.+?)>|i', 'bboss_activity_make_nofollow_filter_callback', $text );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_make_nofollow_filter' ) && ! function_exists( 'bp_activity_make_nofollow_filter' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_make_nofollow_filter()}.
	 *
	 * @deprecated Use bboss_activity_make_nofollow_filter() instead.
	 */
	function bp_activity_make_nofollow_filter( $text ) {
		return bboss_activity_make_nofollow_filter( $text );
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Add rel=nofollow to a link.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param array $matches Items matched by preg_replace_callback() in bboss_activity_make_nofollow_filter().
	 * @return string $text Link with rel=nofollow added.
	 */
function bboss_activity_make_nofollow_filter_callback( $matches ) {
	$text = $matches[1];
	$text = str_replace( array( ' rel="nofollow"', " rel='nofollow'" ), '', $text );

	// Extract URL from href
	preg_match_all( '#\bhttps?://[^,\s()<>]+(?:\([\w\d]+\)|([^,[:punct:]\s]|/))#', $text, $match );

	$url_host      = ( isset( $match[0] ) && isset( $match[0][0] ) ? wp_parse_url( $match[0][0], PHP_URL_HOST ) : '' );
	$base_url_host = wp_parse_url( site_url(), PHP_URL_HOST );

	// If site link then nothing to do.
	if ( $url_host == $base_url_host || empty( $url_host ) ) {
		return "<a $text rel=\"nofollow\">";
		// Else open in new tab.
	} else {
		return "<a target='_blank' $text rel=\"nofollow\">";
	}

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_make_nofollow_filter_callback' ) && ! function_exists( 'bp_activity_make_nofollow_filter_callback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_make_nofollow_filter_callback()}.
	 *
	 * @deprecated Use bboss_activity_make_nofollow_filter_callback() instead.
	 */
	function bp_activity_make_nofollow_filter_callback( $matches ) {
		return bboss_activity_make_nofollow_filter_callback( $matches );
	}
}
// @bbwt-com-end compat-layer


/**
 * Truncate long activity entries when viewed in activity feeds.
 *
 * This method can only be used inside the Activity loop.
 *
 * @since BuddyPress 1.5.0
 * @since BuddyPress 2.6.0 Added $args parameter.
 *
 * @param string $text The original activity entry text.
 * @param array  $args {
 *     Optional parameters. See $options argument of {@link bboss_create_excerpt()}
 *     for all available parameters.
 * }.
 * @return string $excerpt The truncated text.
 */
function bboss_activity_truncate_entry( $text, $args = array() ) {
	global $activities_template;

	/**
	 * Provides a filter that lets you choose whether to skip this filter on a per-activity basis.
	 *
	 * @since BuddyPress 2.3.0
	 *
	 * @param bool $value If true, text should be checked to see if it needs truncating.
	 */
	$maybe_truncate_text = apply_filters(
		'bp_activity_maybe_truncate_entry',
		isset( $activities_template->activity->type ) && ! in_array( $activities_template->activity->type, array( 'new_blog_post' ), true )
	);

	// The full text of the activity update should always show on the single activity screen.
	if ( empty( $args['force_truncate'] ) && ( ! $maybe_truncate_text || bboss_is_single_activity() ) ) {
		return $text;
	}

	/**
	 * Filters the appended text for the activity excerpt.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $value Internationalized "Read more" text.
	 */
	$append_text = apply_filters( 'bp_activity_excerpt_append_text', __( ' Read more', 'buddyboss' ) );

	$excerpt_length = bboss_activity_get_excerpt_length();

	$args = bboss_parse_args( $args, array( 'ending' => __( '&hellip;', 'buddyboss' ) ) );

	// Run the text through the excerpt function. If it's too short, the original text will be returned.
	$excerpt = bboss_create_excerpt( $text, $excerpt_length, $args );

	/*
	 * If the text returned by bp_create_excerpt() is different from the original text (ie it's
	 * been truncated), add the "Read More" link. Note that bp_create_excerpt() is stripping
	 * shortcodes, so we have strip them from the $text before the comparison.
	 */
	if ( strlen( $excerpt ) < strlen( strip_shortcodes( $text ) ) ) {
		$id      = ! empty( $activities_template->activity->current_comment->id ) ? 'acomment-read-more-' . $activities_template->activity->current_comment->id : 'activity-read-more-' . bboss_get_activity_id();
		$excerpt = sprintf( '%1$s<span class="activity-read-more" id="%2$s"><a href="%3$s" rel="nofollow">%4$s</a></span>', $excerpt, $id, bboss_get_activity_thread_permalink(), $append_text );
	}

	/**
	 * Filters the composite activity excerpt entry.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $excerpt     Excerpt text and markup to be displayed.
	 * @param string $text        The original activity entry text.
	 * @param string $append_text The final append text applied.
	 */
	return apply_filters( 'bp_activity_truncate_entry', $excerpt, $text, $append_text );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_truncate_entry' ) && ! function_exists( 'bp_activity_truncate_entry' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_truncate_entry()}.
	 *
	 * @deprecated Use bboss_activity_truncate_entry() instead.
	 */
	function bp_activity_truncate_entry( $text, $args = array() ) {
		return bboss_activity_truncate_entry( $text, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Embed link preview in activity content
 *
 * @param $content
 * @param $activity
 *
 * @since BuddyBoss 1.0.0
 *
 * @return string
 */
function bboss_activity_link_preview( $content, $activity ) {

	$activity_id    = $activity->id;
	$activity_metas = bboss_activity_get_metadata( $activity_id );

	$preview_data = ! empty( $activity_metas['_link_preview_data'][0] ) ? maybe_unserialize( $activity_metas['_link_preview_data'][0] ) : array();
	if ( empty( $preview_data['url'] ) ) {
		return $content;
	}

	$preview_data = bboss_parse_args(
		$preview_data,
		array(
			'title'       => '',
			'description' => '',
		)
	);

	$parse_url   = wp_parse_url( $preview_data['url'] );
	$domain_name = '';
	if ( ! empty( $parse_url['host'] ) ) {
		$domain_name = str_replace( 'www.', '', $parse_url['host'] );
	}

	$description = $preview_data['description'];
	$read_more   = ' &hellip; <a class="activity-link-preview-more" href="' . esc_url( $preview_data['url'] ) . '" target="_blank" rel="nofollow">' . __( 'Continue reading', 'buddyboss' ) . '</a>';
	$description = wp_trim_words( $description, 40, $read_more );

	$content = make_clickable( $content );

	$content .= '<div class="activity-link-preview-container">';
	if ( ! empty( $preview_data['attachment_id'] ) ) {
		$image_url = wp_get_attachment_image_url( $preview_data['attachment_id'], 'full' );
		$content  .= '<div class="activity-link-preview-image">';
		$content  .= '<div class="activity-link-preview-image-cover">';
		$content  .= '<a href="' . esc_url( $preview_data['url'] ) . '" target="_blank"><img src="' . esc_url( $image_url ) . '" /></a>';
		$content  .= '</div>';
		$content  .= '</div>';
	} elseif ( ! empty( $preview_data['image_url'] ) ) {
		$content .= '<div class="activity-link-preview-image">';
		$content .= '<div class="activity-link-preview-image-cover">';
		$content .= '<a href="' . esc_url( $preview_data['url'] ) . '" target="_blank"><img src="' . esc_url( $preview_data['image_url'] ) . '" /></a>';
		$content .= '</div>';
		$content .= '</div>';
	}
	$content .= '<div class="activity-link-preview-info">';
	$content .= '<p class="activity-link-preview-link-name">' . esc_html( $domain_name ) . '</p>';
	$content .= '<p class="activity-link-preview-title"><a href="' . esc_url( $preview_data['url'] ) . '" target="_blank" rel="nofollow">' . esc_html( $preview_data['title'] ) . '</a></p>';
	$content .= '<div class="activity-link-preview-excerpt"><p>' . $description . '</p></div>';
	$content .= '</div>';
	$content .= '</div>';

	return $content;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_link_preview' ) && ! function_exists( 'bp_activity_link_preview' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_link_preview()}.
	 *
	 * @deprecated Use bboss_activity_link_preview() instead.
	 */
	function bp_activity_link_preview( $content, $activity ) {
		return bboss_activity_link_preview( $content, $activity );
	}
}
// @bbwt-com-end compat-layer


/**
 * Include extra JavaScript dependencies for activity component.
 *
 * @since BuddyPress 2.0.0
 *
 * @param array $js_handles The original dependencies.
 * @return array $js_handles The new dependencies.
 */
function bboss_activity_get_js_dependencies( $js_handles = array() ) {
	if ( bboss_activity_do_heartbeat() ) {
		$js_handles[] = 'heartbeat';
	}

	return $js_handles;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_get_js_dependencies' ) && ! function_exists( 'bp_activity_get_js_dependencies' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_get_js_dependencies()}.
	 *
	 * @deprecated Use bboss_activity_get_js_dependencies() instead.
	 */
	function bp_activity_get_js_dependencies( $js_handles = array() ) {
		return bboss_activity_get_js_dependencies( $js_handles );
	}
}
// @bbwt-com-end compat-layer

// add_filter( 'bp_core_get_js_dependencies', 'bp_activity_get_js_dependencies', 10, 1 );
// NOTICE: this dependency breaks activity stream when heartbeat is dequed via external sources

/**
 * Enqueue Heartbeat js for the activity
 *
 * @since BuddyBoss 1.1.1
 */
function bboss_activity_enqueue_heartbeat_js() {
	if ( bboss_activity_do_heartbeat() ) {
		wp_enqueue_script( 'heartbeat' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_enqueue_heartbeat_js' ) && ! function_exists( 'bp_activity_enqueue_heartbeat_js' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_enqueue_heartbeat_js()}.
	 *
	 * @deprecated Use bboss_activity_enqueue_heartbeat_js() instead.
	 */
	function bp_activity_enqueue_heartbeat_js() {
		return bboss_activity_enqueue_heartbeat_js();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_nouveau_enqueue_scripts', 'bp_activity_enqueue_heartbeat_js' );

/**
 * Add a just-posted classes to the most recent activity item.
 *
 * We use these classes to avoid pagination issues when items are loaded
 * dynamically into the activity feed.
 *
 * @since BuddyPress 2.0.0
 *
 * @param string $classes Array of classes for most recent activity item.
 * @return string $classes
 */
function bboss_activity_newest_class( $classes = '' ) {
	$bp = bboss();

	if ( ! empty( $bp->activity->last_recorded ) && $bp->activity->last_recorded == bboss_get_activity_date_recorded() ) {
		$classes .= ' new-update';
	}

	$classes .= ' just-posted';
	return $classes;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_newest_class' ) && ! function_exists( 'bp_activity_newest_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_newest_class()}.
	 *
	 * @deprecated Use bboss_activity_newest_class() instead.
	 */
	function bp_activity_newest_class( $classes = '' ) {
		return bboss_activity_newest_class( $classes );
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns $args to force display of all member activity types on members activity feed.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param array $args
 * @return array $args
 */
function bboss_activity_display_all_types_on_just_me( $args ) {

	if ( empty( $args['scope'] ) || 'all' !== $args['scope'] || ! bboss_loggedin_user_id() ) {
		return $args;
	}

	if ( bboss_is_user() && 'all' === $args['scope'] && empty( bboss_current_action() ) ) {
		$scope         = array( 'just-me' );
		$args['scope'] = implode( ',', $scope );
		return $args;
	}

	$scope = array( 'just-me' );
	if ( bboss_activity_do_mentions() ) {
		$scope[] = 'mentions';
	}

	if ( bboss_is_active( 'friends' ) ) {
		$scope[] = 'friends';
	}

	if ( bboss_is_active( 'groups' ) ) {
		$scope[] = 'groups';
	}

	if ( bboss_is_activity_follow_active() ) {
		$scope[] = 'following';
	}

	$args['scope'] = implode( ',', $scope );

	return $args;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_display_all_types_on_just_me' ) && ! function_exists( 'bp_activity_display_all_types_on_just_me' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_display_all_types_on_just_me()}.
	 *
	 * @deprecated Use bboss_activity_display_all_types_on_just_me() instead.
	 */
	function bp_activity_display_all_types_on_just_me( $args ) {
		return bboss_activity_display_all_types_on_just_me( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if Activity Heartbeat feature i on to add a timestamp class.
 *
 * @since BuddyPress 2.0.0
 *
 * @param string $classes Array of classes for timestamp.
 * @return string $classes
 */
function bboss_activity_timestamp_class( $classes = '' ) {

	if ( ! bboss_activity_do_heartbeat() ) {
		return $classes;
	}

	$activity_date = bboss_get_activity_date_recorded();

	if ( empty( $activity_date ) ) {
		return $classes;
	}

	$classes .= ' date-recorded-' . strtotime( $activity_date );

	return $classes;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_timestamp_class' ) && ! function_exists( 'bp_activity_timestamp_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_timestamp_class()}.
	 *
	 * @deprecated Use bboss_activity_timestamp_class() instead.
	 */
	function bp_activity_timestamp_class( $classes = '' ) {
		return bboss_activity_timestamp_class( $classes );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_get_activity_css_class', 'bp_activity_timestamp_class', 9, 1 );

/**
 * Use WordPress Heartbeat API to check for latest activity update.
 *
 * @since BuddyPress 2.0.0
 *
 * @param array $response Array containing Heartbeat API response.
 * @param array $data     Array containing data for Heartbeat API response.
 * @return array $response
 */
function bboss_activity_heartbeat_last_recorded( $response = array(), $data = array() ) {
	if ( empty( $data['bp_activity_last_recorded'] ) ) {
		return $response;
	}

	if ( ! bboss_is_activity_heartbeat_active() ) {
		return $response;
	}

	// Use the querystring argument stored in the cookie (to preserve
	// filters), but force the offset to get only new items.
	$activity_latest_args = bboss_parse_args(
		bboss_ajax_querystring( 'activity' ),
		array( 'pin_type' => 'none', 'since' => date_i18n( 'Y-m-d H:i:s', $data['bp_activity_last_recorded'] ) ),
		'activity_latest_args'
	);

	if ( ! empty( $data['bp_activity_last_recorded_search_terms'] ) && empty( $activity_latest_args['search_terms'] ) ) {
		$activity_latest_args['search_terms'] = addslashes( $data['bp_activity_last_recorded_search_terms'] );
	}

	// Add topic id to fetch activity by topic.
	if ( ! empty( $data['bp_heartbeat']['topic_id'] ) && empty( $activity_latest_args['topic_id'] ) ) {
		$activity_latest_args['topic_id'] = $data['bp_heartbeat']['topic_id'];
	}

	$newest_activities      = array();
	$last_activity_recorded = 0;

	// Temporarily add a just-posted class for new activity items.
	add_filter( 'bp_get_activity_css_class', 'bp_activity_newest_class', 10, 1 );

	ob_start();
	if ( bboss_has_activities( $activity_latest_args ) ) {
		while ( bboss_activities() ) {
			bboss_the_activity();

			$atime = strtotime( bboss_get_activity_date_recorded() );
			if ( $last_activity_recorded < $atime ) {
				$last_activity_recorded = $atime;
			}

			bboss_get_template_part( 'activity/entry' );
		}
	}

	$newest_activities['activities']    = ob_get_contents();
	$newest_activities['last_recorded'] = $last_activity_recorded;
	ob_end_clean();

	// Remove the temporary filter.
	remove_filter( 'bp_get_activity_css_class', 'bp_activity_newest_class', 10 );

	if ( ! empty( $newest_activities['last_recorded'] ) ) {
		$response['bp_activity_newest_activities'] = $newest_activities;
	}

	return $response;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_heartbeat_last_recorded' ) && ! function_exists( 'bp_activity_heartbeat_last_recorded' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_heartbeat_last_recorded()}.
	 *
	 * @deprecated Use bboss_activity_heartbeat_last_recorded() instead.
	 */
	function bp_activity_heartbeat_last_recorded( $response = array(), $data = array() ) {
		return bboss_activity_heartbeat_last_recorded( $response, $data );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'heartbeat_received', 'bp_activity_heartbeat_last_recorded', 10, 2 );
add_filter( 'heartbeat_nopriv_received', 'bp_activity_heartbeat_last_recorded', 10, 2 );

/**
 * Set the strings for WP HeartBeat API where needed.
 *
 * @since BuddyPress 2.0.0
 *
 * @param array $strings Localized strings.
 * @return array $strings
 */
function bboss_activity_heartbeat_strings( $strings = array() ) {

	if ( ! bboss_activity_do_heartbeat() ) {
		return $strings;
	}

	$global_pulse = 0;

	/**
	 * Filter that checks whether the global heartbeat settings already exist.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param array $value Heartbeat settings array.
	 */
	$heartbeat_settings = apply_filters( 'heartbeat_settings', array() );
	if ( ! empty( $heartbeat_settings['interval'] ) ) {
		// 'Fast' is 5
		$global_pulse = is_numeric( $heartbeat_settings['interval'] ) ? absint( $heartbeat_settings['interval'] ) : 5;
	}

	/**
	 * Filters the pulse frequency to be used for the BuddyBoss Activity heartbeat.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param int $value The frequency in seconds between pulses.
	 */
	$bp_activity_pulse = apply_filters( 'bp_activity_heartbeat_pulse', 15 );

	/**
	 * Use the global pulse value unless:
	 * a. the BP-specific value has been specifically filtered, or
	 * b. it doesn't exist (ie, BP will be the only one using the heartbeat,
	 *    so we're responsible for enabling it)
	 */
	if ( has_filter( 'bp_activity_heartbeat_pulse' ) || empty( $global_pulse ) ) {
		$pulse = $bp_activity_pulse;
	} else {
		$pulse = $global_pulse;
	}

	$strings = array_merge(
		$strings,
		array(
			'newest' => __( 'Load Newest', 'buddyboss' ),
			'pulse'  => absint( $pulse ),
		)
	);

	return $strings;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_heartbeat_strings' ) && ! function_exists( 'bp_activity_heartbeat_strings' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_heartbeat_strings()}.
	 *
	 * @deprecated Use bboss_activity_heartbeat_strings() instead.
	 */
	function bp_activity_heartbeat_strings( $strings = array() ) {
		return bboss_activity_heartbeat_strings( $strings );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_core_get_js_strings', 'bp_activity_heartbeat_strings', 10, 1 );

/** Scopes ********************************************************************/

/**
 * Set up activity arguments for use with the 'just-me' scope.
 *
 * @since BuddyPress 2.2.0
 *
 * @param array $retval Empty array by default.
 * @param array $filter Current activity arguments.
 * @return array $retval
 */
function bboss_activity_filter_just_me_scope( $retval = array(), $filter = array() ) {

	// Determine the user_id.
	if ( ! empty( $filter['user_id'] ) ) {
		$user_id = $filter['user_id'];
	} else {
		$user_id = bboss_displayed_user_id()
			? bboss_displayed_user_id()
			: bboss_loggedin_user_id();
	}

	// Should we show all items regardless of sitewide visibility?
	$show_hidden = array();
	if ( ! empty( $user_id ) && bboss_loggedin_user_id() !== $user_id ) {
		$show_hidden = array(
			'column' => 'hide_sitewide',
			'value'  => 0,
		);
	} elseif (
		! empty( $user_id ) &&
		bboss_loggedin_user_id() === $user_id &&
		bboss_is_active( 'groups' ) &&
		(
			bboss_is_activity_directory() ||
			(
				empty( $filter['filter']['user_id'] ) &&
				! empty( $filter['scope'] ) &&
				false !== strpos( $filter['scope'], 'just-me' )
			)
		)
	) {

		// Fetch public groups.
		$public_groups = bboss_groups_get_groups(
			array(
				'fields'   => 'ids',
				'status'   => 'public',
				'per_page' => - 1,
			)
		);
		if ( ! empty( $public_groups['groups'] ) ) {
			$public_groups = $public_groups['groups'];
		} else {
			$public_groups = array();
		}

		$user_groups           = array();
		$logged_in_user_groups = bboss_groups_get_user_groups( bboss_loggedin_user_id() );
		if ( ! empty( $logged_in_user_groups['groups'] ) ) {
			$user_groups = $logged_in_user_groups['groups'];
		}

		$show_hidden = array(
			'relation' => 'OR',
			array(
				'column'  => 'component',
				'value'   => bboss()->groups->id,
				'compare' => '!=',
			),
			array(
				'relation' => 'AND',
				array(
					'column' => 'component',
					'value'  => bboss()->groups->id,
				),
				array(
					'relation' => 'OR',
					array(
						'column'  => 'item_id',
						'compare' => 'IN',
						'value'   => (array) $public_groups,
					),
					array(
						'column'  => 'item_id',
						'compare' => 'IN',
						'value'   => (array) $user_groups,
					),
				),
			),
		);
	}

	$privacy = array( 'public' );

	if ( is_user_logged_in() ) {
		$privacy[] = 'loggedin';
		if ( bboss_is_active( 'friends' ) ) {

			// Determine friends of user.
			$friends = bboss_friends_get_friend_user_ids( $user_id );

			if ( bboss_loggedin_user_id() === $user_id || bboss_is_activity_directory() ) {
				$friends[] = bboss_loggedin_user_id();
			}

			if ( ! empty( $friends ) && in_array( bboss_loggedin_user_id(), $friends, true ) ) {
				$privacy[] = 'friends';
			}
		}

		if ( bboss_loggedin_user_id() === $user_id ) {
			$privacy[] = 'onlyme';
		}
	}

	$retval = array(
		'relation' => 'AND',
		array(
			'column' => 'user_id',
			'value'  => $user_id,
		),
		array(
			'column'  => 'privacy',
			'value'   => $privacy,
			'compare' => 'IN',
		),
		$show_hidden,

		// Overrides.
		'override' => array(
			// 'display_comments' => bp_show_streamed_activity_comment() ? 'stream' : 'threaded',
			'filter'      => array( 'user_id' => 0 ),
			'show_hidden' => true,
		),
	);

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_filter_just_me_scope' ) && ! function_exists( 'bp_activity_filter_just_me_scope' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_filter_just_me_scope()}.
	 *
	 * @deprecated Use bboss_activity_filter_just_me_scope() instead.
	 */
	function bp_activity_filter_just_me_scope( $retval = array(), $filter = array() ) {
		return bboss_activity_filter_just_me_scope( $retval, $filter );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_activity_set_just-me_scope_args', 'bp_activity_filter_just_me_scope', 10, 2 );

/**
 * Set up activity arguments for use with the 'public' scope.
 *
 * @since BuddyBoss 1.4.3
 *
 * @param array $retval Empty array by default.
 * @param array $filter Current activity arguments.
 * @return array $retval
 */
function bboss_activity_filter_public_scope( $retval = array(), $filter = array() ) {

	$privacy = array( 'public' );
	if ( bboss_loggedin_user_id() ) {
		$privacy[] = 'loggedin';
	}

	$retval = array(
		'relation' => 'AND',
		array(
			'column'  => 'privacy',
			'value'   => $privacy,
			'compare' => 'IN',
		),
		array(
			'column' => 'hide_sitewide',
			'value'  => 0,
		),
	);

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_filter_public_scope' ) && ! function_exists( 'bp_activity_filter_public_scope' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_filter_public_scope()}.
	 *
	 * @deprecated Use bboss_activity_filter_public_scope() instead.
	 */
	function bp_activity_filter_public_scope( $retval = array(), $filter = array() ) {
		return bboss_activity_filter_public_scope( $retval, $filter );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_activity_set_public_scope_args', 'bp_activity_filter_public_scope', 10, 2 );

/**
 * Set up activity arguments for use with the 'favorites' scope.
 *
 * @since BuddyPress 2.2.0
 * @since BuddyBoss 3.7.1 Returns nothing for guests, and hides hidden items of groups the user is not a member of.
 * @since BuddyBoss 3.8.1 Shows friends-only items by the viewer's friends, not the listed member's.
 *
 * @param array $retval Empty array by default.
 * @param array $filter Current activity arguments.
 * @return array $retval
 */
function bboss_activity_filter_favorites_scope( $retval = array(), $filter = array() ) {

	// Determine the user_id.
	if ( ! empty( $filter['user_id'] ) ) {
		$user_id = $filter['user_id'];
	} else {
		$user_id = bboss_displayed_user_id()
			? bboss_displayed_user_id()
			: bboss_loggedin_user_id();
	}

	// Determine the favorites. A guest has none, and asking for user 0 returns everyone's reactions.
	$favs = ! empty( $user_id ) ? bboss_activity_get_user_favorites( $user_id ) : array();
	if ( empty( $favs ) ) {
		$favs = array( 0 );
	}

	// Should we show all items regardless of sitewide visibility?
	$show_hidden = array();
	if ( ! empty( $user_id ) && ( $user_id !== bboss_loggedin_user_id() ) ) {
		$show_hidden = array(
			'column' => 'hide_sitewide',
			'value'  => 0,
		);
	} elseif ( ! empty( $user_id ) && bboss_is_active( 'groups' ) && ! bboss_current_user_can( 'bp_moderate' ) ) {
		// A reaction outlives group membership, and reacting never checked it, so only show
		// hidden group items from the user's own groups (PROD-10649).
		$user_groups = bboss_groups_get_user_groups( $user_id );
		$show_hidden = array(
			'relation' => 'OR',
			array(
				'column' => 'hide_sitewide',
				'value'  => 0,
			),
			array(
				'column'  => 'component',
				'compare' => '!=',
				'value'   => bboss()->groups->id,
			),
			array(
				'column'  => 'item_id',
				'compare' => 'IN',
				'value'   => ! empty( $user_groups['groups'] ) ? array_map( 'intval', $user_groups['groups'] ) : array( 0 ),
			),
		);
	}

	$friends_filter = array();
	$onlyme_filter  = array();
	$privacy        = array( 'public' );
	if ( is_user_logged_in() ) {
		$privacy[] = 'loggedin';

		if ( bboss_is_active( 'friends' ) ) {
			// Friends-only items are for the author and the author's friends, so match the
			// viewer's friends, not those of the member whose reactions are listed (PROD-10890).
			$friends   = bboss_friends_get_friend_user_ids( bboss_loggedin_user_id() );
			$friends[] = bboss_loggedin_user_id();
			$friends   = array_unique( $friends );

			if ( ! empty( $friends ) ) {
				$friends_filter = array(
					'relation' => 'AND',
					array(
						'column'  => 'user_id',
						'compare' => 'IN',
						'value'   => (array) $friends,
					),
					array(
						'column'  => 'privacy',
						'compare' => '=',
						'value'   => 'friends',
					),
					array(
						'column'  => 'id',
						'compare' => 'IN',
						'value'   => (array) $favs,
					),
					$show_hidden,
				);
			}
		}

		if ( $user_id === bboss_loggedin_user_id() ) {
			$onlyme_filter = array(
				'relation' => 'AND',
				array(
					'column'  => 'user_id',
					'compare' => '=',
					'value'   => $user_id,
				),
				array(
					'column'  => 'privacy',
					'compare' => '=',
					'value'   => 'onlyme',
				),
				array(
					'column'  => 'id',
					'compare' => 'IN',
					'value'   => (array) $favs,
				),
				$show_hidden,
			);
			$privacy[]     = 'loggedin';
		}
	}

	$retval = array(
		'relation' => 'AND',
		array(
			'column'  => 'id',
			'compare' => 'IN',
			'value'   => (array) $favs,
		),
		array(
			'column'  => 'privacy',
			'compare' => 'IN',
			'value'   => $privacy,
		),
		$show_hidden,
	);

	if ( empty( $friends_filter ) && empty( $onlyme_filter ) ) {
		$retval['override'] = array(
			'filter'      => array( 'user_id' => 0 ),
			'show_hidden' => true,
		);
	}

	if ( ! empty( $friends_filter ) || ! empty( $onlyme_filter ) ) {
		$retval = array(
			'relation' => 'OR',
			$retval,
			$friends_filter,
			$onlyme_filter,
			// Overrides.
			'override' => array(
				'filter'      => array( 'user_id' => 0 ),
				'show_hidden' => true,
			),
		);
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_filter_favorites_scope' ) && ! function_exists( 'bp_activity_filter_favorites_scope' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_filter_favorites_scope()}.
	 *
	 * @deprecated Use bboss_activity_filter_favorites_scope() instead.
	 */
	function bp_activity_filter_favorites_scope( $retval = array(), $filter = array() ) {
		return bboss_activity_filter_favorites_scope( $retval, $filter );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_activity_set_favorites_scope_args', 'bp_activity_filter_favorites_scope', 10, 2 );

/**
 * Set up activity arguments for use with the 'favorites' scope.
 *
 * @since BuddyPress 2.2.0
 * @since BuddyBoss 3.8.1 Matches nothing when mentions are off, and shows friends-only items by the viewer's friends.
 *
 * @param array $retval Empty array by default.
 * @param array $filter Current activity arguments.
 * @return array $retval
 */
function bboss_activity_filter_mentions_scope( $retval = array(), $filter = array() ) {

	// Are mentions disabled? Then match nothing: an empty condition would leave the query open
	// to every privacy level (PROD-10890).
	if ( ! bboss_activity_do_mentions() ) {
		return array(
			'column' => 'id',
			'value'  => 0,
		);
	}

	// Determine the user_id.
	if ( ! empty( $filter['user_id'] ) ) {
		$user_id = $filter['user_id'];
	} else {
		$user_id = bboss_displayed_user_id()
			? bboss_displayed_user_id()
			: bboss_loggedin_user_id();
	}

	$privacy     = array( 'public' );
	$friends     = array();
	$show_hidden = array();
	$user_groups = array();

	if ( is_user_logged_in() ) {
		$privacy[] = 'loggedin';

		if ( bboss_is_active( 'friends' ) && $user_id ) {
			// Friends-only items are for the author and the author's friends, so match the
			// viewer's friends, not those of the mentioned member (PROD-10890).
			$friends   = bboss_friends_get_friend_user_ids( bboss_loggedin_user_id() );
			$friends[] = bboss_loggedin_user_id();
		}
	}

	if ( bboss_is_active( 'groups' ) ) {

		if ( ! empty( $user_id ) && $user_id !== bboss_loggedin_user_id() ) {
			$show_hidden = array(
				'column' => 'hide_sitewide',
				'value'  => 0,
			);
		}

		// Fetch public groups.
		$public_groups = bboss_groups_get_groups(
			array(
				'fields'   => 'ids',
				'status'   => 'public',
				'per_page' => - 1,
			)
		);

		if ( ! empty( $public_groups['groups'] ) ) {
			$public_groups = $public_groups['groups'];
		} else {
			$public_groups = array();
		}

		if ( is_user_logged_in() ) {
			$groups = bboss_groups_get_user_groups( $user_id );
			if ( ! empty( $groups['groups'] ) ) {
				$user_groups = $groups['groups'];
			} else {
				$user_groups = array();
			}
		}

		$user_groups = array_unique( array_merge( $user_groups, $public_groups ) );
	}

	$privacy_scope = array();
	if ( ! empty( $friends ) ) {
		$privacy_scope[] = array(
			'relation' => 'AND',
			array(
				'column'  => 'user_id',
				'compare' => 'IN',
				'value'   => (array) $friends,
			),
			array(
				'column'  => 'privacy',
				'compare' => '=',
				'value'   => 'friends',
			),
		);
	}

	if ( ! empty( $user_groups ) ) {
		$privacy_scope[] = array(
			'relation' => 'AND',
			array(
				'column'  => 'item_id',
				'compare' => 'IN',
				'value'   => $user_groups,
			),
			array(
				'column' => 'component',
				'value'  => bboss()->groups->id,
			),
			array(
				'column'  => 'privacy',
				'compare' => '=',
				'value'   => 'public',
			),
			$show_hidden,
		);
	}

	$privacy_scope[] = array(
		'relation' => 'AND',
		array(
			'column'  => 'privacy',
			'compare' => 'IN',
			'value'   => $privacy,
		),
		array(
			'column'  => 'component',
			'compare' => '!=',
			'value'   => 'groups',
		),
	);

	if ( ! empty( $privacy_scope ) && count( $privacy_scope ) > 1 ) {
		$privacy_scope['relation'] = 'OR';
	}

	$retval = array(
		'relation' => 'AND',
		array(
			'column'  => 'content',
			'compare' => 'LIKE',

			// Start search at @ symbol and stop search at closing tag delimiter.
			'value'   => '@' . bboss_activity_get_user_mentionname( $user_id ) . '<',
		),
		// Overrides.
		'override' => array(
			// 'display_comments' => bp_show_streamed_activity_comment() ? 'stream' : 'threaded',
			'filter'      => array( 'user_id' => 0 ),
			'show_hidden' => true,
		),
		$privacy_scope,
	);

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_filter_mentions_scope' ) && ! function_exists( 'bp_activity_filter_mentions_scope' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_filter_mentions_scope()}.
	 *
	 * @deprecated Use bboss_activity_filter_mentions_scope() instead.
	 */
	function bp_activity_filter_mentions_scope( $retval = array(), $filter = array() ) {
		return bboss_activity_filter_mentions_scope( $retval, $filter );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_activity_set_mentions_scope_args', 'bp_activity_filter_mentions_scope', 10, 2 );

/**
 * Limit the 'video' and 'document' scopes to lookups of specific activity IDs.
 *
 * These scopes match the hidden sub-activities of every group and profile. Combined with a
 * scope that shows hidden items, such as `favorites,video`, they would list them all. The
 * scope callbacks live in BuddyBoss Add-ons, and older Add-ons versions do not guard them,
 * so apply the same rule as the 'media' scope after them (PROD-10649).
 *
 * @since BuddyBoss 3.7.1
 *
 * @param array $retval Scope query arguments.
 * @param array $filter Current activity arguments.
 *
 * @return array
 */
function bboss_activity_limit_sub_activity_scope_to_ids( $retval = array(), $filter = array() ) {
	// Without IDs the scope matches nothing, also when its component is off: an empty
	// condition would leave the query open to every privacy level.
	if ( empty( $filter['in'] ) ) {
		return array(
			'column' => 'id',
			'value'  => 0,
		);
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_limit_sub_activity_scope_to_ids' ) && ! function_exists( 'bb_activity_limit_sub_activity_scope_to_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_limit_sub_activity_scope_to_ids()}.
	 *
	 * @deprecated Use bboss_activity_limit_sub_activity_scope_to_ids() instead.
	 */
	function bb_activity_limit_sub_activity_scope_to_ids( $retval = array(), $filter = array() ) {
		return bboss_activity_limit_sub_activity_scope_to_ids( $retval, $filter );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-start addons-media
add_filter( 'bp_activity_set_video_scope_args', 'bb_activity_limit_sub_activity_scope_to_ids', 20, 2 );
add_filter( 'bp_activity_set_document_scope_args', 'bb_activity_limit_sub_activity_scope_to_ids', 20, 2 );
// @bbwt-com-end addons-media

/**
 * Filter the members loop on a follow page.
 *
 * This is done so we can return users that:
 *   - the current user is following (on a user page or member directory); or
 *   - are following the displayed user on the displayed user's followers page
 *
 * @since BuddyBoss 1.0.0
 *
 * @param array|string $qs     The querystring for the BP loop.
 * @param string       $object The current object for the querystring.
 *
 * @return array|string Modified querystring
 */
function bboss_add_member_follow_scope_filter( $qs, $object ) {
	// not on the members object? stop now!
	if ( 'members' !== $object ) {
		return $qs;
	}

	// members directory
	if ( ! bboss_is_user() && bboss_is_members_directory() ) {
		$qs_args = bboss_parse_args( $qs );
		// check if members scope is following before manipulating.
		if ( isset( $qs_args['scope'] ) && 'following' === $qs_args['scope'] ) {
			$qs .= '&include=' . bboss_get_following_ids(
				array(
					'user_id' => bboss_loggedin_user_id(),
				)
			);
		}
	}

	return $qs;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_add_member_follow_scope_filter' ) && ! function_exists( 'bp_add_member_follow_scope_filter' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_add_member_follow_scope_filter()}.
	 *
	 * @deprecated Use bboss_add_member_follow_scope_filter() instead.
	 */
	function bp_add_member_follow_scope_filter( $qs, $object ) {
		return bboss_add_member_follow_scope_filter( $qs, $object );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_ajax_querystring', 'bp_add_member_follow_scope_filter', 20, 2 );

/**
 * Set up activity arguments for use with the 'following' scope.
 *
 * For details on the syntax, see {@link BBoss_Activity_Query}.
 *
 * @since BuddyBoss 1.0.0
 * @since BuddyBoss 3.8.1 Matches nothing when activity follow is off.
 *
 * @param array $retval Empty array by default.
 * @param array $filter Current activity arguments.
 *
 * @return array
 */
function bboss_users_filter_activity_following_scope( $retval = array(), $filter = array() ) {

	// Is follow active? If not, match nothing: an empty condition would leave the query open
	// to every privacy level (PROD-10890).
	if ( ! bboss_is_activity_follow_active() ) {
		return array(
			'column' => 'id',
			'value'  => 0,
		);
	}

	// Determine the user_id.
	if ( ! empty( $filter['user_id'] ) ) {
		$user_id = $filter['user_id'];
	} else {
		$user_id = bboss_displayed_user_id()
			? bboss_displayed_user_id()
			: bboss_loggedin_user_id();
	}

	// Determine following of user.
	$following_ids = bboss_get_following(
		array(
			'user_id' => $user_id,
		)
	);

	if ( empty( $following_ids ) ) {
		$following_ids = array( 0 );
	}

	$privacy = array( 'public' );
	if ( bboss_loggedin_user_id() ) {
		$privacy[] = 'loggedin';
	}

	$friends_follow = array();
	if ( bboss_is_active( 'friends' ) && $user_id === bboss_loggedin_user_id() ) {
		// Determine friends of user.
		$friends = bboss_friends_get_friend_user_ids( $user_id );
		if ( ! empty( $friends ) ) {

			$friends_follower_ids = array_intersect( $following_ids, $friends );
			if ( ! empty( $friends_follower_ids ) ) {
				$friends_follow[] = array(
					'relation' => 'AND',
					array(
						'column'  => 'user_id',
						'compare' => 'IN',
						'value'   => (array) $friends_follower_ids,
					),
					array(
						'column'  => 'privacy',
						'compare' => '=',
						'value'   => 'friends',
					),
				);
			}
		}
	}

	$friends_follow[] = array(
		'relation' => 'AND',
		array(
			'column'  => 'user_id',
			'compare' => 'IN',
			'value'   => (array) $following_ids,
		),
		array(
			'column'  => 'privacy',
			'compare' => 'IN',
			'value'   => (array) $privacy,
		),
	);

	if ( ! empty( $friends_follow ) && count( $friends_follow ) > 1 ) {
		$friends_follow['relation'] = 'OR';
	}

	$retval = array(
		'relation' => 'AND',
		$friends_follow,

		// we should only be able to view sitewide activity content for those the user
		// is following.
		array(
			'column' => 'hide_sitewide',
			'value'  => 0,
		),

		// overrides.
		'override' => array(
			'filter'      => array(
				'user_id' => 0,
			),
			'show_hidden' => true,
		),
	);

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_users_filter_activity_following_scope' ) && ! function_exists( 'bp_users_filter_activity_following_scope' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_users_filter_activity_following_scope()}.
	 *
	 * @deprecated Use bboss_users_filter_activity_following_scope() instead.
	 */
	function bp_users_filter_activity_following_scope( $retval = array(), $filter = array() ) {
		return bboss_users_filter_activity_following_scope( $retval, $filter );
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bp_activity_set_following_scope_args', 'bp_users_filter_activity_following_scope', 10, 2 );

/**
 * Do not add the activity if uncheck the options from the
 * backend BuddyBoss > Settings > Activity > Posts in Activity Feed >BuddyBoss Platform
 *
 * @param $activity_object
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_activity_remove_platform_updates( $activity_object ) {

	if ( false === bboss_platform_is_feed_enable( 'bp-feed-platform-' . $activity_object->type ) ) {
		$activity_object->type = false;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_remove_platform_updates' ) && ! function_exists( 'bp_activity_remove_platform_updates' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_remove_platform_updates()}.
	 *
	 * @deprecated Use bboss_activity_remove_platform_updates() instead.
	 */
	function bp_activity_remove_platform_updates( $activity_object ) {
		return bboss_activity_remove_platform_updates( $activity_object );
	}
}
// @bbwt-com-end compat-layer


/**
 * Fix to BuddyBoss media activity data
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_activity_media_fix_data() {

	$privacy    = array( 'public', 'loggedin', 'friends', 'onlyme', 'grouponly', 'media' );
	$meta_query = array(
		array(
			'relation' => 'OR',
			'key'      => 'bp_media_activity',
			'compare'  => 'EXISTS',
		),
	);

	$result = BBoss_Activity_Activity::get(
		array(
			'per_page'    => 10000,
			'privacy'     => $privacy,
			'meta_query'  => $meta_query,
			'show_hidden' => true,
		)
	);

	if ( ! empty( $result['activities'] ) ) {
		foreach ( $result['activities'] as $activity ) {
			$activity = new BBoss_Activity_Activity( $activity->id );

			if ( ! empty( $activity ) ) {
				$activity->privacy        = 'media';
				$activity->title_required = false;
				$activity->save();
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_media_fix_data' ) && ! function_exists( 'bp_activity_media_fix_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_media_fix_data()}.
	 *
	 * @deprecated Use bboss_activity_media_fix_data() instead.
	 */
	function bp_activity_media_fix_data() {
		return bboss_activity_media_fix_data();
	}
}
// @bbwt-com-end compat-layer


/**
 * Filter the activities of friends privacy
 *
 * @since BuddyBoss 1.0.0
 * @param $has_activities
 * @param $activities
 *
 * @return mixed
 */
function bboss_activity_has_activity_filter( $has_activities, $activities ) {

	if ( ! $has_activities || ! bboss_is_active( 'friends' ) || ! is_user_logged_in() || is_super_admin() ) {
		return $has_activities;
	}

	if ( ! empty( $activities->activities ) ) {
		foreach ( $activities->activities as $key => $activity ) {

			if ( 'friends' == $activity->privacy && $activity->user_id !== bboss_loggedin_user_id() ) {

				$remove_from_stream = false;
				$is_friend          = bboss_friends_check_friendship( bboss_loggedin_user_id(), $activity->user_id );
				if ( ! $is_friend ) {
					$remove_from_stream = true;
				}

				if ( $remove_from_stream && isset( $activities->activity_count ) ) {
					$activities->activity_count = $activities->activity_count - 1;

					if ( isset( $activities->total_activity_count ) ) {
						$activities->total_activity_count = $activities->total_activity_count - 1;
					}

					unset( $activities->activities[ $key ] );
				}
			}
		}
	}

	$activities->activities = array_values( $activities->activities );
	if ( $activities->activity_count === 0 ) {
		return false;
	}
	return $has_activities;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_has_activity_filter' ) && ! function_exists( 'bp_activity_has_activity_filter' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_has_activity_filter()}.
	 *
	 * @deprecated Use bboss_activity_has_activity_filter() instead.
	 */
	function bp_activity_has_activity_filter( $has_activities, $activities ) {
		return bboss_activity_has_activity_filter( $has_activities, $activities );
	}
}
// @bbwt-com-end compat-layer


/**
 * Filter the activities for document and media privacy
 *
 * @since BuddyBoss 1.4.3
 * @param $has_activities
 * @param $activities
 *
 * @return mixed
 */
function bboss_activity_has_media_activity_filter( $has_activities, $activities ) {

	if ( ! $has_activities || ! bboss_is_active( 'media' ) || ! bboss_is_single_activity() ) {
		return $has_activities;
	}

	if ( ! empty( $activities->activities ) ) {
		foreach ( $activities->activities as $key => $activity ) {
			if ( in_array(
				$activity->privacy,
				array(
					'media',
					// @bbwt-com-start addons-media
					'document',
					// @bbwt-com-end addons-media
				),
				true
			) ) {
				$parent_activity_id = false;
				if ( ! empty( $activity->secondary_item_id ) ) {
					$parent_activity_id = $activity->secondary_item_id;
				} else {
					$attachment_id = BBoss_Media::get_activity_attachment_id( $activity->id );
					if ( ! empty( $attachment_id ) ) {
						$parent_activity_id = get_post_meta( $attachment_id, 'bp_media_parent_activity_id', true );
						// @bbwt-com-start addons-media
					} elseif ( bboss_is_active( 'video' ) ) {
						$attachment_id = BP_Video::get_activity_attachment_id( $activity->id );
						if ( ! empty( $attachment_id ) ) {
							$parent_activity_id = get_post_meta( $attachment_id, 'bp_video_parent_activity_id', true );
						}
						// @bbwt-com-end addons-media
					}
				}

				if ( ! empty( $parent_activity_id ) ) {
					$parent         = new BBoss_Activity_Activity( $parent_activity_id );
					$parent_user    = $parent->user_id;
					$parent_privacy = $parent->privacy;

					if ( 'public' === $parent_privacy ) {
						continue;
					}

					$remove_from_stream = false;

					if ( 'loggedin' === $parent_privacy && ! bboss_loggedin_user_id() ) {
						$remove_from_stream = true;
					}

					if ( false === $remove_from_stream && 'onlyme' === $parent_privacy && bboss_loggedin_user_id() !== $parent_user ) {
						$remove_from_stream = true;
					}

					if ( false === $remove_from_stream && 'friends' === $parent_privacy ) {
						if ( bboss_is_active( 'friends' ) ) {
							$is_friend = bboss_friends_check_friendship( bboss_loggedin_user_id(), $parent_user );
							if ( ! $is_friend && bboss_loggedin_user_id() !== $parent_user ) {
								$remove_from_stream = true;
							}
						} else {
							$remove_from_stream = true;
						}
					}

					if ( $remove_from_stream && isset( $activities->activity_count ) ) {
						$activities->activity_count = $activities->activity_count - 1;

						if ( isset( $activities->total_activity_count ) ) {
							$activities->total_activity_count = $activities->total_activity_count - 1;
						}

						unset( $activities->activities[ $key ] );
					}
				}
			}
		}
	}

	$activities->activities = array_values( $activities->activities );
	if ( 0 === $activities->activity_count ) {
		return false;
	}

	return $has_activities;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_has_media_activity_filter' ) && ! function_exists( 'bp_activity_has_media_activity_filter' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_has_media_activity_filter()}.
	 *
	 * @deprecated Use bboss_activity_has_media_activity_filter() instead.
	 */
	function bp_activity_has_media_activity_filter( $has_activities, $activities ) {
		return bboss_activity_has_media_activity_filter( $has_activities, $activities );
	}
}
// @bbwt-com-end compat-layer


/**
 * Create media activity for each media uploaded
 *
 * @since BuddyBoss 1.2.0
 * @param $media
 */
function bboss_activity_media_add( $media ) {
	global $bp_media_upload_count, $bp_new_activity_comment, $bp_activity_post_update_id, $bp_activity_post_update, $bb_activity_comment_edit, $bb_activity_comment_edit_id;

	// Check the current action is edit activity comment.
	if (
		$bb_activity_comment_edit &&
		isset( $_POST['edit_comment'] ) && // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback; the nonce is checked by the AJAX handler that posts the activity or comment (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).
		! empty( $bb_activity_comment_edit_id ) &&
		! empty( $media ) &&
		empty( $media->activity_id )
	) {
		if ( bboss_is_active( 'groups' ) && empty( $media->group_id ) ) {
			$comment = new BBoss_Activity_Activity( $bb_activity_comment_edit_id );

			if ( ! empty( $comment->item_id ) ) {
				$comment_activity = new BBoss_Activity_Activity( $comment->item_id );
				if ( ! empty( $comment_activity->component ) && bboss()->groups->id === $comment_activity->component ) {
					$media->group_id = $comment_activity->item_id;
				}
			}
		}

		$media->activity_id = $bb_activity_comment_edit_id;
		$media->privacy     = 'comment';
		$media->album_id    = 0;
		$media->save();

		// update activity meta.
		bboss_activity_update_meta( $bb_activity_comment_edit_id, 'bp_media_activity', '1' );
		bboss_activity_update_meta( $bb_activity_comment_edit_id, 'bp_media_id', $media->id );

		// save attachment meta for activity.
		update_post_meta( $media->attachment_id, 'bp_media_activity_id', $bb_activity_comment_edit_id );

		// This is for create new activity or comment or edit activity.
	} elseif ( ! empty( $media ) && empty( $media->activity_id ) ) {
		$parent_activity_id = false;
		if ( ! empty( $bp_activity_post_update ) && ! empty( $bp_activity_post_update_id ) ) {
			$parent_activity_id = (int) $bp_activity_post_update_id;
		}

		if ( $bp_media_upload_count > 1 || ! empty( $bp_new_activity_comment ) ) {

			if ( bboss_is_active( 'groups' ) && ! empty( $bp_new_activity_comment ) && empty( $media->group_id ) ) {
				$comment = new BBoss_Activity_Activity( $bp_new_activity_comment );

				if ( ! empty( $comment->item_id ) ) {
					$comment_activity = new BBoss_Activity_Activity( $comment->item_id );
					if ( ! empty( $comment_activity->component ) && bboss()->groups->id === $comment_activity->component ) {
						$media->group_id = $comment_activity->item_id;
						$media->privacy  = 'comment';
						$media->album_id = 0;
					}
				}
			}

			// Check when new activity coment is empty then set privacy comment - 2121.
			if ( ! empty( $bp_new_activity_comment ) ) {
				$activity_id     = $bp_new_activity_comment;
				$media->privacy  = 'comment';
				$media->album_id = 0;
			} else {
				$args = array(
					'hide_sitewide'  => true,
					'privacy'        => 'media',
					'title_required' => false,
				);

				// Create activity only if not created previously.
				if ( ! empty( $media->group_id ) && bboss_is_active( 'groups' ) ) {
					$args['item_id'] = $media->group_id;
					$args['type']    = 'activity_update';
					$activity_id     = bboss_groups_record_activity( $args );
				} else {
					$activity_id = bboss_activity_post_update( $args );
				}
			}

			if ( $activity_id ) {

				// Support for schedule activity medias only on activity.
				$media->status =
					// @bbwt-com-start paid-activity-features
					'comment' !== $media->privacy && isset( $_POST['activity_action_type'] ) && bboss_get_activity_scheduled_status() === sanitize_text_field( wp_unslash( $_POST['activity_action_type'] ) ) ?bboss_media_get_scheduled_status() : // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback; the nonce is checked by the AJAX handler that posts the activity or comment (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).
					// @bbwt-com-end paid-activity-features
					bboss_media_get_published_status(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback; the nonce is checked by the AJAX handler that posts the activity or comment (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).

				// save media activity id in media.
				$media->activity_id = $activity_id;
				$media->save();

				// update activity meta.
				bboss_activity_update_meta( $activity_id, 'bp_media_activity', '1' );
				bboss_activity_update_meta( $activity_id, 'bp_media_id', $media->id );

				// save attachment meta for activity.
				update_post_meta( $media->attachment_id, 'bp_media_activity_id', $activity_id );

				if ( $parent_activity_id ) {

					// If new activity comment is empty - 2121.
					if ( empty( $bp_new_activity_comment ) ) {
						$media_activity                    = new BBoss_Activity_Activity( $activity_id );
						$media_activity->secondary_item_id = $parent_activity_id;
						$media_activity->status            =
							// @bbwt-com-start paid-activity-features
							'comment' !== $media_activity->privacy && isset( $_POST['activity_action_type'] ) && bboss_get_activity_scheduled_status() === sanitize_text_field( wp_unslash( $_POST['activity_action_type'] ) ) ? bboss_get_activity_scheduled_status() : // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only used when it strictly equals bb_get_activity_scheduled_status(); hook callback; the nonce is checked by the AJAX handler that posts the activity or comment (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).
							// @bbwt-com-end paid-activity-features
							bboss_get_activity_published_status(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only used when it strictly equals bb_get_activity_scheduled_status(); hook callback; the nonce is checked by the AJAX handler that posts the activity or comment (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).
						$media_activity->title_required    = false;
						$media_activity->save();
					}

					// save parent activity id in attachment meta.
					update_post_meta( $media->attachment_id, 'bp_media_parent_activity_id', $parent_activity_id );
				}
			}
		} else {

			if ( $parent_activity_id ) {

				// If the media posted in activity comment then set the activity id to comment id.- 2121.
				if ( ! empty( $bp_new_activity_comment ) ) {
					$parent_activity_id = $bp_new_activity_comment;
					$media->privacy     = 'comment';
				}

				// save media activity id in media.
				$media->activity_id = $parent_activity_id;

				// Support for schedule activity medias only on activity.
				$media->status =
					// @bbwt-com-start paid-activity-features
					'comment' !== $media->privacy && isset( $_POST['activity_action_type'] ) && bboss_get_activity_scheduled_status() === sanitize_text_field( wp_unslash( $_POST['activity_action_type'] ) ) ?bboss_media_get_scheduled_status() : // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback; the nonce is checked by the AJAX handler that posts the activity or comment (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).
					// @bbwt-com-end paid-activity-features
					bboss_media_get_published_status(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback; the nonce is checked by the AJAX handler that posts the activity or comment (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).
				$media->save();

				// save parent activity id in attachment meta.
				update_post_meta( $media->attachment_id, 'bp_media_parent_activity_id', $parent_activity_id );
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_media_add' ) && ! function_exists( 'bp_activity_media_add' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_media_add()}.
	 *
	 * @deprecated Use bboss_activity_media_add() instead.
	 */
	function bp_activity_media_add( $media ) {
		return bboss_activity_media_add( $media );
	}
}
// @bbwt-com-end compat-layer


/**
 * Create main activity for the media uploaded and saved.
 *
 * @since BuddyBoss 1.2.0
 *
 * @param $media_ids
 *
 * @return mixed
 */
function bboss_activity_create_parent_media_activity( $media_ids ) {
	global $bp_media_upload_count, $bp_activity_post_update, $bp_media_upload_activity_content, $bb_activity_comment_edit, $bb_activity_comment_edit_id;

	// Return when current action is edit activity comment.
	if ( $bb_activity_comment_edit && isset( $_POST['edit_comment'] ) && ! empty( $bb_activity_comment_edit_id ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback; the nonce is checked by the AJAX handler that posts the activity or comment (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).
		return $media_ids;
	}

	if ( ! empty( $media_ids ) && empty( $bp_activity_post_update ) && ! isset( $_POST['edit'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$added_media_ids = $media_ids;
		$content         = false;

		if ( ! empty( $bp_media_upload_activity_content ) ) {

			/**
			 * Filters the content provided in the activity input field.
			 *
			 * @param string $value Activity message being posted.
			 *
			 * @since BuddyPress 1.2.0
			 */
			$content = apply_filters( 'bp_activity_post_update_content', $bp_media_upload_activity_content );
		}

		$group_id = FILTER_INPUT( INPUT_POST, 'group_id', FILTER_SANITIZE_NUMBER_INT );
		$album_id = false;

		// added fall back to get group_id from media.
		if ( empty( $group_id ) && ! empty( $added_media_ids ) ) {
			$media_object = new BBoss_Media( current( (array) $added_media_ids ) );
			if ( ! empty( $media_object->group_id ) ) {
				$group_id = $media_object->group_id;
			}
		}

		if ( bboss_is_active( 'groups' ) && ! empty( $group_id ) && $group_id > 0 ) {
			// Group subscribers are notified once the media is attached (BuddyBoss Add-ons), not on this post.
			$had_group_subscription_hook = remove_action( 'bp_groups_posted_update', 'bb_subscription_send_subscribe_group_notifications', 11 );

			$activity_id = bboss_groups_post_update(
				array(
					'content'        => $content,
					'group_id'       => $group_id,
					'title_required' => false,
				)
			);
			if ( $had_group_subscription_hook ) {
				add_action( 'bp_groups_posted_update', 'bb_subscription_send_subscribe_group_notifications', 11, 4 );
			}
		} else {
			remove_action( 'bp_activity_posted_update', 'bb_activity_send_email_to_following_post', 10, 3 );
			$activity_id = bboss_activity_post_update(
				array(
					'content'        => $content,
					'title_required' => false,
				)
			);
			add_action( 'bp_activity_posted_update', 'bb_activity_send_email_to_following_post', 10, 3 );
		}

		// save media meta for activity.
		if ( ! empty( $activity_id ) ) {
			$privacy = 'public';

			foreach ( (array) $added_media_ids as $media_id ) {
				$media = new BBoss_Media( $media_id );

				// get one of the media's privacy for the activity privacy.
				$privacy = $media->privacy;

				// get media album id.
				if ( ! empty( $media->album_id ) ) {
					$album_id = $media->album_id;
				}

				if ( 1 === $bp_media_upload_count ) {
					// save media activity id in media.
					$media->activity_id = $activity_id;
					$media->save();
				}

				// save parent activity id in attachment meta.
				update_post_meta( $media->attachment_id, 'bp_media_parent_activity_id', $activity_id );
			}

			bboss_activity_update_meta( $activity_id, 'bp_media_ids', implode( ',', $added_media_ids ) );

			// if media is from album then save album id in activity media.
			if ( ! empty( $album_id ) ) {
				bboss_activity_update_meta( $activity_id, 'bp_media_album_activity', $album_id );
			}

			$main_activity = new BBoss_Activity_Activity( $activity_id );
			if ( empty( $group_id ) ) {
				if ( ! empty( $main_activity ) ) {
					$main_activity->privacy        = $privacy;
					$main_activity->title_required = false;
					$main_activity->save();
				}
			}

			if ( bboss_is_active( 'media' ) && ! empty( $main_activity->id ) && count( $media_ids ) > 1 ) {
				foreach ( $media_ids as $id ) {
					$media = new BBoss_Media( $id );
					if ( ! empty( $media->activity_id ) ) {
						$media_activity = new BBoss_Activity_Activity( $media->activity_id );
						if ( ! empty( $media_activity->id ) ) {
							$media_activity->secondary_item_id = $main_activity->id;
							$media_activity->title_required    = false;
							$media_activity->save();
						}
					}
				}
			}

			if ( ! empty( $main_activity->id ) ) {
				do_action( 'bb_media_after_create_parent_activity', $main_activity->content, $main_activity->user_id, $main_activity->id );
			}
		}
	}

	return $media_ids;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_create_parent_media_activity' ) && ! function_exists( 'bp_activity_create_parent_media_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_create_parent_media_activity()}.
	 *
	 * @deprecated Use bboss_activity_create_parent_media_activity() instead.
	 */
	function bp_activity_create_parent_media_activity( $media_ids ) {
		return bboss_activity_create_parent_media_activity( $media_ids );
	}
}
// @bbwt-com-end compat-layer


/**
 * Update media and activity for media updation and deletion while editing the activity.
 *
 * @param $media_ids
 *
 * @return mixed
 * @since BuddyBoss 1.5.0
 */
function bboss_activity_edit_update_media( $media_ids ) {
	global $bp_activity_edit, $bp_activity_post_update_id;

	if ( ( true === $bp_activity_edit || isset( $_POST['edit'] ) ) && ! empty( $bp_activity_post_update_id ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback; the nonce is checked by the AJAX handler that posts the activity or comment (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).
		$activity_metas = bboss_activity_get_metadata( $bp_activity_post_update_id );

		$old_media_ids = $activity_metas['bp_media_ids'][0] ?? '';
		if ( ! empty( $old_media_ids ) ) {
			$old_media_ids = explode( ',', $old_media_ids );
			$old_media_ids = wp_parse_id_list( $old_media_ids );
			$media_ids     = wp_parse_id_list( $media_ids );

			// old media count 1 and new media uploaded count is greater than 1.
			if ( 1 === count( $old_media_ids ) && 1 < count( $media_ids ) ) {
				$old_media_id = (int) $old_media_ids[0];

				// check if old media id is in new media uploaded.
				if ( in_array( $old_media_id, $media_ids, true ) ) {

					// Create new media activity for old media because it has only parent activity to show right now.
					$old_media = new BBoss_Media( $old_media_id );
					$args      = array(
						'hide_sitewide'  => true,
						'privacy'        => 'media',
						'title_required' => false,
					);

					if ( ! empty( $old_media->group_id ) && bboss_is_active( 'groups' ) ) {
						$args['item_id'] = $old_media->group_id;
						$args['type']    = 'activity_update';
						$activity_id     = bboss_groups_record_activity( $args );
					} else {
						$activity_id = bboss_activity_post_update( $args );
					}

					// media activity for old media is created and it is being assigned to the old media.
					// And media activity is being saved with needed data to figure out everything for it.
					if ( $activity_id ) {
						$old_media->activity_id = $activity_id;
						$old_media->save();

						$media_activity                    = new BBoss_Activity_Activity( $activity_id );
						$media_activity->secondary_item_id = $bp_activity_post_update_id;
						$media_activity->status            =
							// @bbwt-com-start paid-activity-features
							'comment' !== $media_activity->privacy && isset( $_POST['activity_action_type'] ) && bboss_get_activity_scheduled_status() === sanitize_text_field( wp_unslash( $_POST['activity_action_type'] ) ) ? bboss_get_activity_scheduled_status() : // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only used when it strictly equals bb_get_activity_scheduled_status(); hook callback; the nonce is checked by the AJAX handler that posts the activity or comment (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).
							// @bbwt-com-end paid-activity-features
							bboss_get_activity_published_status(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only used when it strictly equals bb_get_activity_scheduled_status(); hook callback; the nonce is checked by the AJAX handler that posts the activity or comment (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).
						$media_activity->title_required    = false;
						$media_activity->save();

						// update activity meta to tell it is media activity.
						bboss_activity_update_meta( $activity_id, 'bp_media_activity', '1' );
						bboss_activity_update_meta( $activity_id, 'bp_media_id', $old_media->id );

						// save attachment meta for activity.
						update_post_meta( $old_media->attachment_id, 'bp_media_activity_id', $activity_id );

						// save parent activity id in attachment meta.
						update_post_meta( $old_media->attachment_id, 'bp_media_parent_activity_id', $bp_activity_post_update_id );
					}
				}

				// old media count is greater than 1 and new media uploaded count is only 1 now.
			} elseif ( 1 < count( $old_media_ids ) && 1 === count( $media_ids ) ) {
				$new_media_id = (int) $media_ids[0];

				// check if new media is in old media uploaded, if yes then delete that media's media activity first.
				if ( in_array( $new_media_id, $old_media_ids, true ) ) {
					$new_media         = new BBoss_Media( $new_media_id );
					$media_activity_id = $new_media->activity_id;

					// delete media's assigned media activity.
					remove_action( 'bp_activity_after_delete', 'bp_media_delete_activity_media' );
					bboss_activity_delete( array( 'id' => $media_activity_id ) );
					add_action( 'bp_activity_after_delete', 'bp_media_delete_activity_media' );

					// save parent activity id in media.
					$new_media->activity_id = $bp_activity_post_update_id;
					$new_media->save();

					// save parent activity id in attachment meta.
					update_post_meta( $new_media->attachment_id, 'bp_media_parent_activity_id', $bp_activity_post_update_id );
				}

				// old media and new media count is same and old media and new media are different.
			} elseif ( 1 === count( $old_media_ids ) && 1 === count( $media_ids ) ) {
				$new_media_id = (int) $media_ids[0];

				// check if new media is not in old media uploaded and.
				if ( ! in_array( $new_media_id, $old_media_ids, true ) ) {
					$old_media_id = $old_media_ids[0];
					$old_media    = new BBoss_Media( $old_media_id );

					// unset the activity id for old media and save it to save activity from deleting after.
					if ( ! empty( $old_media->id ) ) {
						$old_media->activity_id = false;
						$old_media->save();

						// delete attachment activity id meta.
						delete_post_meta( $old_media->attachment_id, 'bp_media_parent_activity_id' );
					}
				}
			}
		}

		// @bbwt-com-start paid-activity-features
		bboss_activity_edit_update_media_status( $media_ids );
		// @bbwt-com-end paid-activity-features
	}

	return $media_ids;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_edit_update_media' ) && ! function_exists( 'bp_activity_edit_update_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_edit_update_media()}.
	 *
	 * @deprecated Use bboss_activity_edit_update_media() instead.
	 */
	function bp_activity_edit_update_media( $media_ids ) {
		return bboss_activity_edit_update_media( $media_ids );
	}
}
// @bbwt-com-end compat-layer


/**
 * Generate permalink for comment mention notification.
 *
 * @since BuddyBoss 1.2.5
 * @since BuddyBoss 3.8.3 Looks up the notification of the member it is rendered for, and the read token is signed for that member.
 *
 * @param $link
 * @param $item_id
 * @param $secondary_item_id
 *
 * @return string
 */
function bboss_activity_new_at_mention_permalink( $link, $item_id, $secondary_item_id ) {

	$activity_obj = new BBoss_Activity_Activity( $item_id );

	if ( 'activity_comment' === $activity_obj->type ) {

		$component_action = 'new_at_mention';
		$component_name   = 'activity';

		if ( ! bboss_enabled_legacy_email_preference() ) {
			$component_action = 'bb_new_mention';
		}

		$recipient_id = bboss_notification_render_user_id();

		$notification = BBoss_Notifications_Notification::get(
			array(
				'user_id'           => ! empty( $recipient_id ) ? $recipient_id : bboss_loggedin_user_id(),
				'item_id'           => $item_id,
				'secondary_item_id' => $secondary_item_id,
				'component_name'    => $component_name,
				'component_action'  => $component_action,
			)
		);

		if ( ! empty( $notification ) ) {
			$id   = current( $notification )->id;
			$link = bboss_notification_add_read_token( add_query_arg( 'crid', (int) $id, bboss_activity_get_permalink( $activity_obj->id ) ), (int) $id );
		}
	}

	return $link;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_new_at_mention_permalink' ) && ! function_exists( 'bp_activity_new_at_mention_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_new_at_mention_permalink()}.
	 *
	 * @deprecated Use bboss_activity_new_at_mention_permalink() instead.
	 */
	function bp_activity_new_at_mention_permalink( $link, $item_id, $secondary_item_id ) {
		return bboss_activity_new_at_mention_permalink( $link, $item_id, $secondary_item_id );
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Create document activity for each document uploaded
 *
 * @param $document
 *
 * @since BuddyBoss 1.2.0
 */
function bboss_activity_document_add( $document ) {
	global $bp_document_upload_count, $bp_new_activity_comment, $bp_activity_post_update_id, $bp_activity_post_update, $bb_activity_comment_edit, $bb_activity_comment_edit_id;

	// The document component code may be absent entirely (it ships from the
	// BuddyBoss Addons plugin) - bail before any bb_document_* call fatals.
	if ( ! bboss_is_active( 'document' ) || ! function_exists( 'bb_document_get_published_status' ) ) {
		return;
	}

	// Check the current action is edit activity comment.
	if (
		$bb_activity_comment_edit &&
		isset( $_POST['edit_comment'] ) && // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback; the nonce is checked by the AJAX handler that posts the activity or comment (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).
		! empty( $bb_activity_comment_edit_id ) &&
		! empty( $document ) &&
		empty( $document->activity_id )
	) {

		if ( bboss_is_active( 'groups' ) && empty( $document->group_id ) ) {
			$comment = new BBoss_Activity_Activity( $bb_activity_comment_edit_id );
			if ( ! empty( $comment->item_id ) ) {
				$comment_activity = new BBoss_Activity_Activity( $comment->item_id );
				if ( ! empty( $comment_activity->component ) && bboss()->groups->id === $comment_activity->component ) {
					$document->group_id = $comment_activity->item_id;
				}
			}
		}

		$document->activity_id = $bb_activity_comment_edit_id;
		$document->privacy     = 'comment';
		$document->folder_id   = 0;
		$document->save();

		// update activity meta.
		bboss_activity_update_meta( $bb_activity_comment_edit_id, 'bp_document_activity', '1' );
		bboss_activity_update_meta( $bb_activity_comment_edit_id, 'bp_document_id', $document->id );

		// save attachment meta for activity.
		update_post_meta( $document->attachment_id, 'bp_document_activity_id', $bb_activity_comment_edit_id );

		// This is for create new activity or comment or edit activity.
	} elseif ( ! empty( $document ) && empty( $document->activity_id ) ) {
		$parent_activity_id = false;
		if ( ! empty( $bp_activity_post_update ) && ! empty( $bp_activity_post_update_id ) ) {
			$parent_activity_id = (int) $bp_activity_post_update_id;
		}

		if ( $bp_document_upload_count > 1 || ! empty( $bp_new_activity_comment ) ) {

			if ( bboss_is_active( 'groups' ) && ! empty( $bp_new_activity_comment ) && empty( $document->group_id ) ) {
				$comment = new BBoss_Activity_Activity( $bp_new_activity_comment );

				if ( ! empty( $comment->item_id ) ) {
					$comment_activity = new BBoss_Activity_Activity( $comment->item_id );
					if ( ! empty( $comment_activity->component ) && bboss()->groups->id === $comment_activity->component ) {
						$document->group_id  = $comment_activity->item_id;
						$document->privacy   = 'comment';
						$document->folder_id = 0;
					}
				}
			}

			// Check when new activity coment is empty then set privacy comment - 2121.
			if ( ! empty( $bp_new_activity_comment ) ) {
				$activity_id         = $bp_new_activity_comment;
				$document->privacy   = 'comment';
				$document->folder_id = 0;
			} else {

				$args = array(
					'hide_sitewide'  => true,
					'privacy'        => 'document',
					'title_required' => false,
				);

				// Create activity only if not created previously.
				if ( ! empty( $document->group_id ) && bboss_is_active( 'groups' ) ) {
					$args['item_id'] = $document->group_id;
					$args['type']    = 'activity_update';
					$activity_id     = bboss_groups_record_activity( $args );
				} else {
					$activity_id = bboss_activity_post_update( $args );
				}
			}

			if ( $activity_id ) {

				// Support for schedule activity documents only on activity.
				$document->status = 'comment' !== $document->privacy && isset( $_POST['activity_action_type'] ) && bboss_get_activity_scheduled_status() === sanitize_text_field( wp_unslash( $_POST['activity_action_type'] ) ) ?bb_document_get_scheduled_status() : bb_document_get_published_status(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback; the nonce is checked by the AJAX handler that posts the activity or comment (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).

				// save document activity id in document.
				$document->activity_id = $activity_id;
				$document->save();

				// update activity meta.
				bboss_activity_update_meta( $activity_id, 'bp_document_activity', '1' );
				bboss_activity_update_meta( $activity_id, 'bp_document_id', $document->id );

				// save attachment meta for activity.
				update_post_meta( $document->attachment_id, 'bp_document_activity_id', $activity_id );

				if ( $parent_activity_id ) {

					// If new activity comment is empty - 2121.
					if ( empty( $bp_new_activity_comment ) ) {
						$document_activity                    = new BBoss_Activity_Activity( $activity_id );
						$document_activity->secondary_item_id = $parent_activity_id;
						$document_activity->status            = 'comment' !== $document_activity->privacy && isset( $_POST['activity_action_type'] ) && bboss_get_activity_scheduled_status() === sanitize_text_field( wp_unslash( $_POST['activity_action_type'] ) ) ? bboss_get_activity_scheduled_status() :bboss_get_activity_published_status(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only used when it strictly equals bb_get_activity_scheduled_status(); hook callback; the nonce is checked by the AJAX handler that posts the activity or comment (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).
						$document_activity->title_required    = false;
						$document_activity->save();
					}

					// save parent activity id in attachment meta.
					update_post_meta( $document->attachment_id, 'bp_document_parent_activity_id', $parent_activity_id );
				}
			}
		} else {

			if ( $parent_activity_id ) {

				// If the document posted in activity comment then set the activity id to comment id.- 2121.
				if ( ! empty( $bp_new_activity_comment ) ) {
					$parent_activity_id = $bp_new_activity_comment;
					$document->privacy  = 'comment';
				}

				// save document activity id in document.
				$document->activity_id = $parent_activity_id;

				// Support for schedule activity documents only on activity.
				$document->status = 'comment' !== $document->privacy && isset( $_POST['activity_action_type'] ) && bboss_get_activity_scheduled_status() === sanitize_text_field( wp_unslash( $_POST['activity_action_type'] ) ) ?bb_document_get_scheduled_status() : bb_document_get_published_status(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback; the nonce is checked by the AJAX handler that posts the activity or comment (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).
				$document->save();

				// save parent activity id in attachment meta.
				update_post_meta( $document->attachment_id, 'bp_document_parent_activity_id', $parent_activity_id );
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_document_add' ) && ! function_exists( 'bp_activity_document_add' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_document_add()}.
	 *
	 * @deprecated Use bboss_activity_document_add() instead.
	 */
	function bp_activity_document_add( $document ) {
		return bboss_activity_document_add( $document );
	}
}
// @bbwt-com-end compat-layer


/**
 * Create main activity for the media uploaded and saved.
 *
 * @param $document_ids
 *
 * @return mixed
 * @since BuddyBoss 1.2.0
 */
function bboss_activity_create_parent_document_activity( $document_ids ) {
	global $bp_document_upload_count, $bp_activity_post_update, $bp_document_upload_activity_content, $bb_activity_comment_edit, $bb_activity_comment_edit_id;

	// Return when current action is edit activity comment.
	if ( $bb_activity_comment_edit && isset( $_POST['edit_comment'] ) && ! empty( $bb_activity_comment_edit_id ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback; the nonce is checked by the AJAX handler that posts the activity or comment (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).
		return $document_ids;
	}

	if ( ! empty( $document_ids ) && empty( $bp_activity_post_update ) && ! isset( $_POST['edit'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$added_document_ids = $document_ids;
		$content            = false;

		if ( ! empty( $bp_document_upload_activity_content ) ) {

			/**
			 * Filters the content provided in the activity input field.
			 *
			 * @param string $value Activity message being posted.
			 *
			 * @since BuddyPress 1.2.0
			 */
			$content = apply_filters( 'bp_activity_post_update_content', $bp_document_upload_activity_content );
		}

		$group_id  = FILTER_INPUT( INPUT_POST, 'group_id', FILTER_SANITIZE_NUMBER_INT );
		$folder_id = false;

		// added fall back to get group_id from document.
		if ( empty( $group_id ) && ! empty( $added_document_ids ) ) {
			$document_object = new BP_Document( current( (array) $added_document_ids ) );
			if ( ! empty( $document_object->group_id ) ) {
				$group_id = $document_object->group_id;
			}
		}

		if ( bboss_is_active( 'groups' ) && ! empty( $group_id ) && $group_id > 0 ) {
			// Group subscribers are notified once the media is attached (BuddyBoss Add-ons), not on this post.
			$had_group_subscription_hook = remove_action( 'bp_groups_posted_update', 'bb_subscription_send_subscribe_group_notifications', 11 );

			$activity_id = bboss_groups_post_update(
				array(
					'content'        => $content,
					'group_id'       => $group_id,
					'title_required' => false,
				)
			);
			if ( $had_group_subscription_hook ) {
				add_action( 'bp_groups_posted_update', 'bb_subscription_send_subscribe_group_notifications', 11, 4 );
			}
		} else {
			remove_action( 'bp_activity_posted_update', 'bb_activity_send_email_to_following_post', 10, 3 );
			$activity_id = bboss_activity_post_update(
				array(
					'content'        => $content,
					'title_required' => false,
				)
			);
			add_action( 'bp_activity_posted_update', 'bb_activity_send_email_to_following_post', 10, 3 );
		}

		// save document meta for activity.
		if ( ! empty( $activity_id ) ) {
			$privacy = 'public';

			foreach ( (array) $added_document_ids as $document_id ) {
				$document = new BP_Document( $document_id );

				// get one of the media's privacy for the activity privacy.
				$privacy = $document->privacy;

				// get document folder id.
				if ( ! empty( $document->folder_id ) ) {
					$folder_id = $document->folder_id;
				}

				if ( 1 === $bp_document_upload_count ) {
					// save media activity id in media.
					$document->activity_id = $activity_id;
					$document->group_id    = $group_id;
					$document->save();
				}

				// save parent activity id in attachment meta.
				update_post_meta( $document->attachment_id, 'bp_document_parent_activity_id', $activity_id );
			}

			bboss_activity_update_meta( $activity_id, 'bp_document_ids', implode( ',', $added_document_ids ) );

			// if document is from folder then save folder id in activity meta.
			if ( ! empty( $folder_id ) ) {
				bboss_activity_update_meta( $activity_id, 'bp_document_folder_activity', $folder_id );
			}

			$main_activity = new BBoss_Activity_Activity( $activity_id );
			if ( empty( $group_id ) ) {
				if ( ! empty( $main_activity ) ) {
					$main_activity->privacy        = $privacy;
					$main_activity->title_required = false;
					$main_activity->save();
				}
			}

			if ( bboss_is_active( 'document' ) && ! empty( $main_activity->id ) && count( $document_ids ) > 1 ) {
				foreach ( $document_ids as $id ) {
					$document = new BP_Document( $id );
					if ( ! empty( $document->activity_id ) ) {
						$document_activity = new BBoss_Activity_Activity( $document->activity_id );
						if ( ! empty( $document_activity->id ) ) {
							$document_activity->secondary_item_id = $main_activity->id;
							$document_activity->title_required    = false;
							$document_activity->save();
						}
					}
				}
			}

			if ( ! empty( $main_activity->id ) ) {
				do_action( 'bb_document_after_create_parent_activity', $main_activity->content, $main_activity->user_id, $main_activity->id );
			}
		}
	}

	return $document_ids;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_create_parent_document_activity' ) && ! function_exists( 'bp_activity_create_parent_document_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_create_parent_document_activity()}.
	 *
	 * @deprecated Use bboss_activity_create_parent_document_activity() instead.
	 */
	function bp_activity_create_parent_document_activity( $document_ids ) {
		return bboss_activity_create_parent_document_activity( $document_ids );
	}
}
// @bbwt-com-end compat-layer


/**
 * Update document and activity for document updation and deletion while editing the activity.
 *
 * @param $document_ids
 *
 * @return mixed
 * @since BuddyBoss 1.5.0
 */
function bboss_activity_edit_update_document( $document_ids ) {
	global $bp_activity_edit, $bp_activity_post_update_id;

	if ( ( true === $bp_activity_edit || isset( $_POST['edit'] ) ) && ! empty( $bp_activity_post_update_id ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback; the nonce is checked by the AJAX handler that posts the activity or comment (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).
		$activity_metas = bboss_activity_get_metadata( $bp_activity_post_update_id );

		$old_document_ids = $activity_metas['bp_document_ids'][0] ?? '';
		if ( ! empty( $old_document_ids ) ) {
			$old_document_ids = explode( ',', $old_document_ids );
			$old_document_ids = wp_parse_id_list( $old_document_ids );
			$document_ids     = wp_parse_id_list( $document_ids );

			// old document count 1 and new document uploaded count is greater than 1.
			if ( 1 === count( $old_document_ids ) && 1 < count( $document_ids ) ) {
				$old_document_id = (int) $old_document_ids[0];

				// check if old document id is in new document uploaded.
				if ( in_array( $old_document_id, $document_ids, true ) ) {

					// Create new document activity for old document because it has only parent activity to show right now.
					$old_document = new BP_Document( $old_document_id );
					$args         = array(
						'hide_sitewide'  => true,
						'privacy'        => 'document',
						'title_required' => false,
					);

					if ( ! empty( $old_document->group_id ) && bboss_is_active( 'groups' ) ) {
						$args['item_id'] = $old_document->group_id;
						$args['type']    = 'activity_update';
						$activity_id     = bboss_groups_record_activity( $args );
					} else {
						$activity_id = bboss_activity_post_update( $args );
					}

					// document activity for old document is created and it is being assigned to the old document.
					// And document activity is being saved with needed data to figure out everything for it.
					if ( $activity_id ) {
						$old_document->activity_id = $activity_id;
						$old_document->save();

						$document_activity                    = new BBoss_Activity_Activity( $activity_id );
						$document_activity->secondary_item_id = $bp_activity_post_update_id;
						$document_activity->status            = 'comment' !== $document_activity->privacy && isset( $_POST['activity_action_type'] ) && bboss_get_activity_scheduled_status() === sanitize_text_field( wp_unslash( $_POST['activity_action_type'] ) ) ? bboss_get_activity_scheduled_status() :bboss_get_activity_published_status(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only used when it strictly equals bb_get_activity_scheduled_status(); hook callback; the nonce is checked by the AJAX handler that posts the activity or comment (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).
						$document_activity->title_required    = false;
						$document_activity->save();

						// update activity meta to tell it is document activity.
						bboss_activity_update_meta( $activity_id, 'bp_document_activity', '1' );
						bboss_activity_update_meta( $activity_id, 'bp_document_id', $old_document->id );

						// save attachment meta for activity.
						update_post_meta( $old_document->attachment_id, 'bp_document_activity_id', $activity_id );

						// save parent activity id in attachment meta.
						update_post_meta( $old_document->attachment_id, 'bp_document_parent_activity_id', $bp_activity_post_update_id );
					}
				}

				// old document count is greater than 1 and new document uploaded count is only 1 now.
			} elseif ( 1 < count( $old_document_ids ) && 1 === count( $document_ids ) ) {
				$new_document_id = (int) $document_ids[0];

				// check if new document is in old document uploaded, if yes then delete that document's document activity first.
				if ( in_array( $new_document_id, $old_document_ids, true ) ) {
					$new_document         = new BP_Document( $new_document_id );
					$document_activity_id = $new_document->activity_id;

					// delete document's assigned document activity.
					remove_action( 'bp_activity_after_delete', 'bp_document_delete_activity_document' );
					bboss_activity_delete( array( 'id' => $document_activity_id ) );
					add_action( 'bp_activity_after_delete', 'bp_document_delete_activity_document' );

					// save parent activity id in document.
					$new_document->activity_id = $bp_activity_post_update_id;
					$new_document->save();

					// save parent activity id in attachment meta.
					update_post_meta( $new_document->attachment_id, 'bp_document_parent_activity_id', $bp_activity_post_update_id );
				}

				// old document and new document count is same and old document and new document are different.
			} elseif ( 1 === count( $old_document_ids ) && 1 === count( $document_ids ) ) {
				$new_document_id = (int) $document_ids[0];

				// check if new document is not in old document uploaded and.
				if ( ! in_array( $new_document_id, $old_document_ids, true ) ) {
					$old_document_id = $old_document_ids[0];
					$old_document    = new BP_Document( $old_document_id );

					// unset the activity id for old document and save it to save activity from deleting after.
					if ( ! empty( $old_document->id ) ) {
						$old_document->activity_id = false;
						$old_document->save();

						// delete attachment activity id meta.
						delete_post_meta( $old_document->attachment_id, 'bp_document_parent_activity_id' );
					}
				}
			}
		}

		// @bbwt-com-start paid-activity-features
		bboss_activity_edit_update_document_status( $document_ids );
		// @bbwt-com-end paid-activity-features
	}

	return $document_ids;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_edit_update_document' ) && ! function_exists( 'bp_activity_edit_update_document' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_edit_update_document()}.
	 *
	 * @deprecated Use bboss_activity_edit_update_document() instead.
	 */
	function bp_activity_edit_update_document( $document_ids ) {
		return bboss_activity_edit_update_document( $document_ids );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

/**
 * We removing the Edit Button on Document/Media/Video Activity popup until we fully support on popup.
 *
 * @param array $buttons     Buttons Argument.
 * @param int   $activity_id Activity ID.
 *
 * @return mixed
 * @since BuddyBoss 1.7.2
 */
function bboss_nouveau_remove_edit_activity_entry_buttons( $buttons, $activity_id ) {

	$exclude_action_arr = array(
		'media_get_media_description',
		'media_get_activity',
		// @bbwt-com-start addons-media
		'document_get_document_description',
		'document_get_activity',
		'video_get_video_description',
		'video_get_activity',
		// @bbwt-com-end addons-media
	);

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( bboss_is_activity_edit_enabled() && isset( $_REQUEST ) && isset( $_REQUEST['action'] ) && in_array( sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ), $exclude_action_arr, true ) ) {
		$activity = new BBoss_Activity_Activity( $activity_id );
		if ( in_array(
			$activity->privacy,
			array(
				// @bbwt-com-start addons-media
				'document',
				// @bbwt-com-end addons-media
				'media',
				// @bbwt-com-start addons-media
				'video',
				// @bbwt-com-end addons-media
			),
			true
		) ) {
			unset( $buttons['activity_edit'] );
		}
	}

	return $buttons;

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_remove_edit_activity_entry_buttons' ) && ! function_exists( 'bp_nouveau_remove_edit_activity_entry_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_remove_edit_activity_entry_buttons()}.
	 *
	 * @deprecated Use bboss_nouveau_remove_edit_activity_entry_buttons() instead.
	 */
	function bp_nouveau_remove_edit_activity_entry_buttons( $buttons, $activity_id ) {
		return bboss_nouveau_remove_edit_activity_entry_buttons( $buttons, $activity_id );
	}
}
// @bbwt-com-end compat-layer


add_action( 'bp_before_activity_activity_content', 'bp_blogs_activity_content_set_temp_content' );

/**
 * Function which set the temporary content on the blog post activity.
 *
 * @since BuddyBoss 1.5.5
 */
function bboss_blogs_activity_content_set_temp_content() {

	global $activities_template;

	$activity = $activities_template->activity;
	if ( ( 'blogs' === $activity->component ) && isset( $activity->secondary_item_id ) && 'new_blog_' . get_post_type( $activity->secondary_item_id ) === $activity->type ) {
		$content = get_post( $activity->secondary_item_id );
		// If we converted $content to an object earlier, flip it back to a string.
		if ( is_a( $content, 'WP_Post' ) ) {
			$activities_template->activity->content = '&#8203;';
		}
	} elseif ( 'blogs' === $activity->component && 'new_blog_comment' === $activity->type && $activity->secondary_item_id && $activity->secondary_item_id > 0 ) {
		$activities_template->activity->content = '&#8203;';
	}

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blogs_activity_content_set_temp_content' ) && ! function_exists( 'bp_blogs_activity_content_set_temp_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blogs_activity_content_set_temp_content()}.
	 *
	 * @deprecated Use bboss_blogs_activity_content_set_temp_content() instead.
	 */
	function bp_blogs_activity_content_set_temp_content() {
		return bboss_blogs_activity_content_set_temp_content();
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bp_get_activity_content_body', 'bp_blogs_activity_content_with_read_more', 9999, 2 );

/**
 * Function which set the content on activity blog post.
 *
 * @param $content
 * @param $activity
 *
 * @return string
 *
 * @since BuddyBoss 1.5.5
 */
function bboss_blogs_activity_content_with_read_more( $content, $activity ) {

	if ( ( 'blogs' === $activity->component ) && isset( $activity->secondary_item_id ) && 'new_blog_' . get_post_type( $activity->secondary_item_id ) === $activity->type ) {
		$blog_post = get_post( $activity->secondary_item_id );
		// If we converted $content to an object earlier, flip it back to a string.
		if ( is_a( $blog_post, 'WP_Post' ) ) {
			$content_img = apply_filters( 'bb_add_feature_image_blog_post_as_activity_content', '', $blog_post->ID );
			$post_title  = sprintf( '<a class="bb-post-title-link" href="%s"><span class="bb-post-title">%s</span></a>', esc_url( get_permalink( $blog_post->ID ) ), esc_html( $blog_post->post_title ) );
			$content     = bboss_create_excerpt( bboss_strip_script_and_style_tags( html_entity_decode( get_the_excerpt( $blog_post->ID ), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 ) ) );

			if ( empty( $content ) ) {
				$content = bboss_create_excerpt( bboss_strip_script_and_style_tags( html_entity_decode( $blog_post->post_content, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 ) ) );
			}

			if ( false !== strrpos( $content, __( '&hellip;', 'buddyboss' ) ) ) {
				$content = str_replace( ' [&hellip;]', '&hellip;', $content );
				$content = apply_filters_ref_array( 'bp_get_activity_content', array( $content, $activity ) );
				preg_match( '/<iframe.*src=\"(.*)\".*><\/iframe>/isU', $content, $matches );
				if ( isset( $matches ) && array_key_exists( 0, $matches ) && ! empty( $matches[0] ) ) {
					$iframe  = $matches[0];
					$content = strip_tags( preg_replace( '/<iframe.*?\/iframe>/i', '', $content ), '<a>' );

					$content .= $iframe;
				}
				$content = sprintf( '%1$s <div class="bb-content-wrp">%2$s %3$s</div>', $content_img, $post_title, wpautop( $content ) );
			} else {
				$content = apply_filters_ref_array( 'bp_get_activity_content', array( $content, $activity ) );
				$content = strip_tags( $content, '<a><iframe><img><span><div>' );
				preg_match( '/<iframe.*src=\"(.*)\".*><\/iframe>/isU', $content, $matches );
				if ( isset( $matches ) && array_key_exists( 0, $matches ) && ! empty( $matches[0] ) ) {
					$content = $content;
				}
				$content = sprintf( '%1$s <div class="bb-content-wrp">%2$s %3$s</div>', $content_img, $post_title, wpautop( $content ) );
			}
		}
	} elseif ( 'blogs' === $activity->component && 'new_blog_comment' === $activity->type && $activity->secondary_item_id && $activity->secondary_item_id > 0 ) {
		$comment = get_comment( $activity->secondary_item_id );
		$content = bboss_create_excerpt( html_entity_decode( $comment->comment_content ) );
		if ( false !== strrpos( $content, __( '&hellip;', 'buddyboss' ) ) ) {
			$content     = str_replace( ' [&hellip;]', '&hellip;', $content );
			$append_text = apply_filters( 'bp_activity_excerpt_append_text', __( ' Read more', 'buddyboss' ) );
			$content     = wpautop( sprintf( '%1$s<span class="activity-blog-post-link"><a href="%2$s" rel="nofollow">%3$s</a></span>', $content, get_comment_link( $activity->secondary_item_id ), $append_text ) );
		}
	}

	return $content;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blogs_activity_content_with_read_more' ) && ! function_exists( 'bp_blogs_activity_content_with_read_more' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blogs_activity_content_with_read_more()}.
	 *
	 * @deprecated Use bboss_blogs_activity_content_with_read_more() instead.
	 */
	function bp_blogs_activity_content_with_read_more( $content, $activity ) {
		return bboss_blogs_activity_content_with_read_more( $content, $activity );
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bp_get_activity_content', 'bp_blogs_activity_comment_content_with_read_more', 9999, 2 );

/**
 * Function which set the content on activity blog post comment.
 *
 * @param string               $content  Activity Content.
 * @param BBoss_Activity_Activity $activity Activity Object.
 *
 * @return string
 * @since BuddyBoss 1.5.5
 */
function bboss_blogs_activity_comment_content_with_read_more( $content, $activity ) {

	if ( 'activity_comment' === $activity->type && $activity->item_id && $activity->item_id > 0 ) {
		// Get activity object.
		$comment_activity = new BBoss_Activity_Activity( $activity->item_id );
		if ( 'blogs' === $comment_activity->component && isset( $comment_activity->secondary_item_id ) && 'new_blog_' . get_post_type( $comment_activity->secondary_item_id ) === $comment_activity->type ) {
			$comment_post_type = $comment_activity->secondary_item_id;
			$get_post_type     = get_post_type( $comment_post_type );
			$activity_metas    = bboss_activity_get_metadata( $activity->id );

			$comment_id = $activity_metas['bp_blogs_' . $get_post_type . '_comment_id'][0] ?? '';
			if ( $comment_id ) {
				$comment = get_comment( $comment_id );
				if ( ! empty( $comment->comment_content ) ) {
					if ( apply_filters( 'bp_blogs_activity_comment_content_with_read_more', true ) ) {
						$content = bboss_create_excerpt( make_clickable( html_entity_decode( $comment->comment_content, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 ) ) );
						if ( false !== strrpos( $content, __( '&hellip;', 'buddyboss' ) ) ) {
							$content = str_replace( ' [&hellip;]', '&hellip;', $content );
							$append_text = apply_filters( 'bp_activity_excerpt_append_text', __( ' Read more', 'buddyboss' ) );
							$content = sprintf( '%1$s<span class="activity-blog-post-link"><a href="%2$s" rel="nofollow">%3$s</a></span>', $content, get_comment_link( $comment_id ), $append_text );
						}
					} else {
						$content = make_clickable( html_entity_decode( $comment->comment_content, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 ) );
					}
				}
			}
		}
	}

	return $content;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blogs_activity_comment_content_with_read_more' ) && ! function_exists( 'bp_blogs_activity_comment_content_with_read_more' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blogs_activity_comment_content_with_read_more()}.
	 *
	 * @deprecated Use bboss_blogs_activity_comment_content_with_read_more() instead.
	 */
	function bp_blogs_activity_comment_content_with_read_more( $content, $activity ) {
		return bboss_blogs_activity_comment_content_with_read_more( $content, $activity );
	}
}
// @bbwt-com-end compat-layer


/**
 * Describe activity commnet asscess rules.
 *
 * @since BuddyBoss 1.7.2
 *
 * @param boolean $retval Has comment permission.
 *
 * @return boolean
 */
function bboss_activity_has_comment_access( $retval ) {
	global $activities_template;

	// Check blog post activity comment status.
	if ( bboss_activity_blog_post_acivity( $activities_template->activity ) ) {
		return ! function_exists( 'bboss_blogs_disable_activity_commenting' ) ? false : bboss_blogs_disable_activity_commenting( $retval );
	}

	// Get the current action name.
	$action_name = $activities_template->activity->type;

	// Setup the array of possibly disabled actions.
	$disabled_actions = array(
		'bbp_topic_create',
		'bbp_reply_create',
	);

	// Comment is disabled for discussion and reply discussion.
	if ( in_array( $action_name, $disabled_actions, true ) ) {
		$retval = false;
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_has_comment_access' ) && ! function_exists( 'bb_activity_has_comment_access' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_has_comment_access()}.
	 *
	 * @deprecated Use bboss_activity_has_comment_access() instead.
	 */
	function bb_activity_has_comment_access( $retval ) {
		return bboss_activity_has_comment_access( $retval );
	}
}
// @bbwt-com-end compat-layer


/**
 * Disable the comment reply for discussion activity.
 *
 * Modified to allow replies at max depth for non-blog activities.
 * Replies at max depth will be redirected to parent comments
 * to maintain the depth limit. See bboss_adjust_activity_comment_threading_parent().
 *
 * @since BuddyBoss 1.7.2
 * @since BuddyBoss 2.20.0
 *
 * @param boolean $can_comment Comment permission status.
 * @param object  $comment     Activity data.
 *
 * @return boolean
 */
function bboss_activity_has_comment_reply_access( $can_comment, $comment ) {
	if ( empty( $comment ) ) {
		return $can_comment;
	}

	// Get the current action name.
	$action_name = $comment->type;

	// Setup the array of possibly disabled actions.
	$comment_actions = array(
		'activity_comment',
	);

	// Comment is disabled for discussion and reply discussion.
	if ( in_array( $action_name, $comment_actions, true ) && bboss_acivity_is_topic_comment( $comment->item_id ) ) {
		$can_comment = false;
	}

	// Get the main activity.
	$main_activity = new BBoss_Activity_Activity( $comment->item_id );

	// Disallow replies if threading disabled or depth condition is matched.
	// For blogs component, we still hide the reply button at max depth (WordPress behavior).
	// For other activities, we allow replies at max depth but redirect them to parent comments.
	if ( isset( $main_activity->component ) && 'blogs' === $main_activity->component ) {
		if (
			empty( get_option( 'thread_comments' ) ) ||
			(
				isset( $comment->depth ) &&
				$comment->depth >= get_option( 'thread_comments_depth' )
			)
		) {
			$can_comment = false;
		}
	} else {
		// Only disable if threading is completely disabled.
		// We no longer hide at max depth - instead replies are redirected to parent.
		// See bb_adjust_activity_comment_threading_parent() for the redirection logic.
		if ( false === bboss_is_activity_comment_threading_enabled() ) {
			$can_comment = false;
		}
	}

	return $can_comment;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_has_comment_reply_access' ) && ! function_exists( 'bb_activity_has_comment_reply_access' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_has_comment_reply_access()}.
	 *
	 * @deprecated Use bboss_activity_has_comment_reply_access() instead.
	 */
	function bb_activity_has_comment_reply_access( $can_comment, $comment ) {
		return bboss_activity_has_comment_reply_access( $can_comment, $comment );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add max-depth class to the last threaded level UL element.
 *
 * This function adds a 'bb-threaded-level-max' class to the UL element
 * that contains comments at the maximum threading depth. This allows
 * for CSS styling specific to the deepest comment level.
 *
 * @since BuddyBoss 2.20.0
 *
 * @param string $ul_html The opening UL tag HTML.
 *
 * @return string Modified UL tag HTML with max-depth class if applicable.
 */
function bboss_add_max_depth_class_to_comment_ul( $ul_html ) {
	global $activities_template;

	// Check if threading is enabled.
	if ( ! bboss_is_activity_comment_threading_enabled() ) {
		return $ul_html;
	}

	// Get the current comment being processed.
	$current_comment = isset( $activities_template->activity->current_comment )
		? $activities_template->activity->current_comment
		: null;

	// If no current comment, this is the root level UL, skip it.
	if ( empty( $current_comment ) || ! isset( $current_comment->depth ) ) {
		return $ul_html;
	}

	$max_depth     = (int) bboss_get_activity_comment_threading_depth();
	$current_depth = (int) $current_comment->depth;

	// The UL being created will contain comments at depth = current_depth + 1.
	// If current_depth + 1 equals max_depth, this UL is the max level.
	if ( ( $current_depth + 1 ) === $max_depth ) {
		if ( false !== strpos( $ul_html, 'class="' ) ) {
			$ul_html = str_replace( 'class="', 'class="bb-threaded-level-max ', $ul_html );
		} else {
			$ul_html = str_replace( '<ul ', '<ul class="bb-threaded-level-max" ', $ul_html );
		}
	}

	return $ul_html;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_add_max_depth_class_to_comment_ul' ) && ! function_exists( 'bb_add_max_depth_class_to_comment_ul' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_add_max_depth_class_to_comment_ul()}.
	 *
	 * @deprecated Use bboss_add_max_depth_class_to_comment_ul() instead.
	 */
	function bb_add_max_depth_class_to_comment_ul( $ul_html ) {
		return bboss_add_max_depth_class_to_comment_ul( $ul_html );
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove comment reply button for discussion.
 *
 * @since BuddyBoss 1.7.2
 *
 * @param array $buttons             The list of buttons.
 * @param int   $activity_comment_id The current activity comment ID.
 * @param int   $activity_id         The current activity ID.
 *
 * @return boolean
 */
function bboss_remove_discussion_comment_reply_button( $buttons, $activity_comment_id, $activity_id ) {
	if ( empty( $activity_id ) ) {
		return $buttons;
	}

	$activity = new BBoss_Activity_Activity( $activity_id );

	if ( empty( $activity->id ) ) {
		return $buttons;
	}

	// Get the current action name.
	$action_name = $activity->type;

	// Setup the array of possibly disabled actions.
	$disabled_actions = array(
		'bbp_topic_create',
		'bbp_reply_create',
	);

	// Comment is disabled for discussion and reply discussion.
	if ( ! empty( $buttons['activity_comment_reply'] ) && in_array( $action_name, $disabled_actions, true ) ) {
		$buttons['activity_comment_reply'] = '';
	}

	return $buttons;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_remove_discussion_comment_reply_button' ) && ! function_exists( 'bb_remove_discussion_comment_reply_button' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_remove_discussion_comment_reply_button()}.
	 *
	 * @deprecated Use bboss_remove_discussion_comment_reply_button() instead.
	 */
	function bb_remove_discussion_comment_reply_button( $buttons, $activity_comment_id, $activity_id ) {
		return bboss_remove_discussion_comment_reply_button( $buttons, $activity_comment_id, $activity_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function will check content empty or not for the media, document and gif.
 * If content will empty then return true and allow empty content in DB for the media, document and gif.
 *
 * @param array $data Get post data for the comments.
 *
 * @return bool
 */
function bboss_check_is_activity_content_empty( $data ) {
	if ( empty( trim( wp_strip_all_tags( $data['content'] ) ) ) && (
		// @bbwt-com-start addons-media
		isset( $data['gif_data'] ) ||
		// @bbwt-com-end addons-media
		isset( $data['media'] )
		// @bbwt-com-start addons-media
		|| isset( $data['document'] )
		// @bbwt-com-end addons-media
	) ) {
		return true;
	} elseif ( empty( trim( wp_strip_all_tags( $data['content'] ) ) ) && (
		// @bbwt-com-start addons-media
		isset( $data['media_gif'] ) ||
		// @bbwt-com-end addons-media
		isset( $data['bp_media_ids'] )
		// @bbwt-com-start addons-media
		|| isset( $data['bp_documents'] )
		// @bbwt-com-end addons-media
	) ) {
		return true;
	} elseif ( ! empty( trim( wp_strip_all_tags( $data['content'] ) ) ) ) {
		return true;
	} else {
		return false;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_check_is_activity_content_empty' ) && ! function_exists( 'bb_check_is_activity_content_empty' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_check_is_activity_content_empty()}.
	 *
	 * @deprecated Use bboss_check_is_activity_content_empty() instead.
	 */
	function bb_check_is_activity_content_empty( $data ) {
		return bboss_check_is_activity_content_empty( $data );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function will add feature image for blog post in the activity feed content.
 *
 * @param string $content
 * @param int    $blog_post_id
 *
 * @return string $content
 *
 * @since 1.6.4
 */
function bboss_add_feature_image_blog_post_as_activity_content_callback( $content, $blog_post_id ) {
	if ( ! empty( $blog_post_id ) && ! empty( get_post_thumbnail_id( $blog_post_id ) ) ) {
		$content .= sprintf( ' <a class="bb-post-img-link" href="%s"><img src="%s" /></a>', esc_url( get_permalink( $blog_post_id ) ), esc_url( wp_get_attachment_image_url( get_post_thumbnail_id( $blog_post_id ), 'full' ) ) );
	}

	return $content;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_add_feature_image_blog_post_as_activity_content_callback' ) && ! function_exists( 'bb_add_feature_image_blog_post_as_activity_content_callback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_add_feature_image_blog_post_as_activity_content_callback()}.
	 *
	 * @deprecated Use bboss_add_feature_image_blog_post_as_activity_content_callback() instead.
	 */
	function bb_add_feature_image_blog_post_as_activity_content_callback( $content, $blog_post_id ) {
		return bboss_add_feature_image_blog_post_as_activity_content_callback( $content, $blog_post_id );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bb_add_feature_image_blog_post_as_activity_content', 'bb_add_feature_image_blog_post_as_activity_content_callback', 10, 2 );

// @bbwt-com-start addons-media
/**
 * Create video activity for each video uploaded
 *
 * @since BuddyBoss 1.7.0
 *
 * @param object $video Video object.
 */
function bboss_activity_video_add( $video ) {
	global $bp_video_upload_count, $bp_new_activity_comment, $bp_activity_post_update_id, $bp_activity_post_update, $bb_activity_comment_edit, $bb_activity_comment_edit_id;

	// The video component code may be absent entirely (it ships from the
	// BuddyBoss Addons plugin) - bail before any bb_video_* call fatals.
	if ( ! bboss_is_active( 'video' ) || ! function_exists( 'bb_video_get_published_status' ) ) {
		return;
	}

	// Check the current action is edit activity comment.
	if (
		$bb_activity_comment_edit &&
		isset( $_POST['edit_comment'] ) && // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback; the nonce is checked by the AJAX handler that posts the activity or comment (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).
		! empty( $bb_activity_comment_edit_id ) &&
		! empty( $video ) &&
		empty( $video->activity_id )
	) {
		if ( bboss_is_active( 'groups' ) && empty( $video->group_id ) ) {
			$comment = new BBoss_Activity_Activity( $bb_activity_comment_edit_id );

			if ( ! empty( $comment->item_id ) ) {
				$comment_activity = new BBoss_Activity_Activity( $comment->item_id );
				if ( ! empty( $comment_activity->component ) && bboss()->groups->id === $comment_activity->component ) {
					$video->group_id = $comment_activity->item_id;
				}
			}
		}

		$video->activity_id = $bb_activity_comment_edit_id;
		$video->privacy     = 'comment';
		$video->album_id    = 0;
		$video->save();

		// update activity meta.
		bboss_activity_update_meta( $bb_activity_comment_edit_id, 'bp_video_activity', '1' );
		bboss_activity_update_meta( $bb_activity_comment_edit_id, 'bp_video_id', $video->id );

		// save attachment meta for activity.
		update_post_meta( $video->attachment_id, 'bp_video_activity_id', $bb_activity_comment_edit_id );

		// This is for create new activity or comment or edit activity.
	} elseif ( ! empty( $video ) && empty( $video->activity_id ) ) {
		$parent_activity_id = false;
		if ( ! empty( $bp_activity_post_update ) && ! empty( $bp_activity_post_update_id ) ) {
			$parent_activity_id = (int) $bp_activity_post_update_id;
		}

		if ( $bp_video_upload_count > 1 || ! empty( $bp_new_activity_comment ) ) {

			if ( bboss_is_active( 'groups' ) && ! empty( $bp_new_activity_comment ) && empty( $video->group_id ) ) {
				$comment = new BBoss_Activity_Activity( $bp_new_activity_comment );

				if ( ! empty( $comment->item_id ) ) {
					$comment_activity = new BBoss_Activity_Activity( $comment->item_id );
					if ( ! empty( $comment_activity->component ) && bboss()->groups->id === $comment_activity->component ) {
						$video->group_id = $comment_activity->item_id;
						$video->privacy  = 'comment';
						$video->album_id = 0;
					}
				}
			}

			// Check when new activity coment is empty then set privacy comment - 2121.
			if ( ! empty( $bp_new_activity_comment ) ) {
				$activity_id     = $bp_new_activity_comment;
				$video->privacy  = 'comment';
				$video->album_id = 0;
			} else {

				$args = array(
					'hide_sitewide'  => true,
					'privacy'        => 'video',
					'title_required' => false,
				);

				// Create activity only if not created previously.
				if ( ! empty( $video->group_id ) && bboss_is_active( 'groups' ) ) {
					$args['item_id'] = $video->group_id;
					$args['type']    = 'activity_update';
					$activity_id     = bboss_groups_record_activity( $args );
				} else {
					$activity_id = bboss_activity_post_update( $args );
				}
			}

			if ( $activity_id ) {

				// Support for schedule activity videos only on activity.
				$video->status = 'comment' !== $video->privacy && isset( $_POST['activity_action_type'] ) && bboss_get_activity_scheduled_status() === sanitize_text_field( wp_unslash( $_POST['activity_action_type'] ) ) ?bb_video_get_scheduled_status() : bb_video_get_published_status(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback; the nonce is checked by the AJAX handler that posts the activity or comment (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).

				// save video activity id in video.
				$video->activity_id = $activity_id;
				$video->save();

				// update activity meta.
				bboss_activity_update_meta( $activity_id, 'bp_video_activity', '1' );
				bboss_activity_update_meta( $activity_id, 'bp_video_id', $video->id );

				// save attachment meta for activity.
				update_post_meta( $video->attachment_id, 'bp_video_activity_id', $activity_id );

				if ( $parent_activity_id ) {

					// If new activity comment is empty - 2121.
					if ( empty( $bp_new_activity_comment ) ) {
						$video_activity                    = new BBoss_Activity_Activity( $activity_id );
						$video_activity->secondary_item_id = $parent_activity_id;
						$video_activity->status            = 'comment' !== $video_activity->privacy && isset( $_POST['activity_action_type'] ) && bboss_get_activity_scheduled_status() === sanitize_text_field( wp_unslash( $_POST['activity_action_type'] ) ) ? bboss_get_activity_scheduled_status() :bboss_get_activity_published_status(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only used when it strictly equals bb_get_activity_scheduled_status(); hook callback; the nonce is checked by the AJAX handler that posts the activity or comment (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).
						$video_activity->title_required    = false;
						$video_activity->save();
					}

					// save parent activity id in attachment meta.
					update_post_meta( $video->attachment_id, 'bp_video_parent_activity_id', $parent_activity_id );
				}
			}
		} else {

			if ( $parent_activity_id ) {

				// If the video posted in activity comment then set the activity id to comment id.- 2121.
				if ( ! empty( $bp_new_activity_comment ) ) {
					$parent_activity_id = $bp_new_activity_comment;
					$video->privacy     = 'comment';
				}

				// save video activity id in video.
				$video->activity_id = $parent_activity_id;

				// Support for schedule activity videos only on activity.
				$video->status = 'comment' !== $video->privacy && isset( $_POST['activity_action_type'] ) && bboss_get_activity_scheduled_status() === sanitize_text_field( wp_unslash( $_POST['activity_action_type'] ) ) ?bb_video_get_scheduled_status() : bb_video_get_published_status(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback; the nonce is checked by the AJAX handler that posts the activity or comment (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).
				$video->save();

				// save parent activity id in attachment meta.
				update_post_meta( $video->attachment_id, 'bp_video_parent_activity_id', $parent_activity_id );
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_video_add' ) && ! function_exists( 'bp_activity_video_add' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_video_add()}.
	 *
	 * @deprecated Use bboss_activity_video_add() instead.
	 */
	function bp_activity_video_add( $video ) {
		return bboss_activity_video_add( $video );
	}
}
// @bbwt-com-end compat-layer


/**
 * Create main activity for the video uploaded and saved.
 *
 * @since BuddyBoss 1.7.0
 *
 * @param array $video_ids Video ids.
 *
 * @return mixed
 */
function bboss_activity_create_parent_video_activity( $video_ids ) {
	global $bp_video_upload_count, $bp_activity_post_update, $bp_video_upload_activity_content, $bb_activity_comment_edit, $bb_activity_comment_edit_id;

	// Return when current action is edit activity comment.
	if ( $bb_activity_comment_edit && isset( $_POST['edit_comment'] ) && ! empty( $bb_activity_comment_edit_id ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback; the nonce is checked by the AJAX handler that posts the activity or comment (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).
		return $video_ids;
	}

	if ( ! empty( $video_ids ) && empty( $bp_activity_post_update ) && ! isset( $_POST['edit'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$added_video_ids = $video_ids;
		$content         = false;

		if ( ! empty( $bp_video_upload_activity_content ) ) {

			/**
			 * Filters the content provided in the activity input field.
			 *
			 * @param string $bp_video_upload_activity_content Activity message being posted.
			 *
			 * @since BuddyPress 1.2.0
			 */
			$content = apply_filters( 'bp_activity_post_update_content', $bp_video_upload_activity_content );
		}

		$group_id = FILTER_INPUT( INPUT_POST, 'group_id', FILTER_SANITIZE_NUMBER_INT );
		$album_id = false;

		// added fall back to get group_id from video.
		if ( empty( $group_id ) && ! empty( $added_video_ids ) ) {
			$video_object = new BP_Video( current( (array) $added_video_ids ) );
			if ( ! empty( $video_object->group_id ) ) {
				$group_id = $video_object->group_id;
			}
		}

		if ( bboss_is_active( 'groups' ) && ! empty( $group_id ) && $group_id > 0 ) {
			// Group subscribers are notified once the media is attached (BuddyBoss Add-ons), not on this post.
			$had_group_subscription_hook = remove_action( 'bp_groups_posted_update', 'bb_subscription_send_subscribe_group_notifications', 11 );

			$activity_id = bboss_groups_post_update(
				array(
					'content'        => $content,
					'group_id'       => $group_id,
					'title_required' => false,
				)
			);
			if ( $had_group_subscription_hook ) {
				add_action( 'bp_groups_posted_update', 'bb_subscription_send_subscribe_group_notifications', 11, 4 );
			}
		} else {
			remove_action( 'bp_activity_posted_update', 'bb_activity_send_email_to_following_post', 10, 3 );
			$activity_id = bboss_activity_post_update(
				array(
					'content'        => $content,
					'title_required' => false,
				)
			);
			add_action( 'bp_activity_posted_update', 'bb_activity_send_email_to_following_post', 10, 3 );
		}

		// save video meta for activity.
		if ( ! empty( $activity_id ) ) {
			$privacy = 'public';

			foreach ( (array) $added_video_ids as $video_id ) {
				$video = new BP_Video( $video_id );

				// get one of the video's privacy for the activity privacy.
				$privacy = $video->privacy;

				// get video album id.
				if ( ! empty( $video->album_id ) ) {
					$album_id = $video->album_id;
				}

				if ( 1 === $bp_video_upload_count ) {
					// save video activity id in video.
					$video->activity_id = $activity_id;
					$video->save();
				}

				// save parent activity id in attachment meta.
				update_post_meta( $video->attachment_id, 'bp_video_parent_activity_id', $activity_id );
			}

			bboss_activity_update_meta( $activity_id, 'bp_video_ids', implode( ',', $added_video_ids ) );

			// if video is from album then save album id in activity video.
			if ( ! empty( $album_id ) ) {
				bboss_activity_update_meta( $activity_id, 'bp_video_album_activity', $album_id );
			}

			$main_activity = new BBoss_Activity_Activity( $activity_id );
			if ( empty( $group_id ) ) {
				if ( ! empty( $main_activity ) ) {
					$main_activity->privacy        = $privacy;
					$main_activity->title_required = false;
					$main_activity->save();
				}
			}

			if ( bboss_is_active( 'video' ) && ! empty( $main_activity->id ) && count( $video_ids ) > 1 ) {
				foreach ( $video_ids as $id ) {
					$video = new BP_Video( $id );
					if ( ! empty( $video->activity_id ) ) {
						$video_activity = new BBoss_Activity_Activity( $video->activity_id );
						if ( ! empty( $video_activity->id ) ) {
							$video_activity->secondary_item_id = $main_activity->id;
							$video_activity->title_required    = false;
							$video_activity->save();
						}
					}
				}
			}

			if ( ! empty( $main_activity->id ) ) {
				do_action( 'bb_video_after_create_parent_activity', $main_activity->content, $main_activity->user_id, $main_activity->id );
			}
		}
	}

	return $video_ids;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_create_parent_video_activity' ) && ! function_exists( 'bp_activity_create_parent_video_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_create_parent_video_activity()}.
	 *
	 * @deprecated Use bboss_activity_create_parent_video_activity() instead.
	 */
	function bp_activity_create_parent_video_activity( $video_ids ) {
		return bboss_activity_create_parent_video_activity( $video_ids );
	}
}
// @bbwt-com-end compat-layer


/**
 * Update video and activity for video updation and deletion while editing the activity.
 *
 * @param array $video_ids Video ids.
 *
 * @return mixed
 * @since BuddyBoss 1.7.0
 */
function bboss_activity_edit_update_video( $video_ids ) {
	global $bp_activity_edit, $bp_activity_post_update_id;

	// phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( ( true === $bp_activity_edit || isset( $_POST['edit'] ) ) && ! empty( $bp_activity_post_update_id ) ) {
		$activity_metas = bboss_activity_get_metadata( $bp_activity_post_update_id );

		$old_video_ids = $activity_metas['bp_video_ids'][0] ?? '';
		if ( ! empty( $old_video_ids ) ) {
			$old_video_ids = explode( ',', $old_video_ids );
			$old_video_ids = wp_parse_id_list( $old_video_ids );
			$video_ids     = wp_parse_id_list( $video_ids );

			// old video count 1 and new video uploaded count is greater than 1.
			if ( 1 === count( $old_video_ids ) && 1 < count( $video_ids ) ) {
				$old_video_id = (int) $old_video_ids[0];

				// check if old video id is in new video uploaded.
				if ( in_array( $old_video_id, $video_ids, true ) ) {

					// Create new video activity for old video because it has only parent activity to show right now.
					$old_video = new BP_Video( $old_video_id );
					$args      = array(
						'hide_sitewide'  => true,
						'privacy'        => 'video',
						'title_required' => false,
					);

					if ( ! empty( $old_video->group_id ) && bboss_is_active( 'groups' ) ) {
						$args['item_id'] = $old_video->group_id;
						$args['type']    = 'activity_update';
						$activity_id     = bboss_groups_record_activity( $args );
					} else {
						$activity_id = bboss_activity_post_update( $args );
					}

					// video activity for old video is created and it is being assigned to the old video.
					// And video activity is being saved with needed data to figure out everything for it.
					if ( $activity_id ) {
						$old_video->activity_id = $activity_id;
						$old_video->save();

						$video_activity                    = new BBoss_Activity_Activity( $activity_id );
						$video_activity->secondary_item_id = $bp_activity_post_update_id;
						$video_activity->status            = 'comment' !== $video_activity->privacy && isset( $_POST['activity_action_type'] ) && bboss_get_activity_scheduled_status() === sanitize_text_field( wp_unslash( $_POST['activity_action_type'] ) ) ? bboss_get_activity_scheduled_status() :bboss_get_activity_published_status(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only used when it strictly equals bb_get_activity_scheduled_status(); hook callback; the nonce is checked by the AJAX handler that posts the activity or comment (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).
						$video_activity->title_required    = false;
						$video_activity->save();

						// update activity meta to tell it is video activity.
						bboss_activity_update_meta( $activity_id, 'bp_video_activity', '1' );
						bboss_activity_update_meta( $activity_id, 'bp_video_id', $old_video->id );

						// save attachment meta for activity.
						update_post_meta( $old_video->attachment_id, 'bp_video_activity_id', $activity_id );

						// save parent activity id in attachment meta.
						update_post_meta( $old_video->attachment_id, 'bp_video_parent_activity_id', $bp_activity_post_update_id );
					}
				}

				// old video count is greater than 1 and new video uploaded count is only 1 now.
			} elseif ( 1 < count( $old_video_ids ) && 1 === count( $video_ids ) ) {
				$new_video_id = (int) $video_ids[0];

				// check if new video is in old video uploaded, if yes then delete that video's video activity first.
				if ( in_array( $new_video_id, $old_video_ids, true ) ) {
					$new_video         = new BP_Video( $new_video_id );
					$video_activity_id = $new_video->activity_id;

					// delete video's assigned video activity.
					remove_action( 'bp_activity_after_delete', 'bp_video_delete_activity_video' );
					bboss_activity_delete( array( 'id' => $video_activity_id ) );
					add_action( 'bp_activity_after_delete', 'bp_video_delete_activity_video' );

					// save parent activity id in video.
					$new_video->activity_id = $bp_activity_post_update_id;
					$new_video->save();

					// save parent activity id in attachment meta.
					update_post_meta( $new_video->attachment_id, 'bp_video_parent_activity_id', $bp_activity_post_update_id );
				}

				// old video and new video count is same and old video and new video are different.
			} elseif ( 1 === count( $old_video_ids ) && 1 === count( $video_ids ) ) {
				$new_video_id = (int) $video_ids[0];

				// check if new video is not in old video uploaded and.
				if ( ! in_array( $new_video_id, $old_video_ids, true ) ) {
					$old_video_id = $old_video_ids[0];
					$old_video    = new BP_Video( $old_video_id );

					// unset the activity id for old video and save it to save activity from deleting after.
					if ( ! empty( $old_video->id ) ) {
						$old_video->activity_id = false;
						$old_video->save();

						// delete attachment activity id meta.
						delete_post_meta( $old_video->attachment_id, 'bp_video_parent_activity_id' );
					}
				}
			}
		}

		// @bbwt-com-start paid-activity-features
		bboss_activity_edit_update_video_status( $video_ids );
		// @bbwt-com-end paid-activity-features
	}

	return $video_ids;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_edit_update_video' ) && ! function_exists( 'bp_activity_edit_update_video' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_edit_update_video()}.
	 *
	 * @deprecated Use bboss_activity_edit_update_video() instead.
	 */
	function bp_activity_edit_update_video( $video_ids ) {
		return bboss_activity_edit_update_video( $video_ids );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

/**
 * Function will remove like and comment button for the media/document activity.
 *
 * @param array $buttons     Array of buttons.
 * @param int   $activity_id Activity ID.
 *
 * @return mixed
 *
 * @since BuddyBoss 1.7.8
 */
function bboss_nouveau_get_activity_entry_buttons_callback( $buttons, $activity_id ) {
	$buttons['activity_favorite']            = '';
	$buttons['activity_conversation']        = '';
	$buttons['activity_report']              = '';
	$buttons['activity_comment_reply']       = '';
	$buttons['activity_edit']                = '';
	$buttons['activity_delete']              = '';
	$buttons['activity_state_comment_class'] = 'activity-state-no-comments';
	return $buttons;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_get_activity_entry_buttons_callback' ) && ! function_exists( 'bb_nouveau_get_activity_entry_buttons_callback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_get_activity_entry_buttons_callback()}.
	 *
	 * @deprecated Use bboss_nouveau_get_activity_entry_buttons_callback() instead.
	 */
	function bb_nouveau_get_activity_entry_buttons_callback( $buttons, $activity_id ) {
		return bboss_nouveau_get_activity_entry_buttons_callback( $buttons, $activity_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Action to delete link preview attachment.
 *
 * @param array $activities Array of activities.
 *
 * @since 1.7.6
 */
function bboss_activity_delete_link_review_attachment( $activities ) {
	$activity_ids = wp_parse_id_list( wp_list_pluck( $activities, 'id' ) );

	if ( ! empty( $activity_ids ) ) {
		foreach ( $activity_ids as $activity_id ) {
			$activity_metas = bboss_activity_get_metadata( $activity_id );

			$link_preview_meta = ! empty( $activity_metas['_link_preview_data'][0] ) ? maybe_unserialize( $activity_metas['_link_preview_data'][0] ) : array();
			if ( ! empty( $link_preview_meta ) && ! empty( $link_preview_meta['attachment_id'] ) ) {
				wp_delete_attachment( $link_preview_meta['attachment_id'], true );
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_delete_link_review_attachment' ) && ! function_exists( 'bb_activity_delete_link_review_attachment' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_delete_link_review_attachment()}.
	 *
	 * @deprecated Use bboss_activity_delete_link_review_attachment() instead.
	 */
	function bb_activity_delete_link_review_attachment( $activities ) {
		return bboss_activity_delete_link_review_attachment( $activities );
	}
}
// @bbwt-com-end compat-layer


/**
 * Register the activity notifications.
 *
 * @since BuddyBoss 1.9.3
 */
function bboss_load_activity_notifications() {
	if ( class_exists( 'BBoss_Activity_Notification' ) ) {
		BBoss_Activity_Notification::instance();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_load_activity_notifications' ) && ! function_exists( 'bb_load_activity_notifications' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_load_activity_notifications()}.
	 *
	 * @deprecated Use bboss_load_activity_notifications() instead.
	 */
	function bb_load_activity_notifications() {
		return bboss_load_activity_notifications();
	}
}
// @bbwt-com-end compat-layer


/**
 * Add activity notifications settings to the notifications settings page.
 *
 * @since BuddyPress 1.2.0
 * @since BuddyBoss 3.8.1 The mention label shows the displayed member's mention name.
 */
function bboss_activity_screen_notification_settings() {

	// Bail out if legacy method not enabled.
	if ( false === bboss_enabled_legacy_email_preference() ) {
		return;
	}

	if ( bboss_activity_do_mentions() ) {
		if ( ! $mention = bboss_get_user_meta( bboss_displayed_user_id(), 'notification_activity_new_mention', true ) ) {
			$mention = 'yes';
		}
	}

	if ( ! $reply = bboss_get_user_meta( bboss_displayed_user_id(), 'notification_activity_new_reply', true ) ) {
		$reply = 'yes';
	}

	?>

	<table class="notification-settings" id="activity-notification-settings">
		<thead>
		<tr>
			<th class="icon">&nbsp;</th>
			<th class="title"><?php esc_html_e( 'Activity Feed', 'buddyboss' ); ?></th>
			<th class="yes"><?php esc_html_e( 'Yes', 'buddyboss' ); ?></th>
			<th class="no"><?php esc_html_e( 'No', 'buddyboss' ); ?></th>
		</tr>
		</thead>

		<tbody>
		<?php
		if ( bboss_activity_do_mentions() ) :
			?>
			<tr id="activity-notification-settings-mentions">
				<td>&nbsp;</td>
				<td><?php /* translators: %s: the member's @mention name. */ printf( esc_html__( 'A member mentions you in an update using "@%s"', 'buddyboss' ), esc_html( bboss_activity_get_user_mentionname( bboss_displayed_user_id() ) ) ); ?></td>
				<td class="yes">
					<div class="bp-radio-wrap">
						<input type="radio" name="notifications[notification_activity_new_mention]" id="notification-activity-new-mention-yes" class="bs-styled-radio"
							   value="yes" <?php checked( $mention, 'yes', true ); ?> />
						<label for="notification-activity-new-mention-yes"><span class="bp-screen-reader-text"><?php esc_html_e( 'Yes, send email', 'buddyboss' ); ?></span></label>
					</div>
				</td>
				<td class="no">
					<div class="bp-radio-wrap">
						<input type="radio" name="notifications[notification_activity_new_mention]" id="notification-activity-new-mention-no" class="bs-styled-radio"
							   value="no" <?php checked( $mention, 'no', true ); ?> />
						<label for="notification-activity-new-mention-no"><span class="bp-screen-reader-text"><?php esc_html_e( 'No, do not send email', 'buddyboss' ); ?></span></label>
					</div>
				</td>
			</tr>
		<?php endif; ?>

		<tr id="activity-notification-settings-replies">
			<td>&nbsp;</td>
			<td><?php esc_html_e( "A member replies to an update or comment you've posted", 'buddyboss' ); ?></td>
			<td class="yes">
				<div class="bp-radio-wrap">
					<input type="radio" name="notifications[notification_activity_new_reply]" id="notification-activity-new-reply-yes" class="bs-styled-radio"
						   value="yes" <?php checked( $reply, 'yes', true ); ?> />
					<label for="notification-activity-new-reply-yes"><span class="bp-screen-reader-text"><?php esc_html_e( 'Yes, send email', 'buddyboss' ); ?></span></label>
				</div>
			</td>
			<td class="no">
				<div class="bp-radio-wrap">
					<input type="radio" name="notifications[notification_activity_new_reply]" id="notification-activity-new-reply-no" class="bs-styled-radio"
						   value="no" <?php checked( $reply, 'no', true ); ?> />
					<label for="notification-activity-new-reply-no"><span class="bp-screen-reader-text"><?php esc_html_e( 'No, do not send email', 'buddyboss' ); ?></span></label>
				</div>
			</td>
		</tr>

		<?php

		/**
		 * Fires inside the closing </tbody> tag for activity screen notification settings.
		 *
		 * @since BuddyPress 1.2.0
		 */
		do_action( 'bp_activity_screen_notification_settings' )
		?>
		</tbody>
	</table>

	<?php

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_screen_notification_settings' ) && ! function_exists( 'bp_activity_screen_notification_settings' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_screen_notification_settings()}.
	 *
	 * @deprecated Use bboss_activity_screen_notification_settings() instead.
	 */
	function bp_activity_screen_notification_settings() {
		return bboss_activity_screen_notification_settings();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_notification_settings', 'bp_activity_screen_notification_settings', 1 );

/**
 * Fire an email when someone mentioned users into the blog post comment and post published from Rest API.
 *
 * @since BuddyBoss 2.0.1
 *
 * @param WP_Comment $comment WP_Comment class object.
 *
 * @return void
 */
function bboss_rest_mention_post_type_comment( $comment ) {
	// Bail if not a comment.
	if (
		empty( $comment )
		|| ! $comment instanceof WP_Comment
	) {
		return;
	}

	bboss_mention_post_type_comment( $comment->comment_ID, $comment->comment_approved );

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_rest_mention_post_type_comment' ) && ! function_exists( 'bb_rest_mention_post_type_comment' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_rest_mention_post_type_comment()}.
	 *
	 * @deprecated Use bboss_rest_mention_post_type_comment() instead.
	 */
	function bb_rest_mention_post_type_comment( $comment ) {
		return bboss_rest_mention_post_type_comment( $comment );
	}
}
// @bbwt-com-end compat-layer


add_action( 'rest_after_insert_comment', 'bb_rest_mention_post_type_comment', 10, 1 );

/**
 * Function will send notification to followers when activity posted.
 *
 * @since BuddyBoss 2.2.3
 *
 * @param string $content     Content of the activity post update.
 * @param int    $user_id     ID of the user posting the activity update.
 * @param int    $activity_id ID of the activity item being updated.
 */
function bboss_activity_send_email_to_following_post( $content, $user_id, $activity_id ) {
	global $bp_activity_edit;

	// Return if $activity_id empty or edit activity.
	if ( empty( $activity_id ) || $bp_activity_edit || ! bboss_is_activity_follow_active() ) {
		return;
	}

	$activity = new BBoss_Activity_Activity( $activity_id );

	// Return if main activity post not found or followers empty.
	if (
		empty( $activity ) ||
		'activity' !== $activity->component ||
		in_array(
			$activity->privacy,
			array(
				// @bbwt-com-start addons-media
				'document',
				// @bbwt-com-end addons-media
				'media',
				// @bbwt-com-start addons-media
				'video',
				// @bbwt-com-end addons-media
				'onlyme',
			),
			true
		) ||
		bboss_get_activity_published_status() !== $activity->status
	) {
		return;
	}

	$usernames  = bboss_activity_do_mentions() ? bboss_activity_find_mentions( $content ) : array();
	$parse_args = array(
		'activity'  => $activity,
		'usernames' => $usernames,
		'item_id'   => $user_id,
	);

	// Send notification to followers.
	bboss_activity_create_following_post_notification( $parse_args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_send_email_to_following_post' ) && ! function_exists( 'bb_activity_send_email_to_following_post' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_send_email_to_following_post()}.
	 *
	 * @deprecated Use bboss_activity_send_email_to_following_post() instead.
	 */
	function bb_activity_send_email_to_following_post( $content, $user_id, $activity_id ) {
		return bboss_activity_send_email_to_following_post( $content, $user_id, $activity_id );
	}
}
// @bbwt-com-end compat-layer


add_action( 'bp_activity_posted_update', 'bb_activity_send_email_to_following_post', 10, 3 );
add_action( 'bb_media_after_create_parent_activity', 'bb_activity_send_email_to_following_post', 10, 3 );
// @bbwt-com-start addons-media
add_action( 'bb_document_after_create_parent_activity', 'bb_activity_send_email_to_following_post', 10, 3 );
add_action( 'bb_video_after_create_parent_activity', 'bb_activity_send_email_to_following_post', 10, 3 );
// @bbwt-com-end addons-media
add_action( 'bp_activity_post_type_published', 'bb_activity_send_notification_for_post_type', 10, 3 );

/**
 * Send follower notifications when a post type activity is published (e.g. blog posts).
 *
 * The existing `bboss_activity_send_email_to_following_post()` only handles direct
 * activity updates (component === 'activity'). Blog posts create activities with
 * component === 'blogs' and fire `bp_activity_post_type_published` with a different
 * hook signature. This function bridges that gap.
 *
 * @since BuddyBoss 2.21.0
 *
 * @param int     $activity_id   ID of the newly published activity item.
 * @param WP_Post $post          Post object.
 * @param array   $activity_args Array of activity arguments.
 */
function bboss_activity_send_notification_for_post_type( $activity_id, $post, $activity_args ) {
	// Bail if follow is not active or activity ID is empty.
	if ( empty( $activity_id ) || ! bboss_is_activity_follow_active() ) {
		return;
	}

	$activity = new BBoss_Activity_Activity( $activity_id );

	// Bail if activity not found or not published.
	if (
		empty( $activity->id ) ||
		bboss_get_activity_published_status() !== $activity->status
	) {
		return;
	}

	$content   = ! empty( $activity->content ) ? $activity->content : '';
	$usernames = bboss_activity_do_mentions() ? bboss_activity_find_mentions( $content ) : array();

	$parse_args = array(
		'activity'  => $activity,
		'usernames' => $usernames,
		'item_id'   => $activity->user_id,
	);

	// Send notification to followers.
	bboss_activity_create_following_post_notification( $parse_args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_send_notification_for_post_type' ) && ! function_exists( 'bb_activity_send_notification_for_post_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_send_notification_for_post_type()}.
	 *
	 * @deprecated Use bboss_activity_send_notification_for_post_type() instead.
	 */
	function bb_activity_send_notification_for_post_type( $activity_id, $post, $activity_args ) {
		return bboss_activity_send_notification_for_post_type( $activity_id, $post, $activity_args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function will send notification to following user.
 *
 * @since BuddyBoss 2.2.5
 *
 * @param BBoss_Activity_Follow $follower Contains following data.
 */
function bboss_send_email_to_follower( $follower ) {

	if ( empty( $follower ) || ! bboss_is_activity_follow_active() || empty( $follower->leader_id ) ) {
		return;
	}

	$user_id           = $follower->follower_id; // Current user id.
	$following_user_id = $follower->leader_id; // Following user id.

	if ( true === bboss_is_notification_enabled( $following_user_id, 'bb_following_new' ) ) {
		$args                          = array(
			'tokens' => array(
				'following.id'  => $following_user_id,
				'follower.id'   => $user_id,
				'follower.name' => bboss_core_get_user_displayname( $user_id, $following_user_id ),
				'follower.url'  => esc_url( bboss_core_get_user_domain( $user_id ) ),
			),
		);
		$unsubscribe_args              = array(
			'user_id'           => $following_user_id,
			'notification_type' => 'new-follower',
		);
		$args['tokens']['unsubscribe'] = esc_url( bboss_email_get_unsubscribe_link( $unsubscribe_args ) );
		// Send notification email.
		bboss_send_email( 'new-follower', $following_user_id, $args );
	}

	if ( bboss_is_active( 'notifications' ) ) {
		bboss_notifications_add_notification(
			array(
				'user_id'           => $following_user_id,
				'item_id'           => $follower->id,
				'secondary_item_id' => $user_id,
				'component_name'    => bboss()->activity->id,
				'component_action'  => 'bb_following_new',
				'date_notified'     => bboss_core_current_time(),
				'is_new'            => 1,
			)
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_send_email_to_follower' ) && ! function_exists( 'bb_send_email_to_follower' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_send_email_to_follower()}.
	 *
	 * @deprecated Use bboss_send_email_to_follower() instead.
	 */
	function bb_send_email_to_follower( $follower ) {
		return bboss_send_email_to_follower( $follower );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_start_following', 'bb_send_email_to_follower' );

/**
 * Function will send main activity mention notification.
 *
 * @since BuddyBoss 2.4.40
 *
 * @param string $content     Content of the activity post update.
 * @param int    $user_id     ID of the user posting the activity update.
 * @param int    $activity_id ID of the activity item being updated.
 */
function bboss_bb_activity_at_name_send_emails( $content, $user_id, $activity_id ) {
	$activity = new BBoss_Activity_Activity( $activity_id );
	bboss_activity_at_name_send_emails( $activity );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bb_activity_at_name_send_emails' ) && ! function_exists( 'bb_activity_at_name_send_emails' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bb_activity_at_name_send_emails()}.
	 *
	 * @deprecated Use bboss_bb_activity_at_name_send_emails() instead.
	 */
	function bb_activity_at_name_send_emails( $content, $user_id, $activity_id ) {
		return bboss_bb_activity_at_name_send_emails( $content, $user_id, $activity_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function will send group main activity mention notification.
 *
 * @since BuddyBoss 2.4.40
 *
 * @param string $content     The content of the update.
 * @param int    $user_id     ID of the user posting the update.
 * @param int    $group_id    ID of the group being posted to.
 * @param bool   $activity_id Whether or not the activity recording succeeded.
 */
function bboss_group_activity_at_name_send_emails( $content, $user_id, $group_id, $activity_id ) {
	$activity = new BBoss_Activity_Activity( $activity_id );
	bboss_activity_at_name_send_emails( $activity );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_activity_at_name_send_emails' ) && ! function_exists( 'bb_group_activity_at_name_send_emails' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_activity_at_name_send_emails()}.
	 *
	 * @deprecated Use bboss_group_activity_at_name_send_emails() instead.
	 */
	function bb_group_activity_at_name_send_emails( $content, $user_id, $group_id, $activity_id ) {
		return bboss_group_activity_at_name_send_emails( $content, $user_id, $group_id, $activity_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function will send activity comment mention notification.
 *
 * @since BuddyBoss 2.4.40
 *
 * @param int                  $comment_id ID of the newly posted activity comment.
 * @param array                $r          Array of parsed comment arguments.
 * @param BBoss_Activity_Activity $activity   Activity item being commented on.
 */
function bboss_activity_comment_at_name_send_emails( $comment_id, $r, $activity ) {
	$activity = new BBoss_Activity_Activity( $comment_id );
	bboss_activity_at_name_send_emails( $activity );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_comment_at_name_send_emails' ) && ! function_exists( 'bb_activity_comment_at_name_send_emails' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_comment_at_name_send_emails()}.
	 *
	 * @deprecated Use bboss_activity_comment_at_name_send_emails() instead.
	 */
	function bb_activity_comment_at_name_send_emails( $comment_id, $r, $activity ) {
		return bboss_activity_comment_at_name_send_emails( $comment_id, $r, $activity );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function will remove the mention link count.
 *
 * @param int    $num_links The number of links found.
 * @param string $url       Comment author's URL. Included in allowed links total.
 * @param string $comment   Content of the comment.
 *
 * @since BuddyBoss 2.4.50
 *
 * @return int The max link count for comment moderation.
 */
function bboss_moderation_remove_mention_count( $num_links, $url, $comment ) {

	// Match all links for mentions using preg_match_all.
	$pattern = "/<a\s+class='bp-suggestions-mention'\s+href='(.*?)'/";
	if ( preg_match_all( $pattern, $comment, $matches ) ) {
		$mention_links = $matches[1];
	}

	// No mention links.
	if ( empty( $mention_links ) ) {
		return $num_links;
	}

	return ( $num_links - count( $mention_links ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_moderation_remove_mention_count' ) && ! function_exists( 'bb_moderation_remove_mention_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_moderation_remove_mention_count()}.
	 *
	 * @deprecated Use bboss_moderation_remove_mention_count() instead.
	 */
	function bb_moderation_remove_mention_count( $num_links, $url, $comment ) {
		return bboss_moderation_remove_mention_count( $num_links, $url, $comment );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to add post title in activity meta for the post, and other CPTS.
 * It will help to search CPT in the feed.
 *
 * @since BuddyBoss 2.4.60
 *
 * @param int    $post_id post id of the topic or reply.
 * @param object $post    Post data.
 */
function bboss_cpt_post_title_save( $post_id, $post ) {
	if (
		empty( $post_id ) ||
		empty( bboss()->blogs ) ||
		! bboss_is_active( 'activity' ) ||
		empty( $post ) ||
		empty( $post->post_type ) ||
		! in_array( $post->post_type, bboss_feed_post_types(), true )
	) {
		return;
	}

	$activity_id = bboss_activity_get_activity_id(
		array(
			'component'         => bboss()->blogs->id,
			'type'              => 'new_blog_' . $post->post_type,
			'secondary_item_id' => $post_id,
		)
	);

	if ( empty( $activity_id ) ) {
		return;
	}

	bboss_activity_update_meta( $activity_id, 'post_title', $post->post_title );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_cpt_post_title_save' ) && ! function_exists( 'bb_cpt_post_title_save' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_cpt_post_title_save()}.
	 *
	 * @deprecated Use bboss_cpt_post_title_save() instead.
	 */
	function bb_cpt_post_title_save( $post_id, $post ) {
		return bboss_cpt_post_title_save( $post_id, $post );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the content directly from the blog post comment.
 *
 * @since BuddyBoss 2.4.80
 *
 * @param array $activity_comment_data The Activity comment edit data.
 *
 * @return array $activity_comment_data The Activity comment edit data.
 */
function bboss_blogs_activity_comment_edit_content( $activity_comment_data ) {

	if (
		! empty( $activity_comment_data['id'] ) &&
		! empty( $activity_comment_data['item_id'] )
	) {

		// Get main parent activity object.
		$parent_activity = new BBoss_Activity_Activity( $activity_comment_data['item_id'] );

		if (
			! empty( $parent_activity->id ) &&
			'blogs' === $parent_activity->component &&
			! empty( $parent_activity->secondary_item_id ) &&
			! empty( get_post_type( $parent_activity->secondary_item_id ) ) &&
			'new_blog_' . get_post_type( $parent_activity->secondary_item_id ) === $parent_activity->type
		) {
			$activity_metas = bboss_activity_get_metadata( $activity_comment_data['id'] );

			$comment_id = $activity_metas[ 'bp_blogs_' . get_post_type( $parent_activity->secondary_item_id ) . '_comment_id' ][0] ?? '';
			if ( $comment_id ) {
				$comment = get_comment( $comment_id );
				if ( ! empty( $comment->comment_content ) ) {
					$activity_comment_data['content'] = stripslashes( wpautop( $comment->comment_content ) );
				}
			}
		}
	}

	return $activity_comment_data;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blogs_activity_comment_edit_content' ) && ! function_exists( 'bb_blogs_activity_comment_edit_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blogs_activity_comment_edit_content()}.
	 *
	 * @deprecated Use bboss_blogs_activity_comment_edit_content() instead.
	 */
	function bb_blogs_activity_comment_edit_content( $activity_comment_data ) {
		return bboss_blogs_activity_comment_edit_content( $activity_comment_data );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add template for emojionearea picker.
 *
 * @since BuddyBoss 2.5.80
 */
function bboss_emojionearea_add_popup_template() {
	bboss_get_template_part( 'activity/emojionearea-popup' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_emojionearea_add_popup_template' ) && ! function_exists( 'bb_emojionearea_add_popup_template' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_emojionearea_add_popup_template()}.
	 *
	 * @deprecated Use bboss_emojionearea_add_popup_template() instead.
	 */
	function bb_emojionearea_add_popup_template() {
		return bboss_emojionearea_add_popup_template();
	}
}
// @bbwt-com-end compat-layer


/**
 * Add activity modal template for activity pages.
 *
 * @since BuddyBoss 2.5.80
 */
function bboss_activity_add_modal_template() {
	bboss_get_template_part( 'activity/activity-modal' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_add_modal_template' ) && ! function_exists( 'bb_activity_add_modal_template' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_add_modal_template()}.
	 *
	 * @deprecated Use bboss_activity_add_modal_template() instead.
	 */
	function bb_activity_add_modal_template() {
		return bboss_activity_add_modal_template();
	}
}
// @bbwt-com-end compat-layer


/**
 * Add class to recent activity comment.
 *
 * @since BuddyBoss 2.5.80
 *
 * @param string $class Comment class.
 *
 * @return string $class Comment class.
 */
function bboss_activity_recent_comment_class( $class ) {
	$class .= ' bb-recent-comment';

	return $class;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_recent_comment_class' ) && ! function_exists( 'bb_activity_recent_comment_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_recent_comment_class()}.
	 *
	 * @deprecated Use bboss_activity_recent_comment_class() instead.
	 */
	function bb_activity_recent_comment_class( $class ) {
		return bboss_activity_recent_comment_class( $class );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to update per page for activity.
 *
 * @since BuddyBoss 2.5.80
 *
 * @param string $querystring Current query string.
 * @param string $object      Current template component.
 *
 * @return string The AJAX querystring.
 */
function bboss_activity_directory_set_pagination( $querystring, $object ) {
	if ( 'activity' !== $object || bboss_is_single_activity() ) {
		return $querystring;
	}

	$querystring             = bboss_parse_args( $querystring );
	$querystring['per_page'] = bboss_get_load_activity_per_request();

	return http_build_query( $querystring );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_directory_set_pagination' ) && ! function_exists( 'bb_activity_directory_set_pagination' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_directory_set_pagination()}.
	 *
	 * @deprecated Use bboss_activity_directory_set_pagination() instead.
	 */
	function bb_activity_directory_set_pagination( $querystring, $object ) {
		return bboss_activity_directory_set_pagination( $querystring, $object );
	}
}
// @bbwt-com-end compat-layer


/**
 * Filter the members loop on a followers page.
 *
 * @since BuddyBoss 2.8.20
 *
 * @param array|string $qs     The querystring for the BP loop.
 * @param string       $object The current object for the querystring.
 *
 * @return array|string Modified querystring
 */
function bboss_add_member_followers_scope_filter( $qs, $object ) {
	// not on the members object? stop now!
	if ( 'members' !== $object ) {
		return $qs;
	}

	// members directory
	if ( ! bboss_is_user() && bboss_is_members_directory() ) {
		$qs_args = bboss_parse_args( $qs );
		// check if members scope is followers before manipulating.
		if ( isset( $qs_args['scope'] ) && 'followers' === $qs_args['scope'] ) {
			$qs .= '&include=' . bboss_get_follower_ids(
				array(
					'user_id' => bboss_loggedin_user_id(),
				)
			);
		}
	}

	return $qs;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_add_member_followers_scope_filter' ) && ! function_exists( 'bb_add_member_followers_scope_filter' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_add_member_followers_scope_filter()}.
	 *
	 * @deprecated Use bboss_add_member_followers_scope_filter() instead.
	 */
	function bb_add_member_followers_scope_filter( $qs, $object ) {
		return bboss_add_member_followers_scope_filter( $qs, $object );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_ajax_querystring', 'bb_add_member_followers_scope_filter', 20, 2 );

/**
 * Clear activity parent cache for one or more activities.
 *
 * @since BuddyBoss 2.8.20
 *
 * @param BBoss_Activity_Activity|array $activities Activity object or array of objects.
 *
 * @return void
 */
function bboss_clear_activity_parent_cache( $activities ) {

	// Early bail if no activities provided.
	if ( empty( $activities ) ) {
		return;
	}

	// Get activity IDs based on input type.
	$activity_ids = array();
	if ( is_object( $activities ) && $activities instanceof BBoss_Activity_Activity ) {
		$activity_ids = array( $activities->id );
	} elseif ( is_array( $activities ) ) {
		$activity_ids = wp_parse_id_list( wp_list_pluck( $activities, 'id' ) );
	}

	// Clear cache for each activity ID.
	if ( ! empty( $activity_ids ) ) {
		foreach ( $activity_ids as $activity_id ) {
			wp_cache_delete( 'bb_activity_parent_' . $activity_id, 'bb_activity_parents' );
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_clear_activity_parent_cache' ) && ! function_exists( 'bb_clear_activity_parent_cache' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_clear_activity_parent_cache()}.
	 *
	 * @deprecated Use bboss_clear_activity_parent_cache() instead.
	 */
	function bb_clear_activity_parent_cache( $activities ) {
		return bboss_clear_activity_parent_cache( $activities );
	}
}
// @bbwt-com-end compat-layer


/**
 * Clear activity comment parent cache.
 *
 * @since BuddyBoss 2.8.20
 *
 * @param BBoss_Activity_Activity|array $activities Activity object or array of objects.
 *
 * @return void
 */
function bboss_clear_activity_comment_parent_cache( $activities ) {
	global $wpdb, $bp;

	// Early bail if no activities provided.
	if ( empty( $activities ) ) {
		return;
	}

	// Get activity IDs based on input type.
	$activity_ids = array();
	if ( is_object( $activities ) && $activities instanceof BBoss_Activity_Activity ) {
		$activity_ids = array( $activities->id );
	} elseif ( is_array( $activities ) ) {
		$activity_ids = wp_parse_id_list( wp_list_pluck( $activities, 'id' ) );
	}

	// Clear cache for each activity ID.
	if ( ! empty( $activity_ids ) ) {
		foreach ( $activity_ids as $activity_id ) {
			$main_activity_id = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT item_id FROM {$bp->activity->table_name} WHERE id = %d",
					$activity_id
				)
			);
			if ( $main_activity_id ) {
				wp_cache_delete(
					'bb_activity_comment_parent_' . $activity_id . '_' . $main_activity_id,
					'bb_activity_comment_parents'
				);
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_clear_activity_comment_parent_cache' ) && ! function_exists( 'bb_clear_activity_comment_parent_cache' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_clear_activity_comment_parent_cache()}.
	 *
	 * @deprecated Use bboss_clear_activity_comment_parent_cache() instead.
	 */
	function bb_clear_activity_comment_parent_cache( $activities ) {
		return bboss_clear_activity_comment_parent_cache( $activities );
	}
}
// @bbwt-com-end compat-layer


/**
 * Clear all activity comment parent caches for a main activity.
 *
 * @since BuddyBoss 2.8.20
 *
 * @param array $activities Array of activities.
 *
 * @return void
 */
function bboss_clear_activity_all_comment_parent_caches( $activities ) {
	global $wpdb, $bp;

	// Early bail if no activities provided.
	if ( empty( $activities ) ) {
		return;
	}

	$activity_ids = wp_parse_id_list( wp_list_pluck( $activities, 'id' ) );

	// Clear cache for each activity ID.
	if ( ! empty( $activity_ids ) ) {
		foreach ( $activity_ids as $activity_id ) {
			$comment_ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT id FROM {$bp->activity->table_name}
					WHERE item_id = %d AND type = 'activity_comment'",
					$activity_id
				)
			);

			if ( ! empty( $comment_ids )) {

				// Clear cache for each comment.
				foreach ( $comment_ids as $comment_id ) {
					wp_cache_delete(
						'bb_activity_comment_parent_' . $comment_id . '_' . $activity_id,
						'bb_activity_comment_parents'
					);
				}
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_clear_activity_all_comment_parent_caches' ) && ! function_exists( 'bb_clear_activity_all_comment_parent_caches' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_clear_activity_all_comment_parent_caches()}.
	 *
	 * @deprecated Use bboss_clear_activity_all_comment_parent_caches() instead.
	 */
	function bb_clear_activity_all_comment_parent_caches( $activities ) {
		return bboss_clear_activity_all_comment_parent_caches( $activities );
	}
}
// @bbwt-com-end compat-layer


/**
 * Initialize the Activity Topics Manager.
 * This ensures we only load the manager when needed.
 *
 * @since BuddyBoss 2.8.80
 *
 * @return void True if the activity topics manager is loaded, false otherwise.
 */
function bboss_load_activity_topics_manager() {
	// Only load if activity topics are enabled.
	if ( ! bboss_is_enabled_activity_topics() ) {
		return;
	}

	bboss_activity_topics_manager_instance();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_load_activity_topics_manager' ) && ! function_exists( 'bb_load_activity_topics_manager' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_load_activity_topics_manager()}.
	 *
	 * @deprecated Use bboss_load_activity_topics_manager() instead.
	 */
	function bb_load_activity_topics_manager() {
		return bboss_load_activity_topics_manager();
	}
}
// @bbwt-com-end compat-layer


/**
 * Save topic data for the activity.
 *
 * @since BuddyBoss 2.8.80
 *
 * @param object $activity The activity object.
 *
 * @return void
 */
function bboss_activity_save_topic_data( $activity ) {

	if ( ! bboss_is_enabled_activity_topics() ) {
		return;
	}

	if ( ! isset( $_POST['topic_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- runs on bp_activity_after_save; the nonce is checked by the handler that saves the activity (bp_nouveau_ajax_post_update()).
		return;
	}

	$skip_component = ! in_array( $activity->component, array( 'groups', 'activity' ), true );

	/**
	 * Filter to skip saving topic data based on activity component.
	 *
	 * @since BuddyBoss 2.10.0
	 *
	 * @param bool   $skip_component Whether to skip saving topic data for the component.
	 * @param object $activity       The activity object.
	 */
	$skip_component = apply_filters( 'bb_activity_save_topic_data_component_skip', $skip_component, $activity );
	if ( $skip_component ) {
		return;
	}

	$skip_type = isset( $activity->type ) ? 'activity_update' !== $activity->type : true;

	/**
	 * Filter to skip saving topic data based on a activity type.
	 *
	 * @since BuddyBoss 2.10.0
	 *
	 * @param bool   $skip_type Whether to skip saving topic data for the type.
	 * @param object $activity  The activity object.
	 */
	$skip_type = apply_filters( 'bb_activity_save_topic_data_type_skip', $skip_type, $activity );
	if ( $skip_type ) {
		return;
	}

	$topic_id = intval( $_POST['topic_id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- runs on bp_activity_after_save; the nonce is checked by the handler that saves the activity (bp_nouveau_ajax_post_update()).
	if ( bboss_is_activity_topic_required() && empty( $topic_id ) ) {
		return;
	}

	// Do not save a topic that is not in this feed or that the member may not post in.
	if ( ! empty( $topic_id ) && ! bboss_activity_user_can_save_topic( $topic_id, $activity ) ) {
		return;
	}

	$item_id = isset( $_POST['group_id'] ) ? intval( $_POST['group_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- runs on bp_activity_after_save; the nonce is checked by the handler that saves the activity (bp_nouveau_ajax_post_update()).

	// Add/update the activity topic relationship.
	bboss_activity_topics_manager_instance()->bb_add_activity_topic_relationship(
		array(
			'topic_id'    => $topic_id,
			'activity_id' => $activity->id,
			'component'   => $activity->component,
			'item_id'     => $item_id,
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_save_topic_data' ) && ! function_exists( 'bb_activity_save_topic_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_save_topic_data()}.
	 *
	 * @deprecated Use bboss_activity_save_topic_data() instead.
	 */
	function bb_activity_save_topic_data( $activity ) {
		return bboss_activity_save_topic_data( $activity );
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether the current user may save a topic on an activity.
 *
 * Uses the same checks as the website composer when a topic is required (bboss_nouveau_ajax_post_update()):
 * the topic must exist in the activity's feed (site topics for the activity feed, the group's topics
 * for a group post) and the user must be allowed to post in it. An activity that already carries the
 * topic may keep it, so an edit that does not change the topic is never refused.
 *
 * @since BuddyBoss 3.7.0
 *
 * @param int    $topic_id Topic ID being saved.
 * @param object $activity The activity object.
 *
 * @return bool True if the topic can be saved, false otherwise.
 */
function bboss_activity_user_can_save_topic( $topic_id, $activity ) {
	$topic_id = (int) $topic_id;
	if ( empty( $topic_id ) || empty( $activity ) || ! function_exists( 'bboss_topics_manager_instance' ) ) {
		return false;
	}

	// An edit that keeps the post's own topic changes nothing about the topic.
	if ( ! empty( $activity->id ) ) {
		$existing_topic_id = bboss_activity_topics_manager_instance()->bb_get_activity_topic( $activity->id );
		if ( ! empty( $existing_topic_id ) && (int) $existing_topic_id === $topic_id ) {
			return true;
		}
	}

	$is_group_post = 'groups' === $activity->component;

	// @bbwt-com-start paid-activity-features
	$group_id = $is_group_post ? (int) $activity->item_id : 0;

	if (
		$is_group_post &&
		bboss_is_active( 'groups' ) &&
		! empty( $group_id ) &&
		function_exists( 'bb_is_enabled_group_activity_topics' ) &&
		bb_is_enabled_group_activity_topics() &&
		function_exists( 'bb_can_user_post_to_group_activity_topic' )
	) {
		$group_topic_exists = bboss_topics_manager_instance()->bb_get_topics(
			array(
				'topic_id'  => $topic_id,
				'item_type' => 'groups',
				'fields'    => 'id',
				'item_id'   => $group_id,
			)
		);
		if ( empty( $group_topic_exists ) || empty( $group_topic_exists['topics'] ) ) {
			return false;
		}

		return (bool) bb_can_user_post_to_group_activity_topic( bboss_loggedin_user_id(), $group_id, $topic_id );
	}
	// @bbwt-com-end paid-activity-features

	// Topics belong to the site-wide feed.
	if ( $is_group_post ) {
		return false;
	}

	$args = array(
		'topic_id'  => $topic_id,
		'item_type' => 'activity',
		'fields'    => 'id',
	);

	$topic_exists = bboss_topics_manager_instance()->bb_get_topics( $args );
	if ( empty( $topic_exists ) || empty( $topic_exists['topics'] ) ) {
		return false;
	}

	return (bool) bboss_activity_topics_manager_instance()->bb_can_user_post_to_activity_topic( $topic_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_user_can_save_topic' ) && ! function_exists( 'bb_activity_user_can_save_topic' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_user_can_save_topic()}.
	 *
	 * @deprecated Use bboss_activity_user_can_save_topic() instead.
	 */
	function bb_activity_user_can_save_topic( $topic_id, $activity ) {
		return bboss_activity_user_can_save_topic( $topic_id, $activity );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add LEFT JOIN for unanswered activities filter.
 * This replaces the NOT EXISTS clause with a more performant LEFT JOIN approach.
 *
 * @since BuddyBoss 2.11.0
 *
 * @param string $join_sql   The JOIN SQL to be filtered.
 * @param array  $r          The arguments passed to BBoss_Activity_Activity::get().
 *
 * @return string Modified JOIN SQL.
 */
function bboss_activity_unanswered_only_join_sql_filter( $join_sql, $r ) {
	// Only add the join when unanswered_only is enabled.
	if ( ! empty( $r['filter']['unanswered_only'] ) ) {
		global $bp;

		// Join conditions array.
		$join_conditions['uac.item_id'] = 'uac.item_id = a.id';
		$join_conditions['uac.type']    = "uac.type = 'activity_comment'";

		// Add spam filter conditions to the subquery.
		if ( ! empty( $r['spam'] ) ) {
			if ( 'ham_only' === $r['spam'] ) {
				$join_conditions['uac.is_spam'] = 'uac.is_spam = 0';
			} elseif ( 'spam_only' === $r['spam'] ) {
				$join_conditions['uac.is_spam'] = 'uac.is_spam = 1';
			} else {
				$join_conditions['uac.is_spam'] = 'uac.is_spam = ""';
			}
		}

		/**
		 * Filter the join conditions for unanswered activities.
		 *
		 * @since BuddyBoss 2.11.0
		 *
		 * @param array  $join_conditions The join conditions to be filtered.
		 * @param array  $r               The arguments passed to BBoss_Activity_Activity::get().
		 */
		$join_conditions    = apply_filters( 'bb_activity_unanswered_only_join_conditions', $join_conditions, $r );
		$join_condition_sql = join( ' AND ', $join_conditions );

		$join_sql .= " LEFT JOIN {$bp->activity->table_name} uac ON {$join_condition_sql} ";

		/**
		 * Filter the join SQL for unanswered activities.
		 *
		 * @since BuddyBoss 2.11.0
		 *
		 * @param string $join_sql The join SQL to be filtered.
		 * @param array  $r        The arguments passed to BBoss_Activity_Activity::get().
		 */
		$join_sql = apply_filters( 'bb_activity_get_unanswered_only_join_sql', $join_sql, $r );
	}

	return $join_sql;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_unanswered_only_join_sql_filter' ) && ! function_exists( 'bb_activity_unanswered_only_join_sql_filter' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_unanswered_only_join_sql_filter()}.
	 *
	 * @deprecated Use bboss_activity_unanswered_only_join_sql_filter() instead.
	 */
	function bb_activity_unanswered_only_join_sql_filter( $join_sql, $r ) {
		return bboss_activity_unanswered_only_join_sql_filter( $join_sql, $r );
	}
}
// @bbwt-com-end compat-layer

