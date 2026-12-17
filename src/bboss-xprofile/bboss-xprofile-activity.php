<?php
/**
 * BuddyPress XProfile Activity & Notification Functions.
 *
 * These functions handle the recording, deleting and formatting of activity
 * items and notifications for the user and for this specific component.
 *
 * @package BuddyBoss\XProfile
 * @since BuddyPress 1.5.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Register the activity actions for the Extended Profile component.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_xprofile_register_activity_actions() {

	// Register the activity feed actions for this component.
	bboss_activity_set_action(
		// Older avatar activity items use 'profile' for component. See r4273.
		'profile',
		'new_avatar',
		__( 'Member changed profile photo', 'buddyboss' ),
		'bboss_xprofile_format_activity_action_new_avatar',
		__( 'Updated Profile Photos', 'buddyboss' )
	);

	bboss_activity_set_action(
		bboss()->profile->id,
		'updated_profile',
		__( 'Updated Profile', 'buddyboss' ),
		'bboss_xprofile_format_activity_action_updated_profile',
		__( 'Profile Updates', 'buddyboss' ),
		array( 'activity' )
	);

	/**
	 * Fires after the registration of default activity actions for Extended Profile component.
	 *
	 * @since BuddyPress 1.1.0
	 */
	do_action( 'xprofile_register_activity_actions' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_register_activity_actions' ) && ! function_exists( 'xprofile_register_activity_actions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_register_activity_actions()}.
	 *
	 * @deprecated Use bboss_xprofile_register_activity_actions() instead.
	 */
	function xprofile_register_activity_actions() {
		return bboss_xprofile_register_activity_actions();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_register_activity_actions', 'xprofile_register_activity_actions' );

/**
 * Format 'new_avatar' activity actions.
 *
 * @since BuddyPress 2.0.0
 *
 * @param string $action   Static activity action.
 * @param object $activity Activity object.
 * @return string
 */
function bboss_xprofile_format_activity_action_new_avatar( $action, $activity ) {
	$userlink = bboss_core_get_userlink( $activity->user_id );
	/* translators: 1: user link, 2: gender pronoun (e.g. his/her/their). */
	$action   = sprintf( __( '%1$s changed %2$s profile photo', 'buddyboss' ), $userlink, bboss_get_user_gender_pronoun_type( $activity->user_id ) );

	// Legacy filter - pass $user_id instead of $activity.
	if ( has_filter( 'bp_xprofile_new_avatar_action' ) ) {
		$action = apply_filters( 'bp_xprofile_new_avatar_action', $action, $activity->user_id );
	}

	/**
	 * Filters the formatted 'new_avatar' activity feed action.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param string $action   Formatted action for activity feed.
	 * @param object $activity Activity object.
	 */
	return apply_filters( 'bp_xprofile_format_activity_action_new_avatar', $action, $activity );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_format_activity_action_new_avatar' ) && ! function_exists( 'bp_xprofile_format_activity_action_new_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_format_activity_action_new_avatar()}.
	 *
	 * @deprecated Use bboss_xprofile_format_activity_action_new_avatar() instead.
	 */
	function bp_xprofile_format_activity_action_new_avatar( $action, $activity ) {
		return bboss_xprofile_format_activity_action_new_avatar( $action, $activity );
	}
}
// @bbwt-com-end compat-layer


/**
 * Format 'updated_profile' activity actions.
 *
 * @since BuddyPress 2.0.0
 *
 * @param string $action   Static activity action.
 * @param object $activity Activity object.
 * @return string
 */
function bboss_xprofile_format_activity_action_updated_profile( $action, $activity ) {

	// Note for translators: The natural phrasing in English, "Joe updated
	// his profile", requires that we know Joe's gender, which we don't. If
	// your language doesn't have this restriction, feel free to use a more
	// natural translation.
	$profile_link = trailingslashit( bboss_core_get_user_domain( $activity->user_id ) . bboss_get_profile_slug() );
	/* translators: 1: user profile link, 2: gender pronoun (e.g. his/her/their). */
	$action       = sprintf( __( '%1$s updated %2$s profile', 'buddyboss' ), '<a href="' . esc_url( $profile_link ) . '" data-bb-hp-profile="' . esc_attr( $activity->user_id ) . '">' . esc_html( bboss_core_get_user_displayname( $activity->user_id ) ) . '</a>', bboss_get_user_gender_pronoun_type( $activity->user_id ) );

	/**
	 * Filters the formatted 'updated_profile' activity feed action.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param string $action   Formatted action for activity feed.
	 * @param object $activity Activity object.
	 */
	return apply_filters( 'bp_xprofile_format_activity_action_updated_profile', $action, $activity );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_format_activity_action_updated_profile' ) && ! function_exists( 'bp_xprofile_format_activity_action_updated_profile' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_format_activity_action_updated_profile()}.
	 *
	 * @deprecated Use bboss_xprofile_format_activity_action_updated_profile() instead.
	 */
	function bp_xprofile_format_activity_action_updated_profile( $action, $activity ) {
		return bboss_xprofile_format_activity_action_updated_profile( $action, $activity );
	}
}
// @bbwt-com-end compat-layer


