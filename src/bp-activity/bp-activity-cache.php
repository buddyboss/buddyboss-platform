<?php
/**
 * Functions related to the BuddyBoss Activity component and the WP Cache.
 *
 * @package BuddyBoss\Activity
 * @since BuddyPress 1.6.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Slurp up activitymeta for a specified set of activity items.
 *
 * It grabs all activitymeta associated with all of the activity items passed
 * in $activity_ids and adds it to the WP cache. This improves efficiency when
 * using querying activitymeta inline.
 *
 * @since BuddyPress 1.6.0
 *
 * @param int|string|array|bool $activity_ids Accepts a single activity ID, or a comma-
 *                                            separated list or array of activity ids.
 */
function bp_activity_update_meta_cache( $activity_ids = false ) {
	$bp = buddypress();

	$cache_args = array(
		'object_ids'       => $activity_ids,
		'object_type'      => $bp->activity->id,
		'object_column'    => 'activity_id',
		'cache_group'      => 'activity_meta',
		'meta_table'       => $bp->activity->table_name_meta,
		'cache_key_prefix' => 'bp_activity_meta',
	);

	bp_update_meta_cache( $cache_args );
}

/**
 * Clear a cached activity item when that item is updated.
 *
 * @since BuddyPress 2.0.0
 *
 * @param BP_Activity_Activity $activity Activity object.
 */
function bp_activity_clear_cache_for_activity( $activity ) {
	wp_cache_delete( $activity->id, 'bp_activity' );
	wp_cache_delete( 'bp_activity_sitewide_front', 'bp' );
	wp_cache_delete( 'bb_activity_hierarchy_' . $activity->id, 'bp_activity' );     // Used in bb_get_activity_hierarchy().
	wp_cache_delete( 'bp_media_activity_id_' . $activity->id, 'bp_media' );         // Used in get_activity_media_id().
	wp_cache_delete( 'bp_media_attachment_id_' . $activity->id, 'bp_media' );       // Used in get_activity_attachment_id().
	wp_cache_delete( 'bp_document_activity_id_' . $activity->id, 'bp_document' );   // Used in get_activity_document_id().
	wp_cache_delete( 'bp_document_attachment_id_' . $activity->id, 'bp_document' ); // Used in get_activity_attachment_id().
	wp_cache_delete( 'bp_video_activity_id_' . $activity->id, 'bp_video' );         // Used in get_activity_video_id().
	wp_cache_delete( 'bp_video_attachment_id_' . $activity->id, 'bp_video' );       // Used in get_activity_attachment_id().
	wp_cache_delete( $activity->id, 'activity_edit_data' );
	if ( 'activity_comment' === $activity->type ) {
		wp_cache_delete( 'comment_' . $activity->id, 'activity_edit_data' );
		// Clear comment chain cache. Used in bb_get_activity_comment_chain_info().
		wp_cache_delete( 'bb_comment_chain_' . $activity->id . '_' . $activity->item_id, 'bp_activity_comments' );
	}
	wp_cache_delete( 'bb_get_activity_status_' . $activity->id, 'bp_activity' );

	if ( ! empty( $activity->secondary_item_id ) ) {
		wp_cache_delete( 'bp_get_child_comments_' . $activity->secondary_item_id, 'bp_activity_comments' ); // Used in BP_Activity_Activity::get_child_comments().
	}
}
add_action( 'bp_activity_after_save', 'bp_activity_clear_cache_for_activity' );

/**
 * Clear cached data for deleted activity items.
 *
 * @since BuddyPress 2.0.0
 *
 * @param array $deleted_ids IDs of deleted activity items.
 */
