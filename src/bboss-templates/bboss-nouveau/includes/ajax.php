<?php
/**
 * Common functions only loaded on AJAX requests.
 *
 * @since BuddyPress 3.0.0
 * @version 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Load the template loop for the current object.
 *
 * @since BuddyPress 3.0.0
 * @since BuddyBoss 3.7.1 Refuses a single-activity context the current user cannot view.
 *
 * @return string Template loop for the specified object.
 */
function bboss_nouveau_ajax_object_template_loader() {
	if ( ! bboss_is_post_request() ) {
		wp_send_json_error();
	}

	if ( empty( $_POST['object'] ) ) {
		wp_send_json_error();
	}

	$object = sanitize_title( wp_unslash( $_POST['object'] ) );

	// Bail if object is not an active component to prevent arbitrary file inclusion.
	if ( ! bboss_is_active( $object ) ) {
		wp_send_json_error();
	}

	// Nonce check!
	if ( empty( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'bp_nouveau_' . $object ) ) {
		wp_send_json_error();
	}

	$result = array();

	if ( 'activity' === $object ) {
		// AJAX takes the single-activity context from the Referer, and the query string then
		// asks for that ID with hidden items shown. Check it the way the activity page does (PROD-10649).
		if ( bboss_is_single_activity() && ! bboss_activity_user_can_view( (int) bboss_current_action() ) ) {
			wp_send_json_error();
		}

		$scope = '';
		if ( ! empty( $_POST['scope'] ) ) {
			$scope = sanitize_text_field( wp_unslash( $_POST['scope'] ) );
		}

		// We need to calculate and return the feed URL for each scope.
		switch ( $scope ) {
			case 'friends':
				$feed_url = bboss_loggedin_user_domain() . bboss_get_activity_slug() . '/friends/feed/';
				break;
			case 'groups':
				$feed_url = bboss_loggedin_user_domain() . bboss_get_activity_slug() . '/groups/feed/';
				break;
			case 'favorites':
				$feed_url = bboss_loggedin_user_domain() . bboss_get_activity_slug() . '/favorites/feed/';
				break;
			case 'mentions':
				$feed_url = bboss_loggedin_user_domain() . bboss_get_activity_slug() . '/mentions/feed/';

				// Get user new mentions.
				$new_mentions = bboss_get_user_meta( bboss_loggedin_user_id(), 'bp_new_mentions', true );

				// If we have some, include them into the returned json before deleting them.
				if ( is_array( $new_mentions ) ) {
					$result['new_mentions'] = $new_mentions;

					// Clear new mentions.
					bboss_activity_clear_new_mentions( bboss_loggedin_user_id() );
				}

				break;
			default:
				$feed_url = bboss_get_sitewide_activity_feed_link();
				break;
		}

		/**
		 * Filters the browser URL for the template loader.
		 *
		 * @since BuddyPress 3.0.0
		 *
		 * @param string $feed_url Template feed url.
		 * @param string $scope    Current component scope.
		 */
		$result['feed_url'] = apply_filters( 'bp_nouveau_ajax_object_template_loader', $feed_url, $scope );
	}

	/*
	 * AJAX requests happen too early to be seen by bp_update_is_directory()
	 * so we do it manually here to ensure templates load with the correct
	 * context. Without this check, templates will load the 'single' version
	 * of themselves rather than the directory version.
	 */
	if ( ! bboss_current_action() ) {
		bboss_update_is_directory( true, bboss_current_component() );
	}

	// Get the template path based on the 'template' variable via the AJAX request.
	$template = isset( $_POST['template'] ) ? sanitize_text_field( wp_unslash( $_POST['template'] ) ) : '';

	switch ( $template ) {
		case 'group_members':
		case 'groups/single/members':
			$template_part = 'groups/single/members-loop.php';
			break;

		case 'manage_group_members':
			$template_part = 'groups/single/admin/search-manage-members.php';
			break;

		case 'group_requests':
			$template_part = 'groups/single/requests-loop.php';
			break;

		case 'member_notifications':
			$template_part = 'members/single/notifications/notifications-loop.php';
			break;

		default:
			$template_part = $object . '/' . $object . '-loop.php';
			break;
	}

	ob_start();

	$template_path = bboss_locate_template( array( $template_part ), false );

	/**
	 * Filters the server path for the template loader.
	 *
	 * @since BuddyPress 3.0.0
	 * @since BuddyBoss 2.6.10 Added the `$object` parameter.
	 *
	 * @param string Template file path.
	 */
	$template_path = apply_filters( 'bp_nouveau_object_template_path', $template_path, $object );

	load_template( $template_path );
	$result['contents'] = ob_get_contents();
	ob_end_clean();

	// Unset variables we no longer need.
	unset( $template_path, $template_part );

	if ( 'members' === $object && ! empty( $GLOBALS['members_template'] ) ) {
		if ( bboss_enable_content_counts() ) {
			$result['count'] = bboss_core_number_format( $GLOBALS['members_template']->total_member_count );
		}
	} elseif ( 'groups' === $object && ! empty( $GLOBALS['groups_template'] ) ) {
		if ( bboss_enable_content_counts() ) {
			$result['count'] = bboss_core_number_format( $GLOBALS['groups_template']->group_count );
		}
	} elseif ( 'members' === $object && bboss_is_notifications_component() && bboss_is_current_action( 'unread' ) ) {
		$result['count'] = bboss()->notifications->query_loop->total_notification_count;
	}

	$result = apply_filters( 'bp_nouveau_object_template_result', $result, $object );

	// Unset variables we no longer need.
	unset( $object );

	// Locate the object template.
	wp_send_json_success( $result );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_ajax_object_template_loader' ) && ! function_exists( 'bp_nouveau_ajax_object_template_loader' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_ajax_object_template_loader()}.
	 *
	 * @deprecated Use bboss_nouveau_ajax_object_template_loader() instead.
	 */
	function bp_nouveau_ajax_object_template_loader() {
		return bboss_nouveau_ajax_object_template_loader();
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bp_nouveau_object_template_result', 'bp_nouveau_object_template_results_members_tabs', 10, 2 );
/**
 * Object template results members tabs.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_nouveau_object_template_results_members_tabs( $results, $object ) {
	if ( $object != 'members' ) {
		return $results;
	}

	$results['scopes'] = array();

	if ( bboss_enable_content_counts() ) {
		add_filter( 'bp_ajax_querystring', 'bp_member_object_template_results_members_all_scope', 20, 2 );
		bboss_has_members( bboss_ajax_querystring( 'members' ) );
		$results['scopes']['all'] = bboss_core_number_format( $GLOBALS['members_template']->total_member_count );
		remove_filter( 'bp_ajax_querystring', 'bp_member_object_template_results_members_all_scope', 20, 2 );

		add_filter( 'bp_ajax_querystring', 'bp_nouveau_object_template_results_members_personal_scope', 20, 2 );
		bboss_has_members( bboss_ajax_querystring( 'members' ) );
		$results['scopes']['personal'] = bboss_core_number_format( $GLOBALS['members_template']->total_member_count );
		remove_filter( 'bp_ajax_querystring', 'bp_nouveau_object_template_results_members_personal_scope', 20, 2 );

		if ( bboss_is_active( 'activity' ) && bboss_is_activity_follow_active() ) {
			$counts = bboss_total_follow_counts();
			if ( ! empty( $counts['following'] ) ) {
				$results['scopes']['following'] = bboss_core_number_format( $counts['following'] );
			}

			// Followers.
			if ( ! empty( $counts['followers'] ) ) {
				add_filter( 'bp_ajax_querystring', 'bb_nouveau_object_template_results_members_followers_scope', 20, 2 );
				bboss_has_members( bboss_ajax_querystring( 'members' ) );
				$results['scopes']['followers'] = bboss_core_number_format( $GLOBALS['members_template']->total_member_count );
				remove_filter( 'bp_ajax_querystring', 'bb_nouveau_object_template_results_members_followers_scope', 20, 2 );	
			}
		}
	}

	$results['layout'] = bboss_get_directory_layout_preference( 'members' );

	return $results;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_object_template_results_members_tabs' ) && ! function_exists( 'bp_nouveau_object_template_results_members_tabs' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_object_template_results_members_tabs()}.
	 *
	 * @deprecated Use bboss_nouveau_object_template_results_members_tabs() instead.
	 */
	function bp_nouveau_object_template_results_members_tabs( $results, $object ) {
		return bboss_nouveau_object_template_results_members_tabs( $results, $object );
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bp_nouveau_object_template_result', 'bp_nouveau_object_template_results_groups_tabs', 10, 2 );
/**
 * Object template results groups tabs.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_nouveau_object_template_results_groups_tabs( $results, $object ) {
	if ( 'groups' !== $object ) {
		return $results;
	}

	$results['scopes'] = array();

	if ( bboss_enable_content_counts() ) {
		add_filter( 'bp_ajax_querystring', 'bp_group_object_template_results_groups_all_scope', 20, 2 );
		bboss_has_groups( bboss_ajax_querystring( 'groups' ) );
		$results['scopes']['all'] = bboss_core_number_format( $GLOBALS['groups_template']->total_group_count );
		remove_filter( 'bp_ajax_querystring', 'bp_group_object_template_results_groups_all_scope', 20, 2 );

		add_filter( 'bp_ajax_querystring', 'bp_nouveau_object_template_results_groups_personal_scope', 20, 2 );
		bboss_has_groups( bboss_ajax_querystring( 'groups' ) );
		$results['scopes']['personal'] = bboss_core_number_format( $GLOBALS['groups_template']->total_group_count );
		remove_filter( 'bp_ajax_querystring', 'bp_nouveau_object_template_results_groups_personal_scope', 20, 2 );
	}

	$results['layout'] = bboss_get_directory_layout_preference( 'groups' );

	return $results;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_object_template_results_groups_tabs' ) && ! function_exists( 'bp_nouveau_object_template_results_groups_tabs' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_object_template_results_groups_tabs()}.
	 *
	 * @deprecated Use bboss_nouveau_object_template_results_groups_tabs() instead.
	 */
	function bp_nouveau_object_template_results_groups_tabs( $results, $object ) {
		return bboss_nouveau_object_template_results_groups_tabs( $results, $object );
	}
}
// @bbwt-com-end compat-layer


/**
 * Object template results members personal scope.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_nouveau_object_template_results_members_personal_scope( $querystring, $object ) {
	if ( 'members' !== $object ) {
		return $querystring;
	}

	$querystring = bboss_parse_args( $querystring );

	if ( bboss_is_active( 'activity' ) && bboss_is_activity_follow_active() ) {
		$counts = bboss_total_follow_counts();
		if ( ! empty( $counts['following'] ) ) {
			if ( isset( $querystring['scope'] ) && 'following' === $querystring['scope'] ) {
				unset( $querystring['include'] );
			}
		}

		if ( ! empty( $counts['followers'] ) ) {
			if ( isset( $querystring['scope'] ) && 'followers' === $querystring['scope'] ) {
				unset( $querystring['include'] );
			}
		}
	}

	$querystring['scope']    = 'personal';
	$querystring['page']     = 1;
	$querystring['per_page'] = '1';
	$querystring['user_id']  = ( bboss_displayed_user_id() ) ? bboss_displayed_user_id() : bboss_loggedin_user_id();
	return http_build_query( $querystring );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_object_template_results_members_personal_scope' ) && ! function_exists( 'bp_nouveau_object_template_results_members_personal_scope' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_object_template_results_members_personal_scope()}.
	 *
	 * @deprecated Use bboss_nouveau_object_template_results_members_personal_scope() instead.
	 */
	function bp_nouveau_object_template_results_members_personal_scope( $querystring, $object ) {
		return bboss_nouveau_object_template_results_members_personal_scope( $querystring, $object );
	}
}
// @bbwt-com-end compat-layer


/**
 * Object template results members following scope.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_nouveau_object_template_results_members_following_scope( $querystring, $object ) {
	if ( 'members' !== $object ) {
		return $querystring;
	}

	$querystring = bboss_parse_args( $querystring );

	$args                             = array(
		'user_id' => ( bboss_displayed_user_id() ) ? bboss_displayed_user_id() : bboss_loggedin_user_id(),
	);
	$following_comma_separated_string = bboss_get_following_ids( $args );
	$querystring['include']           = $following_comma_separated_string;
	$querystring['scope']             = 'following';
	$querystring['page']              = 1;
	$querystring['per_page']          = '1';
	if ( isset( $querystring['user_id'] ) && ! empty( $querystring['user_id'] ) ) {
		unset( $querystring['user_id'] );
	}

	return http_build_query( $querystring );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_object_template_results_members_following_scope' ) && ! function_exists( 'bp_nouveau_object_template_results_members_following_scope' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_object_template_results_members_following_scope()}.
	 *
	 * @deprecated Use bboss_nouveau_object_template_results_members_following_scope() instead.
	 */
	function bp_nouveau_object_template_results_members_following_scope( $querystring, $object ) {
		return bboss_nouveau_object_template_results_members_following_scope( $querystring, $object );
	}
}
// @bbwt-com-end compat-layer


