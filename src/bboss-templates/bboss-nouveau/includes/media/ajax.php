<?php
/**
 * Media Ajax functions
 *
 * @since BuddyBoss 1.0.0
 * @version 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

add_action(
	'admin_init',
	function() {
		$ajax_actions = array(
			array(
				'media_filter' => array(
					'function' => 'bboss_nouveau_ajax_object_template_loader',
					'nopriv'   => true,
				),
			),
			array(
				'media_albums_loader' => array(
					'function' => 'bboss_nouveau_ajax_albums_loader',
					'nopriv'   => true,
				),
			),
			array(
				'media_get_media_description' => array(
					'function' => 'bboss_nouveau_ajax_media_get_media_description',
					'nopriv'   => true,
				),
			),
			array(
				'media_upload' => array(
					'function' => 'bboss_nouveau_ajax_media_upload',
					'nopriv'   => true,
				),
			),
			array(
				'media_save' => array(
					'function' => 'bboss_nouveau_ajax_media_save',
					'nopriv'   => true,
				),
			),
			array(
				'media_delete' => array(
					'function' => 'bboss_nouveau_ajax_media_delete',
					'nopriv'   => true,
				),
			),
			array(
				'media_move_to_album' => array(
					'function' => 'bboss_nouveau_ajax_media_move_to_album',
					'nopriv'   => true,
				),
			),
			array(
				'media_album_save' => array(
					'function' => 'bboss_nouveau_ajax_media_album_save',
					'nopriv'   => true,
				),
			),
			array(
				'media_album_delete' => array(
					'function' => 'bboss_nouveau_ajax_media_album_delete',
					'nopriv'   => true,
				),
			),
			array(
				'media_get_activity' => array(
					'function' => 'bboss_nouveau_ajax_media_get_activity',
					'nopriv'   => true,
				),
			),
			array(
				'media_delete_attachment' => array(
					'function' => 'bboss_nouveau_ajax_media_delete_attachment',
					'nopriv'   => true,
				),
			),
			array(
				'media_update_privacy' => array(
					'function' => 'bboss_nouveau_ajax_media_update_privacy',
					'nopriv'   => true,
				),
			),
			array(
				'media_description_save' => array(
					'function' => 'bboss_nouveau_ajax_media_description_save',
					'nopriv'   => true,
				),
			),
			array(
				'media_get_album_view' => array(
					'function' => 'bboss_nouveau_ajax_media_get_album_view',
					'nopriv'   => true,
				),
			),
			array(
				'media_move' => array(
					'function' => 'bboss_nouveau_ajax_media_move',
					'nopriv'   => true,
				),
			),
		);

		foreach ( $ajax_actions as $ajax_action ) {
			$action = key( $ajax_action );

			add_action( bboss_ajax_action_hook( $action ), $ajax_action[ $action ]['function'] );

			if ( ! empty( $ajax_action[ $action ]['nopriv'] ) ) {
				add_action( bboss_ajax_action_hook( $action, true ), $ajax_action[ $action ]['function'] );
			}
		}
	},
	12
);

/**
 * Load the template loop for the albums object.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return string Template loop for the albums object
 */
function bboss_nouveau_ajax_albums_loader() {
	$response = array(
		'feedback' => sprintf(
			'<div class="bp-feedback error bp-ajax-message"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'There was a problem performing this action. Please try again.', 'buddyboss' )
		),
	);

	// Bail if not a POST action.
	if ( ! bboss_is_post_request() ) {
		wp_send_json_error( $response );
	}

	// Use default nonce.
	$nonce = bboss_filter_input_string( INPUT_POST, '_wpnonce' );
	$check = 'bp_nouveau_media';

	// Nonce check!
	if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, $check ) ) {
		wp_send_json_error( $response );
	}

	$page = filter_input( INPUT_POST, 'page', FILTER_VALIDATE_INT );

	$page = ! empty( $page ) ? $page : 1;

	ob_start();
	if ( bboss_has_albums( array( 'page' => $page ) ) ) {
		while ( bboss_album() ) {
			bboss_the_album();
			bboss_get_template_part( 'media/album-entry' );
		}

		if ( bboss_album_has_more_items() ) : ?>

			<li class="load-more">
				<a class="button outline" href="<?php bboss_album_has_more_items(); ?>"><?php esc_html_e( 'Load More', 'buddyboss' ); ?></a>
			</li>

			<?php
		endif;
	}
	$albums = ob_get_contents();
	ob_end_clean();

	wp_send_json_success(
		array(
			'albums' => $albums,
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_ajax_albums_loader' ) && ! function_exists( 'bp_nouveau_ajax_albums_loader' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_ajax_albums_loader()}.
	 *
	 * @deprecated Use bboss_nouveau_ajax_albums_loader() instead.
	 */
	function bp_nouveau_ajax_albums_loader() {
		return bboss_nouveau_ajax_albums_loader();
	}
}
// @bbwt-com-end compat-layer


/**
 * Upload a media via a POST request.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return string HTML
 */
function bboss_nouveau_ajax_media_upload() {
	$response = array(
		'feedback' => __( 'There was a problem when trying to upload this file.', 'buddyboss' ),
	);

	// Bail if not a POST action.
	if ( ! bboss_is_post_request() ) {
		wp_send_json_error( $response, 500 );
	}

	// Use default nonce.
	$nonce = bboss_filter_input_string( INPUT_POST, '_wpnonce' );
	$check = 'bp_nouveau_media';

	// Nonce check!
	if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, $check ) ) {
		wp_send_json_error( $response, 500 );
	}

	// Upload file.
	$result = bboss_media_upload();

	if ( is_wp_error( $result ) ) {
		$response['feedback'] = $result->get_error_message();
		wp_send_json_error( $response, $result->get_error_code() );
	}

	wp_send_json_success( $result );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_ajax_media_upload' ) && ! function_exists( 'bp_nouveau_ajax_media_upload' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_ajax_media_upload()}.
	 *
	 * @deprecated Use bboss_nouveau_ajax_media_upload() instead.
	 */
	function bp_nouveau_ajax_media_upload() {
		return bboss_nouveau_ajax_media_upload();
	}
}
// @bbwt-com-end compat-layer


/**
 * Save media
 *
 * @since BuddyBoss 1.0.0
 *
 * @return string HTML
 */
