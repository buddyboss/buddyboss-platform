<?php
/**
 * BuddyBoss Media Functions.
 *
 * Functions are where all the magic happens in BuddyPress. They will
 * handle the actual saving or manipulation of information. Usually they will
 * hand off to a database class for data access, then return
 * true or false on success or failure.
 *
 * @package BuddyBoss\Media\Functions
 * @since   BuddyBoss 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Create and upload the media file
 *
 * @return array|null|WP_Error|WP_Post
 * @since BuddyBoss 1.0.0
 */
function bboss_media_upload() {
	/**
	 * Make sure user is logged in
	 */
	if ( ! is_user_logged_in() ) {
		return new WP_Error( 'not_logged_in', __( 'Please login in order to upload file media.', 'buddyboss' ), array( 'status' => 500 ) );
	}

	/**
	 * Fires before the media upload handler.
	 *
	 * @since BuddyBoss 1.7.0
	 */
	do_action( 'bb_before_media_upload_handler' );

	$attachment = bboss_media_upload_handler();

	/**
	 * Fires after the media upload handler.
	 *
	 * @since BuddyBoss 1.7.0
	 */
	do_action( 'bb_after_media_upload_handler' );

	if ( is_wp_error( $attachment ) ) {
		return $attachment;
	}

	// Refresh attachment object to get updated file info after HEIC conversion.
	$attachment = get_post( $attachment->ID );

	// Get the actual file path after any conversions (e.g., HEIC to JPG).
	$actual_file = get_attached_file( $attachment->ID );

	// Check if WordPress converted HEIC to JPG.
	if ( $actual_file && file_exists( $actual_file ) ) {
		$actual_ext   = strtolower( pathinfo( $actual_file, PATHINFO_EXTENSION ) );
		$original_ext = strtolower( pathinfo( $attachment->guid, PATHINFO_EXTENSION ) );

		// If the original was HEIC but the actual is JPG, update the attachment data.
		if (
			in_array( $original_ext, array( 'heic', 'heif' ), true ) &&
			in_array( $actual_ext, array( 'jpg', 'jpeg' ), true )
		) {
			// Get the new URL for the converted file.
			$upload_dir = wp_upload_dir();
			$actual_url = str_replace( $upload_dir['basedir'], $upload_dir['baseurl'], $actual_file );

			// Update post mime type and GUID if needed.
			wp_update_post(
				array(
					'ID'             => $attachment->ID,
					'post_mime_type' => 'image/jpeg',
					'guid'           => $actual_url,
				)
			);

			// Update attachment metadata to reflect the converted file.
			update_post_meta( $attachment->ID, '_wp_attached_file', str_replace( $upload_dir['basedir'] . '/', '', $actual_file ) );

			// Refresh attachment object.
			$attachment = get_post( $attachment->ID );

			// Force refresh of attachment metadata to ensure conversion is complete.
			$attachment_metadata = wp_get_attachment_metadata( $attachment->ID );
			if ( ! $attachment_metadata && $actual_file && file_exists( $actual_file ) ) {
				bboss_media_regenerate_attachment_thumbnails( $attachment->ID );
			}
		}
	}

	/**
	 * Hook Media upload.
	 *
	 * @param mixed $attachment attachment
	 *
	 * @since BuddyBoss 2.3.60
	 */
	do_action( 'bb_media_upload', $attachment );

	// get saved media id.
	$media_id = get_post_meta( $attachment->ID, 'bp_media_id', true );

	$name = $attachment->post_title;

	if (
		! empty( $media_id ) &&
		(
			bboss_is_group_messages() ||
			bboss_is_messages_component() ||
			(
				! empty( $_POST['component'] ) && // phpcs:ignore WordPress.Security.NonceVerification.Missing -- runs inside bp_media_upload(); nonce checked in its AJAX caller bp_nouveau_ajax_media_upload().
				'messages' === $_POST['component'] // phpcs:ignore WordPress.Security.NonceVerification.Missing -- runs inside bp_media_upload(); nonce checked in its AJAX caller bp_nouveau_ajax_media_upload().
			)
		)
	) {
		$attachment_url         = bboss_media_get_preview_image_url( $media_id, $attachment->ID, 'bb-media-photos-popup-image' );
		$attachment_thumb_url   = bboss_media_get_preview_image_url( $media_id, $attachment->ID, 'bb-media-activity-image' );
		$attachment_medium      = $attachment_thumb_url;
		$attachment_message_url = $attachment_thumb_url;
	} else {
		// Generate document attachment preview link.
		$attachment_id = base64_encode( 'forbidden_' . $attachment->ID );

		/**
		 * Filters the attachment URL.
		 *
		 * @since BuddyBoss 2.15.0
		 *
		 * @param string $attachment_url Attachment URL.
		 * @param int    $attachment_id  Attachment ID.
		 */
		$attachment_url = apply_filters( 'bb_media_attachment_url', home_url( '/' ) . 'bb-attachment-media-preview/' . $attachment_id, $attachment_id, 'bb-media-photos-popup-image' );

		/**
		 * Filters the attachment thumb URL.
		 *
		 * @since BuddyBoss 2.15.0
		 *
		 * @param string $attachment_thumb_url Attachment thumb URL.
		 * @param int    $attachment_id Attachment ID.
		 */
		$attachment_thumb_url = apply_filters( 'bb_media_attachment_thumb_url', home_url( '/' ) . 'bb-attachment-media-preview/' . $attachment_id . '/thumbnail', $attachment_id, 'thumbnail' );

		/**
		 * Filters the attachment medium.
		 *
		 * @since BuddyBoss 2.15.0
		 *
		 * @param string $attachment_medium Attachment medium.
		 * @param int    $attachment_id     Attachment ID.
		 */
		$attachment_medium      = apply_filters( 'bb_media_attachment_medium', home_url( '/' ) . 'bb-attachment-media-preview/' . $attachment_id . '/bb-media-activity-image', $attachment_id, 'bb-media-activity-image' );
		$attachment_message_url = ( isset( $_POST ) && isset( $_POST['thread_id'] ) ? home_url( '/' ) . 'bb-attachment-media-preview/' . $attachment_id . '/bb-media-activity-image/' . base64_encode( 'thread_' . sanitize_text_field( wp_unslash( $_POST['thread_id'] ) ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- runs inside bp_media_upload(); nonce checked in its AJAX caller bp_nouveau_ajax_media_upload().
	}

	$result = array(
		'id'      => (int) $attachment->ID,
		'thumb'   => $attachment_thumb_url,
		'medium'  => $attachment_medium,
		'url'     => untrailingslashit( $attachment_url ),
		'msg_url' => $attachment_message_url,
		'name'    => esc_attr( $name ),
	);

	return $result;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_upload' ) && ! function_exists( 'bp_media_upload' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_upload()}.
	 *
	 * @deprecated Use bboss_media_upload() instead.
	 */
	function bp_media_upload() {
		return bboss_media_upload();
	}
}
// @bbwt-com-end compat-layer


/**
 * Mine type for uploader allowed by buddyboss media for security reason
 *
 * @param Array $mime_types carry mime information
 *
 * @return Array
 * @since BuddyBoss 1.0.0
 */
function bboss_media_allowed_mimes( $mime_types ) {

	// Creating a new array will reset the allowed filetypes.
	$mime_types = array(
		'jpg|jpeg|jpe' => 'image/jpeg',
		'gif'          => 'image/gif',
		'png'          => 'image/png',
		'bmp'          => 'image/bmp',
	);

	// Raw HEIC is accepted only when WordPress can convert it; browsers convert it to JPEG before upload otherwise.
	if ( bboss_media_is_heic_upload_supported() ) {
		$mime_types['heic'] = 'image/heic';
		$mime_types['heif'] = 'image/heif';
	}

	return $mime_types;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_allowed_mimes' ) && ! function_exists( 'bp_media_allowed_mimes' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_allowed_mimes()}.
	 *
	 * @deprecated Use bboss_media_allowed_mimes() instead.
	 */
	function bp_media_allowed_mimes( $mime_types ) {
		return bboss_media_allowed_mimes( $mime_types );
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether the server can turn uploaded HEIC/HEIF images into JPEG.
 *
 * WordPress 6.7+ converts HEIC on upload when the image editor (Imagick built with libheif) supports it.
 *
 * @since BuddyBoss 3.8.2
 *
 * @return bool
 */
function bboss_media_is_heic_upload_supported() {
	static $supported = null;

	if ( null === $supported ) {
		$supported = function_exists( 'wp_is_heic_image_mime_type' ) && wp_image_editor_supports( array( 'mime_type' => 'image/heic' ) );
	}

	/**
	 * Filters whether raw HEIC/HEIF uploads are accepted for media.
	 *
	 * @since BuddyBoss 3.8.2
	 *
	 * @param bool $supported Whether the server can convert HEIC to JPEG.
	 */
	return (bool) apply_filters( 'bb_media_is_heic_upload_supported', $supported );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_is_heic_upload_supported' ) && ! function_exists( 'bb_media_is_heic_upload_supported' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_is_heic_upload_supported()}.
	 *
	 * @deprecated Use bboss_media_is_heic_upload_supported() instead.
	 */
	function bb_media_is_heic_upload_supported() {
		return bboss_media_is_heic_upload_supported();
	}
}
// @bbwt-com-end compat-layer


/**
 * This will remove the default image sizes registered.
 *
 * @param array $sizes Image sizes registered.
 *
 * @return array Empty array.
 * @since BuddyBoss 1.7.0
 */
function bboss_media_remove_default_image_sizes( $sizes ) {
	if ( isset( $sizes['bb-media-activity-image'] ) && isset( $sizes['bb-media-photos-album-directory-image'] ) && isset( $sizes['bb-media-photos-album-directory-image-medium'] ) && isset( $sizes['bb-media-photos-popup-image'] ) ) {
		return array(
			'bb-media-activity-image'                      => $sizes['bb-media-activity-image'],
			'bb-media-photos-album-directory-image'        => $sizes['bb-media-photos-album-directory-image'],
			'bb-media-photos-album-directory-image-medium' => $sizes['bb-media-photos-album-directory-image-medium'],
			'bb-media-photos-popup-image'                  => $sizes['bb-media-photos-popup-image'],
			'thumbnail'                                    => $sizes['thumbnail'],
		);
	}

	return array();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_remove_default_image_sizes' ) && ! function_exists( 'bp_media_remove_default_image_sizes' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_remove_default_image_sizes()}.
	 *
	 * @deprecated Use bboss_media_remove_default_image_sizes() instead.
	 */
	function bp_media_remove_default_image_sizes( $sizes ) {
		return bboss_media_remove_default_image_sizes( $sizes );
	}
}
// @bbwt-com-end compat-layer


/**
 * Media upload handler
 *
 * @param string $file_id File ID.
 *
 * @return array|int|null|WP_Error|WP_Post
 * @since BuddyBoss 1.0.0
 */
function bboss_media_upload_handler( $file_id = 'file' ) {

	// Add upload filters.
	bboss_media_add_upload_filters();

	// Register image sizes.
	bboss_media_register_image_sizes();

	// media_handle_upload() calls wp_handle_upload() and wp_generate_attachment_metadata() too.
	if ( ! function_exists( 'wp_handle_upload' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
	}
	if ( ! function_exists( 'media_handle_upload' ) ) {
		require_once ABSPATH . 'wp-admin/includes/media.php';
	}

	$aid = media_handle_upload(
		$file_id,
		0,
		array(),
		array(
			'test_form'            => false,
			'upload_error_strings' => array(
				false,
				/* translators: %d: maximum upload size in MB. */
				sprintf( __( 'The uploaded file exceeds %d MB', 'buddyboss' ), bboss_media_file_upload_max_size() ),
				__( 'The uploaded file was only partially uploaded.', 'buddyboss' ),
				__( 'No file was uploaded.', 'buddyboss' ),
				'',
				__( 'Missing a temporary folder.', 'buddyboss' ),
				__( 'Failed to write file to disk.', 'buddyboss' ),
				__( 'File upload stopped by extension.', 'buddyboss' ),
			),
		)
	);

	// Deregister image sizes.
	bboss_media_deregister_image_sizes();

	// Remove upload filters.
	bboss_media_remove_upload_filters();

	// if has wp error then throw it.
	if ( is_wp_error( $aid ) ) {
		return $aid;
	}

	// Image rotation fix.
	do_action( 'bp_media_attachment_uploaded', $aid );

	$attachment = get_post( $aid );

	if ( ! empty( $attachment ) ) {
		update_post_meta( $attachment->ID, 'bp_media_upload', true );
		update_post_meta( $attachment->ID, 'bp_media_saved', '0' );

		return $attachment;
	}

	return new WP_Error( 'error_uploading', __( 'Error while uploading media.', 'buddyboss' ), array( 'status' => 500 ) );

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_upload_handler' ) && ! function_exists( 'bp_media_upload_handler' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_upload_handler()}.
	 *
	 * @deprecated Use bboss_media_upload_handler() instead.
	 */
	function bp_media_upload_handler( $file_id = 'file' ) {
		return bboss_media_upload_handler( $file_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Compress the image
 *
 * @param string $source
 * @param string $destination
 * @param int    $quality
 *
 * @return mixed
 * @since BuddyBoss 1.0.0
 */
function bboss_media_compress_image( $source, $destination, $quality = 90 ) {

	$info = @getimagesize( $source );

	if ( $info['mime'] == 'image/jpeg' ) {
		$image = @imagecreatefromjpeg( $source );
	} elseif ( $info['mime'] == 'image/gif' ) {
		$image = @imagecreatefromgif( $source );
	} elseif ( $info['mime'] == 'image/png' ) {
		$image = @imagecreatefrompng( $source );
	}

	@imagejpeg( $image, $destination, $quality );

	return $destination;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_compress_image' ) && ! function_exists( 'bp_media_compress_image' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_compress_image()}.
	 *
	 * @deprecated Use bboss_media_compress_image() instead.
	 */
	function bp_media_compress_image( $source, $destination, $quality = 90 ) {
		return bboss_media_compress_image( $source, $destination, $quality );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get file media upload max size
 *
 * @param bool $post_string
 *
 * @return string
 * @since BuddyBoss 1.0.0
 */
function bboss_media_file_upload_max_size() {

	/**
	 * Filters file media upload max limit.
	 *
	 * @param mixed $max_size media upload max limit.
	 *
	 * @since BuddyBoss 1.4.1
	 */
	return apply_filters( 'bp_media_file_upload_max_size', bboss_media_allowed_upload_media_size() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_file_upload_max_size' ) && ! function_exists( 'bp_media_file_upload_max_size' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_file_upload_max_size()}.
	 *
	 * @deprecated Use bboss_media_file_upload_max_size() instead.
	 */
	function bp_media_file_upload_max_size() {
		return bboss_media_file_upload_max_size();
	}
}
// @bbwt-com-end compat-layer


/**
 * Format file size units
 *
 * @param      $bytes
 * @param bool  $post_string
 *
 * @return string
 * @since BuddyBoss 1.0.0
 */
function bboss_media_format_size_units( $bytes, $post_string = false, $type = 'bytes' ) {

	if ( $bytes > 0 ) {
		if ( 'GB' === $type && ! $post_string ) {
			return $bytes / 1073741824;
		} elseif ( 'MB' === $type && ! $post_string ) {
			return $bytes / 1048576;
		} elseif ( 'KB' === $type && ! $post_string ) {
			return $bytes / 1024;
		}
	}

	if ( $bytes >= 1073741824 ) {
		$bytes = ( $bytes / 1073741824 ) . ( $post_string ? ' GB' : '' );
	} elseif ( $bytes >= 1048576 ) {
		$bytes = ( $bytes / 1048576 ) . ( $post_string ? ' MB' : '' );
	} elseif ( $bytes >= 1024 ) {
		$bytes = ( $bytes / 1024 ) . ( $post_string ? ' KB' : '' );
	} elseif ( $bytes > 1 ) {
		$bytes = $bytes . ( $post_string ? ' bytes' : '' );
	} elseif ( $bytes == 1 ) {
		$bytes = $bytes . ( $post_string ? ' byte' : '' );
	} else {
		$bytes = '0' . ( $post_string ? ' bytes' : '' );
	}

	return $bytes;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_format_size_units' ) && ! function_exists( 'bp_media_format_size_units' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_format_size_units()}.
	 *
	 * @deprecated Use bboss_media_format_size_units() instead.
	 */
	function bp_media_format_size_units( $bytes, $post_string = false, $type = 'bytes' ) {
		return bboss_media_format_size_units( $bytes, $post_string, $type );
	}
}
// @bbwt-com-end compat-layer


/*
 * Business functions are where all the magic happens in BuddyPress. They will
 * handle the actual saving or manipulation of information. Usually they will
 * hand off to a database class for data access, then return
 * true or false on success or failure.
 */

/**
 * Retrieve an media or medias.
 *
 * The bboss_media_get() function shares all arguments with BBoss_Media::get().
 * The following is a list of bboss_media_get() parameters that have different
 * default values from BBoss_Media::get() (value in parentheses is
 * the default for the bboss_media_get()).
 *   - 'per_page' (false)
 *
 * @param array|string $args See BBoss_Media::get() for description.
 *
 * @return array $media See BBoss_Media::get() for description.
 * @since BuddyBoss 1.0.0
 *
 * @see   BBoss_Media::get() For more information on accepted arguments
 *      and the format of the returned value.
 */
function bboss_media_get( $args = '' ) {

	$r = bboss_parse_args(
		$args,
		array(
			'max'              => false,        // Maximum number of results to return.
			'fields'           => 'all',
			'page'             => 1,            // Page 1 without a per_page will result in no pagination.
			'per_page'         => false,        // results per page.
			'sort'             => 'DESC',       // sort ASC or DESC.
			'order_by'         => false,        // order by.

			'scope'            => false,        // public, groups, friends, personal.

			// want to limit the query.
			'user_id'          => false,
			'activity_id'      => false,
			'album_id'         => false,
			'group_id'         => false,
			'search_terms'     => false,        // Pass search terms as a string.
			'privacy'          => false,        // Privacy of media - public, loggedin, onlyme, friends, grouponly, message.
			'exclude'          => false,        // Comma-separated list of IDs to exclude.
			'in'               => false,        // Comma-separated list of IDs to include.
			'moderation_query' => true,         // Filter to include moderation query.
			// @bbwt-com-start addons-media
			'video'            => false,        // Whether to include videos.
			// @bbwt-com-end addons-media
			'count_total'      => false,
			'status'           => bboss_media_get_published_status(),
		),
		'media_get'
	);

	$media = BBoss_Media::get(
		array(
			'page'             => $r['page'],
			'per_page'         => $r['per_page'],
			'user_id'          => $r['user_id'],
			'activity_id'      => $r['activity_id'],
			'album_id'         => $r['album_id'],
			'group_id'         => $r['group_id'],
			'max'              => $r['max'],
			'sort'             => $r['sort'],
			'order_by'         => $r['order_by'],
			'search_terms'     => $r['search_terms'],
			'scope'            => $r['scope'],
			'privacy'          => $r['privacy'],
			'exclude'          => $r['exclude'],
			'in'               => ! empty( $r['include'] ) ? $r['include'] : $r['in'],
			'count_total'      => $r['count_total'],
			'fields'           => $r['fields'],
			'moderation_query' => $r['moderation_query'],
			// @bbwt-com-start addons-media
			'video'            => $r['video'],
			// @bbwt-com-end addons-media
			'status'           => $r['status'],
		)
	);

	/**
	 * Filters the requested media item(s).
	 *
	 * @param BBoss_Media $media Requested media object.
	 * @param array    $r     Arguments used for the media query.
	 *
	 * @since BuddyBoss 1.0.0
	 */
	return apply_filters_ref_array( 'bp_media_get', array( &$media, &$r ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get' ) && ! function_exists( 'bp_media_get' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get()}.
	 *
	 * @deprecated Use bboss_media_get() instead.
	 */
	function bp_media_get( $args = '' ) {
		return bboss_media_get( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Fetch specific media items.
 *
 * @param array|string $args {
 *                           All arguments and defaults are shared with BBoss_Media::get(),
 *                           except for the following:
 *
 * @type string|int|array Single media ID, comma-separated list of IDs,
 *                            or array of IDs.
 * }
 * @return array $activity See BBoss_Media::get() for description.
 * @since BuddyBoss 1.0.0
 *
 * @see   BBoss_Media::get() For more information on accepted arguments.
 */
function bboss_media_get_specific( $args = '' ) {

	$r = bboss_parse_args(
		$args,
		array(
			'media_ids'        => false,      // A single media_id or array of IDs.
			'max'              => false,      // Maximum number of results to return.
			'page'             => 1,          // Page 1 without a per_page will result in no pagination.
			'per_page'         => false,      // Results per page.
			'sort'             => 'DESC',     // Sort ASC or DESC.
			'order_by'         => false,      // Sort ASC or DESC.
			'privacy'          => false,      // privacy to filter.
			'album_id'         => false,      // Album ID.
			'user_id'          => false,      // User ID.
			'moderation_query' => true,
			'count_total'      => false,
			'status'           => bboss_media_get_published_status(),
		),
		'media_get_specific'
	);

	$get_args = array(
		'in'               => $r['media_ids'],
		'max'              => $r['max'],
		'page'             => $r['page'],
		'per_page'         => $r['per_page'],
		'sort'             => $r['sort'],
		'order_by'         => $r['order_by'],
		'privacy'          => $r['privacy'],
		'album_id'         => $r['album_id'],
		'user_id'          => $r['user_id'],
		'moderation_query' => $r['moderation_query'],
		'status'           => $r['status'],
		'count_total'      => $r['count_total'],
	);

	/**
	 * Filters the requested specific media item.
	 *
	 * @param BBoss_Media $media    Requested media object.
	 * @param array    $args     Original passed in arguments.
	 * @param array    $get_args Constructed arguments used with request.
	 *
	 * @since BuddyBoss
	 */
	return apply_filters( 'bp_media_get_specific', BBoss_Media::get( $get_args ), $args, $get_args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_specific' ) && ! function_exists( 'bp_media_get_specific' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_specific()}.
	 *
	 * @deprecated Use bboss_media_get_specific() instead.
	 */
	function bp_media_get_specific( $args = '' ) {
		return bboss_media_get_specific( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add an media item.
 *
 * @param array|string $args         {
 *                                   An array of arguments.
 *
 * @type int|bool      $id           Pass an media ID to update an existing item, or
 *                                       false to create a new item. Default: false.
 * @type int|bool      $blog_id      ID of the blog Default: current blog id.
 * @type int|bool      $attchment_id ID of the attachment Default: false
 * @type int|bool      $user_id      Optional. The ID of the user associated with the activity
 *                                       item. May be set to false or 0 if the item is not related
 *                                       to any user. Default: the ID of the currently logged-in user.
 * @type string        $title        Optional. The title of the media item.
 * @type int           $album_id     Optional. The ID of the associated album.
 * @type int           $group_id     Optional. The ID of a associated group.
 * @type int           $activity_id  Optional. The ID of a associated activity.
 * @type string        $privacy      Optional. Privacy of the media Default: public
 * @type int           $menu_order   Optional. Menu order the media Default: false
 * @type string        $date_created Optional. The GMT time, in Y-m-d h:i:s format, when
 *                                       the item was recorded. Defaults to the current time.
 * @type string        $error_type   Optional. Error type. Either 'bool' or 'wp_error'. Default: 'bool'.
 * }
 * @return WP_Error|bool|int The ID of the media on success. False on error.
 * @since BuddyBoss 1.0.0
 */
function bboss_media_add( $args = '' ) {

	$r = bboss_parse_args(
		$args,
		array(
			'id'            => false,                   // Pass an existing media ID to update an existing entry.
			'blog_id'       => get_current_blog_id(),   // Blog ID.
			'attachment_id' => false,                   // attachment id.
			'user_id'       => bboss_loggedin_user_id(),   // user_id of the uploader.
			'title'         => '',                      // title of media being added.
			'description'   => '',                      // description of media being added.
			'album_id'      => false,                   // Optional: ID of the album.
			'group_id'      => false,                   // Optional: ID of the group.
			'activity_id'   => false,                   // The ID of activity.
			'message_id'    => false,                   // The ID of message.
			'privacy'       => 'public',                // Optional: privacy of the media e.g. public.
			'menu_order'    => 0,                       // Optional:  Menu order.
			'date_created'  => bboss_core_current_time(),  // The GMT time that this media was recorded.
			'error_type'    => 'bool',
			'status'        => bboss_media_get_published_status(),            // status of the media.
		),
		'media_add'
	);

	// Setup media to be added.
	$media                = new BBoss_Media( $r['id'] );
	$media->blog_id       = $r['blog_id'];
	$media->attachment_id = $r['attachment_id'];
	$media->user_id       = (int) $r['user_id'];
	$media->title         = $r['title'];
	$media->description   = wp_filter_nohtml_kses( $r['description'] );
	$media->album_id      = (int) $r['album_id'];
	$media->group_id      = (int) $r['group_id'];
	$media->activity_id   = (int) $r['activity_id'];
	$media->message_id    = (int) $r['message_id'];
	$media->privacy       = $r['privacy'];
	$media->menu_order    = $r['menu_order'];
	$media->date_created  = $r['date_created'];
	$media->error_type    = $r['error_type'];
	$media->status        = $r['status'];

	// groups media always have privacy to `grouponly`.
	if ( ! empty( $media->privacy ) && ( in_array( $media->privacy, array( 'forums', 'message' ), true ) ) ) {
		$media->privacy = $r['privacy'];
	} elseif ( ! empty( $media->group_id ) ) {
		$media->privacy = 'grouponly';
		// `BP_Activity_Activity` is loaded by the activity component and is
		// NOT in the always-on autoload list (src/class-bboss-platform.php). When
		// activity is deactivated via Settings, the class is missing and
		// the unguarded `new` would fatal during a group media upload.
		if ( ! empty( $media->activity_id ) && bboss_is_active( 'activity' ) ) {
			$activity = new BBoss_Activity_Activity( $media->activity_id );
			if ( ! empty( $activity ) && 'activity_comment' === $activity->type ) {
				$media->privacy = $r['privacy'];
			}
		}
	} elseif ( ! empty( $media->album_id ) ) {
		$album = new BBoss_Media_Album( $media->album_id );
		if ( ! empty( $album ) ) {
			$media->privacy = $album->privacy;
		}
	}

	if ( isset( $_POST ) && isset( $_POST['action'] ) && 'groups_get_group_members_send_message' === $_POST['action'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only compares the request action with a fixed string to pick the privacy; nothing else is read from the request.
		$media->privacy = 'message';
	}

	// save media.
	$save = $media->save();

	if ( 'wp_error' === $r['error_type'] && is_wp_error( $save ) ) {
		return $save;
	} elseif ( 'bool' === $r['error_type'] && false === $save ) {
		return false;
	}

	// media is saved for attachment.
	update_post_meta( $media->attachment_id, 'bp_media_saved', true );
	update_post_meta( $media->attachment_id, 'bp_media_id', $media->id );

	/**
	 * Fires at the end of the execution of adding a new media item, before returning the new media item ID.
	 *
	 * @param object $media Media object.
	 *
	 * @since BuddyBoss 1.0.0
	 */
	do_action( 'bp_media_add', $media );

	return $media->id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_add' ) && ! function_exists( 'bp_media_add' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_add()}.
	 *
	 * @deprecated Use bboss_media_add() instead.
	 */
	function bp_media_add( $args = '' ) {
		return bboss_media_add( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Media add handler function
 *
 * @param array  $medias
 * @param string $privacy
 * @param string $content
 * @param int    $group_id
 * @param int    $album_id
 *
 * @return mixed|void
 * @since BuddyBoss 1.2.0
 * @since BuddyBoss 3.6.2 Only adopts the user's own unsaved media uploads.
 */
function bboss_media_add_handler( $medias = array(), $privacy = 'public', $content = '', $group_id = false, $album_id = false ) {
	global $bp_media_upload_count, $bp_media_upload_activity_content;
	$media_ids = array();
	$media_id  = 0;

	$privacy = in_array( $privacy, array_keys( bboss_media_get_visibility_levels() ) ) ? $privacy : 'public';

	if ( ! empty( $medias ) && is_array( $medias ) ) {

		// update count of media for later use.
		$bp_media_upload_count = count( $medias );

		// update the content of medias for later use.
		$bp_media_upload_activity_content = $content;

		// save  media.
		foreach ( $medias as $media ) {

			// Reset per item, so an entry that is skipped (deleted, or not the
			// user's) does not add the previous item's ID again.
			$media_id = 0;

			// Update media if existing.
			if ( ! empty( $media['media_id'] ) ) {
				$bp_media = new BBoss_Media( $media['media_id'] );

				if (
					! empty( $bp_media->id ) &&
					(
						bboss_loggedin_user_id() === $bp_media->user_id ||
						bboss_current_user_can( 'bp_moderate' )
					)
				) {

					if ( bboss_is_active( 'activity' ) ) {
						$obj_activity = new BBoss_Activity_Activity( $bp_media->activity_id );
					}

					$media_id = bboss_media_add(
						array(
							'id'            => $bp_media->id,
							'blog_id'       => $bp_media->blog_id,
							'attachment_id' => $bp_media->attachment_id,
							'user_id'       => $bp_media->user_id,
							'title'         => sanitize_text_field( wp_unslash( $bp_media->title ) ),
							'album_id'      => ! empty( $media['album_id'] ) ? $media['album_id'] : $album_id,
							'group_id'      => ! empty( $media['group_id'] ) ? $media['group_id'] : $group_id,
							'activity_id'   => $bp_media->activity_id,
							'message_id'    => ! empty( $bp_media->message_id ) ? $bp_media->message_id : ( ! empty( $media['message_id'] ) ? $media['message_id'] : 0 ),
							'privacy'       => $bp_media->privacy,
							'menu_order'    => ! empty( $media['menu_order'] ) ? $media['menu_order'] : false,
							'date_created'  => ! empty( $media['date_created'] ) ? $media['date_created'] : $bp_media->date_created,
							'status'        => ! empty( $obj_activity ) && function_exists( 'bboss_get_activity_published_status' ) && bboss_get_activity_published_status() === $obj_activity->status ? bboss_media_get_published_status() : $bp_media->status,
						)
					);
				}
			} else {

				// Check if a media is already saved.
				if ( get_post_meta( $media['id'], 'bp_media_id', true ) ) {
					continue;
				}

				// Only the user's own unsaved upload can become a new media.
				if ( ! bboss_user_can_adopt_attachment( $media['id'] ) ) {
					continue;
				}

				$media_id = bboss_media_add(
					array(
						'attachment_id' => $media['id'],
						'title'         => sanitize_text_field( wp_unslash( $media['name'] ) ),
						'album_id'      => ! empty( $media['album_id'] ) ? $media['album_id'] : $album_id,
						'group_id'      => ! empty( $media['group_id'] ) ? $media['group_id'] : $group_id,
						'message_id'    => ! empty( $media['message_id'] ) ? $media['message_id'] : 0,
						'menu_order'    => ! empty( $media['menu_order'] ) ? $media['menu_order'] : false,
						'privacy'       => ! empty( $media['privacy'] ) && in_array( $media['privacy'], array_merge( array_keys( bboss_media_get_visibility_levels() ), array( 'message' ) ) ) ? $media['privacy'] : $privacy,
						'status'        => ! empty( $media['status'] ) ? $media['status'] : bboss_media_get_published_status(),
						'date_created'  => ! empty( $media['date_created'] ) ? $media['date_created'] : bboss_core_current_time(),
					)
				);
			}

			if ( $media_id ) {
				$media_ids[] = $media_id;
			}
		}
	}

	/**
	 * Fires at the end of the execution of adding saving a media item, before returning the new media items in ajax response.
	 *
	 * @param array $media_ids Media IDs.
	 * @param array $medias    Array of media from POST object or in function parameter.
	 *
	 * @since BuddyBoss 1.2.0
	 */
	return apply_filters( 'bp_media_add_handler', $media_ids, (array) $medias );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_add_handler' ) && ! function_exists( 'bp_media_add_handler' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_add_handler()}.
	 *
	 * @deprecated Use bboss_media_add_handler() instead.
	 */
	function bp_media_add_handler( $medias = array(), $privacy = 'public', $content = '', $group_id = false, $album_id = false ) {
		return bboss_media_add_handler( $medias, $privacy, $content, $group_id, $album_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete media.
 *
 * @param array|string $args To delete specific media items, use
 *                           $args = array( 'id' => $ids ); Otherwise, to use
 *                           filters for item deletion, the argument format is
 *                           the same as BBoss_Media::get().
 *                           See that method for a description.
 * @param bool         $from Context of deletion from. ex. attachment, activity etc.
 *
 * @return bool|int The ID of the media on success. False on error.
 * @since BuddyBoss 1.2.0
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_media_delete( $args = '', $from = false ) {

	// Pass one or more the of following variables to delete by those variables.
	$args = bboss_parse_args(
		$args,
		array(
			'id'            => false,
			'blog_id'       => false,
			'attachment_id' => false,
			'user_id'       => false,
			'title'         => false,
			'album_id'      => false,
			'activity_id'   => false,
			'group_id'      => false,
			'privacy'       => false,
			'date_created'  => false,
			'status'        => false,
		)
	);

	/**
	 * Fires before an media item proceeds to be deleted.
	 *
	 * @param array $args Array of arguments to be used with the media deletion.
	 *
	 * @since BuddyBoss 1.2.0
	 */
	do_action( 'bp_before_media_delete', $args );

	$media_ids_deleted = BBoss_Media::delete( $args, $from );
	if ( empty( $media_ids_deleted ) ) {
		return false;
	}

	/**
	 * Fires after the media item has been deleted.
	 *
	 * @param array $args Array of arguments used with the media deletion.
	 *
	 * @since BuddyBoss 1.2.0
	 */
	do_action( 'bp_media_delete', $args );

	/**
	 * Fires after the media item has been deleted.
	 *
	 * @param array $media_ids_deleted Array of affected media item IDs.
	 *
	 * @since BuddyBoss 1.2.0
	 */
	do_action( 'bp_media_deleted_medias', $media_ids_deleted );

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_delete' ) && ! function_exists( 'bp_media_delete' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_delete()}.
	 *
	 * @deprecated Use bboss_media_delete() instead.
	 */
	function bp_media_delete( $args = '', $from = false ) {
		return bboss_media_delete( $args, $from );
	}
}
// @bbwt-com-end compat-layer


/**
 * Completely remove a user's media data.
 *
 * @param int $user_id ID of the user whose media is being deleted.
 *
 * @return bool
 * @since BuddyBoss 1.2.0
 */
function bboss_media_remove_all_user_data( $user_id = 0 ) {
	if ( empty( $user_id ) ) {
		return false;
	}

	// Clear the user's albums from the sitewide stream and clear their media tables.
	bboss_album_delete( array( 'user_id' => $user_id ) );

	// Clear the user's media from the sitewide stream and clear their media tables.
	bboss_media_delete( array( 'user_id' => $user_id ) );

	/**
	 * Fires after the removal of all of a user's media data.
	 *
	 * @param int $user_id ID of the user being deleted.
	 *
	 * @since BuddyBoss 1.2.0
	 */
	do_action( 'bp_media_remove_all_user_data', $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_remove_all_user_data' ) && ! function_exists( 'bp_media_remove_all_user_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_remove_all_user_data()}.
	 *
	 * @deprecated Use bboss_media_remove_all_user_data() instead.
	 */
	function bp_media_remove_all_user_data( $user_id = 0 ) {
		return bboss_media_remove_all_user_data( $user_id );
	}
}
// @bbwt-com-end compat-layer


add_action( 'wpmu_delete_user', 'bp_media_remove_all_user_data' );
add_action( 'delete_user', 'bp_media_remove_all_user_data' );

/**
 * Get media visibility levels out of the $bp global.
 *
 * @return array
 * @since BuddyBoss 1.2.3
 */
function bboss_media_get_visibility_levels() {

	/**
	 * Filters the media visibility levels out of the $bp global.
	 *
	 * @param array $visibility_levels Array of visibility levels.
	 *
	 * @since BuddyBoss 1.2.3
	 */
	return apply_filters( 'bp_media_get_visibility_levels', bboss()->media->visibility_levels );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_visibility_levels' ) && ! function_exists( 'bp_media_get_visibility_levels' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_visibility_levels()}.
	 *
	 * @deprecated Use bboss_media_get_visibility_levels() instead.
	 */
	function bp_media_get_visibility_levels() {
		return bboss_media_get_visibility_levels();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the media activity.
 *
 * @param         $activity_id
 *
 * @return object|boolean The media activity object or false.
 * @global object $media_template {@link BBoss_Media_Template}
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_media_get_media_activity( $activity_id ) {

	if ( ! bboss_is_active( 'activity' ) ) {
		return false;
	}

	$result = bboss_activity_get(
		array(
			'in' => $activity_id,
		)
	);

	if ( empty( $result['activities'][0] ) ) {
		return false;
	}

	/**
	 * Filters the media activity object being displayed.
	 *
	 * @param object $activity The media activity.
	 *
	 * @since BuddyBoss 1.0.0
	 */
	return apply_filters( 'bp_media_get_media_activity', $result['activities'][0] );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_media_activity' ) && ! function_exists( 'bp_media_get_media_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_media_activity()}.
	 *
	 * @deprecated Use bboss_media_get_media_activity() instead.
	 */
	function bp_media_get_media_activity( $activity_id ) {
		return bboss_media_get_media_activity( $activity_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the media count of a user.
 *
 * @return int media count of the user.
 * @since BuddyBoss 1.0.0
 */
function bboss_media_get_total_media_count() {

	add_filter( 'bp_ajax_querystring', 'bp_media_object_template_results_media_personal_scope', 20 );
	bboss_has_media( bboss_ajax_querystring( 'media' ) );
	$count = $GLOBALS['media_template']->total_media_count;
	remove_filter( 'bp_ajax_querystring', 'bp_media_object_template_results_media_personal_scope', 20 );

	/**
	 * Filters the total media count for a given user.
	 *
	 * @param int $count Total media count for a given user.
	 *
	 * @since BuddyBoss 1.0.0
	 */
	return apply_filters( 'bp_media_get_total_media_count', (int) $count );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_total_media_count' ) && ! function_exists( 'bp_media_get_total_media_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_total_media_count()}.
	 *
	 * @deprecated Use bboss_media_get_total_media_count() instead.
	 */
	function bp_media_get_total_media_count() {
		return bboss_media_get_total_media_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the album count of a user.
 *
 * @since BuddyBoss 2.8.10
 *
 * @return int album count of the user.
 */
function bboss_media_get_total_album_count() {

	add_filter( 'bp_ajax_querystring', 'bp_media_object_template_results_media_personal_scope', 20 );
	bboss_has_albums( bboss_ajax_querystring( 'albums' ) );
	global $media_album_template;
	$count = $media_album_template->total_album_count;
	remove_filter( 'bp_ajax_querystring', 'bp_media_object_template_results_media_personal_scope', 20 );

	/**
	 * Filters the total media album count for a given user.
	 *
	 * @since BuddyBoss 2.8.10
	 *
	 * @param int $count Total media album count for a given user.
	 */
	return apply_filters( 'bb_media_get_total_album_count', (int) $count );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_total_album_count' ) && ! function_exists( 'bb_media_get_total_album_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_total_album_count()}.
	 *
	 * @deprecated Use bboss_media_get_total_album_count() instead.
	 */
	function bb_media_get_total_album_count() {
		return bboss_media_get_total_album_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the groups media count of a given user.
 *
 * @return int media count of the user.
 * @since BuddyBoss .3.6
 */
function bboss_media_get_user_total_group_media_count() {

	add_filter( 'bp_ajax_querystring', 'bp_media_object_template_results_media_groups_scope', 20 );
	bboss_has_media( bboss_ajax_querystring( 'groups' ) );
	$count = $GLOBALS['media_template']->total_media_count;
	remove_filter( 'bp_ajax_querystring', 'bp_media_object_template_results_media_groups_scope', 20 );

	/**
	 * Filters the total groups media count for a given user.
	 *
	 * @param int $count Total media count for a given user.
	 *
	 * @since BuddyBoss 1.4.0
	 */
	return apply_filters( 'bp_media_get_user_total_group_media_count', (int) $count );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_user_total_group_media_count' ) && ! function_exists( 'bp_media_get_user_total_group_media_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_user_total_group_media_count()}.
	 *
	 * @deprecated Use bboss_media_get_user_total_group_media_count() instead.
	 */
	function bp_media_get_user_total_group_media_count() {
		return bboss_media_get_user_total_group_media_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the media count of a given group.
 *
 * @param int $group_id ID of the group whose media are being counted.
 *
 * @return int media count of the group.
 * @since BuddyBoss 1.0.0
 */
function bboss_media_get_total_group_media_count( $group_id = 0 ) {
	if ( empty( $group_id ) && bboss_get_current_group_id() ) {
		$group_id = bboss_get_current_group_id();
	}

	$count = wp_cache_get( 'bp_total_media_for_group_' . $group_id, 'bp' );

	if ( false === $count ) {
		$count = BBoss_Media::total_group_media_count( $group_id );
		wp_cache_set( 'bp_total_media_for_group_' . $group_id, $count, 'bp' );
	}

	/**
	 * Filters the total media count for a given group.
	 *
	 * @param int $count Total media count for a given group.
	 *
	 * @since BuddyBoss 1.0.0
	 */
	return apply_filters( 'bp_media_get_total_group_media_count', (int) $count );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_total_group_media_count' ) && ! function_exists( 'bp_media_get_total_group_media_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_total_group_media_count()}.
	 *
	 * @deprecated Use bboss_media_get_total_group_media_count() instead.
	 */
	function bp_media_get_total_group_media_count( $group_id = 0 ) {
		return bboss_media_get_total_group_media_count( $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the album count of a given group.
 *
 * @param int $group_id ID of the group whose album are being counted.
 *
 * @return int album count of the group.
 * @since BuddyBoss 1.2.0
 */
function bboss_media_get_total_group_album_count( $group_id = 0 ) {
	if ( false === bboss_is_active( 'groups' ) ) {
		return 0;
	}

	if ( empty( $group_id ) && bboss_get_current_group_id() ) {
		$group_id = bboss_get_current_group_id();
	}

	$count = wp_cache_get( 'bp_total_album_for_group_' . $group_id, 'bp' );

	if ( false === $count ) {
		$count = BBoss_Media_Album::total_group_album_count( $group_id );
		wp_cache_set( 'bp_total_album_for_group_' . $group_id, $count, 'bp' );
	}

	/**
	 * Filters the total album count for a given group.
	 *
	 * @param int $count Total album count for a given group.
	 *
	 * @since BuddyBoss 1.2.0
	 */
	return apply_filters( 'bp_media_get_total_group_album_count', (int) $count );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_total_group_album_count' ) && ! function_exists( 'bp_media_get_total_group_album_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_total_group_album_count()}.
	 *
	 * @deprecated Use bboss_media_get_total_group_album_count() instead.
	 */
	function bp_media_get_total_group_album_count( $group_id = 0 ) {
		return bboss_media_get_total_group_album_count( $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get album counts including total, media, and video counts.
 *
 * @since BuddyBoss 2.20.0
 *
 * @param int $album_id Album ID.
 * @param int $group_id Optional. Group ID if this is a group album.
 *
 * @return array Array containing album_total_count, album_media_count, and album_video_count.
 */
function bboss_media_get_album_counts( $album_id = 0, $group_id = 0 ) {
	$counts = array(
		'album_total_count' => 0,
		'album_media_count' => 0,
		// @bbwt-com-start addons-media
		'album_video_count' => 0,
		// @bbwt-com-end addons-media
	);

	if ( empty( $album_id ) ) {
		return $counts;
	}

	// Use bp_media_get to get both photo and video counts efficiently.
	$media_args = array(
		'album_id'    => $album_id,
		'count_total' => true,
		// @bbwt-com-start addons-media
		'video'       => bboss_is_active( 'video' ),
		// @bbwt-com-end addons-media
		'per_page'    => 1,
	);

	if ( ! empty( $group_id ) ) {
		$media_args['group_id'] = $group_id;
	}

	$media_data = bboss_media_get( $media_args );

	if ( ! empty( $media_data ) ) {
		$counts['album_media_count'] = isset( $media_data['total'] ) ? (int) $media_data['total'] : 0;
		$counts['album_total_count'] = $counts['album_media_count'];
		// @bbwt-com-start addons-media
		$counts['album_video_count']  = isset( $media_data['total_video'] ) ? (int) $media_data['total_video'] : 0;
		$counts['album_total_count'] += $counts['album_video_count'];
		// @bbwt-com-end addons-media
	}

	/**
	 * Filters the album counts.
	 *
	 * @since BuddyBoss 2.20.0
	 *
	 * @param array $counts   Array of counts (album_total_count, album_media_count, album_video_count).
	 * @param int   $album_id Album ID.
	 * @param int   $group_id Group ID.
	 */
	return apply_filters( 'bb_media_get_album_counts', $counts, $album_id, $group_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_album_counts' ) && ! function_exists( 'bb_media_get_album_counts' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_album_counts()}.
	 *
	 * @deprecated Use bboss_media_get_album_counts() instead.
	 */
	function bb_media_get_album_counts( $album_id = 0, $group_id = 0 ) {
		return bboss_media_get_album_counts( $album_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the total media count in your BP instance.
 *
 * @return int Media count.
 * @since BuddyBoss 1.0.0
 */
function bboss_get_total_media_count() {

	add_filter( 'bp_ajax_querystring', 'bp_media_object_results_media_all_scope', 20 );
	bboss_has_media( bboss_ajax_querystring( 'media' ) );
	remove_filter( 'bp_ajax_querystring', 'bp_media_object_results_media_all_scope', 20 );
	$count = $GLOBALS['media_template']->total_media_count;

	/**
	 * Filters the total number of media.
	 *
	 * @param int $count Total number of media.
	 *
	 * @since BuddyBoss 1.0.0
	 */
	return apply_filters( 'bp_get_total_media_count', (int) $count );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_total_media_count' ) && ! function_exists( 'bp_get_total_media_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_total_media_count()}.
	 *
	 * @deprecated Use bboss_get_total_media_count() instead.
	 */
	function bp_get_total_media_count() {
		return bboss_get_total_media_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Media results all scope.
 *
 * @since BuddyBoss 1.1.9
 */
function bboss_media_object_results_media_all_scope( $querystring ) {
	$querystring = bboss_parse_args( $querystring );

	$querystring['scope'] = 'all';

	$querystring['page']        = 1;
	$querystring['per_page']    = 1;
	$querystring['user_id']     = 0;
	$querystring['count_total'] = true;

	return http_build_query( $querystring );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_object_results_media_all_scope' ) && ! function_exists( 'bp_media_object_results_media_all_scope' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_object_results_media_all_scope()}.
	 *
	 * @deprecated Use bboss_media_object_results_media_all_scope() instead.
	 */
	function bp_media_object_results_media_all_scope( $querystring ) {
		return bboss_media_object_results_media_all_scope( $querystring );
	}
}
// @bbwt-com-end compat-layer


/**
 * Object template results media personal scope.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_media_object_template_results_media_personal_scope( $querystring ) {
	$querystring = bboss_parse_args( $querystring );

	$querystring['scope']       = 'personal';
	$querystring['page']        = 1;
	$querystring['per_page']    = '1';
	$querystring['user_id']     = ( bboss_displayed_user_id() ) ? bboss_displayed_user_id() : bboss_loggedin_user_id();
	$querystring['count_total'] = true;

	return http_build_query( $querystring );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_object_template_results_media_personal_scope' ) && ! function_exists( 'bp_media_object_template_results_media_personal_scope' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_object_template_results_media_personal_scope()}.
	 *
	 * @deprecated Use bboss_media_object_template_results_media_personal_scope() instead.
	 */
	function bp_media_object_template_results_media_personal_scope( $querystring ) {
		return bboss_media_object_template_results_media_personal_scope( $querystring );
	}
}
// @bbwt-com-end compat-layer


/**
 * Object template results media groups scope.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_media_object_template_results_media_groups_scope( $querystring ) {
	$querystring = bboss_parse_args( $querystring );

	$querystring['scope']       = 'groups';
	$querystring['page']        = 1;
	$querystring['per_page']    = 1;
	$querystring['user_id']     = false;
	$querystring['count_total'] = true;

	return http_build_query( $querystring );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_object_template_results_media_groups_scope' ) && ! function_exists( 'bp_media_object_template_results_media_groups_scope' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_object_template_results_media_groups_scope()}.
	 *
	 * @deprecated Use bboss_media_object_template_results_media_groups_scope() instead.
	 */
	function bp_media_object_template_results_media_groups_scope( $querystring ) {
		return bboss_media_object_template_results_media_groups_scope( $querystring );
	}
}
// @bbwt-com-end compat-layer


// ******************** Albums *********************/
/**
 * Retrieve an album or albums.
 *
 * The bboss_album_get() function shares all arguments with BBoss_Media_Album::get().
 * The following is a list of bboss_album_get() parameters that have different
 * default values from BBoss_Media_Album::get() (value in parentheses is
 * the default for the bboss_album_get()).
 *   - 'per_page' (false)
 *
 * @param array|string $args See BBoss_Media_Album::get() for description.
 *
 * @return array $activity See BBoss_Media_Album::get() for description.
 * @since BuddyBoss 1.0.0
 *
 * @see   BBoss_Media_Album::get() For more information on accepted arguments
 *      and the format of the returned value.
 */
function bboss_album_get( $args = '' ) {

	$r = bboss_parse_args(
		$args,
		array(
			'max'              => false,            // Maximum number of results to return.
			'fields'           => 'all',
			'page'             => 1,                // Page 1 without a per_page will result in no pagination.
			'per_page'         => false,            // results per page.
			'sort'             => 'DESC',           // sort ASC or DESC.
			'search_terms'     => false,            // Pass search terms as a string.
			'exclude'          => false,            // Comma-separated list of activity IDs to exclude.
			// want to limit the query.
			'user_id'          => false,
			'group_id'         => false,
			'privacy'          => false,            // privacy of album.
			'count_total'      => false,
			'moderation_query' => true,             // Filter for exclude moderation query.
		),
		'album_get'
	);

	$album = BBoss_Media_Album::get(
		array(
			'page'             => $r['page'],
			'per_page'         => $r['per_page'],
			'user_id'          => $r['user_id'],
			'group_id'         => $r['group_id'],
			'privacy'          => $r['privacy'],
			'max'              => $r['max'],
			'sort'             => $r['sort'],
			'search_terms'     => $r['search_terms'],
			'exclude'          => $r['exclude'],
			'count_total'      => $r['count_total'],
			'fields'           => $r['fields'],
			'moderation_query' => $r['moderation_query'],
		)
	);

	/**
	 * Filters the requested album item(s).
	 *
	 * @param BBoss_Media $album Requested media object.
	 * @param array    $r     Arguments used for the album query.
	 *
	 * @since BuddyBoss 1.0.0
	 */
	return apply_filters_ref_array( 'bp_album_get', array( &$album, &$r ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_album_get' ) && ! function_exists( 'bp_album_get' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_album_get()}.
	 *
	 * @deprecated Use bboss_album_get() instead.
	 */
	function bp_album_get( $args = '' ) {
		return bboss_album_get( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Fetch specific albums.
 *
 * @param array|string $args {
 *                           All arguments and defaults are shared with BBoss_Media_Album::get(),
 *                           except for the following:
 *
 * @type string|int|array Single album ID, comma-separated list of IDs,
 *                            or array of IDs.
 * }
 * @return array $albums See BBoss_Media_Album::get() for description.
 * @since BuddyBoss 1.0.0
 *
 * @see   BBoss_Media_Album::get() For more information on accepted arguments.
 */
function bboss_album_get_specific( $args = '' ) {

	$r = bboss_parse_args(
		$args,
		array(
			'album_ids'         => false,      // A single album id or array of IDs.
			'max'               => false,      // Maximum number of results to return.
			'page'              => 1,          // Page 1 without a per_page will result in no pagination.
			'per_page'          => false,      // Results per page.
			'sort'              => 'DESC',     // Sort ASC or DESC
			'update_meta_cache' => true,
			'count_total'       => false,
		),
		'media_get_specific'
	);

	$get_args = array(
		'in'          => $r['album_ids'],
		'max'         => $r['max'],
		'page'        => $r['page'],
		'per_page'    => $r['per_page'],
		'sort'        => $r['sort'],
		'count_total' => $r['count_total'],
	);

	/**
	 * Filters the requested specific album item.
	 *
	 * @param BBoss_Media $album    Requested media object.
	 * @param array    $args     Original passed in arguments.
	 * @param array    $get_args Constructed arguments used with request.
	 *
	 * @since BuddyBoss
	 */
	return apply_filters( 'bp_album_get_specific', BBoss_Media_Album::get( $get_args ), $args, $get_args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_album_get_specific' ) && ! function_exists( 'bp_album_get_specific' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_album_get_specific()}.
	 *
	 * @deprecated Use bboss_album_get_specific() instead.
	 */
	function bp_album_get_specific( $args = '' ) {
		return bboss_album_get_specific( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add album item.
 *
 * @param array|string $args         {
 *                                   An array of arguments.
 *
 * @type int|bool      $id           Pass an activity ID to update an existing item, or
 *                                       false to create a new item. Default: false.
 * @type int|bool      $user_id      Optional. The ID of the user associated with the album
 *                                       item. May be set to false or 0 if the item is not related
 *                                       to any user. Default: the ID of the currently logged-in user.
 * @type int           $group_id     Optional. The ID of the associated group.
 * @type string        $title        The title of album.
 * @type string        $privacy      The privacy of album.
 * @type string        $date_created Optional. The GMT time, in Y-m-d h:i:s format, when
 *                                       the item was recorded. Defaults to the current time.
 * @type string        $error_type   Optional. Error type. Either 'bool' or 'wp_error'. Default: 'bool'.
 * }
 * @return WP_Error|bool|int The ID of the album on success. False on error.
 * @since BuddyBoss 1.0.0
 */
function bboss_album_add( $args = '' ) {

	$r = bboss_parse_args(
		$args,
		array(
			'id'           => false,                  // Pass an existing album ID to update an existing entry.
			'user_id'      => bboss_loggedin_user_id(),  // User ID.
			'group_id'     => false,                  // attachment id.
			'title'        => '',                     // title of album being added.
			'privacy'      => 'public',               // Optional: privacy of the media e.g. public.
			'date_created' => bboss_core_current_time(), // The GMT time that this media was recorded.
			'error_type'   => 'bool',
		),
		'album_add'
	);

	// Setup media to be added.
	$album               = new BBoss_Media_Album( $r['id'] );
	$album->user_id      = (int) $r['user_id'];
	$album->group_id     = (int) $r['group_id'];
	$album->title        = $r['title'];
	$album->privacy      = $r['privacy'];
	$album->date_created = $r['date_created'];
	$album->error_type   = $r['error_type'];

	if ( ! empty( $album->group_id ) ) {
		$album->privacy = 'grouponly';
	}

	$save = $album->save();

	if ( 'wp_error' === $r['error_type'] && is_wp_error( $save ) ) {
		return $save;
	} elseif ( 'bool' === $r['error_type'] && false === $save ) {
		return false;
	}

	/**
	 * Fires at the end of the execution of adding a new album item, before returning the new album item ID.
	 *
	 * @param object $album Album object.
	 *
	 * @since BuddyBoss 1.0.0
	 */
	do_action( 'bp_album_add', $album );

	return $album->id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_album_add' ) && ! function_exists( 'bp_album_add' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_album_add()}.
	 *
	 * @deprecated Use bboss_album_add() instead.
	 */
	function bp_album_add( $args = '' ) {
		return bboss_album_add( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete album item.
 *
 * @param array|string $args To delete specific album items, use
 *                           $args = array( 'id' => $ids ); Otherwise, to use
 *                           filters for item deletion, the argument format is
 *                           the same as BBoss_Media_Album::get().
 *                           See that method for a description.
 *
 * @return bool True on Success. False on error.
 * @since BuddyBoss 1.0.0
 */
function bboss_album_delete( $args ) {

	// Pass one or more the of following variables to delete by those variables.
	$args = bboss_parse_args(
		$args,
		array(
			'id'           => false,
			'user_id'      => false,
			'group_id'     => false,
			'date_created' => false,
		)
	);

	/**
	 * Fires before an album item proceeds to be deleted.
	 *
	 * @param array $args Array of arguments to be used with the album deletion.
	 *
	 * @since BuddyBoss 1.2.0
	 */
	do_action( 'bp_before_album_delete', $args );

	$album_ids_deleted = BBoss_Media_Album::delete( $args );
	if ( empty( $album_ids_deleted ) ) {
		return false;
	}

	/**
	 * Fires after the album item has been deleted.
	 *
	 * @param array $args Array of arguments used with the album deletion.
	 *
	 * @since BuddyBoss 1.2.0
	 */
	do_action( 'bp_album_delete', $args );

	/**
	 * Fires after the album item has been deleted.
	 *
	 * @param array $album_ids_deleted Array of affected album item IDs.
	 *
	 * @since BuddyBoss 1.2.0
	 */
	do_action( 'bp_albums_deleted_albums', $album_ids_deleted );

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_album_delete' ) && ! function_exists( 'bp_album_delete' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_album_delete()}.
	 *
	 * @deprecated Use bboss_album_delete() instead.
	 */
	function bp_album_delete( $args ) {
		return bboss_album_delete( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Fetch a single album object.
 *
 * When calling up a album object, you should always use this function instead
 * of instantiating BBoss_Media_Album directly, so that you will inherit cache
 * support and pass through the albums_get_album filter.
 *
 * @param int $album_id ID of the album.
 *
 * @return BBoss_Media_Album $album The album object.
 * @since BuddyBoss 1.0.0
 */
function bboss_albums_get_album( $album_id ) {

	$album = new BBoss_Media_Album( $album_id );

	/**
	 * Filters a single album object.
	 *
	 * @param BBoss_Media_Album $album Single album object.
	 *
	 * @since BuddyBoss 1.0.0
	 */
	$bb_filtered_value = apply_filters( 'bboss_albums_get_album', $album );
	// @bbwt-com-start legacy-hook-names
	$bb_filtered_value = apply_filters( 'albums_get_album', $bb_filtered_value );
	// @bbwt-com-end legacy-hook-names
	return $bb_filtered_value;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_albums_get_album' ) && ! function_exists( 'albums_get_album' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_albums_get_album()}.
	 *
	 * @deprecated Use bboss_albums_get_album() instead.
	 */
	function albums_get_album( $album_id ) {
		return bboss_albums_get_album( $album_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check album access for current user or guest
 *
 * @param $album_id
 *
 * @return bool
 * @since BuddyBoss 1.0.0
 */
function bboss_albums_check_album_access( $album_id ) {

	$album = bboss_albums_get_album( $album_id );

	if ( ! empty( $album->group_id ) ) {
		return false;
	}

	if ( ! empty( $album->privacy ) ) {

		if ( 'public' == $album->privacy ) {
			return true;
		}

		if ( 'loggedin' == $album->privacy && is_user_logged_in() ) {
			return true;
		}

		if ( bboss_is_active( 'friends' ) && is_user_logged_in() && 'friends' == $album->privacy && bboss_friends_check_friendship( get_current_user_id(), $album->user_id ) ) {
			return true;
		}

		if ( bboss_is_my_profile() && $album->user_id == bboss_loggedin_user_id() && 'onlyme' == $album->privacy ) {
			return true;
		}
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_albums_check_album_access' ) && ! function_exists( 'albums_check_album_access' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_albums_check_album_access()}.
	 *
	 * @deprecated Use bboss_albums_check_album_access() instead.
	 */
	function albums_check_album_access( $album_id ) {
		return bboss_albums_check_album_access( $album_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete orphaned attachments uploaded
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_media_delete_orphaned_attachments() {

	/**
	 * Removed the WP_Query because it's conflicting with other plugins which hare using non-standard way using the
	 * pre_get_posts & ajax_query_attachments_args hook & filter and it's getting all the media ids and it will remove
	 * all the media from Media Library.
	 *
	 * @since BuddyBoss 1.7.6
	 */
	global $wpdb;
	$six_hours_ago_timestamp = strtotime( '-6 hours', current_time( 'timestamp', 1 ) );
	$six_hours_ago           = gmdate( 'Y-m-d H:i:s', $six_hours_ago_timestamp );

	// Table names from $wpdb; the cut-off date bound as %s.
	$media_wp_query_posts = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT {$wpdb->posts}.ID
				FROM {$wpdb->posts}
				LEFT JOIN {$wpdb->postmeta} ON ( {$wpdb->posts}.ID = {$wpdb->postmeta}.post_id )
				LEFT JOIN {$wpdb->postmeta} AS mt1
					ON ( {$wpdb->posts}.ID = mt1.post_id AND mt1.meta_key = 'bb_media_draft' )
					WHERE 1=1 AND
						( {$wpdb->posts}.post_date_gmt < %s ) AND
						(
							(
								{$wpdb->postmeta}.meta_key = 'bp_media_saved' AND
								{$wpdb->postmeta}.meta_value = '0'
							) AND
							mt1.post_id IS NULL
						) AND
						{$wpdb->posts}.post_type = 'attachment' AND
						( {$wpdb->posts}.post_status = 'inherit' )
				GROUP BY {$wpdb->posts}.ID
				ORDER BY {$wpdb->posts}.post_date DESC",
			$six_hours_ago
		)
	);

	if ( ! empty( $media_wp_query_posts ) ) {
		foreach ( $media_wp_query_posts as $post_id ) {
			wp_delete_attachment( $post_id, true );
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_delete_orphaned_attachments' ) && ! function_exists( 'bp_media_delete_orphaned_attachments' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_delete_orphaned_attachments()}.
	 *
	 * @deprecated Use bboss_media_delete_orphaned_attachments() instead.
	 */
	function bp_media_delete_orphaned_attachments() {
		return bboss_media_delete_orphaned_attachments();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start legacy-fallbacks
/**
 * Download an image from the specified URL and attach it to a post.
 *
 * @param string $file The URL of the image to download
 *
 * @return int|void
 * @since BuddyBoss 1.0.0
 */
function bboss_media_sideload_attachment( $file ) {
	if ( empty( $file ) ) {
		return;
	}

	// Set variables for storage, fix file filename for query strings.
	preg_match( '/[^\?]+\.(jpe?g|jpe|gif|png|svg|bmp|mp4)\b/i', $file, $matches );
	$file_array = array();

	if ( empty( $matches ) ) {
		return;
	}

	$file_array['name'] = basename( $matches[0] );

	// Download file to temp location.
	$server_protocol = isset( $_SERVER['SERVER_PROTOCOL'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_PROTOCOL'] ) ) : 'HTTP/1.1';
	$protocol        = strtolower( substr( $server_protocol, 0, strpos( $server_protocol, '/' ) ) );
	$file            = preg_replace( '/^:*?\/\//', $protocol . '://', $file );

	if ( ! function_exists( 'download_url' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	$file_array['tmp_name'] = download_url( $file );

	// If error storing temporarily, return the error.
	if ( is_wp_error( $file_array['tmp_name'] ) ) {
		return;
	}

	// Do the validation and storage stuff.
	$id = bboss_media_handle_sideload( $file_array );

	// If error storing permanently, unlink.
	if ( is_wp_error( $id ) ) {
		return;
	}

	return $id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_sideload_attachment' ) && ! function_exists( 'bp_media_sideload_attachment' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_sideload_attachment()}.
	 *
	 * @deprecated Use bboss_media_sideload_attachment() instead.
	 */
	function bp_media_sideload_attachment( $file ) {
		return bboss_media_sideload_attachment( $file );
	}
}
// @bbwt-com-end compat-layer


/**
 * This handles a sideloaded file in the same way as an uploaded file is handled by {@link media_handle_upload()}
 *
 * @param array $file_array Array similar to a {@link $_FILES} upload array
 * @param array $post_data  allows you to overwrite some of the attachment
 *
 * @return int|object The ID of the attachment or a WP_Error on failure
 * @since BuddyBoss 1.0.0
 */
function bboss_media_handle_sideload( $file_array, $post_data = array() ) {

	$overrides = array( 'test_form' => false );

	$time = current_time( 'mysql' );
	if ( $post = get_post() ) {
		if ( substr( $post->post_date, 0, 4 ) > 0 ) {
			$time = $post->post_date;
		}
	}

	if ( ! function_exists( 'wp_handle_sideload' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	$file = wp_handle_sideload( $file_array, $overrides, $time );
	if ( isset( $file['error'] ) ) {
		return new WP_Error( 'upload_error', $file['error'] );
	}

	$url     = $file['url'];
	$type    = $file['type'];
	$file    = $file['file'];
	$title   = preg_replace( '/\.[^.]+$/', '', basename( $file ) );
	$content = '';

	// Use image exif/iptc data for title and caption defaults if possible.
	if ( ! function_exists( 'wp_read_image_metadata' ) ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
	}
	if ( $image_meta = @wp_read_image_metadata( $file ) ) {
		if ( trim( $image_meta['title'] ) && ! is_numeric( sanitize_title( $image_meta['title'] ) ) ) {
			$title = $image_meta['title'];
		}
		if ( trim( $image_meta['caption'] ) ) {
			$content = $image_meta['caption'];
		}
	}

	if ( isset( $desc ) ) {
		$title = $desc;
	}

	// Construct the attachment array.
	$attachment = array_merge(
		array(
			'post_mime_type' => $type,
			'guid'           => $url,
			'post_title'     => $title,
			'post_content'   => $content,
		),
		$post_data
	);

	// This should never be set as it would then overwrite an existing attachment.
	if ( isset( $attachment['ID'] ) ) {
		unset( $attachment['ID'] );
	}

	// Save the attachment metadata.
	$id = wp_insert_attachment( $attachment, $file );

	if ( ! is_wp_error( $id ) ) {
		// wp_generate_attachment_metadata() calls wp_read_video_metadata() for the .mp4 files that bp_media_sideload_attachment() accepts.
		if ( ! function_exists( 'wp_read_video_metadata' ) ) {
			require_once ABSPATH . 'wp-admin/includes/media.php';
		}
		if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	}

	return $id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_handle_sideload' ) && ! function_exists( 'bp_media_handle_sideload' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_handle_sideload()}.
	 *
	 * @deprecated Use bboss_media_handle_sideload() instead.
	 */
	function bp_media_handle_sideload( $file_array, $post_data = array() ) {
		return bboss_media_handle_sideload( $file_array, $post_data );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end legacy-fallbacks

/**
 * Import BuddyBoss Media plugin db tables into Media Component
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_media_import_buddyboss_media_tables() {
	global $wpdb;
	global $bp;

	$buddyboss_media_table        = $bp->table_prefix . 'buddyboss_media';
	$buddyboss_media_albums_table = $bp->table_prefix . 'buddyboss_media_albums';

	$total_media  = $wpdb->get_var( "SELECT COUNT(*) FROM {$buddyboss_media_table}" );
	$total_albums = $wpdb->get_var( "SELECT COUNT(*) FROM {$buddyboss_media_albums_table}" );

	update_option( 'bp_media_import_total_media', $total_media );
	update_option( 'bp_media_import_total_albums', $total_albums );

	$albums_done      = get_option( 'bp_media_import_albums_done', 0 );
	$run_albums_query = $albums_done != $total_albums;

	if ( $run_albums_query ) {

		$albums = $wpdb->get_results( "SELECT * FROM {$buddyboss_media_albums_table} LIMIT 100 OFFSET {$albums_done}" );

		$album_ids = get_option( 'bp_media_import_albums_ids', array() );

		if ( ! empty( $albums ) ) {

			$albums_count = (int) $albums_done;
			foreach ( $albums as $album ) {

				$user_id      = ! empty( $album->user_id ) ? $album->user_id : false;
				$group_id     = ! empty( $album->group_id ) ? $album->group_id : false;
				$title        = ! empty( $album->title ) ? $album->title : '';
				$date_created = ! empty( $album->date_created ) ? $album->date_created : bboss_core_current_time();

				$album_args = array(
					'user_id'      => $user_id,
					'title'        => $title,
					'group_id'     => $group_id,
					'date_created' => $date_created,
				);

				if ( ! empty( $album->privacy ) ) {
					if ( 'private' == $album->privacy ) {
						$privacy = 'onlyme';
					} elseif ( 'members' == $album->privacy ) {
						$privacy = 'loggedin';
					} else {
						$privacy = $album->privacy;
					}
				} else {
					$privacy = 'public';
				}

				$album_args['privacy'] = $privacy;

				$album_id = bboss_album_add( $album_args );

				if ( ! empty( $album_id ) ) {
					$album_ids[ $album_id ] = $album->id;
				}

				$albums_count ++;

				update_option( 'bp_media_import_albums_done', $albums_count );
			}
		}
		update_option( 'bp_media_import_albums_ids', $album_ids );
	}

	if ( ! $run_albums_query ) {

		$media_done         = get_option( 'bp_media_import_media_done', 0 );
		$album_ids          = get_option( 'bp_media_import_albums_ids', array() );
		$imported_media_ids = get_option( 'bp_media_import_media_ids', array() );

		$medias = $wpdb->get_results( "SELECT * FROM {$buddyboss_media_table} LIMIT 100 OFFSET {$media_done}" );

		if ( ! empty( $medias ) ) {

			$activity_ids = array();
			$media_done   = (int) $media_done;

			foreach ( $medias as $media ) {

				$attachment_id = ! empty( $media->media_id ) ? $media->media_id : false;
				$user_id       = ! empty( $media->media_author ) ? $media->media_author : false;
				$title         = ! empty( $media->media_title ) ? sanitize_text_field( wp_unslash( $media->media_title ) ) : '';
				$activity_id   = ! empty( $media->activity_id ) ? $media->activity_id : false;

				if ( ! empty( $activity_id ) ) {
					$activity_ids[ $activity_id ] = array();
				}

				$media_args = array(
					'attachment_id' => $attachment_id,
					'user_id'       => $user_id,
					'title'         => $title,
				);

				if ( ! empty( $media->album_id ) && ! empty( $album_ids ) ) {
					$album_id_key = array_search( $media->album_id, $album_ids );

					if ( ! empty( $album_id_key ) ) {
						$album_id = $album_id_key;

						$media_args['album_id'] = $album_id;
					}
				}

				if ( ! empty( $media->upload_date ) && '0000-00-00 00:00:00' != $media->upload_date ) {
					$date_created = $media->upload_date;
				} elseif ( ! empty( $media->upload_date ) && '0000-00-00 00:00:00' == $media->upload_date && ! empty( $attachment_id ) ) {
					$date_created = get_the_date( $attachment_id );
				} else {
					$date_created = bboss_core_current_time();
				}

				$media_args['date_created'] = $date_created;

				if ( ! empty( $media->privacy ) ) {
					if ( 'private' == $media->privacy ) {
						$privacy = 'onlyme';
					} elseif ( 'members' == $media->privacy ) {
						$privacy = 'loggedin';
					} else {
						$privacy = $media->privacy;
					}
				} else {
					$privacy = 'public';
				}

				$media_args['privacy'] = $privacy;

				if ( bboss_is_active( 'activity' ) ) {

					$activity_args = array(
						'user_id'        => $user_id,
						'recorded_time'  => $date_created,
						'hide_sitewide'  => true,
						'privacy'        => 'media',
						'type'           => 'activity_update',
						'component'      => bboss()->activity->id,
						'title_required' => false,
					);

					if ( ! empty( $activity_id ) ) {

						$activity = new BBoss_Activity_Activity( $activity_id );

						if ( ! empty( $activity->id ) ) {

							$activity_args['recorded_time'] = $activity->date_recorded;

							if ( 'groups' == $activity->component ) {
								$media_args['group_id'] = $activity->item_id;

								$activity_args['component'] = bboss()->groups->id;
								$activity_args['item_id']   = $activity->item_id;
							}
						}
					}

					// make an activity for the media
					$sub_activity_id = bboss_activity_add( $activity_args );

					if ( $sub_activity_id ) {
						// update activity meta
						bboss_activity_update_meta( $sub_activity_id, 'bp_media_activity', '1' );

						$media_args['activity_id'] = $sub_activity_id;
					}
				}

				$media_id = bboss_media_add( $media_args );

				if ( ! empty( $media_id ) && ! empty( $media_args['activity_id'] ) ) {
					update_post_meta( $attachment_id, 'bp_media_activity_id', $media_args['activity_id'] );

					if ( ! empty( $activity_id ) ) {
						update_post_meta( $attachment_id, 'bp_media_parent_activity_id', $activity_id );

						if ( isset( $activity_ids[ $activity_id ] ) ) {
							$activity_ids[ $activity_id ][] = $media_id;
						}
					}

					$imported_media_ids[] = $media_id;
				}

				$media_done ++;

				update_option( 'bp_media_import_media_done', $media_done );
			}
			update_option( 'bp_media_import_media_ids', $imported_media_ids );

			if ( ! empty( $activity_ids ) && bboss_is_active( 'activity' ) ) {
				foreach ( $activity_ids as $id => $activity_media ) {
					if ( ! empty( $activity_media ) ) {
						$media_ids = implode( ',', $activity_media );
						bboss_activity_update_meta( $id, 'bp_media_ids', $media_ids );
					}
				}
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_import_buddyboss_media_tables' ) && ! function_exists( 'bp_media_import_buddyboss_media_tables' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_import_buddyboss_media_tables()}.
	 *
	 * @deprecated Use bboss_media_import_buddyboss_media_tables() instead.
	 */
	function bp_media_import_buddyboss_media_tables() {
		return bboss_media_import_buddyboss_media_tables();
	}
}
// @bbwt-com-end compat-layer


/**
 * Import forums media from BuddyBoss Media Plugin
 *
 * @since BuddyBoss 1.0.5
 */
function bboss_media_import_buddyboss_forum_media() {

	if ( ! bboss_is_active( 'forums' ) ) {
		return;
	}

	$forums_done = get_option( 'bp_media_import_forums_done', 0 );

	$forums_media_query = new WP_Query(
		array(
			'post_type'      => bboss_bbp_get_forum_post_type(),
			'fields'         => 'ids',
			'posts_per_page' => 100,
			'offset'         => $forums_done,
			'meta_query'     => array(
				array(
					'key'     => 'bbm_bbpress_attachment_ids',
					'compare' => 'EXISTS',
				),
			),
		)
	);

	if ( ! empty( $forums_media_query->found_posts ) ) {

		$imported_forum_media_ids = get_option( 'bp_media_import_forum_media_ids', array() );

		update_option( 'bp_media_import_forums_total', $forums_media_query->found_posts );

		if ( ! empty( $forums_media_query->posts ) ) {

			$forums_done = (int) $forums_done;
			foreach ( $forums_media_query->posts as $post_id ) {
				$attachment_ids = get_post_meta( $post_id, 'bbm_bbpress_attachment_ids', true );

				// save activity id if it is saved in forums and enabled in platform settings
				$main_activity_id = get_post_meta( $post_id, '_bbp_activity_id', true );

				$media_ids = array();
				if ( ! empty( $attachment_ids ) ) {
					foreach ( $attachment_ids as $attachment_id ) {

						$title = get_the_title( $attachment_id );

						$media_id = bboss_media_add(
							array(
								'attachment_id' => $attachment_id,
								'title'         => sanitize_text_field( wp_unslash( $title ) ),
								'album_id'      => false,
								'group_id'      => false,
								'error_type'    => 'bool',
							)
						);

						if ( $media_id ) {
							$media_ids[] = $media_id;

							// save media is saved in attachment
							update_post_meta( $attachment_id, 'bp_media_saved', true );

							$imported_forum_media_ids[] = $media_id;
						}
					}

					update_option( 'bp_media_import_forum_media_ids', $imported_forum_media_ids );

					$media_ids = implode( ',', $media_ids );

					// Save all attachment ids in forums post meta
					update_post_meta( $post_id, 'bp_media_ids', $media_ids );

					// save media meta for activity
					if ( ! empty( $main_activity_id ) && bboss_is_active( 'activity' ) ) {
						bboss_activity_update_meta( $main_activity_id, 'bp_media_ids', $media_ids );
					}
				}

				$forums_done ++;
				update_option( 'bp_media_import_forums_done', $forums_done );
			}
		}
	}
	wp_reset_postdata();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_import_buddyboss_forum_media' ) && ! function_exists( 'bp_media_import_buddyboss_forum_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_import_buddyboss_forum_media()}.
	 *
	 * @deprecated Use bboss_media_import_buddyboss_forum_media() instead.
	 */
	function bp_media_import_buddyboss_forum_media() {
		return bboss_media_import_buddyboss_forum_media();
	}
}
// @bbwt-com-end compat-layer


/**
 * Import topic media from BuddyBoss Media Plugin
 *
 * @since BuddyBoss 1.0.5
 */
function bboss_media_import_buddyboss_topic_media() {

	$topics_done = get_option( 'bp_media_import_topics_done', 0 );

	$topics_media_query = new WP_Query(
		array(
			'post_type'      => bboss_bbp_get_topic_post_type(),
			'fields'         => 'ids',
			'posts_per_page' => 100,
			'offset'         => $topics_done,
			'meta_query'     => array(
				array(
					'key'     => 'bbm_bbpress_attachment_ids',
					'compare' => 'EXISTS',
				),
			),
		)
	);

	if ( ! empty( $topics_media_query->found_posts ) ) {

		$imported_topic_media_ids = get_option( 'bp_media_import_topic_media_ids', array() );

		update_option( 'bp_media_import_topics_total', $topics_media_query->found_posts );

		if ( ! empty( $topics_media_query->posts ) ) {

			$topics_done = (int) $topics_done;
			foreach ( $topics_media_query->posts as $post_id ) {
				$attachment_ids = get_post_meta( $post_id, 'bbm_bbpress_attachment_ids', true );

				// save activity id if it is saved in forums and enabled in platform settings
				$main_activity_id = get_post_meta( $post_id, '_bbp_activity_id', true );

				$media_ids = array();
				if ( ! empty( $attachment_ids ) ) {
					foreach ( $attachment_ids as $attachment_id ) {

						$title = get_the_title( $attachment_id );

						$media_id = bboss_media_add(
							array(
								'attachment_id' => $attachment_id,
								'title'         => sanitize_text_field( wp_unslash( $title ) ),
								'album_id'      => false,
								'group_id'      => false,
								'error_type'    => 'bool',
							)
						);

						if ( $media_id ) {
							$media_ids[] = $media_id;

							// save media is saved in attachment
							update_post_meta( $attachment_id, 'bp_media_saved', true );

							$imported_topic_media_ids[] = $media_id;
						}
					}

					update_option( 'bp_media_import_topic_media_ids', $imported_topic_media_ids );

					$media_ids = implode( ',', $media_ids );

					// Save all attachment ids in forums post meta
					update_post_meta( $post_id, 'bp_media_ids', $media_ids );

					// save media meta for activity
					if ( ! empty( $main_activity_id ) && bboss_is_active( 'activity' ) ) {
						bboss_activity_update_meta( $main_activity_id, 'bp_media_ids', $media_ids );
					}
				}

				$topics_done ++;
				update_option( 'bp_media_import_topics_done', $topics_done );
			}
		}
	}
	wp_reset_postdata();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_import_buddyboss_topic_media' ) && ! function_exists( 'bp_media_import_buddyboss_topic_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_import_buddyboss_topic_media()}.
	 *
	 * @deprecated Use bboss_media_import_buddyboss_topic_media() instead.
	 */
	function bp_media_import_buddyboss_topic_media() {
		return bboss_media_import_buddyboss_topic_media();
	}
}
// @bbwt-com-end compat-layer


/**
 * Import reply media from BuddyBoss Media Plugin
 *
 * @since BuddyBoss 1.0.5
 */
function bboss_media_import_buddyboss_reply_media() {

	$replies_done = get_option( 'bp_media_import_replies_done', 0 );

	$replies_media_query = new WP_Query(
		array(
			'post_type'      => bboss_bbp_get_reply_post_type(),
			'fields'         => 'ids',
			'posts_per_page' => 100,
			'offset'         => $replies_done,
			'meta_query'     => array(
				array(
					'key'     => 'bbm_bbpress_attachment_ids',
					'compare' => 'EXISTS',
				),
			),
		)
	);

	if ( ! empty( $replies_media_query->found_posts ) ) {

		$imported_reply_media_ids = get_option( 'bp_media_import_reply_media_ids', array() );

		update_option( 'bp_media_import_replies_total', $replies_media_query->found_posts );

		if ( ! empty( $replies_media_query->posts ) ) {

			$replies_done = (int) $replies_done;
			foreach ( $replies_media_query->posts as $post_id ) {
				$attachment_ids = get_post_meta( $post_id, 'bbm_bbpress_attachment_ids', true );

				// save activity id if it is saved in forums and enabled in platform settings
				$main_activity_id = get_post_meta( $post_id, '_bbp_activity_id', true );

				$media_ids = array();
				if ( ! empty( $attachment_ids ) ) {
					foreach ( $attachment_ids as $attachment_id ) {

						$title = get_the_title( $attachment_id );

						$media_id = bboss_media_add(
							array(
								'attachment_id' => $attachment_id,
								'title'         => sanitize_text_field( wp_unslash( $title ) ),
								'album_id'      => false,
								'group_id'      => false,
								'error_type'    => 'bool',
							)
						);

						if ( $media_id ) {
							$media_ids[] = $media_id;

							// save media is saved in attachment
							update_post_meta( $attachment_id, 'bp_media_saved', true );

							$imported_reply_media_ids[] = $media_id;
						}
					}

					update_option( 'bp_media_import_reply_media_ids', $imported_reply_media_ids );

					$media_ids = implode( ',', $media_ids );

					// Save all attachment ids in forums post meta
					update_post_meta( $post_id, 'bp_media_ids', $media_ids );

					// save media meta for activity
					if ( ! empty( $main_activity_id ) && bboss_is_active( 'activity' ) ) {
						bboss_activity_update_meta( $main_activity_id, 'bp_media_ids', $media_ids );
					}
				}

				$replies_done ++;
				update_option( 'bp_media_import_replies_done', $replies_done );
			}
		}
	}
	wp_reset_postdata();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_import_buddyboss_reply_media' ) && ! function_exists( 'bp_media_import_buddyboss_reply_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_import_buddyboss_reply_media()}.
	 *
	 * @deprecated Use bboss_media_import_buddyboss_reply_media() instead.
	 */
	function bp_media_import_buddyboss_reply_media() {
		return bboss_media_import_buddyboss_reply_media();
	}
}
// @bbwt-com-end compat-layer


/**
 * Reset all media albums related data in tables
 *
 * @since BuddyBoss 1.0.5
 */
function bboss_media_import_reset_media_albums() {
	global $wpdb;
	global $bp;

	$bp_media_table        = $bp->table_prefix . 'bp_media';
	$bp_media_albums_table = $bp->table_prefix . 'bp_media_albums';

	$album_ids = get_option( 'bp_media_import_albums_ids', array() );

	remove_action( 'bp_activity_after_delete', 'bp_media_delete_activity_media' );

	if ( ! empty( $album_ids ) ) {
		foreach ( $album_ids as $new_album_id => $old_album_id ) {

			if ( empty( $new_album_id ) ) {
				continue;
			}

			$album_obj = new BBoss_Media_Album( $new_album_id );

			if ( ! empty( $album_obj->id ) ) {
				$media_ids = BBoss_Media::get_album_media_ids( $album_obj->id );
				if ( ! empty( $media_ids ) ) {
					foreach ( $media_ids as $media ) {
						$media_obj = new BBoss_Media( $media );

						if ( ! empty( $media_obj->activity_id ) && bboss_is_active( 'activity' ) ) {
							$activity = new BBoss_Activity_Activity( (int) $media_obj->activity_id );

							/** This action is documented in bboss-activity/bp-activity-actions.php */
							do_action( 'bp_activity_before_action_delete_activity', $activity->id, $activity->user_id );

							// Deleting an activity comment.
							if ( 'activity_comment' === $activity->type ) {
								if ( bboss_activity_delete_comment( $activity->item_id, $activity->id ) ) {
									/** This action is documented in bboss-activity/bp-activity-actions.php */
									do_action( 'bp_activity_action_delete_activity', $activity->id, $activity->user_id );
								}

								// Deleting an activity.
							} else {
								if ( bboss_activity_delete(
									array(
										'id'      => $activity->id,
										'user_id' => $activity->user_id,
									)
								) ) {
									/** This action is documented in bboss-activity/bp-activity-actions.php */
									do_action( 'bp_activity_action_delete_activity', $activity->id, $activity->user_id );
								}
							}
						}
					}

					$media_ids = implode( ',', $media_ids );
					if ( ! empty( $media_ids ) ) {
						$wpdb->query( "DELETE FROM {$bp_media_table} WHERE id IN ({$media_ids});" );
					}
				}
			}

			$wpdb->query( "DELETE FROM {$bp_media_albums_table} WHERE id = {$album_obj->id};" );
		}
	}

	add_action( 'bp_activity_after_delete', 'bp_media_delete_activity_media' );

	update_option( 'bp_media_import_status', 'reset_media' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_import_reset_media_albums' ) && ! function_exists( 'bp_media_import_reset_media_albums' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_import_reset_media_albums()}.
	 *
	 * @deprecated Use bboss_media_import_reset_media_albums() instead.
	 */
	function bp_media_import_reset_media_albums() {
		return bboss_media_import_reset_media_albums();
	}
}
// @bbwt-com-end compat-layer


/**
 * Reset all media related data in tables
 *
 * @since BuddyBoss 1.0.5
 */
function bboss_media_import_reset_media() {
	global $wpdb;
	global $bp;

	$bp_media_table = $bp->table_prefix . 'bp_media';

	$medias = get_option( 'bp_media_import_media_ids', array() );

	remove_action( 'bp_activity_after_delete', 'bp_media_delete_activity_media' );

	if ( ! empty( $medias ) ) {
		$media_ids = array();
		foreach ( $medias as $media ) {

			if ( empty( $media ) ) {
				continue;
			}

			$media_obj = new BBoss_Media( $media );

			if ( ! empty( $media_obj->activity_id ) && bboss_is_active( 'activity' ) ) {
				$activity = new BBoss_Activity_Activity( (int) $media_obj->activity_id );

				/** This action is documented in bboss-activity/bp-activity-actions.php */
				do_action( 'bp_activity_before_action_delete_activity', $activity->id, $activity->user_id );

				// Deleting an activity comment.
				if ( 'activity_comment' === $activity->type ) {
					if ( bboss_activity_delete_comment( $activity->item_id, $activity->id ) ) {
						/** This action is documented in bboss-activity/bp-activity-actions.php */
						do_action( 'bp_activity_action_delete_activity', $activity->id, $activity->user_id );
					}

					// Deleting an activity.
				} else {
					if ( bboss_activity_delete(
						array(
							'id'      => $activity->id,
							'user_id' => $activity->user_id,
						)
					) ) {
						/** This action is documented in bboss-activity/bp-activity-actions.php */
						do_action( 'bp_activity_action_delete_activity', $activity->id, $activity->user_id );
					}
				}
			}

			if ( ! empty( $media_obj->id ) ) {
				$media_ids[] = $media_obj->id;
			}
		}

		$media_ids = implode( ',', $media_ids );
		if ( ! empty( $media_ids ) ) {
			$wpdb->query( "DELETE FROM {$bp_media_table} WHERE id IN ({$media_ids})" );
		}
	}

	add_action( 'bp_activity_after_delete', 'bp_media_delete_activity_media' );

	update_option( 'bp_media_import_status', 'reset_forum' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_import_reset_media' ) && ! function_exists( 'bp_media_import_reset_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_import_reset_media()}.
	 *
	 * @deprecated Use bboss_media_import_reset_media() instead.
	 */
	function bp_media_import_reset_media() {
		return bboss_media_import_reset_media();
	}
}
// @bbwt-com-end compat-layer


/**
 * Reset all media related data in forums
 *
 * @since BuddyBoss 1.0.10
 */
function bboss_media_import_reset_forum_media() {
	global $wpdb;
	global $bp;

	$bp_media_table = $bp->table_prefix . 'bp_media';

	$medias = get_option( 'bp_media_import_forum_media_ids', array() );

	if ( ! empty( $medias ) ) {

		$medias = implode( ',', $medias );
		$wpdb->query( "DELETE FROM {$bp_media_table} WHERE id IN ({$medias})" );
	}

	update_option( 'bp_media_import_status', 'reset_topic' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_import_reset_forum_media' ) && ! function_exists( 'bp_media_import_reset_forum_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_import_reset_forum_media()}.
	 *
	 * @deprecated Use bboss_media_import_reset_forum_media() instead.
	 */
	function bp_media_import_reset_forum_media() {
		return bboss_media_import_reset_forum_media();
	}
}
// @bbwt-com-end compat-layer


/**
 * Reset all media related data in topics
 *
 * @since BuddyBoss 1.0.10
 */
function bboss_media_import_reset_topic_media() {
	global $wpdb;
	global $bp;

	$bp_media_table = $bp->table_prefix . 'bp_media';

	$medias = get_option( 'bp_media_import_topic_media_ids', array() );

	if ( ! empty( $medias ) ) {

		$medias = implode( ',', $medias );
		$wpdb->query( "DELETE FROM {$bp_media_table} WHERE id IN ({$medias})" );
	}

	update_option( 'bp_media_import_status', 'reset_reply' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_import_reset_topic_media' ) && ! function_exists( 'bp_media_import_reset_topic_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_import_reset_topic_media()}.
	 *
	 * @deprecated Use bboss_media_import_reset_topic_media() instead.
	 */
	function bp_media_import_reset_topic_media() {
		return bboss_media_import_reset_topic_media();
	}
}
// @bbwt-com-end compat-layer


/**
 * Reset all media related data in topics
 *
 * @since BuddyBoss 1.0.10
 */
function bboss_media_import_reset_reply_media() {
	global $wpdb;
	global $bp;

	$bp_media_table = $bp->table_prefix . 'bp_media';

	$medias = get_option( 'bp_media_import_reply_media_ids', array() );

	if ( ! empty( $medias ) ) {

		$medias = implode( ',', $medias );
		$wpdb->query( "DELETE FROM {$bp_media_table} WHERE id IN ({$medias})" );
	}

	update_option( 'bp_media_import_status', 'reset_options' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_import_reset_reply_media' ) && ! function_exists( 'bp_media_import_reset_reply_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_import_reset_reply_media()}.
	 *
	 * @deprecated Use bboss_media_import_reset_reply_media() instead.
	 */
	function bp_media_import_reset_reply_media() {
		return bboss_media_import_reset_reply_media();
	}
}
// @bbwt-com-end compat-layer


/**
 * Reset all options related to media import
 *
 * @since BuddyBoss 1.0.5
 */
function bboss_media_import_reset_options() {
	update_option( 'bp_media_import_total_media', 0 );
	update_option( 'bp_media_import_total_albums', 0 );
	update_option( 'bp_media_import_albums_done', 0 );
	update_option( 'bp_media_import_media_done', 0 );
	update_option( 'bp_media_import_forums_done', 0 );
	update_option( 'bp_media_import_topics_done', 0 );
	update_option( 'bp_media_import_replies_done', 0 );
	update_option( 'bp_media_import_forums_total', 0 );
	update_option( 'bp_media_import_topics_total', 0 );
	update_option( 'bp_media_import_replies_total', 0 );
	delete_option( 'bp_media_import_reply_media_ids' );
	delete_option( 'bp_media_import_topic_media_ids' );
	delete_option( 'bp_media_import_forum_media_ids' );
	delete_option( 'bp_media_import_media_ids' );
	delete_option( 'bp_media_import_albums_ids' );

	update_option( 'bp_media_import_status', 'start' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_import_reset_options' ) && ! function_exists( 'bp_media_import_reset_options' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_import_reset_options()}.
	 *
	 * @deprecated Use bboss_media_import_reset_options() instead.
	 */
	function bp_media_import_reset_options() {
		return bboss_media_import_reset_options();
	}
}
// @bbwt-com-end compat-layer


/**
 * AJAX function for media import status
 *
 * @since BuddyBoss 1.0.0
 * @since BuddyBoss 3.8.3 Requires the `manage_options` capability and a valid nonce.
 */
function bboss_media_import_status_request() {

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error(
			array(
				'error_msg' => __( 'You do not have permission to run the media import.', 'buddyboss' ),
			),
			403
		);
	}

	if ( ! check_ajax_referer( 'bp_media_import_status_request', '_wpnonce', false ) ) {
		wp_send_json_error(
			array(
				'error_msg' => __( 'Your session has expired. Please reload the page and try again.', 'buddyboss' ),
			),
			403
		);
	}

	$import_status = get_option( 'bp_media_import_status' );

	if ( 'reset_albums' == $import_status ) {
		bboss_media_import_reset_media_albums();
	} elseif ( 'reset_media' == $import_status ) {
		bboss_media_import_reset_media();
	} elseif ( 'reset_forum' == $import_status ) {
		bboss_media_import_reset_forum_media();
	} elseif ( 'reset_topic' == $import_status ) {
		bboss_media_import_reset_topic_media();
	} elseif ( 'reset_reply' == $import_status ) {
		bboss_media_import_reset_reply_media();
	} elseif ( 'reset_options' == $import_status ) {
		bboss_media_import_reset_options();
	} elseif ( 'start' == $import_status ) {

		update_option( 'bp_media_import_status', 'importing' );

		bboss_media_import_buddyboss_media_tables();
		bboss_media_import_buddyboss_forum_media();
		bboss_media_import_buddyboss_topic_media();
		bboss_media_import_buddyboss_reply_media();
	} else {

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

		$importing = false;
		if ( $albums_done != $total_albums || $media_done != $total_media ) {
			bboss_media_import_buddyboss_media_tables();
			$importing = true;
		}

		if ( bboss_is_active( 'forums' ) ) {
			if ( $forums_done != $forums_total ) {
				bboss_media_import_buddyboss_forum_media();
				$importing = true;
			}

			if ( $topics_done != $topics_total ) {
				bboss_media_import_buddyboss_topic_media();
				$importing = true;
			}

			if ( $replies_done != $replies_total ) {
				bboss_media_import_buddyboss_reply_media();
				$importing = true;
			}
		}

		if ( ! $importing ) {
			update_option( 'bp_media_import_status', 'done' );
		} else {
			update_option( 'bp_media_import_status', 'importing' );
		}
	}

	$import_status = get_option( 'bp_media_import_status' );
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

	wp_send_json_success(
		array(
			'total_media'   => $total_media,
			'total_albums'  => $total_albums,
			'albums_done'   => $albums_done,
			'media_done'    => $media_done,
			'forums_done'   => $forums_done,
			'topics_done'   => $topics_done,
			'replies_done'  => $replies_done,
			'forums_total'  => $forums_total,
			'topics_total'  => $topics_total,
			'replies_total' => $replies_total,
			'import_status' => $import_status,
			'success_msg'   => __( 'BuddyBoss Media data update is complete! Any previously uploaded member photos should display in their profiles now.', 'buddyboss' ),
			'error_msg'     => __( 'BuddyBoss Media data update is failing!', 'buddyboss' ),
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_import_status_request' ) && ! function_exists( 'bp_media_import_status_request' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_import_status_request()}.
	 *
	 * @deprecated Use bboss_media_import_status_request() instead.
	 */
	function bp_media_import_status_request() {
		return bboss_media_import_status_request();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to add the content on top of media listing
 *
 * @since BuddyBoss 1.2.5
 */
function bboss_media_directory_page_content() {

	$page_ids = bboss_core_get_directory_page_ids();

	if ( ! empty( $page_ids['media'] ) ) {
		$media_page_content = get_post_field( 'post_content', $page_ids['media'] );
		echo apply_filters( 'the_content', $media_page_content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- page content run through the_content (kses on save); wp_kses_post() strips oEmbed <iframe>s and block <svg>s.
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_directory_page_content' ) && ! function_exists( 'bp_media_directory_page_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_directory_page_content()}.
	 *
	 * @deprecated Use bboss_media_directory_page_content() instead.
	 */
	function bp_media_directory_page_content() {
		return bboss_media_directory_page_content();
	}
}
// @bbwt-com-end compat-layer


add_action( 'bp_before_directory_media', 'bp_media_directory_page_content' );

/**
 * Get media id for the attachment.
 *
 * @param integer $attachment_id
 *
 * @return array|bool
 * @since BuddyBoss 1.3.5
 */
function bboss_get_attachment_media_id( $attachment_id = 0 ) {
	global $bp, $wpdb;

	if ( ! $attachment_id ) {
		return false;
	}

	$cache_key           = 'bp_attachment_media_id_' . $attachment_id;
	$attachment_media_id = wp_cache_get( $cache_key, 'bp_media' );

	if ( false === $attachment_media_id ) {
		$attachment_media_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT DISTINCT m.id FROM {$bp->media->table_name} m WHERE m.attachment_id = %d", $attachment_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name from buddypress().
		wp_cache_set( $cache_key, $attachment_media_id, 'bp_media' );
	}

	return $attachment_media_id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_attachment_media_id' ) && ! function_exists( 'bp_get_attachment_media_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_attachment_media_id()}.
	 *
	 * @deprecated Use bboss_get_attachment_media_id() instead.
	 */
	function bp_get_attachment_media_id( $attachment_id = 0 ) {
		return bboss_get_attachment_media_id( $attachment_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get list of privacy based on user and group.
 *
 * @param int    $user_id  User ID.
 * @param int    $group_id Group ID.
 * @param string $scope    Scope query parameter.
 *
 * @return mixed|void
 * @since BuddyBoss 1.4.0
 */
function bboss_media_query_privacy( $user_id = 0, $group_id = 0, $scope = '' ) {

	$privacy = array( 'public' );

	if ( is_user_logged_in() ) {
		// User filtering.
		$user_id = (int) (
		empty( $user_id )
			? ( bboss_displayed_user_id() ? bboss_displayed_user_id() : false )
			: $user_id
		);

		$privacy[] = 'loggedin';

		if ( bboss_is_my_profile() || $user_id === bboss_loggedin_user_id() ) {
			$privacy[] = 'onlyme';

			if ( bboss_is_active( 'friends' ) ) {
				$privacy[] = 'friends';
			}
		}

		if ( ! in_array( 'friends', $privacy ) && bboss_is_active( 'friends' ) ) {

			// get the login user id.
			$current_user_id = bboss_loggedin_user_id();

			// check if the login user is friends of the display user
			$is_friend = bboss_friends_check_friendship( $current_user_id, $user_id );

			/**
			 * check if the login user is friends of the display user
			 * OR check if the login user and the display user is the same
			 */
			if ( $is_friend ) {
				$privacy[] = 'friends';
			}
		}
	}

	if (
		bboss_is_group()
		|| ( bboss_is_active( 'groups' ) && ! empty( $group_id ) )
		|| ( ! empty( $scope ) && 'groups' === $scope )
	) {
		$privacy = array( 'grouponly' );
	}

	return apply_filters( 'bp_media_query_privacy', $privacy, $user_id, $group_id, $scope );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_query_privacy' ) && ! function_exists( 'bp_media_query_privacy' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_query_privacy()}.
	 *
	 * @deprecated Use bboss_media_query_privacy() instead.
	 */
	function bp_media_query_privacy( $user_id = 0, $group_id = 0, $scope = '' ) {
		return bboss_media_query_privacy( $user_id, $group_id, $scope );
	}
}
// @bbwt-com-end compat-layer


/**
 * Update activity media privacy based on activity.
 *
 * @param int    $activity_id Activity ID.
 * @param string $privacy     Privacy
 *
 * @since BuddyBoss 1.4.0
 */
function bboss_media_update_activity_privacy( $activity_id = 0, $privacy = '' ) {
	global $wpdb, $bp;

	if ( empty( $activity_id ) || empty( $privacy ) ) {
		return;
	}

	$activity_metas = bboss_activity_get_metadata( $activity_id );

	// Update privacy for the media which are uploaded in activity.
	$media_ids = $activity_metas['bp_media_ids'][0] ?? '';
	if ( ! empty( $media_ids ) ) {
		$media_ids = explode( ',', $media_ids );
		if ( ! empty( $media_ids ) ) {
			foreach ( $media_ids as $id ) {
				$media = new BBoss_Media( $id );
				if ( ! empty( $media->id ) ) {
					$media->privacy = $privacy;
					$media->save();
				}
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_update_activity_privacy' ) && ! function_exists( 'bp_media_update_activity_privacy' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_update_activity_privacy()}.
	 *
	 * @deprecated Use bboss_media_update_activity_privacy() instead.
	 */
	function bp_media_update_activity_privacy( $activity_id = 0, $privacy = '' ) {
		return bboss_media_update_activity_privacy( $activity_id, $privacy );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get default scope for the media.
 *
 * @param string $scope Default scope.
 *
 * @return string
 * @since BuddyBoss 1.4.4
 */
function bboss_media_default_scope( $scope = 'all' ) {

	$new_scope = array();

	$allowed_scopes = array( 'public', 'all' );
	if ( is_user_logged_in() && bboss_is_active( 'friends' ) && bboss_is_profile_media_support_enabled() ) {
		$allowed_scopes[] = 'friends';
	}

	if ( bboss_is_active( 'groups' ) && bboss_is_group_media_support_enabled() ) {
		$allowed_scopes[] = 'groups';
	}

	if ( ( is_user_logged_in() || bboss_is_user() ) && bboss_is_profile_media_support_enabled() ) {
		$allowed_scopes[] = 'personal';
	}

	if ( ( 'all' === $scope || empty( $scope ) ) && bboss_is_media_directory() ) {
		$new_scope[] = 'public';

		if ( bboss_is_active( 'friends' ) && bboss_is_profile_media_support_enabled() ) {
			$new_scope[] = 'friends';
		}

		if ( bboss_is_active( 'groups' ) && bboss_is_group_media_support_enabled() ) {
			$new_scope[] = 'groups';
		}

		if ( is_user_logged_in() && bboss_is_profile_media_support_enabled() ) {
			$new_scope[] = 'personal';
		}
	} elseif ( bboss_is_user_media() && ( 'all' === $scope || empty( $scope ) ) && bboss_is_profile_media_support_enabled() ) {
		$new_scope[] = 'personal';
	} elseif ( bboss_is_active( 'groups' ) && bboss_is_group() && ( 'all' === $scope || empty( $scope ) ) ) {
		$new_scope[] = 'groups';
	}

	if ( empty( $new_scope ) ) {
		$new_scope = (array) ( ! is_array( $scope ) ? explode( ',', trim( $scope ) ) : $scope );
	}

	// Remove duplicate scope if added.
	$new_scope = array_unique( $new_scope );

	// Remove all unwanted scope.
	$new_scope = array_intersect( $allowed_scopes, $new_scope );

	/**
	 * Filter to update default scope.
	 *
	 * @since BuddyBoss 1.4.4
	 */
	$new_scope = apply_filters( 'bp_media_default_scope', $new_scope );

	return implode( ',', $new_scope );

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_default_scope' ) && ! function_exists( 'bp_media_default_scope' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_default_scope()}.
	 *
	 * @deprecated Use bboss_media_default_scope() instead.
	 */
	function bp_media_default_scope( $scope = 'all' ) {
		return bboss_media_default_scope( $scope );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the thread id if media belongs to message.
 *
 * @since BuddyBoss 1.4.4
 * @since BuddyBoss 3.6.2 Matches the exact media ID in the current user's threads.
 *
 * @param int|string $media_id Media id to fetch the thread id.
 *
 * @return mixed|void
 */
function bboss_media_get_thread_id( $media_id ) {

	$thread_id = 0;

	if ( bboss_is_active( 'messages' ) ) {
		$media_id        = absint( $media_id );
		$media_object    = new BBoss_Media( $media_id );
		$current_user_id = bboss_loggedin_user_id();

		// Match the exact ID in the comma-separated ID list of the current user's threads.
		if ( ! empty( $media_id ) && ! empty( $current_user_id ) ) {
			$meta = array(
				array(
					'key'     => 'bp_media_ids',
					'value'   => '(^|,)' . $media_id . '(,|$)',
					'compare' => 'REGEXP',
				),
			);

			// Check if there is already previously individual group thread created.
			if ( bboss_has_message_threads( array( 'user_id' => $current_user_id, 'meta_query' => $meta ) ) ) { // phpcs:ignore
				while ( bboss_message_threads() ) {
					bboss_message_thread();
					$thread_id = bboss_get_message_thread_id();
					if ( $thread_id ) {
						break;
					}
				}
			}
		}

		// Otherwise use the thread of the message the media is attached to, if the current user can access it.
		if ( empty( $thread_id ) && ! empty( $media_object->message_id ) && ! empty( $current_user_id ) ) {
			$message = new BBoss_Messages_Message( $media_object->message_id );
			if (
				! empty( $message->id ) &&
				! empty( $message->thread_id ) &&
				bboss_messages_check_thread_access( (int) $message->thread_id, $current_user_id )
			) {
				$thread_id = (int) $message->thread_id;
			}
		}

		if ( empty( $thread_id ) && ! empty( $media_object->attachment_id ) ) {
			$thread_id = get_post_meta( $media_object->attachment_id, 'thread_id', true );
		}
	}

	return apply_filters( 'bp_media_get_thread_id', $thread_id, $media_id );

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_thread_id' ) && ! function_exists( 'bp_media_get_thread_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_thread_id()}.
	 *
	 * @deprecated Use bboss_media_get_thread_id() instead.
	 */
	function bp_media_get_thread_id( $media_id ) {
		return bboss_media_get_thread_id( $media_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return download link of the media.
 *
 * @param $attachment_id
 * @param $media_id
 *
 * @return mixed|void
 * @since BuddyBoss 1.4.4
 */
function bboss_media_download_link( $attachment_id, $media_id ) {

	if ( empty( $attachment_id ) ) {
		return;
	}

	$link = site_url() . '/?attachment_id=' . $attachment_id . '&media_type=media&download_media_file=1' . '&media_file=' . $media_id;

	return apply_filters( 'bp_media_download_link', $link, $attachment_id );

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_download_link' ) && ! function_exists( 'bp_media_download_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_download_link()}.
	 *
	 * @deprecated Use bboss_media_download_link() instead.
	 */
	function bp_media_download_link( $attachment_id, $media_id ) {
		return bboss_media_download_link( $attachment_id, $media_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if user have a access to download the file. If not redirect to homepage.
 *
 * @since BuddyBoss 1.4.4
 */
function bboss_media_download_url_file() {
	if ( isset( $_GET['attachment_id'] ) && isset( $_GET['download_media_file'] ) && isset( $_GET['media_file'] ) && isset( $_GET['media_type'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification

		// Private Website: send guests to login before any file is streamed.
		bboss_private_network_restrict_download( 'photo' );

		// Folder links have no single file to download.
		$can_download_btn = false;

		if ( 'folder' !== $_GET['media_type'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; file download, access checked with bb_media_user_can_access() below.

			// Remove action to remove meta query for forums while download check.
			remove_action( 'pre_get_posts', 'bbp_pre_get_posts_normalize_forum_visibility', 4 );

			$media_privacy    = bboss_media_user_can_access( sanitize_text_field( wp_unslash( $_GET['media_file'] ) ), 'photo', sanitize_text_field( wp_unslash( $_GET['attachment_id'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
			$can_download_btn = ( true === (bool) $media_privacy['can_download'] ) ? true : false;

			// Videos share the media table; without the video component they must not
			// be downloadable through the photo handler.
			if (
				$can_download_btn
				// @bbwt-com-start addons-media
				&& ! bboss_is_active( 'video' )
				// @bbwt-com-end addons-media
			) {
				global $wpdb;
				$media_type       = $wpdb->get_var( $wpdb->prepare( 'SELECT type FROM ' . bboss()->media->table_name . ' WHERE id = %d', absint( $_GET['media_file'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
				$can_download_btn = 'video' !== $media_type;
			}

			// Add pre_get_posts action hook back.
			add_action( 'pre_get_posts', 'bbp_pre_get_posts_normalize_forum_visibility', 4 );
		}
		if ( $can_download_btn ) {
			bboss_media_download_file( sanitize_text_field( wp_unslash( $_GET['attachment_id'] ) ), sanitize_text_field( wp_unslash( $_GET['media_type'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		} else {
			wp_safe_redirect( site_url() );
			exit();
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_download_url_file' ) && ! function_exists( 'bp_media_download_url_file' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_download_url_file()}.
	 *
	 * @deprecated Use bboss_media_download_url_file() instead.
	 */
	function bp_media_download_url_file() {
		return bboss_media_download_url_file();
	}
}
// @bbwt-com-end compat-layer


/**
 * Filter headers for IE to fix issues over SSL.
 *
 * IE bug prevents download via SSL when Cache Control and Pragma no-cache headers set.
 *
 * @param array $headers HTTP headers.
 *
 * @return array
 */
function bboss_media_ie_nocache_headers_fix( $headers ) {
	if ( is_ssl() && ! empty( $GLOBALS['is_IE'] ) ) {
		$headers['Cache-Control'] = 'private';
		unset( $headers['Pragma'] );
	}

	return $headers;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_ie_nocache_headers_fix' ) && ! function_exists( 'bp_media_ie_nocache_headers_fix' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_ie_nocache_headers_fix()}.
	 *
	 * @deprecated Use bboss_media_ie_nocache_headers_fix() instead.
	 */
	function bp_media_ie_nocache_headers_fix( $headers ) {
		return bboss_media_ie_nocache_headers_fix( $headers );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the forum id if media belongs to a forum, topic or reply.
 *
 * @since BuddyBoss 1.4.4
 * @since BuddyBoss 3.8.2 Matches the exact media ID in reply attachments.
 *
 * @param int|string $media_id Media id to fetch the forum id.
 *
 * @return mixed|void
 */
function bboss_media_get_forum_id( $media_id ) {

	if ( ! bboss_is_active( 'forums' ) ) {
		return;
	}

	$forum_id           = 0;
	$forums_media_query = new WP_Query(
		array(
			'post_type'      => bboss_bbp_get_forum_post_type(),
			'fields'         => 'ids',
			'posts_per_page' => - 1,
			'meta_query'     => array(
				array(
					'key'     => 'bp_media_ids',
					'value'   => $media_id,
					'compare' => 'LIKE',
				),
			),
		)
	);

	if ( ! empty( $forums_media_query->found_posts ) && ! empty( $forums_media_query->posts ) ) {

		foreach ( $forums_media_query->posts as $post_id ) {
			$media_ids = get_post_meta( $post_id, 'bp_media_ids', true );

			if ( ! empty( $media_ids ) ) {
				$media_ids = explode( ',', $media_ids );
				if ( in_array( $media_id, $media_ids ) ) {
					$forum_id = $post_id;
					break;
				}
			}
		}
	}

	if ( ! $forum_id ) {
		$topics_media_query = new WP_Query(
			array(
				'post_type'      => bboss_bbp_get_topic_post_type(),
				'fields'         => 'ids',
				'posts_per_page' => - 1,
				'meta_query'     => array(
					array(
						'key'     => 'bp_media_ids',
						'value'   => $media_id,
						'compare' => 'LIKE',
					),
				),
			)
		);

		if ( ! empty( $topics_media_query->found_posts ) && ! empty( $topics_media_query->posts ) ) {

			foreach ( $topics_media_query->posts as $post_id ) {
				$media_ids = get_post_meta( $post_id, 'bp_media_ids', true );

				if ( ! empty( $media_ids ) ) {
					$media_ids = explode( ',', $media_ids );
					if ( in_array( $media_id, $media_ids ) ) {
						$forum_id = bboss_bbp_get_topic_forum_id( $post_id );
						break;
					}
				}
			}
		}
	}

	if ( ! $forum_id ) {
		$reply_media_query = new WP_Query(
			array(
				'post_type'      => bboss_bbp_get_reply_post_type(),
				'fields'         => 'ids',
				'posts_per_page' => - 1,
				'meta_query'     => array(
					array(
						'key'     => 'bp_media_ids',
						'value'   => $media_id,
						'compare' => 'LIKE',
					),
				),
			)
		);

		if ( ! empty( $reply_media_query->found_posts ) && ! empty( $reply_media_query->posts ) ) {

			foreach ( $reply_media_query->posts as $post_id ) {
				$media_ids = get_post_meta( $post_id, 'bp_media_ids', true );

				if ( ! empty( $media_ids ) ) {
					$media_ids = explode( ',', $media_ids );
					// Exact match only: the meta query above also matches IDs that merely contain this one (5 in 15).
					if ( in_array( (string) $media_id, array_map( 'trim', $media_ids ), true ) ) {
						$forum_id = bboss_bbp_get_reply_forum_id( $post_id );
						break;
					}
				}
			}
		}
	}

	return apply_filters( 'bp_media_get_forum_id', $forum_id, $media_id );

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_forum_id' ) && ! function_exists( 'bp_media_get_forum_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_forum_id()}.
	 *
	 * @deprecated Use bboss_media_get_forum_id() instead.
	 */
	function bp_media_get_forum_id( $media_id ) {
		return bboss_media_get_forum_id( $media_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the breadcrumbs.
 *
 * @param int $user_id
 * @param int $group_id
 *
 * @return string
 * @since BuddyBoss 1.5.6
 */
function bboss_media_user_media_album_tree_view_li_html( $user_id = 0, $group_id = 0 ) {

	global $wpdb, $bp;

	$media_album_table = $bp->media->table_name_albums;

	if ( 0 === $group_id ) {
		$group_id = ( function_exists( 'bboss_get_current_group_id' ) ) ? bboss_get_current_group_id() : 0;
	}

	$media_album_query = $wpdb->prepare( "SELECT * FROM {$media_album_table} WHERE user_id = %d AND group_id = %d ORDER BY id DESC", $user_id, $group_id );
	if ( $group_id > 0 ) {
		$media_album_query = $wpdb->prepare( "SELECT * FROM {$media_album_table} WHERE group_id = %d ORDER BY id DESC", $group_id );
	}

	// db call ok; no-cache ok;
	$data = $wpdb->get_results( $media_album_query, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- $media_album_query is the return of $wpdb->prepare() in either branch above (albums table name from $bp->media, user_id/group_id bound as %d).

	// Build array of item references.
	foreach ( $data as $key => &$item ) {
		$items_by_reference[ $item['id'] ] = &$item;
		// Children array.
		$items_by_reference[ $item['id'] ]['children'] = array();
		// Empty data class (so that json_encode adds "data: {}" ).
		$items_by_reference[ $item['id'] ]['data'] = new StdClass();
	}

	// Set items as children of the relevant parent item.
	foreach ( $data as $key => &$item ) {
		if ( isset( $item['parent'] ) && $item['parent'] && isset( $items_by_reference[ $item['parent'] ] ) ) {
			$items_by_reference[ $item['parent'] ]['children'][] = &$item;
		}
	}

	// Remove items that were added to parents elsewhere.
	foreach ( $data as $key => &$item ) {
		if ( isset( $item['parent'] ) && $item['parent'] && isset( $items_by_reference[ $item['parent'] ] ) ) {
			unset( $data[ $key ] );
		}
	}

	return bboss_media_album_recursive_li_list( $data, false );

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_user_media_album_tree_view_li_html' ) && ! function_exists( 'bp_media_user_media_album_tree_view_li_html' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_user_media_album_tree_view_li_html()}.
	 *
	 * @deprecated Use bboss_media_user_media_album_tree_view_li_html() instead.
	 */
	function bp_media_user_media_album_tree_view_li_html( $user_id = 0, $group_id = 0 ) {
		return bboss_media_user_media_album_tree_view_li_html( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * This function will give the breadcrumbs ul li html.
 *
 * @param      $array
 * @param bool  $first
 *
 * @return string
 * @since BuddyBoss 1.5.6
 */
function bboss_media_album_recursive_li_list( $array, $first = false ) {

	// Base case: an empty array produces no list.
	if ( empty( $array ) ) {
		return '';
	}

	// Recursive Step: make a list with child lists.
	if ( $first ) {
		$output = '<ul class="">';
	} else {
		$output = '<ul class="location-album-list">';
	}

	foreach ( $array as $item ) {
		$album_id = isset( $item['id'] ) ? (int) $item['id'] : 0;

		/**
		 * Filters the album title in the album tree list (move popup).
		 *
		 * @since BuddyBoss 2.18.0
		 *
		 * @param string $title    The album title.
		 * @param int    $album_id The album ID.
		 */
		$album_title = apply_filters( 'bb_media_album_tree_item_title', $item['title'], $album_id );

		if ( ! empty( $album_title ) ) {
			$output .= '<li data-id="' . esc_attr( $item['id'] ) . '" data-privacy="' . esc_attr( $item['privacy'] ) . '"><span id="' . esc_attr( $item['id'] ) . '" data-id="' . esc_attr( $item['id'] ) . '">' . esc_html( stripslashes( $album_title ) ) . '</span>' . bboss_media_album_recursive_li_list( $item['children'], true ) . '</li>';
		}
	}
	$output .= '</ul>';

	return $output;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_album_recursive_li_list' ) && ! function_exists( 'bp_media_album_recursive_li_list' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_album_recursive_li_list()}.
	 *
	 * @deprecated Use bboss_media_album_recursive_li_list() instead.
	 */
	function bp_media_album_recursive_li_list( $array, $first = false ) {
		return bboss_media_album_recursive_li_list( $array, $first );
	}
}
// @bbwt-com-end compat-layer


/**
 * This function will media into the album.
 *
 * @param int $media_id media id.
 * @param int $album_id album id.
 * @param int $group_id group id.
 *
 * @return bool|int
 * @since BuddyBoss 1.5.6
 */
function bboss_media_move_media_to_album( $media_id = 0, $album_id = 0, $group_id = 0 ) {

	global $wpdb, $bp;

	if ( 0 === $media_id ) {
		return false;
	}

	if ( (int) $media_id > 0 ) {
		$has_access = bboss_media_user_can_edit( $media_id );
		if ( ! $has_access ) {
			return false;
		}
	}

	if ( (int) $album_id > 0 ) {
		$has_access = bboss_album_user_can_edit( $album_id );
		if ( ! $has_access ) {
			return false;
		}
	}

	if ( ! $group_id ) {
		$get_media = new BBoss_Media( $media_id );
		if ( $get_media->group_id > 0 ) {
			$group_id = $get_media->group_id;
		}
	}

	if ( $group_id > 0 ) {
		$destination_privacy = 'public';
	} elseif ( $album_id > 0 ) {
		$destination_album = BBoss_Media_Album::get_album_data( array( $album_id ) );
		$destination_album = ( ! empty( $destination_album ) ) ? current( $destination_album ) : array();
		if ( empty( $destination_album ) ) {
			return false;
		}
		$destination_privacy = $destination_album->privacy;
		// Update modify date for destination album.
		$destination_album_update               = new BBoss_Media_Album( $album_id );
		$destination_album_update->date_created = bboss_core_current_time();
		$destination_album_update->save();
	} else {
		// Keep the destination privacy same as the previous privacy.
		$media_object        = new BBoss_Media( $media_id );
		$destination_privacy = $media_object->privacy;
	}

	if ( empty( $destination_privacy ) ) {
		$destination_privacy = 'loggedin';
	}

	$media               = new BBoss_Media( $media_id );
	$media->album_id     = $album_id;
	$media->group_id     = $group_id;
	$media->date_created = bboss_core_current_time();
	$media->privacy      = ( $group_id > 0 ) ? 'grouponly' : $destination_privacy;
	$media->menu_order   = 0;
	$media->save();

	// Update media activity privacy.
	if ( ! empty( $media ) && ! empty( $media->attachment_id ) ) {

		$media_attachment   = $media->attachment_id;
		$parent_activity_id = get_post_meta( $media_attachment, 'bp_media_parent_activity_id', true );

		// If found need to make this activity to main activity.
		$child_activity_id = get_post_meta( $media_attachment, 'bp_media_activity_id', true );

		if ( bboss_is_active( 'activity' ) ) {

			// Single media upload.
			if ( empty( $child_activity_id ) ) {
				$activity = new BBoss_Activity_Activity( (int) $parent_activity_id );
				// Update activity data.
				if ( bboss_activity_user_can_delete( $activity ) ) {
					// Make the activity media own.
					$status                      = bboss_is_active( 'groups' ) ? bboss_get_group_status( bboss_groups_get_group( $activity->item_id ) ) : '';
					$activity->hide_sitewide     = ( 'groups' === $activity->component && ( 'hidden' === $status || 'private' === $status ) ) ? 1 : 0;
					$activity->secondary_item_id = 0;
					$activity->privacy           = $destination_privacy;
					$activity->title_required    = false;
					$activity->save();
				}

				// Delete the meta if uploaded to root so no need bp_media_album_activity meta.
				bboss_activity_delete_meta( (int) $parent_activity_id, 'bp_media_album_activity' );

				if ( $album_id > 0 ) {
					// Update to moved album id.
					bboss_activity_update_meta( (int) $parent_activity_id, 'bp_media_album_activity', (int) $album_id );
				}

				// We have to change child activity privacy when we move the media while at a time multiple media uploaded.
			} else {

				$activity_metas            = bboss_activity_get_metadata( $parent_activity_id );
				$parent_activity_media_ids = $activity_metas['bp_media_ids'][0] ?? '';

				// Get the parent activity.
				$parent_activity = new BBoss_Activity_Activity( (int) $parent_activity_id );

				if ( bboss_activity_user_can_delete( $parent_activity ) && ! empty( $parent_activity_media_ids ) ) {
					$parent_activity_media_ids = explode( ',', $parent_activity_media_ids );

					// Do the changes if only one media is attached to a activity.
					if ( 1 === count( $parent_activity_media_ids ) ) {

						// Get the media object.
						$media = new BBoss_Media( $media_id );

						// Need to delete child activity.
						$need_delete = $media->activity_id;

						$media_album = (int) $media->album_id;

						// Update media activity id to parent activity id.
						$media->activity_id  = $parent_activity_id;
						$media->date_created = bboss_core_current_time();
						$media->save();

						bboss_activity_update_meta( $parent_activity_id, 'bp_media_ids', $media_id );

						// Update attachment meta.
						delete_post_meta( $media->attachment_id, 'bp_media_activity_id' );
						update_post_meta( $media->attachment_id, 'bp_media_parent_activity_id', $parent_activity_id );
						update_post_meta( $media->attachment_id, 'bp_media_upload', 1 );
						update_post_meta( $media->attachment_id, 'bp_media_saved', 1 );

						bboss_activity_delete_meta( $parent_activity_id, 'bp_media_album_activity' );
						if ( $media_album > 0 ) {
							bboss_activity_update_meta( $parent_activity_id, 'bp_media_album_activity', $media_album );
						}

						// Update the activity meta first otherwise it will delete the media.
						bboss_activity_update_meta( $need_delete, 'bp_media_ids', '' );

						// Delete child activity no need anymore because assigned all the data to parent activity.
						bboss_activity_delete( array( 'id' => $need_delete ) );

						// Update parent activity privacy to destination privacy.
						$parent_activity->privacy        = $destination_privacy;
						$parent_activity->title_required = false;
						$parent_activity->save();

					} elseif ( count( $parent_activity_media_ids ) > 1 ) {

						// Get the child activity.
						$activity = new BBoss_Activity_Activity( (int) $child_activity_id );

						// Update activity data.
						if ( bboss_activity_user_can_delete( $activity ) ) {

							// Make the activity media own.
							$status                      = bboss_is_active( 'groups' ) ? bboss_get_group_status( bboss_groups_get_group( $activity->item_id ) ) : '';
							$activity->hide_sitewide     = ( 'groups' === $activity->component && ( 'hidden' === $status || 'private' === $status ) ) ? 1 : 0;
							$activity->secondary_item_id = 0;
							$activity->privacy           = $destination_privacy;
							$activity->title_required    = false;
							$activity->save();

							bboss_activity_update_meta( (int) $child_activity_id, 'bp_media_ids', $media_id );

							// Update attachment meta.
							delete_post_meta( $media_attachment, 'bp_media_activity_id' );
							update_post_meta( $media_attachment, 'bp_media_parent_activity_id', $child_activity_id );
							update_post_meta( $media_attachment, 'bp_media_upload', 1 );
							update_post_meta( $media_attachment, 'bp_media_saved', 1 );

							// Make the child activity as parent activity.
							bboss_activity_delete_meta( $child_activity_id, 'bp_media_activity' );

							bboss_activity_delete_meta( (int) $child_activity_id, 'bp_media_album_activity' );
							if ( $album_id > 0 ) {
								bboss_activity_update_meta( (int) $child_activity_id, 'bp_media_album_activity', (int) $album_id );
							}

							// Remove the media id from the parent activity meta.
							$key = array_search( $media_id, $parent_activity_media_ids );
							if ( false !== $key ) {
								unset( $parent_activity_media_ids[ $key ] );
							}

							// Update the activity meta.
							if ( ! empty( $parent_activity_media_ids ) ) {
								$activity_media_ids = implode( ',', $parent_activity_media_ids );
								bboss_activity_update_meta( $parent_activity_id, 'bp_media_ids', $activity_media_ids );
							} else {
								bboss_activity_update_meta( $parent_activity_id, 'bp_media_ids', '' );
							}
						}
					}
				}
			}
		}
	}

	return $media_id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_move_media_to_album' ) && ! function_exists( 'bp_media_move_media_to_album' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_move_media_to_album()}.
	 *
	 * @deprecated Use bboss_media_move_media_to_album() instead.
	 */
	function bp_media_move_media_to_album( $media_id = 0, $album_id = 0, $group_id = 0 ) {
		return bboss_media_move_media_to_album( $media_id, $album_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the activity media.
 *
 * @param int $activity_id activity id.
 *
 * @return array|void
 * @since BuddyBoss 1.5.6
 */
function bboss_media_get_activity_media( $activity_id ) {
	$media_content      = '';
	$media_activity_ids = '';
	$response           = array();

	if ( bboss_is_active( 'activity' ) && ! empty( $activity_id ) ) {
		$activity_metas = bboss_activity_get_metadata( $activity_id );

		$media_activity_ids = $activity_metas['bp_media_ids'][0] ?? '';
		if ( empty( $media_activity_ids ) ) {
			return;
		}

		$activity = new BBoss_Activity_Activity( $activity_id );
		if ( empty( $activity ) || empty( $activity->id ) ) {
			return;
		}

		$media_content = bboss_bb_media_get_activity_media( $activity, array( 'user_id' => false ) );
		if ( empty( $media_content ) ) {
			return;
		}
	}

	$response['content']            = $media_content;
	$response['media_activity_ids'] = $media_activity_ids;

	return $response;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_activity_media' ) && ! function_exists( 'bp_media_get_activity_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_activity_media()}.
	 *
	 * @deprecated Use bboss_media_get_activity_media() instead.
	 */
	function bp_media_get_activity_media( $activity_id ) {
		return bboss_media_get_activity_media( $activity_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check given photo is activity comment photo.
 *
 * @since BuddyBoss 1.5.6
 *
 * @param $photo
 *
 * @return bool
 */
function bboss_media_is_activity_comment_photo( $photo ) {

	$is_comment_photo = false;
	if ( is_object( $photo ) ) {
		$photo_activity_id = $photo->activity_id;
	} else {
		$photo             = new BBoss_Media( $photo );
		$photo_activity_id = $photo->activity_id;
	}

	if ( bboss_is_active( 'activity' ) ) {
		$activity = new BBoss_Activity_Activity( $photo_activity_id );

		if ( $activity ) {
			if ( 'activity_comment' === $activity->type ) {
				$is_comment_photo = true;
			}
			if ( $activity->secondary_item_id ) {
				$load_parent_activity = new BBoss_Activity_Activity( $activity->secondary_item_id );
				if ( $load_parent_activity ) {
					if ( 'activity_comment' === $load_parent_activity->type ) {
						$is_comment_photo = true;
					}
				}
			}
		}
	} elseif ( $photo_activity_id ) {
		$is_comment_photo = true;
	}
	return $is_comment_photo;

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_is_activity_comment_photo' ) && ! function_exists( 'bp_media_is_activity_comment_photo' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_is_activity_comment_photo()}.
	 *
	 * @deprecated Use bboss_media_is_activity_comment_photo() instead.
	 */
	function bp_media_is_activity_comment_photo( $photo ) {
		return bboss_media_is_activity_comment_photo( $photo );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to get media report link
 *
 * @since BuddyBoss 1.5.6
 *
 * @param array $args button arguments.
 *
 * @return mixed|void
 */
function bboss_media_get_report_link( $args = array() ) {

	if ( ! bboss_is_active( 'moderation' ) || ! is_user_logged_in() ) {
		return false;
	}

	$report_btn = bboss_moderation_get_report_button(
		array(
			'id'                => 'media_report',
			'component'         => 'moderation',
			'must_be_logged_in' => true,
			'button_attr'       => array(
				'data-bp-content-id'   => ! empty( $args['id'] ) ? $args['id'] : 0,
				'data-bp-content-type' => BBoss_Moderation_Media::$moderation_type,
			),
		),
		true
	);

	return apply_filters( 'bp_media_get_report_link', $report_btn, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_report_link' ) && ! function_exists( 'bp_media_get_report_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_report_link()}.
	 *
	 * @deprecated Use bboss_media_get_report_link() instead.
	 */
	function bp_media_get_report_link( $args = array() ) {
		return bboss_media_get_report_link( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether user can show the media upload button.
 *
 * @param int $user_id  given user id.
 * @param int $group_id given group id.
 *
 * @since BuddyBoss 1.5.7
 *
 * @return bool
 */
function bboss_media_user_can_upload( $user_id = 0, $group_id = 0 ) {

	if ( ( empty( $user_id ) && empty( $group_id ) ) || empty( $user_id ) ) {
		return false;
	}

	if ( ! empty( $group_id ) && bboss_is_group_media_support_enabled() ) {
		return bboss_groups_can_user_manage_media( $user_id, $group_id );
	}

	if ( bboss_is_profile_media_support_enabled() && bboss_user_can_create_media() ) {
		return true;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_user_can_upload' ) && ! function_exists( 'bb_media_user_can_upload' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_user_can_upload()}.
	 *
	 * @deprecated Use bboss_media_user_can_upload() instead.
	 */
	function bb_media_user_can_upload( $user_id = 0, $group_id = 0 ) {
		return bboss_media_user_can_upload( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Set bb_medias folder for the media upload directory.
 *
 * @param string $pathdata Path.
 *
 * @return mixed
 * @since BuddyBoss 1.7.0
 */
function bboss_media_upload_dir( $pathdata ) {
    // phpcs:ignore WordPress.Security.NonceVerification.DeprecatedWhitelistCommentFound,WordPress.Security.NonceVerification.Missing
	if ( isset( $_POST['action'] ) && 'media_upload' === $_POST['action'] ) {
		if ( empty( $pathdata['subdir'] ) ) {
			$pathdata['path']   = $pathdata['path'] . '/bb_medias';
			$pathdata['url']    = $pathdata['url'] . '/bb_medias';
			$pathdata['subdir'] = '/bb_medias';
		} else {
			$new_subdir         = '/bb_medias' . $pathdata['subdir'];
			$pathdata['path']   = str_replace( $pathdata['subdir'], $new_subdir, $pathdata['path'] );
			$pathdata['url']    = str_replace( $pathdata['subdir'], $new_subdir, $pathdata['url'] );
			$pathdata['subdir'] = str_replace( $pathdata['subdir'], $new_subdir, $pathdata['subdir'] );
		}
	}

	return $pathdata;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_upload_dir' ) && ! function_exists( 'bp_media_upload_dir' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_upload_dir()}.
	 *
	 * @deprecated Use bboss_media_upload_dir() instead.
	 */
	function bp_media_upload_dir( $pathdata ) {
		return bboss_media_upload_dir( $pathdata );
	}
}
// @bbwt-com-end compat-layer


/**
 * Set bb_medias folder for the document upload directory.
 *
 * @param string $pathdata Path.
 *
 * @return mixed
 * @since BuddyBoss 1.7.0
 */
function bboss_media_upload_dir_script( $pathdata ) {

	if ( empty( $pathdata['subdir'] ) ) {
		$pathdata['path']   = $pathdata['path'] . '/bb_medias';
		$pathdata['url']    = $pathdata['url'] . '/bb_medias';
		$pathdata['subdir'] = '/bb_medias';
	} else {
		$new_subdir         = '/bb_medias' . $pathdata['subdir'];
		$pathdata['path']   = str_replace( $pathdata['subdir'], $new_subdir, $pathdata['path'] );
		$pathdata['url']    = str_replace( $pathdata['subdir'], $new_subdir, $pathdata['url'] );
		$pathdata['subdir'] = str_replace( $pathdata['subdir'], $new_subdir, $pathdata['subdir'] );
	}

	return $pathdata;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_upload_dir_script' ) && ! function_exists( 'bp_media_upload_dir_script' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_upload_dir_script()}.
	 *
	 * @deprecated Use bboss_media_upload_dir_script() instead.
	 */
	function bp_media_upload_dir_script( $pathdata ) {
		return bboss_media_upload_dir_script( $pathdata );
	}
}
// @bbwt-com-end compat-layer


/**
 * Media symlink directory path.
 *
 * @return string Path to media symlink directory.
 * @since BuddyBoss 1.7.0
 */
function bboss_media_symlink_path() {
	$upload_dir = wp_upload_dir();
	$upload_dir = $upload_dir['basedir'];

	$platform_previews_path = $upload_dir . '/bb-platform-previews';
	if ( ! is_dir( $platform_previews_path ) ) {
		wp_mkdir_p( $platform_previews_path );
		chmod( $platform_previews_path, 0755 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- the plugin's own directory inside uploads, created just above with wp_mkdir_p().
	}

	$media_symlinks_path = $platform_previews_path . '/' . md5( 'bb-media' );
	if ( ! is_dir( $media_symlinks_path ) ) {
		wp_mkdir_p( $media_symlinks_path );
		chmod( $media_symlinks_path, 0755 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- the plugin's own directory inside uploads, created just above with wp_mkdir_p().
	}

	return $media_symlinks_path;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_symlink_path' ) && ! function_exists( 'bp_media_symlink_path' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_symlink_path()}.
	 *
	 * @deprecated Use bboss_media_symlink_path() instead.
	 */
	function bp_media_symlink_path() {
		return bboss_media_symlink_path();
	}
}
// @bbwt-com-end compat-layer


/**
 * Create symlink for a media.
 *
 * @param object $media BBoss_Media Object.
 *
 * @since BuddyBoss 1.7.0
 */
function bboss_media_create_symlinks( $media, $size = '' ) {
	// Check if media is id of media, create media object.
	if ( ! $media instanceof BBoss_Media && is_int( $media ) ) {
		$media = new BBoss_Media( $media );
	}

	// Return if no media found.
	if ( empty( $media ) ) {
		return;
	}

	if ( '' === $size ) {
		return;
	}

	/**
	 * Filter here to allow/disallow media symlinks.
	 *
	 * @param bool   $do_symlink          Default true.
	 * @param int    $media_id            Media id
	 * @param int    $media_attachment_id Media attachment id.
	 * @param string $size                Size.
	 *
	 * @since BuddyBoss 1.7.0
	 */
	$do_symlink = apply_filters( 'bb_media_do_symlink', true, $media->id, $media->attachment_id, $size );

	if ( $do_symlink ) {

		$upload_dir = wp_upload_dir();
		$upload_dir = $upload_dir['basedir'];

		// Get media previews symlink directory path.
		$symlinks_path   = bboss_media_symlink_path();
		$attachment_id   = $media->attachment_id;
		$privacy         = $media->privacy;
		$attachment_path = $symlinks_path . '/' . md5( $media->id . $attachment_id . $privacy . $size );

		if ( $media->group_id > 0 && bboss_is_active( 'groups' ) ) {
			$group_object    = bboss_groups_get_group( $media->group_id );
			$group_status    = bboss_get_group_status( $group_object );
			$attachment_path = $symlinks_path . '/' . md5( $media->id . $attachment_id . $group_status . $privacy . $size );
		}

		$file = image_get_intermediate_size( $attachment_id, $size );

		$output_file_src = '';
		if ( $file && ! empty( $file['path'] ) ) {

			$output_file_src = $upload_dir . '/' . $file['path'];

			// Regenerate attachment thumbnails.
			if ( ! file_exists( $output_file_src ) ) {
				bboss_media_regenerate_attachment_thumbnails( $attachment_id );
			}
		} elseif ( ! $file ) {

			bboss_media_regenerate_attachment_thumbnails( $attachment_id );

			$file = image_get_intermediate_size( $attachment_id, $size );

			if ( $file && ! empty( $file['path'] ) ) {

				$output_file_src = $upload_dir . '/' . $file['path'];

			} elseif ( wp_get_attachment_image_src( $attachment_id ) ) {

				$output_file_src = get_attached_file( $attachment_id );

				// Regenerate attachment thumbnails.
				if ( ! file_exists( $output_file_src ) ) {
					bboss_media_regenerate_attachment_thumbnails( $attachment_id );
					$file = image_get_intermediate_size( $attachment_id, $size );
				}
			}
		} elseif ( wp_get_attachment_image_src( $attachment_id ) ) {

			$output_file_src = get_attached_file( $attachment_id );

			// Regenerate attachment thumbnails.
			if ( ! file_exists( $output_file_src ) ) {
				bboss_media_regenerate_attachment_thumbnails( $attachment_id );
				$file = image_get_intermediate_size( $attachment_id, $size );
			}
		}

		if ( ! empty( $output_file_src ) ) {
			$file_extension  = pathinfo( $output_file_src, PATHINFO_EXTENSION );
			$attachment_path = $attachment_path . '.' . $file_extension;
		}

		// Generate Media Symlink.
		bboss_core_symlink_generator( 'media', $media, $size, $file, $output_file_src, $attachment_path );

		/**
		 * Actions to execute to create symlinks.
		 *
		 * @param int    $media_id      Media ID.
		 * @param int    $attachment_id Attachment ID.
		 * @param object $media         BBoss_Media Object.
		 * @param string $symlinks_path Path to symlinks directory.
		 * @param string $size          Media size.
		 *
		 * @since BuddyBoss 1.7.0
		 */
		do_action( 'bp_media_create_symlinks', $media->id, $attachment_id, $media, $symlinks_path, $size );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_create_symlinks' ) && ! function_exists( 'bp_media_create_symlinks' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_create_symlinks()}.
	 *
	 * @deprecated Use bboss_media_create_symlinks() instead.
	 */
	function bp_media_create_symlinks( $media, $size = '' ) {
		return bboss_media_create_symlinks( $media, $size );
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete symlink for a media.
 *
 * @param object $media BBoss_Media Object.
 *
 * @since BuddyBoss 1.7.0
 */
function bboss_media_delete_symlinks( $media ) {
	// Check if media is id of media, create media object.
	if ( $media instanceof BBoss_Media ) {
		$media_id = $media->id;
	} elseif ( is_int( (int) $media ) ) {
		$media_id = $media;
	} elseif ( is_string( $media ) ) {
		$media_id = (int) $media;
	}

	if ( empty( $media_id ) ) {
		return;
	}

	$old_media = new BBoss_Media( $media_id );

	// Return if no media found.
	if ( empty( $old_media->id ) ) {
		return;
	}

	// Get media previews symlink directory path.
	$symlinks_path   = bboss_media_symlink_path();
	$attachment_id   = $old_media->attachment_id;
	$all_attachments = array();

	$privacy         = $old_media->privacy;
	$attachment_path = $symlinks_path . '/' . md5( $old_media->id . $attachment_id . $privacy . 'bb-media-activity-image' );
	if ( $old_media->group_id > 0 && bboss_is_active( 'groups' ) ) {
		$group_object    = bboss_groups_get_group( $old_media->group_id );
		$group_status    = bboss_get_group_status( $group_object );
		$attachment_path = $symlinks_path . '/' . md5( $old_media->id . $attachment_id . $group_status . $privacy . 'bb-media-activity-image' );
	}
	$all_attachments[] = $attachment_path;

	$attachment_path = $symlinks_path . '/' . md5( $old_media->id . $attachment_id . $privacy . 'bb-media-photos-album-directory-image-medium' );
	if ( $old_media->group_id > 0 && bboss_is_active( 'groups' ) ) {
		$group_object    = bboss_groups_get_group( $old_media->group_id );
		$group_status    = bboss_get_group_status( $group_object );
		$attachment_path = $symlinks_path . '/' . md5( $old_media->id . $attachment_id . $group_status . $privacy . 'bb-media-photos-album-directory-image-medium' );
	}
	$all_attachments[] = $attachment_path;

	$attachment_path = $symlinks_path . '/' . md5( $old_media->id . $attachment_id . $privacy . 'bb-media-photos-popup-image' );
	if ( $old_media->group_id > 0 && bboss_is_active( 'groups' ) ) {
		$group_object    = bboss_groups_get_group( $old_media->group_id );
		$group_status    = bboss_get_group_status( $group_object );
		$attachment_path = $symlinks_path . '/' . md5( $old_media->id . $attachment_id . $group_status . $privacy . 'bb-media-photos-popup-image' );
	}
	$all_attachments[] = $attachment_path;

	$output_file_src   = get_attached_file( $attachment_id );
	$symlink_extension = file_exists( $output_file_src ) ? pathinfo( $output_file_src, PATHINFO_EXTENSION ) : '';

	if ( ! empty( $all_attachments ) ) {
		foreach ( $all_attachments as $attachment_path ) {
			// Delete symlink without an extension.
			if ( file_exists( $attachment_path ) ) {
				wp_delete_file( $attachment_path );
			}

			// Delete symlink with an extension.
			$attachment_path = ! empty( $symlink_extension ) ? $attachment_path . '.' . $symlink_extension : $attachment_path;
			if ( file_exists( $attachment_path ) ) {
				wp_delete_file( $attachment_path );
			}
		}
	}

	/**
	 * Actions to execute when delete symlinks.
	 *
	 * @param int    $media_id      Media ID.
	 * @param int    $attachment_id Attachment ID.
	 * @param object $media         BBoss_Media Object.
	 * @param string $symlinks_path Path to symlinks directory.
	 *
	 * @since BuddyBoss 1.7.0
	 */
	do_action( 'bp_media_delete_symlinks', $old_media->id, $attachment_id, $media, $symlinks_path );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_delete_symlinks' ) && ! function_exists( 'bp_media_delete_symlinks' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_delete_symlinks()}.
	 *
	 * @deprecated Use bboss_media_delete_symlinks() instead.
	 */
	function bp_media_delete_symlinks( $media ) {
		return bboss_media_delete_symlinks( $media );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the preview url of the file.
 *
 * @since BuddyBoss 1.7.0
 * @since BuddyBoss 3.6.2 Uses a signed receiver segment.
 *
 * @param int    $media_id      Media ID.
 * @param int    $attachment_id Attachment ID.
 * @param string $size          Size of preview.
 * @param bool   $generate      Generate Symlink or not.
 * @param int    $receiver_id   Receiver user ID.
 *
 * @return mixed|void
 */
function bboss_media_get_preview_image_url( $media_id, $attachment_id, $size = 'bb-media-activity-image', $generate = true, $receiver_id = 0 ) {
	$attachment_url = '';

	/**
	 * Filter here to allow/disallow media symlinks.
	 *
	 * @param bool   $do_symlink    Default true.
	 * @param int    $media_id      Media id
	 * @param int    $attachment_id Media attachment id.
	 * @param string $size          Size.
	 *
	 * @since BuddyBoss 1.7.0
	 */
	$do_symlink = apply_filters( 'bb_media_do_symlink', true, $media_id, $attachment_id, $size );

	if ( $do_symlink ) {

		$output_file_src = get_attached_file( $attachment_id );
		if ( wp_attachment_is_image( $attachment_id ) && file_exists( $output_file_src ) ) {
			$media          = new BBoss_Media( $media_id );
			$symlink_exists = false;

			if ( bboss_enable_symlinks() ) {

				$upload_directory = wp_get_upload_dir();
				$symlinks_path    = bboss_media_symlink_path();

				$preview_attachment_path = $symlinks_path . '/' . md5( $media_id . $attachment_id . $media->privacy . $size );
				if ( $media->group_id > 0 && bboss_is_active( 'groups' ) ) {
					$group_object            = bboss_groups_get_group( $media->group_id );
					$group_status            = bboss_get_group_status( $group_object );
					$preview_attachment_path = $symlinks_path . '/' . md5( $media_id . $attachment_id . $group_status . $media->privacy . $size );
				}

				$file_extension          = pathinfo( $output_file_src, PATHINFO_EXTENSION );
				$preview_attachment_path = $preview_attachment_path . '.' . $file_extension;

				if ( ! file_exists( $preview_attachment_path ) && $generate && ! empty( bboss_get_option( 'bb_media_symlink_type' ) ) ) {
					bboss_media_create_symlinks( $media, $size );
				}

				/*
				 * The symlink may still be missing, e.g. when the symlink type
				 * (bb_media_symlink_type) was never detected or was reset. Returning
				 * its URL would output a broken image, so fall back to the preview URL.
				 */
				$symlink_exists = file_exists( $preview_attachment_path );
			}

			if ( $symlink_exists ) {
				$attachment_url = bboss_core_symlink_absolute_path( $preview_attachment_path, $upload_directory );

				/**
				 * Filters the attachment URL.
				 *
				 * @since BuddyBoss 2.6.10
				 *
				 * @param string $attachment_url URL for the given attachment.
				 * @param int    $attachment_id  Attachment post ID.
				 */
				$attachment_url = apply_filters( 'wp_get_attachment_url', $attachment_url, $attachment_id );

				/**
				 * Filter for the after thumb symlink generate.
				 *
				 * @param string $attachment_url Attachment URL.
				 * @param object $media          Media Object.
				 *
				 * @since BuddyBoss 1.7.0.1
				 */
				$attachment_url = apply_filters( 'bb_media_after_get_preview_image_url_symlink', $attachment_url, $media );

			} else {
				$media_id       = 'forbidden_' . $media_id;
				$attachment_id  = 'forbidden_' . $attachment_id;
				$attachment_url = home_url( '/' ) . 'bb-media-preview/' . base64_encode( $attachment_id ) . '/' . base64_encode( $media_id ) . '/' . $size;

				if ( 0 < $receiver_id ) {
					$attachment_url = $attachment_url . '/' . bboss_media_preview_receiver_segment( $receiver_id, $media_id, $attachment_id );
				}
			}
		}
	}

	$attachment_url = ! empty( $attachment_url ) && ! bboss_enable_symlinks() ? untrailingslashit( $attachment_url ) : $attachment_url;

	/**
	 * Filters media preview image url.
	 *
	 * @param string $attachment_url Attachment symlink preview url.
	 * @param int    $media_id       Media ID.
	 * @param int    $attachment_id  Attachment ID.
	 * @param string $size           Preview size.
	 * @param bool   $do_symlink     display symlink or not.
	 *
	 * @since BuddyBoss 1.7.0
	 */
	return apply_filters( 'bp_media_get_preview_image_url', $attachment_url, $media_id, $attachment_id, $size, $do_symlink );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_preview_image_url' ) && ! function_exists( 'bp_media_get_preview_image_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_preview_image_url()}.
	 *
	 * @deprecated Use bboss_media_get_preview_image_url() instead.
	 */
	function bp_media_get_preview_image_url( $media_id, $attachment_id, $size = 'bb-media-activity-image', $generate = true, $receiver_id = 0 ) {
		return bboss_media_get_preview_image_url( $media_id, $attachment_id, $size, $generate, $receiver_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Media download file.
 *
 * @param int    $attachment_id Attachment ID.
 * @param string $type          Type of media.
 *
 * @since BuddyBoss 1.5.7
 */
function bboss_media_download_file( $attachment_id, $type = 'media' ) {

	// Add action to prevent issues in IE.
	add_action( 'nocache_headers', 'bp_media_ie_nocache_headers_fix' );

	if ( 'media' === $type ) {

		$the_file = wp_get_attachment_url( $attachment_id );

		if ( ! $the_file ) {
			return;
		}

		// get filename.
		$file_name = basename( $the_file );

		bboss_media_download_file_force( $the_file, strtok( $file_name, '?' ) );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_download_file' ) && ! function_exists( 'bp_media_download_file' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_download_file()}.
	 *
	 * @deprecated Use bboss_media_download_file() instead.
	 */
	function bp_media_download_file( $attachment_id, $type = 'media' ) {
		return bboss_media_download_file( $attachment_id, $type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get media image sizes to register.
 *
 * @return array Image sizes.
 *
 * @since BuddyBoss 1.7.0
 */
function bboss_media_get_image_sizes() {

	$image_sizes = array(
		'bb-media-activity-image'                      => array(
			'height' => 400,
			'width'  => 640,
		),
		'bb-media-photos-album-directory-image'        => array(
			'height' => 267,
			'width'  => 400,
		),
		'bb-media-photos-album-directory-image-medium' => array(
			'height' => 534,
			'width'  => 800,
		),
		'bb-media-photos-popup-image'                  => array(
			'height' => 900,
			'width'  => 1500,
		),
	);

	return (array) apply_filters( 'bp_media_add_image_sizes', $image_sizes );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_image_sizes' ) && ! function_exists( 'bp_media_get_image_sizes' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_image_sizes()}.
	 *
	 * @deprecated Use bboss_media_get_image_sizes() instead.
	 */
	function bp_media_get_image_sizes() {
		return bboss_media_get_image_sizes();
	}
}
// @bbwt-com-end compat-layer


/**
 * Add media upload filters.
 *
 * @since BuddyBoss 1.7.0
 */
function bboss_media_add_upload_filters() {
	add_filter( 'upload_dir', 'bp_media_upload_dir' );
	add_filter( 'intermediate_image_sizes_advanced', 'bp_media_remove_default_image_sizes' );
	add_filter( 'upload_mimes', 'bp_media_allowed_mimes', 9, 1 );
	add_filter( 'big_image_size_threshold', '__return_false' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_add_upload_filters' ) && ! function_exists( 'bp_media_add_upload_filters' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_add_upload_filters()}.
	 *
	 * @deprecated Use bboss_media_add_upload_filters() instead.
	 */
	function bp_media_add_upload_filters() {
		return bboss_media_add_upload_filters();
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove media upload filters.
 *
 * @since BuddyBoss 1.7.0
 */
function bboss_media_remove_upload_filters() {
	remove_filter( 'upload_dir', 'bp_media_upload_dir' );
	remove_filter( 'intermediate_image_sizes_advanced', 'bp_media_remove_default_image_sizes' );
	remove_filter( 'upload_mimes', 'bp_media_allowed_mimes' );
	remove_filter( 'big_image_size_threshold', '__return_false' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_remove_upload_filters' ) && ! function_exists( 'bp_media_remove_upload_filters' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_remove_upload_filters()}.
	 *
	 * @deprecated Use bboss_media_remove_upload_filters() instead.
	 */
	function bp_media_remove_upload_filters() {
		return bboss_media_remove_upload_filters();
	}
}
// @bbwt-com-end compat-layer


/**
 * Register media image sizes.
 *
 * @since BuddyBoss 1.7.0
 */
function bboss_media_register_image_sizes() {
	$image_sizes = bboss_media_get_image_sizes();

	if ( ! empty( $image_sizes ) ) {
		foreach ( $image_sizes as $name => $image_size ) {
			if ( ! empty( $image_size['width'] ) && ! empty( $image_size['height'] ) && 0 < (int) $image_size['width'] && 0 < $image_size['height'] ) {
				add_image_size( sanitize_key( $name ), $image_size['width'], $image_size['height'], ( isset( $image_size['crop'] ) ? $image_size['crop'] : false ) );
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_register_image_sizes' ) && ! function_exists( 'bp_media_register_image_sizes' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_register_image_sizes()}.
	 *
	 * @deprecated Use bboss_media_register_image_sizes() instead.
	 */
	function bp_media_register_image_sizes() {
		return bboss_media_register_image_sizes();
	}
}
// @bbwt-com-end compat-layer


/**
 * Deregister media image sizes.
 *
 * @since BuddyBoss 1.7.0
 */
function bboss_media_deregister_image_sizes() {
	$image_sizes = bboss_media_get_image_sizes();

	if ( ! empty( $image_sizes ) ) {
		foreach ( $image_sizes as $name => $image_size ) {
			remove_image_size( sanitize_key( $name ) );
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_deregister_image_sizes' ) && ! function_exists( 'bp_media_deregister_image_sizes' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_deregister_image_sizes()}.
	 *
	 * @deprecated Use bboss_media_deregister_image_sizes() instead.
	 */
	function bp_media_deregister_image_sizes() {
		return bboss_media_deregister_image_sizes();
	}
}
// @bbwt-com-end compat-layer


/**
 * Regenerate media attachment thumbnails
 *
 * @param int $attachment_id Attachment ID.
 *
 * @since BuddyBoss 1.7.0
 */
function bboss_media_regenerate_attachment_thumbnails( $attachment_id ) {
	// Add upload filters.
	bboss_media_add_upload_filters();

	// Register image sizes.
	bboss_media_register_image_sizes();

	// Regenerate attachment thumbnails.
	bboss_core_regenerate_attachment_thumbnails( $attachment_id );

	// Remove upload filters.
	bboss_media_remove_upload_filters();

	// Deregister image sizes.
	bboss_media_deregister_image_sizes();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_regenerate_attachment_thumbnails' ) && ! function_exists( 'bp_media_regenerate_attachment_thumbnails' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_regenerate_attachment_thumbnails()}.
	 *
	 * @deprecated Use bboss_media_regenerate_attachment_thumbnails() instead.
	 */
	function bp_media_regenerate_attachment_thumbnails( $attachment_id ) {
		return bboss_media_regenerate_attachment_thumbnails( $attachment_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the forum, discussion or reply a photo, video or document is attached to.
 *
 * Matches the exact ID in any post status, so a held, spam or trashed post is found too.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param int    $id   Media, video or document ID.
 * @param string $type Item type: photo, video or document.
 *
 * @return int Post ID, or 0 when the item is not attached to a forum post.
 */
function bboss_media_get_forum_post_id( $id, $type ) {
	global $wpdb;
	static $cache = array();

	$meta_keys = array(
		'photo'    => 'bp_media_ids',
		// @bbwt-com-start addons-media
		'video'    => 'bp_video_ids',
		'document' => 'bp_document_ids',
		// @bbwt-com-end addons-media
	);

	$id = (int) $id;
	if ( empty( $id ) || ! isset( $meta_keys[ $type ] ) || ! bboss_is_active( 'forums' ) ) {
		return 0;
	}

	$cache_key = $type . '_' . $id;
	if ( isset( $cache[ $cache_key ] ) ) {
		return $cache[ $cache_key ];
	}

	/*
	 * The result, a miss included, is kept in the object cache under the "posts" last-changed value. WordPress
	 * changes that value on every post write and, since 6.3, on every post meta write, so attaching the item to
	 * a post or removing it gives a new key. Without those meta hooks only the query is used.
	 */
	$object_cache_key = '';
	$found            = false;
	if (
		has_action( 'added_post_meta', 'wp_cache_set_posts_last_changed' ) &&
		has_action( 'updated_post_meta', 'wp_cache_set_posts_last_changed' ) &&
		has_action( 'deleted_post_meta', 'wp_cache_set_posts_last_changed' )
	) {
		$object_cache_key = 'bb_media_forum_post_id:' . $cache_key . ':' . wp_cache_get_last_changed( 'posts' );
		$post_id          = wp_cache_get( $object_cache_key, 'post-queries', false, $found );
	}

	if ( empty( $found ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$post_id = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT p.ID FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID WHERE pm.meta_key = %s AND p.post_type IN ( %s, %s, %s ) AND FIND_IN_SET( %d, REPLACE( pm.meta_value, ' ', '' ) ) ORDER BY p.ID ASC LIMIT 1",
				$meta_keys[ $type ],
				bboss_bbp_get_forum_post_type(),
				bboss_bbp_get_topic_post_type(),
				bboss_bbp_get_reply_post_type(),
				$id
			)
		);

		if ( ! empty( $object_cache_key ) ) {
			wp_cache_set( $object_cache_key, $post_id, 'post-queries', DAY_IN_SECONDS );
		}
	}

	$post_id = (int) $post_id;

	// Only remember a match here; an upload can be attached to its post later in the same request.
	if ( ! empty( $post_id ) ) {
		$cache[ $cache_key ] = $post_id;
	}

	return $post_id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_forum_post_id' ) && ! function_exists( 'bb_media_get_forum_post_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_forum_post_id()}.
	 *
	 * @deprecated Use bboss_media_get_forum_post_id() instead.
	 */
	function bb_media_get_forum_post_id( $id, $type ) {
		return bboss_media_get_forum_post_id( $id, $type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the forum a photo, video or document was posted in.
 *
 * Uses the post the item is attached to in any status (see bboss_media_get_forum_post_id()), so the forum of a held,
 * spam or trashed reply or discussion is found too. Check the post status before showing the item.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param int    $id   Media, video or document ID.
 * @param string $type Item type: photo, video or document.
 *
 * @return int Forum ID, or 0 when the item is not attached to a forum post.
 */
function bboss_media_get_item_forum_id( $id, $type ) {
	$post_id = bboss_media_get_forum_post_id( $id, $type );

	if ( empty( $post_id ) ) {
		return 0;
	}

	$post_type = get_post_type( $post_id );

	if ( bboss_bbp_get_reply_post_type() === $post_type ) {
		return (int) bboss_bbp_get_reply_forum_id( $post_id );
	}

	if ( bboss_bbp_get_topic_post_type() === $post_type ) {
		return (int) bboss_bbp_get_topic_forum_id( $post_id );
	}

	return (int) $post_id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_item_forum_id' ) && ! function_exists( 'bb_media_get_item_forum_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_item_forum_id()}.
	 *
	 * @deprecated Use bboss_media_get_item_forum_id() instead.
	 */
	function bb_media_get_item_forum_id( $id, $type ) {
		return bboss_media_get_item_forum_id( $id, $type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether the forum post holding an attachment is published for regular members.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param int $post_id Forum, discussion or reply ID.
 *
 * @return bool False for a held, spam or trashed post, and for a reply in such a discussion.
 */
function bboss_media_is_forum_post_public( $post_id ) {
	$post_id   = (int) $post_id;
	$post_type = get_post_type( $post_id );

	if ( empty( $post_id ) || empty( $post_type ) ) {
		return false;
	}

	// Forum visibility is checked with bb_forums_user_can_read_forum().
	if ( bboss_bbp_get_forum_post_type() === $post_type ) {
		return true;
	}

	if ( bboss_bbp_get_reply_post_type() === $post_type ) {
		if ( bboss_bbp_get_public_status_id() !== get_post_status( $post_id ) ) {
			return false;
		}

		$post_id = (int) bboss_bbp_get_reply_topic_id( $post_id );
		if ( empty( $post_id ) ) {
			return false;
		}
	}

	return in_array( get_post_status( $post_id ), bboss_bbp_get_public_topic_statuses(), true );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_is_forum_post_public' ) && ! function_exists( 'bb_media_is_forum_post_public' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_is_forum_post_public()}.
	 *
	 * @deprecated Use bboss_media_is_forum_post_public() instead.
	 */
	function bb_media_is_forum_post_public( $post_id ) {
		return bboss_media_is_forum_post_public( $post_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function which return the access based on the current user.
 *
 * @param int    $id            Media|Document|Video|Folder|Album id.
 * @param string $type          Media|Document|Video|Folder|Album type.
 * @param int    $attachment_id Media|Document|Video attachment id.
 *
 * @since BuddyBoss 1.7.0
 * @since BuddyBoss X.X.X
 * @since BuddyBoss 3.8.3 A file on an activity comment follows who can read that comment.
 */
function bboss_media_user_can_access( $id, $type, $attachment_id = 0 ) {

	// Bail with no access when the component for the requested type is not
	// active (e.g. the video/document components are not present in this build),
	// since their classes and functions are not loaded.
	if (
		// @bbwt-com-start addons-media
		( 'video' === $type && ! bboss_is_active( 'video' ) ) ||
		// @bbwt-com-end addons-media
		(
			in_array( $type, array( 'document', 'folder' ), true )
			// @bbwt-com-start addons-media
			&& ! bboss_is_active( 'document' )
			// @bbwt-com-end addons-media
		)
	) {
		$data = array(
			'can_view'     => false,
			'can_download' => false,
			'can_add'      => false,
			'can_edit'     => false,
			'can_delete'   => false,
			'can_move'     => false,
		);

		/** This filter is documented in bboss-media/bboss-media-functions.php */
		return apply_filters( 'bb_media_user_can_access', $data, $id, $type, 0 );
	}

	$can_view        = false;
	$can_download    = false;
	$can_add         = false;
	$can_delete      = false;
	$can_edit        = false;
	$can_move        = false;
	$status          = '';
	$data            = array();
	$current_user_id = bboss_loggedin_user_id();
	$media_user_id   = 0;
	$media_privacy   = '';
	$group_manage    = false;
	$media_group_id  = 0;
	$forum_id        = 0;
	$forum_post_id   = 0;
	$thread_id       = 0;
	$activity_id     = 0;
	$attach_id       = 0;

	if ( 'album' === $type ) {
		$album          = new BBoss_Media_Album( $id );
		$media_user_id  = (int) $album->user_id;
		$media_privacy  = $album->privacy;
		$media_group_id = (int) $album->group_id;
		// @bbwt-com-start addons-media
	} elseif ( 'folder' === $type ) {
		$folder         = new BP_Document_Folder( $id );
		$media_user_id  = (int) $folder->user_id;
		$media_privacy  = $folder->privacy;
		$media_group_id = (int) $folder->group_id;
		// @bbwt-com-end addons-media
	} elseif ( 'photo' === $type ) {
		$photo          = new BBoss_Media( $id );
		$media_user_id  = (int) $photo->user_id;
		$media_privacy  = $photo->privacy;
		$media_group_id = (int) $photo->group_id;
		if ( 'forums' === $media_privacy ) {
			$forum_post_id = bboss_media_get_forum_post_id( $id, 'photo' );
		}
		if ( 'message' === $media_privacy ) {
			$thread_id = bboss_media_get_thread_id( $id );
		}
		$activity_id    = $photo->activity_id;
		$attach_id      = $photo->attachment_id;
		// @bbwt-com-start addons-media
	} elseif ( 'video' === $type ) {
		$video          = new BP_Video( $id );
		$media_user_id  = (int) $video->user_id;
		$media_privacy  = $video->privacy;
		$media_group_id = (int) $video->group_id;
		if ( 'forums' === $media_privacy ) {
			$forum_post_id = bboss_media_get_forum_post_id( $id, 'video' );
		}
		if ( 'message' === $media_privacy ) {
			$thread_id = bp_video_get_thread_id( $id );
		}
		$activity_id    = $video->activity_id;
		$attach_id      = $video->attachment_id;
		// @bbwt-com-end addons-media
		// @bbwt-com-start addons-media
	} elseif ( 'document' === $type ) {
		$document       = new BP_Document( $id );
		$media_user_id  = (int) $document->user_id;
		$media_privacy  = $document->privacy;
		$media_group_id = (int) $document->group_id;
		if ( 'forums' === $media_privacy ) {
			$forum_post_id = bboss_media_get_forum_post_id( $id, 'document' );
		}
		if ( 'message' === $media_privacy ) {
			$thread_id = bp_document_get_thread_id( $id );
		}
		$activity_id    = $document->activity_id;
		$attach_id      = $document->attachment_id;
		// @bbwt-com-end addons-media
	}

	// Remember the comment before its privacy is swapped for the root post's below.
	$comment_activity_id = ( 'comment' === $media_privacy && bboss_is_active( 'activity' ) && ! empty( $activity_id ) ) ? (int) $activity_id : 0;

	// Resolve the forum from the post that holds the attachment.
	if ( ! empty( $forum_post_id ) ) {
		$forum_id = bboss_media_get_item_forum_id( $id, $type );
	}

	if ( 'comment' === $media_privacy && bboss_is_active( 'activity' ) && ! empty( $activity_id ) ) {
		$hierarchy = bboss_get_activity_hierarchy( $activity_id );
		if ( ! empty( $hierarchy ) ) {
			$main_parent_id = end( $hierarchy );
			if ( ! empty( $main_parent_id ) ) {
				$parent_activity = new BBoss_Activity_Activity( $main_parent_id['id'] );
				if ( ! empty( $parent_activity->id ) && ! empty( $parent_activity->privacy ) ) {
					$media_privacy = $parent_activity->privacy;
				}
			}
		}

		if ( empty( $media_privacy ) ) {
			$activity = new BBoss_Activity_Activity( $activity_id );
			if ( ! empty( $activity->item_id ) ) {
				$parent_activity = new BBoss_Activity_Activity( $activity->item_id );
				if ( ! empty( $parent_activity->id ) && ! empty( $parent_activity->privacy ) ) {
					$media_privacy = $parent_activity->privacy;
				} elseif ( ! empty( $activity->id ) && ! empty( $activity->privacy ) ) {
					$media_privacy = $activity->privacy;
				}
			} elseif ( ! empty( $activity->id ) && ! empty( $activity->privacy ) ) {
				$media_privacy = $activity->privacy;
			}
		}
	}

	switch ( $media_privacy ) {

		case 'public':
			if ( $media_user_id === $current_user_id ) {
				$can_view     = true;
				$can_download = true;
				$can_add      = true;
				$can_delete   = true;
				$can_edit     = true;
				$can_move     = true;
			} elseif ( bboss_current_user_can( 'bp_moderate' ) ) {
				$can_view     = true;
				$can_download = true;
				$can_delete   = true;
			} else {
				$can_view     = true;
				$can_download = true;
			}
			break;

		case 'grouponly':
			if ( bboss_is_active( 'groups' ) ) {

				$is_admin  = bboss_groups_is_user_admin( $current_user_id, $media_group_id );
				$is_mod    = bboss_groups_is_user_mod( $current_user_id, $media_group_id );
				$is_member = bboss_groups_is_user_member( $current_user_id, $media_group_id );

				if ( $media_user_id === $current_user_id || $is_admin ) {
					$can_view     = true;
					$can_download = true;
					$can_add      = true;
					$can_delete   = true;
					// Use can only do the thing if the user is admin OR status will be a members.
					if ( 'photo' === $type && ( $is_admin || 'members' === bboss_group_get_media_status( $media_group_id ) ) ) {
						$can_edit = true;
					}
					// @bbwt-com-start addons-media
					if ( ( 'document' === $type || 'folder' === $type ) && ( $is_admin || 'members' === bboss_group_get_document_status( $media_group_id ) ) ) {
						$can_edit = true;
					}
					if ( 'video' === $type && ( $is_admin || 'members' === bboss_group_get_video_status( $media_group_id ) ) ) {
						$can_edit = true;
					}
					// @bbwt-com-end addons-media
					if ( 'album' === $type && ( $is_admin || 'members' === bboss_group_get_album_status( $media_group_id ) ) ) {
						$can_edit = true;
					}
					$can_move = true;
				} elseif ( bboss_current_user_can( 'bp_moderate' ) ) {
					$can_view     = true;
					$can_download = true;
					$can_delete   = true;
				} elseif ( $is_mod ) {
					$can_view     = true;
					$can_download = true;
					$can_delete   = true;
				}

				// Handle edit permission for album seperately.
				if (
					'album' === $type &&
					(
						bboss_current_user_can( 'bp_moderate' ) ||
						$is_admin ||
						$media_user_id === $current_user_id
					)
				) {
					$can_edit = true;
				}

				$the_group = bboss_groups_get_group( $media_group_id );
				if ( $is_member || ( $the_group->id > 0 && $the_group->user_has_access ) ) {
					$can_view     = true;
					$can_download = true;
				}
			}

			break;

		case 'loggedin':
			if ( ! is_user_logged_in() ) {
				$can_view     = false;
				$can_download = false;
				$can_add      = false;
				$can_delete   = false;
				$can_edit     = false;
				$can_move     = false;
			} elseif ( $media_user_id === $current_user_id ) {
				$can_view     = true;
				$can_download = true;
				$can_add      = true;
				$can_delete   = true;
				$can_edit     = true;
				$can_move     = true;
			} elseif ( bboss_current_user_can( 'bp_moderate' ) ) {
				$can_view     = true;
				$can_download = true;
				$can_delete   = true;
			} else {
				$can_view     = true;
				$can_download = true;
			}
			break;

		case 'friends':
			$is_friend = ( bboss_is_active( 'friends' ) ) ? bboss_friends_check_friendship( $media_user_id, $current_user_id ) : false;
			if ( $media_user_id === $current_user_id ) {
				$can_view     = true;
				$can_download = true;
				$can_add      = true;
				$can_delete   = true;
				$can_edit     = true;
				$can_move     = true;
			} elseif ( bboss_current_user_can( 'bp_moderate' ) ) {
				$can_view     = true;
				$can_download = true;
				$can_delete   = true;
			} elseif ( $is_friend ) {
				$can_view     = true;
				$can_download = true;
			}
			break;

		case 'onlyme':
			if ( $media_user_id === $current_user_id ) {
				$can_view     = true;
				$can_download = true;
				$can_add      = true;
				$can_delete   = true;
				$can_edit     = true;
				$can_move     = true;
			} elseif ( bboss_current_user_can( 'bp_moderate' ) ) {
				$can_view     = true;
				$can_download = true;
				$can_delete   = true;
			}
			break;

		case 'forums':
			if ( bboss_is_active( 'forums' ) ) {
				/*
				 * Without a forum there is nothing to check against, and a held, spam or trashed
				 * post is for its author and moderators only, so both stay closed to other members.
				 */
				$has_access = false;

				// Not bbp_user_can_view_forum(): it lets anyone read private and hidden forums outside groups.
				// The forum is checked first, so a refused item does not also load the discussion.
				if ( ! empty( $forum_id ) && bboss_forums_user_can_read_forum( $forum_id, $current_user_id ) ) {
					$can_moderate = current_user_can( 'moderate', $forum_id );
					if ( ! $can_moderate && ! empty( $current_user_id ) && bboss_is_active( 'groups' ) ) {
						$forum_group_id = (int) bboss_bbp_forum_recursive_group_id( $forum_id );
						$can_moderate   = ! empty( $forum_group_id ) && ( bboss_groups_is_user_admin( $current_user_id, $forum_group_id ) || bboss_groups_is_user_mod( $current_user_id, $forum_group_id ) );
					}

					$has_access = $can_moderate || bboss_media_is_forum_post_public( $forum_post_id );
				}

				if ( $media_user_id === $current_user_id ) {
					$can_view     = true;
					$can_download = true;
					$can_add      = true;
					$can_delete   = true;
					$can_edit     = true;
					$can_move     = true;
				} elseif ( bboss_current_user_can( 'bp_moderate' ) ) {
					$can_view     = true;
					$can_download = true;
					$can_delete   = true;
				} elseif ( $has_access ) {
					if ( bboss_current_user_can( 'bp_moderate' ) ) {
						$can_delete = true;
					}
					$can_view     = true;
					$can_download = true;
				}
			}
			break;

		case 'message':
			if ( bboss_is_active( 'messages' ) ) {
				$has_access = bboss_messages_check_thread_access( $thread_id, $current_user_id );
				if ( ! is_user_logged_in() ) {
					$can_view     = false;
					$can_download = false;
					$can_add      = false;
					$can_delete   = false;
					$can_edit     = false;
					$can_move     = false;
				} elseif ( ! $thread_id ) {
					$can_view     = false;
					$can_download = false;
					$can_add      = false;
					$can_delete   = false;
					$can_edit     = false;
					$can_move     = false;
				} elseif ( $media_user_id === $current_user_id ) {
					$can_view     = true;
					$can_download = true;
					$can_add      = true;
					$can_delete   = true;
					$can_edit     = true;
					$can_move     = true;
				} elseif ( bboss_current_user_can( 'bp_moderate' ) ) {
					$can_view     = true;
					$can_download = true;
					$can_delete   = true;
				} elseif ( $has_access > 0 ) {
					$can_view     = true;
					$can_download = true;
				}
			}
			break;
	}

	// A file on a comment is for those who can read the comment. The root's privacy value cannot tell:
	// a group post is "public" even in a private group, and "friends" means the post author's (PROD-10904).
	if (
		! empty( $comment_activity_id ) &&
		function_exists( 'bboss_activity_user_can_view' ) &&
		$media_user_id !== $current_user_id &&
		! bboss_current_user_can( 'bp_moderate' )
	) {
		$can_view     = bboss_activity_user_can_view( $comment_activity_id, $current_user_id );
		$can_download = $can_view;

		if ( ! $can_view ) {
			$can_add    = false;
			$can_edit   = false;
			$can_delete = false;
			$can_move   = false;
		}
	}

	// A stored attachment ID that is not positive can never match, so fail closed.
	if (
		! empty( $attachment_id ) &&
		(int) $attachment_id > 0 &&
		in_array(
			$type,
			array(
				'photo',
				// @bbwt-com-start addons-media
				'video',
				'document',
				// @bbwt-com-end addons-media
			),
			true
		) &&
		( (int) $attach_id <= 0 || (int) $attachment_id !== (int) $attach_id )
	) {
		$can_view     = false;
		$can_download = false;
		$can_add      = false;
		$can_edit     = false;
		$can_delete   = false;
		$can_move     = false;
	}

	if ( ! bboss_is_profile_albums_support_enabled() && (
		'photo' === $type
		// @bbwt-com-start addons-media
		|| 'video' === $type
		// @bbwt-com-end addons-media
	) && 'grouponly' !== $media_privacy ) {
		$can_move = false;
	}

	if ( ! bboss_is_group_albums_support_enabled() && (
		'photo' === $type
		// @bbwt-com-start addons-media
		|| 'video' === $type
		// @bbwt-com-end addons-media
	) && 'grouponly' === $media_privacy ) {
		$can_move = false;
	}

	$data['can_view']     = $can_view;
	$data['can_download'] = $can_download;
	$data['can_add']      = $can_add;
	$data['can_edit']     = $can_edit;
	$data['can_delete']   = $can_delete;
	$data['can_move']     = $can_move;

	/**
	 * Filter for the media access for the user.
	 *
	 * @param array  $data           Access data array.
	 * @param int    $id             Media|Document|Video|Folder|Album id.
	 * @param string $type           Media|Document|Video|Folder|Album type.
	 * @param int    $media_group_id group id.
	 */
	return apply_filters( 'bb_media_user_can_access', $data, $id, $type, $media_group_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_user_can_access' ) && ! function_exists( 'bb_media_user_can_access' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_user_can_access()}.
	 *
	 * @deprecated Use bboss_media_user_can_access() instead.
	 */
	function bb_media_user_can_access( $id, $type, $attachment_id = 0 ) {
		return bboss_media_user_can_access( $id, $type, $attachment_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * A simple function that uses mtime to delete files older than a given age (in seconds)
 * Very handy to rotate backup or log files, for example...
 *
 * Also expires the document and video preview symlinks while the BuddyBoss Add-ons
 * cleanup for them is not loaded, so their preview URLs do not outlive the usual age.
 *
 * @since BuddyBoss 1.7.0
 * @since BuddyBoss 3.7.0 Also expires document and video preview symlinks when
 *                              their Add-ons cleanup is not loaded.
 *
 * @return array|void the list of deleted files
 */
function bboss_media_delete_older_symlinks() {

	if ( ! bboss_enable_symlinks() ) {
		return;
	}

	// Get media previews symlink directory path.
	$dir     = bboss_media_symlink_path();
	$max_age = apply_filters( 'bb_media_delete_older_symlinks_time', 3600 * 24 * 15 ); // Delete the file older than 15 day.
	$dir     = realpath( $dir );
	$list    = array();

	// A missing photo folder skips only the photo sweep, not the preview cleanup below.
	if ( false !== $dir && is_dir( $dir ) ) {
		$list = bboss_media_delete_older_files_in_dir( $dir, time() - $max_age );
	}

	/*
	 * Document and video previews are created by BuddyBoss Add-ons, which also schedules
	 * their cleanup. When that code is not loaded (no entitlement, Add-ons inactive or
	 * outdated), the symlinks it created earlier would never expire. Expire them here,
	 * only while the Add-ons cleanup is missing, so the two never run side by side.
	 */
	$previews_dir = wp_upload_dir();
	$previews_dir = $previews_dir['basedir'] . '/bb-platform-previews';
	$unowned      = array(
		// @bbwt-com-start addons-media
		'bb_document_delete_older_symlinks' => md5( 'bb-documents' ),
		'bb_video_delete_older_symlinks'    => md5( 'bb-videos' ),
		// @bbwt-com-end addons-media
	);

	foreach ( $unowned as $addons_cleanup => $folder ) {
		if ( function_exists( $addons_cleanup ) ) {
			continue;
		}

		$type_dir = realpath( $previews_dir . '/' . $folder );
		if ( false === $type_dir || ! is_dir( $type_dir ) ) {
			continue;
		}

		/** This filter is documented in BuddyBoss Add-ons, where the matching cleanup lives. */
		$type_max_age = apply_filters( $addons_cleanup . '_time', 3600 * 24 * 15 );

		$list = array_merge( $list, bboss_media_delete_older_files_in_dir( $type_dir, time() - $type_max_age, true ) );
	}

	if ( ! empty( $list ) ) {
		do_action( 'bb_media_delete_older_symlinks' );
	}

	return $list;

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_delete_older_symlinks' ) && ! function_exists( 'bb_media_delete_older_symlinks' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_delete_older_symlinks()}.
	 *
	 * @deprecated Use bboss_media_delete_older_symlinks() instead.
	 */
	function bb_media_delete_older_symlinks() {
		return bboss_media_delete_older_symlinks();
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete the entries of one preview directory that are older than a given time.
 *
 * Reads a single directory, without recursion.
 *
 * @since BuddyBoss 3.7.0
 *
 * @param string $dir        Absolute directory path.
 * @param int    $limit      Unix time. Entries changed before it are deleted.
 * @param bool   $links_only Whether to delete symlinks only and leave real files alone.
 *                           Dangling symlinks are deleted too.
 *
 * @return array The deleted paths.
 */
function bboss_media_delete_older_files_in_dir( $dir, $limit, $links_only = false ) {
	$list = array();
	$dh   = opendir( $dir );
	if ( false === $dh ) {
		return $list;
	}

	while ( ( $file = readdir( $dh ) ) !== false ) {
		if ( $file === '.' || $file === '..' ) {
			continue;
		}

		$file = $dir . '/' . $file;

		if ( $links_only ) {
			if ( ! is_link( $file ) ) {
				continue;
			}
		} elseif ( ! file_exists( $file ) ) {
			continue;
		}

		$file_time = lstat( $file );
		$file_time = isset( $file_time['ctime'] ) ? (int) $file_time['ctime'] : filemtime( $file );

		if ( $file_time < $limit ) {
			$list[] = $file;
			wp_delete_file( $file );
		}
	}
	closedir( $dh );

	return $list;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_delete_older_files_in_dir' ) && ! function_exists( 'bb_media_delete_older_files_in_dir' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_delete_older_files_in_dir()}.
	 *
	 * @deprecated Use bboss_media_delete_older_files_in_dir() instead.
	 */
	function bb_media_delete_older_files_in_dir( $dir, $limit, $links_only = false ) {
		return bboss_media_delete_older_files_in_dir( $dir, $limit, $links_only );
	}
}
// @bbwt-com-end compat-layer


add_action(
	'bp_init',
	function () {
		bboss_core_schedule_cron( 'bb_media_deleter_older_symlink', 'bboss_media_delete_older_symlinks', 'bb_schedule_15days' );
	}
);

/**
 * Run migration for media and video description from post table to media table.
 *
 * @since BuddyBoss 2.4.50
 *
 * @return void
 */
function bboss_media_migration() {
	global $wpdb, $bp;

	/**
	 * Migrate media description from post table to media table.
	 *
	 * @since BuddyBoss 2.4.50
	 */
	$wpdb->query( "UPDATE {$bp->media->table_name} AS m JOIN {$wpdb->posts} AS p ON p.ID = m.attachment_id SET m.description = p.post_content" ); // phpcs:ignore
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_migration' ) && ! function_exists( 'bb_media_migration' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_migration()}.
	 *
	 * @deprecated Use bboss_media_migration() instead.
	 */
	function bb_media_migration() {
		return bboss_media_migration();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get activity media.
 *
 * @BuddyBoss 2.5.50
 *
 * @param object|null $activity Activity object.
 * @param array|null  $args     Extra argument to fetch media.
 *
 * @return string|bool
 */
function bboss_bb_media_get_activity_media( $activity = '', $args = array() ) {
	global $media_template;

	if ( empty( $activity ) ) {
		global $activities_template;
		if ( isset( $activities_template->activity ) ) {
			$activity = $activities_template->activity;
		}
	}

	if ( empty( $activity ) ) {
		return false;
	}

	// Get activity metas.
	$activity_metas = bboss_activity_get_metadata( $activity->id );
	$media_ids      = '';
	if ( ! empty( $activity_metas['bp_media_ids'][0] ) ) {
		$media_ids = $activity_metas['bp_media_ids'][0];
	} elseif ( ! empty( $activity_metas['bp_media_id'][0] ) ) {
		$media_ids = $activity_metas['bp_media_id'][0];
	}

	if ( empty( $media_ids ) ) {
		return false;
	}

	// Media based on group setting for forum.
	if (
		(
			bboss()->activity->id === $activity->component &&
			! bboss_is_profile_media_support_enabled()
		) ||
		(
			bboss_is_active( 'groups' ) &&
			bboss()->groups->id === $activity->component &&
			! bboss_is_group_media_support_enabled()
		)
	) {
		return false;
	}

	$media_args = array(
		'include'  => $media_ids,
		'order_by' => 'menu_order',
		'sort'     => 'ASC',
		'per_page' => 0,
	);

	$media_args = bboss_parse_args(
		$args,
		$media_args,
		'activity_media'
	);

	// @bbwt-com-start paid-activity-features
	if (
		bboss_is_active( 'activity' ) &&
		bboss_get_activity_scheduled_status() === $activity->status
	) {
		$media_args['status'] = bboss_media_get_scheduled_status();
	}
	// @bbwt-com-end paid-activity-features

	// Determine if this is a group context.
	// For activity comments, check the parent activity's component to ensure
	// media attached to group activity comments inherit group privacy.
	$is_group_context = false;

	if ( 'activity_comment' === $activity->type && ! empty( $activity->item_id ) ) {
		$parent_activity = new BBoss_Activity_Activity( $activity->item_id );
		if ( bboss_is_active( 'groups' ) && ! empty( $parent_activity->component ) ) {
			$is_group_context = 'groups' === $parent_activity->component;
		}
	} else {
		$is_group_context = bboss_is_active( 'groups' ) && 'groups' === $activity->component;
	}

	if ( $is_group_context ) {
		if ( bboss_is_group_media_support_enabled() ) {
			$media_args['privacy'] = array( 'grouponly' );
			if ( 'activity_comment' === $activity->type ) {
				$media_args['privacy'][] = 'comment';
			}
			if ( ! bboss_is_group_albums_support_enabled() ) {
				$media_args['album_id'] = 'existing-media';
			}
		} else {
			$media_args['privacy']  = array( '0' );
			$media_args['album_id'] = 'existing-media';
		}
	} else {
		$media_args['privacy'] = bboss_media_query_privacy( $activity->user_id, 0, $activity->component );

		if ( 'activity_comment' === $activity->type ) {
			$media_args['privacy'][] = 'comment';
		}

		if ( ! bboss_is_profile_media_support_enabled() ) {
			$media_args['user_id'] = 'null';
		}
		if ( ! bboss_is_profile_albums_support_enabled() ) {
			$media_args['album_id'] = 'existing-media';
		}
	}

	$is_forum_activity = false;
	if (
		bboss_is_active( 'forums' )
		&& in_array(
			$activity->type,
			array(
				'bbp_forum_create',
				'bbp_topic_create',
				'bbp_reply_create',
			),
			true
		)
		&& bboss_is_forums_media_support_enabled()
	) {
		$is_forum_activity = true;
		$media_args['privacy'][] = 'forums';
	}

	/**
	 * If the content has been changed by these filters bb_moderation_has_blocked_message,
	 * bb_moderation_is_blocked_message, bb_moderation_is_suspended_message then
	 * it will hide media content which is created by blocked/blocked/suspended member.
	 */
	$hide_forum_activity = function_exists( 'bboss_moderation_to_hide_forum_activity' ) ? bboss_moderation_to_hide_forum_activity( $activity->id ) : false;

	if ( true === $hide_forum_activity ) {
		return false;
	}

	$content = '';
	if ( bboss_has_media( $media_args ) ) {
		ob_start();
		?>
		<div class="bb-activity-media-wrap
			<?php
			echo 'bb-media-length-' . esc_attr( $media_template->media_count );
			echo $media_template->media_count > 5 ? ' bb-media-length-more' : '';
			echo true === $is_forum_activity ? ' forums-media-wrap' : '';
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
		$content = ob_get_clean();
	}

	return $content;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bb_media_get_activity_media' ) && ! function_exists( 'bb_media_get_activity_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bb_media_get_activity_media()}.
	 *
	 * @deprecated Use bboss_bb_media_get_activity_media() instead.
	 */
	function bb_media_get_activity_media( $activity = '', $args = array() ) {
		return bboss_bb_media_get_activity_media( $activity, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Maximum thumbnail length in comment.
 *
 * @since BuddyBoss 2.5.80
 *
 * @return int
 */
function bboss_media_get_activity_comment_max_thumb_length() {
	return (int) apply_filters( 'bb_media_get_activity_comment_max_thumb_length', 2 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_activity_comment_max_thumb_length' ) && ! function_exists( 'bb_media_get_activity_comment_max_thumb_length' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_activity_comment_max_thumb_length()}.
	 *
	 * @deprecated Use bboss_media_get_activity_comment_max_thumb_length() instead.
	 */
	function bb_media_get_activity_comment_max_thumb_length() {
		return bboss_media_get_activity_comment_max_thumb_length();
	}
}
// @bbwt-com-end compat-layer


/**
 * Maximum thumbnail length in activity.
 *
 * @since BuddyBoss 2.5.80
 *
 * @return int
 */
function bboss_media_get_activity_max_thumb_length() {
	return (int) apply_filters( 'bb_media_get_activity_max_thumb_length', 5 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_activity_max_thumb_length' ) && ! function_exists( 'bb_media_get_activity_max_thumb_length' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_activity_max_thumb_length()}.
	 *
	 * @deprecated Use bboss_media_get_activity_max_thumb_length() instead.
	 */
	function bb_media_get_activity_max_thumb_length() {
		return bboss_media_get_activity_max_thumb_length();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the media published status.
 *
 * @since BuddyBoss 2.6.10
 *
 * @return string
 */
function bboss_media_get_published_status() {
	return bboss()->media->published_status;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_published_status' ) && ! function_exists( 'bb_media_get_published_status' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_published_status()}.
	 *
	 * @deprecated Use bboss_media_get_published_status() instead.
	 */
	function bb_media_get_published_status() {
		return bboss_media_get_published_status();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start paid-activity-features
/**
 * Return the media scheduled status.
 *
 * @since BuddyBoss 2.6.10
 *
 * @return string
 */
function bboss_media_get_scheduled_status() {
	return bboss()->media->scheduled_status;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_scheduled_status' ) && ! function_exists( 'bb_media_get_scheduled_status' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_scheduled_status()}.
	 *
	 * @deprecated Use bboss_media_get_scheduled_status() instead.
	 */
	function bb_media_get_scheduled_status() {
		return bboss_media_get_scheduled_status();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end paid-activity-features
