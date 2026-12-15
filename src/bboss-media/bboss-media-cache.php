<?php
/**
 * Functions related to the BuddyBoss Media component and the WP Cache.
 *
 * @package BuddyBoss\Media
 * @since BuddyBoss 1.1.5
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Clear a cached media item when that item is updated.
 *
 * @since BuddyBoss 1.1.5
 *
 * @param BBoss_Media $media Media object.
 */
function bboss_media_clear_cache_for_media( $media ) {
	wp_cache_delete( $media->id, 'bp_media' );
	// @bbwt-com-start addons-media
	// Photos and videos share one table, so the same row is also cached as a video.
	wp_cache_delete( $media->id, 'bp_video' );
	// @bbwt-com-end addons-media
	wp_cache_delete( 'bp_attachment_media_id_' . $media->attachment_id, 'bp_media' );
	wp_cache_delete( 'bb_media_activity_' . $media->id, 'bp_media' ); // Used in bb_moderation_get_media_record_by_id().

	if ( ! empty( $media->activity_id ) ) {
		wp_cache_delete( 'get_activity_media_id_' . $media->activity_id, 'bp_media' );
		wp_cache_delete( 'get_activity_attachment_id_' . $media->activity_id, 'bp_media' );
	}

	if ( ! empty( $media->group_id ) ) {
		wp_cache_delete( 'total_group_media_count_' . $media->group_id, 'bp_media' );
	}

	if ( ! empty( $media->user_id ) ) {
		wp_cache_delete( 'bp_total_media_count_' . $media->user_id, 'bp_media' );
	}

	if ( ! empty( $media->album_id ) ) {
		wp_cache_delete( $media->album_id, 'bp_media_album' );
	}

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_clear_cache_for_media' ) && ! function_exists( 'bp_media_clear_cache_for_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_clear_cache_for_media()}.
	 *
	 * @deprecated Use bboss_media_clear_cache_for_media() instead.
	 */
	function bp_media_clear_cache_for_media( $media ) {
		return bboss_media_clear_cache_for_media( $media );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_media_after_save', 'bp_media_clear_cache_for_media' );

/**
 * Clear cached data for deleted media items.
 *
 * @since BuddyBoss 1.1.5
 *
 * @param array $deleted_ids IDs of deleted media items.
 */
function bboss_media_clear_cache_for_deleted_media( $deleted_ids ) {
	foreach ( (array) $deleted_ids as $deleted_id ) {
		wp_cache_delete( $deleted_id, 'bp_media' );
		// @bbwt-com-start addons-media
		wp_cache_delete( $deleted_id, 'bp_video' );
		// @bbwt-com-end addons-media
		wp_cache_delete( 'bb_media_activity_' . $deleted_id, 'bp_media' ); // Used in bb_moderation_get_media_record_by_id().
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_clear_cache_for_deleted_media' ) && ! function_exists( 'bp_media_clear_cache_for_deleted_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_clear_cache_for_deleted_media()}.
	 *
	 * @deprecated Use bboss_media_clear_cache_for_deleted_media() instead.
	 */
	function bp_media_clear_cache_for_deleted_media( $deleted_ids ) {
		return bboss_media_clear_cache_for_deleted_media( $deleted_ids );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_media_deleted_medias', 'bp_media_clear_cache_for_deleted_media' );

/**
 * Reset cache incrementor for the Media component.
 *
 * Called whenever an media item is created, updated, or deleted, this
 * function effectively invalidates all cached results of media queries.
 *
 * @since BuddyBoss 1.1.5
 * @since BuddyBoss 3.8.3 Also resets the `bp_video` incrementor,
 *              because photos and videos share the same table so media-level
 *              changes can affect video queries. Now also hooked to
 *              `bp_media_after_save` so updates (e.g. moving media between
 *              albums) invalidate media query caches without a global cache flush.
 *
 * @return bool True on success, false on failure.
 */
function bboss_media_reset_cache_incrementor() {
	// Videos are stored in the media table, so media-level
	// changes can affect video queries.
	bboss_core_reset_incrementor( 'bp_video' );
	return bboss_core_reset_incrementor( 'bp_media' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_reset_cache_incrementor' ) && ! function_exists( 'bp_media_reset_cache_incrementor' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_reset_cache_incrementor()}.
	 *
	 * @deprecated Use bboss_media_reset_cache_incrementor() instead.
	 */
	function bp_media_reset_cache_incrementor() {
		return bboss_media_reset_cache_incrementor();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_media_delete', 'bp_media_reset_cache_incrementor' );
add_action( 'bp_media_add', 'bp_media_reset_cache_incrementor' );
// @bbwt-com-start addons-media
add_action( 'bp_video_add', 'bp_media_reset_cache_incrementor' );
// @bbwt-com-end addons-media
add_action( 'bp_media_after_save', 'bp_media_reset_cache_incrementor' );

/**
 * Clear a user's cached media count.
 *
 * @since BuddyBoss 1.1.5
 *
 * @param object $media Media object item.
 */
function bboss_media_clear_media_user_object_cache( $media ) {
	$user_id       = ! empty( $media->user_id ) ? $media->user_id : false;
	$attachment_id = ! empty( $media->attachment_id ) ? $media->attachment_id : false;
	$activity_id   = ! empty( $media->activity_id ) ? $media->activity_id : false;

	if ( $user_id ) {
		wp_cache_delete( 'bp_total_media_for_user_' . $user_id, 'bp' );
		wp_cache_delete( 'bp_total_group_media_for_user_' . $user_id, 'bp' );
		wp_cache_delete( 'bp_total_media_count_' . $user_id, 'bp_media' );
		wp_cache_delete( 'total_user_group_media_count_' . $user_id, 'bp_media' );
	}
	if ( $attachment_id ) {
		wp_cache_delete( 'bp_attachment_media_id_' . $attachment_id, 'bp_media' );
	}
	if ( $activity_id ) {
		wp_cache_delete( 'get_activity_media_id_' . $activity_id, 'bp_media' );
		wp_cache_delete( 'get_activity_attachment_id_' . $activity_id, 'bp_media' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_clear_media_user_object_cache' ) && ! function_exists( 'bp_media_clear_media_user_object_cache' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_clear_media_user_object_cache()}.
	 *
	 * @deprecated Use bboss_media_clear_media_user_object_cache() instead.
	 */
	function bp_media_clear_media_user_object_cache( $media ) {
		return bboss_media_clear_media_user_object_cache( $media );
	}
}
// @bbwt-com-end compat-layer


add_action( 'bp_media_add', 'bp_media_clear_media_user_object_cache', 10 );

/**
 * Clear a user's cached media count when delete.
 *
 * @since BuddyBoss 1.2.0
 *
 * @param array $medias DB results of media items.
 */
function bboss_media_clear_media_user_object_cache_on_delete( $medias ) {
	if ( ! empty( $medias ) ) {
		foreach ( (array) $medias as $deleted_media ) {
			$user_id       = ! empty( $deleted_media->user_id ) ? $deleted_media->user_id : false;
			$attachment_id = ! empty( $deleted_media->attachment_id ) ? $deleted_media->attachment_id : false;
			$group_id      = ! empty( $deleted_media->group_id ) ? $deleted_media->group_id : false;
			$activity_id   = ! empty( $deleted_media->activity_id ) ? $deleted_media->activity_id : false;

			wp_cache_delete( 'bb_media_activity_' . $deleted_media->id, 'bp_media' ); // Used in bb_moderation_get_media_record_by_id().

			if ( $user_id ) {
				wp_cache_delete( 'bp_total_media_for_user_' . $user_id, 'bp' );
				wp_cache_delete( 'bp_total_group_media_for_user_' . $user_id, 'bp' );
				wp_cache_delete( 'bp_total_media_count_' . $user_id, 'bp_media' );
				wp_cache_delete( 'total_user_group_media_count_' . $user_id, 'bp_media' );
			}
			if ( $attachment_id ) {
				wp_cache_delete( 'bp_attachment_media_id_' . $attachment_id, 'bp_media' );
			}

			if ( $group_id ) {
				wp_cache_delete( 'total_group_media_count_' . $group_id, 'bp_media' );
			}

			if ( $activity_id ) {
				wp_cache_delete( 'get_activity_media_id_' . $activity_id, 'bp_media' );
				wp_cache_delete( 'get_activity_attachment_id_' . $activity_id, 'bp_media' );
				wp_cache_delete( 'bp_media_activity_id_' . $activity_id, 'bp_media' );
				wp_cache_delete( 'bp_media_attachment_id_' . $activity_id, 'bp_media' );
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_clear_media_user_object_cache_on_delete' ) && ! function_exists( 'bp_media_clear_media_user_object_cache_on_delete' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_clear_media_user_object_cache_on_delete()}.
	 *
	 * @deprecated Use bboss_media_clear_media_user_object_cache_on_delete() instead.
	 */
	function bp_media_clear_media_user_object_cache_on_delete( $medias ) {
		return bboss_media_clear_media_user_object_cache_on_delete( $medias );
	}
}
// @bbwt-com-end compat-layer


add_action( 'bp_media_before_delete', 'bp_media_clear_media_user_object_cache_on_delete', 10 );

/**
 * Clear a user's cached media count.
 *
 * @since BuddyBoss 1.2.0
 *
 * @param int $user_id ID of the user deleted.
 */
function bboss_media_remove_all_user_object_cache_data( $user_id ) {
	wp_cache_delete( 'bp_total_media_for_user_' . $user_id, 'bp' );
	wp_cache_delete( 'bp_total_group_media_for_user_' . $user_id, 'bp' );
	wp_cache_delete( 'bp_total_media_count_' . $user_id, 'bp_media' );
	wp_cache_delete( 'total_user_group_media_count_' . $user_id, 'bp_media' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_remove_all_user_object_cache_data' ) && ! function_exists( 'bp_media_remove_all_user_object_cache_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_remove_all_user_object_cache_data()}.
	 *
	 * @deprecated Use bboss_media_remove_all_user_object_cache_data() instead.
	 */
	function bp_media_remove_all_user_object_cache_data( $user_id ) {
		return bboss_media_remove_all_user_object_cache_data( $user_id );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_media_remove_all_user_data', 'bp_media_remove_all_user_object_cache_data' );

/**
 * Clear a group's cached media count.
 *
 * @since BuddyBoss 1.1.5
 *
 * @param object $media Media object item.
 */
function bboss_media_clear_media_group_object_cache( $media ) {
	$group_id = ! empty( $media->group_id ) ? $media->group_id : false;

	if ( $group_id ) {
		wp_cache_delete( 'bp_total_media_for_group_' . $group_id, 'bp' );
		wp_cache_delete( 'total_group_media_count_' . $group_id, 'bp_media' );
		wp_cache_delete( 'total_group_media_count_' . $group_id, 'bp_media' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_clear_media_group_object_cache' ) && ! function_exists( 'bp_media_clear_media_group_object_cache' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_clear_media_group_object_cache()}.
	 *
	 * @deprecated Use bboss_media_clear_media_group_object_cache() instead.
	 */
	function bp_media_clear_media_group_object_cache( $media ) {
		return bboss_media_clear_media_group_object_cache( $media );
	}
}
// @bbwt-com-end compat-layer


add_action( 'bp_media_add', 'bp_media_clear_media_group_object_cache', 10 );

/**
 * Clear a group's cached media count when delete.
 *
 * @since BuddyBoss 1.2.0
 * @since BuddyBoss 3.8.3 Fixed iteration over the deleted media rows
 *              so the group media count cache is actually cleared for every
 *              affected group.
 *
 * @param array $medias DB results of media items.
 */
function bboss_media_clear_media_group_object_cache_on_delete( $medias ) {
	if ( ! empty( $medias ) ) {
		foreach ( (array) $medias as $deleted_media ) {
			$group_id = ! empty( $deleted_media->group_id ) ? $deleted_media->group_id : false;

			if ( $group_id ) {
				wp_cache_delete( 'bp_total_media_for_group_' . $group_id, 'bp' );
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_clear_media_group_object_cache_on_delete' ) && ! function_exists( 'bp_media_clear_media_group_object_cache_on_delete' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_clear_media_group_object_cache_on_delete()}.
	 *
	 * @deprecated Use bboss_media_clear_media_group_object_cache_on_delete() instead.
	 */
	function bp_media_clear_media_group_object_cache_on_delete( $medias ) {
		return bboss_media_clear_media_group_object_cache_on_delete( $medias );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_media_before_delete', 'bp_media_clear_media_group_object_cache_on_delete', 10 );

// @bbwt-com-start addons-media
/**
 * Clear the video caches for video rows deleted through the media path.
 *
 * Deleting an album or a selection of items calls bboss_media_delete(), which
 * also removes video rows from the shared table. Only bp_media_before_delete
 * fires for them, so the video user and group counts are cleared here.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param array $medias DB results of media items.
 */
function bboss_media_clear_video_object_cache_on_delete( $medias ) {
	$videos = array();
	foreach ( (array) $medias as $deleted_media ) {
		if ( ! empty( $deleted_media->type ) && 'video' === $deleted_media->type ) {
			$videos[] = $deleted_media;
		}
	}

	if ( empty( $videos ) ) {
		return;
	}

	if ( function_exists( 'bp_video_clear_video_user_object_cache_on_delete' ) ) {
		bp_video_clear_video_user_object_cache_on_delete( $videos );
	}

	if ( function_exists( 'bp_video_clear_video_group_object_cache_on_delete' ) ) {
		bp_video_clear_video_group_object_cache_on_delete( $videos );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_clear_video_object_cache_on_delete' ) && ! function_exists( 'bb_media_clear_video_object_cache_on_delete' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_clear_video_object_cache_on_delete()}.
	 *
	 * @deprecated Use bboss_media_clear_video_object_cache_on_delete() instead.
	 */
	function bb_media_clear_video_object_cache_on_delete( $medias ) {
		return bboss_media_clear_video_object_cache_on_delete( $medias );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_media_before_delete', 'bb_media_clear_video_object_cache_on_delete', 10 );
// @bbwt-com-end addons-media

/**
 * Clear a cached album item when that item is updated.
 *
 * @since BuddyBoss 1.1.5
 * @since BuddyBoss 3.8.3 Also clears the video album copy of the row.
 *
 * @param BBoss_Media_Album $album Album object.
 */
function bboss_media_clear_cache_for_album( $album ) {
	wp_cache_delete( $album->id, 'bp_media_album' );

	// @bbwt-com-start addons-media
	// Photo and video albums share one table, so the same row is also cached as a video album.
	wp_cache_delete( $album->id, 'bp_video_album' );
	// @bbwt-com-end addons-media
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_clear_cache_for_album' ) && ! function_exists( 'bp_media_clear_cache_for_album' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_clear_cache_for_album()}.
	 *
	 * @deprecated Use bboss_media_clear_cache_for_album() instead.
	 */
	function bp_media_clear_cache_for_album( $album ) {
		return bboss_media_clear_cache_for_album( $album );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_media_album_after_save', 'bp_media_clear_cache_for_album' );

/**
 * Clear cached data for deleted album items.
 *
 * @since BuddyBoss 1.1.5
 * @since BuddyBoss 3.8.3 Also clears the video album copy of each row.
 *
 * @param array $deleted_ids IDs of deleted album items.
 */
function bboss_media_clear_cache_for_deleted_album( $deleted_ids ) {
	foreach ( (array) $deleted_ids as $deleted_id ) {
		wp_cache_delete( $deleted_id, 'bp_media_album' );
		// @bbwt-com-start addons-media
		wp_cache_delete( $deleted_id, 'bp_video_album' );
		// @bbwt-com-end addons-media
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_clear_cache_for_deleted_album' ) && ! function_exists( 'bp_media_clear_cache_for_deleted_album' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_clear_cache_for_deleted_album()}.
	 *
	 * @deprecated Use bboss_media_clear_cache_for_deleted_album() instead.
	 */
	function bp_media_clear_cache_for_deleted_album( $deleted_ids ) {
		return bboss_media_clear_cache_for_deleted_album( $deleted_ids );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_albums_deleted_albums', 'bp_media_clear_cache_for_deleted_album' );

/**
 * Reset cache incrementor for the Album.
 *
 * Called whenever an album item is created, updated, or deleted, this
 * function effectively invalidates all cached results of album queries.
 *
 * @since BuddyBoss 1.1.5
 * @since BuddyBoss 3.8.3 Also resets the `bp_video_album` incrementor, because
 *              photo and video albums share the same table, so saving a photo
 *              album (for example when media is moved into it) can change video
 *              album query results.
 *
 * @return bool True on success, false on failure.
 */
function bboss_media_album_reset_cache_incrementor() {
	// Video albums are stored in the albums table, so album changes
	// can affect video album queries.
	bboss_core_reset_incrementor( 'bp_video_album' );
	return bboss_core_reset_incrementor( 'bp_media_album' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_album_reset_cache_incrementor' ) && ! function_exists( 'bp_media_album_reset_cache_incrementor' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_album_reset_cache_incrementor()}.
	 *
	 * @deprecated Use bboss_media_album_reset_cache_incrementor() instead.
	 */
	function bp_media_album_reset_cache_incrementor() {
		return bboss_media_album_reset_cache_incrementor();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_album_delete', 'bp_media_album_reset_cache_incrementor' );
add_action( 'bp_album_add', 'bp_media_album_reset_cache_incrementor' );
add_action( 'bp_media_album_after_save', 'bp_media_album_reset_cache_incrementor' );

/**
 * Clear a group's cached album count.
 *
 * @since BuddyBoss 1.2.0
 *
 * @param object $album Album object item.
 */
function bboss_media_clear_album_group_object_cache( $album ) {
	$group_id = ! empty( $album->group_id ) ? $album->group_id : false;

	if ( $group_id ) {
		wp_cache_delete( 'bp_total_album_for_group_' . $group_id, 'bp' );
		wp_cache_delete( 'bp_total_group_album_count_' . $group_id, 'bp_media_album' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_clear_album_group_object_cache' ) && ! function_exists( 'bp_media_clear_album_group_object_cache' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_clear_album_group_object_cache()}.
	 *
	 * @deprecated Use bboss_media_clear_album_group_object_cache() instead.
	 */
	function bp_media_clear_album_group_object_cache( $album ) {
		return bboss_media_clear_album_group_object_cache( $album );
	}
}
// @bbwt-com-end compat-layer


add_action( 'bp_album_add', 'bp_media_clear_album_group_object_cache', 10 );

/**
 * Clear a group's cached album count when delete.
 *
 * @since BuddyBoss 1.2.0
 * @since BuddyBoss 3.8.3 Fixed iteration over the deleted album rows
 *              so the group album count cache is actually cleared for every
 *              affected group.
 *
 * @param array $albums DB results of album items.
 */
function bboss_media_clear_album_group_object_cache_on_delete( $albums ) {
	if ( ! empty( $albums ) ) {
		foreach ( (array) $albums as $deleted_album ) {
			$group_id = ! empty( $deleted_album->group_id ) ? $deleted_album->group_id : false;

			if ( $group_id ) {
				wp_cache_delete( 'bp_total_album_for_group_' . $group_id, 'bp' );
				wp_cache_delete( 'bp_total_group_album_count_' . $group_id, 'bp_media_album' );
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_clear_album_group_object_cache_on_delete' ) && ! function_exists( 'bp_media_clear_album_group_object_cache_on_delete' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_clear_album_group_object_cache_on_delete()}.
	 *
	 * @deprecated Use bboss_media_clear_album_group_object_cache_on_delete() instead.
	 */
	function bp_media_clear_album_group_object_cache_on_delete( $albums ) {
		return bboss_media_clear_album_group_object_cache_on_delete( $albums );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_media_album_before_delete', 'bp_media_clear_album_group_object_cache_on_delete', 10 );