function bp_activity_clear_cache_for_deleted_activity( $deleted_ids ) {
	foreach ( (array) $deleted_ids as $deleted_id ) {
		wp_cache_delete( $deleted_id, 'bp_activity' );
		wp_cache_delete( 'bb_activity_hierarchy_' . $deleted_id, 'bp_activity' );     // Used in bb_get_activity_hierarchy().
		wp_cache_delete( 'bp_media_activity_id_' . $deleted_id, 'bp_media' );         // Used in get_activity_media_id().
		wp_cache_delete( 'bp_media_attachment_id_' . $deleted_id, 'bp_media' );       // Used in get_activity_attachment_id().
		wp_cache_delete( 'bp_document_activity_id_' . $deleted_id, 'bp_document' );   // Used in get_activity_document_id().
		wp_cache_delete( 'bp_document_attachment_id_' . $deleted_id, 'bp_document' ); // Used in get_activity_attachment_id().
		wp_cache_delete( 'bp_video_activity_id_' . $deleted_id, 'bp_video' );         // Used in get_activity_video_id().
		wp_cache_delete( 'bp_video_attachment_id_' . $deleted_id, 'bp_video' );       // Used in get_activity_attachment_id().
		wp_cache_delete( $deleted_id, 'activity_edit_data' );
		wp_cache_delete( 'comment_' . $deleted_id, 'activity_edit_data' );
		wp_cache_delete( 'bb_get_activity_status_' . $deleted_id, 'bp_activity' );
	}
}
add_action( 'bp_activity_deleted_activities', 'bp_activity_clear_cache_for_deleted_activity' );

/**
 * Clear cached data for deleted activity items.
 *
 * @since BuddyBoss 1.9.0
 *
 * @param array $activities Array of activities.
 */
function bb_activity_clear_cache_after_deleted_activity( $activities ) {
	if ( ! empty( $activities ) ) {
		foreach ( (array) $activities as $activity ) {
			wp_cache_delete( $activity->id, 'bp_activity' );
			wp_cache_delete( 'bb_activity_hierarchy_' . $activity->id, 'bp_activity' );     // Used in bb_get_activity_hierarchy().
			wp_cache_delete( 'bp_media_activity_id_' . $activity->id, 'bp_media' );         // Used in get_activity_media_id().
			wp_cache_delete( 'bp_media_attachment_id_' . $activity->id, 'bp_media' );       // Used in get_activity_attachment_id().
			wp_cache_delete( 'bp_document_activity_id_' . $activity->id, 'bp_document' );   // Used in get_activity_document_id().
			wp_cache_delete( 'bp_document_attachment_id_' . $activity->id, 'bp_document' ); // Used in get_activity_attachment_id().
			wp_cache_delete( 'bp_video_activity_id_' . $activity->id, 'bp_video' );         // Used in get_activity_video_id().
			wp_cache_delete( 'bp_video_attachment_id_' . $activity->id, 'bp_video' );       // Used in get_activity_attachment_id().
			wp_cache_delete( $activity->id, 'activity_edit_data' );
			if ( 'activity_comment' === $activity->type ) {
				wp_cache_delete( 'comment_' . $activity->id, 'activity_edit_data' );
				// Clear comment chain cache. Used in bb_get_activity_comment_chain_info().
				wp_cache_delete( 'bb_comment_chain_' . $activity->id . '_' . $activity->item_id, 'bp_activity_comments' );
			}
			wp_cache_delete( 'bb_get_activity_status_' . $activity->id, 'bp_activity' );
			if ( ! empty( $activity->secondary_item_id ) ) {
				wp_cache_delete( 'bp_get_child_comments_' . $activity->secondary_item_id, 'bp_activity_comments' ); // Used in BP_Activity_Activity::get_child_comments().
				wp_cache_delete( $activity->secondary_item_id, 'bp_activity' );
			}
		}
	}
}
add_action( 'bp_activity_after_delete', 'bb_activity_clear_cache_after_deleted_activity', 10, 1 );

/**
 * Clear the comment trees of a thread when one of its comments is saved or deleted.
 *
 * The comment tree of a thread is cached under the root activity, and the replies of a
 * comment under the comment (see BP_Activity_Activity::get_activity_comments()). A tree
 * cached under a comment is only served while the root activity's entry is unchanged, so
 * clearing the root activity's entry retires every tree of the thread. Most comment writes
 * already clear it; this also covers a comment saved or deleted directly, and the thread a
 * comment was moved out of.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param BP_Activity_Activity|array $activities Saved activity, or deleted activities.
 */
