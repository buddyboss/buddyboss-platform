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
function bp_nouveau_media_register_scripts( $scripts = array() ) {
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

/**
 * Enqueue the media scripts
 *
 * @since BuddyBoss 1.0.0
 */
function bp_nouveau_media_enqueue_scripts() {

	if (
		bp_is_user_media()
		|| bp_is_single_album()
		|| bp_is_media_directory()
		// @bbwt-com-start addons-media
		|| bp_is_document_directory()
		// @bbwt-com-end addons-media
		// @bbwt-com-start addons-media
		|| bp_is_video_directory()
		// @bbwt-com-end addons-media
		|| bp_is_activity_component()
		|| bp_is_group_activity()
		|| bp_is_group_media()
		|| bp_is_group_albums()
		// @bbwt-com-start addons-media
		|| bp_is_group_document()
		// @bbwt-com-end addons-media
		// @bbwt-com-start addons-media
		|| bp_is_group_video()
		// @bbwt-com-end addons-media
		// @bbwt-com-start addons-media
		|| bp_is_group_folders()
		// @bbwt-com-end addons-media
		|| bp_is_group_messages()
		|| bp_is_messages_component()
	) {

		// @bbwt-com-start addons-media
		$gif = false;
		if ( bp_is_profiles_gif_support_enabled() || bp_is_groups_gif_support_enabled() || bp_is_messages_gif_support_enabled() ) {
			wp_enqueue_script( 'giphy' );
			$gif = true;
		}
		// @bbwt-com-end addons-media

		$emoji = false;
		if ( bp_is_profiles_emoji_support_enabled() || bp_is_groups_emoji_support_enabled() || bp_is_messages_emoji_support_enabled() ) {
			wp_enqueue_script( 'emojionearea' );
			wp_enqueue_style( 'emojionearea' );
			$emoji = true;
		}

		if (
			bp_is_profile_media_support_enabled()
			// @bbwt-com-start addons-media
			|| bp_is_group_document_support_enabled()
			// @bbwt-com-end addons-media
			|| bp_is_group_media_support_enabled()
			|| bp_is_group_albums_support_enabled()
			|| bp_is_messages_media_support_enabled()
			// @bbwt-com-start addons-media
			|| $gif
			// @bbwt-com-end addons-media
			|| $emoji
			|| bp_is_group_messages()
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

/**
 * Localize the strings needed for the messages UI
 *
 * @since BuddyPress 3.0.0
 *
 * @param  array $params Associative array containing the JS Strings needed by scripts
 * @return array         The same array with specific strings for the messages UI if needed.
 */
function bp_nouveau_media_localize_scripts( $params = array() ) {

	$album_id         = 0;
	$type             = '';
	$user_id          = bp_loggedin_user_id();
	$group_id         = 0;
	$move_to_id_popup = $user_id;
	if ( bp_is_group_media() || bp_is_group_albums() || bp_is_group_single() ) {
		$album_id         = (int) bp_action_variable( 1 );
		$type             = 'group';
		$group_id         = ( bp_get_current_group_id() ) ? bp_get_current_group_id() : 0;
		$move_to_id_popup = $group_id;
	} elseif ( bp_is_user_media() || bp_is_user_albums() ) {
		$album_id         = (int) bp_action_variable( 0 );
		$type             = 'profile';
		$move_to_id_popup = $user_id;
	} elseif ( bp_is_media_directory() ) {
		$album_id = 0;
		$type     = 'profile';
	}

	if ( bp_is_active( 'activity' ) && bp_is_single_activity() ) {
		$activity_id = bp_current_action();
		if ( ! empty( $activity_id ) ) {
			$activity = new BP_Activity_Activity( $activity_id );
			if ( ! empty( $activity->id ) && 'groups' === $activity->component ) {
				$group_id = $activity->item_id;
			}
		}
	}

	// initialize media vars because it is used globally.
	$params['media'] = array(
		'max_upload_size'                    => bp_media_file_upload_max_size(),
		'profile_media'                      => bp_is_profile_media_support_enabled() && bb_media_user_can_upload( bp_loggedin_user_id(), 0 ),
		'profile_album'                      => bp_is_profile_albums_support_enabled(),
		'group_media'                        => bp_is_group_media_support_enabled() && ( bb_media_user_can_upload( bp_loggedin_user_id(), ( bp_is_active( 'groups' ) && bp_is_group_single() ? bp_get_current_group_id() : $group_id ) ) || bp_is_activity_directory() || bp_is_user_messages() ),
		'group_album'                        => bp_is_group_albums_support_enabled(),
		'messages_media'                     => bp_is_messages_media_support_enabled() && bb_user_can_create_media(),
		'messages_media_active'              => bp_is_messages_media_support_enabled(),
		'dropzone_media_message'             => sprintf( '<strong>%s</strong> %s', esc_html__( 'Add Photos', 'buddyboss' ), esc_html__( 'Or drag and drop', 'buddyboss' ) ),
		'media_select_error'                 => __( 'This file type is not supported for photo uploads.', 'buddyboss' ),
		'empty_media_type'                   => __( 'Empty media file will not be uploaded.', 'buddyboss' ),
		'invalid_media_type'                 => __( 'Unable to upload the file', 'buddyboss' ),
		'media_size_error_header'            => __( 'File too large ', 'buddyboss' ),
		'media_size_error_description'       => __( 'This file type is too large.', 'buddyboss' ),
		'dictFileTooBig'                     => __( 'Sorry, file size is too big ({{filesize}} MB). Max file size limit: {{maxFilesize}} MB.', 'buddyboss' ),
		'cover_photo_size_error_header'      => __( 'Unable to reposition the image ', 'buddyboss' ),
		'cover_photo_size_error_description' => __( 'To reposition your cover photo, please upload a larger image and then try again.', 'buddyboss' ),
		'maxFiles'                           => bp_media_allowed_upload_media_per_batch(),
		'is_media_directory'                 => ( bp_is_media_directory() ) ? 'yes' : 'no',
		'create_album_error_title'           => __( 'Please enter title of album', 'buddyboss' ),
		'current_album'                      => $album_id,
		'current_type'                       => $type,
		'move_to_id_popup'                   => $move_to_id_popup,
		/* translators: %s: maximum number of photos allowed per upload batch. */
		'media_dict_file_exceeded'           => sprintf( __( 'You are allowed to upload only %s photos at a time.', 'buddyboss' ), bp_core_number_format( bp_media_allowed_upload_media_per_batch() ) ),
		'can_manage_media'                   => ( is_user_logged_in() && bb_user_can_create_media() ),
		'create_album_title'                 => __( 'Create Album', 'buddyboss' ),
		'dictCancelUploadConfirmation'       => __( 'Are you sure you want to cancel this upload?', 'buddyboss' ),
		'connection_lost_error'              => __( 'Connection lost with the server.', 'buddyboss' ),
		'upload_server_error'                => __( 'Upload failed. The server rejected the request (HTTP {{statusCode}}). Please try again later.', 'buddyboss' ),
		'upload_too_large_error'             => __( 'Upload failed. The file is too large for the server to accept (HTTP 413).', 'buddyboss' ),
	);

	if ( bp_is_single_album() ) {
		$params['media']['album_id'] = (int) bp_action_variable( 0 );
	}

	// @bbwt-com-start addons-media
	if ( bp_is_single_folder() ) {
		$params['document']['folder_id'] = (int) bp_action_variable( 0 );
	}
	// @bbwt-com-end addons-media

	if ( bp_is_active( 'groups' ) && bp_is_group() ) {
		$params['media']['group_id'] = bp_get_current_group_id();
	}

	$params['media']['emoji']            = array(
		'profile'  => bp_is_profiles_emoji_support_enabled(),
		'groups'   => bp_is_groups_emoji_support_enabled(),
		'messages' => bp_is_messages_emoji_support_enabled(),
		'forums'   => bp_is_forums_emoji_support_enabled(),
		// @bbwt-com-start addons-media
		'document' => bp_is_forums_document_support_enabled(),
		// @bbwt-com-end addons-media
	);
	$params['media']['emoji_filter_url'] = buddypress()->plugin_url . 'bp-core/images/emojifilter/';

	// @bbwt-com-start addons-media
	$params['media']['gif']         = array(
		'profile'  => bp_is_profiles_gif_support_enabled(),
		'groups'   => bp_is_groups_gif_support_enabled(),
		'messages' => bp_is_messages_gif_support_enabled(),
		'forums'   => bp_is_forums_gif_support_enabled(),
		'document' => bp_is_forums_document_support_enabled(),
	);
	$params['media']['gif_api_key'] = '';
	// @bbwt-com-end addons-media
	// @bbwt-com-start addons-media
	$params['media']['gif_api_key'] = bp_media_get_gif_api_key();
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
	if ( bp_is_active( 'video' ) && ( ( bp_is_profile_video_support_enabled() && bp_is_user_albums() ) || ( bp_is_group_video_support_enabled() && bp_is_group_albums() ) ) ) {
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

/**
 * Get the nav items for the Media directory
 *
 * @since BuddyBoss 1.0.0
 *
 * @return array An associative array of nav items.
 */
function bp_nouveau_get_media_directory_nav_items() {
	$nav_items = array();

	$nav_items['all'] = array(
		'component' => 'media',
		'slug'      => 'all', // slug is used because BP_Core_Nav requires it, but it's the scope.
		'li_class'  => array( 'selected' ),
		'link'      => bp_get_media_directory_permalink(),
		'text'      => __( 'All Photos', 'buddyboss' ),
		'count'     => false,
		'position'  => 5,
	);

	if ( is_user_logged_in() && bp_is_profile_media_support_enabled() ) {
		$nav_items['personal'] = array(
			'component' => 'media',
			'slug'      => 'personal', // slug is used because BP_Core_Nav requires it, but it's the scope.
			'li_class'  => array(),
			'link'      => bp_loggedin_user_domain() . bp_get_media_slug() . '/my-media/',
			'text'      => __( 'My Photos', 'buddyboss' ),
			'count'     => false,
			'position'  => 15,
		);
	}

	if ( is_user_logged_in() && bp_is_group_media_support_enabled() && bp_is_active( 'groups' ) ) {
		$nav_items['group'] = array(
			'component' => 'media',
			'slug'      => 'groups', // slug is used because BP_Core_Nav requires it, but it's the scope.
			'li_class'  => array(),
			'link'      => bp_get_media_directory_permalink(), // The tab is a scope of this directory; a member has no "group photos" screen to link to.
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

/**
 * Edit button alter when media activity other than activity page.
 *
 * @param array $buttons     Array of Buttons visible on activity entry.
 * @param int   $activity_id Activity ID.
 *
 * @return mixed
 * @since BuddyBoss 1.5.1
 */
function bp_nouveau_media_activity_edit_button( $buttons, $activity_id ) {
	if (
		isset( $buttons['activity_edit'] ) &&
		(
			bp_is_media_component() ||
			! bp_is_activity_component()
		) &&
		! empty( $_REQUEST['action'] ) && // phpcs:ignore -- Only checked for presence; no value is used.
		(
			'media_get_activity' === $_REQUEST['action'] || // phpcs:ignore -- Only compared with a fixed string; the value is not stored or printed.
			'media_get_media_description' === $_REQUEST['action'] // phpcs:ignore -- Only compared with a fixed string; the value is not stored or printed.
		)
	) {
		$activity = new BP_Activity_Activity( $activity_id );

		if ( ! empty( $activity->id ) && 'media' !== $activity->privacy ) {
			$buttons['activity_edit']['button_attr']['href'] = bp_activity_get_permalink( $activity_id ) . 'edit';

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
function bb_nouveau_media_get_album_empty_state() {
	ob_start();
	if ( function_exists( 'bb_is_readylaunch_enabled' ) && bb_is_readylaunch_enabled() ) {
		bp_get_template_part( 'media/no-media' );
		// @bbwt-com-start addons-media
	} elseif ( bp_is_active( 'video' ) && ( ( bp_is_profile_video_support_enabled() && bp_is_user_albums() ) || ( bp_is_group_video_support_enabled() && bp_is_group_albums() ) ) ) {
		bp_nouveau_user_feedback( 'media-video-loop-none' );
		// @bbwt-com-end addons-media
	} else {
		bp_nouveau_user_feedback( 'media-loop-none' );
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