function bboss_nouveau_ajax_media_save() {
	$response = array(
		'feedback' => sprintf(
			'<div class="bp-feedback error bp-ajax-message"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'There was a problem performing this action. Please try again.', 'buddyboss' )
		),
	);

	// Bail if not a POST action.
	if ( ! bboss_is_post_request() ) {
		wp_send_json_error( $response );
	}

	// Use default nonce.
	$nonce = bboss_filter_input_string( INPUT_POST, '_wpnonce' );
	$check = 'bp_nouveau_media';

	// Nonce check!
	if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, $check ) ) {
		wp_send_json_error( $response );
	}

	$group_id = bboss_is_active( 'groups' ) ? (int) filter_input( INPUT_POST, 'group_id', FILTER_SANITIZE_NUMBER_INT ) : 0;

	if (
		( ( bboss_is_my_profile() || bboss_is_user_media() ) && empty( bboss_user_can_create_media() ) ) ||
		( bboss_is_active( 'groups' ) && ! empty( $group_id ) && ( ! bboss_groups_can_user_manage_media( bboss_loggedin_user_id(), $group_id ) || ! bboss_is_group_media_support_enabled() ) )
	) {
		wp_send_json_error( $response );
	}

	$album_id         = (int) filter_input( INPUT_POST, 'album_id', FILTER_VALIDATE_INT );
	$current_album_id = bboss_is_single_album() ? (int) bboss_action_variable( 0 ) : false;

	// Security check like when changing the html with album id.
	if ( ! empty( $album_id ) && bboss_is_single_album() && $current_album_id !== $album_id ) {
		$response['feedback'] = sprintf(
			'<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'There was a problem saving media.', 'buddyboss' )
		);

		$album = new BBoss_Media_Album( $album_id );

		// If the album is not found, throw an error.
		if ( empty( $album ) ) {
			wp_send_json_error( $response );
		}

		$album_privacy  = $album->privacy;
		$album_group_id = (int) $album->group_id;
		$album_error    = false;

		// If user on my profile or user media then throw error if the album is a group album or vice versa or if the group id is not the same as the album group id.
		if ( 'grouponly' === $album_privacy && ( bboss_is_my_profile() || bboss_is_user_media() ) ) {
			$album_error = true;
		} elseif ( 'public' === $album_privacy && bboss_is_active( 'groups' ) && bboss_is_group_albums() ) {
			$album_error = true;
		} elseif (
			bboss_is_active( 'groups' ) &&
			! empty( $group_id ) &&
			bboss_is_group_albums() &&
			(
				bboss_get_current_group_id() !== $album_group_id ||
				$album_group_id !== $group_id
			)
		) {
			$album_error = true;
		}

		if ( $album_error ) {
			wp_send_json_error( $response );
		}

		// If the album is a group album, check if the user has permission to add media to the album.
		// If the album is not a group album, check if the user has permission to add media to the album.
		if ( empty( $group_id ) ) {
			$album_access = bboss_media_user_can_access( $album_id, 'album' );
			$can_add      = true === (bool) $album_access['can_add'];
			if ( ! $can_add ) {
				$response['feedback'] = sprintf(
					'<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
					esc_html__( 'You do not have permission to add media to this album.', 'buddyboss' )
				);
				wp_send_json_error( $response );
			}
		}
	}

	$medias = filter_input( INPUT_POST, 'medias', FILTER_CALLBACK, array( 'options' => 'sanitize_text_field' ) );
	$medias = is_array( $medias ) ? $medias : array();
	if ( empty( $medias ) ) {
		$response['feedback'] = sprintf(
			'<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'Please upload media before saving.', 'buddyboss' )
		);

		wp_send_json_error( $response );
	} elseif ( ! empty( $album_id ) && bboss_is_single_album() ) {
		// Check if the album ids have same value as the $album_id.
		$album_ids = array_map( 'intval', array_column( $medias, 'album_id' ) );
		if ( ! in_array( $album_id, $album_ids, true ) ) {
			$response['feedback'] = sprintf(
				'<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
				esc_html__( 'There was a problem saving media.', 'buddyboss' )
			);
			wp_send_json_error( $response );
		}
	}

	// A destination album must be one the user can add to, and must belong to the checked group (or none).
	if ( ! empty( $album_id ) ) {
		$destination_album = new BBoss_Media_Album( $album_id );
		$album_access      = empty( $group_id ) ? bboss_media_user_can_access( $album_id, 'album' ) : array();

		if (
			empty( $destination_album->id ) ||
			(int) $destination_album->group_id !== $group_id ||
			( empty( $group_id ) && empty( $album_access['can_add'] ) )
		) {
			$response['feedback'] = sprintf(
				'<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
				esc_html__( 'You do not have permission to add media to this album.', 'buddyboss' )
			);
			wp_send_json_error( $response );
		}
	}

	// Save every photo into the group and album checked above; never trust the per-item values from the request.
	foreach ( $medias as $key => $media ) {
		if ( ! is_array( $media ) ) {
			unset( $medias[ $key ] );
			continue;
		}

		$medias[ $key ]['group_id']   = $group_id;
		$medias[ $key ]['album_id']   = (int) $album_id;
		$medias[ $key ]['message_id'] = 0;
	}

	$privacy = bboss_filter_input_string( INPUT_POST, 'privacy' );
	$content = bboss_filter_input_string( INPUT_POST, 'content' );

	// handle media uploaded.
	$media_ids = bboss_media_add_handler( $medias, $privacy, $content );

	$media = '';
	if ( ! empty( $media_ids ) ) {
		ob_start();
		if (
			bboss_has_media(
				array(
					'include'  => implode( ',', $media_ids ),
					'per_page' => 0,
				)
			)
		) {
			while ( bboss_media() ) {
				bboss_the_media();
				bboss_get_template_part( 'media/entry' );
			}
		}
		$media = ob_get_contents();
		ob_end_clean();
	}

	$skip_error = false;

	// Do not send the error if is album page and the current album id is not the same as the album id in the request.
	// This is scenario when user selects the album from the dropdown and after uploading the media.
	if ( bboss_is_single_album() && $current_album_id !== $album_id && empty( $media ) && ! empty( $media_ids ) && ! empty( $album_id ) ) {
		$tmp_args = array(
			'include'  => implode( ',', $media_ids ),
			'per_page' => 0,
			'album_id' => $album_id,
		);

		if ( ! empty( $group_id ) ) {
			$tmp_args['group_id'] = $group_id;
		}

		$has_media_in_album = bboss_has_media( $tmp_args );
		if ( $has_media_in_album ) {
			$skip_error = true;
		}
	}

	if ( empty( $media ) && ! $skip_error ) {
		$response['feedback'] = sprintf(
			'<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'There was a problem saving media.', 'buddyboss' )
		);
		wp_send_json_error( $response );
	}

	$media_personal_count = 0;
	$media_group_count    = 0;
	$media_all_count      = 0;
	$album_counts         = array(
		'album_total_count' => 0,
		'album_media_count' => 0,
		// @bbwt-com-start addons-media
		'album_video_count' => 0,
		// @bbwt-com-end addons-media
	);

	if ( bboss_is_user_media() ) {
		add_filter( 'bp_ajax_querystring', 'bp_media_object_template_results_media_personal_scope', 20 );
		bboss_has_media( bboss_ajax_querystring( 'media' ) );
		$media_personal_count = bboss_core_number_format( $GLOBALS['media_template']->total_media_count );
		remove_filter( 'bp_ajax_querystring', 'bp_media_object_template_results_media_personal_scope', 20 );
	}

	if ( bboss_is_group_media() ) {
		$media_group_count = bboss_media_get_total_group_media_count();
	}

	if ( bboss_is_media_directory() ) {

		add_filter( 'bp_ajax_querystring', 'bp_media_object_results_media_all_scope', 20 );
		bboss_has_media( bboss_ajax_querystring( 'media' ) );
		$media_all_count = bboss_core_number_format( $GLOBALS['media_template']->total_media_count );
		remove_filter( 'bp_ajax_querystring', 'bp_media_object_results_media_all_scope', 20 );

		add_filter( 'bp_ajax_querystring', 'bp_media_object_template_results_media_personal_scope', 20 );
		bboss_has_media( bboss_ajax_querystring( 'media' ) );
		$media_personal_count = bboss_core_number_format( $GLOBALS['media_template']->total_media_count );
		remove_filter( 'bp_ajax_querystring', 'bp_media_object_template_results_media_personal_scope', 20 );

		add_filter( 'bp_ajax_querystring', 'bp_media_object_template_results_media_groups_scope', 20 );
		bboss_has_media( bboss_ajax_querystring( 'groups' ) );
		$media_group_count = bboss_core_number_format( $GLOBALS['media_template']->total_media_count );
		remove_filter( 'bp_ajax_querystring', 'bp_media_object_template_results_media_groups_scope', 20 );

	}

	// Get album counts if uploading to an album.
	if ( ! empty( $album_id ) ) {
		$album_counts = bboss_media_get_album_counts( $album_id, $group_id );
	}

	wp_send_json_success(
		array(
			'media'                => $media,
			'media_personal_count' => $media_personal_count,
			'media_group_count'    => $media_group_count,
			'media_all_count'      => $media_all_count,
			'album_total_count'    => (int) $album_counts['album_total_count'],
			'album_media_count'    => (int) $album_counts['album_media_count'],
			// @bbwt-com-start addons-media
			'album_video_count'    => (int) $album_counts['album_video_count'],
			// @bbwt-com-end addons-media
		)
	);

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_ajax_media_save' ) && ! function_exists( 'bp_nouveau_ajax_media_save' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_ajax_media_save()}.
	 *
	 * @deprecated Use bboss_nouveau_ajax_media_save() instead.
	 */
	function bp_nouveau_ajax_media_save() {
		return bboss_nouveau_ajax_media_save();
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete media
 *
 * @since BuddyBoss 1.0.0
 *
 * @return string HTML
 */
function bboss_nouveau_ajax_media_delete() {
	$response = array(
		'feedback' => sprintf(
			'<div class="bp-feedback error bp-ajax-message"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'There was a problem performing this action. Please try again.', 'buddyboss' )
		),
	);

	// Bail if not a POST action.
	if ( ! bboss_is_post_request() ) {
		wp_send_json_error( $response );
	}

	// Use default nonce.
	$nonce = bboss_filter_input_string( INPUT_POST, '_wpnonce' );
	$check = 'bp_nouveau_media';

	$media_content = '';

	// Nonce check!
	if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, $check ) ) {
		wp_send_json_error( $response );
	}

	$media       = filter_input( INPUT_POST, 'media', FILTER_SANITIZE_NUMBER_INT, FILTER_REQUIRE_ARRAY );
	$activity_id = filter_input( INPUT_POST, 'activity_id', FILTER_SANITIZE_NUMBER_INT );
	$from_where  = bboss_filter_input_string( INPUT_POST, 'from_where' );

	if ( empty( $media ) ) {
		$response['feedback'] = sprintf(
			'<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'Please select media to delete.', 'buddyboss' )
		);

		wp_send_json_error( $response );
	}

	// Get album ID and group ID before deletion for count updates.
	$album_id = 0;
	$group_id = 0;
	if ( ! empty( $media[0] ) ) {
		$first_media = new BBoss_Media( $media[0] );
		if ( ! empty( $first_media->id ) ) {
			$album_id = $first_media->album_id;
			$group_id = $first_media->group_id;
		}
	}

	$media_ids = array();
	foreach ( $media as $media_id ) {

		if ( bboss_media_user_can_delete( $media_id ) ) {

			// delete media.
			if ( bboss_media_delete( array( 'id' => $media_id ) ) ) {
				$media_ids[] = $media_id;
			}
		}
	}

	if ( count( $media_ids ) !== count( $media ) ) {
		$response['feedback'] = sprintf(
			'<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'There was a problem deleting media.', 'buddyboss' )
		);
		wp_send_json_error( $response );
	}

	$response          = array();
	$can_view_activity = $activity_id && bboss_is_active( 'activity' ) && bboss_activity_user_can_view( (int) $activity_id );
	if ( $can_view_activity ) {
		$response = bboss_media_get_activity_media( (int) $activity_id );

		// A comment kept after the delete shows its grid with the comment
		// thumbnail limit, so return the markup the comment template renders.
		$media_activity = new BBoss_Activity_Activity( (int) $activity_id );
		if ( ! empty( $media_activity->id ) && 'activity_comment' === $media_activity->type ) {
			ob_start();
			bboss_media_activity_comment_entry( $media_activity->id );
			$response            = (array) $response;
			$response['content'] = ob_get_clean();
		}
	}

	$delete_box       = false;
	$activity_content = '';
	if ( 'activity' === $from_where ) {
		// Get activity object.
		$activity = new BBoss_Activity_Activity( $activity_id );

		if ( empty( $activity->id ) ) {
			$delete_box = true;
		} elseif ( $can_view_activity ) {
			ob_start();
			if ( bboss_has_activities(
				array(
					'include' => $activity_id,
					'scope'   => false,
				)
			) ) {
				while ( bboss_activities() ) {
					bboss_the_activity();
					bboss_get_template_part( 'activity/entry' );
				}
			}

			$activity_content = ob_get_clean();

		}
	}

	$media_html_content   = '';
	$media_personal_count = 0;
	$media_group_count    = 0;
	if ( bboss_is_user_media() ) {
		add_filter( 'bp_ajax_querystring', 'bp_media_object_template_results_media_personal_scope', 20 );

		$media_args = bboss_ajax_querystring( 'media' );
		$media_args = bboss_parse_args( $media_args );
		unset( $media_args['per_page'] );
		$has_medias           = bboss_has_media( $media_args );
		$media_personal_count = bboss_core_number_format( $GLOBALS['media_template']->total_media_count );

		remove_filter( 'bp_ajax_querystring', 'bp_media_object_template_results_media_personal_scope', 20 );

		ob_start();
		if ( $has_medias ) {
			while ( bboss_media() ) {
				bboss_the_media();

				bboss_get_template_part( 'media/entry' );
			}

			if ( bboss_media_has_more_items() ) {
				?>
				<li class="load-more">
					<a class="button outline full" href="<?php bboss_media_load_more_link(); ?>"><?php esc_html_e( 'Load More', 'buddyboss' ); ?></a>
				</li>
				<?php
			}
		} else {
			bboss_get_template_part( 'media/no-media' );
		}

		$media_html_content = ob_get_clean();
	}

	$group_media_html_content = '';
	if ( bboss_is_group_media() ) {
		// Group media count caches are invalidated on delete via `bp_media_before_delete`.
		$media_group_count = bboss_media_get_total_group_media_count();

		add_filter( 'bp_ajax_querystring', 'bp_media_object_template_results_media_groups_scope', 20 );

		$group_media_args = bboss_ajax_querystring( 'media' );
		$group_media_args = bboss_parse_args( $group_media_args );
		unset( $group_media_args['per_page'] );
		$has_group_medias = bboss_has_media( $group_media_args );

		remove_filter( 'bp_ajax_querystring', 'bp_media_object_template_results_media_groups_scope', 20 );

		ob_start();
		if ( $has_group_medias ) {
			while ( bboss_media() ) {
				bboss_the_media();

				bboss_get_template_part( 'media/entry' );
			}

			if ( bboss_media_has_more_items() ) {
				?>
				<li class="load-more">
					<a class="button outline full" href="<?php bboss_media_load_more_link(); ?>"><?php esc_html_e( 'Load More', 'buddyboss' ); ?></a>
				</li>
				<?php
			}
		} else {
			bboss_get_template_part( 'media/no-media' );
		}

		$group_media_html_content = ob_get_clean();
	}

	// Get album counts after deletion if we were in an album.
	$album_counts = array(
		'album_total_count' => 0,
		'album_media_count' => 0,
		// @bbwt-com-start addons-media
		'album_video_count' => 0,
		// @bbwt-com-end addons-media
	);
	if ( ! empty( $album_id ) ) {
		$album_counts = bboss_media_get_album_counts( $album_id, $group_id );
	}

	// When deleting from a single album that is now empty, build the album-scoped
	// empty-state markup. The personal/group scope rebuild above only renders a
	// "no media" message when the whole scope is empty, so an album emptied while
	// the user/group still has media elsewhere would otherwise show no message.
	$album_empty_html = '';
	if ( ! empty( $album_id ) && 0 === (int) $album_counts['album_total_count'] && function_exists( 'bboss_nouveau_media_get_album_empty_state' ) ) {
		$album_empty_html = bboss_nouveau_media_get_album_empty_state();
	}

	wp_send_json_success(
		array(
			'media'                    => $media,
			'media_ids'                => ( isset( $response['media_activity_ids'] ) ) ? $response['media_activity_ids'] : '',
			'media_content'            => ( isset( $response['content'] ) ) ? $response['content'] : '',
			'delete_activity'          => $delete_box,
			'activity_content'         => $activity_content,
			'media_personal_count'     => $media_personal_count,
			'media_group_count'        => $media_group_count,
			'media_html_content'       => $media_html_content,
			'group_media_html_content' => $group_media_html_content,
			'album_total_count'        => (int) $album_counts['album_total_count'],
			'album_media_count'        => (int) $album_counts['album_media_count'],
			// @bbwt-com-start addons-media
			'album_video_count'        => (int) $album_counts['album_video_count'],
			// @bbwt-com-end addons-media
			'album_id'                 => (int) $album_id,
			'album_empty_html'         => $album_empty_html,
		)
	);

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_ajax_media_delete' ) && ! function_exists( 'bp_nouveau_ajax_media_delete' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_ajax_media_delete()}.
	 *
	 * @deprecated Use bboss_nouveau_ajax_media_delete() instead.
	 */
	function bp_nouveau_ajax_media_delete() {
		return bboss_nouveau_ajax_media_delete();
	}
}
// @bbwt-com-end compat-layer


