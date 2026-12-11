<?php
/**
 * BuddyBoss Tools panel.
 *
 * @package BuddyBoss\Core
 * @since BuddyPress 2.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;


/**
 * Get the array of the repair list.
 *
 * @return array
 */
function bboss_admin_repair_list() {
	$repair_list = array();

	// Members:
	// - member count
	// - last_activity migration (2.0).
	$repair_list[20] = array(
		'bp-total-member-count',
		esc_html__( 'Repair total members count', 'buddyboss' ),
		'bboss_admin_repair_count_members',
	);

	$repair_list[25] = array(
		'bp-last-activity',
		esc_html__( 'Repair member "last activity" data', 'buddyboss' ),
		'bboss_admin_repair_last_activity',
	);

	// Xprofile:
	// - default xprofile groups/fields
	$repair_list[35] = array(
		'bp-xprofile-fields',
		esc_html__( 'Repair default profile set and fields', 'buddyboss' ),
		'bboss_repair_default_profiles_fields',
	);

	$repair_list[36] = array(
		'bp-xprofile-wordpress-resync',
		esc_html__( 'Re-sync BuddyBoss profile fields to WordPress profile fields', 'buddyboss' ),
		'bboss_resync_xprofile_wordpress_fields',
	);

	$repair_list[37] = array(
		'bp-wordpress-xprofile-resync',
		esc_html__( 'Re-sync WordPress profile fields to BuddyBoss profile fields', 'buddyboss' ),
		'bboss_resync_wordpress_xprofile_fields',
	);

	$repair_list[38] = array(
		'bp-wordpress-update-display-name',
		esc_html__( 'Update display name to selected format in profile settings', 'buddyboss' ),
		'bboss_xprofile_update_display_names',
	);

	// Connections:
	// - user friend count.
	if ( bboss_is_active( 'friends' ) ) {
		$repair_list[0] = array(
			'bp-user-friends',
			esc_html__( 'Repair total connections count for each member', 'buddyboss' ),
			'bboss_admin_repair_friend_count',
		);
	}

	// Group repair actions.
	if ( bboss_is_active( 'groups' ) ) {

		// User group count.
		$repair_list[10] = array(
			'bp-group-count',
			esc_html__( 'Repair total groups count for each member', 'buddyboss' ),
			'bboss_admin_repair_group_count',
		);

		// Recalculate group members count for each group.
		$repair_list[124] = array(
			'bp-group-members-count',
			esc_html__( 'Recalculate the total members count for each group', 'buddyboss' ),
			'bboss_admin_repair_group_member_count',
		);
	}

	// Blogs:
	// - user blog count.
	if ( bboss_is_active( 'blogs' ) ) {
		$repair_list[90] = array(
			'bp-blog-records',
			esc_html__( 'Repopulate site tracking records', 'buddyboss' ),
			'bboss_admin_repair_blog_records',
		);
	}

	// Emails:
	// - install missing emails.
	$repair_list[99] = array(
		'bp-missing-emails',
		esc_html__( 'Install missing emails (restore missing emails from defaults)', 'buddyboss' ),
		'bboss_admin_install_emails',
		( isset( $_GET['tool'] ) && 'bp-reinstall-emails' === $_GET['tool'] ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only preselects a repair tool.
	);

	// - reinstall emails.
	$repair_list[100] = array(
		'bp-reinstall-emails',
		esc_html__( 'Reset emails (delete and restore from defaults)', 'buddyboss' ),
		'bboss_admin_reinstall_emails',
		( isset( $_GET['tool'] ) && 'bp-missing-emails' === $_GET['tool'] ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only preselects a repair tool.
	);

	// Check whether member type is enabled.
	if ( true === bboss_member_type_enable_disable() ) {
		$member_types      = bboss_get_active_member_types();
		$existing_selected = bboss_member_type_default_on_registration();
		if ( isset( $member_types ) && ! empty( $member_types ) && '' !== $existing_selected ) {
			// - Assign default member type.
			$repair_list[101] = array(
				'bp-assign-member-type',
				esc_html__( 'Assign members without a profile type to the default profile type (excludes admins)', 'buddyboss' ),
				'bboss_admin_assign_member_type',
			);
		}
	}

	// Update user activity favorites data (only when Reactions feature is enabled).
	if ( bboss_is_active( 'activity' ) && function_exists( 'bboss_is_reactions_feature_enabled' ) && bboss_is_reactions_feature_enabled() ) {
		$repair_list[85] = array(
			'bp-sync-activity-favourite',
			esc_html__( 'Migrate BuddyPress activity favourites to BuddyBoss reactions table', 'buddyboss' ),
			'bboss_admin_update_activity_favourite',
		);
	}

	// Invitations:
	// - maybe create the database table and migrate any existing group invitations.
	$repair_list[110] = array(
		'bp-invitations-table',
		esc_html__( 'Create the database table for Invitations and migrate existing group invitations if needed', 'buddyboss' ),
		'bboss_admin_invitations_table',
	);

	// Sync profile completion widget.
	$repair_list[111] = array(
		'bp-sync-profile-completion-widget',
		esc_html__( 'Re-Sync Profile Completion widget profile photo status', 'buddyboss' ),
		'bboss_sync_profile_completion_widget',
	);

	// Activity topics: drop relationship rows left behind by activities deleted before PROD-10670.
	if ( bboss_is_active( 'activity' ) && function_exists( 'bboss_activity_topics_manager_instance' ) ) {
		$repair_list[113] = array(
			'bp-activity-topic-relationships',
			esc_html__( 'Remove activity topic relationships whose activity no longer exists', 'buddyboss' ),
			'bboss_admin_repair_activity_topic_relationships',
		);
	}

	ksort( $repair_list );

	/**
	 * Filters the array of the repair list.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param array $repair_list Array of values for the Repair list options.
	 */
	return (array) apply_filters( 'bp_repair_list', $repair_list );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_repair_list' ) && ! function_exists( 'bp_admin_repair_list' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_repair_list()}.
	 *
	 * @deprecated Use bboss_admin_repair_list() instead.
	 */
	function bp_admin_repair_list() {
		return bboss_admin_repair_list();
	}
}
// @bbwt-com-end compat-layer


/**
 * Recalculate friend counts for each user.
 *
 * @since BuddyPress 2.0.0
 *
 * @return array
 */
function bboss_admin_repair_friend_count() {
	global $wpdb;

	if ( ! bboss_is_active( 'friends' ) ) {
		return;
	}

	/* translators: %s: the result of the action performed by the repair tool. */
	$statement = __( 'Repairing total connections count for each member &hellip; %s', 'buddyboss' );
	$result    = __( 'Failed!', 'buddyboss' );

	$sql_delete = "DELETE FROM {$wpdb->usermeta} WHERE meta_key IN ( 'total_friend_count' );";
	if ( is_wp_error( $wpdb->query( $sql_delete ) ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- $sql_delete is a static literal: usermeta table name from $wpdb, fixed meta_key, no variable input.
		return array( 1, sprintf( $statement, $result ) );
	}

	$bp = bboss();

	// Walk through all users on the site.
	$total_users = $wpdb->get_row( "SELECT count(ID) as c FROM {$wpdb->users}" )->c;

	$updated = array();
	if ( $total_users > 0 ) {
		$per_query = 500;
		$offset    = 0;
		while ( $offset < $total_users ) {
			// Only bother updating counts for users who actually have friendships.
			$friendships = $wpdb->get_results( $wpdb->prepare( "SELECT initiator_user_id, friend_user_id FROM {$bp->friends->table_name} WHERE is_confirmed = 1 AND ( ( initiator_user_id > %d AND initiator_user_id <= %d ) OR ( friend_user_id > %d AND friend_user_id <= %d ) )", $offset, $offset + $per_query, $offset, $offset + $per_query ) );

			// The previous query will turn up duplicates, so we
			// filter them here.
			foreach ( $friendships as $friendship ) {
				if ( ! isset( $updated[ $friendship->initiator_user_id ] ) ) {
					BBoss_Friends_Friendship::total_friend_count( $friendship->initiator_user_id );
					$updated[ $friendship->initiator_user_id ] = 1;
				}

				if ( ! isset( $updated[ $friendship->friend_user_id ] ) ) {
					BBoss_Friends_Friendship::total_friend_count( $friendship->friend_user_id );
					$updated[ $friendship->friend_user_id ] = 1;
				}
			}

			$offset += $per_query;
		}
	} else {
		return array( 2, sprintf( $statement, $result ) );
	}

	return array(
		'status'  => 1,
		'message' => sprintf( $statement, __( 'Complete!', 'buddyboss' ) ),
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_repair_friend_count' ) && ! function_exists( 'bp_admin_repair_friend_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_repair_friend_count()}.
	 *
	 * @deprecated Use bboss_admin_repair_friend_count() instead.
	 */
	function bp_admin_repair_friend_count() {
		return bboss_admin_repair_friend_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Recalculate group counts for each user.
 *
 * @since BuddyPress 2.0.0
 *
 * @return array
 */
function bboss_admin_repair_group_count() {
	global $wpdb;

	if ( ! bboss_is_active( 'groups' ) ) {
		return;
	}

	/* translators: %s: the result of the action performed by the repair tool. */
	$statement = __( 'Repairing total groups count for each member &hellip; %s', 'buddyboss' );
	$result    = __( 'Failed!', 'buddyboss' );

	$bp            = bboss();
	$members_table = $bp->groups->table_name_members;
	$meta_key      = bboss_get_user_meta_key( 'total_group_count' );

	// Refresh every member once, in user ID order (keyset paging covers IDs above the user
	// count too). Counts are overwritten in place, so a run that stops part-way leaves the
	// rest as they were instead of deleting every count up front.
	$per_query = 500;
	$last_id   = 0;
	do {
		$users = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT user_id FROM {$members_table} WHERE is_confirmed = 1 AND is_banned = 0 AND user_id > %d ORDER BY user_id ASC LIMIT %d", $last_id, $per_query ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name from buddypress(); values prepared.

		foreach ( $users as $user_id ) {
			BBoss_Groups_Member::refresh_total_group_count_for_user( $user_id );

			// update_user_meta() primes the user's whole meta cache; drop it so memory stays flat.
			wp_cache_delete( $user_id, 'user_meta' );
		}

		$batch_size = count( $users );
		if ( $batch_size > 0 ) {
			$last_id = (int) end( $users );
		}
	} while ( $batch_size === $per_query );

	// Remove counts left on users who no longer belong to any group.
	$deleted = $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE meta_key = %s AND user_id NOT IN ( SELECT user_id FROM {$members_table} WHERE is_confirmed = 1 AND is_banned = 0 )", $meta_key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table names from $wpdb and buddypress(); value prepared.
	if ( false === $deleted ) {
		return array( 1, sprintf( $statement, $result ) );
	}

	return array(
		'status'  => 1,
		'message' => sprintf( $statement, __( 'Complete!', 'buddyboss' ) ),
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_repair_group_count' ) && ! function_exists( 'bp_admin_repair_group_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_repair_group_count()}.
	 *
	 * @deprecated Use bboss_admin_repair_group_count() instead.
	 */
	function bp_admin_repair_group_count() {
		return bboss_admin_repair_group_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Recalculate user-to-blog relationships and useful blog meta data.
 *
 * @since BuddyPress 2.1.0
 *
 * @return array
 */
function bboss_admin_repair_blog_records() {

	// Description of this tool, displayed to the user.
	/* translators: %s: the result of the action performed by the repair tool. */
	$statement = __( 'Repopulating Blogs records&hellip; %s', 'buddyboss' );

	// Default to failure text.
	$result = __( 'Failed!', 'buddyboss' );

	// Default to unrepaired.
	$repair = false;

	// Run function if blogs component is active.
	if ( bboss_is_active( 'blogs' ) ) {
		$repair = bboss_blogs_record_existing_blogs();
	}

	// Setup success/fail messaging.
	if ( true === $repair ) {
		$result = __( 'Complete!', 'buddyboss' );
	}

	// All done!
	return array(
		'status'  => 1,
		'message' => sprintf( $statement, $result ),
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_repair_blog_records' ) && ! function_exists( 'bp_admin_repair_blog_records' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_repair_blog_records()}.
	 *
	 * @deprecated Use bboss_admin_repair_blog_records() instead.
	 */
	function bp_admin_repair_blog_records() {
		return bboss_admin_repair_blog_records();
	}
}
// @bbwt-com-end compat-layer


/**
 * Recalculate the total number of active site members.
 *
 * @since BuddyPress 2.0.0
 */
function bboss_admin_repair_count_members() {
	/* translators: %s: the result of the action performed by the repair tool. */
	$statement = __( 'Repairing total members count &hellip; %s', 'buddyboss' );
	delete_transient( 'bp_active_member_count' );
	bboss_core_get_active_member_count();

	return array(
		'status'  => 1,
		'message' => sprintf( $statement, __( 'Complete!', 'buddyboss' ) ),
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_repair_count_members' ) && ! function_exists( 'bp_admin_repair_count_members' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_repair_count_members()}.
	 *
	 * @deprecated Use bboss_admin_repair_count_members() instead.
	 */
	function bp_admin_repair_count_members() {
		return bboss_admin_repair_count_members();
	}
}
// @bbwt-com-end compat-layer


/**
 * Repair user last_activity data.
 *
 * Re-runs the migration from usermeta introduced in BP 2.0.
 *
 * @since BuddyPress 2.0.0
 */
function bboss_admin_repair_last_activity() {
	/* translators: %s: the result of the action performed by the repair tool. */
	$statement = __( 'Repairing member "last activity" data &hellip; %s', 'buddyboss' );
	bboss_last_activity_migrate();

	return array(
		'status'  => 1,
		'message' => sprintf( $statement, __( 'Complete!', 'buddyboss' ) ),
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_repair_last_activity' ) && ! function_exists( 'bp_admin_repair_last_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_repair_last_activity()}.
	 *
	 * @deprecated Use bboss_admin_repair_last_activity() instead.
	 */
	function bp_admin_repair_last_activity() {
		return bboss_admin_repair_last_activity();
	}
}
// @bbwt-com-end compat-layer


/**
 * Repair default profile fields.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_repair_default_profiles_fields() {
	global $wpdb;

	$bp_prefix = bboss_core_get_table_prefix();

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	require_once bboss()->plugin_dir . '/bboss-core/admin/bboss-core-admin-schema.php';

	bboss_core_install_default_profiles_fields();

	if ( ! bboss_get_option( 'bp-xprofile-base-group-id' ) ) {
		bboss_update_option( 'bp-xprofile-base-group-id', 1 );
	}

	if ( ! bboss_get_option( 'bp-xprofile-firstname-field-id' ) ) {
		bboss_update_option( 'bp-xprofile-firstname-field-id', 1 );
	}

	// First name field id.
	$first_name_id = bboss_xprofile_firstname_field_id();

	// Last name field id.
	$last_name_id = bboss_xprofile_lastname_field_id();

	// Nickname field id.
	$nickname_id = bboss_xprofile_nickname_field_id();

	// Query to remove all duplicate first name fields.
	$first_name = $wpdb->prepare( "DELETE FROM {$bp_prefix}bp_xprofile_fields WHERE can_delete = %d AND parent_id = %d AND is_required = %d AND name = %s AND type = %s AND id != %d", 0, 0, 1, 'First Name', 'textbox', $first_name_id );

	// Query to remove all duplicate last name fields.
	$last_name = $wpdb->prepare( "DELETE FROM {$bp_prefix}bp_xprofile_fields WHERE can_delete = %d AND parent_id = %d AND is_required = %d AND name = %s AND type = %s AND id != %d", 0, 0, 1, 'Last Name', 'textbox', $last_name_id );

	// Query to remove all duplicate nick name fields.
	$nick_name = $wpdb->prepare( "DELETE FROM {$bp_prefix}bp_xprofile_fields WHERE can_delete = %d AND parent_id = %d AND is_required = %d AND name = %s AND type = %s AND id != %d", 0, 0, 1, 'Nickname', 'textbox', $nickname_id );

	// Remove all duplicate first name fields.
	$wpdb->query( $first_name ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- $first_name is the return of $wpdb->prepare() above (table from bp_core_get_table_prefix(), every value bound as %d/%s, kept-field id %d).

	// Remove all duplicate last name fields.
	$wpdb->query( $last_name ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- $last_name is the return of $wpdb->prepare() above (table from bp_core_get_table_prefix(), every value bound as %d/%s, kept-field id %d).

	// Remove all duplicate nick name fields.
	$wpdb->query( $nick_name ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- $nick_name is the return of $wpdb->prepare() above (table from bp_core_get_table_prefix(), every value bound as %d/%s, kept-field id %d).

	// Clear profile completion data
	bboss_core_xprofile_clear_all_user_progress_cache();

	/* translators: %s: the result of the action performed by the repair tool. */
	$statement = __( 'Repairing default profile set and fields &hellip; %s', 'buddyboss' );

	return array(
		'status'  => 1,
		'message' => sprintf( $statement, __( 'Complete!', 'buddyboss' ) ),
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_repair_default_profiles_fields' ) && ! function_exists( 'repair_default_profiles_fields' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_repair_default_profiles_fields()}.
	 *
	 * @deprecated Use bboss_repair_default_profiles_fields() instead.
	 */
	function repair_default_profiles_fields() {
		return bboss_repair_default_profiles_fields();
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove activity topic relationship rows whose activity no longer exists.
 *
 * Batched through the paginated repair protocol (`status: running` + `offset`), idempotent, so it
 * is safe to re-run. Activities deleted after PROD-10670 clean their rows on `bp_activity_after_delete`.
 *
 * @since BuddyBoss 3.7.0
 *
 * @return array Repair status.
 */
function bboss_admin_repair_activity_topic_relationships() {
	$offset = isset( $_POST['offset'] ) ? (int) $_POST['offset'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified by the dispatcher.

	if ( ! function_exists( 'bboss_activity_topics_manager_instance' ) || ! bboss_activity_topics_manager_instance() ) {
		return array(
			'status'  => 0,
			'message' => __( 'Activity topics are not available.', 'buddyboss' ),
		);
	}

	$deleted = bboss_activity_topics_manager_instance()->bb_delete_orphan_activity_topic_relationships( 500 );

	if ( $deleted > 0 ) {
		$offset += $deleted;

		return array(
			'status'  => 'running',
			'offset'  => $offset,
			/* translators: %s: number of rows removed so far. */
			'records' => sprintf( __( '%s orphaned activity topic relationships removed.', 'buddyboss' ), bboss_core_number_format( $offset ) ),
		);
	}

	return array(
		'status'  => 1,
		'message' => sprintf(
			/* translators: %s: number of rows removed. */
			__( 'Removing orphaned activity topic relationships &hellip; %s', 'buddyboss' ),
			sprintf(
				/* translators: %s: number of rows removed. */
				__( 'Complete! %s removed.', 'buddyboss' ),
				bboss_core_number_format( $offset )
			)
		),
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_repair_activity_topic_relationships' ) && ! function_exists( 'bb_admin_repair_activity_topic_relationships' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_repair_activity_topic_relationships()}.
	 *
	 * @deprecated Use bboss_admin_repair_activity_topic_relationships() instead.
	 */
	function bb_admin_repair_activity_topic_relationships() {
		return bboss_admin_repair_activity_topic_relationships();
	}
}
// @bbwt-com-end compat-layer


/**
 * Resync BuddyBoss profile data to WordPress.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_resync_xprofile_wordpress_fields() {

	$offset = isset( $_POST['offset'] ) ? (int) $_POST['offset'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in bp_admin_repair_tools_wrapper_function().

	$args = array(
		'number' => 50,
		'fields' => array( 'ID' ),
		'offset' => $offset,
	);

	$users = get_users( $args );

	if ( ! empty( $users ) ) {
		array_map( 'bboss_xprofile_sync_wp_profile_legacy', wp_list_pluck( $users, 'ID' ) );
		foreach ( $users as $user ) {
			$offset++;
		}

		/* translators: %s: number of members updated. */
		$records_updated = sprintf( __( '%s members updated successfully.', 'buddyboss' ), bboss_core_number_format( $offset ) );
		return array(
			'status'  => 'running',
			'offset'  => $offset,
			'records' => $records_updated,
		);
	} else {
		/* translators: %s: the result of the action performed by the repair tool. */
		$statement = __( 'Re-syncing BuddyBoss profile fields to WordPress profile fields &hellip; %s', 'buddyboss' );
		return array(
			'status'  => 1,
			'message' => sprintf( $statement, __( 'Complete!', 'buddyboss' ) ),
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_resync_xprofile_wordpress_fields' ) && ! function_exists( 'resync_xprofile_wordpress_fields' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_resync_xprofile_wordpress_fields()}.
	 *
	 * @deprecated Use bboss_resync_xprofile_wordpress_fields() instead.
	 */
	function resync_xprofile_wordpress_fields() {
		return bboss_resync_xprofile_wordpress_fields();
	}
}
// @bbwt-com-end compat-layer


/**
 * Resync WordPress profile data to BuddyBoss.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_resync_wordpress_xprofile_fields() {

	$offset = isset( $_POST['offset'] ) ? (int) $_POST['offset'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in bp_admin_repair_tools_wrapper_function().

	$args = array(
		'number' => 50,
		'fields' => array( 'ID', 'user_nicename' ),
		'offset' => $offset,
	);

	$users = get_users( $args );

	if ( ! empty( $users ) ) {
		foreach ( $users as $user ) {
			bboss_xprofile_set_field_data( bboss_xprofile_firstname_field_id(), $user->ID, get_user_meta( $user->ID, 'first_name', true ) );
			bboss_xprofile_set_field_data( bboss_xprofile_lastname_field_id(), $user->ID, get_user_meta( $user->ID, 'last_name', true ) );

			// make sure nickname is valid
			$nickname = get_user_meta( $user->ID, 'nickname', true );
			$nickname = sanitize_title( $nickname );
			$invalid  = bboss_xprofile_validate_nickname_value( '', bboss_xprofile_nickname_field_id(), $nickname, $user->ID );

			// or use the user_nicename
			if ( ! $nickname || $invalid ) {
				$nickname = $user->user_nicename;
			}

			bboss_update_user_meta( $user->ID, 'nickname', $nickname );
			bboss_xprofile_set_field_data( bboss_xprofile_nickname_field_id(), $user->ID, $nickname );
			$offset++;
		}
		/* translators: %s: number of members updated. */
		$records_updated = sprintf( __( '%s members updated successfully.', 'buddyboss' ), bboss_core_number_format( $offset ) );
		return array(
			'status'  => 'running',
			'offset'  => $offset,
			'records' => $records_updated,
		);
	} else {
		/* translators: %s: the result of the action performed by the repair tool. */
		$statement = __( 'Re-syncing WordPress profile fields to BuddyBoss profile fields &hellip; %s', 'buddyboss' );
		return array(
			'status'  => 1,
			'message' => sprintf( $statement, __( 'Complete!', 'buddyboss' ) ),
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_resync_wordpress_xprofile_fields' ) && ! function_exists( 'resync_wordpress_xprofile_fields' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_resync_wordpress_xprofile_fields()}.
	 *
	 * @deprecated Use bboss_resync_wordpress_xprofile_fields() instead.
	 */
	function resync_wordpress_xprofile_fields() {
		return bboss_resync_wordpress_xprofile_fields();
	}
}
// @bbwt-com-end compat-layer


/**
 * Update member display names.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_xprofile_update_display_names() {

	$offset = isset( $_POST['offset'] ) ? (int) $_POST['offset'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in bp_admin_repair_tools_wrapper_function().

	$args = array(
		'number' => 50,
		'fields' => array( 'ID', 'display_name' ),
		'offset' => $offset,
	);

	$users = get_users( $args );

	if ( ! empty( $users ) ) {

		foreach ( $users as $user ) {
			$display_name = bboss_core_get_user_displayname( $user->ID );

			wp_update_user(
				$args = array(
					'ID'           => $user->ID,
					'display_name' => $display_name,
				)
			);
			$offset++;
		}
		/* translators: %s: number of members updated. */
		$records_updated = sprintf( __( '%s members updated successfully.', 'buddyboss' ), bboss_core_number_format( $offset ) );
		return array(
			'status'  => 'running',
			'offset'  => $offset,
			'records' => $records_updated,
		);
	} else {
		/* translators: %s: the result of the action performed by the repair tool. */
		$statement = __( 'Updating display name to selected format in profile settings &hellip; %s', 'buddyboss' );
		return array(
			'status'  => 1,
			'message' => sprintf( $statement, __( 'Complete!', 'buddyboss' ) ),
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_update_display_names' ) && ! function_exists( 'xprofile_update_display_names' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_update_display_names()}.
	 *
	 * @deprecated Use bboss_xprofile_update_display_names() instead.
	 */
	function xprofile_update_display_names() {
		return bboss_xprofile_update_display_names();
	}
}
// @bbwt-com-end compat-layer


/**
 * Assemble admin notices relating success/failure of repair processes.
 *
 * @since BuddyPress 2.0.0
 *
 * @param string      $message Feedback message.
 * @param string|bool $class Unused.
 *
 * @return false|Closure
 */
function bboss_admin_tools_feedback( $message, $class = false ) {
	if ( is_string( $message ) ) {
		$message = '<p>' . $message . '</p>';
		$class   = $class ? $class : 'updated';
	} elseif ( is_wp_error( $message ) ) {
		$errors = $message->get_error_messages();

		switch ( count( $errors ) ) {
			case 0:
				return false;

			case 1:
				$message = '<p>' . $errors[0] . '</p>';
				break;

			default:
				$message = '<ul>' . "\n\t" . '<li>' . implode( '</li>' . "\n\t" . '<li>', $errors ) . '</li>' . "\n" . '</ul>';
				break;
		}

		$class = $class ? $class : 'error';
	} else {
		return false;
	}

	$message = '<div id="message" class="' . esc_attr( $class ) . '">' . $message . '</div>';
	$message = str_replace( "'", "\'", $message );
	$lambda  = function () use ( $message ) {
		echo wp_kses_post( $message );
	};

	add_action( bboss_core_do_network_admin() ? 'network_admin_notices' : 'admin_notices', $lambda );

	return $lambda;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_tools_feedback' ) && ! function_exists( 'bp_admin_tools_feedback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_tools_feedback()}.
	 *
	 * @deprecated Use bboss_admin_tools_feedback() instead.
	 */
	function bp_admin_tools_feedback( $message, $class = false ) {
		return bboss_admin_tools_feedback( $message, $class );
	}
}
// @bbwt-com-end compat-layer


/**
 * Render the Available Tools page.
 *
 * We register this page on Network Admin as a top-level home for our
 * BuddyPress tools. This displays the default content.
 *
 * @since BuddyPress 2.0.0
 */
function bboss_core_admin_available_tools_page() {
	?>
	<div class="wrap">
		<h1><?php esc_attr_e( 'Tools', 'buddyboss' ); ?></h1>

		<?php

		/**
		 * Fires inside the markup used to display the Available Tools page.
		 *
		 * @since BuddyPress 2.0.0
		 */
		do_action( 'bp_network_tool_box' );
		?>

	</div>
	<?php
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_admin_available_tools_page' ) && ! function_exists( 'bp_core_admin_available_tools_page' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_admin_available_tools_page()}.
	 *
	 * @deprecated Use bboss_core_admin_available_tools_page() instead.
	 */
	function bp_core_admin_available_tools_page() {
		return bboss_core_admin_available_tools_page();
	}
}
// @bbwt-com-end compat-layer


/**
 * Render an introduction of BuddyPress tools on Available Tools page.
 *
 * @since BuddyPress 2.0.0
 */
function bboss_core_admin_available_tools_intro() {
	$query_arg = array(
		'page' => 'bp-tools',
	);

	$page = bboss_core_do_network_admin() ? 'admin.php' : 'admin.php';
	$url  = add_query_arg( $query_arg, bboss_get_admin_url( $page ) );
	?>
	<div class="card tool-box">
		<h2><?php esc_html_e( 'BuddyBoss Tools', 'buddyboss' ); ?></h2>
		<p>
			<?php esc_html_e( 'BuddyBoss keeps track of various relationships between users, groups, and activity items. Occasionally these relationships become out of sync, most often after an import, update, or migration.', 'buddyboss' ); ?>
			<?php /* translators: %s: link to the repair tool. */ printf( esc_html__( 'Use the %s to repair these relationships.', 'buddyboss' ), wp_kses_post( '<a href="' . esc_url( $url ) . '">' . esc_html__( 'BuddyBoss Tools', 'buddyboss' ) . '</a>' ) ); ?>
		</p>
	</div>
	<?php
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_admin_available_tools_intro' ) && ! function_exists( 'bp_core_admin_available_tools_intro' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_admin_available_tools_intro()}.
	 *
	 * @deprecated Use bboss_core_admin_available_tools_intro() instead.
	 */
	function bp_core_admin_available_tools_intro() {
		return bboss_core_admin_available_tools_intro();
	}
}
// @bbwt-com-end compat-layer


/**
 * Install Missing emails from defaults.
 *
 * @since BuddyBoss 1.9.3
 *
 * @return array
 */
function bboss_admin_install_emails() {
	$switched = false;

	// Switch to the root blog, where the email posts live.
	if ( ! bboss_is_root_blog() ) {
		switch_to_blog( bboss_get_root_blog_id() );
		bboss_register_taxonomies();

		$switched = true;
	}

	$defaults = array(
		'post_status' => 'publish',
		'post_type'   => bboss_get_email_post_type(),
	);

	$emails          = bboss_email_get_schema();
	$descriptions    = bboss_email_get_type_schema();
	$installed_email = 0;

	// Add these emails to the database.
	foreach ( $emails as $id => $email ) {
		if (
			term_exists( $id, bboss_get_email_tax_type() ) &&
			get_terms(
				array(
					'taxonomy' => bboss_get_email_tax_type(),
					'slug'     => $id,
					'fields'   => 'count',
				)
			) > 0
		) {
			continue;
		}

		// Some emails are multisite-only.
		if ( ! is_multisite() && isset( $email['args'] ) && ! empty( $email['args']['multisite'] ) ) {
			continue;
		}

		$args = bboss_parse_args( $email, $defaults, 'install_email_' . $id );

		$page_exist = post_exists( $args['post_title'], '', '', bboss_get_email_post_type() );
		if ( ! empty( $page_exist ) && 'publish' === get_post_status( $page_exist ) ) {
			continue;
		}

		$post_id = wp_insert_post( $args );
		if ( ! $post_id ) {
			continue;
		}

		$tt_ids = wp_set_object_terms( $post_id, $id, bboss_get_email_tax_type() );
		foreach ( $tt_ids as $tt_id ) {
			$term = get_term_by( 'term_taxonomy_id', (int) $tt_id, bboss_get_email_tax_type() );
			wp_update_term(
				(int) $term->term_id,
				bboss_get_email_tax_type(),
				array(
					'description' => $descriptions[ $id ],
				)
			);
		}

		$installed_email ++;
	}

	if ( $switched ) {
		restore_current_blog();
	}

	$records_text = sprintf(
		/* translators: %1$s for counts missing emails. */
		__( '%1$s missing emails have been installed.', 'buddyboss' ),
		$installed_email
	);

	// Only attach the "View Emails." link when at least one email was installed —
	// otherwise the Settings 2.0 Repair Platform UI renders a stray link under
	// the "0 missing emails have been installed." row, which reads as
	// contradictory (nothing was installed but we're prompting to view it).
	$view_emails_link = $installed_email > 0
		? '<a href="' . esc_url(
			add_query_arg(
				array(
					'page'  => 'bb-settings',
					'tab'   => 'emails',
					'panel' => 'all_emails',
				),
				get_admin_url( bboss_get_root_blog_id(), 'admin.php' )
			)
		) . '">' . esc_html__( 'View Emails.', 'buddyboss' ) . '</a>'
		: '';

	return array(
		'status'  => 1,
		'records' => $records_text,
		// Mirror of `records` with the View Emails link appended. Consumed by
		// the Settings 2.0 Repair Platform UI which sanitizes via DOMPurify
		// and renders as HTML so the link is clickable. Empty when zero
		// emails were installed.
		'summary_html' => $installed_email > 0 ? $records_text . ' ' . $view_emails_link : '',
		'message' => $installed_email > 0
			? sprintf(
				/* translators: %1$s for view emails url. */
				__( 'Installing missing emails &hellip; Complete! %1$s', 'buddyboss' ),
				$view_emails_link
			)
			: __( 'Installing missing emails &hellip; Complete!', 'buddyboss' ),
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_install_emails' ) && ! function_exists( 'bp_admin_install_emails' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_install_emails()}.
	 *
	 * @deprecated Use bboss_admin_install_emails() instead.
	 */
	function bp_admin_install_emails() {
		return bboss_admin_install_emails();
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete emails and restore from defaults.
 *
 * @since BuddyPress 2.5.0
 *
 * @return array
 */
function bboss_admin_reinstall_emails() {
	$switched = false;

	// Switch to the root blog, where the email posts live.
	if ( ! bboss_is_root_blog() ) {
		switch_to_blog( bboss_get_root_blog_id() );
		bboss_register_taxonomies();

		$switched = true;
	}

	$emails = get_posts(
		array(
			'fields'                 => 'ids',
			'post_status'            => 'publish',
			'post_type'              => bboss_get_email_post_type(),
			'posts_per_page'         => 200,
			'suppress_filters'       => false,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	if ( $emails ) {
		foreach ( $emails as $email_id ) {
			wp_trash_post( $email_id );
		}
	}

	// Make sure we have no orphaned email type terms.
	$email_types = get_terms(
		array(
			'taxonomy'               => bboss_get_email_tax_type(),
			'fields'                 => 'ids',
			'hide_empty'             => false,
			'update_term_meta_cache' => false,
		)
	);

	if ( $email_types ) {
		foreach ( $email_types as $term_id ) {
			wp_delete_term( (int) $term_id, bboss_get_email_tax_type() );
		}
	}

	require_once bboss()->plugin_dir . '/bboss-core/admin/bboss-core-admin-schema.php';
	bboss_core_install_emails();

	if ( $switched ) {
		restore_current_blog();
	}

	$reset_count = is_array( $emails ) ? count( $emails ) : 0;

	$records_text = sprintf(
		/* translators: %s: number of emails reset to defaults. */
		__( '%s emails reset to defaults.', 'buddyboss' ),
		bboss_core_number_format( $reset_count )
	);

	$view_emails_link = '<a href="' . esc_url(
		add_query_arg(
			array(
				'page'  => 'bb-settings',
				'tab'   => 'emails',
				'panel' => 'all_emails',
			),
			get_admin_url( bboss_get_root_blog_id(), 'admin.php' )
		)
	) . '">' . esc_html__( 'View Emails.', 'buddyboss' ) . '</a>';

	return array(
		'status'  => 1,
		// Provide a `records` field so the Settings 2.0 Repair Platform UI
		// renders a meaningful row label. Without it the summary extractor
		// pulls just "View Emails." from the message tail and the result
		// reads as a stray link with no context.
		'records' => $records_text,
		// Mirror of `records` with the View Emails link appended. Consumed by
		// the Settings 2.0 Repair Platform UI which sanitizes via DOMPurify
		// and renders as HTML so the link is clickable.
		'summary_html' => $records_text . ' ' . $view_emails_link,
		'message' => sprintf(
		/* translators: %1$s for view emails url. */
			__( 'Reseting emails &hellip; Complete! %1$s', 'buddyboss' ),
			$view_emails_link
		),
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_reinstall_emails' ) && ! function_exists( 'bp_admin_reinstall_emails' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_reinstall_emails()}.
	 *
	 * @deprecated Use bboss_admin_reinstall_emails() instead.
	 */
	function bp_admin_reinstall_emails() {
		return bboss_admin_reinstall_emails();
	}
}
// @bbwt-com-end compat-layer


/**
 * Add notice on the "Tools > BuddyPress" page if more sites need recording.
 *
 * This notice only shows up in the network admin dashboard.
 *
 * @since BuddyPress 2.6.0
 */
function bboss_core_admin_notice_repopulate_blogs_resume() {
	$screen = get_current_screen();
	if ( 'tools_page_bp-tools-network' !== $screen->id ) {
		return;
	}

	if ( '' === bboss_get_option( '_bp_record_blogs_offset' ) ) {
		return;
	}

	echo '<div class="error"><p>' . esc_html__( 'It looks like you have more sites to record. Resume recording by checking the "Repopulate site tracking records" option.', 'buddyboss' ) . '</p></div>';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_admin_notice_repopulate_blogs_resume' ) && ! function_exists( 'bp_core_admin_notice_repopulate_blogs_resume' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_admin_notice_repopulate_blogs_resume()}.
	 *
	 * @deprecated Use bboss_core_admin_notice_repopulate_blogs_resume() instead.
	 */
	function bp_core_admin_notice_repopulate_blogs_resume() {
		return bboss_core_admin_notice_repopulate_blogs_resume();
	}
}
// @bbwt-com-end compat-layer


add_action( 'network_admin_notices', 'bp_core_admin_notice_repopulate_blogs_resume' );

/**
 * Assign members without a profile type to the default profile type (excludes admins).
 *
 * @since BuddyBoss 1.0.0
 *
 * @return array
 */
function bboss_admin_assign_member_type() {

	$offset = isset( $_POST['offset'] ) ? (int) $_POST['offset'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in bp_admin_repair_tools_wrapper_function().

	$args = array(
		'number' => 50,
		'fields' => array( 'ID' ),
		'offset' => $offset,
	);

	$users = get_users( $args );

	if ( ! empty( $users ) ) {

		foreach ( $users as $user ) {

			$member_type = bboss_get_member_type( $user->ID );

			if ( false === $member_type ) {

				// Get the user object.
				$user1 = get_userdata( $user->ID );

				if ( ! in_array( 'administrator', $user1->roles, true ) ) {

					$existing_selected = bboss_member_type_default_on_registration();
					// Assign the default member type to user.
					bboss_set_member_type( $user->ID, '' );
					bboss_set_member_type( $user->ID, $existing_selected );
				}
			}
			$offset++;
		}
		/* translators: %s: number of members updated. */
		$records_updated = sprintf( __( '%s members updated successfully.', 'buddyboss' ), bboss_core_number_format( $offset ) );
		return array(
			'status'  => 'running',
			'offset'  => $offset,
			'records' => $records_updated,
		);
	} else {
		// Description of this tool, displayed to the user.
		/* translators: %s: the result of the action performed by the repair tool. */
		$statement = __( 'Assign users without a profile type to the default profile type records&hellip; %s', 'buddyboss' );
		$result    = __( 'Complete!', 'buddyboss' );
		// All done!
		return array(
			'status'  => 1,
			'message' => sprintf( $statement, $result ),
		);
	}

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_assign_member_type' ) && ! function_exists( 'bp_admin_assign_member_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_assign_member_type()}.
	 *
	 * @deprecated Use bboss_admin_assign_member_type() instead.
	 */
	function bp_admin_assign_member_type() {
		return bboss_admin_assign_member_type();
	}
}
// @bbwt-com-end compat-layer


function bboss_admin_repair_nickname_value() {

	$offset = isset( $_POST['offset'] ) ? (int) $_POST['offset'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- repair-tool callback, not a request handler: it is not hooked and not listed in bp_admin_repair_list(); repair callbacks are only run by bp_admin_repair_tools_wrapper_function(), which verifies the 'bp-do-counts' nonce first.

	$args  = array(
		'number' => 50,
		'fields' => array( 'ID' ),
		'offset' => $offset,
	);
	$users = get_users( $args );

	if ( ! empty( $users ) ) {

		foreach ( $users as $user ) {
			$nickname = bboss_xprofile_get_field_data( bboss_xprofile_nickname_field_id(), $user->ID );
			if ( preg_match( '/[A-Z]/', $nickname ) ) {
				bboss_xprofile_set_field_data(
					bboss_xprofile_nickname_field_id(),
					bboss_loggedin_user_id(),
					strtolower( $nickname )
				);
			}
			$offset++;
		}
		/* translators: %s: number of members updated. */
		$records_updated = sprintf( __( '%s members updated successfully.', 'buddyboss' ), bboss_core_number_format( $offset ) );
		return array(
			'status'  => 'running',
			'offset'  => $offset,
			'records' => $records_updated,
		);
	} else {
		// Description of this tool, displayed to the user.
		/* translators: %s: the result of the action performed by the repair tool. */
		$statement = __( 'Repair Nickname&hellip; %s', 'buddyboss' );
		$result    = __( 'Complete!', 'buddyboss' );

		// All done!
		return array(
			'status'  => 1,
			'message' => sprintf( $statement, $result ),
		);
	}

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_repair_nickname_value' ) && ! function_exists( 'bp_admin_repair_nickname_value' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_repair_nickname_value()}.
	 *
	 * @deprecated Use bboss_admin_repair_nickname_value() instead.
	 */
	function bp_admin_repair_nickname_value() {
		return bboss_admin_repair_nickname_value();
	}
}
// @bbwt-com-end compat-layer


/**
 * Wrapper function to handle Repair Community all the actions.
 *
 * @since BuddyBoss 1.1.8
 */
function bboss_admin_repair_tools_wrapper_function() {
	$response = array(
		'feedback' => sprintf(
			'<div class="bp-feedback error bp-ajax-message"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'There was a problem performing this action. Please try again.', 'buddyboss' )
		),
	);

	// Capability check — repair tools require admin privileges.
	if ( ! bboss_current_user_can( 'bp_moderate' ) ) {
		wp_send_json_error( $response );
	}

	$type = bboss_filter_input_string( INPUT_POST, 'type' );

	if ( empty( $type ) ) {
		wp_send_json_error( $response );
	}

	// Bail if not a POST action.
	if ( ! bboss_is_post_request() ) {
		wp_send_json_error( $response );
	}

	if ( empty( $_POST['nonce'] ) ) {
		wp_send_json_error( $response );
	}

	// Use default nonce
	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	$check = 'bp-do-counts';

	// Nonce check!
	if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, $check ) ) {
		wp_send_json_error( $response );
	}

	$repair_list = bboss_admin_repair_list();

	$status       = array();
	$repair_ran   = false;
	$repair_label = '';
	foreach ( $repair_list as $repair_item ) {
		if ( $repair_item[0] === $type && is_callable( $repair_item[2] ) ) {
			$status       = call_user_func( $repair_item[2] );
			$repair_ran   = true;
			$repair_label = isset( $repair_item[1] ) ? $repair_item[1] : $type;
			break;
		}
	}

	// Record one usage increment per repair RUN, not per paginated batch.
	// Paginated repair tools re-call this handler with an incrementing offset
	// until done; only the first request (no / zero offset) counts the run.
	// The label is captured so the report can show third-party repair tools'
	// human titles (registered via the bp_admin_repair_list filter).
	if ( $repair_ran ) {
		$repair_offset = isset( $_POST['offset'] ) ? (int) $_POST['offset'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified above.
		if ( $repair_offset <= 0 ) {
			bboss_record_tool_usage( 'repair', $type, $repair_label );
		}
	}

	// Additive enrichment for the Settings 2.0 Repair Platform React UI:
	// extract a clean count + summary from the legacy feedback HTML so the
	// React panel can render Figma-style result lines without client-side
	// regex parsing. Existing third-party callers that only read the
	// historical `message` field are unaffected.
	//
	// @since BuddyBoss 3.1.0
	if ( is_array( $status ) ) {
		$enrichment = bboss_admin_repair_extract_count_summary( $status );
		$status     = array_merge( $status, $enrichment );
	}

	wp_send_json_success( $status );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_repair_tools_wrapper_function' ) && ! function_exists( 'bp_admin_repair_tools_wrapper_function' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_repair_tools_wrapper_function()}.
	 *
	 * @deprecated Use bboss_admin_repair_tools_wrapper_function() instead.
	 */
	function bp_admin_repair_tools_wrapper_function() {
		return bboss_admin_repair_tools_wrapper_function();
	}
}
// @bbwt-com-end compat-layer


/**
 * Parse a legacy `bp_admin_repair_*` result array into a `count` (int or
 * fraction string like "23/26") and a clean `summary` text.
 *
 * Legacy repair handlers package result info in different fields:
 *   - `message`  — verbose HTML feedback line (most handlers)
 *   - `records`  — count-bearing sentence (e.g. emails: "5 missing emails have been installed.")
 *   - `feedback` — sometimes the only field present
 *
 * Scans each candidate field, decodes HTML entities, strips tags, then
 * extracts the first numeric count anywhere in the text. The summary is
 * preferred from `records` when it carries the count, otherwise from the
 * "Complete!" tail of `message`.
 *
 * @since BuddyBoss 3.1.0
 *
 * @param array|string $status_or_html Result array from a repair handler, OR a raw HTML string.
 * @return array {
 *     @type int|string|null $count   Numeric count when found ("23/26" or 42), null otherwise.
 *     @type string          $summary Clean human-readable result text.
 * }
 */
function bboss_admin_repair_extract_count_summary( $status_or_html ) {
	// Support both array (preferred) and string (BC).
	if ( is_string( $status_or_html ) ) {
		$status_or_html = array( 'message' => $status_or_html );
	}
	if ( ! is_array( $status_or_html ) ) {
		return array(
			'count'   => null,
			'summary' => '',
		);
	}

	$normalize = static function ( $raw ) {
		$t = wp_strip_all_tags( (string) $raw );
		$t = html_entity_decode( $t, ENT_QUOTES, 'UTF-8' );
		return trim( preg_replace( '#\s+#', ' ', $t ) );
	};

	$message  = isset( $status_or_html['message'] ) ? $normalize( $status_or_html['message'] ) : '';
	$records  = isset( $status_or_html['records'] ) ? $normalize( $status_or_html['records'] ) : '';
	$feedback = isset( $status_or_html['feedback'] ) ? $normalize( $status_or_html['feedback'] ) : '';

	$candidates = array_filter( array( $records, $message, $feedback ) );

	$count = null;
	foreach ( $candidates as $text ) {
		if ( preg_match( '#\b(\d+\s*/\s*\d+)\b#', $text, $m ) ) {
			$count = $m[1];
			break;
		}
		if ( preg_match( '#\b(\d+)\b#', $text, $m ) ) {
			$count = (int) $m[1];
			break;
		}
	}

	// Summary preference: records (usually a clean count sentence) →
	// message tail after "Complete!" → message → feedback.
	$summary = '';
	if ( $records ) {
		$summary = $records;
	} elseif ( $message ) {
		if ( preg_match( '#Complete[!.]\s*(.*)$#i', $message, $m ) && trim( $m[1] ) !== '' ) {
			$summary = trim( $m[1] );
		} else {
			$summary = $message;
		}
	} elseif ( $feedback ) {
		$summary = $feedback;
	}

	return array(
		'count'   => $count,
		'summary' => $summary,
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_repair_extract_count_summary' ) && ! function_exists( 'bb_admin_repair_extract_count_summary' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_repair_extract_count_summary()}.
	 *
	 * @deprecated Use bboss_admin_repair_extract_count_summary() instead.
	 */
	function bb_admin_repair_extract_count_summary( $status_or_html ) {
		return bboss_admin_repair_extract_count_summary( $status_or_html );
	}
}
// @bbwt-com-end compat-layer

add_action( 'wp_ajax_bp_admin_repair_tools_wrapper_function', 'bp_admin_repair_tools_wrapper_function' );

/**
 * Check if BuddyPress activity favorites data needs upgrade & Update to BuddyBoss activity like data
 *
 * @since BuddyBoss 1.3.3
 */
function bboss_admin_update_activity_favourite() {
	global $wpdb, $bp;

	$bp_activity_reactions = bboss_get_option( 'bp_activity_reactions', false );

	if ( ! $bp_activity_reactions ) {
		$offset   = isset( $_POST['offset'] ) ? (int) $_POST['offset'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in bp_admin_repair_tools_wrapper_function().
		$per_page = (int) apply_filters( 'bb_admin_update_activity_favourite_per_page', 200 );

		$items = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT a.id AS activity_id, am.meta_value FROM {$bp->activity->table_name} a INNER JOIN {$bp->activity->table_name_meta} am ON a.id = am.activity_id WHERE am.meta_key = 'bp_favorite_users' AND am.meta_value != '' ORDER BY a.id DESC LIMIT %d OFFSET %d",
				$per_page,
				$offset
			),
			ARRAY_A
		);

		if ( ! empty( $items ) ) {
			foreach ( $items as $item ) {

				$item_id      = $item['activity_id'];
				$fav_user_ids = maybe_unserialize( $item['meta_value'] );

				if ( ! is_array( $fav_user_ids ) || empty( $fav_user_ids ) ) {
					++$offset;
					continue;
				}

				$reaction = bboss_load_reaction();
				if ( ! $reaction ) {
					++$offset;
					continue;
				}

				$user_reaction_table   = $reaction::$user_reaction_table;
				$migrated_fav_user_ids = $wpdb->get_col(
					$wpdb->prepare(
						"SELECT user_id FROM {$user_reaction_table} WHERE item_id = %d AND user_id IN (" . implode( ',', array_fill( 0, count( $fav_user_ids ), '%d' ) ) . ')', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is BB_Reaction::$user_reaction_table (bp_core_get_table_prefix() . 'bb_user_reactions'); item id and every user id bound as %d.
						array_merge( array( $item_id ), array_values( $fav_user_ids ) )
					)
				);

				if ( ! empty( $migrated_fav_user_ids ) ) {
					$fav_user_ids = array_diff( $fav_user_ids, $migrated_fav_user_ids );
				}

				if ( ! empty( $fav_user_ids ) ) {
					$chunk_length    = (int) apply_filters( 'bb_admin_update_activity_favourite_chunk_length', 500 );
					$user_fav_chunks = count( $fav_user_ids ) > $chunk_length ? array_chunk( $fav_user_ids, $chunk_length ) : array( $fav_user_ids );

					if ( ! empty( $user_fav_chunks ) ) {
						foreach ( $user_fav_chunks as $chunk ) {
							bboss_admin_tool_migration_reaction( $item_id, $chunk );
						}
					}
				}

				++$offset;
			}

			/* translators: %s: number of activity favorites updated. */
			$records_updated = sprintf( __( '%s activity favorites updated successfully.', 'buddyboss' ), bboss_core_number_format( $offset ) );

			return array(
				'status'  => 'running',
				'offset'  => $offset,
				'records' => $records_updated,
			);
		} else {
			bboss_update_option( 'bp_activity_reactions', true );
			/* translators: %s: the result of the action performed by the repair tool. */
			$statement = __( 'Updating activity favorites data &hellip; %s', 'buddyboss' );

			return array(
				'status'  => 1,
				'message' => sprintf( $statement, __( 'Complete!', 'buddyboss' ) ),
			);
		}
	} else {
		/* translators: %s: the result of the action performed by the repair tool. */
		$statement = __( 'Updating activity favorites data &hellip; %s', 'buddyboss' );

		return array(
			'status'  => 1,
			'message' => sprintf( $statement, __( 'Complete!', 'buddyboss' ) ),
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_update_activity_favourite' ) && ! function_exists( 'bp_admin_update_activity_favourite' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_update_activity_favourite()}.
	 *
	 * @deprecated Use bboss_admin_update_activity_favourite() instead.
	 */
	function bp_admin_update_activity_favourite() {
		return bboss_admin_update_activity_favourite();
	}
}
// @bbwt-com-end compat-layer


/**
 * Insert reactions for a user in bulk.
 *
 * @since 2.5.70
 *
 * @param int   $item_id  Item ID.
 * @param array $user_ids Array of user ID.
 *
 * @return void
 */
function bboss_admin_tool_migration_reaction( $item_id, $user_ids = array() ) {
	global $wpdb;

	if ( empty( $user_ids ) ) {
		return;
	}

	$reaction = bboss_load_reaction();
	if ( ! $reaction ) {
		return;
	}

	// Validate the user ids.
	$filtered_user_ids = get_users(
		array(
			'include'         => $user_ids,
			'fields'          => 'ids',
			'populate_extras' => false,
			'count_total'     => false,
		)
	);

	if ( empty( $filtered_user_ids ) ) {
		return;
	}

	$user_reaction_tbl    = $reaction::$user_reaction_table;
	$reaction_id          = $reaction->bb_reactions_get_like_reaction_id();
	$place_holder_queries = array();

	foreach ( $filtered_user_ids as $user_id ) {
		$place_holder_queries[] = $wpdb->prepare( '(%d, %d, %s, %d, %s)', $user_id, $reaction_id, 'activity', $item_id, bboss_core_current_time() );
	}

	if ( ! empty( $place_holder_queries ) ) {
		$place_holder_queries = implode( ', ', $place_holder_queries );
        $wpdb->query( "INSERT INTO {$user_reaction_tbl} ( user_id, reaction_id, item_type, item_id, date_created ) VALUES {$place_holder_queries}" ); // phpcs:ignore

		bboss_core_reset_incrementor( 'bb_reactions' );

		$reaction->bb_prepare_reaction_summary_data(
			array(
				'reaction_id' => $reaction_id,
				'item_id'     => $item_id,
				'item_type'   => 'activity',
			)
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_tool_migration_reaction' ) && ! function_exists( 'bb_admin_tool_migration_reaction' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_tool_migration_reaction()}.
	 *
	 * @deprecated Use bboss_admin_tool_migration_reaction() instead.
	 */
	function bb_admin_tool_migration_reaction( $item_id, $user_ids = array() ) {
		return bboss_admin_tool_migration_reaction( $item_id, $user_ids );
	}
}
// @bbwt-com-end compat-layer


/**
 * Create the invitations database table if it does not exist.
 * Migrate outstanding group invitations if needed.
 *
 * @since BuddyBoss 1.3.5
 *
 * @return array
 */
function bboss_admin_invitations_table() {
	global $wpdb;

	require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
	require_once( bboss()->plugin_dir . '/bboss-core/admin/bboss-core-admin-schema.php' );

	/* translators: %s: the result of the action performed by the repair tool */
	$statement = __( 'Creating the database table for Invitations if it does not exist &hellip; %s', 'buddyboss' );
	$result    = __( 'Failed to create table!', 'buddyboss' );

	bboss_core_install_invitations();

	// Check for existence of invitations table.
	$table_name = BBoss_Invitation_Manager::get_table_name();
	$query      = $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_name ) );
	if ( ! $wpdb->get_var( $query ) == $table_name ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- $query is the return of $wpdb->prepare() above (table name bound as %s via esc_like()).
		return array(
			'status'  => 2,
			'message' => sprintf( $statement, $result ),
		);
	} else {
		$result = __( 'Complete!', 'buddyboss' );
	}

	// Migrate group invitations if needed.
	if ( bboss_is_active( 'groups' ) ) {
		$bp = bboss();

		/* translators: %s: the result of the action performed by the repair tool */
		$migrate_statement = __( 'Migrating existing group invitations &hellip; %s', 'buddyboss' );
		$migrate_result    = __( 'Failed to migrate invitations!', 'buddyboss' );

		bboss_groups_migrate_invitations();

		// Check that there are no outstanding group invites in the group_members table.
		$records = $wpdb->get_results( "SELECT id FROM {$bp->groups->table_name_members} WHERE is_confirmed = 0 AND is_banned = 0" );
		if ( empty( $records ) ) {
			$migrate_result = __( 'Complete!', 'buddyboss' );

			return array(
				'status'  => 0,
				'message' => sprintf( $statement . ' ' . $migrate_statement, $result, $migrate_result ),
			);
		} else {
			return array(
				'status'  => 2,
				'message' => sprintf( $statement . ' ' . $migrate_statement, $result, $migrate_result ),
			);
		}
	}

	// Return a "create-only" success message.
	return array(
		'status'  => 0,
		'message' => sprintf( $statement, $result ),
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_invitations_table' ) && ! function_exists( 'bp_admin_invitations_table' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_invitations_table()}.
	 *
	 * @deprecated Use bboss_admin_invitations_table() instead.
	 */
	function bp_admin_invitations_table() {
		return bboss_admin_invitations_table();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function will sync profile uploaded photo for profile completion widget data.
 *
 * @since BuddyBoss 2.0.9
 *
 * @return array
 */
function bboss_sync_profile_completion_widget() {
	$offset = isset( $_POST['offset'] ) ? (int) $_POST['offset'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in bp_admin_repair_tools_wrapper_function().

	// Users args.
	$args = array(
		'number'   => 50,
		'fields'   => array( 'ID' ),
		'meta_key' => 'bp_profile_completion_widgets',
		'offset'   => $offset,
	);

	$users = get_users( $args );
	if ( ! empty( $users ) ) {
		foreach ( $users as $user ) {
			// Get existing user meta who have profile completion widget data in DB.
			$get_user_data = bboss_get_user_meta( $user->ID, 'bp_profile_completion_widgets', true );
			if ( ! empty( $get_user_data ) ) {
				$total_completed_count = isset( $get_user_data['completed_fields'] ) ? $get_user_data['completed_fields'] : 0;

				if (
					isset( $get_user_data['photo_type'] ) &&
					isset( $get_user_data['photo_type']['profile_photo'] ) &&
					isset( $get_user_data['photo_type']['profile_photo']['is_uploaded'] )
				) {
					$is_profile_photo_uploaded = ( bboss_get_user_has_avatar( $user->ID ) ) ? 1 : 0;

					if ( ! $is_profile_photo_uploaded &&
					     bboss_enable_profile_gravatar() &&
					     'blank' !== get_option( 'avatar_default', 'mystery' )
					) {
						/**
						 * There is not any direct way to check gravatar set for user.
						 * Need to check $profile_url is send 200 status or not.
						 */
						$profile_url = get_avatar_url( $user->ID, array( 'default' => '404' ) );

						$headers = get_headers( $profile_url, 1 );
						if ( $headers[0] === 'HTTP/1.1 200 OK' && isset( $headers['Link'] ) ) {
							$is_profile_photo_uploaded = 1;
						}
					}

					if ( (int) $get_user_data['photo_type']['profile_photo']['is_uploaded'] !== (int) $is_profile_photo_uploaded ) {
						$get_user_data['photo_type']['profile_photo']['is_uploaded'] = $is_profile_photo_uploaded;
						if ( 1 === (int) $is_profile_photo_uploaded ) {
							$total_completed_count = ++ $total_completed_count;
						} else {
							$total_completed_count = -- $total_completed_count;
						}
					}
				}

				$get_user_data['completed_fields'] = $total_completed_count;

				// Update new response for completion widget.
				bboss_update_user_meta( $user->ID, 'bp_profile_completion_widgets', $get_user_data );
			}

			$offset++;
		}

		/* translators: %s: number of members updated. */
		$records_updated = sprintf( __( 'Profile completion widget, profile photo status updated successfully for %s members.', 'buddyboss' ), bboss_core_number_format( $offset ) );
		return array(
			'status'  => 'running',
			'offset'  => $offset,
			'records' => $records_updated,
		);
	} else {
		/* translators: %s: the result of the action performed by the repair tool. */
		$statement = __( 'Profile Completion widget, profile photo status re-sync %s', 'buddyboss' );
		return array(
			'status'  => 1,
			'message' => sprintf( $statement, __( 'Complete!', 'buddyboss' ) ),
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_sync_profile_completion_widget' ) && ! function_exists( 'bb_sync_profile_completion_widget' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_sync_profile_completion_widget()}.
	 *
	 * @deprecated Use bboss_sync_profile_completion_widget() instead.
	 */
	function bb_sync_profile_completion_widget() {
		return bboss_sync_profile_completion_widget();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function will recalculate the group total members count
 * and remove the orphaned group members records.
 *
 * @since BuddyBoss 2.3.90
 *
 * @return array
 */
function bboss_admin_repair_group_member_count() {
	global $wpdb;

	if ( ! bboss_is_active( 'groups' ) ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
	$offset = isset( $_POST['offset'] ) ? (int) ( $_POST['offset'] ) : 0;
	$bp     = bboss();

	/**
	 * Check and delete orphan group members records from wp_bp_groups_members table
	 * if user doesn't exist in users table.
	 */
	if ( 0 === $offset ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->query( "DELETE m, mm FROM {$wpdb->prefix}bp_groups_members AS m LEFT JOIN {$wpdb->users} AS u ON u.ID = m.user_id LEFT JOIN {$wpdb->prefix}bp_groups_membermeta AS mm ON m.ID = mm.member_id WHERE u.ID IS NULL" );
	}

	// Fetch all groups.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$group_ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT id FROM {$wpdb->prefix}bp_groups ORDER BY id DESC LIMIT 20 OFFSET %d", $offset ) );

	if ( ! empty( $group_ids ) ) {
		foreach ( $group_ids as $group_id ) {
			// Remove cached group member count.
			$cache_key = 'bp_group_get_total_member_count_' . $group_id;
			wp_cache_delete( $cache_key, 'bp_groups' );

			$select_sql = "SELECT COUNT(u.ID) FROM {$bp->groups->table_name_members} m";
			$join_sql   = "LEFT JOIN {$wpdb->users} u ON u.ID = m.user_id";

			// Where conditions.
			$where_conditions          = array();
			$where_conditions['where'] = $wpdb->prepare( 'm.group_id = %d AND m.is_confirmed = 1 AND m.is_banned = 0', $group_id );

			/**
			 * Filters the MySQL WHERE conditions for the group members count.
			 *
			 * @since BuddyBoss 2.3.90
			 *
			 * @param array  $where_conditions Current conditions for MySQL WHERE statement.
			 * @param string $ud_name          moderation type
			 */
			$where_conditions = apply_filters( 'bb_group_member_count_where_sql', $where_conditions, 'user_id' );

			// Join the where conditions together.
			$where_sql = 'WHERE ' . join( ' AND ', $where_conditions );

			/**
			 * Filters the MySQL JOIN conditions for the group members count.
			 *
			 * @since BuddyBoss 2.3.90
			 *
			 * @param array  $join_sql Current conditions for MySQL JOIN statement.
			 * @param string $ud_name  moderation type
			 */
			$join_sql = apply_filters( 'bb_group_member_count_join_sql', $join_sql, 'user_id' );

			$sql = "{$select_sql} {$join_sql} {$where_sql}";

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$member_count = $wpdb->get_var( $sql );

			bboss_groups_update_groupmeta( $group_id, 'total_member_count', absint( $member_count ) );
			wp_cache_set( $cache_key, absint( $member_count ), 'bp_groups' );

			$offset++;
		}

		return array(
			'status'  => 'running',
			'offset'  => $offset,
			'records' => sprintf(
				/* translators: %s: number of groups */
				esc_html__( '%s groups member count updated successfully.', 'buddyboss' ),
				bboss_core_number_format( $offset )
			),
		);
	}

	/* translators: %s: progress text. */
	$statement = esc_html__( 'Recalculating the total group members count for each group &hellip; %s', 'buddyboss' );

	return array(
		'status'  => 1,
		'message' => sprintf( $statement, esc_html__( 'Complete!', 'buddyboss' ) ),
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_repair_group_member_count' ) && ! function_exists( 'bp_admin_repair_group_member_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_repair_group_member_count()}.
	 *
	 * @deprecated Use bboss_admin_repair_group_member_count() instead.
	 */
	function bp_admin_repair_group_member_count() {
		return bboss_admin_repair_group_member_count();
	}
}
// @bbwt-com-end compat-layer

