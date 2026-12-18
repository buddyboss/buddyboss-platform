<?php
// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'bp_media_album_after_save', 'bp_media_update_media_privacy' );
add_action( 'delete_attachment', 'bp_media_delete_attachment_media', 0 );

// Activity.
add_action( 'bp_after_directory_activity_list', 'bp_media_add_theatre_template' );
add_action( 'bp_after_single_activity_content', 'bp_media_add_theatre_template' );
add_action( 'bp_after_member_activity_content', 'bp_media_add_theatre_template' );
add_action( 'bp_after_group_activity_content', 'bp_media_add_theatre_template' );
add_action( 'bp_after_single_activity', 'bp_media_add_theatre_template' );
add_action( 'bp_activity_entry_content', 'bp_media_activity_entry' );
add_action( 'bp_activity_after_comment_content', 'bp_media_activity_comment_entry' );
add_action( 'bp_activity_posted_update', 'bp_media_update_activity_media_meta', 10, 3 );
add_action( 'bp_groups_posted_update', 'bp_media_groups_activity_update_media_meta', 10, 4 );
add_action( 'bp_activity_comment_posted', 'bp_media_activity_comments_update_media_meta', 10, 3 );
add_action( 'bp_activity_comment_posted_notification_skipped', 'bp_media_activity_comments_update_media_meta', 10, 3 );
add_action( 'bp_activity_after_delete', 'bp_media_delete_activity_media' ); // Delete activity medias.
add_action( 'bp_activity_after_save', 'bp_media_activity_update_media_privacy', 2 );
add_filter( 'bp_activity_get_edit_data', 'bp_media_get_edit_activity_data' );

// Forums.
add_action( 'bbp_template_after_single_topic', 'bp_media_add_theatre_template' );
add_action( 'bbp_new_reply', 'bp_media_forums_new_post_media_save', 999 );
add_action( 'bbp_new_topic', 'bp_media_forums_new_post_media_save', 999 );
add_action( 'edit_post', 'bp_media_forums_new_post_media_save', 999 );

add_filter( 'bbp_get_reply_content', 'bp_media_forums_embed_attachments', 98, 2 );
add_filter( 'bbp_get_topic_content', 'bp_media_forums_embed_attachments', 98, 2 );

// Messages..
add_action( 'messages_message_sent', 'bp_media_attach_media_to_message' );
add_action( 'bp_messages_thread_after_delete', 'bp_media_messages_delete_attached_media', 10, 2 ); // Delete thread medias.
add_action( 'bp_messages_thread_messages_after_update', 'bp_media_user_messages_delete_attached_media', 10, 4 ); // Delete messages medias.
// add_action( 'bp_messages_thread_after_delete', 'bp_group_messages_delete_meta', 10, 2 );.
add_filter( 'bp_messages_message_validated_content', 'bp_media_message_validated_content', 20, 3 );

add_action( 'bp_core_activation_notice', 'bp_media_activation_notice' );
add_action( bboss_ajax_action_hook( 'bp_media_import_status_request' ), 'bp_media_import_status_request' );
add_filter( 'bp_repair_list', 'bp_media_add_admin_repair_items' );

// Download Media.
add_action( 'init', 'bp_media_download_url_file' );

add_filter( 'bp_search_label_search_type', 'bp_media_search_label_search' );

add_filter( 'bp_get_activity_entry_css_class', 'bp_media_activity_entry_css_class' );

// Delete symlinks for media when before saved.
add_action( 'bp_media_before_save', 'bp_media_delete_symlinks' );

// Create symlinks for media when saved.
add_action( 'bp_media_after_save', 'bp_media_create_symlinks' );

// Clear media symlinks on delete.
add_action( 'bp_media_before_delete', 'bp_media_clear_media_symlinks_on_delete', 10 );

// Filter attachments in the query to filter media and documents.
add_filter( 'posts_join', 'bp_media_filter_attachments_query_posts_join', 10, 2 );
add_filter( 'posts_where', 'bp_media_filter_attachments_query_posts_where', 10, 2 );

// @bbwt-com-start addons-media
add_filter( 'bp_get_activity_entry_css_class', 'bp_video_activity_entry_css_class' );
// @bbwt-com-end addons-media

add_action( 'bp_add_rewrite_rules', 'bb_setup_media_preview' );
add_filter( 'query_vars', 'bb_setup_query_media_preview' );
add_action( 'template_include', 'bb_setup_template_for_media_preview', PHP_INT_MAX );

// Setup rewrite rule to access attachment media.
add_action( 'bp_add_rewrite_rules', 'bb_setup_attachment_media_preview' );
add_filter( 'query_vars', 'bb_setup_attachment_media_preview_query' );
add_action( 'template_include', 'bb_setup_attachment_media_preview_template', PHP_INT_MAX );

add_filter( 'bb_activity_comment_get_edit_data', 'bp_media_get_edit_activity_data' );
/**
 * Add Media items for search
 */