/**
 * Object template results members groups personal scope.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_nouveau_object_template_results_groups_personal_scope( $querystring, $object ) {
	if ( 'groups' !== $object ) {
		return $querystring;
	}

	$querystring             = bboss_parse_args( $querystring );
	$querystring['scope']    = 'personal';
	$querystring['page']     = 1;
	$querystring['per_page'] = '1';
	$querystring['user_id']  = ( bboss_displayed_user_id() ) ? bboss_displayed_user_id() : bboss_loggedin_user_id();
	return http_build_query( $querystring );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_object_template_results_groups_personal_scope' ) && ! function_exists( 'bp_nouveau_object_template_results_groups_personal_scope' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_object_template_results_groups_personal_scope()}.
	 *
	 * @deprecated Use bboss_nouveau_object_template_results_groups_personal_scope() instead.
	 */
	function bp_nouveau_object_template_results_groups_personal_scope( $querystring, $object ) {
		return bboss_nouveau_object_template_results_groups_personal_scope( $querystring, $object );
	}
}
// @bbwt-com-end compat-layer


add_action( bboss_ajax_action_hook( 'bb_save_cover_position' ), 'bp_nouveau_ajax_save_cover_position' );
// Legacy action name, still registered for custom clients; it needs the same nonce.
// @bbwt-com-start legacy-ajax-actions
add_action( 'wp_ajax_save_cover_position', 'bp_nouveau_ajax_save_cover_position' );
// @bbwt-com-end legacy-ajax-actions