function bb_activity_clear_comment_trees_of_thread( $activities ) {
	if ( empty( $activities ) ) {
		return;
	}

	if ( is_object( $activities ) ) {
		$activities = array( $activities );
	}

	foreach ( (array) $activities as $activity ) {
		if ( ! is_object( $activity ) || ! isset( $activity->type ) || 'activity_comment' !== $activity->type ) {
			continue;
		}

		if ( ! empty( $activity->item_id ) ) {
			wp_cache_delete( (int) $activity->item_id, 'bp_activity_comments' );
		}

		// The thread the comment was in before this save.
		if ( ! empty( $activity->bb_previous_item_id ) && (int) $activity->bb_previous_item_id !== (int) $activity->item_id ) {
			wp_cache_delete( (int) $activity->bb_previous_item_id, 'bp_activity_comments' );
		}
		unset( $activity->bb_previous_item_id );
	}

	BP_Activity_Activity::bb_reset_viewer_children_counts();
}
add_action( 'bp_activity_after_save', 'bb_activity_clear_comment_trees_of_thread' );
add_action( 'bp_activity_after_delete', 'bb_activity_clear_comment_trees_of_thread' );

/**
 * Remember the thread of a comment before it is saved, so the thread it leaves is cleared too.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param BP_Activity_Activity $activity Activity about to be saved.
 */
function bb_activity_remember_comment_thread_before_save( $activity ) {
	global $wpdb;

	if ( empty( $activity->id ) || ! isset( $activity->type ) || 'activity_comment' !== $activity->type ) {
		return;
	}

	$bp = buddypress();

	$activity->bb_previous_item_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT item_id FROM {$bp->activity->table_name} WHERE id = %d", $activity->id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
}
add_action( 'bp_activity_before_save', 'bb_activity_remember_comment_thread_before_save' );

/**
 * Reset cache incrementor for the Activity component.
 *
 * Called whenever an activity item is created, updated, or deleted, this
 * function effectively invalidates all cached results of activity queries.
 *
 * @since BuddyPress 2.7.0
 *
 * @return bool True on success, false on failure.
 */
function bp_activity_reset_cache_incrementor() {
	$without_last_activity = bp_core_reset_incrementor( 'bp_activity' );
	$with_last_activity    = bp_core_reset_incrementor( 'bp_activity_with_last_activity' );
	return $without_last_activity && $with_last_activity;
}
add_action( 'bp_activity_delete', 'bp_activity_reset_cache_incrementor' );
add_action( 'bp_activity_add', 'bp_activity_reset_cache_incrementor' );
add_action( 'added_activity_meta', 'bp_activity_reset_cache_incrementor' );
add_action( 'updated_activity_meta', 'bp_activity_reset_cache_incrementor' );
add_action( 'deleted_activity_meta', 'bp_activity_reset_cache_incrementor' );
add_action( 'bp_activity_mark_as_spam', 'bp_activity_reset_cache_incrementor' );
add_action( 'bp_activity_mark_as_ham', 'bp_activity_reset_cache_incrementor' );

/**
 * Clear cached data for deleted users.
 *
 * @since BuddyBoss 1.1.7
 *
 * @param int $user_id ID of the user.
 */
function bp_activity_follow_clear_user_object_cache( $user_id ) {
	wp_cache_delete( 'bp_total_follower_for_user_' . $user_id, 'bp' );
	wp_cache_delete( 'bp_total_following_for_user_' . $user_id, 'bp' );
}
add_action( 'bp_remove_follow_data', 'bp_activity_follow_clear_user_object_cache' );

/**
 * Clear cached data for deleted users and reset incrementor.
 *
 * @since BuddyBoss 1.1.7
 *
 * @param object $follow Follow object.
 */
function bp_activity_follow_reset_cache_incrementor( $follow ) {

	if ( ! empty( $follow->leader_id ) ) {
		wp_cache_delete( 'bp_total_follower_for_user_' . $follow->leader_id, 'bp' );
		wp_cache_delete( 'bp_total_following_for_user_' . $follow->leader_id, 'bp' );
	}

	if ( ! empty( $follow->follower_id ) ) {
		wp_cache_delete( 'bp_total_follower_for_user_' . $follow->follower_id, 'bp' );
		wp_cache_delete( 'bp_total_following_for_user_' . $follow->follower_id, 'bp' );
	}

	return bp_core_reset_incrementor( 'bp_activity_follow' );
}
add_action( 'bp_start_following', 'bp_activity_follow_reset_cache_incrementor' );
add_action( 'bp_stop_following', 'bp_activity_follow_reset_cache_incrementor' );

/**
 * Clear cached data for follow object.
 *
 * @since BuddyBoss 1.1.7
 *
 * @param object $follow Follow object.
 */