/**
 * Records activity for the logged in user within the profile component so that
 * it will show in the users activity feed (if installed).
 *
 * @since BuddyPress 1.0.0
 *
 * @param array|string $args String containing all variables used after bboss_parse_args() call.
 * @return WP_Error|bool|int
 */
function bboss_xprofile_record_activity( $args = '' ) {

	// Bail if activity component is not active.
	if ( ! bboss_is_active( 'activity' ) ) {
		return false;
	}

	// Parse the arguments.
	$r = bboss_parse_args(
		$args,
		array(
			'user_id'           => bboss_loggedin_user_id(),
			'action'            => '',
			'content'           => '',
			'primary_link'      => '',
			'component'         => bboss()->profile->id,
			'type'              => false,
			'item_id'           => false,
			'secondary_item_id' => false,
			'recorded_time'     => bboss_core_current_time(),
			'hide_sitewide'     => false,
		)
	);

	return bboss_activity_add( $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_record_activity' ) && ! function_exists( 'xprofile_record_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_record_activity()}.
	 *
	 * @deprecated Use bboss_xprofile_record_activity() instead.
	 */
	function xprofile_record_activity( $args = '' ) {
		return bboss_xprofile_record_activity( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Deletes activity for a user within the profile component so that it will be
 * removed from the users activity feed and sitewide stream (if installed).
 *
 * @since BuddyPress 1.0.0
 *
 * @param array|string $args Containing all variables used after bboss_parse_args() call.
 * @return bool
 */
function bboss_xprofile_delete_activity( $args = '' ) {

	// Bail if activity component is not active.
	if ( ! bboss_is_active( 'activity' ) ) {
		return false;
	}

	// Parse the arguments.
	$r = bboss_parse_args(
		$args,
		array(
			'component' => bboss()->profile->id,
		),
		'xprofile_delete_activity'
	);

	// Delete the activity item.
	bboss_activity_delete_by_item_id( $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_delete_activity' ) && ! function_exists( 'xprofile_delete_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_delete_activity()}.
	 *
	 * @deprecated Use bboss_xprofile_delete_activity() instead.
	 */
	function xprofile_delete_activity( $args = '' ) {
		return bboss_xprofile_delete_activity( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Register an activity action for the Profile Fields component.
 *
 * @since BuddyPress 1.0.0
 *
 * @param string $key Key.
 * @param string $value Value.
 * @return bool True if success, false on failure.
 */
function bboss_xprofile_register_activity_action( $key, $value ) {

	// Bail if activity component is not active.
	if ( ! bboss_is_active( 'activity' ) ) {
		return false;
	}

	/**
	 * Filters the return value of bp_activity_set_action.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param bool   $value Whether or not an action was successfully registered.
	 * @param string $key   Key used for the registered action.
	 * @param string $value Value used for the registered action.
	 */
	return apply_filters( 'xprofile_register_activity_action', bboss_activity_set_action( bboss()->profile->id, $key, $value ), $key, $value );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_register_activity_action' ) && ! function_exists( 'xprofile_register_activity_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_register_activity_action()}.
	 *
	 * @deprecated Use bboss_xprofile_register_activity_action() instead.
	 */
	function xprofile_register_activity_action( $key, $value ) {
		return bboss_xprofile_register_activity_action( $key, $value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Adds an activity feed item when a user has uploaded a new avatar.
 *
 * @since BuddyPress 1.0.0
 * @since BuddyPress 2.3.4 Add new parameter to get the user id the avatar was set for.
 *
 * @param int $user_id The user id the avatar was set for.
 * @return bool
 */
function bboss_xprofile_new_avatar_activity( $user_id = 0 ) {
	$item_type = ( isset( $_POST['item_type'] ) && ! empty( $_POST['item_type'] ) ) ? sanitize_text_field( wp_unslash( $_POST['item_type'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked by the avatar handlers that fire xprofile_avatar_uploaded (xprofile_screen_change_avatar(), bp_avatar_ajax_set()); the REST endpoint uses its permission callback.

	// Bail if activity component is not active.
	if ( ! bboss_is_active( 'activity' ) ) {
		return false;
	}

	if ( empty( $user_id ) && ( ! empty( $item_type ) && 'default' === $item_type ) ) {
		return false;
	}

	if ( empty( $user_id ) ) {
		$user_id = bboss_displayed_user_id();
	}

	/**
	 * Filters the user ID when a user has uploaded a new avatar.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param int $user_id ID of the user the avatar was set for.
	 */
	$user_id = apply_filters( 'bp_xprofile_new_avatar_user_id', $user_id );

	// Add the activity.
	bboss_activity_add(
		array(
			'user_id'   => $user_id,
			'component' => 'profile',
			'type'      => 'new_avatar',
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_new_avatar_activity' ) && ! function_exists( 'bp_xprofile_new_avatar_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_new_avatar_activity()}.
	 *
	 * @deprecated Use bboss_xprofile_new_avatar_activity() instead.
	 */
	function bp_xprofile_new_avatar_activity( $user_id = 0 ) {
		return bboss_xprofile_new_avatar_activity( $user_id );
	}
}
// @bbwt-com-end compat-layer

add_action( 'xprofile_avatar_uploaded', 'bp_xprofile_new_avatar_activity' );

/**
 * Add an activity item when a user has updated his profile.
 *
 * @since BuddyPress 2.0.0
 * @since BuddyBoss 3.8.3 Resolves the member's name without back-filling cleared name fields from the not yet synced user meta.
 *
 * @param int   $user_id    ID of the user who has updated his profile.
 * @param array $field_ids  IDs of the fields submitted.
 * @param bool  $errors     True if validation or saving errors occurred, otherwise false.
 * @param array $old_values Pre-save xprofile field values and visibility levels.
 * @param array $new_values Post-save xprofile field values and visibility levels.
 * @return bool True on success, false on failure.
 */
function bboss_xprofile_updated_profile_activity( $user_id, $field_ids = array(), $errors = false, $old_values = array(), $new_values = array() ) {

	// If there were errors, don't post.
	if ( ! empty( $errors ) ) {
		return false;
	}

	// Bail if activity component is not active.
	if ( ! bboss_is_active( 'activity' ) ) {
		return false;
	}

	// Don't post if there have been no changes, or if the changes are
	// related solely to non-public fields.
	$public_changes = false;
	foreach ( $new_values as $field_id => $new_value ) {
		$old_value = isset( $old_values[ $field_id ] ) ? $old_values[ $field_id ] : '';

		// Don't register changes to private fields.
		if ( empty( $new_value['visibility'] ) || ( 'public' !== $new_value['visibility'] ) ) {
			continue;
		}

		// Don't register if there have been no changes.
		if ( $new_value === $old_value ) {
			continue;
		}

		// Looks like we have public changes - no need to keep checking.
		$public_changes = true;
		break;
	}

	// Bail if no public changes.
	if ( empty( $public_changes ) ) {
		return false;
	}

	// This listener runs before the WordPress name sync (bp_xprofile_sync_wp_profile(), priority
	// 999), so the member's user meta still holds the names from before the save. Resolving their
	// name here must not back-fill a name field the member just cleared from that old meta, or
	// display_name is rebuilt from the name they removed.
	bboss_xprofile_is_display_name_self_heal_suspended( true );

	try {
		// Throttle to one activity of this type per 2 hours.
		$existing = bboss_activity_get(
			array(
				'max'    => 1,
				'filter' => array(
					'user_id' => $user_id,
					'object'  => bboss()->profile->id,
					'action'  => 'updated_profile',
				),
			)
		);

		// Default throttle time is 2 hours. Filter to change (in seconds).
		if ( ! empty( $existing['activities'] ) ) {

			/**
			 * Filters the throttle time, in seconds, used to prevent excessive activity posting.
			 *
			 * @since BuddyPress 2.0.0
			 *
			 * @param int $value Throttle time, in seconds.
			 */
			$throttle_period = apply_filters( 'bp_xprofile_updated_profile_activity_throttle_time', HOUR_IN_SECONDS * 2 );
			$then            = strtotime( $existing['activities'][0]->date_recorded );
			$now             = bboss_core_current_time( true, 'timestamp' );

			// Bail if throttled.
			if ( ( $now - $then ) < $throttle_period ) {
				return false;
			}
		}

		return (bool) bboss_xprofile_record_activity(
			array(
				'user_id'      => $user_id,
				'component'    => bboss()->profile->id,
				'type'         => 'updated_profile',
			)
		);
	} finally {
		bboss_xprofile_is_display_name_self_heal_suspended( false );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_updated_profile_activity' ) && ! function_exists( 'bp_xprofile_updated_profile_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_updated_profile_activity()}.
	 *
	 * @deprecated Use bboss_xprofile_updated_profile_activity() instead.
	 */
	function bp_xprofile_updated_profile_activity( $user_id, $field_ids = array(), $errors = false, $old_values = array(), $new_values = array() ) {
		return bboss_xprofile_updated_profile_activity( $user_id, $field_ids, $errors, $old_values, $new_values );
	}
}
// @bbwt-com-end compat-layer

add_action( 'xprofile_updated_profile', 'bp_xprofile_updated_profile_activity', 10, 5 );

/**
 * Add filters for xprofile activity types to Show dropdowns.
 *
 * @since BuddyPress 2.0.0
 * @todo Mark as deprecated
 */
function bboss_xprofile_activity_filter_options() {
	?>

	<option value="updated_profile"><?php esc_html_e( 'Profile Updates', 'buddyboss' ); ?></option>

	<?php
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_activity_filter_options' ) && ! function_exists( 'xprofile_activity_filter_options' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_activity_filter_options()}.
	 *
	 * @deprecated Use bboss_xprofile_activity_filter_options() instead.
	 */
	function xprofile_activity_filter_options() {
		return bboss_xprofile_activity_filter_options();
	}
}
// @bbwt-com-end compat-layer