/**
 * Save Cover image position for group and member.
 *
 * Registered for the `bb_save_cover_position` action and the legacy
 * `save_cover_position` action. Both require the `bb_save_cover_position`
 * nonce (localized as BBoss_Nouveau.coverPositionNonce, posted as `nonce`) and a
 * logged-in user who can edit the group's or member's cover image.
 *
 * @since BuddyBoss 1.5.1
 * @since BuddyBoss [BBVERSION] Added the `bb_save_cover_position` action; both actions require a nonce.
 */
function bboss_nouveau_ajax_save_cover_position() {

	if ( ! bboss_is_post_request() ) {
		wp_send_json_error();
	}

	if ( ! is_user_logged_in() ) {
		wp_send_json_error();
	}

	// Both action names need the nonce (CSRF protection).
	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'bb_save_cover_position' ) ) {
		wp_send_json_error();
	}

	if ( ! isset( $_POST['position'] ) ) {
		wp_send_json_error();
	}

	$position = floatval( $_POST['position'] );
	$updated  = false;

	if ( bboss_is_active( 'groups' ) && bboss_is_group() && bboss_attachments_get_group_has_cover_image( bboss_get_current_group_id() ) ) {
		// Only members allowed to manage the group's cover may reposition it.
		if (
			! bboss_attachments_current_user_can(
				'edit_cover_image',
				array(
					'object'  => 'group',
					'item_id' => bboss_get_current_group_id(),
				)
			)
		) {
			wp_send_json_error();
		}

		$updated = bboss_groups_update_groupmeta( bboss_get_current_group_id(), 'bp_cover_position', $position );
	} else if ( bboss_is_user() && bboss_attachments_get_user_has_cover_image( bboss_displayed_user_id() ) ) {
		// Only the profile owner (or a user allowed to edit their cover) may reposition it.
		if (
			! bboss_attachments_current_user_can(
				'edit_cover_image',
				array(
					'object'  => 'user',
					'item_id' => bboss_displayed_user_id(),
				)
			)
		) {
			wp_send_json_error();
		}

		$updated = bboss_update_user_meta( bboss_displayed_user_id(), 'bp_cover_position', $position );
	}

	if ( empty( $updated ) ) {
		wp_send_json_error();
	}

	$result['content'] = $position;

	wp_send_json_success( $result );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_ajax_save_cover_position' ) && ! function_exists( 'bp_nouveau_ajax_save_cover_position' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_ajax_save_cover_position()}.
	 *
	 * @deprecated Use bboss_nouveau_ajax_save_cover_position() instead.
	 */
	function bp_nouveau_ajax_save_cover_position() {
		return bboss_nouveau_ajax_save_cover_position();
	}
}
// @bbwt-com-end compat-layer


