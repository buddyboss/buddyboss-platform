<?php
/**
 * BuddyBoss Groups Functions.
 *
 * Functions are where all the magic happens in BuddyPress. They will
 * handle the actual saving or manipulation of information. Usually they will
 * hand off to a database class for data access, then return
 * true or false on success or failure.
 *
 * @package BuddyBoss\Groups\Functions
 * @since BuddyPress 1.5.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Check whether there is a Groups directory page in the $bp global.
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool True if set, False if empty.
 */
function bboss_groups_has_directory() {
	$bp = bboss();

	return (bool) ! empty( $bp->pages->groups->id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_has_directory' ) && ! function_exists( 'bp_groups_has_directory' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_has_directory()}.
	 *
	 * @deprecated Use bboss_groups_has_directory() instead.
	 */
	function bp_groups_has_directory() {
		return bboss_groups_has_directory();
	}
}
// @bbwt-com-end compat-layer


/**
 * Fetch a single group object.
 *
 * When calling up a group object, you should always use this function instead
 * of instantiating BBoss_Groups_Group directly, so that you will inherit cache
 * support and pass through the groups_get_group filter.
 *
 * @since BuddyPress 1.2.0
 * @since BuddyPress 2.7.0 The function signature was changed to accept a group ID only,
 *              instead of an array containing the group ID.
 *
 * @param int $group_id ID of the group.
 * @return BBoss_Groups_Group $group The group object.
 */
function bboss_groups_get_group( $group_id ) {
	/*
	 * Backward compatibilty.
	 * Old-style arguments take the form of an array or a query string.
	 */
	if ( ! is_numeric( $group_id ) ) {
		$r = bboss_parse_args(
			$group_id,
			array(
				'group_id'        => false,
				'load_users'      => false,
				'populate_extras' => false,
			),
			'groups_get_group'
		);

		$group_id = $r['group_id'];
	}

	$group = new BBoss_Groups_Group( $group_id );

	/**
	 * Filters a single group object.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param BBoss_Groups_Group $group Single group object.
	 */
	return apply_filters( 'groups_get_group', $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_group' ) && ! function_exists( 'groups_get_group' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_group()}.
	 *
	 * @deprecated Use bboss_groups_get_group() instead.
	 */
	function groups_get_group( $group_id ) {
		return bboss_groups_get_group( $group_id );
	}
}
// @bbwt-com-end compat-layer


/** Group Creation, Editing & Deletion ****************************************/

/**
 * Create a group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param array|string $args {
 *     An array of arguments.
 *     @type int|bool $group_id     Pass a group ID to update an existing item, or
 *                                  0 / false to create a new group. Default: 0.
 *     @type int      $creator_id   The user ID that creates the group.
 *     @type string   $name         The group name.
 *     @type string   $description  Optional. The group's description.
 *     @type string   $slug         The group slug.
 *     @type string   $status       The group's status. Accepts 'public', 'private' or
 *                                  'hidden'. Defaults to 'public'.
 *     @type int      $parent_id    The ID of the parent group. Default: 0.
 *     @type int      $enable_forum Optional. Whether the group has a forum enabled.
 *                                  If a bbPress forum is enabled for the group,
 *                                  set this to 1. Default: 0.
 *     @type string   $date_created The GMT time, in Y-m-d h:i:s format, when the group
 *                                  was created. Defaults to the current time.
 * }
 * @return int|bool The ID of the group on success. False on error.
 */
function bboss_groups_create_group( $args = '' ) {

	$args = bboss_parse_args(
		$args,
		array(
			'group_id'     => 0,
			'creator_id'   => 0,
			'name'         => '',
			'description'  => '',
			'slug'         => '',
			'status'       => null,
			'parent_id'    => null,
			'enable_forum' => null,
			'date_created' => null,
		),
		'groups_create_group'
	);

	extract( $args, EXTR_SKIP );

	// Pass an existing group ID.
	if ( ! empty( $group_id ) ) {
		$group        = bboss_groups_get_group( $group_id );
		$name         = ! empty( $name ) ? $name : $group->name;
		$slug         = ! empty( $slug ) ? $slug : $group->slug;
		$creator_id   = ! empty( $creator_id ) ? $creator_id : $group->creator_id;
		$description  = ! empty( $description ) ? $description : $group->description;
		$status       = ! is_null( $status ) ? $status : $group->status;
		$parent_id    = ! is_null( $parent_id ) ? $parent_id : $group->parent_id;
		$enable_forum = ! is_null( $enable_forum ) ? $enable_forum : $group->enable_forum;
		$date_created = ! is_null( $date_created ) ? $date_created : $group->date_created;

		// Groups need at least a name.
		if ( empty( $name ) ) {
			return false;
		}

		// Create a new group.
	} else {
		// Instantiate new group object.
		$group = new BBoss_Groups_Group();

		// Check for null values, reset to sensible defaults.
		$status       = ! is_null( $status ) ? $status : 'public';
		$parent_id    = ! is_null( $parent_id ) ? $parent_id : 0;
		$enable_forum = ! is_null( $enable_forum ) ? $enable_forum : 0;
		$date_created = ! is_null( $date_created ) ? $date_created : bboss_core_current_time();
	}

	// Set creator ID.
	if ( $creator_id ) {
		$group->creator_id = (int) $creator_id;
	} elseif ( is_user_logged_in() ) {
		$group->creator_id = bboss_loggedin_user_id();
	}

	if ( ! $group->creator_id ) {
		return false;
	}

	// Validate status.
	if ( ! bboss_groups_is_valid_status( $status ) ) {
		return false;
	}

	// Set group name.
	$group->name         = $name;
	$group->description  = $description;
	$group->slug         = $slug;
	$group->status       = $status;
	$group->parent_id    = $parent_id;
	$group->enable_forum = (int) $enable_forum;
	$group->date_created = $date_created;

	// Save group.
	if ( ! $group->save() ) {
		return false;
	}

	// If this is a new group, set up the creator as the first member and admin.
	if ( empty( $group_id ) ) {
		$member                = new BBoss_Groups_Member();
		$member->group_id      = $group->id;
		$member->user_id       = $group->creator_id;
		$member->is_admin      = 1;
		$member->user_title    = __( 'Group Organizer', 'buddyboss' );
		$member->is_confirmed  = 1;
		$member->date_modified = bboss_core_current_time();
		$member->save();

		// add the Organizer to group joined date.
		bboss_groups_update_membermeta( $member->id, 'joined_date', bboss_core_current_time() );

		/**
		 * Fires after the creation of a new group and a group creator needs to be made.
		 *
		 * @since BuddyPress 1.5.0
		 *
		 * @param int              $id     ID of the newly created group.
		 * @param BBoss_Groups_Member $member Instance of the member who is assigned
		 *                                 as group creator.
		 * @param BBoss_Groups_Group  $group  Instance of the group being created.
		 */
		do_action( 'groups_create_group', $group->id, $member, $group );

	} else {

		/**
		 * Fires after the update of a group.
		 *
		 * @since BuddyPress 1.5.0
		 *
		 * @param int             $id    ID of the updated group.
		 * @param BBoss_Groups_Group $group Instance of the group being updated.
		 */
		do_action( 'groups_update_group', $group->id, $group );
	}

	/**
	 * Fires after the creation or update of a group.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param int             $id    ID of the newly created group.
	 * @param BBoss_Groups_Group $group Instance of the group being updated.
	 */
	do_action( 'groups_created_group', $group->id, $group );

	return $group->id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_create_group' ) && ! function_exists( 'groups_create_group' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_create_group()}.
	 *
	 * @deprecated Use bboss_groups_create_group() instead.
	 */
	function groups_create_group( $args = '' ) {
		return bboss_groups_create_group( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Edit the base details for a group.
 *
 * These are the settings that appear on the first page of the group's Admin
 * section (Name, Description, and "Notify members...").
 *
 * @since BuddyPress 1.0.0
 *
 * @param array $args {
 *     An array of optional arguments.
 *     @type int    $group_id       ID of the group.
 *     @type string $name           Name of the group.
 *     @type string $slug           Slug of the group.
 *     @type string $description    Description of the group.
 *     @type int $parent_id         Parent id of the group.
 *     @type bool   $notify_members Whether to send an email notification to group
 *                                  members about changes in these details.
 * }
 * @return bool True on success, false on failure.
 */
function bboss_groups_edit_base_group_details( $args = array() ) {

	$function_args = func_get_args();

	// Backward compatibility with old method of passing arguments.
	if ( ! is_array( $args ) || count( $function_args ) > 1 ) {
		/* translators: 1: method name, 2: file path. */
		_deprecated_argument( __METHOD__, '2.9.0', sprintf( esc_html__( 'Arguments passed to %1$s should be in an associative array. See the inline documentation at %2$s for more details.', 'buddyboss' ), __METHOD__, __FILE__ ) );

		$old_args_keys = array(
			0 => 'group_id',
			1 => 'name',
			2 => 'description',
			3 => 'notify_members',
		);

		$args = bboss_core_parse_args_array( $old_args_keys, $function_args );
	}

	$r = bboss_parse_args(
		$args,
		array(
			'group_id'       => bboss_get_current_group_id(),
			'name'           => null,
			'slug'           => null,
			'description'    => null,
			'notify_members' => false,
			'parent_id'      => 0,
		),
		'groups_edit_base_group_details'
	);

	if ( ! $r['group_id'] ) {
		return false;
	}

	$group     = bboss_groups_get_group( $r['group_id'] );
	$old_group = clone $group;

	// Group name, slug can never be empty. Update only if provided.
	if ( $r['name'] ) {
		$group->name = $r['name'];
	}

	if ( $r['slug'] && ( strtolower( rawurlencode( $r['slug'] ) ) !== strtolower( $group->slug ) ) ) {
		$group->slug = bboss_groups_check_slug( $r['slug'] );
	}

	$group->description = $r['description'];

	$old_parent = $group->parent_id;

	// Update the parent ID if necessary.
	if ( false !== $r['parent_id'] ) {
		$group->parent_id = $r['parent_id'];
	}

	if ( ! $group->save() ) {
		return false;
	}

	// Added subgroup members to the parents groups when hierarchies and restriction enabled.
	if (
		! empty( $r['parent_id'] ) &&
		$old_parent !== $r['parent_id'] &&
		true === bboss_enable_group_hierarchies() &&
		true === bboss_enable_group_restrict_invites()
	) {
		$parents = bboss_get_parent_group_ids( $group->id );
		bboss_groups_add_subgroup_members( $group->id, $parents );
	}

	// Maybe update the "previous_slug" groupmeta.
	if ( $group->slug != $old_group->slug ) {
		/*
		 * If the old slug exists in this group's past, delete that entry.
		 * Recent previous_slugs are preferred when selecting the current group
		 * from an old group slug, so we want the previous slug to be
		 * saved "now" in the groupmeta table and don't need the old record.
		 */
		bboss_groups_delete_groupmeta( $group->id, 'previous_slug', $old_group->slug );
		bboss_groups_add_groupmeta( $group->id, 'previous_slug', $old_group->slug );
	}

	if ( $r['notify_members'] ) {
		bboss_groups_notification_group_updated( $group->id, $old_group );

		if ( ! bboss_enabled_legacy_email_preference() ) {
			bboss_groups_notification_groups_updated( $group->id );
		}
	}

	/**
	 * Fired after a group's details are updated.
	 *
	 * @since BuddyPress 2.2.0
	 *
	 * @param int             $value          ID of the group.
	 * @param BBoss_Groups_Group $old_group      Group object, before being modified.
	 * @param bool            $notify_members Whether to send an email notification to members about the change.
	 */
	do_action( 'groups_details_updated', $group->id, $old_group, $r['notify_members'] );

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_edit_base_group_details' ) && ! function_exists( 'groups_edit_base_group_details' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_edit_base_group_details()}.
	 *
	 * @deprecated Use bboss_groups_edit_base_group_details() instead.
	 */
	function groups_edit_base_group_details( $args = array() ) {
		return bboss_groups_edit_base_group_details( ...func_get_args() );
	}
}
// @bbwt-com-end compat-layer


/**
 * Edit the base details for a group.
 *
 * These are the settings that appear on the Settings page of the group's Admin
 * section (privacy settings, "enable forum", invitation status).
 *
 * @since BuddyPress 1.0.0
 *
 * @param int         $group_id ID of the group.
 * @param bool        $enable_forum Whether to enable a forum for the group.
 * @param string      $status Group status. 'public', 'private', 'hidden'.
 * @param string|bool $invite_status Optional. Who is allowed to send invitations
 *                                   to the group. 'members', 'mods', or 'admins'.
 * @param string|bool $activity_feed_status Optional. Who is allowed to send invitations
 *                                   to the group. 'members', 'mods', or 'admins'.
 * @param int|bool    $parent_id Parent group ID.
 * @param string|bool $media_status Optional. Who is allowed to manage media
 *                                   to the group. 'members', 'mods', or 'admins'.
 * @param string|bool $document_status Optional. Who is allowed to manage document
 *                                   to the group. 'members', 'mods', or 'admins'.
 * @param string|bool $video_status Optional. Who is allowed to manage video
 *                                   to the group. 'members', 'mods', or 'admins'.
 * @param string|bool $album_status Optional. Who is allowed to manage albums if media is enabled with album support.
 *                                   to the group. 'members', 'mods', or 'admins'.
 *
 * @return bool True on success, false on failure.
 */
function bboss_groups_edit_group_settings( $group_id, $enable_forum, $status, $invite_status = false, $activity_feed_status = false, $parent_id = false, $media_status = false, $document_status = false, $video_status = false, $album_status = false, $message_status = false ) {

	$group               = bboss_groups_get_group( $group_id );
	$group->enable_forum = $enable_forum;

	/**
	 * Before we potentially switch the group status, if it has been changed to public
	 * from private and there are outstanding membership requests, auto-accept those requests.
	 */
	if ( 'private' == $group->status && 'public' === $status ) {
		bboss_groups_accept_all_pending_membership_requests( $group->id );
	}

	/**
	 * Before we potentially switch the group status, if it has been changed to private
	 * from public and there are existing activity feed, change feed status private. ( hide_sitewide = 1 )
	 */
	if ( 'public' === $group->status && ( 'private' === $status || 'hidden' === $status ) ) {
		bboss_groups_change_all_activity_feed_status( $group->id, 1 );
	}

	/**
	 * Before we potentially switch the group status, if it has been changed to public
	 * from private and there are existing activity feed, change feed status public. ( hide_sitewide = 0 )
	 */
	if ( ( 'private' === $group->status || 'hidden' === $group->status ) && 'public' === $status ) {
		bboss_groups_change_all_activity_feed_status( $group->id, 0 );
	}

	// Now update the status.
	$group->status = $status;

	$old_parent = $group->parent_id;

	// Update the parent ID if necessary.
	if ( false !== $parent_id ) {
		$group->parent_id = $parent_id;
	}

	if ( ! $group->save() ) {
		return false;
	}

	// Set the invite status.
	if ( $invite_status ) {
		bboss_groups_update_groupmeta( $group->id, 'invite_status', $invite_status );
	}

	// Set the activity feed status.
	if ( $activity_feed_status ) {
		bboss_groups_update_groupmeta( $group->id, 'activity_feed_status', $activity_feed_status );
	}

	// Set the media status.
	if ( $media_status ) {
		bboss_groups_update_groupmeta( $group->id, 'media_status', $media_status );
	}

	// Set the document status.
	if ( $document_status ) {
		bboss_groups_update_groupmeta( $group->id, 'document_status', $document_status );
	}

	// Set the video status.
	if ( $video_status ) {
		bboss_groups_update_groupmeta( $group->id, 'video_status', $video_status );
	}

	// Set the album status.
	if ( $album_status ) {
		bboss_groups_update_groupmeta( $group->id, 'album_status', $album_status );
	}

	// Set the message status.
	if ( $message_status ) {
		bboss_groups_update_groupmeta( $group->id, 'message_status', $message_status );
	}

	// Added subgroup members to the parents groups when hierarchies and restriction enabled.
	if (
		! empty( $parent_id ) &&
		$old_parent !== $parent_id &&
		true === bboss_enable_group_hierarchies() &&
		true === bboss_enable_group_restrict_invites()
	) {
		$parents = bboss_get_parent_group_ids( $group->id );
		bboss_groups_add_subgroup_members( $group->id, $parents );
	}

	bboss_groups_update_groupmeta( $group->id, 'last_activity', bboss_core_current_time() );

	/**
	 * Fires after the update of a groups settings.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param int $id ID of the group that was updated.
	 */
	do_action( 'groups_settings_updated', $group->id );

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_edit_group_settings' ) && ! function_exists( 'groups_edit_group_settings' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_edit_group_settings()}.
	 *
	 * @deprecated Use bboss_groups_edit_group_settings() instead.
	 */
	function groups_edit_group_settings( $group_id, $enable_forum, $status, $invite_status = false, $activity_feed_status = false, $parent_id = false, $media_status = false, $document_status = false, $video_status = false, $album_status = false, $message_status = false ) {
		return bboss_groups_edit_group_settings( $group_id, $enable_forum, $status, $invite_status, $activity_feed_status, $parent_id, $media_status, $document_status, $video_status, $album_status, $message_status );
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete a group and all of its associated metadata.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $group_id ID of the group to delete.
 * @return bool True on success, false on failure.
 */
function bboss_groups_delete_group( $group_id ) {

	/**
	 * Fires before the deletion of a group.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param int $group_id ID of the group to be deleted.
	 */
	do_action( 'groups_before_delete_group', $group_id );

	// Get the group object.
	$group = bboss_groups_get_group( $group_id );

	// Bail if group cannot be deleted.
	if ( ! $group->delete() ) {
		return false;
	}

	// Remove all outstanding invites for this group.
	bboss_groups_delete_all_group_invites( $group_id );

	/**
	 * Fires after the deletion of a group.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param int $group_id ID of the group that was deleted.
	 */
	do_action( 'groups_delete_group', $group_id );

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_delete_group' ) && ! function_exists( 'groups_delete_group' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_delete_group()}.
	 *
	 * @deprecated Use bboss_groups_delete_group() instead.
	 */
	function groups_delete_group( $group_id ) {
		return bboss_groups_delete_group( $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check a group status (eg 'private') against the whitelist of registered statuses.
 *
 * @since BuddyPress 1.1.0
 *
 * @param string $status Status to check.
 * @return bool True if status is allowed, otherwise false.
 */
function bboss_groups_is_valid_status( $status ) {
	$bp = bboss();

	return in_array( $status, (array) $bp->groups->valid_status );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_is_valid_status' ) && ! function_exists( 'groups_is_valid_status' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_is_valid_status()}.
	 *
	 * @deprecated Use bboss_groups_is_valid_status() instead.
	 */
	function groups_is_valid_status( $status ) {
		return bboss_groups_is_valid_status( $status );
	}
}
// @bbwt-com-end compat-layer


/**
 * Provide a unique, sanitized version of a group slug.
 *
 * @since BuddyPress 1.0.0
 *
 * @param string $slug Group slug to check.
 * @return string $slug A unique and sanitized slug.
 */
function bboss_groups_check_slug( $slug ) {
	$bp = bboss();

	// First, make the proposed slug work in a URL.
	$slug = sanitize_title( $slug );

	if ( 'wp' == substr( $slug, 0, 2 ) ) {
		$slug = substr( $slug, 2, strlen( $slug ) - 2 );
	}

	if ( in_array( $slug, (array) $bp->groups->forbidden_names ) ) {
		$slug = $slug . '-' . wp_rand();
	}

	if ( BBoss_Groups_Group::check_slug( $slug ) ) {
		do {
			$slug = $slug . '-' . wp_rand();
		} while ( BBoss_Groups_Group::check_slug( $slug ) );
	}

	return $slug;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_check_slug' ) && ! function_exists( 'groups_check_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_check_slug()}.
	 *
	 * @deprecated Use bboss_groups_check_slug() instead.
	 */
	function groups_check_slug( $slug ) {
		return bboss_groups_check_slug( $slug );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get a group slug by its ID.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $group_id The numeric ID of the group.
 * @return string The group's slug.
 */
function bboss_groups_get_slug( $group_id ) {
	$group = bboss_groups_get_group( $group_id );
	return ! empty( $group->slug ) ? $group->slug : '';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_slug' ) && ! function_exists( 'groups_get_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_slug()}.
	 *
	 * @deprecated Use bboss_groups_get_slug() instead.
	 */
	function groups_get_slug( $group_id ) {
		return bboss_groups_get_slug( $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get a group ID by its slug.
 *
 * @since BuddyPress 1.6.0
 *
 * @param string $group_slug The group's slug.
 * @return int|null The group ID on success; null on failure.
 */
function bboss_groups_get_id( $group_slug ) {
	return BBoss_Groups_Group::group_exists( $group_slug );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_id' ) && ! function_exists( 'groups_get_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_id()}.
	 *
	 * @deprecated Use bboss_groups_get_id() instead.
	 */
	function groups_get_id( $group_slug ) {
		return bboss_groups_get_id( $group_slug );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get a group ID by checking against old (not currently active) slugs.
 *
 * @since BuddyPress 2.9.0
 *
 * @param string $group_slug The group's slug.
 * @return int|null The group ID on success; null on failure.
 */
function bboss_groups_get_id_by_previous_slug( $group_slug ) {
	return BBoss_Groups_Group::get_id_by_previous_slug( $group_slug );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_id_by_previous_slug' ) && ! function_exists( 'groups_get_id_by_previous_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_id_by_previous_slug()}.
	 *
	 * @deprecated Use bboss_groups_get_id_by_previous_slug() instead.
	 */
	function groups_get_id_by_previous_slug( $group_slug ) {
		return bboss_groups_get_id_by_previous_slug( $group_slug );
	}
}
// @bbwt-com-end compat-layer


/** User Actions **************************************************************/

/**
 * Remove a user from a group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $group_id ID of the group.
 * @param int $user_id  Optional. ID of the user. Defaults to the currently
 *                      logged-in user.
 * @return bool True on success, false on failure.
 */
function bboss_groups_leave_group( $group_id, $user_id = 0 ) {

	if ( empty( $user_id ) ) {
		$user_id = bboss_loggedin_user_id();
	}

	// Don't let single admins leave the group.
	if ( count( bboss_groups_get_group_admins( $group_id ) ) < 2 ) {
		if ( bboss_groups_is_user_admin( $user_id, $group_id ) ) {
			bboss_core_add_message( __( 'This group must have at least one organizer.', 'buddyboss' ), 'error' );
			return false;
		}
	}

	if ( ! BBoss_Groups_Member::delete( $user_id, $group_id ) ) {
		return false;
	}

	// If group restrict invites is enabled and any member left parent group then also remove from all child groups.
	if (
		! empty( $group_id ) &&
		true === bboss_enable_group_hierarchies() &&
		true === bboss_enable_group_restrict_invites() ) {
		$groups = bboss_get_descendent_groups( $group_id, $user_id );
		if ( ! empty( $groups ) ) {
			foreach ( $groups as $group ) {
				if ( $group->is_member ) {
					bboss_groups_leave_group( $group->id, $user_id );
				}
			}
		}
	}

	bboss_core_add_message( __( 'You successfully left the group.', 'buddyboss' ) );

	/**
	 * Fires after a user leaves a group.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param int $group_id ID of the group.
	 * @param int $user_id  ID of the user leaving the group.
	 */
	do_action( 'groups_leave_group', $group_id, $user_id );

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_leave_group' ) && ! function_exists( 'groups_leave_group' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_leave_group()}.
	 *
	 * @deprecated Use bboss_groups_leave_group() instead.
	 */
	function groups_leave_group( $group_id, $user_id = 0 ) {
		return bboss_groups_leave_group( $group_id, $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add a user to a group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $group_id ID of the group.
 * @param int $user_id  Optional. ID of the user. Defaults to the currently
 *                      logged-in user.
 * @return bool True on success, false on failure.
 */
function bboss_groups_join_group( $group_id, $user_id = 0 ) {

	if ( empty( $user_id ) ) {
		$user_id = bboss_loggedin_user_id();
	}

	// Check if the user has an outstanding invite. If so, delete it.
	if ( bboss_groups_check_user_has_invite( $user_id, $group_id ) ) {
		bboss_groups_delete_invite( $user_id, $group_id );
	}

	// Check if the user has an outstanding request. If so, delete it.
	if ( bboss_groups_check_for_membership_request( $user_id, $group_id ) ) {
		bboss_groups_delete_membership_request( false, $user_id, $group_id );
	}

	// User is already a member, just return true.
	if ( bboss_groups_is_user_member( $user_id, $group_id ) ) {
		return true;
	}

	$new_member                = new BBoss_Groups_Member();
	$new_member->group_id      = $group_id;
	$new_member->user_id       = $user_id;
	$new_member->inviter_id    = 0;
	$new_member->is_admin      = 0;
	$new_member->user_title    = '';
	$new_member->date_modified = bboss_core_current_time();
	$new_member->is_confirmed  = 1;

	if ( ! $new_member->save() ) {
		return false;
	}

	$bp = bboss();

	if ( ! isset( $bp->groups->current_group ) || ! $bp->groups->current_group || $group_id != $bp->groups->current_group->id ) {
		$group = bboss_groups_get_group( $group_id );
	} else {
		$group = $bp->groups->current_group;
	}

	// Tracking join a public group.
	if ( 'public' === $group->status ) {
		bboss_groups_update_membermeta( $new_member->id, 'joined_date', bboss_core_current_time() );
	} elseif ( ! empty( $_POST['bp-groups-new-members'] ) && in_array( $group->status, array( 'private', 'hidden' ), true ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only reads a flag; groups_join_group() is an API function and the nonce is checked by the caller that handles the request (BB_Admin_Groups_Ajax sets this flag after its own nonce check).
		bboss_groups_update_membermeta( $new_member->id, 'joined_date', bboss_core_current_time() );
	}

	// Add meta when user added from the backend.
	if ( ! empty( $_POST['bp-groups-new-members'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only reads a flag; groups_join_group() is an API function and the nonce is checked by the caller that handles the request (BB_Admin_Groups_Ajax sets this flag after its own nonce check).
		bboss_groups_update_membermeta( $new_member->id, 'joined_from', 'admin' );
	}

	/**
	 * Apply filter to modified value to record group activity for group join.
	 *
	 * @since BuddyBoss 2.6.10
	 *
	 * @param bool $value Allow record activity.
	 */
	$allow_record_activity = (bool) apply_filters( 'bb_group_join_groups_record_activity', true );
	// Record this in activity feeds.
	if ( bboss_is_active( 'activity' ) && true === $allow_record_activity ) {
		bboss_groups_record_activity(
			array(
				'type'    => 'joined_group',
				'item_id' => $group_id,
				'user_id' => $user_id,
			)
		);
	}

	/**
	 * Fires after a user joins a group.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param int $group_id ID of the group.
	 * @param int $user_id  ID of the user joining the group.
	 */
	do_action( 'groups_join_group', $group_id, $user_id );

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_join_group' ) && ! function_exists( 'groups_join_group' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_join_group()}.
	 *
	 * @deprecated Use bboss_groups_join_group() instead.
	 */
	function groups_join_group( $group_id, $user_id = 0 ) {
		return bboss_groups_join_group( $group_id, $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Update the last_activity meta value for a given group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $group_id Optional. The ID of the group whose last_activity is
 *                      being updated. Default: the current group's ID.
 * @return false|null False on failure.
 */
function bboss_groups_update_last_activity( $group_id = 0 ) {

	if ( empty( $group_id ) ) {
		$group_id = bboss()->groups->current_group->id;
	}

	if ( empty( $group_id ) ) {
		return false;
	}

	bboss_groups_update_groupmeta( $group_id, 'last_activity', bboss_core_current_time() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_update_last_activity' ) && ! function_exists( 'groups_update_last_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_update_last_activity()}.
	 *
	 * @deprecated Use bboss_groups_update_last_activity() instead.
	 */
	function groups_update_last_activity( $group_id = 0 ) {
		return bboss_groups_update_last_activity( $group_id );
	}
}
// @bbwt-com-end compat-layer

add_action( 'groups_join_group', 'groups_update_last_activity' );
add_action( 'groups_leave_group', 'groups_update_last_activity' );
add_action( 'groups_created_group', 'groups_update_last_activity' );

/** General Group Functions ***************************************************/

/**
 * Get a list of group administrators.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $group_id ID of the group.
 * @return array Info about group admins (user_id + date_modified).
 */
function bboss_groups_get_group_admins( $group_id ) {
	return BBoss_Groups_Member::get_group_administrator_ids( $group_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_group_admins' ) && ! function_exists( 'groups_get_group_admins' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_group_admins()}.
	 *
	 * @deprecated Use bboss_groups_get_group_admins() instead.
	 */
	function groups_get_group_admins( $group_id ) {
		return bboss_groups_get_group_admins( $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get a list of group moderators.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $group_id ID of the group.
 * @return array Info about group admins (user_id + date_modified).
 */
function bboss_groups_get_group_mods( $group_id ) {
	return BBoss_Groups_Member::get_group_moderator_ids( $group_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_group_mods' ) && ! function_exists( 'groups_get_group_mods' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_group_mods()}.
	 *
	 * @deprecated Use bboss_groups_get_group_mods() instead.
	 */
	function groups_get_group_mods( $group_id ) {
		return bboss_groups_get_group_mods( $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Fetch the members of a group.
 *
 * Since BuddyPress 1.8, a procedural wrapper for BBoss_Group_Member_Query.
 * Previously called BBoss_Groups_Member::get_all_for_group().
 *
 * To use the legacy query, filter 'bp_use_legacy_group_member_query',
 * returning true.
 *
 * @since BuddyPress 1.0.0
 * @since BuddyPress 3.0.0 $group_id now supports multiple values. Only works if legacy query is not
 *              in use.
 *
 * @param array $args {
 *     An array of optional arguments.
 *     @type int|array|string $group_id            ID of the group to limit results to. Also accepts multiple values
 *                                                 either as an array or as a comma-delimited string.
 *     @type int              $page                Page of results to be queried. Default: 1.
 *     @type int              $per_page            Number of items to return per page of results. Default: 20.
 *     @type int              $max                 Optional. Max number of items to return.
 *     @type array            $exclude             Optional. Array of user IDs to exclude.
 *     @type bool|int         $exclude_admins_mods True (or 1) to exclude admins and mods from results. Default: 1.
 *     @type bool|int         $exclude_banned      True (or 1) to exclude banned users from results. Default: 1.
 *     @type array            $group_role          Optional. Array of group roles to include.
 *     @type string           $search_terms        Optional. Filter results by a search string.
 *     @type string           $type                Optional. Sort the order of results. 'last_joined', 'first_joined', or
 *                                                 any of the $type params available in {@link BBoss_User_Query}. Default:
 *                                                 'last_joined'.
 * }
 * @return false|array Multi-d array of 'members' list and 'count'.
 */
function bboss_groups_get_group_members( $args = array() ) {
	static $cache = array();

	$function_args = func_get_args();

	// Backward compatibility with old method of passing arguments.
	if ( ! is_array( $args ) || count( $function_args ) > 1 ) {
		/* translators: 1: method name, 2: file path. */
		_deprecated_argument( __METHOD__, '2.0.0', sprintf( esc_html__( 'Arguments passed to %1$s should be in an associative array. See the inline documentation at %2$s for more details.', 'buddyboss' ), __METHOD__, __FILE__ ) );

		$old_args_keys = array(
			0 => 'group_id',
			1 => 'per_page',
			2 => 'page',
			3 => 'exclude_admins_mods',
			4 => 'exclude_banned',
			5 => 'exclude',
			6 => 'group_role',
		);

		$args = bboss_core_parse_args_array( $old_args_keys, $function_args );
	}

	$r = bboss_parse_args(
		$args,
		array(
			'group_id'            => bboss_get_current_group_id(),
			'per_page'            => false,
			'page'                => false,
			'exclude_admins_mods' => true,
			'exclude_banned'      => true,
			'exclude'             => false,
			'group_role'          => array(),
			'search_terms'        => false,
			'type'                => 'last_joined',
			'xprofile_query'      => false,
			'populate_extras'     => true,
		),
		'groups_get_group_members'
	);

	// For legacy users. Use of BP_Groups_Member::get_all_for_group() is deprecated.
	if ( apply_filters( 'bp_use_legacy_group_member_query', false, __FUNCTION__, $function_args ) ) {
		$retval = BBoss_Groups_Member::get_all_for_group( $r['group_id'], $r['per_page'], $r['page'], $r['exclude_admins_mods'], $r['exclude_banned'], $r['exclude'] );
	} else {

		// Both exclude_admins_mods and exclude_banned are legacy arguments.
		// Convert to group_role.
		if ( empty( $r['group_role'] ) ) {
			$r['group_role'] = array( 'member' );

			if ( ! $r['exclude_admins_mods'] ) {
				$r['group_role'][] = 'mod';
				$r['group_role'][] = 'admin';
			}

			if ( ! $r['exclude_banned'] ) {
				$r['group_role'][] = 'banned';
			}
		}

		$group_member_args = array(
			'group_id'        => $r['group_id'],
			'per_page'        => $r['per_page'],
			'page'            => $r['page'],
			'group_role'      => $r['group_role'],
			'exclude'         => $r['exclude'],
			'search_terms'    => $r['search_terms'],
			'type'            => $r['type'],
			'xprofile_query'  => $r['xprofile_query'],
			'populate_extras' => $r['populate_extras'],
		);

		$cache_key = 'bp_groups_get_group_members_' . md5( maybe_serialize( $group_member_args ) );
		if ( ! isset( $cache[ $cache_key ] ) ) {
			// Perform the group member query (extends BP_User_Query).
			$members = new BBoss_Group_Member_Query( $group_member_args );

			$cache[ $cache_key ] = $members;
		} else {
			$members = $cache[ $cache_key ];
		}

		// Structure the return value as expected by the template functions.
		$retval = array(
			'members' => array_values( $members->results ),
			'count'   => $members->total_users,
		);
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_group_members' ) && ! function_exists( 'groups_get_group_members' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_group_members()}.
	 *
	 * @deprecated Use bboss_groups_get_group_members() instead.
	 */
	function groups_get_group_members( $args = array() ) {
		return bboss_groups_get_group_members( ...func_get_args() );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the member count for a group.
 *
 * @since BuddyPress 1.2.3
 *
 * @param int $group_id Group ID.
 * @return int Count of confirmed members for the group.
 */
function bboss_groups_get_total_member_count( $group_id ) {
	return BBoss_Groups_Group::get_total_member_count( $group_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_total_member_count' ) && ! function_exists( 'groups_get_total_member_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_total_member_count()}.
	 *
	 * @deprecated Use bboss_groups_get_total_member_count() instead.
	 */
	function groups_get_total_member_count( $group_id ) {
		return bboss_groups_get_total_member_count( $group_id );
	}
}
// @bbwt-com-end compat-layer


/** Group Fetching, Filtering & Searching  ************************************/

/**
 * Get a collection of groups, based on the parameters passed.
 *
 * @since BuddyPress 1.2.0
 * @since BuddyPress 2.6.0 Added `$group_type`, `$group_type__in`, and `$group_type__not_in` parameters.
 * @since BuddyPress 2.7.0 Added `$update_admin_cache` and `$parent_id` parameters.
 * @since BuddyPress 10.0.0 Added `$date_query` parameter.
 * @since BuddyBoss 2.3.90 Added `$date_query` parameter.
 *
 * @param array|string $args {
 *     Array of arguments. Supports all arguments of
 *     {@link BBoss_Groups_Group::get()}. Where the default values differ, they
 *     have been described here.
 *     @type int $per_page Default: 20.
 *     @type int $page Default: 1.
 * }
 * @return array See {@link BBoss_Groups_Group::get()}.
 */
function bboss_groups_get_groups( $args = '' ) {

	$defaults = array(
		'type'               => false,          // Active, newest, alphabetical, random, popular.
		'order'              => 'DESC',         // 'ASC' or 'DESC'
		'orderby'            => 'date_created', // date_created, last_activity, total_member_count, name, random, meta_id.
		'user_id'            => false,          // Pass a user_id to limit to only groups that this user is a member of.
		'creator_id'         => false,          // Pass a creator_id to limit to only groups which created by creator_id.
		'include'            => false,          // Only include these specific groups (group_ids).
		'exclude'            => false,          // Do not include these specific groups (group_ids).
		'parent_id'          => null,           // Get groups that are children of the specified group(s).
		'slug'               => array(),        // Find a group or groups by slug.
		'search_terms'       => false,          // Limit to groups that match these search terms.
		'search_columns'     => array(),        // Select which columns to search.
		'group_type'         => '',             // Array or comma-separated list of group types to limit results to.
		'group_type__in'     => '',             // Array or comma-separated list of group types to limit results to.
		'group_type__not_in' => '',             // Array or comma-separated list of group types that will be excluded from results.
		'meta_query'         => false,          // Filter by groupmeta. See WP_Meta_Query for syntax.
		'date_query'         => false,          // Filter by group last activity date. See WP_Date_Query for syntax.
		'show_hidden'        => false,          // Show hidden groups to non-admins.
		'status'             => array(),        // Array or comma-separated list of group statuses to limit results to.
		'per_page'           => 20,             // The number of results to return per page.
		'page'               => 1,              // The page to return if limiting per page.
		'update_meta_cache'  => true,           // Pre-fetch groupmeta for queried groups.
		'update_admin_cache' => false,
		'fields'             => 'all',          // Return BP_Groups_Group objects or a list of ids.
		'moderation_query'   => 'false',        // Remove moderation query.
	);

	$r = bboss_parse_args( $args, $defaults, 'groups_get_groups' );

	$groups = BBoss_Groups_Group::get(
		array(
			'type'               => $r['type'],
			'user_id'            => $r['user_id'],
			'creator_id'         => $r['creator_id'],
			'include'            => $r['include'],
			'exclude'            => $r['exclude'],
			'slug'               => $r['slug'],
			'parent_id'          => $r['parent_id'],
			'search_terms'       => $r['search_terms'],
			'search_columns'     => $r['search_columns'],
			'group_type'         => $r['group_type'],
			'group_type__in'     => $r['group_type__in'],
			'group_type__not_in' => $r['group_type__not_in'],
			'meta_query'         => $r['meta_query'],
			'date_query'         => $r['date_query'],
			'show_hidden'        => $r['show_hidden'],
			'status'             => $r['status'],
			'per_page'           => $r['per_page'],
			'page'               => $r['page'],
			'update_meta_cache'  => $r['update_meta_cache'],
			'update_admin_cache' => $r['update_admin_cache'],
			'order'              => $r['order'],
			'orderby'            => $r['orderby'],
			'fields'             => $r['fields'],
			'moderation_query'   => $r['moderation_query'],
		)
	);

	/**
	 * Filters the collection of groups based on parsed parameters.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param BBoss_Groups_Group $groups Object of found groups based on parameters.
	 *                                Passed by reference.
	 * @param array           $r      Array of parsed arguments used for group query.
	 *                                Passed by reference.
	 */
	return apply_filters_ref_array( 'groups_get_groups', array( &$groups, &$r ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_groups' ) && ! function_exists( 'groups_get_groups' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_groups()}.
	 *
	 * @deprecated Use bboss_groups_get_groups() instead.
	 */
	function groups_get_groups( $args = '' ) {
		return bboss_groups_get_groups( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the total group count for the site.
 *
 * @since BuddyPress 1.2.0
 *
 * @return int
 */
function bboss_groups_get_total_group_count() {
	add_filter( 'bp_ajax_querystring', 'bp_group_object_template_results_groups_all_scope', 20, 2 );
	bboss_has_groups( bboss_ajax_querystring( 'groups' ) );
	$count = $GLOBALS['groups_template']->total_group_count;
	remove_filter( 'bp_ajax_querystring', 'bp_group_object_template_results_groups_all_scope', 20, 2 );

	return $count;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_total_group_count' ) && ! function_exists( 'groups_get_total_group_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_total_group_count()}.
	 *
	 * @deprecated Use bboss_groups_get_total_group_count() instead.
	 */
	function groups_get_total_group_count() {
		return bboss_groups_get_total_group_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Object template results members group all scope.
 *
 * @since BuddyBoss 1.2.10
 */
function bboss_group_object_template_results_groups_all_scope( $querystring, $object ) {
	if ( 'groups' !== $object ) {
		return $querystring;
	}

	$querystring             = bboss_parse_args( $querystring );
	$querystring['scope']    = 'all';
	$querystring['page']     = 1;
	$querystring['per_page'] = '1';
	$querystring['user_id']  = 0;

	if ( true === (bool) bboss_enable_group_hide_subgroups() ) {
		$querystring['parent_id'] = 0;
	}

	return http_build_query( $querystring );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_object_template_results_groups_all_scope' ) && ! function_exists( 'bp_group_object_template_results_groups_all_scope' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_object_template_results_groups_all_scope()}.
	 *
	 * @deprecated Use bboss_group_object_template_results_groups_all_scope() instead.
	 */
	function bp_group_object_template_results_groups_all_scope( $querystring, $object ) {
		return bboss_group_object_template_results_groups_all_scope( $querystring, $object );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the IDs of the groups of which a specified user is a member.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $user_id  ID of the user.
 * @param int $pag_num  Optional. Max number of results to return.
 *                      Default: false (no limit).
 * @param int $pag_page Optional. Page offset of results to return.
 *                      Default: false (no limit).
 * @return array {
 *     @type array $groups Array of groups returned by paginated query.
 *     @type int   $total Count of groups matching query.
 * }
 */
function bboss_groups_get_user_groups( $user_id = 0, $pag_num = 0, $pag_page = 0 ) {

	if ( empty( $user_id ) ) {
		$user_id = bboss_displayed_user_id();
	}

	return BBoss_Groups_Member::get_group_ids( $user_id, $pag_num, $pag_page );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_user_groups' ) && ! function_exists( 'groups_get_user_groups' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_user_groups()}.
	 *
	 * @deprecated Use bboss_groups_get_user_groups() instead.
	 */
	function groups_get_user_groups( $user_id = 0, $pag_num = 0, $pag_page = 0 ) {
		return bboss_groups_get_user_groups( $user_id, $pag_num, $pag_page );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get a list of groups of which the specified user is a member.
 *
 * Get a list of the groups to which this member belongs,
 * filtered by group membership status and role.
 * Usage examples: Used with no arguments specified,
 *
 *    bp_get_user_groups( bboss_loggedin_user_id() );
 *
 * returns an array of the groups in which the logged-in user
 * is an unpromoted member. To fetch an array of all groups that
 * the current user belongs to, in any membership role,
 * member, moderator or administrator, use
 *
 *    bp_get_user_groups( $user_id, array(
 *        'is_admin' => null,
 *        'is_mod' => null,
 *    ) );
 *
 * @since BuddyPress 2.6.0
 *
 * @param int       $user_id ID of the user.
 * @param array     $args {
 *         Array of optional args.
 *     @param bool|null $is_confirmed Whether to return only confirmed memberships. Pass `null` to disable this
 *                                    filter. Default: true.
 *     @param bool|null $is_banned    Whether to return only banned memberships. Pass `null` to disable this filter.
 *                                    Default: false.
 *     @param bool|null $is_admin     Whether to return only admin memberships. Pass `null` to disable this filter.
 *                                    Default: false.
 *     @param bool|null $is_mod       Whether to return only mod memberships. Pass `null` to disable this filter.
 *                                    Default: false.
 *     @param bool|null $invite_sent  Whether to return only memberships with 'invite_sent'. Pass `null` to disable
 *                                    this filter. Default: false.
 *     @param string    $orderby      Field to order by. Accepts 'id' (membership ID), 'group_id', 'date_modified'.
 *                                    Default: 'group_id'.
 *     @param string    $order        Sort order. Accepts 'ASC' or 'DESC'. Default: 'ASC'.
 * }
 * @return array Array of matching group memberships, keyed by group ID.
 */
function bboss_get_user_groups( $user_id, $args = array() ) {
	$r = bboss_parse_args(
		$args,
		array(
			'is_confirmed' => true,
			'is_banned'    => false,
			'is_admin'     => false,
			'is_mod'       => false,
			'invite_sent'  => null,
			'orderby'      => 'group_id',
			'order'        => 'ASC',
		),
		'get_user_groups'
	);

	$user_id = intval( $user_id );

	// Do not process if no user_id.
	if ( 0 === $user_id ) {
		return array();
	}

	$membership_ids = wp_cache_get( $user_id, 'bp_groups_memberships_for_user' );
	if ( false === $membership_ids ) {
		$membership_ids = BBoss_Groups_Member::get_membership_ids_for_user( $user_id );
		wp_cache_set( $user_id, $membership_ids, 'bp_groups_memberships_for_user' );
	}

	// Prime the membership cache.
	$uncached_membership_ids = bboss_get_non_cached_ids( $membership_ids, 'bp_groups_memberships' );
	if ( ! empty( $uncached_membership_ids ) ) {
		$uncached_memberships = BBoss_Groups_Member::get_memberships_by_id( $uncached_membership_ids );

		foreach ( $uncached_memberships as $uncached_membership ) {
			wp_cache_set( $uncached_membership->id, $uncached_membership, 'bp_groups_memberships' );
		}
	}

	// Prime the invitations- and requests-as-memberships cache.
	$invitation_ids = array();
	if ( true !== $r['is_confirmed'] || false !== $r['invite_sent'] ) {
		$invitation_ids = bboss_groups_get_invites(
			array(
				'user_id'     => $user_id,
				'invite_sent' => 'all',
				'type'        => 'all',
				'fields'      => 'ids',
			)
		);

		// Prime the invitations cache.
		$uncached_invitation_ids = bboss_get_non_cached_ids( $invitation_ids, 'bp_groups_invitations_as_memberships' );
		if ( $uncached_invitation_ids ) {
			$uncached_invitations = bboss_groups_get_invites(
				array(
					'id'          => $uncached_invitation_ids,
					'invite_sent' => 'all',
					'type'        => 'all',
				)
			);
			foreach ( $uncached_invitations as $uncached_invitation ) {
				// Reshape the result as a membership db entry.
				$invitation                = new StdClass();
				$invitation->id            = $uncached_invitation->id;
				$invitation->group_id      = $uncached_invitation->item_id;
				$invitation->user_id       = $uncached_invitation->user_id;
				$invitation->inviter_id    = $uncached_invitation->inviter_id;
				$invitation->is_admin      = false;
				$invitation->is_mod        = false;
				$invitation->user_title    = '';
				$invitation->date_modified = $uncached_invitation->date_modified;
				$invitation->comments      = $uncached_invitation->content;
				$invitation->is_confirmed  = false;
				$invitation->is_banned     = false;
				$invitation->invite_sent   = $uncached_invitation->invite_sent;
				wp_cache_set( $uncached_invitation->id, $invitation, 'bp_groups_invitations_as_memberships' );
			}
		}
	}

	// Assemble filter array for use in `wp_list_filter()`.
	$filters = wp_array_slice_assoc( $r, array( 'is_confirmed', 'is_banned', 'is_admin', 'is_mod', 'invite_sent' ) );
	foreach ( $filters as $filter_name => $filter_value ) {
		if ( is_null( $filter_value ) ) {
			unset( $filters[ $filter_name ] );
		}
	}

	// Populate group membership array from cache, and normalize.
	$groups    = array();
	$int_keys  = array( 'id', 'group_id', 'user_id', 'inviter_id' );
	$bool_keys = array( 'is_admin', 'is_mod', 'is_confirmed', 'is_banned', 'invite_sent' );
	foreach ( $membership_ids as $membership_id ) {
		$membership = wp_cache_get( $membership_id, 'bp_groups_memberships' );

		// Sanity check.
		if ( ! isset( $membership->group_id ) ) {
			continue;
		}

		// Integer values.
		foreach ( $int_keys as $index ) {
			$membership->{$index} = intval( $membership->{$index} );
		}

		// Boolean values.
		foreach ( $bool_keys as $index ) {
			$membership->{$index} = (bool) $membership->{$index};
		}

		foreach ( $filters as $filter_name => $filter_value ) {
			if ( ! isset( $membership->{$filter_name} ) || $filter_value != $membership->{$filter_name} ) {
				continue 2;
			}
		}

		$group_id = (int) $membership->group_id;

		$groups[ $group_id ] = $membership;
	}

	// Populate group invitations array from cache, and normalize.
	foreach ( $invitation_ids as $invitation_id ) {
		$invitation = wp_cache_get( $invitation_id, 'bp_groups_invitations_as_memberships' );

		// Sanity check.
		if ( ! isset( $invitation->group_id ) ) {
			continue;
		}

		// Integer values.
		foreach ( $int_keys as $index ) {
			$invitation->{$index} = intval( $invitation->{$index} );
		}

		// Boolean values.
		foreach ( $bool_keys as $index ) {
			$invitation->{$index} = (bool) $invitation->{$index};
		}

		foreach ( $filters as $filter_name => $filter_value ) {
			if ( ! isset( $invitation->{$filter_name} ) || $filter_value != $invitation->{$filter_name} ) {
				continue 2;
			}
		}

		$group_id = (int) $invitation->group_id;

		$groups[ $group_id ] = $invitation;
	}

	// By default, results are ordered by membership id.
	if ( 'group_id' === $r['orderby'] ) {
		ksort( $groups );
	} elseif ( in_array( $r['orderby'], array( 'id', 'date_modified' ) ) ) {
		$groups = bboss_sort_by_key( $groups, $r['orderby'] );
	}

	// By default, results are ordered ASC.
	if ( 'DESC' === strtoupper( $r['order'] ) ) {
		// `true` to preserve keys.
		$groups = array_reverse( $groups, true );
	}

	return $groups;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_user_groups' ) && ! function_exists( 'bp_get_user_groups' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_user_groups()}.
	 *
	 * @deprecated Use bboss_get_user_groups() instead.
	 */
	function bp_get_user_groups( $user_id, $args = array() ) {
		return bboss_get_user_groups( $user_id, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the count of groups of which the specified user is a member.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $user_id Optional. Default: ID of the displayed user.
 * @return int Group count.
 */
function bboss_groups_total_groups_for_user( $user_id = 0 ) {

	if ( empty( $user_id ) ) {
		$user_id = ( bboss_displayed_user_id() ) ? bboss_displayed_user_id() : bboss_loggedin_user_id();
	}

	$count = wp_cache_get( 'bp_total_groups_for_user_' . $user_id, 'bp' );

	if ( false === $count ) {
		$count = BBoss_Groups_Member::total_group_count( $user_id );
		wp_cache_set( 'bp_total_groups_for_user_' . $user_id, $count, 'bp' );
	}

	return (int) $count;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_total_groups_for_user' ) && ! function_exists( 'groups_total_groups_for_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_total_groups_for_user()}.
	 *
	 * @deprecated Use bboss_groups_total_groups_for_user() instead.
	 */
	function groups_total_groups_for_user( $user_id = 0 ) {
		return bboss_groups_total_groups_for_user( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the BBoss_Groups_Group object corresponding to the current group.
 *
 * @since BuddyPress 1.5.0
 *
 * @return BBoss_Groups_Group The current group object.
 */
function bboss_groups_get_current_group() {
	$bp = bboss();

	$current_group = isset( $bp->groups->current_group )
		? $bp->groups->current_group
		: false;

	/**
	 * Filters the BBoss_Groups_Group object corresponding to the current group.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param BBoss_Groups_Group $current_group Current BBoss_Groups_Group object.
	 */
	return apply_filters( 'groups_get_current_group', $current_group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_current_group' ) && ! function_exists( 'groups_get_current_group' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_current_group()}.
	 *
	 * @deprecated Use bboss_groups_get_current_group() instead.
	 */
	function groups_get_current_group() {
		return bboss_groups_get_current_group();
	}
}
// @bbwt-com-end compat-layer


/** Group Avatars *************************************************************/

/**
 * Generate the avatar upload directory path for a given group.
 *
 * @since BuddyPress 1.1.0
 *
 * @param int $group_id Optional. ID of the group. Default: ID of the current group.
 * @return string
 */
function bboss_groups_avatar_upload_dir( $group_id = 0 ) {

	if ( empty( $group_id ) ) {
		$group_id = bboss_get_current_group_id();
	}

	$directory = 'group-avatars';
	$path      = bboss_core_avatar_upload_path() . '/' . $directory . '/' . $group_id;
	$newbdir   = $path;
	$newurl    = bboss_core_avatar_url() . '/' . $directory . '/' . $group_id;
	$newburl   = $newurl;
	$newsubdir = '/' . $directory . '/' . $group_id;

	/**
	 * Filters the avatar upload directory path for a given group.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param array $value Array of parts related to the groups avatar upload directory.
	 */
	return apply_filters(
		'groups_avatar_upload_dir',
		array(
			'path'    => $path,
			'url'     => $newurl,
			'subdir'  => $newsubdir,
			'basedir' => $newbdir,
			'baseurl' => $newburl,
			'error'   => false,
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_avatar_upload_dir' ) && ! function_exists( 'groups_avatar_upload_dir' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_avatar_upload_dir()}.
	 *
	 * @deprecated Use bboss_groups_avatar_upload_dir() instead.
	 */
	function groups_avatar_upload_dir( $group_id = 0 ) {
		return bboss_groups_avatar_upload_dir( $group_id );
	}
}
// @bbwt-com-end compat-layer


/** Group Member Status Checks ************************************************/

/**
 * Get the Group roles.
 *
 * @since BuddyBoss 1.3.5
 *
 * @return array The list of Group role objects.
 */

function bboss_groups_get_group_roles() {
	return array(
		'admin'  => (object) array(
			'id'           => 'admin',
			'name'         => __( 'Organizer', 'buddyboss' ),
			'is_admin'     => true,
			'is_banned'    => false,
			'is_confirmed' => true,
			'is_mod'       => false,
		),
		'mod'    => (object) array(
			'id'           => 'mod',
			'name'         => __( 'Moderator', 'buddyboss' ),
			'is_admin'     => false,
			'is_banned'    => false,
			'is_confirmed' => true,
			'is_mod'       => true,
		),
		'member' => (object) array(
			'id'           => 'member',
			'name'         => __( 'Member', 'buddyboss' ),
			'is_admin'     => false,
			'is_banned'    => false,
			'is_confirmed' => true,
			'is_mod'       => false,
		),
		'banned' => (object) array(
			'id'           => 'banned',
			'name'         => __( 'Banned', 'buddyboss' ),
			'is_admin'     => false,
			'is_banned'    => true,
			'is_confirmed' => true,
			'is_mod'       => false,
		),
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_group_roles' ) && ! function_exists( 'bp_groups_get_group_roles' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_group_roles()}.
	 *
	 * @deprecated Use bboss_groups_get_group_roles() instead.
	 */
	function bp_groups_get_group_roles() {
		return bboss_groups_get_group_roles();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether a user is an admin of a given group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $user_id ID of the user.
 * @param int $group_id ID of the group.
 * @return int|bool ID of the membership if the user is admin, otherwise false.
 */
function bboss_groups_is_user_admin( $user_id, $group_id ) {
	$is_admin = false;

	$user_groups = bboss_get_user_groups(
		$user_id,
		array(
			'is_admin' => true,
		)
	);

	if ( isset( $user_groups[ $group_id ] ) ) {
		$is_admin = $user_groups[ $group_id ]->id;
	}

	return $is_admin;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_is_user_admin' ) && ! function_exists( 'groups_is_user_admin' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_is_user_admin()}.
	 *
	 * @deprecated Use bboss_groups_is_user_admin() instead.
	 */
	function groups_is_user_admin( $user_id, $group_id ) {
		return bboss_groups_is_user_admin( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether a user is a mod of a given group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $user_id ID of the user.
 * @param int $group_id ID of the group.
 * @return int|bool ID of the membership if the user is mod, otherwise false.
 */
function bboss_groups_is_user_mod( $user_id, $group_id ) {
	$is_mod = false;

	$user_groups = bboss_get_user_groups(
		$user_id,
		array(
			'is_mod' => true,
		)
	);

	if ( isset( $user_groups[ $group_id ] ) ) {
		$is_mod = $user_groups[ $group_id ]->id;
	}

	return $is_mod;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_is_user_mod' ) && ! function_exists( 'groups_is_user_mod' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_is_user_mod()}.
	 *
	 * @deprecated Use bboss_groups_is_user_mod() instead.
	 */
	function groups_is_user_mod( $user_id, $group_id ) {
		return bboss_groups_is_user_mod( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether a user is a member of a given group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $user_id ID of the user.
 * @param int $group_id ID of the group.
 * @return int|bool ID of the membership if the user is member, otherwise false.
 */
function bboss_groups_is_user_member( $user_id, $group_id ) {
	$is_member = false;

	$user_groups = bboss_get_user_groups(
		$user_id,
		array(
			'is_admin' => null,
			'is_mod'   => null,
		)
	);

	if ( isset( $user_groups[ $group_id ] ) ) {
		$is_member = $user_groups[ $group_id ]->id;
	}

	return $is_member;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_is_user_member' ) && ! function_exists( 'groups_is_user_member' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_is_user_member()}.
	 *
	 * @deprecated Use bboss_groups_is_user_member() instead.
	 */
	function groups_is_user_member( $user_id, $group_id ) {
		return bboss_groups_is_user_member( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether a user is allowed to post in a given group.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param int $user_id ID of the user.
 * @param int $group_id ID of the group.
 * @return bool true if the user is allowed, otherwise false.
 */
function bboss_groups_is_user_allowed_posting( $user_id, $group_id ) {
	$is_allowed = false;

	if ( ! is_user_logged_in() ) {
		return false;
	}

	// Site admins always have access.
	if ( bboss_current_user_can( 'bp_moderate' ) ) {
		return true;
	}

	if ( ! bboss_groups_is_user_member( $user_id, $group_id ) ) {
		return false;
	}

	$status   = bboss_group_get_activity_feed_status( $group_id );
	$is_admin = bboss_groups_is_user_admin( $user_id, $group_id );
	$is_mod   = bboss_groups_is_user_mod( $user_id, $group_id );

	if ( 'members' == $status ) {
		$is_allowed = true;
	} elseif ( 'mods' == $status && ( $is_mod || $is_admin ) ) {
		$is_allowed = true;
	} elseif ( 'admins' == $status && $is_admin ) {
		$is_allowed = true;
	}

	return $is_allowed;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_is_user_allowed_posting' ) && ! function_exists( 'groups_is_user_allowed_posting' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_is_user_allowed_posting()}.
	 *
	 * @deprecated Use bboss_groups_is_user_allowed_posting() instead.
	 */
	function groups_is_user_allowed_posting( $user_id, $group_id ) {
		return bboss_groups_is_user_allowed_posting( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether a user is allowed to manage media in a given group.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param int $user_id ID of the user.
 * @param int $group_id ID of the group.
 * @return bool true if the user is allowed, otherwise false.
 */
function bboss_groups_can_user_manage_media( $user_id, $group_id ) {
	$is_allowed = false;

	if ( empty( $user_id ) ) {
		return false;
	}

	if ( ! bboss_is_active( 'media' ) || ! bboss_is_group_media_support_enabled() ) {
		return false;
	}

	// Site admins always have access.
	if ( bboss_current_user_can( 'bp_moderate' ) ) {
		return true;
	}

	if ( ! bboss_groups_is_user_member( $user_id, $group_id ) ) {
		return false;
	}

	$status   = bboss_group_get_media_status( $group_id );
	$is_admin = bboss_groups_is_user_admin( $user_id, $group_id );
	$is_mod   = bboss_groups_is_user_mod( $user_id, $group_id );

	if ( 'members' == $status ) {
		$is_allowed = true;
	} elseif ( 'mods' == $status && ( $is_mod || $is_admin ) ) {
		$is_allowed = true;
	} elseif ( 'admins' == $status && $is_admin ) {
		$is_allowed = true;
	}

	return $is_allowed;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_can_user_manage_media' ) && ! function_exists( 'groups_can_user_manage_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_can_user_manage_media()}.
	 *
	 * @deprecated Use bboss_groups_can_user_manage_media() instead.
	 */
	function groups_can_user_manage_media( $user_id, $group_id ) {
		return bboss_groups_can_user_manage_media( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether a user is allowed to manage albums in a given group.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param int $user_id ID of the user.
 * @param int $group_id ID of the group.
 * @return bool true if the user is allowed, otherwise false.
 */
function bboss_groups_can_user_manage_albums( $user_id, $group_id ) {
	$is_allowed = false;

	if ( ! is_user_logged_in() ) {
		return false;
	}

	if ( ! bboss_is_active( 'media' ) || ! bboss_is_group_albums_support_enabled() ) {
		return false;
	}

	// Site admins always have access.
	if ( bboss_current_user_can( 'bp_moderate' ) ) {
		return true;
	}

	if ( ! bboss_groups_is_user_member( $user_id, $group_id ) ) {
		return false;
	}

	$status   = bboss_group_get_album_status( $group_id );
	$is_admin = bboss_groups_is_user_admin( $user_id, $group_id );
	$is_mod   = bboss_groups_is_user_mod( $user_id, $group_id );

	if ( 'members' == $status ) {
		$is_allowed = true;
	} elseif ( 'mods' == $status && ( $is_mod || $is_admin ) ) {
		$is_allowed = true;
	} elseif ( 'admins' == $status && $is_admin ) {
		$is_allowed = true;
	}

	return $is_allowed;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_can_user_manage_albums' ) && ! function_exists( 'groups_can_user_manage_albums' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_can_user_manage_albums()}.
	 *
	 * @deprecated Use bboss_groups_can_user_manage_albums() instead.
	 */
	function groups_can_user_manage_albums( $user_id, $group_id ) {
		return bboss_groups_can_user_manage_albums( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether a user is banned from a given group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $user_id  ID of the user.
 * @param int $group_id ID of the group.
 * @return int|bool ID of the membership if the user is banned, otherwise false.
 */
function bboss_groups_is_user_banned( $user_id, $group_id ) {
	$is_banned = false;

	$user_groups = bboss_get_user_groups(
		$user_id,
		array(
			'is_confirmed' => null,
			'is_banned'    => true,
		)
	);

	if ( isset( $user_groups[ $group_id ] ) ) {
		$is_banned = $user_groups[ $group_id ]->id;
	}

	return $is_banned;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_is_user_banned' ) && ! function_exists( 'groups_is_user_banned' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_is_user_banned()}.
	 *
	 * @deprecated Use bboss_groups_is_user_banned() instead.
	 */
	function groups_is_user_banned( $user_id, $group_id ) {
		return bboss_groups_is_user_banned( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether a user has an outstanding invitation to a group.
 *
 * @since BuddyPress 2.6.0
 * @since BuddyPress 5.0.0 Added $type parameter.
 *
 * @param int    $user_id  ID of the user.
 * @param int    $group_id ID of the group.
 * @param string $type     If 'sent', results are limited to those invitations
 *                         that have actually been sent (non-draft).
 *                         Possible values: 'sent', 'draft', or 'all' Default: 'sent'.
 * @return int|bool ID of the membership if the user is invited, otherwise false.
 */
function bboss_groups_is_user_invited( $user_id, $group_id, $type = 'sent' ) {
	return bboss_groups_check_has_invite_from_user( $user_id, $group_id, false, $type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_is_user_invited' ) && ! function_exists( 'groups_is_user_invited' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_is_user_invited()}.
	 *
	 * @deprecated Use bboss_groups_is_user_invited() instead.
	 */
	function groups_is_user_invited( $user_id, $group_id, $type = 'sent' ) {
		return bboss_groups_is_user_invited( $user_id, $group_id, $type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether a user has a pending membership request for a group.
 *
 * @since BuddyPress 2.6.0
 *
 * @param int $user_id ID of the user.
 * @param int $group_id ID of the group.
 * @return int|bool ID of the membership if the user is pending, otherwise false.
 */
function bboss_groups_is_user_pending( $user_id, $group_id ) {
	if ( empty( $user_id ) || empty( $group_id ) ) {
		return false;
	}

	$args          = array(
		'user_id' => $user_id,
		'item_id' => $group_id,
	);
	$invites_class = new BBoss_Groups_Invitation_Manager();

	return $invites_class->request_exists( $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_is_user_pending' ) && ! function_exists( 'groups_is_user_pending' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_is_user_pending()}.
	 *
	 * @deprecated Use bboss_groups_is_user_pending() instead.
	 */
	function groups_is_user_pending( $user_id, $group_id ) {
		return bboss_groups_is_user_pending( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the specified user the creator of the group?
 *
 * @since BuddyPress 1.2.6
 *
 * @param int $user_id ID of the user.
 * @param int $group_id ID of the group.
 * @return int|null
 */
function bboss_groups_is_user_creator( $user_id, $group_id ) {
	return BBoss_Groups_Member::check_is_creator( $user_id, $group_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_is_user_creator' ) && ! function_exists( 'groups_is_user_creator' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_is_user_creator()}.
	 *
	 * @deprecated Use bboss_groups_is_user_creator() instead.
	 */
	function groups_is_user_creator( $user_id, $group_id ) {
		return bboss_groups_is_user_creator( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/** Group Activity Posting ****************************************************/

/**
 * Post an Activity status update affiliated with a group.
 *
 * @since BuddyPress 1.2.0
 * @since BuddyPress 2.6.0 Added 'error_type' parameter to $args.
 * @since BuddyBoss 3.1.0 Added 'post_title_cleared' parameter to $args.
 *
 * @param array|string $args {
 *     Array of arguments.
 *     @type int    $content            ID of the activity to edit.
 *     @type string $content            The content of the update.
 *     @type string $post_title         Optional. The activity post title. Default: empty.
 *     @type bool   $post_title_cleared Optional. Whether the user explicitly cleared an
 *                                      optional post title while editing. When true, an
 *                                      empty title is saved instead of falling back to the
 *                                      previously stored title. Default: false.
 *     @type int    $user_id            Optional. ID of the user posting the update. Default:
 *                                      ID of the logged-in user.
 *     @type int    $group_id           Optional. ID of the group to be affiliated with the
 *                                      update. Default: ID of the current group.
 * }
 * @return WP_Error|bool|int Returns the ID of the new activity item on success, or false on failure.
 */
function bboss_groups_post_update( $args = '' ) {
	if ( ! bboss_is_active( 'activity' ) ) {
		return false;
	}

	$bp = bboss();

	$r = bboss_parse_args(
		$args,
		array(
			'id'                 => false,
			'post_title'         => false,
			'post_title_cleared' => false,
			'title_required'     => function_exists( 'bboss_is_activity_post_title_enabled' ) ? bboss_is_activity_post_title_enabled() : false,
			'content'            => false,
			'user_id'            => bboss_loggedin_user_id(),
			'group_id'           => 0,
			'privacy'            => 'public',
			'error_type'         => 'bool',
			'status'             => bboss_get_activity_published_status(),
			'recorded_time'      => bboss_core_current_time(),
		),
		'groups_post_update'
	);
	extract( $r, EXTR_SKIP );

	if ( empty( $group_id ) && ! empty( $bp->groups->current_group->id ) ) {
		$group_id = $bp->groups->current_group->id;
	}

	if ( // empty( $content ) || !strlen( trim( $content ) ) ||
		 empty( $user_id ) ||
		 empty( $group_id )
	) {
		return false;
	}

	$bp->groups->current_group = bboss_groups_get_group( $group_id );

	// Be sure the user is a member of the group before posting.
	if ( ! bboss_current_user_can( 'bp_moderate' ) && ! bboss_groups_is_user_member( $user_id, $group_id ) && ! bboss_groups_is_user_allowed_posting( $user_id, $group_id ) ) {
		return false;
	}

	// Record this in activity feeds.
	$activity_content = $content;

	/**
	 * Filters the action for the new group activity update.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $activity_action The new group activity update.
	 */
	$action = apply_filters( 'groups_activity_new_update_action', '' );

	/**
	 * Filters the content for the new group activity update.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $activity_content The content of the update.
	 */
	$content_filtered = apply_filters( 'groups_activity_new_update_content', $activity_content );

	/**
	 * Filters the post title for the new group activity update.
	 *
	 * @since BuddyBoss 2.13.0
	 *
	 * @param string $post_title The post title of the update.
	 */
	$post_title_filtered = apply_filters( 'bb_groups_activity_new_update_post_title', $post_title );

	$record_args = array(
		'id'             => $id,
		'user_id'        => $user_id,
		'action'         => $action,
		'post_title'     => $post_title_filtered,
		'title_required' => $r['title_required'],
		'content'        => $content_filtered,
		'type'           => 'activity_update',
		'item_id'        => $group_id,
		'privacy'        => $privacy,
		'error_type'     => $error_type,
		'status'         => $status,
		'recorded_time'  => $recorded_time,
	);
	if ( ! empty( $r['post_title_cleared'] ) ) {
		$record_args['post_title_cleared'] = true;
	}
	$activity_id = bboss_groups_record_activity( $record_args );

	bboss_groups_update_groupmeta( $group_id, 'last_activity', bboss_core_current_time() );

	/**
	 * Fires after posting of an Activity status update affiliated with a group.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $content     The content of the update.
	 * @param int    $user_id     ID of the user posting the update.
	 * @param int    $group_id    ID of the group being posted to.
	 * @param bool   $activity_id Whether or not the activity recording succeeded.
	 */
	do_action( 'bp_groups_posted_update', $content, $user_id, $group_id, $activity_id );

	return $activity_id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_post_update' ) && ! function_exists( 'groups_post_update' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_post_update()}.
	 *
	 * @deprecated Use bboss_groups_post_update() instead.
	 */
	function groups_post_update( $args = '' ) {
		return bboss_groups_post_update( $args );
	}
}
// @bbwt-com-end compat-layer


/** Group Invitations *********************************************************/

/**
 * Get IDs of users with outstanding invites to a given group from a specified user.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int               $user_id ID of the invited user.
 * @param int|bool          $limit   Limit to restrict to.
 * @param int|bool          $page    Optional. Page offset of results to return.
 * @param string|array|bool $exclude Array of comma-separated list of group IDs
 *                                   to exclude from results.
 * @return array {
 *     @type array $groups Array of groups returned by paginated query.
 *     @type int   $total  Count of groups matching query.
 * }
 */
function bboss_groups_get_invites_for_user( $user_id = 0, $limit = false, $page = false, $exclude = false ) {
	if ( empty( $user_id ) ) {
		$user_id = bboss_loggedin_user_id();
	}

	$group_ids = bboss_groups_get_invited_to_group_ids( $user_id );

	// Remove excluded groups.
	if ( $exclude ) {
		$group_ids = array_diff( $group_ids, wp_parse_id_list( $exclude ) );
	}

	// Avoid passing an empty array.
	if ( ! $group_ids ) {
		$group_ids = array( 0 );
	}

	// Get a filtered list of groups.
	$args   = array(
		'include'     => $group_ids,
		'show_hidden' => true,
		'per_page'    => $limit,
		'page'        => $page,
	);
	$groups = bboss_groups_get_groups( $args );

	return array(
		'groups' => $groups['groups'],
		'total'  => bboss_groups_get_invite_count_for_user( $user_id ),
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_invites_for_user' ) && ! function_exists( 'groups_get_invites_for_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_invites_for_user()}.
	 *
	 * @deprecated Use bboss_groups_get_invites_for_user() instead.
	 */
	function groups_get_invites_for_user( $user_id = 0, $limit = false, $page = false, $exclude = false ) {
		return bboss_groups_get_invites_for_user( $user_id, $limit, $page, $exclude );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the total group invite count for a user.
 *
 * @since BuddyPress 2.0.0
 *
 * @param int $user_id The user ID.
 * @return int
 */
function bboss_groups_get_invite_count_for_user( $user_id = 0 ) {
	if ( empty( $user_id ) ) {
		$user_id = bboss_loggedin_user_id();
	}

	return count( bboss_groups_get_invited_to_group_ids( $user_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_invite_count_for_user' ) && ! function_exists( 'groups_get_invite_count_for_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_invite_count_for_user()}.
	 *
	 * @deprecated Use bboss_groups_get_invite_count_for_user() instead.
	 */
	function groups_get_invite_count_for_user( $user_id = 0 ) {
		return bboss_groups_get_invite_count_for_user( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get an array of group IDs to which a user is invited.
 *
 * @since BuddyBoss 1.3.5
 * @since BuddyPress 5.0.0
 *
 * @param int $user_id The user ID.
 *
 * @return array Array of group IDs.
 */
function bboss_groups_get_invited_to_group_ids( $user_id = 0 ) {
	if ( empty( $user_id ) ) {
		$user_id = bboss_loggedin_user_id();
	}

	$group_ids = bboss_groups_get_invites(
		array(
			'user_id'     => $user_id,
			'invite_sent' => 'sent',
			'fields'      => 'item_ids',
		)
	);

	return array_unique( $group_ids );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_invited_to_group_ids' ) && ! function_exists( 'groups_get_invited_to_group_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_invited_to_group_ids()}.
	 *
	 * @deprecated Use bboss_groups_get_invited_to_group_ids() instead.
	 */
	function groups_get_invited_to_group_ids( $user_id = 0 ) {
		return bboss_groups_get_invited_to_group_ids( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Invite a user to a group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param array|string $args {
 *     Array of arguments.
 *     @type int    $user_id       ID of the user being invited.
 *     @type int    $group_id      ID of the group to which the user is being invited.
 *     @type int    $inviter_id    Optional. ID of the inviting user. Default:
 *                                 ID of the logged-in user.
 *     @type string $date_modified Optional. Modified date for the invitation.
 *                                 Default: current date/time.
 *     @type string $content       Optional. Message to invitee.
 *     @type bool   $send_invite   Optional. Whether the invitation should be
 *                                 sent now. Default: false.
 * }
 * @return bool True on success, false on failure.
 */
function bboss_groups_invite_user( $args = '' ) {
	$r = bboss_parse_args(
		$args,
		array(
			'user_id'       => false,
			'group_id'      => false,
			'inviter_id'    => bboss_loggedin_user_id(),
			'date_modified' => bboss_core_current_time(),
			'content'       => '',
			'send_invite'   => 0,
		),
		'groups_invite_user'
	);

	$inv_args = array(
		'user_id'       => $r['user_id'],
		'item_id'       => $r['group_id'],
		'inviter_id'    => $r['inviter_id'],
		'date_modified' => $r['date_modified'],
		'content'       => $r['content'],
		'send_invite'   => $r['send_invite'],
	);

	// Create the unsent invitation.
	$invites_class = new BBoss_Groups_Invitation_Manager();
	$created       = $invites_class->add_invitation( $inv_args );

	// Tracking group invite.
	bboss_invitation_add_invitemeta( $created, 'invited_date', bboss_core_current_time() );

	/**
	 * Fires after the creation of a new group invite.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param array    $r       Array of parsed arguments for the group invite.
	 * @param int|bool $created The ID of the invitation or false if it couldn't be created.
	 */
	do_action( 'groups_invite_user', $r, $created );

	return $created;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_invite_user' ) && ! function_exists( 'groups_invite_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_invite_user()}.
	 *
	 * @deprecated Use bboss_groups_invite_user() instead.
	 */
	function groups_invite_user( $args = '' ) {
		return bboss_groups_invite_user( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Uninvite a user from a group.
 *
 * Functionally, this is equivalent to removing a user from a group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $user_id  ID of the user.
 * @param int $group_id ID of the group.
 * @param int $inviter_id ID of the inviter.
 * @return bool True on success, false on failure.
 */
function bboss_groups_uninvite_user( $user_id, $group_id, $inviter_id = false ) {
	if ( empty( $user_id ) || empty( $group_id ) ) {
		return false;
	}

	$invites_class = new BBoss_Groups_Invitation_Manager();
	$success       = $invites_class->delete(
		array(
			'user_id'    => $user_id,
			'item_id'    => $group_id,
			'inviter_id' => $inviter_id,
		)
	);

	if ( $success ) {
		/**
		 * Fires after uninviting a user from a group.
		 *
		 * @since BuddyPress 1.0.0
		 * @since BuddyPress 2.7.0 Added $inviter_id parameter
		 *
		 * @param int $group_id    ID of the group being uninvited from.
		 * @param int $user_id     ID of the user being uninvited.
		 * @param int $inviter_id  ID of the inviter.
		 */
		do_action( 'groups_uninvite_user', $group_id, $user_id, $inviter_id );
	}

	return $success;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_uninvite_user' ) && ! function_exists( 'groups_uninvite_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_uninvite_user()}.
	 *
	 * @deprecated Use bboss_groups_uninvite_user() instead.
	 */
	function groups_uninvite_user( $user_id, $group_id, $inviter_id = false ) {
		return bboss_groups_uninvite_user( $user_id, $group_id, $inviter_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Process the acceptance of a group invitation.
 *
 * Returns true if a user is already a member of the group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $user_id  ID of the user.
 * @param int $group_id ID of the group.
 * @return bool True when the user is a member of the group, otherwise false.
 */
function bboss_groups_accept_invite( $user_id, $group_id ) {

	$invites_class = new BBoss_Groups_Invitation_Manager();
	$args          = array(
		'user_id'     => $user_id,
		'item_id'     => $group_id,
		'invite_sent' => 'sent',
	);

	return $invites_class->accept_invitation( $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_accept_invite' ) && ! function_exists( 'groups_accept_invite' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_accept_invite()}.
	 *
	 * @deprecated Use bboss_groups_accept_invite() instead.
	 */
	function groups_accept_invite( $user_id, $group_id ) {
		return bboss_groups_accept_invite( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Reject a group invitation.
 *
 * @since BuddyPress 1.0.0
 * @since BuddyPress 5.0.0 The $inviter_id arg was added.
 *
 * @param int $user_id    ID of the user.
 * @param int $group_id   ID of the group.
 * @param int $inviter_id ID of the inviter.
 *
 * @return bool True on success, false on failure.
 */
function bboss_groups_reject_invite( $user_id, $group_id, $inviter_id = false ) {
	if ( empty( $user_id ) || empty( $group_id ) ) {
		return false;
	}

	$invites_class = new BBoss_Groups_Invitation_Manager();
	$success       = $invites_class->delete(
		array(
			'user_id'    => $user_id,
			'item_id'    => $group_id,
			'inviter_id' => $inviter_id,
		)
	);

	/**
	 * Fires after a user rejects a group invitation.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 5.0.0 The $inviter_id arg was added.
	 *
	 * @param int $user_id    ID of the user rejecting the invite.
	 * @param int $group_id   ID of the group being rejected.
	 * @param int $inviter_id ID of the inviter.
	 */
	do_action( 'groups_reject_invite', $user_id, $group_id, $inviter_id );

	return $success;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_reject_invite' ) && ! function_exists( 'groups_reject_invite' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_reject_invite()}.
	 *
	 * @deprecated Use bboss_groups_reject_invite() instead.
	 */
	function groups_reject_invite( $user_id, $group_id, $inviter_id = false ) {
		return bboss_groups_reject_invite( $user_id, $group_id, $inviter_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete a group invitation.
 *
 * @since BuddyPress 1.0.0
 * @since BuddyPress 5.0.0 The $inviter_id arg was added.
 *
 * @param int $user_id  ID of the invited user.
 * @param int $group_id ID of the group.
 * @param int $inviter_id ID of the inviter.
 *
 * @return bool True on success, false on failure.
 */
function bboss_groups_delete_invite( $user_id, $group_id, $inviter_id = false ) {
	if ( empty( $user_id ) || empty( $group_id ) ) {
		return false;
	}

	$invites_class = new BBoss_Groups_Invitation_Manager();
	$success       = $invites_class->delete(
		array(
			'user_id'    => $user_id,
			'item_id'    => $group_id,
			'inviter_id' => $inviter_id,
		)
	);

	/**
	 * Fires after the deletion of a group invitation.
	 *
	 * @since BuddyPress 1.9.0
	 * @since BuddyPress 5.0.0 The $inviter_id arg was added.
	 *
	 * @param int $user_id  ID of the user whose invitation is being deleted.
	 * @param int $group_id ID of the group whose invitation is being deleted.
	 * @param int $inviter_id ID of the inviter.
	 */
	do_action( 'groups_delete_invite', $user_id, $group_id, $inviter_id );

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_delete_invite' ) && ! function_exists( 'groups_delete_invite' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_delete_invite()}.
	 *
	 * @deprecated Use bboss_groups_delete_invite() instead.
	 */
	function groups_delete_invite( $user_id, $group_id, $inviter_id = false ) {
		return bboss_groups_delete_invite( $user_id, $group_id, $inviter_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Send all pending invites by a single user to a specific group.
 *
 * @since BuddyPress 1.0.0
 * @since BuddyPress 5.0.0 Parameters changed to associative array.
 *
 * @param array $args {
 *     An array of optional arguments.
 *     @type int    $user_id       ID of the invited user.
 *     @type string $invitee_email Email address of the invited user, if not a member of the site.
 *     @type string $group_id      ID of the group or an array of group IDs.
 *     @type string $inviter_id    ID of the user extending the invitation.
 *     @type bool   $force_resend  Whether to resend the email & notification if one has already been sent.
 * }
 */
function bboss_groups_send_invites( $args = array() ) {

	$function_args = func_get_args();

	// Backward compatibility with old method of passing arguments.
	if ( ! is_array( $args ) || count( $function_args ) > 1 ) {
		/* translators: 1: method name, 2: file path. */
		_deprecated_argument( __METHOD__, '1.3.5', sprintf( esc_html__( 'Arguments passed to %1$s should be in an associative array. See the inline documentation at %2$s for more details.', 'buddyboss' ), __METHOD__, __FILE__ ) );

		$old_args_keys = array(
			0 => 'inviter_id',
			1 => 'group_id',
		);

		$args = bboss_core_parse_args_array( $old_args_keys, $function_args );
	}

	$r = bboss_parse_args(
		$args,
		array(
			'user_id'       => false,
			'invitee_email' => '',
			'group_id'      => 0,
			'inviter_id'    => bboss_loggedin_user_id(),
			'force_resend'  => false,
		),
		'groups_send_invitation'
	);

	$args = array(
		'user_id'       => $r['user_id'],
		'invitee_email' => $r['invitee_email'],
		'item_id'       => $r['group_id'],
		'inviter_id'    => $r['inviter_id'],
	);

	/*
	 * We will generally only want to fetch unsent invitations.
	 * If force_resend is true, then we need to fetch both sent and draft invites.
	 */
	if ( $r['force_resend'] ) {
		$args['invite_sent'] = 'all';
	} else {
		$args['invite_sent'] = 'draft';
	}

	$invites = bboss_groups_get_invites( $args );

	$invited_users = array();

	$invites_class = new BBoss_Groups_Invitation_Manager();
	foreach ( $invites as $invite ) {
		$invited_users[] = $invite->user_id;
		$invites_class->send_invitation_by_id( $invite->id );
	}

	/**
	 * Fires after the sending of invites for a group.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.5.0 Added $user_id to passed parameters.
	 *
	 * @param int   $group_id      ID of the group who's being invited to.
	 * @param array $invited_users Array of users being invited to the group.
	 * @param int   $user_id       ID of the inviting user.
	 */
	do_action( 'groups_send_invites', $r['group_id'], $invited_users, $r['inviter_id'] );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_send_invites' ) && ! function_exists( 'groups_send_invites' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_send_invites()}.
	 *
	 * @deprecated Use bboss_groups_send_invites() instead.
	 */
	function groups_send_invites( $args = array() ) {
		return bboss_groups_send_invites( ...func_get_args() );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get IDs of users with outstanding invites to a given group from a specified user.
 *
 * @since BuddyPress 1.0.0
 * @since BuddyPress 2.9.0 Added $sent as a parameter.
 *
 * @param  int      $user_id  ID of the inviting user.
 * @param  int      $group_id ID of the group.
 * @param  int|null $sent     Query for a specific invite sent status. If 0, this will query for users
 *                            that haven't had an invite sent to them yet. If 1, this will query for
 *                            users that have had an invite sent to them. If null, no invite status will
 *                            queried. Default: null.
 * @return array    IDs of users who have been invited to the group by the user but have not
 *                  yet accepted.
 */
function bboss_groups_get_invites_for_group( $user_id, $group_id, $sent = null ) {
	return BBoss_Groups_Group::get_invites( $user_id, $group_id, $sent );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_invites_for_group' ) && ! function_exists( 'groups_get_invites_for_group' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_invites_for_group()}.
	 *
	 * @deprecated Use bboss_groups_get_invites_for_group() instead.
	 */
	function groups_get_invites_for_group( $user_id, $group_id, $sent = null ) {
		return bboss_groups_get_invites_for_group( $user_id, $group_id, $sent );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get invitations to a given group filtered by arguments.
 *
 * @since BuddyBoss 1.3.5
 * @since BuddyPress 5.0.0
 *
 * @param int   $group_id ID of the group.
 * @param array $args     Invitation arguments.
 *                        See BBoss_Invitation::get() for list.
 *
 * @return array $invites     Matching BBoss_Invitation objects.
 */
function bboss_groups_get_invites( $args = array() ) {
	$invites_class = new BBoss_Groups_Invitation_Manager();
	return $invites_class->get_invitations( $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_invites' ) && ! function_exists( 'groups_get_invites' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_invites()}.
	 *
	 * @deprecated Use bboss_groups_get_invites() instead.
	 */
	function groups_get_invites( $args = array() ) {
		return bboss_groups_get_invites( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check to see whether a user has already been invited to a group.
 *
 * By default, the function checks for invitations that have been sent.
 * Entering 'all' as the $type parameter will return unsent invitations as
 * well (useful to make sure AJAX requests are not duplicated).
 *
 * @since BuddyPress 1.0.0
 *
 * @param int    $user_id  ID of potential group member.
 * @param int    $group_id ID of potential group.
 * @param string $type     Optional. Use 'sent' to check for sent invites,
 *                         'all' to check for all. Default: 'sent'.
 * @return int|bool ID of the membership if found, otherwise false.
 */
function bboss_groups_check_user_has_invite( $user_id, $group_id, $type = 'sent' ) {
	return bboss_groups_check_has_invite_from_user( $user_id, $group_id, false, $type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_check_user_has_invite' ) && ! function_exists( 'groups_check_user_has_invite' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_check_user_has_invite()}.
	 *
	 * @deprecated Use bboss_groups_check_user_has_invite() instead.
	 */
	function groups_check_user_has_invite( $user_id, $group_id, $type = 'sent' ) {
		return bboss_groups_check_user_has_invite( $user_id, $group_id, $type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check to see whether a user has already been invited to a group by a particular user.
 *
 * By default, the function checks for invitations that have been sent.
 * Entering 'all' as the $type parameter will return unsent invitations as
 * well (useful to make sure AJAX requests are not duplicated).
 *
 * @since BuddyBoss 1.3.5
 * @since BuddyPress 5.0.0
 *
 * @param int    $user_id    ID of potential group member.
 * @param int    $group_id   ID of potential group.
 * @param string $inviter_id Optional. Use 'sent' to check for sent invites,
 *                           'all' to check for all. Default: 'sent'.
 * @param string $type       Optional. Specify a user ID to limit to only invited from that user.
 *                           Default: 'false'.
 * @return int|bool ID of the first found membership if found, otherwise false.
 */
function bboss_groups_check_has_invite_from_user( $user_id, $group_id, $inviter_id = false, $type = 'sent' ) {
	if ( empty( $user_id ) || empty( $group_id ) ) {
		return false;
	}

	$args = array(
		'user_id'     => $user_id,
		'item_id'     => $group_id,
		'invite_sent' => 'sent',
	);
	if ( $inviter_id ) {
		$args['inviter_id'] = $inviter_id;
	}
	if ( $type === 'draft' || $type === 'all' ) {
		$args['invite_sent'] = $type;
	}

	$invites_class = new BBoss_Groups_Invitation_Manager();

	return $invites_class->invitation_exists( $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_check_has_invite_from_user' ) && ! function_exists( 'groups_check_has_invite_from_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_check_has_invite_from_user()}.
	 *
	 * @deprecated Use bboss_groups_check_has_invite_from_user() instead.
	 */
	function groups_check_has_invite_from_user( $user_id, $group_id, $inviter_id = false, $type = 'sent' ) {
		return bboss_groups_check_has_invite_from_user( $user_id, $group_id, $inviter_id, $type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete all invitations to a given group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $group_id ID of the group whose invitations are being deleted.
 * @return int|null Number of rows records deleted on success, null on failure.
 */
function bboss_groups_delete_all_group_invites( $group_id ) {
	return BBoss_Groups_Group::delete_all_invites( $group_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_delete_all_group_invites' ) && ! function_exists( 'groups_delete_all_group_invites' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_delete_all_group_invites()}.
	 *
	 * @deprecated Use bboss_groups_delete_all_group_invites() instead.
	 */
	function groups_delete_all_group_invites( $group_id ) {
		return bboss_groups_delete_all_group_invites( $group_id );
	}
}
// @bbwt-com-end compat-layer


/** Group Promotion & Banning *************************************************/

/**
 * Promote a member to a new status within a group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int    $user_id  ID of the user.
 * @param int    $group_id ID of the group.
 * @param string $status   The new status. 'mod' or 'admin'.
 * @return bool True on success, false on failure.
 */
function bboss_groups_promote_member( $user_id, $group_id, $status ) {

	if ( ! bboss_is_item_admin() ) {
		return false;
	}

	$member    = new BBoss_Groups_Member( $user_id, $group_id );
	$member_id = $member->id;

	// Don't use this action. It's deprecated as of BuddyPress 1.6.
	do_action( 'groups_premote_member', $group_id, $user_id, $status );

	/**
	 * Fires before the promotion of a user to a new status.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param int    $group_id ID of the group being promoted in.
	 * @param int    $user_id  ID of the user being promoted.
	 * @param string $status   New status being promoted to.
	 */
	do_action( 'groups_promote_member', $group_id, $user_id, $status );

	$status_updated = $member->promote( $status );

	if ( $status_updated ) {
		// Track promoted time.
		bboss_groups_add_membermeta( $member_id, 'promoted_' . $status . '_date', bboss_core_current_time() );
	}

	return $status_updated;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_promote_member' ) && ! function_exists( 'groups_promote_member' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_promote_member()}.
	 *
	 * @deprecated Use bboss_groups_promote_member() instead.
	 */
	function groups_promote_member( $user_id, $group_id, $status ) {
		return bboss_groups_promote_member( $user_id, $group_id, $status );
	}
}
// @bbwt-com-end compat-layer


/**
 * Demote a user to 'member' status within a group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $user_id  ID of the user.
 * @param int $group_id ID of the group.
 * @return bool True on success, false on failure.
 */
function bboss_groups_demote_member( $user_id, $group_id ) {

	if ( ! bboss_is_item_admin() ) {
		return false;
	}

	$member    = new BBoss_Groups_Member( $user_id, $group_id );
	$member_id = $member->id;

	/**
	 * Fires before the demotion of a user to 'member'.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param int $group_id ID of the group being demoted in.
	 * @param int $user_id  ID of the user being demoted.
	 */
	do_action( 'groups_demote_member', $group_id, $user_id );

	$status_updated = $member->demote();

	if ( $status_updated ) {
		// Track demoted time.
		bboss_groups_add_membermeta( $member_id, 'demoted_date', bboss_core_current_time() );
	}

	return $status_updated;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_demote_member' ) && ! function_exists( 'groups_demote_member' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_demote_member()}.
	 *
	 * @deprecated Use bboss_groups_demote_member() instead.
	 */
	function groups_demote_member( $user_id, $group_id ) {
		return bboss_groups_demote_member( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Ban a member from a group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $user_id  ID of the user.
 * @param int $group_id ID of the group.
 * @return bool True on success, false on failure.
 */
function bboss_groups_ban_member( $user_id, $group_id ) {

	if ( ! bboss_is_item_admin() ) {
		return false;
	}

	$member    = new BBoss_Groups_Member( $user_id, $group_id );
	$member_id = $member->id;

	/**
	 * Fires before the banning of a member from a group.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param int $group_id ID of the group being banned from.
	 * @param int $user_id  ID of the user being banned.
	 */
	do_action( 'groups_ban_member', $group_id, $user_id );

	$status_updated = $member->ban();

	if ( $status_updated ) {
		// Track banned time.
		bboss_groups_add_membermeta( $member_id, 'banned_date', bboss_core_current_time() );
	}

	return $status_updated;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_ban_member' ) && ! function_exists( 'groups_ban_member' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_ban_member()}.
	 *
	 * @deprecated Use bboss_groups_ban_member() instead.
	 */
	function groups_ban_member( $user_id, $group_id ) {
		return bboss_groups_ban_member( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Unban a member from a group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $user_id  ID of the user.
 * @param int $group_id ID of the group.
 * @return bool True on success, false on failure.
 */
function bboss_groups_unban_member( $user_id, $group_id ) {

	if ( ! bboss_is_item_admin() ) {
		return false;
	}

	$member    = new BBoss_Groups_Member( $user_id, $group_id );
	$member_id = $member->id;

	/**
	 * Fires before the unbanning of a member from a group.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param int $group_id ID of the group being unbanned from.
	 * @param int $user_id  ID of the user being unbanned.
	 */
	do_action( 'groups_unban_member', $group_id, $user_id );

	$status_updated = $member->unban();

	if ( $status_updated ) {
		// Track unbanned time.
		bboss_groups_add_membermeta( $member_id, 'unbanned_date', bboss_core_current_time() );
	}

	return $status_updated;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_unban_member' ) && ! function_exists( 'groups_unban_member' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_unban_member()}.
	 *
	 * @deprecated Use bboss_groups_unban_member() instead.
	 */
	function groups_unban_member( $user_id, $group_id ) {
		return bboss_groups_unban_member( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/** Group Removal *************************************************************/

/**
 * Remove a member from a group.
 *
 * @since BuddyPress 1.2.6
 *
 * @param int $user_id  ID of the user.
 * @param int $group_id ID of the group.
 * @return bool True on success, false on failure.
 */
function bboss_groups_remove_member( $user_id, $group_id ) {

	if ( ! bboss_is_item_admin() ) {
		return false;
	}

	$member = new BBoss_Groups_Member( $user_id, $group_id );

	/**
	 * Fires before the removal of a member from a group.
	 *
	 * @since BuddyPress 1.2.6
	 *
	 * @param int $group_id ID of the group being removed from.
	 * @param int $user_id  ID of the user being removed.
	 */
	do_action( 'groups_remove_member', $group_id, $user_id );

	return $member->remove();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_remove_member' ) && ! function_exists( 'groups_remove_member' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_remove_member()}.
	 *
	 * @deprecated Use bboss_groups_remove_member() instead.
	 */
	function groups_remove_member( $user_id, $group_id ) {
		return bboss_groups_remove_member( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/** Group Membership **********************************************************/

/**
 * Create a group membership request.
 *
 * @since BuddyPress 1.0.0
 *
 * @param array|string $args {
 *     Array of arguments.
 *     @type int    $user_id       ID of the user being invited.
 *     @type int    $group_id      ID of the group to which the user is being invited.
 *     @type string $content       Optional. Message to invitee.
 *     @type string $date_modified Optional. Modified date for the invitation.
 *                                 Default: current date/time.
 * }
 * @return bool True on success, false on failure.
 */
function bboss_groups_send_membership_request( $args = array() ) {

	$function_args = func_get_args();

	// Backward compatibility with old method of passing arguments.
	if ( ! is_array( $args ) || count( $function_args ) > 1 ) {
		/* translators: 1: method name, 2: file path. */
		_deprecated_argument( __METHOD__, '1.3.5', sprintf( esc_html__( 'Arguments passed to %1$s should be in an associative array. See the inline documentation at %2$s for more details.', 'buddyboss' ), __METHOD__, __FILE__ ) );

		$old_args_keys = array(
			0 => 'user_id',
			1 => 'group_id',
		);

		$args = bboss_core_parse_args_array( $old_args_keys, $function_args );
	}

	$r = bboss_parse_args(
		$args,
		array(
			'user_id'       => false,
			'group_id'      => false,
			'content'       => '',
			'date_modified' => bboss_core_current_time(),
		),
		'groups_send_membership_request'
	);

	$inv_args = array(
		'user_id'       => $r['user_id'],
		'item_id'       => $r['group_id'],
		'content'       => $r['content'],
		'date_modified' => $r['date_modified'],
	);

	// Check if the user is already invited - if so, simply accept invite.
	if ( bboss_groups_check_user_has_invite( $inv_args['user_id'], $inv_args['item_id'] ) ) {
		bboss_groups_accept_invite( $inv_args['user_id'], $inv_args['item_id'] );
		return true;
	} else {

		if ( true === bboss_member_type_enable_disable() && true === bboss_disable_group_type_creation() ) {

			$group_type = bboss_groups_get_group_type( $inv_args['item_id'] );

			$group_type_id = bboss_group_get_group_type_id( $group_type );

			$get_selected_member_type_join = get_post_meta( $group_type_id, '_bp_group_type_enabled_member_type_join', true );

			$get_requesting_user_member_type = bboss_get_member_type( $inv_args['user_id'] );

			if ( is_array( $get_selected_member_type_join ) && in_array( $get_requesting_user_member_type, $get_selected_member_type_join ) ) {
				bboss_groups_join_group( $inv_args['item_id'], $inv_args['user_id'] );
				return true;
			}
		}
	}

	$invites_class = new BBoss_Groups_Invitation_Manager();
	$request_id    = $invites_class->add_request( $inv_args );

	// If a new request was created, send the emails.
	if ( $request_id && is_int( $request_id ) ) {
		$invites_class->send_request_notification_by_id( $request_id );
		$admins = bboss_groups_get_group_admins( $r['group_id'] );

		// Tracking group invite.
		bboss_invitation_add_invitemeta( $request_id, 'requested_date', bboss_core_current_time() );

		/**
		 * Fires after the creation of a new membership request.
		 *
		 * @since BuddyPress 1.0.0
		 *
		 * @param int   $requesting_user_id  ID of the user requesting membership.
		 * @param array $admins              Array of group admins.
		 * @param int   $group_id            ID of the group being requested to.
		 * @param int   $request_id          ID of the request.
		 */
		do_action( 'groups_membership_requested', $r['user_id'], $admins, $r['group_id'], $request_id );

		return $request_id;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_send_membership_request' ) && ! function_exists( 'groups_send_membership_request' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_send_membership_request()}.
	 *
	 * @deprecated Use bboss_groups_send_membership_request() instead.
	 */
	function groups_send_membership_request( $args = array() ) {
		return bboss_groups_send_membership_request( ...func_get_args() );
	}
}
// @bbwt-com-end compat-layer


/**
 * Accept a pending group membership request.
 *
 * @since BuddyPress 1.0.0
 * @since BuddyPress 5.0.0 Deprecated $membership_id argument.
 *
 * @param int $membership_id Deprecated 1.3.5
 * @param int $user_id       Required. ID of the user who requested membership.
 *                           Provide this value along with $group_id to override
 *                           $membership_id.
 * @param int $group_id      Required. ID of the group to which membership is being
 *                           requested. Provide this value along with $user_id to
 *                           override $membership_id.
 * @return bool True on success, false on failure.
 */
function bboss_groups_accept_membership_request( $membership_id, $user_id = 0, $group_id = 0 ) {

	if ( ! empty( $membership_id ) ) {
		/* translators: 1: method name, 2: file path. */
		_deprecated_argument( __METHOD__, '1.3.5', sprintf( esc_html__( 'Argument `membership_id` passed to %1$s  is deprecated. See the inline documentation at %2$s for more details.', 'buddyboss' ), __METHOD__, __FILE__ ) );
	}

	if ( ! $user_id || ! $group_id ) {
		return false;
	}

	$invites_class = new BBoss_Groups_Invitation_Manager();
	$args          = array(
		'user_id' => $user_id,
		'item_id' => $group_id,
	);

	return $invites_class->accept_request( $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_accept_membership_request' ) && ! function_exists( 'groups_accept_membership_request' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_accept_membership_request()}.
	 *
	 * @deprecated Use bboss_groups_accept_membership_request() instead.
	 */
	function groups_accept_membership_request( $membership_id, $user_id = 0, $group_id = 0 ) {
		return bboss_groups_accept_membership_request( $membership_id, $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Reject a pending group membership request.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $membership_id Deprecated BuddyPress 1.3.5.
 * @param int $user_id       Optional. ID of the user who requested membership.
 *                           Provide this value along with $group_id to override
 *                           $membership_id.
 * @param int $group_id      Optional. ID of the group to which membership is being
 *                           requested. Provide this value along with $user_id to
 *                           override $membership_id.
 * @return bool True on success, false on failure.
 */
function bboss_groups_reject_membership_request( $membership_id, $user_id = 0, $group_id = 0 ) {

	if ( ! empty( $membership_id ) ) {
		/* translators: 1: method name, 2: file path. */
		_deprecated_argument( __METHOD__, '1.3.5', sprintf( esc_html__( 'Argument `membership_id` passed to %1$s  is deprecated. See the inline documentation at %2$s for more details.', 'buddyboss' ), __METHOD__, __FILE__ ) );
	}

	if ( ! bboss_groups_delete_membership_request( false, $user_id, $group_id ) ) {
		return false;
	}

	/**
	 * Fires after a group membership request has been rejected.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param int  $user_id  ID of the user who rejected membership.
	 * @param int  $group_id ID of the group that was rejected membership to.
	 * @param bool $value    If membership was accepted.
	 */
	do_action( 'groups_membership_rejected', $user_id, $group_id, false );

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_reject_membership_request' ) && ! function_exists( 'groups_reject_membership_request' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_reject_membership_request()}.
	 *
	 * @deprecated Use bboss_groups_reject_membership_request() instead.
	 */
	function groups_reject_membership_request( $membership_id, $user_id = 0, $group_id = 0 ) {
		return bboss_groups_reject_membership_request( $membership_id, $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete a pending group membership request.
 *
 * @since BuddyPress 1.2.0
 *
 * @param int $membership_id Deprecated 1.3.5
 * @param int $user_id       Optional. ID of the user who requested membership.
 *                           Provide this value along with $group_id to override
 *                           $membership_id.
 * @param int $group_id      Optional. ID of the group to which membership is being
 *                           requested. Provide this value along with $user_id to
 *                           override $membership_id.
 * @return false|BBoss_Groups_Member True on success, false on failure.
 */
function bboss_groups_delete_membership_request( $membership_id, $user_id = 0, $group_id = 0 ) {
	if ( ! empty( $membership_id ) ) {
		/* translators: 1: method name, 2: file path. */
		_deprecated_argument( __METHOD__, '1.3.5', sprintf( esc_html__( 'Argument `membership_id` passed to %1$s  is deprecated. See the inline documentation at %2$s for more details.', 'buddyboss' ), __METHOD__, __FILE__ ) );
	}

	if ( empty( $user_id ) || empty( $group_id ) ) {
		return false;
	}

	$invites_class = new BBoss_Groups_Invitation_Manager();
	$success       = $invites_class->delete_requests(
		array(
			'user_id' => $user_id,
			'item_id' => $group_id,
		)
	);

	return $success;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_delete_membership_request' ) && ! function_exists( 'groups_delete_membership_request' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_delete_membership_request()}.
	 *
	 * @deprecated Use bboss_groups_delete_membership_request() instead.
	 */
	function groups_delete_membership_request( $membership_id, $user_id = 0, $group_id = 0 ) {
		return bboss_groups_delete_membership_request( $membership_id, $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get group membership requests filtered by arguments.
 *
 * @since BuddyBoss 1.3.5
 * @since BuddyPress 5.0.0
 *
 * @param int   $group_id ID of the group.
 * @param array $args     Invitation arguments.
 *                        See BBoss_Invitation::get() for list.
 *
 * @return array $requests Matching BBoss_Invitation objects.
 */
function bboss_groups_get_requests( $args = array() ) {
	$invites_class = new BBoss_Groups_Invitation_Manager();
	return $invites_class->get_requests( $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_requests' ) && ! function_exists( 'groups_get_requests' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_requests()}.
	 *
	 * @deprecated Use bboss_groups_get_requests() instead.
	 */
	function groups_get_requests( $args = array() ) {
		return bboss_groups_get_requests( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether a user has an outstanding membership request for a given group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $user_id  ID of the user.
 * @param int $group_id ID of the group.
 * @return int|bool ID of the membership if found, otherwise false.
 */
function bboss_groups_check_for_membership_request( $user_id, $group_id ) {
	if ( empty( $user_id ) || empty( $group_id ) ) {
		return false;
	}

	$args          = array(
		'user_id' => $user_id,
		'item_id' => $group_id,
	);
	$invites_class = new BBoss_Groups_Invitation_Manager();

	return $invites_class->request_exists( $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_check_for_membership_request' ) && ! function_exists( 'groups_check_for_membership_request' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_check_for_membership_request()}.
	 *
	 * @deprecated Use bboss_groups_check_for_membership_request() instead.
	 */
	function groups_check_for_membership_request( $user_id, $group_id ) {
		return bboss_groups_check_for_membership_request( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get an array of group IDs to which a user has requested membership.
 *
 * @since BuddyBoss 1.3.5
 * @since BuddyPress 5.0.0
 *
 * @param int $user_id The user ID.
 *
 * @return array Array of group IDs.
 */
function bboss_groups_get_membership_requested_group_ids( $user_id = 0 ) {
	if ( ! $user_id ) {
		$user_id = bboss_loggedin_user_id();
	}

	$group_ids = bboss_groups_get_requests(
		array(
			'user_id' => $user_id,
			'fields'  => 'item_ids',
		)
	);

	return $group_ids;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_membership_requested_group_ids' ) && ! function_exists( 'groups_get_membership_requested_group_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_membership_requested_group_ids()}.
	 *
	 * @deprecated Use bboss_groups_get_membership_requested_group_ids() instead.
	 */
	function groups_get_membership_requested_group_ids( $user_id = 0 ) {
		return bboss_groups_get_membership_requested_group_ids( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get an array of group IDs to which a user has requested membership.
 *
 * @since BuddyBoss 1.3.5
 * @since BuddyPress 5.0.0
 *
 * @param int $user_id The user ID.
 *
 * @return array Array of group IDs.
 */
function bboss_groups_get_membership_requested_user_ids( $group_id = 0 ) {
	if ( ! $group_id ) {
		$group_id = bboss_get_current_group_id();
	}

	$requests = bboss_groups_get_requests(
		array(
			'item_id' => $group_id,
			'fields'  => 'user_ids',
		)
	);

	return $requests;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_membership_requested_user_ids' ) && ! function_exists( 'groups_get_membership_requested_user_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_membership_requested_user_ids()}.
	 *
	 * @deprecated Use bboss_groups_get_membership_requested_user_ids() instead.
	 */
	function groups_get_membership_requested_user_ids( $group_id = 0 ) {
		return bboss_groups_get_membership_requested_user_ids( $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Change all activity feed status for a group.
 *
 * @since BuddyPress 1.7.6
 *
 * @param int $group_id ID of the group.
 * @param int $status ( 1 = private, 0 = public )
 *
 * @return bool True on success, false on failure.
 */
function bboss_groups_change_all_activity_feed_status( $group_id = 0, $status = 0 ) {
	global $wpdb, $bp;

	// bail if no group_id
	if ( $group_id === 0 ) {
		return false;
	}

	$q = $wpdb->prepare( "UPDATE {$bp->activity->table_name} SET hide_sitewide = %d WHERE item_id = %d and component = 'groups' AND privacy = 'public' ", $status, $group_id );
	if ( false === $wpdb->query( $q ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $q is $wpdb->prepare()'d above ($status, $group_id as %d); table name from $bp->activity.
		return false;
	}

	/**
	 * Fires after makeing all activity feed status to private to a group.
	 *
	 * @since BuddyPress 1.7.6
	 *
	 * @param int $group_id ID of the group.
	 */
	do_action( 'bboss_groups_change_all_activity_feed_status', $status, $group_id );
	// @bbwt-com-start legacy-hook-names
	do_action( 'groups_change_all_activity_feed_status', $status, $group_id );
	// @bbwt-com-end legacy-hook-names

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_change_all_activity_feed_status' ) && ! function_exists( 'groups_change_all_activity_feed_status' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_change_all_activity_feed_status()}.
	 *
	 * @deprecated Use bboss_groups_change_all_activity_feed_status() instead.
	 */
	function groups_change_all_activity_feed_status( $group_id = 0, $status = 0 ) {
		return bboss_groups_change_all_activity_feed_status( $group_id, $status );
	}
}
// @bbwt-com-end compat-layer


/**
 * Accept all pending membership requests to a group.
 *
 * @since BuddyPress 1.0.2
 *
 * @param int $group_id ID of the group.
 * @return bool True on success, false on failure.
 */
function bboss_groups_accept_all_pending_membership_requests( $group_id = 0 ) {
	if ( ! $group_id ) {
		$group_id = bboss_get_current_group_id();
	}

	$user_ids = bboss_groups_get_membership_requested_user_ids( $group_id );

	if ( ! $user_ids ) {
		return false;
	}

	foreach ( (array) $user_ids as $user_id ) {
		bboss_groups_accept_membership_request( false, $user_id, $group_id );
	}

	/**
	 * Fires after the acceptance of all pending membership requests to a group.
	 *
	 * @since BuddyPress 1.0.2
	 *
	 * @param int $group_id ID of the group whose pending memberships were accepted.
	 */
	do_action( 'groups_accept_all_pending_membership_requests', $group_id );

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_accept_all_pending_membership_requests' ) && ! function_exists( 'groups_accept_all_pending_membership_requests' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_accept_all_pending_membership_requests()}.
	 *
	 * @deprecated Use bboss_groups_accept_all_pending_membership_requests() instead.
	 */
	function groups_accept_all_pending_membership_requests( $group_id = 0 ) {
		return bboss_groups_accept_all_pending_membership_requests( $group_id );
	}
}
// @bbwt-com-end compat-layer


/** Group Meta ****************************************************************/

/**
 * Delete metadata for a group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int         $group_id   ID of the group.
 * @param string|bool $meta_key   The key of the row to delete.
 * @param string|bool $meta_value Optional. Metadata value. If specified, only delete
 *                                metadata entries with this value.
 * @param bool        $delete_all Optional. If true, delete matching metadata entries
 *                                for all groups. Otherwise, only delete matching
 *                                metadata entries for the specified group.
 *                                Default: false.
 * @return bool True on success, false on failure.
 */
function bboss_groups_delete_groupmeta( $group_id, $meta_key = false, $meta_value = false, $delete_all = false ) {
	global $wpdb;

	// Legacy - if no meta_key is passed, delete all for the item.
	if ( empty( $meta_key ) ) {
		$table_name = bboss()->groups->table_name_groupmeta;
		$sql        = "SELECT meta_key FROM {$table_name} WHERE group_id = %d";
		$query      = $wpdb->prepare( $sql, $group_id ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql is a literal with a %d placeholder; $table_name is buddypress()->groups->table_name_groupmeta.
		$keys       = $wpdb->get_col( $query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- $query is $wpdb->prepare()'d on the previous line.

		// With no meta_key, ignore $delete_all.
		$delete_all = false;
	} else {
		$keys = array( $meta_key );
	}

	add_filter( 'query', 'bp_filter_metaid_column_name' );

	$retval = true;
	foreach ( $keys as $key ) {
		$retval = delete_metadata( 'group', $group_id, $key, $meta_value, $delete_all );
	}

	remove_filter( 'query', 'bp_filter_metaid_column_name' );

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_delete_groupmeta' ) && ! function_exists( 'groups_delete_groupmeta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_delete_groupmeta()}.
	 *
	 * @deprecated Use bboss_groups_delete_groupmeta() instead.
	 */
	function groups_delete_groupmeta( $group_id, $meta_key = false, $meta_value = false, $delete_all = false ) {
		return bboss_groups_delete_groupmeta( $group_id, $meta_key, $meta_value, $delete_all );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get a piece of group metadata.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int    $group_id ID of the group.
 * @param string $meta_key Metadata key.
 * @param bool   $single   Optional. If true, return only the first value of the
 *                         specified meta_key. This parameter has no effect if
 *                         meta_key is empty.
 * @return mixed Metadata value.
 */
function bboss_groups_get_groupmeta( $group_id, $meta_key = '', $single = true ) {
	add_filter( 'query', 'bp_filter_metaid_column_name' );
	$retval = get_metadata( 'group', $group_id, $meta_key, $single );
	remove_filter( 'query', 'bp_filter_metaid_column_name' );

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_groupmeta' ) && ! function_exists( 'groups_get_groupmeta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_groupmeta()}.
	 *
	 * @deprecated Use bboss_groups_get_groupmeta() instead.
	 */
	function groups_get_groupmeta( $group_id, $meta_key = '', $single = true ) {
		return bboss_groups_get_groupmeta( $group_id, $meta_key, $single );
	}
}
// @bbwt-com-end compat-layer


/**
 * Update a piece of group metadata.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int    $group_id   ID of the group.
 * @param string $meta_key   Metadata key.
 * @param mixed  $meta_value Value to store.
 * @param mixed  $prev_value Optional. If specified, only update existing
 *                           metadata entries with the specified value.
 *                           Otherwise, update all entries.
 * @return bool|int $retval Returns false on failure. On successful update of existing
 *                          metadata, returns true. On successful creation of new metadata,
 *                          returns the integer ID of the new metadata row.
 */
function bboss_groups_update_groupmeta( $group_id, $meta_key, $meta_value, $prev_value = '' ) {
	add_filter( 'query', 'bp_filter_metaid_column_name' );
	$retval = update_metadata( 'group', $group_id, $meta_key, $meta_value, $prev_value );
	remove_filter( 'query', 'bp_filter_metaid_column_name' );

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_update_groupmeta' ) && ! function_exists( 'groups_update_groupmeta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_update_groupmeta()}.
	 *
	 * @deprecated Use bboss_groups_update_groupmeta() instead.
	 */
	function groups_update_groupmeta( $group_id, $meta_key, $meta_value, $prev_value = '' ) {
		return bboss_groups_update_groupmeta( $group_id, $meta_key, $meta_value, $prev_value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add a piece of group metadata.
 *
 * @since BuddyPress 2.0.0
 *
 * @param int    $group_id   ID of the group.
 * @param string $meta_key   Metadata key.
 * @param mixed  $meta_value Metadata value.
 * @param bool   $unique     Optional. Whether to enforce a single metadata value
 *                           for the given key. If true, and the object already
 *                           has a value for the key, no change will be made.
 *                           Default: false.
 * @return int|bool The meta ID on successful update, false on failure.
 */
function bboss_groups_add_groupmeta( $group_id, $meta_key, $meta_value, $unique = false ) {
	add_filter( 'query', 'bp_filter_metaid_column_name' );
	$retval = add_metadata( 'group', $group_id, $meta_key, $meta_value, $unique );
	remove_filter( 'query', 'bp_filter_metaid_column_name' );

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_add_groupmeta' ) && ! function_exists( 'groups_add_groupmeta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_add_groupmeta()}.
	 *
	 * @deprecated Use bboss_groups_add_groupmeta() instead.
	 */
	function groups_add_groupmeta( $group_id, $meta_key, $meta_value, $unique = false ) {
		return bboss_groups_add_groupmeta( $group_id, $meta_key, $meta_value, $unique );
	}
}
// @bbwt-com-end compat-layer


/** Group Member Meta ****************************************************************/

/**
 * Delete metadata for a member.
 *
 * @since BuddyBoss 2.1.4
 *
 * @param int         $member_id  ID of the member.
 * @param string|bool $meta_key   The key of the row to delete.
 * @param string|bool $meta_value Optional. Metadata value. If specified, only delete
 *                                metadata entries with this value.
 * @param bool        $delete_all Optional. If true, delete matching metadata entries
 *                                for all groups. Otherwise, only delete matching
 *                                metadata entries for the specified group.
 *                                Default: false.
 *
 * @return bool True on success, false on failure.
 */
function bboss_groups_delete_membermeta( $member_id, $meta_key = false, $meta_value = false, $delete_all = false ) {
	global $wpdb;

	// Legacy - if no meta_key is passed, delete all for the item.
	if ( empty( $meta_key ) ) {
		$table_name = bboss()->groups->table_name_membermeta;
		$sql        = "SELECT meta_key FROM {$table_name} WHERE member_id = %d";
		$query      = $wpdb->prepare( $sql, $member_id ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql is a literal with a %d placeholder; $table_name is buddypress()->groups->table_name_membermeta.
		$keys       = $wpdb->get_col( $query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- $query is $wpdb->prepare()'d on the previous line.

		// With no meta_key, ignore $delete_all.
		$delete_all = false;
	} else {
		$keys = array( $meta_key );
	}

	add_filter( 'query', 'bp_filter_metaid_column_name' );

	$retval = true;
	foreach ( $keys as $key ) {
		$retval = delete_metadata( 'member', $member_id, $key, $meta_value, $delete_all );
	}

	remove_filter( 'query', 'bp_filter_metaid_column_name' );

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_delete_membermeta' ) && ! function_exists( 'groups_delete_membermeta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_delete_membermeta()}.
	 *
	 * @deprecated Use bboss_groups_delete_membermeta() instead.
	 */
	function groups_delete_membermeta( $member_id, $meta_key = false, $meta_value = false, $delete_all = false ) {
		return bboss_groups_delete_membermeta( $member_id, $meta_key, $meta_value, $delete_all );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get a piece of member metadata.
 *
 * @since BuddyBoss 2.1.4
 *
 * @param int    $member_id ID of the member.
 * @param string $meta_key  Metadata key.
 * @param bool   $single    Optional. If true, return only the first value of the
 *                          specified meta_key. This parameter has no effect if
 *                          meta_key is empty.
 *
 * @return mixed Metadata value.
 */
function bboss_groups_get_membermeta( $member_id, $meta_key = '', $single = true ) {
	add_filter( 'query', 'bp_filter_metaid_column_name' );
	$retval = get_metadata( 'member', $member_id, $meta_key, $single );
	remove_filter( 'query', 'bp_filter_metaid_column_name' );

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_membermeta' ) && ! function_exists( 'groups_get_membermeta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_membermeta()}.
	 *
	 * @deprecated Use bboss_groups_get_membermeta() instead.
	 */
	function groups_get_membermeta( $member_id, $meta_key = '', $single = true ) {
		return bboss_groups_get_membermeta( $member_id, $meta_key, $single );
	}
}
// @bbwt-com-end compat-layer


/**
 * Update a piece of member metadata.
 *
 * @since BuddyBoss 2.1.4
 *
 * @param int    $member_id  ID of the member.
 * @param string $meta_key   Metadata key.
 * @param mixed  $meta_value Value to store.
 * @param mixed  $prev_value Optional. If specified, only update existing
 *                           metadata entries with the specified value.
 *                           Otherwise, update all entries.
 *
 * @return bool|int $retval Returns false on failure. On successful update of existing
 *                          metadata, returns true. On successful creation of new metadata,
 *                          returns the integer ID of the new metadata row.
 */
function bboss_groups_update_membermeta( $member_id, $meta_key, $meta_value, $prev_value = '' ) {
	add_filter( 'query', 'bp_filter_metaid_column_name' );
	$retval = update_metadata( 'member', $member_id, $meta_key, $meta_value, $prev_value );
	remove_filter( 'query', 'bp_filter_metaid_column_name' );

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_update_membermeta' ) && ! function_exists( 'groups_update_membermeta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_update_membermeta()}.
	 *
	 * @deprecated Use bboss_groups_update_membermeta() instead.
	 */
	function groups_update_membermeta( $member_id, $meta_key, $meta_value, $prev_value = '' ) {
		return bboss_groups_update_membermeta( $member_id, $meta_key, $meta_value, $prev_value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add a piece of member metadata.
 *
 * @since BuddyBoss 2.1.4
 *
 * @param int    $member_id  ID of the member.
 * @param string $meta_key   Metadata key.
 * @param mixed  $meta_value Metadata value.
 * @param bool   $unique     Optional. Whether to enforce a single metadata value
 *                           for the given key. If true, and the object already
 *                           has a value for the key, no change will be made.
 *                           Default: false.
 *
 * @return int|bool The meta ID on successful update, false on failure.
 */
function bboss_groups_add_membermeta( $member_id, $meta_key, $meta_value, $unique = false ) {
	add_filter( 'query', 'bp_filter_metaid_column_name' );
	$retval = add_metadata( 'member', $member_id, $meta_key, $meta_value, $unique );
	remove_filter( 'query', 'bp_filter_metaid_column_name' );

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_add_membermeta' ) && ! function_exists( 'groups_add_membermeta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_add_membermeta()}.
	 *
	 * @deprecated Use bboss_groups_add_membermeta() instead.
	 */
	function groups_add_membermeta( $member_id, $meta_key, $meta_value, $unique = false ) {
		return bboss_groups_add_membermeta( $member_id, $meta_key, $meta_value, $unique );
	}
}
// @bbwt-com-end compat-layer


/** Group Cleanup Functions ***************************************************/

/**
 * Delete all group membership information for the specified user.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $user_id ID of the user.
 */
function bboss_groups_remove_data_for_user( $user_id ) {
	BBoss_Groups_Member::delete_all_for_user( $user_id );

	/**
	 * Fires after the deletion of all data for a user.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param int $user_id ID of the user whose data is being deleted.
	 */
	do_action( 'groups_remove_data_for_user', $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_remove_data_for_user' ) && ! function_exists( 'groups_remove_data_for_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_remove_data_for_user()}.
	 *
	 * @deprecated Use bboss_groups_remove_data_for_user() instead.
	 */
	function groups_remove_data_for_user( $user_id ) {
		return bboss_groups_remove_data_for_user( $user_id );
	}
}
// @bbwt-com-end compat-layer

add_action( 'wpmu_delete_user', 'groups_remove_data_for_user' );
add_action( 'delete_user', 'groups_remove_data_for_user' );
add_action( 'bp_make_spam_user', 'groups_remove_data_for_user' );

/**
 * Update orphaned child groups when the parent is deleted.
 *
 * @since BuddyPress 2.7.0
 *
 * @param BBoss_Groups_Group $group Instance of the group item being deleted.
 */
function bboss_groups_update_orphaned_groups_on_group_delete( $group ) {
	// Get child groups and set the parent to the deleted parent's parent.
	$grandparent_group_id = $group->parent_id;
	$child_args           = array(
		'parent_id'         => $group->id,
		'show_hidden'       => true,
		'per_page'          => false,
		'update_meta_cache' => false,
	);
	$children             = bboss_groups_get_groups( $child_args );
	$children             = $children['groups'];

	foreach ( $children as $cgroup ) {
		$cgroup->parent_id = $grandparent_group_id;
		$cgroup->save();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_update_orphaned_groups_on_group_delete' ) && ! function_exists( 'bp_groups_update_orphaned_groups_on_group_delete' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_update_orphaned_groups_on_group_delete()}.
	 *
	 * @deprecated Use bboss_groups_update_orphaned_groups_on_group_delete() instead.
	 */
	function bp_groups_update_orphaned_groups_on_group_delete( $group ) {
		return bboss_groups_update_orphaned_groups_on_group_delete( $group );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_groups_delete_group', 'bp_groups_update_orphaned_groups_on_group_delete', 10, 2 );

/** Group Types ***************************************************************/

/**
 * Fire the 'bp_groups_register_group_types' action.
 *
 * @since BuddyPress 2.6.0
 */
function bboss_groups_register_group_types() {
	/**
	 * Fires when it's appropriate to register group types.
	 *
	 * @since BuddyPress 2.6.0
	 */
	do_action( 'bp_groups_register_group_types' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_register_group_types' ) && ! function_exists( 'bp_groups_register_group_types' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_register_group_types()}.
	 *
	 * @deprecated Use bboss_groups_register_group_types() instead.
	 */
	function bp_groups_register_group_types() {
		return bboss_groups_register_group_types();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_register_taxonomies', 'bp_groups_register_group_types' );

/**
 * Register a group type.
 *
 * @since BuddyPress 2.6.0
 * @since BuddyPress 2.7.0 Introduce $has_directory, $show_in_create_screen, $show_in_list, and
 *              $description, $create_screen_checked as $args parameters.
 *
 * @param string $group_type Unique string identifier for the group type.
 * @param array  $args {
 *     Array of arguments describing the group type.
 *
 *     @type string|bool $has_directory         Set the slug to be used for custom group directory page. eg.
 *                                              example.com/groups/type/MY_SLUG. Default: false.
 *     @type bool        $show_in_create_screen Whether this group type is allowed to be selected on the group creation
 *                                              page. Default: false.
 *     @type bool|null   $show_in_list          Whether this group type should be shown in lists rendered by
 *                                              bboss_group_type_list(). Default: null. If $show_in_create_screen is true,
 *                                              this will default to true, unless this is set explicitly to false.
 *     @type string      $description           A short descriptive summary of what the group type is. Currently shown
 *                                              on a group's "Manage > Settings" page when selecting group types.
 *     @type bool        $create_screen_checked If $show_in_create_screen is true, whether we should have our group type
 *                                              checkbox checked by default. Handy if you want to imply that the group
 *                                              type should be enforced, but decision lies with the group creator.
 *                                              Default: false.
 *     @type array       $labels {
 *         Array of labels to use in various parts of the interface.
 *
 *         @type string $name          Default name. Should typically be plural.
 *         @type string $singular_name Singular name.
 *     }
 * }
 * @return object|WP_Error Group type object on success, WP_Error object on failure.
 */
function bboss_groups_register_group_type( $group_type, $args = array() ) {
	$bp = bboss();

	if ( isset( $bp->groups->types[ $group_type ] ) ) {
		return new WP_Error( 'bp_group_type_exists', __( 'Group type already exists.', 'buddyboss' ), $group_type );
	}

	$r = bboss_parse_args(
		$args,
		array(
			'has_directory'         => false,
			'show_in_create_screen' => false,
			'show_in_list'          => null,
			'description'           => '',
			'create_screen_checked' => false,
			'labels'                => array(),
		),
		'register_group_type'
	);

	$group_type = sanitize_key( $group_type );

	/**
	 * Filters the list of illegal group type names.
	 *
	 * - 'any' is a special pseudo-type, representing items unassociated with any group type.
	 * - 'null' is a special pseudo-type, representing users without any type.
	 * - '_none' is used internally to denote an item that should not apply to any group types.
	 *
	 * @since BuddyPress 2.6.0
	 *
	 * @param array $illegal_names Array of illegal names.
	 */
	$illegal_names = apply_filters( 'bp_group_type_illegal_names', array( 'any', 'null', '_none' ) );
	if ( in_array( $group_type, $illegal_names, true ) ) {
		return new WP_Error( 'bp_group_type_illegal_name', __( 'You may not register a group type with this name.', 'buddyboss' ), $group_type );
	}

	// Store the group type name as data in the object (not just as the array key).
	$r['name'] = $group_type;

	// Make sure the relevant labels have been filled in.
	$default_name = isset( $r['labels']['name'] ) ? $r['labels']['name'] : ucfirst( $r['name'] );
	$r['labels']  = array_merge(
		array(
			'name'          => $default_name,
			'singular_name' => $default_name,
		),
		$r['labels']
	);

	// Directory slug.
	if ( ! empty( $r['has_directory'] ) ) {
		// A string value is intepreted as the directory slug.
		if ( is_string( $r['has_directory'] ) ) {
			$directory_slug = $r['has_directory'];

			// Otherwise fall back on group type.
		} else {
			$directory_slug = $group_type;
		}

		// Sanitize for use in URLs.
		$r['directory_slug'] = sanitize_title( $directory_slug );
		$r['has_directory']  = true;
	} else {
		$r['directory_slug'] = '';
		$r['has_directory']  = false;
	}

	// Type lists.
	if ( true === $r['show_in_create_screen'] && is_null( $r['show_in_list'] ) ) {
		$r['show_in_list'] = true;
	} else {
		$r['show_in_list'] = (bool) $r['show_in_list'];
	}

	$bp->groups->types[ $group_type ] = $type = (object) $r;

	/**
	 * Fires after a group type is registered.
	 *
	 * @since BuddyPress 2.6.0
	 *
	 * @param string $group_type Group type identifier.
	 * @param object $type       Group type object.
	 */
	do_action( 'bp_groups_register_group_type', $group_type, $type );

	return $type;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_register_group_type' ) && ! function_exists( 'bp_groups_register_group_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_register_group_type()}.
	 *
	 * @deprecated Use bboss_groups_register_group_type() instead.
	 */
	function bp_groups_register_group_type( $group_type, $args = array() ) {
		return bboss_groups_register_group_type( $group_type, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get a list of all registered group type objects.
 *
 * @since BuddyPress 2.6.0
 *
 * @see bboss_groups_register_group_type() for accepted arguments.
 *
 * @param array|string $args     Optional. An array of key => value arguments to match against
 *                               the group type objects. Default empty array.
 * @param string       $output   Optional. The type of output to return. Accepts 'names'
 *                               or 'objects'. Default 'names'.
 * @param string       $operator Optional. The logical operation to perform. 'or' means only one
 *                               element from the array needs to match; 'and' means all elements
 *                               must match. Accepts 'or' or 'and'. Default 'and'.
 * @return array       $types    A list of groups type names or objects.
 */
function bboss_groups_get_group_types( $args = array(), $output = 'names', $operator = 'and' ) {
	$types = bboss()->groups->types;

	$types = wp_filter_object_list( $types, $args, $operator );

	/**
	 * Filters the array of group type objects.
	 *
	 * This filter is run before the $output filter has been applied, so that
	 * filtering functions have access to the entire group type objects.
	 *
	 * @since BuddyPress 2.6.0
	 *
	 * @param array  $types     group type objects, keyed by name.
	 * @param array  $args      Array of key=>value arguments for filtering.
	 * @param string $operator  'or' to match any of $args, 'and' to require all.
	 */
	$types = apply_filters( 'bp_groups_get_group_types', $types, $args, $operator );

	if ( 'names' === $output ) {
		$types = wp_list_pluck( $types, 'name' );
	}

	return $types;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_group_types' ) && ! function_exists( 'bp_groups_get_group_types' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_group_types()}.
	 *
	 * @deprecated Use bboss_groups_get_group_types() instead.
	 */
	function bp_groups_get_group_types( $args = array(), $output = 'names', $operator = 'and' ) {
		return bboss_groups_get_group_types( $args, $output, $operator );
	}
}
// @bbwt-com-end compat-layer


/**
 * Retrieve a group type object by name.
 *
 * @since BuddyPress 2.6.0
 *
 * @param string $group_type The name of the group type.
 * @return object A group type object.
 */
function bboss_groups_get_group_type_object( $group_type ) {
	$types = bboss_groups_get_group_types( array(), 'objects' );

	if ( empty( $types[ $group_type ] ) ) {
		return null;
	}

	return $types[ $group_type ];
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_group_type_object' ) && ! function_exists( 'bp_groups_get_group_type_object' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_group_type_object()}.
	 *
	 * @deprecated Use bboss_groups_get_group_type_object() instead.
	 */
	function bp_groups_get_group_type_object( $group_type ) {
		return bboss_groups_get_group_type_object( $group_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Set type for a group.
 *
 * @since BuddyPress 2.6.0
 * @since BuddyPress 2.7.0 $group_type parameter also accepts an array of group types now.
 *
 * @param int          $group_id   ID of the group.
 * @param string|array $group_type Group type or array of group types to set.
 * @param bool         $append     Optional. True to append this to existing types for group,
 *                                 false to replace. Default: false.
 * @return false|array $retval See bboss_set_object_terms().
 */
function bboss_groups_set_group_type( $group_id, $group_type, $append = false ) {
	// Pass an empty group type to remove group's type.
	if ( ! empty( $group_type ) && is_string( $group_type ) && ! bboss_groups_get_group_type_object( $group_type ) ) {
		return false;
	}

	// Cast as array.
	$group_type = (array) $group_type;

	// Validate group types.
	foreach ( $group_type as $type ) {
		// Remove any invalid group types.
		if ( is_null( bboss_groups_get_group_type_object( $type ) ) ) {
			unset( $group_type[ $type ] );
		}
	}

	$retval = bboss_set_object_terms( $group_id, $group_type, 'bp_group_type', $append );

	// Bust the cache if the type has been updated.
	if ( ! is_wp_error( $retval ) ) {
		wp_cache_delete( $group_id, 'bp_groups_group_type' );

		/**
		 * Fires just after a group type has been changed.
		 *
		 * @since BuddyPress 2.6.0
		 *
		 * @param int          $group_id   ID of the group whose group type has been updated.
		 * @param string|array $group_type Group type or array of group types.
		 * @param bool         $append     Whether the type is being appended to existing types.
		 */
		do_action( 'bp_groups_set_group_type', $group_id, $group_type, $append );
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_set_group_type' ) && ! function_exists( 'bp_groups_set_group_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_set_group_type()}.
	 *
	 * @deprecated Use bboss_groups_set_group_type() instead.
	 */
	function bp_groups_set_group_type( $group_id, $group_type, $append = false ) {
		return bboss_groups_set_group_type( $group_id, $group_type, $append );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get type for a group.
 *
 * @since BuddyPress 2.6.0
 *
 * @param int  $group_id ID of the group.
 * @param bool $single   Optional. Whether to return a single type string. If multiple types are found
 *                       for the group, the oldest one will be returned. Default: true.
 * @return string|array|bool On success, returns a single group type (if `$single` is true) or an array of group
 *                           types (if `$single` is false). Returns false on failure.
 */
function bboss_groups_get_group_type( $group_id, $single = true ) {
	$types = wp_cache_get( $group_id, 'bp_groups_group_type' );

	if ( false === $types ) {
		$raw_types = bboss_get_object_terms( $group_id, 'bp_group_type' );

		if ( ! is_wp_error( $raw_types ) ) {
			$types = array();

			// Only include currently registered group types.
			foreach ( $raw_types as $gtype ) {
				if ( bboss_groups_get_group_type_object( $gtype->name ) ) {
					$types[] = $gtype->name;
				}
			}

			wp_cache_set( $group_id, $types, 'bp_groups_group_type' );
		}
	}

	$type = false;
	if ( ! empty( $types ) ) {
		if ( $single ) {
			$type = end( $types );
		} else {
			$type = $types;
		}
	}

	/**
	 * Filters a groups's group type(s).
	 *
	 * @since BuddyPress 2.6.0
	 *
	 * @param string|array $type     Group type.
	 * @param int          $group_id ID of the group.
	 * @param bool         $single   Whether to return a single type string, or an array.
	 */
	return apply_filters( 'bp_groups_get_group_type', $type, $group_id, $single );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_group_type' ) && ! function_exists( 'bp_groups_get_group_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_group_type()}.
	 *
	 * @deprecated Use bboss_groups_get_group_type() instead.
	 */
	function bp_groups_get_group_type( $group_id, $single = true ) {
		return bboss_groups_get_group_type( $group_id, $single );
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove type for a group.
 *
 * @since BuddyPress 2.6.0
 *
 * @param int    $group_id   ID of the user.
 * @param string $group_type Group type.
 * @return bool|WP_Error $deleted    True on success. False or WP_Error on failure.
 */
function bboss_groups_remove_group_type( $group_id, $group_type ) {
	if ( empty( $group_type ) || ! bboss_groups_get_group_type_object( $group_type ) ) {
		return false;
	}

	// No need to continue if the group doesn't have the type.
	$existing_types = bboss_groups_get_group_type( $group_id, false );
	if ( ! in_array( $group_type, $existing_types, true ) ) {
		return false;
	}

	$deleted = bboss_remove_object_terms( $group_id, $group_type, 'bp_group_type' );

	// Bust the case, if the type has been removed.
	if ( ! is_wp_error( $deleted ) ) {
		wp_cache_delete( $group_id, 'bp_groups_group_type' );

		/**
		 * Fires just after a group's group type has been removed.
		 *
		 * @since BuddyPress 2.6.0
		 *
		 * @param int    $group      ID of the group whose group type has been removed.
		 * @param string $group_type Group type.
		 */
		do_action( 'bp_groups_remove_group_type', $group_id, $group_type );
	}

	return $deleted;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_remove_group_type' ) && ! function_exists( 'bp_groups_remove_group_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_remove_group_type()}.
	 *
	 * @deprecated Use bboss_groups_remove_group_type() instead.
	 */
	function bp_groups_remove_group_type( $group_id, $group_type ) {
		return bboss_groups_remove_group_type( $group_id, $group_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether the given group has a certain group type.
 *
 * @since BuddyPress 2.6.0
 *
 * @param  int    $group_id   ID of the group.
 * @param  string $group_type Group type.
 * @return bool   Whether the group has the give group type.
 */
function bboss_groups_has_group_type( $group_id, $group_type ) {
	if ( empty( $group_type ) || ! bboss_groups_get_group_type_object( $group_type ) ) {
		return false;
	}

	// Get all group's group types.
	$types = bboss_groups_get_group_type( $group_id, false );

	if ( ! is_array( $types ) ) {
		return false;
	}

	return in_array( $group_type, $types );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_has_group_type' ) && ! function_exists( 'bp_groups_has_group_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_has_group_type()}.
	 *
	 * @deprecated Use bboss_groups_has_group_type() instead.
	 */
	function bp_groups_has_group_type( $group_id, $group_type ) {
		return bboss_groups_has_group_type( $group_id, $group_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the "current" group type, if one is provided, in group directories.
 *
 * @since BuddyPress 2.7.0
 *
 * @return string
 */
function bboss_get_current_group_directory_type() {

	/**
	 * Filters the "current" group type, if one is provided, in group directories.
	 *
	 * @since BuddyPress 2.7.0
	 *
	 * @param string $value "Current" group type.
	 */
	return apply_filters( 'bp_get_current_group_directory_type', bboss()->groups->current_directory_type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_current_group_directory_type' ) && ! function_exists( 'bp_get_current_group_directory_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_current_group_directory_type()}.
	 *
	 * @deprecated Use bboss_get_current_group_directory_type() instead.
	 */
	function bp_get_current_group_directory_type() {
		return bboss_get_current_group_directory_type();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if this is a user's "My Groups" view? This can happen on the main directory or
 * at a user's profile (/members/username/groups/).
 *
 * @since BuddyBoss 1.0.0
 *
 * @return bool True if yes.
 */
function bboss_is_my_groups_view() {
	$retval = false;

	// Could be the user profile groups pane.
	if ( bboss_is_user_groups() ) {
		$retval = true;

		// Could be the "my groups" filter on the main directory?
	} elseif ( bboss_is_groups_directory() && ( isset( $_COOKIE['bp-groups-scope'] ) && 'personal' == sanitize_text_field( wp_unslash( $_COOKIE['bp-groups-scope'] ) ) ) ) {
		$retval = true;
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_my_groups_view' ) && ! function_exists( 'bp_is_my_groups_view' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_my_groups_view()}.
	 *
	 * @deprecated Use bboss_is_my_groups_view() instead.
	 */
	function bp_is_my_groups_view() {
		return bboss_is_my_groups_view();
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete a group's type when the group is deleted.
 *
 * @since BuddyPress 2.6.0
 *
 * @param  int $group_id ID of the group.
 * @return array|null $value    See {@see bboss_groups_set_group_type()}.
 */
function bboss_remove_group_type_on_group_delete( $group_id = 0 ) {
	bboss_groups_set_group_type( $group_id, '' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_remove_group_type_on_group_delete' ) && ! function_exists( 'bp_remove_group_type_on_group_delete' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_remove_group_type_on_group_delete()}.
	 *
	 * @deprecated Use bboss_remove_group_type_on_group_delete() instead.
	 */
	function bp_remove_group_type_on_group_delete( $group_id = 0 ) {
		return bboss_remove_group_type_on_group_delete( $group_id );
	}
}
// @bbwt-com-end compat-layer

add_action( 'groups_delete_group', 'bp_remove_group_type_on_group_delete' );

/**
 * Get the member's group role
 *
 * @since BuddyBoss 1.0.0
 *
 * @param  int $user_id ID of the user.
 * @param  int $group_id ID of the group.
 * @return string
 */
function bboss_get_user_group_role_title( $user_id = false, $group_id = false ) {

	if ( ! $user_id && ! $group_id ) {
		return '';
	}

	$role_title = '';

	if ( bboss_groups_is_user_admin( $user_id, $group_id ) ) {
		$role_title = bboss_get_group_role_label( $group_id, 'organizer_singular_label_name' );
	} elseif ( bboss_groups_is_user_mod( $user_id, $group_id ) ) {
		$role_title = bboss_get_group_role_label( $group_id, 'moderator_singular_label_name' );
	} elseif ( bboss_groups_is_user_member( $user_id, $group_id ) ) {
		$role_title = bboss_get_group_role_label( $group_id, 'member_singular_label_name' );
	}

	/**
	 * Filters member's group role title
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param string $role_title User group role title.
	 */
	return apply_filters( 'bp_get_user_group_role_title', $role_title );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_user_group_role_title' ) && ! function_exists( 'bp_get_user_group_role_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_user_group_role_title()}.
	 *
	 * @deprecated Use bboss_get_user_group_role_title() instead.
	 */
	function bp_get_user_group_role_title( $user_id = false, $group_id = false ) {
		return bboss_get_user_group_role_title( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get inviter for member's group invitation
 *
 * @since BuddyBoss 1.0.0
 *
 * @param  int $user_id ID of the user.
 * @param  int $group_id ID of the group.
 * @return array
 */
function bboss_groups_get_invited_by( $user_id = false, $group_id = false ) {
	global $groups_template;

	if ( empty( $user_id ) && bboss_displayed_user_id() ) {
		$user_id = bboss_displayed_user_id();
	}

	if ( empty( $group_id ) ) {
		$group =& $groups_template->group;
	} else {
		$group = bboss_groups_get_group( $group_id );
	}

	if ( empty( $user_id ) || empty( $group ) ) {
		return false;
	}

	// Check invitation is exists or not
	$invite_id = bboss_groups_check_user_has_invite( $user_id, $group->id );

	if ( empty( $invite_id ) ) {
		return false;
	}
	// Get invitation by id
	$member = new BBoss_Invitation( $invite_id );

	// $member = new BP_Groups_Member( $user_id, $group->id );
	$inviter = array(
		'id'            => $member->inviter_id,
		'name'          => bboss_core_get_user_displayname( $member->inviter_id ),
		'url'           => bboss_core_get_user_domain( $member->inviter_id ),
		'date_modified' => $member->date_modified,
	);

	return apply_filters( 'bp_groups_get_invited_by', $inviter, $group->id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_invited_by' ) && ! function_exists( 'bp_groups_get_invited_by' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_invited_by()}.
	 *
	 * @deprecated Use bboss_groups_get_invited_by() instead.
	 */
	function bp_groups_get_invited_by( $user_id = false, $group_id = false ) {
		return bboss_groups_get_invited_by( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get user's invite message.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param int $user_id The user ID.
 * @param int $group_id The group ID.
 * @return string invitation message.
 */
function bboss_groups_get_invite_messsage_for_user( $user_id, $group_id ) {
	global $groups_template;

	if ( empty( $user_id ) && bboss_displayed_user_id() ) {
		$user_id = bboss_displayed_user_id();
	}

	if ( empty( $group_id ) ) {
		$group =& $groups_template->group;
	} else {
		$group = bboss_groups_get_group( $group_id );
	}

	if ( empty( $user_id ) || empty( $group ) ) {
		return '';
	}

	// Check invitation is exists or not
	$invite_id = bboss_groups_check_user_has_invite( $user_id, $group->id );

	if ( empty( $invite_id ) ) {
		return '';
	}

	// Get invitation by id.
	$member = new BBoss_Invitation( $invite_id );

	$message  = $member->content;
	$group_id = $group->id;

	/**
	 * Filters will give you the invitation text.
	 *
	 * @param string $message  invitation message.
	 * @param int    $group_id group id.
	 */
	return apply_filters( 'bp_groups_get_invite_messsage_for_user', $message, $group_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_invite_messsage_for_user' ) && ! function_exists( 'bp_groups_get_invite_messsage_for_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_invite_messsage_for_user()}.
	 *
	 * @deprecated Use bboss_groups_get_invite_messsage_for_user() instead.
	 */
	function bp_groups_get_invite_messsage_for_user( $user_id, $group_id ) {
		return bboss_groups_get_invite_messsage_for_user( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Clear user's invite message.
 *
 * Message is cleared when an invite is accepted, rejected or deleted.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param int $user_id The user ID.
 * @param int $group_id The group ID.
 */
function bboss_groups_clear_invite_message_for_user( $user_id, $group_id ) {
	delete_user_meta( $user_id, 'bp_group_invite_message_' . $group_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_clear_invite_message_for_user' ) && ! function_exists( 'bp_groups_clear_invite_message_for_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_clear_invite_message_for_user()}.
	 *
	 * @deprecated Use bboss_groups_clear_invite_message_for_user() instead.
	 */
	function bp_groups_clear_invite_message_for_user( $user_id, $group_id ) {
		return bboss_groups_clear_invite_message_for_user( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer

add_action( 'groups_accept_invite', 'bp_groups_clear_invite_message_for_user', 10, 2 );
add_action( 'groups_reject_invite', 'bp_groups_clear_invite_message_for_user', 10, 2 );
add_action( 'groups_delete_invite', 'bp_groups_clear_invite_message_for_user', 10, 2 );

/**
 * Clear user's invite message on uninvite.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param int $group_id The group ID.
 * @param int $user_id The user ID.
 */
function bboss_groups_clear_invite_message_on_uninvite( $group_id, $user_id ) {
	bboss_groups_clear_invite_message_for_user( $user_id, $group_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_clear_invite_message_on_uninvite' ) && ! function_exists( 'bp_groups_clear_invite_message_on_uninvite' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_clear_invite_message_on_uninvite()}.
	 *
	 * @deprecated Use bboss_groups_clear_invite_message_on_uninvite() instead.
	 */
	function bp_groups_clear_invite_message_on_uninvite( $group_id, $user_id ) {
		return bboss_groups_clear_invite_message_on_uninvite( $group_id, $user_id );
	}
}
// @bbwt-com-end compat-layer

add_action( 'groups_uninvite_user', 'bp_groups_clear_invite_message_on_uninvite', 10, 2 );
add_action( 'groups_remove_member', 'bp_groups_clear_invite_message_on_uninvite', 10, 2 );

/**
 * Output the name of the group type post type.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return string   custom post type of group type.
 */
function bboss_groups_group_type_post_type() {
	echo esc_attr( bboss_groups_get_group_type_post_type() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_group_type_post_type' ) && ! function_exists( 'bp_groups_group_type_post_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_group_type_post_type()}.
	 *
	 * @deprecated Use bboss_groups_group_type_post_type() instead.
	 */
	function bp_groups_group_type_post_type() {
		return bboss_groups_group_type_post_type();
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns the name of the group type post type.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return string The name of the group type post type.
 */
function bboss_groups_get_group_type_post_type() {

	/**
	 * Filters the name of the group type post type.
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param string $value group Type post type name.
	 */
	return apply_filters( 'bp_groups_get_group_type_post_type', bboss()->group_type_post_type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_group_type_post_type' ) && ! function_exists( 'bp_groups_get_group_type_post_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_group_type_post_type()}.
	 *
	 * @deprecated Use bboss_groups_get_group_type_post_type() instead.
	 */
	function bp_groups_get_group_type_post_type() {
		return bboss_groups_get_group_type_post_type();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return labels used by the group type post type.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return array
 */
function bboss_groups_get_group_type_post_type_labels() {

	/**
	 * Filters group type post type labels.
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param array $value Associative array (name => label).
	 */
	return apply_filters(
		'bp_groups_get_group_type_post_type_labels',
		array(
			'add_new'            => __( 'Add New', 'buddyboss' ),
			'add_new_item'       => __( 'New Group Type', 'buddyboss' ),
			'all_items'          => __( 'Group Types', 'buddyboss' ),
			'edit_item'          => __( 'Edit Group Type', 'buddyboss' ),
			'menu_name'          => __( 'Social Groups', 'buddyboss' ),
			'name'               => __( 'Group Types', 'buddyboss' ),
			'new_item'           => __( 'New Group Type', 'buddyboss' ),
			'not_found'          => __( 'No Group Types found', 'buddyboss' ),
			'not_found_in_trash' => __( 'No Group Types found in trash', 'buddyboss' ),
			'search_items'       => __( 'Search Group Types', 'buddyboss' ),
			'singular_name'      => __( 'Group Type', 'buddyboss' ),
			'attributes'         => __( 'Dropdown Order', 'buddyboss' ),
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_group_type_post_type_labels' ) && ! function_exists( 'bp_groups_get_group_type_post_type_labels' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_group_type_post_type_labels()}.
	 *
	 * @deprecated Use bboss_groups_get_group_type_post_type_labels() instead.
	 */
	function bp_groups_get_group_type_post_type_labels() {
		return bboss_groups_get_group_type_post_type_labels();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return array of features that the group type post type supports.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return array
 */
function bboss_groups_get_group_type_post_type_supports() {

	/**
	 * Filters the features that the group type post type supports.
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param array $value Supported features.
	 */
	return apply_filters(
		'bp_groups_get_group_type_post_type_supports',
		array(
			'page-attributes',
			'title',
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_group_type_post_type_supports' ) && ! function_exists( 'bp_groups_get_group_type_post_type_supports' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_group_type_post_type_supports()}.
	 *
	 * @deprecated Use bboss_groups_get_group_type_post_type_supports() instead.
	 */
	function bp_groups_get_group_type_post_type_supports() {
		return bboss_groups_get_group_type_post_type_supports();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return group type key.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $post_id
 * @return mixed|string
 */
function bboss_group_get_group_type_key( $post_id ) {

	if ( empty( $post_id ) ) {
		return '';
	}

	$key = get_post_meta( $post_id, '_bp_group_type_key', true );

	// Fallback to legacy way of generating group type key from singular label
	// if Key is not set by admin user
	if ( empty( $key ) ) {
		$key  = get_post_field( 'post_name', $post_id );
		$term = term_exists( sanitize_key( $key ), 'bp_group_type' );
		if ( 0 !== $term && null !== $term ) {
			$digits = 3;
			$unique = wp_rand( pow( 10, $digits - 1 ), pow( 10, $digits ) - 1 );
			$key    = $key . $unique;
		}
		update_post_meta( $post_id, '_bp_group_type_key', sanitize_key( $key ) );
	}

	return apply_filters( 'bp_group_get_group_type_key', $key );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_get_group_type_key' ) && ! function_exists( 'bp_group_get_group_type_key' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_get_group_type_key()}.
	 *
	 * @deprecated Use bboss_group_get_group_type_key() instead.
	 */
	function bp_group_get_group_type_key( $post_id ) {
		return bboss_group_get_group_type_key( $post_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get all active group types.
 *
 * @since BuddyBoss 1.0.0
 * @param array $args Arguments
 *
 * @return array Group types
 */
function bboss_get_active_group_types( $args = array() ) {

	if ( ! bboss_disable_group_type_creation() ) {
		return array();
	}

	static $group_cache    = array();
	$bp_active_group_types = array();

	$args = bboss_parse_args(
		$args,
		array(
			'posts_per_page' => - 1,
			'post_type'      => bboss_groups_get_group_type_post_type(),
			'post_status'    => 'publish',
			'orderby'        => 'menu_order',
			'order'          => 'ASC',
			'fields'         => 'ids',
		),
		'group_types'
	);

	$group_cache_key = 'bp_get_active_group_types_' . md5( maybe_serialize( $args ) );

	if ( isset( $group_cache[ $group_cache_key ] ) ) {
		return $group_cache[ $group_cache_key ];
	}

	$bp_active_group_types_query = new \WP_Query( $args );

	if ( $bp_active_group_types_query->have_posts() ) {
		$bp_active_group_types = $bp_active_group_types_query->posts;
	}
	wp_reset_postdata();

	$bp_active_group_types           = apply_filters( 'bp_get_active_group_types', $bp_active_group_types );
	$group_cache[ $group_cache_key ] = $bp_active_group_types;

	return $bp_active_group_types;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_active_group_types' ) && ! function_exists( 'bp_get_active_group_types' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_active_group_types()}.
	 *
	 * @deprecated Use bboss_get_active_group_types() instead.
	 */
	function bp_get_active_group_types( $args = array() ) {
		return bboss_get_active_group_types( $args );
	}
}
// @bbwt-com-end compat-layer


if ( true === bboss_disable_group_type_creation() ) {

	// Hook for registering the group types.
	add_action( 'bp_groups_register_group_types', 'bp_register_active_group_types' );

	// Hook for creating a group type shortcode.
	add_shortcode( 'group', 'bboss_group_type_short_code_callback' );

	// filter for adding body class where the shortcode added.
	add_filter( 'body_class', 'bp_group_type_short_code_add_body_class' );

}

/**
 * Register all active group types.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_register_active_group_types() {
	$group_type_ids = bboss_get_active_group_types();

	if ( ! empty( $group_type_ids ) ) {

		// Get all registered group types in BP.
		$group_types = bboss_groups_get_group_types();

		foreach ( $group_type_ids as $group_type_id ) {
			$name          = get_post_meta( $group_type_id, '_bp_group_type_label_name', true );
			$key           = get_post_meta( $group_type_id, '_bp_group_type_key', true );
			$singular_name = get_post_meta( $group_type_id, '_bp_group_type_label_singular_name', true );

			if ( ! in_array( $singular_name, $group_types, true ) ) {
				$temp = array(
					'labels'                => array(
						'name'          => $name,
						'singular_name' => $singular_name,
					),
					'has_directory'         => $key,
					'show_in_create_screen' => true,
					'show_in_list'          => true,
					'description'           => '',
					'create_screen_checked' => false,
				);

				// Register group type.
				bboss_groups_register_group_type( $key, $temp );
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_register_active_group_types' ) && ! function_exists( 'bp_register_active_group_types' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_register_active_group_types()}.
	 *
	 * @deprecated Use bboss_register_active_group_types() instead.
	 */
	function bp_register_active_group_types() {
		return bboss_register_active_group_types();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get group count of group type tabs groups.
 *
 * @param string $group_type The group type.
 * @param string $taxonomy The group taxonomy.
 */
function bboss_group_get_count_by_group_type( $group_type = '', $taxonomy = 'bp_group_type' ) {

	global $wpdb;

	$group_types = bboss_groups_get_group_types();

	if ( empty( $group_type ) || empty( $group_types[ $group_type ] ) ) {
		return false;
	}

	if ( ! bboss_is_root_blog() ) {
		switch_to_blog( bboss_get_root_blog_id() );
	}

	$bp_group_type_query     = array(
		'select' => "SELECT t.slug, tt.count FROM {$wpdb->term_taxonomy} tt LEFT JOIN {$wpdb->terms} t",
		'on'     => 'ON tt.term_id = t.term_id',
		'where'  => $wpdb->prepare( 'WHERE tt.taxonomy = %s', $taxonomy ),
	);
	$bp_get_group_type_count = $wpdb->get_results( join( ' ', $bp_group_type_query ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- select/on parts are literals with $wpdb->term_taxonomy/terms table names; the where part is $wpdb->prepare()'d (taxonomy %s).

	restore_current_blog();

	$bp_group_type_count = wp_filter_object_list( $bp_get_group_type_count, array( 'slug' => $group_type ), 'and', 'count' );
	$bp_group_type_count = array_values( $bp_group_type_count );
	if ( empty( $bp_group_type_count ) ) {
		return 0;
	}
	return (int) $bp_group_type_count[0];
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_get_count_by_group_type' ) && ! function_exists( 'bp_group_get_count_by_group_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_get_count_by_group_type()}.
	 *
	 * @deprecated Use bboss_group_get_count_by_group_type() instead.
	 */
	function bp_group_get_count_by_group_type( $group_type = '', $taxonomy = 'bp_group_type' ) {
		return bboss_group_get_count_by_group_type( $group_type, $taxonomy );
	}
}
// @bbwt-com-end compat-layer


/**
 * Displays shortcode data.
 *
 * @since BuddyBoss 1.0.0
 *
 * @since BuddyBoss 3.5.0 The 'type' attribute also accepts a group type post ID.
 *
 * @param $atts
 *
 * @return false|string
 */
function bboss_group_type_short_code_callback( $atts ) {

	ob_start();
	if ( ! empty( $atts['type'] ) ) {
		?>
		<div id="buddypress" class="buddypress-wrap round-avatars bp-dir-hori-nav bp-shortcode-wrap">
			<div class="screen-content">
				<div class="subnav-filters filters no-ajax" id="subnav-filters">
					<?php bboss_get_template_part( 'common/filters/grid-filters', null, array( 'shortcode_type' => 'groups' ) ); ?>
				</div>
				<div id="groups-dir-list" class="groups dir-list">
					<?php
					// Accepts a group type key, or a group type post ID for back-compat.
					$group_type_key     = bboss_group_type_shortcode_resolve_key( $atts['type'] );
					$atts['group_type'] = $group_type_key;

					if ( ! empty( $group_type_key ) ) {

						// Set the "current" group type, if one is provided, in group directories.
						bboss()->groups->current_directory_type = $group_type_key;
						bboss()->current_component              = 'groups';
						bboss()->is_directory                   = true;
					}

					unset( $atts['type'] );
					$bp_group_type_query = build_query( $atts );
					if ( ! empty( $bp_group_type_query ) ) {
						$bp_group_type_query = '&' . $bp_group_type_query . '&show_hidden=true';
					}
					update_option( 'bp_group_type_short_code_query_build', $bp_group_type_query );

					add_filter(
						'bp_ajax_querystring',
						function ( $qs ) {
							return $qs .= get_option( 'bp_group_type_short_code_query_build' );
						}
					);

					// The shortcode marks its page as a groups directory, but Members & Groups Loading
					// only applies to the real directory and the profile/group lists, so the shortcode
					// keeps pagination.
					add_filter( 'bb_is_list_autoload_active', '__return_false', 9999 );

					// Get a BuddyPress groups-loop template part for display in a theme.
					bboss_get_template_part( 'groups/groups-loop' );

					remove_filter( 'bb_is_list_autoload_active', '__return_false', 9999 );
					?>
				</div>
			</div>
		</div>
		<?php
	}
	return ob_get_clean();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_type_short_code_callback' ) && ! function_exists( 'bp_group_type_short_code_callback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_type_short_code_callback()}.
	 *
	 * @deprecated Use bboss_group_type_short_code_callback() instead.
	 */
	function bp_group_type_short_code_callback( $atts ) {
		return bboss_group_type_short_code_callback( $atts );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add body class to group type shortcode.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_group_type_short_code_add_body_class( $class ) {

	global $post;

	if ( isset( $post->post_content ) && has_shortcode( $post->post_content, 'group' ) ) {
		$class[] = 'directory';
		$class[] = 'groups';
		$class[] = 'buddypress';
		$class[] = 'buddyboss';
		/**
		 *This class commented because this class will add when buddypanel enable
		 *and this condition already in the theme
		 */
		// $class[] = 'bb-buddypanel';
	}
	return $class;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_type_short_code_add_body_class' ) && ! function_exists( 'bp_group_type_short_code_add_body_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_type_short_code_add_body_class()}.
	 *
	 * @deprecated Use bboss_group_type_short_code_add_body_class() instead.
	 */
	function bp_group_type_short_code_add_body_class( $class ) {
		return bboss_group_type_short_code_add_body_class( $class );
	}
}
// @bbwt-com-end compat-layer


/**
 * Excludes specific group types from search and listing.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param bool $qs
 * @param bool $object
 *
 * @return bool|string
 */
function bboss_groups_exclude_group_type( $qs = false, $object = false ) {

	$args = bboss_parse_args( $qs );

	if ( $object !== 'groups' ) {
		return $qs;
	}

	if ( bboss_is_groups_directory() && isset( $args['scope'] ) && 'all' === $args['scope'] ) {

		// get removed group type post ids
		$bp_group_type_ids = bboss_groups_get_excluded_group_types();

		// get removed group type names/slugs
		$bp_group_type_names = array();
		if ( isset( $bp_group_type_ids ) && ! empty( $bp_group_type_ids ) ) {
			foreach ( $bp_group_type_ids as $single ) {
				$bp_group_type_names[] = $single['name'];
			}
		}

		if ( ! empty( $args['group_type__not_in'] ) ) {
			if ( is_array( $args['group_type__not_in'] ) ) {
				$args['group_type__not_in'] = array_merge( $args['group_type__not_in'], $bp_group_type_names );
			} else {
				$args['group_type__not_in'] = $args['group_type__not_in'] . ',' . implode( ',', $bp_group_type_names );
			}
		} else {
			$args['group_type__not_in'] = implode( ',', $bp_group_type_names );
		}

		$qs = build_query( $args );
	}

	return $qs;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_exclude_group_type' ) && ! function_exists( 'bp_groups_exclude_group_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_exclude_group_type()}.
	 *
	 * @deprecated Use bboss_groups_exclude_group_type() instead.
	 */
	function bp_groups_exclude_group_type( $qs = false, $object = false ) {
		return bboss_groups_exclude_group_type( $qs, $object );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get groups removed from group type.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return array
 */
function bboss_groups_get_excluded_group_ids_by_type() {

	$group_id = array();

	// get removed group type post ids
	$bp_group_type_ids = bboss_groups_get_excluded_group_types();

	// get removed group type names/slugs
	$bp_group_type_names = array();
	if ( isset( $bp_group_type_ids ) && ! empty( $bp_group_type_ids ) ) {
		foreach ( $bp_group_type_ids as $single ) {
			$bp_group_type_names[] = $single['name'];
		}
	}

	// get group group ids
	if ( isset( $bp_group_type_names ) && ! empty( $bp_group_type_names ) ) {
		foreach ( $bp_group_type_names as $type_name ) {
			$group_ids = bboss_get_group_ids_by_group_types( $type_name );

			if ( isset( $group_ids ) && ! empty( $group_ids ) ) {
				foreach ( $group_ids as $single ) {
					$group_id[] = $single['id'];
				}
			}
		}
	}

	return bboss_group_ids_array_flatten( $group_id );

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_excluded_group_ids_by_type' ) && ! function_exists( 'bp_groups_get_excluded_group_ids_by_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_excluded_group_ids_by_type()}.
	 *
	 * @deprecated Use bboss_groups_get_excluded_group_ids_by_type() instead.
	 */
	function bp_groups_get_excluded_group_ids_by_type() {
		return bboss_groups_get_excluded_group_ids_by_type();
	}
}
// @bbwt-com-end compat-layer


/**
 * Flatten array.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $array
 *
 * @return array|bool
 */
function bboss_group_ids_array_flatten( $array ) {
	if ( ! is_array( $array ) ) {
		return false;
	}
	$result = array();
	foreach ( $array as $key => $value ) {
		if ( is_array( $value ) ) {
			$result = array_merge( $result, bboss_group_ids_array_flatten( $value ) );
		} else {
			$result[ $key ] = $value;
		}
	}
	return $result;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_ids_array_flatten' ) && ! function_exists( 'bp_group_ids_array_flatten' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_ids_array_flatten()}.
	 *
	 * @deprecated Use bboss_group_ids_array_flatten() instead.
	 */
	function bp_group_ids_array_flatten( $array ) {
		return bboss_group_ids_array_flatten( $array );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get excluded group types.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return array
 */
function bboss_groups_get_excluded_group_types() {
	static $bp_group_type_query = null;

	$bp_group_type_ids  = array();
	$post_type          = bboss_groups_get_group_type_post_type();
	$bp_group_type_args = array(
		'post_type'  => $post_type,
		'meta_query' => array(
			array(
				'key'     => '_bp_group_type_enable_remove',
				'value'   => 1,
				'compare' => '=',
			),
		),
		'nopaging'   => true,
	);

	if ( null === $bp_group_type_query ) {
		$bp_group_type_query = new WP_Query( $bp_group_type_args );
	}

	if ( $bp_group_type_query->have_posts() ) :
		while ( $bp_group_type_query->have_posts() ) :
			$bp_group_type_query->the_post();

			$post_id             = get_the_ID();
			$name                = bboss_group_get_group_type_key( $post_id );
			$bp_group_type_ids[] = array(
				'ID'   => $post_id,
				'name' => $name,
			);
		endwhile;
	endif;
	wp_reset_query();
	wp_reset_postdata();
	return $bp_group_type_ids;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_excluded_group_types' ) && ! function_exists( 'bp_groups_get_excluded_group_types' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_excluded_group_types()}.
	 *
	 * @deprecated Use bboss_groups_get_excluded_group_types() instead.
	 */
	function bp_groups_get_excluded_group_types() {
		return bboss_groups_get_excluded_group_types();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get group count of group type tabs groups.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param string $group_type The group type.
 * @param string $taxonomy The group taxonomy.
 */
function bboss_get_group_ids_by_group_types( $group_type = '', $taxonomy = 'bp_group_type' ) {

	global $wpdb, $bp;

	$group_types = bboss_groups_get_group_types();

	if ( empty( $group_type ) || empty( $group_types[ $group_type ] ) ) {
		return false;
	}

	if ( ! bboss_is_root_blog() ) {
		switch_to_blog( bboss_get_root_blog_id() );
	}

	$bp_group_type_query = get_term_by( 'slug', $group_type, 'bp_group_type' );
	if ( ! $bp_group_type_query ) {
		return false;
	}

	$taxonomy_id        = (int) $bp_group_type_query->term_taxonomy_id;
	$groups             = $bp->table_prefix . 'bp_groups';
	$group_meta         = $bp->table_prefix . 'bp_groups_groupmeta';
	$term_relationships = $wpdb->term_relationships;

	$query   = "SELECT g.id as id FROM $groups g JOIN $group_meta gm_last_activity on ( g.id = gm_last_activity.group_id ) WHERE  g.id IN ( SELECT object_id FROM $term_relationships WHERE $term_relationships.term_taxonomy_id IN ($taxonomy_id) ) AND gm_last_activity.meta_key = 'last_activity'";
	$results = $wpdb->get_results( $query, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table names from $bp->table_prefix and $wpdb->term_relationships; $taxonomy_id is (int)-cast above; the rest is literal.

	return $results;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_ids_by_group_types' ) && ! function_exists( 'bp_get_group_ids_by_group_types' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_ids_by_group_types()}.
	 *
	 * @deprecated Use bboss_get_group_ids_by_group_types() instead.
	 */
	function bp_get_group_ids_by_group_types( $group_type = '', $taxonomy = 'bp_group_type' ) {
		return bboss_get_group_ids_by_group_types( $group_type, $taxonomy );
	}
}
// @bbwt-com-end compat-layer


/**
 * Gets the post id of particular group type.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param string $group_type
 *
 * @return mixed
 */
function bboss_group_get_group_type_id( $group_type = '' ) {
	static $cache = array();

	$args = array(
		'post_type'  => 'bp-group-type',
		'meta_query' => array(
			array(
				'key'   => '_bp_group_type_key',
				'value' => $group_type,
			),
		),
	);

	$cache_key = md5( maybe_serialize( $args ) );

	if ( isset( $cache[ $cache_key ] ) ) {
		return $cache[ $cache_key ];
	} else {
		$group_type_query = new WP_Query( $args );
		$posts            = $group_type_query->posts;
		$id               = ( is_array( $posts ) && isset( $posts[0]->ID ) ) ? $posts[0]->ID : 0;

		$cache[ $cache_key ] = $id;
	}

	return $id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_get_group_type_id' ) && ! function_exists( 'bp_group_get_group_type_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_get_group_type_id()}.
	 *
	 * @deprecated Use bboss_group_get_group_type_id() instead.
	 */
	function bp_group_get_group_type_id( $group_type = '' ) {
		return bboss_group_get_group_type_id( $group_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get group roles labels.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $group_id
 * @param $label_name
 *
 * @return string
 */
function bboss_get_group_role_label( $group_id, $label_name ) {

	if ( '' === $group_id || '' === $label_name ) {
		return '';
	}

	$label = '';

	// Get group type of given group id.
	$get_group_type = bboss_groups_get_group_type( $group_id );

	if ( ! $get_group_type ) {

		if ( 'organizer_plural_label_name' === $label_name ) {
			$label = __( 'Organizers', 'buddyboss' );
		} elseif ( 'moderator_plural_label_name' === $label_name ) {
			$label = __( 'Moderators', 'buddyboss' );
		} elseif ( 'member_plural_label_name' === $label_name ) {
			$label = __( 'Members', 'buddyboss' );
		} elseif ( 'organizer_singular_label_name' === $label_name ) {
			$label = __( 'Organizer', 'buddyboss' );
		} elseif ( 'moderator_singular_label_name' === $label_name ) {
			$label = __( 'Moderator', 'buddyboss' );
		} elseif ( 'member_singular_label_name' === $label_name ) {
			$label = __( 'Member', 'buddyboss' );
		}
	} else {

		$group_type_post_id = bboss_group_get_group_type_id( $get_group_type );

		if ( '' === $group_type_post_id ) {

			if ( 'organizer_plural_label_name' === $label_name ) {
				$label = __( 'Organizers', 'buddyboss' );
			} elseif ( 'moderator_plural_label_name' === $label_name ) {
				$label = __( 'Moderators', 'buddyboss' );
			} elseif ( 'member_plural_label_name' === $label_name ) {
				$label = __( 'Members', 'buddyboss' );
			} elseif ( 'organizer_singular_label_name' === $label_name ) {
				$label = __( 'Organizer', 'buddyboss' );
			} elseif ( 'moderator_singular_label_name' === $label_name ) {
				$label = __( 'Moderator', 'buddyboss' );
			} elseif ( 'member_singular_label_name' === $label_name ) {
				$label = __( 'Member', 'buddyboss' );
			}
		}

		$group_type_roles = get_post_meta( $group_type_post_id, '_bp_group_type_role_labels', true ) ?: array();

		if ( 'organizer_plural_label_name' === $label_name ) {
			$label = ( isset( $group_type_roles['organizer_plural_label_name'] ) && $group_type_roles['organizer_plural_label_name'] ) ? $group_type_roles['organizer_plural_label_name'] : __( 'Organizers', 'buddyboss' );
		} elseif ( 'moderator_plural_label_name' === $label_name ) {
			$label = ( isset( $group_type_roles['moderator_plural_label_name'] ) && $group_type_roles['moderator_plural_label_name'] ) ? $group_type_roles['moderator_plural_label_name'] : __( 'Moderators', 'buddyboss' );
		} elseif ( 'member_plural_label_name' === $label_name ) {
			$label = ( isset( $group_type_roles['member_plural_label_name'] ) && $group_type_roles['member_plural_label_name'] ) ? $group_type_roles['member_plural_label_name'] : __( 'Members', 'buddyboss' );
		} elseif ( 'organizer_singular_label_name' === $label_name ) {
			$label = ( isset( $group_type_roles['organizer_singular_label_name'] ) && $group_type_roles['organizer_singular_label_name'] ) ? $group_type_roles['organizer_singular_label_name'] : __( 'Organizer', 'buddyboss' );
		} elseif ( 'moderator_singular_label_name' === $label_name ) {
			$label = ( isset( $group_type_roles['moderator_singular_label_name'] ) && $group_type_roles['moderator_singular_label_name'] ) ? $group_type_roles['moderator_singular_label_name'] : __( 'Moderator', 'buddyboss' );
		} elseif ( 'member_singular_label_name' === $label_name ) {
			$label = ( isset( $group_type_roles['member_singular_label_name'] ) && $group_type_roles['member_singular_label_name'] ) ? $group_type_roles['member_singular_label_name'] : __( 'Member', 'buddyboss' );
		}
	}

	return apply_filters( 'bp_' . $label_name, $label, $group_id, $label_name );

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_role_label' ) && ! function_exists( 'get_group_role_label' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_role_label()}.
	 *
	 * @deprecated Use bboss_get_group_role_label() instead.
	 */
	function get_group_role_label( $group_id, $label_name ) {
		return bboss_get_group_role_label( $group_id, $label_name );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to add the content on top of group listing
 *
 * @since BuddyBoss 1.2.5
 */
function bboss_group_directory_page_content() {

	$page_ids = bboss_core_get_directory_page_ids();

	if ( ! empty( $page_ids['groups'] ) && ! bboss_is_group_subgroups() ) {
		$group_page_content = get_post_field( 'post_content', $page_ids['groups'] );
		echo apply_filters( 'the_content', $group_page_content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- page content run through the_content (kses on save); wp_kses_post() strips oEmbed <iframe>s and block <svg>s.
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_directory_page_content' ) && ! function_exists( 'bp_group_directory_page_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_directory_page_content()}.
	 *
	 * @deprecated Use bboss_group_directory_page_content() instead.
	 */
	function bp_group_directory_page_content() {
		return bboss_group_directory_page_content();
	}
}
// @bbwt-com-end compat-layer


add_action( 'bp_before_directory_groups_page', 'bp_group_directory_page_content' );

// @bbwt-com-start addons-media
/**
 * Check whether a user is allowed to manage albums in a given group.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param int $user_id ID of the user.
 * @param int $group_id ID of the group.
 * @return bool true if the user is allowed, otherwise false.
 */
function bboss_groups_can_user_manage_folders( $user_id, $group_id ) {
	$is_allowed = false;

	if ( ! is_user_logged_in() ) {
		return false;
	}

	// Site admins always have access.
	if ( bboss_current_user_can( 'bp_moderate' ) ) {
		return true;
	}

	if ( ! bboss_groups_is_user_member( $user_id, $group_id ) ) {
		return false;
	}

	$status   = bboss_group_get_document_status( $group_id );
	$is_admin = bboss_groups_is_user_admin( $user_id, $group_id );
	$is_mod   = bboss_groups_is_user_mod( $user_id, $group_id );

	if ( 'members' === $status ) {
		$is_allowed = true;
	} elseif ( 'mods' === $status && ( $is_mod || $is_admin ) ) {
		$is_allowed = true;
	} elseif ( 'admins' === $status && $is_admin ) {
		$is_allowed = true;
	}

	return $is_allowed;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_can_user_manage_folders' ) && ! function_exists( 'groups_can_user_manage_folders' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_can_user_manage_folders()}.
	 *
	 * @deprecated Use bboss_groups_can_user_manage_folders() instead.
	 */
	function groups_can_user_manage_folders( $user_id, $group_id ) {
		return bboss_groups_can_user_manage_folders( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether a user is allowed to manage document in a given group.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param int $user_id ID of the user.
 * @param int $group_id ID of the group.
 * @return bool true if the user is allowed, otherwise false.
 */
function bboss_groups_can_user_manage_document( $user_id, $group_id ) {
	$is_allowed = false;

	if ( empty( $user_id ) ) {
		return false;
	}

	if ( ! bboss_is_active( 'document' ) || ! bboss_is_group_document_support_enabled() ) {
		return false;
	}

	// Site admins always have access.
	if ( bboss_current_user_can( 'bp_moderate' ) ) {
		return true;
	}

	if ( ! bboss_groups_is_user_member( $user_id, $group_id ) ) {
		return false;
	}

	$status   = bboss_group_get_document_status( $group_id );
	$is_admin = bboss_groups_is_user_admin( $user_id, $group_id );
	$is_mod   = bboss_groups_is_user_mod( $user_id, $group_id );

	if ( 'members' === $status ) {
		$is_allowed = true;
	} elseif ( 'mods' === $status && ( $is_mod || $is_admin ) ) {
		$is_allowed = true;
	} elseif ( 'admins' === $status && $is_admin ) {
		$is_allowed = true;
	}

	return $is_allowed;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_can_user_manage_document' ) && ! function_exists( 'groups_can_user_manage_document' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_can_user_manage_document()}.
	 *
	 * @deprecated Use bboss_groups_can_user_manage_document() instead.
	 */
	function groups_can_user_manage_document( $user_id, $group_id ) {
		return bboss_groups_can_user_manage_document( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

/**
 * Check whether a user is allowed to manage messages in a given group.
 *
 * @since BuddyBoss 1.2.9
 *
 * @param int $user_id ID of the user.
 * @param int $group_id ID of the group.
 * @return bool true if the user is allowed, otherwise false.
 */
function bboss_groups_can_user_manage_messages( $user_id, $group_id ) {
	$is_allowed = false;

	if ( ! is_user_logged_in() ) {
		return false;
	}

	// Site admins always have access.
	if ( bboss_current_user_can( 'bp_moderate' ) ) {
		return true;
	}

	if ( ! bboss_groups_is_user_member( $user_id, $group_id ) ) {
		return false;
	}

	$status    = bboss_group_get_message_status( $group_id );
	$is_admin  = bboss_groups_is_user_admin( $user_id, $group_id );
	$is_mod    = bboss_groups_is_user_mod( $user_id, $group_id );
	$is_member = bboss_groups_is_user_member( $user_id, $group_id );

	if ( 'mods' === $status && ( $is_mod || $is_admin ) ) {
		$is_allowed = true;
	} elseif ( 'members' === $status && ( $is_mod || $is_admin || $is_member ) ) {
		$is_allowed = true;
	} elseif ( 'admins' === $status && $is_admin ) {
		$is_allowed = true;
	}

	return $is_allowed;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_can_user_manage_messages' ) && ! function_exists( 'groups_can_user_manage_messages' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_can_user_manage_messages()}.
	 *
	 * @deprecated Use bboss_groups_can_user_manage_messages() instead.
	 */
	function groups_can_user_manage_messages( $user_id, $group_id ) {
		return bboss_groups_can_user_manage_messages( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Mentions results for groups.
 *
 * @since BuddyBoss 1.4.4
 */
function bboss_groups_prime_mentions_results() {

	// Stop here if user is not logged in.
	if ( ! is_user_logged_in() ) {
		return;
	}

	// Bail if single group page.
	if ( ! bboss_is_group() ) {
		return;
	}

	// We don't want to show mentions for groups in public & Private message screen.
	if ( 'public-message' === bboss_get_group_current_messages_tab() || 'private-message' === bboss_get_group_current_messages_tab() ) {
		return;
	}

	$members = bboss_groups_get_group_members(
		array(
			'exclude_admins_mods' => false,
			'exclude'             => get_current_user_id(),
			'per_page'            => 10,
			'page'                => 1,
		)
	);
	$results = array();

	if ( ! empty( $members['members'] ) ) {
		foreach ( $members['members'] as $user ) {
			$result                = new stdClass();
			$result->ID            = bboss_activity_get_user_mentionname( $user->ID );
			$result->user_nicename = $user->user_nicename;
			$result->image         = bboss_core_fetch_avatar(
				array(
					'html'    => false,
					'item_id' => $user->ID,
				)
			);
			if ( ! empty( $user->display_name ) && ! bboss_disable_profile_sync() ) {
				$result->name = bboss_core_get_user_displayname( $user->ID );
			} else {
				$result->name = bboss_core_get_user_displayname( $user->ID );
			}
			$result->user_id = $user->ID;

			$results[] = $result;
		}

		wp_localize_script(
			'bp-mentions',
			'BP_Suggestions',
			array(
				'members' => $results,
			)
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_prime_mentions_results' ) && ! function_exists( 'bp_groups_prime_mentions_results' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_prime_mentions_results()}.
	 *
	 * @deprecated Use bboss_groups_prime_mentions_results() instead.
	 */
	function bp_groups_prime_mentions_results() {
		return bboss_groups_prime_mentions_results();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_activity_mentions_prime_results', 'bp_groups_prime_mentions_results' );
add_action( 'bbp_forums_mentions_prime_results', 'bp_groups_prime_mentions_results' );

/**
 * Migrate invitations and requests from pre-5.0 group_members table to invitations table.
 *
 * @since BuddyBoss 1.3.5
 *
 * @since BuddyPress 5.0.0
 */
function bboss_groups_migrate_invitations() {
	global $wpdb;
	$bp = bboss();

	$records = $wpdb->get_results( "SELECT id, group_id, user_id, inviter_id, date_modified, comments, invite_sent FROM {$bp->groups->table_name_members} WHERE is_confirmed = 0 AND is_banned = 0" );
	if ( empty( $records ) ) {
		return;
	}

	$processed = array();
	$values    = array();
	foreach ( $records as $record ) {
		$values[]    = $wpdb->prepare(
			'(%d, %d, %s, %s, %d, %d, %s, %s, %s, %d, %d)',
			(int) $record->user_id,
			(int) $record->inviter_id,
			'',
			BBoss_Groups_Invitation_Manager::CLASS_KEY,
			(int) $record->group_id,
			0,
			( 0 === (int) $record->inviter_id ) ? 'request' : 'invite',
			$record->comments,
			$record->date_modified,
			(int) $record->invite_sent,
			0
		);
		$processed[] = (int) $record->id;
	}

	$table_name = BBoss_Invitation_Manager::get_table_name();
	$query      = "INSERT INTO {$table_name} (user_id, inviter_id, invitee_email, class, item_id, secondary_item_id, type, content, date_modified, invite_sent, accepted) VALUES ";
	$query     .= implode( ', ', $values );
	$query     .= ';';
	$wpdb->query( $query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name from BP_Invitation_Manager::get_table_name(); each VALUES row is $wpdb->prepare()'d in the loop above.

	$ids_to_delete = implode( ',', $processed );
	if ( $ids_to_delete ) {
		$wpdb->query( "DELETE FROM {$bp->groups->table_name_members} WHERE ID IN ($ids_to_delete)" );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_migrate_invitations' ) && ! function_exists( 'bp_groups_migrate_invitations' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_migrate_invitations()}.
	 *
	 * @deprecated Use bboss_groups_migrate_invitations() instead.
	 */
	function bp_groups_migrate_invitations() {
		return bboss_groups_migrate_invitations();
	}
}
// @bbwt-com-end compat-layer



/**
 * Reset cover image position while uploading/deleting groups cover photo.
 *
 * @since BuddyBoss 1.5.1
 *
 * @param int $group_id Group ID.
 */
function bboss_groups_reset_cover_image_position( $group_id ) {
	if ( ! empty( (int) $group_id ) ) {
		bboss_groups_delete_groupmeta( $group_id, 'bp_cover_position' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_reset_cover_image_position' ) && ! function_exists( 'bp_groups_reset_cover_image_position' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_reset_cover_image_position()}.
	 *
	 * @deprecated Use bboss_groups_reset_cover_image_position() instead.
	 */
	function bp_groups_reset_cover_image_position( $group_id ) {
		return bboss_groups_reset_cover_image_position( $group_id );
	}
}
// @bbwt-com-end compat-layer


add_action( 'groups_cover_image_uploaded', 'bp_groups_reset_cover_image_position', 10, 1 );
add_action( 'bboss_groups_cover_image_deleted', 'bp_groups_reset_cover_image_position', 10, 1 );
// @bbwt-com-start legacy-hook-names
remove_action( 'bboss_groups_cover_image_deleted', 'bp_groups_reset_cover_image_position', 10 );
add_action( 'groups_cover_image_deleted', 'bp_groups_reset_cover_image_position', 10, 1 );
// @bbwt-com-end legacy-hook-names

// @bbwt-com-start addons-media
/**
 * Check whether a user is allowed to manage video in a given group.
 *
 * @since BuddyBoss 1.7.0
 *
 * @param int $user_id ID of the user.
 * @param int $group_id ID of the group.
 * @return bool true if the user is allowed, otherwise false.
 */
function bboss_groups_can_user_manage_video( $user_id, $group_id ) {
	$is_allowed = false;

	if ( empty( $user_id ) ) {
		return false;
	}

	if ( ! bboss_is_active( 'video' ) || ! bboss_is_group_video_support_enabled() ) {
		return false;
	}

	// Site admins always have access.
	if ( bboss_current_user_can( 'bp_moderate' ) ) {
		return true;
	}

	if ( ! bboss_groups_is_user_member( $user_id, $group_id ) ) {
		return false;
	}

	$status   = bboss_group_get_video_status( $group_id );
	$is_admin = bboss_groups_is_user_admin( $user_id, $group_id );
	$is_mod   = bboss_groups_is_user_mod( $user_id, $group_id );

	if ( 'members' === $status ) {
		$is_allowed = true;
	} elseif ( 'mods' === $status && ( $is_mod || $is_admin ) ) {
		$is_allowed = true;
	} elseif ( 'admins' === $status && $is_admin ) {
		$is_allowed = true;
	}

	return $is_allowed;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_can_user_manage_video' ) && ! function_exists( 'groups_can_user_manage_video' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_can_user_manage_video()}.
	 *
	 * @deprecated Use bboss_groups_can_user_manage_video() instead.
	 */
	function groups_can_user_manage_video( $user_id, $group_id ) {
		return bboss_groups_can_user_manage_video( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether a user is allowed to manage video albums in a given group.
 *
 * @since BuddyBoss 1.7.0
 *
 * @param int $user_id ID of the user.
 * @param int $group_id ID of the group.
 * @return bool true if the user is allowed, otherwise false.
 */
function bboss_groups_can_user_manage_video_albums( $user_id, $group_id ) {
	$is_allowed = false;

	if ( ! is_user_logged_in() ) {
		return false;
	}

	// Site admins always have access.
	if ( bboss_current_user_can( 'bp_moderate' ) ) {
		return true;
	}

	if ( ! bboss_groups_is_user_member( $user_id, $group_id ) ) {
		return false;
	}

	$status   = bboss_group_get_album_status( $group_id );
	$is_admin = bboss_groups_is_user_admin( $user_id, $group_id );
	$is_mod   = bboss_groups_is_user_mod( $user_id, $group_id );

	if ( 'members' === $status ) {
		$is_allowed = true;
	} elseif ( 'mods' === $status && ( $is_mod || $is_admin ) ) {
		$is_allowed = true;
	} elseif ( 'admins' === $status && $is_admin ) {
		$is_allowed = true;
	}

	return $is_allowed;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_can_user_manage_video_albums' ) && ! function_exists( 'groups_can_user_manage_video_albums' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_can_user_manage_video_albums()}.
	 *
	 * @deprecated Use bboss_groups_can_user_manage_video_albums() instead.
	 */
	function groups_can_user_manage_video_albums( $user_id, $group_id ) {
		return bboss_groups_can_user_manage_video_albums( $user_id, $group_id );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

/**
 * Get members list for group directory.
 *
 * @since BuddyBoss 1.9.1
 *
 * @param int   $group_id ID of the group.
 * @param array $role roles of the group.
 * @return string members list html.
 */
function bboss_groups_loop_members( $group_id = 0, $role = array( 'member', 'mod', 'admin' ) ) {

	if ( ! $group_id ) {
		$group_id = bboss_get_group_id();
	}

	if ( ! $group_id ) {
		return '';
	}

	$members = new \BBoss_Group_Member_Query(
		array(
			'group_id'     => $group_id,
			'per_page'     => 3,
			'page'         => 1,
			'group_role'   => $role,
			'exclude'      => false,
			'search_terms' => false,
			'type'         => 'active',
		)
	);

	$total   = $members->total_users;
	$members = array_values( $members->results );

	if ( ! empty( $members ) ) {
		?>
		<span class="bs-group-members">
		<?php
		foreach ( $members as $member ) {
			$avatar = bboss_core_fetch_avatar(
				array(
					'item_id'    => $member->ID,
					'avatar_dir' => 'avatars',
					'object'     => 'user',
					'type'       => 'thumb',
					'html'       => false,
				)
			);
			?>
			<span class="bs-group-member" data-bp-tooltip-pos="up-left" data-bp-tooltip="<?php echo esc_attr( bboss_core_get_user_displayname( $member->ID ) ); ?>">
				<a href="<?php echo esc_url( bboss_core_get_user_domain( $member->ID ) ); ?>">
					<img src="<?php echo esc_url( $avatar ); ?>"
						alt="<?php echo esc_attr( bboss_core_get_user_displayname( $member->ID ) ); ?>" class="round" />
				</a>
			</span>
			<?php
		}

		if ( $total - count( $members ) !== 0 ) {
			$member_count = $total - count( $members );
			?>
			<span class="bs-group-member" data-bp-tooltip-pos="up-left" data-bp-tooltip="+
			<?php
			/* translators: Group member count. */
			printf( wp_kses_post( _nx( '%s member', '%s members', $member_count, 'group member count', 'buddyboss' ) ), esc_html( number_format_i18n( $member_count ) ) );
			?>
			">
				<a href="<?php echo esc_url( bboss_get_group_permalink() . 'members' ); ?>" aria-label="<?php esc_attr_e( 'More members', 'buddyboss' ); ?>">
					<span class="bb-icon-f bb-icon-ellipsis-h"></span>
				</a>
			</span>
			<?php
		}
		?>
		</span>
		<?php
	}

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_loop_members' ) && ! function_exists( 'bb_groups_loop_members' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_loop_members()}.
	 *
	 * @deprecated Use bboss_groups_loop_members() instead.
	 */
	function bb_groups_loop_members( $group_id = 0, $role = array( 'member', 'mod', 'admin' ) ) {
		return bboss_groups_loop_members( $group_id, $role );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get group cover image width.
 *
 * @since BuddyBoss 1.9.1
 *
 * @param string|null $default Optional. Fallback value if not found in the database.
 *                             Default: 'default'.
 *
 * @return string Return group cover image width.
 */
function bboss_get_group_cover_image_width( $default = 'default' ) {
	// @bbwt-com-start paid-extras
	$width = $default;
	// @bbwt-com-start pro-gates
	$width = bboss_get_option( 'bb-pro-cover-group-width', $default );
	// @bbwt-com-end pro-gates

	return $width;
	// @bbwt-com-end paid-extras
	return $default;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_cover_image_width' ) && ! function_exists( 'bb_get_group_cover_image_width' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_cover_image_width()}.
	 *
	 * @deprecated Use bboss_get_group_cover_image_width() instead.
	 */
	function bb_get_group_cover_image_width( $default = 'default' ) {
		return bboss_get_group_cover_image_width( $default );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get group cover image height.
 *
 * @since BuddyBoss 1.9.1
 *
 * @param string|null $default Optional. Fallback value if not found in the database.
 *                             Default: 'small'.
 *
 * @return string Return group cover image height.
 */
function bboss_get_group_cover_image_height( $default = 'small' ) {
	// @bbwt-com-start paid-extras
	$height = $default;
	// @bbwt-com-start pro-gates
	$height = bboss_get_option( 'bb-pro-cover-group-height', $default );
	// @bbwt-com-end pro-gates

	return $height;
	// @bbwt-com-end paid-extras
	return $default;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_cover_image_height' ) && ! function_exists( 'bb_get_group_cover_image_height' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_cover_image_height()}.
	 *
	 * @deprecated Use bboss_get_group_cover_image_height() instead.
	 */
	function bb_get_group_cover_image_height( $default = 'small' ) {
		return bboss_get_group_cover_image_height( $default );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function will return label background and text color's for specific group type.
 *
 * @since BuddyBoss 2.0.0
 *
 * @param $type Type of the group
 *
 * @return array Return array of label color data
 */
function bboss_get_group_type_label_colors( $type ) {
	if ( empty( $type ) ) {
		return false;
	}
	$post_id                   = bboss_group_get_group_type_id( $type );
	$cache_key                 = 'bb-group-type-label-color-' . $type;
	$bp_group_type_label_color = wp_cache_get( $cache_key, 'bp_groups_group_type' );
	if ( false === $bp_group_type_label_color && ! empty( $post_id ) ) {
		$label_colors_meta = get_post_meta( $post_id, '_bp_group_type_label_color', true );
		$label_color_data  = ! empty( $label_colors_meta ) ? maybe_unserialize( $label_colors_meta ) : array();
		$color_type        = isset( $label_color_data['type'] ) ? $label_color_data['type'] : 'default';
		if ( function_exists( 'buddyboss_theme_get_option' ) && 'default' === $color_type ) {
			$background_color = buddyboss_theme_get_option( 'label_background_color' );
			$text_color       = buddyboss_theme_get_option( 'label_text_color' );
		} else {
			$background_color = isset( $label_color_data['background_color'] ) ? $label_color_data['background_color'] : '';
			$text_color       = isset( $label_color_data['text_color'] ) ? $label_color_data['text_color'] : '';
		}
		// Array of label's text and background color data.
		$bp_group_type_label_color = array(
			'color_type'       => $color_type,
			'background-color' => $background_color,
			'color'            => $text_color,
		);
		wp_cache_set( $cache_key, $bp_group_type_label_color, 'bp_groups_group_type' );
	}

	return apply_filters( 'bb_get_group_type_label_colors', $bp_group_type_label_color );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_type_label_colors' ) && ! function_exists( 'bb_get_group_type_label_colors' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_type_label_colors()}.
	 *
	 * @deprecated Use bboss_get_group_type_label_colors() instead.
	 */
	function bb_get_group_type_label_colors( $type ) {
		return bboss_get_group_type_label_colors( $type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function will fetch all members.
 * If groups_ids pass in args then return that group related to members.
 * Also, if pass per_page and page in args then it will return members list based on that.
 *
 * @since BuddyBoss 2.0.4
 *
 * @param array $args      {
 * Array of optional arguments.
 *
 * @type array  $group_ids Group ids.
 * @type int    $page      Page of members being requested. Default 1.
 * @type int    $per_page  Members to return per page. Default 20.
 * }
 *
 * @return array
 */
function bboss_get_all_members_for_groups( $args = array() ) {
	static $cache;
	global $wpdb;
	$bp = bboss();
	$r  = array_merge(
		array(
			'page'     => 1,
			'per_page' => 20,
		),
		$args
	);

	$cache_key = md5( maybe_serialize( $r ) );

	if ( isset( $cache[ $cache_key ] ) ) {
		$results = $cache[ $cache_key ];
	} else {
		$sql['select'] = "SELECT DISTINCT user_id FROM {$bp->groups->table_name_members}";
		$sql['where']  = array(
			'is_confirmed = 1',
			'is_banned = 0',
		);

		if ( ! empty( $r['group_ids'] ) ) {
			$sql['where'][] = 'group_id IN ( ' . implode( ',', wp_parse_id_list( $r['group_ids'] ) ) . ' )';
		}

		/**
		 * Filters the Where SQL statement.
		 *
		 * @since BuddyBoss 2.0.4
		 *
		 * @param string $sql         From SQL statement.
		 * @param string $column_name Column name.
		 */
		$sql['where'] = apply_filters( 'bb_get_all_members_for_groups_where_sql', $sql['where'], 'user_id' );

		// Concatenate where statement.
		$sql['where'] = ! empty( $sql['where'] ) ? 'WHERE ' . implode( ' AND ', $sql['where'] ) : '';

		// Set limit query.
		$sql['limit'] = '';
		if ( ! empty( $r['per_page'] ) && ! empty( $r['page'] ) ) {
			$sql['limit'] = $wpdb->prepare( 'LIMIT %d, %d', intval( ( $r['page'] - 1 ) * $r['per_page'] ), intval( $r['per_page'] ) );
		}

		// Get the specific user ids.
		$results = $wpdb->get_col( "{$sql['select']} {$sql['where']} {$sql['limit']}" ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- clauses built just above: table name from buddypress(), constant flags, group ids from wp_parse_id_list(), LIMIT $wpdb->prepare()'d; the where filter is public API.
	}

	return apply_filters( 'bb_get_all_members_for_groups', array_map( 'intval', $results ), $results );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_all_members_for_groups' ) && ! function_exists( 'bb_get_all_members_for_groups' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_all_members_for_groups()}.
	 *
	 * @deprecated Use bboss_get_all_members_for_groups() instead.
	 */
	function bb_get_all_members_for_groups( $args = array() ) {
		return bboss_get_all_members_for_groups( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to display group action buttons.
 *
 * @since BuddyBoss 2.2.8
 *
 * @return void
 */
function bboss_group_single_header_actions() {
	ob_start();
	bboss_nouveau_group_header_buttons();
	bboss_nouveau_group_header_buttons(
		array(
			'type'           => 'subscription',
			'button_element' => 'button',
		)
	);
	bboss_nouveau_group_header_bubble_buttons();

	// Trimmed so the wrapper stays truly empty and the CSS :empty divider check works.
	$actions = trim( ob_get_clean() );
	?>
	<div class="group-actions-absolute"><?php echo $actions; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- buffered output of the group header button templates, which escape their own values. ?></div>
	<?php
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_single_header_actions' ) && ! function_exists( 'bb_group_single_header_actions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_single_header_actions()}.
	 *
	 * @deprecated Use bboss_group_single_header_actions() instead.
	 */
	function bb_group_single_header_actions() {
		return bboss_group_single_header_actions();
	}
}
// @bbwt-com-end compat-layer


/**
 * Update the group member count.
 *
 * @since BuddyBoss 2.3.60
 *
 * @param array $group_ids Array of group IDs.
 *
 * @return void
 */
function bboss_update_group_member_count( $group_ids = array() ) {

	if ( empty( $group_ids ) ) {
		return;
	}

	foreach ( $group_ids as $group_id ) {
		$cache_key = 'bp_group_get_total_member_count_' . $group_id;
		wp_cache_delete( $cache_key, 'bp_groups' );
		BBoss_Groups_Member::refresh_total_member_count_for_group( $group_id );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_group_member_count' ) && ! function_exists( 'bb_update_group_member_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_group_member_count()}.
	 *
	 * @deprecated Use bboss_update_group_member_count() instead.
	 */
	function bb_update_group_member_count( $group_ids = array() ) {
		return bboss_update_group_member_count( $group_ids );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to return groups settings statues.
 *
 * @since BuddyBoss 2.3.70
 *
 * @param string $setting_type Type of group settings.
 *
 * @return array
 */
function bboss_groups_get_settings_status( $setting_type ) {

	$setting_type = str_replace( '-', '_', sanitize_key( $setting_type ) );

	$statuses = array( 'members', 'mods', 'admins' );
	if ( 'message' === $setting_type ) {
		$statuses = array( 'mods', 'admins', 'members' );
	}

	/**
	 * Filters the allowed settings statuses.
	 *
	 * @since BuddyBoss 2.3.70
	 *
	 * @param array  $statuses     The settings statuses.
	 * @param string $setting_type Type of group settings.
	 */
	return apply_filters( 'groups_allowed_' . $setting_type . '_status', $statuses, $setting_type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_settings_status' ) && ! function_exists( 'bb_groups_get_settings_status' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_settings_status()}.
	 *
	 * @deprecated Use bboss_groups_get_settings_status() instead.
	 */
	function bb_groups_get_settings_status( $setting_type ) {
		return bboss_groups_get_settings_status( $setting_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Default group settings fallback function.
 *
 * @since BuddyBoss 2.3.70
 *
 * @param string $setting_type Type of group settings.
 * @param string $val          Value of group settings.
 *
 * @return string
 */
function bboss_groups_settings_default_fallback( $setting_type, $val = '' ) {

	$setting_type = str_replace( '-', '_', sanitize_key( $setting_type ) );

	if ( empty( $val ) ) {
		$val = ( 'message' === $setting_type ) ? 'mods' : 'members';
	}

	/**
	 * Filters to set default value of a group settings.
	 *
	 * @since BuddyBoss 2.3.70
	 *
	 * @param string $val Value of group settings.
	 */
	return apply_filters( 'bp_group_' . $setting_type . '_status_fallback', $val );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_settings_default_fallback' ) && ! function_exists( 'bb_groups_settings_default_fallback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_settings_default_fallback()}.
	 *
	 * @deprecated Use bboss_groups_settings_default_fallback() instead.
	 */
	function bb_groups_settings_default_fallback( $setting_type, $val = '' ) {
		return bboss_groups_settings_default_fallback( $setting_type, $val );
	}
}
// @bbwt-com-end compat-layer


/**
 * Run migration for resolving the issue related to the groups.
 *
 * @since BuddyBoss 2.4.60
 */
function bboss_group_migration() {
	$is_already_run = get_transient( 'bb_group_migration' );

	if ( $is_already_run ) {
		return;
	}

	set_transient( 'bb_group_migration', true, HOUR_IN_SECONDS );

	// When 'group restrict invites' is on, remove subgroup members not in the parent group.
	bboss_groups_migrate_subgroup_member();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_migration' ) && ! function_exists( 'bb_group_migration' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_migration()}.
	 *
	 * @deprecated Use bboss_group_migration() instead.
	 */
	function bb_group_migration() {
		return bboss_group_migration();
	}
}
// @bbwt-com-end compat-layer


/**
 * Migrate subgroup members.
 * When 'group restrict invites' is on, remove subgroup members not in the parent group.
 *
 * @since BuddyBoss 2.4.60
 *
 * @return void
 */
function bboss_groups_migrate_subgroup_member() {
	global $bb_background_updater;
	if (
		true === bboss_enable_group_hierarchies() &&
		true === bboss_enable_group_restrict_invites()
	) {
		// Background job for group membership table.
		$bb_background_updater->push_to_queue(
			array(
				'type'     => 'migration',
				'group'    => 'bb_groups_subgroup_membership',
				'priority' => 5,
				'callback' => 'bboss_update_groups_subgroup_membership_background_process',
				'args'     => array(),
			)
		);
		$bb_background_updater->save()->dispatch();

		// Background job for group invite table.
		$bb_background_updater->push_to_queue(
			array(
				'type'     => 'migration',
				'group'    => 'bb_groups_subgroup_invitation',
				'priority' => 5,
				'callback' => 'bboss_update_groups_invitation_background_process',
				'args'     => array(),
			)
		);
		$bb_background_updater->save()->schedule_event();

		// Background job for group membership table.
		$bb_background_updater->push_to_queue(
			array(
				'type'     => 'migration',
				'group'    => 'bb_groups_subgroup_membership',
				'priority' => 5,
				'callback' => 'bboss_update_groups_subgroup_membership_background_process',
				'args'     => array(),
			)
		);
		$bb_background_updater->save()->schedule_event();

		// Background job for group invite table.
		$bb_background_updater->push_to_queue(
			array(
				'type'     => 'migration',
				'group'    => 'bb_groups_subgroup_invitation',
				'priority' => 5,
				'callback' => 'bboss_update_groups_invitation_background_process',
				'args'     => array(),
			)
		);
		$bb_background_updater->save()->schedule_event();

		// Background job for group membership table.
		$bb_background_updater->push_to_queue(
			array(
				'type'     => 'migration',
				'group'    => 'bb_groups_subgroup_membership',
				'priority' => 5,
				'callback' => 'bboss_update_groups_subgroup_membership_background_process',
				'args'     => array(),
			)
		);
		$bb_background_updater->save()->schedule_event();

		// Background job for group invite table.
		$bb_background_updater->push_to_queue(
			array(
				'type'     => 'migration',
				'group'    => 'bb_groups_subgroup_invitation',
				'priority' => 5,
				'callback' => 'bboss_update_groups_invitation_background_process',
				'args'     => array(),
			)
		);
		$bb_background_updater->save()->schedule_event();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_migrate_subgroup_member' ) && ! function_exists( 'bb_groups_migrate_subgroup_member' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_migrate_subgroup_member()}.
	 *
	 * @deprecated Use bboss_groups_migrate_subgroup_member() instead.
	 */
	function bb_groups_migrate_subgroup_member() {
		return bboss_groups_migrate_subgroup_member();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to run subgroup membership removal within background process.
 *
 * @since BuddyBoss 2.4.60
 *
 * @return void
 */
function bboss_update_groups_subgroup_membership_background_process() {
	global $wpdb, $bp, $bb_background_updater;

	$table_name = $bb_background_updater::$table_name;
	$limit      = (int) apply_filters( 'bb_limit_subgroup_membership_migration', 50 );

	$sql = "SELECT gm.group_id, gm.user_id
		FROM {$bp->groups->table_name_members} gm
		INNER JOIN {$bp->groups->table_name} g ON gm.group_id = g.id
		LEFT JOIN {$bp->groups->table_name_members} pgm ON pgm.group_id = g.parent_id AND pgm.user_id = gm.user_id
		WHERE g.parent_id != 0 AND gm.is_admin = 0 AND gm.is_mod = 0 AND gm.is_confirmed = 1 AND pgm.group_id IS NULL
		ORDER BY pgm.group_id, g.id LIMIT {$limit};";

	// phpcs:ignore
	$groups = $wpdb->get_results( $sql );

	if (
		empty( $groups ) ||
		true !== bboss_enable_group_hierarchies() ||
		true !== bboss_enable_group_restrict_invites()
	) {
		// Delete remaining background processes.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$table_name} WHERE `type` = %s AND `group` = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				'migration',
				'bb_groups_subgroup_membership'
			)
		);

		return;
	}

	// Remove members from subgroups.
	foreach ( $groups as $group ) {
		bboss_groups_leave_group( $group->group_id, $group->user_id );
	}

	$total_bg = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT count(DISTINCT id) as total FROM {$table_name} WHERE `type` = %s AND `group` = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			'migration',
			'bb_groups_subgroup_membership'
		)
	);

	// If total background job is more than 4 then don't create new background job.
	if ( ! empty( $total_bg->total ) && $total_bg->total > 4 ) {
		return;
	}

	$bb_background_updater->push_to_queue(
		array(
			'type'     => 'migration',
			'group'    => 'bb_groups_subgroup_membership',
			'priority' => 5,
			'callback' => 'bboss_update_groups_subgroup_membership_background_process',
			'args'     => array(),
		)
	);

	$bb_background_updater->save()->schedule_event();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_groups_subgroup_membership_background_process' ) && ! function_exists( 'bb_update_groups_subgroup_membership_background_process' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_groups_subgroup_membership_background_process()}.
	 *
	 * @deprecated Use bboss_update_groups_subgroup_membership_background_process() instead.
	 */
	function bb_update_groups_subgroup_membership_background_process() {
		return bboss_update_groups_subgroup_membership_background_process();
	}
}
// @bbwt-com-end compat-layer



/**
 * Function to run group invites removal within background process.
 *
 * @since BuddyBoss 2.4.60
 *
 * @return void
 */
function bboss_update_groups_invitation_background_process() {
	global $wpdb, $bp, $bb_background_updater;

	$table_name = $bb_background_updater::$table_name;
	$limit      = (int) apply_filters( 'bb_limit_subgroup_membership_migration', 50 );

	$invites_table_name = BBoss_Invitation_Manager::get_table_name();

	$sql = "SELECT i.user_id, i.item_id, i.type FROM {$invites_table_name} i
			INNER JOIN {$bp->groups->table_name} g ON g.id = i.item_id
			LEFT JOIN {$bp->groups->table_name_members} gm ON gm.group_id = g.parent_id AND gm.user_id = i.user_id
			WHERE g.parent_id != 0 AND gm.group_id IS NULL
			ORDER BY i.id LIMIT {$limit};";

	// phpcs:ignore
	$group_invitations = $wpdb->get_results( $sql );

	if (
		empty( $group_invitations ) ||
		true !== bboss_enable_group_hierarchies() ||
		true !== bboss_enable_group_restrict_invites()
	) {
		// Delete remaining background processes.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$table_name} WHERE `type` = %s AND `group` = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				'migration',
				'bb_groups_subgroup_invitation'
			)
		);

		return;
	}

	// Remove group invite where user is not a member of parent group.
	foreach ( $group_invitations as $invitation ) {
		if ( 'request' === $invitation->type ) {
			bboss_groups_reject_membership_request( false, $invitation->user_id, $invitation->item_id );
		} else {
			bboss_groups_delete_invite( $invitation->user_id, $invitation->item_id );
		}
	}

	$total_bg = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT count(DISTINCT id) as total FROM {$table_name} WHERE `type` = %s AND `group` = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			'migration',
			'bb_groups_subgroup_invitation'
		)
	);

	// If total background job is more than 4 then don't create new background job.
	if ( ! empty( $total_bg->total ) && $total_bg->total > 4 ) {
		return;
	}

	$bb_background_updater->push_to_queue(
		array(
			'type'     => 'migration',
			'group'    => 'bb_groups_subgroup_invitation',
			'priority' => 5,
			'callback' => 'bboss_update_groups_invitation_background_process',
			'args'     => array(),
		)
	);

	$bb_background_updater->save()->schedule_event();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_groups_invitation_background_process' ) && ! function_exists( 'bb_update_groups_invitation_background_process' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_groups_invitation_background_process()}.
	 *
	 * @deprecated Use bboss_update_groups_invitation_background_process() instead.
	 */
	function bb_update_groups_invitation_background_process() {
		return bboss_update_groups_invitation_background_process();
	}
}
// @bbwt-com-end compat-layer


/**
 * Fetch all top level parent group ids.
 *
 * @since BuddyBoss 2.4.70
 *
 * @param int $group_id Group ID.
 *
 * @return array
 */
function bboss_get_parent_group_ids( $group_id ) {
	global $wpdb, $bp;

	$parent_groups = array();

	if ( empty( $group_id ) ) {
		return $parent_groups;
	}

	$current_group_id = $group_id;

	while ( 0 !== $current_group_id ) {
		// phpcs:ignore
		$parent_id = $wpdb->get_var( $wpdb->prepare( "SELECT parent_id FROM {$bp->groups->table_name} WHERE id = %d", $current_group_id ) );

		if ( ! empty( $parent_id ) ) {
			// If a parent group exists, add it to the array.
			$parent_groups[]  = $parent_id;
			$current_group_id = $parent_id;
		} else {
			// If there's no parent group (0), break out of the loop.
			break;
		}
	}

	return $parent_groups;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_parent_group_ids' ) && ! function_exists( 'bb_get_parent_group_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_parent_group_ids()}.
	 *
	 * @deprecated Use bboss_get_parent_group_ids() instead.
	 */
	function bb_get_parent_group_ids( $group_id ) {
		return bboss_get_parent_group_ids( $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to add child group members to the parent groups.
 *
 * @since BuddyBoss 2.4.70
 *
 * @param int   $group_id         Current group ids.
 * @param array $parent_group_ids Array of int values for the parent groups.
 *
 * @return void
 */
function bboss_groups_add_subgroup_members( $group_id, $parent_group_ids ) {
	global $bb_background_updater;
	if (
		true === bboss_enable_group_hierarchies() &&
		true === bboss_enable_group_restrict_invites() &&
		! empty( $parent_group_ids )
	) {
		foreach ( $parent_group_ids as $parent_group_id ) {
			// Background job to add child group members to the parent groups.
			$bb_background_updater->push_to_queue(
				array(
					'type'     => 'groups',
					'group'    => 'bb_groups_add_subgroup_members',
					'priority' => 5,
					'callback' => 'bboss_update_groups_members_background_process',
					'args'     => array( $group_id, $parent_group_id ),
				)
			);
			$bb_background_updater->save()->dispatch();
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_add_subgroup_members' ) && ! function_exists( 'bb_groups_add_subgroup_members' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_add_subgroup_members()}.
	 *
	 * @deprecated Use bboss_groups_add_subgroup_members() instead.
	 */
	function bb_groups_add_subgroup_members( $group_id, $parent_group_ids ) {
		return bboss_groups_add_subgroup_members( $group_id, $parent_group_ids );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to add child group members to the parent group.
 *
 * @since BuddyBoss 2.4.70
 *
 * @param int $group_id  Group ID.
 * @param int $parent_id Parent group id.
 *
 * @return void
 */
function bboss_update_groups_members_background_process( $group_id, $parent_id ) {
	global $wpdb, $bp, $bb_background_updater;

	if (
		empty( $group_id ) ||
		empty( $parent_id )
	) {
		return;
	}

	$limit = (int) apply_filters( 'bb_limit_update_groups_members', 30 );

	$sql = $wpdb->prepare(
		// phpcs:ignore
		"SELECT gm1.user_id FROM {$bp->groups->table_name_members} AS gm1 LEFT JOIN {$bp->groups->table_name_members} AS gm2 ON gm1.user_id = gm2.user_id AND gm2.group_id = %d WHERE gm1.group_id = %d AND gm2.user_id IS NULL ORDER BY gm1.user_id ASC LIMIT %d;",
		$parent_id,
		$group_id,
		$limit
	);

	// phpcs:ignore
	$members = $wpdb->get_col( $sql );

	if (
		empty( $members ) ||
		true !== bboss_enable_group_hierarchies() ||
		true !== bboss_enable_group_restrict_invites()
	) {
		return;
	}

	foreach ( $members as $member ) {
		bboss_groups_join_group( $parent_id, $member );
	}

	// Background job to add child group members to the parent groups.
	$bb_background_updater->push_to_queue(
		array(
			'type'     => 'groups',
			'group'    => 'bb_groups_add_subgroup_members',
			'priority' => 5,
			'callback' => 'bboss_update_groups_members_background_process',
			'args'     => array( $group_id, $parent_id ),
		)
	);
	$bb_background_updater->save()->schedule_event();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_groups_members_background_process' ) && ! function_exists( 'bb_update_groups_members_background_process' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_groups_members_background_process()}.
	 *
	 * @deprecated Use bboss_update_groups_members_background_process() instead.
	 */
	function bb_update_groups_members_background_process( $group_id, $parent_id ) {
		return bboss_update_groups_members_background_process( $group_id, $parent_id );
	}
}
// @bbwt-com-end compat-layer



function bboss_groups_members( $group_id = 0, $role = array( 'member', 'mod', 'admin' ) ) {

	if ( ! $group_id ) {
		$group_id = bboss_get_group_id();
	}

	if ( ! $group_id ) {
		return '';
	}

	$members = new \BBoss_Group_Member_Query(
		array(
			'group_id'     => $group_id,
			'per_page'     => 3,
			'page'         => 1,
			'group_role'   => $role,
			'exclude'      => false,
			'search_terms' => false,
			'type'         => 'active',
		)
	);

	$total   = $members->total_users;
	$members = array_values( $members->results );

	if ( ! empty( $members ) ) {
		?>
		<span class="bb-group-members">
		<?php
		foreach ( $members as $member ) {
			$avatar = bboss_core_fetch_avatar(
				array(
					'item_id'    => $member->ID,
					'avatar_dir' => 'avatars',
					'object'     => 'user',
					'type'       => 'thumb',
					'html'       => false,
				)
			);
			?>
			<span class="bb-group-member" data-bp-tooltip-pos="down" data-bp-tooltip="<?php echo esc_attr( bboss_core_get_user_displayname( $member->ID ) ); ?>">
				<a href="<?php echo esc_url( bboss_core_get_user_domain( $member->ID ) ); ?>">
					<img src="<?php echo esc_url( $avatar ); ?>"
						alt="<?php echo esc_attr( bboss_core_get_user_displayname( $member->ID ) ); ?>" class="round" />
				</a>
			</span>
			<?php
		}

		if ( $total - count( $members ) !== 0 ) {
			$member_count = (int) ( $total - count( $members ) );
			$member_label = ( 1 === (int) $member_count ) ? esc_html__( 'Member', 'buddyboss' ) : esc_html__( 'Members', 'buddyboss' );
			?>
			<span class="bb-group-member count-wrap">
				<a href="<?php echo esc_url( bboss_get_group_permalink() . 'members' ); ?>">+
					<?php
					printf(
						'%s<span class="bb-rl-group-member-count-label"> %s</span>',
						esc_html( $member_count ),
						esc_html( $member_label )
					);
					?>
				</a>
			</span>
			<?php
		}

		do_action( 'bb_groups_members_after', $group_id );
		?>
		</span>
		<?php
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_members' ) && ! function_exists( 'bb_groups_members' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_members()}.
	 *
	 * @deprecated Use bboss_groups_members() instead.
	 */
	function bb_groups_members( $group_id = 0, $role = array( 'member', 'mod', 'admin' ) ) {
		return bboss_groups_members( $group_id, $role );
	}
}
// @bbwt-com-end compat-layer


/**
 * Resolves a group type key from a provided value for use in the group shortcode.
 *
 * Accepts a group type key or a group type post ID and returns the corresponding key.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param string|int $type Group type key or post ID.
 *
 * @return string Group type key.
 */
function bboss_group_type_shortcode_resolve_key( $type ) {
	$type = trim( (string) $type );

	if ( '' === $type ) {
		return '';
	}

	$key = str_replace( array( ' ', ',' ), array( '-', '-' ), strtolower( $type ) );

	// A registered key wins outright (this also covers a key that happens to be
	// all-digits). Only when the value is not a registered key and is purely
	// numeric do we treat it as a legacy group type post ID and resolve its key.
	if ( null === bboss_groups_get_group_type_object( $key ) && ctype_digit( $type ) ) {
		$type_post = get_post( absint( $type ) );

		if (
			$type_post instanceof WP_Post
			&& bboss_groups_get_group_type_post_type() === $type_post->post_type
		) {
			$resolved_key = bboss_group_get_group_type_key( $type_post->ID );

			if ( ! empty( $resolved_key ) ) {
				$key = sanitize_key( $resolved_key );
			}
		}
	}

	/**
	 * Filter resolved group type key for shortcode usage.
	 *
	 * @since BuddyBoss 3.5.0
	 *
	 * @param string $key  The resolved group type key.
	 * @param string $type The original type value passed in.
	 */
	return apply_filters( 'bb_group_type_shortcode_resolve_key', $key, $type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_type_shortcode_resolve_key' ) && ! function_exists( 'bb_group_type_shortcode_resolve_key' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_type_shortcode_resolve_key()}.
	 *
	 * @deprecated Use bboss_group_type_shortcode_resolve_key() instead.
	 */
	function bb_group_type_shortcode_resolve_key( $type ) {
		return bboss_group_type_shortcode_resolve_key( $type );
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start paid-extras
/**
 * Whether group membership changes should be recorded for BuddyBoss Add-ons to replay.
 *
 * Group subscriptions moved to BuddyBoss Add-ons, which creates and removes a member's
 * `group` subscription when the membership changes. While its module is not loaded
 * (Add-ons not yet installed, inactive, below the required version or not licensed),
 * those changes are recorded instead, so the module can replay them once it is back.
 *
 * Only sites that use group subscriptions record: a site that never had a `group`
 * subscription and never loaded the module has nothing to keep in step. The answer is
 * kept in `bb_group_subscription_gap_tracking`; the module sets it to 1 whenever it
 * loads. A limit keeps a site that never brings the module back from growing without
 * bound; the replay re-checks the current membership, so a change dropped past the
 * limit cannot leave a former member subscribed.
 *
 * @since BuddyBoss 3.7.0
 *
 * @return bool True when the change should be recorded.
 */
function bboss_groups_should_record_subscription_gap() {
	global $wpdb;

	if ( did_action( 'bb_addons_group_subscription_loaded' ) ) {
		return false;
	}

	$tracking = bboss_get_option( 'bb_group_subscription_gap_tracking', '' );

	if ( '' === $tracking ) {
		$subscription_tbl = $wpdb->base_prefix . 'bb_notifications_subscriptions';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $subscription_tbl ) ) );
		$has_rows     = false;

		if ( $table_exists ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$has_rows = (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$subscription_tbl} WHERE type = %s LIMIT 1", 'group' ) );
		}

		$tracking = $has_rows ? 1 : 0;
		bboss_update_option( 'bb_group_subscription_gap_tracking', $tracking );
	}

	if ( ! $tracking ) {
		return false;
	}

	/**
	 * Filters the maximum number of recorded membership changes.
	 *
	 * A safety limit so a site that never brings the module back does not grow its
	 * group meta without bound. Changes after the limit are not recorded.
	 *
	 * @since BuddyBoss 3.7.0
	 *
	 * @param int $limit Maximum number of recorded changes. Default 100000.
	 */
	$limit = (int) apply_filters( 'bb_group_subscription_gap_limit', 100000 );

	return (int) bboss_get_option( 'bb_group_subscription_gap_count', 0 ) < $limit;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_should_record_subscription_gap' ) && ! function_exists( 'bb_groups_should_record_subscription_gap' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_should_record_subscription_gap()}.
	 *
	 * @deprecated Use bboss_groups_should_record_subscription_gap() instead.
	 */
	function bb_groups_should_record_subscription_gap() {
		return bboss_groups_should_record_subscription_gap();
	}
}
// @bbwt-com-end compat-layer


/**
 * Record a group membership change for BuddyBoss Add-ons to replay.
 *
 * Each change is its own group meta row, so concurrent requests never overwrite
 * one another, and the rows keep their order. See bboss_groups_should_record_subscription_gap().
 *
 * @since BuddyBoss 3.7.0
 *
 * @param int    $group_id      ID of the group.
 * @param int    $user_id       ID of the user.
 * @param string $action        'save', 'remove' or 'delete', matching the membership hook.
 * @param bool   $is_member_add Optional. For 'save': whether the membership row was inserted.
 * @param int    $is_confirmed  Optional. For 'save': the membership's is_confirmed value.
 * @param int    $is_banned     Optional. For 'save': the membership's is_banned value.
 *
 * @return void
 */
function bboss_groups_record_subscription_gap( $group_id, $user_id, $action, $is_member_add = false, $is_confirmed = 0, $is_banned = 0 ) {
	if ( empty( $group_id ) || empty( $user_id ) || ! bboss_groups_should_record_subscription_gap() ) {
		return;
	}

	bboss_groups_add_groupmeta(
		(int) $group_id,
		'_bb_group_subscription_gap',
		array(
			'action'        => $action,
			'user_id'       => (int) $user_id,
			'is_member_add' => (bool) $is_member_add,
			'is_confirmed'  => (int) $is_confirmed,
			'is_banned'     => (int) $is_banned,
			'blog_id'       => get_current_blog_id(),
		)
	);

	bboss_update_option( 'bb_group_subscription_gap_count', (int) bboss_get_option( 'bb_group_subscription_gap_count', 0 ) + 1 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_record_subscription_gap' ) && ! function_exists( 'bb_groups_record_subscription_gap' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_record_subscription_gap()}.
	 *
	 * @deprecated Use bboss_groups_record_subscription_gap() instead.
	 */
	function bb_groups_record_subscription_gap( $group_id, $user_id, $action, $is_member_add = false, $is_confirmed = 0, $is_banned = 0 ) {
		return bboss_groups_record_subscription_gap( $group_id, $user_id, $action, $is_member_add, $is_confirmed, $is_banned );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end paid-extras