function bp_activity_follow_delete_object_cache( $follow ) {
	if ( ! empty( $follow->id ) ) {
		wp_cache_delete( $follow->id, 'bp_activity_follow' );
		bp_core_delete_incremented_cache( $follow->leader_id . '_' . $follow->follower_id, 'bp_activity_follow' );
	}
}
add_action( 'bp_stop_following', 'bp_activity_follow_delete_object_cache' );

/**
 * Clear cached data for follow object when user is deleted.
 *
 * @since BuddyBoss 1.1.7
 *
 * @param int        $user_id ID of user.
 * @param array|bool $ids     array of follow ids or false.
 */
function bp_activity_follow_delete_follow_ids_object_cache( $user_id, $ids ) {
	if ( ! empty( $ids ) ) {
		foreach ( $ids as $id ) {
			if ( is_object( $id ) && isset( $id->id ) ) {
				wp_cache_delete( $id->id, 'bp_activity_follow' );
			} else {
				wp_cache_delete( $id, 'bp_activity_follow' );
			}
		}
	}
}
add_action( 'bp_remove_follow_data', 'bp_activity_follow_delete_follow_ids_object_cache', 10, 2 );

/**
 * Clear cached data for activity meta data.
 *
 * @since BuddyBoss 2.5.50
 *
 * @param int $activity_id ID of activity.
 */
function bb_activity_clear_metadata( $meta_ids, $activity_id ) {
	wp_cache_delete( $activity_id, 'activity_meta' );
}
add_action( 'deleted_activity_meta', 'bb_activity_clear_metadata', 10, 2 );
add_action( 'updated_activity_meta', 'bb_activity_clear_metadata', 10, 2 );
add_action( 'added_activity_meta', 'bb_activity_clear_metadata', 10, 2 );

/**
 * Clear cached data for activity comment counts.
 *
 * @since BuddyBoss 2.5.80
 *
 * @param array $activities Array of activities.
 */
function bb_activity_comment_reset_count( $activities ) {
	if ( ! empty( $activities ) ) {

		if ( ! is_array( $activities ) && $activities instanceof BP_Activity_Activity ) {
			$activities = array( $activities );
		}

		foreach ( $activities as $activity ) {
			// Clear the comment count cache based on its own id and parent activity ID.
			wp_cache_delete( 'bp_activity_comment_count_' . $activity->id, 'bp_activity_comments' );
			if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
				BuddyBoss\Performance\Cache::instance()->purge_by_group( 'bp-activity_' . $activity->id );
				BuddyBoss\Performance\Cache::instance()->purge_by_group( 'bbapp-deeplinking_' . untrailingslashit( bp_activity_get_permalink( $activity->id ) ) );
			}

			// Also clear cache for all top level item.
			$comments = bb_get_activity_hierarchy( $activity->secondary_item_id );
			if ( ! empty( $comments ) ) {
				$descendants = wp_list_pluck( $comments, 'id' );
				if ( ! empty( $descendants ) ) {
					foreach ( $descendants as $activity_id ) {
						wp_cache_delete( 'bp_activity_comment_count_' . $activity_id, 'bp_activity_comments' );

						if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
							BuddyBoss\Performance\Cache::instance()->purge_by_group( 'bp-activity_' . $activity_id );
							BuddyBoss\Performance\Cache::instance()->purge_by_group( 'bbapp-deeplinking_' . untrailingslashit( bp_activity_get_permalink( $activity_id ) ) );
						}
					}
				}
			}
		}
	}
}

add_action( 'bp_activity_after_delete', 'bb_activity_comment_reset_count' );
add_action( 'bp_activity_mark_as_spam', 'bb_activity_comment_reset_count' );
add_action( 'bp_activity_mark_as_ham', 'bb_activity_comment_reset_count' );

/**
 * Reset cache incrementor for the activity when privacy is changed.
 *
 * @since BuddyBoss 2.8.20
 *
 * @param BP_Activity_Activity $activity Activity object.
 */
function bb_activity_reset_cache_incrementor_on_privacy_change( $activity ) {
	// Check if the request is an ajax request and the action is activity_update_privacy.
	if (
		! wp_doing_ajax() ||
		empty( $_POST['action'] ) ||
		'activity_update_privacy' !== $_POST['action'] ||
		empty( $activity->id )
	) {
		return;
	}

	bp_activity_reset_cache_incrementor();
}
add_action( 'bp_activity_after_save', 'bb_activity_reset_cache_incrementor_on_privacy_change' );