/**
 * Move media to album
 *
 * @since BuddyBoss 1.0.0
 *
 * @return string HTML
 */
function bboss_nouveau_ajax_media_move_to_album() {
	$response = array(
		'feedback' => sprintf(
			'<div class="bp-feedback error bp-ajax-message"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'There was a problem performing this action. Please try again.', 'buddyboss' )
		),
	);

	// Bail if not a POST action.
	if ( ! bboss_is_post_request() ) {
		wp_send_json_error( $response );
	}

	// Use default nonce.
	$nonce = bboss_filter_input_string( INPUT_POST, '_wpnonce' );
	$check = 'bp_nouveau_media';

	// Nonce check!
	if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, $check ) ) {
		wp_send_json_error( $response );
	}

	$medias = filter_input( INPUT_POST, 'medias', FILTER_VALIDATE_INT, FILTER_REQUIRE_ARRAY );

	if ( empty( $medias ) ) {
		$response['feedback'] = sprintf(
			'<div class="bp-feedback error">%s</div>',
			esc_html__( 'Please upload media before saving.', 'buddyboss' )
		);

		wp_send_json_error( $response );
	}

	$album_id = filter_input( INPUT_POST, 'album_id', FILTER_VALIDATE_INT );

	if ( empty( $album_id ) ) {
		$response['feedback'] = sprintf(
			'<div class="bp-feedback error">%s</div>',
			esc_html__( 'Please provide album to move media.', 'buddyboss' )
		);

		wp_send_json_error( $response );
	}

	$group_id = filter_input( INPUT_POST, 'group_id', FILTER_VALIDATE_INT );

	// Get source album ID before moving (from first media item).
	$source_album_id = 0;
	if ( ! empty( $medias[0] ) ) {
		$first_media = new BBoss_Media( $medias[0] );
		if ( ! empty( $first_media->id ) ) {
			$source_album_id = $first_media->album_id;
		}
	}

	// Save media.
	$media_ids = array();
	foreach ( $medias as $media_id ) {

		$media = bboss_media_move_media_to_album( $media_id, $album_id, $group_id );

		if ( ! $media ) {
			$response['feedback'] = sprintf(
				'<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
				esc_html__( 'There was a problem when trying to move the media.', 'buddyboss' )
			);

			wp_send_json_error( $response );
		}

		$media_ids[] = $media_id;
	}

	$media = '';
	if ( ! empty( $media_ids ) ) {
		ob_start();
		if (
			bboss_has_media(
				array(
					'include'  => implode( ',', $media_ids ),
					'per_page' => 0,
				)
			)
		) {
			while ( bboss_media() ) {
				bboss_the_media();
				bboss_get_template_part( 'media/entry' );
			}
		}

		// @bbwt-com-start addons-media
		if (
			bboss_is_active( 'video' ) &&
			bp_has_video(
				array(
					'include'  => implode( ',', $media_ids ),
					'per_page' => 0,
				)
			)
		) {
			while ( bp_video() ) {
				bp_the_video();
				bboss_get_template_part( 'video/entry' );
			}
		}
		// @bbwt-com-end addons-media
		$media = ob_get_contents();
		ob_end_clean();
	}

	// Get album counts for source album (after move - items removed).
	$source_album_counts = array(
		'album_total_count' => 0,
		'album_media_count' => 0,
		// @bbwt-com-start addons-media
		'album_video_count' => 0,
		// @bbwt-com-end addons-media
	);
	if ( ! empty( $source_album_id ) ) {
		$source_album_counts = bboss_media_get_album_counts( $source_album_id, $group_id );
	}

	// Get album counts for destination album (after move - items added).
	$dest_album_counts = array(
		'album_total_count' => 0,
		'album_media_count' => 0,
		// @bbwt-com-start addons-media
		'album_video_count' => 0,
		// @bbwt-com-end addons-media
	);
	if ( ! empty( $album_id ) ) {
		$dest_album_counts = bboss_media_get_album_counts( $album_id, $group_id );
	}

	wp_send_json_success(
		array(
			'media'                      => $media,
			'source_album_id'            => (int) $source_album_id,
			'source_album_total_count'   => (int) $source_album_counts['album_total_count'],
			'source_album_media_count'   => (int) $source_album_counts['album_media_count'],
			// @bbwt-com-start addons-media
			'source_album_video_count'   => (int) $source_album_counts['album_video_count'],
			// @bbwt-com-end addons-media
			'dest_album_id'              => (int) $album_id,
			'dest_album_total_count'     => (int) $dest_album_counts['album_total_count'],
			'dest_album_media_count'     => (int) $dest_album_counts['album_media_count'],
			// @bbwt-com-start addons-media
			'dest_album_video_count'     => (int) $dest_album_counts['album_video_count'],
			// @bbwt-com-end addons-media
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_ajax_media_move_to_album' ) && ! function_exists( 'bp_nouveau_ajax_media_move_to_album' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_ajax_media_move_to_album()}.
	 *
	 * @deprecated Use bboss_nouveau_ajax_media_move_to_album() instead.
	 */
	function bp_nouveau_ajax_media_move_to_album() {
		return bboss_nouveau_ajax_media_move_to_album();
	}
}
// @bbwt-com-end compat-layer


/**
 * Save album
 *
 * @since BuddyBoss 1.0.0
 *
 * @return string HTML
 */
function bboss_nouveau_ajax_media_album_save() {
	$response = array(
		'feedback' => sprintf(
			'<div class="bp-feedback error bp-ajax-message"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'There was a problem performing this action. Please try again.', 'buddyboss' )
		),
	);

	// Bail if not a POST action.
	if ( ! bboss_is_post_request() ) {
		wp_send_json_error( $response );
	}

	// Use default nonce.
	$nonce = bboss_filter_input_string( INPUT_POST, '_wpnonce' );
	$check = 'bp_nouveau_media';

	// Nonce check!
	if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, $check ) ) {
		wp_send_json_error( $response );
	}

	$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';

	if ( empty( $title ) ) {
		$response['feedback'] = sprintf(
			'<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'Please enter title of album.', 'buddyboss' )
		);

		wp_send_json_error( $response );
	}

	// save media.
	$id       = filter_input( INPUT_POST, 'album_id', FILTER_VALIDATE_INT );
	$group_id = filter_input( INPUT_POST, 'group_id', FILTER_VALIDATE_INT );
	$privacy  = bboss_filter_input_string( INPUT_POST, 'privacy' );

	$id       = ! empty( $id ) ? $id : false;
	$group_id = ! empty( $group_id ) ? $group_id : false;
	$privacy  = ! empty( $privacy ) ? $privacy : 'public';

	$user_id = bboss_loggedin_user_id();
	if ( $id ) {
		if ( ! bboss_album_user_can_edit( $id ) ) {
			$response['feedback'] = sprintf(
				'<div class="bp-feedback error bp-ajax-message"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
				esc_html__( 'You don\'t have permission to edit this album.', 'buddyboss' )
			);
			wp_send_json_error( $response );
		}

		$album    = new BBoss_Media_Album( $id );
		$user_id  = $album->user_id;
		$group_id = ! empty( $album->group_id ) ? (int) $album->group_id : false; // An edit never moves the album to another group.
	}

	if (
		empty( $user_id ) ||
		( ! empty( $group_id ) && ! bboss_groups_can_user_manage_albums( $user_id, $group_id ) ) ||
		! empty( $user_id ) && bboss_is_my_profile() && ! bboss_user_can_create_media()
	) {
		wp_send_json_error( $response );
	}

	if ( ! array_key_exists( $privacy, bboss_media_get_visibility_levels() ) && ! empty( $id ) ) {
		$response['feedback'] = sprintf(
			'<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'Invalid privacy status.', 'buddyboss' )
		);
		wp_send_json_error( $response );
	}

	$album_id = bboss_album_add(
		array(
			'id'       => $id,
			'title'    => $title,
			'privacy'  => $privacy,
			'group_id' => $group_id,
			'user_id'  => $user_id,
		)
	);

	if ( ! $album_id ) {
		$response['feedback'] = sprintf(
			'<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'There was a problem when trying to create the album.', 'buddyboss' )
		);
		wp_send_json_error( $response );
	}

	$medias = filter_input( INPUT_POST, 'medias', FILTER_CALLBACK, array( 'options' => 'sanitize_text_field' ) );
	$medias = is_array( $medias ) ? $medias : array();

	if ( ! empty( $medias ) ) {
		// Save every photo into this album and its group; never trust the per-item values from the request.
		foreach ( $medias as $key => $media ) {
			if ( ! is_array( $media ) ) {
				unset( $medias[ $key ] );
				continue;
			}

			$medias[ $key ]['album_id']   = $album_id;
			$medias[ $key ]['group_id']   = (int) $group_id;
			$medias[ $key ]['message_id'] = 0;
		}

		// save all media uploaded.
		bboss_media_add_handler( $medias, $privacy );
	}

	if ( ! empty( $group_id ) && bboss_is_active( 'groups' ) ) {
		$group_link   = bboss_get_group_permalink( bboss_groups_get_group( $group_id ) );
		$redirect_url = trailingslashit( $group_link . '/albums/' . $album_id );
	} else {
		$redirect_url = trailingslashit( bboss_loggedin_user_domain() . bboss_get_media_slug() . '/albums/' . $album_id );
	}

	$album = new BBoss_Media_Album( $album_id );

	if ( $group_id > 0 ) {
		$ul = bboss_media_user_media_album_tree_view_li_html( $album->user_id, $group_id );
	} else {
		$ul = bboss_media_user_media_album_tree_view_li_html( bboss_loggedin_user_id() );
	}

	wp_send_json_success(
		array(
			'redirect_url' => $redirect_url,
			'tree_view'    => $ul,
			'album_id'     => $album_id,
			'album_count'  => (int) bboss_media_get_total_group_album_count(),
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_ajax_media_album_save' ) && ! function_exists( 'bp_nouveau_ajax_media_album_save' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_ajax_media_album_save()}.
	 *
	 * @deprecated Use bboss_nouveau_ajax_media_album_save() instead.
	 */
	function bp_nouveau_ajax_media_album_save() {
		return bboss_nouveau_ajax_media_album_save();
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete album
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_nouveau_ajax_media_album_delete() {
	$response = array(
		'feedback' => sprintf(
			'<div class="bp-feedback error bp-ajax-message"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'There was a problem performing this action. Please try again.', 'buddyboss' )
		),
	);

	// Bail if not a POST action.
	if ( ! bboss_is_post_request() ) {
		wp_send_json_error( $response );
	}

	// Use default nonce.
	$nonce = bboss_filter_input_string( INPUT_POST, '_wpnonce' );
	$check = 'bp_nouveau_media';

	// Nonce check!
	if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, $check ) ) {
		wp_send_json_error( $response );
	}

	$album_id = filter_input( INPUT_POST, 'album_id', FILTER_VALIDATE_INT );
	$group_id = filter_input( INPUT_POST, 'group_id', FILTER_VALIDATE_INT );

	if ( empty( $album_id ) ) {
		$response['feedback'] = sprintf(
			'<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'Please provide ID of album to delete.', 'buddyboss' )
		);

		wp_send_json_error( $response );
	}

	if ( ! bboss_album_user_can_delete( $album_id ) ) {
		$response['feedback'] = sprintf(
			'<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'You do not have permission to delete this album.', 'buddyboss' )
		);

		wp_send_json_error( $response );
	}

	// delete album.
	$album_id = bboss_album_delete( array( 'id' => $album_id ) );

	if ( ! $album_id ) {
		wp_send_json_error( $response );
	}

	if ( ! empty( $group_id ) && bboss_is_active( 'groups' ) ) {
		$group_link   = bboss_get_group_permalink( bboss_groups_get_group( $group_id ) );
		$redirect_url = trailingslashit( $group_link . '/albums/' );
	} else {
		$redirect_url = trailingslashit( bboss_displayed_user_domain() . bboss_get_media_slug() . '/albums/' );
	}

	wp_send_json_success(
		array(
			'redirect_url' => $redirect_url,
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_ajax_media_album_delete' ) && ! function_exists( 'bp_nouveau_ajax_media_album_delete' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_ajax_media_album_delete()}.
	 *
	 * @deprecated Use bboss_nouveau_ajax_media_album_delete() instead.
	 */
	function bp_nouveau_ajax_media_album_delete() {
		return bboss_nouveau_ajax_media_album_delete();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get activity for the media
 *
 * @since BuddyBoss 1.0.0
 *
 * @return string HTML
 */
function bboss_nouveau_ajax_media_get_activity() {
	$response = array(
		'feedback' => sprintf(
			'<div class="bp-feedback bp-messages error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'There was a problem displaying the content. Please try again.', 'buddyboss' )
		),
	);

	// Use default nonce.
	$nonce = bboss_filter_input_string( INPUT_POST, 'nonce' );
	$check = 'bp_nouveau_media';

	// Nonce check!
	if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, $check ) ) {
		wp_send_json_error( $response );
	}

	$post_id  = filter_input( INPUT_POST, 'id', FILTER_VALIDATE_INT );
	$group_id = filter_input( INPUT_POST, 'group_id', FILTER_VALIDATE_INT );

	// The activity is rendered without privacy filters below, so check the viewer first.
	if ( empty( $post_id ) || ! bboss_activity_user_can_view( $post_id ) ) {
		wp_send_json_error( $response );
	}

	// check activity is media or not.
	$media_activity = bboss_activity_get_meta( $post_id, 'bp_media_activity', true );

	remove_action( 'bp_activity_entry_content', 'bp_media_activity_entry' );
	add_action( 'bp_before_activity_activity_content', 'bp_nouveau_activity_description' );
	add_filter( 'bp_get_activity_content_body', 'bp_nouveau_clear_activity_content_body', 99, 2 );

	if ( ! empty( $media_activity ) ) {
		$args = array(
			'include'     => $post_id,
			'show_hidden' => true,
			'scope'       => 'media',
			'privacy'     => false,
		);
	} else {
		if ( $group_id > 0 && bboss_is_active( 'groups' ) ) {
			$args = array(
				'include'     => $post_id,
				'object'      => bboss()->groups->id,
				'primary_id'  => $group_id,
				'privacy'     => false,
				'scope'       => false,
				'show_hidden' => (bool) ( bboss_groups_is_user_member( bboss_loggedin_user_id(), $group_id ) || bboss_current_user_can( 'bp_moderate' ) ),
			);
		} else {
			$args = array(
				'include' => $post_id,
				'privacy' => false,
				'scope'   => false,
			);
		}
	}

	ob_start();
	if ( bboss_has_activities( $args ) ) {
		while ( bboss_activities() ) {
			bboss_the_activity();
			bboss_get_template_part( 'activity/entry' );
		}
	}
	$activity = ob_get_contents();
	ob_end_clean();

	remove_filter( 'bp_get_activity_content_body', 'bp_nouveau_clear_activity_content_body', 99, 2 );
	remove_action( 'bp_before_activity_activity_content', 'bp_nouveau_activity_description' );
	add_action( 'bp_activity_entry_content', 'bp_media_activity_entry' );

	wp_send_json_success(
		array(
			'activity' => $activity,
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_ajax_media_get_activity' ) && ! function_exists( 'bp_nouveau_ajax_media_get_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_ajax_media_get_activity()}.
	 *
	 * @deprecated Use bboss_nouveau_ajax_media_get_activity() instead.
	 */
	function bp_nouveau_ajax_media_get_activity() {
		return bboss_nouveau_ajax_media_get_activity();
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete attachment with its files
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_nouveau_ajax_media_delete_attachment() {
	$response = array(
		'feedback' => sprintf(
			'<div class="bp-feedback bp-messages error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'There was a problem deleting the content. Please try again.', 'buddyboss' )
		),
	);

	if ( ! is_user_logged_in() ) {
		wp_send_json_error( $response );
	}

	// Use default nonce.
	$nonce = bboss_filter_input_string( INPUT_POST, '_wpnonce' );
	$check = 'bp_nouveau_media';

	// Nonce check!
	if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, $check ) ) {
		wp_send_json_error( $response );
	}

	$id = filter_input( INPUT_POST, 'id', FILTER_VALIDATE_INT );

	if ( empty( $id ) ) {
		$response['feedback'] = sprintf(
			'<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'Please provide attachment id to delete.', 'buddyboss' )
		);

		wp_send_json_error( $response );
	}

	// Check if attachment exists.
	$attachment = get_post( $id );
	if ( empty( $attachment ) ) {
		$response['feedback'] = sprintf(
			'<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'Please provide valid attachment id to delete.', 'buddyboss' )
		);

		wp_send_json_error( $response );
	}

	// Check if user has permission to delete this attachment.
	if ( ! ( bboss_current_user_can( 'bp_moderate' ) || (int) $attachment->post_author === bboss_loggedin_user_id() ) ) {
		$response['feedback'] = sprintf(
			'<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'You do not have permission to delete this attachment.', 'buddyboss' )
		);

		wp_send_json_error( $response );
	}

	// delete attachment with its meta.
	$deleted = wp_delete_attachment( $id, true );

	if ( ! $deleted ) {
		wp_send_json_error( $response );
	}

	wp_send_json_success();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_ajax_media_delete_attachment' ) && ! function_exists( 'bp_nouveau_ajax_media_delete_attachment' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_ajax_media_delete_attachment()}.
	 *
	 * @deprecated Use bboss_nouveau_ajax_media_delete_attachment() instead.
	 */
	function bp_nouveau_ajax_media_delete_attachment() {
		return bboss_nouveau_ajax_media_delete_attachment();
	}
}
// @bbwt-com-end compat-layer


/**
 * Update media privacy
 *
 * @since BuddyBoss 1.2.0
 */
function bboss_nouveau_ajax_media_update_privacy() {
	$response = array(
		'feedback' => sprintf(
			'<div class="bp-feedback bp-messages error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'There was a problem displaying the content. Please try again.', 'buddyboss' )
		),
	);

	// Use default nonce.
	$nonce = bboss_filter_input_string( INPUT_POST, '_wpnonce' );
	$check = 'bp_nouveau_media';

	// Nonce check!
	if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, $check ) ) {
		wp_send_json_error( $response );
	}

	$media_id = filter_input( INPUT_POST, 'id', FILTER_VALIDATE_INT );

	if ( empty( $media_id ) ) {
		$response['feedback'] = sprintf(
			'<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'Please provide media id to update.', 'buddyboss' )
		);

		wp_send_json_error( $response );
	}

	$privacy = bboss_filter_input_string( INPUT_POST, 'privacy' );

	if ( empty( $privacy ) ) {
		$response['feedback'] = sprintf(
			'<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'Please provide privacy to update.', 'buddyboss' )
		);

		wp_send_json_error( $response );
	}

	if ( ! in_array( $privacy, array_keys( bboss_media_get_visibility_levels() ) ) ) {
		$response['feedback'] = sprintf(
			'<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'Privacy option is not valid.', 'buddyboss' )
		);

		wp_send_json_error( $response );
	}

    if ( ! bboss_media_user_can_edit( $media_id ) ) {
	    $response['feedback'] = sprintf(
		    '<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
		    esc_html__( 'You don\'t have a permission to update privacy.', 'buddyboss' )
	    );

	    wp_send_json_error( $response );
    }

	$media          = new BBoss_Media( $media_id );
	$media->privacy = $privacy;
	$media->save();

	if ( bboss_is_active( 'activity' ) && ! empty( $media->id ) ) {
		$attachment_id = $media->attachment_id;
		$activity_id   = get_post_meta( $attachment_id, 'bp_media_parent_activity_id', true );
		if ( ! empty( $activity_id ) ) {
			$activity = new BBoss_Activity_Activity( $activity_id );
			if ( ! empty( $activity->id ) ) {
				$activity->privacy        = $privacy;
				$activity->title_required = false;
				$activity->save();
			}
		}
	}

	wp_send_json_success();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_ajax_media_update_privacy' ) && ! function_exists( 'bp_nouveau_ajax_media_update_privacy' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_ajax_media_update_privacy()}.
	 *
	 * @deprecated Use bboss_nouveau_ajax_media_update_privacy() instead.
	 */
	function bp_nouveau_ajax_media_update_privacy() {
		return bboss_nouveau_ajax_media_update_privacy();
	}
}
// @bbwt-com-end compat-layer


/**
 * Update media activity description.
 *
 * @since BuddyBoss 1.3.5
 * @since BuddyBoss 3.6.2 Requires edit permission on the item that owns the attachment.
 */
function bboss_nouveau_ajax_media_description_save() {
	$response = array(
		'feedback' => sprintf(
			'<div class="bp-feedback bp-messages error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'There was a problem. Please try again.', 'buddyboss' )
		),
	);

	$nonce = bboss_filter_input_string( INPUT_POST, '_wpnonce' );

	// Nonce check!
	if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'bp_nouveau_media' ) ) {
		wp_send_json_error( $response );
	}

	// Only logged-in owners can edit a description; the logged-out nonce is shared.
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( $response );
	}

	$attachment_id = filter_input( INPUT_POST, 'attachment_id', FILTER_VALIDATE_INT );
	$description   = isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '';

	// check description empty.
	if ( empty( $description ) ) {
		$response['feedback'] = sprintf(
			'<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'There was an error in updating a description. Please try again.', 'buddyboss' )
		);

		wp_send_json_error( $response );
	}

	$attachment = get_post( $attachment_id );

	if ( empty( $attachment ) || 'attachment' !== $attachment->post_type ) {
		$response['feedback'] = sprintf(
			'<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'There was an error in updating a description. Please try again.', 'buddyboss' )
		);

		wp_send_json_error( $response );
	}

	// Check permissions before any updates.
	$media_id    = get_post_meta( $attachment_id, 'bp_media_id', true );
	// @bbwt-com-start addons-media
	$video_id    = get_post_meta( $attachment_id, 'bp_video_id', true );
	$document_id = get_post_meta( $attachment_id, 'bp_document_id', true );
	// @bbwt-com-end addons-media

	// Items created before the attachment meta existed: resolve the owning item from its table.
	if (
		empty( $media_id )
		// @bbwt-com-start addons-media
		&& empty( $video_id )
		// @bbwt-com-end addons-media
		// @bbwt-com-start addons-media
		&& empty( $document_id )
		// @bbwt-com-end addons-media
	) {
		global $wpdb;
		$bp = bboss();

		if ( ! empty( $bp->media->table_name ) ) {
			$owner_row = $wpdb->get_row( $wpdb->prepare( "SELECT id, type FROM {$bp->media->table_name} WHERE attachment_id = %d LIMIT 1", $attachment_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( ! empty( $owner_row->id ) ) {
				// @bbwt-com-start addons-media
				if ( 'video' === $owner_row->type ) {
					$video_id = (int) $owner_row->id;
				} else {
					// @bbwt-com-end addons-media
					$media_id = (int) $owner_row->id;
					// @bbwt-com-start addons-media
				}
				// @bbwt-com-end addons-media
			}
		}

		// @bbwt-com-start addons-media
		if ( empty( $media_id ) && empty( $video_id ) && bboss_is_active( 'document' ) && ! empty( $bp->document->table_name ) ) {
			$document_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$bp->document->table_name} WHERE attachment_id = %d LIMIT 1", $attachment_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		// @bbwt-com-end addons-media
	}

	// Deny by default: the attachment must belong to an existing media, video or document
	// item the user can edit. Video and document items are only editable while their
	// component (provided by BuddyBoss Add-ons) is active and loaded.
	$can_edit           = false;
	$permission_message = esc_html__( 'You do not have permission to update this media\'s description.', 'buddyboss' );

	if ( ! empty( $media_id ) ) {
		$media    = new BBoss_Media( $media_id );
		$can_edit = ! empty( $media->id ) && (int) $media->attachment_id === (int) $attachment_id && bboss_media_user_can_edit( $media );
		// @bbwt-com-start addons-media
	} elseif ( ! empty( $video_id ) && bboss_is_active( 'video' ) && class_exists( 'BP_Video' ) && function_exists( 'bp_video_user_can_edit' ) ) {
		$video              = new BP_Video( $video_id );
		$can_edit           = ! empty( $video->id ) && (int) $video->attachment_id === (int) $attachment_id && bp_video_user_can_edit( $video );
		$permission_message = esc_html__( 'You do not have permission to update this video\'s description.', 'buddyboss' );
		// @bbwt-com-end addons-media
		// @bbwt-com-start addons-media
	} elseif ( ! empty( $document_id ) && bboss_is_active( 'document' ) && class_exists( 'BP_Document' ) && function_exists( 'bp_document_user_can_edit' ) ) {
		$document           = new BP_Document( $document_id );
		$can_edit           = ! empty( $document->id ) && (int) $document->attachment_id === (int) $attachment_id && bp_document_user_can_edit( $document );
		$permission_message = esc_html__( 'You do not have permission to update this document\'s description.', 'buddyboss' );
		// @bbwt-com-end addons-media
	}

	if ( ! $can_edit ) {
		$response['feedback'] = sprintf(
			'<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			$permission_message
		);

		wp_send_json_error( $response );
	}

	// Added backward compatibility.
	$media_post['ID']           = $attachment_id;
	$media_post['post_content'] = $description;
	wp_update_post( $media_post );

	if ( ! empty( $media_id ) && ! empty( $media->id ) ) {
		$media->description = $description;
		$media->save();

		$response['description'] = $description;
		wp_send_json_success( $response );
	}

	// @bbwt-com-start addons-media
	if ( ! empty( $video_id ) && ! empty( $video->id ) ) {
		$video->description = $description;
		$video->save();

		$response['description'] = $description;
		wp_send_json_success( $response );
	}

	if ( ! empty( $document_id ) && ! empty( $document->id ) ) {
		$document->description = $description;
		$document->save();

		$response['description'] = $description;
		wp_send_json_success( $response );
	}
	// @bbwt-com-end addons-media

	wp_send_json_error( $response );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_ajax_media_description_save' ) && ! function_exists( 'bp_nouveau_ajax_media_description_save' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_ajax_media_description_save()}.
	 *
	 * @deprecated Use bboss_nouveau_ajax_media_description_save() instead.
	 */
	function bp_nouveau_ajax_media_description_save() {
		return bboss_nouveau_ajax_media_description_save();
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bp_nouveau_object_template_result', 'bp_nouveau_object_template_results_media_tabs', 10, 2 );
/**
 * Object template results media tabs.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_nouveau_object_template_results_media_tabs( $results, $object ) {
	if ( 'media' !== $object ) {
		return $results;
	}

	$results['scopes'] = array();

	add_filter( 'bp_ajax_querystring', 'bp_media_object_results_media_all_scope', 20 );
	bboss_has_media( bboss_ajax_querystring( 'media' ) );
	$results['scopes']['all'] = bboss_core_number_format( $GLOBALS['media_template']->total_media_count );
	remove_filter( 'bp_ajax_querystring', 'bp_media_object_results_media_all_scope', 20 );

	add_filter( 'bp_ajax_querystring', 'bp_media_object_template_results_media_personal_scope', 20 );
	bboss_has_media( bboss_ajax_querystring( 'media' ) );
	$results['scopes']['personal'] = bboss_core_number_format( $GLOBALS['media_template']->total_media_count );
	remove_filter( 'bp_ajax_querystring', 'bp_media_object_template_results_media_personal_scope', 20 );

	add_filter( 'bp_ajax_querystring', 'bp_media_object_template_results_media_groups_scope', 20 );
	bboss_has_media( bboss_ajax_querystring( 'groups' ) );
	$results['scopes']['groups'] = bboss_core_number_format( $GLOBALS['media_template']->total_media_count );
	remove_filter( 'bp_ajax_querystring', 'bp_media_object_template_results_media_groups_scope', 20 );

	return $results;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_object_template_results_media_tabs' ) && ! function_exists( 'bp_nouveau_object_template_results_media_tabs' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_object_template_results_media_tabs()}.
	 *
	 * @deprecated Use bboss_nouveau_object_template_results_media_tabs() instead.
	 */
	function bp_nouveau_object_template_results_media_tabs( $results, $object ) {
		return bboss_nouveau_object_template_results_media_tabs( $results, $object );
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bp_ajax_querystring', 'bp_nouveau_object_template_results_albums_existing_media_query', 20 );

/**
 * Change the querystring based on caller of the albums media query
 *
 * @param $querystring
 *
 * @return string
 */
function bboss_nouveau_object_template_results_albums_existing_media_query( $querystring ) {
	$querystring = bboss_parse_args( $querystring );

	$caller = bboss_filter_input_string( INPUT_POST, 'caller' );

	if ( ! empty( $caller ) && 'bp-existing-media' === $caller ) {
		$querystring['album_id'] = 'existing-media';
	}

	return http_build_query( $querystring );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_object_template_results_albums_existing_media_query' ) && ! function_exists( 'bp_nouveau_object_template_results_albums_existing_media_query' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_object_template_results_albums_existing_media_query()}.
	 *
	 * @deprecated Use bboss_nouveau_object_template_results_albums_existing_media_query() instead.
	 */
	function bp_nouveau_object_template_results_albums_existing_media_query( $querystring ) {
		return bboss_nouveau_object_template_results_albums_existing_media_query( $querystring );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get description for the media.
 *
 * @since BuddyBoss 1.4.4
 */
function bboss_nouveau_ajax_media_get_media_description() {

	$media_description = '';

	$response = array(
		'feedback' => sprintf(
			'<div class="bp-feedback bp-messages error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'There was a problem displaying the content. Please try again.', 'buddyboss' )
		),
	);

	// Nonce check!
	$nonce = bboss_filter_input_string( INPUT_POST, 'nonce' );
	if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'bp_nouveau_media' ) ) {
		wp_send_json_error( $response );
	}

	$media_id      = filter_input( INPUT_POST, 'id', FILTER_VALIDATE_INT );
	$attachment_id = filter_input( INPUT_POST, 'attachment_id', FILTER_VALIDATE_INT );

	if ( empty( $media_id ) || empty( $attachment_id ) ) {
		wp_send_json_error( $response );
	}

	if ( empty( $attachment_id ) ) {
		wp_send_json_error( $response );
	}

	$media = new BBoss_Media( $media_id );

	// The activity is rendered without privacy filters below, so the viewer must be able to see this photo.
	$media_access = bboss_media_user_can_access( $media_id, 'photo', $attachment_id );
	if ( empty( $media->id ) || empty( $media_access['can_view'] ) ) {
		wp_send_json_error( $response );
	}

	if ( bboss_is_active( 'activity' ) && ! empty( $media->activity_id ) ) {
		if ( ! bboss_activity_user_can_view( $media->activity_id ) ) {
			wp_send_json_error( $response );
		}

		remove_action( 'bp_activity_entry_content', 'bp_media_activity_entry' );
		add_action( 'bp_before_activity_activity_content', 'bp_nouveau_activity_description' );
		add_filter( 'bp_get_activity_content_body', 'bp_nouveau_clear_activity_content_body', 99, 2 );

		$remove_comment_btn = false;

		$activity = new BBoss_Activity_Activity( $media->activity_id );
		if ( ! empty( $activity->id ) ) {
			$get_activity = new BBoss_Activity_Activity( $activity->secondary_item_id );
			if (
				! empty( $get_activity->id ) &&
				(
					( in_array( $activity->type, array( 'activity_update', 'activity_comment' ), true ) && ! empty( $get_activity->secondary_item_id ) && ! empty( $get_activity->item_id ) )
					|| in_array( $activity->privacy, array( 'public' ), true ) && empty( $get_activity->secondary_item_id ) && empty( $get_activity->item_id )
				)
			) {
				$remove_comment_btn = true;
			}
		}

		if ( true === $remove_comment_btn ) {
			add_filter( 'bp_nouveau_get_activity_comment_buttons', 'bb_nouveau_get_activity_entry_buttons_callback', 99, 2 );
			add_filter( 'bp_nouveau_get_activity_entry_buttons', 'bb_nouveau_get_activity_entry_buttons_callback', 99, 2 );
			add_filter( 'bb_nouveau_get_activity_entry_bubble_buttons', 'bb_nouveau_get_activity_entry_buttons_callback', 99, 2 );
			add_filter( 'bp_nouveau_get_activity_comment_buttons_activity_state', 'bb_nouveau_get_activity_entry_buttons_callback', 99, 2 );
		}

		$args = array(
			'include'     => $media->activity_id,
			'privacy'     => false,
			'scope'       => false,
			'show_hidden' => true,
		);

		ob_start();
		if ( bboss_has_activities( $args ) ) {
			while ( bboss_activities() ) {
				bboss_the_activity();
				bboss_get_template_part( 'activity/entry' );
			}
		}
		$media_description = ob_get_contents();
		ob_end_clean();

		if ( true === $remove_comment_btn ) {
			remove_filter( 'bp_nouveau_get_activity_comment_buttons', 'bb_nouveau_get_activity_entry_buttons_callback', 99, 2 );
			remove_filter( 'bp_nouveau_get_activity_entry_buttons', 'bb_nouveau_get_activity_entry_buttons_callback', 99, 2 );
			remove_filter( 'bb_nouveau_get_activity_entry_bubble_buttons', 'bb_nouveau_get_activity_entry_buttons_callback', 99, 2 );
			remove_filter( 'bp_nouveau_get_activity_comment_buttons_activity_state', 'bb_nouveau_get_activity_entry_buttons_callback', 99, 2 );
		}

		remove_filter( 'bp_get_activity_content_body', 'bp_nouveau_clear_activity_content_body', 99, 2 );
		remove_action( 'bp_before_activity_activity_content', 'bp_nouveau_activity_description' );
		add_action( 'bp_activity_entry_content', 'bp_media_activity_entry' );
	}

	if ( empty( trim( $media_description ) ) ) {
		$media_privacy    = bboss_media_user_can_access( $media_id, 'photo' );
		$can_download_btn = true === (bool) $media_privacy['can_download'];
		$can_edit_btn     = true === (bool) $media_privacy['can_edit'];
		$can_view         = true === (bool) $media_privacy['can_view'];
		$user_domain      = bboss_core_get_user_domain( $media->user_id );
		$display_name     = bboss_core_get_user_displayname( $media->user_id );
		$time_since       = bboss_core_time_since( $media->date_created );
		$avatar           = bboss_core_fetch_avatar(
			array(
				'item_id' => $media->user_id,
				'object'  => 'user',
				'type'    => 'full',
			)
		);

		ob_start();
		if ( $can_view ) {
			?>
			<li class="activity activity_update activity-item mini ">
				<?php
				if ( $can_download_btn && ! empty( $media_id ) && ! empty( $attachment_id ) ) {
					$download_url = bboss_media_download_link( $attachment_id, $media_id );
					if ( $download_url ) {
						?>
						<div class="bb-activity-more-options-wrap action">
								<span class="bb-activity-more-options-action" data-balloon-pos="up" data-balloon="<?php echo esc_html__( 'More Options', 'buddyboss' ); ?>">
									<i class="bb-icon-f bb-icon-ellipsis-h"></i>
								</span>
							<div class="bb-activity-more-options bb_more_dropdown">
								<?php bboss_get_template_part( 'common/more-options-view' ); ?>
								<div class="generic-button">
									<a id="activity-media-download-<?php echo esc_attr( $attachment_id ); ?>" href="<?php echo esc_url( $download_url ); ?>" class="button item-button bp-secondary-action activity-media-download download-activity">
										<span class="bp-screen-reader-text"><?php echo esc_html__( 'Download', 'buddyboss' ); ?></span>
										<span class="download-label"><?php echo esc_html__( 'Download', 'buddyboss' ); ?></span>
									</a>
								</div>
							</div>
						</div>
						<?php
					}
				}
				?>
				<div class="bp-activity-head">
					<div class="activity-avatar item-avatar">
						<a href="<?php echo esc_url( $user_domain ); ?>"><?php echo wp_kses_post( $avatar ); ?></a>
					</div>

					<div class="activity-header">
						<p><a href="<?php echo esc_url( $user_domain ); ?>"><?php echo esc_html( $display_name ); ?></a> <?php esc_html_e( 'uploaded an image', 'buddyboss' ); ?><a href="<?php echo esc_url( $user_domain ); ?>" class="view activity-time-since"></p>
						<p class="activity-date"><a href="<?php echo esc_url( $user_domain ); ?>"><?php echo esc_html( $time_since ); ?></a></p>
					</div>
				</div>
				<div class="activity-media-description">
					<div class="bp-media-activity-description"><?php echo esc_html( $media->description ); ?></div>
					<?php
					if ( $can_edit_btn ) {
						?>
						<a class="bp-add-media-activity-description <?php echo ( ! empty( $media->description ) ? esc_attr( 'show-edit' ) : esc_attr( 'show-add' ) ); ?>" href="#">
							<span class="bb-icon-l bb-icon-edit"></span>
							<span class="add"><?php esc_html_e( 'Add a description', 'buddyboss' ); ?></span>
							<span class="edit"><?php esc_html_e( 'Edit', 'buddyboss' ); ?></span>
						</a>

						<div class="bp-edit-media-activity-description" style="display: none;">
							<div class="innerWrap">
								<textarea id="add-activity-description" title="<?php esc_html_e( 'Add a description', 'buddyboss' ); ?>" class="textInput" name="caption_text" placeholder="<?php esc_html_e( 'Add a description', 'buddyboss' ); ?>" role="textbox"><?php echo esc_textarea( $media->description ); ?></textarea>
							</div>
							<div class="in-profile description-new-submit">
								<input type="hidden" id="bp-attachment-id" value="<?php echo esc_attr( $attachment_id ); ?>">
								<input type="submit" id="bp-activity-description-new-submit" class="button small" name="description-new-submit" value="<?php esc_html_e( 'Done Editing', 'buddyboss' ); ?>">
								<input type="reset" id="bp-activity-description-new-reset" class="text-button small" value="<?php esc_html_e( 'Cancel', 'buddyboss' ); ?>">
							</div>
						</div>
						<?php
					}
					?>
				</div>
			</li>
			<?php
			$media_description = ob_get_contents();
			ob_end_clean();

			/**
			 * Filter the media description HTML.
			 *
			 * @since BuddyBoss 2.9.00
			 *
			 * @param string $media_description The media description HTML.
			 * @param object $media             Media object.
			 * @param int    $media_id          Media ID.
			 * @param int    $attachment_id     Attachment ID.
			 * @param bool   $can_edit_btn      Whether the user can edit.
			 * @param bool   $can_download_btn  Whether the user can download.
			 *
			 * @return string The modified document description HTML.
			 */
			$media_description = apply_filters(
				'bp_nouveau_get_media_description_html',
				$media_description,
				$media,
				$media_id,
				$attachment_id,
				$can_edit_btn,
				$can_download_btn
			);
		}
	}

	/**
	 * Filter the media description response data.
	 *
	 * @since BuddyBoss 2.9.00
	 *
	 * @param array $response_data The response data to be sent.
	 */
	$response_data = apply_filters(
		'bp_nouveau_media_description_response_data',
		array(
			'description' => $media_description,
			'type'        => 'media',
			'activity_id' => isset( $media->activity_id ) ? $media->activity_id : 0,
		)
	);

	wp_send_json_success( $response_data );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_ajax_media_get_media_description' ) && ! function_exists( 'bp_nouveau_ajax_media_get_media_description' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_ajax_media_get_media_description()}.
	 *
	 * @deprecated Use bboss_nouveau_ajax_media_get_media_description() instead.
	 */
	function bp_nouveau_ajax_media_get_media_description() {
		return bboss_nouveau_ajax_media_get_media_description();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the album view.
 *
 * @since BuddyBoss 1.5.6
 */
function bboss_nouveau_ajax_media_get_album_view() {

	if ( ! is_user_logged_in() ) {
		wp_send_json_error();
	}

	$type = bboss_filter_input_string( INPUT_POST, 'type' );
	$id   = absint( bboss_filter_input_string( INPUT_POST, 'id' ) );

	/*
	 * The list is the "move to" picker: a member picks among their own albums, or
	 * the albums of a group they belong to. The Add-ons video and document scripts
	 * send this request without a nonce, so access is decided here instead.
	 */
	if ( 'profile' === $type ) {
		if ( bboss_loggedin_user_id() !== $id && ! bboss_current_user_can( 'bp_moderate' ) ) {
			$id = bboss_loggedin_user_id();
		}
		$ul = bboss_media_user_media_album_tree_view_li_html( $id, 0 );
	} elseif ( $id && bboss_is_active( 'groups' ) && ( bboss_groups_is_user_member( bboss_loggedin_user_id(), $id ) || bboss_current_user_can( 'bp_moderate' ) ) ) {
		$ul = bboss_media_user_media_album_tree_view_li_html( bboss_loggedin_user_id(), $id );
	} else {
		$ul = '';
	}

	$first_text   = '';
	$create_album = false;
	if ( 'profile' === $type ) {
		$first_text   = esc_html__( ' Medias', 'buddyboss' );
		$create_album = is_user_logged_in() && bboss_is_profile_media_support_enabled() && bboss_user_can_create_media();

	} else {
		if ( bboss_is_active( 'groups' ) ) {
			$group        = bboss_groups_get_group( (int) $id );
			$first_text   = bboss_get_group_name( $group );
			$create_album = bboss_groups_can_user_manage_albums( bboss_loggedin_user_id(), (int) $id );
		}
	}

	wp_send_json_success(
		array(
			'message'         => 'success',
			'html'            => $ul,
			'first_span_text' => stripslashes( $first_text ),
			'create_album'    => $create_album,
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_ajax_media_get_album_view' ) && ! function_exists( 'bp_nouveau_ajax_media_get_album_view' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_ajax_media_get_album_view()}.
	 *
	 * @deprecated Use bboss_nouveau_ajax_media_get_album_view() instead.
	 */
	function bp_nouveau_ajax_media_get_album_view() {
		return bboss_nouveau_ajax_media_get_album_view();
	}
}
// @bbwt-com-end compat-layer


/**
 * Ajax media move.
 *
 * @since BuddyBoss 1.5.6
 */
function bboss_nouveau_ajax_media_move() {

	$response = array(
		'feedback' => esc_html__( 'There was a problem performing this action. Please try again.', 'buddyboss' ),
	);

	// Bail if not a POST action.
	if ( ! bboss_is_post_request() ) {
		wp_send_json_error( $response );
	}

	if ( empty( $_POST['_wpnonce'] ) ) {
		wp_send_json_error( $response );
	}

	// Use default nonce.
	$nonce = bboss_filter_input_string( INPUT_POST, '_wpnonce' );
	$check = 'bp_nouveau_media';

	// Nonce check!
	if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, $check ) ) {
		wp_send_json_error( $response );
	}

	// Move media.
	$album_id    = filter_input( INPUT_POST, 'album_id', FILTER_VALIDATE_INT );
	$media_id    = filter_input( INPUT_POST, 'media_id', FILTER_VALIDATE_INT );
	$group_id    = filter_input( INPUT_POST, 'group_id', FILTER_VALIDATE_INT );
	$activity_id = filter_input( INPUT_POST, 'activity_id', FILTER_VALIDATE_INT );

	if ( 0 === $media_id ) {
		wp_send_json_error( $response );
	}

	// Get source album ID before moving.
	$source_album_id = 0;
	$media_object    = new BBoss_Media( $media_id );
	if ( ! empty( $media_object->id ) ) {
		$source_album_id = $media_object->album_id;
	}

	if ( (int) $media_id > 0 ) {
		$has_access = bboss_media_user_can_edit( $media_id );
		if ( ! $has_access ) {
			$response['feedback'] = esc_html__( 'You don\'t have permission to move this media.', 'buddyboss' );
			wp_send_json_error( $response );
		}
	}

	if ( (int) $album_id > 0 ) {
		$has_access = bboss_album_user_can_edit( $album_id );
		if ( ! $has_access ) {
			$response['feedback'] = esc_html__( 'You don\'t have permission to move this media.', 'buddyboss' );
			wp_send_json_error( $response );
		}
	}

	$media    = bboss_media_move_media_to_album( $media_id, $album_id, $group_id );

	$response = bboss_media_get_activity_media( $activity_id );

	if ( $media > 0 ) {
		// Get album counts for source album (after move - items removed).
		$source_album_counts = array(
			'album_total_count' => 0,
			'album_media_count' => 0,
			// @bbwt-com-start addons-media
			'album_video_count' => 0,
			// @bbwt-com-end addons-media
		);
		if ( ! empty( $source_album_id ) ) {
			$source_album_counts = bboss_media_get_album_counts( $source_album_id, $group_id );
		}

		// Get album counts for destination album (after move - items added).
		$dest_album_counts = array(
			'album_total_count' => 0,
			'album_media_count' => 0,
			// @bbwt-com-start addons-media
			'album_video_count' => 0,
			// @bbwt-com-end addons-media
		);
		if ( ! empty( $album_id ) ) {
			$dest_album_counts = bboss_media_get_album_counts( $album_id, $group_id );
		}

		$content = '';
		wp_send_json_success(
			array(
				'media_ids'                  => $response['media_activity_ids'],
				'media_content'              => $response['content'],
				'message'                    => 'success',
				'html'                       => $content,
				'source_album_id'            => (int) $source_album_id,
				'source_album_total_count'   => (int) $source_album_counts['album_total_count'],
				'source_album_media_count'   => (int) $source_album_counts['album_media_count'],
				// @bbwt-com-start addons-media
				'source_album_video_count'   => (int) $source_album_counts['album_video_count'],
				// @bbwt-com-end addons-media
				'dest_album_id'              => (int) $album_id,
				'dest_album_total_count'     => (int) $dest_album_counts['album_total_count'],
				'dest_album_media_count'     => (int) $dest_album_counts['album_media_count'],
				// @bbwt-com-start addons-media
				'dest_album_video_count'     => (int) $dest_album_counts['album_video_count'],
				// @bbwt-com-end addons-media
			)
		);
	} else {
		wp_send_json_error( $response );
	}

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_ajax_media_move' ) && ! function_exists( 'bp_nouveau_ajax_media_move' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_ajax_media_move()}.
	 *
	 * @deprecated Use bboss_nouveau_ajax_media_move() instead.
	 */
	function bp_nouveau_ajax_media_move() {
		return bboss_nouveau_ajax_media_move();
	}
}
// @bbwt-com-end compat-layer