/**
 * Object template results members followers scope.
 *
 * @since BuddyBoss 2.8.20
 *
 * @param string $querystring The querystring for the BP loop.	
 * @param string $object The current object for the querystring.
 *
 * @return string Modified querystring
 */
function bboss_nouveau_object_template_results_members_followers_scope( $querystring, $object ) {
	if ( 'members' !== $object ) {
		return $querystring;
	}

	$querystring = bboss_parse_args( $querystring );

	$args = array(
		'user_id' => bboss_loggedin_user_id(),
	);
	$followers_comma_separated_string = bboss_get_follower_ids( $args );
	$querystring['include']           = $followers_comma_separated_string;
	$querystring['scope']             = 'followers';
	$querystring['page']              = 1;
	$querystring['per_page']          = '1';
	if ( isset( $querystring['user_id'] ) && ! empty( $querystring['user_id'] ) ) {
		unset( $querystring['user_id'] );
	}

	return http_build_query( $querystring );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_object_template_results_members_followers_scope' ) && ! function_exists( 'bb_nouveau_object_template_results_members_followers_scope' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_object_template_results_members_followers_scope()}.
	 *
	 * @deprecated Use bboss_nouveau_object_template_results_members_followers_scope() instead.
	 */
	function bb_nouveau_object_template_results_members_followers_scope( $querystring, $object ) {
		return bboss_nouveau_object_template_results_members_followers_scope( $querystring, $object );
	}
}
// @bbwt-com-end compat-layer

