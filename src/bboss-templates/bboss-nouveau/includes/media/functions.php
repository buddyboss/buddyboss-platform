<?php
/**
 * Media functions
 *
 * @since BuddyBoss 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Register Scripts for the Media component
 *
 * @since BuddyBoss 1.0.0
 *
 * @param array $scripts The array of scripts to register
 *
 * @return array The same array with the specific media scripts.
 */
function bboss_nouveau_media_register_scripts( $scripts = array() ) {
	if ( ! isset( $scripts['bp-nouveau'] ) ) {
		return $scripts;
	}

	return array_merge(
		$scripts,
		array(
			'bp-nouveau-media' => array(
				'file'         => 'js/buddypress-media%s.js',
				'dependencies' => array( 'bp-nouveau', 'bp-nouveau-codemirror', 'bp-media-dropzone', 'bb-heic-converter' ),
				'footer'       => true,
			),
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_media_register_scripts' ) && ! function_exists( 'bp_nouveau_media_register_scripts' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_media_register_scripts()}.
	 *
	 * @deprecated Use bboss_nouveau_media_register_scripts() instead.
	 */
	function bp_nouveau_media_register_scripts( $scripts = array() ) {
		return bboss_nouveau_media_register_scripts( $scripts );
	}
}
// @bbwt-com-end compat-layer


/**
 * Enqueue the media scripts
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_nouveau_media_enqueue_scripts() {

	if (
		bboss_is_user_media()
		|| bboss_is_single_album()
		|| bboss_is_media_directory()
		// @bbwt-com-start addons-media
		|| bboss_is_document_directory()
		// @bbwt-com-end addons-media
		// @bbwt-com-start addons-media
		|| bboss_is_video_directory()
		// @bbwt-com-end addons-media
		|| bboss_is_activity_component()
		|| bboss_is_group_activity()
		|| bboss_is_group_media()
		|| bboss_is_group_albums()
		// @bbwt-com-start addons-media
		|| bboss_is_group_document()
		// @bbwt-com-end addons-media
		// @bbwt-com-start addons-media
		|| bboss_is_group_video()
		// @bbwt-com-end addons-media
		// @bbwt-com-start addons-media
		|| bboss_is_group_folders()
		// @bbwt-com-end addons-media
		|| bboss_is_group_messages()
		|| bboss_is_messages_component()
	) {

		// @bbwt-com-start addons-media
		$gif = false;
		if ( bboss_is_profiles_gif_support_enabled() || bboss_is_groups_gif_support_enabled() || bboss_is_messages_gif_support_enabled() ) {
			wp_enqueue_script( 'giphy' );
			$gif = true;
		}
		// @bbwt-com-end addons-media

		$emoji = false;
		if ( bboss_is_profiles_emoji_support_enabled() || bboss_is_groups_emoji_support_enabled() || bboss_is_messages_emoji_support_enabled() ) {
			wp_enqueue_script( 'emojionearea' );
			wp_enqueue_style( 'emojionearea' );
			$emoji = true;
		}

		if (
			bboss_is_profile_media_support_enabled()
			// @bbwt-com-start addons-media
			|| bboss_is_group_document_support_enabled()
			// @bbwt-com-end addons-media
			|| bboss_is_group_media_support_enabled()
			|| bboss_is_group_albums_support_enabled()
			|| bboss_is_messages_media_support_enabled()
			// @bbwt-com-start addons-media
			|| $gif
			// @bbwt-com-end addons-media
			|| $emoji
			|| bboss_is_group_messages()
		) {
			wp_enqueue_script( 'bp-media-dropzone' );
			wp_enqueue_script( 'bb-heic-converter' );
			wp_enqueue_script( 'bp-nouveau-codemirror' );
			wp_enqueue_script( 'bp-nouveau-codemirror-css' );
			wp_enqueue_script( 'bp-nouveau-media' );
			wp_enqueue_script( 'bp-exif' );
		}
	}

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_media_enqueue_scripts' ) && ! function_exists( 'bp_nouveau_media_enqueue_scripts' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_media_enqueue_scripts()}.
	 *
	 * @deprecated Use bboss_nouveau_media_enqueue_scripts() instead.
	 */
	function bp_nouveau_media_enqueue_scripts() {
		return bboss_nouveau_media_enqueue_scripts();
	}
}
// @bbwt-com-end compat-layer


/**
 * Localize the strings needed for the messages UI
 *
 * @since BuddyPress 3.0.0
 *
 * @param  array $params Associative array containing the JS Strings needed by scripts
 * @return array         The same array with specific strings for the messages UI if needed.
 */
function bboss_nouveau_media_localize_scripts( $params = array() ) {

	$album_id         = 0;
	$type             = '';
	$user_id          = bboss_loggedin_user_id();
	$group_id         = 0;
	$move_to_id_popup = $user_id;
	if ( bboss_is_group_media() || bboss_is_group_albums() || bboss_is_group_single() ) {
		$album_id         = (int) bboss_action_variable( 1 );
		$type             = 'group';
		$group_id         = ( bboss_get_current_group_id() ) ? bboss_get_current_group_id() : 0;
		$move_to_id_popup = $group_id;
	} elseif ( bboss_is_user_media() || bboss_is_user_albums() ) {
		$album_id         = (int) bboss_action_variable( 0 );
		$type             = 'profile';
		$move_to_id_popup = $user_id;
	} elseif ( bboss_is_media_directory() ) {
		$album_id = 0;
		$type     = 'profile';
	}

	if ( bboss_is_active( 'activity' ) && bboss_is_single_activity() ) {
		$activity_id = bboss_current_action();
		if ( ! empty( $activity_id ) ) {
			$activity = new BBoss_Activity_Activity( $activity_id );
			if ( ! empty( $activity->id ) && 'groups' === $activity->component ) {
				$group_id = $activity->item_id;
			}
		}
	}

	// initialize media vars because it is used globally.
	$params['media'] = array(
		'max_upload_size'                    => bboss_media_file_upload_max_size(),
		'profile_media'                      => bboss_is_profile_media_support_enabled() && bboss_media_user_can_upload( bboss_loggedin_user_id(), 0 ),
		'profile_album'                      => bboss_is_profile_albums_support_enabled(),
		'group_media'                        => bboss_is_group_media_support_enabled() && ( bboss_media_user_can_upload( bboss_loggedin_user_id(), ( bboss_is_active( 'groups' ) && bboss_is_group_single() ? bboss_get_current_group_id() : $group_id ) ) || bboss_is_activity_directory() || bboss_is_user_messages() ),
		'group_album'                        => bboss_is_group_albums_support_enabled(),
		'messages_media'                     => bboss_is_messages_media_support_enabled() && bboss_user_can_create_media(),
		'messages_media_active'              => bboss_is_messages_media_support_enabled(),
		'dropzone_media_message'             => sprintf( '<strong>%s</strong> %s', esc_html__( 'Add Photos', 'buddyboss' ), esc_html__( 'Or drag and drop', 'buddyboss' ) ),
		'media_select_error'                 => __( 'This file type is not supported for photo uploads.', 'buddyboss' ),
		'empty_media_type'                   => __( 'Empty media file will not be uploaded.', 'buddyboss' ),
		'invalid_media_type'                 => __( 'Unable to upload the file', 'buddyboss' ),
		'media_size_error_header'            => __( 'File too large ', 'buddyboss' ),
		'media_size_error_description'       => __( 'This file type is too large.', 'buddyboss' ),
		'dictFileTooBig'                     => __( 'Sorry, file size is too big ({{filesize}} MB). Max file size limit: {{maxFilesize}} MB.', 'buddyboss' ),
		'cover_photo_size_error_header'      => __( 'Unable to reposition the image ', 'buddyboss' ),
		'cover_photo_size_error_description' => __( 'To reposition your cover photo, please upload a larger image and then try again.', 'buddyboss' ),
		'maxFiles'                           => bboss_media_allowed_upload_media_per_batch(),
		'is_media_directory'                 => ( bboss_is_media_directory() ) ? 'yes' : 'no',
		'create_album_error_title'           => __( 'Please enter title of album', 'buddyboss' ),
		'current_album'                      => $album_id,
		'current_type'                       => $type,
		'move_to_id_popup'                   => $move_to_id_popup,
		/* translators: %s: maximum number of photos allowed per upload batch. */
		'media_dict_file_exceeded'           => sprintf( __( 'You are allowed to upload only %s photos at a time.', 'buddyboss' ), bboss_core_number_format( bboss_media_allowed_upload_media_per_batch() ) ),
		'can_manage_media'                   => ( is_user_logged_in() && bboss_user_can_create_media() ),
		'create_album_title'                 => __( 'Create Album', 'buddyboss' ),
		'dictCancelUploadConfirmation'       => __( 'Are you sure you want to cancel this upload?', 'buddyboss' ),
		'connection_lost_error'              => __( 'Connection lost with the server.', 'buddyboss' ),
		'upload_server_error'                => __( 'Upload failed. The server rejected the request (HTTP {{statusCode}}). Please try again later.', 'buddyboss' ),
		'upload_too_large_error'             => __( 'Upload failed. The file is too large for the server to accept (HTTP 413).', 'buddyboss' ),
	);

	if ( bboss_is_single_album() ) {
		$params['media']['album_id'] = (int) bboss_action_variable( 0 );
	}

	// @bbwt-com-start addons-media
	if ( bboss_is_single_folder() ) {
		$params['document']['folder_id'] = (int) bboss_action_variable( 0 );
	}
	// @bbwt-com-end addons-media

	if ( bboss_is_active( 'groups' ) && bboss_is_group() ) {
		$params['media']['group_id'] = bboss_get_current_group_id();
	}

	$params['media']['emoji']            = array(
		'profile'  => bboss_is_profiles_emoji_support_enabled(),
		'groups'   => bboss_is_groups_emoji_support_enabled(),
		'messages' => bboss_is_messages_emoji_support_enabled(),
		'forums'   => bboss_is_forums_emoji_support_enabled(),
		// @bbwt-com-start addons-media
		'document' => bboss_is_forums_document_support_enabled(),
		// @bbwt-com-end addons-media
	);
	$params['media']['emoji_filter_url'] = bboss()->plugin_url . 'bboss-core/images/emojifilter/';

	// @bbwt-com-start addons-media
	$params['media']['gif']         = array(
		'profile'  => bboss_is_profiles_gif_support_enabled(),
		'groups'   => bboss_is_groups_gif_support_enabled(),
		'messages' => bboss_is_messages_gif_support_enabled(),
		'forums'   => bboss_is_forums_gif_support_enabled(),
		'document' => bboss_is_forums_document_support_enabled(),
	);
	$params['media']['gif_api_key'] = '';
	// @bbwt-com-end addons-media
	// @bbwt-com-start addons-media
	$params['media']['gif_api_key'] = bboss_media_get_gif_api_key();
	// @bbwt-com-end addons-media

	// @bbwt-com-start addons-media
	$params['media']['gif_search_placeholder'] = __( 'Search GIPHY...', 'buddyboss' );
	$params['media']['gif_no_results']         = __( 'No results found', 'buddyboss' );
	$params['media']['gif_no_connection']      = __( 'Could not connect to GIPHY', 'buddyboss' );
	// @bbwt-com-end addons-media

	$params['media']['i18n_strings'] = array(
		'select'               => __( 'Select', 'buddyboss' ),
		'unselect'             => __( 'Unselect', 'buddyboss' ),
		'selectall'            => __( 'Select All', 'buddyboss' ),
		'unselectall'          => __( 'Unselect All', 'buddyboss' ),
		'no_photos_found'      => __( 'Sorry, no photos were found', 'buddyboss' ),
		'upload'               => __( 'Upload', 'buddyboss' ),
		'uploading'            => __( 'Uploading', 'buddyboss' ),
		/* translators: 1: number of uploaded files, 2: total number of files. */
		'upload_status'        => __( '%1$d out of %2$d uploaded', 'buddyboss' ),
		'album_delete_confirm' => __( 'Are you sure you want to delete this album? Photos in this album will also be deleted.', 'buddyboss' ),
		'album_delete_error'   => __( 'There was a problem deleting the album.', 'buddyboss' ),
		'media_delete_confirm' => __( 'Are you sure you want to delete this media?', 'buddyboss' ),
		'photo'                => __( 'photo', 'buddyboss' ),
		'photos'               => __( 'photos', 'buddyboss' ),
		// @bbwt-com-start addons-media
		'video'                => __( 'video', 'buddyboss' ),
		'videos'               => __( 'videos', 'buddyboss' ),
		// @bbwt-com-end addons-media
		'title_required'       => __( 'Please enter a title.', 'buddyboss' ),
	);
	// @bbwt-com-start addons-media
	if ( bboss_is_active( 'video' ) && ( ( bboss_is_profile_video_support_enabled() && bboss_is_user_albums() ) || ( bboss_is_group_video_support_enabled() && bboss_is_group_albums() ) ) ) {
		$params['media']['i18n_strings']['no_photos_found'] = __( 'Sorry, no photos & videos were found', 'buddyboss' );
	}
	// @bbwt-com-end addons-media

	$params['dir_labels'] = array_merge(
		$params['dir_labels'],
		array(
			// @bbwt-com-start addons-media
			'video' => array(
				'singular' => esc_html__( 'Video', 'buddyboss' ),
				'plural'   => esc_html__( 'Videos', 'buddyboss' ),
			),
			// @bbwt-com-end addons-media
			'album' => array(
				'singular' => esc_html__( 'Album', 'buddyboss' ),
				'plural'   => esc_html__( 'Albums', 'buddyboss' ),
			),
			'media' => array(
				'singular' => esc_html__( 'Photo', 'buddyboss' ),
				'plural'   => esc_html__( 'Photos', 'buddyboss' ),
			),
		)
	);

	return $params;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_media_localize_scripts' ) && ! function_exists( 'bp_nouveau_media_localize_scripts' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_media_localize_scripts()}.
	 *
	 * @deprecated Use bboss_nouveau_media_localize_scripts() instead.
	 */
	function bp_nouveau_media_localize_scripts( $params = array() ) {
		return bboss_nouveau_media_localize_scripts( $params );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the nav items for the Media directory
 *
 * @since BuddyBoss 1.0.0
 *
 * @return array An associative array of nav items.
 */
function bboss_nouveau_get_media_directory_nav_items() {
	$nav_items = array();

	$nav_items['all'] = array(
		'component' => 'media',
		'slug'      => 'all', // slug is used because BP_Core_Nav requires it, but it's the scope.
		'li_class'  => array( 'selected' ),
		'link'      => bboss_get_media_directory_permalink(),
		'text'      => __( 'All Photos', 'buddyboss' ),
		'count'     => false,
		'position'  => 5,
	);

	if ( is_user_logged_in() && bboss_is_profile_media_support_enabled() ) {
		$nav_items['personal'] = array(
			'component' => 'media',
			'slug'      => 'personal', // slug is used because BP_Core_Nav requires it, but it's the scope.
			'li_class'  => array(),
			'link'      => bboss_loggedin_user_domain() . bboss_get_media_slug() . '/my-media/',
			'text'      => __( 'My Photos', 'buddyboss' ),
			'count'     => false,
			'position'  => 15,
		);
	}

	if ( is_user_logged_in() && bboss_is_group_media_support_enabled() && bboss_is_active( 'groups' ) ) {
		$nav_items['group'] = array(
			'component' => 'media',
			'slug'      => 'groups', // slug is used because BP_Core_Nav requires it, but it's the scope.
			'li_class'  => array(),
			'link'      => bboss_get_media_directory_permalink(), // The tab is a scope of this directory; a member has no "group photos" screen to link to.
			'text'      => __( 'My Groups', 'buddyboss' ),
			'count'     => false,
			'position'  => 15,
		);
	}

	/**
	 * Use this filter to introduce your custom nav items for the media directory.
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param array $nav_items The list of the media directory nav items.
	 */
	return apply_filters( 'bp_nouveau_get_media_directory_nav_items', $nav_items );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_get_media_directory_nav_items' ) && ! function_exists( 'bp_nouveau_get_media_directory_nav_items' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_get_media_directory_nav_items()}.
	 *
	 * @deprecated Use bboss_nouveau_get_media_directory_nav_items() instead.
	 */
	function bp_nouveau_get_media_directory_nav_items() {
		return bboss_nouveau_get_media_directory_nav_items();
	}
}
// @bbwt-com-end compat-layer


/**
 * Edit button alter when media activity other than activity page.
 *
 * @param array $buttons     Array of Buttons visible on activity entry.
 * @param int   $activity_id Activity ID.
 *
 * @return mixed
 * @since BuddyBoss 1.5.1
 */
function bboss_nouveau_media_activity_edit_button( $buttons, $activity_id ) {
	if (
		isset( $buttons['activity_edit'] ) &&
		(
			bboss_is_media_component() ||
			! bboss_is_activity_component()
		) &&
		! empty( $_REQUEST['action'] ) && // phpcs:ignore -- Only checked for presence; no value is used.
		(
			'media_get_activity' === $_REQUEST['action'] || // phpcs:ignore -- Only compared with a fixed string; the value is not stored or printed.
			'media_get_media_description' === $_REQUEST['action'] // phpcs:ignore -- Only compared with a fixed string; the value is not stored or printed.
		)
	) {
		$activity = new BBoss_Activity_Activity( $activity_id );

		if ( ! empty( $activity->id ) && 'media' !== $activity->privacy ) {
			$buttons['activity_edit']['button_attr']['href'] = bboss_activity_get_permalink( $activity_id ) . 'edit';

			$classes  = explode( ' ', $buttons['activity_edit']['button_attr']['class'] );
			$edit_key = array_search( 'edit', $classes, true );
			if ( ! empty( $edit_key ) ) {
				unset( $classes[ $edit_key ] );
			}
			$buttons['activity_edit']['button_attr']['class'] = implode( ' ', $classes );
		}
	}

	return $buttons;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_media_activity_edit_button' ) && ! function_exists( 'bp_nouveau_media_activity_edit_button' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_media_activity_edit_button()}.
	 *
	 * @deprecated Use bboss_nouveau_media_activity_edit_button() instead.
	 */
	function bp_nouveau_media_activity_edit_button( $buttons, $activity_id ) {
		return bboss_nouveau_media_activity_edit_button( $buttons, $activity_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the album-scoped "no media" empty-state markup for the active theme.
 *
 * Follows what media/media-loop.php renders when an album has no media left:
 * ReadyLaunch uses the media/no-media template part, legacy uses the loop-none
 * user feedback. One deliberate difference: the loop template's un-parenthesized
 * condition can pick the "photos or videos" wording even when the video
 * component is inactive (its group branch escapes the bp_is_active check via
 * operator precedence); this helper requires the video component for both
 * branches, so it never advertises videos that cannot exist. Shared by the
 * media delete and activity delete AJAX handlers so the single-album view can
 * show the empty-state when the album becomes empty.
 *
 * @since BuddyBoss 3.6.0
 *
 * @return string The album empty-state HTML for the active theme.
 */
function bboss_nouveau_media_get_album_empty_state() {
	ob_start();
	if ( function_exists( 'bboss_is_readylaunch_enabled' ) && bboss_is_readylaunch_enabled() ) {
		bboss_get_template_part( 'media/no-media' );
		// @bbwt-com-start addons-media
	} elseif ( bboss_is_active( 'video' ) && ( ( bboss_is_profile_video_support_enabled() && bboss_is_user_albums() ) || ( bboss_is_group_video_support_enabled() && bboss_is_group_albums() ) ) ) {
		bboss_nouveau_user_feedback( 'media-video-loop-none' );
		// @bbwt-com-end addons-media
	} else {
		bboss_nouveau_user_feedback( 'media-loop-none' );
	}

	/**
	 * Filters the single-album empty-state markup.
	 *
	 * @since BuddyBoss 3.6.0
	 *
	 * @param string $html The rendered empty-state HTML.
	 */
	return apply_filters( 'bb_nouveau_media_album_empty_state', ob_get_clean() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_media_get_album_empty_state' ) && ! function_exists( 'bb_nouveau_media_get_album_empty_state' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_media_get_album_empty_state()}.
	 *
	 * @deprecated Use bboss_nouveau_media_get_album_empty_state() instead.
	 */
	function bb_nouveau_media_get_album_empty_state() {
		return bboss_nouveau_media_get_album_empty_state();
	}
}
// @bbwt-com-end compat-layer