function bboss_media_search_label_search( $type ) {

	if ( 'albums' === $type ) {
		$type = __( 'Albums', 'buddyboss' );
	} elseif ( 'photos' === $type ) {
		$type = __( 'Photos', 'buddyboss' );
	}

	return $type;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_search_label_search' ) && ! function_exists( 'bp_media_search_label_search' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_search_label_search()}.
	 *
	 * @deprecated Use bboss_media_search_label_search() instead.
	 */
	function bp_media_search_label_search( $type ) {
		return bboss_media_search_label_search( $type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add media theatre template for activity pages
 */
function bboss_media_add_theatre_template() {
	bboss_get_template_part( 'media/theatre' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_add_theatre_template' ) && ! function_exists( 'bp_media_add_theatre_template' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_add_theatre_template()}.
	 *
	 * @deprecated Use bboss_media_add_theatre_template() instead.
	 */
	function bp_media_add_theatre_template() {
		return bboss_media_add_theatre_template();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get activity entry media to render on front end
 *
 * @BuddyBoss 1.0.0
 *
 * @return void|bool
 */
function bboss_media_activity_entry() {
	global $activities_template;

	$activity = '';
	if ( isset( $activities_template->activity ) ) {
		$activity = $activities_template->activity;
	}

	$is_media = bboss_bb_media_get_activity_media(
		$activity,
		array(
			'user_id' => false
		)
	);

	if ( ! empty( $is_media ) ) {
		echo $is_media; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- buffered media template output (gallery markup with data attributes); the template escapes its own values.
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_activity_entry' ) && ! function_exists( 'bp_media_activity_entry' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_activity_entry()}.
	 *
	 * @deprecated Use bboss_media_activity_entry() instead.
	 */
	function bp_media_activity_entry() {
		return bboss_media_activity_entry();
	}
}
// @bbwt-com-end compat-layer


/**
 * Append the media content to activity read more content
 *
 * @BuddyBoss 1.1.3
 *
 * @param $content
 * @param $activity
 *
 * @return string
 */
function bboss_media_activity_append_media( $content, $activity ) {

	$is_media = bboss_bb_media_get_activity_media( $activity );
	if ( ! empty( $is_media ) ) {
		$content .= $is_media;
	}

	return $content;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_activity_append_media' ) && ! function_exists( 'bp_media_activity_append_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_activity_append_media()}.
	 *
	 * @deprecated Use bboss_media_activity_append_media() instead.
	 */
	function bp_media_activity_append_media( $content, $activity ) {
		return bboss_media_activity_append_media( $content, $activity );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get activity comment entry media to render on front end
 */
function bboss_media_activity_comment_entry( $comment_id ) {
	global $media_template;

	$activity_metas = bboss_activity_get_metadata( $comment_id );
	$media_ids      = ! empty( $activity_metas['bp_media_ids'][0] ) ? $activity_metas['bp_media_ids'][0] : '';
	if ( empty( $media_ids ) ) {
		return;
	}

	$comment  = new BBoss_Activity_Activity( $comment_id );
	$activity = new BBoss_Activity_Activity( $comment->item_id );

	$args = array(
		'include'  => $media_ids,
		'order_by' => 'menu_order',
		'sort'     => 'ASC',
		'user_id'  => false,
		'privacy'  => array(),
		'per_page' => 0,
	);

	if ( bboss_is_active( 'groups' ) && bboss()->groups->id === $activity->component ) {
		if ( bboss_is_group_media_support_enabled() ) {
			$args['privacy'][] = 'comment';
			$args['privacy'][] = 'grouponly';
			if ( ! bboss_is_group_albums_support_enabled() ) {
				$args['album_id'] = 'existing-media';
			}
		} else {
			$args['privacy']  = array( '0' );
			$args['album_id'] = 'existing-media';
		}
	} else {
		$args['privacy'] = bboss_media_query_privacy( $activity->user_id, 0, $activity->component );
		if ( ! bboss_is_profile_media_support_enabled() ) {
			$args['user_id'] = 'null';
		}
		if ( ! bboss_is_profile_albums_support_enabled() ) {
			$args['album_id'] = 'existing-media';
		}
	}

	$args['privacy'][] = 'comment';
	if ( ! isset( $args['album_id'] ) ) {
		$args['album_id'] = 'existing-media';
	}

	if (
		bboss_is_active( 'forums' )
		&& in_array( $activity->type, array( 'bbp_forum_create', 'bbp_topic_create', 'bbp_reply_create' ), true )
		&& bboss_is_forums_media_support_enabled()
	) {
		$args['privacy'][] = 'forums';
	}

	$args['privacy'] = array_unique( $args['privacy'] );

	if ( ! empty( $media_ids ) && bboss_has_media( $args ) ) {
		?>
		<div class="bb-activity-media-wrap
			<?php
			$max_length = bboss_media_get_activity_comment_max_thumb_length();
			echo esc_attr( 'bb-media-length-' . ( $media_template->media_count > $max_length ? $max_length : $media_template->media_count ) );
			echo $media_template->media_count > $max_length ? esc_attr( ' bb-media-length-more' ) : '';
			?>
			">
				<?php
				bboss_get_template_part( 'media/media-move' );
				while ( bboss_media() ) {
					bboss_the_media();
					bboss_get_template_part( 'media/activity-entry' );
				}
				?>
		</div>
		<?php
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_activity_comment_entry' ) && ! function_exists( 'bp_media_activity_comment_entry' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_activity_comment_entry()}.
	 *
	 * @deprecated Use bboss_media_activity_comment_entry() instead.
	 */
	function bp_media_activity_comment_entry( $comment_id ) {
		return bboss_media_activity_comment_entry( $comment_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Update media for activity
 *
 * @param $content
 * @param $user_id
 * @param $activity_id
 *
 * @since BuddyBoss 1.0.0
 *
 * @return bool
 */
function bboss_media_update_activity_media_meta( $content, $user_id, $activity_id ) {
	global $bp_activity_post_update, $bp_activity_post_update_id, $bp_activity_edit, $bb_activity_comment_edit;

	$medias           = filter_input( INPUT_POST, 'media', FILTER_CALLBACK, array( 'options' => 'sanitize_text_field' ) );
	$medias           = is_array( $medias ) ? $medias : array();
	$actions          = bboss_filter_input_string( INPUT_POST, 'action' );
	$moderated_medias = bboss_activity_get_meta( $activity_id, 'bp_media_ids', true );

	if ( ! empty( $medias ) ) {
		$media_order = array_column( $medias, 'menu_order' );
		array_multisort( $media_order, SORT_ASC, $medias );
	}

	if ( bboss_is_active( 'moderation' ) && ! empty( $moderated_medias ) ) {
		$moderated_medias = explode( ',', $moderated_medias );
		foreach ( $moderated_medias as $media_id ) {
			if ( bboss_moderation_is_content_hidden( $media_id, BBoss_Moderation_Media::$moderation_type ) ) {
				$bp_media               = new BBoss_Media( $media_id );
				$medias[]['media_id']   = $media_id;
				$medias[]['album_id']   = $bp_media->album_id;
				$medias[]['group_id']   = $bp_media->group_id;
				$medias[]['menu_order'] = $bp_media->menu_order;
			}
		}
	}

	if ( ! isset( $medias ) || empty( $medias ) ) {

		// delete media ids and meta for activity if empty media in request.
		if (
			! empty( $activity_id ) &&
			(
				(
					$bp_activity_edit && isset( $_POST['edit'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback on bp_activity_posted_update / bp_activity_comment_posted, not a request handler; nonce checked by the handler that posts the activity (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).
				) ||
				(
					$bb_activity_comment_edit && isset( $_POST['edit_comment'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback on bp_activity_posted_update / bp_activity_comment_posted, not a request handler; nonce checked by the handler that posts the activity (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).
				)
			)
		) {
			$old_media_ids = bboss_activity_get_meta( $activity_id, 'bp_media_ids', true );

			if ( ! empty( $old_media_ids ) ) {
				// Delete media if not exists anymore in activity.
				$old_media_ids = explode( ',', $old_media_ids );
				if ( ! empty( $old_media_ids ) ) {
					foreach ( $old_media_ids as $media_id ) {
						bboss_media_delete( array( 'id' => $media_id ), 'activity' );
					}
				}
				bboss_activity_delete_meta( $activity_id, 'bp_media_ids' );

				// Delete media meta from activity for activity comment.
				if ( $bb_activity_comment_edit ) {
					bboss_activity_delete_meta( $activity_id, 'bp_media_id' );
					bboss_activity_delete_meta( $activity_id, 'bp_media_activity' );
				}
			}
		}

		return false;
	}

	$bp_activity_post_update    = true;
	$bp_activity_post_update_id = $activity_id;

	// Update activity comment attached document privacy with parent one.
	if ( ! empty( $activity_id ) && isset( $actions ) && 'new_activity_comment' === $actions ) {
		$parent_activity = new BBoss_Activity_Activity( $activity_id );
		if ( 'groups' === $parent_activity->component ) {
			$_POST['privacy'] = 'grouponly';
		} elseif ( ! empty( $parent_activity->privacy ) ) {
			$_POST['privacy'] = $parent_activity->privacy;
		}
	}

	remove_action( 'bp_activity_posted_update', 'bp_media_update_activity_media_meta', 10, 3 );
	remove_action( 'bp_groups_posted_update', 'bp_media_groups_activity_update_media_meta', 10, 4 );
	remove_action( 'bp_activity_comment_posted', 'bp_media_activity_comments_update_media_meta', 10, 3 );
	remove_action( 'bp_activity_comment_posted_notification_skipped', 'bp_media_activity_comments_update_media_meta', 10, 3 );
	remove_action( 'bp_activity_posted_update', 'bb_activity_at_name_send_emails', 12, 3 );

	$media_ids = bboss_media_add_handler( $medias, isset( $_POST['privacy'] ) ? sanitize_text_field( wp_unslash( $_POST['privacy'] ) ) : 'public' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback on bp_activity_posted_update / bp_activity_comment_posted, not a request handler; nonce checked by the handler that posts the activity (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()). bp_media_add_handler() only accepts a key of bp_media_get_visibility_levels() and falls back to public.

	add_action( 'bp_activity_posted_update', 'bp_media_update_activity_media_meta', 10, 3 );
	add_action( 'bp_groups_posted_update', 'bp_media_groups_activity_update_media_meta', 10, 4 );
	add_action( 'bp_activity_comment_posted', 'bp_media_activity_comments_update_media_meta', 10, 3 );
	add_action( 'bp_activity_comment_posted_notification_skipped', 'bp_media_activity_comments_update_media_meta', 10, 3 );
	add_action( 'bp_activity_posted_update', 'bb_activity_at_name_send_emails', 12, 3 );

	// save media meta for activity.
	if ( ! empty( $activity_id ) ) {

		// Delete media if not exists in current media ids.
		if ( isset( $_POST['edit'] ) || isset( $_POST['edit_comment'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback on bp_activity_posted_update / bp_activity_comment_posted, not a request handler; nonce checked by the handler that posts the activity (bp_nouveau_ajax_post_update(), bp_nouveau_ajax_new_activity_comment()).
			$old_media_ids = bboss_activity_get_meta( $activity_id, 'bp_media_ids', true );
			$old_media_ids = explode( ',', $old_media_ids );

			if ( ! empty( $old_media_ids ) ) {

				foreach ( $old_media_ids as $media_id ) {
					if ( bboss_is_active( 'moderation' ) && bboss_moderation_is_content_hidden( $media_id, BBoss_Moderation_Media::$moderation_type ) && ! in_array( $media_id, $media_ids ) ) {
						$media_ids[] = $media_id;
					}
					if ( ! in_array( $media_id, $media_ids ) ) {
						bboss_media_delete( array( 'id' => $media_id ), 'activity' );
					}
				}

				// This is hack to update/delete parent activity if new media added in edit.
				bboss_activity_update_meta( $activity_id, 'bp_media_ids', implode( ',', array_unique( array_merge( $media_ids, $old_media_ids ) ) ) );
			}
		}

		// update new media ids here in the activity meta.
		bboss_activity_update_meta( $activity_id, 'bp_media_ids', implode( ',', $media_ids ) );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_update_activity_media_meta' ) && ! function_exists( 'bp_media_update_activity_media_meta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_update_activity_media_meta()}.
	 *
	 * @deprecated Use bboss_media_update_activity_media_meta() instead.
	 */
	function bp_media_update_activity_media_meta( $content, $user_id, $activity_id ) {
		return bboss_media_update_activity_media_meta( $content, $user_id, $activity_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Update media for group activity
 *
 * @param $content
 * @param $user_id
 * @param $group_id
 * @param $activity_id
 *
 * @since BuddyBoss 1.0.0
 *
 * @return bool
 */
function bboss_media_groups_activity_update_media_meta( $content, $user_id, $group_id, $activity_id ) {
	bboss_media_update_activity_media_meta( $content, $user_id, $activity_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_groups_activity_update_media_meta' ) && ! function_exists( 'bp_media_groups_activity_update_media_meta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_groups_activity_update_media_meta()}.
	 *
	 * @deprecated Use bboss_media_groups_activity_update_media_meta() instead.
	 */
	function bp_media_groups_activity_update_media_meta( $content, $user_id, $group_id, $activity_id ) {
		return bboss_media_groups_activity_update_media_meta( $content, $user_id, $group_id, $activity_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Update media for activity comment
 *
 * @param $comment_id
 * @param $r
 * @param $activity
 *
 * @since BuddyBoss 1.0.0
 *
 * @return bool
 */
function bboss_media_activity_comments_update_media_meta( $comment_id, $r, $activity ) {
	global $bp_new_activity_comment;
	$bp_new_activity_comment = $comment_id;
	bboss_media_update_activity_media_meta( false, false, $comment_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_activity_comments_update_media_meta' ) && ! function_exists( 'bp_media_activity_comments_update_media_meta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_activity_comments_update_media_meta()}.
	 *
	 * @deprecated Use bboss_media_activity_comments_update_media_meta() instead.
	 */
	function bp_media_activity_comments_update_media_meta( $comment_id, $r, $activity ) {
		return bboss_media_activity_comments_update_media_meta( $comment_id, $r, $activity );
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete media when related activity is deleted.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $activities
 */
function bboss_media_delete_activity_media( $activities ) {
	if ( ! empty( $activities ) ) {
		remove_action( 'bp_activity_after_delete', 'bp_media_delete_activity_media' );
		foreach ( $activities as $activity ) {

			// Do not delete attached media, if the activity belongs to a forum topic/reply.
			// Attached media could still be used inside that component.
			if (
				! empty( $activity->type ) &&
				in_array( $activity->type, array( 'bbp_reply_create', 'bbp_topic_create' ), true )
			) {
				continue;
			}

			// Get activity metas
			$activity_metas = bboss_activity_get_metadata( $activity->id );

			$activity_id    = $activity->id;
			$media_activity = $activity_metas['bp_media_activity'][0] ?? '';
			if ( ! empty( $media_activity ) && '1' == $media_activity ) {
				bboss_media_delete( array( 'activity_id' => $activity_id ) );
			}

			// get media ids attached to activity.
			$media_ids = ! empty( $activity_metas['bp_media_ids'][0] ) ? $activity_metas['bp_media_ids'][0] : '';

			if ( ! empty( $media_ids ) ) {
				$media_ids = explode( ',', $media_ids );
				foreach ( $media_ids as $media_id ) {
					bboss_media_delete( array( 'id' => $media_id ) );
				}
			}
		}
		add_action( 'bp_activity_after_delete', 'bp_media_delete_activity_media' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_delete_activity_media' ) && ! function_exists( 'bp_media_delete_activity_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_delete_activity_media()}.
	 *
	 * @deprecated Use bboss_media_delete_activity_media() instead.
	 */
	function bp_media_delete_activity_media( $activities ) {
		return bboss_media_delete_activity_media( $activities );
	}
}
// @bbwt-com-end compat-layer


/**
 * Update media privacy according to album's privacy
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $album
 */
function bboss_media_update_media_privacy( $album ) {

	if ( ! empty( $album->id ) ) {

		$privacy      = $album->privacy;
		$media_ids    = BBoss_Media::get_album_media_ids( $album->id );
		$activity_ids = array();

		if ( ! empty( $media_ids ) ) {
			foreach ( $media_ids as $media ) {
				$media_obj          = new BBoss_Media( $media );
				$media_obj->privacy = $privacy;
				$media_obj->save();

				$attachment_id          = $media_obj->attachment_id;
				$main_activity_id       = get_post_meta( $attachment_id, 'bp_media_parent_activity_id', true );
				// @bbwt-com-start addons-media
				$video_main_activity_id = get_post_meta( $attachment_id, 'bp_video_parent_activity_id', true );
				// @bbwt-com-end addons-media

				if ( ! empty( $main_activity_id ) ) {
					$activity_ids[] = $main_activity_id;
				}

				// @bbwt-com-start addons-media
				if ( ! empty( $video_main_activity_id ) ) {
					$activity_ids[] = $video_main_activity_id;
				}
				// @bbwt-com-end addons-media
			}
		}

		if ( ! empty( $activity_ids ) ) {
			$activity_ids = array_unique( $activity_ids );

			foreach ( $activity_ids as $activity_id ) {
				$activity = new BBoss_Activity_Activity( $activity_id );

				if ( ! empty( $activity ) ) {
					$activity->privacy        = $privacy;
					$activity->title_required = false;
					$activity->save();
				}
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_update_media_privacy' ) && ! function_exists( 'bp_media_update_media_privacy' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_update_media_privacy()}.
	 *
	 * @deprecated Use bboss_media_update_media_privacy() instead.
	 */
	function bp_media_update_media_privacy( $album ) {
		return bboss_media_update_media_privacy( $album );
	}
}
// @bbwt-com-end compat-layer


/**
 * Save media when new topic or reply is saved
 *
 * @since BuddyBoss 1.0.0
 * @since BuddyBoss 3.6.2 Only adopts the user's own unsaved media uploads.
 *
 * @param $post_id
 */
function bboss_media_forums_new_post_media_save( $post_id ) {

	if ( ! empty( $_POST['bbp_media'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback on bbp_new_topic / bbp_new_reply / edit_post, not a request handler; nonce checked by the handler that saves the post (bbp_new_topic_handler(), bbp_new_reply_handler(), bbp_edit_topic_handler(), bbp_edit_reply_handler()).

		// save activity id if it is saved in forums and enabled in platform settings.
		$main_activity_id = get_post_meta( $post_id, '_bbp_activity_id', true );

		// save media.
		$medias = bboss_sanitize_json_input( wp_unslash( $_POST['bbp_media'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- JSON string, unslashed with wp_unslash(), decoded by bb_sanitize_json_input() and every value sanitised with sanitize_text_field(). Hook callback on bbp_new_topic / bbp_new_reply / edit_post, not a request handler; nonce checked by the handler that saves the post (bbp_new_topic_handler(), bbp_new_reply_handler(), bbp_edit_topic_handler(), bbp_edit_reply_handler()).
		$medias = ! empty( $medias ) && is_array( $medias ) ? $medias : array();

		if ( ! empty( $medias ) ) {
			$media_order = array_column( $medias, 'menu_order' );
			array_multisort( $media_order, SORT_ASC, $medias );
		}

		// fetch currently uploaded media ids.
		$existing_media                = array();
		$existing_media_ids            = get_post_meta( $post_id, 'bp_media_ids', true );
		$existing_media_attachment_ids = array();
		if ( ! empty( $existing_media_ids ) ) {
			$existing_media_ids = explode( ',', $existing_media_ids );

			foreach ( $existing_media_ids as $existing_media_id ) {
				$existing_media[ $existing_media_id ] = new BBoss_Media( $existing_media_id );

				if ( ! empty( $existing_media[ $existing_media_id ]->attachment_id ) ) {
					$existing_media_attachment_ids[] = $existing_media[ $existing_media_id ]->attachment_id;
				}
			}
		}

		$media_ids = array();
		foreach ( $medias as $media ) {

			$title             = ! empty( $media['name'] ) ? sanitize_text_field( wp_unslash( $media['name'] ) ) : '';
			$attachment_id     = ! empty( $media['id'] ) ? $media['id'] : 0;
			$attached_media_id = ! empty( $media['media_id'] ) ? $media['media_id'] : 0;
			$album_id          = ! empty( $media['album_id'] ) ? $media['album_id'] : 0;
			$group_id          = ! empty( $media['group_id'] ) ? $media['group_id'] : 0;
			$menu_order        = ! empty( $media['menu_order'] ) ? $media['menu_order'] : 0;

			if ( ! empty( $existing_media_attachment_ids ) ) {
				$index = array_search( $attachment_id, $existing_media_attachment_ids );
				if ( ! empty( $attachment_id ) && $index !== false && ! empty( $existing_media[ $attached_media_id ] ) ) {

					$existing_media[ $attached_media_id ]->menu_order = $menu_order;
					$existing_media[ $attached_media_id ]->save();

					unset( $existing_media_ids[ $index ] );
					$media_ids[] = $attached_media_id;
					continue;
				}
			}

			// Only the user's own unsaved upload can become a new media.
			if ( ! bboss_user_can_adopt_attachment( $attachment_id ) ) {
				continue;
			}

			$media_id = bboss_media_add(
				array(
					'attachment_id' => $attachment_id,
					'title'         => $title,
					'album_id'      => $album_id,
					'group_id'      => $group_id,
					'privacy'       => 'forums',
					'error_type'    => 'wp_error',
				)
			);

			if ( ! is_wp_error( $media_id ) ) {
				$media_ids[] = $media_id;

				// save media is saved in attachment.
				update_post_meta( $attachment_id, 'bp_media_saved', true );
			}
		}

		$media_ids = implode( ',', $media_ids );

		// Save all attachment ids in forums post meta.
		update_post_meta( $post_id, 'bp_media_ids', $media_ids );

		// save media meta for activity.
		if ( ! empty( $main_activity_id ) && bboss_is_active( 'activity' ) ) {
			if ( ! empty( $media_ids ) ) {
				bboss_activity_update_meta( $main_activity_id, 'bp_media_ids', $media_ids );
			} else {
				bboss_activity_delete_meta( $main_activity_id, 'bp_media_ids' );
			}
		}

		// delete medias which were not saved or removed from form.
		if ( ! empty( $existing_media_ids ) ) {
			foreach ( $existing_media_ids as $media_id ) {
				bboss_media_delete( array( 'id' => $media_id ) );
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_forums_new_post_media_save' ) && ! function_exists( 'bp_media_forums_new_post_media_save' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_forums_new_post_media_save()}.
	 *
	 * @deprecated Use bboss_media_forums_new_post_media_save() instead.
	 */
	function bp_media_forums_new_post_media_save( $post_id ) {
		return bboss_media_forums_new_post_media_save( $post_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Embed topic or reply attachments in a post
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $content
 * @param $id
 *
 * @return string
 */
function bboss_media_forums_embed_attachments( $content, $id ) {
	global $media_template;

	// Do not embed attachment in wp-admin area.
	if ( is_admin() ) {
		return $content;
	}

	$forum_id = 0;

	// Get current forum ID.
	if ( bboss_bbp_get_reply_post_type() === get_post_type( $id ) ) {
		$forum_id = bboss_bbp_get_reply_forum_id( $id );
	} elseif ( bboss_bbp_get_topic_post_type() === get_post_type( $id ) ) {
		$forum_id = bboss_bbp_get_topic_forum_id( $id );
	} elseif ( bboss_bbp_get_forum_post_type() === get_post_type( $id ) ) {
		$forum_id = $id;
	}

	$group_ids = bboss_bbp_get_forum_group_ids( $forum_id );
	$group_id  = ( ! empty( $group_ids ) ? current( $group_ids ) : 0 );

	if (
		(
			(
				empty( $group_id ) ||
				(
					! empty( $group_id ) &&
					! bboss_is_active( 'groups' )
				)
			) &&
			! bboss_is_forums_media_support_enabled()
		) ||
		(
			bboss_is_active( 'groups' ) &&
			! empty( $group_id ) &&
			! bboss_is_group_media_support_enabled()
		)
	) {
		return $content;
	}

	$media_ids = get_post_meta( $id, 'bp_media_ids', true );

	if ( ! empty( $media_ids ) && bboss_has_media(
		array(
			'include'  => $media_ids,
			'order_by' => 'menu_order',
			'privacy'  => array( 'forums' ),
			'sort'     => 'ASC',
			'per_page' => 0,
		)
	) ) {
		ob_start();
		?>
		<div class="bb-activity-media-wrap forums-media-wrap
		<?php
		echo esc_attr( 'bb-media-length-' . $media_template->media_count );
		echo $media_template->media_count > 5 ? ' bb-media-length-more' : '';
		?>
		">
			<?php
			while ( bboss_media() ) {
				bboss_the_media();
				bboss_get_template_part( 'media/activity-entry' );
			}
			?>
		</div>
		<?php
		$content .= ob_get_clean();
	}

	return $content;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_forums_embed_attachments' ) && ! function_exists( 'bp_media_forums_embed_attachments' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_forums_embed_attachments()}.
	 *
	 * @deprecated Use bboss_media_forums_embed_attachments() instead.
	 */
	function bp_media_forums_embed_attachments( $content, $id ) {
		return bboss_media_forums_embed_attachments( $content, $id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Attach media to the message object
 *
 * @since BuddyBoss 1.0.0
 * @since BuddyBoss 3.6.2 Only attaches media owned by the message sender.
 *
 * @param $message
 */
function bboss_media_attach_media_to_message( &$message ) {
	$group_id = ! empty( $_POST['group'] ) ? (int) sanitize_text_field( wp_unslash( $_POST['group'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback on messages_message_sent, not a request handler; nonce checked in bp_nouveau_ajax_messages_send_message() and bp_nouveau_ajax_messages_send_reply().

	if (
		bboss_user_has_access_upload_media( $group_id, $message->sender_id, 0, $message->thread_id, 'message' ) &&
		! empty( $message->id ) &&
		(
			! empty( $_POST['media'] ) || // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback on messages_message_sent, not a request handler; nonce checked in bp_nouveau_ajax_messages_send_message() and bp_nouveau_ajax_messages_send_reply().
			! empty( $_POST['bp_media_ids'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback on messages_message_sent, not a request handler; nonce checked in bp_nouveau_ajax_messages_send_message() and bp_nouveau_ajax_messages_send_reply().
		)
	) {
		$media_attachments = array();

		if ( ! empty( $_POST['media'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback on messages_message_sent, not a request handler; nonce checked in bp_nouveau_ajax_messages_send_message() and bp_nouveau_ajax_messages_send_reply().
			$media_attachments = map_deep( wp_unslash( $_POST['media'] ), 'sanitize_text_field' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback on messages_message_sent, not a request handler; nonce checked in bp_nouveau_ajax_messages_send_message() and bp_nouveau_ajax_messages_send_reply(). Only each attachment id is read, and only as the object id for get_post_meta(), which runs it through absint().
		} else if ( ! empty( $_POST['bp_media_ids'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback on messages_message_sent, not a request handler; nonce checked in bp_nouveau_ajax_messages_send_message() and bp_nouveau_ajax_messages_send_reply().
			$media_attachments = map_deep( wp_unslash( $_POST['bp_media_ids'] ), 'sanitize_text_field' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback on messages_message_sent, not a request handler; nonce checked in bp_nouveau_ajax_messages_send_message() and bp_nouveau_ajax_messages_send_reply(). Only each attachment id is read, and only as the object id for get_post_meta(), which runs it through absint().
		}

		$media_ids = array();

		if ( ! empty( $media_attachments ) ) {
			foreach ( $media_attachments as $attachment ) {

				$attachment_id = ( is_array( $attachment ) && ! empty( $attachment['id'] ) ) ? $attachment['id'] : $attachment;

				// Get media_id from the attachment ID.
				$media_id = get_post_meta( $attachment_id, 'bp_media_id', true );

				if ( ! empty( $media_id ) ) {
					// Attach already created media.
					$media = new BBoss_Media( $media_id );

					// Only the sender's own media can be attached to the message.
					if ( empty( $media->id ) || ! in_array( (int) $media->user_id, array( (int) $message->sender_id, bboss_loggedin_user_id() ), true ) ) {
						continue;
					}

					$media_ids[] = $media_id;

					$media->privacy    = 'message';
					$media->message_id = $message->id;
					$media->save();

					update_post_meta( $media->attachment_id, 'bp_media_saved', true );
					update_post_meta( $media->attachment_id, 'thread_id', $message->thread_id );
				}
			}

			if ( ! empty( $media_ids ) ) {
				bboss_messages_update_meta( $message->id, 'bp_media_ids', implode( ',', $media_ids ) );
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_attach_media_to_message' ) && ! function_exists( 'bp_media_attach_media_to_message' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_attach_media_to_message()}.
	 *
	 * @deprecated Use bboss_media_attach_media_to_message() instead.
	 */
	function bp_media_attach_media_to_message( &$message ) {
		return bboss_media_attach_media_to_message( $message );
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete media attached to messages
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $thread_id
 * @param $message_ids
 */
function bboss_media_messages_delete_attached_media( $thread_id, $message_ids ) {

	if ( empty( $message_ids ) ) {
		return;
	}

	$media_ids = array();

	foreach ( $message_ids as $message_id ) {

		// get media ids attached to message.
		$message_media_ids = bboss_messages_get_meta( $message_id, 'bp_media_ids', true );

		if ( ! empty( $message_media_ids ) ) {
			$media_ids = array_merge( $media_ids, wp_parse_id_list( $message_media_ids ) );
		}
	}

	$media_ids = array_unique( array_filter( $media_ids ) );

	// Keep the items that a message in another thread still uses, such as a group message sent to members individually.
	if ( ! empty( $media_ids ) && function_exists( 'bboss_messages_get_attachment_ids_used_elsewhere' ) ) {
		$media_ids = array_diff( $media_ids, bboss_messages_get_attachment_ids_used_elsewhere( 'bp_media_ids', $media_ids, $thread_id ) );
	}

	foreach ( $media_ids as $media_id ) {
		bboss_media_delete( array( 'id' => $media_id ) );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_messages_delete_attached_media' ) && ! function_exists( 'bp_media_messages_delete_attached_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_messages_delete_attached_media()}.
	 *
	 * @deprecated Use bboss_media_messages_delete_attached_media() instead.
	 */
	function bp_media_messages_delete_attached_media( $thread_id, $message_ids ) {
		return bboss_media_messages_delete_attached_media( $thread_id, $message_ids );
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete media attached to messages
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $thread_id
 * @param $message_ids
 */
function bboss_media_user_messages_delete_attached_media( $thread_id, $message_ids, $user_id, $update_message_ids ) {

	if ( ! empty( $update_message_ids ) ) {
		foreach ( $update_message_ids as $message_id ) {

			// get media ids attached to message..
			$media_ids = bboss_messages_get_meta( $message_id, 'bp_media_ids', true );

			if ( ! empty( $media_ids ) ) {
				$media_ids = explode( ',', $media_ids );
				foreach ( $media_ids as $media_id ) {
					bboss_media_delete( array( 'id' => $media_id ) );
				}
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_user_messages_delete_attached_media' ) && ! function_exists( 'bp_media_user_messages_delete_attached_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_user_messages_delete_attached_media()}.
	 *
	 * @deprecated Use bboss_media_user_messages_delete_attached_media() instead.
	 */
	function bp_media_user_messages_delete_attached_media( $thread_id, $message_ids, $user_id, $update_message_ids ) {
		return bboss_media_user_messages_delete_attached_media( $thread_id, $message_ids, $user_id, $update_message_ids );
	}
}
// @bbwt-com-end compat-layer


/**
 * Validate message if media is not empty.
 *
 * @since BuddyBoss 2.0.4
 *
 * @param bool         $validated_content True if message is valid, false otherwise.
 * @param string       $content           Message content.
 * @param array|object $post              Request object.
 *
 * @return bool
 */
function bboss_media_message_validated_content( $validated_content, $content, $post ) {
	$group_id  = ! empty( $post['group'] ) ? (int) sanitize_text_field( wp_unslash( $post['group'] ) ) : 0;
	$thread_id = ! empty( $post['thread_id'] ) ? (int) sanitize_text_field( wp_unslash( $post['thread_id'] ) ) : 0;

	if (
		! bboss_user_has_access_upload_media( $group_id, bboss_loggedin_user_id(), 0, $thread_id, 'message' ) ||
		! isset( $post['media'] )
	) {
		return (bool) $validated_content;
	}

	return (bool) ! empty( $post['media'] );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_message_validated_content' ) && ! function_exists( 'bp_media_message_validated_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_message_validated_content()}.
	 *
	 * @deprecated Use bboss_media_message_validated_content() instead.
	 */
	function bp_media_message_validated_content( $validated_content, $content, $post ) {
		return bboss_media_message_validated_content( $validated_content, $content, $post );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add Import Media admin menu in tools
 *
 * @since BuddyPress 3.0.0
 * @since BuddyBoss 3.8.3 Checks a posted import form on the page's load action, before any output.
 */
function bboss_media_import_admin_menu() {

	$hook = add_submenu_page(
		'buddyboss-platform',
		__( 'Import Media', 'buddyboss' ),
		__( 'Import Media', 'buddyboss' ),
		'manage_options',
		'bp-media-import',
		'bboss_media_import_submenu_page'
	);

	if ( $hook ) {
		add_action( 'load-' . $hook, 'bb_media_import_verify_request' );
	}

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_import_admin_menu' ) && ! function_exists( 'bp_media_import_admin_menu' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_import_admin_menu()}.
	 *
	 * @deprecated Use bboss_media_import_admin_menu() instead.
	 */
	function bp_media_import_admin_menu() {
		return bboss_media_import_admin_menu();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start legacy-fallbacks
add_action( bboss_core_admin_hook(), 'bp_media_import_admin_menu' );
// @bbwt-com-end legacy-fallbacks

/**
 * Refuse a forged Import Media form post before the admin page prints anything.
 *
 * Runs on the page's `load-{hook}` action, so a missing or invalid nonce ends with the
 * standard 403 response and the import status is not touched.
 *
 * @since BuddyBoss 3.8.3
 */
function bboss_media_import_verify_request() {
	if ( ! isset( $_POST['bp-media-import-submit'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the nonce is checked below.
		return;
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'buddyboss' ), 403 );
	}

	check_admin_referer( 'bp-media-import' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_import_verify_request' ) && ! function_exists( 'bb_media_import_verify_request' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_import_verify_request()}.
	 *
	 * @deprecated Use bboss_media_import_verify_request() instead.
	 */
	function bb_media_import_verify_request() {
		return bboss_media_import_verify_request();
	}
}
// @bbwt-com-end compat-layer


/**
 * Import Media menu page
 *
 * @since BuddyBoss 1.0.0
 * @since BuddyBoss 3.8.3 The Run / Re-Run Migration form carries a nonce that is checked before the import is reset.
 */
function bboss_media_import_submenu_page() {
	global $wpdb;
	global $bp;

	$bp_media_import_status = get_option( 'bp_media_import_status' );

	$check                        = false;
	$buddyboss_media_table        = $bp->table_prefix . 'buddyboss_media';
	$buddyboss_media_albums_table = $bp->table_prefix . 'buddyboss_media_albums';
	if ( empty( $wpdb->get_results( "SHOW TABLES LIKE '{$buddyboss_media_table}' ;" ) ) || empty( $wpdb->get_results( "SHOW TABLES LIKE '{$buddyboss_media_albums_table}' ;" ) ) ) {
		$check = true;
	}

	$is_updating = false;
	if ( isset( $_POST['bp-media-import-submit'] ) && ! $check && current_user_can( 'manage_options' ) ) {
		check_admin_referer( 'bp-media-import' );

		if ( 'done' != $bp_media_import_status || isset( $_POST['bp-media-re-run-import'] ) ) {
			update_option( 'bp_media_import_status', 'reset_albums' );
			$is_updating = true;
		}
	}

	if ( in_array(
		$bp_media_import_status,
		array(
			'importing',
			'start',
			'reset_albums',
			'reset_media',
			'reset_forum',
			'reset_topic',
			'reset_reply',
			'reset_options',
		)
	) ) {
		$is_updating = true;
	}

	?>
	<div class="wrap">
		<div class="bp-admin-card section-bp-member-type-import">
			<div class="boss-import-area">
				<form id="bp-member-type-import-form" method="post" action="">
					<?php wp_nonce_field( 'bp-media-import' ); ?>
					<div class="import-panel-content">
						<h2>
							<?php
							$meta_icon = bboss_admin_icons( 'bp-member-type-import' );
							if ( ! empty( $meta_icon ) ) {
								echo '<i class="' . esc_attr( $meta_icon ) . '"></i>';
							}
							esc_html_e( 'Import Media', 'buddyboss' );
							?>
						</h2>

						<?php
						if ( $check ) {
							?>
							<p><?php esc_html_e( 'BuddyBoss Media plugin database tables do not exist, meaning you have nothing to import.', 'buddyboss' ); ?></p>
							<?php
						} elseif ( $is_updating ) {
							$total_media   = get_option( 'bp_media_import_total_media', 0 );
							$total_albums  = get_option( 'bp_media_import_total_albums', 0 );
							$albums_done   = get_option( 'bp_media_import_albums_done', 0 );
							$media_done    = get_option( 'bp_media_import_media_done', 0 );
							$forums_done   = get_option( 'bp_media_import_forums_done', 0 );
							$forums_total  = get_option( 'bp_media_import_forums_total', 0 );
							$topics_done   = get_option( 'bp_media_import_topics_done', 0 );
							$topics_total  = get_option( 'bp_media_import_topics_total', 0 );
							$replies_done  = get_option( 'bp_media_import_replies_done', 0 );
							$replies_total = get_option( 'bp_media_import_replies_total', 0 );
							$albums_ids    = get_option( 'bp_media_import_albums_ids', array() );
							$media_ids     = get_option( 'bp_media_import_media_ids', array() );
							?>
							<p>
								<?php esc_html_e( 'Your database is being updated in the background.', 'buddyboss' ); ?>
							</p>
							<label style="display: none;"
								   id="bp-media-resetting"><strong><?php echo esc_html__( 'Migration in progress', 'buddyboss' ) . '...'; ?></strong></label>
							<table class="form-table">
								<tr>
									<th scope="row"><?php esc_html_e( 'Albums', 'buddyboss' ); ?></th>
									<td>
										<span id="bp-media-import-albums-done"><?php echo (int) $albums_done; ?></span> <?php esc_html_e( 'out of', 'buddyboss' ); ?>
										<span id="bp-media-import-albums-total"><?php echo (int) $total_albums; ?></span></td>
								</tr>
								<tr>
									<th scope="row"><?php esc_html_e( 'Media', 'buddyboss' ); ?></th>
									<td>
										<span id="bp-media-import-media-done"><?php echo (int) $media_done; ?></span> <?php esc_html_e( 'out of', 'buddyboss' ); ?>
										<span id="bp-media-import-media-total"><?php echo (int) $total_media; ?></span></td>
								</tr>
								<tr>
									<th scope="row"><?php esc_html_e( 'Forums', 'buddyboss' ); ?></th>
									<td>
										<span id="bp-media-import-forums-done"><?php echo (int) $forums_done; ?></span> <?php esc_html_e( 'out of', 'buddyboss' ); ?>
										<span id="bp-media-import-media-total"><?php echo (int) $forums_total; ?></span></td>
								</tr>
								<tr>
									<th scope="row"><?php esc_html_e( 'Discussions', 'buddyboss' ); ?></th>
									<td>
										<span id="bp-media-import-forums-done"><?php echo (int) $topics_done; ?></span> <?php esc_html_e( 'out of', 'buddyboss' ); ?>
										<span id="bp-media-import-media-total"><?php echo (int) $topics_total; ?></span></td>
								</tr>
								<tr>
									<th scope="row"><?php esc_html_e( 'Replies', 'buddyboss' ); ?></th>
									<td>
										<span id="bp-media-import-forums-done"><?php echo (int) $replies_done; ?></span> <?php esc_html_e( 'out of', 'buddyboss' ); ?>
										<span id="bp-media-import-media-total"><?php echo (int) $replies_total; ?></span></td>
								</tr>
							</table>
							<p>
								<label id="bp-media-import-msg"></label>
							</p>
							<input type="hidden" value="bp-media-import-updating" id="bp-media-import-updating" data-nonce="<?php echo esc_attr( wp_create_nonce( 'bp_media_import_status_request' ) ); ?>"/>
							<?php if ( ! empty( $albums_ids ) || ! empty( $media_ids ) ) { ?>
								<input type="hidden" value="1" name="bp-media-re-run-import"
									   id="bp-media-re-run-import"/>
								<input type="submit" style="display: none;"
									   value="<?php esc_html_e( 'Re-Run Migration', 'buddyboss' ); ?>"
									   id="bp-media-import-submit" name="bp-media-import-submit"
									   class="button-primary"/>
								<?php
							}
						} elseif ( 'done' == $bp_media_import_status ) {
							$albums_ids = get_option( 'bp_media_import_albums_ids', array() );
							$media_ids  = get_option( 'bp_media_import_media_ids', array() );
							?>
							<p><?php esc_html_e( 'BuddyBoss Media data update is complete! Any previously uploaded member photos should display in their profiles now.', 'buddyboss' ); ?></p>

							<?php if ( ! empty( $albums_ids ) || ! empty( $media_ids ) ) { ?>
								<input type="hidden" value="1" name="bp-media-re-run-import"
									   id="bp-media-re-run-import"/>
								<input type="submit" value="<?php esc_html_e( 'Re-Run Migration', 'buddyboss' ); ?>"
									   id="bp-media-import-submit" name="bp-media-import-submit"
									   class="button-primary"/>
								<?php
							}
						} else {
							// The older product is named without a link by default.
							$media_import_text = __( 'Import your existing members photo uploads, if you were previously using BuddyBoss Media with BuddyPress. Click "Run Migration" below to migrate your old photos into the new Media component.', 'buddyboss' );
							// @bbwt-com-start pricing-links
							$media_import_text = __( 'Import your existing members photo uploads, if you were previously using <a href="https://www.buddyboss.com/product/buddyboss-media/">BuddyBoss Media</a> with BuddyPress. Click "Run Migration" below to migrate your old photos into the new Media component.', 'buddyboss' );
							// @bbwt-com-end pricing-links
							?>
							<p><?php echo wp_kses_post( $media_import_text ); ?></p>
							<input type="submit" value="<?php esc_html_e( 'Run Migration', 'buddyboss' ); ?>"
								   id="bp-media-import-submit" name="bp-media-import-submit" class="button-primary"/>
						<?php } ?>
					</div>
				</form>
			</div>
		</div>
	</div>
	<br/>

	<?php
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_import_submenu_page' ) && ! function_exists( 'bp_media_import_submenu_page' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_import_submenu_page()}.
	 *
	 * @deprecated Use bboss_media_import_submenu_page() instead.
	 */
	function bp_media_import_submenu_page() {
		return bboss_media_import_submenu_page();
	}
}
// @bbwt-com-end compat-layer


/**
 * Hook to display admin notices when media component is active
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_media_activation_notice() {
	global $wpdb;
	global $bp;

	if ( ! empty( $_GET['page'] ) && 'bp-media-import' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only checks which admin page is shown.
		return;
	}

	$bp_media_import_status = get_option( 'bp_media_import_status' );

	if ( 'done' != $bp_media_import_status ) {

		$buddyboss_media_table        = $bp->table_prefix . 'buddyboss_media';
		$buddyboss_media_albums_table = $bp->table_prefix . 'buddyboss_media_albums';

		if ( ! empty( $wpdb->get_results( "SHOW TABLES LIKE '{$buddyboss_media_table}' ;" ) ) && ! empty( $wpdb->get_results( "SHOW TABLES LIKE '{$buddyboss_media_albums_table}' ;" ) ) ) {

			$admin_url = bboss_get_admin_url(
				add_query_arg(
					array(
						'page' => 'bp-media-import',
						'tab'  => 'bp-media-import',
					),
					'admin.php'
				)
			);
			$notice    = sprintf(
				'%1$s <a href="%2$s">%3$s</a>',
				__( 'We have found some media uploaded from the <strong>BuddyBoss Media</strong></strong> plugin, which is not compatible with BuddyBoss Platform as it has its own media component. You should  import the media into BuddyBoss Platform, and then remove the BuddyBoss Media plugin if you are still using it.', 'buddyboss' ),
				esc_url( $admin_url ),
				__( 'Import Media', 'buddyboss' )
			);

			bboss_core_add_admin_notice( $notice );
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_activation_notice' ) && ! function_exists( 'bp_media_activation_notice' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_activation_notice()}.
	 *
	 * @deprecated Use bboss_media_activation_notice() instead.
	 */
	function bp_media_activation_notice() {
		return bboss_media_activation_notice();
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete media entries attached to the attachment
 *
 * @since BuddyBoss 1.2.0
 *
 * @param int $attachment_id ID of the attachment being deleted.
 */
function bboss_media_delete_attachment_media( $attachment_id ) {
	global $wpdb;

	$bp = bboss();

	$media = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$bp->media->table_name} WHERE attachment_id = %d", $attachment_id ) );

	if ( ! $media ) {
		return false;
	}

	remove_action( 'delete_attachment', 'bp_media_delete_attachment_media', 0 );

	bboss_media_delete( array( 'id' => $media->id ), 'attachment' );

	add_action( 'delete_attachment', 'bp_media_delete_attachment_media', 0 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_delete_attachment_media' ) && ! function_exists( 'bp_media_delete_attachment_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_delete_attachment_media()}.
	 *
	 * @deprecated Use bboss_media_delete_attachment_media() instead.
	 */
	function bp_media_delete_attachment_media( $attachment_id ) {
		return bboss_media_delete_attachment_media( $attachment_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Clear a user's symlinks media when attachment media delete.
 *
 * @since BuddyBoss 1.7.0
 *
 * @param array $medias DB results of media items.
 */
function bboss_media_clear_media_symlinks_on_delete( $medias ) {
	if ( ! empty( $medias[0] ) ) {
		foreach ( (array) $medias as $deleted_media ) {
			if ( isset( $deleted_media->id ) ) {
				bboss_media_delete_symlinks( $deleted_media->id );
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_clear_media_symlinks_on_delete' ) && ! function_exists( 'bp_media_clear_media_symlinks_on_delete' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_clear_media_symlinks_on_delete()}.
	 *
	 * @deprecated Use bboss_media_clear_media_symlinks_on_delete() instead.
	 */
	function bp_media_clear_media_symlinks_on_delete( $medias ) {
		return bboss_media_clear_media_symlinks_on_delete( $medias );
	}
}
// @bbwt-com-end compat-layer


/**
 * Update media privacy when activity is updated.
 *
 * @since BuddyBoss 1.2.3
 *
 * @param BBoss_Activity_Activity $activity Activity object.
 */
function bboss_media_activity_update_media_privacy( $activity ) {
	$activity_metas = bboss_activity_get_metadata( $activity->id );
	$media_ids      = ! empty( $activity_metas['bp_media_ids'][0] ) ? $activity_metas['bp_media_ids'][0] : '';

	if ( ! empty( $media_ids ) ) {
		$media_ids = explode( ',', $media_ids );

		foreach ( $media_ids as $media_id ) {
			$media = new BBoss_Media( $media_id );
			// Do not update the privacy if the media is added to forum.
			if (
				! in_array(
					$media->privacy,
					array(
						'forums',
						'message',
						'media',
						// @bbwt-com-start addons-media
						'document',
						// @bbwt-com-end addons-media
						'grouponly',
						// @bbwt-com-start addons-media
						'video',
						// @bbwt-com-end addons-media
					),
					true
				) &&
				'comment' !== $media->privacy &&
				! empty( $media->blog_id )
			) {
				$media->privacy = $activity->privacy;
				$media->save();
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_activity_update_media_privacy' ) && ! function_exists( 'bp_media_activity_update_media_privacy' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_activity_update_media_privacy()}.
	 *
	 * @deprecated Use bboss_media_activity_update_media_privacy() instead.
	 */
	function bp_media_activity_update_media_privacy( $activity ) {
		return bboss_media_activity_update_media_privacy( $activity );
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove the meta if thread is deleted.
 *
 * @since BuddyBoss 1.2.9
 *
 * @param $thread_id
 * @param $message_ids
 */
function bboss_group_messages_delete_meta( $thread_id, $message_ids ) {

	if ( false === bboss_disable_group_messages() ) {
		return;
	}

	if ( ! empty( $message_ids ) ) {
		foreach ( $message_ids as $message_id ) {
			if ( bboss_loggedin_user_id() === bboss_messages_get_message_sender( $message_id ) ) {
				bboss_messages_delete_meta( $message_id );
			}
		}
	}

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_messages_delete_meta' ) && ! function_exists( 'bp_group_messages_delete_meta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_messages_delete_meta()}.
	 *
	 * @deprecated Use bboss_group_messages_delete_meta() instead.
	 */
	function bp_group_messages_delete_meta( $thread_id, $message_ids ) {
		return bboss_group_messages_delete_meta( $thread_id, $message_ids );
	}
}
// @bbwt-com-end compat-layer


/**
 * Set up activity arguments for use with the 'media' scope.
 *
 * @since BuddyBoss 1.4.2
 * @since BuddyBoss 3.7.1 Only matches when specific activity IDs are requested.
 *
 * @param array $retval Empty array by default.
 * @param array $filter Current activity arguments.
 *
 * @return array $retval
 */
function bboss_activity_filter_media_scope( $retval = array(), $filter = array() ) {

	// This scope matches hidden sub-activities of every group and profile, so it only serves
	// lookups of specific IDs the caller has already checked. Combined with a scope that shows
	// hidden items, such as `favorites,media`, it would list them all (PROD-10649).
	if ( empty( $filter['in'] ) ) {
		return array(
			'column' => 'id',
			'value'  => 0,
		);
	}

	$retval = array(
		'relation' => 'AND',
		array(
			'column'  => 'privacy',
			'value'   => 'media',
			'compare' => '=',
		),
		array(
			'column' => 'hide_sitewide',
			'value'  => 1,
		),
	);

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_filter_media_scope' ) && ! function_exists( 'bp_activity_filter_media_scope' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_filter_media_scope()}.
	 *
	 * @deprecated Use bboss_activity_filter_media_scope() instead.
	 */
	function bp_activity_filter_media_scope( $retval = array(), $filter = array() ) {
		return bboss_activity_filter_media_scope( $retval, $filter );
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bp_activity_set_media_scope_args', 'bp_activity_filter_media_scope', 10, 2 );

/**
 * Add media repair list item.
 *
 * @param $repair_list
 *
 * @since BuddyBoss 1.4.4
 * @return array Repair list items.
 */
function bboss_media_add_admin_repair_items( $repair_list ) {
	if ( bboss_is_active( 'activity' ) ) {
		$repair_list[] = array(
			'bp-repair-media',
			esc_html__( 'Repair media', 'buddyboss' ),
			'bboss_media_admin_repair_media',
		);
		$repair_list[] = array(
			'bp-media-forum-privacy-repair',
			esc_html__( 'Repair forum media privacy', 'buddyboss' ),
			'bboss_media_forum_privacy_repair',
		);
		$repair_list[] = array(
			'bp-media-message-repair',
			esc_html__( 'Repair messages media', 'buddyboss' ),
			'bboss_media_message_privacy_repair',
		);
	}

	return $repair_list;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_add_admin_repair_items' ) && ! function_exists( 'bp_media_add_admin_repair_items' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_add_admin_repair_items()}.
	 *
	 * @deprecated Use bboss_media_add_admin_repair_items() instead.
	 */
	function bp_media_add_admin_repair_items( $repair_list ) {
		return bboss_media_add_admin_repair_items( $repair_list );
	}
}
// @bbwt-com-end compat-layer


/**
 * Repair BuddyBoss messages media.
 *
 * @since BuddyBoss 1.5.5
 */
function bboss_media_message_privacy_repair() {
	global $wpdb;
	$offset = isset( $_POST['offset'] ) ? (int) $_POST['offset'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in bp_admin_repair_tools_wrapper_function(), which calls this repair callback.
	$bp     = bboss();

	// Table name from $bp->media; OFFSET bound as %d.
	$medias = $wpdb->get_results( $wpdb->prepare( "SELECT id FROM {$bp->media->table_name} WHERE privacy = 'message' AND type = 'photo' LIMIT 20 OFFSET %d ", $offset ) );

	if ( ! empty( $medias ) ) {
		foreach ( $medias as $media ) {
			if ( ! empty( $media->id ) ) {
				$media_obj              = new BBoss_Media( $media->id );
				$media_obj->album_id    = 0;
				$media_obj->group_id    = 0;
				$media_obj->activity_id = 0;
				$media_obj->privacy     = 'message';
				$media_obj->save();
			}
			$offset ++;
		}
		/* translators: %s: number. */
		$records_updated = sprintf( __( '%s messages updated successfully.', 'buddyboss' ), bboss_core_number_format( $offset ) );

		return array(
			'status'  => 'running',
			'offset'  => $offset,
			'records' => $records_updated,
		);
	} else {
		return array(
			'status'  => 1,
			'message' => __( 'Repairing messages media &hellip; Complete!', 'buddyboss' ),
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_message_privacy_repair' ) && ! function_exists( 'bp_media_message_privacy_repair' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_message_privacy_repair()}.
	 *
	 * @deprecated Use bboss_media_message_privacy_repair() instead.
	 */
	function bp_media_message_privacy_repair() {
		return bboss_media_message_privacy_repair();
	}
}
// @bbwt-com-end compat-layer


/**
 * Repair BuddyBoss media.
 *
 * @since BuddyBoss 1.4.4
 */
function bboss_media_admin_repair_media() {
	global $wpdb;
	$offset = isset( $_POST['offset'] ) ? (int) $_POST['offset'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in bp_admin_repair_tools_wrapper_function(), which calls this repair callback.
	$bp     = bboss();

	// Table name from $bp->media; OFFSET bound as %d.
	$medias = $wpdb->get_results( $wpdb->prepare( "SELECT id, activity_id FROM {$bp->media->table_name} WHERE activity_id != 0 AND type = 'photo' LIMIT 50 OFFSET %d ", $offset ) );

	if ( ! empty( $medias ) ) {
		foreach ( $medias as $media ) {
			if ( ! empty( $media->id ) && ! empty( $media->activity_id ) ) {
				$activity = new BBoss_Activity_Activity( $media->activity_id );
				if ( ! empty( $activity->id ) ) {
					if ( 'activity_comment' === $activity->type ) {
						$activity = new BBoss_Activity_Activity( $activity->item_id );
					}
					if ( bboss_is_active( 'groups' ) && bboss()->groups->id === $activity->component ) {
						$wpdb->query( $wpdb->prepare( "UPDATE {$bp->media->table_name} SET group_id=%d, privacy='grouponly' WHERE id=%d ", $activity->item_id, $media->id ) );
					}
					if ( 'media' === $activity->privacy ) {
						if ( ! empty( $activity->secondary_item_id ) ) {
							$media_activity = new BBoss_Activity_Activity( $activity->secondary_item_id );
							if ( ! empty( $media_activity->id ) ) {
								if ( 'activity_comment' === $media_activity->type ) {
									$media_activity = new BBoss_Activity_Activity( $media_activity->item_id );
								}
								if ( bboss_is_active( 'groups' ) && bboss()->groups->id === $media_activity->component ) {
									$wpdb->query( $wpdb->prepare( "UPDATE {$bp->media->table_name} SET group_id=%d, privacy='grouponly' WHERE id=%d ", $media_activity->item_id, $media->id ) );
									$activity->item_id   = $media_activity->item_id;
									$activity->component = bboss()->groups->id;
								}
							}
						}
						$activity->hide_sitewide  = true;
						$activity->title_required = false;
						$activity->save();
					}
				}
			}
			$offset ++;
		}
		/* translators: %s: number. */
		$records_updated = sprintf( __( '%s media updated successfully.', 'buddyboss' ), bboss_core_number_format( $offset ) );

		return array(
			'status'  => 'running',
			'offset'  => $offset,
			'records' => $records_updated,
		);
	} else {
		return array(
			'status'  => 1,
			'message' => __( 'Repairing media &hellip; Complete!', 'buddyboss' ),
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_admin_repair_media' ) && ! function_exists( 'bp_media_admin_repair_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_admin_repair_media()}.
	 *
	 * @deprecated Use bboss_media_admin_repair_media() instead.
	 */
	function bp_media_admin_repair_media() {
		return bboss_media_admin_repair_media();
	}
}
// @bbwt-com-end compat-layer


/**
 * Repair BuddyBoss media forums privacy.
 *
 * @since BuddyBoss 1.4.2
 */
function bboss_media_forum_privacy_repair() {
	global $wpdb;
	$offset = isset( $_POST['offset'] ) ? (int) $_POST['offset'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in bp_admin_repair_tools_wrapper_function(), which calls this repair callback.
	$bp     = bboss();

	// Table names from $wpdb; OFFSET bound as %d.
	$records = $wpdb->get_col( $wpdb->prepare( "SELECT p.ID as post_id FROM {$wpdb->posts} p, {$wpdb->postmeta} pm WHERE p.ID = pm.post_id and p.post_type in ( 'forum', 'topic', 'reply' ) and pm.meta_key = 'bp_media_ids' and pm.meta_value != '' LIMIT 20 OFFSET %d ", $offset ) );
	if ( ! empty( $records ) ) {
		foreach ( $records as $record ) {
			if ( ! empty( $record ) ) {
				// The meta is a comma-separated list of media ids; bind one %d per id (it was spliced in raw).
				$media_ids = array_filter( wp_parse_id_list( get_post_meta( $record, 'bp_media_ids', true ) ) );
				if ( ! empty( $media_ids ) ) {
					$wpdb->query(
						$wpdb->prepare(
							"UPDATE {$bp->media->table_name} SET `privacy`= 'forums' WHERE id in (" . implode( ',', array_fill( 0, count( $media_ids ), '%d' ) ) . ')',
							$media_ids
						)
					);
				}
			}
			$offset ++;
		}
		/* translators: %s: number. */
		$records_updated = sprintf( __( '%s forums media privacy updated successfully.', 'buddyboss' ), bboss_core_number_format( $offset ) );

		return array(
			'status'  => 'running',
			'offset'  => $offset,
			'records' => $records_updated,
		);
	} else {
		/* translators: %s: progress text. */
		$statement = __( 'Repair forum media privacy &hellip; %s', 'buddyboss' );

		return array(
			'status'  => 1,
			'message' => sprintf( $statement, __( 'Complete!', 'buddyboss' ) ),
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_forum_privacy_repair' ) && ! function_exists( 'bp_media_forum_privacy_repair' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_forum_privacy_repair()}.
	 *
	 * @deprecated Use bboss_media_forum_privacy_repair() instead.
	 */
	function bp_media_forum_privacy_repair() {
		return bboss_media_forum_privacy_repair();
	}
}
// @bbwt-com-end compat-layer


/**
 * Set up media arguments for use with the 'public' scope.
 *
 * @since BuddyBoss 1.1.9
 *
 * @param array $retval Empty array by default.
 * @param array $filter Current activity arguments.
 *
 * @return array
 */
function bboss_media_filter_public_scope( $retval = array(), $filter = array() ) {

	// Determine the user_id.
	if ( ! empty( $filter['user_id'] ) ) {
		$user_id = $filter['user_id'];
	} else {
		$user_id = bboss_displayed_user_id()
				? bboss_displayed_user_id()
				: bboss_loggedin_user_id();
	}

	$privacy = array( 'public' );
	if ( is_user_logged_in() && bboss_is_profile_media_support_enabled() ) {
		$privacy[] = 'loggedin';
	}

	$args = array(
		'relation' => 'AND',
		array(
			'column'  => 'privacy',
			'compare' => 'IN',
			'value'   => $privacy,
		),
	);

	if ( ! bboss_is_profile_media_support_enabled() && ! bboss_is_profile_albums_support_enabled() ) {
		$args[] = array(
			'column'  => 'user_id',
			'compare' => '=',
			'value'   => '0',
		);
	}

	if ( ! bboss_is_profile_albums_support_enabled() ) {
		$args[] = array(
			'column'  => 'album_id',
			'compare' => '=',
			'value'   => '0',
		);
	}

	if ( ! empty( $filter['search_terms'] ) ) {
		$args[] = array(
			'relation' => 'OR',
			array(
				'column'  => 'title',
				'compare' => 'LIKE',
				'value'   => $filter['search_terms'],
			),
			array(
				'column'  => 'description',
				'compare' => 'LIKE',
				'value'   => $filter['search_terms'],
			)
		);
	}

	$retval = array(
		'relation' => 'OR',
		$args,
	);

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_filter_public_scope' ) && ! function_exists( 'bp_media_filter_public_scope' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_filter_public_scope()}.
	 *
	 * @deprecated Use bboss_media_filter_public_scope() instead.
	 */
	function bp_media_filter_public_scope( $retval = array(), $filter = array() ) {
		return bboss_media_filter_public_scope( $retval, $filter );
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bp_media_set_public_scope_args', 'bp_media_filter_public_scope', 10, 2 );

/**
 * Force download - this is the default method.
 *
 * @param string $file_path File path.
 * @param string $filename  File name.
 *
 * @since BuddyBoss 1.4.1
 */
function bboss_media_download_file_force( $file_path, $filename ) {
	$parsed_file_path = bboss_media_parse_file_path( $file_path );
	$download_range   = bboss_media_get_download_range( @filesize( $parsed_file_path['file_path'] ) ); // @codingStandardsIgnoreLine.

	bboss_media_download_headers( $parsed_file_path['file_path'], $filename, $download_range );

	$start  = isset( $download_range['start'] ) ? $download_range['start'] : 0;
	$length = isset( $download_range['length'] ) ? $download_range['length'] : 0;
	if ( ! bboss_media_readfile_chunked( $parsed_file_path['file_path'], $start, $length ) ) {
		if ( $parsed_file_path['remote_file'] ) {
			bboss_media_download_file_redirect( $file_path );
		} else {
			bboss_media_download_error( __( 'File not found', 'buddyboss' ) );
		}
	}

	exit;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_download_file_force' ) && ! function_exists( 'bp_media_download_file_force' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_download_file_force()}.
	 *
	 * @deprecated Use bboss_media_download_file_force() instead.
	 */
	function bp_media_download_file_force( $file_path, $filename ) {
		return bboss_media_download_file_force( $file_path, $filename );
	}
}
// @bbwt-com-end compat-layer


/**
 * Die with an error message if the download fails.
 *
 * @param string  $message Error message.
 * @param string  $title   Error title.
 * @param integer $status  Error status.
 *
 * @since BuddyBoss 1.4.1
 */
function bboss_media_download_error( $message, $title = '', $status = 404 ) {
	if ( ! strstr( $message, '<a ' ) ) {
		$message .= ' <a href="' . esc_url( site_url() ) . '" class="bp-media-forward">' . esc_html__( 'Go to media', 'buddyboss' ) . '</a>';
	}
	wp_die( wp_kses_post( $message ), esc_html( $title ), array( 'response' => (int) $status ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_download_error' ) && ! function_exists( 'bp_media_download_error' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_download_error()}.
	 *
	 * @deprecated Use bboss_media_download_error() instead.
	 */
	function bp_media_download_error( $message, $title = '', $status = 404 ) {
		return bboss_media_download_error( $message, $title, $status );
	}
}
// @bbwt-com-end compat-layer


/**
 * Redirect to a file to start the download.
 *
 * @param string $file_path File path.
 * @param string $filename  File name.
 *
 * @since BuddyBoss 1.4.1
 */
function bboss_media_download_file_redirect( $file_path, $filename = '' ) {
	header( 'Location: ' . $file_path );
	exit;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_download_file_redirect' ) && ! function_exists( 'bp_media_download_file_redirect' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_download_file_redirect()}.
	 *
	 * @deprecated Use bboss_media_download_file_redirect() instead.
	 */
	function bp_media_download_file_redirect( $file_path, $filename = '' ) {
		return bboss_media_download_file_redirect( $file_path, $filename );
	}
}
// @bbwt-com-end compat-layer


/**
 * Read file chunked.
 *
 * Reads file in chunks so big downloads are possible without changing PHP.INI -
 * http://codeigniter.com/wiki/Download_helper_for_large_files/.
 *
 * @param string $file   File.
 * @param int    $start  Byte offset/position of the beginning from which to read from the file.
 * @param int    $length Length of the chunk to be read from the file in bytes, 0 means full file.
 *
 * @return bool Success or fail
 * @since BuddyBoss 1.4.1
 */
function bboss_media_readfile_chunked( $file, $start = 0, $length = 0 ) {
	if ( ! defined( 'BBOSS_MEDIA_CHUNK_SIZE' ) ) {
		define( 'BBOSS_MEDIA_CHUNK_SIZE', 1024 * 1024 );
	}
	$handle = @fopen( $file, 'r' ); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_fopen

	if ( false === $handle ) {
		return false;
	}

	if ( ! $length ) {
		$length = @filesize( $file ); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged
	}

	$read_length = (int) BBOSS_MEDIA_CHUNK_SIZE;

	if ( $length ) {
		$end = $start + $length - 1;

		@fseek( $handle, $start ); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged
		$p = @ftell( $handle ); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged

		while ( ! @feof( $handle ) && $p <= $end ) { // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged
			// Don't run past the end of file.
			if ( $p + $read_length > $end ) {
				$read_length = $end - $p + 1;
			}

			echo @fread( $handle, $read_length ); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged, WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.WP.AlternativeFunctions.file_system_operations_fread -- binary file data streamed to the browser; escaping would corrupt the file.
			$p = @ftell( $handle ); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged

			if ( ob_get_length() ) {
				ob_flush();
				flush();
			}
		}
	} else {
		while ( ! @feof( $handle ) ) { // @codingStandardsIgnoreLine.
			echo @fread( $handle, $read_length ); // @codingStandardsIgnoreLine.
			if ( ob_get_length() ) {
				ob_flush();
				flush();
			}
		}
	}

	return @fclose( $handle ); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_fclose
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_readfile_chunked' ) && ! function_exists( 'bp_media_readfile_chunked' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_readfile_chunked()}.
	 *
	 * @deprecated Use bboss_media_readfile_chunked() instead.
	 */
	function bp_media_readfile_chunked( $file, $start = 0, $length = 0 ) {
		return bboss_media_readfile_chunked( $file, $start, $length );
	}
}
// @bbwt-com-end compat-layer


/**
 * Set headers for the download.
 *
 * @param string $file_path      File path.
 * @param string $filename       File name.
 * @param array  $download_range Array containing info about range download request (see {@see get_download_range} for
 *                               structure).
 *
 * @since BuddyBoss 1.4.1
 */
function bboss_media_download_headers( $file_path, $filename, $download_range = array() ) {
	bboss_media_check_server_config();
	bboss_media_clean_buffers();
	bboss_media_nocache_headers();

	header( 'X-Robots-Tag: noindex, nofollow', true );
	header( 'Content-Type: ' . bboss_media_get_download_content_type( $file_path ) );
	header( 'Content-Description: File Transfer' );
	header( 'Content-Disposition: attachment; filename="' . $filename . '";' );
	header( 'Content-Transfer-Encoding: binary' );

	$file_size = @filesize( $file_path ); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged
	if ( ! $file_size ) {
		return;
	}

	if ( isset( $download_range['is_range_request'] ) && true === $download_range['is_range_request'] ) {
		if ( false === $download_range['is_range_valid'] ) {
			header( 'HTTP/1.1 416 Requested Range Not Satisfiable' );
			header( 'Content-Range: bytes 0-' . ( $file_size - 1 ) . '/' . $file_size );
			exit;
		}

		$start  = $download_range['start'];
		$end    = $download_range['start'] + $download_range['length'] - 1;
		$length = $download_range['length'];

		header( 'HTTP/1.1 206 Partial Content' );
		header( "Accept-Ranges: 0-$file_size" );
		header( "Content-Range: bytes $start-$end/$file_size" );
		header( "Content-Length: $length" );
	} else {
		header( 'Content-Length: ' . $file_size );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_download_headers' ) && ! function_exists( 'bp_media_download_headers' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_download_headers()}.
	 *
	 * @deprecated Use bboss_media_download_headers() instead.
	 */
	function bp_media_download_headers( $file_path, $filename, $download_range = array() ) {
		return bboss_media_download_headers( $file_path, $filename, $download_range );
	}
}
// @bbwt-com-end compat-layer


/**
 * Wrapper for set_time_limit to see if it is enabled.
 *
 * @since BuddyBoss 1.4.1
 *
 * @param int $limit Time limit.
 */
function bboss_media_set_time_limit( $limit = 0 ) {
	if ( function_exists( 'set_time_limit' ) && false === strpos( ini_get( 'disable_functions' ), 'set_time_limit' ) ) { // phpcs:ignore PHPCompatibility.IniDirectives.RemovedIniDirectives.safe_modeDeprecatedRemoved
		@set_time_limit( $limit ); // @codingStandardsIgnoreLine
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_set_time_limit' ) && ! function_exists( 'bp_media_set_time_limit' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_set_time_limit()}.
	 *
	 * @deprecated Use bboss_media_set_time_limit() instead.
	 */
	function bp_media_set_time_limit( $limit = 0 ) {
		return bboss_media_set_time_limit( $limit );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check and set certain server config variables to ensure downloads work as intended.
 *
 * @since BuddyBoss 1.4.1
 */
function bboss_media_check_server_config() {
	bboss_media_set_time_limit( 0 );
	if ( function_exists( 'apache_setenv' ) ) {
		@apache_setenv( 'no-gzip', 1 ); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged, WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_apache_setenv
	}
	@ini_set( 'zlib.output_compression', 'Off' ); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged, WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_ini_set
	@session_write_close(); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged, WordPress.VIP.SessionFunctionsUsage.session_session_write_close
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_check_server_config' ) && ! function_exists( 'bp_media_check_server_config' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_check_server_config()}.
	 *
	 * @deprecated Use bboss_media_check_server_config() instead.
	 */
	function bp_media_check_server_config() {
		return bboss_media_check_server_config();
	}
}
// @bbwt-com-end compat-layer


/**
 * Clean all output buffers.
 *
 * Can prevent errors, for example: transfer closed with 3 bytes remaining to read.
 *
 * @since BuddyBoss 1.4.1
 */
function bboss_media_clean_buffers() {
	if ( ob_get_level() ) {
		$levels = ob_get_level();
		for ( $i = 0; $i < $levels; $i ++ ) {
			@ob_end_clean(); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged
		}
	} else {
		@ob_end_clean(); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_clean_buffers' ) && ! function_exists( 'bp_media_clean_buffers' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_clean_buffers()}.
	 *
	 * @deprecated Use bboss_media_clean_buffers() instead.
	 */
	function bp_media_clean_buffers() {
		return bboss_media_clean_buffers();
	}
}
// @bbwt-com-end compat-layer


/**
 * Set constants to prevent caching by some plugins.
 *
 * @param mixed $return Value to return. Previously hooked into a filter.
 *
 * @return mixed
 * @since BuddyBoss 1.4.1
 */
function bboss_media_set_nocache_constants( $return = true ) {
	bboss_media_maybe_define_constant( 'DONOTCACHEPAGE', true );
	bboss_media_maybe_define_constant( 'DONOTCACHEOBJECT', true );
	bboss_media_maybe_define_constant( 'DONOTCACHEDB', true );

	return $return;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_set_nocache_constants' ) && ! function_exists( 'bp_media_set_nocache_constants' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_set_nocache_constants()}.
	 *
	 * @deprecated Use bboss_media_set_nocache_constants() instead.
	 */
	function bp_media_set_nocache_constants( $return = true ) {
		return bboss_media_set_nocache_constants( $return );
	}
}
// @bbwt-com-end compat-layer


/**
 * Define a constant if it is not already defined.
 *
 * @since BuddyBoss 1.4.1
 *
 * @param string $name  Constant name.
 * @param mixed  $value Value.
 */
function bboss_media_maybe_define_constant( $name, $value ) {
	if ( ! defined( $name ) ) {
		define( $name, $value );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_maybe_define_constant' ) && ! function_exists( 'bp_media_maybe_define_constant' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_maybe_define_constant()}.
	 *
	 * @deprecated Use bboss_media_maybe_define_constant() instead.
	 */
	function bp_media_maybe_define_constant( $name, $value ) {
		return bboss_media_maybe_define_constant( $name, $value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Wrapper for nocache_headers which also disables page caching.
 *
 * @since BuddyBoss 1.4.1
 */
function bboss_media_nocache_headers() {
	bboss_media_set_nocache_constants();
	nocache_headers();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_nocache_headers' ) && ! function_exists( 'bp_media_nocache_headers' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_nocache_headers()}.
	 *
	 * @deprecated Use bboss_media_nocache_headers() instead.
	 */
	function bp_media_nocache_headers() {
		return bboss_media_nocache_headers();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get content type of a download.
 *
 * @param string $file_path File path.
 *
 * @return string
 * @since BuddyBoss 1.4.1
 */
function bboss_media_get_download_content_type( $file_path ) {
	$file_extension = strtolower( substr( strrchr( $file_path, '.' ), 1 ) );
	$ctype          = 'application/force-download';

	foreach ( get_allowed_mime_types() as $mime => $type ) {
		$mimes = explode( '|', $mime );
		if ( in_array( $file_extension, $mimes, true ) ) {
			$ctype = $type;
			break;
		}
	}

	return $ctype;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_download_content_type' ) && ! function_exists( 'bp_media_get_download_content_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_download_content_type()}.
	 *
	 * @deprecated Use bboss_media_get_download_content_type() instead.
	 */
	function bp_media_get_download_content_type( $file_path ) {
		return bboss_media_get_download_content_type( $file_path );
	}
}
// @bbwt-com-end compat-layer


/**
 * Parse the HTTP_RANGE request from iOS devices.
 * Does not support multi-range requests.
 *
 * @param int $file_size        Size of file in bytes.
 *
 * @return array {
 *     Information about range download request: beginning and length of
 *     file chunk, whether the range is valid/supported and whether the request is a range request.
 *
 * @type int  $start            Byte offset of the beginning of the range. Default 0.
 * @type int  $length           Length of the requested file chunk in bytes. Optional.
 * @type bool $is_range_valid   Whether the requested range is a valid and supported range.
 * @type bool $is_range_request Whether the request is a range request.
 * }
 * @since BuddyBoss 1.4.1
 */
function bboss_media_get_download_range( $file_size ) {
	$start          = 0;
	$download_range = array(
		'start'            => $start,
		'is_range_valid'   => false,
		'is_range_request' => false,
	);

	if ( ! $file_size ) {
		return $download_range;
	}

	$end                      = $file_size - 1;
	$download_range['length'] = $file_size;

	if ( isset( $_SERVER['HTTP_RANGE'] ) ) { // @codingStandardsIgnoreLine.
		$http_range                         = sanitize_text_field( wp_unslash( $_SERVER['HTTP_RANGE'] ) ); // WPCS: input var ok.
		$download_range['is_range_request'] = true;

		$c_start = $start;
		$c_end   = $end;
		// Extract the range string.
		list( , $range ) = explode( '=', $http_range, 2 );
		// Make sure the client hasn't sent us a multibyte range.
		if ( strpos( $range, ',' ) !== false ) {
			return $download_range;
		}

		/*
		 * If the range starts with an '-' we start from the beginning.
		 * If not, we forward the file pointer
		 * and make sure to get the end byte if specified.
		 */
		if ( '-' === $range[0] ) {
			// The n-number of the last bytes is requested.
			$c_start = $file_size - substr( $range, 1 );
		} else {
			$range   = explode( '-', $range );
			$c_start = ( isset( $range[0] ) && is_numeric( $range[0] ) ) ? (int) $range[0] : 0;
			$c_end   = ( isset( $range[1] ) && is_numeric( $range[1] ) ) ? (int) $range[1] : $file_size;
		}

		/*
		 * Check the range and make sure it's treated according to the specs: http://www.w3.org/Protocols/rfc2616/rfc2616-sec14.html.
		 * End bytes can not be larger than $end.
		 */
		$c_end = ( $c_end > $end ) ? $end : $c_end;
		// Validate the requested range and return an error if it's not correct.
		if ( $c_start > $c_end || $c_start > $file_size - 1 || $c_end >= $file_size ) {
			return $download_range;
		}
		$start  = $c_start;
		$end    = $c_end;
		$length = $end - $start + 1;

		$download_range['start']          = $start;
		$download_range['length']         = $length;
		$download_range['is_range_valid'] = true;
	}

	return $download_range;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_download_range' ) && ! function_exists( 'bp_media_get_download_range' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_download_range()}.
	 *
	 * @deprecated Use bboss_media_get_download_range() instead.
	 */
	function bp_media_get_download_range( $file_size ) {
		return bboss_media_get_download_range( $file_size );
	}
}
// @bbwt-com-end compat-layer


/**
 * Parse file path and see if its remote or local.
 *
 * @param string $file_path File path.
 *
 * @return array
 * @since BuddyBoss 1.4.1
 */
function bboss_media_parse_file_path( $file_path ) {
	$wp_uploads     = wp_upload_dir();
	$wp_uploads_dir = $wp_uploads['basedir'];
	$wp_uploads_url = $wp_uploads['baseurl'];
	$content_dir    = trailingslashit( WP_CONTENT_DIR );
	$content_url    = trailingslashit( content_url() );

	/**
	 * Replace the uploads URL and the content URL with their directories if we can.
	 * Note the str_replace on the http versions is on purpose, so if https is forced
	 * via filters we can still do the string replacement on a HTTP file.
	 */
	$replacements = array(
		$wp_uploads_url                            => $wp_uploads_dir,
		set_url_scheme( $wp_uploads_url, 'https' ) => $wp_uploads_dir,
		str_replace( 'https:', 'http:', set_url_scheme( $wp_uploads_url, 'http' ) ) => $wp_uploads_dir,
		set_url_scheme( $content_url, 'https' )    => $content_dir,
		str_replace( 'https:', 'http:', set_url_scheme( $content_url, 'http' ) ) => $content_dir,
	);
	// @bbwt-com-start legacy-fallbacks
	// Earlier versions also mapped any URL below the site root. Kept last, so the mappings above win.
	$replacements[ network_site_url( '/', 'https' ) ] = ABSPATH;
	$replacements[ str_replace( 'https:', 'http:', network_site_url( '/', 'http' ) ) ] = ABSPATH;
	$replacements[ site_url( '/', 'https' ) ]         = ABSPATH;
	$replacements[ str_replace( 'https:', 'http:', site_url( '/', 'http' ) ) ] = ABSPATH;
	// @bbwt-com-end legacy-fallbacks

	$file_path        = str_replace( array_keys( $replacements ), array_values( $replacements ), $file_path );
	$parsed_file_path = wp_parse_url( $file_path );
	$remote_file      = true;

	// Paths that begin with '//' are always remote URLs.
	if ( '//' === substr( $file_path, 0, 2 ) ) {
		return array(
			'remote_file' => true,
			'file_path'   => is_ssl() ? 'https:' . $file_path : 'http:' . $file_path,
		);
	}

	// The URL path of the content directory ('/wp-content/' on a standard install) and the file it would point to.
	$content_path = (string) wp_parse_url( $content_url, PHP_URL_PATH );
	$content_file = '';
	if ( '' !== $content_path && '/' !== $content_path && 0 === strpos( '/' . ltrim( $file_path, '/' ), $content_path ) ) {
		$content_file = $content_dir . substr( '/' . ltrim( $file_path, '/' ), strlen( $content_path ) );
	}

	// See if the path is relative to the site root and points into the content directory.
	if ( '' !== $content_file && file_exists( $content_file ) ) {
		$remote_file = false;
		$file_path   = $content_file;

		// @bbwt-com-start legacy-fallbacks
	} elseif ( file_exists( ABSPATH . $file_path ) ) {
		// Earlier versions accepted any path relative to the site root.
		$remote_file = false;
		$file_path   = ABSPATH . $file_path;

		// @bbwt-com-end legacy-fallbacks
	} elseif ( '' !== $content_file && '/' === substr( $file_path, 0, 1 ) ) {
		$remote_file = false;
		$file_path   = realpath( $content_file );

		// Check if we have an absolute path.
	} elseif ( ( ! isset( $parsed_file_path['scheme'] ) || ! in_array(
		$parsed_file_path['scheme'],
		array(
			'http',
			'https',
			'ftp',
		),
		true
	) ) && isset( $parsed_file_path['path'] ) && file_exists( $parsed_file_path['path'] ) ) {
		$remote_file = false;
		$file_path   = $parsed_file_path['path'];
	}

	return array(
		'remote_file' => $remote_file,
		'file_path'   => $file_path,
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_parse_file_path' ) && ! function_exists( 'bp_media_parse_file_path' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_parse_file_path()}.
	 *
	 * @deprecated Use bboss_media_parse_file_path() instead.
	 */
	function bp_media_parse_file_path( $file_path ) {
		return bboss_media_parse_file_path( $file_path );
	}
}
// @bbwt-com-end compat-layer


/**
 * Adds activity media data for the edit activity
 *
 * @param array $activity Activity data.
 *
 * @return array $activity Returns the activity with media if media saved otherwise no media.
 *
 * @since BuddyBoss 1.5.0
 */
function bboss_media_get_edit_activity_data( $activity ) {

	if ( ! empty( $activity['id'] ) ) {

		// Fetch media ids of activity.
		$activity_metas = bboss_activity_get_metadata( $activity['id'] );
		$media_ids      = ! empty( $activity_metas['bp_media_ids'][0] ) ? $activity_metas['bp_media_ids'][0] : '';
		$media_id       = ! empty( $activity_metas['bp_media_id'][0] ) ? $activity_metas['bp_media_id'][0] : '';

		if ( ! empty( $media_id ) && ! empty( $media_ids ) ) {
			$media_ids = $media_ids . ',' . $media_id;
		} elseif ( ! empty( $media_id ) && empty( $media_ids ) ) {
			$media_ids = $media_id;
		}

		if ( ! empty( $media_ids ) ) {
			$activity['media'] = array();

			$media_ids = explode( ',', $media_ids );
			$media_ids = array_unique( $media_ids );
			$album_id  = 0;

			foreach ( $media_ids as $media_id ) {

				if ( bboss_is_active( 'moderation' ) && bboss_moderation_is_content_hidden( $media_id, BBoss_Moderation_Media::$moderation_type ) ) {
					continue;
				}

				$media = new BBoss_Media( $media_id );

				if ( empty( $media->id ) ) {
					continue;
				}

				$activity['media'][] = array(
					'id'            => $media_id,
					'attachment_id' => $media->attachment_id,
					'thumb'         => bboss_media_get_preview_image_url( $media->id, $media->attachment_id, 'bb-media-activity-image' ),
					'url'           => bboss_media_get_preview_image_url( $media->id, $media->attachment_id, 'bb-media-photos-popup-image' ),
					'name'          => $media->title,
					'group_id'      => $media->group_id,
					'album_id'      => $media->album_id,
					'activity_id'   => $media->activity_id,
					'saved'         => true,
					'menu_order'    => $media->menu_order,
				);

				if ( 0 === $album_id && $media->album_id > 0 ) {
					$album_id                     = $media->album_id;
					$activity['can_edit_privacy'] = false;
				}
			}
		}

		// @bbwt-com-start addons-media
		// Fetch gif data for the activity.
		$gif_data = ! empty( $activity_metas['_gif_data'][0] ) ? maybe_unserialize( $activity_metas['_gif_data'][0] ) : array();

		if ( ! empty( $gif_data ) ) {
			$gif_raw_data                        = (array) ! empty( $activity_metas['_gif_raw_data'][0] ) ? maybe_unserialize( $activity_metas['_gif_raw_data'][0] ) : array();
			$gif_raw_data['bp_gif_current_data'] = '1';

			$activity['gif'] = $gif_raw_data;
		}
		// @bbwt-com-end addons-media

		$activity['profile_media'] = bboss_is_profile_media_support_enabled() && bboss_media_user_can_upload( bboss_loggedin_user_id(), 0 );
		$activity['group_media']   = bboss_is_group_media_support_enabled() && bboss_media_user_can_upload( bboss_loggedin_user_id(), ( bboss_is_active( 'groups' ) && 'groups' === $activity['object'] ? $activity['item_id'] : 0 ) );
	}

	return $activity;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_edit_activity_data' ) && ! function_exists( 'bp_media_get_edit_activity_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_edit_activity_data()}.
	 *
	 * @deprecated Use bboss_media_get_edit_activity_data() instead.
	 */
	function bp_media_get_edit_activity_data( $activity ) {
		return bboss_media_get_edit_activity_data( $activity );
	}
}
// @bbwt-com-end compat-layer


/**
 * Added activity entry class for media.
 *
 * @since BuddyBoss 1.5.6
 *
 * @param string $class class.
 *
 * @return string
 */
function bboss_media_activity_entry_css_class( $class ) {

	if ( bboss_is_active( 'media' ) && bboss_is_active( 'activity' ) ) {

		$activity_metas = bboss_activity_get_metadata( bboss_get_activity_id() );
		$media_ids      = ! empty( $activity_metas['bp_media_ids'][0] ) ? $activity_metas['bp_media_ids'][0] : '';
		if ( ! empty( $media_ids ) ) {
			$class .= ' media-activity-wrap';
		}
	}

	return $class;

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_activity_entry_css_class' ) && ! function_exists( 'bp_media_activity_entry_css_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_activity_entry_css_class()}.
	 *
	 * @deprecated Use bboss_media_activity_entry_css_class() instead.
	 */
	function bp_media_activity_entry_css_class( $class ) {
		return bboss_media_activity_entry_css_class( $class );
	}
}
// @bbwt-com-end compat-layer


/**
 * Protect downloads from ms-files.php in multisite.
 *
 * @param string $rewrite rewrite rules.
 * @return string
 * @since BuddyBoss 1.7.0
 */
function bboss_media_protect_download_rewite_rules( $rewrite ) {
	if ( ! is_multisite() ) {
		return $rewrite;
	}

	$rule  = "\n# Media Rules - Protect Files from ms-files.php\n\n";
	$rule .= "<IfModule mod_rewrite.c>\n";
	$rule .= "RewriteEngine On\n";
	$rule .= "RewriteCond %{QUERY_STRING} file=media_uploads/ [NC]\n";
	$rule .= "RewriteRule /ms-files.php$ - [F]\n";
	$rule .= "</IfModule>\n\n";

	return $rule . $rewrite;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_protect_download_rewite_rules' ) && ! function_exists( 'bp_media_protect_download_rewite_rules' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_protect_download_rewite_rules()}.
	 *
	 * @deprecated Use bboss_media_protect_download_rewite_rules() instead.
	 */
	function bp_media_protect_download_rewite_rules( $rewrite ) {
		return bboss_media_protect_download_rewite_rules( $rewrite );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'mod_rewrite_rules', 'bp_media_protect_download_rewite_rules' );

/**
 * Function will protect the download album.
 *
 * @since BuddyBoss 1.7.0
 */
function bboss_media_check_download_album_protection() {

	$upload_dir = wp_get_upload_dir();
	$files      = array(
		array(
			'base'    => $upload_dir['basedir'] . '/bb_medias',
			'file'    => 'index.html',
			'content' => '',
		),
		array(
			'base'    => $upload_dir['basedir'] . '/bb-platform-previews',
			'file'    => 'index.html',
			'content' => '',
		),
		array(
			'base'    => $upload_dir['basedir'] . '/bb-platform-previews/' . md5( 'bb-media' ),
			'file'    => 'index.html',
			'content' => '',
		),
		array(
			'base'    => $upload_dir['basedir'] . '/bb-platform-previews/' . md5( 'bb-videos' ),
			'file'    => 'index.html',
			'content' => '',
		),
		array(
			'base'    => $upload_dir['basedir'] . '/bb-platform-previews/' . md5( 'bb-documents' ),
			'file'    => 'index.html',
			'content' => '',
		),
		array(
			'base'    => $upload_dir['basedir'] . '/bb-platform-previews',
			'file'    => 'index.html',
			'content' => '',
		),
		array(
			'base'    => $upload_dir['basedir'] . '/bb_medias',
			'file'    => '.htaccess',
			'content' => '# Apache 2.2
<IfModule !mod_authz_core.c>
	Order Deny,Allow
	Deny from all
</IfModule>

# Apache 2.4
<IfModule mod_authz_core.c>
	Require all denied
</IfModule>
# BEGIN BuddyBoss code execution protection
<IfModule mod_rewrite.c>
RewriteRule ^.*$ - [F,L,NC]
</IfModule>
<IfModule mod_php5.c>
php_flag engine 0
</IfModule>
<IfModule mod_php7.c>
php_flag engine 0
</IfModule>
AddHandler cgi-script .php .phtml .php3 .pl .py .jsp .asp .htm .shtml .sh .cgi
Options -ExecCGI
# END BuddyBoss code execution protection',
		),
	);

	foreach ( $files as $file ) {
		if ( wp_mkdir_p( $file['base'] ) && ! file_exists( trailingslashit( $file['base'] ) . $file['file'] ) ) {
			$file_handle = @fopen( trailingslashit( $file['base'] ) . $file['file'], 'wb' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_fopen
			if ( $file_handle ) {
				fwrite( $file_handle, $file['content'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
				fclose( $file_handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_check_download_album_protection' ) && ! function_exists( 'bp_media_check_download_album_protection' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_check_download_album_protection()}.
	 *
	 * @deprecated Use bboss_media_check_download_album_protection() instead.
	 */
	function bp_media_check_download_album_protection() {
		return bboss_media_check_download_album_protection();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_init', 'bp_media_check_download_album_protection', 9999 );

/**
 * Filter attachments query posts join sql.
 * Filters all photos/documents.
 *
 * @param string $join     Join statement query.
 * @param object $wp_query WP_Query object.
 *
 * @return mixed|string
 * @since BuddyBoss 1.7.0
 */
function bboss_media_filter_attachments_query_posts_join( $join, $wp_query ) {
	global $wpdb;
	if ( 'attachment' === $wp_query->query_vars['post_type'] ) {
		$join .= " LEFT JOIN {$wpdb->postmeta} AS bb_mt1 ON ({$wpdb->posts}.ID = bb_mt1.post_id AND bb_mt1.meta_key = 'bp_media_upload' )  LEFT JOIN {$wpdb->postmeta} AS bb_mt2 ON ({$wpdb->posts}.ID = bb_mt2.post_id AND bb_mt2.meta_key = 'bp_document_upload' )  LEFT JOIN {$wpdb->postmeta} AS bb_mt3 ON ({$wpdb->posts}.ID = bb_mt3.post_id AND bb_mt3.meta_key = 'bp_video_upload' )";
	}

	return $join;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_filter_attachments_query_posts_join' ) && ! function_exists( 'bp_media_filter_attachments_query_posts_join' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_filter_attachments_query_posts_join()}.
	 *
	 * @deprecated Use bboss_media_filter_attachments_query_posts_join() instead.
	 */
	function bp_media_filter_attachments_query_posts_join( $join, $wp_query ) {
		return bboss_media_filter_attachments_query_posts_join( $join, $wp_query );
	}
}
// @bbwt-com-end compat-layer


/**
 * Filter attachments query posts where sql.
 * Filters all photos/documents.
 *
 * @param string $where    Where statement query.
 * @param object $wp_query WP_Query object.
 *
 * @return mixed|string
 * @since BuddyBoss 1.7.0
 */
function bboss_media_filter_attachments_query_posts_where( $where, $wp_query ) {
	global $wpdb;
	if ( 'attachment' === $wp_query->query_vars['post_type'] ) {
		$where .= " AND ( ( bb_mt1.post_id IS NULL AND bb_mt2.post_id IS NULL AND bb_mt3.post_id IS NULL ) OR ( {$wpdb->posts}.post_parent != 0 ) )";
	}

	return $where;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_filter_attachments_query_posts_where' ) && ! function_exists( 'bp_media_filter_attachments_query_posts_where' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_filter_attachments_query_posts_where()}.
	 *
	 * @deprecated Use bboss_media_filter_attachments_query_posts_where() instead.
	 */
	function bp_media_filter_attachments_query_posts_where( $where, $wp_query ) {
		return bboss_media_filter_attachments_query_posts_where( $where, $wp_query );
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Added activity entry class for Video.
 *
 * @since BuddyBoss 1.7.0
 *
 * @param string $class class.
 *
 * @return string
 */
function bboss_video_activity_entry_css_class( $class ) {

	if ( bboss_is_active( 'video' ) && bboss_is_active( 'activity' ) ) {

		// Get activity metas.
		$activity_metas = bboss_activity_get_metadata( bboss_get_activity_id() );

		$video_ids = ! empty( $activity_metas['bp_video_ids'] ) ? $activity_metas['bp_video_ids'] : '';
		if ( ! empty( $video_ids ) ) {
			$class .= ' video-activity-wrap';
		}
	}

	return $class;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_video_activity_entry_css_class' ) && ! function_exists( 'bp_video_activity_entry_css_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_video_activity_entry_css_class()}.
	 *
	 * @deprecated Use bboss_video_activity_entry_css_class() instead.
	 */
	function bp_video_activity_entry_css_class( $class ) {
		return bboss_video_activity_entry_css_class( $class );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

/**
 * Add rewrite rule to setup media preview.
 *
 * @since BuddyBoss 1.7.2
 */
function bboss_setup_media_preview() {
	add_rewrite_rule( 'bb-media-preview/([^/]+)/([^/]+)/?$', 'index.php?bb-media-preview=$matches[1]&id1=$matches[2]', 'top' );
	add_rewrite_rule( 'bb-media-preview/([^/]+)/([^/]+)/([^/]+)/?$', 'index.php?bb-media-preview=$matches[1]&id1=$matches[2]&size=$matches[3]', 'top' );
	add_rewrite_rule( 'bb-media-preview/([^/]+)/([^/]+)/([^/]+)/([^/]+)/?$', 'index.php?bb-media-preview=$matches[1]&id1=$matches[2]&size=$matches[3]&receiver=$matches[4]', 'top' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_setup_media_preview' ) && ! function_exists( 'bb_setup_media_preview' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_setup_media_preview()}.
	 *
	 * @deprecated Use bboss_setup_media_preview() instead.
	 */
	function bb_setup_media_preview() {
		return bboss_setup_media_preview();
	}
}
// @bbwt-com-end compat-layer


/**
 * Setup query variable for media preview.
 *
 * @param array $query_vars Array of query variables.
 *
 * @return array
 *
 * @since BuddyBoss 1.7.2
 */
function bboss_setup_query_media_preview( $query_vars ) {
	$query_vars[] = 'bb-media-preview';
	$query_vars[] = 'id1';
	$query_vars[] = 'size';
	$query_vars[] = 'receiver';

	return $query_vars;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_setup_query_media_preview' ) && ! function_exists( 'bb_setup_query_media_preview' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_setup_query_media_preview()}.
	 *
	 * @deprecated Use bboss_setup_query_media_preview() instead.
	 */
	function bb_setup_query_media_preview( $query_vars ) {
		return bboss_setup_query_media_preview( $query_vars );
	}
}
// @bbwt-com-end compat-layer


/**
 * Setup template for the media preview.
 *
 * @since BuddyBoss 1.7.2
 *
 * @param string $template Template path to include.
 *
 * @return string
 */
function bboss_setup_template_for_media_preview( $template ) {
	if ( get_query_var( 'bb-media-preview' ) === false || empty( get_query_var( 'bb-media-preview' ) ) ) {
		return $template;
	}

	/**
	 * Hooks to perform any action before the template load.
	 *
	 * @since BuddyBoss 1.7.2
	 */
	do_action( 'bb_setup_template_for_media_preview' );

	return trailingslashit( bboss()->plugin_dir ) . 'bboss-templates/bboss-nouveau/includes/media/preview.php';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_setup_template_for_media_preview' ) && ! function_exists( 'bb_setup_template_for_media_preview' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_setup_template_for_media_preview()}.
	 *
	 * @deprecated Use bboss_setup_template_for_media_preview() instead.
	 */
	function bb_setup_template_for_media_preview( $template ) {
		return bboss_setup_template_for_media_preview( $template );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add rewrite rule to setup attachment media preview.
 *
 * @since BuddyBoss 2.0.4
 */
function bboss_setup_attachment_media_preview() {
	add_rewrite_rule( 'bb-attachment-media-preview/([^/]+)/?$', 'index.php?media-attachment-id=$matches[1]', 'top' );
	add_rewrite_rule( 'bb-attachment-media-preview/([^/]+)/([^/]+)/?$', 'index.php?media-attachment-id=$matches[1]&size=$matches[2]', 'top' );
	add_rewrite_rule( 'bb-attachment-media-preview/([^/]+)/([^/]+)/([^/]+)/?$', 'index.php?media-attachment-id=$matches[1]&size=$matches[2]&media-thread-id=$matches[3]', 'top' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_setup_attachment_media_preview' ) && ! function_exists( 'bb_setup_attachment_media_preview' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_setup_attachment_media_preview()}.
	 *
	 * @deprecated Use bboss_setup_attachment_media_preview() instead.
	 */
	function bb_setup_attachment_media_preview() {
		return bboss_setup_attachment_media_preview();
	}
}
// @bbwt-com-end compat-layer


/**
 * Setup query variable for attachment media preview.
 *
 * @since BuddyBoss 2.0.4
 *
 * @param array $query_vars Array of query variables.
 *
 * @return array
 */
function bboss_setup_attachment_media_preview_query( $query_vars ) {
	$query_vars[] = 'media-attachment-id';
	$query_vars[] = 'size';

	if ( bboss_is_active( 'messages' ) ) {
		$query_vars[] = 'media-thread-id';
	}

	return $query_vars;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_setup_attachment_media_preview_query' ) && ! function_exists( 'bb_setup_attachment_media_preview_query' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_setup_attachment_media_preview_query()}.
	 *
	 * @deprecated Use bboss_setup_attachment_media_preview_query() instead.
	 */
	function bb_setup_attachment_media_preview_query( $query_vars ) {
		return bboss_setup_attachment_media_preview_query( $query_vars );
	}
}
// @bbwt-com-end compat-layer


/**
 * Setup template for the attachment media preview.
 *
 * @since BuddyBoss 2.0.4
 *
 * @param string $template Template path to include.
 *
 * @return string
 */
function bboss_setup_attachment_media_preview_template( $template ) {

	if ( ! empty( get_query_var( 'media-attachment-id' ) ) ) {
		/**
		 * Hooks to perform any action before the template load.
		 *
		 * @since BuddyBoss 2.0.4
		 */
		do_action( 'bb_setup_attachment_media_preview_template' );

		return trailingslashit( bboss()->plugin_dir ) . 'bboss-templates/bboss-nouveau/includes/media/attachment.php';
	}

	return $template;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_setup_attachment_media_preview_template' ) && ! function_exists( 'bb_setup_attachment_media_preview_template' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_setup_attachment_media_preview_template()}.
	 *
	 * @deprecated Use bboss_setup_attachment_media_preview_template() instead.
	 */
	function bb_setup_attachment_media_preview_template( $template ) {
		return bboss_setup_attachment_media_preview_template( $template );
	}
}
// @bbwt-com-end compat-layer


/**
 * Enable media preview without trailing slash.
 *
 * @since BuddyBoss 2.3.2
 *
 * @param string $redirect_url URL to render.
 *
 * @return mixed|string
 */
function bboss_media_remove_specific_trailing_slash( $redirect_url ) {
	if (
		strpos( $redirect_url, 'bb-attachment-media-preview' ) !== false ||
		strpos( $redirect_url, 'bb-media-preview' ) !== false
	) {
		$redirect_url = untrailingslashit( $redirect_url );
	}
	return $redirect_url;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_remove_specific_trailing_slash' ) && ! function_exists( 'bb_media_remove_specific_trailing_slash' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_remove_specific_trailing_slash()}.
	 *
	 * @deprecated Use bboss_media_remove_specific_trailing_slash() instead.
	 */
	function bb_media_remove_specific_trailing_slash( $redirect_url ) {
		return bboss_media_remove_specific_trailing_slash( $redirect_url );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'redirect_canonical', 'bb_media_remove_specific_trailing_slash', 9999 );

/**
 * Put photo attachment as media.
 *
 * @since BuddyBoss 2.3.60
 *
 * @param WP_Post $attachment Attachment Post object.
 *
 * @return mixed
 */
function bboss_messages_media_save( $attachment ) {
	$thread_id            = ! empty( $_POST['thread_id'] ) ? (int) sanitize_text_field( wp_unslash( $_POST['thread_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback on bb_media_upload; nonce checked in its AJAX caller bp_nouveau_ajax_media_upload().
	$group_id             = ! empty( $_POST['group_id'] ) ? (int) sanitize_text_field( wp_unslash( $_POST['group_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback on bb_media_upload; nonce checked in its AJAX caller bp_nouveau_ajax_media_upload().
	$component            = ! empty( $_POST['component'] ) ? sanitize_text_field( wp_unslash( $_POST['component'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback on bb_media_upload; nonce checked in its AJAX caller bp_nouveau_ajax_media_upload().
	$is_message_component = ( bboss_is_group_messages() || bboss_is_messages_component() || ( ! empty( $component ) && 'messages' === $component ) );

	if ( empty( $group_id ) && bboss_is_group_messages() ) {
		$group = bboss_groups_get_current_group();
		if ( ! empty( $group ) ) {
			$group_id = $group->id;
		}
	}

	if (
		$is_message_component &&
		bboss_user_has_access_upload_media( $group_id, bboss_loggedin_user_id(), 0, $thread_id, 'message' ) &&
		! empty( $attachment )
	) {

		$medias[] = array(
			'id'      => $attachment->ID,
			'name'    => $attachment->post_title,
			'privacy' => 'message',
		);

		remove_action( 'bp_media_add', 'bp_activity_media_add', 9 );
		remove_filter( 'bp_media_add_handler', 'bp_activity_create_parent_media_activity', 9 );

		$media_ids = bboss_media_add_handler( $medias, 'message' );

		if ( ! is_wp_error( $media_ids ) ) {
			// Message not actually sent.
			update_post_meta( $attachment->ID, 'bp_media_saved', 0 );

			$thread_id = 0;
			if ( ! empty( $_POST['thread_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback on bb_media_upload; nonce checked in its AJAX caller bp_nouveau_ajax_media_upload().
				$thread_id = absint( $_POST['thread_id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- hook callback on bb_media_upload; nonce checked in its AJAX caller bp_nouveau_ajax_media_upload().
			}

			// Message not actually sent.
			update_post_meta( $attachment->ID, 'thread_id', $thread_id );
		}

		add_action( 'bp_media_add', 'bp_activity_media_add', 9 );
		add_filter( 'bp_media_add_handler', 'bp_activity_create_parent_media_activity', 9 );

		return $media_ids;

	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_messages_media_save' ) && ! function_exists( 'bb_messages_media_save' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_messages_media_save()}.
	 *
	 * @deprecated Use bboss_messages_media_save() instead.
	 */
	function bb_messages_media_save( $attachment ) {
		return bboss_messages_media_save( $attachment );
	}
}
// @bbwt-com-end compat-layer


add_action( 'bb_media_upload', 'bb_messages_media_save' );

// =============================================================================
// Master section-toggle enforcement (Settings 2.0).
//
// Each Media side panel (Photos / Videos / Documents / Emoji / GIFs) has a
// section-level toggle stored as a single option (`bb_media_*_support`). When
// that master toggle is OFF, every per-component getter
// (e.g. `bp_is_messages_emoji_support_enabled()`) must return false regardless
// of the per-component option value, otherwise the frontend keeps rendering
// the feature even though the admin has switched it off.
//
// The filters below were originally registered in
// src/bboss-core/admin/settings/media/callbacks.php, but that file is required
// only when `is_admin() || wp_doing_ajax()` is true (see
// bboss-admin-settings-init.php), so on frontend page loads the filters never
// fired and the master toggles had no effect on, for example, activity
// streams, forum replies, or message threads. Hosting the filters here —
// inside the Media component's normal filters file — guarantees they load on
// every request where the Media component is active.
//
// @since BuddyBoss 3.0.0
// =============================================================================

/**
 * Force photo-related support functions to return false when the Photos
 * section toggle (bb_media_photos_support) is disabled.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param bool $enabled Current value.
 *
 * @return bool False if photos section is off, otherwise the original value.
 */
function bboss_media_photos_force_disable( $enabled ) {
	if ( ! (bool) bboss_get_option( 'bb_media_photos_support', 1 ) ) {
		return false;
	}

	return $enabled;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_photos_force_disable' ) && ! function_exists( 'bb_media_photos_force_disable' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_photos_force_disable()}.
	 *
	 * @deprecated Use bboss_media_photos_force_disable() instead.
	 */
	function bb_media_photos_force_disable( $enabled ) {
		return bboss_media_photos_force_disable( $enabled );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_is_profile_media_support_enabled', 'bb_media_photos_force_disable' );
add_filter( 'bp_is_profile_albums_support_enabled', 'bb_media_photos_force_disable' );
add_filter( 'bp_is_group_media_support_enabled', 'bb_media_photos_force_disable' );
add_filter( 'bp_is_group_albums_support_enabled', 'bb_media_photos_force_disable' );
add_filter( 'bp_is_messages_media_support_enabled', 'bb_media_photos_force_disable' );
add_filter( 'bp_is_forums_media_support_enabled', 'bb_media_photos_force_disable' );

// @bbwt-com-start addons-media
/**
 * Force video-related support functions to return false when the Videos
 * section toggle (bb_media_videos_support) is disabled, or when the video
 * component is not active (its code now ships in the BuddyBoss Add-ons plugin,
 * so the support options can stay on while the component is absent).
 *
 * @since BuddyBoss 3.0.0
 * @since BuddyBoss 3.7.0 Also returns false when the video component is inactive.
 *
 * @param bool $enabled Current value.
 *
 * @return bool False if videos are unavailable or switched off, otherwise the original value.
 */
function bboss_media_videos_force_disable( $enabled ) {
	if ( ! bboss_is_active( 'video' ) || ! (bool) bboss_get_option( 'bb_media_videos_support', 1 ) ) {
		return false;
	}

	return $enabled;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_videos_force_disable' ) && ! function_exists( 'bb_media_videos_force_disable' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_videos_force_disable()}.
	 *
	 * @deprecated Use bboss_media_videos_force_disable() instead.
	 */
	function bb_media_videos_force_disable( $enabled ) {
		return bboss_media_videos_force_disable( $enabled );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_is_profile_video_support_enabled', 'bb_media_videos_force_disable' );
add_filter( 'bp_is_group_video_support_enabled', 'bb_media_videos_force_disable' );
add_filter( 'bp_is_messages_video_support_enabled', 'bb_media_videos_force_disable' );
add_filter( 'bp_is_forums_video_support_enabled', 'bb_media_videos_force_disable' );

/**
 * Force document-related support functions to return false when the Documents
 * section toggle (bb_media_documents_support) is disabled, or when the document
 * component is not active (its code now ships in the BuddyBoss Add-ons plugin,
 * so the support options can stay on while the component is absent).
 *
 * @since BuddyBoss 3.0.0
 * @since BuddyBoss 3.7.0 Also returns false when the document component is inactive.
 *
 * @param bool $enabled Current value.
 *
 * @return bool False if documents are unavailable or switched off, otherwise the original value.
 */
function bboss_media_documents_force_disable( $enabled ) {
	if ( ! bboss_is_active( 'document' ) || ! (bool) bboss_get_option( 'bb_media_documents_support', 1 ) ) {
		return false;
	}

	return $enabled;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_documents_force_disable' ) && ! function_exists( 'bb_media_documents_force_disable' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_documents_force_disable()}.
	 *
	 * @deprecated Use bboss_media_documents_force_disable() instead.
	 */
	function bb_media_documents_force_disable( $enabled ) {
		return bboss_media_documents_force_disable( $enabled );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_is_profile_document_support_enabled', 'bb_media_documents_force_disable' );
add_filter( 'bp_is_group_document_support_enabled', 'bb_media_documents_force_disable' );
add_filter( 'bp_is_messages_document_support_enabled', 'bb_media_documents_force_disable' );
add_filter( 'bp_is_forums_document_support_enabled', 'bb_media_documents_force_disable' );
// @bbwt-com-end addons-media

/**
 * Force emoji-related support functions to return false when the Emoji
 * section toggle (bb_media_emoji_support) is disabled.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param bool $enabled Current value.
 *
 * @return bool False if emoji section is off, otherwise the original value.
 */
function bboss_media_emoji_force_disable( $enabled ) {
	if ( ! (bool) bboss_get_option( 'bb_media_emoji_support', 1 ) ) {
		return false;
	}

	return $enabled;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_emoji_force_disable' ) && ! function_exists( 'bb_media_emoji_force_disable' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_emoji_force_disable()}.
	 *
	 * @deprecated Use bboss_media_emoji_force_disable() instead.
	 */
	function bb_media_emoji_force_disable( $enabled ) {
		return bboss_media_emoji_force_disable( $enabled );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_is_profiles_emoji_support_enabled', 'bb_media_emoji_force_disable' );
add_filter( 'bp_is_groups_emoji_support_enabled', 'bb_media_emoji_force_disable' );
add_filter( 'bp_is_messages_emoji_support_enabled', 'bb_media_emoji_force_disable' );
add_filter( 'bp_is_forums_emoji_support_enabled', 'bb_media_emoji_force_disable' );

// @bbwt-com-start addons-media
/**
 * Force GIF-related support functions to return false when the Animated GIFs
 * section toggle (bb_media_gif_support) is disabled, or when no GIPHY
 * provider is loaded at all.
 *
 * @since BuddyBoss 3.0.0
 * @since BuddyBoss 3.7.0 Also disabled when {@see bboss_giphy_provider_available()}
 *                              is false — the GIF save/render backend is being
 *                              extracted to the BuddyBoss Addons plugin, and the
 *                              UI must never render against a missing backend.
 *
 * @param bool $enabled Current value.
 *
 * @return bool False if GIFs section is off or no provider is loaded, otherwise the original value.
 */
function bboss_media_gifs_force_disable( $enabled ) {
	if ( ! bboss_giphy_provider_available() || ! (bool) bboss_get_option( 'bb_media_gif_support', 1 ) ) {
		return false;
	}

	return $enabled;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_gifs_force_disable' ) && ! function_exists( 'bb_media_gifs_force_disable' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_gifs_force_disable()}.
	 *
	 * @deprecated Use bboss_media_gifs_force_disable() instead.
	 */
	function bb_media_gifs_force_disable( $enabled ) {
		return bboss_media_gifs_force_disable( $enabled );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_is_profiles_gif_support_enabled', 'bb_media_gifs_force_disable' );
add_filter( 'bp_is_groups_gif_support_enabled', 'bb_media_gifs_force_disable' );
add_filter( 'bp_is_messages_gif_support_enabled', 'bb_media_gifs_force_disable' );
add_filter( 'bp_is_forums_gif_support_enabled', 'bb_media_gifs_force_disable' );

/**
 * Turn the GIF picker off in the front-end scripts when the GIPHY library is not available.
 *
 * The scripts hide the picker when these flags are false and the key is empty.
 * Saved GIFs, the REST API and the settings are not affected.
 *
 * @since BuddyBoss 3.7.0
 *
 * @param array $params Strings and settings passed to the BuddyBoss scripts.
 *
 * @return array
 */
function bboss_media_hide_gif_picker_without_library( $params ) {
	if ( ! isset( $params['media']['gif'] ) || ! is_array( $params['media']['gif'] ) || bboss_media_gif_picker_available() ) {
		return $params;
	}

	foreach ( array( 'profile', 'groups', 'messages', 'forums' ) as $context ) {
		$params['media']['gif'][ $context ] = false;
	}
	$params['media']['gif_api_key'] = '';

	return $params;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_hide_gif_picker_without_library' ) && ! function_exists( 'bb_media_hide_gif_picker_without_library' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_hide_gif_picker_without_library()}.
	 *
	 * @deprecated Use bboss_media_hide_gif_picker_without_library() instead.
	 */
	function bb_media_hide_gif_picker_without_library( $params ) {
		return bboss_media_hide_gif_picker_without_library( $params );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_core_get_js_strings', 'bb_media_hide_gif_picker_without_library', 30 );
// @bbwt-com-end addons-media
